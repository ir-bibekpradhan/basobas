<?php
// index.php - home page: search box, newest rooms and how it works.
require_once __DIR__ . '/includes/init.php';

$pageTitle = 'Find a room in Kathmandu valley';
$areas = db_all('SELECT id, name FROM areas ORDER BY name');
$latest = db_all(room_select_sql() . " WHERE r.status = 'approved' " . public_room_sql() . " ORDER BY r.created_at DESC, r.id DESC LIMIT 8");
$roomCount = (int) db_value("SELECT COUNT(*) FROM rooms r WHERE r.status = 'approved' " . public_room_sql());
$areaCount = (int) db_value("SELECT COUNT(DISTINCT r.area_id) FROM rooms r WHERE r.status = 'approved' " . public_room_sql());

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <h1>Find a room that fits <span class="accent">your life</span></h1>
    <p>Tell us your budget and your college or office. Basobas ranks verified rooms in Kathmandu valley for you.</p>
    <form class="hero-form" method="get" action="<?= url('/search.php') ?>">
        <div class="field">
            <label for="area">Area</label>
            <select name="area" id="area">
                <option value="">Any area</option>
                <?php foreach ($areas as $area): ?>
                    <option value="<?= (int) $area['id'] ?>"><?= e($area['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="room_type">Room type</label>
            <select name="room_type" id="room_type">
                <option value="">Any type</option>
                <?php foreach (room_types() as $value => $label): ?>
                    <option value="<?= e($value) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="max_rent">Max rent per month (Rs)</label>
            <input type="number" name="max_rent" id="max_rent" min="1000" step="500" placeholder="e.g. 10000">
        </div>
        <button type="submit" class="btn btn-primary btn-large">Search rooms</button>
    </form>
    <p class="hero-stats"><strong><?= $roomCount ?></strong> verified rooms &middot; <strong><?= $areaCount ?></strong> areas</p>
</section>

<section class="section">
    <div class="section-head">
        <h2>Newest rooms</h2>
        <a href="<?= url('/search.php') ?>">See all rooms &rarr;</a>
    </div>
    <?php if (count($latest) === 0): ?>
        <div class="card empty-state"><p>No rooms have been listed yet.</p></div>
    <?php else: ?>
        <div class="grid grid-rooms">
            <?php foreach ($latest as $room) { render_room_card($room); } ?>
        </div>
    <?php endif; ?>
</section>

<section class="section">
    <h2>How Basobas works</h2>
    <div class="grid grid-4 steps">
        <div class="card step"><span class="step-number">1</span><h3>Tell us what matters</h3>
            <p>Set your budget, your college or office, and how important price, distance and facilities are to you.</p></div>
        <div class="card step"><span class="step-number">2</span><h3>Get ranked rooms</h3>
            <p>Every room gets a match score, and we show the reasons so you can trust the ranking.</p></div>
        <div class="card step"><span class="step-number">3</span><h3>Book a visit</h3>
            <p>Choose a time slot. Two people can never get the same slot.</p></div>
        <div class="card step"><span class="step-number">4</span><h3>Pay a safe deposit</h3>
            <p>Pay with eSewa. Basobas holds the deposit until the visit is done, then releases it.</p></div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
