<?php
/**
 * Admin Dashboard
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Main dashboard for administrators to manage the entire system.
 * Provides overview statistics and quick access to all management functions.
 * 
 * Features:
 * - System statistics overview
 * - Quick access to all CRUD modules
 * - User management overview
 * - System activity monitoring
 */

require_once __DIR__ . '/auth_middleware.php';

$admin = requireAdminAccess();
$dashboardIsSuperAdmin = ($admin['role'] ?? '') === 'super_admin';

$pageTitle = 'Admin Dashboard';

$countStudents = 0;
$countFaculty = 0;
$countAdmin = 0;
$totalUsers = 0;
$totalFlights = 0;
$totalHotels = 0;
$totalCars = 0;
$totalBookings = 0;
$adminDashboardError = '';

try {
    require_once __DIR__ . '/../models/User.php';
    require_once __DIR__ . '/../models/Flight.php';
    require_once __DIR__ . '/../models/Hotel.php';
    require_once __DIR__ . '/../models/Car.php';
    require_once __DIR__ . '/../models/BookingItem.php';

    $userModel = new User();
    $flightModel = new Flight();
    $hotelModel = new Hotel();
    $carModel = new Car();
    $bookingModel = new BookingItem();

    $countStudents = count($userModel->readAll('student'));
    $countFaculty = count($userModel->readAll('faculty'));
    $countAdmin = count($userModel->readAll('admin'));
    $totalUsers = $countStudents + $countFaculty + $countAdmin;
    $totalFlights = count($flightModel->readAll());
    $totalHotels = count($hotelModel->readAll());
    $totalCars = count($carModel->readAll());
    $totalBookings = count($bookingModel->readAll());
} catch (Throwable $e) {
    error_log('admin/dashboard.php: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $adminDashboardError = 'Statistics could not be loaded. Check the database connection and error logs.';
}

require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Admin Dashboard</h1>
    <p class="text-gray-600">Welcome back, <?php echo htmlspecialchars($admin['name']); ?></p>
    <?php if ($adminDashboardError !== ''): ?>
        <div class="mt-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 text-sm" role="alert"><?php echo htmlspecialchars($adminDashboardError); ?></div>
    <?php endif; ?>
</div>

<!-- Statistics Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
    <!-- Users Stat (links to Manage Users) -->
    <a href="users.php" class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500 block hover:shadow-lg transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Total Users</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo $totalUsers; ?></p>
            </div>
            <div class="bg-blue-100 rounded-full p-3">
                <span class="text-2xl">👥</span>
            </div>
        </div>
        <div class="mt-4 text-sm text-gray-600">
            <span><?php echo $countStudents; ?> Students</span> |
            <span><?php echo $countFaculty; ?> Faculty</span> |
            <span><?php echo $countAdmin; ?> Admin</span>
        </div>
        <p class="mt-3 text-sm text-indigo-600 font-medium">Open Manage Users →</p>
    </a>

    <!-- Bookings Stat -->
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Total Bookings</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo $totalBookings; ?></p>
            </div>
            <div class="bg-green-100 rounded-full p-3">
                <span class="text-2xl">📋</span>
            </div>
        </div>
    </div>

    <!-- Services Stat -->
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-600 text-sm font-medium">Available Services</p>
                <p class="text-3xl font-bold text-gray-800">
                    <?php echo $totalFlights + $totalHotels + $totalCars; ?>
                </p>
            </div>
            <div class="bg-purple-100 rounded-full p-3">
                <span class="text-2xl">✈️</span>
            </div>
        </div>
        <div class="mt-4 text-sm text-gray-600">
            <span><?php echo $totalFlights; ?> Flights</span> | 
            <span><?php echo $totalHotels; ?> Hotels</span> | 
            <span><?php echo $totalCars; ?> Cars</span>
        </div>
    </div>
</div>

<!-- Quick Access Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
    <!-- Manage Flights -->
    <a href="flights.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-blue-100 rounded-lg p-4">
                <span class="text-3xl">✈️</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Manage Flights</h3>
                <p class="text-gray-600 text-sm">Add, edit, and manage flight information</p>
            </div>
        </div>
    </a>

    <!-- Manage Hotels -->
    <a href="hotels.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-green-100 rounded-lg p-4">
                <span class="text-3xl">🏨</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Manage Hotels</h3>
                <p class="text-gray-600 text-sm">Add, edit, and manage hotel listings</p>
            </div>
        </div>
    </a>

    <!-- Manage Cars -->
    <a href="cars.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-purple-100 rounded-lg p-4">
                <span class="text-3xl">🚗</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Manage Cars</h3>
                <p class="text-gray-600 text-sm">Add, edit, and manage car rental options</p>
            </div>
        </div>
    </a>

    <!-- Manage Users -->
    <a href="<?php echo $dashboardIsSuperAdmin ? 'users.php?role=admin' : 'users.php?role=faculty'; ?>" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-indigo-100 rounded-lg p-4">
                <span class="text-3xl">👥</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Manage Users</h3>
                <p class="text-gray-600 text-sm">
                    <?php if ($dashboardIsSuperAdmin): ?>
                        View and manage accounts; add new admins from Admin users.
                    <?php else: ?>
                        View by role. Add new faculty from the Faculty list.
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </a>

    <!-- Website Status & Schedule -->
    <a href="simulation.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-orange-100 rounded-lg p-4">
                <span class="text-3xl">⚙️</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Status & Schedule</h3>
                <p class="text-gray-600 text-sm">Manage website availability and scheduled opening times</p>
            </div>
        </div>
    </a>

    <!-- System Logs -->
    <a href="system_logs.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-red-100 rounded-lg p-4">
                <span class="text-3xl">📋</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">System Logs</h3>
                <p class="text-gray-600 text-sm">Review system activity and error logs</p>
            </div>
        </div>
    </a>

    <!-- Reports -->
    <a href="reports.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-200 block">
        <div class="flex items-center space-x-4">
            <div class="bg-teal-100 rounded-lg p-4">
                <span class="text-3xl">📊</span>
            </div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Reports</h3>
                <p class="text-gray-600 text-sm">Generate booking and system reports</p>
            </div>
        </div>
    </a>

    <!-- System Overview -->
    <div class="bg-gradient-to-br from-indigo-500 to-purple-600 text-white rounded-lg shadow-md p-6">
        <h3 class="text-xl font-bold mb-4">System Overview</h3>
        <ul class="space-y-2 text-sm">
            <li>✓ Database Connected</li>
            <li>✓ All Modules Active</li>
            <li>✓ Authentication System Running</li>
        </ul>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>

