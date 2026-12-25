<?php
declare(strict_types=1);

/**
 * Message queue for registration emails and WhatsApp messages.
 * The website only adds rows. backend/send-messages.php (cron) sends them slowly.
 * Contact details are read from the registration when sending, so they are not copied here.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/email-layout.php';

/** Waits before each retry, in seconds. After the last one the message is marked failed. */
const MESSAGE_RETRY_DELAYS = [300, 1800, 7200, 43200];

/** Seconds to wait before telling a team it is selected, so a wrong click can be undone. */
const SELECTION_MESSAGE_DELAY = 300;

/** Registrations in 10 minutes before new messages are held. MESSAGE_BURST_LIMIT in .env changes it. */
const REGISTRATION_BURST_LIMIT = 20;

/** Teams that may share a leader email before messages to it are held. */
const TEAMS_PER_EMAIL = 2;

/** This message can never be delivered as it is. Do not retry. */
final class MessageRejected extends RuntimeException {}

/** The whole channel is blocked (bad login, WhatsApp disconnected). Stop and try again later. */
final class ChannelPaused extends RuntimeException
{
    public function __construct(string $message, public int $seconds)
    {
        parent::__construct($message);
    }
}

function message_setting(string $key, string $default = ''): string
{
    $value = load_backend_env()[$key] ?? '';
    return $value !== '' ? $value : $default;
}

/** True when the channel has everything it needs in backend/.env and is not switched off. */
function message_channel_enabled(string $channel): bool
{
    return message_channel_ready($channel) && message_setting($channel === 'email' ? 'MAIL_ENABLED' : 'WHATSAPP_ENABLED', '1') !== '0';
}

function message_channel_ready(string $channel): bool
{
    $needs = [
        'email' => ['SITE_URL', 'MAIL_HOST', 'MAIL_USER', 'MAIL_PASS', 'MAIL_FROM'],
        'whatsapp' => ['SITE_URL', 'WHATSAPP_AUTH_KEY', 'WHATSAPP_INSTANCE_ID'],
    ];
    foreach ($needs[$channel] as $key) {
        if (message_setting($key) === '') {
            return false;
        }
    }
    return true;
}

/** Sending pace: messages per run (cron runs each minute) and per 24 hours. */
function message_limits(string $channel): array
{
    // WhatsApp is slower: a personal number that sends fast is more likely to be banned.
    [$prefix, $minute, $day] = $channel === 'email' ? ['MAIL', '6', '200'] : ['WHATSAPP', '2', '100'];
    return [
        min(30, max(1, (int)message_setting($prefix . '_PER_MINUTE', $minute))),
        max(1, (int)message_setting($prefix . '_PER_DAY', $day)),
    ];
}

/**
 * Why this registration's messages should wait for an organiser, or null to send them. A flood of
 * sign-ups or one address on many teams looks like an attack, and sending then could spam strangers
 * and get the mailbox or WhatsApp number banned.
 */
function registration_hold_reason(PDO $pdo, int $registrationId): ?string
{
    $limit = max(1, (int)message_setting('MESSAGE_BURST_LIMIT', (string)REGISTRATION_BURST_LIMIT));
    $since = time() - 600;
    $recent = $pdo->prepare("SELECT COUNT(DISTINCT registration_id) FROM message_queue
        WHERE template = 'registration_received' AND created_at > ? AND registration_id <> ?");
    $recent->execute([$since, $registrationId]);
    if ((int)$recent->fetchColumn() >= $limit) {
        $reason = "Held: more than {$limit} registrations in 10 minutes. Check the team is real, then release.";
        // The ones still waiting from the same flood should not go out either.
        $pdo->prepare("UPDATE message_queue SET status = 'held', last_error = ?
            WHERE template = 'registration_received' AND status = 'queued' AND created_at > ?")->execute([$reason, $since]);
        return $reason;
    }
    $same = $pdo->prepare('SELECT COUNT(*) FROM registrations other JOIN registrations mine
        ON LOWER(other.leader_email) = LOWER(mine.leader_email) AND other.id <> mine.id WHERE mine.id = ?');
    $same->execute([$registrationId]);
    $others = (int)$same->fetchColumn();
    return $others < TEAMS_PER_EMAIL ? null : "Held: this email address is on {$others} other teams. Check the team, then release.";
}

/**
 * Add one message to the queue. Returns true if it will be sent, false if it is off, already there
 * or held for review. A queue problem never fails the action that caused it.
 */
function queue_message(PDO $pdo, int $registrationId, string $channel, string $template, int $delay = 0): bool
{
    if (!message_channel_enabled($channel)) {
        return false;
    }
    try {
        $exists = $pdo->prepare('SELECT 1 FROM message_queue WHERE registration_id = ? AND channel = ? AND template = ?');
        $exists->execute([$registrationId, $channel, $template]);
        if ($exists->fetchColumn()) {
            return false;
        }
        $held = $template === 'registration_received' ? registration_hold_reason($pdo, $registrationId) : null;
        $pdo->prepare('INSERT INTO message_queue (registration_id, channel, template, status, attempts, next_attempt_at, created_at, last_error)
            VALUES (?, ?, ?, ?, 0, ?, ?, ?)')
            ->execute([$registrationId, $channel, $template, $held === null ? 'queued' : 'held', time() + $delay, time(), $held]);
        return $held === null;
    } catch (Throwable $e) {
        error_log("Could not queue {$channel} {$template} for registration {$registrationId}: " . $e->getMessage());
        return false;
    }
}

/** Queue the "registration received" messages. Returns the channels used. */
function queue_registration_messages(PDO $pdo, int $registrationId, bool $whatsappOptIn): array
{
    return array_values(array_filter(
        $whatsappOptIn ? ['email', 'whatsapp'] : ['email'],
        static fn($channel) => queue_message($pdo, $registrationId, $channel, 'registration_received')
    ));
}

/** Queue the "registration complete" messages, after the balance and final details are submitted. */
function queue_completion_messages(PDO $pdo, int $registrationId, bool $whatsappOptIn): void
{
    foreach ($whatsappOptIn ? ['email', 'whatsapp'] : ['email'] as $channel) {
        queue_message($pdo, $registrationId, $channel, 'registration_completed');
    }
}

/**
 * Selecting a team queues "you're selected, pay the balance". It waits a few minutes, so undoing
 * a wrong click cancels it. A team that already got the message never gets it twice.
 */
function queue_selection_messages(PDO $pdo, int $registrationId, bool $selected): void
{
    try {
        if (!$selected) {
            $pdo->prepare("DELETE FROM message_queue WHERE registration_id = ? AND template = 'team_selected' AND status IN ('queued', 'failed')")
                ->execute([$registrationId]);
            return;
        }
        $stmt = $pdo->prepare('SELECT is_selected, pending_amount, final_payment_done, final_submission_locked, whatsapp_opt_in_at FROM registrations WHERE id = ?');
        $stmt->execute([$registrationId]);
        $team = $stmt->fetch();
        if (!$team || !balance_is_due($team)) {
            return;
        }
        queue_message($pdo, $registrationId, 'email', 'team_selected', SELECTION_MESSAGE_DELAY);
        if ($team['whatsapp_opt_in_at']) {
            queue_message($pdo, $registrationId, 'whatsapp', 'team_selected', SELECTION_MESSAGE_DELAY);
        }
    } catch (Throwable $e) {
        error_log("Could not update selection messages for registration {$registrationId}: " . $e->getMessage());
    }
}

function balance_is_due(array $team): bool
{
    return (int)$team['is_selected'] === 1 && (float)$team['pending_amount'] > 0
        && (int)$team['final_payment_done'] === 0 && (int)$team['final_submission_locked'] === 0;
}

function selection_email(array $team): array
{
    $amount = '₹' . number_format((float)$team['pending_amount']);
    return build_email(
        $team,
        'Your team is selected: pay ' . $amount . ' to continue',
        'Your team is selected',
        "your team is selected for SU_Hackathon 2.0. Pay the remaining {$amount} to continue.",
        ['Registration ID' => $team['public_id'], 'Team' => $team['team_name'], 'Balance due' => $amount],
        'Pay the balance',
        'The page shows the UPI details. After paying, enter the transaction ID and upload your payment screenshot there. '
            . 'Check your team’s details before you submit, because they lock afterwards.'
    );
}

function registration_email(array $team): array
{
    return build_email(
        $team,
        'Registration received: ' . $team['public_id'],
        'Registration received',
        'we received your team’s registration for SU_Hackathon 2.0.',
        [
            'Registration ID' => $team['public_id'],
            'Team' => $team['team_name'],
            'Track' => $team['theme'],
            'Problem statement' => $team['ps_no'] . ' – ' . $team['ps_name'],
            'Initial fee' => '₹' . number_format((float)$team['initial_amount_paid']) . ' (we are checking your receipt)',
        ],
        'Check your status',
        'We will check your payment and review your idea. If your team is selected, you can pay the remaining ₹'
            . number_format((float)$team['pending_amount']) . ' using the link above.'
    );
}

/** Sent once the team has submitted the balance payment and its final details. */
function completion_email(array $team): array
{
    $amount = '₹' . number_format((float)$team['final_amount_paid']);
    return build_email(
        $team,
        'Registration complete: ' . $team['public_id'],
        'Registration complete',
        'your team has completed its registration for SU_Hackathon 2.0.',
        [
            'Registration ID' => $team['public_id'],
            'Team' => $team['team_name'],
            'Track' => $team['theme'],
            'Problem statement' => $team['ps_no'] . ' – ' . $team['ps_name'],
            'Balance paid' => $amount . ' (we are checking your receipt)',
        ],
        'View your registration',
        'We will check your payment. Your team’s details are now locked. See you at Sangam University on 20–21 February 2027.'
    );
}

/** One message as HTML and plain text. The HTML layout is in email-layout.php. */
function build_email(array $team, string $subject, string $heading, string $intro, array $rows, string $button, string $next): array
{
    $siteUrl = message_setting('SITE_URL');
    $link = rtrim($siteUrl, '/') . '/confirm?ref=' . rawurlencode($team['public_id']);
    $private = 'Keep your registration ID private. Anyone who has it can open your team’s details.';
    $hello = "Hi {$team['leader_name']}, {$intro}";

    $text = "{$hello}\n\n";
    foreach ($rows as $label => $value) {
        $text .= "{$label}: {$value}\n";
    }
    $text .= "\n{$button}: {$link}\n\n{$next}\n\n{$private}\n\nSU_Hackathon 2.0, Sangam University, Bhilwara\nQuestions? Reply to this email.\n";

    $html = email_layout($siteUrl, $heading, $hello, $rows, $button, $link, $next, $private, 'Balance due');

    // 'body' is the message without the email signature, for WhatsApp.
    $body = substr($text, 0, strpos($text, "\n\nSU_Hackathon 2.0, Sangam University"));

    return ['subject' => $subject, 'html' => $html, 'text' => $text, 'body' => $body];
}

/** Sent from Admin > Messages to check the settings. */
function test_email(): array
{
    $line = 'Email sending from the SU_Hackathon 2.0 website works.';
    return [
        'subject' => 'Test email from SU_Hackathon 2.0',
        'html' => email_layout(message_setting('SITE_URL'), 'Test email', $line),
        'text' => $line,
    ];
}

function send_email_message(array $team): string
{
    static $mail = null;
    foreach (['Exception', 'PHPMailer', 'SMTP'] as $file) {
        require_once __DIR__ . "/vendor/phpmailer/{$file}.php";
    }
    if ($mail === null) {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = message_setting('MAIL_HOST');
        $mail->Port = (int)message_setting('MAIL_PORT', '587');
        $mail->SMTPAuth = true;
        $mail->Username = message_setting('MAIL_USER');
        $mail->Password = message_setting('MAIL_PASS');
        $mail->SMTPSecure = $mail->Port === 465 ? 'ssl' : 'tls';
        $mail->Timeout = 15;
        $mail->SMTPKeepAlive = true;
        $mail->CharSet = 'UTF-8';
        $mail->XMailer = ' ';
        $mail->setFrom(message_setting('MAIL_FROM'), message_setting('MAIL_FROM_NAME', 'SU_Hackathon 2.0'));
        $mail->addReplyTo(message_setting('MAIL_REPLY_TO', message_setting('MAIL_FROM')));
        $mail->addCustomHeader('Auto-Submitted', 'auto-generated');
        // The Message-ID should use the sending domain, not the server's own name.
        $mail->Hostname = substr(strrchr(message_setting('MAIL_FROM'), '@') ?: '@localhost', 1);
    }

    $content = match ($team['template']) {
        'test' => test_email(),
        'team_selected' => selection_email($team),
        'registration_completed' => completion_email($team),
        default => registration_email($team),
    };
    try {
        if (!$mail->getSMTPInstance()->connected()) {
            try {
                $mail->smtpConnect();
            } catch (PHPMailer\PHPMailer\Exception $e) {
                throw new ChannelPaused('Could not sign in to the mail server: ' . $e->getMessage(), 900);
            }
        }
        $mail->clearAddresses();
        $mail->addAddress($team['leader_email'], $team['leader_name']);
        $mail->Subject = $content['subject'];
        $mail->isHTML(true);
        $mail->Body = $content['html'];
        $mail->AltBody = $content['text'];
        $mail->send();
        return $mail->getLastMessageID();
    } catch (PHPMailer\PHPMailer\Exception $e) {
        // Replies starting with 5 are permanent (unknown mailbox, refused content).
        $code = (string)($mail->getSMTPInstance()->getError()['smtp_code'] ?? '');
        $mail->smtpClose();
        if (str_starts_with($code, '5')) {
            throw new MessageRejected($e->getMessage());
        }
        throw new RuntimeException($e->getMessage());
    }
}

function whatsapp_text(array $team): string
{
    if ($team['template'] === 'test') {
        return 'This is a test from the SU_Hackathon 2.0 website. WhatsApp sending works.';
    }
    // Keep typed values on one line without formatting marks, so they cannot change the message's layout.
    foreach (['leader_name', 'team_name', 'theme', 'ps_no', 'ps_name'] as $key) {
        $team[$key] = trim(preg_replace('/[\s*_~`]+/u', ' ', (string)($team[$key] ?? '')));
    }
    // The same wording and details as the email.
    $content = match ($team['template']) {
        'team_selected' => selection_email($team),
        'registration_completed' => completion_email($team),
        default => registration_email($team),
    };
    $help = email_site()['email'] ?? '';
    return "*SU_Hackathon 2.0*\n\n" . $content['body']
        . "\n\nYou are getting this because you chose WhatsApp updates when registering."
        . ($help === '' ? '' : " Questions? Email {$help}");
}

/** Sends through the facesoft.in WhatsApp API: POST AUTH_KEY, instance_id, phone, message, format. */
function send_whatsapp_message(array $team): string
{
    $key = message_setting('WHATSAPP_AUTH_KEY');
    $curl = curl_init(message_setting('WHATSAPP_API_URL', 'https://facesoft.in/sendMessage.php'));
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'AUTH_KEY' => $key,
            'instance_id' => message_setting('WHATSAPP_INSTANCE_ID'),
            'phone' => '91' . preg_replace('/\D/', '', $team['leader_phone']),
            'message' => whatsapp_text($team),
            'format' => 'json',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 40,
    ]);
    $body = curl_exec($curl);
    if ($body === false) {
        // Once the request was handed over, a retry could send the message twice.
        if (curl_getinfo($curl, CURLINFO_REQUEST_SIZE) > 0) {
            throw new MessageRejected('The WhatsApp API did not answer. Check whether the message arrived before retrying.');
        }
        throw new ChannelPaused('Could not reach the WhatsApp API: ' . curl_error($curl), 300);
    }
    return read_whatsapp_reply((string)$body, (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $key);
}

/** The API answers HTTP 200 even for errors, as plain text or JSON, so the wording decides. */
function read_whatsapp_reply(string $body, int $http, string $key): string
{
    $reply = trim(preg_replace('/\s+/u', ' ', strip_tags($body)) ?? '');
    $reply = mb_substr($key !== '' ? str_replace($key, '[key]', $reply) : $reply, 0, 300);
    $data = json_decode($body, true);
    $status = is_array($data) ? strtolower(var_export($data['status'] ?? $data['success'] ?? null, true)) : '';
    $status = trim($status, "'");

    if ($http !== 200) {
        throw new ChannelPaused("WhatsApp API error (HTTP {$http}): {$reply}", 900);
    }
    // A clear success wins, because the reply may repeat our own message text.
    if (in_array($status, ['true', 'success', 'ok', 'sent', '1', '200'], true)) {
        return is_scalar($data['message_id'] ?? null) ? (string)$data['message_id'] : '';
    }
    // Account or connection problems affect every message, so stop and try again later.
    if (preg_match('/expired|suspend|unauthori[sz]ed|not connected|disconnected|logged ?out|scan|(invalid|wrong|missing).{0,20}(auth|key|instance)|(auth|key|instance).{0,20}(invalid|wrong|missing|not found)|limit (reached|exceeded)|insufficient|(balance|credits?) (is |are )?(low|over|exhausted|expired)/i', $reply)) {
        throw new ChannelPaused("WhatsApp API: {$reply}", 3600);
    }
    if (in_array($status, ['false', 'error', 'failed', 'fail', '0'], true)
        || preg_match('/\b(not|fail\w*|error|invalid|unable|unregistered)\b/i', $reply)) {
        throw new MessageRejected("WhatsApp API: {$reply}");
    }
    $successText = message_setting('WHATSAPP_SUCCESS_TEXT');
    if (preg_match('/\b(success\w*|sent|queued|submitted)\b/i', $reply)
        || ($successText !== '' && stripos($reply, $successText) !== false)) {
        return '';
    }
    throw new MessageRejected("Unrecognised reply. Check whether the message arrived before retrying: {$reply}");
}

/** Send what is due on one channel, with only one sender at a time. */
function run_message_channel(PDO $pdo, string $channel, ?int $max = null): string
{
    if (!message_channel_enabled($channel)) {
        return 'off, or not set up in Admin > Messages';
    }
    $lock = "CONCAT('su.messages.{$channel}.', MD5(DATABASE()))";
    if ((int)$pdo->query("SELECT GET_LOCK({$lock}, 0)")->fetchColumn() !== 1) {
        return 'another run is still sending';
    }
    try {
        return send_due_messages($pdo, $channel, max: $max) . ' sent';
    } finally {
        $pdo->query("SELECT RELEASE_LOCK({$lock})")->closeCursor();
    }
}

/** When the scheduled job last ran, as Unix time. 0 means never. */
function message_job_last_run(PDO $pdo): int
{
    return (int)$pdo->query("SELECT ran_at FROM job_runs WHERE name = 'messages'")->fetchColumn();
}

/**
 * Without a scheduled job, the site sends waiting messages itself: after a page has been
 * delivered, it sends at most one per channel, so nobody waits. Call it last on a page.
 */
function send_messages_after_response(PDO $pdo): void
{
    if (!function_exists('fastcgi_finish_request')) {
        return;
    }
    try {
        if (message_job_last_run($pdo) > time() - 180) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        ignore_user_abort(true);
        fastcgi_finish_request();
        foreach (['email', 'whatsapp'] as $channel) {
            run_message_channel($pdo, $channel, 1);
        }
    } catch (Throwable $e) {
        error_log('Could not send waiting messages: ' . $e->getMessage());
    }
}

/** Names shown in the admin panel. */
const MESSAGE_CHANNELS = ['email' => 'Email', 'whatsapp' => 'WhatsApp'];
const MESSAGE_TEMPLATES = ['registration_received' => 'Registration received', 'team_selected' => 'Selected, balance due', 'registration_completed' => 'Registration complete'];
const MESSAGE_STATES = ['held' => 'Held', 'queued' => 'Waiting', 'sending' => 'Sending', 'sent' => 'Sent', 'failed' => 'Failed'];

/** Send what is due on one channel. Returns the number sent. */
function send_due_messages(PDO $pdo, string $channel, ?callable $send = null, ?callable $wait = null, ?int $max = null): int
{
    if (!message_channel_enabled($channel)) {
        return 0;
    }
    $send ??= $channel === 'email' ? 'send_email_message' : 'send_whatsapp_message';
    $wait ??= 'usleep';
    [$perRun, $perDay] = message_limits($channel);

    // A row left in "sending" means an earlier run stopped halfway. It may have been sent, so never repeat it automatically.
    $pdo->prepare("UPDATE message_queue SET status = 'failed', last_error = 'Stopped while sending. Check whether it arrived before retrying.'
        WHERE channel = ? AND status = 'sending'")->execute([$channel]);

    $count = $pdo->prepare("SELECT COUNT(*) FROM message_queue WHERE channel = ? AND status = 'sent' AND sent_at > ?");
    $count->execute([$channel, time() - 86400]);
    $room = min($perRun, $perDay - (int)$count->fetchColumn());
    if ($max !== null) {
        // Page visits are not a minute apart like the scheduled job, so count the last minute too.
        $count->execute([$channel, time() - 60]);
        $room = min($room, $max, $perRun - (int)$count->fetchColumn());
    }
    if ($room < 1) {
        return 0;
    }

    $due = $pdo->prepare("SELECT q.id AS queue_id, q.attempts, q.template, r.public_id, r.team_name, r.leader_name, r.leader_email, r.leader_phone,
            r.theme, r.ps_no, r.ps_name, r.initial_amount_paid, r.pending_amount, r.final_amount_paid, r.whatsapp_opt_in_at,
            r.is_selected, r.final_payment_done, r.final_submission_locked
        FROM message_queue q JOIN registrations r ON r.id = q.registration_id
        WHERE q.channel = ? AND q.status = 'queued' AND q.next_attempt_at <= ?
        ORDER BY q.next_attempt_at, q.id LIMIT {$room}");
    $due->execute([$channel, time()]);
    $claim = $pdo->prepare("UPDATE message_queue SET status = 'sending', attempts = attempts + 1 WHERE id = ? AND status = 'queued'");
    $finish = $pdo->prepare('UPDATE message_queue SET status = ?, next_attempt_at = ?, sent_at = ?, provider_id = ?, last_error = ? WHERE id = ?');

    $sent = 0;
    foreach ($due->fetchAll() as $i => $row) {
        $id = (int)$row['queue_id'];
        if ($row['template'] === 'team_selected' && !balance_is_due($row)) {
            $finish->execute(['failed', time(), null, null, 'Not sent: the team is no longer selected or has already submitted its balance.', $id]);
            continue;
        }
        if ($i > 0) {
            // Spread this minute's messages out, with a little variation.
            $wait((int)(45_000_000 / $perRun * random_int(80, 110) / 100));
        }
        $claim->execute([$id]);
        if ($claim->rowCount() !== 1) {
            continue;
        }
        if ($channel === 'whatsapp' && !$row['whatsapp_opt_in_at']) {
            $finish->execute(['failed', time(), null, null, 'The team did not opt in to WhatsApp messages.', $id]);
            continue;
        }
        try {
            $providerId = $send($row);
            $finish->execute(['sent', time(), time(), mb_substr($providerId, 0, 190), null, $id]);
            $sent++;
        } catch (ChannelPaused $e) {
            // Not this message's fault: give the attempt back and hold the whole channel.
            $pdo->prepare("UPDATE message_queue SET status = 'queued', attempts = attempts - 1, last_error = ? WHERE id = ?")
                ->execute([mb_substr($e->getMessage(), 0, 500), $id]);
            $pdo->prepare("UPDATE message_queue SET next_attempt_at = ? WHERE channel = ? AND status = 'queued' AND next_attempt_at < ?")
                ->execute([time() + $e->seconds, $channel, time() + $e->seconds]);
            error_log("Messages on {$channel} paused: " . $e->getMessage());
            break;
        } catch (Throwable $e) {
            $delay = $e instanceof MessageRejected ? null : (MESSAGE_RETRY_DELAYS[(int)$row['attempts']] ?? null);
            $finish->execute([$delay === null ? 'failed' : 'queued', time() + (int)$delay, null, null, mb_substr($e->getMessage(), 0, 500), $id]);
        }
    }
    return $sent;
}
