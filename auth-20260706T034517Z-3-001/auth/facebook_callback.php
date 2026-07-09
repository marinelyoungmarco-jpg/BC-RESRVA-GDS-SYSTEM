<?php
/**
 * Facebook OAuth Callback
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles Facebook OAuth callback and authenticates user.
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
$facebookConfig = $oauthConfig['facebook'];

// Verify state token (CSRF protection)
$state = $_GET['state'] ?? '';
if (empty($state) || !isset($_SESSION['facebook_oauth_state']) || $state !== $_SESSION['facebook_oauth_state']) {
    header('Location: ' . app_url('index.php?error=' . rawurlencode('Invalid OAuth state. Please try again.')));
    exit();
}

// Clear state from session
unset($_SESSION['facebook_oauth_state']);

// Check for error from Facebook
if (isset($_GET['error'])) {
    header('Location: ' . app_url('index.php?error=' . urlencode($_GET['error_description'] ?? $_GET['error'])));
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
    $tokenUrl = 'https://graph.facebook.com/v18.0/oauth/access_token';
    $tokenData = [
        'client_id' => $facebookConfig['app_id'],
        'client_secret' => $facebookConfig['app_secret'],
        'redirect_uri' => $facebookConfig['redirect_uri'],
        'code' => $code
    ];
    
    $ch = curl_init($tokenUrl . '?' . http_build_query($tokenData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    
    $tokenResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError || $httpCode !== 200) {
        error_log('Facebook OAuth token exchange failed: ' . $tokenResponse);
        // Fallback to simulated login
        header('Location: ' . app_url('auth/facebook_simulated.php'));
        exit();
    }
    
    $tokenData = json_decode($tokenResponse, true);
    $accessToken = $tokenData['access_token'] ?? null;
    
    if (empty($accessToken)) {
        error_log('Facebook OAuth: No access token received');
        header('Location: ' . app_url('auth/facebook_simulated.php'));
        exit();
    }
    
    // Get user info from Facebook
    $userInfoUrl = 'https://graph.facebook.com/v18.0/me?fields=id,name,email&access_token=' . urlencode($accessToken);
    
    $ch = curl_init($userInfoUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    
    $userInfoResponse = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        error_log('Facebook user info fetch failed: ' . $userInfoResponse);
        header('Location: ' . app_url('auth/facebook_simulated.php'));
        exit();
    }
    
    $userInfo = json_decode($userInfoResponse, true);
    $email = trim($userInfo['email'] ?? '');
    if ($email !== '') {
        $email = EmailHelper::normalizeForUniqueness($email);
    }
    $name = trim($userInfo['name'] ?? '');
    $fb_id = $userInfo['id'] ?? '';
    
    if (empty($name)) {
        $name = 'Facebook User';
    }
    
    // If we have email, check for existing user
    $userModel = new User();
    $existingUser = null;
    if (!empty($email)) {
        $existingUser = $userModel->readByEmail($email);
    }
    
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
    
    // New user (student): redirect to complete registration (no OTP, no password)
    // Email may be empty if Facebook did not return it (e.g. when not requesting email scope)
    $_SESSION['facebook_pending_registration'] = [
        'email' => $email,
        'name' => $name,
        'fb_id' => $fb_id
    ];
    header('Location: ' . app_url('auth/register_facebook.php'));
    exit();
    
} catch (Exception $e) {
    error_log('Facebook OAuth error: ' . $e->getMessage());
    header('Location: ' . app_url('index.php?error=' . rawurlencode('An error occurred during authentication')));
    exit();
}
?>
