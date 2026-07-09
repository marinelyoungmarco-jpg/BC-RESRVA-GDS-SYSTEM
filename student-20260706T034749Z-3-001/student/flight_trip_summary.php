<?php
/**
 * Flight Trip Summary - Review Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 4: Trip Summary (Review only)
 * Displays all booking details for review before final confirmation.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Trip Summary - Review Your Booking';

require_once __DIR__ . '/../models/Flight.php';

$flightModel = new Flight();

// Get booking parameters from POST (from checkout page)
$flight_id = isset($_POST['flight_id']) ? (int)$_POST['flight_id'] : null;
// Check for return_flight_id - handle both empty string and null
$return_flight_id = null;
if (isset($_POST['return_flight_id']) && $_POST['return_flight_id'] !== '' && $_POST['return_flight_id'] !== null) {
    $return_flight_id = (int)$_POST['return_flight_id'];
}
$adult_qty = isset($_POST['adult_qty']) ? (int)$_POST['adult_qty'] : 1;
$child_qty = isset($_POST['child_qty']) ? (int)$_POST['child_qty'] : 0;
$infant_qty = isset($_POST['infant_qty']) ? (int)$_POST['infant_qty'] : 0;
$travel_class = isset($_POST['travel_class']) ? $_POST['travel_class'] : 'Economy';

// Validate required flight
if (!$flight_id) {
    header('Location: flight_results.php?error=No flight selected');
    exit();
}

// Get flight details
$outbound_flight = $flightModel->readOne($flight_id);
$return_flight = null;

// Get return flight if return_flight_id is provided and valid
if ($return_flight_id && $return_flight_id > 0) {
    $return_flight = $flightModel->readOne($return_flight_id);
    if (!$return_flight) {
        error_log('Trip Summary: Return flight ID ' . $return_flight_id . ' not found in database');
    }
}

if (!$outbound_flight) {
    header('Location: flight_results.php?error=Flight not found');
    exit();
}

// Get passenger information from POST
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

// Get contact information
$contact_first_name = isset($_POST['contact_first_name']) ? trim($_POST['contact_first_name']) : '';
$contact_last_name = isset($_POST['contact_last_name']) ? trim($_POST['contact_last_name']) : '';
$contact_email = isset($_POST['contact_email']) ? trim($_POST['contact_email']) : '';
$contact_country = isset($_POST['contact_country']) ? trim($_POST['contact_country']) : '';
$contact_country_code = isset($_POST['contact_country_code']) ? trim($_POST['contact_country_code']) : '';
$contact_phone = isset($_POST['contact_phone']) ? trim($_POST['contact_phone']) : '';
$notification_method = isset($_POST['notification_method']) ? trim($_POST['notification_method']) : 'both';

// Build passenger list for display
$passenger_list = [];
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
        'pwd' => isset($passenger_pwd[$i]) && ($passenger_pwd[$i] == '1' || $passenger_pwd[$i] === 1)
    ];
}

// Calculate price (matching checkout: use cabin fare when FLIGHT_FARE exists)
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
        $return_base_fare = (float)($return_flight['price'] ?? 0);
    } else {
        $return_base_fare = (float)$return_base_fare;
    }
}

// Tax and fees: 12% of price per person (scales when passenger count increases)
$taxes_fees = $base_fare * 0.12; // 12% per passenger (outbound)
$return_taxes_fees = ($return_flight && $return_base_fare > 0) ? ($return_base_fare * 0.12) : 0; // 12% per passenger (return)

// Calculate price per passenger
$price_per_passenger = $base_fare + $taxes_fees;
$return_price_per_passenger = ($return_flight && $return_base_fare > 0) ? ($return_base_fare + $return_taxes_fees) : 0;

// Count passengers by type from passenger list (for infant on lap 30% pricing)
$infant_lap_count = 0;
$infant_seat_count = 0;
$seated_count = 0;
foreach ($passenger_list as $p) {
    $type = strtolower($p['type'] ?? '');
    if (strpos($type, 'infant on lap') !== false || $type === 'infant on lap') {
        $infant_lap_count++;
    } elseif (strpos($type, 'infant on seat') !== false || $type === 'infant on seat') {
        $infant_seat_count++;
    } elseif (strpos($type, 'infant') !== false) {
        $infant_lap_count++; // default to lap when type is just "Infant"
    } else {
        $seated_count++;
    }
}
$total_passengers = count($passenger_list);

// Infant on lap: 30% of adult base fare + 12% tax (outbound + return)
$infant_lap_base_outbound = $base_fare * 0.30;
$infant_lap_base_return = ($return_flight && $return_base_fare > 0) ? ($return_base_fare * 0.30) : 0;
$infant_lap_price_outbound = $infant_lap_base_outbound * 1.12;
$infant_lap_price_return = ($return_flight && $return_base_fare > 0) ? ($infant_lap_base_return * 1.12) : 0;

// Total price = seated × full fare + infant on lap × (30% base + 12% tax) + seat fees
$is_round_trip = ($return_flight && $return_base_fare > 0);
$total_price = $is_round_trip
    ? ($price_per_passenger + $return_price_per_passenger) * $seated_count
      + ($infant_lap_price_outbound + $infant_lap_price_return) * $infant_lap_count
    : $price_per_passenger * $seated_count + $infant_lap_price_outbound * $infant_lap_count;

// Add seat fees to total
$total_seat_fees = 0;
foreach ($passenger_list as $p) {
    $total_seat_fees += isset($p['seat_price']) ? (float)$p['seat_price'] : 0;
}
$total_seat_fees_return = 0;
foreach ($passenger_list as $p) {
    $total_seat_fees_return += isset($p['seat_price_return']) ? (float)$p['seat_price_return'] : 0;
}
$total_price += $total_seat_fees + $total_seat_fees_return;

// Checked bag add-on (outbound + return)
$checked_bag_add_kg = isset($_POST['checked_bag_add_kg']) ? trim($_POST['checked_bag_add_kg']) : '';
$checked_bag_add_price = isset($_POST['checked_bag_add_price']) ? (float)$_POST['checked_bag_add_price'] : 0;
$checked_bag_return_kg = isset($_POST['checked_bag_return_kg']) ? trim($_POST['checked_bag_return_kg']) : '';
$checked_bag_return_price = isset($_POST['checked_bag_return_price']) ? (float)$_POST['checked_bag_return_price'] : 0;
$total_price += $checked_bag_add_price + $checked_bag_return_price;

// PWD 20% discount: 20% of base price per passenger
$base_price_per_seated = $base_fare + ($return_flight && $return_base_fare > 0 ? $return_base_fare : 0);
$base_price_per_infant_lap = $infant_lap_base_outbound + ($return_flight && $return_base_fare > 0 ? $infant_lap_base_return : 0);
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
$total_price -= $pwd_discount_total;

// Calculate duration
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

// Extract airport codes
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

// Format date for display
function formatTicketDate($date) {
    return [
        'day_name' => strtoupper(date('l', strtotime($date))),
        'date' => strtoupper(date('F d', strtotime($date))),
        'time' => date('H:i', strtotime($date)),
        'date_short' => date('M d, Y', strtotime($date))
    ];
}

$outbound_duration = calculateDuration($outbound_flight['departure_date'], $outbound_flight['arrival_date'] ?? null);

$outboundDeparture = formatTicketDate($outbound_flight['departure_date']);
$outboundArrival = $outbound_flight['arrival_date'] ? formatTicketDate($outbound_flight['arrival_date']) : null;
if (!$outboundArrival) {
    $duration = calculateDuration($outbound_flight['departure_date'], null);
    $arrivalTimestamp = strtotime($outbound_flight['departure_date'] . ' +' . $duration['hours'] . ' hours +' . $duration['minutes'] . ' minutes');
    $outboundArrival = formatTicketDate(date('Y-m-d H:i:s', $arrivalTimestamp));
}

// Process return flight dates only if return flight exists
$return_duration = null;
$returnDeparture = null;
$returnArrival = null;
if ($return_flight) {
    $return_duration = calculateDuration($return_flight['departure_date'], $return_flight['arrival_date'] ?? null);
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

        <!-- Flight Summary Content -->
        <div id="summaryContent" class="space-y-6">
            <!-- Outbound Flight -->
            <div>
                <p class="text-lg font-bold text-gray-800 mb-2"><?php echo $outboundDeparture['day_name'] . ', ' . strtoupper($outboundDeparture['date']); ?></p>
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                        <span class="text-white text-sm">✈️</span>
                    </div>
                    <div>
                        <p class="font-bold text-gray-800"><?php echo strtoupper(extractCityName($outbound_flight['origin'])); ?> TO <?php echo strtoupper(extractCityName($outbound_flight['destination'])); ?></p>
                        <p class="text-sm text-gray-600"><?php echo $outboundDeparture['day_name'] . ', ' . strtoupper($outboundDeparture['date']); ?></p>
                    </div>
                </div>

                <!-- Airline and Status (single image per airline) -->
                <div class="border-t border-gray-200 pt-4 flex items-center gap-3">
                    <?php
                    $out_sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($outbound_flight['airline'] ?? ''));
                    $out_airline_img = __DIR__ . '/../storage/airlines/airline_' . $out_sanitized . '.jpg';
                    $out_airline_url = file_exists($out_airline_img) ? '../storage/airlines/airline_' . $out_sanitized . '.jpg' : null;
                    ?>
                    <?php if ($out_airline_url): ?>
                        <img src="<?php echo htmlspecialchars($out_airline_url); ?>" alt="<?php echo htmlspecialchars($outbound_flight['airline']); ?>" class="w-10 h-10 object-contain flex-shrink-0">
                    <?php endif; ?>
                    <div>
                        <p class="font-bold text-gray-800 mb-2">
                            <?php echo htmlspecialchars($outbound_flight['airline']); ?>, FL<?php echo str_pad($outbound_flight['flight_id'], 4, '0', STR_PAD_LEFT); ?>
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
                            <?php echo extractAirportCode($outbound_flight['origin']); ?> - <?php echo strtoupper(extractCityName($outbound_flight['origin'])); ?>, PHILIPPINES
                        </p>
                        <p class="text-sm font-bold text-gray-800 mt-1">
                            <?php echo strtoupper(date('M d', strtotime($outbound_flight['departure_date']))); ?>, <?php echo $outboundDeparture['time']; ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-1">ARRIVAL</p>
                        <p class="text-sm font-bold text-gray-800">
                            <?php echo extractAirportCode($outbound_flight['destination']); ?> - <?php echo strtoupper(extractCityName($outbound_flight['destination'])); ?>, PHILIPPINES
                        </p>
                        <p class="text-sm font-bold text-gray-800 mt-1">
                            <?php echo strtoupper(date('M d', strtotime($outbound_flight['arrival_date'] ?? $outbound_flight['departure_date']))); ?>, <?php echo $outboundArrival['time']; ?>
                        </p>
                    </div>
                </div>

                <!-- Flight Details Grid -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 border-t border-gray-200 pt-4 text-sm">
                    <div>
                        <p class="text-gray-600 mb-1">Cabin</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($travel_class); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Seat(s)<?php echo $return_flight ? ' (Outbound)' : ''; ?></p>
                        <p class="font-semibold text-gray-800"><?php
                            $outbound_seats = array_filter(array_column($passenger_list, 'seat'));
                            echo !empty($outbound_seats) ? htmlspecialchars(implode(', ', $outbound_seats)) : htmlspecialchars($outbound_flight['seat'] ?? 'N/A');
                        ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Meal</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($flightModel->getMealForFareClass($flight_id, $travel_class) ?: ($outbound_flight['meal'] ?? 'Snack')); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Time</p>
                        <p class="font-semibold text-gray-800">
                            <?php 
                            if ($outbound_duration['minutes'] > 0) {
                                echo $outbound_duration['hours'] . 'h ' . $outbound_duration['minutes'] . 'min';
                            } else {
                                echo $outbound_duration['hours'] . 'h';
                            }
                            ?>
                        </p>
                    </div>
                    <?php if (!empty($outbound_flight['aircraft'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Aircraft</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($outbound_flight['aircraft']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (isset($outbound_flight['stops']) && $outbound_flight['stops'] > 0): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Stops</p>
                        <p class="font-semibold text-gray-800"><?php echo $outbound_flight['stops']; ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Return Flight -->
            <?php if ($return_flight): ?>
                <div class="border-t-4 border-gray-300 pt-6 mt-6">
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
                    <div class="border-t border-gray-200 pt-4 flex items-center gap-3">
                        <?php
                        $ret_sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($return_flight['airline'] ?? ''));
                        $ret_airline_img = __DIR__ . '/../storage/airlines/airline_' . $ret_sanitized . '.jpg';
                        $ret_airline_url = file_exists($ret_airline_img) ? '../storage/airlines/airline_' . $ret_sanitized . '.jpg' : null;
                        ?>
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
                                <?php echo extractAirportCode($return_flight['origin']); ?> - <?php echo strtoupper(extractCityName($return_flight['origin'])); ?>
                            </p>
                            <p class="text-sm font-bold text-gray-800 mt-1">
                                <?php echo strtoupper(date('M d', strtotime($return_flight['departure_date']))); ?>, <?php echo $returnDeparture['time']; ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-600 mb-1">ARRIVAL</p>
                            <p class="text-sm font-bold text-gray-800">
                                <?php echo extractAirportCode($return_flight['destination']); ?> - <?php echo strtoupper(extractCityName($return_flight['destination'])); ?>
                            </p>
                            <p class="text-sm font-bold text-gray-800 mt-1">
                                <?php echo strtoupper(date('M d', strtotime($return_flight['arrival_date'] ?? $return_flight['departure_date']))); ?>, <?php echo $returnArrival['time']; ?>
                            </p>
                        </div>
                    </div>

                    <!-- Flight Details Grid (Return) -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 border-t border-gray-200 pt-4 text-sm">
                        <div>
                            <p class="text-gray-600 mb-1">Cabin</p>
                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($travel_class); ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600 mb-1">Seat(s) (Return)</p>
                            <p class="font-semibold text-gray-800"><?php
                                $return_seats = array_filter(array_column($passenger_list, 'seat_return'));
                                echo !empty($return_seats) ? htmlspecialchars(implode(', ', $return_seats)) : htmlspecialchars($return_flight['seat'] ?? 'N/A');
                            ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600 mb-1">Meal</p>
                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($flightModel->getMealForFareClass($return_flight_id, $travel_class) ?: ($return_flight['meal'] ?? 'Snack')); ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600 mb-1">Time</p>
                            <p class="font-semibold text-gray-800">
                            <?php 
                            if ($return_duration['minutes'] > 0) {
                                echo $return_duration['hours'] . 'h ' . $return_duration['minutes'] . 'min';
                            } else {
                                echo $return_duration['hours'] . 'h';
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

            <!-- Passenger Details -->
            <div class="border-t border-gray-200 pt-4">
                <p class="text-sm font-semibold text-gray-700 mb-3">Passenger Details</p>
                <div class="space-y-3">
                    <?php foreach ($passenger_list as $index => $passenger): ?>
                        <div class="border-b border-gray-200 pb-3 <?php echo $index === count($passenger_list) - 1 ? 'border-b-0 pb-0' : ''; ?>">
                            <p class="text-sm font-semibold text-gray-800">Passenger <?php echo $index + 1; ?> <?php echo !empty($passenger['type']) ? '(' . htmlspecialchars($passenger['type']) . ')' : ''; ?></p>
                            <p class="text-xs text-gray-600">Name: <?php echo htmlspecialchars(($passenger['title'] ? $passenger['title'] . ' ' : '') . $passenger['first_name'] . ' ' . ($passenger['middle_name'] ? $passenger['middle_name'] . ' ' : '') . $passenger['last_name']); ?></p>
                            <?php if (!empty($passenger['seat'])): ?>
                                <p class="text-xs text-gray-600">Seat (outbound): <?php echo htmlspecialchars($passenger['seat']); ?><?php if (!empty($passenger['seat_type'])): ?> (<?php echo htmlspecialchars(str_replace('_', ' ', ucfirst($passenger['seat_type']))); ?>)<?php endif; ?><?php if (!empty($passenger['seat_price'])): ?> — ₱ <?php echo number_format($passenger['seat_price'], 2); ?><?php endif; ?></p>
                            <?php endif; ?>
                            <?php if (!empty($passenger['seat_return']) && $return_flight): ?>
                                <p class="text-xs text-gray-600">Seat (return): <?php echo htmlspecialchars($passenger['seat_return']); ?><?php if (!empty($passenger['seat_type_return'])): ?> (<?php echo htmlspecialchars(str_replace('_', ' ', ucfirst($passenger['seat_type_return']))); ?>)<?php endif; ?><?php if (!empty($passenger['seat_price_return'])): ?> — ₱ <?php echo number_format($passenger['seat_price_return'], 2); ?><?php endif; ?></p>
                            <?php endif; ?>
                            <?php if (!empty($passenger['birth_day']) && !empty($passenger['birth_month']) && !empty($passenger['birth_year'])): ?>
                                <p class="text-xs text-gray-600">DOB: <?php echo htmlspecialchars($passenger['birth_month'] . '/' . $passenger['birth_day'] . '/' . $passenger['birth_year']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($passenger['nationality'])): ?>
                                <p class="text-xs text-gray-600">Nationality: <?php echo htmlspecialchars($passenger['nationality']); ?></p>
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
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($contact_first_name . ' ' . $contact_last_name); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($contact_email); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($contact_country_code . ' ' . $contact_phone); ?></p>
                    <p><strong>Country:</strong> <?php echo htmlspecialchars($contact_country); ?></p>
                </div>
            </div>

            <!-- Price Summary -->
            <div class="border-t border-gray-200 pt-4">
                <p class="text-sm font-semibold text-gray-700 mb-3">Price Summary</p>
                <div class="space-y-3 text-sm">
                    <?php
                    $full_total_per = $price_per_passenger + ($return_flight && $return_base_fare > 0 ? $return_price_per_passenger : 0);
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
                    $t = strtolower($passenger['type'] ?? 'adult');
                    $is_infant_lap = (strpos($t, 'infant on lap') !== false || $t === 'infant');
                    $is_infant_seat = (strpos($t, 'infant on seat') !== false);
                    $is_child = (strpos($t, 'child') !== false);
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
                        <?php if ($return_flight && $return_base_fare > 0): ?>
                        <div class="text-xs text-gray-500 font-medium mb-1 mt-1">Outbound</div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs pl-2">
                            <span>Service charge (30%)</span>
                            <span>₱ <?php echo number_format($infant_lap_base_outbound, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs mb-2 pl-2">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($infant_lap_base_outbound * 0.12, 2); ?></span>
                        </div>
                        <div class="text-xs text-gray-500 font-medium mb-1">Return</div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs pl-2">
                            <span>Service charge (30%)</span>
                            <span>₱ <?php echo number_format($infant_lap_base_return, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs pl-2">
                            <span>Taxes and fees (12%)</span>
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
                        <?php if ($return_flight && $return_base_fare > 0): ?>
                        <div class="text-xs text-gray-500 font-medium mb-1 mt-1">Outbound</div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs pl-2">
                            <span>Base fare</span>
                            <span>₱ <?php echo number_format($base_fare, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs mb-2 pl-2">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($taxes_fees, 2); ?></span>
                        </div>
                        <div class="text-xs text-gray-500 font-medium mb-1">Return</div>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs pl-2">
                            <span>Base fare</span>
                            <span>₱ <?php echo number_format($return_base_fare, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs pl-2">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($return_taxes_fees, 2); ?></span>
                        </div>
                        <?php else: ?>
                        <div class="flex justify-between text-gray-600 mb-1 text-xs">
                            <span>Base fare</span>
                            <span>₱ <?php echo number_format($base_fare, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 text-xs">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($taxes_fees, 2); ?></span>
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
                    <?php if ($total_seat_fees > 0 || $total_seat_fees_return > 0): ?>
                    <div class="flex justify-between text-gray-600 text-xs mb-2">
                        <span>Seat fees</span>
                        <span class="font-semibold">₱ <?php echo number_format($total_seat_fees + $total_seat_fees_return, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($pwd_discount_total > 0): ?>
                    <div class="flex justify-between text-green-600 text-xs mb-2">
                        <span>PWD discount (20% off base)</span>
                        <span class="font-semibold">-₱ <?php echo number_format($pwd_discount_total, 2); ?></span>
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
                    <div class="flex justify-between text-gray-600 text-xs">
                        <span>Processing cost</span>
                        <span class="text-green-600 font-semibold">FREE</span>
                    </div>
                    <div class="border-t border-gray-300 pt-3 mt-3 flex justify-between">
                        <span class="font-bold text-gray-800">Total</span>
                        <span class="font-bold text-red-600 text-lg">₱ <?php echo number_format($total_price, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="mt-6 bg-white rounded-lg shadow-md p-6 no-print">
        <form method="POST" action="flight_confirm_booking.php" class="space-y-3" autocomplete="off">
                    <!-- Pass all data through hidden fields -->
                    <input type="hidden" name="flight_id" value="<?php echo $flight_id; ?>">
                    <input type="hidden" name="return_flight_id" value="<?php echo $return_flight_id ?: ''; ?>">
                    <input type="hidden" name="adult_qty" value="<?php echo $adult_qty; ?>">
                    <input type="hidden" name="child_qty" value="<?php echo $child_qty; ?>">
                    <input type="hidden" name="infant_qty" value="<?php echo $infant_qty; ?>">
                    <input type="hidden" name="travel_class" value="<?php echo htmlspecialchars($travel_class); ?>">
                    
                    <?php foreach ($passenger_list as $index => $passenger): ?>
                        <input type="hidden" name="passenger_title[]" value="<?php echo htmlspecialchars($passenger['title'] ?? ''); ?>">
                        <input type="hidden" name="passenger_first_name[]" value="<?php echo htmlspecialchars($passenger['first_name']); ?>">
                        <input type="hidden" name="passenger_middle_name[]" value="<?php echo htmlspecialchars($passenger['middle_name']); ?>">
                        <input type="hidden" name="passenger_last_name[]" value="<?php echo htmlspecialchars($passenger['last_name']); ?>">
                        <input type="hidden" name="passenger_type[]" value="<?php echo htmlspecialchars($passenger['type']); ?>">
                        <input type="hidden" name="passenger_birth_day[]" value="<?php echo htmlspecialchars($passenger['birth_day']); ?>">
                        <input type="hidden" name="passenger_birth_month[]" value="<?php echo htmlspecialchars($passenger['birth_month']); ?>">
                        <input type="hidden" name="passenger_birth_year[]" value="<?php echo htmlspecialchars($passenger['birth_year']); ?>">
                        <input type="hidden" name="passenger_nationality[]" value="<?php echo htmlspecialchars($passenger['nationality']); ?>">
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
                    
                    <input type="hidden" name="checked_bag_add_kg" value="<?php echo htmlspecialchars($checked_bag_add_kg); ?>">
                    <input type="hidden" name="checked_bag_add_price" value="<?php echo $checked_bag_add_price; ?>">
                    <input type="hidden" name="checked_bag_return_kg" value="<?php echo htmlspecialchars($checked_bag_return_kg); ?>">
                    <input type="hidden" name="checked_bag_return_price" value="<?php echo $checked_bag_return_price; ?>">
                    <input type="hidden" name="contact_first_name" value="<?php echo htmlspecialchars($contact_first_name); ?>">
                    <input type="hidden" name="contact_last_name" value="<?php echo htmlspecialchars($contact_last_name); ?>">
                    <input type="hidden" name="contact_email" value="<?php echo htmlspecialchars($contact_email); ?>">
                    <input type="hidden" name="contact_country" value="<?php echo htmlspecialchars($contact_country); ?>">
                    <input type="hidden" name="contact_country_code" value="<?php echo htmlspecialchars($contact_country_code); ?>">
                    <input type="hidden" name="contact_phone" value="<?php echo htmlspecialchars($contact_phone); ?>">
                    <input type="hidden" name="notification_method" value="<?php echo htmlspecialchars($notification_method); ?>">
                    
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-4 rounded-lg font-semibold text-lg">
                Confirm Booking
            </button>
        </form>
        <!-- Back to Edit: POST all data so checkout form stays filled -->
        <form method="POST" action="flight_checkout.php" class="mt-3" autocomplete="off">
            <input type="hidden" name="flight_id" value="<?php echo $flight_id; ?>">
            <input type="hidden" name="return_flight_id" value="<?php echo $return_flight_id ?: ''; ?>">
            <input type="hidden" name="adult_qty" value="<?php echo $adult_qty; ?>">
            <input type="hidden" name="child_qty" value="<?php echo $child_qty; ?>">
            <input type="hidden" name="infant_qty" value="<?php echo $infant_qty; ?>">
            <input type="hidden" name="travel_class" value="<?php echo htmlspecialchars($travel_class); ?>">
            <?php foreach ($passenger_list as $index => $passenger): ?>
                <input type="hidden" name="passenger_title[]" value="<?php echo htmlspecialchars($passenger['title'] ?? ''); ?>">
                <input type="hidden" name="passenger_first_name[]" value="<?php echo htmlspecialchars($passenger['first_name']); ?>">
                <input type="hidden" name="passenger_middle_name[]" value="<?php echo htmlspecialchars($passenger['middle_name']); ?>">
                <input type="hidden" name="passenger_last_name[]" value="<?php echo htmlspecialchars($passenger['last_name']); ?>">
                <input type="hidden" name="passenger_type[]" value="<?php echo htmlspecialchars($passenger['type']); ?>">
                <input type="hidden" name="passenger_birth_day[]" value="<?php echo htmlspecialchars($passenger['birth_day']); ?>">
                <input type="hidden" name="passenger_birth_month[]" value="<?php echo htmlspecialchars($passenger['birth_month']); ?>">
                <input type="hidden" name="passenger_birth_year[]" value="<?php echo htmlspecialchars($passenger['birth_year']); ?>">
                <input type="hidden" name="passenger_nationality[]" value="<?php echo htmlspecialchars($passenger['nationality']); ?>">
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
            <input type="hidden" name="checked_bag_add_kg" value="<?php echo htmlspecialchars($checked_bag_add_kg); ?>">
            <input type="hidden" name="checked_bag_add_price" value="<?php echo $checked_bag_add_price; ?>">
            <input type="hidden" name="checked_bag_return_kg" value="<?php echo htmlspecialchars($checked_bag_return_kg); ?>">
            <input type="hidden" name="checked_bag_return_price" value="<?php echo $checked_bag_return_price; ?>">
            <input type="hidden" name="contact_first_name" value="<?php echo htmlspecialchars($contact_first_name); ?>">
            <input type="hidden" name="contact_last_name" value="<?php echo htmlspecialchars($contact_last_name); ?>">
            <input type="hidden" name="contact_email" value="<?php echo htmlspecialchars($contact_email); ?>">
            <input type="hidden" name="contact_country" value="<?php echo htmlspecialchars($contact_country); ?>">
            <input type="hidden" name="contact_country_code" value="<?php echo htmlspecialchars($contact_country_code); ?>">
            <input type="hidden" name="contact_phone" value="<?php echo htmlspecialchars($contact_phone); ?>">
            <input type="hidden" name="notification_method" value="<?php echo htmlspecialchars($notification_method); ?>">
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

