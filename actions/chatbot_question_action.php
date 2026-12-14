<?php
// Ignore, move back or delete a question the assistant could not answer
// (the buttons under each question on views/admin/chatbot.php).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ChatbotController.php';

require_post('views/admin/chatbot.php?tab=Open');

require_staff(['Receptionist', 'Optometrist']);

// Go back to the tab the button was on
$from = ($_POST['from'] ?? '') === 'Ignored' ? 'Ignored' : 'Open';

require_csrf('views/admin/chatbot.php?tab=' . $from);

$result = (new ChatbotController())->updateQuestion((int) ($_POST['question_id'] ?? 0), (string) ($_POST['op'] ?? ''));
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/chatbot.php?tab=' . $from);
