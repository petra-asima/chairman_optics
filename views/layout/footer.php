</main>

<footer class="site-footer" id="contact">
    <div class="container footer-grid">
        <div>
            <img src="<?= url('images/logo-white.png') ?>" alt="<?= e(SITE_FULL_NAME) ?>" class="footer-logo">
            <?php
            $socials = array_filter([
                'Facebook'  => setting('facebook_url'),
                'X'         => setting('x_url'),
                'WhatsApp'  => whatsapp_link(),
                'Instagram' => setting('instagram_url'),
                'YouTube'   => setting('youtube_url'),
            ]);
            ?>
            <?php if ($socials): ?>
                <nav class="footer-social" aria-label="Social media">
                    <?php foreach ($socials as $name => $link): ?>
                        <a href="<?= e($link) ?>" aria-label="<?= e($name) ?>" target="_blank" rel="noopener">
                            <svg viewBox="0 0 24 24" width="21" height="21" aria-hidden="true" focusable="false">
                                <?php if ($name === 'Facebook'): ?>
                                    <path fill="currentColor" d="M13.8 22v-9.1h3.1l.5-3.5h-3.6V7.2c0-1 .3-1.7 1.8-1.7h1.9V2.4a24 24 0 0 0-2.8-.2c-2.8 0-4.7 1.7-4.7 4.8v2.4H7v3.5h3V22z"/>
                                <?php elseif ($name === 'X'): ?>
                                    <path fill="currentColor" d="M17.3 2H21l-8 9.1L22.4 22H15L9.2 14.4 2.5 22H.8l7.6-8.8L0 2h7.6l5.2 6.9L17.3 2ZM15.7 20h2L6.5 3.9H4.3Z"/>
                                <?php elseif ($name === 'Instagram'): ?>
                                    <rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/>
                                    <circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/>
                                    <circle cx="17.6" cy="6.6" r="1.2" fill="currentColor"/>
                                <?php elseif ($name === 'YouTube'): ?>
                                    <path fill="currentColor" fill-rule="evenodd" d="M2 8a4 4 0 0 1 4-4h12a4 4 0 0 1 4 4v8a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4Zm8 0v8l6-4Z"/>
                                <?php else: ?>
                                    <path d="M21 11.9a9 9 0 0 1-13.3 8l-4.7 1.2 1.2-4.5A9 9 0 1 1 21 11.9Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                                    <path fill="currentColor" d="M9 7.2c-.3-.5-.5-.5-.9-.5-.7 0-1.5.9-1.5 2.1 0 2.5 3.7 6.7 6.9 7.6 1.4.4 2.8-.3 3.1-1.3.2-.6.1-.9-.2-1.1l-2.4-1.1c-.3-.1-.5 0-.7.2l-.9 1c-1.4-.6-2.6-1.7-3.3-3l.8-.9c.2-.2.2-.5.1-.7z"/>
                                <?php endif; ?>
                            </svg>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <p><?= e(setting('tagline')) ?></p>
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
