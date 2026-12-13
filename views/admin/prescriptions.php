<?php
// Prescriptions to check: files customers uploaded when ordering glasses
// online. The lab cannot start those orders until each one is checked here.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/PrescriptionController.php';
require_staff(['Optometrist']);

$page = (new PrescriptionController())->getCheckPage();

$pageTitle = 'Prescriptions to Check';
require __DIR__ . '/../layout/admin_header.php';

// One table, used for both lists
$rxRows = function (array $rows, bool $waiting): void { ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Uploaded</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Order(s)</th>
                    <th scope="col">Customer's note</th>
                    <th scope="col"><span class="visually-hidden">Open</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $rx): ?>
                    <tr>
                        <td>
                            <?= e(date('d M Y, g:i a', strtotime($rx['created_at']))) ?>
                            <br><small class="muted">#<?= (int) $rx['prescription_id'] ?></small>
                        </td>
                        <td>
                            <?= $rx['customer_fname'] ? e($rx['customer_fname'] . ' ' . $rx['customer_lname']) : '<span class="muted">Account deleted</span>' ?>
                            <?php if ($rx['folder_no']): ?><br><small class="muted">Folder <?= e($rx['folder_no']) ?></small><?php endif; ?>
                        </td>
                        <td><?= $rx['invoices'] ? e($rx['invoices']) : '<span class="muted">-</span>' ?></td>
                        <td><?= e(mb_strimwidth($rx['notes'] ?? '', 0, 70, '…')) ?></td>
                        <td>
                            <a href="<?= url('views/admin/prescription_check.php?id=' . (int) $rx['prescription_id']) ?>"
                               class="btn <?= $waiting ? 'btn-primary' : 'btn-outline' ?> btn-small"><?= $waiting ? 'Check' : 'View' ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php };
?>

<p class="admin-intro">
    Customers upload a photo or PDF of their prescription when they order glasses online.
    Read each one, type in the values and mark it checked. Until then the lab cannot start the order.
</p>

<section class="admin-panel">
    <h2>Waiting to be checked (<?= count($page['waiting']) ?>)</h2>
    <?php if (empty($page['waiting'])): ?>
        <p class="admin-empty">Nothing to check. Well done!</p>
    <?php else: ?>
        <?php $rxRows($page['waiting'], true); ?>
    <?php endif; ?>
</section>

<section class="admin-panel">
    <h2>Checked recently</h2>
    <?php if (empty($page['checked'])): ?>
        <p class="admin-empty">No uploaded prescriptions have been checked yet.</p>
    <?php else: ?>
        <?php $rxRows($page['checked'], false); ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
