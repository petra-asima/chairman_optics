<?php
// My Orders: every order linked to the customer's account, newest first.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_login();

$orders = (new OrderController())->getCustomerOrders((int) $_SESSION['customer_id']);

$pageTitle = 'My Orders';
require __DIR__ . '/../layout/header.php';
?>

<?php
$accountTitle = 'My Orders';
$accountIntro = '';
require __DIR__ . '/../layout/account_header.php';
?>

<div class="container account-layout">
    <?php require __DIR__ . '/../layout/account_nav.php'; ?>

    <div class="account-main">
        <section class="booking-box">
            <?php if (empty($orders)): ?>
                <div class="shop-empty">
                    <span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>
                    <h2>No orders yet</h2>
                    <a href="<?= url('views/all_products.php') ?>" class="btn btn-primary">Go to the Shop</a>
                </div>
            <?php else: ?>
                <?php $listOrders = $orders; require __DIR__ . '/../layout/order_rows.php'; ?>
            <?php endif; ?>
            <p class="field-hint">
                Bought in the shop? <a href="<?= url('views/track_order.php') ?>">Track that order here</a>.
            </p>
        </section>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
