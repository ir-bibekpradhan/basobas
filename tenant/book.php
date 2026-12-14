<?php
// tenant/book.php - a tenant asks for a visit time. Two people can never get the same slot.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');
require_post();

$roomId = post_int('room_id');
$date = post_text('visit_date', 10);
$time = post_text('visit_time', 5);
$moveIn = post_text('move_in_date', 10);
$back = '/room.php?id=' . $roomId;

$room = db_one("SELECT * FROM rooms WHERE id = ? AND status = 'approved'", [$roomId]);
if ($room === null) {
    abort(404, 'This room is not available for booking.');
}

// ----- Check the date and time -----
$start = DateTime::createFromFormat('!Y-m-d H:i', $date . ' ' . $time);
$validStart = $start !== false && $start->format('Y-m-d H:i') === $date . ' ' . $time;   // rejects things like 2025-02-31
$moveInDate = DateTime::createFromFormat('!Y-m-d', $moveIn);
$validMoveIn = $moveInDate !== false && $moveInDate->format('Y-m-d') === $moveIn;

$error = '';
if (!$validStart || !$validMoveIn) {
    $error = 'Please choose a valid visit date, time and move-in date.';
} else {
    $minutesOfDay = (int) $start->format('H') * 60 + (int) $start->format('i');
    $now = new DateTime();
    $latest = (new DateTime('today'))->modify('+' . (VISIT_DAYS_AHEAD + 1) . ' days');
    if ($minutesOfDay < 8 * 60 || $minutesOfDay > 17 * 60 + 30 || $minutesOfDay % 30 !== 0) {
        $error = 'Visits are possible between 8:00 AM and 6:00 PM, in 30 minute steps.';
    } elseif ($start < (clone $now)->modify('+1 hour')) {
        $error = 'Please choose a time at least one hour from now.';
    } elseif ($start >= $latest) {
        $error = 'You can book a visit up to ' . VISIT_DAYS_AHEAD . ' days ahead.';
    } elseif ($moveInDate < new DateTime('today')) {
        $error = 'The move-in date cannot be in the past.';
    }
}
if ($error !== '') {
    flash('error', $error);
    redirect($back);
}

$end = (clone $start)->modify('+' . VISIT_MINUTES . ' minutes');
$startText = $start->format('Y-m-d H:i:s');
$endText = $end->format('Y-m-d H:i:s');

// A tenant can only have one open request for the same room.
$open = db_value("SELECT id FROM bookings WHERE room_id = ? AND tenant_id = ? AND status IN ('pending','approved') AND visit_end > ?",
    [$roomId, $user['id'], date('Y-m-d H:i:s')]);
if ($open) {
    flash('error', 'You already have an open request for this room. See your dashboard.');
    redirect('/tenant/dashboard.php');
}

// ----- The clash check, inside a transaction -----
// Locking the room row means a second request at the same moment has to wait.
// When it runs, it already sees the first visit and is rejected.
$pdo = db();
$pdo->beginTransaction();
try {
    $pdo->prepare('SELECT id FROM rooms WHERE id = ? FOR UPDATE')->execute([$roomId]);

    // Two visits overlap when each one starts before the other one ends.
    $clash = (int) db_value("SELECT COUNT(*) FROM bookings
                             WHERE room_id = ? AND status IN ('pending','approved')
                               AND visit_start < ? AND ? < visit_end",
        [$roomId, $endText, $startText]);

    if ($clash > 0) {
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

notify((int) $room['landlord_id'], $user['name'] . ' asked to visit "' . $room['title'] . '" on ' . $start->format('d M, h:i A') . '.');
audit_log('visit_requested', 'Booking #' . $bookingId . ' for room #' . $roomId);
flash('success', 'Visit request sent. You will be notified when the landlord replies.');
redirect('/tenant/dashboard.php');
