<?php
// admin/admin_new.php - an existing admin creates another admin account.
// Admins cannot register on the public site. To be safe, the admin must type their OWN password again.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');
$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if (is_post()) {
    check_csrf();
    $old['name'] = post_text('name', 100);
    $old['email'] = strtolower(post_text('email', 150));
    $old['phone'] = post_text('phone', 15);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
    $mine = is_string($_POST['my_password'] ?? null) ? $_POST['my_password'] : '';

    if (!password_verify($mine, $admin['password_hash'])) {
        $errors[] = 'Your own password is not correct.';
    }
    if (mb_strlen($old['name']) < 3) {
        $errors[] = 'Please enter the full name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!valid_phone($old['phone'])) {
        $errors[] = 'Enter a Nepali mobile number, for example 9812345678.';
    }
    if (!valid_password($password)) {
        $errors[] = 'The new password must be at least 8 characters and contain a letter and a number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }
    if (!$errors && db_value('SELECT id FROM users WHERE email = ?', [$old['email']])) {
        $errors[] = 'This email is already used by another account.';
    }

    if (!$errors) {
        // The email is treated as confirmed, because an admin created the account.
        db_run("INSERT INTO users (name, email, phone, password_hash, role, is_verified, email_verified, register_ip, created_at)
                VALUES (?, ?, ?, ?, 'admin', 1, 1, ?, ?)",
            [$old['name'], $old['email'], $old['phone'], password_hash($password, PASSWORD_BCRYPT), client_ip(), date('Y-m-d H:i:s')]);
        $newId = (int) db()->lastInsertId();
        audit_log('admin_created', 'New admin #' . $newId . ' ' . $old['email']);
        flash('success', 'Admin account created for ' . $old['name'] . '. Give them the password in person and ask them to change it in their profile.');
        redirect('/admin/users.php?role=admin&user=' . $newId);
    }
}

$pageTitle = 'Add an admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Add an admin</h1>
    <a class="btn btn-outline" href="<?= url('/admin/users.php?role=admin') ?>"><?= btn_label('back', 'Users') ?></a>
</div>
<div class="auth-box card">
    <div class="alert alert-warn">An admin can approve rooms, verify landlords, move deposits and see private ID photos. Only add people you trust.</div>
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-group"><label for="name">Full name</label>
            <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" required></div>
        <div class="form-group"><label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required></div>
        <div class="form-group"><label for="phone">Mobile number</label>
            <input type="text" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="98XXXXXXXX" required></div>
        <div class="form-row">
            <div class="form-group"><label for="password">Password for the new admin</label>
                <input type="password" id="password" name="password" required autocomplete="new-password"></div>
            <div class="form-group"><label for="confirm">Confirm password</label>
                <input type="password" id="confirm" name="confirm" required autocomplete="new-password"></div>
        </div>
        <div class="form-group"><label for="my_password">Your own password (to confirm it is you)</label>
            <input type="password" id="my_password" name="my_password" required autocomplete="current-password"></div>
        <button type="submit" class="btn btn-primary btn-block"><?= btn_label('plus', 'Create admin') ?></button>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
