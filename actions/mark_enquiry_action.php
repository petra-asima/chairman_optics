<?php
// "Mark as Answered" on the Website Enquiries page.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ContactController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/enquiries.php');
}

require_staff(['Receptionist']);

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/admin/enquiries.php');
}

$result = (new ContactController())->markHandled((int) ($_POST['message_id'] ?? 0), (int) $_SESSION['staff_id']);
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/enquiries.php');
