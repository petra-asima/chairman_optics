<?php
// "Try Again" on the Messages page, for a message that failed.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/NotificationController.php';

require_post('views/admin/notifications.php');

require_staff(['Receptionist']);

$back = 'views/admin/notifications.php' . (($_POST['status'] ?? '') === 'Failed' ? '?status=Failed' : '');

require_csrf($back);

$result = (new NotificationController())->retry((int) ($_POST['notification_id'] ?? 0), (int) $_SESSION['staff_id']);
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect($back);
