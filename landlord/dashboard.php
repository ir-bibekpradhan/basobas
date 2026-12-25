<?php
// landlord/dashboard.php - the landlord's rooms, requests and earnings.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('landlord');
auto_release_deposits();

$focus = get_int('room');                         // a notification opens ONE room with ?room=ID
$filters = ['all' => 'All', 'approved' => 'Live', 'pending' => 'Waiting for admin', 'rented' => 'Rented', 'rejected' => 'Rejected'];
$filter = (string) ($_GET['f'] ?? 'all');
if (!isset($filters[$filter])) {
    $filter = 'all';
}
$sorts = ['new' => 'Newest first', 'rent_low' => 'Rent: low to high', 'rent_high' => 'Rent: high to low', 'requests' => 'Most visit requests', 'saved' => 'Most saved'];
$sort = (string) ($_GET['sort'] ?? 'new');
if (!isset($sorts[$sort])) {
    $sort = 'new';
}

// Deleted rooms are hidden (they are kept in the database for the booking history).
$rooms = db_all("SELECT r.*, a.name AS area_name,
                        (SELECT COUNT(*) FROM bookings WHERE room_id = r.id AND status = 'pending') AS pending_requests,
                        (SELECT COUNT(*) FROM favourites WHERE room_id = r.id) AS saved_count,
                        (SELECT filename FROM room_images WHERE room_id = r.id ORDER BY id LIMIT 1) AS cover
                 FROM rooms r JOIN areas a ON a.id = r.area_id
                 WHERE r.landlord_id = ? AND r.status <> 'deleted'", [$user['id']]);

$counts = ['all' => count($rooms), 'approved' => 0, 'pending' => 0, 'rented' => 0, 'rejected' => 0];
foreach ($rooms as $room) {
    $counts[$room['status']] = ($counts[$room['status']] ?? 0) + 1;
}

if ($focus > 0) {
    $rooms = array_values(array_filter($rooms, fn($r) => (int) $r['id'] === $focus));
} else {
    if ($filter !== 'all') {
        $rooms = array_values(array_filter($rooms, fn($r) => $r['status'] === $filter));
    }
    usort($rooms, function ($a, $b) use ($sort) {
        switch ($sort) {
            case 'rent_low':  return $a['rent'] <=> $b['rent'];
            case 'rent_high': return $b['rent'] <=> $a['rent'];
            case 'requests':  return $b['pending_requests'] <=> $a['pending_requests'];
            case 'saved':     return $b['saved_count'] <=> $a['saved_count'];
            default:          return $b['id'] <=> $a['id'];
        }
    });
}

$waiting = db_all("SELECT b.id, b.visit_start, r.title, t.name AS tenant_name, r.rent
                   FROM bookings b JOIN rooms r ON r.id = b.room_id JOIN users t ON t.id = b.tenant_id
                   WHERE r.landlord_id = ? AND b.status = 'pending' AND b.visit_end > ?
                   ORDER BY b.visit_start LIMIT 5", [$user['id'], date('Y-m-d H:i:s')]);
$pendingRequests = (int) db_value("SELECT COUNT(*) FROM bookings b JOIN rooms r ON r.id = b.room_id
                                   WHERE r.landlord_id = ? AND b.status = 'pending'", [$user['id']]);
$earned = (int) db_value("SELECT COALESCE(SUM(b.payout_amount), 0) FROM bookings b JOIN rooms r ON r.id = b.room_id
                          WHERE r.landlord_id = ? AND b.deposit_status = 'released'", [$user['id']]);
$onHold = (int) db_value("SELECT COALESCE(SUM(b.deposit_amount), 0) FROM bookings b JOIN rooms r ON r.id = b.room_id
                          WHERE r.landlord_id = ? AND b.deposit_status = 'held'", [$user['id']]);

$pageTitle = 'Landlord dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Hello, <?= e(explode(' ', $user['name'])[0]) ?></h1>
        <p class="muted">Your rooms, visit requests and deposits.</p>
    </div>
    <?php if ($user['is_verified']): ?>
        <a class="btn btn-primary" href="<?= url('/landlord/room_form.php') ?>"><?= btn_label('plus', 'Add a room') ?></a>
    <?php endif; ?>
</div>

<?php if (!$user['is_verified']): ?>
    <div class="alert alert-warn verify-banner">
        <?= icon('alert', 20) ?>
        <div>
            <strong>Your account is not verified.</strong>
            <?php if (!empty($user['verification_note'])): ?>
                Reason from the admin: <em><?= e($user['verification_note']) ?></em>.
            <?php elseif (!empty($user['id_document'])): ?>
                The admin is checking your ID document.
            <?php else: ?>
                Please upload your ID document.
            <?php endif; ?>
            You cannot add rooms and your rooms are hidden from tenants until you are verified.
            <a href="<?= url('/profile.php') ?>">Open my profile</a>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid-4 stats">
    <a class="card stat" href="<?= url('/landlord/dashboard.php?f=approved') ?>">
        <span class="stat-icon"><?= icon('home', 22) ?></span><span class="stat-number"><?= $counts['approved'] ?></span><span class="muted">Live rooms</span></a>
    <a class="card stat <?= $pendingRequests ? 'stat-alert' : '' ?>" href="<?= url('/landlord/bookings.php?f=pending') ?>">
        <span class="stat-icon"><?= icon('calendar', 22) ?></span><span class="stat-number"><?= $pendingRequests ?></span><span class="muted">Visit requests to answer</span></a>
    <a class="card stat" href="<?= url('/landlord/bookings.php') ?>">
        <span class="stat-icon"><?= icon('card', 22) ?></span><span class="stat-number"><?= rs($onHold) ?></span><span class="muted">Deposits on hold</span></a>
    <a class="card stat" href="<?= url('/landlord/bookings.php?f=completed') ?>">
        <span class="stat-icon"><?= icon('check', 22) ?></span><span class="stat-number"><?= rs($earned) ?></span><span class="muted">Received (after <?= SERVICE_FEE_PERCENT ?>% fee)</span></a>
</div>

<?php if ($waiting): ?>
    <div class="section-head"><h2>Needs your answer</h2><a href="<?= url('/landlord/bookings.php?f=pending') ?>">See all requests &rarr;</a></div>
    <div class="card list-card">
        <?php foreach ($waiting as $w): ?>
            <a class="list-row" href="<?= url('/landlord/bookings.php?booking=' . (int) $w['id']) ?>">
                <span class="list-icon"><?= icon('calendar', 20) ?></span>
                <span class="list-main"><strong><?= e($w['tenant_name']) ?></strong> wants to visit <strong><?= e($w['title']) ?></strong>
                    <small class="muted"><?= e(fmt_datetime($w['visit_start'])) ?></small></span>
                <span class="btn btn-small btn-primary">Review</span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="section-head"><h2>My rooms</h2></div>
<?php if ($focus > 0): ?>
    <div class="alert alert-info focus-note">Showing one room. <a href="<?= url('/landlord/dashboard.php') ?>">Show all my rooms</a></div>
<?php elseif ($counts['all'] > 0): ?>
    <div class="toolbar">
        <?php filter_chips($filters, $filter, 'f', $counts); ?>
        <form method="get" class="sort-form">
            <?php if ($filter !== 'all'): ?><input type="hidden" name="f" value="<?= e($filter) ?>"><?php endif; ?>
            <label for="sort" class="sr-only">Sort</label>
            <select name="sort" id="sort" data-autosubmit-select>
                <?php foreach ($sorts as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
<?php endif; ?>

<?php if (count($rooms) === 0): ?>
    <div class="card empty-state">
        <div class="icon-circle"><?= icon('home', 28) ?></div>
        <p><?= $counts['all'] === 0 ? 'You have not added any rooms yet.' : 'No rooms match this filter.' ?></p>
    </div>
<?php else: ?>
    <div class="grid grid-rooms">
        <?php foreach ($rooms as $room): ?>
            <article class="room-card owner-card" id="room-<?= (int) $room['id'] ?>">
                <div class="room-photo">
                    <?php if ($room['cover']): ?><img src="<?= url('/uploads/' . e($room['cover'])) ?>" alt="">
                    <?php else: ?><div class="photo-placeholder type-<?= e($room['room_type']) ?>"><?= e(room_type_label($room['room_type'])) ?></div><?php endif; ?>
                    <span class="badge badge-type"><?= e(room_type_label($room['room_type'])) ?></span>
                </div>
                <div class="room-body">
                    <div class="owner-top">
                        <div class="room-price"><?= rs($room['rent']) ?><small> / month</small></div>
                        <?= status_badge($room['status']) ?>
                    </div>
                    <h3><a class="card-link" href="<?= url('/room.php?id=' . (int) $room['id']) ?>"><?= e($room['title']) ?></a></h3>
                    <p class="muted small"><?= e($room['area_name']) ?> &middot; Room #<?= (int) $room['id'] ?></p>
                    <p class="small owner-stats">
                        <span title="Visit requests waiting"><?= icon('calendar', 15) ?> <?= (int) $room['pending_requests'] ?></span>
                        <span title="Tenants who saved this room"><?= icon('heart', 15) ?> <?= (int) $room['saved_count'] ?></span>
                    </p>
                    <?php if ($room['status'] === 'rejected' && $room['admin_note']): ?>
                        <p class="small bad-text">Admin: <?= e($room['admin_note']) ?></p>
                    <?php endif; ?>
                    <?php if ($room['status'] === 'approved' && !$user['is_verified']): ?>
                        <p class="small bad-text">Hidden from tenants until you are verified.</p>
                    <?php endif; ?>
                    <div class="actions owner-actions">
                        <a class="btn btn-outline btn-small" href="<?= url('/landlord/room_form.php?id=' . (int) $room['id']) ?>"><?= btn_label('edit', 'Edit') ?></a>
                        <?php if (in_array($room['status'], ['approved', 'rented'], true)): ?>
                            <form method="post" action="<?= url('/landlord/room_status.php') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                                <input type="hidden" name="action" value="<?= $room['status'] === 'approved' ? 'mark_rented' : 'mark_available' ?>">
                                <button class="btn btn-small btn-outline" type="submit"><?= btn_label($room['status'] === 'approved' ? 'lock' : 'refresh', $room['status'] === 'approved' ? 'Mark rented' : 'Make available') ?></button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= url('/landlord/room_delete.php') ?>" data-confirm="Delete this room? It will disappear from search. This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                            <button class="btn btn-small btn-danger" type="submit"><?= btn_label('trash', 'Delete') ?></button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
