# Implementation Notes - OTP, Email, and SMS Features

## Overview
This document summarizes the implementation of OTP verification, email notifications with e-tickets, and SMS notifications for the BC-RESERVA booking system.

## Database Migrations Required

Run the following SQL migration files in order:

1. **sql/migration_add_otp_verification_fields.sql**
   - Adds `mobile_number` and `email_verified` columns to USER table
   - Updates OTP table to support registration OTPs

2. **sql/migration_add_booking_reference.sql**
   - Adds `booking_reference` column to BOOKING_ITEM table

3. **sql/migration_add_sms_log.sql**
   - Creates SMS_LOG table for tracking SMS notifications

## Configuration

### Email Configuration (config/email_config.php)
Set environment variables or update the file directly:
- `SMTP_HOST` - Gmail SMTP host (default: smtp.gmail.com)
- `SMTP_PORT` - SMTP port (default: 587)
- `SMTP_USERNAME` - Your Gmail address
- `SMTP_PASSWORD` - Gmail App Password (not regular password)
- `SMTP_FROM_EMAIL` - From email address
- `SMTP_FROM_NAME` - From name
- `USE_PHPMAILER` - Set to true if PHPMailer is installed

**Note:** For Gmail, you need to:
1. Enable 2-Factor Authentication
2. Generate an App Password (Settings > Security > App passwords)
3. Use the App Password (not your regular Gmail password)

### SMS Configuration (config/sms_config.php)
Set environment variables or update the file directly:
- `SMS_PROVIDER` - SMS provider (twilio, nexmo, custom)
- `SMS_API_KEY` - API key from your SMS provider
- `SMS_API_SECRET` - API secret from your SMS provider
- `SMS_FROM_NUMBER` - Your SMS sender number
- `SMS_ENABLED` - Set to true to enable SMS sending

## Libraries Required

### Optional but Recommended:
1. **PHPMailer** - For proper Gmail SMTP support
   ```bash
   composer require phpmailer/phpmailer
   ```

2. **TCPDF** - For proper PDF generation with QR codes
   ```bash
   composer require tecnickcom/tcpdf
   ```
   Then update `lib/TicketGenerator.php` to use TCPDF instead of HTML output.

### Current Implementation:
- Email service falls back to PHP's `mail()` function if PHPMailer is not available
- PDF generation currently outputs HTML (can be converted to PDF later)
- SMS service supports Twilio and Nexmo/Vonage APIs

## Features Implemented

### 1. OTP Verification for Registration
- ✅ Registration form collects email and mobile number
- ✅ OTP generation (6-digit, expires in 5 minutes)
- ✅ Email sending with OTP code
- ✅ OTP verification page (`auth/verify_otp.php`)
- ✅ Account activation after OTP verification
- ✅ Login prevention for unverified accounts

### 2. Email Notification with E-Ticket
- ✅ Booking reference generation
- ✅ E-Ticket PDF/HTML generation
- ✅ Email sending with PDF attachment
- ✅ Email templates for OTP and booking confirmation
- ✅ Support for flight, hotel, car, and package bookings

### 3. SMS Notification
- ✅ SMS sending after booking confirmation
- ✅ SMS logging to database
- ✅ Support for multiple SMS providers (Twilio, Nexmo/Vonage)
- ✅ Error handling and logging

## Files Updated/Created

### New Files:
- `config/email_config.php` - Email configuration
- `config/sms_config.php` - SMS configuration
- `lib/EmailService.php` - Email service class
- `lib/SMSService.php` - SMS service class
- `lib/BookingConfirmationHelper.php` - Booking confirmation helper
- `auth/verify_otp.php` - OTP verification page
- `sql/migration_add_otp_verification_fields.sql` - Database migration
- `sql/migration_add_booking_reference.sql` - Database migration
- `sql/migration_add_sms_log.sql` - Database migration

### Updated Files:
- `auth/register.php` - Added email/mobile fields and OTP flow
- `auth/login.php` - Added email verification check
- `auth/login_local.php` - Added email verification check
- `models/User.php` - Added mobile_number and email_verified support
- `models/Otp.php` - Added purpose and email fields
- `student/flight_confirm_booking.php` - Example booking confirmation update

## Remaining Work

### Booking Confirmation Files to Update:
The following files need to be updated similar to `flight_confirm_booking.php`:

1. `student/hotel_confirm_booking.php`
2. `student/car_confirm_booking.php`
3. `student/package_confirm_booking.php`
4. `student/flight_hotel_confirm_booking.php`

**Pattern to follow:**
1. Include `BookingConfirmationHelper`
2. Extract contact info from booking remarks
3. Call `BookingConfirmationHelper::processConfirmation()`
4. Handle errors appropriately

### PDF Generation:
Currently, `TicketGenerator::generatePDF()` returns HTML instead of actual PDF binary. To fix:
1. Install TCPDF library
2. Update `lib/TicketGenerator.php` to use TCPDF (code is commented in the file)
3. Or use an HTML-to-PDF converter like mPDF or wkhtmltopdf

### Storage Directory:
Create the storage directory for PDFs:
```bash
mkdir -p storage/e-tickets
chmod 755 storage/e-tickets
```

## Testing Checklist

- [ ] Run all database migrations
- [ ] Configure email settings (Gmail SMTP)
- [ ] Configure SMS settings (if using SMS)
- [ ] Test registration with OTP
- [ ] Test OTP verification
- [ ] Test login with unverified account (should fail)
- [ ] Test booking confirmation (flight)
- [ ] Verify email is sent with PDF
- [ ] Verify SMS is sent (if enabled)
- [ ] Check SMS_LOG table for SMS status
- [ ] Test with other booking types (hotel, car, package)

## Security Notes

- ✅ OTP codes expire after 5 minutes
- ✅ OTPs are stored in database (not hashed - acceptable for short expiry)
- ✅ Passwords are hashed using `password_hash()`
- ✅ Email verification required before login
- ✅ QR codes contain booking reference only (no personal data)
- ✅ Environment variables used for sensitive credentials
- ✅ Prepared statements used for all database queries

## Troubleshooting

### Email Not Sending:
1. Check Gmail SMTP credentials
2. Verify App Password is correct
3. Check PHP error logs
4. Try installing PHPMailer for better SMTP support
5. Check if `mail()` function is working (for fallback)

### SMS Not Sending:
1. Verify SMS provider credentials
2. Check `SMS_ENABLED` is set to true
3. Check SMS_LOG table for error messages
4. Verify mobile number format (include country code)

### PDF Not Generating:
1. Create `storage/e-tickets/` directory
2. Check directory permissions
3. Install TCPDF for proper PDF generation
4. Check error logs for conversion issues
