<?php
// admin/users.php - all accounts. The admin verifies landlords here and can disable accounts.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');

$roles = ['all' => 'All', 'tenant' => 'Tenants', 'landlord' => 'Landlords', 'admin' => 'Admins'];
$role = (string) ($_GET['role'] ?? 'all');
if (!isset($roles[$role])) {
    $role = 'all';
}

$sql = 'SELECT u.*, (SELECT COUNT(*) FROM rooms WHERE landlord_id = u.id) AS room_count FROM users u';
$params = [];
if ($role !== 'all') {
    $sql .= ' WHERE u.role = ?';
    $params[] = $role;
}
$users = db_all($sql . " ORDER BY (u.role = 'landlord' AND u.is_verified = 0) DESC, u.id DESC LIMIT 100", $params);

$pageTitle = 'Users';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Users</h1>
    <a class="btn btn-outline" href="<?= url('/admin/dashboard.php') ?>">&larr; Dashboard</a>
</div>
<div class="tabs">
    <?php foreach ($roles as $key => $label): ?>
        <a href="<?= url('/admin/users.php?role=' . $key) ?>" class="<?= $role === $key ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="card table-card">
    <table class="table">
        <thead><tr><th>Name</th><th>Contact</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td data-label="Name"><strong><?= e($u['name']) ?></strong>
                    <?php if ($u['role'] === 'landlord'): ?><br><span class="muted small"><?= (int) $u['room_count'] ?> room(s)</span><?php endif; ?></td>
                <td data-label="Contact"><?= e($u['email']) ?><br><span class="muted small"><?= e($u['phone']) ?></span></td>
                <td data-label="Role"><?= e($u['role']) ?></td>
                <td data-label="Status">
                    <?php if ($u['role'] === 'landlord'): ?>
                        <?= $u['is_verified'] ? '<span class="status status-ok">verified</span>' : '<span class="status status-warn">not verified</span>' ?>
                    <?php endif; ?>
                    <?= $u['is_active'] ? '' : '<span class="status status-bad">disabled</span>' ?>
                </td>
                <td data-label="Joined"><?= e(fmt_date($u['created_at'])) ?></td>
                <td class="row-actions">
                    <?php if ($u['role'] === 'landlord' && $u['id_document']): ?>
                        <a class="btn btn-outline btn-small" href="<?= url('/admin/document.php?user_id=' . (int) $u['id']) ?>" target="_blank" rel="noopener">View ID</a>
                    <?php endif; ?>
                    <?php if ($u['role'] === 'landlord'): ?>
                        <form method="post" action="<?= url('/admin/user_action.php') ?>" class="inline-form">
                            <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="action" value="<?= $u['is_verified'] ? 'unverify' : 'verify' ?>">
                            <button class="btn btn-small <?= $u['is_verified'] ? 'btn-ghost' : 'btn-primary' ?>" type="submit"><?= $u['is_verified'] ? 'Remove verification' : 'Verify' ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if ($u['role'] !== 'admin'): ?>
                        <form method="post" action="<?= url('/admin/user_action.php') ?>" class="inline-form"
                              data-confirm="<?= $u['is_active'] ? 'Disable this account? The user will not be able to log in.' : 'Enable this account again?' ?>">
                            <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="action" value="<?= $u['is_active'] ? 'disable' : 'enable' ?>">
                            <button class="btn btn-small btn-ghost" type="submit"><?= $u['is_active'] ? 'Disable' : 'Enable' ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
