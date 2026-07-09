<?php
/**
 * SMS Service
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles sending SMS notifications via various providers.
 * Supports Twilio, Nexmo/Vonage, IPROG SMS, and custom APIs.
 * 
 * Requirements:
 * - SMS API credentials (configured via environment variables)
 */

require_once __DIR__ . '/../config/sms_config.php';
require_once __DIR__ . '/../config/database.php';

// Try to load Twilio PHP SDK if available
// First try Composer autoload
$twilioAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($twilioAutoload)) {
    require_once $twilioAutoload;
} else {
    // Try Twilio SDK autoload (manual installation)
    $twilioManualPath = __DIR__ . '/../twilio-php-main/src/Twilio/autoload.php';
    if (file_exists($twilioManualPath)) {
        require_once $twilioManualPath;
    }
}

class SMSService {
    private static $config;
    
    /**
     * Initialize SMS service
     */
    public static function init() {
        self::$config = require __DIR__ . '/../config/sms_config.php';
    }
    
    /**
     * Send SMS
     * @param string $to Recipient phone number (with country code, e.g., +1234567890)
     * @param string $message SMS message text
     * @param int $bookingItemId Optional booking ID for logging
     * @return bool True if successful, false otherwise
     */
    public static function send($to, $message, $bookingItemId = null) {
        if (!self::$config) {
            self::init();
        }
        
        // Check if SMS is enabled
        if (!self::$config['enabled']) {
            error_log('SMS sending is disabled in configuration');
            return false;
        }
        
        $status = 'FAILED';
        $errorMessage = null;
        
        try {
            // Send based on provider
            $success = false;
            switch (self::$config['provider']) {
                case 'twilio':
                    $success = self::sendWithTwilio($to, $message);
                    break;
                case 'nexmo':
                case 'vonage':
                    $success = self::sendWithNexmo($to, $message);
                    break;
                case 'iprogsms':
                    $success = self::sendWithIprogsms($to, $message);
                    break;
                case 'custom':
                    $success = self::sendWithCustom($to, $message);
                    break;
                default:
                    error_log('Unknown SMS provider: ' . self::$config['provider']);
                    return false;
            }
            
            if ($success) {
                $status = 'SENT';
            } else {
                $errorMessage = 'SMS sending returned false (no exception thrown)';
                error_log('SMS sending failed: ' . $errorMessage);
            }
            
        } catch (Exception $e) {
            $status = 'FAILED';
            $errorMessage = $e->getMessage();
            error_log('SMS sending failed: ' . $errorMessage);
            error_log('SMS sending exception trace: ' . $e->getTraceAsString());
            // Re-throw the exception so caller can see the actual error
            throw $e;
        }
        
        // Log SMS attempt
        if ($bookingItemId) {
            self::logSMS($bookingItemId, $to, $message, $status, $errorMessage);
        }
        
        return $status === 'SENT';
    }
    
    /**
     * Send SMS using Twilio API (PHP SDK)
     * @param string $to Recipient phone number
     * @param string $message SMS message
     * @return bool True if successful
     */
    private static function sendWithTwilio($to, $message) {
        $accountSid = self::$config['api_key'];
        $authToken = self::$config['api_secret'];
        $fromNumber = self::$config['from_number'];
        
        if (empty($accountSid) || empty($authToken) || empty($fromNumber)) {
            throw new Exception('Twilio credentials not configured. Please set SMS_API_KEY (Account SID), SMS_API_SECRET (Auth Token), and SMS_FROM_NUMBER in config/sms_config.php');
        }
        
        // Normalize phone numbers to E.164 format (remove spaces, dashes, parentheses)
        $to = preg_replace('/[^0-9+]/', '', $to);
        $fromNumber = preg_replace('/[^0-9+]/', '', $fromNumber);
        
        // Ensure both numbers start with +
        if (substr($to, 0, 1) !== '+') {
            $to = '+' . $to;
        }
        if (substr($fromNumber, 0, 1) !== '+') {
            $fromNumber = '+' . $fromNumber;
        }
        
        // Check if Twilio PHP SDK is available
        if (!class_exists('Twilio\Rest\Client')) {
            // Fallback to curl if SDK not available
            return self::sendWithTwilioCurl($to, $message, $accountSid, $authToken, $fromNumber);
        }
        
        // Normalize phone numbers to E.164 format (remove spaces, dashes, parentheses)
        $to = preg_replace('/[^0-9+]/', '', $to);
        $fromNumber = preg_replace('/[^0-9+]/', '', $fromNumber);
        
        // Ensure both numbers start with +
        if (substr($to, 0, 1) !== '+') {
            $to = '+' . $to;
        }
        if (substr($fromNumber, 0, 1) !== '+') {
            $fromNumber = '+' . $fromNumber;
        }
        
        try {
            // Use Twilio PHP SDK
            $client = new \Twilio\Rest\Client($accountSid, $authToken);
            
            // Send SMS message
            $client->messages->create(
                $to,  // The number to send to
                [
                    'from' => $fromNumber,  // Your Twilio number
                    'body' => $message      // The message body
                ]
            );
            
            return true;
            
        } catch (Exception $e) {
            throw new Exception('Twilio API error: ' . $e->getMessage());
        }
    }
    
    /**
     * Send SMS using Twilio API (Curl fallback if SDK not available)
     * @param string $to Recipient phone number
     * @param string $message SMS message
     * @param string $accountSid Twilio Account SID
     * @param string $authToken Twilio Auth Token
     * @param string $fromNumber Twilio phone number
     * @return bool True if successful
     */
    private static function sendWithTwilioCurl($to, $message, $accountSid, $authToken, $fromNumber) {
        // Normalize phone numbers for comparison (remove spaces, dashes, etc.)
        $normalizedTo = preg_replace('/[^0-9+]/', '', $to);
        $normalizedFrom = preg_replace('/[^0-9+]/', '', $fromNumber);
        
        // Check if 'To' and 'From' numbers are the same
        if ($normalizedTo === $normalizedFrom) {
            throw new Exception('Cannot send SMS: The recipient number cannot be the same as your Twilio phone number. Please use a different phone number for testing.');
        }
        
        $url = "https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json";
        
        $data = [
            'From' => $fromNumber,
            'To' => $to,
            'Body' => $message
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $accountSid . ':' . $authToken);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception('Twilio cURL error: ' . $curlError);
        }
        
        if ($httpCode !== 201) {
            $errorData = json_decode($response, true);
            $errorMessage = 'Unknown error';
            
            if (isset($errorData['message'])) {
                $errorMessage = $errorData['message'];
            } elseif (isset($errorData['error_text'])) {
                $errorMessage = $errorData['error_text'];
            } elseif (!empty($response)) {
                $errorMessage = $response;
            }
            
            error_log('Twilio API error response: ' . $response);
            throw new Exception('Twilio API error (HTTP ' . $httpCode . '): ' . $errorMessage);
        }
        
        return true;
    }
    
    /**
     * Send SMS using Nexmo/Vonage API
     * @param string $to Recipient phone number
     * @param string $message SMS message
     * @return bool True if successful
     */
    private static function sendWithNexmo($to, $message) {
        $apiKey = self::$config['api_key'];
        $apiSecret = self::$config['api_secret'];
        $fromNumber = self::$config['from_number'];
        
        if (empty($apiKey) || empty($apiSecret) || empty($fromNumber)) {
            throw new Exception('Nexmo/Vonage credentials not configured');
        }
        
        $url = 'https://rest.nexmo.com/sms/json';
        
        $data = [
            'api_key' => $apiKey,
            'api_secret' => $apiSecret,
            'from' => $fromNumber,
            'to' => $to,
            'text' => $message
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($httpCode !== 200 || (isset($result['messages'][0]['status']) && $result['messages'][0]['status'] !== '0')) {
            $errorMsg = isset($result['messages'][0]['error-text']) ? $result['messages'][0]['error-text'] : 'Unknown error';
            throw new Exception('Nexmo/Vonage API error: ' . $errorMsg);
        }
        
        return true;
    }
    
    /**
     * Send SMS using IPROG SMS API
     * @param string $to Recipient phone number
     * @param string $message SMS message
     * @return bool True if successful
     */
    private static function sendWithIprogsms($to, $message) {
        $apiToken = self::$config['api_key'];
        $smsProvider = self::$config['sms_provider'] ?? null; // Optional: 0, 1, or 2
        
        if (empty($apiToken)) {
            throw new Exception('IPROG SMS API token not configured. Please set SMS_API_KEY (API Token) in config/sms_config.php');
        }
        
        // Normalize phone number (remove spaces, dashes, parentheses, but keep +)
        $phoneNumber = preg_replace('/[^0-9+]/', '', $to);
        
        // Remove leading + if present (IPROG SMS may not require it)
        $phoneNumber = ltrim($phoneNumber, '+');
        
        $url = 'https://sms.iprogtech.com/api/v1/sms_messages';
        
        $data = [
            'api_token' => $apiToken,
            'phone_number' => $phoneNumber,
            'message' => $message
        ];
        
        // Add optional sms_provider if configured
        if ($smsProvider !== null) {
            $data['sms_provider'] = $smsProvider;
        }
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception('IPROG SMS cURL error: ' . $curlError);
        }
        
        $result = json_decode($response, true);
        
        // IPROG SMS returns status 200 on success
        if ($httpCode !== 200) {
            $errorMessage = 'Unknown error';
            
            if (isset($result['message'])) {
                $errorMessage = is_array($result['message']) ? json_encode($result['message']) : $result['message'];
            } elseif (isset($result['error'])) {
                $errorMessage = is_array($result['error']) ? json_encode($result['error']) : $result['error'];
            } elseif (!empty($response)) {
                $errorMessage = $response;
            }
            
            error_log('IPROG SMS API error response: ' . $response);
            throw new Exception('IPROG SMS API error (HTTP ' . $httpCode . '): ' . $errorMessage);
        }
        
        // Check if response indicates success
        if (isset($result['status']) && $result['status'] == 200) {
            return true;
        } elseif (isset($result['message'])) {
            // Handle both string and array message formats
            $message = is_array($result['message']) ? json_encode($result['message']) : $result['message'];
            if (is_string($message) && stripos($message, 'successfully') !== false) {
                return true;
            }
        }
        
        // If we get here, check for message_id which also indicates success
        if (isset($result['message_id'])) {
            return true;
        }
        
        // If no clear success indicator, log and throw error
        $errorMessage = 'Unknown error';
        if (isset($result['message'])) {
            $errorMessage = is_array($result['message']) ? json_encode($result['message']) : $result['message'];
        }
        error_log('IPROG SMS API error: ' . $errorMessage);
        error_log('IPROG SMS API full response: ' . $response);
        throw new Exception('IPROG SMS API error: ' . $errorMessage);
    }
    
    /**
     * Send SMS using custom API (override this method for custom implementation)
     * @param string $to Recipient phone number
     * @param string $message SMS message
     * @return bool True if successful
     */
    private static function sendWithCustom($to, $message) {
        // Implement custom SMS API here
        // For now, just log that it would be sent
        error_log("Custom SMS would be sent to {$to}: {$message}");
        return false; // Return false to indicate not implemented
    }
    
    /**
     * Send OTP verification SMS
     * @param string $to Recipient phone number (with country code, e.g., +1234567890)
     * @param string $otpCode 6-digit OTP code
     * @return bool True if successful
     */
    public static function sendOTP($to, $otpCode) {
        $message = "BC-RESERVA: Your verification code is {$otpCode}. This code will expire in 5 minutes. Do not share this code with anyone.";
        return self::send($to, $message);
    }
    
    /**
     * Send booking confirmation SMS
     * @param string $to Recipient phone number
     * @param string $bookingReference Booking reference number
     * @param int $bookingItemId Booking item ID for logging
     * @return bool True if successful
     */
    public static function sendBookingConfirmation($to, $bookingReference, $bookingItemId) {
        $message = "Your booking {$bookingReference} is CONFIRMED.\nE-ticket has been sent to your email.\nThank you for booking.";
        return self::send($to, $message, $bookingItemId);
    }
    
    /**
     * Log SMS sending attempt
     * @param int $bookingItemId Booking item ID
     * @param string $mobileNumber Mobile number
     * @param string $message SMS message
     * @param string $status Status (SENT, FAILED, PENDING)
     * @param string|null $errorMessage Error message if failed
     */
    private static function logSMS($bookingItemId, $mobileNumber, $message, $status, $errorMessage = null) {
        try {
            $database = new Database();
            $conn = $database->getConnection();
            
            $query = "INSERT INTO SMS_LOG (booking_item_id, mobile_number, message, status, error_message, sent_at, created_at)
                      VALUES (:booking_item_id, :mobile_number, :message, :status, :error_message, :sent_at, NOW())";
            
            $stmt = $conn->prepare($query);
            $sentAt = ($status === 'SENT') ? date('Y-m-d H:i:s') : null;
            
            $stmt->bindParam(':booking_item_id', $bookingItemId, PDO::PARAM_INT);
            $stmt->bindParam(':mobile_number', $mobileNumber);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':error_message', $errorMessage);
            $stmt->bindParam(':sent_at', $sentAt);
            
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log('Failed to log SMS: ' . $e->getMessage());
        }
    }
}

// Initialize on load
SMSService::init();
