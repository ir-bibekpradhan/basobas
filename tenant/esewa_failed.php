<?php
// tenant/esewa_failed.php - eSewa sends the tenant here when the payment is cancelled or fails.
// Nothing is marked as paid. The booking stays "unpaid", so the tenant can try again.
require_once __DIR__ . '/../includes/init.php';

require_role('tenant');
audit_log('payment_cancelled', 'Tenant returned from eSewa without paying');
flash('error', 'The payment was cancelled or failed. No money was taken. You can try again from your dashboard.');
redirect('/tenant/dashboard.php');
