<?php
// tenant/esewa_return.php - eSewa sends the tenant back here after paying.
// The address can be typed by anyone, so we trust NOTHING until every check passes:
//   1. the signature is valid          4. the payment was not used before (replay protection)
//   2. the payment belongs to this tenant   5. eSewa itself says COMPLETE (server to server)
//   3. the amount equals our own record
require_once __DIR__ . '/../includes/init.php';

$user = require_role('tenant');

function payment_failed(string $message, string $auditNote, int $bookingId = 0): void
{
    audit_log('payment_rejected', $auditNote);
    flash('error', $message);
    redirect('/tenant/dashboard.php' . ($bookingId > 0 ? '?booking=' . $bookingId : ''));
}

// 1. Signature
$data = esewa_read_callback((string) ($_GET['data'] ?? ''));
if ($data === null) {
    payment_failed('The payment response could not be verified, so nothing was changed.', 'Bad signature or data');
}

// 2. The payment record must exist and belong to this tenant.
$payment = db_one('SELECT p.*, b.tenant_id, b.deposit_status, b.room_id, r.title, r.landlord_id
                   FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN rooms r ON r.id = b.room_id
                   WHERE p.transaction_uuid = ?', [(string) $data['transaction_uuid']]);
if ($payment === null || (int) $payment['tenant_id'] !== (int) $user['id']) {
    payment_failed('This payment does not belong to your account.', 'Unknown or foreign payment ' . ($data['transaction_uuid'] ?? ''));
}

// 4. Replay protection: refreshing this page, or sending the same link again, changes nothing.
if ($payment['status'] === 'success') {
    flash('info', 'This payment was already confirmed.');
    redirect('/tenant/dashboard.php?booking=' . (int) $payment['booking_id']);
}
if ($payment['status'] !== 'initiated') {
    payment_failed('This payment can no longer be used.', 'Payment ' . $payment['id'] . ' status ' . $payment['status']);
}

// 3. The amount eSewa reports must equal the amount we stored (eSewa may write it as "1,000.0").
$paidAmount = (float) str_replace(',', '', (string) $data['total_amount']);
if (abs($paidAmount - (float) $payment['amount']) > 0.001) {
    db_run("UPDATE payments SET status = 'failed' WHERE id = ? AND status = 'initiated'", [$payment['id']]);
    payment_failed('The paid amount did not match the deposit. Please contact the admin.', 'Amount mismatch on payment ' . $payment['id'], (int) $payment['booking_id']);
}

// 5. Ask eSewa directly. The data in the address bar alone is not enough.
if ($data['status'] !== 'COMPLETE') {
    db_run("UPDATE payments SET status = 'failed' WHERE id = ? AND status = 'initiated'", [$payment['id']]);
    payment_failed('The payment was not completed.', 'Status ' . $data['status'] . ' on payment ' . $payment['id'], (int) $payment['booking_id']);
}
if ($payment['gateway'] === 'demo') {
    // A payment made on the built-in demo page. eSewa knows nothing about it, so it is not asked.
    if (PAYMENT_MODE === 'esewa') {
        payment_failed('Demo payments are switched off.', 'Demo payment refused ' . $payment['id'], (int) $payment['booking_id']);
    }
} else {
    $remoteStatus = esewa_check_status($payment['transaction_uuid'], (int) $payment['amount']);
    if ($remoteStatus === null && ESEWA_STATUS_CHECK === 'required') {
        // Could not reach eSewa and the settings demand its answer. We do NOT confirm; the payment stays 'initiated'.
        flash('error', 'We could not reach eSewa to confirm your payment. Please reload this page in a minute.');
        redirect('/tenant/dashboard.php?booking=' . (int) $payment['booking_id']);
    }
    if ($remoteStatus !== null && $remoteStatus !== 'COMPLETE') {
        payment_failed('eSewa has not confirmed this payment (status: ' . $remoteStatus . ').', 'Remote status ' . $remoteStatus, (int) $payment['booking_id']);
    }
    if ($remoteStatus === null) {
        // 'if_reachable' (test mode): the signed result from eSewa is accepted, and this is written to the audit log.
        audit_log('payment_signature_only', 'eSewa status API not reachable, payment ' . $payment['id'] . ' accepted on the signed result');
    }
}

// All checks passed. Save the payment and hold the deposit, in one transaction.
$pdo = db();
$pdo->beginTransaction();
try {
    $changed = db_run("UPDATE payments SET status = 'success', esewa_ref = ?, completed_at = ? WHERE id = ? AND status = 'initiated'",
        [(string) ($data['transaction_code'] ?? ''), date('Y-m-d H:i:s'), $payment['id']]);
    if ($changed === 1) {
        db_run("UPDATE bookings SET deposit_status = 'held', payment_method = 'esewa', paid_at = ?
                WHERE id = ? AND deposit_status = 'unpaid'", [date('Y-m-d H:i:s'), $payment['booking_id']]);
    }
    $pdo->commit();
} catch (Throwable $ex) {
    $pdo->rollBack();
    throw $ex;
}

if ($changed === 1) {
    notify((int) $payment['landlord_id'], 'A deposit of ' . rs($payment['amount']) . ' for "' . $payment['title'] . '" is now held by Basobas.',
        '/landlord/bookings.php?booking=' . $payment['booking_id'], 'payment');
    notify((int) $user['id'], 'Payment received: ' . rs($payment['amount']) . ' deposit for "' . $payment['title'] . '" (ref ' . ($data['transaction_code'] ?? '-') . ').',
        '/tenant/dashboard.php?booking=' . $payment['booking_id'], 'payment');
    audit_log('payment_success', 'Payment ' . $payment['id'] . ', booking #' . $payment['booking_id']);
}
flash('success', 'Payment successful. Your deposit of ' . rs($payment['amount']) . ' is held safely until after the visit.');
redirect('/tenant/dashboard.php?booking=' . (int) $payment['booking_id']);
