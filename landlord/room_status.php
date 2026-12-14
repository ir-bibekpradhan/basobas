<?php
// landlord/room_status.php - mark an approved room as rented, or make a rented room available again.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('landlord');
require_post();

$roomId = post_int('room_id');
$action = post_text('action', 20);
$room = db_one('SELECT * FROM rooms WHERE id = ? AND landlord_id = ?', [$roomId, $user['id']]);
if ($room === null) {
    abort(404, 'Room not found.');
}

if ($action === 'mark_rented' && $room['status'] === 'approved') {
    db_run("UPDATE rooms SET status = 'rented' WHERE id = ?", [$roomId]);
    audit_log('room_rented', 'Room #' . $roomId);
    flash('success', 'The room is now marked as rented and hidden from search.');
} elseif ($action === 'mark_available' && $room['status'] === 'rented') {
    db_run("UPDATE rooms SET status = 'approved' WHERE id = ?", [$roomId]);
    audit_log('room_available', 'Room #' . $roomId);
    flash('success', 'The room is visible in search again.');
} else {
    flash('error', 'This change is not possible.');
}
redirect('/landlord/dashboard.php');
