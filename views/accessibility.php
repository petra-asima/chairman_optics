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
    </div>
</section>

<div class="container access-page">

    <section>
        <h2>Change how the website looks</h2>
        <p>Press <strong>Display options</strong> at the top of any page to:</p>
        <ul class="tick-list">
            <li>make the text <strong>larger</strong></li>
            <li>switch on <strong>high contrast</strong></li>
            <li>switch on <strong>easier reading</strong> (more spacing)</li>
        </ul>
        <p>Your choices are remembered on this device.</p>
        <p><button type="button" class="btn btn-primary js-open-display">Open Display Options</button></p>
    </section>

    <section>
        <h2>Listen instead of reading</h2>
        <p>Press <strong>Listen</strong> on articles, product descriptions and our story to hear them read aloud.</p>
    </section>

    <section>
        <h2>Using a keyboard or screen reader</h2>
        <ul class="tick-list">
            <li><strong>Skip to main content</strong> link on every page</li>
            <li>Works with the Tab, Enter, arrow and Escape keys</li>
            <li>Descriptions on pictures and labels on forms</li>
            <li>Price changes and messages are announced</li>
            <li>Status shown in words, not colour alone</li>
        </ul>
    </section>

    <section>
        <h2>Support at your visit</h2>
        <p>When you <a href="<?= url('views/book_appointment.php') ?>">book an eye exam</a>, tell us if you need:</p>
        <ul class="tick-list">
            <?php foreach (AppointmentController::SUPPORT_OPTIONS as $option): ?>
                <li><?= e($option) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section>
        <h2>Getting into the shop</h2>
        <?php if ($physical !== ''): ?>
            <?php foreach (preg_split("/\R{2,}/", $physical) as $paragraph): ?>
                <p><?= nl2br(e(trim($paragraph))) ?></p>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Please call us on <?= e(SITE_PHONE) ?> about the entrance, parking and seating.</p>
        <?php endif; ?>
        <p>Address: <?= e(SITE_ADDRESS) ?> (<a href="<?= e(map_link()) ?>" target="_blank" rel="noopener">open in Google Maps</a>).</p>
    </section>

    <section>
        <h2>Something not working for you?</h2>
        <p><a href="<?= url('views/contact.php') ?>">Tell us</a> or call <?= e(SITE_PHONE) ?>.</p>
    </section>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
