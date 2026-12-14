<?php
// tenant/favourite.php - save or remove a room from the favourites list.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');
require_post();

$roomId = post_int('room_id');
if (!db_value("SELECT id FROM rooms WHERE id = ? AND status = 'approved'", [$roomId])) {
    abort(404, 'This room was not found.');
}

if (db_value('SELECT 1 FROM favourites WHERE user_id = ? AND room_id = ?', [$user['id'], $roomId])) {
    db_run('DELETE FROM favourites WHERE user_id = ? AND room_id = ?', [$user['id'], $roomId]);
    flash('info', 'Removed from your saved rooms.');
} else {
    db_run('INSERT INTO favourites (user_id, room_id) VALUES (?, ?)', [$user['id'], $roomId]);
    flash('success', 'Room saved.');
}
redirect('/room.php?id=' . $roomId);
