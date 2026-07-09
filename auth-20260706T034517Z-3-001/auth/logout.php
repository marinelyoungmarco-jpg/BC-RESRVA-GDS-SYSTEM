<?php
/**
 * Logout Handler
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles user logout by clearing authentication session.
 * For students: account is deactivated on logout (same as when timer ends); admin must reactivate.
 * Works for all login providers (local, Google, Facebook).
 */

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/session.php';

// If current user is a student, deactivate account so they must be reactivated by admin to log in again
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isAuthenticated()) {
    $role = $_SESSION['user_role'] ?? '';
    $userId = getCurrentUserId();
    if ($role === 'student' && $userId) {
        require_once __DIR__ . '/../models/User.php';
        $userModel = new User();
        $userModel->setStatus($userId, 'inactive');
    }
}

// Clear authentication session
clearAuthSession();

// Redirect to homepage
header('Location: ' . app_url('index.php'));
exit();
?>

