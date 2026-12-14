<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BlogController.php';

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

$preview = ($_GET['preview'] ?? '') === '1';
if ($preview) {
    require_staff(['Optometrist']);
}
session_write_close();

$file = (new BlogController())->getMedia((int) ($_GET['id'] ?? 0), !$preview);
if (!$file) {
    http_response_code(404);
    exit;
}

$data = $file['media_data'];
$size = strlen($data);
$first = 0;
$last = $size - 1;
header('Cache-Control: private, no-store');
header('Accept-Ranges: bytes');
header('Content-Type: ' . $file['media_type']);

$range = $_SERVER['HTTP_RANGE'] ?? '';
if ($method === 'GET' && $range !== '') {
    if (preg_match('/^bytes=([0-9]*)-([0-9]*)$/D', $range, $parts) && ($parts[1] !== '' || $parts[2] !== '')) {
        if ($parts[1] === '') {
            $first = max(0, $size - (int) $parts[2]);
        } else {
            $first = (int) $parts[1];
            $last = $parts[2] === '' ? $last : min($last, (int) $parts[2]);
        }
        if ($first > $last) {
            header("Content-Range: bytes */{$size}");
            http_response_code(416);
            exit;
        }
        header("Content-Range: bytes {$first}-{$last}/{$size}");
        http_response_code(206);
    }
}

$length = $last - $first + 1;
header('Content-Length: ' . $length);
if ($method === 'GET') {
    echo $length === $size ? $data : substr($data, $first, $length);
}
