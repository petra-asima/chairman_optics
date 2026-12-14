<?php
$gridProducts = $gridProducts ?? [];

require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/ShopFeatureController.php';
$gridColours = (new ProductController())->getColoursForProducts(array_column($gridProducts, 'product_id'));
$gridWished = is_logged_in()
    ? array_fill_keys((new ShopFeatureController())->getWishedProductIds((int) $_SESSION['customer_id']), true)
    : [];
$maxSwatches = 5;
?>
<ul class="product-grid">
    <?php foreach ($gridProducts as $item): ?>
        <?php
        $link  = url('views/single_product.php?id=' . (int) $item['product_id']);
        $stock   = (int) $item['product_stock'];
        $realColours = $gridColours[(int) $item['product_id']] ?? [];
        $availableColours = array_values(array_filter($realColours, fn($c) => (int) $c['in_stock'] === 1));
        $canBuy = $stock > 0 && (!$realColours || $availableColours);
        $cardColours = ProductColourClass::withFallback($realColours, $item['product_colour'] ?? null);
        ?>
        <li class="product-card">
            <?php
            $wishProductId = (int) $item['product_id'];
            $wishProductTitle = $item['product_title'];
            $isWished = isset($gridWished[$wishProductId]);
            require __DIR__ . '/wishlist_button.php';
            ?>
            <a href="<?= $link ?>" class="product-card-link">
                <div class="product-card-image">
                    <?php if ($item['product_image']): ?>
                        <img src="<?= url($item['product_image']) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span class="material-symbols-outlined product-no-image" aria-hidden="true">eyeglasses</span>
                    <?php endif; ?>

                    <?php if (!$canBuy): ?>
                        <span class="product-flag product-flag-out">Sold out</span>
                    <?php elseif ($stock <= 3): ?>
                        <span class="product-flag">Only <?= $stock ?> left</span>
                    <?php endif; ?>
                </div>

                <div class="product-card-body">
                    <p class="product-card-brand"><?= e($item['brand_name'] ?? $item['cat_name']) ?></p>
                    <h3 class="product-card-title"><?= e($item['product_title']) ?></h3>
                    <p class="product-card-price"><?= money($item['product_price']) ?></p>
                    <?php if (!empty($cardColours)): ?>
                        <p class="card-swatches">
                            <?php foreach (array_slice($cardColours, 0, $maxSwatches) as $c): ?>
                                <span class="colour-dot <?= (int) $c['in_stock'] === 1 ? '' : 'is-sold-out' ?>"
                                      style="--swatch: <?= e($c['colour_hex']) ?>" title="<?= e($c['colour_name']) ?><?= (int) $c['in_stock'] === 1 ? '' : ' (sold out)' ?>" aria-hidden="true"></span>
                            <?php endforeach; ?>
                            <?php if (count($cardColours) > $maxSwatches): ?>
                                <span class="card-swatches-more" aria-hidden="true">+<?= count($cardColours) - $maxSwatches ?></span>
                            <?php endif; ?>
                            <span class="visually-hidden">
                                Colours: <?= e(implode(', ', array_map(fn($c) => $c['colour_name'] . ((int) $c['in_stock'] === 1 ? '' : ' (sold out)'), $cardColours))) ?>
                            </span>
                        </p>
                    <?php endif; ?>
                    <?php if ((int) ($item['review_count'] ?? 0) > 0): ?>
                        <?php $starValue = $item['avg_rating']; $starCount = $item['review_count']; require __DIR__ . '/stars.php'; ?>
                    <?php endif; ?>
                    <?php if ((int) $item['needs_lenses'] === 1): ?>
                        <p class="product-card-note">
                            <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                            Prescription ready
                        </p>
                    <?php endif; ?>
                </div>
            </a>
            <div class="product-card-actions">
                <?php if ($canBuy && count($availableColours) <= 1): ?>
                    <form method="POST" action="<?= url('actions/add_to_cart_action.php') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                        <?php if ($availableColours): ?>
                            <input type="hidden" name="colour_id" value="<?= (int) $availableColours[0]['colour_id'] ?>">
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary" aria-label="<?= e('Add to cart: ' . $item['product_title']) ?>">Add to Cart</button>
                    </form>
                <?php elseif ($canBuy): ?>
                    <a href="<?= $link ?>#product-options" class="btn btn-primary">Choose Colour</a>
                <?php endif; ?>
                <a href="<?= $link ?>" class="btn btn-outline-site" aria-label="<?= e('View ' . $item['product_title']) ?>">View</a>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
