<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/auth.php';
if (!is_admin_logged_in()) {
    http_response_code(403);
    echo 'Unauthorized. Please sign in at admin.php.';
    exit;
}

require_once dirname(__DIR__) . '/backend/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = $_GET['type'] ?? '';

$map = [
    'payment' => [
        'blob' => 'initial_payment_screenshot',
        'mime' => 'initial_payment_screenshot_mime',
        'name' => null,
    ],
    'final_payment' => [
        'blob' => 'final_payment_screenshot',
        'mime' => 'final_payment_screenshot_mime',
        'name' => null,
    ],
    'document' => [
        'blob' => 'solution_document',
        'mime' => 'solution_document_mime',
        'name' => 'solution_document_name',
    ],
];

if ($id <= 0 || !isset($map[$type])) {
    http_response_code(400);
    echo 'Invalid file request.';
    exit;
}

$cfg = $map[$type];
$cols = $cfg['blob'] . ', ' . $cfg['mime'] . ($cfg['name'] ? ', ' . $cfg['name'] : '');

$pdo = get_db();
$stmt = $pdo->prepare("SELECT {$cols} FROM registrations WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row || empty($row[$cfg['blob']])) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

$mime = $row[$cfg['mime']] ?: 'application/octet-stream';
$filename = $cfg['name'] && !empty($row[$cfg['name']]) ? $row[$cfg['name']] : ($type . '-' . $id);
$disposition = isset($_GET['download']) ? 'attachment' : 'inline';

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition . '; filename="' . str_replace('"', '', basename($filename)) . '"');
header('Content-Length: ' . strlen($row[$cfg['blob']]));

echo $row[$cfg['blob']];

