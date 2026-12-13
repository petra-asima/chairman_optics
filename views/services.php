<?php
// Services: what the clinic does. The sections match the Services menu
// (#eye-exams, #glasses, #lenses, #children, #repairs).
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
require_once __DIR__ . '/../controllers/SettingsController.php';
$videoId = SettingsController::youtubeId(setting('services_video'));
require __DIR__ . '/layout/header.php';

// A price, or a note when staff have not set one yet (0.00)
$price = fn($amount): string => (float) $amount > 0 ? money($amount) : 'Ask in the shop';
?>

<section class="shop-banner">
    <div class="container">
        <h1>Our Services</h1>
        <p>From the eye test to the finished glasses, everything is done here at <?= e(SITE_ADDRESS) ?>.</p>
    </div>
</section>

<div class="container services-page">

    <!-- Quick links to each section -->
    <nav class="services-jump" aria-label="Services on this page">
        <a href="#eye-exams">Eye Examinations</a>
        <a href="#glasses">Prescription Glasses</a>
        <a href="#lenses">Lenses and Coatings</a>
        <a href="#children">Children's Eye Care</a>
        <a href="#repairs">Frame Repairs</a>
    </nav>

    <section class="service-section" id="eye-exams">
        <span class="material-symbols-outlined service-icon" aria-hidden="true">visibility</span>
        <div>
            <h2>Eye Examinations</h2>
            <p>Our optometrist checks how well you see at a distance and close up, measures any prescription you need,
               and looks at the health of your eyes. The results are kept in your patient folder, so the next visit
               can be compared with this one.</p>
            <ul class="tick-list">
                <li>Sight test for each eye, with and without your glasses</li>
                <li>Refraction: the exact lens power you need</li>
                <li>Your prescription, saved in your patient folder for ordering glasses</li>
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
    </section>

    <section class="service-section" id="glasses">
        <span class="material-symbols-outlined service-icon" aria-hidden="true">eyeglasses</span>
        <div>
            <h2>Prescription Glasses</h2>
            <p>Choose a frame in the shop or online, and we make up the lenses to your prescription in our own lab.
               You can follow each step (cutting, fitting, ready) on the order tracker, and we send you a message
               when your glasses are ready.</p>
            <p>
                <a href="<?= url('views/prescription_order.php') ?>" class="btn btn-primary">Order Glasses Online</a>
                <a href="<?= url('views/all_products.php') ?>" class="btn btn-outline-site">Browse Frames</a>
            </p>
        </div>
    </section>

    <section class="service-section" id="lenses">
        <span class="material-symbols-outlined service-icon" aria-hidden="true">lens_blur</span>
        <div>
            <h2>Lenses and Coatings</h2>
            <p>The lens price is added to the price of the frame. These are today's prices.</p>
            <div class="price-columns">
                <?php foreach (['Lens types' => $lensChoices['lens_types'], 'Coatings' => $lensChoices['coatings']] as $heading => $options): ?>
                    <?php if (!empty($options)): ?>
                        <div>
                            <h3><?= e($heading) ?></h3>
                            <dl class="price-list">
                                <?php foreach ($options as $o): ?>
                                    <div>
                                        <dt><?= e($o['lens_name']) ?><?php if ($o['lens_desc']): ?><small><?= e($o['lens_desc']) ?></small><?php endif; ?></dt>
                                        <dd><?= e($price($o['lens_price'])) ?></dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <p class="field-hint">Single vision corrects one distance. Bifocal and progressive lenses help people who need different powers for distance and reading.</p>
        </div>
    </section>

    <section class="service-section" id="children">
        <span class="material-symbols-outlined service-icon" aria-hidden="true">child_care</span>
        <div>
            <h2>Children's Eye Care</h2>
            <p>Children rarely say they cannot see well, so a check before school starts is a good idea.
               We examine children and help choose frames that fit well.</p>
            <?php if (setting('children_note') !== ''): ?>
                <p><?= nl2br(e(setting('children_note'))) ?></p>
            <?php endif; ?>
            <p><a href="<?= url('views/book_appointment.php') ?>" class="btn btn-outline-site">Book a Child's Eye Exam</a></p>
        </div>
    </section>

    <section class="service-section" id="repairs">
        <span class="material-symbols-outlined service-icon" aria-hidden="true">build</span>
        <div>
            <h2>Frame Repairs</h2>
            <p>Loose screws, bent arms, missing nose pads: bring your glasses in and we will see what can be done.</p>
            <?php if (setting('repairs_note') !== ''): ?>
                <p><?= nl2br(e(setting('repairs_note'))) ?></p>
            <?php endif; ?>
            <p><a href="<?= url('views/contact.php') ?>" class="btn btn-outline-site">Ask About a Repair</a></p>
        </div>
    </section>

    <?php if (!empty($servicePrices)): ?>
        <!-- The clinic's own price list, straight from the back office -->
        <section class="service-section service-prices">
            <span class="material-symbols-outlined service-icon" aria-hidden="true">sell</span>
            <div>
                <h2>Service prices</h2>
                <dl class="price-list">
                    <?php foreach ($servicePrices as $s): ?>
                        <div>
                            <dt><?= e($s['product_title']) ?><?php if ($s['product_desc']): ?><small><?= e(mb_strimwidth($s['product_desc'], 0, 120, '…')) ?></small><?php endif; ?></dt>
                            <dd><?= e($price($s['product_price'])) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
