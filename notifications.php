<?php
// notifications.php - messages from the system. Click one to open the exact booking or room it is about.
require_once __DIR__ . '/includes/init.php';

$user = require_login();
$filter = (string) ($_GET['f'] ?? 'all');
if (!in_array($filter, ['all', 'unread'], true)) {
    $filter = 'all';
}

$counts = [
    'all'    => (int) db_value('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$user['id']]),
    'unread' => (int) db_value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']]),
];
$sql = 'SELECT * FROM notifications WHERE user_id = ?' . ($filter === 'unread' ? ' AND is_read = 0' : '') . ' ORDER BY id DESC LIMIT 100';
$items = db_all($sql, [$user['id']]);

// "5 minutes ago", "Yesterday, 3:20 PM" ...
function time_ago(string $dateTime): string
{
    $seconds = time() - strtotime($dateTime);
    if ($seconds < 60) {
        return 'Just now';
    }
    if ($seconds < 3600) {
        return floor($seconds / 60) . ' min ago';
    }
    if ($seconds < 86400) {
        return floor($seconds / 3600) . ' hour' . (floor($seconds / 3600) == 1 ? '' : 's') . ' ago';
    }
    return date('d M Y, h:i A', strtotime($dateTime));
}

$pageTitle = 'Notifications';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1>Notifications</h1>
    <div class="head-links">
        <?php if ($counts['unread'] > 0): ?>
            <form method="post" action="<?= url('/notification_action.php') ?>" class="inline-form">
                <?= csrf_field() ?><input type="hidden" name="action" value="read_all">
                <button class="btn btn-outline" type="submit"><?= btn_label('check', 'Mark all as read') ?></button>
            </form>
        <?php endif; ?>
        <?php if ($counts['all'] > 0): ?>
            <form method="post" action="<?= url('/notification_action.php') ?>" class="inline-form" data-confirm="Delete ALL your notifications?">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete_all">
                <button class="btn btn-danger-outline" type="submit"><?= btn_label('trash', 'Delete all') ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php filter_chips(['all' => 'All', 'unread' => 'Unread'], $filter, 'f', $counts); ?>

<?php if (count($items) === 0): ?>
    <div class="card empty-state">
        <div class="icon-circle"><?= icon('bell', 28) ?></div>
        <h3><?= $filter === 'unread' ? 'You are all caught up' : 'No notifications yet' ?></h3>
        <p><?= $filter === 'unread' ? 'There is nothing new.' : 'Messages about your visits, deposits and rooms will appear here.' ?></p>
    </div>
<?php else: ?>
    <div class="notice-cards">
        <?php foreach ($items as $item): ?>
            <div class="notice <?= $item['is_read'] ? '' : 'unread' ?>">
                <form method="post" action="<?= url('/notification_action.php') ?>" class="notice-main">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="open">
                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                    <button type="submit" class="notice-button">
                        <span class="notice-icon kind-<?= e($item['kind']) ?>"><?= notice_icon($item['kind']) ?></span>
                        <span class="notice-text">
                            <span class="notice-message"><?= e($item['message']) ?></span>
                            <small class="muted"><?= e(time_ago($item['created_at'])) ?><?= $item['link'] ? ' &middot; Click to open' : '' ?></small>
                        </span>
                        <?php if (!$item['is_read']): ?><span class="dot" title="Unread"></span><?php endif; ?>
                    </button>
                </form>
                <form method="post" action="<?= url('/notification_action.php') ?>" class="notice-delete">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                    <button type="submit" class="icon-button danger" title="Delete this notification" aria-label="Delete this notification"><?= icon('trash', 18) ?></button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
