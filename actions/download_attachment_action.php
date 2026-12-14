<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ExamController.php';

require_staff(['Optometrist']);

$controller = new ExamController();
$file = $controller->getAttachmentFile((int) ($_GET['id'] ?? 0));

if (!$file) {
    set_flash('error', 'That file was not found.');
    redirect('views/admin/exams.php');
}

$mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['full_path']);

$downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', $file['file_name']);

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($file['full_path']));
header('Content-Disposition: inline; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
header_remove('Content-Security-Policy');
// Patient files must not be kept in shared caches
header('Cache-Control: private, no-store');

readfile($file['full_path']);
exit;
