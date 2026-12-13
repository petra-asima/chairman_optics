<?php
// Check one uploaded prescription: the file on the left, and the form to
// type its values in on the right. Once checked it is shown read-only.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/PrescriptionController.php';
require_staff(['Optometrist']);

$controller = new PrescriptionController();
$rx         = $controller->getUpload((int) ($_GET['id'] ?? 0));

if (!$rx) {
    set_flash('error', 'That prescription was not found.');
    redirect('views/admin/prescriptions.php');
}

$checked  = (int) $rx['is_verified'] === 1;
$fileUrl  = url('actions/download_prescription_action.php?id=' . (int) $rx['prescription_id']);
$isPdf    = strtolower(pathinfo((string) $rx['file_path'], PATHINFO_EXTENSION)) === 'pdf';
$errors   = get_form_errors();
$val      = fn(string $key): string => e($_SESSION['old'][$key] ?? '');

$pageTitle = 'Prescription #' . (int) $rx['prescription_id'];
require __DIR__ . '/../layout/admin_header.php';
?>

<p><a href="<?= url('views/admin/prescriptions.php') ?>" class="admin-link-small">&larr; Back to prescriptions</a></p>

<section class="admin-panel exam-patient">
    <h2 class="patient-name">
        <?= $rx['customer_fname'] ? e($rx['customer_fname'] . ' ' . $rx['customer_lname']) : 'Account deleted' ?>
        <span class="badge <?= $checked ? 'badge-success' : 'badge-warning' ?>"><?= $checked ? 'Checked' : 'Not checked yet' ?></span>
    </h2>
    <p class="muted">
        Uploaded <?= e(date('d M Y, g:i a', strtotime($rx['created_at']))) ?>
        <?php if ($rx['customer_contact']): ?>&middot; <a href="tel:<?= e($rx['customer_contact']) ?>"><?= e($rx['customer_contact']) ?></a><?php endif; ?>
        <?php if ($rx['folder_no']): ?>&middot; Folder <?= e($rx['folder_no']) ?><?php endif; ?>
        <?php if ($rx['invoices']): ?>&middot; For <?= e($rx['invoices']) ?><?php endif; ?>
    </p>
</section>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<div class="exam-columns rx-check">
    <!-- ---------- The file ---------- -->
    <section class="admin-panel">
        <h2>Uploaded file</h2>
        <?php if (!$rx['file_path']): ?>
            <p class="admin-empty">The file is missing.</p>
        <?php elseif ($isPdf): ?>
            <iframe src="<?= $fileUrl ?>" title="Uploaded prescription (PDF)" class="rx-file rx-file-pdf"></iframe>
        <?php else: ?>
            <a href="<?= $fileUrl ?>" target="_blank" rel="noopener">
                <img src="<?= $fileUrl ?>" alt="Uploaded prescription" class="rx-file">
            </a>
        <?php endif; ?>
        <p><a href="<?= $fileUrl ?>" target="_blank" rel="noopener" class="btn btn-outline btn-small">
            <span class="material-symbols-outlined" aria-hidden="true">open_in_new</span> Open full size
        </a></p>
    </section>

    <!-- ---------- The values ---------- -->
    <section class="admin-panel">
        <?php if ($checked): ?>
            <h2>Values</h2>
            <?php $rxTable = $rx; require __DIR__ . '/../layout/rx_table.php'; ?>
            <?php if ($rx['notes']): ?><p><?= e($rx['notes']) ?></p><?php endif; ?>
        <?php else: ?>
            <h2>Type in the values</h2>

            <form action="<?= url('actions/verify_prescription_action.php') ?>" method="POST" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="prescription_id" value="<?= (int) $rx['prescription_id'] ?>">

                <div class="table-wrap">
                    <table class="exam-grid">
                        <thead>
                            <tr><th scope="col"></th><th scope="col">SPH</th><th scope="col">CYL</th><th scope="col">Axis</th><th scope="col">Add</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach (['re' => 'Right eye (RE)', 'le' => 'Left eye (LE)'] as $eye => $label): ?>
                                <tr>
                                    <th scope="row"><?= e($label) ?></th>
                                    <?php // No example values: on a clinical form they could be mistaken for real readings ?>
                                    <?php foreach (['sphere' => ['-30', '30', '0.25'], 'cylinder' => ['-10', '10', '0.25'],
                                                    'axis' => ['1', '180', '1'], 'add' => ['0.25', '4', '0.25']] as $part => [$min, $max, $step]): ?>
                                        <?php $field = $eye . '_' . $part; ?>
                                        <td>
                                            <label for="<?= $field ?>" class="visually-hidden"><?= e($label . ' ' . $part) ?></label>
                                            <input type="number" id="<?= $field ?>" name="<?= $field ?>" value="<?= $val($field) ?>"
                                                   min="<?= $min ?>" max="<?= $max ?>" step="<?= $step ?>"
                                                   class="<?= isset($errors[$field]) ? 'is-invalid' : '' ?>">
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php foreach (['re_sphere', 're_cylinder', 're_axis', 're_add', 'le_sphere', 'le_cylinder', 'le_axis', 'le_add'] as $field): ?>
                    <?= field_error($errors, $field) ?>
                <?php endforeach; ?>

                <div class="form-row exam-pd">
                    <div class="form-group">
                        <label for="pd">PD (mm)</label>
                        <input type="number" id="pd" name="pd" value="<?= $val('pd') ?>" min="40" max="80" step="0.5">
                        <?= field_error($errors, 'pd') ?>
                    </div>
                    <div class="form-group">
                        <label for="rx_notes">Notes</label>
                        <input type="text" id="rx_notes" name="rx_notes" maxlength="255"
                               value="<?= isset($_SESSION['old']) ? $val('rx_notes') : e($rx['notes'] ?? '') ?>">
                        <?= field_error($errors, 'rx_notes') ?>
                    </div>
                </div>
                <p class="field-hint">Use 0 for a Plano sphere. If the PD is not on the prescription, measure it when the customer collects, or leave it empty.</p>

                <div class="form-group">
                    <label class="check-label rx-confirm">
                        <input type="checkbox" name="confirm_read" value="1">
                        I have read these values from the file, and the prescription is recent and suitable for these lenses.
                    </label>
                    <?= field_error($errors, 'confirm_read') ?>
                </div>

                <button type="submit" class="btn btn-primary">Mark as Checked</button>
            </form>
            <p class="field-hint">
                Can't read it, or is it out of date? Call the customer<?= $rx['customer_contact'] ? ' on ' . e($rx['customer_contact']) : '' ?>
                and ask for a clearer copy, or invite them for an eye exam. Reception can cancel the order if needed.
            </p>
        <?php endif; ?>
    </section>
</div>

<?php
clear_old();
require __DIR__ . '/../layout/admin_footer.php';
?>
