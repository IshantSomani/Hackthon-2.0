<?php
declare(strict_types=1);

/**
 * Start of every signed-in judging panel page. Sets $pdo, $judge, $teams (keyed by
 * registration ID) and $scores (this judge's, for those teams only).
 */
require_once dirname(__DIR__) . '/session.php';
require_once __DIR__ . '/judging.php';

try {
    $pdo = get_db();
    $judge = current_judge($pdo) ?? admin_redirect($panelUrl);
    $teams = judging_teams($pdo);
    $scores = array_intersect_key(scores_by_judge($pdo, (int)$judge['id']), $teams);
} catch (PDOException $e) {
    http_response_code(503);
    exit('Judging is unavailable right now. Go back to keep what you typed, then try again in a moment.');
}
$notice = $_SESSION['judge_notice'] ?? '';
unset($_SESSION['judge_notice']);
