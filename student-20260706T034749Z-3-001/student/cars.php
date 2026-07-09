<?php
/**
 * Student Car Rental Search Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Separate page for car rental search, matching flights.php design.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Search Car Rentals';

require_once __DIR__ . '/../models/Car.php';
require_once __DIR__ . '/../models/Hotel.php';

$carModel = new Car();
$hotelModel = new Hotel();

// Get search parameters (auto-fill dates when empty: today = pickup, tomorrow = dropoff)
$car_type = isset($_GET['car_type']) ? trim($_GET['car_type']) : null;
$pickup_location = isset($_GET['pickup_location']) ? trim($_GET['pickup_location']) : '';
$pickup_date = isset($_GET['pickup_date']) ? $_GET['pickup_date'] : date('Y-m-d');
$dropoff_date = isset($_GET['dropoff_date']) ? $_GET['dropoff_date'] : date('Y-m-d', strtotime('+1 day'));
require_once __DIR__ . '/../includes/time_helper.php';
$pickup_time = isset($_GET['pickup_time']) ? normalizeTimeTo30Min($_GET['pickup_time'], '10:00') : '10:00';
$dropoff_time = isset($_GET['dropoff_time']) ? normalizeTimeTo30Min($_GET['dropoff_time'], '10:00') : '10:00';

// Get popular pickup locations (city only, no airport codes like "Manila (MNL)")
$all_hotels = $hotelModel->readAll();
$hotel_locations = array_unique(array_column($all_hotels, 'location'));
$philippine_airports = [
    'Manila (MNL)', 'Cebu (CEB)', 'Davao (DVO)', 'Boracay (MPH)', 'Puerto Princesa (PPS)',
    'Iloilo (ILO)', 'Bacolod (BCD)', 'Clark (CRK)', 'General Santos (GES)', 'Cagayan de Oro (CGY)',
    'Zamboanga (ZAM)', 'Legazpi (DRP)', 'Naga (WNP)', 'Tacloban (TAC)', 'Kalibo (KLO)',
    'Tagbilaran (TAG)', 'Dumaguete (DGT)', 'Butuan (BXU)', 'Surigao (SUG)', 'Roxas (RXS)',
    'Laoag (LAO)', 'Tuguegarao (TUG)', 'Cauayan (CYZ)', 'San Jose (SJI)', 'Busuanga (USU)',
    'El Nido (ENI)', 'Siargao (IAO)', 'Bohol (TAG)', 'Camiguin (CGM)', 'Cotabato (CBO)'
];
$city_names = [];
foreach ($philippine_airports as $airport) {
    $city_names[] = preg_replace('/\s*\([^)]+\)\s*$/', '', $airport);
}
$common_locations = [
    'Manila', 'Makati', 'Quezon City', 'Pasay', 'Cebu City', 'Davao City',
    'Cebu', 'Davao', 'Boracay', 'Puerto Princesa', 'Iloilo', 'Bacolod', 'Clark',
    'Baguio', 'Tagaytay', 'Taguig', 'Mandaluyong', 'Batangas', 'Subic', 'Angeles'
];
$popular_locations = array_unique(array_merge($hotel_locations, $city_names, $common_locations));
$popular_locations = array_values(array_filter($popular_locations, function($loc) {
    return strpos($loc, ' (') === false; // City only, no airport codes
}));
sort($popular_locations);

// Get unique car types
$all_cars = $carModel->readAll();
$unique_car_types = array_unique(array_column($all_cars, 'type'));
sort($unique_car_types);

$cars_hero_img = '../assets/images/cars-hero.jpg';
$cars_hero_style = file_exists(__DIR__ . '/' . $cars_hero_img) ? 'background-image: url(\'' . $cars_hero_img . '\'); background-size: cover; background-position: center;' : '';

require_once __DIR__ . '/includes/student_header.php';
?>
<!-- Hero: save your image as assets/images/cars-hero.jpg -->
<section class="relative min-h-[420px] flex flex-col rounded-xl overflow-hidden mb-8 bg-gradient-to-br from-gray-100 to-gray-200" style="<?php echo $cars_hero_style; ?>">
    <div class="absolute inset-0 flex items-center justify-center pointer-events-none overflow-hidden">
        <span class="text-[12rem] font-bold text-gray-300/30 tracking-tighter select-none">BC-RESERVA</span>
    </div>
    <!-- Left-side dark overlay for text readability on bright images -->
    <div class="absolute inset-0 bg-gradient-to-r from-black/55 via-black/25 to-transparent pointer-events-none" aria-hidden="true"></div>
    <div class="relative z-10 flex flex-col flex-1 px-6 pt-6 pb-4">
        <div class="flex justify-end gap-2 mb-6">
            <a href="flights.php" class="w-11 h-11 rounded-full bg-white text-gray-600 border border-gray-300 hover:border-indigo-400 hover:text-indigo-600 flex items-center justify-center shadow-sm transition" title="Flights">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V21l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
            </a>
            <a href="hotels.php" class="w-11 h-11 rounded-full bg-white text-gray-600 border border-gray-300 hover:border-indigo-400 hover:text-indigo-600 flex items-center justify-center shadow-sm transition" title="Hotels">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            </a>
            <a href="cars.php" class="w-11 h-11 rounded-full bg-indigo-600 text-white border-2 border-indigo-600 flex items-center justify-center shadow-md" title="Car Rentals">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 11-4 0 2 2 0 014 0zM16 17a2 2 0 11-4 0 2 2 0 014 0zM5.5 3h13l2 4H3.5l2-4zM4 9h16v8H4V9z"/></svg>
            </a>
        </div>
        <div class="flex-1 flex flex-col justify-center max-w-xl">
            <h1 class="text-4xl md:text-5xl font-bold text-white tracking-tight drop-shadow-sm">Hit the Road with Ease</h1>
            <p class="mt-3 text-lg text-gray-200">Find reliable car rentals wherever you go.</p>
        </div>
    </div>
</section>

<!-- Glass search form -->
<div class="bg-white/80 backdrop-blur-md rounded-2xl shadow-xl border border-white/50 p-6 mb-6">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-bold text-gray-800">Car Rental Search</h2>
    </div>
    <form method="GET" action="car_results.php" class="grid grid-cols-1 md:grid-cols-4 gap-4" onsubmit="return validateCarSearch()" autocomplete="off">
        <div class="relative">
            <label class="block text-sm font-medium text-gray-700 mb-2">Pickup Location</label>
            <input type="text" 
                   id="pickup_location_input_book"
                   name="pickup_location" 
                   value="<?php echo htmlspecialchars($pickup_location); ?>"
                   placeholder="e.g. Manila"
                   autocomplete="off"
                   required
                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                   oninput="filterCarLocationSuggestions('book', this.value)"
                   onfocus="if(this.value.trim()) filterCarLocationSuggestions('book', this.value)">
            <div id="location_suggestions_book" class="hidden absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto">
                <!-- Suggestions will be populated by JavaScript -->
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Pickup Date & Time</label>
            <div class="flex gap-2">
                <input type="date" name="pickup_date" 
                       value="<?php echo htmlspecialchars($pickup_date); ?>"
                       min="<?php echo date('Y-m-d'); ?>"
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       onchange="updateDropoffMinDate()">
                <select name="pickup_time" class="w-28 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <?php renderTimeOptions30Min($pickup_time, '10:00'); ?>
                </select>
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Drop-off Date & Time</label>
            <div class="flex gap-2">
                <input type="date" name="dropoff_date" 
                       value="<?php echo htmlspecialchars($dropoff_date); ?>"
                       min="<?php echo $pickup_date ? date('Y-m-d', strtotime($pickup_date . ' +1 day')) : date('Y-m-d', strtotime('+1 day')); ?>"
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <select name="dropoff_time" class="w-28 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <?php renderTimeOptions30Min($dropoff_time, '10:00'); ?>
                </select>
            </div>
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
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-lg font-semibold flex items-center justify-center gap-2 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                Search Cars
            </button>
        </div>
    </form>
</div>

<script>
// Popular locations for car pickup
const popularLocationsBook = <?php echo json_encode($popular_locations); ?>;

// Update drop-off minimum date when pickup date changes
function updateDropoffMinDate() {
    const pickupDate = document.querySelector('input[name="pickup_date"]');
    const dropoffDate = document.querySelector('input[name="dropoff_date"]');
    if (pickupDate && dropoffDate && pickupDate.value) {
        const pickup = new Date(pickupDate.value);
        const nextDay = new Date(pickup);
        nextDay.setDate(nextDay.getDate() + 1);
        dropoffDate.min = nextDay.toISOString().split('T')[0];
        if (dropoffDate.value && dropoffDate.value <= pickupDate.value) {
            dropoffDate.value = nextDay.toISOString().split('T')[0];
        }
    }
}

// Car location autocomplete
function filterCarLocationSuggestions(type, searchTerm) {
    const suggestionsDiv = document.getElementById('location_suggestions_book');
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
            document.getElementById('pickup_location_input_book').value = loc;
            suggestionsDiv.classList.add('hidden');
        };
        suggestionsDiv.appendChild(item);
    });
    
    suggestionsDiv.classList.remove('hidden');
}

// Hide suggestions when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const pickupLocationInputBook = document.getElementById('pickup_location_input_book');
    const suggestionsDivBook = document.getElementById('location_suggestions_book');
    
    if (pickupLocationInputBook && suggestionsDivBook) {
        pickupLocationInputBook.addEventListener('blur', function() {
            setTimeout(function() {
                suggestionsDivBook.classList.add('hidden');
            }, 200);
        });
        
        document.addEventListener('click', function(e) {
            if (!pickupLocationInputBook.contains(e.target) && !suggestionsDivBook.contains(e.target)) {
                suggestionsDivBook.classList.add('hidden');
            }
        });
    }
    
    // Initialize date handlers
    const pickupDate = document.querySelector('input[name="pickup_date"]');
    if (pickupDate) {
        pickupDate.addEventListener('change', updateDropoffMinDate);
    }
});

// Validate car search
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
