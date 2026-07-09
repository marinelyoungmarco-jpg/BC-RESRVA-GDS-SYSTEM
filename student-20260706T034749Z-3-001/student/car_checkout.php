<?php
/**
 * Car Booking Checkout - Driver Information
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 4: Booking Details (Driver + Contact Info)
 * Collects driver and contact information for car rental booking.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Car Rental - Driver Information';

require_once __DIR__ . '/../models/Car.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../includes/format_helpers.php';

$carModel = new Car();

// Ensure we have full student record (email, mobile_number) for driver contact defaults
$userModel = new User();
$fullStudent = $userModel->readOne($student_id);
if ($fullStudent) {
    $student['email'] = $fullStudent['email'] ?? $student['email'] ?? '';
    $student['mobile_number'] = $fullStudent['mobile_number'] ?? '';
}
// Active faculty (for display only – confirmation PDF will also be sent to this email)
$activeFaculty = [];
$activeFacultyList = $userModel->readAll('faculty', 'active');
if (!empty($activeFacultyList)) {
    $activeFaculty = $activeFacultyList[0];
}

// Get booking parameters from POST
$car_id = isset($_POST['car_id']) ? (int)$_POST['car_id'] : null;
$pickup_date = isset($_POST['pickup_date']) ? $_POST['pickup_date'] : '';
$dropoff_date = isset($_POST['dropoff_date']) ? $_POST['dropoff_date'] : '';
$pickup_time = isset($_POST['pickup_time']) ? $_POST['pickup_time'] : '10:00';
$dropoff_time = isset($_POST['dropoff_time']) ? $_POST['dropoff_time'] : '10:00';
$pickup_location = isset($_POST['pickup_location']) ? trim($_POST['pickup_location']) : '';
$dropoff_location = isset($_POST['dropoff_location']) ? trim($_POST['dropoff_location']) : $pickup_location;
$rental_days = isset($_POST['rental_days']) ? (int)$_POST['rental_days'] : 1;

require_once __DIR__ . '/../includes/name_helper.php';
$studentNameParts = parseStudentNameForFields($student['name'] ?? '');
// Contact/driver defaults: only used when time is up (timer fills via JS). While time remains, fields stay empty.
$default_driver_first_name = $studentNameParts['first_name'];
$default_driver_last_name = $studentNameParts['last_name'];
$default_driver_email = $student['email'] ?? '';
$default_driver_phone_normalized = '';
if (!empty($student['mobile_number'])) {
    $raw = preg_replace('/[^0-9]/', '', $student['mobile_number']);
    if (strlen($raw) === 12 && substr($raw, 0, 2) === '63') $default_driver_phone_normalized = substr($raw, 2);
    elseif (strlen($raw) === 11 && substr($raw, 0, 1) === '0') $default_driver_phone_normalized = substr($raw, 1);
    else $default_driver_phone_normalized = $raw;
}
// Pre-fill only when returning from "Back to Edit" (POST). Otherwise empty until timer fills on time-up.
$driver_first_name = isset($_POST['driver_first_name']) ? trim($_POST['driver_first_name']) : '';
$driver_last_name = isset($_POST['driver_last_name']) ? trim($_POST['driver_last_name']) : '';
$driver_age_prefill = isset($_POST['driver_age']) ? trim($_POST['driver_age']) : '';
$driver_license_number_prefill = isset($_POST['driver_license_number']) ? trim($_POST['driver_license_number']) : '';
$driver_license_country_prefill = isset($_POST['driver_license_country']) ? trim($_POST['driver_license_country']) : 'Philippines';
$driver_email_prefill = isset($_POST['driver_email']) ? trim($_POST['driver_email']) : '';
$driver_country_code_prefill = isset($_POST['driver_country_code']) ? trim($_POST['driver_country_code']) : '+63';
$driver_phone_prefill = isset($_POST['driver_phone']) ? trim($_POST['driver_phone']) : '';
$driver_country_prefill = isset($_POST['driver_country']) ? trim($_POST['driver_country']) : 'Philippines';
$contact_first_name_prefill = isset($_POST['contact_first_name']) ? trim($_POST['contact_first_name']) : '';
$contact_last_name_prefill = isset($_POST['contact_last_name']) ? trim($_POST['contact_last_name']) : '';
require_once __DIR__ . '/../includes/time_helper.php';
$pickup_time = normalizeTimeTo30Min($pickup_time, '10:00');
$dropoff_time = normalizeTimeTo30Min($dropoff_time, '10:00');

// Validate required car
if (!$car_id) {
    header('Location: car_results.php?error=No car selected');
    exit();
}

// Get car details
$car = $carModel->readOne($car_id);

if (!$car) {
    header('Location: car_results.php?error=Car not found');
    exit();
}

// Calculate price
$base_price = $car['price_per_day'] * $rental_days;
$taxes_fees = $base_price * 0.12; // 12% tax
$total_price = $base_price + $taxes_fees;

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-6">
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
                <div class="w-12 h-1 bg-green-500"></div>
                
                <!-- Step 2: Car Results -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Car Results</span>
                </div>
                <div class="w-12 h-1 bg-green-500"></div>
                
                <!-- Step 3: Car Selection -->
                <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-500 text-white flex items-center justify-center font-semibold text-sm">
                        ✓
                    </div>
                    <span class="ml-2 text-sm font-medium text-gray-600">Car Selection</span>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column: Forms -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Driver Details Form -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="mb-4">
                    <div class="flex items-center space-x-2 mb-2">
                        <span class="text-2xl">👤</span>
                        <h2 class="text-xl font-bold text-gray-800">Driver & Rental Details</h2>
                    </div>
                    <p class="text-sm text-gray-600 mt-1">Information must match your driver's license</p>
                    <p class="text-sm text-red-600 mt-2">*Required field</p>
                </div>

                <form method="POST" action="car_trip_summary.php" id="checkoutForm" autocomplete="off">
                    <script>
                    window.BC_RESERVA_STUDENT_CONTACT = {
                        first_name: <?php echo json_encode($default_driver_first_name); ?>,
                        last_name: <?php echo json_encode($default_driver_last_name); ?>,
                        email: <?php echo json_encode($default_driver_email); ?>,
                        phone: <?php echo json_encode($default_driver_phone_normalized); ?>,
                        country: 'Philippines'
                    };
                    window.BC_RESERVA_STUDENT_DRIVER = {
                        first_name: <?php echo json_encode($default_driver_first_name); ?>,
                        last_name: <?php echo json_encode($default_driver_last_name); ?>,
                        email: <?php echo json_encode($default_driver_email); ?>,
                        phone: <?php echo json_encode($default_driver_phone_normalized); ?>
                    };
                    </script>
                    <input type="hidden" name="car_id" value="<?php echo $car_id; ?>">
                    <input type="hidden" name="rental_days" value="<?php echo $rental_days; ?>">

                    <!-- Driver & Rental Form (car-only, matches reference layout) -->
                    <div class="mb-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    First Name <span class="text-red-600">*</span>
                                </label>
                                <input type="text" name="driver_first_name" id="driver_first_name"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="First name"
                                       value="<?php echo htmlspecialchars($driver_first_name); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Last Name <span class="text-red-600">*</span>
                                </label>
                                <input type="text" name="driver_last_name" id="driver_last_name"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="Last name"
                                       value="<?php echo htmlspecialchars($driver_last_name); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Driver Age <span class="text-red-600">*</span>
                                </label>
                                <input type="number" name="driver_age" id="driver_age" min="21" max="120"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="Must be 21+"
                                       value="<?php echo htmlspecialchars($driver_age_prefill); ?>">
                                <p class="mt-1 text-xs text-gray-500">Must be 21 years or older</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Driver's License Number <span class="text-gray-500 text-xs">(simulator only)</span>
                                </label>
                                <input type="text" name="driver_license_number"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="e.g. D12-345678-9"
                                       value="<?php echo htmlspecialchars($driver_license_number_prefill); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    License Issuing Country <span class="text-red-600">*</span>
                                </label>
                                <select name="driver_license_country"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="">Select Country</option>
                                    <option value="Philippines" <?php echo $driver_license_country_prefill === 'Philippines' ? 'selected' : ''; ?>>Philippines</option>
                                    <option value="United States" <?php echo $driver_license_country_prefill === 'United States' ? 'selected' : ''; ?>>United States</option>
                                    <option value="United Kingdom" <?php echo $driver_license_country_prefill === 'United Kingdom' ? 'selected' : ''; ?>>United Kingdom</option>
                                    <option value="Canada" <?php echo $driver_license_country_prefill === 'Canada' ? 'selected' : ''; ?>>Canada</option>
                                    <option value="Australia" <?php echo $driver_license_country_prefill === 'Australia' ? 'selected' : ''; ?>>Australia</option>
                                    <option value="International" <?php echo $driver_license_country_prefill === 'International' ? 'selected' : ''; ?>>International</option>
                                </select>
                            </div>
                            <!-- Rental details -->
                            <div class="md:col-span-2 border-t border-gray-200 pt-4 mt-2">
                                <p class="text-sm font-medium text-gray-700 mb-3">Rental details</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Pick-up Location <span class="text-red-600">*</span>
                                </label>
                                <input type="text" name="pickup_location"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       value="<?php echo htmlspecialchars($pickup_location); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Drop-off Location <span class="text-red-600">*</span>
                                </label>
                                <input type="text" name="dropoff_location"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       value="<?php echo htmlspecialchars($dropoff_location); ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Pick-up Date & Time <span class="text-red-600">*</span>
                                </label>
                                <div class="flex gap-2">
                                    <input type="date" name="pickup_date"
                                           class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                           value="<?php echo htmlspecialchars($pickup_date); ?>">
                                    <select name="pickup_time" class="w-28 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        <?php renderTimeOptions30Min($pickup_time, '10:00'); ?>
                                    </select>
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Drop-off Date & Time <span class="text-red-600">*</span>
                                </label>
                                <div class="flex gap-2">
                                    <input type="date" name="dropoff_date"
                                           class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                           value="<?php echo htmlspecialchars($dropoff_date); ?>">
                                    <select name="dropoff_time" class="w-28 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        <?php renderTimeOptions30Min($dropoff_time, '10:00'); ?>
                                    </select>
                                </div>
                            </div>
                            <!-- Contact details (for confirmation & notifications – can be different from driver) -->
                            <div class="md:col-span-2 border-t border-gray-200 pt-4 mt-2">
                                <p class="text-sm font-medium text-gray-700 mb-3">Contact details (for voucher & notifications)</p>
                                <p class="text-xs text-gray-500 mb-2">Person who will receive the confirmation. Can be same as driver or different.</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Contact First Name <span class="text-red-600">*</span>
                                </label>
                                <input type="text" name="contact_first_name" id="contact_first_name" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="First name"
                                       value="<?php echo htmlspecialchars($contact_first_name_prefill); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Contact Last Name <span class="text-red-600">*</span>
                                </label>
                                <input type="text" name="contact_last_name" id="contact_last_name" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="Last name"
                                       value="<?php echo htmlspecialchars($contact_last_name_prefill); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Driver Email <span class="text-red-600">*</span>
                                </label>
                                <input type="email" name="driver_email" id="driver_email" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="driver@example.com"
                                       value="<?php echo htmlspecialchars($driver_email_prefill); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Retype email <span class="text-red-600">*</span>
                                </label>
                                <input type="email" id="driver_email_confirm" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                       placeholder="Re-enter your email"
                                       value="<?php echo htmlspecialchars($driver_email_prefill); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Driver Phone <span class="text-red-600">*</span>
                                </label>
                                <div class="flex">
                                    <span class="inline-flex items-center px-3 py-2 rounded-l-md border border-r-0 border-gray-300 bg-gray-100 text-gray-700 text-sm">+63</span>
                                    <input type="tel" name="driver_phone" required
                                           class="w-full px-3 py-2 rounded-r-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                           placeholder="9123456789" pattern="[0-9]{10,11}" maxlength="11"
                                           value="<?php echo htmlspecialchars(preg_replace('/[^0-9]/', '', $driver_phone_prefill)); ?>">
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Philippines (+63). Used for SMS booking notifications.</p>
                                <input type="hidden" name="driver_country_code" value="+63">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Country <span class="text-red-600">*</span>
                                </label>
                                <select name="driver_country" id="driver_country" required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="Philippines" <?php echo $driver_country_prefill === 'Philippines' ? 'selected' : ''; ?>>Philippines</option>
                                    <option value="United States" <?php echo $driver_country_prefill === 'United States' ? 'selected' : ''; ?>>United States</option>
                                    <option value="United Kingdom" <?php echo $driver_country_prefill === 'United Kingdom' ? 'selected' : ''; ?>>United Kingdom</option>
                                    <option value="Canada" <?php echo $driver_country_prefill === 'Canada' ? 'selected' : ''; ?>>Canada</option>
                                    <option value="Australia" <?php echo $driver_country_prefill === 'Australia' ? 'selected' : ''; ?>>Australia</option>
                                    <option value="Japan" <?php echo $driver_country_prefill === 'Japan' ? 'selected' : ''; ?>>Japan</option>
                                    <option value="South Korea" <?php echo $driver_country_prefill === 'South Korea' ? 'selected' : ''; ?>>South Korea</option>
                                    <option value="Singapore" <?php echo $driver_country_prefill === 'Singapore' ? 'selected' : ''; ?>>Singapore</option>
                                    <option value="United Arab Emirates" <?php echo $driver_country_prefill === 'United Arab Emirates' ? 'selected' : ''; ?>>United Arab Emirates</option>
                                    <option value="India" <?php echo $driver_country_prefill === 'India' ? 'selected' : ''; ?>>India</option>
                                    <option value="Other" <?php echo $driver_country_prefill === 'Other' ? 'selected' : ''; ?>>Other</option>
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
                        <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-md">
                            <p class="text-sm text-blue-800">
                                <strong>Note:</strong> This is a self-drive car rental. No driver is provided.
                            </p>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="mt-8 pt-6 border-t border-gray-300">
                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-4 rounded-lg font-semibold text-lg">
                            Continue to Review
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right Sidebar: Car Summary & Price -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-4">
                <!-- Car Summary -->
                <div class="mb-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4"><?php echo htmlspecialchars($car['model']); ?></h3>
                    <p class="text-sm text-gray-600 mb-4">
                        <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-semibold">
                            <?php echo htmlspecialchars($car['type']); ?>
                        </span>
                    </p>
                    
                    <div class="mb-4">
                        <p class="text-sm font-semibold text-gray-700 mb-2">Pickup - <span id="sidebar_pickup_date"><?php echo $pickup_date ? date('D, M d, Y', strtotime($pickup_date)) : 'Not selected'; ?></span></p>
                        <p class="text-sm text-gray-600"><span id="sidebar_pickup_time"><?php echo date('g:i A', strtotime($pickup_time)); ?></span> at <span id="sidebar_pickup_location"><?php echo htmlspecialchars($pickup_location ?: 'Location TBD'); ?></span></p>
                    </div>
                    
                    <div class="mb-4">
                        <p class="text-sm font-semibold text-gray-700 mb-2">Drop-off - <span id="sidebar_dropoff_date"><?php echo $dropoff_date ? date('D, M d, Y', strtotime($dropoff_date)) : 'Not selected'; ?></span></p>
                        <p class="text-sm text-gray-600"><span id="sidebar_dropoff_time"><?php echo date('g:i A', strtotime($dropoff_time ?: '10:00')); ?></span> at <span id="sidebar_dropoff_location"><?php echo htmlspecialchars($dropoff_location ?: 'Location TBD'); ?></span></p>
                    </div>
                    
                    <div class="mb-4">
                        <p class="text-sm font-semibold text-gray-700 mb-2">Rental Duration</p>
                        <p class="text-sm text-gray-600"><span id="sidebar_rental_days"><?php echo $rental_days; ?></span> <span id="sidebar_rental_days_label">day<?php echo $rental_days != 1 ? 's' : ''; ?></span></p>
                    </div>
                </div>

                <!-- Price Breakdown -->
                <div class="border-t border-gray-300 pt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Price breakdown</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between text-gray-600 mb-1">
                            <span>Rental rate (<span id="sidebar_price_days"><?php echo $rental_days; ?></span> <span id="sidebar_price_days_label">day<?php echo $rental_days != 1 ? 's' : ''; ?></span>)</span>
                            <span>₱ <span id="sidebar_base_price"><?php echo number_format($base_price, 2); ?></span></span>
                        </div>
                        <div class="flex justify-between text-gray-600 mb-1">
                            <span>Taxes and fees (12%)</span>
                            <span>₱ <span id="sidebar_taxes"><?php echo number_format($taxes_fees, 2); ?></span></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Processing cost</span>
                            <span class="text-green-600 font-semibold">FREE</span>
                        </div>
                        <div class="border-t border-gray-300 pt-3 mt-3 flex justify-between">
                            <span class="font-bold text-gray-800">Total</span>
                            <span class="font-bold text-red-600 text-lg">₱ <span id="sidebar_total_price"><?php echo number_format($total_price, 2); ?></span></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
// Store car price per day from PHP
var carPricePerDay = <?php echo $car['price_per_day']; ?>;

// Format date to readable format
function formatDate(dateString) {
    if (!dateString) return 'Not selected';
    var date = new Date(dateString + 'T00:00:00');
    var days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return days[date.getDay()] + ', ' + months[date.getMonth()] + ' ' + date.getDate() + ', ' + date.getFullYear();
}

// Format time to 12-hour format
function formatTime(timeString) {
    if (!timeString) return '10:00 AM';
    var parts = timeString.split(':');
    var hours = parseInt(parts[0]);
    var minutes = parts[1];
    var ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12;
    hours = hours ? hours : 12;
    return hours + ':' + minutes + ' ' + ampm;
}

// Calculate rental days from pick-up and drop-off dates
function calculateRentalDays() {
    var pickupDate = document.querySelector('input[name="pickup_date"]').value;
    var dropoffDate = document.querySelector('input[name="dropoff_date"]').value;
    
    if (!pickupDate || !dropoffDate) {
        return 1;
    }
    
    var pickup = new Date(pickupDate + 'T00:00:00');
    var dropoff = new Date(dropoffDate + 'T00:00:00');
    var diffTime = Math.abs(dropoff - pickup);
    var diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    return diffDays > 0 ? diffDays : 1;
}

// Update price breakdown
function updatePrice() {
    var rentalDays = calculateRentalDays();
    var basePrice = carPricePerDay * rentalDays;
    var taxes = basePrice * 0.12;
    var total = basePrice + taxes;
    
    // Update hidden rental_days field
    var rentalDaysInput = document.querySelector('input[name="rental_days"]');
    if (rentalDaysInput) {
        rentalDaysInput.value = rentalDays;
    }
    
    // Update rental days display
    document.getElementById('sidebar_rental_days').textContent = rentalDays;
    document.getElementById('sidebar_rental_days_label').textContent = rentalDays !== 1 ? 'days' : 'day';
    document.getElementById('sidebar_price_days').textContent = rentalDays;
    document.getElementById('sidebar_price_days_label').textContent = rentalDays !== 1 ? 'days' : 'day';
    
    // Update prices
    document.getElementById('sidebar_base_price').textContent = basePrice.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('sidebar_taxes').textContent = taxes.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    document.getElementById('sidebar_total_price').textContent = total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

// Update sidebar summary
function updateSidebar() {
    // Update pick-up date
    var pickupDate = document.querySelector('input[name="pickup_date"]').value;
    document.getElementById('sidebar_pickup_date').textContent = formatDate(pickupDate);
    
    // Update pick-up time
    var pickupTime = document.querySelector('[name="pickup_time"]').value;
    document.getElementById('sidebar_pickup_time').textContent = formatTime(pickupTime);
    
    // Update pick-up location
    var pickupLocation = document.querySelector('input[name="pickup_location"]').value;
    document.getElementById('sidebar_pickup_location').textContent = pickupLocation || 'Location TBD';
    
    // Update drop-off date
    var dropoffDate = document.querySelector('input[name="dropoff_date"]').value;
    document.getElementById('sidebar_dropoff_date').textContent = formatDate(dropoffDate);
    
    // Update drop-off time
    var dropoffTime = document.querySelector('[name="dropoff_time"]').value;
    document.getElementById('sidebar_dropoff_time').textContent = formatTime(dropoffTime);
    
    // Update drop-off location
    var dropoffLocation = document.querySelector('input[name="dropoff_location"]').value;
    document.getElementById('sidebar_dropoff_location').textContent = dropoffLocation || 'Location TBD';
    
    // Update rental days and price
    updatePrice();
}

// Add event listeners to form fields
document.addEventListener('DOMContentLoaded', function() {
    // Listen for changes on all relevant fields
    var fieldsToWatch = [
        'input[name="pickup_date"]',
        '[name="pickup_time"]',
        'input[name="pickup_location"]',
        'input[name="dropoff_date"]',
        '[name="dropoff_time"]',
        'input[name="dropoff_location"]'
    ];
    
    fieldsToWatch.forEach(function(selector) {
        var field = document.querySelector(selector);
        if (field) {
            field.addEventListener('input', updateSidebar);
            field.addEventListener('change', updateSidebar);
        }
    });
    
    // Validate email and retype email match on form submit (like flight checkout)
    var checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            var emailEl = document.getElementById('driver_email');
            var emailConfirmEl = document.getElementById('driver_email_confirm');
            if (emailEl && emailConfirmEl) {
                var email = (emailEl.value || '').trim().toLowerCase();
                var emailConfirm = (emailConfirmEl.value || '').trim().toLowerCase();
                if (email !== emailConfirm) {
                    e.preventDefault();
                    alert('The emails do not match. Please make sure Email and Retype email are identical.');
                    emailConfirmEl.focus();
                    return false;
                }
            }
        });
    }
    
    // Initial update
    updateSidebar();
});

</script>
<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

