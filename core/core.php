<?php

// The canonical site URL includes the application path and trailing slash.
define('LIVE_SITE_URL', 'http://169.239.251.102:442/~petra.asima/e_com_final_project/');

// A loopback client and localhost Host header are both required for development mode.
define('IS_LOCAL', PHP_SAPI === 'cli'
    || (preg_match('/^localhost(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '') === 1
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && !isset($_SERVER['HTTP_X_FORWARDED_FOR'])));

define('BASE_URL', IS_LOCAL ? '/chairmanoptics/' : parse_url(LIVE_SITE_URL, PHP_URL_PATH));

error_reporting(E_ALL);
ini_set('display_errors', IS_LOCAL ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../error/error.log');

require_once __DIR__ . '/security.php';
redirect_to_https();
send_security_headers();

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('CO_SESSION');
    ini_set('session.cookie_path', BASE_URL);

    // Set Secure only on HTTPS requests so cookies also work during local HTTP development.
    if (is_https()) {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

date_default_timezone_set('Africa/Accra');

function site_origin(): string
{
    if (IS_LOCAL) {
        return 'http://' . $_SERVER['HTTP_HOST'];
    }
    return preg_replace('#^(https?://[^/]+).*$#', '$1', LIVE_SITE_URL);
}

const GENDERS = ['Female', 'Male', 'Prefer not to say'];

require_once __DIR__ . '/db_class.php';

require_once __DIR__ . '/settings.php';
define('SITE_NAME', setting('business_name'));
define('SITE_FULL_NAME', setting('business_full_name'));
define('SITE_PHONE', setting('phone'));
define('SITE_EMAIL', setting('email'));
define('SITE_ADDRESS', setting('address'));

// Helpers

function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($amount): string
{
    return 'GH₵ ' . number_format((float) $amount, 2);
}

function order_status_badge(string $status): string
{
    $classes = [
        'Pending'   => 'badge-warning',
        'Cutting'   => 'badge-info',
        'Fitting'   => 'badge-info',
        'Ready'     => 'badge-success',
        'Delivered' => 'badge-muted',
        'Cancelled' => 'badge-danger',
    ];
    return $classes[$status] ?? 'badge-muted';
}

function appointment_status_badge(string $status): string
{
    $classes = [
        'Booked'    => 'badge-warning',
        'Confirmed' => 'badge-info',
        'Completed' => 'badge-success',
        'Cancelled' => 'badge-danger',
        'No-show'   => 'badge-muted',
    ];
    return $classes[$status] ?? 'badge-muted';
}

// A full link to a page, e.g. for an email: http://host/.../views/track_order.php
// On the live site (and in the cron reminder script) it always uses
// LIVE_SITE_URL, because the Host header comes from the browser and could be
// faked to put someone else's address into our emails. Only on localhost is
// the visited address used, so links work while testing.
function site_link(string $path): string
{
    if (IS_LOCAL && isset($_SERVER['HTTP_HOST'])) {
        return site_origin() . url($path);
    }
    return LIVE_SITE_URL . ltrim($path, '/');
}

function log_error(string $message): void
{
    $message = preg_replace('/[\r\n]+/', ' ', $message);
    error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, __DIR__ . '/../error/error.log');
}

// Messages shown once on the next page (success or error)

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash()
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// Keep what the user typed when a form is sent back with errors

function set_old(array $data): void
{
    $_SESSION['old'] = $data;
}

function old(string $field): string
{
    return e($_SESSION['old'][$field] ?? '');
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

function get_form_errors(): array
{
    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_errors']);
    return $errors;
}

function field_error(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>';
}

// CSRF protection: every form sends a hidden token that must match

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token']) && is_string($sent) && hash_equals($_SESSION['csrf_token'], $sent);
}


function require_post(string $page): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($page);
    }
}

function require_csrf(string $page): void
{
    if (!csrf_valid()) {
        if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
            && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') === 0) {
            set_flash('error', 'The upload exceeded the server’s total form size limit. Choose smaller files and try again.');
            redirect($page);
        }
        set_flash('error', 'Your session expired. Please try again.');
        redirect($page);
    }
}

// Customer login checks

function is_logged_in(): bool
{
    return isset($_SESSION['customer_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect('views/login.php');
    }
}

function redirect_if_logged_in(): void
{
    if (is_staff_logged_in()) {
        if (isset($_SESSION['flash'])) {
            set_flash('error', 'That needs a customer account. You are logged in as staff.');
        }
        unset($_SESSION['after_login']);
        redirect('views/admin/dashboard.php');
    }
    if (is_logged_in()) {
        redirect('index.php');
    }
}

function clear_customer_session(): void
{
    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email'],
          $_SESSION['login_mark'], $_SESSION['login_at'], $_SESSION['last_active']);
}


const CART_COOKIE = 'co_cart';
const CART_COOKIE_DAYS = 30;

/**
 * The owner of the current cart.
 * @param bool $create  true = give a guest a new cart code if they have
 *                      none. Only pass true before any HTML is sent,
 *                      because it sets a cookie (actions do this).
 * @return array ['customer_id' => int|null, 'guest_key' => string|null]
 */
function cart_owner(bool $create = false): array
{
    if (is_logged_in()) {
        return ['customer_id' => (int) $_SESSION['customer_id'], 'guest_key' => null];
    }

    $key = $_COOKIE[CART_COOKIE] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $key)) {
        $key = '';
    }

    if ($key === '' && $create) {
        $key = bin2hex(random_bytes(16));
        setcookie(CART_COOKIE, $key, [
            'expires'  => time() + CART_COOKIE_DAYS * 24 * 60 * 60,
            'path'     => BASE_URL,
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => is_https(),
        ]);
        $_COOKIE[CART_COOKIE] = $key;
    }

    return ['customer_id' => null, 'guest_key' => $key !== '' ? $key : null];
}

function forget_guest_cart(): void
{
    setcookie(CART_COOKIE, '', ['expires' => time() - 3600, 'path' => BASE_URL]);
    unset($_COOKIE[CART_COOKIE]);
}


const STAFF_TIMEOUT_MINUTES = 30;

function is_staff_logged_in(): bool
{
    return isset($_SESSION['staff_id']);
}

function staff_role(): string
{
    return $_SESSION['staff_role'] ?? '';
}

function staff_can(array $allowedRoles = []): bool
{
    if (!is_staff_logged_in()) {
        return false;
    }
    if (staff_role() === 'Admin' || empty($allowedRoles)) {
        return true;
    }
    return in_array(staff_role(), $allowedRoles, true);
}

function clear_staff_session(): void
{
    unset($_SESSION['staff_id'], $_SESSION['staff_name'],
          $_SESSION['staff_role'], $_SESSION['staff_last_active'], $_SESSION['must_change_pass'],
          $_SESSION['login_mark'], $_SESSION['login_at'], $_SESSION['last_active']);
}

function require_staff(array $allowedRoles = []): void
{
    if (is_logged_in()) {
        log_access_denied(null, 'Customer #' . (int) $_SESSION['customer_id']);
        set_flash('error', 'That page is for staff only.');
        redirect('index.php');
    }
    if (!is_staff_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect('views/login.php');
    }

    $lastActive = $_SESSION['staff_last_active'] ?? time();
    if (time() - $lastActive > STAFF_TIMEOUT_MINUTES * 60) {
        clear_staff_session();
        set_flash('error', 'You were logged out after ' . STAFF_TIMEOUT_MINUTES . ' minutes of inactivity.');
        redirect('views/login.php');
    }
    $_SESSION['staff_last_active'] = time();

    require_once __DIR__ . '/../classes/StaffClass.php';
    $staffModel = new StaffClass();
    $account    = $staffModel->getStaffById((int) $_SESSION['staff_id']);

    if (!$account || (int) $account['is_active'] !== 1) {
        clear_staff_session();
        set_flash('error', 'Your account has been disabled. Please contact the Admin.');
        redirect('views/login.php');
    }
    $_SESSION['staff_role'] = $account['role_name'];
    $_SESSION['staff_name'] = $account['staff_fname'] . ' ' . $account['staff_lname'];

    if (!empty($_SESSION['must_change_pass']) && staff_role() === 'Admin'
        && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['staff_form.php', 'reset_staff_pass_action.php'], true)) {
        set_flash('error', 'You are using the starter password. Please set a new one under "Reset password" first.');
        redirect('views/admin/staff_form.php?id=' . (int) $_SESSION['staff_id']);
    }

    if (!staff_can($allowedRoles)) {
        log_access_denied((int) $_SESSION['staff_id'], staff_role());
        set_flash('error', 'Your role does not have access to that page.');
        redirect('views/admin/dashboard.php');
    }
}

function log_access_denied(?int $staffId, string $who): void
{
    require_once __DIR__ . '/../classes/AuditClass.php';
    (new AuditClass())->log($staffId, 'ACCESS_DENIED', $who . ' tried to open ' . basename($_SERVER['SCRIPT_NAME'] ?? ''));
}

// End logins that are too old, idle, or whose password has changed (core/security.php)
check_login();
