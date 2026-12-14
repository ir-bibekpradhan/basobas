<?php
// landlord/dashboard.php - the landlord's rooms, requests and earnings.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('landlord');
auto_release_deposits();

$rooms = db_all("SELECT r.*, a.name AS area_name,
                        (SELECT COUNT(*) FROM bookings WHERE room_id = r.id AND status = 'pending') AS pending_requests,
                        (SELECT filename FROM room_images WHERE room_id = r.id ORDER BY id LIMIT 1) AS cover
                 FROM rooms r JOIN areas a ON a.id = r.area_id
                 WHERE r.landlord_id = ? ORDER BY r.id DESC", [$user['id']]);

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
    <h1>Landlord dashboard</h1>
    <?php if ($user['is_verified']): ?>
        <a class="btn btn-primary" href="<?= url('/landlord/room_form.php') ?>">+ Add a room</a>
    <?php endif; ?>
</div>

<?php if (!$user['is_verified']): ?>
    <div class="alert alert-info"><strong>Waiting for verification.</strong> The admin is checking your ID document.
        You can add rooms after you are verified. This protects tenants from fake listings.</div>
<?php endif; ?>

<div class="grid grid-4 stats">
    <div class="card stat"><span class="stat-number"><?= count($rooms) ?></span><span class="muted">Rooms</span></div>
    <div class="card stat"><span class="stat-number"><?= $pendingRequests ?></span><span class="muted">Visit requests waiting</span></div>
    <div class="card stat"><span class="stat-number"><?= rs($onHold) ?></span><span class="muted">Deposits on hold</span></div>
    <div class="card stat"><span class="stat-number"><?= rs($earned) ?></span><span class="muted">Deposits received</span></div>
</div>

<div class="section-head">
    <h2>My rooms</h2>
    <a href="<?= url('/landlord/bookings.php') ?>">All visit requests &rarr;</a>
</div>

<?php if (count($rooms) === 0): ?>
    <div class="card empty-state"><p>You have not added any rooms yet.</p></div>
<?php else: ?>
    <div class="card table-card">
        <table class="table">
            <thead><tr><th>Room</th><th>Rent</th><th>Status</th><th>Requests</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rooms as $room): ?>
                <tr>
                    <td data-label="Room">
                        <a href="<?= url('/room.php?id=' . (int) $room['id']) ?>"><strong><?= e($room['title']) ?></strong></a><br>
                        <span class="muted small"><?= e($room['area_name']) ?> &middot; <?= e(room_type_label($room['room_type'])) ?></span>
                        <?php if ($room['status'] === 'rejected' && $room['admin_note']): ?>
                            <br><span class="small bad-text">Admin: <?= e($room['admin_note']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Rent"><?= rs($room['rent']) ?></td>
                    <td data-label="Status"><?= status_badge($room['status']) ?></td>
                    <td data-label="Requests"><?= (int) $room['pending_requests'] ?></td>
                    <td class="row-actions">
                        <a class="btn btn-outline btn-small" href="<?= url('/landlord/room_form.php?id=' . (int) $room['id']) ?>">Edit</a>
                        <?php if (in_array($room['status'], ['approved', 'rented'], true)): ?>
                            <form method="post" action="<?= url('/landlord/room_status.php') ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                                <input type="hidden" name="action" value="<?= $room['status'] === 'approved' ? 'mark_rented' : 'mark_available' ?>">
                                <button class="btn btn-ghost btn-small" type="submit"><?= $room['status'] === 'approved' ? 'Mark as rented' : 'Make available' ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
