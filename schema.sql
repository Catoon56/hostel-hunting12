-- Hostel Hunting System — Database Schema (IAA Arusha Campus)
-- Import this: mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS iaa_hostels CHARACTER SET utf8mb4;
USE iaa_hostels;

-- =========================================================
-- USERS (students, vendors, admin — one table, role column)
-- =========================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student','vendor','admin') NOT NULL DEFAULT 'student',
    is_vendor TINYINT(1) NOT NULL DEFAULT 0,   -- convenience flag, kept in sync with role
    status ENUM('pending','active','suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================================================
-- HOSTELS / PROPERTY LISTINGS (owned by a vendor)
-- property_type: 'hostel' (complex with room types & capacity) or 'single_room' (standalone room rental)
-- =========================================================
CREATE TABLE IF NOT EXISTS hostels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    property_type ENUM('hostel','single_room') NOT NULL DEFAULT 'hostel',
    gender_policy ENUM('boys','girls','mixed') NOT NULL DEFAULT 'mixed',
    description TEXT,
    address VARCHAR(255),
    campus_name VARCHAR(150) DEFAULT 'IAA Main Campus Njiro',
    distance_from_campus_km DECIMAL(4,2) DEFAULT 0.5,
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    amenities VARCHAR(500) DEFAULT 'Free WiFi, 24/7 Security, Water Supply',
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS vendor_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    document_type VARCHAR(50) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    storage_name VARCHAR(255) NOT NULL,
    review_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_vendor_documents_vendor_type (vendor_id, document_type)
);

-- =========================================================
-- HOSTEL MEDIA (images / short videos)
-- =========================================================
CREATE TABLE IF NOT EXISTS hostel_media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT NOT NULL,
    media_type ENUM('image','video') NOT NULL DEFAULT 'image',
    cloud_url VARCHAR(500) NOT NULL,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- =========================================================
-- ROOMS (each hostel/property has one or more room types)
-- capacity: Number of students per room (used for hostels, NULL/ignored for single_room)
-- price_period: 'semester' for hostels, 'month' for single_room
-- =========================================================
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hostel_id INT NOT NULL,
    room_type VARCHAR(100) NOT NULL,       -- e.g. Single, Double, Shared (4-in-1), Private Room
    capacity INT NULL DEFAULT 1,            -- Number of students per room (for hostels)
    price_per_semester DECIMAL(12,2) NOT NULL, -- Amount in TZS
    price_period ENUM('semester','month') NOT NULL DEFAULT 'semester',
    total_units INT NOT NULL DEFAULT 1,
    available_units INT NOT NULL DEFAULT 1,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
);

-- =========================================================
-- BOOKINGS
-- =========================================================
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    room_id INT NOT NULL,
    hostel_id INT NOT NULL,
    vendor_id INT NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL,
    commission_rate DECIMAL(4,2) NOT NULL DEFAULT 10.00,   -- % kept for audit trail
    commission_amount DECIMAL(12,2) NOT NULL,
    vendor_amount DECIMAL(12,2) NOT NULL,
    status ENUM('pending_payment','confirmed','cancelled') NOT NULL DEFAULT 'pending_payment',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    FOREIGN KEY (hostel_id) REFERENCES hostels(id),
    FOREIGN KEY (vendor_id) REFERENCES users(id)
);

-- =========================================================
-- REVIEWS & RATINGS
-- =========================================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    hostel_id INT NOT NULL,
    student_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =========================================================
-- TRANSACTIONS (mobile money payment attempts)
-- =========================================================
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    provider VARCHAR(50) DEFAULT 'selcom',
    phone_number VARCHAR(20),
    gateway_order_id VARCHAR(100),
    amount DECIMAL(12,2) NOT NULL,
    status ENUM('initiated','success','failed') NOT NULL DEFAULT 'initiated',
    raw_response TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- =========================================================
-- VENDOR PAYOUTS (batched disbursement of the 90% vendor share)
-- =========================================================
CREATE TABLE IF NOT EXISTS vendor_payouts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    total_bookings_amount DECIMAL(12,2) NOT NULL,
    total_commission DECIMAL(12,2) NOT NULL,
    total_payable DECIMAL(12,2) NOT NULL,
    status ENUM('pending','processing','paid') NOT NULL DEFAULT 'pending',
    scheduled_for DATE NULL,
    payout_reference VARCHAR(100),
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES users(id)
);

-- =========================================================
-- SECURITY AND AUDIT TABLES
-- =========================================================
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    user_id INT NULL,
    successful TINYINT(1) NOT NULL DEFAULT 0,
    ip_address VARCHAR(45) NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempts_email_time (email, attempted_at)
);

CREATE TABLE IF NOT EXISTS admin_alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alert_type VARCHAR(60) NOT NULL,
    message VARCHAR(500) NOT NULL,
    related_email VARCHAR(150) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_admin_alerts_read_time (is_read, created_at)
);

CREATE TABLE IF NOT EXISTS system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    event_type VARCHAR(80) NOT NULL,
    details VARCHAR(500) NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_system_logs_time (created_at)
);
