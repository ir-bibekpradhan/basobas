<?php
// login.php - log in with email and password.
require_once __DIR__ . '/includes/init.php';

$me = current_user();
if ($me) {
    redirect(dashboard_path($me['role']));
}

$error = '';
$email = '';

if (is_post()) {
    check_csrf();
    $email = strtolower(post_text('email', 150));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } elseif (is_locked_out($email)) {
        $error = 'Too many wrong attempts. Please wait ' . LOCKOUT_MINUTES . ' minutes and try again.';
    } else {
        $user = db_one('SELECT * FROM users WHERE email = ?', [$email]);

        // When the email does not exist we still run password_verify() on a dummy hash,
        // so an attacker cannot find out which emails are registered by measuring the response time.
        $dummyHash = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $passwordOk = password_verify($password, $user['password_hash'] ?? $dummyHash);
        // A disabled account gets the same message as a wrong password, so nobody can tell it exists.
        $ok = $user !== null && $passwordOk && (int) $user['is_active'] === 1;

        record_login_attempt($email, $ok);
        if ($ok && !(int) $user['email_verified']) {
            // Right password, but the email was never confirmed: send a new code and go to the verify page.
            $_SESSION['pending_user'] = (int) $user['id'];
            $result = otp_send($user);
            if ($result['ok'] && $result['demo_code']) {
                $_SESSION['demo_code'] = $result['demo_code'];
            }
            // otp_send() can refuse (for example "wait 60 seconds"). Then the code sent before is still valid.
            flash('info', $result['ok'] ? 'Please confirm your email first. We sent you a new code.'
                                        : 'Please confirm your email first. ' . $result['error'] . ' The code we sent before still works.');
            redirect('/verify_email.php');
        }
        if ($ok) {
            login_user($user);
            audit_log('login', '', (int) $user['id']);
            $next = $_SESSION['after_login'] ?? '';
            unset($_SESSION['after_login']);
            if ($next !== '' && is_local_path($next)) {
                header('Location: ' . $next);
                exit;
            }
            redirect(dashboard_path($user['role']));
        }
        $error = 'Wrong email or password.';
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-box card">
    <h1>Welcome back</h1>
    <p class="muted">Log in to see your ranked rooms and bookings.</p>
    <?php if ($error !== ''): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Log in</button>
    </form>
    <p class="muted center">New to Basobas? <a href="<?= url('/register.php') ?>">Create an account</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
