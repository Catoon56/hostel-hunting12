<?php
require_role('student');
require_once __DIR__ . '/../includes/receipt_pdf.php';

$bookingId = (int)($_GET['booking_id'] ?? 0);
$download = (int)($_GET['download'] ?? 0);
$stmt = db()->prepare("SELECT b.*, h.name AS hostel_name, h.property_type, h.address, h.campus_name, h.distance_from_campus_km, h.amenities, r.room_type, r.capacity, r.price_period, r.price_per_semester, r.total_units, s.name AS student_name, s.email AS student_email, s.phone AS student_phone, v.name AS vendor_name, v.email AS vendor_email, v.phone AS vendor_phone, t.gateway_order_id, t.created_at AS payment_time FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN rooms r ON r.id = b.room_id JOIN users s ON s.id = b.student_id JOIN users v ON v.id = b.vendor_id LEFT JOIN transactions t ON t.booking_id = b.id AND t.status = 'success' WHERE b.id = ? AND b.student_id = ? AND b.status = 'confirmed' ORDER BY t.id DESC LIMIT 1");
$stmt->execute([$bookingId, (int)current_user()['id']]);
$booking = $stmt->fetch();
if (!$booking) { flash('error', 'A booking receipt is only available for your confirmed room bookings.'); redirect('my_bookings'); }
if ($download) { send_booking_receipt_pdf($booking); }

require __DIR__ . '/../includes/header.php';
$ref = 'HH-' . str_pad((string)$booking['id'], 6, '0', STR_PAD_LEFT);
$period = $booking['price_period'] === 'month' ? 'Monthly rent' : 'Semester rent';
$verificationUrl = booking_verification_url((int)$booking['id']);
$qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=0&data=' . rawurlencode($verificationUrl);
?>
<div class="receipt-card">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid var(--orange);padding-bottom:16px;margin-bottom:24px;">
    <div><h2 style="margin:0;color:var(--ink);font-size:22px;">Hostel<span>Hunting</span> <span class="logo-tag">ARUSHA</span></h2><div class="muted">Official tenant booking receipt &amp; proof of payment</div></div>
    <div style="text-align:right;"><span class="status-pill status-confirmed">Confirmed</span><div style="font-size:13px;font-weight:700;margin-top:4px;"><?= $ref ?></div></div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;font-size:13px;">
    <div><h4 style="margin:0 0 6px;color:var(--orange-deep);">Payer — student</h4><strong><?= e($booking['student_name']) ?></strong><br>Phone: <?= e($booking['student_phone']) ?><br>Email: <?= e($booking['student_email']) ?></div>
    <div><h4 style="margin:0 0 6px;color:var(--orange-deep);">Property owner / vendor contact</h4><strong><?= e($booking['vendor_name']) ?></strong><br>Property: <?= e($booking['hostel_name']) ?><br>Phone: <a href="tel:<?= e($booking['vendor_phone']) ?>"><?= e($booking['vendor_phone']) ?></a><br>Email: <a href="mailto:<?= e($booking['vendor_email']) ?>"><?= e($booking['vendor_email']) ?></a></div>
  </div>

  <div style="background:#F8FAFC;border:1px solid var(--line);border-radius:8px;padding:16px;margin-bottom:18px;">
    <h4 style="margin:0 0 10px;font-size:14px;">Reserved room and hostel details</h4>
    <div class="receipt-line"><span>Property and location</span><strong><?= e($booking['hostel_name']) ?>, <?= e($booking['address']) ?></strong></div>
    <div class="receipt-line"><span>Room reserved</span><strong><?= e($booking['room_type']) ?></strong></div>
    <div class="receipt-line"><span>Room arrangement</span><strong><?= $booking['property_type'] === 'single_room' ? 'Private single room' : e(get_capacity_label((int)$booking['capacity'], 'hostel')) ?></strong></div>
    <div class="receipt-line"><span>Rent term</span><strong><?= $period ?></strong></div>
    <div class="receipt-line"><span>Campus distance</span><strong><?= e($booking['campus_name']) ?> · <?= number_format((float)$booking['distance_from_campus_km'], 1) ?> km</strong></div>
    <div style="font-size:12.5px;color:var(--gray);padding-top:9px;"><strong style="color:var(--ink);">Amenities:</strong> <?= e($booking['amenities']) ?></div>
  </div>

  <div style="background:#FFF9F5;border:1px solid #FFE4D1;border-radius:8px;padding:16px;margin-bottom:22px;">
    <div class="receipt-line"><span>Paid by <?= e($booking['student_name']) ?></span><strong><?= format_tzs($booking['total_amount']) ?></strong></div>
    <div class="receipt-line"><span>Payment reference</span><strong><?= e($booking['gateway_order_id'] ?: $ref) ?></strong></div>
    <div class="receipt-line"><span>Payment date</span><strong><?= date('d M Y, H:i', strtotime($booking['payment_time'] ?: $booking['created_at'])) ?></strong></div>
    <p class="muted" style="margin:12px 0 0;"><strong>Escrow protection:</strong> HostelHunt holds the payment securely. The vendor's 90% share is released only after the administrator approves the scheduled payout.</p>
  </div>

  <div class="receipt-verify">
    <img src="<?= e($qrUrl) ?>" alt="Vendor payment verification QR code">
    <div><h3>Vendor payment verification</h3><p>Vendor: scan this QR code while signed in to HostelHunt. It verifies this specific confirmed payment, booking reference, and escrow amount.</p><small>Verification code: <?= e(substr(booking_verification_token((int)$booking['id']), 0, 12)) ?></small></div>
  </div>

  <div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;"><a class="btn btn-outline" href="index.php?page=my_bookings">Back to bookings</a><a class="btn btn-outline" href="index.php?page=contract&booking_id=<?= $booking['id'] ?>">Download tenancy contract</a><a class="btn" href="index.php?page=receipt&booking_id=<?= $booking['id'] ?>&download=1">Download PDF receipt</a></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
