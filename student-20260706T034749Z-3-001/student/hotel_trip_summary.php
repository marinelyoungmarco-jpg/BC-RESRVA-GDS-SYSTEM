<?php
/**
 * Hotel Trip Summary - Review Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 5: Trip Summary (Review only)
 * Displays all booking details for review before final confirmation.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Trip Summary - Review Your Booking';

require_once __DIR__ . '/../models/Hotel.php';

$hotelModel = new Hotel();

// Get booking parameters from POST
$hotel_id = isset($_POST['hotel_id']) ? (int)$_POST['hotel_id'] : null;
$check_in = isset($_POST['check_in']) ? $_POST['check_in'] : '';
$check_out = isset($_POST['check_out']) ? $_POST['check_out'] : '';
$rooms = isset($_POST['rooms']) ? (int)$_POST['rooms'] : 1;
$adults = isset($_POST['adults']) ? (int)$_POST['adults'] : 1;
$children = isset($_POST['children']) ? (int)$_POST['children'] : 0;
$stay_type = isset($_POST['stay_type']) ? $_POST['stay_type'] : 'overnight';
$nights = isset($_POST['nights']) ? (int)$_POST['nights'] : 1;
$room_type = isset($_POST['room_type']) ? $_POST['room_type'] : 'Standard Room';
$room_price_per_night = isset($_POST['room_price_per_night']) ? (float)$_POST['room_price_per_night'] : 0;

// Hotel guest information (first/last or legacy full name)
$hotel_guest_first_name = isset($_POST['hotel_guest_first_name']) ? trim($_POST['hotel_guest_first_name']) : '';
$hotel_guest_last_name = isset($_POST['hotel_guest_last_name']) ? trim($_POST['hotel_guest_last_name']) : '';
$hotel_guest_name = trim($hotel_guest_first_name . ' ' . $hotel_guest_last_name);
if (empty($hotel_guest_name)) {
    $hotel_guest_name = isset($_POST['hotel_guest_name']) ? trim($_POST['hotel_guest_name']) : '';
}
$room_bed_preference = isset($_POST['room_bed_preference']) ? trim($_POST['room_bed_preference']) : '';
$estimated_arrival_time = isset($_POST['estimated_arrival_time']) ? trim($_POST['estimated_arrival_time']) : '';
$hotel_special_requests = isset($_POST['hotel_special_requests']) ? trim($_POST['hotel_special_requests']) : '';
$guest_details_confirmed = isset($_POST['guest_details_confirmed']) ? (int)$_POST['guest_details_confirmed'] : 0;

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

// Get guest information from POST
$guest_titles = isset($_POST['guest_title']) ? $_POST['guest_title'] : [];
$guest_first_names = isset($_POST['guest_first_name']) ? $_POST['guest_first_name'] : [];
$guest_middle_names = isset($_POST['guest_middle_name']) ? $_POST['guest_middle_name'] : [];
$guest_last_names = isset($_POST['guest_last_name']) ? $_POST['guest_last_name'] : [];
$guest_types = isset($_POST['guest_type']) ? $_POST['guest_type'] : [];
$guest_rooms = isset($_POST['guest_room']) ? $_POST['guest_room'] : [];
$guest_birth_days = isset($_POST['guest_birth_day']) ? $_POST['guest_birth_day'] : [];
$guest_birth_months = isset($_POST['guest_birth_month']) ? $_POST['guest_birth_month'] : [];
$guest_birth_years = isset($_POST['guest_birth_year']) ? $_POST['guest_birth_year'] : [];
$guest_nationalities = isset($_POST['guest_nationality']) ? $_POST['guest_nationality'] : [];
$guest_passport_numbers = isset($_POST['guest_passport_number']) ? $_POST['guest_passport_number'] : [];
$guest_passport_expiries = isset($_POST['guest_passport_expiry']) ? $_POST['guest_passport_expiry'] : [];

// Get contact information
$contact_first_name = isset($_POST['contact_first_name']) ? trim($_POST['contact_first_name']) : '';
$contact_last_name = isset($_POST['contact_last_name']) ? trim($_POST['contact_last_name']) : '';
$contact_email = isset($_POST['contact_email']) ? trim($_POST['contact_email']) : '';
$contact_country = isset($_POST['contact_country']) ? trim($_POST['contact_country']) : '';
$contact_country_code = isset($_POST['contact_country_code']) ? trim($_POST['contact_country_code']) : '';
$contact_phone = isset($_POST['contact_phone']) ? trim($_POST['contact_phone']) : '';
$notification_method = isset($_POST['notification_method']) ? trim($_POST['notification_method']) : 'both';

// Build guest list for display
$guest_list = [];
for ($i = 0; $i < count($guest_first_names); $i++) {
    $guest_list[] = [
        'title' => isset($guest_titles[$i]) ? $guest_titles[$i] : '',
        'gender' => '',
        'first_name' => isset($guest_first_names[$i]) ? $guest_first_names[$i] : '',
        'middle_name' => isset($guest_middle_names[$i]) ? $guest_middle_names[$i] : '',
        'last_name' => isset($guest_last_names[$i]) ? $guest_last_names[$i] : '',
        'type' => isset($guest_types[$i]) ? $guest_types[$i] : 'Adult',
        'room' => isset($guest_rooms[$i]) ? $guest_rooms[$i] : 1,
        'birth_day' => isset($guest_birth_days[$i]) ? $guest_birth_days[$i] : '',
        'birth_month' => isset($guest_birth_months[$i]) ? $guest_birth_months[$i] : '',
        'birth_year' => isset($guest_birth_years[$i]) ? $guest_birth_years[$i] : '',
        'nationality' => isset($guest_nationalities[$i]) ? $guest_nationalities[$i] : '',
        'passport_number' => isset($guest_passport_numbers[$i]) ? $guest_passport_numbers[$i] : '',
        'passport_expiry' => isset($guest_passport_expiries[$i]) ? $guest_passport_expiries[$i] : ''
    ];
}

// Calculate price
$base_price = $room_price_per_night * $rooms * $nights;
$taxes_fees = $base_price * 0.12; // 12% tax
$total_price = $base_price + $taxes_fees;

require_once __DIR__ . '/includes/student_header.php';
?>

<style>
@media print {
    @page {
        size: landscape;
        margin: 0.5in;
    }
    .no-print {
        display: none !important;
    }
    body {
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
}
</style>

<div class="max-w-8xl mx-auto px-4 py-6">
    <!-- Summary Header with Copy/Print -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-2">
                <span class="text-2xl">📄</span>
                <h1 class="text-2xl font-bold text-gray-800">Summary</h1>
            </div>
            <div class="flex items-center space-x-3 no-print">
                <button onclick="copySummary()" class="px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50 text-sm font-medium text-gray-700 flex items-center space-x-1">
                    <span>Copy</span>
                    <span>▼</span>
                </button>
                <button onclick="window.print()" class="px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50 text-sm font-medium text-gray-700">
                    Print
                </button>
            </div>
        </div>

        <!-- Hotel Summary Content - Landscape Layout -->
        <div id="summaryContent" class="space-y-4">
            <!-- Dates -->
            <?php 
            $checkInDate = $check_in ? new DateTime($check_in) : null;
            $checkOutDate = $check_out ? new DateTime($check_out) : null;
            if ($checkInDate && $checkOutDate):
            ?>
                <div>
                    <p class="text-lg font-bold text-gray-800">
                        <?php echo strtoupper($checkInDate->format('l, F d')); ?> - <?php echo strtoupper($checkOutDate->format('l, F d')); ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Hotel Name and Status (single image per hotel: hotel_{id}.jpg) -->
            <?php
            $hotel_image_path = __DIR__ . '/../storage/hotels/hotel_' . ($hotel['hotel_id'] ?? 0) . '.jpg';
            $hotel_image_url = file_exists($hotel_image_path) ? '../storage/hotels/hotel_' . ($hotel['hotel_id'] ?? 0) . '.jpg' : null;
            ?>
            <div class="flex items-start gap-4">
                <?php if ($hotel_image_url): ?>
                    <img src="<?php echo htmlspecialchars($hotel_image_url); ?>" alt="<?php echo htmlspecialchars($hotel['hotel_name']); ?>" class="w-20 h-20 object-cover rounded-lg border border-gray-200 flex-shrink-0">
                <?php endif; ?>
                <div>
                    <div class="mb-2">
                        <div class="flex items-center space-x-2">
                            <p class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($hotel['hotel_name']); ?></p>
                            <?php if (!empty($hotel['category'])): ?>
                                <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-sm font-semibold">
                                    <?php echo htmlspecialchars($hotel['category']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($hotel['description'])): ?>
                            <p class="text-sm text-gray-700 mt-1"><?php echo htmlspecialchars($hotel['description']); ?></p>
                        <?php endif; ?>
                    </div>
                    <p class="text-sm text-gray-700">
                        <span class="font-semibold text-green-600">CONFIRMED</span>
                    </p>
                </div>
            </div>

            <!-- Booking Details Grid - Landscape Layout (3 columns) -->
            <div class="grid grid-cols-3 gap-6 border-t border-gray-200 pt-4 text-sm">
                <div>
                    <p class="text-gray-600 mb-1">Check In</p>
                    <p class="font-semibold text-gray-800">
                        <?php echo $check_in ? date('l, F d', strtotime($check_in)) : 'N/A'; ?>
                        <?php if (!empty($hotel['check_in_time'])): ?>
                            <span class="text-gray-500 text-xs">at <?php echo date('g:i A', strtotime($hotel['check_in_time'])); ?></span>
                        <?php else: ?>
                            <span class="text-gray-500 text-xs">(15:00 – 22:00)</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Check Out</p>
                    <p class="font-semibold text-gray-800">
                        <?php echo $check_out ? date('l, F d', strtotime($check_out)) : 'N/A'; ?>
                        <?php if (!empty($hotel['check_out_time'])): ?>
                            <span class="text-gray-500 text-xs">at <?php echo date('g:i A', strtotime($hotel['check_out_time'])); ?></span>
                        <?php else: ?>
                            <span class="text-gray-500 text-xs">(Before 11:00)</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Night(s)</p>
                    <p class="font-semibold text-gray-800"><?php echo $nights > 0 ? $nights : 'N/A'; ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Room(s)</p>
                    <p class="font-semibold text-gray-800"><?php echo $rooms; ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Adults</p>
                    <p class="font-semibold text-gray-800"><?php echo $adults > 0 ? $adults : 'N/A'; ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Children</p>
                    <p class="font-semibold text-gray-800"><?php echo $children > 0 ? $children : '0'; ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Room Type</p>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($room_type); ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Rate per Night</p>
                    <p class="font-semibold text-gray-800">₱ <?php echo number_format($room_price_per_night, 2); ?></p>
                </div>
            </div>

            <!-- Address, Phone, Terms, Remarks - Landscape Layout (2 columns) -->
            <div class="grid grid-cols-2 gap-6 border-t border-gray-200 pt-4 text-sm">
                <div>
                    <p class="text-gray-600 mb-1">Address</p>
                    <p class="font-semibold text-gray-800">
                        <?php echo htmlspecialchars($hotel['address'] ?? $hotel['location'] ?? ($hotel['city'] ?? '') . ', ' . ($hotel['country'] ?? '')); ?>
                        <?php if (!empty($hotel['google_maps_link'])): ?>
                            <br><a href="<?php echo htmlspecialchars($hotel['google_maps_link']); ?>" target="_blank" class="text-blue-600 hover:underline text-xs">📍 View on Google Maps</a>
                        <?php elseif (!empty($hotel['latitude']) && !empty($hotel['longitude'])): ?>
                            <br><a href="https://www.google.com/maps?q=<?php echo htmlspecialchars($hotel['latitude']); ?>,<?php echo htmlspecialchars($hotel['longitude']); ?>" target="_blank" class="text-blue-600 hover:underline text-xs">📍 View on Google Maps</a>
                        <?php endif; ?>
                    </p>
                </div>
                <?php if (!empty($hotel['phone'])): ?>
                <div>
                    <p class="text-gray-600 mb-1">Phone</p>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($hotel['phone']); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Hotel Guest Information -->
            <?php if (!empty($hotel_guest_name)): ?>
            <div class="border-t border-gray-200 pt-4 text-sm">
                <p class="text-gray-600 mb-1">Hotel Guest Name</p>
                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($hotel_guest_name); ?></p>
            </div>
            <?php endif; ?>

            <!-- Room Preferences -->
            <?php if (!empty($room_bed_preference) || !empty($estimated_arrival_time)): ?>
            <div class="border-t border-gray-200 pt-4 text-sm">
                <p class="text-sm font-semibold text-gray-700 mb-2">Room Preferences</p>
                <?php if (!empty($room_bed_preference)): ?>
                    <p class="text-xs text-gray-600 mb-1">Bed Preference: <span class="font-semibold"><?php echo htmlspecialchars($room_bed_preference); ?></span></p>
                <?php endif; ?>
                <?php if (!empty($estimated_arrival_time)): ?>
                    <p class="text-xs text-gray-600">Estimated Arrival: <span class="font-semibold"><?php echo htmlspecialchars($estimated_arrival_time); ?></span></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Special Requests -->
            <?php if (!empty($hotel_special_requests)): ?>
            <div class="border-t border-gray-200 pt-4 text-sm">
                <p class="text-gray-600 mb-1">Special Requests</p>
                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($hotel_special_requests); ?></p>
                <p class="text-xs text-gray-500 italic mt-1">Subject to hotel availability</p>
            </div>
            <?php endif; ?>

            <!-- Hotel Policy -->
            <div class="border-t border-gray-200 pt-4 text-sm">
                <p class="text-sm font-semibold text-gray-700 mb-2">Hotel Rules and Management Policies</p>
                <div class="space-y-2 text-xs text-gray-600">
                    <p>To ensure a comfortable and pleasant stay for all guests, Hotel Management kindly requests your cooperation in observing the following policies. By checking in, guests agree to comply with these guidelines and use only the rooms assigned to them.</p>
                    <p><strong>Check-in Time:</strong> 15:00 – 22:00 hours</p>
                    <p><strong>Check-out Time:</strong> 11:00 hours</p>
                </div>
            </div>

            <!-- Guest Details -->
            <div class="border-t border-gray-200 pt-4 text-sm">
                <p class="text-sm font-semibold text-gray-700 mb-3">Guest Details</p>
                <div class="space-y-2">
                    <?php foreach ($guest_list as $index => $guest): ?>
                        <p class="text-xs text-gray-600">Guest <?php echo $index + 1; ?>: <?php echo htmlspecialchars(($guest['title'] ? $guest['title'] . ' ' : '') . $guest['first_name'] . ' ' . ($guest['middle_name'] ? $guest['middle_name'] . ' ' : '') . $guest['last_name']); ?> (<?php echo htmlspecialchars($guest['type']); ?>, Room <?php echo $guest['room']; ?>)</p>
                        <?php if (!empty($guest['birth_day']) && !empty($guest['birth_month']) && !empty($guest['birth_year'])): ?>
                            <p class="text-xs text-gray-500 ml-4">DOB: <?php echo htmlspecialchars($guest['birth_month'] . '/' . $guest['birth_day'] . '/' . $guest['birth_year']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($guest['nationality'])): ?>
                            <p class="text-xs text-gray-500 ml-4">Nationality: <?php echo htmlspecialchars($guest['nationality']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($guest['passport_number'])): ?>
                            <p class="text-xs text-gray-500 ml-4">Passport: <?php echo htmlspecialchars($guest['passport_number']); ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Contact Details -->
            <div class="border-t border-gray-200 pt-4 text-sm">
                <p class="text-sm font-semibold text-gray-700 mb-3">Contact Information</p>
                <div class="grid grid-cols-2 gap-4 text-xs text-gray-600">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($contact_first_name . ' ' . $contact_last_name); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($contact_email); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($contact_country_code . ' ' . $contact_phone); ?></p>
                    <p><strong>Country:</strong> <?php echo htmlspecialchars($contact_country); ?></p>
                </div>
            </div>

            <!-- Price Summary -->
            <div class="border-t border-gray-200 pt-4">
                <p class="text-sm font-semibold text-gray-700 mb-3">Price Summary</p>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-gray-600 mb-1 text-xs">
                        <span>Room rate (<?php echo $nights; ?> night<?php echo $nights != 1 ? 's' : ''; ?>)</span>
                        <span>₱ <?php echo number_format($base_price, 2); ?></span>
                    </div>
                    <div class="flex justify-between text-gray-600 mb-1 text-xs">
                        <span>Taxes and fees (12%)</span>
                        <span>₱ <?php echo number_format($taxes_fees, 2); ?></span>
                    </div>
                    <div class="flex justify-between text-gray-600 text-xs">
                        <span>Processing cost</span>
                        <span class="text-green-600 font-semibold">FREE</span>
                    </div>
                    <div class="border-t border-gray-300 pt-3 mt-3 flex justify-between">
                        <span class="font-bold text-gray-800">Total</span>
                        <span class="font-bold text-red-600 text-lg">₱ <?php echo number_format($total_price, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="mt-6 bg-white rounded-lg shadow-md p-6 no-print">
        <form method="POST" action="hotel_confirm_booking.php" class="space-y-3" autocomplete="off">
                    <!-- Pass all data through hidden fields -->
                    <input type="hidden" name="hotel_id" value="<?php echo $hotel_id; ?>">
                    <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
                    <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
                    <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
                    <input type="hidden" name="adults" value="<?php echo $adults; ?>">
                    <input type="hidden" name="children" value="<?php echo $children; ?>">
                    <input type="hidden" name="stay_type" value="<?php echo htmlspecialchars($stay_type); ?>">
                    <input type="hidden" name="nights" value="<?php echo $nights; ?>">
                    <input type="hidden" name="room_type" value="<?php echo htmlspecialchars($room_type); ?>">
                    <input type="hidden" name="room_price_per_night" value="<?php echo $room_price_per_night; ?>">
                    <input type="hidden" name="hotel_guest_first_name" value="<?php echo htmlspecialchars($hotel_guest_first_name); ?>">
                    <input type="hidden" name="hotel_guest_last_name" value="<?php echo htmlspecialchars($hotel_guest_last_name); ?>">
                    <input type="hidden" name="room_bed_preference" value="<?php echo htmlspecialchars($room_bed_preference); ?>">
                    <input type="hidden" name="estimated_arrival_time" value="<?php echo htmlspecialchars($estimated_arrival_time); ?>">
                    <input type="hidden" name="hotel_special_requests" value="<?php echo htmlspecialchars($hotel_special_requests); ?>">
                    <input type="hidden" name="guest_details_confirmed" value="<?php echo $guest_details_confirmed; ?>">
                    
                    <?php foreach ($guest_list as $index => $guest): ?>
                        <input type="hidden" name="guest_title[]" value="<?php echo htmlspecialchars($guest['title'] ?? ''); ?>">
                        <input type="hidden" name="guest_first_name[]" value="<?php echo htmlspecialchars($guest['first_name']); ?>">
                        <input type="hidden" name="guest_middle_name[]" value="<?php echo htmlspecialchars($guest['middle_name']); ?>">
                        <input type="hidden" name="guest_last_name[]" value="<?php echo htmlspecialchars($guest['last_name']); ?>">
                        <input type="hidden" name="guest_type[]" value="<?php echo htmlspecialchars($guest['type']); ?>">
                        <input type="hidden" name="guest_room[]" value="<?php echo $guest['room']; ?>">
                        <input type="hidden" name="guest_birth_day[]" value="<?php echo htmlspecialchars($guest['birth_day'] ?? ''); ?>">
                        <input type="hidden" name="guest_birth_month[]" value="<?php echo htmlspecialchars($guest['birth_month'] ?? ''); ?>">
                        <input type="hidden" name="guest_birth_year[]" value="<?php echo htmlspecialchars($guest['birth_year'] ?? ''); ?>">
                        <input type="hidden" name="guest_nationality[]" value="<?php echo htmlspecialchars($guest['nationality'] ?? ''); ?>">
                        <input type="hidden" name="guest_passport_number[]" value="<?php echo htmlspecialchars($guest['passport_number'] ?? ''); ?>">
                        <input type="hidden" name="guest_passport_expiry[]" value="<?php echo htmlspecialchars($guest['passport_expiry'] ?? ''); ?>">
                    <?php endforeach; ?>
                    
                    <input type="hidden" name="contact_first_name" value="<?php echo htmlspecialchars($contact_first_name); ?>">
                    <input type="hidden" name="contact_last_name" value="<?php echo htmlspecialchars($contact_last_name); ?>">
                    <input type="hidden" name="contact_email" value="<?php echo htmlspecialchars($contact_email); ?>">
                    <input type="hidden" name="contact_country" value="<?php echo htmlspecialchars($contact_country); ?>">
                    <input type="hidden" name="contact_country_code" value="<?php echo htmlspecialchars($contact_country_code); ?>">
                    <input type="hidden" name="contact_phone" value="<?php echo htmlspecialchars($contact_phone); ?>">
                    <input type="hidden" name="notification_method" value="<?php echo htmlspecialchars($notification_method); ?>">
                    
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-4 rounded-lg font-semibold text-lg">
                Confirm Booking
            </button>
        </form>
        <!-- Back to Edit: POST all data so checkout form stays filled -->
        <form method="POST" action="hotel_checkout.php" class="mt-3" autocomplete="off">
            <input type="hidden" name="hotel_id" value="<?php echo $hotel_id; ?>">
            <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
            <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
            <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
            <input type="hidden" name="adults" value="<?php echo $adults; ?>">
            <input type="hidden" name="children" value="<?php echo $children; ?>">
            <input type="hidden" name="stay_type" value="<?php echo htmlspecialchars($stay_type); ?>">
            <input type="hidden" name="nights" value="<?php echo $nights; ?>">
            <input type="hidden" name="room_type" value="<?php echo htmlspecialchars($room_type); ?>">
            <input type="hidden" name="room_price_per_night" value="<?php echo $room_price_per_night; ?>">
            <input type="hidden" name="hotel_guest_first_name" value="<?php echo htmlspecialchars($hotel_guest_first_name); ?>">
            <input type="hidden" name="hotel_guest_last_name" value="<?php echo htmlspecialchars($hotel_guest_last_name); ?>">
            <input type="hidden" name="room_bed_preference" value="<?php echo htmlspecialchars($room_bed_preference); ?>">
            <input type="hidden" name="room_bed_type" value="<?php echo htmlspecialchars($room_bed_preference); ?>">
            <input type="hidden" name="estimated_arrival_time" value="<?php echo htmlspecialchars($estimated_arrival_time); ?>">
            <input type="hidden" name="hotel_special_requests" value="<?php echo htmlspecialchars($hotel_special_requests); ?>">
            <input type="hidden" name="guest_details_confirmed" value="<?php echo $guest_details_confirmed; ?>">
            <?php foreach ($guest_list as $index => $guest): ?>
                <input type="hidden" name="guest_title[]" value="<?php echo htmlspecialchars($guest['title'] ?? ''); ?>">
                <input type="hidden" name="guest_first_name[]" value="<?php echo htmlspecialchars($guest['first_name']); ?>">
                <input type="hidden" name="guest_middle_name[]" value="<?php echo htmlspecialchars($guest['middle_name']); ?>">
                <input type="hidden" name="guest_last_name[]" value="<?php echo htmlspecialchars($guest['last_name']); ?>">
                <input type="hidden" name="guest_type[]" value="<?php echo htmlspecialchars($guest['type']); ?>">
                <input type="hidden" name="guest_room[]" value="<?php echo $guest['room']; ?>">
                <input type="hidden" name="guest_birth_day[]" value="<?php echo htmlspecialchars($guest['birth_day'] ?? ''); ?>">
                <input type="hidden" name="guest_birth_month[]" value="<?php echo htmlspecialchars($guest['birth_month'] ?? ''); ?>">
                <input type="hidden" name="guest_birth_year[]" value="<?php echo htmlspecialchars($guest['birth_year'] ?? ''); ?>">
                <input type="hidden" name="guest_nationality[]" value="<?php echo htmlspecialchars($guest['nationality'] ?? ''); ?>">
                <input type="hidden" name="guest_passport_number[]" value="<?php echo htmlspecialchars($guest['passport_number'] ?? ''); ?>">
                <input type="hidden" name="guest_passport_expiry[]" value="<?php echo htmlspecialchars($guest['passport_expiry'] ?? ''); ?>">
            <?php endforeach; ?>
            <input type="hidden" name="contact_first_name" value="<?php echo htmlspecialchars($contact_first_name); ?>">
            <input type="hidden" name="contact_last_name" value="<?php echo htmlspecialchars($contact_last_name); ?>">
            <input type="hidden" name="contact_email" value="<?php echo htmlspecialchars($contact_email); ?>">
            <input type="hidden" name="contact_country" value="<?php echo htmlspecialchars($contact_country); ?>">
            <input type="hidden" name="contact_country_code" value="<?php echo htmlspecialchars($contact_country_code); ?>">
            <input type="hidden" name="contact_phone" value="<?php echo htmlspecialchars($contact_phone); ?>">
            <input type="hidden" name="notification_method" value="<?php echo htmlspecialchars($notification_method); ?>">
            <button type="submit" class="block w-full text-center bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-3 rounded-lg font-medium">
                ← Back to Edit
            </button>
        </form>
    </div>
</div>

<script>
function copySummary() {
    const summaryText = document.getElementById('summaryContent').innerText;
    navigator.clipboard.writeText(summaryText).then(() => {
        alert('Summary copied to clipboard!');
    });
}
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

