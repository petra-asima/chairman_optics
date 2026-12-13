<?php
// Handles the Edit Account form (views/account/edit_account.php).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

// This page only accepts the form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/account/edit_account.php');
}

require_login();

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/account/edit_account.php');
}

$data = [
    'fname'        => trim($_POST['customer_fname'] ?? ''),
    'lname'        => trim($_POST['customer_lname'] ?? ''),
    'gender'       => $_POST['customer_gender'] ?? '',
    'email'        => strtolower(trim($_POST['customer_email'] ?? '')),
    'contact'      => str_replace(' ', '', trim($_POST['customer_contact'] ?? '')),
    'current_pass' => $_POST['current_pass'] ?? '',
];

$controller = new CustomerController();
$result = $controller->updateAccount((int) $_SESSION['customer_id'], $data);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    unset($data['current_pass']); // never keep a password
    set_old([
        'customer_fname'   => $data['fname'],
        'customer_lname'   => $data['lname'],
        'customer_gender'  => $data['gender'],
        'customer_email'   => $data['email'],
        'customer_contact' => $data['contact'],
    ]);
    redirect('views/account/edit_account.php');
}

// Keep the name in the header and the email for checkout up to date
$_SESSION['customer_name']  = $result['fname'];
$_SESSION['customer_email'] = $result['email'];

clear_old();
set_flash('success', $result['message']);
redirect('views/account/my_account.php');
