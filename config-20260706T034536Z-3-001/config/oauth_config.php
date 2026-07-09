<?php
/**
 * OAuth Configuration
 * BC-RESERVA – GDS Booking Simulator
 * 
 * OAuth configuration for Google and Facebook login.
 * Use environment variables or update these values directly.
 * 
 * To get credentials:
 * - Google: https://console.cloud.google.com/apis/credentials
 *   - Create OAuth 2.0 Client ID
 *   - Add authorized redirect URI matching your deployed site, e.g.:
 *       https://yourdomain.com/auth/google_callback.php          (site in public_html root)
 *       https://yourdomain.com/BC-RESERVA/auth/google_callback.php  (site in subdirectory)
 *   - Copy Client ID and Client Secret
 *
 * Error 400: redirect_uri_mismatch — Google rejected the login because the redirect URI we send in the
 * OAuth request is not listed (character-for-character) under Authorized redirect URIs for this Client ID.
 * Fix: Google Cloud Console → APIs & Services → Credentials → your OAuth 2.0 Client → Authorized redirect URIs
 * → Add EXACTLY the URI your app uses: {http or https}://{HTTP_HOST}{path to auth/google_callback.php}
 * Examples for XAMPP in htdocs/BC-RESERVA (add each URL you actually use in the browser):
 *   http://localhost/BC-RESERVA/auth/google_callback.php
 *   http://127.0.0.1/BC-RESERVA/auth/google_callback.php
 * Live site (production): https://bcreserva.duckdns.org/
 *   Add the callback that matches your hosting layout (only one is correct):
 *   https://bcreserva.duckdns.org/auth/google_callback.php                    (app at web root)
 *   https://bcreserva.duckdns.org/BC-RESERVA/auth/google_callback.php        (app in /BC-RESERVA folder)
 *   Same paths with facebook_callback.php for Facebook Login.
 * Google Cloud Console → OAuth consent screen: add Authorized domain "duckdns.org" if prompted.
 * Production must use https:// and match your domain (with or without www — register both if needed).
 * Optional: set env GOOGLE_REDIRECT_URI to the full URI if auto-detection is wrong; set BC_RESERVA_WEB_BASE
 * if the app path is wrong (e.g. "/BC-RESERVA").
 * 
 * - Facebook: https://developers.facebook.com/apps/
 *   - Create a new app
 *   - Add Facebook Login product
 *   - Set Valid OAuth Redirect URIs to match your deployed callback URLs (same paths as Google, but facebook_callback.php)
 *   - Copy App ID and App Secret
 */

require_once __DIR__ . '/app_path.php';

// Auto-detect base URL path (matches app_url / bc_reserva_web_base)
// If app_path.php is outdated and lacks bc_reserva_https_request(), avoid fatal 500 on Hostinger.
if (function_exists('bc_reserva_https_request')) {
    $protocol = bc_reserva_https_request() ? 'https' : 'http';
} else {
    $protocol = 'http';
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $protocol = 'https';
    } else {
        $xfp = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        if (is_string($xfp) && strtolower(trim($xfp)) === 'https') {
            $protocol = 'https';
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') {
            $protocol = 'https';
        }
    }
}
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

return [
    'google' => [
        // Set your Google OAuth credentials here or use environment variables
        'client_id' => $_ENV['GOOGLE_CLIENT_ID'] ?? 'YOUR_GOOGLE_CLIENT_ID',
        'client_secret' => $_ENV['GOOGLE_CLIENT_SECRET'] ?? 'YOUR_GOOGLE_CLIENT_SECRET',
        'redirect_uri' => $_ENV['GOOGLE_REDIRECT_URI'] ?? $protocol . '://' . $host . app_url('auth/google_callback.php'),
        'enabled' => isset($_ENV['GOOGLE_OAUTH_ENABLED']) ? filter_var($_ENV['GOOGLE_OAUTH_ENABLED'], FILTER_VALIDATE_BOOLEAN) : true
    ],
    'facebook' => [
        // Set your Facebook OAuth credentials here or use environment variables
        'app_id' => $_ENV['FACEBOOK_APP_ID'] ?? 'YOUR_FACEBOOK_APP_ID',
        'app_secret' => $_ENV['FACEBOOK_APP_SECRET'] ?? 'YOUR_FACEBOOK_APP_SECRET',
        'redirect_uri' => $_ENV['FACEBOOK_REDIRECT_URI'] ?? $protocol . '://' . $host . app_url('auth/facebook_callback.php'),
        'enabled' => isset($_ENV['FACEBOOK_OAUTH_ENABLED']) ? filter_var($_ENV['FACEBOOK_OAUTH_ENABLED'], FILTER_VALIDATE_BOOLEAN) : true
    ]
];
