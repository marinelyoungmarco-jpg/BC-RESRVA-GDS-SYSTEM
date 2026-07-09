<?php
/**
 * Student Hotel Search Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Separate page for hotel search, matching flights.php design.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Search Hotels';

require_once __DIR__ . '/../models/Hotel.php';

$hotelModel = new Hotel();

// Get search parameters (auto-fill dates when empty: today = check-in, tomorrow = check-out)
$stay_type = isset($_GET['stay_type']) ? $_GET['stay_type'] : 'overnight';
$check_in = isset($_GET['check_in']) ? trim($_GET['check_in']) : date('Y-m-d');
$check_out = isset($_GET['check_out']) ? trim($_GET['check_out']) : date('Y-m-d', strtotime('+1 day'));
$rooms = isset($_GET['rooms']) ? (int)$_GET['rooms'] : 1;
$adults = isset($_GET['adults']) ? (int)$_GET['adults'] : 1;
$children = isset($_GET['children']) ? (int)$_GET['children'] : 0;
$hotel_location = isset($_GET['hotel_location']) ? trim($_GET['hotel_location']) : null;

// Get all available hotel locations for autocomplete
$all_hotels = $hotelModel->readAll();
$all_hotel_locations = array_unique(array_column($all_hotels, 'location'));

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

// Extract city names (without airport codes) for hotel search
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

// Combine: database locations + city names + airport names (city only, no "City (CODE)")
$all_hotel_locations = array_unique(array_merge($all_hotel_locations, $city_names, $airport_names));
$all_hotel_locations = array_values(array_filter($all_hotel_locations, function($loc) {
    return strpos($loc, ' (') === false; // Exclude "Manila (MNL)" style
}));
sort($all_hotel_locations);

$hotels_hero_img = '../assets/images/hotels-hero.jpg';
$hotels_hero_style = file_exists(__DIR__ . '/' . $hotels_hero_img) ? 'background-image: url(\'' . $hotels_hero_img . '\'); background-size: cover; background-position: center;' : '';

require_once __DIR__ . '/includes/student_header.php';
?>
<!-- Hero: save your image as  assets/images/hotels-hero.jpg -->
<section class="relative min-h-[420px] flex flex-col rounded-xl overflow-hidden mb-8 bg-gradient-to-br from-gray-100 to-gray-200" style="<?php echo $hotels_hero_style; ?>">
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
            <a href="hotels.php" class="w-11 h-11 rounded-full bg-indigo-600 text-white border-2 border-indigo-600 flex items-center justify-center shadow-md" title="Hotels">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            </a>
            <a href="cars.php" class="w-11 h-11 rounded-full bg-white text-gray-600 border border-gray-300 hover:border-indigo-400 hover:text-indigo-600 flex items-center justify-center shadow-sm transition" title="Car Rentals">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 11-4 0 2 2 0 014 0zM16 17a2 2 0 11-4 0 2 2 0 014 0zM5.5 3h13l2 4H3.5l2-4zM4 9h16v8H4V9z"/></svg>
            </a>
        </div>
        <div class="flex-1 flex flex-col justify-center max-w-xl">
            <h1 class="text-4xl md:text-5xl font-bold text-white tracking-tight drop-shadow-sm">Rest in Comfort</h1>
            <p class="mt-3 text-lg text-gray-200">Find and book the perfect stay anywhere you travel.</p>
        </div>
    </div>
</section>

<!-- Glass search form -->
<div class="bg-white/80 backdrop-blur-md rounded-2xl shadow-xl border border-white/50 p-6 mb-6">
    <h2 class="text-xl font-bold text-gray-800 mb-4">Hotel Search</h2>
    <form method="GET" action="hotel_results.php" id="hotelSearchForm" onsubmit="return validateHotelSearch()" class="grid grid-cols-1 md:grid-cols-5 gap-4" autocomplete="off">
        <input type="hidden" name="stay_type" id="stay_type_input" value="overnight">
        
        <!-- Destination/Property Search -->
        <div class="relative md:col-span-2">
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

        <!-- Check-in, Nights, Check-out (grouped to remove gap) -->
        <div class="md:col-span-2 flex flex-wrap items-end gap-2">
            <div class="min-w-0 flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-2">Check-in</label>
                <input type="date" name="check_in" id="check_in_date_overnight" 
                       value="<?php echo htmlspecialchars($check_in); ?>"
                       min="<?php echo date('Y-m-d'); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       onchange="updateNightsCount()">
            </div>
            <div class="flex items-center pb-2 shrink-0">
                <span id="nights_display" class="text-xs text-gray-500 whitespace-nowrap">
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
            <div class="min-w-0 flex-1">
                <label class="block text-sm font-medium text-gray-700 mb-2">Check-out</label>
                <input type="date" name="check_out" id="check_out_date_overnight" 
                       value="<?php echo htmlspecialchars($check_out); ?>"
                       min="<?php echo $check_in ? date('Y-m-d', strtotime($check_in . ' +1 day')) : date('Y-m-d', strtotime('+1 day')); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                       onchange="updateNightsCount()">
            </div>
        </div>

        <!-- Rooms and Guests Selection -->
        <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-2">Rooms and Guests</label>
                <div class="relative">
                    <button type="button" onclick="toggleGuestRoomSelector()" 
                            class="w-full px-3 pr-10 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 text-left bg-white hover:bg-gray-50 relative">
                        <span id="guest_room_display_overnight" class="font-semibold text-gray-700">
                            <?php echo $rooms . ' room' . ($rooms != 1 ? 's' : '') . ', ' . $adults . ' adult' . ($adults != 1 ? 's' : '') . ($children > 0 ? ', ' . $children . ' child' . ($children != 1 ? 'ren' : '') : ''); ?>
                        </span>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </span>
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
        <div class="flex items-end md:col-span-5">
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2.5 rounded-lg font-semibold flex items-center justify-center gap-2 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                Search
            </button>
        </div>
    </form>
</div>

<script>
// Available hotel locations for autocomplete
const availableHotelLocations = <?php echo json_encode($all_hotel_locations); ?>;

// Update nights count
function updateNightsCount() {
    const checkIn = document.getElementById('check_in_date_overnight');
    const checkOut = document.getElementById('check_out_date_overnight');
    const nightsDisplay = document.getElementById('nights_display');
    
    if (checkIn && checkOut) {
        // Update check-out minimum date
        if (checkIn.value) {
            const checkInDate = new Date(checkIn.value);
            const nextDay = new Date(checkInDate);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOut.min = nextDay.toISOString().split('T')[0];
        }
        
        // Calculate and display nights
        if (checkIn.value && checkOut.value) {
            const checkInDate = new Date(checkIn.value);
            const checkOutDate = new Date(checkOut.value);
            
            if (checkOutDate > checkInDate) {
                const diffTime = checkOutDate - checkInDate;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                if (nightsDisplay) {
                    nightsDisplay.textContent = diffDays + ' night' + (diffDays !== 1 ? 's' : '');
                }
            } else {
                if (nightsDisplay) {
                    nightsDisplay.textContent = '0 nights';
                }
            }
        } else {
            if (nightsDisplay) {
                nightsDisplay.textContent = '0 nights';
            }
        }
    }
}

// Update guest/room display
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

// Hotel autocomplete functions
function filterHotelSuggestions(type, searchTerm) {
    const inputId = 'hotel_destination_overnight';
    const suggestionsId = 'hotel_suggestions_overnight';
    
    const searchLower = searchTerm.toLowerCase().trim();
    const suggestionsDiv = document.getElementById(suggestionsId);
    const popularDiv = document.getElementById('popular_destinations_overnight');
    
    if (popularDiv) {
        popularDiv.classList.add('hidden');
    }
    
    if (!searchLower) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
    const filtered = availableHotelLocations.filter(location => 
        location.toLowerCase().includes(searchLower)
    );
    
    if (filtered.length === 0) {
        suggestionsDiv.classList.add('hidden');
        return;
    }
    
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
    const inputId = 'hotel_destination_overnight';
    const input = document.getElementById(inputId);
    const popularDiv = document.getElementById('popular_destinations_overnight');
    
    if (input && input.value.trim()) {
        filterHotelSuggestions(type, input.value);
    } else if (popularDiv) {
        popularDiv.classList.remove('hidden');
    }
}

function hideHotelSuggestions(type) {
    setTimeout(() => {
        const suggestionsDiv = document.getElementById('hotel_suggestions_overnight');
        const popularDiv = document.getElementById('popular_destinations_overnight');
        if (suggestionsDiv) {
            suggestionsDiv.classList.add('hidden');
        }
        if (popularDiv) {
            popularDiv.classList.add('hidden');
        }
    }, 200);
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
        updateGuestRoomDisplay();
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
        updateGuestRoomDisplay();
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
        updateGuestRoomDisplay();
    }
}

// Validate hotel search
function validateHotelSearch() {
    const locationInput = document.getElementById('hotel_destination_overnight');
    
    if (!locationInput || !locationInput.value.trim()) {
        alert('Please enter a destination or property location to search for hotels.');
        return false;
    }
    
    return true;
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
    
    // Initialize date handlers
    const checkInOvernight = document.getElementById('check_in_date_overnight');
    const checkOutOvernight = document.getElementById('check_out_date_overnight');
    
    if (checkInOvernight && checkOutOvernight) {
        checkInOvernight.addEventListener('change', updateNightsCount);
        checkOutOvernight.addEventListener('change', updateNightsCount);
        updateNightsCount();
    }
});
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>
