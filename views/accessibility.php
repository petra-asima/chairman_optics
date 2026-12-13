<?php
// Accessibility: what the website does to help people with disabilities,
// how to change the display, how to ask for support at a visit, and how to
// get into the shop (written by the owner on Business Settings).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AppointmentController.php';

$physical = setting('physical_access');

$pageTitle = 'Accessibility';
require __DIR__ . '/layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>Accessibility</h1>
        <p>We want everyone to be able to use this website and visit us, whatever their sight, hearing or mobility.</p>
    </div>
</section>

<div class="container access-page">

    <section>
        <h2>Change how the website looks</h2>
        <p>Press <strong>Display options</strong> at the top of any page to:</p>
        <ul class="tick-list">
            <li>make all the text <strong>larger</strong> (two sizes up);</li>
            <li>switch on <strong>high contrast</strong>: darker text, stronger edges and underlined links;</li>
            <li>switch on <strong>easier reading</strong>: more space between lines, words and letters.</li>
        </ul>
        <p>Your choices are remembered on this device. You can also use your browser's own zoom (Ctrl and +); the pages rearrange themselves so nothing is cut off.</p>
        <p><button type="button" class="btn btn-primary js-open-display">Open Display Options</button></p>
    </section>

    <section>
        <h2>Listen instead of reading</h2>
        <p>Articles, product descriptions and our story have a <strong>Listen</strong> button that reads the text aloud, using the voice built into your phone or computer.</p>
    </section>

    <section>
        <h2>Using a keyboard or screen reader</h2>
        <ul class="tick-list">
            <li>Every page starts with a <strong>Skip to main content</strong> link.</li>
            <li>Everything can be reached with the Tab key, and menus open with Enter and the arrow keys. Escape closes them.</li>
            <li>Pictures have descriptions, form fields have labels, and errors are read out with the field they belong to.</li>
            <li>Changes such as prices and messages are announced as they happen.</li>
            <li>Status is always shown with words and icons, never by colour alone.</li>
        </ul>
    </section>

    <section>
        <h2>Support at your visit</h2>
        <p>When you <a href="<?= url('views/book_appointment.php') ?>">book an eye exam</a>, you can tell us what would help, for example:</p>
        <ul class="tick-list">
            <?php foreach (AppointmentController::SUPPORT_OPTIONS as $option): ?>
                <li><?= e($option) ?></li>
            <?php endforeach; ?>
        </ul>
        <p>Our team sees this before you arrive, so we can be ready for you.</p>
    </section>

    <section>
        <h2>Getting into the shop</h2>
        <?php if ($physical !== ''): ?>
            <?php foreach (preg_split("/\R{2,}/", $physical) as $paragraph): ?>
                <p><?= nl2br(e(trim($paragraph))) ?></p>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Please call us on <?= e(SITE_PHONE) ?> and we will tell you about the entrance, parking and seating before your visit.</p>
        <?php endif; ?>
        <p>Address: <?= e(SITE_ADDRESS) ?> (<a href="<?= e(map_link()) ?>" target="_blank" rel="noopener">open in Google Maps</a>).</p>
    </section>

    <section>
        <h2>Something not working for you?</h2>
        <p>If any part of this website is hard to use, please <a href="<?= url('views/contact.php') ?>">tell us</a> or call <?= e(SITE_PHONE) ?>.
           We will help you directly and fix the problem.</p>
    </section>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
