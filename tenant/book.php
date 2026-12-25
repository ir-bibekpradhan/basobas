<?php
// tenant/book.php - a tenant asks for a visit time. Two people can never get the same slot.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');
require_post();

$roomId = post_int('room_id');
$back = '/room.php?id=' . $roomId;

// Only rooms that are approved and whose landlord is still verified can be booked.
$room = db_one("SELECT r.* FROM rooms r WHERE r.id = ? AND r.status = 'approved'" . public_room_sql(), [$roomId]);
if ($room === null) {
    abort(404, 'This room is not available for booking.');
}

// The rules for the date and time are in includes/booking.php (also used when a visit is moved).
$check = check_visit_input(post_text('visit_date', 10), post_text('visit_time', 5), post_text('move_in_date', 10));
if (isset($check['error'])) {
    flash('error', $check['error']);
    redirect($back);
}
$startText = $check['start']->format('Y-m-d H:i:s');
$endText = $check['end']->format('Y-m-d H:i:s');
$moveIn = $check['move_in']->format('Y-m-d');

// A tenant can only have one open request for the same room.
$open = db_value("SELECT id FROM bookings WHERE room_id = ? AND tenant_id = ? AND status IN ('pending','approved') AND visit_end > ?",
    [$roomId, $user['id'], date('Y-m-d H:i:s')]);
if ($open) {
    flash('error', 'You already have an open request for this room. You can change its time on your dashboard.');
    redirect('/tenant/dashboard.php?booking=' . (int) $open);
}

// ----- The clash check, inside a transaction -----
// Locking the room row means a second request at the same moment has to wait.
// When it runs, it already sees the first visit and is rejected.
$pdo = db();
$pdo->beginTransaction();
try {
    $pdo->prepare('SELECT id FROM rooms WHERE id = ? FOR UPDATE')->execute([$roomId]);

    if (visit_clashes($roomId, $startText, $endText)) {
        $pdo->rollBack();
        flash('error', 'That time is already taken. Please choose another time.');
        redirect($back);
    }

    db_run('INSERT INTO bookings (room_id, tenant_id, visit_start, visit_end, move_in_date, created_at) VALUES (?, ?, ?, ?, ?, ?)',
        [$roomId, $user['id'], $startText, $endText, $moveIn, date('Y-m-d H:i:s')]);
    $bookingId = (int) $pdo->lastInsertId();
    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $ex;
}

notify((int) $room['landlord_id'], $user['name'] . ' asked to visit "' . $room['title'] . '" on ' . $check['start']->format('d M, h:i A') . '.',
    '/landlord/bookings.php?booking=' . $bookingId, 'booking');
audit_log('visit_requested', 'Booking #' . $bookingId . ' for room #' . $roomId);
flash('success', 'Visit request sent. You will be notified when the landlord replies.');
redirect('/tenant/dashboard.php?booking=' . $bookingId);
