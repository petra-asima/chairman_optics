<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

require_post('views/account/change_pass.php');

require_login();

require_csrf('views/account/change_pass.php');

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

session_regenerate_id(true);
mark_login();

set_flash('success', $result['message']);
redirect('views/account/my_account.php');
