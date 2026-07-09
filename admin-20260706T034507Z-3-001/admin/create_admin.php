<?php
/**
 * Upgrade Admin to Super Admin Script
 * BC-RESERVA – GDS Booking Simulator
 * 
 * This script upgrades the existing admin@bcreserva.test account to Super Admin role.
 * IMPORTANT: Delete this file after upgrading the account for security!
 * 
 * Usage: 
 * 1. Visit this script in your browser (e.g. http://localhost/.../admin/create_admin.php or https://yourdomain.com/admin/create_admin.php)
 * 2. Or run via command line: php admin/create_admin.php
 * 3. Delete this file after use
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';

// Get database connection for direct SQL updates
$db = new Database();
$conn = $db->getConnection();

// Default admin credentials
$admin_email = 'admin@bcreserva.test';
$admin_password = 'admin123'; // Change this in production!
$admin_name = 'System Administrator';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Upgrade Admin to Super Admin - BC-RESERVA</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: green; background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0; border: 1px solid #c3e6cb; }
        .error { color: red; background: #f8d7da; padding: 15px; border-radius: 5px; margin: 15px 0; border: 1px solid #f5c6cb; }
        .info { color: #0c5460; background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 15px 0; border: 1px solid #bee5eb; }
        .warning { color: #856404; background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0; border: 1px solid #ffeaa7; }
        h1 { color: #333; border-bottom: 3px solid #dc3545; padding-bottom: 10px; }
        .credentials { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #dc3545; }
        .credentials strong { color: #dc3545; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔐 Upgrade Admin to Super Admin</h1>";

try {
    $userModel = new User();
    
    // Check if admin already exists
    $existingAdmin = $userModel->readByEmail($admin_email);
    
    if (!$existingAdmin) {
        echo "<div class='error'>
            <strong>❌ Account not found!</strong><br>
            No account found with email <code>$admin_email</code>.<br>
            Please create the admin account first, then run this script to upgrade it to Super Admin.
        </div>";
    } else {
        $currentRole = $existingAdmin['role'] ?? '';
        $isEmptyRole = empty($currentRole) || $currentRole === null;
        
        if ($currentRole === 'super_admin') {
            echo "<div class='warning'>
                <strong>ℹ️ Account is already Super Admin!</strong><br>
                Email: <code>$admin_email</code> already has Super Admin role.<br>
                No changes needed.
            </div>";
        } elseif ($currentRole === 'admin' || $isEmptyRole) {
            $updateSuccess = false;
            $errorMsg = '';
            
            // Step 1: First, ensure 'super_admin' is in the ENUM
            try {
                $alterEnumSql = "ALTER TABLE " . bc_reserva_user_table() . " MODIFY COLUMN role ENUM('student', 'instructor', 'admin', 'faculty', 'super_admin') NOT NULL";
                $alterStmt = $conn->prepare($alterEnumSql);
                if ($alterStmt->execute()) {
                    echo "<div class='info'>
                        <strong>ℹ️ Database updated:</strong> Added 'super_admin' to role ENUM.<br>
                    </div>";
                }
            } catch (Exception $e) {
                // ENUM might already include super_admin, or table name might be different
                $errorMsg .= 'ENUM update note: ' . $e->getMessage() . ' ';
            }
            
            // Step 2: Try User model update
            $userModel->user_id = $existingAdmin['user_id'];
            $userModel->school_id = $existingAdmin['school_id'] ?? null;
            $userModel->name = $existingAdmin['name'] ?? $admin_name;
            $userModel->email = $existingAdmin['email'];
            $userModel->mobile_number = $existingAdmin['mobile_number'] ?? null;
            $userModel->email_verified = $existingAdmin['email_verified'] ?? false;
            $userModel->role = 'super_admin';
            $userModel->status = $existingAdmin['status'] ?? 'active';
            $userModel->login_provider = $existingAdmin['login_provider'] ?? 'local';
            
            if ($userModel->update()) {
                $updateSuccess = true;
            } else {
                // Fallback: Direct SQL update (try both USER and users table names)
                try {
                    $roleValue = 'super_admin';
                    
                    // Try USER table (uppercase)
                    $sql = "UPDATE " . bc_reserva_user_table() . " SET role = :role WHERE email = :email";
                    $stmt = $conn->prepare($sql);
                    $stmt->bindParam(':role', $roleValue);
                    $stmt->bindParam(':email', $admin_email);
                    
                    if ($stmt->execute() && $stmt->rowCount() > 0) {
                        $updateSuccess = true;
                    } else {
                        // Try users table (lowercase)
                        $sql2 = "UPDATE users SET role = :role WHERE email = :email";
                        $stmt2 = $conn->prepare($sql2);
                        $stmt2->bindParam(':role', $roleValue);
                        $stmt2->bindParam(':email', $admin_email);
                        
                        if ($stmt2->execute() && $stmt2->rowCount() > 0) {
                            $updateSuccess = true;
                        } else {
                            $errorMsg = 'SQL Update executed but no rows affected. ';
                        }
                    }
                } catch (Exception $e) {
                    $errorMsg .= 'SQL Exception: ' . $e->getMessage();
                }
            }
            
            if ($updateSuccess) {
                // Verify the update by reading the user again
                $verifyUser = $userModel->readByEmail($admin_email);
                $verifiedRole = $verifyUser['role'] ?? '';
                
                if ($verifiedRole === 'super_admin') {
                    $actionMsg = $isEmptyRole ? 'Role set to Super Admin' : 'Admin upgraded to Super Admin';
                    echo "<div class='success'>
                        <strong>✅ $actionMsg successfully!</strong><br>
                        Email: <code>$admin_email</code> now has Super Admin role.<br>
                        <strong>Verified: Role is now 'super_admin'</strong><br>
                        <strong>You can now login at <a href='login.php' style='color: #0c5460; font-weight: bold;'>Admin Login Page</a></strong>
                    </div>";
                } else {
                    echo "<div class='warning'>
                        <strong>⚠️ Update may have succeeded, but verification shows role is: " . htmlspecialchars($verifiedRole ?: 'empty') . "</strong><br>
                        Please refresh this page to check again, or try logging in.
                    </div>";
                }
            } else {
                echo "<div class='error'>
                    <strong>❌ Failed to set Super Admin role.</strong><br>
                    Error: " . htmlspecialchars($errorMsg) . "<br>
                    Please check your database connection and try again.
                </div>";
            }
        } else {
            echo "<div class='error'>
                <strong>Error:</strong> Account with email <code>$admin_email</code> exists but has role: <code>" . htmlspecialchars($currentRole ?: 'empty/null') . "</code>.<br>
                This script upgrades accounts with 'admin' role (or empty role) to 'super_admin'.
            </div>";
        }
    }
    
    // Display account info and database diagnostics
    if ($existingAdmin) {
        $currentRole = $existingAdmin['role'] ?? '';
        $roleDisplay = empty($currentRole) ? 'empty/null (will be set to Super Admin)' : htmlspecialchars(ucfirst($currentRole));
        
        // Check current ENUM values
        $enumInfo = '';
        try {
            $enumQuery = "SHOW COLUMNS FROM " . bc_reserva_user_table() . " WHERE Field = 'role'";
            $enumStmt = $conn->prepare($enumQuery);
            $enumStmt->execute();
            $enumRow = $enumStmt->fetch(PDO::FETCH_ASSOC);
            if ($enumRow && isset($enumRow['Type'])) {
                $enumInfo = '<br><strong>Current ENUM values:</strong> ' . htmlspecialchars($enumRow['Type']);
            }
        } catch (Exception $e) {
            $enumInfo = '<br><strong>ENUM check error:</strong> ' . htmlspecialchars($e->getMessage());
        }
        
        echo "<div class='credentials'>
            <h3 style='margin-top: 0; color: #dc3545;'>Account Information:</h3>
            <p><strong>Email:</strong> <code>$admin_email</code></p>
            <p><strong>Name:</strong> " . htmlspecialchars($existingAdmin['name'] ?? $admin_name) . "</p>
            <p><strong>Current Role:</strong> " . $roleDisplay . "</p>
            <p><strong>New Role:</strong> Super Admin</p>
            <p><strong>Status:</strong> " . htmlspecialchars($existingAdmin['status'] ?? 'unknown') . "</p>
            <p><strong>User ID:</strong> " . htmlspecialchars($existingAdmin['user_id'] ?? 'N/A') . "</p>
            $enumInfo
            <p><strong>Login URL:</strong> <code><a href='login.php' target='_blank'>admin/login.php</a></code></p>
        </div>";
        
        if ($currentRole === 'super_admin') {
            echo "<div class='info'>
                <strong>ℹ️ Next Steps:</strong><br>
                1. Go to <a href='login.php' style='color: #0c5460; font-weight: bold;'>Admin Login Page</a><br>
                2. Login with your existing credentials<br>
                3. You now have Super Admin privileges
            </div>";
        } elseif ($currentRole === 'admin' || empty($currentRole)) {
            echo "<div class='info'>
                <strong>ℹ️ Next Steps:</strong><br>
                1. Refresh this page to see if the upgrade was successful<br>
                2. Go to <a href='login.php' style='color: #0c5460; font-weight: bold;'>Admin Login Page</a><br>
                3. Login with your existing credentials<br>
                4. You will have Super Admin privileges<br>
                5. <strong style='color: red;'>DELETE this file (create_admin.php) for security!</strong>
            </div>";
        }
    }
    
    echo "<div class='warning'>
        <strong>⚠️ Security Warning:</strong><br>
        - This script only upgrades existing admin accounts to Super Admin<br>
        - Delete this file after upgrading the account for security
    </div>";

} catch (Exception $e) {
    echo "<div class='error'>
        <strong>Error:</strong><br>
        " . htmlspecialchars($e->getMessage()) . "<br><br>
        <strong>Common Solutions:</strong><br>
        1. Make sure the database is set up correctly<br>
        2. Check that the USER table exists<br>
        3. Verify database connection settings in config/database.php
    </div>";
}

echo "</div></body></html>";
?>

