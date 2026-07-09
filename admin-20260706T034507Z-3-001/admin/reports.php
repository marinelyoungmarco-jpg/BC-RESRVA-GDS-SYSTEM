<?php
/**
 * Admin Reports
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Comprehensive reporting system for administrators.
 * 
 * ACCESS CONTROL: Admin only
 * REPORT TYPES:
 * 1. Booking Summary Report
 * 2. Date-Based Booking Report
 * 3. Cancellation Report
 * 4. Notification Report
 * 
 * EXPORT: PDF and Excel
 */

require_once __DIR__ . '/auth_middleware.php';

// Enforce admin access
$admin = requireAdminAccess();

require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../lib/LogHelper.php';

$pageTitle = 'Reports';
$bookingModel = new BookingItem();
$notificationModel = new Notification();

// Log admin action (viewing reports)
if (!empty($_GET['report_type'])) {
    LogHelper::logAdminAction('view_report', 'Viewed ' . $_GET['report_type'] . ' report', $admin['user_id'], [
        'report_type' => $_GET['report_type'],
        'date_filter' => $_GET['date_filter'] ?? 'all'
    ]);
}

// Get report parameters
$reportType = isset($_GET['report_type']) ? $_GET['report_type'] : 'booking_summary'; // Default to Booking Summary Report
$dateFilter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'all';
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$bookingStatus = isset($_GET['booking_status']) ? $_GET['booking_status'] : '';
$packageType = isset($_GET['package_type']) ? $_GET['package_type'] : '';
$exportFormat = isset($_GET['export']) ? $_GET['export'] : '';

// Sanitize inputs (FILTER_SANITIZE_STRING deprecated in PHP 8.1)
$dateFrom = is_string($dateFrom) ? preg_replace('/[^\d\-]/', '', $dateFrom) : '';
$dateTo = is_string($dateTo) ? preg_replace('/[^\d\-]/', '', $dateTo) : '';

// Calculate date range based on filter
$startDate = null;
$endDate = null;

if ($dateFilter === 'today') {
    $startDate = date('Y-m-d 00:00:00');
    $endDate = date('Y-m-d 23:59:59');
} elseif ($dateFilter === 'week') {
    $startDate = date('Y-m-d 00:00:00', strtotime('monday this week'));
    $endDate = date('Y-m-d 23:59:59', strtotime('sunday this week'));
} elseif ($dateFilter === 'month') {
    $startDate = date('Y-m-01 00:00:00');
    $endDate = date('Y-m-t 23:59:59');
} elseif ($dateFilter === 'year') {
    $startDate = date('Y-01-01 00:00:00');
    $endDate = date('Y-12-31 23:59:59');
} elseif ($dateFilter === 'custom' && !empty($dateFrom) && !empty($dateTo)) {
    $startDate = date('Y-m-d 00:00:00', strtotime($dateFrom));
    $endDate = date('Y-m-d 23:59:59', strtotime($dateTo));
}

// Generate report data (always generate if reportType is set, including default)
$reportData = null;
if (!empty($reportType)) {
    switch ($reportType) {
        case 'booking_summary':
            $reportData = generateBookingSummaryReport($bookingModel, $startDate, $endDate, $bookingStatus);
            break;
        case 'package_type':
            $reportData = generatePackageTypeReport($bookingModel, $startDate, $endDate, $bookingStatus, $packageType);
            break;
        case 'student_performance':
            $reportData = generateStudentPerformanceReport($bookingModel, $startDate, $endDate, $bookingStatus);
            break;
        case 'cancellation':
            $reportData = generateCancellationReport($bookingModel, $startDate, $endDate);
            break;
        case 'service_utilization':
            $reportData = generateServiceUtilizationReport($bookingModel, $startDate, $endDate, $bookingStatus);
            break;
        case 'notification':
            $reportData = generateNotificationReport($notificationModel, $startDate, $endDate);
            break;
        case 'system_activity':
            $reportData = generateSystemActivityReport($startDate, $endDate);
            break;
    }
}

// Handle export - MUST run before any HTML output (header)
if (!empty($exportFormat) && $reportData) {
    if ($exportFormat === 'pdf') {
        exportToPDF($reportData, $reportType, $startDate, $endDate);
    } elseif ($exportFormat === 'excel') {
        exportToExcel($reportData, $reportType, $startDate, $endDate);
    }
    exit();
}

// Include header only for page view (not export)
require_once __DIR__ . '/includes/admin_header.php';

/**
 * Generate Booking Summary Report
 */
function generateBookingSummaryReport($bookingModel, $startDate, $endDate, $bookingStatus = '') {
    $data = [];
    
    // Build date filter
    $dateCondition = '';
    $params = [];
    if ($startDate && $endDate) {
        $dateCondition = " AND bi.booking_date BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $startDate;
        $params[':end_date'] = $endDate;
    }
    
    // Build status filter
    $statusCondition = '';
    if (!empty($bookingStatus) && $bookingStatus !== 'all') {
        $statusCondition = " AND bi.status = :booking_status";
        $params[':booking_status'] = $bookingStatus;
    }
    
    // Get database connection
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    // Total bookings
    $query = "SELECT COUNT(*) as total FROM " . bc_reserva_ident('booking_item') . " bi WHERE 1=1" . $dateCondition . $statusCondition;
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $data['total_bookings'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Breakdown by type
    $query = "SELECT booking_type, COUNT(*) as count 
              FROM " . bc_reserva_ident('booking_item') . " bi 
              WHERE 1=1" . $dateCondition . $statusCondition . "
              GROUP BY booking_type";
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $data['by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Breakdown by status
    $query = "SELECT status, COUNT(*) as count 
              FROM " . bc_reserva_ident('booking_item') . " bi 
              WHERE 1=1" . $dateCondition . "
              GROUP BY status";
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        if ($key !== ':booking_status') {
            $stmt->bindValue($key, $value);
        }
    }
    $stmt->execute();
    $data['by_status'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Confirmed/Cancelled
    $query = "SELECT 
                SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
              FROM " . bc_reserva_ident('booking_item') . " bi 
              WHERE 1=1" . $dateCondition . $statusCondition;
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $data['confirmed_cancelled'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $data;
}

/**
 * Generate Date-Based Booking Report
 */
function generateDateBasedReport($bookingModel, $startDate, $endDate, $dateFilter) {
    $data = [];
    
    // Initialize arrays to prevent undefined key errors
    $data['summary'] = [];
    $data['bookings'] = [];
    
    // If no dates provided and filter is "all", use a very wide range
    if (!$startDate || !$endDate) {
        if ($dateFilter === 'all') {
            // Use a wide date range (e.g., last 10 years to future)
            $startDate = date('Y-m-d 00:00:00', strtotime('-10 years'));
            $endDate = date('Y-m-d 23:59:59', strtotime('+1 year'));
        } else {
            return ['error' => 'Date range is required'];
        }
    }
    
    // Group by date based on filter
    if ($dateFilter === 'daily' || $dateFilter === 'today') {
        $groupBy = "DATE(bi.booking_date)";
        $dateFormat = "%Y-%m-%d";
    } elseif ($dateFilter === 'weekly' || $dateFilter === 'week') {
        $groupBy = "YEARWEEK(bi.booking_date)";
        $dateFormat = "%Y Week %u";
    } elseif ($dateFilter === 'monthly' || $dateFilter === 'month') {
        $groupBy = "DATE_FORMAT(bi.booking_date, '%Y-%m')";
        $dateFormat = "%Y-%m";
    } else {
        $groupBy = "DATE(bi.booking_date)";
        $dateFormat = "%Y-%m-%d";
    }
    
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT 
                " . $groupBy . " as period,
                booking_type,
                COUNT(*) as count
              FROM " . bc_reserva_ident('booking_item') . " bi
              WHERE bi.booking_date BETWEEN :start_date AND :end_date
              GROUP BY period, booking_type
              ORDER BY period ASC, booking_type ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bindValue(':start_date', $startDate);
    $stmt->bindValue(':end_date', $endDate);
    $stmt->execute();
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['bookings'] = is_array($bookings) ? $bookings : [];
    
    // Summary by type
    $query = "SELECT 
                booking_type,
                COUNT(*) as total_count
              FROM " . bc_reserva_ident('booking_item') . " bi
              WHERE bi.booking_date BETWEEN :start_date AND :end_date
              GROUP BY booking_type";
    
    $stmt = $conn->prepare($query);
    $stmt->bindValue(':start_date', $startDate);
    $stmt->bindValue(':end_date', $endDate);
    $stmt->execute();
    $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['summary'] = is_array($summary) ? $summary : [];
    
    return $data;
}

/**
 * Generate Cancellation Report
 */
function generateCancellationReport($bookingModel, $startDate, $endDate) {
    $data = [];
    $data['summary'] = [];
    $data['cancellations'] = [];
    
    $dateCondition = '';
    $params = [];
    if ($startDate && $endDate) {
        $dateCondition = " AND bi.updated_at BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $startDate;
        $params[':end_date'] = $endDate;
    }
    
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT 
                bi.booking_item_id,
                bi.booking_type,
                bi.booking_date,
                bi.updated_at as cancellation_date,
                u.name as student_name,
                u.email as student_email,
                bi.remarks
              FROM " . bc_reserva_ident('booking_item') . " bi
              LEFT JOIN " . bc_reserva_user_table() . " u ON bi.student_id = u.user_id
              WHERE bi.status = 'cancelled'" . $dateCondition . "
              ORDER BY bi.updated_at DESC";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $cancellations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['cancellations'] = is_array($cancellations) ? $cancellations : [];
    
    // Summary
    $query = "SELECT 
                booking_type,
                COUNT(*) as count
              FROM " . bc_reserva_ident('booking_item') . " bi
              WHERE bi.status = 'cancelled'" . $dateCondition . "
              GROUP BY booking_type";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['summary'] = is_array($summary) ? $summary : [];
    
    return $data;
}

/**
 * Generate Notification Report
 */
function generateNotificationReport($notificationModel, $startDate, $endDate) {
    $data = [];
    $data['summary'] = [];
    $data['notifications'] = [];
    $data['email_status'] = ['sent' => 0, 'failed' => 0];
    $data['sms_status'] = ['sent' => 0, 'failed' => 0];
    
    $dateCondition = '';
    $params = [];
    if ($startDate && $endDate) {
        $dateCondition = " AND n.sent_date BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $startDate;
        $params[':end_date'] = $endDate;
    }
    
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT 
                n.notification_id,
                n.type,
                n.content,
                n.sent_date,
                bi.booking_item_id,
                bi.booking_type,
                u.name as student_name
              FROM NOTIFICATION n
              LEFT JOIN " . bc_reserva_ident('booking_item') . " bi ON n.booking_item_id = bi.booking_item_id
              LEFT JOIN " . bc_reserva_user_table() . " u ON bi.student_id = u.user_id
              WHERE 1=1" . $dateCondition . "
              ORDER BY n.sent_date DESC";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['notifications'] = is_array($notifications) ? $notifications : [];
    
    // Summary by type
    $query = "SELECT 
                type,
                COUNT(*) as count
              FROM NOTIFICATION n
              WHERE 1=1" . $dateCondition . "
              GROUP BY type";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['summary'] = is_array($summary) ? $summary : [];
    
    // Count email/SMS status by notification type
    $data['email_status'] = ['sent' => 0, 'failed' => 0];
    $data['sms_status'] = ['sent' => 0, 'failed' => 0];
    
    // Count email notifications (type = 'email_confirmation')
    $emailQuery = "SELECT 
                    COUNT(CASE WHEN content LIKE '%successfully%' OR content LIKE '%sent successfully%' THEN 1 END) as sent,
                    COUNT(CASE WHEN content LIKE '%failed%' OR content LIKE '%fail%' THEN 1 END) as failed
                  FROM NOTIFICATION n
                  WHERE n.type = 'email_confirmation'" . $dateCondition;
    
    $stmt = $conn->prepare($emailQuery);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $emailStats = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($emailStats) {
        $data['email_status']['sent'] = (int)$emailStats['sent'];
        $data['email_status']['failed'] = (int)$emailStats['failed'];
    }
    
    // Count SMS notifications (type = 'sms_confirmation')
    $smsQuery = "SELECT 
                    COUNT(CASE WHEN content LIKE '%successfully%' OR content LIKE '%sent successfully%' THEN 1 END) as sent,
                    COUNT(CASE WHEN content LIKE '%failed%' OR content LIKE '%fail%' THEN 1 END) as failed
                  FROM NOTIFICATION n
                  WHERE n.type = 'sms_confirmation'" . $dateCondition;
    
    $stmt = $conn->prepare($smsQuery);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $smsStats = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($smsStats) {
        $data['sms_status']['sent'] = (int)$smsStats['sent'];
        $data['sms_status']['failed'] = (int)$smsStats['failed'];
    }
    
    return $data;
}

/**
 * Generate Package Type Report
 */
function generatePackageTypeReport($bookingModel, $startDate, $endDate, $bookingStatus = '', $packageType = '') {
    $data = [];
    $data['summary'] = [];
    $data['packages'] = [];
    
    // Build date filter
    $dateCondition = '';
    $params = [];
    if ($startDate && $endDate) {
        $dateCondition = " AND bi.booking_date BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $startDate;
        $params[':end_date'] = $endDate;
    }
    
    // Build status filter
    $statusCondition = '';
    if (!empty($bookingStatus) && $bookingStatus !== 'all') {
        $statusCondition = " AND bi.status = :booking_status";
        $params[':booking_status'] = $bookingStatus;
    }
    
    // Build package type filter (for package bookings, check flight/hotel/car combinations)
    $packageTypeCondition = '';
    if (!empty($packageType) && $packageType !== 'all') {
        if ($packageType === 'full_package') {
            $packageTypeCondition = " AND bi.flight_id IS NOT NULL AND bi.hotel_id IS NOT NULL AND bi.car_id IS NOT NULL";
        } elseif ($packageType === 'flight_hotel') {
            $packageTypeCondition = " AND bi.flight_id IS NOT NULL AND bi.hotel_id IS NOT NULL AND bi.car_id IS NULL";
        } elseif ($packageType === 'flight_car') {
            $packageTypeCondition = " AND bi.flight_id IS NOT NULL AND bi.hotel_id IS NULL AND bi.car_id IS NOT NULL";
        } elseif ($packageType === 'hotel_car') {
            $packageTypeCondition = " AND bi.flight_id IS NULL AND bi.hotel_id IS NOT NULL AND bi.car_id IS NOT NULL";
        }
    }
    
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    // Summary by package type
    $query = "SELECT 
                CASE 
                    WHEN bi.flight_id IS NOT NULL AND bi.hotel_id IS NOT NULL AND bi.car_id IS NOT NULL THEN 'Full Package'
                    WHEN bi.flight_id IS NOT NULL AND bi.hotel_id IS NOT NULL AND bi.car_id IS NULL THEN 'Flight + Hotel'
                    WHEN bi.flight_id IS NOT NULL AND bi.hotel_id IS NULL AND bi.car_id IS NOT NULL THEN 'Flight + Car'
                    WHEN bi.flight_id IS NULL AND bi.hotel_id IS NOT NULL AND bi.car_id IS NOT NULL THEN 'Hotel + Car'
                    WHEN bi.booking_type = 'package' THEN 'Package (Other)'
                    ELSE bi.booking_type
                END as package_type,
                COUNT(*) as total_count
              FROM " . bc_reserva_ident('booking_item') . " bi
              WHERE bi.booking_type = 'package'" . $dateCondition . $statusCondition . $packageTypeCondition . "
              GROUP BY package_type
              ORDER BY total_count DESC";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $summary = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['summary'] = is_array($summary) ? $summary : [];
    
    // Detailed package bookings
    $query = "SELECT 
                bi.booking_item_id,
                bi.booking_date,
                bi.status,
                CASE 
                    WHEN bi.flight_id IS NOT NULL AND bi.hotel_id IS NOT NULL AND bi.car_id IS NOT NULL THEN 'Full Package'
                    WHEN bi.flight_id IS NOT NULL AND bi.hotel_id IS NOT NULL AND bi.car_id IS NULL THEN 'Flight + Hotel'
                    WHEN bi.flight_id IS NOT NULL AND bi.hotel_id IS NULL AND bi.car_id IS NOT NULL THEN 'Flight + Car'
                    WHEN bi.flight_id IS NULL AND bi.hotel_id IS NOT NULL AND bi.car_id IS NOT NULL THEN 'Hotel + Car'
                    ELSE 'Package (Other)'
                END as package_type,
                u.name as student_name,
                u.email as student_email
              FROM " . bc_reserva_ident('booking_item') . " bi
              LEFT JOIN " . bc_reserva_user_table() . " u ON bi.student_id = u.user_id
              WHERE bi.booking_type = 'package'" . $dateCondition . $statusCondition . $packageTypeCondition . "
              ORDER BY bi.booking_date DESC";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['packages'] = is_array($packages) ? $packages : [];
    
    return $data;
}

/**
 * Generate Student Performance Report
 */
function generateStudentPerformanceReport($bookingModel, $startDate, $endDate, $bookingStatus = '') {
    $data = [];
    $data['summary'] = [];
    $data['students'] = [];
    
    // Build date filter
    $dateCondition = '';
    $params = [];
    if ($startDate && $endDate) {
        $dateCondition = " AND bi.booking_date BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $startDate;
        $params[':end_date'] = $endDate;
    }
    
    // Build status filter
    $statusCondition = '';
    if (!empty($bookingStatus) && $bookingStatus !== 'all') {
        $statusCondition = " AND bi.status = :booking_status";
        $params[':booking_status'] = $bookingStatus;
    }
    
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    // Summary statistics
    $query = "SELECT 
                COUNT(DISTINCT bi.student_id) as total_students,
                COUNT(*) as total_bookings,
                AVG(bi.grade) as average_grade,
                COUNT(CASE WHEN bi.grade IS NOT NULL THEN 1 END) as graded_count
              FROM " . bc_reserva_ident('booking_item') . " bi
              WHERE 1=1" . $dateCondition . $statusCondition;
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $data['summary'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Student performance details
    $query = "SELECT 
                u.user_id,
                u.name as student_name,
                u.email as student_email,
                COUNT(bi.booking_item_id) as total_bookings,
                COUNT(CASE WHEN bi.status = 'confirmed' THEN 1 END) as confirmed_bookings,
                COUNT(CASE WHEN bi.status = 'cancelled' THEN 1 END) as cancelled_bookings,
                AVG(bi.grade) as average_grade,
                COUNT(CASE WHEN bi.grade IS NOT NULL THEN 1 END) as graded_bookings,
                MAX(bi.booking_date) as last_booking_date
              FROM " . bc_reserva_user_table() . " u
              INNER JOIN " . bc_reserva_ident('booking_item') . " bi ON u.user_id = bi.student_id
              WHERE u.role = 'student'" . $dateCondition . $statusCondition . "
              GROUP BY u.user_id, u.name, u.email
              ORDER BY total_bookings DESC, average_grade DESC";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['students'] = is_array($students) ? $students : [];
    
    return $data;
}

/**
 * Generate Service Utilization Report
 * Displays how frequently each service type is used: Flights, Hotels, Car Rentals, Package Bookings.
 * Counts by booking_type so each booking is counted once (flights include round-trip legs).
 * Supports date range filtering (daily, weekly, monthly, yearly) for usage trend analysis.
 */
function generateServiceUtilizationReport($bookingModel, $startDate, $endDate, $bookingStatus = '') {
    $data = [];
    $data['services'] = [];
    
    // Build date filter
    $dateCondition = '';
    $params = [];
    if ($startDate && $endDate) {
        $dateCondition = " AND bi.booking_date BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $startDate;
        $params[':end_date'] = $endDate;
    }
    
    // Build status filter
    $statusCondition = '';
    if (!empty($bookingStatus) && $bookingStatus !== 'all') {
        $statusCondition = " AND bi.status = :booking_status";
        $params[':booking_status'] = $bookingStatus;
    }
    
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    // Count by booking_type - each booking counted once in its primary category
    // flight = flight-only + each leg of round-trip (outbound + return = 2 rows)
    // hotel = hotel-only, car = car-only, package = flight+hotel, flight+hotel+car, etc.
    $query = "SELECT booking_type, COUNT(*) as total 
              FROM " . bc_reserva_ident('booking_item') . " bi 
              WHERE 1=1" . $dateCondition . $statusCondition . "
              GROUP BY booking_type";
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) { $stmt->bindValue($key, $value); }
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $counts = ['flight' => 0, 'hotel' => 0, 'car' => 0, 'package' => 0];
    foreach ($rows as $row) {
        $type = strtolower($row['booking_type'] ?? '');
        if (isset($counts[$type])) {
            $counts[$type] = (int)$row['total'];
        }
    }
    
    $data['services'] = [
        ['service_name' => 'Flights', 'total_bookings' => $counts['flight']],
        ['service_name' => 'Hotels', 'total_bookings' => $counts['hotel']],
        ['service_name' => 'Car Rentals', 'total_bookings' => $counts['car']],
        ['service_name' => 'Package Bookings', 'total_bookings' => $counts['package']],
    ];
    return $data;
}

/**
 * Generate System Activity Report
 */
function generateSystemActivityReport($startDate, $endDate) {
    $data = [];
    $data['summary'] = [];
    $data['activities'] = [];
    
    // Build date filter
    $dateCondition = '';
    $params = [];
    if ($startDate && $endDate) {
        $dateCondition = " AND bi.booking_date BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $startDate;
        $params[':end_date'] = $endDate;
    } else {
        // Default to last 30 days if no dates provided
        $startDate = date('Y-m-d 00:00:00', strtotime('-30 days'));
        $endDate = date('Y-m-d 23:59:59');
        $dateCondition = " AND bi.booking_date BETWEEN :start_date AND :end_date";
        $params[':start_date'] = $startDate;
        $params[':end_date'] = $endDate;
    }
    
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    // Summary statistics
    $query = "SELECT 
                COUNT(DISTINCT bi.booking_item_id) as total_bookings,
                COUNT(DISTINCT n.notification_id) as total_notifications,
                COUNT(DISTINCT bi.student_id) as active_students
              FROM " . bc_reserva_ident('booking_item') . " bi
              LEFT JOIN NOTIFICATION n ON bi.booking_item_id = n.booking_item_id" . ($dateCondition ? " WHERE 1=1" . $dateCondition : '');
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    $data['summary'] = is_array($summary) ? $summary : [];
    
    // Daily activity breakdown
    $query = "SELECT 
                DATE(bi.booking_date) as activity_date,
                COUNT(DISTINCT bi.booking_item_id) as bookings_count,
                COUNT(DISTINCT bi.student_id) as students_active,
                COUNT(DISTINCT n.notification_id) as notifications_sent
              FROM " . bc_reserva_ident('booking_item') . " bi
              LEFT JOIN NOTIFICATION n ON DATE(n.sent_date) = DATE(bi.booking_date)
              WHERE 1=1" . $dateCondition . "
              GROUP BY DATE(bi.booking_date)
              ORDER BY activity_date DESC
              LIMIT 30";
    
    $stmt = $conn->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $data['activities'] = is_array($activities) ? $activities : [];
    
    return $data;
}

/**
 * Export to PDF
 */
function exportToPDF($reportData, $reportType, $startDate, $endDate) {
    global $admin;
    // Clear any accidental output before sending PDF
    while (ob_get_level()) ob_end_clean();
    require_once __DIR__ . '/../lib/TicketGenerator.php';
    
    ob_start();
    include __DIR__ . '/report_pdf_template.php';
    $html = ob_get_clean();
    
    if (class_exists('TCPDF')) {
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator('BC-RESERVA');
        $pdf->SetAuthor('BC-RESERVA Admin');
        $pdf->SetTitle('Report - ' . ucfirst(str_replace('_', ' ', $reportType)));
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');
        $filename = 'report_' . $reportType . '_' . date('Y-m-d') . '.pdf';
        $pdf->Output($filename, 'D');
    } else {
        header('Content-Type: text/html');
        header('Content-Disposition: attachment; filename="report_' . $reportType . '_' . date('Y-m-d') . '.html"');
        echo $html;
    }
}

/**
 * Export to Excel (CSV format)
 */
function exportToExcel($reportData, $reportType, $startDate, $endDate) {
    // Clear any accidental output before sending CSV
    while (ob_get_level()) ob_end_clean();
    $filename = 'report_' . $reportType . '_' . date('Y-m-d') . '.csv';
    
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    // UTF-8 BOM for Excel to recognize encoding
    fprintf($output, "\xEF\xBB\xBF");
    
    // Write header
    fputcsv($output, ['BC-RESERVA - ' . ucfirst(str_replace('_', ' ', $reportType)) . ' Report']);
    fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
    if ($startDate && $endDate) {
        fputcsv($output, ['Date Range: ' . $startDate . ' to ' . $endDate]);
    }
    fputcsv($output, []); // Empty row
    
    // Write data based on report type
    switch ($reportType) {
        case 'booking_summary':
            fputcsv($output, ['Total Bookings', $reportData['total_bookings'] ?? 0]);
            fputcsv($output, []);
            fputcsv($output, ['Breakdown by Type']);
            if (!empty($reportData['by_type'])) {
                foreach ($reportData['by_type'] as $row) {
                    fputcsv($output, [ucfirst($row['booking_type']), $row['count']]);
                }
            }
            fputcsv($output, []);
            fputcsv($output, ['Breakdown by Status']);
            if (!empty($reportData['by_status'])) {
                foreach ($reportData['by_status'] as $row) {
                    fputcsv($output, [ucfirst($row['status']), $row['count']]);
                }
            }
            break;
            
        case 'date_based':
            fputcsv($output, ['Period', 'Booking Type', 'Count']);
            if (!empty($reportData['bookings'])) {
                foreach ($reportData['bookings'] as $row) {
                    fputcsv($output, [$row['period'], $row['booking_type'], $row['count']]);
                }
            }
            break;
            
        case 'package_type':
            fputcsv($output, ['Package Type', 'Total Count']);
            if (!empty($reportData['summary'])) {
                foreach ($reportData['summary'] as $row) {
                    fputcsv($output, [$row['package_type'], $row['total_count']]);
                }
            }
            fputcsv($output, []);
            fputcsv($output, ['Booking ID', 'Package Type', 'Booking Date', 'Status', 'Student', 'Email']);
            if (!empty($reportData['packages'])) {
                foreach ($reportData['packages'] as $row) {
                    fputcsv($output, [
                        $row['booking_item_id'],
                        $row['package_type'],
                        $row['booking_date'],
                        $row['status'],
                        $row['student_name'] ?? 'N/A',
                        $row['student_email'] ?? 'N/A'
                    ]);
                }
            }
            break;
            
        case 'student_performance':
            fputcsv($output, ['Total Students', $reportData['summary']['total_students'] ?? 0]);
            fputcsv($output, ['Total Bookings', $reportData['summary']['total_bookings'] ?? 0]);
            fputcsv($output, ['Average Rating', ($reportData['summary']['average_grade'] ?? '') !== '' ? number_format($reportData['summary']['average_grade'], 1) . '%' : 'N/A']);
            fputcsv($output, []);
            fputcsv($output, ['Student Name', 'Email', 'Total Bookings', 'Confirmed', 'Cancelled', 'Average Rating (1-5)', 'Graded', 'Last Booking']);
            if (!empty($reportData['students'])) {
                foreach ($reportData['students'] as $row) {
                    fputcsv($output, [
                        $row['student_name'],
                        $row['student_email'],
                        $row['total_bookings'],
                        $row['confirmed_bookings'],
                        $row['cancelled_bookings'],
                        isset($row['average_grade']) && $row['average_grade'] !== null && $row['average_grade'] !== '' ? number_format($row['average_grade'], 1) . '%' : 'N/A',
                        $row['graded_bookings'],
                        $row['last_booking_date'] ?? 'N/A'
                    ]);
                }
            }
            break;
            
        case 'cancellation':
            fputcsv($output, ['Booking ID', 'Type', 'Booking Date', 'Cancellation Date', 'Student', 'Email']);
            if (!empty($reportData['cancellations'])) {
                foreach ($reportData['cancellations'] as $row) {
                    fputcsv($output, [
                        $row['booking_item_id'],
                        $row['booking_type'],
                        $row['booking_date'],
                        $row['cancellation_date'],
                        $row['student_name'] ?? 'N/A',
                        $row['student_email'] ?? 'N/A'
                    ]);
                }
            }
            break;
            
        case 'service_utilization':
            fputcsv($output, ['Service Utilization Report']);
            fputcsv($output, ['Service Name', 'Total Bookings']);
            if (!empty($reportData['services'])) {
                foreach ($reportData['services'] as $row) {
                    fputcsv($output, [
                        $row['service_name'],
                        $row['total_bookings']
                    ]);
                }
            }
            break;
            
        case 'notification':
            fputcsv($output, ['Notification ID', 'Type', 'Sent Date', 'Booking ID', 'Booking Type', 'Student']);
            if (!empty($reportData['notifications'])) {
                foreach ($reportData['notifications'] as $row) {
                    fputcsv($output, [
                        $row['notification_id'],
                        $row['type'],
                        $row['sent_date'],
                        $row['booking_item_id'],
                        $row['booking_type'] ?? 'N/A',
                        $row['student_name'] ?? 'N/A'
                    ]);
                }
            }
            break;
            
        case 'system_activity':
            fputcsv($output, ['Total Bookings', $reportData['summary']['total_bookings'] ?? 0]);
            fputcsv($output, ['Total Notifications', $reportData['summary']['total_notifications'] ?? 0]);
            fputcsv($output, ['Active Students', $reportData['summary']['active_students'] ?? 0]);
            fputcsv($output, []);
            fputcsv($output, ['Date', 'Bookings', 'Active Students', 'Notifications Sent']);
            if (!empty($reportData['activities'])) {
                foreach ($reportData['activities'] as $row) {
                    fputcsv($output, [
                        $row['activity_date'],
                        $row['bookings_count'],
                        $row['students_active'],
                        $row['notifications_sent']
                    ]);
                }
            }
            break;
    }
    
    fclose($output);
}
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Reports</h1>
    <p class="text-gray-600">Generate comprehensive booking and system reports</p>
</div>

<!-- Report Selection Form -->
<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h2 class="text-xl font-bold text-gray-800 mb-4">Generate Report</h2>
    <form method="GET" action="" class="space-y-4" id="reportForm">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Report Type</label>
                <select name="report_type" id="report_type" required class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="booking_summary" <?php echo $reportType === 'booking_summary' ? 'selected' : ''; ?>>Booking Summary Report</option>
                    <option value="package_type" <?php echo $reportType === 'package_type' ? 'selected' : ''; ?>>Package Type Report</option>
                    <option value="student_performance" <?php echo $reportType === 'student_performance' ? 'selected' : ''; ?>>Student Performance Report</option>
                    <option value="cancellation" <?php echo $reportType === 'cancellation' ? 'selected' : ''; ?>>Cancellation Report</option>
                    <option value="service_utilization" <?php echo $reportType === 'service_utilization' ? 'selected' : ''; ?>>Service Utilization Report</option>
                    <option value="notification" <?php echo $reportType === 'notification' ? 'selected' : ''; ?>>Notification Report</option>
                    <option value="system_activity" <?php echo $reportType === 'system_activity' ? 'selected' : ''; ?>>System Activity Report</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Date Filter</label>
                <select name="date_filter" id="date_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="all" <?php echo $dateFilter === 'all' ? 'selected' : ''; ?>>All Time</option>
                    <option value="today" <?php echo $dateFilter === 'today' ? 'selected' : ''; ?>>Today (Daily)</option>
                    <option value="week" <?php echo $dateFilter === 'week' ? 'selected' : ''; ?>>This Week</option>
                    <option value="month" <?php echo $dateFilter === 'month' ? 'selected' : ''; ?>>This Month</option>
                    <option value="year" <?php echo $dateFilter === 'year' ? 'selected' : ''; ?>>This Year</option>
                    <option value="custom" <?php echo $dateFilter === 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                </select>
            </div>
        </div>
        
        <div id="custom_date_range" class="grid grid-cols-1 md:grid-cols-2 gap-4" style="display: <?php echo $dateFilter === 'custom' ? 'grid' : 'none'; ?>;">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
        </div>
        
        <!-- Additional Filters -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="additional_filters">
            <!-- Booking Status Filter -->
            <div id="booking_status_filter" style="display: <?php echo in_array($reportType, ['booking_summary', 'package_type', 'student_performance', 'service_utilization']) ? 'block' : 'none'; ?>;">
                <label class="block text-sm font-medium text-gray-700 mb-2">Booking Status</label>
                <select name="booking_status" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="all" <?php echo $bookingStatus === 'all' || empty($bookingStatus) ? 'selected' : ''; ?>>All Status</option>
                    <option value="pending" <?php echo $bookingStatus === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="confirmed" <?php echo $bookingStatus === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="cancelled" <?php echo $bookingStatus === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    <option value="completed" <?php echo $bookingStatus === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="graded" <?php echo $bookingStatus === 'graded' ? 'selected' : ''; ?>>Graded</option>
                </select>
            </div>
            
            <!-- Package Type Filter (only for Package Type Report) -->
            <div id="package_type_filter" style="display: <?php echo $reportType === 'package_type' ? 'block' : 'none'; ?>;">
                <label class="block text-sm font-medium text-gray-700 mb-2">Package Type</label>
                <select name="package_type" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="all" <?php echo $packageType === 'all' || empty($packageType) ? 'selected' : ''; ?>>All Package Types</option>
                    <option value="full_package" <?php echo $packageType === 'full_package' ? 'selected' : ''; ?>>Full Package (Flight + Hotel + Car)</option>
                    <option value="flight_hotel" <?php echo $packageType === 'flight_hotel' ? 'selected' : ''; ?>>Flight + Hotel</option>
                    <option value="flight_car" <?php echo $packageType === 'flight_car' ? 'selected' : ''; ?>>Flight + Car</option>
                    <option value="hotel_car" <?php echo $packageType === 'hotel_car' ? 'selected' : ''; ?>>Hotel + Car</option>
                </select>
            </div>
        </div>
        
        <div class="flex space-x-4">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-semibold">
                Generate Report
            </button>
            <?php if ($reportData): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'pdf'])); ?>" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-semibold">
                    Export PDF
                </a>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-semibold">
                    Export Excel
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if ($reportData): ?>
    <!-- Report Results -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800">
                <?php echo ucfirst(str_replace('_', ' ', $reportType)); ?> Report
            </h2>
            <?php if ($startDate && $endDate): ?>
                <p class="text-gray-600">
                    <?php echo date('M d, Y', strtotime($startDate)); ?> - 
                    <?php echo date('M d, Y', strtotime($endDate)); ?>
                </p>
            <?php endif; ?>
        </div>
        
        <?php include __DIR__ . '/report_display_template.php'; ?>
    </div>
<?php endif; ?>

<script>
// Date filter toggle
document.getElementById('date_filter').addEventListener('change', function() {
    const customRange = document.getElementById('custom_date_range');
    if (this.value === 'custom') {
        customRange.style.display = 'grid';
    } else {
        customRange.style.display = 'none';
    }
});

// Report type change handler - dynamically show/hide filters
document.getElementById('report_type').addEventListener('change', function() {
    const reportType = this.value;
    const bookingStatusFilter = document.getElementById('booking_status_filter');
    const packageTypeFilter = document.getElementById('package_type_filter');
    
    // Show booking status filter for applicable reports
    if (['booking_summary', 'package_type', 'student_performance', 'service_utilization'].includes(reportType)) {
        bookingStatusFilter.style.display = 'block';
    } else {
        bookingStatusFilter.style.display = 'none';
    }
    
    // Show package type filter only for Package Type Report
    if (reportType === 'package_type') {
        packageTypeFilter.style.display = 'block';
    } else {
        packageTypeFilter.style.display = 'none';
    }
    
    // Auto-submit form to load new report (optional - can be removed if manual submit preferred)
    // document.getElementById('reportForm').submit();
});
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
