<?php
// The review form on a product page. Only logged-in customers who received
// the product can send it; staff approve it before it is shown.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ShopFeatureController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

$productId = (int) ($_POST['product_id'] ?? 0);
$page      = 'views/single_product.php?id=' . $productId . '#reviews';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/all_products.php');
}
require_login();
if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect($page);
}

$me = (new CustomerController())->getCustomerById((int) $_SESSION['customer_id']);
$result = (new ShopFeatureController())->addReview(
    (int) $_SESSION['customer_id'], $me['customer_fname'], $me['customer_lname'], $productId,
    (string) ($_POST['rating'] ?? ''), (string) ($_POST['comment'] ?? '')
);
if (!$result['success']) {
    set_old(['rating' => $_POST['rating'] ?? '', 'comment' => $_POST['comment'] ?? '']);
}
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect($page);
