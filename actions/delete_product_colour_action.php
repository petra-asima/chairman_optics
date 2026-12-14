<?php
// Handles the "Delete" button on a colour on the product edit page.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_post('views/admin/product.php');

require_staff(['Receptionist']);

$productId = (int) ($_POST['product_id'] ?? 0);
$formPage  = 'views/admin/product_form.php?id=' . $productId . '#colours';

require_csrf($formPage);

$controller = new ProductController();
$result = $controller->deleteColour($productId, (int) ($_POST['colour_id'] ?? 0), (int) $_SESSION['staff_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect($formPage);
