<?php
/**
 * Report Display Template
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Displays report results based on report type
 */

switch ($reportType) {
    case 'booking_summary':
        ?>
        <div class="space-y-6">
            <!-- Total Bookings -->
            <div class="bg-indigo-50 rounded-lg p-6 border-l-4 border-indigo-500">
                <h3 class="text-xl font-bold text-gray-800 mb-2">Total Bookings</h3>
                <p class="text-4xl font-bold text-indigo-600"><?php echo number_format($reportData['total_bookings']); ?></p>
            </div>
            
            <!-- Breakdown by Type -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Breakdown by Service Type</h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <?php foreach ($reportData['by_type'] as $type): ?>
                        <div class="bg-white border rounded-lg p-4">
                            <p class="text-sm text-gray-600"><?php echo ucfirst($type['booking_type']); ?></p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($type['count']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Breakdown by Status -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Breakdown by Status</h3>
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <?php foreach ($reportData['by_status'] as $status): ?>
                        <div class="bg-white border rounded-lg p-4">
                            <p class="text-sm text-gray-600"><?php echo ucfirst($status['status']); ?></p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($status['count']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Confirmed/Cancelled -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Confirmed/Cancelled</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-green-50 rounded-lg p-6 border-l-4 border-green-500">
                        <p class="text-sm text-gray-600 mb-2">Confirmed</p>
                        <p class="text-3xl font-bold text-green-600"><?php echo number_format($reportData['confirmed_cancelled']['confirmed']); ?></p>
                    </div>
                    <div class="bg-red-50 rounded-lg p-6 border-l-4 border-red-500">
                        <p class="text-sm text-gray-600 mb-2">Cancelled</p>
                        <p class="text-3xl font-bold text-red-600"><?php echo number_format($reportData['confirmed_cancelled']['cancelled']); ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;
        
    case 'date_based':
        ?>
        <div class="space-y-6">
            <?php if (isset($reportData['error'])): ?>
                <div class="bg-red-50 border border-red-200 rounded-lg p-4">
                    <p class="text-red-800 font-semibold"><?php echo htmlspecialchars($reportData['error']); ?></p>
                </div>
            <?php else: ?>
                <!-- Summary by Type -->
                <div>
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Summary by Service Type</h3>
                    <?php if (!empty($reportData['summary']) && is_array($reportData['summary'])): ?>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                            <?php foreach ($reportData['summary'] as $summary): ?>
                                <div class="bg-white border rounded-lg p-4">
                                    <p class="text-sm text-gray-600"><?php echo ucfirst($summary['booking_type']); ?></p>
                                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($summary['total_count']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <p class="text-yellow-800">No summary data available. Please select a date range.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Detailed Table -->
                <div>
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Detailed Breakdown</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Period</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Service Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Count</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (!empty($reportData['bookings']) && is_array($reportData['bookings'])): ?>
                                    <?php foreach ($reportData['bookings'] as $booking): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($booking['period']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo ucfirst($booking['booking_type']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo number_format($booking['count']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="px-6 py-4 text-center text-gray-500">No booking data available. Please select a date range.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        break;
        
    case 'cancellation':
        ?>
        <div class="space-y-6">
            <!-- Summary -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Cancellation Summary by Type</h3>
                <?php if (!empty($reportData['summary']) && is_array($reportData['summary'])): ?>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <?php foreach ($reportData['summary'] as $summary): ?>
                            <div class="bg-white border rounded-lg p-4">
                                <p class="text-sm text-gray-600"><?php echo ucfirst($summary['booking_type']); ?></p>
                                <p class="text-2xl font-bold text-gray-800"><?php echo number_format($summary['count']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <p class="text-yellow-800">No cancellation summary available.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Cancelled Bookings Table -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Cancelled Bookings</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booking ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booking Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cancellation Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($reportData['cancellations']) || !is_array($reportData['cancellations'])): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">No cancellations found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reportData['cancellations'] as $cancellation): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">#<?php echo $cancellation['booking_item_id']; ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="px-2 py-1 rounded bg-indigo-100 text-indigo-800 text-xs">
                                                <?php echo ucfirst($cancellation['booking_type']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo date('M d, Y', strtotime($cancellation['booking_date'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo date('M d, Y H:i', strtotime($cancellation['cancellation_date'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($cancellation['student_name'] ?? 'N/A'); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($cancellation['student_email'] ?? 'N/A'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        break;
        
    case 'package_type':
        ?>
        <div class="space-y-6">
            <!-- Summary by Package Type -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Summary by Package Type</h3>
                <?php if (!empty($reportData['summary']) && is_array($reportData['summary'])): ?>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <?php foreach ($reportData['summary'] as $summary): ?>
                            <div class="bg-white border rounded-lg p-4">
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($summary['package_type']); ?></p>
                                <p class="text-2xl font-bold text-gray-800"><?php echo number_format($summary['total_count']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <p class="text-yellow-800">No package data available.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Package Bookings Table -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Package Bookings</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booking ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Package Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booking Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($reportData['packages']) || !is_array($reportData['packages'])): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">No package bookings found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reportData['packages'] as $package): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">#<?php echo $package['booking_item_id']; ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="px-2 py-1 rounded bg-indigo-100 text-indigo-800 text-xs">
                                                <?php echo htmlspecialchars($package['package_type']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo date('M d, Y', strtotime($package['booking_date'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="px-2 py-1 rounded <?php echo $package['status'] === 'confirmed' ? 'bg-green-100 text-green-800' : ($package['status'] === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800'); ?> text-xs">
                                                <?php echo ucfirst($package['status']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($package['student_name'] ?? 'N/A'); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($package['student_email'] ?? 'N/A'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        break;
        
    case 'student_performance':
        ?>
        <div class="space-y-6">
            <!-- Summary Statistics -->
            <?php if (!empty($reportData['summary'])): ?>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-indigo-50 rounded-lg p-6 border-l-4 border-indigo-500">
                        <h3 class="text-sm font-semibold text-gray-600 mb-2">Total Students</h3>
                        <p class="text-3xl font-bold text-indigo-600"><?php echo number_format($reportData['summary']['total_students'] ?? 0); ?></p>
                    </div>
                    <div class="bg-blue-50 rounded-lg p-6 border-l-4 border-blue-500">
                        <h3 class="text-sm font-semibold text-gray-600 mb-2">Total Bookings</h3>
                        <p class="text-3xl font-bold text-blue-600"><?php echo number_format($reportData['summary']['total_bookings'] ?? 0); ?></p>
                    </div>
                    <div class="bg-green-50 rounded-lg p-6 border-l-4 border-green-500">
                        <h3 class="text-sm font-semibold text-gray-600 mb-2">Average Rating</h3>
                        <p class="text-3xl font-bold text-green-600"><?php echo $reportData['summary']['average_grade'] ? number_format($reportData['summary']['average_grade'], 1) . '%' : 'N/A'; ?></p>
                    </div>
                    <div class="bg-purple-50 rounded-lg p-6 border-l-4 border-purple-500">
                        <h3 class="text-sm font-semibold text-gray-600 mb-2">Graded Bookings</h3>
                        <p class="text-3xl font-bold text-purple-600"><?php echo number_format($reportData['summary']['graded_count'] ?? 0); ?></p>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Student Performance Table -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Student Performance Details</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Bookings</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Confirmed</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cancelled</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Average Rating</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Graded</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last Booking</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($reportData['students']) || !is_array($reportData['students'])): ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-4 text-center text-gray-500">No student data available</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reportData['students'] as $student): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($student['student_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($student['student_email']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo number_format($student['total_bookings']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-green-600 font-semibold"><?php echo number_format($student['confirmed_bookings']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-red-600 font-semibold"><?php echo number_format($student['cancelled_bookings']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <?php echo $student['average_grade'] ? number_format($student['average_grade'], 1) . '%' : 'N/A'; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo number_format($student['graded_bookings']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $student['last_booking_date'] ? date('M d, Y', strtotime($student['last_booking_date'])) : 'N/A'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        break;
        
    case 'service_utilization':
        ?>
        <div class="space-y-6">
            <!-- Report Purpose -->
            <div class="bg-indigo-50 border-l-4 border-indigo-500 p-4 rounded-r-lg">
                <p class="text-sm text-indigo-800"><strong>Purpose:</strong> Analyze service usage trends to support admin decision-making on resource allocation and service promotion.</p>
            </div>
            
            <!-- Bar Chart Visualization -->
            <?php if (!empty($reportData['services']) && is_array($reportData['services'])): ?>
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Service Utilization – Bar Chart</h3>
                <div class="bg-white border rounded-lg p-6">
                    <canvas id="serviceUtilizationChart" height="120"></canvas>
                </div>
            </div>
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('serviceUtilizationChart');
                if (ctx) {
                    const services = <?php echo json_encode(array_column($reportData['services'], 'service_name')); ?>;
                    const totals = <?php echo json_encode(array_column($reportData['services'], 'total_bookings')); ?>;
                    new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: services,
                            datasets: [{
                                label: 'Total Bookings',
                                data: totals,
                                backgroundColor: ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b'],
                                borderColor: ['#2563eb', '#059669', '#7c3aed', '#d97706'],
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: { beginAtZero: true, ticks: { stepSize: 1 } },
                                x: { grid: { display: false } }
                            }
                        }
                    });
                }
            });
            </script>
            <?php endif; ?>
            
            <!-- Service Utilization Table -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Service Utilization – Table</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Service Name</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Bookings</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($reportData['services']) || !is_array($reportData['services'])): ?>
                                <tr>
                                    <td colspan="2" class="px-6 py-4 text-center text-gray-500">No service utilization data available.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reportData['services'] as $service): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($service['service_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right font-semibold"><?php echo number_format($service['total_bookings']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        break;
        
    case 'notification':
        ?>
        <div class="space-y-6">
            <!-- Summary by Type -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Summary by Notification Type</h3>
                <?php if (!empty($reportData['summary']) && is_array($reportData['summary'])): ?>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                        <?php foreach ($reportData['summary'] as $summary): ?>
                            <div class="bg-white border rounded-lg p-4">
                                <p class="text-sm text-gray-600"><?php echo ucfirst($summary['type']); ?></p>
                                <p class="text-2xl font-bold text-gray-800"><?php echo number_format($summary['count']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                        <p class="text-yellow-800">No notification summary available.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Email/SMS Status -->
            <?php if (!empty($reportData['email_status']) || !empty($reportData['sms_status'])): ?>
                <div>
                    <h3 class="text-lg font-bold text-gray-800 mb-4">Email & SMS Status</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div class="bg-blue-50 rounded-lg p-6 border-l-4 border-blue-500">
                            <h4 class="font-bold text-gray-800 mb-2">Email</h4>
                            <p class="text-sm text-gray-600">Sent: <span class="font-bold text-green-600"><?php echo $reportData['email_status']['sent'] ?? 0; ?></span></p>
                            <p class="text-sm text-gray-600">Failed: <span class="font-bold text-red-600"><?php echo $reportData['email_status']['failed'] ?? 0; ?></span></p>
                        </div>
                        <div class="bg-green-50 rounded-lg p-6 border-l-4 border-green-500">
                            <h4 class="font-bold text-gray-800 mb-2">SMS</h4>
                            <p class="text-sm text-gray-600">Sent: <span class="font-bold text-green-600"><?php echo $reportData['sms_status']['sent'] ?? 0; ?></span></p>
                            <p class="text-sm text-gray-600">Failed: <span class="font-bold text-red-600"><?php echo $reportData['sms_status']['failed'] ?? 0; ?></span></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Notifications Table -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">All Notifications</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Notification ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sent Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booking ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Booking Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($reportData['notifications']) || !is_array($reportData['notifications'])): ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-4 text-center text-gray-500">No notifications found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reportData['notifications'] as $notification): ?>
                                    <?php
                                    // Determine status from content
                                    $content = strtolower($notification['content'] ?? '');
                                    $isSuccess = (strpos($content, 'successfully') !== false || strpos($content, 'sent successfully') !== false);
                                    $isFailed = (strpos($content, 'failed') !== false || strpos($content, 'fail') !== false);
                                    ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">#<?php echo $notification['notification_id']; ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="px-2 py-1 rounded <?php echo $notification['type'] === 'email_confirmation' ? 'bg-blue-100 text-blue-800' : ($notification['type'] === 'sms_confirmation' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'); ?> text-xs">
                                                <?php echo str_replace('_', ' ', ucfirst($notification['type'])); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <?php if ($isSuccess): ?>
                                                <span class="px-2 py-1 rounded bg-green-100 text-green-800 text-xs font-semibold">Success</span>
                                            <?php elseif ($isFailed): ?>
                                                <span class="px-2 py-1 rounded bg-red-100 text-red-800 text-xs font-semibold">Failed</span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 rounded bg-gray-100 text-gray-800 text-xs">Unknown</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo date('M d, Y H:i', strtotime($notification['sent_date'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">#<?php echo $notification['booking_item_id']; ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <span class="px-2 py-1 rounded bg-indigo-100 text-indigo-800 text-xs">
                                                <?php echo ucfirst($notification['booking_type'] ?? 'N/A'); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($notification['student_name'] ?? 'N/A'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        break;
        
    case 'system_activity':
        ?>
        <div class="space-y-6">
            <!-- Summary Statistics -->
            <?php if (!empty($reportData['summary'])): ?>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <div class="bg-indigo-50 rounded-lg p-6 border-l-4 border-indigo-500">
                        <h3 class="text-sm font-semibold text-gray-600 mb-2">Total Bookings</h3>
                        <p class="text-3xl font-bold text-indigo-600"><?php echo number_format($reportData['summary']['total_bookings'] ?? 0); ?></p>
                    </div>
                    <div class="bg-blue-50 rounded-lg p-6 border-l-4 border-blue-500">
                        <h3 class="text-sm font-semibold text-gray-600 mb-2">Total Notifications</h3>
                        <p class="text-3xl font-bold text-blue-600"><?php echo number_format($reportData['summary']['total_notifications'] ?? 0); ?></p>
                    </div>
                    <div class="bg-green-50 rounded-lg p-6 border-l-4 border-green-500">
                        <h3 class="text-sm font-semibold text-gray-600 mb-2">Active Students</h3>
                        <p class="text-3xl font-bold text-green-600"><?php echo number_format($reportData['summary']['active_students'] ?? 0); ?></p>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Daily Activity Table -->
            <div>
                <h3 class="text-lg font-bold text-gray-800 mb-4">Daily Activity Breakdown</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bookings</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Active Students</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Notifications Sent</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($reportData['activities']) || !is_array($reportData['activities'])): ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-4 text-center text-gray-500">No activity data available</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reportData['activities'] as $activity): ?>
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo date('M d, Y', strtotime($activity['activity_date'])); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo number_format($activity['bookings_count']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo number_format($activity['students_active']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo number_format($activity['notifications_sent']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        break;
}
?>
