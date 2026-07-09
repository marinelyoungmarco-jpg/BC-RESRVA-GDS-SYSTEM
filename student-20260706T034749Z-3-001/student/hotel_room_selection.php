<?php
/**
 * Hotel Room Selection
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 3: Room Selection
 * Allows users to select room type and confirm hotel selection.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Select Room';

require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/RoomType.php';
require_once __DIR__ . '/../includes/map_helpers.php';

$hotelModel = new Hotel();
$roomTypeModel = new RoomType();

// Get parameters from URL
$hotel_id = isset($_GET['hotel_id']) ? (int)$_GET['hotel_id'] : null;
$check_in = isset($_GET['check_in']) && $_GET['check_in'] !== '' ? $_GET['check_in'] : date('Y-m-d');
$check_out = isset($_GET['check_out']) && $_GET['check_out'] !== '' ? $_GET['check_out'] : date('Y-m-d', strtotime('+1 day'));
$rooms = isset($_GET['rooms']) ? (int)$_GET['rooms'] : 1;
$adults = isset($_GET['adults']) ? (int)$_GET['adults'] : 1;
$children = isset($_GET['children']) ? (int)$_GET['children'] : 0;
$stay_type = isset($_GET['stay_type']) ? $_GET['stay_type'] : 'overnight';
$return_to = isset($_GET['return_to']) ? trim($_GET['return_to']) : '';
$return_params = isset($_GET['return_params']) ? trim($_GET['return_params']) : '';
$is_return_to_package = ($return_to === 'flight_hotel_results' || $return_to === 'package_results') && $return_params !== '';

// Validate required hotel
if (!$hotel_id) {
    header('Location: hotel_results.php?error=No hotel selected');
    exit();
}

// Get hotel details
$hotel = $hotelModel->readOne($hotel_id);

if (!$hotel) {
    header('Location: hotel_results.php?error=Hotel not found');
    exit();
}

// Calculate nights
$nights = 1;
if ($stay_type === 'overnight' && $check_in && $check_out) {
    $nights = max(1, (int)((strtotime($check_out) - strtotime($check_in)) / 86400));
} elseif ($stay_type === 'dayuse') {
    $nights = 0; // Day use is not overnight
}

// Fetch room types from database (admin-managed)
$room_types_db = $roomTypeModel->readByHotel($hotel_id, true); // Only active room types

// Calculate available rooms from room types
// If room types exist, availability is based on room types (unlimited per type for now)
// If no room types, use fallback default
$available_rooms_count = !empty($room_types_db) ? 999 : 10; // Large number if room types exist, otherwise default

// Calculate total guests (adults + children, infants don't count for hotel occupancy)
$total_guests = $adults + $children;

// Calculate minimum guests per room (rounded up)
// This ensures each room can accommodate at least the average guests per room
$min_guests_per_room = $rooms > 0 ? ceil($total_guests / $rooms) : $total_guests;

// Convert database format to display format and filter by guest capacity
$room_types = [];
if (!empty($room_types_db)) {
    foreach ($room_types_db as $rt) {
        $max_occupancy = (int)$rt['max_occupancy'];
        
        // Check if this room type can accommodate guests:
        // 1. Each room must accommodate at least min_guests_per_room
        // 2. Total capacity across all rooms must accommodate all guests
        $total_capacity = $max_occupancy * $rooms;
        $can_accommodate = ($max_occupancy >= $min_guests_per_room) && ($total_capacity >= $total_guests);
        
        // Only include room types that can accommodate all guests
        if ($can_accommodate) {
            $room_types[] = [
                'room_type_id' => $rt['room_type_id'],
                'type' => $rt['type_name'],
                'description' => $rt['description'] ?? '',
                'bed_type' => $rt['bed_type'] ?? '',
                'max_occupancy' => $max_occupancy,
                'size' => $rt['size'] ?? '',
                'amenities' => is_array($rt['amenities']) ? $rt['amenities'] : [],
                'price_per_night' => (float)$rt['price_per_night'],
                'image' => !empty($rt['image_path']) ? '../' . $rt['image_path'] : '🏨'
            ];
        }
    }
} else {
    // Fallback to default room types if none are configured
    // Filter fallback room types based on guest capacity
    $fallback_room_types = [
        [
            'room_type_id' => 0,
            'type' => 'Standard Room',
            'description' => 'Comfortable room with basic amenities',
            'bed_type' => '1 Double Bed or 2 Single Beds',
            'max_occupancy' => 2,
            'size' => '25 sqm',
            'amenities' => ['Free WiFi', 'Air Conditioning', 'TV', 'Private Bathroom'],
            'price_per_night' => $hotel['price'],
            'image' => '🏨'
        ],
        [
            'room_type_id' => 0,
            'type' => 'Deluxe Room',
            'description' => 'Spacious room with upgraded amenities',
            'bed_type' => '1 King Bed or 2 Double Beds',
            'max_occupancy' => 3,
            'size' => '35 sqm',
            'amenities' => ['Free WiFi', 'Air Conditioning', 'TV', 'Private Bathroom', 'Mini Bar', 'City View'],
            'price_per_night' => $hotel['price'] * 1.3,
            'image' => '🏨'
        ],
        [
            'room_type_id' => 0,
            'type' => 'Suite',
            'description' => 'Luxury suite with separate living area',
            'bed_type' => '1 King Bed',
            'max_occupancy' => 4,
            'size' => '50 sqm',
            'amenities' => ['Free WiFi', 'Air Conditioning', 'TV', 'Private Bathroom', 'Mini Bar', 'City View', 'Living Area', 'Balcony'],
            'price_per_night' => $hotel['price'] * 1.8,
            'image' => '🏨'
        ]
    ];
    
    // Filter fallback room types based on guest capacity
    foreach ($fallback_room_types as $rt) {
        $max_occupancy = (int)$rt['max_occupancy'];
        
        // Check if this room type can accommodate guests:
        // 1. Each room must accommodate at least min_guests_per_room
        // 2. Total capacity across all rooms must accommodate all guests
        $total_capacity = $max_occupancy * $rooms;
        $can_accommodate = ($max_occupancy >= $min_guests_per_room) && ($total_capacity >= $total_guests);
        
        if ($can_accommodate) {
            $room_types[] = $rt;
        }
    }
}

// Calculate total price (default to first room type if available)
$base_price = !empty($room_types) ? $room_types[0]['price_per_night'] : $hotel['price'];
$total_price = $base_price * $rooms * $nights;
$taxes_fees = $total_price * 0.12; // 12% tax
$grand_total = $total_price + $taxes_fees;

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-6">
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
                <div class="w-12 h-1 bg-green-500"></div>
                
                <!-- Step 2: Hotel Results -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Hotel Results</span>
                </div>
                <div class="w-12 h-1 bg-indigo-600"></div>
                
                <!-- Step 3: Room Selection -->
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                        3
                    </div>
                    <span class="ml-2 font-medium text-indigo-600">Room Selection</span>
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

    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Select Your Room</h1>
        <p class="text-gray-600">Choose the perfect room for your stay</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column: Room Options -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Hotel Summary -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-start space-x-4">
                    <!-- Hotel Image -->
                    <div class="w-48 h-48 flex-shrink-0">
                        <?php
                        // Get hotel image from file system
                        $image_path = __DIR__ . '/../storage/hotels/hotel_' . $hotel['hotel_id'] . '.jpg';
                        $image_url = file_exists($image_path) 
                            ? '../storage/hotels/hotel_' . $hotel['hotel_id'] . '.jpg'
                            : 'https://via.placeholder.com/300x200/E5E7EB/9CA3AF?text=' . urlencode(substr($hotel['hotel_name'], 0, 20));
                        ?>
                        <img src="<?php echo htmlspecialchars($image_url); ?>" 
                             alt="<?php echo htmlspecialchars($hotel['hotel_name']); ?>"
                             class="w-full h-full object-cover rounded-lg border border-gray-300">
                    </div>
                    <div class="flex-1">
                        <div class="mb-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($hotel['hotel_name']); ?></h2>
                                <?php if (!empty($hotel['category'])): ?>
                                    <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm font-semibold">
                                        <?php echo htmlspecialchars($hotel['category']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <p class="text-gray-600 mb-2">📍 <?php echo htmlspecialchars($hotel['location'] ?? ($hotel['city'] ?? '') . ', ' . ($hotel['country'] ?? '')); ?></p>
                            <?php $maps_url = hotel_google_maps_url($hotel); if ($maps_url): ?>
                                <a href="<?php echo htmlspecialchars($maps_url); ?>" target="_blank" rel="noopener" class="text-blue-600 hover:underline text-sm inline-flex items-center gap-1">📍 View on Google Maps</a>
                            <?php endif; ?>
                            <?php if (!empty($hotel['description'])): ?>
                                <p class="text-sm text-gray-700 mt-2"><?php echo htmlspecialchars($hotel['description']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($hotel['check_in_time']) || !empty($hotel['check_out_time'])): ?>
                                <div class="flex items-center space-x-4 text-sm text-gray-600 mt-2">
                                    <?php if (!empty($hotel['check_in_time'])): ?>
                                        <span>🕐 Check-in: <?php echo date('g:i A', strtotime($hotel['check_in_time'])); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($hotel['check_out_time'])): ?>
                                        <span>🕐 Check-out: <?php echo date('g:i A', strtotime($hotel['check_out_time'])); ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($hotel['phone']) || !empty($hotel['email']) || !empty($hotel['address'])): ?>
                                <div class="text-sm text-gray-600 mt-2 space-y-1">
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
                        </div>
                        <div class="flex flex-wrap gap-4 text-sm text-gray-600">
                            <div>
                                <span class="font-semibold">Check-in:</span> 
                                <?php echo $check_in ? date('D, M d, Y', strtotime($check_in)) : 'Not selected'; ?>
                            </div>
                            <div>
                                <span class="font-semibold">Check-out:</span> 
                                <?php echo $check_out ? date('D, M d, Y', strtotime($check_out)) : 'Not selected'; ?>
                            </div>
                            <div>
                                <span class="font-semibold">Nights:</span> 
                                <?php echo $nights; ?> night<?php echo $nights != 1 ? 's' : ''; ?>
                            </div>
                            <div>
                                <span class="font-semibold">Guests:</span> 
                                <?php echo $adults; ?> adult<?php echo $adults != 1 ? 's' : ''; ?><?php echo $children > 0 ? ', ' . $children . ' child' . ($children != 1 ? 'ren' : '') : ''; ?>
                            </div>
                            <div>
                                <span class="font-semibold">Rooms:</span> 
                                <?php echo $rooms; ?> room<?php echo $rooms != 1 ? 's' : ''; ?>
                                <?php if ($rooms > $available_rooms_count): ?>
                                    <span class="text-red-600 text-xs ml-1">(Only <?php echo $available_rooms_count; ?> available)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Room Types -->
            <div class="space-y-4">
                <div class="mb-4">
                    <h3 class="text-xl font-bold text-gray-800">Available Room Types</h3>
                </div>
                <?php foreach ($room_types as $index => $room): 
                    // Check if enough rooms are available
                    // If room types exist, assume availability (room types manage their own availability)
                    // For now, if room types exist, allow booking (availability managed per room type in future)
                    $can_book = !empty($room_types_db) ? true : ($available_rooms_count >= $rooms);
                    $rooms_available_for_type = !empty($room_types_db) ? 'Available' : $available_rooms_count;
                ?>
                    <div class="bg-white rounded-lg shadow-md border-2 <?php echo $can_book ? 'border-gray-200 hover:border-indigo-500' : 'border-red-200 opacity-75'; ?> transition-colors">
                        <div class="p-6">
                            <div class="flex items-start space-x-4">
                                <?php if (!empty($room['image']) && strpos($room['image'], '../') === 0): ?>
                                    <img src="<?php echo htmlspecialchars($room['image']); ?>" 
                                         alt="<?php echo htmlspecialchars($room['type']); ?>"
                                         class="w-20 h-20 object-cover rounded border border-gray-300">
                                <?php else: ?>
                                    <div class="text-5xl"><?php echo $room['image'] ?? '🏨'; ?></div>
                                <?php endif; ?>
                                <div class="flex-1">
                                    <div class="flex items-start justify-between mb-3">
                                        <div>
                                            <h4 class="text-xl font-bold text-gray-800 mb-1"><?php echo htmlspecialchars($room['type']); ?></h4>
                                            <p class="text-sm text-gray-600 mb-2"><?php echo htmlspecialchars($room['description']); ?></p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-2xl font-bold text-indigo-600">₱<?php echo number_format($room['price_per_night'], 0); ?></p>
                                            <p class="text-xs text-gray-500">per night</p>
                                        </div>
                                    </div>
                                    
                                    <div class="grid grid-cols-2 gap-4 mb-4 text-sm">
                                        <div>
                                            <span class="font-semibold text-gray-700">Bed:</span>
                                            <span class="text-gray-600"> <?php echo htmlspecialchars($room['bed_type']); ?></span>
                                        </div>
                                        <div>
                                            <span class="font-semibold text-gray-700">Size:</span>
                                            <span class="text-gray-600"> <?php echo htmlspecialchars($room['size']); ?></span>
                                        </div>
                                        <div>
                                            <span class="font-semibold text-gray-700">Max Occupancy:</span>
                                            <span class="text-gray-600"> <?php echo $room['max_occupancy']; ?> guests</span>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <p class="text-sm font-semibold text-gray-700 mb-2">Amenities:</p>
                                        <div class="flex flex-wrap gap-2">
                                            <?php foreach ($room['amenities'] as $amenity): ?>
                                                <span class="px-2 py-1 bg-gray-100 text-gray-700 rounded text-xs"><?php echo htmlspecialchars($amenity); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    
                                    <?php if ($can_book): ?>
                                        <?php if ($is_return_to_package): ?>
                                            <a href="<?php echo htmlspecialchars($return_to . '.php?' . $return_params . (strpos($return_params, '=') !== false ? '&' : '') . 'selected_hotel_id=' . $hotel_id . '&selected_hotel_room_type=' . urlencode($room['type']) . '&selected_hotel_room_price=' . urlencode((string)$room['price_per_night'])); ?>"
                                               class="block w-full text-center bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold">
                                                Select this room &amp; return to results →
                                            </a>
                                            <form method="POST" action="hotel_checkout.php" class="mt-3">
                                                <input type="hidden" name="hotel_id" value="<?php echo $hotel_id; ?>">
                                                <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
                                                <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
                                                <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
                                                <input type="hidden" name="adults" value="<?php echo $adults; ?>">
                                                <input type="hidden" name="children" value="<?php echo $children; ?>">
                                                <input type="hidden" name="stay_type" value="<?php echo htmlspecialchars($stay_type); ?>">
                                                <input type="hidden" name="nights" value="<?php echo $nights; ?>">
                                                <input type="hidden" name="room_type" value="<?php echo htmlspecialchars($room['type']); ?>">
                                                <input type="hidden" name="room_type_id" value="<?php echo $room['room_type_id'] ?? 0; ?>">
                                                <input type="hidden" name="room_price_per_night" value="<?php echo $room['price_per_night']; ?>">
                                                <input type="hidden" name="room_bed_type" value="<?php echo htmlspecialchars($room['bed_type'] ?? ''); ?>">
                                                <button type="submit" class="w-full bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium text-sm">
                                                    Book hotel only instead
                                                </button>
                                            </form>
                                        <?php else: ?>
                                        <form method="POST" action="hotel_checkout.php" class="mt-4">
                                            <input type="hidden" name="hotel_id" value="<?php echo $hotel_id; ?>">
                                            <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
                                            <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
                                            <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
                                            <input type="hidden" name="adults" value="<?php echo $adults; ?>">
                                            <input type="hidden" name="children" value="<?php echo $children; ?>">
                                            <input type="hidden" name="stay_type" value="<?php echo htmlspecialchars($stay_type); ?>">
                                            <input type="hidden" name="nights" value="<?php echo $nights; ?>">
                                            <input type="hidden" name="room_type" value="<?php echo htmlspecialchars($room['type']); ?>">
                                            <input type="hidden" name="room_type_id" value="<?php echo $room['room_type_id'] ?? 0; ?>">
                                            <input type="hidden" name="room_price_per_night" value="<?php echo $room['price_per_night']; ?>">
                                            <input type="hidden" name="room_bed_type" value="<?php echo htmlspecialchars($room['bed_type'] ?? ''); ?>">
                                            
                                            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold">
                                                Select This Room →
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg">
                                            <p class="text-red-700 text-sm font-semibold text-center">
                                                Not enough rooms available. Only <?php echo $available_rooms_count; ?> room<?php echo $available_rooms_count != 1 ? 's' : ''; ?> available, but <?php echo $rooms; ?> requested.
                                            </p>
                                            <a href="hotel_results.php?<?php echo http_build_query(['hotel_location' => $hotel['location'] ?? ($hotel['city'] ?? '') . ', ' . ($hotel['country'] ?? ''), 'check_in' => $check_in, 'check_out' => $check_out, 'rooms' => $available_rooms_count, 'adults' => $adults, 'children' => $children]); ?>" 
                                               class="block mt-2 text-center text-blue-600 hover:underline text-sm">
                                                Adjust room count →
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Right Sidebar: Booking Summary -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-4">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Booking Summary</h3>
                
                <div class="space-y-3 mb-4">
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Hotel</p>
                        <p class="text-sm text-gray-600 font-semibold"><?php echo htmlspecialchars($hotel['hotel_name']); ?></p>
                        <?php if (!empty($hotel['category'])): ?>
                            <span class="inline-block bg-blue-100 text-blue-800 px-2 py-0.5 rounded text-xs font-semibold mt-1">
                                <?php echo htmlspecialchars($hotel['category']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Location</p>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($hotel['location'] ?? ($hotel['city'] ?? '') . ', ' . ($hotel['country'] ?? '')); ?></p>
                        <?php $sidebar_maps_url = hotel_google_maps_url($hotel); if ($sidebar_maps_url): ?>
                            <a href="<?php echo htmlspecialchars($sidebar_maps_url); ?>" target="_blank" rel="noopener" class="text-blue-600 hover:underline text-xs">📍 View on Google Maps</a>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Check-in</p>
                        <p class="text-sm text-gray-600"><?php echo $check_in ? date('M d, Y', strtotime($check_in)) : 'Not selected'; ?></p>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Check-out</p>
                        <p class="text-sm text-gray-600"><?php echo $check_out ? date('M d, Y', strtotime($check_out)) : 'Not selected'; ?></p>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Duration</p>
                        <p class="text-sm text-gray-600"><?php echo $nights; ?> night<?php echo $nights != 1 ? 's' : ''; ?></p>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Guests</p>
                        <p class="text-sm text-gray-600"><?php echo $adults; ?> adult<?php echo $adults != 1 ? 's' : ''; ?><?php echo $children > 0 ? ', ' . $children . ' child' . ($children != 1 ? 'ren' : '') : ''; ?></p>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Rooms</p>
                        <p class="text-sm text-gray-600"><?php echo $rooms; ?> room<?php echo $rooms != 1 ? 's' : ''; ?></p>
                    </div>
                </div>
                
                <div class="border-t border-gray-300 pt-4">
                    <p class="text-xs text-gray-500 mb-2">* Final price will be calculated after room selection</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

