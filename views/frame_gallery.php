<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$photos = ProductController::framePhotoNames();
$pageTitle = 'Frame Gallery';
require __DIR__ . '/layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>Frame Gallery</h1>
        <p>Send us the frame number to ask about price.</p>
    </div>
</section>

<div class="container home-section">
    <p><a href="<?= url('views/all_products.php') ?>">&larr; Back to the shop</a></p>
    <?php if ($photos): ?>
        <ul class="frame-gallery" aria-label="Frame photos">
            <?php foreach ($photos as $photo): ?>
                <?php $frameNumber = substr($photo, 6, 2); ?>
                <li>
                    <a href="<?= url('images/products/lens/' . $photo) ?>" aria-label="View frame <?= e($frameNumber) ?> at full size">
                        <img src="<?= url('images/products/lens/' . $photo) ?>" alt="" loading="lazy" decoding="async">
                        <span>Frame <?= e($frameNumber) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="frame-gallery-contact"><a href="<?= url('views/contact.php') ?>" class="btn btn-outline-site">Ask about a frame</a></p>
    <?php else: ?>
        <p>Frame photos are unavailable. <a href="<?= url('views/contact.php') ?>">Contact us</a> to ask about frames.</p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
