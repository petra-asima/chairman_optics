<?php
// About Us: the clinic's story, what it offers, the team and how to visit.
// The story, photo and team are written by the owner on Business Settings >
// Website content. A part that has not been filled in is simply not shown.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/AppointmentController.php';

[$openText, $closedText] = AppointmentController::openingHours();
$story = setting('about_story');
$photo = setting('about_photo');
$team  = setting_pairs('team');

$pageTitle = 'About Us';
require __DIR__ . '/layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>About Us</h1>
        <p>An eye clinic, optical shop and lens lab under one roof in Kumasi.</p>
    </div>
</section>

<div class="container about-page">

    <?php if ($story !== '' || $photo !== ''): ?>
        <section class="about-story <?= $photo === '' ? 'about-story-text-only' : '' ?>">
            <?php if ($story !== ''): ?>
                <div id="story-text">
                    <h2>Our story</h2>
                    <?php $listenTarget = '#story-text'; require __DIR__ . '/layout/listen_button.php'; ?>
                    <?php foreach (preg_split("/\R{2,}/", $story) as $paragraph): ?>
                        <p><?= nl2br(e(trim($paragraph))) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($photo !== ''): ?>
                <img src="<?= url($photo) ?>" alt="<?= e(SITE_FULL_NAME) ?>" class="about-photo">
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="about-offer">
        <h2>Everything in one place</h2>
        <ul class="service-cards service-cards-3">
            <li class="service-card">
                <span class="material-symbols-outlined service-icon" aria-hidden="true">visibility</span>
                <h3>The clinic</h3>
                <p>Eye examinations by our optometrist, with your results kept in your own patient folder.</p>
            </li>
            <li class="service-card">
                <span class="material-symbols-outlined service-icon" aria-hidden="true">storefront</span>
                <h3>The shop</h3>
                <p>Frames, sunglasses, contact lenses and eye care products, in the shop and online.</p>
            </li>
            <li class="service-card">
                <span class="material-symbols-outlined service-icon" aria-hidden="true">precision_manufacturing</span>
                <h3>The lab</h3>
                <p>Lenses are cut and fitted to your prescription here, and you can track each step online.</p>
            </li>
        </ul>
    </section>

    <?php if (!empty($team)): ?>
        <section class="about-team" id="team">
            <h2>Our team</h2>
            <ul class="team-cards">
                <?php foreach ($team as [$name, $role]): ?>
                    <li class="team-card">
                        <div class="team-photo" aria-hidden="true"><span class="material-symbols-outlined">person</span></div>
                        <h3><?= e($name) ?></h3>
                        <p class="muted"><?= e($role) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <section class="about-visit">
        <div>
            <h2>Visit us</h2>
            <dl class="home-card-facts">
                <dt><span class="material-symbols-outlined" aria-hidden="true">location_on</span> Address</dt>
                <dd><?= e(SITE_ADDRESS) ?><br><a href="<?= e(map_link()) ?>" target="_blank" rel="noopener">Open in Google Maps</a></dd>
                <dt><span class="material-symbols-outlined" aria-hidden="true">schedule</span> Opening hours</dt>
                <dd><?= e($openText) ?><br><span class="muted"><?= e($closedText) ?></span></dd>
                <dt><span class="material-symbols-outlined" aria-hidden="true">call</span> Phone</dt>
                <dd><?= e(SITE_PHONE) ?></dd>
            </dl>
        </div>
        <p>
            <a href="<?= url('views/book_appointment.php') ?>" class="btn btn-primary">Book an Eye Exam</a>
            <a href="<?= url('views/contact.php') ?>" class="btn btn-outline-site">Contact Us</a>
        </p>
    </section>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
