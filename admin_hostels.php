<?php
require_role('admin'); $pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hostel_id'], $_POST['status'])) {
    $status = $_POST['status'] === 'approved' ? 'approved' : 'rejected';
    $stmt = $pdo->prepare("UPDATE hostels SET status=? WHERE id=? AND status='pending'"); $stmt->execute([$status, (int)$_POST['hostel_id']]);
    system_log('hostel_' . $status, 'Hostel ID ' . (int)$_POST['hostel_id'] . ' ' . $status . ' by admin.', (int)current_user()['id']);
    flash('success', 'Hostel ' . $status . '.'); redirect('admin_hostels');
}
$hostels = $pdo->query("SELECT h.*, u.name vendor_name, u.email vendor_email FROM hostels h JOIN users u ON u.id=h.vendor_id ORDER BY FIELD(h.status, 'pending', 'rejected', 'approved'), h.created_at DESC")->fetchAll();
require __DIR__ . '/../includes/header.php'; ?>
<h1 class="section-title">Hostel Listing Review</h1><p class="page-note">Review vendor-submitted listings and decide whether they are visible to students.</p>
<table class="data-table"><thead><tr><th>Hostel</th><th>Vendor</th><th>Campus</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead><tbody><?php foreach ($hostels as $h): ?><tr><td><?= e($h['name']) ?></td><td><?= e($h['vendor_name']) ?><br><small><?= e($h['vendor_email']) ?></small></td><td><?= e($h['campus_name']) ?></td><td><span class="status-pill status-<?= e($h['status']) ?>"><?= e($h['status']) ?></span></td><td><?= date('d M Y', strtotime($h['created_at'])) ?></td><td><?php if ($h['status'] === 'pending'): ?><form method="post" class="inline-form"><input type="hidden" name="hostel_id" value="<?= $h['id'] ?>"><button class="text-action approve" name="status" value="approved">Approve</button><button class="text-action reject" name="status" value="rejected">Reject</button></form><?php else: ?>-<?php endif; ?></td></tr><?php endforeach; ?></tbody></table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
