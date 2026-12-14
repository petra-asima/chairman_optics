<?php
// The login page for everybody: customers and every staff role.
// actions/login_action.php works out who it is from the email and password.
require_once __DIR__ . '/../core/core.php';
redirect_if_logged_in();

$pageTitle = 'Log In';
require __DIR__ . '/layout/auth_header.php';
?>

<div class="auth-card auth-card-small">
    <div class="auth-banner">
        <a href="<?= url('index.php') ?>">
            <img src="<?= url('images/logo.png') ?>" alt="<?= e(SITE_FULL_NAME) ?> - home" class="auth-banner-logo">
        </a>
        <h1>Log In</h1>
    </div>

    <div class="auth-content">
        <p class="auth-switch auth-switch-top">Don't have an account? <a href="<?= url('views/register.php') ?>">Sign up</a></p>

        <form action="<?= url('actions/login_action.php') ?>" method="POST" id="login-form" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="login_email">Email</label>
                <input type="email" id="login_email" name="login_email"
                       value="<?= old('login_email') ?>" placeholder="you@example.com"
                       autocomplete="username" maxlength="100" required>
            </div>

            <div class="form-group">
                <label for="login_pass">Password</label>
                <div class="password-wrap">
                    <input type="password" id="login_pass" name="login_pass"
                           placeholder="Your password" maxlength="200" autocomplete="current-password" required>
                    <button type="button" class="toggle-password" data-target="login_pass" aria-label="Show password">
                        <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-dark btn-block">Log In</button>
        </form>
    </div>
</div>

<?php
clear_old();
require __DIR__ . '/layout/auth_footer.php';
?>