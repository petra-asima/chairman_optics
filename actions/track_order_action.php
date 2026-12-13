<?php
// Handles the "Track your order" form for people without an account:
// the invoice number and phone number must both match the order.
// If they do, the order is remembered in this session so its tracking
// page can be opened, then the person is sent there.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

// This page only accepts the form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/track_order.php');
}

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/track_order.php');
}

$invoice = $_POST['invoice_no'] ?? '';
$phone   = $_POST['phone'] ?? '';

$controller = new OrderController();
$result = $controller->findForTracking($invoice, $phone);

if (isset($result['error'])) {
    set_old(['invoice_no' => strtoupper(trim($invoice))]); // keep the invoice, not the phone
    set_flash('error', $result['error']);
    redirect('views/track_order.php');
}

// Remember which orders this visitor has proved they may see
$_SESSION['tracked_orders'][] = $result['order_id'];
$_SESSION['tracked_orders'] = array_values(array_unique($_SESSION['tracked_orders']));

clear_old();
redirect('views/track_order.php?order=' . (int) $result['order_id']);
