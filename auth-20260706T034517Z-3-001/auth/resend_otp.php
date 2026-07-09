<?php
/**
 * Resend OTP
 * BC-RESERVA – GDS Booking Simulator
 * Resends verification code via email or SMS based on user's SIM choice (TNT/Smart/Sun → email).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Otp.php';
require_once __DIR__ . '/../lib/SMSService.php';
require_once __DIR__ . '/../lib/EmailService.php';

$mobile = isset($_GET['mobile']) ? trim($_GET['mobile']) : '';
$email = isset($_GET['email']) ? trim($_GET['email']) : '';
$otp_via = isset($_GET['otp_via']) ? trim($_GET['otp_via']) : '';

// Must have pending registration and email
if (!isset($_SESSION['pending_registration']) || empty($_SESSION['pending_registration']['email'])) {
    header('Location: ' . app_url('auth/register.php'));
    exit;
}

$pending = &$_SESSION['pending_registration'];
$email = $email ?: $pending['email'];
$mobile = $mobile ?: ($pending['mobile_number'] ?? '');
$otp_via = $otp_via ?: ($pending['otp_via'] ?? 'sms');
$sendViaEmail = ($otp_via === 'email');

// Generate new OTP
$otpCode = Otp::generateCode(6);
$expirationTime = date('Y-m-d H:i:s', strtotime('+5 minutes'));

$otpModel = new Otp();
$otpModel->otp_code = $otpCode;
$otpModel->purpose = 'registration';
$otpModel->expiration_time = $expirationTime;
$otpModel->user_id = null;
$otpModel->email = $email;

if (!$otpModel->create()) {
    header('Location: ' . app_url('auth/verify_otp.php?' . http_build_query([
        'mobile' => $mobile,
        'email' => $email,
        'otp_via' => $otp_via,
        'error' => 'Failed to generate new code. Please try again.',
    ])));
    exit;
}

$sent = false;
if ($sendViaEmail) {
    EmailService::init();
    $sent = EmailService::sendOTP($email, $otpCode);
} else {
    SMSService::init();
    $sent = SMSService::sendOTP($mobile, $otpCode);
}

if ($sent) {
    $pending['otp_code'] = $otpCode;
    $pending['expiration_time'] = $expirationTime;
    $pending['otp_via'] = $otp_via;
    header('Location: ' . app_url('auth/verify_otp.php?' . http_build_query([
        'mobile' => $mobile,
        'email' => $email,
        'otp_via' => $otp_via,
        'resent' => '1',
    ])));
} else {
    header('Location: ' . app_url('auth/verify_otp.php?' . http_build_query([
        'mobile' => $mobile,
        'email' => $email,
        'otp_via' => $otp_via,
        'error' => $sendViaEmail ? 'Failed to resend code to your email.' : 'Failed to resend SMS. Please try again.',
    ])));
}
exit;
