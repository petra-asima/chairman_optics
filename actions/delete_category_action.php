<?php
// Handles the "Delete" button on each row of the Category page.
// Delete uses a POST form with a CSRF token, never a plain link.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

require_post('views/admin/category.php');

// Only Receptionists (and the Admin) manage products
require_staff(['Receptionist']);

require_csrf('views/admin/category.php');

$id = (int) ($_POST['cat_id'] ?? 0);

$controller = new ProductController();
$result = $controller->deleteCategory($id, (int) $_SESSION['staff_id']);

set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/category.php');
