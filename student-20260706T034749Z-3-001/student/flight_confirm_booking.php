<?php
/**
 * Confirm Flight Booking
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 5: Confirm Booking
 * Processes the booking and redirects to E-Ticket page.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/ETicket.php';
require_once __DIR__ . '/../models/FlightSeat.php';
require_once __DIR__ . '/../lib/BookingConfirmationHelper.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: flight_results.php');
    exit();
}

// Get form data
$flight_id = isset($_POST['flight_id']) ? (int)$_POST['flight_id'] : null;
$return_flight_id = !empty($_POST['return_flight_id']) ? (int)$_POST['return_flight_id'] : null;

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
$notification_method = isset($_POST['notification_method']) ? trim($_POST['notification_method']) : 'both';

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
$passenger_passport_numbers = isset($_POST['passenger_passport_number']) ? $_POST['passenger_passport_number'] : [];
$passenger_passport_expiries = isset($_POST['passenger_passport_expiry']) ? $_POST['passenger_passport_expiry'] : [];
$passenger_seats = isset($_POST['passenger_seat']) ? $_POST['passenger_seat'] : [];
$passenger_seat_types = isset($_POST['passenger_seat_type']) ? $_POST['passenger_seat_type'] : [];
$passenger_seat_prices = isset($_POST['passenger_seat_price']) ? $_POST['passenger_seat_price'] : [];
$passenger_seats_return = isset($_POST['passenger_seat_return']) ? $_POST['passenger_seat_return'] : [];
$passenger_seat_types_return = isset($_POST['passenger_seat_type_return']) ? $_POST['passenger_seat_type_return'] : [];
$passenger_seat_prices_return = isset($_POST['passenger_seat_price_return']) ? $_POST['passenger_seat_price_return'] : [];
$passenger_pwd = isset($_POST['passenger_pwd']) && is_array($_POST['passenger_pwd']) ? $_POST['passenger_pwd'] : [];

// Validation
if (!$flight_id) {
    header('Location: flight_results.php?error=No flight selected');
    exit();
}
// Reject duplicate seat selection in same booking (outbound and return)
$passenger_seats_trimmed = array_map('trim', array_filter((array)$passenger_seats));
$passenger_seats_return_trimmed = array_map('trim', array_filter((array)$passenger_seats_return));
if (count($passenger_seats_trimmed) !== count(array_unique($passenger_seats_trimmed))) {
    header('Location: flight_checkout.php?flight_id=' . $flight_id . '&return_flight_id=' . ($return_flight_id ?: '') . '&adult_qty=' . (isset($_POST['adult_qty']) ? (int)$_POST['adult_qty'] : 1) . '&child_qty=' . (isset($_POST['child_qty']) ? (int)$_POST['child_qty'] : 0) . '&infant_qty=' . (isset($_POST['infant_qty']) ? (int)$_POST['infant_qty'] : 0) . '&travel_class=' . urlencode(isset($_POST['travel_class']) ? $_POST['travel_class'] : 'Economy') . '&error=duplicate_seat');
    exit();
}
if (!empty($passenger_seats_return_trimmed) && count($passenger_seats_return_trimmed) !== count(array_unique($passenger_seats_return_trimmed))) {
    header('Location: flight_checkout.php?flight_id=' . $flight_id . '&return_flight_id=' . ($return_flight_id ?: '') . '&adult_qty=' . (isset($_POST['adult_qty']) ? (int)$_POST['adult_qty'] : 1) . '&child_qty=' . (isset($_POST['child_qty']) ? (int)$_POST['child_qty'] : 0) . '&infant_qty=' . (isset($_POST['infant_qty']) ? (int)$_POST['infant_qty'] : 0) . '&travel_class=' . urlencode(isset($_POST['travel_class']) ? $_POST['travel_class'] : 'Economy') . '&error=duplicate_seat_return');
    exit();
}

// Build passenger info string for remarks (combine all passengers)
// Store structured fields first so faculty view can match form fill-up exactly
$passenger_info = "Contact First Name: {$contact_first_name} | Contact Last Name: {$contact_last_name} | Contact Email: {$contact_email} | Contact Phone: {$contact_country_code}{$contact_phone} | Contact Country: {$contact_country} | ";
$passenger_info .= "Contact: {$contact_first_name} {$contact_last_name} ({$contact_email}, {$contact_country_code} {$contact_phone}, {$contact_country}, Notification: {$notification_method}) | ";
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
    $passport_number = isset($passenger_passport_numbers[$index]) ? trim($passenger_passport_numbers[$index]) : '';
    $passport_expiry = isset($passenger_passport_expiries[$index]) ? trim($passenger_passport_expiries[$index]) : '';
    
    $full_name = $first_name;
    if (!empty($middle_name)) {
        $full_name .= ' ' . $middle_name;
    }
    $full_name .= ' ' . $last_name;
    
    $n = $index + 1;
    $passenger_structured .= "Passenger {$n} Title: {$title} | Passenger {$n} First Name: {$first_name} | Passenger {$n} Middle Name: {$middle_name} | Passenger {$n} Last Name: {$last_name} | ";
    
    $passenger_str = ($title ? $title . ' ' : '') . $full_name . ' (' . $type;
    if (!empty($birth_month) && !empty($birth_day) && !empty($birth_year)) {
        $passenger_str .= ', DOB: ' . $birth_month . '/' . $birth_day . '/' . $birth_year;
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
    $passenger_details[] = $passenger_str;
}

$passenger_info .= $passenger_structured;
$passenger_info .= implode('; ', $passenger_details);
$passenger_info .= " | Class: {$travel_class} | Travel Class: {$travel_class}";
// Passenger Count for PDF (format: "N Adult(s), N Child(ren), N Infant(s) (N total)")
$adult_count = 0;
$child_count = 0;
$infant_count = 0;
foreach ($passenger_types as $t) {
    $t = strtolower(trim($t ?? ''));
    if (strpos($t, 'child') !== false) {
        $child_count++;
    } elseif (strpos($t, 'infant') !== false) {
        $infant_count++;
    } else {
        $adult_count++;
    }
}
$total_pax = $adult_count + $child_count + $infant_count;
$adult_label = $adult_count === 1 ? '1 Adult' : $adult_count . ' Adults';
$child_label = $child_count === 1 ? '1 Child' : $child_count . ' Children';
$infant_label = $infant_count === 1 ? '1 Infant' : $infant_count . ' Infants';
$count_parts = [$adult_label];
if ($child_count > 0) $count_parts[] = $child_label;
if ($infant_count > 0) $count_parts[] = $infant_label;
$passenger_info .= ' | Passenger Count: ' . implode(', ', $count_parts) . ' (' . $total_pax . ' total)';
// PDF/pricing: same markers as package flow so infant-on-lap is not priced as a full seat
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
$passenger_info .= ' | Seated count: ' . $seated_count_remarks . ' | Infant on lap: ' . $infant_lap_qty_remarks;

// Add seat assignments (outbound) to remarks if any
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
    $passenger_info .= ' | Seat assignments: ' . implode('; ', $seat_assignments);
}
// Add seat assignments (return) to remarks if round-trip and any return seats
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
    $passenger_info .= ' | Seat assignments (return): ' . implode('; ', $seat_assignments_return);
}

// Checked bag add-on (outbound + return)
$checked_bag_add_kg = isset($_POST['checked_bag_add_kg']) ? trim($_POST['checked_bag_add_kg']) : '';
$checked_bag_add_price = isset($_POST['checked_bag_add_price']) ? (float)$_POST['checked_bag_add_price'] : 0;
$checked_bag_return_kg = isset($_POST['checked_bag_return_kg']) ? trim($_POST['checked_bag_return_kg']) : '';
$checked_bag_return_price = isset($_POST['checked_bag_return_price']) ? (float)$_POST['checked_bag_return_price'] : 0;
if ($checked_bag_add_kg !== '' && $checked_bag_add_price > 0) {
    $passenger_info .= ' | Checked bag add-on (Outbound): ' . $checked_bag_add_kg . ' kg — ₱' . number_format($checked_bag_add_price, 2);
}
if ($checked_bag_return_kg !== '' && $checked_bag_return_price > 0) {
    $passenger_info .= ' | Checked bag add-on (Return): ' . $checked_bag_return_kg . ' kg — ₱' . number_format($checked_bag_return_price, 2);
}

// PWD 20% discount: add to remarks for PDF total (use cabin fare when FLIGHT_FARE exists)
$flightModel = new Flight();
$outbound_flight = $flightModel->readOne($flight_id);
$return_flight = $return_flight_id ? $flightModel->readOne($return_flight_id) : null;
$base_fare = $flightModel->getPriceForFareClass($flight_id, $travel_class);
if ($base_fare === null) {
    $base_fare = (float)($outbound_flight['price'] ?? 12589.57);
} else {
    $base_fare = (float)$base_fare;
}
$return_base_fare = 0;
if ($return_flight && $return_flight_id) {
    $return_base_fare = $flightModel->getPriceForFareClass($return_flight_id, $travel_class);
    if ($return_base_fare === null) {
        $return_base_fare = (float)($return_flight['price'] ?? $base_fare);
    } else {
        $return_base_fare = (float)$return_base_fare;
    }
}
$infant_lap_base_out = $base_fare * 0.30;
$infant_lap_base_return_val = $return_flight ? ($return_base_fare * 0.30) : 0;
$base_price_per_seated = $base_fare + $return_base_fare;
$base_price_per_infant_lap = $infant_lap_base_out + $infant_lap_base_return_val;
$pwd_disc_per_seated = $base_price_per_seated * 0.20 * 1.12;
$pwd_disc_per_infant_lap = $base_price_per_infant_lap * 0.20 * 1.12;
$pwd_discount_total = 0;
foreach ($passenger_types as $idx => $type) {
    if (isset($passenger_pwd[$idx]) && ($passenger_pwd[$idx] == '1' || $passenger_pwd[$idx] === 1)) {
        $t = strtolower(trim($type ?? ''));
        $is_lap = (strpos($t, 'infant on lap') !== false || $t === 'infant');
        $pwd_discount_total += $is_lap ? $pwd_disc_per_infant_lap : $pwd_disc_per_seated;
    }
}
if ($pwd_discount_total > 0) {
    $passenger_info .= ' | PWD discount (20% off base): ₱' . number_format($pwd_discount_total, 2);
}

// Add return flight ID to remarks if round trip
if ($return_flight_id) {
    $passenger_info .= " | Return flight ID: {$return_flight_id}";
}

// Create booking(s)
$bookingModel = new BookingItem();
$outbound_booking_id = null;
$return_booking_id = null;

// Create outbound booking (status will be set to confirmed by BookingConfirmationHelper)
// Keep booking_type as 'flight' even for round trips (PDF will include return flight from remarks)
$bookingModel->booking_type = 'flight';
$bookingModel->booking_date = date('Y-m-d H:i:s');
$bookingModel->status = 'pending'; // Will be confirmed after processing
$bookingModel->student_id = $student_id;
$bookingModel->flight_id = $flight_id;
$bookingModel->hotel_id = null;
$bookingModel->car_id = null;
$bookingModel->grade = null;
$bookingModel->remarks = $passenger_info;
$bookingModel->graded_by = null;

if ($bookingModel->create()) {
    // Get the booking ID that was just created (set by lastInsertId in create method)
    $outbound_booking_id = $bookingModel->booking_item_id;

    // Release seat holds for this session (seats are now permanently occupied)
    try {
        $flightSeat = new FlightSeat();
        $flightSeat->releaseHoldsForSession(session_id());
    } catch (Exception $e) {
        // non-fatal
    }

    // Mark selected outbound seats as occupied in FLIGHT_SEAT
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
    if (!empty($outbound_seat_numbers)) {
        try {
            $flightSeat = new FlightSeat();
            $flightSeat->markOccupied($flight_id, array_values($outbound_seat_numbers), array_values($outbound_infant_seat_numbers));
        } catch (Exception $e) {
            error_log('FlightSeat markOccupied outbound: ' . $e->getMessage());
        }
    }

    // Create return booking if round trip
    if ($return_flight_id) {
        $returnBookingModel = new BookingItem();
        $returnBookingModel->booking_type = 'flight';
        $returnBookingModel->booking_date = date('Y-m-d H:i:s');
        $returnBookingModel->status = 'pending'; // Will be confirmed after processing
        $returnBookingModel->student_id = $student_id;
        $returnBookingModel->flight_id = $return_flight_id;
        $returnBookingModel->hotel_id = null;
        $returnBookingModel->car_id = null;
        $returnBookingModel->grade = null;
        // Link return booking to outbound booking
        $returnBookingModel->remarks = 'Return flight - Round trip booking | Outbound booking ID: ' . $outbound_booking_id . ' | ' . $passenger_info;
        $returnBookingModel->graded_by = null;
        
        if ($returnBookingModel->create()) {
            $return_booking_id = $returnBookingModel->booking_item_id;

            // Mark selected return seats as occupied in FLIGHT_SEAT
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
            if (!empty($return_seat_numbers) && $return_flight_id) {
                try {
                    $flightSeat = new FlightSeat();
                    $flightSeat->markOccupied($return_flight_id, array_values($return_seat_numbers), array_values($return_infant_seat_numbers));
                } catch (Exception $e) {
                    error_log('FlightSeat markOccupied return: ' . $e->getMessage());
                }
            }

            // Update outbound booking remarks to include return booking ID for bidirectional linking
            $updateRemarks = $passenger_info . " | Return booking ID: {$return_booking_id}";
            $bi = bc_reserva_ident('booking_item');
            $updateQuery = "UPDATE {$bi} SET remarks = :remarks WHERE booking_item_id = :booking_id";
            $database = new Database();
            $conn = $database->getConnection();
            $stmt = $conn->prepare($updateQuery);
            $stmt->bindParam(':remarks', $updateRemarks);
            $stmt->bindParam(':booking_id', $outbound_booking_id, PDO::PARAM_INT);
            $stmt->execute();
        }
    }
    
    // Only send email/PDF when contact details are complete (required for notifications)
    $contactComplete = (trim($contact_first_name) !== '' && trim($contact_last_name) !== '' && trim($contact_email) !== '' && trim($contact_phone) !== '');
    
    if (!$contactComplete) {
        // Confirm booking without sending email/PDF/SMS
        $noNotifyResult = BookingConfirmationHelper::confirmBookingWithoutNotification($outbound_booking_id);
        if ($noNotifyResult['success'] && $return_flight_id && isset($return_booking_id) && !empty($return_booking_id)) {
            $sharedRef = $noNotifyResult['booking_reference'];
            $database = new Database();
            $conn = $database->getConnection();
            $bi = bc_reserva_ident('booking_item');
            $updateQuery = "UPDATE {$bi} SET status = 'confirmed', booking_reference = :br, updated_at = NOW() WHERE booking_item_id = :bid";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bindParam(':br', $sharedRef);
            $stmt->bindParam(':bid', $return_booking_id, PDO::PARAM_INT);
            $stmt->execute();
            BookingConfirmationHelper::persistBookingSnapshot($return_booking_id, $conn);
            $eticketModel = new ETicket();
            $eticketModel->qr_code = $sharedRef;
            $eticketModel->issued_date = date('Y-m-d H:i:s');
            $eticketModel->booking_item_id = $return_booking_id;
            $eticketModel->create();
        }
        if (isStudentSessionExpired()) {
            deactivateStudentAndRedirect();
        }
        if ($outbound_booking_id) {
            header('Location: ticket.php?booking_id=' . $outbound_booking_id);
        } else {
            header('Location: bookings.php?booking_success=1');
        }
        exit();
    }
    
    // Process booking confirmation (generate PDF, send email, send SMS)
    $contactInfo = BookingConfirmationHelper::extractContactInfo($passenger_info);
    $passengerName = BookingConfirmationHelper::extractPassengerName($passenger_info, 'flight');
    
    // PRIORITIZE: Use contact email from form FIRST (this is what user filled in)
    $email = !empty($contact_email) ? trim($contact_email) : '';
    // If form email is empty, try to extract from remarks
    if (empty($email) && !empty($contactInfo['email'])) {
        $email = trim($contactInfo['email']);
    }
    // Fallback to student email if still empty
    if (empty($email)) {
        $userModel = new \User();
        $student = $userModel->readOne($student_id);
        if (!empty($student['email'])) {
            $email = $student['email'];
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
        $userModel = new \User();
        $student = $userModel->readOne($student_id);
        if (!empty($student['mobile_number'])) {
            $mobileNumber = $student['mobile_number'];
        }
    }
    
    // Use contact name if available, otherwise use student name
    if (empty($passengerName)) {
        $userModel = new \User();
        $student = $userModel->readOne($student_id);
        $passengerName = $student['name'] ?? 'Passenger';
    }
    
    // Process confirmation
    $confirmationResult = BookingConfirmationHelper::processConfirmation(
        $outbound_booking_id,
        $email,
        $mobileNumber,
        $passengerName
    );
    
    // Log any errors
    if (!$confirmationResult['success']) {
        error_log('Booking confirmation errors: ' . implode(', ', $confirmationResult['errors']));
    }
    
    // For round trips: Don't send separate email/PDF for return booking
    // The return flight is included in the outbound booking's PDF (single email with both flights)
    // Just confirm the return booking status without sending email
    if ($return_flight_id && isset($return_booking_id) && !empty($return_booking_id)) {
        // Get the booking reference from outbound booking (use same reference for both)
        $outboundBooking = $bookingModel->readOne($outbound_booking_id);
        $sharedBookingReference = $outboundBooking['booking_reference'] ?? BookingConfirmationHelper::generateBookingReference();
        
        // Update return booking status to confirmed (without sending email/PDF)
        $bi = bc_reserva_ident('booking_item');
        $updateQuery = "UPDATE {$bi} 
                       SET status = 'confirmed',
                           booking_reference = :booking_reference,
                           updated_at = NOW()
                       WHERE booking_item_id = :booking_item_id";
        $database = new Database();
        $conn = $database->getConnection();
        $stmt = $conn->prepare($updateQuery);
        $stmt->bindParam(':booking_reference', $sharedBookingReference);
        $stmt->bindParam(':booking_item_id', $return_booking_id, PDO::PARAM_INT);
        $stmt->execute();
        BookingConfirmationHelper::persistBookingSnapshot($return_booking_id, $conn);

        // Create E-Ticket record for return booking (use same QR code as outbound for single PDF)
        $eticketModel = new ETicket();
        $eticketModel->qr_code = $sharedBookingReference; // Use same QR/reference as outbound
        $eticketModel->issued_date = date('Y-m-d H:i:s');
        $eticketModel->booking_item_id = $return_booking_id;
        $eticketModel->create();
    }
    
    // If student session timer has expired, deactivate account and redirect (one-time login until admin reactivates)
    if (isStudentSessionExpired()) {
        deactivateStudentAndRedirect();
    }
    // Redirect to ticket page with the booking ID
    if ($outbound_booking_id) {
        header('Location: ticket.php?booking_id=' . $outbound_booking_id);
    } else {
        // Fallback to bookings page if we couldn't get the booking ID
        header('Location: bookings.php?booking_success=1');
    }
    exit();
} else {
    header('Location: flight_trip_summary.php?error=Booking failed');
    exit();
}

