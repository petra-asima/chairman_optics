<?php
// Handles the Change Password form (views/account/change_pass.php).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

// This page only accepts the form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/account/change_pass.php');
}

require_login();

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/account/change_pass.php');
}

$controller = new CustomerController();
$result = $controller->changePassword(
    (int) $_SESSION['customer_id'],
    $_POST['current_pass'] ?? '',
    $_POST['new_pass'] ?? '',
    $_POST['confirm_pass'] ?? ''
);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    redirect('views/account/change_pass.php');
}

// A new session id after a password change, so an old stolen session id stops working
session_regenerate_id(true);

set_flash('success', $result['message']);
redirect('views/account/my_account.php');
