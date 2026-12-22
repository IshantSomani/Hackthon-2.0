<?php
declare(strict_types=1);

/**
 * Simple .env loader + session-based Admin authentication.
 */

function load_backend_env(): array
{
    static $env = null;
    if ($env !== null) {
        return $env;
    }

    $env = [];
    $envPath = __DIR__ . '/.env';
    if (!is_file($envPath)) {
        return $env;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $env;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || $trimmed[0] === '#') {
            continue;
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        $env[$key] = $val;
    }

    return $env;
}

function ensure_admin_session(): void
{
    if (!headers_sent()) {
        header_remove('X-Powered-By');
    }
    if (session_status() === PHP_SESSION_NONE) {
        session_name('su_sid');
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function is_admin_logged_in(): bool
{
    ensure_admin_session();
    return !empty($_SESSION['su_admin_authed']);
}

function attempt_admin_login(string $email, string $password): bool
{
    ensure_admin_session();
    $env = load_backend_env();
    $expectedEmail = $env['ADMIN_EMAIL'] ?? '';
    $expectedPass  = $env['ADMIN_PASSWORD'] ?? '';

    if ($expectedEmail === '' || $expectedPass === '') {
        return false;
    }

    $okEmail = hash_equals(strtolower($expectedEmail), strtolower(trim($email)));
    $okPass  = hash_equals($expectedPass, $password);

    if ($okEmail && $okPass) {
        session_regenerate_id(true);
        $_SESSION['su_admin_authed'] = true;
        $_SESSION['su_admin_email']  = $expectedEmail;
        return true;
    }

    return false;
}

function logout_admin(): void
{
    ensure_admin_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

