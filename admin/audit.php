<?php
// admin/audit.php - the latest important actions in the system (who did what, when, from which IP).
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');
$q = trim((string) ($_GET['q'] ?? ''));
$actionFilter = (string) ($_GET['a'] ?? '');

$actions = array_column(db_all('SELECT DISTINCT action FROM audit_logs ORDER BY action'), 'action');
if ($actionFilter !== '' && !in_array($actionFilter, $actions, true)) {
    $actionFilter = '';
}

$where = ['1 = 1'];
$params = [];
if ($actionFilter !== '') {
    $where[] = 'l.action = ?';
    $params[] = $actionFilter;
}
if ($q !== '') {
    $where[] = '(l.details LIKE ? OR u.name LIKE ? OR l.user_id = ? OR l.ip LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, ctype_digit(ltrim($q, '#')) ? (int) ltrim($q, '#') : 0, $like);
}
$logs = db_all('SELECT l.*, u.name, u.role FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id
                WHERE ' . implode(' AND ', $where) . ' ORDER BY l.id DESC LIMIT 200', $params);

$pageTitle = 'Audit log';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Audit log</h1>
    <a class="btn btn-outline" href="<?= url('/admin/dashboard.php') ?>"><?= btn_label('back', 'Dashboard') ?></a>
</div>
<p class="muted">The latest 200 matching actions. Logs cannot be edited or deleted from the website.</p>
<form method="get" class="filter-bar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search details, name, user ID or address">
    <select name="a" data-autosubmit-select aria-label="Action">
        <option value="">Any action</option>
        <?php foreach ($actions as $action): ?>
            <option value="<?= e($action) ?>" <?= $actionFilter === $action ? 'selected' : '' ?>><?= e($action) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-outline" type="submit"><?= btn_label('search', 'Search') ?></button>
</form>
<div class="card table-card">
    <table class="table">
        <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td data-label="When"><?= e(fmt_datetime($log['created_at'])) ?></td>
                <td data-label="Who"><?= $log['name'] ? e($log['name']) . ' <span class="muted small">#' . (int) $log['user_id'] . ' ' . e($log['role']) . '</span>' : '<span class="muted">system / guest</span>' ?></td>
                <td data-label="Action"><code><?= e($log['action']) ?></code></td>
                <td data-label="Details"><?= e($log['details']) ?></td>
                <td data-label="IP"><?= e($log['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$logs): ?><tr><td colspan="5" class="muted">Nothing matches.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
