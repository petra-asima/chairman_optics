<?php
// Sends the scanned receipt of an expense.
// Receipts are inside uploads/, which .htaccess blocks from direct
// access, so this page is the only way to open them.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AccountingController.php';

require_staff(['Accountant']);

$controller = new AccountingController();
$file = $controller->getReceiptFile((int) ($_GET['id'] ?? 0));

if (!$file) {
    set_flash('error', 'That receipt was not found.');
    redirect('views/admin/expenses.php');
}

header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($file['full_path']));
header('Content-Length: ' . filesize($file['full_path']));
header('Content-Disposition: inline; filename="' . $file['download_name'] . '"');
header('X-Content-Type-Options: nosniff');
header_remove('Content-Security-Policy'); // page rules; they stop some browsers showing a PDF
header('Cache-Control: private, no-store');
readfile($file['full_path']);
exit;
