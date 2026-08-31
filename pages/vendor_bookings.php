<?php
require_role('vendor');
$vendorId = (int)current_user()['id'];
$hostelId = (int)($_GET['hostel_id'] ?? 0);
$pdo = db();

// Filter by hostel if hostel_id is provided, otherwise show ALL bookings for this vendor
$selectedHostel = null;
if ($hostelId > 0) {
    $check = $pdo->prepare('SELECT name FROM hostels WHERE id = ? AND vendor_id = ?');
    $check->execute([$hostelId, $vendorId]);
    $selectedHostel = $check->fetch();
    if (!$selectedHostel) redirect('vendor_dashboard');
}

// Fetch vendor's hostels for dropdown filter
$allVendorHostels = $pdo->prepare('SELECT id, name FROM hostels WHERE vendor_id = ?');
$allVendorHostels->execute([$vendorId]);
$hostelList = $allVendorHostels->fetchAll();

// Build query for bookings
$sql = 'SELECT b.*,
               u.name AS student_name, u.phone AS student_phone, u.email AS student_email,
               h.name AS hostel_name, h.property_type,
               r.room_type, r.price_period, r.capacity,
               t.provider, t.phone_number AS payment_phone
        FROM bookings b
        JOIN users u ON u.id = b.student_id
        JOIN hostels h ON h.id = b.hostel_id
        JOIN rooms r ON r.id = b.room_id
        LEFT JOIN transactions t ON t.booking_id = b.id
        WHERE b.vendor_id = ?';
$params = [$vendorId];

if ($hostelId > 0) {
    $sql .= ' AND b.hostel_id = ?';
    $params[] = $hostelId;
}

$sql .= ' ORDER BY b.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Check overall payout status
$stmtP = $pdo->prepare("SELECT COALESCE(SUM(total_payable),0) FROM vendor_payouts WHERE vendor_id = ? AND status = 'paid'");
$stmtP->execute([$vendorId]);
$totalPaidOut = (float)$stmtP->fetchColumn();

require __DIR__ . '/../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
  <h1 class="section-title" style="margin:0;">
    <?= $selectedHostel ? 'Bookings — ' . e($selectedHostel['name']) : 'All Student Bookings' ?>
  </h1>

  <!-- Hostel Filter Dropdown -->
  <form method="get" action="index.php" style="display:flex;gap:8px;align-items:center;">
    <input type="hidden" name="page" value="vendor_bookings">
    <select name="hostel_id" onchange="this.form.submit()" style="padding:8px 12px;border-radius:6px;border:1px solid var(--line);">
      <option value="0">All Properties (<?= count($bookings) ?> bookings)</option>
      <?php foreach ($hostelList as $hl): ?>
        <option value="<?= $hl['id'] ?>" <?= $hostelId===$hl['id']?'selected':'' ?>><?= e($hl['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<p style="color:var(--gray);font-size:13px;margin-top:-10px;">
  Student payment details (Payer -> Payee), total amounts, and platform escrow status.
</p>

<?php if (empty($bookings)): ?>
  <div style="background:white;padding:40px;text-align:center;border-radius:10px;border:1px solid var(--line);">
    <h3 style="margin-top:0;">No bookings found.</h3>
    <p class="muted">Student bookings for your properties will appear here once booked.</p>
  </div>
<?php else: ?>
<table class="data-table">
  <thead>
    <tr>
      <th>Ref & Date</th>
      <th>Payer (Student)</th>
      <th>Property & Room</th>
      <th>Total Paid</th>
      <th>Your 90% Share</th>
      <th>Booking Status</th>
      <th>Admin Payout</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($bookings as $b): ?>
    <tr>
      <td>
        <strong>#HH-<?= str_pad((string)$b['id'], 5, '0', STR_PAD_LEFT) ?></strong><br>
        <small class="muted"><?= date('d M Y, H:i', strtotime($b['created_at'])) ?></small>
      </td>
      <td>
        <strong><?= e($b['student_name']) ?></strong><br>
        📞 <a href="tel:<?= e($b['student_phone']) ?>" style="color:var(--orange);font-weight:600;"><?= e($b['student_phone']) ?></a><br>
        <small class="muted"><?= e($b['student_email']) ?></small>
      </td>
      <td>
        <strong><?= e($b['hostel_name']) ?></strong><br>
        <small style="color:var(--orange-deep);font-weight:700;"><?= e($b['room_type']) ?></small>
        <br>
        <small class="muted">
          <?= $b['property_type']==='single_room' ? 'Single Room (Monthly)' : get_capacity_label($b['capacity'], 'hostel') ?>
        </small>
      </td>
      <td><strong><?= format_price($b['total_amount'], $b['price_period'] ?? ($b['property_type']==='single_room'?'month':'semester')) ?></strong></td>
      <td><strong style="color:var(--success);"><?= format_tzs($b['vendor_amount']) ?></strong></td>
      <td>
        <span class="status-pill status-<?= e($b['status']) ?>">
          <?= e(str_replace('_',' ',$b['status'])) ?>
        </span>
      </td>
      <td>
        <?php if ($b['status'] === 'confirmed'): ?>
          <?php if ($totalPaidOut >= $b['vendor_amount']): ?>
            <span class="status-pill status-paid">✓ PAID TO YOU</span>
          <?php else: ?>
            <span class="status-pill status-pending">🛡️ HELD IN ESCROW</span>
          <?php endif; ?>
        <?php else: ?>
          <span class="muted">-</span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
