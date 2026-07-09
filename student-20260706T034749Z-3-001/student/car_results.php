<?php
/**
 * Car Search Results Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Displays car rental search results in a dedicated results page.
 * Allows editing search criteria and selecting cars.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Car Search Results';

require_once __DIR__ . '/../models/Car.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Hotel.php';

$carModel = new Car();
$bookingModel = new BookingItem();
$hotelModel = new Hotel();

// Get search parameters from URL
$car_type = isset($_GET['car_type']) && $_GET['car_type'] !== '' ? trim($_GET['car_type']) : null;
$car_price_min = isset($_GET['car_price_min']) && $_GET['car_price_min'] !== '' ? (float)$_GET['car_price_min'] : null;
$car_price_max = isset($_GET['car_price_max']) && $_GET['car_price_max'] !== '' ? (float)$_GET['car_price_max'] : null;
$pickup_date = isset($_GET['pickup_date']) ? $_GET['pickup_date'] : '';
$dropoff_date = isset($_GET['dropoff_date']) ? $_GET['dropoff_date'] : '';
require_once __DIR__ . '/../includes/time_helper.php';
$pickup_time = isset($_GET['pickup_time']) ? normalizeTimeTo30Min($_GET['pickup_time'], '10:00') : '10:00';
$dropoff_time = isset($_GET['dropoff_time']) ? normalizeTimeTo30Min($_GET['dropoff_time'], '10:00') : '10:00';
$pickup_location = isset($_GET['pickup_location']) ? trim($_GET['pickup_location']) : '';

// Get car rental specific pickup locations
$all_cars_db = $carModel->readAll();
$car_db_locations = [];
foreach ($all_cars_db as $car) {
    if (!empty($car['location'])) {
        $car_db_locations[] = $car['location'];
    }
}

// Car rental specific pickup locations (rental offices, parking lots, specific addresses)
$car_pickup_locations = [
    // Manila Area
    'Manila - NAIA Terminal 1 Car Rental Office',
    'Manila - NAIA Terminal 2 Car Rental Office',
    'Manila - NAIA Terminal 3 Car Rental Office',
    'Manila - SM Mall of Asia Car Rental Center',
    'Manila - Greenbelt 3 Car Rental Office',
    'Manila - Robinsons Place Car Rental',
    'Makati - Ayala Center Car Rental Office',
    'Makati - Glorietta Car Rental Center',
    'Pasay - SM Mall of Asia Car Rental',
    'Quezon City - SM North EDSA Car Rental',
    'Quezon City - Trinoma Car Rental Office',
    'Taguig - BGC Car Rental Center',
    'Mandaluyong - SM Megamall Car Rental',
    
    // Cebu Area
    'Cebu - Mactan Airport Car Rental Office',
    'Cebu - SM City Cebu Car Rental',
    'Cebu - Ayala Center Cebu Car Rental',
    'Cebu - IT Park Car Rental Office',
    'Cebu - Fuente Circle Car Rental',
    
    // Davao Area
    'Davao - Francisco Bangoy Airport Car Rental',
    'Davao - SM City Davao Car Rental',
    'Davao - Abreeza Mall Car Rental Office',
    'Davao - Gaisano Mall Car Rental',
    
    // Boracay Area
    'Boracay - Caticlan Port Car Rental Office',
    'Boracay - Station 1 Car Rental',
    'Boracay - Station 2 Car Rental',
    'Boracay - Station 3 Car Rental',
    
    // Other Popular Locations
    'Baguio - SM City Baguio Car Rental',
    'Tagaytay - Picnic Grove Car Rental',
    'Tagaytay - Sky Ranch Car Rental Office',
    'Puerto Princesa - Airport Car Rental Office',
    'Puerto Princesa - Robinsons Place Car Rental',
    'Iloilo - SM City Iloilo Car Rental',
    'Iloilo - Airport Car Rental Office',
    'Bacolod - SM City Bacolod Car Rental',
    'Bacolod - Airport Car Rental Office',
    'Cagayan de Oro - Limketkai Mall Car Rental',
    'Cagayan de Oro - Airport Car Rental Office',
    'Zamboanga - SM City Zamboanga Car Rental',
    'Daraga - LCC Mall Car Rental',
    'Naga - SM City Naga Car Rental',
    'Batangas - Port Car Rental Office',
    'Subic - Freeport Zone Car Rental',
    'Angeles - SM City Clark Car Rental',
    'Clark - Airport Car Rental Office',
    
    // General City Locations
    'Manila Downtown Car Rental',
    'Makati Business District Car Rental',
    'Cebu Downtown Car Rental',
    'Davao Downtown Car Rental'
];

// Merge database locations with predefined car locations
$popular_locations = array_unique(array_merge($car_pickup_locations, $car_db_locations));
sort($popular_locations);

// Fetch cars based on search filters (from admin-managed CAR table)
// Pass pickup_location only if it's not empty, otherwise null
$search_location = !empty($pickup_location) ? $pickup_location : null;
$all_cars_filtered = $carModel->readAll($car_type, $car_price_min, $car_price_max, $search_location);
// Only show Available cars to students (exclude Rented/Maintenance)
$cars = array_filter($all_cars_filtered, function($c) {
    $status = $c['availability_status'] ?? 'Available';
    return $status === 'Available';
});

// Pagination for cars
$items_per_page = 10;
$current_page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$total_cars = count($cars);
$total_pages_cars = ceil($total_cars / $items_per_page);
$offset_cars = ($current_page - 1) * $items_per_page;
$paginated_cars = array_slice($cars, $offset_cars, $items_per_page);

// Get unique values for filter dropdowns
$all_cars = $carModel->readAll();
$unique_car_types = array_unique(array_column($all_cars, 'type'));
sort($unique_car_types);

// Calculate rental days
$rental_days = 1;
if ($pickup_date && $dropoff_date) {
    $rental_days = max(1, (int)((strtotime($dropoff_date) - strtotime($pickup_date)) / 86400));
}

require_once __DIR__ . '/includes/student_header.php';
?>

<!-- Progress Bar -->
<div class="mb-8">
    <div class="flex items-center justify-center mb-4">
        <div class="flex items-center space-x-2">
            <!-- Step 1: Search Car -->
            <div class="flex items-center">
                <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                    ✓
                </div>
                <span class="ml-2 text-sm font-medium text-gray-600">Search Car</span>
            </div>
            <div class="w-12 h-1 bg-indigo-600"></div>
            
            <!-- Step 2: Car Results -->
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                    2
                </div>
                <span class="ml-2 font-medium text-indigo-600">Car Results</span>
            </div>
            <div class="w-12 h-1 bg-gray-300"></div>
            
            <!-- Step 3: Car Selection -->
            <div class="flex items-center">
                <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                    3
                </div>
                <span class="ml-2 text-sm font-medium text-gray-600">Car Selection</span>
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
            
            <!-- Step 7: Rental Confirmation -->
            <div class="flex items-center">
                <div class="w-8 h-8 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center font-semibold text-sm">
                    7
                </div>
                <span class="ml-2 text-sm font-medium text-gray-600">Rental Confirmation</span>
            </div>
        </div>
    </div>
</div>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Car Rental Search Results</h1>
        <p class="text-gray-600">Find your perfect rental car<?php echo $pickup_location ? ' in ' . htmlspecialchars($pickup_location) : ''; ?></p>
    </div>
    <button type="button" id="editSearchToggle" class="inline-flex items-center gap-2 px-4 py-2 border border-indigo-600 text-indigo-600 hover:bg-indigo-50 rounded-lg font-medium transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
        Edit Search
    </button>
</div>

<!-- Edit Search Panel (collapsible) - layout matches main cars.php search -->
<div id="editSearchPanel" class="hidden mb-3 bg-white rounded-lg shadow-md p-4 border border-gray-200">
    <h3 class="text-base font-bold text-gray-800 mb-2">Modify your search</h3>
    <form method="GET" action="car_results.php" id="carSearchForm" class="grid grid-cols-1 md:grid-cols-4 gap-3" onsubmit="return validateCarSearchResults()" autocomplete="off">
        <!-- Pickup Location -->
        <div class="relative">
            <label class="block text-sm font-medium text-gray-700 mb-1">Pickup Location</label>
            <input type="text" 
                   id="pickup_location_input"
                   name="pickup_location" 
                   value="<?php echo htmlspecialchars($pickup_location); ?>"
                   placeholder="e.g. Manila"
                   autocomplete="off"
                   required
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                   oninput="filterCarLocationSuggestionsResults(this.value)"
                   onfocus="if(this.value.trim()) filterCarLocationSuggestionsResults(this.value)"
                   onblur="setTimeout(function(){document.getElementById('location_suggestions').classList.add('hidden');}, 200)">
            <div id="location_suggestions" class="hidden absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto">
                <!-- Suggestions will be populated by JavaScript -->
            </div>
        </div>
        <!-- Pickup Date & Time -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Pickup Date & Time</label>
            <div class="flex gap-2">
                <input type="date" 
                       name="pickup_date" 
                       id="editSearchPickupDate"
                       value="<?php echo htmlspecialchars($pickup_date); ?>"
                       min="<?php echo date('Y-m-d'); ?>"
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       onchange="updateEditSearchDropoffMin()">
                <select name="pickup_time" class="w-28 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <?php renderTimeOptions30Min($pickup_time, '10:00'); ?>
                </select>
            </div>
        </div>
        <!-- Drop-off Date & Time -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Drop-off Date & Time</label>
            <div class="flex gap-2">
                <input type="date" 
                       name="dropoff_date" 
                       id="editSearchDropoffDate"
                       value="<?php echo htmlspecialchars($dropoff_date); ?>"
                       min="<?php echo $pickup_date ? date('Y-m-d', strtotime($pickup_date . ' +1 day')) : date('Y-m-d', strtotime('+1 day')); ?>"
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <select name="dropoff_time" class="w-28 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <?php renderTimeOptions30Min($dropoff_time, '10:00'); ?>
                </select>
            </div>
        </div>
        <!-- Car Type -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Car Type</label>
            <select name="car_type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">All Types</option>
                <?php foreach ($unique_car_types as $type): ?>
                    <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $car_type === $type ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($type); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- Price range (optional) -->
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Price per day (₱) <span class="text-gray-500 font-normal">optional</span></label>
            <div class="flex gap-2 items-center">
                <input type="number" step="0.01" min="0" name="car_price_min" 
                       value="<?php echo $car_price_min !== null ? $car_price_min : ''; ?>"
                       placeholder="Min" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <span class="text-gray-500">–</span>
                <input type="number" step="0.01" min="0" name="car_price_max" 
                       value="<?php echo $car_price_max !== null ? $car_price_max : ''; ?>"
                       placeholder="Max" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
        </div>
        <!-- Search Again button -->
        <div class="flex items-end md:col-span-4">
            <button type="submit" class="w-full md:w-auto bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-lg font-semibold transition">
                Search Again
            </button>
        </div>
    </form>
</div>

<!-- Main Content: Filters + Results -->
<div class="flex flex-col lg:flex-row gap-6 items-start">
    <!-- Left Sidebar: Filters -->
    <div class="lg:w-64">
        <div class="bg-white rounded-lg shadow-md p-3 sticky top-4">
            <h3 class="font-bold text-gray-800 mb-2">Filters</h3>
            
            <form method="GET" action="car_results.php" id="filterForm" class="space-y-3" autocomplete="off">
                <!-- Preserve search parameters -->
                <input type="hidden" name="pickup_location" value="<?php echo htmlspecialchars($pickup_location); ?>">
                <input type="hidden" name="pickup_date" value="<?php echo htmlspecialchars($pickup_date); ?>">
                <input type="hidden" name="dropoff_date" value="<?php echo htmlspecialchars($dropoff_date); ?>">
                <input type="hidden" name="pickup_time" value="<?php echo htmlspecialchars($pickup_time); ?>">
                <input type="hidden" name="dropoff_time" value="<?php echo htmlspecialchars($dropoff_time); ?>">
                
                <!-- Car Type Filter -->
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Car Type</label>
                    <select name="car_type" 
                            onchange="document.getElementById('filterForm').submit()"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                        <option value="">All Types</option>
                        <?php foreach ($unique_car_types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $car_type === $type ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Price Filter -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Price per day (₱)</label>
                    <div class="space-y-1">
                        <div class="flex items-center space-x-2">
                            <input type="number" step="0.01" min="0" name="car_price_min" 
                                   value="<?php echo $car_price_min !== null ? $car_price_min : ''; ?>"
                                   placeholder="Min" 
                                   class="w-full px-2 py-1 border border-gray-300 rounded text-sm">
                            <span>-</span>
                            <input type="number" step="0.01" min="0" name="car_price_max" 
                                   value="<?php echo $car_price_max !== null ? $car_price_max : ''; ?>"
                                   placeholder="Max" 
                                   class="w-full px-2 py-1 border border-gray-300 rounded text-sm">
                        </div>
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-2 rounded text-sm font-medium">
                            Apply Price Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Section: Car Listings -->
    <div class="lg:w-3/4">
        <!-- Results Header -->
        <div class="bg-white rounded-lg shadow-md p-4 mb-4">
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-lg font-bold text-gray-800">
                        <?php echo count($cars); ?> car<?php echo count($cars) != 1 ? 's' : ''; ?> found
                        <?php if ($pickup_location): ?>
                            <span class="text-sm font-normal text-gray-600">
                                in <?php echo htmlspecialchars($pickup_location); ?>
                            </span>
                        <?php endif; ?>
                    </h2>
                    <?php if ($pickup_date && $dropoff_date): 
                        $pickup_time_formatted = date('g:i A', strtotime($pickup_time));
                        $dropoff_time_formatted = date('g:i A', strtotime($dropoff_time));
                    ?>
                        <p class="text-sm text-gray-600 mt-1">
                            Pickup: <?php echo date('M j, Y', strtotime($pickup_date)); ?> at <?php echo $pickup_time_formatted; ?> | 
                            Drop-off: <?php echo date('M j, Y', strtotime($dropoff_date)); ?> at <?php echo $dropoff_time_formatted; ?>
                            (<?php echo $rental_days; ?> day<?php echo $rental_days != 1 ? 's' : ''; ?>)
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Cars List -->
        <?php if (empty($cars)): ?>
            <div class="bg-white rounded-lg shadow-md p-8 text-center text-gray-500">
                <p>No cars found. Try adjusting your search criteria.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($paginated_cars as $car): 
                    $total_price = $car['price_per_day'] * $rental_days;
                    $taxes_fees = $total_price * 0.12; // 12% tax
                    $grand_total = $total_price + $taxes_fees;
                    
                    // Get car image (single image per car: car_{id}.jpg from admin)
                    $car_image_path = __DIR__ . '/../storage/cars/car_' . $car['car_id'] . '.jpg';
                    $car_image_url = file_exists($car_image_path) 
                        ? '../storage/cars/car_' . $car['car_id'] . '.jpg'
                        : null;
                ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow">
                        <div class="flex flex-col md:flex-row">
                            <!-- Car Image -->
                            <div class="md:w-1/3 h-48 md:h-auto relative overflow-hidden">
                                <?php if ($car_image_url): ?>
                                    <img src="<?php echo htmlspecialchars($car_image_url); ?>" 
                                         alt="<?php echo htmlspecialchars($car['model']); ?>"
                                         class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full bg-gradient-to-br from-blue-100 to-indigo-100 flex items-center justify-center">
                                        <span class="text-6xl">🚗</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Car Details -->
                            <div class="md:w-2/3 p-6 flex flex-col justify-between">
                                <div>
                                    <!-- Car Name (Brand + Model) and Type -->
                                    <div class="flex items-start justify-between mb-2">
                                        <div>
                                            <h3 class="text-xl font-bold text-gray-800 mb-1">
                                                <?php 
                                                $brandModel = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? ''));
                                                echo htmlspecialchars($brandModel ?: ($car['model'] ?? '—')); 
                                                ?>
                                            </h3>
                                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                                <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm font-semibold">
                                                    <?php echo htmlspecialchars($car['type'] ?? '—'); ?>
                                                </span>
                                                <?php if (!empty($car['location'])): ?>
                                                    <span class="text-xs text-gray-600">📍 <?php echo htmlspecialchars($car['location']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Features (from admin car data) -->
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
                                </div>
                                
                                <!-- Price and Action -->
                                <div class="flex items-end justify-between mt-4 pt-4 border-t border-gray-200">
                                    <div>
                                        <p class="text-sm text-gray-600">Price for <?php echo $rental_days; ?> day<?php echo $rental_days != 1 ? 's' : ''; ?></p>
                                        <p class="text-2xl font-bold text-indigo-600">₱<?php echo number_format($grand_total, 0); ?></p>
                                        <p class="text-xs text-gray-500 mt-1">₱<?php echo number_format($car['price_per_day'], 0); ?> per day</p>
                                    </div>
                                    <a href="car_selection.php?car_id=<?php echo $car['car_id']; ?>&pickup_date=<?php echo urlencode($pickup_date); ?>&dropoff_date=<?php echo urlencode($dropoff_date); ?>&pickup_time=<?php echo urlencode($pickup_time); ?>&dropoff_time=<?php echo urlencode($dropoff_time); ?>&pickup_location=<?php echo urlencode($pickup_location); ?>&rental_days=<?php echo $rental_days; ?>" 
                                       class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold inline-block text-center">
                                        Select Car >
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination for Cars -->
            <?php if ($total_pages_cars > 1): ?>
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
                        Page <?php echo $current_page; ?> of <?php echo $total_pages_cars; ?>
                    </span>
                    <?php if ($current_page < $total_pages_cars): ?>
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

<script>
// Available locations for autocomplete
const popularLocationsResults = <?php echo json_encode($popular_locations); ?>;

function filterCarLocationSuggestionsResults(searchTerm) {
    const suggestionsDiv = document.getElementById('location_suggestions');
    const searchLower = searchTerm.toLowerCase().trim();
    
    if (!searchLower) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    const filtered = popularLocationsResults.filter(loc => 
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
            document.getElementById('pickup_location_input').value = loc;
            suggestionsDiv.classList.add('hidden');
        };
        suggestionsDiv.appendChild(item);
    });
    
    suggestionsDiv.classList.remove('hidden');
}

// Hide suggestions when clicking outside
document.addEventListener('click', function(e) {
    const pickupLocationInput = document.getElementById('pickup_location_input');
    const suggestionsDiv = document.getElementById('location_suggestions');
    if (pickupLocationInput && suggestionsDiv && !pickupLocationInput.contains(e.target) && !suggestionsDiv.contains(e.target)) {
        suggestionsDiv.classList.add('hidden');
    }
});

function selectLocation(location) {
    const pickupLocationInput = document.getElementById('pickup_location_input');
    const suggestionsDiv = document.getElementById('location_suggestions');
    if (pickupLocationInput) {
        pickupLocationInput.value = location;
        suggestionsDiv.classList.add('hidden');
        pickupLocationInput.focus();
    }
}

// When pickup date changes in edit search panel, update dropoff min date
function updateEditSearchDropoffMin() {
    var pickup = document.getElementById('editSearchPickupDate');
    var dropoff = document.getElementById('editSearchDropoffDate');
    if (!pickup || !dropoff) return;
    var pickupVal = pickup.value;
    if (!pickupVal) return;
    var minDropoff = new Date(pickupVal);
    minDropoff.setDate(minDropoff.getDate() + 1);
    var minStr = minDropoff.toISOString().slice(0, 10);
    dropoff.setAttribute('min', minStr);
    if (dropoff.value && dropoff.value < minStr) dropoff.value = minStr;
}

// Validate car search - require pickup location
function validateCarSearchResults() {
    const pickupLocation = document.getElementById('pickup_location_input').value.trim();
    
    if (!pickupLocation) {
        alert('Please enter a pickup location to search for car rentals.');
        return false;
    }
    
    return true;
}

// Edit Search Toggle
document.addEventListener('DOMContentLoaded', function() {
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

