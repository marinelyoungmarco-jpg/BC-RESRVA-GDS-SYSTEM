<?php
/**
 * Student Dashboard
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Main dashboard for students with Tailwind CSS UI.
 * Layout matches admin dashboard (sidebar + main content).
 */

require_once __DIR__ . '/auth_middleware.php';
$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Student Dashboard';

$allBookings = [];
$studentGrades = [];
$notifications = [];
$averageGrade = null;
$studentDashboardError = '';

try {
    require_once __DIR__ . '/../models/BookingItem.php';
    require_once __DIR__ . '/../models/Notification.php';
    require_once __DIR__ . '/../models/User.php';

    $bookingItemModel = new BookingItem();
    $notificationModel = new Notification();
    $userModel = new User();

    $allBookings = $bookingItemModel->readAll($student_id, null, null);
    $studentGrades = $bookingItemModel->getStudentGrades($student_id);
    $notifications = $notificationModel->getStudentNotifications($student_id, 5);
    $averageGrade = $bookingItemModel->getStudentAverageGrade($student_id);
} catch (Throwable $e) {
    error_log('student/dashboard.php: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $studentDashboardError = 'Dashboard data could not be loaded. Please try again or contact support.';
}

function parseLinkedBookingId($remarks, $pattern) {
    if (!is_string($remarks) || $remarks === '') {
        return null;
    }
    if (preg_match($pattern, $remarks, $matches)) {
        return isset($matches[1]) ? (int)$matches[1] : null;
    }
    return null;
}

// Deduplicate roundtrip flight grades in dashboard preview.
$gradeIds = [];
foreach ($studentGrades as $gradeRow) {
    $gradeIds[(int)$gradeRow['booking_item_id']] = true;
}

$dedupedGrades = [];
foreach ($studentGrades as $gradeRow) {
    $gradeRow['is_roundtrip'] = false;
    if (($gradeRow['booking_type'] ?? '') === 'flight') {
        $returnId = parseLinkedBookingId($gradeRow['remarks'] ?? '', '/Return booking ID:\s*(\d+)/i');
        $outboundId = parseLinkedBookingId($gradeRow['remarks'] ?? '', '/Outbound booking ID:\s*(\d+)/i');
        if ($returnId || $outboundId) {
            $gradeRow['is_roundtrip'] = true;
        }
        if ($outboundId && isset($gradeIds[$outboundId])) {
            continue;
        }
    }
    $dedupedGrades[] = $gradeRow;
}
$studentGrades = $dedupedGrades;

// Deduplicate roundtrip flight rows for total bookings (count one roundtrip as one booking).
$bookingIds = [];
foreach ($allBookings as $bookingRow) {
    $bookingIds[(int)$bookingRow['booking_item_id']] = true;
}

$dedupedBookings = [];
foreach ($allBookings as $bookingRow) {
    $outboundId = parseLinkedBookingId($bookingRow['remarks'] ?? '', '/Outbound booking ID:\s*(\d+)/i');
    if (($bookingRow['booking_type'] ?? '') === 'flight' && $outboundId && isset($bookingIds[$outboundId])) {
        continue; // Skip return leg duplicate when outbound exists in the same list
    }
    $dedupedBookings[] = $bookingRow;
}

$totalBookings = count($dedupedBookings);
$gradedCount = count($studentGrades);

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Student Dashboard</h1>
    <p class="text-gray-600">Welcome back, <?php echo htmlspecialchars($student['name']); ?></p>
    <?php if ($studentDashboardError !== ''): ?>
        <div class="mt-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm" role="alert"><?php echo htmlspecialchars($studentDashboardError); ?></div>
    <?php endif; ?>
</div>

<!-- Statistics Grid (same style as admin) -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Total Bookings</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo $totalBookings; ?></p>
            </div>
            <div class="bg-blue-100 rounded-full p-3">
                <span class="text-2xl">📋</span>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Average Grade</p>
                <p class="text-3xl font-bold text-gray-800">
                    <?php
                    if ($averageGrade === null) {
                        echo 'N/A';
                    } else {
                        $avg = round((float)$averageGrade, 2);
                        // Show 100.00 when average is 99.99+ (float/DB precision)
                        echo number_format($avg >= 99.99 ? 100.00 : $avg, 2);
                    }
                    ?>
                </p>
            </div>
            <div class="bg-purple-100 rounded-full p-3">
                <span class="text-2xl">📊</span>
            </div>
        </div>
        <div class="mt-4 text-sm text-gray-600">
            <span><?php echo $gradedCount; ?> graded</span>
        </div>
    </div>
</div>

<!-- Quick Access Cards (same style as admin) -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
    <a href="flights.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-blue-100 rounded-lg p-4">
                <span class="text-3xl">✈️</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Flights</h3>
                <p class="text-gray-600 text-sm">Search and book flights</p>
            </div>
        </div>
    </a>
    <a href="hotels.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-green-100 rounded-lg p-4">
                <span class="text-3xl">🏨</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Hotels</h3>
                <p class="text-gray-600 text-sm">Search and book hotels</p>
            </div>
        </div>
    </a>
    <a href="cars.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-purple-100 rounded-lg p-4">
                <span class="text-3xl">🚗</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Car Rentals</h3>
                <p class="text-gray-600 text-sm">Rent cars for your trip</p>
            </div>
        </div>
    </a>
    <a href="flight_hotel_package.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-indigo-100 rounded-lg p-4">
                <span class="text-3xl">🏖️</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Flight+Hotel</h3>
                <p class="text-gray-600 text-sm">Bundle flight and hotel</p>
            </div>
        </div>
    </a>
    <a href="package.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-orange-100 rounded-lg p-4">
                <span class="text-3xl">📦</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Package</h3>
                <p class="text-gray-600 text-sm">Book full travel packages</p>
            </div>
        </div>
    </a>
    <a href="bookings.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-teal-100 rounded-lg p-4">
                <span class="text-3xl">📋</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">My Bookings</h3>
                <p class="text-gray-600 text-sm">View all your bookings</p>
            </div>
        </div>
    </a>
</div>

<!-- Content Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- My Grades -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">My Grades</h2>
        <?php if (empty($studentGrades)): ?>
            <p class="text-gray-500">No grades available yet.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach (array_slice($studentGrades, 0, 5) as $grade): ?>
                    <div class="border border-gray-200 rounded-lg p-4">
                        <div class="flex justify-between items-center">
                            <div>
                                <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800 font-medium">
                                    <?php echo (($grade['booking_type'] ?? '') === 'flight' && !empty($grade['is_roundtrip'])) ? 'FLIGHT ROUNDTRIP' : strtoupper($grade['booking_type']); ?>
                                </span>
                                <p class="mt-2 text-sm text-gray-600">
                                    <?php echo date('M d, Y', strtotime($grade['booking_date'])); ?>
                                </p>
                            </div>
                            <span class="text-2xl font-bold text-indigo-600">
                                <?php echo number_format((float)$grade['grade'], 2); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="mt-4">
            <a href="grades.php" class="text-indigo-600 hover:text-indigo-900 font-medium">View All Grades →</a>
        </div>
    </div>

    <!-- Notifications -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4">Notifications</h2>
        <?php if (empty($notifications)): ?>
            <p class="text-gray-500">No notifications.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($notifications as $notification): ?>
                    <div class="border-l-4 border-indigo-500 bg-gray-50 p-4 rounded">
                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($notification['type']); ?></p>
                        <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($notification['content']); ?></p>
                        <p class="text-xs text-gray-500 mt-2">
                            <?php echo date('M d, Y H:i', strtotime($notification['sent_date'])); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>
