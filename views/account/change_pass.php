<?php
// Change Password: the current password, then the new one twice.
require_once __DIR__ . '/../../core/core.php';
require_login();

$errors = get_form_errors();

$pageTitle = 'Change Password';
require __DIR__ . '/../layout/header.php';

// One password box with its show/hide button (used three times below)
$passwordBox = function (string $id, string $label, string $autocomplete, array $errors): void { ?>
    <div class="form-group">
        <label for="<?= $id ?>"><?= e($label) ?> <span class="required">*</span></label>
        <div class="password-wrap">
            <input type="password" id="<?= $id ?>" name="<?= $id ?>" autocomplete="<?= $autocomplete ?>" required>
            <button type="button" class="toggle-password" data-target="<?= $id ?>" aria-label="Show password">
                <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
            </button>
        </div>
        <?= field_error($errors, $id) ?>
    </div>
<?php };
?>

<section class="shop-banner">
    <div class="container">
        <h1>Change Password</h1>
        <p>Use at least 8 characters, with a letter and a number.</p>
    </div>
</section>

<div class="container account-layout">
    <?php require __DIR__ . '/../layout/account_nav.php'; ?>

    <div class="account-main">
        <section class="booking-box account-narrow">
            <?php if (isset($errors['form'])): ?>
                <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
            <?php endif; ?>

            <form action="<?= url('actions/change_pass_action.php') ?>" method="POST" novalidate>
                <?= csrf_field() ?>
                <?php $passwordBox('current_pass', 'Current password', 'current-password', $errors); ?>
                <?php $passwordBox('new_pass', 'New password', 'new-password', $errors); ?>
                <?php $passwordBox('confirm_pass', 'Type the new password again', 'new-password', $errors); ?>
                <button type="submit" class="btn btn-primary">Change Password</button>
            </form>
        </section>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
