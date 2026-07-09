<?php
/**
 * Homepage Login Handler
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles login requests from the homepage modal
 * Returns JSON response for AJAX handling
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON header
header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

function isMobileDevice(): bool
{
    $secChUaMobile = $_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? '';
    if ($secChUaMobile === '?1' || $secChUaMobile === '1') {
        return true;
    }

    $userAgent = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($userAgent === '') {
        return false;
    }

    return (bool) preg_match('/android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini|mobile|phone/i', $userAgent);
}

if (isMobileDevice()) {
    echo json_encode([
        'success' => false,
        'error' => 'Login is not available on mobile devices. Please use a desktop/laptop to sign in.'
    ]);
    exit;
}

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Settings.php';

$settingsModel = new Settings();

// Check if website is closed
if (!$settingsModel->isWebsiteOpen()) {
    // Check if trying to login as admin or faculty
    $school_id = trim($_POST['school_id'] ?? '');
    $isAllowedUser = false;
    
    if (!empty($school_id)) {
        $userModel = new User();
        $user = $userModel->readBySchoolId($school_id);
        if (!$user && strpos($school_id, '@') !== false) {
            $user = $userModel->readByEmail($school_id);
        }
        if ($user && ($user['role'] === 'admin' || $user['role'] === 'super_admin' || $user['role'] === 'faculty')) {
            $isAllowedUser = true;
        }
    }
    
    if (!$isAllowedUser) {
        $maintenanceMessage = $settingsModel->getMaintenanceMessage();
        echo json_encode([
            'success' => false, 
            'error' => 'The website is currently closed. ' . $maintenanceMessage
        ]);
        exit;
    }
}

// Get form data
$school_id = trim($_POST['school_id'] ?? '');
$password = $_POST['password'] ?? '';

// Validate input
if (empty($school_id)) {
    echo json_encode(['success' => false, 'error' => 'School ID is required.']);
    exit;
}

if (empty($password)) {
    echo json_encode(['success' => false, 'error' => 'Password is required.']);
    exit;
}

// Attempt login
try {
    $userModel = new User();
    if (!$userModel->hasDbConnection()) {
        $err = 'Could not connect to MySQL. Configure config/database.local.php.';
        if (defined('BC_RESERVA_DEBUG') && BC_RESERVA_DEBUG === true) {
            $detail = Database::getLastConnectionError();
            if ($detail !== null && $detail !== '') {
                $err .= ' ' . $detail;
            }
        }
        echo json_encode(['success' => false, 'error' => $err]);
        exit;
    }
    $user = $userModel->verifyPassword($school_id, $password);
    
    if (!$user) {
        echo json_encode(['success' => false, 'error' => 'Invalid school ID or password. Please try again.']);
        exit;
    }
    
    if ($user['status'] !== 'active') {
        if (isset($user['email_verified']) && !$user['email_verified'] && $user['status'] === 'inactive') {
            echo json_encode(['success' => false, 'error' => 'Email not verified. Please check your email for the verification code.']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Your account is not active. Please contact the administrator.']);
        }
        exit;
    }
    
    // Check if website is closed for students
    if (!$settingsModel->isWebsiteOpen() && $user['role'] === 'student') {
        $maintenanceMessage = $settingsModel->getMaintenanceMessage();
        echo json_encode(['success' => false, 'error' => 'The website is currently closed. ' . $maintenanceMessage]);
        exit;
    }
    
    // All checks passed - set session
    setAuthSession($user);
    
    $redirectUrl = app_url('student/dashboard.php');
    if ($user['role'] === 'admin' || $user['role'] === 'super_admin') {
        $redirectUrl = app_url('admin/dashboard.php');
    } elseif ($user['role'] === 'faculty') {
        $redirectUrl = app_url('faculty/dashboard.php');
    }

    echo json_encode([
        'success' => true, 
        'redirect' => $redirectUrl,
        'role' => $user['role']
    ]);
    
} catch (Throwable $e) {
    error_log(
        'auth/login_homepage.php: ' . $e->getMessage()
        . ' in ' . $e->getFile() . ':' . $e->getLine()
        . "\n" . $e->getTraceAsString()
    );
    $msg = 'An error occurred during login. Please try again.';
    if (defined('BC_RESERVA_DEBUG') && BC_RESERVA_DEBUG === true) {
        $msg = $e->getMessage();
    }
    echo json_encode(['success' => false, 'error' => $msg]);
}
