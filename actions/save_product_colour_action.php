<?php
// Handles the colour forms on the product edit page: "Add colour"
// (colour_id 0) and "Save" on each colour.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_post('views/admin/product.php');

require_staff(['Receptionist']);

$productId = (int) ($_POST['product_id'] ?? 0);
$formPage  = 'views/admin/product_form.php?id=' . $productId . '#colours';

// If the photo is bigger than the server allows, PHP empties the whole
// form (including the CSRF token), so explain that instead
if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    set_flash('error', 'That photo is too large. The limit is 2 MB.');
    redirect('views/admin/product.php');
}

require_csrf($formPage);

$data = [
    'product_id'   => $productId,
    'colour_id'    => (int) ($_POST['colour_id'] ?? 0),
    'colour_name'  => trim((string) ($_POST['colour_name'] ?? '')),
    'colour_hex'   => trim((string) ($_POST['colour_hex'] ?? '')),
    'in_stock'     => isset($_POST['in_stock']) ? '1' : '0',
    'remove_image' => isset($_POST['remove_image']) ? '1' : '0',
];

$controller = new ProductController();
$result = $controller->saveColour($data, $_FILES['colour_image'] ?? [], (int) $_SESSION['staff_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect($formPage);
