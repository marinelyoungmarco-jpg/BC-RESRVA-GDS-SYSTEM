<?php
/**
 * Facebook Login Simulated (Fallback)
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Fallback simulated Facebook login when OAuth credentials are not configured.
 */

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../lib/EmailHelper.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    
    if (empty($name) || empty($email)) {
        $error = 'Name and email are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        $email = EmailHelper::normalizeForUniqueness($email);
        try {
            $userModel = new User();
            $existingUser = $userModel->readByEmail($email);
            
            if ($existingUser) {
                // User exists: direct login
                $user = $existingUser;
                unset($user['password']);
                if ($user['status'] !== 'active') {
                    $error = 'Account is not active. Please contact administrator.';
                } else {
                    setAuthSession($user);
                    if ($user['role'] === 'admin' || $user['role'] === 'super_admin') {
                        header('Location: ' . app_url('admin/dashboard.php'));
                    } elseif ($user['role'] === 'faculty') {
                        header('Location: ' . app_url('faculty/dashboard.php'));
                    } else {
                        header('Location: ' . app_url('student/dashboard.php'));
                    }
                    exit();
                }
            } else {
                // New user: redirect to complete registration
                $_SESSION['facebook_pending_registration'] = [
                    'email' => $email,
                    'name' => $name
                ];
                header('Location: ' . app_url('auth/register_facebook.php'));
                exit();
            }
        } catch (Exception $e) {
            $error = 'An error occurred: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facebook Login - BC-RESERVA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-lg shadow-lg p-8">
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Login with Facebook</h1>
            <p class="text-sm text-gray-600">Enter your information to continue</p>
        </div>
        
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 text-sm">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Full Name <span class="text-red-500">*</span>
                </label>
                <input 
                    type="text" 
                    name="name" 
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    placeholder="Enter your full name"
                >
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    Email Address <span class="text-red-500">*</span>
                </label>
                <input 
                    type="email" 
                    name="email" 
                    required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    placeholder="Enter your email"
                >
            </div>
            
            <button 
                type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-semibold"
            >
                Continue with Facebook
            </button>
        </form>
        
        <div class="mt-4 text-center">
            <a href="<?php echo htmlspecialchars(app_url('login.php')); ?>" class="text-sm text-indigo-600 hover:text-indigo-800">
                ← Back to Login
            </a>
        </div>
    </div>
</body>
</html>
