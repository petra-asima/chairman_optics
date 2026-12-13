<?php
// "Compare" on a product page, and "Remove" on the compare page.
// The list is kept in the session, so guests can compare too.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ShopFeatureController.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$productId = (int) ($_POST['product_id'] ?? 0);
$back      = ($_POST['back'] ?? '') === 'compare' ? 'views/compare.php' : 'views/single_product.php?id=' . $productId;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/compare.php');
}
if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect($back);
}

$product = (new ProductController())->getShopProduct($productId);
if (!$product) {
    // A product that left the shop can still be removed from the list
    $_SESSION['compare'] = array_values(array_diff($_SESSION['compare'] ?? [], [$productId]));
    redirect('views/compare.php');
}
$result = (new ShopFeatureController())->toggleCompare($productId, $product['product_title']);
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect($back);
