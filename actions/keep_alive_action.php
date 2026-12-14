<?php
require_once __DIR__ . '/../core/core.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(400);
    exit;
}

require_staff();

http_response_code(204);
