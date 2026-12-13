<?php
// My Account: the customer's details, recent orders and next appointment.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../controllers/AppointmentController.php';
require_login();

$customerId = (int) $_SESSION['customer_id'];
$customer   = (new CustomerController())->getCustomerById($customerId);
$orders     = array_slice((new OrderController())->getCustomerOrders($customerId), 0, 3);

// The next upcoming appointment, if there is one
$nextAppointment = null;
foreach ((new AppointmentController())->getCustomerAppointments($customerId) as $a) {
    if (AppointmentController::customerCanCancel($a)) {
        $nextAppointment = $a; // the list is newest first, so keep the earliest upcoming one
    }
}

$pageTitle = 'My Account';
require __DIR__ . '/../layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>Hello, <?= e($customer['customer_fname']) ?></h1>
        <p>Your orders, appointments and account details.</p>
    </div>
</section>

<div class="container account-layout">
    <?php require __DIR__ . '/../layout/account_nav.php'; ?>

    <div class="account-main">
        <div class="account-cards">
            <!-- Details -->
            <section class="booking-box">
                <h2>My details</h2>
                <dl class="product-facts checkout-details">
                    <dt>Name</dt><dd><?= e($customer['customer_fname'] . ' ' . $customer['customer_lname']) ?></dd>
                    <dt>Email</dt><dd><?= e($customer['customer_email']) ?></dd>
                    <dt>Phone</dt><dd><?= e($customer['customer_contact']) ?></dd>
                    <dt>Member since</dt><dd><?= e(date('F Y', strtotime($customer['date_created']))) ?></dd>
                </dl>
                <a href="<?= url('views/account/edit_account.php') ?>">Edit my details</a>
            </section>

            <!-- Next appointment -->
            <section class="booking-box">
                <h2>Next appointment</h2>
                <?php if ($nextAppointment): ?>
                    <p class="account-big">
                        <?= e(date('l j F', strtotime($nextAppointment['appointment_date']))) ?><br>
                        at <?= e(date('g:i a', strtotime($nextAppointment['appointment_time']))) ?>
                    </p>
                    <span class="badge <?= appointment_status_badge($nextAppointment['appointment_status']) ?>"><?= e($nextAppointment['appointment_status']) ?></span>
                    <p><a href="<?= url('views/account/my_appointments.php') ?>">See or cancel</a></p>
                <?php else: ?>
                    <p class="muted">You have no upcoming appointment.</p>
                    <a href="<?= url('views/book_appointment.php') ?>" class="btn btn-primary">Book an Eye Exam</a>
                <?php endif; ?>
            </section>
        </div>

        <!-- Recent orders -->
        <section class="booking-box">
            <h2>Recent orders</h2>
            <?php if (empty($orders)): ?>
                <p class="muted">You have not placed an order yet.</p>
                <a href="<?= url('views/all_products.php') ?>" class="btn btn-primary">Go to the Shop</a>
            <?php else: ?>
                <?php $listOrders = $orders; require __DIR__ . '/../layout/order_rows.php'; ?>
                <p><a href="<?= url('views/account/order_history.php') ?>">See all my orders &rarr;</a></p>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
