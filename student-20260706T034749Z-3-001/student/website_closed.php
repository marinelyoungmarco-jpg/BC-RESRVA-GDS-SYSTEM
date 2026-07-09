<?php
/**
 * Website Closed Page (Student)
 * BC-RESERVA – GDS Booking Simulator
 *
 * Shown when the schedule has closed. Students cannot continue in the system
 * until the website is open again.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/app_path.php';

$maintenanceMessage = 'The website is currently closed. Please check back later.';
try {
    require_once __DIR__ . '/../models/Settings.php';
    $settings = new Settings();
    $maintenanceMessage = $settings->getMaintenanceMessage();
} catch (Exception $e) {
    // Use default message if Settings unavailable
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Closed - BC-RESERVA</title>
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
            <h2 class="text-xl font-bold text-red-800 mb-2">Website Currently Closed</h2>
            <p class="text-red-700"><?php echo htmlspecialchars($maintenanceMessage); ?></p>
        </div>
        <p class="text-sm text-gray-500 mb-4">The booking period has ended. You cannot continue using the system at this time. Please check back when the website is open again.</p>
        <div class="space-y-3">
            <a href="<?php echo htmlspecialchars(app_url('auth/logout.php')); ?>" class="block w-full bg-[#800000] hover:bg-[#660000] text-white px-6 py-3 rounded-lg font-semibold transition">
                Logout
            </a>
            <a href="<?php echo htmlspecialchars(app_url('index.php')); ?>" class="block w-full text-[#800000] hover:text-[#660000] font-semibold text-sm">
                Back to Homepage
            </a>
        </div>
    </div>
</body>
</html>
