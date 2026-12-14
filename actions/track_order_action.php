<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_post('views/track_order.php');

require_csrf('views/track_order.php');

$invoice = $_POST['invoice_no'] ?? '';
$phone   = $_POST['phone'] ?? '';

$controller = new OrderController();
$result = $controller->findForTracking($invoice, $phone);

if (isset($result['error'])) {
    set_old(['invoice_no' => strtoupper(trim($invoice))]);
    set_flash('error', $result['error']);
    redirect('views/track_order.php');
}

$_SESSION['tracked_orders'][] = $result['order_id'];
$_SESSION['tracked_orders'] = array_values(array_unique($_SESSION['tracked_orders']));

clear_old();
redirect('views/track_order.php?order=' . (int) $result['order_id']);
