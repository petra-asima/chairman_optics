<?php
// The "Ask us" assistant (js/chatbot.js) sends each message here and gets
// the answer back as JSON (data, not a page), so the chat updates in place.
// This is the one action that answers with JSON instead of a redirect.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ChatbotController.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(400);
    echo json_encode(['replies' => [['text' => 'Please refresh the page and try again.', 'links' => []]], 'options' => []]);
    exit;
}

if (form_limit_reached('chat', 120, 600)) {
    http_response_code(429);
    echo json_encode(['replies' => [['text' => 'You have sent a lot of messages. Please wait a few minutes.', 'links' => []]], 'options' => []]);
    exit;
}

// A short question only (stops very long messages)
$message = mb_substr(trim((string) ($_POST['message'] ?? '')), 0, 300);

$result = (new ChatbotController())->reply($message, $_SESSION);
echo json_encode($result);
