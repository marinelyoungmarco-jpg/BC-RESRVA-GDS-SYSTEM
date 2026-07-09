<?php
/**
 * Package Search Results - Flight + Hotel + Car
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 3: Results - Display flight, hotel, and car options
 * Users select one of each service to proceed.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Package Results - Flight + Hotel + Car';

require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/Car.php';
require_once __DIR__ . '/../models/RoomType.php';
require_once __DIR__ . '/../includes/map_helpers.php';

$flightModel = new Flight();
$hotelModel = new Hotel();
$roomTypeModel = new RoomType();
$carModel = new Car();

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

// Location arrays for edit search autocomplete
$all_flights_temp = $flightModel->readAll();
$all_hotels_temp = $hotelModel->readAll();
$all_cars_temp = $carModel->readAll();
$all_locations_temp = [];
foreach ($all_flights_temp as $f) { $all_locations_temp[] = $f['origin']; $all_locations_temp[] = $f['destination']; }
foreach ($all_hotels_temp as $h) { $all_locations_temp[] = $h['location']; }
foreach ($all_cars_temp as $c) { if (!empty($c['location'])) $all_locations_temp[] = $c['location']; }
$car_types = [];
foreach ($all_cars_temp as $c) {
    $type = isset($c['type']) ? trim((string)$c['type']) : '';
    if ($type !== '') {
        $car_types[$type] = $type;
    }
}
$car_types = array_values($car_types);
sort($car_types);
$philippine_airports = ['Manila (MNL)', 'Cebu (CEB)', 'Davao (DVO)', 'Boracay (MPH)', 'Puerto Princesa (PPS)', 'Iloilo (ILO)', 'Bacolod (BCD)', 'Clark (CRK)', 'General Santos (GES)', 'Cagayan de Oro (CGY)', 'Zamboanga (ZAM)', 'Legazpi (DRP)', 'Naga (WNP)', 'Tacloban (TAC)', 'Kalibo (KLO)', 'Tagbilaran (TAG)', 'Dumaguete (DGT)', 'Butuan (BXU)', 'Surigao (SUG)', 'Roxas (RXS)', 'Laoag (LAO)', 'Tuguegarao (TUG)', 'Cauayan (CYZ)', 'San Jose (SJI)', 'Busuanga (USU)', 'El Nido (ENI)', 'Siargao (IAO)', 'Bohol (TAG)', 'Camiguin (CGM)', 'Cotabato (CBO)'];
$city_names = array_map(function($a) { return preg_replace('/\s*\([^)]+\)\s*$/', '', $a); }, $philippine_airports);
$airport_names = ['Ninoy Aquino International Airport', 'Mactan-Cebu International Airport', 'Francisco Bangoy International Airport', 'Godofredo P. Ramos Airport', 'Puerto Princesa International Airport', 'Iloilo International Airport', 'Bacolod-Silay Airport', 'Clark International Airport', 'General Santos International Airport', 'Laguindingan Airport', 'Zamboanga International Airport', 'Daraga Airport', 'Naga Airport', 'Daniel Z. Romualdez Airport', 'Kalibo International Airport', 'Tagbilaran Airport', 'Sibulan Airport', 'Butuan Airport', 'Surigao Airport', 'Roxas Airport', 'Laoag International Airport', 'Tuguegarao Airport', 'Cauayan Airport', 'San Jose Airport', 'Francisco B. Reyes Airport', 'El Nido Airport', 'Sayak Airport', 'Camiguin Airport', 'Cotabato Airport'];
$flight_locations_temp = array_unique(array_merge($all_locations_temp, $philippine_airports));
$flight_locations = array_values(array_filter($flight_locations_temp, function($loc) { return strpos($loc, '(') !== false; }));
sort($flight_locations);
$hotel_car_locations = array_values(array_unique(array_merge($all_locations_temp, $city_names, $airport_names)));
$hotel_car_locations = array_values(array_filter($hotel_car_locations, function($loc) {
    return strpos($loc, ' (') === false; // Hotel/car: city only, no airport codes
}));
sort($hotel_car_locations);

// Get search parameters from URL (auto-fill dates when empty: today/tomorrow for roundtrip & package)
$flight_origin = isset($_GET['flight_origin']) ? trim($_GET['flight_origin']) : null;
$flight_destination = isset($_GET['flight_destination']) ? trim($_GET['flight_destination']) : null;
// Only allow flight origin/destination from list with code (e.g. Manila (MNL))
$allowed_flight_list_lower = array_map('strtolower', $flight_locations);
$invalid_airport_message = '';
if ($flight_origin !== null && $flight_origin !== '' && !in_array(strtolower($flight_origin), $allowed_flight_list_lower)) {
    $flight_origin = null;
    $invalid_airport_message = 'Please select airports from the list with code (e.g. Manila (MNL)). Type city or code and choose from the dropdown.';
}
if ($flight_destination !== null && $flight_destination !== '' && !in_array(strtolower($flight_destination), $allowed_flight_list_lower)) {
    $flight_destination = null;
    if ($invalid_airport_message === '') {
        $invalid_airport_message = 'Please select airports from the list with code (e.g. Cebu (CEB)). Type city or code and choose from the dropdown.';
    }
}
$flight_date_from = isset($_GET['flight_date_from']) && $_GET['flight_date_from'] !== '' ? trim($_GET['flight_date_from']) : date('Y-m-d');
$flight_date_to = isset($_GET['flight_date_to']) && $_GET['flight_date_to'] !== '' ? trim($_GET['flight_date_to']) : date('Y-m-d', strtotime('+1 day'));
$flight_date_from = normalizeDateInput($flight_date_from) ?? date('Y-m-d');
$flight_date_to = normalizeDateInput($flight_date_to) ?? date('Y-m-d', strtotime('+1 day'));
$trip_type = isset($_GET['trip_type']) ? trim($_GET['trip_type']) : 'one-way';

$hotel_location = isset($_GET['hotel_location']) ? trim($_GET['hotel_location']) : null;
$check_in = isset($_GET['check_in']) && $_GET['check_in'] !== '' ? $_GET['check_in'] : date('Y-m-d');
$check_out = isset($_GET['check_out']) && $_GET['check_out'] !== '' ? $_GET['check_out'] : date('Y-m-d', strtotime('+1 day'));
$adults = isset($_GET['adults']) ? (int)$_GET['adults'] : 1;
$rooms = isset($_GET['rooms']) ? (int)$_GET['rooms'] : 1;
$children = isset($_GET['children']) ? max(0, (int)$_GET['children']) : 0;

// Get passenger & class parameters from URL (for flights)
$adult_qty = isset($_GET['adult_qty']) ? (int)$_GET['adult_qty'] : $adults;
$child_qty = isset($_GET['child_qty']) ? (int)$_GET['child_qty'] : 0;
$infant_qty = isset($_GET['infant_qty']) ? (int)$_GET['infant_qty'] : 0;
$infant_lap_qty = isset($_GET['infant_lap_qty']) ? (int)$_GET['infant_lap_qty'] : 0;
$infant_seat_qty = isset($_GET['infant_seat_qty']) ? (int)$_GET['infant_seat_qty'] : 0;
// If infant_qty is set but infant_lap_qty and infant_seat_qty are not, default all to lap
if ($infant_qty > 0 && $infant_lap_qty === 0 && $infant_seat_qty === 0) {
    $infant_lap_qty = $infant_qty;
    $infant_seat_qty = 0;
}
$travel_class = isset($_GET['travel_class']) ? $_GET['travel_class'] : 'Economy';

$pickup_location = isset($_GET['pickup_location']) ? trim($_GET['pickup_location']) : '';
$car_type = isset($_GET['car_type']) ? trim($_GET['car_type']) : '';
$pickup_date = isset($_GET['pickup_date']) && $_GET['pickup_date'] !== '' ? $_GET['pickup_date'] : date('Y-m-d');
$dropoff_date = isset($_GET['dropoff_date']) && $_GET['dropoff_date'] !== '' ? $_GET['dropoff_date'] : date('Y-m-d', strtotime('+1 day'));
require_once __DIR__ . '/../includes/time_helper.php';
$pickup_time = isset($_GET['pickup_time']) ? normalizeTimeTo30Min($_GET['pickup_time'], '10:00') : '10:00';
$dropoff_time = isset($_GET['dropoff_time']) ? normalizeTimeTo30Min($_GET['dropoff_time'], '10:00') : '10:00';

// Calculate rental days
$rental_days = 1;
if ($pickup_date && $dropoff_date) {
    $rental_days = max(1, (int)((strtotime($dropoff_date) - strtotime($pickup_date)) / 86400));
}

// Fetch results
$flights = [];
$return_flights = [];
$hotels = [];
$cars = [];
$outbound_date_strip = [];
$return_date_strip = [];

if ($flight_origin || $flight_destination || $flight_date_from) {
    // Outbound: exact departure date only (same day)
    $flights = $flightModel->readAll(
        $flight_origin ?: null,
        $flight_destination ?: null,
        $flight_date_from ?: null,
        $flight_date_from ?: null,
        $travel_class ?: null
    );
    
    // If return date provided, find return flights
    if ($flight_date_to && $flight_origin && $flight_destination) {
        // Return: exact return date only (same day)
        $return_flights = $flightModel->readAll(
            $flight_destination ?: null,
            $flight_origin ?: null,
            $flight_date_to ?: null,
            $flight_date_to ?: null,
            $travel_class ?: null
        );
    }
} else {
    $flights = $flightModel->readAll(null, null, null, null, $travel_class ?: null);
}

// Build outbound date strip (continuous upcoming dates) for quick day-to-day navigation.
if (($flight_origin || $flight_destination) && $flight_date_from) {
    try {
        $selectedDate = new DateTime($flight_date_from);
        $stripStart = (clone $selectedDate)->modify('-1 day');
        $stripDays = 30;
        $stripEnd = (clone $stripStart)->modify('+' . ($stripDays - 1) . ' days');
        $stripFlights = $flightModel->readAll(
            $flight_origin ?: null,
            $flight_destination ?: null,
            $stripStart->format('Y-m-d'),
            $stripEnd->format('Y-m-d'),
            $travel_class ?: null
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
            $availabilityLabel = $count > 0
                ? ($count . ' ' . ($count === 1 ? 'Flight' : 'Flights'))
                : (($dateKey < $today) ? 'Not Available' : 'No Flights');

            $queryParams = $_GET;
            unset($queryParams['flights_page'], $queryParams['return_flights_page']);
            $queryParams['flight_date_from'] = $dateKey;

            $outbound_date_strip[] = [
                'day_label' => $dateObj->format('D d M'),
                'availability_label' => $availabilityLabel,
                'count' => $count,
                'is_selected' => $dateKey === $selectedDate->format('Y-m-d'),
                'url' => 'package_results.php?' . http_build_query($queryParams),
            ];
        }
    } catch (Exception $e) {
        $outbound_date_strip = [];
    }
}

// Build return date strip for round-trip return availability.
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
            $travel_class ?: null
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
            unset($queryParams['return_flights_page']);
            $queryParams['flight_date_to'] = $dateKey;

            $return_date_strip[] = [
                'day_label' => $dateObj->format('D d M'),
                'availability_label' => $availabilityLabel,
                'count' => $count,
                'is_selected' => $dateKey === $selectedReturnDate->format('Y-m-d'),
                'url' => 'package_results.php?' . http_build_query($queryParams),
            ];
        }
    } catch (Exception $e) {
        $return_date_strip = [];
    }
}

if ($hotel_location) {
    $hotels = $hotelModel->readAll($hotel_location, null, null);
} else {
    $hotels = $hotelModel->readAll();
}

// Filter hotels based on guest capacity (adults + children)
// Only show hotels that have at least one room type that can accommodate all guests
$total_guests = $adults + $child_qty; // Infants don't count for hotel occupancy
if ($total_guests > 0) {
    $filtered_hotels = [];
    foreach ($hotels as $hotel) {
        // Get all room types for this hotel
        $room_types = $roomTypeModel->readByHotel($hotel['hotel_id'], true); // active_only = true
        
        // Check if any room type can accommodate the total guests
        $can_accommodate = false;
        foreach ($room_types as $room_type) {
            $max_occupancy = (int)($room_type['max_occupancy'] ?? 0);
            // Check if this room type can accommodate guests (considering number of rooms)
            // For multiple rooms, multiply max_occupancy by number of rooms
            $total_capacity = $max_occupancy * $rooms;
            if ($total_capacity >= $total_guests) {
                $can_accommodate = true;
                break;
            }
        }
        
        // If no room types found, allow the hotel (for backward compatibility)
        if (empty($room_types)) {
            $can_accommodate = true;
        }
        
        if ($can_accommodate) {
            $filtered_hotels[] = $hotel;
        }
    }
    $hotels = $filtered_hotels;
}

$cars = $carModel->readAll($car_type !== '' ? $car_type : null, null, null, $pickup_location !== '' ? $pickup_location : null);

// Pagination for flights, hotels, and cars (flights 10, hotel 5, car 5 per page)
$flights_per_page = 10;
$hotels_per_page = 5;
$cars_per_page = 5;
$flights_page = isset($_GET['flights_page']) ? max(1, (int)$_GET['flights_page']) : 1;
$return_flights_page = isset($_GET['return_flights_page']) ? max(1, (int)$_GET['return_flights_page']) : 1;
$hotels_page = isset($_GET['hotels_page']) ? max(1, (int)$_GET['hotels_page']) : 1;
$cars_page = isset($_GET['cars_page']) ? max(1, (int)$_GET['cars_page']) : 1;

$total_flights = count($flights);
$total_return_flights = count($return_flights);
$total_hotels = count($hotels);
$total_cars = count($cars);

$total_flights_pages = ceil($total_flights / $flights_per_page);
$total_return_flights_pages = ceil($total_return_flights / $flights_per_page);
$total_hotels_pages = ceil($total_hotels / $hotels_per_page);
$total_cars_pages = ceil($total_cars / $cars_per_page);

// Get paginated flights
$flights_start = ($flights_page - 1) * $flights_per_page;
$paginated_flights = array_slice($flights, $flights_start, $flights_per_page);

// Get paginated return flights
$return_flights_start = ($return_flights_page - 1) * $flights_per_page;
$paginated_return_flights = array_slice($return_flights, $return_flights_start, $flights_per_page);

// Get paginated hotels
$hotels_start = ($hotels_page - 1) * $hotels_per_page;
$paginated_hotels = array_slice($hotels, $hotels_start, $hotels_per_page);

// Get paginated cars
$cars_start = ($cars_page - 1) * $cars_per_page;
$paginated_cars = array_slice($cars, $cars_start, $cars_per_page);

// Helper function to build pagination URL
function buildPaginationUrl($baseParams, $pageType, $pageNum) {
    $params = $baseParams;
    $params[$pageType] = $pageNum;
    return '?' . http_build_query($params);
}

$baseParams = [
    'flight_origin' => $flight_origin,
    'flight_destination' => $flight_destination,
    'flight_date_from' => $flight_date_from,
    'flight_date_to' => $flight_date_to,
    'trip_type' => $trip_type,
    'hotel_location' => $hotel_location,
    'check_in' => $check_in,
    'check_out' => $check_out,
    'adults' => $adults,
    'rooms' => $rooms,
    'adult_qty' => $adult_qty,
    'child_qty' => $child_qty,
    'infant_qty' => $infant_qty,
    'infant_lap_qty' => $infant_lap_qty,
    'infant_seat_qty' => $infant_seat_qty,
    'travel_class' => $travel_class,
    'pickup_location' => $pickup_location,
    'car_type' => $car_type,
    'pickup_date' => $pickup_date,
    'dropoff_date' => $dropoff_date,
    'pickup_time' => $pickup_time,
    'dropoff_time' => $dropoff_time,
    'flights_page' => $flights_page,
    'return_flights_page' => $return_flights_page,
    'hotels_page' => $hotels_page,
    'cars_page' => $cars_page
];
// Preserve selections in return_params when navigating to hotel/car pages
$baseParams['selected_flight_id'] = isset($_GET['selected_flight_id']) && $_GET['selected_flight_id'] !== '' ? (int)$_GET['selected_flight_id'] : '';
$baseParams['selected_return_flight_id'] = isset($_GET['selected_return_flight_id']) && $_GET['selected_return_flight_id'] !== '' ? (int)$_GET['selected_return_flight_id'] : '';
$baseParams['selected_hotel_id'] = isset($_GET['selected_hotel_id']) && $_GET['selected_hotel_id'] !== '' ? (int)$_GET['selected_hotel_id'] : '';
$baseParams['selected_hotel_room_type'] = isset($_GET['selected_hotel_room_type']) ? trim($_GET['selected_hotel_room_type']) : '';
$baseParams['selected_hotel_room_price'] = isset($_GET['selected_hotel_room_price']) && $_GET['selected_hotel_room_price'] !== '' ? (float)$_GET['selected_hotel_room_price'] : '';
$baseParams['selected_car_id'] = isset($_GET['selected_car_id']) && $_GET['selected_car_id'] !== '' ? (int)$_GET['selected_car_id'] : '';

// Return from room selection (Check Availability → hotel_room_selection → back here with selection)
$selected_hotel_id_return = isset($_GET['selected_hotel_id']) ? (int)$_GET['selected_hotel_id'] : null;
$selected_hotel_room_type_return = isset($_GET['selected_hotel_room_type']) ? trim($_GET['selected_hotel_room_type']) : '';
$selected_hotel_room_price_return = isset($_GET['selected_hotel_room_price']) ? (float)$_GET['selected_hotel_room_price'] : null;
$selected_hotel_for_display = null;
if ($selected_hotel_id_return && $selected_hotel_room_type_return !== '' && $selected_hotel_room_price_return !== null) {
    $selected_hotel_for_display = $hotelModel->readOne($selected_hotel_id_return);
}
$hotel_results_return_params = http_build_query($baseParams);
$children_param = isset($_GET['children']) ? (int)$_GET['children'] : 0;

// Car: return from car_selection (View details → car_selection → Select for package → back here)
$selected_car_id_return = isset($_GET['selected_car_id']) ? (int)$_GET['selected_car_id'] : null;
$selected_car_for_display = null;
if ($selected_car_id_return) {
    $selected_car_for_display = $carModel->readOne($selected_car_id_return);
}
$car_selection_return_params = http_build_query($baseParams);

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-6">
    <!-- Progress Bar -->
    <div class="mb-8">
        <div class="flex items-center justify-center mb-4">
            <div class="flex items-center space-x-2">
                <!-- Step 1: Select Package -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Select Package</span>
                </div>
                <div class="w-12 h-1 bg-green-500"></div>
                
                <!-- Step 2: Search -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Search</span>
                </div>
                <div class="w-12 h-1 bg-indigo-600"></div>
                
                <!-- Step 3: Results -->
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                        3
                    </div>
                    <span class="ml-2 font-medium text-indigo-600">Results</span>
                </div>
                <div class="w-12 h-1 bg-gray-300"></div>
                
                <!-- Step 4: Booking Details -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                        4
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Booking Details</span>
                </div>
                <div class="w-12 h-1 bg-gray-300"></div>
                
                <!-- Step 5: Trip Summary -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                        5
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Trip Summary</span>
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

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Select Your Package</h1>
            <p class="text-gray-600">Choose one flight, one hotel, and one car to continue</p>
        </div>
        <button type="button" id="editSearchToggle" class="inline-flex items-center gap-2 px-4 py-2 border border-indigo-600 text-indigo-600 hover:bg-indigo-50 rounded-lg font-medium transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
            Edit Search
        </button>
    </div>

    <!-- Edit Search Panel (collapsible) -->
    <div id="editSearchPanel" class="hidden mb-6 bg-white rounded-lg shadow-md p-6 border border-indigo-100">
        <h3 class="text-lg font-bold text-gray-800 mb-4">Modify your search</h3>
        <?php if (!empty($invalid_airport_message)): ?>
        <div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-lg text-amber-800 text-sm">
            <?php echo htmlspecialchars($invalid_airport_message); ?>
        </div>
        <?php endif; ?>
        <form method="GET" action="package_results.php" class="space-y-4" onsubmit="return validateEditPackageFlightSearch()" autocomplete="off">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4">
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">From</label>
                    <input type="text" name="flight_origin" class="edit-flight-origin w-full px-3 py-2 border rounded-md" value="<?php echo htmlspecialchars($flight_origin ?? ''); ?>" placeholder="e.g. Manila (MNL)">
                    <div id="edit_flight_origin_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border rounded-lg shadow-lg max-h-48 overflow-y-auto"></div>
                    <p class="text-xs text-gray-500 mt-1">Select from list with code (e.g. Manila (MNL)) — required</p>
                </div>
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">To</label>
                    <input type="text" name="flight_destination" class="edit-flight-destination w-full px-3 py-2 border rounded-md" value="<?php echo htmlspecialchars($flight_destination ?? ''); ?>" placeholder="e.g. Cebu (CEB)">
                    <div id="edit_flight_destination_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border rounded-lg shadow-lg max-h-48 overflow-y-auto"></div>
                    <p class="text-xs text-gray-500 mt-1">Select from list with code (e.g. Cebu (CEB)) — required</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Departure</label>
                    <input type="date" name="flight_date_from" value="<?php echo htmlspecialchars($flight_date_from ?? date('Y-m-d')); ?>" min="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 border rounded-md">
                </div>
                <div id="edit_return_date_wrap" style="display:<?php echo $trip_type === 'round-trip' ? 'block' : 'none'; ?>">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Return</label>
                    <input type="date" name="flight_date_to" value="<?php echo htmlspecialchars($flight_date_to ?? date('Y-m-d', strtotime('+1 day'))); ?>" min="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 border rounded-md" <?php echo $trip_type !== 'round-trip' ? 'disabled' : ''; ?>>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Trip Type</label>
                    <select name="trip_type" id="edit_trip_type" class="w-full px-3 py-2 border rounded-md">
                        <option value="one-way" <?php echo $trip_type === 'one-way' ? 'selected' : ''; ?>>One Way</option>
                        <option value="round-trip" <?php echo $trip_type === 'round-trip' ? 'selected' : ''; ?>>Round Trip</option>
                    </select>
                </div>
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Passenger & Class</label>
                    <button type="button" onclick="toggleEditPassengerModal()" class="w-full px-3 py-2 border-2 border-indigo-600 rounded-md bg-white hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-left flex items-center justify-between">
                        <span id="edit_passenger_summary" class="text-sm font-medium text-gray-700">
                            <?php 
                            $total = $adult_qty + $child_qty + $infant_qty;
                            $summary = $total . ' Passenger' . ($total > 1 ? 's' : '') . ', ' . $travel_class;
                            echo htmlspecialchars($summary);
                            ?>
                        </span>
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    
                    <!-- Passenger Selection Dropdown -->
                    <div id="edit_passenger_modal" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-xl min-w-[320px]">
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
                                            class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $travel_class === 'Economy' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                        Economy
                                    </button>
                                    <button type="button" onclick="selectEditTravelClass('Premium Economy')" 
                                            id="edit_class_premium"
                                            class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $travel_class === 'Premium Economy' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                        Premium economy
                                    </button>
                                    <button type="button" onclick="selectEditTravelClass('Business')" 
                                            id="edit_class_business"
                                            class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $travel_class === 'Business' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                        Business
                                    </button>
                                    <button type="button" onclick="selectEditTravelClass('First')" 
                                            id="edit_class_first"
                                            class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $travel_class === 'First' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                        First
                                    </button>
                                </div>
                                <input type="hidden" name="travel_class" id="edit_form_travel_class" value="<?php echo htmlspecialchars($travel_class); ?>">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Hotel Destination</label>
                    <input type="text" name="hotel_location" class="edit-hotel-location w-full px-3 py-2 border rounded-md" value="<?php echo htmlspecialchars($hotel_location ?? ''); ?>" placeholder="e.g. Manila">
                    <div id="edit_hotel_location_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border rounded-lg shadow-lg max-h-48 overflow-y-auto"></div>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Check-in</label><input type="date" name="check_in" value="<?php echo htmlspecialchars($check_in ?? date('Y-m-d')); ?>" min="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 border rounded-md"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Check-out</label><input type="date" name="check_out" value="<?php echo htmlspecialchars($check_out ?? date('Y-m-d', strtotime('+1 day'))); ?>" min="<?php echo date('Y-m-d'); ?>" class="w-full px-3 py-2 border rounded-md"></div>
                <!-- Guests & Rooms (hotel dropdown style) -->
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Guests & Rooms</label>
                    <button type="button" onclick="toggleGuestRoomSelectorPkgEdit()" class="w-full px-3 py-2 border border-gray-300 rounded-md bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-left flex items-center justify-between">
                        <span id="guest_room_display_pkg_edit" class="text-sm font-medium text-gray-700"><?php echo $adults . ' adult' . ($adults != 1 ? 's' : '') . ', ' . $rooms . ' room' . ($rooms != 1 ? 's' : ''); ?><?php if ($children > 0) echo ', ' . $children . ' child' . ($children != 1 ? 'ren' : ''); ?></span>
                        <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div id="guest_room_selector_pkg_edit" class="hidden absolute z-50 mt-2 w-full bg-white border border-gray-300 rounded-lg shadow-lg overflow-hidden">
                        <div class="bg-purple-600 text-white px-4 py-3 flex items-center justify-between">
                            <h3 class="font-bold text-base">Guests & Rooms</h3>
                            <div class="border border-purple-400 rounded p-1"><span class="text-white text-xs">▼</span></div>
                        </div>
                        <div class="bg-purple-100 px-4 py-3 flex items-center space-x-3">
                            <div class="bg-purple-600 rounded-full p-2 flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            </div>
                            <div id="guest_room_summary_pkg_edit" class="flex-1">
                                <div class="font-bold text-gray-800 text-base"><?php echo $adults . ' adult' . ($adults != 1 ? 's' : ''); ?></div>
                                <div class="text-sm text-gray-600 font-normal"><?php echo $rooms . ' room' . ($rooms != 1 ? 's' : ''); ?></div>
                            </div>
                        </div>
                        <div class="bg-white p-4 space-y-4 rounded-b-lg">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Room</label>
                                <div class="flex items-center space-x-3">
                                    <button type="button" onclick="adjustRoomsPkgEdit(-1)" class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">-</button>
                                    <span id="room_count_pkg_edit" class="w-12 text-center font-semibold text-gray-800 text-base"><?php echo $rooms; ?></span>
                                    <button type="button" onclick="adjustRoomsPkgEdit(1)" class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">+</button>
                                </div>
                                <input type="hidden" name="rooms" id="rooms_input_pkg_edit" value="<?php echo $rooms; ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Adult</label>
                                <p class="text-xs text-gray-500 mb-2">Ages 18 or above</p>
                                <div class="flex items-center space-x-3">
                                    <button type="button" onclick="adjustAdultsPkgEdit(-1)" class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">-</button>
                                    <span id="adult_count_pkg_edit" class="w-12 text-center font-semibold text-gray-800 text-base"><?php echo $adults; ?></span>
                                    <button type="button" onclick="adjustAdultsPkgEdit(1)" class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">+</button>
                                </div>
                                <input type="hidden" name="adults" id="adults_input_pkg_edit" value="<?php echo $adults; ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Children</label>
                                <p class="text-xs text-gray-500 mb-2">Ages 0-17</p>
                                <div class="flex items-center space-x-3">
                                    <button type="button" onclick="adjustChildrenPkgEdit(-1)" class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">-</button>
                                    <span id="children_count_pkg_edit" class="w-12 text-center font-semibold text-gray-800 text-base"><?php echo $children; ?></span>
                                    <button type="button" onclick="adjustChildrenPkgEdit(1)" class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">+</button>
                                </div>
                                <input type="hidden" name="children" id="children_input_pkg_edit" value="<?php echo $children; ?>">
                            </div>
                            <div class="pt-2">
                                <button type="button" onclick="closeGuestRoomSelectorPkgEdit()" class="w-full bg-purple-600 hover:bg-purple-700 text-white px-4 py-3 rounded-lg font-bold">Done</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Car Pickup</label>
                    <input type="text" name="pickup_location" class="edit-pickup-location w-full px-3 py-2 border rounded-md" value="<?php echo htmlspecialchars($pickup_location ?? ''); ?>" placeholder="e.g. Manila">
                    <div id="edit_pickup_location_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border rounded-lg shadow-lg max-h-48 overflow-y-auto"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pickup Date & Time</label>
                    <div class="flex gap-2">
                        <input type="date" name="pickup_date" value="<?php echo htmlspecialchars($pickup_date ?? date('Y-m-d')); ?>" min="<?php echo date('Y-m-d'); ?>" class="flex-1 px-3 py-2 border rounded-md">
                        <select name="pickup_time" class="w-28 px-3 py-2 border rounded-md"><?php renderTimeOptions30Min($pickup_time ?? '10:00', '10:00'); ?></select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Drop-off Date & Time</label>
                    <div class="flex gap-2">
                        <input type="date" name="dropoff_date" value="<?php echo htmlspecialchars($dropoff_date ?? date('Y-m-d', strtotime('+1 day'))); ?>" min="<?php echo date('Y-m-d'); ?>" class="flex-1 px-3 py-2 border rounded-md">
                        <select name="dropoff_time" class="w-28 px-3 py-2 border rounded-md"><?php renderTimeOptions30Min($dropoff_time ?? '10:00', '10:00'); ?></select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Car Type</label>
                    <select name="car_type" class="w-full px-3 py-2 border rounded-md">
                        <option value="">Any Type</option>
                        <?php foreach ($car_types as $car_type_option): ?>
                            <option value="<?php echo htmlspecialchars($car_type_option); ?>" <?php echo $car_type === $car_type_option ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($car_type_option); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-semibold">Search Again</button>
        </form>
    </div>

    <form method="POST" action="package_checkout.php" id="packageForm" autocomplete="off">
        <!-- Hidden fields to pass search parameters -->
        <input type="hidden" name="flight_origin" value="<?php echo htmlspecialchars($flight_origin ?? ''); ?>">
        <input type="hidden" name="flight_destination" value="<?php echo htmlspecialchars($flight_destination ?? ''); ?>">
        <input type="hidden" name="flight_date_from" value="<?php echo htmlspecialchars($flight_date_from ?? ''); ?>">
        <input type="hidden" name="flight_date_to" value="<?php echo htmlspecialchars($flight_date_to ?? ''); ?>">
        <input type="hidden" name="trip_type" value="<?php echo htmlspecialchars($trip_type); ?>">
        <input type="hidden" name="hotel_location" value="<?php echo htmlspecialchars($hotel_location ?? ''); ?>">
        <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
        <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
        <input type="hidden" name="adults" value="<?php echo $adults; ?>">
        <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
        <input type="hidden" name="adult_qty" value="<?php echo $adult_qty; ?>">
        <input type="hidden" name="child_qty" value="<?php echo $child_qty; ?>">
        <input type="hidden" name="infant_qty" value="<?php echo $infant_qty; ?>">
        <input type="hidden" name="infant_lap_qty" id="form_infant_lap_qty" value="<?php echo $infant_lap_qty; ?>">
        <input type="hidden" name="infant_seat_qty" id="form_infant_seat_qty" value="<?php echo $infant_seat_qty; ?>">
        <input type="hidden" name="travel_class" value="<?php echo htmlspecialchars($travel_class); ?>">
        <input type="hidden" name="pickup_location" value="<?php echo htmlspecialchars($pickup_location); ?>">
        <input type="hidden" name="car_type" value="<?php echo htmlspecialchars($car_type); ?>">
        <input type="hidden" name="pickup_date" value="<?php echo htmlspecialchars($pickup_date); ?>">
        <input type="hidden" name="dropoff_date" value="<?php echo htmlspecialchars($dropoff_date); ?>">
        <input type="hidden" name="pickup_time" value="<?php echo htmlspecialchars($pickup_time); ?>">
        <input type="hidden" name="dropoff_time" value="<?php echo htmlspecialchars($dropoff_time); ?>">
        <input type="hidden" name="rental_days" value="<?php echo $rental_days; ?>">
        
        <!-- Selected items (preserve from URL when returning from hotel/car selection) -->
        <input type="hidden" name="selected_flight_id" id="selected_flight_id" value="<?php echo isset($_GET['selected_flight_id']) && $_GET['selected_flight_id'] !== '' ? (int)$_GET['selected_flight_id'] : ''; ?>">
        <input type="hidden" name="selected_return_flight_id" id="selected_return_flight_id" value="<?php echo isset($_GET['selected_return_flight_id']) && $_GET['selected_return_flight_id'] !== '' ? (int)$_GET['selected_return_flight_id'] : ''; ?>">
        <input type="hidden" name="selected_hotel_id" id="selected_hotel_id" value="<?php echo $selected_hotel_id_return ? $selected_hotel_id_return : ''; ?>">
        <input type="hidden" name="selected_hotel_room_type" id="selected_hotel_room_type" value="<?php echo htmlspecialchars($selected_hotel_room_type_return); ?>">
        <input type="hidden" name="selected_hotel_room_price" id="selected_hotel_room_price" value="<?php echo $selected_hotel_room_price_return !== null ? $selected_hotel_room_price_return : ''; ?>">
        <input type="hidden" name="selected_car_id" id="selected_car_id" value="<?php echo $selected_car_id_return ? $selected_car_id_return : ''; ?>">

        <div class="space-y-8">
            <!-- Flight Selection -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                    <span class="text-2xl mr-2">✈️</span>
                    Select Flight
                </h2>

                <?php if (!empty($outbound_date_strip)): ?>
                    <div class="mb-4 overflow-x-auto">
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
                <?php endif; ?>
                
                <?php if (empty($flights)): ?>
                    <p class="text-gray-500 py-4">No flights found. Please adjust your search criteria.</p>
                <?php else: ?>
                    <div class="mb-4 flex justify-between items-center">
                        <p class="text-sm text-gray-600">
                            Showing <?php echo count($paginated_flights); ?> of <?php echo $total_flights; ?> flights
                            (Page <?php echo $flights_page; ?> of <?php echo $total_flights_pages; ?>)
                        </p>
                    </div>
                    <div class="space-y-4">
                        <?php foreach ($paginated_flights as $flight): 
                            // Calculate duration
                            if (isset($flight['arrival_date']) && $flight['arrival_date']) {
                                $departure = new DateTime($flight['departure_date']);
                                $arrival = new DateTime($flight['arrival_date']);
                                $diff = $departure->diff($arrival);
                                $hours = $diff->h + ($diff->days * 24);
                                $minutes = $diff->i;
                                $arrival_time = date('H:i', strtotime($flight['arrival_date']));
                                $arrival_date_display = date('M d, Y', strtotime($flight['arrival_date']));
                            } else {
                                $hours = 1;
                                $minutes = 0;
                                $arrival_time = date('H:i', strtotime($flight['departure_date'] . ' +1 hour'));
                                $arrival_date_display = date('M d, Y', strtotime($flight['departure_date'] . ' +1 hour'));
                            }
                            $stops = $flight['stops'] ?? 0;
                            $price = (float)($flight['price'] ?? 0) * 1.12; // Base fare + 12% tax per person
                        ?>
                            <div class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50 flight-option cursor-pointer"
                                 data-flight-id="<?php echo $flight['flight_id']; ?>"
                                 onclick="selectFlight(<?php echo $flight['flight_id']; ?>)">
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
                                                         class="w-12 h-12 object-contain">
                                                <?php else: ?>
                                                    <span class="text-2xl">✈️</span>
                                                <?php endif; ?>
                                                <div>
                                                    <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></h3>
                                                    <p class="text-sm text-gray-600">Flight ID: <?php echo $flight['flight_id']; ?></p>
                                                </div>
                                            </div>
                                            <button onclick="event.stopPropagation(); toggleFlightDetails(<?php echo $flight['flight_id']; ?>)" 
                                                    class="flex items-center text-gray-600 hover:text-indigo-600 transition"
                                                    type="button">
                                                <span class="text-sm font-medium mr-2">Details</span>
                                                <svg id="arrow-<?php echo $flight['flight_id']; ?>" class="w-5 h-5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                </svg>
                                            </button>
                                        </div>
                                        
                                        <div class="grid grid-cols-3 gap-4 mb-4">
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
                                                <div class="space-y-4">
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
                                                </div>
                                            <?php else: ?>
                                                <div class="space-y-4">
                                                    <div class="flex items-start space-x-4">
                                                        <div class="flex-1">
                                                            <div class="flex items-center space-x-2 mb-2">
                                                                <span class="text-2xl">✈️</span>
                                                                <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                                            </div>
                                                            <div class="mb-3">
                                                                <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['departure_date'])); ?></p>
                                                                <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['departure_date'])); ?></p>
                                                                <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['origin']); ?></p>
                                                            </div>
                                                            <div class="flex items-center space-x-2 my-3">
                                                                <div class="flex-1 border-t-2 border-gray-300"></div>
                                                                <div class="text-center">
                                                                    <p class="text-sm font-medium text-gray-700"><?php echo $hours . 'h ' . str_pad($minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                                    <p class="text-xs text-gray-500">Non-stop</p>
                                                                </div>
                                                                <div class="flex-1 border-t-2 border-gray-300"></div>
                                                            </div>
                                                            <div>
                                                                <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?></p>
                                                                <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['arrival_date'])); ?></p>
                                                                <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                                            </div>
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
                                        <button type="button" id="flight-btn-<?php echo $flight['flight_id']; ?>" onclick="event.stopPropagation(); selectFlight(<?php echo $flight['flight_id']; ?>)" 
                                                class="flight-select-btn bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-medium inline-flex items-center gap-2">
                                            Select
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Flight Pagination -->
                    <?php if ($total_flights_pages > 1): ?>
                        <div class="mt-6 flex justify-between items-center">
                            <button type="button"
                                onclick="window.location.href='<?php echo buildPaginationUrl($baseParams, 'flights_page', $flights_page - 1); ?>'"
                                <?php echo $flights_page <= 1 ? 'disabled' : ''; ?>
                                class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 rounded-lg font-medium <?php echo $flights_page <= 1 ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                                Previous
                            </button>
                            <span class="text-sm text-gray-600">
                                Page <?php echo $flights_page; ?> of <?php echo $total_flights_pages; ?>
                            </span>
                            <button type="button"
                                onclick="window.location.href='<?php echo buildPaginationUrl($baseParams, 'flights_page', $flights_page + 1); ?>'"
                                <?php echo $flights_page >= $total_flights_pages ? 'disabled' : ''; ?>
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium <?php echo $flights_page >= $total_flights_pages ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                                Next
                            </button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($trip_type === 'round-trip'): ?>
                        <div class="mt-6 pt-6 border-t border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-700 mb-4">
                                Return Flights <?php echo $trip_type === 'round-trip' ? '<span class="text-red-600 text-sm">(Required)</span>' : ''; ?>
                            </h3>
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
                            <div class="mb-4 flex justify-between items-center">
                                <p class="text-sm text-gray-600">
                                    Showing <?php echo count($paginated_return_flights); ?> of <?php echo $total_return_flights; ?> return flights
                                    (Page <?php echo $return_flights_page; ?> of <?php echo $total_return_flights_pages; ?>)
                                </p>
                            </div>
                            <div class="space-y-4">
                                <?php foreach ($paginated_return_flights as $flight): 
                                    // Calculate duration
                                    if (isset($flight['arrival_date']) && $flight['arrival_date']) {
                                        $departure = new DateTime($flight['departure_date']);
                                        $arrival = new DateTime($flight['arrival_date']);
                                        $diff = $departure->diff($arrival);
                                        $hours = $diff->h + ($diff->days * 24);
                                        $minutes = $diff->i;
                                        $arrival_time = date('H:i', strtotime($flight['arrival_date']));
                                        $arrival_date_display = date('M d, Y', strtotime($flight['arrival_date']));
                                    } else {
                                        $hours = 1;
                                        $minutes = 0;
                                        $arrival_time = date('H:i', strtotime($flight['departure_date'] . ' +1 hour'));
                                        $arrival_date_display = date('M d, Y', strtotime($flight['departure_date'] . ' +1 hour'));
                                    }
                                    $stops = $flight['stops'] ?? 0;
                                    $price = (float)($flight['price'] ?? 0) * 1.12; // Base fare + 12% tax per person
                                ?>
                                    <div class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50 return-flight-option cursor-pointer"
                                         data-flight-id="<?php echo $flight['flight_id']; ?>"
                                         onclick="selectReturnFlight(<?php echo $flight['flight_id']; ?>)">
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
                                                         class="w-12 h-12 object-contain">
                                                <?php else: ?>
                                                    <span class="text-2xl">✈️</span>
                                                <?php endif; ?>
                                                <div>
                                                    <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></h3>
                                                    <p class="text-sm text-gray-600">Flight ID: <?php echo $flight['flight_id']; ?></p>
                                                </div>
                                            </div>
                                                    <button onclick="event.stopPropagation(); toggleReturnFlightDetails(<?php echo $flight['flight_id']; ?>)" 
                                                            class="flex items-center text-gray-600 hover:text-indigo-600 transition"
                                                            type="button">
                                                        <span class="text-sm font-medium mr-2">Details</span>
                                                        <svg id="return-arrow-<?php echo $flight['flight_id']; ?>" class="w-5 h-5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                                
                                                <div class="grid grid-cols-3 gap-4 mb-4">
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
                                                <div id="return-details-<?php echo $flight['flight_id']; ?>" class="hidden mt-4 pt-4 border-t border-gray-200">
                                                    <?php if ($stops > 0): ?>
                                                        <div class="space-y-4">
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
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="space-y-4">
                                                            <div class="flex items-start space-x-4">
                                                                <div class="flex-1">
                                                                    <div class="flex items-center space-x-2 mb-2">
                                                                        <span class="text-2xl">✈️</span>
                                                                        <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></span>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['departure_date'])); ?></p>
                                                                        <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['departure_date'])); ?></p>
                                                                        <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['origin']); ?></p>
                                                                    </div>
                                                                    <div class="flex items-center space-x-2 my-3">
                                                                        <div class="flex-1 border-t-2 border-gray-300"></div>
                                                                        <div class="text-center">
                                                                            <p class="text-sm font-medium text-gray-700"><?php echo $hours . 'h ' . str_pad($minutes, 2, '0', STR_PAD_LEFT) . 'm'; ?></p>
                                                                            <p class="text-xs text-gray-500">Non-stop</p>
                                                                        </div>
                                                                        <div class="flex-1 border-t-2 border-gray-300"></div>
                                                                    </div>
                                                                    <div>
                                                                        <p class="text-lg font-semibold text-gray-800"><?php echo date('g:i A', strtotime($flight['arrival_date'])); ?></p>
                                                                        <p class="text-sm text-gray-600"><?php echo date('d M', strtotime($flight['arrival_date'])); ?></p>
                                                                        <p class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                                                    </div>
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
                                                <button type="button" id="return-flight-btn-<?php echo $flight['flight_id']; ?>" onclick="event.stopPropagation(); selectReturnFlight(<?php echo $flight['flight_id']; ?>)" 
                                                        class="return-flight-select-btn bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-medium inline-flex items-center gap-2">
                                                    Select Return
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Return Flights Pagination -->
                            <?php if ($total_return_flights_pages > 1): ?>
                                <div class="mt-6 flex justify-between items-center">
                                    <button type="button"
                                        onclick="window.location.href='<?php echo buildPaginationUrl($baseParams, 'return_flights_page', $return_flights_page - 1); ?>'"
                                        <?php echo $return_flights_page <= 1 ? 'disabled' : ''; ?>
                                        class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 rounded-lg font-medium <?php echo $return_flights_page <= 1 ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                                        Previous
                                    </button>
                                    <span class="text-sm text-gray-600">
                                        Page <?php echo $return_flights_page; ?> of <?php echo $total_return_flights_pages; ?>
                                    </span>
                                    <button type="button"
                                        onclick="window.location.href='<?php echo buildPaginationUrl($baseParams, 'return_flights_page', $return_flights_page + 1); ?>'"
                                        <?php echo $return_flights_page >= $total_return_flights_pages ? 'disabled' : ''; ?>
                                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium <?php echo $return_flights_page >= $total_return_flights_pages ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                                        Next
                                    </button>
                                </div>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Hotel Selection: list on page; Check Availability goes to room selection page (like hotel), then back here -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                    <span class="text-2xl mr-2">🏨</span>
                    Select Hotel
                </h2>
                
                <?php if ($selected_hotel_for_display): ?>
                    <div class="border-2 border-indigo-200 rounded-lg p-4 bg-indigo-50/50 mb-4">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-indigo-800 mb-1">Selected hotel</p>
                                <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($selected_hotel_for_display['hotel_name']); ?></h3>
                                <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($selected_hotel_room_type_return); ?> — ₱<?php echo number_format($selected_hotel_room_price_return, 2); ?> per night</p>
                                <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($selected_hotel_for_display['location'] ?? ''); ?></p>
                            </div>
                            <?php $change_hotel_url = 'package_results.php?' . $hotel_results_return_params; ?>
                            <a href="<?php echo htmlspecialchars($change_hotel_url); ?>" class="inline-flex items-center gap-2 px-4 py-2 border border-indigo-600 text-indigo-600 hover:bg-indigo-50 rounded-lg font-medium transition">Change hotel</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (empty($hotels)): ?>
                    <p class="text-gray-500 py-4">No hotels found. Please adjust your search criteria.</p>
                <?php else: ?>
                    <div class="mb-4 flex justify-between items-center">
                        <p class="text-sm text-gray-600">
                            Showing <?php echo count($paginated_hotels); ?> of <?php echo $total_hotels; ?> hotels
                            (Page <?php echo $hotels_page; ?> of <?php echo $total_hotels_pages; ?>)
                        </p>
                    </div>
                    <div class="space-y-4">
                        <?php foreach ($paginated_hotels as $hotel): 
                            $nights = ($check_in && $check_out) ? max(1, (int)((strtotime($check_out) - strtotime($check_in)) / 86400)) : 1;
                            $total_price = $hotel['price'] * $nights * $rooms;
                            $price_per_person = $total_price / max(1, $adults);
                            $image_path = __DIR__ . '/../storage/hotels/hotel_' . $hotel['hotel_id'] . '.jpg';
                            $image_url = file_exists($image_path) ? '../storage/hotels/hotel_' . $hotel['hotel_id'] . '.jpg' : 'https://via.placeholder.com/300x200/E5E7EB/9CA3AF?text=' . urlencode(substr($hotel['hotel_name'], 0, 20));
                            $distance = rand(200, 2000) . 'm from ' . htmlspecialchars($hotel['location']) . ' on foot (approx. ' . rand(5, 20) . ' mins)';
                            $room_selection_base = 'hotel_room_selection.php?hotel_id=' . $hotel['hotel_id'] . '&check_in=' . urlencode($check_in) . '&check_out=' . urlencode($check_out) . '&rooms=' . $rooms . '&adults=' . $adults . '&children=' . $children_param . '&stay_type=overnight&return_to=package_results';
                            $room_selection_url = $room_selection_base . '&return_params=' . urlencode($hotel_results_return_params);
                        ?>
                            <div class="border border-gray-200 rounded-lg overflow-hidden hover:shadow-lg transition-shadow">
                                <div class="flex">
                                    <div class="w-48 h-48 flex-shrink-0">
                                        <img src="<?php echo htmlspecialchars($image_url); ?>" alt="<?php echo htmlspecialchars($hotel['hotel_name']); ?>" class="w-full h-full object-cover">
                                    </div>
                                    <div class="flex-1 p-4 flex flex-col justify-between">
                                        <div>
                                            <div class="mb-2">
                                                <h3 class="text-lg font-bold text-gray-800 mb-1"><?php echo htmlspecialchars($hotel['hotel_name']); ?></h3>
                                                <p class="text-sm text-gray-600"><?php echo $distance; ?></p>
                                                <?php $maps_url = hotel_google_maps_url($hotel); if ($maps_url): ?>
                                                    <a href="<?php echo htmlspecialchars($maps_url); ?>" target="_blank" rel="noopener" class="text-blue-600 hover:underline text-xs">📍 View on Google Maps</a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="w-48 flex-shrink-0 p-4 flex flex-col justify-between items-end border-l border-gray-200">
                                        <div class="text-right mb-4">
                                            <p class="text-lg font-bold text-gray-800 mb-1">₱ <?php echo number_format($hotel['price'], 2); ?> <span class="text-sm font-normal text-gray-600">per day</span></p>
                                            <p class="text-2xl font-bold text-blue-600 mb-1">₱ <?php echo number_format($price_per_person, 2); ?></p>
                                            <p class="text-xs text-gray-600 mb-1">Package per person</p>
                                            <p class="text-xs text-gray-500">Incl. taxes & fees</p>
                                        </div>
                                        <a href="#" class="package-check-availability w-full text-center bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded font-medium transition inline-flex items-center justify-center gap-2" data-room-selection-base="<?php echo htmlspecialchars($room_selection_base); ?>" data-base-return-params="<?php echo htmlspecialchars($hotel_results_return_params); ?>">Check Availability</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($total_hotels_pages > 1): ?>
                        <div class="mt-6 flex justify-between items-center">
                            <button type="button" onclick="window.location.href='<?php echo buildPaginationUrl($baseParams, 'hotels_page', $hotels_page - 1); ?>'" <?php echo $hotels_page <= 1 ? 'disabled' : ''; ?> class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 rounded-lg font-medium <?php echo $hotels_page <= 1 ? 'opacity-50 cursor-not-allowed' : ''; ?>">Previous</button>
                            <span class="text-sm text-gray-600">Page <?php echo $hotels_page; ?> of <?php echo $total_hotels_pages; ?></span>
                            <button type="button" onclick="window.location.href='<?php echo buildPaginationUrl($baseParams, 'hotels_page', $hotels_page + 1); ?>'" <?php echo $hotels_page >= $total_hotels_pages ? 'disabled' : ''; ?> class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium <?php echo $hotels_page >= $total_hotels_pages ? 'opacity-50 cursor-not-allowed' : ''; ?>">Next</button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Car Selection -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                    <span class="text-2xl mr-2">🚗</span>
                    Select Car
                </h2>
                
                <?php if ($selected_car_for_display): 
                    $brand_model_sel = trim(($selected_car_for_display['brand'] ?? '') . ' ' . ($selected_car_for_display['model'] ?? '')) ?: ($selected_car_for_display['model'] ?? '—');
                ?>
                    <div class="border-2 border-indigo-200 rounded-lg p-4 bg-indigo-50/50 mb-4">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-indigo-800 mb-1">Selected car</p>
                                <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($brand_model_sel); ?></h3>
                                <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($selected_car_for_display['type'] ?? '—'); ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($selected_car_for_display['location'] ?? ''); ?></p>
                            </div>
                            <?php $change_car_url = 'package_results.php?' . $car_selection_return_params; ?>
                            <a href="<?php echo htmlspecialchars($change_car_url); ?>" class="inline-flex items-center gap-2 px-4 py-2 border border-indigo-600 text-indigo-600 hover:bg-indigo-50 rounded-lg font-medium transition">Change car</a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (empty($cars)): ?>
                    <p class="text-gray-500 py-4">No cars available.</p>
                <?php else: ?>
                    <div class="mb-4 flex justify-between items-center">
                        <p class="text-sm text-gray-600">
                            Showing <?php echo count($paginated_cars); ?> of <?php echo $total_cars; ?> cars
                            (Page <?php echo $cars_page; ?> of <?php echo $total_cars_pages; ?>)
                        </p>
                    </div>
                    <p class="text-sm text-gray-600 mb-4">View full details (like standalone car) before selecting. You’ll return here after choosing a car.</p>
                    <div class="space-y-4">
                        <?php foreach ($paginated_cars as $car): 
                            $total_car_price = $car['price_per_day'] * $rental_days;
                            $taxes_fees_car = $total_car_price * 0.12;
                            $grand_total_car = $total_car_price + $taxes_fees_car;
                            $brand_model = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? ''));
                            $brand_model = $brand_model ?: ($car['model'] ?? '—');
                            $car_image_path = __DIR__ . '/../storage/cars/car_' . $car['car_id'] . '.jpg';
                            $car_image_url = file_exists($car_image_path) ? '../storage/cars/car_' . $car['car_id'] . '.jpg' : null;
                            $car_detail_base = 'car_selection.php?car_id=' . $car['car_id'] . '&pickup_date=' . urlencode($pickup_date) . '&dropoff_date=' . urlencode($dropoff_date) . '&pickup_time=' . urlencode($pickup_time) . '&dropoff_time=' . urlencode($dropoff_time) . '&pickup_location=' . urlencode($pickup_location) . '&rental_days=' . $rental_days . '&return_to=package_results';
                            $car_detail_url = $car_detail_base . '&return_params=' . urlencode($car_selection_return_params);
                        ?>
                            <div class="border border-gray-200 rounded-lg overflow-hidden hover:shadow-lg transition-shadow bg-white">
                                <div class="flex flex-col md:flex-row">
                                    <!-- Car Image (same as car_results) -->
                                    <div class="md:w-1/3 h-48 md:h-40 min-h-[160px] relative overflow-hidden flex-shrink-0">
                                        <?php if ($car_image_url): ?>
                                            <img src="<?php echo htmlspecialchars($car_image_url); ?>" 
                                                 alt="<?php echo htmlspecialchars($brand_model); ?>"
                                                 class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <div class="w-full h-full bg-gradient-to-br from-blue-100 to-indigo-100 flex items-center justify-center">
                                                <span class="text-6xl">🚗</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <!-- Car Details (full like car_results) -->
                                    <div class="md:w-2/3 p-6 flex flex-col justify-between">
                                        <div>
                                            <h3 class="text-xl font-bold text-gray-800 mb-1">
                                                <?php echo htmlspecialchars($brand_model); ?>
                                            </h3>
                                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                                <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm font-semibold">
                                                    <?php echo htmlspecialchars($car['type'] ?? '—'); ?>
                                                </span>
                                                <?php if (!empty($car['location'])): ?>
                                                    <span class="text-xs text-gray-600">📍 <?php echo htmlspecialchars($car['location']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <!-- Features (full list like car_results) -->
                                            <div class="mb-3">
                                                <div class="flex flex-wrap gap-2 text-sm text-gray-600">
                                                    <?php if (!empty($car['transmission'])): ?>
                                                        <span>✅ <?php echo htmlspecialchars($car['transmission']); ?></span>
                                                    <?php else: ?>
                                                        <span>✅ Automatic</span>
                                                    <?php endif; ?>
                                                    <span>✅ Air Conditioning</span>
                                                    <?php if (!empty($car['seating_capacity'])): ?>
                                                        <span>✅ <?php echo htmlspecialchars($car['seating_capacity']); ?> Seats</span>
                                                    <?php else: ?>
                                                        <span>✅ 5 Seats</span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($car['fuel_type'])): ?>
                                                        <span>✅ <?php echo htmlspecialchars($car['fuel_type']); ?></span>
                                                    <?php endif; ?>
                                                    <?php if (($car['with_driver'] ?? 'No') === 'Yes'): ?>
                                                        <span>✅ With Driver</span>
                                                    <?php endif; ?>
                                                    <span>✅ Unlimited Mileage</span>
                                                </div>
                                                <?php if ($pickup_location): ?>
                                                    <div class="mt-2 text-xs text-gray-500">
                                                        📍 Pickup: <?php echo htmlspecialchars($pickup_location); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <!-- Pickup / Drop-off -->
                                            <div class="grid grid-cols-2 gap-4 text-sm">
                                                <div>
                                                    <p class="text-gray-500 mb-1">Pickup</p>
                                                    <p class="font-semibold text-gray-800"><?php echo $pickup_date ? date('M d, Y', strtotime($pickup_date)) . ' ' . date('g:i A', strtotime($pickup_time)) : 'Not specified'; ?></p>
                                                    <p class="text-gray-600"><?php echo htmlspecialchars($pickup_location ?: $car['location'] ?? '—'); ?></p>
                                                </div>
                                                <div>
                                                    <p class="text-gray-500 mb-1">Drop-off</p>
                                                    <p class="font-semibold text-gray-800"><?php echo $dropoff_date ? date('M d, Y', strtotime($dropoff_date)) . ' ' . date('g:i A', strtotime($dropoff_time)) : 'Not specified'; ?></p>
                                                    <p class="text-gray-600"><?php echo $rental_days; ?> day<?php echo $rental_days > 1 ? 's' : ''; ?></p>
                                                </div>
                                            </div>
                                            <?php if (!empty($car['address'])): ?>
                                                <p class="text-xs text-gray-500 mt-2"><?php echo htmlspecialchars($car['address']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <!-- Price and View details (goes to car_selection like standalone car) -->
                                        <div class="flex items-end justify-between mt-4 pt-4 border-t border-gray-200">
                                            <div>
                                                <p class="text-sm text-gray-600">Price for <?php echo $rental_days; ?> day<?php echo $rental_days != 1 ? 's' : ''; ?></p>
                                                <p class="text-2xl font-bold text-indigo-600">₱<?php echo number_format($grand_total_car, 0); ?></p>
                                                <p class="text-xs text-gray-500 mt-1">₱<?php echo number_format($car['price_per_day'], 0); ?> per day</p>
                                            </div>
                                            <a href="#" class="package-car-view-details car-select-btn bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold inline-flex items-center gap-2" data-car-detail-base="<?php echo htmlspecialchars($car_detail_base); ?>" data-car-return-params="<?php echo htmlspecialchars($car_selection_return_params); ?>">
                                                View details
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Car Pagination -->
                    <?php if ($total_cars_pages > 1): ?>
                        <div class="mt-6 flex justify-between items-center">
                            <button type="button"
                                onclick="window.location.href='<?php echo buildPaginationUrl($baseParams, 'cars_page', $cars_page - 1); ?>'"
                                <?php echo $cars_page <= 1 ? 'disabled' : ''; ?>
                                class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-700 rounded-lg font-medium <?php echo $cars_page <= 1 ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                                Previous
                            </button>
                            <span class="text-sm text-gray-600">
                                Page <?php echo $cars_page; ?> of <?php echo $total_cars_pages; ?>
                            </span>
                            <button type="button"
                                onclick="window.location.href='<?php echo buildPaginationUrl($baseParams, 'cars_page', $cars_page + 1); ?>'"
                                <?php echo $cars_page >= $total_cars_pages ? 'disabled' : ''; ?>
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium <?php echo $cars_page >= $total_cars_pages ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                                Next
                            </button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Continue Button -->
        <div class="mt-8 bg-white rounded-lg shadow-md p-6">
            <button type="submit" id="continueBtn" disabled
                    class="w-full bg-gray-400 text-white px-6 py-4 rounded-lg font-semibold text-lg cursor-not-allowed">
                Please select Flight, Hotel, and Car to continue
            </button>
        </div>
    </form>

    <div class="mt-6">
        <a href="package.php" class="inline-block bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg transition">
            ← Back to Search
        </a>
    </div>
</div>

<script>
// Edit search toggle
document.getElementById('editSearchToggle')?.addEventListener('click', function() {
    document.getElementById('editSearchPanel').classList.toggle('hidden');
});

// Guests & Rooms dropdown (Package Edit Search)
function toggleGuestRoomSelectorPkgEdit() {
    const el = document.getElementById('guest_room_selector_pkg_edit');
    if (el) el.classList.toggle('hidden');
}
function closeGuestRoomSelectorPkgEdit() {
    const el = document.getElementById('guest_room_selector_pkg_edit');
    if (el) { el.classList.add('hidden'); updateGuestRoomDisplayPkgEdit(); }
}
function adjustRoomsPkgEdit(change) {
    const rc = document.getElementById('room_count_pkg_edit'), ri = document.getElementById('rooms_input_pkg_edit');
    if (rc && ri) { const v = Math.max(1, parseInt(rc.textContent) + change); rc.textContent = v; ri.value = v; updateGuestRoomSummaryPkgEdit(); }
}
function adjustAdultsPkgEdit(change) {
    const ac = document.getElementById('adult_count_pkg_edit'), ai = document.getElementById('adults_input_pkg_edit');
    if (ac && ai) { const v = Math.max(1, parseInt(ac.textContent) + change); ac.textContent = v; ai.value = v; updateGuestRoomSummaryPkgEdit(); }
}
function adjustChildrenPkgEdit(change) {
    const cc = document.getElementById('children_count_pkg_edit'), ci = document.getElementById('children_input_pkg_edit');
    if (cc && ci) { const v = Math.max(0, parseInt(cc.textContent) + change); cc.textContent = v; ci.value = v; updateGuestRoomSummaryPkgEdit(); }
}
function updateGuestRoomDisplayPkgEdit() {
    const rooms = parseInt(document.getElementById('rooms_input_pkg_edit')?.value || 1);
    const adults = parseInt(document.getElementById('adults_input_pkg_edit')?.value || 1);
    const children = parseInt(document.getElementById('children_input_pkg_edit')?.value || 0);
    const display = document.getElementById('guest_room_display_pkg_edit');
    if (display) {
        let t = adults + ' adult' + (adults !== 1 ? 's' : '') + ', ' + rooms + ' room' + (rooms !== 1 ? 's' : '');
        if (children > 0) t += ', ' + children + ' child' + (children !== 1 ? 'ren' : '');
        display.textContent = t;
    }
    updateGuestRoomSummaryPkgEdit();
}
function updateGuestRoomSummaryPkgEdit() {
    const rooms = parseInt(document.getElementById('rooms_input_pkg_edit')?.value || 1);
    const adults = parseInt(document.getElementById('adults_input_pkg_edit')?.value || 1);
    const summary = document.getElementById('guest_room_summary_pkg_edit');
    if (summary) {
        summary.innerHTML = '<div class="font-bold text-gray-800 text-base">' + adults + ' adult' + (adults !== 1 ? 's' : '') + '</div><div class="text-sm text-gray-600 font-normal">' + rooms + ' room' + (rooms !== 1 ? 's' : '') + '</div>';
    }
}
document.addEventListener('click', function(e) {
    const sel = document.getElementById('guest_room_selector_pkg_edit');
    const btn = e.target.closest('[onclick="toggleGuestRoomSelectorPkgEdit()"]');
    if (sel && !sel.contains(e.target) && !btn && !sel.classList.contains('hidden')) { sel.classList.add('hidden'); updateGuestRoomDisplayPkgEdit(); }
});
// Edit search trip type - show/hide return date
document.getElementById('edit_trip_type')?.addEventListener('change', function() {
    const wrap = document.getElementById('edit_return_date_wrap');
    const retInput = wrap?.querySelector('input[name="flight_date_to"]');
    if (this.value === 'round-trip') {
        wrap.style.display = 'block';
        if (retInput) { retInput.disabled = false; retInput.required = true; }
    } else {
        wrap.style.display = 'none';
        if (retInput) { retInput.disabled = true; retInput.required = false; retInput.value = ''; }
    }
});
// Autocomplete for edit search
(function() {
    const flightLocs = <?php echo json_encode(array_values($flight_locations)); ?>;
    const hotelCarLocs = <?php echo json_encode(array_values($hotel_car_locations)); ?>;
    function setupEditAc(inpSel, sugId, list) {
        const inp = document.querySelector(inpSel);
        const sug = document.getElementById(sugId);
        if (!inp || !sug) return;
        inp.addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            if (!q) { sug.classList.add('hidden'); return; }
            const m = list.filter(l => l.toLowerCase().includes(q)).slice(0, 8);
            sug.innerHTML = m.map(l => '<div class="px-4 py-2 hover:bg-indigo-50 cursor-pointer text-sm" data-val="' + l.replace(/"/g,'&quot;') + '">' + l + '</div>');
            sug.classList.toggle('hidden', !m.length);
            sug.querySelectorAll('div').forEach(d => d.addEventListener('click', () => { inp.value = d.dataset.val; sug.classList.add('hidden'); }));
        });
        document.addEventListener('click', e => { if (!inp.contains(e.target) && !sug.contains(e.target)) sug.classList.add('hidden'); });
    }
    setupEditAc('.edit-flight-origin', 'edit_flight_origin_suggestions', flightLocs);
    setupEditAc('.edit-flight-destination', 'edit_flight_destination_suggestions', flightLocs);
    setupEditAc('.edit-hotel-location', 'edit_hotel_location_suggestions', hotelCarLocs);
    setupEditAc('.edit-pickup-location', 'edit_pickup_location_suggestions', hotelCarLocs);

    window.validateEditPackageFlightSearch = function() {
        // Update total infant_qty before form submission
        const lapQty = parseInt(document.getElementById('edit_infant_lap_qty')?.value) || 0;
        const seatQty = parseInt(document.getElementById('edit_infant_seat_qty')?.value) || 0;
        const infantQtyInput = document.getElementById('edit_infant_qty');
        if (infantQtyInput) {
            infantQtyInput.value = lapQty + seatQty;
        }
        
        const origin = document.querySelector('.edit-flight-origin');
        const dest = document.querySelector('.edit-flight-destination');
        if (!origin || !dest) return true;
        const o = origin.value.trim();
        const d = dest.value.trim();
        const validList = flightLocs.map(l => l.toLowerCase());
        if (o && !validList.includes(o.toLowerCase())) {
            alert('Please select an airport from the list with code. Type e.g. "manila" or "MNL" and choose "Manila (MNL)" from the dropdown.');
            origin.focus();
            return false;
        }
        if (d && !validList.includes(d.toLowerCase())) {
            alert('Please select a destination from the list with code. Type e.g. "cebu" or "CEB" and choose "Cebu (CEB)" from the dropdown.');
            dest.focus();
            return false;
        }
        return true;
    };
})();

// Edit search passenger modal functions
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

// Sync infant lap/seat from edit modal to checkout form (so Continue sends correct values)
function syncInfantQtyToCheckoutForm() {
    const formLap = document.getElementById('form_infant_lap_qty');
    const formSeat = document.getElementById('form_infant_seat_qty');
    const editLap = document.getElementById('edit_infant_lap_qty');
    const editSeat = document.getElementById('edit_infant_seat_qty');
    if (formLap && editLap) formLap.value = editLap.value || '0';
    if (formSeat && editSeat) formSeat.value = editSeat.value || '0';
    const lap = parseInt(formLap?.value || editLap?.value || '0') || 0;
    const seat = parseInt(formSeat?.value || editSeat?.value || '0') || 0;
    const formInfantQty = document.querySelector('#packageForm input[name="infant_qty"]');
    if (formInfantQty) formInfantQty.value = lap + seat;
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
    
    syncInfantQtyToCheckoutForm();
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
        
        syncInfantQtyToCheckoutForm();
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
    const lapQty = parseInt(document.getElementById('edit_infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('edit_infant_seat_qty')?.value) || 0;
    const infants = lapQty + seatQty;
    const travelClass = document.getElementById('edit_form_travel_class')?.value || 'Economy';
    
    // Update hidden infant_qty input
    const infantQtyInput = document.getElementById('edit_infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = infants;
    }
    
    const total = adults + children + infants;
    const summary = total + ' Passenger' + (total > 1 ? 's' : '') + ', ' + travelClass;
    
    const summaryElement = document.getElementById('edit_passenger_summary');
    if (summaryElement) {
        summaryElement.textContent = summary;
    }
}

// Initialize edit form on page load
document.addEventListener('DOMContentLoaded', function() {
    // Update total infant_qty from lap + seat
    const lapQty = parseInt(document.getElementById('edit_infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('edit_infant_seat_qty')?.value) || 0;
    const infantQtyInput = document.getElementById('edit_infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = lapQty + seatQty;
    }
    
    // Close edit passenger modal when clicking outside
    document.addEventListener('click', function(event) {
        const modal = document.getElementById('edit_passenger_modal');
        const button = event.target.closest('[onclick="toggleEditPassengerModal()"]');
        if (modal && !modal.contains(event.target) && !button) {
            modal.classList.add('hidden');
        }
    });
});

let selectedFlightId = null;
let selectedReturnFlightId = null;
let selectedHotelId = null;
let selectedHotelRoomType = null;
let selectedHotelRoomPrice = null;
let selectedCarId = null;

// Pre-fill selections when returning from hotel/car selection (preserve flight, hotel, car)
(function initFromReturn() {
    const sf = document.getElementById('selected_flight_id');
    const sr = document.getElementById('selected_return_flight_id');
    if (sf && sf.value) selectedFlightId = parseInt(sf.value, 10);
    if (sr && sr.value) selectedReturnFlightId = parseInt(sr.value, 10);
    const hid = document.getElementById('selected_hotel_id');
    if (hid && hid.value) {
        selectedHotelId = parseInt(hid.value, 10);
        const rt = document.getElementById('selected_hotel_room_type');
        selectedHotelRoomType = rt ? rt.value : null;
        const hp = document.getElementById('selected_hotel_room_price');
        selectedHotelRoomPrice = (hp && hp.value !== '') ? parseFloat(hp.value) : null;
    }
    const cid = document.getElementById('selected_car_id');
    if (cid && cid.value) {
        selectedCarId = parseInt(cid.value, 10);
    }
})();
document.addEventListener('DOMContentLoaded', function() {
    // Restore roundtrip flight UI when returning from hotel/car (outbound + return flight cards and "Selected" state)
    if (selectedFlightId) selectFlight(selectedFlightId);
    if (selectedReturnFlightId) selectReturnFlight(selectedReturnFlightId);
    checkContinueButton();
    // Sync infant lap/seat from edit modal to checkout form right before submit (so Continue sends correct values)
    const packageFormEl = document.getElementById('packageForm');
    if (packageFormEl) {
        packageFormEl.addEventListener('submit', function() {
            syncInfantQtyToCheckoutForm();
        });
    }
    // Hotel "Check Availability": append current selections to return_params so they are preserved when coming back
    document.querySelectorAll('.package-check-availability').forEach(function(a) {
        a.addEventListener('click', function(e) {
            e.preventDefault();
            var base = this.getAttribute('data-room-selection-base');
            var baseReturn = this.getAttribute('data-base-return-params') || '';
            ['selected_flight_id', 'selected_return_flight_id', 'selected_hotel_id', 'selected_hotel_room_type', 'selected_hotel_room_price', 'selected_car_id'].forEach(function(key) {
                var el = document.getElementById(key);
                if (el && el.value) baseReturn += (baseReturn ? '&' : '') + key + '=' + encodeURIComponent(el.value);
            });
            window.location.href = base + (baseReturn ? '&return_params=' + encodeURIComponent(baseReturn) : '');
        });
    });
    // Car "View details": append current selections to return_params so they are preserved when coming back
    document.querySelectorAll('.package-car-view-details').forEach(function(a) {
        a.addEventListener('click', function(e) {
            e.preventDefault();
            var base = this.getAttribute('data-car-detail-base');
            var baseReturn = this.getAttribute('data-car-return-params') || '';
            ['selected_flight_id', 'selected_return_flight_id', 'selected_hotel_id', 'selected_hotel_room_type', 'selected_hotel_room_price', 'selected_car_id'].forEach(function(key) {
                var el = document.getElementById(key);
                if (el && el.value) baseReturn += (baseReturn ? '&' : '') + key + '=' + encodeURIComponent(el.value);
            });
            window.location.href = base + (baseReturn ? '&return_params=' + encodeURIComponent(baseReturn) : '');
        });
    });
});

function toggleFlightDetails(flightId) {
    const details = document.getElementById('details-' + flightId);
    const arrow = document.getElementById('arrow-' + flightId);
    
    if (details.classList.contains('hidden')) {
        details.classList.remove('hidden');
        arrow.classList.add('rotate-180');
    } else {
        details.classList.add('hidden');
        arrow.classList.remove('rotate-180');
    }
}

function toggleReturnFlightDetails(flightId) {
    const details = document.getElementById('return-details-' + flightId);
    const arrow = document.getElementById('return-arrow-' + flightId);
    
    if (details.classList.contains('hidden')) {
        details.classList.remove('hidden');
        arrow.classList.add('rotate-180');
    } else {
        details.classList.add('hidden');
        arrow.classList.remove('rotate-180');
    }
}

function toggleHotelDetails(hotelId) {
    const details = document.getElementById('hotel-details-' + hotelId);
    const arrow = document.getElementById('hotel-arrow-' + hotelId);
    
    if (details.classList.contains('hidden')) {
        details.classList.remove('hidden');
        arrow.classList.add('rotate-180');
    } else {
        details.classList.add('hidden');
        arrow.classList.remove('rotate-180');
    }
}

function toggleCarDetails(carId) {
    const details = document.getElementById('car-details-' + carId);
    const arrow = document.getElementById('car-arrow-' + carId);
    
    if (details.classList.contains('hidden')) {
        details.classList.remove('hidden');
        arrow.classList.add('rotate-180');
    } else {
        details.classList.add('hidden');
        arrow.classList.remove('rotate-180');
    }
}

function selectFlight(flightId) {
    selectedFlightId = flightId;
    document.getElementById('selected_flight_id').value = flightId;
    
    // Update card UI
    document.querySelectorAll('.flight-option').forEach(opt => {
        opt.classList.remove('border-indigo-600', 'bg-indigo-50');
    });
    const selected = document.querySelector(`.flight-option[data-flight-id="${flightId}"]`);
    if (selected) {
        selected.classList.add('border-indigo-600', 'bg-indigo-50');
    }
    
    // Update Select buttons
    document.querySelectorAll('.flight-select-btn').forEach(btn => {
        btn.innerHTML = 'Select';
        btn.classList.remove('bg-green-600', 'hover:bg-green-700', 'ring-2', 'ring-green-300');
        btn.classList.add('bg-indigo-600', 'hover:bg-indigo-700');
    });
    const selBtn = document.getElementById('flight-btn-' + flightId);
    if (selBtn) {
        selBtn.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg> Selected';
        selBtn.classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
        selBtn.classList.add('bg-green-600', 'hover:bg-green-700', 'ring-2', 'ring-green-300');
    }
    
    checkContinueButton();
}

function selectReturnFlight(flightId) {
    selectedReturnFlightId = flightId;
    document.getElementById('selected_return_flight_id').value = flightId;
    
    // Update card UI
    document.querySelectorAll('.return-flight-option').forEach(opt => {
        opt.classList.remove('border-indigo-600', 'bg-indigo-50');
    });
    const selected = document.querySelector(`.return-flight-option[data-flight-id="${flightId}"]`);
    if (selected) {
        selected.classList.add('border-indigo-600', 'bg-indigo-50');
    }
    
    // Update Select Return buttons
    document.querySelectorAll('.return-flight-select-btn').forEach(btn => {
        btn.innerHTML = 'Select Return';
        btn.classList.remove('bg-green-600', 'hover:bg-green-700', 'ring-2', 'ring-green-300');
        btn.classList.add('bg-indigo-600', 'hover:bg-indigo-700');
    });
    const selBtn = document.getElementById('return-flight-btn-' + flightId);
    if (selBtn) {
        selBtn.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg> Selected';
        selBtn.classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
        selBtn.classList.add('bg-green-600', 'hover:bg-green-700', 'ring-2', 'ring-green-300');
    }
    
    checkContinueButton();
}

function showRoomSelection(hotelId) {
    const roomSelection = document.getElementById('room-selection-' + hotelId);
    if (roomSelection) {
        roomSelection.classList.toggle('hidden');
    }
}

function selectRoomType(hotelId, roomType, multiplier) {
    // Update the displayed room type
    const roomTypeDisplay = document.querySelector(`#hotel-${hotelId} .room-type-display`);
    if (roomTypeDisplay) {
        roomTypeDisplay.textContent = roomType;
    }
    // Hide room selection dropdown
    const roomSelection = document.getElementById('room-selection-' + hotelId);
    if (roomSelection) {
        roomSelection.classList.add('hidden');
    }
    
    // Update price based on room type
    const hotelCard = document.querySelector(`.hotel-option[data-hotel-id="${hotelId}"]`);
    if (hotelCard) {
        const basePrice = parseFloat(hotelCard.dataset.basePrice) || 0;
        const nights = parseInt(hotelCard.dataset.nights) || 1;
        const rooms = parseInt(hotelCard.dataset.rooms) || 1;
        const adults = parseInt(hotelCard.dataset.adults) || 1;
        
        // Calculate new price
        const roomPrice = basePrice * multiplier;
        const totalPrice = roomPrice * nights * rooms;
        const pricePerPerson = totalPrice / adults;
        
        // Update per day price display
        const perDayElement = document.querySelector(`#hotel-${hotelId}`).closest('.hotel-option').querySelector('.per-day-price');
        if (perDayElement) {
            perDayElement.innerHTML = '₱ ' + roomPrice.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' <span class="text-sm font-normal text-gray-600">per day</span>';
        }
        
        // Update per person price display
        const priceElement = document.getElementById('price-' + hotelId);
        if (priceElement) {
            priceElement.textContent = '₱ ' + pricePerPerson.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
        
        // If a room is already selected, update the selection
        if (selectedHotelId == hotelId && selectedHotelRoomType) {
            selectedHotelRoomType = roomType;
            selectedHotelRoomPrice = roomPrice;
            document.getElementById('selected_hotel_room_type').value = roomType;
            document.getElementById('selected_hotel_room_price').value = roomPrice;
        }
        
        // Update room prices in availability section
        const roomCards = document.querySelectorAll(`#rooms-${hotelId} .room-card`);
        roomCards.forEach(card => {
            const cardMultiplier = parseFloat(card.dataset.multiplier) || 1;
            const cardRoomPrice = basePrice * cardMultiplier;
            const cardTotal = cardRoomPrice * nights * rooms;
            const cardPriceElement = card.querySelector('.room-price');
            if (cardPriceElement) {
                cardPriceElement.textContent = '₱ ' + cardTotal.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            }
        });
    }
}

function checkHotelAvailability(hotelId) {
    const roomsSection = document.getElementById('rooms-' + hotelId);
    const btn = document.getElementById('hotel-btn-' + hotelId);
    
    if (roomsSection && btn) {
        // Don't toggle if hotel is already selected
        if (selectedHotelId == hotelId && selectedHotelRoomType) {
            return;
        }
        
        if (roomsSection.classList.contains('hidden')) {
            roomsSection.classList.remove('hidden');
            btn.textContent = 'Hide Rooms';
            btn.classList.remove('bg-blue-600', 'hover:bg-blue-700', 'bg-green-600', 'hover:bg-green-700');
            btn.classList.add('bg-gray-600', 'hover:bg-gray-700');
            btn.onclick = function(e) { e.stopPropagation(); checkHotelAvailability(hotelId); };
        } else {
            roomsSection.classList.add('hidden');
            btn.innerHTML = 'Check Availability';
            btn.classList.remove('bg-gray-600', 'hover:bg-gray-700', 'bg-green-600', 'hover:bg-green-700');
            btn.classList.add('bg-blue-600', 'hover:bg-blue-700');
            btn.onclick = function(e) { e.stopPropagation(); checkHotelAvailability(hotelId); };
        }
    }
}

function selectHotelRoom(hotelId, roomType, roomPrice) {
    selectedHotelId = hotelId;
    selectedHotelRoomType = roomType;
    selectedHotelRoomPrice = roomPrice;
    document.getElementById('selected_hotel_id').value = hotelId;
    document.getElementById('selected_hotel_room_type').value = roomType;
    document.getElementById('selected_hotel_room_price').value = roomPrice;
    
    // Update main price display
    const hotelCard = document.querySelector(`.hotel-option[data-hotel-id="${hotelId}"]`);
    if (hotelCard) {
        const nights = parseInt(hotelCard.dataset.nights) || 1;
        const rooms = parseInt(hotelCard.dataset.rooms) || 1;
        const adults = parseInt(hotelCard.dataset.adults) || 1;
        const totalPrice = roomPrice * nights * rooms;
        const pricePerPerson = totalPrice / adults;
        
        // Update per day price
        const perDayElement = hotelCard.querySelector('.per-day-price');
        if (perDayElement) {
            perDayElement.innerHTML = '₱ ' + roomPrice.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' <span class="text-sm font-normal text-gray-600">per day</span>';
        }
        
        // Update per person price
        const priceElement = document.getElementById('price-' + hotelId);
        if (priceElement) {
            priceElement.textContent = '₱ ' + pricePerPerson.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
    }
    
    // Update all hotel buttons
    document.querySelectorAll('[id^="hotel-btn-"]').forEach(btn => {
        btn.innerHTML = 'Check Availability';
        btn.classList.remove('bg-green-600', 'hover:bg-green-700', 'ring-2', 'ring-green-300', 'bg-gray-600', 'hover:bg-gray-700');
        btn.classList.add('bg-blue-600', 'hover:bg-blue-700');
        btn.disabled = false;
    });
    
    // Update selected hotel button - add cancel option
    const selectedBtn = document.getElementById('hotel-btn-' + hotelId);
    if (selectedBtn) {
        selectedBtn.innerHTML = '<span class="inline-flex items-center gap-1"><svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg> Selected</span><br><span class="text-xs underline cursor-pointer" onclick="event.stopPropagation(); cancelHotelSelection(' + hotelId + ')">Cancel</span>';
        selectedBtn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
        selectedBtn.classList.add('bg-green-600', 'hover:bg-green-700', 'ring-2', 'ring-green-300');
        selectedBtn.disabled = false;
        selectedBtn.onclick = function(e) { e.stopPropagation(); };
    }
    
    // Hide rooms section
    const roomsSection = document.getElementById('rooms-' + hotelId);
    if (roomsSection) {
        roomsSection.classList.add('hidden');
    }
    
    // Update UI
    document.querySelectorAll('.hotel-option').forEach(opt => {
        opt.classList.remove('border-indigo-600', 'bg-indigo-50');
    });
    
    const selected = document.querySelector(`.hotel-option[data-hotel-id="${hotelId}"]`);
    if (selected) {
        selected.classList.add('border-indigo-600', 'bg-indigo-50');
    }
    
    checkContinueButton();
}

function cancelHotelSelection(hotelId) {
    event.stopPropagation();
    
    // Clear selection
    selectedHotelId = null;
    selectedHotelRoomType = null;
    selectedHotelRoomPrice = null;
    document.getElementById('selected_hotel_id').value = '';
    document.getElementById('selected_hotel_room_type').value = '';
    document.getElementById('selected_hotel_room_price').value = '';
    
    // Hide rooms section if open
    const roomsSection = document.getElementById('rooms-' + hotelId);
    if (roomsSection) {
        roomsSection.classList.add('hidden');
    }
    
    // Reset hotel button
    const btn = document.getElementById('hotel-btn-' + hotelId);
    if (btn) {
        btn.innerHTML = 'Check Availability';
        btn.classList.remove('bg-green-600', 'hover:bg-green-700', 'ring-2', 'ring-green-300', 'bg-gray-600', 'hover:bg-gray-700');
        btn.classList.add('bg-blue-600', 'hover:bg-blue-700');
        btn.onclick = function(e) { e.stopPropagation(); checkHotelAvailability(hotelId); };
    }
    
    // Reset UI
    const hotelCard = document.querySelector(`.hotel-option[data-hotel-id="${hotelId}"]`);
    if (hotelCard) {
        hotelCard.classList.remove('border-indigo-600', 'bg-indigo-50');
    }
    
    // Reset room type display to default
    const roomTypeDisplay = document.querySelector(`#hotel-${hotelId} .room-type-display`);
    if (roomTypeDisplay) {
        roomTypeDisplay.textContent = 'Deluxe Room';
    }
    
    // Reset price to default (Deluxe Room)
    if (hotelCard) {
        const basePrice = parseFloat(hotelCard.dataset.basePrice) || 0;
        const nights = parseInt(hotelCard.dataset.nights) || 1;
        const rooms = parseInt(hotelCard.dataset.rooms) || 1;
        const adults = parseInt(hotelCard.dataset.adults) || 1;
        const roomPrice = basePrice * 1.0; // Deluxe Room multiplier
        const totalPrice = roomPrice * nights * rooms;
        const pricePerPerson = totalPrice / adults;
        
        // Reset per day price
        const perDayElement = hotelCard.querySelector('.per-day-price');
        if (perDayElement) {
            perDayElement.innerHTML = '₱ ' + roomPrice.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' <span class="text-sm font-normal text-gray-600">per day</span>';
        }
        
        // Reset per person price
        const priceElement = document.getElementById('price-' + hotelId);
        if (priceElement) {
            priceElement.textContent = '₱ ' + pricePerPerson.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
    }
    
    checkContinueButton();
}

function selectHotel(hotelId) {
    // This function is kept for backward compatibility but now uses room selection
    if (!selectedHotelRoomType) {
        checkHotelAvailability(hotelId);
    }
}

function selectCar(carId) {
    selectedCarId = carId;
    document.getElementById('selected_car_id').value = carId;
    
    // Update card UI
    document.querySelectorAll('.car-option').forEach(opt => {
        opt.classList.remove('border-indigo-600', 'bg-indigo-50');
    });
    const selected = document.querySelector(`.car-option[data-car-id="${carId}"]`);
    if (selected) {
        selected.classList.add('border-indigo-600', 'bg-indigo-50');
    }
    
    // Update Select buttons
    document.querySelectorAll('.car-select-btn').forEach(btn => {
        btn.innerHTML = 'Select';
        btn.classList.remove('bg-green-600', 'hover:bg-green-700', 'ring-2', 'ring-green-300');
        btn.classList.add('bg-indigo-600', 'hover:bg-indigo-700');
    });
    const selBtn = document.getElementById('car-btn-' + carId);
    if (selBtn) {
        selBtn.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg> Selected';
        selBtn.classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
        selBtn.classList.add('bg-green-600', 'hover:bg-green-700', 'ring-2', 'ring-green-300');
    }
    
    checkContinueButton();
}

function checkContinueButton() {
    const btn = document.getElementById('continueBtn');
    const tripType = '<?php echo htmlspecialchars($trip_type); ?>';
    const hasReturnFlights = <?php echo $trip_type === 'round-trip' && !empty($return_flights) ? 'true' : 'false'; ?>;
    
    // Check if return flight is required (round-trip with return flights available)
    const needsReturnFlight = tripType === 'round-trip' && hasReturnFlights;
    const hasReturnFlight = selectedReturnFlightId !== null;
    
    if (selectedFlightId && selectedHotelId && selectedCarId && (!needsReturnFlight || hasReturnFlight)) {
        btn.disabled = false;
        btn.classList.remove('bg-gray-400', 'cursor-not-allowed');
        btn.classList.add('bg-indigo-600', 'hover:bg-indigo-700', 'cursor-pointer', 'ring-2', 'ring-indigo-300', 'ring-offset-2');
        btn.innerHTML = '<span class="inline-flex items-center gap-2"><svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg> Selected – Continue to Booking Details</span>';
    } else {
        btn.disabled = true;
        btn.classList.add('bg-gray-400', 'cursor-not-allowed');
        btn.classList.remove('bg-indigo-600', 'hover:bg-indigo-700', 'cursor-pointer', 'ring-2', 'ring-indigo-300', 'ring-offset-2');
        if (needsReturnFlight && !hasReturnFlight) {
            btn.textContent = 'Please select Return Flight, Flight, Hotel, and Car to continue';
        } else {
            btn.textContent = 'Please select Flight, Hotel, and Car to continue';
        }
    }
}
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

