<?php
// tenant/preferences.php - the tenant tells us what matters. These values drive the ranking.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');
$landmarks = db_all("SELECT id, name, type FROM landmarks ORDER BY type, name");
$types = room_types();

// Default values for a tenant who has not saved anything yet.
$prefs = db_one('SELECT * FROM tenant_preferences WHERE user_id = ?', [$user['id']]) ?? [
    'landmark_id' => null, 'max_budget' => 10000, 'max_distance_km' => 5.0, 'room_type' => 'any',
    'want_wifi' => 0, 'want_parking' => 0, 'want_water' => 0, 'want_bath' => 0,
    'w_price' => 30, 'w_distance' => 30, 'w_type' => 15, 'w_facilities' => 15, 'w_rating' => 10,
];
$errors = [];

if (is_post()) {
    check_csrf();
    $landmarkId = post_int('landmark_id');
    $budget = post_int('max_budget');
    $distance = is_numeric($_POST['max_distance_km'] ?? null) ? (float) $_POST['max_distance_km'] : 0.0;
    $roomType = post_text('room_type', 20);

    if ($landmarkId > 0 && !db_value('SELECT id FROM landmarks WHERE id = ?', [$landmarkId])) {
        $errors[] = 'Please choose a place from the list.';
    }
    if ($budget < 1000 || $budget > 500000) {
        $errors[] = 'Budget must be between Rs 1,000 and Rs 500,000.';
    }
    if ($distance < 0.5 || $distance > 30) {
        $errors[] = 'Maximum distance must be between 0.5 and 30 km.';
    }
    if ($roomType !== 'any' && !isset($types[$roomType])) {
        $errors[] = 'Please choose a room type.';
    }

    // Weights are sliders from 0 to 100. We clamp them in case someone changes the form.
    $weights = [];
    foreach (['price', 'distance', 'type', 'facilities', 'rating'] as $name) {
        $weights[$name] = max(0, min(100, post_int('w_' . $name)));
    }

    if (!$errors) {
        db_run('INSERT INTO tenant_preferences
                  (user_id, landmark_id, max_budget, max_distance_km, room_type, want_wifi, want_parking, want_water, want_bath,
                   w_price, w_distance, w_type, w_facilities, w_rating)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE landmark_id = VALUES(landmark_id), max_budget = VALUES(max_budget),
                  max_distance_km = VALUES(max_distance_km), room_type = VALUES(room_type), want_wifi = VALUES(want_wifi),
                  want_parking = VALUES(want_parking), want_water = VALUES(want_water), want_bath = VALUES(want_bath),
                  w_price = VALUES(w_price), w_distance = VALUES(w_distance), w_type = VALUES(w_type),
                  w_facilities = VALUES(w_facilities), w_rating = VALUES(w_rating)',
            [$user['id'], $landmarkId > 0 ? $landmarkId : null, $budget, $distance, $roomType,
             post_checkbox('want_wifi'), post_checkbox('want_parking'), post_checkbox('want_water'), post_checkbox('want_bath'),
             $weights['price'], $weights['distance'], $weights['type'], $weights['facilities'], $weights['rating']]);
        flash('success', 'Preferences saved. Your search results are now ranked for you.');
        redirect('/search.php?sort=recommended');
    }
    // Show what the user typed again if there was an error.
    $prefs = array_merge($prefs, [
        'landmark_id' => $landmarkId, 'max_budget' => $budget, 'max_distance_km' => $distance, 'room_type' => $roomType,
        'want_wifi' => post_checkbox('want_wifi'), 'want_parking' => post_checkbox('want_parking'),
        'want_water' => post_checkbox('want_water'), 'want_bath' => post_checkbox('want_bath'),
        'w_price' => $weights['price'], 'w_distance' => $weights['distance'], 'w_type' => $weights['type'],
        'w_facilities' => $weights['facilities'], 'w_rating' => $weights['rating'],
    ]);
}

$sliders = [
    'price'      => ['Price', 'How important is staying within your budget?'],
    'distance'   => ['Distance', 'How important is being close to your college or office?'],
    'type'       => ['Room type', 'How important is the exact room type?'],
    'facilities' => ['Facilities', 'How important are the facilities you ticked?'],
    'rating'     => ['Reviews', 'How important are good ratings from other tenants?'],
];

$pageTitle = 'My preferences';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1>My preferences</h1>
    <p class="muted">Basobas uses these to rank rooms for you. You can change them any time.</p>
</div>
<?php if ($errors): ?>
    <div class="alert alert-error"><ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" class="pref-layout">
    <?= csrf_field() ?>
    <div class="card">
        <h3>What are you looking for?</h3>
        <div class="form-group">
            <label for="landmark_id">My college or office</label>
            <select name="landmark_id" id="landmark_id">
                <option value="0">Not selected (distance is ignored)</option>
                <?php foreach ($landmarks as $place): ?>
                    <option value="<?= (int) $place['id'] ?>" <?= (int) $prefs['landmark_id'] === (int) $place['id'] ? 'selected' : '' ?>><?= e($place['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="max_budget">Monthly budget (Rs)</label>
                <input type="number" name="max_budget" id="max_budget" min="1000" max="500000" step="500" value="<?= (int) $prefs['max_budget'] ?>" required>
            </div>
            <div class="form-group">
                <label for="max_distance_km">Furthest I can travel (km)</label>
                <input type="number" name="max_distance_km" id="max_distance_km" min="0.5" max="30" step="0.5" value="<?= e($prefs['max_distance_km']) ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label for="room_type">Room type</label>
            <select name="room_type" id="room_type">
                <option value="any">Any type</option>
                <?php foreach ($types as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $prefs['room_type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Facilities I want</label>
            <label class="check"><input type="checkbox" name="want_wifi" <?= $prefs['want_wifi'] ? 'checked' : '' ?>> Wi-Fi</label>
            <label class="check"><input type="checkbox" name="want_water" <?= $prefs['want_water'] ? 'checked' : '' ?>> 24-hour water</label>
            <label class="check"><input type="checkbox" name="want_parking" <?= $prefs['want_parking'] ? 'checked' : '' ?>> Parking</label>
            <label class="check"><input type="checkbox" name="want_bath" <?= $prefs['want_bath'] ? 'checked' : '' ?>> Attached bathroom</label>
        </div>
    </div>

    <div class="card">
        <h3>What matters most?</h3>
        <p class="muted small">Move each slider from 0 (does not matter) to 100 (very important).</p>
        <?php foreach ($sliders as $key => [$label, $help]): ?>
            <div class="form-group slider">
                <label for="w_<?= e($key) ?>"><?= e($label) ?> <output data-output-for="w_<?= e($key) ?>"><?= (int) $prefs['w_' . $key] ?></output></label>
                <input type="range" min="0" max="100" step="5" name="w_<?= e($key) ?>" id="w_<?= e($key) ?>" value="<?= (int) $prefs['w_' . $key] ?>" data-range>
                <small class="muted"><?= e($help) ?></small>
            </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary btn-block">Save and see my ranked rooms</button>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
