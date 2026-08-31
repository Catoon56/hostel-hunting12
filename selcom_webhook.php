<?php
/**
 * Selcom calls this URL directly (server-to-server) when a payment completes or fails.
 * Configure this exact path as your webhook URL in the Selcom merchant dashboard.
 *
 * SECURITY: never trust this data without verifying the signature first (below).
 * Never confirm a booking based on what the browser tells you — only this webhook.
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/includes/selcom.php';

header('Content-Type: application/json');

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
$incomingDigest = $_SERVER['HTTP_DIGEST'] ?? '';

if (!$payload || !selcom_verify_signature($payload, $incomingDigest)) {
    http_response_code(401);
    echo json_encode(['error' => 'invalid signature']);
    exit;
}

$orderId = $payload['order_id'] ?? '';
$status  = $payload['payment_status'] ?? ''; // e.g. COMPLETED / FAILED per Selcom docs

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM transactions WHERE gateway_order_id = ? LIMIT 1');
$stmt->execute([$orderId]);
$tx = $stmt->fetch();

if (!$tx) {
    http_response_code(404);
    echo json_encode(['error' => 'unknown order']);
    exit;
}

// Idempotency: if we've already processed this transaction, just acknowledge and stop
if ($tx['status'] !== 'initiated') {
    http_response_code(200);
    echo json_encode(['status' => 'already_processed']);
    exit;
}

$pdo->beginTransaction();
try {
    if ($status === 'COMPLETED') {
        $pdo->prepare('UPDATE transactions SET status = "success", raw_response = ? WHERE id = ?')
            ->execute([json_encode($payload), $tx['id']]);
        $pdo->prepare('UPDATE bookings SET status = "confirmed" WHERE id = ?')
            ->execute([$tx['booking_id']]);
    } else {
        $pdo->prepare('UPDATE transactions SET status = "failed", raw_response = ? WHERE id = ?')
            ->execute([json_encode($payload), $tx['id']]);

        // Release the reserved room unit back since payment failed
        $booking = $pdo->prepare('SELECT room_id FROM bookings WHERE id = ?');
        $booking->execute([$tx['booking_id']]);
        $roomId = $booking->fetchColumn();
        if ($roomId) {
            $pdo->prepare('UPDATE rooms SET available_units = available_units + 1 WHERE id = ?')->execute([$roomId]);
        }
        $pdo->prepare('UPDATE bookings SET status = "cancelled" WHERE id = ?')->execute([$tx['booking_id']]);
    }
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'processing failed']);
    exit;
}

http_response_code(200);
echo json_encode(['status' => 'ok']);
