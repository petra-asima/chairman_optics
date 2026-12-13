<?php
// Saved Items: products the customer saved with the "Save" button,
// and "Recommended for you" based on what they bought, saved and viewed.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ShopFeatureController.php';
require_login();

$shop    = new ShopFeatureController();
$saved   = $shop->getWishlist((int) $_SESSION['customer_id']);
$suggest = $shop->getRecommendations((int) $_SESSION['customer_id'], 4);

$pageTitle = 'Saved Items';
require __DIR__ . '/../layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>Saved Items</h1>
        <p>Frames and products you saved for later.</p>
    </div>
</section>

<div class="container account-layout">
    <?php require __DIR__ . '/../layout/account_nav.php'; ?>

    <div class="account-main">
        <?php if (empty($saved)): ?>
            <div class="shop-empty">
                <span class="material-symbols-outlined" aria-hidden="true">favorite</span>
                <h2>Nothing saved yet</h2>
                <p>Press <strong>Save</strong> on any product to keep it here.</p>
                <p><a href="<?= url('views/all_products.php') ?>" class="btn btn-primary">Go to the Shop</a></p>
            </div>
        <?php else: ?>
            <ul class="saved-list">
                <?php foreach ($saved as $p): ?>
                    <li class="booking-box saved-item">
                        <a href="<?= url('views/single_product.php?id=' . (int) $p['product_id']) ?>" class="saved-image" tabindex="-1" aria-hidden="true">
                            <?php if ($p['product_image']): ?>
                                <img src="<?= url($p['product_image']) ?>" alt="">
                            <?php else: ?>
                                <span class="material-symbols-outlined product-no-image">eyeglasses</span>
                            <?php endif; ?>
                        </a>
                        <div class="saved-info">
                            <p class="product-card-brand"><?= e($p['brand_name'] ?? $p['cat_name']) ?></p>
                            <h2><a href="<?= url('views/single_product.php?id=' . (int) $p['product_id']) ?>"><?= e($p['product_title']) ?></a></h2>
                            <p><strong><?= money($p['product_price']) ?></strong>
                                &middot; <?= (int) $p['product_stock'] > 0 ? 'In stock' : 'Out of stock' ?></p>
                        </div>
                        <form action="<?= url('actions/toggle_wishlist_action.php') ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                            <input type="hidden" name="back" value="wishlist">
                            <button type="submit" class="cart-remove">
                                <span class="material-symbols-outlined" aria-hidden="true">delete</span> Remove<span class="visually-hidden"> <?= e($p['product_title']) ?></span>
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (!empty($suggest)): ?>
            <section class="related-products" aria-labelledby="suggest-heading">
                <h2 id="suggest-heading">Recommended for you</h2>
                <p class="muted">Based on what you bought, saved and looked at.</p>
                <?php $gridProducts = $suggest; require __DIR__ . '/../layout/product_grid.php'; ?>
            </section>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
