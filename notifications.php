<?php
// notifications.php - messages from the system (approvals, bookings, payments).
require_once __DIR__ . '/includes/init.php';

$user = require_login();
$items = db_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$user['id']]);
// Opening the page marks everything as read (after we loaded the list, so new ones still look new).
db_run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$user['id']]);

$pageTitle = 'Notifications';
require __DIR__ . '/includes/header.php';
?>
<h1>Notifications</h1>
<?php if (count($items) === 0): ?>
    <div class="card empty-state"><p>You have no notifications yet.</p></div>
<?php else: ?>
    <div class="card">
        <ul class="notice-list">
            <?php foreach ($items as $item): ?>
                <li class="<?= $item['is_read'] ? '' : 'unread' ?>">
                    <span><?= e($item['message']) ?></span>
                    <small class="muted"><?= e(fmt_datetime($item['created_at'])) ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
