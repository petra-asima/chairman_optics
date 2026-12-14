<?php
// Handles the optometrist's check of an uploaded prescription
// (views/admin/prescription_check.php).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PrescriptionController.php';

require_post('views/admin/prescriptions.php');

// Only Optometrists (and the Admin) may check prescriptions
require_staff(['Optometrist']);

$prescriptionId = (int) ($_POST['prescription_id'] ?? 0);
$formPage       = 'views/admin/prescription_check.php?id=' . $prescriptionId;

require_csrf($formPage);

$data = [
    'pd'           => trim((string) ($_POST['pd'] ?? '')),
    'rx_notes'     => trim((string) ($_POST['rx_notes'] ?? '')),
    'confirm_read' => (string) ($_POST['confirm_read'] ?? ''),
];
foreach (['re', 'le'] as $eye) {
    foreach (['sphere', 'cylinder', 'axis', 'add'] as $part) {
        $data[$eye . '_' . $part] = trim((string) ($_POST[$eye . '_' . $part] ?? ''));
    }
}

$result = (new PrescriptionController())->verifyUpload($prescriptionId, $data, (int) $_SESSION['staff_id']);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    set_old($data);
    redirect($formPage);
}

clear_old();
set_flash('success', $result['message']);
redirect('views/admin/prescriptions.php');
