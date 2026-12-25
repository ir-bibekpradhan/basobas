<?php
// init.php - every page starts with this file. It loads the settings and helpers and starts the session.

date_default_timezone_set('Asia/Kathmandu');

require_once __DIR__ . '/../config.php';

// Show errors only while developing (DEBUG in config.php).
ini_set('display_errors', DEBUG ? '1' : '0');
error_reporting(E_ALL);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/recommender.php';
require_once __DIR__ . '/fraud.php';
require_once __DIR__ . '/deposits.php';
require_once __DIR__ . '/esewa.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/otp.php';
require_once __DIR__ . '/booking.php';
require_once __DIR__ . '/components.php';

send_security_headers();
start_secure_session();
