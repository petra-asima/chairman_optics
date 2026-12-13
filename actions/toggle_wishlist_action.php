<?php
// The "Save" (heart) button on a product page: save or un-save the product.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ShopFeatureController.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$productId = (int) ($_POST['product_id'] ?? 0);
$back      = ($_POST['back'] ?? '') === 'wishlist' ? 'views/account/wishlist.php' : 'views/single_product.php?id=' . $productId;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/all_products.php');
}
if (!is_logged_in()) {
    // Come back to this product after logging in
    $_SESSION['after_login'] = 'views/single_product.php?id=' . $productId;
    set_flash('error', 'Please log in to save products to your account.');
    redirect('views/login.php');
}
if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect($back);
}

$product = (new ProductController())->getShopProduct($productId);
if (!$product) {
    set_flash('error', 'That product is no longer in the shop.');
    redirect('views/all_products.php');
}
$result = (new ShopFeatureController())->toggleWish((int) $_SESSION['customer_id'], $productId, $product['product_title']);
set_flash('success', $result['message']);
redirect($back);
