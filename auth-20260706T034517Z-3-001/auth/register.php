<?php
/**
 * Student Registration Page
 * BC-RESERVA – GDS Booking Simulator
 *
 * Allows new students to create accounts with:
 * - Last name, first name, middle name (separate fields), email, password (with confirmation)
 * - Email uniqueness validation
 * - Password hashing using password_hash()
 * - Default role='student', status='active', login_provider='local'
 * - Redirects to login page after successful registration
 *
 * Security Features:
 * - Prepared statements for all database queries
 * - Input validation (empty fields, email format)
 * - Password confirmation matching
 * - Email uniqueness check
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
require_once __DIR__ . '/../lib/SMSService.php';
require_once __DIR__ . '/../lib/EmailService.php';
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

// Check if website is closed
require_once __DIR__ . '/../models/Settings.php';
$settingsModel = new Settings();
if (!$settingsModel->isWebsiteOpen()) {
    $maintenanceMessage = $settingsModel->getMaintenanceMessage();
    // Show maintenance page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Registration Closed - BC-RESERVA</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
        <div class="max-w-md w-full bg-white rounded-lg shadow-lg p-8 text-center">
            <div class="mb-6">
                <div class="text-6xl mb-4">🔒</div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">BC-RESERVA</h1>
                <p class="text-gray-600">GDS Booking Simulator</p>
            </div>
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <h2 class="text-xl font-bold text-red-800 mb-2">Registration Currently Closed</h2>
                <p class="text-red-700"><?php echo htmlspecialchars($maintenanceMessage); ?></p>
            </div>
            <p class="text-sm text-gray-500 mb-4">New registrations are not available at this time.</p>
            <a href="<?php echo htmlspecialchars(app_url('index.php')); ?>" class="text-indigo-600 hover:text-indigo-800 font-semibold">
                Back to Home
            </a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Initialize variables
$error = '';
$success = '';
$formData = [
    'last_name' => '',
    'first_name' => '',
    'middle_name' => '',
    'suffix' => '',
    'school_id' => '',
    'email' => '',
    'mobile_number' => '',
    'sim_card' => '',
    'use_email_otp' => false
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data and trim whitespace
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    $middle_name = isset($_POST['middle_name']) ? trim($_POST['middle_name']) : '';
    $suffix = isset($_POST['suffix']) ? trim($_POST['suffix']) : '';
    $school_id = isset($_POST['school_id']) ? trim($_POST['school_id']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $mobile_number = isset($_POST['mobile_number']) ? trim($_POST['mobile_number']) : '';
    $sim_card = isset($_POST['sim_card']) ? trim($_POST['sim_card']) : '';
    $use_email_otp = isset($_POST['use_email_otp']) && $_POST['use_email_otp'] === '1';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    
    // Store form data for re-display on error
    $formData['last_name'] = htmlspecialchars($last_name);
    $formData['first_name'] = htmlspecialchars($first_name);
    $formData['middle_name'] = htmlspecialchars($middle_name);
    $formData['suffix'] = htmlspecialchars($suffix);
    $formData['school_id'] = htmlspecialchars($school_id);
    $formData['email'] = htmlspecialchars($email);
    $formData['mobile_number'] = htmlspecialchars($mobile_number);
    $formData['sim_card'] = htmlspecialchars($sim_card);
    $formData['use_email_otp'] = $use_email_otp;
    
    // Build full name for storage (LastName, FirstName MiddleName Suffix)
    $name = trim($last_name . ', ' . $first_name . ($middle_name !== '' ? ' ' . $middle_name : '') . ($suffix !== '' ? ' ' . $suffix : ''));
    
    // Validate input fields
    if (empty($last_name)) {
        $error = 'Last name is required.';
    } elseif (empty($first_name)) {
        $error = 'First name is required.';
    } elseif (empty($school_id)) {
        $error = 'School ID is required.';
    } elseif (empty($email)) {
        $error = 'Email is required for account verification.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $email = EmailHelper::normalizeForUniqueness($email);
        $formData['email'] = htmlspecialchars($email);
    }
    if ($error === '') {
        if (empty($mobile_number)) {
            $error = 'Mobile number is required.';
        } elseif (empty($sim_card)) {
            $error = 'Please select your SIM / mobile network.';
        } else {
            // Only +63 (Philippines) acceptable. Normalize: 9xxxxxxxxx → +639xxxxxxxxx
            $mobile_normalized = preg_replace('/[\s\-\(\)]/', '', trim($mobile_number));
            if (preg_match('/^9\d{9}$/', $mobile_normalized)) {
                $mobile_number = '+63' . $mobile_normalized;
            } elseif (preg_match('/^\+63\d{9,10}$/', $mobile_normalized)) {
                $mobile_number = $mobile_normalized;
            } else {
                $error = 'Only Philippines (+63) numbers are accepted. Use +639123456789 or 9123456789.';
            }
        }
    }
    if ($error === '') {
        if (empty($password)) {
            $error = 'Password is required.';
        } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = 'Password must contain at least one lowercase letter.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number.';
    } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $error = 'Password must contain at least one special character (e.g., !@#$%^&*).';
    } elseif ($password !== $confirm_password) {
        // Password confirmation matching
        $error = 'Passwords do not match.';
    } else {
        // All validation passed, attempt to create user
        try {
            $userModel = new User();
            
            // Check school_id uniqueness
            $existingUser = $userModel->readBySchoolId($school_id);
            if ($existingUser) {
                $error = 'This school ID is already registered. Please use a different school ID or try logging in.';
            } else {
                // Check email uniqueness
                $existingEmail = $userModel->readByEmail($email);
                if ($existingEmail) {
                    $error = 'This email is already registered. Please use a different email or try logging in.';
                } else {
                    // Generate 6-digit OTP BEFORE creating account
                    $otpCode = Otp::generateCode(6);
                    
                    // Set expiration time (5 minutes from now)
                    $expirationTime = date('Y-m-d H:i:s', strtotime('+5 minutes'));
                    
                    // Create OTP record (without user_id, account doesn't exist yet)
                    $otpModel = new Otp();
                    $otpModel->otp_code = $otpCode;
                    $otpModel->purpose = 'registration';
                    $otpModel->expiration_time = $expirationTime;
                    $otpModel->user_id = null; // No user_id yet
                    $otpModel->email = $email;
                    
                    // Log OTP creation attempt
                    error_log('Creating OTP: code=' . $otpCode . ', email=' . $email . ', purpose=registration');
                    
                    if ($otpModel->create()) {
                        error_log('OTP created successfully with ID: ' . $otpModel->otp_id);
                        
                        // Log OTP generation
                        try {
                            require_once __DIR__ . '/../lib/LogHelper.php';
                            LogHelper::logOTPVerification($email, false, null); // OTP sent, not yet verified
                        } catch (Exception $e) {
                            error_log('Failed to log OTP generation: ' . $e->getMessage());
                        }
                        
                        // User-selected OTP channel
                        $sendOtpViaEmail = $use_email_otp;
                        
                        $otpSent = false;
                        $otpError = '';
                        
                        if ($sendOtpViaEmail) {
                            // Send OTP via email
                            try {
                                EmailService::init();
                                $otpSent = EmailService::sendOTP($email, $otpCode);
                                if (!$otpSent) {
                                    $otpError = 'Failed to send verification code to your email. Please check your email address and try again.';
                                    error_log('Email OTP sending failed for: ' . $email);
                                }
                            } catch (Exception $emailException) {
                                $otpError = 'Failed to send verification email: ' . $emailException->getMessage();
                                error_log('Email OTP exception: ' . $emailException->getMessage());
                                $otpSent = false;
                            }
                        } else {
                            // Send OTP via SMS
                            try {
                                SMSService::init();
                                $otpSent = SMSService::sendOTP($mobile_number, $otpCode);
                                if (!$otpSent) {
                                    $smsConfig = require __DIR__ . '/../config/sms_config.php';
                                    if (!$smsConfig['enabled']) {
                                        $otpError = 'SMS service is disabled. Please contact support.';
                                    } else {
                                        $otpError = 'Failed to send verification SMS. Please check your mobile number format (e.g., +639123456789) and try again.';
                                    }
                                    error_log('SMS sending failed for mobile: ' . $mobile_number);
                                }
                            } catch (Exception $smsException) {
                                $otpError = 'Failed to send verification SMS: ' . $smsException->getMessage();
                                error_log('SMS sending exception: ' . $smsException->getMessage());
                                $otpSent = false;
                            }
                        }
                        
                        if ($otpSent) {
                            // Store registration data in session temporarily (name = "LastName, FirstName MiddleName")
                            $_SESSION['pending_registration'] = [
                                'name' => $name,
                                'last_name' => $last_name,
                                'first_name' => $first_name,
                                'middle_name' => $middle_name,
                                'suffix' => $suffix,
                                'school_id' => $school_id,
                                'email' => $email,
                                'mobile_number' => $mobile_number,
                                'password' => $password,
                                'otp_code' => $otpCode,
                                'expiration_time' => $expirationTime,
                                'otp_via' => $sendOtpViaEmail ? 'email' : 'sms',
                                'use_email_otp' => $use_email_otp
                            ];
                            
                            header('Location: ' . app_url(
                                'auth/verify_otp.php?' . http_build_query([
                                    'mobile' => $mobile_number,
                                    'email' => $email,
                                    'otp_via' => ($sendOtpViaEmail ? 'email' : 'sms'),
                                ])
                            ));
                            exit();
                        } else {
                            $error = !empty($otpError) ? $otpError : ($sendOtpViaEmail ? 'Failed to send verification email.' : 'Failed to send verification SMS. Please try again.');
                        }
                    } else {
                        $error = 'Failed to generate verification code. Please try again.';
                        error_log('OTP creation failed for email: ' . $email);
                        error_log('Make sure the database migration has been run: sql/migration_add_otp_verification_fields.sql');
                    }
                }
            }
        } catch (PDOException $e) {
            // Database error handling
            $error = 'A database error occurred. Please try again later.';
            // Log error for debugging (in production, log to file instead of displaying)
            error_log('Registration error: ' . $e->getMessage());
        } catch (Exception $e) {
            // General error handling
            $error = 'An error occurred during registration. Please try again.';
            error_log('Registration error: ' . $e->getMessage());
        }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - BC-RESERVA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full bg-white rounded-lg shadow-lg">
        <div class="px-8 py-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Create Account</h2>
                
                <div>
                    <!-- Error Message -->
                    <?php if ($error): ?>
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 text-sm">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Success Message -->
                    <?php if ($success): ?>
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 text-sm">
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Registration Form -->
                    <form method="POST" action="" class="space-y-4" id="registerForm" autocomplete="off">
                        <!-- Last Name Field -->
                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                                Last Name <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="last_name" 
                                name="last_name" 
                                value="<?php echo htmlspecialchars($formData['last_name']); ?>"
                                required
                                maxlength="100"
                                autocomplete="off"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                placeholder="Enter your last name"
                            >
                        </div>

                        <!-- First Name Field -->
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                                First Name <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="first_name" 
                                name="first_name" 
                                value="<?php echo htmlspecialchars($formData['first_name']); ?>"
                                required
                                maxlength="100"
                                autocomplete="off"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                placeholder="Enter your first name"
                            >
                        </div>

                        <!-- Middle Name Field -->
                        <div>
                            <label for="middle_name" class="block text-sm font-medium text-gray-700 mb-2">
                                Middle Name
                            </label>
                            <input 
                                type="text" 
                                id="middle_name" 
                                name="middle_name" 
                                value="<?php echo htmlspecialchars($formData['middle_name']); ?>"
                                maxlength="100"
                                autocomplete="off"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                placeholder="Enter your middle name (optional)"
                            >
                        </div>

                        <!-- Suffix Field -->
                        <div>
                            <label for="suffix" class="block text-sm font-medium text-gray-700 mb-2">
                                Suffix
                            </label>
                            <select 
                                id="suffix" 
                                name="suffix" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            >
                                <?php
                                $suffixOptions = ['' => 'None', 'Jr.' => 'Jr.', 'Sr.' => 'Sr.', 'II' => 'II', 'III' => 'III', 'IV' => 'IV', 'V' => 'V'];
                                foreach ($suffixOptions as $value => $label):
                                    $selected = (isset($formData['suffix']) && $formData['suffix'] === $value) ? ' selected' : '';
                                ?>
                                <option value="<?php echo htmlspecialchars($value); ?>"<?php echo $selected; ?>><?php echo htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- School ID Field -->
                        <div>
                            <label for="school_id" class="block text-sm font-medium text-gray-700 mb-2">
                                School ID <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                id="school_id" 
                                name="school_id" 
                                value="<?php echo htmlspecialchars($formData['school_id']); ?>"
                                required
                                autocomplete="off"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                placeholder="Enter your school ID"
                            >
                            <p class="text-xs text-gray-500 mt-1">Any format accepted; no minimum length.</p>
                        </div>

                        <!-- Email Field -->
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                Email Address <span class="text-red-500">*</span>
                            </label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="<?php echo htmlspecialchars($formData['email']); ?>"
                                required
                                maxlength="255"
                                autocomplete="off"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                placeholder="Enter your email address"
                            >
                        </div>

                        <!-- Mobile Number Field (Philippines +63 only) -->
                        <div>
                            <label for="mobile_number" class="block text-sm font-medium text-gray-700 mb-2">
                                Mobile Number <span class="text-red-500">*</span>
                            </label>
                            <div class="flex">
                                <span class="inline-flex items-center px-3 py-2 rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 text-gray-700 text-sm">+63</span>
                                <input 
                                    type="tel" 
                                    id="mobile_number" 
                                    name="mobile_number" 
                                    value="<?php echo htmlspecialchars(preg_replace('/^\+63/', '', $formData['mobile_number'] ?? '')); ?>"
                                    required
                                    maxlength="11"
                                    pattern="[0-9]{10,11}"
                                    autocomplete="off"
                                    class="w-full px-4 py-2 rounded-r-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                    placeholder="9123456789"
                                >
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Philippines only. Enter 10 digits (e.g. 9123456789).</p>
                        </div>

                        <!-- SIM / Mobile network (TNT, Smart, Sun → OTP via email) -->
                        <div>
                            <label for="sim_card" class="block text-sm font-medium text-gray-700 mb-2">
                                SIM / Mobile network <span class="text-red-500">*</span>
                            </label>
                            <select 
                                id="sim_card" 
                                name="sim_card" 
                                required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            >
                                <option value="">Select your SIM</option>
                                <option value="globe"<?php echo (isset($formData['sim_card']) && $formData['sim_card'] === 'globe') ? ' selected' : ''; ?>>Globe</option>
                                <option value="smart"<?php echo (isset($formData['sim_card']) && $formData['sim_card'] === 'smart') ? ' selected' : ''; ?>>Smart</option>
                                <option value="tnt"<?php echo (isset($formData['sim_card']) && $formData['sim_card'] === 'tnt') ? ' selected' : ''; ?>>TNT</option>
                                <option value="sun"<?php echo (isset($formData['sim_card']) && $formData['sim_card'] === 'sun') ? ' selected' : ''; ?>>Sun</option>
                                <option value="other"<?php echo (isset($formData['sim_card']) && $formData['sim_card'] === 'other') ? ' selected' : ''; ?>>Other</option>
                            </select>
                        </div>

                        <!-- OTP Delivery Preference -->
                        <div class="flex items-start gap-3">
                            <input
                                type="checkbox"
                                id="use_email_otp"
                                name="use_email_otp"
                                value="1"
                                <?php echo !empty($formData['use_email_otp']) ? 'checked' : ''; ?>
                                class="mt-1 h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500"
                            >
                            <label for="use_email_otp" class="text-sm text-gray-700">
                                Send OTP to my email address instead of SMS.
                            </label>
                        </div>

                        <!-- Password Field -->
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                Password <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    required
                                    minlength="8"
                                    autocomplete="off"
                                    class="w-full px-4 py-2 pr-10 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]"
                                    placeholder="Min. 8 chars, with uppercase, lowercase, number &amp; symbol"
                                >
                                <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-gray-500 hover:text-gray-700 focus:outline-none" onclick="var i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.querySelector('.pw-show').classList.toggle('hidden');this.querySelector('.pw-hide').classList.toggle('hidden');" aria-label="Show password">
                                    <svg class="pw-show w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <svg class="pw-hide hidden w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                                </button>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">At least 8 characters; include uppercase, lowercase, a number, and a special character (!@#$%^&*).</p>
                            <div id="passwordStrength" class="mt-1 h-1.5 rounded bg-gray-200 overflow-hidden hidden">
                                <div id="passwordStrengthBar" class="h-full transition-all duration-300 rounded bg-gray-300" style="width: 0%;"></div>
                            </div>
                        </div>

                        <!-- Confirm Password Field -->
                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">
                                Confirm Password <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    type="password" 
                                    id="confirm_password" 
                                    name="confirm_password" 
                                    required
                                    minlength="8"
                                    autocomplete="off"
                                    class="w-full px-4 py-2 pr-10 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]"
                                    placeholder="Re-enter your password"
                                >
                                <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-gray-500 hover:text-gray-700 focus:outline-none" onclick="var i=document.getElementById('confirm_password');i.type=i.type==='password'?'text':'password';this.querySelector('.pw-show').classList.toggle('hidden');this.querySelector('.pw-hide').classList.toggle('hidden');" aria-label="Show password">
                                    <svg class="pw-show w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <svg class="pw-hide hidden w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                                </button>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <button 
                            type="submit"
                            class="w-full bg-[#800000] hover:bg-[#660000] text-white px-4 py-2 rounded-lg font-semibold mb-4"
                        >
                            Create Account
                        </button>
                    </form>

                    <!-- Link to Login -->
                    <div class="text-center mb-4">
                        <p class="text-gray-600 text-sm">
                            Already have an account? 
                            <a href="<?php echo htmlspecialchars(app_url('index.php?openSignIn=1')); ?>" class="text-[#800000] hover:text-[#660000] font-semibold">
                                Sign In
                            </a>
                        </p>
                    </div>

                    <p class="text-xs text-gray-500 mt-6">
                        By signing in or registering, you are deemed to have agreed to the BC-RESERVA Terms and Conditions and Privacy Statement.
                    </p>
                </div>
        </div>
    </div>

    <!-- Client-side password validation & strength -->
    <script>
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('passwordStrengthBar');
        const strengthWrap = document.getElementById('passwordStrength');

        function checkPasswordStrength(pw) {
            let score = 0;
            if (pw.length >= 8) score += 1;
            if (pw.length >= 12) score += 1;
            if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) score += 1;
            if (/[0-9]/.test(pw)) score += 1;
            if (/[^A-Za-z0-9]/.test(pw)) score += 1;
            return score; // 0-5
        }

        function updateStrengthBar(score) {
            const pct = score * 20;
            strengthWrap.classList.remove('hidden');
            strengthBar.style.width = pct + '%';
            strengthBar.classList.remove('bg-red-500', 'bg-yellow-500', 'bg-green-500');
            if (score <= 2) strengthBar.classList.add('bg-red-500');
            else if (score <= 4) strengthBar.classList.add('bg-yellow-500');
            else strengthBar.classList.add('bg-green-500');
        }

        if (passwordInput && strengthBar && strengthWrap) {
            passwordInput.addEventListener('input', function() {
                const s = checkPasswordStrength(this.value);
                updateStrengthBar(s);
            });
        }

        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match. Please try again.');
                document.getElementById('confirm_password').focus();
                return false;
            }
            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long.');
                return false;
            }
            if (!/[A-Z]/.test(password)) {
                e.preventDefault();
                alert('Password must contain at least one uppercase letter.');
                return false;
            }
            if (!/[a-z]/.test(password)) {
                e.preventDefault();
                alert('Password must contain at least one lowercase letter.');
                return false;
            }
            if (!/[0-9]/.test(password)) {
                e.preventDefault();
                alert('Password must contain at least one number.');
                return false;
            }
            if (!/[^A-Za-z0-9]/.test(password)) {
                e.preventDefault();
                alert('Password must contain at least one special character (e.g., !@#$%^&*).');
                return false;
            }
        });

        function openSignInModal() {
            window.location.href = <?php echo json_encode(app_url('index.php')); ?>;
        }
    </script>
</body>
</html>
