<?php
/**
 * Migration Script: Add connecting flight support to FLIGHT table
 * 
 * Run this script once to add columns for connecting flights (1 stop, 2 stops).
 * Access via browser at this script path under your deployed site URL.
 */

require_once __DIR__ . '/auth_middleware.php';
require_once __DIR__ . '/../config/database.php';

$admin = requireAdminAccess();
$pageTitle = 'Migration: Add Connecting Flight Support';

$database = new Database();
$conn = $database->getConnection();

$success = false;
$error = null;
$message = '';

try {
    // Check if stops column already exists
    $checkQuery = "SHOW COLUMNS FROM FLIGHT LIKE 'stops'";
    $stmt = $conn->query($checkQuery);
    $columnExists = $stmt->rowCount() > 0;
    
    if ($columnExists) {
        $message = 'Connecting flight columns already exist in FLIGHT table.';
        $success = true;
    } else {
        // Add stops column (0 = direct, 1 = 1 stop, 2 = 2 stops)
        $conn->exec("ALTER TABLE FLIGHT ADD COLUMN stops INT DEFAULT 0 AFTER arrival_date");
        
        // Add first stop fields
        $conn->exec("ALTER TABLE FLIGHT ADD COLUMN stop_1_airport VARCHAR(255) NULL AFTER stops");
        $conn->exec("ALTER TABLE FLIGHT ADD COLUMN stop_1_arrival DATETIME NULL AFTER stop_1_airport");
        $conn->exec("ALTER TABLE FLIGHT ADD COLUMN stop_1_departure DATETIME NULL AFTER stop_1_arrival");
        
        // Add second stop fields
        $conn->exec("ALTER TABLE FLIGHT ADD COLUMN stop_2_airport VARCHAR(255) NULL AFTER stop_1_departure");
        $conn->exec("ALTER TABLE FLIGHT ADD COLUMN stop_2_arrival DATETIME NULL AFTER stop_2_airport");
        $conn->exec("ALTER TABLE FLIGHT ADD COLUMN stop_2_departure DATETIME NULL AFTER stop_2_arrival");
        
        // Set all existing flights to direct (0 stops)
        $conn->exec("UPDATE FLIGHT SET stops = 0 WHERE stops IS NULL");
        
        $message = 'Successfully added connecting flight support columns to FLIGHT table. All existing flights are set to direct (0 stops).';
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
            <h1 class="text-2xl font-bold text-gray-800 mb-4">Migration: Add Connecting Flight Support</h1>
            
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

