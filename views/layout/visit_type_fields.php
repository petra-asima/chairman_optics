<?php
// "In person or online?" for a booking, as two cards to choose from.
// Used on the customer booking page and the staff desk booking form.
// Set $visitSelected ('In person' or 'Online') and $errors before including.
// When online consultations are switched off (Business Settings), only the
// in-person choice is sent, as a hidden field.
require_once __DIR__ . '/../../controllers/AppointmentController.php';

$visitSelected = $visitSelected ?? 'In person';
$errors = $errors ?? [];
?>
<?php if (AppointmentController::onlineOffered()): ?>
    <fieldset class="visit-type">
        <legend>How would you like to be seen?</legend>
        <label class="choice-card">
            <input type="radio" name="visit_type" value="In person" <?= $visitSelected !== 'Online' ? 'checked' : '' ?>>
            <span>
                <strong><span class="material-symbols-outlined" aria-hidden="true">storefront</span> In person at the clinic</strong>
                <small><?= e(SITE_ADDRESS) ?></small>
            </span>
        </label>
        <label class="choice-card">
            <input type="radio" name="visit_type" value="Online" <?= $visitSelected === 'Online' ? 'checked' : '' ?>>
            <span>
                <strong><span class="material-symbols-outlined" aria-hidden="true">videocam</span> Online video consultation</strong>
                <small><?= e(setting('online_consult_note')) ?> By WhatsApp or a video link.</small>
            </span>
        </label>
        <?= field_error($errors, 'visit_type') ?>
    </fieldset>
<?php else: ?>
    <input type="hidden" name="visit_type" value="In person">
<?php endif; ?>
