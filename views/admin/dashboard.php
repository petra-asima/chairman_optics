<?php
// Back-office home page. Every staff role can open it.
// It shows today's figures for the sections this role works in.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/DashboardController.php';
require_staff();

$controller = new DashboardController();
$figures    = $controller->getDashboard();

$pageTitle = 'Dashboard';
require __DIR__ . '/../layout/admin_header.php';

// Link a figure to its section only once that section's page is built.
// A section counts as built when its menu item is ready. $href lets a
// tile go to another page in that section (e.g. stock.php in Products).
$readyPages = [];
foreach ($menu as $item) {
    if ($item['ready']) {
        $readyPages[] = $item['page'];
    }
}
$linkIfReady = function (string $menuPage, string $text, string $href = '') use ($readyPages): string {
    if (!in_array($menuPage, $readyPages, true)) {
        return '';
    }
    $href = $href !== '' ? $href : $menuPage;
    return '<a href="' . url($href) . '" class="stat-link">' . e($text) . ' &rarr;</a>';
};

?>

<section class="admin-welcome">
    <h2>Welcome, <?= e($_SESSION['staff_name']) ?></h2>
    <p>Today is <?= e(date('l, j F Y')) ?>.</p>
</section>

<?php if (staff_role() === 'Admin'): ?>
    <?php
    // Security warnings since yesterday: failed, blocked or locked logins and refused pages
    require_once __DIR__ . '/../../classes/AuditClass.php';
    $warnings = (new AuditClass())->countSecurityEvents(date('Y-m-d', strtotime('-1 day')), date('Y-m-d'));
    ?>
    <?php if ($warnings > 0): ?>
        <div class="alert alert-warning" role="status">
            <span class="material-symbols-outlined" aria-hidden="true">shield</span>
            <?= $warnings ?> security warning<?= $warnings === 1 ? '' : 's' ?> since yesterday.
            <a href="<?= url('views/admin/audit_log.php?action=SECURITY') ?>">See them</a>
        </div>
    <?php endif; ?>
<?php endif; ?>

<!-- ---------- Today's figures (only the ones this role uses) ---------- -->
<div class="stat-tiles">

    <?php if ($figures['sales'] !== null): ?>
        <div class="stat-tile">
            <p class="stat-label">
                <span class="material-symbols-outlined" aria-hidden="true">point_of_sale</span> Sales today
            </p>
            <p class="stat-value"><?= money($figures['sales']['sales_total']) ?></p>
            <?= $linkIfReady('views/admin/payments.php', 'Payments') ?>
            <details class="stat-details">
                <summary>Sales breakdown</summary>
                <p class="stat-note"><?= $figures['sales']['order_count'] ?> order(s) &middot; <?= money($figures['sales']['received']) ?> received</p>
            </details>
        </div>
    <?php endif; ?>

    <?php if ($figures['patients'] !== null): ?>
        <div class="stat-tile">
            <p class="stat-label">
                <span class="material-symbols-outlined" aria-hidden="true">groups</span> Patients today
            </p>
            <p class="stat-value"><?= $figures['patients']['total'] ?></p>
            <?= $linkIfReady('views/admin/appointments.php', 'Appointments') ?>
            <details class="stat-details">
                <summary>Visit breakdown</summary>
                <p class="stat-note"><?= $figures['patients']['completed'] ?> seen &middot; <?= $figures['patients']['new_patients'] ?> new folder(s)</p>
            </details>
        </div>
    <?php endif; ?>

    <?php if ($figures['rx_to_check'] !== null): ?>
        <div class="stat-tile">
            <p class="stat-label">
                <span class="material-symbols-outlined" aria-hidden="true">fact_check</span> Prescriptions to check
            </p>
            <p class="stat-value"><?= $figures['rx_to_check'] ?></p>
            <?= $linkIfReady('views/admin/prescriptions.php', 'Prescriptions') ?>
            <details class="stat-details">
                <summary>Prescription status</summary>
                <?php if ($figures['rx_to_check'] > 0): ?>
                    <p class="stat-note stat-warning">
                        <span class="material-symbols-outlined" aria-hidden="true">warning</span>
                        The lab is waiting on these
                    </p>
                <?php else: ?>
                    <p class="stat-note stat-good">
                        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                        All uploads are checked
                    </p>
                <?php endif; ?>
            </details>
        </div>
    <?php endif; ?>

    <?php if ($figures['glasses'] !== null): ?>
        <div class="stat-tile">
            <p class="stat-label">
                <span class="material-symbols-outlined" aria-hidden="true">eyeglasses</span> Glasses in the lab
            </p>
            <p class="stat-value"><?= $figures['glasses']['in_lab'] ?></p>
            <?= $linkIfReady('views/admin/orders.php', 'Orders and Lab') ?>
            <details class="stat-details">
                <summary>Lab breakdown</summary>
                <p class="stat-note">Pending, cutting or fitting &middot; <?= $figures['glasses']['ready'] ?> ready for collection</p>
            </details>
        </div>
    <?php endif; ?>

    <?php if ($figures['messages'] !== null): ?>
        <?php $toDo = $figures['messages']['waiting'] + $figures['messages']['failed']; ?>
        <div class="stat-tile">
            <p class="stat-label">
                <span class="material-symbols-outlined" aria-hidden="true">forum</span> Messages to send
            </p>
            <p class="stat-value"><?= $toDo ?></p>
            <?= $linkIfReady('views/admin/notifications.php', 'Messages', 'views/admin/notifications.php' . ($figures['messages']['waiting'] > 0 ? '?status=Queued' : '')) ?>
            <details class="stat-details">
                <summary>Message breakdown</summary>
                <?php if ($toDo > 0): ?>
                    <p class="stat-note stat-warning">
                        <span class="material-symbols-outlined" aria-hidden="true">warning</span>
                        <?= $figures['messages']['waiting'] ?> waiting &middot; <?= $figures['messages']['failed'] ?> failed
                    </p>
                <?php else: ?>
                    <p class="stat-note stat-good">
                        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                        Every message has gone out
                    </p>
                <?php endif; ?>
            </details>
        </div>
    <?php endif; ?>

    <?php if ($figures['low_stock'] !== null): ?>
        <?php $lowCount = count($figures['low_stock']); ?>
        <div class="stat-tile">
            <p class="stat-label">
                <span class="material-symbols-outlined" aria-hidden="true">inventory_2</span> Low stock
            </p>
            <p class="stat-value"><?= $lowCount ?></p>
            <?= $linkIfReady('views/admin/product.php', 'Stock', 'views/admin/stock.php') ?>
            <details class="stat-details">
                <summary>Stock status</summary>
                <?php if ($lowCount > 0): ?>
                    <!-- A status is shown with an icon and words, never colour alone -->
                    <p class="stat-note stat-warning">
                        <span class="material-symbols-outlined" aria-hidden="true">warning</span>
                        Product(s) need restocking
                    </p>
                <?php else: ?>
                    <p class="stat-note stat-good">
                        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                        Everything is above its reorder level
                    </p>
                <?php endif; ?>
            </details>
        </div>
    <?php endif; ?>
</div>

<?php if ($figures['best_sellers'] !== null || $figures['low_stock'] !== null): ?>
    <div class="dashboard-panels">

        <?php if ($figures['best_sellers'] !== null): ?>
            <!-- ---------- Best sellers: ranked bars, largest first ---------- -->
            <section class="admin-panel">
                <h2>Best sellers <small class="muted">last <?= DashboardController::BEST_SELLER_DAYS ?> days</small></h2>

                <?php if (empty($figures['best_sellers'])): ?>
                    <p class="admin-empty">No products sold in the last <?= DashboardController::BEST_SELLER_DAYS ?> days yet.</p>
                <?php else: ?>
                    <?php
                    // Each bar's length is its quantity compared with the top seller
                    $topQty = (int) $figures['best_sellers'][0]['qty_sold'];
                    ?>
                    <ol class="rank-list">
                        <?php foreach ($figures['best_sellers'] as $item): ?>
                            <?php
                            $qty   = (int) $item['qty_sold'];
                            $width = $topQty > 0 ? round($qty / $topQty * 100) : 0;
                            $tip   = $qty . ' sold, ' . money($item['revenue']);
                            ?>
                            <li class="rank-row" title="<?= e($item['product_title'] . ': ' . $tip) ?>">
                                <span class="rank-name"><?= e($item['product_title']) ?></span>
                                <span class="rank-track" aria-hidden="true">
                                    <span class="rank-bar" style="width: <?= $width ?>%"></span>
                                </span>
                                <span class="rank-figure"><?= $qty ?> sold</span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if ($figures['low_stock'] !== null): ?>
            <!-- ---------- The lowest five products ---------- -->
            <section class="admin-panel">
                <h2>Restock soon</h2>

                <?php if (empty($figures['low_stock'])): ?>
                    <p class="admin-empty">No products are low on stock.</p>
                <?php else: ?>
                    <div class="table-wrap" aria-label="Products to restock">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">Product</th>
                                    <th scope="col" class="num">In stock</th>
                                    <th scope="col" class="num">Reorder at</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($figures['low_stock'], 0, 5) as $item): ?>
                                    <tr>
                                        <td><?= e($item['product_title']) ?></td>
                                        <td class="num">
                                            <?php if ((int) $item['product_stock'] === 0): ?>
                                                <span class="badge badge-danger">Out of stock</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning"><?= (int) $item['product_stock'] ?> left</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="num"><?= (int) $item['reorder_level'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($figures['low_stock']) > 5): ?>
                        <p class="admin-count">
                            and <?= count($figures['low_stock']) - 5 ?> more.
                            <a href="<?= url('views/admin/stock.php') ?>">See all</a>
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
