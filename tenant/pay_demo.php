<?php
// tenant/pay_demo.php - the built-in DEMO payment page. It is NOT eSewa and no money moves.
// It is used when this computer cannot reach the eSewa test site (PAYMENT_MODE 'auto' or 'demo' in config.php),
// so the whole deposit flow can still be shown. It sends the tenant back with a signed result,
// and tenant/esewa_return.php checks that result exactly like a real one.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');
if (PAYMENT_MODE === 'esewa') {
    abort(404, 'The demo payment page is switched off.');
}

$payment = db_one("SELECT p.*, b.tenant_id, r.title FROM payments p
                   JOIN bookings b ON b.id = p.booking_id JOIN rooms r ON r.id = b.room_id
                   WHERE p.id = ? AND p.gateway = 'demo' AND p.status = 'initiated'", [get_int('payment')]);
if ($payment === null || (int) $payment['tenant_id'] !== (int) $user['id']) {
    abort(404, 'This payment was not found or is already finished.');
}

if (is_post()) {
    check_csrf();
    if (post_text('action', 10) === 'pay') {
        redirect('/tenant/esewa_return.php?data=' . urlencode(demo_callback_data($payment['transaction_uuid'], (int) $payment['amount'])));
    }
    redirect('/tenant/esewa_failed.php');
}

$pageTitle = 'Demo payment';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-box card demo-pay">
    <div class="demo-banner"><?= icon('alert', 18) ?> DEMO PAYMENT PAGE - this is not eSewa and no money moves</div>
    <h1>Pay <?= rs($payment['amount']) ?></h1>
    <table class="table pay-table">
        <tr><td>Merchant</td><td>Basobas (test)</td></tr>
        <tr><td>For</td><td>Deposit for <?= e($payment['title']) ?></td></tr>
        <tr><td>Transaction</td><td><code><?= e($payment['transaction_uuid']) ?></code></td></tr>
        <tr><td>Amount</td><td><strong><?= rs($payment['amount']) ?></strong></td></tr>
    </table>
    <p class="muted small">The real eSewa test site could not be reached from this computer, so Basobas uses this page to show the same steps.
       On a network where eSewa works, you are sent to eSewa instead.</p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="pay">
        <button type="submit" class="btn btn-success btn-block"><?= btn_label('check', 'Pay ' . rs($payment['amount']) . ' (demo)') ?></button>
    </form>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <button type="submit" class="btn btn-danger-outline btn-block"><?= btn_label('x', 'Cancel') ?></button>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
