<?php
require_role('vendor');
$vendorId = (int)current_user()['id'];
$pdo = db();

// Existing databases receive this column the first time the payout dashboard is used.
if (!$pdo->query("SHOW COLUMNS FROM vendor_payouts LIKE 'scheduled_for'")->fetch()) {
    $pdo->exec('ALTER TABLE vendor_payouts ADD COLUMN scheduled_for DATE NULL AFTER status');
}

// Fetch vendor's hostels
$stmt = $pdo->prepare('SELECT * FROM hostels WHERE vendor_id = ? ORDER BY created_at DESC');
$stmt->execute([$vendorId]);
$hostels = $stmt->fetchAll();

// Overall financial stats
$stats = $pdo->prepare("
    SELECT
        COUNT(*) AS total_bookings,
        COALESCE(SUM(CASE WHEN status='confirmed' THEN total_amount ELSE 0 END),0) AS total_revenue,
        COALESCE(SUM(CASE WHEN status='confirmed' THEN vendor_amount ELSE 0 END),0) AS total_earned_90,
        COALESCE(SUM(CASE WHEN status='confirmed' THEN commission_amount ELSE 0 END),0) AS total_commission_10
    FROM bookings WHERE vendor_id = ?
");
$stats->execute([$vendorId]);
$s = $stats->fetch();

// Total payouts received from admin
$stmtPayouts = $pdo->prepare("SELECT COALESCE(SUM(total_payable), 0) FROM vendor_payouts WHERE vendor_id = ? AND status = 'paid'");
$stmtPayouts->execute([$vendorId]);
$totalPaidByAdmin = (float)$stmtPayouts->fetchColumn();

$stmtScheduled = $pdo->prepare("SELECT COALESCE(SUM(total_payable), 0) FROM vendor_payouts WHERE vendor_id = ? AND status IN ('pending','processing')");
$stmtScheduled->execute([$vendorId]);
$scheduledByAdmin = (float)$stmtScheduled->fetchColumn();
$remainingBalance = max(0, (float)$s['total_earned_90'] - $totalPaidByAdmin - $scheduledByAdmin);

// Weekly Earnings Breakdown
$stmtWeekly = $pdo->prepare("
    SELECT
        YEARWEEK(created_at, 1) AS week_key,
        MIN(DATE(created_at)) AS week_start,
        MAX(DATE(created_at)) AS week_end,
        COUNT(*) AS weekly_booking_count,
        COALESCE(SUM(total_amount), 0) AS weekly_total_amount,
        COALESCE(SUM(vendor_amount), 0) AS weekly_vendor_share
    FROM bookings
    WHERE vendor_id = ? AND status = 'confirmed'
    GROUP BY YEARWEEK(created_at, 1)
    ORDER BY week_key DESC
");
$stmtWeekly->execute([$vendorId]);
$weeklyEarnings = $stmtWeekly->fetchAll();

// Fetch payout records history for vendor
$stmtPayoutList = $pdo->prepare("SELECT * FROM vendor_payouts WHERE vendor_id = ? ORDER BY created_at DESC");
$stmtPayoutList->execute([$vendorId]);
$payoutRecords = $stmtPayoutList->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<h1 class="section-title">Vendor & Landlord Dashboard</h1>

<?php if (($_SESSION['user']['status'] ?? 'active') === 'pending'): ?>
  <div class="alert alert-warning" style="background:#FFFBEB;color:#92400E;border-color:#FDE68A;margin-bottom:20px;">
    <span>⏳ <strong>Account Verification Pending:</strong> Your landlord account is awaiting admin document verification. Upload your House Card, NIDA, &amp; TIN documents in <a href="index.php?page=vendor_profile" style="color:#B45309;font-weight:700;text-decoration:underline;">Verification Profile</a>. Listed properties will appear on public search results once verified.</span>
  </div>
<?php endif; ?>

<!-- Top Stats Grid -->
<div class="stat-row">
  <div class="stat-box">
    <div class="num"><?= count($hostels) ?></div>
    <div class="label">My Properties</div>
  </div>
  <div class="stat-box">
    <div class="num"><?= (int)$s['total_bookings'] ?></div>
    <div class="label">Total Student Bookings</div>
  </div>
  <div class="stat-box">
    <div class="num"><?= format_tzs($s['total_earned_90']) ?></div>
    <div class="label">Total Net Earnings (90%)</div>
  </div>
  <div class="stat-box" style="border-left-color:var(--success);">
    <div class="num" style="color:var(--success);"><?= format_tzs($totalPaidByAdmin) ?></div>
    <div class="label">Already Paid Out by Admin</div>
  </div>
  <div class="stat-box" style="border-left-color:var(--orange-deep);">
    <div class="num" style="color:var(--orange-deep);"><?= format_tzs($remainingBalance) ?></div>
    <div class="label">Available / Not Yet Scheduled</div>
  </div>
  <div class="stat-box" style="border-left-color:#2563EB;">
    <div class="num" style="color:#2563EB;"><?= format_tzs($scheduledByAdmin) ?></div>
    <div class="label">Scheduled for Payment</div>
  </div>
</div>

<div class="admin-nav" style="margin-bottom:24px;">
  <a class="btn" href="index.php?page=vendor_hostel_form">+ Add New Hostel / Room</a>
  <a class="btn btn-dark" href="index.php?page=vendor_bookings">📋 View All Student Bookings</a>
  <a class="btn btn-outline" href="index.php?page=vendor_profile">Verification Profile &amp; Documents</a>
</div>

<!-- Weekly Earnings & Payout Status Breakdown -->
<h2 class="section-title">Weekly Earnings & Admin Payout Status</h2>
<p style="font-size:13px;color:var(--gray);margin-top:-10px;">
  Student payments are held safely in platform escrow. Payouts (90%) are released to your mobile money by the administrator on scheduled payout dates.
</p>

<?php if (empty($weeklyEarnings)): ?>
  <p class="muted">No confirmed student bookings yet to calculate weekly earnings.</p>
<?php else: ?>
  <table class="data-table" style="margin-bottom:32px;">
    <thead>
      <tr>
        <th>Week Period</th>
        <th>Confirmed Bookings</th>
        <th>Total Revenue</th>
        <th>Your 90% Share</th>
        <th>Escrow / Payout Status</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($weeklyEarnings as $w): ?>
      <tr>
        <td><strong>Week of <?= date('d M Y', strtotime($w['week_start'])) ?> - <?= date('d M Y', strtotime($w['week_end'])) ?></strong></td>
        <td><?= $w['weekly_booking_count'] ?> booking(s)</td>
        <td><?= format_tzs($w['weekly_total_amount']) ?></td>
        <td><strong style="color:var(--orange-deep);"><?= format_tzs($w['weekly_vendor_share']) ?></strong></td>
        <td>
          <?php if ($totalPaidByAdmin >= $s['total_earned_90']): ?>
            <span class="status-pill status-paid">✓ PAID OUT</span>
          <?php else: ?>
            <span class="status-pill status-pending">🛡️ HELD IN ESCROW (Pending Release)</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<!-- Admin Payout Receipts Received -->
<?php if (!empty($payoutRecords)): ?>
  <h2 class="section-title">Admin Payout Receipts Received</h2>
  <table class="data-table" style="margin-bottom:32px;">
    <thead>
      <tr>
        <th>Payout Ref</th>
        <th>Total Revenue</th>
        <th>10% Fee</th>
        <th>Amount Disbursed (90%)</th>
        <th>Status</th>
        <th>Disbursed Date</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($payoutRecords as $pr): ?>
      <tr>
        <td><strong><?= e($pr['payout_reference']) ?></strong></td>
        <td><?= format_tzs($pr['total_bookings_amount']) ?></td>
        <td><?= format_tzs($pr['total_commission']) ?></td>
        <td><strong style="color:var(--success);"><?= format_tzs($pr['total_payable']) ?></strong></td>
        <td><span class="status-pill status-paid"><?= e($pr['status']) ?></span></td>
        <td><?= date('d M Y, H:i', strtotime($pr['paid_at'] ?: $pr['created_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<!-- Vendor's Listed Hostels -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
  <h2 class="section-title" style="margin:0;">My Property Listings</h2>
  <a class="btn btn-sm" href="index.php?page=vendor_hostel_form">+ Add Listing</a>
</div>

<?php if (empty($hostels)): ?>
  <p class="muted">You haven't listed a hostel or private room yet.</p>
<?php else: ?>
<table class="data-table">
  <thead>
    <tr>
      <th>Property Name</th>
      <th>Category</th>
      <th>Campus Location</th>
      <th>Status</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($hostels as $h): ?>
    <tr>
      <td><strong><?= e($h['name']) ?></strong></td>
      <td>
        <span class="badge-property-type type-<?= e($h['property_type']) ?>" style="position:static;">
          <?= $h['property_type']==='single_room' ? '🔑 Single Room' : '🏢 Hostel' ?>
        </span>
      </td>
      <td><?= e($h['campus_name']) ?> (<?= number_format((float)$h['distance_from_campus_km'],1) ?> km)</td>
      <td><span class="status-pill status-<?= e($h['status']) ?>"><?= e($h['status']) ?></span></td>
      <td>
        <a class="btn btn-sm btn-outline" href="index.php?page=vendor_hostel_form&id=<?= $h['id'] ?>">Edit</a>
        <a class="btn btn-sm btn-dark" href="index.php?page=vendor_bookings&hostel_id=<?= $h['id'] ?>">View Bookings</a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
