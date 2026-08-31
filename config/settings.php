<?php
/**
 * App-wide settings.
 */
define('COMMISSION_RATE', 10.00);   // % kept by the platform on every booking
define('APP_NAME', 'HostelHunt Arusha');
define('APP_URL', 'http://localhost/Hostell-room-Hunting-main');
// Use a long, private random value in production. It signs the QR verification link.
define('BOOKING_VERIFY_SECRET', 'change-this-to-a-long-private-production-secret');

// Set to false once you have real Selcom credentials — with this on, payments
// auto-confirm instantly instead of calling the live gateway, so you can test
// the full booking flow before your merchant account is approved.
define('DEMO_MODE', true);
define('CLOUDINARY_CLOUD_NAME', 'your_cloud_name');   // for media uploads — see includes/media_upload.php
define('CLOUDINARY_UPLOAD_PRESET', 'your_unsigned_preset');

// Selcom (mobile money aggregator) — get these from your Selcom merchant dashboard
define('SELCOM_API_KEY', 'your_selcom_api_key');
define('SELCOM_API_SECRET', 'your_selcom_api_secret');
define('SELCOM_VENDOR_ID', 'your_selcom_vendor_id');
define('SELCOM_BASE_URL', 'https://apigwtest.selcommobile.com'); // sandbox — switch to live host in production
