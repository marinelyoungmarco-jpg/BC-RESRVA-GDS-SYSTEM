<?php
/**
 * Admin layout header – top bar, sidebar, main content wrapper.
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
    <?php require_once __DIR__ . '/../../includes/favicon_meta.php'; ?>
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>BC-RESERVA Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        html, body { height: 100%; overflow: hidden; }
        .admin-sidebar-link.active { background-color: #fce7ea; color: #800000; }
        .admin-sidebar-link:hover { background-color: #fff1f2; }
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
        .admin-main { min-width: 0; overflow-x: auto; }
        body.admin-modal-open .admin-main,
        body.admin-modal-open #admin-sidebar {
            overflow: hidden !important;
        }
        .admin-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .admin-table-wrap table { min-width: 100%; table-layout: auto; }
        .admin-table-wrap th,
        .admin-table-wrap td { word-break: break-word; }
        .admin-table-wrap th.whitespace-nowrap,
        .admin-table-wrap td.whitespace-nowrap { word-break: normal; }
        #admin-sidebar { transition: width 0.2s ease, min-width 0.2s ease, padding 0.2s ease, border-width 0.2s ease; }
        #admin-sidebar.admin-sidebar-hidden { width: 0; min-width: 0; overflow: hidden; padding: 0; border-right-width: 0; }
        /* Smooth page transition when switching modules */
        .admin-main {
            animation: adminPageIn 0.35s cubic-bezier(0.4, 0, 0.2, 1) forwards;
        }
        .admin-main.page-transition-out {
            animation: adminPageOut 0.3s cubic-bezier(0.4, 0, 0.2, 1) forwards;
        }
        @keyframes adminPageIn {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes adminPageOut {
            from { opacity: 1; transform: translateY(0); }
            to { opacity: 0; transform: translateY(-8px); }
        }
        @media print {
            .no-print { display: none !important; }
        }
        #admin-alert-modal:not(.hidden) .admin-alert-dialog,
        #admin-confirm-modal:not(.hidden) .admin-confirm-dialog {
            animation: adminAlertIn 0.22s cubic-bezier(0.34, 1.2, 0.64, 1) forwards;
        }
        @keyframes adminAlertIn {
            from { opacity: 0; transform: scale(0.96) translateY(10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
    </style>
</head>
<body class="bg-gray-100 h-screen overflow-hidden">
    <header class="no-print bg-white border-b border-gray-200 sticky top-0 z-40">
        <div class="flex items-center justify-between px-6 py-3">
            <div class="flex items-center gap-4">
                <button type="button" id="admin-sidebar-toggle" class="p-2 text-gray-500 hover:text-gray-700 rounded-lg hover:bg-gray-100" aria-label="Toggle sidebar" title="Toggle sidebar">
                    <svg id="admin-sidebar-icon-open" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg id="admin-sidebar-icon-close" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
                </button>
                <a href="dashboard.php" class="flex items-center gap-2">
                    <img src="../assets/images/red_logo.png" alt="BC-RESERVA" class="h-12 w-auto object-contain" onerror="this.style.display='none'">
                    <span class="text-2xl font-bold text-[#800000]">BC-RESERVA</span>
                </a>
            </div>
            <div class="relative inline-block text-right" id="admin-user-menu-wrap">
                <button type="button" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-gray-100 text-left min-w-0" id="admin-user-menu-btn">
                    <div class="flex flex-col items-end truncate max-w-[180px]">
                        <span class="font-semibold text-gray-800 text-base truncate w-full text-right"><?php echo $currentUser ? htmlspecialchars($currentUser['name']) : 'User'; ?></span>
                        <span class="text-xs text-gray-500"><?php echo $currentUser && isset($currentUser['role']) ? ($currentUser['role'] === 'super_admin' ? 'Super Admin' : ucfirst($currentUser['role'])) : ''; ?></span>
                    </div>
                    <svg class="w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div class="hidden absolute right-0 mt-2 w-56 min-w-[200px] bg-white rounded-xl shadow-xl border border-gray-200 z-50 overflow-hidden" id="admin-user-menu">
                    <div class="px-4 py-3.5 bg-gray-50 border-b border-gray-100">
                        <p class="text-sm font-semibold text-gray-900 truncate"><?php echo $currentUser ? htmlspecialchars($currentUser['name']) : 'User'; ?></p>
                        <p class="text-xs text-gray-500 mt-0.5"><?php echo $currentUser && isset($currentUser['role']) ? ($currentUser['role'] === 'super_admin' ? 'Super Admin' : ucfirst($currentUser['role'])) : ''; ?></p>
                    </div>
                    <div class="py-1">
                        <a href="../auth/logout.php" class="flex items-center gap-3 px-4 py-2.5 text-sm text-gray-700 hover:bg-red-50 hover:text-red-700 transition mx-1 rounded-lg">
                            <svg class="w-5 h-5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            <span>Logout</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="flex h-[calc(100vh-56px)] overflow-hidden">
        <aside id="admin-sidebar" class="no-print w-64 h-full bg-white border-r border-gray-200 flex flex-col shrink-0 overflow-y-auto">
            <nav class="p-4 flex-1">
                <a href="dashboard.php" class="admin-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    <span>Dashboard</span>
                </a>
                <p class="px-3 mt-6 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">Module</p>
                <a href="flights.php" class="admin-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'flights.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V21l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>
                    <span>Manage Flights</span>
                </a>
                <a href="hotels.php" class="admin-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'hotels.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>Manage Hotels</span>
                </a>
                <a href="cars.php" class="admin-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'cars.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 11-4 0 2 2 0 014 0zM16 17a2 2 0 11-4 0 2 2 0 014 0zM5.5 3h13l2 4H3.5l2-4zM4 9h16v8H4V9z"/></svg>
                    <span>Manage Cars</span>
                </a>
                <?php
                $usersPageActive = $currentPage === 'users.php';
                $studentOnlyActive = $usersPageActive && isset($_GET['role']) && $_GET['role'] === 'student';
                $facultyOnlyActive = $usersPageActive && isset($_GET['role']) && $_GET['role'] === 'faculty';
                $adminOnlyActive = $usersPageActive && isset($_GET['role']) && $_GET['role'] === 'admin';
                $usersSubOpen = $usersPageActive;
                ?>
                <div class="mb-1">
                    <button type="button" class="admin-sidebar-link flex items-center justify-between w-full px-3 py-2.5 rounded-lg text-gray-700 hover:bg-gray-50" id="admin-sidebar-users-btn" aria-expanded="<?php echo $usersSubOpen ? 'true' : 'false'; ?>" aria-controls="admin-sidebar-users-sub">
                        <span class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            <span>Manage Users</span>
                        </span>
                        <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform duration-200 admin-sidebar-users-arrow <?php echo $usersSubOpen ? 'rotate-90' : ''; ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                    <div id="admin-sidebar-users-sub" class="ml-4 mt-0.5 space-y-0.5 <?php echo $usersSubOpen ? '' : 'hidden'; ?>">
                        <a href="users.php" class="admin-sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 <?php echo $usersPageActive && !$studentOnlyActive && !$facultyOnlyActive && !$adminOnlyActive ? 'active' : ''; ?>">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                            <span>All users</span>
                        </a>
                        <a href="users.php?role=student" class="admin-sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 <?php echo $studentOnlyActive ? 'active' : ''; ?>">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                            <span>Student users</span>
                        </a>
                        <a href="users.php?role=faculty" class="admin-sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 <?php echo $facultyOnlyActive ? 'active' : ''; ?>">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                            <span>Faculty users</span>
                        </a>
                        <a href="users.php?role=admin" class="admin-sidebar-link flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 <?php echo $adminOnlyActive ? 'active' : ''; ?>">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                            <span>Admin users</span>
                        </a>
                    </div>
                </div>
                <a href="simulation.php" class="admin-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'simulation.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Status &amp; Schedule</span>
                </a>
                <a href="system_logs.php" class="admin-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'system_logs.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>System Logs</span>
                </a>
                <a href="reports.php" class="admin-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'reports.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Reports</span>
                </a>
                <a href="student_reports.php" class="admin-sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-gray-700 <?php echo $currentPage === 'student_reports.php' ? 'active' : ''; ?>">
                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Student Reports</span>
                </a>
            </nav>
        </aside>

        <script>
        (function() {
            var btn = document.getElementById('admin-user-menu-btn');
            var menu = document.getElementById('admin-user-menu');
            if (btn && menu) {
                btn.addEventListener('click', function(e) { e.stopPropagation(); menu.classList.toggle('hidden'); });
                document.addEventListener('click', function() { menu.classList.add('hidden'); });
            }
        })();
        (function() {
            var STORAGE_KEY = 'adminSidebarHidden';
            var sidebar = document.getElementById('admin-sidebar');
            var toggleBtn = document.getElementById('admin-sidebar-toggle');
            var iconOpen = document.getElementById('admin-sidebar-icon-open');
            var iconClose = document.getElementById('admin-sidebar-icon-close');
            function updateIcons(hidden) {
                if (iconOpen) iconOpen.classList.toggle('hidden', !hidden);
                if (iconClose) iconClose.classList.toggle('hidden', hidden);
            }
            function applyState() {
                var hidden = localStorage.getItem(STORAGE_KEY) === 'true';
                if (sidebar) sidebar.classList.toggle('admin-sidebar-hidden', hidden);
                updateIcons(hidden);
            }
            if (sidebar && toggleBtn) {
                applyState();
                toggleBtn.addEventListener('click', function() {
                    var hidden = sidebar.classList.toggle('admin-sidebar-hidden');
                    localStorage.setItem(STORAGE_KEY, hidden);
                    updateIcons(hidden);
                });
            }
        })();
        (function() {
            var btn = document.getElementById('admin-sidebar-users-btn');
            var sub = document.getElementById('admin-sidebar-users-sub');
            var arrow = btn ? btn.querySelector('.admin-sidebar-users-arrow') : null;
            if (btn && sub) {
                btn.addEventListener('click', function() {
                    var open = sub.classList.toggle('hidden');
                    btn.setAttribute('aria-expanded', open ? 'false' : 'true');
                    if (arrow) arrow.classList.toggle('rotate-90', !open);
                });
            }
        })();
        </script>

        <main class="admin-main flex-1 p-6 h-full overflow-y-auto">
