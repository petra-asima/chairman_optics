<?php
// The checkout progress line: Cart > Delivery and payment > Done.
// Set $checkoutStep (1, 2 or 3) before including this file.
// Shows customers where they are and what is left (continuity, visibility of status).
$checkoutStep = $checkoutStep ?? 1;
$steps = [1 => 'Cart', 2 => 'Delivery and payment', 3 => 'Done'];
?>
<ol class="progress-steps" aria-label="Checkout progress">
    <?php foreach ($steps as $number => $name): ?>
        <li class="<?= $number < $checkoutStep ? 'is-done' : '' ?> <?= $number === $checkoutStep ? 'is-current' : '' ?>"
            <?= $number === $checkoutStep ? 'aria-current="step"' : '' ?>>
            <span class="progress-dot" aria-hidden="true">
                <?php if ($number < $checkoutStep): ?><span class="material-symbols-outlined">check</span><?php else: ?><?= $number ?><?php endif; ?>
            </span>
            <span class="progress-name"><?= e($name) ?></span>
            <?php if ($number < $checkoutStep): ?><span class="visually-hidden">(done)</span><?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>
