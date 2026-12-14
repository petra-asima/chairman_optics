<?php
// Sends one uploaded prescription (photo or PDF) to the browser.
// The files are in uploads/, which .htaccess blocks from direct access,
// so this page is the only way to open them, and it checks the role first.
// It only reads, so a GET request is fine here.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PrescriptionController.php';

// Only Optometrists (and the Admin) read clinical files, as for exam attachments
require_staff(['Optometrist']);

$file = (new PrescriptionController())->getUploadFile((int) ($_GET['id'] ?? 0));

if (!$file) {
    set_flash('error', 'That file was not found.');
    redirect('views/admin/prescriptions.php');
}

// The real file type, read from the file itself
$mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['full_path']);

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($file['full_path']));
// "inline" opens PDFs and pictures in the browser; staff can still save them
header('Content-Disposition: inline; filename="' . $file['file_name'] . '"');
// Stop the browser guessing a different type (e.g. treating it as a web page)
header('X-Content-Type-Options: nosniff');
header_remove('Content-Security-Policy'); // page rules; they stop some browsers showing a PDF
// Medical files must not be kept in shared caches
header('Cache-Control: private, no-store');

readfile($file['full_path']);
exit;
