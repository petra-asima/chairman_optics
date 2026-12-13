<?php
// Home page (loaded by index.php).
// Appointment availability, products, and published content are loaded live.
require_once __DIR__ . '/../controllers/AppointmentController.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/BlogController.php';
require_once __DIR__ . '/../controllers/PrescriptionController.php';
require_once __DIR__ . '/../controllers/OrderController.php';

$nextSlot = (new AppointmentController())->nextFreeSlot();
[$openText, $closedText] = AppointmentController::openingHours();
$newest   = (new ProductController())->getNewestProducts(4);
$posts    = (new BlogController())->getPublishedPosts(3);

// Personal rows: recommendations (logged-in customers) and recently viewed
require_once __DIR__ . '/../controllers/ShopFeatureController.php';
$shopFeatures = new ShopFeatureController();
$forYou = is_logged_in() ? $shopFeatures->getRecommendations((int) $_SESSION['customer_id'], 4) : [];
$recent = $shopFeatures->getRecentlyViewed(4);

$pageDescription = SITE_FULL_NAME . ': ' . setting('tagline') . ' Book an eye exam, order prescription glasses online and track your order.';
$pageTitle = 'Eye Care and Glasses in Kumasi';
$clinicPhoto = 'images/site/clinic-hero.jpg';
$hasClinicPhoto = is_file(__DIR__ . '/../' . $clinicPhoto);
$pageImage = $hasClinicPhoto ? $clinicPhoto : 'images/products/shop_bold_black_square.jpg';
$heroImageAlt = $hasClinicPhoto
    ? 'A person in a white coat looking through a microscope'
    : 'Black square glasses with colourful eyewear cases';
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
<section class="home-hero" aria-labelledby="home-hero-title">
    <div class="container home-hero-grid">
        <div class="home-hero-text">
            <p class="home-hero-location"><span class="material-symbols-outlined" aria-hidden="true">location_on</span> Kumasi, Ghana</p>
            <h1 id="home-hero-title">A closer look.<br><em>Clearer sight.</em></h1>
            <p class="home-hero-lead">
                Book an eye exam in Kumasi, find frames that fit, and have your prescription lenses fitted in our own lab.
            </p>
            <div class="home-hero-buttons">
                <a href="<?= url('views/book_appointment.php') ?>" class="btn home-hero-book">Book an eye exam</a>
                <a href="<?= url('views/all_products.php') ?>" class="btn home-hero-shop">Shop eyewear</a>
            </div>
        </div>
        <div class="home-hero-photo">
            <img src="<?= url($pageImage) ?>" alt="<?= e($heroImageAlt) ?>" fetchpriority="high">
        </div>
    </div>
</section>

<aside class="home-visit" aria-label="Booking and clinic information">
    <dl class="container home-visit-grid">
        <div class="home-visit-item">
            <dt><span class="material-symbols-outlined" aria-hidden="true">event_available</span> Next available eye exam</dt>
            <dd>
                <?php if ($nextSlot): ?>
                    <?= e($nextSlot['date'] === date('Y-m-d') ? 'Today' : ($nextSlot['date'] === date('Y-m-d', strtotime('+1 day')) ? 'Tomorrow' : date('l j M', strtotime($nextSlot['date'])))) ?>,
                    <?= e(date('g:i a', strtotime($nextSlot['time']))) ?>
                    <a href="<?= url('views/book_appointment.php?date=' . $nextSlot['date']) ?>">Book this date</a>
                <?php else: ?>
                    <a href="tel:<?= e(preg_replace('/\s+/', '', SITE_PHONE)) ?>">Call us to book</a>
                <?php endif; ?>
            </dd>
        </div>
        <div class="home-visit-item">
            <dt><span class="material-symbols-outlined" aria-hidden="true">schedule</span> Opening hours</dt>
            <dd><?= e($openText) ?><span class="muted"><?= e($closedText) ?></span></dd>
        </div>
        <div class="home-visit-item">
            <dt><span class="material-symbols-outlined" aria-hidden="true">location_on</span> Visit our clinic</dt>
            <dd><?= e(SITE_ADDRESS) ?><a href="<?= url('views/contact.php') ?>">Directions and contact</a></dd>
        </div>
    </dl>
</aside>

<!-- ---------- Newest products ---------- -->
<?php if (!empty($newest)): ?>
    <section class="home-section home-collection">
        <div class="container">
            <div class="section-head section-head-row">
                <div>
                    <h2>New in the shop</h2>
                    <p>The latest frames, sunglasses and eye care products.</p>
                </div>
                <a href="<?= url('views/all_products.php') ?>" class="btn btn-outline-site">Explore the shop</a>
            </div>
            <?php $gridProducts = $newest; require __DIR__ . '/layout/product_grid.php'; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ---------- Services ---------- -->
<section class="home-section home-services">
    <div class="container">
        <div class="section-head">
            <h2>Eye care in Kumasi</h2>
            <p>From the first eye exam to the finishing touches on your frames.</p>
        </div>
        <ul class="service-cards">
            <?php
            $services = [
                ['eye-exams', 'visibility',        'Eye Examinations',     'A full check of your sight and eye health by our optometrist.'],
                ['glasses',   'eyeglasses',        'Prescription Glasses', 'A choice of frames, made up with your prescription in our own lab.'],
                ['lenses',    'lens_blur',         'Lenses and Coatings',  'Single vision, bifocal and progressive lenses, with optional coatings.'],
                ['children',  'child_care',        "Children's Eye Care",  'Eye tests and glasses for children, with frames that fit.'],
                ['repairs',   'build',             'Frame Repairs',        'Adjustments, new screws and nose pads, and other small repairs.'],
            ];
            foreach ($services as [$anchor, $icon, $title, $text]): ?>
                <li>
                    <a href="<?= url('views/services.php#' . $anchor) ?>" class="service-card">
                        <span class="material-symbols-outlined service-icon" aria-hidden="true"><?= $icon ?></span>
                        <h3><?= e($title) ?></h3>
                        <p><?= e($text) ?></p>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<!-- ---------- How ordering glasses online works ---------- -->
<section class="home-section home-band">
    <div class="container">
        <div class="section-head">
            <h2>Order prescription glasses online</h2>
            <p>Already have a prescription? You don't have to come in twice.</p>
        </div>
        <ol class="rx-steps">
            <li><span class="material-symbols-outlined" aria-hidden="true">eyeglasses</span><strong>1. Pick a frame</strong><span>From the frames that take prescription lenses.</span></li>
            <li><span class="material-symbols-outlined" aria-hidden="true">tune</span><strong>2. Choose your lenses</strong><span>Lens type and coating, with the price shown as you choose.</span></li>
            <li><span class="material-symbols-outlined" aria-hidden="true">upload_file</span><strong>3. Add your prescription</strong><span>From your eye exam with us, or upload a photo of it.</span></li>
            <li><span class="material-symbols-outlined" aria-hidden="true">verified</span><strong>4. We check and make them</strong><span>Our optometrist checks every upload before the lenses are cut. Track your order online.</span></li>
        </ol>
        <p class="section-cta"><a href="<?= url('views/prescription_order.php') ?>" class="btn btn-primary">Start Your Order</a></p>

        <!-- Design Your Glasses: the frame customiser -->
        <div class="design-cta">
            <div class="design-cta-art" aria-hidden="true">
                <?php
                require_once __DIR__ . '/../controllers/CustomiserController.php';
                $frameDrawing = CustomiserController::drawing([
                    'svg_key' => 'cateye', 'style' => 'Cat-eye',
                    'frame_colour' => ['value' => '#1F2F5C'], 'temple_colour' => ['value' => '#C9A227'],
                    'tint' => ['value' => '#6B4A2B'], 'engraving' => ['text' => 'YOU'],
                ]);
                $frameSvgDecorative = true;
                require __DIR__ . '/layout/frame_svg.php';
                $frameSvgDecorative = false;
                ?>
            </div>
            <div class="design-cta-text">
                <h3>Design your own glasses</h3>
                <p>Pick the shape, the frame and arm colours, your size, lenses and a tint, and add your name on the arm.
                   See your design and the price change as you choose.</p>
                <a href="<?= url('views/customise_frame.php') ?>" class="btn btn-primary">
                    <span class="material-symbols-outlined" aria-hidden="true">design_services</span> Design Your Glasses
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ---------- Recommended for you (logged-in customers with some history) ---------- -->
<?php if (!empty($forYou)): ?>
    <section class="home-section home-band">
        <div class="container">
            <div class="section-head section-head-row">
                <div>
                    <h2>Recommended for you</h2>
                    <p>Based on what you bought, saved and looked at.</p>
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
                <p>Pick up where you left off.</p>
            </div>
            <?php $gridProducts = $recent; require __DIR__ . '/layout/product_grid.php'; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ---------- Testimonials: real comments entered on Business Settings, hidden until there are some ---------- -->
<?php $testimonials = setting_pairs('testimonials'); ?>
<?php if (!empty($testimonials)): ?>
    <section class="home-section home-band" id="testimonials">
        <div class="container">
            <div class="section-head">
                <h2>What our patients say</h2>
            </div>
            <ul class="testimonial-cards">
                <?php foreach ($testimonials as [$comment, $name]): ?>
                    <li class="testimonial-card">
                        <span class="material-symbols-outlined" aria-hidden="true">format_quote</span>
                        <p><?= e($comment) ?></p>
                        <p class="testimonial-name"><?= e($name) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
<?php endif; ?>

<!-- ---------- FAQ: every answer describes how this website really works ---------- -->
<section class="home-section" id="faq">
    <div class="container faq-layout">
        <div class="section-head">
            <h2>Questions people ask</h2>
            <p>Can't find your answer? <a href="<?= url('views/contact.php') ?>">Send us a message</a> or call <?= e(SITE_PHONE) ?>.</p>
        </div>
        <div class="faq-list">
            <details>
                <summary>How do I book an eye exam?</summary>
                <p>Click <a href="<?= url('views/book_appointment.php') ?>">Book an Eye Exam</a>, choose a day and a free time, and you're done. You'll get a confirmation, and a reminder the day before. Opening hours: <?= e($openText) ?> (<?= e(lcfirst($closedText)) ?>). You can also book by phone.</p>
            </details>
            <details>
                <summary>Can I order glasses with a prescription from somewhere else?</summary>
                <p>Yes. When you <a href="<?= url('views/prescription_order.php') ?>">order glasses online</a>, upload a clear photo or PDF of a prescription from the last <?= e(PrescriptionController::validPeriodText()) ?>. Our optometrist checks it before your lenses are made, and we'll call you if anything is unclear.</p>
            </details>
            <details>
                <summary>How can I pay?</summary>
                <p>Online orders are paid securely through Paystack by Mobile Money or card; we never see your card details. In the shop you can pay by <?= e(implode(', ', array_map('strtolower', OrderController::PAYMENT_METHODS))) ?>.</p>
            </details>
            <details>
                <summary>How will I know when my glasses are ready?</summary>
                <p>We send you a message as soon as they're ready. You can also follow every step (cutting, fitting, ready) on <a href="<?= url('views/track_order.php') ?>">Track Your Order</a> with your invoice number and phone number.</p>
            </details>
            <details>
                <summary>How long do glasses take?</summary>
                <p>
                    <?= setting('glasses_turnaround') !== ''
                        ? 'Glasses are usually ready in ' . e(setting('glasses_turnaround')) . '.'
                        : 'It depends on the lenses you choose; we will tell you when you order.' ?>
                    Lenses are cut and fitted in our own lab, so we can tell you exactly where your order is at any time.
                </p>
            </details>
            <details>
                <summary>Do you deliver?</summary>
                <?php if (OrderController::deliveryOffered()): ?>
                    <p>Yes. Choose delivery at checkout, or collect your order at the shop.
                       <?= setting('delivery_info') !== '' ? e(setting('delivery_info')) : 'We will call you to arrange the delivery.' ?></p>
                <?php else: ?>
                    <p>Not at the moment. Online orders are collected at the shop, and we send you a message when yours is ready.</p>
                <?php endif; ?>
            </details>
        </div>
    </div>
</section>

<!-- ---------- Latest blog posts (only when some are published) ---------- -->
<?php if (!empty($posts)): ?>
    <section class="home-section home-band">
        <div class="container">
            <div class="section-head section-head-row">
                <div>
                    <h2>From our blog</h2>
                    <p>Eye-health advice from our optometrist.</p>
                </div>
                <a href="<?= url('views/blog.php') ?>" class="btn btn-outline-site">All Articles</a>
            </div>
            <?php $blogPosts = $posts; require __DIR__ . '/layout/blog_cards.php'; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ---------- Closing call to action ---------- -->
<section class="home-cta">
    <div class="container home-cta-inner">
        <div>
            <h2>When did you last have your eyes checked?</h2>
            <p>Regular eye exams catch problems early, often before you notice them.</p>
        </div>
        <a href="<?= url('views/book_appointment.php') ?>" class="btn btn-light">Book an Eye Exam</a>
    </div>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
