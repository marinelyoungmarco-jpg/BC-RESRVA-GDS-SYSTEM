<?php
/**
 * Session Configuration and Helper Functions
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Provides session management utilities for authentication.
 * All authentication methods use this unified session handler.
 */

/**
 * Start session if not already started
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Set authenticated user session
 * @param array $user User data array (without password)
 * @return void
 */
function setAuthSession($user) {
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_status'] = $user['status'];
    $_SESSION['login_provider'] = $user['login_provider'] ?? 'local';
    $_SESSION['authenticated'] = true;
    $_SESSION['login_time'] = time();
    
    // Log user login (must not break login: catch Error/TypeError on PHP 8+ too)
    try {
        require_once __DIR__ . '/../lib/LogHelper.php';
        LogHelper::logLogin($user['user_id'], $user['role'], $user['login_provider'] ?? 'local');
    } catch (Throwable $e) {
        error_log('Failed to log user login: ' . $e->getMessage());
    }
}

/**
 * Clear authentication session (logout)
 * @return void
 */
function clearAuthSession() {
    // Log user logout before clearing session
    if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
        try {
            require_once __DIR__ . '/../lib/LogHelper.php';
            LogHelper::logLogout($_SESSION['user_id'], $_SESSION['user_role']);
        } catch (Throwable $e) {
            error_log('Failed to log user logout: ' . $e->getMessage());
        }
    }
    
    $_SESSION = array();
    
    // Delete session cookie if exists
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Check if user is authenticated
 * @return bool True if authenticated, false otherwise
 */
function isAuthenticated() {
    return isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
}

/**
 * Get current authenticated user ID
 * @return int|null User ID or null if not authenticated
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current authenticated user data
 * @return array|null User data or null if not authenticated
 */
function getCurrentUser() {
    if (!isAuthenticated()) {
        return null;
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role' => $_SESSION['user_role'],
        'status' => $_SESSION['user_status'],
        'login_provider' => $_SESSION['login_provider'] ?? 'local'
    ];
}

/**
 * Require authentication - redirect to login if not authenticated
 * @param string $loginUrl Login page URL (default: 'index.php')
 * @return void
 */
function requireAuth($loginUrl = 'index.php') {
    if (!isAuthenticated()) {
        header("Location: " . $loginUrl);
        exit();
    }
}

/**
 * Require specific role - redirect if user doesn't have required role
 * @param string|array $requiredRoles Single role or array of allowed roles
 * @param string $redirectUrl URL to redirect to if unauthorized
 * @return void
 */
function requireRole($requiredRoles, $redirectUrl = 'unauthorized.php') {
    requireAuth();
    
    $userRole = $_SESSION['user_role'] ?? null;
    $allowedRoles = is_array($requiredRoles) ? $requiredRoles : [$requiredRoles];
    
    if (!in_array($userRole, $allowedRoles)) {
        header("Location: " . $redirectUrl);
        exit();
    }
}
?>

