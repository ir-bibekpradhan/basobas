<?php
// admin/dashboard.php - numbers and simple bar charts (drawn with HTML and CSS, no chart library).
require_once __DIR__ . '/../includes/init.php';

$user = require_role('admin');
auto_release_deposits();

// ----- Counters -----
$counts = [
    'tenants'   => (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'tenant'"),
    'landlords' => (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'landlord'"),
    'rooms'     => (int) db_value("SELECT COUNT(*) FROM rooms WHERE status = 'approved'"),
    'bookings'  => (int) db_value('SELECT COUNT(*) FROM bookings'),
];
$todo = [
    'pending_rooms'    => (int) db_value("SELECT COUNT(*) FROM rooms WHERE status = 'pending'"),
    'unverified'       => (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'landlord' AND is_verified = 0 AND is_active = 1"),
    'open_disputes'    => (int) db_value("SELECT COUNT(*) FROM bookings WHERE dispute_status = 'open'"),
    'open_flags'       => (int) db_value("SELECT COUNT(DISTINCT f.room_id) FROM fraud_flags f JOIN rooms r ON r.id = f.room_id WHERE f.resolved = 0 AND r.status <> 'deleted'"),
    'failed_logins'    => (int) db_value('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND created_at > ?', [date('Y-m-d H:i:s', time() - 86400)]),
];
$money = [
    'held'     => (int) db_value("SELECT COALESCE(SUM(deposit_amount), 0) FROM bookings WHERE deposit_status = 'held'"),
    'released' => (int) db_value("SELECT COALESCE(SUM(payout_amount), 0) FROM bookings WHERE deposit_status = 'released'"),
    'fees'     => (int) db_value("SELECT COALESCE(SUM(fee_amount), 0) FROM bookings WHERE deposit_status = 'released'"),
];

// ----- Chart data -----
$perArea = db_all("SELECT a.name, COUNT(r.id) AS total FROM areas a JOIN rooms r ON r.area_id = a.id AND r.status = 'approved'
                   GROUP BY a.id, a.name ORDER BY total DESC, a.name LIMIT 8");
$rentPerArea = db_all("SELECT a.name, ROUND(AVG(r.rent)) AS total FROM areas a JOIN rooms r ON r.area_id = a.id AND r.status = 'approved'
                       GROUP BY a.id, a.name ORDER BY total DESC LIMIT 8");
$bookingStatus = db_all('SELECT status AS name, COUNT(*) AS total FROM bookings GROUP BY status ORDER BY total DESC');
$mostSaved = db_all("SELECT r.id, r.title, COUNT(f.user_id) AS total FROM favourites f JOIN rooms r ON r.id = f.room_id
                     WHERE r.status = 'approved' GROUP BY r.id, r.title ORDER BY total DESC, r.id LIMIT 5");

// Draws a horizontal bar chart. $rows needs "name" and "total". $prefix is put before each number.
function bar_chart(array $rows, string $prefix = ''): void
{
    if (count($rows) === 0) {
        echo '<p class="muted">No data yet.</p>';
        return;
    }
    $max = max(array_column($rows, 'total'));
    echo '<ul class="bars">';
    foreach ($rows as $row) {
        $width = $max > 0 ? round($row['total'] / $max * 100) : 0;
        echo '<li><span class="bar-label">' . e($row['name']) . '</span>'
           . '<span class="bar-track"><span class="bar-fill" style="width:' . (int) $width . '%"></span></span>'
           . '<span class="bar-value">' . e($prefix . number_format((float) $row['total'])) . '</span></li>';
    }
    echo '</ul>';
}

$pageTitle = 'Admin dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Admin dashboard</h1>
    <div class="head-links">
        <a class="btn btn-outline" href="<?= url('/admin/listings.php') ?>">Rooms</a>
        <a class="btn btn-outline" href="<?= url('/admin/users.php') ?>">Users</a>
        <a class="btn btn-outline" href="<?= url('/admin/payments.php') ?>">Payments</a>
        <a class="btn btn-outline" href="<?= url('/admin/security.php') ?>">Login security</a>
        <a class="btn btn-outline" href="<?= url('/admin/audit.php') ?>">Audit log</a>
    </div>
</div>

<h2>Needs your attention</h2>
<div class="grid grid-5 stats">
    <a class="card stat <?= $todo['pending_rooms'] ? 'stat-alert' : '' ?>" href="<?= url('/admin/listings.php?status=pending') ?>">
        <span class="stat-icon"><?= icon('home', 22) ?></span><span class="stat-number"><?= $todo['pending_rooms'] ?></span><span class="muted">Rooms to approve</span></a>
    <a class="card stat <?= $todo['unverified'] ? 'stat-alert' : '' ?>" href="<?= url('/admin/users.php?role=landlord&s=landlord_unverified') ?>">
        <span class="stat-icon"><?= icon('shield', 22) ?></span><span class="stat-number"><?= $todo['unverified'] ?></span><span class="muted">Landlords to verify</span></a>
    <a class="card stat <?= $todo['open_flags'] ? 'stat-alert' : '' ?>" href="<?= url('/admin/listings.php?status=flagged') ?>">
        <span class="stat-icon"><?= icon('alert', 22) ?></span><span class="stat-number"><?= $todo['open_flags'] ?></span><span class="muted">Rooms with warnings</span></a>
    <a class="card stat <?= $todo['open_disputes'] ? 'stat-alert' : '' ?>" href="<?= url('/admin/payments.php') ?>">
        <span class="stat-icon"><?= icon('card', 22) ?></span><span class="stat-number"><?= $todo['open_disputes'] ?></span><span class="muted">Open disputes</span></a>
    <a class="card stat" href="<?= url('/admin/security.php') ?>">
        <span class="stat-icon"><?= icon('lock', 22) ?></span><span class="stat-number"><?= $todo['failed_logins'] ?></span><span class="muted">Failed logins (24 h)</span></a>
</div>
<h2>Overview</h2>
<div class="grid grid-4 stats">
    <div class="card stat"><span class="stat-number"><?= $counts['tenants'] ?></span><span class="muted">Tenants</span></div>
    <div class="card stat"><span class="stat-number"><?= $counts['landlords'] ?></span><span class="muted">Landlords</span></div>
    <div class="card stat"><span class="stat-number"><?= $counts['rooms'] ?></span><span class="muted">Rooms online</span></div>
    <div class="card stat"><span class="stat-number"><?= $counts['bookings'] ?></span><span class="muted">Visit bookings</span></div>
</div>
<div class="grid grid-3 stats">
    <div class="card stat"><span class="stat-number"><?= rs($money['held']) ?></span><span class="muted">Deposits held by Basobas</span></div>
    <div class="card stat"><span class="stat-number"><?= rs($money['released']) ?></span><span class="muted">Paid out to landlords</span></div>
    <div class="card stat"><span class="stat-number"><?= rs($money['fees']) ?></span><span class="muted">Service fees earned (<?= SERVICE_FEE_PERCENT ?>%)</span></div>
</div>

<div class="grid grid-3">
    <div class="card"><h3>Rooms per area</h3><?php bar_chart($perArea); ?></div>
    <div class="card"><h3>Average rent per area</h3><?php bar_chart($rentPerArea, 'Rs '); ?></div>
    <div class="card"><h3>Bookings by status</h3><?php bar_chart($bookingStatus); ?></div>
</div>

<div class="card">
    <h3>Most saved rooms</h3>
    <?php if (!$mostSaved): ?><p class="muted">No room has been saved yet.</p><?php endif; ?>
    <ul class="plain-list">
        <?php foreach ($mostSaved as $r): ?>
            <li><?= icon('heart', 15) ?> <a href="<?= url('/room.php?id=' . (int) $r['id']) ?>"><?= e($r['title']) ?></a> <span class="muted small">Room #<?= (int) $r['id'] ?> &middot; saved by <?= (int) $r['total'] ?></span></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
