<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PrescriptionController.php';

require_staff(['Optometrist']);

$file = (new PrescriptionController())->getUploadFile((int) ($_GET['id'] ?? 0));

if (!$file) {
    set_flash('error', 'That file was not found.');
    redirect('views/admin/prescriptions.php');
}

$mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['full_path']);

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($file['full_path']));
header('Content-Disposition: inline; filename="' . $file['file_name'] . '"');
header('X-Content-Type-Options: nosniff');
header_remove('Content-Security-Policy');
header('Cache-Control: private, no-store');

readfile($file['full_path']);
exit;
