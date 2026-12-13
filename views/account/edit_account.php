<?php
// Edit Details: the customer's name, gender, email and phone.
// Changing the email needs the current password (the email is the login).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_login();

$customer = (new CustomerController())->getCustomerById((int) $_SESSION['customer_id']);
$errors   = get_form_errors();
$values   = $_SESSION['old'] ?? $customer;
$val      = fn(string $key): string => e($values[$key] ?? '');

$pageTitle = 'Edit Details';
require __DIR__ . '/../layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>Edit Details</h1>
        <p>Keep your phone number up to date so we can reach you about your glasses and appointments.</p>
    </div>
</section>

<div class="container account-layout">
    <?php require __DIR__ . '/../layout/account_nav.php'; ?>

    <div class="account-main">
        <section class="booking-box">
            <?php if (isset($errors['form'])): ?>
                <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
            <?php endif; ?>

            <form action="<?= url('actions/edit_account_action.php') ?>" method="POST" novalidate>
                <?= csrf_field() ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="customer_fname">First Name <span class="required">*</span></label>
                        <input type="text" id="customer_fname" name="customer_fname" value="<?= $val('customer_fname') ?>" maxlength="50" autocomplete="given-name" required>
                        <?= field_error($errors, 'fname') ?>
                    </div>
                    <div class="form-group">
                        <label for="customer_lname">Last Name <span class="required">*</span></label>
                        <input type="text" id="customer_lname" name="customer_lname" value="<?= $val('customer_lname') ?>" maxlength="50" autocomplete="family-name" required>
                        <?= field_error($errors, 'lname') ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="customer_gender">Gender <span class="required">*</span></label>
                    <select id="customer_gender" name="customer_gender" required>
                        <?php foreach (GENDERS as $gender): ?>
                            <option value="<?= e($gender) ?>" <?= ($values['customer_gender'] ?? '') === $gender ? 'selected' : '' ?>><?= e($gender) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'gender') ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="customer_contact">Phone Number <span class="required">*</span></label>
                        <input type="tel" id="customer_contact" name="customer_contact" value="<?= $val('customer_contact') ?>" maxlength="20" autocomplete="tel" required>
                        <?= field_error($errors, 'contact') ?>
                    </div>
                    <div class="form-group">
                        <label for="customer_email">Email <span class="required">*</span></label>
                        <input type="email" id="customer_email" name="customer_email" value="<?= $val('customer_email') ?>" maxlength="100" autocomplete="email" required>
                        <p class="field-hint">You log in with this email.</p>
                        <?= field_error($errors, 'email') ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="current_pass">Current password (only needed if you change your email)</label>
                    <div class="password-wrap">
                        <input type="password" id="current_pass" name="current_pass" autocomplete="current-password">
                        <button type="button" class="toggle-password" data-target="current_pass" aria-label="Show password">
                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                        </button>
                    </div>
                    <?= field_error($errors, 'current_pass') ?>
                </div>

                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </section>
    </div>
</div>

<?php
clear_old();
require __DIR__ . '/../layout/footer.php';
?>
