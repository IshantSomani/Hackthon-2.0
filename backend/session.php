<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
ensure_admin_session();
header('Cache-Control: no-store');

$script = $_SERVER['SCRIPT_NAME'] ?? '/admin.php';
$base = preg_replace('~/(?:admin/(?:dashboard|challenges|rate-limits|messages|results|ranking|themes|problems|team|judges|tasks)|admin|panel/score|panel)(?:\.php)?$~', '/', $script);
$base = '/' . ltrim($base, '/');
$loginUrl = $base . 'admin';
$dashboardUrl = $base . 'admin/dashboard';
$panelUrl = $base . 'panel';
$_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));

function admin_escape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_redirect(string $target): never
{
    header('Location: ' . $target, true, 303);
    exit;
}

function admin_token(): string
{
    return '<input type="hidden" name="csrf" value="' . $_SESSION['admin_csrf'] . '">';
}

function valid_admin_token(): bool
{
    return is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['admin_csrf'], $_POST['csrf']);
}
