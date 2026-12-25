<?php
// messages.php - a simple chat between the tenant and the landlord of one visit request.
// The admin can read it (for disputes) but cannot write. Messages are plain text.
require_once __DIR__ . '/includes/init.php';

$user = require_login();
$bookingId = is_post() ? post_int('booking_id') : get_int('booking_id');

$booking = db_one('SELECT b.*, r.title, r.landlord_id, t.name AS tenant_name, l.name AS landlord_name
                   FROM bookings b JOIN rooms r ON r.id = b.room_id
                   JOIN users t ON t.id = b.tenant_id JOIN users l ON l.id = r.landlord_id
                   WHERE b.id = ?', [$bookingId]);
$isTenant = $booking && (int) $booking['tenant_id'] === (int) $user['id'];
$isLandlord = $booking && (int) $booking['landlord_id'] === (int) $user['id'];
$isAdmin = $user['role'] === 'admin';
if ($booking === null || !($isTenant || $isLandlord || $isAdmin)) {
    abort(404, 'This conversation was not found.');
}

if (is_post()) {
    check_csrf();
    $body = post_text('body', 500);
    $sentLastHour = (int) db_value('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND created_at > ?',
        [$user['id'], date('Y-m-d H:i:s', time() - 3600)]);
    if ($isAdmin) {
        flash('error', 'The admin can read this conversation but cannot write in it.');
    } elseif ($body === '') {
        flash('error', 'Please write a message.');
    } elseif ($sentLastHour >= 30) {
        flash('error', 'You sent many messages in the last hour. Please wait a little.');
    } else {
        db_run('INSERT INTO messages (booking_id, sender_id, body, created_at) VALUES (?, ?, ?, ?)',
            [$bookingId, $user['id'], $body, date('Y-m-d H:i:s')]);
        $otherId = $isTenant ? (int) $booking['landlord_id'] : (int) $booking['tenant_id'];
        notify($otherId, $user['name'] . ' sent you a message about "' . $booking['title'] . '".', '/messages.php?booking_id=' . $bookingId, 'message');
    }
    redirect('/messages.php?booking_id=' . $bookingId . '#end');
}

$messages = db_all('SELECT m.*, u.name FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.booking_id = ? ORDER BY m.id', [$bookingId]);
$otherName = $isTenant ? $booking['landlord_name'] : $booking['tenant_name'];
$backLink = $isTenant ? '/tenant/dashboard.php?booking=' . $bookingId
          : ($isLandlord ? '/landlord/bookings.php?booking=' . $bookingId : '/admin/payments.php?booking=' . $bookingId);

$pageTitle = 'Messages';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Messages</h1>
        <p class="muted"><?= e($booking['title']) ?> &middot; Booking #<?= (int) $booking['id'] ?> &middot;
            <?= $isAdmin ? e($booking['tenant_name']) . ' and ' . e($booking['landlord_name']) : 'with ' . e($otherName) ?></p>
    </div>
    <a class="btn btn-outline" href="<?= url($backLink) ?>"><?= btn_label('back', 'Back to the booking') ?></a>
</div>

<div class="card chat">
    <div class="chat-log">
        <?php if (count($messages) === 0): ?>
            <p class="muted center">No messages yet. Say hello and ask about the room.</p>
        <?php endif; ?>
        <?php foreach ($messages as $m): ?>
            <div class="bubble <?= (int) $m['sender_id'] === (int) $user['id'] ? 'mine' : 'theirs' ?>">
                <?php if ((int) $m['sender_id'] !== (int) $user['id']): ?><strong><?= e($m['name']) ?></strong><?php endif; ?>
                <p><?= e($m['body']) ?></p>
                <small><?= e(fmt_datetime($m['created_at'])) ?></small>
            </div>
        <?php endforeach; ?>
        <span id="end"></span>
    </div>
    <?php if ($isAdmin): ?>
        <p class="muted small center">You are reading this as an admin.</p>
    <?php else: ?>
        <form method="post" class="chat-form">
            <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= (int) $bookingId ?>">
            <input type="text" name="body" maxlength="500" placeholder="Write a message (max 500 characters)" required autocomplete="off">
            <button type="submit" class="btn btn-primary"><?= btn_label('send', 'Send') ?></button>
        </form>
        <p class="muted small">Please keep the conversation here. Do not pay money outside Basobas before you have seen the room.</p>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
