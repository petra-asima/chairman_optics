<?php
// Handles the chatbot answer form (views/admin/chatbot_form.php): a new answer,
// an edited one, or an answer to a question the assistant could not answer.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ChatbotController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/chatbot.php');
}

require_staff(['Receptionist', 'Optometrist']);

$faqId      = (int) ($_POST['faq_id'] ?? 0);
$questionId = (int) ($_POST['question_id'] ?? 0);
$formPage   = 'views/admin/chatbot_form.php' . ($faqId > 0 ? '?id=' . $faqId : ($questionId > 0 ? '?question=' . $questionId : ''));

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect($formPage);
}

$controller = new ChatbotController();
$data   = $controller->cleanAnswerForm($_POST);
$result = $controller->saveAnswer($data, (int) $_SESSION['staff_id'], $faqId, $questionId);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    set_old($data);
    redirect($formPage);
}

clear_old();
set_flash('success', $result['message']);
redirect('views/admin/chatbot.php' . ($questionId > 0 ? '?tab=Open' : ''));
