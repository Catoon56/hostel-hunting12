<?php
require_role('student');
require_once __DIR__ . '/../includes/contract_pdf.php';

$bookingId = (int)($_GET['booking_id'] ?? 0);
$stmt = db()->prepare("SELECT b.*, h.name AS hostel_name, h.property_type, h.address, h.campus_name, h.distance_from_campus_km, h.amenities, r.room_type, r.capacity, r.price_period, r.price_per_semester, r.total_units, s.name AS student_name, s.email AS student_email, s.phone AS student_phone, v.name AS vendor_name, v.email AS vendor_email, v.phone AS vendor_phone FROM bookings b JOIN hostels h ON h.id = b.hostel_id JOIN rooms r ON r.id = b.room_id JOIN users s ON s.id = b.student_id JOIN users v ON v.id = b.vendor_id WHERE b.id = ? AND b.student_id = ? AND b.status = 'confirmed' LIMIT 1");
$stmt->execute([$bookingId, (int)current_user()['id']]);
$booking = $stmt->fetch();
if (!$booking) { flash('error', 'A tenancy contract is available only after a confirmed payment.'); redirect('my_bookings'); }
send_booking_contract_pdf($booking);
