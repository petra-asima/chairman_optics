<?php
// Shown after a successful payment: the order number and what was bought.
// A customer can only see their own orders; a guest only the orders they
// paid for in this session.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/CustomiserController.php';

$controller = new OrderController();
$orderId    = (int) ($_GET['order'] ?? 0);
$order      = is_logged_in()
    ? $controller->getCustomerOrder($orderId, (int) $_SESSION['customer_id'])
    : $controller->getGuestOrder($orderId, $_SESSION['guest_orders'] ?? []);

if (!$order) {
    set_flash('error', 'That order was not found.');
    redirect('index.php');
}

$pageTitle = 'Order ' . $order['invoice_no'];
require __DIR__ . '/layout/header.php';
?>

<div class="container order-done">
    <?php $checkoutStep = 3; require __DIR__ . '/layout/checkout_steps.php'; ?>
    <div class="order-done-box">
        <span class="material-symbols-outlined order-done-icon" aria-hidden="true">check_circle</span>
        <h1>Thank you for your order</h1>
        <p>Your order number is <strong><?= e($order['invoice_no']) ?></strong>. Please keep it for your records.</p>

        <dl class="product-facts">
            <dt>Date</dt>
            <dd><?= e(date('d M Y, g:i a', strtotime($order['order_date']))) ?></dd>
            <dt>Status</dt>
            <dd><?= e($order['order_status']) ?></dd>
            <dt>Paid</dt>
            <dd><?= money($order['amount_paid']) ?> by <?= e($order['payment_method']) ?></dd>
            <dt>Payment reference</dt>
            <dd><?= e($order['pay_reference']) ?></dd>
            <dt><?= $order['delivery_method'] === 'Delivery' ? 'Deliver to' : 'Collect from' ?></dt>
            <dd><?= e($order['delivery_method'] === 'Delivery' ? $order['delivery_address'] : SITE_ADDRESS) ?></dd>
        </dl>

        <h2>Items</h2>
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
                    </span>
                    <span><?= money(OrderController::eachPrice($item) * (int) $item['qty']) ?></span>
                </li>
            <?php endforeach; ?>
            <li class="checkout-lines-total">
                <span>Total</span>
                <span><?= money($order['order_total']) ?></span>
            </li>
        </ul>

        <p>
            <a href="<?= url('actions/download_invoice_action.php?order=' . (int) $order['order_id']) ?>" class="btn btn-outline-site" target="_blank" rel="noopener">Download Invoice (PDF)</a>
            <a href="<?= url('views/all_products.php') ?>" class="btn btn-primary">Continue Shopping</a>
        </p>
        <?php if (!is_logged_in()): ?>
            <p class="field-hint">
                Your receipt and invoice have been emailed to <?= e($order['guest_email']) ?>.
                To check on your order later, use <a href="<?= url('views/track_order.php') ?>">Track an Order</a>
                with your order number and phone number.
            </p>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
