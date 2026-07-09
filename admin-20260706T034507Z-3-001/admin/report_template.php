<?php
/**
 * Student Report Template
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Template for generating student reports (used by student_reports.php)
 */

// This file is included by student_reports.php, so variables are already set
?>

<style>
    @media print {
        .no-print { display: none !important; }
    }
    .report-header { border-bottom: 2px solid #e5e7eb; padding-bottom: 1rem; margin-bottom: 2rem; }
    .stat-box { background: #f3f4f6; padding: 1rem; border-radius: 0.5rem; margin: 0.5rem 0; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #e5e7eb; }
    th { background: #f9fafb; font-weight: 600; }
</style>

<div class="report-header">
    <h1 class="text-3xl font-bold text-gray-800">Student Report</h1>
    <p class="text-gray-600">Generated on <?php echo date('F d, Y \a\t H:i:s'); ?></p>
</div>

<!-- Student Information -->
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-4">Student Information</h2>
    <div class="grid grid-cols-2 gap-4">
        <div class="stat-box">
            <strong>Name:</strong> <?php echo htmlspecialchars($student['name']); ?>
        </div>
        <div class="stat-box">
            <strong>School ID:</strong> <?php echo htmlspecialchars($student['school_id'] ?? 'N/A'); ?>
        </div>
        <div class="stat-box">
            <strong>Email:</strong> <?php echo htmlspecialchars($student['email'] ?? 'N/A'); ?>
        </div>
        <div class="stat-box">
            <strong>Status:</strong> 
            <span class="px-2 py-1 rounded <?php echo $student['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                <?php echo strtoupper($student['status']); ?>
            </span>
        </div>
        <div class="stat-box">
            <strong>Account Created:</strong> <?php echo date('F d, Y', strtotime($student['created_at'])); ?>
        </div>
        <div class="stat-box">
            <strong>Login Provider:</strong> <?php echo htmlspecialchars($student['login_provider'] ?? 'local'); ?>
        </div>
    </div>
</div>

<!-- Statistics Summary -->
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-4">Statistics Summary</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="stat-box text-center">
            <div class="text-2xl font-bold text-indigo-600"><?php echo $totalBookings; ?></div>
            <div class="text-sm text-gray-600">Total Bookings</div>
        </div>
        <div class="stat-box text-center">
            <div class="text-2xl font-bold text-green-600"><?php echo $completedBookings; ?></div>
            <div class="text-sm text-gray-600">Completed</div>
        </div>
        <div class="stat-box text-center">
            <div class="text-2xl font-bold text-purple-600"><?php echo $gradedBookings; ?></div>
            <div class="text-sm text-gray-600">Graded</div>
        </div>
        <div class="stat-box text-center">
            <div class="text-2xl font-bold text-blue-600"><?php echo number_format($averageGrade, 2); ?></div>
            <div class="text-sm text-gray-600">Average Grade</div>
        </div>
    </div>
</div>

<?php if ($reportType === 'full' || $reportType === 'bookings'): ?>
<!-- Bookings Details -->
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-4">Booking History</h2>
    <?php if (empty($bookings)): ?>
        <p class="text-gray-600">No bookings found for this student.</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Grade</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td>#<?php echo $booking['booking_item_id']; ?></td>
                            <td>
                                <span class="px-2 py-1 rounded bg-indigo-100 text-indigo-800 text-xs">
                                    <?php echo (($booking['booking_type'] ?? '') === 'flight' && !empty($booking['is_roundtrip'])) ? 'FLIGHT ROUNDTRIP' : strtoupper($booking['booking_type']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                            <td>
                                <span class="px-2 py-1 rounded text-xs <?php
                                    echo $booking['status'] === 'confirmed' ? 'bg-green-100 text-green-800' : 
                                        ($booking['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                                        ($booking['status'] === 'completed' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'));
                                ?>">
                                    <?php echo strtoupper($booking['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($booking['grade'])): ?>
                                    <span class="font-bold text-purple-600"><?php echo number_format($booking['grade'], 2); ?>%</span>
                                <?php else: ?>
                                    <span class="text-gray-400">Not Graded</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-sm">
                                <?php
                                $details = [];
                                if ($booking['flight_id']) $details[] = 'Flight';
                                if ($booking['hotel_id']) $details[] = 'Hotel';
                                if ($booking['car_id']) $details[] = 'Car';
                                echo implode(', ', $details);
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($reportType === 'full' || $reportType === 'grades'): ?>
<!-- Grades Breakdown -->
<?php if ($gradedBookings > 0): ?>
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-4">Grades Breakdown</h2>
    <div class="overflow-x-auto">
        <table>
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Grade</th>
                    <th>Graded By</th>
                    <th>Date Graded</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $gradedBookingsList = array_filter($bookings, function($b) { return !empty($b['grade']); });
                foreach ($gradedBookingsList as $booking): 
                    $grader = null;
                    if ($booking['graded_by']) {
                        require_once __DIR__ . '/../models/User.php';
                        $graderModel = new User();
                        $grader = $graderModel->readOne($booking['graded_by']);
                    }
                ?>
                    <tr>
                        <td>#<?php echo $booking['booking_item_id']; ?></td>
                        <td><?php echo (($booking['booking_type'] ?? '') === 'flight' && !empty($booking['is_roundtrip'])) ? 'FLIGHT ROUNDTRIP' : strtoupper($booking['booking_type']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                        <td class="font-bold text-purple-600"><?php echo number_format($booking['grade'], 2); ?>%</td>
                        <td><?php echo $grader ? htmlspecialchars($grader['name']) : 'N/A'; ?></td>
                        <td><?php echo date('M d, Y', strtotime($booking['updated_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>


<div class="mt-6 text-center text-sm text-gray-500 border-t border-gray-200 pt-4">
    <p>This report was generated by <?php echo htmlspecialchars($admin['name']); ?> on <?php echo date('F d, Y \a\t H:i:s'); ?></p>
    <p>BC-RESERVA – GDS Booking Simulator</p>
</div>
