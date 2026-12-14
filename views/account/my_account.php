<?php
// My Account: the customer's details, recent orders and next appointment.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../controllers/AppointmentController.php';
require_login();

$customerId = (int) $_SESSION['customer_id'];
$customer   = (new CustomerController())->getCustomerById($customerId);
$allOrders  = (new OrderController())->getCustomerOrders($customerId);
$orders     = array_slice($allOrders, 0, 5);
// Orders still being made or waiting to be collected
$openOrders = count(array_filter($allOrders, fn($o) => !in_array($o['order_status'], ['Delivered', 'Cancelled'], true)));

// Upcoming appointments, and the next one
$nextAppointment = null;
$upcoming        = 0;
foreach ((new AppointmentController())->getCustomerAppointments($customerId) as $a) {
    if (AppointmentController::customerCanCancel($a)) {
        $upcoming++;
        $nextAppointment = $a; // the list is newest first, so keep the earliest upcoming one
    }
}

require_once __DIR__ . '/../../controllers/ShopFeatureController.php';
$savedCount = count((new ShopFeatureController())->getWishlist($customerId));

// The summary tiles at the top
$tiles = [
    ['icon' => 'receipt_long',   'label' => 'Orders',          'value' => count($allOrders), 'link' => 'views/account/order_history.php'],
    ['icon' => 'local_shipping', 'label' => 'In progress',     'value' => $openOrders,       'link' => 'views/account/order_history.php'],
    ['icon' => 'favorite',       'label' => 'Saved items',     'value' => $savedCount,       'link' => 'views/account/wishlist.php'],
    ['icon' => 'calendar_month', 'label' => 'Upcoming visits', 'value' => $upcoming,         'link' => 'views/account/my_appointments.php'],
];

$pageTitle = 'My Account';
require __DIR__ . '/../layout/header.php';
?>

<?php
$accountTitle = 'Hello, ' . $customer['customer_fname'];
$accountIntro = '';
require __DIR__ . '/../layout/account_header.php';
?>

<div class="container account-layout">
    <?php require __DIR__ . '/../layout/account_nav.php'; ?>

    <div class="account-main">
        <!-- Summary: each tile opens its page -->
        <ul class="account-tiles">
            <?php foreach ($tiles as $tile): ?>
                <li>
                    <a href="<?= url($tile['link']) ?>" class="account-tile">
                        <span class="account-tile-icon material-symbols-outlined" aria-hidden="true"><?= $tile['icon'] ?></span>
                        <span class="account-tile-value"><?= (int) $tile['value'] ?></span>
                        <span class="account-tile-label"><?= e($tile['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <!-- Recent orders -->
        <section class="account-card" aria-labelledby="recent-orders-heading">
            <div class="account-card-head">
                <h2 id="recent-orders-heading">Recent orders</h2>
                <?php if (!empty($orders)): ?>
                    <a href="<?= url('views/account/order_history.php') ?>">View all orders</a>
                <?php endif; ?>
            </div>
            <?php if (empty($orders)): ?>
                <div class="account-empty">
                    <span class="material-symbols-outlined" aria-hidden="true">shopping_bag</span>
                    <p>You have not placed an order yet.</p>
                    <a href="<?= url('views/all_products.php') ?>" class="btn btn-primary">Start Shopping</a>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="account-table">
                        <thead>
                            <tr>
                                <th scope="col">Order</th>
                                <th scope="col">Date</th>
                                <th scope="col">Items</th>
                                <th scope="col">Total</th>
                                <th scope="col">Status</th>
                                <th scope="col"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <?php $balance = round((float) $o['order_total'] - (float) $o['amount_paid'], 2); ?>
                                <tr>
                                    <th scope="row"><?= e($o['invoice_no']) ?></th>
                                    <td><?= e(date('j M Y', strtotime($o['order_date']))) ?></td>
                                    <td><?= (int) $o['item_count'] ?></td>
                                    <td>
                                        <?= money($o['order_total']) ?>
                                        <?php if ($balance > 0 && $o['order_status'] !== 'Cancelled'): ?>
                                            <small class="text-danger account-table-note"><?= money($balance) ?> to pay</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= order_status_badge($o['order_status']) ?>"><?= e($o['order_status']) ?></span></td>
                                    <td class="account-table-actions">
                                        <a href="<?= url('views/track_order.php?order=' . (int) $o['order_id']) ?>"
                                           aria-label="Track <?= e($o['invoice_no']) ?>">Track</a>
                                        <a href="<?= url('actions/download_invoice_action.php?order=' . (int) $o['order_id']) ?>" target="_blank" rel="noopener"
                                           aria-label="Invoice PDF for <?= e($o['invoice_no']) ?>">Invoice</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <div class="account-cards">
            <!-- Account details -->
            <section class="account-card" aria-labelledby="details-heading">
                <div class="account-card-head">
                    <h2 id="details-heading">Account details</h2>
                    <a href="<?= url('views/account/edit_account.php') ?>">Edit</a>
                </div>
                <dl class="account-details">
                    <div><dt>Name</dt><dd><?= e($customer['customer_fname'] . ' ' . $customer['customer_lname']) ?></dd></div>
                    <div><dt>Email</dt><dd><?= e($customer['customer_email']) ?></dd></div>
                    <div><dt>Phone</dt><dd><?= e($customer['customer_contact']) ?></dd></div>
                    <div><dt>Member since</dt><dd><?= e(date('F Y', strtotime($customer['date_created']))) ?></dd></div>
                </dl>
                <p class="account-card-foot">
                    <a href="<?= url('views/account/change_pass.php') ?>">
                        <span class="material-symbols-outlined" aria-hidden="true">lock</span> Change password
                    </a>
                </p>
            </section>

            <!-- Next appointment -->
            <section class="account-card" aria-labelledby="appointment-heading">
                <div class="account-card-head">
                    <h2 id="appointment-heading">Next appointment</h2>
                    <a href="<?= url('views/account/my_appointments.php') ?>">All appointments</a>
                </div>
                <?php if ($nextAppointment): ?>
                    <div class="account-appointment">
                        <span class="account-date" aria-hidden="true">
                            <span><?= e(date('M', strtotime($nextAppointment['appointment_date']))) ?></span>
                            <strong><?= e(date('j', strtotime($nextAppointment['appointment_date']))) ?></strong>
                        </span>
                        <div>
                            <p class="account-big">
                                <?= e(date('l j F', strtotime($nextAppointment['appointment_date']))) ?><br>
                                at <?= e(date('g:i a', strtotime($nextAppointment['appointment_time']))) ?>
                            </p>
                            <span class="badge <?= appointment_status_badge($nextAppointment['appointment_status']) ?>"><?= e($nextAppointment['appointment_status']) ?></span>
                        </div>
                    </div>
                    <p class="account-card-foot"><a href="<?= url('views/account/my_appointments.php') ?>">See details or cancel</a></p>
                <?php else: ?>
                    <div class="account-empty">
                        <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                        <p>You have no upcoming appointment.</p>
                        <a href="<?= url('views/book_appointment.php') ?>" class="btn btn-primary">Book an Eye Exam</a>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
