<?php
// tenant/booking_action.php - actions on a booking: cancel, change the time, pay at visit, confirm visit, report problem.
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
$toLandlord = '/landlord/bookings.php?booking=' . $bookingId;
$backToBooking = '/tenant/dashboard.php?booking=' . $bookingId;

if ($action === 'cancel') {
    if (!in_array($booking['status'], ['pending', 'approved'], true) || $booking['visit_start'] <= $now) {
        flash('error', 'This booking can no longer be cancelled.');
    } else {
        if ($booking['deposit_status'] === 'held') {
            refund_deposit($bookingId);             // the tenant gets the deposit back
        }
        $newDeposit = $booking['deposit_status'] === 'held' ? 'refunded' : 'none';
        db_run("UPDATE bookings SET status = 'cancelled', deposit_status = ? WHERE id = ?", [$newDeposit, $bookingId]);
        notify((int) $booking['landlord_id'], $user['name'] . ' cancelled the visit for "' . $booking['title'] . '".', $toLandlord, 'booking');
        audit_log('booking_cancelled', 'Booking #' . $bookingId);
        flash('success', 'Booking cancelled.' . ($newDeposit === 'refunded' ? ' Your deposit was refunded.' : ''));
    }

} elseif ($action === 'reschedule') {
    // Change the visit time. The landlord has to approve the new time again. A deposit that is already held stays held.
    if (!in_array($booking['status'], ['pending', 'approved'], true) || $booking['visit_start'] <= $now) {
        flash('error', 'The time of this visit can no longer be changed.');
    } else {
        $check = check_visit_input(post_text('visit_date', 10), post_text('visit_time', 5), post_text('move_in_date', 10));
        if (isset($check['error'])) {
            flash('error', $check['error']);
        } else {
            $startText = $check['start']->format('Y-m-d H:i:s');
            $endText = $check['end']->format('Y-m-d H:i:s');
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('SELECT id FROM rooms WHERE id = ? FOR UPDATE')->execute([$booking['room_id']]);
                if (visit_clashes((int) $booking['room_id'], $startText, $endText, $bookingId)) {
                    $pdo->rollBack();
                    flash('error', 'That time is already taken. Please choose another time.');
                    redirect($backToBooking);
                }
                db_run("UPDATE bookings SET visit_start = ?, visit_end = ?, move_in_date = ?, status = 'pending'
                        WHERE id = ? AND tenant_id = ?",
                    [$startText, $endText, $check['move_in']->format('Y-m-d'), $bookingId, $user['id']]);
                $pdo->commit();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $ex;
            }
            notify((int) $booking['landlord_id'], $user['name'] . ' moved the visit for "' . $booking['title'] . '" to '
                . $check['start']->format('d M, h:i A') . '. Please approve the new time.', $toLandlord, 'booking');
            audit_log('visit_rescheduled', 'Booking #' . $bookingId);
            flash('success', 'The visit time was changed. The landlord needs to approve the new time.');
        }
    }

} elseif ($action === 'pay_at_visit') {
    if ($booking['status'] === 'approved' && $booking['deposit_status'] === 'unpaid' && !$visitOver) {
        db_run("UPDATE bookings SET payment_method = 'pay_at_visit' WHERE id = ?", [$bookingId]);
        notify((int) $booking['landlord_id'], $user['name'] . ' will pay the deposit at the visit for "' . $booking['title'] . '".', $toLandlord, 'payment');
        flash('success', 'OK. Pay the deposit to the landlord at the visit.');
    } else {
        flash('error', 'This option is not available for the booking.');
    }

} elseif ($action === 'confirm_visit') {
    // The tenant says the room was as described, so the deposit goes to the landlord.
    // Only a visit that the landlord approved (or completed) counts. A moved visit that was never approved again does not.
    $visitAgreed = in_array($booking['status'], ['approved', 'completed'], true);
    if ($booking['deposit_status'] === 'held' && $visitOver && $visitAgreed && $booking['dispute_status'] === 'none') {
        if (release_deposit($bookingId)) {
            audit_log('deposit_released_by_tenant', 'Booking #' . $bookingId);
            flash('success', 'Thank you. The deposit was released to the landlord.');
        }
    } else {
        flash('error', 'The deposit cannot be released now.');
    }

} elseif ($action === 'report_problem') {
    $note = post_text('note', 255);
    $visitAgreed = in_array($booking['status'], ['approved', 'completed'], true);
    if ($booking['deposit_status'] === 'held' && $visitOver && $visitAgreed && $booking['dispute_status'] === 'none' && $note !== '') {
        db_run("UPDATE bookings SET dispute_status = 'open', dispute_note = ? WHERE id = ?", [$note, $bookingId]);
        foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND is_active = 1") as $admin) {
            notify((int) $admin['id'], 'Dispute on booking #' . $bookingId . ' ("' . $booking['title'] . '"). Please review.',
                '/admin/payments.php?booking=' . $bookingId, 'alert');
        }
        notify((int) $booking['landlord_id'], 'The tenant reported a problem with the visit for "' . $booking['title'] . '". The admin will review it.',
            $toLandlord, 'alert');
        audit_log('dispute_opened', 'Booking #' . $bookingId);
        flash('success', 'Your report was sent to the admin. The deposit stays on hold until it is solved.');
    } else {
        flash('error', 'A problem can only be reported after the visit, with a short description.');
    }

} else {
    abort(400, 'Unknown action.');
}
redirect($backToBooking);
