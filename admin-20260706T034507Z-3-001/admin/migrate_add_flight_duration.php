<?php
/**
 * Migration Script: Add duration column to FLIGHT table
 * 
 * Run this script once to add the duration column to your FLIGHT table.
 * Access via browser at this script path under your deployed site URL.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/database.php';

$admin = requireAdminAccess();
$pageTitle = 'Migration: Add Flight Duration';

$database = new Database();
$conn = $database->getConnection();

$success = false;
$error = null;
$message = '';

try {
    // Check if column already exists
    $checkQuery = "SHOW COLUMNS FROM FLIGHT LIKE 'duration'";
    $stmt = $conn->query($checkQuery);
    $columnExists = $stmt->rowCount() > 0;
    
    if ($columnExists) {
        $message = 'Duration column already exists in FLIGHT table.';
        $success = true;
    } else {
        // Add duration column (removed COMMENT for MariaDB compatibility)
        $alterQuery = "ALTER TABLE FLIGHT
                      ADD COLUMN duration DECIMAL(4, 2) NOT NULL DEFAULT 1.00 AFTER departure_date";
        $conn->exec($alterQuery);
        
        // Update existing flights with default duration
        $updateQuery = "UPDATE FLIGHT SET duration = 1.00 WHERE duration = 0.00 OR duration IS NULL";
        $conn->exec($updateQuery);
        
        $message = 'Successfully added duration column to FLIGHT table and updated existing records.';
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
            <h1 class="text-2xl font-bold text-gray-800 mb-4">Migration: Add Flight Duration Column</h1>
            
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

