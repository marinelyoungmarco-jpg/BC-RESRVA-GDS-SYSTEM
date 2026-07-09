<?php
/**
 * Student Login Page
 * BC-RESERVA – GDS Booking Simulator
 *
 * Dedicated login page for students with email and password authentication.
 * 
 * Features:
 * - Email and password login
 * - Password verification using password_verify()
 * - Status check (only active users can login)
 * - Session management
 * - Redirects to student/dashboard.php upon successful login
 * - Error handling for inactive users and wrong credentials
 *
 * Security Features:
 * - Prepared statements for all database queries
 * - Input validation (no empty fields, valid email format)
 * - Status verification (prevents inactive users from logging in)
 * - Password verification using secure password_verify()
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

// Check if website is closed (this page is for students only, so block them)
require_once __DIR__ . '/../models/Settings.php';
$settingsModel = new Settings();
if (!$settingsModel->isWebsiteOpen()) {
    $maintenanceMessage = $settingsModel->getMaintenanceMessage();
    // Show maintenance page - students cannot login when closed
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <?php require_once __DIR__ . '/../includes/favicon_meta.php'; ?>
        <title>Login Closed - BC-RESERVA</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="bg-gradient-to-br from-[#800000] via-[#6b1111] to-[#4a0f0f] min-h-screen flex items-center justify-center p-4">
        <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl p-8 text-center">
            <div class="mb-6">
                <div class="text-6xl mb-4">🔒</div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">BC-RESERVA</h1>
                <p class="text-gray-600">GDS Booking Simulator</p>
            </div>
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <h2 class="text-xl font-bold text-red-800 mb-2">Login Currently Closed</h2>
                <p class="text-red-700"><?php echo htmlspecialchars($maintenanceMessage); ?></p>
            </div>
            <p class="text-sm text-gray-500 mb-4">Students cannot login at this time. Please check back later.</p>
            <a href="<?php echo htmlspecialchars(app_url('login.php')); ?>" class="text-[#800000] hover:text-[#660000] font-semibold">
                Main Login Page (Faculty/Admin)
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
$school_id = '';

// Check for registration success message
if (isset($_GET['registration']) && $_GET['registration'] === 'success') {
    $success = 'Registration successful! Please login with your school ID and password.';
}
// Check for password reset success
if (isset($_GET['password_reset']) && $_GET['password_reset'] === '1') {
    $success = 'Your password has been reset. You can now login with your new password.';
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data and trim whitespace
    $school_id = isset($_POST['school_id']) ? trim($_POST['school_id']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    // Validate input fields (no empty fields)
    // Accept any school ID format that registration allows (alphanumeric, hyphens, spaces; 1–50 chars)
    if (empty($school_id)) {
        $error = 'School ID is required.';
    } elseif (!preg_match('/^[A-Za-z0-9\s\-_]{1,50}$/', $school_id)) {
        $error = 'Please enter a valid school ID (letters, numbers, hyphens, or spaces; 1–50 characters).';
    } elseif (strlen($school_id) > 50) {
        $error = 'School ID is too long.';
    } elseif (empty($password)) {
        $error = 'Password is required.';
    } else {
        // All validation passed, attempt to authenticate
        try {
            $userModel = new User();
            if (!$userModel->hasDbConnection()) {
                $error = 'The server could not connect to MySQL. Ensure config/database.local.php matches Hostinger phpMyAdmin (host is usually localhost, database name, username, password).';
                if (defined('BC_RESERVA_DEBUG') && BC_RESERVA_DEBUG === true) {
                    $detail = Database::getLastConnectionError();
                    if ($detail !== null && $detail !== '') {
                        $error .= ' [' . htmlspecialchars($detail) . ']';
                    }
                }
            } else {
            // Verify password using User model's verifyPassword method
            $user = $userModel->verifyPassword($school_id, $password);
            
            if (!$user) {
                // Invalid credentials or wrong login provider
                $error = 'Invalid school ID or password. Please try again.';
            } elseif ($user['status'] !== 'active') {
                // Check if account is not verified (inactive due to OTP not verified)
                if (isset($user['email_verified']) && !$user['email_verified'] && $user['status'] === 'inactive') {
                    $error = 'Email not verified. Please check your email for the verification code or contact support.';
                } else {
                    $error = 'Your account is not active. Please contact the administrator.';
                }
            } elseif (isset($user['email_verified']) && !$user['email_verified']) {
                // Security check: Verify email is verified (for local login)
                $error = 'Email not verified. Please verify your email address before logging in.';
            } elseif (!User::allowsLocalPasswordLogin($user['login_provider'] ?? null)) {
                // Security check: Social login users should use their respective login methods
                $error = 'This account uses social login. Please use the appropriate login method.';
            } elseif ($user['role'] !== 'student') {
                // Optional: Restrict this page to students only (other roles use main login.php)
                $error = 'This login page is for students only. Please use the main login page.';
            } else {
                // All checks passed - set authentication session
                setAuthSession($user);
                
                // Redirect to student dashboard
                header('Location: ' . app_url('student/dashboard.php'));
                exit();
            }
            }
        } catch (PDOException $e) {
            $error = 'A database error occurred. Please try again later.';
            error_log(
                'auth/login.php PDO: ' . $e->getMessage()
                . ' in ' . $e->getFile() . ':' . $e->getLine()
                . "\n" . $e->getTraceAsString()
            );
        } catch (Throwable $e) {
            error_log(
                'auth/login.php: ' . $e->getMessage()
                . ' in ' . $e->getFile() . ':' . $e->getLine()
                . "\n" . $e->getTraceAsString()
            );
            if (defined('BC_RESERVA_DEBUG') && BC_RESERVA_DEBUG === true) {
                $error = 'Login error: ' . $e->getMessage();
            } else {
                $error = 'An error occurred during login. Please try again.';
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
    <?php require_once __DIR__ . '/../includes/favicon_meta.php'; ?>
    <title>Student Login - BC-RESERVA</title>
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
            <p class="text-sm text-gray-500 mt-2">Student Login</p>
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

        <!-- Login Form -->
        <form method="POST" action="" class="space-y-4" autocomplete="off">
            <!-- School ID Field -->
            <div>
                <label for="school_id" class="block text-gray-700 text-sm font-bold mb-2">
                    School ID <span class="text-red-500">*</span>
                </label>
                <input 
                    type="text" 
                    id="school_id" 
                    name="school_id" 
                    value="<?php echo htmlspecialchars($school_id); ?>"
                    required
                    maxlength="50"
                    pattern="[A-Za-z0-9\s\-_]{1,50}"
                    title="School ID: letters, numbers, spaces, hyphens, or underscores (1-50 characters)"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]"
                    placeholder="Enter your school ID"
                    autocomplete="off"
                >
            </div>

            <!-- Password Field -->
            <div>
                <label for="password" class="block text-gray-700 text-sm font-bold mb-2">
                    Password <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required
                        class="w-full px-4 py-3 pr-10 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]"
                        placeholder="Enter your password"
                        autocomplete="off"
                    >
                    <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-gray-500 hover:text-gray-700 focus:outline-none" onclick="var i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.querySelector('.pw-show').classList.toggle('hidden');this.querySelector('.pw-hide').classList.toggle('hidden');" aria-label="Show password">
                        <svg class="pw-show w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <svg class="pw-hide hidden w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                    </button>
                </div>
                <p class="mt-1 text-right">
                    <a href="<?php echo htmlspecialchars(app_url('auth/forgot_password.php')); ?>" class="text-sm text-[#800000] hover:text-[#660000]">Forgot password?</a>
                </p>
            </div>

            <!-- Submit Button -->
            <button 
                type="submit"
                class="w-full bg-[#800000] hover:bg-[#660000] text-white font-bold py-3 px-4 rounded-lg transition duration-200 mt-6"
            >
                Login
            </button>
        </form>

        <!-- Links -->
        <div class="mt-6 space-y-2 text-center">
            <p class="text-gray-600">
                Don't have an account? 
                <a href="<?php echo htmlspecialchars(app_url('auth/register.php')); ?>" class="text-[#800000] hover:text-[#660000] font-semibold">
                    Register here
                </a>
            </p>
            <div class="border-t border-gray-300 pt-3 space-y-1">
                <p class="text-xs text-gray-500 mb-2">Other Login Pages:</p>
                <p class="text-sm text-gray-500">
                    <a href="<?php echo htmlspecialchars(app_url('faculty/login.php')); ?>" class="text-[#800000] hover:text-[#660000]">
                        Faculty Login
                    </a>
                </p>
                <p class="text-sm text-gray-500">
                    <a href="<?php echo htmlspecialchars(app_url('login.php')); ?>" class="text-[#800000] hover:text-[#660000]">
                        Main Login Page (All Roles)
                    </a>
                </p>
            </div>
        </div>

        <!-- Info Note -->
        <div class="mt-6 p-4 bg-red-50 border border-red-200 rounded-lg">
            <p class="text-sm text-red-800">
                <strong>Note:</strong> This login page is specifically for students. 
                Faculty and administrators should use the main login page.
            </p>
        </div>
    </div>
</body>
</html>

