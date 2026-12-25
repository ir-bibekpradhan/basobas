<?php
// admin/listing_action.php - approve or reject a room, or mark its fraud warnings as checked.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');
require_post();

$roomId = post_int('room_id');
$action = post_text('action', 20);
$room = db_one("SELECT * FROM rooms WHERE id = ? AND status <> 'deleted'", [$roomId]);
if ($room === null) {
    abort(404, 'Room not found.');
}

if ($action === 'approve') {
    db_run("UPDATE rooms SET status = 'approved', admin_note = NULL WHERE id = ?", [$roomId]);
    db_run('UPDATE fraud_flags SET resolved = 1 WHERE room_id = ?', [$roomId]);     // the admin has seen them
    notify((int) $room['landlord_id'], 'Your room "' . $room['title'] . '" was approved and is now online.', '/room.php?id=' . $roomId, 'room');
    audit_log('room_approved', 'Room #' . $roomId);
    flash('success', 'Room approved.');

} elseif ($action === 'reject') {
    $note = post_text('note', 255);
    if ($note === '') {
        flash('error', 'Please write a reason.');
    } else {
        db_run("UPDATE rooms SET status = 'rejected', admin_note = ? WHERE id = ?", [$note, $roomId]);
        notify((int) $room['landlord_id'], 'Your room "' . $room['title'] . '" was rejected: ' . $note, '/landlord/dashboard.php?room=' . $roomId, 'room');
        audit_log('room_rejected', 'Room #' . $roomId . ': ' . $note);
        flash('success', 'Room rejected.');
    }

} elseif ($action === 'resolve_flags') {
    db_run('UPDATE fraud_flags SET resolved = 1 WHERE room_id = ?', [$roomId]);
    audit_log('flags_resolved', 'Room #' . $roomId);
    flash('success', 'Warnings marked as checked.');

} else {
    abort(400, 'Unknown action.');
}
redirect('/admin/listings.php?status=' . ($action === 'resolve_flags' ? 'flagged' : $room['status']));
