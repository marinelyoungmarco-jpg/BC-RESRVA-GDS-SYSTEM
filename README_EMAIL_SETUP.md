# Email Setup Instructions

## Issue: "Failed to connect to mailserver" Error

If you're seeing the error:
```
Warning: mail(): Failed to connect to mailserver at "localhost" port 25
```

This means the system is trying to use PHP's `mail()` function, which **cannot** connect to Gmail SMTP. 

**Gmail requires SMTP authentication, which requires the PHPMailer library.**

## Solution: Install PHPMailer

### Option 1: Using Composer (Recommended)

1. Install Composer if you haven't already:
   - Download from: https://getcomposer.org/download/
   - Or use: `php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" && php composer-setup.php`

2. In your project root directory, run:
   ```bash
   composer require phpmailer/phpmailer
   ```

3. The library will be installed in the `vendor/` directory.

4. The EmailService will automatically detect and use PHPMailer.

### Option 2: Manual Installation

1. Download PHPMailer from: https://github.com/PHPMailer/PHPMailer

2. Extract to your project (e.g., `lib/phpmailer/`)

3. Update `lib/EmailService.php` to include PHPMailer:
   ```php
   require_once __DIR__ . '/phpmailer/src/Exception.php';
   require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
   require_once __DIR__ . '/phpmailer/src/SMTP.php';
   ```

## Configure Gmail SMTP

After installing PHPMailer, configure your Gmail credentials:

### Step 1: Create Gmail App Password

1. Go to your Google Account: https://myaccount.google.com/
2. Click **Security** in the left sidebar
3. Enable **2-Step Verification** (if not already enabled)
4. Under **2-Step Verification**, click **App passwords**
5. Select **Mail** and **Other (Custom name)**
6. Enter "BC-RESERVA" as the name
7. Click **Generate**
8. Copy the 16-character password (you'll need this)

### Step 2: Configure Email Settings

Update `config/email_config.php` or set environment variables:

```php
// In config/email_config.php, update these values:
'smtp_host' => 'smtp.gmail.com',
'smtp_port' => 587,
'smtp_username' => 'your-email@gmail.com',  // Your Gmail address
'smtp_password' => 'xxxx xxxx xxxx xxxx',   // The 16-character App Password
'smtp_encryption' => 'tls',
'from_email' => 'your-email@gmail.com',
'from_name' => 'BC-RESERVA GDS Booking Simulator',
'use_phpmailer' => true  // Set to true to use PHPMailer
```

**OR** set environment variables (recommended for production):

```env
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USERNAME=your-email@gmail.com
SMTP_PASSWORD=xxxx xxxx xxxx xxxx
SMTP_ENCRYPTION=tls
SMTP_FROM_EMAIL=your-email@gmail.com
SMTP_FROM_NAME=BC-RESERVA GDS Booking Simulator
USE_PHPMAILER=true
```

## Verify Installation

1. Make sure PHPMailer is installed (check if `vendor/phpmailer/phpmailer` exists)
2. Update your email configuration
3. Try registering a new account
4. Check your email for the OTP code

## Troubleshooting

### Still getting the error?
- Make sure PHPMailer is installed: Check if `vendor/autoload.php` exists
- Verify Composer autoload: The EmailService tries to load it automatically
- Check error logs for more details

### Gmail blocks the connection?
- Make sure you're using an **App Password**, not your regular Gmail password
- Verify 2-Step Verification is enabled
- Check if "Less secure app access" is enabled (if available in your Google account)

### Email not sending?
- Check PHP error logs for detailed error messages
- Verify SMTP credentials are correct
- Test with a simple email first
- Check Gmail for security alerts (Google may block new sign-ins)

## Alternative: Use a Different Email Service

If you don't want to use Gmail, you can use:
- **SendGrid** (free tier available)
- **Mailgun** (free tier available)
- **Amazon SES** (very cheap)
- Local mail server (if you have one configured)

Just update the SMTP settings in `config/email_config.php` accordingly.
