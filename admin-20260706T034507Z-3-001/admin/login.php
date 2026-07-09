<?php
/**
 * Admin Login Page
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Dedicated login page for administrators only.
 * This page is separate from the student login page.
 * Uses Tailwind CSS for responsive design.
 */

// Redirect if already logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';

// If already logged in, redirect to appropriate dashboard
if (isAuthenticated()) {
    $currentUser = getCurrentUser();
    if ($currentUser && ($currentUser['role'] === 'admin' || $currentUser['role'] === 'super_admin')) {
        header('Location: dashboard.php');
        exit();
    } else {
        // If logged in but not admin/super_admin, redirect to main login
        clearAuthSession();
    }
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = trim($_POST['user_id'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($user_id) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $userModel = new User();
        if (!$userModel->hasDbConnection()) {
            $error = 'The server could not connect to MySQL. Check admin database settings in config/database.local.php (dbname must match phpMyAdmin).';
            if (defined('BC_RESERVA_DEBUG') && BC_RESERVA_DEBUG === true) {
                $detail = Database::getLastConnectionError();
                if ($detail !== null && $detail !== '') {
                    $error .= ' [' . htmlspecialchars($detail) . ']';
                }
            }
            $user = null;
        } else {
            $user = $userModel->verifyPassword($user_id, $password);
        }
        
        if ($user && $user['status'] === 'active') {
            // Check if user is admin or super_admin
            if ($user['role'] !== 'admin' && $user['role'] !== 'super_admin') {
                $error = 'Access denied. This page is for administrators only. Your account role is: ' . htmlspecialchars($user['role'] ?? 'unknown') . '. Please contact the system administrator.';
            } else {
                // Set authentication session
                setAuthSession($user);
                // Redirect to admin dashboard
                header('Location: dashboard.php');
                exit();
            }
        } else {
            $error = 'Invalid credentials or account is not active.';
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
    <title>Admin Login - BC-RESERVA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-red-600 via-purple-600 to-indigo-600 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl p-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="bg-red-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                <span class="text-3xl">🔐</span>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-2">BC-RESERVA</h1>
            <p class="text-gray-600 font-semibold">Administrator Login</p>
            <p class="text-sm text-gray-500 mt-2">GDS Booking Simulator - Admin Portal</p>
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

        <!-- Admin Login Form -->
        <form method="POST" action="" autocomplete="off">
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="user_id">
                    Admin ID or Email
                </label>
                <input 
                    type="text" 
                    id="user_id" 
                    name="user_id" 
                    required
                    autofocus
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500"
                    placeholder="Enter admin ID or email"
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
                        class="w-full px-4 py-3 pr-10 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500"
                        placeholder="Enter password"
                    >
                    <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-gray-500 hover:text-gray-700 focus:outline-none" onclick="var i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.querySelector('.pw-show').classList.toggle('hidden');this.querySelector('.pw-hide').classList.toggle('hidden');" aria-label="Show password">
                        <svg class="pw-show w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <svg class="pw-hide hidden w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                    </button>
                </div>
            </div>

            <button 
                type="submit"
                class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-4 rounded-lg transition duration-200"
            >
                Admin Login
            </button>
        </form>

        <!-- Links -->
        <div class="mt-6 text-center space-y-2">
            <p class="text-xs text-gray-500">
                <a href="../" class="text-gray-600 hover:text-gray-800">
                    ← Back to Home
                </a>
            </p>
        </div>

        <!-- Security Notice -->
        <div class="mt-6 p-4 bg-red-50 border border-red-200 rounded-lg">
            <p class="text-sm text-red-800">
                <strong>⚠️ Security Notice:</strong> This page is restricted to administrators only. Unauthorized access attempts are logged.
            </p>
        </div>
    </div>
</body>
</html>

