<?php
// Reports: profit and loss for one year, month by month (cash basis):
//   profit = money received - expenses
// A chart shows each month's profit or loss; the table below gives every
// figure (it is also the accessible version of the chart).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/AccountingController.php';
require_staff(['Accountant']);

$controller = new AccountingController();
$view       = $controller->getProfitLossView($_GET);
$t          = $view['totals'];
$max        = $view['chart_max'] > 0 ? $view['chart_max'] : 1; // avoid dividing by zero
$catMax     = !empty($view['categories']) ? max($view['categories']) : 1;

$pageTitle = 'Reports (P&L)';
require __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-toolbar">
    <form method="GET" action="" class="admin-filters">
        <label for="year">Year</label>
        <select id="year" name="year" onchange="this.form.submit()">
            <?php foreach ($view['years'] as $y): ?>
                <option value="<?= $y ?>" <?= $y === $view['year'] ? 'selected' : '' ?>><?= $y ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn-outline btn-small">Show</button></noscript>
    </form>
    <a href="<?= url('actions/export_report_action.php?year=' . $view['year']) ?>" class="btn btn-outline btn-small">
        <span class="material-symbols-outlined" aria-hidden="true">download</span> Download CSV (Excel)
    </a>
</div>

<!-- ---------- The year at a glance ---------- -->
<div class="stat-tiles">
    <div class="stat-tile">
        <p class="stat-label"><span class="material-symbols-outlined" aria-hidden="true">payments</span> Money received</p>
        <p class="stat-value"><?= money($t['received']) ?></p>
        <p class="stat-note">Sales invoiced: <?= money($t['sales']) ?></p>
    </div>
    <div class="stat-tile">
        <p class="stat-label"><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span> Expenses</p>
        <p class="stat-value"><?= money($t['expenses']) ?></p>
    </div>
    <div class="stat-tile">
        <p class="stat-label"><span class="material-symbols-outlined" aria-hidden="true">monitoring</span> <?= $t['profit'] >= 0 ? 'Profit' : 'Loss' ?> for <?= $view['year'] ?></p>
        <p class="stat-value <?= $t['profit'] < 0 ? 'text-loss' : '' ?>"><?= money(abs($t['profit'])) ?></p>
        <p class="stat-note"><?= $t['profit'] >= 0 ? 'Received more than was spent' : 'Spent more than was received' ?></p>
    </div>
    <div class="stat-tile">
        <p class="stat-label"><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span> Still owed today</p>
        <p class="stat-value"><?= money($view['still_owed']) ?></p>
        <p class="stat-note"><a href="<?= url('views/admin/debtors.php') ?>">See debtors</a></p>
    </div>
</div>

<!-- ---------- Profit or loss each month ---------- -->
<section class="admin-panel">
    <h2>Profit or loss each month, <?= $view['year'] ?></h2>
    <p class="field-hint chart-legend">
        <span class="legend-swatch legend-profit" aria-hidden="true"></span> Profit (above the line)
        <span class="legend-swatch legend-loss" aria-hidden="true"></span> Loss (below the line)
    </p>

    <div class="pl-chart" role="img" aria-label="Bar chart of profit or loss for each month of <?= $view['year'] ?>. The table below has the same figures.">
        <?php foreach ($view['months'] as $row): ?>
            <?php
            $height = round(abs($row['profit']) / $max * 100, 1); // % of half the chart
            $isLoss = $row['profit'] < 0;
            $tip    = $row['name'] . ': ' . ($isLoss ? 'loss of ' : 'profit of ') . money(abs($row['profit']))
                    . ' (received ' . money($row['received']) . ', spent ' . money($row['expenses']) . ')';
            ?>
            <div class="pl-month <?= $row['is_future'] ? 'pl-future' : '' ?>" title="<?= e($row['is_future'] ? $row['name'] . ': not started yet' : $tip) ?>">
                <div class="pl-half pl-up">
                    <?php if (!$isLoss && $row['profit'] > 0): ?>
                        <span class="pl-bar pl-bar-profit" style="height: <?= $height ?>%"></span>
                    <?php endif; ?>
                </div>
                <div class="pl-half pl-down">
                    <?php if ($isLoss): ?>
                        <span class="pl-bar pl-bar-loss" style="height: <?= $height ?>%"></span>
                    <?php endif; ?>
                </div>
                <span class="pl-label"><?= e($row['short']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- ---------- The figures ---------- -->
<section class="admin-panel">
    <h2>Month by month</h2>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Month</th>
                    <th scope="col" class="num">Sales invoiced</th>
                    <th scope="col" class="num">Money received</th>
                    <th scope="col" class="num">Expenses</th>
                    <th scope="col" class="num">Profit / Loss</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($view['months'] as $row): ?>
                    <tr class="<?= $row['is_future'] ? 'row-disabled' : '' ?>">
                        <th scope="row"><?= e($row['name']) ?></th>
                        <td class="num"><?= money($row['sales']) ?></td>
                        <td class="num"><?= money($row['received']) ?></td>
                        <td class="num"><?= money($row['expenses']) ?></td>
                        <td class="num">
                            <?php if ($row['profit'] < 0): ?>
                                <span class="text-loss">Loss <?= money(abs($row['profit'])) ?></span>
                            <?php else: ?>
                                <?= money($row['profit']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th scope="row">Total <?= $view['year'] ?></th>
                    <td class="num"><?= money($t['sales']) ?></td>
                    <td class="num"><?= money($t['received']) ?></td>
                    <td class="num"><?= money($t['expenses']) ?></td>
                    <td class="num">
                        <strong class="<?= $t['profit'] < 0 ? 'text-loss' : '' ?>">
                            <?= $t['profit'] < 0 ? 'Loss ' . money(abs($t['profit'])) : money($t['profit']) ?>
                        </strong>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
    <p class="field-hint">
        <strong>How profit is worked out:</strong> money actually received (cash, Mobile Money, card and online payments)
        minus expenses recorded for the same month. This is a cash-basis report. "Sales invoiced" is the value of
        orders placed; it is different from money received when customers pay deposits or still owe money.
    </p>
</section>

<!-- ---------- Where the money went ---------- -->
<section class="admin-panel">
    <h2>Expenses by category, <?= $view['year'] ?></h2>
    <?php if (empty($view['categories'])): ?>
        <p class="admin-empty">No expenses recorded for <?= $view['year'] ?>.</p>
    <?php else: ?>
        <ol class="rank-list">
            <?php foreach ($view['categories'] as $cat => $amount): ?>
                <li class="rank-row" title="<?= e($cat . ': ' . money($amount)) ?>">
                    <span class="rank-name"><?= e($cat) ?></span>
                    <span class="rank-track" aria-hidden="true">
                        <span class="rank-bar" style="width: <?= round($amount / $catMax * 100) ?>%"></span>
                    </span>
                    <span class="rank-figure"><?= money($amount) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
