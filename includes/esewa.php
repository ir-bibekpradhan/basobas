<?php
// esewa.php - eSewa ePay v2 (SANDBOX). We write the signing and checking ourselves.
//
// Flow:  1) we sign the payment details  2) the browser posts them to eSewa
//        3) eSewa sends the user back with signed data  4) we CHECK everything on the server.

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

// Small helper: download a web address as text. Returns null if it fails.
function http_get_text(string $address): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($address);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($body !== false && $code === 200) ? $body : null;
    }
    $body = @file_get_contents($address, false, stream_context_create(['http' => ['timeout' => 15]]));
    return $body === false ? null : $body;
}
