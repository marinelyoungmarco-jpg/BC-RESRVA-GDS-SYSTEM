<?php
/**
 * Grade display helpers for percentage-based grading (0–100).
 * Faculty grading: Completeness 0–40 pts (40%), Timeliness 0–30 pts (30%), Accuracy 0–30 pts (30%).
 */

/** Max points per criterion (must sum to 100) */
define('GRADE_MAX_COMPLETENESS', 40);
define('GRADE_MAX_TIMELINESS', 30);
define('GRADE_MAX_ACCURACY', 30);

function formatGradeLabel($grade) {
    $g = (float)$grade;
    return number_format($g, 1) . '%';
}

/**
 * Compute final grade from three criteria (points per criterion).
 * @param float $completeness 0–40
 * @param float $timeliness 0–30
 * @param float $accuracy 0–30
 * @return float 0–100 total
 */
function computeGradeFromCriteria($completeness, $timeliness, $accuracy) {
    return round(
        (float)$completeness + (float)$timeliness + (float)$accuracy,
        2
    );
}

/**
 * Parse remarks for stored C/T/A breakdown. Returns ['completeness' => n, 'timeliness' => n, 'accuracy' => n, 'feedback' => '...'] or null.
 */
function parseGradeBreakdown($remarks) {
    if ($remarks === null || $remarks === '') return null;
    $trimmed = trim($remarks);
    if (preg_match('/^\s*C:(\d{1,2})\s+T:(\d{1,2})\s+A:(\d{1,2})(?:\n(.*))?/s', $trimmed, $m)) {
        $feedback = isset($m[4]) ? trim($m[4]) : '';
        return [
            'completeness' => (int)$m[1],
            'timeliness' => (int)$m[2],
            'accuracy' => (int)$m[3],
            'feedback' => $feedback
        ];
    }
    return null;
}

/**
 * Build remarks string with C/T/A prefix and optional feedback.
 */
function buildGradeRemarks($completeness, $timeliness, $accuracy, $feedback = '') {
    $prefix = 'C:' . (int)$completeness . ' T:' . (int)$timeliness . ' A:' . (int)$accuracy;
    $feedback = trim((string)$feedback);
    return $feedback !== '' ? $prefix . "\n" . $feedback : $prefix;
}

/** Remarks prefix used for the return leg of a student round-trip flight booking */
const ROUND_TRIP_RETURN_REMARKS_MARKER = 'Return flight - Round trip booking';

/**
 * Whether this booking row is the return leg of a round-trip flight (graded with outbound only).
 */
function booking_is_round_trip_return_leg($remarks) {
    if ($remarks === null || $remarks === '') {
        return false;
    }
    return stripos($remarks, ROUND_TRIP_RETURN_REMARKS_MARKER) !== false;
}

/**
 * Faculty grades the outbound booking only; return leg rows are excluded from lists/stats.
 * If a grader opens the return booking by ID, map to the outbound booking_item_id when present in remarks.
 *
 * @param array $booking Row from BookingItem::readOne
 * @return int Canonical booking_item_id to grade
 */
function resolve_round_trip_outbound_grading_booking_id($booking) {
    $remarks = (string)($booking['remarks'] ?? '');
    if (!booking_is_round_trip_return_leg($remarks)) {
        return (int)($booking['booking_item_id'] ?? 0);
    }
    if (preg_match('/Outbound booking ID:\s*(\d+)/i', $remarks, $m)) {
        return (int)$m[1];
    }
    return (int)($booking['booking_item_id'] ?? 0);
}
