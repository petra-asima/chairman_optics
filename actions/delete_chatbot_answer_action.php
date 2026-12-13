<?php
// Deletes a chatbot answer (the Delete button on views/admin/chatbot.php).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ChatbotController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/chatbot.php');
}

require_staff(['Receptionist', 'Optometrist']);

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/admin/chatbot.php');
}

$result = (new ChatbotController())->deleteAnswer((int) ($_POST['faq_id'] ?? 0), (int) $_SESSION['staff_id']);
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/chatbot.php');
