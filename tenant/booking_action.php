<?php
// tenant/booking_action.php - small actions on a booking: cancel, pay at visit, confirm visit, report problem.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');
require_post();

$bookingId = post_int('booking_id');
$action = post_text('action', 30);

// The booking must belong to the logged-in tenant.
$booking = db_one('SELECT b.*, r.title, r.landlord_id FROM bookings b JOIN rooms r ON r.id = b.room_id
                   WHERE b.id = ? AND b.tenant_id = ?', [$bookingId, $user['id']]);
if ($booking === null) {
    abort(404, 'Booking not found.');
}
$now = date('Y-m-d H:i:s');
$visitOver = $booking['visit_end'] <= $now;

if ($action === 'cancel') {
    if (!in_array($booking['status'], ['pending', 'approved'], true) || $booking['visit_start'] <= $now) {
        flash('error', 'This booking can no longer be cancelled.');
    } else {
        if ($booking['deposit_status'] === 'held') {
            refund_deposit($bookingId);             // the tenant gets the deposit back
        }
        $newDeposit = $booking['deposit_status'] === 'held' ? 'refunded' : 'none';
        db_run("UPDATE bookings SET status = 'cancelled', deposit_status = ? WHERE id = ?", [$newDeposit, $bookingId]);
        notify((int) $booking['landlord_id'], $user['name'] . ' cancelled the visit for "' . $booking['title'] . '".');
        audit_log('booking_cancelled', 'Booking #' . $bookingId);
        flash('success', 'Booking cancelled.' . ($newDeposit === 'refunded' ? ' Your deposit was refunded.' : ''));
    }

} elseif ($action === 'pay_at_visit') {
    if ($booking['status'] === 'approved' && $booking['deposit_status'] === 'unpaid' && !$visitOver) {
        db_run("UPDATE bookings SET payment_method = 'pay_at_visit' WHERE id = ?", [$bookingId]);
        notify((int) $booking['landlord_id'], $user['name'] . ' will pay the deposit at the visit for "' . $booking['title'] . '".');
        flash('success', 'OK. Pay the deposit to the landlord at the visit.');
    } else {
        flash('error', 'This option is not available for the booking.');
    }

} elseif ($action === 'confirm_visit') {
    // The tenant says the room was as described, so the deposit goes to the landlord.
    if ($booking['deposit_status'] === 'held' && $visitOver && $booking['dispute_status'] === 'none') {
        if (release_deposit($bookingId)) {
            audit_log('deposit_released_by_tenant', 'Booking #' . $bookingId);
            flash('success', 'Thank you. The deposit was released to the landlord.');
        }
    } else {
        flash('error', 'The deposit cannot be released now.');
    }

} elseif ($action === 'report_problem') {
    $note = post_text('note', 255);
    if ($booking['deposit_status'] === 'held' && $visitOver && $booking['dispute_status'] === 'none' && $note !== '') {
        db_run("UPDATE bookings SET dispute_status = 'open', dispute_note = ? WHERE id = ?", [$note, $bookingId]);
        foreach (db_all("SELECT id FROM users WHERE role = 'admin'") as $admin) {
            notify((int) $admin['id'], 'Dispute on booking #' . $bookingId . ' ("' . $booking['title'] . '"). Please review.');
        }
        notify((int) $booking['landlord_id'], 'The tenant reported a problem with the visit for "' . $booking['title'] . '". The admin will review it.');
        audit_log('dispute_opened', 'Booking #' . $bookingId);
        flash('success', 'Your report was sent to the admin. The deposit stays on hold until it is solved.');
    } else {
        flash('error', 'A problem can only be reported after the visit, with a short description.');
    }

} else {
    abort(400, 'Unknown action.');
}
redirect('/tenant/dashboard.php');
