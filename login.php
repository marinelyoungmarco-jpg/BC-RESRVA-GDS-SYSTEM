<?php
/**
 * Login Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Main login interface for all user types (local, Google, Facebook).
 * Uses Tailwind CSS for responsive design.
 */

require_once __DIR__ . '/config/app_path.php';

// Redirect if already logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
    $role = $_SESSION['user_role'] ?? 'student';
    if ($role === 'admin' || $role === 'super_admin') {
        header('Location: admin/dashboard.php');
    } elseif ($role === 'faculty') {
        header('Location: faculty/dashboard.php');
    } else {
        header('Location: student/dashboard.php');
    }
    exit();
}

require_once __DIR__ . '/models/Settings.php';
$settingsModel = new Settings();

// When the site is "closed", still show this login page so admins/faculty can sign in (students blocked on POST).
$siteClosedForStudents = !$settingsModel->isWebsiteOpen();
$closedBannerMessage = $siteClosedForStudents ? $settingsModel->getMaintenanceMessage() : '';

$error = '';
$success = '';

// Check for registration success message
if (isset($_GET['registration']) && $_GET['registration'] === 'success') {
    $school_id = isset($_GET['school_id']) ? htmlspecialchars($_GET['school_id']) : '';
    $success = 'Registration successful! Please login with your school ID and password.';
    if ($school_id) {
        $success .= ' (Registered School ID: ' . $school_id . ')';
    }
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_type'])) {
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/config/session.php';
    require_once __DIR__ . '/models/User.php';
    
    if ($_POST['login_type'] === 'local') {
        $school_id = trim($_POST['school_id'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($school_id) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            try {
                $userModel = new User();
                if (!$userModel->hasDbConnection()) {
                    $error = 'The server could not connect to MySQL. On Hostinger, set config/database.local.php host (usually localhost), database name exactly as in phpMyAdmin, username, and password.';
                    if (defined('BC_RESERVA_DEBUG') && BC_RESERVA_DEBUG === true) {
                        $detail = Database::getLastConnectionError();
                        if ($detail !== null && $detail !== '') {
                            $error .= ' [' . htmlspecialchars($detail) . ']';
                        }
                    }
                } else {
                    $user = $userModel->verifyPassword($school_id, $password);

                    if (!$user) {
                        $error = 'Invalid school ID or password. Please try again.';
                    } elseif (($user['status'] ?? '') !== 'active') {
                    // Same box as credential errors before — now explain inactive accounts clearly
                    if (($user['status'] ?? '') === 'inactive' && isset($user['email_verified']) && !$user['email_verified']) {
                        $error = 'Your account is inactive until your email is verified. Check your inbox or contact support.';
                    } else {
                        $error = 'Your account is not active. Please contact an administrator.';
                    }
                } elseif (!$settingsModel->isWebsiteOpen() && ($user['role'] ?? '') === 'student') {
                    $error = 'The website is currently closed. Students cannot login at this time.';
                } else {
                    setAuthSession($user);
                    if (($user['role'] ?? '') === 'admin' || ($user['role'] ?? '') === 'super_admin') {
                        header('Location: admin/dashboard.php');
                    } elseif (($user['role'] ?? '') === 'faculty') {
                        header('Location: faculty/dashboard.php');
                    } else {
                        header('Location: student/dashboard.php');
                    }
                    exit();
                }
                }
            } catch (Throwable $e) {
                error_log(
                    'login.php POST error: ' . $e->getMessage()
                    . ' in ' . $e->getFile() . ':' . $e->getLine()
                    . "\n" . $e->getTraceAsString()
                );
                if (defined('BC_RESERVA_DEBUG') && BC_RESERVA_DEBUG === true) {
                    $error = 'Login error: ' . $e->getMessage();
                } else {
                    $error = 'Login could not complete. Please check server logs or try again.';
                }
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
    <?php require_once __DIR__ . '/includes/favicon_meta.php'; ?>
    <title>Login - BC-RESERVA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-[#800000] via-[#6b1111] to-[#4a0f0f] min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl p-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">BC-RESERVA</h1>
            <p class="text-gray-600">GDS Booking Simulator</p>
            <p class="text-sm text-gray-500 mt-2">Academic Simulation System</p>
        </div>

        <!-- Registration Link -->
        <div class="text-center mb-4">
            <p class="text-gray-600 text-sm">
                New student? 
                <a href="<?php echo htmlspecialchars(app_url('auth/register.php')); ?>" class="text-[#800000] hover:text-[#660000] font-semibold">
                    Create Account
                </a>
            </p>
        </div>

        <!-- Error/Success Messages -->
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
                <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="alert">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($siteClosedForStudents): ?>
            <div class="bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded mb-4" role="status">
                <strong>Website closed for students.</strong>
                Administrators and faculty can still sign in below.
                <?php if ($closedBannerMessage !== ''): ?>
                    <p class="mt-2 text-sm"><?php echo htmlspecialchars($closedBannerMessage); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Local Login Form -->
        <div class="mb-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Local Login</h2>
            <form method="POST" action="" autocomplete="off">
                <input type="hidden" name="login_type" value="local">
                
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="school_id">
                        School ID
                    </label>
                    <input 
                        type="text" 
                        id="school_id" 
                        name="school_id" 
                        required
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]"
                        placeholder="Enter your school ID"
                    >
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="password">
                        Password
                    </label>
                    <div class="relative">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required
                            class="w-full px-4 py-3 pr-10 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]"
                            placeholder="Enter password"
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

                <button 
                    type="submit"
                    class="w-full bg-[#800000] hover:bg-[#660000] text-white font-bold py-3 px-4 rounded-lg transition duration-200"
                >
                    Login
                </button>
            </form>
        </div>

        <!-- Divider -->
        <div class="relative my-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-gray-300"></div>
            </div>
            <div class="relative flex justify-center text-sm">
                <span class="px-2 bg-white text-gray-500">Or login with</span>
            </div>
        </div>

        <!-- Social Login (Simulated) -->
        <div class="space-y-3">
            <button 
                onclick="simulateSocialLogin('google')"
                class="w-full bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-4 rounded-lg transition duration-200 flex items-center justify-center space-x-2"
            >
                <span>🔴</span>
                <span>Login with Google (Simulated)</span>
            </button>

            <button 
                onclick="simulateSocialLogin('facebook')"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition duration-200 flex items-center justify-center space-x-2"
            >
                <span>🔵</span>
                <span>Login with Facebook (Simulated)</span>
            </button>
        </div>

        <!-- Registration and Role-Specific Login Links -->
        <div class="mt-6 text-center space-y-3">
            <p class="text-gray-600 text-sm">
                New student? 
                <a href="<?php echo htmlspecialchars(app_url('auth/register.php')); ?>" class="text-[#800000] hover:text-[#660000] font-semibold">
                    Create Account
                </a>
            </p>
            <div class="border-t border-gray-300 pt-4 space-y-2">
                <p class="text-sm text-gray-600 mb-2">
                    <strong>Role-Specific Login:</strong>
                </p>
                <div class="flex flex-col space-y-2">
                    <a href="<?php echo htmlspecialchars(app_url('auth/login.php')); ?>" 
                       class="inline-block bg-[#800000] hover:bg-[#660000] text-white px-4 py-2 rounded-lg font-semibold text-sm transition">
                        🎓 Student Login
                    </a>
                    <a href="<?php echo htmlspecialchars(app_url('faculty/login.php')); ?>" 
                       class="inline-block bg-[#8b1a1a] hover:bg-[#6b1111] text-white px-4 py-2 rounded-lg font-semibold text-sm transition">
                        👨‍🏫 Faculty Login
                    </a>
                    <a href="<?php echo htmlspecialchars(app_url('admin/login.php')); ?>" 
                       class="inline-block bg-[#660000] hover:bg-[#4a0f0f] text-white px-4 py-2 rounded-lg font-semibold text-sm transition">
                        🔐 Admin Login
                    </a>
                </div>
            </div>
        </div>

        <!-- Info Note -->
        <div class="mt-6 p-4 bg-red-50 border border-red-200 rounded-lg">
            <p class="text-sm text-red-800">
                <strong>Note:</strong> This is an academic simulation. Social logins are simulated for demonstration purposes.
            </p>
        </div>
    </div>

    <script>
        // Simulate social login (for demo purposes)
        function simulateSocialLogin(provider) {
            const name = prompt('Enter your name (simulated):');
            const email = prompt('Enter your email (simulated):');
            
            if (name && email) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'auth/login_' + provider + '.php';
                
                const nameInput = document.createElement('input');
                nameInput.type = 'hidden';
                nameInput.name = 'name';
                nameInput.value = name;
                
                const emailInput = document.createElement('input');
                emailInput.type = 'hidden';
                emailInput.name = 'email';
                emailInput.value = email;
                
                form.appendChild(nameInput);
                form.appendChild(emailInput);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>

