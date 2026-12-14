<?php
// test_recommender.php - checks the ranking algorithm without a database or a browser.
// Run it from the project folder:   php tests/test_recommender.php
// (With XAMPP: C:\xampp\php\php.exe tests\test_recommender.php)

require_once __DIR__ . '/../includes/recommender.php';
// rs() is used in the explanations; the real one lives in functions.php. A tiny copy is enough here.
if (!function_exists('rs')) {
    function rs($amount): string { return 'Rs ' . number_format((float) $amount); }
}

$passed = 0;
$failed = 0;

function check(string $name, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  PASS  $name\n";
    } else {
        $failed++;
        echo "  FAIL  $name\n";
    }
}

function near(float $a, float $b, float $tolerance = 0.0006): bool
{
    return abs($a - $b) <= $tolerance;
}

echo "Haversine distance\n";
check('same point is 0 km', near(haversine_km(27.70, 85.30, 27.70, 85.30), 0.0));
check('(27.70, 85.30) to (27.68, 85.33) is about 3.7 km', near(haversine_km(27.70, 85.30, 27.68, 85.33), 3.70, 0.05));
check('distance is the same in both directions',
    near(haversine_km(27.70, 85.30, 27.68, 85.33), haversine_km(27.68, 85.33, 27.70, 85.30), 1e-9));

echo "Fit scores\n";
check('price inside budget is 1', fit_price(9000, 10000) === 1.0);
check('price 1000 over a 10000 budget is 0.9', near(fit_price(11000, 10000), 0.9, 1e-9));
check('price at double the budget is 0', fit_price(20000, 10000) === 0.0);
check('distance 1 km with 5 km limit is 0.8', near(fit_distance(1, 5), 0.8, 1e-9));
check('distance beyond the limit is 0', fit_distance(7, 5) === 0.0);
check('type match is 1, mismatch is 0', fit_type('flat', 'flat') === 1.0 && fit_type('flat', 'hostel') === 0.0);
check('type "any" always matches', fit_type('flat', 'any') === 1.0);
check('wifi only when wifi and water wanted is 0.5', near(fit_facilities(['has_wifi' => 1, 'has_water' => 0], ['wifi', 'water']), 0.5, 1e-9));
check('nothing wanted gives 1', fit_facilities([], []) === 1.0);
check('rating 4.0 is 0.8', near(fit_rating(4.0, 3), 0.8, 1e-9));
check('no reviews is a neutral 0.5', fit_rating(null, 0) === 0.5);

echo "Score (worked example from the proposal slides)\n";
$weights = [0.30, 0.30, 0.15, 0.15, 0.10];
$a = score_room([1.0, 0.8, 1, 0.5, 0.8], $weights);
$b = score_room([0.9, 0.9, 0, 1, 0.9], $weights);
$c = score_room([1.0, 0.2, 1, 1, 0.5], $weights);
check('Room A: cosine 0.985, mean 0.845, final 0.832', near($a['cosine'], 0.985) && near($a['mean'], 0.845) && near($a['score'], 0.832));
check('Room B: cosine 0.950, mean 0.780, final 0.741', near($b['cosine'], 0.950) && near($b['mean'], 0.780) && near($b['score'], 0.741));
check('Room C: cosine 0.868, mean 0.710, final 0.616', near($c['cosine'], 0.868) && near($c['mean'], 0.710) && near($c['score'], 0.616));
check('ranking order is A, B, C', $a['score'] > $b['score'] && $b['score'] > $c['score']);

$average = score_room([0.5, 0.5, 0.5, 0.5, 0.5], $weights);
check('an evenly average room has cosine 1.0 but final score 0.5', near($average['cosine'], 1.0) && near($average['score'], 0.5));
$perfect = score_room([1, 1, 1, 1, 1], $weights);
check('a perfect room scores 1.0', near($perfect['score'], 1.0));
$empty = score_room([0, 0, 0, 0, 0], $weights);
check('a room that fits nothing scores 0 (no division by zero)', $empty['score'] === 0.0);

echo "rank_rooms()\n";
$landmark = ['name' => 'Test Campus', 'lat' => 27.70, 'lng' => 85.30];
$prefs = [
    'max_budget' => 10000, 'max_distance_km' => 5, 'room_type' => 'single_room',
    'want_wifi' => 1, 'want_parking' => 0, 'want_water' => 1, 'want_bath' => 0,
    'w_price' => 30, 'w_distance' => 30, 'w_type' => 15, 'w_facilities' => 15, 'w_rating' => 10,
];
$rooms = [
    ['id' => 1, 'rent' => 6000, 'room_type' => 'single_room', 'has_wifi' => 1, 'has_water' => 1, 'latitude' => 27.76, 'longitude' => 85.36, 'avg_rating' => null, 'review_count' => 0],
    ['id' => 2, 'rent' => 9000, 'room_type' => 'single_room', 'has_wifi' => 1, 'has_water' => 0, 'latitude' => 27.71, 'longitude' => 85.30, 'avg_rating' => 4.0, 'review_count' => 3],
    ['id' => 3, 'rent' => 12000, 'room_type' => 'hostel', 'has_wifi' => 0, 'has_water' => 0, 'latitude' => 27.76, 'longitude' => 85.36, 'avg_rating' => 2.0, 'review_count' => 2],
];
$ranked = rank_rooms($rooms, $prefs, $landmark);
check('the close, in-budget, right-type room ranks first', $ranked[0]['id'] === 2);
check('the room with the wrong type and over budget ranks last', $ranked[2]['id'] === 3);
check('every ranked room has a score between 0 and 1', $ranked[0]['score'] <= 1 && $ranked[2]['score'] >= 0);
check('reasons are produced', count($ranked[0]['reasons']['good']) > 0);

// Without a landmark the distance weight is ignored, so only the other criteria decide.
$noLandmark = rank_rooms($rooms, $prefs, null);
check('without a landmark no distance is calculated', $noLandmark[0]['distance_km'] === null);

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
