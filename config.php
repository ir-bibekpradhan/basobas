<?php
// config.php - all settings are in this one file.
// With a default XAMPP install you do not need to change anything,
// as long as the project folder is named "basobas" inside htdocs.

// ----- Database (XAMPP default: user "root", empty password) -----
define('DB_HOST', 'localhost');
define('DB_PORT', getenv('BASOBAS_DB_PORT') ?: '3306');
define('DB_NAME', 'basobas');
define('DB_USER', 'root');
define('DB_PASS', '');

// ----- Website address -----
// BASE_URL is the folder name after localhost. If you rename the project folder, change it here.
define('BASE_URL', getenv('BASOBAS_BASE_URL') !== false ? getenv('BASOBAS_BASE_URL') : '/basobas');
// SITE_ORIGIN is used to build the return links for eSewa.
define('SITE_ORIGIN', getenv('BASOBAS_ORIGIN') ?: 'http://localhost');

// Set to true while you are developing to see PHP errors on the page.
define('DEBUG', getenv('BASOBAS_DEBUG') === '1');

// ----- Security settings -----
define('SESSION_TIMEOUT', 1800);      // log out after 30 minutes of no activity
define('MAX_LOGIN_ATTEMPTS', 5);      // wrong passwords allowed per email ...
define('LOCKOUT_MINUTES', 15);        // ... within this many minutes
define('MAX_REGISTER_PER_HOUR', 5);   // sign-ups allowed per IP address per hour
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);   // 2 MB per image
define('MAX_IMAGES_PER_ROOM', 5);

// ----- Booking and deposit rules -----
define('VISIT_MINUTES', 30);          // one visit slot is 30 minutes
define('VISIT_DAYS_AHEAD', 14);       // a visit can be booked up to 14 days ahead
define('DEPOSIT_PERCENT', 10);        // deposit = 10% of one month's rent
define('SERVICE_FEE_PERCENT', 5);     // Basobas keeps 5% of the deposit when it is released
define('AUTO_RELEASE_HOURS', 48);     // deposit is released 48 hours after the visit if nobody complains

// ----- eSewa SANDBOX (test mode, no real money) -----
// These test values are published by eSewa for developers. Do not use real keys in this file.
define('ESEWA_FORM_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');
define('ESEWA_STATUS_URL', getenv('BASOBAS_ESEWA_STATUS_URL') ?: 'https://rc.esewa.com.np/api/epay/transaction/status/');   // the environment value is only used by automated tests
define('ESEWA_PRODUCT_CODE', 'EPAYTEST');
define('ESEWA_SECRET', '8gBm/:&EnhH.1/q');
