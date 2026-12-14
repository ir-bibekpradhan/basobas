<?php
// tenant/dashboard.php - the tenant's bookings, deposits and saved rooms.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');
auto_release_deposits();            // pays out deposits that are due (see includes/deposits.php)

$bookings = db_all("SELECT b.*, r.title, r.rent, a.name AS area_name, u.name AS landlord_name,
                           (SELECT COUNT(*) FROM reviews WHERE booking_id = b.id) AS reviewed
                    FROM bookings b
                    JOIN rooms r ON r.id = b.room_id
                    JOIN areas a ON a.id = r.area_id
                    JOIN users u ON u.id = r.landlord_id
                    WHERE b.tenant_id = ? ORDER BY b.visit_start DESC", [$user['id']]);
$favourites = db_all(room_select_sql() . " JOIN favourites f ON f.room_id = r.id WHERE f.user_id = ? AND r.status = 'approved' ORDER BY r.id DESC",
    [$user['id']]);
$hasPrefs = (bool) db_value('SELECT 1 FROM tenant_preferences WHERE user_id = ?', [$user['id']]);
$now = date('Y-m-d H:i:s');

$pageTitle = 'My dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Hello, <?= e(explode(' ', $user['name'])[0]) ?></h1>
    <a class="btn btn-primary" href="<?= url('/search.php') ?>">Find rooms</a>
</div>

<?php if (!$hasPrefs): ?>
    <div class="alert alert-info"><strong>Get ranked rooms:</strong> tell us your budget and your college or office.
        <a href="<?= url('/tenant/preferences.php') ?>">Set my preferences</a></div>
<?php endif; ?>

<h2>My visits and deposits</h2>
<?php if (count($bookings) === 0): ?>
    <div class="card empty-state"><p>You have no visit requests yet. <a href="<?= url('/search.php') ?>">Find a room</a> and request a visit.</p></div>
<?php endif; ?>

<?php foreach ($bookings as $b):
    $visitOver = $b['visit_end'] <= $now;
    $isOpen = in_array($b['status'], ['pending', 'approved'], true);
    ?>
    <div class="card booking">
        <div class="booking-head">
            <div>
                <h3><a href="<?= url('/room.php?id=' . (int) $b['room_id']) ?>"><?= e($b['title']) ?></a></h3>
                <p class="muted small"><?= e($b['area_name']) ?> &middot; Landlord: <?= e($b['landlord_name']) ?> &middot; Rent <?= rs($b['rent']) ?></p>
            </div>
            <div><?= status_badge($b['status']) ?></div>
        </div>
        <div class="detail-grid">
            <div><span class="label">Visit</span><?= e(fmt_datetime($b['visit_start'])) ?></div>
            <div><span class="label">Move-in</span><?= e(fmt_date($b['move_in_date'])) ?></div>
            <div><span class="label">Deposit</span>
                <?= $b['deposit_amount'] > 0 ? rs($b['deposit_amount']) . ' ' . status_badge($b['deposit_status']) : '<span class="muted">After approval</span>' ?></div>
            <?php if ($b['dispute_status'] !== 'none'): ?>
                <div><span class="label">Dispute</span><?= status_badge($b['dispute_status']) ?></div>
            <?php endif; ?>
        </div>

        <div class="actions">
            <?php if ($b['status'] === 'approved' && $b['deposit_status'] === 'unpaid' && $b['payment_method'] !== 'pay_at_visit' && !$visitOver): ?>
                <form method="post" action="<?= url('/tenant/pay.php') ?>">
                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                    <button class="btn btn-primary" type="submit">Pay <?= rs($b['deposit_amount']) ?> with eSewa</button>
                </form>
                <form method="post" action="<?= url('/tenant/booking_action.php') ?>">
                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                    <input type="hidden" name="action" value="pay_at_visit">
                    <button class="btn btn-outline" type="submit">I will pay at the visit</button>
                </form>
            <?php endif; ?>

            <?php if ($b['status'] === 'approved' && $b['payment_method'] === 'pay_at_visit' && $b['deposit_status'] === 'unpaid'): ?>
                <span class="muted small">Pay <?= rs($b['deposit_amount']) ?> to the landlord at the visit. The landlord will confirm it.</span>
            <?php endif; ?>

            <?php if ($b['deposit_status'] === 'held' && !$visitOver): ?>
                <span class="muted small">Your deposit is held safely by Basobas until after the visit.</span>
            <?php endif; ?>

            <?php if ($b['deposit_status'] === 'held' && $visitOver && $b['dispute_status'] === 'none'): ?>
                <form method="post" action="<?= url('/tenant/booking_action.php') ?>">
                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                    <input type="hidden" name="action" value="confirm_visit">
                    <button class="btn btn-primary" type="submit">The room was as described. Release deposit</button>
                </form>
                <details class="inline-details">
                    <summary class="btn btn-outline">Report a problem</summary>
                    <form method="post" action="<?= url('/tenant/booking_action.php') ?>">
                        <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                        <input type="hidden" name="action" value="report_problem">
                        <div class="form-group">
                            <label>What was wrong?</label>
                            <textarea name="note" rows="3" maxlength="255" required></textarea>
                        </div>
                        <button class="btn btn-danger" type="submit">Send to admin</button>
                    </form>
                </details>
                <span class="muted small">If you do nothing, the deposit is released on <?= e(fmt_datetime(date('Y-m-d H:i:s', strtotime($b['visit_end']) + AUTO_RELEASE_HOURS * 3600))) ?>.</span>
            <?php endif; ?>

            <?php if ($b['status'] === 'completed' && !$b['reviewed']): ?>
                <a class="btn btn-primary" href="<?= url('/tenant/review.php?booking_id=' . (int) $b['id']) ?>">Write a review</a>
            <?php endif; ?>

            <?php if ($isOpen && $b['visit_start'] > $now): ?>
                <form method="post" action="<?= url('/tenant/booking_action.php') ?>" data-confirm="Cancel this visit?<?= $b['deposit_status'] === 'held' ? ' Your deposit will be refunded.' : '' ?>">
                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                    <input type="hidden" name="action" value="cancel">
                    <button class="btn btn-ghost" type="submit">Cancel</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<h2>Saved rooms</h2>
<?php if (count($favourites) === 0): ?>
    <div class="card empty-state"><p>Rooms you save will appear here.</p></div>
<?php else: ?>
    <div class="grid grid-rooms">
        <?php foreach ($favourites as $room) { render_room_card($room); } ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
