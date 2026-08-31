<?php
/**
 * Polished PDF Tenancy Contract generator for HostelHunt — IAA Arusha Campus.
 */

function contract_pdf_text(string $value): string {
    $value = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value) ?: '';
    return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $value);
}

function send_booking_contract_pdf(array $booking): void {
    $ref = 'HH-' . str_pad((string)$booking['id'], 6, '0', STR_PAD_LEFT);
    $date = date('d M Y', strtotime($booking['created_at']));
    $isSingleRoom = ($booking['property_type'] ?? 'hostel') === 'single_room';
    $propTypeLabel = $isSingleRoom ? 'Single Room Rental' : 'Hostel Complex';
    $capLabel = $isSingleRoom ? 'Private Room Rental' : get_capacity_label($booking['capacity'] ?? 1, 'hostel');
    $periodLabel = $isSingleRoom ? 'Per Month' : 'Per Semester';

    $lines = [
        ['HOSTEL HUNTING ARUSHA — TENANCY CONTRACT', 14, 50, 800],
        ['TENANT & LANDLORD ROOM TENANCY AGREEMENT CONTRACT', 12, 50, 782],
        ['Contract Reference: ' . $ref . ' | Issue Date: ' . $date, 10, 50, 762],

        ['1. PARTIES TO THE AGREEMENT', 11, 50, 732],
        ['LANDLORD / VENDOR: ' . $booking['vendor_name'], 10, 60, 714],
        ['  - Contact Phone: ' . ($booking['vendor_phone'] ?? 'N/A') . ' | Email: ' . ($booking['vendor_email'] ?? 'N/A'), 9, 60, 700],
        ['STUDENT / TENANT: ' . $booking['student_name'], 10, 60, 682],
        ['  - Contact Phone: ' . ($booking['student_phone'] ?? 'N/A') . ' | Email: ' . ($booking['student_email'] ?? 'N/A'), 9, 60, 668],

        ['2. PROPERTY & ROOM DETAILS', 11, 50, 640],
        ['Property Name: ' . $booking['hostel_name'] . ' (' . $propTypeLabel . ')', 10, 60, 622],
        ['Area Location: ' . ($booking['campus_name'] ?? 'Arusha Region') . ' (' . number_format((float)($booking['distance_from_campus_km']??0.4), 1) . ' km)', 9, 60, 608],
        ['Address: ' . ($booking['address'] ?? 'Arusha City'), 9, 60, 594],
        ['Room Type Reserved: ' . $booking['room_type'], 10, 60, 580],
        ['Occupancy Capacity: ' . $capLabel, 10, 60, 566],
        ['Rent Amount Paid: ' . format_tzs($booking['total_amount']) . ' (' . $periodLabel . ')', 10, 60, 552],

        ['3. TENANCY TERMS & RULES', 11, 50, 520],
        ['a) Occupancy: Room must be occupied only by the registered tenant(s).', 9, 60, 504],
        ['b) Care of Premises: Tenant agrees to keep room and facilities clean and undamaged.', 9, 60, 490],
        ['c) Conduct: Respect quiet hours (10PM - 6AM) and maintain peace on premises.', 9, 60, 476],
        ['d) Utilities & Security: Respect hostel security rules and shared water/power amenities.', 9, 60, 462],

        ['4. MANDATORY VALIDITY NOTICE', 11, 50, 430],
        ['NOTICE: THIS TENANCY CONTRACT IS VALID ONLY WHEN ACCOMPANIED BY', 10, 50, 412],
        ['THE OFFICIAL HOSTEL HUNTING ARUSHA RECEIPT (REF: ' . $ref . ') AND', 10, 50, 398],
        ['THE MOBILE MONEY PAYMENT CONFIRMATION RECEIPT.', 10, 50, 384],

        ['5. SIGNATURES & ACKNOWLEDGEMENT', 11, 50, 350],
        ['Landlord / Vendor Signature: _______________________   Date: ___________', 9, 50, 320],
        ['Student / Tenant Signature:  _______________________   Date: ___________', 9, 50, 290],
        ['Hostel Hunting Platform Seal: [ VERIFIED MOBILE MONEY ESCROW SEAL ]', 9, 50, 260],
    ];

    $content = "0.06 0.09 0.16 rg\n";
    foreach ($lines as [$text, $size, $x, $y]) {
        if (str_contains($text, 'PARTIES') || str_contains($text, 'PROPERTY') || str_contains($text, 'TERMS') || str_contains($text, 'MANDATORY') || str_contains($text, 'SIGNATURES')) {
            $content .= "0.95 0.35 0 rg\n"; // Orange headings
        } elseif (str_contains($text, 'NOTICE:')) {
            $content .= "0.85 0.15 0.15 rg\n"; // Red alert text
        } else {
            $content .= "0.1 0.1 0.1 rg\n";
        }
        $content .= "BT /F1 $size Tf $x $y Td (" . contract_pdf_text($text) . ") Tj ET\n";
    }

    // Border lines
    $content .= "0.95 0.35 0 rg 50 772 495 2 re f\n";
    $content .= "0.8 0.8 0.8 rg 50 652 495 1 re f\n";
    $content .= "0.8 0.8 0.8 rg 50 536 495 1 re f\n";
    $content .= "0.8 0.8 0.8 rg 50 445 495 1 re f\n";
    $content .= "0.8 0.8 0.8 rg 50 365 495 1 re f\n";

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

    $filename = 'iaa-tenancy-contract-HH-' . str_pad((string)$booking['id'], 6, '0', STR_PAD_LEFT) . '.pdf';
    header('Content-Type: application/pdf');
    header('Content-Length: ' . strlen($pdf));
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, max-age=0');
    echo $pdf;
    exit;
}
