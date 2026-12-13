<?php
// "Try Again" on the Messages page, for a message that failed.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/NotificationController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/notifications.php');
}

require_staff(['Receptionist']);

$back = 'views/admin/notifications.php' . (($_POST['status'] ?? '') === 'Failed' ? '?status=Failed' : '');

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect($back);
}

$result = (new NotificationController())->retry((int) ($_POST['notification_id'] ?? 0), (int) $_SESSION['staff_id']);
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect($back);
