<?php
require_role('admin');
ensure_security_tables();
$pdo = db();

// Handle Account Suspension from Security Alert
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disable_email'])) {
    $email = trim($_POST['disable_email']);
    $stmt = $pdo->prepare("UPDATE users SET status='suspended' WHERE email=? AND role <> 'admin'");
    $stmt->execute([$email]);
    system_log('account_suspended_security', 'Account suspended after security alert: ' . $email, (int)current_user()['id']);
    flash('success', $stmt->rowCount() ? 'Account disabled successfully.' : 'Account already disabled or does not exist.');
    redirect('admin_dashboard');
}

// Analytical Statistics
$stats = $pdo->query("SELECT
    (SELECT COUNT(*) FROM users WHERE role = 'vendor') AS total_vendors,
    (SELECT COUNT(*) FROM users WHERE role = 'vendor' AND status = 'active') AS active_vendors,
    (SELECT COUNT(*) FROM users WHERE role = 'vendor' AND status = 'pending') AS pending_vendors,
    (SELECT COUNT(*) FROM users WHERE role = 'student') AS total_students,
    (SELECT COUNT(*) FROM hostels WHERE status = 'approved') AS approved_hostels,
    (SELECT COUNT(*) FROM hostels WHERE status = 'pending') AS pending_hostels,
    (SELECT COUNT(*) FROM hostels WHERE property_type = 'hostel' AND status = 'approved') AS count_hostel_type,
    (SELECT COUNT(*) FROM hostels WHERE property_type = 'single_room' AND status = 'approved') AS count_room_type,
    (SELECT COUNT(*) FROM bookings WHERE status = 'confirmed') AS confirmed_bookings,
    (SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE status = 'confirmed') AS payment_total,
    (SELECT COALESCE(SUM(commission_amount), 0) FROM bookings WHERE status = 'confirmed') AS commission_total,
    (SELECT COALESCE(SUM(vendor_amount), 0) FROM bookings WHERE status = 'confirmed') AS vendor_total,
    (SELECT COUNT(*) FROM admin_alerts WHERE is_read = 0) AS unread_alerts
")->fetch();

// Distribution by University/Area
$uniDistribution = $pdo->query("
    SELECT campus_name, COUNT(*) AS count
    FROM hostels
    WHERE status = 'approved'
    GROUP BY campus_name
    ORDER BY count DESC
")->fetchAll();

// Security Alerts (recent 5)
$alerts = $pdo->query("
    SELECT a.*, u.id account_id, u.status account_status
    FROM admin_alerts a
    LEFT JOIN users u ON u.email = a.related_email
    ORDER BY a.created_at DESC
    LIMIT 5
")->fetchAll();

// Live System Activity Logs (recent 8)
$recentLogs = $pdo->query("
    SELECT l.*, u.name AS user_name, u.role AS user_role
    FROM system_logs l
    LEFT JOIN users u ON u.id = l.user_id
    ORDER BY l.created_at DESC
    LIMIT 8
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<!-- Header Title & Quick Action Toolbar -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:16px;">
  <div>
    <h1 class="section-title" style="margin:0;">System Analytics &amp; Admin Dashboard</h1>
    <p class="muted" style="margin:4px 0 0;">Real-time overview of platform escrow, university listings, vendor verification, and system security activity.</p>
  </div>
  <div class="admin-nav" style="margin:0;">
    <a class="btn" href="index.php?page=admin_vendors">Manage Vendors (<?= (int)$stats['active_vendors'] ?> Active)</a>
    <a class="btn btn-outline" href="index.php?page=admin_hostels">Listings (<?= (int)$stats['pending_hostels'] ?> Pending)</a>
    <a class="btn btn-dark" href="index.php?page=admin_payouts">Vendor Payouts (90%)</a>
    <a class="btn btn-outline" href="index.php?page=admin_logs">Audit Logs</a>
  </div>
</div>

<!-- Primary Analytical Stat Row -->
<div class="stat-row">
  <div class="stat-box" style="border-left-color:var(--primary);">
    <div class="num"><?= format_tzs($stats['payment_total']) ?></div>
    <div class="label">Total Booking Volume</div>
  </div>
  <div class="stat-box" style="border-left-color:var(--success);">
    <div class="num"><?= format_tzs($stats['commission_total']) ?></div>
    <div class="label">Platform Commission (10%)</div>
  </div>
  <div class="stat-box" style="border-left-color:#3B82F6;">
    <div class="num"><?= format_tzs($stats['vendor_total']) ?></div>
    <div class="label">Escrow Vendor Allocation (90%)</div>
  </div>
  <div class="stat-box" style="border-left-color:#8B5CF6;">
    <div class="num"><?= (int)$stats['confirmed_bookings'] ?></div>
    <div class="label">Confirmed Bookings</div>
  </div>
</div>

<!-- Secondary Metrics Grid -->
<div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:16px;margin-bottom:28px;">
  <div style="background:white;padding:16px 20px;border-radius:10px;border:1px solid var(--line);box-shadow:var(--shadow-sm);">
    <div style="font-size:12px;color:var(--gray);font-weight:700;text-transform:uppercase;">Landlords / Vendors</div>
    <div style="font-size:24px;font-weight:900;margin:4px 0;color:var(--ink);"><?= (int)$stats['total_vendors'] ?></div>
    <div style="font-size:12px;color:var(--success);font-weight:700;">✓ <?= (int)$stats['active_vendors'] ?> Verified &amp; Active</div>
  </div>

  <div style="background:white;padding:16px 20px;border-radius:10px;border:1px solid var(--line);box-shadow:var(--shadow-sm);">
    <div style="font-size:12px;color:var(--gray);font-weight:700;text-transform:uppercase;">Registered Students</div>
    <div style="font-size:24px;font-weight:900;margin:4px 0;color:var(--ink);"><?= (int)$stats['total_students'] ?></div>
    <div style="font-size:12px;color:var(--gray); font-weight:600;">Active Tenants</div>
  </div>

  <div style="background:white;padding:16px 20px;border-radius:10px;border:1px solid var(--line);box-shadow:var(--shadow-sm);">
    <div style="font-size:12px;color:var(--gray);font-weight:700;text-transform:uppercase;">Verified Properties</div>
    <div style="font-size:24px;font-weight:900;margin:4px 0;color:var(--ink);"><?= (int)$stats['approved_hostels'] ?></div>
    <div style="font-size:12px;color:#D97706;font-weight:700;"><?= (int)$stats['pending_hostels'] ?> Pending Approval</div>
  </div>

  <div style="background:white;padding:16px 20px;border-radius:10px;border:1px solid var(--line);box-shadow:var(--shadow-sm);">
    <div style="font-size:12px;color:var(--gray);font-weight:700;text-transform:uppercase;">Security Alerts</div>
    <div style="font-size:24px;font-weight:900;margin:4px 0;color:<?= $stats['unread_alerts']?'var(--error)':'var(--success)' ?>;"><?= (int)$stats['unread_alerts'] ?></div>
    <div style="font-size:12px;color:var(--gray);font-weight:600;"><?= $stats['unread_alerts'] ? 'Action Required' : 'All Systems Normal' ?></div>
  </div>
</div>

<!-- Analytical Visual Breakdowns -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:32px;">

  <!-- University Listing Distribution -->
  <div style="background:white;border:1px solid var(--line);border-radius:12px;padding:24px;box-shadow:var(--shadow-sm);">
    <h3 style="margin:0 0 16px;font-family:'Outfit',sans-serif;font-size:18px;display:flex;justify-content:space-between;align-items:center;">
      <span>🏫 University Distribution in Arusha</span>
      <span class="muted" style="font-size:12px;font-weight:600;"><?= count($uniDistribution) ?> Location(s)</span>
    </h3>
    <?php
      $maxCount = 1;
      foreach ($uniDistribution as $uRow) { if ($uRow['count'] > $maxCount) $maxCount = $uRow['count']; }
    ?>
    <?php foreach ($uniDistribution as $uRow): ?>
      <?php $pct = round(($uRow['count'] / $maxCount) * 100); ?>
      <div style="margin-bottom:12px;">
        <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;margin-bottom:4px;">
          <span><?= e($uRow['campus_name']) ?></span>
          <span style="color:var(--orange-deep);"><?= (int)$uRow['count'] ?> property(ies)</span>
        </div>
        <div style="background:#F1F5F9;height:8px;border-radius:4px;overflow:hidden;">
          <div style="background:linear-gradient(90deg, var(--orange), var(--orange-dark));width:<?= $pct ?>%;height:100%;border-radius:4px;"></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Rental Property Type Breakdown -->
  <div style="background:white;border:1px solid var(--line);border-radius:12px;padding:24px;box-shadow:var(--shadow-sm);">
    <h3 style="margin:0 0 16px;font-family:'Outfit',sans-serif;font-size:18px;">🔑 Property Type Breakdown</h3>
    <div style="display:flex;flex-direction:column;gap:16px;">
      <?php
        $totalApproved = max(1, (int)$stats['approved_hostels']);
        $hostelPct = round(((int)$stats['count_hostel_type'] / $totalApproved) * 100);
        $roomPct   = round(((int)$stats['count_room_type'] / $totalApproved) * 100);
      ?>
      <div style="background:#F8FAFC;border:1px solid var(--line);border-radius:10px;padding:16px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
          <strong style="font-size:15px;color:var(--ink);">🏢 Student Hostel Complexes</strong>
          <span style="font-weight:900;color:var(--ink);"><?= (int)$stats['count_hostel_type'] ?> (<?= $hostelPct ?>%)</span>
        </div>
        <div style="font-size:12.5px;color:var(--gray);margin-bottom:8px;">Billed per Semester (Shared/Single student rooms)</div>
        <div style="background:#E2E8F0;height:8px;border-radius:4px;overflow:hidden;">
          <div style="background:var(--ink);width:<?= $hostelPct ?>%;height:100%;"></div>
        </div>
      </div>

      <div style="background:#F8FAFC;border:1px solid var(--line);border-radius:10px;padding:16px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
          <strong style="font-size:15px;color:var(--blue-badge);">🔑 Independent Single Rooms</strong>
          <span style="font-weight:900;color:var(--blue-badge);"><?= (int)$stats['count_room_type'] ?> (<?= $roomPct ?>%)</span>
        </div>
        <div style="font-size:12.5px;color:var(--gray);margin-bottom:8px;">Billed per Month (Private studio/master rooms)</div>
        <div style="background:#E2E8F0;height:8px;border-radius:4px;overflow:hidden;">
          <div style="background:var(--blue-badge);width:<?= $roomPct ?>%;height:100%;"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Security Alerts Table -->
<h2 class="section-title">Security &amp; System Alerts</h2>
<?php if (empty($alerts)): ?>
  <div style="background:white;padding:24px;text-align:center;border-radius:10px;border:1px solid var(--line);margin-bottom:32px;">
    <p class="muted" style="margin:0;">✓ No active security alerts recorded.</p>
  </div>
<?php else: ?>
  <table class="data-table" style="margin-bottom:32px;">
    <thead>
      <tr>
        <th>Alert Description</th>
        <th>Target Account</th>
        <th>Logged Time</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($alerts as $a): ?>
        <tr>
          <td>⚠️ <?= e($a['message']) ?></td>
          <td><code><?= e($a['related_email']) ?></code></td>
          <td><?= date('d M Y, H:i', strtotime($a['created_at'])) ?></td>
          <td>
            <?php if ($a['account_id'] && $a['account_status'] === 'active'): ?>
              <form method="post" style="display:inline;">
                <input type="hidden" name="disable_email" value="<?= e($a['related_email']) ?>">
                <button class="btn btn-sm btn-outline" style="color:var(--error);border-color:var(--error);" type="submit">Disable Account</button>
              </form>
            <?php else: ?>
              <span class="status-pill status-suspended"><?= $a['account_status'] === 'suspended' ? 'Suspended' : 'No Account' ?></span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<!-- Live System Activity Logs Stream -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
  <h2 class="section-title" style="margin:0;">Recent System Activity Logs</h2>
  <a href="index.php?page=admin_logs" style="color:var(--orange-deep);font-weight:700;font-size:13px;">View all audit logs &raquo;</a>
</div>

<?php if (empty($recentLogs)): ?>
  <div style="background:white;padding:24px;text-align:center;border-radius:10px;border:1px solid var(--line);">
    <p class="muted" style="margin:0;">No system logs recorded yet.</p>
  </div>
<?php else: ?>
  <table class="data-table">
    <thead>
      <tr>
        <th>Event Type</th>
        <th>User</th>
        <th>Details</th>
        <th>IP Address</th>
        <th>Timestamp</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($recentLogs as $log): ?>
        <tr>
          <td><code style="background:#F1F5F9;padding:3px 8px;border-radius:4px;font-weight:700;"><?= e($log['event_type']) ?></code></td>
          <td>
            <?php if ($log['user_name']): ?>
              <strong><?= e($log['user_name']) ?></strong> <small class="muted">(<?= e($log['user_role']) ?>)</small>
            <?php else: ?>
              <span class="muted">System Guest</span>
            <?php endif; ?>
          </td>
          <td><?= e($log['details']) ?></td>
          <td><code><?= e($log['ip_address']) ?></code></td>
          <td><small class="muted"><?= date('d M Y, H:i:s', strtotime($log['created_at'])) ?></small></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
