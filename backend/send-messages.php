<?php
declare(strict_types=1);

/**
 * Sends queued registration emails and WhatsApp messages. Best run every minute with cron:
 *   * * * * * php /path/to/site/backend/send-messages.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/messages.php';

$channel = $argv[1] ?? '';
if (!in_array($channel, ['', 'email', 'whatsapp'], true)) {
    fwrite(STDERR, "Usage: php send-messages.php [email|whatsapp]\n");
    exit(1);
}

$pdo = get_db();
$pdo->prepare('REPLACE INTO job_runs (name, ran_at) VALUES (?, ?)')->execute(['messages', time()]);
foreach ($channel !== '' ? [$channel] : ['email', 'whatsapp'] as $name) {
    echo "{$name}: " . run_message_channel($pdo, $name) . "\n";
}
