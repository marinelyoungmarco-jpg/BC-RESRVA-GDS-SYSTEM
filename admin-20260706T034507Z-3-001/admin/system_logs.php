<?php
/**
 * System Logs Review
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Admin-only page to review system logs and monitor system activity.
 * 
 * ACCESS CONTROL: Admin only (enforced via requireAdminAccess)
 * LOGS ARE READ-ONLY: No editing or deletion of individual logs allowed
 */

require_once __DIR__ . '/auth_middleware.php';

// Enforce admin access - redirect non-admin users
$admin = requireAdminAccess();
$pageTitle = 'System Logs';

require_once __DIR__ . '/../models/SystemLog.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../lib/LogHelper.php';

// Log admin action (viewing system logs)
LogHelper::logAdminAction('view_logs', 'Viewed system logs', $admin['user_id']);

$logModel = new SystemLog();
$userModel = new User();

// Sanitize filter parameters
$filterType = isset($_GET['action_type']) ? filter_var($_GET['action_type'], FILTER_SANITIZE_STRING) : null;
$filterUserRole = isset($_GET['user_role']) ? filter_var($_GET['user_role'], FILTER_SANITIZE_STRING) : null;
$filterDateFrom = isset($_GET['date_from']) ? filter_var($_GET['date_from'], FILTER_SANITIZE_STRING) : null;
$filterDateTo = isset($_GET['date_to']) ? filter_var($_GET['date_to'], FILTER_SANITIZE_STRING) : null;
$searchBookingRef = isset($_GET['search_booking']) ? filter_var($_GET['search_booking'], FILTER_SANITIZE_STRING) : null;
$searchUserId = isset($_GET['search_user_id']) ? (int)$_GET['search_user_id'] : null;
$exportFormat = isset($_GET['export']) ? filter_var($_GET['export'], FILTER_SANITIZE_STRING) : null;

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 50;
$offset = ($page - 1) * $perPage;

// Handle old log cleanup (maintenance only)
$message = '';
$messageType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_old_logs'])) {
    $days = isset($_POST['days']) ? (int)$_POST['days'] : 90;
    if ($days >= 30 && $days <= 365) { // Safety check: only allow 30-365 days
        if ($logModel->deleteOldLogs($days)) {
            $message = "Successfully deleted logs older than {$days} days.";
            $messageType = 'success';
        } else {
            $message = "Failed to delete old logs.";
            $messageType = 'error';
        }
    } else {
        $message = "Invalid retention period. Must be between 30 and 365 days.";
        $messageType = 'error';
    }
}

// Build filters array
$filters = [];
if ($filterType) $filters['type'] = $filterType;
if ($searchUserId) $filters['user_id'] = $searchUserId;
if ($filterUserRole) $filters['user_role'] = $filterUserRole;
if ($filterDateFrom) $filters['date_from'] = $filterDateFrom;
if ($filterDateTo) $filters['date_to'] = $filterDateTo;
if ($searchBookingRef) $filters['search'] = $searchBookingRef;

// Handle export
if ($exportFormat && ($exportFormat === 'pdf' || $exportFormat === 'csv')) {
    $logs = $logModel->readAllAdvanced($filters, 10000, 0); // Get all matching logs for export
    $totalLogs = $logModel->getCountAdvanced($filters);
    
    if ($exportFormat === 'pdf') {
        exportLogsToPDF($logs, $filters, $admin);
    } elseif ($exportFormat === 'csv') {
        exportLogsToCSV($logs, $filters);
    }
    exit();
}

// Helper function to extract booking reference from log context
function extractBookingReference($log) {
    if (empty($log['context'])) {
        return null;
    }
    $context = is_string($log['context']) ? json_decode($log['context'], true) : $log['context'];
    if (is_array($context) && isset($context['booking_id'])) {
        return $context['booking_id'];
    }
    return null;
}

// Helper function to check if log is critical (cancellation, failed SMS/email)
function isCriticalAction($log) {
    $criticalTypes = ['booking_cancellation', 'sms_notification', 'email_notification'];
    if (in_array($log['log_type'], $criticalTypes)) {
        // Check if it's a failure
        if ($log['log_type'] === 'sms_notification' || $log['log_type'] === 'email_notification') {
            $context = is_string($log['context']) ? json_decode($log['context'], true) : $log['context'];
            if (is_array($context) && isset($context['success']) && $context['success'] === false) {
                return true;
            }
        }
        // Cancellation is always critical
        if ($log['log_type'] === 'booking_cancellation') {
            return true;
        }
    }
    return false;
}

// Helper function to map role to USER/ADMIN format
function formatUserRole($role) {
    if (empty($role)) return '-';
    return strtoupper($role) === 'ADMIN' ? 'ADMIN' : 'USER';
}

// Get logs with advanced filtering
$logs = $logModel->readAllAdvanced($filters, $perPage, $offset);
$totalLogs = $logModel->getCountAdvanced($filters);
$totalPages = ceil($totalLogs / $perPage);

// Get unique log types for filter
$allLogs = $logModel->readAll(null, null, null, 1000, 0);
$logTypes = array_unique(array_column($allLogs, 'log_type'));
sort($logTypes);

require_once __DIR__ . '/includes/admin_header.php';
?>

<!-- Print-only header: visible only when printing -->
<div class="print-only-header" style="display: none;">
    <h1 class="text-xl font-bold text-gray-900">System Logs</h1>
    <p class="text-sm text-gray-600">Total: <?php echo number_format($totalLogs); ?> logs — Printed <?php echo date('Y-m-d H:i'); ?></p>
</div>

<div class="mb-8 flex flex-wrap items-center justify-between gap-4 no-print">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 mb-2">System Logs</h1>
        <p class="text-gray-600">Review and monitor system activity logs (Read-Only)</p>
    </div>
    <button type="button" onclick="window.print()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-semibold inline-flex items-center gap-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h2z"/></svg>
        Print
    </button>
</div>

<style>
@media print {
    @page { size: A4 landscape; margin: 0.4in; }
    body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
    .print-only-header { display: block !important; margin-bottom: 0.5rem; }
    .print-table-container {
        width: 100%;
        padding: 0;
        margin: 0;
        box-shadow: none;
        border: none;
    }
    .print-table-container .admin-table-wrap {
        overflow: visible;
    }
    .print-table-container table {
        font-size: 10px;
        width: 100%;
        table-layout: auto;
    }
    .print-table-container th,
    .print-table-container td {
        padding: 4px 6px;
        border: 1px solid #e5e7eb;
    }
    .print-table-container th {
        font-size: 9px;
        font-weight: 600;
        background: #f3f4f6 !important;
    }
    .print-table-container thead tr { break-after: avoid; }
    .print-table-container tbody tr { break-inside: avoid; }
}
</style>

<?php if ($message): ?>
    <div class="no-print mb-4 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- Filters -->
<div class="no-print bg-white rounded-lg shadow-md p-6 mb-6">
    <h2 class="text-xl font-bold text-gray-800 mb-4">Filters & Search</h2>
    <form method="GET" action="" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Action Type</label>
                <select name="action_type" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">All Action Types</option>
                    <?php foreach ($logTypes as $type): ?>
                        <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $filterType === $type ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $type))); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">User Role</label>
                <select name="user_role" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">All Roles</option>
                    <option value="student" <?php echo $filterUserRole === 'student' ? 'selected' : ''; ?>>USER (Student)</option>
                    <option value="faculty" <?php echo $filterUserRole === 'faculty' ? 'selected' : ''; ?>>USER (Faculty)</option>
                    <option value="admin" <?php echo $filterUserRole === 'admin' ? 'selected' : ''; ?>>ADMIN</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Date From</label>
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($filterDateFrom ?? ''); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Date To</label>
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($filterDateTo ?? ''); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Search by Booking Reference</label>
                <input type="text" name="search_booking" value="<?php echo htmlspecialchars($searchBookingRef ?? ''); ?>" placeholder="Enter booking reference..." class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Search by User ID</label>
                <input type="number" name="search_user_id" value="<?php echo $searchUserId ? htmlspecialchars($searchUserId) : ''; ?>" placeholder="Enter user ID..." class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
        </div>
        
        <div class="flex space-x-4">
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg font-semibold">
                Apply Filters
            </button>
            <a href="system_logs.php" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg font-semibold">
                Clear Filters
            </a>
            <?php if (!empty($filters)): ?>
                <a href="?<?php echo http_build_query(array_merge($filters, ['export' => 'pdf'])); ?>" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-semibold">
                    Export PDF
                </a>
                <a href="?<?php echo http_build_query(array_merge($filters, ['export' => 'csv'])); ?>" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-semibold">
                    Export CSV
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Logs Table -->
<div class="print-table-container bg-white rounded-lg shadow-md overflow-hidden">
    <div class="no-print p-4 bg-gray-50 border-b">
        <div class="flex justify-between items-center">
            <h2 class="text-lg font-bold text-gray-800">System Logs</h2>
            <span class="text-sm text-gray-600">Total: <?php echo number_format($totalLogs); ?> logs</span>
        </div>
    </div>
    
    <div class="admin-table-wrap overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Log ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User Role</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action Type</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action Description</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Booking Reference</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-gray-500">No logs found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): 
                        $bookingRef = extractBookingReference($log);
                        $isCritical = isCriticalAction($log);
                        $rowClass = $isCritical ? 'bg-red-50 hover:bg-red-100 border-l-4 border-red-500' : 'hover:bg-gray-50';
                    ?>
                        <tr class="<?php echo $rowClass; ?>">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-mono">
                                #<?php echo htmlspecialchars($log['log_id']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php if ($log['user_id']): ?>
                                    <?php echo htmlspecialchars($log['user_id']); ?>
                                <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900 max-w-[10rem] break-words">
                                <?php if (!empty($log['user_name'])): ?>
                                    <?php echo htmlspecialchars($log['user_name']); ?>
                                <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <?php 
                                $role = formatUserRole($log['user_role']);
                                $roleClass = $role === 'ADMIN' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800';
                                ?>
                                <span class="px-2 py-1 rounded text-xs font-semibold <?php echo $roleClass; ?>">
                                    <?php echo htmlspecialchars($role); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $log['log_type']))); ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900">
                                <div class="max-w-md break-words" title="<?php echo htmlspecialchars($log['message']); ?>">
                                    <?php if ($isCritical): ?>
                                        <span class="inline-flex items-center">
                                            <svg class="w-4 h-4 text-red-500 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                            </svg>
                                            <span class="font-semibold text-red-700"><?php echo htmlspecialchars($log['message']); ?></span>
                                        </span>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($log['message']); ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php if ($bookingRef): ?>
                                    <span class="px-2 py-1 bg-indigo-100 text-indigo-800 rounded font-mono text-xs">
                                        #<?php echo htmlspecialchars($bookingRef); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="no-print bg-gray-50 px-6 py-3 border-t border-gray-200">
            <div class="flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $perPage, $totalLogs); ?> of <?php echo number_format($totalLogs); ?> logs
                </div>
                <div class="flex space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                           class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                            Previous
                        </a>
                    <?php endif; ?>
                    <span class="px-4 py-2 bg-white border border-gray-300 rounded-lg">
                        Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                    </span>
                    <?php if ($page < $totalPages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                           class="px-4 py-2 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                            Next
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Info Box -->
<div class="no-print mt-6 bg-blue-50 border-l-4 border-blue-400 p-4 mb-4">
    <div class="flex">
        <div class="flex-shrink-0">
            <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
            </svg>
        </div>
        <div class="ml-3">
            <p class="text-sm text-blue-700">
                <strong>Read-Only Logs:</strong> All logs are read-only and cannot be edited or deleted. Critical actions (booking cancellations, failed SMS/email) are highlighted in red.
            </p>
        </div>
    </div>
</div>

<!-- Maintenance: Delete Old Logs -->
<div class="no-print mt-6 bg-white rounded-lg shadow-md p-6">
    <h2 class="text-xl font-bold text-gray-800 mb-4">Maintenance (Admin Only)</h2>
    <p class="text-sm text-gray-600 mb-4">Note: Individual logs cannot be edited or deleted. Only old logs can be cleaned up for maintenance purposes.</p>
    <form method="POST" action="" onsubmit="return adminConfirmSubmit(event, 'Are you sure you want to delete old logs? This action cannot be undone.');">
        <div class="flex items-center space-x-4">
            <label class="text-sm font-medium text-gray-700">
                Delete logs older than
                <input type="number" name="days" value="90" min="30" max="365" class="mx-2 px-3 py-1 border border-gray-300 rounded w-20">
                days
            </label>
            <button type="submit" name="delete_old_logs" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-semibold">
                Delete Old Logs
            </button>
        </div>
    </form>
</div>

<!-- Log Details Modal -->
<div id="logModal" class="no-print hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-gray-800">Log Details</h3>
            <button onclick="closeLogModal()" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
        </div>
        <div id="logDetails" class="space-y-2 text-sm">
            <!-- Details will be inserted here -->
        </div>
    </div>
</div>

<script>
function showLogDetails(log) {
    const modal = document.getElementById('logModal');
    const details = document.getElementById('logDetails');
    
    let html = `
        <div class="grid grid-cols-2 gap-4">
            <div><strong>Log ID:</strong> ${log.log_id}</div>
            <div><strong>Level:</strong> <span class="px-2 py-1 rounded ${getLevelColor(log.log_level)}">${log.log_level}</span></div>
            <div><strong>Type:</strong> ${log.log_type}</div>
            <div><strong>Date:</strong> ${log.created_at}</div>
            <div><strong>User ID:</strong> ${log.user_id || '-'}</div>
            <div><strong>User Name:</strong> ${log.user_name || '-'}</div>
            <div><strong>User Role:</strong> ${log.user_role ? log.user_role.toUpperCase() : '-'}</div>
            <div><strong>IP Address:</strong> ${log.ip_address || '-'}</div>
        </div>
        <div class="mt-4">
            <strong>Message:</strong>
            <div class="mt-2 p-3 bg-gray-50 rounded border">${escapeHtml(log.message)}</div>
        </div>
    `;
    
    if (log.context) {
        const context = typeof log.context === 'string' ? JSON.parse(log.context) : log.context;
        html += `
            <div class="mt-4">
                <strong>Context:</strong>
                <pre class="mt-2 p-3 bg-gray-50 rounded border overflow-auto text-xs">${JSON.stringify(context, null, 2)}</pre>
            </div>
        `;
        
        // Extract booking reference if available
        if (context.booking_id) {
            html += `
                <div class="mt-4">
                    <strong>Booking Reference:</strong>
                    <span class="ml-2 px-2 py-1 bg-indigo-100 text-indigo-800 rounded">#${context.booking_id}</span>
                </div>
            `;
        }
    }
    
    if (log.user_agent) {
        html += `
            <div class="mt-4">
                <strong>User Agent:</strong>
                <div class="mt-2 p-3 bg-gray-50 rounded border text-xs">${escapeHtml(log.user_agent)}</div>
            </div>
        `;
    }
    
    details.innerHTML = html;
    modal.classList.remove('hidden');
}

function closeLogModal() {
    document.getElementById('logModal').classList.add('hidden');
}

function getLevelColor(level) {
    const colors = {
        'INFO': 'bg-blue-100 text-blue-800',
        'WARNING': 'bg-yellow-100 text-yellow-800',
        'ERROR': 'bg-red-100 text-red-800',
        'DEBUG': 'bg-gray-100 text-gray-800',
        'CRITICAL': 'bg-red-200 text-red-900'
    };
    return colors[level] || 'bg-gray-100 text-gray-800';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function sanitizeContextData(context) {
    if (!context || typeof context !== 'object') {
        return context;
    }
    
    const sanitized = { ...context };
    
    // Mask phone numbers (keep last 4 digits)
    if (sanitized.phone) {
        const phone = String(sanitized.phone);
        if (phone.length > 4) {
            sanitized.phone = '***' + phone.slice(-4);
        } else {
            sanitized.phone = '***';
        }
    }
    
    // Remove any password fields
    if (sanitized.password) {
        delete sanitized.password;
    }
    
    // Remove any OTP fields
    if (sanitized.otp || sanitized.otp_code) {
        if (sanitized.otp) delete sanitized.otp;
        if (sanitized.otp_code) delete sanitized.otp_code;
    }
    
    // Mask mobile numbers
    if (sanitized.mobile_number) {
        const mobile = String(sanitized.mobile_number);
        if (mobile.length > 4) {
            sanitized.mobile_number = '***' + mobile.slice(-4);
        } else {
            sanitized.mobile_number = '***';
        }
    }
    
    return sanitized;
}

// Close modal on outside click
document.getElementById('logModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeLogModal();
    }
});
</script>

<?php
/**
 * Export logs to PDF
 */
function exportLogsToPDF($logs, $filters, $admin) {
    require_once __DIR__ . '/../lib/TicketGenerator.php';
    
    ob_start();
    ?>
    <style>
        body { font-family: Arial, sans-serif; }
        h1 { color: #1f2937; font-size: 24px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 10px; }
        th, td { padding: 6px; text-align: left; border-bottom: 1px solid #e5e7eb; }
        th { background-color: #f3f4f6; font-weight: bold; }
    </style>
    <div style="padding: 20px;">
        <h1>BC-RESERVA - System Logs Report</h1>
        <p style="color: #6b7280; margin-bottom: 20px;">
            Generated on: <?php echo date('F d, Y \a\t H:i:s'); ?><br>
            Generated by: <?php echo htmlspecialchars($admin['name']); ?><br>
            <?php if (!empty($filters['date_from']) && !empty($filters['date_to'])): ?>
                Date Range: <?php echo $filters['date_from']; ?> to <?php echo $filters['date_to']; ?><br>
            <?php endif; ?>
            Total Logs: <?php echo count($logs); ?>
        </p>
        
        <table>
            <tr>
                <th>Log ID</th>
                <th>User ID</th>
                <th>User Name</th>
                <th>User Role</th>
                <th>Action Type</th>
                <th>Action Description</th>
                <th>Booking Reference</th>
                <th>Timestamp</th>
            </tr>
            <?php foreach ($logs as $log): 
                $bookingRef = extractBookingReference($log);
            ?>
                <tr>
                    <td><?php echo htmlspecialchars($log['log_id']); ?></td>
                    <td><?php echo htmlspecialchars($log['user_id'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($log['user_name'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars(formatUserRole($log['user_role'] ?? '')); ?></td>
                    <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $log['log_type']))); ?></td>
                    <td><?php echo htmlspecialchars($log['message']); ?></td>
                    <td><?php echo $bookingRef ? '#' . htmlspecialchars($bookingRef) : '-'; ?></td>
                    <td><?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <?php
    $html = ob_get_clean();
    
    if (class_exists('TCPDF')) {
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator('BC-RESERVA');
        $pdf->SetAuthor('BC-RESERVA Admin');
        $pdf->SetTitle('System Logs Report');
        $pdf->AddPage('L'); // Landscape for wider table
        $pdf->writeHTML($html, true, false, true, false, '');
        $filename = 'system_logs_' . date('Y-m-d') . '.pdf';
        $pdf->Output($filename, 'D');
    } else {
        header('Content-Type: text/html');
        header('Content-Disposition: attachment; filename="system_logs_' . date('Y-m-d') . '.html"');
        echo $html;
    }
}

/**
 * Export logs to CSV
 */
function exportLogsToCSV($logs, $filters) {
    $filename = 'system_logs_' . date('Y-m-d') . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Write header
    fputcsv($output, ['BC-RESERVA - System Logs Report']);
    fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
    if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
        fputcsv($output, ['Date Range: ' . $filters['date_from'] . ' to ' . $filters['date_to']]);
    }
    fputcsv($output, ['Total Logs: ' . count($logs)]);
    fputcsv($output, []); // Empty row
    
    // Write column headers
    fputcsv($output, ['Log ID', 'User ID', 'User Name', 'User Role', 'Action Type', 'Action Description', 'Booking Reference', 'Timestamp']);
    
    // Write data
    foreach ($logs as $log) {
        $bookingRef = extractBookingReference($log);
        fputcsv($output, [
            $log['log_id'],
            $log['user_id'] ?? '',
            $log['user_name'] ?? '',
            formatUserRole($log['user_role'] ?? ''),
            ucfirst(str_replace('_', ' ', $log['log_type'])),
            $log['message'],
            $bookingRef ? '#' . $bookingRef : '',
            $log['created_at']
        ]);
    }
    
    fclose($output);
}
?>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
