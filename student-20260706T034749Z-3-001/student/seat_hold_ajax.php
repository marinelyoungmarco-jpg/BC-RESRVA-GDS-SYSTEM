<?php
/**
 * Seat hold/release AJAX endpoint
 * BC-RESERVA – GDS Booking Simulator
 *
 * Prevents same seat from being selected by multiple users (or same user in another tab).
 * Requires student auth. Uses current session_id for hold ownership.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../models/FlightSeat.php';

header('Content-Type: application/json');

$student = requireStudentAccess();
if (!$student) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$session_id = session_id();
if (empty($session_id)) {
    echo json_encode(['success' => false, 'error' => 'No session']);
    exit;
}

$action = isset($_POST['action']) ? trim($_POST['action']) : (isset($_GET['action']) ? trim($_GET['action']) : '');
$flight_id = isset($_POST['flight_id']) ? (int)$_POST['flight_id'] : (isset($_GET['flight_id']) ? (int)$_GET['flight_id'] : 0);
$seat_number = isset($_POST['seat_number']) ? trim($_POST['seat_number']) : (isset($_GET['seat_number']) ? trim($_GET['seat_number']) : '');

if (!$flight_id || $seat_number === '') {
    echo json_encode(['success' => false, 'error' => 'Missing flight_id or seat_number']);
    exit;
}

$flightSeat = new FlightSeat();

if ($action === 'hold') {
    $result = $flightSeat->holdSeat($flight_id, $seat_number, $session_id);
    echo json_encode($result);
} elseif ($action === 'release') {
    $ok = $flightSeat->releaseSeat($flight_id, $seat_number, $session_id);
    echo json_encode(['success' => $ok]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid action. Use hold or release.']);
}
