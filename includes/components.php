<?php
// components.php - small pieces of HTML that are used on many pages.

// A room card for the search results and the home page.
// $room needs the columns from room_select_sql(). Optional: distance_km, score, reasons.
function render_room_card(array $room, bool $showMatch = false): void
{
    $link = url('/room.php?id=' . (int) $room['id']);
    ?>
    <article class="room-card">
        <a href="<?= $link ?>" class="room-photo">
            <?php if (!empty($room['cover'])): ?>
                <img src="<?= url('/uploads/' . e($room['cover'])) ?>" alt="<?= e($room['title']) ?>" loading="lazy">
            <?php else: ?>
                <div class="photo-placeholder type-<?= e($room['room_type']) ?>"><?= e(room_type_label($room['room_type'])) ?></div>
            <?php endif; ?>
            <span class="badge badge-type"><?= e(room_type_label($room['room_type'])) ?></span>
            <?php if ($showMatch && isset($room['score'])): ?>
                <span class="badge badge-match"><?= round($room['score'] * 100) ?>% match</span>
            <?php endif; ?>
        </a>
        <div class="room-body">
            <div class="room-price"><?= rs($room['rent']) ?><small> / month</small></div>
            <h3><a href="<?= $link ?>"><?= e($room['title']) ?></a></h3>
            <p class="muted"><?= e($room['area_name']) ?>
                <?php if (isset($room['distance_km']) && $room['distance_km'] !== null): ?>
                    &middot; <?= number_format($room['distance_km'], 1) ?> km away
                <?php endif; ?>
            </p>
            <div class="tags">
                <?php if ($room['has_wifi']): ?><span class="tag">Wi-Fi</span><?php endif; ?>
                <?php if ($room['has_water']): ?><span class="tag">24h water</span><?php endif; ?>
                <?php if ($room['has_parking']): ?><span class="tag">Parking</span><?php endif; ?>
                <?php if ($room['has_bath']): ?><span class="tag">Attached bath</span><?php endif; ?>
            </div>
            <p class="rating"><?= render_stars($room['avg_rating'], (int) $room['review_count']) ?></p>
            <?php if ($showMatch && !empty($room['reasons'])): ?>
                <ul class="reasons">
                    <?php foreach ($room['reasons']['good'] as $text): ?>
                        <li class="good"><?= e($text) ?></li>
                    <?php endforeach; ?>
                    <?php foreach ($room['reasons']['bad'] as $text): ?>
                        <li class="bad"><?= e($text) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </article>
    <?php
}

// "4.2 (5 reviews)" with a star, or "No reviews yet".
function render_stars($average, int $count): string
{
    if ($count <= 0 || $average === null) {
        return '<span class="muted">No reviews yet</span>';
    }
    return '<span class="star">&#9733;</span> ' . number_format((float) $average, 1)
        . ' <span class="muted">(' . $count . ' review' . ($count === 1 ? '' : 's') . ')</span>';
}

// A coloured label for a booking or deposit status.
function status_badge(string $status): string
{
    $classes = [
        'pending' => 'warn', 'approved' => 'ok', 'completed' => 'ok', 'rejected' => 'bad', 'cancelled' => 'muted',
        'rented' => 'muted', 'unpaid' => 'warn', 'held' => 'info', 'released' => 'ok', 'refunded' => 'muted',
        'paid_direct' => 'ok', 'none' => 'muted', 'open' => 'bad', 'resolved' => 'ok',
    ];
    $class = $classes[$status] ?? 'muted';
    return '<span class="status status-' . $class . '">' . e(str_replace('_', ' ', $status)) . '</span>';
}
