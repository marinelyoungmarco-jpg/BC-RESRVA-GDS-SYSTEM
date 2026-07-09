<?php
/**
 * Student Authentication Middleware
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Access control middleware for student-only pages.
 * Ensures user is authenticated, active, has student role, and website is open.
 * Enforces 30-minute session timer: when time is up, auto-confirm is allowed only if
 * request is a confirm-booking POST with contact details filled; otherwise account
 * is deactivated and user redirected to account_inactive.
 * 
 * Usage: Include this file at the top of student pages:
 * require_once __DIR__ . '/auth_middleware.php';
 */

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Settings.php';

/** Default student session duration in seconds if setting not set */
if (!defined('STUDENT_SESSION_DURATION_DEFAULT')) {
    define('STUDENT_SESSION_DURATION_DEFAULT', 30 * 60);
}

/**
 * Redirect safely even when output already started.
 * Falls back to JS + meta refresh if headers were already sent.
 * @param string $url
 */
function redirectStudent($url) {
    if (!headers_sent()) {
        header('Location: ' . $url);
    } else {
        $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        echo '<script>window.location.href="' . $safeUrl . '";</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . $safeUrl . '"></noscript>';
    }
    exit();
}

/**
 * Get student session duration in seconds from admin Settings (student_session_duration_minutes).
 * Clamped between 1 and 120 minutes. Used for timer and expiry check.
 * @return int Duration in seconds
 */
function getStudentSessionDurationSeconds() {
    try {
        $settings = new Settings();
        $mins = (int) $settings->get('student_session_duration_minutes', 30);
        $mins = max(1, min(120, $mins)); // 1–120 minutes
        return $mins * 60;
    } catch (Exception $e) {
        return STUDENT_SESSION_DURATION_DEFAULT;
    }
}

/**
 * Check if current page is part of the booking flow (checkout or trip summary).
 * When session is expired, allow access to these so the student can see the auto-filled
 * contact form and submit to receive the confirmation PDF.
 * @return bool
 */
function isBookingFlowPage() {
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $checkoutScripts = ['package_checkout.php', 'flight_checkout.php', 'flight_hotel_checkout.php', 'hotel_checkout.php', 'car_checkout.php'];
    $tripSummaryScripts = ['package_trip_summary.php', 'flight_trip_summary.php', 'flight_hotel_trip_summary.php', 'hotel_trip_summary.php', 'car_trip_summary.php'];
    return in_array($script, $checkoutScripts) || in_array($script, $tripSummaryScripts);
}

/**
 * Check if current request is a confirm-booking POST with required contact details.
 * Used to allow one final submit when timer has expired (contact details are required).
 * @return bool
 */
function isConfirmBookingPostWithContactDetails() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $confirmScripts = ['flight_confirm_booking.php', 'hotel_confirm_booking.php', 'car_confirm_booking.php', 'package_confirm_booking.php', 'flight_hotel_confirm_booking.php'];
    if (!in_array($script, $confirmScripts)) {
        return false;
    }
    // Contact details required: name, email, phone (car uses driver_*)
    $first = trim($_POST['contact_first_name'] ?? $_POST['driver_first_name'] ?? '');
    $last = trim($_POST['contact_last_name'] ?? $_POST['driver_last_name'] ?? '');
    $email = trim($_POST['contact_email'] ?? $_POST['driver_email'] ?? '');
    $phone = trim($_POST['contact_phone'] ?? $_POST['driver_phone'] ?? '');
    return $first !== '' && $last !== '' && $email !== '' && $phone !== '';
}

/**
 * Deactivate current student and redirect to account_inactive.
 * Call this when session timer has expired (and not allowing confirm-through).
 */
function deactivateStudentAndRedirect() {
    $userId = getCurrentUserId();
    if ($userId) {
        $userModel = new User();
        $userModel->setStatus($userId, 'inactive');
    }
    clearAuthSession();
    redirectStudent(app_url('account_inactive.php'));
}

/**
 * Check if student session timer has expired.
 * Uses admin-configured duration (student_session_duration_minutes) from Settings.
 * @return bool
 */
function isStudentSessionExpired() {
    $loginTime = $_SESSION['login_time'] ?? 0;
    $duration = getStudentSessionDurationSeconds();
    return (time() - (int)$loginTime) >= $duration;
}

/**
 * Check if current user is student and active
 * Redirects to login or unauthorized page if not valid
 * @return array Current user data
 */
function requireStudentAccess() {
    // Start session if not started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Check if user is authenticated
    if (!isAuthenticated()) {
        redirectStudent(app_url('index.php'));
    }
    
    // Get current user data
    $currentUser = getCurrentUser();
    
    if (!$currentUser) {
        // Session exists but user data is invalid
        clearAuthSession();
        redirectStudent(app_url('index.php'));
    }
    
    // Check if user has student role
    if ($currentUser['role'] !== 'student') {
        redirectStudent(app_url('unauthorized.php'));
    }
    
    // Check if user status is active
    if ($currentUser['status'] !== 'active') {
        redirectStudent(app_url('account_inactive.php'));
    }
    
    // Check if website is open (schedule); when closed, students cannot continue
    try {
        $settings = new Settings();
        if (!$settings->isWebsiteOpen()) {
            redirectStudent(app_url('student/website_closed.php'));
        }
    } catch (Exception $e) {
        // If Settings fails (e.g. DB), allow access to avoid locking everyone out
    }
    
    // Student 30-minute timer: when expired, allow through for booking flow so they can submit and get the PDF
    if (isStudentSessionExpired()) {
        if (isConfirmBookingPostWithContactDetails()) {
            // Let the confirm script run; it will deactivate and redirect after processing
        } elseif (isBookingFlowPage()) {
            // Allow checkout and trip summary so student can see auto-filled contact and submit to receive PDF
        } else {
            deactivateStudentAndRedirect();
        }
    }
    
    // Return user data for use in the page
    return $currentUser;
}

/**
 * Get current student user ID
 * @return int|null Student user ID or null if not valid student
 */
function getCurrentStudentId() {
    $user = getCurrentUser();
    if ($user && $user['role'] === 'student' && $user['status'] === 'active') {
        return $user['user_id'];
    }
    return null;
}
?>

