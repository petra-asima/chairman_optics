<?php
// Security used by every page (loaded by core/core.php):
//   1. error pages that never show technical details to visitors
//   2. security headers, sent with every page
//   3. logins that end by themselves (time limits, password changed)
//   4. limits on how often something can be tried (guessing passwords, spam)
//   5. the password rule, the same for customers and staff

// ---------------------------------------------------------------
// 1. Errors. Anything unexpected stops the page, is written to
//    error/error.log, and the visitor only sees a short apology.
// ---------------------------------------------------------------

function show_error_page(string $details): void
{
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $details . PHP_EOL);
        return;
    }
    // Throw away a half-finished page
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
        header_remove('Content-Disposition');
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Something went wrong</title></head>'
       . '<body><h1>Sorry, something went wrong</h1><p>Nothing was changed. Please go back and try again.</p>'
       . '<p><a href="' . htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') . 'index.php">Back to the home page</a></p>';
    if (IS_LOCAL) { // details only on the developer's own computer
        echo '<pre>' . htmlspecialchars($details, ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    echo '</body></html>';
}

set_exception_handler(function (Throwable $ex): void {
    $details = get_class($ex) . ': ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine();
    log_error('Unexpected error: ' . $details);
    show_error_page($details);
});

// Fatal errors (such as running out of memory) do not reach the handler above
register_shutdown_function(function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        show_error_page($error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
    }
});

// ---------------------------------------------------------------
// 2. Security headers
// ---------------------------------------------------------------

/** A random code for this page. Only scripts that carry it (or come from our own files) may run. */
function csp_nonce(): string
{
    static $nonce = null;
    return $nonce ??= base64_encode(random_bytes(16));
}

/**
 * Many servers receive HTTPS in a "proxy" program, which passes the request on
 * to PHP and adds X-Forwarded-... headers. Visitors can fake those headers, so
 * they are believed only when the request comes from this same computer.
 */
function behind_proxy(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    return behind_proxy() && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Once LIVE_SITE_URL starts with https://, send visitors on http there. */
function redirect_to_https(): void
{
    if (IS_LOCAL || is_https() || !str_starts_with(LIVE_SITE_URL, 'https://')
        || !in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        return;
    }
    // Already sent a moment ago and still not on https? Then the server does
    // not tell PHP about https. Show the page instead of redirecting forever.
    if (isset($_COOKIE['co_to_https'])) {
        error_log('HTTPS is on in core.php, but the server does not report it to PHP.');
        return;
    }
    setcookie('co_to_https', '1', ['expires' => time() + 10, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);

    $page = $_SERVER['REQUEST_URI'] ?? '';
    $page = str_starts_with($page, BASE_URL) ? substr($page, strlen(BASE_URL)) : '';
    header('Location: ' . LIVE_SITE_URL . $page, true, 302);
    exit;
}

function send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header_remove('X-Powered-By'); // do not say which PHP version this is

    // What the page may load. A script injected by an attacker is not on the list.
    header('Content-Security-Policy: ' . implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'nonce-" . csp_nonce() . "'",
        "style-src 'self' https://fonts.googleapis.com",
        "style-src-attr 'unsafe-inline'",              // style="--swatch: ..." on the colour dots
        "font-src 'self' https://fonts.gstatic.com",
        "img-src 'self' data: blob:",
        "media-src 'self'",
        "connect-src 'self'",
        'frame-src https://www.youtube-nocookie.com',  // the video on the Services page
        "form-action 'self' https://paystack.com https://*.paystack.com",
        "object-src 'none'",
        "base-uri 'self'",
        "frame-ancestors 'none'",                      // no other website may show ours in a frame
    ]));
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}

// ---------------------------------------------------------------
// 3. Logins that end by themselves
// ---------------------------------------------------------------

// Customers are logged out after this many minutes without any activity
// (staff: STAFF_TIMEOUT_MINUTES in core.php)
const CUSTOMER_TIMEOUT_MINUTES = 60;

// Everybody logs in again after this many hours, even when active
const LOGIN_MAX_HOURS = 12;

/** The password now saved for the person logged in, or '' if the account is gone. */
function current_password_hash(): string
{
    if (is_staff_logged_in()) {
        require_once __DIR__ . '/../classes/StaffClass.php';
        return (string) (new StaffClass())->getPasswordHash((int) $_SESSION['staff_id']);
    }
    require_once __DIR__ . '/../classes/CustomerClass.php';
    return (string) (new CustomerClass())->getPasswordHash((int) $_SESSION['customer_id']);
}

/**
 * Tie this login to the current password. Call it after logging in and
 * after the person changes their own password. When the password changes,
 * every other device that was logged in with the old one is logged out.
 */
function mark_login(): void
{
    $_SESSION['login_mark']  = hash('sha256', current_password_hash());
    $_SESSION['login_at']    = $_SESSION['login_at'] ?? time();
    $_SESSION['last_active'] = time();
}

/** Runs on every page: ends a login that is too old, idle, or no longer valid. */
function check_login(): void
{
    if (!is_logged_in() && !is_staff_logged_in()) {
        return;
    }
    $hash  = current_password_hash();
    $valid = $hash !== '' && hash_equals(hash('sha256', $hash), (string) ($_SESSION['login_mark'] ?? ''));
    $tooOld = time() - (int) ($_SESSION['login_at'] ?? 0) > LOGIN_MAX_HOURS * 3600;
    $idle   = is_logged_in() && time() - (int) ($_SESSION['last_active'] ?? 0) > CUSTOMER_TIMEOUT_MINUTES * 60;

    if (!$valid || $tooOld || $idle) {
        clear_staff_session();
        clear_customer_session();
        set_flash('error', 'You have been logged out for your security. Please log in again.');
        return;
    }
    $_SESSION['last_active'] = time();
}

// ---------------------------------------------------------------
// 4. Limits on tries
//    Example: if (too_many_tries('track', client_ip(), 20, 600)) { ... }
// ---------------------------------------------------------------

function client_ip(): string
{
    // Behind a proxy the visitor's address is the last one the proxy wrote down
    if (behind_proxy() && isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $list = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim(end($list));
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

/** Has this person (email, IP address ...) already tried $max times in the last $seconds? */
function too_many_tries(string $what, string $who, int $max, int $seconds): bool
{
    require_once __DIR__ . '/../classes/RateLimitClass.php';
    return (new RateLimitClass())->countTries($what . '|' . $who, $seconds) >= $max;
}

function add_try(string $what, string $who): void
{
    require_once __DIR__ . '/../classes/RateLimitClass.php';
    (new RateLimitClass())->addTry($what . '|' . $who);
}

function clear_tries(string $what, string $who): void
{
    require_once __DIR__ . '/../classes/RateLimitClass.php';
    (new RateLimitClass())->clearTries($what . '|' . $who);
}

/** For forms: counts this try, and says if it is one too many. */
function form_limit_reached(string $form, int $max, int $seconds): bool
{
    if (too_many_tries($form, client_ip(), $max, $seconds)) {
        log_error('Limit reached: ' . $form . ' from ' . client_ip());
        return true;
    }
    add_try($form, client_ip());
    return false;
}

// ---------------------------------------------------------------
// 5. Passwords
// ---------------------------------------------------------------

// The Admin password written in database/chairmanoptics.sql. Everyone with
// the project files can read it, so it must be changed at the first login.
const STARTER_PASSWORD = 'ChangeMe@2026';

// Passwords that follow the rule but are the first ones attackers try
const COMMON_PASSWORDS = [
    'password1', 'password12', 'password123', 'passw0rd', 'p@ssw0rd', 'p@ssword1', 'qwerty123', 'qwertyuiop1',
    'abc12345', 'abcd1234', 'abc123456', '1234abcd', '12345678a', '123456789a', 'a12345678', 'a123456789',
    '1q2w3e4r', '1qaz2wsx', 'q1w2e3r4', 'admin123', 'admin1234', 'admin2026', 'welcome1', 'welcome123',
    'letmein1', 'letmein123', 'iloveyou1', 'iloveyou2', 'jesus123', 'jesus1234', 'blessed1', 'blessed123',
    'ghana123', 'ghana1234', 'ghana2026', 'kumasi123', 'football1', 'monkey123', 'dragon123', 'sunshine1',
    'princess1', 'test1234', 'testing123', 'user1234', 'changeme1', 'changeme123', 'changeme@2026',
    'chairman1', 'chairman123', 'chairman2026', 'optics123', 'glasses123',
];

/** What is wrong with a new password, in plain words, or '' when it is fine. */
function password_problem(string $password, string $email = ''): string
{
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Use at least 8 characters with at least one letter and one number.';
    }
    if (strlen($password) > 72) { // password_hash() ignores anything after 72
        return 'Use 72 characters or fewer.';
    }
    $name = strtolower(strstr($email, '@', true) ?: '');
    if (in_array(strtolower($password), COMMON_PASSWORDS, true)
        || (strlen($name) >= 4 && strpos(strtolower($password), $name) !== false)) {
        return 'That password is too easy to guess. Please choose another.';
    }
    return '';
}
