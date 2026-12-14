<?php
// The menu on the left of every "My Account" page: who is logged in,
// the pages in groups, and Log Out. The page in use is highlighted.
$accountGroups = [
    'Shopping' => [
        'my_account.php'      => ['Overview', 'dashboard'],
        'order_history.php'   => ['My Orders', 'receipt_long'],
        'wishlist.php'        => ['Saved Items', 'favorite'],
    ],
    'Eye care' => [
        'my_appointments.php' => ['My Appointments', 'calendar_month'],
    ],
    'Account settings' => [
        'edit_account.php'    => ['Edit Details', 'edit'],
        'change_pass.php'     => ['Change Password', 'lock'],
    ],
];
$thisPage    = basename($_SERVER['PHP_SELF']);
$navName     = (string) ($_SESSION['customer_name'] ?? '');
$navEmail    = (string) ($_SESSION['customer_email'] ?? '');
$navInitial  = $navName !== '' ? mb_strtoupper(mb_substr($navName, 0, 1)) : '?';
?>
<aside class="account-side">
    <!-- Who is logged in -->
    <div class="account-profile">
        <span class="account-avatar" aria-hidden="true"><?= e($navInitial) ?></span>
        <div class="account-profile-text">
            <p class="account-profile-name"><?= e($navName) ?></p>
            <p class="account-profile-email"><?= e($navEmail) ?></p>
        </div>
    </div>

    <nav class="account-nav" aria-label="My account">
        <?php foreach ($accountGroups as $group => $pages): ?>
            <p class="account-nav-group"><?= e($group) ?></p>
            <ul>
                <?php foreach ($pages as $file => [$label, $icon]): ?>
                    <li>
                        <a href="<?= url('views/account/' . $file) ?>" class="<?= $thisPage === $file ? 'active' : '' ?>"
                           <?= $thisPage === $file ? 'aria-current="page"' : '' ?>>
                            <span class="material-symbols-outlined" aria-hidden="true"><?= $icon ?></span>
                            <?= e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>

        <div class="account-nav-foot">
            <!-- A form, not a link, so another website cannot log people out -->
            <form action="<?= url('logout.php') ?>" method="POST">
                <?= csrf_field() ?>
                <button type="submit" class="account-nav-button">
                    <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                    Log Out
                </button>
            </form>
            <a href="<?= url('views/account/delete_account.php') ?>"
               class="account-nav-danger <?= $thisPage === 'delete_account.php' ? 'active' : '' ?>"
               <?= $thisPage === 'delete_account.php' ? 'aria-current="page"' : '' ?>>
                <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                Delete Account
            </a>
        </div>
    </nav>
</aside>
