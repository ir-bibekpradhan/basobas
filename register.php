<?php
// register.php - create a tenant or landlord account. Admin accounts can never be created here.
require_once __DIR__ . '/includes/init.php';

$me = current_user();
if ($me) {
    redirect(dashboard_path($me['role']));
}

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'tenant'];

if (is_post()) {
    check_csrf();
    $old['name'] = post_text('name', 100);
    $old['email'] = strtolower(post_text('email', 150));
    $old['phone'] = post_text('phone', 15);
    $old['role'] = post_text('role', 10);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';

    // ----- Validation -----
    if (mb_strlen($old['name']) < 3) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!valid_phone($old['phone'])) {
        $errors[] = 'Enter a Nepali mobile number, for example 9812345678.';
    }
    if (!in_array($old['role'], ['tenant', 'landlord'], true)) {
        $errors[] = 'Please choose tenant or landlord.';
    }
    if (!valid_password($password)) {
        $errors[] = 'Password must be at least 8 characters and contain a letter and a number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    // Landlords must upload a photo of an ID (citizenship card or similar). The admin checks it.
    $idFile = null;
    if ($old['role'] === 'landlord') {
        $idFile = $_FILES['id_document'] ?? null;
        if ($idFile === null || $idFile['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Landlords must upload a photo of an ID document.';
        }
    }

    // Limit sign-ups from one IP address, to slow down fake accounts.
    if (!$errors) {
        $recent = (int) db_value('SELECT COUNT(*) FROM users WHERE register_ip = ? AND created_at > ?',
            [client_ip(), date('Y-m-d H:i:s', time() - 3600)]);
        if ($recent >= MAX_REGISTER_PER_HOUR) {
            $errors[] = 'Too many accounts were created from your network. Please try again later.';
        }
    }
    // An email that is already used is refused, unless its owner never confirmed it. Then the registration
    // is simply started again (nobody lost anything, because the old one could not log in).
    $existing = $errors ? null : db_one('SELECT id, email_verified FROM users WHERE email = ?', [$old['email']]);
    if ($existing && (int) $existing['email_verified'] === 1) {
        $errors[] = 'This email is already registered. Try logging in.';
    }

    // Save the ID photo in the private folder (the web server does not serve it directly).
    $idName = null;
    if (!$errors && $idFile !== null) {
        $saved = save_uploaded_image($idFile, __DIR__ . '/private/ids');
        if ($saved['ok']) {
            $idName = $saved['filename'];
        } else {
            $errors[] = $saved['error'];
        }
    }

    // ----- Create the account -----
    if (!$errors) {
        try {
            if ($existing) {
                db_run('UPDATE users SET name = ?, phone = ?, password_hash = ?, role = ?, id_document = ?, register_ip = ?
                        WHERE id = ? AND email_verified = 0',
                    [$old['name'], $old['phone'], password_hash($password, PASSWORD_BCRYPT), $old['role'], $idName, client_ip(), $existing['id']]);
                $newId = (int) $existing['id'];
            } else {
                db_run('INSERT INTO users (name, email, phone, password_hash, role, id_document, register_ip, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$old['name'], $old['email'], $old['phone'], password_hash($password, PASSWORD_BCRYPT),
                     $old['role'], $idName, client_ip(), date('Y-m-d H:i:s')]);
                $newId = (int) db()->lastInsertId();
            }
        } catch (PDOException $ex) {
            // Two people registering the same email at the same moment end up here.
            $errors[] = 'This email is already registered. Try logging in.';
        }
    }
    if (!$errors) {
        // The account exists but cannot log in until the email is confirmed with the code we send now.
        audit_log('register', $old['role'] . ': ' . $old['email'], $newId);
        $user = db_one('SELECT * FROM users WHERE id = ?', [$newId]);
        $_SESSION['pending_user'] = $newId;
        $result = otp_send($user);
        if ($result['ok'] && $result['demo_code']) {
            $_SESSION['demo_code'] = $result['demo_code'];
        }
        flash($result['ok'] ? 'success' : 'error', $result['ok']
            ? 'Account created. Enter the code we sent to ' . mask_email($old['email']) . '.'
            : 'Account created, but ' . lcfirst($result['error']));
        redirect('/verify_email.php');
    }
}

$pageTitle = 'Create an account';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-box card">
    <h1>Create your account</h1>
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul>
            <?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label>I want to</label>
            <div class="choice-row">
                <label class="choice"><input type="radio" name="role" value="tenant" <?= $old['role'] === 'tenant' ? 'checked' : '' ?> data-role-choice> Find a room (tenant)</label>
                <label class="choice"><input type="radio" name="role" value="landlord" <?= $old['role'] === 'landlord' ? 'checked' : '' ?> data-role-choice> List a room (landlord)</label>
            </div>
        </div>
        <div class="form-group">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
        </div>
        <div class="form-group">
            <label for="phone">Mobile number</label>
            <input type="text" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="98XXXXXXXX" required>
        </div>
        <div class="form-group" data-landlord-only <?= $old['role'] === 'landlord' ? '' : 'hidden' ?>>
            <label for="id_document">ID document photo (citizenship card, license ...)</label>
            <input type="file" id="id_document" name="id_document" accept="image/jpeg,image/png,image/webp">
            <small class="muted">Only the admin can see it. It is used to verify that you are a real person.</small>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm">Confirm password</label>
                <input type="password" id="confirm" name="confirm" required>
            </div>
        </div>
        <small class="muted">At least 8 characters, with a letter and a number.</small>
        <button type="submit" class="btn btn-primary btn-block">Create account</button>
    </form>
    <p class="muted center">Already have an account? <a href="<?= url('/login.php') ?>">Log in</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
