<?php
/**
 * Booking Verification Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Public page accessible via QR code scan.
 * Displays booking verification information without requiring login.
 * Layout matches student ticket/voucher (blue header, Summary, Print, QR on right).
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/header.php';

$pageTitle = 'Booking Verification';

require_once __DIR__ . '/models/BookingItem.php';
require_once __DIR__ . '/models/Flight.php';
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/includes/qr_helper.php';
require_once __DIR__ . '/includes/format_helpers.php';
require_once __DIR__ . '/includes/verify_traveler_names.php';

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if (!$booking_id) {
    header('HTTP/1.1 400 Bad Request');
    die('Invalid booking reference. Please scan a valid QR code.');
}

$bookingModel = new BookingItem();
$flightModel = new Flight();
$userModel = new User();

// Get booking details (no student_id check - public verification)
$booking = $bookingModel->getBookingDetailsForDisplay($booking_id, null);

if (!$booking) {
    header('HTTP/1.1 404 Not Found');
    die('Booking not found. This booking reference does not exist.');
}

// Get student/user information
$student = $userModel->readOne($booking['student_id']);
$studentName = $student ? $student['name'] : 'N/A';

// Determine service type
$serviceType = ucfirst($booking['booking_type']);

// One public summary per traveler (flight/package: each passenger; hotel/car: single guest/driver)
$travelerDisplayNames = verify_get_traveler_display_names(
    $booking['remarks'] ?? '',
    $booking['booking_type'] ?? 'flight',
    $studentName
);

// Format booking status - show "CONFIRMED" for graded bookings
$originalStatus = strtoupper($booking['status']);
$status = $originalStatus === 'GRADED' ? 'CONFIRMED' : $originalStatus;
$statusColor = 'gray';
if ($status === 'CONFIRMED' || $status === 'COMPLETED') {
    $statusColor = 'green';
} elseif ($status === 'CANCELLED') {
    $statusColor = 'red';
} else {
    $statusColor = 'yellow';
}

// Generate confirmation code (same as student pages)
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

$serviceIcons = [
    'Flight' => '✈️',
    'Hotel' => '🏨',
    'Car' => '🚗',
    'Package' => '📦'
];
$serviceIcon = $serviceIcons[$serviceType] ?? '📋';
$bookingDateFormatted = date('l, F d', strtotime($booking['booking_date']));

$travelerNameLabel = $serviceType === 'Flight' ? 'Passenger' : ($serviceType === 'Hotel' ? 'Guest' : ($serviceType === 'Car' ? 'Driver' : 'Traveler'));
if (in_array(strtolower($booking['booking_type'] ?? ''), ['package', 'flight_hotel'], true)) {
    $travelerNameLabel = 'Passenger';
}

// Route details for flight-like bookings (flight/package/flight_hotel)
function extractCityNameForVerify($location) {
    return trim(preg_replace('/\s*\([^)]+\)\s*/', '', (string)$location));
}

/** Same idea as student/ticket.php — e.g. "Manila (MNL)" → MNL */
function extractAirportCodeForVerify($location) {
    $location = (string)$location;
    if (trim($location) === '') {
        return '';
    }
    if (preg_match('/\(([A-Z]{3})\)/', $location, $matches)) {
        return $matches[1];
    }
    $words = explode(' ', $location);
    if (count($words) >= 2) {
        return strtoupper(substr($words[0], 0, 2) . substr($words[1], 0, 1));
    }
    return strtoupper(substr($location, 0, 3));
}

/** Display: "City (CODE)" */
function verify_route_location_display($rawLocation) {
    if ($rawLocation === null || trim((string)$rawLocation) === '') {
        return 'N/A';
    }
    $city = extractCityNameForVerify($rawLocation);
    $code = extractAirportCodeForVerify($rawLocation);
    if ($code !== '') {
        return ($city !== '' ? $city . ' ' : '') . '(' . $code . ')';
    }
    return $city !== '' ? $city : 'N/A';
}

$outboundOriginRaw = '';
$outboundDestRaw = '';
$returnOriginRaw = '';
$returnDestRaw = '';
$isRoundTrip = false;
$outboundFlight = null;
$returnFlight = null;

$bookingTypeLower = strtolower($booking['booking_type'] ?? '');
if (in_array($bookingTypeLower, ['flight', 'package', 'flight_hotel'], true)) {
    $outboundFlight = $booking['flight'] ?? null;
    if (!empty($outboundFlight['origin']) || !empty($outboundFlight['destination'])) {
        $outboundOriginRaw = (string)($outboundFlight['origin'] ?? '');
        $outboundDestRaw = (string)($outboundFlight['destination'] ?? '');
    }

    $remarks = (string)($booking['remarks'] ?? '');
    if (preg_match('/Return\s+flight\s+ID:\s*(\d+)/i', $remarks, $m)) {
        $returnFlightId = (int)$m[1];
        $returnFlight = $flightModel->readOne($returnFlightId);
        if ($returnFlight) {
            $returnOriginRaw = (string)($returnFlight['origin'] ?? '');
            $returnDestRaw = (string)($returnFlight['destination'] ?? '');
            $isRoundTrip = (trim($returnOriginRaw) !== '' || trim($returnDestRaw) !== '');
        }
    }
}

$showRouteBlock = (trim($outboundOriginRaw) !== '' || trim($outboundDestRaw) !== '' || $isRoundTrip);
$outboundFromDisplay = verify_route_location_display($outboundOriginRaw);
$outboundToDisplay = verify_route_location_display($outboundDestRaw);
$returnFromDisplay = verify_route_location_display($returnOriginRaw);
$returnToDisplay = verify_route_location_display($returnDestRaw);

function verify_calculate_duration($departure_date, $arrival_date) {
    if (!$arrival_date) {
        return ['hours' => 1, 'minutes' => 0];
    }
    $departure = new DateTime($departure_date);
    $arrival = new DateTime($arrival_date);
    $diff = $departure->diff($arrival);
    return ['hours' => $diff->h + ($diff->days * 24), 'minutes' => $diff->i];
}

/** @param array<string,mixed>|null $flight */
function verify_resolve_arrival_datetime($flight) {
    if (empty($flight) || empty($flight['departure_date'])) {
        return null;
    }
    if (!empty($flight['arrival_date'])) {
        return (string)$flight['arrival_date'];
    }
    $dur = verify_calculate_duration($flight['departure_date'], null);
    $ts = strtotime($flight['departure_date'] . ' +' . $dur['hours'] . ' hours +' . $dur['minutes'] . ' minutes');
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}

function verify_format_flight_datetime($mysqlDatetime) {
    if ($mysqlDatetime === null || trim((string)$mysqlDatetime) === '') {
        return 'N/A';
    }
    $t = strtotime($mysqlDatetime);
    return $t ? date('F j, Y H:i', $t) : 'N/A';
}

function verify_strip_seat_prices_for_display($s) {
    if (empty($s)) {
        return '';
    }
    $s = preg_replace('/\s*(?:PHP|₱)\s*[\d,]+(?:\.\d{2})?/u', '', $s);
    $s = preg_replace('/\s*;\s*;/', ';', $s);
    return trim($s);
}

/** @return string[] */
function verify_parse_seat_assignment_parts($remarks, $returnLeg = false) {
    $remarks = (string)$remarks;
    $pattern = $returnLeg
        ? '/Seat assignments\s*\(return\):\s*([^|]+?)(?:\s*\||$)/i'
        : '/Seat assignments:\s*([^|]+?)(?:\s*\||$)/i';
    if (!preg_match($pattern, $remarks, $m)) {
        return [];
    }
    $parts = array_map('trim', explode(';', trim($m[1])));
    $out = [];
    foreach ($parts as $p) {
        $p = verify_strip_seat_prices_for_display($p);
        if ($p !== '') {
            $out[] = $p;
        }
    }
    return $out;
}

$remarksAll = (string)($booking['remarks'] ?? '');
$outboundSeatParts = verify_parse_seat_assignment_parts($remarksAll, false);
$returnSeatParts = verify_parse_seat_assignment_parts($remarksAll, true);

$outboundDepartureDt = ($outboundFlight && !empty($outboundFlight['departure_date'])) ? (string)$outboundFlight['departure_date'] : null;
$outboundArrivalDt = $outboundFlight ? verify_resolve_arrival_datetime($outboundFlight) : null;
$returnDepartureDt = ($returnFlight && !empty($returnFlight['departure_date'])) ? (string)$returnFlight['departure_date'] : null;
$returnArrivalDt = $returnFlight ? verify_resolve_arrival_datetime($returnFlight) : null;

$travelClassRaw = '';
if (preg_match('/Travel Class:\s*([^|]+?)(?:\s*\||$)/i', $remarksAll, $m)) {
    $travelClassRaw = trim($m[1]);
} elseif (preg_match('/Class:\s*([^|]+?)(?:\s*\||$)/i', $remarksAll, $m)) {
    $travelClassRaw = trim($m[1]);
}
if ($travelClassRaw === '' && $outboundFlight && !empty($outboundFlight['fare_class'])) {
    $travelClassRaw = trim((string)$outboundFlight['fare_class']);
}
$cabinDisplay = cabin_display_name($travelClassRaw !== '' ? $travelClassRaw : null);
?>

<style>
@media print {
    @page { size: auto; margin: 0.5in; }
    body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
}
</style>

<div class="max-w-6xl mx-auto px-4 py-6">
    <!-- Same layout as student ticket/voucher: blue header with logo + Print -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
        <div class="bg-blue-600 px-6 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <img src="assets/images/flight-ticket-logo.png" alt="BC-RESERVA" class="h-10 object-contain" onerror="this.style.display='none'">
                <h1 class="text-2xl font-bold text-white">Summary</h1>
            </div>
            <div class="flex items-center space-x-3 no-print">
                <button type="button" onclick="window.print()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-md text-sm font-medium text-white">
                    Print
                </button>
            </div>
        </div>
        <div class="p-6">
            <div id="summaryContent" class="space-y-8">
                <?php foreach ($travelerDisplayNames as $ti => $travelerDisplayName):
                    $paxCount = count($travelerDisplayNames);
                    $showPaxFlightExtras = $showRouteBlock && $outboundFlight;
                    $verifySeatOut = 'N/A';
                    $verifySeatRet = 'N/A';
                    if ($showPaxFlightExtras) {
                        $verifySeatOut = $outboundSeatParts[$ti] ?? '';
                        if ($verifySeatOut === '' && $paxCount === 1 && !empty($outboundFlight['seat'])) {
                            $verifySeatOut = (string)$outboundFlight['seat'];
                        }
                        if ($verifySeatOut === '') {
                            $verifySeatOut = 'N/A';
                        }
                        if ($isRoundTrip && $returnFlight) {
                            $verifySeatRet = $returnSeatParts[$ti] ?? '';
                            if ($verifySeatRet === '' && $paxCount === 1 && !empty($returnFlight['seat'])) {
                                $verifySeatRet = (string)$returnFlight['seat'];
                            }
                            if ($verifySeatRet === '') {
                                $verifySeatRet = 'N/A';
                            }
                        }
                    }
                    ?>
                <div class="verify-traveler-summary space-y-6<?php echo $ti > 0 ? ' border-t border-gray-200 pt-8' : ''; ?>">
                <!-- Date, Service, Confirmation (left) | QR Code (right) - like student ticket -->
                <div class="flex flex-wrap items-start justify-between gap-4 <?php echo $ti === 0 ? 'border-t border-gray-200 pt-4' : ''; ?>">
                    <div class="flex-1 min-w-0">
                        <p class="text-lg font-bold text-gray-800 mb-2"><?php echo $bookingDateFormatted; ?></p>
                        <div class="flex items-center space-x-3 mb-4">
                            <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center">
                                <span class="text-white text-sm"><?php echo $serviceIcon; ?></span>
                            </div>
                            <div>
                                <p class="font-bold text-gray-800"><?php echo htmlspecialchars($serviceType); ?> BOOKING</p>
                                <p class="text-sm text-gray-600"><?php echo $bookingDateFormatted; ?></p>
                            </div>
                        </div>
                        <p class="text-sm text-gray-700">
                            <span class="font-semibold text-green-600"><?php echo $status; ?></span>,
                            <span>Confirmation#: <span class="font-mono"><?php echo $confirmationCode; ?></span></span>
                        </p>
                        <div class="mt-2 flex flex-wrap items-baseline gap-x-5 gap-y-2 text-sm">
                            <p class="font-semibold text-gray-800 m-0 shrink-0">
                                <?php echo htmlspecialchars($travelerNameLabel); ?>: <?php echo htmlspecialchars($travelerDisplayName); ?>
                            </p>
                            <?php if ($showPaxFlightExtras): ?>
                            <p class="font-semibold text-gray-800 m-0">
                                <span class="text-gray-600 font-normal"><?php echo $isRoundTrip && $returnFlight ? 'Seat (outbound)' : 'Seat'; ?>:</span>
                                <?php echo htmlspecialchars($verifySeatOut); ?>
                            </p>
                            <?php if ($isRoundTrip && $returnFlight): ?>
                            <p class="font-semibold text-gray-800 m-0">
                                <span class="text-gray-600 font-normal">Seat (return):</span>
                                <?php echo htmlspecialchars($verifySeatRet); ?>
                            </p>
                            <?php endif; ?>
                            <p class="font-semibold text-gray-800 m-0">
                                <span class="text-gray-600 font-normal">Cabin:</span>
                                <?php echo htmlspecialchars($cabinDisplay); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex-shrink-0 bg-white p-2 rounded border-2 border-gray-300">
                        <img src="<?php echo generateBookingQRCode($booking_id, 150); ?>" alt="Booking Verification QR Code" class="w-32 h-32">
                    </div>
                </div>

                <!-- Booking Details Grid -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-gray-200 pt-4 text-sm">
                    <div>
                        <p class="text-gray-600 mb-1">Booking Date</p>
                        <p class="font-semibold text-gray-800"><?php echo date('F d, Y H:i', strtotime($booking['booking_date'])); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Booking Type</p>
                        <p class="font-semibold text-gray-800"><?php echo ucfirst($booking['booking_type']); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Status</p>
                        <span class="inline-block px-3 py-1 rounded-lg font-semibold text-white text-sm
                            <?php echo $statusColor === 'green' ? 'bg-green-600' : ($statusColor === 'red' ? 'bg-red-600' : 'bg-yellow-600'); ?>">
                            <?php echo $status; ?>
                        </span>
                    </div>
                </div>

                <?php if ($showRouteBlock): ?>
                <div class="space-y-6 border-t border-gray-200 pt-4 text-sm">
                    <div>
                        <p class="text-gray-600 mb-2 font-medium">Outbound</p>
                        <div class="flex flex-col sm:flex-row sm:items-stretch sm:justify-between gap-2 sm:gap-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-gray-600 mb-1 font-medium">Departure</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($outboundFromDisplay); ?></p>
                                <?php if ($outboundFlight): ?>
                                <p class="text-gray-600 text-xs mt-2 mb-0.5">Date &amp; time</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars(verify_format_flight_datetime($outboundDepartureDt)); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="flex justify-center items-center py-1 sm:py-0 sm:px-2 flex-shrink-0 select-none" aria-hidden="true">
                                <span class="text-2xl sm:text-3xl text-blue-500 leading-none font-light">→</span>
                            </div>
                            <div class="flex-1 min-w-0 sm:text-right">
                                <p class="text-gray-600 mb-1 font-medium">Arrival</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($outboundToDisplay); ?></p>
                                <?php if ($outboundFlight): ?>
                                <p class="text-gray-600 text-xs mt-2 mb-0.5 sm:text-right">Date &amp; time</p>
                                <p class="font-semibold text-gray-800 sm:text-right"><?php echo htmlspecialchars(verify_format_flight_datetime($outboundArrivalDt)); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php if ($isRoundTrip): ?>
                    <div class="border-t border-gray-100 pt-4">
                        <p class="text-gray-600 mb-2 font-medium">Return</p>
                        <div class="flex flex-col sm:flex-row sm:items-stretch sm:justify-between gap-2 sm:gap-4">
                            <div class="flex-1 min-w-0">
                                <p class="text-gray-600 mb-1 font-medium">Departure</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($returnFromDisplay); ?></p>
                                <?php if ($returnFlight): ?>
                                <p class="text-gray-600 text-xs mt-2 mb-0.5">Date &amp; time</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars(verify_format_flight_datetime($returnDepartureDt)); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="flex justify-center items-center py-1 sm:py-0 sm:px-2 flex-shrink-0 select-none" aria-hidden="true">
                                <span class="text-2xl sm:text-3xl text-blue-500 leading-none font-light">→</span>
                            </div>
                            <div class="flex-1 min-w-0 sm:text-right">
                                <p class="text-gray-600 mb-1 font-medium">Arrival</p>
                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($returnToDisplay); ?></p>
                                <?php if ($returnFlight): ?>
                                <p class="text-gray-600 text-xs mt-2 mb-0.5 sm:text-right">Date &amp; time</p>
                                <p class="font-semibold text-gray-800 sm:text-right"><?php echo htmlspecialchars(verify_format_flight_datetime($returnArrivalDt)); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                </div>
                <?php endforeach; ?>

                <?php
                $bookingTypeLower = strtolower((string)($booking['booking_type'] ?? ''));
                $remarksAll = (string)($booking['remarks'] ?? '');
                ?>

                <?php if (!empty($booking['hotel']) && in_array($bookingTypeLower, ['hotel', 'package', 'flight_hotel'], true)): ?>
                    <?php
                    $hotel = $booking['hotel'];
                    $showHotelQr = in_array($bookingTypeLower, ['package', 'flight_hotel'], true);

                    $hotelCheckIn = '';
                    $hotelCheckOut = '';
                    $hotelRooms = '';
                    $hotelAdults = '';
                    $hotelChildren = '';
                    $hotelRoomType = '';
                    $hotelNights = '';

                    if (preg_match('/Check-in:\s*([^|]+)/', $remarksAll, $m)) {
                        $hotelCheckIn = trim($m[1]);
                    } elseif (preg_match('/Hotel:\s*[^(]+\(([^,]+)\s+to\s+([^,]+)/', $remarksAll, $m)) {
                        $hotelCheckIn = trim($m[1]);
                        $hotelCheckOut = trim($m[2]);
                    }

                    if (empty($hotelCheckOut) && preg_match('/Check-out:\s*([^|]+)/', $remarksAll, $m)) {
                        $hotelCheckOut = trim($m[1]);
                    }

                    if (preg_match('/Rooms:\s*(\d+)/', $remarksAll, $m)) {
                        $hotelRooms = (int)$m[1];
                    } elseif (preg_match('/Hotel:.*?(\d+)\s+rooms/', $remarksAll, $m)) {
                        $hotelRooms = (int)$m[1];
                    }

                    if (preg_match('/Adults:\s*(\d+)/', $remarksAll, $m)) {
                        $hotelAdults = (int)$m[1];
                    } elseif (preg_match('/Hotel:.*?(\d+)\s+adults/', $remarksAll, $m)) {
                        $hotelAdults = (int)$m[1];
                    }

                    if (preg_match('/Children:\s*(\d+)/', $remarksAll, $m)) {
                        $hotelChildren = (int)$m[1];
                    }

                    if (preg_match('/Room Type:\s*([^|,]+?)(?=\s*(?:,|\||$))/i', $remarksAll, $m)) {
                        $hotelRoomType = trim($m[1]);
                    }

                    if (preg_match('/Nights:\s*(\d+)/', $remarksAll, $m)) {
                        $hotelNights = (int)$m[1];
                    }

                    $checkInDateObj = null;
                    $checkOutDateObj = null;
                    if (!empty($hotelCheckIn) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hotelCheckIn)) {
                        try { $checkInDateObj = new DateTime($hotelCheckIn); } catch (Exception $e) { $checkInDateObj = null; }
                    }
                    if (!empty($hotelCheckOut) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hotelCheckOut)) {
                        try { $checkOutDateObj = new DateTime($hotelCheckOut); } catch (Exception $e) { $checkOutDateObj = null; }
                    }
                    if (($hotelNights === '' || (int)$hotelNights <= 0) && $checkInDateObj && $checkOutDateObj) {
                        $hotelNights = max(1, (int)$checkInDateObj->diff($checkOutDateObj)->days);
                    }
                    $hotelGuestName = 'N/A';
                    try {
                        $hotelGuestNames = verify_get_traveler_display_names($remarksAll, 'hotel', $studentName);
                        if (!empty($hotelGuestNames[0])) {
                            $hotelGuestName = (string)$hotelGuestNames[0];
                        }
                    } catch (Exception $e) { /* ignore */ }
                    ?>

                    <div class="bg-white rounded-lg shadow-md overflow-hidden mt-8 mb-6">
                        <div class="bg-blue-600 px-6 py-4 flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center">
                                    <span class="text-white text-sm">🏨</span>
                                </div>
                                <h1 class="text-2xl font-bold text-white">Hotel Voucher</h1>
                            </div>
                        </div>
                        <div class="p-6">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="flex-1 min-w-0">
                                    <?php if ($checkInDateObj && $checkOutDateObj): ?>
                                        <p class="text-lg font-bold text-gray-800 mb-2">
                                            <?php echo strtoupper($checkInDateObj->format('l, F d')); ?> - <?php echo strtoupper($checkOutDateObj->format('l, F d')); ?>
                                        </p>
                                    <?php endif; ?>

                                    <div class="flex items-center space-x-3 mb-4">
                                        <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center flex-shrink-0">
                                            <span class="text-white text-lg">🏨</span>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800"><?php echo htmlspecialchars((string)($hotel['hotel_name'] ?? 'N/A')); ?></p>
                                            <?php if (!empty($hotel['category'])): ?>
                                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars((string)$hotel['category']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <p class="text-sm text-gray-700">
                                        <span class="font-semibold text-green-600">CONFIRMED</span>,
                                        <span>Confirmation#: <span class="font-mono"><?php echo $confirmationCode; ?></span></span>
                                    </p>

                                    <div class="mt-2 flex flex-wrap items-baseline gap-x-5 gap-y-2 text-sm">
                                        <p class="font-semibold text-gray-800 m-0 shrink-0">
                                            <span class="text-gray-600 font-normal">Room(s):</span>
                                            <?php echo $hotelRooms !== '' ? htmlspecialchars((string)$hotelRooms) : 'N/A'; ?>
                                        </p>
                                        <p class="font-semibold text-gray-800 m-0 shrink-0">
                                            <span class="text-gray-600 font-normal">Night(s):</span>
                                            <?php echo $hotelNights !== '' ? htmlspecialchars((string)$hotelNights) : 'N/A'; ?>
                                        </p>
                                        <p class="font-semibold text-gray-800 m-0 shrink-0">
                                            <span class="text-gray-600 font-normal">Room Type:</span>
                                            <?php echo htmlspecialchars((string)($hotelRoomType !== '' ? $hotelRoomType : ($hotel['category'] ?? 'N/A'))); ?>
                                        </p>
                                        <p class="font-semibold text-gray-800 m-0 shrink-0">
                                            <span class="text-gray-600 font-normal">Guest:</span>
                                            <?php echo htmlspecialchars($hotelGuestName); ?>
                                        </p>
                                        <p class="font-semibold text-gray-800 m-0 shrink-0">
                                            <span class="text-gray-600 font-normal">Guest(s):</span>
                                            <?php echo $hotelAdults !== '' ? htmlspecialchars((string)$hotelAdults) : 'N/A'; ?>
                                        </p>
                                    </div>
                                </div>

                                <?php if ($showHotelQr): ?>
                                    <div class="flex-shrink-0 bg-white p-2 rounded border-2 border-gray-300">
                                        <img src="<?php echo generateBookingQRCode($booking_id, 150); ?>"
                                             alt="Booking Verification QR Code"
                                             class="w-32 h-32">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($booking['car']) && in_array($bookingTypeLower, ['car', 'package'], true)): ?>
                    <?php
                    $car = $booking['car'];
                    $showCarQr = $bookingTypeLower === 'package';

                    $pickupDate = '';
                    $dropoffDate = '';
                    $pickupTime = '10:00';
                    $dropoffTime = '10:00';
                    $pickupLocation = '';
                    $dropoffLocation = '';
                    $rentalDays = 1;
                    $driverName = '';

                    if (!empty($remarksAll)) {
                        if (preg_match('/Pickup:\s*([^|]+)/', $remarksAll, $m)) {
                            $pickupStr = trim($m[1]);
                            if (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+at\s+(.+)/', $pickupStr, $dm)) {
                                $pickupDate = $dm[1];
                                $pickupTime = $dm[2];
                                $pickupLocation = trim($dm[3]);
                            } elseif (preg_match('/(\d{4}-\d{2}-\d{2})\s+at\s+(.+)/', $pickupStr, $dm)) {
                                $pickupDate = $dm[1];
                                $pickupTime = '10:00';
                                $pickupLocation = trim($dm[2]);
                            } elseif (preg_match('/(\d{4}-\d{2}-\d{2})/', $pickupStr, $dm)) {
                                $pickupDate = $dm[1];
                                $pickupTime = '10:00';
                                if (preg_match('/at\s+(.+)/', $pickupStr, $lm)) {
                                    $pickupLocation = trim($lm[1]);
                                }
                            }
                        }

                        if (preg_match('/Drop-off:\s*([^|]+)/', $remarksAll, $m)) {
                            $dropoffStr = trim($m[1]);
                            if (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+at\s+(.+)/', $dropoffStr, $dm)) {
                                $dropoffDate = $dm[1];
                                $dropoffTime = $dm[2];
                                $dropoffLocation = trim($dm[3]);
                            } elseif (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})/', $dropoffStr, $dm)) {
                                $dropoffDate = $dm[1];
                                $dropoffTime = $dm[2];
                                if (preg_match('/at\s+(.+)$/', $dropoffStr, $lm)) {
                                    $dropoffLocation = trim($lm[1]);
                                }
                            } elseif (preg_match('/(\d{4}-\d{2}-\d{2})/', $dropoffStr, $dm)) {
                                $dropoffDate = $dm[1];
                                $dropoffTime = '10:00';
                                if (preg_match('/at\s+(.+)$/', $dropoffStr, $lm)) {
                                    $dropoffLocation = trim($lm[1]);
                                }
                            }
                        }

                        // Package format fallback:
                        // Car: <location> (<pickup_date> <pickup_time> to <dropoff_date> <dropoff_time>, ...)
                        if ((empty($pickupDate) || empty($dropoffDate)) &&
                            preg_match('/Car:\s*([^(]+)\((\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+to\s+(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})/i', $remarksAll, $m)) {
                            $carLoc = trim($m[1]);
                            if (empty($pickupDate)) $pickupDate = $m[2];
                            if ($pickupTime === '10:00') $pickupTime = $m[3];
                            if (empty($dropoffDate)) $dropoffDate = $m[4];
                            if ($dropoffTime === '10:00') $dropoffTime = $m[5];
                            if (empty($pickupLocation)) $pickupLocation = $carLoc;
                            if (empty($dropoffLocation)) $dropoffLocation = $carLoc;
                        }

                        if (preg_match('/Rental Days:\s*(\d+)/', $remarksAll, $m)) {
                            $rentalDays = (int)$m[1];
                        }

                        if (preg_match('/Driver:\s*([^(]+)/', $remarksAll, $m)) {
                            $driverName = trim($m[1]);
                        }
                        if ($driverName === '') {
                            $driverFirst = '';
                            $driverLast = '';
                            if (preg_match('/Driver First Name:\s*([^|,)]+?)(?=\s*(?:,|\||\)|$))/i', $remarksAll, $m)) {
                                $driverFirst = trim($m[1]);
                            }
                            if (preg_match('/Driver Last Name:\s*([^|,)]+?)(?=\s*(?:,|\||\)|$))/i', $remarksAll, $m)) {
                                $driverLast = trim($m[1]);
                            }
                            $driverFull = trim($driverFirst . ' ' . $driverLast);
                            if ($driverFull !== '') {
                                $driverName = $driverFull;
                            }
                        }
                    }
                    if (empty($dropoffLocation)) {
                        $dropoffLocation = $pickupLocation;
                    }

                    $pickupDateObj = null;
                    $dropoffDateObj = null;
                    if (!empty($pickupDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $pickupDate)) {
                        try { $pickupDateObj = new DateTime($pickupDate); } catch (Exception $e) { $pickupDateObj = null; }
                    }
                    if (!empty($dropoffDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dropoffDate)) {
                        try { $dropoffDateObj = new DateTime($dropoffDate); } catch (Exception $e) { $dropoffDateObj = null; }
                    }

                    $brandModel = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '')) ?: ($car['model'] ?? '—');
                    ?>

                    <div class="bg-white rounded-lg shadow-md overflow-hidden mt-8 mb-6">
                        <div class="bg-blue-600 px-6 py-4 flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center">
                                    <span class="text-white text-sm">🚗</span>
                                </div>
                                <h1 class="text-2xl font-bold text-white">Car Rental Confirmation</h1>
                            </div>
                        </div>
                        <div class="p-6">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="flex-1 min-w-0">
                                    <?php if ($pickupDateObj && $dropoffDateObj): ?>
                                        <p class="text-lg font-bold text-gray-800 mb-2">
                                            <?php echo strtoupper($pickupDateObj->format('l, F d')); ?> - <?php echo strtoupper($dropoffDateObj->format('l, F d')); ?>
                                        </p>
                                    <?php endif; ?>

                                    <div class="flex items-center space-x-3 mb-4">
                                        <div class="w-10 h-10 rounded-full bg-indigo-500 flex items-center justify-center flex-shrink-0">
                                            <span class="text-white text-lg">🚗</span>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800"><?php echo htmlspecialchars((string)$brandModel); ?> (<?php echo htmlspecialchars((string)($car['type'] ?? '—')); ?>)</p>
                                            <?php if (!empty($car['location'])): ?>
                                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars((string)$car['location']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <p class="text-sm text-gray-700">
                                        <span class="font-semibold text-green-600">CONFIRMED</span>,
                                        <span>Confirmation#: <span class="font-mono"><?php echo $confirmationCode; ?></span></span>
                                    </p>

                                    <div class="mt-2 flex flex-wrap items-baseline gap-x-5 gap-y-2 text-sm">
                                        <p class="font-semibold text-gray-800 m-0 shrink-0">
                                            <span class="text-gray-600 font-normal">Day(s):</span>
                                            <?php echo htmlspecialchars((string)$rentalDays); ?>
                                        </p>
                                        <p class="font-semibold text-gray-800 m-0 shrink-0">
                                            <span class="text-gray-600 font-normal">Driver:</span>
                                            <?php echo htmlspecialchars((string)($driverName !== '' ? $driverName : 'N/A')); ?>
                                        </p>
                                        <?php if (!empty($car['address'])): ?>
                                            <p class="font-semibold text-gray-800 m-0 shrink-0">
                                                <span class="text-gray-600 font-normal">Address:</span>
                                                <?php echo htmlspecialchars((string)$car['address']); ?>
                                            </p>
                                        <?php endif; ?>
                                        <?php if (!empty($car['phone'])): ?>
                                            <p class="font-semibold text-gray-800 m-0 shrink-0">
                                                <span class="text-gray-600 font-normal">Phone:</span>
                                                <?php echo htmlspecialchars((string)$car['phone']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="mt-3 grid grid-cols-2 gap-4 border-t border-gray-200 pt-4 text-sm">
                                        <div>
                                            <p class="text-gray-600 mb-1">Pickup</p>
                                            <p class="font-semibold text-gray-800">
                                                <?php echo $pickupDateObj ? date('l, F d', strtotime($pickupDateObj->format('Y-m-d'))) : 'N/A'; ?>
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                <?php echo htmlspecialchars($pickupLocation ?: ($car['location'] ?? 'Location TBD')); ?> at <?php echo htmlspecialchars(date('g:i A', strtotime('1970-01-01 ' . ($pickupTime ?: '10:00')))); ?>
                                            </p>
                                        </div>
                                        <div>
                                            <p class="text-gray-600 mb-1">Drop-off</p>
                                            <p class="font-semibold text-gray-800">
                                                <?php echo $dropoffDateObj ? date('l, F d', strtotime($dropoffDateObj->format('Y-m-d'))) : 'N/A'; ?>
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                <?php echo htmlspecialchars($dropoffLocation ?: ($car['location'] ?? 'Location TBD')); ?> at <?php echo htmlspecialchars(date('g:i A', strtotime('1970-01-01 ' . ($dropoffTime ?: '10:00')))); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <?php if ($showCarQr): ?>
                                    <div class="flex-shrink-0 bg-white p-2 rounded border-2 border-gray-300">
                                        <img src="<?php echo generateBookingQRCode($booking_id, 150); ?>"
                                             alt="Booking Verification QR Code"
                                             class="w-32 h-32">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <div class="mt-6 text-center no-print">
        <a href="<?php echo dirname($_SERVER['PHP_SELF']); ?>" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg transition">
            ← Back to Home
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

