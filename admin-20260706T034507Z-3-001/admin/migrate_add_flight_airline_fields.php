<?php
/**
 * Migration Script: Add airline-system fields to FLIGHT table
 *
 * Adds: fare_class, cabin_baggage_kg, checked_baggage_kg, flight_status, total_seats.
 * Run once via browser at this script path under your deployed site URL.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/database.php';

$admin = requireAdminAccess();
$pageTitle = 'Migration: Add Flight Airline Fields';

$database = new Database();
$conn = $database->getConnection();

$success = false;
$error = null;
$messages = [];

$addColumnIfNotExists = function ($name, $sql) use ($conn, &$messages) {
    $check = $conn->query("SHOW COLUMNS FROM FLIGHT LIKE " . $conn->quote($name));
    if ($check->rowCount() > 0) {
        $messages[] = "Column `$name` already exists.";
        return true;
    }
    $conn->exec($sql);
    $messages[] = "Added column `$name`.";
    return true;
};

try {
    $addColumnIfNotExists('fare_class', "ALTER TABLE FLIGHT ADD COLUMN fare_class VARCHAR(50) NULL DEFAULT 'Economy' AFTER meal");
    $addColumnIfNotExists('cabin_baggage_kg', "ALTER TABLE FLIGHT ADD COLUMN cabin_baggage_kg INT NULL AFTER fare_class");
    $addColumnIfNotExists('checked_baggage_kg', "ALTER TABLE FLIGHT ADD COLUMN checked_baggage_kg INT NULL AFTER cabin_baggage_kg");
    $addColumnIfNotExists('flight_status', "ALTER TABLE FLIGHT ADD COLUMN flight_status VARCHAR(50) NULL DEFAULT 'Scheduled' AFTER checked_baggage_kg");
    $addColumnIfNotExists('total_seats', "ALTER TABLE FLIGHT ADD COLUMN total_seats INT NULL AFTER flight_status");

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
