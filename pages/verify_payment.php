<?php
require_role('vendor');

$bookingId = (int)($_GET['booking_id'] ?? 0);
$token = (string)($_GET['token'] ?? '');
if ($bookingId < 1 || !hash_equals(booking_verification_token($bookingId), $token)) {
    http_response_code(403);
    require __DIR__ . '/../includes/header.php';
    echo '<div class="alert alert-error">This payment-verification QR code is invalid.</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$stmt = db()->prepare("SELECT b.*, h.name AS hostel_name, h.address, r.room_type, r.capacity, r.price_period, s.name AS student_name, s.phone AS student_phone, t.gateway_order_id, t.provider, t.created_at AS paid_at FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN rooms r ON r.id = b.room_id JOIN users s ON s.id = b.student_id LEFT JOIN transactions t ON t.booking_id = b.id AND t.status = 'success' WHERE b.id = ? AND b.vendor_id = ? AND b.status = 'confirmed' ORDER BY t.id DESC LIMIT 1");
$stmt->execute([$bookingId, (int)current_user()['id']]);
$booking = $stmt->fetch();

require __DIR__ . '/../includes/header.php';
if (!$booking): ?>
  <div class="alert alert-error">This QR code does not belong to your vendor account, or payment has not been confirmed.</div>
<?php else: ?>
  <div class="verification-card">
    <div class="verification-check">✓</div>
    <p class="verification-eyebrow">HostelHunt secure payment verification</p>
    <h1>Payment confirmed</h1>
    <p class="muted">This reservation is paid and verified in HostelHunt escrow.</p>
    <div class="verification-details">
      <div><span>Booking reference</span><strong>HH-<?= str_pad((string)$booking['id'], 6, '0', STR_PAD_LEFT) ?></strong></div>
      <div><span>Student</span><strong><?= e($booking['student_name']) ?> · <?= e($booking['student_phone']) ?></strong></div>
      <div><span>Property / room</span><strong><?= e($booking['hostel_name']) ?> · <?= e($booking['room_type']) ?></strong></div>
      <div><span>Amount received in escrow</span><strong><?= format_tzs($booking['total_amount']) ?></strong></div>
      <div><span>Gateway reference</span><strong><?= e($booking['gateway_order_id'] ?: 'System-confirmed payment') ?></strong></div>
      <div><span>Payment date</span><strong><?= date('d M Y, H:i', strtotime($booking['paid_at'] ?: $booking['created_at'])) ?></strong></div>
    </div>
    <p class="muted" style="margin-bottom:0;">Vendor share: <?= format_tzs($booking['vendor_amount']) ?>. Its release remains subject to the administrator payout schedule.</p>
  </div>
<?php endif; require __DIR__ . '/../includes/footer.php'; ?>
