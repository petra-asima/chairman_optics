<?php
// Handles the login form, for customers and for every staff role.
// AuthController finds out who it is; this file starts the right session
// and sends them to the right place: staff to the dashboard, customers to the shop.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/CartController.php';

// POST only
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

// Read the guest's cart code BEFORE they become logged in
// (once logged in, cart_owner() returns their customer_id instead)
$guestCart = cart_owner();

// The page that sent them here to log in, if any (set by our own code)
$afterLogin = $_SESSION['after_login'] ?? '';
unset($_SESSION['after_login']);

// New session ID at login stops session fixation attacks.
// One person is logged in at a time: any earlier login is removed first.
session_regenerate_id(true);
clear_old();
clear_staff_session();
clear_customer_session();
unset($_SESSION['csrf_token']); // a new form token too

// ---------- Staff: to the back office ----------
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

// ---------- Customers: to the shop ----------
$_SESSION['customer_id']    = (int) $user['customer_id'];
$_SESSION['customer_name']  = $user['customer_fname'];
$_SESSION['customer_email'] = $user['customer_email'];
mark_login();

// Anything the customer added to the cart as a guest moves into their account
$movedItems = 0;
if ($guestCart['guest_key'] !== null) {
    $cartController = new CartController();
    $movedItems = $cartController->mergeGuestCart($guestCart['guest_key'], (int) $user['customer_id']);
    forget_guest_cart();
}

set_flash('success', 'Welcome back, ' . $user['customer_fname'] . '.'
                   . ($movedItems > 0 ? ' The items you added before logging in are in your cart.' : ''));

// The page to return to must be one of our views, so it cannot send the
// customer to another website.
if (!preg_match('#^views/[a-z_/]+\.php(\?id=\d+(&colour=\d+)?)?$#', $afterLogin)) {
    $afterLogin = '';
}

// If they were shopping, take them back to their cart
redirect($movedItems > 0 ? 'views/cart.php' : ($afterLogin !== '' ? $afterLogin : 'index.php'));
