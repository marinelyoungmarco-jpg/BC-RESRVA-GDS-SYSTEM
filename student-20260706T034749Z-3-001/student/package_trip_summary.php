<?php
/**
 * Package Trip Summary - Review Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 5: Trip Summary (Review all services)
 * Displays all package booking details for review before final confirmation.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Package Trip Summary - Review Your Booking';

require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/Car.php';

$flightModel = new Flight();
$hotelModel = new Hotel();
$carModel = new Car();

// Get booking parameters from POST
$selected_flight_id = isset($_POST['selected_flight_id']) ? (int)$_POST['selected_flight_id'] : null;
// Handle return flight ID properly (empty string or "0" should be null)
$selected_return_flight_id = null;
if (isset($_POST['selected_return_flight_id']) && $_POST['selected_return_flight_id'] !== '' && $_POST['selected_return_flight_id'] !== null && $_POST['selected_return_flight_id'] !== '0') {
    $selected_return_flight_id = (int)$_POST['selected_return_flight_id'];
}
$selected_hotel_id = isset($_POST['selected_hotel_id']) ? (int)$_POST['selected_hotel_id'] : null;
$selected_car_id = isset($_POST['selected_car_id']) ? (int)$_POST['selected_car_id'] : null;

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
$pickup_location = isset($_POST['pickup_location']) ? trim($_POST['pickup_location']) : '';
$pickup_date = isset($_POST['pickup_date']) ? $_POST['pickup_date'] : '';
$dropoff_date = isset($_POST['dropoff_date']) ? $_POST['dropoff_date'] : '';
$pickup_time = isset($_POST['pickup_time']) ? $_POST['pickup_time'] : '10:00';
$dropoff_time = isset($_POST['dropoff_time']) ? $_POST['dropoff_time'] : '10:00';
$rental_days = isset($_POST['rental_days']) ? (int)$_POST['rental_days'] : 1;

// Get passenger quantities and travel class
$adult_qty = isset($_POST['adult_qty']) ? (int)$_POST['adult_qty'] : $adults;
$child_qty = isset($_POST['child_qty']) ? (int)$_POST['child_qty'] : 0;
$infant_qty = isset($_POST['infant_qty']) ? (int)$_POST['infant_qty'] : 0;
$infant_lap_qty = isset($_POST['infant_lap_qty']) ? (int)$_POST['infant_lap_qty'] : 0;
$infant_seat_qty = isset($_POST['infant_seat_qty']) ? (int)$_POST['infant_seat_qty'] : 0;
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
            'first_name' => isset($passenger_first_names[$i]) ? $passenger_first_names[$i] : '',
            'middle_name' => isset($passenger_middle_names[$i]) ? $passenger_middle_names[$i] : '',
            'last_name' => isset($passenger_last_names[$i]) ? $passenger_last_names[$i] : '',
            'type' => isset($passenger_types[$i]) ? $passenger_types[$i] : 'Adult',
            'birth_day' => isset($passenger_birth_days[$i]) ? $passenger_birth_days[$i] : '',
            'birth_month' => isset($passenger_birth_months[$i]) ? $passenger_birth_months[$i] : '',
            'birth_year' => isset($passenger_birth_years[$i]) ? $passenger_birth_years[$i] : '',
            'nationality' => isset($passenger_nationalities[$i]) ? $passenger_nationalities[$i] : '',
            'gender' => '',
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

// Contact information
$contact_first_name = isset($_POST['contact_first_name']) ? trim($_POST['contact_first_name']) : '';
$contact_last_name = isset($_POST['contact_last_name']) ? trim($_POST['contact_last_name']) : '';

// Hotel guest information (first/last or legacy full name)
$hotel_guest_first_name = isset($_POST['hotel_guest_first_name']) ? trim($_POST['hotel_guest_first_name']) : '';
$hotel_guest_last_name = isset($_POST['hotel_guest_last_name']) ? trim($_POST['hotel_guest_last_name']) : '';

// Car rental / driver information
$driver_first_name = isset($_POST['driver_first_name']) ? trim($_POST['driver_first_name']) : '';
$driver_last_name = isset($_POST['driver_last_name']) ? trim($_POST['driver_last_name']) : '';
$driver_age = isset($_POST['driver_age']) ? (int)$_POST['driver_age'] : 0;
$driver_license_number = isset($_POST['driver_license_number']) ? trim($_POST['driver_license_number']) : '';
$license_issuing_country = isset($_POST['license_issuing_country']) ? trim($_POST['license_issuing_country']) : '';
$driver_email = isset($_POST['driver_email']) ? trim($_POST['driver_email']) : '';
$driver_country_code = isset($_POST['driver_country_code']) ? trim($_POST['driver_country_code']) : '+63';
$driver_phone = isset($_POST['driver_phone']) ? trim($_POST['driver_phone']) : '';
$car_pickup_location = isset($_POST['car_pickup_location']) ? trim($_POST['car_pickup_location']) : $pickup_location;
$car_dropoff_location = isset($_POST['car_dropoff_location']) ? trim($_POST['car_dropoff_location']) : $pickup_location;
$car_pickup_date = isset($_POST['car_pickup_date']) ? trim($_POST['car_pickup_date']) : $pickup_date;
$car_pickup_time = isset($_POST['car_pickup_time']) ? trim($_POST['car_pickup_time']) : $pickup_time;
$contact_email = isset($_POST['contact_email']) ? trim($_POST['contact_email']) : '';
$contact_country_code = isset($_POST['contact_country_code']) ? trim($_POST['contact_country_code']) : '';
$contact_phone = isset($_POST['contact_phone']) ? trim($_POST['contact_phone']) : '';
$contact_country = isset($_POST['contact_country']) ? trim($_POST['contact_country']) : '';

// Validate required selections
if (!$selected_flight_id || !$selected_hotel_id || !$selected_car_id) {
    header('Location: package_results.php?error=Please select flight, hotel, and car');
    exit();
}

// Get service details
$flight = $flightModel->readOne($selected_flight_id);
$return_flight = null;
if (!empty($selected_return_flight_id)) {
    $return_flight = $flightModel->readOne($selected_return_flight_id);
}
$hotel = $hotelModel->readOne($selected_hotel_id);
$car = $carModel->readOne($selected_car_id);

if (!$flight || !$hotel || !$car) {
    header('Location: package_results.php?error=Selected service not found');
    exit();
}

// Hotel room selection (after hotel is fetched)
$selected_hotel_room_type = isset($_POST['selected_hotel_room_type']) ? trim($_POST['selected_hotel_room_type']) : 'Deluxe Room';
$selected_hotel_room_price = isset($_POST['selected_hotel_room_price']) ? (float)$_POST['selected_hotel_room_price'] : ($hotel['price'] ?? 0);
$room_bed_preference = isset($_POST['room_bed_preference']) ? trim($_POST['room_bed_preference']) : '';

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

// Calculate price per passenger: Adult/Child/Infant on Seat = full fare; Infant on Lap = 30% of base
$flight_price_per_passenger = $flight_price + $flight_taxes;
$return_flight_price_per_passenger = $is_round_trip ? ($return_flight_price + $return_flight_taxes) : 0;
$infant_lap_base_outbound = $flight_price * 0.30;
$infant_lap_base_return = $is_round_trip ? ($return_flight_price * 0.30) : 0;
$infant_lap_price_outbound = $infant_lap_base_outbound * 1.12;
$infant_lap_price_return = $is_round_trip ? ($infant_lap_base_return * 1.12) : 0;

// Count total passengers (ALWAYS use passenger quantities from search forms - this is the source of truth)
$total_passengers = $adult_qty + $child_qty + $infant_qty;
$seated_count = $adult_qty + $child_qty + $infant_seat_qty;

// Validate that passenger list matches quantities (for debugging)
$passenger_list_count = count($passenger_list);
if ($total_passengers > 0 && $passenger_list_count != $total_passengers) {
    // If there's a mismatch, trust the quantities (from search forms) over the list count
    // The quantities are what determine flight pricing
    error_log('Package Trip Summary: Passenger count mismatch - Quantities: ' . $total_passengers . ' (Adults: ' . $adult_qty . ', Children: ' . $child_qty . ', Infants: ' . $infant_qty . '), List count: ' . $passenger_list_count);
}

// Never fallback to count($passenger_list) - always use quantities for flight pricing
if ($total_passengers == 0) {
    // Only if quantities are truly missing, use list count as last resort
    $total_passengers = $passenger_list_count > 0 ? $passenger_list_count : 1;
    error_log('Package Trip Summary: No passenger quantities found, using list count: ' . $total_passengers);
}

// Total flight price: seated × full fare + infant on lap × 30% of base
$flight_total = $is_round_trip
    ? ($flight_price_per_passenger + $return_flight_price_per_passenger) * $seated_count
      + ($infant_lap_price_outbound + $infant_lap_price_return) * $infant_lap_qty
    : $flight_price_per_passenger * $seated_count + $infant_lap_price_outbound * $infant_lap_qty;

// Add seat fees to flight total (outbound + return)
$total_seat_fees_outbound = 0;
$total_seat_fees_return = 0;
foreach ($passenger_list as $p) {
    $total_seat_fees_outbound += isset($p['seat_price']) ? (float)$p['seat_price'] : 0;
    $total_seat_fees_return += isset($p['seat_price_return']) ? (float)$p['seat_price_return'] : 0;
}
$total_seat_fees = $total_seat_fees_outbound + $total_seat_fees_return;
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

// Build outbound and return seats strings for display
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

$car_base = $car['price_per_day'] * $rental_days;
$car_taxes = $car_base * 0.12;
$car_total = $car_base + $car_taxes;

$package_total = $flight_total + $hotel_total + $car_total;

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
                
                <!-- Airline and Status -->
                <div class="border-t border-gray-200 pt-4">
                    <p class="font-bold text-gray-800 mb-2">
                        <?php echo htmlspecialchars($flight['airline']); ?>, FL<?php echo str_pad($flight['flight_id'], 4, '0', STR_PAD_LEFT); ?>
                    </p>
                    <p class="text-sm text-gray-700">
                        <span class="font-semibold text-green-600">CONFIRMED</span>
                    </p>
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
                        
                        <!-- Airline and Status -->
                        <div class="border-t border-gray-200 pt-4">
                            <p class="font-bold text-gray-800 mb-2">
                                <?php echo htmlspecialchars($return_flight['airline']); ?>, FL<?php echo str_pad($return_flight['flight_id'], 4, '0', STR_PAD_LEFT); ?>
                            </p>
                            <p class="text-sm text-gray-700">
                                <span class="font-semibold text-green-600">CONFIRMED</span>
                            </p>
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
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                        <span class="text-white text-sm">🏨</span>
                    </div>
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

            <!-- Car Section -->
            <div class="border-t-4 border-gray-300 pt-6">
                <?php 
                $pickupDateObj = new DateTime($pickup_date);
                $dropoffDateObj = new DateTime($dropoff_date);
                ?>
                <p class="text-lg font-bold text-gray-800 mb-2">
                    <?php echo strtoupper($pickupDateObj->format('l, F d')); ?> - <?php echo strtoupper($dropoffDateObj->format('l, F d')); ?>
                </p>
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                        <span class="text-white text-sm">🚗</span>
                    </div>
                    <div>
                        <p class="text-xl font-bold text-gray-800 mb-1"><?php echo htmlspecialchars($car['model']); ?> (<?php echo htmlspecialchars($car['type']); ?>)</p>
                        <?php if (!empty($car['location'])): ?>
                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($car['location']); ?></p>
                        <?php endif; ?>
                        <p class="text-sm text-gray-700 mt-1"><span class="font-semibold text-green-600">CONFIRMED</span></p>
                    </div>
                </div>
                
                <?php if (!empty($car['address'])): ?>
                <div class="border-t border-gray-200 pt-4">
                    <p class="text-xs font-semibold text-gray-600 mb-1">ADDRESS</p>
                    <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($car['address']); ?></p>
                </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4 border-t border-gray-200 pt-4 text-sm mt-4">
                    <div>
                        <p class="text-gray-600 mb-1">Pickup</p>
                        <p class="font-semibold text-gray-800"><?php echo date('l, F d', strtotime($pickup_date)); ?></p>
                        <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($pickup_location); ?> at <?php echo date('g:i A', strtotime($pickup_time)); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Drop-off</p>
                        <p class="font-semibold text-gray-800"><?php echo date('l, F d', strtotime($dropoff_date)); ?></p>
                        <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($pickup_location); ?> at <?php echo date('g:i A', strtotime($dropoff_time)); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Day(s)</p>
                        <p class="font-semibold text-gray-800"><?php echo $rental_days; ?></p>
                    </div>
                    <?php if ($driver_first_name || $driver_last_name || $driver_email || $driver_phone): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Driver</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars(trim($driver_first_name . ' ' . $driver_last_name)); ?></p>
                        <?php if ($driver_email): ?>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($driver_email); ?></p>
                        <?php endif; ?>
                        <?php if ($driver_phone): ?>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars(($driver_country_code ?: '+63') . $driver_phone); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <div>
                        <p class="text-gray-600 mb-1">Rate per Day</p>
                        <p class="font-semibold text-gray-800">₱ <?php echo number_format($car['price_per_day'], 2); ?></p>
                    </div>
                    <?php if (!empty($car['phone'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Phone</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($car['phone']); ?></p>
                    </div>
                    <?php endif; ?>
                    <div>
                        <p class="text-gray-600 mb-1">Total</p>
                        <p class="font-semibold text-gray-800">₱ <?php echo number_format($car_total, 2); ?></p>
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
                    $infant_lap_total_per = $infant_lap_price_outbound + $infant_lap_price_return;
                    $adult_num = 0;
                    $child_num = 0;
                    $infant_seat_num = 0;
                    $infant_lap_num = 0;
                    ?>
                    <?php foreach ($passenger_list as $index => $passenger): ?>
                    <?php
                    $type = strtolower($passenger['type'] ?? 'adult');
                    $is_infant_lap = (strpos($type, 'infant on lap') !== false || $type === 'infant');
                    $is_infant_seat = (strpos($type, 'infant on seat') !== false);
                    $is_child = (strpos($type, 'child') !== false);
                    $is_pwd = !empty($passenger['pwd']);
                    if ($is_infant_lap) {
                        $label = 'Infant on lap ' . (++$infant_lap_num);
                        $base_amount = $infant_lap_total_per;
                        $pwd_disc = $is_pwd ? $pwd_discount_per_infant_lap : 0;
                    } elseif ($is_infant_seat) {
                        $label = 'Infant on seat ' . (++$infant_seat_num);
                        $base_amount = $full_total_per;
                        $pwd_disc = $is_pwd ? $pwd_discount_per_seated : 0;
                    } elseif ($is_child) {
                        $label = 'Child ' . (++$child_num);
                        $base_amount = $full_total_per;
                        $pwd_disc = $is_pwd ? $pwd_discount_per_seated : 0;
                    } else {
                        $label = 'Adult ' . (++$adult_num);
                        $base_amount = $full_total_per;
                        $pwd_disc = $is_pwd ? $pwd_discount_per_seated : 0;
                    }
                    $final_amount = $base_amount - $pwd_disc;
                    ?>
                    <div class="border border-gray-200 rounded-lg p-3">
                        <div class="flex justify-between items-center text-blue-600 font-semibold mb-2 text-xs">
                            <span><?php echo htmlspecialchars($label); ?></span>
                            <span>₱ <?php echo number_format($final_amount, 2); ?></span>
                        </div>
                        <?php if ($is_infant_lap): ?>
                        <?php if ($is_round_trip): ?>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Outbound – Service charge</span>
                            <span>₱ <?php echo number_format($infant_lap_base_outbound, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Outbound – Taxes (12%)</span>
                            <span>₱ <?php echo number_format($infant_lap_base_outbound * 0.12, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Return – Service charge</span>
                            <span>₱ <?php echo number_format($infant_lap_base_return, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs">
                            <span>Return – Taxes (12%)</span>
                            <span>₱ <?php echo number_format($infant_lap_base_return * 0.12, 2); ?></span>
                        </div>
                        <?php else: ?>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Service charge</span>
                            <span>₱ <?php echo number_format($infant_lap_base_per, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($infant_lap_tax_per, 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php else: ?>
                        <?php if ($is_round_trip): ?>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Outbound – Base fare</span>
                            <span>₱ <?php echo number_format($flight_price, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Outbound – Taxes (12%)</span>
                            <span>₱ <?php echo number_format($flight_taxes, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Return – Base fare</span>
                            <span>₱ <?php echo number_format($return_flight_price, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs">
                            <span>Return – Taxes (12%)</span>
                            <span>₱ <?php echo number_format($return_flight_taxes, 2); ?></span>
                        </div>
                        <?php else: ?>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Base fare</span>
                            <span>₱ <?php echo number_format($full_base, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($full_tax, 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($pwd_disc > 0): ?>
                        <div class="flex justify-between text-green-600 text-xs mt-2 pt-2 border-t border-gray-100">
                            <span>PWD discount (20%)</span>
                            <span class="font-semibold">-₱ <?php echo number_format($pwd_disc, 2); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($total_seat_fees > 0): ?>
                    <?php if ($is_round_trip && ($total_seat_fees_outbound > 0 || $total_seat_fees_return > 0)): ?>
                    <div class="flex justify-between text-gray-600 text-xs mb-1">
                        <span>Seat fees (Outbound)</span>
                        <span class="font-semibold">₱ <?php echo number_format($total_seat_fees_outbound, 2); ?></span>
                    </div>
                    <div class="flex justify-between text-gray-600 text-xs mb-2">
                        <span>Seat fees (Return)</span>
                        <span class="font-semibold">₱ <?php echo number_format($total_seat_fees_return, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="flex justify-between text-gray-600 text-xs mb-2">
                        <span>Seat fees<?php echo ($is_round_trip && ($total_seat_fees_outbound > 0 || $total_seat_fees_return > 0)) ? ' (Total)' : ''; ?></span>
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
                    <div class="flex justify-between text-gray-700 font-semibold mb-3 text-xs">
                        <span>Total flight price</span>
                        <span>₱ <?php echo number_format($flight_total, 2); ?></span>
                    </div>
                    <div class="mb-3 pb-3 border-b border-gray-200">
                        <p class="font-semibold text-gray-700 mb-2 text-xs">Hotel</p>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Base: ₱ <?php echo number_format($selected_hotel_room_price, 2); ?> × <?php echo $hotel_nights; ?> night<?php echo $hotel_nights > 1 ? 's' : ''; ?> × <?php echo $rooms; ?> room<?php echo $rooms > 1 ? 's' : ''; ?></span>
                            <span>₱ <?php echo number_format($hotel_base, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($hotel_taxes, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-700 font-semibold text-xs mt-1">
                            <span>Hotel subtotal</span>
                            <span>₱ <?php echo number_format($hotel_total, 2); ?></span>
                        </div>
                    </div>
                    <div class="mb-3 pb-3 border-b border-gray-200">
                        <p class="font-semibold text-gray-700 mb-2 text-xs">Car Rental</p>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Base rate (<?php echo $rental_days; ?> day<?php echo $rental_days > 1 ? 's' : ''; ?>)</span>
                            <span>₱ <?php echo number_format($car_base, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Taxes (12%)</span>
                            <span>₱ <?php echo number_format($car_taxes, 2); ?></span>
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
                    <form method="POST" action="package_confirm_booking.php" class="space-y-3" autocomplete="off">
                    <!-- Pass all data through hidden fields -->
                    <input type="hidden" name="checked_bag_add_kg" value="<?php echo htmlspecialchars($checked_bag_add_kg); ?>">
                    <input type="hidden" name="checked_bag_add_price" value="<?php echo $checked_bag_add_price; ?>">
                    <input type="hidden" name="checked_bag_return_kg" value="<?php echo htmlspecialchars($checked_bag_return_kg); ?>">
                    <input type="hidden" name="checked_bag_return_price" value="<?php echo $checked_bag_return_price; ?>">
                    <input type="hidden" name="selected_flight_id" value="<?php echo $selected_flight_id; ?>">
                    <input type="hidden" name="selected_return_flight_id" value="<?php echo $selected_return_flight_id ?: ''; ?>">
                    <input type="hidden" name="selected_hotel_id" value="<?php echo $selected_hotel_id; ?>">
                    <input type="hidden" name="selected_car_id" value="<?php echo $selected_car_id; ?>">
                    <input type="hidden" name="flight_origin" value="<?php echo htmlspecialchars($flight_origin); ?>">
                    <input type="hidden" name="flight_destination" value="<?php echo htmlspecialchars($flight_destination); ?>">
                    <input type="hidden" name="flight_date_from" value="<?php echo htmlspecialchars($flight_date_from); ?>">
                    <input type="hidden" name="flight_date_to" value="<?php echo htmlspecialchars($flight_date_to); ?>">
                    <input type="hidden" name="hotel_location" value="<?php echo htmlspecialchars($hotel_location); ?>">
                    <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
                    <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
                    <input type="hidden" name="adults" value="<?php echo $adults; ?>">
                    <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
                    <input type="hidden" name="pickup_location" value="<?php echo htmlspecialchars($pickup_location); ?>">
                    <input type="hidden" name="pickup_date" value="<?php echo htmlspecialchars($pickup_date); ?>">
                    <input type="hidden" name="dropoff_date" value="<?php echo htmlspecialchars($dropoff_date); ?>">
                    <input type="hidden" name="pickup_time" value="<?php echo htmlspecialchars($pickup_time); ?>">
                    <input type="hidden" name="dropoff_time" value="<?php echo htmlspecialchars($dropoff_time); ?>">
                    <input type="hidden" name="rental_days" value="<?php echo $rental_days; ?>">
                    <input type="hidden" name="driver_first_name" value="<?php echo htmlspecialchars($driver_first_name); ?>">
                    <input type="hidden" name="driver_last_name" value="<?php echo htmlspecialchars($driver_last_name); ?>">
                    <input type="hidden" name="driver_age" value="<?php echo (int)$driver_age; ?>">
                    <input type="hidden" name="driver_license_number" value="<?php echo htmlspecialchars($driver_license_number); ?>">
                    <input type="hidden" name="driver_email" value="<?php echo htmlspecialchars($driver_email); ?>">
                    <input type="hidden" name="driver_country_code" value="<?php echo htmlspecialchars($driver_country_code); ?>">
                    <input type="hidden" name="driver_phone" value="<?php echo htmlspecialchars($driver_phone); ?>">
                    <input type="hidden" name="license_issuing_country" value="<?php echo htmlspecialchars($license_issuing_country); ?>">
                    <input type="hidden" name="car_pickup_location" value="<?php echo htmlspecialchars($car_pickup_location); ?>">
                    <input type="hidden" name="car_dropoff_location" value="<?php echo htmlspecialchars($car_dropoff_location); ?>">
                    <input type="hidden" name="car_pickup_date" value="<?php echo htmlspecialchars($car_pickup_date); ?>">
                    <input type="hidden" name="car_pickup_time" value="<?php echo htmlspecialchars($car_pickup_time); ?>">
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
        <form method="POST" action="package_checkout.php" class="mt-3" autocomplete="off">
            <input type="hidden" name="checked_bag_add_kg" value="<?php echo htmlspecialchars($checked_bag_add_kg); ?>">
            <input type="hidden" name="checked_bag_add_price" value="<?php echo $checked_bag_add_price; ?>">
            <input type="hidden" name="checked_bag_return_kg" value="<?php echo htmlspecialchars($checked_bag_return_kg); ?>">
            <input type="hidden" name="checked_bag_return_price" value="<?php echo $checked_bag_return_price; ?>">
            <input type="hidden" name="selected_flight_id" value="<?php echo $selected_flight_id; ?>">
            <input type="hidden" name="selected_return_flight_id" value="<?php echo $selected_return_flight_id ?: ''; ?>">
            <input type="hidden" name="selected_hotel_id" value="<?php echo $selected_hotel_id; ?>">
            <input type="hidden" name="selected_car_id" value="<?php echo $selected_car_id; ?>">
            <input type="hidden" name="flight_origin" value="<?php echo htmlspecialchars($flight_origin); ?>">
            <input type="hidden" name="flight_destination" value="<?php echo htmlspecialchars($flight_destination); ?>">
            <input type="hidden" name="flight_date_from" value="<?php echo htmlspecialchars($flight_date_from); ?>">
            <input type="hidden" name="flight_date_to" value="<?php echo htmlspecialchars($flight_date_to); ?>">
            <input type="hidden" name="hotel_location" value="<?php echo htmlspecialchars($hotel_location); ?>">
            <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
            <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
            <input type="hidden" name="adults" value="<?php echo $adults; ?>">
            <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
            <input type="hidden" name="pickup_location" value="<?php echo htmlspecialchars($pickup_location); ?>">
            <input type="hidden" name="pickup_date" value="<?php echo htmlspecialchars($pickup_date); ?>">
            <input type="hidden" name="dropoff_date" value="<?php echo htmlspecialchars($dropoff_date); ?>">
            <input type="hidden" name="pickup_time" value="<?php echo htmlspecialchars($pickup_time); ?>">
            <input type="hidden" name="dropoff_time" value="<?php echo htmlspecialchars($dropoff_time); ?>">
            <input type="hidden" name="rental_days" value="<?php echo $rental_days; ?>">
            <input type="hidden" name="selected_hotel_room_type" value="<?php echo htmlspecialchars($selected_hotel_room_type); ?>">
            <input type="hidden" name="selected_hotel_room_price" value="<?php echo $selected_hotel_room_price; ?>">
            <input type="hidden" name="room_bed_preference" value="<?php echo htmlspecialchars($room_bed_preference); ?>">
            <input type="hidden" name="hotel_guest_first_name" value="<?php echo htmlspecialchars($hotel_guest_first_name); ?>">
            <input type="hidden" name="hotel_guest_last_name" value="<?php echo htmlspecialchars($hotel_guest_last_name); ?>">
            <input type="hidden" name="driver_first_name" value="<?php echo htmlspecialchars($driver_first_name); ?>">
            <input type="hidden" name="driver_last_name" value="<?php echo htmlspecialchars($driver_last_name); ?>">
            <input type="hidden" name="driver_age" value="<?php echo (int)$driver_age; ?>">
            <input type="hidden" name="driver_license_number" value="<?php echo htmlspecialchars($driver_license_number); ?>">
            <input type="hidden" name="driver_email" value="<?php echo htmlspecialchars($driver_email); ?>">
            <input type="hidden" name="driver_country_code" value="<?php echo htmlspecialchars($driver_country_code); ?>">
            <input type="hidden" name="driver_phone" value="<?php echo htmlspecialchars($driver_phone); ?>">
            <input type="hidden" name="license_issuing_country" value="<?php echo htmlspecialchars($license_issuing_country); ?>">
            <input type="hidden" name="car_pickup_location" value="<?php echo htmlspecialchars($car_pickup_location); ?>">
            <input type="hidden" name="car_dropoff_location" value="<?php echo htmlspecialchars($car_dropoff_location); ?>">
            <input type="hidden" name="car_pickup_date" value="<?php echo htmlspecialchars($car_pickup_date); ?>">
            <input type="hidden" name="car_pickup_time" value="<?php echo htmlspecialchars($car_pickup_time); ?>">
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

