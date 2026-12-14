<?php
// admin/listings.php - review rooms before they go public, with fraud warnings.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('admin');

$statuses = ['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'rented' => 'Rented'];
$status = (string) ($_GET['status'] ?? 'pending');
if (!isset($statuses[$status])) {
    $status = 'pending';
}

$tabCounts = [];
foreach (db_all('SELECT status, COUNT(*) AS total FROM rooms GROUP BY status') as $row) {
    $tabCounts[$row['status']] = (int) $row['total'];
}

$rooms = db_all("SELECT r.*, a.name AS area_name, u.name AS landlord_name, u.is_verified
                 FROM rooms r JOIN areas a ON a.id = r.area_id JOIN users u ON u.id = r.landlord_id
                 WHERE r.status = ? ORDER BY r.id DESC LIMIT 50", [$status]);

$pageTitle = 'Listings';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Listings</h1>
    <a class="btn btn-outline" href="<?= url('/admin/dashboard.php') ?>">&larr; Dashboard</a>
</div>

<div class="tabs">
    <?php foreach ($statuses as $key => $label): ?>
        <a href="<?= url('/admin/listings.php?status=' . $key) ?>" class="<?= $status === $key ? 'active' : '' ?>">
            <?= e($label) ?> (<?= $tabCounts[$key] ?? 0 ?>)</a>
    <?php endforeach; ?>
</div>

<?php if (count($rooms) === 0): ?>
    <div class="card empty-state"><p>No rooms in this list.</p></div>
<?php endif; ?>

<?php foreach ($rooms as $room):
    $flags = db_all('SELECT * FROM fraud_flags WHERE room_id = ? AND resolved = 0', [$room['id']]);
    $images = db_all('SELECT filename FROM room_images WHERE room_id = ? ORDER BY id LIMIT 5', [$room['id']]);
    ?>
    <div class="card booking">
        <div class="booking-head">
            <div>
                <h3><a href="<?= url('/room.php?id=' . (int) $room['id']) ?>"><?= e($room['title']) ?></a></h3>
                <p class="muted small"><?= e($room['area_name']) ?> &middot; <?= e(room_type_label($room['room_type'])) ?> &middot; <?= rs($room['rent']) ?> / month
                    &middot; Landlord: <?= e($room['landlord_name']) ?> <?= $room['is_verified'] ? '(verified)' : '(NOT verified)' ?></p>
            </div>
            <div><?= status_badge($room['status']) ?></div>
        </div>
        <p class="pre small"><?= e(mb_strimwidth($room['description'], 0, 300, '...')) ?></p>
        <?php if ($images): ?>
            <div class="thumb-row">
                <?php foreach ($images as $image): ?><img class="thumb" src="<?= url('/uploads/' . e($image['filename'])) ?>" alt=""><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($flags): ?>
            <div class="alert alert-warn">
                <strong>Fraud warnings:</strong>
                <ul><?php foreach ($flags as $flag): ?><li><?= e($flag['reason']) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <div class="actions">
            <?php if (in_array($room['status'], ['pending', 'rejected'], true)): ?>
                <form method="post" action="<?= url('/admin/listing_action.php') ?>">
                    <?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="btn btn-primary" type="submit">Approve</button>
                </form>
            <?php endif; ?>
            <?php if (in_array($room['status'], ['pending', 'approved'], true)): ?>
                <details class="inline-details">
                    <summary class="btn btn-outline">Reject</summary>
                    <form method="post" action="<?= url('/admin/listing_action.php') ?>">
                        <?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <div class="form-group">
                            <label>Reason (the landlord will see it)</label>
                            <input type="text" name="note" maxlength="255" required>
                        </div>
                        <button class="btn btn-danger" type="submit">Reject room</button>
                    </form>
                </details>
            <?php endif; ?>
            <?php if ($flags): ?>
                <form method="post" action="<?= url('/admin/listing_action.php') ?>">
                    <?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                    <input type="hidden" name="action" value="resolve_flags">
                    <button class="btn btn-ghost" type="submit">Warnings checked, ignore</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
