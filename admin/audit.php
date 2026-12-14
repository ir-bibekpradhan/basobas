<?php
// admin/audit.php - the latest important actions in the system (who did what, when, from which IP).
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');
$logs = db_all('SELECT l.*, u.name, u.role FROM audit_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 200');

$pageTitle = 'Audit log';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Audit log</h1>
    <a class="btn btn-outline" href="<?= url('/admin/dashboard.php') ?>">&larr; Dashboard</a>
</div>
<p class="muted">The latest 200 actions. Logs cannot be edited or deleted from the website.</p>
<div class="card table-card">
    <table class="table">
        <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td data-label="When"><?= e(fmt_datetime($log['created_at'])) ?></td>
                <td data-label="Who"><?= $log['name'] ? e($log['name']) . ' <span class="muted small">(' . e($log['role']) . ')</span>' : '<span class="muted">system / guest</span>' ?></td>
                <td data-label="Action"><code><?= e($log['action']) ?></code></td>
                <td data-label="Details"><?= e($log['details']) ?></td>
                <td data-label="IP"><?= e($log['ip']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
