<?php
/**
 * Log Helper
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Convenience functions for logging system activities.
 * All logs are immutable and read-only once created.
 */

require_once __DIR__ . '/../models/SystemLog.php';

class LogHelper {
    /**
     * Log user registration
     */
    public static function logRegistration($email, $success = true, $user_id = null) {
        return SystemLog::logUserRegistration($email, $success, $user_id);
    }

    /**
     * Log OTP verification
     */
    public static function logOTPVerification($email, $success = true, $user_id = null) {
        return SystemLog::logOTPVerification($email, $success, $user_id);
    }

    /**
     * Log user login
     */
    public static function logLogin($user_id, $role, $provider = 'local') {
        return SystemLog::logUserLogin($user_id, $role, $provider);
    }

    /**
     * Log user logout
     */
    public static function logLogout($user_id, $role) {
        return SystemLog::logUserLogout($user_id, $role);
    }

    /**
     * Log booking confirmation
     */
    public static function logBookingConfirmation($booking_id, $booking_type, $user_id) {
        return SystemLog::logBookingConfirmation($booking_id, $booking_type, $user_id);
    }

    /**
     * Log booking cancellation
     */
    public static function logBookingCancellation($booking_id, $booking_type, $user_id) {
        return SystemLog::logBookingCancellation($booking_id, $booking_type, $user_id);
    }

    /**
     * Log package booking creation
     */
    public static function logPackageBooking($booking_id, $user_id) {
        return SystemLog::logPackageBooking($booking_id, $user_id);
    }

    /**
     * Log e-ticket generation
     */
    public static function logETicketGeneration($booking_id, $user_id, $success = true) {
        return SystemLog::logETicketGeneration($booking_id, $user_id, $success);
    }

    /**
     * Log email sent
     */
    public static function logEmailSent($booking_id, $email, $success = true, $user_id = null) {
        return SystemLog::logEmailSent($booking_id, $email, $success, $user_id);
    }

    /**
     * Log SMS sent
     */
    public static function logSMSSent($booking_id, $phone, $success = true, $user_id = null) {
        return SystemLog::logSMSSent($booking_id, $phone, $success, $user_id);
    }

    /**
     * Log admin action
     */
    public static function logAdminAction($action, $description, $admin_id, $context = null) {
        return SystemLog::logAdminAction($action, $description, $admin_id, $context);
    }
}
?>
