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
if ($target['role'] === 'admin' && in_array($action, ['disable', 'enable'], true)) {
    abort(403, 'Admin accounts cannot be disabled here.');       // protects against locking everyone out
}

if ($action === 'verify' && $target['role'] === 'landlord') {
    db_run('UPDATE users SET is_verified = 1 WHERE id = ?', [$userId]);
    notify($userId, 'Your ID was verified. You can now add rooms.');
    audit_log('landlord_verified', $target['email']);
    flash('success', $target['name'] . ' is now verified.');

} elseif ($action === 'unverify' && $target['role'] === 'landlord') {
    db_run('UPDATE users SET is_verified = 0 WHERE id = ?', [$userId]);
    audit_log('landlord_unverified', $target['email']);
    flash('success', 'Verification removed.');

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
redirect('/admin/users.php?role=' . $target['role']);
