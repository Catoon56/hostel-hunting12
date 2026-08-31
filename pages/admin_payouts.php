<?php
require_role('admin');
ensure_security_tables();
$pdo = db();

// Keep existing installations compatible with the scheduled-payout workflow.
$column = $pdo->query("SHOW COLUMNS FROM vendor_payouts LIKE 'scheduled_for'")->fetch();
if (!$column) {
    $pdo->exec('ALTER TABLE vendor_payouts ADD COLUMN scheduled_for DATE NULL AFTER status');
}

// Handle creating vendor payout disbursement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'schedule' && !empty($_POST['vendor_id'])) {
        $vId = (int)$_POST['vendor_id'];
        $ref = trim($_POST['payout_reference'] ?? ('PAY-' . time()));
        $periodStart = $_POST['period_start'] ?? date('Y-m-d', strtotime('-7 days'));
        $periodEnd   = $_POST['period_end'] ?? date('Y-m-d');
        $scheduledFor = $_POST['scheduled_for'] ?? date('Y-m-d', strtotime('+7 days'));

        // Calculate total confirmed earnings for this vendor within date range (or total unpaid)
        $stmtSum = $pdo->prepare("
            SELECT COALESCE(SUM(total_amount),0) total,
                   COALESCE(SUM(commission_amount),0) comm,
                   COALESCE(SUM(vendor_amount),0) vendor_share
            FROM bookings
            WHERE vendor_id = ? AND status = 'confirmed'
        ");
        $stmtSum->execute([$vId]);
        $totals = $stmtSum->fetch();

        // Already paid
        $stmtAlready = $pdo->prepare("SELECT COALESCE(SUM(total_payable),0) FROM vendor_payouts WHERE vendor_id = ? AND status IN ('pending','processing','paid')");
        $stmtAlready->execute([$vId]);
        $alreadyPaid = (float)$stmtAlready->fetchColumn();

        $unpaidBalance = max(0, (float)$totals['vendor_share'] - $alreadyPaid);

        if ($unpaidBalance > 0) {
            $disburseAmount = min($unpaidBalance, (float)($totals['vendor_share']));
            $stmtP = $pdo->prepare("
                INSERT INTO vendor_payouts (vendor_id, period_start, period_end, total_bookings_amount, total_commission, total_payable, status, scheduled_for, payout_reference)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?)
            ");
            $stmtP->execute([$vId, $periodStart, $periodEnd, $totals['total'], $totals['comm'], $unpaidBalance, $scheduledFor, $ref]);
            system_log('vendor_payout_scheduled', 'Admin scheduled payout ref #' . $ref . ' of ' . format_tzs($unpaidBalance) . ' to vendor #' . $vId, (int)current_user()['id']);
            flash('success', 'Vendor payout of ' . format_tzs($unpaidBalance) . ' scheduled for ' . date('d M Y', strtotime($scheduledFor)) . '.');
        } else {
            flash('error', 'No unpaid balance remaining for this vendor.');
        }
        redirect('admin_payouts');
    }
    if ($_POST['action'] === 'mark_paid' && !empty($_POST['payout_id'])) {
        $stmt = $pdo->prepare("UPDATE vendor_payouts SET status = 'paid', paid_at = NOW() WHERE id = ? AND status IN ('pending','processing')");
        $stmt->execute([(int)$_POST['payout_id']]);
        flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Payout marked as paid to the vendor.' : 'This payout cannot be updated.');
        redirect('admin_payouts');
    }
}

// Fetch all confirmed student bookings showing Payer -> Payee details
$confirmedBookings = $pdo->query("
    SELECT b.*,
           s.name AS student_name, s.phone AS student_phone, s.email AS student_email,
           v.name AS vendor_name, v.phone AS vendor_phone,
           h.name AS hostel_name, r.room_type
    FROM bookings b
    JOIN users s ON s.id = b.student_id
    JOIN users v ON v.id = b.vendor_id
    JOIN hostels h ON h.id = b.hostel_id
    JOIN rooms r ON r.id = b.room_id
    WHERE b.status = 'confirmed'
    ORDER BY b.created_at DESC
")->fetchAll();

// Fetch vendor financial balances
$vendorBalances = $pdo->query("
    SELECT u.id, u.name, u.email, u.phone,
           COALESCE(SUM(CASE WHEN b.status='confirmed' THEN b.vendor_amount ELSE 0 END),0) total_earnings,
           COALESCE((SELECT SUM(total_payable) FROM vendor_payouts vp WHERE vp.vendor_id = u.id AND vp.status = 'paid'), 0) total_paid
    FROM users u
    LEFT JOIN bookings b ON b.vendor_id = u.id
    WHERE u.role = 'vendor'
    GROUP BY u.id
    ORDER BY total_earnings DESC
")->fetchAll();

// Payout History
$payoutsHistory = $pdo->query("
    SELECT vp.*, u.name vendor_name, u.phone vendor_phone
    FROM vendor_payouts vp
    JOIN users u ON u.id = vp.vendor_id
    ORDER BY vp.created_at DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<h1 class="section-title">Admin Escrow & Vendor Payout Management</h1>
<p class="page-note">
  All student mobile money payments are held safely in platform escrow. As an administrator, you decide when to release the 90% vendor share (weekly or on scheduled dates).
</p>

<!-- Overview Cards -->
<div class="stat-row">
  <div class="stat-box">
    <div class="num"><?= count($confirmedBookings) ?></div>
    <div class="label">Confirmed Escrow Bookings</div>
  </div>
  <div class="stat-box">
    <div class="num">
      <?= format_tzs(array_sum(array_column($confirmedBookings, 'total_amount'))) ?>
    </div>
    <div class="label">Total Money Held in Escrow</div>
  </div>
  <div class="stat-box">
    <div class="num">
      <?= format_tzs(array_sum(array_column($confirmedBookings, 'commission_amount'))) ?>
    </div>
    <div class="label">Platform Escrow Fee (10%)</div>
  </div>
  <div class="stat-box" style="border-left-color:var(--success);">
    <div class="num" style="color:var(--success);">
      <?= format_tzs(array_sum(array_column($vendorBalances, 'total_paid'))) ?>
    </div>
    <div class="label">Total Disbursed to Vendors</div>
  </div>
</div>

<!-- Vendor Payout Action Section -->
<h2 class="section-title">Disburse Payments to Vendors</h2>
<table class="data-table" style="margin-bottom:32px;">
  <thead>
    <tr>
      <th>Vendor / Landlord</th>
      <th>Mobile Money Phone</th>
      <th>Total Net Share (90%)</th>
      <th>Already Disbursed</th>
      <th>Remaining Balance</th>
      <th>Schedule payout</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($vendorBalances as $vb):
      $unpaid = max(0, $vb['total_earnings'] - $vb['total_paid']);
  ?>
    <tr>
      <td>
        <strong><?= e($vb['name']) ?></strong><br>
        <small class="muted"><?= e($vb['email']) ?></small>
      </td>
      <td>📞 <strong><?= e($vb['phone']) ?></strong></td>
      <td><?= format_tzs($vb['total_earnings']) ?></td>
      <td><span class="status-pill status-paid"><?= format_tzs($vb['total_paid']) ?></span></td>
      <td><strong style="color:var(--orange-deep);font-size:15px;"><?= format_tzs($unpaid) ?></strong></td>
      <td>
        <?php if ($unpaid > 0): ?>
          <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;" onsubmit="return confirm('Schedule <?= format_tzs($unpaid) ?> for <?= e($vb['name']) ?>?');">
            <input type="hidden" name="action" value="schedule">
            <input type="hidden" name="vendor_id" value="<?= $vb['id'] ?>">
            <input type="date" name="scheduled_for" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required style="padding:4px 8px;font-size:12px;">
            <input type="text" name="payout_reference" placeholder="Disbursement Ref (e.g. SELCOM-9812)" required style="padding:4px 8px;font-size:12px;width:150px;">
            <button class="btn btn-sm" type="submit">Schedule 90% payout</button>
          </form>
        <?php else: ?>
          <span class="muted">✓ All Paid</span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<!-- Who Paid to Whom Audit Table -->
<h2 class="section-title">Audit Log: Who Paid to Whom</h2>
<p style="font-size:13px;color:var(--gray);margin-top:-10px;">
  Complete breakdown of every student payment received into platform escrow.
</p>

<table class="data-table" style="margin-bottom:32px;">
  <thead>
    <tr>
      <th>Booking Ref & Date</th>
      <th>Payer (Student)</th>
      <th>Payee (Vendor & Property)</th>
      <th>Total Amount Paid</th>
      <th>10% Escrow Fee</th>
      <th>90% Vendor Share</th>
      <th>Payment Method</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($confirmedBookings as $cb): ?>
    <tr>
      <td>
        <strong>#HH-<?= str_pad((string)$cb['id'], 5, '0', STR_PAD_LEFT) ?></strong><br>
        <small class="muted"><?= date('d M Y, H:i', strtotime($cb['created_at'])) ?></small>
      </td>
      <td>
        <strong><?= e($cb['student_name']) ?></strong><br>
        📞 <?= e($cb['student_phone']) ?><br>
        <small class="muted"><?= e($cb['student_email']) ?></small>
      </td>
      <td>
        <strong><?= e($cb['vendor_name']) ?></strong> (Vendor)<br>
        🏢 <?= e($cb['hostel_name']) ?> — <span style="color:var(--orange-deep);"><?= e($cb['room_type']) ?></span>
      </td>
      <td><strong style="font-size:15px;"><?= format_tzs($cb['total_amount']) ?></strong></td>
      <td><?= format_tzs($cb['commission_amount']) ?></td>
      <td><strong style="color:var(--success);"><?= format_tzs($cb['vendor_amount']) ?></strong></td>
      <td>
        <span class="status-pill status-confirmed">Mobile Money</span>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<!-- Payout History -->
<?php if (!empty($payoutsHistory)): ?>
  <h2 class="section-title">Disbursement Payout History</h2>
  <table class="data-table">
    <thead>
      <tr>
        <th>Disbursement Ref</th>
        <th>Vendor / Payee</th>
        <th>Period Range</th>
        <th>Total Revenue</th>
        <th>Platform 10% Fee</th>
        <th>Disbursed 90% Amount</th>
        <th>Scheduled date</th>
        <th>Status / action</th>
        <th>Disbursed Date</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($payoutsHistory as $ph): ?>
      <tr>
        <td><strong><?= e($ph['payout_reference']) ?></strong></td>
        <td><?= e($ph['vendor_name']) ?><br><small class="muted">📞 <?= e($ph['vendor_phone']) ?></small></td>
        <td><?= date('d M Y', strtotime($ph['period_start'])) ?> - <?= date('d M Y', strtotime($ph['period_end'])) ?></td>
        <td><?= format_tzs($ph['total_bookings_amount']) ?></td>
        <td><?= format_tzs($ph['total_commission']) ?></td>
        <td><strong style="color:var(--success);"><?= format_tzs($ph['total_payable']) ?></strong></td>
        <td><?= $ph['scheduled_for'] ? date('d M Y', strtotime($ph['scheduled_for'])) : '-' ?></td>
        <td><span class="status-pill status-<?= e($ph['status']) ?>"><?= e($ph['status']) ?></span><?php if ($ph['status'] !== 'paid'): ?><form method="post" style="margin-top:6px;"><input type="hidden" name="action" value="mark_paid"><input type="hidden" name="payout_id" value="<?= $ph['id'] ?>"><button class="btn btn-sm" type="submit">Mark paid</button></form><?php endif; ?></td>
        <td><?= $ph['paid_at'] ? date('d M Y, H:i', strtotime($ph['paid_at'])) : '-' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
