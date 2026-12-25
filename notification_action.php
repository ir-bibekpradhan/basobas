<?php
// notification_action.php - open, delete, or mark notifications as read. Always only the user's own notifications.
require_once __DIR__ . '/includes/init.php';

$user = require_login();
require_post();

$action = post_text('action', 20);
$id = post_int('id');

if ($action === 'open') {
    // Mark it read, then go to the exact page it is about.
    $item = db_one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$id, $user['id']]);
    if ($item === null) {
        redirect('/notifications.php');
    }
    db_run('UPDATE notifications SET is_read = 1 WHERE id = ?', [$id]);
    if (!empty($item['link']) && is_local_path($item['link'])) {
        redirect($item['link']);
    }
    redirect('/notifications.php');

} elseif ($action === 'delete') {
    db_run('DELETE FROM notifications WHERE id = ? AND user_id = ?', [$id, $user['id']]);
    flash('success', 'Notification deleted.');

} elseif ($action === 'read_all') {
    db_run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$user['id']]);
    flash('success', 'All notifications are marked as read.');

} elseif ($action === 'delete_all') {
    db_run('DELETE FROM notifications WHERE user_id = ?', [$user['id']]);
    flash('success', 'All notifications were deleted.');

} else {
    abort(400, 'Unknown action.');
}
redirect('/notifications.php');
