# Twilio SMS Setup Instructions

## Quick Setup Guide

### Step 1: Get Twilio Credentials

1. Sign up for Twilio: https://www.twilio.com/try-twilio
2. Get your Account SID and Auth Token from: https://console.twilio.com/
3. Get a phone number (Twilio provides a trial number): https://console.twilio.com/us1/develop/phone-numbers/manage/search

### Step 2: Configure SMS Settings

Update `config/sms_config.php`:

```php
return [
    'provider' => 'twilio',
    'api_key' => 'ACXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX',  // Your Account SID
    'api_secret' => 'your_auth_token_here',              // Your Auth Token
    'from_number' => '+15017250604',                     // Your Twilio phone number (include + and country code)
    'enabled' => true
];
```

**Important:**
- `api_key` = Your Twilio Account SID (starts with "AC")
- `api_secret` = Your Twilio Auth Token
- `from_number` = Your Twilio phone number (format: +1234567890)

### Step 3: Install Twilio PHP SDK

You have two options:

#### Option A: Using Composer (Recommended)

```bash
cd C:\xampp\htdocs\BC-RESERVA
composer require twilio/sdk
```

#### Option B: Manual Installation (You already have this)

You mentioned you have Twilio SDK at: `C:\xampp\htdocs\BC-RESERVA\twilio-php-main\src\Twilio`

The code will automatically detect it. Make sure the structure is:
```
BC-RESERVA/
  twilio-php-main/
    src/
      Twilio/
        Rest/
          Client.php
        ... (other Twilio classes)
```

### Step 4: Test Configuration

1. Register a new account with a valid mobile number (include country code, e.g., +1234567890)
2. Check your phone for the OTP code
3. Enter the code on the verification page

## Example Configuration

```php
// config/sms_config.php
return [
    'provider' => 'twilio',
    'api_key' => 'ACa1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6',      // Your Account SID
    'api_secret' => 'your_auth_token_here',                 // Your Auth Token  
    'from_number' => '+15017250604',                        // Your Twilio number
    'enabled' => true
];
```

## Mobile Number Format

Users must enter mobile numbers with country code:
- ✅ **Correct**: `+1234567890`, `+639123456789`
- ❌ **Wrong**: `1234567890`, `09123456789`

## Troubleshooting

### "Twilio credentials not configured" Error
- Check that all fields in `config/sms_config.php` are filled
- Verify Account SID and Auth Token are correct
- Make sure `enabled` is set to `true`

### "Twilio API error" 
- Verify your Account SID and Auth Token are correct
- Check your Twilio account has sufficient credits
- Verify the `from_number` is your actual Twilio phone number
- Check Twilio console for error details

### SMS Not Received
- Verify mobile number format includes country code (+...)
- Check Twilio console logs for delivery status
- Verify your Twilio account is active and has credits
- Trial accounts can only send to verified numbers

### Twilio SDK Not Found
- If using manual installation, verify the path is correct
- The SDK should be at: `twilio-php-main/src/Twilio/`
- Or install via Composer: `composer require twilio/sdk`

## Twilio Trial Account Notes

- Trial accounts can only send SMS to verified phone numbers
- Verify your number at: https://console.twilio.com/us1/develop/phone-numbers/manage/verified
- Upgrade to a paid account to send SMS to any number
- Trial accounts have limited credits

## Production Setup

For production:
1. Upgrade your Twilio account (remove trial restrictions)
2. Purchase a phone number if needed
3. Add sufficient credits to your account
4. Update configuration with production credentials
5. Test thoroughly before going live

## Code Implementation

The system uses Twilio PHP SDK when available, with automatic fallback to curl if SDK is not found. The code will automatically detect your Twilio SDK installation.
