<?php
/**
 * Google Login Authentication
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Initiates Google OAuth 2.0 authentication flow.
 * Redirects user to Google OAuth consent screen.
 */

$oauthConfig = require __DIR__ . '/../config/oauth_config.php';
$googleConfig = $oauthConfig['google'];

// Check if Google OAuth is enabled
if (!$googleConfig['enabled']) {
    header('Location: ' . app_url('index.php?error=' . rawurlencode('Google login is currently disabled')));
    exit();
}

// Check if credentials are configured
if (empty($googleConfig['client_id']) || empty($googleConfig['client_secret']) || 
    $googleConfig['client_id'] === 'YOUR_GOOGLE_CLIENT_ID_HERE' || 
    $googleConfig['client_secret'] === 'YOUR_GOOGLE_CLIENT_SECRET_HERE') {
    // Fallback to simulated login if credentials not configured
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['oauth_provider'] = 'google';
    $_SESSION['oauth_state'] = bin2hex(random_bytes(16));
    
    // Redirect to simulated login page
    header('Location: ' . app_url('auth/google_simulated.php'));
    exit();
}

// Generate state token for CSRF protection
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$state = bin2hex(random_bytes(16));
$_SESSION['google_oauth_state'] = $state;
$_SESSION['oauth_provider'] = 'google';

// Build Google OAuth authorization URL
$params = [
    'client_id' => $googleConfig['client_id'],
    'redirect_uri' => $googleConfig['redirect_uri'],
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'access_type' => 'online',
    'prompt' => 'select_account'
];

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);

// Redirect to Google OAuth
header('Location: ' . $authUrl);
exit();
?>

