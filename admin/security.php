<?php
// admin/security.php - login attempts, and who is locked out right now. The admin can unlock someone.
require_once __DIR__ . '/../includes/init.php';

$admin = require_role('admin');

// Old attempts are of no use, so keep only the last 30 days.
db_run('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 30 * 86400)]);
$since = date('Y-m-d H:i:s', time() - LOCKOUT_MINUTES * 60);

if (is_post()) {
    check_csrf();
    $action = post_text('action', 20);
    if ($action === 'unlock_email') {
        $email = post_text('email', 150);
        db_run('DELETE FROM login_attempts WHERE email = ? AND success = 0 AND created_at > ?', [$email, $since]);
        audit_log('login_unlocked', $email);
        flash('success', $email . ' can log in again.');
    } elseif ($action === 'unlock_ip') {
        $ip = post_text('ip', 45);
        db_run('DELETE FROM login_attempts WHERE ip = ? AND success = 0 AND created_at > ?', [$ip, $since]);
        audit_log('login_unlocked', 'IP ' . $ip);
        flash('success', 'The address ' . $ip . ' can log in again.');
    }
    redirect('/admin/security.php');
}

$lockedEmails = db_all('SELECT email, COUNT(*) AS fails, MAX(created_at) AS last_try FROM login_attempts
                        WHERE success = 0 AND created_at > ? GROUP BY email HAVING fails >= ? ORDER BY last_try DESC',
    [$since, MAX_LOGIN_ATTEMPTS]);
$lockedIps = db_all('SELECT ip, COUNT(*) AS fails, MAX(created_at) AS last_try FROM login_attempts
                     WHERE success = 0 AND created_at > ? GROUP BY ip HAVING fails >= ? ORDER BY last_try DESC',
    [$since, MAX_LOGIN_ATTEMPTS * 4]);
$attempts = db_all('SELECT a.*, u.id AS user_id FROM login_attempts a LEFT JOIN users u ON u.email = a.email ORDER BY a.id DESC LIMIT 100');
$failedToday = (int) db_value('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND created_at > ?', [date('Y-m-d H:i:s', time() - 86400)]);

$pageTitle = 'Login security';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>Login security</h1>
    <a class="btn btn-outline" href="<?= url('/admin/dashboard.php') ?>"><?= btn_label('back', 'Dashboard') ?></a>
</div>
<p class="muted">An email is locked for <?= LOCKOUT_MINUTES ?> minutes after <?= MAX_LOGIN_ATTEMPTS ?> wrong passwords. An address is locked after <?= MAX_LOGIN_ATTEMPTS * 4 ?>
    wrong passwords from the same place. <strong><?= $failedToday ?></strong> failed attempts in the last 24 hours.</p>

<h2>Locked right now</h2>
<?php if (!$lockedEmails && !$lockedIps): ?>
    <div class="card empty-state"><p>Nobody is locked out.</p></div>
<?php else: ?>
    <div class="card table-card">
        <table class="table">
            <thead><tr><th>Locked</th><th>Wrong tries</th><th>Last try</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($lockedEmails as $row): ?>
                <tr>
                    <td data-label="Locked">Email <strong><?= e($row['email']) ?></strong></td>
                    <td data-label="Wrong tries"><?= (int) $row['fails'] ?></td>
                    <td data-label="Last try"><?= e(fmt_datetime($row['last_try'])) ?></td>
                    <td class="row-actions">
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?><input type="hidden" name="action" value="unlock_email"><input type="hidden" name="email" value="<?= e($row['email']) ?>">
                            <button class="btn btn-small btn-success" type="submit"><?= btn_label('lock', 'Unlock') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php foreach ($lockedIps as $row): ?>
                <tr>
                    <td data-label="Locked">Address <strong><?= e($row['ip']) ?></strong></td>
                    <td data-label="Wrong tries"><?= (int) $row['fails'] ?></td>
                    <td data-label="Last try"><?= e(fmt_datetime($row['last_try'])) ?></td>
                    <td class="row-actions">
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?><input type="hidden" name="action" value="unlock_ip"><input type="hidden" name="ip" value="<?= e($row['ip']) ?>">
                            <button class="btn btn-small btn-success" type="submit"><?= btn_label('lock', 'Unlock') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<h2>Latest login attempts</h2>
<div class="card table-card">
    <table class="table">
        <thead><tr><th>When</th><th>Email</th><th>User</th><th>Address</th><th>Result</th></tr></thead>
        <tbody>
        <?php foreach ($attempts as $a): ?>
            <tr>
                <td data-label="When"><?= e(fmt_datetime($a['created_at'])) ?></td>
                <td data-label="Email"><?= e($a['email']) ?></td>
                <td data-label="User"><?= $a['user_id'] ? '<code>#' . (int) $a['user_id'] . '</code>' : '<span class="muted">no such account</span>' ?></td>
                <td data-label="Address"><?= e($a['ip']) ?></td>
                <td data-label="Result"><?= $a['success'] ? '<span class="status status-ok">Success</span>' : '<span class="status status-bad">Failed</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$attempts): ?><tr><td colspan="5" class="muted">No attempts recorded.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
