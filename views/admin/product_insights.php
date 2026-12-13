<?php
// Product Insights: what customers look at, save and buy (last 30 days).
// Helps decide what to stock, promote or improve:
//   "Viewed often, not bought" may need a better price, photo or description.
// Uses the same ranked-bar style as the dashboard's best sellers.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ShopFeatureController.php';
require_staff(['Receptionist']);

$insights = (new ShopFeatureController())->getInsights();

$pageTitle = 'Products and Stock';
require __DIR__ . '/../layout/admin_header.php';
require __DIR__ . '/../layout/product_tabs.php';

// One ranked-bar list: $items, the value key, and the words after the number
$bars = function (array $items, string $key, string $unit): void {
    if (empty($items)) {
        echo '<p class="admin-empty">Nothing yet.</p>';
        return;
    }
    $top = max(1, (int) $items[array_key_first($items)][$key]);
    echo '<ol class="rank-list">';
    foreach ($items as $item) {
        $value = (int) $item[$key];
        $width = round($value / $top * 100);
        echo '<li class="rank-row" title="' . e($item['product_title'] . ': ' . $value . ' ' . $unit) . '">'
           . '<span class="rank-name">' . e($item['product_title']) . '</span>'
           . '<span class="rank-track" aria-hidden="true"><span class="rank-bar" style="width: ' . $width . '%"></span></span>'
           . '<span class="rank-figure">' . $value . ' ' . e($unit) . '</span></li>';
    }
    echo '</ol>';
};
?>

<p class="admin-intro">What customers looked at, saved and bought in the last <?= $insights['days'] ?> days.</p>

<div class="stat-tiles">
    <div class="stat-tile">
        <p class="stat-label"><span class="material-symbols-outlined" aria-hidden="true">visibility</span> Product page views</p>
        <p class="stat-value"><?= number_format($insights['total_views']) ?></p>
    </div>
    <div class="stat-tile">
        <p class="stat-label"><span class="material-symbols-outlined" aria-hidden="true">shopping_bag</span> Items sold</p>
        <p class="stat-value"><?= number_format($insights['total_sold']) ?></p>
        <p class="stat-note">Online and in the shop</p>
    </div>
</div>

<div class="dashboard-panels insight-panels">
    <section class="admin-panel">
        <h2>Most viewed</h2>
        <?php $bars($insights['most_viewed'], 'views', 'views'); ?>
    </section>
    <section class="admin-panel">
        <h2>Viewed often, not bought</h2>
        <p class="field-hint">5 or more views and no sales. Check the price, photos and description.</p>
        <?php $bars($insights['not_selling'], 'views', 'views'); ?>
    </section>
    <section class="admin-panel">
        <h2>Most saved by customers</h2>
        <?php $bars($insights['most_saved'], 'saved', 'saves'); ?>
    </section>
</div>

<section class="admin-panel">
    <h2>All products</h2>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Product</th>
                    <th scope="col" class="num">Views</th>
                    <th scope="col" class="num">Sold</th>
                    <th scope="col" class="num">Sold per 100 views</th>
                    <th scope="col" class="num">Saved</th>
                    <th scope="col" class="num">Rating</th>
                    <th scope="col" class="num">In stock</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($insights['rows'] as $r): ?>
                    <tr>
                        <td><?= e($r['product_title']) ?><br><small class="muted"><?= e($r['cat_name']) ?></small></td>
                        <td class="num"><?= $r['views'] ?></td>
                        <td class="num"><?= $r['sold'] ?></td>
                        <td class="num"><?= $r['conversion'] === null ? '<span class="muted">-</span>' : e($r['conversion']) ?></td>
                        <td class="num"><?= $r['saved'] ?></td>
                        <td class="num"><?= $r['avg_rating'] !== null ? e($r['avg_rating']) . ' ★' : '<span class="muted">-</span>' ?></td>
                        <td class="num"><?= (int) $r['product_stock'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
