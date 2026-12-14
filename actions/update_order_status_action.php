<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_post('views/admin/orders.php');

require_staff(['Receptionist', 'Lab Technician']);

$orderId    = (int) ($_POST['order_id'] ?? 0);
$detailPage = 'views/admin/order_detail.php?id=' . $orderId;

require_csrf($detailPage);

$newStatus = (string) ($_POST['new_status'] ?? '');
$note      = trim($_POST['note'] ?? '');

$controller = new OrderController();
$result = $controller->changeStatus($orderId, $newStatus, $note, (int) $_SESSION['staff_id'], staff_role());

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect($detailPage);
