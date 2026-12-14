<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AccountingController.php';

require_post('views/admin/payments.php');

require_staff(['Receptionist', 'Accountant']);

$orderId  = (int) ($_POST['order_id'] ?? 0);

$from     = ($_POST['from'] ?? '') === 'debtors' ? 'debtors' : 'payments';
$formPage = 'views/admin/record_payment.php?order_id=' . $orderId . '&from=' . $from;

require_csrf($formPage);

$data = [
    'amount'    => trim($_POST['amount'] ?? ''),
    'method'    => $_POST['method'] ?? '',
    'reference' => trim($_POST['reference'] ?? ''),
];

$controller = new AccountingController();
$result = $controller->recordPayment($orderId, $data, (int) $_SESSION['staff_id']);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    set_old($data);
    redirect($formPage);
}

clear_old();
set_flash('success', $result['message']);
redirect($from === 'debtors' ? 'views/admin/debtors.php' : 'views/admin/payments.php');
