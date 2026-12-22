<?php
declare(strict_types=1);

/** Shared check for the judging downloads. */
require_once dirname(__DIR__) . '/session.php';
require_once __DIR__ . '/judging.php';

if (!is_admin_logged_in() || !valid_admin_token()) {
    http_response_code(403);
    exit('Please reopen the admin panel and try again.');
}
session_write_close();
