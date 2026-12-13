<?php
// Debtors: every order that still has money owed, oldest first, with
// totals by how long the money has been owed. Each row links to
// Record Payment, which comes back here afterwards.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/AccountingController.php';
require_staff(['Receptionist', 'Accountant']);

$controller = new AccountingController();
$view       = $controller->getDebtorsView($_GET);

// Colour for each age group (the label is always shown too)
$groupBadge = [
    '0-30 days'    => 'badge-muted',
    '31-60 days'   => 'badge-warning',
    '61-90 days'   => 'badge-warning',
    'Over 90 days' => 'badge-danger',
];

$pageTitle = 'Debtors';
require __DIR__ . '/../layout/admin_header.php';
?>

<!-- Totals: everything owed, then the same amount split by age -->
<div class="stat-tiles">
    <div class="stat-tile">
        <p class="stat-label"><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span> Total owed</p>
        <p class="stat-value"><?= money($view['total']) ?></p>
        <p class="stat-note"><?= $view['count'] ?> order(s)<?= $view['q'] !== '' ? ' matching the search' : '' ?></p>
    </div>
    <?php foreach ($view['groups'] as $label => $amount): ?>
        <div class="stat-tile">
            <p class="stat-label">Owed for <?= e(strtolower($label)) ?></p>
            <p class="stat-value stat-value-small <?= $label === 'Over 90 days' && $amount > 0 ? 'text-danger' : '' ?>"><?= money($amount) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<div class="admin-toolbar">
    <form method="GET" action="" class="admin-filters">
        <label for="q" class="visually-hidden">Search debtors</label>
        <input type="search" id="q" name="q" value="<?= e($view['q']) ?>" placeholder="Name, phone, folder or invoice">
        <label for="sort">Sort</label>
        <select id="sort" name="sort">
            <option value="oldest" <?= $view['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
            <option value="largest" <?= $view['sort'] === 'largest' ? 'selected' : '' ?>>Largest first</option>
        </select>
        <button type="submit" class="btn btn-outline btn-small">Show</button>
        <?php if ($view['q'] !== '' || $view['sort'] !== 'oldest'): ?>
            <a href="<?= url('views/admin/debtors.php') ?>" class="admin-link-small">Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="admin-panel">
    <?php if (empty($view['debtors'])): ?>
        <p class="admin-empty">
            <?= $view['q'] !== '' ? 'Nobody matching "' . e($view['q']) . '" owes money.' : 'Nobody owes money. Every order is fully paid.' ?>
        </p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Customer</th>
                        <th scope="col">Order</th>
                        <th scope="col">Owed for</th>
                        <th scope="col">Last payment</th>
                        <th scope="col" class="num">Total</th>
                        <th scope="col" class="num">Balance</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($view['debtors'] as $d): ?>
                        <?php $group = AccountingController::ageGroup((int) $d['age_days']); ?>
                        <tr>
                            <td>
                                <strong><?= e($d['buyer_name']) ?></strong>
                                <?php if ($d['folder_no']): ?><br><small class="muted"><?= e($d['folder_no']) ?></small><?php endif; ?>
                                <?php if ($d['buyer_contact']): ?>
                                    <br><a href="tel:<?= e($d['buyer_contact']) ?>" class="admin-link-small">
                                        <span class="material-symbols-outlined icon-inline" aria-hidden="true">call</span><?= e($d['buyer_contact']) ?>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="nowrap"><?= e($d['invoice_no']) ?></span>
                                <br><small class="muted"><?= e(date('d M Y', strtotime($d['order_date']))) ?> &middot; <?= e($d['order_status']) ?></small>
                            </td>
                            <td>
                                <span class="badge <?= $groupBadge[$group] ?>"><?= (int) $d['age_days'] ?> day<?= (int) $d['age_days'] === 1 ? '' : 's' ?></span>
                            </td>
                            <td><?= $d['last_payment'] ? e(date('d M Y', strtotime($d['last_payment']))) : '<span class="muted">Nothing paid</span>' ?></td>
                            <td class="num"><?= money($d['order_total']) ?></td>
                            <td class="num">
                                <strong class="text-danger"><?= money($d['balance']) ?></strong>
                                <br><small class="muted"><?= money($d['amount_paid']) ?> paid</small>
                            </td>
                            <td class="admin-actions">
                                <a href="<?= url('views/admin/record_payment.php?order_id=' . (int) $d['order_id'] . '&from=debtors') ?>" class="btn btn-primary btn-small">Record Payment</a>
                                <a href="<?= url('actions/download_invoice_action.php?order=' . (int) $d['order_id']) ?>" target="_blank" rel="noopener"
                                   class="btn btn-outline btn-small" aria-label="Invoice PDF for <?= e($d['invoice_no']) ?>">
                                    <span class="material-symbols-outlined" aria-hidden="true">picture_as_pdf</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
