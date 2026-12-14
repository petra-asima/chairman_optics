<?php
// Handles the "Frame details" form on the product edit page: size,
// shape, material, measurements, spring hinges and polarized lenses.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_post('views/admin/product.php');

require_staff(['Receptionist']);

$productId = (int) ($_POST['product_id'] ?? 0);
$formPage  = 'views/admin/product_form.php?id=' . $productId . '#frame-details';

require_csrf($formPage);

$fields = array_merge(['frame_size', 'frame_shape', 'frame_material', 'spring_hinges', 'polarized'],
                      array_keys(ProductController::FRAME_MEASUREMENTS));
$data = [];
foreach ($fields as $field) {
    $data[$field] = trim((string) ($_POST[$field] ?? ''));
}

$controller = new ProductController();
$result = $controller->saveSpecs($productId, $data, (int) $_SESSION['staff_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect($formPage);
