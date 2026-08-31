<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$page = $_GET['page'] ?? 'home';

// Whitelist of routable pages -> file in /pages
$routes = [
    'home'                 => 'home.php',
    'login'                => 'login.php',
    'register'             => 'register.php',
    'logout'               => 'logout.php',
    'hostel_detail'        => 'hostel_detail.php',
    'booking'              => 'booking.php',
    'payment'              => 'payment.php',
    'payment_confirm'      => 'payment_confirm.php',
    'my_bookings'          => 'my_bookings.php',
    'student_dashboard'    => 'student_dashboard.php',
    'vendor_dashboard'     => 'vendor_dashboard.php',
    'vendor_hostel_form'   => 'vendor_hostel_form.php',
    'vendor_bookings'      => 'vendor_bookings.php',
    'admin_dashboard'      => 'admin_dashboard.php',
    'admin_vendors'        => 'admin_vendors.php',
    'admin_payments'       => 'admin_payments.php',
    'admin_payouts'        => 'admin_payouts.php',
    'admin_logs'           => 'admin_logs.php',
    'admin_hostels'        => 'admin_hostels.php',
    'receipt'              => 'receipt.php',
    'contract'             => 'contract.php',
    'verify_payment'       => 'verify_payment.php',
    'vendor_profile'       => 'vendor_profile.php',
    'vendor_document'      => 'vendor_document.php',
    'admin_vendor_documents' => 'admin_vendor_documents.php',
];

if (!array_key_exists($page, $routes)) {
    http_response_code(404);
    require __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-error">Page not found.</div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

require __DIR__ . '/pages/' . $routes[$page];
