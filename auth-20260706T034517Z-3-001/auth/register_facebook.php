<?php
/**
 * Complete Registration via Facebook (no OTP)
 * BC-RESERVA – GDS Booking Simulator
 *
 * Shown when a student signs in with Facebook for the first time (no account yet).
 * User fills registration-like form (school ID, name, mobile) – no password, no OTP.
 * Email is pre-filled from Facebook and readonly.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/app_path.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../lib/EmailHelper.php';

if (isAuthenticated()) {
    $u = getCurrentUser();
    if ($u['role'] === 'admin' || $u['role'] === 'super_admin') {
        header('Location: ' . app_url('admin/dashboard.php'));
    } elseif ($u['role'] === 'faculty') {
        header('Location: ' . app_url('faculty/dashboard.php'));
    } else {
        header('Location: ' . app_url('student/dashboard.php'));
    }
    exit();
}

$pending = $_SESSION['facebook_pending_registration'] ?? null;
if (empty($pending) || empty($pending['name'])) {
    header('Location: ' . app_url('index.php?error=' . rawurlencode('Session expired. Please sign in with Facebook again.')));
    exit();
}

require_once __DIR__ . '/../models/Settings.php';
$settingsModel = new Settings();
if (!$settingsModel->isWebsiteOpen()) {
    $msg = $settingsModel->getMaintenanceMessage();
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
                <p class="text-red-700"><?php echo htmlspecialchars($msg); ?></p>
            </div>
            <a href="<?php echo htmlspecialchars(app_url('index.php')); ?>" class="text-indigo-600 hover:text-indigo-800 font-semibold">Back to Home</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

$email = isset($pending['email']) ? EmailHelper::normalizeForUniqueness($pending['email']) : '';
if (isset($_SESSION['facebook_pending_registration']['email'])) {
    $_SESSION['facebook_pending_registration']['email'] = $email;
}
$name = $pending['name'] ?? '';
$emailFromFacebook = !empty($email);

$formData = [
    'last_name' => '',
    'first_name' => '',
    'middle_name' => '',
    'suffix' => '',
    'school_id' => '',
    'mobile_number' => ''
];

// Try to parse name from Facebook (usually "First Last" format)
if (!empty($name)) {
    $parts = preg_split('/\s+/', trim($name), 2);
    $formData['first_name'] = $parts[0] ?? '';
    $formData['last_name'] = $parts[1] ?? '';
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $last_name = trim($_POST['last_name'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $suffix = trim($_POST['suffix'] ?? '');
    $school_id = trim($_POST['school_id'] ?? '');
    $mobile_number = trim($_POST['mobile_number'] ?? '');
    $form_email = trim($_POST['email'] ?? '');

    $formData['last_name'] = $last_name;
    $formData['first_name'] = $first_name;
    $formData['middle_name'] = $middle_name;
    $formData['suffix'] = $suffix;
    $formData['school_id'] = $school_id;
    $formData['mobile_number'] = $mobile_number;

    if ($emailFromFacebook && $form_email !== $email) {
        $error = 'Email cannot be changed. Please use the same Facebook account.';
    } elseif (empty($form_email)) {
        $error = 'Email is required.';
    } elseif (!filter_var($form_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (empty($last_name)) {
        $error = 'Last name is required.';
    } elseif (empty($first_name)) {
        $error = 'First name is required.';
    } elseif (empty($school_id)) {
        $error = 'School ID is required.';
    } elseif (empty($mobile_number)) {
        $error = 'Mobile number is required.';
    } else {
        $mobile_normalized = preg_replace('/[\s\-\(\)]/', '', $mobile_number);
        if (preg_match('/^9\d{9}$/', $mobile_normalized)) {
            $mobile_number = '+63' . $mobile_normalized;
        } elseif (preg_match('/^\+63\d{9,10}$/', $mobile_normalized)) {
            $mobile_number = $mobile_normalized;
        } else {
            $error = 'Only Philippines (+63) numbers are accepted. Use +639123456789 or 9123456789.';
        }
    }

    if ($error === '') {
        $emailToUse = EmailHelper::normalizeForUniqueness($form_email);
        try {
            $userModel = new User();
            $existingSchool = $userModel->readBySchoolId($school_id);
            if ($existingSchool) {
                $error = 'This school ID is already registered. Use a different school ID or sign in with your account.';
            } else {
                $existingEmail = $userModel->readByEmail($emailToUse);
                if ($existingEmail) {
                    $error = 'This email is already registered. Sign in with your existing account instead.';
                } else {
                    $name = trim($last_name . ', ' . $first_name . ($middle_name !== '' ? ' ' . $middle_name : '') . ($suffix !== '' ? ' ' . $suffix : ''));
                    $userModel->name = $name;
                    $userModel->school_id = $school_id;
                    $userModel->email = $emailToUse;
                    $userModel->mobile_number = $mobile_number;
                    $userModel->password = null;
                    $userModel->role = 'student';
                    $userModel->status = 'active';
                    $userModel->login_provider = 'facebook';
                    $userModel->email_verified = true;

                    if ($userModel->create()) {
                        $user = $userModel->readOne($userModel->user_id);
                        if ($user) {
                            unset($user['password']);
                            unset($_SESSION['facebook_pending_registration']);
                            setAuthSession($user);
                            header('Location: ' . app_url('student/dashboard.php'));
                            exit();
                        }
                    }
                    $error = 'Unable to create account. Please try again.';
                }
            }
        } catch (Exception $e) {
            error_log('register_facebook error: ' . $e->getMessage());
            $error = 'An error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Registration - Facebook - BC-RESERVA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-2xl w-full bg-white rounded-lg shadow-lg">
        <div class="px-8 py-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Complete Your Registration</h2>
            <p class="text-gray-600 mb-6">You signed in with Facebook. Please provide the details below. No OTP verification required.</p>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 text-sm"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">Last Name <span class="text-red-500">*</span></label>
                    <input type="text" id="last_name" name="last_name" required maxlength="100" value="<?php echo htmlspecialchars($formData['last_name']); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Last name">
                </div>
                <div>
                    <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">First Name <span class="text-red-500">*</span></label>
                    <input type="text" id="first_name" name="first_name" required maxlength="100" value="<?php echo htmlspecialchars($formData['first_name']); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="First name">
                </div>
                <div>
                    <label for="middle_name" class="block text-sm font-medium text-gray-700 mb-2">Middle Name</label>
                    <input type="text" id="middle_name" name="middle_name" maxlength="100" value="<?php echo htmlspecialchars($formData['middle_name']); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Middle name (optional)">
                </div>
                <div>
                    <label for="suffix" class="block text-sm font-medium text-gray-700 mb-2">Suffix</label>
                    <select id="suffix" name="suffix" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <?php
                        $suffixOptions = ['' => 'None', 'Jr.' => 'Jr.', 'Sr.' => 'Sr.', 'II' => 'II', 'III' => 'III', 'IV' => 'IV', 'V' => 'V'];
                        foreach ($suffixOptions as $val => $lbl):
                            $sel = (isset($formData['suffix']) && $formData['suffix'] === $val) ? ' selected' : '';
                        ?>
                        <option value="<?php echo htmlspecialchars($val); ?>"<?php echo $sel; ?>><?php echo htmlspecialchars($lbl); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="school_id" class="block text-sm font-medium text-gray-700 mb-2">School ID <span class="text-red-500">*</span></label>
                    <input type="text" id="school_id" name="school_id" required value="<?php echo htmlspecialchars($formData['school_id']); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Your school ID">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email <span class="text-red-500">*</span></label>
                    <?php if ($emailFromFacebook): ?>
                        <input type="email" id="email" name="email" required readonly value="<?php echo htmlspecialchars($email); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100 text-gray-600 cursor-not-allowed">
                        <p class="text-xs text-gray-500 mt-1">From your Facebook account. Cannot be changed here.</p>
                    <?php else: ?>
                        <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($email); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Enter your email">
                        <p class="text-xs text-gray-500 mt-1">Facebook did not provide an email. Please enter your email address.</p>
                    <?php endif; ?>
                </div>
                <div>
                    <label for="mobile_number" class="block text-sm font-medium text-gray-700 mb-2">Mobile Number <span class="text-red-500">*</span></label>
                    <div class="flex">
                        <span class="inline-flex items-center px-3 py-2 rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 text-gray-700 text-sm">+63</span>
                        <input type="tel" id="mobile_number" name="mobile_number" required maxlength="11" pattern="[0-9]{10,11}"
                               value="<?php echo htmlspecialchars(preg_replace('/^\+63/', '', $formData['mobile_number'])); ?>"
                               class="w-full px-4 py-2 rounded-r-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="9123456789">
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Philippines only. Enter 10 digits (e.g. 9123456789).</p>
                </div>
                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-semibold">Complete Registration</button>
            </form>

            <div class="mt-4 text-center">
                <a href="<?php echo htmlspecialchars(app_url('index.php')); ?>" class="text-sm text-indigo-600 hover:text-indigo-800">← Back to Home</a>
            </div>
        </div>
    </div>
</body>
</html>
