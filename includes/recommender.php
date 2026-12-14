<?php
// recommender.php - the room ranking algorithm. Written by hand, no library.
// This file does not touch the database, so it is easy to test (see tests/test_recommender.php).
//
// Idea:
//   1. Give every room a "fit" from 0 to 1 for five things: price, distance, type, facilities, rating.
//   2. Multiply each fit by the weight the tenant chose.
//   3. Compare the weighted room with the ideal room (all fits = 1) using cosine similarity.
//   4. Multiply by the weighted average fit. (Cosine alone would give 1.0 to a room that is
//      equally average everywhere, because cosine only compares the direction.)
//   5. Sort from the highest score to the lowest.

// ---------- Haversine: distance in km between two GPS points ----------
function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
}

// ---------- Fit scores (each returns a number from 0 to 1) ----------

// Full score if the rent is inside the budget. Over budget loses score until it reaches 0 at double the budget.
function fit_price(float $rent, float $budget): float
{
    if ($budget <= 0 || $rent <= $budget) {
        return 1.0;
    }
    return max(0.0, 1 - ($rent - $budget) / $budget);
}

// Closer is better. 0 km gives 1, the maximum distance gives 0.
function fit_distance(float $km, float $maxKm): float
{
    if ($maxKm <= 0) {
        return 1.0;
    }
    return max(0.0, 1 - $km / $maxKm);
}

function fit_type(string $roomType, string $wantedType): float
{
    return ($wantedType === '' || $wantedType === 'any' || $roomType === $wantedType) ? 1.0 : 0.0;
}

// Share of the wanted facilities that the room has. $wanted is a list like ['wifi', 'water'].
function fit_facilities(array $room, array $wanted): float
{
    if (count($wanted) === 0) {
        return 1.0;
    }
    $have = 0;
    foreach ($wanted as $facility) {
        if (!empty($room['has_' . $facility])) {
            $have++;
        }
    }
    return $have / count($wanted);
}

// Average rating out of 5. A room with no reviews gets a neutral 0.5.
function fit_rating($average, int $count): float
{
    if ($count <= 0 || $average === null) {
        return 0.5;
    }
    return min(1.0, max(0.0, (float) $average / 5));
}

// ---------- The score ----------

// $fits and $weights are lists of the same length, in the same order:
// [price, distance, type, facilities, rating]
// Returns the cosine similarity, the weighted mean fit, and the final score (cosine x mean).
function score_room(array $fits, array $weights): array
{
    $dot = 0.0;         // sum of w*w*f   (weighted room . weighted ideal room)
    $roomSquares = 0.0; // sum of (w*f)^2
    $idealSquares = 0.0; // sum of w^2
    $weightedFits = 0.0;
    $weightTotal = 0.0;

    foreach ($fits as $i => $f) {
        $w = $weights[$i];
        $dot += $w * $w * $f;
        $roomSquares += ($w * $f) ** 2;
        $idealSquares += $w ** 2;
        $weightedFits += $w * $f;
        $weightTotal += $w;
    }

    $lengths = sqrt($roomSquares) * sqrt($idealSquares);
    $cosine = $lengths > 0 ? $dot / $lengths : 0.0;
    $mean = $weightTotal > 0 ? $weightedFits / $weightTotal : 0.0;

    return ['cosine' => $cosine, 'mean' => $mean, 'score' => $cosine * $mean];
}

// ---------- Ranking a list of rooms ----------

// $rooms: rows from the database (rent, room_type, has_*, avg_rating, review_count, latitude, longitude ...)
// $prefs: the tenant_preferences row.  $landmark: the landmarks row, or null.
// Returns the same rooms with extra keys: score, cosine, mean, distance_km, reasons. Best room first.
function rank_rooms(array $rooms, array $prefs, ?array $landmark): array
{
    // Which facilities does the tenant want?
    $wanted = [];
    foreach (['wifi', 'parking', 'water', 'bath'] as $facility) {
        if (!empty($prefs['want_' . $facility])) {
            $wanted[] = $facility;
        }
    }
    $wantedType = (string) $prefs['room_type'];

    // A criterion that does not apply gets weight 0. Example: no landmark chosen means distance is ignored.
    $weights = [
        (float) $prefs['w_price'],
        $landmark !== null ? (float) $prefs['w_distance'] : 0.0,
        ($wantedType !== '' && $wantedType !== 'any') ? (float) $prefs['w_type'] : 0.0,
        count($wanted) > 0 ? (float) $prefs['w_facilities'] : 0.0,
        (float) $prefs['w_rating'],
    ];
    if (array_sum($weights) <= 0) {
        $weights = [1.0, 0.0, 0.0, 0.0, 0.0];    // nothing chosen: rank by price fit only
    }

    foreach ($rooms as &$room) {
        $distance = null;
        if ($landmark !== null) {
            $distance = haversine_km((float) $room['latitude'], (float) $room['longitude'],
                (float) $landmark['lat'], (float) $landmark['lng']);
        }
        $fits = [
            fit_price((float) $room['rent'], (float) $prefs['max_budget']),
            $distance !== null ? fit_distance($distance, (float) $prefs['max_distance_km']) : 1.0,
            fit_type($room['room_type'], $wantedType),
            fit_facilities($room, $wanted),
            fit_rating($room['avg_rating'], (int) $room['review_count']),
        ];
        $result = score_room($fits, $weights);

        $room['score'] = $result['score'];
        $room['cosine'] = $result['cosine'];
        $room['mean'] = $result['mean'];
        $room['distance_km'] = $distance;
        $room['reasons'] = explain_room($room, $fits, $weights, $prefs, $landmark, $wanted);
    }
    unset($room);

    // Highest score first. If two scores are equal, the cheaper room comes first.
    usort($rooms, function ($a, $b) {
        if (abs($a['score'] - $b['score']) > 1e-9) {
            return $b['score'] <=> $a['score'];
        }
        return $a['rent'] <=> $b['rent'];
    });
    return $rooms;
}

// ---------- Explanation: why did this room get its rank? ----------

// Returns ['good' => [...], 'bad' => [...]] with short sentences.
function explain_room(array $room, array $fits, array $weights, array $prefs, ?array $landmark, array $wanted): array
{
    $good = [];
    $bad = [];

    if ($weights[0] > 0) {
        if ($fits[0] >= 1) {
            $good[] = 'Within your budget';
        } else {
            $bad[] = rs($room['rent'] - $prefs['max_budget']) . ' over your budget';
        }
    }
    if ($weights[1] > 0 && $room['distance_km'] !== null) {
        $text = number_format($room['distance_km'], 1) . ' km from ' . $landmark['name'];
        if ($fits[1] >= 0.6) {
            $good[] = $text;
        } else {
            $bad[] = $text;
        }
    }
    if ($weights[2] > 0) {
        if ($fits[2] >= 1) {
            $good[] = 'Room type matches';
        } else {
            $bad[] = 'Different room type';
        }
    }
    if ($weights[3] > 0) {
        $missing = [];
        foreach ($wanted as $facility) {
            if (empty($room['has_' . $facility])) {
                $missing[] = $facility;
            }
        }
        if (count($missing) === 0) {
            $good[] = 'Has all the facilities you want';
        } else {
            $bad[] = 'No ' . implode(', ', $missing);
        }
    }
    if ($weights[4] > 0) {
        if ((int) $room['review_count'] > 0) {
            $text = 'Rated ' . number_format((float) $room['avg_rating'], 1) . '/5';
            if ($fits[4] >= 0.7) {
                $good[] = $text;
            } else {
                $bad[] = $text;
            }
        } else {
            $bad[] = 'No reviews yet';
        }
    }
    return ['good' => array_slice($good, 0, 3), 'bad' => array_slice($bad, 0, 2)];
}
