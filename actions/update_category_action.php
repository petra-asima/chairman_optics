<?php
// Handles the "Rename" form on each row of the Category page.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_post('views/admin/category.php');

// Only Receptionists (and the Admin) manage products
require_staff(['Receptionist']);

require_csrf('views/admin/category.php');

$id   = (int) ($_POST['cat_id'] ?? 0);
$name = trim($_POST['cat_name'] ?? '');

$controller = new ProductController();
$result = $controller->updateCategory($id, $name, (int) $_SESSION['staff_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/category.php');
