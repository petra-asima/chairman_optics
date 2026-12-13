<?php
// Audit Trail (Admin only): every important action in the back office,
// newest first, with filters. Read-only: entries are never changed or deleted.
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/AuditController.php';
require_staff(['Admin']);

$controller = new AuditController();
$filters    = $controller->cleanFilters($_GET);
$result     = $controller->getPage($filters);

// The address of this page with some filters changed
$pageUrl = function (array $changes = []) use ($filters): string {
    $query = array_merge($filters, $changes);
    if (!isset($changes['page'])) {
        $query['page'] = 1;
    }
    $query['staff'] = $query['staff_id'];
    unset($query['staff_id']);
    $query = array_filter($query, fn($v, $k) => $k === 'page' ? $v > 1 : ($v !== '' && $v !== 0), ARRAY_FILTER_USE_BOTH);
    return url('views/admin/audit_log.php') . ($query ? '?' . http_build_query($query) : '');
};

$pageTitle = 'Audit Trail';
require __DIR__ . '/../layout/admin_header.php';
?>

<p class="admin-intro">
    Everything important done in the back office is recorded here: logins, changes to products, patients,
    orders, payments, expenses and staff accounts. Entries can never be edited or deleted.
</p>

<div class="stat-tiles">
    <div class="stat-tile">
        <p class="stat-label"><span class="material-symbols-outlined" aria-hidden="true">history</span> Entries found</p>
        <p class="stat-value"><?= number_format($result['total']) ?></p>
        <p class="stat-note"><?= e(date('j M Y', strtotime($filters['from']))) ?> to <?= e(date('j M Y', strtotime($filters['to']))) ?></p>
    </div>
    <div class="stat-tile">
        <p class="stat-label"><span class="material-symbols-outlined" aria-hidden="true">gpp_maybe</span> Failed or blocked logins</p>
        <p class="stat-value <?= $result['security'] > 0 ? 'text-danger' : '' ?>"><?= $result['security'] ?></p>
        <p class="stat-note">
            <?php if ($result['security'] > 0): ?>
                <a href="<?= e($pageUrl(['action' => 'SECURITY'])) ?>">Show only these</a>
            <?php else: ?>
                None in this period
            <?php endif; ?>
        </p>
    </div>
</div>

<!-- ---------- Filters ---------- -->
<form method="GET" action="" class="admin-panel audit-filters">
    <div class="form-group">
        <label for="from">From</label>
        <input type="date" id="from" name="from" value="<?= e($filters['from']) ?>" max="<?= date('Y-m-d') ?>">
    </div>
    <div class="form-group">
        <label for="to">To</label>
        <input type="date" id="to" name="to" value="<?= e($filters['to']) ?>" max="<?= date('Y-m-d') ?>">
    </div>
    <div class="form-group">
        <label for="staff">Staff member</label>
        <select id="staff" name="staff">
            <option value="0">Everyone</option>
            <?php foreach ($result['staff'] as $s): ?>
                <option value="<?= (int) $s['staff_id'] ?>" <?= $filters['staff_id'] === (int) $s['staff_id'] ? 'selected' : '' ?>>
                    <?= e($s['staff_fname'] . ' ' . $s['staff_lname'] . ' (' . $s['role_name'] . ')') ?>
                </option>
            <?php endforeach; ?>
            <option value="-1" <?= $filters['staff_id'] === -1 ? 'selected' : '' ?>>Unknown (e.g. failed logins)</option>
        </select>
    </div>
    <div class="form-group">
        <label for="action">Action</label>
        <select id="action" name="action">
            <option value="">All actions</option>
            <option value="SECURITY" <?= $filters['action'] === 'SECURITY' ? 'selected' : '' ?>>Failed or blocked logins</option>
            <?php foreach ($result['actions'] as $a): ?>
                <option value="<?= e($a) ?>" <?= $filters['action'] === $a ? 'selected' : '' ?>><?= e($a) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group audit-search">
        <label for="q">Search details or IP</label>
        <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="e.g. INV-2026, CO-2026-0001, rent">
    </div>
    <div class="audit-buttons">
        <button type="submit" class="btn btn-primary btn-small">Show</button>
        <a href="<?= url('views/admin/audit_log.php') ?>" class="admin-link-small">Reset</a>
    </div>
</form>

<!-- ---------- Entries ---------- -->
<div class="admin-panel">
    <?php if (empty($result['entries'])): ?>
        <p class="admin-empty">No entries match these filters.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">When</th>
                        <th scope="col">Who</th>
                        <th scope="col">Action</th>
                        <th scope="col">Details</th>
                        <th scope="col">IP address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($result['entries'] as $row): ?>
                        <?php $link = AuditController::recordLink($row['table_name'], $row['record_id']); ?>
                        <tr>
                            <td class="nowrap">
                                <?= e(date('d M Y', strtotime($row['created_at']))) ?>
                                <br><small class="muted"><?= e(date('g:i:s a', strtotime($row['created_at']))) ?></small>
                            </td>
                            <td>
                                <?php if ($row['staff_fname']): ?>
                                    <?= e($row['staff_fname'] . ' ' . $row['staff_lname']) ?>
                                    <br><small class="muted"><?= e($row['role_name']) ?></small>
                                <?php else: ?>
                                    <span class="muted">Unknown</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= AuditController::actionBadge($row['action']) ?>"><?= e($row['action']) ?></span></td>
                            <td>
                                <?= e($row['details']) ?>
                                <?php if ($link !== ''): ?>
                                    <br><a href="<?= url($link) ?>" class="admin-link-small">Open record &rarr;</a>
                                <?php endif; ?>
                            </td>
                            <td><small><?= e($row['ip_address'] ?? '') ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="admin-count">
            Showing <?= ($result['page'] - 1) * AuditController::PER_PAGE + 1 ?>
            to <?= min($result['page'] * AuditController::PER_PAGE, $result['total']) ?>
            of <?= number_format($result['total']) ?>
        </p>

        <?php if ($result['pages'] > 1): ?>
            <nav class="pagination" aria-label="Pages">
                <?php if ($result['page'] > 1): ?>
                    <a href="<?= e($pageUrl(['page' => $result['page'] - 1])) ?>" rel="prev">&larr; Newer</a>
                <?php endif; ?>
                <span class="current" aria-current="page"><?= $result['page'] ?> / <?= $result['pages'] ?></span>
                <?php if ($result['page'] < $result['pages']): ?>
                    <a href="<?= e($pageUrl(['page' => $result['page'] + 1])) ?>" rel="next">Older &rarr;</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
