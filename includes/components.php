<?php
// components.php - small pieces of HTML that are used on many pages.

// Inline SVG icons (simple outline shapes in the style of Feather icons, MIT licence). No icon library is loaded.
// Use: echo icon('bell');  The icon takes the colour of the text around it.
function icon(string $name, int $size = 20): string
{
    static $paths = [
        'bell'     => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'home'     => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'user'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'heart'    => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'plus'     => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'sliders'  => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'message'  => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
        'trash'    => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'check'    => '<polyline points="20 6 9 17 4 12"/>',
        'x'        => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'edit'     => '<path d="M17 3a2.83 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'pin'      => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'video'    => '<polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'refresh'  => '<polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>',
        'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'send'     => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'back'     => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'card'     => '<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
        'alert'    => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'locate'   => '<circle cx="12" cy="12" r="3"/><line x1="12" y1="2" x2="12" y2="6"/><line x1="12" y1="18" x2="12" y2="22"/><line x1="2" y1="12" x2="6" y2="12"/><line x1="18" y1="12" x2="22" y2="12"/>',
    ];
    $inner = $paths[$name] ?? '';
    return '<svg class="icon" xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
         . 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}

// A button-like link or label with an icon: btn_label('trash', 'Delete')
function btn_label(string $iconName, string $text): string
{
    return icon($iconName, 17) . '<span>' . e($text) . '</span>';
}

// Icon for a notification, chosen by its kind.
function notice_icon(string $kind): string
{
    $names = ['booking' => 'calendar', 'payment' => 'card', 'room' => 'home', 'account' => 'user', 'message' => 'message', 'alert' => 'alert'];
    return icon($names[$kind] ?? 'bell', 20);
}

// A room card for the search results and the home page. The whole card is clickable.
// $room needs the columns from room_select_sql(). Optional: distance_km, score, reasons.
function render_room_card(array $room, bool $showMatch = false): void
{
    $link = url('/room.php?id=' . (int) $room['id']);
    ?>
    <article class="room-card">
        <div class="room-photo">
            <?php if (!empty($room['cover'])): ?>
                <img src="<?= url('/uploads/' . e($room['cover'])) ?>" alt="" loading="lazy">
            <?php else: ?>
                <div class="photo-placeholder type-<?= e($room['room_type']) ?>"><?= e(room_type_label($room['room_type'])) ?></div>
            <?php endif; ?>
            <span class="badge badge-type"><?= e(room_type_label($room['room_type'])) ?></span>
            <?php if ($showMatch && isset($room['score'])): ?>
                <span class="badge badge-match"><?= round($room['score'] * 100) ?>% match</span>
            <?php endif; ?>
        </div>
        <div class="room-body">
            <div class="room-price"><?= rs($room['rent']) ?><small> / month</small></div>
            <h3><a class="card-link" href="<?= $link ?>"><?= e($room['title']) ?></a></h3>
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
        'paid_direct' => 'ok', 'none' => 'muted', 'open' => 'bad', 'resolved' => 'ok', 'deleted' => 'muted',
    ];
    $class = $classes[$status] ?? 'muted';
    return '<span class="status status-' . $class . '">' . e(str_replace('_', ' ', $status)) . '</span>';
}

// A row of filter buttons. $options is ['value' => 'Label', ...]. The chosen one is $current. $param is the GET name.
function filter_chips(array $options, string $current, string $param = 'f', array $counts = []): void
{
    echo '<div class="chips">';
    foreach ($options as $value => $label) {
        $active = (string) $value === $current ? ' active' : '';
        $count = isset($counts[$value]) ? ' <span class="chip-count">' . (int) $counts[$value] . '</span>' : '';
        echo '<a class="chip' . $active . '" href="' . e(keep_query([$param => $value === 'all' ? '' : $value, 'page' => ''])) . '">' . e($label) . $count . '</a>';
    }
    echo '</div>';
}
