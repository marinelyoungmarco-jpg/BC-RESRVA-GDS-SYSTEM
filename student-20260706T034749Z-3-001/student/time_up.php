<?php
/**
 * Student Time Up
 * BC-RESERVA – GDS Booking Simulator
 *
 * Called when the 30-minute session timer has expired (e.g. from client redirect).
 * Deactivates the student account and shows a message. Admin must reactivate for next login.
 */

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userId = getCurrentUserId();
if ($userId && isAuthenticated()) {
    $user = getCurrentUser();
    if ($user && ($user['role'] ?? '') === 'student') {
        $userModel = new User();
        $userModel->setStatus($userId, 'inactive');
    }
    clearAuthSession();
}

header('Location: ' . app_url('account_inactive.php?time_up=1'));
exit();
