<?php
// landlord/room_form.php - add a new room, or edit one of your own rooms.
require_once __DIR__ . '/../includes/init.php';

$user = require_role('landlord');
if (!$user['is_verified']) {
    flash('error', 'You can add rooms after the admin verifies your ID.');
    redirect('/landlord/dashboard.php');
}

$areas = db_all('SELECT id, name, lat, lng FROM areas ORDER BY name');
$types = room_types();
$uploadFolder = __DIR__ . '/../uploads';

// ----- Edit mode: load the room, and make sure it belongs to this landlord -----
$roomId = is_post() ? post_int('room_id') : get_int('id');
$room = null;
if ($roomId > 0) {
    $room = db_one('SELECT * FROM rooms WHERE id = ? AND landlord_id = ?', [$roomId, $user['id']]);
    if ($room === null) {
        abort(404, 'Room not found.');
    }
}

$errors = [];
$form = $room ?? [
    'title' => '', 'description' => '', 'room_type' => 'single_room', 'rent' => '', 'area_id' => '', 'address' => '',
    'latitude' => '', 'longitude' => '', 'has_wifi' => 0, 'has_parking' => 0, 'has_water' => 0, 'has_bath' => 0,
];
$images = $roomId > 0 ? db_all('SELECT * FROM room_images WHERE room_id = ? ORDER BY id', [$roomId]) : [];

if (is_post()) {
    check_csrf();

    // ----- Delete one photo -----
    if (post_text('action', 20) === 'delete_image' && $room) {
        $image = db_one('SELECT * FROM room_images WHERE id = ? AND room_id = ?', [post_int('image_id'), $roomId]);
        if ($image) {
            db_run('DELETE FROM room_images WHERE id = ?', [$image['id']]);
            @unlink($uploadFolder . '/' . basename($image['filename']));
            flash('success', 'Photo removed.');
        }
        redirect('/landlord/room_form.php?id=' . $roomId);
    }

    // ----- Save the room -----
    $form = [
        'title' => post_text('title', 120), 'description' => post_text('description', 2000),
        'room_type' => post_text('room_type', 20), 'rent' => post_int('rent'), 'area_id' => post_int('area_id'),
        'address' => post_text('address', 200),
        'latitude' => is_numeric($_POST['latitude'] ?? null) ? (float) $_POST['latitude'] : null,
        'longitude' => is_numeric($_POST['longitude'] ?? null) ? (float) $_POST['longitude'] : null,
        'has_wifi' => post_checkbox('has_wifi'), 'has_parking' => post_checkbox('has_parking'),
        'has_water' => post_checkbox('has_water'), 'has_bath' => post_checkbox('has_bath'),
    ];

    if (mb_strlen($form['title']) < 5) {
        $errors[] = 'The title must have at least 5 characters.';
    }
    if (mb_strlen($form['description']) < 20) {
        $errors[] = 'Please describe the room in at least 20 characters.';
    }
    if (!isset($types[$form['room_type']])) {
        $errors[] = 'Please choose a room type.';
    }
    if ($form['rent'] < 1000 || $form['rent'] > 500000) {
        $errors[] = 'Rent must be between Rs 1,000 and Rs 500,000.';
    }
    if (!db_value('SELECT id FROM areas WHERE id = ?', [$form['area_id']])) {
        $errors[] = 'Please choose an area.';
    }
    if (mb_strlen($form['address']) < 5) {
        $errors[] = 'Please enter the address or a nearby landmark.';
    }
    // The pin must be inside Kathmandu valley. This catches a pin dropped by mistake far away.
    if ($form['latitude'] === null || $form['longitude'] === null
        || $form['latitude'] < 27.55 || $form['latitude'] > 27.85 || $form['longitude'] < 85.15 || $form['longitude'] > 85.60) {
        $errors[] = 'Click on the map to place the pin inside Kathmandu valley.';
    }

    // Photos
    $files = uploaded_files('images');
    if (count($images) + count($files) > MAX_IMAGES_PER_ROOM) {
        $errors[] = 'A room can have at most ' . MAX_IMAGES_PER_ROOM . ' photos.';
    }
    if (count($images) + count($files) === 0) {
        $errors[] = 'Please add at least one photo of the room.';
    }

    if (!$errors) {
        $savedImages = [];
        foreach ($files as $file) {
            $result = save_uploaded_image($file, $uploadFolder);
            if ($result['ok']) {
                $savedImages[] = $result;
            } else {
                $errors[] = $result['error'];
            }
        }
        if ($errors) {
            // One photo was bad, so remove the ones we already saved and let the user try again.
            foreach ($savedImages as $image) {
                @unlink($uploadFolder . '/' . $image['filename']);
            }
        }
    }

    if (!$errors) {
        $values = [$form['title'], $form['description'], $form['room_type'], $form['rent'], $form['area_id'], $form['address'],
                   $form['latitude'], $form['longitude'], $form['has_wifi'], $form['has_parking'], $form['has_water'], $form['has_bath']];
        if ($room) {
            // Any change sends the room back to the admin. This stops "bait and switch" after approval.
            db_run("UPDATE rooms SET title = ?, description = ?, room_type = ?, rent = ?, area_id = ?, address = ?,
                           latitude = ?, longitude = ?, has_wifi = ?, has_parking = ?, has_water = ?, has_bath = ?,
                           status = 'pending', admin_note = NULL WHERE id = ? AND landlord_id = ?",
                array_merge($values, [$roomId, $user['id']]));
        } else {
            db_run('INSERT INTO rooms (title, description, room_type, rent, area_id, address, latitude, longitude,
                                       has_wifi, has_parking, has_water, has_bath, landlord_id, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array_merge($values, [$user['id'], date('Y-m-d H:i:s')]));
            $roomId = (int) db()->lastInsertId();
        }
        foreach ($savedImages as $image) {
            db_run('INSERT INTO room_images (room_id, filename, image_hash, created_at) VALUES (?, ?, ?, ?)',
                [$roomId, $image['filename'], $image['hash'], date('Y-m-d H:i:s')]);
        }

        check_listing_fraud($roomId);                   // adds warnings for the admin if something looks wrong
        foreach (db_all("SELECT id FROM users WHERE role = 'admin'") as $admin) {
            notify((int) $admin['id'], 'Room "' . $form['title'] . '" is waiting for approval.');
        }
        audit_log($room ? 'room_edited' : 'room_created', 'Room #' . $roomId);
        flash('success', 'Saved. The admin will check your room before it appears in search.');
        redirect('/landlord/dashboard.php');
    }
}

$pageTitle = $room ? 'Edit room' : 'Add a room';
$useMap = true;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <h1><?= $room ? 'Edit room' : 'Add a room' ?></h1>
</div>
<?php if ($errors): ?>
    <div class="alert alert-error"><ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<?php if ($room): ?>
    <div class="alert alert-info">After you save, the room goes back to the admin for approval.</div>
<?php endif; ?>

<?php if ($images): ?>
    <div class="card">
        <h3>Current photos</h3>
        <div class="thumb-row">
            <?php foreach ($images as $image): ?>
                <form method="post" class="thumb-item" data-confirm="Remove this photo?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="room_id" value="<?= (int) $roomId ?>">
                    <input type="hidden" name="action" value="delete_image">
                    <input type="hidden" name="image_id" value="<?= (int) $image['id'] ?>">
                    <img src="<?= url('/uploads/' . e($image['filename'])) ?>" alt="">
                    <button type="submit" class="btn btn-ghost btn-small">Remove</button>
                </form>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="room_id" value="<?= (int) $roomId ?>">

    <div class="form-group">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" maxlength="120" value="<?= e($form['title']) ?>" placeholder="Sunny single room near Pulchowk Campus" required>
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="5" maxlength="2000" required><?= e($form['description']) ?></textarea>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label for="room_type">Room type</label>
            <select id="room_type" name="room_type">
                <?php foreach ($types as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $form['room_type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="rent">Monthly rent (Rs)</label>
            <input type="number" id="rent" name="rent" min="1000" max="500000" step="100" value="<?= e($form['rent']) ?>" required>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label for="area_id">Area</label>
            <select id="area_id" name="area_id" data-area-select required>
                <option value="">Choose area</option>
                <?php foreach ($areas as $area): ?>
                    <option value="<?= (int) $area['id'] ?>" data-lat="<?= e($area['lat']) ?>" data-lng="<?= e($area['lng']) ?>"
                        <?= (int) $form['area_id'] === (int) $area['id'] ? 'selected' : '' ?>><?= e($area['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="address">Address or nearby landmark</label>
            <input type="text" id="address" name="address" maxlength="200" value="<?= e($form['address']) ?>" required>
        </div>
    </div>

    <div class="form-group">
        <label>Facilities</label>
        <div class="check-row">
            <label class="check"><input type="checkbox" name="has_wifi" <?= $form['has_wifi'] ? 'checked' : '' ?>> Wi-Fi</label>
            <label class="check"><input type="checkbox" name="has_water" <?= $form['has_water'] ? 'checked' : '' ?>> 24-hour water</label>
            <label class="check"><input type="checkbox" name="has_parking" <?= $form['has_parking'] ? 'checked' : '' ?>> Parking</label>
            <label class="check"><input type="checkbox" name="has_bath" <?= $form['has_bath'] ? 'checked' : '' ?>> Attached bathroom</label>
        </div>
    </div>

    <div class="form-group">
        <label>Location (click on the map to place the pin)</label>
        <div id="picker-map" class="map" data-lat="<?= e($form['latitude']) ?>" data-lng="<?= e($form['longitude']) ?>"></div>
        <div class="form-row">
            <input type="text" id="latitude" name="latitude" value="<?= e($form['latitude']) ?>" placeholder="Latitude" readonly>
            <input type="text" id="longitude" name="longitude" value="<?= e($form['longitude']) ?>" placeholder="Longitude" readonly>
        </div>
    </div>

    <div class="form-group">
        <label for="images">Photos (JPG, PNG or WEBP, up to <?= MAX_IMAGES_PER_ROOM ?> photos, 2 MB each)</label>
        <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
    </div>

    <button type="submit" class="btn btn-primary btn-large">Save room</button>
    <a class="btn btn-ghost" href="<?= url('/landlord/dashboard.php') ?>">Cancel</a>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
