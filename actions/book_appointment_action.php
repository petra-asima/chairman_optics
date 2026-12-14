<?php
// Handles the online booking form (views/book_appointment.php).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AppointmentController.php';

require_post('views/book_appointment.php');

// Customers must be logged in, so the clinic can contact them
require_login();

$date     = $_POST['appointment_date'] ?? '';
$formPage = 'views/book_appointment.php?date=' . rawurlencode($date);

require_csrf($formPage);

$data = [
    'appointment_date' => $date,
    'appointment_time' => $_POST['appointment_time'] ?? '',
    'reason'           => trim($_POST['reason'] ?? ''),
    'support_needs'    => (array) ($_POST['support_needs'] ?? []),
    'support_other'    => (string) ($_POST['support_other'] ?? ''),
    'visit_type'       => (string) ($_POST['visit_type'] ?? 'In person'),
    // Email and/or WhatsApp for the confirmation (unticked boxes send nothing)
    'notify_shown'     => (string) ($_POST['notify_shown'] ?? ''),
    'notify_email'     => (string) ($_POST['notify_email'] ?? ''),
    'notify_whatsapp'  => (string) ($_POST['notify_whatsapp'] ?? ''),
];

if (form_limit_reached('booking', 40, 3600)) {
    set_flash('error', 'Too many tries. Please wait a while and try again.');
    redirect('views/book_appointment.php');
}

$controller = new AppointmentController();
$result = $controller->bookOnline((int) $_SESSION['customer_id'], $data);

if (!$result['success']) {
    set_old(['reason' => $data['reason'], 'support_needs' => $data['support_needs'], 'support_other' => $data['support_other'], 'visit_type' => $data['visit_type'],
             'notify_shown' => $data['notify_shown'], 'notify_email' => $data['notify_email'], 'notify_whatsapp' => $data['notify_whatsapp']]);
    set_flash('error', $result['message']);
    redirect($formPage);
}

clear_old();
set_flash('success', $result['message']);
redirect('views/account/my_appointments.php');
