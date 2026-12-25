<?php
declare(strict_types=1);

// Judges often share one Wi-Fi address, so sign-in allows more tries over a short time.
const RATE_LIMITS = [
    'register' => ['label' => 'Registration', 'attempts' => 5, 'seconds' => 600],
    'roster_check' => ['label' => 'Roster check', 'attempts' => 30, 'seconds' => 600],
    'pending_lookup' => ['label' => 'Balance payment lookup', 'attempts' => 30, 'seconds' => 600],
    'admin_login' => ['label' => 'Admin sign-in', 'attempts' => 10, 'seconds' => 600],
    'judge_login' => ['label' => 'Judge sign-in', 'attempts' => 10, 'seconds' => 600],
];

/** Seconds until this address may try again. 0 means now. */
function rate_limit_wait(PDO $pdo, string $endpoint, string $ip): int
{
    $rule = RATE_LIMITS[$endpoint];
    $stmt = $pdo->prepare('SELECT attempts, UNIX_TIMESTAMP(window_start) AS started FROM rate_limits WHERE ip_address = ? AND endpoint = ?');
    $stmt->execute([$ip, $endpoint]);
    $row = $stmt->fetch();
    return $row && $row['attempts'] >= $rule['attempts'] ? max(0, (int)$row['started'] + $rule['seconds'] - time()) : 0;
}

/** Count one attempt. */
function count_failed_attempt(PDO $pdo, string $endpoint, string $ip): void
{
    $pdo->prepare('DELETE FROM rate_limits WHERE ip_address = ? AND endpoint = ? AND UNIX_TIMESTAMP(window_start) <= ?')
        ->execute([$ip, $endpoint, time() - RATE_LIMITS[$endpoint]['seconds']]);
    $stmt = $pdo->prepare('UPDATE rate_limits SET attempts = attempts + 1 WHERE ip_address = ? AND endpoint = ?');
    $stmt->execute([$ip, $endpoint]);
    if (!$stmt->rowCount()) {
        $pdo->prepare('INSERT INTO rate_limits (ip_address, endpoint, attempts, window_start) VALUES (?, ?, 1, CURRENT_TIMESTAMP)')
            ->execute([$ip, $endpoint]);
    }
}

function clear_attempts(PDO $pdo, string $endpoint, string $ip): void
{
    $pdo->prepare('DELETE FROM rate_limits WHERE ip_address = ? AND endpoint = ?')->execute([$ip, $endpoint]);
}

function wait_message(int $seconds): string
{
    $minutes = (int)ceil($seconds / 60);
    return "Too many wrong passwords. Try again in $minutes " . ($minutes === 1 ? 'minute.' : 'minutes.');
}
