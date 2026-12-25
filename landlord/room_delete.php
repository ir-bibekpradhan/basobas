<?php
// landlord/room_delete.php - a landlord removes one of their own rooms.
// The row is kept (status 'deleted') so old bookings, payments and reviews still make sense, but the room disappears everywhere.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('landlord');
require_post();

$roomId = post_int('room_id');
$room = db_one("SELECT * FROM rooms WHERE id = ? AND landlord_id = ? AND status <> 'deleted'", [$roomId, $user['id']]);
if ($room === null) {
    abort(404, 'Room not found.');
}

// A room with an open visit, or a deposit that is still held, cannot be deleted yet.
$open = (int) db_value("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND (status IN ('pending','approved') OR deposit_status = 'held')", [$roomId]);
if ($open > 0) {
    flash('error', 'This room still has ' . $open . ' open visit request(s) or a deposit on hold. Finish or cancel them first.');
    redirect('/landlord/dashboard.php?room=' . $roomId);
}

db_run("UPDATE rooms SET status = 'deleted' WHERE id = ? AND landlord_id = ?", [$roomId, $user['id']]);
db_run('UPDATE fraud_flags SET resolved = 1 WHERE room_id = ?', [$roomId]);
audit_log('room_deleted', 'Room #' . $roomId . ': ' . $room['title']);
flash('success', 'The room "' . $room['title'] . '" was deleted.');
redirect('/landlord/dashboard.php');
