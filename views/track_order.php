<?php
// Track an order.
//   track_order.php?order=N  → the progress tracker for order N, if this
//                              visitor may see it (their own order, or one
//                              they found with the form in this session)
//   track_order.php          → the form: invoice number + phone number
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/CustomiserController.php';

$controller = new OrderController();
$order      = false;

if (isset($_GET['order'])) {
    $order = $controller->getTrackedOrder(
        (int) $_GET['order'],
        is_logged_in() ? (int) $_SESSION['customer_id'] : null,
        $_SESSION['tracked_orders'] ?? []
    );
    if (!$order) {
        // Same message for "no such order" and "not yours"
        set_flash('error', 'Please enter your invoice number and phone number to see that order.');
        redirect('views/track_order.php');
    }
}

$pageTitle = $order ? 'Order ' . $order['invoice_no'] : 'Track Your Order';
require __DIR__ . '/layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1><?= $order ? 'Order ' . e($order['invoice_no']) : 'Track Your Order' ?></h1>
        <p><?= $order ? 'Placed on ' . e(date('l j F Y', strtotime($order['order_date']))) : 'See how your glasses are coming along.' ?></p>
    </div>
</section>

<div class="container booking-page">

<?php if (!$order): ?>
    <!-- ---------- Find an order ---------- -->
    <section class="booking-box account-narrow">
        <?php if (is_logged_in()): ?>
            <p>Your online orders are in <a href="<?= url('views/account/order_history.php') ?>">My Orders</a>.
               For an order made in the shop, enter its details below.</p>
        <?php endif; ?>
        <form action="<?= url('actions/track_order_action.php') ?>" method="POST" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="invoice_no">Invoice number</label>
                <input type="text" id="invoice_no" name="invoice_no" value="<?= old('invoice_no') ?>"
                       placeholder="INV-<?= date('Y') ?>-00012" maxlength="20" required>
                <p class="field-hint">It is printed at the top of your invoice or receipt.</p>
            </div>
            <div class="form-group">
                <label for="phone">Phone number used for the order</label>
                <input type="tel" id="phone" name="phone" placeholder="024 123 4567" maxlength="20" autocomplete="tel" required>
            </div>
            <button type="submit" class="btn btn-primary">Track Order</button>
        </form>
    </section>

<?php else: ?>
    <?php
    $steps   = OrderController::trackingSteps($order);
    $balance = round((float) $order['order_total'] - (float) $order['amount_paid'], 2);
    // The owner may download the invoice: the account holder, or a guest who paid in this session
    $isOwner = is_logged_in()
        ? (int) $order['customer_id'] === (int) $_SESSION['customer_id']
        : in_array((int) $order['order_id'], array_map('intval', $_SESSION['guest_orders'] ?? []), true);
    ?>

    <?php if ($order['order_status'] === 'Cancelled'): ?>
        <div class="alert alert-error" role="alert">
            This order was cancelled. If you have any questions, please call us on <?= e(SITE_PHONE) ?>.
        </div>
    <?php else: ?>
        <!-- ---------- Progress tracker ---------- -->
        <section class="booking-box">
            <ol class="tracker">
                <?php foreach ($steps as $step): ?>
                    <li class="tracker-step <?= $step['done'] ? 'is-done' : '' ?> <?= $step['current'] ? 'is-current' : '' ?>">
                        <span class="tracker-dot" aria-hidden="true">
                            <span class="material-symbols-outlined"><?= $step['done'] ? 'check' : '' ?></span>
                        </span>
                        <span class="tracker-name"><?= e($step['name']) ?></span>
                        <span class="tracker-date">
                            <?= $step['date'] ? e(date('j M, g:i a', strtotime($step['date']))) : '' ?>
                        </span>
                        <span class="visually-hidden"><?= $step['done'] ? '(done)' : '(not yet)' ?><?= $step['current'] ? ', current step' : '' ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
            <p class="tracker-message">
                <?php
                $hasLenses = OrderController::needsLab($order);
                $messages = [
                    'Pending'   => $hasLenses ? 'We have your order. Our lab will start making your lenses soon.'
                                              : 'We have your order and are getting it ready.',
                    'Cutting'   => 'Your lenses are being cut to your prescription.',
                    'Fitting'   => 'Your lenses are being fitted into the frame.',
                    'Ready'     => $order['delivery_method'] === 'Delivery'
                                   ? 'Your order is ready and will be delivered soon.'
                                   : 'Your order is ready! Please collect it at ' . SITE_ADDRESS . '.',
                    'Delivered' => $hasLenses ? 'Your order has been handed over. Enjoy your new glasses!'
                                              : 'Your order has been handed over. Thank you for shopping with us!',
                ];
                // Lenses wait for the optometrist to check an uploaded prescription
                if ($order['order_status'] === 'Pending' && OrderController::uncheckedPrescriptions($order) > 0) {
                    $messages['Pending'] = 'We have your order. Our optometrist is checking your prescription before we make your lenses.';
                }
                echo e($messages[$order['order_status']] ?? '');
                ?>
            </p>
        </section>
    <?php endif; ?>

    <!-- ---------- What was ordered ---------- -->
    <?php
    // Once the order is delivered, the account holder can review each product
    // (reviews need an account, so guests do not get the link)
    $canReview = $isOwner && is_logged_in() && $order['order_status'] === 'Delivered';
    ?>
    <section class="booking-box" id="items">
        <h2>Items</h2>
        <?php if ($canReview): ?>
            <p class="field-hint">How did you find them? Your review helps other customers choose.</p>
        <?php endif; ?>
        <ul class="checkout-lines">
            <?php foreach ($order['items'] as $item): ?>
                <li>
                    <span>
                        <?= e($item['product_title']) ?> &times; <?= (int) $item['qty'] ?>
                        <?php if ($design = CustomiserController::decodeSpec($item['custom_spec'])): ?>
                            <br><small class="muted">Your design: <?= e(CustomiserController::summary($design, $item['lens_type'], $item['lens_coating'])) ?></small>
                        <?php elseif ($item['lens_type']): ?>
                            <br><small class="muted">Lenses: <?= e($item['lens_type']) ?><?= $item['lens_coating'] ? ' + ' . e($item['lens_coating']) : '' ?></small>
                        <?php endif; ?>
                        <?php if ($canReview): ?>
                            <br><a href="<?= url('views/single_product.php?id=' . (int) $item['product_id'] . '#reviews') ?>" class="review-link">
                                <span class="material-symbols-outlined" aria-hidden="true">rate_review</span>
                                Write a review<span class="visually-hidden"> of <?= e($item['product_title']) ?></span>
                            </a>
                        <?php endif; ?>
                    </span>
                    <span><?= money(OrderController::eachPrice($item) * (int) $item['qty']) ?></span>
                </li>
            <?php endforeach; ?>
            <li class="checkout-lines-total"><span>Total</span><span><?= money($order['order_total']) ?></span></li>
            <li><span>Paid</span><span><?= money($order['amount_paid']) ?></span></li>
            <?php if ($balance > 0 && $order['order_status'] !== 'Cancelled'): ?>
                <li class="checkout-lines-total"><span>Still to pay</span><span class="text-danger"><?= money($balance) ?></span></li>
            <?php endif; ?>
        </ul>
        <p>
            <?= $order['delivery_method'] === 'Delivery' ? 'Delivery to: ' . e($order['delivery_address']) : 'Collect from: ' . e(SITE_ADDRESS) ?>
        </p>
        <?php if ($isOwner): ?>
            <p>
                <a href="<?= url('actions/download_invoice_action.php?order=' . (int) $order['order_id']) ?>" target="_blank" rel="noopener" class="btn btn-outline-site btn-small-site">Download Invoice (PDF)</a>
                <a href="<?= url('views/account/order_history.php') ?>" class="btn btn-outline-site btn-small-site">All my orders</a>
            </p>
        <?php endif; ?>
    </section>
<?php endif; ?>
</div>

<?php
clear_old();
require __DIR__ . '/layout/footer.php';
?>
