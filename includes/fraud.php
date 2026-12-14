<?php
// fraud.php - simple checks that warn the admin about suspicious listings.
// These checks only raise flags. The admin always makes the final decision.

function add_fraud_flag(int $roomId, string $reason): void
{
    db_run('INSERT INTO fraud_flags (room_id, reason, created_at) VALUES (?, ?, ?)',
        [$roomId, $reason, date('Y-m-d H:i:s')]);
}

function check_listing_fraud(int $roomId): void
{
    $room = db_one('SELECT * FROM rooms WHERE id = ?', [$roomId]);
    if ($room === null) {
        return;
    }
    // Start fresh: old open warnings for this room are replaced by the new result.
    db_run('DELETE FROM fraud_flags WHERE room_id = ? AND resolved = 0', [$roomId]);

    // 1. Another landlord already has a listing at (almost) the same map point (about 30 metres).
    $same = db_one("SELECT id FROM rooms
                    WHERE id <> ? AND landlord_id <> ? AND status IN ('pending','approved','rented')
                      AND ABS(latitude - ?) < 0.0003 AND ABS(longitude - ?) < 0.0003 LIMIT 1",
        [$roomId, $room['landlord_id'], $room['latitude'], $room['longitude']]);
    if ($same) {
        add_fraud_flag($roomId, 'Another landlord has a listing at the same map point (room #' . $same['id'] . ').');
    }

    // 2. A bait price: the rent is less than half of the average for the same area and room type.
    $stats = db_one("SELECT AVG(rent) AS avg_rent, COUNT(*) AS total FROM rooms
                     WHERE status = 'approved' AND area_id = ? AND room_type = ? AND id <> ?",
        [$room['area_id'], $room['room_type'], $roomId]);
    if ($stats && (int) $stats['total'] >= 3 && $room['rent'] < 0.5 * $stats['avg_rent']) {
        add_fraud_flag($roomId, 'Rent is less than half of the area average (average ' . rs(round($stats['avg_rent'])) . ').');
    }

    // 3. A photo that another landlord has already uploaded.
    $copied = db_one("SELECT DISTINCT o.room_id FROM room_images i
                      JOIN room_images o ON o.image_hash = i.image_hash AND o.room_id <> i.room_id
                      JOIN rooms r2 ON r2.id = o.room_id AND r2.landlord_id <> ?
                      WHERE i.room_id = ? LIMIT 1",
        [$room['landlord_id'], $roomId]);
    if ($copied) {
        add_fraud_flag($roomId, 'A photo is identical to one used in room #' . $copied['room_id'] . '.');
    }
}
