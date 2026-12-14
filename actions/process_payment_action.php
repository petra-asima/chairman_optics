<?php
// Handles the "Pay with Paystack" button on the checkout page.
// Checks the cart and delivery details, saves a snapshot of the order
// in the session, then sends the customer to Paystack's payment page.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';

require_post('views/checkout.php');

require_csrf('views/checkout.php');

$data = [
    'delivery_method'  => $_POST['delivery_method'] ?? '',
    'delivery_address' => trim($_POST['delivery_address'] ?? ''),
    'notes'            => trim($_POST['notes'] ?? ''),
];

if (form_limit_reached('checkout', 40, 3600)) {
    set_flash('error', 'Too many tries. Please wait a while and try again.');
    redirect('views/checkout.php');
}

$controller = new OrderController();

if (is_logged_in()) {
    $customer = [
        'customer_id'    => (int) $_SESSION['customer_id'],
        'customer_email' => $_SESSION['customer_email'],
    ];
} else {
    // A guest (ready-made items only): a name, an email (for the receipt and
    // invoice, and Paystack needs it) and a phone (to track the order and be
    // reached about it)
    [$guest, $guestErrors] = $controller->validateGuest($_POST);
    if (!empty($guestErrors)) {
        $_SESSION['form_errors'] = $guestErrors;
        set_old($data + $guest);
        redirect('views/checkout.php');
    }
    $owner    = cart_owner();
    $customer = [
        'customer_id'    => null,
        'customer_email' => $guest['guest_email'],
        'guest'          => $guest,
        'guest_key'      => $owner['guest_key'],
    ];
}

// The full address Paystack sends the customer back to after paying
// (site_origin() only accepts our own addresses, never a faked one)
$callbackUrl = site_origin() . url('actions/payment_success.php');

$result = $controller->startCheckout($customer, $data, $callbackUrl);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    set_old($data + ($customer['guest'] ?? []));
    redirect('views/checkout.php');
}

// Remember exactly what is being paid for, to create the order afterwards
$_SESSION['checkout'] = $result['checkout'];
clear_old();

// Paystack's page is on another website, so redirect() (which adds
// BASE_URL) is not used here
header('Location: ' . $result['payment_url']);
exit;
