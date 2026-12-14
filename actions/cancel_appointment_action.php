<?php
// Handles the "Cancel" button on the customer's My Appointments page.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AppointmentController.php';

require_post('views/account/my_appointments.php');

require_login();

require_csrf('views/account/my_appointments.php');

$controller = new AppointmentController();
$result = $controller->cancelByCustomer((int) ($_POST['appointment_id'] ?? 0), (int) $_SESSION['customer_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/account/my_appointments.php');
