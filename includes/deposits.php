<?php
// deposits.php - the booking deposit life cycle.
//
//   unpaid -> held      the tenant paid through eSewa; Basobas keeps the money safe
//   held   -> released  paid out to the landlord (minus the service fee)
//   held   -> refunded  given back to the tenant (cancel or dispute)
//
// In this student project the payout and refund are only recorded in the database,
// because the eSewa test mode does not move real money.

function deposit_for_rent(int $rent): int
{
    return (int) round($rent * DEPOSIT_PERCENT / 100);
}

// Pay the held deposit to the landlord. Returns false if the deposit was not "held".
function release_deposit(int $bookingId): bool
{
    $booking = db_one('SELECT b.*, r.landlord_id, r.title FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.id = ?',
        [$bookingId]);
    if ($booking === null || $booking['deposit_status'] !== 'held') {
        return false;
    }
    $fee = (int) round($booking['deposit_amount'] * SERVICE_FEE_PERCENT / 100);
    $payout = $booking['deposit_amount'] - $fee;

    // "AND deposit_status = 'held'" makes sure two requests at once cannot release it twice.
    $changed = db_run("UPDATE bookings SET deposit_status = 'released', fee_amount = ?, payout_amount = ?, released_at = ?
                       WHERE id = ? AND deposit_status = 'held'",
        [$fee, $payout, date('Y-m-d H:i:s'), $bookingId]);
    if ($changed === 0) {
        return false;
    }
    notify((int) $booking['landlord_id'], 'Deposit of ' . rs($payout) . ' for "' . $booking['title'] . '" has been released to you.');
    notify((int) $booking['tenant_id'], 'Your deposit for "' . $booking['title'] . '" was released to the landlord.');
    return true;
}

// Give the held deposit back to the tenant.
function refund_deposit(int $bookingId): bool
{
    $booking = db_one('SELECT b.*, r.landlord_id, r.title FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.id = ?',
        [$bookingId]);
    if ($booking === null || $booking['deposit_status'] !== 'held') {
        return false;
    }
    $changed = db_run("UPDATE bookings SET deposit_status = 'refunded', released_at = ?
                       WHERE id = ? AND deposit_status = 'held'",
        [date('Y-m-d H:i:s'), $bookingId]);
    if ($changed === 0) {
        return false;
    }
    notify((int) $booking['tenant_id'], 'Your deposit of ' . rs($booking['deposit_amount']) . ' for "' . $booking['title'] . '" was refunded.');
    notify((int) $booking['landlord_id'], 'The deposit for "' . $booking['title'] . '" was refunded to the tenant.');
    return true;
}

// Release every held deposit whose visit was more than 48 hours ago and has no complaint.
// There is no background job in XAMPP, so we simply run this when a dashboard opens.
function auto_release_deposits(): void
{
    $cutoff = date('Y-m-d H:i:s', time() - AUTO_RELEASE_HOURS * 3600);
    $due = db_all("SELECT id FROM bookings
                   WHERE deposit_status = 'held' AND dispute_status = 'none'
                     AND status IN ('approved','completed') AND visit_end <= ?", [$cutoff]);
    foreach ($due as $row) {
        if (release_deposit((int) $row['id'])) {
            audit_log('deposit_auto_released', 'Booking #' . $row['id'], null);   // null = done by the system
        }
    }
}
