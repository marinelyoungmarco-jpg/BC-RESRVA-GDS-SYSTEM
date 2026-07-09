<?php
/**
 * Student Reports Generation
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Admin page to generate comprehensive reports for students.
 */

require_once __DIR__ . '/auth_middleware.php';

$admin = requireAdminAccess();
$pageTitle = 'Student Reports';

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/BookingItem.php';

$userModel = new User();
$bookingModel = new BookingItem();

function parseLinkedBookingId($remarks, $pattern) {
    if (!is_string($remarks) || $remarks === '') {
        return null;
    }
    if (preg_match($pattern, $remarks, $matches)) {
        return isset($matches[1]) ? (int)$matches[1] : null;
    }
    return null;
}

// Get all students
$students = $userModel->readAll('student');

// Handle report generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_report'])) {
    $studentId = isset($_POST['student_id']) ? (int)$_POST['student_id'] : 0;
    $reportType = isset($_POST['report_type']) ? $_POST['report_type'] : 'full';

    if ($studentId > 0) {
        $student = $userModel->readOne($studentId);
        
        if ($student && $student['role'] === 'student') {
            // Get student data
            $bookings = $bookingModel->readAll($studentId);

            // Treat roundtrip flights as a single logical booking in reports.
            $bookingIds = [];
            foreach ($bookings as $bookingRow) {
                $bookingIds[(int)$bookingRow['booking_item_id']] = true;
            }

            $dedupedBookings = [];
            foreach ($bookings as $bookingRow) {
                $bookingRow['is_roundtrip'] = false;
                if (($bookingRow['booking_type'] ?? '') === 'flight') {
                    $returnId = parseLinkedBookingId($bookingRow['remarks'] ?? '', '/Return booking ID:\s*(\d+)/i');
                    $outboundId = parseLinkedBookingId($bookingRow['remarks'] ?? '', '/Outbound booking ID:\s*(\d+)/i');
                    if ($returnId || $outboundId) {
                        $bookingRow['is_roundtrip'] = true;
                    }
                    if ($outboundId && isset($bookingIds[$outboundId])) {
                        continue; // hide linked return-leg duplicate
                    }
                }
                $dedupedBookings[] = $bookingRow;
            }
            $bookings = $dedupedBookings;
            
            // Calculate statistics
            $totalBookings = count($bookings);
            $completedBookings = count(array_filter($bookings, function($b) { return $b['status'] === 'completed'; }));
            $gradedBookings = count(array_filter($bookings, function($b) { return !empty($b['grade']); }));
            $averageGrade = 0;
            if ($gradedBookings > 0) {
                $grades = array_filter(array_column($bookings, 'grade'));
                $averageGrade = array_sum($grades) / count($grades);
            }

            $showReport = true;
            $reportType = $_POST['report_type'];
        }
    }
}

require_once __DIR__ . '/includes/admin_header.php';
?>

<?php if (!isset($showReport)): ?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Student Reports</h1>
    <p class="text-gray-600">Generate comprehensive reports for students</p>
</div>
<?php endif; ?>

<?php if (!isset($showReport)): ?>
<!-- Report Generation Form -->
<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h2 class="text-xl font-bold text-gray-800 mb-4">Generate Report</h2>
    <form method="POST" action="" class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Select Student</label>
            <select name="student_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                <option value="">-- Select a student --</option>
                <?php foreach ($students as $student): ?>
                    <option value="<?php echo $student['user_id']; ?>">
                        <?php echo htmlspecialchars($student['name'] . ' (' . ($student['school_id'] ?? $student['email']) . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Report Type</label>
            <select name="report_type" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                <option value="full">Full Report (All Information)</option>
                <option value="bookings">Bookings Only</option>
                <option value="grades">Grades Only</option>
            </select>
        </div>
        
        <button type="submit" name="generate_report" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-semibold">
            Generate Report
        </button>
    </form>
</div>

<!-- Quick Statistics -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Total Students</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo count($students); ?></p>
            </div>
            <div class="bg-blue-100 rounded-full p-3">
                <span class="text-2xl">👥</span>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Active Students</p>
                <p class="text-3xl font-bold text-gray-800">
                    <?php echo count(array_filter($students, function($s) { return $s['status'] === 'active'; })); ?>
                </p>
            </div>
            <div class="bg-green-100 rounded-full p-3">
                <span class="text-2xl">✓</span>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Total Bookings</p>
                <p class="text-3xl font-bold text-gray-800">
                    <?php 
                    $allBookings = $bookingModel->readAll();
                    echo count($allBookings); 
                    ?>
                </p>
            </div>
            <div class="bg-purple-100 rounded-full p-3">
                <span class="text-2xl">📋</span>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<style>
    @media print {
        @page { margin: 12mm; }
        html, body {
            height: auto !important;
            overflow: visible !important;
            background: #fff !important;
        }
        body > div.flex {
            height: auto !important;
            min-height: 0 !important;
            overflow: visible !important;
        }
        main.admin-main {
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
            padding: 0 !important;
        }
        .student-report-print-shell {
            background: transparent !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            padding: 0 !important;
        }
        .student-report-print-area .overflow-x-auto {
            overflow: visible !important;
        }
        .student-report-print-area table {
            page-break-inside: auto;
        }
        .student-report-print-area tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .stat-box, th {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
<!-- Display Report -->
<div class="bg-white rounded-lg shadow-md p-6 student-report-print-shell">
    <div class="no-print flex flex-wrap justify-end items-center gap-3 mb-6">
        <button type="button"
                class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm"
                onclick="window.print()">
            Print report
        </button>
        <a href="student_reports.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">← Back to Report Generator</a>
    </div>

    <div class="student-report-print-area">
        <?php include __DIR__ . '/../admin/report_template.php'; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
