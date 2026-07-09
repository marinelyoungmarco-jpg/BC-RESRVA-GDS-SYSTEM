<?php
/**
 * SMS Configuration
 * BC-RESERVA – GDS Booking Simulator
 * 
 * SMS API configuration for sending SMS notifications.
 * Use environment variables or update these values directly.
 * 
 * Supports various SMS providers (Twilio, Nexmo/Vonage, IPROG SMS, etc.)
 * 
 * For IPROG SMS:
 * - provider: 'iprogsms'
 * - api_key: Your IPROG SMS API token
 * - sms_provider: Optional (0, 1, or 2) - Provider selection
 */

return [
    'provider' => $_ENV['SMS_PROVIDER'] ?? 'iprogsms', // twilio, nexmo, iprogsms, custom
    'api_key' => $_ENV['SMS_API_KEY'] ?? '8bdb516a9cf24c5190624010029db2929f3c4245', // IPROG SMS API token (or Twilio Account SID for Twilio)
    'api_secret' => $_ENV['SMS_API_SECRET'] ?? '', // Twilio Auth Token (not needed for IPROG SMS)
    'from_number' => $_ENV['SMS_FROM_NUMBER'] ?? '', // Twilio phone number (not needed for IPROG SMS)
    'sms_provider' => isset($_ENV['SMS_PROVIDER_OPTION']) ? $_ENV['SMS_PROVIDER_OPTION'] : null, // IPROG SMS provider option (0, 1, or 2)
    'enabled' => isset($_ENV['SMS_ENABLED']) ? filter_var($_ENV['SMS_ENABLED'], FILTER_VALIDATE_BOOLEAN) : true
];
