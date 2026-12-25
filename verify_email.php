<?php
// verify_email.php - the user types the 6 digit code that was sent by email (OTP).
// Until the email is confirmed, the account cannot log in.
require_once __DIR__ . '/includes/init.php';

$pendingId = (int) ($_SESSION['pending_user'] ?? 0);
$user = $pendingId > 0 ? db_one('SELECT * FROM users WHERE id = ? AND is_active = 1', [$pendingId]) : null;
if ($user === null || (int) $user['email_verified'] === 1) {
    unset($_SESSION['pending_user'], $_SESSION['demo_code']);
    redirect('/login.php');
}

$error = '';
if (is_post()) {
    check_csrf();
    if (post_text('action', 10) === 'resend') {
        $result = otp_send($user);
        if ($result['ok']) {
            $_SESSION['demo_code'] = $result['demo_code'] ?? null;
            flash('success', 'A new code was sent to ' . mask_email($user['email']) . '.');
            redirect('/verify_email.php');
        }
        $error = $result['error'];
    } else {
        $code = preg_replace('/\D/', '', post_text('code', 12));
        $result = strlen($code) === 6 ? otp_check((int) $user['id'], $code) : 'wrong';
        if ($result === 'ok') {
            unset($_SESSION['pending_user'], $_SESSION['demo_code']);
            $user = db_one('SELECT * FROM users WHERE id = ?', [$user['id']]);
            login_user($user);
            audit_log('email_verified', $user['email'], (int) $user['id']);
            if ($user['role'] === 'landlord') {
                foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND is_active = 1") as $admin) {
                    notify((int) $admin['id'], 'New landlord "' . $user['name'] . '" is waiting for verification.',
                        '/admin/users.php?user=' . $user['id'], 'account');
                }
            }
            flash('success', $user['role'] === 'landlord'
                ? 'Email confirmed. The admin will now check your ID. You can add rooms after that.'
                : 'Email confirmed. Welcome to Basobas! Set your preferences to get ranked rooms.');
            redirect(dashboard_path($user['role']));
        }
        $messages = [
            'wrong'   => 'That code is not correct. Please check it and try again.',
            'expired' => 'That code has expired. Press "Send a new code".',
            'locked'  => 'Too many wrong tries for this code. Press "Send a new code".',
            'none'    => 'There is no active code. Press "Send a new code".',
        ];
        $error = $messages[$result];
    }
}

$pageTitle = 'Confirm your email';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-box card">
    <div class="icon-circle"><?= icon('shield', 28) ?></div>
    <h1>Confirm your email</h1>
    <p class="muted">We sent a 6 digit code to <strong><?= e(mask_email($user['email'])) ?></strong>. It is valid for <?= OTP_MINUTES ?> minutes.</p>

    <?php if (MAIL_MODE === 'demo' && !empty($_SESSION['demo_code'])): ?>
        <div class="alert alert-warn"><strong>Demo mode:</strong> no email server is set up, so no email was sent.
            Your code is <strong class="otp-demo"><?= e($_SESSION['demo_code']) ?></strong>.
            (To send real emails, see "Real emails" in the setup manual.)</div>
    <?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verify">
        <div class="form-group">
            <label for="code">Verification code</label>
            <input type="text" id="code" name="code" class="otp-input" inputmode="numeric" autocomplete="one-time-code"
                   maxlength="6" placeholder="000000" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary btn-block"><?= btn_label('check', 'Confirm email') ?></button>
    </form>
    <form method="post" class="center">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="resend">
        <button type="submit" class="btn btn-ghost"><?= btn_label('refresh', 'Send a new code') ?></button>
    </form>
    <p class="muted center small">Wrong email? <a href="<?= url('/register.php') ?>">Register again</a> with the right address.</p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
