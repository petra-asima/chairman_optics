<?php
// Expenses: record what the business spends, and see one month at a time
// with a total for each category. Used by Reports for profit and loss.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/AccountingController.php';
require_staff(['Accountant']);

$controller = new AccountingController();
$view       = $controller->getExpensesView($_GET);
$errors     = get_form_errors();
$old        = $_SESSION['old'] ?? [];

$monthName = date('F Y', strtotime($view['from']));
$prevMonth = date('Y-m', strtotime($view['from'] . ' -1 month'));
$nextMonth = date('Y-m', strtotime($view['from'] . ' +1 month'));
$monthUrl  = fn(string $m): string => url('views/admin/expenses.php?month=' . $m);

$pageTitle = 'Expenses';
require __DIR__ . '/../layout/admin_header.php';
?>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<div class="admin-split">

    <!-- ---------- Record an expense ---------- -->
    <section class="admin-panel">
        <h2>Record an expense</h2>
        <form action="<?= url('actions/add_expense_action.php') ?>" method="POST" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="expense_date">Date <span class="required">*</span></label>
                <input type="date" id="expense_date" name="expense_date" value="<?= e($old['expense_date'] ?? date('Y-m-d')) ?>"
                       max="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d', strtotime('-1 year')) ?>" required>
                <?= field_error($errors, 'expense_date') ?>
            </div>
            <div class="form-group">
                <label for="expense_category">Category <span class="required">*</span></label>
                <select id="expense_category" name="expense_category" required>
                    <option value="">-- Select category --</option>
                    <?php foreach (AccountingController::expenseCategories() as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= ($old['expense_category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'expense_category') ?>
            </div>
            <div class="form-group">
                <label for="description">Description <span class="required">*</span></label>
                <input type="text" id="description" name="description" maxlength="255"
                       value="<?= e($old['description'] ?? '') ?>" placeholder='e.g. "ECG bill for March"' required>
                <?= field_error($errors, 'description') ?>
            </div>
            <div class="form-group">
                <label for="amount">Amount (GH₵) <span class="required">*</span></label>
                <input type="text" id="amount" name="amount" inputmode="decimal" value="<?= e($old['amount'] ?? '') ?>" required>
                <?= field_error($errors, 'amount') ?>
            </div>
            <div class="form-group">
                <label for="receipt">Receipt scan (optional)</label>
                <input type="file" id="receipt" name="receipt" accept="application/pdf,image/jpeg,image/png">
                <p class="field-hint">PDF, JPG or PNG, under 5 MB.</p>
                <?= field_error($errors, 'receipt') ?>
            </div>
            <button type="submit" class="btn btn-primary btn-small">
                <span class="material-symbols-outlined" aria-hidden="true">add</span> Save Expense
            </button>
        </form>
    </section>

    <!-- ---------- One month of expenses ---------- -->
    <section>
        <div class="admin-toolbar">
            <div class="day-nav">
                <a href="<?= $monthUrl($prevMonth) ?>" class="btn btn-outline btn-small" aria-label="Previous month">
                    <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
                </a>
                <h2 class="month-title"><?= e($monthName) ?></h2>
                <a href="<?= $monthUrl($nextMonth) ?>" class="btn btn-outline btn-small" aria-label="Next month">
                    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
                </a>
                <?php if ($view['month'] !== date('Y-m')): ?>
                    <a href="<?= url('views/admin/expenses.php') ?>" class="admin-link-small">This month</a>
                <?php endif; ?>
            </div>
            <form method="GET" action="" class="admin-filters">
                <input type="hidden" name="month" value="<?= e($view['month']) ?>">
                <label for="category" class="visually-hidden">Category</label>
                <select id="category" name="category" onchange="this.form.submit()">
                    <option value="">All categories</option>
                    <?php foreach (AccountingController::expenseCategories() as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $view['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button type="submit" class="btn btn-outline btn-small">Show</button></noscript>
            </form>
        </div>

        <div class="admin-panel">
            <p class="expense-total">
                Spent in <?= e($monthName) ?>: <strong><?= money($view['total']) ?></strong>
            </p>
            <?php if (!empty($view['totals'])): ?>
                <ul class="category-totals">
                    <?php foreach ($view['totals'] as $cat => $amount): ?>
                        <li>
                            <span><?= e($cat) ?></span>
                            <span><?= money($amount) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="admin-panel">
            <?php if (empty($view['expenses'])): ?>
                <p class="admin-empty">No expenses<?= $view['category'] !== '' ? ' in ' . e($view['category']) : '' ?> recorded for <?= e($monthName) ?>.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Description</th>
                                <th scope="col">Category</th>
                                <th scope="col" class="num">Amount</th>
                                <th scope="col"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($view['expenses'] as $x): ?>
                                <tr>
                                    <td class="nowrap"><?= e(date('d M', strtotime($x['expense_date']))) ?></td>
                                    <td>
                                        <?= e($x['description']) ?>
                                        <?php if ($x['recorded_by_name']): ?><br><small class="muted">by <?= e($x['recorded_by_name']) ?></small><?php endif; ?>
                                    </td>
                                    <td><?= e($x['expense_category']) ?></td>
                                    <td class="num"><?= money($x['amount']) ?></td>
                                    <td class="admin-actions">
                                        <?php if ($x['receipt_file']): ?>
                                            <a href="<?= url('actions/download_expense_receipt_action.php?id=' . (int) $x['expense_id']) ?>" target="_blank" rel="noopener"
                                               class="btn btn-outline btn-small" aria-label="Receipt for <?= e($x['description']) ?>">
                                                <span class="material-symbols-outlined" aria-hidden="true">receipt</span>
                                            </a>
                                        <?php endif; ?>
                                        <form action="<?= url('actions/delete_expense_action.php') ?>" method="POST"
                                              data-confirm="Delete the expense &quot;<?= e($x['description']) ?>&quot; (<?= e(money($x['amount'])) ?>)? It will be recorded in the audit trail.">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="expense_id" value="<?= (int) $x['expense_id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php
clear_old();
require __DIR__ . '/../layout/admin_footer.php';
?>
