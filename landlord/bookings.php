<?php
// landlord/bookings.php - visit requests for the landlord's rooms. Approve, reject, complete.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('landlord');
auto_release_deposits();

$bookings = db_all("SELECT b.*, r.title, r.rent, t.name AS tenant_name, t.phone AS tenant_phone
                    FROM bookings b
                    JOIN rooms r ON r.id = b.room_id
                    JOIN users t ON t.id = b.tenant_id
                    WHERE r.landlord_id = ?
                    ORDER BY (b.status = 'pending') DESC, b.visit_start DESC", [$user['id']]);
$now = date('Y-m-d H:i:s');

$pageTitle = 'Visit requests';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Visit requests</h1>
    <a class="btn btn-outline" href="<?= url('/landlord/dashboard.php') ?>">&larr; Dashboard</a>
</div>

<?php if (count($bookings) === 0): ?>
    <div class="card empty-state"><p>No one has asked to visit your rooms yet.</p></div>
<?php endif; ?>

<?php foreach ($bookings as $b):
    $visitOver = $b['visit_end'] <= $now;
    $postForm = function (string $action, string $label, string $class, string $confirm = '') use ($b) {
        ?>
        <form method="post" action="<?= url('/landlord/booking_action.php') ?>"<?= $confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '' ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
            <input type="hidden" name="action" value="<?= e($action) ?>">
            <button type="submit" class="btn <?= e($class) ?>"><?= e($label) ?></button>
        </form>
        <?php
    };
    ?>
    <div class="card booking">
        <div class="booking-head">
            <div>
                <h3><?= e($b['title']) ?></h3>
                <p class="muted small">Tenant: <strong><?= e($b['tenant_name']) ?></strong>
                    <?php if (in_array($b['status'], ['approved', 'completed'], true)): ?>
                        &middot; Phone: <?= e($b['tenant_phone']) ?>
                    <?php endif; ?></p>
            </div>
            <div><?= status_badge($b['status']) ?></div>
        </div>
        <div class="detail-grid">
            <div><span class="label">Visit</span><?= e(fmt_datetime($b['visit_start'])) ?></div>
            <div><span class="label">Move-in</span><?= e(fmt_date($b['move_in_date'])) ?></div>
            <div><span class="label">Deposit</span>
                <?= $b['deposit_amount'] > 0 ? rs($b['deposit_amount']) . ' ' . status_badge($b['deposit_status']) : '<span class="muted">Not set</span>' ?></div>
            <?php if ($b['deposit_status'] === 'released'): ?>
                <div><span class="label">You receive</span><?= rs($b['payout_amount']) ?> <small class="muted">(fee <?= rs($b['fee_amount']) ?>)</small></div>
            <?php endif; ?>
            <?php if ($b['dispute_status'] === 'open'): ?>
                <div><span class="label">Dispute</span><?= status_badge('open') ?> <small class="muted">The admin is reviewing it.</small></div>
            <?php endif; ?>
        </div>
        <div class="actions">
            <?php if ($b['status'] === 'pending' && !$visitOver) {
                $postForm('approve', 'Approve visit', 'btn-primary');
                $postForm('reject', 'Reject', 'btn-ghost', 'Reject this visit request?');
            } ?>
            <?php if ($b['status'] === 'approved' && $visitOver) {
                $postForm('complete', 'Mark visit as completed', 'btn-primary');
            } ?>
            <?php if (in_array($b['status'], ['approved', 'completed'], true) && $b['payment_method'] === 'pay_at_visit' && $b['deposit_status'] === 'unpaid') {
                $postForm('mark_received', 'I received the deposit', 'btn-outline', 'Confirm that you received ' . rs($b['deposit_amount']) . ' from the tenant?');
            } ?>
            <?php if ($b['status'] === 'approved' && !$visitOver && $b['deposit_status'] === 'unpaid' && $b['payment_method'] !== 'pay_at_visit'): ?>
                <span class="muted small">Waiting for the tenant to pay the deposit.</span>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
