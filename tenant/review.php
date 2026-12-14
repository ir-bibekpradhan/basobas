<?php
// tenant/review.php - a tenant can review a room only after a completed visit, once per booking.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');
$bookingId = is_post() ? post_int('booking_id') : get_int('booking_id');

$booking = db_one("SELECT b.*, r.title FROM bookings b JOIN rooms r ON r.id = b.room_id
                   WHERE b.id = ? AND b.tenant_id = ? AND b.status = 'completed'", [$bookingId, $user['id']]);
if ($booking === null) {
    abort(403, 'You can only review a room after a completed visit.');
}
if (db_value('SELECT id FROM reviews WHERE booking_id = ?', [$bookingId])) {
    flash('info', 'You already reviewed this visit.');
    redirect('/tenant/dashboard.php');
}

$errors = [];
$rating = 5;
$comment = '';

if (is_post()) {
    check_csrf();
    $rating = post_int('rating');
    $comment = post_text('comment', 500);
    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Please choose a rating from 1 to 5.';
    }
    if (mb_strlen($comment) < 10) {
        $errors[] = 'Please write at least 10 characters.';
    }
    if (!$errors) {
        try {
            db_run('INSERT INTO reviews (room_id, tenant_id, booking_id, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$booking['room_id'], $user['id'], $bookingId, $rating, $comment, date('Y-m-d H:i:s')]);
        } catch (PDOException $ex) {
            // The UNIQUE key on booking_id stops a double submit.
            flash('info', 'You already reviewed this visit.');
            redirect('/tenant/dashboard.php');
        }
        audit_log('review_added', 'Room #' . $booking['room_id']);
        flash('success', 'Thank you for your review.');
        redirect('/room.php?id=' . (int) $booking['room_id']);
    }
}

$pageTitle = 'Write a review';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-box card">
    <h1>Review: <?= e($booking['title']) ?></h1>
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="booking_id" value="<?= (int) $bookingId ?>">
        <div class="form-group">
            <label for="rating">Rating</label>
            <select name="rating" id="rating">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>" <?= $rating === $i ? 'selected' : '' ?>><?= $i ?> - <?= ['', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'][$i] ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="comment">Your experience</label>
            <textarea name="comment" id="comment" rows="5" maxlength="500" required><?= e($comment) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Submit review</button>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
