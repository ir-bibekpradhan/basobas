<?php
// deposits.php - the booking deposit life cycle.
//
//   unpaid -> held      the tenant paid through eSewa; Basobas keeps the money safe
//   held   -> released  paid out to the landlord (minus the service fee)
//   held   -> refunded  given back to the tenant (cancel or dispute)
//
// In this student project the payout and refund are only recorded in the database,
// because the eSewa test mode does not move real money.

// Deposit = 10% of ONE month's rent.   Example: monthly rent Rs 5,500 -> deposit Rs 550.
function deposit_for_rent(int $rent): int
{
    return (int) round($rent * DEPOSIT_PERCENT / 100);
}

// Basobas platform fee = 5% of the deposit, rounded to a whole rupee. The LANDLORD pays it:
// it is taken from the deposit before the payout. The tenant pays no extra fee.
//   Example: deposit Rs 550 -> fee Rs 28 (27.5 rounded up) -> the landlord receives Rs 522.
function fee_for_deposit(int $deposit): int
{
    return (int) round($deposit * SERVICE_FEE_PERCENT / 100);
}

// Pay the held deposit to the landlord. Returns false if the deposit was not "held".
function release_deposit(int $bookingId): bool
{
    $booking = db_one('SELECT b.*, r.landlord_id, r.title FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.id = ?',
        [$bookingId]);
    if ($booking === null || $booking['deposit_status'] !== 'held') {
        return false;
    }
    $fee = fee_for_deposit((int) $booking['deposit_amount']);
    $payout = $booking['deposit_amount'] - $fee;

    // "AND deposit_status = 'held'" makes sure two requests at once cannot release it twice.
    $changed = db_run("UPDATE bookings SET deposit_status = 'released', fee_amount = ?, payout_amount = ?, released_at = ?
                       WHERE id = ? AND deposit_status = 'held'",
        [$fee, $payout, date('Y-m-d H:i:s'), $bookingId]);
    if ($changed === 0) {
        return false;
    }
    notify((int) $booking['landlord_id'], 'Deposit of ' . rs($payout) . ' for "' . $booking['title'] . '" has been released to you (platform fee ' . rs($fee) . ').',
        '/landlord/bookings.php?booking=' . $bookingId, 'payment');
    notify((int) $booking['tenant_id'], 'Your deposit for "' . $booking['title'] . '" was released to the landlord.',
        '/tenant/dashboard.php?booking=' . $bookingId, 'payment');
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
    notify((int) $booking['tenant_id'], 'Your deposit of ' . rs($booking['deposit_amount']) . ' for "' . $booking['title'] . '" was refunded.',
        '/tenant/dashboard.php?booking=' . $bookingId, 'payment');
    notify((int) $booking['landlord_id'], 'The deposit for "' . $booking['title'] . '" was refunded to the tenant.',
        '/landlord/bookings.php?booking=' . $bookingId, 'payment');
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

    // The tenant moved a paid visit, but the landlord never approved the new time and the time has passed.
    // Nobody agreed to the visit, so the tenant gets the money back.
    $stale = db_all("SELECT id FROM bookings
                     WHERE deposit_status = 'held' AND dispute_status = 'none' AND status = 'pending' AND visit_end <= ?", [$cutoff]);
    foreach ($stale as $row) {
        if (refund_deposit((int) $row['id'])) {
            db_run("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status = 'pending'", [$row['id']]);
            audit_log('deposit_auto_refunded', 'Booking #' . $row['id'] . ' (new time never approved)', null);
        }
    }
}
