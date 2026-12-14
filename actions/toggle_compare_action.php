<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ShopFeatureController.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$productId = (int) ($_POST['product_id'] ?? 0);
$back      = ($_POST['back'] ?? '') === 'compare' ? 'views/compare.php' : 'views/single_product.php?id=' . $productId;

require_post('views/compare.php');
require_csrf($back);

$product = (new ProductController())->getShopProduct($productId);
if (!$product) {
    $_SESSION['compare'] = array_values(array_diff($_SESSION['compare'] ?? [], [$productId]));
    redirect('views/compare.php');
}
$result = (new ShopFeatureController())->toggleCompare($productId, $product['product_title']);
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect($back);
