<?php
// profile.php - the user's own account: details, password, and (for landlords) the ID verification status.
require_once __DIR__ . '/includes/init.php';

$user = require_login();
$errors = [];

if (is_post()) {
    check_csrf();
    $action = post_text('action', 20);

    if ($action === 'details') {
        $name = post_text('name', 100);
        $phone = post_text('phone', 15);
        if (mb_strlen($name) < 3) {
            $errors[] = 'Please enter your full name.';
        }
        if (!valid_phone($phone)) {
            $errors[] = 'Enter a Nepali mobile number, for example 9812345678.';
        }
        if (!$errors) {
            db_run('UPDATE users SET name = ?, phone = ? WHERE id = ?', [$name, $phone, $user['id']]);
            audit_log('profile_updated', '');
            flash('success', 'Your details were saved.');
            redirect('/profile.php');
        }

    } elseif ($action === 'password') {
        $current = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
        $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
        $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
        if (!password_verify($current, $user['password_hash'])) {
            $errors[] = 'Your current password is not correct.';
        } elseif (!valid_password($new)) {
            $errors[] = 'The new password must be at least 8 characters and contain a letter and a number.';
        } elseif ($new !== $confirm) {
            $errors[] = 'The two new passwords do not match.';
        }
        if (!$errors) {
            db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_BCRYPT), $user['id']]);
            session_regenerate_id(true);
            audit_log('password_changed', '');
            flash('success', 'Your password was changed.');
            redirect('/profile.php');
        }

    } elseif ($action === 'resubmit_id' && $user['role'] === 'landlord' && !$user['is_verified']) {
        $file = $_FILES['id_document'] ?? null;
        if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Please choose a photo of your ID document.';
        } else {
            $saved = save_uploaded_image($file, __DIR__ . '/private/ids');
            if (!$saved['ok']) {
                $errors[] = $saved['error'];
            } else {
                db_run('UPDATE users SET id_document = ?, verification_note = NULL WHERE id = ?', [$saved['filename'], $user['id']]);
                foreach (db_all("SELECT id FROM users WHERE role = 'admin' AND is_active = 1") as $admin) {
                    notify((int) $admin['id'], 'Landlord "' . $user['name'] . '" sent a new ID document to check.',
                        '/admin/users.php?user=' . $user['id'], 'account');
                }
                audit_log('id_resubmitted', '');
                flash('success', 'Your ID was sent. The admin will check it soon.');
                redirect('/profile.php');
            }
        }
    }
    $user = current_user();       // show the saved values again after an error
}

$pageTitle = 'My profile';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1>My profile</h1>
    <a class="btn btn-outline" href="<?= url(dashboard_path($user['role'])) ?>"><?= btn_label('back', 'Dashboard') ?></a>
</div>
<?php if ($errors): ?>
    <div class="alert alert-error"><ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if ($user['role'] === 'landlord'): ?>
    <div class="card verify-card <?= $user['is_verified'] ? 'verify-ok' : 'verify-wait' ?>">
        <div class="verify-head">
            <span class="icon-circle"><?= icon($user['is_verified'] ? 'shield' : 'alert', 24) ?></span>
            <div>
                <h3><?= $user['is_verified'] ? 'Your account is verified' : 'Your account is not verified' ?></h3>
                <p class="muted">
                    <?php if ($user['is_verified']): ?>
                        You can add rooms and your approved rooms are visible to tenants.
                    <?php elseif (!empty($user['verification_note'])): ?>
                        The admin removed your verification. <strong>Reason:</strong> <?= e($user['verification_note']) ?>
                    <?php elseif (!empty($user['id_document'])): ?>
                        Your ID document is waiting for the admin to check it.
                    <?php else: ?>
                        You have not sent an ID document yet.
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <?php if (!$user['is_verified']): ?>
            <ul class="small muted">
                <li>You cannot add new rooms until you are verified again.</li>
                <li>Your approved rooms are hidden from tenants until then. Visits that are already booked stay as they are.</li>
            </ul>
            <form method="post" enctype="multipart/form-data" class="inline-upload">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="resubmit_id">
                <div class="form-group">
                    <label for="id_document"><?= empty($user['id_document']) ? 'Upload your ID document (photo)' : 'Upload a new ID document (photo)' ?></label>
                    <input type="file" id="id_document" name="id_document" accept="image/jpeg,image/png,image/webp" required>
                </div>
                <button type="submit" class="btn btn-primary"><?= btn_label('upload', 'Send for checking') ?></button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <h3>Account details</h3>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="details">
            <div class="form-group">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" value="<?= e($user['name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Mobile number</label>
                <input type="text" id="phone" name="phone" value="<?= e($user['phone']) ?>" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="text" value="<?= e($user['email']) ?>" readonly>
                <small class="muted"><?= $user['email_verified'] ? 'Email confirmed.' : 'Email not confirmed.' ?> Account type: <?= e($user['role']) ?>.</small>
            </div>
            <button type="submit" class="btn btn-primary"><?= btn_label('check', 'Save details') ?></button>
        </form>
    </div>

    <div class="card">
        <h3>Change password</h3>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <div class="form-group">
                <label for="current">Current password</label>
                <input type="password" id="current" name="current" required autocomplete="current-password">
            </div>
            <div class="form-group">
                <label for="new">New password</label>
                <input type="password" id="new" name="new" required autocomplete="new-password">
            </div>
            <div class="form-group">
                <label for="confirm">Confirm new password</label>
                <input type="password" id="confirm" name="confirm" required autocomplete="new-password">
                <small class="muted">At least 8 characters, with a letter and a number.</small>
            </div>
            <button type="submit" class="btn btn-primary"><?= btn_label('lock', 'Change password') ?></button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
