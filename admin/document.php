<?php
// admin/document.php - shows a landlord's ID photo. Only the admin can open it.
// The photos are kept in /private, which the web server blocks, so this script is the only way to see them.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');

$target = db_one("SELECT id_document FROM users WHERE id = ? AND role = 'landlord'", [get_int('user_id')]);
if ($target === null || empty($target['id_document'])) {
    abort(404, 'No document found.');
}

$path = __DIR__ . '/../private/ids/' . basename($target['id_document']);    // basename() blocks "../" tricks
$info = is_file($path) ? @getimagesize($path) : false;
if ($info === false) {
    abort(404, 'The document file is missing.');
}

audit_log('id_document_viewed', 'User #' . get_int('user_id'));
header('Content-Type: ' . $info['mime']);
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store');
readfile($path);
