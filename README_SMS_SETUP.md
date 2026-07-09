# SMS Setup Instructions for OTP Verification

## Overview
The system now sends OTP verification codes via SMS to the mobile number provided during registration, instead of email.

## Configuration Required

### Step 1: Configure SMS Settings

Update `config/sms_config.php` or set environment variables:

```php
'provider' => 'twilio',  // or 'nexmo', 'vonage', 'custom'
'api_key' => 'your-api-key',
'api_secret' => 'your-api-secret',
'from_number' => 'your-sender-number',  // e.g., +1234567890
'enabled' => true  // Set to true to enable SMS
```

**OR** set environment variables:

```env
SMS_PROVIDER=twilio
SMS_API_KEY=your-api-key
SMS_API_SECRET=your-api-secret
SMS_FROM_NUMBER=+1234567890
SMS_ENABLED=true
```

### Step 2: Choose SMS Provider

#### Option A: Twilio (Recommended)

1. Sign up for Twilio: https://www.twilio.com/
2. Get your Account SID and Auth Token from the Twilio Console
3. Get a phone number (Twilio provides a trial number)
4. Update config:
   - `provider` = 'twilio'
   - `api_key` = Your Account SID
   - `api_secret` = Your Auth Token
   - `from_number` = Your Twilio phone number (e.g., +1234567890)

#### Option B: Nexmo/Vonage

1. Sign up for Nexmo/Vonage: https://www.nexmo.com/
2. Get your API Key and API Secret
3. Update config:
   - `provider` = 'nexmo' or 'vonage'
   - `api_key` = Your API Key
   - `api_secret` = Your API Secret
   - `from_number` = Your sender name or number

#### Option C: Custom Provider

Update the `sendWithCustom()` method in `lib/SMSService.php` to integrate your SMS provider's API.

## Mobile Number Format

Users must enter their mobile number **with country code** during registration:
- Format: `+[country code][number]`
- Examples: 
  - US: `+1234567890`
  - Philippines: `+639123456789`
  - UK: `+44123456789`

## Testing

1. Make sure SMS is configured and enabled
2. Register a new account with a valid mobile number (include country code)
3. Check your phone for the OTP code
4. Enter the code on the verification page

## Troubleshooting

### SMS Not Sending
1. **Check configuration**: Verify all SMS credentials are correct
2. **Check provider**: Make sure `SMS_ENABLED` is set to `true`
3. **Check logs**: Look in PHP error logs for SMS sending errors
4. **Verify number format**: Mobile number must include country code (e.g., +1...)
5. **Check provider balance**: Some providers require account credits

### OTP Not Received
1. Verify mobile number format (must include country code)
2. Check SMS provider logs/dashboard
3. Check PHP error logs
4. Verify SMS provider account has sufficient credits/balance
5. Check if your SMS provider requires number verification

### Registration Fails After SMS Error
If SMS sending fails, the registration process will show an error message. The user account is created but inactive. Contact support to activate the account manually.

## Notes

- **OTP Expiry**: OTP codes expire after 5 minutes
- **SMS Cost**: Sending SMS may incur costs depending on your provider
- **Trial Accounts**: Twilio and other providers offer trial accounts with limited credits
- **Production**: For production use, ensure you have sufficient SMS credits and proper provider setup
