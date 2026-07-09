<?php
/**
 * Flight Search Results Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Displays flight search results in a dedicated results page.
 * Allows editing search criteria and passenger/class selection.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Flight Search Results';

require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/BookingItem.php';

$flightModel = new Flight();

// Get search parameters from URL
$trip_type = isset($_GET['trip_type']) ? $_GET['trip_type'] : 'one-way';
$flight_origin = isset($_GET['flight_origin']) ? trim($_GET['flight_origin']) : null;
$flight_destination = isset($_GET['flight_destination']) ? trim($_GET['flight_destination']) : null;
$flight_date_from = isset($_GET['flight_date_from']) ? trim($_GET['flight_date_from']) : null;
$flight_date_to = isset($_GET['flight_date_to']) ? trim($_GET['flight_date_to']) : null;

// Only allow search when origin/destination are from the list with code (e.g. Manila (MNL))
$allowed_airports = [
    'Bacolod (BCD)', 'Baguio (BAG)', 'Basco, Batanes (BSO)', 'Bongao, Tawi-Tawi (TWT)',
    'Busuanga/Coron (USU)', 'Butuan (BXU)', 'Cagayan de Oro (CGY)', 'Caticlan/Boracay (MPH)',
    'Cauayan, Isabela (CYZ)', 'Cebu (CEB)', 'Clark (CRK)', 'Camiguin (CGM)', 'Cotabato (CBO)',
    'Davao (DVO)', 'Dipolog (DPL)', 'Dumaguete (DGT)', 'General Santos (GES)',
    'Iloilo (ILO)', 'Jolo (JOL)', 'Kalibo (KLO)', 'Laoag (LAO)', 'Legazpi (DRP)', 'Manila (MNL)',
    'Marinduque (MRQ)', 'Naga (WNP)', 'Ozamiz (OZC)', 'Pagadian (PAG)', 'Puerto Princesa (PPS)',
    'Roxas (RXS)', 'San Jose, Mindoro (SJI)', 'Siargao (IAO)', 'Surigao (SUG)', 'Tablas/Romblon (TBH)',
    'Tacloban (TAC)', 'Tagbilaran, Bohol (TAG)', 'Tuguegarao (TUG)', 'Virac (VRC)', 'Zamboanga (ZAM)',
];
$all_flights_for_list = $flightModel->readAll();
$db_airports = array_unique(array_merge(
    array_column($all_flights_for_list, 'origin'),
    array_column($all_flights_for_list, 'destination')
));
$allowed_list = array_values(array_unique(array_merge($allowed_airports, $db_airports)));
$allowed_list_lower = array_map('strtolower', $allowed_list);
$invalid_airport_message = '';
if ($flight_origin !== null && $flight_origin !== '' && !in_array(strtolower($flight_origin), $allowed_list_lower)) {
    $flight_origin = null;
    $invalid_airport_message = 'Please select airports from the list with code (e.g. Manila (MNL)). Type city or code and choose from the dropdown.';
}
if ($flight_destination !== null && $flight_destination !== '' && !in_array(strtolower($flight_destination), $allowed_list_lower)) {
    $flight_destination = null;
    if ($invalid_airport_message === '') {
        $invalid_airport_message = 'Please select airports from the list with code (e.g. Cebu (CEB)). Type city or code and choose from the dropdown.';
    }
}

// Get passenger quantities and class parameters (default values)
$adult_qty = isset($_GET['adult_qty']) ? (int)$_GET['adult_qty'] : 1;
$child_qty = isset($_GET['child_qty']) ? (int)$_GET['child_qty'] : 0;
$infant_lap_qty = isset($_GET['infant_lap_qty']) ? (int)$_GET['infant_lap_qty'] : 0;
$infant_seat_qty = isset($_GET['infant_seat_qty']) ? (int)$_GET['infant_seat_qty'] : 0;
// Calculate total infant_qty from lap + seat
$infant_qty = $infant_lap_qty + $infant_seat_qty;
$selected_travel_class = isset($_GET['travel_class']) ? $_GET['travel_class'] : 'Economy';

/**
 * Normalize date input to Y-m-d (supports "YYYY-MM-DD" and "YYYY MM DD").
 */
function normalizeDateInput(?string $value): ?string {
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }

    if (preg_match('/^(\d{4})[-\s\/](\d{2})[-\s\/](\d{2})$/', $value, $m)) {
        return $m[1] . '-' . $m[2] . '-' . $m[3];
    }

    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return null;
    }
    return date('Y-m-d', $timestamp);
}

$flight_date_from = normalizeDateInput($flight_date_from);
$flight_date_to = normalizeDateInput($flight_date_to);

// Fetch flights based on search
$flights = [];
$return_flights = [];
$outbound_date_strip = [];
$return_date_strip = [];

// Perform search only when criteria AND departure date provided; results strictly by exact date
if (($flight_origin || $flight_destination) && $flight_date_from) {
    // Outbound: exact departure date only — only flights on the selected date
    $flights = $flightModel->readAll(
        $flight_origin ?: null, 
        $flight_destination ?: null, 
        $flight_date_from ?: null, 
        $flight_date_from ?: null,
        $selected_travel_class ?: null
    );
    
    if ($trip_type === 'round-trip' && $flight_origin && $flight_destination) {
        // Return: exact return date only (same day)
        $return_flights = $flightModel->readAll(
            $flight_destination ?: null, 
            $flight_origin ?: null, 
            $flight_date_to ?: null, 
            $flight_date_to ?: null,
            $selected_travel_class ?: null
        );
    }
} else {
    $flights = [];
}

// Build return date strip for round-trip so users can jump to days with return availability.
if ($trip_type === 'round-trip' && $flight_origin && $flight_destination && $flight_date_to) {
    try {
        $selectedReturnDate = new DateTime($flight_date_to);
        $stripStart = (clone $selectedReturnDate)->modify('-1 day');
        $stripDays = 30;
        $stripEnd = (clone $stripStart)->modify('+' . ($stripDays - 1) . ' days');
        $stripReturnFlights = $flightModel->readAll(
            $flight_destination ?: null,
            $flight_origin ?: null,
            $stripStart->format('Y-m-d'),
            $stripEnd->format('Y-m-d'),
            $selected_travel_class ?: null
        );

        $countByDate = [];
        foreach ($stripReturnFlights as $stripFlight) {
            $dateKey = date('Y-m-d', strtotime((string)$stripFlight['departure_date']));
            if (!isset($countByDate[$dateKey])) {
                $countByDate[$dateKey] = 0;
            }
            $countByDate[$dateKey]++;
        }

        $today = date('Y-m-d');
        for ($i = 0; $i < $stripDays; $i++) {
            $dateObj = (clone $stripStart)->modify('+' . $i . ' day');
            $dateKey = $dateObj->format('Y-m-d');
            $count = (int)($countByDate[$dateKey] ?? 0);
            $availabilityLabel = $count > 0
                ? ($count . ' ' . ($count === 1 ? 'Flight' : 'Flights'))
                : (($dateKey < $today) ? 'Not Available' : 'No Flights');

            $queryParams = $_GET;
            unset($queryParams['page']);
            $queryParams['flight_date_to'] = $dateKey;

            $return_date_strip[] = [
                'day_label' => $dateObj->format('D d M'),
                'availability_label' => $availabilityLabel,
                'count' => $count,
                'is_selected' => $dateKey === $selectedReturnDate->format('Y-m-d'),
                'url' => 'flight_results.php?' . http_build_query($queryParams),
            ];
        }
    } catch (Exception $e) {
        $return_date_strip = [];
    }
}

// Build outbound date strip (continuous upcoming dates) to quickly jump to nearby dates.
if (($flight_origin || $flight_destination) && $flight_date_from) {
    try {
        $selectedDate = new DateTime($flight_date_from);
        $stripStart = (clone $selectedDate)->modify('-1 day');
        $stripDays = 30; // show a long continuous date timeline
        $stripEnd = (clone $stripStart)->modify('+' . ($stripDays - 1) . ' days');

        $stripFlights = $flightModel->readAll(
            $flight_origin ?: null,
            $flight_destination ?: null,
            $stripStart->format('Y-m-d'),
            $stripEnd->format('Y-m-d'),
            $selected_travel_class ?: null
        );

        $countByDate = [];
        foreach ($stripFlights as $stripFlight) {
            $dateKey = date('Y-m-d', strtotime((string)$stripFlight['departure_date']));
            if (!isset($countByDate[$dateKey])) {
                $countByDate[$dateKey] = 0;
            }
            $countByDate[$dateKey]++;
        }

        $today = date('Y-m-d');
        for ($i = 0; $i < $stripDays; $i++) {
            $dateObj = (clone $stripStart)->modify('+' . $i . ' day');
            $dateKey = $dateObj->format('Y-m-d');
            $count = (int)($countByDate[$dateKey] ?? 0);

            if ($count > 0) {
                $availabilityLabel = $count . ' ' . ($count === 1 ? 'Flight' : 'Flights');
            } else {
                $availabilityLabel = ($dateKey < $today) ? 'Not Available' : 'No Flights';
            }

            $queryParams = $_GET;
            unset($queryParams['page']);
            $queryParams['flight_date_from'] = $dateKey;

            $outbound_date_strip[] = [
                'date_key' => $dateKey,
                'day_label' => $dateObj->format('D d M'),
                'availability_label' => $availabilityLabel,
                'count' => $count,
                'is_selected' => $dateKey === $selectedDate->format('Y-m-d'),
                'url' => 'flight_results.php?' . http_build_query($queryParams),
            ];
        }
    } catch (Exception $e) {
        $outbound_date_strip = [];
    }
}

// Pagination for flights
$items_per_page = 10;
$current_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$total_flights = count($flights);
$total_pages_flights = ceil($total_flights / $items_per_page);
$offset_flights = ($current_page - 1) * $items_per_page;
$paginated_flights = array_slice($flights, $offset_flights, $items_per_page);

// Pagination for return flights
$total_return_flights = count($return_flights);
$total_pages_return_flights = ceil($total_return_flights / $items_per_page);
$offset_return_flights = ($current_page - 1) * $items_per_page;
$paginated_return_flights = array_slice($return_flights, $offset_return_flights, $items_per_page);

// Philippine airports for autocomplete: type "manila" or "MNL" to get "Manila (MNL)"
$ph_airports = [
    'Bacolod (BCD)', 'Baguio (BAG)', 'Basco, Batanes (BSO)', 'Bongao, Tawi-Tawi (TWT)',
    'Busuanga/Coron (USU)', 'Butuan (BXU)', 'Cagayan de Oro (CGY)', 'Caticlan/Boracay (MPH)',
    'Cauayan, Isabela (CYZ)', 'Cebu (CEB)', 'Clark (CRK)', 'Camiguin (CGM)', 'Cotabato (CBO)',
    'Davao (DVO)', 'Dipolog (DPL)', 'Dumaguete (DGT)', 'General Santos (GES)',
    'Iloilo (ILO)', 'Jolo (JOL)', 'Kalibo (KLO)', 'Laoag (LAO)', 'Legazpi (DRP)', 'Manila (MNL)',
    'Marinduque (MRQ)', 'Naga (WNP)', 'Ozamiz (OZC)', 'Pagadian (PAG)', 'Puerto Princesa (PPS)',
    'Roxas (RXS)', 'San Jose, Mindoro (SJI)', 'Siargao (IAO)', 'Surigao (SUG)', 'Tablas/Romblon (TBH)',
    'Tacloban (TAC)', 'Tagbilaran, Bohol (TAG)', 'Tuguegarao (TUG)', 'Virac (VRC)', 'Zamboanga (ZAM)',
];
$all_flights = $all_flights_for_list;
$db_cities = array_unique(array_merge(
    array_column($all_flights, 'origin'),
    array_column($all_flights, 'destination')
));
$all_cities = array_values(array_unique(array_merge($ph_airports, $db_cities)));
sort($all_cities);

require_once __DIR__ . '/includes/student_header.php';
?>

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
            <div class="w-12 h-1 bg-indigo-600"></div>
            
            <!-- Step 2: Results -->
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                    2
                </div>
                <span class="ml-2 font-medium text-indigo-600">Results</span>
            </div>
            <div class="w-12 h-1 bg-gray-300"></div>
            
            <!-- Step 3: Booking Details -->
            <div class="flex items-center">
                <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                    3
                </div>
                <span class="ml-2 text-sm font-medium text-gray-600">Booking Details</span>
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

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Flight Search Results</h1>
        <p class="text-gray-600">Find your perfect flight</p>
    </div>
    <button type="button" id="editSearchToggle" class="inline-flex items-center gap-2 px-4 py-2 border border-indigo-600 text-indigo-600 hover:bg-indigo-50 rounded-lg font-medium transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
        Edit Search
    </button>
</div>

<?php if (!empty($invalid_airport_message)): ?>
<div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-lg text-amber-800 text-sm">
    <?php echo htmlspecialchars($invalid_airport_message); ?>
</div>
<?php endif; ?>

<!-- Edit Search Panel (collapsible) -->
<div id="editSearchPanel" class="hidden mb-6 bg-white rounded-lg shadow-md p-6 border border-indigo-100">
    <h3 class="text-lg font-bold text-gray-800 mb-4">Modify your search</h3>
    <form method="GET" action="flight_results.php" class="space-y-4" onsubmit="return validateEditFlightSearch()" autocomplete="off">
        <!-- Trip Type Selection -->
        <div class="flex space-x-4 mb-4">
            <label class="flex items-center space-x-2 cursor-pointer">
                <input type="radio" name="trip_type" value="one-way" <?php echo $trip_type === 'one-way' ? 'checked' : ''; ?> 
                       class="w-4 h-4 text-indigo-600 focus:ring-indigo-500" onchange="toggleReturnDateEdit(this.value)">
                <span class="text-sm font-medium text-gray-700">One Way</span>
            </label>
            <label class="flex items-center space-x-2 cursor-pointer">
                <input type="radio" name="trip_type" value="round-trip" <?php echo $trip_type === 'round-trip' ? 'checked' : ''; ?> 
                       class="w-4 h-4 text-indigo-600 focus:ring-indigo-500" onchange="toggleReturnDateEdit(this.value)">
                <span class="text-sm font-medium text-gray-700">Round Trip</span>
            </label>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-1">From (Departure)</label>
                <input type="text" 
                       id="edit_flight_origin_input"
                       name="flight_origin" 
                       value="<?php echo htmlspecialchars($flight_origin ?? ''); ?>" 
                       autocomplete="off"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="e.g. Manila (MNL)"
                       oninput="filterEditSuggestions('origin', this.value)"
                       onfocus="showEditSuggestions('origin', this.value)"
                       onblur="hideEditSuggestions('origin')">
                <div id="edit_origin_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto"></div>
            </div>
            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-1">To (Destination)</label>
                <input type="text" 
                       id="edit_flight_destination_input"
                       name="flight_destination" 
                       value="<?php echo htmlspecialchars($flight_destination ?? ''); ?>" 
                       autocomplete="off"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       placeholder="e.g. Cebu (CEB)"
                       oninput="filterEditSuggestions('destination', this.value)"
                       onfocus="showEditSuggestions('destination', this.value)"
                       onblur="hideEditSuggestions('destination')">
                <div id="edit_destination_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto"></div>
                <p class="text-xs text-gray-500 mt-1">Select from list with code (e.g. Cebu (CEB))</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Departure</label>
                <input type="date" name="flight_date_from" value="<?php echo htmlspecialchars($flight_date_from ?? ''); ?>" 
                       min="<?php echo date('Y-m-d'); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div id="edit_return_date_container" style="display: <?php echo $trip_type === 'round-trip' ? 'block' : 'none'; ?>;">
                <label class="block text-sm font-medium text-gray-700 mb-1">Return Date</label>
                <input type="date" name="flight_date_to" value="<?php echo htmlspecialchars($flight_date_to ?? ''); ?>" 
                       min="<?php echo date('Y-m-d'); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-1">Passenger & Class</label>
                <button type="button" onclick="toggleEditPassengerModal()" class="w-full px-3 py-2 border border-gray-300 rounded-md bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-left flex items-center justify-between">
                    <span id="edit_passenger_summary" class="text-sm font-medium text-gray-700">
                        <?php 
                        $total = $adult_qty + $child_qty + $infant_qty;
                        $summary = $total . ' Passenger' . ($total > 1 ? 's' : '') . ', ' . $selected_travel_class;
                        echo htmlspecialchars($summary);
                        ?>
                    </span>
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
                
                <!-- Passenger Selection Dropdown -->
                <div id="edit_passenger_modal" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-xl">
                    <div class="p-4 space-y-4">
                        <!-- Passenger Selection -->
                        <div>
                            <p class="text-sm font-medium text-gray-700 mb-3">Passengers</p>
                            <div class="space-y-3">
                                <!-- Adult -->
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="font-medium text-gray-800">Adults</p>
                                        <p class="text-xs text-gray-500">12yrs and above</p>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <button type="button" onclick="changeEditQty('adult', -1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                            −
                                        </button>
                                        <input type="number" name="adult_qty" id="edit_adult_qty" value="<?php echo $adult_qty; ?>" min="0" max="9" readonly
                                               class="w-12 text-center border-0 focus:ring-0 font-semibold text-gray-800">
                                        <button type="button" onclick="changeEditQty('adult', 1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                            +
                                        </button>
                                    </div>
                                </div>
                                <!-- Child -->
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="font-medium text-gray-800">Children</p>
                                        <p class="text-xs text-gray-500">2-11yrs</p>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <button type="button" onclick="changeEditQty('child', -1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                            −
                                        </button>
                                        <input type="number" name="child_qty" id="edit_child_qty" value="<?php echo $child_qty; ?>" min="0" max="9" readonly
                                               class="w-12 text-center border-0 focus:ring-0 font-semibold text-gray-800">
                                        <button type="button" onclick="changeEditQty('child', 1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                            +
                                        </button>
                                    </div>
                                </div>
                                <!-- Infant -->
                                <div class="space-y-3">
                                    <!-- Infant on Lap -->
                                    <div class="flex items-center justify-between">
                                        <div class="flex-1">
                                            <p class="font-medium text-indigo-600">Infant on Lap</p>
                                            <p class="text-xs text-gray-500">Your infant will not require a seat</p>
                                        </div>
                                        <div class="flex items-center space-x-3">
                                            <button type="button" onclick="changeEditInfantQty('lap', -1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                                −
                                            </button>
                                            <input type="number" name="infant_lap_qty" id="edit_infant_lap_qty" value="<?php echo $infant_lap_qty; ?>" min="0" max="9" readonly
                                                   class="w-12 text-center border-0 focus:ring-0 font-semibold text-gray-800">
                                            <button type="button" onclick="changeEditInfantQty('lap', 1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                                +
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <!-- Divider -->
                                    <div class="border-t border-gray-200"></div>
                                    
                                    <!-- Infant on Seat -->
                                    <div class="flex items-center justify-between">
                                        <div class="flex-1">
                                            <p class="font-medium text-indigo-600">Infant on Seat</p>
                                            <p class="text-xs text-gray-500">under 2 years</p>
                                        </div>
                                        <div class="flex items-center space-x-3">
                                            <button type="button" onclick="changeEditInfantQty('seat', -1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                                −
                                            </button>
                                            <input type="number" name="infant_seat_qty" id="edit_infant_seat_qty" value="<?php echo $infant_seat_qty; ?>" min="0" max="9" readonly
                                                   class="w-12 text-center border-0 focus:ring-0 font-semibold text-gray-800">
                                            <button type="button" onclick="changeEditInfantQty('seat', 1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                                +
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <!-- Hidden input for total infant_qty (calculated from lap + seat) -->
                                    <input type="hidden" name="infant_qty" id="edit_infant_qty" value="<?php echo $infant_qty; ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Travel Class Selection -->
                        <div class="pt-4 border-t border-gray-200">
                            <p class="text-sm font-medium text-gray-700 mb-3">Travel Class</p>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" onclick="selectEditTravelClass('Economy')" 
                                        id="edit_class_economy"
                                        class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $selected_travel_class === 'Economy' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                    Economy
                                </button>
                                <button type="button" onclick="selectEditTravelClass('Premium Economy')" 
                                        id="edit_class_premium"
                                        class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $selected_travel_class === 'Premium Economy' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                    Premium economy
                                </button>
                                <button type="button" onclick="selectEditTravelClass('Business')" 
                                        id="edit_class_business"
                                        class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $selected_travel_class === 'Business' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                    Business
                                </button>
                                <button type="button" onclick="selectEditTravelClass('First')" 
                                        id="edit_class_first"
                                        class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $selected_travel_class === 'First' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                    First
                                </button>
                            </div>
                            <input type="hidden" name="travel_class" id="edit_form_travel_class" value="<?php echo htmlspecialchars($selected_travel_class); ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-semibold">
            Search Again
        </button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <!-- Left Sidebar - Filters -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-lg shadow-md p-4 sticky top-4">
            <h3 class="text-lg font-bold text-gray-800 mb-4">Filters</h3>
            
            <!-- Airlines Filter -->
            <div class="mb-6">
                <div class="flex justify-between items-center mb-2">
                    <h4 class="font-semibold text-gray-700">Airlines</h4>
                </div>
                <?php
                $unique_airlines = array_unique(array_column($all_flights, 'airline'));
                sort($unique_airlines);
                foreach ($unique_airlines as $airline): ?>
                    <label class="flex items-center py-2">
                        <input type="checkbox" 
                               class="filter-airline w-4 h-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded" 
                               value="<?php echo htmlspecialchars($airline); ?>"
                               onchange="applyFilters()">
                        <span class="ml-2 text-sm text-gray-700"><?php echo htmlspecialchars($airline); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            
            <!-- Stops Filter -->
            <div class="mb-6">
                <div class="flex justify-between items-center mb-2">
                    <h4 class="font-semibold text-gray-700">Stops</h4>
                </div>
                <label class="flex items-center py-2">
                    <input type="checkbox" 
                           class="filter-stops w-4 h-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded" 
                           value="0"
                           onchange="applyFilters()">
                    <span class="ml-2 text-sm text-gray-700">Direct</span>
                </label>
                <label class="flex items-center py-2">
                    <input type="checkbox" 
                           class="filter-stops w-4 h-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded" 
                           value="1"
                           onchange="applyFilters()">
                    <span class="ml-2 text-sm text-gray-700">1 Stop</span>
                </label>
                <label class="flex items-center py-2">
                    <input type="checkbox" 
                           class="filter-stops w-4 h-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded" 
                           value="2"
                           onchange="applyFilters()">
                    <span class="ml-2 text-sm text-gray-700">2+ Stops</span>
                </label>
            </div>
        </div>
    </div>
    
    <!-- Main Content - Flight Results -->
    <div class="lg:col-span-3">
        <?php if (!empty($outbound_date_strip)): ?>
            <div class="bg-white rounded-lg shadow-md p-3 mb-4">
                <div class="overflow-x-auto">
                    <div class="min-w-max grid grid-flow-col auto-cols-[150px] gap-2">
                        <?php foreach ($outbound_date_strip as $dayItem): ?>
                            <?php
                                $isSelected = !empty($dayItem['is_selected']);
                                $hasFlights = ((int)$dayItem['count']) > 0;
                                $cardClass = $isSelected
                                    ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                                    : ($hasFlights ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200');
                            ?>
                            <a href="<?php echo htmlspecialchars($dayItem['url']); ?>"
                               class="block border rounded-lg px-3 py-3 transition <?php echo $cardClass; ?>">
                                <p class="text-sm font-semibold"><?php echo htmlspecialchars($dayItem['day_label']); ?></p>
                                <p class="text-sm mt-1 font-medium"><?php echo htmlspecialchars($dayItem['availability_label']); ?></p>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($flights) && ($flight_origin || $flight_destination || $flight_date_from)): ?>
            <div class="bg-white rounded-lg shadow-md p-8 text-center">
                <p class="text-gray-500 text-lg mb-4">No flights found for your search criteria.</p>
                <a href="flights.php" class="text-indigo-600 hover:text-indigo-800 font-medium underline">Try a new search</a>
            </div>
        <?php elseif (empty($flights)): ?>
            <div class="bg-white rounded-lg shadow-md p-8 text-center">
                <p class="text-gray-500 text-lg mb-4">Please enter search criteria to find flights.</p>
                <a href="flights.php" class="text-indigo-600 hover:text-indigo-800 font-medium underline">Start a new search</a>
            </div>
        <?php else: ?>
            <!-- Results Header -->
            <div class="bg-white rounded-lg shadow-md p-4 mb-4">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">
                            Flights from <?php echo htmlspecialchars($flight_origin ?: 'Any'); ?> to <?php echo htmlspecialchars($flight_destination ?: 'Any'); ?>
                        </h2>
                        <p class="text-sm text-gray-600 mt-1">Found <span id="flight-count"><?php echo count($flights); ?></span> flight(s)</p>
                    </div>
                    <select id="sort-select" 
                            class="px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            onchange="applySort()">
                        <option value="price-asc">Sort by: Price (Low to High)</option>
                        <option value="price-desc">Sort by: Price (High to Low)</option>
                        <option value="duration-asc">Sort by: Duration (Shortest)</option>
                        <option value="duration-desc">Sort by: Duration (Longest)</option>
                        <option value="departure-asc">Sort by: Departure Time (Earliest)</option>
                        <option value="departure-desc">Sort by: Departure Time (Latest)</option>
                    </select>
                </div>
            </div>
            
            <!-- Flight Results -->
            <?php if ($trip_type === 'round-trip'): ?>
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Outbound Flights</h3>
            <?php endif; ?>
            
            <div id="flight-results-container" class="space-y-4">
                <?php foreach ($paginated_flights as $flight): 
                    // Calculate duration from departure and arrival times
                    if (isset($flight['arrival_date']) && $flight['arrival_date']) {
                        $departure = new DateTime($flight['departure_date']);
                        $arrival = new DateTime($flight['arrival_date']);
                        $diff = $departure->diff($arrival);
                        $hours = $diff->h + ($diff->days * 24);
                        $minutes = $diff->i;
                        $arrival_time = date('H:i', strtotime($flight['arrival_date']));
                        $arrival_date_display = date('M d, Y', strtotime($flight['arrival_date']));
                        $duration_minutes = ($hours * 60) + $minutes;
                    } elseif (isset($flight['duration'])) {
                        $duration = $flight['duration'] ?? 1.00;
                        $hours = floor($duration);
                        $minutes = round(($duration - $hours) * 60);
                        $arrival_time = date('H:i', strtotime($flight['departure_date'] . ' + ' . $hours . ' hours + ' . $minutes . ' minutes'));
                        $arrival_date_display = date('M d, Y', strtotime($flight['departure_date'] . ' + ' . $hours . ' hours + ' . $minutes . ' minutes'));
                        $duration_minutes = ($hours * 60) + $minutes;
                    } else {
                        $hours = 1;
                        $minutes = 0;
                        $arrival_time = date('H:i', strtotime($flight['departure_date'] . ' +1 hour'));
                        $arrival_date_display = date('M d, Y', strtotime($flight['departure_date'] . ' +1 hour'));
                        $duration_minutes = 60;
                    }
                    
                    // Get stops information
                    $stops = $flight['stops'] ?? 0;
                    $price = (float)($flight['price'] ?? 0) * 1.12; // Base fare + 12% tax per person
                    $departure_timestamp = strtotime($flight['departure_date']);
                ?>
                    <div class="flight-card bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition" 
                         data-flight-id="<?php echo $flight['flight_id']; ?>"
                         data-airline="<?php echo htmlspecialchars($flight['airline']); ?>"
                         data-stops="<?php echo $stops; ?>"
                         data-price="<?php echo $price; ?>"
                         data-duration="<?php echo $duration_minutes; ?>"
                         data-departure="<?php echo $departure_timestamp; ?>">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center space-x-4">
                                        <?php
                                        // Get airline image from file system
                                        $sanitized_airline = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($flight['airline']));
                                        $airline_image_path = __DIR__ . '/../storage/airlines/airline_' . $sanitized_airline . '.jpg';
                                        $airline_image_url = file_exists($airline_image_path) 
                                            ? '../storage/airlines/airline_' . $sanitized_airline . '.jpg'
                                            : null;
                                        ?>
                                        <?php if ($airline_image_url): ?>
                                            <img src="<?php echo htmlspecialchars($airline_image_url); ?>" 
                                                 alt="<?php echo htmlspecialchars($flight['airline']); ?>"
                                                 class="w-16 h-16 object-contain">
                                        <?php else: ?>
                                            <div class="text-3xl">✈️</div>
                                        <?php endif; ?>
                                        <div>
                                            <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></h3>
                                            <p class="text-sm text-gray-600">Flight ID: <?php echo $flight['flight_id']; ?></p>
                                        </div>
                                    </div>
                                    <button onclick="toggleFlightDetails(<?php echo $flight['flight_id']; ?>)" 
                                            class="flex items-center text-gray-600 hover:text-indigo-600 transition">
                                        <span class="text-sm font-medium mr-2">Details</span>
                                        <svg id="arrow-<?php echo $flight['flight_id']; ?>" class="w-5 h-5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </button>
                                </div>
                                
                                <div class="grid grid-cols-3 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-500 mb-1">Departure</p>
                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('H:i', strtotime($flight['departure_date'])); ?></p>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($flight['origin']); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo date('M d, Y', strtotime($flight['departure_date'])); ?></p>
                                    </div>
                                    <div class="flex flex-col items-center justify-center text-center">
                                        <p class="text-sm text-gray-500 mb-1">Duration</p>
                                        <p class="text-sm font-medium text-gray-700">
                                            <?php echo $hours . 'h ' . str_pad($minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?>
                                        </p>
                                        <div class="flex items-center gap-2 w-full my-2">
                                            <span class="flex-1 border-t border-gray-300"></span>
                                            <span class="text-indigo-600" aria-hidden="true">
                                                <svg class="w-5 h-5 rotate-90" fill="currentColor" viewBox="0 0 24 24"><path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
                                            </span>
                                            <span class="flex-1 border-t border-gray-300"></span>
                                        </div>
                                        <p class="text-xs text-gray-500">
                                            <?php 
                                            if ($stops == 0) {
                                                echo 'Non-stop';
                                            } elseif ($stops == 1) {
                                                echo '1 Stop';
                                            } else {
                                                echo $stops . ' Stops';
                                            }
                                            ?>
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm text-gray-500 mb-1">Arrival</p>
                                        <p class="text-lg font-semibold text-gray-800"><?php echo $arrival_time; ?></p>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo $arrival_date_display; ?></p>
                                    </div>
                                </div>
                                
                                <!-- Details Section (Hidden by default) - use single admin-added airline image only -->
                                <div id="details-<?php echo $flight['flight_id']; ?>" class="hidden mt-4 pt-4 border-t border-gray-200">
                                    <?php if ($stops > 0): ?>
                                        <!-- Connecting Flight Details with Segments -->
                                        <div class="space-y-4">
                                            <!-- Overall Summary -->
                                            <div class="flex items-center justify-between mb-6 pb-4 border-b">
                                                <div class="flex items-center space-x-3">
                                                    <?php if ($airline_image_url): ?>
                                                        <img src="<?php echo htmlspecialchars($airline_image_url); ?>" alt="<?php echo htmlspecialchars($flight['airline']); ?>" class="w-10 h-10 object-contain">
                                                    <?php else: ?>
                                                        <span class="text-2xl">✈️</span>
                                                    <?php endif; ?>
                                                    <div>
                                                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center space-x-4">
                                                    <div class="text-right">
                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['departure_date'])); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars(explode('(', $flight['origin'])[0] ?? $flight['origin']); ?></p>
                                                    </div>
                                                    <div class="flex items-center space-x-2">
                                                        <div class="border-t-2 border-gray-300 w-16"></div>
                                                        <div class="text-center">
                                                            <p class="text-xs font-medium text-gray-700"><?php echo $stops; ?> stop<?php echo $stops > 1 ? 's' : ''; ?></p>
                                                            <p class="text-sm font-medium text-gray-800"><?php echo $hours . 'h ' . str_pad($minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                        </div>
                                                        <div class="border-t-2 border-gray-300 w-16"></div>
                                                    </div>
                                                    <div class="text-left">
                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars(explode('(', $flight['destination'])[0] ?? $flight['destination']); ?></p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Flight Segments Timeline -->
                                            <div class="relative pl-8">
                                                <!-- Vertical Line -->
                                                <div class="absolute left-3 top-0 bottom-0 w-0.5 bg-gray-400"></div>
                                                
                                                <?php
                                                // First Segment
                                                $seg1_departure = new DateTime($flight['departure_date']);
                                                $seg1_arrival = isset($flight['stop_1_arrival']) ? new DateTime($flight['stop_1_arrival']) : new DateTime($flight['arrival_date']);
                                                $seg1_diff = $seg1_departure->diff($seg1_arrival);
                                                $seg1_hours = $seg1_diff->h + ($seg1_diff->days * 24);
                                                $seg1_minutes = $seg1_diff->i;
                                                ?>
                                                
                                                <!-- Segment 1: Origin to Stop 1 or Destination -->
                                                <div class="relative mb-4">
                                                    <!-- Departure Circle -->
                                                    <div class="absolute -left-11 top-0 w-6 h-6 bg-white border-4 border-gray-400 rounded-full"></div>
                                                    
                                                    <div class="mb-2">
                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['departure_date'])); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['departure_date'])); ?></p>
                                                        <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['origin']); ?></p>
                                                    </div>
                                                    
                                                    <!-- Flight Info -->
                                                    <div class="ml-4 my-3 flex items-center space-x-3">
                                                        <div class="flex-1 border-t-2 border-gray-300"></div>
                                                        <div class="text-center px-3">
                                                            <p class="text-sm font-medium text-gray-700"><?php echo $seg1_hours . 'h ' . str_pad($seg1_minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                            <div class="flex items-center space-x-2 mt-1">
                                                                <span class="text-2xl">✈️</span>
                                                                <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                                            </div>
                                                            <p class="text-xs text-gray-600 mt-1">
                                                                <span class="font-medium"><?php echo htmlspecialchars($flight['fare_class'] ?? 'Economy'); ?></span> • 
                                                                <?php echo htmlspecialchars($flight['airline']); ?> <?php echo $flight['flight_id']; ?>
                                                            </p>
                                                        </div>
                                                        <div class="flex-1 border-t-2 border-gray-300"></div>
                                                    </div>
                                                    
                                                    <!-- Arrival Circle -->
                                                    <div class="absolute -left-11 top-full w-6 h-6 bg-white border-4 border-gray-400 rounded-full" style="margin-top: -12px;"></div>
                                                    
                                                    <div class="mt-2">
                                                        <?php if ($stops >= 1 && isset($flight['stop_1_arrival'])): ?>
                                                            <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['stop_1_arrival'])); ?></p>
                                                            <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['stop_1_arrival'])); ?></p>
                                                            <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['stop_1_airport']); ?></p>
                                                        <?php else: ?>
                                                            <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?></p>
                                                            <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['arrival_date'])); ?></p>
                                                            <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                
                                                <?php if ($stops >= 1 && isset($flight['stop_1_airport'])): ?>
                                                    <!-- Layover -->
                                                    <?php
                                                    $layover1 = new DateTime($flight['stop_1_arrival']);
                                                    $depart1 = new DateTime($flight['stop_1_departure']);
                                                    $layoverDiff = $layover1->diff($depart1);
                                                    $layoverHours = $layoverDiff->h + ($layoverDiff->days * 24);
                                                    $layoverMinutes = $layoverDiff->i;
                                                    ?>
                                                    <div class="relative mb-4">
                                                        <div class="ml-4 bg-blue-50 border border-blue-200 rounded-lg p-3">
                                                            <p class="text-sm font-medium text-blue-800">
                                                                <?php echo $layoverHours . 'h ' . str_pad($layoverMinutes, 2, '0', STR_PAD_LEFT) . 'm'; ?> layover • <?php echo htmlspecialchars($flight['stop_1_airport']); ?>
                                                            </p>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Segment 2: Stop 1 to Stop 2 or Destination -->
                                                    <?php
                                                    $seg2_departure = new DateTime($flight['stop_1_departure']);
                                                    $seg2_arrival = ($stops == 2 && isset($flight['stop_2_arrival'])) ? new DateTime($flight['stop_2_arrival']) : new DateTime($flight['arrival_date']);
                                                    $seg2_diff = $seg2_departure->diff($seg2_arrival);
                                                    $seg2_hours = $seg2_diff->h + ($seg2_diff->days * 24);
                                                    $seg2_minutes = $seg2_diff->i;
                                                    ?>
                                                    
                                                    <div class="relative mb-4">
                                                        <!-- Departure Circle -->
                                                        <div class="absolute -left-11 top-0 w-6 h-6 bg-white border-4 border-gray-400 rounded-full"></div>
                                                        
                                                        <div class="mb-2">
                                                            <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['stop_1_departure'])); ?></p>
                                                            <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['stop_1_departure'])); ?></p>
                                                            <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['stop_1_airport']); ?></p>
                                                        </div>
                                                        
                                                        <!-- Flight Info -->
                                                        <div class="ml-4 my-3 flex items-center space-x-3">
                                                            <div class="flex-1 border-t-2 border-gray-300"></div>
                                                            <div class="text-center px-3">
                                                                <p class="text-sm font-medium text-gray-700"><?php echo $seg2_hours . 'h ' . str_pad($seg2_minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                                <div class="flex items-center space-x-2 mt-1">
                                                                    <span class="text-2xl">✈️</span>
                                                                    <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                                                </div>
                                                                <p class="text-xs text-gray-600 mt-1">
                                                                    <span class="font-medium"><?php echo htmlspecialchars($flight['fare_class'] ?? 'Economy'); ?></span> • 
                                                                    <?php echo htmlspecialchars($flight['airline']); ?> <?php echo $flight['flight_id'] + 1; ?>
                                                                </p>
                                                            </div>
                                                            <div class="flex-1 border-t-2 border-gray-300"></div>
                                                        </div>
                                                        
                                                        <!-- Arrival Circle -->
                                                        <div class="absolute -left-11 top-full w-6 h-6 bg-white border-4 border-gray-400 rounded-full" style="margin-top: -12px;"></div>
                                                        
                                                        <div class="mt-2">
                                                            <?php if ($stops == 2 && isset($flight['stop_2_arrival'])): ?>
                                                                <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['stop_2_arrival'])); ?></p>
                                                                <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['stop_2_arrival'])); ?></p>
                                                                <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['stop_2_airport']); ?></p>
                                                            <?php else: ?>
                                                                <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?><?php echo date('d', strtotime($flight['arrival_date'])) != date('d', strtotime($flight['departure_date'])) ? '+1' : ''; ?></p>
                                                                <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['arrival_date'])); ?></p>
                                                                <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <?php if ($stops == 2 && isset($flight['stop_2_airport'])): ?>
                                                        <!-- Layover 2 -->
                                                        <?php
                                                        $layover2 = new DateTime($flight['stop_2_arrival']);
                                                        $depart2 = new DateTime($flight['stop_2_departure']);
                                                        $layoverDiff2 = $layover2->diff($depart2);
                                                        $layoverHours2 = $layoverDiff2->h + ($layoverDiff2->days * 24);
                                                        $layoverMinutes2 = $layoverDiff2->i;
                                                        ?>
                                                        <div class="relative mb-4">
                                                            <div class="ml-4 bg-blue-50 border border-blue-200 rounded-lg p-3">
                                                                <p class="text-sm font-medium text-blue-800">
                                                                    <?php echo $layoverHours2 . 'h ' . str_pad($layoverMinutes2, 2, '0', STR_PAD_LEFT) . 'm'; ?> layover • <?php echo htmlspecialchars($flight['stop_2_airport']); ?>
                                                                </p>
                                                            </div>
                                                        </div>
                                                        
                                                        <!-- Segment 3: Stop 2 to Destination -->
                                                        <?php
                                                        $seg3_departure = new DateTime($flight['stop_2_departure']);
                                                        $seg3_arrival = new DateTime($flight['arrival_date']);
                                                        $seg3_diff = $seg3_departure->diff($seg3_arrival);
                                                        $seg3_hours = $seg3_diff->h + ($seg3_diff->days * 24);
                                                        $seg3_minutes = $seg3_diff->i;
                                                        ?>
                                                        
                                                        <div class="relative">
                                                            <!-- Departure Circle -->
                                                            <div class="absolute -left-11 top-0 w-6 h-6 bg-white border-4 border-gray-400 rounded-full"></div>
                                                            
                                                            <div class="mb-2">
                                                                <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['stop_2_departure'])); ?></p>
                                                                <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['stop_2_departure'])); ?></p>
                                                                <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['stop_2_airport']); ?></p>
                                                            </div>
                                                            
                                                            <!-- Flight Info -->
                                                            <div class="ml-4 my-3 flex items-center space-x-3">
                                                                <div class="flex-1 border-t-2 border-gray-300"></div>
                                                                <div class="text-center px-3">
                                                                    <p class="text-sm font-medium text-gray-700"><?php echo $seg3_hours . 'h ' . str_pad($seg3_minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                                    <div class="flex items-center space-x-2 mt-1">
                                                                        <span class="text-2xl">✈️</span>
                                                                        <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                                                    </div>
                                                                    <p class="text-xs text-gray-600 mt-1">
                                                                        <span class="font-medium"><?php echo htmlspecialchars($flight['fare_class'] ?? 'Economy'); ?></span> • 
                                                                        <?php echo htmlspecialchars($flight['airline']); ?> <?php echo $flight['flight_id'] + 2; ?>
                                                                    </p>
                                                                </div>
                                                                <div class="flex-1 border-t-2 border-gray-300"></div>
                                                            </div>
                                                            
                                                            <!-- Arrival Circle -->
                                                            <div class="absolute -left-11 top-full w-6 h-6 bg-white border-4 border-gray-400 rounded-full" style="margin-top: -12px;"></div>
                                                            
                                                            <div class="mt-2">
                                                                <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?><?php echo date('d', strtotime($flight['arrival_date'])) != date('d', strtotime($flight['departure_date'])) ? '+1' : ''; ?></p>
                                                                <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['arrival_date'])); ?></p>
                                                                <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <!-- Direct Flight Details -->
                                        <div class="space-y-4">
                                            <div class="flex items-start space-x-4">
                                                <div class="flex-1">
                                                    <div class="flex items-center space-x-2 mb-2">
                                                        <span class="text-2xl">✈️</span>
                                                        <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                                    </div>
                                                    
                                                    <!-- Departure -->
                                                    <div class="mb-3">
                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['departure_date'])); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['departure_date'])); ?></p>
                                                        <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['origin']); ?></p>
                                                    </div>
                                                    
                                                    <!-- Duration -->
                                                    <div class="flex items-center space-x-2 my-3">
                                                        <div class="flex-1 border-t-2 border-gray-300"></div>
                                                        <div class="text-center">
                                                            <p class="text-sm font-medium text-gray-700"><?php echo $hours . 'h ' . str_pad($minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                            <p class="text-xs text-gray-500">Non-stop</p>
                                                        </div>
                                                        <div class="flex-1 border-t-2 border-gray-300"></div>
                                                    </div>
                                                    
                                                    <!-- Arrival -->
                                                    <div>
                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['arrival_date'])); ?></p>
                                                        <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                                    </div>
                                                    
                                                    <!-- Flight Number and Class -->
                                                    <div class="mt-3 pt-3 border-t border-gray-200">
                                                        <p class="text-sm text-gray-600">
                                                            <span class="font-medium"><?php echo htmlspecialchars($flight['fare_class'] ?? 'Economy'); ?></span> • 
                                                            <span><?php echo htmlspecialchars($flight['airline']); ?> <?php echo $flight['flight_id']; ?></span>
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="ml-6 text-right">
                                <p class="text-2xl font-bold text-red-600 mb-2">₱ <?php echo number_format($price, 2); ?></p>
                                <p class="text-xs text-gray-500 mb-4">per person</p>
                                <button type="button" id="outbound-btn-<?php echo $flight['flight_id']; ?>" 
                                        onclick="selectFlight(<?php echo $flight['flight_id']; ?>, '<?php echo htmlspecialchars($flight['airline'], ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars($flight['origin'], ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars($flight['destination'], ENT_QUOTES, 'UTF-8'); ?>', '<?php echo date('M d, Y H:i', strtotime($flight['departure_date'])); ?>')" 
                                        class="outbound-select-btn bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                                    Select
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination for Outbound Flights -->
            <?php if ($total_pages_flights > 1): ?>
                <div class="mt-6 flex justify-center items-center space-x-4">
                    <?php
                    // Build URL with all search parameters
                    $pagination_params = $_GET;
                    unset($pagination_params['page']);
                    $base_url = '?' . http_build_query($pagination_params);
                    ?>
                    <?php if ($current_page > 1): ?>
                        <a href="<?php echo $base_url . '&page=' . ($current_page - 1); ?>" 
                           class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-md font-medium">
                            Previous
                        </a>
                    <?php endif; ?>
                    <span class="text-gray-600">
                        Page <?php echo $current_page; ?> of <?php echo $total_pages_flights; ?>
                    </span>
                    <?php if ($current_page < $total_pages_flights): ?>
                        <a href="<?php echo $base_url . '&page=' . ($current_page + 1); ?>" 
                           class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-medium">
                            Next
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <!-- Return Flights (Round Trip) - Select return here, then go to booking details -->
            <?php if ($trip_type === 'round-trip'): ?>
                <div id="return-flights-section" class="mt-8">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Return Flights</h3>
                <p id="return-flights-hint" class="text-sm text-gray-600 mb-4">Select an outbound flight above first, then choose your return flight below.</p>
                <?php if (!empty($return_date_strip)): ?>
                    <div class="mb-4 overflow-x-auto">
                        <div class="min-w-max grid grid-flow-col auto-cols-[150px] gap-2">
                            <?php foreach ($return_date_strip as $dayItem): ?>
                                <?php
                                    $isSelected = !empty($dayItem['is_selected']);
                                    $hasFlights = ((int)$dayItem['count']) > 0;
                                    $cardClass = $isSelected
                                        ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                                        : ($hasFlights ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200');
                                ?>
                                <a href="<?php echo htmlspecialchars($dayItem['url']); ?>"
                                   class="block border rounded-lg px-3 py-3 transition <?php echo $cardClass; ?>">
                                    <p class="text-sm font-semibold"><?php echo htmlspecialchars($dayItem['day_label']); ?></p>
                                    <p class="text-sm mt-1 font-medium"><?php echo htmlspecialchars($dayItem['availability_label']); ?></p>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if (empty($return_flights)): ?>
                    <div class="bg-white rounded-lg border border-gray-200 p-4 text-sm text-gray-600">
                        No return flights available for the selected return date. Try another return date above.
                    </div>
                <?php else: ?>
                <div id="return-flight-results-container" class="space-y-4">
                    <?php foreach ($paginated_return_flights as $flight): 
                        // Calculate duration from departure and arrival times
                        if (isset($flight['arrival_date']) && $flight['arrival_date']) {
                            $departure = new DateTime($flight['departure_date']);
                            $arrival = new DateTime($flight['arrival_date']);
                            $diff = $departure->diff($arrival);
                            $hours = $diff->h + ($diff->days * 24);
                            $minutes = $diff->i;
                            $arrival_time = date('H:i', strtotime($flight['arrival_date']));
                            $arrival_date_display = date('M d, Y', strtotime($flight['arrival_date']));
                            $duration_minutes = ($hours * 60) + $minutes;
                        } elseif (isset($flight['duration'])) {
                            $duration = $flight['duration'] ?? 1.00;
                            $hours = floor($duration);
                            $minutes = round(($duration - $hours) * 60);
                            $arrival_time = date('H:i', strtotime($flight['departure_date'] . ' + ' . $hours . ' hours + ' . $minutes . ' minutes'));
                            $arrival_date_display = date('M d, Y', strtotime($flight['departure_date'] . ' + ' . $hours . ' hours + ' . $minutes . ' minutes'));
                            $duration_minutes = ($hours * 60) + $minutes;
                        } else {
                            $hours = 1;
                            $minutes = 0;
                            $arrival_time = date('H:i', strtotime($flight['departure_date'] . ' +1 hour'));
                            $arrival_date_display = date('M d, Y', strtotime($flight['departure_date'] . ' +1 hour'));
                            $duration_minutes = 60;
                        }
                        
                        // Get stops information
                        $stops = $flight['stops'] ?? 0;
                        $price = (float)($flight['price'] ?? 0) * 1.12; // Base fare + 12% tax per person
                        $departure_timestamp = strtotime($flight['departure_date']);
                    ?>
                        <div class="flight-card bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition border-l-4 border-green-500" 
                             data-airline="<?php echo htmlspecialchars($flight['airline']); ?>"
                             data-stops="<?php echo $stops; ?>"
                             data-price="<?php echo $price; ?>"
                             data-duration="<?php echo $duration_minutes; ?>"
                             data-departure="<?php echo $departure_timestamp; ?>">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-4">
                                        <div class="flex items-center space-x-4">
                                            <?php
                                            $sanitized_airline = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($flight['airline']));
                                            $airline_image_path = __DIR__ . '/../storage/airlines/airline_' . $sanitized_airline . '.jpg';
                                            $airline_image_url = file_exists($airline_image_path)
                                                ? '../storage/airlines/airline_' . $sanitized_airline . '.jpg'
                                                : null;
                                            ?>
                                            <?php if ($airline_image_url): ?>
                                                <img src="<?php echo htmlspecialchars($airline_image_url); ?>"
                                                     alt="<?php echo htmlspecialchars($flight['airline']); ?>"
                                                     class="w-16 h-16 object-contain">
                                            <?php else: ?>
                                                <div class="text-3xl">✈️</div>
                                            <?php endif; ?>
                                            <div>
                                                <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></h3>
                                                <p class="text-sm text-gray-600">Flight ID: <?php echo $flight['flight_id']; ?></p>
                                                <span class="inline-block mt-1 px-2 py-1 text-xs bg-green-100 text-green-800 rounded">Return</span>
                                            </div>
                                        </div>
                                        <button onclick="toggleFlightDetails(<?php echo $flight['flight_id']; ?>)" 
                                                class="flex items-center text-gray-600 hover:text-indigo-600 transition">
                                            <span class="text-sm font-medium mr-2">Details</span>
                                            <svg id="arrow-<?php echo $flight['flight_id']; ?>" class="w-5 h-5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                            </svg>
                                        </button>
                                    </div>
                                    
                                    <div class="grid grid-cols-3 gap-4">
                                        <div>
                                            <p class="text-sm text-gray-500 mb-1">Departure</p>
                                            <p class="text-lg font-semibold text-gray-800"><?php echo date('H:i', strtotime($flight['departure_date'])); ?></p>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($flight['origin']); ?></p>
                                            <p class="text-xs text-gray-500"><?php echo date('M d, Y', strtotime($flight['departure_date'])); ?></p>
                                        </div>
                                        <div class="flex flex-col items-center justify-center text-center">
                                            <p class="text-sm text-gray-500 mb-1">Duration</p>
                                            <p class="text-sm font-medium text-gray-700">
                                                <?php echo $hours . 'h ' . str_pad($minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?>
                                            </p>
                                            <div class="flex items-center gap-2 w-full my-2">
                                                <span class="flex-1 border-t border-gray-300"></span>
                                                <span class="text-indigo-600" aria-hidden="true">
                                                    <svg class="w-5 h-5 rotate-90" fill="currentColor" viewBox="0 0 24 24"><path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
                                                </span>
                                                <span class="flex-1 border-t border-gray-300"></span>
                                            </div>
                                            <p class="text-xs text-gray-500">
                                                <?php 
                                                if ($stops == 0) {
                                                    echo 'Non-stop';
                                                } elseif ($stops == 1) {
                                                    echo '1 Stop';
                                                } else {
                                                    echo $stops . ' Stops';
                                                }
                                                ?>
                                            </p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-sm text-gray-500 mb-1">Arrival</p>
                                            <p class="text-lg font-semibold text-gray-800"><?php echo $arrival_time; ?></p>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                            <p class="text-xs text-gray-500"><?php echo $arrival_date_display; ?></p>
                                        </div>
                                    </div>
                                    
                                <!-- Details Section (Hidden by default) -->
                                <div id="details-<?php echo $flight['flight_id']; ?>" class="hidden mt-4 pt-4 border-t border-gray-200">
                                    <?php if ($stops > 0): ?>
                                        <!-- Connecting Flight Details with Segments -->
                                        <div class="space-y-4">
                                            <!-- Overall Summary -->
                                            <div class="flex items-center justify-between mb-6 pb-4 border-b">
                                                <div class="flex items-center space-x-3">
                                                    <span class="text-2xl">✈️</span>
                                                    <div>
                                                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center space-x-4">
                                                    <div class="text-right">
                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['departure_date'])); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars(explode('(', $flight['origin'])[0] ?? $flight['origin']); ?></p>
                                                    </div>
                                                    <div class="flex items-center space-x-2">
                                                        <div class="border-t-2 border-gray-300 w-16"></div>
                                                        <div class="text-center">
                                                            <p class="text-xs font-medium text-gray-700"><?php echo $stops; ?> stop<?php echo $stops > 1 ? 's' : ''; ?></p>
                                                            <p class="text-sm font-medium text-gray-800"><?php echo $hours . 'h ' . str_pad($minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                        </div>
                                                        <div class="border-t-2 border-gray-300 w-16"></div>
                                                    </div>
                                                    <div class="text-left">
                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars(explode('(', $flight['destination'])[0] ?? $flight['destination']); ?></p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Flight Segments Timeline -->
                                            <div class="relative pl-8">
                                                <!-- Vertical Line -->
                                                <div class="absolute left-3 top-0 bottom-0 w-0.5 bg-gray-400"></div>
                                                
                                                <?php
                                                // First Segment
                                                $seg1_departure = new DateTime($flight['departure_date']);
                                                $seg1_arrival = isset($flight['stop_1_arrival']) ? new DateTime($flight['stop_1_arrival']) : new DateTime($flight['arrival_date']);
                                                $seg1_diff = $seg1_departure->diff($seg1_arrival);
                                                $seg1_hours = $seg1_diff->h + ($seg1_diff->days * 24);
                                                $seg1_minutes = $seg1_diff->i;
                                                ?>
                                                
                                                <!-- Segment 1: Origin to Stop 1 or Destination -->
                                                <div class="relative mb-4">
                                                    <!-- Departure Circle -->
                                                    <div class="absolute -left-11 top-0 w-6 h-6 bg-white border-4 border-gray-400 rounded-full"></div>
                                                    
                                                    <div class="mb-2">
                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['departure_date'])); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['departure_date'])); ?></p>
                                                        <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['origin']); ?></p>
                                                    </div>
                                                    
                                                    <!-- Flight Info -->
                                                    <div class="ml-4 my-3 flex items-center space-x-3">
                                                        <div class="flex-1 border-t-2 border-gray-300"></div>
                                                        <div class="text-center px-3">
                                                            <p class="text-sm font-medium text-gray-700"><?php echo $seg1_hours . 'h ' . str_pad($seg1_minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                            <div class="flex items-center space-x-2 mt-1">
                                                                <span class="text-2xl">✈️</span>
                                                                <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                                            </div>
                                                            <p class="text-xs text-gray-600 mt-1">
                                                                <span class="font-medium"><?php echo htmlspecialchars($flight['fare_class'] ?? 'Economy'); ?></span> • 
                                                                <?php echo htmlspecialchars($flight['airline']); ?> <?php echo $flight['flight_id']; ?>
                                                            </p>
                                                        </div>
                                                        <div class="flex-1 border-t-2 border-gray-300"></div>
                                                    </div>
                                                    
                                                    <!-- Arrival Circle -->
                                                    <div class="absolute -left-11 top-full w-6 h-6 bg-white border-4 border-gray-400 rounded-full" style="margin-top: -12px;"></div>
                                                    
                                                    <div class="mt-2">
                                                        <?php if ($stops >= 1 && isset($flight['stop_1_arrival'])): ?>
                                                            <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['stop_1_arrival'])); ?></p>
                                                            <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['stop_1_arrival'])); ?></p>
                                                            <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['stop_1_airport']); ?></p>
                                                        <?php else: ?>
                                                            <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?></p>
                                                            <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['arrival_date'])); ?></p>
                                                            <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                
                                                <?php if ($stops >= 1 && isset($flight['stop_1_airport'])): ?>
                                                    <!-- Layover -->
                                                    <?php
                                                    $layover1 = new DateTime($flight['stop_1_arrival']);
                                                    $depart1 = new DateTime($flight['stop_1_departure']);
                                                    $layoverDiff = $layover1->diff($depart1);
                                                    $layoverHours = $layoverDiff->h + ($layoverDiff->days * 24);
                                                    $layoverMinutes = $layoverDiff->i;
                                                    ?>
                                                    <div class="relative mb-4">
                                                        <div class="ml-4 bg-blue-50 border border-blue-200 rounded-lg p-3">
                                                            <p class="text-sm font-medium text-blue-800">
                                                                <?php echo $layoverHours . 'h ' . str_pad($layoverMinutes, 2, '0', STR_PAD_LEFT) . 'm'; ?> layover • <?php echo htmlspecialchars($flight['stop_1_airport']); ?>
                                                            </p>
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Segment 2: Stop 1 to Stop 2 or Destination -->
                                                    <?php
                                                    $seg2_departure = new DateTime($flight['stop_1_departure']);
                                                    $seg2_arrival = ($stops == 2 && isset($flight['stop_2_arrival'])) ? new DateTime($flight['stop_2_arrival']) : new DateTime($flight['arrival_date']);
                                                    $seg2_diff = $seg2_departure->diff($seg2_arrival);
                                                    $seg2_hours = $seg2_diff->h + ($seg2_diff->days * 24);
                                                    $seg2_minutes = $seg2_diff->i;
                                                    ?>
                                                    
                                                    <div class="relative mb-4">
                                                        <!-- Departure Circle -->
                                                        <div class="absolute -left-11 top-0 w-6 h-6 bg-white border-4 border-gray-400 rounded-full"></div>
                                                        
                                                        <div class="mb-2">
                                                            <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['stop_1_departure'])); ?></p>
                                                            <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['stop_1_departure'])); ?></p>
                                                            <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['stop_1_airport']); ?></p>
                                                        </div>
                                                        
                                                        <!-- Flight Info -->
                                                        <div class="ml-4 my-3 flex items-center space-x-3">
                                                            <div class="flex-1 border-t-2 border-gray-300"></div>
                                                            <div class="text-center px-3">
                                                                <p class="text-sm font-medium text-gray-700"><?php echo $seg2_hours . 'h ' . str_pad($seg2_minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                                <div class="flex items-center space-x-2 mt-1">
                                                                    <span class="text-2xl">✈️</span>
                                                                    <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                                                </div>
                                                                <p class="text-xs text-gray-600 mt-1">
                                                                    <span class="font-medium"><?php echo htmlspecialchars($flight['fare_class'] ?? 'Economy'); ?></span> • 
                                                                    <?php echo htmlspecialchars($flight['airline']); ?> <?php echo $flight['flight_id'] + 1; ?>
                                                                </p>
                                                            </div>
                                                            <div class="flex-1 border-t-2 border-gray-300"></div>
                                                        </div>
                                                        
                                                        <!-- Arrival Circle -->
                                                        <div class="absolute -left-11 top-full w-6 h-6 bg-white border-4 border-gray-400 rounded-full" style="margin-top: -12px;"></div>
                                                        
                                                        <div class="mt-2">
                                                            <?php if ($stops == 2 && isset($flight['stop_2_arrival'])): ?>
                                                                <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['stop_2_arrival'])); ?></p>
                                                                <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['stop_2_arrival'])); ?></p>
                                                                <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['stop_2_airport']); ?></p>
                                                            <?php else: ?>
                                                                <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?><?php echo date('d', strtotime($flight['arrival_date'])) != date('d', strtotime($flight['departure_date'])) ? '+1' : ''; ?></p>
                                                                <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['arrival_date'])); ?></p>
                                                                <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <?php if ($stops == 2 && isset($flight['stop_2_airport'])): ?>
                                                        <!-- Layover 2 -->
                                                        <?php
                                                        $layover2 = new DateTime($flight['stop_2_arrival']);
                                                        $depart2 = new DateTime($flight['stop_2_departure']);
                                                        $layoverDiff2 = $layover2->diff($depart2);
                                                        $layoverHours2 = $layoverDiff2->h + ($layoverDiff2->days * 24);
                                                        $layoverMinutes2 = $layoverDiff2->i;
                                                        ?>
                                                        <div class="relative mb-4">
                                                            <div class="ml-4 bg-blue-50 border border-blue-200 rounded-lg p-3">
                                                                <p class="text-sm font-medium text-blue-800">
                                                                    <?php echo $layoverHours2 . 'h ' . str_pad($layoverMinutes2, 2, '0', STR_PAD_LEFT) . 'm'; ?> layover • <?php echo htmlspecialchars($flight['stop_2_airport']); ?>
                                                                </p>
                                                            </div>
                                                        </div>
                                                        
                                                        <!-- Segment 3: Stop 2 to Destination -->
                                                        <?php
                                                        $seg3_departure = new DateTime($flight['stop_2_departure']);
                                                        $seg3_arrival = new DateTime($flight['arrival_date']);
                                                        $seg3_diff = $seg3_departure->diff($seg3_arrival);
                                                        $seg3_hours = $seg3_diff->h + ($seg3_diff->days * 24);
                                                        $seg3_minutes = $seg3_diff->i;
                                                        ?>
                                                        
                                                        <div class="relative">
                                                            <!-- Departure Circle -->
                                                            <div class="absolute -left-11 top-0 w-6 h-6 bg-white border-4 border-gray-400 rounded-full"></div>
                                                            
                                                            <div class="mb-2">
                                                                <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['stop_2_departure'])); ?></p>
                                                                <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['stop_2_departure'])); ?></p>
                                                                <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['stop_2_airport']); ?></p>
                                                            </div>
                                                            
                                                            <!-- Flight Info -->
                                                            <div class="ml-4 my-3 flex items-center space-x-3">
                                                                <div class="flex-1 border-t-2 border-gray-300"></div>
                                                                <div class="text-center px-3">
                                                                    <p class="text-sm font-medium text-gray-700"><?php echo $seg3_hours . 'h ' . str_pad($seg3_minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                                    <div class="flex items-center space-x-2 mt-1">
                                                                        <span class="text-2xl">✈️</span>
                                                                        <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                                                    </div>
                                                                    <p class="text-xs text-gray-600 mt-1">
                                                                        <span class="font-medium"><?php echo htmlspecialchars($flight['fare_class'] ?? 'Economy'); ?></span> • 
                                                                        <?php echo htmlspecialchars($flight['airline']); ?> <?php echo $flight['flight_id'] + 2; ?>
                                                                    </p>
                                                                </div>
                                                                <div class="flex-1 border-t-2 border-gray-300"></div>
                                                            </div>
                                                            
                                                            <!-- Arrival Circle -->
                                                            <div class="absolute -left-11 top-full w-6 h-6 bg-white border-4 border-gray-400 rounded-full" style="margin-top: -12px;"></div>
                                                            
                                                            <div class="mt-2">
                                                                <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?><?php echo date('d', strtotime($flight['arrival_date'])) != date('d', strtotime($flight['departure_date'])) ? '+1' : ''; ?></p>
                                                                <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['arrival_date'])); ?></p>
                                                                <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <!-- Direct Flight Details -->
                                        <div class="space-y-4">
                                            <div class="flex items-start space-x-4">
                                                <div class="flex-1">
                                                    <div class="flex items-center space-x-2 mb-2">
                                                        <span class="text-2xl">✈️</span>
                                                        <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                                    </div>
                                                    
                                                    <!-- Departure -->
                                                    <div class="mb-3">
                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['departure_date'])); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['departure_date'])); ?></p>
                                                        <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['origin']); ?></p>
                                                    </div>
                                                    
                                                    <!-- Duration -->
                                                    <div class="flex items-center space-x-2 my-3">
                                                        <div class="flex-1 border-t-2 border-gray-300"></div>
                                                        <div class="text-center">
                                                            <p class="text-sm font-medium text-gray-700"><?php echo $hours . 'h ' . str_pad($minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                            <p class="text-xs text-gray-500">Non-stop</p>
                                                        </div>
                                                        <div class="flex-1 border-t-2 border-gray-300"></div>
                                                    </div>
                                                    
                                                    <!-- Arrival -->
                                                    <div>
                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['arrival_date'])); ?></p>
                                                        <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                                    </div>
                                                    
                                                    <!-- Flight Number and Class -->
                                                    <div class="mt-3 pt-3 border-t border-gray-200">
                                                        <p class="text-sm text-gray-600">
                                                            <span class="font-medium"><?php echo htmlspecialchars($flight['fare_class'] ?? 'Economy'); ?></span> • 
                                                            <span><?php echo htmlspecialchars($flight['airline']); ?> <?php echo $flight['flight_id']; ?></span>
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                </div>
                                <div class="ml-6 text-right">
                                    <p class="text-2xl font-bold text-red-600 mb-2">₱ <?php echo number_format($price, 2); ?></p>
                                    <p class="text-xs text-gray-500 mb-4">per person</p>
                                    <button type="button" id="return-btn-<?php echo $flight['flight_id']; ?>" 
                                            onclick="selectReturnFlight(<?php echo $flight['flight_id']; ?>, '<?php echo htmlspecialchars($flight['airline'], ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars($flight['origin'], ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars($flight['destination'], ENT_QUOTES, 'UTF-8'); ?>', '<?php echo date('M d, Y H:i', strtotime($flight['departure_date'])); ?>')" 
                                            class="return-select-btn bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                                        Select Return
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination for Return Flights -->
                <?php if ($total_pages_return_flights > 1): ?>
                    <div class="mt-6 flex justify-center items-center space-x-4">
                        <?php
                        // Build URL with all search parameters
                        $pagination_params = $_GET;
                        unset($pagination_params['page']);
                        $base_url = '?' . http_build_query($pagination_params);
                        ?>
                        <?php if ($current_page > 1): ?>
                            <a href="<?php echo $base_url . '&page=' . ($current_page - 1); ?>" 
                               class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-md font-medium">
                                Previous
                            </a>
                        <?php endif; ?>
                        <span class="text-gray-600">
                            Page <?php echo $current_page; ?> of <?php echo $total_pages_return_flights; ?>
                        </span>
                        <?php if ($current_page < $total_pages_return_flights): ?>
                            <a href="<?php echo $base_url . '&page=' . ($current_page + 1); ?>" 
                               class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-medium">
                                Next
                            </a>
                <?php endif; ?>
                <?php endif; ?>
                    </div>
                <?php endif; ?>
                </div><!-- /#return-flights-section -->
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>


<!-- Booking Modal -->
<?php require __DIR__ . '/flight_booking_modal.php'; ?>

<script>
// Available cities/airports for autocomplete
const availableCities = <?php echo json_encode($all_cities); ?>;

// Selected items storage
let selectedItems = {
    flight: null,
    returnFlight: null
};

// Passenger modal toggle
function togglePassengerModal() {
    const modal = document.getElementById('passenger_modal');
    modal.classList.toggle('hidden');
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('click', function(event) {
        const modal = document.getElementById('passenger_modal');
        const button = event.target.closest('[onclick="togglePassengerModal()"]');
        if (modal && !modal.contains(event.target) && !button) {
            modal.classList.add('hidden');
        }
    });
});

// Quantity change functions
function changeQty(type, change) {
    const input = document.getElementById(type + '_qty');
    let currentValue = parseInt(input.value) || 0;
    let newValue = currentValue + change;
    
    // Enforce minimum of 0 and maximum of 9
    if (newValue < 0) newValue = 0;
    if (newValue > 9) newValue = 9;
    
    // Ensure at least 1 adult if total would be 0
    if (type === 'adult' && newValue === 0) {
        const childQty = parseInt(document.getElementById('edit_child_qty')?.value) || 0;
        const infantQty = parseInt(document.getElementById('edit_infant_qty')?.value) || 0;
        if (childQty === 0 && infantQty === 0) {
            newValue = 1; // Keep at least 1 adult
        }
    }
    
    input.value = newValue;
    updatePassengerSummary();
}

// Travel class selection
function selectTravelClass(className) {
    document.getElementById('form_travel_class').value = className;
    
    // Update button styles
    const classes = ['economy', 'premium', 'business', 'first'];
    classes.forEach(cls => {
        const btn = document.getElementById('class_' + cls);
        if (btn) {
            const isSelected = (cls === 'economy' && className === 'Economy') ||
                              (cls === 'premium' && className === 'Premium Economy') ||
                              (cls === 'business' && className === 'Business') ||
                              (cls === 'first' && className === 'First');
            
            if (isSelected) {
                btn.className = 'px-3 py-2 rounded-md font-medium text-sm border-2 border-indigo-600 bg-indigo-600 text-white';
            } else {
                btn.className = 'px-3 py-2 rounded-md font-medium text-sm border-2 border-gray-300 text-gray-700 hover:bg-gray-50';
            }
        }
    });
    
    updatePassengerSummary();
}

// Update passenger summary display
function updatePassengerSummary() {
    const adultQty = parseInt(document.getElementById('edit_adult_qty')?.value) || 0;
    const childQty = parseInt(document.getElementById('edit_child_qty')?.value) || 0;
    const infantQty = parseInt(document.getElementById('edit_infant_qty')?.value) || 0;
    const travelClass = document.getElementById('edit_form_travel_class')?.value || 'Economy';
    
    const total = adultQty + childQty + infantQty;
    const summary = total + ' Passenger' + (total > 1 ? 's' : '') + ', ' + travelClass;
    document.getElementById('passenger_summary').textContent = summary;
}

// Autocomplete functions
function filterSuggestions(type, searchTerm) {
    const inputId = type === 'origin' ? 'flight_origin_input' : 'flight_destination_input';
    const suggestionsId = type === 'origin' ? 'origin_suggestions' : 'destination_suggestions';
    
    const searchLower = searchTerm.toLowerCase().trim();
    const suggestionsDiv = document.getElementById(suggestionsId);
    
    if (!searchLower) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    const filtered = availableCities.filter(city => 
        city.toLowerCase().includes(searchLower)
    );
    
    if (filtered.length === 0) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    suggestionsDiv.innerHTML = '';
    filtered.slice(0, 10).forEach(city => {
        const item = document.createElement('div');
        item.className = 'px-4 py-2 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 last:border-b-0';
        item.textContent = city;
        item.onmousedown = function(e) {
            e.preventDefault();
            document.getElementById(inputId).value = city;
            suggestionsDiv.classList.add('hidden');
        };
        suggestionsDiv.appendChild(item);
    });
    
    suggestionsDiv.classList.remove('hidden');
}

function showSuggestions(type, searchTerm) {
    filterSuggestions(type, searchTerm);
}

function hideSuggestions(type) {
    setTimeout(() => {
        const suggestionsId = type === 'origin' ? 'origin_suggestions' : 'destination_suggestions';
        document.getElementById(suggestionsId).classList.add('hidden');
    }, 200);
}

function toggleReturnDate(tripType) {
    const returnDateContainer = document.getElementById('return_date_container');
    if (tripType === 'round-trip') {
        returnDateContainer.style.display = 'block';
    } else {
        returnDateContainer.style.display = 'none';
    }
}

function selectFlight(flightId, airline, origin, destination, departureDate) {
    // Get passenger quantities and travel class from form
    const adultQty = parseInt(document.getElementById('edit_adult_qty')?.value) || 1;
    const childQty = parseInt(document.getElementById('edit_child_qty')?.value) || 0;
    const infantQty = parseInt(document.getElementById('edit_infant_qty')?.value) || 0;
    const infantLapQty = parseInt(document.getElementById('edit_infant_lap_qty')?.value) || 0;
    const infantSeatQty = parseInt(document.getElementById('edit_infant_seat_qty')?.value) || 0;
    const travelClass = document.getElementById('edit_form_travel_class')?.value || 'Economy';
    
    // Get trip type
    const tripType = document.querySelector('input[name="trip_type"]:checked')?.value || 'one-way';
    
    // Store selected outbound flight
    selectedItems.flight = {
        id: flightId,
        airline: airline,
        origin: origin,
        destination: destination,
        departureDate: departureDate
    };
    
    // Round trip: update button to "Selected", highlight card, then show return section
    if (tripType === 'round-trip') {
        // Reset all outbound buttons and cards
        document.querySelectorAll('.outbound-select-btn').forEach(function(btn) {
            btn.textContent = 'Select';
            btn.className = 'outbound-select-btn bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium';
        });
        document.querySelectorAll('#flight-results-container .flight-card').forEach(function(card) {
            card.classList.remove('ring-2', 'ring-indigo-500');
        });
        // Set this flight as selected
        const btn = document.getElementById('outbound-btn-' + flightId);
        const card = document.querySelector('#flight-results-container .flight-card[data-flight-id="' + flightId + '"]');
        if (btn) {
            btn.textContent = 'Selected';
            btn.className = 'outbound-select-btn bg-green-600 text-white px-6 py-2 rounded-lg font-medium cursor-default';
        }
        if (card) card.classList.add('ring-2', 'ring-indigo-500');
        const hint = document.getElementById('return-flights-hint');
        if (hint) hint.textContent = 'Outbound selected. Now choose your return flight below.';
        const section = document.getElementById('return-flights-section');
        if (section) {
            section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        return;
    }
    
    // One-way: go to checkout
    let checkoutUrl = 'flight_checkout.php?flight_id=' + flightId + 
                      '&trip_type=' + tripType +
                      '&adult_qty=' + adultQty +
                      '&child_qty=' + childQty +
                      '&infant_qty=' + infantQty;
    // Always include infant type values, even if 0
    checkoutUrl += '&infant_lap_qty=' + infantLapQty + '&infant_seat_qty=' + infantSeatQty;
    checkoutUrl += '&travel_class=' + encodeURIComponent(travelClass);
    window.location.href = checkoutUrl;
}

function selectReturnFlight(flightId, airline, origin, destination, departureDate) {
    // Get outbound flight ID if selected
    const outboundFlightId = selectedItems.flight?.id;
    if (!outboundFlightId) {
        alert('Please select an outbound flight first');
        return;
    }
    
    // Update return buttons: set this one to "Selected", others to "Select Return"
    document.querySelectorAll('.return-select-btn').forEach(function(btn) {
        btn.textContent = 'Select Return';
        btn.className = 'return-select-btn bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium';
    });
    const returnBtn = document.getElementById('return-btn-' + flightId);
    if (returnBtn) {
        returnBtn.textContent = 'Selected';
        returnBtn.className = 'return-select-btn bg-green-600 text-white px-6 py-2 rounded-lg font-medium cursor-default';
    }
    document.querySelectorAll('#return-flight-results-container .return-flight-card').forEach(function(card) {
        card.classList.remove('ring-2', 'ring-green-500');
    });
    const returnCard = document.querySelector('#return-flight-results-container .return-flight-card[data-flight-id="' + flightId + '"]');
    if (returnCard) returnCard.classList.add('ring-2', 'ring-green-500');
    
    // Get passenger quantities and travel class from form
    const adultQty = parseInt(document.getElementById('edit_adult_qty')?.value) || 1;
    const childQty = parseInt(document.getElementById('edit_child_qty')?.value) || 0;
    const infantLapQty = parseInt(document.getElementById('edit_infant_lap_qty')?.value) || 0;
    const infantSeatQty = parseInt(document.getElementById('edit_infant_seat_qty')?.value) || 0;
    const infantQty = infantLapQty + infantSeatQty; // Calculate total
    const travelClass = document.getElementById('edit_form_travel_class')?.value || 'Economy';
    const tripType = document.querySelector('input[name="trip_type"]:checked')?.value || 'one-way';
    
    // Redirect to checkout page with both flights
    let checkoutUrl = 'flight_checkout.php?flight_id=' + outboundFlightId + 
                      '&return_flight_id=' + flightId +
                      '&trip_type=' + tripType +
                      '&adult_qty=' + adultQty +
                      '&child_qty=' + childQty +
                      '&infant_qty=' + infantQty;
    // Always include infant type values, even if 0
    checkoutUrl += '&infant_lap_qty=' + infantLapQty + '&infant_seat_qty=' + infantSeatQty;
    checkoutUrl += '&travel_class=' + encodeURIComponent(travelClass);
    window.location.href = checkoutUrl;
}

// Toggle flight details dropdown
function toggleFlightDetails(flightId) {
    const detailsDiv = document.getElementById('details-' + flightId);
    const arrow = document.getElementById('arrow-' + flightId);
    
    if (detailsDiv && arrow) {
        const isHidden = detailsDiv.classList.contains('hidden');
        if (isHidden) {
            detailsDiv.classList.remove('hidden');
            arrow.classList.add('rotate-180');
        } else {
            detailsDiv.classList.add('hidden');
            arrow.classList.remove('rotate-180');
        }
    }
}

// Apply filters
function applyFilters() {
    // Get selected airlines
    const selectedAirlines = Array.from(document.querySelectorAll('.filter-airline:checked')).map(cb => cb.value);
    
    // Get selected stops
    const selectedStops = Array.from(document.querySelectorAll('.filter-stops:checked')).map(cb => parseInt(cb.value));
    
    // Get all flight cards
    const flightCards = document.querySelectorAll('.flight-card');
    let visibleCount = 0;
    
    // If no filters are selected, show all flights
    const noFiltersSelected = selectedAirlines.length === 0 && selectedStops.length === 0;
    
    flightCards.forEach(card => {
        const airline = card.getAttribute('data-airline');
        const stops = parseInt(card.getAttribute('data-stops'));
        
        // Check if flight matches filters
        const matchesAirline = selectedAirlines.length === 0 || selectedAirlines.includes(airline);
        const matchesStops = selectedStops.length === 0 || selectedStops.includes(stops);
        
        if (noFiltersSelected || (matchesAirline && matchesStops)) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });
    
    // Update flight count
    const countElement = document.getElementById('flight-count');
    if (countElement) {
        countElement.textContent = visibleCount;
    }
}

// Apply sorting
function applySort() {
    const sortSelect = document.getElementById('sort-select');
    if (!sortSelect) return;
    
    const sortValue = sortSelect.value;
    const container = document.getElementById('flight-results-container');
    const returnContainer = document.getElementById('return-flight-results-container');
    
    // Sort both containers if they exist
    [container, returnContainer].forEach(container => {
        if (!container) return;
        
        const cards = Array.from(container.querySelectorAll('.flight-card'));
        
        cards.sort((a, b) => {
            if (sortValue === 'price-asc') {
                return parseFloat(a.getAttribute('data-price')) - parseFloat(b.getAttribute('data-price'));
            } else if (sortValue === 'price-desc') {
                return parseFloat(b.getAttribute('data-price')) - parseFloat(a.getAttribute('data-price'));
            } else if (sortValue === 'duration-asc') {
                return parseInt(a.getAttribute('data-duration')) - parseInt(b.getAttribute('data-duration'));
            } else if (sortValue === 'duration-desc') {
                return parseInt(b.getAttribute('data-duration')) - parseInt(a.getAttribute('data-duration'));
            } else if (sortValue === 'departure-asc') {
                return parseInt(a.getAttribute('data-departure')) - parseInt(b.getAttribute('data-departure'));
            } else if (sortValue === 'departure-desc') {
                return parseInt(b.getAttribute('data-departure')) - parseInt(a.getAttribute('data-departure'));
            }
            return 0;
        });
        
        // Re-append sorted cards
        cards.forEach(card => container.appendChild(card));
    });
}

// Initialize filters on page load
document.addEventListener('DOMContentLoaded', function() {
    // Show all flights by default when page loads (no filters selected)
    // No need to call applyFilters() since all checkboxes are unchecked
    
    // Edit Search Toggle
    const editSearchToggle = document.getElementById('editSearchToggle');
    const editSearchPanel = document.getElementById('editSearchPanel');
    
    if (editSearchToggle && editSearchPanel) {
        editSearchToggle.addEventListener('click', function() {
            editSearchPanel.classList.toggle('hidden');
        });
    }
});

// Edit Search Panel Functions
function toggleReturnDateEdit(tripType) {
    const returnDateContainer = document.getElementById('edit_return_date_container');
    if (returnDateContainer) {
        returnDateContainer.style.display = tripType === 'round-trip' ? 'block' : 'none';
    }
}

function toggleEditPassengerModal() {
    const modal = document.getElementById('edit_passenger_modal');
    if (modal) {
        modal.classList.toggle('hidden');
    }
}

function changeEditQty(type, change) {
    const input = document.getElementById('edit_' + type + '_qty');
    if (input) {
        const current = parseInt(input.value) || 0;
        const newValue = Math.max(0, Math.min(9, current + change));
        if (type === 'adult' && newValue < 1) return; // At least 1 adult required
        input.value = newValue;
        
        // If adult quantity changes, update infant limits
        if (type === 'adult') {
            updateEditInfantLimits();
        }
        
        updateEditPassengerSummary();
    }
}

// Change infant quantity (lap or seat) for edit form
function changeEditInfantQty(type, change) {
    const input = document.getElementById('edit_infant_' + type + '_qty');
    if (!input) return;
    
    let currentValue = parseInt(input.value) || 0;
    let newValue = currentValue + change;
    
    // Get adult quantity to limit infants
    const adultQty = parseInt(document.getElementById('edit_adult_qty')?.value) || 1;
    const lapQty = parseInt(document.getElementById('edit_infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('edit_infant_seat_qty')?.value) || 0;
    
    // Enforce minimum of 0
    if (newValue < 0) newValue = 0;
    
    // Limit total infants (lap + seat) to number of adults
    const otherTypeQty = type === 'lap' ? seatQty : lapQty;
    const maxAllowed = adultQty - otherTypeQty;
    if (newValue > maxAllowed) {
        newValue = maxAllowed;
        if (maxAllowed < 0) newValue = 0;
        if (maxAllowed >= 0) {
            alert('Total infants (lap + seat) cannot exceed the number of adults (' + adultQty + ').');
        }
    }
    
    input.value = newValue;
    
    // Update total infant_qty hidden input
    const newLapQty = type === 'lap' ? newValue : lapQty;
    const newSeatQty = type === 'seat' ? newValue : seatQty;
    const totalInfantQty = newLapQty + newSeatQty;
    const infantQtyInput = document.getElementById('edit_infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = totalInfantQty;
    }
    
    updateEditPassengerSummary();
}

// Update infant limits when adult quantity changes (edit form)
function updateEditInfantLimits() {
    const adultQty = parseInt(document.getElementById('edit_adult_qty')?.value) || 1;
    const lapQty = parseInt(document.getElementById('edit_infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('edit_infant_seat_qty')?.value) || 0;
    const totalInfants = lapQty + seatQty;
    
    // If total infants exceed adults, reduce them
    if (totalInfants > adultQty) {
        const excess = totalInfants - adultQty;
        // Reduce from seat first, then lap
        if (seatQty >= excess) {
            document.getElementById('edit_infant_seat_qty').value = seatQty - excess;
        } else {
            document.getElementById('edit_infant_seat_qty').value = '0';
            document.getElementById('edit_infant_lap_qty').value = lapQty - (excess - seatQty);
        }
        
        // Update total
        const newLapQty = parseInt(document.getElementById('edit_infant_lap_qty')?.value) || 0;
        const newSeatQty = parseInt(document.getElementById('edit_infant_seat_qty')?.value) || 0;
        const infantQtyInput = document.getElementById('edit_infant_qty');
        if (infantQtyInput) {
            infantQtyInput.value = newLapQty + newSeatQty;
        }
        
        alert('Total infants (lap + seat) cannot exceed the number of adults (' + adultQty + '). Quantities have been adjusted.');
    }
}

function selectEditTravelClass(travelClass) {
    const classes = ['Economy', 'Premium Economy', 'Business', 'First'];
    const classIds = {
        'Economy': 'edit_class_economy',
        'Premium Economy': 'edit_class_premium',
        'Business': 'edit_class_business',
        'First': 'edit_class_first'
    };
    
    // Update button styles
    classes.forEach(cls => {
        const btn = document.getElementById(classIds[cls]);
        if (btn) {
            if (cls === travelClass) {
                btn.classList.remove('border-gray-300', 'text-gray-700', 'hover:bg-gray-50');
                btn.classList.add('border-indigo-600', 'bg-indigo-600', 'text-white');
            } else {
                btn.classList.remove('border-indigo-600', 'bg-indigo-600', 'text-white');
                btn.classList.add('border-gray-300', 'text-gray-700', 'hover:bg-gray-50');
            }
        }
    });
    
    // Update hidden input
    const hiddenInput = document.getElementById('edit_form_travel_class');
    if (hiddenInput) {
        hiddenInput.value = travelClass;
    }
    
    updateEditPassengerSummary();
}

function updateEditPassengerSummary() {
    const adults = parseInt(document.getElementById('edit_adult_qty')?.value) || 1;
    const children = parseInt(document.getElementById('edit_child_qty')?.value) || 0;
    const infants = parseInt(document.getElementById('edit_infant_qty')?.value) || 0;
    const travelClass = document.getElementById('edit_form_travel_class')?.value || 'Economy';
    
    const total = adults + children + infants;
    const summary = total + ' Passenger' + (total > 1 ? 's' : '') + ', ' + travelClass;
    
    const summaryElement = document.getElementById('edit_passenger_summary');
    if (summaryElement) {
        summaryElement.textContent = summary;
    }
}

// Initialize on page load (edit form)
document.addEventListener('DOMContentLoaded', function() {
    // Update total infant_qty from lap + seat
    const lapQty = parseInt(document.getElementById('edit_infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('edit_infant_seat_qty')?.value) || 0;
    const infantQtyInput = document.getElementById('edit_infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = lapQty + seatQty;
    }
});

// Edit Search Autocomplete Functions
function filterEditSuggestions(type, value) {
    const suggestionsDiv = document.getElementById('edit_' + type + '_suggestions');
    if (!suggestionsDiv) return;
    
    const searchTerm = value.toLowerCase().trim();
    
    if (!searchTerm) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    // Match by city name or airport code (e.g. "manila" or "mnl" -> "Manila (MNL)")
    const filtered = availableCities.filter(city => 
        city.toLowerCase().includes(searchTerm)
    );
    
    if (filtered.length === 0) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    suggestionsDiv.innerHTML = '';
    filtered.slice(0, 10).forEach(city => {
        const item = document.createElement('div');
        item.className = 'px-4 py-2 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 last:border-b-0 text-sm text-gray-800';
        item.textContent = city;
        item.onmousedown = function(e) {
            e.preventDefault();
            document.getElementById('edit_flight_' + type + '_input').value = city;
            suggestionsDiv.classList.add('hidden');
        };
        suggestionsDiv.appendChild(item);
    });
    
    suggestionsDiv.classList.remove('hidden');
}

function showEditSuggestions(type, value) {
    if (value.trim()) {
        filterEditSuggestions(type, value);
    }
}

function hideEditSuggestions(type) {
    setTimeout(function() {
        const suggestionsDiv = document.getElementById('edit_' + type + '_suggestions');
        if (suggestionsDiv) {
            suggestionsDiv.classList.add('hidden');
        }
    }, 200);
}

// Edit search: origin/destination must be selected from list with code (e.g. Manila (MNL))
function validateEditFlightSearch() {
    const origin = document.getElementById('edit_flight_origin_input').value.trim();
    const dest = document.getElementById('edit_flight_destination_input').value.trim();
    
    const validList = availableCities.map(c => c.toLowerCase());
    if (origin && !validList.includes(origin.toLowerCase())) {
        alert('Please select an airport from the list with code. Type e.g. "manila" or "MNL" and choose "Manila (MNL)" from the dropdown.');
        document.getElementById('edit_flight_origin_input').focus();
        return false;
    }
    if (dest && !validList.includes(dest.toLowerCase())) {
        alert('Please select a destination from the list with code. Type e.g. "cebu" or "CEB" and choose "Cebu (CEB)" from the dropdown.');
        document.getElementById('edit_flight_destination_input').focus();
        return false;
    }
    return true;
}

// Close edit passenger modal when clicking outside
document.addEventListener('click', function(e) {
    const editModal = document.getElementById('edit_passenger_modal');
    if (editModal && !editModal.classList.contains('hidden')) {
        const isClickInside = editModal.contains(e.target) || e.target.closest('[onclick="toggleEditPassengerModal()"]');
        if (!isClickInside) {
            editModal.classList.add('hidden');
        }
    }
});
</script>

