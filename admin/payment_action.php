<?php
// admin/payment_action.php - the admin solves a dispute by refunding the tenant or paying the landlord.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');
require_post();

$bookingId = post_int('booking_id');
$action = post_text('action', 20);
$booking = db_one('SELECT * FROM bookings WHERE id = ?', [$bookingId]);
if ($booking === null) {
    abort(404, 'Booking not found.');
}

if ($action === 'refund' && refund_deposit($bookingId)) {
    db_run("UPDATE bookings SET dispute_status = 'resolved' WHERE id = ? AND dispute_status = 'open'", [$bookingId]);
    audit_log('dispute_refund', 'Booking #' . $bookingId);
    flash('success', 'The deposit was refunded to the tenant.');

} elseif ($action === 'release' && release_deposit($bookingId)) {
    db_run("UPDATE bookings SET dispute_status = 'resolved' WHERE id = ? AND dispute_status = 'open'", [$bookingId]);
    audit_log('dispute_release', 'Booking #' . $bookingId);
    flash('success', 'The deposit was released to the landlord.');

} else {
    flash('error', 'Nothing was changed. The deposit may already be released or refunded.');
}
redirect('/admin/payments.php');
