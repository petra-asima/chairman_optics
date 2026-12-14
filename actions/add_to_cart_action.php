<?php
// Handles the "Add to Cart" form on a product page.
// Guests can add to a cart too. They get a cart code cookie the first time.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_post('views/all_products.php');

$productId   = (int) ($_POST['product_id'] ?? 0);
$productPage = 'views/single_product.php?id=' . $productId
             . (isset($_POST['colour_id']) ? '&colour=' . (int) $_POST['colour_id'] : '');

require_csrf($productPage);

// true = give a guest a cart code if they do not have one yet
$owner = cart_owner(true);

$controller = new CartController();
$result = $controller->addToCart($owner, $productId, (string) ($_POST['qty'] ?? '1'), (int) ($_POST['colour_id'] ?? 0));

set_flash($result['success'] ? 'success' : 'error', $result['message']);

// After adding, show the cart ("Buy Now" goes straight to checkout).
// If it failed, stay on the product page.
$next = ($_POST['buy_now'] ?? '') === '1' ? 'views/checkout.php' : 'views/cart.php';
redirect($result['success'] ? $next : $productPage);
