<?php
/**
 * Process Flight Checkout
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Processes the customer information form and creates the booking.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Flight.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: flight_results.php');
    exit();
}

// Get form data
$flight_id = isset($_POST['flight_id']) ? (int)$_POST['flight_id'] : null;
$return_flight_id = !empty($_POST['return_flight_id']) ? (int)$_POST['return_flight_id'] : null;

// Handle passenger_type - can be string or array
$passenger_type_raw = isset($_POST['passenger_type']) ? $_POST['passenger_type'] : 'Adult';
if (is_array($passenger_type_raw)) {
    $passenger_type = isset($passenger_type_raw[0]) ? trim($passenger_type_raw[0]) : 'Adult';
} else {
    $passenger_type = trim($passenger_type_raw);
}

// Handle travel_class - should be string
$travel_class_raw = isset($_POST['travel_class']) ? $_POST['travel_class'] : 'Economy';
if (is_array($travel_class_raw)) {
    $travel_class = isset($travel_class_raw[0]) ? trim($travel_class_raw[0]) : 'Economy';
} else {
    $travel_class = trim($travel_class_raw);
}

// Contact information
$contact_first_name = isset($_POST['contact_first_name']) ? trim($_POST['contact_first_name']) : '';
$contact_last_name = isset($_POST['contact_last_name']) ? trim($_POST['contact_last_name']) : '';
$contact_email = isset($_POST['contact_email']) ? trim($_POST['contact_email']) : '';
$contact_country = isset($_POST['contact_country']) ? trim($_POST['contact_country']) : '';
$contact_country_code = isset($_POST['contact_country_code']) ? trim($_POST['contact_country_code']) : '';
$contact_phone = isset($_POST['contact_phone']) ? trim($_POST['contact_phone']) : '';

// Passenger information (arrays for multiple passengers)
$passenger_titles = isset($_POST['passenger_title']) ? $_POST['passenger_title'] : [];
$passenger_first_names = isset($_POST['passenger_first_name']) ? $_POST['passenger_first_name'] : [];
$passenger_middle_names = isset($_POST['passenger_middle_name']) ? $_POST['passenger_middle_name'] : [];
$passenger_last_names = isset($_POST['passenger_last_name']) ? $_POST['passenger_last_name'] : [];
$passenger_types = isset($_POST['passenger_type']) ? $_POST['passenger_type'] : [];
$passenger_birth_days = isset($_POST['passenger_birth_day']) ? $_POST['passenger_birth_day'] : [];
$passenger_birth_months = isset($_POST['passenger_birth_month']) ? $_POST['passenger_birth_month'] : [];
$passenger_birth_years = isset($_POST['passenger_birth_year']) ? $_POST['passenger_birth_year'] : [];
$passenger_nationalities = isset($_POST['passenger_nationality']) ? $_POST['passenger_nationality'] : [];

// Validation
if (!$flight_id) {
    header('Location: flight_results.php?error=No flight selected');
    exit();
}

// Build passenger info string for remarks (combine all passengers)
// Store structured fields first so faculty view matches form fill-up exactly
$passenger_info = "Contact First Name: {$contact_first_name} | Contact Last Name: {$contact_last_name} | Contact Email: {$contact_email} | Contact Phone: {$contact_country_code}{$contact_phone} | Contact Country: {$contact_country} | ";
$passenger_info .= "Contact: {$contact_first_name} {$contact_last_name} ({$contact_email}, {$contact_country_code} {$contact_phone}) | ";
$passenger_info .= "Passengers: ";

$passenger_details = [];
$passenger_structured = '';
foreach ($passenger_first_names as $index => $first_name) {
    $first_name = trim($first_name);
    $title = isset($passenger_titles[$index]) ? trim($passenger_titles[$index]) : '';
    $middle_name = isset($passenger_middle_names[$index]) ? trim($passenger_middle_names[$index]) : '';
    $last_name = isset($passenger_last_names[$index]) ? trim($passenger_last_names[$index]) : '';
    $type = isset($passenger_types[$index]) ? trim($passenger_types[$index]) : 'Adult';
    $birth_day = isset($passenger_birth_days[$index]) ? trim($passenger_birth_days[$index]) : '';
    $birth_month = isset($passenger_birth_months[$index]) ? trim($passenger_birth_months[$index]) : '';
    $birth_year = isset($passenger_birth_years[$index]) ? trim($passenger_birth_years[$index]) : '';
    $nationality = isset($passenger_nationalities[$index]) ? trim($passenger_nationalities[$index]) : '';
    
    $full_name = $first_name;
    if (!empty($middle_name)) {
        $full_name .= ' ' . $middle_name;
    }
    $full_name .= ' ' . $last_name;
    
    $n = $index + 1;
    $passenger_structured .= "Passenger {$n} Title: {$title} | Passenger {$n} First Name: {$first_name} | Passenger {$n} Middle Name: {$middle_name} | Passenger {$n} Last Name: {$last_name} | Passenger {$n} Nationality: {$nationality} | ";
    $passenger_details[] = "{$full_name} ({$type}, DOB: {$birth_month}/{$birth_day}/{$birth_year}, Nationality: {$nationality})";
}

$passenger_info .= $passenger_structured;
$passenger_info .= implode('; ', $passenger_details);
$passenger_info .= " | Class: {$travel_class}";

// Create booking(s)
$bookingModel = new BookingItem();
$bookings_created = 0;

// Create outbound booking
$bookingModel->booking_type = $return_flight_id ? 'package' : 'flight';
$bookingModel->booking_date = date('Y-m-d H:i:s');
$bookingModel->status = 'confirmed'; // Directly confirm for simulation
$bookingModel->student_id = $student_id;
$bookingModel->flight_id = $flight_id;
$bookingModel->hotel_id = null;
$bookingModel->car_id = null;
$bookingModel->grade = null;
$bookingModel->remarks = $passenger_info;
$bookingModel->graded_by = null;

if ($bookingModel->create()) {
    $bookings_created++;
    $outbound_booking_id = (int)$bookingModel->booking_item_id;

    // Create return booking if round trip
    if ($return_flight_id) {
        $returnBookingModel = new BookingItem();
        $returnBookingModel->booking_type = 'flight';
        $returnBookingModel->booking_date = date('Y-m-d H:i:s');
        $returnBookingModel->status = 'confirmed';
        $returnBookingModel->student_id = $student_id;
        $returnBookingModel->flight_id = $return_flight_id;
        $returnBookingModel->hotel_id = null;
        $returnBookingModel->car_id = null;
        $returnBookingModel->grade = null;
        $returnBookingModel->remarks = 'Return flight - Round trip booking | Outbound booking ID: ' . $outbound_booking_id . ' | ' . $passenger_info;
        $returnBookingModel->graded_by = null;
        
        if ($returnBookingModel->create()) {
            $bookings_created++;
        }
    }
    
    // Redirect to bookings page with success message
    header('Location: bookings.php?booking_success=1&bookings=' . $bookings_created);
    exit();
} else {
    header('Location: flight_checkout.php?flight_id=' . $flight_id . '&error=Booking failed');
    exit();
}

