<?php
/**
 * Migration: Aircraft seat config (total_rows, exit_rows) + FLIGHT_SEAT table
 * Updates AIRCRAFT with total_rows and exit_rows; creates FLIGHT_SEAT.
 * Run once: /admin/migrate_add_aircraft_seat_and_flight_seat.php
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/database.php';

$admin = requireAdminAccess();
$pageTitle = 'Migration: Aircraft Seat Config & FLIGHT_SEAT';

$database = new Database();
$conn = $database->getConnection();

$success = false;
$messages = [];

$addColumn = function ($table, $col, $sql) use ($conn, &$messages) {
    $check = $conn->query("SHOW COLUMNS FROM `$table` LIKE " . $conn->quote($col));
    if ($check->rowCount() > 0) {
        $messages[] = "Column `$table`.`$col` already exists.";
        return;
    }
    $conn->exec($sql);
    $messages[] = "Added `$table`.`$col`.";
};

try {
    // AIRCRAFT: total_rows, exit_rows (seat_layout already exists; we use "3-3" / "2-2" in app)
    $addColumn('AIRCRAFT', 'total_rows', "ALTER TABLE AIRCRAFT ADD COLUMN total_rows INT NULL COMMENT 'Number of seat rows' AFTER capacity");
    $addColumn('AIRCRAFT', 'exit_rows', "ALTER TABLE AIRCRAFT ADD COLUMN exit_rows VARCHAR(50) NULL COMMENT 'Comma-separated exit row numbers' AFTER seat_layout");

    // Update seat_layout to 3-3 / 2-2 and set total_rows, exit_rows for existing aircraft
    $conn->exec("UPDATE AIRCRAFT SET seat_layout = '3-3', total_rows = 30, exit_rows = '12,15' WHERE name = 'Airbus A320-200'");
    $conn->exec("UPDATE AIRCRAFT SET seat_layout = '3-3', total_rows = 37, exit_rows = '14,18' WHERE name = 'Airbus A321-200'");
    $conn->exec("UPDATE AIRCRAFT SET seat_layout = '3-3', total_rows = 39, exit_rows = '15,20' WHERE name = 'Airbus A321neo'");
    $conn->exec("UPDATE AIRCRAFT SET seat_layout = '3-3', total_rows = 31, exit_rows = '12,16' WHERE name = 'Boeing 737-800'");
    $conn->exec("UPDATE AIRCRAFT SET seat_layout = '2-2', total_rows = 18, exit_rows = '9', capacity = 72 WHERE name = 'ATR 72-600'");
    $messages[] = "Updated AIRCRAFT seat config (layout 3-3/2-2, total_rows, exit_rows).";

    // FLIGHT_SEAT table
    $conn->exec("CREATE TABLE IF NOT EXISTS FLIGHT_SEAT (
        flight_seat_id INT AUTO_INCREMENT PRIMARY KEY,
        flight_id INT NOT NULL,
        seat_number VARCHAR(10) NOT NULL,
        seat_row INT NOT NULL,
        seat_col CHAR(1) NOT NULL,
        seat_type VARCHAR(20) NOT NULL DEFAULT 'Standard',
        is_available TINYINT(1) NOT NULL DEFAULT 1,
        is_exit_row TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_flight_seat (flight_id, seat_number),
        INDEX idx_flight_id (flight_id),
        INDEX idx_flight_available (flight_id, is_available),
        FOREIGN KEY (flight_id) REFERENCES FLIGHT(flight_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "FLIGHT_SEAT table created or already exists.";

    $success = true;
    array_unshift($messages, 'Migration completed.');
} catch (PDOException $e) {
    $messages[] = 'Error: ' . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $pageTitle; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-4"><?php echo $pageTitle; ?></h1>
            <div class="mb-4 <?php echo $success ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200'; ?> rounded-lg p-4">
                <?php foreach ($messages as $m): ?>
                    <p class="<?php echo $success ? 'text-green-800' : 'text-red-800'; ?> font-semibold"><?php echo $success ? '✓ ' : ''; ?><?php echo htmlspecialchars($m); ?></p>
                <?php endforeach; ?>
            </div>
            <a href="flights.php" class="text-blue-600 hover:underline">← Back to Manage Flights</a>
        </div>
    </div>
</body>
</html>
