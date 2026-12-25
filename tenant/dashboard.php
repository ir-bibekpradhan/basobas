<?php
// tenant/dashboard.php - the tenant's visits, deposits and saved rooms.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');
auto_release_deposits();            // pays out deposits that are due (see includes/deposits.php)

$focus = get_int('booking');        // a notification opens ONE booking with ?booking=ID
$filters = [
    'all'       => 'All',
    'upcoming'  => 'Upcoming',
    'pending'   => 'Waiting for landlord',
    'approved'  => 'Approved',
    'completed' => 'Completed',
    'closed'    => 'Cancelled / rejected',
];
$filter = (string) ($_GET['f'] ?? 'all');
if (!isset($filters[$filter]) && $filter !== 'held') {
    $filter = 'all';
}
$sorts = ['smart' => 'Needs attention first', 'soon' => 'Visit date: soonest', 'late' => 'Visit date: latest', 'new' => 'Newest request'];
$sort = (string) ($_GET['sort'] ?? 'smart');
if (!isset($sorts[$sort])) {
    $sort = 'smart';
}
$now = date('Y-m-d H:i:s');

$bookings = db_all("SELECT b.*, r.title, r.rent, r.room_type, r.status AS room_status, a.name AS area_name, u.name AS landlord_name,
                           (SELECT filename FROM room_images WHERE room_id = r.id ORDER BY id LIMIT 1) AS cover,
                           (SELECT COUNT(*) FROM reviews WHERE booking_id = b.id) AS reviewed,
                           (SELECT COUNT(*) FROM messages WHERE booking_id = b.id) AS message_count
                    FROM bookings b
                    JOIN rooms r ON r.id = b.room_id
                    JOIN areas a ON a.id = r.area_id
                    JOIN users u ON u.id = r.landlord_id
                    WHERE b.tenant_id = ?", [$user['id']]);

$counts = ['all' => count($bookings), 'upcoming' => 0, 'pending' => 0, 'approved' => 0, 'completed' => 0, 'closed' => 0];
$heldTotal = 0;
foreach ($bookings as $b) {
    $key = in_array($b['status'], ['rejected', 'cancelled'], true) ? 'closed' : $b['status'];
    $counts[$key] = ($counts[$key] ?? 0) + 1;
    if (in_array($b['status'], ['pending', 'approved'], true) && $b['visit_start'] > $now) {
        $counts['upcoming']++;
    }
    if ($b['deposit_status'] === 'held') {
        $heldTotal += (int) $b['deposit_amount'];
    }
}

if ($focus > 0) {
    $bookings = array_values(array_filter($bookings, fn($b) => (int) $b['id'] === $focus));
} else {
    if ($filter !== 'all') {
        $bookings = array_values(array_filter($bookings, function ($b) use ($filter, $now) {
            if ($filter === 'closed') {
                return in_array($b['status'], ['rejected', 'cancelled'], true);
            }
            if ($filter === 'upcoming') {
                return in_array($b['status'], ['pending', 'approved'], true) && $b['visit_start'] > $now;
            }
            if ($filter === 'held') {
                return $b['deposit_status'] === 'held';
            }
            return $b['status'] === $filter;
        }));
    }
    if ($sort === 'smart') {
        $bookings = sort_bookings_smart($bookings);
    } else {
        usort($bookings, function ($a, $b) use ($sort) {
            if ($sort === 'new') {
                return $b['id'] <=> $a['id'];
            }
            return $sort === 'soon' ? strcmp($a['visit_start'], $b['visit_start']) : strcmp($b['visit_start'], $a['visit_start']);
        });
    }
}

$favourites = db_all(room_select_sql() . " JOIN favourites f ON f.room_id = r.id WHERE f.user_id = ? AND r.status = 'approved' " . public_room_sql() . " ORDER BY f.created_at DESC",
    [$user['id']]);
$hasPrefs = (bool) db_value('SELECT 1 FROM tenant_preferences WHERE user_id = ?', [$user['id']]);
$unread = (int) db_value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']]);

// A form with one button for the simple actions.
function tenant_action(int $bookingId, string $action, string $iconName, string $label, string $class, string $confirm = ''): void
{
    ?>
    <form method="post" action="<?= url('/tenant/booking_action.php') ?>"<?= $confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '' ?>>
        <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $bookingId ?>">
        <input type="hidden" name="action" value="<?= e($action) ?>">
        <button class="btn <?= e($class) ?>" type="submit"><?= btn_label($iconName, $label) ?></button>
    </form>
    <?php
}

$pageTitle = 'My dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Hello, <?= e(explode(' ', $user['name'])[0]) ?></h1>
        <p class="muted">Your visits, deposits and saved rooms in one place.</p>
    </div>
    <a class="btn btn-primary" href="<?= url('/search.php') ?>"><?= btn_label('search', 'Find rooms') ?></a>
</div>

<?php if (!$hasPrefs): ?>
    <div class="alert alert-info"><strong>Get ranked rooms:</strong> tell us your budget and your college or office.
        <a href="<?= url('/tenant/preferences.php') ?>">Set my preferences</a></div>
<?php endif; ?>

<div class="grid grid-4 stats">
    <a class="card stat" href="<?= url('/tenant/dashboard.php?f=upcoming') ?>">
        <span class="stat-icon"><?= icon('calendar', 22) ?></span><span class="stat-number"><?= $counts['upcoming'] ?></span><span class="muted">Upcoming visits</span></a>
    <a class="card stat" href="<?= url('/tenant/dashboard.php?f=held') ?>">
        <span class="stat-icon"><?= icon('card', 22) ?></span><span class="stat-number"><?= rs($heldTotal) ?></span><span class="muted">Deposits held for you</span></a>
    <a class="card stat" href="#saved">
        <span class="stat-icon"><?= icon('heart', 22) ?></span><span class="stat-number"><?= count($favourites) ?></span><span class="muted">Saved rooms</span></a>
    <a class="card stat <?= $unread ? 'stat-alert' : '' ?>" href="<?= url('/notifications.php?f=unread') ?>">
        <span class="stat-icon"><?= icon('bell', 22) ?></span><span class="stat-number"><?= $unread ?></span><span class="muted">Unread notifications</span></a>
</div>

<div class="section-head"><h2>My visits and deposits</h2></div>
<?php if ($focus > 0): ?>
    <div class="alert alert-info focus-note">Showing one booking (#<?= $focus ?>). <a href="<?= url('/tenant/dashboard.php') ?>">Show all my bookings</a></div>
<?php else: ?>
    <div class="toolbar">
        <?php filter_chips($filters + ($filter === 'held' ? ['held' => 'Deposit held'] : []), $filter, 'f', $counts); ?>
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

<?php if (count($bookings) === 0): ?>
    <div class="card empty-state">
        <div class="icon-circle"><?= icon('calendar', 28) ?></div>
        <p><?= $counts['all'] === 0 ? 'You have no visit requests yet.' : 'No bookings match this filter.' ?>
            <a href="<?= url('/search.php') ?>">Find a room</a> and request a visit.</p>
    </div>
<?php endif; ?>

<?php foreach ($bookings as $b):
    $visitOver = $b['visit_end'] <= $now;
    $isOpen = in_array($b['status'], ['pending', 'approved'], true);
    $canChange = $isOpen && $b['visit_start'] > $now;
    ?>
    <div class="card booking status-border-<?= e($b['status']) ?>" id="booking-<?= (int) $b['id'] ?>">
        <div class="booking-top">
            <a class="booking-thumb" href="<?= url('/room.php?id=' . (int) $b['room_id']) ?>">
                <?php if ($b['cover']): ?><img src="<?= url('/uploads/' . e($b['cover'])) ?>" alt="">
                <?php else: ?><span class="photo-placeholder mini type-<?= e($b['room_type']) ?>"></span><?php endif; ?>
            </a>
            <div class="booking-title">
                <h3><?php if ($b['room_status'] === 'deleted'): ?><?= e($b['title']) ?> <small class="muted">(room removed by the landlord)</small>
                    <?php else: ?><a href="<?= url('/room.php?id=' . (int) $b['room_id']) ?>"><?= e($b['title']) ?></a><?php endif; ?>
                    <small class="muted">Booking #<?= (int) $b['id'] ?></small></h3>
                <p class="muted small"><?= e($b['area_name']) ?> &middot; Landlord: <?= e($b['landlord_name']) ?> &middot; Monthly rent <?= rs($b['rent']) ?></p>
            </div>
            <div><?= status_badge($b['status']) ?></div>
        </div>
        <div class="detail-grid">
            <div><span class="label">Visit</span><?= icon('calendar', 15) ?> <?= e(fmt_datetime($b['visit_start'])) ?></div>
            <div><span class="label">Move-in</span><?= e(fmt_date($b['move_in_date'])) ?></div>
            <div><span class="label">Deposit (<?= DEPOSIT_PERCENT ?>% of monthly rent)</span>
                <?= $b['deposit_amount'] > 0 ? rs($b['deposit_amount']) . ' ' . status_badge($b['deposit_status']) : '<span class="muted">Set after approval</span>' ?></div>
            <?php if ($b['dispute_status'] !== 'none'): ?>
                <div><span class="label">Dispute</span><?= status_badge($b['dispute_status']) ?></div>
            <?php endif; ?>
        </div>

        <div class="actions">
            <?php if ($b['status'] === 'approved' && $b['deposit_status'] === 'unpaid' && $b['payment_method'] !== 'pay_at_visit' && !$visitOver): ?>
                <form method="post" action="<?= url('/tenant/pay.php') ?>">
                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                    <button class="btn btn-primary" type="submit"><?= btn_label('card', 'Pay ' . rs($b['deposit_amount']) . ' with eSewa') ?></button>
                </form>
                <?php tenant_action((int) $b['id'], 'pay_at_visit', 'user', 'I will pay at the visit', 'btn-outline'); ?>
            <?php endif; ?>

            <?php if ($b['status'] === 'approved' && $b['payment_method'] === 'pay_at_visit' && $b['deposit_status'] === 'unpaid'): ?>
                <span class="muted small">Pay <?= rs($b['deposit_amount']) ?> to the landlord at the visit. The landlord will confirm it.</span>
            <?php endif; ?>

            <?php if ($b['status'] === 'pending' && $b['deposit_status'] === 'held'): ?>
                <span class="muted small">Your deposit stays held while the landlord approves the new time.</span>
            <?php endif; ?>
            <?php if ($b['deposit_status'] === 'held' && !$visitOver && $b['status'] === 'approved'): ?>
                <span class="muted small">Your deposit is held safely by Basobas until after the visit.</span>
            <?php endif; ?>

            <?php if ($b['deposit_status'] === 'held' && $visitOver && $b['status'] === 'pending'): ?>
                <span class="muted small">The landlord did not approve the new time. Your deposit will be refunded automatically on
                    <?= e(fmt_datetime(date('Y-m-d H:i:s', strtotime($b['visit_end']) + AUTO_RELEASE_HOURS * 3600))) ?>.</span>
            <?php endif; ?>

            <?php if ($b['deposit_status'] === 'held' && $visitOver && in_array($b['status'], ['approved', 'completed'], true) && $b['dispute_status'] === 'none'): ?>
                <?php tenant_action((int) $b['id'], 'confirm_visit', 'check', 'Room was as described: release deposit', 'btn-success'); ?>
                <details class="inline-details">
                    <summary class="btn btn-warn"><?= btn_label('alert', 'Report a problem') ?></summary>
                    <form method="post" action="<?= url('/tenant/booking_action.php') ?>">
                        <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                        <input type="hidden" name="action" value="report_problem">
                        <div class="form-group">
                            <label>What was wrong?</label>
                            <textarea name="note" rows="3" maxlength="255" required></textarea>
                        </div>
                        <button class="btn btn-danger" type="submit"><?= btn_label('send', 'Send to admin') ?></button>
                    </form>
                </details>
                <span class="muted small">If you do nothing, the deposit is released on <?= e(fmt_datetime(date('Y-m-d H:i:s', strtotime($b['visit_end']) + AUTO_RELEASE_HOURS * 3600))) ?>.</span>
            <?php endif; ?>

            <?php if ($b['status'] === 'completed' && !$b['reviewed']): ?>
                <a class="btn btn-primary" href="<?= url('/tenant/review.php?booking_id=' . (int) $b['id']) ?>"><?= btn_label('edit', 'Write a review') ?></a>
            <?php endif; ?>

            <?php if ($canChange): ?>
                <details class="inline-details">
                    <summary class="btn btn-outline"><?= btn_label('refresh', 'Change time') ?></summary>
                    <form method="post" action="<?= url('/tenant/booking_action.php') ?>" class="form-row3">
                        <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                        <input type="hidden" name="action" value="reschedule">
                        <div class="form-group">
                            <label>New visit date</label>
                            <input type="date" name="visit_date" data-visit-date required value="<?= e(substr($b['visit_start'], 0, 10)) ?>"
                                   min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+' . VISIT_DAYS_AHEAD . ' days')) ?>">
                        </div>
                        <div class="form-group">
                            <label>Start time</label>
                            <select name="visit_time"><?= visit_time_options(substr($b['visit_start'], 11, 5)) ?></select>
                        </div>
                        <div class="form-group">
                            <label>Move-in date (on or after the visit)</label>
                            <input type="date" name="move_in_date" data-move-in required value="<?= e($b['move_in_date']) ?>" min="<?= e(substr($b['visit_start'], 0, 10)) ?>">
                        </div>
                        <p class="muted small">The landlord has to approve the new time.</p>
                        <button class="btn btn-primary" type="submit"><?= btn_label('check', 'Save new time') ?></button>
                    </form>
                </details>
            <?php endif; ?>

            <a class="btn btn-outline" href="<?= url('/messages.php?booking_id=' . (int) $b['id']) ?>">
                <?= btn_label('message', 'Message' . ($b['message_count'] > 0 ? ' (' . $b['message_count'] . ')' : '')) ?></a>

            <?php if ($canChange): ?>
                <?php tenant_action((int) $b['id'], 'cancel', 'x', 'Cancel visit', 'btn-danger',
                    'Cancel this visit?' . ($b['deposit_status'] === 'held' ? ' Your deposit will be refunded.' : '')); ?>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<div class="section-head" id="saved"><h2>Saved rooms</h2></div>
<?php if (count($favourites) === 0): ?>
    <div class="card empty-state"><p>Rooms you save will appear here. Look for the heart on a room page.</p></div>
<?php else: ?>
    <div class="grid grid-rooms">
        <?php foreach ($favourites as $room) { render_room_card($room); } ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
