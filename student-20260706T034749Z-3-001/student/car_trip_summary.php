<?php
/**
 * Car Trip Summary - Review Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 5: Trip Summary (Review only)
 * Displays all booking details for review before final confirmation.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Trip Summary - Review Your Booking';

require_once __DIR__ . '/../models/Car.php';

$carModel = new Car();

// Get booking parameters from POST
$car_id = isset($_POST['car_id']) ? (int)$_POST['car_id'] : null;
$pickup_date = isset($_POST['pickup_date']) ? $_POST['pickup_date'] : '';
$dropoff_date = isset($_POST['dropoff_date']) ? $_POST['dropoff_date'] : '';
$pickup_time = isset($_POST['pickup_time']) ? $_POST['pickup_time'] : '10:00';
$dropoff_time = isset($_POST['dropoff_time']) ? $_POST['dropoff_time'] : '10:00';
$pickup_location = isset($_POST['pickup_location']) ? $_POST['pickup_location'] : '';
$rental_days = isset($_POST['rental_days']) ? (int)$_POST['rental_days'] : 1;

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

// Get driver information from POST
$driver_first_name = isset($_POST['driver_first_name']) ? trim($_POST['driver_first_name']) : '';
$driver_last_name = isset($_POST['driver_last_name']) ? trim($_POST['driver_last_name']) : '';
$driver_age = isset($_POST['driver_age']) ? trim($_POST['driver_age']) : '';
$driver_email = isset($_POST['driver_email']) ? trim($_POST['driver_email']) : '';
$driver_country_code = isset($_POST['driver_country_code']) ? trim($_POST['driver_country_code']) : '';
$driver_phone = isset($_POST['driver_phone']) ? trim($_POST['driver_phone']) : '';
$driver_license_country = isset($_POST['driver_license_country']) ? trim($_POST['driver_license_country']) : '';
$driver_country = isset($_POST['driver_country']) ? trim($_POST['driver_country']) : 'Philippines';
$contact_first_name = isset($_POST['contact_first_name']) ? trim($_POST['contact_first_name']) : '';
$contact_last_name = isset($_POST['contact_last_name']) ? trim($_POST['contact_last_name']) : '';
$dropoff_location = isset($_POST['dropoff_location']) ? trim($_POST['dropoff_location']) : $pickup_location;
$driver_license_number = isset($_POST['driver_license_number']) ? trim($_POST['driver_license_number']) : '';

// Calculate price
$base_price = $car['price_per_day'] * $rental_days;
$taxes_fees = $base_price * 0.12; // 12% tax
$total_price = $base_price + $taxes_fees;

require_once __DIR__ . '/includes/student_header.php';
?>

<style>
@media print {
    .no-print {
        display: none !important;
    }
}
</style>

<div class="max-w-6xl mx-auto px-4 py-6">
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

        <!-- Car Rental Summary Content -->
        <div id="summaryContent" class="space-y-4">
            <!-- Dates -->
            <?php 
            $pickupDateObj = $pickup_date ? new DateTime($pickup_date) : null;
            $dropoffDateObj = $dropoff_date ? new DateTime($dropoff_date) : null;
            if ($pickupDateObj && $dropoffDateObj):
            ?>
                <div>
                    <p class="text-lg font-bold text-gray-800">
                        <?php echo strtoupper($pickupDateObj->format('l, F d')); ?> - <?php echo strtoupper($dropoffDateObj->format('l, F d')); ?>
                    </p>
                </div>
            <?php endif; ?>

            <!-- Car Name (Brand + Model) and Status -->
            <?php $brandModel = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '')) ?: ($car['model'] ?? '—'); ?>
            <div class="flex items-start gap-4">
                <?php
                $car_image_path = __DIR__ . '/../storage/cars/car_' . ($car['car_id'] ?? 0) . '.jpg';
                $car_image_url = file_exists($car_image_path) ? '../storage/cars/car_' . ($car['car_id'] ?? 0) . '.jpg' : null;
                ?>
                <?php if ($car_image_url): ?>
                    <img src="<?php echo htmlspecialchars($car_image_url); ?>" alt="<?php echo htmlspecialchars($brandModel); ?>" class="w-20 h-20 object-cover rounded-lg border border-gray-200 flex-shrink-0">
                <?php endif; ?>
                <div>
                    <p class="text-xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($brandModel); ?> (<?php echo htmlspecialchars($car['type'] ?? '—'); ?>)</p>
                    <p class="text-sm text-gray-700">
                        <span class="font-semibold text-green-600">CONFIRMED</span>
                    </p>
                </div>
            </div>

            <!-- Booking Details Grid -->
            <div class="grid grid-cols-2 gap-4 border-t border-gray-200 pt-4 text-sm">
                <div>
                    <p class="text-gray-600 mb-1">Pickup</p>
                    <p class="font-semibold text-gray-800">
                        <?php echo $pickup_date ? date('l, F d', strtotime($pickup_date)) : 'N/A'; ?>
                    </p>
                    <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($pickup_location ?: 'Location TBD'); ?> at <?php echo date('g:i A', strtotime($pickup_time)); ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Drop-off</p>
                    <p class="font-semibold text-gray-800">
                        <?php echo $dropoff_date ? date('l, F d', strtotime($dropoff_date)) : 'N/A'; ?>
                    </p>
                    <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($dropoff_location ?: ($pickup_location ?: 'Location TBD')); ?> at <?php echo date('g:i A', strtotime($dropoff_time)); ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Day(s)</p>
                    <p class="font-semibold text-gray-800"><?php echo $rental_days; ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Rate</p>
                    <p class="font-semibold text-gray-800"><?php echo number_format($car['price_per_day'], 0); ?> PES / Day</p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Driver</p>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($driver_first_name . ' ' . $driver_last_name); ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Location</p>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($pickup_location ?: 'Location TBD'); ?></p>
                </div>
            </div>

            <!-- Address and Phone (from admin car data) -->
            <div class="border-t border-gray-200 pt-4 text-sm">
                <div>
                    <p class="text-gray-600 mb-1">Address</p>
                    <p class="font-semibold text-gray-800">
                        <?php echo htmlspecialchars(($car['address'] ?? '') ?: ($pickup_location ?: 'Location TBD')); ?>
                    </p>
                </div>
                <?php if (!empty($car['phone'])): ?>
                <div class="mt-2">
                    <p class="text-gray-600 mb-1">Phone</p>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($car['phone']); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Car Details (from admin: transmission, fuel, seating, etc.) -->
            <div class="border-t border-gray-200 pt-4 text-sm">
                <p class="text-gray-600 mb-1">Car Details</p>
                <p class="font-semibold text-gray-800">
                    <?php 
                    $details = [$car['type'] ?? '—'];
                    if (!empty($car['transmission'])) $details[] = $car['transmission'];
                    if (!empty($car['fuel_type'])) $details[] = $car['fuel_type'];
                    if (!empty($car['seating_capacity'])) $details[] = $car['seating_capacity'] . ' Seats';
                    if (($car['with_driver'] ?? 'No') === 'Yes') $details[] = 'With Driver';
                    echo htmlspecialchars(implode(' | ', $details)); 
                    ?>
                </p>
            </div>

            <!-- Driver Details -->
            <div class="border-t border-gray-200 pt-4 text-sm">
                <p class="text-sm font-semibold text-gray-700 mb-3">Driver Details</p>
                <div class="grid grid-cols-2 gap-4 text-xs text-gray-600">
                    <p><strong>First Name:</strong> <?php echo htmlspecialchars($driver_first_name); ?></p>
                    <p><strong>Last Name:</strong> <?php echo htmlspecialchars($driver_last_name); ?></p>
                    <p><strong>Age Range:</strong> <?php echo htmlspecialchars($driver_age); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($driver_email); ?></p>
                    <p><strong>Mobile Number:</strong> <?php echo htmlspecialchars($driver_country_code . ' ' . $driver_phone); ?></p>
                    <p><strong>License Issuing Country:</strong> <?php echo htmlspecialchars($driver_license_country); ?></p>
                    <?php if (!empty($driver_license_number)): ?>
                    <p><strong>License Number:</strong> <?php echo htmlspecialchars($driver_license_number); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Price Summary -->
            <div class="border-t border-gray-200 pt-4">
                <p class="text-sm font-semibold text-gray-700 mb-3">Price Summary</p>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-gray-600 mb-1 text-xs">
                        <span>Rental rate (<?php echo $rental_days; ?> day<?php echo $rental_days != 1 ? 's' : ''; ?>)</span>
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
        <form method="POST" action="car_confirm_booking.php" class="space-y-3" autocomplete="off">
                    <!-- Pass all data through hidden fields -->
                    <input type="hidden" name="car_id" value="<?php echo $car_id; ?>">
                    <input type="hidden" name="pickup_date" value="<?php echo htmlspecialchars($pickup_date); ?>">
                    <input type="hidden" name="dropoff_date" value="<?php echo htmlspecialchars($dropoff_date); ?>">
                    <input type="hidden" name="pickup_time" value="<?php echo htmlspecialchars($pickup_time); ?>">
                    <input type="hidden" name="dropoff_time" value="<?php echo htmlspecialchars($dropoff_time); ?>">
                    <input type="hidden" name="pickup_location" value="<?php echo htmlspecialchars($pickup_location); ?>">
                    <input type="hidden" name="rental_days" value="<?php echo $rental_days; ?>">
                    
                    <input type="hidden" name="driver_first_name" value="<?php echo htmlspecialchars($driver_first_name); ?>">
                    <input type="hidden" name="driver_last_name" value="<?php echo htmlspecialchars($driver_last_name); ?>">
                    <input type="hidden" name="driver_age" value="<?php echo htmlspecialchars($driver_age); ?>">
                    <input type="hidden" name="driver_email" value="<?php echo htmlspecialchars($driver_email); ?>">
                    <input type="hidden" name="driver_country_code" value="<?php echo htmlspecialchars($driver_country_code); ?>">
                    <input type="hidden" name="driver_phone" value="<?php echo htmlspecialchars($driver_phone); ?>">
                    <input type="hidden" name="driver_license_country" value="<?php echo htmlspecialchars($driver_license_country); ?>">
                    <input type="hidden" name="driver_country" value="<?php echo htmlspecialchars($driver_country); ?>">
                    <input type="hidden" name="contact_first_name" value="<?php echo htmlspecialchars($contact_first_name); ?>">
                    <input type="hidden" name="contact_last_name" value="<?php echo htmlspecialchars($contact_last_name); ?>">
                    <input type="hidden" name="dropoff_location" value="<?php echo htmlspecialchars($dropoff_location); ?>">
                    <input type="hidden" name="driver_license_number" value="<?php echo htmlspecialchars($driver_license_number); ?>">
                    
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-4 rounded-lg font-semibold text-lg">
                Confirm Booking
            </button>
        </form>
        <!-- Back to Edit: POST to booking details (checkout), not results -->
        <form method="POST" action="car_checkout.php" class="mt-3" autocomplete="off">
            <input type="hidden" name="car_id" value="<?php echo $car_id; ?>">
            <input type="hidden" name="pickup_date" value="<?php echo htmlspecialchars($pickup_date); ?>">
            <input type="hidden" name="dropoff_date" value="<?php echo htmlspecialchars($dropoff_date); ?>">
            <input type="hidden" name="pickup_time" value="<?php echo htmlspecialchars($pickup_time); ?>">
            <input type="hidden" name="dropoff_time" value="<?php echo htmlspecialchars($dropoff_time); ?>">
            <input type="hidden" name="pickup_location" value="<?php echo htmlspecialchars($pickup_location); ?>">
            <input type="hidden" name="dropoff_location" value="<?php echo htmlspecialchars($dropoff_location); ?>">
            <input type="hidden" name="rental_days" value="<?php echo $rental_days; ?>">
            <input type="hidden" name="driver_first_name" value="<?php echo htmlspecialchars($driver_first_name); ?>">
            <input type="hidden" name="driver_last_name" value="<?php echo htmlspecialchars($driver_last_name); ?>">
            <input type="hidden" name="driver_age" value="<?php echo htmlspecialchars($driver_age); ?>">
            <input type="hidden" name="driver_email" value="<?php echo htmlspecialchars($driver_email); ?>">
            <input type="hidden" name="driver_country_code" value="<?php echo htmlspecialchars($driver_country_code); ?>">
            <input type="hidden" name="driver_phone" value="<?php echo htmlspecialchars($driver_phone); ?>">
            <input type="hidden" name="driver_license_country" value="<?php echo htmlspecialchars($driver_license_country); ?>">
            <input type="hidden" name="driver_country" value="<?php echo htmlspecialchars($driver_country); ?>">
            <input type="hidden" name="contact_first_name" value="<?php echo htmlspecialchars($contact_first_name); ?>">
            <input type="hidden" name="contact_last_name" value="<?php echo htmlspecialchars($contact_last_name); ?>">
            <input type="hidden" name="driver_license_number" value="<?php echo htmlspecialchars($driver_license_number); ?>">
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

