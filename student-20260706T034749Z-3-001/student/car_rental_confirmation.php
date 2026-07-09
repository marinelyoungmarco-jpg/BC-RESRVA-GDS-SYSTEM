<?php
/**
 * Car Rental Confirmation / E-Ticket Viewer
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 7: Rental Confirmation
 * Displays detailed car rental confirmation similar to rental company confirmation pages.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Car Rental Confirmation';

require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Car.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../includes/qr_helper.php';

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if (!$booking_id) {
    header('Location: bookings.php');
    exit();
}

$bookingItemModel = new BookingItem();
$carModel = new Car();

// Get booking details
$bookingData = $bookingItemModel->getFullBookingDetails($booking_id, $student_id);

if (!$bookingData || empty($bookingData['car'])) {
    header('HTTP/1.1 404 Not Found');
    die('Booking not found or access denied.');
}

$car = $bookingData['car'];

// Parse driver info from remarks
$driverInfo = [];
$pickupDate = '';
$dropoffDate = '';
$pickupTime = '10:00';
$dropoffTime = '10:00';
$pickupLocation = '';
$rentalDays = 1;

if (!empty($bookingData['remarks'])) {
    // Parse remarks to extract booking info
    // Format: "Contact: ... | Pickup: YYYY-MM-DD HH:MM at Location | Drop-off: YYYY-MM-DD HH:MM | Rental Days: X | Driver: ..."
    if (preg_match('/Pickup:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        $pickupStr = trim($matches[1]);
        // Match: YYYY-MM-DD HH:MM at Location
        if (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+at\s+(.+)/', $pickupStr, $dateMatches)) {
            $pickupDate = $dateMatches[1];
            $pickupTime = $dateMatches[2];
            $pickupLocation = trim($dateMatches[3]);
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})\s+at\s+(.+)/', $pickupStr, $dateMatches)) {
            // Fallback for old format without time
            $pickupDate = $dateMatches[1];
            $pickupTime = '10:00';
            $pickupLocation = trim($dateMatches[2]);
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})/', $pickupStr, $dateMatches)) {
            // Extract just the date if it exists
            $pickupDate = $dateMatches[1];
            $pickupTime = '10:00';
            // Try to extract location if present
            if (preg_match('/at\s+(.+)/', $pickupStr, $locMatches)) {
                $pickupLocation = trim($locMatches[1]);
            }
        } else {
            // If no valid date found, don't set pickupDate
            $pickupDate = '';
            $pickupTime = '10:00';
        }
    }
    if (preg_match('/Drop-off:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        $dropoffStr = trim($matches[1]);
        // Match: YYYY-MM-DD HH:MM
        if (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})/', $dropoffStr, $dateMatches)) {
            $dropoffDate = $dateMatches[1];
            $dropoffTime = $dateMatches[2];
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})/', $dropoffStr, $dateMatches)) {
            // Extract just the date if it exists
            $dropoffDate = $dateMatches[1];
            $dropoffTime = '10:00';
        } else {
            // If no valid date found, don't set dropoffDate
            $dropoffDate = '';
            $dropoffTime = '10:00';
        }
    }
    if (preg_match('/Rental Days:\s*(\d+)/', $bookingData['remarks'], $matches)) {
        $rentalDays = (int)$matches[1];
    }
    if (preg_match('/Driver:\s*([^(]+)/', $bookingData['remarks'], $matches)) {
        $driverInfo['name'] = trim($matches[1]);
    }
    if (preg_match('/Contact:\s*([^(]+)/', $bookingData['remarks'], $matches)) {
        $driverInfo['contact'] = trim($matches[1]);
    }
    if (preg_match('/Driver Email:\s*([^|,]+?)(?=\s*[|,]|\s*$)/', $bookingData['remarks'], $matches)) {
        $driverInfo['email'] = trim($matches[1]);
    }
    if (preg_match('/Driver Phone:\s*([^|,]+?)(?=\s*[|,]|\s*$)/', $bookingData['remarks'], $matches)) {
        $driverInfo['phone'] = trim($matches[1]);
    }
}

// Generate confirmation code
function generateConfirmationCode($booking_id) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    $num = $booking_id;
    while ($num > 0 && strlen($code) < 6) {
        $code = $chars[($num - 1) % 26] . $code;
        $num = floor(($num - 1) / 26);
    }
    return str_pad($code, 6, 'A', STR_PAD_LEFT);
}

$confirmationCode = generateConfirmationCode($booking_id);

// Check if SMS confirmation was sent for this booking (for display message)
$smsSentForBooking = false;
try {
    $notificationModel = new Notification();
    $smsNotifications = $notificationModel->readAll($booking_id, 'sms_confirmation');
    if (!empty($smsNotifications) && stripos($smsNotifications[0]['content'] ?? '', 'sent successfully') !== false) {
        $smsSentForBooking = true;
    }
} catch (Exception $e) { /* ignore */ }

// Calculate price
$base_price = $car['price_per_day'] * $rentalDays;
$taxes_fees = $base_price * 0.12;
$total_price = $base_price + $taxes_fees;

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="max-w-6xl mx-auto px-4 py-6">
    <!-- Car rental: blue header with logo + Copy/Print -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
        <div class="bg-blue-600 px-6 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <img src="../assets/images/car-ticket-logo.png" alt="Car rental" class="h-10 object-contain" onerror="this.style.display='none'">
                <h1 class="text-2xl font-bold text-white">Summary</h1>
            </div>
            <div class="no-print flex items-center space-x-3">
                <button onclick="copySummary()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-md text-sm font-medium text-white flex items-center space-x-1">
                    <span>Copy</span>
                    <span>▼</span>
                </button>
                <button onclick="window.print()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-md text-sm font-medium text-white">
                    Print
                </button>
            </div>
        </div>
        <div class="p-6">
        <!-- Car Rental Summary Content (layout like flight ticket) -->
        <div id="summaryContent" class="space-y-6">
            <!-- Dates, Car, Confirmation (left) | QR Code (right) -->
            <div class="border-t border-gray-200 pt-4 flex flex-wrap items-start justify-between gap-4">
                <div class="flex-1 min-w-0">
                    <?php 
                    $pickupDateObj = null;
                    $dropoffDateObj = null;
                    if ($pickupDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $pickupDate)) {
                        try { $pickupDateObj = new DateTime($pickupDate); } catch (Exception $e) { $pickupDateObj = null; }
                    }
                    if ($dropoffDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dropoffDate)) {
                        try { $dropoffDateObj = new DateTime($dropoffDate); } catch (Exception $e) { $dropoffDateObj = null; }
                    }
                    if ($pickupDateObj && $dropoffDateObj):
                    ?>
                    <p class="text-lg font-bold text-gray-800 mb-2">
                        <?php echo strtoupper($pickupDateObj->format('l, F d')); ?> - <?php echo strtoupper($dropoffDateObj->format('l, F d')); ?>
                    </p>
                    <?php endif; ?>
                    <?php $brandModel = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '')) ?: ($car['model'] ?? '—'); ?>
                    <?php
                    $car_image_path = __DIR__ . '/../storage/cars/car_' . ($car['car_id'] ?? 0) . '.jpg';
                    $car_image_url = file_exists($car_image_path) ? '../storage/cars/car_' . ($car['car_id'] ?? 0) . '.jpg' : null;
                    ?>
                    <div class="flex items-center space-x-3 mb-4">
                        <?php if ($car_image_url): ?>
                            <img src="<?php echo htmlspecialchars($car_image_url); ?>" alt="" class="w-12 h-12 object-cover rounded-lg border border-gray-200 flex-shrink-0">
                        <?php else: ?>
                            <div class="w-10 h-10 rounded-full bg-indigo-500 flex items-center justify-center flex-shrink-0">
                                <span class="text-white text-lg">🚗</span>
                            </div>
                        <?php endif; ?>
                        <div>
                            <p class="font-bold text-gray-800"><?php echo htmlspecialchars($brandModel); ?> (<?php echo htmlspecialchars($car['type'] ?? '—'); ?>)</p>
                        </div>
                    </div>
                    <p class="text-sm text-gray-700">
                        <span class="font-semibold text-green-600">CONFIRMED</span>, 
                        <span>Confirmation#: <span class="font-mono"><?php echo $confirmationCode; ?></span></span>
                    </p>
                    <?php if ($smsSentForBooking): ?>
                    <p class="text-sm text-green-700 mt-2 bg-green-50 border border-green-200 rounded px-3 py-2">A confirmation SMS has been sent to your contact number.</p>
                    <?php endif; ?>
                </div>
                <div class="flex-shrink-0 bg-white p-2 rounded border-2 border-gray-300">
                    <img src="<?php echo generateBookingQRCode($booking_id, 150); ?>" 
                         alt="Booking Verification QR Code" 
                         class="w-32 h-32">
                </div>
            </div>

            <!-- Booking Details Grid -->
            <div class="grid grid-cols-2 gap-4 border-t border-gray-200 pt-4 text-sm">
                <div>
                    <p class="text-gray-600 mb-1">Pickup</p>
                    <p class="font-semibold text-gray-800">
                        <?php echo $pickupDate ? date('l, F d', strtotime($pickupDate)) : 'N/A'; ?>
                    </p>
                    <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($pickupLocation ?: 'Location TBD'); ?> at <?php echo $pickupTime ? date('g:i A', strtotime($pickupTime)) : '10:00 AM'; ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Drop-off</p>
                    <p class="font-semibold text-gray-800">
                        <?php echo $dropoffDate ? date('l, F d', strtotime($dropoffDate)) : 'N/A'; ?>
                    </p>
                    <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($pickupLocation ?: 'Location TBD'); ?> at <?php echo $dropoffTime ? date('g:i A', strtotime($dropoffTime)) : '10:00 AM'; ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Day(s)</p>
                    <p class="font-semibold text-gray-800"><?php echo $rentalDays; ?></p>
                </div>
                <?php if (!empty($driverInfo['name'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Driver</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($driverInfo['name']); ?></p>
                    </div>
                <?php endif; ?>
                <?php if (!empty($car['location'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Location</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($car['location']); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Address, Phone -->
            <div class="grid grid-cols-2 gap-4 border-t border-gray-200 pt-4 text-sm">
                <div>
                    <p class="text-gray-600 mb-1">Address</p>
                    <p class="font-semibold text-gray-800">
                        <?php echo htmlspecialchars($car['address'] ?? ($pickupLocation ?: ($car['location'] ?? 'Location TBD'))); ?>
                    </p>
                </div>
                <?php if (!empty($car['phone'])): ?>
                <div>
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
        </div>
        </div>
    </div>

    <!-- Back Button -->
    <div class="no-print mt-6">
        <a href="bookings.php" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg transition">
            ← Back to Bookings
        </a>
    </div>

    <script>
    function copySummary() {
        const summaryText = document.getElementById('summaryContent').innerText;
        navigator.clipboard.writeText(summaryText).then(() => {
            alert('Summary copied to clipboard!');
        });
    }
    </script>
</div>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

