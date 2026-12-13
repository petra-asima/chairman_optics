<?php
// Business Settings (Admin only): the details the owner can change
// without editing code. One tab is shown and saved at a time.
// The fields are drawn from settings_fields() in core/settings.php.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/SettingsController.php';
require_staff(['Admin']);

$controller = new SettingsController();
$tabs       = settings_tabs();
$tab        = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'business';
$fields     = $controller->getTabFields($tab);
$errors     = get_form_errors();
$values     = array_merge($controller->getValues(), $_SESSION['old'] ?? []);
$lastChange = $controller->getLastChange();

// Where each setting shows up, so the owner knows what they are changing
$usedOn = [
    'business' => 'These appear in the header and footer, the Contact and About pages, invoices and receipts, and every SMS and email.',
    'hours'    => 'These control the booking calendar (online and at the desk), the opening hours on the website, and reminders.',
    'shop'     => 'These control the online shop, the prescription glasses form, checkout and the Expenses page.',
    'content'  => 'This text appears on the public website. Anything left empty is simply not shown.',
];

$pageTitle = 'Business Settings';
require __DIR__ . '/../layout/admin_header.php';
?>

<nav class="admin-tabs" aria-label="Settings sections">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="<?= url('views/admin/settings.php?tab=' . $key) ?>" class="<?= $tab === $key ? 'active' : '' ?>"
           <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php elseif (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">Nothing was saved. Please correct the fields marked below.</div>
<?php endif; ?>

<form action="<?= url('actions/save_settings_action.php') ?>" method="POST" enctype="multipart/form-data" novalidate class="admin-form settings-form">
    <?= csrf_field() ?>
    <input type="hidden" name="tab" value="<?= e($tab) ?>">

    <fieldset class="admin-panel">
        <legend><?= e($tabs[$tab]) ?></legend>
        <p class="field-hint"><?= e($usedOn[$tab]) ?></p>

        <?php foreach ($fields as $key => $field): ?>
            <?php
            $value    = (string) ($values[$key] ?? '');
            $hasError = isset($errors[$key]);
            $hintId   = $key . '-hint';
            ?>
            <div class="form-group settings-field settings-<?= e($field['type']) ?>">
                <?php if ($field['type'] === 'checkbox'): ?>
                    <!-- A hidden 0 is sent when the box is not ticked -->
                    <input type="hidden" name="<?= e($key) ?>" value="0">
                    <label class="check-label">
                        <input type="checkbox" name="<?= e($key) ?>" value="1" <?= $value === '1' ? 'checked' : '' ?>>
                        <?= e($field['label']) ?>
                    </label>

                <?php elseif ($field['type'] === 'days'): ?>
                    <fieldset class="settings-days">
                        <legend class="label-text"><?= e($field['label']) ?></legend>
                        <?php $closed = $value === '' ? [] : array_map('intval', explode(',', $value)); ?>
                        <?php foreach (SettingsController::DAY_NAMES as $number => $day): ?>
                            <label class="check-label">
                                <input type="checkbox" name="<?= e($key) ?>[]" value="<?= $number ?>" <?= in_array($number, $closed, true) ? 'checked' : '' ?>>
                                <?= e($day) ?>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                <?php else: ?>
                    <label for="<?= e($key) ?>">
                        <?= e($field['label']) ?><?= !empty($field['required']) ? ' <span class="required">*</span>' : '' ?>
                    </label>

                    <?php if ($field['type'] === 'textarea' || $field['type'] === 'lines'): ?>
                        <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="<?= (int) ($field['rows'] ?? ($field['type'] === 'lines' ? 5 : 3)) ?>"
                                  aria-describedby="<?= $hintId ?>" class="<?= $hasError ? 'is-invalid' : '' ?>"><?= e($value) ?></textarea>

                    <?php elseif ($field['type'] === 'select'): ?>
                        <select id="<?= e($key) ?>" name="<?= e($key) ?>" aria-describedby="<?= $hintId ?>">
                            <?php foreach ($field['options'] as $optionValue => $optionLabel): ?>
                                <option value="<?= e($optionValue) ?>" <?= $value === (string) $optionValue ? 'selected' : '' ?>><?= e($optionLabel) ?></option>
                            <?php endforeach; ?>
                        </select>

                    <?php elseif ($field['type'] === 'image'): ?>
                        <?php if ($value !== ''): ?>
                            <img src="<?= url($value) ?>" alt="The current photo" class="settings-photo">
                            <label class="check-label">
                                <input type="checkbox" name="remove_about_photo" value="1"> Remove this photo
                            </label>
                        <?php endif; ?>
                        <input type="file" id="<?= e($key) ?>" name="<?= e($key) ?>" accept="image/jpeg,image/png" aria-describedby="<?= $hintId ?>">

                    <?php else: ?>
                        <?php
                        $inputType = ['phone' => 'tel', 'email' => 'email', 'url' => 'url', 'youtube' => 'url', 'time' => 'time', 'int' => 'number'][$field['type']] ?? 'text';
                        // A [placeholder] default is shown empty, so the owner sees it still needs filling in
                        $shown = preg_match('/^\[.*\]$/', $value) ? '' : $value;
                        ?>
                        <input type="<?= $inputType ?>" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e($shown) ?>"
                               <?= isset($field['max']) && $field['type'] !== 'int' ? 'maxlength="' . (int) $field['max'] . '"' : '' ?>
                               <?= $field['type'] === 'int' ? 'min="' . (int) $field['min'] . '" max="' . (int) $field['max'] . '"' : '' ?>
                               <?= $field['type'] === 'phone' ? 'placeholder="024 123 4567"' : '' ?>
                               aria-describedby="<?= $hintId ?>" class="<?= $hasError ? 'is-invalid' : '' ?>">
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!empty($field['hint'])): ?>
                    <p class="field-hint" id="<?= $hintId ?>"><?= e($field['hint']) ?></p>
                <?php endif; ?>
                <?= field_error($errors, $key) ?>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="btn btn-primary">Save <?= e($tabs[$tab]) ?></button>
        <?php if ($lastChange): ?>
            <p class="field-hint settings-last">
                Last changed <?= e(date('d M Y, g:i a', strtotime($lastChange['updated_at']))) ?>
                <?= $lastChange['staff_fname'] ? 'by ' . e($lastChange['staff_fname'] . ' ' . $lastChange['staff_lname']) : '' ?>.
                Every change is recorded in the Audit Trail.
            </p>
        <?php endif; ?>
    </fieldset>
</form>

<?php
clear_old();
require __DIR__ . '/../layout/admin_footer.php';
?>
