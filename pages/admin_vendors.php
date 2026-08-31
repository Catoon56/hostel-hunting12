<?php
require_role('admin');
ensure_security_tables();
$pdo = db();

// Handle Actions: Add Vendor, Update Status, Remove Vendor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_vendor') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $status   = $_POST['status'] === 'active' ? 'active' : 'pending';

        if ($name && $email && $phone && $password) {
            $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $stmtCheck->execute([$email]);
            if ($stmtCheck->fetch()) {
                flash('error', 'A user with email ' . $email . ' already exists.');
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password_hash, role, is_vendor, status) VALUES (?, ?, ?, ?, "vendor", 1, ?)');
                $stmt->execute([$name, $email, $phone, $hash, $status]);
                system_log('vendor_created_by_admin', 'Admin created vendor: ' . $email, (int)current_user()['id']);
                flash('success', 'Vendor account "' . e($name) . '" created successfully (' . ($status==='active'?'Verified & Active':'Pending Approval') . ').');
            }
        } else {
            flash('error', 'Please fill in all vendor fields.');
        }
        redirect('admin_vendors');
    }

    if ($action === 'update_status' && isset($_POST['vendor_id'], $_POST['status'])) {
        $vId = (int)$_POST['vendor_id'];
        $newStatus = in_array($_POST['status'], ['active', 'pending', 'suspended'], true) ? $_POST['status'] : 'suspended';
        $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'vendor'")->execute([$newStatus, $vId]);
        system_log('vendor_status_' . $newStatus, 'Vendor ID ' . $vId . ' status set to ' . $newStatus, (int)current_user()['id']);
        flash('success', 'Vendor status updated to ' . strtoupper($newStatus) . '.');
        redirect('admin_vendors');
    }

    if ($action === 'remove_vendor' && isset($_POST['vendor_id'])) {
        $vId = (int)$_POST['vendor_id'];
        $stmtName = $pdo->prepare("SELECT name FROM users WHERE id = ? AND role = 'vendor'");
        $stmtName->execute([$vId]);
        $vName = $stmtName->fetchColumn();

        if ($vName) {
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'vendor'")->execute([$vId]);
            system_log('vendor_deleted_by_admin', 'Admin deleted vendor #' . $vId . ' (' . $vName . ')', (int)current_user()['id']);
            flash('success', 'Vendor account "' . e($vName) . '" has been permanently removed.');
        }
        redirect('admin_vendors');
    }
}

$vendors = $pdo->query("
    SELECT u.*,
           COUNT(DISTINCT h.id) AS hostel_count,
           COALESCE(SUM(CASE WHEN b.status='confirmed' THEN b.vendor_amount ELSE 0 END), 0) AS earnings
    FROM users u
    LEFT JOIN hostels h ON h.vendor_id = u.id
    LEFT JOIN bookings b ON b.vendor_id = u.id
    WHERE u.role = 'vendor'
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
  <div>
    <h1 class="section-title" style="margin:0;">Manage Landlords &amp; Vendors</h1>
    <p class="muted" style="margin:4px 0 0;">Verify vendor accounts, add new vendors, review documents, and manage platform listings.</p>
  </div>
  <div style="display:flex;gap:10px;">
    <button class="btn" onclick="document.getElementById('addVendorModal').style.display='block'">+ Add New Vendor</button>
    <a class="btn btn-outline" href="index.php?page=admin_vendor_documents">Verify Documents</a>
  </div>
</div>

<div class="alert alert-success" style="background:#EFF6FF;color:#1E40AF;border-color:#BFDBFE;margin-bottom:24px;">
  <span>🛡️ <strong>Vendor Verification System:</strong> Properties of a landlord only appear on public search results when their account is <strong>VERIFIED (ACTIVE)</strong> and the property listing is APPROVED.</span>
</div>

<!-- Modal / Form: Add New Vendor -->
<div id="addVendorModal" style="display:none;background:white;border:1.5px solid var(--line);border-radius:12px;padding:24px;margin-bottom:24px;box-shadow:var(--shadow-md);">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;border-bottom:1px solid var(--line);padding-bottom:10px;">
    <h3 style="margin:0;font-family:'Outfit',sans-serif;">Add New Vendor / Landlord</h3>
    <button onclick="document.getElementById('addVendorModal').style.display='none'" style="all:unset;cursor:pointer;font-size:20px;font-weight:800;color:var(--gray);">&times;</button>
  </div>
  <form method="post">
    <input type="hidden" name="action" value="add_vendor">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="name" placeholder="e.g. Mary Kimaro (Sakina Rentals)" required>
      </div>
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="vendor@example.com" required>
      </div>
      <div class="form-group">
        <label>Phone Number (Mobile Money)</label>
        <input type="text" name="phone" placeholder="0754000000" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Set initial password" required>
      </div>
      <div class="form-group" style="grid-column: span 2;">
        <label>Verification Status</label>
        <select name="status">
          <option value="active">Verified &amp; Active (Properties will display once approved)</option>
          <option value="pending">Pending Admin Document Review</option>
        </select>
      </div>
    </div>
    <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:12px;">
      <button type="button" class="btn btn-outline" onclick="document.getElementById('addVendorModal').style.display='none'">Cancel</button>
      <button type="submit" class="btn">Create Vendor Account</button>
    </div>
  </form>
</div>

<!-- Table: Vendor List -->
<?php if (empty($vendors)): ?>
  <div style="background:white;padding:40px;text-align:center;border-radius:10px;border:1px solid var(--line);">
    <h3>No vendors found.</h3>
  </div>
<?php else: ?>
<table class="data-table">
  <thead>
    <tr>
      <th>Vendor Name &amp; Contact</th>
      <th>Phone</th>
      <th>Listings</th>
      <th>Confirmed Revenue</th>
      <th>Verification Status</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($vendors as $v): ?>
    <tr>
      <td>
        <strong><?= e($v['name']) ?></strong><br>
        <small class="muted"><?= e($v['email']) ?></small>
      </td>
      <td>📞 <a href="tel:<?= e($v['phone']) ?>" style="color:var(--orange);font-weight:600;"><?= e($v['phone']) ?></a></td>
      <td>
        <strong><?= (int)$v['hostel_count'] ?> property(ies)</strong><br>
        <a href="index.php?page=admin_hostels" style="font-size:12px;color:var(--orange-deep);">View properties &raquo;</a>
      </td>
      <td><strong style="color:var(--success);"><?= format_tzs($v['earnings']) ?></strong></td>
      <td>
        <?php if ($v['status'] === 'active'): ?>
          <span class="status-pill status-approved">✓ VERIFIED (ACTIVE)</span>
        <?php elseif ($v['status'] === 'pending'): ?>
          <span class="status-pill status-pending">⏳ PENDING VERIFICATION</span>
        <?php else: ?>
          <span class="status-pill status-suspended">⛔ SUSPENDED</span>
        <?php endif; ?>
      </td>
      <td>
        <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
          <?php if ($v['status'] !== 'active'): ?>
            <form method="post" style="display:inline;">
              <input type="hidden" name="action" value="update_status">
              <input type="hidden" name="vendor_id" value="<?= $v['id'] ?>">
              <input type="hidden" name="status" value="active">
              <button class="btn btn-sm" style="background:var(--success);" type="submit">Verify / Activate</button>
            </form>
          <?php else: ?>
            <form method="post" style="display:inline;">
              <input type="hidden" name="action" value="update_status">
              <input type="hidden" name="vendor_id" value="<?= $v['id'] ?>">
              <input type="hidden" name="status" value="suspended">
              <button class="btn btn-sm btn-outline" style="color:#D97706;border-color:#D97706;" type="submit">Suspend</button>
            </form>
          <?php endif; ?>

          <form method="post" style="display:inline;" onsubmit="return confirm('Permanently remove vendor <?= e(addslashes($v['name'])) ?> and delete account?');">
            <input type="hidden" name="action" value="remove_vendor">
            <input type="hidden" name="vendor_id" value="<?= $v['id'] ?>">
            <button class="btn btn-sm btn-outline" style="color:var(--error);border-color:var(--error);" type="submit">Remove</button>
          </form>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
