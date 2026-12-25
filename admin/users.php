<?php
// admin/users.php - tenants and landlords. The admin verifies landlords here and can disable accounts.
// Admin accounts are listed under their own tab, so they do not clutter the normal list.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');

$roles = ['all' => 'Tenants and landlords', 'tenant' => 'Tenants', 'landlord' => 'Landlords', 'admin' => 'Admins'];
$role = (string) ($_GET['role'] ?? 'all');
if (!isset($roles[$role])) {
    $role = 'all';
}
$statuses = [
    ''                    => 'Any status',
    'active'              => 'Active',
    'disabled'            => 'Disabled',
    'email_unverified'    => 'Email not confirmed',
    'landlord_unverified' => 'Landlord not verified',
];
$status = (string) ($_GET['s'] ?? '');
if (!isset($statuses[$status])) {
    $status = '';
}
$sorts = ['attention' => 'Needs attention first', 'new' => 'Newest first', 'name' => 'Name A to Z', 'id' => 'ID (low to high)'];
$sort = (string) ($_GET['sort'] ?? 'attention');
if (!isset($sorts[$sort])) {
    $sort = 'attention';
}
$q = trim((string) ($_GET['q'] ?? ''));
$focus = get_int('user');                         // a notification opens ONE user with ?user=ID

$where = [];
$params = [];
if ($focus > 0) {
    $where[] = 'u.id = ?';
    $params[] = $focus;
} else {
    $where[] = $role === 'all' ? "u.role <> 'admin'" : 'u.role = ?';
    if ($role !== 'all') {
        $params[] = $role;
    }
    if ($status === 'active') {
        $where[] = 'u.is_active = 1';
    } elseif ($status === 'disabled') {
        $where[] = 'u.is_active = 0';
    } elseif ($status === 'email_unverified') {
        $where[] = 'u.email_verified = 0';
    } elseif ($status === 'landlord_unverified') {
        $where[] = "u.role = 'landlord' AND u.is_verified = 0";
    }
    if ($q !== '') {
        $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.id = ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, ctype_digit(ltrim($q, '#')) ? (int) ltrim($q, '#') : 0);
    }
}
$order = ['attention' => "(u.role = 'landlord' AND u.is_verified = 0 AND u.is_active = 1) DESC, u.id DESC",
          'new' => 'u.id DESC', 'name' => 'u.name ASC', 'id' => 'u.id ASC'][$sort];
$users = db_all('SELECT u.*, (SELECT COUNT(*) FROM rooms WHERE landlord_id = u.id AND status <> \'deleted\') AS room_count
                 FROM users u WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order . ' LIMIT 200', $params);

$pageTitle = 'Users';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Users</h1>
    <div class="head-links">
        <a class="btn btn-primary" href="<?= url('/admin/admin_new.php') ?>"><?= btn_label('plus', 'Add an admin') ?></a>
        <a class="btn btn-outline" href="<?= url('/admin/dashboard.php') ?>"><?= btn_label('back', 'Dashboard') ?></a>
    </div>
</div>

<?php if ($focus > 0): ?>
    <div class="alert alert-info focus-note">Showing one user (#<?= $focus ?>). <a href="<?= url('/admin/users.php') ?>">Show all users</a></div>
<?php else: ?>
    <div class="tabs">
        <?php foreach ($roles as $key => $label): ?>
            <a href="<?= url('/admin/users.php?role=' . $key) ?>" class="<?= $role === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <form method="get" class="filter-bar">
        <input type="hidden" name="role" value="<?= e($role) ?>">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, phone or ID">
        <select name="s" data-autosubmit-select aria-label="Status">
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="sort" data-autosubmit-select aria-label="Sort">
            <?php foreach ($sorts as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit"><?= btn_label('search', 'Search') ?></button>
    </form>
<?php endif; ?>

<div class="card table-card">
    <table class="table">
        <thead><tr><th>ID</th><th>Name</th><th>Contact</th><th>Role</th><th>Status</th><th>Joined</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td data-label="ID"><code>#<?= (int) $u['id'] ?></code></td>
                <td data-label="Name"><strong><?= e($u['name']) ?></strong>
                    <?php if ((int) $u['id'] === (int) $admin['id']): ?><span class="muted small">(you)</span><?php endif; ?>
                    <?php if ($u['role'] === 'landlord'): ?><br><span class="muted small"><?= (int) $u['room_count'] ?> room(s)</span><?php endif; ?></td>
                <td data-label="Contact"><?= e($u['email']) ?><br><span class="muted small"><?= e($u['phone']) ?></span></td>
                <td data-label="Role"><?= e(ucfirst($u['role'])) ?></td>
                <td data-label="Status" class="status-cell">
                    <?= $u['is_active'] ? '<span class="status status-ok">Active</span>' : '<span class="status status-bad">Disabled</span>' ?>
                    <?= $u['email_verified'] ? '' : '<span class="status status-warn">Email not confirmed</span>' ?>
                    <?php if ($u['role'] === 'landlord'): ?>
                        <?= $u['is_verified'] ? '<span class="status status-ok">Verified</span>' : '<span class="status status-warn">Not verified</span>' ?>
                        <?php if (!$u['is_verified'] && $u['verification_note']): ?><br><span class="muted small">Reason: <?= e($u['verification_note']) ?></span><?php endif; ?>
                    <?php endif; ?>
                </td>
                <td data-label="Joined"><?= e(fmt_date($u['created_at'])) ?></td>
                <td class="row-actions">
                    <?php if ($u['role'] === 'landlord' && $u['id_document']): ?>
                        <a class="btn btn-outline btn-small" href="<?= url('/admin/document.php?user_id=' . (int) $u['id']) ?>" target="_blank" rel="noopener"><?= btn_label('shield', 'View ID') ?></a>
                    <?php endif; ?>
                    <?php if ($u['role'] === 'landlord' && !$u['is_verified']): ?>
                        <form method="post" action="<?= url('/admin/user_action.php') ?>" class="inline-form">
                            <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>"><input type="hidden" name="action" value="verify">
                            <button class="btn btn-small btn-success" type="submit"><?= btn_label('check', 'Verify') ?></button>
                        </form>
                    <?php elseif ($u['role'] === 'landlord'): ?>
                        <details class="inline-details row-details">
                            <summary class="btn btn-small btn-warn"><?= btn_label('x', 'Remove verification') ?></summary>
                            <form method="post" action="<?= url('/admin/user_action.php') ?>">
                                <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>"><input type="hidden" name="action" value="unverify">
                                <div class="form-group">
                                    <label>Reason (the landlord will see it in the profile)</label>
                                    <input type="text" name="note" maxlength="255" required placeholder="e.g. The ID photo is not readable">
                                </div>
                                <button class="btn btn-small btn-danger" type="submit">Remove verification</button>
                            </form>
                        </details>
                    <?php endif; ?>
                    <?php if ((int) $u['id'] !== (int) $admin['id']): ?>
                        <form method="post" action="<?= url('/admin/user_action.php') ?>" class="inline-form"
                              data-confirm="<?= $u['is_active'] ? 'Disable this account? The user will not be able to log in.' : 'Enable this account again?' ?>">
                            <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <input type="hidden" name="action" value="<?= $u['is_active'] ? 'disable' : 'enable' ?>">
                            <button class="btn btn-small <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?>" type="submit">
                                <?= btn_label($u['is_active'] ? 'lock' : 'check', $u['is_active'] ? 'Disable' : 'Enable') ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (count($users) === 0): ?><tr><td colspan="7" class="muted">No users match.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
