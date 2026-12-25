<?php
// search.php - search with filters. Tenants with saved preferences get "Best match" ranking.
require_once __DIR__ . '/includes/init.php';

$user = current_user();
$prefs = null;
if ($user && $user['role'] === 'tenant') {
    $prefs = db_one('SELECT * FROM tenant_preferences WHERE user_id = ?', [$user['id']]);
}

$areas = db_all('SELECT id, name FROM areas ORDER BY name');
$landmarks = db_all('SELECT id, name FROM landmarks ORDER BY name');
$types = room_types();
$facilityNames = ['wifi' => 'Wi-Fi', 'water' => '24h water', 'parking' => 'Parking', 'bath' => 'Attached bath'];

// ----- Read the filters from the address bar (GET) -----
$areaId = get_int('area');
$type = (string) ($_GET['room_type'] ?? '');
if (!isset($types[$type])) {
    $type = '';
}
$minRent = get_int('min_rent');
$maxRent = get_int('max_rent');
$mustHave = [];
foreach (array_keys($facilityNames) as $facility) {
    if (isset($_GET[$facility])) {
        $mustHave[] = $facility;
    }
}
// The landmark (college or office) is used to show distances.
$landmarkId = isset($_GET['landmark']) ? get_int('landmark') : (int) ($prefs['landmark_id'] ?? 0);
$landmark = $landmarkId > 0 ? db_one('SELECT * FROM landmarks WHERE id = ?', [$landmarkId]) : null;

// With no place chosen, the tenant can press "Use my location" and the browser sends lat and lng.
$origin = null;
if ($landmark === null && isset($_GET['lat'], $_GET['lng']) && is_numeric($_GET['lat']) && is_numeric($_GET['lng'])) {
    $originLat = (float) $_GET['lat'];
    $originLng = (float) $_GET['lng'];
    if ($originLat >= -90 && $originLat <= 90 && $originLng >= -180 && $originLng <= 180) {
        $origin = ['name' => 'your location', 'lat' => $originLat, 'lng' => $originLng];
    }
}
$target = $landmark ?? $origin;          // the place that every distance is measured from (or null)

$sortOptions = [
    'recommended' => 'Best match',
    'newest'      => 'Newest first',
    'rent_low'    => 'Rent: low to high',
    'rent_high'   => 'Rent: high to low',
    'rating'      => 'Top rated',
    'nearest'     => 'Nearest to my place (needs a place below)',
];
$sort = (string) ($_GET['sort'] ?? ($prefs ? 'recommended' : 'newest'));
if (!isset($sortOptions[$sort])) {
    $sort = 'newest';
}
if ($sort === 'recommended' && $prefs === null) {
    $sort = 'newest';
}
$nearestNeedsPlace = false;
if ($sort === 'nearest' && $target === null) {
    $sort = 'newest';
    $nearestNeedsPlace = true;          // tell the user why the list is not sorted by distance
}

// ----- Build the SQL. Only fixed text goes into the SQL, user values go in $params. -----
$where = ["r.status = 'approved'" . public_room_sql()];
$params = [];
if ($areaId > 0) {
    $where[] = 'r.area_id = ?';
    $params[] = $areaId;
}
if ($type !== '') {
    $where[] = 'r.room_type = ?';
    $params[] = $type;
}
if ($minRent > 0) {
    $where[] = 'r.rent >= ?';
    $params[] = $minRent;
}
if ($maxRent > 0) {
    $where[] = 'r.rent <= ?';
    $params[] = $maxRent;
}
foreach ($mustHave as $facility) {
    $where[] = 'r.has_' . $facility . ' = 1';       // $facility comes from our own fixed list
}
$rooms = db_all(room_select_sql() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY r.created_at DESC, r.id DESC', $params);

// ----- Rank or sort -----
if ($sort === 'recommended') {
    $rooms = rank_rooms($rooms, $prefs, $target);
} else {
    foreach ($rooms as &$room) {
        $room['distance_km'] = $target
            ? haversine_km((float) $room['latitude'], (float) $room['longitude'], (float) $target['lat'], (float) $target['lng'])
            : null;
    }
    unset($room);
    if ($sort === 'rent_low') {
        usort($rooms, fn($a, $b) => $a['rent'] <=> $b['rent']);
    } elseif ($sort === 'rent_high') {
        usort($rooms, fn($a, $b) => $b['rent'] <=> $a['rent']);
    } elseif ($sort === 'rating') {
        usort($rooms, fn($a, $b) => [(float) $b['avg_rating'], $b['review_count']] <=> [(float) $a['avg_rating'], $a['review_count']]);
    } elseif ($sort === 'nearest') {
        usort($rooms, fn($a, $b) => $a['distance_km'] <=> $b['distance_km']);
    }
    // 'newest' is already the order of the SQL query.
}

// ----- Pages (9 rooms per page) -----
$perPage = 9;
$total = count($rooms);
$pages = max(1, (int) ceil($total / $perPage));
$page = min(max(1, get_int('page', 1)), $pages);
$pageRooms = array_slice($rooms, ($page - 1) * $perPage, $perPage);

// Keeps the filters when the user clicks a page number.
$queryWithoutPage = $_GET;
unset($queryWithoutPage['page']);
$pageLink = function (int $n) use ($queryWithoutPage): string {
    return url('/search.php?' . http_build_query($queryWithoutPage + ['page' => $n]));
};

// Pins for the results map.
$pins = [];
foreach ($rooms as $room) {
    $pins[] = ['id' => (int) $room['id'], 'title' => $room['title'], 'rent' => (int) $room['rent'],
               'lat' => (float) $room['latitude'], 'lng' => (float) $room['longitude']];
}

$pageTitle = 'Find rooms';
$useMap = true;
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <h1>Find rooms</h1>
    <p class="muted"><?= $total ?> room<?= $total === 1 ? '' : 's' ?> found</p>
</div>

<?php if ($user && $user['role'] === 'tenant' && $prefs === null): ?>
    <div class="alert alert-info">Want rooms ranked for you? <a href="<?= url('/tenant/preferences.php') ?>">Set your preferences</a> (budget, college or office, what matters most).</div>
<?php elseif (!$user): ?>
    <div class="alert alert-info"><a href="<?= url('/register.php') ?>">Create a tenant account</a> to get rooms ranked by your own priorities.</div>
<?php endif; ?>

<div class="search-layout">
    <aside class="filters card">
        <form method="get" action="<?= url('/search.php') ?>">
            <div class="form-group">
                <label for="sort">Sort by</label>
                <select name="sort" id="sort">
                    <?php foreach ($sortOptions as $value => $label): ?>
                        <?php if ($value === 'recommended' && $prefs === null) { continue; } ?>
                        <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="area">Area</label>
                <select name="area" id="area">
                    <option value="">Any area</option>
                    <?php foreach ($areas as $area): ?>
                        <option value="<?= (int) $area['id'] ?>" <?= $areaId === (int) $area['id'] ? 'selected' : '' ?>><?= e($area['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="room_type">Room type</label>
                <select name="room_type" id="room_type">
                    <option value="">Any type</option>
                    <?php foreach ($types as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $type === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="min_rent">Min rent / month</label>
                    <input type="number" name="min_rent" id="min_rent" min="0" step="500" value="<?= $minRent > 0 ? $minRent : '' ?>">
                </div>
                <div class="form-group">
                    <label for="max_rent">Max rent / month</label>
                    <input type="number" name="max_rent" id="max_rent" min="0" step="500" value="<?= $maxRent > 0 ? $maxRent : '' ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="landmark">Distance from</label>
                <select name="landmark" id="landmark" data-landmark-select>
                    <option value="">Not selected</option>
                    <?php foreach ($landmarks as $place): ?>
                        <option value="<?= (int) $place['id'] ?>" <?= $landmarkId === (int) $place['id'] ? 'selected' : '' ?>><?= e($place['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="lat" id="loc_lat" value="<?= $origin ? e($origin['lat']) : '' ?>">
                <input type="hidden" name="lng" id="loc_lng" value="<?= $origin ? e($origin['lng']) : '' ?>">
                <button type="button" class="btn btn-outline btn-small btn-block" data-use-location><?= btn_label('locate', 'Use my location') ?></button>
                <?php if ($origin): ?><small class="muted">Distances are measured from your location.</small><?php endif; ?>
                <small class="muted" data-location-error hidden>We could not get your location. Please choose a place from the list.</small>
            </div>
            <div class="form-group">
                <label>Must have</label>
                <?php foreach ($facilityNames as $key => $label): ?>
                    <label class="check"><input type="checkbox" name="<?= e($key) ?>" value="1" <?= in_array($key, $mustHave, true) ? 'checked' : '' ?>> <?= e($label) ?></label>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Apply filters</button>
            <a class="btn btn-ghost btn-block" href="<?= url('/search.php') ?>">Clear</a>
        </form>
    </aside>

    <section class="results">
        <?php if ($total > 0): ?>
            <details class="map-panel" data-map-panel>
                <summary>Show results on the map</summary>
                <div class="map-search map-search-inline">
                    <input type="search" id="results-map-search" placeholder="Search a place on the map, e.g. Kalanki" autocomplete="off">
                    <button type="button" class="btn btn-outline btn-small" id="results-map-search-btn"><?= btn_label('search', 'Go') ?></button>
                </div>
                <ul class="map-results" id="results-map-list" hidden></ul>
                <div id="results-map" class="map" data-pins="<?= e(json_encode($pins, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                     data-base="<?= e(url('/room.php?id=')) ?>"></div>
            </details>
        <?php endif; ?>

        <?php if ($nearestNeedsPlace): ?>
            <div class="alert alert-info">To sort by <strong>nearest</strong>, choose a place under <em>Distance from</em> (a college or office) or press <em>Use my location</em>. Showing the newest rooms for now.</div>
        <?php endif; ?>

        <?php if ($sort === 'recommended'): ?>
            <p class="muted small">Ranked for you using your preferences. Each card shows why it ranked where it did.</p>
        <?php endif; ?>

        <?php if ($total === 0): ?>
            <div class="card empty-state">
                <h3>No rooms match these filters</h3>
                <p>Try a wider budget or remove some filters.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-rooms">
                <?php foreach ($pageRooms as $room) { render_room_card($room, $sort === 'recommended'); } ?>
            </div>
            <?php if ($pages > 1): ?>
                <nav class="pagination">
                    <?php for ($n = 1; $n <= $pages; $n++): ?>
                        <a href="<?= e($pageLink($n)) ?>" class="<?= $n === $page ? 'current' : '' ?>"><?= $n ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
