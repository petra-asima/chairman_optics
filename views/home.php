<?php
// Home page (loaded by index.php).
// Products and published content are loaded live.
require_once __DIR__ . '/../controllers/AppointmentController.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/BlogController.php';
require_once __DIR__ . '/../controllers/PrescriptionController.php';
require_once __DIR__ . '/../controllers/OrderController.php';

$newest   = (new ProductController())->getNewestProducts(4);
$posts    = (new BlogController())->getPublishedPosts(3);

// Personal rows: recommendations (logged-in customers) and recently viewed
require_once __DIR__ . '/../controllers/ShopFeatureController.php';
$shopFeatures = new ShopFeatureController();
$forYou = is_logged_in() ? $shopFeatures->getRecommendations((int) $_SESSION['customer_id'], 4) : [];
$recent = $shopFeatures->getRecentlyViewed(4);

$pageDescription = SITE_FULL_NAME . ': ' . setting('tagline') . ' Book an eye exam, order prescription glasses online and track your order.';
$pageTitle = 'Eye Care and Glasses in Kumasi';
$isClinicHome = true;
$pageImage = 'images/site/optics-hero-exam.jpg';
$testimonials = setting_pairs('testimonials');
require __DIR__ . '/layout/header.php';
?>

<!-- The business for Google (schema.org): name, address, phone and opening hours -->
<?php
$week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$openDays = array_values(array_filter($week, fn($d) => !in_array((int) date('w', strtotime($d)), AppointmentController::closedDays(), true)));
?>
<script type="application/ld+json">
<?= json_encode([
    '@context'  => 'https://schema.org',
    '@type'     => 'Optician',
    'name'      => SITE_FULL_NAME,
    'url'       => site_link('index.php'),
    'logo'      => site_link('images/logo.png'),
    'telephone' => SITE_PHONE,
    'email'     => SITE_EMAIL,
    'address'   => ['@type' => 'PostalAddress', 'streetAddress' => SITE_ADDRESS, 'addressLocality' => 'Kumasi', 'addressCountry' => 'GH'],
    'openingHoursSpecification' => [[
        '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $openDays,
        'opens' => AppointmentController::openTime(), 'closes' => AppointmentController::closeTime(),
    ]],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>
</script>

<!-- ---------- Hero ---------- -->
<section class="clinic-hero" aria-labelledby="home-hero-title">
    <img class="clinic-hero-photo" src="<?= url($pageImage) ?>" alt="An optometrist adjusting a phoropter during an eye exam" width="699" height="438" fetchpriority="high">
    <div class="container clinic-hero-inner">
        <div class="clinic-hero-copy">
            <h1 id="home-hero-title">Clearer vision starts with <em>the right care.</em></h1>
            <p class="clinic-hero-lead">Eye exams, frames and lenses, all in one place.</p>
            <div class="clinic-actions">
                <a href="<?= url('views/book_appointment.php') ?>" class="btn clinic-button">Book an eye exam <span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>
                <a href="<?= url('views/all_products.php') ?>" class="btn clinic-button-outline">Shop eyewear</a>
            </div>
        </div>
    </div>
</section>

<section class="clinic-about home-section" aria-labelledby="clinic-about-title">
    <div class="container clinic-about-grid">
        <div class="clinic-about-copy" data-home-reveal>
            <h2 id="clinic-about-title">Your eye clinic, optical shop and lens lab.</h2>
            <a href="<?= url('views/about.php') ?>" class="btn clinic-button">Get to know us <span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>
        </div>
        <div class="clinic-about-media" data-home-reveal>
            <img class="clinic-about-main" src="<?= url('images/site/optics-about-eyewear-portrait.jpg') ?>" alt="A woman adjusting her glasses in a black-and-white portrait" width="736" height="1008" loading="lazy" decoding="async">
            <img class="clinic-about-inset" src="<?= url('images/site/home-microscope.jpg') ?>" alt="A masked man in a white coat looking through a microscope" width="560" height="745" loading="lazy" decoding="async">
        </div>
    </div>
</section>

<?php require __DIR__ . '/layout/testimonials.php'; ?>

<!-- ---------- Services ---------- -->
<section class="home-section clinic-services" aria-labelledby="clinic-services-title">
    <div class="container">
        <div class="section-head clinic-center" data-home-reveal>
            <h2 id="clinic-services-title">Eye care and eyewear for all ages</h2>
        </div>
        <ul class="clinic-service-grid">
            <?php
            $services = [
                ['views/services.php#eye-exams', 'Eye examinations', 'optics-eye-exam.jpg', 'exam'],
                ['views/services.php#glasses', 'Prescription glasses', 'optics-prescription-glasses.jpg', 'glasses'],
                ['views/services.php#children', "Children's eye care", 'optics-child-eye-care.jpg', 'children'],
                ['views/services.php#lenses', 'Lenses and coatings', 'optics-lens-coatings.jpg', 'lenses'],
                ['views/services.php#repairs', 'Frame repairs', 'optics-frame-repair.jpg', 'repairs'],
                ['views/all_products.php', 'Eyewear and supplies', 'optics-eyewear-display.jpg', 'eyewear'],
            ];
            foreach ($services as [$path, $title, $photo, $subject]): ?>
                <li data-home-reveal>
                    <a href="<?= url($path) ?>" class="clinic-service-card">
                        <div class="clinic-service-media clinic-service-media-<?= e($subject) ?>">
                            <img src="<?= url('images/site/' . $photo) ?>" alt="" loading="lazy" decoding="async">
                        </div>
                        <div class="clinic-service-copy">
                            <h3><?= e($title) ?></h3>
                            <span class="material-symbols-outlined clinic-service-arrow" aria-hidden="true">arrow_outward</span>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<!-- ---------- Newest products ---------- -->
<?php if (!empty($newest)): ?>
    <section class="home-section home-collection">
        <div class="container">
            <div class="section-head section-head-row">
                <div>
                    <h2>New in the shop</h2>
                </div>
                <a href="<?= url('views/all_products.php') ?>" class="btn btn-outline-site">Explore the shop</a>
            </div>
            <?php $gridProducts = $newest; require __DIR__ . '/layout/product_grid.php'; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ---------- Recommended for you (logged-in customers with some history) ---------- -->
<?php if (!empty($forYou)): ?>
    <section class="home-section home-band">
        <div class="container">
            <div class="section-head section-head-row">
                <div>
                    <h2>Recommended for you</h2>
                </div>
                <a href="<?= url('views/account/wishlist.php') ?>" class="btn btn-outline-site">My Saved Items</a>
            </div>
            <?php $gridProducts = $forYou; require __DIR__ . '/layout/product_grid.php'; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ---------- Recently viewed (this visit) ---------- -->
<?php if (!empty($recent)): ?>
    <section class="home-section">
        <div class="container">
            <div class="section-head">
                <h2>Recently viewed</h2>
            </div>
            <?php $gridProducts = $recent; require __DIR__ . '/layout/product_grid.php'; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ---------- Latest blog posts (only when some are published) ---------- -->
<?php if (!empty($posts)): ?>
    <section class="home-section home-band">
        <div class="container">
            <div class="section-head section-head-row">
                <div>
                    <h2>From our blog</h2>
                </div>
                <a href="<?= url('views/blog.php') ?>" class="btn btn-outline-site">All Articles</a>
            </div>
            <?php $blogPosts = $posts; require __DIR__ . '/layout/blog_cards.php'; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ---------- How an eye care visit works ---------- -->
<section class="home-section clinic-process" aria-labelledby="clinic-process-title">
    <div class="container">
        <div class="section-head clinic-center" data-home-reveal>
            <h2 id="clinic-process-title">How it works</h2>
        </div>
        <ol class="clinic-process-steps" data-home-reveal>
            <li>
                <span class="material-symbols-outlined clinic-process-icon" aria-hidden="true">event_available</span>
                <h3>Book a visit</h3>
            </li>
            <li>
                <span class="material-symbols-outlined clinic-process-icon" aria-hidden="true">visibility</span>
                <h3>Get your eyes checked</h3>
            </li>
            <li>
                <span class="material-symbols-outlined clinic-process-icon" aria-hidden="true">eyeglasses</span>
                <h3>Choose frames and lenses</h3>
            </li>
            <li>
                <span class="material-symbols-outlined clinic-process-icon" aria-hidden="true">favorite</span>
                <h3>Collect and get support</h3>
            </li>
        </ol>
        <div class="clinic-actions clinic-process-actions">
            <a href="<?= url('views/prescription_order.php') ?>" class="btn clinic-button">Order with a prescription</a>
        </div>
    </div>
</section>

<!-- ---------- FAQ: every answer describes how this website really works ---------- -->
<section class="home-section clinic-faq" id="faq" aria-labelledby="clinic-faq-title">
    <div class="container faq-layout">
        <div class="section-head" data-home-reveal>
            <h2 id="clinic-faq-title">Common questions</h2>
            <p><a href="<?= url('views/contact.php') ?>">Ask us something else</a></p>
        </div>
        <div class="js-tabs" data-home-reveal>
            <div class="clinic-faq-tabs" role="tablist" aria-label="Question topics" hidden>
                <button type="button" role="tab" id="clinic-faq-visit-tab" aria-controls="clinic-faq-visit" aria-selected="true">Appointments</button>
                <button type="button" role="tab" id="clinic-faq-order-tab" aria-controls="clinic-faq-order" aria-selected="false" tabindex="-1">Glasses and orders</button>
            </div>
            <div class="faq-list clinic-faq-panel" id="clinic-faq-visit" role="tabpanel" aria-labelledby="clinic-faq-visit-tab">
                <details name="clinic-faq-visit">
                    <summary>How do I book an eye exam?</summary>
                    <p>Pick a time on the <a href="<?= url('views/book_appointment.php') ?>">booking page</a>, or call us.</p>
                </details>
                <details name="clinic-faq-visit">
                    <summary>Can I book an eye exam for my child?</summary>
                    <p>Yes. <a href="<?= url('views/book_appointment.php') ?>">Book an eye exam</a> for them.</p>
                </details>
                <details name="clinic-faq-visit">
                    <summary>Where is the clinic?</summary>
                    <p><?= e(SITE_ADDRESS) ?>. <a href="<?= url('views/contact.php') ?>">Get directions</a>.</p>
                </details>
            </div>
            <div class="faq-list clinic-faq-panel" id="clinic-faq-order" role="tabpanel" aria-labelledby="clinic-faq-order-tab">
                <details name="clinic-faq-order">
                    <summary>Can I order glasses with a prescription from somewhere else?</summary>
                    <p>Yes. <a href="<?= url('views/prescription_order.php') ?>">Upload a photo or PDF</a> from the last <?= e(PrescriptionController::validPeriodText()) ?>. Our optometrist checks it first.</p>
                </details>
                <details name="clinic-faq-order">
                    <summary>How can I pay?</summary>
                    <p>Online: Mobile Money or card. In the shop: <?= e(implode(', ', array_map('strtolower', OrderController::PAYMENT_METHODS))) ?>.</p>
                </details>
                <details name="clinic-faq-order">
                    <summary>How will I know when my glasses are ready?</summary>
                    <p>We'll message you. You can also <a href="<?= url('views/track_order.php') ?>">track your order</a>.</p>
                </details>
                <details name="clinic-faq-order">
                    <summary>How long do glasses take?</summary>
                    <p><?= setting('glasses_turnaround') !== ''
                            ? 'Glasses are usually ready in ' . e(setting('glasses_turnaround')) . '.'
                            : 'It depends on your lenses. We will tell you when you order.' ?></p>
                </details>
                <details name="clinic-faq-order">
                    <summary>Do you deliver?</summary>
                    <?php if (OrderController::deliveryOffered()): ?>
                        <p>Yes. Choose delivery at checkout, or collect your order at the shop.
                            <?= setting('delivery_info') !== '' ? e(setting('delivery_info')) : 'We will call you to arrange the delivery.' ?></p>
                    <?php else: ?>
                        <p>Collect your order at the shop. We'll message you when it's ready.</p>
                    <?php endif; ?>
                </details>
            </div>
        </div>
    </div>
</section>

<!-- ---------- Closing call to action ---------- -->
<section class="home-cta">
    <div class="container home-cta-inner" data-home-reveal>
        <div>
            <h2>Ready to book your eye exam?</h2>
        </div>
        <a href="<?= url('views/book_appointment.php') ?>" class="btn clinic-button">Book an eye exam <span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>
    </div>
</section>

<a class="clinic-top-link" href="#home-top" aria-label="Back to top" hidden>
    <span class="material-symbols-outlined" aria-hidden="true">arrow_upward</span>
</a>

<?php require __DIR__ . '/layout/footer.php'; ?>
