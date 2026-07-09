<?php
/**
 * Confirm Hotel Booking
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 6: Confirm Booking
 * Processes the booking and redirects to Hotel Voucher page.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../lib/BookingConfirmationHelper.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: hotel_results.php');
    exit();
}

// Get form data
$hotel_id = isset($_POST['hotel_id']) ? (int)$_POST['hotel_id'] : null;
$check_in = isset($_POST['check_in']) ? $_POST['check_in'] : '';
$check_out = isset($_POST['check_out']) ? $_POST['check_out'] : '';
$rooms = isset($_POST['rooms']) ? (int)$_POST['rooms'] : 1;
$adults = isset($_POST['adults']) ? (int)$_POST['adults'] : 1;
$children = isset($_POST['children']) ? (int)$_POST['children'] : 0;
$stay_type = isset($_POST['stay_type']) ? $_POST['stay_type'] : 'overnight';
$nights = isset($_POST['nights']) ? (int)$_POST['nights'] : 1;
$room_type = isset($_POST['room_type']) ? $_POST['room_type'] : 'Standard Room';
$room_price_per_night = isset($_POST['room_price_per_night']) ? (float)$_POST['room_price_per_night'] : 0;

// Hotel guest information (first/last or legacy full name)
$hotel_guest_first_name = isset($_POST['hotel_guest_first_name']) ? trim($_POST['hotel_guest_first_name']) : '';
$hotel_guest_last_name = isset($_POST['hotel_guest_last_name']) ? trim($_POST['hotel_guest_last_name']) : '';
$hotel_guest_name = trim($hotel_guest_first_name . ' ' . $hotel_guest_last_name);
if (empty($hotel_guest_name)) {
    $hotel_guest_name = isset($_POST['hotel_guest_name']) ? trim($_POST['hotel_guest_name']) : '';
}
$room_bed_preference = isset($_POST['room_bed_preference']) ? trim($_POST['room_bed_preference']) : '';
$estimated_arrival_time = isset($_POST['estimated_arrival_time']) ? trim($_POST['estimated_arrival_time']) : '';
$hotel_special_requests = isset($_POST['hotel_special_requests']) ? trim($_POST['hotel_special_requests']) : '';
$guest_details_confirmed = isset($_POST['guest_details_confirmed']) ? (int)$_POST['guest_details_confirmed'] : 0;

// Contact information
$contact_first_name = isset($_POST['contact_first_name']) ? trim($_POST['contact_first_name']) : '';
$contact_last_name = isset($_POST['contact_last_name']) ? trim($_POST['contact_last_name']) : '';
$contact_email = isset($_POST['contact_email']) ? trim($_POST['contact_email']) : '';
$contact_country = isset($_POST['contact_country']) ? trim($_POST['contact_country']) : '';
$contact_country_code = isset($_POST['contact_country_code']) ? trim($_POST['contact_country_code']) : '';
$contact_phone = isset($_POST['contact_phone']) ? trim($_POST['contact_phone']) : '';
$notification_method = isset($_POST['notification_method']) ? trim($_POST['notification_method']) : 'both';

// Guest information (arrays for multiple guests)
$guest_titles = isset($_POST['guest_title']) ? $_POST['guest_title'] : [];
$guest_first_names = isset($_POST['guest_first_name']) ? $_POST['guest_first_name'] : [];
$guest_middle_names = isset($_POST['guest_middle_name']) ? $_POST['guest_middle_name'] : [];
$guest_last_names = isset($_POST['guest_last_name']) ? $_POST['guest_last_name'] : [];
$guest_types = isset($_POST['guest_type']) ? $_POST['guest_type'] : [];
$guest_rooms = isset($_POST['guest_room']) ? $_POST['guest_room'] : [];
$guest_birth_days = isset($_POST['guest_birth_day']) ? $_POST['guest_birth_day'] : [];
$guest_birth_months = isset($_POST['guest_birth_month']) ? $_POST['guest_birth_month'] : [];
$guest_birth_years = isset($_POST['guest_birth_year']) ? $_POST['guest_birth_year'] : [];
$guest_nationalities = isset($_POST['guest_nationality']) ? $_POST['guest_nationality'] : [];
$guest_passport_numbers = isset($_POST['guest_passport_number']) ? $_POST['guest_passport_number'] : [];
$guest_passport_expiries = isset($_POST['guest_passport_expiry']) ? $_POST['guest_passport_expiry'] : [];

// Validation
if (!$hotel_id) {
    header('Location: hotel_results.php?error=No hotel selected');
    exit();
}

// Build guest info string for remarks (combine all guests)
// Store structured fields first so faculty view can match form fill-up exactly
$guest_info = "Contact First Name: {$contact_first_name} | Contact Last Name: {$contact_last_name} | Contact Email: {$contact_email} | Contact Phone: {$contact_country_code}{$contact_phone} | Contact Country: {$contact_country} | ";
$guest_info .= "Contact: {$contact_first_name} {$contact_last_name} ({$contact_email}, {$contact_country_code} {$contact_phone}, {$contact_country}, Notification: {$notification_method}) | ";
$guest_info .= "Check-in: {$check_in} | Check-out: {$check_out} | ";
$guest_info .= "Rooms: {$rooms} | Adults: {$adults} | Children: {$children} | ";
$guest_info .= "Room Type: {$room_type} | Nights: {$nights}";
if ($room_price_per_night > 0) {
    $guest_info .= " | Room Price: {$room_price_per_night}";
}
$guest_info .= " | ";
if (!empty($hotel_guest_name)) {
    $guest_info .= "Hotel Guest First Name: {$hotel_guest_first_name} | Hotel Guest Last Name: {$hotel_guest_last_name} | Hotel Guest: {$hotel_guest_name} | ";
}
if (!empty($room_bed_preference)) {
    $guest_info .= "Bed Preference: {$room_bed_preference} | ";
}
if (!empty($estimated_arrival_time)) {
    $guest_info .= "Arrival Time: {$estimated_arrival_time} | ";
}
if (!empty($hotel_special_requests)) {
    $guest_info .= "Special Requests: {$hotel_special_requests} | ";
}

$guest_details = [];
if (!empty($guest_first_names) && is_array($guest_first_names)) {
    foreach ($guest_first_names as $index => $first_name) {
        $first_name = trim($first_name);
        if (empty($first_name)) continue; // Skip empty entries
        
        $title = isset($guest_titles[$index]) ? trim($guest_titles[$index]) : '';
        $middle_name = isset($guest_middle_names[$index]) ? trim($guest_middle_names[$index]) : '';
        $last_name = isset($guest_last_names[$index]) ? trim($guest_last_names[$index]) : '';
        $type = isset($guest_types[$index]) ? trim($guest_types[$index]) : 'Adult';
        $room = isset($guest_rooms[$index]) ? trim($guest_rooms[$index]) : '1';
        $birth_day = isset($guest_birth_days[$index]) ? trim($guest_birth_days[$index]) : '';
        $birth_month = isset($guest_birth_months[$index]) ? trim($guest_birth_months[$index]) : '';
        $birth_year = isset($guest_birth_years[$index]) ? trim($guest_birth_years[$index]) : '';
        $nationality = isset($guest_nationalities[$index]) ? trim($guest_nationalities[$index]) : '';
        $passport_number = isset($guest_passport_numbers[$index]) ? trim($guest_passport_numbers[$index]) : '';
        $passport_expiry = isset($guest_passport_expiries[$index]) ? trim($guest_passport_expiries[$index]) : '';
        
        $full_name = $first_name;
        if (!empty($middle_name)) {
            $full_name .= ' ' . $middle_name;
        }
        $full_name .= ' ' . $last_name;
        
        $guest_str = ($title ? $title . ' ' : '') . $full_name . ' (' . $type;
        if (!empty($birth_month) && !empty($birth_day) && !empty($birth_year)) {
            $guest_str .= ', DOB: ' . $birth_month . '/' . $birth_day . '/' . $birth_year;
        }
        if (!empty($nationality)) {
            $guest_str .= ', Nationality: ' . $nationality;
        }
        if (!empty($passport_number)) {
            $guest_str .= ', Passport: ' . $passport_number;
            if (!empty($passport_expiry)) {
                $guest_str .= ' (Exp: ' . $passport_expiry . ')';
            }
        }
        $guest_str .= ', Room ' . $room . ')';
        $guest_details[] = $guest_str;
    }
}

if (!empty($guest_details)) {
    $guest_info .= "Guests: " . implode('; ', $guest_details);
} else {
    // If no guest details, use hotel guest name or contact name
    if (!empty($hotel_guest_name)) {
        $guest_info .= "Guest: {$hotel_guest_name}";
    } else {
        $guest_info .= "Guest: {$contact_first_name} {$contact_last_name}";
    }
}

// Create booking
$bookingModel = new BookingItem();
$booking_id = null;

$bookingModel->booking_type = 'hotel';
$bookingModel->booking_date = date('Y-m-d H:i:s');
$bookingModel->status = 'pending'; // Will be confirmed after processing
$bookingModel->student_id = $student_id;
$bookingModel->flight_id = null;
$bookingModel->hotel_id = $hotel_id;
$bookingModel->car_id = null;
$bookingModel->grade = null;
$bookingModel->remarks = $guest_info;
$bookingModel->graded_by = null;

if ($bookingModel->create()) {
    // Get the booking ID that was just created (set by lastInsertId in create method)
    $booking_id = $bookingModel->booking_item_id;
    
    // Only send email/PDF when contact details are complete
    $contactComplete = (trim($contact_first_name) !== '' && trim($contact_last_name) !== '' && trim($contact_email) !== '' && trim($contact_phone) !== '');
    if (!$contactComplete) {
        $noNotifyResult = BookingConfirmationHelper::confirmBookingWithoutNotification($booking_id);
        if (isStudentSessionExpired()) {
            deactivateStudentAndRedirect();
        }
        if ($booking_id) {
            header('Location: hotel_voucher.php?booking_id=' . $booking_id);
        } else {
            header('Location: bookings.php?booking_success=1');
        }
        exit();
    }
    
    // Process booking confirmation (generate PDF, send email, send SMS)
    $contactInfo = BookingConfirmationHelper::extractContactInfo($guest_info);
    $guestName = BookingConfirmationHelper::extractPassengerName($guest_info, 'hotel');
    
    // Get student data for fallback
    $userModel = new User();
    $student = $userModel->readOne($student_id);
    
    // PRIORITIZE: Use contact email from form FIRST (this is what user filled in)
    $email = !empty($contact_email) ? trim($contact_email) : '';
    // If form email is empty, try to extract from remarks
    if (empty($email) && !empty($contactInfo['email'])) {
        $email = trim($contactInfo['email']);
    }
    // Fallback to student email if still empty
    if (empty($email) && !empty($student['email'])) {
        $email = trim($student['email']);
    }
    
    // PRIORITIZE: Construct mobile from form fields FIRST
    $mobileNumber = '';
    if (!empty($contact_phone)) {
        $code = !empty($contact_country_code) ? trim($contact_country_code) : '+63';
        $mobileNumber = trim($code . preg_replace('/\s+/', '', $contact_phone));
    }
    // If form mobile is empty, try to extract from remarks
    if (empty($mobileNumber) && !empty($contactInfo['mobile_number'])) {
        $mobileNumber = trim($contactInfo['mobile_number']);
    }
    // Fallback to student mobile if still empty
    if (empty($mobileNumber) && !empty($student['mobile_number'])) {
        $mobileNumber = $student['mobile_number'];
    }
    
    // Use hotel guest name, contact name, or student name
    if (!empty($hotel_guest_name)) {
        $guestName = trim($hotel_guest_name);
    } elseif (!empty($contact_first_name) && !empty($contact_last_name)) {
        $guestName = trim($contact_first_name . ' ' . $contact_last_name);
    } elseif (empty($guestName)) {
        $guestName = $student['name'] ?? 'Guest';
    }
    
    // Process confirmation (always call - it handles empty email internally)
    // This sends email immediately and synchronously, just like flight bookings
    $confirmationResult = BookingConfirmationHelper::processConfirmation(
        $booking_id,
        $email,
        $mobileNumber,
        $guestName
    );
    
    // Log any errors (minimal logging to avoid delay)
    if (!$confirmationResult['success']) {
        error_log('Hotel booking confirmation errors: ' . implode(', ', $confirmationResult['errors'] ?? []));
    }
    
    // If student session timer has expired, deactivate account and redirect
    if (isStudentSessionExpired()) {
        deactivateStudentAndRedirect();
    }
    // Redirect to voucher page with the booking ID
    if ($booking_id) {
        header('Location: hotel_voucher.php?booking_id=' . $booking_id);
    } else {
        // Fallback to bookings page if we couldn't get the booking ID
        header('Location: bookings.php?booking_success=1');
    }
    exit();
} else {
    header('Location: hotel_trip_summary.php?error=Booking failed');
    exit();
}

