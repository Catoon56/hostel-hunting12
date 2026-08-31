<?php

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function format_tzs($amount): string {
    return number_format((float)$amount, 0) . ' TZS';
}

function format_price($amount, string $period = 'semester'): string {
    $unit = $period === 'month' ? '/ month' : '/ semester';
    return number_format((float)$amount, 0) . ' TZS ' . $unit;
}

function get_capacity_label(?int $capacity, string $propertyType = 'hostel'): string {
    if ($propertyType === 'single_room') {
        return 'Private Room';
    }
    $cap = max(1, (int)$capacity);
    return $cap === 1 ? '1 Student / Room' : $cap . ' Students / Room';
}

function redirect(string $page): void {
    header('Location: index.php?page=' . $page);
    exit;
}

/** Signed, vendor-only link used by the booking receipt QR code. */
function booking_verification_token(int $bookingId): string {
    return hash_hmac('sha256', 'booking-payment:' . $bookingId, BOOKING_VERIFY_SECRET);
}

function booking_verification_url(int $bookingId): string {
    return rtrim(APP_URL, '/') . '/index.php?page=verify_payment&booking_id=' . $bookingId . '&token=' . booking_verification_token($bookingId);
}

function ensure_vendor_documents_table(): void {
    static $ready = false;
    if ($ready) return;
    db()->exec("CREATE TABLE IF NOT EXISTS vendor_documents (id INT AUTO_INCREMENT PRIMARY KEY, vendor_id INT NOT NULL, document_type VARCHAR(50) NOT NULL, original_name VARCHAR(255) NOT NULL, storage_name VARCHAR(255) NOT NULL, review_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending', admin_note VARCHAR(500) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, reviewed_at TIMESTAMP NULL, FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE, INDEX idx_vendor_documents_vendor_type (vendor_id, document_type)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ready = true;
}

function ensure_vendor_approval_schema(): void {
    static $ready = false;
    if ($ready) return;
    $pdo = db();
    $pdo->exec("ALTER TABLE users MODIFY status ENUM('pending','active','suspended') NOT NULL DEFAULT 'active'");
    $ready = true;
}

function ensure_hostel_gender_column(): void {
    static $ready = false;
    if ($ready) return;
    $pdo = db();
    if (!$pdo->query("SHOW COLUMNS FROM hostels LIKE 'gender_policy'")->fetch()) {
        $pdo->exec("ALTER TABLE hostels ADD COLUMN gender_policy ENUM('boys','girls','mixed') NOT NULL DEFAULT 'mixed' AFTER property_type");
    }
    $ready = true;
}

/** Split a booking's total into platform commission + vendor payout. Stored on the booking row itself. */
function calculate_split(float $total, float $commissionRate = COMMISSION_RATE): array {
    $commission = round($total * ($commissionRate / 100), 2);
    $vendorAmount = round($total - $commission, 2);
    return [
        'commission_amount' => $commission,
        'vendor_amount'     => $vendorAmount,
    ];
}

function get_hostel_media(int $hostelId): array {
    $stmt = db()->prepare('SELECT * FROM hostel_media WHERE hostel_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$hostelId]);
    return $stmt->fetchAll();
}

function get_hostel_rooms(int $hostelId): array {
    $stmt = db()->prepare('SELECT * FROM rooms WHERE hostel_id = ? ORDER BY price_per_semester ASC');
    $stmt->execute([$hostelId]);
    return $stmt->fetchAll();
}

function get_hostel_rating(int $hostelId): array {
    $stmt = db()->prepare('SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS review_count FROM reviews WHERE hostel_id = ?');
    $stmt->execute([$hostelId]);
    $res = $stmt->fetch();
    return [
        'avg'   => round((float)($res['avg_rating'] ?? 0), 1),
        'count' => (int)($res['review_count'] ?? 0),
    ];
}

function get_hostel_reviews(int $hostelId): array {
    $stmt = db()->prepare('SELECT r.*, u.name AS student_name FROM reviews r JOIN users u ON u.id = r.student_id WHERE r.hostel_id = ? ORDER BY r.created_at DESC');
    $stmt->execute([$hostelId]);
    return $stmt->fetchAll();
}

function flash(string $key, ?string $message = null) {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return;
    }
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}
