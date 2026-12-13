</main>

<footer class="site-footer" id="contact">
    <div class="container footer-grid">
        <div>
            <img src="<?= url('images/logo-white.png') ?>" alt="<?= e(SITE_FULL_NAME) ?>" class="footer-logo">
            <p><?= e(setting('tagline')) ?></p>
            <?php
            // Social links, only the ones the owner has filled in (Business Settings)
            $socials = array_filter([
                'WhatsApp'  => whatsapp_link(),
                'Facebook'  => setting('facebook_url'),
                'Instagram' => setting('instagram_url'),
            ]);
            ?>
            <?php if (!empty($socials)): ?>
                <p class="footer-social">
                    <?php foreach ($socials as $name => $link): ?>
                        <a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e($name) ?></a>
                    <?php endforeach; ?>
                </p>
            <?php endif; ?>
        </div>
        <div>
            <h2 class="footer-title">Quick Links</h2>
            <ul class="footer-links">
                <li><a href="<?= url('views/services.php') ?>">Our Services</a></li>
                <li><a href="<?= url('views/all_products.php') ?>">Shop</a></li>
                <li><a href="<?= url('views/book_appointment.php') ?>">Book an Eye Exam</a></li>
                <li><a href="<?= url('views/track_order.php') ?>">Track Order</a></li>
            </ul>
        </div>
        <div>
            <h2 class="footer-title">About</h2>
            <ul class="footer-links">
                <li><a href="<?= url('views/about.php') ?>">About Us</a></li>
                <li><a href="<?= url('views/blog.php') ?>">Blog</a></li>
                <li><a href="<?= url('index.php#faq') ?>">FAQ</a></li>
                <li><a href="<?= url('views/contact.php') ?>">Contact Us</a></li>
                <li><a href="<?= url('views/accessibility.php') ?>">Accessibility</a></li>
            </ul>
        </div>
        <div>
            <h2 class="footer-title">Contact Us</h2>
            <p><?= e(SITE_ADDRESS) ?></p>
            <p><?= e(SITE_PHONE) ?></p>
            <p><?= e(SITE_EMAIL) ?></p>
            <?php
            // Opening hours, from the same settings as the booking calendar
            require_once __DIR__ . '/../../controllers/AppointmentController.php';
            [$footerOpen, $footerClosed] = AppointmentController::openingHours();
            ?>
            <p><?= e($footerOpen) ?><br><?= e($footerClosed) ?></p>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= e(SITE_FULL_NAME) ?></p>
    </div>
</footer>

<script src="<?= url('js/site.js') ?>"></script>
<script src="<?= url('js/validate.js') ?>"></script>
<?php require __DIR__ . '/chatbot.php'; /* the "Ask us" assistant (customer pages only) */ ?>
<script src="<?= url('js/ui.js') ?>"></script>
<script src="<?= url('js/chatbot.js') ?>"></script>
</body>
</html>