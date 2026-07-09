<?php
/**
 * Account Inactive Page
 * BC-RESERVA – GDS Booking Simulator
 * Shown when student account is inactive (e.g. after 30-minute session or admin deactivation).
 * Students: contact admin to be reactivated for one more login session.
 */
require_once __DIR__ . '/config/app_path.php';
require_once __DIR__ . '/models/Settings.php';

$timeUp = isset($_GET['time_up']) && $_GET['time_up'] == '1';
$studentSessionMins = 30;
try {
    $settings = new Settings();
    $studentSessionMins = (int)$settings->get('student_session_duration_minutes', 30);
    $studentSessionMins = max(1, min(120, $studentSessionMins));
} catch (Exception $e) {
    $studentSessionMins = 30;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Inactive - BC-RESERVA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white rounded-lg shadow-md p-8 max-w-md w-full text-center">
        <h1 class="text-3xl font-bold text-orange-600 mb-4">
            <?php echo $timeUp ? ('Your ' . (int)$studentSessionMins . '-minute session has ended') : 'Account Inactive'; ?>
        </h1>
        <?php if ($timeUp): ?>
            <p class="text-gray-600 mb-6">Your account is now inactive. Connect with your administrator to activate your account. You will be able to log in once; the session will last <?php echo (int)$studentSessionMins; ?> minutes.</p>
        <?php else: ?>
            <p class="text-gray-600 mb-6">Your account is currently inactive. Please connect with your administrator to activate it.</p>
        <?php endif; ?>
        <a href="<?php echo htmlspecialchars(app_url('index.php')); ?>" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg inline-block">
            Go to Main Page
        </a>
    </div>
</body>
</html>

