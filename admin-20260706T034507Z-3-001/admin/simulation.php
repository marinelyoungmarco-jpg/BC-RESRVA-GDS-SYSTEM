<?php
/**
 * Admin Website Status & Schedule Management
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Manage website status (open/closed) and scheduled opening times.
 */

require_once __DIR__ . '/auth_middleware.php';

$admin = requireAdminAccess();
$pageTitle = 'Website Status & Schedule';

require_once __DIR__ . '/../models/Settings.php';

// Set timezone to Philippine time (Asia/Manila)
date_default_timezone_set('Asia/Manila');

// Initialize settings model with error handling
try {
    $settingsModel = new Settings();
} catch (Exception $e) {
    // If database connection fails, set model to null
    // Error will be handled in the form processing section
    $settingsModel = null;
}

// Handle schedule settings
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_student_session_duration'])) {
    if ($settingsModel === null) {
        $message = 'Database connection error. Please ensure MySQL/XAMPP MySQL service is running.';
        $messageType = 'error';
    } else {
        $mins = isset($_POST['student_session_duration_minutes']) ? (int)$_POST['student_session_duration_minutes'] : 30;
        $mins = max(1, min(120, $mins));
        if ($settingsModel->set('student_session_duration_minutes', (string)$mins, 'Student session duration in minutes (1–120). Account locks after this and on logout.', $admin['user_id'])) {
            $message = 'Student session duration saved: ' . $mins . ' minute(s).';
            $messageType = 'success';
        } else {
            $message = 'Failed to save student session duration.';
            $messageType = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_schedule'])) {
    if ($settingsModel === null) {
        $message = 'Database connection error. Please ensure MySQL/XAMPP MySQL service is running.';
        $messageType = 'error';
    } else {
        $scheduleEnabled = isset($_POST['schedule_enabled']) ? 1 : 0;
        
        // Collect multiple schedule periods from schedule_open_date[], schedule_open_time[], schedule_close_date[], schedule_close_time[]
        $periods = [];
        $openDates = isset($_POST['schedule_open_date']) ? (array)$_POST['schedule_open_date'] : [];
        $openTimes = isset($_POST['schedule_open_time']) ? (array)$_POST['schedule_open_time'] : [];
        $closeDates = isset($_POST['schedule_close_date']) ? (array)$_POST['schedule_close_date'] : [];
        $closeTimes = isset($_POST['schedule_close_time']) ? (array)$_POST['schedule_close_time'] : [];
        $count = max(count($openDates), count($closeDates), 1);
        
        for ($i = 0; $i < $count; $i++) {
            $openDate = isset($openDates[$i]) ? trim($openDates[$i]) : '';
            $openTime = isset($openTimes[$i]) ? trim($openTimes[$i]) : '';
            $closeDate = isset($closeDates[$i]) ? trim($closeDates[$i]) : '';
            $closeTime = isset($closeTimes[$i]) ? trim($closeTimes[$i]) : '';
            
            if (empty($openDate) || empty($closeDate)) continue;
            
            $openDateTime = $openDate . ' ' . (!empty($openTime) ? $openTime : '00:00') . ':00';
            $closeDateTime = $closeDate . ' ' . (!empty($closeTime) ? $closeTime : '23:59') . ':00';
            
            if ($openDateTime < $closeDateTime) {
                $periods[] = ['open_time' => $openDateTime, 'close_time' => $closeDateTime];
            }
        }
        
        $result1 = $settingsModel->set('schedule_enabled', $scheduleEnabled ? '1' : '0', 'Enable scheduled open/close', $admin['user_id']);
        
        if ($scheduleEnabled) {
            if (empty($periods)) {
                $message = 'Please add at least one schedule period (open date/time and close date/time).';
                $messageType = 'error';
            } else {
                if ($settingsModel->setScheduledPeriods($periods, $admin['user_id']) && $result1) {
                    $message = 'Schedule settings saved successfully.';
                    $messageType = 'success';
                } else {
                    $message = 'Failed to save schedule settings.';
                    $messageType = 'error';
                }
            }
        } else {
            if ($result1) {
                $message = 'Schedule disabled. Using manual status control.';
                $messageType = 'success';
            } else {
                $message = 'Failed to update schedule settings.';
                $messageType = 'error';
            }
        }
    }
}

// Get website status (only if database connection is available)
$isWebsiteOpen = false;
$maintenanceMessage = 'The website is currently closed. Please check back later.';
$scheduleEnabled = false;
$scheduledPeriods = [];

$studentSessionDurationMinutes = 30;
if ($settingsModel !== null) {
    try {
        $isWebsiteOpen = $settingsModel->isWebsiteOpen();
        $maintenanceMessage = $settingsModel->getMaintenanceMessage();
        $scheduleEnabled = $settingsModel->isScheduleEnabled();
        $scheduledPeriods = $settingsModel->getScheduledPeriods();
        $studentSessionDurationMinutes = max(1, min(120, (int)$settingsModel->get('student_session_duration_minutes', 30)));
        if (empty($scheduledPeriods)) {
            $scheduledPeriods = [['open_time' => null, 'close_time' => null]];
        }
    } catch (Exception $e) {
        $message = 'Error loading settings: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Parse datetime for form inputs (for each period)
$periodInputs = [];
foreach ($scheduledPeriods as $p) {
    $od = ''; $ot = ''; $cd = ''; $ct = '';
    if (!empty($p['open_time'])) {
        $dt = new DateTime($p['open_time'], new DateTimeZone('Asia/Manila'));
        $od = $dt->format('Y-m-d');
        $ot = $dt->format('H:i');
    }
    if (!empty($p['close_time'])) {
        $dt = new DateTime($p['close_time'], new DateTimeZone('Asia/Manila'));
        $cd = $dt->format('Y-m-d');
        $ct = $dt->format('H:i');
    }
    $periodInputs[] = ['open_date' => $od, 'open_time' => $ot, 'close_date' => $cd, 'close_time' => $ct];
}

// Ensure at least one row for empty state
if (empty($periodInputs)) {
    $periodInputs[] = ['open_date' => '', 'open_time' => '', 'close_date' => '', 'close_time' => ''];
}

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800">Website Status & Schedule</h1>
    <p class="text-gray-600">Manage website availability and scheduled opening times</p>
</div>

<?php if ($message): ?>
    <div class="mb-4 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars($message); ?>
        <?php if ($messageType === 'error' && strpos($message, 'Database connection') !== false): ?>
            <div class="mt-3 p-3 bg-yellow-50 border border-yellow-200 rounded">
                <p class="text-sm text-yellow-800 font-semibold mb-2">How to fix:</p>
                <ol class="text-sm text-yellow-800 list-decimal list-inside space-y-1">
                    <li>Open XAMPP Control Panel</li>
                    <li>Click "Start" next to MySQL service</li>
                    <li>Wait for MySQL to start (status should turn green)</li>
                    <li>Refresh this page</li>
                </ol>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Website Status Control -->
<div class="bg-white rounded-lg shadow-md p-6 mb-6 border-l-4 <?php echo $isWebsiteOpen ? 'border-green-500' : 'border-red-500'; ?>">
    <div>
        <h2 class="text-xl font-bold text-gray-800 mb-2">Website Status</h2>
        <p class="text-gray-600 mb-1">
            Current Status: 
            <span class="font-semibold <?php echo $isWebsiteOpen ? 'text-green-600' : 'text-red-600'; ?>">
                <?php echo $isWebsiteOpen ? 'OPEN' : 'CLOSED'; ?>
            </span>
        </p>
        <?php if (!$isWebsiteOpen): ?>
            <p class="text-sm text-gray-500 mt-2">
                <strong>Maintenance Message:</strong> <?php echo htmlspecialchars($maintenanceMessage); ?>
            </p>
        <?php endif; ?>
    </div>
    <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded">
        <p class="text-sm text-yellow-800">
            <strong>Note:</strong> When the website is closed, students cannot register or login, and students already in the system are redirected to a "Website Closed" page and cannot continue. 
            Faculty and administrators can still access the system to manage settings and grade students.
            Website status is controlled by the scheduled open/close times below.
        </p>
    </div>
</div>

<!-- Student Session Duration -->
<div id="student-session" class="bg-white rounded-lg shadow-md p-6 mb-6 border-l-4 border-amber-500">
    <h2 class="text-xl font-bold text-gray-800 mb-2">Student Session Duration</h2>
    <p class="text-gray-600 mb-4 text-sm">
        Time allowed for each student after login. When the time ends or the student logs out, their account is locked until an admin activates it again. Applies to all students.
    </p>
    <form method="POST" class="flex items-end gap-3 flex-wrap" id="student-session-form" onsubmit="sessionStorage.setItem('simulation_restore_scroll', String(window.scrollY));">
        <input type="hidden" name="save_student_session_duration" value="1">
        <div>
            <label for="student_session_duration_minutes" class="block text-sm font-medium text-gray-700 mb-1">Duration (minutes)</label>
            <input type="number" name="student_session_duration_minutes" id="student_session_duration_minutes"
                   min="1" max="120" value="<?php echo (int)$studentSessionDurationMinutes; ?>"
                   class="w-24 px-3 py-2 border border-gray-300 rounded-md focus:ring-amber-500 focus:border-amber-500">
        </div>
        <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg font-medium text-sm">
            Save
        </button>
    </form>
    <p class="text-xs text-gray-500 mt-2">Allowed range: 1–120 minutes. Default: 30.</p>
</div>

<!-- Schedule Settings -->
<div class="bg-white rounded-lg shadow-md p-6 mb-6 border-l-4 border-blue-500">
    <h2 class="text-xl font-bold text-gray-800 mb-4">Scheduled Open/Close</h2>
    <form method="POST" class="space-y-4" id="schedule-form">
        <input type="hidden" name="save_schedule" value="1">
        
        <div class="flex items-center space-x-3">
            <input type="checkbox" 
                   id="schedule_enabled" 
                   name="schedule_enabled" 
                   value="1"
                   <?php echo $scheduleEnabled ? 'checked' : ''; ?>
                   class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
            <label for="schedule_enabled" class="text-sm font-medium text-gray-700">
                Enable Scheduled Open/Close
            </label>
        </div>
        
        <div id="schedule-periods" class="space-y-4">
            <?php foreach ($periodInputs as $idx => $pi): 
                $summary = trim($pi['open_date']) || trim($pi['close_date']) 
                    ? trim($pi['open_date'] ?: '-') . ' → ' . trim($pi['close_date'] ?: '-') 
                    : 'Session ' . ($idx + 1);
            ?>
            <div class="schedule-row border border-gray-200 rounded-lg overflow-hidden bg-gray-50/50">
                <div class="flex items-center justify-between px-4 py-3 hover:bg-gray-100/50">
                    <button type="button" class="schedule-row-toggle flex-1 flex items-center gap-2 text-left focus:outline-none focus:ring-2 focus:ring-indigo-500 rounded">
                        <svg class="schedule-chevron w-5 h-5 text-gray-500 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                        <span class="schedule-summary text-sm font-medium text-gray-700"><?php echo htmlspecialchars($summary); ?></span>
                    </button>
                    <button type="button" class="remove-schedule px-3 py-1.5 bg-red-100 hover:bg-red-200 text-red-700 rounded text-sm font-medium shrink-0" title="Remove schedule">
                        Remove
                    </button>
                </div>
                <div class="schedule-row-content px-4 pb-4 pt-0">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Open Date <span class="text-red-500">*</span></label>
                            <input type="date" name="schedule_open_date[]" value="<?php echo htmlspecialchars($pi['open_date']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Open Time</label>
                            <input type="time" name="schedule_open_time[]" value="<?php echo htmlspecialchars($pi['open_time']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Close Date <span class="text-red-500">*</span></label>
                            <input type="date" name="schedule_close_date[]" value="<?php echo htmlspecialchars($pi['close_date']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Close Time</label>
                            <input type="time" name="schedule_close_time[]" value="<?php echo htmlspecialchars($pi['close_time']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500">
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <button type="button" id="add-schedule" class="px-4 py-2 bg-indigo-100 hover:bg-indigo-200 text-indigo-700 rounded-lg font-medium text-sm">
            + Add Schedule
        </button>
        
        <p class="text-xs text-gray-500 mt-2">
            Website will automatically open at the scheduled open date/time and close at the scheduled close date/time.
        </p>
        
        <?php 
        $periodsForDisplay = $settingsModel !== null ? $settingsModel->getScheduledPeriods() : [];
        if ($scheduleEnabled && !empty($periodsForDisplay)): 
            $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
            ?>
            <div class="p-3 bg-blue-50 border border-blue-200 rounded">
                <p class="text-sm text-blue-800">
                    <strong>Current Schedule<?php echo count($periodsForDisplay) > 1 ? 's' : ''; ?>:</strong>
                    <?php foreach ($periodsForDisplay as $i => $p): 
                        $openDisplay = new DateTime($p['open_time'], new DateTimeZone('Asia/Manila'));
                        $closeDisplay = new DateTime($p['close_time'], new DateTimeZone('Asia/Manila'));
                    ?>
                    <br>Session <?php echo $i + 1; ?>: <?php echo $openDisplay->format('M d, Y h:i A'); ?> → <?php echo $closeDisplay->format('M d, Y h:i A'); ?> (PH Time)
                    <?php endforeach; ?>
                    <?php 
                    // Find if now is within any period
                    $withinPeriod = false;
                    $nextPeriod = null;
                    foreach ($periodsForDisplay as $p) {
                        $openTime = new DateTime($p['open_time'], new DateTimeZone('Asia/Manila'));
                        $closeTime = new DateTime($p['close_time'], new DateTimeZone('Asia/Manila'));
                        if ($now >= $openTime && $now < $closeTime) {
                            $withinPeriod = true;
                            break;
                        }
                        if ($now < $openTime && ($nextPeriod === null || $openTime < $nextPeriod)) {
                            $nextPeriod = $openTime;
                        }
                    }
                    $scheduledOpenTime = !empty($periodsForDisplay) ? $periodsForDisplay[0]['open_time'] : null;
                    $scheduledCloseTime = !empty($periodsForDisplay) ? $periodsForDisplay[0]['close_time'] : null;
                    $openTime = $scheduledOpenTime ? new DateTime($scheduledOpenTime, new DateTimeZone('Asia/Manila')) : null;
                    $closeTime = $scheduledCloseTime ? new DateTime($scheduledCloseTime, new DateTimeZone('Asia/Manila')) : null;
                    
                    // Get actual website status from the model (most accurate)
                    $actualStatus = $settingsModel->isWebsiteOpen();
                    
                    // Calculate time differences accurately
                    if ($openTime && $now < $openTime && !$withinPeriod) {
                        // Before open time
                        $diff = $now->diff($openTime);
                        $totalSeconds = ($openTime->getTimestamp() - $now->getTimestamp());
                        $days = floor($totalSeconds / 86400);
                        $hours = floor(($totalSeconds % 86400) / 3600);
                        $minutes = floor(($totalSeconds % 3600) / 60);
                        $seconds = $totalSeconds % 60;
                    ?>
                        <br><span class="text-yellow-600 font-semibold">
                            Status: Will open in 
                            <?php 
                            $parts = [];
                            if ($days > 0) $parts[] = $days . ' day' . ($days > 1 ? 's' : '');
                            if ($hours > 0) $parts[] = $hours . ' hour' . ($hours > 1 ? 's' : '');
                            if ($minutes > 0) $parts[] = $minutes . ' minute' . ($minutes > 1 ? 's' : '');
                            if (empty($parts) && $seconds > 0) $parts[] = $seconds . ' second' . ($seconds > 1 ? 's' : '');
                            echo !empty($parts) ? implode(', ', $parts) : 'now';
                            ?>
                        </span>
                        <br><span class="text-xs text-gray-600">Current Status: <?php echo $actualStatus ? 'OPEN' : 'CLOSED'; ?> (manual control until scheduled time)</span>
                    <?php 
                    } elseif ($withinPeriod) {
                        // Within a schedule period - find which one for countdown
                        $closeTimeForCountdown = null;
                        foreach ($periodsForDisplay as $p) {
                            $ot = new DateTime($p['open_time'], new DateTimeZone('Asia/Manila'));
                            $ct = new DateTime($p['close_time'], new DateTimeZone('Asia/Manila'));
                            if ($now >= $ot && $now < $ct) { $closeTimeForCountdown = $ct; break; }
                        }
                        $closeTime = $closeTimeForCountdown ?? $closeTime;
                        $diff = $closeTime ? $now->diff($closeTime) : null;
                        $totalSeconds = $closeTime ? ($closeTime->getTimestamp() - $now->getTimestamp()) : 0;
                        $days = floor($totalSeconds / 86400);
                        $hours = floor(($totalSeconds % 86400) / 3600);
                        $minutes = floor(($totalSeconds % 3600) / 60);
                    ?>
                        <br><span class="text-green-600 font-semibold">
                            Status: Currently OPEN (within scheduled time)
                        </span>
                        <br><span class="text-xs text-gray-600">
                            Will close in 
                            <?php 
                            $parts = [];
                            if ($days > 0) $parts[] = $days . ' day' . ($days > 1 ? 's' : '');
                            if ($hours > 0) $parts[] = $hours . ' hour' . ($hours > 1 ? 's' : '');
                            if ($minutes > 0) $parts[] = $minutes . ' minute' . ($minutes > 1 ? 's' : '');
                            echo !empty($parts) ? implode(', ', $parts) : 'less than a minute';
                            ?>
                        </span>
                    <?php 
                    } else {
                        // After close time
                    ?>
                        <br><span class="text-red-600 font-semibold">
                            Status: Currently CLOSED (close time has passed)
                        </span>
                        <br><span class="text-gray-600 text-xs mt-1">Set a new schedule to open the website again</span>
                    <?php 
                    }
                    ?>
                    <br><span class="text-xs text-gray-500 mt-1">
                        Last updated: <?php echo $now->format('M d, Y h:i:s A'); ?> (Philippine Time)
                    </span>
                </p>
            </div>
        <?php endif; ?>
        
        <div class="flex justify-end">
            <button type="submit" 
                    class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-semibold transition">
                Save Schedule
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var restoreY = sessionStorage.getItem('simulation_restore_scroll');
    if (restoreY !== null) {
        sessionStorage.removeItem('simulation_restore_scroll');
        requestAnimationFrame(function() {
            window.scrollTo(0, parseInt(restoreY, 10) || 0);
        });
    }

    var container = document.getElementById('schedule-periods');
    var addBtn = document.getElementById('add-schedule');
    if (!container || !addBtn) return;

    function toggleScheduleRow(row) {
        var content = row.querySelector('.schedule-row-content');
        var chevron = row.querySelector('.schedule-chevron');
        var hidden = content.style.display === 'none';
        content.style.display = hidden ? 'block' : 'none';
        chevron.style.transform = hidden ? 'rotate(0deg)' : 'rotate(-90deg)';
    }

    function initScheduleRowToggle(row) {
        var btn = row.querySelector('.schedule-row-toggle');
        var content = row.querySelector('.schedule-row-content');
        var chevron = row.querySelector('.schedule-chevron');
        if (!btn || !content || !chevron) return;
        btn.addEventListener('click', function() { toggleScheduleRow(row); });
    }

    function updateScheduleSummary(row) {
        var openDate = row.querySelector('input[name="schedule_open_date[]"]');
        var closeDate = row.querySelector('input[name="schedule_close_date[]"]');
        var summary = row.querySelector('.schedule-summary');
        if (!summary || !openDate || !closeDate) return;
        var o = (openDate.value || '').trim();
        var c = (closeDate.value || '').trim();
        summary.textContent = (o || c) ? (o || '-') + ' → ' + (c || '-') : 'Session ' + (container.querySelectorAll('.schedule-row').length);
    }

    function addScheduleRow(openDate, openTime, closeDate, closeTime) {
        openDate = openDate || '';
        openTime = openTime || '';
        closeDate = closeDate || '';
        closeTime = closeTime || '';
        var summary = (openDate || closeDate) ? (openDate || '-') + ' → ' + (closeDate || '-') : 'Session ' + (container.querySelectorAll('.schedule-row').length + 1);
        var div = document.createElement('div');
        div.className = 'schedule-row border border-gray-200 rounded-lg overflow-hidden bg-gray-50/50';
        div.innerHTML = '<div class="flex items-center justify-between px-4 py-3 hover:bg-gray-100/50">' +
            '<button type="button" class="schedule-row-toggle flex-1 flex items-center gap-2 text-left focus:outline-none focus:ring-2 focus:ring-indigo-500 rounded">' +
            '<svg class="schedule-chevron w-5 h-5 text-gray-500 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">' +
            '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>' +
            '<span class="schedule-summary text-sm font-medium text-gray-700">' + summary + '</span></button>' +
            '<button type="button" class="remove-schedule px-3 py-1.5 bg-red-100 hover:bg-red-200 text-red-700 rounded text-sm font-medium shrink-0" title="Remove schedule">Remove</button></div>' +
            '<div class="schedule-row-content px-4 pb-4 pt-0">' +
            '<div class="grid grid-cols-2 gap-3">' +
            '<div><label class="block text-sm font-medium text-gray-700 mb-1">Open Date <span class="text-red-500">*</span></label>' +
            '<input type="date" name="schedule_open_date[]" value="' + openDate + '" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500"></div>' +
            '<div><label class="block text-sm font-medium text-gray-700 mb-1">Open Time</label>' +
            '<input type="time" name="schedule_open_time[]" value="' + openTime + '" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500"></div>' +
            '<div><label class="block text-sm font-medium text-gray-700 mb-1">Close Date <span class="text-red-500">*</span></label>' +
            '<input type="date" name="schedule_close_date[]" value="' + closeDate + '" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500"></div>' +
            '<div><label class="block text-sm font-medium text-gray-700 mb-1">Close Time</label>' +
            '<input type="time" name="schedule_close_time[]" value="' + closeTime + '" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-indigo-500"></div></div></div>';
        container.appendChild(div);
        initScheduleRowToggle(div);
        div.querySelectorAll('input[name="schedule_open_date[]"], input[name="schedule_close_date[]"]').forEach(function(inp) {
            inp.addEventListener('change', function() { updateScheduleSummary(div); });
        });
        div.querySelector('.remove-schedule').addEventListener('click', function() {
            if (container.querySelectorAll('.schedule-row').length > 1) {
                div.remove();
            } else {
                alert('At least one schedule period is required.');
            }
        });
    }

    container.querySelectorAll('.schedule-row').forEach(function(row) {
        initScheduleRowToggle(row);
        row.querySelectorAll('input[name="schedule_open_date[]"], input[name="schedule_close_date[]"]').forEach(function(inp) {
            inp.addEventListener('change', function() { updateScheduleSummary(row); });
        });
    });

    addBtn.addEventListener('click', function() { addScheduleRow('', '', '', ''); });

    container.querySelectorAll('.remove-schedule').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var row = btn.closest('.schedule-row');
            if (container.querySelectorAll('.schedule-row').length > 1) {
                row.remove();
            } else {
                alert('At least one schedule period is required.');
            }
        });
    });
});
</script>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>

