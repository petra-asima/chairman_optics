<?php
// Included at the top of every page and action.
// Sets up errors, the session, settings and shared helper functions.

// The full address of the live site, ending with a slash.
// TO TURN ON HTTPS: when the site has a working https address, write it here,
// e.g. 'https://example.com/shop/'. Nothing else in the code needs changing:
// visitors on http are then sent to https, and cookies only travel encrypted.
// (Also change the addresses in robots.txt.)
define('LIVE_SITE_URL', 'http://169.239.251.102:442/~petra.asima/e_com_final_project/');

// Is this the developer's own computer? Both the address AND the visitor must
// be local: the address alone comes from the browser and can be faked.
define('IS_LOCAL', PHP_SAPI === 'cli'
    || (preg_match('/^localhost(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '') === 1
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && !isset($_SERVER['HTTP_X_FORWARDED_FOR'])));

define('BASE_URL', IS_LOCAL ? '/chairmanoptics/' : parse_url(LIVE_SITE_URL, PHP_URL_PATH));

// Errors: show them on localhost, hide them on the live server, always log them
error_reporting(E_ALL);
ini_set('display_errors', IS_LOCAL ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../error/error.log');

require_once __DIR__ . '/security.php';
redirect_to_https();
send_security_headers();

// Session with safer cookie settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    // Our own cookie name, sent only to our own folder. The school server
    // hosts many projects: with the normal name, a login on another project
    // would be shared with this one.
    session_name('CO_SESSION');
    ini_set('session.cookie_path', BASE_URL);

    // Only mark the cookie as secure when the page is really on HTTPS.
    // On plain HTTP a secure-only cookie would never be sent back, and
    // every page would start a new session.
    if (is_https()) {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

date_default_timezone_set('Africa/Accra');

// The start of the address the visitor is using, e.g. http://169.239.251.102:442
// Only localhost uses the visited address. It comes from the browser and can
// be faked, so the live site always uses its own address.
function site_origin(): string
{
    if (IS_LOCAL) {
        return 'http://' . $_SERVER['HTTP_HOST'];
    }
    return preg_replace('#^(https?://[^/]+).*$#', '$1', LIVE_SITE_URL);
}

// Options for the gender dropdown on the registration form
const GENDERS = ['Female', 'Male', 'Prefer not to say'];

require_once __DIR__ . '/db_class.php';

// Business details used across the site. They are edited by the Admin on
// Business Settings (views/admin/settings.php) and kept in co_settings;
// see core/settings.php. Kept as constants so every page can use them.
require_once __DIR__ . '/settings.php';
define('SITE_NAME', setting('business_name'));
define('SITE_FULL_NAME', setting('business_full_name'));
define('SITE_PHONE', setting('phone'));
define('SITE_EMAIL', setting('email'));
define('SITE_ADDRESS', setting('address'));

// ---------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------

// Full link from the project root: url('views/login.php') → /chairmanoptics/views/login.php
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

// Send the browser to another page, then stop this script
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// Make text safe to print inside HTML
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Show an amount in Ghana cedis: money(1250.5) → GH₵ 1,250.50
function money($amount): string
{
    return 'GH₵ ' . number_format((float) $amount, 2);
}

// The badge colour for an order status. The status word is always shown
// in the badge too, so the colour is never the only clue.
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

// The badge colour for an appointment status (the word is always shown too)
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

// Write a timestamped line to error/error.log
function log_error(string $message): void
{
    // One line per entry, so nobody can add fake lines to the log
    $message = preg_replace('/[\r\n]+/', ' ', $message);
    error_log('[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, 3, __DIR__ . '/../error/error.log');
}

// ---------------------------------------------------------------
// Messages shown once on the next page (success or error)
// ---------------------------------------------------------------

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Returns the message and removes it so it only shows once
function get_flash()
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// ---------------------------------------------------------------
// Keep what the user typed when a form is sent back with errors
// ---------------------------------------------------------------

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

// Field errors sent back by an action, read once by the form page
function get_form_errors(): array
{
    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_errors']);
    return $errors;
}

// Prints the error message under one form field, if it has one
function field_error(array $errors, string $field): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>';
}

// ---------------------------------------------------------------
// CSRF protection: every form sends a hidden token that must match
// ---------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Prints the hidden input inside a form
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token']) && is_string($sent) && hash_equals($_SESSION['csrf_token'], $sent);
}

// ---------------------------------------------------------------
// Checks at the top of every action that receives a form.
// Both send the visitor to $page when the check fails.
// ---------------------------------------------------------------

// Only continue if a form was sent (not if the link was typed in)
function require_post(string $page): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($page);
    }
}

// Only continue if the form came from our own site
function require_csrf(string $page): void
{
    if (!csrf_valid()) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect($page);
    }
}

// ---------------------------------------------------------------
// Customer login checks
// ---------------------------------------------------------------

function is_logged_in(): bool
{
    return isset($_SESSION['customer_id']);
}

// Send visitors who are not logged in to the login page
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect('views/login.php');
    }
}

// Anyone already logged in does not need the login or register pages:
// staff go to the back office, customers to the home page
function redirect_if_logged_in(): void
{
    if (is_staff_logged_in()) {
        // They pressed something only customers can do, such as saving a product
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

// Remove only the customer details from the session
function clear_customer_session(): void
{
    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email'],
          $_SESSION['login_mark'], $_SESSION['login_at'], $_SESSION['last_active']);
}

// ---------------------------------------------------------------
// Whose cart is it?
// A logged-in customer's cart is linked to their customer_id.
// A guest's cart is linked to a random code kept in a cookie in their
// own browser (saved in the ip_add column of co_cart). The shoppn lab
// used the IP address instead, but many people in Ghana share one IP
// address (mobile networks, school and office Wi-Fi), so strangers
// would see each other's carts.
// ---------------------------------------------------------------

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

    // Only accept a code in our own format (32 hex characters)
    $key = $_COOKIE[CART_COOKIE] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $key)) {
        $key = '';
    }

    if ($key === '' && $create) {
        $key = bin2hex(random_bytes(16));
        setcookie(CART_COOKIE, $key, [
            'expires'  => time() + CART_COOKIE_DAYS * 24 * 60 * 60,
            'path'     => BASE_URL,
            'httponly' => true,       // JavaScript cannot read it
            'samesite' => 'Lax',
            'secure'   => is_https(),
        ]);
        $_COOKIE[CART_COOKIE] = $key; // so the rest of this request can use it
    }

    return ['customer_id' => null, 'guest_key' => $key !== '' ? $key : null];
}

/** Remove the guest cart cookie (after the cart moves into an account). */
function forget_guest_cart(): void
{
    setcookie(CART_COOKIE, '', ['expires' => time() - 3600, 'path' => BASE_URL]);
    unset($_COOKIE[CART_COOKIE]);
}

// ---------------------------------------------------------------
// Staff login checks (back office)
// Everybody logs in on the same page (views/login.php), but staff use
// different session keys from customers, so a customer login never gives
// access to staff pages.
// ---------------------------------------------------------------

// Staff are logged out after this many minutes without any activity
const STAFF_TIMEOUT_MINUTES = 30;

function is_staff_logged_in(): bool
{
    return isset($_SESSION['staff_id']);
}

// The logged-in staff member's role, or an empty string
function staff_role(): string
{
    return $_SESSION['staff_role'] ?? '';
}

// Is the logged-in staff member allowed to use something?
// Admin can use everything. An empty list means any staff role.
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

// Remove only the staff details from the session
function clear_staff_session(): void
{
    unset($_SESSION['staff_id'], $_SESSION['staff_name'],
          $_SESSION['staff_role'], $_SESSION['staff_last_active'], $_SESSION['must_change_pass'],
          $_SESSION['login_mark'], $_SESSION['login_at'], $_SESSION['last_active']);
}

// Put this at the top of every staff page.
// Example: require_staff(['Receptionist', 'Optometrist']);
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

    // Log out staff who have been inactive for too long
    $lastActive = $_SESSION['staff_last_active'] ?? time();
    if (time() - $lastActive > STAFF_TIMEOUT_MINUTES * 60) {
        clear_staff_session();
        set_flash('error', 'You were logged out after ' . STAFF_TIMEOUT_MINUTES . ' minutes of inactivity.');
        redirect('views/login.php');
    }
    $_SESSION['staff_last_active'] = time();

    // Check the account in the database on every staff page. Then, when
    // the Admin disables an account or changes a role, it takes effect
    // straight away instead of when the person next logs in.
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

    // The starter password is written in the project files, so nothing else
    // can be opened until it is changed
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

// Record in the audit trail that somebody tried a page they may not use
function log_access_denied(?int $staffId, string $who): void
{
    require_once __DIR__ . '/../classes/AuditClass.php';
    (new AuditClass())->log($staffId, 'ACCESS_DENIED', $who . ' tried to open ' . basename($_SERVER['SCRIPT_NAME'] ?? ''));
}

// End logins that are too old, idle, or whose password has changed (core/security.php)
check_login();
