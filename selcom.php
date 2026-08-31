<?php
/**
 * Minimal Selcom Utumishi (mobile money) integration helper.
 *
 * This wraps the two calls you actually need:
 *   1. selcom_create_order()  -> pushes a payment prompt to the customer's phone
 *   2. selcom_verify_signature() -> confirms a webhook callback really came from Selcom
 *
 * Docs: https://developers.selcommobile.com  (get sandbox + live credentials from your Selcom merchant dashboard)
 * Swap SELCOM_BASE_URL in config/settings.php from sandbox to live once you're ready to go live.
 */

require_once __DIR__ . '/../config/settings.php';

function selcom_headers(string $digest): array {
    return [
        'Content-Type: application/json',
        'Authorization: SELCOM ' . base64_encode(SELCOM_API_KEY),
        'Digest-Method: HS256',
        'Digest: ' . $digest,
        'Timestamp: ' . gmdate('Y-m-d\TH:i:s'),
    ];
}

function selcom_sign(array $payload): string {
    // Selcom expects fields signed in a specific order per their docs — check the latest spec
    // before going live; this mirrors their documented HMAC-SHA256 scheme.
    ksort($payload);
    $data = '';
    foreach ($payload as $k => $v) {
        $data .= $k . '=' . $v . '&';
    }
    $data = rtrim($data, '&');
    return hash_hmac('sha256', $data, SELCOM_API_SECRET);
}

/**
 * Push a mobile money payment prompt to the customer's phone.
 * Returns ['success' => bool, 'order_id' => string, 'raw' => array]
 */
function selcom_create_order(int $bookingId, float $amount, string $phoneNumber): array {
    $orderId = 'HH-' . $bookingId . '-' . time();

    $payload = [
        'vendor'        => SELCOM_VENDOR_ID,
        'order_id'      => $orderId,
        'buyer_email'    => '', // optional
        'buyer_phone'   => $phoneNumber,
        'amount'        => $amount,
        'currency'      => 'TZS',
        'no_of_items'   => 1,
        'webhook'       => rtrim(($_SERVER['REQUEST_SCHEME'] ?? 'https') . '://' . $_SERVER['HTTP_HOST'], '/') . '/selcom_webhook.php',
    ];

    $digest = selcom_sign($payload);

    $ch = curl_init(SELCOM_BASE_URL . '/v1/checkout/create-order-minimal');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => selcom_headers($digest),
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 20,
    ]);
    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return ['success' => false, 'order_id' => $orderId, 'raw' => ['error' => $error]];
    }

    $data = json_decode($response, true) ?? [];
    return [
        'success'  => ($data['result'] ?? '') === 'SUCCESS',
        'order_id' => $orderId,
        'raw'      => $data,
    ];
}

/** Verify an incoming webhook actually came from Selcom before trusting its contents. */
function selcom_verify_signature(array $payload, string $incomingDigest): bool {
    return hash_equals(selcom_sign($payload), $incomingDigest);
}
