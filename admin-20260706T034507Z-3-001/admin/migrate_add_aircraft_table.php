<?php
/**
 * Migration Script: Add AIRCRAFT table and aircraft_id to FLIGHT
 *
 * Creates AIRCRAFT master table, seeds predefined aircraft, adds aircraft_id to FLIGHT.
 * Run once via browser at this script path under your deployed site URL.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/database.php';

$admin = requireAdminAccess();
$pageTitle = 'Migration: Add Aircraft Table';

$database = new Database();
$conn = $database->getConnection();

$success = false;
$error = null;
$messages = [];

try {
    // Create AIRCRAFT table if not exists
    $conn->exec("CREATE TABLE IF NOT EXISTS AIRCRAFT (
        aircraft_id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL COMMENT 'Display name e.g. Airbus A320-200',
        capacity INT NOT NULL COMMENT 'Total seats',
        seat_layout VARCHAR(10) NOT NULL DEFAULT 'A-F' COMMENT 'A-F (6 cols) or A-D (4 cols)',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_capacity (capacity)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "AIRCRAFT table created or already exists.";

    // Seed aircraft if empty
    $count = $conn->query("SELECT COUNT(*) FROM AIRCRAFT")->fetchColumn();
    if ((int)$count === 0) {
        $conn->exec("INSERT INTO AIRCRAFT (name, capacity, seat_layout) VALUES
            ('Airbus A320-200', 180, 'A-F'),
            ('Airbus A321-200', 220, 'A-F'),
            ('Airbus A321neo', 236, 'A-F'),
            ('Boeing 737-800', 189, 'A-F'),
            ('ATR 72-600', 70, 'A-D')");
        $messages[] = "Seeded 5 aircraft.";
    } else {
        $messages[] = "AIRCRAFT already has data, skip seed.";
    }

    // Add aircraft_id to FLIGHT if not exists
    $check = $conn->query("SHOW COLUMNS FROM FLIGHT LIKE 'aircraft_id'");
    if ($check->rowCount() === 0) {
        $conn->exec("ALTER TABLE FLIGHT ADD COLUMN aircraft_id INT NULL AFTER stop_2_departure");
        $conn->exec("ALTER TABLE FLIGHT ADD INDEX idx_aircraft_id (aircraft_id)");
        try {
            $conn->exec("ALTER TABLE FLIGHT ADD CONSTRAINT fk_flight_aircraft FOREIGN KEY (aircraft_id) REFERENCES AIRCRAFT(aircraft_id) ON DELETE SET NULL");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') === false) {
                throw $e;
            }
        }
        $messages[] = "Added aircraft_id to FLIGHT.";
    } else {
        $messages[] = "Column aircraft_id already exists on FLIGHT.";
    }

    $success = true;
    array_unshift($messages, 'Migration completed.');
} catch (PDOException $e) {
    $error = $e->getMessage();
    $messages[] = 'Error: ' . $error;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-2xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-4"><?php echo $pageTitle; ?></h1>
            <?php if ($success && empty($error)): ?>
                <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">
                    <?php foreach ($messages as $m): ?>
                        <p class="text-green-800 font-semibold">✓ <?php echo htmlspecialchars($m); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                    <?php foreach ($messages as $m): ?>
                        <p class="text-red-800 font-semibold"><?php echo htmlspecialchars($m); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="mt-6">
                <a href="flights.php" class="text-blue-600 hover:underline">← Back to Manage Flights</a>
            </div>
        </div>
    </div>
</body>
</html>
