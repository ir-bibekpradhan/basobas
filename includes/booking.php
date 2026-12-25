<?php
// booking.php - the rules for a visit request. Used when a tenant books a visit and when a tenant changes the time.

// Check the date and time the tenant sent.
// Returns ['error' => '...'] or ['start' => DateTime, 'end' => DateTime, 'move_in' => DateTime].
function check_visit_input(string $date, string $time, string $moveIn): array
{
    $start = DateTime::createFromFormat('!Y-m-d H:i', $date . ' ' . $time);
    $validStart = $start !== false && $start->format('Y-m-d H:i') === $date . ' ' . $time;   // rejects things like 2025-02-31
    $moveInDate = DateTime::createFromFormat('!Y-m-d', $moveIn);
    $validMoveIn = $moveInDate !== false && $moveInDate->format('Y-m-d') === $moveIn;
    if (!$validStart || !$validMoveIn) {
        return ['error' => 'Please choose a valid visit date, time and move-in date.'];
    }

    $minutesOfDay = (int) $start->format('H') * 60 + (int) $start->format('i');
    $now = new DateTime();
    $latest = (new DateTime('today'))->modify('+' . (VISIT_DAYS_AHEAD + 1) . ' days');
    if ($minutesOfDay < 8 * 60 || $minutesOfDay > 17 * 60 + 30 || $minutesOfDay % 30 !== 0) {
        return ['error' => 'Visits are possible between 8:00 AM and 6:00 PM, in 30 minute steps.'];
    }
    if ($start < (clone $now)->modify('+1 hour')) {
        return ['error' => 'Please choose a time at least one hour from now.'];
    }
    if ($start >= $latest) {
        return ['error' => 'You can book a visit up to ' . VISIT_DAYS_AHEAD . ' days ahead.'];
    }
    // The visit comes first, then the move-in: a tenant cannot move in before seeing the room.
    if ($moveInDate < new DateTime($start->format('Y-m-d'))) {
        return ['error' => 'The move-in date must be on or after the visit date.'];
    }
    return ['start' => $start, 'end' => (clone $start)->modify('+' . VISIT_MINUTES . ' minutes'), 'move_in' => $moveInDate];
}

// True if another pending or approved visit overlaps this time for the same room.
// Two visits overlap when each one starts before the other one ends.
// Call it inside a transaction that locked the room row (see tenant/book.php).
function visit_clashes(int $roomId, string $startText, string $endText, int $ignoreBookingId = 0): bool
{
    return (int) db_value("SELECT COUNT(*) FROM bookings
                           WHERE room_id = ? AND id <> ? AND status IN ('pending','approved')
                             AND visit_start < ? AND ? < visit_end",
        [$roomId, $ignoreBookingId, $endText, $startText]) > 0;
}

// The <option> list for the start time of a visit: 08:00 to 17:30 in 30 minute steps.
function visit_time_options(string $selected = ''): string
{
    $html = '';
    for ($minutes = 8 * 60; $minutes <= 17 * 60 + 30; $minutes += 30) {
        $value = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        $html .= '<option value="' . $value . '"' . ($value === $selected ? ' selected' : '') . '>'
              . date('h:i A', strtotime($value)) . '</option>';
    }
    return $html;
}