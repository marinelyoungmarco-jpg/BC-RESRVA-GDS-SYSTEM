<?php
/**
 * Local Login Authentication
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles local authentication using school_id + password.
 * 
 * Authentication Flow:
 * 1. User submits school_id and password
 * 2. System verifies password using password_verify()
 * 3. System checks USER.status is "active"
 * 4. System checks login_provider is "local" (security rule)
 * 5. Session is created on success
 * 
 * POST Parameters:
 * - school_id: School ID (e.g., 202101676)
 * - password: Plain text password
 * 
 * Response: JSON
 * {
 *   "success": true/false,
 *   "message": "Status message",
 *   "user": { user data } // on success
 * }
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';

// Set response header to JSON
header('Content-Type: application/json');

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'user' => null
];

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method. Use POST.';
    echo json_encode($response);
    exit();
}

// Get POST data
$school_id = isset($_POST['school_id']) ? trim($_POST['school_id']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

// Validate input
if (empty($school_id)) {
    $response['message'] = 'School ID is required.';
    echo json_encode($response);
    exit();
}

if (empty($password)) {
    $response['message'] = 'Password is required.';
    echo json_encode($response);
    exit();
}

try {
    // Initialize User model
    $userModel = new User();
    
    if (!$userModel->hasDbConnection()) {
        $response['message'] = 'Could not connect to MySQL. Configure config/database.local.php on the server.';
        if (defined('BC_RESERVA_DEBUG') && BC_RESERVA_DEBUG === true) {
            $detail = Database::getLastConnectionError();
            if ($detail !== null && $detail !== '') {
                $response['message'] .= ' ' . $detail;
            }
        }
        echo json_encode($response);
        exit();
    }
    
    // Verify password (this method checks login_provider internally)
    $user = $userModel->verifyPassword($school_id, $password);
    
    if (!$user) {
        $response['message'] = 'Invalid school ID or password.';
        echo json_encode($response);
        exit();
    }
    
    // Security check: Verify user status is "active"
    if ($user['status'] !== 'active') {
        // Check if account is not verified (inactive due to OTP not verified)
        if (isset($user['email_verified']) && !$user['email_verified'] && $user['status'] === 'inactive') {
            $response['message'] = 'Email not verified. Please check your email for the verification code or contact support.';
        } else {
            $response['message'] = 'Account is not active. Please contact administrator.';
        }
        echo json_encode($response);
        exit();
    }
    
    // Security check: Verify email is verified (for local login)
    if (isset($user['email_verified']) && !$user['email_verified']) {
        $response['message'] = 'Email not verified. Please verify your email address before logging in.';
        echo json_encode($response);
        exit();
    }
    
    if (!User::allowsLocalPasswordLogin($user['login_provider'] ?? null)) {
        $response['message'] = 'This account uses social login. Please use the appropriate login method.';
        echo json_encode($response);
        exit();
    }
    
    // Set authentication session
    setAuthSession($user);
    
    // Prepare success response
    $response['success'] = true;
    $response['message'] = 'Login successful.';
    $response['user'] = [
        'user_id' => $user['user_id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'login_provider' => $user['login_provider']
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    // Handle exceptions
    $response['message'] = 'An error occurred during authentication: ' . $e->getMessage();
    echo json_encode($response);
    exit();
}
?>

