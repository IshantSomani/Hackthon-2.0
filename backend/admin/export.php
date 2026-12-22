<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/session.php';
require_once dirname(__DIR__) . '/db.php';

if (!is_admin_logged_in() || !valid_admin_token()) {
    http_response_code(403);
    exit('Please reopen the admin dashboard and try again.');
}
session_write_close();

// A missing or empty selection must never fall back to exporting all teams.
$selection = $_POST['team_ids'] ?? '';
$teamIds = is_string($selection) ? explode(',', $selection) : [];
if (!$teamIds || array_filter($teamIds, static fn($id) => !preg_match('/^[1-9][0-9]{0,9}$/D', $id))) {
    http_response_code(400);
    exit('Select at least one matching team on the dashboard.');
}
$teamIds = array_unique($teamIds);
rsort($teamIds, SORT_NUMERIC);

/** Fetch only the dashboard selection, in newest-first order. */
function export_teams(array $ids, string $select): Generator
{
    $pdo = get_db();
    foreach (array_chunk($ids, 100) as $batch) {
        $params = implode(',', array_fill(0, count($batch), '?'));
        $stmt = $pdo->prepare($select . " WHERE id IN ($params) ORDER BY id DESC");
        $stmt->execute($batch);
        yield from $stmt;
    }
}
