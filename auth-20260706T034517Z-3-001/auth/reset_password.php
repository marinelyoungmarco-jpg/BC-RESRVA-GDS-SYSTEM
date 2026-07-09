<?php
/**
 * Reset Password - Verify OTP and set new password
 * BC-RESERVA – GDS Booking Simulator
 *
 * User must have requested reset (forgot_password.php) so session has email.
 * Enter OTP from email + new password + confirm; then update password.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Otp.php';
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

$email = $_SESSION['forgot_password_email'] ?? '';
if ($email !== '') {
    $email = EmailHelper::normalizeForUniqueness($email);
}
if (empty($email)) {
    header('Location: ' . app_url('auth/forgot_password.php'));
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp_code = trim($_POST['otp_code'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (empty($otp_code)) {
        $error = 'Verification code is required.';
    } elseif (!preg_match('/^[0-9]{6}$/', $otp_code)) {
        $error = 'Please enter a valid 6-digit code.';
    } elseif (empty($password)) {
        $error = 'New password is required.';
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
    } elseif ($password !== $password_confirm) {
        $error = 'Passwords do not match.';
    } else {
        $otpModel = new Otp();
        if (!$otpModel->verifyByEmailWithPurpose($email, $otp_code, 'password_reset')) {
            $error = 'Invalid or expired verification code. Please request a new code from the forgot password page.';
        } else {
            $userModel = new User();
            $user = $userModel->readByEmail($email);
            if (!$user || !User::allowsLocalPasswordLogin($user['login_provider'] ?? null)) {
                $error = 'Account not found or password reset not allowed for this account.';
            } else {
                $userModel->user_id = $user['user_id'];
                $userModel->school_id = $user['school_id'];
                $userModel->role = $user['role'];
                $userModel->name = $user['name'];
                $userModel->email = $user['email'];
                $userModel->mobile_number = $user['mobile_number'] ?? null;
                $userModel->email_verified = isset($user['email_verified']) ? (bool)$user['email_verified'] : false;
                $userModel->status = $user['status'];
                $userModel->login_provider = $user['login_provider'];
                $userModel->password = $password;
                if ($userModel->update()) {
                    unset($_SESSION['forgot_password_email']);
                    header('Location: ' . app_url('index.php?password_reset=1'));
                    exit();
                } else {
                    $error = 'Failed to update password. Please try again.';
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
    <title>Reset Password - BC-RESERVA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-[#800000] via-[#6b1111] to-[#4a0f0f] min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-2xl p-8">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800 mb-2">BC-RESERVA</h1>
            <p class="text-gray-600">GDS Booking Simulator</p>
            <p class="text-sm text-gray-500 mt-2">Reset Password</p>
        </div>

        <div class="bg-red-50 border border-red-200 rounded-lg p-3 mb-4 text-sm text-red-800">
            Verification code was sent to <strong><?php echo htmlspecialchars($email); ?></strong>. The code expires in 15 minutes.
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4" autocomplete="off">
            <div>
                <label for="otp_code" class="block text-gray-700 text-sm font-bold mb-2">Verification code <span class="text-red-500">*</span></label>
                <input type="text" id="otp_code" name="otp_code" maxlength="6" pattern="[0-9]{6}"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000] text-center text-2xl tracking-widest"
                       placeholder="000000" autocomplete="one-time-code">
            </div>
            <div>
                <label for="password" class="block text-gray-700 text-sm font-bold mb-2">New password <span class="text-red-500">*</span></label>
                <input type="password" id="password" name="password" required minlength="8"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]"
                       placeholder="Enter new password" autocomplete="new-password">
                <p class="text-xs text-gray-500 mt-1">Min 8 characters; include uppercase, lowercase, number, and special character.</p>
            </div>
            <div>
                <label for="password_confirm" class="block text-gray-700 text-sm font-bold mb-2">Confirm new password <span class="text-red-500">*</span></label>
                <input type="password" id="password_confirm" name="password_confirm" required minlength="8"
                       class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#800000]"
                       placeholder="Re-enter new password" autocomplete="new-password">
            </div>
            <button type="submit" class="w-full bg-[#800000] hover:bg-[#660000] text-white font-bold py-3 px-4 rounded-lg transition duration-200">
                Reset password
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="<?php echo htmlspecialchars(app_url('auth/forgot_password.php')); ?>" class="text-[#800000] hover:text-[#660000] font-semibold text-sm">Request a new code</a>
        </div>
        <div class="mt-3 text-center">
            <a href="<?php echo htmlspecialchars(app_url('index.php')); ?>" class="text-gray-500 hover:text-gray-700 text-sm">Back to Login</a>
        </div>
    </div>
</body>
</html>
