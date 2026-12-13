<?php
// "Support needed at the visit" tick boxes plus an "Other" box.
// Used on the online booking form, the desk booking form and the patient folder.
// Set before including:
//   $supportValues - the form's values: either support_needs[] + support_other
//                    (sent back after an error) or access_needs (saved text)
//   $supportLegend - the question shown above the boxes
//   $errors        - the form errors (optional)
require_once __DIR__ . '/../../controllers/AppointmentController.php';

if (isset($supportValues['support_needs']) || isset($supportValues['support_other'])) {
    $supportTicked = (array) ($supportValues['support_needs'] ?? []);
    $supportOther  = (string) ($supportValues['support_other'] ?? '');
} else {
    [$supportTicked, $supportOther] = AppointmentController::supportToForm($supportValues['access_needs'] ?? null);
}
$errors = $errors ?? [];
?>
<fieldset class="support-fields">
    <legend><?= e($supportLegend ?? 'Do you need any support at your visit?') ?></legend>
    <p class="field-hint">Optional. This helps us prepare before you arrive.</p>
    <div class="support-options">
        <?php foreach (AppointmentController::SUPPORT_OPTIONS as $i => $option): ?>
            <label class="check-label">
                <input type="checkbox" name="support_needs[]" value="<?= e($option) ?>"
                       <?= in_array($option, $supportTicked, true) ? 'checked' : '' ?>>
                <?= e($option) ?>
            </label>
        <?php endforeach; ?>
    </div>
    <div class="form-group support-other">
        <label for="support_other">Anything else (optional)</label>
        <input type="text" id="support_other" name="support_other" value="<?= e($supportOther) ?>" maxlength="120">
        <?= field_error($errors, 'support_other') ?>
    </div>
</fieldset>
