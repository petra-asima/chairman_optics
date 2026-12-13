<?php
// Compare up to 3 products side by side: photo, price, brand, colour,
// who it is made for, lenses, stock and rating. The list is kept in the
// session, so guests can compare too.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ShopFeatureController.php';

$products = (new ShopFeatureController())->getCompareProducts();

$pageTitle       = 'Compare Products';
$pageDescription = 'Compare frames and products side by side: price, colour, lenses and stock.';
require __DIR__ . '/layout/header.php';

// One row of the table: a label and one cell per product
$row = function (string $label, callable $cell) use ($products): void { ?>
    <tr>
        <th scope="row"><?= e($label) ?></th>
        <?php foreach ($products as $p): ?>
            <td><?= $cell($p) ?></td>
        <?php endforeach; ?>
    </tr>
<?php };
?>

<section class="shop-banner">
    <div class="container">
        <h1>Compare Products</h1>
        <p>See up to <?= ShopFeatureController::COMPARE_MAX ?> products side by side.</p>
    </div>
</section>

<div class="container compare-page">
    <?php if (empty($products)): ?>
        <div class="shop-empty">
            <span class="material-symbols-outlined" aria-hidden="true">compare_arrows</span>
            <h2>Nothing to compare yet</h2>
            <p>Open a product and press <strong>Compare</strong>. Add up to <?= ShopFeatureController::COMPARE_MAX ?>.</p>
            <p><a href="<?= url('views/all_products.php') ?>" class="btn btn-primary">Go to the Shop</a></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="compare-table">
                <caption class="visually-hidden">Products side by side</caption>
                <thead>
                    <tr>
                        <td></td>
                        <?php foreach ($products as $p): ?>
                            <th scope="col">
                                <a href="<?= url('views/single_product.php?id=' . (int) $p['product_id']) ?>" class="compare-product">
                                    <?php if ($p['product_image']): ?>
                                        <img src="<?= url($p['product_image']) ?>" alt="">
                                    <?php else: ?>
                                        <span class="material-symbols-outlined product-no-image" aria-hidden="true">eyeglasses</span>
                                    <?php endif; ?>
                                    <span><?= e($p['product_title']) ?></span>
                                </a>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $row('Price', fn($p) => '<strong>' . money($p['product_price']) . '</strong>');
                    $row('Brand', fn($p) => e($p['brand_name'] ?? '-'));
                    $row('Type', fn($p) => e($p['cat_name']));
                    $row('Colour', fn($p) => e($p['product_colour'] ?: '-'));
                    $row('Made for', fn($p) => e($p['product_gender'] ?: '-'));
                    $row('Prescription lenses', fn($p) => (int) $p['needs_lenses'] === 1 ? 'Yes, can be fitted' : 'No');
                    $row('In stock', fn($p) => (int) $p['product_stock'] > 0
                        ? '<span class="stock-in">Yes</span>'
                        : '<span class="stock-out">Out of stock</span>');
                    $row('Rating', function ($p) {
                        if ((int) $p['review_count'] === 0) {
                            return '<span class="muted">No reviews yet</span>';
                        }
                        ob_start();
                        $starValue = $p['avg_rating'];
                        $starCount = $p['review_count'];
                        require __DIR__ . '/layout/stars.php';
                        return ob_get_clean();
                    });
                    ?>
                    <tr>
                        <th scope="row"><span class="visually-hidden">Actions</span></th>
                        <?php foreach ($products as $p): ?>
                            <td>
                                <a href="<?= url('views/single_product.php?id=' . (int) $p['product_id']) ?>" class="btn btn-primary btn-small-site">View</a>
                                <form action="<?= url('actions/toggle_compare_action.php') ?>" method="POST" class="compare-remove">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>">
                                    <input type="hidden" name="back" value="compare">
                                    <button type="submit" class="cart-remove">
                                        <span class="material-symbols-outlined" aria-hidden="true">close</span> Remove<span class="visually-hidden"> <?= e($p['product_title']) ?></span>
                                    </button>
                                </form>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
        <p><a href="<?= url('views/all_products.php') ?>">&larr; Back to the shop</a></p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
