<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__) . '/backend/db.php';
require_once dirname(__DIR__) . '/backend/roster.php';
require_once dirname(__DIR__) . '/backend/rate-limits.php';
require_once dirname(__DIR__) . '/backend/messages.php';

function clean_str(?string $v, int $max = 255): string
{
    return mb_substr(trim((string)($v ?? '')), 0, $max, 'UTF-8');
}

function read_final_screenshot(): array
{
    if (!isset($_FILES['final_payment_screenshot']) || $_FILES['final_payment_screenshot']['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Please upload your pending payment screenshot.');
    }
    $file = $_FILES['final_payment_screenshot'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed for final payment screenshot (code ' . (int)$file['error'] . ').');
    }
    if ($file['size'] <= 0 || $file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Payment screenshot must be 5 MB or less.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: 'application/octet-stream';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new RuntimeException('Payment screenshot must be JPG, PNG, or WEBP.');
    }
    $bytes = file_get_contents($file['tmp_name']);
    if ($bytes === false) {
        throw new RuntimeException('Could not read uploaded screenshot.');
    }
    return [$bytes, $mime];
}

function is_team_locked(array $row): bool
{
    return (int)($row['final_submission_locked'] ?? 0) === 1
        || (int)($row['final_payment_done'] ?? 0) === 1
        || in_array((string)($row['payment_status'] ?? ''), ['final_submitted', 'completed'], true);
}

try {
    $pdo = get_db();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $ref = clean_str($_GET['ref'] ?? '', 32);
        $id = (int)($_GET['id'] ?? 0);
        $email = clean_str($_GET['email'] ?? '', 190);

        // A lookup returns names and phone numbers, so limit guessing.
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if ($wait = rate_limit_wait($pdo, 'pending_lookup', $ip)) {
            header('Retry-After: ' . $wait);
            http_response_code(429);
            echo json_encode(['ok' => false, 'error' => "Too many lookups. Please wait {$wait} seconds and try again.", 'retry_after' => $wait]);
            exit;
        }
        count_failed_attempt($pdo, 'pending_lookup', $ip);

        if ($ref !== '') {
            $stmt = $pdo->prepare("
                SELECT id, public_id, team_name, college, leader_name, leader_email, leader_phone,
                       theme, ps_no, ps_name, member_index,
                       a1_name, a1_phone, a2_name, a2_phone, a3_name, a3_phone,
                       a4_name, a4_phone, a5_name, a5_phone,
                       initial_amount_paid, pending_amount, total_amount, payment_status, final_transaction_id,
                       is_verified, is_selected, final_payment_done, is_confirmed, final_submission_locked
                FROM registrations
                WHERE public_id = :ref
                LIMIT 1
            ");
            $stmt->execute([':ref' => strtoupper($ref)]);
        } elseif ($id > 0 && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $stmt = $pdo->prepare("
                SELECT id, public_id, team_name, college, leader_name, leader_email, leader_phone,
                       theme, ps_no, ps_name, member_index,
                       a1_name, a1_phone, a2_name, a2_phone, a3_name, a3_phone,
                       a4_name, a4_phone, a5_name, a5_phone,
                       initial_amount_paid, pending_amount, total_amount, payment_status, final_transaction_id,
                       is_verified, is_selected, final_payment_done, is_confirmed, final_submission_locked
                FROM registrations
                WHERE id = :id AND LOWER(leader_email) = LOWER(:email)
                LIMIT 1
            ");
            $stmt->execute([':id' => $id, ':email' => $email]);
        } else {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Please enter your Public Registration ID (e.g. SUH-XXXXXXXX).']);
            exit;
        }

        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'No registration found for this Public Registration ID.']);
            exit;
        }

        echo json_encode(['ok' => true, 'team' => $row]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
        exit;
    }

    $ref = clean_str($_POST['public_id'] ?? '', 32);
    if ($ref === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Public Registration ID is required.']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT id, public_id, is_selected, final_payment_done, final_submission_locked, payment_status, pending_amount, whatsapp_opt_in_at
        FROM registrations
        WHERE public_id = :ref
        LIMIT 1
    ");
    $stmt->execute([':ref' => strtoupper($ref)]);
    $team = $stmt->fetch();

    if (!$team) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'No registration found for this Public Registration ID.']);
        exit;
    }
    if (!(int)$team['is_selected']) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Your team idea is not marked as selected yet. Pending payment opens after idea selection.']);
        exit;
    }
    if (is_team_locked($team)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Your pending payment and team details have already been submitted and locked. Only viewing is permitted.']);
        exit;
    }

    // Only allow updating contact details, team members (4-5), and pending payment info
    $leaderEmail = clean_str($_POST['leader_email'] ?? '', 190);
    $leaderPhoneDigits = preg_replace('/\D/', '', clean_str($_POST['leader_phone'] ?? '', 25));
    try {
        [$memberIndex, $members] = validate_roster($_POST);
    } catch (InvalidArgumentException $e) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }
    $finalTxnId = clean_str($_POST['final_transaction_id'] ?? '', 35);

    if (!filter_var($leaderEmail, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please enter a valid leader email address.']);
        exit;
    }
    if (!preg_match('/^\d{10}$/', $leaderPhoneDigits)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Leader Phone must be a valid 10-digit mobile number.']);
        exit;
    }

    if (!preg_match('/^[A-Za-z0-9_-]{12,35}$/', $finalTxnId)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'UPI / Transaction ID must be 12 to 35 characters (letters, numbers, - or _).']);
        exit;
    }
    if (empty($_POST['confirm_terms'])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please confirm the declaration before submitting.']);
        exit;
    }

    [$shotBytes, $shotMime] = read_final_screenshot();

    // Atomic DB-side lock guard prevents race conditions or direct replay edits
    $upd = $pdo->prepare("
        UPDATE registrations
        SET leader_email = :leader_email,
            leader_phone = :leader_phone,
            member_index = :member_index,
            a1_name = :a1_name, a1_phone = :a1_phone,
            a2_name = :a2_name, a2_phone = :a2_phone,
            a3_name = :a3_name, a3_phone = :a3_phone,
            a4_name = :a4_name, a4_phone = :a4_phone,
            a5_name = :a5_name, a5_phone = :a5_phone,
            a6_name = NULL, a6_phone = NULL,
            final_amount_paid = :final_amount_paid,
            final_transaction_id = :txn,
            final_payment_screenshot = :shot,
            final_payment_screenshot_mime = :mime,
            payment_status = 'final_submitted',
            final_submission_locked = 1
        WHERE id = :id
          AND is_selected = 1
          AND final_submission_locked = 0
          AND final_payment_done = 0
          AND payment_status NOT IN ('final_submitted', 'completed')
    ");

    $upd->bindValue(':leader_email', $leaderEmail);
    $upd->bindValue(':leader_phone', $leaderPhoneDigits);
    $upd->bindValue(':member_index', $memberIndex, PDO::PARAM_INT);
    for ($i = 1; $i <= 5; $i++) {
        $upd->bindValue(":a{$i}_name", $members["a{$i}_name"]);
        $upd->bindValue(":a{$i}_phone", $members["a{$i}_phone"]);
    }
    $upd->bindValue(':final_amount_paid', number_format((float)$team['pending_amount'], 2, '.', ''));
    $upd->bindValue(':txn', $finalTxnId);
    $upd->bindValue(':shot', $shotBytes, PDO::PARAM_LOB);
    $upd->bindValue(':mime', $shotMime);
    $upd->bindValue(':id', (int)$team['id'], PDO::PARAM_INT);
    save_team_roster($pdo, $upd, $leaderPhoneDigits, $members, (int)$team['id']);

    if ($upd->rowCount() !== 1) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Your pending payment and team details are already locked. No further changes are allowed.']);
        exit;
    }

    queue_completion_messages($pdo, (int)$team['id'], (bool)$team['whatsapp_opt_in_at']);
    echo json_encode([
        'ok' => true,
        'message' => 'Pending payment & updated team details submitted and locked! Our team will verify your ₹' . number_format((float)$team['pending_amount'], 0) . ' receipt shortly.',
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
    echo json_encode(['ok' => false, 'error' => 'Server error while saving pending payment.']);
}
