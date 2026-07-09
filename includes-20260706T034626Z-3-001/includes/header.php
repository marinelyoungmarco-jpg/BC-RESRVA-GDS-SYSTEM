<?php
/**
 * Header Component
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Provides consistent header, navigation, and session management.
 * Includes Tailwind CSS via CDN for responsive UI.
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
$currentUser = $isLoggedIn ? [
    'user_id' => $_SESSION['user_id'] ?? null,
    'name' => $_SESSION['user_name'] ?? 'User',
    'email' => $_SESSION['user_email'] ?? '',
    'role' => $_SESSION['user_role'] ?? '',
    'status' => $_SESSION['user_status'] ?? ''
] : null;

// Determine current page for active navigation
$currentPage = basename($_SERVER['PHP_SELF']);
$currentTab = isset($_GET['tab']) ? $_GET['tab'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/favicon_meta.php'; ?>
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>BC-RESERVA</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Custom styles -->
    <style>
        .active-nav {
            background-color: #800000;
            color: white;
        }
        /* Global theme override: blue/indigo/purple -> maroon */
        .text-blue-600, .text-blue-700, .text-blue-800, .text-blue-900,
        .text-indigo-600, .text-indigo-700, .text-indigo-800, .text-indigo-900,
        .text-purple-600, .text-purple-700, .text-purple-800, .text-purple-900 {
            color: #800000 !important;
        }
        .hover\:text-blue-800:hover, .hover\:text-blue-900:hover,
        .hover\:text-indigo-800:hover, .hover\:text-indigo-900:hover,
        .hover\:text-purple-800:hover, .hover\:text-purple-900:hover {
            color: #660000 !important;
        }
        .bg-blue-50, .bg-indigo-50, .bg-purple-50 { background-color: #fff1f2 !important; }
        .bg-blue-100, .bg-indigo-100, .bg-purple-100 { background-color: #fce7ea !important; }
        .bg-blue-600, .bg-indigo-600, .bg-purple-600 { background-color: #800000 !important; color: #fff !important; }
        .bg-blue-700, .bg-indigo-700, .bg-purple-700 { background-color: #660000 !important; color: #fff !important; }
        .border-blue-200, .border-indigo-200, .border-purple-200,
        .border-blue-500, .border-indigo-500, .border-purple-500,
        .border-blue-600, .border-indigo-600, .border-purple-600 {
            border-color: #d9a5ad !important;
        }
        .hover\:bg-blue-700:hover, .hover\:bg-indigo-700:hover, .hover\:bg-purple-700:hover,
        .hover\:bg-blue-600:hover, .hover\:bg-indigo-600:hover, .hover\:bg-purple-600:hover {
            background-color: #660000 !important;
            color: #fff !important;
        }
        .hover\:bg-blue-50:hover, .hover\:bg-indigo-50:hover, .hover\:bg-purple-50:hover {
            background-color: #fff1f2 !important;
        }
        .hover\:border-blue-400:hover, .hover\:border-indigo-400:hover, .hover\:border-purple-400:hover,
        .hover\:border-blue-600:hover, .hover\:border-indigo-600:hover, .hover\:border-purple-600:hover {
            border-color: #800000 !important;
        }
        button.bg-blue-500, button.bg-blue-600, button.bg-blue-700, button.bg-indigo-500, button.bg-indigo-600, button.bg-indigo-700, button.bg-purple-500, button.bg-purple-600, button.bg-purple-700,
        a.bg-blue-500, a.bg-blue-600, a.bg-blue-700, a.bg-indigo-500, a.bg-indigo-600, a.bg-indigo-700, a.bg-purple-500, a.bg-purple-600, a.bg-purple-700,
        input[type="submit"].bg-blue-500, input[type="submit"].bg-blue-600, input[type="submit"].bg-blue-700, input[type="submit"].bg-indigo-500, input[type="submit"].bg-indigo-600, input[type="submit"].bg-indigo-700, input[type="submit"].bg-purple-500, input[type="submit"].bg-purple-600, input[type="submit"].bg-purple-700 {
            background-color: #800000 !important;
            color: #fff !important;
        }
        button.hover\:bg-blue-500:hover, button.hover\:bg-blue-600:hover, button.hover\:bg-blue-700:hover, button.hover\:bg-indigo-500:hover, button.hover\:bg-indigo-600:hover, button.hover\:bg-indigo-700:hover, button.hover\:bg-purple-500:hover, button.hover\:bg-purple-600:hover, button.hover\:bg-purple-700:hover,
        a.hover\:bg-blue-500:hover, a.hover\:bg-blue-600:hover, a.hover\:bg-blue-700:hover, a.hover\:bg-indigo-500:hover, a.hover\:bg-indigo-600:hover, a.hover\:bg-indigo-700:hover, a.hover\:bg-purple-500:hover, a.hover\:bg-purple-600:hover, a.hover\:bg-purple-700:hover,
        input[type="submit"].hover\:bg-blue-500:hover, input[type="submit"].hover\:bg-blue-600:hover, input[type="submit"].hover\:bg-blue-700:hover, input[type="submit"].hover\:bg-indigo-500:hover, input[type="submit"].hover\:bg-indigo-600:hover, input[type="submit"].hover\:bg-indigo-700:hover, input[type="submit"].hover\:bg-purple-500:hover, input[type="submit"].hover\:bg-purple-600:hover, input[type="submit"].hover\:bg-purple-700:hover {
            background-color: #660000 !important;
            color: #fff !important;
        }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header Navigation -->
    <header class="no-print bg-gradient-to-r from-[#800000] to-[#4a0f0f] text-white shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <!-- Logo and Title -->
                <div class="flex items-center space-x-3">
                    <img src="assets/images/red_logo.png" alt="BC-RESERVA" class="h-12 w-auto object-contain" onerror="this.style.display='none'">
                    <div class="text-2xl font-bold">BC-RESERVA</div>
                </div>

                <!-- Navigation -->
                <?php if ($isLoggedIn && $currentUser): ?>
                    <nav class="flex items-center space-x-4">
                        <?php if ($currentUser['role'] === 'admin' || $currentUser['role'] === 'super_admin'): ?>
                            <a href="../admin/dashboard.php" 
                               class="px-4 py-2 rounded <?php echo (strpos($currentPage, 'admin') !== false) ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Dashboard
                            </a>
                            <a href="../admin/simulation.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'simulation.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Status & Schedule
                            </a>
                            <a href="../admin/flights.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'flights.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Flights
                            </a>
                            <a href="../admin/hotels.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'hotels.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Hotels
                            </a>
                            <a href="../admin/cars.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'cars.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Cars
                            </a>
                            <a href="../admin/users.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'users.php' && empty($_GET['role'])) ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Users
                            </a>
                            <a href="../admin/users.php?role=student" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'users.php' && !empty($_GET['role']) && $_GET['role'] === 'student') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Students
                            </a>
                        <?php elseif ($currentUser['role'] === 'faculty'): ?>
                            <a href="../faculty/dashboard.php" 
                               class="px-4 py-2 rounded <?php echo (strpos($currentPage, 'faculty') !== false) ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Dashboard
                            </a>
                            <a href="../faculty/students.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'students.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                View All Students
                            </a>
                            <a href="../faculty/bookings.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'bookings.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Bookings
                            </a>
                            <a href="../faculty/grades.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'grades.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Grades
                            </a>
                        <?php elseif ($currentUser['role'] === 'student'): ?>
                            <a href="../student/dashboard.php" 
                               class="px-4 py-2 rounded <?php echo (strpos($currentPage, 'student') !== false && $currentPage !== 'package.php' && $currentPage !== 'flight_hotel_package.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Dashboard
                            </a>
                            <a href="../student/flights.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'flights.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Flights
                            </a>
                            <a href="../student/hotels.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'hotels.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Hotels
                            </a>
                            <a href="../student/cars.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'cars.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Car Rentals
                            </a>
                            <a href="../student/flight_hotel_package.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'flight_hotel_package.php' || strpos($currentPage, 'flight_hotel') !== false) ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Flight+Hotel
                            </a>
                            <a href="../student/package.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'package.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Package
                            </a>
                            <a href="../student/bookings.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'bookings.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                My Bookings
                            </a>
                            <a href="../student/grades.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'grades.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                My Grades
                            </a>
                            <a href="../student/ticket.php" 
                               class="px-4 py-2 rounded <?php echo ($currentPage === 'ticket.php') ? 'active-nav' : 'hover:bg-[#6b1111]'; ?>">
                                Tickets
                            </a>
                        <?php endif; ?>
                    </nav>

                    <!-- User Info and Logout (inside name dropdown) -->
                    <div id="header-profile-dropdown" class="relative inline-block text-right">
                        <button type="button" onclick="event.stopPropagation(); this.closest('#header-profile-dropdown').querySelector('.profile-dropdown-menu').classList.toggle('hidden')" class="font-semibold text-white hover:text-red-200 cursor-pointer flex items-center gap-2 ml-auto">
                            <span class="text-base"><?php echo htmlspecialchars($currentUser['name']); ?></span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div class="text-xs opacity-75 mt-0.5"><?php echo ($currentUser['role'] === 'super_admin') ? 'Super Admin' : ucfirst($currentUser['role']); ?></div>
                        <div class="profile-dropdown-menu hidden absolute right-0 mt-2 w-56 min-w-[200px] bg-white rounded-xl shadow-xl overflow-hidden border border-gray-200 z-50 text-left">
                            <a href="../auth/logout.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-red-50 hover:text-red-600">Logout</a>
                        </div>
                    </div>
                    <script>
                    (function() {
                        document.addEventListener('click', function(e) {
                            var el = document.getElementById('header-profile-dropdown');
                            if (el && !el.contains(e.target)) el.querySelector('.profile-dropdown-menu').classList.add('hidden');
                        });
                    })();
                    </script>
                <?php else: ?>
                    <!-- Not logged in -->
                    <nav class="flex items-center space-x-4">
                        <a href="../index.php" class="px-4 py-2 rounded hover:bg-[#6b1111]">
                            Login
                        </a>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Super Admin Top Bar -->
    <?php if ($isLoggedIn && $currentUser && $currentUser['role'] === 'super_admin'): ?>
    <div class="no-print bg-gradient-to-r from-purple-700 via-purple-600 to-indigo-700 text-white shadow-md border-b-2 border-yellow-400">
        <div class="container mx-auto px-4 py-2">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="bg-yellow-400 text-purple-900 px-3 py-1 rounded-full text-xs font-bold">
                        ⭐ SUPER ADMIN
                    </div>
                    <span class="text-sm font-medium">Full System Access & Control</span>
                </div>
                <div class="flex items-center space-x-4 text-sm">
                    <span class="opacity-90">👑 Highest Privilege Level</span>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Student session timer (duration set by admin in Status & Schedule) -->
    <?php if ($isLoggedIn && $currentUser && $currentUser['role'] === 'student'): ?>
    <div class="no-print">
        <?php
        require_once __DIR__ . '/../models/Settings.php';
        $studentSessionMins = 30;
        try {
            $settingsModel = new Settings();
            $studentSessionMins = (int) $settingsModel->get('student_session_duration_minutes', 30);
            $studentSessionMins = max(1, min(120, $studentSessionMins));
        } catch (Exception $e) { }
        $studentTimerEnd = ((int)($_SESSION['login_time'] ?? time())) + ($studentSessionMins * 60);
        if (!defined('STUDENT_SESSION_DURATION_DEFAULT')) {
            define('STUDENT_SESSION_DURATION_DEFAULT', 30 * 60);
        }
        include __DIR__ . '/../student/timer_fragment.php';
        ?>
    </div>
    <?php endif; ?>

    <!-- Main Content Container -->
    <main class="container mx-auto px-4 py-8">

