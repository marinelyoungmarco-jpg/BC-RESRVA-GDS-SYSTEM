# BC-RESERVA Deployment Checklist (No Code Changes)

Use this checklist when publishing the same code from localhost to hosting.

## 1) Upload Project

- Upload the whole `BC-RESERVA` project to your hosting directory (for example `public_html` or a subfolder).
- Keep the same file structure.

## 2) PHP and Extensions

Make sure hosting uses:

- PHP 8.0+ (or same version as your localhost if possible)
- `curl` enabled
- `openssl` enabled
- `mbstring` enabled
- `json` enabled
- `fileinfo` enabled

## 3) Install Composer Dependencies

Run on server (inside project folder):

```bash
composer install --no-dev --optimize-autoloader
```

This is required for:

- PHPMailer (email sending)
- other vendor packages used by the app

## 4) Writable Folders

Ensure web server can write to:

- `storage/e-tickets/`

If folder does not exist, create it.

## 5) Database

- Create/import your production database.
- Update `config/database.php` with production DB host/user/password/name.
- Confirm app can connect successfully.

## 6) Email (Gmail SMTP)

Your current code already has fallback values in `config/email_config.php`, but for production it is better to set environment values in hosting panel:

- `SMTP_HOST=smtp.gmail.com`
- `SMTP_PORT=587`
- `SMTP_USERNAME=your-email@gmail.com`
- `SMTP_PASSWORD=your-gmail-app-password`
- `SMTP_ENCRYPTION=tls`
- `SMTP_FROM_EMAIL=your-email@gmail.com`
- `SMTP_FROM_NAME=BC-RESERVA GDS Booking Simulator`
- `USE_PHPMAILER=true`

## 7) SMS

Your current code already has fallback values in `config/sms_config.php`, but for production it is better to set environment values in hosting panel:

- `SMS_PROVIDER=iprogsms` (or `twilio` / `nexmo`)
- `SMS_API_KEY=your-api-key`
- `SMS_API_SECRET=your-api-secret` (if provider requires)
- `SMS_FROM_NUMBER=your-from-number` (if provider requires)
- `SMS_PROVIDER_OPTION=` (optional for iProg)
- `SMS_ENABLED=true`

## 8) Outbound Network Access

Hosting firewall must allow outbound HTTPS requests to:

- Gmail SMTP/API endpoints
- your SMS provider endpoints

If outbound traffic is blocked, email/SMS will fail.

## 9) Quick Live Test

After deployment, test:

1. OTP email
2. Booking confirmation email with PDF
3. Booking confirmation SMS

If failed, check:

- PHP error log
- web server error log
- API provider dashboard logs

## 10) Security (Important)

Because your current config files include fallback secrets, do this after deploy:

- Rotate Gmail App Password
- Rotate SMS API token/key
- Prefer environment variables on hosting so secrets are not exposed in code

---

## Final Pre-Go-Live Check

- [ ] Website loads normally
- [ ] DB connection works
- [ ] PDF e-ticket is generated
- [ ] Email is sent
- [ ] SMS is sent
- [ ] Error logs are clean

