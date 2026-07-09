<?php
/**
 * Student Booking Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Allows students to search and book flights, hotels, and car rentals.
 * Similar to Agoda booking interface with search filters and booking functionality.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Book Travel Services';

require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/Car.php';
require_once __DIR__ . '/../models/BookingItem.php';

$hotelModel = new Hotel();
$carModel = new Car();
$bookingModel = new BookingItem();

// Handle booking creation
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_booking') {
    $booking_type = trim($_POST['booking_type'] ?? '');
    $booking_date_raw = trim($_POST['booking_date'] ?? '');
    $flight_id = !empty($_POST['flight_id']) ? (int)$_POST['flight_id'] : null;
    $return_flight_id = !empty($_POST['return_flight_id']) ? (int)$_POST['return_flight_id'] : null;
    $hotel_id = !empty($_POST['hotel_id']) ? (int)$_POST['hotel_id'] : null;
    $car_id = !empty($_POST['car_id']) ? (int)$_POST['car_id'] : null;
    
    // Get passenger information
    $passenger_type = isset($_POST['passenger_type']) ? trim($_POST['passenger_type']) : 'Adult';
    $travel_class = isset($_POST['travel_class']) ? trim($_POST['travel_class']) : 'Economy';
    
    // Build passenger info for remarks
    $passenger_info = "Passenger Type: {$passenger_type} | Travel Class: {$travel_class}";
    
    // Validation
    if (empty($booking_type)) {
        $error = 'Please select a booking type.';
    } elseif (empty($booking_date_raw)) {
        $error = 'Please select a booking date.';
    } elseif (!$flight_id && !$hotel_id && !$car_id) {
        $error = 'Please select at least one service (flight, hotel, or car).';
    } else {
        // Convert datetime-local format (Y-m-d\TH:i) to MySQL datetime format (Y-m-d H:i:s)
        $booking_date = date('Y-m-d H:i:s', strtotime($booking_date_raw));
        
        // For round trip, create two bookings (outbound and return) if return flight is selected
        // Otherwise create single booking
        $bookings_created = 0;
        
        // Create outbound/main booking
        $bookingModel->booking_type = $booking_type;
        $bookingModel->booking_date = $booking_date;
        $bookingModel->status = 'pending'; // Initial status
        $bookingModel->student_id = $student_id;
        $bookingModel->flight_id = $flight_id;
        $bookingModel->hotel_id = $hotel_id;
        $bookingModel->car_id = $car_id;
        $bookingModel->grade = null;
        $bookingModel->remarks = $passenger_info; // Store passenger and class info
        $bookingModel->graded_by = null;
        
        if ($bookingModel->create()) {
            $bookings_created++;
            $outbound_booking_id = (int)$bookingModel->booking_item_id;

            // If round trip with return flight, create second booking for return flight
            if ($return_flight_id) {
                $returnBookingModel = new BookingItem();
                $returnBookingModel->booking_type = 'flight'; // Return flight is always 'flight' type
                // Return date should be after outbound date
                $return_date = date('Y-m-d H:i:s', strtotime($booking_date . ' +3 days')); // Default 3 days later
                $returnBookingModel->booking_date = $return_date;
                $returnBookingModel->status = 'pending';
                $returnBookingModel->student_id = $student_id;
                $returnBookingModel->flight_id = $return_flight_id;
                $returnBookingModel->hotel_id = null;
                $returnBookingModel->car_id = null;
                $returnBookingModel->grade = null;
                $returnBookingModel->remarks = 'Return flight - Round trip booking | Outbound booking ID: ' . $outbound_booking_id . ' | ' . $passenger_info;
                $returnBookingModel->graded_by = null;
                
                if ($returnBookingModel->create()) {
                    $bookings_created++;
                }
            }
            
            // Get active tab for redirect
            $current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'flights';
            // Clear selected items by redirecting
            header('Location: book.php?success=1&tab=' . urlencode($current_tab) . ($bookings_created > 1 ? '&roundtrip=1' : ''));
            exit();
        } else {
            $error = 'Failed to create booking. Please try again.';
        }
    }
}

// Get active tab (default to hotels, flights are on separate page)
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'hotels';

// Handle success message from redirect
if (isset($_GET['success']) && $_GET['success'] == '1') {
    if (isset($_GET['roundtrip']) && $_GET['roundtrip'] == '1') {
        $success = 'Round trip booking created successfully! Both outbound and return flights have been booked. View them in <a href="bookings.php" class="underline font-semibold">My Bookings</a>.';
    } else {
        $success = 'Booking created successfully! You can view it in <a href="bookings.php" class="underline font-semibold">My Bookings</a>.';
    }
}

// Search filters for hotels
$hotel_location = isset($_GET['hotel_location']) ? trim($_GET['hotel_location']) : null;
$hotel_price_min = isset($_GET['hotel_price_min']) ? (float)$_GET['hotel_price_min'] : null;
$hotel_price_max = isset($_GET['hotel_price_max']) ? (float)$_GET['hotel_price_max'] : null;

// Search filters for cars
$car_type = isset($_GET['car_type']) ? trim($_GET['car_type']) : null;
$car_price_min = isset($_GET['car_price_min']) ? (float)$_GET['car_price_min'] : null;
$car_price_max = isset($_GET['car_price_max']) ? (float)$_GET['car_price_max'] : null;
$pickup_location = isset($_GET['pickup_location']) ? trim($_GET['pickup_location']) : '';
$pickup_date = isset($_GET['pickup_date']) ? $_GET['pickup_date'] : '';
$dropoff_date = isset($_GET['dropoff_date']) ? $_GET['dropoff_date'] : '';

// Get popular pickup locations dynamically
$all_hotels = $hotelModel->readAll();
$hotel_locations = array_unique(array_column($all_hotels, 'location'));
sort($hotel_locations);

// Common Philippines pickup locations
$common_locations = [
    'Manila (MNL) - Ninoy Aquino International Airport',
    'Cebu (CEB) - Mactan-Cebu International Airport',
    'Davao (DVO) - Francisco Bangoy International Airport',
    'Boracay (MPH) - Godofredo P. Ramos Airport',
    'Puerto Princesa (PPS) - Puerto Princesa International Airport',
    'Iloilo (ILO) - Iloilo International Airport',
    'Bacolod (BCD) - Bacolod-Silay Airport',
    'Manila',
    'Makati',
    'Quezon City',
    'Pasay',
    'Cebu City',
    'Davao City',
    'Boracay Island',
    'Baguio',
    'Tagaytay',
    'Puerto Princesa',
    'Iloilo',
    'Bacolod'
];

$popular_locations = array_unique(array_merge($hotel_locations, $common_locations));
sort($popular_locations);

// Fetch data based on active tab (hotels moved to hotel_results.php)
$flights = [];
$cars = [];

if ($active_tab === 'cars') {
    $cars = $carModel->readAll($car_type, $car_price_min, $car_price_max);
}

// Get unique values for filter dropdowns (cars only)
$all_cars = $carModel->readAll();
$unique_car_types = array_unique(array_column($all_cars, 'type'));
sort($unique_car_types);

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Book Travel Services</h1>
    <p class="text-gray-600">Search and book flights, hotels, and car rentals</p>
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

<!-- Tabs Navigation -->
<div class="bg-white rounded-lg shadow-md mb-6">
    <div class="flex flex-wrap border-b border-gray-200">
        <a href="flights.php" 
           class="px-6 py-4 font-medium text-gray-600 hover:text-indigo-600">
            ✈️ Flights
        </a>
        <a href="?tab=hotels" 
           class="px-6 py-4 font-medium <?php echo $active_tab === 'hotels' ? 'text-indigo-600 border-b-2 border-indigo-600' : 'text-gray-600 hover:text-indigo-600'; ?>">
            🏨 Hotels
        </a>
        <a href="?tab=cars" 
           class="px-6 py-4 font-medium <?php echo $active_tab === 'cars' ? 'text-indigo-600 border-b-2 border-indigo-600' : 'text-gray-600 hover:text-indigo-600'; ?>">
            🚗 Car Rentals
        </a>
        <a href="flight_hotel_package.php" 
           class="px-6 py-4 font-medium text-gray-600 hover:text-purple-600">
            ✈️🏨 Flight + Hotel
        </a>
        <a href="package.php" 
           class="px-6 py-4 font-medium text-gray-600 hover:text-indigo-600">
            📦 Package (Flight + Hotel + Car)
        </a>
    </div>
</div>

<!-- FLIGHTS TAB -->
<?php if ($active_tab === 'flights'): ?>
    <!-- Flight Search Form - Redirects to flights.php -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Search Flights</h2>
        <form method="GET" action="flights.php" class="space-y-4" autocomplete="off">
            <!-- Trip Type Selection -->
            <div class="flex space-x-4 mb-4">
                <label class="flex items-center space-x-2 cursor-pointer">
                    <input type="radio" name="trip_type" value="one-way" checked 
                           class="w-4 h-4 text-indigo-600 focus:ring-indigo-500">
                    <span class="text-sm font-medium text-gray-700">One Way</span>
                </label>
                <label class="flex items-center space-x-2 cursor-pointer">
                    <input type="radio" name="trip_type" value="round-trip" 
                           class="w-4 h-4 text-indigo-600 focus:ring-indigo-500">
                    <span class="text-sm font-medium text-gray-700">Round Trip</span>
                </label>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">From (Departure)</label>
                    <input type="text" name="flight_origin" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                           placeholder="e.g. Manila (MNL)">
                    <p class="text-xs text-gray-500 mt-1">Type city or airport code</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">To (Destination)</label>
                    <input type="text" name="flight_destination" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                           placeholder="e.g. Cebu (CEB)">
                    <p class="text-xs text-gray-500 mt-1">Type city or airport code</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Departure Date</label>
                    <input type="date" name="flight_date_from" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Return Date (Optional)</label>
                    <input type="date" name="flight_date_to" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div class="flex items-end md:col-span-4">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-md font-medium">
                        Search Flights
                    </button>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Quick Link to Flights Page -->
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
        <p class="text-blue-800">
            <strong>ℹ️ Note:</strong> Flight search results are displayed on a separate page. 
            <a href="flights.php" class="text-blue-600 hover:text-blue-800 underline font-semibold">View Flight Search Page →</a>
        </p>
    </div>

<!-- HOTELS TAB -->
<?php elseif ($active_tab === 'hotels'): ?>
    <?php
    // Get search parameters
    $stay_type = isset($_GET['stay_type']) ? $_GET['stay_type'] : 'overnight';
    $check_in = isset($_GET['check_in']) ? $_GET['check_in'] : '';
    $check_out = isset($_GET['check_out']) ? $_GET['check_out'] : '';
    $rooms = isset($_GET['rooms']) ? (int)$_GET['rooms'] : 1;
    $adults = isset($_GET['adults']) ? (int)$_GET['adults'] : 1;
    $children = isset($_GET['children']) ? (int)$_GET['children'] : 0;
    ?>
    
    <!-- Progress Bar -->
    <div class="mb-8">
        <div class="flex items-center justify-center mb-4">
            <div class="flex items-center space-x-2">
                <!-- Step 1: Search -->
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                        1
                    </div>
                    <span class="ml-2 font-medium text-indigo-600">Search</span>
                </div>
                <div class="w-12 h-1 bg-gray-300"></div>
                
                <!-- Step 2: Results -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                        2
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Results</span>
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
    
    <!-- Modern Hotel Booking Widget -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">Hotel Search</h2>
        </div>
        
        <!-- Search Form -->
        <form method="GET" action="hotel_results.php" id="hotelSearchForm" onsubmit="return validateHotelSearch()" autocomplete="off">
            <input type="hidden" name="stay_type" id="stay_type_input" value="overnight">
            
            <!-- Hotel Booking Layout: Horizontal Row -->
                <div class="flex flex-wrap items-end gap-4">
                    <!-- Destination/Property Search -->
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Destination</label>
                        <div class="relative">
                            <input type="text" name="hotel_location" id="hotel_destination_overnight" 
                                   value="<?php echo htmlspecialchars($hotel_location ?? ''); ?>"
                                   placeholder="City, airport, region, landmark or property name"
                                   autocomplete="off"
                                   required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                   oninput="filterHotelSuggestions('overnight', this.value)"
                                   onfocus="showHotelSuggestions('overnight', this.value)"
                                   onblur="hideHotelSuggestions('overnight')">
                            <!-- Autocomplete Suggestions -->
                            <div id="hotel_suggestions_overnight" class="hidden absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto"></div>
                            <!-- Popular Destinations Dropdown -->
                            <div id="popular_destinations_overnight" class="hidden absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg p-4">
                                <h3 class="text-sm font-semibold text-gray-800 mb-3">Popular Destinations</h3>
                                <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
                                    <?php
                                    $popularDestinations = ['Manila', 'Makati', 'Quezon City', 'Pasay', 'Boracay Island', 'Baguio', 'Cebu', 'Davao', 'Tagaytay', 'Puerto Princesa'];
                                    foreach ($popularDestinations as $dest): ?>
                                        <a href="hotel_results.php?stay_type=overnight&hotel_location=<?php echo urlencode($dest); ?>" 
                                           class="text-blue-600 hover:text-blue-800 hover:underline text-sm py-1">
                                            <?php echo htmlspecialchars($dest); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Check-in and Check-out with Nights Display in Middle -->
                    <div class="flex items-end gap-2">
                        <!-- Check-in -->
                        <div class="min-w-[140px]">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Check-in</label>
                            <input type="date" name="check_in" id="check_in_date_overnight" 
                                   value="<?php echo htmlspecialchars($check_in); ?>"
                                   min="<?php echo date('Y-m-d'); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                   onchange="updateNightsCount()">
                            <div id="check_in_display" class="text-xs font-semibold text-indigo-700 mt-1">
                                <?php if ($check_in): ?>
                                    <?php 
                                    $dateObj = new DateTime($check_in);
                                    echo $dateObj->format('D, M j');
                                    ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Nights Count Display - Always Visible -->
                        <div class="flex items-center pb-2 min-w-[70px] justify-center">
                            <span id="nights_display" class="text-xs text-gray-500">
                                <?php
                                if ($check_in && $check_out) {
                                    $checkInDate = new DateTime($check_in);
                                    $checkOutDate = new DateTime($check_out);
                                    $nights = $checkInDate->diff($checkOutDate)->days;
                                    echo $nights . ' night' . ($nights != 1 ? 's' : '');
                                } else {
                                    echo '0 nights';
                                }
                                ?>
                            </span>
                        </div>

                        <!-- Check-out -->
                        <div class="min-w-[140px]">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Check-out</label>
                            <input type="date" name="check_out" id="check_out_date_overnight" 
                                   value="<?php echo htmlspecialchars($check_out); ?>"
                                   min="<?php echo $check_in ? date('Y-m-d', strtotime($check_in . ' +1 day')) : date('Y-m-d', strtotime('+1 day')); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                   onchange="updateNightsCount()">
                            <div id="check_out_display" class="text-xs font-semibold text-indigo-700 mt-1">
                                <?php if ($check_out): ?>
                                    <?php 
                                    $dateObj = new DateTime($check_out);
                                    echo $dateObj->format('D, M j');
                                    ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Rooms and Guests Selection -->
                    <div class="min-w-[200px]">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Rooms and Guests</label>
                        <div class="relative">
                            <button type="button" onclick="toggleGuestRoomSelector()" 
                                    class="w-full px-3 pr-10 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 text-left bg-white hover:bg-gray-50">
                                <span id="guest_room_display_overnight" class="font-semibold text-gray-700">
                                    <?php echo $rooms . ' room' . ($rooms != 1 ? 's' : '') . ', ' . $adults . ' adult' . ($adults != 1 ? 's' : '') . ($children > 0 ? ', ' . $children . ' child' . ($children != 1 ? 'ren' : '') : ''); ?>
                                </span>
                                <span class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400">▼</span>
                            </button>
                        
                            <!-- Guest/Room Selector Popup -->
                            <div id="guest_room_selector" class="hidden absolute z-50 mt-2 w-full bg-white border border-gray-300 rounded-lg shadow-lg p-4">
                                <div class="space-y-4">
                                    <!-- Rooms -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Room</label>
                                        <div class="flex items-center space-x-3">
                                            <button type="button" onclick="adjustRooms(-1)" 
                                                    class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">-</button>
                                            <span id="room_count" class="w-12 text-center font-semibold"><?php echo $rooms; ?></span>
                                            <button type="button" onclick="adjustRooms(1)" 
                                                    class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">+</button>
                                        </div>
                                        <input type="hidden" name="rooms" id="rooms_input" value="<?php echo $rooms; ?>">
                                    </div>

                                    <!-- Adults -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Adult</label>
                                        <p class="text-xs text-gray-500 mb-2">Ages 18 or above</p>
                                        <div class="flex items-center space-x-3">
                                            <button type="button" onclick="adjustAdults(-1)" 
                                                    class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">-</button>
                                            <span id="adult_count" class="w-12 text-center font-semibold"><?php echo $adults; ?></span>
                                            <button type="button" onclick="adjustAdults(1)" 
                                                    class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">+</button>
                                        </div>
                                        <input type="hidden" name="adults" id="adults_input" value="<?php echo $adults; ?>">
                                    </div>

                                    <!-- Children -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Children</label>
                                        <p class="text-xs text-gray-500 mb-2">Ages 0-17</p>
                                        <div class="flex items-center space-x-3">
                                            <button type="button" onclick="adjustChildren(-1)" 
                                                    class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">-</button>
                                            <span id="children_count" class="w-12 text-center font-semibold"><?php echo $children; ?></span>
                                            <button type="button" onclick="adjustChildren(1)" 
                                                    class="w-8 h-8 flex items-center justify-center border border-gray-300 rounded hover:bg-gray-100">+</button>
                                        </div>
                                        <input type="hidden" name="children" id="children_input" value="<?php echo $children; ?>">
                                    </div>

                                    <div class="pt-2 border-t border-gray-200">
                                        <button type="button" onclick="closeGuestRoomSelector()" 
                                                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                                            Done
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search Button -->
                    <div>
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-md font-semibold flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            Search
                        </button>
                    </div>
                </div>
        </form>
    </div>

<!-- CARS TAB -->
<?php elseif ($active_tab === 'cars'): ?>
    <!-- Progress Bar -->
    <div class="mb-8">
        <div class="flex items-center justify-center mb-4">
            <div class="flex items-center space-x-2">
                <!-- Step 1: Search -->
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                        1
                    </div>
                    <span class="ml-2 font-medium text-indigo-600">Search</span>
                </div>
                <div class="w-12 h-1 bg-gray-300"></div>
                
                <!-- Step 2: Results -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                        2
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Results</span>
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
    
    <!-- Car Search Form -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Search Car Rentals</h2>
        <form method="GET" action="car_results.php" class="grid grid-cols-1 md:grid-cols-4 gap-4" onsubmit="return validateCarSearch()" autocomplete="off">
            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-2">Pickup Location</label>
                <input type="text" 
                       id="pickup_location_input_book"
                       name="pickup_location" 
                       value="<?php echo htmlspecialchars($pickup_location ?? ''); ?>"
                       placeholder="e.g. Manila"
                       autocomplete="off"
                       required
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       oninput="filterCarLocationSuggestions('book', this.value)"
                       onfocus="if(this.value.trim()) filterCarLocationSuggestions('book', this.value)"
                       onblur="setTimeout(function(){document.getElementById('location_suggestions_book').classList.add('hidden');}, 200)">
                <div id="location_suggestions_book" class="hidden absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto">
                    <!-- Suggestions will be populated by JavaScript -->
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Pickup Date</label>
                <input type="date" name="pickup_date" 
                       value="<?php echo htmlspecialchars($pickup_date ?? ''); ?>"
                       min="<?php echo date('Y-m-d'); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Drop-off Date</label>
                <input type="date" name="dropoff_date" 
                       value="<?php echo htmlspecialchars($dropoff_date ?? ''); ?>"
                       min="<?php echo $pickup_date ? date('Y-m-d', strtotime($pickup_date . ' +1 day')) : date('Y-m-d', strtotime('+1 day')); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Car Type</label>
                <select name="car_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Types</option>
                    <?php foreach ($unique_car_types as $type): ?>
                        <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $car_type === $type ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($type); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-end md:col-span-4">
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-md font-medium">
                    Search Cars
                </button>
            </div>
        </form>
    </div>

    <!-- Quick Link to Car Results Page -->
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
        <p class="text-blue-800">
            <strong>ℹ️ Note:</strong> Car search results are displayed on a separate page. 
            <a href="car_results.php" class="text-blue-600 hover:text-blue-800 underline font-semibold">View Car Search Page →</a>
        </p>
    </div>

    <!-- Cars List (Hidden - redirects to car_results.php) -->
    <?php if (false): ?>
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-800">Available Car Rentals</h2>
                <p class="text-gray-600 text-sm">Found <?php echo count($cars); ?> car(s)</p>
            </div>
            <?php if (empty($cars)): ?>
                <div class="p-8 text-center text-gray-500">
                    <p>No cars found. Try adjusting your search criteria.</p>
                </div>
        <?php else: ?>
            <div class="divide-y divide-gray-200">
                <?php foreach ($cars as $car): ?>
                    <div class="p-6 hover:bg-gray-50">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3 mb-3">
                                    <span class="text-2xl">🚗</span>
                                    <div>
                                        <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($car['model']); ?></h3>
                                        <p class="text-sm text-gray-600">Car ID: <?php echo $car['car_id']; ?></p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4 mt-4">
                                    <div>
                                        <p class="text-xs text-gray-500 uppercase">Type</p>
                                        <p class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($car['type']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-xs text-gray-500 uppercase">Price per Day</p>
                                        <p class="text-2xl font-bold text-indigo-600">₱<?php echo number_format($car['price_per_day'], 2); ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="ml-6">
                                <button onclick="selectCar(<?php echo $car['car_id']; ?>, '<?php echo htmlspecialchars($car['model']); ?>', '<?php echo htmlspecialchars($car['type']); ?>', <?php echo $car['price_per_day']; ?>)" 
                                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-medium">
                                    Select Car
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php endif; ?>

<!-- Booking Modal/Form -->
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
            <input type="hidden" name="hotel_id" id="booking_hotel_id" value="">
            <input type="hidden" name="car_id" id="booking_car_id" value="">
            
            <!-- Selected Services Summary -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Selected Services</h3>
                <div id="selectedServices" class="space-y-3">
                    <!-- Selected items will be displayed here -->
                </div>
            </div>

            <!-- Booking Type -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Booking Type *</label>
                <select name="booking_type" id="booking_type" required 
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">Select Booking Type</option>
                    <option value="flight">Flight Only</option>
                    <option value="hotel">Hotel Only</option>
                    <option value="car">Car Rental Only</option>
                    <option value="package">Package (Multiple Services)</option>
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
// Selected items storage
let selectedItems = {
    flight: null,
    returnFlight: null,
    hotel: null,
    car: null
};

// Hotel booking widget functions
function setStayType(type) {
    document.getElementById('stay_type_input').value = type;
    // Update active tab styling
    const tabs = document.querySelectorAll('[onclick^="setStayType"]');
    tabs.forEach(tab => {
        if (tab.getAttribute('onclick').includes(type)) {
            tab.className = 'px-6 py-3 font-medium text-sm transition-colors text-indigo-600 border-b-2 border-indigo-600';
        } else {
            tab.className = 'px-6 py-3 font-medium text-sm transition-colors text-gray-600 hover:text-indigo-600';
        }
    });
}

function toggleGuestRoomSelector() {
    const selector = document.getElementById('guest_room_selector');
    selector.classList.toggle('hidden');
}

function closeGuestRoomSelector() {
    document.getElementById('guest_room_selector').classList.add('hidden');
    updateGuestRoomDisplay();
}

function adjustRooms(change) {
    const current = parseInt(document.getElementById('room_count').textContent);
    const newValue = Math.max(1, current + change);
    document.getElementById('room_count').textContent = newValue;
    document.getElementById('rooms_input').value = newValue;
}

function adjustAdults(change) {
    const current = parseInt(document.getElementById('adult_count').textContent);
    const newValue = Math.max(1, current + change);
    document.getElementById('adult_count').textContent = newValue;
    document.getElementById('adults_input').value = newValue;
}

function adjustChildren(change) {
    const current = parseInt(document.getElementById('children_count').textContent);
    const newValue = Math.max(0, current + change);
    document.getElementById('children_count').textContent = newValue;
    document.getElementById('children_input').value = newValue;
}

function updateGuestRoomDisplay() {
    const rooms = parseInt(document.getElementById('rooms_input').value);
    const adults = parseInt(document.getElementById('adults_input').value);
    const children = parseInt(document.getElementById('children_input').value);
    
    const guestText = adults + ' adult' + (adults != 1 ? 's' : '');
    const roomText = rooms + ' room' + (rooms != 1 ? 's' : '');
    document.getElementById('guest_room_display').textContent = guestText + ', ' + roomText;
}

// Close guest/room selector when clicking outside
document.addEventListener('click', function(event) {
    const selector = document.getElementById('guest_room_selector');
    const button = event.target.closest('[onclick="toggleGuestRoomSelector()"]');
    if (selector && !selector.contains(event.target) && !button) {
        selector.classList.add('hidden');
    }
});

// Update check-out min date when check-in changes
document.addEventListener('DOMContentLoaded', function() {
    const checkIn = document.getElementById('check_in_date');
    const checkOut = document.getElementById('check_out_date');
    const stayTypeInput = document.getElementById('stay_type_input');
    const stayType = stayTypeInput ? stayTypeInput.value : 'overnight';
    
    if (checkIn) {
        checkIn.addEventListener('change', function() {
            if (stayType === 'dayuse') {
                // For day use, update the display and set check-out to same date
                updateDayUseDateDisplay();
            } else if (checkOut) {
                // For overnight, set check-out to next day
                if (this.value) {
                    const nextDay = new Date(this.value);
                    nextDay.setDate(nextDay.getDate() + 1);
                    checkOut.min = nextDay.toISOString().split('T')[0];
                    if (checkOut.value && checkOut.value <= this.value) {
                        checkOut.value = nextDay.toISOString().split('T')[0];
                    }
                }
            }
        });
    }
    
    // Initialize day use date display if applicable
    if (stayType === 'dayuse') {
        updateDayUseDateDisplay();
    }
});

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

function selectHotel(hotelId, hotelName, location, price) {
    selectedItems.hotel = { id: hotelId, name: hotelName, location: location, price: price };
    updateBookingModal();
}

function selectCar(carId, model, type, pricePerDay) {
    selectedItems.car = { id: carId, model: model, type: type, pricePerDay: pricePerDay };
    updateBookingModal();
}

function updateBookingModal() {
    const modal = document.getElementById('bookingModal');
    const servicesDiv = document.getElementById('selectedServices');
    const flightInput = document.getElementById('booking_flight_id');
    const hotelInput = document.getElementById('booking_hotel_id');
    const carInput = document.getElementById('booking_car_id');
    const typeSelect = document.getElementById('booking_type');

    // Clear previous content
    servicesDiv.innerHTML = '';
    
    // Update hidden inputs (for round trip, we'll use flight_id for outbound and handle return separately)
    // Note: Current schema supports one flight per booking, so round trip would need separate bookings
    // or we handle it as a package with two flight bookings
    flightInput.value = selectedItems.flight ? selectedItems.flight.id : '';
    hotelInput.value = selectedItems.hotel ? selectedItems.hotel.id : '';
    carInput.value = selectedItems.car ? selectedItems.car.id : '';
    
    // Add hidden input for return flight if exists
    let returnFlightInput = document.getElementById('booking_return_flight_id');
    if (!returnFlightInput && selectedItems.returnFlight) {
        returnFlightInput = document.createElement('input');
        returnFlightInput.type = 'hidden';
        returnFlightInput.id = 'booking_return_flight_id';
        returnFlightInput.name = 'return_flight_id';
        document.querySelector('form').appendChild(returnFlightInput);
    }
    if (returnFlightInput) {
        returnFlightInput.value = selectedItems.returnFlight ? selectedItems.returnFlight.id : '';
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

    if (selectedItems.hotel) {
        const hotelDiv = document.createElement('div');
        hotelDiv.className = 'bg-green-50 p-4 rounded-lg';
        hotelDiv.innerHTML = `
            <div class="flex justify-between items-center">
                <div>
                    <p class="font-semibold text-green-900">🏨 Hotel</p>
                    <p class="text-sm text-green-700">${selectedItems.hotel.name}</p>
                    <p class="text-sm text-green-700">${selectedItems.hotel.location}</p>
                    <p class="text-xs text-green-600">₱${selectedItems.hotel.price.toFixed(2)} per night</p>
                </div>
                <button type="button" onclick="removeHotel()" class="text-red-600 hover:text-red-800">Remove</button>
            </div>
        `;
        servicesDiv.appendChild(hotelDiv);
    }

    if (selectedItems.car) {
        const carDiv = document.createElement('div');
        carDiv.className = 'bg-purple-50 p-4 rounded-lg';
        carDiv.innerHTML = `
            <div class="flex justify-between items-center">
                <div>
                    <p class="font-semibold text-purple-900">🚗 Car Rental</p>
                    <p class="text-sm text-purple-700">${selectedItems.car.model}</p>
                    <p class="text-sm text-purple-700">${selectedItems.car.type}</p>
                    <p class="text-xs text-purple-600">₱${selectedItems.car.pricePerDay.toFixed(2)} per day</p>
                </div>
                <button type="button" onclick="removeCar()" class="text-red-600 hover:text-red-800">Remove</button>
            </div>
        `;
        servicesDiv.appendChild(carDiv);
    }

    // Auto-set booking type based on selections
    const selectedCount = (selectedItems.flight ? 1 : 0) + (selectedItems.hotel ? 1 : 0) + (selectedItems.car ? 1 : 0);
    if (selectedItems.flight && selectedItems.returnFlight) {
        typeSelect.value = 'package'; // Round trip is treated as package
    } else if (selectedCount === 1) {
        if (selectedItems.flight) typeSelect.value = 'flight';
        else if (selectedItems.hotel) typeSelect.value = 'hotel';
        else if (selectedItems.car) typeSelect.value = 'car';
    } else if (selectedCount > 1) {
        typeSelect.value = 'package';
    }

    // Show modal if at least one item is selected
    if (selectedCount > 0 || selectedItems.returnFlight) {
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

function removeHotel() {
    selectedItems.hotel = null;
    updateBookingModal();
}

function removeCar() {
    selectedItems.car = null;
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

// Toggle return date field based on trip type
function toggleReturnDate(tripType) {
    const returnDateContainer = document.getElementById('return_date_container');
    if (tripType === 'round-trip') {
        returnDateContainer.style.display = 'block';
    } else {
        returnDateContainer.style.display = 'none';
    }
}

// Hotel booking widget functions (second instance - keeping for compatibility)
function setStayType(type) {
    document.getElementById('stay_type_input').value = type;
    // Reload page with new stay type
    const form = document.getElementById('hotelSearchForm');
    if (form) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'stay_type';
        input.value = type;
        form.appendChild(input);
        form.submit();
    }
}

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
            // Set check-out to same as check-in for day use
            checkOut.value = checkIn.value;
        } else {
            display.textContent = 'Same day checkout';
        }
    }
}

// Update nights count and date displays for stays
function updateNightsCount() {
    const checkIn = document.getElementById('check_in_date_overnight');
    const checkOut = document.getElementById('check_out_date_overnight');
    const nightsDisplay = document.getElementById('nights_display');
    const checkInDisplay = document.getElementById('check_in_display');
    const checkOutDisplay = document.getElementById('check_out_display');
    
    if (checkIn && checkOut) {
        // Update check-out minimum date
        if (checkIn.value) {
            const checkInDate = new Date(checkIn.value);
            const nextDay = new Date(checkInDate);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOut.min = nextDay.toISOString().split('T')[0];
            
            // Update check-in display
            if (checkInDisplay) {
                const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                const dayName = dayNames[checkInDate.getDay()];
                const monthName = monthNames[checkInDate.getMonth()];
                checkInDisplay.textContent = dayName + ', ' + monthName + ' ' + checkInDate.getDate();
            }
        }
        
        // Calculate and display nights - always show something
        if (checkIn.value && checkOut.value) {
            const checkInDate = new Date(checkIn.value);
            const checkOutDate = new Date(checkOut.value);
            
            if (checkOutDate > checkInDate) {
                const diffTime = checkOutDate - checkInDate;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                if (nightsDisplay) {
                    nightsDisplay.textContent = diffDays + ' night' + (diffDays !== 1 ? 's' : '');
                }
                
                // Update check-out display
                if (checkOutDisplay) {
                    const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                    const dayName = dayNames[checkOutDate.getDay()];
                    const monthName = monthNames[checkOutDate.getMonth()];
                    checkOutDisplay.textContent = dayName + ', ' + monthName + ' ' + checkOutDate.getDate();
                }
            } else {
                if (nightsDisplay) {
                    nightsDisplay.textContent = '0 nights';
                }
            }
        } else {
            // Always show nights count, even if dates aren't selected
            if (nightsDisplay) {
                nightsDisplay.textContent = '0 nights';
            }
            if (checkOutDisplay) {
                checkOutDisplay.textContent = '';
            }
        }
    }
}

// Update guest/room display format
function updateGuestRoomDisplay() {
    const rooms = parseInt(document.getElementById('rooms_input')?.value || 1);
    const adults = parseInt(document.getElementById('adults_input')?.value || 1);
    const children = parseInt(document.getElementById('children_input')?.value || 0);
    const display = document.getElementById('guest_room_display_overnight');
    
    if (display) {
        let text = rooms + ' room' + (rooms !== 1 ? 's' : '') + ', ' + adults + ' adult' + (adults !== 1 ? 's' : '');
        if (children > 0) {
            text += ', ' + children + ' child' + (children !== 1 ? 'ren' : '');
        }
        display.textContent = text;
    }
}

// Available hotel locations for autocomplete
const availableHotelLocations = <?php 
    $allHotels = $hotelModel->readAll();
    $allHotelLocations = array_unique(array_column($allHotels, 'location'));
    sort($allHotelLocations);
    echo json_encode($allHotelLocations); 
?>;

// Hotel autocomplete functions
function filterHotelSuggestions(type, searchTerm) {
    const inputId = type === 'dayuse' ? 'hotel_destination_dayuse' : 'hotel_destination_overnight';
    const suggestionsId = type === 'dayuse' ? 'hotel_suggestions_dayuse' : 'hotel_suggestions_overnight';
    
    const searchLower = searchTerm.toLowerCase().trim();
    const suggestionsDiv = document.getElementById(suggestionsId);
    const popularDiv = document.getElementById(type === 'dayuse' ? 'popular_destinations_dayuse' : 'popular_destinations_overnight');
    
    // Hide popular destinations when typing
    if (popularDiv) {
        popularDiv.classList.add('hidden');
    }
    
    if (!searchLower) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    // Filter locations that match the search term
    const filtered = availableHotelLocations.filter(location => 
        location.toLowerCase().includes(searchLower)
    );
    
    if (filtered.length === 0) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    // Display suggestions
    suggestionsDiv.innerHTML = '';
    filtered.slice(0, 10).forEach(location => {
        const item = document.createElement('div');
        item.className = 'px-4 py-2 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 last:border-b-0';
        item.textContent = location;
        item.onmousedown = function(e) {
            e.preventDefault();
            document.getElementById(inputId).value = location;
            suggestionsDiv.classList.add('hidden');
        };
        suggestionsDiv.appendChild(item);
    });
    
    suggestionsDiv.classList.remove('hidden');
}

function showHotelSuggestions(type, searchTerm) {
    const inputId = type === 'dayuse' ? 'hotel_destination_dayuse' : 'hotel_destination_overnight';
    const input = document.getElementById(inputId);
    const popularDiv = document.getElementById(type === 'dayuse' ? 'popular_destinations_dayuse' : 'popular_destinations_overnight');
    
    if (input && input.value.trim()) {
        // If there's text, show autocomplete suggestions
        filterHotelSuggestions(type, input.value);
    } else if (popularDiv) {
        // If empty, show popular destinations
        popularDiv.classList.remove('hidden');
    }
}

function hideHotelSuggestions(type) {
    // Delay to allow click events to fire
    setTimeout(() => {
        const suggestionsId = type === 'dayuse' ? 'hotel_suggestions_dayuse' : 'hotel_suggestions_overnight';
        const popularId = type === 'dayuse' ? 'popular_destinations_dayuse' : 'popular_destinations_overnight';
        const suggestionsDiv = document.getElementById(suggestionsId);
        const popularDiv = document.getElementById(popularId);
        if (suggestionsDiv) {
            suggestionsDiv.classList.add('hidden');
        }
        if (popularDiv) {
            popularDiv.classList.add('hidden');
        }
    }, 200);
}

function showPopularDestinations(type) {
    const inputId = type === 'dayuse' ? 'hotel_destination_dayuse' : 'hotel_destination_overnight';
    const dropdownId = type === 'dayuse' ? 'popular_destinations_dayuse' : 'popular_destinations_overnight';
    const input = document.getElementById(inputId);
    const dropdown = document.getElementById(dropdownId);
    if (input && dropdown && !input.value) {
        dropdown.classList.remove('hidden');
    }
}

function hidePopularDestinations(type) {
    const dropdownId = type === 'dayuse' ? 'popular_destinations_dayuse' : 'popular_destinations_overnight';
    const dropdown = document.getElementById(dropdownId);
    if (dropdown) {
        dropdown.classList.add('hidden');
    }
}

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
        updateGuestRoomDisplay(); // Update display for overnight stays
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
        updateGuestRoomDisplay(); // Update display for overnight stays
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
        updateGuestRoomDisplay(); // Update display for overnight stays
    }
}

function updateGuestRoomDisplay() {
    const roomsInput = document.getElementById('rooms_input');
    const adultsInput = document.getElementById('adults_input');
    const childrenInput = document.getElementById('children_input');
    const display = document.getElementById('guest_room_display');
    const displayOvernight = document.getElementById('guest_room_display_overnight');
    
    if (roomsInput && adultsInput) {
        const rooms = parseInt(roomsInput.value || 1);
        const adults = parseInt(adultsInput.value || 1);
        const children = parseInt(childrenInput?.value || 0);
        
        // Update display for day use (stacked format)
        if (display) {
            display.innerHTML = `
                <span class="font-medium">${adults} adult${adults != 1 ? 's' : ''}</span>
                <span class="text-sm text-gray-600">${rooms} room${rooms != 1 ? 's' : ''}</span>
            `;
        }
        
        // Update display for overnight stays (horizontal format: "1 room, 2 adults, 0 children")
        if (displayOvernight) {
            let text = rooms + ' room' + (rooms !== 1 ? 's' : '') + ', ' + adults + ' adult' + (adults !== 1 ? 's' : '');
            if (children > 0) {
                text += ', ' + children + ' child' + (children !== 1 ? 'ren' : '');
            }
            displayOvernight.textContent = text;
        }
    }
}

// Close guest/room selector when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    // Close guest/room selector when clicking outside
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
    const checkInOvernight = document.getElementById('check_in_date_overnight');
    const checkOutOvernight = document.getElementById('check_out_date_overnight');
    const stayTypeInput = document.getElementById('stay_type_input');
    const stayType = stayTypeInput ? stayTypeInput.value : 'overnight';
    
    // Handle overnight stays date changes
    if (checkInOvernight && checkOutOvernight) {
        checkInOvernight.addEventListener('change', updateNightsCount);
        checkOutOvernight.addEventListener('change', updateNightsCount);
        updateNightsCount(); // Initialize on page load
    }
    
    if (checkIn) {
        checkIn.addEventListener('change', function() {
            if (stayType === 'dayuse') {
                // For day use, update the display and set check-out to same date
                updateDayUseDateDisplay();
            } else if (checkOut) {
                // For overnight, set check-out to next day
                if (this.value) {
                    const nextDay = new Date(this.value);
                    nextDay.setDate(nextDay.getDate() + 1);
                    checkOut.min = nextDay.toISOString().split('T')[0];
                    if (checkOut.value && checkOut.value <= this.value) {
                        checkOut.value = nextDay.toISOString().split('T')[0];
                    }
                }
            }
        });
    }
    
    // Initialize day use date display if applicable
    if (stayType === 'dayuse') {
        updateDayUseDateDisplay();
    }
    
    // Autocomplete for pickup location in book.php (improved like flights)
    const pickupLocationInputBook = document.getElementById('pickup_location_input_book');
    const suggestionsDivBook = document.getElementById('location_suggestions_book');
    const popularLocationsBook = <?php echo json_encode($popular_locations ?? []); ?>;
    
    if (pickupLocationInputBook && popularLocationsBook.length > 0) {
        pickupLocationInputBook.addEventListener('input', function() {
            filterCarLocationSuggestions('book', this.value);
        });
        
        pickupLocationInputBook.addEventListener('focus', function() {
            if (this.value.trim()) {
                filterCarLocationSuggestions('book', this.value);
            }
        });
        
        document.addEventListener('click', function(e) {
            if (!pickupLocationInputBook.contains(e.target) && !suggestionsDivBook.contains(e.target)) {
                suggestionsDivBook.classList.add('hidden');
            }
        });
    }
    
    function filterCarLocationSuggestions(type, searchTerm) {
        const suggestionsDiv = type === 'book' ? suggestionsDivBook : null;
        if (!suggestionsDiv) return;
        
        const searchLower = searchTerm.toLowerCase().trim();
        
        if (!searchLower) {
            suggestionsDiv.classList.add('hidden');
            return;
        }
        
        const filtered = popularLocationsBook.filter(loc => 
            loc.toLowerCase().includes(searchLower)
        ).slice(0, 10);
        
        if (filtered.length === 0) {
            suggestionsDiv.classList.add('hidden');
            return;
        }
        
        suggestionsDiv.innerHTML = '';
        filtered.forEach(loc => {
            const item = document.createElement('div');
            item.className = 'px-4 py-2 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 last:border-b-0 text-sm text-gray-800';
            item.textContent = loc;
            item.onmousedown = function(e) {
                e.preventDefault();
                pickupLocationInputBook.value = loc;
                suggestionsDiv.classList.add('hidden');
            };
            suggestionsDiv.appendChild(item);
        });
        
        suggestionsDiv.classList.remove('hidden');
    }
    
    function selectLocationBook(location) {
        if (pickupLocationInputBook) {
            pickupLocationInputBook.value = location;
            suggestionsDivBook.classList.add('hidden');
            pickupLocationInputBook.focus();
        }
    }
});

// Validate hotel search - require location
function validateHotelSearch() {
    const stayType = document.getElementById('stay_type_input').value;
    const locationInput = stayType === 'dayuse' ? 
        document.getElementById('hotel_destination_dayuse') : 
        document.getElementById('hotel_destination_overnight');
    
    if (!locationInput || !locationInput.value.trim()) {
        alert('Please enter a destination or property location to search for hotels.');
        return false;
    }
    
    return true;
}

// Validate car search - require pickup location
function validateCarSearch() {
    const pickupLocation = document.getElementById('pickup_location_input_book').value.trim();
    
    if (!pickupLocation) {
        alert('Please enter a pickup location to search for car rentals.');
        return false;
    }
    
    return true;
}
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

