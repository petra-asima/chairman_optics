<?php
// Sends an invoice or a receipt as a PDF.
//   download_invoice_action.php?order=12             → the invoice for order 12
//   download_invoice_action.php?order=12&receipt=40  → the receipt for payment 40 on order 12
//
// Who may download:
//   - staff: Receptionists and Accountants (and the Admin), for any order
//   - a customer: only for their own orders
//   - a guest: only for orders they paid for in this session
// It only reads, so a GET request is fine here.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AccountingController.php';

if (is_staff_logged_in()) {
    // Checks the role, the 30-minute timeout and that the account is still active
    require_staff(['Receptionist', 'Accountant']);
} elseif (!is_logged_in() && empty($_SESSION['guest_orders'])) {
    require_login();
}

$controller = new AccountingController();
$order      = $controller->getOrder((int) ($_GET['order'] ?? 0));

// A customer may only open their own orders. The same message is used
// for "not found" and "not yours", so order numbers cannot be guessed.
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
    // The receipt must be for a successful payment on this order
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

// Invoices hold personal details, so browsers and proxies must not keep copies
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header_remove('Content-Security-Policy'); // page rules; they stop some browsers showing a PDF

require __DIR__ . '/../views/invoice.php';
exit;
