<?php
require_role('admin');
ensure_vendor_documents_table();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['document_id'], $_POST['review_status'])) {
        $docId = (int)$_POST['document_id'];
        $status = in_array($_POST['review_status'], ['approved', 'rejected'], true) ? $_POST['review_status'] : 'pending';
        $note = substr(trim($_POST['admin_note'] ?? ''), 0, 500);

        $pdo->prepare('UPDATE vendor_documents SET review_status = ?, admin_note = ?, reviewed_at = NOW() WHERE id = ?')
            ->execute([$status, $note ?: null, $docId]);

        system_log('vendor_document_reviewed', 'Document #' . $docId . ' set to ' . $status, (int)current_user()['id']);

        // One-Click Document Approval & Vendor Account Activation
        if (!empty($_POST['verify_vendor_id'])) {
            $vId = (int)$_POST['verify_vendor_id'];
            $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role = 'vendor'")->execute([$vId]);
            system_log('vendor_verified_from_doc_review', 'Vendor ID ' . $vId . ' verified & activated from document review.', (int)current_user()['id']);
            flash('success', 'Document approved AND Vendor Account VERIFIED & ACTIVATED successfully!');
        } else {
            flash('success', 'Document review updated to ' . strtoupper($status) . '.');
        }
        redirect('admin_vendor_documents');
    }

    if (isset($_POST['direct_verify_vendor_id'])) {
        $vId = (int)$_POST['direct_verify_vendor_id'];
        $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role = 'vendor'")->execute([$vId]);
        system_log('vendor_verified_direct', 'Vendor ID ' . $vId . ' account verified.', (int)current_user()['id']);
        flash('success', 'Vendor Account VERIFIED & ACTIVATED successfully! Properties are now eligible for public search.');
        redirect('admin_vendor_documents');
    }
}

$documents = $pdo->query("
    SELECT d.*,
           u.id AS vendor_user_id,
           u.name AS vendor_name,
           u.email AS vendor_email,
           u.phone AS vendor_phone,
           u.status AS vendor_account_status,
           u.nida_number,
           u.tin_number,
           u.business_name
    FROM vendor_documents d
    JOIN users u ON u.id = d.vendor_id
    JOIN (
        SELECT vendor_id, document_type, MAX(id) latest_id
        FROM vendor_documents
        GROUP BY vendor_id, document_type
    ) l ON l.latest_id = d.id
    ORDER BY FIELD(d.review_status, 'pending','rejected','approved'), d.created_at ASC
")->fetchAll();

$types = [
    'house_card' => '🏠 House Ownership Card / Title Deed',
    'nida_doc' => '🪪 NIDA National ID Copy',
    'tin_doc' => '📄 TRA TIN Tax Certificate Copy',
    'business_license' => '📜 Business / Landlord Permit',
    'national_id' => '🪪 National ID',
    'ownership_certificate' => '🏠 Ownership Certificate',
    'university_verification_letter' => '🏛️ University Verification Letter',
];

require __DIR__ . '/../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
  <div>
    <h1 class="section-title" style="margin:0;">Landlord Document Review &amp; Account Verification</h1>
    <p class="muted" style="margin:4px 0 0;">Inspect house cards, NIDA IDs, and TIN tax certificates. Approve documents and verify landlord accounts to enable public listings.</p>
  </div>
  <a class="btn btn-outline" href="index.php?page=admin_vendors">&laquo; Back to Vendor Management</a>
</div>

<?php if (empty($documents)): ?>
  <div style="background:white;padding:40px;text-align:center;border-radius:10px;border:1px solid var(--line);">
    <h3>No verification documents submitted yet.</h3>
  </div>
<?php else: ?>
<table class="data-table">
  <thead>
    <tr>
      <th>Landlord &amp; Verification Status</th>
      <th>Document Category</th>
      <th>Submitted Date</th>
      <th>Uploaded File</th>
      <th>Review &amp; Account Verification</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($documents as $doc): ?>
    <tr>
      <td>
        <strong><?= e($doc['vendor_name']) ?></strong><br>
        <small class="muted"><?= e($doc['vendor_email']) ?> | 📞 <?= e($doc['vendor_phone']) ?></small>

        <?php if ($doc['business_name']): ?>
          <div style="font-size:12px;color:var(--orange-deep);margin-top:2px;">🏢 <?= e($doc['business_name']) ?></div>
        <?php endif; ?>

        <?php if ($doc['nida_number'] || $doc['tin_number']): ?>
          <div style="font-size:11.5px;color:var(--gray);margin-top:3px;">
            <?= $doc['nida_number'] ? 'NIDA: <code>' . e($doc['nida_number']) . '</code> ' : '' ?>
            <?= $doc['tin_number'] ? 'TIN: <code>' . e($doc['tin_number']) . '</code>' : '' ?>
          </div>
        <?php endif; ?>

        <div style="margin-top:6px;">
          <?php if ($doc['vendor_account_status'] === 'active'): ?>
            <span class="status-pill status-approved" style="font-size:11px;">✓ VERIFIED VENDOR ACCOUNT</span>
          <?php else: ?>
            <span class="status-pill status-pending" style="font-size:11px;">⏳ UNVERIFIED (PENDING)</span>
            <form method="post" style="display:inline;margin-left:4px;">
              <input type="hidden" name="direct_verify_vendor_id" value="<?= $doc['vendor_user_id'] ?>">
              <button class="btn btn-sm" style="background:var(--success);padding:2px 8px;font-size:11px;" type="submit">Verify Account Now</button>
            </form>
          <?php endif; ?>
        </div>
      </td>

      <td>
        <strong><?= e($types[$doc['document_type']] ?? $doc['document_type']) ?></strong>
      </td>

      <td><?= date('d M Y, H:i', strtotime($doc['created_at'])) ?></td>

      <td>
        <a class="btn btn-sm btn-outline" href="index.php?page=vendor_document&id=<?= $doc['id'] ?>" target="_blank">📄 View Document</a>
      </td>

      <td>
        <form method="post" style="display:flex;flex-direction:column;gap:8px;align-items:flex-start;">
          <input type="hidden" name="document_id" value="<?= $doc['id'] ?>">
          <input type="text" name="admin_note" value="<?= e($doc['admin_note'] ?? '') ?>" placeholder="Review note / feedback" style="padding:6px;font-size:12px;width:100%;max-width:220px;border-radius:6px;border:1px solid var(--line);">

          <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
            <button class="btn btn-sm" style="background:var(--success);" name="review_status" value="approved">Approve Document</button>
            <?php if ($doc['vendor_account_status'] !== 'active'): ?>
              <button class="btn btn-sm" style="background:#2563EB;" name="review_status" value="approved" onclick="this.form.appendChild(Object.assign(document.createElement('input'), {type:'hidden', name:'verify_vendor_id', value:'<?= $doc['vendor_user_id'] ?>'}))">Approve &amp; Verify Vendor</button>
            <?php endif; ?>
            <button class="btn btn-sm btn-outline" style="color:var(--error);border-color:var(--error);" name="review_status" value="rejected">Reject Document</button>
          </div>

          <div style="margin-top:2px;">
            <span class="status-pill status-<?= e($doc['review_status']) ?>"><?= e($doc['review_status']) ?></span>
          </div>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
