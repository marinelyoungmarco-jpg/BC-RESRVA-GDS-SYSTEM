<?php
/**
 * Student Flight Search Results
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Shows available flights based on search criteria.
 * Separate page from the booking dashboard.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Search Flights';

require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/BookingItem.php';

$flightModel = new Flight();

// Get search parameters — only use defaults when user has not submitted a search (no GET params)
$trip_type = isset($_GET['trip_type']) ? $_GET['trip_type'] : 'one-way';
$flight_origin = isset($_GET['flight_origin']) ? trim($_GET['flight_origin']) : null;
$flight_destination = isset($_GET['flight_destination']) ? trim($_GET['flight_destination']) : null;
$has_search_params = isset($_GET['flight_origin']) || isset($_GET['flight_destination']) || isset($_GET['flight_date_from']);
$flight_date_from = isset($_GET['flight_date_from']) && $_GET['flight_date_from'] !== '' ? trim($_GET['flight_date_from']) : ($has_search_params ? null : date('Y-m-d'));
$flight_date_to = isset($_GET['flight_date_to']) && $_GET['flight_date_to'] !== '' ? trim($_GET['flight_date_to']) : ($has_search_params ? null : date('Y-m-d', strtotime('+1 day')));

// Get passenger quantities and class parameters (default values)
$adult_qty = isset($_GET['adult_qty']) ? (int)$_GET['adult_qty'] : 1;
$child_qty = isset($_GET['child_qty']) ? (int)$_GET['child_qty'] : 0;
$infant_lap_qty = isset($_GET['infant_lap_qty']) ? (int)$_GET['infant_lap_qty'] : 0;
$infant_seat_qty = isset($_GET['infant_seat_qty']) ? (int)$_GET['infant_seat_qty'] : 0;
// Calculate total infant_qty from lap + seat
$infant_qty = $infant_lap_qty + $infant_seat_qty;
$selected_travel_class = isset($_GET['travel_class']) ? $_GET['travel_class'] : 'Economy';

// Fetch flights based on search
$flights = [];
$return_flights = [];

// Perform search only when user has submitted criteria AND a departure date (results strictly by exact date)
if (($flight_origin || $flight_destination) && $flight_date_from) {
    // Outbound: exact departure date only — only flights on the selected date (e.g. Feb 1 shows only Feb 1)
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
    // No search submitted — show no results (do not show all flights; user must search by date)
    $flights = [];
}

// Philippine airports for autocomplete: type "manila" or "MNL" to get "Manila (MNL)"
$ph_airports = [
    'Bacolod (BCD)', 'Baguio (BAG)', 'Basco, Batanes (BSO)', 'Bongao, Tawi-Tawi (TWT)',
    'Busuanga/Coron (USU)', 'Butuan (BXU)', 'Cagayan de Oro (CGY)', 'Caticlan/Boracay (MPH)',
    'Cauayan, Isabela (CYZ)', 'Cebu (CEB)', 'Clark (CRK)', 'Camiguin (CGM)', 'Cotabato (CBO)',
    'Davao (DVO)', 'Legazpi (DRP)', 'Dipolog (DPL)', 'Dumaguete (DGT)', 'General Santos (GES)',
    'Iloilo (ILO)', 'Jolo (JOL)', 'Kalibo (KLO)', 'Laoag (LAO)', 'Legazpi (DRP)', 'Manila (MNL)',
    'Marinduque (MRQ)', 'Naga (WNP)', 'Ozamiz (OZC)', 'Pagadian (PAG)', 'Puerto Princesa (PPS)',
    'Roxas (RXS)', 'San Jose, Mindoro (SJI)', 'Siargao (IAO)', 'Surigao (SUG)', 'Tablas/Romblon (TBH)',
    'Tacloban (TAC)', 'Tagbilaran, Bohol (TAG)', 'Tuguegarao (TUG)', 'Virac (VRC)', 'Zamboanga (ZAM)',
];
$all_flights = $flightModel->readAll();
$db_cities = array_unique(array_merge(
    array_column($all_flights, 'origin'),
    array_column($all_flights, 'destination')
));
$all_cities = array_values(array_unique(array_merge($ph_airports, $db_cities)));
sort($all_cities);

// Save your hero image as:  assets/images/flights-hero.jpg  (from project root BC-RESERVA/)
$flights_hero_img = '../assets/images/flights-hero.jpg';
$flights_hero_style = file_exists(__DIR__ . '/' . $flights_hero_img) ? 'background-image: url(\'' . $flights_hero_img . '\'); background-size: cover; background-position: center;' : '';

require_once __DIR__ . '/includes/student_header.php';
?>
<!-- Hero section: save your image as  assets/images/flights-hero.jpg  (folder: BC-RESERVA/assets/images/, filename: flights-hero.jpg) -->
<section class="flights-hero-section relative min-h-[420px] flex flex-col rounded-xl overflow-hidden mb-8 bg-gradient-to-br from-gray-100 to-gray-200" style="<?php echo $flights_hero_style; ?>">
    <!-- Optional watermark -->
    <div class="absolute inset-0 flex items-center justify-center pointer-events-none overflow-hidden">
        <span class="text-[12rem] font-bold text-gray-300/30 tracking-tighter select-none">BC-RESERVA</span>
    </div>
    <!-- Left-side dark overlay for text readability on bright images -->
    <div class="absolute inset-0 bg-gradient-to-r from-black/55 via-black/25 to-transparent pointer-events-none" aria-hidden="true"></div>
    <div class="relative z-10 flex flex-col flex-1 px-6 pt-6 pb-4">
        <!-- Top right: service nav (Flights / Hotels / Cars) -->
        <div class="flex justify-end gap-2 mb-6">
            <a href="flights.php" class="w-11 h-11 rounded-full bg-[#800000] text-white border-2 border-[#800000] flex items-center justify-center shadow-md" title="Flights">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V21l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
            </a>
            <a href="hotels.php" class="w-11 h-11 rounded-full bg-white text-gray-600 border border-gray-300 hover:border-indigo-400 hover:text-indigo-600 flex items-center justify-center shadow-sm transition" title="Hotels">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            </a>
            <a href="cars.php" class="w-11 h-11 rounded-full bg-white text-gray-600 border border-gray-300 hover:border-indigo-400 hover:text-indigo-600 flex items-center justify-center shadow-sm transition" title="Car Rentals">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 11-4 0 2 2 0 014 0zM16 17a2 2 0 11-4 0 2 2 0 014 0zM5.5 3h13l2 4H3.5l2-4zM4 9h16v8H4V9z"/></svg>
            </a>
        </div>
        <!-- Hero title + subtitle -->
        <div class="flex-1 flex flex-col justify-center max-w-xl">
            <h1 class="text-4xl md:text-5xl font-bold text-white tracking-tight drop-shadow-sm">Discover New Horizons</h1>
            <p class="mt-3 text-lg text-gray-200">Find and book the perfect flight for your journey.</p>
        </div>
    </div>
</section>

<!-- Glass search form -->
<div class="bg-white/80 backdrop-blur-md rounded-2xl shadow-xl border border-white/50 p-6 mb-8">
    <form method="GET" action="flight_results.php" id="flightSearchForm" onsubmit="return validateFlightSearch()" autocomplete="off">
        <!-- Trip type: pill buttons -->
        <div class="flex gap-2 mb-6">
            <label class="cursor-pointer">
                <input type="radio" name="trip_type" value="one-way" <?php echo $trip_type === 'one-way' ? 'checked' : ''; ?> class="sr-only peer" onchange="toggleReturnDate('one-way')">
                <span class="inline-block px-5 py-2.5 rounded-full text-sm font-medium border-2 peer-checked:bg-[#800000] peer-checked:border-[#800000] peer-checked:text-white border-gray-300 text-gray-700 hover:border-gray-400 transition">One Way</span>
            </label>
            <label class="cursor-pointer">
                <input type="radio" name="trip_type" value="round-trip" <?php echo $trip_type === 'round-trip' ? 'checked' : ''; ?> class="sr-only peer" onchange="toggleReturnDate('round-trip')">
                <span class="inline-block px-5 py-2.5 rounded-full text-sm font-medium border-2 peer-checked:bg-[#800000] peer-checked:border-[#800000] peer-checked:text-white border-gray-300 text-gray-700 hover:border-gray-400 transition">Round Trip</span>
            </label>
        </div>
        <!-- Main row: From | swap | To | Departure | Return | Search -->
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="relative md:col-span-2">
                <label class="block text-xs font-medium text-gray-500 mb-1">From</label>
                <input type="text" 
                       id="flight_origin_input"
                       name="flight_origin" 
                       value="<?php echo htmlspecialchars($flight_origin ?? ''); ?>" 
                       autocomplete="off"
                       required
                       class="w-full px-3 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                       placeholder="e.g. Manila (MNL)"
                       oninput="filterSuggestions('origin', this.value)"
                       onfocus="showSuggestions('origin', this.value)"
                       onblur="hideSuggestions('origin')">
                <div id="origin_suggestions" class="hidden absolute z-20 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto"></div>
            </div>
            <div class="flex justify-center md:col-span-1 items-end pb-2">
                <button type="button" onclick="swapOriginDestination()" class="w-10 h-10 rounded-full bg-red-100 hover:bg-red-200 text-[#800000] flex items-center justify-center transition" title="Swap origin and destination" aria-label="Swap">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </button>
            </div>
            <div class="relative md:col-span-2">
                <label class="block text-xs font-medium text-gray-500 mb-1">To</label>
                <input type="text" 
                       id="flight_destination_input"
                       name="flight_destination" 
                       value="<?php echo htmlspecialchars($flight_destination ?? ''); ?>" 
                       autocomplete="off"
                       class="w-full px-3 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                       placeholder="e.g. Cebu (CEB)"
                       oninput="filterSuggestions('destination', this.value)"
                       onfocus="showSuggestions('destination', this.value)"
                       onblur="hideSuggestions('destination')">
                <div id="destination_suggestions" class="hidden absolute z-20 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg max-h-60 overflow-y-auto"></div>
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-gray-500 mb-1">Departure</label>
                <input type="date" name="flight_date_from" id="flight_date_from" value="<?php echo htmlspecialchars($flight_date_from ?? ''); ?>" 
                       class="w-full px-3 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div id="return_date_container" class="md:col-span-2" style="display: <?php echo $trip_type === 'round-trip' ? 'block' : 'none'; ?>;">
                <label class="block text-xs font-medium text-gray-500 mb-1">Return</label>
                <input type="date" name="flight_date_to" value="<?php echo htmlspecialchars($flight_date_to ?? ''); ?>" 
                       class="w-full px-3 py-2.5 bg-white border border-gray-300 rounded-lg text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div class="md:col-span-2 flex flex-col gap-2">
                <label class="block text-xs font-medium text-gray-500 mb-1">&nbsp;</label>
                <button type="submit" class="w-full h-[42px] bg-[#800000] hover:bg-[#660000] text-white rounded-lg font-semibold flex items-center justify-center gap-2 transition" title="Search flights">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    Search
                </button>
            </div>
        </div>
        <!-- Passenger & Class row -->
        <div class="mt-4 pt-4 border-t border-gray-200/80 flex flex-wrap items-center gap-4">
            <div class="relative">
                <button type="button" id="passenger_toggle_btn" class="px-4 py-2 bg-white/90 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 flex items-center gap-2">
                    <span id="passenger_summary">
                        <?php 
                        $total = $adult_qty + $child_qty + $infant_qty;
                        $summary = $total . ' Passenger' . ($total > 1 ? 's' : '') . ', ' . $selected_travel_class;
                        echo htmlspecialchars($summary);
                        ?>
                    </span>
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <!-- Passenger Selection Dropdown -->
                <div id="passenger_modal" class="hidden absolute z-50 left-0 mt-1 w-80 bg-white border border-gray-300 rounded-xl shadow-xl">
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
    </form>
</div>

<!-- Note: Search results now appear on flight_results.php -->
<?php if (false): // Removed inline results - redirect to flight_results.php instead ?>
    <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-xl font-bold text-gray-800">
                        <?php echo $trip_type === 'round-trip' ? 'Outbound Flights' : 'Available Flights'; ?>
                    </h2>
                    <p class="text-gray-600 text-sm mt-1">
                        Found <?php echo count($flights); ?> flight(s)
                        <?php if ($flight_origin || $flight_destination): ?>
                            from <?php echo htmlspecialchars($flight_origin ?: 'Any'); ?> to <?php echo htmlspecialchars($flight_destination ?: 'Any'); ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
        
        <?php if (empty($flights)): ?>
            <div class="p-8 text-center">
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                    <p class="text-yellow-800 font-semibold mb-2">No flights found for your search criteria.</p>
                    <p class="text-yellow-700 text-sm mb-2">
                        Search: Origin="<?php echo htmlspecialchars($flight_origin ?: 'Any'); ?>", 
                        Destination="<?php echo htmlspecialchars($flight_destination ?: 'Any'); ?>"
                    </p>
                    <p class="text-yellow-700 text-sm">
                        <?php 
                        $totalFlights = count($flightModel->readAll(null, null, null, null));
                        if ($totalFlights === 0): 
                        ?>
                            <strong>No flights in database.</strong> 
                            <a href="../admin/seed_flights.php" target="_blank" class="text-indigo-600 hover:underline font-semibold">
                                Add Philippines flights →
                            </a>
                        <?php else: ?>
                            Try adjusting your search terms or <a href="flights.php" class="text-indigo-600 hover:underline">clear filters</a> to see all <?php echo $totalFlights; ?> flights.
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        <?php else: ?>
            <div class="divide-y divide-gray-200">
                <?php foreach ($flights as $flight): ?>
                    <?php
                    $sanitized_airline = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($flight['airline']));
                    $airline_image_path = __DIR__ . '/../storage/airlines/airline_' . $sanitized_airline . '.jpg';
                    $airline_image_url = file_exists($airline_image_path) ? '../storage/airlines/airline_' . $sanitized_airline . '.jpg' : null;
                    ?>
                    <div class="p-6 hover:bg-gray-50 border-l-4 border-indigo-500">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-3">
                                    <?php if ($airline_image_url): ?>
                                        <img src="<?php echo htmlspecialchars($airline_image_url); ?>" alt="<?php echo htmlspecialchars($flight['airline']); ?>" class="w-12 h-12 object-contain">
                                    <?php else: ?>
                                        <span class="text-2xl">✈️</span>
                                    <?php endif; ?>
                                    <div>
                                        <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($flight['airline']); ?></h3>
                                        <p class="text-sm text-gray-600">Flight ID: <?php echo $flight['flight_id']; ?></p>
                                        <?php if ($trip_type === 'round-trip'): ?>
                                            <span class="inline-block mt-1 px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded">Outbound</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mt-4">
                                    <div>
                                        <p class="text-xs text-gray-500 uppercase">From (Departure)</p>
                                        <p class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($flight['origin']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-500 uppercase">To (Destination)</p>
                                        <p class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($flight['destination']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-500 uppercase">Departure</p>
                                        <p class="text-sm font-semibold text-gray-800">
                                            <?php echo date('M d, Y', strtotime($flight['departure_date'])); ?>
                                        </p>
                                        <p class="text-xs text-gray-600">
                                            <?php echo date('H:i', strtotime($flight['departure_date'])); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="ml-6">
                                <button onclick="selectFlight(<?php echo $flight['flight_id']; ?>, '<?php echo htmlspecialchars($flight['airline']); ?>', '<?php echo htmlspecialchars($flight['origin']); ?>', '<?php echo htmlspecialchars($flight['destination']); ?>', '<?php echo date('M d, Y H:i', strtotime($flight['departure_date'])); ?>')" 
                                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-medium">
                                    Select <?php echo $trip_type === 'round-trip' ? 'Outbound' : 'Flight'; ?>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Return Flights Results (Round Trip) -->
    <?php if ($trip_type === 'round-trip' && !empty($return_flights)): ?>
        <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Return Flights</h2>
                <p class="text-gray-600 text-sm mt-1">Found <?php echo count($return_flights); ?> return flight(s)</p>
            </div>
            <div class="divide-y divide-gray-200">
                <?php foreach ($return_flights as $return_flight): ?>
                    <?php
                    $sanitized_airline = preg_replace('/[^a-zA-Z0-9_-]/', '_', strtolower($return_flight['airline']));
                    $airline_image_path = __DIR__ . '/../storage/airlines/airline_' . $sanitized_airline . '.jpg';
                    $airline_image_url = file_exists($airline_image_path) ? '../storage/airlines/airline_' . $sanitized_airline . '.jpg' : null;
                    ?>
                    <div class="p-6 hover:bg-gray-50 border-l-4 border-green-500">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-3">
                                    <?php if ($airline_image_url): ?>
                                        <img src="<?php echo htmlspecialchars($airline_image_url); ?>" alt="<?php echo htmlspecialchars($return_flight['airline']); ?>" class="w-12 h-12 object-contain">
                                    <?php else: ?>
                                        <span class="text-2xl">✈️</span>
                                    <?php endif; ?>
                                    <div>
                                        <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($return_flight['airline']); ?></h3>
                                        <p class="text-sm text-gray-600">Flight ID: <?php echo $return_flight['flight_id']; ?></p>
                                        <span class="inline-block mt-1 px-2 py-1 text-xs bg-green-100 text-green-800 rounded">Return</span>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mt-4">
                                    <div>
                                        <p class="text-xs text-gray-500 uppercase">From (Departure)</p>
                                        <p class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($return_flight['origin']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-500 uppercase">To (Destination)</p>
                                        <p class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($return_flight['destination']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-500 uppercase">Departure</p>
                                        <p class="text-sm font-semibold text-gray-800">
                                            <?php echo date('M d, Y', strtotime($return_flight['departure_date'])); ?>
                                        </p>
                                        <p class="text-xs text-gray-600">
                                            <?php echo date('H:i', strtotime($return_flight['departure_date'])); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="ml-6">
                                <button onclick="selectReturnFlight(<?php echo $return_flight['flight_id']; ?>, '<?php echo htmlspecialchars($return_flight['airline']); ?>', '<?php echo htmlspecialchars($return_flight['origin']); ?>', '<?php echo htmlspecialchars($return_flight['destination']); ?>', '<?php echo date('M d, Y H:i', strtotime($return_flight['departure_date'])); ?>')" 
                                        class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium">
                                    Select Return
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php elseif ($trip_type === 'round-trip' && empty($return_flights) && !empty($flights)): ?>
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
            <p class="text-yellow-800 text-sm">
                <strong>Note:</strong> No return flights found for the selected dates. Please adjust your return date or search separately.
            </p>
        </div>
    <?php endif; ?>
<?php endif; ?>


<!-- Booking Modal/Form (Same as book.php) -->
<div id="bookingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h2 class="text-2xl font-bold text-gray-800">Complete Your Booking</h2>
                <button onclick="closeBookingModal()" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
            </div>
        </div>
        <form method="POST" action="book.php" class="p-6" autocomplete="off">
            <input type="hidden" name="action" value="create_booking">
            <input type="hidden" name="flight_id" id="booking_flight_id" value="">
            <input type="hidden" name="return_flight_id" id="booking_return_flight_id" value="">
            <input type="hidden" name="hotel_id" id="booking_hotel_id" value="">
            <input type="hidden" name="car_id" id="booking_car_id" value="">
            <input type="hidden" name="passenger_type" id="booking_passenger_type" value="Adult">
            <input type="hidden" name="travel_class" id="booking_travel_class" value="Economy">
            
            <!-- Selected Services Summary -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Selected Services</h3>
                <div id="selectedServices" class="space-y-3">
                    <!-- Selected items will be displayed here -->
                </div>
                
                <!-- Passenger Information -->
                <div class="mt-4 p-4 bg-gray-50 rounded-lg">
                    <p class="text-sm font-semibold text-gray-700 mb-2">Passenger Details</p>
                    <p class="text-sm text-gray-600" id="booking_passenger_info">-</p>
                </div>
            </div>

            <!-- Booking Type -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Booking Type *</label>
                <select name="booking_type" id="booking_type" required 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">Select Booking Type</option>
                    <option value="flight">Flight Only</option>
                    <option value="package">Package (Round Trip)</option>
                </select>
            </div>

            <!-- Booking Date -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">Booking Date *</label>
                <input type="datetime-local" name="booking_date" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       value="<?php echo date('Y-m-d\TH:i'); ?>">
                <p class="text-xs text-gray-500 mt-1">Select the date and time for this booking</p>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end space-x-4">
                <button type="button" onclick="closeBookingModal()" 
                        class="px-6 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-medium">
                    Confirm Booking
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Airport autocomplete: type city name or code (e.g. manila or MNL) to get "Manila (MNL)"
const availableCities = <?php echo json_encode($all_cities); ?>;

// Selected items storage
let selectedItems = {
    flight: null,
    returnFlight: null
};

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
        
        // Update total
        const newLapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
        const newSeatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
        const infantQtyInput = document.getElementById('infant_qty');
        if (infantQtyInput) {
            infantQtyInput.value = newLapQty + newSeatQty;
        }
        
        alert('Total infants (lap + seat) cannot exceed the number of adults (' + adultQty + '). Quantities have been adjusted.');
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
    
    // Update hidden infant_qty input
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

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Update total infant_qty from lap + seat
    const lapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
    const infantQtyInput = document.getElementById('infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = lapQty + seatQty;
    }
    
    // Ensure infant type values are updated before form submission
    const searchForm = document.querySelector('form[action="flight_results.php"]');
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
    
    // Match by city name or airport code (e.g. "manila" or "mnl" -> "Manila (MNL)")
    const filtered = availableCities.filter(city => 
        city.toLowerCase().includes(searchLower)
    );
    
    if (filtered.length === 0) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    // Display suggestions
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
    // Delay to allow click events to fire
    setTimeout(() => {
        const suggestionsId = type === 'origin' ? 'origin_suggestions' : 'destination_suggestions';
        document.getElementById(suggestionsId).classList.add('hidden');
    }, 200);
}

function selectFlight(flightId, airline, origin, destination, departureDate) {
    selectedItems.flight = { 
        id: flightId, 
        airline: airline, 
        origin: origin, 
        destination: destination,
        departureDate: departureDate || ''
    };
    updateBookingModal();
}

function selectReturnFlight(flightId, airline, origin, destination, departureDate) {
    selectedItems.returnFlight = { 
        id: flightId, 
        airline: airline, 
        origin: origin, 
        destination: destination,
        departureDate: departureDate || ''
    };
    updateBookingModal();
}

function updateBookingModal() {
    const modal = document.getElementById('bookingModal');
    const servicesDiv = document.getElementById('selectedServices');
    const flightInput = document.getElementById('booking_flight_id');
    const returnFlightInput = document.getElementById('booking_return_flight_id');
    const typeSelect = document.getElementById('booking_type');

    // Clear previous content
    servicesDiv.innerHTML = '';
    
    // Update hidden inputs
    flightInput.value = selectedItems.flight ? selectedItems.flight.id : '';
    returnFlightInput.value = selectedItems.returnFlight ? selectedItems.returnFlight.id : '';
    
    // Update passenger inputs
    const passengerType = document.getElementById('booking_passenger_type');
    const travelClass = document.getElementById('booking_travel_class');
    const passengerInfo = document.getElementById('booking_passenger_info');
    
    if (passengerType && passengerInfo) {
        const formPassengerType = document.getElementById('form_passenger_type')?.value || 'Adult';
        const formTravelClass = document.getElementById('form_travel_class')?.value || 'Economy';
        
        passengerType.value = formPassengerType;
        travelClass.value = formTravelClass;
        
        // Display passenger info
        const infoText = `1 ${formPassengerType} • ${formTravelClass}`;
        passengerInfo.textContent = infoText;
    }
    
    // Display selected services
    if (selectedItems.flight) {
        const flightDiv = document.createElement('div');
        flightDiv.className = 'bg-blue-50 p-4 rounded-lg mb-3';
        flightDiv.innerHTML = `
            <div class="flex justify-between items-center">
                <div>
                    <p class="font-semibold text-blue-900">✈️ Outbound Flight</p>
                    <p class="text-sm text-blue-700">${selectedItems.flight.airline}</p>
                    <p class="text-sm text-blue-700">${selectedItems.flight.origin} → ${selectedItems.flight.destination}</p>
                    <p class="text-xs text-blue-600 mt-1">${selectedItems.flight.departureDate || ''}</p>
                </div>
                <button type="button" onclick="removeFlight()" class="text-red-600 hover:text-red-800">Remove</button>
            </div>
        `;
        servicesDiv.appendChild(flightDiv);
    }
    
    if (selectedItems.returnFlight) {
        const returnFlightDiv = document.createElement('div');
        returnFlightDiv.className = 'bg-green-50 p-4 rounded-lg mb-3';
        returnFlightDiv.innerHTML = `
            <div class="flex justify-between items-center">
                <div>
                    <p class="font-semibold text-green-900">✈️ Return Flight</p>
                    <p class="text-sm text-green-700">${selectedItems.returnFlight.airline}</p>
                    <p class="text-sm text-green-700">${selectedItems.returnFlight.origin} → ${selectedItems.returnFlight.destination}</p>
                    <p class="text-xs text-green-600 mt-1">${selectedItems.returnFlight.departureDate || ''}</p>
                </div>
                <button type="button" onclick="removeReturnFlight()" class="text-red-600 hover:text-red-800">Remove</button>
            </div>
        `;
        servicesDiv.appendChild(returnFlightDiv);
    }
    
    // Auto-set booking type
    if (selectedItems.flight && selectedItems.returnFlight) {
        typeSelect.value = 'package'; // Round trip is treated as package
    } else if (selectedItems.flight) {
        typeSelect.value = 'flight';
    }
    
    // Show modal if at least one item is selected
    if (selectedItems.flight || selectedItems.returnFlight) {
        modal.classList.remove('hidden');
    }
}

function removeFlight() {
    selectedItems.flight = null;
    updateBookingModal();
}

function removeReturnFlight() {
    selectedItems.returnFlight = null;
    updateBookingModal();
}

function closeBookingModal() {
    const modal = document.getElementById('bookingModal');
    modal.classList.add('hidden');
}

function toggleReturnDate(tripType) {
    const returnDateContainer = document.getElementById('return_date_container');
    if (tripType === 'round-trip') {
        returnDateContainer.style.display = 'block';
    } else {
        returnDateContainer.style.display = 'none';
    }
}

function swapOriginDestination() {
    const origin = document.getElementById('flight_origin_input');
    const dest = document.getElementById('flight_destination_input');
    if (!origin || !dest) return;
    var o = origin.value;
    origin.value = dest.value;
    dest.value = o;
}

// Validate flight search - origin/destination must be selected from list with code (e.g. Manila (MNL))
function validateFlightSearch() {
    // Update total infant_qty before form submission
    const lapQty = parseInt(document.getElementById('infant_lap_qty')?.value) || 0;
    const seatQty = parseInt(document.getElementById('infant_seat_qty')?.value) || 0;
    const infantQtyInput = document.getElementById('infant_qty');
    if (infantQtyInput) {
        infantQtyInput.value = lapQty + seatQty;
    }
    
    const origin = document.getElementById('flight_origin_input').value.trim();
    const dest = document.getElementById('flight_destination_input').value.trim();
    
    if (!origin) {
        alert('Please enter a departure location (From). Type city or code and select from the list (e.g. Manila (MNL)).');
        return false;
    }
    
    const validList = availableCities.map(c => c.toLowerCase());
    if (!validList.includes(origin.toLowerCase())) {
        alert('Please select an airport from the list with code. Type e.g. "manila" or "MNL" and choose "Manila (MNL)" from the dropdown.');
        document.getElementById('flight_origin_input').focus();
        return false;
    }
    if (dest && !validList.includes(dest.toLowerCase())) {
        alert('Please select a destination from the list with code. Type e.g. "cebu" or "CEB" and choose "Cebu (CEB)" from the dropdown.');
        document.getElementById('flight_destination_input').focus();
        return false;
    }
    
    return true;
}

// Close modal when clicking outside
document.getElementById('bookingModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeBookingModal();
    }
});
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

