<?php
// Logs the customer out and returns them to the home page.
// It only accepts the Log Out form (POST with a CSRF token), so another
// website cannot log customers out with a hidden link. Staff log out the
// same way (actions/staff_logout_action.php).
require_once __DIR__ . '/core/core.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    redirect('index.php');
}

// Empty the session, delete its cookie, then end it
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'],
              $params['secure'], $params['httponly']);
}
session_destroy();

// Start a fresh session only to show the message
session_start();
set_flash('success', 'You have been logged out.');
redirect('index.php');
