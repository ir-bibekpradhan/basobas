<?php
// test_rules.php - checks the rules that do not need a database: fee, deposit, visit dates, email masking,
// safe redirects and the eSewa signature. Run it from the project folder:   php tests/test_rules.php
// (With XAMPP: C:\xampp\php\php.exe tests\test_rules.php)

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/deposits.php';
require_once __DIR__ . '/../includes/booking.php';
require_once __DIR__ . '/../includes/otp.php';
require_once __DIR__ . '/../includes/esewa.php';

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

function day(int $offset): string
{
    return date('Y-m-d', strtotime("$offset days"));
}

echo "Deposit and fee\n";
check('deposit is 10% of the monthly rent (5500 -> 550)', deposit_for_rent(5500) === 550);
check('deposit of Rs 8,000 rent is 800', deposit_for_rent(8000) === 800);
check('fee is 5% of the deposit (800 -> 40)', fee_for_deposit(800) === 40);
check('fee is rounded to a whole rupee (550 -> 27.5 -> 28)', fee_for_deposit(550) === 28);
check('landlord receives deposit minus fee (550 -> 522)', 550 - fee_for_deposit(550) === 522);
check('fee of a small deposit (100 -> 5)', fee_for_deposit(100) === 5);

echo "Visit date rules\n";
$ok = check_visit_input(day(3), '10:00', day(5));
check('a normal request is accepted', isset($ok['start']) && $ok['end']->format('H:i') === '10:30');
check('move-in on the same day as the visit is allowed', isset(check_visit_input(day(3), '10:00', day(3))['start']));
check('move-in BEFORE the visit is refused', isset(check_visit_input(day(3), '10:00', day(2))['error']));
check('time not on a 30 minute step is refused', isset(check_visit_input(day(3), '10:15', day(5))['error']));
check('time before 8:00 is refused', isset(check_visit_input(day(3), '07:30', day(5))['error']));
check('time after 17:30 is refused', isset(check_visit_input(day(3), '18:00', day(5))['error']));
check('a date in the past is refused', isset(check_visit_input(day(-1), '10:00', day(5))['error']));
check('a date too far ahead is refused', isset(check_visit_input(day(40), '10:00', day(41))['error']));
check('an impossible date is refused', isset(check_visit_input('2025-02-31', '10:00', day(5))['error']));
check('text instead of a date is refused', isset(check_visit_input('abc', '10:00', 'xyz')['error']));
check('the time list has 20 slots from 08:00 to 17:30', substr_count(visit_time_options(), '<option') === 20);

echo "Email code helpers\n";
check('email is masked (first and last letter stay, 7 stars between)', mask_email('ram.thapa@gmail.com') === 'r*******a@gmail.com');
check('a short name is masked too', mask_email('ab@x.com') === 'a*@x.com');

echo "Safe redirects\n";
check('a path on our site is allowed', is_local_path('/basobas/room.php?id=1'));
check('//evil.com is blocked', !is_local_path('//evil.com'));
check('a full address is blocked', !is_local_path('http://evil.com'));
check('a line break is blocked', !is_local_path("/ok\r\nSet-Cookie: a=b"));

echo "eSewa signature (checked against an independent HMAC calculation)\n";
$fields = esewa_form_fields(550, 'BSB-1-TEST');
check('the request signature is correct', $fields['signature'] === 'UqXQ5QmYlbCT79OyWpkQc0IMjlOqCnW56U6kLiG6HZo=');
check('the amount fields are strings of whole rupees', $fields['total_amount'] === '550' && $fields['amount'] === '550');
$data = demo_callback_data('BSB-1-TEST', 550);
$read = esewa_read_callback($data);
check('a correctly signed result is accepted', $read !== null && $read['status'] === 'COMPLETE' && $read['total_amount'] === '550');
$json = json_decode(base64_decode($data), true);
$json['total_amount'] = '1';
check('a changed amount breaks the signature', esewa_read_callback(base64_encode(json_encode($json))) === null);
$json = json_decode(base64_decode($data), true);
$json['status'] = 'PENDING';
check('a changed status breaks the signature', esewa_read_callback(base64_encode(json_encode($json))) === null);
$json = json_decode(base64_decode($data), true);
$json['signed_field_names'] = 'transaction_uuid,product_code';
check('a result that does not sign the amount and status is refused', esewa_read_callback(base64_encode(json_encode($json))) === null);
check('garbage is refused', esewa_read_callback('not base64!!') === null && esewa_read_callback('') === null);

echo "Sorting bookings (cancelled and rejected last)\n";
$rows = [
    ['id' => 1, 'status' => 'cancelled', 'visit_start' => '2030-01-01 10:00:00'],
    ['id' => 2, 'status' => 'completed', 'visit_start' => '2029-01-01 10:00:00'],
    ['id' => 3, 'status' => 'pending',   'visit_start' => '2030-03-01 10:00:00'],
    ['id' => 4, 'status' => 'approved',  'visit_start' => '2030-02-01 10:00:00'],
    ['id' => 5, 'status' => 'rejected',  'visit_start' => '2031-01-01 10:00:00'],
];
$ids = array_column(sort_bookings_smart($rows), 'id');
check('order: soonest open visit, later open visit, completed, then rejected and cancelled', $ids === [4, 3, 2, 5, 1]);

echo "
$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);