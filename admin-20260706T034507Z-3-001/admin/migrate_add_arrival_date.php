<?php
/**
 * Migration Script: Add arrival_date column to FLIGHT table
 * 
 * Run this script once to add the arrival_date column to your FLIGHT table.
 * Access via browser at this script path under your deployed site URL.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/database.php';

$admin = requireAdminAccess();
$pageTitle = 'Migration: Add Flight Arrival Date';

$database = new Database();
$conn = $database->getConnection();

$success = false;
$error = null;
$message = '';

try {
    // Check if column already exists
    $checkQuery = "SHOW COLUMNS FROM FLIGHT LIKE 'arrival_date'";
    $stmt = $conn->query($checkQuery);
    $columnExists = $stmt->rowCount() > 0;
    
    if ($columnExists) {
        $message = 'Arrival date column already exists in FLIGHT table.';
        $success = true;
    } else {
        // Add arrival_date column
        $alterQuery = "ALTER TABLE FLIGHT
                      ADD COLUMN arrival_date DATETIME NULL AFTER departure_date";
        $conn->exec($alterQuery);
        
        // If duration column exists, calculate arrival_date from departure_date + duration
        $checkDurationQuery = "SHOW COLUMNS FROM FLIGHT LIKE 'duration'";
        $durationStmt = $conn->query($checkDurationQuery);
        if ($durationStmt->rowCount() > 0) {
            // Update existing flights: arrival_date = departure_date + duration hours
            $updateQuery = "UPDATE FLIGHT 
                           SET arrival_date = DATE_ADD(departure_date, INTERVAL (duration * 60) MINUTE)
                           WHERE arrival_date IS NULL";
            $conn->exec($updateQuery);
            $message = 'Successfully added arrival_date column to FLIGHT table and calculated arrival times from existing duration values.';
        } else {
            $message = 'Successfully added arrival_date column to FLIGHT table.';
        }
        $success = true;
    }
} catch (PDOException $e) {
    $error = $e->getMessage();
    $message = 'Error: ' . $error;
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
            <h1 class="text-2xl font-bold text-gray-800 mb-4">Migration: Add Flight Arrival Date Column</h1>
            
            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">
                    <p class="text-green-800 font-semibold">✓ <?php echo htmlspecialchars($message); ?></p>
                </div>
            <?php else: ?>
                <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                    <p class="text-red-800 font-semibold">✗ <?php echo htmlspecialchars($message); ?></p>
                </div>
            <?php endif; ?>
            
            <div class="mt-6">
                <a href="flights.php" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg">
                    ← Back to Flights Management
                </a>
            </div>
            
            <?php if ($error): ?>
                <div class="mt-4 bg-gray-50 border border-gray-200 rounded-lg p-4">
                    <p class="text-sm font-semibold text-gray-700 mb-2">Error Details:</p>
                    <pre class="text-xs text-gray-600 overflow-auto"><?php echo htmlspecialchars($error); ?></pre>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

