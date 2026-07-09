<?php
/**
 * Migration Script: Create FLIGHT_FARE table for multi-cabin pricing
 *
 * One flight can have multiple cabin fares (Economy, Premium Economy, Business, First Class)
 * each with its own price and baggage. Backfills from existing FLIGHT.price and FLIGHT.fare_class.
 * Run once via browser at this script path under your deployed site URL.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/database.php';

$admin = requireAdminAccess();
$pageTitle = 'Migration: Add FLIGHT_FARE (Multi-Cabin)';

$database = new Database();
$conn = $database->getConnection();

$success = false;
$error = null;
$messages = [];

try {
    // Check if table already exists
    $exists = $conn->query("SHOW TABLES LIKE 'FLIGHT_FARE'")->rowCount() > 0;
    if ($exists) {
        $messages[] = 'Table FLIGHT_FARE already exists.';
        // Add meal column if missing (for tables created before meal was added)
        $cols = $conn->query("SHOW COLUMNS FROM FLIGHT_FARE LIKE 'meal'");
        if ($cols->rowCount() === 0) {
            $conn->exec("ALTER TABLE FLIGHT_FARE ADD COLUMN meal VARCHAR(50) NULL DEFAULT 'Snack Only' AFTER price");
            $messages[] = 'Added column meal to FLIGHT_FARE.';
        }
        $success = true;
    } else {
        $conn->exec("
            CREATE TABLE FLIGHT_FARE (
                flight_id INT NOT NULL,
                fare_class VARCHAR(50) NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                meal VARCHAR(50) NULL DEFAULT 'Snack Only',
                cabin_baggage_kg INT NULL,
                checked_baggage_kg INT NULL,
                PRIMARY KEY (flight_id, fare_class),
                CONSTRAINT fk_flight_fare_flight FOREIGN KEY (flight_id) REFERENCES FLIGHT(flight_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $messages[] = 'Created table FLIGHT_FARE.';

        // Backfill: one row per flight from FLIGHT.price, FLIGHT.fare_class, FLIGHT.meal
        $stmt = $conn->query("
            INSERT INTO FLIGHT_FARE (flight_id, fare_class, price, meal, cabin_baggage_kg, checked_baggage_kg)
            SELECT flight_id, COALESCE(NULLIF(TRIM(fare_class), ''), 'Economy'), COALESCE(price, 0), COALESCE(NULLIF(TRIM(meal), ''), 'Snack Only'), cabin_baggage_kg, checked_baggage_kg
            FROM FLIGHT
        ");
        $count = $stmt->rowCount();
        $messages[] = 'Backfilled ' . $count . ' cabin fare(s) from FLIGHT.';
        $success = true;
    }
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
