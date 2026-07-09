<?php
/**
 * Hotel Voucher / E-Ticket Viewer
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Step 7: Hotel Voucher / E-Ticket
 * Displays detailed hotel voucher similar to hotel confirmation pages.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Hotel Voucher';

require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../includes/qr_helper.php';

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if (!$booking_id) {
    header('Location: bookings.php');
    exit();
}

$bookingItemModel = new BookingItem();
$hotelModel = new Hotel();

// Get booking details
$bookingData = $bookingItemModel->getFullBookingDetails($booking_id, $student_id);

if (!$bookingData || empty($bookingData['hotel'])) {
    header('HTTP/1.1 404 Not Found');
    die('Booking not found or access denied.');
}

$hotel = $bookingData['hotel'];

// Parse guest info from remarks
$guestInfo = [];
$checkIn = '';
$checkOut = '';
$rooms = 1;
$adults = 1;
$children = 0;
$roomType = 'Standard Room';
$nights = 1;

if (!empty($bookingData['remarks'])) {
    // Parse remarks to extract booking info
    // Handle both individual hotel booking and package booking formats
    if (preg_match('/Check-in:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        // Individual hotel booking format
        $checkIn = trim($matches[1]);
    } elseif (preg_match('/Hotel:\s*[^(]+\(([^,]+)\s+to\s+([^,]+)/', $bookingData['remarks'], $matches)) {
        // Package format: Hotel: location (check_in to check_out, adults adults, rooms rooms)
        $checkIn = trim($matches[1]);
        $checkOut = trim($matches[2]);
    }
    if (preg_match('/Check-out:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        $checkOut = trim($matches[1]);
    }
    if (preg_match('/Rooms:\s*(\d+)/', $bookingData['remarks'], $matches)) {
        $rooms = (int)$matches[1];
    } elseif (preg_match('/Hotel:.*?(\d+)\s+rooms/', $bookingData['remarks'], $matches)) {
        // Package format: extract rooms from "X rooms"
        $rooms = (int)$matches[1];
    }
    if (preg_match('/Adults:\s*(\d+)/', $bookingData['remarks'], $matches)) {
        $adults = (int)$matches[1];
    } elseif (preg_match('/Hotel:.*?(\d+)\s+adults/', $bookingData['remarks'], $matches)) {
        // Package format: extract adults from "X adults"
        $adults = (int)$matches[1];
    }
    if (preg_match('/Children:\s*(\d+)/', $bookingData['remarks'], $matches)) {
        $children = (int)$matches[1];
    }
    if (preg_match('/Room Type:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        $roomType = trim($matches[1]);
    }
    if (preg_match('/Nights:\s*(\d+)/', $bookingData['remarks'], $matches)) {
        $nights = (int)$matches[1];
    }
    if (preg_match('/Contact:\s*([^(]+)/', $bookingData['remarks'], $matches)) {
        $guestInfo['contact'] = trim($matches[1]);
    }
}

// Calculate nights if not found in remarks
if ($nights == 1 && $checkIn && $checkOut) {
    $checkInDate = new DateTime($checkIn);
    $checkOutDate = new DateTime($checkOut);
    $nights = max(1, (int)$checkInDate->diff($checkOutDate)->days);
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
$base_price = $hotel['price'] * $rooms * $nights;
$taxes_fees = $base_price * 0.12;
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
    <!-- Hotel voucher: blue header with logo + Copy/Print -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
        <div class="bg-blue-600 px-6 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <img src="../assets/images/hotel-ticket-logo.png" alt="Hotel" class="h-10 object-contain" onerror="this.style.display='none'">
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
        <!-- Hotel Summary Content (layout like flight ticket) -->
        <div id="summaryContent" class="space-y-6">
            <!-- Dates, Hotel, Confirmation (left) | QR Code (right) -->
            <div class="border-t border-gray-200 pt-4 flex flex-wrap items-start justify-between gap-4">
                <div class="flex-1 min-w-0">
                    <?php 
                    $checkInDate = $checkIn ? new DateTime($checkIn) : null;
                    $checkOutDate = $checkOut ? new DateTime($checkOut) : null;
                    if ($checkInDate && $checkOutDate):
                    ?>
                    <p class="text-lg font-bold text-gray-800 mb-2">
                        <?php echo strtoupper($checkInDate->format('l, F d')); ?> - <?php echo strtoupper($checkOutDate->format('l, F d')); ?>
                    </p>
                    <?php endif; ?>
                    <?php
                    $hotel_image_path = __DIR__ . '/../storage/hotels/hotel_' . ($hotel['hotel_id'] ?? 0) . '.jpg';
                    $hotel_image_url = file_exists($hotel_image_path) ? '../storage/hotels/hotel_' . ($hotel['hotel_id'] ?? 0) . '.jpg' : null;
                    ?>
                    <div class="flex items-center space-x-3 mb-4">
                        <?php if ($hotel_image_url): ?>
                            <img src="<?php echo htmlspecialchars($hotel_image_url); ?>" alt="" class="w-12 h-12 object-cover rounded-lg border border-gray-200 flex-shrink-0">
                        <?php else: ?>
                            <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center flex-shrink-0">
                                <span class="text-white text-lg">🏨</span>
                            </div>
                        <?php endif; ?>
                        <div>
                            <p class="font-bold text-gray-800"><?php echo htmlspecialchars($hotel['hotel_name']); ?></p>
                            <?php if (!empty($hotel['category'])): ?>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($hotel['category']); ?></p>
                            <?php endif; ?>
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

            <!-- Booking Details Grid - Landscape Layout (3 columns) -->
            <div class="grid grid-cols-3 gap-6 border-t border-gray-200 pt-4 text-sm">
                <div>
                    <p class="text-gray-600 mb-1">Check In</p>
                    <p class="font-semibold text-gray-800">
                        <?php echo $checkIn ? date('l, F d', strtotime($checkIn)) : 'N/A'; ?>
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
                        <?php echo $checkOut ? date('l, F d', strtotime($checkOut)) : 'N/A'; ?>
                        <?php if (!empty($hotel['check_out_time'])): ?>
                            <span class="text-gray-500 text-xs">at <?php echo date('g:i A', strtotime($hotel['check_out_time'])); ?></span>
                        <?php endif; ?>
                    </p>
                    <?php if (empty($hotel['check_out_time'])): ?>
                        <p class="text-xs text-gray-500 mt-1">Before 11:00</p>
                    <?php endif; ?>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Room(s)</p>
                    <p class="font-semibold text-gray-800"><?php echo $rooms; ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Night(s)</p>
                    <p class="font-semibold text-gray-800"><?php echo $nights > 0 ? $nights : 'N/A'; ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Guest(s)</p>
                    <p class="font-semibold text-gray-800"><?php echo $adults > 0 ? $adults : 'N/A'; ?></p>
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
                <?php if (!empty($hotel['phone']) || !empty($hotel['email'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Contact</p>
                        <?php if (!empty($hotel['phone'])): ?>
                            <p class="font-semibold text-gray-800">📞 <?php echo htmlspecialchars($hotel['phone']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($hotel['email'])): ?>
                            <p class="font-semibold text-gray-800">✉️ <?php echo htmlspecialchars($hotel['email']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Room Details -->
            <div class="border-t border-gray-200 pt-4 text-sm">
                <p class="text-gray-600 mb-1">Room Details</p>
                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($roomType); ?></p>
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

