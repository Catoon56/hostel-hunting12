<?php
require_role('student');
$userId = (int)current_user()['id'];
$stmt = db()->prepare("SELECT COUNT(*) total, SUM(status = 'confirmed') confirmed, SUM(status = 'pending_payment') pending FROM bookings WHERE student_id = ?");
$stmt->execute([$userId]);
$stats = $stmt->fetch();
$recent = db()->prepare("SELECT b.*, h.name hostel_name, r.room_type FROM bookings b JOIN hostels h ON h.id=b.hostel_id JOIN rooms r ON r.id=b.room_id WHERE b.student_id=? ORDER BY b.created_at DESC LIMIT 5");
$recent->execute([$userId]); $bookings = $recent->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1 class="section-title">Student Dashboard</h1>
<div class="stat-row"><div class="stat-box"><div class="num"><?= (int)$stats['total'] ?></div><div class="label">My Bookings</div></div><div class="stat-box"><div class="num"><?= (int)$stats['confirmed'] ?></div><div class="label">Confirmed Stays</div></div><div class="stat-box"><div class="num"><?= (int)$stats['pending'] ?></div><div class="label">Payments Pending</div></div></div>
<div class="admin-nav"><a class="btn" href="index.php?page=home">Browse Hostels</a><a class="btn btn-dark" href="index.php?page=my_bookings">View All My Bookings</a></div>
<h2 class="section-title">Recent Bookings</h2>
<?php if (!$bookings): ?><p>You have not booked a room yet. <a href="index.php?page=home">Find a hostel</a>.</p><?php else: ?><table class="data-table"><thead><tr><th>Hostel</th><th>Room</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach ($bookings as $b): ?><tr><td><?= e($b['hostel_name']) ?></td><td><?= e($b['room_type']) ?></td><td><?= format_tzs($b['total_amount']) ?></td><td><span class="status-pill status-<?= e($b['status']) ?>"><?= e(str_replace('_',' ',$b['status'])) ?></span></td><td><?= date('d M Y', strtotime($b['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
