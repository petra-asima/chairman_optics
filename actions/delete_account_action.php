<?php
// Handles the Delete Account form (views/account/delete_account.php).
// Orders and invoices are kept for the shop's records, but unlinked
// from the person (see CustomerClass::deleteCustomer()).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_post('views/account/delete_account.php');

require_login();

require_csrf('views/account/delete_account.php');

$controller = new CustomerController();
$result = $controller->deleteAccount(
    (int) $_SESSION['customer_id'],
    $_POST['password'] ?? '',
    trim($_POST['confirm_text'] ?? '')
);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    redirect('views/account/delete_account.php');
}

// The account is gone, so log the person out completely
$_SESSION = [];
session_regenerate_id(true);

set_flash('success', $result['message']);
redirect('index.php');
