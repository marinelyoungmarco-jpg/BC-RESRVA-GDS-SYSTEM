<?php
/**
 * Facebook Login Authentication
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Initiates Facebook OAuth authentication flow.
 * Redirects user to Facebook OAuth consent screen.
 */

$oauthConfig = require __DIR__ . '/../config/oauth_config.php';
$facebookConfig = $oauthConfig['facebook'];

// Check if Facebook OAuth is enabled
if (!$facebookConfig['enabled']) {
    header('Location: ' . app_url('index.php?error=' . rawurlencode('Facebook login is currently disabled')));
    exit();
}

// Check if credentials are configured
if (empty($facebookConfig['app_id']) || empty($facebookConfig['app_secret'])) {
    // Fallback to simulated login if credentials not configured
    // Store state for simulated flow
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['oauth_provider'] = 'facebook';
    $_SESSION['oauth_state'] = bin2hex(random_bytes(16));
    
    // Redirect to simulated login page
    header('Location: ' . app_url('auth/facebook_simulated.php'));
    exit();
}

// Generate state token for CSRF protection
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$state = bin2hex(random_bytes(16));
$_SESSION['facebook_oauth_state'] = $state;
$_SESSION['oauth_provider'] = 'facebook';

// Build Facebook OAuth authorization URL
// Use only public_profile to avoid "Invalid Scopes: email" (email may still be returned for some users).
// If email is not returned, the registration form will ask for it.
$params = [
    'client_id' => $facebookConfig['app_id'],
    'redirect_uri' => $facebookConfig['redirect_uri'],
    'state' => $state,
    'scope' => 'public_profile',
    'response_type' => 'code'
];

$authUrl = 'https://www.facebook.com/v18.0/dialog/oauth?' . http_build_query($params);

// Redirect to Facebook OAuth
header('Location: ' . $authUrl);
exit();
?>

