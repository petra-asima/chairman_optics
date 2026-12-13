<?php
// One product's page in the shop: photo, details, price and stock.
// Opened from the shop as single_product.php?id=N
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/CustomiserController.php';

$controller = new ProductController();
$productId  = (int) ($_GET['id'] ?? 0);
$product    = $productId > 0 ? $controller->getShopProduct($productId) : false;

// A missing, hidden or service product shows a "not found" page
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    require __DIR__ . '/layout/header.php';
    ?>
    <div class="container shop-empty shop-not-found">
        <span class="material-symbols-outlined" aria-hidden="true">search_off</span>
        <h1>We couldn't find that product</h1>
        <p>It may have sold out or been removed from the shop.</p>
        <p><a href="<?= url('views/all_products.php') ?>" class="btn btn-primary">Back to the Shop</a></p>
    </div>
    <?php
    require __DIR__ . '/layout/footer.php';
    exit;
}

$related = $controller->getRelatedProducts((int) $product['product_cat'], $productId);
$stock   = (int) $product['product_stock'];

// Reviews, saved/compare state, extra photos and "recently viewed".
// This also counts the visit (for recommendations and the staff insights).
require_once __DIR__ . '/../controllers/ShopFeatureController.php';
$extras = (new ShopFeatureController())->getProductPageExtras($product, is_logged_in() ? (int) $_SESSION['customer_id'] : null);
$photos = array_merge($product['product_image'] ? [$product['product_image']] : [], array_column($extras['images'], 'image_path'));

// For search engines and link previews (layout/header.php prints these)
$pageTitle       = $product['product_title'];
$pageDescription = mb_strimwidth(trim($product['product_desc'] ?: $product['product_title'] . ' from ' . SITE_FULL_NAME . ', ' . money($product['product_price']) . '.'), 0, 160, '…');
$pageImage       = $product['product_image'];
require __DIR__ . '/layout/header.php';
?>

<!-- Product details for Google (schema.org), so search results can show price, stock and rating -->
<script type="application/ld+json">
<?= json_encode(array_filter([
    '@context'    => 'https://schema.org',
    '@type'       => 'Product',
    'name'        => $product['product_title'],
    'image'       => $product['product_image'] ? site_link($product['product_image']) : null,
    'description' => $product['product_desc'] ?: null,
    'brand'       => $product['brand_name'] ? ['@type' => 'Brand', 'name' => $product['brand_name']] : null,
    'offers'      => [
        '@type'         => 'Offer',
        'price'         => number_format((float) $product['product_price'], 2, '.', ''),
        'priceCurrency' => 'GHS',
        'availability'  => $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url'           => site_link('views/single_product.php?id=' . $productId),
    ],
    'aggregateRating' => $extras['average'] !== null
        ? ['@type' => 'AggregateRating', 'ratingValue' => $extras['average'], 'reviewCount' => count($extras['reviews'])]
        : null,
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>
</script>

<div class="container product-page">

    <!-- Breadcrumb: where this page sits in the shop -->
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <ol>
            <li><a href="<?= url('views/all_products.php') ?>">Shop</a></li>
            <li><a href="<?= url('views/all_products.php?cat=' . (int) $product['product_cat']) ?>"><?= e($product['cat_name']) ?></a></li>
            <li aria-current="page"><?= e($product['product_title']) ?></li>
        </ol>
    </nav>

    <div class="product-detail">
        <div class="product-gallery js-gallery">
            <div class="product-detail-image">
                <?php if (!empty($photos)): ?>
                    <img src="<?= url($photos[0]) ?>" alt="<?= e($product['product_title']) ?>, photo 1 of <?= count($photos) ?>" class="js-gallery-main">
                <?php else: ?>
                    <span class="material-symbols-outlined product-no-image" aria-hidden="true">eyeglasses</span>
                <?php endif; ?>
            </div>
            <?php if (count($photos) > 1): ?>
                <!-- More photos: each thumbnail shows its photo above (or opens it without JavaScript) -->
                <ul class="gallery-thumbs">
                    <?php foreach ($photos as $i => $photo): ?>
                        <li>
                            <a href="<?= url($photo) ?>" class="gallery-thumb <?= $i === 0 ? 'is-active' : '' ?>"
                               data-alt="<?= e($product['product_title']) ?>, photo <?= $i + 1 ?> of <?= count($photos) ?>"
                               <?= $i === 0 ? 'aria-current="true"' : '' ?>>
                                <img src="<?= url($photo) ?>" alt="Show photo <?= $i + 1 ?>">
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="product-detail-info">
            <?php if ($product['brand_name']): ?>
                <p class="product-card-brand">
                    <a href="<?= url('views/all_products.php?brand=' . (int) $product['product_brand']) ?>"><?= e($product['brand_name']) ?></a>
                </p>
            <?php endif; ?>

            <h1><?= e($product['product_title']) ?></h1>
            <p class="product-detail-price"><?= money($product['product_price']) ?></p>
            <?php if ($extras['average'] !== null): ?>
                <p class="product-rating">
                    <a href="#reviews">
                        <?php $starValue = $extras['average']; $starCount = count($extras['reviews']); require __DIR__ . '/layout/stars.php'; ?>
                    </a>
                </p>
            <?php endif; ?>

            <!-- Stock status: an icon and words, not colour alone -->
            <?php if ($stock === 0): ?>
                <p class="stock-status stock-out">
                    <span class="material-symbols-outlined" aria-hidden="true">cancel</span> Out of stock
                </p>
            <?php elseif ($stock <= 3): ?>
                <p class="stock-status stock-low">
                    <span class="material-symbols-outlined" aria-hidden="true">warning</span> Only <?= $stock ?> left
                </p>
            <?php else: ?>
                <p class="stock-status stock-in">
                    <span class="material-symbols-outlined" aria-hidden="true">check_circle</span> In stock
                </p>
            <?php endif; ?>

            <dl class="product-facts">
                <dt>Type</dt>
                <dd><?= e($product['cat_name']) ?></dd>
                <?php if ($product['product_colour']): ?>
                    <dt>Colour</dt>
                    <dd><?= e($product['product_colour']) ?></dd>
                <?php endif; ?>
                <?php if ($product['product_gender']): ?>
                    <dt>Made for</dt>
                    <dd><?= e($product['product_gender']) ?></dd>
                <?php endif; ?>
                <?php if ((int) $product['needs_lenses'] === 1): ?>
                    <dt>Lenses</dt>
                    <dd>Can be fitted with your prescription lenses</dd>
                <?php endif; ?>
            </dl>

            <?php if ($stock > 0): ?>
                <!-- Add to cart. Guests can add too; the cart moves into their account when they log in. -->
                <form action="<?= url('actions/add_to_cart_action.php') ?>" method="POST" class="add-to-cart">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">

                    <label for="qty">Quantity</label>
                    <div class="add-to-cart-row">
                        <input type="number" id="qty" name="qty" value="1" min="1"
                               max="<?= min($stock, CartController::maxQty()) ?>" class="qty-input">
                        <button type="submit" class="btn <?= (int) $product['needs_lenses'] === 1 ? 'btn-outline-site' : 'btn-primary' ?>">
                            <span class="material-symbols-outlined" aria-hidden="true">add_shopping_cart</span>
                            <?= (int) $product['needs_lenses'] === 1 ? 'Frame Only' : 'Add to Cart' ?>
                        </button>
                    </div>
                </form>

                <?php if ((int) $product['needs_lenses'] === 1): ?>
                    <!-- The main way to buy a frame: made up with the customer's prescription -->
                    <a href="<?= url('views/prescription_order.php?id=' . (int) $product['product_id']) ?>" class="btn btn-primary rx-cta">
                        <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                        Add Prescription Lenses
                    </a>
                    <?php $designStyle = (new CustomiserController())->getStyleForProduct((int) $product['product_id']); ?>
                    <?php if ($designStyle): ?>
                        <!-- This frame is a style in "Design Your Glasses": start the design with it -->
                        <a href="<?= url('views/customise_frame.php?style=' . (int) $designStyle['style_id']) ?>" class="btn btn-outline-site rx-cta">
                            <span class="material-symbols-outlined" aria-hidden="true">design_services</span>
                            Customise this frame
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Save for later, compare, share -->
            <div class="product-actions">
                <form action="<?= url('actions/toggle_wishlist_action.php') ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                    <button type="submit" class="btn btn-outline-site btn-small-site" aria-pressed="<?= $extras['wished'] ? 'true' : 'false' ?>">
                        <span class="material-symbols-outlined" aria-hidden="true"><?= $extras['wished'] ? 'heart_check' : 'favorite' ?></span>
                        <?= $extras['wished'] ? 'Saved' : 'Save' ?>
                    </button>
                </form>
                <form action="<?= url('actions/toggle_compare_action.php') ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                    <button type="submit" class="btn btn-outline-site btn-small-site" aria-pressed="<?= $extras['in_compare'] ? 'true' : 'false' ?>">
                        <span class="material-symbols-outlined" aria-hidden="true">compare_arrows</span>
                        <?= $extras['in_compare'] ? 'Remove from compare' : 'Compare' ?>
                    </button>
                </form>
                <?php if (ShopFeatureController::compareCount() > 0): ?>
                    <a href="<?= url('views/compare.php') ?>" class="product-compare-link">See comparison (<?= ShopFeatureController::compareCount() ?>)</a>
                <?php endif; ?>
            </div>
            <?php $sharePath = 'views/single_product.php?id=' . $productId; $shareTitle = $product['product_title'] . ' at ' . SITE_NAME; require __DIR__ . '/layout/share_buttons.php'; ?>

            <?php if ($product['product_desc']): ?>
                <div class="product-description" id="product-text">
                    <h2>About this product</h2>
                    <?php $listenTarget = '#product-text'; require __DIR__ . '/layout/listen_button.php'; ?>
                    <!-- nl2br keeps the line breaks staff typed; e() runs first so it stays safe -->
                    <p><?= nl2br(e($product['product_desc'])) ?></p>
                </div>
            <?php endif; ?>

            <p class="product-help">
                <span class="material-symbols-outlined" aria-hidden="true">storefront</span>
                Want to try it on? Visit us at <?= e(SITE_ADDRESS) ?>.
            </p>
        </div>
    </div>

    <!-- ---------- Reviews ---------- -->
    <section class="product-reviews" id="reviews" aria-labelledby="reviews-heading">
        <h2 id="reviews-heading">Customer reviews</h2>
        <?php if ($extras['average'] !== null): ?>
            <p class="reviews-summary">
                <?php $starValue = $extras['average']; $starCount = count($extras['reviews']); require __DIR__ . '/layout/stars.php'; ?>
                <span class="muted">Only customers who bought this product can review it.</span>
            </p>
            <ul class="review-list">
                <?php foreach ($extras['reviews'] as $review): ?>
                    <li class="review">
                        <?php $starValue = $review['rating']; $starCount = 1; ?>
                        <p class="review-stars" role="img" aria-label="<?= (int) $review['rating'] ?> out of 5 stars">
                            <span aria-hidden="true"><?= str_repeat('★', (int) $review['rating']) ?><span class="stars-empty"><?= str_repeat('★', 5 - (int) $review['rating']) ?></span></span>
                        </p>
                        <p class="review-text"><?= nl2br(e($review['comment'])) ?></p>
                        <p class="review-who"><?= e($review['reviewer_name']) ?> &middot; <span class="badge badge-success">Verified buyer</span> &middot; <?= e(date('j M Y', strtotime($review['created_at']))) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">No reviews yet. Only customers who bought this product can review it.</p>
        <?php endif; ?>

        <?php if ($extras['review_state'] === 'can'): ?>
            <form action="<?= url('actions/add_review_action.php') ?>" method="POST" class="booking-box review-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                <h3>Write a review</h3>
                <fieldset class="rating-input">
                    <legend>Your rating <span class="required">*</span></legend>
                    <?php for ($n = 5; $n >= 1; $n--): ?>
                        <input type="radio" id="rating-<?= $n ?>" name="rating" value="<?= $n ?>" <?= ($_SESSION['old']['rating'] ?? '') === (string) $n ? 'checked' : '' ?>>
                        <label for="rating-<?= $n ?>" title="<?= $n ?> star<?= $n === 1 ? '' : 's' ?>"><span aria-hidden="true">★</span><span class="visually-hidden"><?= $n ?> star<?= $n === 1 ? '' : 's' ?></span></label>
                    <?php endfor; ?>
                </fieldset>
                <div class="form-group">
                    <label for="comment">Your review <span class="required">*</span></label>
                    <textarea id="comment" name="comment" rows="4" maxlength="1000" required><?= e($_SESSION['old']['comment'] ?? '') ?></textarea>
                    <p class="field-hint">Your first name and initial are shown. Our team checks reviews before they appear.</p>
                </div>
                <button type="submit" class="btn btn-primary">Send Review</button>
            </form>
            <?php clear_old(); ?>
        <?php elseif ($extras['review_state'] === 'done'): ?>
            <p class="review-note">
                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                <?= $extras['my_review']['review_status'] === 'Pending' ? 'Thank you for your review. It will appear once our team has checked it.' : 'Thank you for reviewing this product.' ?>
            </p>
        <?php elseif ($extras['review_state'] === 'login'): ?>
            <p class="review-note">Bought this product? <a href="<?= url('views/login.php') ?>">Log in</a> to write a review.</p>
        <?php elseif ($extras['review_state'] === 'not_bought'): ?>
            <!-- Logged in, but has not received this product yet -->
            <p class="review-note">
                <span class="material-symbols-outlined" aria-hidden="true">rate_review</span>
                You can review this product once you have received it. When your order is delivered,
                you will find a "Write a review" link in <a href="<?= url('views/account/order_history.php') ?>">My Orders</a>.
            </p>
        <?php endif; ?>
    </section>

    <?php if (!empty($extras['recent'])): ?>
        <section class="related-products" aria-labelledby="recent-heading">
            <h2 id="recent-heading">Recently viewed</h2>
            <?php $gridProducts = array_slice($extras['recent'], 0, 4); require __DIR__ . '/layout/product_grid.php'; ?>
        </section>
    <?php endif; ?>

    <?php if (!empty($related)): ?>
        <section class="related-products" aria-labelledby="related-heading">
            <h2 id="related-heading">You may also like</h2>
            <?php
            $gridProducts = $related;
            require __DIR__ . '/layout/product_grid.php';
            ?>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
