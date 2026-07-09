<?php
/**
 * Hotel Search Results Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Displays hotel search results in a dedicated results page.
 * Allows editing search criteria and booking hotels.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Hotel Search Results';

require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../includes/map_helpers.php';

$hotelModel = new Hotel();
$bookingModel = new BookingItem();

// Get search parameters from URL
$stay_type = isset($_GET['stay_type']) ? $_GET['stay_type'] : 'overnight';
$hotel_location = isset($_GET['hotel_location']) ? trim($_GET['hotel_location']) : null;
$check_in = isset($_GET['check_in']) && $_GET['check_in'] !== '' ? $_GET['check_in'] : date('Y-m-d');
$check_out = isset($_GET['check_out']) && $_GET['check_out'] !== '' ? $_GET['check_out'] : date('Y-m-d', strtotime('+1 day'));
$rooms = isset($_GET['rooms']) ? (int)$_GET['rooms'] : 1;
$adults = isset($_GET['adults']) ? (int)$_GET['adults'] : 1;
$children = isset($_GET['children']) ? (int)$_GET['children'] : 0;

// Search filters for hotels
$hotel_price_min = isset($_GET['hotel_price_min']) ? (float)$_GET['hotel_price_min'] : null;
$hotel_price_max = isset($_GET['hotel_price_max']) ? (float)$_GET['hotel_price_max'] : null;
$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'low_to_high'; // Default to low to high

// Fetch hotels based on search
$hotels = [];
if ($hotel_location || $hotel_price_min || $hotel_price_max) {
    $hotels = $hotelModel->readAll($hotel_location, $hotel_price_min, $hotel_price_max);
} else {
    // If no search criteria, show all hotels
    $hotels = $hotelModel->readAll();
}

// Sort hotels based on selected option
if (!empty($hotels)) {
    switch ($sort_by) {
        case 'low_to_high':
            usort($hotels, function($a, $b) {
                return ($a['price'] ?? 0) <=> ($b['price'] ?? 0);
            });
            break;
        case 'high_to_low':
            usort($hotels, function($a, $b) {
                return ($b['price'] ?? 0) <=> ($a['price'] ?? 0);
            });
            break;
        case 'rating_high_to_low':
            // Sort by rating (we'll use a random rating for now since hotels don't have ratings in DB)
            usort($hotels, function($a, $b) {
                // Generate consistent "rating" based on hotel_id for sorting (capped at 10)
                $rating_a = min(10, 7.5 + (($a['hotel_id'] ?? 0) % 30) / 10);
                $rating_b = min(10, 7.5 + (($b['hotel_id'] ?? 0) % 30) / 10);
                return $rating_b <=> $rating_a;
            });
            break;
    }
}

// Pagination for hotels
$items_per_page = 10;
$current_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$total_hotels = count($hotels);
$total_pages_hotels = ceil($total_hotels / $items_per_page);
$offset_hotels = ($current_page - 1) * $items_per_page;
$paginated_hotels = array_slice($hotels, $offset_hotels, $items_per_page);

// Get unique values for filter dropdowns (city-only suggestions, no airport codes)
$all_hotels = $hotelModel->readAll();
$unique_locations = array_unique(array_column($all_hotels, 'location'));
$philippine_airports = ['Manila (MNL)', 'Cebu (CEB)', 'Davao (DVO)', 'Boracay (MPH)', 'Puerto Princesa (PPS)', 'Iloilo (ILO)', 'Bacolod (BCD)', 'Clark (CRK)', 'General Santos (GES)', 'Cagayan de Oro (CGY)', 'Zamboanga (ZAM)', 'Legazpi (DRP)', 'Naga (WNP)', 'Tacloban (TAC)', 'Kalibo (KLO)', 'Tagbilaran (TAG)', 'Dumaguete (DGT)', 'Butuan (BXU)', 'Surigao (SUG)', 'Roxas (RXS)', 'Laoag (LAO)', 'Tuguegarao (TUG)', 'Cauayan (CYZ)', 'San Jose (SJI)', 'Busuanga (USU)', 'El Nido (ENI)', 'Siargao (IAO)', 'Bohol (TAG)', 'Camiguin (CGM)', 'Cotabato (CBO)'];
$city_names = array_map(function($a) { return preg_replace('/\s*\([^)]+\)\s*$/', '', $a); }, $philippine_airports);
$airport_names = ['Ninoy Aquino International Airport', 'Mactan-Cebu International Airport', 'Francisco Bangoy International Airport', 'Godofredo P. Ramos Airport', 'Puerto Princesa International Airport', 'Iloilo International Airport', 'Bacolod-Silay Airport', 'Clark International Airport', 'General Santos International Airport', 'Laguindingan Airport', 'Zamboanga International Airport', 'Daraga Airport', 'Naga Airport', 'Daniel Z. Romualdez Airport', 'Kalibo International Airport', 'Tagbilaran Airport', 'Sibulan Airport', 'Butuan Airport', 'Surigao Airport', 'Roxas Airport', 'Laoag International Airport', 'Tuguegarao Airport', 'Cauayan Airport', 'San Jose Airport', 'Francisco B. Reyes Airport', 'El Nido Airport', 'Sayak Airport', 'Camiguin Airport', 'Cotabato Airport'];
$unique_locations = array_values(array_unique(array_merge($unique_locations, $city_names, $airport_names)));
$unique_locations = array_values(array_filter($unique_locations, function($loc) {
    return strpos($loc, ' (') === false; // City only, no "Manila (MNL)"
}));
sort($unique_locations);

// Return-to package/flight+hotel: when user came from flight_hotel_results or package_results to choose a hotel
$return_to = isset($_GET['return_to']) ? trim($_GET['return_to']) : '';
$return_params = isset($_GET['return_params']) ? trim($_GET['return_params']) : '';
$is_return_flow = ($return_to === 'flight_hotel_results' || $return_to === 'package_results') && $return_params !== '';

// Handle booking creation
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_booking') {
    $booking_type = trim($_POST['booking_type'] ?? '');
    $booking_date_raw = trim($_POST['booking_date'] ?? '');
    $hotel_id = !empty($_POST['hotel_id']) ? (int)$_POST['hotel_id'] : null;
    
    if (empty($booking_type)) {
        $error = 'Please select a booking type.';
    } elseif (empty($booking_date_raw)) {
        $error = 'Please select a booking date.';
    } elseif (!$hotel_id) {
        $error = 'Please select a hotel.';
    } else {
        $booking_date = date('Y-m-d H:i:s', strtotime($booking_date_raw));
        
        $bookingModel->booking_type = $booking_type;
        $bookingModel->booking_date = $booking_date;
        $bookingModel->status = 'pending';
        $bookingModel->student_id = $student_id;
        $bookingModel->flight_id = null;
        $bookingModel->hotel_id = $hotel_id;
        $bookingModel->car_id = null;
        $bookingModel->grade = null;
        $bookingModel->remarks = "Rooms: {$rooms} | Adults: {$adults} | Children: {$children}";
        $bookingModel->graded_by = null;
        
        if ($bookingModel->create()) {
            header('Location: bookings.php?booking_success=1&bookings=1');
            exit();
        } else {
            $error = 'Failed to create booking. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/student_header.php';
?>

<!-- Progress Bar -->
<div class="mb-8">
    <div class="flex items-center justify-center mb-4">
        <div class="flex items-center space-x-2">
            <!-- Step 1: Search Hotel -->
            <div class="flex items-center">
                <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                    ✓
                </div>
                <span class="ml-2 text-sm font-medium text-gray-600">Search Hotel</span>
            </div>
            <div class="w-12 h-1 bg-indigo-600"></div>
            
            <!-- Step 2: Hotel Results -->
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                    2
                </div>
                <span class="ml-2 font-medium text-indigo-600">Hotel Results</span>
            </div>
            <div class="w-12 h-1 bg-gray-300"></div>
            
            <!-- Step 3: Room Selection -->
            <div class="flex items-center">
                <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                    3
                </div>
                <span class="ml-2 text-sm font-medium text-gray-600">Room Selection</span>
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
            <div class="w-12 h-1 bg-gray-300"></div>
            
            <!-- Step 7: Hotel Voucher -->
            <div class="flex items-center">
                <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                    7
                </div>
                <span class="ml-2 text-sm font-medium text-gray-600">Hotel Voucher</span>
            </div>
        </div>
    </div>
</div>

<?php if ($is_return_flow): ?>
<div class="mb-4 p-4 bg-indigo-50 border border-indigo-200 rounded-lg text-indigo-800 text-sm">
    Select a hotel for your <?php echo $return_to === 'package_results' ? 'package' : 'Flight + Hotel'; ?> booking. After you choose a room, you’ll return to the results page.
</div>
<?php endif; ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Hotel Search Results</h1>
        <p class="text-gray-600"><?php echo count($hotels); ?> properties found<?php echo $hotel_location ? ' in ' . htmlspecialchars($hotel_location) : ''; ?></p>
    </div>
    <button type="button" id="editSearchToggle" class="inline-flex items-center gap-2 px-4 py-2 border border-indigo-600 text-indigo-600 hover:bg-indigo-50 rounded-lg font-medium transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
        Edit Search
    </button>
</div>

<!-- Edit Search Panel (collapsible) -->
<div id="editSearchPanel" class="hidden mb-3 bg-white rounded-lg shadow-md p-4 border border-indigo-100">
    <h3 class="text-base font-bold text-gray-800 mb-2">Modify your search</h3>
    <form method="GET" action="hotel_results.php" class="space-y-3" onsubmit="return validateHotelSearchResults()" autocomplete="off">
        <?php if ($is_return_flow): ?>
        <input type="hidden" name="return_to" value="<?php echo htmlspecialchars($return_to); ?>">
        <input type="hidden" name="return_params" value="<?php echo htmlspecialchars($return_params); ?>">
        <?php endif; ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
            <!-- Location -->
            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-1">Location</label>
                <input type="text" name="hotel_location" 
                       id="hotel_location_results"
                       value="<?php echo htmlspecialchars($hotel_location ?? ''); ?>"
                       placeholder="e.g. Manila, Cebu, etc."
                       autocomplete="off"
                       required
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       oninput="filterHotelSuggestionsResults(this.value)"
                       onfocus="if(this.value.trim()) filterHotelSuggestionsResults(this.value)"
                       onblur="setTimeout(function(){document.getElementById('hotel_suggestions_results').classList.add('hidden');}, 200)">
                <div id="hotel_suggestions_results" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto"></div>
            </div>
            
            <!-- Check-in Date -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Check-in</label>
                <?php if ($stay_type === 'dayuse'): ?>
                    <input type="date" name="check_in" 
                           value="<?php echo htmlspecialchars($check_in); ?>"
                           min="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_in); ?>">
                    <input type="hidden" name="stay_type" value="dayuse">
                <?php else: ?>
                    <input type="date" name="check_in" 
                           value="<?php echo htmlspecialchars($check_in); ?>"
                           min="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <input type="hidden" name="stay_type" value="overnight">
                <?php endif; ?>
            </div>
            
            <!-- Check-out Date -->
            <?php if ($stay_type !== 'dayuse'): ?>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Check-out</label>
                <input type="date" name="check_out" 
                       value="<?php echo htmlspecialchars($check_out); ?>"
                       min="<?php echo $check_in ? date('Y-m-d', strtotime($check_in . ' +1 day')) : date('Y-m-d', strtotime('+1 day')); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <?php endif; ?>
            
            <!-- Guests & Rooms -->
            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-1">Guests & Rooms</label>
                <button type="button" onclick="toggleGuestRoomSelectorResults()" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-left flex items-center justify-between">
                    <span id="guest_room_display_results" class="text-sm font-medium text-gray-700">
                        <?php echo $adults . ' adult' . ($adults != 1 ? 's' : '') . ', ' . $rooms . ' room' . ($rooms != 1 ? 's' : ''); ?>
                    </span>
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>
            
                <!-- Guest/Room Selector Popup -->
                <div id="guest_room_selector_results" class="hidden absolute z-50 mt-2 w-full bg-white border border-gray-300 rounded-lg shadow-lg overflow-hidden">
                    <!-- Purple Header -->
                    <div class="bg-purple-600 text-white px-4 py-3 flex items-center justify-between">
                        <h3 class="font-bold text-base">Guests & Rooms</h3>
                        <div class="border border-purple-400 rounded p-1">
                            <span class="text-white text-xs">▼</span>
                        </div>
                    </div>
                    
                    <!-- Light Purple Selection Display -->
                    <div class="bg-purple-100 px-4 py-3 flex items-center space-x-3">
                        <div class="bg-purple-600 rounded-full p-2 flex items-center justify-center">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </div>
                        <div id="guest_room_summary_results" class="flex-1">
                            <div class="font-bold text-gray-800 text-base">
                                <?php echo $adults . ' adult' . ($adults != 1 ? 's' : ''); ?>
                            </div>
                            <div class="text-sm text-gray-600 font-normal">
                                <?php echo $rooms . ' room' . ($rooms != 1 ? 's' : ''); ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- White Panel with Input Fields -->
                    <div class="bg-white p-4 space-y-4 rounded-b-lg">
                        <!-- Rooms -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Room</label>
                            <div class="flex items-center space-x-3">
                                <button type="button" onclick="adjustRoomsResults(-1)" 
                                        class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">-</button>
                                <span id="room_count_results" class="w-12 text-center font-semibold text-gray-800 text-base"><?php echo $rooms; ?></span>
                                <button type="button" onclick="adjustRoomsResults(1)" 
                                        class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">+</button>
                            </div>
                            <input type="hidden" name="rooms" id="rooms_input_results" value="<?php echo $rooms; ?>">
                        </div>

                        <!-- Adults -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Adult</label>
                            <p class="text-xs text-gray-500 mb-2">Ages 18 or above</p>
                            <div class="flex items-center space-x-3">
                                <button type="button" onclick="adjustAdultsResults(-1)" 
                                        class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">-</button>
                                <span id="adult_count_results" class="w-12 text-center font-semibold text-gray-800 text-base"><?php echo $adults; ?></span>
                                <button type="button" onclick="adjustAdultsResults(1)" 
                                        class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">+</button>
                            </div>
                            <input type="hidden" name="adults" id="adults_input_results" value="<?php echo $adults; ?>">
                        </div>

                        <!-- Children -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Children</label>
                            <p class="text-xs text-gray-500 mb-2">Ages 0-17</p>
                            <div class="flex items-center space-x-3">
                                <button type="button" onclick="adjustChildrenResults(-1)" 
                                        class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">-</button>
                                <span id="children_count_results" class="w-12 text-center font-semibold text-gray-800 text-base"><?php echo $children; ?></span>
                                <button type="button" onclick="adjustChildrenResults(1)" 
                                        class="w-10 h-10 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100 text-gray-700 font-semibold text-lg">+</button>
                            </div>
                            <input type="hidden" name="children" id="children_input_results" value="<?php echo $children; ?>">
                        </div>

                        <!-- Purple Done Button -->
                        <div class="pt-2">
                            <button type="button" onclick="closeGuestRoomSelectorResults()" 
                                    class="w-full bg-purple-600 hover:bg-purple-700 text-white px-4 py-3 rounded-lg font-bold">
                                Done
                            </button>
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

<!-- Main Content: Filters + Results -->
<div class="flex flex-col lg:flex-row gap-6 items-start">
    <!-- Left Sidebar: Filters -->
    <div class="lg:w-64">
        <div class="bg-white rounded-lg shadow-md p-3 sticky top-4">
            <h3 class="font-bold text-gray-800 mb-2">Filters</h3>
            
            <!-- Budget Filter -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Price per room per night (₱)</label>
                <div class="space-y-1">
                    <div class="flex items-center space-x-2">
                        <input type="number" name="hotel_price_min" 
                               value="<?php echo htmlspecialchars($hotel_price_min ?? ''); ?>"
                               placeholder="Min" 
                               class="w-full px-2 py-1 border border-gray-300 rounded text-sm">
                        <span>-</span>
                        <input type="number" name="hotel_price_max" 
                               value="<?php echo htmlspecialchars($hotel_price_max ?? ''); ?>"
                               placeholder="Max" 
                               class="w-full px-2 py-1 border border-gray-300 rounded text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-1 text-xs">
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['hotel_price_min' => 0, 'hotel_price_max' => 1000])); ?>" 
                           class="text-blue-600 hover:underline">₱0 - ₱1,000</a>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['hotel_price_min' => 1000, 'hotel_price_max' => 1500])); ?>" 
                           class="text-blue-600 hover:underline">₱1,000 - ₱1,500</a>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['hotel_price_min' => 1500, 'hotel_price_max' => 2500])); ?>" 
                           class="text-blue-600 hover:underline">₱1,500 - ₱2,500</a>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['hotel_price_min' => 2500, 'hotel_price_max' => 4000])); ?>" 
                           class="text-blue-600 hover:underline">₱2,500 - ₱4,000</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Section: Hotel Listings -->
    <div class="lg:w-3/4">
        <!-- Results Header -->
        <div class="bg-white rounded-lg shadow-md p-4 mb-4">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-lg font-bold text-gray-800"><?php echo count($hotels); ?> properties found</h2>
                    <?php if ($hotel_location): ?>
                        <p class="text-sm text-gray-600">in <?php echo htmlspecialchars($hotel_location); ?></p>
                    <?php endif; ?>
                </div>
                <form method="GET" action="hotel_results.php" style="display: inline;">
                    <?php
                    // Preserve all GET parameters except sort_by
                    foreach ($_GET as $key => $value) {
                        if ($key !== 'sort_by' && $key !== 'page') {
                            echo '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($value) . '">';
                        }
                    }
                    ?>
                    <select name="sort_by" class="px-3 py-2 border border-gray-300 rounded-md text-sm" onchange="this.form.submit()">
                        <option value="low_to_high" <?php echo $sort_by === 'low_to_high' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="high_to_low" <?php echo $sort_by === 'high_to_low' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="rating_high_to_low" <?php echo $sort_by === 'rating_high_to_low' ? 'selected' : ''; ?>>Rating: High to Low</option>
                    </select>
                </form>
            </div>
        </div>

<!-- Error/Success Messages -->
<?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

        <!-- Hotels List -->
        <?php if (empty($hotels)): ?>
            <div class="bg-white rounded-lg shadow-md p-8 text-center text-gray-500">
                <p>No hotels found. Try adjusting your search criteria.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($paginated_hotels as $hotel): 
                    // Generate random rating for display (simulation, capped at 10)
                    $rating = number_format(min(10, 7.5 + (rand(0, 30) / 10)), 1);
                    $reviewCount = rand(50, 500);
                    $hasDiscount = rand(0, 1) === 1;
                    $discountPercent = $hasDiscount ? rand(5, 15) : 0;
                    $originalPrice = $hotel['price'];
                    $discountedPrice = $hasDiscount ? $originalPrice * (1 - $discountPercent / 100) : $originalPrice;
                    $totalPrice = $discountedPrice * 1.12; // Add 12% tax
                ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow">
                        <div class="flex flex-col md:flex-row">
                            <!-- Hotel Image -->
                            <div class="md:w-1/3 h-64 md:h-auto relative">
                                <?php
                                // Get hotel image from file system
                                $image_path = __DIR__ . '/../storage/hotels/hotel_' . $hotel['hotel_id'] . '.jpg';
                                $image_url = file_exists($image_path) 
                                    ? '../storage/hotels/hotel_' . $hotel['hotel_id'] . '.jpg'
                                    : 'https://via.placeholder.com/300x200/E5E7EB/9CA3AF?text=' . urlencode(substr($hotel['hotel_name'], 0, 20));
                                ?>
                                <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                     alt="<?php echo htmlspecialchars($hotel['hotel_name']); ?>"
                                     class="w-full h-full object-cover">
                                <button class="absolute top-2 right-2 bg-white rounded-full p-2 hover:bg-gray-100">
                                    <span class="text-red-500">❤️</span>
                                </button>
                            </div>
                            
                            <!-- Hotel Details -->
                            <div class="md:w-2/3 p-6 flex flex-col justify-between">
                                <div>
                                    <!-- Hotel Name and Rating -->
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <h3 class="text-xl font-bold text-gray-800 mb-1">
                                                <?php echo htmlspecialchars($hotel['hotel_name']); ?>
                                                <?php if (!empty($hotel['category'])): ?>
                                                    <span class="text-yellow-400">
                                                        <?php 
                                                        $stars = '';
                                                        if (strpos($hotel['category'], 'star') !== false) {
                                                            $starCount = (int)substr($hotel['category'], 0, 1);
                                                            $stars = str_repeat('⭐', $starCount);
                                                        } elseif ($hotel['category'] === 'Luxury') {
                                                            $stars = '⭐⭐⭐⭐⭐';
                                                        } elseif ($hotel['category'] === 'Budget') {
                                                            $stars = '⭐';
                                                        }
                                                        echo $stars;
                                                        ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-yellow-400">⭐⭐⭐</span>
                                                <?php endif; ?>
                                            </h3>
                                            <div class="flex items-center space-x-2 mb-2">
                                                <?php if (!empty($hotel['category'])): ?>
                                                    <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm font-semibold">
                                                        <?php echo htmlspecialchars($hotel['category']); ?>
                                                    </span>
                                                <?php endif; ?>
                                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-sm font-semibold">
                                                    <?php echo $rating; ?>/10 <?php echo $rating >= 8 ? 'Very good' : ($rating >= 7 ? 'Good' : 'Fair'); ?>
                                                </span>
                                                <span class="text-sm text-gray-600">
                                                    <?php echo $reviewCount; ?> reviews
                                                </span>
                                            </div>
                                            <?php if (!empty($hotel['description'])): ?>
                                                <p class="text-sm text-gray-700 mb-2"><?php echo htmlspecialchars($hotel['description']); ?></p>
                                            <?php endif; ?>
                                            <div class="flex flex-wrap gap-2 mb-2">
                                                <span class="text-xs text-gray-600">Great service</span>
                                                <span class="text-xs text-gray-600">•</span>
                                                <span class="text-xs text-gray-600">Easy to get around</span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Location -->
                                    <div class="mb-3">
                                        <p class="text-sm text-gray-600">
                                            Near <?php echo htmlspecialchars($hotel['location'] ?? ($hotel['city'] ?? '') . ', ' . ($hotel['country'] ?? '')); ?>, Philippines
                                        </p>
                                        <?php $maps_url = hotel_google_maps_url($hotel); if ($maps_url): ?>
                                            <a href="<?php echo htmlspecialchars($maps_url); ?>" target="_blank" rel="noopener" class="text-blue-600 hover:underline text-xs inline-flex items-center gap-1">📍 View on Google Maps</a>
                                        <?php else: ?>
                                            <span class="text-gray-400 text-xs">Map unavailable</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Hotel Details -->
                                    <div class="mb-3 space-y-2">
                                        <!-- Room Type and Availability -->
                                        <div>
                                            <p class="text-sm text-gray-700">
                                                <span>👥</span> Double Room
                                            </p>
                                            <?php 
                                            // Check room types availability instead of hotel available_rooms
                                            if (!isset($roomTypeModel)) {
                                                require_once __DIR__ . '/../models/RoomType.php';
                                                $roomTypeModel = new RoomType();
                                            }
                                            $hotelRoomTypes = $roomTypeModel->readByHotel($hotel['hotel_id'], true);
                                            if (!empty($hotelRoomTypes)): 
                                            ?>
                                                <p class="text-xs text-gray-600 font-semibold">
                                                    <?php echo count($hotelRoomTypes); ?> room type<?php echo count($hotelRoomTypes) != 1 ? 's' : ''; ?> available
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Check-in/Check-out Times -->
                                        <?php if (!empty($hotel['check_in_time']) || !empty($hotel['check_out_time'])): ?>
                                            <div class="flex items-center space-x-4 text-xs text-gray-600">
                                                <?php if (!empty($hotel['check_in_time'])): ?>
                                                    <span>🕐 Check-in: <?php echo date('g:i A', strtotime($hotel['check_in_time'])); ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($hotel['check_out_time'])): ?>
                                                    <span>🕐 Check-out: <?php echo date('g:i A', strtotime($hotel['check_out_time'])); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Contact Information -->
                                        <?php if (!empty($hotel['phone']) || !empty($hotel['email']) || !empty($hotel['address'])): ?>
                                            <div class="text-xs text-gray-600 space-y-1">
                                                <?php if (!empty($hotel['phone'])): ?>
                                                    <p>📞 <?php echo htmlspecialchars($hotel['phone']); ?></p>
                                                <?php endif; ?>
                                                <?php if (!empty($hotel['email'])): ?>
                                                    <p>✉️ <?php echo htmlspecialchars($hotel['email']); ?></p>
                                                <?php endif; ?>
                                                <?php if (!empty($hotel['address'])): ?>
                                                    <p>📍 <?php echo htmlspecialchars($hotel['address']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <p class="text-xs text-gray-500">Last booked <?php echo rand(1, 24); ?> hrs ago</p>
                                    </div>
                                </div>
                                
                                <!-- Price and Action -->
                                <div class="flex items-end justify-between mt-4 pt-4 border-t border-gray-200">
                                    <div>
                                        <?php if ($hasDiscount): ?>
                                            <div class="mb-1">
                                                <span class="bg-pink-100 text-pink-800 px-2 py-1 rounded text-xs font-semibold">
                                                    Special Discount <?php echo $discountPercent; ?>% off
                                                </span>
                                            </div>
                                            <div class="flex items-baseline space-x-2">
                                                <span class="text-gray-400 line-through text-sm">₱<?php echo number_format($originalPrice, 0); ?></span>
                                                <span class="text-2xl font-bold text-indigo-600">₱<?php echo number_format($discountedPrice, 0); ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-2xl font-bold text-indigo-600">₱<?php echo number_format($originalPrice, 0); ?></span>
                                        <?php endif; ?>
                                        <p class="text-xs text-gray-500 mt-1">Total: ₱<?php echo number_format($totalPrice, 0); ?> (incl. taxes & fees)</p>
                                    </div>
                                    <?php
                                    $room_selection_url = 'hotel_room_selection.php?hotel_id=' . $hotel['hotel_id'] . '&check_in=' . urlencode($check_in) . '&check_out=' . urlencode($check_out) . '&rooms=' . $rooms . '&adults=' . $adults . '&children=' . $children . '&stay_type=' . urlencode($stay_type);
                                    if ($is_return_flow) {
                                        $room_selection_url .= '&return_to=' . urlencode($return_to) . '&return_params=' . urlencode($return_params);
                                    }
                                    ?>
                                    <a href="<?php echo htmlspecialchars($room_selection_url); ?>" 
                                       class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold inline-block text-center">
                                        Check Availability >
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination for Hotels -->
            <?php if ($total_pages_hotels > 1): ?>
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
                        Page <?php echo $current_page; ?> of <?php echo $total_pages_hotels; ?>
                    </span>
                    <?php if ($current_page < $total_pages_hotels): ?>
                        <a href="<?php echo $base_url . '&page=' . ($current_page + 1); ?>" 
                           class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-md font-medium">
                            Next
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Booking Modal/Form -->
<div id="bookingModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h2 class="text-2xl font-bold text-gray-800">Complete Your Booking</h2>
                <button onclick="closeBookingModal()" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
            </div>
        </div>
        <form method="POST" action="hotel_results.php" class="p-6" autocomplete="off">
            <input type="hidden" name="action" value="create_booking">
            <input type="hidden" name="hotel_id" id="booking_hotel_id" value="">
            <input type="hidden" name="stay_type" value="<?php echo htmlspecialchars($stay_type); ?>">
            <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
            <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
            <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
            <input type="hidden" name="adults" value="<?php echo $adults; ?>">
            <input type="hidden" name="children" value="<?php echo $children; ?>">
            
            <!-- Selected Services Summary -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Selected Hotel</h3>
                <div id="selectedServices" class="space-y-3">
                    <!-- Selected hotel will be displayed here -->
                </div>
            </div>

            <!-- Booking Type -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Booking Type *</label>
                <select name="booking_type" id="booking_type" required 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="hotel">Hotel Only</option>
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
// Selected hotel storage
let selectedHotel = null;

function selectHotel(hotelId, hotelName, location, price) {
    selectedHotel = { id: hotelId, name: hotelName, location: location, price: price };
    updateBookingModal();
}

function updateBookingModal() {
    const modal = document.getElementById('bookingModal');
    const servicesDiv = document.getElementById('selectedServices');
    const hotelInput = document.getElementById('booking_hotel_id');

    servicesDiv.innerHTML = '';
    hotelInput.value = selectedHotel ? selectedHotel.id : '';
    
    if (selectedHotel) {
        const hotelDiv = document.createElement('div');
        hotelDiv.className = 'bg-green-50 p-4 rounded-lg';
        hotelDiv.innerHTML = `
            <div class="flex justify-between items-center">
                <div>
                    <p class="font-semibold text-green-900">🏨 Hotel</p>
                    <p class="text-sm text-green-700">${selectedHotel.name}</p>
                    <p class="text-sm text-green-700">${selectedHotel.location}</p>
                    <p class="text-xs text-green-600">₱${selectedHotel.price.toFixed(2)} per night</p>
                </div>
                <button type="button" onclick="removeHotel()" class="text-red-600 hover:text-red-800">Remove</button>
            </div>
        `;
        servicesDiv.appendChild(hotelDiv);
    }

    if (selectedHotel) {
        modal.classList.remove('hidden');
    }
}

function removeHotel() {
    selectedHotel = null;
    updateBookingModal();
}

function closeBookingModal() {
    const modal = document.getElementById('bookingModal');
    modal.classList.add('hidden');
}

// Close modal when clicking outside
document.getElementById('bookingModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeBookingModal();
    }
});

// Guest/Room selector functions
function toggleGuestRoomSelector() {
    const selector = document.getElementById('guest_room_selector');
    if (selector) {
        selector.classList.toggle('hidden');
    }
}

function closeGuestRoomSelector() {
    const selector = document.getElementById('guest_room_selector');
    if (selector) {
        selector.classList.add('hidden');
        updateGuestRoomDisplay();
    }
}

function adjustRooms(change) {
    const roomCount = document.getElementById('room_count');
    const roomsInput = document.getElementById('rooms_input');
    if (roomCount && roomsInput) {
        const current = parseInt(roomCount.textContent);
        const newValue = Math.max(1, current + change);
        roomCount.textContent = newValue;
        roomsInput.value = newValue;
    }
}

function adjustAdults(change) {
    const adultCount = document.getElementById('adult_count');
    const adultsInput = document.getElementById('adults_input');
    if (adultCount && adultsInput) {
        const current = parseInt(adultCount.textContent);
        const newValue = Math.max(1, current + change);
        adultCount.textContent = newValue;
        adultsInput.value = newValue;
    }
}

function adjustChildren(change) {
    const childrenCount = document.getElementById('children_count');
    const childrenInput = document.getElementById('children_input');
    if (childrenCount && childrenInput) {
        const current = parseInt(childrenCount.textContent);
        const newValue = Math.max(0, current + change);
        childrenCount.textContent = newValue;
        childrenInput.value = newValue;
    }
}

function updateGuestRoomDisplay() {
    const roomsInput = document.getElementById('rooms_input');
    const adultsInput = document.getElementById('adults_input');
    const display = document.getElementById('guest_room_display');
    
    if (roomsInput && adultsInput && display) {
        const rooms = parseInt(roomsInput.value);
        const adults = parseInt(adultsInput.value);
        
        display.innerHTML = `
            <span class="font-medium">${adults} adult${adults != 1 ? 's' : ''}</span>
            <span class="text-sm text-gray-600">${rooms} room${rooms != 1 ? 's' : ''}</span>
        `;
    }
}

// Close guest/room selector when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('click', function(event) {
        const selector = document.getElementById('guest_room_selector');
        const button = event.target.closest('[onclick="toggleGuestRoomSelector()"]');
        if (selector && !selector.contains(event.target) && !button && !selector.classList.contains('hidden')) {
            selector.classList.add('hidden');
        }
    });
    
    // Update check-out min date when check-in changes
    const checkIn = document.getElementById('check_in_date');
    const checkOut = document.getElementById('check_out_date');
    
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
});

function updateDayUseDateDisplay() {
    const checkIn = document.getElementById('check_in_date');
    const display = document.getElementById('day_use_date_display');
    const checkOut = document.getElementById('check_out_date');
    
    if (checkIn && display && checkOut) {
        if (checkIn.value) {
            const dateObj = new Date(checkIn.value);
            const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            const dayName = dayNames[dateObj.getDay()];
            display.textContent = dayName + ' | Same day checkout';
            checkOut.value = checkIn.value;
        } else {
            display.textContent = 'Same day checkout';
        }
    }
}

// Available hotel locations for autocomplete (city only, no airport codes)
const availableHotelLocationsResults = <?php echo json_encode($unique_locations); ?>;

function filterHotelSuggestionsResults(searchTerm) {
    const suggestionsDiv = document.getElementById('hotel_suggestions_results');
    const searchLower = searchTerm.toLowerCase().trim();
    
    if (!searchLower) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    const filtered = availableHotelLocationsResults.filter(location => 
        location.toLowerCase().includes(searchLower)
    );
    
    if (filtered.length === 0) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    suggestionsDiv.innerHTML = '';
    filtered.slice(0, 10).forEach(location => {
        const item = document.createElement('div');
        item.className = 'px-4 py-2 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 last:border-b-0 text-sm text-gray-800';
        item.textContent = location;
        item.onmousedown = function(e) {
            e.preventDefault();
            document.getElementById('hotel_location_results').value = location;
            suggestionsDiv.classList.add('hidden');
        };
        suggestionsDiv.appendChild(item);
    });
    
    suggestionsDiv.classList.remove('hidden');
}

function showPopularDestinations() {
    const input = document.getElementById('hotel_destination');
    const dropdown = document.getElementById('popular_destinations');
    if (input && dropdown && !input.value) {
        dropdown.classList.remove('hidden');
    }
}

function hidePopularDestinations() {
    const dropdown = document.getElementById('popular_destinations');
    if (dropdown) {
        dropdown.classList.add('hidden');
    }
}

// Validate hotel search - require location
function validateHotelSearchResults() {
    const location = document.getElementById('hotel_location_results').value.trim();
    
    if (!location) {
        alert('Please enter a location to search for hotels.');
        return false;
    }
    
    return true;
}

// Guest/Room selector functions for results page
function toggleGuestRoomSelectorResults() {
    const selector = document.getElementById('guest_room_selector_results');
    if (selector) {
        selector.classList.toggle('hidden');
    }
}

function closeGuestRoomSelectorResults() {
    const selector = document.getElementById('guest_room_selector_results');
    if (selector) {
        selector.classList.add('hidden');
    }
    updateGuestRoomDisplayResults();
}

function adjustRoomsResults(change) {
    const roomCount = document.getElementById('room_count_results');
    const roomsInput = document.getElementById('rooms_input_results');
    if (roomCount && roomsInput) {
        const current = parseInt(roomCount.textContent);
        const newValue = Math.max(1, current + change);
        roomCount.textContent = newValue;
        roomsInput.value = newValue;
        updateGuestRoomSummaryResults();
    }
}

function adjustAdultsResults(change) {
    const adultCount = document.getElementById('adult_count_results');
    const adultsInput = document.getElementById('adults_input_results');
    if (adultCount && adultsInput) {
        const current = parseInt(adultCount.textContent);
        const newValue = Math.max(1, current + change);
        adultCount.textContent = newValue;
        adultsInput.value = newValue;
        updateGuestRoomSummaryResults();
    }
}

function adjustChildrenResults(change) {
    const childrenCount = document.getElementById('children_count_results');
    const childrenInput = document.getElementById('children_input_results');
    if (childrenCount && childrenInput) {
        const current = parseInt(childrenCount.textContent);
        const newValue = Math.max(0, current + change);
        childrenCount.textContent = newValue;
        childrenInput.value = newValue;
        updateGuestRoomSummaryResults();
    }
}

function updateGuestRoomDisplayResults() {
    const roomsInput = document.getElementById('rooms_input_results');
    const adultsInput = document.getElementById('adults_input_results');
    const display = document.getElementById('guest_room_display_results');
    
    if (roomsInput && adultsInput && display) {
        const rooms = parseInt(roomsInput.value);
        const adults = parseInt(adultsInput.value);
        
        display.innerHTML = `
            <span class="font-medium text-gray-800">${adults} adult${adults != 1 ? 's' : ''}</span>
            <span class="text-sm text-gray-600">${rooms} room${rooms != 1 ? 's' : ''}</span>
        `;
    }
    updateGuestRoomSummaryResults();
}

function updateGuestRoomSummaryResults() {
    const roomsInput = document.getElementById('rooms_input_results');
    const adultsInput = document.getElementById('adults_input_results');
    const childrenInput = document.getElementById('children_input_results');
    const summary = document.getElementById('guest_room_summary_results');
    
    if (roomsInput && adultsInput && summary) {
        const rooms = parseInt(roomsInput.value);
        const adults = parseInt(adultsInput.value);
        const children = parseInt(childrenInput?.value || 0);
        
        summary.innerHTML = `
            <div class="font-semibold text-gray-800">${adults} adult${adults != 1 ? 's' : ''}</div>
            <div class="text-sm text-gray-600">${rooms} room${rooms != 1 ? 's' : ''}</div>
        `;
    }
}

// Close guest/room selector when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('click', function(event) {
        const selector = document.getElementById('guest_room_selector_results');
        const button = event.target.closest('[onclick="toggleGuestRoomSelectorResults()"]');
        if (selector && !selector.contains(event.target) && !button && !selector.classList.contains('hidden')) {
            selector.classList.add('hidden');
        }
    });
    
    // Edit Search Toggle
    const editSearchToggle = document.getElementById('editSearchToggle');
    const editSearchPanel = document.getElementById('editSearchPanel');
    
    if (editSearchToggle && editSearchPanel) {
        editSearchToggle.addEventListener('click', function() {
            editSearchPanel.classList.toggle('hidden');
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

