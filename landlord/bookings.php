<?php
// landlord/bookings.php - visit requests for the landlord's rooms. Approve, reject, complete, message.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('landlord');
auto_release_deposits();

$focus = get_int('booking');                       // a notification opens ONE booking with ?booking=ID
$filters = [
    'all'       => 'All',
    'pending'   => 'Needs your answer',
    'approved'  => 'Approved',
    'completed' => 'Completed',
    'closed'    => 'Cancelled / rejected',
];
$filter = (string) ($_GET['f'] ?? 'all');
if (!isset($filters[$filter])) {
    $filter = 'all';
}
$sorts = ['smart' => 'Needs attention first', 'soon' => 'Visit date: soonest', 'late' => 'Visit date: latest', 'new' => 'Newest request'];
$sort = (string) ($_GET['sort'] ?? 'smart');
if (!isset($sorts[$sort])) {
    $sort = 'smart';
}

$bookings = db_all("SELECT b.*, r.title, r.rent, t.name AS tenant_name, t.phone AS tenant_phone,
                           (SELECT COUNT(*) FROM messages WHERE booking_id = b.id) AS message_count
                    FROM bookings b
                    JOIN rooms r ON r.id = b.room_id
                    JOIN users t ON t.id = b.tenant_id
                    WHERE r.landlord_id = ?", [$user['id']]);

$counts = ['all' => count($bookings), 'pending' => 0, 'approved' => 0, 'completed' => 0, 'closed' => 0];
foreach ($bookings as $b) {
    $key = in_array($b['status'], ['rejected', 'cancelled'], true) ? 'closed' : $b['status'];
    $counts[$key] = ($counts[$key] ?? 0) + 1;
}

if ($focus > 0) {
    $bookings = array_values(array_filter($bookings, fn($b) => (int) $b['id'] === $focus));
} else {
    if ($filter !== 'all') {
        $bookings = array_values(array_filter($bookings, function ($b) use ($filter) {
            return $filter === 'closed' ? in_array($b['status'], ['rejected', 'cancelled'], true) : $b['status'] === $filter;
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
$now = date('Y-m-d H:i:s');

// A small form with one button, used for the actions below.
function action_form(int $bookingId, string $action, string $iconName, string $label, string $class, string $confirm = ''): void
{
    ?>
    <form method="post" action="<?= url('/landlord/booking_action.php') ?>"<?= $confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '' ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
        <input type="hidden" name="action" value="<?= e($action) ?>">
        <button type="submit" class="btn <?= e($class) ?>"><?= btn_label($iconName, $label) ?></button>
    </form>
    <?php
}

$pageTitle = 'Visit requests';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Visit requests</h1>
    <a class="btn btn-outline" href="<?= url('/landlord/dashboard.php') ?>"><?= btn_label('back', 'Dashboard') ?></a>
</div>

<?php if ($focus > 0): ?>
    <div class="alert alert-info focus-note">Showing one booking (#<?= $focus ?>).
        <a href="<?= url('/landlord/bookings.php') ?>">Show all visit requests</a></div>
<?php else: ?>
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

<?php if (count($bookings) === 0): ?>
    <div class="card empty-state"><p>No visit requests here.</p></div>
<?php endif; ?>

<?php foreach ($bookings as $b):
    $visitOver = $b['visit_end'] <= $now;
    $deposit = $b['deposit_amount'] > 0 ? (int) $b['deposit_amount'] : deposit_for_rent((int) $b['rent']);
    $fee = fee_for_deposit($deposit);
    ?>
    <div class="card booking status-border-<?= e($b['status']) ?>" id="booking-<?= (int) $b['id'] ?>">
        <div class="booking-head">
            <div>
                <h3><?= e($b['title']) ?> <small class="muted">Booking #<?= (int) $b['id'] ?></small></h3>
                <p class="muted small">Tenant: <strong><?= e($b['tenant_name']) ?></strong>
                    <?php if (in_array($b['status'], ['approved', 'completed'], true)): ?>
                        &middot; Phone: <?= e($b['tenant_phone']) ?>
                    <?php endif; ?></p>
            </div>
            <div><?= status_badge($b['status']) ?></div>
        </div>
        <div class="detail-grid">
            <div><span class="label">Visit</span><?= icon('calendar', 15) ?> <?= e(fmt_datetime($b['visit_start'])) ?></div>
            <div><span class="label">Move-in</span><?= e(fmt_date($b['move_in_date'])) ?></div>
            <div><span class="label">Monthly rent</span><?= rs($b['rent']) ?></div>
            <div><span class="label">Deposit</span>
                <?= $b['deposit_status'] === 'none' ? '<span class="muted">Set when you approve</span>' : rs($b['deposit_amount']) . ' ' . status_badge($b['deposit_status']) ?></div>
            <?php if ($b['dispute_status'] === 'open'): ?>
                <div><span class="label">Dispute</span><?= status_badge('open') ?> <small class="muted">The admin is reviewing it.</small></div>
            <?php endif; ?>
        </div>

        <?php if ($b['status'] === 'pending' && $b['deposit_status'] !== 'held'): ?>
            <div class="fee-box">
                <strong>If you approve:</strong> the tenant pays a deposit of <strong><?= rs($deposit) ?></strong> (<?= DEPOSIT_PERCENT ?>% of the monthly rent).
                Basobas keeps a platform fee of <strong><?= rs($fee) ?></strong> (<?= SERVICE_FEE_PERCENT ?>% of the deposit, paid by you, not by the tenant).
                After the visit you receive <strong><?= rs($deposit - $fee) ?></strong>.
            </div>
        <?php elseif (in_array($b['deposit_status'], ['held', 'released'], true)): ?>
            <div class="fee-box">
                Deposit <strong><?= rs($b['deposit_amount']) ?></strong>
                &minus; platform fee <strong><?= rs($b['deposit_status'] === 'released' ? $b['fee_amount'] : $fee) ?></strong>
                = you receive <strong><?= rs($b['deposit_status'] === 'released' ? $b['payout_amount'] : $deposit - $fee) ?></strong>
                <?= $b['deposit_status'] === 'held' ? '(after the visit)' : '(paid out)' ?>
            </div>
        <?php endif; ?>

        <div class="actions">
            <?php if ($b['status'] === 'pending' && !$visitOver) {
                action_form((int) $b['id'], 'approve', 'check', 'Approve visit', 'btn-success');
                action_form((int) $b['id'], 'reject', 'x', 'Reject', 'btn-danger', 'Reject this visit request?');
            } ?>
            <?php if ($b['status'] === 'approved' && $visitOver) {
                action_form((int) $b['id'], 'complete', 'check', 'Mark visit as completed', 'btn-success');
            } ?>
            <?php if (in_array($b['status'], ['approved', 'completed'], true) && $b['payment_method'] === 'pay_at_visit' && $b['deposit_status'] === 'unpaid') {
                action_form((int) $b['id'], 'mark_received', 'card', 'I received the deposit', 'btn-outline', 'Confirm that you received ' . rs($b['deposit_amount']) . ' from the tenant?');
            } ?>
            <?php if ($b['status'] === 'approved' && !$visitOver && $b['deposit_status'] === 'unpaid' && $b['payment_method'] !== 'pay_at_visit'): ?>
                <span class="muted small">Waiting for the tenant to pay the deposit.</span>
            <?php endif; ?>
            <a class="btn btn-outline" href="<?= url('/messages.php?booking_id=' . (int) $b['id']) ?>">
                <?= btn_label('message', 'Message' . ($b['message_count'] > 0 ? ' (' . $b['message_count'] . ')' : '')) ?></a>
        </div>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
