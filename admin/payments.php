<?php
// admin/payments.php - deposits held by Basobas, disputes to solve, and the payment history.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');
auto_release_deposits();

$disputes = db_all("SELECT b.*, r.title, t.name AS tenant_name, l.name AS landlord_name
                    FROM bookings b JOIN rooms r ON r.id = b.room_id
                    JOIN users t ON t.id = b.tenant_id JOIN users l ON l.id = r.landlord_id
                    WHERE b.dispute_status = 'open' ORDER BY b.id");

$deposits = db_all("SELECT b.*, r.title, t.name AS tenant_name, l.name AS landlord_name
                    FROM bookings b JOIN rooms r ON r.id = b.room_id
                    JOIN users t ON t.id = b.tenant_id JOIN users l ON l.id = r.landlord_id
                    WHERE b.deposit_status IN ('held','released','refunded','paid_direct') ORDER BY b.id DESC LIMIT 50");

$payments = db_all('SELECT p.*, b.tenant_id, t.name AS tenant_name FROM payments p
                    JOIN bookings b ON b.id = p.booking_id JOIN users t ON t.id = b.tenant_id
                    ORDER BY p.id DESC LIMIT 30');

$pageTitle = 'Payments';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Payments and deposits</h1>
    <a class="btn btn-outline" href="<?= url('/admin/dashboard.php') ?>">&larr; Dashboard</a>
</div>
<div class="alert alert-info">Test mode: payouts and refunds are only recorded here. No real money moves.</div>

<h2>Open disputes</h2>
<?php if (count($disputes) === 0): ?>
    <div class="card empty-state"><p>No open disputes.</p></div>
<?php endif; ?>
<?php foreach ($disputes as $b): ?>
    <div class="card booking">
        <div class="booking-head">
            <div><h3><?= e($b['title']) ?></h3>
                <p class="muted small">Tenant: <?= e($b['tenant_name']) ?> &middot; Landlord: <?= e($b['landlord_name']) ?> &middot; Deposit <?= rs($b['deposit_amount']) ?> (<?= e($b['deposit_status']) ?>)</p></div>
            <div><?= status_badge('open') ?></div>
        </div>
        <p><strong>Tenant says:</strong> <?= e($b['dispute_note']) ?></p>
        <div class="actions">
            <form method="post" action="<?= url('/admin/payment_action.php') ?>" data-confirm="Refund the deposit to the tenant?">
                <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <input type="hidden" name="action" value="refund">
                <button class="btn btn-primary" type="submit">Refund tenant</button>
            </form>
            <form method="post" action="<?= url('/admin/payment_action.php') ?>" data-confirm="Release the deposit to the landlord?">
                <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <input type="hidden" name="action" value="release">
                <button class="btn btn-outline" type="submit">Release to landlord</button>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<h2>Deposits</h2>
<div class="card table-card">
    <table class="table">
        <thead><tr><th>Room</th><th>Tenant</th><th>Landlord</th><th>Deposit</th><th>Status</th><th>Fee</th></tr></thead>
        <tbody>
        <?php foreach ($deposits as $b): ?>
            <tr>
                <td data-label="Room"><?= e($b['title']) ?><br><span class="muted small">Visit <?= e(fmt_date($b['visit_start'])) ?></span></td>
                <td data-label="Tenant"><?= e($b['tenant_name']) ?></td>
                <td data-label="Landlord"><?= e($b['landlord_name']) ?></td>
                <td data-label="Deposit"><?= rs($b['deposit_amount']) ?></td>
                <td data-label="Status"><?= status_badge($b['deposit_status']) ?></td>
                <td data-label="Fee"><?= $b['deposit_status'] === 'released' ? rs($b['fee_amount']) : '-' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (count($deposits) === 0): ?><tr><td colspan="6" class="muted">No deposits yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<h2>eSewa payment records</h2>
<div class="card table-card">
    <table class="table">
        <thead><tr><th>Transaction ID</th><th>Tenant</th><th>Amount</th><th>Status</th><th>eSewa ref</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
            <tr>
                <td data-label="Transaction"><code><?= e($p['transaction_uuid']) ?></code></td>
                <td data-label="Tenant"><?= e($p['tenant_name']) ?></td>
                <td data-label="Amount"><?= rs($p['amount']) ?></td>
                <td data-label="Status"><span class="status status-<?= $p['status'] === 'success' ? 'ok' : ($p['status'] === 'failed' ? 'bad' : 'warn') ?>"><?= e($p['status']) ?></span></td>
                <td data-label="Reference"><?= e($p['esewa_ref'] ?: '-') ?></td>
                <td data-label="Date"><?= e(fmt_datetime($p['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (count($payments) === 0): ?><tr><td colspan="6" class="muted">No payments yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
