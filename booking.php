<?php
require_login();

if (!is_student()) {
    flash('error', 'Only student accounts can book rooms. Please sign in as a student.');
    redirect('login');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('home');
}

$roomId = (int)$_POST['room_id'];
$hostelId = (int)$_POST['hostel_id'];
$user = current_user();

$pdo = db();
$pdo->beginTransaction();

try {
    // Lock the room row so two students can't book the last unit at the same time
    $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ? AND hostel_id = ? FOR UPDATE');
    $stmt->execute([$roomId, $hostelId]);
    $room = $stmt->fetch();

    if (!$room || $room['available_units'] < 1) {
        $pdo->rollBack();
        flash('error', 'Sorry, that room is no longer available.');
        redirect('hostel_detail&id=' . $hostelId);
    }

    $stmt = $pdo->prepare('SELECT vendor_id FROM hostels WHERE id = ?');
    $stmt->execute([$hostelId]);
    $vendorId = $stmt->fetchColumn();

    $total = (float)$room['price_per_semester'];
    $split = calculate_split($total);

    $stmt = $pdo->prepare(
        'INSERT INTO bookings (student_id, room_id, hostel_id, vendor_id, total_amount, commission_rate, commission_amount, vendor_amount, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, "pending_payment")'
    );
    $stmt->execute([
        $user['id'], $roomId, $hostelId, $vendorId,
        $total, COMMISSION_RATE, $split['commission_amount'], $split['vendor_amount']
    ]);
    $bookingId = $pdo->lastInsertId();

    // Reserve the unit while payment is pending (released back if payment fails/expires — see payment_confirm.php)
    $pdo->prepare('UPDATE rooms SET available_units = available_units - 1 WHERE id = ?')->execute([$roomId]);

    $pdo->commit();
    redirect('payment&booking_id=' . $bookingId);

} catch (Exception $e) {
    $pdo->rollBack();
    flash('error', 'Something went wrong creating your booking. Please try again.');
    redirect('hostel_detail&id=' . $hostelId);
}
