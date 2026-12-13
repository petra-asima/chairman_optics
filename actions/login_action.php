<?php
// Handles the login form.
// Reads $_POST, calls the controller, sets the session, redirects.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/CartController.php';

// POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/login.php');
}

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/login.php');
}

$email = strtolower(trim($_POST['customer_email'] ?? ''));
$pass  = $_POST['customer_pass'] ?? '';

// Server-side validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
    set_flash('error', 'Enter a valid email address and your password.');
    set_old(['customer_email' => $email]);
    redirect('views/login.php');
}

$ctrl   = new CustomerController();
$result = $ctrl->login($email, $pass);

if (isset($result['error'])) {
    set_flash('error', $result['error']);
    set_old(['customer_email' => $email]);
    redirect('views/login.php');
}

// Read the guest's cart code BEFORE they become logged in
// (once logged in, cart_owner() returns their customer_id instead)
$guestCart = cart_owner();

// New session ID at login stops session fixation attacks
session_regenerate_id(true);
clear_old();

$_SESSION['customer_id']    = (int) $result['customer_id'];
$_SESSION['customer_name']  = $result['customer_fname'];
$_SESSION['customer_email'] = $result['customer_email'];

// Anything the customer added to the cart as a guest moves into their account
$movedItems = 0;
if ($guestCart['guest_key'] !== null) {
    $cartController = new CartController();
    $movedItems = $cartController->mergeGuestCart($guestCart['guest_key'], (int) $result['customer_id']);
    forget_guest_cart();
}

set_flash('success', 'Welcome back, ' . $result['customer_fname'] . '.'
                   . ($movedItems > 0 ? ' The items you added before logging in are in your cart.' : ''));

// A page that sent them here to log in (e.g. ordering prescription glasses)
// saves where to come back to. It is set by our own code, never read from
// the address bar, and must be one of our views, so it cannot send the
// customer to another website.
$afterLogin = $_SESSION['after_login'] ?? '';
unset($_SESSION['after_login']);
if (!preg_match('#^views/[a-z_/]+\.php(\?id=\d+)?$#', $afterLogin)) {
    $afterLogin = '';
}

// If they were shopping, take them back to their cart
redirect($movedItems > 0 ? 'views/cart.php' : ($afterLogin !== '' ? $afterLogin : 'index.php'));