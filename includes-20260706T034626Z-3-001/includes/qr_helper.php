<?php
/**
 * QR Code Helper
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Helper functions for generating QR codes for booking verification.
 */

/**
 * Generate QR code image URL using an online QR code API
 * @param string $data Data to encode in QR code
 * @param int $size QR code size in pixels (default: 200)
 * @return string QR code image URL
 */
function generateQRCodeUrl($data, $size = 200) {
    // Use QR Server API (free, no API key required)
    $encodedData = urlencode($data);
    return "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data={$encodedData}";
}

/**
 * Generate verification URL for a booking
 * @param int $booking_id Booking ID
 * @return string Verification URL
 */
function generateVerificationUrl($booking_id) {
    require_once __DIR__ . '/../config/app_path.php';

    // Match bc_reserva_https_request() so QR links use https behind Hostinger / proxy SSL
    $protocol = function_exists('bc_reserva_https_request') && bc_reserva_https_request() ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $protocol . '://' . $host . app_url('verify.php?booking_id=' . (int) $booking_id);
}

/**
 * Generate QR code image URL for booking verification
 * @param int $booking_id Booking ID
 * @param int $size QR code size in pixels (default: 200)
 * @return string QR code image URL
 */
function generateBookingQRCode($booking_id, $size = 200) {
    $verificationUrl = generateVerificationUrl($booking_id);
    return generateQRCodeUrl($verificationUrl, $size);
}

