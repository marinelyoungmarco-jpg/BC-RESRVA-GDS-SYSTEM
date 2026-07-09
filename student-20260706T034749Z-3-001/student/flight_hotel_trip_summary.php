<?php
/**
 * Flight + Hotel Package Trip Summary - Review Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 5: Trip Summary (Review all services)
 * Displays all flight + hotel package booking details for review before final confirmation.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Flight + Hotel Package Trip Summary - Review Your Booking';

require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/Hotel.php';

$flightModel = new Flight();
$hotelModel = new Hotel();

// Get booking parameters from POST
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
$check_in = isset($_POST['check_in']) ? $_POST['check_in'] : '';
$check_out = isset($_POST['check_out']) ? $_POST['check_out'] : '';
$adults = isset($_POST['adults']) ? (int)$_POST['adults'] : 1;
$rooms = isset($_POST['rooms']) ? (int)$_POST['rooms'] : 1;

// Get passenger quantities and travel class
// These come from the initial search forms and determine flight pricing
// IMPORTANT: These quantities determine how many passengers the flight booking is for
// Flight passenger count is separate from hotel guest count ($adults)
$adult_qty = 0;
$child_qty = 0;
$infant_qty = 0;
$infant_lap_qty = 0;
$infant_seat_qty = 0;

// Try to get from POST first (from checkout page)
if (isset($_POST['adult_qty']) && $_POST['adult_qty'] !== '' && $_POST['adult_qty'] !== '0') {
    $adult_qty = (int)$_POST['adult_qty'];
}
if (isset($_POST['child_qty']) && $_POST['child_qty'] !== '' && $_POST['child_qty'] !== '0') {
    $child_qty = (int)$_POST['child_qty'];
}
if (isset($_POST['infant_qty']) && $_POST['infant_qty'] !== '' && $_POST['infant_qty'] !== '0') {
    $infant_qty = (int)$_POST['infant_qty'];
}
if (isset($_POST['infant_lap_qty']) && $_POST['infant_lap_qty'] !== '' && $_POST['infant_lap_qty'] !== '0') {
    $infant_lap_qty = (int)$_POST['infant_lap_qty'];
}
if (isset($_POST['infant_seat_qty']) && $_POST['infant_seat_qty'] !== '' && $_POST['infant_seat_qty'] !== '0') {
    $infant_seat_qty = (int)$_POST['infant_seat_qty'];
}
// If infant_qty set but lap/seat not, default all to lap
if ($infant_qty > 0 && $infant_lap_qty === 0 && $infant_seat_qty === 0) {
    $infant_lap_qty = $infant_qty;
}

$travel_class = isset($_POST['travel_class']) ? trim($_POST['travel_class']) : 'Economy';

// Get passenger information (new format with arrays)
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
$passenger_pwd_ids = isset($_POST['passenger_pwd_id']) && is_array($_POST['passenger_pwd_id']) ? $_POST['passenger_pwd_id'] : [];

// Build passenger list
$passenger_list = [];
if (!empty($passenger_first_names)) {
    for ($i = 0; $i < count($passenger_first_names); $i++) {
        $passenger_list[] = [
            'title' => isset($passenger_titles[$i]) ? $passenger_titles[$i] : '',
            'gender' => '',
            'first_name' => isset($passenger_first_names[$i]) ? $passenger_first_names[$i] : '',
            'middle_name' => isset($passenger_middle_names[$i]) ? $passenger_middle_names[$i] : '',
            'last_name' => isset($passenger_last_names[$i]) ? $passenger_last_names[$i] : '',
            'type' => isset($passenger_types[$i]) ? $passenger_types[$i] : 'Adult',
            'birth_day' => isset($passenger_birth_days[$i]) ? $passenger_birth_days[$i] : '',
            'birth_month' => isset($passenger_birth_months[$i]) ? $passenger_birth_months[$i] : '',
            'birth_year' => isset($passenger_birth_years[$i]) ? $passenger_birth_years[$i] : '',
            'nationality' => isset($passenger_nationalities[$i]) ? $passenger_nationalities[$i] : '',
            'passport_number' => isset($passenger_passport_numbers[$i]) ? $passenger_passport_numbers[$i] : '',
            'passport_expiry' => isset($passenger_passport_expiries[$i]) ? $passenger_passport_expiries[$i] : '',
            'seat' => isset($passenger_seats[$i]) ? trim($passenger_seats[$i]) : '',
            'seat_type' => isset($passenger_seat_types[$i]) ? trim($passenger_seat_types[$i]) : '',
            'seat_price' => isset($passenger_seat_prices[$i]) ? (float)$passenger_seat_prices[$i] : 0,
            'seat_return' => isset($passenger_seats_return[$i]) ? trim($passenger_seats_return[$i]) : '',
            'seat_type_return' => isset($passenger_seat_types_return[$i]) ? trim($passenger_seat_types_return[$i]) : '',
            'seat_price_return' => isset($passenger_seat_prices_return[$i]) ? (float)$passenger_seat_prices_return[$i] : 0,
            'pwd' => isset($passenger_pwd[$i]) && ($passenger_pwd[$i] == '1' || $passenger_pwd[$i] === 1),
            'pwd_id' => isset($passenger_pwd_ids[$i]) ? trim($passenger_pwd_ids[$i]) : ''
        ];
    }
} else {
    // Fallback to old format
    $traveler_first_name = isset($_POST['traveler_first_name']) ? trim($_POST['traveler_first_name']) : '';
    $traveler_last_name = isset($_POST['traveler_last_name']) ? trim($_POST['traveler_last_name']) : '';
    $traveler_birth_date = isset($_POST['traveler_birth_date']) ? $_POST['traveler_birth_date'] : '';
    if ($traveler_first_name) {
        $passenger_list[] = [
            'title' => '',
            'first_name' => $traveler_first_name,
            'middle_name' => '',
            'last_name' => $traveler_last_name,
            'type' => 'Adult',
            'birth_date' => $traveler_birth_date,
            'nationality' => '',
            'passport_number' => '',
            'passport_expiry' => '',
            'seat' => '',
            'seat_type' => '',
            'seat_price' => 0,
            'seat_return' => '',
            'seat_type_return' => '',
            'seat_price_return' => 0,
            'pwd' => false,
            'pwd_id' => ''
        ];
    }
}

// Count passenger types from the passenger list (this is the actual data user filled in)
// This ensures we use the correct passenger count even if quantities weren't passed correctly
if (count($passenger_list) > 0) {
    $list_adult_count = 0;
    $list_child_count = 0;
    $list_infant_count = 0;
    $list_infant_lap = 0;
    $list_infant_seat = 0;
    
    foreach ($passenger_list as $p) {
        $type = strtolower($p['type'] ?? 'adult');
        if (strpos($type, 'child') !== false) {
            $list_child_count++;
        } elseif (strpos($type, 'infant on lap') !== false || $type === 'infant on lap') {
            $list_infant_count++;
            $list_infant_lap++;
        } elseif (strpos($type, 'infant on seat') !== false || $type === 'infant on seat') {
            $list_infant_count++;
            $list_infant_seat++;
        } elseif (strpos($type, 'infant') !== false) {
            $list_infant_count++;
            $list_infant_lap++; // default to lap when type is just "infant"
        } else {
            $list_adult_count++;
        }
    }
    
    // If quantities from POST don't match the list, use the list count (it's more accurate)
    $list_total = $list_adult_count + $list_child_count + $list_infant_count;
    $post_total = $adult_qty + $child_qty + $infant_qty;
    
    if ($list_total > 0 && ($post_total == 0 || $list_total != $post_total)) {
        // Save POST values for logging
        $post_adult_qty = $adult_qty;
        $post_child_qty = $child_qty;
        $post_infant_qty = $infant_qty;
        
        // Use the list counts - they reflect what the user actually filled in
        $adult_qty = $list_adult_count;
        $child_qty = $list_child_count;
        $infant_qty = $list_infant_count;
        $infant_lap_qty = $list_infant_lap;
        $infant_seat_qty = $list_infant_seat;
        error_log('Flight+Hotel Trip Summary: Using passenger quantities from list - Adults: ' . $adult_qty . ', Children: ' . $child_qty . ', Infants: ' . $infant_qty . ' (POST had: Adults: ' . $post_adult_qty . ', Children: ' . $post_child_qty . ', Infants: ' . $post_infant_qty . ')');
    } elseif ($list_infant_count > 0 && ($infant_lap_qty + $infant_seat_qty) == 0) {
        $infant_lap_qty = $list_infant_lap;
        $infant_seat_qty = $list_infant_seat;
    }
}

// Ensure we have at least 1 adult (after counting from list if needed)
if ($adult_qty <= 0) {
    $adult_qty = 1;
    error_log('Flight+Hotel Trip Summary: adult_qty was 0, set to 1');
}

// Debug: Always log passenger quantities for troubleshooting
error_log('Flight+Hotel Trip Summary - adult_qty: ' . $adult_qty . ', child_qty: ' . $child_qty . ', infant_qty: ' . $infant_qty . ', total: ' . ($adult_qty + $child_qty + $infant_qty) . ', POST adult_qty: ' . (isset($_POST['adult_qty']) ? $_POST['adult_qty'] : 'not set') . ', passenger_list_count: ' . count($passenger_list));

// Contact information
$contact_first_name = isset($_POST['contact_first_name']) ? trim($_POST['contact_first_name']) : '';
$contact_last_name = isset($_POST['contact_last_name']) ? trim($_POST['contact_last_name']) : '';
$contact_email = isset($_POST['contact_email']) ? trim($_POST['contact_email']) : '';
$contact_country_code = isset($_POST['contact_country_code']) ? trim($_POST['contact_country_code']) : '';
$contact_phone = isset($_POST['contact_phone']) ? trim($_POST['contact_phone']) : '';
$contact_country = isset($_POST['contact_country']) ? trim($_POST['contact_country']) : '';
$notification_method = isset($_POST['notification_method']) ? trim($_POST['notification_method']) : 'both';

// Validate required selections
if (!$selected_flight_id || !$selected_hotel_id) {
    header('Location: flight_hotel_results.php?error=Please select flight and hotel');
    exit();
}

// Get service details
$flight = $flightModel->readOne($selected_flight_id);
$return_flight = null;
if (!empty($selected_return_flight_id)) {
    $return_flight = $flightModel->readOne($selected_return_flight_id);
}
$hotel = $hotelModel->readOne($selected_hotel_id);

if (!$flight || !$hotel) {
    header('Location: flight_hotel_results.php?error=Selected service not found');
    exit();
}

// Hotel room selection (after hotel is fetched)
$selected_hotel_room_type = isset($_POST['selected_hotel_room_type']) ? trim($_POST['selected_hotel_room_type']) : 'Deluxe Room';
$selected_hotel_room_price = isset($_POST['selected_hotel_room_price']) ? (float)$_POST['selected_hotel_room_price'] : ($hotel['price'] ?? 0);
$room_bed_preference = isset($_POST['room_bed_preference']) ? trim($_POST['room_bed_preference']) : '';
$hotel_guest_first_name = isset($_POST['hotel_guest_first_name']) ? trim($_POST['hotel_guest_first_name']) : '';
$hotel_guest_last_name = isset($_POST['hotel_guest_last_name']) ? trim($_POST['hotel_guest_last_name']) : '';

// Calculate prices (matching checkout: use cabin fare when FLIGHT_FARE exists)
$flight_price = $flightModel->getPriceForFareClass($selected_flight_id, $travel_class);
if ($flight_price === null) {
    $flight_price = (float)($flight['price'] ?? 12589.57);
} else {
    $flight_price = (float)$flight_price;
}
$is_round_trip = $return_flight !== null && $selected_return_flight_id;
$return_flight_price = 0;
if ($is_round_trip && $selected_return_flight_id) {
    $return_flight_price = $flightModel->getPriceForFareClass($selected_return_flight_id, $travel_class);
    if ($return_flight_price === null) {
        $return_flight_price = (float)($return_flight['price'] ?? 0);
    } else {
        $return_flight_price = (float)$return_flight_price;
    }
}

// Tax and fees: 12% of price per person (scales when passenger count increases)
$flight_taxes = $flight_price * 0.12; // 12% per passenger (outbound)
$return_flight_taxes = $is_round_trip ? ($return_flight_price * 0.12) : 0; // 12% per passenger (return)

// Calculate price per passenger
$flight_price_per_passenger = $flight_price + $flight_taxes;
$return_flight_price_per_passenger = $is_round_trip ? ($return_flight_price + $return_flight_taxes) : 0;

// Count total passengers (ALWAYS use passenger quantities from search forms - this is the source of truth)
// The passenger quantities come from the initial search page and should match the flight booking
$total_passengers = $adult_qty + $child_qty + $infant_qty;

// Build passenger list AFTER we have quantities
// The passenger list is built from form data, but flight pricing uses quantities
$passenger_list_count = count($passenger_list);

// If passenger list doesn't match quantities, we need to ensure quantities are correct
// Count actual passenger types from the list to validate
if ($passenger_list_count > 0) {
    $list_adult_count = 0;
    $list_child_count = 0;
    $list_infant_count = 0;
    foreach ($passenger_list as $p) {
        $type = strtolower($p['type'] ?? 'adult');
        if (strpos($type, 'child') !== false) {
            $list_child_count++;
        } elseif (strpos($type, 'infant') !== false) {
            $list_infant_count++;
        } else {
            $list_adult_count++;
        }
    }
    
    // If quantities don't match list, trust quantities (they come from search forms)
    if ($total_passengers != $passenger_list_count) {
        error_log('Flight+Hotel Trip Summary: Passenger count mismatch - Quantities: ' . $total_passengers . ' (Adults: ' . $adult_qty . ', Children: ' . $child_qty . ', Infants: ' . $infant_qty . '), List count: ' . $passenger_list_count . ' (Adults: ' . $list_adult_count . ', Children: ' . $list_child_count . ', Infants: ' . $list_infant_count . ')');
    }
}

// Ensure total_passengers is never 0
if ($total_passengers == 0) {
    // Last resort: use list count or default to 1
    $total_passengers = $passenger_list_count > 0 ? $passenger_list_count : 1;
    error_log('Flight+Hotel Trip Summary: total_passengers was 0, set to: ' . $total_passengers);
}

// Infant on lap: 30% of adult base fare + 12% tax
$infant_lap_base_outbound = $flight_price * 0.30;
$infant_lap_base_return = $is_round_trip ? ($return_flight_price * 0.30) : 0;
$infant_lap_price_outbound = $infant_lap_base_outbound * 1.12;
$infant_lap_price_return = $is_round_trip ? ($infant_lap_base_return * 1.12) : 0;
$seated_count = $adult_qty + $child_qty + $infant_seat_qty;

// Total flight price: seated × full fare + infant on lap × (30% base + 12% tax) + seat fees
$flight_total = $is_round_trip
    ? ($flight_price_per_passenger + $return_flight_price_per_passenger) * $seated_count
      + ($infant_lap_price_outbound + $infant_lap_price_return) * $infant_lap_qty
    : $flight_price_per_passenger * $seated_count + $infant_lap_price_outbound * $infant_lap_qty;

// Add seat fees to flight total (outbound + return for round trip)
$total_seat_fees = 0;
foreach ($passenger_list as $p) {
    $total_seat_fees += isset($p['seat_price']) ? (float)$p['seat_price'] : 0;
    $total_seat_fees += isset($p['seat_price_return']) ? (float)$p['seat_price_return'] : 0;
}
$flight_total += $total_seat_fees;

// Checked bag add-on (outbound + return)
$checked_bag_add_kg = isset($_POST['checked_bag_add_kg']) ? trim($_POST['checked_bag_add_kg']) : '';
$checked_bag_add_price = isset($_POST['checked_bag_add_price']) ? (float)$_POST['checked_bag_add_price'] : 0;
$checked_bag_return_kg = isset($_POST['checked_bag_return_kg']) ? trim($_POST['checked_bag_return_kg']) : '';
$checked_bag_return_price = isset($_POST['checked_bag_return_price']) ? (float)$_POST['checked_bag_return_price'] : 0;
$flight_total += $checked_bag_add_price + $checked_bag_return_price;

// PWD 20% discount: subtract from flight total
$base_price_per_seated = $flight_price + ($is_round_trip ? $return_flight_price : 0);
$base_price_per_infant_lap = $infant_lap_base_outbound + ($is_round_trip ? $infant_lap_base_return : 0);
$pwd_discount_per_seated = $base_price_per_seated * 0.20 * 1.12;
$pwd_discount_per_infant_lap = $base_price_per_infant_lap * 0.20 * 1.12;
$pwd_discount_total = 0;
foreach ($passenger_list as $p) {
    if (!empty($p['pwd'])) {
        $t = strtolower($p['type'] ?? '');
        $is_lap = (strpos($t, 'infant on lap') !== false || $t === 'infant');
        $pwd_discount_total += $is_lap ? $pwd_discount_per_infant_lap : $pwd_discount_per_seated;
    }
}
$flight_total -= $pwd_discount_total;

// Build outbound and return seats strings for display (non-infant passengers)
$outbound_seats = [];
$return_seats = [];
foreach ($passenger_list as $p) {
    if (stripos($p['type'] ?? '', 'infant') === false && !empty($p['seat'])) {
        $label = !empty($p['seat_type']) ? str_replace('_', ' ', ucfirst(strtolower($p['seat_type']))) : '';
        $outbound_seats[] = $p['seat'] . ($label ? ' (' . $label . ')' : '');
    }
    if (stripos($p['type'] ?? '', 'infant') === false && !empty($p['seat_return'])) {
        $label = !empty($p['seat_type_return']) ? str_replace('_', ' ', ucfirst(strtolower($p['seat_type_return']))) : '';
        $return_seats[] = $p['seat_return'] . ($label ? ' (' . $label . ')' : '');
    }
}

$hotel_nights = max(1, (int)((strtotime($check_out) - strtotime($check_in)) / 86400));
$hotel_base = $selected_hotel_room_price * $hotel_nights * $rooms;
$hotel_taxes = $hotel_base * 0.12; // 12% tax and fees
$hotel_total = $hotel_base + $hotel_taxes;

// Helper functions
function calculateDuration($departure_date, $arrival_date) {
    if (!$arrival_date) {
        return ['hours' => 1, 'minutes' => 0];
    }
    $departure = new DateTime($departure_date);
    $arrival = new DateTime($arrival_date);
    $diff = $departure->diff($arrival);
    $hours = $diff->h + ($diff->days * 24);
    $minutes = $diff->i;
    return ['hours' => $hours, 'minutes' => $minutes];
}

function extractAirportCode($location) {
    if (preg_match('/\(([A-Z]{3})\)/', $location, $matches)) {
        return $matches[1];
    }
    $words = explode(' ', $location);
    if (count($words) >= 2) {
        return strtoupper(substr($words[0], 0, 2) . substr($words[1], 0, 1));
    }
    return strtoupper(substr($location, 0, 3));
}

function extractCityName($location) {
    return preg_replace('/\s*\([^)]+\)\s*/', '', $location);
}

function formatTicketDate($date) {
    return [
        'day_name' => strtoupper(date('l', strtotime($date))),
        'date' => strtoupper(date('F d', strtotime($date))),
        'time' => date('H:i', strtotime($date)),
        'date_short' => date('M d, Y', strtotime($date))
    ];
}

$flight_duration = calculateDuration($flight['departure_date'], $flight['arrival_date'] ?? null);
$return_flight_duration = $return_flight ? calculateDuration($return_flight['departure_date'], $return_flight['arrival_date'] ?? null) : null;

$flightDeparture = formatTicketDate($flight['departure_date']);
$flightArrival = $flight['arrival_date'] ? formatTicketDate($flight['arrival_date']) : null;
if (!$flightArrival) {
    $duration = calculateDuration($flight['departure_date'], null);
    $arrivalTimestamp = strtotime($flight['departure_date'] . ' +' . $duration['hours'] . ' hours +' . $duration['minutes'] . ' minutes');
    $flightArrival = formatTicketDate(date('Y-m-d H:i:s', $arrivalTimestamp));
}

if ($return_flight) {
    $returnDeparture = formatTicketDate($return_flight['departure_date']);
    $returnArrival = $return_flight['arrival_date'] ? formatTicketDate($return_flight['arrival_date']) : null;
    if (!$returnArrival) {
        $duration = calculateDuration($return_flight['departure_date'], null);
        $arrivalTimestamp = strtotime($return_flight['departure_date'] . ' +' . $duration['hours'] . ' hours +' . $duration['minutes'] . ' minutes');
        $returnArrival = formatTicketDate(date('Y-m-d H:i:s', $arrivalTimestamp));
    }
}

$package_total = $flight_total + $hotel_total;

require_once __DIR__ . '/includes/student_header.php';
?>

<style>
@media print {
    .no-print {
        display: none !important;
    }
}
</style>

<div class="max-w-6xl mx-auto px-4 py-6">
    <!-- Progress Bar -->
    <div class="mb-8">
        <div class="flex items-center justify-center mb-4">
            <div class="flex items-center space-x-2">
                <!-- Step 1-3: Completed -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Select Package</span>
                </div>
                <div class="w-12 h-1 bg-green-500"></div>
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Search</span>
                </div>
                <div class="w-12 h-1 bg-green-500"></div>
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Results</span>
                </div>
                <div class="w-12 h-1 bg-green-500"></div>
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Booking Details</span>
                </div>
                <div class="w-12 h-1 bg-indigo-600"></div>
                
                <!-- Step 5: Trip Summary -->
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                        5
                    </div>
                    <span class="ml-2 font-medium text-indigo-600">Trip Summary</span>
                </div>
                <div class="w-12 h-1 bg-gray-300"></div>
                
                <!-- Step 6: Confirm Booking -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                        6
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Confirm Booking</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Header with Copy/Print -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-2">
                <span class="text-2xl">📄</span>
                <h1 class="text-2xl font-bold text-gray-800">Summary</h1>
            </div>
            <div class="flex items-center space-x-3 no-print">
                <button onclick="copySummary()" class="px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50 text-sm font-medium text-gray-700 flex items-center space-x-1">
                    <span>Copy</span>
                    <span>▼</span>
                </button>
                <button onclick="window.print()" class="px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50 text-sm font-medium text-gray-700">
                    Print
                </button>
            </div>
        </div>

        <!-- Package Summary Content -->
        <div id="summaryContent" class="space-y-6">
            <!-- Flight Section -->
            <div>
                <p class="text-lg font-bold text-gray-800 mb-2"><?php echo $flightDeparture['day_name'] . ', ' . strtoupper($flightDeparture['date']); ?></p>
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                        <span class="text-white text-sm">✈️</span>
                    </div>
                    <div>
                        <p class="font-bold text-gray-800"><?php echo strtoupper(extractCityName($flight['origin'])); ?> TO <?php echo strtoupper(extractCityName($flight['destination'])); ?></p>
                        <p class="text-sm text-gray-600"><?php echo $flightDeparture['day_name'] . ', ' . strtoupper($flightDeparture['date']); ?></p>
                    </div>
                </div>
                
                <!-- Airline and Status (single image per airline) -->
                <?php
                $out_sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($flight['airline'] ?? ''));
                $out_airline_img = __DIR__ . '/../storage/airlines/airline_' . $out_sanitized . '.jpg';
                $out_airline_url = file_exists($out_airline_img) ? '../storage/airlines/airline_' . $out_sanitized . '.jpg' : null;
                ?>
                <div class="border-t border-gray-200 pt-4 flex items-center gap-3">
                    <?php if ($out_airline_url): ?>
                        <img src="<?php echo htmlspecialchars($out_airline_url); ?>" alt="<?php echo htmlspecialchars($flight['airline']); ?>" class="w-10 h-10 object-contain flex-shrink-0">
                    <?php endif; ?>
                    <div>
                        <p class="font-bold text-gray-800 mb-2">
                            <?php echo htmlspecialchars($flight['airline']); ?>, FL<?php echo str_pad($flight['flight_id'], 4, '0', STR_PAD_LEFT); ?>
                        </p>
                        <p class="text-sm text-gray-700">
                            <span class="font-semibold text-green-600">CONFIRMED</span>
                        </p>
                    </div>
                </div>

                <!-- Departure and Arrival -->
                <div class="grid grid-cols-2 gap-6 border-t border-gray-200 pt-4">
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-1">DEPARTURE</p>
                        <p class="text-sm font-bold text-gray-800">
                            <?php echo extractAirportCode($flight['origin']); ?> - <?php echo strtoupper(extractCityName($flight['origin'])); ?>, PHILIPPINES
                        </p>
                        <p class="text-sm font-bold text-gray-800 mt-1">
                            <?php echo strtoupper(date('M d', strtotime($flight['departure_date']))); ?>, <?php echo $flightDeparture['time']; ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-1">ARRIVAL</p>
                        <p class="text-sm font-bold text-gray-800">
                            <?php echo extractAirportCode($flight['destination']); ?> - <?php echo strtoupper(extractCityName($flight['destination'])); ?>, PHILIPPINES
                        </p>
                        <p class="text-sm font-bold text-gray-800 mt-1">
                            <?php echo strtoupper(date('M d', strtotime($flight['arrival_date'] ?? $flight['departure_date']))); ?>, <?php echo $flightArrival['time']; ?>
                        </p>
                    </div>
                </div>

                <!-- Flight Details Grid -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 border-t border-gray-200 pt-4 text-sm">
                    <div>
                        <p class="text-gray-600 mb-1">Cabin</p>
                        <p class="font-semibold text-gray-800">Economy</p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Seat(s)</p>
                        <p class="font-semibold text-gray-800"><?php echo !empty($outbound_seats) ? htmlspecialchars(implode(', ', $outbound_seats)) : htmlspecialchars($flight['seat'] ?? 'N/A'); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Meal</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($flight['meal'] ?? 'Snack'); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Duration</p>
                        <p class="font-semibold text-gray-800">
                            <?php 
                            if ($flight_duration['minutes'] > 0) {
                                echo $flight_duration['hours'] . 'h ' . $flight_duration['minutes'] . 'min';
                            } else {
                                echo $flight_duration['hours'] . 'h';
                            }
                            ?>
                        </p>
                    </div>
                    <?php if (!empty($flight['aircraft'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Aircraft</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($flight['aircraft']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (isset($flight['stops']) && $flight['stops'] > 0): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Stops</p>
                        <p class="font-semibold text-gray-800"><?php echo $flight['stops']; ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($return_flight): ?>
                    <div class="mt-6 pt-6 border-t-4 border-gray-300">
                        <p class="text-lg font-bold text-gray-800 mb-2"><?php echo $returnDeparture['day_name'] . ', ' . strtoupper($returnDeparture['date']); ?></p>
                        <div class="flex items-center space-x-3 mb-4">
                            <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                                <span class="text-white text-sm">✈️</span>
                            </div>
                            <div>
                                <p class="font-bold text-gray-800"><?php echo strtoupper(extractCityName($return_flight['origin'])); ?> TO <?php echo strtoupper(extractCityName($return_flight['destination'])); ?></p>
                                <p class="text-sm text-gray-600"><?php echo $returnDeparture['day_name'] . ', ' . strtoupper($returnDeparture['date']); ?></p>
                            </div>
                        </div>
                        
                        <!-- Airline and Status (single image per airline) -->
                        <?php
                        $ret_sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($return_flight['airline'] ?? ''));
                        $ret_airline_img = __DIR__ . '/../storage/airlines/airline_' . $ret_sanitized . '.jpg';
                        $ret_airline_url = file_exists($ret_airline_img) ? '../storage/airlines/airline_' . $ret_sanitized . '.jpg' : null;
                        ?>
                        <div class="border-t border-gray-200 pt-4 flex items-center gap-3">
                            <?php if ($ret_airline_url): ?>
                                <img src="<?php echo htmlspecialchars($ret_airline_url); ?>" alt="<?php echo htmlspecialchars($return_flight['airline']); ?>" class="w-10 h-10 object-contain flex-shrink-0">
                            <?php endif; ?>
                            <div>
                                <p class="font-bold text-gray-800 mb-2">
                                    <?php echo htmlspecialchars($return_flight['airline']); ?>, FL<?php echo str_pad($return_flight['flight_id'], 4, '0', STR_PAD_LEFT); ?>
                                </p>
                                <p class="text-sm text-gray-700">
                                    <span class="font-semibold text-green-600">CONFIRMED</span>
                                </p>
                            </div>
                        </div>

                        <!-- Departure and Arrival -->
                        <div class="grid grid-cols-2 gap-6 border-t border-gray-200 pt-4">
                            <div>
                                <p class="text-xs font-semibold text-gray-600 mb-1">DEPARTURE</p>
                                <p class="text-sm font-bold text-gray-800">
                                    <?php echo extractAirportCode($return_flight['origin']); ?> - <?php echo strtoupper(extractCityName($return_flight['origin'])); ?>, PHILIPPINES
                                </p>
                                <p class="text-sm font-bold text-gray-800 mt-1">
                                    <?php echo strtoupper(date('M d', strtotime($return_flight['departure_date']))); ?>, <?php echo $returnDeparture['time']; ?>
                                </p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-gray-600 mb-1">ARRIVAL</p>
                                <p class="text-sm font-bold text-gray-800">
                                    <?php echo extractAirportCode($return_flight['destination']); ?> - <?php echo strtoupper(extractCityName($return_flight['destination'])); ?>, PHILIPPINES
                                </p>
                                <p class="text-sm font-bold text-gray-800 mt-1">
                                    <?php echo strtoupper(date('M d', strtotime($return_flight['arrival_date'] ?? $return_flight['departure_date']))); ?>, <?php echo $returnArrival['time']; ?>
                                </p>
                            </div>
                        </div>

                        <!-- Flight Details Grid -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 border-t border-gray-200 pt-4 text-sm">
                            <div>
                                <p class="text-gray-600 mb-1">Cabin</p>
                                <p class="font-semibold text-gray-800">Economy</p>
                            </div>
                            <div>
                                <p class="text-gray-600 mb-1">Seat(s)</p>
                                <p class="font-semibold text-gray-800"><?php echo !empty($return_seats) ? htmlspecialchars(implode(', ', $return_seats)) : htmlspecialchars($return_flight['seat'] ?? 'N/A'); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600 mb-1">Meal</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($return_flight['meal'] ?? 'Snack'); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600 mb-1">Duration</p>
                                <p class="font-semibold text-gray-800">
                                    <?php 
                                    if ($return_flight_duration['minutes'] > 0) {
                                        echo $return_flight_duration['hours'] . 'h ' . $return_flight_duration['minutes'] . 'min';
                                    } else {
                                        echo $return_flight_duration['hours'] . 'h';
                                    }
                                    ?>
                                </p>
                            </div>
                            <?php if (!empty($return_flight['aircraft'])): ?>
                            <div>
                                <p class="text-gray-600 mb-1">Aircraft</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($return_flight['aircraft']); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if (isset($return_flight['stops']) && $return_flight['stops'] > 0): ?>
                            <div>
                                <p class="text-gray-600 mb-1">Stops</p>
                                <p class="font-semibold text-gray-800"><?php echo $return_flight['stops']; ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Hotel Section -->
            <div class="border-t-4 border-gray-300 pt-6">
                <?php 
                $checkInDate = new DateTime($check_in);
                $checkOutDate = new DateTime($check_out);
                ?>
                <p class="text-lg font-bold text-gray-800 mb-2">
                    <?php echo strtoupper($checkInDate->format('l, F d')); ?> - <?php echo strtoupper($checkOutDate->format('l, F d')); ?>
                </p>
                <?php
                $hotel_image_path = __DIR__ . '/../storage/hotels/hotel_' . ($hotel['hotel_id'] ?? 0) . '.jpg';
                $hotel_image_url = file_exists($hotel_image_path) ? '../storage/hotels/hotel_' . ($hotel['hotel_id'] ?? 0) . '.jpg' : null;
                ?>
                <div class="flex items-center space-x-3 mb-4">
                    <?php if ($hotel_image_url): ?>
                        <img src="<?php echo htmlspecialchars($hotel_image_url); ?>" alt="<?php echo htmlspecialchars($hotel['hotel_name']); ?>" class="w-20 h-20 object-cover rounded-lg border border-gray-200 flex-shrink-0">
                    <?php else: ?>
                        <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center flex-shrink-0">
                            <span class="text-white text-sm">🏨</span>
                        </div>
                    <?php endif; ?>
                    <div>
                        <p class="text-xl font-bold text-gray-800 mb-1"><?php echo htmlspecialchars($hotel['hotel_name']); ?></p>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($hotel['location']); ?></p>
                        <p class="text-sm text-gray-700 mt-1"><span class="font-semibold text-green-600">CONFIRMED</span></p>
                    </div>
                </div>
                
                <?php if (!empty($hotel['address'])): ?>
                <div class="border-t border-gray-200 pt-4">
                    <p class="text-xs font-semibold text-gray-600 mb-1">ADDRESS</p>
                    <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($hotel['address']); ?></p>
                </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4 border-t border-gray-200 pt-4 text-sm mt-4">
                    <div>
                        <p class="text-gray-600 mb-1">Check In</p>
                        <p class="font-semibold text-gray-800"><?php echo date('l, F d', strtotime($check_in)); ?></p>
                        <p class="text-xs text-gray-500 mt-1">15:00 – 22:00</p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Check Out</p>
                        <p class="font-semibold text-gray-800"><?php echo date('l, F d', strtotime($check_out)); ?></p>
                        <p class="text-xs text-gray-500 mt-1">Before 11:00</p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Room Type</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($selected_hotel_room_type); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Room(s)</p>
                        <p class="font-semibold text-gray-800"><?php echo $rooms; ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Night(s)</p>
                        <p class="font-semibold text-gray-800"><?php echo $hotel_nights; ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Guest(s)</p>
                        <p class="font-semibold text-gray-800"><?php echo $adults; ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Rate per Night</p>
                        <p class="font-semibold text-gray-800">₱ <?php echo number_format($selected_hotel_room_price, 2); ?></p>
                    </div>
                    <?php if (!empty($hotel['phone'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Phone</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($hotel['phone']); ?></p>
                    </div>
                    <?php endif; ?>
                    <div>
                        <p class="text-gray-600 mb-1">Total</p>
                        <p class="font-semibold text-gray-800">₱ <?php echo number_format($hotel_total, 2); ?></p>
                    </div>
                </div>
            </div>

            <!-- Passenger Details -->
            <div class="border-t border-gray-200 pt-4">
                <p class="text-sm font-semibold text-gray-700 mb-3">Passenger Details</p>
                <div class="space-y-3">
                    <?php foreach ($passenger_list as $index => $passenger): ?>
                        <div class="border-b border-gray-200 pb-3 <?php echo $index === count($passenger_list) - 1 ? 'border-b-0 pb-0' : ''; ?>">
                            <p class="text-sm font-semibold text-gray-800">Passenger <?php echo $index + 1; ?> <?php echo !empty($passenger['type']) ? '(' . htmlspecialchars($passenger['type']) . ')' : ''; ?></p>
                            <p class="text-xs text-gray-600">Name: <?php echo htmlspecialchars((!empty($passenger['title']) ? $passenger['title'] . ' ' : '') . $passenger['first_name'] . ' ' . ($passenger['middle_name'] ? $passenger['middle_name'] . ' ' : '') . $passenger['last_name']); ?></p>
                            <?php if (!empty($passenger['birth_day']) && !empty($passenger['birth_month']) && !empty($passenger['birth_year'])): ?>
                                <p class="text-xs text-gray-600">DOB: <?php echo htmlspecialchars($passenger['birth_month'] . '/' . $passenger['birth_day'] . '/' . $passenger['birth_year']); ?></p>
                            <?php elseif (!empty($passenger['birth_date'])): ?>
                                <p class="text-xs text-gray-600">DOB: <?php echo date('M d, Y', strtotime($passenger['birth_date'])); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($passenger['nationality'])): ?>
                                <p class="text-xs text-gray-600">Nationality: <?php echo htmlspecialchars($passenger['nationality']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($passenger['gender'])): ?>
                                <p class="text-xs text-gray-600">Gender: <?php echo htmlspecialchars($passenger['gender']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($passenger['passport_number'])): ?>
                                <p class="text-xs text-gray-600">Passport: <?php echo htmlspecialchars($passenger['passport_number']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($passenger['passport_expiry'])): ?>
                                <p class="text-xs text-gray-600">Passport Expiry: <?php echo htmlspecialchars($passenger['passport_expiry']); ?></p>
                            <?php endif; ?>
                            <?php if (stripos($passenger['type'] ?? '', 'infant') === false && !empty($passenger['seat'])): ?>
                                <p class="text-xs text-gray-600">Seat: <?php echo htmlspecialchars($passenger['seat']); ?><?php if (!empty($passenger['seat_type'])): ?> (<?php echo htmlspecialchars(str_replace('_', ' ', ucfirst($passenger['seat_type']))); ?>)<?php endif; ?><?php if (!empty($passenger['seat_price'])): ?> — ₱ <?php echo number_format($passenger['seat_price'], 2); ?><?php endif; ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Contact Details -->
            <div class="border-t border-gray-200 pt-4">
                <p class="text-sm font-semibold text-gray-700 mb-3">Contact Information</p>
                <div class="grid grid-cols-2 gap-4 text-xs text-gray-600">
                    <?php if ($contact_first_name || $contact_last_name): ?>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($contact_first_name . ' ' . $contact_last_name); ?></p>
                    <?php endif; ?>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($contact_email); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($contact_country_code . ' ' . $contact_phone); ?></p>
                    <?php if ($contact_country): ?>
                        <p><strong>Country:</strong> <?php echo htmlspecialchars($contact_country); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Price Summary -->
            <div class="border-t border-gray-200 pt-4">
                <p class="text-sm font-semibold text-gray-700 mb-3">Price Summary</p>
                <div class="space-y-3 text-sm">
                    <?php
                    $full_base = $flight_price + ($is_round_trip ? $return_flight_price : 0);
                    $full_tax = $flight_taxes + ($is_round_trip ? $return_flight_taxes : 0);
                    $full_total_per = $flight_price_per_passenger + ($is_round_trip ? $return_flight_price_per_passenger : 0);
                    $infant_lap_base_per = $infant_lap_base_outbound + $infant_lap_base_return;
                    $infant_lap_tax_per = $infant_lap_base_per * 0.12;
                    ?>
                    <?php for ($i = 0; $i < $adult_qty; $i++): ?>
                    <div class="border border-gray-200 rounded-lg p-3">
                        <div class="flex justify-between items-center text-blue-600 font-semibold mb-2 text-xs">
                            <span>Adult <?php echo $i + 1; ?></span>
                            <span>₱ <?php echo number_format($full_total_per, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Base fare</span>
                            <span>₱ <?php echo number_format($full_base, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($full_tax, 2); ?></span>
                        </div>
                    </div>
                    <?php endfor; ?>
                    <?php for ($i = 0; $i < $child_qty; $i++): ?>
                    <div class="border border-gray-200 rounded-lg p-3">
                        <div class="flex justify-between items-center text-blue-600 font-semibold mb-2 text-xs">
                            <span>Child <?php echo $i + 1; ?></span>
                            <span>₱ <?php echo number_format($full_total_per, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Base fare</span>
                            <span>₱ <?php echo number_format($full_base, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($full_tax, 2); ?></span>
                        </div>
                    </div>
                    <?php endfor; ?>
                    <?php for ($i = 0; $i < $infant_seat_qty; $i++): ?>
                    <div class="border border-gray-200 rounded-lg p-3">
                        <div class="flex justify-between items-center text-blue-600 font-semibold mb-2 text-xs">
                            <span>Infant on seat <?php echo $i + 1; ?></span>
                            <span>₱ <?php echo number_format($full_total_per, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Base fare</span>
                            <span>₱ <?php echo number_format($full_base, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($full_tax, 2); ?></span>
                        </div>
                    </div>
                    <?php endfor; ?>
                    <?php for ($i = 0; $i < $infant_lap_qty; $i++): ?>
                    <div class="border border-gray-200 rounded-lg p-3">
                        <div class="flex justify-between items-center text-blue-600 font-semibold mb-2 text-xs">
                            <span>Infant on lap <?php echo $i + 1; ?></span>
                            <span>₱ <?php echo number_format($infant_lap_price_outbound + $infant_lap_price_return, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Service charge</span>
                            <span>₱ <?php echo number_format($infant_lap_base_per, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($infant_lap_tax_per, 2); ?></span>
                        </div>
                    </div>
                    <?php endfor; ?>
                    <?php if ($total_seat_fees > 0): ?>
                    <div class="flex justify-between text-gray-600 text-xs mb-2">
                        <span>Seat fees</span>
                        <span class="font-semibold">₱ <?php echo number_format($total_seat_fees, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($checked_bag_add_price > 0): ?>
                    <div class="flex justify-between text-gray-600 text-xs mb-2">
                        <span>Checked bags add-on (Outbound, <?php echo (int)$checked_bag_add_kg; ?> kg)</span>
                        <span class="font-semibold">₱ <?php echo number_format($checked_bag_add_price, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($checked_bag_return_price > 0): ?>
                    <div class="flex justify-between text-gray-600 text-xs mb-2">
                        <span>Checked bags add-on (Return, <?php echo (int)$checked_bag_return_kg; ?> kg)</span>
                        <span class="font-semibold">₱ <?php echo number_format($checked_bag_return_price, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($pwd_discount_total > 0): ?>
                    <div class="flex justify-between text-green-600 text-xs mb-2">
                        <span>PWD discount (20% off base)</span>
                        <span class="font-semibold">-₱ <?php echo number_format($pwd_discount_total, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="flex justify-between text-gray-700 font-semibold mb-3 text-xs">
                        <span>Total flight price</span>
                        <span>₱ <?php echo number_format($flight_total, 2); ?></span>
                    </div>
                    <div class="mb-3 pb-3 border-b border-gray-200">
                        <p class="font-semibold text-gray-700 mb-2 text-xs">Hotel</p>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span><?php echo htmlspecialchars($selected_hotel_room_type); ?> (<?php echo $hotel_nights; ?> night<?php echo $hotel_nights > 1 ? 's' : ''; ?>, <?php echo $rooms; ?> room<?php echo $rooms > 1 ? 's' : ''; ?>)</span>
                            <span>₱ <?php echo number_format($hotel_total, 2); ?></span>
                        </div>
                    </div>
                    <div class="flex justify-between text-gray-600 text-xs">
                        <span>Processing cost</span>
                        <span class="text-green-600 font-semibold">FREE</span>
                    </div>
                    <div class="border-t border-gray-300 pt-3 mt-3 flex justify-between">
                        <span class="font-bold text-gray-800">Total</span>
                        <span class="font-bold text-red-600 text-lg">₱ <?php echo number_format($package_total, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="mt-6 bg-white rounded-lg shadow-md p-6 no-print">
        <form method="POST" action="flight_hotel_confirm_booking.php" class="space-y-3" autocomplete="off">
            <!-- Pass all data through hidden fields -->
            <input type="hidden" name="checked_bag_add_kg" value="<?php echo htmlspecialchars($checked_bag_add_kg); ?>">
            <input type="hidden" name="checked_bag_add_price" value="<?php echo $checked_bag_add_price; ?>">
            <input type="hidden" name="checked_bag_return_kg" value="<?php echo htmlspecialchars($checked_bag_return_kg); ?>">
            <input type="hidden" name="checked_bag_return_price" value="<?php echo $checked_bag_return_price; ?>">
            <input type="hidden" name="selected_flight_id" value="<?php echo $selected_flight_id; ?>">
            <input type="hidden" name="selected_return_flight_id" value="<?php echo $selected_return_flight_id ?: ''; ?>">
            <input type="hidden" name="selected_hotel_id" value="<?php echo $selected_hotel_id; ?>">
            <input type="hidden" name="flight_origin" value="<?php echo htmlspecialchars($flight_origin); ?>">
            <input type="hidden" name="flight_destination" value="<?php echo htmlspecialchars($flight_destination); ?>">
            <input type="hidden" name="flight_date_from" value="<?php echo htmlspecialchars($flight_date_from); ?>">
            <input type="hidden" name="flight_date_to" value="<?php echo htmlspecialchars($flight_date_to); ?>">
            <input type="hidden" name="hotel_location" value="<?php echo htmlspecialchars($hotel_location); ?>">
            <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
            <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
            <input type="hidden" name="adults" value="<?php echo $adults; ?>">
            <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
            <?php foreach ($passenger_list as $index => $passenger): ?>
                <input type="hidden" name="passenger_title[]" value="<?php echo htmlspecialchars($passenger['title'] ?? ''); ?>">
                <input type="hidden" name="passenger_first_name[]" value="<?php echo htmlspecialchars($passenger['first_name']); ?>">
                <input type="hidden" name="passenger_middle_name[]" value="<?php echo htmlspecialchars($passenger['middle_name'] ?? ''); ?>">
                <input type="hidden" name="passenger_last_name[]" value="<?php echo htmlspecialchars($passenger['last_name']); ?>">
                <input type="hidden" name="passenger_type[]" value="<?php echo htmlspecialchars($passenger['type'] ?? 'Adult'); ?>">
                <input type="hidden" name="passenger_birth_day[]" value="<?php echo htmlspecialchars($passenger['birth_day'] ?? ''); ?>">
                <input type="hidden" name="passenger_birth_month[]" value="<?php echo htmlspecialchars($passenger['birth_month'] ?? ''); ?>">
                <input type="hidden" name="passenger_birth_year[]" value="<?php echo htmlspecialchars($passenger['birth_year'] ?? ''); ?>">
                <input type="hidden" name="passenger_nationality[]" value="<?php echo htmlspecialchars($passenger['nationality'] ?? ''); ?>">
                <input type="hidden" name="passenger_passport_number[]" value="<?php echo htmlspecialchars($passenger['passport_number'] ?? ''); ?>">
                <input type="hidden" name="passenger_passport_expiry[]" value="<?php echo htmlspecialchars($passenger['passport_expiry'] ?? ''); ?>">
                <input type="hidden" name="passenger_seat[]" value="<?php echo htmlspecialchars($passenger['seat'] ?? ''); ?>">
                <input type="hidden" name="passenger_seat_type[]" value="<?php echo htmlspecialchars($passenger['seat_type'] ?? ''); ?>">
                <input type="hidden" name="passenger_seat_price[]" value="<?php echo htmlspecialchars($passenger['seat_price'] ?? 0); ?>">
                <input type="hidden" name="passenger_seat_return[]" value="<?php echo htmlspecialchars($passenger['seat_return'] ?? ''); ?>">
                <input type="hidden" name="passenger_seat_type_return[]" value="<?php echo htmlspecialchars($passenger['seat_type_return'] ?? ''); ?>">
                <input type="hidden" name="passenger_seat_price_return[]" value="<?php echo htmlspecialchars($passenger['seat_price_return'] ?? 0); ?>">
                <input type="hidden" name="passenger_pwd[<?php echo $index; ?>]" value="<?php echo !empty($passenger['pwd']) ? '1' : '0'; ?>">
                <input type="hidden" name="passenger_pwd_id[<?php echo $index; ?>]" value="<?php echo htmlspecialchars($passenger['pwd_id'] ?? ''); ?>">
            <?php endforeach; ?>
            <input type="hidden" name="selected_hotel_room_type" value="<?php echo htmlspecialchars($selected_hotel_room_type); ?>">
            <input type="hidden" name="selected_hotel_room_price" value="<?php echo $selected_hotel_room_price; ?>">
            <input type="hidden" name="room_bed_preference" value="<?php echo htmlspecialchars($room_bed_preference); ?>">
            <input type="hidden" name="hotel_guest_first_name" value="<?php echo htmlspecialchars($hotel_guest_first_name); ?>">
            <input type="hidden" name="hotel_guest_last_name" value="<?php echo htmlspecialchars($hotel_guest_last_name); ?>">
            <input type="hidden" name="contact_first_name" value="<?php echo htmlspecialchars($contact_first_name); ?>">
            <input type="hidden" name="contact_last_name" value="<?php echo htmlspecialchars($contact_last_name); ?>">
            <input type="hidden" name="contact_email" value="<?php echo htmlspecialchars($contact_email); ?>">
            <input type="hidden" name="contact_country_code" value="<?php echo htmlspecialchars($contact_country_code); ?>">
            <input type="hidden" name="contact_phone" value="<?php echo htmlspecialchars($contact_phone); ?>">
            <input type="hidden" name="contact_country" value="<?php echo htmlspecialchars($contact_country); ?>">
            <input type="hidden" name="notification_method" value="<?php echo htmlspecialchars($notification_method); ?>">
            <input type="hidden" name="adult_qty" value="<?php echo $adult_qty; ?>">
            <input type="hidden" name="child_qty" value="<?php echo $child_qty; ?>">
            <input type="hidden" name="infant_qty" value="<?php echo $infant_qty; ?>">
            <input type="hidden" name="infant_lap_qty" value="<?php echo $infant_lap_qty; ?>">
            <input type="hidden" name="infant_seat_qty" value="<?php echo $infant_seat_qty; ?>">
            <input type="hidden" name="travel_class" value="<?php echo htmlspecialchars($travel_class); ?>">
            
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-4 rounded-lg font-semibold text-lg">
                Confirm Booking
            </button>
        </form>
        <!-- Back to Edit: POST all data so checkout form stays filled -->
        <form method="POST" action="flight_hotel_checkout.php" class="mt-3" autocomplete="off">
            <input type="hidden" name="checked_bag_add_kg" value="<?php echo htmlspecialchars($checked_bag_add_kg); ?>">
            <input type="hidden" name="checked_bag_add_price" value="<?php echo $checked_bag_add_price; ?>">
            <input type="hidden" name="checked_bag_return_kg" value="<?php echo htmlspecialchars($checked_bag_return_kg); ?>">
            <input type="hidden" name="checked_bag_return_price" value="<?php echo $checked_bag_return_price; ?>">
            <input type="hidden" name="selected_flight_id" value="<?php echo $selected_flight_id; ?>">
            <input type="hidden" name="selected_return_flight_id" value="<?php echo $selected_return_flight_id ?: ''; ?>">
            <input type="hidden" name="selected_hotel_id" value="<?php echo $selected_hotel_id; ?>">
            <input type="hidden" name="flight_origin" value="<?php echo htmlspecialchars($flight_origin); ?>">
            <input type="hidden" name="flight_destination" value="<?php echo htmlspecialchars($flight_destination); ?>">
            <input type="hidden" name="flight_date_from" value="<?php echo htmlspecialchars($flight_date_from); ?>">
            <input type="hidden" name="flight_date_to" value="<?php echo htmlspecialchars($flight_date_to); ?>">
            <input type="hidden" name="hotel_location" value="<?php echo htmlspecialchars($hotel_location); ?>">
            <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
            <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
            <input type="hidden" name="adults" value="<?php echo $adults; ?>">
            <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
            <input type="hidden" name="selected_hotel_room_type" value="<?php echo htmlspecialchars($selected_hotel_room_type); ?>">
            <input type="hidden" name="selected_hotel_room_price" value="<?php echo $selected_hotel_room_price; ?>">
            <input type="hidden" name="room_bed_preference" value="<?php echo htmlspecialchars($room_bed_preference); ?>">
            <input type="hidden" name="hotel_guest_first_name" value="<?php echo htmlspecialchars($hotel_guest_first_name); ?>">
            <input type="hidden" name="hotel_guest_last_name" value="<?php echo htmlspecialchars($hotel_guest_last_name); ?>">
            <?php foreach ($passenger_list as $index => $passenger): ?>
                <input type="hidden" name="passenger_title[]" value="<?php echo htmlspecialchars($passenger['title'] ?? ''); ?>">
                <input type="hidden" name="passenger_first_name[]" value="<?php echo htmlspecialchars($passenger['first_name']); ?>">
                <input type="hidden" name="passenger_middle_name[]" value="<?php echo htmlspecialchars($passenger['middle_name'] ?? ''); ?>">
                <input type="hidden" name="passenger_last_name[]" value="<?php echo htmlspecialchars($passenger['last_name']); ?>">
                <input type="hidden" name="passenger_type[]" value="<?php echo htmlspecialchars($passenger['type'] ?? 'Adult'); ?>">
                <input type="hidden" name="passenger_birth_day[]" value="<?php echo htmlspecialchars($passenger['birth_day'] ?? ''); ?>">
                <input type="hidden" name="passenger_birth_month[]" value="<?php echo htmlspecialchars($passenger['birth_month'] ?? ''); ?>">
                <input type="hidden" name="passenger_birth_year[]" value="<?php echo htmlspecialchars($passenger['birth_year'] ?? ''); ?>">
                <input type="hidden" name="passenger_nationality[]" value="<?php echo htmlspecialchars($passenger['nationality'] ?? ''); ?>">
                <input type="hidden" name="passenger_passport_number[]" value="<?php echo htmlspecialchars($passenger['passport_number'] ?? ''); ?>">
                <input type="hidden" name="passenger_passport_expiry[]" value="<?php echo htmlspecialchars($passenger['passport_expiry'] ?? ''); ?>">
                <input type="hidden" name="passenger_seat[]" value="<?php echo htmlspecialchars($passenger['seat'] ?? ''); ?>">
                <input type="hidden" name="passenger_seat_type[]" value="<?php echo htmlspecialchars($passenger['seat_type'] ?? ''); ?>">
                <input type="hidden" name="passenger_seat_price[]" value="<?php echo htmlspecialchars($passenger['seat_price'] ?? 0); ?>">
                <input type="hidden" name="passenger_seat_return[]" value="<?php echo htmlspecialchars($passenger['seat_return'] ?? ''); ?>">
                <input type="hidden" name="passenger_seat_type_return[]" value="<?php echo htmlspecialchars($passenger['seat_type_return'] ?? ''); ?>">
                <input type="hidden" name="passenger_seat_price_return[]" value="<?php echo htmlspecialchars($passenger['seat_price_return'] ?? 0); ?>">
                <input type="hidden" name="passenger_pwd[<?php echo $index; ?>]" value="<?php echo !empty($passenger['pwd']) ? '1' : '0'; ?>">
            <?php endforeach; ?>
            <input type="hidden" name="contact_first_name" value="<?php echo htmlspecialchars($contact_first_name); ?>">
            <input type="hidden" name="contact_last_name" value="<?php echo htmlspecialchars($contact_last_name); ?>">
            <input type="hidden" name="contact_email" value="<?php echo htmlspecialchars($contact_email); ?>">
            <input type="hidden" name="contact_country_code" value="<?php echo htmlspecialchars($contact_country_code); ?>">
            <input type="hidden" name="contact_phone" value="<?php echo htmlspecialchars($contact_phone); ?>">
            <input type="hidden" name="contact_country" value="<?php echo htmlspecialchars($contact_country); ?>">
            <input type="hidden" name="notification_method" value="<?php echo htmlspecialchars($notification_method); ?>">
            <input type="hidden" name="adult_qty" value="<?php echo $adult_qty; ?>">
            <input type="hidden" name="child_qty" value="<?php echo $child_qty; ?>">
            <input type="hidden" name="infant_qty" value="<?php echo $infant_qty; ?>">
            <input type="hidden" name="infant_lap_qty" value="<?php echo $infant_lap_qty; ?>">
            <input type="hidden" name="infant_seat_qty" value="<?php echo $infant_seat_qty; ?>">
            <input type="hidden" name="travel_class" value="<?php echo htmlspecialchars($travel_class); ?>">
            <button type="submit" class="block w-full text-center bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-3 rounded-lg font-medium">
                ← Back to Edit
            </button>
        </form>
    </div>
</div>

<script>
function copySummary() {
    const summaryText = document.getElementById('summaryContent').innerText;
    navigator.clipboard.writeText(summaryText).then(() => {
        alert('Summary copied to clipboard!');
    });
}
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

