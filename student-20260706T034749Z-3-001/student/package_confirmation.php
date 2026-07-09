<?php
/**
 * Package Confirmation - All Documents Merged
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Displays all three documents merged: Flight E-Ticket, Hotel Voucher, Car Rental Confirmation
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Package Confirmation';

require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/Car.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../includes/qr_helper.php';
require_once __DIR__ . '/../includes/format_helpers.php';

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if (!$booking_id) {
    header('Location: bookings.php');
    exit();
}

$bookingItemModel = new BookingItem();
$flightModel = new Flight();
$hotelModel = new Hotel();
$carModel = new Car();

// Get booking details
$bookingData = $bookingItemModel->getFullBookingDetails($booking_id, $student_id);

if (!$bookingData || $bookingData['booking_type'] !== 'package') {
    header('HTTP/1.1 404 Not Found');
    die('Package booking not found or access denied.');
}

// Get service details
$flight = !empty($bookingData['flight']) ? $bookingData['flight'] : null;
$hotel = !empty($bookingData['hotel']) ? $bookingData['hotel'] : null;
$car = !empty($bookingData['car']) ? $bookingData['car'] : null;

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

// Parse package info from remarks
$travelerInfo = [];
$contactInfo = [];

if (!empty($bookingData['remarks'])) {
    if (preg_match('/Traveler:\s*([^(]+)/', $bookingData['remarks'], $matches)) {
        $travelerInfo['name'] = trim($matches[1]);
    }
    if (preg_match('/DOB:\s*([^)]+)/', $bookingData['remarks'], $matches)) {
        $travelerInfo['dob'] = trim($matches[1]);
    }
    if (preg_match('/Contact:\s*([^,]+),?\s*([^(]+)/', $bookingData['remarks'], $matches)) {
        $contactInfo['email'] = trim($matches[1]);
        $contactInfo['phone'] = trim($matches[2] ?? '');
    }
}

// ========== FLIGHT TICKET PARSING ==========
$outboundFlight = $flight;
$returnBooking = null;
$returnFlight = null;
$passengerInfo = [];
$travelClass = 'Economy';

if ($flight && $bookingData['booking_type'] === 'package') {
    // Package stores "Return flight ID: N" in remarks – catalog row and/or any confirmed booking snapshot with that flight_id
    if (preg_match('/Return\s+flight\s+ID:\s*(\d+)/i', $bookingData['remarks'] ?? '', $m)) {
        $returnFlightId = (int)$m[1];
        $returnFlight = $flightModel->readOne($returnFlightId);
        if ($returnFlight && ($returnFlight['origin'] !== $outboundFlight['destination'] ||
            $returnFlight['destination'] !== $outboundFlight['origin'])) {
            $returnFlight = null;
        }
        if (!$returnFlight) {
            $allBookings = $bookingItemModel->readAll($student_id, 'confirmed', null);
            foreach ($allBookings as $b) {
                if ($b['booking_item_id'] == $booking_id) {
                    continue;
                }
                $retFull = $bookingItemModel->getFullBookingDetails($b['booking_item_id'], $student_id);
                $rf = $retFull['flight'] ?? null;
                if (!$rf || (int)($rf['flight_id'] ?? 0) !== $returnFlightId) {
                    continue;
                }
                if ($rf['origin'] !== $outboundFlight['destination'] || $rf['destination'] !== $outboundFlight['origin']) {
                    continue;
                }
                $returnBooking = $b;
                $returnFlight = $rf;
                break;
            }
        }
        if ($returnFlight && ($returnFlight['origin'] !== $outboundFlight['destination'] ||
            $returnFlight['destination'] !== $outboundFlight['origin'])) {
            $returnFlight = null;
            $returnBooking = null;
        }
    }
    // Fallback: find return flight from another booking (legacy or flight+hotel round trip)
    if (!$returnFlight) {
        $allBookings = $bookingItemModel->readAll($student_id, 'confirmed', null);
        foreach ($allBookings as $b) {
            if ($b['booking_item_id'] != $booking_id &&
                $b['flight_id'] != $outboundFlight['flight_id'] &&
                strpos($b['remarks'] ?? '', 'Return flight') !== false &&
                abs(strtotime($b['booking_date']) - strtotime($bookingData['booking_date'])) < 86400) {
                $returnBooking = $b;
                $retFull = $bookingItemModel->getFullBookingDetails($b['booking_item_id'], $student_id);
                $returnFlight = $retFull['flight'] ?? null;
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
}

$seatAssignments = '';
$seatAssignmentsReturn = '';
if (!empty($bookingData['remarks'])) {
    if (preg_match('/Travel Class:\s*([^|]+?)(?:\s*\||$)/i', $bookingData['remarks'], $matches)) {
        $travelClass = trim($matches[1]);
    } elseif (preg_match('/Class:\s*(\w+)/', $bookingData['remarks'], $matches)) {
        $travelClass = $matches[1];
    }
    if (preg_match('/Passenger:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        $passengerInfo['name'] = trim($matches[1]);
    }
    if (preg_match('/Contact:\s*([^(]+)/', $bookingData['remarks'], $matches)) {
        $passengerInfo['contact'] = trim($matches[1]);
    }
    // Seat assignments (format: "Seat assignments: 1A (Premium) ₱560.00; 2B (Standard plus) ₱392.00")
    if (preg_match('/Seat assignments:\s*([^|]+?)(?:\s*\||$)/i', $bookingData['remarks'], $matches)) {
        $seatAssignments = trim($matches[1]);
    }
    if (preg_match('/Seat assignments \(return\):\s*([^|]+?)(?:\s*\||$)/i', $bookingData['remarks'], $matches)) {
        $seatAssignmentsReturn = trim($matches[1]);
    }
}
$travelClass = cabin_display_name($travelClass ?? null);

// Strip price from seat string for display (no price on ticket)
function stripSeatPricesForDisplay($s) {
    if (empty($s)) return '';
    $s = preg_replace('/\s*(?:PHP|₱)\s*[\d,]+(?:\.\d{2})?/u', '', $s);
    $s = preg_replace('/\s*;\s*;/', ';', $s);
    return trim($s);
}
$seatDisplay = stripSeatPricesForDisplay($seatAssignments);
if ($seatDisplay === '') $seatDisplay = null;
$seatDisplayReturn = stripSeatPricesForDisplay($seatAssignmentsReturn ?? '');
if ($seatDisplayReturn === '') $seatDisplayReturn = null;

// Flight helper functions
function generateFlightNumber($flight_id) {
    return 'FL' . str_pad($flight_id, 4, '0', STR_PAD_LEFT);
}

function extractAirportCode($location) {
    if (preg_match('/\(([A-Z]{3})\)/', $location, $matches)) {
        return $matches[1];
    }
    $words = explode(' ', $location);
    if (count($words) >= 2) {
        return strtoupper(substr($words[0], 0, 2) . substr($words[1], 0, 1));
    }
    return strtoupper(substr($location, 0, 3));
}

function extractCityName($location) {
    return preg_replace('/\s*\([^)]+\)\s*/', '', $location);
}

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

function formatTicketDate($date) {
    return [
        'day_name' => strtoupper(date('l', strtotime($date))),
        'date' => strtoupper(date('F d', strtotime($date))),
        'time' => date('H:i', strtotime($date)),
        'date_short' => date('M d, Y', strtotime($date))
    ];
}

if ($outboundFlight) {
    $outboundDeparture = formatTicketDate($outboundFlight['departure_date']);
    $outboundArrival = $outboundFlight['arrival_date'] ? formatTicketDate($outboundFlight['arrival_date']) : null;
    if (!$outboundArrival) {
        $duration = calculateDuration($outboundFlight['departure_date'], null);
        $arrivalTimestamp = strtotime($outboundFlight['departure_date'] . ' +' . $duration['hours'] . ' hours +' . $duration['minutes'] . ' minutes');
        $outboundArrival = formatTicketDate(date('Y-m-d H:i:s', $arrivalTimestamp));
    }
    $outboundDuration = calculateDuration($outboundFlight['departure_date'], $outboundFlight['arrival_date'] ?? null);
}

// ========== HOTEL VOUCHER PARSING ==========
$guestInfo = [];
$checkIn = '';
$checkOut = '';
$rooms = 1;
$adults = 1;
$children = 0;
$roomType = 'Standard Room';
$nights = 1;

if (!empty($bookingData['remarks'])) {
    if (preg_match('/Check-in:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        $checkIn = trim($matches[1]);
    } elseif (preg_match('/Hotel:\s*[^(]+\(([^,]+)\s+to\s+([^,]+)/', $bookingData['remarks'], $matches)) {
        $checkIn = trim($matches[1]);
        $checkOut = trim($matches[2]);
    }
    if (preg_match('/Check-out:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        $checkOut = trim($matches[1]);
    }
    if (preg_match('/Rooms:\s*(\d+)/', $bookingData['remarks'], $matches)) {
        $rooms = (int)$matches[1];
    } elseif (preg_match('/Hotel:.*?(\d+)\s+rooms/', $bookingData['remarks'], $matches)) {
        $rooms = (int)$matches[1];
    }
    if (preg_match('/Adults:\s*(\d+)/', $bookingData['remarks'], $matches)) {
        $adults = (int)$matches[1];
    } elseif (preg_match('/Hotel:.*?(\d+)\s+adults/', $bookingData['remarks'], $matches)) {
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

if ($nights == 1 && $checkIn && $checkOut) {
    try {
        $checkInDate = new DateTime($checkIn);
        $checkOutDate = new DateTime($checkOut);
        $nights = max(1, (int)$checkInDate->diff($checkOutDate)->days);
    } catch (Exception $e) {
        $nights = 1;
    }
}

// ========== CAR RENTAL PARSING ==========
$driverInfo = [];
$pickupDate = '';
$dropoffDate = '';
$pickupTime = '10:00';
$dropoffTime = '10:00';
$pickupLocation = '';
$dropoffLocation = '';
$rentalDays = 1;

if (!empty($bookingData['remarks'])) {
    if (preg_match('/Pickup:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        $pickupStr = trim($matches[1]);
        if (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+at\s+(.+)/', $pickupStr, $dateMatches)) {
            $pickupDate = $dateMatches[1];
            $pickupTime = $dateMatches[2];
            $pickupLocation = trim($dateMatches[3]);
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})\s+at\s+(.+)/', $pickupStr, $dateMatches)) {
            $pickupDate = $dateMatches[1];
            $pickupTime = '10:00';
            $pickupLocation = trim($dateMatches[2]);
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})/', $pickupStr, $dateMatches)) {
            $pickupDate = $dateMatches[1];
            $pickupTime = '10:00';
            if (preg_match('/at\s+(.+)/', $pickupStr, $locMatches)) {
                $pickupLocation = trim($locMatches[1]);
            }
        }
    }
    if (preg_match('/Drop-off:\s*([^|]+)/', $bookingData['remarks'], $matches)) {
        $dropoffStr = trim($matches[1]);
        if (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+at\s+(.+)/', $dropoffStr, $dateMatches)) {
            $dropoffDate = $dateMatches[1];
            $dropoffTime = $dateMatches[2];
            $dropoffLocation = trim($dateMatches[3]);
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})/', $dropoffStr, $dateMatches)) {
            $dropoffDate = $dateMatches[1];
            $dropoffTime = $dateMatches[2];
            if (preg_match('/at\s+(.+)$/', $dropoffStr, $locMatches)) {
                $dropoffLocation = trim($locMatches[1]);
            }
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})/', $dropoffStr, $dateMatches)) {
            $dropoffDate = $dateMatches[1];
            $dropoffTime = '10:00';
            if (preg_match('/at\s+(.+)$/', $dropoffStr, $locMatches)) {
                $dropoffLocation = trim($locMatches[1]);
            }
        }
    }
    if ((empty($pickupDate) || empty($dropoffDate)) &&
        preg_match('/Car:\s*([^(]+)\((\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+to\s+(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})/i', $bookingData['remarks'], $m)) {
        $carLoc = trim($m[1]);
        if (empty($pickupDate)) $pickupDate = $m[2];
        if ($pickupTime === '10:00') $pickupTime = $m[3];
        if (empty($dropoffDate)) $dropoffDate = $m[4];
        if ($dropoffTime === '10:00') $dropoffTime = $m[5];
        if (empty($pickupLocation)) $pickupLocation = $carLoc;
        if (empty($dropoffLocation)) $dropoffLocation = $carLoc;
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
if (empty($dropoffLocation)) {
    $dropoffLocation = $pickupLocation;
}

require_once __DIR__ . '/includes/student_header.php';
?>

<style>
@media print {
    @page {
        size: landscape;
        margin: 0.5in;
    }
    body {
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    .no-print {
        display: none;
    }
}
</style>

<div class="max-w-7xl mx-auto px-4 py-6">
    <!-- Package Header -->
    <div class="mb-6">
        <div class="flex items-start justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Package Booking Confirmed!</h1>
                <p class="text-gray-600">Your booking confirmation code: <strong class="text-indigo-600"><?php echo $confirmationCode; ?></strong></p>
                <p class="text-sm text-gray-500 mt-2">All documents have been sent to: <?php echo htmlspecialchars($contactInfo['email'] ?? 'your email'); ?></p>
                <?php if ($smsSentForBooking): ?>
                <p class="text-sm text-green-700 mt-2 bg-green-50 border border-green-200 rounded px-3 py-2 inline-block">A confirmation SMS has been sent to your contact number.</p>
                <?php endif; ?>
            </div>
            <div class="bg-white p-2 rounded border-2 border-gray-300">
                <img src="<?php echo generateBookingQRCode($booking_id, 150); ?>" 
                     alt="Booking Verification QR Code" 
                     class="w-32 h-32">
            </div>
        </div>
    </div>

    <!-- Flight E-Ticket (same layout as standalone ticket.php) -->
    <?php if ($flight): ?>
        <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
            <div class="bg-blue-600 px-6 py-4 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <img src="../assets/images/flight-ticket-logo.png" alt="Flight" class="h-10 object-contain" onerror="this.style.display='none'">
                    <h2 class="text-2xl font-bold text-white">Flight E-Ticket</h2>
                    <?php if ($returnFlight): ?>
                        <span class="px-2 py-0.5 text-xs font-semibold bg-white/20 text-white rounded">Round Trip</span>
                    <?php endif; ?>
                </div>
                <div class="no-print flex items-center space-x-3">
                    <a href="ticket.php?booking_id=<?php echo (int)$booking_id; ?>" class="px-4 py-2 bg-white/20 hover:bg-white/30 text-white rounded-md text-sm font-medium">
                        View Ticket
                    </a>
                    <button onclick="copyFlightSummary()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-md text-sm font-medium text-white flex items-center space-x-1">
                        <span>Copy</span>
                        <span>▼</span>
                    </button>
                    <button onclick="window.print()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-md text-sm font-medium text-white">
                        Print
                    </button>
                </div>
            </div>
            <div class="p-6">
            <div id="flightSummaryContent" class="space-y-6">
                <!-- Date, Route, Airline, Confirmation (left) | QR Code (right) - like ticket.php -->
                <div class="border-t border-gray-200 pt-4 flex flex-wrap items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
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
                        <p class="font-bold text-gray-800 mb-2">
                            <?php echo htmlspecialchars($outboundFlight['airline']); ?>, <?php echo generateFlightNumber($outboundFlight['flight_id']); ?>
                        </p>
                        <p class="text-sm text-gray-700">
                            <span class="font-semibold text-green-600">CONFIRMED</span>, 
                            <span>Confirmation#: <span class="font-mono"><?php echo $confirmationCode; ?></span></span>
                        </p>
                    </div>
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
            <div class="bg-white rounded-lg shadow-md p-6 mb-6 border-t-4 border-gray-300">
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
                            <p class="font-semibold text-gray-800"><?php echo $seatDisplay !== null ? htmlspecialchars($seatDisplay) : htmlspecialchars($returnFlight['seat'] ?? 'N/A'); ?></p>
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
    <?php endif; ?>

    <!-- Hotel Voucher (same layout as standalone hotel_voucher.php) -->
    <?php if ($hotel): ?>
        <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
            <div class="bg-blue-600 px-6 py-4 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <img src="../assets/images/hotel-ticket-logo.png" alt="Hotel" class="h-10 object-contain" onerror="this.style.display='none'">
                    <h2 class="text-2xl font-bold text-white">Hotel Voucher</h2>
                </div>
                <div class="no-print flex items-center space-x-3">
                    <button onclick="copyHotelSummary()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-md text-sm font-medium text-white flex items-center space-x-1">
                        <span>Copy</span>
                        <span>▼</span>
                    </button>
                    <button onclick="window.print()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-md text-sm font-medium text-white">
                        Print
                    </button>
                </div>
            </div>
            <div class="p-6">
            <div id="hotelSummaryContent" class="space-y-6">
                <!-- Dates, Hotel, Confirmation (left) | QR Code (right) -->
                <div class="border-t border-gray-200 pt-4 flex flex-wrap items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        <?php 
                        $checkInDate = null;
                        $checkOutDate = null;
                        if (!empty($checkIn) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkIn)) {
                            try { $checkInDate = new DateTime($checkIn); } catch (Exception $e) {}
                        }
                        if (!empty($checkOut) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $checkOut)) {
                            try { $checkOutDate = new DateTime($checkOut); } catch (Exception $e) {}
                        }
                        if ($checkInDate && $checkOutDate):
                        ?>
                        <p class="text-lg font-bold text-gray-800 mb-2">
                            <?php echo strtoupper($checkInDate->format('l, F d')); ?> - <?php echo strtoupper($checkOutDate->format('l, F d')); ?>
                        </p>
                        <?php endif; ?>
                        <div class="flex items-center space-x-3 mb-4">
                            <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center flex-shrink-0">
                                <span class="text-white text-lg">🏨</span>
                            </div>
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
                    </div>
                    <div class="flex-shrink-0 bg-white p-2 rounded border-2 border-gray-300">
                        <img src="<?php echo generateBookingQRCode($booking_id, 150); ?>" 
                             alt="Booking Verification QR Code" 
                             class="w-32 h-32">
                    </div>
                </div>

                <!-- Booking Details Grid -->
                <div class="grid grid-cols-3 gap-6 border-t border-gray-200 pt-4 text-sm">
                    <div>
                        <p class="text-gray-600 mb-1">Check In</p>
                        <p class="font-semibold text-gray-800">
                            <?php echo $checkIn ? date('l, F d', strtotime($checkIn)) : 'N/A'; ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Check Out</p>
                        <p class="font-semibold text-gray-800">
                            <?php echo $checkOut ? date('l, F d', strtotime($checkOut)) : 'N/A'; ?>
                        </p>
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
                    <div>
                        <p class="text-gray-600 mb-1">Rate</p>
                        <p class="font-semibold text-gray-800"><?php echo number_format($hotel['price'], 0); ?> PES / Night</p>
                    </div>
                </div>

                <!-- Address, Phone, Terms, Remarks -->
                <div class="grid grid-cols-2 gap-6 border-t border-gray-200 pt-4 text-sm">
                    <div>
                        <p class="text-gray-600 mb-1">Address</p>
                        <p class="font-semibold text-gray-800">
                            <?php echo htmlspecialchars($hotel['address'] ?? $hotel['location']); ?>
                        </p>
                    </div>
                    <?php if (!empty($hotel['phone'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Phone</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($hotel['phone']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($hotel['terms'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Terms</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($hotel['terms']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($hotel['remarks'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Remarks</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($hotel['remarks']); ?></p>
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
    <?php endif; ?>

    <!-- Car Rental Confirmation (same layout as standalone car_rental_confirmation.php) -->
    <?php if ($car): ?>
        <div class="bg-white rounded-lg shadow-md overflow-hidden mb-6">
            <div class="bg-blue-600 px-6 py-4 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <img src="../assets/images/car-ticket-logo.png" alt="Car" class="h-10 object-contain" onerror="this.style.display='none'">
                    <h2 class="text-2xl font-bold text-white">Car Rental Confirmation</h2>
                </div>
                <div class="no-print flex items-center space-x-3">
                    <button onclick="copyCarSummary()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-md text-sm font-medium text-white flex items-center space-x-1">
                        <span>Copy</span>
                        <span>▼</span>
                    </button>
                    <button onclick="window.print()" class="px-4 py-2 bg-white/20 hover:bg-white/30 rounded-md text-sm font-medium text-white">
                        Print
                    </button>
                </div>
            </div>
            <div class="p-6">
            <div id="carSummaryContent" class="space-y-6">
                <!-- Dates, Car, Confirmation (left) | QR Code (right) -->
                <div class="border-t border-gray-200 pt-4 flex flex-wrap items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        <?php 
                        $pickupDateObj = null;
                        $dropoffDateObj = null;
                        if (!empty($pickupDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $pickupDate)) {
                            try { $pickupDateObj = new DateTime($pickupDate); } catch (Exception $e) {}
                        }
                        if (!empty($dropoffDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dropoffDate)) {
                            try { $dropoffDateObj = new DateTime($dropoffDate); } catch (Exception $e) {}
                        }
                        if ($pickupDateObj && $dropoffDateObj):
                        ?>
                        <p class="text-lg font-bold text-gray-800 mb-2">
                            <?php echo strtoupper($pickupDateObj->format('l, F d')); ?> - <?php echo strtoupper($dropoffDateObj->format('l, F d')); ?>
                        </p>
                        <?php endif; ?>
                        <?php $carBrandModel = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '')) ?: ($car['model'] ?? '—'); ?>
                        <div class="flex items-center space-x-3 mb-4">
                            <div class="w-10 h-10 rounded-full bg-indigo-500 flex items-center justify-center flex-shrink-0">
                                <span class="text-white text-lg">🚗</span>
                            </div>
                            <div>
                                <p class="font-bold text-gray-800"><?php echo htmlspecialchars($carBrandModel); ?> (<?php echo htmlspecialchars($car['type'] ?? '—'); ?>)</p>
                            </div>
                        </div>
                        <p class="text-sm text-gray-700">
                            <span class="font-semibold text-green-600">CONFIRMED</span>, 
                            <span>Confirmation#: <span class="font-mono"><?php echo $confirmationCode; ?></span></span>
                        </p>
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
                        <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($pickupLocation ?: 'Location TBD'); ?> at <?php echo date('g:i A', strtotime('1970-01-01 ' . ($pickupTime ?: '10:00'))); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Drop-off</p>
                        <p class="font-semibold text-gray-800">
                            <?php echo $dropoffDate ? date('l, F d', strtotime($dropoffDate)) : 'N/A'; ?>
                        </p>
                        <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($dropoffLocation ?: 'Location TBD'); ?> at <?php echo date('g:i A', strtotime('1970-01-01 ' . ($dropoffTime ?: '10:00'))); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Day(s)</p>
                        <p class="font-semibold text-gray-800"><?php echo $rentalDays; ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Rate</p>
                        <p class="font-semibold text-gray-800"><?php echo number_format($car['price_per_day'], 0); ?> PES / Day</p>
                    </div>
                    <?php if (!empty($driverInfo['name']) || !empty($driverInfo['email']) || !empty($driverInfo['phone'])): ?>
                        <div>
                            <p class="text-gray-600 mb-1">Driver</p>
                            <?php if (!empty($driverInfo['name'])): ?>
                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($driverInfo['name']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($driverInfo['email'])): ?>
                            <p class="text-sm text-gray-700 mt-1"><?php echo htmlspecialchars($driverInfo['email']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($driverInfo['phone'])): ?>
                            <p class="text-sm text-gray-700"><?php echo htmlspecialchars($driverInfo['phone']); ?></p>
                            <?php endif; ?>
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

                <!-- Car Details -->
                <div class="border-t border-gray-200 pt-4 text-sm">
                    <p class="text-gray-600 mb-1">Car Details</p>
                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($car['type']); ?></p>
                </div>
            </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div class="mt-8 flex space-x-4 no-print">
        <a href="bookings.php" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold">
            View All Bookings
        </a>
        <a href="dashboard.php" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-3 rounded-lg font-semibold">
            Back to Dashboard
        </a>
    </div>
</div>

<script>
function copyFlightSummary() {
    const summaryText = document.getElementById('flightSummaryContent').innerText;
    navigator.clipboard.writeText(summaryText).then(() => {
        alert('Flight summary copied to clipboard!');
    });
}

function copyHotelSummary() {
    const summaryText = document.getElementById('hotelSummaryContent').innerText;
    navigator.clipboard.writeText(summaryText).then(() => {
        alert('Hotel summary copied to clipboard!');
    });
}

function copyCarSummary() {
    const summaryText = document.getElementById('carSummaryContent').innerText;
    navigator.clipboard.writeText(summaryText).then(() => {
        alert('Car rental summary copied to clipboard!');
    });
}
</script>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>
