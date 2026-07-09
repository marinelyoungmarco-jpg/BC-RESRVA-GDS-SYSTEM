<?php
/**
 * Student Bookings Management
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Allows students to view all their bookings with Tailwind CSS UI.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'My Bookings';

$studentBookingsError = '';

$booking_success = isset($_GET['booking_success']) && $_GET['booking_success'] == '1';
$bookings_count = isset($_GET['bookings']) ? (int)$_GET['bookings'] : 0;
$booking_cancelled = isset($_GET['cancelled']) && $_GET['cancelled'] == '1';

function parseLinkedBookingId($remarks, $pattern) {
    if (!is_string($remarks) || $remarks === '') {
        return null;
    }
    if (preg_match($pattern, $remarks, $matches)) {
        return isset($matches[1]) ? (int)$matches[1] : null;
    }
    return null;
}

try {
require_once __DIR__ . '/../includes/grade_helpers.php';
require_once __DIR__ . '/../includes/format_helpers.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/Car.php';

$bookingModel = new BookingItem();
$flightModel = new Flight();
$hotelModel = new Hotel();
$carModel = new Car();

// Filter options - convert empty strings to null for proper filtering
$type_filter_raw = isset($_GET['type']) ? trim((string)$_GET['type']) : '';
$type_filter = $type_filter_raw !== '' ? $type_filter_raw : null; // null = "All Types"
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Handle flight_hotel filter specially (it's a package with flight+hotel but no car)
if ($type_filter === 'flight_hotel') {
    // Get all bookings first
    $allBookings = $bookingModel->readAll($student_id, null, null);
    // Filter for packages that have flight_id and hotel_id but no car_id
    $allBookings = array_filter($allBookings, function($booking) {
        return $booking['booking_type'] === 'package' 
            && !empty($booking['flight_id']) 
            && !empty($booking['hotel_id']) 
            && empty($booking['car_id']);
    });
    $allBookings = array_values($allBookings);
} elseif ($type_filter === 'package') {
    // Full package: flight + hotel + car (DB still uses booking_type = package for F+H-only too)
    $allBookings = $bookingModel->readAll($student_id, null, 'package');
    $allBookings = array_values(array_filter($allBookings, static function ($booking) {
        return !empty($booking['flight_id']) && !empty($booking['hotel_id']) && !empty($booking['car_id']);
    }));
} else {
    // Get all bookings for student
    $allBookings = $bookingModel->readAll($student_id, null, $type_filter);
}

// Apply search filter if search query is provided - search by booking number, booking type or service details (starts with matching)
if (!empty($search_query)) {
    $searchLower = trim(strtolower($search_query));
    $searchNumeric = trim($search_query); // Keep original for numeric search
    if (!empty($searchLower)) {
        $filteredBookings = [];
        foreach ($allBookings as $booking) {
            $match = false;
            
            // Search by booking number (booking_item_id)
            if (is_numeric($searchNumeric) && (string)$booking['booking_item_id'] === $searchNumeric) {
                $match = true;
            }
            // Also check if booking number contains the search (for partial matches)
            elseif (is_numeric($searchNumeric) && strpos((string)$booking['booking_item_id'], $searchNumeric) !== false) {
                $match = true;
            }
            
            // Search by booking type
            if (!$match && mb_strpos(strtolower($booking['booking_type']), $searchLower) === 0) {
                $match = true;
            }
            
            // Search by flight details
            if (!$match && !empty($booking['flight_details'])) {
                $airline = strtolower($booking['flight_details']['airline'] ?? '');
                $origin = strtolower($booking['flight_details']['origin'] ?? '');
                $destination = strtolower($booking['flight_details']['destination'] ?? '');
                if (mb_strpos($airline, $searchLower) === 0 || 
                    mb_strpos($origin, $searchLower) === 0 || 
                    mb_strpos($destination, $searchLower) === 0) {
                    $match = true;
                }
            }
            
            // Search by hotel details
            if (!$match && !empty($booking['hotel_details'])) {
                $hotelName = strtolower($booking['hotel_details']['hotel_name'] ?? '');
                $location = strtolower($booking['hotel_details']['location'] ?? '');
                if (mb_strpos($hotelName, $searchLower) === 0 || 
                    mb_strpos($location, $searchLower) === 0) {
                    $match = true;
                }
            }
            
            // Search by car details
            if (!$match && !empty($booking['car_details'])) {
                $model = strtolower($booking['car_details']['model'] ?? '');
                $type = strtolower($booking['car_details']['type'] ?? '');
                if (mb_strpos($model, $searchLower) === 0 || 
                    mb_strpos($type, $searchLower) === 0) {
                    $match = true;
                }
            }
            
            if ($match) {
                $filteredBookings[] = $booking;
            }
        }
        $allBookings = $filteredBookings;
    }
}

// Get related service details for each booking and compute if cancellation is allowed (24hr policy)
foreach ($allBookings as &$booking) {
    $snapshot = [];
    if (!empty($booking['booking_snapshot']) && is_string($booking['booking_snapshot'])) {
        $decodedSnapshot = json_decode($booking['booking_snapshot'], true);
        if (is_array($decodedSnapshot)) {
            $snapshot = $decodedSnapshot;
        }
    }

    $booking['flight_details'] = null;
    $booking['return_flight_details'] = null;
    $booking['is_roundtrip'] = false;
    $booking['roundtrip_partner_id'] = null;
    if (!empty($booking['flight_id'])) {
        $booking['flight_details'] = $flightModel->readOne($booking['flight_id']);
    }
    // Package always includes flight: ensure flight_details is set (outbound is main flight_id; fallback from remarks)
    if (($booking['booking_type'] ?? '') === 'package' && empty($booking['flight_details'])) {
        if (!empty($booking['flight_id'])) {
            $booking['flight_details'] = $flightModel->readOne($booking['flight_id']);
        }
        if (empty($booking['flight_details']) && !empty($booking['remarks']) && preg_match('/Return\s+flight\s+ID:\s*(\d+)/i', $booking['remarks'], $m)) {
            $booking['flight_details'] = $flightModel->readOne((int)$m[1]);
        }
    }
    if (empty($booking['flight_details']) && !empty($snapshot['flight']) && is_array($snapshot['flight'])) {
        $booking['flight_details'] = $snapshot['flight'];
    }
    if ($booking['hotel_id']) {
        $booking['hotel_details'] = $hotelModel->readOne($booking['hotel_id']);
    }
    if (empty($booking['hotel_details']) && !empty($snapshot['hotel']) && is_array($snapshot['hotel'])) {
        $booking['hotel_details'] = $snapshot['hotel'];
    }
    if ($booking['car_id']) {
        $booking['car_details'] = $carModel->readOne($booking['car_id']);
    }
    if (empty($booking['car_details']) && !empty($snapshot['car']) && is_array($snapshot['car'])) {
        $booking['car_details'] = $snapshot['car'];
    }
    // Cancellation allowed only within 24 hours of booking - after 24 hrs cannot cancel
    $bookingTime = strtotime($booking['booking_date']);
    $booking['can_cancel'] = ($booking['status'] === 'confirmed' || $booking['status'] === 'pending') &&
        (time() <= ($bookingTime + 86400));

    if (($booking['booking_type'] ?? '') === 'flight') {
        $returnId = parseLinkedBookingId($booking['remarks'] ?? '', '/Return booking ID:\s*(\d+)/i');
        $outboundId = parseLinkedBookingId($booking['remarks'] ?? '', '/Outbound booking ID:\s*(\d+)/i');
        if ($returnId) {
            $booking['is_roundtrip'] = true;
            $booking['roundtrip_partner_id'] = $returnId;
        } elseif ($outboundId) {
            $booking['is_roundtrip'] = true;
            $booking['roundtrip_partner_id'] = $outboundId;
        }

        // Attach return leg details for outbound/main booking card display.
        if ($returnId) {
            $linked = $bookingModel->getFullBookingDetails($returnId, $student_id);
            if (!empty($linked['flight'])) {
                $booking['return_flight_details'] = $linked['flight'];
            } elseif (!empty($linked['flight_id'])) {
                $booking['return_flight_details'] = $flightModel->readOne($linked['flight_id']);
            }
        }
    }
}
unset($booking);

// Deduplicate roundtrip flight rows in list view:
// keep outbound/main booking and hide linked return booking when both are present.
$bookingsById = [];
foreach ($allBookings as $row) {
    $bookingsById[(int)$row['booking_item_id']] = true;
}

$dedupedBookings = [];
foreach ($allBookings as $booking) {
    $outboundId = parseLinkedBookingId($booking['remarks'] ?? '', '/Outbound booking ID:\s*(\d+)/i');
    if (($booking['booking_type'] ?? '') === 'flight' && $outboundId && isset($bookingsById[$outboundId])) {
        continue; // Skip return leg duplicate when outbound is already visible
    }
    $dedupedBookings[] = $booking;
}
$allBookings = $dedupedBookings;

} catch (Throwable $e) {
    error_log('student/bookings.php: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $studentBookingsError = 'Bookings could not be loaded. Please try again or contact support.';
    $allBookings = [];
}

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="mb-8 flex justify-between items-center">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">My Bookings</h1>
        <p class="text-gray-600">View and manage your travel bookings</p>
    </div>
    <a href="dashboard.php" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg transition">
        ← Back to Dashboard
    </a>
</div>

<?php if ($studentBookingsError !== ''): ?>
<div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm" role="alert"><?php echo htmlspecialchars($studentBookingsError); ?></div>
<?php endif; ?>

<?php if ($booking_success): ?>
    <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
        <p class="text-green-800 font-semibold">
            ✅ Booking confirmed successfully! 
            <?php if ($bookings_count > 1): ?>
                <?php echo $bookings_count; ?> bookings have been created.
            <?php else: ?>
                Your booking has been created.
            <?php endif; ?>
        </p>
    </div>
<?php endif; ?>

<?php if ($booking_cancelled): ?>
    <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
        <p class="text-red-800 font-semibold">
            ✅ Booking #<?php echo isset($_GET['booking_id']) ? htmlspecialchars($_GET['booking_id']) : ''; ?> has been cancelled successfully.
        </p>
    </div>
<?php endif; ?>

<!-- Filters -->
<div class="bg-white rounded-lg shadow-md p-4 mb-6">
    <form method="GET" class="space-y-4">
        <!-- Filter Options -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                <input type="text" 
                       name="search" 
                       value="<?php echo htmlspecialchars($search_query); ?>" 
                       placeholder="Search by booking number, type, or service details..." 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Filter by Type</label>
                <select name="type" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Types</option>
                    <option value="flight" <?php echo $type_filter === 'flight' ? 'selected' : ''; ?>>Flight</option>
                    <option value="hotel" <?php echo $type_filter === 'hotel' ? 'selected' : ''; ?>>Hotel</option>
                    <option value="car" <?php echo $type_filter === 'car' ? 'selected' : ''; ?>>Car</option>
                    <option value="flight_hotel" <?php echo $type_filter === 'flight_hotel' ? 'selected' : ''; ?>>Flight + Hotel</option>
                    <option value="package" <?php echo $type_filter === 'package' ? 'selected' : ''; ?>>Package (flight + hotel + car)</option>
                </select>
            </div>
            <div class="flex items-end space-x-2">
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md">
                    Search
                </button>
                <a href="bookings.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                    Clear
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Search Results Info -->
<?php if (!empty($search_query) || $type_filter): ?>
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
        <p class="text-blue-800">
            <?php if (!empty($search_query)): ?>
                <span class="font-semibold">Search results for:</span> "<?php echo htmlspecialchars($search_query); ?>"
            <?php endif; ?>
            <?php if ($type_filter): ?>
                <?php if (!empty($search_query)): ?> | <?php endif; ?>
                <span class="font-semibold">Type:</span> <?php echo $type_filter === 'flight_hotel' ? 'Flight + Hotel' : ($type_filter === 'package' ? 'Package (flight + hotel + car)' : ucfirst(str_replace('_', ' ', (string)$type_filter))); ?>
            <?php endif; ?>
            <span class="text-blue-600">(<?php echo count($allBookings); ?> booking<?php echo count($allBookings) !== 1 ? 's' : ''; ?> found)</span>
            <a href="bookings.php" class="ml-2 text-blue-600 hover:text-blue-800 underline">Clear all filters</a>
        </p>
    </div>
<?php endif; ?>

<!-- Bookings List -->
<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <?php if (empty($allBookings)): ?>
        <div class="p-8 text-center text-gray-500">
            <p>No bookings found.</p>
        </div>
    <?php else: ?>
        <div class="divide-y divide-gray-200">
            <?php foreach ($allBookings as $booking): ?>
                <div class="p-6 hover:bg-gray-50">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <div class="flex items-center space-x-3 mb-2">
                                <span class="px-3 py-1 text-sm rounded-full bg-indigo-100 text-indigo-800 font-medium">
                                    Booking #<?php echo $booking['booking_item_id']; ?>
                                </span>
                                <span class="px-3 py-1 text-sm rounded-full bg-blue-100 text-blue-800">
                                    <?php echo htmlspecialchars(bc_reserva_booking_type_display_label($booking)); ?>
                                </span>
                                <span class="px-3 py-1 text-sm rounded-full <?php 
                                    echo $booking['status'] === 'confirmed' ? 'bg-green-100 text-green-800' : 
                                        ($booking['status'] === 'cancelled' ? 'bg-red-100 text-red-800' :
                                        ($booking['status'] === 'graded' ? 'bg-purple-100 text-purple-800' : 'bg-yellow-100 text-yellow-800')); 
                                ?>">
                                    <?php echo ucfirst($booking['status']); ?>
                                </span>
                            </div>
                            <p class="text-sm text-gray-600">
                                Booking Date: <?php echo date('F d, Y H:i', strtotime($booking['booking_date'])); ?>
                            </p>
                        </div>
                        <div class="flex space-x-2">
                            <a href="view_booking.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                               class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm">
                                View Details
                            </a>
                            <?php if ($booking['status'] === 'confirmed' || $booking['status'] === 'completed' || $booking['status'] === 'graded'): ?>
                                <?php if ($booking['booking_type'] === 'flight'): ?>
                                    <a href="ticket.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                                       class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                                        View Ticket
                                    </a>
                                <?php elseif ($booking['booking_type'] === 'hotel'): ?>
                                    <a href="hotel_voucher.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                                       class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                                        View Voucher
                                    </a>
                                <?php elseif ($booking['booking_type'] === 'car'): ?>
                                    <a href="car_rental_confirmation.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                                       class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                                        View Confirmation
                                    </a>
                                <?php elseif ($booking['booking_type'] === 'package'): ?>
                                    <a href="package_confirmation.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                                       class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                                        View All Tickets (Merged)
                                    </a>
                                    <?php if (!empty($booking['flight_details'])): ?>
                                    <a href="ticket.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                                       class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                                        View Ticket
                                    </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($booking['can_cancel'] ?? false): ?>
                                <a href="cancel_booking.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                                   class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm">
                                    Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Service Details -->
                    <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <?php if ((isset($booking['booking_type']) && $booking['booking_type'] === 'flight') || !empty($booking['flight_id']) || !empty($booking['flight_details'])): ?>
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <p class="font-semibold text-blue-900">✈️ Flight</p>
                                <?php if (!empty($booking['flight_details'])): ?>
                                <?php if (!empty($booking['is_roundtrip']) && !empty($booking['return_flight_details'])): ?>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                                    <div>
                                        <p class="text-xs font-semibold text-blue-800 uppercase">Outbound</p>
                                        <p class="text-sm text-blue-700"><?php echo htmlspecialchars($booking['flight_details']['airline']); ?></p>
                                        <p class="text-sm text-blue-700">
                                            <?php echo htmlspecialchars($booking['flight_details']['origin']); ?> →
                                            <?php echo htmlspecialchars($booking['flight_details']['destination']); ?>
                                        </p>
                                        <p class="text-xs text-blue-600 mt-1">
                                            <?php echo date('M d, Y H:i', strtotime($booking['flight_details']['departure_date'])); ?>
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold text-blue-800 uppercase">Return</p>
                                        <p class="text-sm text-blue-700"><?php echo htmlspecialchars($booking['return_flight_details']['airline']); ?></p>
                                        <p class="text-sm text-blue-700">
                                            <?php echo htmlspecialchars($booking['return_flight_details']['origin']); ?> →
                                            <?php echo htmlspecialchars($booking['return_flight_details']['destination']); ?>
                                        </p>
                                        <p class="text-xs text-blue-600 mt-1">
                                            <?php echo date('M d, Y H:i', strtotime($booking['return_flight_details']['departure_date'])); ?>
                                        </p>
                                    </div>
                                </div>
                                <?php else: ?>
                                <p class="text-sm text-blue-700"><?php echo htmlspecialchars($booking['flight_details']['airline']); ?></p>
                                <p class="text-sm text-blue-700">
                                    <?php echo htmlspecialchars($booking['flight_details']['origin']); ?> →
                                    <?php echo htmlspecialchars($booking['flight_details']['destination']); ?>
                                </p>
                                <p class="text-xs text-blue-600 mt-1">
                                    <?php echo date('M d, Y H:i', strtotime($booking['flight_details']['departure_date'])); ?>
                                </p>
                                <?php endif; ?>
                                <?php else: ?>
                                <p class="text-sm text-blue-700">Flight booking – details unavailable.</p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($booking['hotel_details'])): 
                            $hotelDate = null;
                            if (!empty($booking['remarks']) && preg_match('/Check-in:\s*(\d{4}-\d{2}-\d{2})/', $booking['remarks'], $m)) {
                                $hotelDate = $m[1];
                            } elseif (!empty($booking['remarks']) && preg_match('/Hotel:\s*[^(]+\(([^,]+)\s+to\s+/', $booking['remarks'], $m) && preg_match('/(\d{4}-\d{2}-\d{2})/', trim($m[1]), $d)) {
                                $hotelDate = $d[1];
                            }
                        ?>
                            <div class="bg-green-50 p-4 rounded-lg">
                                <p class="font-semibold text-green-900">🏨 Hotel</p>
                                <p class="text-sm text-green-700"><?php echo htmlspecialchars($booking['hotel_details']['hotel_name']); ?></p>
                                <p class="text-sm text-green-700"><?php echo htmlspecialchars($booking['hotel_details']['location']); ?></p>
                                <?php if ($hotelDate): ?>
                                <p class="text-xs text-green-600 mt-1">
                                    <?php echo date('M d, Y', strtotime($hotelDate)); ?>
                                </p>
                                <?php else: ?>
                                <p class="text-xs text-green-600 mt-1">
                                    <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                </p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($booking['car_details'])): 
                            $carDate = null;
                            if (!empty($booking['remarks']) && preg_match('/Pickup:\s*(\d{4}-\d{2}-\d{2})\s+([\d:]+)/', $booking['remarks'], $m)) {
                                $carDate = $m[1] . ' ' . $m[2];
                            } elseif (!empty($booking['remarks']) && preg_match('/Car:\s*[^(]+\((\d{4}-\d{2}-\d{2})\s+([\d:]+)/', $booking['remarks'], $m)) {
                                $carDate = $m[1] . ' ' . $m[2];
                            }
                        ?>
                            <div class="bg-purple-50 p-4 rounded-lg">
                                <p class="font-semibold text-purple-900">🚗 Car Rental</p>
                                <p class="text-sm text-purple-700"><?php echo htmlspecialchars($booking['car_details']['model']); ?></p>
                                <p class="text-sm text-purple-700"><?php echo htmlspecialchars($booking['car_details']['type']); ?></p>
                                <?php if ($carDate): ?>
                                <p class="text-xs text-purple-600 mt-1">
                                    <?php echo date('M d, Y H:i', strtotime($carDate)); ?>
                                </p>
                                <?php else: ?>
                                <p class="text-xs text-purple-600 mt-1">
                                    <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                </p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($booking['grade'] !== null): ?>
                        <div class="mt-4 bg-yellow-50 p-4 rounded-lg border-l-4 border-yellow-500">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-semibold text-yellow-900">
                                        Rating: <span class="text-2xl"><?php echo formatGradeLabel($booking['grade']); ?></span>
                                    </p>
                                    <p class="text-sm text-yellow-700 mt-1">
                                        Graded Booking Type: <span class="font-semibold"><?php echo htmlspecialchars(bc_reserva_booking_type_display_label($booking)); ?></span>
                                    </p>
                                    <?php if (!empty($booking['remarks'])): ?>
                                        <p class="text-sm text-yellow-700 mt-2"><?php echo htmlspecialchars($booking['remarks']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="ml-4">
                                    <?php if ($booking['booking_type'] === 'flight'): ?>
                                        <a href="ticket.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                                           class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                                            View Graded Ticket
                                        </a>
                                    <?php elseif ($booking['booking_type'] === 'hotel'): ?>
                                        <a href="hotel_voucher.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                                           class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                                            View Graded Voucher
                                        </a>
                                    <?php elseif ($booking['booking_type'] === 'car'): ?>
                                        <a href="car_rental_confirmation.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                                           class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                                            View Graded Confirmation
                                        </a>
                                    <?php elseif ($booking['booking_type'] === 'package'): ?>
                                        <a href="package_confirmation.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                                           class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                                            View Graded Package
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

