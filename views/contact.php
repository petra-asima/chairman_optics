<?php
// Contact Us: the clinic's details and a message form.
// Messages are saved and read by the front desk on the
// Website Enquiries page (views/admin/enquiries.php).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ContactController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/AppointmentController.php';

[$openText, $closedText] = AppointmentController::openingHours();
$errors  = get_form_errors();

// A logged-in customer's details are filled in for them
$values = $_SESSION['old'] ?? [];
if (empty($values) && is_logged_in()) {
    $me = (new CustomerController())->getCustomerById((int) $_SESSION['customer_id']);
    if ($me) {
        $values = [
            'sender_name'  => $me['customer_fname'] . ' ' . $me['customer_lname'],
            'sender_phone' => preg_replace('/^\+233/', '0', $me['customer_contact']),
            'sender_email' => $me['customer_email'],
        ];
    }
}
$val = fn(string $key): string => e($values[$key] ?? '');

$pageTitle = 'Contact Us';
require __DIR__ . '/layout/header.php';
?>

<section class="shop-banner">
    <div class="container">
        <h1>Contact Us</h1>
        <p>Questions about an eye exam, glasses or an order? We are happy to help.</p>
    </div>
</section>

<div class="container contact-page">

    <!-- ---------- Details ---------- -->
    <aside class="contact-details">
        <h2>Reach us</h2>
        <dl class="home-card-facts">
            <dt><span class="material-symbols-outlined" aria-hidden="true">location_on</span> Address</dt>
            <dd><?= e(SITE_ADDRESS) ?><br><a href="<?= e(map_link()) ?>" target="_blank" rel="noopener">Open in Google Maps</a></dd>
            <dt><span class="material-symbols-outlined" aria-hidden="true">call</span> Phone</dt>
            <dd><a href="tel:<?= e(preg_replace('/\s+/', '', SITE_PHONE)) ?>"><?= e(SITE_PHONE) ?></a></dd>
            <?php if (whatsapp_link() !== ''): ?>
                <dt><span class="material-symbols-outlined" aria-hidden="true">chat</span> WhatsApp</dt>
                <dd><a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener">Chat with us on WhatsApp</a></dd>
            <?php endif; ?>
            <dt><span class="material-symbols-outlined" aria-hidden="true">mail</span> Email</dt>
            <dd><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></dd>
            <dt><span class="material-symbols-outlined" aria-hidden="true">schedule</span> Opening hours</dt>
            <dd><?= e($openText) ?><br><span class="muted"><?= e($closedText) ?></span></dd>
        </dl>
        <p class="contact-shortcuts">
            <a href="<?= url('views/book_appointment.php') ?>">Book an eye exam</a>
            <a href="<?= url('views/track_order.php') ?>">Track an order</a>
            <a href="<?= url('index.php#faq') ?>">Common questions</a>
        </p>
    </aside>

    <!-- ---------- Message form ---------- -->
    <section class="booking-box contact-form">
        <h2>Send us a message</h2>
        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <form action="<?= url('actions/send_contact_action.php') ?>" method="POST" novalidate>
            <?= csrf_field() ?>

            <!-- Spam trap: hidden from people (and screen readers); robots fill it in -->
            <div class="contact-trap" aria-hidden="true">
                <label for="website">Leave this empty</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="form-group">
                <label for="sender_name">Your name <span class="required">*</span></label>
                <input type="text" id="sender_name" name="sender_name" value="<?= $val('sender_name') ?>" maxlength="100" autocomplete="name" required>
                <?= field_error($errors, 'sender_name') ?>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="sender_phone">Phone</label>
                    <input type="tel" id="sender_phone" name="sender_phone" value="<?= $val('sender_phone') ?>" maxlength="20" autocomplete="tel" placeholder="024 123 4567">
                    <?= field_error($errors, 'sender_phone') ?>
                </div>
                <div class="form-group">
                    <label for="sender_email">Email</label>
                    <input type="email" id="sender_email" name="sender_email" value="<?= $val('sender_email') ?>" maxlength="100" autocomplete="email">
                    <?= field_error($errors, 'sender_email') ?>
                </div>
            </div>
            <?php if (!isset($errors['sender_phone'])): /* the error already says this */ ?>
                <p class="field-hint contact-hint">Give a phone number or an email (or both) so we can reply.</p>
            <?php endif; ?>
            <div class="form-group">
                <label for="subject">What is it about? <span class="required">*</span></label>
                <select id="subject" name="subject" required>
                    <option value="">-- Choose --</option>
                    <?php foreach (ContactController::SUBJECTS as $subject): ?>
                        <option value="<?= e($subject) ?>" <?= ($values['subject'] ?? '') === $subject ? 'selected' : '' ?>><?= e($subject) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'subject') ?>
            </div>
            <div class="form-group">
                <label for="message">Message <span class="required">*</span></label>
                <textarea id="message" name="message" rows="6" maxlength="2000" required><?= $val('message') ?></textarea>
                <?= field_error($errors, 'message') ?>
            </div>
            <p class="field-hint">Please don't send prescriptions or medical details here; bring them to your appointment instead.</p>
            <button type="submit" class="btn btn-primary">Send Message</button>
        </form>
    </section>
</div>

<?php
clear_old();
require __DIR__ . '/layout/footer.php';
?>
