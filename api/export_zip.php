<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/admin/export.php';

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    echo 'PHP ZipArchive extension is not enabled. Enable extension=zip in php.ini.';
    exit;
}

function mime_to_ext(?string $mime): string
{
    return match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        default => 'bin',
    };
}

$rows = export_teams($teamIds, "
    SELECT
        id, team_name,
        initial_payment_screenshot, initial_payment_screenshot_mime,
        final_payment_screenshot, final_payment_screenshot_mime,
        solution_document, solution_document_name, solution_document_mime
    FROM registrations
");

$tmpZip = tempnam(sys_get_temp_dir(), 'su_zip_');
$zip = new ZipArchive();
if ($zip->open($tmpZip, ZipArchive::OVERWRITE) !== true) {
    http_response_code(500);
    echo 'Failed to create ZIP archive.';
    exit;
}

$fileCount = 0;
foreach ($rows as $r) {
    $safeTeam = preg_replace('/[^a-zA-Z0-9_-]+/', '-', trim((string)$r['team_name']));
    $safeTeam = trim($safeTeam, '-') ?: 'team';
    $folder = sprintf('team-%d_%s/', (int)$r['id'], $safeTeam);

    if (!empty($r['initial_payment_screenshot'])) {
        $ext = mime_to_ext($r['initial_payment_screenshot_mime']);
        $zip->addFromString($folder . 'initial_payment.' . $ext, $r['initial_payment_screenshot']);
        $fileCount++;
    }

    if (!empty($r['final_payment_screenshot'])) {
        $ext = mime_to_ext($r['final_payment_screenshot_mime']);
        $zip->addFromString($folder . 'final_payment.' . $ext, $r['final_payment_screenshot']);
        $fileCount++;
    }

    if (!empty($r['solution_document'])) {
        $docName = !empty($r['solution_document_name'])
            ? basename((string)$r['solution_document_name'])
            : ('solution.' . mime_to_ext($r['solution_document_mime']));
        $zip->addFromString($folder . $docName, $r['solution_document']);
        $fileCount++;
    }
}

if ($fileCount === 0) {
    $zip->addFromString('README.txt', 'No uploaded files for the selected teams.');
}

$zip->close();

$downloadName = 'sangam-hackathon-files-' . date('Y-m-d') . '.zip';
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($tmpZip));

readfile($tmpZip);
@unlink($tmpZip);

