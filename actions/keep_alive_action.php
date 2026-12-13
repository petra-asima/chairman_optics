<?php
// "Stay logged in" in the staff timeout warning (js/ui.js).
// require_staff() counts this as activity, so the 30-minute timer starts
// again. It answers with "204 No Content" (nothing to show), so the page
// the person is working on is not changed.
require_once __DIR__ . '/../core/core.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(400);
    exit;
}

// If the session has already ended, this sends the browser to the login page
require_staff();

http_response_code(204);
