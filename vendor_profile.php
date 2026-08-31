<?php
require_role('vendor');
require_once __DIR__ . '/../includes/vendor_documents.php';
$pdo = db();
$vendorId = (int)current_user()['id'];

// Ensure extra profile columns exist on users table
try { $pdo->exec("ALTER TABLE users ADD COLUMN nida_number VARCHAR(50) NULL"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN tin_number VARCHAR(50) NULL"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE users ADD COLUMN business_name VARCHAR(150) NULL"); } catch (Exception $e) {}

ensure_vendor_documents_table();

$docLabels = [
    'house_card' => [
        'title' => '🏠 House Ownership Card / Title Deed',
        'desc' => 'Official copy of house card, property title deed, or land purchase agreement.'
    ],
    'nida_doc' => [
        'title' => '🪪 NIDA National ID Copy',
        'desc' => 'Scanned copy or clear photo of your NIDA National Identity Card or NIDA Slip.'
    ],
    'tin_doc' => [
        'title' => '📄 TRA TIN Tax Certificate Copy',
        'desc' => 'Copy of your TRA Tax Identification Number (TIN) certificate.'
    ],
    'business_license' => [
        'title' => '📜 Business / Landlord Permit (Optional)',
        'desc' => 'Local government permit or commercial housing license (if applicable).'
    ],
];

// Handle Profile Details Update & Document Uploads
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Update Profile Information
    if ($action === 'update_profile') {
        $name        = trim($_POST['name'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $business    = trim($_POST['business_name'] ?? '');
        $nidaNumber  = trim($_POST['nida_number'] ?? '');
        $tinNumber   = trim($_POST['tin_number'] ?? '');

        if ($name && $phone) {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, business_name = ?, nida_number = ?, tin_number = ? WHERE id = ?');
            $stmt->execute([$name, $phone, $business, $nidaNumber, $tinNumber, $vendorId]);
            system_log('vendor_profile_updated', 'Vendor updated profile info & TIN/NIDA numbers.', $vendorId);
            flash('success', 'Profile details updated successfully.');
        } else {
            flash('error', 'Name and Phone number are required.');
        }
        redirect('vendor_profile');
    }

    // Upload Verification Documents
    if ($action === 'upload_documents') {
        $savedCount = 0;
        foreach ($docLabels as $type => $info) {
            $file = $_FILES[$type] ?? ['error' => UPLOAD_ERR_NO_FILE];
            $stored = save_vendor_document($file, $type);
            if ($stored) {
                $stmt = $pdo->prepare('INSERT INTO vendor_documents (vendor_id, document_type, original_name, storage_name, review_status) VALUES (?, ?, ?, ?, "pending")');
                $stmt->execute([$vendorId, $type, $stored['original_name'], $stored['storage_name']]);
                $savedCount++;
            } elseif (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                flash('error', 'Document file must be PDF, JPG, or PNG under 10MB.');
                redirect('vendor_profile');
            }
        }

        if ($savedCount > 0) {
            system_log('vendor_documents_uploaded', 'Vendor uploaded ' . $savedCount . ' verification document(s).', $vendorId);
            flash('success', $savedCount . ' verification document(s) uploaded successfully and sent for Admin review.');
        } else {
            flash('error', 'Please choose at least one document file to upload.');
        }
        redirect('vendor_profile');
    }
}

// Fetch Vendor User Details
$stmtU = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmtU->execute([$vendorId]);
$vendor = $stmtU->fetch();

// Fetch Latest Uploaded Documents per Type
$stmtDocs = $pdo->prepare('
    SELECT d.*
    FROM vendor_documents d
    JOIN (
        SELECT document_type, MAX(id) AS latest_id
        FROM vendor_documents
        WHERE vendor_id = ?
        GROUP BY document_type
    ) l ON l.latest_id = d.id
    ORDER BY d.created_at DESC
');
$stmtDocs->execute([$vendorId]);
$documents = [];
foreach ($stmtDocs->fetchAll() as $doc) {
    $documents[$doc['document_type']] = $doc;
}

require __DIR__ . '/../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
  <div>
    <h1 class="section-title" style="margin:0;">Landlord Verification &amp; Profile</h1>
    <p class="muted" style="margin:4px 0 0;">Manage your profile details and upload verification documents (House Card, NIDA ID &amp; TIN Certificate).</p>
  </div>
  <div>
    <?php if ($vendor['status'] === 'active'): ?>
      <span class="status-pill status-approved" style="font-size:14px;padding:6px 16px;">✓ VERIFIED VENDOR ACCOUNT</span>
    <?php else: ?>
      <span class="status-pill status-pending" style="font-size:14px;padding:6px 16px;">⏳ PENDING ADMIN VERIFICATION</span>
    <?php endif; ?>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1.2fr;gap:28px;align-items:start;">

  <!-- Form 1: Vendor Profile & Account Information -->
  <div class="form-card" style="margin:0;max-width:100%;">
    <h2 style="margin-top:0;">1. Personal &amp; Business Profile</h2>
    <form method="post">
      <input type="hidden" name="action" value="update_profile">

      <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="name" value="<?= e($vendor['name']) ?>" required>
      </div>

      <div class="form-group">
        <label>Email Address</label>
        <input type="email" value="<?= e($vendor['email']) ?>" disabled style="background:#F1F5F9;">
        <small class="muted">Email cannot be changed.</small>
      </div>

      <div class="form-group">
        <label>Phone Number (Mobile Money Payout Line)</label>
        <input type="text" name="phone" value="<?= e($vendor['phone']) ?>" placeholder="e.g. 0754123456" required>
      </div>

      <div class="form-group">
        <label>Business / Hostel Brand Name</label>
        <input type="text" name="business_name" value="<?= e($vendor['business_name'] ?? '') ?>" placeholder="e.g. Sakina Executive Housing Agency">
      </div>

      <div class="form-group">
        <label>NIDA National ID Number</label>
        <input type="text" name="nida_number" value="<?= e($vendor['nida_number'] ?? '') ?>" placeholder="e.g. 19901234-56789-00001-22">
      </div>

      <div class="form-group">
        <label>TRA TIN Tax Number</label>
        <input type="text" name="tin_number" value="<?= e($vendor['tin_number'] ?? '') ?>" placeholder="e.g. 123-456-789">
      </div>

      <div style="margin-top:20px;">
        <button class="btn btn-block" type="submit">Save Profile Details</button>
      </div>
    </form>
  </div>

  <!-- Form 2: Upload Verification Documents (House Card, NIDA, TIN) -->
  <div class="form-card" style="margin:0;max-width:100%;">
    <h2 style="margin-top:0;">2. Verification Documents</h2>
    <p style="font-size:13px;color:var(--gray);margin-top:-8px;margin-bottom:20px;">
      Upload clear PDF or image copies of your property ownership card, NIDA identity, and TIN tax certificate for admin verification.
    </p>

    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="upload_documents">

      <?php foreach ($docLabels as $type => $info): ?>
        <?php $existingDoc = $documents[$type] ?? null; ?>
        <div style="border:1.5px solid var(--line);border-radius:10px;padding:16px;margin-bottom:16px;background:#FAFDFB;">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;">
            <div>
              <strong style="font-size:14.5px;color:var(--ink);"><?= e($info['title']) ?></strong>
              <div style="font-size:12px;color:var(--gray);margin-top:2px;"><?= e($info['desc']) ?></div>
            </div>
            <div>
              <?php if ($existingDoc): ?>
                <?php if ($existingDoc['review_status'] === 'approved'): ?>
                  <span class="status-pill status-approved">✓ APPROVED</span>
                <?php elseif ($existingDoc['review_status'] === 'rejected'): ?>
                  <span class="status-pill status-rejected">❌ REJECTED</span>
                <?php else: ?>
                  <span class="status-pill status-pending">⏳ PENDING REVIEW</span>
                <?php endif; ?>
              <?php else: ?>
                <span class="muted" style="font-size:11px;font-weight:700;">NOT UPLOADED</span>
              <?php endif; ?>
            </div>
          </div>

          <?php if ($existingDoc): ?>
            <div style="background:white;padding:10px;border-radius:6px;border:1px solid var(--line);margin:10px 0;font-size:13px;display:flex;justify-content:space-between;align-items:center;">
              <div>
                📄 <a href="index.php?page=vendor_document&id=<?= $existingDoc['id'] ?>" target="_blank" style="color:var(--primary);font-weight:700;"><?= e($existingDoc['original_name']) ?></a>
                <span class="muted" style="font-size:11px;margin-left:8px;">Uploaded <?= date('d M Y', strtotime($existingDoc['created_at'])) ?></span>
              </div>
              <a class="btn btn-sm btn-outline" href="index.php?page=vendor_document&id=<?= $existingDoc['id'] ?>" target="_blank">View File</a>
            </div>
            <?php if ($existingDoc['admin_note']): ?>
              <div style="font-size:12px;color:var(--error);background:#FEF2F2;padding:8px 12px;border-radius:6px;margin-bottom:10px;">
                <strong>Admin Note:</strong> <?= e($existingDoc['admin_note']) ?>
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <div style="margin-top:8px;">
            <input type="file" name="<?= e($type) ?>" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" style="font-size:12px;padding:6px;width:100%;">
          </div>
        </div>
      <?php endforeach; ?>

      <div style="margin-top:20px;">
        <button class="btn btn-block" type="submit">Submit Verification Documents</button>
      </div>
    </form>
  </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
