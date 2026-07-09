<?php
/**
 * Google OAuth Callback
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles Google OAuth callback and authenticates user.
 */

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../lib/EmailHelper.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$oauthConfig = require __DIR__ . '/../config/oauth_config.php';
$googleConfig = $oauthConfig['google'];

// Verify state token (CSRF protection)
$state = $_GET['state'] ?? '';
if (empty($state) || !isset($_SESSION['google_oauth_state']) || $state !== $_SESSION['google_oauth_state']) {
    header('Location: ' . app_url('index.php?error=' . rawurlencode('Invalid OAuth state. Please try again.')));
    exit();
}

// Clear state from session
unset($_SESSION['google_oauth_state']);

// Check for error from Google
if (isset($_GET['error'])) {
    header('Location: ' . app_url('index.php?error=' . urlencode($_GET['error'])));
    exit();
}

// Get authorization code
$code = $_GET['code'] ?? '';
if (empty($code)) {
    header('Location: ' . app_url('index.php?error=' . rawurlencode('Authorization code not received')));
    exit();
}

try {
    // Exchange authorization code for access token
    $tokenUrl = 'https://oauth2.googleapis.com/token';
    $tokenData = [
        'code' => $code,
        'client_id' => $googleConfig['client_id'],
        'client_secret' => $googleConfig['client_secret'],
        'redirect_uri' => $googleConfig['redirect_uri'],
        'grant_type' => 'authorization_code'
    ];
    
    $ch = curl_init($tokenUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenData));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    
    $tokenResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        error_log('Google OAuth cURL error: ' . $curlError);
        header('Location: ' . app_url('index.php?error=' . rawurlencode('Connection error during authentication. Please try again.')));
        exit();
    }
    
    if ($httpCode !== 200) {
        $errorData = json_decode($tokenResponse, true);
        $errorMsg = $errorData['error_description'] ?? $errorData['error'] ?? 'Unknown error';
        error_log('Google OAuth token exchange failed (HTTP ' . $httpCode . '): ' . $tokenResponse);
        header('Location: ' . app_url('index.php?error=' . urlencode('Authentication failed: ' . $errorMsg)));
        exit();
    }
    
    $tokenData = json_decode($tokenResponse, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('Google OAuth: Invalid JSON response: ' . $tokenResponse);
        header('Location: ' . app_url('index.php?error=' . rawurlencode('Invalid response from Google. Please try again.')));
        exit();
    }
    
    $accessToken = $tokenData['access_token'] ?? null;
    
    if (empty($accessToken)) {
        error_log('Google OAuth: No access token received. Response: ' . $tokenResponse);
        header('Location: ' . app_url('index.php?error=' . rawurlencode('Failed to obtain access token from Google')));
        exit();
    }
    
    // Get user info from Google using the newer userinfo endpoint
    $userInfoUrl = 'https://www.googleapis.com/oauth2/v2/userinfo';
    
    $ch = curl_init($userInfoUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken
    ]);
    
    $userInfoResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        error_log('Google user info cURL error: ' . $curlError);
        header('Location: ' . app_url('index.php?error=' . rawurlencode('Connection error while fetching user information')));
        exit();
    }
    
    if ($httpCode !== 200) {
        error_log('Google user info fetch failed (HTTP ' . $httpCode . '): ' . $userInfoResponse);
        header('Location: ' . app_url('index.php?error=' . rawurlencode('Failed to retrieve user information from Google')));
        exit();
    }
    
    $userInfo = json_decode($userInfoResponse, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('Google user info: Invalid JSON response: ' . $userInfoResponse);
        header('Location: ' . app_url('index.php?error=' . rawurlencode('Invalid user information received from Google')));
        exit();
    }
    
    $email = $userInfo['email'] ?? '';
    $name = $userInfo['name'] ?? '';
    
    // Fallback to constructing name from given_name and family_name
    if (empty($name) && (!empty($userInfo['given_name']) || !empty($userInfo['family_name']))) {
        $name = trim(($userInfo['given_name'] ?? '') . ' ' . ($userInfo['family_name'] ?? ''));
    }
    
    if (empty($email)) {
        error_log('Google OAuth: No email in user info: ' . json_encode($userInfo));
        header('Location: ' . app_url('index.php?error=' . rawurlencode('Could not retrieve email from Google. Please ensure you grant email permission.')));
        exit();
    }

    $email = EmailHelper::normalizeForUniqueness($email);
    
    if (empty($name)) {
        $name = $email; // Fallback to email if name is not available
    }
    
    $userModel = new User();
    $existingUser = $userModel->readByEmail($email);
    
    if ($existingUser) {
        // User exists: direct login (admin/faculty/student)
        $user = $existingUser;
        unset($user['password']);
        if ($user['status'] !== 'active') {
            header('Location: ' . app_url('index.php?error=' . rawurlencode('Account is not active. Please contact administrator.')));
            exit();
        }
        setAuthSession($user);
        if ($user['role'] === 'admin' || $user['role'] === 'super_admin') {
            header('Location: ' . app_url('admin/dashboard.php'));
        } elseif ($user['role'] === 'faculty') {
            header('Location: ' . app_url('faculty/dashboard.php'));
        } else {
            header('Location: ' . app_url('student/dashboard.php'));
        }
        exit();
    }
    
    // New user (student): redirect to complete registration (no OTP)
    $_SESSION['google_pending_registration'] = [
        'email' => $email,
        'name' => $name,
        'given_name' => $userInfo['given_name'] ?? '',
        'family_name' => $userInfo['family_name'] ?? ''
    ];
    header('Location: ' . app_url('auth/register_google.php'));
    exit();
    
} catch (Exception $e) {
    error_log('Google OAuth error: ' . $e->getMessage());
    header('Location: ' . app_url('index.php?error=' . rawurlencode('An error occurred during authentication')));
    exit();
}
?>
