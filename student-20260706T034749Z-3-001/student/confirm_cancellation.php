<?php
/**
 * Confirm Cancellation
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Processes the booking cancellation.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/BookingItem.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: bookings.php');
    exit();
}

$booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
$cancellation_reason = isset($_POST['cancellation_reason']) ? trim($_POST['cancellation_reason']) : '';

if (!$booking_id) {
    header('Location: bookings.php?error=Invalid booking ID');
    exit();
}

$bookingModel = new BookingItem();

// Verify booking belongs to student
$booking = $bookingModel->readOne($booking_id);

if (!$booking || $booking['student_id'] != $student_id) {
    header('Location: bookings.php?error=Booking not found or access denied');
    exit();
}

// Check if booking can be cancelled
if ($booking['status'] !== 'confirmed' && $booking['status'] !== 'pending') {
    header('Location: view_booking.php?booking_id=' . $booking_id . '&error=Cannot cancel this booking');
    exit();
}

// Cancellation allowed only within 24 hours of booking - after 24 hrs cannot cancel
$bookingTime = strtotime($booking['booking_date']);
if (time() > ($bookingTime + 86400)) {
    header('Location: view_booking.php?booking_id=' . $booking_id . '&error=Cancellation is only allowed within 24 hours of booking');
    exit();
}

// Update booking status to cancelled
$bookingModel->booking_item_id = $booking_id;
$bookingModel->status = 'cancelled';
$bookingModel->booking_type = $booking['booking_type'];
$bookingModel->booking_date = $booking['booking_date'];
$bookingModel->student_id = $booking['student_id'];
$bookingModel->flight_id = $booking['flight_id'];
$bookingModel->hotel_id = $booking['hotel_id'];
$bookingModel->car_id = $booking['car_id'];
$bookingModel->grade = $booking['grade'];
$bookingModel->graded_by = $booking['graded_by'];

// Add cancellation reason to remarks if provided
if (!empty($cancellation_reason)) {
    $bookingModel->remarks = ($booking['remarks'] ? $booking['remarks'] . "\n\n" : '') . 
                             "Cancellation Reason: " . $cancellation_reason;
} else {
    $bookingModel->remarks = $booking['remarks'];
}

if ($bookingModel->update()) {
    header('Location: bookings.php?cancelled=1&booking_id=' . $booking_id);
    exit();
} else {
    header('Location: cancel_booking.php?booking_id=' . $booking_id . '&error=Cancellation failed');
    exit();
}

