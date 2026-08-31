<?php
require_login();
if (!is_student()) redirect('home');

$pdo = db();
$userId = current_user()['id'];

// Handle Student Cancellation of Pending Booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking_id'])) {
    $cId = (int)$_POST['cancel_booking_id'];
    $pdo->beginTransaction();
    try {
        $stmtCheck = $pdo->prepare('SELECT * FROM bookings WHERE id = ? AND student_id = ? AND status = "pending_payment" FOR UPDATE');
        $stmtCheck->execute([$cId, $userId]);
        $bToCancel = $stmtCheck->fetch();

        if ($bToCancel) {
            $pdo->prepare('UPDATE bookings SET status = "cancelled" WHERE id = ?')->execute([$cId]);
            $pdo->prepare('UPDATE rooms SET available_units = available_units + 1 WHERE id = ?')->execute([$bToCancel['room_id']]);
            $pdo->commit();
            system_log('booking_cancelled_by_student', 'Cancelled pending booking #' . $cId, $userId);
            flash('success', 'Booking cancelled. The room unit has been released.');
        } else {
            $pdo->rollBack();
            flash('error', 'Booking could not be cancelled.');
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        flash('error', 'Cancellation failed.');
    }
    redirect('my_bookings');
}

$stmt = $pdo->prepare(
    'SELECT b.*, h.name AS hostel_name, h.property_type, r.room_type, r.price_period, r.capacity
     FROM bookings b
     JOIN hostels h ON h.id = b.hostel_id
     JOIN rooms r ON r.id = b.room_id
     WHERE b.student_id = ?
     ORDER BY b.created_at DESC'
);
$stmt->execute([$userId]);
$bookings = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<h1 class="section-title">My Room & Hostel Bookings</h1>

<?php if (empty($bookings)): ?>
  <div style="background:white;padding:40px;text-align:center;border-radius:10px;border:1px solid var(--line);">
    <h3 style="margin-top:0;">You haven't booked a room yet.</h3>
    <p class="muted">Find trusted student hostels and private single rooms near IAA Arusha Campus.</p>
    <a class="btn" href="index.php?page=home">Browse All Properties</a>
  </div>
<?php else: ?>
<table class="data-table">
  <thead>
    <tr>
      <th>Booking Ref</th>
      <th>Hostel / Listing</th>
      <th>Room Type</th>
      <th>Amount</th>
      <th>Status</th>
      <th>Date</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($bookings as $b): ?>
    <tr>
      <td><strong>#HH-<?= str_pad((string)$b['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
      <td><?= e($b['hostel_name']) ?></td>
      <td>
        <?= e($b['room_type']) ?><br>
        <small class="muted">
          <?= $b['property_type']==='single_room' ? 'Rent per month' : get_capacity_label($b['capacity'], 'hostel') ?>
        </small>
      </td>
      <td><strong><?= format_price($b['total_amount'], $b['price_period'] ?? ($b['property_type']==='single_room'?'month':'semester')) ?></strong></td>
      <td><span class="status-pill status-<?= e($b['status']) ?>"><?= e(str_replace('_',' ',$b['status'])) ?></span></td>
      <td><?= date('d M Y, H:i', strtotime($b['created_at'])) ?></td>
      <td>
        <div style="display:flex;gap:6px;">
          <?php if ($b['status'] === 'pending_payment'): ?>
            <a class="btn btn-sm" href="index.php?page=payment&booking_id=<?= $b['id'] ?>">Pay Now</a>
            <form method="post" style="display:inline;" onsubmit="return confirm('Cancel this pending booking and release room?');">
              <input type="hidden" name="cancel_booking_id" value="<?= $b['id'] ?>">
              <button class="btn btn-sm btn-outline" style="color:var(--error);border-color:var(--error);" type="submit">Cancel</button>
            </form>
          <?php elseif ($b['status'] === 'confirmed'): ?>
            <a class="btn btn-sm btn-dark" href="index.php?page=receipt&booking_id=<?= $b['id'] ?>">Receipt &amp; owner contacts</a>
            <a class="btn btn-sm btn-outline" href="index.php?page=contract&booking_id=<?= $b['id'] ?>">Tenancy contract</a>
          <?php else: ?>
            <span class="muted">-</span>
          <?php endif; ?>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
