<?php
/**
 * Confirm Flight + Hotel Package Booking
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 6: Confirm Booking
 * Processes the flight + hotel package booking and redirects to confirmation page.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/FlightSeat.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../lib/BookingConfirmationHelper.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: flight_hotel_results.php');
    exit();
}

// Get form data
$selected_flight_id = isset($_POST['selected_flight_id']) ? (int)$_POST['selected_flight_id'] : null;
// Handle return flight ID properly (empty string or "0" should be null)
$selected_return_flight_id = null;
if (isset($_POST['selected_return_flight_id']) && $_POST['selected_return_flight_id'] !== '' && $_POST['selected_return_flight_id'] !== null && $_POST['selected_return_flight_id'] !== '0') {
    $selected_return_flight_id = (int)$_POST['selected_return_flight_id'];
}
$selected_hotel_id = isset($_POST['selected_hotel_id']) ? (int)$_POST['selected_hotel_id'] : null;

// Search parameters
$flight_origin = isset($_POST['flight_origin']) ? trim($_POST['flight_origin']) : '';
$flight_destination = isset($_POST['flight_destination']) ? trim($_POST['flight_destination']) : '';
$flight_date_from = isset($_POST['flight_date_from']) ? trim($_POST['flight_date_from']) : '';
$flight_date_to = isset($_POST['flight_date_to']) ? trim($_POST['flight_date_to']) : '';
$hotel_location = isset($_POST['hotel_location']) ? trim($_POST['hotel_location']) : '';
$check_in = isset($_POST['check_in']) ? trim($_POST['check_in']) : '';
$check_out = isset($_POST['check_out']) ? trim($_POST['check_out']) : '';
$adults = isset($_POST['adults']) ? (int)$_POST['adults'] : 1;
$rooms = isset($_POST['rooms']) ? (int)$_POST['rooms'] : 1;

// Get passenger quantities and travel class
$adult_qty = isset($_POST['adult_qty']) ? (int)$_POST['adult_qty'] : $adults;
$child_qty = isset($_POST['child_qty']) ? (int)$_POST['child_qty'] : 0;
$infant_qty = isset($_POST['infant_qty']) ? (int)$_POST['infant_qty'] : 0;
$travel_class = isset($_POST['travel_class']) ? trim($_POST['travel_class']) : 'Economy';

// Passenger information (arrays for multiple passengers - new format)
$passenger_titles = isset($_POST['passenger_title']) ? $_POST['passenger_title'] : [];
$passenger_first_names = isset($_POST['passenger_first_name']) ? $_POST['passenger_first_name'] : [];
$passenger_middle_names = isset($_POST['passenger_middle_name']) ? $_POST['passenger_middle_name'] : [];
$passenger_last_names = isset($_POST['passenger_last_name']) ? $_POST['passenger_last_name'] : [];
$passenger_types = isset($_POST['passenger_type']) ? $_POST['passenger_type'] : [];
$passenger_birth_days = isset($_POST['passenger_birth_day']) ? $_POST['passenger_birth_day'] : [];
$passenger_birth_months = isset($_POST['passenger_birth_month']) ? $_POST['passenger_birth_month'] : [];
$passenger_birth_years = isset($_POST['passenger_birth_year']) ? $_POST['passenger_birth_year'] : [];
$passenger_nationalities = isset($_POST['passenger_nationality']) ? $_POST['passenger_nationality'] : [];
$passenger_passport_numbers = isset($_POST['passenger_passport_number']) ? $_POST['passenger_passport_number'] : [];
$passenger_passport_expiries = isset($_POST['passenger_passport_expiry']) ? $_POST['passenger_passport_expiry'] : [];
$passenger_seats = isset($_POST['passenger_seat']) ? $_POST['passenger_seat'] : [];
$passenger_seat_types = isset($_POST['passenger_seat_type']) ? $_POST['passenger_seat_type'] : [];
$passenger_seat_prices = isset($_POST['passenger_seat_price']) ? $_POST['passenger_seat_price'] : [];
$passenger_seats_return = isset($_POST['passenger_seat_return']) ? $_POST['passenger_seat_return'] : [];
$passenger_seat_types_return = isset($_POST['passenger_seat_type_return']) ? $_POST['passenger_seat_type_return'] : [];
$passenger_seat_prices_return = isset($_POST['passenger_seat_price_return']) ? $_POST['passenger_seat_price_return'] : [];
$passenger_pwd = isset($_POST['passenger_pwd']) && is_array($_POST['passenger_pwd']) ? $_POST['passenger_pwd'] : [];

// Fallback to old format (traveler_* fields) if passenger arrays are empty
$traveler_first_name = isset($_POST['traveler_first_name']) ? trim($_POST['traveler_first_name']) : '';
$traveler_last_name = isset($_POST['traveler_last_name']) ? trim($_POST['traveler_last_name']) : '';
$traveler_birth_date = isset($_POST['traveler_birth_date']) ? trim($_POST['traveler_birth_date']) : '';

// Reject duplicate seat selection in same booking
$outbound_seats_trimmed = array_filter(array_map('trim', (array)$passenger_seats));
$return_seats_trimmed = array_filter(array_map('trim', (array)$passenger_seats_return));
if (count($outbound_seats_trimmed) !== count(array_unique($outbound_seats_trimmed)) || (!empty($return_seats_trimmed) && count($return_seats_trimmed) !== count(array_unique($return_seats_trimmed)))) {
    $err = 'error=duplicate_seat';
    header('Location: flight_hotel_checkout.php?' . $err);
    exit();
}

// Contact information
$contact_first_name = isset($_POST['contact_first_name']) ? trim($_POST['contact_first_name']) : '';
$contact_last_name = isset($_POST['contact_last_name']) ? trim($_POST['contact_last_name']) : '';
// Hotel guest information (form has First Name + Last Name only)
$hotel_guest_first_name = isset($_POST['hotel_guest_first_name']) ? trim($_POST['hotel_guest_first_name']) : '';
$hotel_guest_last_name = isset($_POST['hotel_guest_last_name']) ? trim($_POST['hotel_guest_last_name']) : '';
$contact_email = isset($_POST['contact_email']) ? trim($_POST['contact_email']) : '';
$contact_country_code = isset($_POST['contact_country_code']) ? trim($_POST['contact_country_code']) : '';
$contact_phone = isset($_POST['contact_phone']) ? trim($_POST['contact_phone']) : '';
$contact_country = isset($_POST['contact_country']) ? trim($_POST['contact_country']) : '';
$notification_method = isset($_POST['notification_method']) ? trim($_POST['notification_method']) : 'both';

// Validation
if (!$selected_flight_id || !$selected_hotel_id) {
    header('Location: flight_hotel_results.php?error=Please select flight and hotel');
    exit();
}

// Build package info string for remarks
$package_info = "Flight + Hotel Package Booking | ";

// Build passenger list in remarks (for multiple passengers support)
$passenger_structured = '';
if (!empty($passenger_first_names)) {
    $passenger_strings = [];
    foreach ($passenger_first_names as $index => $first_name) {
        if (empty($first_name)) continue;
        
        $first_name = trim($first_name);
        $title = isset($passenger_titles[$index]) ? trim($passenger_titles[$index]) : '';
        $middle_name = isset($passenger_middle_names[$index]) ? trim($passenger_middle_names[$index]) : '';
        $last_name = isset($passenger_last_names[$index]) ? trim($passenger_last_names[$index]) : '';
        $type = isset($passenger_types[$index]) ? trim($passenger_types[$index]) : 'Adult';
        $full_name = trim($first_name . ($middle_name ? ' ' . $middle_name : '') . ' ' . $last_name);
        
        $n = count($passenger_strings) + 1;
        $passenger_structured .= "Passenger {$n} Title: {$title} | Passenger {$n} First Name: {$first_name} | Passenger {$n} Middle Name: {$middle_name} | Passenger {$n} Last Name: {$last_name} | ";
        
        // Build DOB
        $dob = '';
        if (isset($passenger_birth_months[$index]) && isset($passenger_birth_days[$index]) && isset($passenger_birth_years[$index])) {
            $month = $passenger_birth_months[$index];
            $day = $passenger_birth_days[$index];
            $year = $passenger_birth_years[$index];
            if (!empty($month) && !empty($day) && !empty($year)) {
                $dob = $month . '/' . $day . '/' . $year;
            }
        }
        
        $nationality = isset($passenger_nationalities[$index]) ? trim($passenger_nationalities[$index]) : '';
        $passport_number = isset($passenger_passport_numbers[$index]) ? trim($passenger_passport_numbers[$index]) : '';
        $passport_expiry = isset($passenger_passport_expiries[$index]) ? trim($passenger_passport_expiries[$index]) : '';
        
        $passenger_str = ($title ? $title . ' ' : '') . $full_name . ' (' . $type;
        if (!empty($dob)) {
            $passenger_str .= ', DOB: ' . $dob;
        }
        if (!empty($nationality)) {
            $passenger_str .= ', Nationality: ' . $nationality;
        }
        if (!empty($passport_number)) {
            $passenger_str .= ', Passport: ' . $passport_number;
            if (!empty($passport_expiry)) {
                $passenger_str .= ' (Exp: ' . $passport_expiry . ')';
            }
        }
        $passenger_str .= ')';
        $passenger_strings[] = $passenger_str;
    }
    
    if (!empty($passenger_strings)) {
        $package_info .= $passenger_structured . "Passengers: " . implode('; ', $passenger_strings) . " | ";
    } else {
        // Fallback to Traveler format if passenger list is empty
        $traveler_full_name = trim($traveler_first_name . ' ' . $traveler_last_name);
        $package_info .= "Traveler: {$traveler_full_name} (DOB: {$traveler_birth_date}) | ";
    }
} else {
    // Fallback to Traveler format if no passenger arrays
    $traveler_full_name = trim($traveler_first_name . ' ' . $traveler_last_name);
    $package_info .= "Traveler: {$traveler_full_name} (DOB: {$traveler_birth_date}) | ";
}

// Add passenger quantities and travel class
$total_passengers = $adult_qty + $child_qty + $infant_qty;
$package_info .= "Passenger Count: {$adult_qty} Adult" . ($adult_qty != 1 ? 's' : '') . 
                 ($child_qty > 0 ? ", {$child_qty} Child" . ($child_qty != 1 ? 'ren' : '') : '') . 
                 ($infant_qty > 0 ? ", {$infant_qty} Infant" . ($infant_qty != 1 ? 's' : '') : '') . 
                 " ({$total_passengers} total) | ";
$seated_count_remarks = 0;
$infant_lap_qty_remarks = 0;
foreach ($passenger_types as $pt) {
    $pt = strtolower(trim($pt ?? ''));
    if ($pt === '') {
        continue;
    }
    if (strpos($pt, 'infant on seat') !== false) {
        $seated_count_remarks++;
    } elseif (strpos($pt, 'infant on lap') !== false || $pt === 'infant'
        || (strpos($pt, 'infant') !== false && strpos($pt, 'seat') === false)) {
        $infant_lap_qty_remarks++;
    } else {
        $seated_count_remarks++;
    }
}
$package_info .= "Seated count: {$seated_count_remarks} | Infant on lap: {$infant_lap_qty_remarks} | ";
$package_info .= "Travel Class: {$travel_class} | ";

// Store structured fields so faculty view can match form fill-up exactly
$package_info .= "Contact First Name: {$contact_first_name} | Contact Last Name: {$contact_last_name} | Contact Email: {$contact_email} | Contact Phone: {$contact_country_code}{$contact_phone} | Contact Country: {$contact_country} | ";
$package_info .= "Contact: {$contact_first_name} {$contact_last_name} ({$contact_email}, {$contact_country_code} {$contact_phone}, {$contact_country}, Notification: {$notification_method}) | ";
$package_info .= "Flight: {$flight_origin} → {$flight_destination} ({$flight_date_from}" . ($flight_date_to ? " - {$flight_date_to}" : "") . ")";
// Store return flight ID in remarks for PDF generation
if ($selected_return_flight_id) {
    $package_info .= " | Return flight ID: {$selected_return_flight_id}";
}

// Add seat assignments to remarks if any
$seat_assignments = [];
foreach ($passenger_seats as $i => $seat_id) {
    $seat_id = trim($seat_id ?? '');
    if ($seat_id !== '') {
        $type = isset($passenger_seat_types[$i]) ? trim($passenger_seat_types[$i]) : '';
        $price = isset($passenger_seat_prices[$i]) ? (float)$passenger_seat_prices[$i] : 0;
        $label = str_replace('_', ' ', ucfirst(strtolower($type)));
        $seat_assignments[] = $seat_id . ($label ? " ({$label})" : '') . ($price > 0 ? ' ₱' . number_format($price, 2) : '');
    }
}
if (!empty($seat_assignments)) {
    $package_info .= ' | Seat assignments: ' . implode('; ', $seat_assignments);
}
$seat_assignments_return = [];
foreach ($passenger_seats_return as $i => $seat_id) {
    $seat_id = trim($seat_id ?? '');
    if ($seat_id !== '') {
        $type = isset($passenger_seat_types_return[$i]) ? trim($passenger_seat_types_return[$i]) : '';
        $price = isset($passenger_seat_prices_return[$i]) ? (float)$passenger_seat_prices_return[$i] : 0;
        $label = str_replace('_', ' ', ucfirst(strtolower($type)));
        $seat_assignments_return[] = $seat_id . ($label ? " ({$label})" : '') . ($price > 0 ? ' ₱' . number_format($price, 2) : '');
    }
}
if (!empty($seat_assignments_return)) {
    $package_info .= ' | Seat assignments (return): ' . implode('; ', $seat_assignments_return);
}

// PWD 20% discount: add to remarks
$flightModelForPwd = new Flight();
$outbound_flight_pwd = $flightModelForPwd->readOne($selected_flight_id);
$return_flight_pwd = $selected_return_flight_id ? $flightModelForPwd->readOne($selected_return_flight_id) : null;
$base_fare_pwd = (float)($outbound_flight_pwd['price'] ?? 12589.57);
$return_base_fare_pwd = $return_flight_pwd ? (float)($return_flight_pwd['price'] ?? $base_fare_pwd) : 0;
$infant_lap_base_out_pwd = $base_fare_pwd * 0.30;
$infant_lap_base_ret_pwd = $return_base_fare_pwd ? ($return_base_fare_pwd * 0.30) : 0;
$base_price_per_seated_pwd = $base_fare_pwd + $return_base_fare_pwd;
$base_price_per_infant_lap_pwd = $infant_lap_base_out_pwd + $infant_lap_base_ret_pwd;
$pwd_disc_per_seated = $base_price_per_seated_pwd * 0.20 * 1.12;
$pwd_disc_per_infant_lap = $base_price_per_infant_lap_pwd * 0.20 * 1.12;
$pwd_discount_total = 0;
foreach ($passenger_types as $idx => $type) {
    if (isset($passenger_pwd[$idx]) && ($passenger_pwd[$idx] == '1' || $passenger_pwd[$idx] === 1)) {
        $t = strtolower(trim($type ?? ''));
        $is_lap = (strpos($t, 'infant on lap') !== false || $t === 'infant');
        $pwd_discount_total += $is_lap ? $pwd_disc_per_infant_lap : $pwd_disc_per_seated;
    }
}
if ($pwd_discount_total > 0) {
    $package_info .= ' | PWD discount (20% off base): ₱' . number_format($pwd_discount_total, 2);
}

// Checked bag add-on (outbound + return)
$checked_bag_add_kg = isset($_POST['checked_bag_add_kg']) ? trim($_POST['checked_bag_add_kg']) : '';
$checked_bag_add_price = isset($_POST['checked_bag_add_price']) ? (float)$_POST['checked_bag_add_price'] : 0;
$checked_bag_return_kg = isset($_POST['checked_bag_return_kg']) ? trim($_POST['checked_bag_return_kg']) : '';
$checked_bag_return_price = isset($_POST['checked_bag_return_price']) ? (float)$_POST['checked_bag_return_price'] : 0;
if ($checked_bag_add_kg !== '' && $checked_bag_add_price > 0) {
    $package_info .= ' | Checked bag add-on (Outbound): ' . $checked_bag_add_kg . ' kg — ₱' . number_format($checked_bag_add_price, 2);
}
if ($checked_bag_return_kg !== '' && $checked_bag_return_price > 0) {
    $package_info .= ' | Checked bag add-on (Return): ' . $checked_bag_return_kg . ' kg — ₱' . number_format($checked_bag_return_price, 2);
}

$package_info .= " | ";
// Hotel guest structured fields (match form fill-up exactly)
$package_info .= "Hotel Guest First Name: {$hotel_guest_first_name} | Hotel Guest Last Name: {$hotel_guest_last_name} | ";
// Get selected hotel room price, type, and bed preference (if available)
$selected_hotel_room_type = isset($_POST['selected_hotel_room_type']) ? trim($_POST['selected_hotel_room_type']) : '';
$selected_hotel_room_price = isset($_POST['selected_hotel_room_price']) ? (float)$_POST['selected_hotel_room_price'] : 0;
$room_bed_preference = isset($_POST['room_bed_preference']) ? trim($_POST['room_bed_preference']) : '';
$package_info .= "Hotel: {$hotel_location} ({$check_in} to {$check_out}, {$adults} adults, {$rooms} rooms";
if ($selected_hotel_room_price > 0) {
    $package_info .= ", Room Price: {$selected_hotel_room_price}";
}
if (!empty($selected_hotel_room_type)) {
    $package_info .= ", Room Type: {$selected_hotel_room_type}";
}
if (!empty($room_bed_preference)) {
    $package_info .= ", Bed: {$room_bed_preference}";
}
$package_info .= ")";

// Create package booking
$bookingModel = new BookingItem();
$booking_id = null;

$bookingModel->booking_type = 'package';
$bookingModel->booking_date = date('Y-m-d H:i:s');
$bookingModel->status = 'pending'; // Will be confirmed after processing
$bookingModel->student_id = $student_id;
$bookingModel->flight_id = $selected_flight_id;
$bookingModel->hotel_id = $selected_hotel_id;
$bookingModel->car_id = null; // No car for flight + hotel package
$bookingModel->grade = null;
$bookingModel->remarks = $package_info;
$bookingModel->graded_by = null;

if ($bookingModel->create()) {
    // Get the booking ID that was just created
    $booking_id = $bookingModel->booking_item_id;

    try {
        $flightSeat = new FlightSeat();
        $flightSeat->releaseHoldsForSession(session_id());
    } catch (Exception $e) { /* non-fatal */ }

    // Mark selected outbound flight seats as occupied in FLIGHT_SEAT (so they are not selectable for future bookings)
    $outbound_seat_numbers = array_filter(array_map('trim', $passenger_seats), function ($s) { return $s !== ''; });
    // Identify infant seats: match passenger_seats with passenger_types (only "Infant on Seat" gets a seat)
    $outbound_infant_seat_numbers = [];
    foreach ($passenger_seats as $index => $seat_id) {
        $seat_id = trim($seat_id ?? '');
        if ($seat_id !== '' && isset($passenger_types[$index])) {
            $passenger_type = trim(strtolower($passenger_types[$index]));
            if ($passenger_type === 'infant on seat') {
                $outbound_infant_seat_numbers[] = $seat_id;
            }
        }
    }
    if (!empty($outbound_seat_numbers) && $selected_flight_id) {
        try {
            $flightSeat = new FlightSeat();
            $flightSeat->markOccupied($selected_flight_id, array_values($outbound_seat_numbers), array_values($outbound_infant_seat_numbers));
        } catch (Exception $e) {
            error_log('FlightSeat markOccupied outbound (flight+hotel): ' . $e->getMessage());
        }
    }
    // Mark selected return flight seats as occupied if round-trip
    if ($selected_return_flight_id) {
        $return_seat_numbers = array_filter(array_map('trim', $passenger_seats_return), function ($s) { return $s !== ''; });
        // Identify infant seats for return flight (only "Infant on Seat" gets a seat)
        $return_infant_seat_numbers = [];
        foreach ($passenger_seats_return as $index => $seat_id) {
            $seat_id = trim($seat_id ?? '');
            if ($seat_id !== '' && isset($passenger_types[$index])) {
                $passenger_type = trim(strtolower($passenger_types[$index]));
                if ($passenger_type === 'infant on seat') {
                    $return_infant_seat_numbers[] = $seat_id;
                }
            }
        }
        if (!empty($return_seat_numbers)) {
            try {
                $flightSeat = new FlightSeat();
                $flightSeat->markOccupied($selected_return_flight_id, array_values($return_seat_numbers), array_values($return_infant_seat_numbers));
            } catch (Exception $e) {
                error_log('FlightSeat markOccupied return (flight+hotel): ' . $e->getMessage());
            }
        }
    }
    
    // Log package booking creation (flight + hotel is a package)
    try {
        require_once __DIR__ . '/../lib/LogHelper.php';
        LogHelper::logPackageBooking($booking_id, $student_id);
    } catch (Exception $e) {
        error_log('Failed to log package booking: ' . $e->getMessage());
    }
    
    // Only send email/PDF when contact details are complete
    $contactComplete = (trim($contact_first_name) !== '' && trim($contact_last_name) !== '' && trim($contact_email) !== '' && trim($contact_phone) !== '');
    if (!$contactComplete) {
        $noNotifyResult = BookingConfirmationHelper::confirmBookingWithoutNotification($booking_id);
        if (isStudentSessionExpired()) {
            deactivateStudentAndRedirect();
        }
        header('Location: package_confirmation.php?booking_id=' . $booking_id);
        exit();
    }
    
    // Process booking confirmation (generate PDF, send email, send SMS)
    $contactInfo = BookingConfirmationHelper::extractContactInfo($package_info);
    $travelerName = BookingConfirmationHelper::extractPassengerName($package_info, 'package');
    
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
    if (empty($email)) {
        if (!empty($student['email'])) {
            $email = trim($student['email']);
        }
    }
    
    // PRIORITIZE: Construct mobile from contact details (for SMS on confirm)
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
    if (empty($mobileNumber)) {
        if (!empty($student['mobile_number'])) {
            $mobileNumber = $student['mobile_number'];
        }
    }
    
    // Use traveler name if available, otherwise use student name
    if (empty($travelerName)) {
        $travelerName = $student['name'] ?? 'Traveler';
    }
    
    // Debug: Log email and contact info before processing
    error_log('Flight+Hotel Booking - Before processing: Email=' . ($email ?: 'EMPTY') . ', Mobile=' . ($mobileNumber ?: 'EMPTY') . ', Name=' . ($travelerName ?: 'EMPTY'));
    error_log('Flight+Hotel Booking - Contact info extracted: ' . json_encode($contactInfo));
    
    // Process confirmation
    $confirmationResult = BookingConfirmationHelper::processConfirmation(
        $booking_id,
        $email,
        $mobileNumber,
        $travelerName
    );
    
    // Log any errors and email status
    if (!$confirmationResult['success']) {
        error_log('Flight+Hotel Booking confirmation errors: ' . implode(', ', $confirmationResult['errors']));
    }
    if (!$confirmationResult['email_sent']) {
        error_log('Email was NOT sent for booking ID: ' . $booking_id . '. Email: ' . ($email ?: 'EMPTY') . '. Errors: ' . json_encode($confirmationResult['errors']));
    } else {
        error_log('Email sent successfully for booking ID: ' . $booking_id . ' to: ' . $email);
    }
    
    // If student session timer has expired, deactivate account and redirect
    if (isStudentSessionExpired()) {
        deactivateStudentAndRedirect();
    }
    // Redirect to package confirmation page (e-ticket) with the booking ID
    // Flight+Hotel bookings use booking_type='package', so they use package_confirmation.php
    if ($booking_id) {
        header('Location: package_confirmation.php?booking_id=' . $booking_id);
    } else {
        // Fallback to bookings page if we couldn't get the booking ID
        header('Location: bookings.php?booking_success=1');
    }
    exit();
} else {
    header('Location: flight_hotel_trip_summary.php?error=Booking failed');
    exit();
}

