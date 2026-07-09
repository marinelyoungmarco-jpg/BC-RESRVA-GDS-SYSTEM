<?php
/**
 * SMS Test Script
 * Use this to test SMS sending with Twilio
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/lib/SMSService.php';
require_once __DIR__ . '/config/sms_config.php';

echo "<h1>SMS Service Test</h1>";

// Load configuration
$config = require __DIR__ . '/config/sms_config.php';

echo "<h2>Configuration:</h2>";
echo "<pre>";
print_r($config);
echo "</pre>";

// Check if SMS is enabled
if (!$config['enabled']) {
    echo "<p style='color: red;'>ERROR: SMS is disabled in configuration!</p>";
    exit;
}

// Check if Twilio SDK is loaded
if (class_exists('Twilio\Rest\Client')) {
    echo "<p style='color: green;'>✓ Twilio PHP SDK is loaded</p>";
} else {
    echo "<p style='color: orange;'>⚠ Twilio PHP SDK is NOT loaded - will use curl fallback</p>";
}

// Test SMS sending
if (isset($_GET['test'])) {
    $mobile_number = $_GET['mobile'] ?? '+639482848418'; // Default test number
    
    echo "<h2>Testing SMS Send:</h2>";
    echo "<p>Mobile Number: " . htmlspecialchars($mobile_number) . "</p>";
    
    try {
        SMSService::init();
        $otpCode = '123456'; // Test OTP
        $result = SMSService::sendOTP($mobile_number, $otpCode);
        
        if ($result) {
            echo "<p style='color: green; font-size: 20px;'>✓ SUCCESS: SMS sent successfully!</p>";
        } else {
            echo "<p style='color: red; font-size: 20px;'>✗ FAILED: SMS sending returned false</p>";
            echo "<p>Check PHP error log for details.</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red; font-size: 20px;'>✗ EXCEPTION: " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    }
} else {
    echo "<h2>Test SMS Sending:</h2>";
    echo "<p>To test SMS sending, add ?test=1&mobile=+639482848418 to the URL</p>";
    echo "<p><a href='?test=1&mobile=+639482848418'>Test with default number (+639482848418)</a></p>";
    echo "<form method='GET'>";
    echo "<input type='hidden' name='test' value='1'>";
    echo "<label>Mobile Number (with country code): <input type='text' name='mobile' value='+639482848418' required></label>";
    echo "<button type='submit'>Test SMS</button>";
    echo "</form>";
}

echo "<hr>";
echo "<h2>Debug Info:</h2>";
echo "<p>PHP Version: " . PHP_VERSION . "</p>";
echo "<p>Error Log Location: " . ini_get('error_log') . "</p>";
?>
