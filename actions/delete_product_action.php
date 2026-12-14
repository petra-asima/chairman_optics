<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_post('views/admin/product.php');

require_staff(['Receptionist']);

require_csrf('views/admin/product.php');

$productId = (int) ($_POST['product_id'] ?? 0);

$controller = new ProductController();
$result = $controller->deleteProduct($productId, (int) $_SESSION['staff_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/product.php');
