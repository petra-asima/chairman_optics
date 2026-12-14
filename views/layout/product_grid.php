<?php
// A grid of product cards, used by the shop page and "You may also like".
// Set $gridProducts (an array of product rows) before including this file.
$gridProducts = $gridProducts ?? [];

// The colours of every product in the grid, in one query
require_once __DIR__ . '/../../controllers/ProductController.php';
$gridColours = (new ProductController())->getColoursForProducts(array_column($gridProducts, 'product_id'));
$maxSwatches = 5;   // more than this shows "+2" and so on
?>
<ul class="product-grid">
    <?php foreach ($gridProducts as $item): ?>
        <?php
        $link  = url('views/single_product.php?id=' . (int) $item['product_id']);
        $stock   = (int) $item['product_stock'];
        $realColours = $gridColours[(int) $item['product_id']] ?? [];
        // A product sold in colours, with every colour sold out, cannot be bought
        $allColoursOut = !empty($realColours) && empty(array_filter($realColours, fn($c) => (int) $c['in_stock'] === 1));
        // No colours added yet: one dot made from the product's "Colour" text
        $cardColours = ProductColourClass::withFallback($realColours, $item['product_colour'] ?? null);
        ?>
        <li class="product-card">
            <a href="<?= $link ?>" class="product-card-link">
                <div class="product-card-image">
                    <?php if ($item['product_image']): ?>
                        <img src="<?= url($item['product_image']) ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span class="material-symbols-outlined product-no-image" aria-hidden="true">eyeglasses</span>
                    <?php endif; ?>

                    <?php if ($stock === 0 || $allColoursOut): ?>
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
                        <!-- The colours it comes in; a crossed-out dot is sold out. The colour is picked on the product page. -->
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
        </li>
    <?php endforeach; ?>
</ul>
