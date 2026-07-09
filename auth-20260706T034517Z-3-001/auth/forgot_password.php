<?php
/**
 * Forgot Password - Request reset via email
 * BC-RESERVA – GDS Booking Simulator
 *
 * User enters email; we send a verification OTP to that email.
 * Only local-login accounts (student/faculty/admin) can reset password.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Otp.php';
require_once __DIR__ . '/../lib/EmailService.php';
require_once __DIR__ . '/../lib/EmailHelper.php';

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

$error = '';
$success = '';
$email = isset($_POST['email']) ? trim($_POST['email']) : (isset($_GET['email']) ? trim($_GET['email']) : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if ($email !== '') {
        $email = EmailHelper::normalizeForUniqueness($email);
    }
    if (empty($email)) {
        $error = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $userModel = new User();
        $user = $userModel->readByEmail($email);
        if (!$user) {
            $error = 'No account found with this email address.';
        } elseif (!User::allowsLocalPasswordLogin($user['login_provider'] ?? null) || empty($user['password'])) {
            $error = 'This account uses social login. Password reset is not available. Please sign in with Google or Facebook.';
        } else {
            $otpModel = new Otp();
            $otpModel->otp_code = Otp::generateCode(6);
            $otpModel->purpose = 'password_reset';
            $otpModel->expiration_time = date('Y-m-d H:i:s', time() + 15 * 60);
            $otpModel->user_id = $user['user_id'];
            $otpModel->email = $email;
            if ($otpModel->create() && EmailService::sendPasswordResetOTP($email, $otpModel->otp_code)) {
                $_SESSION['forgot_password_email'] = $email;
                header('Location: ' . app_url('auth/reset_password.php'));
                exit();
            } else {
                $error = 'Unable to send verification email. Please try again later or contact support.';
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
    <title>Forgot Password - BC-RESERVA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-[#800000] via-[#6b1111] to-[#4a0f0f] min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl p-8">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">BC-RESERVA</h1>
            <p class="text-gray-600">GDS Booking Simulator</p>
            <p class="text-sm text-gray-500 mt-2">Forgot Password</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <p class="text-gray-600 text-sm mb-4">Enter the email address associated with your account. We'll send you a verification code to reset your password.</p>

        <form method="POST" action="" class="space-y-4" autocomplete="off">
            <div>
                <label for="email" class="block text-gray-700 text-sm font-bold mb-2">Email <span class="text-red-500">*</span></label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>"
                       required autocomplete="email"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]"
                       placeholder="your@email.com">
            </div>
            <button type="submit" class="w-full bg-[#800000] hover:bg-[#660000] text-white font-bold py-3 px-4 rounded-lg transition duration-200">
                Send verification code
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="<?php echo htmlspecialchars(app_url('index.php')); ?>" class="text-[#800000] hover:text-[#660000] font-semibold text-sm">Back to Home</a>
        </div>
    </div>
</body>
</html>
