<?php
// Services: eye exams, prescription glasses, lenses, children's eye care and repairs.
// Prices come from the database: lens options from co_lens_options, and
// services (such as the eye exam fee) from co_products where is_service = 1.
// So when staff change a price in the back office, this page changes too.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/PrescriptionController.php';

$servicePrices = (new ProductController())->getServices();
$lensChoices   = (new PrescriptionController())->getLensChoices();

$pageTitle       = 'Our Services';
$pageDescription = 'Eye examinations, prescription glasses, lenses and coatings, children\'s eye care and frame repairs at ' . SITE_FULL_NAME . ', Kumasi.';
$pageImage       = 'images/site/optics-eye-exam.jpg';
$testimonials    = setting_pairs('testimonials');
require_once __DIR__ . '/../controllers/SettingsController.php';
$videoId = SettingsController::youtubeId(setting('services_video'));
require __DIR__ . '/layout/header.php';

// A price, or a note when staff have not set one yet (0.00)
$price = fn($amount): string => (float) $amount > 0 ? money($amount) : 'Ask in the shop';
$serviceSummary = function (string $title, string $photo): void { ?>
    <summary class="service-tile-summary">
        <span class="service-tile-photo">
            <img src="<?= url('images/site/' . $photo) ?>" alt="" loading="lazy" decoding="async">
        </span>
        <span class="service-tile-copy">
            <span class="service-tile-title"><?= e($title) ?></span>
            <span class="material-symbols-outlined service-tile-arrow" aria-hidden="true">arrow_outward</span>
        </span>
    </summary>
<?php };
?>

<section class="services-banner" aria-labelledby="services-title">
    <div class="container">
        <h1 id="services-title">Our Services</h1>
        <nav class="services-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= url('index.php') ?>">Home</a>
            <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
            <span aria-current="page">Our Services</span>
        </nav>
    </div>
</section>

<div class="container services-page">

    <div class="services-grid">
        <details class="service-tile" id="eye-exams">
            <?php $serviceSummary('Eye Examinations', 'optics-eye-exam.jpg'); ?>
            <div class="service-tile-details">
                <ul class="tick-list">
                    <li>Sight test for each eye</li>
                    <li>Eye health check</li>
                    <li>The lens power you need</li>
                    <li>Your prescription, saved for ordering glasses</li>
                </ul>
                <?php if ($videoId !== ''): ?>
                    <!-- The owner's video (Business Settings). youtube-nocookie.com does not set
                         tracking cookies until the visitor presses play. -->
                    <div class="video-frame">
                        <iframe src="https://www.youtube-nocookie.com/embed/<?= e($videoId) ?>" title="Video: <?= e(SITE_NAME) ?>"
                                loading="lazy" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                    </div>
                <?php endif; ?>
                <p><a href="<?= url('views/book_appointment.php') ?>" class="btn btn-primary">Book an Eye Exam</a></p>
            </div>
        </details>

        <details class="service-tile" id="glasses">
            <?php $serviceSummary('Prescription Glasses', 'optics-prescription-glasses.jpg'); ?>
            <div class="service-tile-details">
                <p>Choose a frame and we make the lenses in our own lab.</p>
                <p class="service-tile-actions">
                    <a href="<?= url('views/prescription_order.php') ?>" class="btn btn-primary">Order Glasses Online</a>
                    <a href="<?= url('views/all_products.php') ?>" class="btn btn-outline-site">Browse Frames</a>
                </p>
            </div>
        </details>

        <details class="service-tile" id="children">
            <?php $serviceSummary("Children's Eye Care", 'optics-child-eye-care.jpg'); ?>
            <div class="service-tile-details">
                <p>Eye tests and comfortable frames for children.</p>
                <?php if (setting('children_note') !== ''): ?>
                    <p><?= nl2br(e(setting('children_note'))) ?></p>
                <?php endif; ?>
                <p><a href="<?= url('views/book_appointment.php') ?>" class="btn btn-outline-site">Book a Child's Eye Exam</a></p>
            </div>
        </details>

        <details class="service-tile" id="lenses">
            <?php $serviceSummary('Lenses and Coatings', 'optics-lens-coatings.jpg'); ?>
            <div class="service-tile-details">
                <p>Added to the price of the frame.</p>
                <div class="price-columns">
                    <?php foreach (['Lens types' => $lensChoices['lens_types'], 'Coatings' => $lensChoices['coatings']] as $heading => $options): ?>
                        <?php if (!empty($options)): ?>
                            <div>
                                <h3><?= e($heading) ?></h3>
                                <dl class="price-list">
                                    <?php foreach ($options as $o): ?>
                                        <div>
                                            <dt><?= e($o['lens_name']) ?></dt>
                                            <dd><?= e($price($o['lens_price'])) ?></dd>
                                        </div>
                                    <?php endforeach; ?>
                                </dl>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </details>

        <details class="service-tile" id="repairs">
            <?php $serviceSummary('Frame Repairs', 'optics-frame-repair.jpg'); ?>
            <div class="service-tile-details">
                <p>Loose screws, bent arms or missing nose pads: bring them in.</p>
                <?php if (setting('repairs_note') !== ''): ?>
                    <p><?= nl2br(e(setting('repairs_note'))) ?></p>
                <?php endif; ?>
                <p><a href="<?= url('views/contact.php') ?>" class="btn btn-outline-site">Ask About a Repair</a></p>
            </div>
        </details>

        <details class="service-tile" id="eyewear">
            <?php $serviceSummary('Eyewear and Supplies', 'optics-eyewear-display.jpg'); ?>
            <div class="service-tile-details">
                <p><a href="<?= url('views/all_products.php') ?>" class="btn btn-outline-site">Shop Eyewear and Supplies</a></p>
            </div>
        </details>
    </div>

    <?php if (!empty($servicePrices)): ?>
        <!-- The clinic's own price list, straight from the back office -->
        <section class="service-prices" aria-labelledby="services-prices-title">
            <h2 id="services-prices-title">Service prices</h2>
            <dl class="price-list">
                <?php foreach ($servicePrices as $s): ?>
                    <div>
                        <dt><?= e($s['product_title']) ?></dt>
                        <dd><?= e($price($s['product_price'])) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/testimonials.php'; ?>

<section class="services-booking" aria-labelledby="services-booking-title">
    <div class="container services-booking-inner">
        <h2 id="services-booking-title">Ready for your next eye exam?</h2>
        <a class="btn btn-primary" href="<?= url('views/book_appointment.php') ?>">Book an Eye Exam</a>
    </div>
</section>

<script defer src="<?= url('js/services.js') ?>"></script>
<?php require __DIR__ . '/layout/footer.php'; ?>
