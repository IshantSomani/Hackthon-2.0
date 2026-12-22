<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/judging/export.php';

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    exit('ZIP files are not available on this server. Turn on the PHP zip extension, or export the rankings instead.');
}
$pdo = get_db();
$teams = judging_teams($pdo);
$path = tempnam(sys_get_temp_dir(), 'judges');
$zip = new ZipArchive();
$zip->open($path, ZipArchive::OVERWRITE);

$summary = fopen('php://temp', 'r+');
fwrite($summary, "\xEF\xBB\xBF");
judging_csv($summary, ['Judge code', 'Judge', 'Active', 'Teams submitted', 'Teams in total']);
foreach (judge_accounts($pdo) as $judge) {
    $scores = array_intersect_key(scores_by_judge($pdo, (int)$judge['id']), $teams);
    $name = trim(preg_replace('/[^\p{L}\p{M}\p{N}._-]+/u', '-', $judge['judge_code'] . '-' . $judge['name']), '-');
    $zip->addFromString($name . '.csv', judge_sheet($teams, $scores));
    judging_csv($summary, [$judge['judge_code'], $judge['name'], $judge['is_active'] ? 'Yes' : 'No',
        count(array_filter($scores, static fn($s) => $s['status'] === 'submitted')), count($teams)]);
}
rewind($summary);
$zip->addFromString('summary.csv', stream_get_contents($summary));
$zip->close();

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="hackathon-judges-' . date('Y-m-d') . '.zip"');
header('Content-Length: ' . filesize($path));
readfile($path);
unlink($path);
