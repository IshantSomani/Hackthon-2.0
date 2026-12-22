<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

require_once dirname(__DIR__) . '/backend/db.php';
require_once dirname(__DIR__) . '/backend/rate-limits.php';
require_once dirname(__DIR__) . '/backend/roster.php';
require_once dirname(__DIR__) . '/backend/messages.php';

function clean_str(?string $val, int $maxLen = 255): string
{
    $v = trim((string)$val);
    return mb_substr($v, 0, $maxLen, 'UTF-8');
}

function read_uploaded_file(string $field, array $allowedMimes, int $maxBytes, bool $required = false): array
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            throw new RuntimeException("Missing required file: {$field}");
        }
        return [null, null, null];
    }

    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Upload error for {$field}");
    }
    if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
        $mb = round($maxBytes / 1048576, 1);
        throw new RuntimeException("{$field} must be under {$mb} MB");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    if (!in_array($mime, $allowedMimes, true)) {
        throw new RuntimeException("Invalid file type for {$field}");
    }

    $bytes = file_get_contents($file['tmp_name']);
    if ($bytes === false) {
        throw new RuntimeException("Failed to read uploaded {$field}");
    }

    return [$bytes, $mime, basename($file['name'])];
}

function get_client_ip(): ?string
{
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
        $_SERVER['HTTP_X_REAL_IP'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? '',
    ];
    foreach ($candidates as $raw) {
        if ($raw === '') {
            continue;
        }
        foreach (explode(',', $raw) as $part) {
            $ip = trim($part);
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                return substr($ip, 0, 45);
            }
        }
    }
    return null;
}

function enforce_rate_limit(PDO $pdo, string $ip, string $endpoint): void
{
    if ($ip === '') {
        return;
    }
    $maxAttempts = RATE_LIMITS[$endpoint]['attempts'];
    $windowSeconds = RATE_LIMITS[$endpoint]['seconds'];
    $now = time();
    $stmt = $pdo->prepare("SELECT attempts, UNIX_TIMESTAMP(window_start) AS ws FROM rate_limits WHERE ip_address = :ip AND endpoint = :ep LIMIT 1");
    $stmt->execute([':ip' => $ip, ':ep' => $endpoint]);
    $row = $stmt->fetch();

    if ($row) {
        $ws = (int)$row['ws'];
        $attempts = (int)$row['attempts'];
        if (($now - $ws) < $windowSeconds) {
            if ($attempts >= $maxAttempts) {
                $retryAfter = max(1, $windowSeconds - ($now - $ws));
                header('Retry-After: ' . $retryAfter);
                http_response_code(429);
                echo json_encode([
                    'ok' => false,
                    'error' => "Too many registration attempts. Please wait {$retryAfter} seconds and try again.",
                    'retry_after' => $retryAfter,
                ]);
                exit;
            }
            $upd = $pdo->prepare("UPDATE rate_limits SET attempts = attempts + 1 WHERE ip_address = :ip AND endpoint = :ep");
            $upd->execute([':ip' => $ip, ':ep' => $endpoint]);
        } else {
            $reset = $pdo->prepare("UPDATE rate_limits SET attempts = 1, window_start = CURRENT_TIMESTAMP WHERE ip_address = :ip AND endpoint = :ep");
            $reset->execute([':ip' => $ip, ':ep' => $endpoint]);
        }
    } else {
        $ins = $pdo->prepare("INSERT INTO rate_limits (ip_address, endpoint, attempts, window_start) VALUES (:ip, :ep, 1, CURRENT_TIMESTAMP)");
        $ins->execute([':ip' => $ip, ':ep' => $endpoint]);
    }
}

try {
    // Honeypot check against automated bot submissions
    if (trim((string)($_POST['website_url'] ?? '')) !== '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Invalid submission detected.']);
        exit;
    }

    $ipAddress = get_client_ip() ?? '';
    $pdo = get_db();
    $checkOnly = ($_GET['check_roster'] ?? '') === '1';
    if ($checkOnly) {
        enforce_rate_limit($pdo, $_SERVER['REMOTE_ADDR'] ?? '', 'roster_check');
    } else {
        enforce_rate_limit($pdo, $ipAddress, 'register');
    }
    $teamName    = clean_str($_POST['team_name'] ?? '', 150);
    $college     = clean_str($_POST['college'] ?? '', 200);
    $leaderName  = clean_str($_POST['leader_name'] ?? '', 150);
    $leaderEmail = clean_str($_POST['leader_email'] ?? '', 190);
    $leaderPhone = clean_str($_POST['leader_phone'] ?? '', 25);
    $mentorName  = clean_str($_POST['mentor_name'] ?? '', 150);
    $category    = clean_str($_POST['category'] ?? '', 20);
    $theme       = clean_str($_POST['theme'] ?? '', 120);
    try {
        // Derive Member 1 from the leader even if the client submits different values.
        [$memberIndex, $members] = validate_roster([
            'a1_name' => $leaderName,
            'a1_phone' => preg_replace('/\D/', '', $leaderPhone),
        ] + $_POST);
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }
    if ($checkOnly) {
        check_team_phones($pdo, $members['a1_phone'], $members);
        echo json_encode(['ok' => true]);
        exit;
    }
    $psNo        = clean_str($_POST['ps_no'] ?? '', 50);
    $psName      = clean_str($_POST['ps_name'] ?? '', 255);
    $github      = clean_str($_POST['github'] ?? '', 255);
    $linkedin    = clean_str($_POST['linkedin'] ?? '', 255);
    $paymentId   = clean_str($_POST['payment_id'] ?? '', 120);
    $txnId       = clean_str($_POST['transaction_id'] ?? '', 35);

    $required = [
        'Team Name'       => $teamName,
        'College'         => $college,
        'Leader Name'     => $leaderName,
        'Leader Email'    => $leaderEmail,
        'Leader Phone'    => $leaderPhone,
        'Category'        => $category,
        'Theme'           => $theme,
        'PS Number'       => $psNo,
        'PS Name'         => $psName,
        'Transaction ID'  => $txnId,
    ];
    foreach ($required as $label => $val) {
        if ($val === '') {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => "{$label} is required."]);
            exit;
        }
    }

    if (!in_array($category, ['Software', 'Hardware'], true)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Category must be Software or Hardware.']);
        exit;
    }

    if (!filter_var($leaderEmail, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please enter a valid leader email address.']);
        exit;
    }

    $leaderPhoneDigits = preg_replace('/\D/', '', $leaderPhone);
    if (!preg_match('/^\d{10}$/', $leaderPhoneDigits)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Leader Phone must be a valid 10-digit mobile number.']);
        exit;
    }
    $leaderPhone = $leaderPhoneDigits;

    if (!preg_match('/^[A-Za-z0-9_-]{12,35}$/', $txnId)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'UPI / Transaction ID must be 12 to 35 characters (letters, numbers, - or _).']);
        exit;
    }

    $dupTxn = $pdo->prepare("SELECT id FROM registrations WHERE initial_transaction_id = :txn LIMIT 1");
    $dupTxn->execute([':txn' => $txnId]);
    if ($dupTxn->fetch()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'This UPI / Transaction ID has already been submitted.']);
        exit;
    }

    if (empty($_POST['confirm_terms'])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please confirm the declaration before submitting.']);
        exit;
    }

    if (($_POST['privacy_consent'] ?? '') !== '1') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please agree to the privacy notice before submitting.']);
        exit;
    }
    // The stored version must be the one the team was shown.
    if (($_POST['privacy_notice_version'] ?? '') !== PRIVACY_NOTICE_VERSION) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'The privacy notice has changed. Reload this page, read the new notice and submit again.']);
        exit;
    }

    // Store images & documents directly in MySQL LONGBLOB
    [$payShotBytes, $payShotMime] = read_uploaded_file(
        'payment_screenshot',
        ['image/jpeg', 'image/png', 'image/webp'],
        5 * 1024 * 1024,
        true
    );

    [$docBytes, $docMime, $docName] = read_uploaded_file(
        'solution_document',
        [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        ],
        10 * 1024 * 1024,
        false
    );

    $initialAmount = isset($_POST['initial_amount_paid']) && is_numeric($_POST['initial_amount_paid'])
        ? (float)$_POST['initial_amount_paid']
        : INITIAL_REGISTRATION_AMOUNT;
    $totalAmount = TOTAL_REGISTRATION_AMOUNT;
    $pendingAmount = max(0, $totalAmount - $initialAmount);
    $publicId = 'SUH-' . strtoupper(bin2hex(random_bytes(4)));

    $sql = "INSERT INTO registrations (
        public_id, team_name, college, leader_name, leader_email, leader_phone, mentor_name, category, theme, member_index,
        a1_name, a1_phone, a2_name, a2_phone, a3_name, a3_phone,
        a4_name, a4_phone, a5_name, a5_phone, a6_name, a6_phone,
        ps_no, ps_name, github, linkedin,
        payment_id, initial_amount_paid, initial_transaction_id, initial_payment_screenshot, initial_payment_screenshot_mime,
        solution_document, solution_document_name, solution_document_mime,
        pending_amount, final_amount_paid, total_amount, payment_status,
        final_transaction_id, final_payment_screenshot, final_payment_screenshot_mime,
        is_verified, is_selected, final_payment_done, is_confirmed, final_submission_locked, ip_address,
        privacy_consent_at, privacy_notice_version, whatsapp_opt_in_at
    ) VALUES (
        :public_id, :team_name, :college, :leader_name, :leader_email, :leader_phone, :mentor_name, :category, :theme, :member_index,
        :a1_name, :a1_phone, :a2_name, :a2_phone, :a3_name, :a3_phone,
        :a4_name, :a4_phone, :a5_name, :a5_phone, :a6_name, :a6_phone,
        :ps_no, :ps_name, :github, :linkedin,
        :payment_id, :initial_amount_paid, :initial_transaction_id, :initial_payment_screenshot, :initial_payment_screenshot_mime,
        :solution_document, :solution_document_name, :solution_document_mime,
        :pending_amount, 0.00, :total_amount, :payment_status,
        NULL, NULL, NULL,
        0, 0, 0, 0, 0, :ip_address,
        CURRENT_TIMESTAMP, :privacy_notice_version, CASE WHEN :whatsapp_opt_in = 1 THEN CURRENT_TIMESTAMP END
    )";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':public_id', $publicId);
    $stmt->bindValue(':team_name', $teamName);
    $stmt->bindValue(':college', $college);
    $stmt->bindValue(':leader_name', $leaderName);
    $stmt->bindValue(':leader_email', $leaderEmail);
    $stmt->bindValue(':leader_phone', $leaderPhone);
    $stmt->bindValue(':mentor_name', $mentorName ?: null);
    $stmt->bindValue(':category', $category);
    $stmt->bindValue(':theme', $theme);
    $stmt->bindValue(':member_index', $memberIndex, PDO::PARAM_INT);

    for ($i = 1; $i <= 6; $i++) {
        $stmt->bindValue(":a{$i}_name", $members["a{$i}_name"] ?: null);
        $stmt->bindValue(":a{$i}_phone", $members["a{$i}_phone"] ?: null);
    }

    $stmt->bindValue(':ps_no', $psNo);
    $stmt->bindValue(':ps_name', $psName);
    $stmt->bindValue(':github', $github ?: null);
    $stmt->bindValue(':linkedin', $linkedin ?: null);
    $stmt->bindValue(':payment_id', $paymentId ?: $txnId);
    $stmt->bindValue(':initial_amount_paid', number_format($initialAmount, 2, '.', ''));
    $stmt->bindValue(':initial_transaction_id', $txnId);
    $stmt->bindValue(':initial_payment_screenshot', $payShotBytes, PDO::PARAM_LOB);
    $stmt->bindValue(':initial_payment_screenshot_mime', $payShotMime);
    $stmt->bindValue(':solution_document', $docBytes, $docBytes !== null ? PDO::PARAM_LOB : PDO::PARAM_NULL);
    $stmt->bindValue(':solution_document_name', $docName);
    $stmt->bindValue(':solution_document_mime', $docMime);
    $stmt->bindValue(':pending_amount', number_format($pendingAmount, 2, '.', ''));
    $stmt->bindValue(':total_amount', number_format($totalAmount, 2, '.', ''));
    $stmt->bindValue(':payment_status', 'initial_paid');
    $stmt->bindValue(':ip_address', $ipAddress !== '' ? $ipAddress : null);

    $stmt->bindValue(':privacy_notice_version', PRIVACY_NOTICE_VERSION);
    $whatsappOptIn = ($_POST['whatsapp_opt_in'] ?? '') === '1' && message_channel_enabled('whatsapp');
    $stmt->bindValue(':whatsapp_opt_in', $whatsappOptIn ? 1 : 0, PDO::PARAM_INT);

    $registrationId = save_team_roster($pdo, $stmt, $leaderPhone, $members);
    $queued = queue_registration_messages($pdo, $registrationId, $whatsappOptIn);

    echo json_encode([
        'ok' => true,
        'id' => $registrationId,
        'public_id' => $publicId,
        'message' => 'Initial registration submitted! Our team will verify your payment screenshot shortly.'
            . (in_array('email', $queued, true) ? ' We will email your registration ID in a few minutes.' : ' Save your registration ID to check your status later.'),
    ]);
    send_messages_after_response($pdo);
} catch (TeamPhoneConflict $e) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'error' => $e->getMessage(), 'field_errors' => $e->fieldErrors]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not verify or save the roster. Please try again.']);
} catch (RuntimeException $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error while saving registration. Please check MySQL configuration.']);
}

