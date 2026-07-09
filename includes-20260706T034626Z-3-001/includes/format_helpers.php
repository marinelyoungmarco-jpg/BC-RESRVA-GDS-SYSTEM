<?php
/**
 * Format helpers for display (cabin names, etc.)
 * BC-RESERVA – GDS Booking Simulator
 */

/**
 * Return full cabin name for display (e.g. "First" -> "First Class").
 *
 * @param string|null $cabin Cabin from remarks or DB (may be "First", "Economy", etc.)
 * @return string Full display name
 */
function cabin_display_name($cabin) {
    $c = trim((string)($cabin ?? ''));
    if ($c === '') {
        return 'Economy';
    }
    if (strcasecmp($c, 'First') === 0) {
        return 'First Class';
    }
    return $c;
}

/**
 * Mask email local-part for display (e.g. se**************@gmail.com). Domain is shown in full.
 *
 * @param string|null $email
 * @return string
 */
function maskEmailForDisplay($email) {
    $email = trim((string)$email);
    if ($email === '' || strpos($email, '@') === false) {
        return '';
    }
    list($localPart, $domainPart) = explode('@', $email, 2);
    if ($localPart === '' || $domainPart === '') {
        return '';
    }
    $localLength = strlen($localPart);
    if ($localLength <= 2) {
        $maskedLocal = substr($localPart, 0, 1) . '*';
    } else {
        $maskedLocal = substr($localPart, 0, 2) . str_repeat('*', max(2, $localLength - 2));
    }
    return $maskedLocal . '@' . $domainPart;
}

/**
 * Badge / list label for a booking row.
 * Package wizard always stores booking_type "package" in DB (flight+hotel+car and flight+hotel-only);
 * this distinguishes Flight + Hotel vs full Package using flight_id / hotel_id / car_id.
 *
 * @param array $booking Row with booking_type, optional flight_id, hotel_id, car_id, is_roundtrip
 * @return string Uppercase label for display
 */
function bc_reserva_booking_type_display_label($booking) {
    $t = strtolower(trim((string)($booking['booking_type'] ?? '')));
    if ($t === 'flight' && !empty($booking['is_roundtrip'])) {
        return 'FLIGHT ROUNDTRIP';
    }
    if ($t !== 'package') {
        return strtoupper($t);
    }
    $hasF = !empty($booking['flight_id']);
    $hasH = !empty($booking['hotel_id']);
    $hasC = !empty($booking['car_id']);
    if ($hasF && $hasH && !$hasC) {
        return 'FLIGHT + HOTEL';
    }
    if ($hasF && $hasH && $hasC) {
        return 'PACKAGE';
    }
    return 'PACKAGE';
}
