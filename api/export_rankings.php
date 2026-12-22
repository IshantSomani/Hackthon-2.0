<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/judging/export.php';

$rankings = team_rankings(get_db());
$rankIn = [];
foreach (['theme', 'ps_no'] as $field) {
    foreach (group_rankings($rankings, $field, $field) as $group) {
        foreach ($group['teams'] as $id => $team) {
            $rankIn[$field][$id] = $team['rank'] ?? '';
        }
    }
}
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="hackathon-rankings-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
judging_csv($out, ['Rank', 'Rank in track', 'Rank in problem', 'Registration ID', 'Team', 'College', 'Category', 'Track', 'Problem code', 'Problem', 'Average score', 'Judges submitted',
    ...array_map(static fn($c) => "$c[0] average ($c[1])", array_values(JUDGING_CRITERIA))]);
foreach ($rankings as $id => $team) {
    $count = count($team['scores']);
    judging_csv($out, [$team['rank'] ?? '', $rankIn['theme'][$id], $rankIn['ps_no'][$id], $team['public_id'], $team['team_name'], $team['college'], $team['category'], $team['theme'], $team['ps_no'], $team['ps_name'],
        $team['average'] ?? '', $count,
        ...array_map(static fn($key) => $count ? round(array_sum(array_column($team['scores'], 'score_' . $key)) / $count, 2) : '', array_keys(JUDGING_CRITERIA))]);
}
