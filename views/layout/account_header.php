<?php
// The heading at the top of every "My Account" page: where you are
// (Home > My Account > page), the page name and one line about it.
// Set $accountTitle and $accountIntro before including this file.
$onOverview = basename($_SERVER['PHP_SELF']) === 'my_account.php';
?>
<div class="account-head">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="<?= url('index.php') ?>">Home</a></li>
                <?php if ($onOverview): ?>
                    <li aria-current="page">My Account</li>
                <?php else: ?>
                    <li><a href="<?= url('views/account/my_account.php') ?>">My Account</a></li>
                    <li aria-current="page"><?= e($accountTitle) ?></li>
                <?php endif; ?>
            </ol>
        </nav>
        <h1><?= e($accountTitle) ?></h1>
        <?php if (!empty($accountIntro)): ?>
            <p><?= e($accountIntro) ?></p>
        <?php endif; ?>
    </div>
</div>
