<?php
/**
 * Student layout header – top bar, sidebar, main content wrapper.
 * Matches admin dashboard layout structure.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUser = isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true ? [
    'user_id' => $_SESSION['user_id'] ?? null,
    'name' => $_SESSION['user_name'] ?? 'User',
    'email' => $_SESSION['user_email'] ?? '',
    'role' => $_SESSION['user_role'] ?? '',
] : null;
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    // Inline favicon: avoids requiring app_path again via favicon_meta.php (some hosts hit "Cannot redeclare" and abort here).
    $studentHeaderLogoFs = dirname(__DIR__) . '/../assets/images/red_logo.png';
    $studentHeaderLogoHref = '../assets/images/red_logo.png';
    if (is_file($studentHeaderLogoFs)) {
        $studentHeaderLogoHref .= '?v=' . (int) @filemtime($studentHeaderLogoFs);
    }
    ?>
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars($studentHeaderLogoHref, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars($studentHeaderLogoHref, ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>BC-RESERVA Student</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .student-sidebar-link.active { background-color: #fce7ea; color: #800000; }
        .student-sidebar-link:hover { background-color: #fff1f2; }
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
        /* No fade-in on load: avoids mobile/WebViews showing a blank main if animation stalls */
        .student-main { min-width: 0; overflow-x: auto; opacity: 1; }
        .student-main.page-transition-out { animation: studentPageOut 0.3s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
        @keyframes studentPageOut {
            from { opacity: 1; transform: translateY(0); }
            to { opacity: 0; transform: translateY(-8px); }
        }
        .student-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .student-table-wrap table { min-width: 100%; table-layout: auto; }
        .student-table-wrap th,
        .student-table-wrap td { word-break: break-word; }
        #student-sidebar { transition: width 0.2s ease, min-width 0.2s ease, padding 0.2s ease, border-width 0.2s ease; }
        #student-sidebar.student-sidebar-hidden { width: 0; min-width: 0; overflow: hidden; padding: 0; border-right-width: 0; }
        #student-sidebar.student-sidebar-hidden ~ #student-sidebar-spacer { width: 0; min-width: 0; }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-gray-100 h-screen overflow-hidden flex flex-col">
    <header class="no-print bg-white border-b border-gray-200 shrink-0 z-40">
        <div class="flex items-center justify-between px-6 py-3">
            <div class="flex items-center gap-4">
                <button type="button" id="student-sidebar-toggle" class="p-2 text-gray-500 hover:text-gray-700 rounded-lg hover:bg-gray-100" aria-label="Toggle sidebar" title="Toggle sidebar">
                    <svg id="student-sidebar-icon-open" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg id="student-sidebar-icon-close" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
                </button>
                <a href="dashboard.php" class="flex items-center gap-2">
                    <img src="../assets/images/red_logo.png" alt="BC-RESERVA" class="h-16 w-auto object-contain" onerror="this.style.display='none'">
                    <span class="text-2xl font-bold text-[#800000]">BC-RESERVA</span>
                </a>
            </div>
            <div class="relative inline-block text-right" id="student-user-menu-wrap">
                <button type="button" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-gray-100 text-left min-w-0" id="student-user-menu-btn">
                    <div class="flex flex-col items-end truncate max-w-[180px]">
                        <span class="font-semibold text-gray-800 text-base truncate w-full text-right"><?php echo $currentUser ? htmlspecialchars($currentUser['name']) : 'User'; ?></span>
                        <span class="text-xs text-gray-500"><?php echo $currentUser && isset($currentUser['role']) ? ucfirst($currentUser['role']) : ''; ?></span>
                    </div>
                    <svg class="w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="hidden absolute right-0 mt-2 w-56 min-w-[200px] bg-white rounded-xl shadow-xl border border-gray-200 z-50 overflow-hidden" id="student-user-menu">
                    <div class="px-4 py-3.5 bg-gray-50 border-b border-gray-100">
                        <p class="text-sm font-semibold text-gray-900 truncate"><?php echo $currentUser ? htmlspecialchars($currentUser['name']) : 'User'; ?></p>
                        <p class="text-xs text-gray-500 mt-0.5"><?php echo $currentUser && isset($currentUser['role']) ? ucfirst($currentUser['role']) : ''; ?></p>
                    </div>
                    <div class="py-1">
                        <a href="profile.php" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 transition mx-1 rounded-lg">
                            <svg class="w-5 h-5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Profile</span>
                        </a>
                        <a href="../auth/logout.php" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-red-50 hover:text-red-700 transition mx-1 rounded-lg">
                            <svg class="w-5 h-5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Student session timer -->
    <?php
    $studentSessionMins = 30;
    if ($currentUser && $currentUser['role'] === 'student') {
        try {
            require_once __DIR__ . '/../../models/Settings.php';
            $settingsModel = new Settings();
            $studentSessionMins = (int) $settingsModel->get('student_session_duration_minutes', 30);
            $studentSessionMins = max(1, min(120, $studentSessionMins));
        } catch (Exception $e) { }
        $studentTimerEnd = ((int)($_SESSION['login_time'] ?? time())) + ($studentSessionMins * 60);
        if (!defined('STUDENT_SESSION_DURATION_DEFAULT')) {
            define('STUDENT_SESSION_DURATION_DEFAULT', 30 * 60);
        }
        include __DIR__ . '/../timer_fragment.php';
    }
    ?>

    <div class="flex flex-1 min-h-0">
        <aside id="student-sidebar" class="no-print fixed left-0 top-24 bottom-0 w-64 z-20 bg-white border-r border-gray-200 flex flex-col overflow-y-auto">
            <nav class="p-4 flex-1">
                <a href="dashboard.php" class="student-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    <span>Dashboard</span>
                </a>
                <p class="px-3 mt-6 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">Book</p>
                <a href="flights.php" class="student-sidebar-link student-sidebar-book-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'flights.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V21l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
                    <span>Flights</span>
                </a>
                <a href="hotels.php" class="student-sidebar-link student-sidebar-book-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'hotels.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>Hotels</span>
                </a>
                <a href="cars.php" class="student-sidebar-link student-sidebar-book-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'cars.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 11-4 0 2 2 0 014 0zM16 17a2 2 0 11-4 0 2 2 0 014 0zM5.5 3h13l2 4H3.5l2-4zM4 9h16v8H4V9z"/></svg>
                    <span>Car Rentals</span>
                </a>
                <a href="flight_hotel_package.php" class="student-sidebar-link student-sidebar-book-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'flight_hotel_package.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Flight+Hotel</span>
                </a>
                <a href="package.php" class="student-sidebar-link student-sidebar-book-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'package.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8 4-8-4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>Package</span>
                </a>
                <p class="px-3 mt-6 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">My Activity</p>
                <a href="bookings.php" class="student-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'bookings.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span>My Bookings</span>
                </a>
                <a href="grades.php" class="student-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'grades.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>My Grades</span>
                </a>
                <a href="ticket.php" class="student-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'ticket.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                    <span>Tickets</span>
                </a>
            </nav>
        </aside>
        <div id="student-sidebar-spacer" class="no-print w-64 shrink-0 transition-[width] duration-200 ease-out"></div>

        <main class="student-main flex-1 min-w-0 p-6 overflow-auto">
