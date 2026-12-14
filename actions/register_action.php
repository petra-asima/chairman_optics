<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_post('views/register.php');

require_csrf('views/register.php');

if (form_limit_reached('register', 30, 3600)) {
    set_flash('error', 'Too many tries. Please wait a while and try again.');
    redirect('views/register.php');
}

$data = [
    'fname'    => trim($_POST['customer_fname'] ?? ''),
    'lname'    => trim($_POST['customer_lname'] ?? ''),
    'gender'   => $_POST['customer_gender'] ?? '',
    'email'    => strtolower(trim($_POST['customer_email'] ?? '')),
    'contact'  => str_replace(' ', '', trim($_POST['customer_contact'] ?? '')),
    'password' => $_POST['customer_pass'] ?? '',
    'confirm'  => $_POST['confirm_pass'] ?? '',
];

$ctrl   = new CustomerController();
$result = $ctrl->register($data);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    set_old([
        'customer_fname'   => $data['fname'],
        'customer_lname'   => $data['lname'],
        'customer_gender'  => $data['gender'],
        'customer_email'   => $data['email'],
        'customer_contact' => $data['contact'],
    ]);
    redirect('views/register.php');
}

clear_old();
set_flash('success', 'Your account has been created. Please log in.');
redirect('views/login.php');