<?php
// tenant/pay.php - start a payment for the booking deposit (eSewa test site, or the built-in demo page).
// The amount comes from OUR database, never from the browser, so the tenant cannot change it.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');
require_post();

$bookingId = post_int('booking_id');
$booking = db_one('SELECT b.*, r.title FROM bookings b JOIN rooms r ON r.id = b.room_id
                   WHERE b.id = ? AND b.tenant_id = ?', [$bookingId, $user['id']]);

if ($booking === null) {
    abort(404, 'Booking not found.');
}
if ($booking['status'] !== 'approved' || $booking['deposit_status'] !== 'unpaid'
    || $booking['deposit_amount'] <= 0 || $booking['visit_end'] <= date('Y-m-d H:i:s')) {
    flash('error', 'A deposit cannot be paid for this booking now.');
    redirect('/tenant/dashboard.php?booking=' . $bookingId);
}

// Real eSewa test site, or the built-in demo page when eSewa cannot be reached (see PAYMENT_MODE in config.php).
$gateway = payment_gateway();

// A new payment record with its own unique ID for every attempt.
$uuid = 'BSB-' . $bookingId . '-' . date('ymdHis') . '-' . bin2hex(random_bytes(3));
db_run("INSERT INTO payments (booking_id, transaction_uuid, amount, gateway, status, created_at) VALUES (?, ?, ?, ?, 'initiated', ?)",
    [$bookingId, $uuid, $booking['deposit_amount'], $gateway, date('Y-m-d H:i:s')]);
$paymentId = (int) db()->lastInsertId();
db_run("UPDATE bookings SET payment_method = 'esewa' WHERE id = ?", [$bookingId]);
audit_log('payment_started', 'Booking #' . $bookingId . ', ' . $uuid . ', ' . $gateway);

if ($gateway === 'demo') {
    redirect('/tenant/pay_demo.php?payment=' . $paymentId);
}

$fields = esewa_form_fields((int) $booking['deposit_amount'], $uuid);

$pageTitle = 'Pay deposit';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-box card">
    <div class="icon-circle"><?= icon('card', 28) ?></div>
    <h1>Pay your deposit</h1>
    <p>You are paying <strong><?= rs($booking['deposit_amount']) ?></strong> as a deposit for <strong><?= e($booking['title']) ?></strong>.
       Basobas holds it safely until your visit is done. <strong>You pay no extra fee.</strong></p>
    <div class="alert alert-info">
        <strong>Test mode.</strong> No real money is used. At eSewa, log in with test ID <code>9806800001</code>,
        password <code>Nepal@123</code>, then MPIN <code>1122</code> and OTP <code>123456</code>.
    </div>
    <form method="post" action="<?= e(ESEWA_FORM_URL) ?>" data-autosubmit>
        <?php foreach ($fields as $name => $value): ?>
            <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary btn-block"><?= btn_label('card', 'Continue to eSewa') ?></button>
    </form>
    <p class="muted center small">You will be taken to eSewa automatically. If nothing happens, press the button.</p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
