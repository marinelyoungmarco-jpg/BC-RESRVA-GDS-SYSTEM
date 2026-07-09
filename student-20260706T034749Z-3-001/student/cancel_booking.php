<?php
/**
 * Cancel Booking Confirmation
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Displays cancellation confirmation page before processing cancellation.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Cancel Booking';

require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Flight.php';
require_once __DIR__ . '/../models/Hotel.php';
require_once __DIR__ . '/../models/Car.php';

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if (!$booking_id) {
    header('Location: bookings.php?error=Invalid booking ID');
    exit();
}

$bookingModel = new BookingItem();
$flightModel = new Flight();
$hotelModel = new Hotel();
$carModel = new Car();

// Get booking details
$booking = $bookingModel->readOne($booking_id);

if (!$booking || $booking['student_id'] != $student_id) {
    header('Location: bookings.php?error=Booking not found or access denied');
    exit();
}

// Load related service details
$flight = null;
$hotel = null;
$car = null;

if (!empty($booking['flight_id'])) {
    $flight = $flightModel->readOne($booking['flight_id']);
}

if (!empty($booking['hotel_id'])) {
    $hotel = $hotelModel->readOne($booking['hotel_id']);
}

if (!empty($booking['car_id'])) {
    $car = $carModel->readOne($booking['car_id']);
}

// Check if booking can be cancelled
if ($booking['status'] !== 'confirmed' && $booking['status'] !== 'pending') {
    header('Location: view_booking.php?booking_id=' . $booking_id . '&error=Cannot cancel this booking');
    exit();
}

// Cancellation allowed only within 24 hours of booking - after 24 hrs cannot cancel
$bookingTime = strtotime($booking['booking_date']);
if (time() > ($bookingTime + 86400)) {
    header('Location: view_booking.php?booking_id=' . $booking_id . '&error=Cancellation is only allowed within 24 hours of booking');
    exit();
}

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="max-w-4xl mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800">Cancel Booking</h1>
        <p class="text-gray-600">Please confirm your cancellation</p>
    </div>

    <!-- Warning Message -->
    <div class="bg-red-50 border-2 border-red-200 rounded-lg p-6 mb-6">
        <div class="flex items-start space-x-3">
            <span class="text-3xl">⚠️</span>
            <div>
                <h2 class="text-xl font-bold text-red-900 mb-2">Are you sure you want to cancel this booking?</h2>
                <p class="text-red-800">This action cannot be undone. Once cancelled, you will not be able to use this booking.</p>
            </div>
        </div>
    </div>

    <!-- Booking Details -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Booking Information</h2>
        
        <div class="space-y-4">
            <div class="flex items-center space-x-3">
                <span class="px-3 py-1 text-sm rounded-full bg-indigo-100 text-indigo-800 font-medium">
                    Booking #<?php echo $booking['booking_item_id']; ?>
                </span>
                <span class="px-3 py-1 text-sm rounded-full bg-blue-100 text-blue-800">
                    <?php echo strtoupper($booking['booking_type']); ?>
                </span>
                <span class="px-3 py-1 text-sm rounded-full bg-green-100 text-green-800">
                    <?php echo ucfirst($booking['status']); ?>
                </span>
            </div>

            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-gray-600">Booking Date</p>
                    <p class="font-semibold text-gray-800"><?php echo date('F d, Y H:i', strtotime($booking['booking_date'])); ?></p>
                </div>
                <div>
                    <p class="text-gray-600">Created At</p>
                    <p class="font-semibold text-gray-800"><?php echo date('F d, Y H:i', strtotime($booking['created_at'])); ?></p>
                </div>
            </div>

            <?php if ($flight): ?>
                <div class="border-t border-gray-200 pt-4">
                    <p class="font-semibold text-gray-800 mb-2">✈️ Flight</p>
                    <p class="text-sm text-gray-600">
                        <?php echo htmlspecialchars($flight['airline']); ?> - 
                        <?php echo htmlspecialchars($flight['origin']); ?> → <?php echo htmlspecialchars($flight['destination']); ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php if ($hotel): ?>
                <div class="border-t border-gray-200 pt-4">
                    <p class="font-semibold text-gray-800 mb-2">🏨 Hotel</p>
                    <p class="text-sm text-gray-600">
                        <?php echo htmlspecialchars($hotel['hotel_name']); ?> - <?php echo htmlspecialchars($hotel['location']); ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php if ($car): ?>
                <div class="border-t border-gray-200 pt-4">
                    <p class="font-semibold text-gray-800 mb-2">🚗 Car Rental</p>
                    <p class="text-sm text-gray-600">
                        <?php echo htmlspecialchars($car['model']); ?> - <?php echo htmlspecialchars($car['type']); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cancellation Form -->
    <form method="POST" action="confirm_cancellation.php" class="bg-white rounded-lg shadow-md p-6" autocomplete="off">
        <input type="hidden" name="booking_id" value="<?php echo $booking['booking_item_id']; ?>">
        
        <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-2">Cancellation Reason (Optional)</label>
            <textarea name="cancellation_reason" 
                      rows="4" 
                      placeholder="Please let us know why you're cancelling this booking..."
                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-red-500"></textarea>
        </div>

        <div class="flex space-x-4">
            <button type="submit" 
                    class="flex-1 bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg font-semibold">
                Yes, Cancel Booking
            </button>
            <a href="view_booking.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
               class="flex-1 bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-3 rounded-lg font-semibold text-center">
                No, Keep Booking
            </a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>

