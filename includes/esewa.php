<?php
// esewa.php - eSewa ePay v2 (SANDBOX). We write the signing and checking ourselves.
//
// Flow:  1) we sign the payment details  2) the browser posts them to eSewa
//        3) eSewa sends the user back with signed data  4) we CHECK everything on the server.
//
// If eSewa cannot be reached (college Wi-Fi often blocks it), PAYMENT_MODE 'auto' uses the built-in
// DEMO payment page (tenant/pay_demo.php). It signs its result in the same way, so the checks below stay the same.

// HMAC-SHA256 signature, base64 encoded.
function esewa_signature(string $message): string
{
    return base64_encode(hash_hmac('sha256', $message, ESEWA_SECRET, true));
}

// The fields of the form that is sent to eSewa. The amount is a whole number of rupees.
function esewa_form_fields(int $amount, string $transactionUuid): array
{
    $total = (string) $amount;
    $message = 'total_amount=' . $total . ',transaction_uuid=' . $transactionUuid . ',product_code=' . ESEWA_PRODUCT_CODE;
    return [
        'amount'                  => $total,
        'tax_amount'              => '0',
        'total_amount'            => $total,
        'transaction_uuid'        => $transactionUuid,
        'product_code'            => ESEWA_PRODUCT_CODE,
        'product_service_charge'  => '0',
        'product_delivery_charge' => '0',
        'success_url'             => SITE_ORIGIN . url('/tenant/esewa_return.php'),
        'failure_url'             => SITE_ORIGIN . url('/tenant/esewa_failed.php'),
        'signed_field_names'      => 'total_amount,transaction_uuid,product_code',
        'signature'               => esewa_signature($message),
    ];
}

// Decode the "data" value that eSewa adds to our return link and check its signature.
// Returns the data as an array, or null if anything looks wrong (tampered or incomplete).
function esewa_read_callback(string $dataParam): ?array
{
    $json = base64_decode($dataParam, true);
    $data = $json === false ? null : json_decode($json, true);
    if (!is_array($data) || empty($data['signed_field_names']) || empty($data['signature'])) {
        return null;
    }
    $names = explode(',', (string) $data['signed_field_names']);

    // The fields we depend on must be part of the signature.
    foreach (['status', 'total_amount', 'transaction_uuid', 'product_code'] as $needed) {
        if (!in_array($needed, $names, true)) {
            return null;
        }
    }
    // Rebuild the signed text in the same order that eSewa used.
    $parts = [];
    foreach ($names as $name) {
        if (!isset($data[$name]) || !is_scalar($data[$name])) {
            return null;
        }
        $parts[] = $name . '=' . $data[$name];
    }
    if (!hash_equals(esewa_signature(implode(',', $parts)), (string) $data['signature'])) {
        return null;
    }
    if ($data['product_code'] !== ESEWA_PRODUCT_CODE) {
        return null;
    }
    return $data;
}

// Build a signed result in the same shape eSewa sends back (used only by the demo payment page).
function demo_callback_data(string $transactionUuid, int $amount): string
{
    $data = [
        'transaction_code'   => 'DEMO-' . strtoupper(bin2hex(random_bytes(4))),
        'status'             => 'COMPLETE',
        'total_amount'       => (string) $amount,
        'transaction_uuid'   => $transactionUuid,
        'product_code'       => ESEWA_PRODUCT_CODE,
        'signed_field_names' => 'transaction_code,status,total_amount,transaction_uuid,product_code,signed_field_names',
    ];
    $parts = [];
    foreach (explode(',', $data['signed_field_names']) as $name) {
        $parts[] = $name . '=' . $data[$name];
    }
    $data['signature'] = esewa_signature(implode(',', $parts));
    return base64_encode(json_encode($data));
}

// Ask eSewa directly if the payment is complete. Returns the status text (e.g. "COMPLETE") or null on error.
function esewa_check_status(string $transactionUuid, int $amount): ?string
{
    $query = http_build_query([
        'product_code'     => ESEWA_PRODUCT_CODE,
        'total_amount'     => $amount,
        'transaction_uuid' => $transactionUuid,
    ]);
    $body = http_get_text(ESEWA_STATUS_URL . '?' . $query);
    $result = $body === null ? null : json_decode($body, true);
    return is_array($result) && isset($result['status']) ? (string) $result['status'] : null;
}

// Can this server reach the eSewa test site? A quick connection test (2 seconds), remembered for a minute.
function esewa_reachable(): bool
{
    $cache = $_SESSION['esewa_reachable'] ?? null;
    if (is_array($cache) && time() - $cache[1] < 60) {
        return (bool) $cache[0];
    }
    $host = parse_url(ESEWA_FORM_URL, PHP_URL_HOST);
    $ok = false;
    if (ESEWA_PROXY !== '') {
        $proxy = parse_url(ESEWA_PROXY);
        $fp = @fsockopen($proxy['host'] ?? '', $proxy['port'] ?? 80, $errno, $errstr, 2);
    } else {
        $fp = @fsockopen('ssl://' . $host, 443, $errno, $errstr, 2);
    }
    if ($fp) {
        fclose($fp);
        $ok = true;
    }
    $_SESSION['esewa_reachable'] = [$ok, time()];
    return $ok;
}

// Where will this payment go? 'esewa' (the real test site) or 'demo' (the built-in demo page).
function payment_gateway(): string
{
    if (PAYMENT_MODE === 'demo') {
        return 'demo';
    }
    if (PAYMENT_MODE === 'esewa') {
        return 'esewa';
    }
    return esewa_reachable() ? 'esewa' : 'demo';        // 'auto'
}

// Small helper: download a web address as text. Returns null if it fails.
function http_get_text(string $address): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($address);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false]);
        if (ESEWA_PROXY !== '') {
            curl_setopt($ch, CURLOPT_PROXY, ESEWA_PROXY);
        }
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($body !== false && $code === 200) ? $body : null;
    }
    $http = ['timeout' => 15];
    if (ESEWA_PROXY !== '') {
        $http['proxy'] = str_replace('http://', 'tcp://', ESEWA_PROXY);
        $http['request_fulluri'] = true;
    }
    $body = @file_get_contents($address, false, stream_context_create(['http' => $http]));
    return $body === false ? null : $body;
}
