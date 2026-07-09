<?php
/**
 * Car Selection
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 3: Car Selection
 * Allows users to view car details and confirm selection.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Select Car';

require_once __DIR__ . '/../models/Car.php';

$carModel = new Car();

// Get parameters from URL
$car_id = isset($_GET['car_id']) ? (int)$_GET['car_id'] : null;
$pickup_date = isset($_GET['pickup_date']) ? $_GET['pickup_date'] : '';
$dropoff_date = isset($_GET['dropoff_date']) ? $_GET['dropoff_date'] : '';
$pickup_time = isset($_GET['pickup_time']) ? $_GET['pickup_time'] : '10:00';
$dropoff_time = isset($_GET['dropoff_time']) ? $_GET['dropoff_time'] : '10:00';
$pickup_location = isset($_GET['pickup_location']) ? $_GET['pickup_location'] : '';
$rental_days = isset($_GET['rental_days']) ? (int)$_GET['rental_days'] : 1;
$return_to = isset($_GET['return_to']) ? trim($_GET['return_to']) : '';
$return_params = isset($_GET['return_params']) ? trim($_GET['return_params']) : '';
$is_return_to_package = ($return_to === 'package_results') && $return_params !== '';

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

// Brand + Model display
$brandModel = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '')) ?: ($car['model'] ?? '—');

// Car features (from admin car data)
$car_features = [];
if (!empty($car['transmission'])) $car_features[] = $car['transmission'] . ' Transmission';
else $car_features[] = 'Automatic Transmission';
$car_features[] = 'Air Conditioning';
if (!empty($car['seating_capacity'])) $car_features[] = $car['seating_capacity'] . ' Seats';
else $car_features[] = '5 Seats';
$car_features[] = 'Unlimited Mileage';
if (!empty($car['fuel_type'])) $car_features[] = $car['fuel_type'];
if (($car['with_driver'] ?? 'No') === 'Yes') $car_features[] = 'With Driver';
$car_features[] = 'GPS Navigation';
$car_features[] = 'Bluetooth Connectivity';
$car_features[] = 'USB Charging Ports';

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
                <div class="w-12 h-1 bg-indigo-600"></div>
                
                <!-- Step 3: Car Selection -->
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">
                        3
                    </div>
                    <span class="ml-2 font-medium text-indigo-600">Car Selection</span>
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

    <?php if ($is_return_to_package): ?>
    <div class="mb-4 p-4 bg-indigo-50 border border-indigo-200 rounded-lg text-indigo-800 text-sm">
        You’re choosing a car for your package. Review the details below, then click <strong>Select this car for package</strong> to return to the package results.
    </div>
    <?php endif; ?>
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Car Details</h1>
        <p class="text-gray-600">Review your selected car rental</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column: Car Details -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Car Summary -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex items-start space-x-4 mb-6">
                    <?php
                    $car_image_path = __DIR__ . '/../storage/cars/car_' . $car_id . '.jpg';
                    $car_image_url = file_exists($car_image_path) ? '../storage/cars/car_' . $car_id . '.jpg' : null;
                    ?>
                    <?php if ($car_image_url): ?>
                        <img src="<?php echo htmlspecialchars($car_image_url); ?>" alt="<?php echo htmlspecialchars($brandModel); ?>" class="w-24 h-24 object-cover rounded-lg border border-gray-200 flex-shrink-0">
                    <?php else: ?>
                        <div class="w-24 h-24 bg-gray-100 rounded-lg border border-gray-200 flex items-center justify-center flex-shrink-0 text-4xl">🚗</div>
                    <?php endif; ?>
                    <div class="flex-1">
                        <h2 class="text-2xl font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($brandModel); ?></h2>
                        <p class="text-gray-600 mb-4">
                            <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded text-sm font-semibold">
                                <?php echo htmlspecialchars($car['type'] ?? '—'); ?>
                            </span>
                            <?php if (!empty($car['location'])): ?>
                                <span class="ml-2 text-sm text-gray-600">📍 <?php echo htmlspecialchars($car['location']); ?></span>
                            <?php endif; ?>
                        </p>
                        
                        <div class="grid grid-cols-2 gap-4 text-sm mb-4">
                            <div>
                                <p class="font-semibold text-gray-700 mb-1">Pickup</p>
                                <p class="text-gray-600"><?php echo $pickup_date ? date('D, M d, Y', strtotime($pickup_date)) : 'Not selected'; ?></p>
                                <p class="text-gray-500 text-xs"><?php echo date('g:i A', strtotime($pickup_time)); ?> at <?php echo htmlspecialchars($pickup_location ?: 'Location TBD'); ?></p>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-700 mb-1">Drop-off</p>
                                <p class="text-gray-600"><?php echo $dropoff_date ? date('D, M d, Y', strtotime($dropoff_date)) : 'Not selected'; ?></p>
                                <p class="text-gray-500 text-xs"><?php echo date('g:i A', strtotime($dropoff_time)); ?></p>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-700 mb-1">Rental Duration</p>
                                <p class="text-gray-600"><?php echo $rental_days; ?> day<?php echo $rental_days != 1 ? 's' : ''; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Car Features -->
                <div class="border-t border-gray-200 pt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Included Features</h3>
                    <div class="grid grid-cols-2 gap-3">
                        <?php foreach ($car_features as $feature): ?>
                            <div class="flex items-center space-x-2">
                                <span class="text-green-500">✓</span>
                                <span class="text-sm text-gray-700"><?php echo htmlspecialchars($feature); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Rental Terms -->
                <div class="border-t border-gray-200 pt-6 mt-6">
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Rental Terms</h3>
                    <ul class="text-sm text-gray-600 space-y-2">
                        <li>• Minimum age: 21 years</li>
                        <li>• Valid driver's license required</li>
                        <li>• Credit card required for security deposit</li>
                        <li>• Unlimited mileage included</li>
                        <li>• Full tank of fuel included</li>
                        <li>• Insurance coverage included</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Right Sidebar: Booking Summary -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-md p-6 sticky top-4">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Booking Summary</h3>
                
                <div class="space-y-3 mb-4">
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Car</p>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($brandModel); ?></p>
                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars($car['type'] ?? '—'); ?></p>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Pickup</p>
                        <p class="text-sm text-gray-600"><?php echo $pickup_date ? date('M d, Y', strtotime($pickup_date)) : 'Not selected'; ?></p>
                        <p class="text-xs text-gray-500"><?php echo date('g:i A', strtotime($pickup_time)); ?> at <?php echo htmlspecialchars($pickup_location ?: 'Location TBD'); ?></p>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Drop-off</p>
                        <p class="text-sm text-gray-600"><?php echo $dropoff_date ? date('M d, Y', strtotime($dropoff_date)) : 'Not selected'; ?></p>
                        <p class="text-xs text-gray-500"><?php echo date('g:i A', strtotime($dropoff_time)); ?></p>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700">Duration</p>
                        <p class="text-sm text-gray-600"><?php echo $rental_days; ?> day<?php echo $rental_days != 1 ? 's' : ''; ?></p>
                    </div>
                </div>
                
                <div class="border-t border-gray-300 pt-4">
                    <p class="text-xs text-gray-500 mb-2">* Final price will be calculated after booking details</p>
                </div>

                <?php if ($is_return_to_package): ?>
                    <a href="<?php echo htmlspecialchars($return_to . '.php?' . $return_params . (strpos($return_params, '=') !== false ? '&' : '') . 'selected_car_id=' . $car_id); ?>"
                       class="block w-full text-center bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold mt-4">
                        Select this car for package →
                    </a>
                    <form method="POST" action="car_checkout.php" class="mt-3">
                        <input type="hidden" name="car_id" value="<?php echo $car_id; ?>">
                        <input type="hidden" name="pickup_date" value="<?php echo htmlspecialchars($pickup_date); ?>">
                        <input type="hidden" name="dropoff_date" value="<?php echo htmlspecialchars($dropoff_date); ?>">
                        <input type="hidden" name="pickup_time" value="<?php echo htmlspecialchars($pickup_time); ?>">
                        <input type="hidden" name="dropoff_time" value="<?php echo htmlspecialchars($dropoff_time); ?>">
                        <input type="hidden" name="pickup_location" value="<?php echo htmlspecialchars($pickup_location); ?>">
                        <input type="hidden" name="rental_days" value="<?php echo $rental_days; ?>">
                        <button type="submit" class="w-full bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium text-sm">
                            Book car only instead
                        </button>
                    </form>
                <?php else: ?>
                <!-- Continue Button -->
                <form method="POST" action="car_checkout.php" class="mt-4">
                    <input type="hidden" name="car_id" value="<?php echo $car_id; ?>">
                    <input type="hidden" name="pickup_date" value="<?php echo htmlspecialchars($pickup_date); ?>">
                    <input type="hidden" name="dropoff_date" value="<?php echo htmlspecialchars($dropoff_date); ?>">
                    <input type="hidden" name="pickup_time" value="<?php echo htmlspecialchars($pickup_time); ?>">
                    <input type="hidden" name="dropoff_time" value="<?php echo htmlspecialchars($dropoff_time); ?>">
                    <input type="hidden" name="pickup_location" value="<?php echo htmlspecialchars($pickup_location); ?>">
                    <input type="hidden" name="rental_days" value="<?php echo $rental_days; ?>">
                    
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold">
                        Continue to Booking Details →
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

