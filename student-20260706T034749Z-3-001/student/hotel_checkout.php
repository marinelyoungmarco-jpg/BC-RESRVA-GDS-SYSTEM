<?php
/**
 * Hotel Booking Checkout - Guest Information
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 4: Booking Details (Guest + Contact Info)
 * Collects guest and contact information for hotel booking.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Hotel Booking - Guest Information';

require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../lib/bed_helper.php';
require_once __DIR__ . '/../models/User.php';

$hotelModel = new Hotel();

// Ensure we have full student record (email, mobile_number) for contact form defaults
$userModel = new User();
$fullStudent = $userModel->readOne($student_id);
if ($fullStudent) {
    $student['email'] = $fullStudent['email'] ?? $student['email'] ?? '';
    $student['mobile_number'] = $fullStudent['mobile_number'] ?? '';
}
require_once __DIR__ . '/../includes/name_helper.php';
require_once __DIR__ . '/../includes/format_helpers.php';
$studentNameParts = parseStudentNameForFields($student['name'] ?? '');
// Contact defaults: only used when time is up (timer fills via JS). While time remains, fields stay empty.
$default_contact_first_name = $studentNameParts['first_name'];
$default_contact_last_name = $studentNameParts['last_name'];
$default_contact_email = $student['email'] ?? '';
$default_contact_phone_raw = $student['mobile_number'] ?? '';
$default_contact_phone_normalized = '';
if (!empty($default_contact_phone_raw)) {
    $raw = preg_replace('/[^0-9]/', '', $default_contact_phone_raw);
    if (strlen($raw) === 12 && substr($raw, 0, 2) === '63') $default_contact_phone_normalized = substr($raw, 2);
    elseif (strlen($raw) === 11 && substr($raw, 0, 1) === '0') $default_contact_phone_normalized = substr($raw, 1);
    else $default_contact_phone_normalized = $raw;
}
// Active faculty (for display only – confirmation PDF will also be sent to this email)
$activeFaculty = [];
$activeFacultyList = $userModel->readAll('faculty', 'active');
if (!empty($activeFacultyList)) {
    $activeFaculty = $activeFacultyList[0];
}

// Get booking parameters from POST
$hotel_id = isset($_POST['hotel_id']) ? (int)$_POST['hotel_id'] : null;
$check_in = isset($_POST['check_in']) && $_POST['check_in'] !== '' ? trim($_POST['check_in']) : date('Y-m-d');
$check_out = isset($_POST['check_out']) && $_POST['check_out'] !== '' ? trim($_POST['check_out']) : date('Y-m-d', strtotime('+1 day'));
$rooms = isset($_POST['rooms']) ? (int)$_POST['rooms'] : 1;
$adults = isset($_POST['adults']) ? (int)$_POST['adults'] : 1;
$children = isset($_POST['children']) ? (int)$_POST['children'] : 0;
$stay_type = isset($_POST['stay_type']) ? $_POST['stay_type'] : 'overnight';
$nights = isset($_POST['nights']) ? (int)$_POST['nights'] : 1;
$room_type = isset($_POST['room_type']) ? $_POST['room_type'] : 'Standard Room';
$room_price_per_night = isset($_POST['room_price_per_night']) ? (float)$_POST['room_price_per_night'] : 0;
$room_bed_type = isset($_POST['room_bed_type']) ? trim($_POST['room_bed_type']) : '';
if ($room_bed_type === '' && isset($_POST['room_bed_preference']) && trim($_POST['room_bed_preference']) !== '') {
    $room_bed_type = trim($_POST['room_bed_preference']);
}
$bed_preference_options = extractBedOptionsFromBedType($room_bed_type);
$hotel_guest_first_name_prefill = isset($_POST['hotel_guest_first_name']) ? trim($_POST['hotel_guest_first_name']) : '';
$hotel_guest_last_name_prefill = isset($_POST['hotel_guest_last_name']) ? trim($_POST['hotel_guest_last_name']) : '';
$room_bed_preference_prefill = isset($_POST['room_bed_preference']) ? trim($_POST['room_bed_preference']) : '';
$estimated_arrival_time_prefill = isset($_POST['estimated_arrival_time']) ? trim($_POST['estimated_arrival_time']) : '';
$hotel_special_requests_prefill = isset($_POST['hotel_special_requests']) ? trim($_POST['hotel_special_requests']) : '';
$guest_details_confirmed_prefill = isset($_POST['guest_details_confirmed']) && $_POST['guest_details_confirmed'];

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

// Calculate price
$base_price = $room_price_per_night * $rooms * $nights;
$taxes_fees = $base_price * 0.12; // 12% tax
$total_price = $base_price + $taxes_fees;

// Build guest list (one guest per room, or adults if more rooms than adults)
$total_guests = $adults + $children;
$guest_list = [];
for ($i = 0; $i < max($rooms, $adults); $i++) {
    $guest_list[] = ['type' => ($i < $adults) ? 'Adult' : 'Child', 'room' => min($i + 1, $rooms)];
}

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
                <div class="w-12 h-1 bg-green-500"></div>
                
                <!-- Step 3: Room Selection -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Room Selection</span>
                </div>
                <div class="w-12 h-1 bg-indigo-600"></div>
                
                <!-- Step 4: Booking Details -->
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                        4
                    </div>
                    <span class="ml-2 font-medium text-indigo-600">Booking Details</span>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column: Forms -->
        <div class="lg:col-span-2">
            <form method="POST" action="hotel_trip_summary.php" id="checkoutForm" autocomplete="off">
            <script>
            window.BC_RESERVA_STUDENT_CONTACT = {
                first_name: <?php echo json_encode($default_contact_first_name); ?>,
                last_name: <?php echo json_encode($default_contact_last_name); ?>,
                email: <?php echo json_encode($default_contact_email); ?>,
                phone: <?php echo json_encode($default_contact_phone_normalized); ?>,
                country: 'Philippines'
            };
            </script>
            <div class="space-y-6">
                <input type="hidden" name="hotel_id" value="<?php echo $hotel_id; ?>">
                <input type="hidden" name="stay_type" value="<?php echo htmlspecialchars($stay_type); ?>">
                <input type="hidden" name="room_price_per_night" value="<?php echo $room_price_per_night; ?>">

                <!-- Hotel Stay Details (Read-Only) -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="mb-4">
                        <div class="flex items-center space-x-2 mb-2">
                            <?php
                            // Get hotel image from file system
                            $image_path = __DIR__ . '/../storage/hotels/hotel_' . $hotel['hotel_id'] . '.jpg';
                            $image_url = file_exists($image_path) 
                                ? '../storage/hotels/hotel_' . $hotel['hotel_id'] . '.jpg'
                                : 'https://via.placeholder.com/150x150/E5E7EB/9CA3AF?text=' . urlencode(substr($hotel['hotel_name'], 0, 10));
                            ?>
                            <img src="<?php echo htmlspecialchars($image_url); ?>" 
                                 alt="<?php echo htmlspecialchars($hotel['hotel_name']); ?>"
                                 class="w-24 h-24 object-cover rounded-lg border border-gray-300">
                            <h2 class="text-xl font-bold text-gray-800">Hotel Stay Details</h2>
                        </div>
                        <p class="text-sm text-gray-500 mt-1">These details are confirmed from your selection</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-1">Hotel Name</label>
                            <input type="text" value="<?php echo htmlspecialchars($hotel['hotel_name']); ?>" 
                                   readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-1">Room Type</label>
                            <input type="text" value="<?php echo htmlspecialchars($room_type); ?>" 
                                   readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-1">Check-in Date</label>
                            <input type="text" value="<?php echo $check_in ? date('l, F d, Y', strtotime($check_in)) : 'Not selected'; ?>" 
                                   readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 cursor-not-allowed">
                            <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($check_in); ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-1">Check-out Date</label>
                            <input type="text" value="<?php echo $check_out ? date('l, F d, Y', strtotime($check_out)) : 'Not selected'; ?>" 
                                   readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 cursor-not-allowed">
                            <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($check_out); ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-1">Number of Nights</label>
                            <input type="text" value="<?php echo $nights; ?> night<?php echo $nights != 1 ? 's' : ''; ?>" 
                                   readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 cursor-not-allowed">
                            <input type="hidden" name="nights" value="<?php echo $nights; ?>">
                            <input type="hidden" name="room_type" value="<?php echo htmlspecialchars($room_type); ?>">
                        </div>
                    </div>
                </div>

                <!-- Guest Count (From Search - Read-Only) -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="mb-4">
                        <div class="flex items-center space-x-2 mb-2">
                            <span class="text-2xl">👥</span>
                            <h2 class="text-xl font-bold text-gray-800">Guest Count</h2>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">Number of guests and rooms from your search</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-1">Adults</label>
                            <input type="text" value="<?php echo $adults; ?> adult<?php echo $adults != 1 ? 's' : ''; ?>" 
                                   readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 cursor-not-allowed">
                            <input type="hidden" name="adults" value="<?php echo $adults; ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-1">Children</label>
                            <input type="text" value="<?php echo $children > 0 ? $children . ' child' . ($children != 1 ? 'ren' : '') : '0'; ?>" 
                                   readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 cursor-not-allowed">
                            <input type="hidden" name="children" value="<?php echo $children; ?>">
                            <p class="mt-1 text-xs text-gray-500">Ages 2-11</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-600 mb-1">Rooms</label>
                            <input type="text" value="<?php echo $rooms; ?> room<?php echo $rooms != 1 ? 's' : ''; ?>" 
                                   readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-700 cursor-not-allowed">
                            <input type="hidden" name="rooms" value="<?php echo $rooms; ?>">
                        </div>
                    </div>
                    <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-md">
                        <p class="text-xs text-blue-800">
                            <strong>Note:</strong> Guest count is set from your hotel search. To change it, please go back and update your search.
                        </p>
                    </div>
                </div>

                <!-- Hotel Guest Information -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="mb-4">
                        <div class="flex items-center space-x-2 mb-2">
                            <span class="text-2xl">👤</span>
                            <h2 class="text-xl font-bold text-gray-800">Hotel Guest Information</h2>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">Primary guest name for hotel check-in</p>
                        <p class="text-sm text-red-600 mt-2">*Required field</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Hotel Guest First Name <span class="text-red-600">*</span>
                            </label>
                            <input type="text" name="hotel_guest_first_name" id="hotel_guest_first_name"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                   placeholder="First name"
                                   value="<?php echo htmlspecialchars($hotel_guest_first_name_prefill); ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Hotel Guest Last Name <span class="text-red-600">*</span>
                            </label>
                            <input type="text" name="hotel_guest_last_name" id="hotel_guest_last_name"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                   placeholder="Last name"
                                   value="<?php echo htmlspecialchars($hotel_guest_last_name_prefill); ?>">
                        </div>
                    </div>
                </div>

                <!-- Room Preferences -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="mb-4">
                        <div class="flex items-center space-x-2 mb-2">
                            <span class="text-2xl">🛏️</span>
                            <h2 class="text-xl font-bold text-gray-800">Room Preferences</h2>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">Your room preferences (subject to availability)</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Bed Preference <span class="text-red-600">*</span>
                            </label>
                            <select name="room_bed_preference"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Select Preference</option>
                                <?php foreach ($bed_preference_options as $opt): ?>
                                <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo $room_bed_preference_prefill === $opt ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Estimated Arrival Time <span class="text-red-600">*</span>
                            </label>
                            <select name="estimated_arrival_time"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Select Time</option>
                                <option value="Morning" <?php echo $estimated_arrival_time_prefill === 'Morning' ? 'selected' : ''; ?>>Morning (6:00 AM - 12:00 PM)</option>
                                <option value="Afternoon" <?php echo $estimated_arrival_time_prefill === 'Afternoon' ? 'selected' : ''; ?>>Afternoon (12:00 PM - 6:00 PM)</option>
                                <option value="Evening" <?php echo $estimated_arrival_time_prefill === 'Evening' ? 'selected' : ''; ?>>Evening (6:00 PM - 10:00 PM)</option>
                                <option value="Late Night" <?php echo $estimated_arrival_time_prefill === 'Late Night' ? 'selected' : ''; ?>>Late Night (10:00 PM - 6:00 AM)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Special Requests -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="mb-4">
                        <div class="flex items-center space-x-2 mb-2">
                            <span class="text-2xl">📝</span>
                            <h2 class="text-xl font-bold text-gray-800">Special Requests</h2>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">Any special requests for your stay</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Special Requests <span class="text-gray-500 text-xs">(optional)</span>
                        </label>
                        <textarea name="hotel_special_requests" rows="4"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                  placeholder="e.g. High floor, quiet room, extra towels, late check-in..."><?php echo htmlspecialchars($hotel_special_requests_prefill); ?></textarea>
                        <p class="mt-2 text-xs text-gray-500 italic">
                            Special requests are subject to hotel availability.
                        </p>
                    </div>
                </div>

                <!-- Hotel Policy & Confirmation -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                    <div class="mb-4">
                        <div class="flex items-center space-x-2 mb-2">
                            <span class="text-2xl">📋</span>
                            <h2 class="text-xl font-bold text-gray-800">Hotel Policy & Confirmation</h2>
                        </div>
                    </div>

                    <!-- Hotel Policy (Read-Only) -->
                    <div class="mb-6 p-4 bg-gray-50 border border-gray-200 rounded-lg">
                        <h3 class="text-sm font-semibold text-gray-800 mb-3">Hotel Rules and Management Policies</h3>
                        <div class="space-y-3 text-sm text-gray-700">
                            <p>To ensure a comfortable and pleasant stay for all guests, Hotel Management kindly requests your cooperation in observing the following policies. By checking in, guests agree to comply with these guidelines and use only the rooms assigned to them.</p>
                            <div class="flex justify-between gap-4">
                                <span class="text-gray-600 shrink-0">Check-in Time:</span>
                                <span class="font-semibold text-gray-800 text-right">15:00 – 22:00 hours</span>
                            </div>
                            <div class="flex justify-between gap-4">
                                <span class="text-gray-600 shrink-0">Check-out Time:</span>
                                <span class="font-semibold text-gray-800 text-right">11:00 hours</span>
                            </div>
                        </div>
                    </div>

                    <!-- Confirmation Checkbox -->
                    <div class="mb-4">
                        <label class="flex items-start space-x-3">
                            <input type="checkbox" name="guest_details_confirmed" value="1"
                                   <?php echo $guest_details_confirmed_prefill ? 'checked' : ''; ?>
                                   class="mt-1 w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                            <span class="text-sm text-gray-700">
                                Guest details are correct for hotel check-in. <span class="text-red-600">*</span>
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Contact Details Form -->
                <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <div class="mb-4">
                            <h2 class="text-xl font-bold text-gray-800">For all bookings</h2>
                            <h3 class="text-lg font-semibold text-gray-700 mt-1">Contact details</h3>
                            <p class="text-sm text-gray-600 mt-1">This is where your confirmation will be sent</p>
                            <p class="text-sm text-red-600 mt-2">*Required field</p>
                        </div>

                        <div class="mb-4">
                            <label class="flex items-center space-x-2">
                                <input type="checkbox" name="contact_same_as_guest" id="contact_same_as_guest"
                                       class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                                <span class="text-sm font-medium text-gray-700">Use hotel guest name as contact</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    First name <span class="text-red-600">*</span>
                                </label>
                                <input type="text" name="contact_first_name" id="contact_first_name" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       value="<?php echo htmlspecialchars(isset($_POST['contact_first_name']) ? $_POST['contact_first_name'] : ''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Last name <span class="text-red-600">*</span>
                                </label>
                                <input type="text" name="contact_last_name" id="contact_last_name" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       value="<?php echo htmlspecialchars(isset($_POST['contact_last_name']) ? $_POST['contact_last_name'] : ''); ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Email <span class="text-red-600">*</span>
                                </label>
                                <?php $contact_email_value = isset($_POST['contact_email']) ? $_POST['contact_email'] : ''; ?>
                                <input type="email" name="contact_email" id="contact_email" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       value="<?php echo htmlspecialchars($contact_email_value); ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Retype email <span class="text-red-600">*</span>
                                </label>
                                <input type="email" id="contact_email_confirm" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="Re-enter your email"
                                       value="<?php echo htmlspecialchars($contact_email_value); ?>">
                            </div>
                            <input type="hidden" name="contact_country_code" value="+63">
                            <input type="hidden" name="notification_method" value="both">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Mobile Number <span class="text-red-600">*</span>
                                </label>
                                <div class="flex">
                                    <span class="inline-flex items-center px-3 py-2 rounded-l-md border border-r-0 border-gray-300 bg-gray-100 text-gray-700 text-sm">+63</span>
                                    <?php
                                    $contact_phone_raw = isset($_POST['contact_phone']) ? $_POST['contact_phone'] : '';
                                    $contact_phone_value = preg_replace('/[^0-9]/', '', $contact_phone_raw);
                                    if (strlen($contact_phone_value) === 12 && substr($contact_phone_value, 0, 2) === '63') {
                                        $contact_phone_value = substr($contact_phone_value, 2);
                                    } elseif (strlen($contact_phone_value) === 11 && substr($contact_phone_value, 0, 1) === '0') {
                                        $contact_phone_value = substr($contact_phone_value, 1);
                                    }
                                    ?>
                                    <input type="tel" name="contact_phone" required
                                           class="w-full px-3 py-2 rounded-r-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                           placeholder="9123456789" pattern="[0-9]{10,11}" maxlength="11"
                                           value="<?php echo htmlspecialchars($contact_phone_value); ?>">
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Philippines (+63) only. Used for SMS booking notifications.</p>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Country <span class="text-red-600">*</span>
                                </label>
                                <?php $contact_country_prefill = $_POST['contact_country'] ?? 'Philippines'; ?>
                                <select name="contact_country" id="contact_country" required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="Philippines" <?php echo $contact_country_prefill === 'Philippines' ? 'selected' : ''; ?>>Philippines</option>
                                    <option value="United States" <?php echo $contact_country_prefill === 'United States' ? 'selected' : ''; ?>>United States</option>
                                    <option value="United Kingdom" <?php echo $contact_country_prefill === 'United Kingdom' ? 'selected' : ''; ?>>United Kingdom</option>
                                    <option value="Canada" <?php echo $contact_country_prefill === 'Canada' ? 'selected' : ''; ?>>Canada</option>
                                    <option value="Australia" <?php echo $contact_country_prefill === 'Australia' ? 'selected' : ''; ?>>Australia</option>
                                    <option value="Japan" <?php echo $contact_country_prefill === 'Japan' ? 'selected' : ''; ?>>Japan</option>
                                    <option value="South Korea" <?php echo $contact_country_prefill === 'South Korea' ? 'selected' : ''; ?>>South Korea</option>
                                    <option value="Singapore" <?php echo $contact_country_prefill === 'Singapore' ? 'selected' : ''; ?>>Singapore</option>
                                    <option value="United Arab Emirates" <?php echo $contact_country_prefill === 'United Arab Emirates' ? 'selected' : ''; ?>>United Arab Emirates</option>
                                    <option value="India" <?php echo $contact_country_prefill === 'India' ? 'selected' : ''; ?>>India</option>
                                    <option value="Other" <?php echo $contact_country_prefill === 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <?php if (!empty($activeFaculty['email'])): ?>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Supervising faculty email</label>
                                <input type="text" readonly
                                       class="w-full px-3 py-2 border border-gray-200 rounded-md bg-gray-50 text-gray-600 cursor-not-allowed"
                                       value="<?php echo htmlspecialchars(maskEmailForDisplay($activeFaculty['email'] ?? '')); ?>">
                                <p class="mt-1 text-xs text-gray-500">Your supervising faculty will also receive a copy of the booking confirmation.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <p class="text-sm text-gray-600 mt-4">
                            Please make sure your contact information is correct. We'll use it to send your booking confirmation and any reminders to assist your booking completion.
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <div class="mt-8 pt-6 border-t border-gray-300">
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-4 rounded-lg font-semibold text-lg">
                            Continue to Review
                        </button>
                    </div>
            </div>
                </form>
        </div>

        <!-- Right Sidebar: Hotel Summary & Price -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-4">
                <!-- Hotel Summary -->
                <div class="mb-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4"><?php echo htmlspecialchars($hotel['hotel_name']); ?></h3>
                    <p class="text-sm text-gray-600 mb-4">📍 <?php echo htmlspecialchars($hotel['location']); ?></p>
                    
                    <div class="mb-4 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                        <p class="text-xs font-semibold text-gray-600 mb-2">Hotel Policy</p>
                        <div class="space-y-1 text-xs text-gray-600">
                            <p><strong>Check-in:</strong> 15:00 – 22:00</p>
                            <p><strong>Check-out:</strong> 11:00</p>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <p class="text-sm font-semibold text-gray-700 mb-1">Check-in</p>
                        <p class="text-sm text-gray-800"><?php echo $check_in ? date('D, M d, Y', strtotime($check_in)) : 'Not selected'; ?></p>
                    </div>
                    
                    <div class="mb-4">
                        <p class="text-sm font-semibold text-gray-700 mb-1">Check-out</p>
                        <p class="text-sm text-gray-800"><?php echo $check_out ? date('D, M d, Y', strtotime($check_out)) : 'Not selected'; ?></p>
                    </div>
                    
                    <div class="mb-4">
                        <p class="text-sm font-semibold text-gray-700 mb-1">Nights</p>
                        <p class="text-sm text-gray-800"><?php echo $nights; ?> night<?php echo $nights != 1 ? 's' : ''; ?></p>
                    </div>
                    
                    <div class="mb-4">
                        <p class="text-sm font-semibold text-gray-700 mb-1">Room Type</p>
                        <p class="text-sm text-gray-800"><?php echo htmlspecialchars($room_type); ?></p>
                    </div>
                    
                    <div class="mb-4">
                        <p class="text-sm font-semibold text-gray-700 mb-1">Guests</p>
                        <p class="text-sm text-gray-800"><?php echo $adults; ?> adult<?php echo $adults != 1 ? 's' : ''; ?><?php echo $children > 0 ? ', ' . $children . ' child' . ($children != 1 ? 'ren' : '') : ''; ?></p>
                    </div>
                    
                    <div class="mb-4">
                        <p class="text-sm font-semibold text-gray-700 mb-1">Rooms</p>
                        <p class="text-sm text-gray-800"><?php echo $rooms; ?> room<?php echo $rooms != 1 ? 's' : ''; ?></p>
                    </div>
                </div>

                <!-- Price Breakdown -->
                <div class="border-t border-gray-300 pt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Price breakdown</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between text-gray-600 mb-1">
                            <span>Room rate (<?php echo $nights; ?> night<?php echo $nights != 1 ? 's' : ''; ?>)</span>
                            <span>₱ <?php echo number_format($base_price, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <?php echo number_format($taxes_fees, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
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
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkbox = document.getElementById('contact_same_as_guest');
    const hotelFirst = document.getElementById('hotel_guest_first_name');
    const hotelLast = document.getElementById('hotel_guest_last_name');
    const contactFirst = document.getElementById('contact_first_name');
    const contactLast = document.getElementById('contact_last_name');

    function fillContactFromGuest() {
        if (checkbox && checkbox.checked && hotelFirst && hotelLast && contactFirst && contactLast) {
            contactFirst.value = hotelFirst.value || '';
            contactLast.value = hotelLast.value || '';
        }
    }

    if (checkbox) {
        checkbox.addEventListener('change', fillContactFromGuest);
    }
    if (hotelFirst && hotelLast) {
        [hotelFirst, hotelLast].forEach(function(el) {
            el.addEventListener('input', fillContactFromGuest);
            el.addEventListener('change', fillContactFromGuest);
        });
    }

    const checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            const emailEl = document.getElementById('contact_email');
            const emailConfirmEl = document.getElementById('contact_email_confirm');
            if (emailEl && emailConfirmEl) {
                const email = (emailEl.value || '').trim().toLowerCase();
                const emailConfirm = (emailConfirmEl.value || '').trim().toLowerCase();
                if (email !== emailConfirm) {
                    e.preventDefault();
                    alert('The emails do not match. Please make sure Email and Retype email are identical.');
                    emailConfirmEl.focus();
                    return false;
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

