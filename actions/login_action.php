<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_post('views/login.php');

require_csrf('views/login.php');

$email  = strtolower(trim($_POST['login_email'] ?? ''));
$result = (new AuthController())->login($email, $_POST['login_pass'] ?? '');

if (!$result['success']) {
    set_flash('error', $result['message']);
    set_old(['login_email' => $email]);
    redirect('views/login.php');
}

$user = $result['user'];

$guestCart = cart_owner();

$afterLogin = $_SESSION['after_login'] ?? '';
unset($_SESSION['after_login']);

// New session ID at login stops session fixation attacks.
// One person is logged in at a time: any earlier login is removed first.
session_regenerate_id(true);
clear_old();
clear_staff_session();
clear_customer_session();
unset($_SESSION['csrf_token']);

if ($result['type'] === 'staff') {
    $_SESSION['staff_id']          = (int) $user['staff_id'];
    $_SESSION['staff_name']        = $user['staff_fname'] . ' ' . $user['staff_lname'];
    $_SESSION['staff_role']        = $user['role_name'];
    $_SESSION['staff_last_active'] = time();
    $_SESSION['must_change_pass']  = ($_POST['login_pass'] ?? '') === STARTER_PASSWORD;
    mark_login();

    set_flash('success', 'Welcome, ' . $user['staff_fname'] . '. You are logged in as ' . $user['role_name'] . '.');
    redirect('views/admin/dashboard.php');
}

$_SESSION['customer_id']    = (int) $user['customer_id'];
$_SESSION['customer_name']  = $user['customer_fname'];
$_SESSION['customer_email'] = $user['customer_email'];
mark_login();

$movedItems = 0;
if ($guestCart['guest_key'] !== null) {
    $cartController = new CartController();
    $movedItems = $cartController->mergeGuestCart($guestCart['guest_key'], (int) $user['customer_id']);
    forget_guest_cart();
}

set_flash('success', 'Welcome back, ' . $user['customer_fname'] . '.'
                   . ($movedItems > 0 ? ' The items you added before logging in are in your cart.' : ''));

if (!preg_match('#^views/[a-z_/]+\.php(\?id=\d+(&colour=\d+)?)?$#', $afterLogin)) {
    $afterLogin = '';
}

redirect($movedItems > 0 ? 'views/cart.php' : ($afterLogin !== '' ? $afterLogin : 'index.php'));
