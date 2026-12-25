<?php
// otp.php - email verification with a one-time code (OTP).
// The 6 digit code is stored hashed (like a password), expires after OTP_MINUTES,
// and is locked after OTP_MAX_ATTEMPTS wrong tries.

// Send a new code to the user's email.
// Returns ['ok' => true, 'demo_code' => '123456' or null] or ['ok' => false, 'error' => '...'].
function otp_send(array $user): array
{
    $now = time();
    $last = db_value('SELECT created_at FROM email_otps WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$user['id']]);
    if ($last && $now - strtotime($last) < OTP_RESEND_SECONDS) {
        $wait = OTP_RESEND_SECONDS - ($now - strtotime($last));
        return ['ok' => false, 'error' => 'Please wait ' . $wait . ' seconds before asking for a new code.'];
    }
    $lastHour = (int) db_value('SELECT COUNT(*) FROM email_otps WHERE user_id = ? AND created_at > ?',
        [$user['id'], date('Y-m-d H:i:s', $now - 3600)]);
    if ($lastHour >= OTP_MAX_PER_HOUR) {
        return ['ok' => false, 'error' => 'Too many codes were requested. Please try again in an hour.'];
    }

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    db_run('UPDATE email_otps SET used = 1 WHERE user_id = ? AND used = 0', [$user['id']]);     // older codes stop working
    db_run('INSERT INTO email_otps (user_id, code_hash, expires_at, created_at) VALUES (?, ?, ?, ?)',
        [$user['id'], password_hash($code, PASSWORD_BCRYPT), date('Y-m-d H:i:s', $now + OTP_MINUTES * 60), date('Y-m-d H:i:s', $now)]);

    $sent = send_mail($user['email'], 'Your Basobas verification code',
        "Hello " . $user['name'] . ",\n\nYour Basobas verification code is: $code\n\n"
        . "It is valid for " . OTP_MINUTES . " minutes. If you did not create a Basobas account, ignore this email.\n");
    if (!$sent) {
        return ['ok' => false, 'error' => 'The email could not be sent. Check the email settings in config.local.php.'];
    }
    return ['ok' => true, 'demo_code' => MAIL_MODE === 'demo' ? $code : null];
}

// Check the code the user typed. Returns 'ok', 'wrong', 'expired', 'locked' or 'none'.
function otp_check(int $userId, string $code): string
{
    $otp = db_one('SELECT * FROM email_otps WHERE user_id = ? AND used = 0 ORDER BY id DESC LIMIT 1', [$userId]);
    if ($otp === null) {
        return 'none';
    }
    if (strtotime($otp['expires_at']) < time()) {
        return 'expired';
    }
    if ((int) $otp['attempts'] >= OTP_MAX_ATTEMPTS) {
        return 'locked';
    }
    db_run('UPDATE email_otps SET attempts = attempts + 1 WHERE id = ?', [$otp['id']]);
    if (!password_verify($code, $otp['code_hash'])) {
        return 'wrong';
    }
    db_run('UPDATE email_otps SET used = 1 WHERE id = ?', [$otp['id']]);
    db_run('UPDATE users SET email_verified = 1 WHERE id = ?', [$userId]);
    return 'ok';
}

// "ram.thapa@gmail.com" -> "r********a@gmail.com" (shown on the verify page)
function mask_email(string $email): string
{
    [$name, $domain] = explode('@', $email, 2) + ['', ''];
    if (strlen($name) <= 2) {
        return substr($name, 0, 1) . '*@' . $domain;
    }
    return $name[0] . str_repeat('*', min(8, strlen($name) - 2)) . substr($name, -1) . '@' . $domain;
}
