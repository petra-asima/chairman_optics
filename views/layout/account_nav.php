<?php
// The menu on the left of every "My Account" page.
// The page in use is highlighted.
$accountPages = [
    'my_account.php'      => ['My Account', 'person'],
    'order_history.php'   => ['My Orders', 'receipt_long'],
    'my_appointments.php' => ['My Appointments', 'calendar_month'],
    'wishlist.php'        => ['Saved Items', 'favorite'],
    'edit_account.php'    => ['Edit Details', 'edit'],
    'change_pass.php'     => ['Change Password', 'lock'],
    'delete_account.php'  => ['Delete Account', 'delete'],
];
$thisPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="account-nav" aria-label="My account">
    <ul>
        <?php foreach ($accountPages as $file => [$label, $icon]): ?>
            <li>
                <a href="<?= url('views/account/' . $file) ?>" class="<?= $thisPage === $file ? 'active' : '' ?>"
                   <?= $thisPage === $file ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined" aria-hidden="true"><?= $icon ?></span>
                    <?= e($label) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
