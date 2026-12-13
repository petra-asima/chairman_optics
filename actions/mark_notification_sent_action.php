<?php
// "Mark as Sent" on the Messages page, after staff sent a waiting message
// themselves (WhatsApp or SMS from the shop phone, or the shop's email).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/NotificationController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/notifications.php');
}

require_staff(['Receptionist']);

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/admin/notifications.php?status=Queued');
}

$result = (new NotificationController())->markSentByHand(
    (int) ($_POST['notification_id'] ?? 0), (int) $_SESSION['staff_id'], $_SESSION['staff_name']
);
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/notifications.php?status=Queued');
