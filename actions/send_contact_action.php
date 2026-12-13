<?php
// Handles the form on the Contact page. Anyone may send it, logged in or not.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ContactController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/contact.php');
}

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/contact.php');
}

$data = [
    'sender_name'  => trim((string) ($_POST['sender_name'] ?? '')),
    'sender_phone' => preg_replace('/\s+/', '', (string) ($_POST['sender_phone'] ?? '')),
    'sender_email' => trim((string) ($_POST['sender_email'] ?? '')),
    'subject'      => (string) ($_POST['subject'] ?? ''),
    'message'      => trim((string) ($_POST['message'] ?? '')),
    'website'      => trim((string) ($_POST['website'] ?? '')),  // the hidden spam trap
];

$result = (new ContactController())->sendMessage(
    $data,
    is_logged_in() ? (int) $_SESSION['customer_id'] : null,
    $_SESSION['contact_sent_at'] ?? null
);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    set_old($data);
    redirect('views/contact.php');
}

if ($result['saved']) {
    $_SESSION['contact_sent_at'] = time();
}
clear_old();
set_flash('success', $result['message']);
redirect('views/contact.php');
