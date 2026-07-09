<?php
/**
 * Report PDF Template
 * BC-RESERVA – GDS Booking Simulator
 * 
 * PDF template for report exports
 */

$reportTitle = ucfirst(str_replace('_', ' ', $reportType));
?>

<style>
    body { font-family: Arial, sans-serif; }
    h1 { color: #1f2937; font-size: 24px; margin-bottom: 10px; }
    h2 { color: #374151; font-size: 18px; margin-top: 20px; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { padding: 8px; text-align: left; border-bottom: 1px solid #e5e7eb; }
    th { background-color: #f3f4f6; font-weight: bold; }
    .summary-box { background: #f9fafb; padding: 15px; margin: 10px 0; border-left: 4px solid #3b82f6; }
    .stat { display: inline-block; margin: 10px 20px 10px 0; }
    .stat-label { font-size: 12px; color: #6b7280; }
    .stat-value { font-size: 24px; font-weight: bold; color: #1f2937; }
</style>

<div style="padding: 20px;">
    <h1>BC-RESERVA - <?php echo $reportTitle; ?> Report</h1>
    <p style="color: #6b7280; margin-bottom: 20px;">
        Generated on: <?php echo date('F d, Y \a\t H:i:s'); ?><br>
        <?php if ($startDate && $endDate): ?>
            Date Range: <?php echo date('M d, Y', strtotime($startDate)); ?> - <?php echo date('M d, Y', strtotime($endDate)); ?>
        <?php endif; ?>
    </p>
    
    <?php
    switch ($reportType) {
        case 'booking_summary':
            ?>
            <div class="summary-box">
                <div class="stat">
                    <div class="stat-label">Total Bookings</div>
                    <div class="stat-value"><?php echo number_format($reportData['total_bookings']); ?></div>
                </div>
            </div>
            
            <h2>Breakdown by Service Type</h2>
            <table>
                <tr><th>Service Type</th><th>Count</th></tr>
                <?php foreach ($reportData['by_type'] as $type): ?>
                    <tr>
                        <td><?php echo ucfirst($type['booking_type']); ?></td>
                        <td><?php echo number_format($type['count']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            
            <h2>Breakdown by Status</h2>
            <table>
                <tr><th>Status</th><th>Count</th></tr>
                <?php foreach ($reportData['by_status'] as $status): ?>
                    <tr>
                        <td><?php echo ucfirst($status['status']); ?></td>
                        <td><?php echo number_format($status['count']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            
            <h2>Confirmed/Cancelled</h2>
            <table>
                <tr><th>Status</th><th>Count</th></tr>
                <tr>
                    <td>Confirmed</td>
                    <td><?php echo number_format($reportData['confirmed_cancelled']['confirmed']); ?></td>
                </tr>
                <tr>
                    <td>Cancelled</td>
                    <td><?php echo number_format($reportData['confirmed_cancelled']['cancelled']); ?></td>
                </tr>
            </table>
            <?php
            break;
            
        case 'date_based':
            ?>
            <h2>Summary by Service Type</h2>
            <table>
                <tr><th>Service Type</th><th>Total Count</th></tr>
                <?php foreach ($reportData['summary'] as $summary): ?>
                    <tr>
                        <td><?php echo ucfirst($summary['booking_type']); ?></td>
                        <td><?php echo number_format($summary['total_count']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            
            <h2>Detailed Breakdown</h2>
            <table>
                <tr><th>Period</th><th>Service Type</th><th>Count</th></tr>
                <?php foreach ($reportData['bookings'] as $booking): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($booking['period']); ?></td>
                        <td><?php echo ucfirst($booking['booking_type']); ?></td>
                        <td><?php echo number_format($booking['count']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <?php
            break;
            
        case 'cancellation':
            ?>
            <h2>Cancellation Summary</h2>
            <table>
                <tr><th>Service Type</th><th>Cancelled Count</th></tr>
                <?php foreach ($reportData['summary'] as $summary): ?>
                    <tr>
                        <td><?php echo ucfirst($summary['booking_type']); ?></td>
                        <td><?php echo number_format($summary['count']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            
            <h2>Cancelled Bookings</h2>
            <table>
                <tr>
                    <th>Booking ID</th>
                    <th>Type</th>
                    <th>Booking Date</th>
                    <th>Cancellation Date</th>
                    <th>Student</th>
                    <th>Email</th>
                </tr>
                <?php foreach ($reportData['cancellations'] as $cancellation): ?>
                    <tr>
                        <td>#<?php echo $cancellation['booking_item_id']; ?></td>
                        <td><?php echo ucfirst($cancellation['booking_type']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($cancellation['booking_date'])); ?></td>
                        <td><?php echo date('M d, Y H:i', strtotime($cancellation['cancellation_date'])); ?></td>
                        <td><?php echo htmlspecialchars($cancellation['student_name'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($cancellation['student_email'] ?? 'N/A'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <?php
            break;
            
        case 'service_utilization':
            ?>
            <p class="summary-box">Displays how frequently each service is used. Use this report to analyze service usage trends and support admin decision-making.</p>
            <h2>Service Utilization Summary</h2>
            <table>
                <tr><th>Service Name</th><th>Total Bookings</th></tr>
                <?php if (!empty($reportData['services'])): ?>
                    <?php foreach ($reportData['services'] as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['service_name']); ?></td>
                            <td><?php echo number_format($row['total_bookings']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="2">No service utilization data available.</td></tr>
                <?php endif; ?>
            </table>
            <?php
            break;
            
        case 'package_type':
            ?>
            <h2>Package Type Summary</h2>
            <table>
                <tr><th>Package Type</th><th>Total Count</th></tr>
                <?php if (!empty($reportData['summary'])): ?>
                    <?php foreach ($reportData['summary'] as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['package_type']); ?></td>
                            <td><?php echo number_format($row['total_count']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="2">No package data available.</td></tr>
                <?php endif; ?>
            </table>
            
            <h2>Package Bookings Detail</h2>
            <table>
                <tr>
                    <th>Booking ID</th>
                    <th>Package Type</th>
                    <th>Booking Date</th>
                    <th>Status</th>
                    <th>Student</th>
                    <th>Email</th>
                </tr>
                <?php if (!empty($reportData['packages'])): ?>
                    <?php foreach ($reportData['packages'] as $row): ?>
                        <tr>
                            <td>#<?php echo $row['booking_item_id']; ?></td>
                            <td><?php echo htmlspecialchars($row['package_type'] ?? 'N/A'); ?></td>
                            <td><?php echo date('M d, Y', strtotime($row['booking_date'])); ?></td>
                            <td><?php echo ucfirst($row['status']); ?></td>
                            <td><?php echo htmlspecialchars($row['student_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['student_email'] ?? 'N/A'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6">No package bookings found.</td></tr>
                <?php endif; ?>
            </table>
            <?php
            break;
            
        case 'student_performance':
            $sum = $reportData['summary'] ?? [];
            ?>
            <div class="summary-box">
                <div class="stat">
                    <div class="stat-label">Total Students</div>
                    <div class="stat-value"><?php echo number_format($sum['total_students'] ?? 0); ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">Total Bookings</div>
                    <div class="stat-value"><?php echo number_format($sum['total_bookings'] ?? 0); ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">Average Grade</div>
                    <div class="stat-value"><?php echo isset($sum['average_grade']) && $sum['average_grade'] !== null ? number_format($sum['average_grade'], 1) . '%' : 'N/A'; ?></div>
                </div>
            </div>
            
            <h2>Student Performance Detail</h2>
            <table>
                <tr>
                    <th>Student Name</th>
                    <th>Email</th>
                    <th>Total Bookings</th>
                    <th>Confirmed</th>
                    <th>Cancelled</th>
                    <th>Average Grade</th>
                    <th>Last Booking</th>
                </tr>
                <?php if (!empty($reportData['students'])): ?>
                    <?php foreach ($reportData['students'] as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['student_email']); ?></td>
                            <td><?php echo number_format($row['total_bookings']); ?></td>
                            <td><?php echo number_format($row['confirmed_bookings']); ?></td>
                            <td><?php echo number_format($row['cancelled_bookings']); ?></td>
                            <td><?php echo isset($row['average_grade']) && $row['average_grade'] !== null ? number_format($row['average_grade'], 1) . '%' : 'N/A'; ?></td>
                            <td><?php echo !empty($row['last_booking_date']) ? date('M d, Y', strtotime($row['last_booking_date'])) : 'N/A'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7">No student performance data available.</td></tr>
                <?php endif; ?>
            </table>
            <?php
            break;
            
        case 'system_activity':
            $sum = $reportData['summary'] ?? [];
            ?>
            <div class="summary-box">
                <div class="stat">
                    <div class="stat-label">Total Bookings</div>
                    <div class="stat-value"><?php echo number_format($sum['total_bookings'] ?? 0); ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">Total Notifications</div>
                    <div class="stat-value"><?php echo number_format($sum['total_notifications'] ?? 0); ?></div>
                </div>
                <div class="stat">
                    <div class="stat-label">Active Students</div>
                    <div class="stat-value"><?php echo number_format($sum['active_students'] ?? 0); ?></div>
                </div>
            </div>
            
            <h2>Daily Activity Breakdown</h2>
            <table>
                <tr>
                    <th>Date</th>
                    <th>Bookings</th>
                    <th>Active Students</th>
                    <th>Notifications Sent</th>
                </tr>
                <?php if (!empty($reportData['activities'])): ?>
                    <?php foreach ($reportData['activities'] as $row): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($row['activity_date'])); ?></td>
                            <td><?php echo number_format($row['bookings_count']); ?></td>
                            <td><?php echo number_format($row['students_active']); ?></td>
                            <td><?php echo number_format($row['notifications_sent']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4">No daily activity data available.</td></tr>
                <?php endif; ?>
            </table>
            <?php
            break;
            
        case 'notification':
            ?>
            <h2>Summary by Notification Type</h2>
            <table>
                <tr><th>Type</th><th>Count</th></tr>
                <?php foreach ($reportData['summary'] as $summary): ?>
                    <tr>
                        <td><?php echo ucfirst($summary['type']); ?></td>
                        <td><?php echo number_format($summary['count']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            
            <h2>Email & SMS Status</h2>
            <table>
                <tr><th>Channel</th><th>Status</th><th>Count</th></tr>
                <tr><td>Email</td><td>Sent</td><td><?php echo $reportData['email_status']['sent']; ?></td></tr>
                <tr><td>Email</td><td>Failed</td><td><?php echo $reportData['email_status']['failed']; ?></td></tr>
                <tr><td>SMS</td><td>Sent</td><td><?php echo $reportData['sms_status']['sent']; ?></td></tr>
                <tr><td>SMS</td><td>Failed</td><td><?php echo $reportData['sms_status']['failed']; ?></td></tr>
            </table>
            
            <h2>All Notifications</h2>
            <table>
                <tr>
                    <th>Notification ID</th>
                    <th>Type</th>
                    <th>Sent Date</th>
                    <th>Booking ID</th>
                    <th>Booking Type</th>
                    <th>Student</th>
                </tr>
                <?php foreach ($reportData['notifications'] as $notification): ?>
                    <tr>
                        <td>#<?php echo $notification['notification_id']; ?></td>
                        <td><?php echo htmlspecialchars($notification['type']); ?></td>
                        <td><?php echo date('M d, Y H:i', strtotime($notification['sent_date'])); ?></td>
                        <td>#<?php echo $notification['booking_item_id']; ?></td>
                        <td><?php echo ucfirst($notification['booking_type'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($notification['student_name'] ?? 'N/A'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <?php
            break;
    }
    ?>
    
    <p style="margin-top: 30px; font-size: 10px; color: #9ca3af; text-align: center;">
        BC-RESERVA – GDS Booking Simulator | Generated by <?php echo isset($admin) ? htmlspecialchars($admin['name']) : 'Admin'; ?>
    </p>
</div>
