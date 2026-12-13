<?php
// Handles the "Order with Prescription" form (views/prescription_order.php):
// a frame + lens type + coating + prescription goes into the cart.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PrescriptionController.php';

// This page only accepts the form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/prescription_order.php');
}

// Prescriptions are medical records, so they are always tied to an account
require_login();

// If the file is bigger than the server allows, PHP empties the whole form
// (including the CSRF token), so explain that instead of "session expired"
if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    set_flash('error', 'That file is too large. Please upload a file under ' . PrescriptionController::MAX_FILE_MB . ' MB.');
    redirect('views/prescription_order.php');
}

$productId = (int) ($_POST['product_id'] ?? 0);
$formPage  = 'views/prescription_order.php?id=' . $productId;

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect($formPage);
}

$data = [
    'product_id'      => $productId,
    'lens_type_id'    => (string) ($_POST['lens_type_id'] ?? ''),
    'lens_coating_id' => (string) ($_POST['lens_coating_id'] ?? '0'),
    'rx_choice'       => (string) ($_POST['rx_choice'] ?? ''),
    'saved_rx_id'     => (string) ($_POST['saved_rx_id'] ?? ''),
    'rx_notes'        => trim((string) ($_POST['rx_notes'] ?? '')),
];

$controller = new PrescriptionController();
$result = $controller->addToCart((int) $_SESSION['customer_id'], $data, $_FILES['prescription_file'] ?? []);

if (!$result['success']) {
    // Send the errors back and keep the choices (a file must be chosen again)
    $_SESSION['form_errors'] = $result['errors'];
    set_old($data);
    redirect($formPage);
}

clear_old();
set_flash('success', $result['message']);
redirect('views/cart.php');
