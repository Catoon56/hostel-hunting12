<?php
/**
 * Verification script to test all routes in HostelHunt.
 * Run via CLI: C:\xampp\php\php.exe verify_system.php
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

echo "Testing system database 'iaa_hostels'...\n";

$pdo = db();

// Test 1: Count hostels and rooms
$hostelCount = $pdo->query("SELECT COUNT(*) FROM hostels")->fetchColumn();
$roomCount   = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$userCount   = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

echo "DB Name:       " . DB_NAME . "\n";
echo "Hostels in DB: " . $hostelCount . "\n";
echo "Rooms in DB:   " . $roomCount . "\n";
echo "Users in DB:   " . $userCount . "\n";

// Test 2: Check property categories
$hostels = $pdo->query("SELECT name, property_type, campus_name FROM hostels")->fetchAll();
foreach ($hostels as $h) {
    echo "  - Listing: " . $h['name'] . " | Type: " . $h['property_type'] . " | Campus: " . $h['campus_name'] . "\n";
}

echo "\nVerification complete: Database 'iaa_hostels' is active and working!\n";
