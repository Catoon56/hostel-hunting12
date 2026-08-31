<?php
require_role('student');
$bookingId = (int)($_GET['booking_id'] ?? 0);

$stmt = db()->prepare(
    'SELECT b.*, h.name AS hostel_name, r.room_type
     FROM bookings b
     JOIN hostels h ON h.id = b.hostel_id
     JOIN rooms r ON r.id = b.room_id
     WHERE b.id = ? AND b.student_id = ?'
);
$stmt->execute([$bookingId, current_user()['id']]);
$booking = $stmt->fetch();

if (!$booking) {
    flash('error', 'Booking not found.');
    redirect('home');
}

if ($booking['status'] !== 'pending_payment') {
    flash('success', 'This booking is already ' . $booking['status'] . '.');
    redirect('my_bookings');
}

require __DIR__ . '/../includes/header.php';
?>

<div class="payment-box">
  <h2 style="margin-top:0;">Complete Payment</h2>
  <p><?= e($booking['hostel_name']) ?> — <?= e($booking['room_type']) ?></p>
  <div class="payment-amount"><?= format_tzs($booking['total_amount']) ?></div>

  <div class="split-breakdown">
    <div><span>Vendor receives (90%)</span><strong><?= format_tzs($booking['vendor_amount']) ?></strong></div>
    <div><span>HostelHunt commission (10%)</span><strong><?= format_tzs($booking['commission_amount']) ?></strong></div>
  </div>

  <form method="post" action="index.php?page=payment_confirm">
    <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
    <div class="form-group" style="text-align:left;">
      <label>Mobile money number (Tigo Pesa / M-Pesa / Airtel Money)</label>
      <input type="text" name="phone_number" placeholder="07XXXXXXXX" required>
    </div>
    <button class="btn btn-block" type="submit">Send Payment Request</button>
  </form>
  <p style="font-size:12px;color:var(--gray);margin-top:14px;">
    You'll receive a prompt on your phone to enter your mobile money PIN and confirm.
  </p>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
