<?php
// config.php - all settings are in this one file.
// With a default XAMPP install you do not need to change anything,
// as long as the project folder is named "basobas" inside htdocs.

// Optional file for secrets such as the email password. It is never committed to Git
// (see .gitignore). Anything defined there wins over the defaults below.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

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
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);          // 2 MB per image
define('MAX_IMAGES_PER_ROOM', 5);
define('MAX_VIDEO_BYTES', 15 * 1024 * 1024);          // 15 MB per video. With 5 photos this fits XAMPP's 40 MB upload limit (see the setup manual)
define('MAX_VIDEOS_PER_ROOM', 2);

// ----- Email verification (OTP) -----
define('OTP_MINUTES', 10);            // a code is valid for 10 minutes
define('OTP_MAX_ATTEMPTS', 5);        // wrong tries before the code is locked
define('OTP_RESEND_SECONDS', 60);     // wait this long before asking for a new code
define('OTP_MAX_PER_HOUR', 5);        // codes that can be sent to one user per hour

// MAIL_MODE 'demo' sends no email. The code is shown on the screen, so the project works without an email server.
// MAIL_MODE 'smtp' sends a real email through your SMTP server. Put the settings in config.local.php
// (see docs/SETUP_MANUAL.md, "Real emails"). Never use 'demo' on a real website.
defined('MAIL_MODE') || define('MAIL_MODE', 'demo');
defined('SMTP_HOST') || define('SMTP_HOST', 'smtp.gmail.com');
defined('SMTP_PORT') || define('SMTP_PORT', 587);
defined('SMTP_SECURE') || define('SMTP_SECURE', 'tls');       // 'tls' (port 587), 'ssl' (port 465) or 'none'
defined('SMTP_USER') || define('SMTP_USER', '');
defined('SMTP_PASS') || define('SMTP_PASS', '');
defined('MAIL_FROM') || define('MAIL_FROM', 'no-reply@basobas.local');
defined('MAIL_FROM_NAME') || define('MAIL_FROM_NAME', 'Basobas');

// ----- Booking and deposit rules -----
define('VISIT_MINUTES', 30);          // one visit slot is 30 minutes
define('VISIT_DAYS_AHEAD', 14);       // a visit can be booked up to 14 days ahead
define('DEPOSIT_PERCENT', 10);        // deposit = 10% of one month's rent
define('SERVICE_FEE_PERCENT', 5);     // Basobas keeps 5% of the deposit. The LANDLORD pays it (it is taken from the payout).
define('AUTO_RELEASE_HOURS', 48);     // deposit is released 48 hours after the visit if nobody complains
define('AREA_PIN_MAX_KM', 5);         // the map pin must be within 5 km of the chosen area

// ----- eSewa SANDBOX (test mode, no real money) -----
// These test values are published by eSewa for developers. Do not use real keys in this file.
define('ESEWA_FORM_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');
define('ESEWA_STATUS_URL', getenv('BASOBAS_ESEWA_STATUS_URL') ?: 'https://rc.esewa.com.np/api/epay/transaction/status/');   // the environment value is only used by automated tests
define('ESEWA_PRODUCT_CODE', 'EPAYTEST');
define('ESEWA_SECRET', '8gBm/:&EnhH.1/q');

// PAYMENT_MODE decides where the tenant pays:
//   'auto'  = real eSewa test site when this computer can reach it, otherwise the built-in DEMO payment page
//   'esewa' = always the real eSewa. If eSewa cannot be reached the payment fails. Use this for anything real.
//   'demo'  = always the built-in demo payment page (no internet needed, for presentations)
// The demo page is NOT eSewa. It exists so the deposit flow can be shown when college Wi-Fi blocks eSewa.
defined('PAYMENT_MODE') || define('PAYMENT_MODE', getenv('BASOBAS_PAYMENT_MODE') ?: 'auto');
// ESEWA_STATUS_CHECK 'required' = a payment is accepted only if eSewa's status API says COMPLETE.
// 'if_reachable' = if the status API cannot be reached, the signed result from eSewa is accepted (test mode only).
defined('ESEWA_STATUS_CHECK') || define('ESEWA_STATUS_CHECK', getenv('BASOBAS_STATUS_CHECK') ?: 'if_reachable');
// Optional proxy for the server's calls to eSewa, for example 'http://proxy.college.edu.np:8080'. Leave empty if unsure.
defined('ESEWA_PROXY') || define('ESEWA_PROXY', '');
