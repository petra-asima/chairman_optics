<?php
// My Orders: every order linked to the customer's account, newest first.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_login();

$orders = (new OrderController())->getCustomerOrders((int) $_SESSION['customer_id']);

$pageTitle = 'My Orders';
require __DIR__ . '/../layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>My Orders</h1>
        <p>Track your orders and download invoices.</p>
    </div>
</section>

<div class="container account-layout">
    <?php require __DIR__ . '/../layout/account_nav.php'; ?>

    <div class="account-main">
        <section class="booking-box">
            <?php if (empty($orders)): ?>
                <div class="shop-empty">
                    <span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>
                    <h2>No orders yet</h2>
                    <p>When you buy online, your orders appear here.</p>
                    <a href="<?= url('views/all_products.php') ?>" class="btn btn-primary">Go to the Shop</a>
                </div>
            <?php else: ?>
                <?php $listOrders = $orders; require __DIR__ . '/../layout/order_rows.php'; ?>
            <?php endif; ?>
            <p class="field-hint">
                Bought in the shop without your account? Use <a href="<?= url('views/track_order.php') ?>">Track an Order</a>
                with your invoice number and phone number.
            </p>
        </section>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
