<?php
// admin/listings.php - review rooms before they go public. The "Flagged" tab lists rooms with automatic warnings.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('admin');

$statuses = ['pending' => 'Waiting', 'flagged' => 'Flagged', 'approved' => 'Approved', 'rejected' => 'Rejected', 'rented' => 'Rented'];
$status = (string) ($_GET['status'] ?? 'pending');
if (!isset($statuses[$status])) {
    $status = 'pending';
}
$sorts = ['new' => 'Newest first', 'old' => 'Oldest first', 'rent_low' => 'Monthly rent: low to high', 'rent_high' => 'Monthly rent: high to low'];
$sort = (string) ($_GET['sort'] ?? 'new');
if (!isset($sorts[$sort])) {
    $sort = 'new';
}
$q = trim((string) ($_GET['q'] ?? ''));
$focus = get_int('room');                          // a notification opens ONE room with ?room=ID

// Tab counts. "Flagged" counts rooms (not deleted) that still have an open warning.
$tabCounts = ['pending' => 0, 'flagged' => 0, 'approved' => 0, 'rejected' => 0, 'rented' => 0];
foreach (db_all("SELECT status, COUNT(*) AS total FROM rooms WHERE status <> 'deleted' GROUP BY status") as $row) {
    $tabCounts[$row['status']] = (int) $row['total'];
}
$tabCounts['flagged'] = (int) db_value("SELECT COUNT(DISTINCT f.room_id) FROM fraud_flags f JOIN rooms r ON r.id = f.room_id
                                        WHERE f.resolved = 0 AND r.status <> 'deleted'");

$where = ["r.status <> 'deleted'"];
$params = [];
if ($focus > 0) {
    $where[] = 'r.id = ?';
    $params[] = $focus;
} else {
    if ($status === 'flagged') {
        $where[] = 'EXISTS (SELECT 1 FROM fraud_flags f WHERE f.room_id = r.id AND f.resolved = 0)';
    } else {
        $where[] = 'r.status = ?';
        $params[] = $status;
    }
    if ($q !== '') {
        $where[] = '(r.title LIKE ? OR u.name LIKE ? OR r.id = ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, ctype_digit(ltrim($q, '#')) ? (int) ltrim($q, '#') : 0);
    }
}
$order = ['new' => 'r.id DESC', 'old' => 'r.id ASC', 'rent_low' => 'r.rent ASC', 'rent_high' => 'r.rent DESC'][$sort];
$rooms = db_all('SELECT r.*, a.name AS area_name, u.name AS landlord_name, u.is_verified
                 FROM rooms r JOIN areas a ON a.id = r.area_id JOIN users u ON u.id = r.landlord_id
                 WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order . ' LIMIT 50', $params);

$pageTitle = 'Listings';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Listings</h1>
    <a class="btn btn-outline" href="<?= url('/admin/dashboard.php') ?>"><?= btn_label('back', 'Dashboard') ?></a>
</div>

<?php if ($focus > 0): ?>
    <div class="alert alert-info focus-note">Showing one room (#<?= $focus ?>). <a href="<?= url('/admin/listings.php') ?>">Show all listings</a></div>
<?php else: ?>
    <div class="tabs">
        <?php foreach ($statuses as $key => $label): ?>
            <a href="<?= url('/admin/listings.php?status=' . $key) ?>" class="<?= $status === $key ? 'active' : '' ?>">
                <?= e($label) ?> (<?= $tabCounts[$key] ?? 0 ?>)</a>
        <?php endforeach; ?>
    </div>
    <form method="get" class="filter-bar">
        <input type="hidden" name="status" value="<?= e($status) ?>">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, landlord or room ID">
        <select name="sort" data-autosubmit-select aria-label="Sort">
            <?php foreach ($sorts as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit"><?= btn_label('search', 'Search') ?></button>
    </form>
    <?php if ($status === 'flagged'): ?>
        <div class="alert alert-info">These rooms triggered an <strong>automatic check</strong> (same map point as another landlord, a price far below the area average,
            or a photo used by another landlord). A warning is <strong>not proof</strong> of fraud. Look at the room, then approve it, reject it,
            or press <em>Warnings checked</em> if everything is fine.</div>
    <?php endif; ?>
<?php endif; ?>

<?php if (count($rooms) === 0): ?>
    <div class="card empty-state"><p>No rooms in this list.</p></div>
<?php endif; ?>

<?php foreach ($rooms as $room):
    $flags = db_all('SELECT * FROM fraud_flags WHERE room_id = ? AND resolved = 0', [$room['id']]);
    $images = db_all('SELECT filename FROM room_images WHERE room_id = ? ORDER BY id LIMIT 5', [$room['id']]);
    ?>
    <div class="card booking" id="room-<?= (int) $room['id'] ?>">
        <div class="booking-head">
            <div>
                <h3><a href="<?= url('/room.php?id=' . (int) $room['id']) ?>"><?= e($room['title']) ?></a> <small class="muted">Room #<?= (int) $room['id'] ?></small></h3>
                <p class="muted small"><?= e($room['area_name']) ?> &middot; <?= e(room_type_label($room['room_type'])) ?> &middot; <?= rs($room['rent']) ?> per month
                    &middot; Landlord: <?= e($room['landlord_name']) ?> (#<?= (int) $room['landlord_id'] ?>) <?= $room['is_verified'] ? '(verified)' : '(NOT verified)' ?></p>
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
                <strong><?= icon('alert', 16) ?> Needs a look (automatic checks):</strong>
                <ul><?php foreach ($flags as $flag): ?><li><?= e($flag['reason']) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <div class="actions">
            <?php if (in_array($room['status'], ['pending', 'rejected'], true)): ?>
                <form method="post" action="<?= url('/admin/listing_action.php') ?>">
                    <?= csrf_field() ?><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="btn btn-success" type="submit"><?= btn_label('check', 'Approve') ?></button>
                </form>
            <?php endif; ?>
            <?php if (in_array($room['status'], ['pending', 'approved'], true)): ?>
                <details class="inline-details">
                    <summary class="btn btn-danger"><?= btn_label('x', 'Reject') ?></summary>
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
                    <button class="btn btn-outline" type="submit"><?= btn_label('check', 'Warnings checked, all fine') ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
