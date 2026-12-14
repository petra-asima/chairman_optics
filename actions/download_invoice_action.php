<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AccountingController.php';

if (is_staff_logged_in()) {
    require_staff(['Receptionist', 'Accountant']);
} elseif (!is_logged_in() && empty($_SESSION['guest_orders'])) {
    require_login();
}

$controller = new AccountingController();
$order      = $controller->getOrder((int) ($_GET['order'] ?? 0));

$isOwner = $order && (is_logged_in()
    ? (int) $order['customer_id'] === (int) $_SESSION['customer_id']
    : $order['customer_id'] === null && in_array((int) $order['order_id'], array_map('intval', $_SESSION['guest_orders'] ?? []), true));
if (!$order || (!is_staff_logged_in() && !$isOwner)) {
    set_flash('error', 'That invoice was not found.');
    redirect(is_staff_logged_in() ? 'views/admin/payments.php' : 'index.php');
}

$document = 'invoice';
$payment  = null;

if (isset($_GET['receipt'])) {
    foreach ($order['payments'] as $p) {
        if ((int) $p['pay_id'] === (int) $_GET['receipt'] && $p['pay_status'] === 'Success') {
            $payment = $p;
        }
    }
    if ($payment === null) {
        set_flash('error', 'That receipt was not found.');
        redirect(is_staff_logged_in() ? 'views/admin/payments.php' : 'index.php');
    }
    $document = 'receipt';
}

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header_remove('Content-Security-Policy');

require __DIR__ . '/../views/invoice.php';
exit;
