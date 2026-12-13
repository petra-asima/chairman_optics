<?php
// "Send my confirmation by": Email, WhatsApp or both (checkboxes).
// Used on the customer booking page and the staff desk booking form.
// The booking confirmation AND the reminder the day before follow this choice.
//
// Set before including:
//   $notifyValues    the form values sent back after an error, or null (both ticked)
//   $notifyForStaff  true on the staff form (the wording speaks about the patient)
//   $errors          field errors (shows 'notify' if set)
//
// An unticked checkbox sends nothing, so the hidden notify_shown field tells
// the server (and this partial after an error) that the choice was made.
$notifyValues   = $notifyValues ?? null;
$notifyForStaff = $notifyForStaff ?? false;
$errors         = $errors ?? [];

$chosen    = $notifyValues !== null && !empty($notifyValues['notify_shown']);
$wantEmail = $chosen ? !empty($notifyValues['notify_email']) : true;
$wantWa    = $chosen ? !empty($notifyValues['notify_whatsapp']) : true;
?>
<fieldset class="notify-choice">
    <legend><?= $notifyForStaff ? "Send the patient's confirmation and reminder by" : 'Send my confirmation and reminder by' ?></legend>
    <input type="hidden" name="notify_shown" value="1">
    <div class="notify-options">
        <label class="check-label notify-option">
            <input type="checkbox" name="notify_email" value="1" <?= $wantEmail ? 'checked' : '' ?>>
            <span class="material-symbols-outlined" aria-hidden="true">mail</span>
            Email
        </label>
        <label class="check-label notify-option">
            <input type="checkbox" name="notify_whatsapp" value="1" <?= $wantWa ? 'checked' : '' ?>>
            <span class="material-symbols-outlined" aria-hidden="true">chat</span>
            WhatsApp
        </label>
    </div>
    <p class="field-hint">
        <?php if ($notifyForStaff): ?>
            Emails go out straight away (if the patient has an email address). WhatsApp messages wait on the Messages page for you to send with one tap.
        <?php else: ?>
            Choose one or both. The email is sent straight away; the WhatsApp message comes from our front desk during opening hours.
        <?php endif; ?>
    </p>
    <?= field_error($errors, 'notify') ?>
</fieldset>
