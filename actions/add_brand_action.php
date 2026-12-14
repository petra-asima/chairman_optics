<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_post('views/admin/brand.php');

require_staff(['Receptionist']);

require_csrf('views/admin/brand.php');

$name = trim($_POST['brand_name'] ?? '');

$controller = new ProductController();
$result = $controller->addBrand($name, (int) $_SESSION['staff_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/brand.php');
