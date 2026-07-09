<?php
/**
 * Package Booking - Flight + Hotel + Car
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Unified search page for booking Flight + Hotel + Car packages.
 * Step 1: Select Package and enter trip details once.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Book Package - Flight + Hotel + Car';

require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/Car.php';

$flightModel = new Flight();
$hotelModel = new Hotel();
$carModel = new Car();

// Rooms and guests (for dropdown)
$rooms = isset($_GET['rooms']) ? max(1, (int)$_GET['rooms']) : 1;
$adults = isset($_GET['adults']) ? max(1, (int)$_GET['adults']) : 1;
$children = isset($_GET['children']) ? max(0, (int)$_GET['children']) : 0;

// Get all available locations for autocomplete
$all_flights = $flightModel->readAll();
$all_hotels = $hotelModel->readAll();
$all_cars = $carModel->readAll();
$selected_car_type = isset($_GET['car_type']) ? trim($_GET['car_type']) : '';

// Combine all locations
$all_locations = [];
foreach ($all_flights as $flight) {
    $all_locations[] = $flight['origin'];
    $all_locations[] = $flight['destination'];
}
foreach ($all_hotels as $hotel) {
    $all_locations[] = $hotel['location'];
}
foreach ($all_cars as $car) {
    if (!empty($car['location'])) {
        $all_locations[] = $car['location'];
    }
}

// Real Philippine airports (matching seed_flights.php)
$philippine_airports = [
    'Manila (MNL)',
    'Cebu (CEB)',
    'Davao (DVO)',
    'Legazpi (DRP)',
    'Boracay (MPH)',
    'Puerto Princesa (PPS)',
    'Iloilo (ILO)',
    'Bacolod (BCD)',
    'Clark (CRK)',
    'General Santos (GES)',
    'Cagayan de Oro (CGY)',
    'Zamboanga (ZAM)',
    'Legazpi (DRP)',
    'Naga (WNP)',
    'Tacloban (TAC)',
    'Kalibo (KLO)',
    'Tagbilaran (TAG)',
    'Dumaguete (DGT)',
    'Butuan (BXU)',
    'Surigao (SUG)',
    'Roxas (RXS)',
    'Laoag (LAO)',
    'Tuguegarao (TUG)',
    'Cauayan (CYZ)',
    'San Jose (SJI)',
    'Busuanga (USU)',
    'El Nido (ENI)',
    'Siargao (IAO)',
    'Bohol (TAG)',
    'Camiguin (CGM)',
    'Cotabato (CBO)'
];

// Extract city names (without airport codes) for hotel/car locations
$city_names = [];
foreach ($philippine_airports as $airport) {
    $city_name = preg_replace('/\s*\([^)]+\)\s*$/', '', $airport); // Remove (CODE)
    $city_names[] = $city_name;
}

// Airport names (without codes) for hotel search
$airport_names = [
    'Ninoy Aquino International Airport',
    'Mactan-Cebu International Airport',
    'Francisco Bangoy International Airport',
    'Godofredo P. Ramos Airport',
    'Puerto Princesa International Airport',
    'Iloilo International Airport',
    'Bacolod-Silay Airport',
    'Clark International Airport',
    'General Santos International Airport',
    'Laguindingan Airport',
    'Zamboanga International Airport',
    'Daraga Airport',
    'Naga Airport',
    'Daniel Z. Romualdez Airport',
    'Kalibo International Airport',
    'Tagbilaran Airport',
    'Sibulan Airport',
    'Butuan Airport',
    'Surigao Airport',
    'Roxas Airport',
    'Laoag International Airport',
    'Tuguegarao Airport',
    'Cauayan Airport',
    'San Jose Airport',
    'Francisco B. Reyes Airport',
    'El Nido Airport',
    'Sayak Airport',
    'Camiguin Airport',
    'Cotabato Airport'
];

// For flight fields: only airports (with codes)
// Filter to only include locations with airport codes (contain parentheses)
$flight_locations_temp = array_unique(array_merge($all_locations, $philippine_airports));
$flight_locations = array_filter($flight_locations_temp, function($loc) {
    return strpos($loc, '(') !== false; // Only include locations with airport codes
});
$flight_locations = array_values($flight_locations);
sort($flight_locations);

// For hotel/car fields: city names + airport names only (no airport codes like "Manila (MNL)")
$hotel_car_locations = array_unique(array_merge($all_locations, $city_names, $airport_names));
$hotel_car_locations = array_values(array_filter($hotel_car_locations, function($loc) {
    return strpos($loc, ' (') === false; // Exclude "City (CODE)" style
}));
sort($hotel_car_locations);

// Car type options for package search
$car_types = [];
foreach ($all_cars as $car) {
    $type = isset($car['type']) ? trim((string)$car['type']) : '';
    if ($type !== '') {
        $car_types[$type] = $type;
    }
}
$car_types = array_values($car_types);
sort($car_types);

$package_hero_img = '../assets/images/package-hero.jpg';
$package_hero_style = file_exists(__DIR__ . '/' . $package_hero_img) ? 'background-image: url(\'' . $package_hero_img . '\'); background-size: cover; background-position: center;' : '';

require_once __DIR__ . '/includes/student_header.php';
?>
<!-- Hero: save your image as assets/images/package-hero.jpg -->
<section class="relative min-h-[420px] flex flex-col rounded-xl overflow-hidden mb-8 bg-gradient-to-br from-gray-100 to-gray-200" style="<?php echo $package_hero_style; ?>">
    <div class="absolute inset-0 flex items-center justify-center pointer-events-none overflow-hidden">
        <span class="text-[12rem] font-bold text-gray-300/30 tracking-tighter select-none">BC-RESERVA</span>
    </div>
    <!-- Left-side dark overlay for text readability on bright images -->
    <div class="absolute inset-0 bg-gradient-to-r from-black/55 via-black/25 to-transparent pointer-events-none" aria-hidden="true"></div>
    <div class="relative z-10 flex flex-col flex-1 px-6 pt-6 pb-4">
        <div class="flex justify-end gap-2 mb-6">
            <a href="flights.php" class="w-11 h-11 rounded-full bg-indigo-600 text-white border-2 border-indigo-600 flex items-center justify-center shadow-md" title="Flights">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V21l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
            </a>
            <a href="hotels.php" class="w-11 h-11 rounded-full bg-white text-gray-600 border border-gray-300 hover:border-indigo-400 hover:text-indigo-600 flex items-center justify-center shadow-sm transition" title="Hotels">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            </a>
            <a href="cars.php" class="w-11 h-11 rounded-full bg-white text-gray-600 border border-gray-300 hover:border-indigo-400 hover:text-indigo-600 flex items-center justify-center shadow-sm transition" title="Car Rentals">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 11-4 0 2 2 0 014 0zM16 17a2 2 0 11-4 0 2 2 0 014 0zM5.5 3h13l2 4H3.5l2-4zM4 9h16v8H4V9z"/></svg>
            </a>
        </div>
        <div class="flex-1 flex flex-col justify-center max-w-xl">
            <h1 class="text-4xl md:text-5xl font-bold text-white tracking-tight drop-shadow-sm">All-in-One Travel Packages</h1>
            <p class="mt-3 text-lg text-gray-200">Plan your entire trip in just a few clicks.</p>
        </div>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 py-6">
    <!-- Glass form -->
    <div class="bg-white/80 backdrop-blur-md rounded-2xl shadow-xl border border-white/50 p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Trip Details</h2>
        <form method="GET" action="package_results.php" class="space-y-6" onsubmit="return validatePackageFlightSearch()" autocomplete="off">
            <!-- Flight Section -->
            <div class="border-b border-gray-200 pb-6">
                <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center">
                    <span class="text-2xl mr-2">✈️</span>
                    Flight Details
                </h3>
                
                <!-- Trip Type Selector -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Trip Type <span class="text-red-600">*</span></label>
                    <div class="flex space-x-4">
                        <label class="flex items-center space-x-2 cursor-pointer">
                            <input type="radio" name="trip_type" value="one-way" id="trip_type_oneway" checked 
                                   class="w-4 h-4 text-indigo-600 focus:ring-indigo-500" onchange="toggleReturnDate(this.value)">
                            <span class="text-sm font-medium text-gray-700">One Way</span>
                        </label>
                        <label class="flex items-center space-x-2 cursor-pointer">
                            <input type="radio" name="trip_type" value="round-trip" id="trip_type_roundtrip"
                                   class="w-4 h-4 text-indigo-600 focus:ring-indigo-500" onchange="toggleReturnDate(this.value)">
                            <span class="text-sm font-medium text-gray-700">Round Trip</span>
                        </label>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-2">From (Departure) <span class="text-red-600">*</span></label>
                        <input type="text" name="flight_origin" id="flight_origin" required autocomplete="off"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                               placeholder="e.g. Manila (MNL)">
                        <div id="flight_origin_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto"></div>
                        <p class="text-xs text-gray-500 mt-1">Type city or code, then select from list (e.g. Manila (MNL)) — required</p>
                    </div>
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-2">To (Destination) <span class="text-red-600">*</span></label>
                        <input type="text" name="flight_destination" id="flight_destination" required autocomplete="off"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                               placeholder="e.g. Cebu (CEB)">
                        <div id="flight_destination_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto"></div>
                        <p class="text-xs text-gray-500 mt-1">Type city or code, then select from list (e.g. Cebu (CEB)) — required</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Departure Date <span class="text-red-600">*</span></label>
                        <input type="date" name="flight_date_from" id="flight_date_from" required
                               value="<?php echo isset($_GET['flight_date_from']) ? htmlspecialchars($_GET['flight_date_from']) : date('Y-m-d'); ?>"
                               min="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div id="return_date_container" style="display: none;">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Return Date <span class="text-red-600" id="return_date_required" style="display: none;">*</span></label>
                        <input type="date" name="flight_date_to" id="flight_date_to"
                               value="<?php echo isset($_GET['flight_date_to']) ? htmlspecialchars($_GET['flight_date_to']) : date('Y-m-d', strtotime('+1 day')); ?>"
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                               disabled
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Passenger & Class</label>
                        <button type="button" id="passenger_toggle_btn" class="w-full px-3 py-2 border border-gray-300 rounded-md bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-left flex items-center justify-between">
                            <span id="passenger_summary" class="text-sm font-medium text-gray-700">
                                <?php 
                                $adult_qty = isset($_GET['adult_qty']) ? (int)$_GET['adult_qty'] : 1;
                                $child_qty = isset($_GET['child_qty']) ? (int)$_GET['child_qty'] : 0;
                                $infant_qty = isset($_GET['infant_qty']) ? (int)$_GET['infant_qty'] : 0;
                                $infant_lap_qty = isset($_GET['infant_lap_qty']) ? (int)$_GET['infant_lap_qty'] : 0;
                                $infant_seat_qty = isset($_GET['infant_seat_qty']) ? (int)$_GET['infant_seat_qty'] : 0;
                                // If infant_qty is set but infant_lap_qty and infant_seat_qty are not, default all to lap
                                if ($infant_qty > 0 && $infant_lap_qty === 0 && $infant_seat_qty === 0) {
                                    $infant_lap_qty = $infant_qty;
                                    $infant_seat_qty = 0;
                                }
                                $selected_travel_class = isset($_GET['travel_class']) ? $_GET['travel_class'] : 'Economy';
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
                        <div id="passenger_modal" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-xl">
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
                                                <button type="button" onclick="changeQty('adult', -1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                                    −
                                                </button>
                                                <input type="number" name="adult_qty" id="adult_qty" value="<?php echo $adult_qty; ?>" min="0" max="9" readonly
                                                       class="w-12 text-center border-0 focus:ring-0 font-semibold text-gray-800">
                                                <button type="button" onclick="changeQty('adult', 1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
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
                                                <button type="button" onclick="changeQty('child', -1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                                    −
                                                </button>
                                                <input type="number" name="child_qty" id="child_qty" value="<?php echo $child_qty; ?>" min="0" max="9" readonly
                                                       class="w-12 text-center border-0 focus:ring-0 font-semibold text-gray-800">
                                                <button type="button" onclick="changeQty('child', 1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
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
                                                    <button type="button" onclick="changeInfantQty('lap', -1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                                        −
                                                    </button>
                                                    <input type="number" name="infant_lap_qty" id="infant_lap_qty" value="<?php echo $infant_lap_qty; ?>" min="0" max="9" readonly
                                                           class="w-12 text-center border-0 focus:ring-0 font-semibold text-gray-800">
                                                    <button type="button" onclick="changeInfantQty('lap', 1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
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
                                                    <button type="button" onclick="changeInfantQty('seat', -1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                                        −
                                                    </button>
                                                    <input type="number" name="infant_seat_qty" id="infant_seat_qty" value="<?php echo $infant_seat_qty; ?>" min="0" max="9" readonly
                                                           class="w-12 text-center border-0 focus:ring-0 font-semibold text-gray-800">
                                                    <button type="button" onclick="changeInfantQty('seat', 1)" class="w-8 h-8 rounded-full border-2 border-gray-300 hover:border-indigo-600 hover:bg-indigo-50 flex items-center justify-center text-gray-600 hover:text-indigo-600 font-semibold">
                                                        +
                                                    </button>
                                                </div>
                                            </div>
                                            
                                            <!-- Hidden input for total infant_qty (calculated from lap + seat) -->
                                            <input type="hidden" name="infant_qty" id="infant_qty" value="<?php echo $infant_qty; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Travel Class Selection -->
                                <div class="pt-4 border-t border-gray-200">
                                    <p class="text-sm font-medium text-gray-700 mb-3">Travel Class</p>
                                    <div class="grid grid-cols-2 gap-2">
                                        <button type="button" onclick="selectTravelClass('Economy')" 
                                                id="class_economy"
                                                class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $selected_travel_class === 'Economy' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                            Economy
                                        </button>
                                        <button type="button" onclick="selectTravelClass('Premium Economy')" 
                                                id="class_premium"
                                                class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $selected_travel_class === 'Premium Economy' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                            Premium economy
                                        </button>
                                        <button type="button" onclick="selectTravelClass('Business')" 
                                                id="class_business"
                                                class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $selected_travel_class === 'Business' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                            Business
                                        </button>
                                        <button type="button" onclick="selectTravelClass('First')" 
                                                id="class_first"
                                                class="px-3 py-2 rounded-md font-medium text-sm border-2 <?php echo $selected_travel_class === 'First' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:bg-gray-50'; ?>">
                                            First
                                        </button>
                                    </div>
                                    <input type="hidden" name="travel_class" id="form_travel_class" value="<?php echo htmlspecialchars($selected_travel_class); ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hotel Section -->
            <div class="border-b border-gray-200 pb-6">
                <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center">
                    <span class="text-2xl mr-2">🏨</span>
                    Hotel Details
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Destination <span class="text-red-600">*</span></label>
                        <input type="text" name="hotel_location" id="hotel_location" required autocomplete="off"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                               placeholder="e.g. Manila">
                        <div id="hotel_location_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Check-in <span class="text-red-600">*</span></label>
                        <input type="date" name="check_in" required
                               value="<?php echo isset($_GET['check_in']) ? htmlspecialchars($_GET['check_in']) : date('Y-m-d'); ?>"
                               min="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Check-out <span class="text-red-600">*</span></label>
                        <input type="date" name="check_out" required
                               value="<?php echo isset($_GET['check_out']) ? htmlspecialchars($_GET['check_out']) : date('Y-m-d', strtotime('+1 day')); ?>"
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Rooms and Guests</label>
                        <button type="button" onclick="toggleGuestRoomSelectorPkg()" 
                                class="w-full px-3 pr-10 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 text-left bg-white hover:bg-gray-50 relative">
                            <span id="guest_room_display_pkg" class="font-semibold text-gray-700">
                                <?php echo $rooms . ' room' . ($rooms !== 1 ? 's' : '') . ', ' . $adults . ' adult' . ($adults !== 1 ? 's' : ''); ?><?php if ($children > 0) echo ', ' . $children . ' child' . ($children !== 1 ? 'ren' : ''); ?>
                            </span>
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </span>
                        </button>
                        <div id="guest_room_selector_pkg" class="hidden absolute z-50 mt-2 w-full bg-white border border-gray-300 rounded-lg shadow-lg p-4">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Room</label>
                                    <div class="flex items-center space-x-3">
                                        <button type="button" onclick="adjustRoomsPkg(-1)" class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">-</button>
                                        <span id="room_count_pkg" class="w-12 text-center font-semibold"><?php echo $rooms; ?></span>
                                        <button type="button" onclick="adjustRoomsPkg(1)" class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">+</button>
                                    </div>
                                    <input type="hidden" name="rooms" id="rooms_input_pkg" value="<?php echo $rooms; ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Adult</label>
                                    <p class="text-xs text-gray-500 mb-2">Ages 18 or above</p>
                                    <div class="flex items-center space-x-3">
                                        <button type="button" onclick="adjustAdultsPkg(-1)" class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">-</button>
                                        <span id="adult_count_pkg" class="w-12 text-center font-semibold"><?php echo $adults; ?></span>
                                        <button type="button" onclick="adjustAdultsPkg(1)" class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">+</button>
                                    </div>
                                    <input type="hidden" name="adults" id="adults_input_pkg" value="<?php echo $adults; ?>">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Children</label>
                                    <p class="text-xs text-gray-500 mb-2">Ages 0-17</p>
                                    <div class="flex items-center space-x-3">
                                        <button type="button" onclick="adjustChildrenPkg(-1)" class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">-</button>
                                        <span id="children_count_pkg" class="w-12 text-center font-semibold"><?php echo $children; ?></span>
                                        <button type="button" onclick="adjustChildrenPkg(1)" class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">+</button>
                                    </div>
                                    <input type="hidden" name="children" id="children_input_pkg" value="<?php echo $children; ?>">
                                </div>
                                <div class="pt-2 border-t border-gray-200">
                                    <button type="button" onclick="closeGuestRoomSelectorPkg()" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md text-sm font-medium">Done</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Car Section -->
            <div class="pb-6">
                <h3 class="text-lg font-semibold text-gray-700 mb-4 flex items-center">
                    <span class="text-2xl mr-2">🚗</span>
                    Car Rental Details
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="relative">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Pickup Location <span class="text-red-600">*</span></label>
                        <input type="text" name="pickup_location" id="pickup_location" required autocomplete="off"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                               placeholder="e.g. Manila">
                        <div id="pickup_location_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto"></div>
                    </div>
                    <?php
                        require_once __DIR__ . '/../includes/time_helper.php';
                        $pkg_pickup_time = isset($_GET['pickup_time']) ? normalizeTimeTo30Min($_GET['pickup_time'], '10:00') : '10:00';
                        $pkg_dropoff_time = isset($_GET['dropoff_time']) ? normalizeTimeTo30Min($_GET['dropoff_time'], '10:00') : '10:00';
                        ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Pickup Date & Time <span class="text-red-600">*</span></label>
                        <div class="flex gap-2">
                            <input type="date" name="pickup_date" required
                                   value="<?php echo isset($_GET['pickup_date']) ? htmlspecialchars($_GET['pickup_date']) : date('Y-m-d'); ?>"
                                   min="<?php echo date('Y-m-d'); ?>"
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <select name="pickup_time" class="w-28 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <?php renderTimeOptions30Min($pkg_pickup_time, '10:00'); ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Drop-off Date & Time <span class="text-red-600">*</span></label>
                        <div class="flex gap-2">
                            <input type="date" name="dropoff_date" required
                                   value="<?php echo isset($_GET['dropoff_date']) ? htmlspecialchars($_GET['dropoff_date']) : date('Y-m-d', strtotime('+1 day')); ?>"
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <select name="dropoff_time" class="w-28 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <?php renderTimeOptions30Min($pkg_dropoff_time, '10:00'); ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Car Type</label>
                        <select name="car_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">Any Type</option>
                            <?php foreach ($car_types as $car_type_option): ?>
                                <option value="<?php echo htmlspecialchars($car_type_option); ?>" <?php echo $selected_car_type === $car_type_option ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($car_type_option); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-4">
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-4 rounded-lg font-semibold text-lg">
                    Search Package
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Toggle return date visibility based on trip type
function toggleReturnDate(tripType) {
    const returnDateContainer = document.getElementById('return_date_container');
    const returnDateInput = document.getElementById('flight_date_to');
    const returnDateRequired = document.getElementById('return_date_required');
    
    if (tripType === 'round-trip') {
        if (returnDateContainer) returnDateContainer.style.display = 'block';
        if (returnDateInput) {
            returnDateInput.disabled = false;
            returnDateInput.required = true;
            returnDateInput.classList.remove('opacity-50', 'bg-gray-100', 'cursor-not-allowed');
            // Auto-fill return date if empty
            if (!returnDateInput.value) {
                const departureInput = document.getElementById('flight_date_from');
                if (departureInput && departureInput.value) {
                    const dep = new Date(departureInput.value);
                    dep.setDate(dep.getDate() + 1);
                    returnDateInput.value = dep.toISOString().split('T')[0];
                    returnDateInput.min = returnDateInput.value;
                }
            }
        }
        if (returnDateRequired) returnDateRequired.style.display = 'inline';
    } else {
        if (returnDateContainer) returnDateContainer.style.display = 'none';
        if (returnDateInput) {
            returnDateInput.disabled = true;
            returnDateInput.required = false;
            returnDateInput.value = '';
        }
        if (returnDateRequired) returnDateRequired.style.display = 'none';
    }
}

// Rooms and Guests dropdown (Package)
function updateGuestRoomDisplayPkg() {
    const rooms = parseInt(document.getElementById('rooms_input_pkg')?.value || 1);
    const adults = parseInt(document.getElementById('adults_input_pkg')?.value || 1);
    const children = parseInt(document.getElementById('children_input_pkg')?.value || 0);
    const display = document.getElementById('guest_room_display_pkg');
    if (display) {
        let text = rooms + ' room' + (rooms !== 1 ? 's' : '') + ', ' + adults + ' adult' + (adults !== 1 ? 's' : '');
        if (children > 0) text += ', ' + children + ' child' + (children !== 1 ? 'ren' : '');
        display.textContent = text;
    }
}
function toggleGuestRoomSelectorPkg() {
    const selector = document.getElementById('guest_room_selector_pkg');
    if (selector) selector.classList.toggle('hidden');
}
function closeGuestRoomSelectorPkg() {
    const selector = document.getElementById('guest_room_selector_pkg');
    if (selector) { selector.classList.add('hidden'); updateGuestRoomDisplayPkg(); }
}
function adjustRoomsPkg(change) {
    const el = document.getElementById('room_count_pkg'), input = document.getElementById('rooms_input_pkg');
    if (el && input) { const v = Math.max(1, parseInt(el.textContent) + change); el.textContent = v; input.value = v; updateGuestRoomDisplayPkg(); }
}
function adjustAdultsPkg(change) {
    const el = document.getElementById('adult_count_pkg'), input = document.getElementById('adults_input_pkg');
    if (el && input) { const v = Math.max(1, parseInt(el.textContent) + change); el.textContent = v; input.value = v; updateGuestRoomDisplayPkg(); }
}
function adjustChildrenPkg(change) {
    const el = document.getElementById('children_count_pkg'), input = document.getElementById('children_input_pkg');
    if (el && input) { const v = Math.max(0, parseInt(el.textContent) + change); el.textContent = v; input.value = v; updateGuestRoomDisplayPkg(); }
}

// Passenger modal toggle
function togglePassengerModal() {
    const modal = document.getElementById('passenger_modal');
    if (modal) {
        modal.classList.toggle('hidden');
    }
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    // Add click handler to toggle button
    const toggleBtn = document.getElementById('passenger_toggle_btn');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(event) {
            event.stopPropagation();
            togglePassengerModal();
        });
    }
    
    // Close modal when clicking outside
    document.addEventListener('click', function(event) {
        const modal = document.getElementById('passenger_modal');
        if (!modal || modal.classList.contains('hidden')) return;
        
        const modalContent = event.target.closest('#passenger_modal');
        const toggleButton = event.target.closest('#passenger_toggle_btn');
        
        // Don't close if clicking inside modal or on toggle button
        if (!modalContent && !toggleButton) {
            modal.classList.add('hidden');
        }
    });

    // Close Rooms and Guests dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const selector = document.getElementById('guest_room_selector_pkg');
        const button = event.target.closest('[onclick="toggleGuestRoomSelectorPkg()"]');
        if (selector && !selector.contains(event.target) && !button && !selector.classList.contains('hidden')) {
            selector.classList.add('hidden');
            updateGuestRoomDisplayPkg();
        }
    });
});

// Quantity change functions
function changeQty(type, change) {
    const input = document.getElementById(type + '_qty');
    if (!input) return;
    
    let currentValue = parseInt(input.value) || 0;
    let newValue = currentValue + change;
    
    // Enforce minimum of 0 and maximum of 9
    if (newValue < 0) newValue = 0;
    if (newValue > 9) newValue = 9;
    
    // Ensure at least 1 adult if total would be 0
    if (type === 'adult' && newValue === 0) {
        const childQty = parseInt(document.getElementById('child_qty')?.value) || 0;
        const lapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
        const seatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
        const totalInfants = lapQty + seatQty;
        if (childQty === 0 && totalInfants === 0) {
            newValue = 1; // Keep at least 1 adult
        }
    }
    
    input.value = newValue;
    
    // If adult quantity changes, update infant limits
    if (type === 'adult') {
        updateInfantLimits();
    }
    
    updatePassengerSummary();
}

// Change infant quantity (lap or seat)
function changeInfantQty(type, change) {
    const input = document.getElementById('infant_' + type + '_qty');
    if (!input) return;
    
    let currentValue = parseInt(input.value) || 0;
    let newValue = currentValue + change;
    
    // Get adult quantity to limit infants
    const adultQty = parseInt(document.getElementById('adult_qty')?.value) || 1;
    const lapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
    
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
    const infantQtyInput = document.getElementById('infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = totalInfantQty;
    }
    
    updatePassengerSummary();
}

// Update infant limits when adult quantity changes
function updateInfantLimits() {
    const adultQty = parseInt(document.getElementById('adult_qty')?.value) || 1;
    const lapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
    const totalInfants = lapQty + seatQty;
    
    // If total infants exceed adults, reduce them
    if (totalInfants > adultQty) {
        const excess = totalInfants - adultQty;
        // Reduce from seat first, then lap
        if (seatQty >= excess) {
            document.getElementById('infant_seat_qty').value = seatQty - excess;
        } else {
            document.getElementById('infant_seat_qty').value = '0';
            document.getElementById('infant_lap_qty').value = lapQty - (excess - seatQty);
        }
        // Update total infant_qty
        const newLapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
        const newSeatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
        document.getElementById('infant_qty').value = newLapQty + newSeatQty;
        updatePassengerSummary();
    }
}

// Travel class selection
function selectTravelClass(className) {
    const hiddenInput = document.getElementById('form_travel_class');
    if (hiddenInput) {
        hiddenInput.value = className;
    }
    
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
    const adultQty = parseInt(document.getElementById('adult_qty')?.value) || 0;
    const childQty = parseInt(document.getElementById('child_qty')?.value) || 0;
    const lapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
    const infantQty = lapQty + seatQty;
    const travelClass = document.getElementById('form_travel_class')?.value || 'Economy';
    
    // Update hidden infant_qty field
    const infantQtyInput = document.getElementById('infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = infantQty;
    }
    
    const total = adultQty + childQty + infantQty;
    const summary = total + ' Passenger' + (total > 1 ? 's' : '') + ', ' + travelClass;
    
    const summaryElement = document.getElementById('passenger_summary');
    if (summaryElement) {
        summaryElement.textContent = summary;
    }
}

// Initialize infant quantities on page load
document.addEventListener('DOMContentLoaded', function() {
    const lapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
    const totalInfantQty = lapQty + seatQty;
    const infantQtyInput = document.getElementById('infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = totalInfantQty;
    }
});

// Initialize infant quantities on page load
document.addEventListener('DOMContentLoaded', function() {
    const lapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
    const totalInfantQty = lapQty + seatQty;
    const infantQtyInput = document.getElementById('infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = totalInfantQty;
    }
    
    // Ensure infant type values are updated before form submission
    const searchForm = document.querySelector('form[action="package_results.php"]');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            // Update total infant_qty before submission
            const lapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
            const seatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
            const infantQtyInput = document.getElementById('infant_qty');
            if (infantQtyInput) {
                infantQtyInput.value = lapQty + seatQty;
            }
        });
    }
});

// Airport locations (for flight fields) — must select from list with code to search
const flightLocations = <?php echo json_encode(array_values($flight_locations)); ?>;
// City locations (for hotel/car fields)
const hotelCarLocations = <?php echo json_encode(array_values($hotel_car_locations)); ?>;

function validatePackageFlightSearch() {
    // Update total infant_qty before form submission
    const lapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
    const infantQtyInput = document.getElementById('infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = lapQty + seatQty;
    }
    
    // Ensure infant_lap_qty and infant_seat_qty are set (default to lap if needed)
    if (lapQty === 0 && seatQty === 0) {
        const totalInfantQty = parseInt(document.getElementById('infant_qty')?.value) || 0;
        if (totalInfantQty > 0) {
            // Default to lap if no specific selection
            document.getElementById('infant_lap_qty').value = totalInfantQty;
            document.getElementById('infant_seat_qty').value = '0';
        }
    }
    
    const origin = document.getElementById('flight_origin').value.trim();
    const dest = document.getElementById('flight_destination').value.trim();
    const validList = flightLocations.map(l => l.toLowerCase());
    if (!origin) {
        alert('Please enter From (departure). Type city or code and select from the list (e.g. Manila (MNL)).');
        return false;
    }
    if (!validList.includes(origin.toLowerCase())) {
        alert('Please select an airport from the list with code. Type e.g. "manila" or "MNL" and choose "Manila (MNL)" from the dropdown.');
        document.getElementById('flight_origin').focus();
        return false;
    }
    if (!dest) {
        alert('Please enter To (destination). Type city or code and select from the list (e.g. Cebu (CEB)).');
        return false;
    }
    if (!validList.includes(dest.toLowerCase())) {
        alert('Please select a destination from the list with code. Type e.g. "cebu" or "CEB" and choose "Cebu (CEB)" from the dropdown.');
        document.getElementById('flight_destination').focus();
        return false;
    }
    return true;
}

// Autocomplete function
function setupAutocomplete(inputId, suggestionsId, locationType) {
    const input = document.getElementById(inputId);
    const suggestions = document.getElementById(suggestionsId);
    
    if (!input || !suggestions) return;
    
    // Determine which location list to use
    const locationList = locationType === 'flight' ? flightLocations : hotelCarLocations;
    
    input.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        
        if (query.length === 0) {
            suggestions.classList.add('hidden');
            return;
        }
        
        // Filter locations that start with or contain the query
        const matches = locationList.filter(loc => 
            loc.toLowerCase().startsWith(query) || loc.toLowerCase().includes(query)
        ).slice(0, 8); // Limit to 8 suggestions
        
        if (matches.length > 0) {
            suggestions.innerHTML = matches.map(loc => 
                `<div class="px-4 py-2 hover:bg-indigo-50 cursor-pointer text-sm text-gray-800 border-b border-gray-100 last:border-b-0" 
                      onclick="selectLocation('${inputId}', '${loc.replace(/'/g, "\\'")}')">
                    ${loc}
                </div>`
            ).join('');
            suggestions.classList.remove('hidden');
        } else {
            suggestions.classList.add('hidden');
        }
        
        // Auto-fill related fields when flight destination is typed
        if (inputId === 'flight_destination' && query.length >= 2) {
            // Check if the typed value matches a location exactly
            const exactMatch = flightLocations.find(loc => 
                loc.toLowerCase() === this.value.toLowerCase()
            );
            if (exactMatch) {
                autoFillRelatedFields(exactMatch);
            }
        }
    });
    
    // Hide suggestions when clicking outside
    document.addEventListener('click', function(e) {
        if (!input.contains(e.target) && !suggestions.contains(e.target)) {
            suggestions.classList.add('hidden');
        }
    });
    
    // Hide suggestions on blur (with delay to allow click)
    // Also trigger auto-fill for flight destination
    input.addEventListener('blur', function() {
        setTimeout(() => {
            if (!suggestions.matches(':hover') && !input.matches(':focus')) {
                suggestions.classList.add('hidden');
            }
        }, 200);
        
        // Auto-fill hotel and car locations when flight destination loses focus
        if (inputId === 'flight_destination' && this.value.trim()) {
            // Find exact match or closest match
            const match = flightLocations.find(loc => 
                loc.toLowerCase() === this.value.toLowerCase() ||
                loc.toLowerCase().startsWith(this.value.toLowerCase())
            );
            if (match) {
                // Update the input value to the matched airport format
                this.value = match;
                autoFillRelatedFields(match);
            }
        }
    });
    
    // Trigger auto-fill on change event (for paste, programmatic changes, etc.)
    input.addEventListener('change', function() {
        if (inputId === 'flight_destination' && this.value.trim()) {
            const match = flightLocations.find(loc => 
                loc.toLowerCase() === this.value.toLowerCase()
            );
            if (match) {
                autoFillRelatedFields(match);
            }
        }
    });
    
    // Trigger auto-fill on change event (for paste, programmatic changes, etc.)
    input.addEventListener('change', function() {
        if (inputId === 'flight_destination' && this.value.trim()) {
            const match = flightLocations.find(loc => 
                loc.toLowerCase() === this.value.toLowerCase()
            );
            if (match) {
                autoFillRelatedFields(match);
            }
        }
    });
}

// Select location function
function selectLocation(inputId, location) {
    const input = document.getElementById(inputId);
    const suggestions = document.getElementById(inputId + '_suggestions');
    if (input) {
        input.value = location;
        if (suggestions) {
            suggestions.classList.add('hidden');
        }
        input.focus();
        
        // Auto-fill related fields when flight destination is selected
        if (inputId === 'flight_destination') {
            autoFillRelatedFields(location);
        }
    }
}

// Auto-fill hotel and car locations when flight destination is selected
function autoFillRelatedFields(flightDestination) {
    // Extract city name from airport code format (e.g., "Manila (MNL)" -> "Manila")
    let cityName = flightDestination;
    
    // Remove airport code if present
    if (flightDestination.includes('(')) {
        cityName = flightDestination.split('(')[0].trim();
    }
    
    // Remove "International Airport" or similar suffixes
    cityName = cityName.replace(/\s*-\s*.*Airport.*$/i, '').trim();
    
    // Set hotel location (auto-fill even if field has value)
    const hotelLocation = document.getElementById('hotel_location');
    if (hotelLocation) {
        hotelLocation.value = cityName;
    }
    
    // Set car pickup location (auto-fill even if field has value)
    const pickupLocation = document.getElementById('pickup_location');
    if (pickupLocation) {
        pickupLocation.value = cityName;
    }
}

// Setup autocomplete for all location fields
document.addEventListener('DOMContentLoaded', function() {
    setupAutocomplete('flight_origin', 'flight_origin_suggestions', 'flight');
    setupAutocomplete('flight_destination', 'flight_destination_suggestions', 'flight');
    setupAutocomplete('hotel_location', 'hotel_location_suggestions', 'hotel');
    setupAutocomplete('pickup_location', 'pickup_location_suggestions', 'hotel');
    
    // Update check-out min date when check-in changes
    const checkIn = document.querySelector('input[name="check_in"]');
    const checkOut = document.querySelector('input[name="check_out"]');
    const pickupDate = document.querySelector('input[name="pickup_date"]');
    const dropoffDate = document.querySelector('input[name="dropoff_date"]');
    const flightDateFrom = document.querySelector('input[name="flight_date_from"]');
    const flightDateTo = document.querySelector('input[name="flight_date_to"]');
    
    if (checkIn && checkOut) {
        checkIn.addEventListener('change', function() {
            if (this.value) {
                const nextDay = new Date(this.value);
                nextDay.setDate(nextDay.getDate() + 1);
                checkOut.min = nextDay.toISOString().split('T')[0];
                if (checkOut.value && checkOut.value <= this.value) {
                    checkOut.value = nextDay.toISOString().split('T')[0];
                }
            }
        });
    }
    
    if (pickupDate && dropoffDate) {
        pickupDate.addEventListener('change', function() {
            if (this.value) {
                const nextDay = new Date(this.value);
                nextDay.setDate(nextDay.getDate() + 1);
                dropoffDate.min = nextDay.toISOString().split('T')[0];
                if (dropoffDate.value && dropoffDate.value <= this.value) {
                    dropoffDate.value = nextDay.toISOString().split('T')[0];
                }
            }
        });
    }
    
    if (flightDateFrom && flightDateTo) {
        flightDateFrom.addEventListener('change', function() {
            if (this.value) {
                const nextDay = new Date(this.value);
                nextDay.setDate(nextDay.getDate() + 1);
                flightDateTo.min = nextDay.toISOString().split('T')[0];
                // Update return date if it's before the new minimum
                if (flightDateTo.value && flightDateTo.value <= this.value) {
                    flightDateTo.value = nextDay.toISOString().split('T')[0];
                }
            }
        });
    }
    
    // Trip type toggle functionality
    const tripTypeOneWay = document.getElementById('trip_type_oneway');
    const tripTypeRoundTrip = document.getElementById('trip_type_roundtrip');
    const returnDateInput = document.getElementById('flight_date_to');
    const returnDateRequired = document.getElementById('return_date_required');
    const returnDateContainer = document.getElementById('return_date_container');
    
    function updateTripType() {
        if (tripTypeRoundTrip.checked) {
            // Round trip - show and require return date
            returnDateContainer.style.display = 'block';
            returnDateInput.required = true;
            returnDateRequired.style.display = 'inline';
            returnDateInput.disabled = false;
            returnDateInput.classList.remove('opacity-50', 'bg-gray-100', 'cursor-not-allowed');
            // Auto-fill return date if empty: use departure + 1 day or tomorrow
            if (!returnDateInput.value) {
                const departureInput = document.getElementById('flight_date_from');
                if (departureInput && departureInput.value) {
                    const dep = new Date(departureInput.value);
                    dep.setDate(dep.getDate() + 1);
                    returnDateInput.value = dep.toISOString().split('T')[0];
                    returnDateInput.min = returnDateInput.value;
                } else {
                    const tomorrow = new Date();
                    tomorrow.setDate(tomorrow.getDate() + 1);
                    returnDateInput.value = tomorrow.toISOString().split('T')[0];
                    returnDateInput.min = tomorrow.toISOString().split('T')[0];
                }
            }
        } else {
            // One way - hide return date field completely
            returnDateContainer.style.display = 'none';
            returnDateInput.required = false;
            returnDateRequired.style.display = 'none';
            returnDateInput.value = '';
            returnDateInput.disabled = true;
        }
    }
    
    if (tripTypeOneWay && tripTypeRoundTrip && returnDateInput) {
        tripTypeOneWay.addEventListener('change', updateTripType);
        tripTypeRoundTrip.addEventListener('change', updateTripType);
        updateTripType(); // Initialize
    }
    
    // Note: Disabled fields are automatically not submitted, so return date won't be sent for one-way trips
});
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

