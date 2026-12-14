<?php
// About Us: the clinic's story, what it offers, the team and how to visit.
// The story, photo and team are written by the owner on Business Settings >
// Website content. A part that has not been filled in is simply not shown.
require_once __DIR__ . '/../core/core.php';
$story = setting('about_story');
$photo = setting('about_photo');
$team  = setting_pairs('team');

$pageTitle = 'About Us';
require __DIR__ . '/layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>About Us</h1>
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
                <img class="about-offer-photo" src="<?= url('images/site/optics-clinic-vision-test.jpg') ?>" alt="" width="638" height="480" loading="lazy" decoding="async">
                <h3>The clinic</h3>
                <p>Eye exams by our optometrist.</p>
            </li>
            <li class="service-card">
                <img class="about-offer-photo" src="<?= url('images/site/optics-eyewear-display.jpg') ?>" alt="" width="452" height="678" loading="lazy" decoding="async">
                <h3>The shop</h3>
                <p>Frames, sunglasses and contact lenses.</p>
            </li>
            <li class="service-card">
                <img class="about-offer-photo" src="<?= url('images/site/optics-lens-coatings.jpg') ?>" alt="" width="599" height="333" loading="lazy" decoding="async">
                <h3>The lab</h3>
                <p>Lenses cut and fitted on site.</p>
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
            <a href="<?= e(map_link()) ?>" target="_blank" rel="noopener">Open in Google Maps</a>
        </div>
        <p>
            <a href="<?= url('views/book_appointment.php') ?>" class="btn btn-primary">Book an Eye Exam</a>
            <a href="<?= url('views/contact.php') ?>" class="btn btn-outline-site">Contact Us</a>
        </p>
    </section>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
