<?php
/**
 * HostelHunt IAA” Complete Database Seeder
 * ==========================================
 * Run via XAMPP CLI:
 *   C:\xampp\php\php.exe seed_database.php
 *
 * Admin login   : admin@hostelhunt.iaa      /  Admin@IAA2024
 * Vendor login  : grace.mushi@iaa.ac.tz    /  Vendor@2024
 * Student login : daniel.mollel@iaa.ac.tz  /  Student@2024
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'iaa_hostels');

echo "=======================================================\n";
echo " HostelHunt IAA  Database Seeder\n";
echo "=======================================================\n\n";


$pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `" . DB_NAME . "`");
echo "[1/6] Database '" . DB_NAME . "' ready.\n";

$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
echo "[2/6] Schema applied.\n";

// â”€â”€ Optional column migrations (safe on existing tables) â”€
$migrations = [
    "ALTER TABLE hostels ADD COLUMN property_type ENUM('hostel','single_room') NOT NULL DEFAULT 'hostel'",
    "ALTER TABLE hostels ADD COLUMN amenities VARCHAR(500) DEFAULT 'Free WiFi, 24/7 Security, Water Supply'",
    "ALTER TABLE hostels ADD COLUMN gender_policy ENUM('boys','girls','mixed') NOT NULL DEFAULT 'mixed'",
    "ALTER TABLE rooms ADD COLUMN price_period ENUM('semester','month') NOT NULL DEFAULT 'semester'",
    "ALTER TABLE rooms MODIFY capacity INT NULL DEFAULT 1",
    "ALTER TABLE users MODIFY status ENUM('pending','active','suspended') NOT NULL DEFAULT 'active'",
];
foreach ($migrations as $sql) {
    try { $pdo->exec($sql); } catch (Exception $e) { /* already exists */ }
}
echo "[3/6] Migrations applied.\n";

// â”€â”€ Wipe old data â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
foreach (['reviews','transactions','bookings','hostel_media','rooms','hostels',
          'vendor_documents','users','login_attempts','admin_alerts','system_logs'] as $t) {
    $pdo->exec("TRUNCATE TABLE `$t`");
}
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
echo "[4/6] Old data cleared.\n";

// â”€â”€ Generate bcrypt hashes at runtime (always valid) â”€â”€â”€â”€â”€
$adminHash   = password_hash('Admin@IAA2024',  PASSWORD_DEFAULT);
$vendorHash  = password_hash('Vendor@2024',    PASSWORD_DEFAULT);
$studentHash = password_hash('Student@2024',   PASSWORD_DEFAULT);

// â”€â”€ USERS â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
echo "[5/6] Seeding users, hostels, rooms, bookings & reviews...\n";

$stmtU = $pdo->prepare(
    "INSERT INTO users (name, email, phone, password_hash, role, is_vendor, status)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);

$stmtU->execute(['Admin HostelHunt',               'admin@hostelhunt.iaa',        '0700000001', $adminHash,   'admin',   0, 'active']);
$adminId   = (int)$pdo->lastInsertId();

$stmtU->execute(['Grace Mushi (Njiro Hostels)',     'grace.mushi@iaa.ac.tz',       '0754123456', $vendorHash,  'vendor',  1, 'active']);
$graceId   = (int)$pdo->lastInsertId();

$stmtU->execute(['Joseph Kimaro (Sakina Rentals)',  'joseph.kimaro@iaa.ac.tz',     '0789654321', $vendorHash,  'vendor',  1, 'active']);
$josephId  = (int)$pdo->lastInsertId();

$stmtU->execute(['Fatuma Ally (Block D Props)',     'fatuma.ally@iaa.ac.tz',       '0712987654', $vendorHash,  'vendor',  1, 'active']);
$fatumaId  = (int)$pdo->lastInsertId();

$stmtU->execute(['Daniel Mollel',                  'daniel.mollel@iaa.ac.tz',     '0712345678', $studentHash, 'student', 0, 'active']);
$danielId  = (int)$pdo->lastInsertId();

$stmtU->execute(['Amina Saidi',                    'amina.saidi@iaa.ac.tz',       '0765432109', $studentHash, 'student', 0, 'active']);
$aminaId   = (int)$pdo->lastInsertId();

$stmtU->execute(['John Kessy',                     'john.kessy@iaa.ac.tz',        '0722111222', $studentHash, 'student', 0, 'active']);
$johnId    = (int)$pdo->lastInsertId();

$stmtU->execute(['Neema Shirima',                  'neema.shirima@iaa.ac.tz',     '0755333444', $studentHash, 'student', 0, 'active']);
$neemaId   = (int)$pdo->lastInsertId();

$stmtU->execute(['Patrick Mwangi',                 'patrick.mwangi@iaa.ac.tz',    '0766555666', $studentHash, 'student', 0, 'active']);
$patrickId = (int)$pdo->lastInsertId();

// â”€â”€ Prepared statements â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
$stmtH = $pdo->prepare(
    "INSERT INTO hostels (vendor_id, name, property_type, gender_policy, description, address,
     campus_name, distance_from_campus_km, amenities, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
);
$stmtR = $pdo->prepare(
    "INSERT INTO rooms (hostel_id, room_type, capacity, price_per_semester, price_period, total_units, available_units)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);
$stmtM = $pdo->prepare(
    "INSERT INTO hostel_media (hostel_id, media_type, cloud_url, sort_order) VALUES (?, ?, ?, ?)"
);
$stmtB = $pdo->prepare(
    "INSERT INTO bookings (student_id, room_id, hostel_id, vendor_id, total_amount, commission_rate,
     commission_amount, vendor_amount, status, created_at) VALUES (?, ?, ?, ?, ?, 10.00, ?, ?, ?, ?)"
);
$stmtTx = $pdo->prepare(
    "INSERT INTO transactions (booking_id, provider, phone_number, gateway_order_id, amount, status, raw_response)
     VALUES (?, 'selcom_demo', ?, ?, ?, 'success', ?)"
);
$stmtRev = $pdo->prepare(
    "INSERT INTO reviews (booking_id, hostel_id, student_id, rating, comment, created_at)
     VALUES (?, ?, ?, ?, ?, ?)"
);

// Helper: booking + transaction in one call
function make_booking($stmtB, $stmtTx, $pdo, $studentId, $roomId, $hostelId,
                      $vendorId, $amount, $phone, $date) {
    $comm = round($amount * 0.10, 2);
    $vend = round($amount - $comm, 2);
    $stmtB->execute([$studentId, $roomId, $hostelId, $vendorId, $amount, $comm, $vend, 'confirmed', $date]);
    $bId = (int)$pdo->lastInsertId();
    $stmtTx->execute([$bId, $phone, 'DEMO-' . strtoupper(substr(md5(uniqid()), 0, 8)), $amount, json_encode(['demo' => true])]);
    return $bId;
}

// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
//  H1 â€” Silver Hall Student Hostel  (Grace / Njiro / approved)
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
$stmtH->execute([$graceId,'Silver Hall Student Hostel','hostel','mixed',
    'Modern hostel complex 400m from IAA Main Gate (Njiro). Self-contained rooms, study lounge, solar water heating, 24/7 standby generator, strong Wi-Fi.',
    'Njiro Block D, Near IAA Main Gate, Arusha','IAA Main Campus Njiro',0.4,
    'Free WiFi, 24/7 Security, Solar Water Heater, Study Room, Standby Generator, Daily Cleaning, CCTV','approved']);
$h1 = (int)$pdo->lastInsertId();
foreach ([
    ['Single Self-Contained',    1, 480000,'semester', 8, 5],
    ['Double Room (2-in-1)',      2, 320000,'semester',10, 7],
    ['Triple Room (3-in-1)',      3, 250000,'semester', 6, 5],
    ['Economy Shared (4-in-1)',   4, 200000,'semester', 8, 6],
] as [$rt,$cap,$price,$period,$total,$avail]) { $stmtR->execute([$h1,$rt,$cap,$price,$period,$total,$avail]); }
$r1 = $pdo->query("SELECT id FROM rooms WHERE hostel_id=$h1 ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
foreach ([
    'https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1540518614846-7eded433c457?auto=format&fit=crop&w=800&q=80',
] as $i=>$url) { $stmtM->execute([$h1,'image',$url,$i]); }
$b1 = make_booking($stmtB,$stmtTx,$pdo,$danielId,$r1[0],$h1,$graceId,480000,'0712345678','2024-09-02 10:15:00');
$stmtRev->execute([$b1,$h1,$danielId,5,'Excellent hostel! Very clean, reliable Wi-Fi, close to IAA Main Gate. Highly recommended!','2024-09-15 09:00:00']);
$b2 = make_booking($stmtB,$stmtTx,$pdo,$aminaId,$r1[1],$h1,$graceId,320000,'0765432109','2024-09-05 14:00:00');
$stmtRev->execute([$b2,$h1,$aminaId,4,'Good environment and quiet study room. Water is always available.','2024-09-20 11:30:00']);
$b3 = make_booking($stmtB,$stmtTx,$pdo,$johnId,$r1[3],$h1,$graceId,200000,'0722111222','2024-09-08 09:00:00');
$stmtRev->execute([$b3,$h1,$johnId,5,'Affordable and safe. Generator never let us down during TANESCO cuts!','2024-09-25 08:00:00']);

// â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• 
//  H2 â€” Sakina Executive Lodge  (Joseph / Sakina / approved)
// â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• 
$stmtH->execute([$josephId,'Sakina Executive Student Lodge','hostel','mixed',
    'Premium hostel for ATC and Sakina area students. Electronic access control, laundry, kitchenette, study desks in every room.',
    'Sakina Area, Near Arusha-Namanga Highway, Arusha','ATC Arusha City',0.8,
    'Free WiFi, 24/7 Security, Laundry Service, CCTV, Water Tanks, Kitchenette, Electronic Gate','approved']);
$h2 = (int)$pdo->lastInsertId();
foreach ([
    ['Executive Single Self-Contained',1,580000,'semester', 6, 4],
    ['Deluxe Double Room',             2,380000,'semester', 8, 6],
    ['Standard Triple',                3,290000,'semester', 6, 4],
    ['Economy Shared (4-in-1)',        4,220000,'semester', 4, 3],
] as [$rt,$cap,$price,$period,$total,$avail]) { $stmtR->execute([$h2,$rt,$cap,$price,$period,$total,$avail]); }
$r2 = $pdo->query("SELECT id FROM rooms WHERE hostel_id=$h2 ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
foreach ([
    'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1484154218962-a197022b5858?auto=format&fit=crop&w=800&q=80',
] as $i=>$url) { $stmtM->execute([$h2,'image',$url,$i]); }
$b4 = make_booking($stmtB,$stmtTx,$pdo,$neemaId,$r2[0],$h2,$josephId,580000,'0755333444','2024-09-03 11:00:00');
$stmtRev->execute([$b4,$h2,$neemaId,5,'Best hostel near Sakina and ATC campus. Executive room was spotless and laundry service saved me time!','2024-09-18 10:00:00']);
$b5 = make_booking($stmtB,$stmtTx,$pdo,$patrickId,$r2[1],$h2,$josephId,380000,'0766555666','2024-09-07 15:30:00');
$stmtRev->execute([$b5,$h2,$patrickId,4,'Great location near Sakina campus. Good Wi-Fi and friendly management.','2024-09-22 14:00:00']);

// â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• 
//  H3 â€” Block D Scholars  (Fatuma / Njiro / Boys / approved)
// â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• 
$stmtH->execute([$fatumaId,'Block D Scholars Hostel','hostel','boys',
    'Boys-only hostel right behind IAA Block D. Friendly study environment, fast Wi-Fi, close to lecture halls. Shared kitchen and TV lounge.',
    'Njiro Block D, Arusha (50m from IAA Block D Gate)','IAA Main Campus Njiro',0.3,
    'Free WiFi, Security Guard, Study Tables, Shared Kitchen, Water Heater, TV Lounge, Borehole Water','approved']);
$h3 = (int)$pdo->lastInsertId();
foreach ([
    ['Single Room',               1,420000,'semester', 5, 3],
    ['Standard Double (2-in-1)',  2,300000,'semester', 8, 6],
    ['Economy Shared (4-in-1)',   4,195000,'semester',10, 8],
    ['Budget Shared (6-in-1)',    6,160000,'semester', 4, 4],
] as [$rt,$cap,$price,$period,$total,$avail]) { $stmtR->execute([$h3,$rt,$cap,$price,$period,$total,$avail]); }
$r3 = $pdo->query("SELECT id FROM rooms WHERE hostel_id=$h3 ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
foreach ([
    'https://images.unsplash.com/photo-1517502884422-41eaead166d4?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=800&q=80',
] as $i=>$url) { $stmtM->execute([$h3,'image',$url,$i]); }
$b6 = make_booking($stmtB,$stmtTx,$pdo,$johnId,$r3[2],$h3,$fatumaId,195000,'0722111222','2024-08-28 08:00:00');
$stmtRev->execute([$b6,$h3,$johnId,4,'Very close to Block D â€” I walk to class in 2 minutes. Budget rooms are clean and well maintained.','2024-09-10 09:30:00']);

// â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• 
//  H4 â€” Njiro Ladies Hostel  (Grace / Njiro / Girls / approved)
// â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• â• 
$stmtH->execute([$graceId,'Njiro Ladies Hostel','hostel','girls',
    'Safe, fully-fenced girls-only hostel near MMU and IAA Njiro. Female caretaker on-site 24/7, iron, drying area, kitchen and beauty station.',
    'Njiro Area, Near Mount Meru University, Arusha','MMU Njiro',0.5,
    'Free WiFi, Female Caretaker 24/7, CCTV, Iron Room, Drying Area, Kitchen, Beauty Station, Water Heater','approved']);
$h4 = (int)$pdo->lastInsertId();
foreach ([
    ['Self-Contained Single',    1,500000,'semester', 6, 4],
    ['Double Room (2-in-1)',     2,340000,'semester', 8, 6],
    ['Shared Triple (3-in-1)',   3,260000,'semester', 6, 5],
    ['Economy Shared (4-in-1)', 4,210000,'semester', 6, 5],
] as [$rt,$cap,$price,$period,$total,$avail]) { $stmtR->execute([$h4,$rt,$cap,$price,$period,$total,$avail]); }
$r4 = $pdo->query("SELECT id FROM rooms WHERE hostel_id=$h4 ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
foreach ([
    'https://images.unsplash.com/photo-1486304873000-235643847519?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1502005097973-6a7082348e28?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1505691938895-1758d7feb511?auto=format&fit=crop&w=800&q=80',
] as $i=>$url) { $stmtM->execute([$h4,'image',$url,$i]); }
$b7 = make_booking($stmtB,$stmtTx,$pdo,$aminaId,$r4[0],$h4,$graceId,500000,'0765432109','2024-09-01 10:00:00');
$stmtRev->execute([$b7,$h4,$aminaId,5,'Very safe and clean. Female caretaker made me feel secure. The beauty station is a bonus!','2024-09-16 12:00:00']);
$b8 = make_booking($stmtB,$stmtTx,$pdo,$neemaId,$r4[1],$h4,$graceId,340000,'0755333444','2024-09-04 09:00:00');
$stmtRev->execute([$b8,$h4,$neemaId,5,'Perfect for female students. Secure, quiet, and close to campus.','2024-09-19 11:00:00']);

// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
//  H5 â€” Sanawari Heights Hostel  (Joseph / Sakina / approved)
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
$stmtH->execute([$josephId,'Sanawari Heights Hostel','hostel','mixed',
    'Mid-range hostel in Sanawari with Mount Meru views. Quiet neighbourhood, backup generator, reliable borehole water and spacious balconies.',
    'Sanawari Near Hospital Road, Arusha','IAA City Campus Sakina',1.5,
    'Borehole Water, Backup Generator, Balcony, CCTV, Secure Parking, Free WiFi','approved']);
$h5 = (int)$pdo->lastInsertId();
foreach ([
    ['Double Room (2-in-1)',    2,310000,'semester',10, 8],
    ['Shared (4-in-1)',         4,200000,'semester', 8, 6],
    ['Budget Shared (6-in-1)', 6,155000,'semester', 6, 6],
] as [$rt,$cap,$price,$period,$total,$avail]) { $stmtR->execute([$h5,$rt,$cap,$price,$period,$total,$avail]); }
$r5 = $pdo->query("SELECT id FROM rooms WHERE hostel_id=$h5 ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
foreach ([
    'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=800&q=80',
] as $i=>$url) { $stmtM->execute([$h5,'image',$url,$i]); }
$b9 = make_booking($stmtB,$stmtTx,$pdo,$patrickId,$r5[0],$h5,$josephId,310000,'0766555666','2024-09-06 13:00:00');
$stmtRev->execute([$b9,$h5,$patrickId,4,'Good value. Mount Meru view from the balcony is amazing in the morning!','2024-09-21 08:00:00']);

// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
//  H6 â€” Njiro Container Studio  (Grace / Njiro / Single Room / approved)
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
$stmtH->execute([$graceId,'Njiro Container Private Studio','single_room','mixed',
    'Fully self-contained private studio in Njiro Container area. Private bathroom, kitchen counter, tiled floor, secure gate. Rent per month.',
    'Njiro Container, 3rd Street, Arusha','IAA Main Campus Njiro',0.6,
    'Private Bathroom, Private Meter (LUKU), Secure Fence, Water Tank, Kitchen Counter','approved']);
$h6 = (int)$pdo->lastInsertId();
foreach ([
    ['Private Studio Room',             1,150000,'month', 4, 3],
    ['Large Self-Contained Room',       1,180000,'month', 2, 2],
] as [$rt,$cap,$price,$period,$total,$avail]) { $stmtR->execute([$h6,$rt,$cap,$price,$period,$total,$avail]); }
$r6 = $pdo->query("SELECT id FROM rooms WHERE hostel_id=$h6 ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
foreach ([
    'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=800&q=80',
] as $i=>$url) { $stmtM->execute([$h6,'image',$url,$i]); }
$b10 = make_booking($stmtB,$stmtTx,$pdo,$danielId,$r6[0],$h6,$graceId,150000,'0712345678','2024-10-01 08:30:00');
$stmtRev->execute([$b10,$h6,$danielId,4,'Private and quiet. My own electricity meter means no arguments. Close to campus.','2024-10-15 09:00:00']);

// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
//  H7 â€” Sanawari Private Master Room  (Joseph / Sakina / Single Room / approved)
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
$stmtH->execute([$josephId,'Sanawari Private Master Room','single_room','mixed',
    'Independent private master room in Sanawari. Private balcony with Mount Meru view, private LUKU meter, secure parking available.',
    'Sanawari Near Hospital Road, Arusha','IAA City Campus Sakina',1.5,
    'Private Balcony, Self-Contained Toilet, Mount Meru View, Secure Parking, Prepaid LUKU','approved']);
$h7 = (int)$pdo->lastInsertId();
foreach ([
    ['Private Master Room',               1,130000,'month', 3, 2],
    ['Deluxe Master Room (with balcony)', 1,160000,'month', 2, 1],
] as [$rt,$cap,$price,$period,$total,$avail]) { $stmtR->execute([$h7,$rt,$cap,$price,$period,$total,$avail]); }
$r7 = $pdo->query("SELECT id FROM rooms WHERE hostel_id=$h7 ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
foreach ([
    'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1540518614846-7eded433c457?auto=format&fit=crop&w=800&q=80',
] as $i=>$url) { $stmtM->execute([$h7,'image',$url,$i]); }
$b11 = make_booking($stmtB,$stmtTx,$pdo,$johnId,$r7[1],$h7,$josephId,160000,'0722111222','2024-10-02 10:00:00');
$stmtRev->execute([$b11,$h7,$johnId,5,'Amazing Mount Meru view from the balcony. Very private and peaceful for studying.','2024-10-16 11:00:00']);

// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
//  H8 â€” Fatuma VIP Hostel Centre  (Fatuma / Njiro / PENDING â€” admin review demo)
// â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
$stmtH->execute([$fatumaId,'Fatuma VIP Hostel Centre','hostel','mixed',
    'New luxury hostel near IAA Main Campus. Rooftop terrace, gym room, fast 100Mbps fibre Wi-Fi, solar panels and 24/7 backup power.',
    'Njiro Block C, Near IAA Roundabout, Arusha','IAA Main Campus Njiro',0.35,
    'Fibre WiFi 100Mbps, Gym Room, Rooftop Terrace, Solar Power, 24/7 Backup Generator, CCTV, Smart Lock','pending']);
$h8 = (int)$pdo->lastInsertId();
foreach ([
    ['VIP Single Self-Contained', 1,650000,'semester', 6, 6],
    ['VIP Double Room',           2,450000,'semester', 8, 8],
    ['Standard Double',           2,350000,'semester', 6, 6],
] as [$rt,$cap,$price,$period,$total,$avail]) { $stmtR->execute([$h8,$rt,$cap,$price,$period,$total,$avail]); }
foreach ([
    'https://images.unsplash.com/photo-1564501049412-61c2a3083791?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?auto=format&fit=crop&w=800&q=80',
] as $i=>$url) { $stmtM->execute([$h8,'image',$url,$i]); }

// â”€â”€ Done â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
echo "[6/6] All data seeded successfully!\n\n";
echo "=======================================================\n";
echo " LOGIN CREDENTIALS\n";
echo "=======================================================\n";
echo " ADMIN   : admin@hostelhunt.iaa        | Admin\@IAA2024\n";
echo " VENDOR  : grace.mushi@iaa.ac.tz      | Vendor\@2024\n";
echo " VENDOR  : joseph.kimaro@iaa.ac.tz    | Vendor\@2024\n";
echo " VENDOR  : fatuma.ally@iaa.ac.tz      | Vendor\@2024\n";
echo " STUDENT : daniel.mollel@iaa.ac.tz    | Student\@2024\n";
echo " STUDENT : amina.saidi@iaa.ac.tz      | Student\@2024\n";
echo " STUDENT : john.kessy@iaa.ac.tz       | Student\@2024\n";
echo " STUDENT : neema.shirima@iaa.ac.tz    | Student\@2024\n";
echo " STUDENT : patrick.mwangi@iaa.ac.tz   | Student\@2024\n";
echo "=======================================================\n";
echo " 8 Properties | 26 Room Types | 11 Bookings\n";
echo " 10 Reviews  | 3 Vendors | 5 Students | 1 Admin\n";
echo "=======================================================\n\n";
echo "Visit: http://localhost/Hostell-room-Hunting-main/\n\n";

