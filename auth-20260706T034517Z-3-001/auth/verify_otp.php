<?php
/**
 * OTP Verification Page
 * BC-RESERVA – GDS Booking Simulator
 *
 * Allows users to verify their email address using OTP code.
 * Users are redirected here after registration.
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Otp.php';
require_once __DIR__ . '/../lib/EmailHelper.php';

// If already logged in, redirect to appropriate dashboard
if (isAuthenticated()) {
    $userRole = getCurrentUser()['role'];
    if ($userRole === 'admin' || $userRole === 'super_admin') {
        header('Location: ' . app_url('admin/dashboard.php'));
    } elseif ($userRole === 'faculty') {
        header('Location: ' . app_url('faculty/dashboard.php'));
    } else {
        header('Location: ' . app_url('student/dashboard.php'));
    }
    exit();
}

// Get mobile number, email, and OTP delivery method from query parameter or session
$mobile = isset($_GET['mobile']) ? trim($_GET['mobile']) : '';
$email = isset($_GET['email']) ? trim($_GET['email']) : '';
if ($email !== '') {
    $email = EmailHelper::normalizeForUniqueness($email);
}
$otp_via = isset($_GET['otp_via']) ? trim($_GET['otp_via']) : '';

// Initialize variables
$error = isset($_GET['error']) ? trim($_GET['error']) : '';
$success = (isset($_GET['resent']) && $_GET['resent'] === '1') ? 'A new verification code has been sent.' : '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp_code = isset($_POST['otp_code']) ? trim($_POST['otp_code']) : '';
    $mobile = isset($_POST['mobile']) ? trim($_POST['mobile']) : $mobile;
    $email = isset($_POST['email']) ? trim($_POST['email']) : $email;
    if ($email !== '') {
        $email = EmailHelper::normalizeForUniqueness($email);
    }
    $otp_via = isset($_POST['otp_via']) ? trim($_POST['otp_via']) : $otp_via;
    
    if (empty($email) && empty($mobile)) {
        $error = 'Email or mobile number is required.';
    } elseif (empty($otp_code)) {
        $error = 'OTP code is required.';
    } elseif (!preg_match('/^[0-9]{6}$/', $otp_code)) {
        $error = 'Please enter a valid 6-digit OTP code.';
    } else {
        try {
            $otpModel = new Otp();
            
            // Verify OTP by email (account doesn't exist yet)
            if ($otpModel->verifyByEmail($email, $otp_code)) {
                // OTP is valid, now create the account
                if (isset($_SESSION['pending_registration'])) {
                    $pendingData = $_SESSION['pending_registration'];
                    
                    // Double-check email matches (canonical form)
                    $pendingEmail = EmailHelper::normalizeForUniqueness($pendingData['email'] ?? '');
                    if ($pendingEmail === $email && $pendingData['otp_code'] === $otp_code) {
                        $userModel = new User();
                        if ($userModel->readByEmail($email)) {
                            $error = 'An account with this email already exists. Please log in instead.';
                            unset($_SESSION['pending_registration']);
                        } else {
                        
                        // Create new user account
                        $userModel->name = $pendingData['name'];
                        $userModel->school_id = $pendingData['school_id'];
                        $userModel->email = $pendingData['email'];
                        $userModel->mobile_number = $pendingData['mobile_number'];
                        $userModel->email_verified = true; // Verified via OTP
                        $userModel->password = $pendingData['password']; // Will be hashed by User model's create() method
                        $userModel->role = 'student'; // Default role for registration
                        $userModel->status = 'active'; // Active since OTP is verified
                        $userModel->login_provider = 'local'; // Local registration uses local provider
                        
                        // Create user account
                        if ($userModel->create()) {
                            $newUserId = $userModel->user_id;
                            
                            // Log successful registration and OTP verification
                            try {
                                require_once __DIR__ . '/../lib/LogHelper.php';
                                LogHelper::logOTPVerification($email, true, $newUserId);
                                LogHelper::logRegistration($email, true, $newUserId);
                            } catch (Exception $e) {
                                error_log('Failed to log registration: ' . $e->getMessage());
                            }
                            
                            // Clear pending registration data from session
                            unset($_SESSION['pending_registration']);
                            
                            // Success - redirect to homepage
                            header('Location: ' . app_url('index.php?verified=success&message=' . rawurlencode('Account created successfully! Please login.')));
                            exit();
                        } else {
                            $error = 'Failed to create account. Please try again or contact support.';
                            error_log('Failed to create user account after OTP verification for email: ' . $email);
                        }
                        }
                    } else {
                        $error = 'Verification failed. Please try registering again.';
                        unset($_SESSION['pending_registration']);
                    }
                } else {
                    $error = 'Session expired. Please try registering again.';
                }
            } else {
                $error = 'Invalid or expired OTP code. Please check your ' . (isset($_SESSION['pending_registration']['otp_via']) && $_SESSION['pending_registration']['otp_via'] === 'email' ? 'email' : 'SMS') . ' and try again.';
                
                // Log failed OTP verification
                try {
                    require_once __DIR__ . '/../lib/LogHelper.php';
                    LogHelper::logOTPVerification($email, false, null);
                } catch (Exception $e) {
                    error_log('Failed to log OTP verification failure: ' . $e->getMessage());
                }
            }
        } catch (Exception $e) {
            $error = 'An error occurred during verification. Please try again.';
            error_log('OTP verification error: ' . $e->getMessage());
        }
    }
}

// If no mobile or email provided, check session
if (empty($mobile) && empty($email)) {
    if (isset($_SESSION['pending_registration'])) {
        $pendingData = $_SESSION['pending_registration'];
        $mobile = $pendingData['mobile_number'] ?? '';
        $email = $pendingData['email'] ?? '';
    } else {
        header('Location: ' . app_url('auth/register.php'));
        exit();
    }
}

// Get email from session if not in URL
if (empty($email) && isset($_SESSION['pending_registration'])) {
    $email = $_SESSION['pending_registration']['email'] ?? '';
}

// Get mobile from session if not in URL
if (empty($mobile) && isset($_SESSION['pending_registration'])) {
    $mobile = $_SESSION['pending_registration']['mobile_number'] ?? '';
}

// OTP delivery: email or sms (for display message)
if (empty($otp_via) && isset($_SESSION['pending_registration']['otp_via'])) {
    $otp_via = $_SESSION['pending_registration']['otp_via'];
}
$otpViaEmail = ($otp_via === 'email');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Mobile - BC-RESERVA</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Custom styles if needed */
    </style>
</head>
<body class="bg-gradient-to-br from-[#800000] via-[#6b1111] to-[#4a0f0f] min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl p-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">BC-RESERVA</h1>
            <p class="text-gray-600">GDS Booking Simulator</p>
            <p class="text-sm text-gray-500 mt-2">Mobile Verification</p>
        </div>

        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
                <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Success Message -->
        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="alert">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <!-- Info Message -->
        <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded mb-4">
            <p class="text-sm">
                <strong>Verification code sent!</strong><br>
                <?php if ($otpViaEmail): ?>
                Please check your email <strong><?php echo htmlspecialchars($email); ?></strong> for the 6-digit verification code.
                <?php else: ?>
                Please check your SMS to mobile number <strong><?php echo htmlspecialchars($mobile); ?></strong> for the 6-digit verification code.
                <?php endif; ?>
                The code will expire in 5 minutes.
            </p>
        </div>

        <!-- OTP Verification Form -->
        <form method="POST" action="" class="space-y-4" autocomplete="off">
            <!-- Hidden fields -->
            <input type="hidden" name="mobile" value="<?php echo htmlspecialchars($mobile); ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <input type="hidden" name="otp_via" value="<?php echo htmlspecialchars($otp_via); ?>">

            <!-- OTP Code Field -->
            <div>
                <label for="otp_code" class="block text-gray-700 text-sm font-bold mb-2">
                    Verification Code <span class="text-red-500">*</span>
                </label>
                <input 
                    type="text" 
                    id="otp_code" 
                    name="otp_code" 
                    required
                    maxlength="6"
                    pattern="[0-9]{6}"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000] text-center text-2xl tracking-widest"
                    placeholder="000000"
                    autocomplete="off"
                >
                <p class="text-xs text-gray-500 mt-1">Enter the 6-digit code sent to your <?php echo $otpViaEmail ? 'email' : 'mobile number via SMS'; ?>.</p>
            </div>

            <!-- Submit Button -->
            <button 
                type="submit"
                    class="w-full bg-[#800000] hover:bg-[#660000] text-white font-bold py-3 px-4 rounded-lg transition duration-200 mt-6"
            >
                Verify & Create Account
            </button>
        </form>

        <!-- Resend OTP Link -->
        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Didn't receive the code? 
                <a href="<?php echo htmlspecialchars(app_url('auth/resend_otp.php?' . http_build_query(['mobile' => $mobile, 'email' => $email, 'otp_via' => $otp_via]))); ?>" class="text-[#800000] hover:text-[#660000] font-semibold">
                    Resend Code
                </a>
            </p>
        </div>

        <!-- Link to Registration -->
        <div class="mt-4 text-center">
            <p class="text-sm text-gray-600">
                <a href="<?php echo htmlspecialchars(app_url('auth/register.php')); ?>" class="text-[#800000] hover:text-[#660000]">
                    Back to Registration
                </a>
            </p>
        </div>
    </div>

    <!-- Auto-focus OTP input -->
    <script>
        document.getElementById('otp_code').focus();
    </script>
</body>
</html>
