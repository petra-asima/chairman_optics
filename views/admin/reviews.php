<?php
// Customer reviews: staff read each new review and approve it (it then
// shows on the product page) or hide it (e.g. rude, off-topic, or personal
// medical details). Only customers who received the product can review it.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/ShopFeatureController.php';
require_staff(['Receptionist']);

$page = (new ShopFeatureController())->getReviewPage((string) ($_GET['status'] ?? 'Pending'));
$tabs = ['Pending' => 'Waiting to check', 'Approved' => 'Shown', 'Hidden' => 'Hidden'];

$pageTitle = 'Reviews';
require __DIR__ . '/../layout/admin_header.php';
?>

<p class="admin-intro">Approve a review to show it on the product page. Hide reviews that are rude, off-topic or share someone's private medical details.</p>

<nav class="admin-tabs" aria-label="Review status">
    <?php foreach ($tabs as $value => $label): ?>
        <a href="<?= url('views/admin/reviews.php?status=' . $value) ?>" class="<?= $page['status'] === $value ? 'active' : '' ?>"
           <?= $page['status'] === $value ? 'aria-current="page"' : '' ?>>
            <?= e($label) ?> <span class="tab-count"><?= (int) $page['counts'][$value] ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (empty($page['reviews'])): ?>
    <div class="admin-panel"><p class="admin-empty">No reviews here.</p></div>
<?php else: ?>
    <ul class="enquiry-list">
        <?php foreach ($page['reviews'] as $r): ?>
            <li class="admin-panel enquiry">
                <div class="enquiry-head">
                    <h2>
                        <a href="<?= url('views/single_product.php?id=' . (int) $r['product_id']) ?>" target="_blank" rel="noopener"><?= e($r['product_title']) ?></a>
                    </h2>
                    <span class="muted"><?= e(date('d M Y, g:i a', strtotime($r['created_at']))) ?></span>
                </div>
                <p class="review-stars" role="img" aria-label="<?= (int) $r['rating'] ?> out of 5 stars">
                    <span aria-hidden="true"><?= str_repeat('★', (int) $r['rating']) ?><span class="stars-empty"><?= str_repeat('★', 5 - (int) $r['rating']) ?></span></span>
                    <strong><?= e($r['reviewer_name']) ?></strong>
                </p>
                <p class="enquiry-text"><?= nl2br(e($r['comment'])) ?></p>
                <div class="review-actions">
                    <?php foreach (['Approved' => ['Approve', 'btn-primary'], 'Hidden' => ['Hide', 'btn-outline']] as $status => [$label, $class]): ?>
                        <?php if ($r['review_status'] !== $status): ?>
                            <form action="<?= url('actions/moderate_review_action.php') ?>" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="review_id" value="<?= (int) $r['review_id'] ?>">
                                <input type="hidden" name="new_status" value="<?= $status ?>">
                                <input type="hidden" name="from" value="<?= e($page['status']) ?>">
                                <button type="submit" class="btn <?= $class ?> btn-small"><?= $label ?></button>
                            </form>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
