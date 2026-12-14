<?php
// Handles the "Save" form on each row of the Lens Options page.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_post('views/admin/lens_options.php');

// Only Receptionists (and the Admin) manage prices
require_staff(['Receptionist']);

require_csrf('views/admin/lens_options.php');

$lensId = (int) ($_POST['lens_id'] ?? 0);
$data = [
    'lens_name'    => trim($_POST['lens_name'] ?? ''),
    'option_group' => $_POST['option_group'] ?? '',
    'lens_price'   => trim($_POST['lens_price'] ?? ''),
    'lens_desc'    => trim($_POST['lens_desc'] ?? ''),
    'is_active'    => isset($_POST['is_active']) ? '1' : '0',
];

$controller = new ProductController();
$result = $controller->updateLensOption($lensId, $data, (int) $_SESSION['staff_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/lens_options.php');
