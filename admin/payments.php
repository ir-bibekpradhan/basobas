<?php
// admin/payments.php - deposits held by Basobas, disputes to solve, and the payment history. IDs are shown everywhere.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');
auto_release_deposits();

$focus = get_int('booking');                       // a notification opens ONE booking with ?booking=ID
$q = trim((string) ($_GET['q'] ?? ''));
$states = ['' => 'Any deposit status', 'held' => 'Held', 'released' => 'Released', 'refunded' => 'Refunded', 'paid_direct' => 'Paid at visit', 'unpaid' => 'Unpaid'];
$state = (string) ($_GET['s'] ?? '');
if (!isset($states[$state])) {
    $state = '';
}

$base = 'SELECT b.*, r.title, t.name AS tenant_name, l.name AS landlord_name, r.landlord_id
         FROM bookings b JOIN rooms r ON r.id = b.room_id
         JOIN users t ON t.id = b.tenant_id JOIN users l ON l.id = r.landlord_id ';

$disputes = db_all($base . "WHERE b.dispute_status = 'open'" . ($focus > 0 ? ' AND b.id = ' . $focus : '') . ' ORDER BY b.id');

$where = ["b.deposit_status IN ('held','released','refunded','paid_direct','unpaid')", "b.deposit_amount > 0"];
$params = [];
if ($focus > 0) {
    $where[] = 'b.id = ?';
    $params[] = $focus;
} else {
    if ($state !== '') {
        $where[] = 'b.deposit_status = ?';
        $params[] = $state;
    }
    if ($q !== '') {
        $where[] = '(r.title LIKE ? OR t.name LIKE ? OR l.name LIKE ? OR b.id = ? OR b.room_id = ?)';
        $like = '%' . $q . '%';
        $num = ctype_digit(ltrim($q, '#')) ? (int) ltrim($q, '#') : 0;
        array_push($params, $like, $like, $like, $num, $num);
    }
}
$deposits = db_all($base . 'WHERE ' . implode(' AND ', $where) . ' ORDER BY b.id DESC LIMIT 60', $params);

$payWhere = $focus > 0 ? 'WHERE p.booking_id = ' . $focus : '';
$payments = db_all('SELECT p.*, t.name AS tenant_name, b.tenant_id FROM payments p
                    JOIN bookings b ON b.id = p.booking_id JOIN users t ON t.id = b.tenant_id ' . $payWhere . '
                    ORDER BY p.id DESC LIMIT 40');

$pageTitle = 'Payments';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Payments and deposits</h1>
    <a class="btn btn-outline" href="<?= url('/admin/dashboard.php') ?>"><?= btn_label('back', 'Dashboard') ?></a>
</div>
<div class="alert alert-info">Test mode: payouts and refunds are only recorded here. No real money moves.
    The platform fee is <?= SERVICE_FEE_PERCENT ?>% of the deposit and is paid by the landlord (taken from the payout).</div>

<?php if ($focus > 0): ?>
    <div class="alert alert-info focus-note">Showing booking #<?= $focus ?> only. <a href="<?= url('/admin/payments.php') ?>">Show everything</a></div>
<?php else: ?>
    <form method="get" class="filter-bar">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search booking ID, room ID, room, tenant or landlord">
        <select name="s" data-autosubmit-select aria-label="Deposit status">
            <?php foreach ($states as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $state === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit"><?= btn_label('search', 'Search') ?></button>
    </form>
<?php endif; ?>

<h2>Open disputes</h2>
<?php if (count($disputes) === 0): ?>
    <div class="card empty-state"><p>No open disputes.</p></div>
<?php endif; ?>
<?php foreach ($disputes as $b): ?>
    <div class="card booking status-border-cancelled">
        <div class="booking-head">
            <div><h3><?= e($b['title']) ?> <small class="muted">Booking #<?= (int) $b['id'] ?> &middot; Room #<?= (int) $b['room_id'] ?></small></h3>
                <p class="muted small">Tenant: <?= e($b['tenant_name']) ?> (#<?= (int) $b['tenant_id'] ?>) &middot; Landlord: <?= e($b['landlord_name']) ?> (#<?= (int) $b['landlord_id'] ?>)
                    &middot; Deposit <?= rs($b['deposit_amount']) ?> (<?= e($b['deposit_status']) ?>)</p></div>
            <div><?= status_badge('open') ?></div>
        </div>
        <p><strong>Tenant says:</strong> <?= e($b['dispute_note']) ?></p>
        <div class="actions">
            <form method="post" action="<?= url('/admin/payment_action.php') ?>" data-confirm="Refund the deposit to the tenant?">
                <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <input type="hidden" name="action" value="refund">
                <button class="btn btn-primary" type="submit"><?= btn_label('refresh', 'Refund tenant') ?></button>
            </form>
            <form method="post" action="<?= url('/admin/payment_action.php') ?>" data-confirm="Release the deposit to the landlord?">
                <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <input type="hidden" name="action" value="release">
                <button class="btn btn-outline" type="submit"><?= btn_label('check', 'Release to landlord') ?></button>
            </form>
            <a class="btn btn-outline" href="<?= url('/messages.php?booking_id=' . (int) $b['id']) ?>"><?= btn_label('message', 'Read messages') ?></a>
        </div>
    </div>
<?php endforeach; ?>

<h2>Deposits</h2>
<div class="card table-card">
    <table class="table">
        <thead><tr><th>Booking</th><th>Room</th><th>Tenant</th><th>Landlord</th><th>Deposit</th><th>Fee (landlord pays)</th><th>Landlord gets</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($deposits as $b):
            $released = $b['deposit_status'] === 'released';
            $previewFee = fee_for_deposit((int) $b['deposit_amount']);
            ?>
            <tr>
                <td data-label="Booking"><code>#<?= (int) $b['id'] ?></code></td>
                <td data-label="Room"><?= e($b['title']) ?><br><span class="muted small">Room #<?= (int) $b['room_id'] ?> &middot; Visit <?= e(fmt_date($b['visit_start'])) ?></span></td>
                <td data-label="Tenant"><?= e($b['tenant_name']) ?> <span class="muted small">#<?= (int) $b['tenant_id'] ?></span></td>
                <td data-label="Landlord"><?= e($b['landlord_name']) ?> <span class="muted small">#<?= (int) $b['landlord_id'] ?></span></td>
                <td data-label="Deposit"><?= rs($b['deposit_amount']) ?></td>
                <td data-label="Fee"><?= $released ? rs($b['fee_amount']) : ($b['deposit_status'] === 'held' ? '<span class="muted">' . rs($previewFee) . ' (when released)</span>' : '-') ?></td>
                <td data-label="Landlord gets"><?= $released ? rs($b['payout_amount']) : ($b['deposit_status'] === 'held' ? '<span class="muted">' . rs($b['deposit_amount'] - $previewFee) . '</span>' : '-') ?></td>
                <td data-label="Status"><?= status_badge($b['deposit_status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (count($deposits) === 0): ?><tr><td colspan="8" class="muted">No deposits match.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<h2>Payment records (eSewa and demo)</h2>
<div class="card table-card">
    <table class="table">
        <thead><tr><th>Payment</th><th>Booking</th><th>Transaction ID</th><th>Tenant</th><th>Amount</th><th>Gateway</th><th>Status</th><th>Reference</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
            <tr>
                <td data-label="Payment"><code>#<?= (int) $p['id'] ?></code></td>
                <td data-label="Booking"><code>#<?= (int) $p['booking_id'] ?></code></td>
                <td data-label="Transaction"><code><?= e($p['transaction_uuid']) ?></code></td>
                <td data-label="Tenant"><?= e($p['tenant_name']) ?> <span class="muted small">#<?= (int) $p['tenant_id'] ?></span></td>
                <td data-label="Amount"><?= rs($p['amount']) ?></td>
                <td data-label="Gateway"><?= $p['gateway'] === 'demo' ? '<span class="status status-warn">demo page</span>' : 'eSewa' ?></td>
                <td data-label="Status"><span class="status status-<?= $p['status'] === 'success' ? 'ok' : ($p['status'] === 'failed' ? 'bad' : 'warn') ?>"><?= e($p['status']) ?></span></td>
                <td data-label="Reference"><?= e($p['esewa_ref'] ?: '-') ?></td>
                <td data-label="Date"><?= e(fmt_datetime($p['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (count($payments) === 0): ?><tr><td colspan="9" class="muted">No payments yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
