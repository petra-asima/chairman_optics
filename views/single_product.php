<?php
// One product's page in the shop: photo, details, price and stock.
// Opened from the shop as single_product.php?id=N
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/CartController.php';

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

// The colours it comes in. The customer picks one; the page starts on the
// colour in the link (?colour=N) if it is in stock, or the first in stock.
$colours        = $controller->getColours($productId);
$inStockColours = array_values(array_filter($colours, fn($c) => (int) $c['in_stock'] === 1));
$chosenColour   = $inStockColours[0] ?? null;
foreach ($inStockColours as $c) {
    if ((int) $c['colour_id'] === (int) ($_GET['colour'] ?? 0)) {
        $chosenColour = $c;
    }
}
// Every colour sold out means nothing can be bought, whatever the stock count
$canBuy = $stock > 0 && (empty($colours) || $chosenColour !== null);

// A product with no colours added yet still shows one dot, made from its
// "Colour" text (colour_id 0, which the cart treats as "no colour")
$shownColours  = ProductColourClass::withFallback($colours, $product['product_colour']);
$pickerStartId = $chosenColour ? (int) $chosenColour['colour_id'] : (int) ($shownColours[0]['colour_id'] ?? 0);
$isLensFrame = (int) $product['needs_lenses'] === 1;
$isNew       = strtotime($product['date_added']) >= strtotime('-30 days');

// The "Specifications & Size" tab. Columns are missing until
// database/update_product_details.sql is run, hence the ?? null.
$measurements = [];
foreach (ProductController::FRAME_MEASUREMENTS as $key => $rule) {
    if (($product[$key] ?? null) !== null) {
        $measurements[] = ['label' => $rule['label'], 'size' => (int) $product[$key] . ' mm', 'range' => $rule['range']];
    }
}
if (($product['frame_size'] ?? null) !== null) {
    array_unshift($measurements, ['label' => 'Frame Size', 'size' => $product['frame_size'], 'range' => 'Small, Medium or Large']);
}
$yesNo    = fn($value) => $value === null ? null : ((int) $value === 1 ? 'Yes' : 'No');
$features = array_filter([
    'Type'                => $product['cat_name'],
    'Brand'               => $product['brand_name'],
    'Colours'             => implode(', ', array_column($shownColours, 'colour_name')) ?: null,
    'Made for'            => $product['product_gender'],
    'Frame shape'         => $product['frame_shape'] ?? null,
    'Material'            => $product['frame_material'] ?? null,
    'Spring hinges'       => $yesNo($product['spring_hinges'] ?? null),
    'Polarized'           => $yesNo($product['polarized'] ?? null),
    'Prescription lenses' => $isLensFrame ? 'Can be fitted' : null,
], fn($value) => $value !== null && $value !== '');

// "Ask on WhatsApp" goes to the shop's own number (Settings), with the product named
$askLink = whatsapp_link() !== ''
    ? whatsapp_link() . '?text=' . rawurlencode('Hello, I am interested in ' . $product['product_title']
                                                 . ' (' . site_link('views/single_product.php?id=' . $productId) . ')')
    : '';

// Reviews, saved/compare state, extra photos and "recently viewed".
// This also counts the visit (for recommendations and the staff insights).
require_once __DIR__ . '/../controllers/ShopFeatureController.php';
$extras = (new ShopFeatureController())->getProductPageExtras($product, is_logged_in() ? (int) $_SESSION['customer_id'] : null);
$photos = array_merge($product['product_image'] ? [$product['product_image']] : [], array_column($extras['images'], 'image_path'));
// The big photo starts on the chosen colour's photo, if it has one
$mainPhoto = ($chosenColour['image_path'] ?? null) ?: ($photos[0] ?? null);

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
        'availability'  => $canBuy ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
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
            <li><a href="<?= url('index.php') ?>">Home</a></li>
            <li><a href="<?= url('views/all_products.php?cat=' . (int) $product['product_cat']) ?>"><?= e($product['cat_name']) ?></a></li>
            <li aria-current="page"><?= e($product['product_title']) ?></li>
        </ol>
    </nav>

    <div class="product-detail">
        <!-- Photos: the big photo, with the other photos beside it -->
        <div class="product-gallery js-gallery <?= count($photos) > 1 ? 'has-thumbs' : '' ?>">
            <div class="product-detail-image">
                <?php if ($mainPhoto): ?>
                    <img src="<?= url($mainPhoto) ?>" alt="<?= e($product['product_title']) ?><?= $chosenColour ? ' in ' . e($chosenColour['colour_name']) : '' ?>"
                         class="js-gallery-main" data-default-src="<?= $photos ? e(url($photos[0])) : '' ?>">
                <?php else: ?>
                    <span class="material-symbols-outlined product-no-image" aria-hidden="true">eyeglasses</span>
                <?php endif; ?>
                <?php if ($isNew): ?>
                    <span class="pd-new-badge">New</span>
                <?php endif; ?>
            </div>
            <?php if (count($photos) > 1): ?>
                <!-- More photos: each thumbnail shows its photo in the big frame (or opens it without JavaScript) -->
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
            <div class="pd-head">
                <div>
                    <?php if ($product['brand_name']): ?>
                        <p class="product-card-brand">
                            <a href="<?= url('views/all_products.php?brand=' . (int) $product['product_brand']) ?>"><?= e($product['brand_name']) ?></a>
                        </p>
                    <?php endif; ?>
                    <h1><?= e($product['product_title']) ?></h1>
                </div>
                <!-- Save for later (the heart) -->
                <form action="<?= url('actions/toggle_wishlist_action.php') ?>" method="POST" class="pd-wish">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
                    <button type="submit" class="pd-wish-button <?= $extras['wished'] ? 'is-saved' : '' ?>"
                            aria-pressed="<?= $extras['wished'] ? 'true' : 'false' ?>"
                            title="<?= $extras['wished'] ? 'Saved. Press to remove from your wishlist' : 'Save to your wishlist' ?>">
                        <span class="material-symbols-outlined" aria-hidden="true"><?= $extras['wished'] ? 'heart_check' : 'favorite' ?></span>
                        <span class="visually-hidden"><?= $extras['wished'] ? 'Saved to your wishlist' : 'Save to your wishlist' ?></span>
                    </button>
                </form>
            </div>

            <!-- Key facts as coloured tags -->
            <ul class="pd-tags">
                <li class="pd-tag pd-tag-purple">Type: <?= e($product['cat_name']) ?></li>
                <?php if (($product['frame_size'] ?? null) !== null): ?>
                    <li class="pd-tag pd-tag-amber">Frame Size: <?= e($product['frame_size']) ?></li>
                <?php endif; ?>
                <?php if ($product['product_gender']): ?>
                    <li class="pd-tag pd-tag-blue">For: <?= e($product['product_gender']) ?></li>
                <?php endif; ?>
                <?php if ($isLensFrame): ?>
                    <li class="pd-tag pd-tag-green">Prescription ready</li>
                <?php endif; ?>
            </ul>

            <p class="product-detail-price">
                <?php if ($isLensFrame): ?><span class="pd-price-from">Starting at</span><?php endif; ?>
                <?= money($product['product_price']) ?>
            </p>
            <?php if ($extras['average'] !== null): ?>
                <p class="product-rating">
                    <a href="#reviews" class="js-tab-link">
                        <?php $starValue = $extras['average']; $starCount = count($extras['reviews']); require __DIR__ . '/layout/stars.php'; ?>
                    </a>
                </p>
            <?php endif; ?>

            <?php if ($canBuy): ?>
                <!-- Add to cart. Guests can add too; the cart moves into their account when they log in. -->
                <form action="<?= url('actions/add_to_cart_action.php') ?>" method="POST" class="add-to-cart">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>">
            <?php endif; ?>

            <!-- Colour (left) and stock (right). Stock is an icon and words, not colour alone. -->
            <div class="pd-option-row">
                <?php if (!empty($shownColours)): ?>
                    <?php
                    $pickerColours  = $shownColours;
                    $pickerChosenId = $pickerStartId;
                    $pickerImage    = '.js-gallery-main';
                    $pickerTitle    = $product['product_title'];
                    require __DIR__ . '/layout/colour_picker.php';
                    ?>
                <?php endif; ?>

                <?php if ($stock === 0): ?>
                    <p class="stock-status stock-out"><span class="material-symbols-outlined" aria-hidden="true">cancel</span> Out of stock</p>
                <?php elseif (!$canBuy): ?>
                    <p class="stock-status stock-out"><span class="material-symbols-outlined" aria-hidden="true">cancel</span> Sold out in every colour</p>
                <?php elseif ($stock <= 3): ?>
                    <p class="stock-status stock-low"><span class="material-symbols-outlined" aria-hidden="true">warning</span> <?= $stock ?> in stock</p>
                <?php else: ?>
                    <p class="stock-status stock-in"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span> In stock</p>
                <?php endif; ?>
            </div>

            <hr class="pd-divider">

            <?php if ($canBuy): ?>
                    <div class="pd-qty">
                        <label for="qty">Quantity</label>
                        <input type="number" id="qty" name="qty" value="1" min="1"
                               max="<?= min($stock, CartController::maxQty()) ?>" class="qty-input">
                    </div>
                    <div class="pd-buy-buttons">
                        <button type="submit" class="btn btn-outline-site">
                            <span class="material-symbols-outlined" aria-hidden="true">shopping_cart</span>
                            <?= $isLensFrame ? 'Frame Only' : 'Add to Cart' ?>
                        </button>
                        <?php if ($isLensFrame): ?>
                            <!-- The main way to buy a frame: made up with the customer's prescription.
                                 js/ui.js adds the colour picked above to this link. -->
                            <?php $rxLink = 'views/prescription_order.php?id=' . (int) $product['product_id']; ?>
                            <a href="<?= url($rxLink . ($chosenColour ? '&colour=' . (int) $chosenColour['colour_id'] : '')) ?>"
                               class="btn btn-primary js-colour-link" data-base-href="<?= url($rxLink) ?>">
                                <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                Add Prescription Lenses
                            </a>
                        <?php else: ?>
                            <button type="submit" name="buy_now" value="1" class="btn btn-primary">
                                <span class="material-symbols-outlined" aria-hidden="true">bolt</span>
                                Buy Now
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            <?php else: ?>
                <p class="pd-sold-out-note">Sold out. Ask us when it will be back.</p>
            <?php endif; ?>

            <?php if ($askLink !== ''): ?>
                <a href="<?= e($askLink) ?>" target="_blank" rel="noopener" class="btn pd-whatsapp">
                    <span class="material-symbols-outlined" aria-hidden="true">chat</span>
                    Ask on WhatsApp
                </a>
            <?php endif; ?>

            <!-- Compare and share -->
            <div class="product-actions">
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

            <p class="product-help">
                <span class="material-symbols-outlined" aria-hidden="true">storefront</span>
                Try it on at <?= e(SITE_ADDRESS) ?>.
            </p>
        </div>
    </div>

    <!-- ---------- Tabs: Specifications & Size, Description, Reviews ----------
         js/ui.js turns these into tabs. Without JavaScript all three are
         shown one after another, each with its own heading. -->
    <div class="pd-tabs js-tabs">
        <div class="pd-tablist" role="tablist" aria-label="About <?= e($product['product_title']) ?>" hidden>
            <button type="button" role="tab" id="tab-specs" aria-controls="specs" class="pd-tab">Specifications &amp; Size</button>
            <button type="button" role="tab" id="tab-description" aria-controls="product-text" class="pd-tab">Description</button>
            <button type="button" role="tab" id="tab-reviews" aria-controls="reviews" class="pd-tab">
                Reviews<?= !empty($extras['reviews']) ? ' (' . count($extras['reviews']) . ')' : '' ?>
            </button>
        </div>

        <!-- Specifications & Size -->
        <section class="pd-panel" id="specs" role="tabpanel" aria-labelledby="tab-specs" tabindex="0">
            <h2>Frame Specifications</h2>
            <?php if (!empty($measurements)): ?>
                <div class="table-wrap">
                    <table class="pd-spec-table">
                        <thead>
                            <tr>
                                <th scope="col">Measurement</th>
                                <th scope="col">Size</th>
                                <th scope="col">Typical range</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($measurements as $row): ?>
                                <tr>
                                    <th scope="row"><?= e($row['label']) ?></th>
                                    <td><?= e($row['size']) ?></td>
                                    <td class="muted"><?= e($row['range']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="pd-size-tip">
                    <span class="material-symbols-outlined" aria-hidden="true">straighten</span>
                    Compare with the numbers inside the arm of your own glasses, such as 52&#9633;18-140
                    (lens, bridge and temple in mm).
                </p>
            <?php else: ?>
                <p class="muted">No measurements yet. Ask us for them.</p>
            <?php endif; ?>

            <?php if (!empty($features)): ?>
                <h3 class="pd-features-heading">Features</h3>
                <dl class="pd-features">
                    <?php foreach ($features as $label => $value): ?>
                        <div class="pd-feature">
                            <dt><?= e($label) ?></dt>
                            <dd><?= e($value) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
        </section>

        <!-- Description -->
        <section class="pd-panel product-description" id="product-text" role="tabpanel" aria-labelledby="tab-description" tabindex="0">
            <h2>About this product</h2>
            <?php if ($product['product_desc']): ?>
                <?php $listenTarget = '#product-text'; require __DIR__ . '/layout/listen_button.php'; ?>
                <!-- nl2br keeps the line breaks staff typed; e() runs first so it stays safe -->
                <p><?= nl2br(e($product['product_desc'])) ?></p>
            <?php else: ?>
                <p class="muted">No description yet.</p>
            <?php endif; ?>
        </section>

        <!-- Reviews -->
        <section class="pd-panel product-reviews" id="reviews" role="tabpanel" aria-labelledby="tab-reviews" tabindex="0">
            <h2 id="reviews-heading">Customer reviews</h2>
            <?php if ($extras['average'] !== null): ?>
                <p class="reviews-summary">
                    <?php $starValue = $extras['average']; $starCount = count($extras['reviews']); require __DIR__ . '/layout/stars.php'; ?>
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
                <p class="muted">No reviews yet.</p>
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
                        <p class="field-hint">We show your first name and initial, and check reviews before they appear.</p>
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
                    You can review this once your order is delivered.
                </p>
            <?php endif; ?>
        </section>
    </div>

    <?php if (!empty($extras['recent'])): ?>
        <section class="related-products" aria-labelledby="recent-heading">
            <h2 id="recent-heading">Recently viewed</h2>
            <?php $gridProducts = array_slice($extras['recent'], 0, 4); require __DIR__ . '/layout/product_grid.php'; ?>
        </section>
    <?php endif; ?>

    <?php if (!empty($related)): ?>
        <section class="related-products" aria-labelledby="related-heading">
            <div class="related-head">
                <h2 id="related-heading">You Might Also Like</h2>
                <a href="<?= url('views/all_products.php') ?>" class="btn btn-outline-site">Shop All Products</a>
            </div>
            <?php
            $gridProducts = $related;
            require __DIR__ . '/layout/product_grid.php';
            ?>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
