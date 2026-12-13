<?php
// The list of a customer's orders, used by My Account (recent orders)
// and My Orders (all orders). Set $listOrders before including this file.
require_once __DIR__ . '/../../controllers/CustomiserController.php';
?>
<ul class="order-rows">
    <?php foreach ($listOrders as $o): ?>
        <?php $balance = round((float) $o['order_total'] - (float) $o['amount_paid'], 2); ?>
        <li class="order-row">
            <div>
                <p class="order-row-title"><?= e($o['invoice_no']) ?></p>
                <p class="muted order-row-meta">
                    <?= e(date('j M Y', strtotime($o['order_date']))) ?> &middot;
                    <?= (int) $o['item_count'] ?> item<?= (int) $o['item_count'] === 1 ? '' : 's' ?> &middot;
                    <?= e($o['order_source'] === 'Online' ? 'Online' : 'In the shop') ?>
                </p>
                <?php if (!empty($o['first_design']) && ($design = CustomiserController::decodeSpec($o['first_design']))): ?>
                    <!-- A custom design in this order (the lenses are shown on the tracking page) -->
                    <p class="muted order-row-meta design-summary">
                        <span class="material-symbols-outlined" aria-hidden="true">design_services</span>
                        <?= e(CustomiserController::summary($design, null, null)) ?>
                        <?= (int) $o['design_count'] > 1 ? ' (+' . ((int) $o['design_count'] - 1) . ' more)' : '' ?>
                    </p>
                <?php endif; ?>
            </div>
            <div class="order-row-money">
                <span class="order-row-total"><?= money($o['order_total']) ?></span>
                <?php if ($balance > 0 && $o['order_status'] !== 'Cancelled'): ?>
                    <small class="text-danger"><?= money($balance) ?> to pay</small>
                <?php endif; ?>
            </div>
            <span class="badge <?= order_status_badge($o['order_status']) ?>"><?= e($o['order_status']) ?></span>
            <div class="order-row-actions">
                <a href="<?= url('views/track_order.php?order=' . (int) $o['order_id']) ?>" class="btn btn-outline-site btn-small-site">Track</a>
                <?php if ($o['order_status'] === 'Delivered'): ?>
                    <!-- Received: the customer can now review what they bought -->
                    <a href="<?= url('views/track_order.php?order=' . (int) $o['order_id'] . '#items') ?>" class="btn btn-outline-site btn-small-site"
                       aria-label="Review the items in <?= e($o['invoice_no']) ?>">Review</a>
                <?php endif; ?>
                <a href="<?= url('actions/download_invoice_action.php?order=' . (int) $o['order_id']) ?>" target="_blank" rel="noopener"
                   class="btn btn-outline-site btn-small-site" aria-label="Invoice PDF for <?= e($o['invoice_no']) ?>">Invoice</a>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
