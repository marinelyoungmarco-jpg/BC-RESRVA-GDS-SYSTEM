<?php
/**
 * Confirm Car Booking
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 6: Confirm Booking
 * Processes the booking and redirects to Rental Confirmation page.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Car.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../lib/BookingConfirmationHelper.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: car_results.php');
    exit();
}

// Get form data
$car_id = isset($_POST['car_id']) ? (int)$_POST['car_id'] : null;
$pickup_date = isset($_POST['pickup_date']) ? $_POST['pickup_date'] : '';
$dropoff_date = isset($_POST['dropoff_date']) ? $_POST['dropoff_date'] : '';
$pickup_time = isset($_POST['pickup_time']) ? $_POST['pickup_time'] : '10:00';
$dropoff_time = isset($_POST['dropoff_time']) ? $_POST['dropoff_time'] : '10:00';
$pickup_location = isset($_POST['pickup_location']) ? $_POST['pickup_location'] : '';
$rental_days = isset($_POST['rental_days']) ? (int)$_POST['rental_days'] : 1;

// Driver information
$driver_first_name = isset($_POST['driver_first_name']) ? trim($_POST['driver_first_name']) : '';
$driver_last_name = isset($_POST['driver_last_name']) ? trim($_POST['driver_last_name']) : '';
$driver_age = isset($_POST['driver_age']) ? trim($_POST['driver_age']) : '';
$driver_email = isset($_POST['driver_email']) ? trim($_POST['driver_email']) : '';
$driver_country_code = isset($_POST['driver_country_code']) ? trim($_POST['driver_country_code']) : '';
$driver_phone = isset($_POST['driver_phone']) ? trim($_POST['driver_phone']) : '';
$driver_country = isset($_POST['driver_country']) ? trim($_POST['driver_country']) : 'Philippines';
$contact_first_name = isset($_POST['contact_first_name']) ? trim($_POST['contact_first_name']) : '';
$contact_last_name = isset($_POST['contact_last_name']) ? trim($_POST['contact_last_name']) : '';
$driver_license_country = isset($_POST['driver_license_country']) ? trim($_POST['driver_license_country']) : '';
$dropoff_location = isset($_POST['dropoff_location']) ? trim($_POST['dropoff_location']) : $pickup_location;
$driver_license_number = isset($_POST['driver_license_number']) ? trim($_POST['driver_license_number']) : '';

// Validation
if (!$car_id) {
    header('Location: car_results.php?error=No car selected');
    exit();
}

// Build driver info string for remarks
$driver_full_name = $driver_first_name . ' ' . $driver_last_name;

// Store structured fields first so faculty view can match form fill-up exactly (contact can be different from driver)
$driver_info = "Contact First Name: {$contact_first_name} | Contact Last Name: {$contact_last_name} | ";
$driver_info .= "Driver First Name: {$driver_first_name} | Driver Last Name: {$driver_last_name} | Driver Email: {$driver_email} | Driver Phone: {$driver_country_code}{$driver_phone} | ";
$driver_info .= "Driver: {$driver_full_name} (Age: {$driver_age}, License Country: {$driver_license_country}";
if (!empty($driver_license_number)) {
    $driver_info .= ", License #: {$driver_license_number}";
}
$driver_info .= ") | ";
$driver_info .= "Contact: {$driver_email}, {$driver_country_code} {$driver_phone} | Contact Country: {$driver_country} | ";
$driver_info .= "Pickup: {$pickup_date} {$pickup_time} at {$pickup_location} | Drop-off: {$dropoff_date} {$dropoff_time} at {$dropoff_location} | ";
$driver_info .= "Rental Days: {$rental_days}";

// Create booking
$bookingModel = new BookingItem();
$booking_id = null;

$bookingModel->booking_type = 'car';
$bookingModel->booking_date = date('Y-m-d H:i:s');
$bookingModel->status = 'pending'; // Will be confirmed after processing
$bookingModel->student_id = $student_id;
$bookingModel->flight_id = null;
$bookingModel->hotel_id = null;
$bookingModel->car_id = $car_id;
$bookingModel->grade = null;
$bookingModel->remarks = $driver_info;
$bookingModel->graded_by = null;

if ($bookingModel->create()) {
    // Get the booking ID that was just created (set by lastInsertId in create method)
    $booking_id = $bookingModel->booking_item_id;
    
    // Only send email/PDF when contact (driver) details are complete
    $contactComplete = (trim($driver_first_name) !== '' && trim($driver_last_name) !== '' && trim($driver_email) !== '' && trim($driver_phone) !== '');
    if (!$contactComplete) {
        $noNotifyResult = BookingConfirmationHelper::confirmBookingWithoutNotification($booking_id);
        if (isStudentSessionExpired()) {
            deactivateStudentAndRedirect();
        }
        if ($booking_id) {
            header('Location: car_rental_confirmation.php?booking_id=' . $booking_id);
        } else {
            header('Location: bookings.php?booking_success=1');
        }
        exit();
    }
    
    // Process booking confirmation (generate PDF, send email, send SMS)
    $contactInfo = BookingConfirmationHelper::extractContactInfo($driver_info);
    $driverName = trim($driver_first_name . ' ' . $driver_last_name);
    if (empty($driverName)) {
        $driverName = BookingConfirmationHelper::extractPassengerName($driver_info, 'car');
    }
    
    // PRIORITIZE: Use contact details from form (for SMS on confirm)
    $email = !empty($driver_email) ? trim($driver_email) : (isset($contactInfo['email']) ? $contactInfo['email'] : '');
    $mobileNumber = '';
    if (!empty($driver_phone)) {
        $code = !empty($driver_country_code) ? trim($driver_country_code) : '+63';
        $mobileNumber = trim($code . preg_replace('/\s+/', '', $driver_phone));
    }
    if (empty($mobileNumber) && !empty($contactInfo['mobile_number'])) {
        $mobileNumber = trim($contactInfo['mobile_number']);
    }
    // Fallback to student profile if still empty
    if (empty($email) || empty($mobileNumber)) {
        $userModel = new User();
        $student = $userModel->readOne($student_id);
        if (empty($email) && !empty($student['email'])) {
            $email = $student['email'];
        }
        if (empty($mobileNumber) && !empty($student['mobile_number'])) {
            $mobileNumber = $student['mobile_number'];
        }
    }
    
    // Use driver name if available, otherwise use student name
    if (empty($driverName)) {
        $userModel = new User();
        $student = $userModel->readOne($student_id);
        $driverName = $student['name'] ?? 'Driver';
    }
    
    // Process confirmation
    $confirmationResult = BookingConfirmationHelper::processConfirmation(
        $booking_id,
        $email,
        $mobileNumber,
        $driverName
    );
    
    // Log any errors
    if (!$confirmationResult['success']) {
        error_log('Booking confirmation errors: ' . implode(', ', $confirmationResult['errors']));
    }
    
    // If student session timer has expired, deactivate account and redirect
    if (isStudentSessionExpired()) {
        deactivateStudentAndRedirect();
    }
    // Redirect to rental confirmation page with the booking ID
    if ($booking_id) {
        header('Location: car_rental_confirmation.php?booking_id=' . $booking_id);
    } else {
        // Fallback to bookings page if we couldn't get the booking ID
        header('Location: bookings.php?booking_success=1');
    }
    exit();
} else {
    header('Location: car_trip_summary.php?error=Booking failed');
    exit();
}

