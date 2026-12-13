<?php
// Delete Account: explains what happens, then asks for the password
// and for DELETE to be typed. Blocked while an order is in progress.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_login();

$openOrders = (new CustomerController())->countOpenOrders((int) $_SESSION['customer_id']);
$errors     = get_form_errors();

$pageTitle = 'Delete Account';
require __DIR__ . '/../layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>Delete Account</h1>
        <p>We are sorry to see you go.</p>
    </div>
</section>

<div class="container account-layout">
    <?php require __DIR__ . '/../layout/account_nav.php'; ?>

    <div class="account-main">
        <section class="booking-box account-narrow">
            <?php if (isset($errors['form'])): ?>
                <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
            <?php endif; ?>

            <h2>What happens when you delete your account</h2>
            <ul class="delete-facts">
                <li>You can no longer log in, and your cart is emptied.</li>
                <li>Any upcoming appointments are cancelled.</li>
                <li>Invoices and payments are kept for the shop's accounts, but are no longer linked to you.</li>
                <li>This cannot be undone. You can always create a new account later.</li>
            </ul>

            <?php if ($openOrders > 0): ?>
                <div class="alert alert-warning">
                    <span class="material-symbols-outlined" aria-hidden="true">info</span>
                    You have <?= $openOrders ?> order(s) still in progress. You can delete your account once they are delivered or cancelled.
                    <a href="<?= url('views/account/order_history.php') ?>">See my orders</a>
                </div>
            <?php else: ?>
                <form action="<?= url('actions/delete_account_action.php') ?>" method="POST" novalidate
                      data-confirm="Delete your account for good? You will be logged out and cannot undo this." data-confirm-yes="Delete My Account">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="password">Your password <span class="required">*</span></label>
                        <div class="password-wrap">
                            <input type="password" id="password" name="password" autocomplete="current-password" required>
                            <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
                                <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                        <?= field_error($errors, 'password') ?>
                    </div>
                    <div class="form-group">
                        <label for="confirm_text">Type <strong>DELETE</strong> to confirm <span class="required">*</span></label>
                        <input type="text" id="confirm_text" name="confirm_text" autocomplete="off" required>
                        <?= field_error($errors, 'confirm_text') ?>
                    </div>
                    <button type="submit" class="btn btn-danger-site">Delete My Account</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
