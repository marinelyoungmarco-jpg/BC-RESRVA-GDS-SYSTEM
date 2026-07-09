<?php
/**
 * Admin Authentication Middleware
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Access control middleware for admin-only pages.
 * Ensures user is authenticated, active, and has admin role.
 */

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';

/**
 * Check if current user is admin and active
 * Redirects to login or unauthorized page if not valid
 * @return array Current user data
 */
function requireAdminAccess() {
    // Start session if not started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Check if user is authenticated
    if (!isAuthenticated()) {
        header('Location: ' . app_url('index.php'));
        exit();
    }
    
    // Get current user data
    $currentUser = getCurrentUser();
    
    if (!$currentUser) {
        // Session exists but user data is invalid
        clearAuthSession();
        header('Location: ' . app_url('index.php'));
        exit();
    }
    
    // Check if user has admin or super_admin role
    if ($currentUser['role'] !== 'admin' && $currentUser['role'] !== 'super_admin') {
        header('Location: ../unauthorized.php');
        exit();
    }
    
    // Check if user status is active
    if ($currentUser['status'] !== 'active') {
        header('Location: ../account_inactive.php');
        exit();
    }
    
    // Return user data for use in the page
    return $currentUser;
}

/**
 * Get current admin user ID
 * @return int|null Admin user ID or null if not valid admin
 */
function getCurrentAdminId() {
    $user = getCurrentUser();
    if ($user && ($user['role'] === 'admin' || $user['role'] === 'super_admin') && $user['status'] === 'active') {
        return $user['user_id'];
    }
    return null;
}
?>

