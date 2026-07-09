<?php
/**
 * Flight Booking Checkout - Customer Information
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 1: Customer and Passenger Information
 * Step 2: Payment (future)
 * Step 3: Confirmation (future)
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Flight Booking - Customer Information';

require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../lib/FlightSeatMap.php';
require_once __DIR__ . '/../models/FlightSeat.php';
require_once __DIR__ . '/../models/User.php';

$flightModel = new Flight();

// Ensure we have full student record (email, mobile_number) for contact form defaults
$userModel = new User();
$fullStudent = $userModel->readOne($student_id);
if ($fullStudent) {
    $student['email'] = $fullStudent['email'] ?? $student['email'] ?? '';
    $student['mobile_number'] = $fullStudent['mobile_number'] ?? '';
}
require_once __DIR__ . '/../includes/name_helper.php';
require_once __DIR__ . '/../includes/format_helpers.php';
$studentNameParts = parseStudentNameForFields($student['name'] ?? '');
// Contact defaults: only used when time is up (timer fills via JS). While time remains, fields stay empty.
$default_contact_first_name = $studentNameParts['first_name'];
$default_contact_last_name = $studentNameParts['last_name'];
$default_contact_email = $student['email'] ?? '';
$default_contact_phone_raw = $student['mobile_number'] ?? '';
$default_contact_phone_normalized = '';
if (!empty($default_contact_phone_raw)) {
    $raw = preg_replace('/[^0-9]/', '', $default_contact_phone_raw);
    if (strlen($raw) === 12 && substr($raw, 0, 2) === '63') $default_contact_phone_normalized = substr($raw, 2);
    elseif (strlen($raw) === 11 && substr($raw, 0, 1) === '0') $default_contact_phone_normalized = substr($raw, 1);
    else $default_contact_phone_normalized = $raw;
}
// Active faculty (for display only – confirmation PDF will also be sent to this email)
$activeFaculty = [];
$activeFacultyList = $userModel->readAll('faculty', 'active');
if (!empty($activeFacultyList)) {
    $activeFaculty = $activeFacultyList[0];
}

// Get booking parameters: from POST when returning from "Back to Edit" (trip summary), else from URL
$from_trip_summary = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['flight_id']) && (isset($_POST['passenger_first_name']) || isset($_POST['contact_first_name'])));
if ($from_trip_summary) {
    $flight_id = (int)$_POST['flight_id'];
    $return_flight_id = null;
    if (isset($_POST['return_flight_id']) && $_POST['return_flight_id'] !== '' && $_POST['return_flight_id'] !== '0') {
        $return_flight_id = (int)$_POST['return_flight_id'];
    }
    $adult_qty = isset($_POST['adult_qty']) ? (int)$_POST['adult_qty'] : 1;
    $child_qty = isset($_POST['child_qty']) ? (int)$_POST['child_qty'] : 0;
    $infant_qty = isset($_POST['infant_qty']) ? (int)$_POST['infant_qty'] : 0;
    $infant_lap_qty = isset($_POST['infant_lap_qty']) ? (int)$_POST['infant_lap_qty'] : ($infant_qty > 0 ? $infant_qty : 0);
    $infant_seat_qty = isset($_POST['infant_seat_qty']) ? (int)$_POST['infant_seat_qty'] : 0;
    $travel_class = isset($_POST['travel_class']) ? $_POST['travel_class'] : 'Economy';
    $trip_type = $return_flight_id ? 'round-trip' : 'one-way';
    // Build passenger list from POST so form stays filled
    $pf = isset($_POST['passenger_first_name']) ? $_POST['passenger_first_name'] : [];
    $passenger_list = [];
    $pt = isset($_POST['passenger_type']) ? $_POST['passenger_type'] : [];
    $ptitles = isset($_POST['passenger_title']) ? $_POST['passenger_title'] : [];
    $pmid = isset($_POST['passenger_middle_name']) ? $_POST['passenger_middle_name'] : [];
    $plast = isset($_POST['passenger_last_name']) ? $_POST['passenger_last_name'] : [];
    $pbd = isset($_POST['passenger_birth_day']) ? $_POST['passenger_birth_day'] : [];
    $pbm = isset($_POST['passenger_birth_month']) ? $_POST['passenger_birth_month'] : [];
    $pby = isset($_POST['passenger_birth_year']) ? $_POST['passenger_birth_year'] : [];
    $pnat = isset($_POST['passenger_nationality']) ? $_POST['passenger_nationality'] : [];
    $ppp = isset($_POST['passenger_passport_number']) ? $_POST['passenger_passport_number'] : [];
    $ppe = isset($_POST['passenger_passport_expiry']) ? $_POST['passenger_passport_expiry'] : [];
    $pseat = isset($_POST['passenger_seat']) ? $_POST['passenger_seat'] : [];
    $pst = isset($_POST['passenger_seat_type']) ? $_POST['passenger_seat_type'] : [];
    $psp = isset($_POST['passenger_seat_price']) ? $_POST['passenger_seat_price'] : [];
    $pseatr = isset($_POST['passenger_seat_return']) ? $_POST['passenger_seat_return'] : [];
    $pstr = isset($_POST['passenger_seat_type_return']) ? $_POST['passenger_seat_type_return'] : [];
    $pspr = isset($_POST['passenger_seat_price_return']) ? $_POST['passenger_seat_price_return'] : [];
    $ppwd = isset($_POST['passenger_pwd']) && is_array($_POST['passenger_pwd']) ? $_POST['passenger_pwd'] : [];
    for ($i = 0; $i < count($pf); $i++) {
        $type = isset($pt[$i]) ? $pt[$i] : 'Adult';
        $age_range = ($type === 'Adult') ? '18 years or older' : (($type === 'Child') ? '2-11 years' : 'Less than 2 years');
        $passenger_list[] = [
            'type' => $type,
            'age_range' => $age_range,
            'title' => isset($ptitles[$i]) ? $ptitles[$i] : '',
            'first_name' => isset($pf[$i]) ? $pf[$i] : '',
            'middle_name' => isset($pmid[$i]) ? $pmid[$i] : '',
            'last_name' => isset($plast[$i]) ? $plast[$i] : '',
            'birth_day' => isset($pbd[$i]) ? $pbd[$i] : '',
            'birth_month' => isset($pbm[$i]) ? $pbm[$i] : '',
            'birth_year' => isset($pby[$i]) ? $pby[$i] : '',
            'nationality' => isset($pnat[$i]) ? $pnat[$i] : '',
            'passport_number' => isset($ppp[$i]) ? $ppp[$i] : '',
            'passport_expiry' => isset($ppe[$i]) ? $ppe[$i] : '',
            'seat' => isset($pseat[$i]) ? $pseat[$i] : '',
            'seat_type' => isset($pst[$i]) ? $pst[$i] : '',
            'seat_price' => isset($psp[$i]) ? (float)$psp[$i] : 0,
            'seat_return' => isset($pseatr[$i]) ? $pseatr[$i] : '',
            'seat_type_return' => isset($pstr[$i]) ? $pstr[$i] : '',
            'seat_price_return' => isset($pspr[$i]) ? (float)$pspr[$i] : 0,
            'pwd' => isset($ppwd[$i]) && ($ppwd[$i] == '1' || $ppwd[$i] === 1)
        ];
    }
} else {
    $flight_id = isset($_GET['flight_id']) ? (int)$_GET['flight_id'] : null;
    $return_flight_id = null;
    if (isset($_GET['return_flight_id']) && $_GET['return_flight_id'] !== '' && $_GET['return_flight_id'] !== '0') {
        $return_flight_id = (int)$_GET['return_flight_id'];
    }
    $adult_qty = isset($_GET['adult_qty']) ? (int)$_GET['adult_qty'] : 1;
    $child_qty = isset($_GET['child_qty']) ? (int)$_GET['child_qty'] : 0;
    $infant_qty = isset($_GET['infant_qty']) ? (int)$_GET['infant_qty'] : 0;
    $infant_lap_qty = isset($_GET['infant_lap_qty']) ? (int)$_GET['infant_lap_qty'] : 0;
    $infant_seat_qty = isset($_GET['infant_seat_qty']) ? (int)$_GET['infant_seat_qty'] : 0;
    if ($infant_qty > 0 && $infant_lap_qty === 0 && $infant_seat_qty === 0) {
        $infant_lap_qty = $infant_qty;
        $infant_seat_qty = 0;
    }
    $travel_class = isset($_GET['travel_class']) ? $_GET['travel_class'] : 'Economy';
    $trip_type = isset($_GET['trip_type']) ? $_GET['trip_type'] : ($return_flight_id ? 'round-trip' : 'one-way');
    $passenger_list = [];
    for ($i = 0; $i < $adult_qty; $i++) {
        $passenger_list[] = ['type' => 'Adult', 'age_range' => '18 years or older'];
    }
    for ($i = 0; $i < $child_qty; $i++) {
        $passenger_list[] = ['type' => 'Child', 'age_range' => '2-11 years'];
    }
    for ($i = 0; $i < $infant_lap_qty; $i++) {
        $passenger_list[] = ['type' => 'Infant on Lap', 'age_range' => 'Less than 2 years'];
    }
    for ($i = 0; $i < $infant_seat_qty; $i++) {
        $passenger_list[] = ['type' => 'Infant on Seat', 'age_range' => 'Less than 2 years'];
    }
}
// Prefill checked bag when returning from trip summary
$checked_bag_add_kg_prefill = ($from_trip_summary && isset($_POST['checked_bag_add_kg'])) ? $_POST['checked_bag_add_kg'] : '';
$checked_bag_add_price_prefill = ($from_trip_summary && isset($_POST['checked_bag_add_price'])) ? (float)$_POST['checked_bag_add_price'] : 0;
$checked_bag_return_kg_prefill = ($from_trip_summary && isset($_POST['checked_bag_return_kg'])) ? $_POST['checked_bag_return_kg'] : '';
$checked_bag_return_price_prefill = ($from_trip_summary && isset($_POST['checked_bag_return_price'])) ? (float)$_POST['checked_bag_return_price'] : 0;

// Passengers who get a seat (adult + child + infants on seat; infants on lap do not get a seat)
$passengers_with_seat = [];
foreach ($passenger_list as $idx => $p) {
    $typeLower = strtolower($p['type']);
    if ($typeLower !== 'infant on lap' && $typeLower !== 'infant') {
        $passengers_with_seat[] = ['index' => $idx, 'type' => $p['type'], 'label' => 'Passenger ' . ($idx + 1) . ' (' . $p['type'] . ')'];
    }
}
// Load seat map from FLIGHT_SEAT (seats held by other sessions show as occupied)
$session_id_for_hold = session_id();
$flightSeatModel = new FlightSeat();
$outboundSeatMap = $flightSeatModel->getSeatMapForFlight($flight_id, $session_id_for_hold);
$seat_map_data = $outboundSeatMap['seats'];
$seat_map_layout = $outboundSeatMap['layout'];
if (empty($seat_map_data)) {
    $seat_map_data = FlightSeatMap::getSeatMap();
    $seat_map_layout = ['leftCols' => 3, 'rightCols' => 3];
}
$seat_map_json = json_encode($seat_map_data);
$seat_map_layout_json = json_encode($seat_map_layout);

$return_seat_map_data = [];
$return_seat_map_layout = ['leftCols' => 3, 'rightCols' => 3];
if ($return_flight_id) {
    $returnSeatMap = $flightSeatModel->getSeatMapForFlight($return_flight_id, $session_id_for_hold);
    $return_seat_map_data = $returnSeatMap['seats'];
    $return_seat_map_layout = $returnSeatMap['layout'];
    if (empty($return_seat_map_data)) {
        $return_seat_map_data = FlightSeatMap::getSeatMap();
        $return_seat_map_layout = ['leftCols' => 3, 'rightCols' => 3];
    }
}
$seat_map_json_return = json_encode($return_seat_map_data);
$seat_map_layout_json_return = json_encode($return_seat_map_layout);

$flight_economy_only_outbound = $flightModel->isEconomyOnly($flight_id);
$flight_economy_only_return = $return_flight_id ? $flightModel->isEconomyOnly($return_flight_id) : false;
$seat_legend = $flight_economy_only_outbound ? FlightSeatMap::getLegend() : FlightSeatMap::getLegendForMultiCabin();
$seat_legend_return = $flight_economy_only_return ? FlightSeatMap::getLegend() : FlightSeatMap::getLegendForMultiCabin();

// Validate required flight
if (!$flight_id) {
    header('Location: flight_results.php?error=No flight selected');
    exit();
}

// Get flight details
$outbound_flight = $flightModel->readOne($flight_id);
$return_flight = $return_flight_id ? $flightModel->readOne($return_flight_id) : null;

if (!$outbound_flight) {
    header('Location: flight_results.php?error=Flight not found');
    exit();
}

// Calculate total number of passengers
$total_passengers = $adult_qty + $child_qty + $infant_qty;

// Calculate price from flight data (use FLIGHT_FARE for selected cabin when available)
$base_fare = $flightModel->getPriceForFareClass($flight_id, $travel_class);
if ($base_fare === null) {
    $base_fare = (float)($outbound_flight['price'] ?? 12589.57);
}
$return_base_fare = 0;
if ($return_flight) {
    $return_base_fare = $flightModel->getPriceForFareClass($return_flight_id, $travel_class);
    if ($return_base_fare === null) {
        $return_base_fare = (float)($return_flight['price'] ?? $base_fare);
    }
}

// Tax and fees: 12% of price per person
$taxes_fees = $base_fare * 0.12; // 12% per passenger (outbound)
$return_taxes_fees = $return_flight ? ($return_base_fare * 0.12) : 0; // 12% per passenger (return)

// Price per passenger: Adult, Child, Infant on Seat = full fare; Infant on Lap = 30% of base fare
$price_per_passenger = $base_fare + $taxes_fees;
$return_price_per_passenger = $return_flight ? ($return_base_fare + $return_taxes_fees) : 0;
$infant_lap_base_outbound = $base_fare * 0.30; // 30% of adult base fare
$infant_lap_base_return = $return_flight ? ($return_base_fare * 0.30) : 0;
$infant_lap_price_outbound = $infant_lap_base_outbound * 1.12; // 30% base + 12% tax
$infant_lap_price_return = $return_flight ? ($infant_lap_base_return * 1.12) : 0;

// Total price = seated × full fare + infant on lap × (30% base + 12% tax)
$seated_count = $adult_qty + $child_qty + $infant_seat_qty;
$total_price = ($price_per_passenger + $return_price_per_passenger) * $seated_count
    + ($infant_lap_price_outbound + $infant_lap_price_return) * $infant_lap_qty;

// Checked bag add-on options: kg => price (PHP)
$checked_bag_addon_options = [2 => 300, 4 => 550, 6 => 800, 8 => 1050];

// PWD 20% discount: 20% of base price per passenger (base × 0.20 × 1.12 for tax on discounted base)
$base_price_per_seated = $base_fare + ($return_flight ? $return_base_fare : 0);
$base_price_per_infant_lap = $infant_lap_base_outbound + ($return_flight ? $infant_lap_base_return : 0);
$pwd_discount_per_seated = $base_price_per_seated * 0.20 * 1.12;
$pwd_discount_per_infant_lap = $base_price_per_infant_lap * 0.20 * 1.12;

// National (domestic) only: hide passport fields if both segments are within Philippines
$ph_airport_codes = ['BCD','BAG','BSO','TWT','USU','BXU','CGY','MPH','CYZ','CEB','CRK','CGM','CBO','DVO','DPL','DRP','DGT','GES','ILO','JOL','KLO','LAO','MNL','MRQ','WNP','OZC','PAG','PPS','RXS','SJI','IAO','SUG','TBH','TAC','TAG','TUG','VRC','ZAM'];
$ph_city_names = ['MANILA', 'CEBU', 'DAVAO', 'DARAGA', 'ILOILO', 'CAGAYAN', 'BORACAY', 'PALAWAN', 'PUERTO PRINCESA', 'BACOLOD', 'ZAMBOANGA', 'COTABATO', 'LEGAZPI', 'TACLOBAN', 'BUTUAN', 'PHILIPPINES'];
$is_ph_route = function($str) use ($ph_airport_codes, $ph_city_names) {
    $s = strtoupper($str ?? '');
    foreach ($ph_airport_codes as $c) { if (strpos($s, $c) !== false) return true; }
    foreach ($ph_city_names as $city) { if (strpos($s, $city) !== false) return true; }
    return false;
};
$is_national_only = $is_ph_route($outbound_flight['origin'] ?? '') && $is_ph_route($outbound_flight['destination'] ?? '');
if ($return_flight) {
    $is_national_only = $is_national_only && $is_ph_route($return_flight['origin'] ?? '') && $is_ph_route($return_flight['destination'] ?? '');
}

// Seat selection allowed only when flight departs more than 2 hours from now
$two_hours_sec = 2 * 3600;
$seat_selection_allowed_outbound = (strtotime($outbound_flight['departure_date'] ?? 'now') - time()) > $two_hours_sec;
$seat_selection_allowed_return = $return_flight && ((strtotime($return_flight['departure_date'] ?? 'now') - time()) > $two_hours_sec);

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-6">
    <!-- Progress Bar -->
    <div class="mb-8">
        <div class="flex items-center justify-center mb-4">
            <div class="flex items-center space-x-2">
                <!-- Step 1: Search -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Search</span>
                </div>
                <div class="w-12 h-1 bg-green-500"></div>
                
                <!-- Step 2: Results -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Results</span>
                </div>
                <div class="w-12 h-1 bg-indigo-600"></div>
                
                <!-- Step 3: Booking Details -->
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                        3
                    </div>
                    <span class="ml-2 font-medium text-indigo-600">Booking Details</span>
                </div>
                <div class="w-12 h-1 bg-gray-300"></div>
                
                <!-- Step 4: Trip Summary -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                        4
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Trip Summary</span>
                </div>
                <div class="w-12 h-1 bg-gray-300"></div>
                
                <!-- Step 5: Confirm Booking -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                        5
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Confirm Booking</span>
                </div>
                <div class="w-12 h-1 bg-gray-300"></div>
                
                <!-- Step 6: E-Ticket -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                        6
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">E-Ticket</span>
                </div>
            </div>
        </div>
    </div>

    <?php
    $checkout_error = isset($_GET['error']) ? trim($_GET['error']) : '';
    if ($checkout_error === 'duplicate_seat' || $checkout_error === 'duplicate_seat_return'): ?>
    <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg text-red-800">
        <p class="font-medium">Duplicate seat selection.</p>
        <p class="text-sm mt-1">Each passenger must have a different seat. Please select a unique seat for each passenger and try again.</p>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column: Forms -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Passenger Details Form -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="mb-4">
                    <div class="flex items-center space-x-2 mb-2">
                        <span class="text-2xl">✈️</span>
                        <h2 class="text-xl font-bold text-gray-800">Passenger Details</h2>
                    </div>
                    
                    <!-- Passenger Quantities and Travel Class Display -->
                    <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600 mb-1">Passengers</p>
                                <p class="font-semibold text-blue-900">
                                    <?php 
                                    $summary_parts = [];
                                    if ($adult_qty > 0) $summary_parts[] = $adult_qty . ' Adult' . ($adult_qty > 1 ? 's' : '');
                                    if ($child_qty > 0) $summary_parts[] = $child_qty . ' Child' . ($child_qty > 1 ? 'ren' : '');
                                    if ($infant_qty > 0) $summary_parts[] = $infant_qty . ' Infant' . ($infant_qty > 1 ? 's' : '');
                                    echo htmlspecialchars(implode(', ', $summary_parts));
                                    ?>
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600 mb-1">Travel Class</p>
                                <p class="font-semibold text-blue-900"><?php echo htmlspecialchars($travel_class); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <p class="text-sm text-gray-600 mt-1">Passenger details must match your passport or photo ID</p>
                    <p class="text-sm text-red-600 mt-2">*Required field</p>
                </div>

                <form method="POST" action="flight_trip_summary.php" id="checkoutForm" autocomplete="off">
                    <script>
                    window.BC_RESERVA_STUDENT_CONTACT = {
                        first_name: <?php echo json_encode($default_contact_first_name); ?>,
                        last_name: <?php echo json_encode($default_contact_last_name); ?>,
                        email: <?php echo json_encode($default_contact_email); ?>,
                        phone: <?php echo json_encode($default_contact_phone_normalized); ?>,
                        country: 'Philippines'
                    };
                    </script>
                    <input type="hidden" name="flight_id" value="<?php echo $flight_id; ?>">
                    <input type="hidden" name="return_flight_id" id="return_flight_id_input" value="<?php echo ($return_flight_id && $return_flight_id > 0) ? $return_flight_id : ''; ?>">
                    <input type="hidden" name="adult_qty" value="<?php echo $adult_qty; ?>">
                    <input type="hidden" name="child_qty" value="<?php echo $child_qty; ?>">
                    <input type="hidden" name="infant_qty" value="<?php echo $infant_qty; ?>">
                    <input type="hidden" name="infant_lap_qty" value="<?php echo $infant_lap_qty; ?>">
                    <input type="hidden" name="infant_seat_qty" value="<?php echo $infant_seat_qty; ?>">
                    <input type="hidden" name="travel_class" value="<?php echo htmlspecialchars($travel_class); ?>">

                    <!-- Passenger Forms -->
                    <div id="passenger_forms_container">
                        <?php foreach ($passenger_list as $index => $passenger): ?>
                            <div class="mb-4 border border-gray-300 rounded-lg overflow-hidden">
                                <!-- Passenger Header (Collapsible) -->
                                <div class="bg-gray-50 px-4 py-3 border-b border-gray-300 cursor-pointer passenger-header" 
                                     onclick="togglePassengerSection(<?php echo $index; ?>)"
                                     data-passenger-index="<?php echo $index; ?>">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-3">
                                            <h4 class="text-lg font-semibold text-gray-800">
                                                Passenger <?php echo $index + 1; ?>: <?php echo htmlspecialchars($passenger['type']); ?>
                                            </h4>
                                            <span class="text-sm text-gray-500">(<?php echo htmlspecialchars($passenger['age_range']); ?>)</span>
                                        </div>
                                        <div class="flex items-center space-x-3">
                                            <span id="passenger_status_<?php echo $index; ?>" 
                                                  class="px-3 py-1 rounded-full text-xs font-medium bg-gray-200 text-gray-700">
                                                Not completed
                                            </span>
                                            <button type="button" class="text-gray-500 hover:text-gray-700 focus:outline-none">
                                                <svg id="passenger_toggle_<?php echo $index; ?>" 
                                                     class="w-5 h-5 transform transition-transform" 
                                                     fill="none" 
                                                     stroke="currentColor" 
                                                     viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Passenger Form Content (Collapsible) -->
                                <div id="passenger_content_<?php echo $index; ?>" class="passenger-content hidden">
                                    <div class="p-4">
                                        <p class="text-sm text-red-600 mb-4">*Required field</p>
                                        
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <input type="hidden" name="passenger_type[]" value="<?php echo htmlspecialchars($passenger['type']); ?>">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Title <span class="text-red-600">*</span>
                                        </label>
                                        <select name="passenger_title[]"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                            <option value="">Select Title</option>
                                            <option value="Mr" <?php echo (isset($passenger['title']) && $passenger['title'] === 'Mr') ? 'selected' : ''; ?>>Mr</option>
                                            <option value="Ms" <?php echo (isset($passenger['title']) && $passenger['title'] === 'Ms') ? 'selected' : ''; ?>>Ms</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            First name <span class="text-red-600">*</span>
                                        </label>
                                        <input type="text" name="passenger_first_name[]"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                               value="<?php echo htmlspecialchars($passenger['first_name'] ?? ''); ?>">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Middle name <span class="text-gray-500 text-xs">(optional)</span>
                                        </label>
                                        <input type="text" name="passenger_middle_name[]"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                               value="<?php echo htmlspecialchars($passenger['middle_name'] ?? ''); ?>">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Last name <span class="text-red-600">*</span>
                                        </label>
                                        <input type="text" name="passenger_last_name[]"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                               value="<?php echo htmlspecialchars($passenger['last_name'] ?? ''); ?>">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Date of birth <span class="text-red-600">*</span>
                                        </label>
                                        <div class="grid grid-cols-3 gap-2">
                                            <input type="number" name="passenger_birth_day[]" id="passenger_birth_day_<?php echo $index; ?>" min="1" max="31"
                                                   placeholder="DD"
                                                   value="<?php echo htmlspecialchars($passenger['birth_day'] ?? ''); ?>"
                                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 dob-input"
                                                   data-passenger-index="<?php echo $index; ?>"
                                                   data-passenger-type="<?php echo htmlspecialchars($passenger['type']); ?>">
                                            <select name="passenger_birth_month[]" id="passenger_birth_month_<?php echo $index; ?>"
                                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 dob-input"
                                                    data-passenger-index="<?php echo $index; ?>"
                                                    data-passenger-type="<?php echo htmlspecialchars($passenger['type']); ?>">
                                                <option value="">Month</option>
                                                <?php
                                                $months = ['01'=>'January','02'=>'February','03'=>'March','04'=>'April','05'=>'May','06'=>'June','07'=>'July','08'=>'August','09'=>'September','10'=>'October','11'=>'November','12'=>'December'];
                                                $sel_month = $passenger['birth_month'] ?? '';
                                                foreach ($months as $mv => $mn): ?>
                                                <option value="<?php echo $mv; ?>" <?php echo $sel_month === $mv ? 'selected' : ''; ?>><?php echo $mn; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="number" name="passenger_birth_year[]" id="passenger_birth_year_<?php echo $index; ?>" min="1900" max="<?php echo date('Y'); ?>"
                                                   placeholder="YYYY"
                                                   value="<?php echo htmlspecialchars($passenger['birth_year'] ?? ''); ?>"
                                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 dob-input"
                                                   data-passenger-index="<?php echo $index; ?>"
                                                   data-passenger-type="<?php echo htmlspecialchars($passenger['type']); ?>">
                                        </div>
                                        <div id="dob_error_<?php echo $index; ?>" class="mt-1 text-sm text-red-600 hidden"></div>
                                        <p class="mt-1 text-xs text-gray-500">
                                            <?php if ($passenger['type'] === 'Adult'): ?>
                                                Must be 18 years or older
                                            <?php elseif ($passenger['type'] === 'Child'): ?>
                                                Must be 2-11 years old
                                            <?php elseif ($passenger['type'] === 'Infant on Lap'): ?>
                                                Must be less than 2 years old (no seat)
                                            <?php elseif ($passenger['type'] === 'Infant on Seat'): ?>
                                                Must be less than 2 years old (with seat)
                                            <?php else: ?>
                                                Must be less than 2 years old
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Nationality <span class="text-red-600">*</span>
                                        </label>
                                        <select name="passenger_nationality[]"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                            <option value="">Select</option>
                                            <?php $sel_nat = $passenger['nationality'] ?? 'Philippines'; ?>
                                            <option value="Philippines" <?php echo $sel_nat === 'Philippines' ? 'selected' : ''; ?>>Philippines</option>
                                            <option value="United States" <?php echo $sel_nat === 'United States' ? 'selected' : ''; ?>>United States</option>
                                            <option value="United Kingdom" <?php echo $sel_nat === 'United Kingdom' ? 'selected' : ''; ?>>United Kingdom</option>
                                            <option value="Canada" <?php echo $sel_nat === 'Canada' ? 'selected' : ''; ?>>Canada</option>
                                            <option value="Australia" <?php echo $sel_nat === 'Australia' ? 'selected' : ''; ?>>Australia</option>
                                            <option value="Japan" <?php echo $sel_nat === 'Japan' ? 'selected' : ''; ?>>Japan</option>
                                            <option value="Singapore" <?php echo $sel_nat === 'Singapore' ? 'selected' : ''; ?>>Singapore</option>
                                            <option value="Malaysia" <?php echo $sel_nat === 'Malaysia' ? 'selected' : ''; ?>>Malaysia</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Passenger Type
                                        </label>
                                        <input type="text" 
                                               id="passenger_type_display_<?php echo $index; ?>"
                                               value="<?php echo htmlspecialchars($passenger['type']); ?>"
                                               disabled
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100 text-gray-600 cursor-not-allowed">
                                        <p class="mt-1 text-xs text-gray-500">Auto-derived from date of birth</p>
                                    </div>
                                    <?php if (!$is_national_only): ?>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Passport Number <span class="text-gray-500 text-xs">(optional, simulator only)</span>
                                        </label>
                                        <input type="text" name="passenger_passport_number[]"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                               placeholder="e.g. A12345678"
                                               value="<?php echo htmlspecialchars($passenger['passport_number'] ?? ''); ?>">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Passport Expiry Date <span class="text-gray-500 text-xs">(optional)</span>
                                        </label>
                                        <input type="date" name="passenger_passport_expiry[]"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                               value="<?php echo htmlspecialchars($passenger['passport_expiry'] ?? ''); ?>">
                                    </div>
                                    <?php else: ?>
                                    <input type="hidden" name="passenger_passport_number[]" value="">
                                    <input type="hidden" name="passenger_passport_expiry[]" value="">
                                    <?php endif; ?>
                                    <div class="mt-4 pt-3 border-t border-gray-200">
                                        <input type="hidden" name="passenger_pwd[<?php echo $index; ?>]" value="0">
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" name="passenger_pwd[<?php echo $index; ?>]" value="1"
                                                   <?php echo !empty($passenger['pwd']) ? 'checked' : ''; ?>
                                                   class="pwd-checkbox w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"
                                                   data-passenger-index="<?php echo $index; ?>">
                                            <span class="text-sm text-gray-700">I am Person with Disability</span>
                                        </label>
                                        <p class="text-xs text-gray-500 mt-1 ml-6">Check if this passenger is PWD — 20% discount on base price</p>
                                        <div id="pwd_id_container_<?php echo $index; ?>" class="pwd-id-container mt-3 ml-6 hidden">
                                            <label class="block text-sm font-medium text-gray-700 mb-1">PWD ID Number</label>
                                            <input type="text" name="passenger_pwd_id[<?php echo $index; ?>]" value="<?php echo htmlspecialchars($passenger['pwd_id'] ?? ''); ?>"
                                                   class="pwd-id-input w-full max-w-xs px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                                   placeholder="e.g. 1234-567890">
                                        </div>
                                    </div>
                                        </div>
                                        <?php if ($is_national_only): ?>
                                        <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-md">
                                            <p class="text-sm text-blue-800">
                                                <strong>Note:</strong> Passport not required for domestic flights
                                            </p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Add-ons Section -->
                    <div class="mt-8 pt-6 border-t border-gray-300">
                        <h3 class="text-lg font-bold text-gray-800 mb-4">Add-ons</h3>
                        
                        <!-- Select seats (only when flight departs more than 2 hours from now) -->
                        <?php if (!empty($passengers_with_seat)): ?>
                        <?php if ($seat_selection_allowed_outbound): ?>
                        <button type="button" id="add_seat_btn" class="mb-4 px-4 py-2 border border-indigo-600 text-indigo-600 rounded-lg hover:bg-indigo-50 font-medium text-sm inline-flex items-center gap-2">
                            <span>💺</span>
                            <span id="add_seat_btn_text">+ Add seat <?php echo $return_flight ? '(Outbound)' : ''; ?></span>
                        </button>
                        <div id="seat_selection_block" class="mb-6" style="display: none;">
                            <div class="mb-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <span class="text-2xl">💺</span>
                                    <h4 class="text-lg font-semibold text-gray-800">Select seats <?php echo $return_flight ? '(Outbound)' : ''; ?></h4>
                                </div>
                                <p class="text-sm text-gray-600">Choose a seat for each passenger. Seat fee is optional (simulator).</p>
                            </div>

                            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                                <!-- Legend -->
                                <div class="xl:col-span-1 space-y-4">
                                    <h3 class="font-semibold text-gray-800">Seat types</h3>
                                    <div class="space-y-2">
                                        <?php foreach ($seat_legend['seat_types'] as $st): ?>
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded <?php echo $st['color']; ?> border border-gray-300"></span>
                                            <span class="text-sm text-gray-700"><?php echo htmlspecialchars($st['label']); ?></span>
                                            <span class="text-sm font-medium text-gray-800"><?php echo ($st['price'] > 0) ? '₱ ' . number_format($st['price'], 2) : 'Included'; ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <h3 class="font-semibold text-gray-800 pt-2">Indicators</h3>
                                    <div class="space-y-2 text-sm text-gray-700">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded bg-indigo-800 flex items-center justify-center text-white text-xs">👤</span>
                                            <span>Occupied</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded flex items-center justify-center text-indigo-800 text-xs" title="Occupied by infant">👶</span>
                                            <span>Occupied (infant)</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-lg" title="Emergency exit">🚪</span>
                                            <span>Emergency exit</span>
                                        </div>
                                    </div>

                                    <!-- Seat Summary -->
                                    <div class="bg-sky-50 border border-sky-200 rounded-lg p-4 mt-4">
                                        <h3 class="font-semibold text-gray-800 mb-2">Seat summary</h3>
                                        <div id="seat_summary_list" class="space-y-2">
                                            <?php foreach ($passengers_with_seat as $pw): ?>
                                            <div class="flex items-center justify-between gap-2 text-sm" data-passenger-index="<?php echo $pw['index']; ?>">
                                                <span class="font-medium text-gray-800"><?php echo htmlspecialchars($pw['label']); ?></span>
                                                <div class="flex items-center gap-2">
                                                    <span id="seat_display_<?php echo $pw['index']; ?>" class="text-gray-500">+ Select seat</span>
                                                    <button type="button" class="seat-select-btn text-indigo-600 hover:text-indigo-800 font-medium text-xs" data-passenger-index="<?php echo $pw['index']; ?>" data-passenger-type="<?php echo htmlspecialchars($pw['type']); ?>">Select</button>
                                                    <button type="button" class="seat-remove-btn text-red-600 hover:text-red-800 font-medium text-xs hidden" data-passenger-index="<?php echo $pw['index']; ?>">Remove</button>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <p class="text-xs text-sky-700 mt-3">Guests with no pre-selected seat will be randomly assigned at check-in.</p>
                                        <div class="mt-2 pt-2 border-t border-sky-200">
                                            <div class="flex justify-between text-sm">
                                                <span>Seat fees</span>
                                                <span id="seat_fees_display">₱ 0.00</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Seat map -->
                                <div class="xl:col-span-2">
                                    <div class="bg-white border border-gray-200 rounded-lg p-4 overflow-x-auto">
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="text-base font-semibold text-gray-700">Cabin</span>
                                            <span id="seat_map_columns_label" class="text-sm text-gray-500">A–C &nbsp;|&nbsp; D–F</span>
                                        </div>
                                        <div class="flex gap-4 text-sm text-gray-500 mb-2">
                                            <span>Front</span>
                                            <span>Middle</span>
                                            <span>Rear</span>
                                        </div>
                                        <div id="seat_map_container" class="inline-block min-w-[320px]">
                                            <div id="seat_map_header" class="flex gap-2 mb-2 items-center">
                                                <span class="w-10 min-w-[2.5rem] flex-shrink-0 text-center text-sm font-medium text-gray-600"></span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">A</span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">B</span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">C</span>
                                                <span class="w-4 flex-shrink-0"></span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">D</span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">E</span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">F</span>
                                            </div>
                                            <div id="seat_map_grid" class="space-y-1 max-h-[32rem] overflow-y-auto pr-1"></div>
                                        </div>
                                        <p id="seat_map_message" class="text-sm text-gray-500 mt-2 hidden">Click "Select" next to a passenger, then click an available seat.</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Hidden inputs for seat assignment (outbound) -->
                            <?php
                            foreach ($passenger_list as $idx => $p):
                                $typeLower = strtolower($p['type']);
                                $seatVal = isset($p['seat']) ? htmlspecialchars($p['seat']) : '';
                                $seatTypeVal = isset($p['seat_type']) ? htmlspecialchars($p['seat_type']) : '';
                                $seatPriceVal = isset($p['seat_price']) ? (float)$p['seat_price'] : 0;
                                if ($typeLower === 'infant on lap') {
                                    echo '<input type="hidden" name="passenger_seat[]" value="">';
                                    echo '<input type="hidden" name="passenger_seat_type[]" value="">';
                                    echo '<input type="hidden" name="passenger_seat_price[]" value="0">';
                                } else {
                                    echo '<input type="hidden" name="passenger_seat[]" id="input_passenger_seat_' . $idx . '" value="' . $seatVal . '">';
                                    echo '<input type="hidden" name="passenger_seat_type[]" id="input_passenger_seat_type_' . $idx . '" value="' . $seatTypeVal . '">';
                                    echo '<input type="hidden" name="passenger_seat_price[]" id="input_passenger_seat_price_' . $idx . '" value="' . $seatPriceVal . '">';
                                }
                            endforeach;
                            ?>
                        </div>
                        <?php else: ?>
                        <div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-lg">
                            <p class="text-sm text-amber-800"><strong>Seat selection closed.</strong> Seats can only be selected until 2 hours before departure. This flight departs in less than 2 hours; seats will be assigned at check-in.</p>
                        </div>
                        <?php
                        foreach ($passenger_list as $idx => $p):
                            $typeLower = strtolower($p['type']);
                            $seatVal = isset($p['seat']) ? htmlspecialchars($p['seat']) : '';
                            $seatTypeVal = isset($p['seat_type']) ? htmlspecialchars($p['seat_type']) : '';
                            $seatPriceVal = isset($p['seat_price']) ? (float)$p['seat_price'] : 0;
                            if ($typeLower === 'infant on lap') {
                                echo '<input type="hidden" name="passenger_seat[]" value="">';
                                echo '<input type="hidden" name="passenger_seat_type[]" value="">';
                                echo '<input type="hidden" name="passenger_seat_price[]" value="0">';
                            } else {
                                echo '<input type="hidden" name="passenger_seat[]" id="input_passenger_seat_' . $idx . '" value="' . $seatVal . '">';
                                echo '<input type="hidden" name="passenger_seat_type[]" id="input_passenger_seat_type_' . $idx . '" value="' . $seatTypeVal . '">';
                                echo '<input type="hidden" name="passenger_seat_price[]" id="input_passenger_seat_price_' . $idx . '" value="' . $seatPriceVal . '">';
                            }
                        endforeach;
                        ?>
                        <?php endif; ?>

                        <?php if ($return_flight && !empty($passengers_with_seat)): ?>
                        <?php if ($seat_selection_allowed_return): ?>
                        <button type="button" id="add_seat_return_btn" class="mb-4 px-4 py-2 border border-green-600 text-green-700 rounded-lg hover:bg-green-50 font-medium text-sm inline-flex items-center gap-2">
                            <span>💺</span>
                            <span id="add_seat_return_btn_text">+ Add seat (Return)</span>
                        </button>
                        <div id="seat_selection_block_return" class="mb-6" style="display: none;">
                            <div class="mb-4">
                                <div class="flex items-center space-x-2 mb-2">
                                    <span class="text-2xl">💺</span>
                                    <h4 class="text-lg font-semibold text-gray-800">Select seats (Return)</h4>
                                </div>
                                <p class="text-sm text-gray-600">Choose a seat for each passenger on the return flight.</p>
                            </div>
                            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                                <div class="xl:col-span-1 space-y-4">
                                    <h3 class="font-semibold text-gray-800">Seat types</h3>
                                    <div class="space-y-2">
                                        <?php foreach ($seat_legend_return['seat_types'] as $st): ?>
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded <?php echo $st['color']; ?> border border-gray-300"></span>
                                            <span class="text-sm text-gray-700"><?php echo htmlspecialchars($st['label']); ?></span>
                                            <span class="text-sm font-medium text-gray-800"><?php echo ($st['price'] > 0) ? '₱ ' . number_format($st['price'], 2) : 'Included'; ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="bg-sky-50 border border-sky-200 rounded-lg p-4 mt-4">
                                        <h3 class="font-semibold text-gray-800 mb-2">Return seat summary</h3>
                                        <div id="seat_summary_list_return" class="space-y-2">
                                            <?php foreach ($passengers_with_seat as $pw): ?>
                                            <div class="flex items-center justify-between gap-2 text-sm" data-passenger-index="<?php echo $pw['index']; ?>">
                                                <span class="font-medium text-gray-800"><?php echo htmlspecialchars($pw['label']); ?></span>
                                                <div class="flex items-center gap-2">
                                                    <span id="seat_display_return_<?php echo $pw['index']; ?>" class="text-gray-500">+ Select seat</span>
                                                    <button type="button" class="seat-select-btn-return text-green-600 hover:text-green-800 font-medium text-xs" data-passenger-index="<?php echo $pw['index']; ?>" data-passenger-type="<?php echo htmlspecialchars($pw['type']); ?>">Select</button>
                                                    <button type="button" class="seat-remove-btn-return text-red-600 hover:text-red-800 font-medium text-xs hidden" data-passenger-index="<?php echo $pw['index']; ?>">Remove</button>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="mt-2 pt-2 border-t border-sky-200">
                                            <div class="flex justify-between text-sm">
                                                <span>Return seat fees</span>
                                                <span id="seat_fees_display_return">₱ 0.00</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="xl:col-span-2">
                                    <div class="bg-white border border-gray-200 rounded-lg p-4 overflow-x-auto">
                                        <div class="flex justify-between items-center mb-2">
                                            <span class="text-base font-semibold text-gray-700">Cabin (Return)</span>
                                            <span id="seat_map_columns_label_return" class="text-sm text-gray-500">A–C &nbsp;|&nbsp; D–F</span>
                                        </div>
                                        <div class="flex gap-4 text-sm text-gray-500 mb-2">
                                            <span>Front</span>
                                            <span>Middle</span>
                                            <span>Rear</span>
                                        </div>
                                        <div id="seat_map_container_return" class="inline-block min-w-[320px]">
                                            <div id="seat_map_header_return" class="flex gap-2 mb-2 items-center">
                                                <span class="w-10 min-w-[2.5rem] flex-shrink-0 text-center text-sm font-medium text-gray-600"></span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">A</span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">B</span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">C</span>
                                                <span class="w-4 flex-shrink-0"></span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">D</span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">E</span>
                                                <span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">F</span>
                                            </div>
                                            <div id="seat_map_grid_return" class="space-y-1 max-h-[32rem] overflow-y-auto pr-1"></div>
                                        </div>
                                        <p id="seat_map_message_return" class="text-sm text-gray-500 mt-2 hidden">Click "Select" next to a passenger, then click an available seat.</p>
                                    </div>
                                </div>
                            </div>
                            <?php
                            foreach ($passenger_list as $idx => $p):
                                $seatRetVal = isset($p['seat_return']) ? htmlspecialchars($p['seat_return']) : '';
                                $seatRetTypeVal = isset($p['seat_type_return']) ? htmlspecialchars($p['seat_type_return']) : '';
                                $seatRetPriceVal = isset($p['seat_price_return']) ? (float)$p['seat_price_return'] : 0;
                                if (strtolower($p['type']) === 'infant') {
                                    echo '<input type="hidden" name="passenger_seat_return[]" value="">';
                                    echo '<input type="hidden" name="passenger_seat_type_return[]" value="">';
                                    echo '<input type="hidden" name="passenger_seat_price_return[]" value="0">';
                                } else {
                                    echo '<input type="hidden" name="passenger_seat_return[]" id="input_passenger_seat_return_' . $idx . '" value="' . $seatRetVal . '">';
                                    echo '<input type="hidden" name="passenger_seat_type_return[]" id="input_passenger_seat_type_return_' . $idx . '" value="' . $seatRetTypeVal . '">';
                                    echo '<input type="hidden" name="passenger_seat_price_return[]" id="input_passenger_seat_price_return_' . $idx . '" value="' . $seatRetPriceVal . '">';
                                }
                            endforeach;
                            ?>
                        </div>
                        <?php else: ?>
                        <div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-lg">
                            <p class="text-sm text-amber-800"><strong>Return seat selection closed.</strong> Seats can only be selected until 2 hours before departure. Return flight departs in less than 2 hours; seats will be assigned at check-in.</p>
                        </div>
                        <?php
                        foreach ($passenger_list as $idx => $p):
                            $typeLower = strtolower($p['type']);
                            $seatRetVal = isset($p['seat_return']) ? htmlspecialchars($p['seat_return']) : '';
                            $seatRetTypeVal = isset($p['seat_type_return']) ? htmlspecialchars($p['seat_type_return']) : '';
                            $seatRetPriceVal = isset($p['seat_price_return']) ? (float)$p['seat_price_return'] : 0;
                            if ($typeLower === 'infant on lap') {
                                echo '<input type="hidden" name="passenger_seat_return[]" value="">';
                                echo '<input type="hidden" name="passenger_seat_type_return[]" value="">';
                                echo '<input type="hidden" name="passenger_seat_price_return[]" value="0">';
                            } else {
                                echo '<input type="hidden" name="passenger_seat_return[]" id="input_passenger_seat_return_' . $idx . '" value="' . $seatRetVal . '">';
                                echo '<input type="hidden" name="passenger_seat_type_return[]" id="input_passenger_seat_type_return_' . $idx . '" value="' . $seatRetTypeVal . '">';
                                echo '<input type="hidden" name="passenger_seat_price_return[]" id="input_passenger_seat_price_return_' . $idx . '" value="' . $seatRetPriceVal . '">';
                            }
                        endforeach;
                        ?>
                        <?php endif; ?>
                        <?php endif; ?>
                        <?php endif; ?>

                        <!-- Baggage -->
                        <div class="bg-white border border-gray-200 rounded-lg p-4 mb-4">
                            <div class="flex items-center space-x-2 mb-3">
                                <span class="text-2xl">🧳</span>
                                <h4 class="text-lg font-semibold text-gray-800">Baggage</h4>
                            </div>
                            <p class="text-sm text-gray-600 mb-4">Add your check-in baggage now to avoid airport baggage counter prices.</p>

                            <?php
                            $cabin_out = isset($outbound_flight['cabin_baggage_kg']) ? (int)$outbound_flight['cabin_baggage_kg'] : null;
                            $checked_out = isset($outbound_flight['checked_baggage_kg']) ? (int)$outbound_flight['checked_baggage_kg'] : null;
                            $cabin_ret = $return_flight ? (isset($return_flight['cabin_baggage_kg']) ? (int)$return_flight['cabin_baggage_kg'] : null) : null;
                            $checked_ret = $return_flight ? (isset($return_flight['checked_baggage_kg']) ? (int)$return_flight['checked_baggage_kg'] : null) : null;
                            ?>
                            <div class="grid grid-cols-1 <?php echo $return_flight ? 'md:grid-cols-2' : ''; ?> gap-4 mb-4">
                                <!-- Outbound baggage (separate layout) -->
                                <div class="bg-blue-50/50 border border-blue-200 rounded-lg p-4">
                                    <p class="text-sm font-semibold text-blue-900 mb-3 flex items-center gap-2">
                                        <span>✈️</span> Outbound: <?php echo htmlspecialchars($outbound_flight['origin']); ?> → <?php echo htmlspecialchars($outbound_flight['destination']); ?>
                                    </p>
                                    <div class="space-y-3">
                                        <div class="flex items-start gap-3 bg-white rounded-lg p-3 border border-gray-200">
                                            <span class="text-gray-600 mt-0.5">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                            </span>
                                            <div class="flex-1">
                                                <span class="font-medium text-gray-800">1pc hand-carry bag</span>
                                                <p class="text-sm text-gray-500 mt-0.5"><?php if ($cabin_out > 0): ?>Max. weight of <?php echo $cabin_out; ?>kg<?php else: ?>Not included<?php endif; ?></p>
                                                <?php if ($cabin_out > 0): ?><span class="inline-block mt-1 px-2 py-0.5 text-xs bg-blue-100 text-blue-800 rounded">Included</span><?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="flex items-start gap-3 bg-white rounded-lg p-3 border border-gray-200">
                                            <span class="text-gray-600 mt-0.5">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                            </span>
                                            <div class="flex-1">
                                                <span class="font-medium text-gray-800">1pc checked baggage</span>
                                                <p class="text-sm text-gray-500 mt-0.5"><?php if ($checked_out > 0): ?>Max. weight of <?php echo $checked_out; ?>kg<?php else: ?>Not included<?php endif; ?></p>
                                                <?php if ($checked_out > 0): ?><span class="inline-block mt-1 px-2 py-0.5 text-xs bg-blue-100 text-blue-800 rounded">Included</span><?php else: ?><span class="inline-block mt-1 px-2 py-0.5 text-xs bg-red-100 text-red-800 rounded">Not included</span><?php endif; ?>
                                            </div>
                                        </div>
                                        <!-- Add bags (Outbound) - separate layout -->
                                        <div class="mt-3 pt-3 border-t border-gray-200">
                                            <button type="button" id="add_bags_outbound_btn" class="text-indigo-600 hover:text-indigo-800 font-medium text-sm">+ Add bags (Outbound)</button>
                                            <div id="checked_bag_add_block_outbound" class="mt-3 space-y-2" style="display: none;">
                                                <label class="block text-sm font-medium text-gray-700">Add checked bag (weight & price)</label>
                                                <select id="checked_bag_add_kg" name="checked_bag_add_kg" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                                                    <option value="">— Select weight —</option>
                                                    <?php foreach ($checked_bag_addon_options as $kg => $price): ?>
                                                        <option value="<?php echo $kg; ?>" data-price="<?php echo $price; ?>" <?php echo ($checked_bag_add_kg_prefill !== '' && (string)$kg === (string)$checked_bag_add_kg_prefill) ? 'selected' : ''; ?>><?php echo $kg; ?> kg — ₱ <?php echo number_format($price, 2); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <input type="hidden" name="checked_bag_add_price" id="checked_bag_add_price" value="<?php echo $checked_bag_add_price_prefill; ?>">
                                                <p id="checked_bag_add_display" class="text-xs text-gray-600"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php if ($return_flight): ?>
                                <!-- Return baggage (separate layout) -->
                                <div class="bg-amber-50/50 border border-amber-200 rounded-lg p-4">
                                    <p class="text-sm font-semibold text-amber-900 mb-3 flex items-center gap-2">
                                        <span>✈️</span> Return: <?php echo htmlspecialchars($return_flight['origin']); ?> → <?php echo htmlspecialchars($return_flight['destination']); ?>
                                    </p>
                                    <div class="space-y-3">
                                        <div class="flex items-start gap-3 bg-white rounded-lg p-3 border border-gray-200">
                                            <span class="text-gray-600 mt-0.5">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                            </span>
                                            <div class="flex-1">
                                                <span class="font-medium text-gray-800">1pc hand-carry bag</span>
                                                <p class="text-sm text-gray-500 mt-0.5"><?php if ($cabin_ret > 0): ?>Max. weight of <?php echo $cabin_ret; ?>kg<?php else: ?>Not included<?php endif; ?></p>
                                                <?php if ($cabin_ret > 0): ?><span class="inline-block mt-1 px-2 py-0.5 text-xs bg-blue-100 text-blue-800 rounded">Included</span><?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="flex items-start gap-3 bg-white rounded-lg p-3 border border-gray-200">
                                            <span class="text-gray-600 mt-0.5">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                            </span>
                                            <div class="flex-1">
                                                <span class="font-medium text-gray-800">1pc checked baggage</span>
                                                <p class="text-sm text-gray-500 mt-0.5"><?php if ($checked_ret > 0): ?>Max. weight of <?php echo $checked_ret; ?>kg<?php else: ?>Not included<?php endif; ?></p>
                                                <?php if ($checked_ret > 0): ?><span class="inline-block mt-1 px-2 py-0.5 text-xs bg-blue-100 text-blue-800 rounded">Included</span><?php else: ?><span class="inline-block mt-1 px-2 py-0.5 text-xs bg-red-100 text-red-800 rounded">Not included</span><?php endif; ?>
                                            </div>
                                        </div>
                                        <!-- Add bags (Return) - separate layout -->
                                        <div class="mt-3 pt-3 border-t border-gray-200">
                                            <button type="button" id="add_bags_return_btn" class="text-indigo-600 hover:text-indigo-800 font-medium text-sm">+ Add bags (Return)</button>
                                            <div id="checked_bag_add_block_return" class="mt-3 space-y-2" style="display: none;">
                                                <label class="block text-sm font-medium text-gray-700">Add checked bag (weight & price)</label>
                                                <select id="checked_bag_return_kg" name="checked_bag_return_kg" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                                                    <option value="">— Select weight —</option>
                                                    <?php foreach ($checked_bag_addon_options as $kg => $price): ?>
                                                        <option value="<?php echo $kg; ?>" data-price="<?php echo $price; ?>" <?php echo ($checked_bag_return_kg_prefill !== '' && (string)$kg === (string)$checked_bag_return_kg_prefill) ? 'selected' : ''; ?>><?php echo $kg; ?> kg — ₱ <?php echo number_format($price, 2); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <input type="hidden" name="checked_bag_return_price" id="checked_bag_return_price" value="<?php echo $checked_bag_return_price_prefill; ?>">
                                                <p id="checked_bag_return_display" class="text-xs text-gray-600"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Details Form (For all bookings - last) -->
                    <div class="mt-8 pt-6 border-t border-gray-300">
                        <div class="mb-4">
                            <h2 class="text-xl font-bold text-gray-800">For all bookings</h2>
                            <h3 class="text-lg font-semibold text-gray-700 mt-1">Contact details</h3>
                            <p class="text-sm text-gray-600 mt-1">This is where your confirmation will be sent</p>
                            <p class="text-sm text-red-600 mt-2">*Required field</p>
                        </div>

                        <div class="mb-4">
                            <label class="flex items-center space-x-2">
                                <input type="checkbox" name="contact_same_as_passenger" id="contact_same_as_passenger"
                                       class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                                <span class="text-sm font-medium text-gray-700">Primary Contact Person (Same as Passenger 1)</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    First name <span class="text-red-600">*</span>
                                </label>
                                <input type="text" name="contact_first_name" id="contact_first_name" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       value="<?php echo htmlspecialchars(isset($_POST['contact_first_name']) ? $_POST['contact_first_name'] : ''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Last name <span class="text-red-600">*</span>
                                </label>
                                <input type="text" name="contact_last_name" id="contact_last_name" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       value="<?php echo htmlspecialchars(isset($_POST['contact_last_name']) ? $_POST['contact_last_name'] : ''); ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Email <span class="text-red-600">*</span>
                                </label>
                                <?php $contact_email_value = isset($_POST['contact_email']) ? $_POST['contact_email'] : ''; ?>
                                <input type="email" name="contact_email" id="contact_email" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       value="<?php echo htmlspecialchars($contact_email_value); ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Retype email <span class="text-red-600">*</span>
                                </label>
                                <input type="email" id="contact_email_confirm" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="Re-enter your email"
                                       value="<?php echo htmlspecialchars($contact_email_value); ?>">
                            </div>
                            <input type="hidden" name="contact_country_code" value="+63">
                            <input type="hidden" name="notification_method" value="both">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Mobile Number <span class="text-red-600">*</span>
                                </label>
                                <div class="flex">
                                    <span class="inline-flex items-center px-3 py-2 rounded-l-md border border-r-0 border-gray-300 bg-gray-100 text-gray-700 text-sm">+63</span>
                                    <?php
                                    $contact_phone_raw = isset($_POST['contact_phone']) ? $_POST['contact_phone'] : '';
                                    $contact_phone_value = preg_replace('/[^0-9]/', '', $contact_phone_raw);
                                    if (strlen($contact_phone_value) === 12 && substr($contact_phone_value, 0, 2) === '63') {
                                        $contact_phone_value = substr($contact_phone_value, 2);
                                    } elseif (strlen($contact_phone_value) === 11 && substr($contact_phone_value, 0, 1) === '0') {
                                        $contact_phone_value = substr($contact_phone_value, 1);
                                    }
                                    ?>
                                    <input type="tel" name="contact_phone" required
                                           class="w-full px-3 py-2 rounded-r-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                           placeholder="9123456789" pattern="[0-9]{10,11}" maxlength="11"
                                           value="<?php echo htmlspecialchars($contact_phone_value); ?>">
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Philippines (+63) only. Used for SMS booking notifications.</p>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Country <span class="text-red-600">*</span>
                                </label>
                                <?php $contact_country_prefill = $_POST['contact_country'] ?? 'Philippines'; ?>
                                <select name="contact_country" id="contact_country" required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="Philippines" <?php echo $contact_country_prefill === 'Philippines' ? 'selected' : ''; ?>>Philippines</option>
                                    <option value="United States" <?php echo $contact_country_prefill === 'United States' ? 'selected' : ''; ?>>United States</option>
                                    <option value="United Kingdom" <?php echo $contact_country_prefill === 'United Kingdom' ? 'selected' : ''; ?>>United Kingdom</option>
                                    <option value="Canada" <?php echo $contact_country_prefill === 'Canada' ? 'selected' : ''; ?>>Canada</option>
                                    <option value="Australia" <?php echo $contact_country_prefill === 'Australia' ? 'selected' : ''; ?>>Australia</option>
                                    <option value="Japan" <?php echo $contact_country_prefill === 'Japan' ? 'selected' : ''; ?>>Japan</option>
                                    <option value="South Korea" <?php echo $contact_country_prefill === 'South Korea' ? 'selected' : ''; ?>>South Korea</option>
                                    <option value="Singapore" <?php echo $contact_country_prefill === 'Singapore' ? 'selected' : ''; ?>>Singapore</option>
                                    <option value="United Arab Emirates" <?php echo $contact_country_prefill === 'United Arab Emirates' ? 'selected' : ''; ?>>United Arab Emirates</option>
                                    <option value="India" <?php echo $contact_country_prefill === 'India' ? 'selected' : ''; ?>>India</option>
                                    <option value="Other" <?php echo $contact_country_prefill === 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <?php if (!empty($activeFaculty['email'])): ?>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Supervising faculty email</label>
                                <input type="text" readonly
                                       class="w-full px-3 py-2 border border-gray-200 rounded-md bg-gray-50 text-gray-600 cursor-not-allowed"
                                       value="<?php echo htmlspecialchars(maskEmailForDisplay($activeFaculty['email'] ?? '')); ?>">
                                <p class="mt-1 text-xs text-gray-500">Your supervising faculty will also receive a copy of the booking confirmation.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <p class="text-sm text-gray-600 mt-4">
                            Please make sure your contact information is correct. We'll use it to send your booking confirmation and any reminders to assist your booking completion.
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <div class="mt-8 pt-6 border-t border-gray-300">
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-4 rounded-lg font-semibold text-lg">
                            Continue to Review
                        </button>
                    </div>
                </form>
                
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    // Add seat button: toggle seat selection block
                    const addSeatBtn = document.getElementById('add_seat_btn');
                    const seatBlock = document.getElementById('seat_selection_block');
                    const addSeatBtnText = document.getElementById('add_seat_btn_text');
                    if (addSeatBtn && seatBlock) {
                        const outboundLabel = addSeatBtnText ? addSeatBtnText.textContent : '+ Add seat';
                        addSeatBtn.addEventListener('click', function() {
                            if (seatBlock.style.display === 'none') {
                                seatBlock.style.display = 'block';
                                if (addSeatBtnText) addSeatBtnText.textContent = '− Hide seat selection';
                            } else {
                                seatBlock.style.display = 'none';
                                if (addSeatBtnText) addSeatBtnText.textContent = outboundLabel;
                            }
                        });
                    }
                    // Add seat (Return) button toggle
                    const addSeatReturnBtn = document.getElementById('add_seat_return_btn');
                    const seatBlockReturn = document.getElementById('seat_selection_block_return');
                    const addSeatReturnBtnText = document.getElementById('add_seat_return_btn_text');
                    if (addSeatReturnBtn && seatBlockReturn) {
                        addSeatReturnBtn.addEventListener('click', function() {
                            if (seatBlockReturn.style.display === 'none') {
                                seatBlockReturn.style.display = 'block';
                                if (addSeatReturnBtnText) addSeatReturnBtnText.textContent = '− Hide seat selection (Return)';
                            } else {
                                seatBlockReturn.style.display = 'none';
                                if (addSeatReturnBtnText) addSeatReturnBtnText.textContent = '+ Add seat (Return)';
                            }
                        });
                    }
                });
                </script>
            </div>
        </div>

        <!-- Right Sidebar: Flight Summary & Price -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-4">
                <!-- Flight Summary -->
                <div class="mb-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">
                        <?php echo htmlspecialchars($outbound_flight['origin']); ?> to <?php echo htmlspecialchars($outbound_flight['destination']); ?>
                    </h3>
                    <p class="text-sm text-gray-600 mb-4">FLIGHT 1</p>
                    
                    <div class="mb-4">
                        <p class="text-sm font-semibold text-gray-700 mb-2">Depart - <?php echo date('D, M d, Y', strtotime($outbound_flight['departure_date'])); ?></p>
                        <div class="flex items-center space-x-4 py-3 border-y border-gray-200">
                            <div>
                                <p class="font-bold text-lg"><?php echo date('H:i', strtotime($outbound_flight['departure_date'])); ?></p>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($outbound_flight['origin']); ?></p>
                            </div>
                            <div class="flex-1 text-center">
                                <div class="border-t-2 border-gray-300"></div>
                                <?php 
                                // Calculate duration from departure and arrival times
                                if (isset($outbound_flight['arrival_date']) && $outbound_flight['arrival_date']) {
                                    $departure = new DateTime($outbound_flight['departure_date']);
                                    $arrival = new DateTime($outbound_flight['arrival_date']);
                                    $diff = $departure->diff($arrival);
                                    $hours = $diff->h + ($diff->days * 24);
                                    $minutes = $diff->i;
                                    $arrival_time = date('H:i', strtotime($outbound_flight['arrival_date']));
                                } elseif (isset($outbound_flight['duration'])) {
                                    // Fallback to duration if arrival_date doesn't exist
                                    $duration = $outbound_flight['duration'] ?? 1.00;
                                    $hours = floor($duration);
                                    $minutes = round(($duration - $hours) * 60);
                                    $arrival_time = date('H:i', strtotime($outbound_flight['departure_date'] . ' + ' . $hours . ' hours + ' . $minutes . ' minutes'));
                                } else {
                                    $hours = 1;
                                    $minutes = 0;
                                    $arrival_time = date('H:i', strtotime($outbound_flight['departure_date'] . ' +1 hour'));
                                }
                                ?>
                                <p class="text-xs text-gray-500 mt-1">
                                    <?php 
                                    if ($minutes > 0) {
                                        echo $hours . 'h ' . $minutes . 'm';
                                    } else {
                                        echo $hours . 'h';
                                    }
                                    ?>
                                </p>
                            </div>
                            <div>
                                <p class="font-bold text-lg"><?php echo $arrival_time; ?></p>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($outbound_flight['destination']); ?></p>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center space-x-2">
                            <?php
                            $out_sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($outbound_flight['airline'] ?? ''));
                            $out_airline_img = __DIR__ . '/../storage/airlines/airline_' . $out_sanitized . '.jpg';
                            $out_airline_url = file_exists($out_airline_img) ? '../storage/airlines/airline_' . $out_sanitized . '.jpg' : null;
                            ?>
                            <?php if ($out_airline_url): ?>
                                <img src="<?php echo htmlspecialchars($out_airline_url); ?>" alt="<?php echo htmlspecialchars($outbound_flight['airline']); ?>" class="w-8 h-8 object-contain">
                            <?php else: ?>
                                <span class="text-2xl">✈️</span>
                            <?php endif; ?>
                            <p class="text-sm text-gray-700"><?php echo htmlspecialchars($outbound_flight['airline']); ?></p>
                        </div>
                        <div class="mt-2">
                            <a href="#" class="text-sm text-indigo-600 hover:underline">Baggage Allowance & Policies</a>
                        </div>
                    </div>

                    <?php if ($return_flight): ?>
                        <div class="mt-6 pt-6 border-t border-gray-200">
                            <p class="text-sm font-semibold text-gray-700 mb-2">Return - <?php echo date('D, M d, Y', strtotime($return_flight['departure_date'])); ?></p>
                            <div class="flex items-center space-x-4 py-3 border-y border-gray-200">
                                <div>
                                    <p class="font-bold text-lg"><?php echo date('H:i', strtotime($return_flight['departure_date'])); ?></p>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($return_flight['origin']); ?></p>
                                </div>
                                <div class="flex-1 text-center">
                                    <div class="border-t-2 border-gray-300"></div>
                                    <?php 
                                    // Calculate duration from departure and arrival times
                                    if (isset($return_flight['arrival_date']) && $return_flight['arrival_date']) {
                                        $departure = new DateTime($return_flight['departure_date']);
                                        $arrival = new DateTime($return_flight['arrival_date']);
                                        $diff = $departure->diff($arrival);
                                        $return_hours = $diff->h + ($diff->days * 24);
                                        $return_minutes = $diff->i;
                                        $return_arrival_time = date('H:i', strtotime($return_flight['arrival_date']));
                                    } elseif (isset($return_flight['duration'])) {
                                        // Fallback to duration if arrival_date doesn't exist
                                        $return_duration = $return_flight['duration'] ?? 1.00;
                                        $return_hours = floor($return_duration);
                                        $return_minutes = round(($return_duration - $return_hours) * 60);
                                        $return_arrival_time = date('H:i', strtotime($return_flight['departure_date'] . ' + ' . $return_hours . ' hours + ' . $return_minutes . ' minutes'));
                                    } else {
                                        $return_hours = 1;
                                        $return_minutes = 0;
                                        $return_arrival_time = date('H:i', strtotime($return_flight['departure_date'] . ' +1 hour'));
                                    }
                                    ?>
                                    <p class="text-xs text-gray-500 mt-1">
                                        <?php 
                                        if ($return_minutes > 0) {
                                            echo $return_hours . 'h ' . $return_minutes . 'm';
                                        } else {
                                            echo $return_hours . 'h';
                                        }
                                        ?>
                                    </p>
                                </div>
                                <div>
                                    <p class="font-bold text-lg"><?php echo $return_arrival_time; ?></p>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($return_flight['destination']); ?></p>
                                </div>
                            </div>
                            <div class="mt-3 flex items-center space-x-2">
                                <?php
                                $ret_sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($return_flight['airline'] ?? ''));
                                $ret_airline_img = __DIR__ . '/../storage/airlines/airline_' . $ret_sanitized . '.jpg';
                                $ret_airline_url = file_exists($ret_airline_img) ? '../storage/airlines/airline_' . $ret_sanitized . '.jpg' : null;
                                ?>
                                <?php if ($ret_airline_url): ?>
                                    <img src="<?php echo htmlspecialchars($ret_airline_url); ?>" alt="<?php echo htmlspecialchars($return_flight['airline']); ?>" class="w-8 h-8 object-contain">
                                <?php else: ?>
                                    <span class="text-2xl">✈️</span>
                                <?php endif; ?>
                                <p class="text-sm text-gray-700"><?php echo htmlspecialchars($return_flight['airline']); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Price Breakdown -->
                <div class="border-t border-gray-300 pt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Price breakdown</h3>
                    <div class="space-y-3 text-sm">
                        <?php
                        $full_base = $base_fare + ($return_flight ? $return_base_fare : 0);
                        $full_tax = $taxes_fees + ($return_flight ? $return_taxes_fees : 0);
                        $full_total_per = $price_per_passenger + ($return_flight ? $return_price_per_passenger : 0);
                        ?>
                        <?php for ($i = 0; $i < $adult_qty; $i++): 
                        $pax_idx = $i; ?>
                        <div class="border border-gray-200 rounded-lg p-3 price-breakdown-card" data-passenger-index="<?php echo $pax_idx; ?>">
                            <div class="flex justify-between items-center text-blue-600 font-semibold mb-2">
                                <span>Adult <?php echo $i + 1; ?></span>
                                <span class="price-breakdown-total" data-full="<?php echo $full_total_per; ?>" data-discount="<?php echo $pwd_discount_per_seated; ?>">₱ <?php echo number_format($full_total_per, 2); ?></span>
                            </div>
                            <?php if ($return_flight): ?>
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
                            <div class="flex justify-between text-green-600 text-xs mt-2 pwd-discount-row" style="display: none;">
                                <span>PWD discount (20%)</span>
                                <span class="pwd-discount-amount">-₱ 0.00</span>
                            </div>
                        </div>
                        <?php endfor; ?>
                        <?php for ($i = 0; $i < $child_qty; $i++): 
                        $pax_idx = $adult_qty + $i; ?>
                        <div class="border border-gray-200 rounded-lg p-3 price-breakdown-card" data-passenger-index="<?php echo $pax_idx; ?>">
                            <div class="flex justify-between items-center text-blue-600 font-semibold mb-2">
                                <span>Child <?php echo $i + 1; ?></span>
                                <span class="price-breakdown-total" data-full="<?php echo $full_total_per; ?>" data-discount="<?php echo $pwd_discount_per_seated; ?>">₱ <?php echo number_format($full_total_per, 2); ?></span>
                            </div>
                            <?php if ($return_flight): ?>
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
                            <div class="flex justify-between text-green-600 text-xs mt-2 pwd-discount-row" style="display: none;">
                                <span>PWD discount (20%)</span>
                                <span class="pwd-discount-amount">-₱ 0.00</span>
                            </div>
                        </div>
                        <?php endfor; ?>
                        <?php for ($i = 0; $i < $infant_seat_qty; $i++): 
                        $pax_idx = $adult_qty + $child_qty + $infant_lap_qty + $i; ?>
                        <div class="border border-gray-200 rounded-lg p-3 price-breakdown-card" data-passenger-index="<?php echo $pax_idx; ?>">
                            <div class="flex justify-between items-center text-blue-600 font-semibold mb-2">
                                <span>Infant on seat <?php echo $i + 1; ?></span>
                                <span class="price-breakdown-total" data-full="<?php echo $full_total_per; ?>" data-discount="<?php echo $pwd_discount_per_seated; ?>">₱ <?php echo number_format($full_total_per, 2); ?></span>
                            </div>
                            <?php if ($return_flight): ?>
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
                            <div class="flex justify-between text-green-600 text-xs mt-2 pwd-discount-row" style="display: none;">
                                <span>PWD discount (20%)</span>
                                <span class="pwd-discount-amount">-₱ 0.00</span>
                            </div>
                        </div>
                        <?php endfor; ?>
                        <?php
                        $infant_lap_base_per = $infant_lap_base_outbound + $infant_lap_base_return;
                        $infant_lap_tax_per = $infant_lap_base_per * 0.12;
                        $infant_lap_total_per = $infant_lap_price_outbound + $infant_lap_price_return;
                        ?>
                        <?php for ($i = 0; $i < $infant_lap_qty; $i++): 
                        $pax_idx = $adult_qty + $child_qty + $i; ?>
                        <div class="border border-gray-200 rounded-lg p-3 price-breakdown-card" data-passenger-index="<?php echo $pax_idx; ?>">
                            <div class="flex justify-between items-center text-blue-600 font-semibold mb-2">
                                <span>Infant on lap <?php echo $i + 1; ?></span>
                                <span class="price-breakdown-total" data-full="<?php echo $infant_lap_total_per; ?>" data-discount="<?php echo $pwd_discount_per_infant_lap; ?>">₱ <?php echo number_format($infant_lap_total_per, 2); ?></span>
                            </div>
                            <?php if ($return_flight): ?>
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
                            <div class="flex justify-between text-green-600 text-xs mt-2 pwd-discount-row" style="display: none;">
                                <span>PWD discount (20%)</span>
                                <span class="pwd-discount-amount">-₱ 0.00</span>
                            </div>
                        </div>
                        <?php endfor; ?>
                        <div class="flex justify-between text-gray-600 mb-2" id="sidebar_seat_fees_row" <?php echo empty($passengers_with_seat) ? 'style="display:none"' : ''; ?>>
                            <span>Seat fees</span>
                            <span id="sidebar_seat_fees" class="font-semibold">₱ 0.00</span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-2" id="sidebar_baggage_row" style="display: none;">
                            <span>Checked bags add-on</span>
                            <span id="sidebar_baggage_fees" class="font-semibold">₱ 0.00</span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Processing cost</span>
                            <span class="text-green-600 font-semibold">FREE</span>
                        </div>
                        <div class="border-t border-gray-300 pt-3 mt-3 flex justify-between">
                            <span class="font-bold text-gray-800">Total</span>
                            <span id="sidebar_total_price" class="font-bold text-red-600 text-lg">₱ <?php echo number_format($total_price, 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Booking Conditions -->
                <div class="border-t border-gray-300 pt-6 mt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Booking conditions</h3>
                    <div class="text-sm text-gray-600 space-y-3 max-h-64 overflow-y-auto">
                        <p>• Passenger(s) are responsible for ensuring that all necessary travel documents are valid and available upon travel.</p>
                        <p>• Please ensure that your contact information in your booking is correct. We cannot be held responsible for any issues resulting from inaccurate contact details.</p>
                        <p>• If you make changes to your flights directly with the airline or the airline(s) makes changes to your flight(s), the airline(s) may reach out to you directly.</p>
                        <p>• Once the booking is confirmed, any changes or cancellations may be subject to fees as per the airline's policy.</p>
                        <p>• This is an academic simulation. No real services or payments are processed.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle passenger section collapse/expand
function togglePassengerSection(index) {
    const content = document.getElementById('passenger_content_' + index);
    const toggle = document.getElementById('passenger_toggle_' + index);
    
    if (content.classList.contains('hidden')) {
        content.classList.remove('hidden');
        toggle.style.transform = 'rotate(180deg)';
    } else {
        content.classList.add('hidden');
        toggle.style.transform = 'rotate(0deg)';
    }
}

// Check if passenger form is complete
function checkPassengerCompletion(index) {
    const passengerContent = document.getElementById('passenger_content_' + index);
    if (!passengerContent) return;
    
    const requiredFields = [
        passengerContent.querySelector('select[name="passenger_title[]"]'),
        passengerContent.querySelector('input[name="passenger_first_name[]"]'),
        passengerContent.querySelector('input[name="passenger_last_name[]"]'),
        passengerContent.querySelector('input[name="passenger_birth_day[]"]'),
        passengerContent.querySelector('select[name="passenger_birth_month[]"]'),
        passengerContent.querySelector('input[name="passenger_birth_year[]"]'),
        passengerContent.querySelector('select[name="passenger_nationality[]"]')
    ];
    
    let isComplete = true;
    requiredFields.forEach(field => {
        if (!field || !field.value || field.value.trim() === '') {
            isComplete = false;
        }
    });
    
    const statusElement = document.getElementById('passenger_status_' + index);
    if (isComplete) {
        statusElement.textContent = 'Complete';
        statusElement.className = 'px-3 py-1 rounded-full text-xs font-medium bg-green-200 text-green-800';
    } else {
        statusElement.textContent = 'Not completed';
        statusElement.className = 'px-3 py-1 rounded-full text-xs font-medium bg-gray-200 text-gray-700';
    }
}

// Initialize: Check all passengers on load and add event listeners
document.addEventListener('DOMContentLoaded', function() {
    const passengerCount = <?php echo count($passenger_list); ?>;
    
    // Check initial status for all passengers
    for (let i = 0; i < passengerCount; i++) {
        checkPassengerCompletion(i);
        
        // Add event listeners to all required fields for this passenger
        const passengerContent = document.getElementById('passenger_content_' + i);
        if (!passengerContent) continue;
        
        const passengerIndex = i;
        
        // Get all inputs/selects for this passenger from their content container
        const titleSelect = passengerContent.querySelector('select[name="passenger_title[]"]');
        const firstNameInput = passengerContent.querySelector('input[name="passenger_first_name[]"]');
        const lastNameInput = passengerContent.querySelector('input[name="passenger_last_name[]"]');
        const birthDayInput = passengerContent.querySelector('input[name="passenger_birth_day[]"]');
        const birthMonthSelect = passengerContent.querySelector('select[name="passenger_birth_month[]"]');
        const birthYearInput = passengerContent.querySelector('input[name="passenger_birth_year[]"]');
        const nationalitySelect = passengerContent.querySelector('select[name="passenger_nationality[]"]');
        
        // Add listeners
        [titleSelect, firstNameInput, lastNameInput, birthDayInput, birthMonthSelect, birthYearInput, nationalitySelect].forEach(field => {
            if (field) {
                field.addEventListener('input', () => checkPassengerCompletion(passengerIndex));
                field.addEventListener('change', () => checkPassengerCompletion(passengerIndex));
            }
        });
    }
    
    // Expand first passenger by default
    if (passengerCount > 0) {
        togglePassengerSection(0);
    }

    // PWD checkbox: show/hide PWD ID number field
    document.querySelectorAll('.pwd-checkbox').forEach(function(cb) {
        cb.addEventListener('change', function() {
            const idx = this.getAttribute('data-passenger-index');
            const container = document.getElementById('pwd_id_container_' + idx);
            const input = container ? container.querySelector('.pwd-id-input') : null;
            if (container) {
                if (this.checked) {
                    container.classList.remove('hidden');
                } else {
                    container.classList.add('hidden');
                    if (input) input.value = '';
                }
            }
        });
    });

    // Contact same as Passenger 1: fill contact from Passenger 1 name
    window.fillContactFromPassenger = function() {
        const checkbox = document.getElementById('contact_same_as_passenger');
        if (!checkbox || !checkbox.checked) return;
        const passengerContent = document.getElementById('passenger_content_0');
        if (!passengerContent) return;
        const firstNameInput = passengerContent.querySelector('input[name="passenger_first_name[]"]');
        const lastNameInput = passengerContent.querySelector('input[name="passenger_last_name[]"]');
        const contactFirst = document.getElementById('contact_first_name');
        const contactLast = document.getElementById('contact_last_name');
        if (firstNameInput && lastNameInput && contactFirst && contactLast) {
            contactFirst.value = firstNameInput.value || '';
            contactLast.value = lastNameInput.value || '';
        }
    };
    const contactCheckbox = document.getElementById('contact_same_as_passenger');
    if (contactCheckbox) {
        contactCheckbox.addEventListener('change', window.fillContactFromPassenger);
    }
    const passengerContent0 = document.getElementById('passenger_content_0');
    if (passengerContent0) {
        const fn = passengerContent0.querySelector('input[name="passenger_first_name[]"]');
        const ln = passengerContent0.querySelector('input[name="passenger_last_name[]"]');
        [fn, ln].forEach(function(field) {
            if (field) {
                field.addEventListener('input', window.fillContactFromPassenger);
                field.addEventListener('change', window.fillContactFromPassenger);
            }
        });
    }
});

// Validate DOB matches passenger type
function validateDOBAgainstPassengerType(passengerIndex) {
    const passengerContent = document.getElementById('passenger_content_' + passengerIndex);
    if (!passengerContent) return true;
    
    const birthDay = document.getElementById('passenger_birth_day_' + passengerIndex)?.value;
    const birthMonth = document.getElementById('passenger_birth_month_' + passengerIndex)?.value;
    const birthYear = document.getElementById('passenger_birth_year_' + passengerIndex)?.value;
    const passengerTypeInput = passengerContent.querySelector('input[name="passenger_type[]"]');
    const expectedType = passengerTypeInput?.value || '';
    const errorDiv = document.getElementById('dob_error_' + passengerIndex);
    
    if (!birthDay || !birthMonth || !birthYear) {
        if (errorDiv) {
            errorDiv.classList.add('hidden');
        }
        return true; // Skip validation when DOB is empty (not required)
    }
    
    const today = new Date();
    const birthDate = new Date(parseInt(birthYear), parseInt(birthMonth) - 1, parseInt(birthDay));
    
    // Check if date is valid
    if (isNaN(birthDate.getTime())) {
        if (errorDiv) {
            errorDiv.textContent = 'Invalid date';
            errorDiv.classList.remove('hidden');
        }
        return false;
    }
    
    // Check if birth date is in the future
    if (birthDate > today) {
        if (errorDiv) {
            errorDiv.textContent = 'Date of birth cannot be in the future';
            errorDiv.classList.remove('hidden');
        }
        return false;
    }
    
    // Calculate age
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();
    const dayDiff = today.getDate() - birthDate.getDate();
    
    if (monthDiff < 0 || (monthDiff === 0 && dayDiff < 0)) {
        age--;
    }
    
    // Validate against passenger type
    let isValid = false;
    let errorMessage = '';
    
        const expectedTypeLower = expectedType.toLowerCase();
        if (expectedTypeLower === 'adult') {
            isValid = age >= 18;
            if (!isValid) {
                errorMessage = 'Adult passengers must be 18 years or older';
            }
        } else if (expectedTypeLower === 'child') {
            isValid = age >= 2 && age < 12;
            if (!isValid) {
                if (age < 2) {
                    errorMessage = 'Child passengers must be 2-11 years old. This passenger is an Infant.';
                } else {
                    errorMessage = 'Child passengers must be 2-11 years old. This passenger is an Adult.';
                }
            }
        } else if (expectedTypeLower === 'infant' || expectedTypeLower === 'infant on lap' || expectedTypeLower === 'infant on seat') {
            isValid = age < 2;
            if (!isValid) {
                errorMessage = 'Infant passengers must be less than 2 years old';
            }
        }
    
    // Show/hide error message
    if (errorDiv) {
        if (isValid) {
            errorDiv.classList.add('hidden');
            // Remove error styling from inputs
            const dobInputs = passengerContent.querySelectorAll('.dob-input');
            dobInputs.forEach(input => {
                input.classList.remove('border-red-500');
                input.classList.add('border-gray-300');
            });
        } else {
            errorDiv.textContent = errorMessage;
            errorDiv.classList.remove('hidden');
            // Add error styling to inputs
            const dobInputs = passengerContent.querySelectorAll('.dob-input');
            dobInputs.forEach(input => {
                input.classList.add('border-red-500');
                input.classList.remove('border-gray-300');
            });
        }
    }
    
    return isValid;
}

// Auto-pad single digit day with leading zero
function padDayWithZero(input) {
    if (input && input.value) {
        const value = parseInt(input.value);
        if (value >= 1 && value <= 9) {
            input.value = '0' + value.toString();
        }
    }
}

// Add DOB validation listeners
document.addEventListener('DOMContentLoaded', function() {
    const passengerCount = <?php echo count($passenger_list); ?>;
    
    for (let i = 0; i < passengerCount; i++) {
        const birthDay = document.getElementById('passenger_birth_day_' + i);
        const birthMonth = document.getElementById('passenger_birth_month_' + i);
        const birthYear = document.getElementById('passenger_birth_year_' + i);
        
        // Auto-pad day with leading zero
        if (birthDay) {
            birthDay.addEventListener('blur', function() {
                padDayWithZero(this);
                validateDOBAgainstPassengerType(i);
            });
            birthDay.addEventListener('change', function() {
                padDayWithZero(this);
                validateDOBAgainstPassengerType(i);
            });
        }
        
        // Add validation listeners for month and year
        [birthMonth, birthYear].forEach(field => {
            if (field) {
                field.addEventListener('change', () => validateDOBAgainstPassengerType(i));
                field.addEventListener('blur', () => validateDOBAgainstPassengerType(i));
            }
        });
    }
    
    // Validate on form submit
    const checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            // Auto-assign seats for any passenger who did not select a seat (before validation)
            if (typeof window.autoAssignSeatsOutbound === 'function') window.autoAssignSeatsOutbound();
            if (typeof window.autoAssignSeatsReturn === 'function') window.autoAssignSeatsReturn();

            const emailEl = document.getElementById('contact_email');
            const emailConfirmEl = document.getElementById('contact_email_confirm');
            if (emailEl && emailConfirmEl) {
                const email = (emailEl.value || '').trim().toLowerCase();
                const emailConfirm = (emailConfirmEl.value || '').trim().toLowerCase();
                if (email !== emailConfirm) {
                    e.preventDefault();
                    alert('The emails do not match. Please make sure Email and Retype email are identical.');
                    emailConfirmEl.focus();
                    return false;
                }
            }
            let allValid = true;
            for (let i = 0; i < passengerCount; i++) {
                if (!validateDOBAgainstPassengerType(i)) {
                    allValid = false;
                    // Expand passenger section with error
                    const passengerContent = document.getElementById('passenger_content_' + i);
                    if (passengerContent && passengerContent.classList.contains('hidden')) {
                        togglePassengerSection(i);
                    }
                }
            }
            if (!allValid) {
                e.preventDefault();
                alert('Please correct the date of birth for all passengers. The date of birth must match the passenger type (Adult, Child, or Infant).');
                return false;
            }
        });
    }
});

// PWD 20% discount: recalculate total when PWD checkboxes change (auto-update on click)
(function() {
    const baseTotal = <?php echo json_encode((float)$total_price); ?>;
    const pwdDiscountPerSeated = <?php echo json_encode((float)$pwd_discount_per_seated); ?>;
    const pwdDiscountPerInfantLap = <?php echo json_encode((float)$pwd_discount_per_infant_lap); ?>;
    const passengerTypesForPwd = <?php $pt = []; foreach ($passenger_list as $idx => $p) { $pt[] = ['index' => $idx, 'type' => strtolower($p['type'] ?? '')]; } echo json_encode($pt); ?>;
    function getPwdDiscountTotal() {
        let total = 0;
        passengerTypesForPwd.forEach(function(p) {
            const cb = document.querySelector('.pwd-checkbox[data-passenger-index="' + p.index + '"]');
            if (cb && cb.checked) {
                const isLap = p.type.indexOf('infant on lap') !== -1 || p.type === 'infant';
                total += isLap ? pwdDiscountPerInfantLap : pwdDiscountPerSeated;
            }
        });
        return total;
    }
    window.getPwdDiscountTotal = getPwdDiscountTotal;
    function updateTotalFromPwd() {
        const seatFees = parseFloat(document.getElementById('sidebar_seat_fees')?.textContent?.replace(/[^\d.-]/g, '') || 0) || 0;
        const bagOut = parseFloat(document.getElementById('checked_bag_add_price')?.value || 0) || 0;
        const bagRet = parseFloat(document.getElementById('checked_bag_return_price')?.value || 0) || 0;
        const pwdDiscount = getPwdDiscountTotal();
        const grandTotal = baseTotal - pwdDiscount + seatFees + bagOut + bagRet;
        const totalEl = document.getElementById('sidebar_total_price');
        if (totalEl) totalEl.textContent = '₱ ' + grandTotal.toFixed(2);
        document.querySelectorAll('.price-breakdown-card').forEach(function(card) {
            const idx = card.getAttribute('data-passenger-index');
            const cb = document.querySelector('.pwd-checkbox[data-passenger-index="' + idx + '"]');
            const totalSpan = card.querySelector('.price-breakdown-total');
            const pwdRow = card.querySelector('.pwd-discount-row');
            const pwdAmount = card.querySelector('.pwd-discount-amount');
            if (!totalSpan || !pwdRow || !pwdAmount) return;
            const full = parseFloat(totalSpan.getAttribute('data-full') || 0);
            const disc = parseFloat(totalSpan.getAttribute('data-discount') || 0);
            if (cb && cb.checked && disc > 0) {
                pwdRow.style.display = 'flex';
                pwdAmount.textContent = '-₱ ' + disc.toFixed(2);
                totalSpan.textContent = '₱ ' + (full - disc).toFixed(2);
            } else {
                pwdRow.style.display = 'none';
                totalSpan.textContent = '₱ ' + full.toFixed(2);
            }
        });
    }
    document.querySelectorAll('.pwd-checkbox').forEach(function(cb) {
        cb.addEventListener('change', function() {
            updateTotalFromPwd();
            if (window.updateSeatFees) window.updateSeatFees();
        });
    });
})();

// Seat hold API: prevent same seat being selected by another user (or tab)
window.seatHoldUrl = 'seat_hold_ajax.php';
window.flightIdOutbound = <?php echo (int)$flight_id; ?>;
window.flightIdReturn = <?php echo (int)($return_flight_id ?: 0); ?>;
window.seatHoldAction = function(flightId, seatNumber, action) {
    if (!flightId || !seatNumber) return Promise.resolve({ success: true });
    var form = new FormData();
    form.append('flight_id', flightId);
    form.append('seat_number', seatNumber);
    form.append('action', action);
    return fetch(window.seatHoldUrl, { method: 'POST', body: form }).then(function(r) { return r.json(); });
};

// --- Flight Seat Selection (by cabin: Economy=light blue+fee, Premium Economy=blue+no fee, Business=yellow+no fee) ---
(function() {
    const seatMapEl = document.getElementById('seat_map_grid');
    if (!seatMapEl) return;

    const baseTotal = <?php echo json_encode((float)$total_price); ?>;
    const seatMapData = <?php echo $seat_map_json; ?>;
    const seatMapLayout = <?php echo $seat_map_layout_json; ?>;
    const passengersWithSeat = <?php echo json_encode($passengers_with_seat); ?>;
    const fareClassOutbound = <?php echo json_encode($travel_class); ?>;
    const flightEconomyOnlyOutbound = <?php echo $flight_economy_only_outbound ? 'true' : 'false'; ?>;

    // Economy-only flight: all seat types selectable with fees. Multi-cabin: Economy=standard, Premium Economy=standard_plus, Business/First=premium
    function allowedSeatTypesForCabin(cabin) {
        if (flightEconomyOnlyOutbound && cabin === 'Economy') return ['standard', 'standard_plus', 'premium'];
        if (cabin === 'Economy') return ['standard'];
        if (cabin === 'Premium Economy') return ['standard_plus'];
        if (cabin === 'Business' || cabin === 'First Class') return ['premium'];
        return ['standard', 'standard_plus', 'premium'];
    }
    function seatFeeIncluded(cabin) {
        return cabin !== 'Economy';
    }

    let currentSelectPassengerIndex = null;
    let assignments = {}; // passengerIndex -> { id, type, price }

    function syncSeatSelectButtonLabels() {
        document.querySelectorAll('.seat-select-btn').forEach(function(btn) {
            var idx = parseInt(btn.getAttribute('data-passenger-index'), 10);
            btn.textContent = (currentSelectPassengerIndex !== null && idx === currentSelectPassengerIndex) ? 'Selecting' : 'Select';
        });
    }

    const leftCols = seatMapLayout.leftCols || 3;
    const rightCols = seatMapLayout.rightCols || 3;
    const is22 = (leftCols === 2 && rightCols === 2);
    const aisleGapClass = is22 ? 'w-10 flex-shrink-0' : 'w-4 flex-shrink-0';
    const leftLetters = is22 ? ['A','B'] : ['A','B','C'];
    const rightLetters = is22 ? ['C','D'] : ['D','E','F'];

    function getSeatColor(seat) {
        if (seat.status !== 'available') return 'bg-indigo-800 text-white';
        const colors = {
            premium: 'bg-amber-400',
            standard_plus: 'bg-[#800000] text-white',
            standard: 'bg-sky-300',
            not_available: 'bg-gray-400',
            pwd: 'bg-sky-300',
            bassinet: 'bg-sky-300'
        };
        return colors[seat.type] || 'bg-gray-300';
    }

    function getSeatLabel(seat) {
        if (seat.status === 'occupied') return '👤';
        if (seat.status === 'occupied_infant') return '👶';
        if (seat.is_pwd) return '♿';
        return seat.id;
    }

    function renderSeatMap() {
        const headerEl = document.getElementById('seat_map_header');
        const labelEl = document.getElementById('seat_map_columns_label');
        if (headerEl) {
            let headerHtml = '<span class="w-10 min-w-[2.5rem] flex-shrink-0 text-center text-sm font-medium text-gray-600"></span>';
            leftLetters.forEach(function(l) { headerHtml += '<span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">' + l + '</span>'; });
            headerHtml += '<span class="' + aisleGapClass + '"></span>';
            rightLetters.forEach(function(l) { headerHtml += '<span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">' + l + '</span>'; });
            headerEl.innerHTML = headerHtml;
            headerEl.className = 'flex gap-2 mb-2 items-center';
        }
        if (labelEl) labelEl.textContent = is22 ? 'A–B \u00A0|\u00A0 C–D' : 'A–C \u00A0|\u00A0 D–F';
        const rows = {};
        seatMapData.forEach(function(seat) {
            if (!rows[seat.row]) rows[seat.row] = [];
            rows[seat.row].push(seat);
        });
        const rowNumbers = Object.keys(rows).map(Number).sort((a, b) => a - b);
        const exitRowSet = {};
        seatMapData.forEach(function(seat) {
            if (seat.is_exit_row) exitRowSet[seat.row] = true;
        });
        let html = '';
        function renderExitGapRow() {
            return '<div class="flex justify-between items-center py-3 w-full" data-exit-gap="">' +
                '<span class="text-red-600 text-sm font-semibold">&lt; EXIT</span>' +
                '<span class="text-red-600 text-sm font-semibold">EXIT &gt;</span>' +
                '</div>';
        }
        rowNumbers.forEach(function(rowNum) {
            const seats = rows[rowNum];
            const isExitRow = exitRowSet[rowNum];
            if (isExitRow) html += renderExitGapRow();
            html += '<div class="flex gap-2 items-center" data-row="' + rowNum + '">';
            html += '<span class="w-10 min-w-[2.5rem] flex-shrink-0 text-sm font-medium text-gray-600 text-center whitespace-nowrap">' + rowNum + '</span>';
            for (let i = 0; i < leftCols && seats[i]; i++) html += renderSeatCell(seats[i]);
            html += '<span class="' + aisleGapClass + '"></span>';
            for (let i = leftCols; i < leftCols + rightCols && seats[i]; i++) html += renderSeatCell(seats[i]);
            html += '</div>';
        });
        seatMapEl.innerHTML = html;

        document.querySelectorAll('.seat-cell').forEach(function(cell) {
            cell.addEventListener('click', onSeatClick);
        });
        syncSeatSelectButtonLabels();
    }

    function renderSeatCell(seat) {
        const available = seat.status === 'available';
        const selected = Object.values(assignments).some(function(a) { return a.id === seat.id; });
        const allowedTypes = allowedSeatTypesForCabin(fareClassOutbound);
        const seatAllowed = allowedTypes.indexOf(seat.type) !== -1;
        const effectivePrice = seatFeeIncluded(fareClassOutbound) ? 0 : seat.price;
        const color = getSeatColor(seat);
        const label = getSeatLabel(seat);
        const clickable = available && currentSelectPassengerIndex !== null && !selected && seatAllowed;
        const curPassenger = currentSelectPassengerIndex !== null ? passengersWithSeat.find(function(p) { return p.index === currentSelectPassengerIndex; }) : null;
        const exitOnlyAdult = seat.is_exit_row && curPassenger && curPassenger.type !== 'Adult';
        const canSelect = clickable && !exitOnlyAdult;
        const dimmed = available && !seatAllowed ? ' opacity-50' : '';
        const cursor = canSelect ? ' cursor-pointer hover:ring-2 hover:ring-indigo-400' : ' cursor-not-allowed';
        const ring = selected ? ' ring-2 ring-green-500' : cursor;
        const titleText = available ? (seatAllowed ? (effectivePrice > 0 ? '₱' + effectivePrice.toFixed(2) : 'Included') : 'Your cabin: ' + fareClassOutbound + ' only') : 'Occupied';
        return '<button type="button" class="seat-cell w-10 h-10 rounded text-sm font-medium flex items-center justify-center border border-gray-300 ' + color + ring + dimmed + '" data-seat-id="' + seat.id + '" data-available="' + (available ? '1' : '0') + '" data-seat-type="' + seat.type + '" data-seat-price="' + effectivePrice + '" data-exit-row="' + (seat.is_exit_row ? '1' : '0') + '" title="' + seat.id + ' - ' + titleText + '">' + label + '</button>';
    }

    function onSeatClick(ev) {
        const btn = ev.currentTarget;
        if (btn.getAttribute('data-available') !== '1' || currentSelectPassengerIndex === null) return;
        const seatId = btn.getAttribute('data-seat-id');
        const seatType = btn.getAttribute('data-seat-type');
        const seatPrice = parseFloat(btn.getAttribute('data-seat-price') || 0);
        const isExitRow = btn.getAttribute('data-exit-row') === '1';
        const curPassenger = passengersWithSeat.find(function(p) { return p.index === currentSelectPassengerIndex; });
        if (isExitRow && (!curPassenger || curPassenger.type !== 'Adult')) return;
        const allowedTypes = allowedSeatTypesForCabin(fareClassOutbound);
        if (allowedTypes.indexOf(seatType) === -1) return;
        // Prevent same seat for more than one passenger in this booking
        const alreadyAssignedToOther = Object.keys(assignments).some(function(k) { return parseInt(k, 10) !== currentSelectPassengerIndex && assignments[k] && assignments[k].id === seatId; });
        if (alreadyAssignedToOther) { alert('This seat is already selected for another passenger. Please choose a different seat.'); return; }

        const idx = currentSelectPassengerIndex;
        assignments[idx] = { id: seatId, type: seatType, price: seatPrice };
        currentSelectPassengerIndex = null;
        updateSeatSummary();
        updateHiddenInputs();
        updateSeatFees();
        renderSeatMap();
        window.seatHoldAction(window.flightIdOutbound, seatId, 'hold').then(function(res) {
            if (!res.success) {
                delete assignments[idx];
                updateSeatSummary();
                updateHiddenInputs();
                updateSeatFees();
                renderSeatMap();
                alert(res.error || 'This seat was just selected by another guest. Please choose a different seat.');
            }
        });
    }

    function updateSeatSummary() {
        passengersWithSeat.forEach(function(pw) {
            const idx = pw.index;
            const el = document.getElementById('seat_display_' + idx);
            if (!el) return;
            const removeBtn = document.querySelector('#seat_summary_list div[data-passenger-index="' + idx + '"] .seat-remove-btn');
            if (assignments[idx]) {
                const a = assignments[idx];
                const typeLabel = (a.type || '').replace(/_/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); });
                el.textContent = a.id + ' - ' + typeLabel + ' - ₱' + a.price.toFixed(2);
                el.className = 'text-gray-800 font-medium';
                if (removeBtn) removeBtn.classList.remove('hidden');
            } else {
                el.textContent = '+ Select seat';
                el.className = 'text-gray-500';
                if (removeBtn) removeBtn.classList.add('hidden');
            }
        });
    }

    function updateHiddenInputs() {
        <?php foreach ($passenger_list as $idx => $p): ?>
        <?php if (strtolower($p['type']) !== 'infant'): ?>
        (function() {
            var idx = <?php echo $idx; ?>;
            var a = assignments[idx];
            var elSeat = document.getElementById('input_passenger_seat_' + idx);
            var elType = document.getElementById('input_passenger_seat_type_' + idx);
            var elPrice = document.getElementById('input_passenger_seat_price_' + idx);
            if (elSeat) elSeat.value = a ? a.id : '';
            if (elType) elType.value = a ? a.type : '';
            if (elPrice) elPrice.value = a ? a.price : 0;
        })();
        <?php endif; ?>
        <?php endforeach; ?>
    }

    function updateSeatFees() {
        let total = 0;
        Object.values(assignments).forEach(function(a) { total += a.price; });
        const returnTotal = window.returnSeatFeesTotal || 0;
        const feesEl = document.getElementById('seat_fees_display');
        const sidebarFeesEl = document.getElementById('sidebar_seat_fees');
        if (feesEl) feesEl.textContent = '₱ ' + total.toFixed(2);
        if (sidebarFeesEl) sidebarFeesEl.textContent = '₱ ' + (total + returnTotal).toFixed(2);
        const bagOut = parseFloat(document.getElementById('checked_bag_add_price')?.value || 0) || 0;
        const bagRet = parseFloat(document.getElementById('checked_bag_return_price')?.value || 0) || 0;
        const baggagePrice = bagOut + bagRet;
        const pwdDiscount = typeof window.getPwdDiscountTotal === 'function' ? window.getPwdDiscountTotal() : 0;
        const grandTotal = baseTotal - pwdDiscount + total + returnTotal + baggagePrice;
        const totalEl = document.getElementById('sidebar_total_price');
        if (totalEl) totalEl.textContent = '₱ ' + grandTotal.toFixed(2);
    }
    window.updateSeatFees = updateSeatFees;

    // Auto-assign seats for passengers with no selection (e.g. when clicking Continue to Review). Economy: no auto-assign (N/A if not selected).
    function autoAssignEmptySeatsOutbound() {
        if (fareClassOutbound === 'Economy') return;
        const allowedTypes = allowedSeatTypesForCabin(fareClassOutbound);
        const alreadyAssigned = new Set(Object.values(assignments).map(function(a) { return a.id; }));
        const available = seatMapData.filter(function(s) {
            return s.status === 'available' && allowedTypes.indexOf(s.type) !== -1 && !alreadyAssigned.has(s.id);
        });
        // Prefer non–exit-row seats (assign exit row last) so children/infants don't get exit row
        available.sort(function(a, b) {
            const aExit = a.is_exit_row ? 1 : 0;
            const bExit = b.is_exit_row ? 1 : 0;
            return aExit - bExit;
        });
        let idx = 0;
        passengersWithSeat.forEach(function(pw) {
            if (assignments[pw.index]) return;
            while (idx < available.length) {
                const seat = available[idx++];
                if (seat.is_exit_row && pw.type !== 'Adult') continue; // exit row only for adults
                // Economy: no fee when auto-assigned; fee only if user manually selects. Other cabins: no fee anyway.
                const price = (fareClassOutbound === 'Economy') ? 0 : (seatFeeIncluded(fareClassOutbound) ? 0 : (seat.price || 0));
                assignments[pw.index] = { id: seat.id, type: seat.type, price: price };
                break;
            }
        });
        updateSeatSummary();
        updateHiddenInputs();
        updateSeatFees();
        renderSeatMap();
    }
    window.autoAssignSeatsOutbound = autoAssignEmptySeatsOutbound;

    document.querySelectorAll('.seat-select-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const idx = parseInt(btn.getAttribute('data-passenger-index'), 10);
            currentSelectPassengerIndex = idx;
            document.getElementById('seat_map_message').classList.remove('hidden');
            renderSeatMap();
        });
    });

    document.querySelectorAll('.seat-remove-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const idx = parseInt(btn.getAttribute('data-passenger-index'), 10);
            const prev = assignments[idx];
            if (prev && prev.id) {
                window.seatHoldAction(window.flightIdOutbound, prev.id, 'release').then(function() {});
            }
            delete assignments[idx];
            updateSeatSummary();
            updateHiddenInputs();
            updateSeatFees();
            renderSeatMap();
        });
    });

    renderSeatMap();
})();

// --- Return Flight Seat Selection (round-trip only, same cabin rules) ---
(function() {
    const seatMapEl = document.getElementById('seat_map_grid_return');
    if (!seatMapEl) return;

    window.returnSeatFeesTotal = 0;
    const seatMapData = <?php echo $seat_map_json_return; ?>;
    const seatMapLayout = <?php echo $seat_map_layout_json_return; ?>;
    const passengersWithSeat = <?php echo json_encode($passengers_with_seat); ?>;
    const fareClassReturn = <?php echo json_encode($travel_class); ?>;
    const flightEconomyOnlyReturn = <?php echo $flight_economy_only_return ? 'true' : 'false'; ?>;
    function allowedSeatTypesForCabinReturn(cabin) {
        if (flightEconomyOnlyReturn && cabin === 'Economy') return ['standard', 'standard_plus', 'premium'];
        if (cabin === 'Economy') return ['standard'];
        if (cabin === 'Premium Economy') return ['standard_plus'];
        if (cabin === 'Business' || cabin === 'First Class') return ['premium'];
        return ['standard', 'standard_plus', 'premium'];
    }
    function seatFeeIncludedReturn(cabin) { return cabin !== 'Economy'; }
    const leftCols = seatMapLayout.leftCols || 3;
    const rightCols = seatMapLayout.rightCols || 3;
    const is22Return = (leftCols === 2 && rightCols === 2);
    const aisleGapClassReturn = is22Return ? 'w-10 flex-shrink-0' : 'w-4 flex-shrink-0';
    const leftLettersReturn = is22Return ? ['A','B'] : ['A','B','C'];
    const rightLettersReturn = is22Return ? ['C','D'] : ['D','E','F'];

    let currentSelectPassengerIndex = null;
    let assignmentsReturn = {};

    function syncSeatSelectButtonLabelsReturn() {
        document.querySelectorAll('.seat-select-btn-return').forEach(function(btn) {
            var idx = parseInt(btn.getAttribute('data-passenger-index'), 10);
            btn.textContent = (currentSelectPassengerIndex !== null && idx === currentSelectPassengerIndex) ? 'Selecting' : 'Select';
        });
    }

    function getSeatColor(seat) {
        if (seat.status !== 'available') return 'bg-indigo-800 text-white';
        const colors = { premium: 'bg-amber-400', standard_plus: 'bg-[#800000] text-white', standard: 'bg-sky-300', not_available: 'bg-gray-400', pwd: 'bg-sky-300', bassinet: 'bg-sky-300' };
        return colors[seat.type] || 'bg-gray-300';
    }
    function getSeatLabel(seat) {
        if (seat.status === 'occupied') return '👤';
        if (seat.status === 'occupied_infant') return '👶';
        if (seat.is_pwd) return '♿';
        return seat.id;
    }

    function renderSeatMap() {
        const headerEl = document.getElementById('seat_map_header_return');
        const labelEl = document.getElementById('seat_map_columns_label_return');
        if (headerEl) {
            let headerHtml = '<span class="w-10 min-w-[2.5rem] flex-shrink-0 text-center text-sm font-medium text-gray-600"></span>';
            leftLettersReturn.forEach(function(l) { headerHtml += '<span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">' + l + '</span>'; });
            headerHtml += '<span class="' + aisleGapClassReturn + '"></span>';
            rightLettersReturn.forEach(function(l) { headerHtml += '<span class="w-10 flex-shrink-0 text-center text-sm font-medium text-gray-600">' + l + '</span>'; });
            headerEl.innerHTML = headerHtml;
            headerEl.className = 'flex gap-2 mb-2 items-center';
        }
        if (labelEl) labelEl.textContent = is22Return ? 'A–B \u00A0|\u00A0 C–D' : 'A–C \u00A0|\u00A0 D–F';
        const rows = {};
        seatMapData.forEach(function(seat) {
            if (!rows[seat.row]) rows[seat.row] = [];
            rows[seat.row].push(seat);
        });
        const rowNumbers = Object.keys(rows).map(Number).sort((a, b) => a - b);
        const exitRowSet = {};
        seatMapData.forEach(function(seat) {
            if (seat.is_exit_row) exitRowSet[seat.row] = true;
        });
        let html = '';
        function renderExitGapRow() {
            return '<div class="flex justify-between items-center py-3 w-full" data-exit-gap="">' +
                '<span class="text-red-600 text-sm font-semibold">&lt; EXIT</span><span class="text-red-600 text-sm font-semibold">EXIT &gt;</span></div>';
        }
        function renderSeatCell(seat) {
            const available = seat.status === 'available';
            const selected = Object.values(assignmentsReturn).some(function(a) { return a.id === seat.id; });
            const allowedTypes = allowedSeatTypesForCabinReturn(fareClassReturn);
            const seatAllowed = allowedTypes.indexOf(seat.type) !== -1;
            const effectivePrice = seatFeeIncludedReturn(fareClassReturn) ? 0 : seat.price;
            const color = getSeatColor(seat);
            const label = getSeatLabel(seat);
            const clickable = available && currentSelectPassengerIndex !== null && !selected && seatAllowed;
            const curPassenger = currentSelectPassengerIndex !== null ? passengersWithSeat.find(function(p) { return p.index === currentSelectPassengerIndex; }) : null;
            const exitOnlyAdult = seat.is_exit_row && curPassenger && curPassenger.type !== 'Adult';
            const canSelect = clickable && !exitOnlyAdult;
            const dimmed = available && !seatAllowed ? ' opacity-50' : '';
            const cursor = canSelect ? ' cursor-pointer hover:ring-2 hover:ring-green-400' : ' cursor-not-allowed';
            const ring = selected ? ' ring-2 ring-green-500' : cursor;
            const titleText = available ? (seatAllowed ? (effectivePrice > 0 ? '₱' + effectivePrice.toFixed(2) : 'Included') : 'Your cabin: ' + fareClassReturn + ' only') : 'Occupied';
            return '<button type="button" class="seat-cell-return w-10 h-10 rounded text-sm font-medium flex items-center justify-center border border-gray-300 ' + color + ring + dimmed + '" data-seat-id="' + seat.id + '" data-available="' + (available ? '1' : '0') + '" data-seat-type="' + seat.type + '" data-seat-price="' + effectivePrice + '" data-exit-row="' + (seat.is_exit_row ? '1' : '0') + '" title="' + seat.id + ' - ' + titleText + '">' + label + '</button>';
        }
        rowNumbers.forEach(function(rowNum) {
            const seats = rows[rowNum];
            const isExitRow = exitRowSet[rowNum];
            if (isExitRow) html += renderExitGapRow();
            html += '<div class="flex gap-2 items-center" data-row="' + rowNum + '">';
            html += '<span class="w-10 min-w-[2.5rem] flex-shrink-0 text-sm font-medium text-gray-600 text-center whitespace-nowrap">' + rowNum + '</span>';
            for (let i = 0; i < leftCols && seats[i]; i++) html += renderSeatCell(seats[i]);
            html += '<span class="' + aisleGapClassReturn + '"></span>';
            for (let i = leftCols; i < leftCols + rightCols && seats[i]; i++) html += renderSeatCell(seats[i]);
            html += '</div>';
        });
        seatMapEl.innerHTML = html;
        seatMapEl.querySelectorAll('.seat-cell-return').forEach(function(cell) {
            cell.addEventListener('click', onSeatClick);
        });
        syncSeatSelectButtonLabelsReturn();
    }

    function onSeatClick(ev) {
        const btn = ev.currentTarget;
        if (btn.getAttribute('data-available') !== '1' || currentSelectPassengerIndex === null) return;
        const seatId = btn.getAttribute('data-seat-id');
        const seatType = btn.getAttribute('data-seat-type');
        const seatPrice = parseFloat(btn.getAttribute('data-seat-price') || 0);
        const isExitRow = btn.getAttribute('data-exit-row') === '1';
        const curPassenger = passengersWithSeat.find(function(p) { return p.index === currentSelectPassengerIndex; });
        if (isExitRow && (!curPassenger || curPassenger.type !== 'Adult')) return;
        const allowedTypes = allowedSeatTypesForCabinReturn(fareClassReturn);
        if (allowedTypes.indexOf(seatType) === -1) return;
        // Prevent same seat for more than one passenger in this booking
        const alreadyAssignedToOther = Object.keys(assignmentsReturn).some(function(k) { return parseInt(k, 10) !== currentSelectPassengerIndex && assignmentsReturn[k] && assignmentsReturn[k].id === seatId; });
        if (alreadyAssignedToOther) { alert('This seat is already selected for another passenger. Please choose a different seat.'); return; }
        const idx = currentSelectPassengerIndex;
        assignmentsReturn[idx] = { id: seatId, type: seatType, price: seatPrice };
        currentSelectPassengerIndex = null;
        updateSeatSummaryReturn();
        updateHiddenInputsReturn();
        updateReturnSeatFees();
        renderSeatMap();
        if (window.flightIdReturn) {
            window.seatHoldAction(window.flightIdReturn, seatId, 'hold').then(function(res) {
                if (!res.success) {
                    delete assignmentsReturn[idx];
                    updateSeatSummaryReturn();
                    updateHiddenInputsReturn();
                    updateReturnSeatFees();
                    renderSeatMap();
                    alert(res.error || 'This seat was just selected by another guest. Please choose a different seat.');
                }
            });
        }
    }

    function updateSeatSummaryReturn() {
        passengersWithSeat.forEach(function(pw) {
            const idx = pw.index;
            const el = document.getElementById('seat_display_return_' + idx);
            if (!el) return;
            const removeBtn = document.querySelector('#seat_summary_list_return div[data-passenger-index="' + idx + '"] .seat-remove-btn-return');
            if (assignmentsReturn[idx]) {
                const a = assignmentsReturn[idx];
                const typeLabel = (a.type || '').replace(/_/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); });
                el.textContent = a.id + ' - ' + typeLabel + ' - ₱' + a.price.toFixed(2);
                el.className = 'text-gray-800 font-medium';
                if (removeBtn) removeBtn.classList.remove('hidden');
            } else {
                el.textContent = '+ Select seat';
                el.className = 'text-gray-500';
                if (removeBtn) removeBtn.classList.add('hidden');
            }
        });
    }

    function updateHiddenInputsReturn() {
        <?php foreach ($passenger_list as $idx => $p): ?>
        <?php if (strtolower($p['type']) !== 'infant'): ?>
        (function() {
            var idx = <?php echo $idx; ?>;
            var a = assignmentsReturn[idx];
            var elSeat = document.getElementById('input_passenger_seat_return_' + idx);
            var elType = document.getElementById('input_passenger_seat_type_return_' + idx);
            var elPrice = document.getElementById('input_passenger_seat_price_return_' + idx);
            if (elSeat) elSeat.value = a ? a.id : '';
            if (elType) elType.value = a ? a.type : '';
            if (elPrice) elPrice.value = a ? a.price : 0;
        })();
        <?php endif; ?>
        <?php endforeach; ?>
    }

    function updateReturnSeatFees() {
        let total = 0;
        Object.values(assignmentsReturn).forEach(function(a) { total += a.price; });
        window.returnSeatFeesTotal = total;
        const feesEl = document.getElementById('seat_fees_display_return');
        if (feesEl) feesEl.textContent = '₱ ' + total.toFixed(2);
        if (window.updateSeatFees) window.updateSeatFees();
    }

    // Auto-assign return seats for passengers with no selection. Economy: no auto-assign (N/A if not selected).
    function autoAssignEmptySeatsReturn() {
        if (fareClassReturn === 'Economy') return;
        const allowedTypes = allowedSeatTypesForCabinReturn(fareClassReturn);
        const alreadyAssigned = new Set(Object.values(assignmentsReturn).map(function(a) { return a.id; }));
        const available = seatMapData.filter(function(s) {
            return s.status === 'available' && allowedTypes.indexOf(s.type) !== -1 && !alreadyAssigned.has(s.id);
        });
        available.sort(function(a, b) {
            const aExit = a.is_exit_row ? 1 : 0;
            const bExit = b.is_exit_row ? 1 : 0;
            return aExit - bExit;
        });
        let idx = 0;
        passengersWithSeat.forEach(function(pw) {
            if (assignmentsReturn[pw.index]) return;
            while (idx < available.length) {
                const seat = available[idx++];
                if (seat.is_exit_row && pw.type !== 'Adult') continue;
                // Economy: no fee when auto-assigned; fee only if user manually selects.
                const price = (fareClassReturn === 'Economy') ? 0 : (seatFeeIncludedReturn(fareClassReturn) ? 0 : (seat.price || 0));
                assignmentsReturn[pw.index] = { id: seat.id, type: seat.type, price: price };
                break;
            }
        });
        updateSeatSummaryReturn();
        updateHiddenInputsReturn();
        updateReturnSeatFees();
        renderSeatMap();
    }
    window.autoAssignSeatsReturn = autoAssignEmptySeatsReturn;

    document.querySelectorAll('.seat-select-btn-return').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const idx = parseInt(btn.getAttribute('data-passenger-index'), 10);
            currentSelectPassengerIndex = idx;
            const msg = document.getElementById('seat_map_message_return');
            if (msg) msg.classList.remove('hidden');
            renderSeatMap();
        });
    });

    document.querySelectorAll('.seat-remove-btn-return').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const idx = parseInt(btn.getAttribute('data-passenger-index'), 10);
            const prev = assignmentsReturn[idx];
            if (prev && prev.id && window.flightIdReturn) {
                window.seatHoldAction(window.flightIdReturn, prev.id, 'release').then(function() {});
            }
            delete assignmentsReturn[idx];
            updateSeatSummaryReturn();
            updateHiddenInputsReturn();
            updateReturnSeatFees();
            renderSeatMap();
        });
    });

    renderSeatMap();
})();

// Checked bag add-on: separate blocks for outbound and return
(function() {
    function updateBaggageTotal() {
        const bagOut = parseFloat(document.getElementById('checked_bag_add_price')?.value || 0) || 0;
        const bagRet = parseFloat(document.getElementById('checked_bag_return_price')?.value || 0) || 0;
        const total = bagOut + bagRet;
        const sidebarRow = document.getElementById('sidebar_baggage_row');
        const sidebarFees = document.getElementById('sidebar_baggage_fees');
        if (total > 0) {
            if (sidebarRow) sidebarRow.style.display = 'flex';
            if (sidebarFees) sidebarFees.textContent = '₱ ' + total.toFixed(2);
        } else {
            if (sidebarRow) sidebarRow.style.display = 'none';
            if (sidebarFees) sidebarFees.textContent = '₱ 0.00';
        }
        if (window.updateSeatFees) window.updateSeatFees();
    }
    // Outbound add bags
    const addBagsOutBtn = document.getElementById('add_bags_outbound_btn');
    const addBlockOut = document.getElementById('checked_bag_add_block_outbound');
    const selectOut = document.getElementById('checked_bag_add_kg');
    const priceOut = document.getElementById('checked_bag_add_price');
    const displayOut = document.getElementById('checked_bag_add_display');
    if (addBagsOutBtn && addBlockOut && selectOut && priceOut) {
        addBagsOutBtn.addEventListener('click', function() {
            addBlockOut.style.display = addBlockOut.style.display === 'none' ? 'block' : 'none';
        });
        selectOut.addEventListener('change', function() {
            const opt = selectOut.options[selectOut.selectedIndex];
            const kg = opt ? opt.value : '';
            const p = opt && opt.getAttribute('data-price') ? parseFloat(opt.getAttribute('data-price')) : 0;
            priceOut.value = p;
            displayOut.textContent = kg && p > 0 ? 'Added: ' + kg + ' kg — ₱ ' + p.toFixed(2) : '';
            updateBaggageTotal();
        });
    }
    // Return add bags (round-trip only)
    const addBagsRetBtn = document.getElementById('add_bags_return_btn');
    const addBlockRet = document.getElementById('checked_bag_add_block_return');
    const selectRet = document.getElementById('checked_bag_return_kg');
    const priceRet = document.getElementById('checked_bag_return_price');
    const displayRet = document.getElementById('checked_bag_return_display');
    if (addBagsRetBtn && addBlockRet && selectRet && priceRet) {
        addBagsRetBtn.addEventListener('click', function() {
            addBlockRet.style.display = addBlockRet.style.display === 'none' ? 'block' : 'none';
        });
        selectRet.addEventListener('change', function() {
            const opt = selectRet.options[selectRet.selectedIndex];
            const kg = opt ? opt.value : '';
            const p = opt && opt.getAttribute('data-price') ? parseFloat(opt.getAttribute('data-price')) : 0;
            priceRet.value = p;
            displayRet.textContent = kg && p > 0 ? 'Added: ' + kg + ' kg — ₱ ' + p.toFixed(2) : '';
            updateBaggageTotal();
        });
    }
})();
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

