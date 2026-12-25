<?php
// room.php - one room: photos, videos, details, map, reviews and the visit request form.
require_once __DIR__ . '/includes/init.php';

$user = current_user();
$id = get_int('id');
$room = db_one(room_select_sql() . " WHERE r.id = ? AND r.status <> 'deleted'", [$id]);

// Visitors can only see approved rooms of a verified landlord. The owner and the admin can see a room in any state.
$isOwner = $room && $user && $user['role'] === 'landlord' && (int) $user['id'] === (int) $room['landlord_id'];
$isAdmin = $user && $user['role'] === 'admin';
$landlord = $room ? db_one('SELECT name, phone, is_verified, is_active FROM users WHERE id = ?', [$room['landlord_id']]) : null;
$isPublic = $room && $room['status'] === 'approved' && $landlord && $landlord['is_verified'] && $landlord['is_active'];
if ($room === null || (!$isPublic && !$isOwner && !$isAdmin)) {
    abort(404, 'This room was not found or is not available.');
}

$images = db_all('SELECT filename FROM room_images WHERE room_id = ? ORDER BY id', [$id]);
$videos = db_all('SELECT filename FROM room_videos WHERE room_id = ? ORDER BY id', [$id]);
$reviews = db_all('SELECT rv.*, u.name FROM reviews rv JOIN users u ON u.id = rv.tenant_id WHERE rv.room_id = ? ORDER BY rv.id DESC', [$id]);

// The landlord's phone number is private. It is shown only after the landlord approves a visit.
$canSeePhone = $isOwner || $isAdmin;
$isFavourite = false;
$myBooking = null;
if ($user && $user['role'] === 'tenant') {
    $canSeePhone = (bool) db_value("SELECT id FROM bookings WHERE room_id = ? AND tenant_id = ? AND status IN ('approved','completed') LIMIT 1",
        [$id, $user['id']]);
    $isFavourite = (bool) db_value('SELECT 1 FROM favourites WHERE user_id = ? AND room_id = ?', [$user['id'], $id]);
    $myBooking = db_one('SELECT id, status FROM bookings WHERE room_id = ? AND tenant_id = ? ORDER BY id DESC LIMIT 1', [$id, $user['id']]);
}

// Time slots that are already taken (we show the time only, never who booked).
$busy = db_all("SELECT visit_start, visit_end FROM bookings
                WHERE room_id = ? AND status IN ('pending','approved') AND visit_end > ? ORDER BY visit_start LIMIT 10",
    [$id, date('Y-m-d H:i:s')]);

$pageTitle = $room['title'];
$useMap = true;
require __DIR__ . '/includes/header.php';
?>
<?php if ($room['status'] !== 'approved'): ?>
    <div class="alert alert-info">This room is <strong><?= e($room['status']) ?></strong> and is not visible to the public.
        <?php if (!empty($room['admin_note'])): ?>Admin note: <?= e($room['admin_note']) ?><?php endif; ?></div>
<?php elseif (!$isPublic): ?>
    <div class="alert alert-warn">This room is hidden from tenants because the landlord is not verified.</div>
<?php endif; ?>

<div class="room-layout">
    <div class="room-main">
        <div class="gallery">
            <?php if (count($images) > 0): ?>
                <img id="main-photo" class="gallery-main" src="<?= url('/uploads/' . e($images[0]['filename'])) ?>" alt="<?= e($room['title']) ?>">
                <?php if (count($images) > 1): ?>
                    <div class="gallery-thumbs">
                        <?php foreach ($images as $image): ?>
                            <img src="<?= url('/uploads/' . e($image['filename'])) ?>" alt="" data-thumb>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="photo-placeholder large type-<?= e($room['room_type']) ?>"><?= e(room_type_label($room['room_type'])) ?></div>
            <?php endif; ?>
        </div>

        <?php if ($videos): ?>
            <div class="card">
                <h3><?= icon('video', 20) ?> Video tour</h3>
                <div class="video-row">
                    <?php foreach ($videos as $video): ?>
                        <video controls preload="metadata" src="<?= url('/uploads/' . e($video['filename'])) ?>"></video>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="title-row">
                <div>
                    <h1><?= e($room['title']) ?></h1>
                    <p class="muted"><?= icon('pin', 16) ?> <?= e($room['address']) ?>, <?= e($room['area_name']) ?> &middot; Room #<?= (int) $room['id'] ?></p>
                </div>
                <div class="price-box"><?= rs($room['rent']) ?><small>rent per month</small></div>
            </div>
            <div class="tags">
                <span class="tag tag-strong"><?= e(room_type_label($room['room_type'])) ?></span>
                <?php if ($room['has_wifi']): ?><span class="tag">Wi-Fi</span><?php endif; ?>
                <?php if ($room['has_water']): ?><span class="tag">24h water</span><?php endif; ?>
                <?php if ($room['has_parking']): ?><span class="tag">Parking</span><?php endif; ?>
                <?php if ($room['has_bath']): ?><span class="tag">Attached bath</span><?php endif; ?>
            </div>
            <p class="rating"><?= render_stars($room['avg_rating'], (int) $room['review_count']) ?></p>
            <h3>About this room</h3>
            <p class="pre"><?= e($room['description']) ?></p>
        </div>

        <div class="card">
            <h3>Location</h3>
            <div id="room-map" class="map" data-lat="<?= e($room['latitude']) ?>" data-lng="<?= e($room['longitude']) ?>"
                 data-title="<?= e($room['title']) ?>"></div>
            <p class="muted small">The pin is placed by the landlord. Distance in search results is a straight line, not the road distance.</p>
        </div>

        <div class="card">
            <h3>Reviews</h3>
            <?php if (count($reviews) === 0): ?>
                <p class="muted">No reviews yet. Only tenants who completed a visit can review a room.</p>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="review">
                        <div><strong><?= e($review['name']) ?></strong>
                            <span class="star"><?= str_repeat('&#9733;', (int) $review['rating']) ?></span><span class="muted"><?= str_repeat('&#9733;', 5 - (int) $review['rating']) ?></span>
                            <small class="muted"> &middot; <?= e(fmt_date($review['created_at'])) ?></small></div>
                        <p><?= e($review['comment']) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <aside class="room-side">
        <div class="card sticky">
            <h3>Landlord</h3>
            <p><?= e($landlord['name']) ?>
                <?php if ($landlord['is_verified']): ?><span class="status status-ok"><?= icon('shield', 13) ?> ID verified</span><?php endif; ?></p>
            <p class="muted small">
                <?php if ($canSeePhone): ?>
                    Phone: <strong><?= e($landlord['phone']) ?></strong>
                <?php else: ?>
                    The phone number is shown after the landlord approves your visit.
                <?php endif; ?>
            </p>
            <hr>

            <?php if ($room['status'] !== 'approved' || !$isPublic): ?>
                <p class="muted">Booking is not open for this room.</p>
            <?php elseif ($user && $user['role'] === 'tenant'): ?>
                <form method="post" action="<?= url('/tenant/favourite.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="room_id" value="<?= (int) $id ?>">
                    <button type="submit" class="btn btn-outline btn-block <?= $isFavourite ? 'is-saved' : '' ?>">
                        <?= btn_label('heart', $isFavourite ? 'Saved (click to remove)' : 'Save this room') ?></button>
                </form>
                <?php if ($myBooking): ?>
                    <a class="btn btn-outline btn-block" href="<?= url('/messages.php?booking_id=' . (int) $myBooking['id']) ?>"><?= btn_label('message', 'Message the landlord') ?></a>
                <?php endif; ?>
                <h3>Request a visit</h3>
                <form method="post" action="<?= url('/tenant/book.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="room_id" value="<?= (int) $id ?>">
                    <div class="form-group">
                        <label for="visit_date">Visit date</label>
                        <input type="date" id="visit_date" name="visit_date" data-visit-date required
                               min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . VISIT_DAYS_AHEAD . ' days')) ?>">
                    </div>
                    <div class="form-group">
                        <label for="visit_time">Start time (<?= VISIT_MINUTES ?> minutes)</label>
                        <select id="visit_time" name="visit_time" required><?= visit_time_options() ?></select>
                    </div>
                    <div class="form-group">
                        <label for="move_in_date">Planned move-in date</label>
                        <input type="date" id="move_in_date" name="move_in_date" data-move-in required min="<?= date('Y-m-d') ?>">
                        <small class="muted">On or after the visit date.</small>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><?= btn_label('calendar', 'Send visit request') ?></button>
                </form>
                <?php if (count($busy) > 0): ?>
                    <p class="small"><strong>Already booked:</strong></p>
                    <ul class="small busy-list">
                        <?php foreach ($busy as $slot): ?>
                            <li><?= e(date('D d M, h:i A', strtotime($slot['visit_start']))) ?> - <?= e(date('h:i A', strtotime($slot['visit_end']))) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php elseif ($user): ?>
                <p class="muted">Only tenant accounts can request visits.</p>
            <?php else: ?>
                <a class="btn btn-primary btn-block" href="<?= url('/login.php') ?>">Log in to request a visit</a>
                <p class="muted center small">No account? <a href="<?= url('/register.php') ?>">Sign up free</a></p>
            <?php endif; ?>

            <?php if ($isOwner): ?>
                <a class="btn btn-outline btn-block" href="<?= url('/landlord/room_form.php?id=' . (int) $id) ?>"><?= btn_label('edit', 'Edit this room') ?></a>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <a class="btn btn-outline btn-block" href="<?= url('/admin/listings.php?room=' . (int) $id) ?>"><?= btn_label('shield', 'Open in admin listings') ?></a>
            <?php endif; ?>
        </div>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
