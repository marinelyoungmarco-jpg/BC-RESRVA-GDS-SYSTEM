<?php
/**
 * Footer Component
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Provides consistent footer across all pages.
 */
?>
    </main>

    <!-- Footer -->
    <footer class="no-print bg-gray-800 text-white mt-12">
        <div class="container mx-auto px-4 py-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- About -->
                <div>
                    <h3 class="text-lg font-bold mb-4">BC-RESERVA</h3>
                    <p class="text-gray-400 text-sm">
                        GDS Booking Simulator - Academic simulation system for travel booking education.
                        No real services or payments are processed.
                    </p>
                </div>

                <!-- Quick Links -->
                <div>
                    <h3 class="text-lg font-bold mb-4">Quick Links</h3>
                    <ul class="space-y-2 text-sm">
                        <?php if (isset($currentUser) && $currentUser): ?>
                            <?php if ($currentUser['role'] === 'admin'): ?>
                                <li><a href="../admin/dashboard.php" class="text-gray-400 hover:text-white">Admin Dashboard</a></li>
                                <li><a href="../admin/flights.php" class="text-gray-400 hover:text-white">Manage Flights</a></li>
                                <li><a href="../admin/users.php" class="text-gray-400 hover:text-white">Manage Users</a></li>
                            <?php elseif ($currentUser['role'] === 'faculty'): ?>
                                <li><a href="../faculty/dashboard.php" class="text-gray-400 hover:text-white">Faculty Dashboard</a></li>
                                <li><a href="../faculty/students.php" class="text-gray-400 hover:text-white">View All Students</a></li>
                                <li><a href="../faculty/grades.php" class="text-gray-400 hover:text-white">Grade Management</a></li>
                            <?php elseif ($currentUser['role'] === 'student'): ?>
                                <li><a href="../student/dashboard.php" class="text-gray-400 hover:text-white">Student Dashboard</a></li>
                                <li><a href="../student/bookings.php" class="text-gray-400 hover:text-white">My Bookings</a></li>
                                <li><a href="../student/grades.php" class="text-gray-400 hover:text-white">My Grades</a></li>
                            <?php endif; ?>
                        <?php else: ?>
                            <li><a href="../login.php" class="text-gray-400 hover:text-white">Login</a></li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Contact/Info -->
                <div>
                    <h3 class="text-lg font-bold mb-4">System Info</h3>
                    <ul class="space-y-2 text-sm text-gray-400">
                        <li>Version: 1.0.0</li>
                        <li>Academic Use Only</li>
                        <li>No Real Payments</li>
                    </ul>
                </div>
            </div>

            <!-- Copyright -->
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-sm text-gray-400">
                <p>&copy; <?php echo date('Y'); ?> BC-RESERVA GDS Booking Simulator. All rights reserved.</p>
                <p class="mt-2">This is an academic simulation system. No real travel services are provided.</p>
            </div>
        </div>
    </footer>
</body>
</html>

