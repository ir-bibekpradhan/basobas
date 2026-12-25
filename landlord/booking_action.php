<?php
// landlord/booking_action.php - approve, reject, complete a visit, or confirm a pay-at-visit deposit.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('landlord');
require_post();

$bookingId = post_int('booking_id');
$action = post_text('action', 30);

// The booking must be for one of THIS landlord's rooms.
$booking = db_one('SELECT b.*, r.title, r.rent FROM bookings b JOIN rooms r ON r.id = b.room_id
                   WHERE b.id = ? AND r.landlord_id = ?', [$bookingId, $user['id']]);
if ($booking === null) {
    abort(404, 'Booking not found.');
}
$now = date('Y-m-d H:i:s');
$visitOver = $booking['visit_end'] <= $now;
$toTenant = '/tenant/dashboard.php?booking=' . $bookingId;

if ($action === 'approve') {
    if ($booking['status'] === 'pending' && !$visitOver) {
        // The deposit amount is decided here, on the server. If the tenant moved the visit and a deposit is
        // already set or paid, it is kept as it is.
        $deposit = $booking['deposit_amount'] > 0 ? (int) $booking['deposit_amount'] : deposit_for_rent((int) $booking['rent']);
        $depositStatus = $booking['deposit_status'] === 'none' ? 'unpaid' : $booking['deposit_status'];
        db_run("UPDATE bookings SET status = 'approved', deposit_amount = ?, deposit_status = ? WHERE id = ? AND status = 'pending'",
            [$deposit, $depositStatus, $bookingId]);
        notify((int) $booking['tenant_id'], 'Your visit to "' . $booking['title'] . '" was approved.'
            . ($depositStatus === 'unpaid' ? ' You can now pay the ' . rs($deposit) . ' deposit.' : ''), $toTenant, 'booking');
        audit_log('visit_approved', 'Booking #' . $bookingId);
        flash('success', 'Visit approved.' . ($depositStatus === 'unpaid' ? ' The tenant can now pay the deposit.' : ''));
    } else {
        flash('error', 'This request cannot be approved.');
    }

} elseif ($action === 'reject') {
    if ($booking['status'] === 'pending') {
        // A deposit that is already held goes back to the tenant.
        if ($booking['deposit_status'] === 'held') {
            refund_deposit($bookingId);
        }
        db_run("UPDATE bookings SET status = 'rejected' WHERE id = ? AND status = 'pending'", [$bookingId]);
        notify((int) $booking['tenant_id'], 'Your visit request for "' . $booking['title'] . '" was not accepted. Please try another time or room.',
            $toTenant, 'booking');
        audit_log('visit_rejected', 'Booking #' . $bookingId);
        flash('success', 'Request rejected.');
    }

} elseif ($action === 'complete') {
    if ($booking['status'] === 'approved' && $visitOver) {
        db_run("UPDATE bookings SET status = 'completed' WHERE id = ? AND status = 'approved'", [$bookingId]);
        notify((int) $booking['tenant_id'], 'Your visit to "' . $booking['title'] . '" is marked as completed. You can now write a review.',
            $toTenant, 'booking');
        audit_log('visit_completed', 'Booking #' . $bookingId);
        flash('success', 'Visit marked as completed.');
    } else {
        flash('error', 'A visit can be completed only after its time has passed.');
    }

} elseif ($action === 'mark_received') {
    // Only for deposits that are paid directly to the landlord (no eSewa, no service fee).
    if (in_array($booking['status'], ['approved', 'completed'], true)
        && $booking['payment_method'] === 'pay_at_visit' && $booking['deposit_status'] === 'unpaid') {
        db_run("UPDATE bookings SET deposit_status = 'paid_direct', paid_at = ? WHERE id = ? AND deposit_status = 'unpaid'", [$now, $bookingId]);
        notify((int) $booking['tenant_id'], 'The landlord confirmed that they received your deposit for "' . $booking['title'] . '".', $toTenant, 'payment');
        audit_log('deposit_paid_direct', 'Booking #' . $bookingId);
        flash('success', 'Deposit marked as received.');
    }

} else {
    abort(400, 'Unknown action.');
}
redirect('/landlord/bookings.php');
