<?php
/**
 * Flight Ticket Viewer
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Displays detailed flight ticket/itinerary similar to airline confirmation pages.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];

// Validate booking_id and load booking BEFORE student_header (it sends HTML; headers must run first).
$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if (!$booking_id) {
    header('Location: bookings.php');
    exit();
}

require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Flight.php';

$bookingItemModel = new BookingItem();
$flightModel = new Flight();

$bookingData = $bookingItemModel->getFullBookingDetails($booking_id, $student_id);

if (!$bookingData || empty($bookingData['flight'])) {
    header('HTTP/1.1 404 Not Found');
    die('Booking not found or access denied.');
}

$pageTitle = 'Flight Ticket';
require_once __DIR__ . '/includes/student_header.php';
require_once __DIR__ . '/../includes/format_helpers.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../includes/qr_helper.php';

$outboundFlight = $bookingData['flight'];

// Check for return flight (round trip) - works for both 'package' and 'flight' booking types
$returnBooking = null;
$returnFlight = null;

// First, try to find return booking ID from remarks (for both package and flight types)
$returnBookingId = null;
if (preg_match('/Return booking ID:\s*(\d+)/', $bookingData['remarks'] ?? '', $matches)) {
    $returnBookingId = (int)$matches[1];
    $returnFull = $bookingItemModel->getFullBookingDetails($returnBookingId, $student_id);
    if ($returnFull && !empty($returnFull['flight'])) {
        $returnFlight = $returnFull['flight'];
        $returnBooking = $returnFull;
    } else {
        $returnBooking = null;
        $returnFlight = null;
    }
}

// If not found, try return flight ID from remarks (live row and/or linked booking snapshot)
if (!$returnFlight && preg_match('/Return flight ID:\s*(\d+)/', $bookingData['remarks'] ?? '', $matches)) {
    $returnFlightId = (int)$matches[1];
    $returnFlight = $flightModel->readOne($returnFlightId);
    if ($returnFlight && ($returnFlight['origin'] !== $outboundFlight['destination'] ||
        $returnFlight['destination'] !== $outboundFlight['origin'])) {
        $returnFlight = null;
    }
    $allBookings = $bookingItemModel->readAll($student_id, 'confirmed', null);
    foreach ($allBookings as $b) {
        if ($b['booking_item_id'] != $booking_id &&
            strpos($b['remarks'] ?? '', 'Outbound booking ID: ' . $booking_id) !== false) {
            $retFull = $bookingItemModel->getFullBookingDetails($b['booking_item_id'], $student_id);
            $rf = $retFull['flight'] ?? null;
            if ($rf && (int)($rf['flight_id'] ?? 0) === $returnFlightId) {
                $returnBooking = $b;
                if (!$returnFlight) {
                    $returnFlight = $rf;
                }
                break;
            }
        }
    }
    if ($returnFlight && ($returnFlight['origin'] !== $outboundFlight['destination'] ||
        $returnFlight['destination'] !== $outboundFlight['origin'])) {
        $returnFlight = null;
        $returnBooking = null;
    }
}

// Fallback: Find return flight booking (same student, with "Return flight" in remarks)
if (!$returnFlight) {
    $allBookings = $bookingItemModel->readAll($student_id, 'confirmed', null);
    foreach ($allBookings as $b) {
        if ($b['booking_item_id'] != $booking_id &&
            $b['flight_id'] != $outboundFlight['flight_id'] &&
            strpos($b['remarks'] ?? '', 'Return flight') !== false &&
            strpos($b['remarks'] ?? '', 'Outbound booking ID: ' . $booking_id) !== false) {
            $returnBooking = $b;
            $retFull = $bookingItemModel->getFullBookingDetails($b['booking_item_id'], $student_id);
            $returnFlight = $retFull['flight'] ?? null;
            // Verify it's actually a return (origin matches outbound destination)
            if ($returnFlight && $returnFlight['origin'] === $outboundFlight['destination'] &&
                $returnFlight['destination'] === $outboundFlight['origin']) {
                break;
            } else {
                $returnFlight = null;
                $returnBooking = null;
            }
        }
    }
}

// Parse passenger info and seat assignments from remarks
$passengerInfo = [];
$travelClass = 'Economy';
$seatAssignments = '';
$seatAssignmentsReturn = '';
if (!empty($bookingData['remarks'])) {
    // Parse remarks to extract passenger and class info (Travel Class can be "First Class" or "First")
    if (preg_match('/Travel Class:\s*([^|]+?)(?:\s*\||$)/i', $bookingData['remarks'], $matches)) {
        $travelClass = trim($matches[1]);
    } elseif (preg_match('/Class:\s*([^|]+?)(?:\s*\||$)/i', $bookingData['remarks'], $matches)) {
        $travelClass = trim($matches[1]);
    }
}
$travelClass = cabin_display_name($travelClass ?? null);
if (!empty($bookingData['remarks'])) {
    if (preg_match('/Passenger:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        $passengerInfo['name'] = trim($matches[1]);
    }
    if (preg_match('/Contact:\s*([^(]+)/', $bookingData['remarks'], $matches)) {
        $passengerInfo['contact'] = trim($matches[1]);
    }
    // Seat assignments outbound (format: "Seat assignments: 1A (Premium) PHP 560.00; 2B (Standard plus) PHP 392.00")
    if (preg_match('/Seat assignments:\s*([^|]+?)(?:\s*\||$)/i', $bookingData['remarks'], $matches)) {
        $seatAssignments = trim($matches[1]);
    }
    // Seat assignments return (format: "Seat assignments (return): 3C (Economy); 4D (Economy)")
    if (preg_match('/Seat assignments \(return\):\s*([^|]+?)(?:\s*\||$)/i', $bookingData['remarks'], $matches)) {
        $seatAssignmentsReturn = trim($matches[1]);
    }
}

// Strip price from seat string for display (no price on ticket)
function stripSeatPricesForDisplay($s) {
    if (empty($s)) return '';
    $s = preg_replace('/\s*(?:PHP|₱)\s*[\d,]+(?:\.\d{2})?/u', '', $s);
    $s = preg_replace('/\s*;\s*;/', ';', $s);
    return trim($s);
}
$seatDisplay = stripSeatPricesForDisplay($seatAssignments);
if ($seatDisplay === '') $seatDisplay = null;
$seatDisplayReturn = stripSeatPricesForDisplay($seatAssignmentsReturn);
if ($seatDisplayReturn === '') $seatDisplayReturn = null;

// Generate confirmation code (format: XXXX from booking_id)
function generateConfirmationCode($booking_id) {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    $num = $booking_id;
    while ($num > 0 && strlen($code) < 4) {
        $code = $chars[($num - 1) % 26] . $code;
        $num = floor(($num - 1) / 26);
    }
    return str_pad($code, 4, 'A', STR_PAD_LEFT);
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

// Generate flight number from flight_id (simple format: FL####)
function generateFlightNumber($flight_id) {
    return 'FL' . str_pad($flight_id, 4, '0', STR_PAD_LEFT);
}

// Extract airport codes from origin/destination (e.g., "Manila (MNL)")
function extractAirportCode($location) {
    if (preg_match('/\(([A-Z]{3})\)/', $location, $matches)) {
        return $matches[1];
    }
    // Generate code from first letters if not found
    $words = explode(' ', $location);
    if (count($words) >= 2) {
        return strtoupper(substr($words[0], 0, 2) . substr($words[1], 0, 1));
    }
    return strtoupper(substr($location, 0, 3));
}

function extractCityName($location) {
    return preg_replace('/\s*\([^)]+\)\s*/', '', $location);
}

// Calculate duration
function calculateDuration($departure_date, $arrival_date) {
    if (!$arrival_date) {
        return ['hours' => 1, 'minutes' => 0];
    }
    $departure = new DateTime($departure_date);
    $arrival = new DateTime($arrival_date);
    $diff = $departure->diff($arrival);
    $hours = $diff->h + ($diff->days * 24);
    $minutes = $diff->i;
    return ['hours' => $hours, 'minutes' => $minutes];
}

// Format date for display
function formatTicketDate($date) {
    return [
        'day_name' => strtoupper(date('l', strtotime($date))),
        'date' => strtoupper(date('F d', strtotime($date))),
        'time' => date('H:i', strtotime($date)),
        'date_short' => date('M d, Y', strtotime($date))
    ];
}

$outboundDeparture = formatTicketDate($outboundFlight['departure_date']);
$outboundArrival = $outboundFlight['arrival_date'] ? formatTicketDate($outboundFlight['arrival_date']) : null;
if (!$outboundArrival) {
    $duration = calculateDuration($outboundFlight['departure_date'], null);
    $arrivalTimestamp = strtotime($outboundFlight['departure_date'] . ' +' . $duration['hours'] . ' hours +' . $duration['minutes'] . ' minutes');
    $outboundArrival = formatTicketDate(date('Y-m-d H:i:s', $arrivalTimestamp));
}

$outboundDuration = calculateDuration($outboundFlight['departure_date'], $outboundFlight['arrival_date'] ?? null);
?>

<div class="max-w-6xl mx-auto px-4 py-6">
    <!-- Ticket: blue header with logo + Print -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
        <div class="bg-blue-600 px-6 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <img src="../assets/images/flight-ticket-logo.png" alt="Flight" class="h-10 object-contain" onerror="this.style.display='none'">
                <h1 class="text-2xl font-bold text-white">Summary</h1>
            </div>
            <div class="no-print flex items-center space-x-3">
                <button onclick="window.print()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-md text-sm font-medium text-white">
                    Print
                </button>
            </div>
        </div>
        <div class="p-6">

        <!-- Flight Summary Content -->
        <div id="summaryContent" class="space-y-6">
            <!-- Date, Route, Airline, Confirmation (left) | QR Code (right) -->
            <div class="border-t border-gray-200 pt-4 flex flex-wrap items-start justify-between gap-4">
                <div class="flex-1 min-w-0">
                    <!-- Date and Route -->
                    <p class="text-lg font-bold text-gray-800 mb-2"><?php echo $outboundDeparture['day_name'] . ', ' . strtoupper($outboundDeparture['date']); ?></p>
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                            <span class="text-white text-sm">✈️</span>
                        </div>
                        <div>
                            <p class="font-bold text-gray-800"><?php echo strtoupper(extractCityName($outboundFlight['origin'])); ?> TO <?php echo strtoupper(extractCityName($outboundFlight['destination'])); ?></p>
                            <p class="text-sm text-gray-600"><?php echo $outboundDeparture['day_name'] . ', ' . strtoupper($outboundDeparture['date']); ?></p>
                        </div>
                    </div>
                    <!-- Airline and Status -->
                    <p class="font-bold text-gray-800 mb-2">
                        <?php echo htmlspecialchars($outboundFlight['airline']); ?>, <?php echo generateFlightNumber($outboundFlight['flight_id']); ?>
                    </p>
                    <p class="text-sm text-gray-700">
                        <span class="font-semibold text-green-600">CONFIRMED</span>,
                        <span>Confirmation#: <span class="font-mono"><?php echo $confirmationCode; ?></span></span>
                    </p>
                    <?php if ($smsSentForBooking): ?>
                    <p class="text-sm text-green-700 mt-2 bg-green-50 border border-green-200 rounded px-3 py-2">
                        A confirmation SMS has been sent to your contact number.
                    </p>
                    <?php endif; ?>
                </div>
                <!-- QR Code -->
                <div class="flex-shrink-0 bg-white p-2 rounded border-2 border-gray-300">
                    <img src="<?php echo generateBookingQRCode($booking_id, 150); ?>"
                         alt="Booking Verification QR Code"
                         class="w-32 h-32">
                </div>
            </div>

            <!-- Departure and Arrival -->
            <div class="grid grid-cols-2 gap-6 border-t border-gray-200 pt-4">
                <div>
                    <p class="text-xs font-semibold text-gray-600 mb-1">DEPARTURE</p>
                    <p class="text-sm font-bold text-gray-800">
                        <?php echo extractAirportCode($outboundFlight['origin']); ?> - <?php echo strtoupper(extractCityName($outboundFlight['origin'])); ?>
                    </p>
                    <p class="text-sm font-bold text-gray-800 mt-1">
                        <?php echo strtoupper(date('M d', strtotime($outboundFlight['departure_date']))); ?>, <?php echo date('H:i', strtotime($outboundFlight['departure_date'])); ?>
                    </p>
                </div>
                <div>
                    <p class="text-xs font-semibold text-gray-600 mb-1">ARRIVAL</p>
                    <p class="text-sm font-bold text-gray-800">
                        <?php echo extractAirportCode($outboundFlight['destination']); ?> - <?php echo strtoupper(extractCityName($outboundFlight['destination'])); ?>
                    </p>
                    <?php if ($outboundArrival): ?>
                        <p class="text-sm font-bold text-gray-800 mt-1">
                            <?php echo strtoupper(date('M d', strtotime($outboundFlight['arrival_date'] ?? $outboundFlight['departure_date']))); ?>, <?php echo $outboundArrival['time']; ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Flight Details Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 border-t border-gray-200 pt-4 text-sm">
                <div>
                    <p class="text-gray-600 mb-1">Cabin</p>
                    <p class="font-semibold text-gray-800"><?php echo $travelClass; ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Seat(s)</p>
                    <p class="font-semibold text-gray-800"><?php echo $seatDisplay !== null ? htmlspecialchars($seatDisplay) : htmlspecialchars($outboundFlight['seat'] ?? 'N/A'); ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Meal</p>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($outboundFlight['meal'] ?? 'Snack'); ?></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-1">Time</p>
                    <p class="font-semibold text-gray-800">
                        <?php
                        if ($outboundDuration['minutes'] > 0) {
                            echo $outboundDuration['hours'] . 'h ' . $outboundDuration['minutes'] . 'min';
                        } else {
                            echo $outboundDuration['hours'] . 'h';
                        }
                        ?>
                    </p>
                </div>
                <?php if (!empty($outboundFlight['aircraft'])): ?>
                <div>
                    <p class="text-gray-600 mb-1">Aircraft</p>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($outboundFlight['aircraft']); ?></p>
                </div>
                <?php endif; ?>
                <?php if (isset($outboundFlight['stops']) && $outboundFlight['stops'] > 0): ?>
                <div>
                    <p class="text-gray-600 mb-1">Stops</p>
                    <p class="font-semibold text-gray-800"><?php echo $outboundFlight['stops']; ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        </div>
    </div>

    <!-- Return Flight -->
    <?php if ($returnFlight): ?>
        <?php
        $returnDeparture = formatTicketDate($returnFlight['departure_date']);
        $returnArrival = $returnFlight['arrival_date'] ? formatTicketDate($returnFlight['arrival_date']) : null;
        if (!$returnArrival) {
            $duration = calculateDuration($returnFlight['departure_date'], null);
            $arrivalTimestamp = strtotime($returnFlight['departure_date'] . ' +' . $duration['hours'] . ' hours +' . $duration['minutes'] . ' minutes');
            $returnArrival = formatTicketDate(date('Y-m-d H:i:s', $arrivalTimestamp));
        }
        $returnDuration = calculateDuration($returnFlight['departure_date'], $returnFlight['arrival_date'] ?? null);
        ?>
        <div class="bg-white rounded-lg shadow-md p-6 mb-6 border-t-4 border-gray-300 mt-6">
            <div class="space-y-6">
                <!-- Date and Route -->
                <div>
                    <p class="text-lg font-bold text-gray-800 mb-2"><?php echo $returnDeparture['day_name'] . ', ' . strtoupper($returnDeparture['date']); ?></p>
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                            <span class="text-white text-sm">✈️</span>
                        </div>
                        <div>
                            <p class="font-bold text-gray-800"><?php echo strtoupper(extractCityName($returnFlight['origin'])); ?> TO <?php echo strtoupper(extractCityName($returnFlight['destination'])); ?></p>
                            <p class="text-sm text-gray-600"><?php echo $returnDeparture['day_name'] . ', ' . strtoupper($returnDeparture['date']); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Airline and Status -->
                <div class="border-t border-gray-200 pt-4">
                    <p class="font-bold text-gray-800 mb-2">
                        <?php echo htmlspecialchars($returnFlight['airline']); ?>, <?php echo generateFlightNumber($returnFlight['flight_id']); ?>
                    </p>
                    <p class="text-sm text-gray-700">
                        <span class="font-semibold text-green-600">CONFIRMED</span>,
                        <span>Confirmation#: <span class="font-mono"><?php echo $confirmationCode; ?></span></span>
                    </p>
                </div>

                <!-- Departure and Arrival -->
                <div class="grid grid-cols-2 gap-6 border-t border-gray-200 pt-4">
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-1">DEPARTURE</p>
                        <p class="text-sm font-bold text-gray-800">
                            <?php echo extractAirportCode($returnFlight['origin']); ?> - <?php echo strtoupper(extractCityName($returnFlight['origin'])); ?>
                        </p>
                        <p class="text-sm font-bold text-gray-800 mt-1">
                            <?php echo strtoupper(date('M d', strtotime($returnFlight['departure_date']))); ?>, <?php echo date('H:i', strtotime($returnFlight['departure_date'])); ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-1">ARRIVAL</p>
                        <p class="text-sm font-bold text-gray-800">
                            <?php echo extractAirportCode($returnFlight['destination']); ?> - <?php echo strtoupper(extractCityName($returnFlight['destination'])); ?>
                        </p>
                        <?php if ($returnArrival): ?>
                            <p class="text-sm font-bold text-gray-800 mt-1">
                                <?php echo strtoupper(date('M d', strtotime($returnFlight['arrival_date'] ?? $returnFlight['departure_date']))); ?>, <?php echo $returnArrival['time']; ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Flight Details Grid -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 border-t border-gray-200 pt-4 text-sm">
                    <div>
                        <p class="text-gray-600 mb-1">Cabin</p>
                        <p class="font-semibold text-gray-800"><?php echo $travelClass; ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Seat(s)</p>
                        <p class="font-semibold text-gray-800"><?php echo ($seatDisplayReturn ?? $seatDisplay) !== null ? htmlspecialchars($seatDisplayReturn ?? $seatDisplay) : htmlspecialchars($returnFlight['seat'] ?? 'N/A'); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Meal</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($returnFlight['meal'] ?? 'Snack'); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Time</p>
                        <p class="font-semibold text-gray-800">
                            <?php
                            if ($returnDuration['minutes'] > 0) {
                                echo $returnDuration['hours'] . 'h ' . $returnDuration['minutes'] . 'min';
                            } else {
                                echo $returnDuration['hours'] . 'h';
                            }
                            ?>
                        </p>
                    </div>
                    <?php if (!empty($returnFlight['aircraft'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Aircraft</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($returnFlight['aircraft']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (isset($returnFlight['stops']) && $returnFlight['stops'] > 0): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Stops</p>
                        <p class="font-semibold text-gray-800"><?php echo $returnFlight['stops']; ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Back Button -->
    <div class="no-print mt-6">
        <a href="bookings.php" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg transition">
            ← Back to Bookings
        </a>
    </div>

<style>
@media print {
    @page { size: A4; margin: 0.5in; }
    body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
    .no-print { display: none !important; }
}
</style>
</div>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>
