<?php
// admin/user_action.php - verify or un-verify a landlord, enable or disable an account.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');
require_post();

$userId = post_int('user_id');
$action = post_text('action', 20);
$target = db_one('SELECT * FROM users WHERE id = ?', [$userId]);
if ($target === null) {
    abort(404, 'User not found.');
}
// An admin cannot disable their own account (this also makes sure at least one admin stays active).
if ((int) $target['id'] === (int) $admin['id'] && in_array($action, ['disable', 'enable'], true)) {
    abort(403, 'You cannot disable your own account.');
}

if ($action === 'verify' && $target['role'] === 'landlord') {
    db_run('UPDATE users SET is_verified = 1, verification_note = NULL WHERE id = ?', [$userId]);
    notify($userId, 'Your ID was verified. You can now add rooms, and your rooms are visible to tenants.', '/profile.php', 'account');
    audit_log('landlord_verified', $target['email']);
    flash('success', $target['name'] . ' is now verified.');

} elseif ($action === 'unverify' && $target['role'] === 'landlord') {
    $note = post_text('note', 255);
    if ($note === '') {
        flash('error', 'Please write the reason. The landlord will see it.');
    } else {
        db_run('UPDATE users SET is_verified = 0, verification_note = ? WHERE id = ?', [$note, $userId]);
        notify($userId, 'Your verification was removed: ' . $note . ' Your rooms are hidden until you are verified again.', '/profile.php', 'alert');
        audit_log('landlord_unverified', $target['email'] . ': ' . $note);
        flash('success', 'Verification removed. The landlord can see the reason in the profile, and the rooms are hidden.');
    }

} elseif ($action === 'disable') {
    db_run('UPDATE users SET is_active = 0 WHERE id = ?', [$userId]);
    audit_log('user_disabled', $target['email']);
    flash('success', 'Account disabled.');

} elseif ($action === 'enable') {
    db_run('UPDATE users SET is_active = 1 WHERE id = ?', [$userId]);
    audit_log('user_enabled', $target['email']);
    flash('success', 'Account enabled.');

} else {
    abort(400, 'Unknown action.');
}
redirect('/admin/users.php?role=' . ($target['role'] === 'admin' ? 'admin' : 'all'));
