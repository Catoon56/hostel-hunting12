<?php
/**
 * Polished PDF receipt generator for HostelHunt — IAA Arusha Campus.
 */

function receipt_pdf_text(string $value): string {
    $value = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value) ?: '';
    return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $value);
}

function send_booking_receipt_pdf(array $booking): void {
    $ref = 'HH-' . str_pad((string)$booking['id'], 6, '0', STR_PAD_LEFT);
    $date = date('d M Y, H:i', strtotime($booking['created_at']));
    $propTypeLabel = ($booking['property_type'] ?? 'hostel') === 'single_room' ? 'Single Room Rental' : 'Hostel Complex';

    $lines = [
        ['HOSTEL HUNTING ARUSHA — RECEIPT', 18, 50, 790],
        ['OFFICIAL TENANT BOOKING RECEIPT & PROOF OF PAYMENT', 11, 50, 770],
        ['Receipt Reference: ' . $ref, 11, 50, 740],
        ['Payment Date: ' . $date, 10, 50, 725],
        ['Payment Gateway: Mobile Money Escrow (Selcom / M-Pesa / Tigo Pesa)', 9, 50, 710],

        ['PAYER DETAILS (TENANT)', 11, 50, 675],
        ['Tenant Name: ' . $booking['student_name'], 10, 60, 655],
        ['Tenant Phone: ' . ($booking['student_phone'] ?? 'N/A'), 10, 60, 640],
        ['Tenant Email: ' . ($booking['student_email'] ?? 'N/A'), 10, 60, 625],

        ['PAYEE & PROPERTY DETAILS (LANDLORD / VENDOR)', 11, 50, 590],
        ['Vendor / Landlord: ' . $booking['vendor_name'], 10, 60, 570],
        ['Property Name: ' . $booking['hostel_name'] . ' (' . $propTypeLabel . ')', 10, 60, 555],
        ['Room Reserved: ' . $booking['room_type'], 10, 60, 540],
        ['Location: ' . ($booking['address'] ?? 'Arusha City Area'), 10, 60, 525],

        ['PAYMENT BREAKDOWN', 11, 50, 490],
        ['Total Amount Paid: ' . format_tzs($booking['total_amount']), 12, 60, 470],
        ['  - Vendor Allocation (90%): ' . format_tzs($booking['vendor_amount']), 10, 60, 452],
        ['  - Hostel Hunting Escrow Fee (10%): ' . format_tzs($booking['commission_amount']), 10, 60, 436],
        ['Escrow Status: HELD IN PLATFORM ESCROW — CONFIRMED', 10, 60, 415],

        ['VERIFICATION & GUARANTEE', 11, 50, 375],
        ['This document serves as official proof of room reservation in Arusha.', 9, 50, 355],
        ['Funds are securely held in platform escrow until vendor payout release.', 9, 50, 340],
        ['For support or verification, contact support@hostelhuntingarusha.com', 9, 50, 325],
    ];

    $content = "0.06 0.09 0.16 rg\n"; // Dark header color
    foreach ($lines as [$text, $size, $x, $y]) {
        if (str_contains($text, 'PAYER') || str_contains($text, 'PAYEE') || str_contains($text, 'PAYMENT BREAKDOWN') || str_contains($text, 'VERIFICATION')) {
            $content .= "0.95 0.35 0 rg\n"; // Orange section headers
        } else {
            $content .= "0.1 0.1 0.1 rg\n";
        }
        $content .= "BT /F1 $size Tf $x $y Td (" . receipt_pdf_text($text) . ") Tj ET\n";
    }

    // Add decorative line borders
    $content .= "0.95 0.35 0 rg 50 760 495 2 re f\n";
    $content .= "0.8 0.8 0.8 rg 50 695 495 1 re f\n";
    $content .= "0.8 0.8 0.8 rg 50 608 495 1 re f\n";
    $content .= "0.8 0.8 0.8 rg 50 508 495 1 re f\n";

    $objects = [
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        5 => "<< /Length " . strlen($content) . " >>\nstream\n$content\nendstream",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $id => $object) {
        $offsets[$id] = strlen($pdf);
        $pdf .= "$id 0 obj\n$object\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    for ($i = 1; $i <= 5; $i++) {
        $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n";
    }
    $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";

    $filename = 'hostelhunt-receipt-HH-' . str_pad((string)$booking['id'], 6, '0', STR_PAD_LEFT) . '.pdf';
    header('Content-Type: application/pdf');
    header('Content-Length: ' . strlen($pdf));
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, max-age=0');
    echo $pdf;
    exit;
}
