<?php
require_role('student');
require_once __DIR__ . '/../includes/selcom.php';

$bookingId = (int)($_POST['booking_id'] ?? 0);
$phone = trim($_POST['phone_number'] ?? '');

$stmt = db()->prepare('SELECT * FROM bookings WHERE id = ? AND student_id = ? AND status = "pending_payment"');
$stmt->execute([$bookingId, current_user()['id']]);
$booking = $stmt->fetch();

if (!$booking) {
    flash('error', 'Booking not found or already processed.');
    redirect('my_bookings');
}

if (DEMO_MODE) {
    // --- DEMO MODE: simulate an instant successful mobile money payment ---
    $orderId = 'DEMO-' . $bookingId . '-' . time();

    $stmt = db()->prepare(
        'INSERT INTO transactions (booking_id, provider, phone_number, gateway_order_id, amount, status, raw_response)
         VALUES (?, "selcom_demo", ?, ?, ?, "success", ?)'
    );
    $stmt->execute([$bookingId, $phone, $orderId, $booking['total_amount'], json_encode(['demo' => true])]);

    db()->prepare('UPDATE bookings SET status = "confirmed" WHERE id = ?')->execute([$bookingId]);
    system_log('payment_confirmed', 'Demo payment confirmed for booking #' . $bookingId . '.', (int)current_user()['id']);

    flash('success', 'Payment confirmed! Your receipt, owner contacts, and tenancy contract are ready.');
    redirect('receipt&booking_id=' . $bookingId);
}

// --- LIVE MODE: actually push an STK request via Selcom ---
$result = selcom_create_order($bookingId, (float)$booking['total_amount'], $phone);

$stmt = db()->prepare(
    'INSERT INTO transactions (booking_id, provider, phone_number, gateway_order_id, amount, status, raw_response)
     VALUES (?, "selcom", ?, ?, ?, "initiated", ?)'
);
$stmt->execute([$bookingId, $phone, $result['order_id'], $booking['total_amount'], json_encode($result['raw'])]);

if ($result['success']) {
    flash('success', 'Check your phone and enter your mobile money PIN to complete payment. We\'ll confirm automatically once Selcom notifies us.');
} else {
    flash('error', 'Could not start the mobile money payment. Please try again.');
}
redirect('my_bookings');
