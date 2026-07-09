# Fix PHP Version Issue

## Problem
You're getting this error:
```
Fatal error: Composer detected issues in your platform: Your Composer dependencies require a PHP version ">= 8.1.0". You are running 8.0.30.
```

This is because DomPDF 3.x requires PHP 8.1+, but your XAMPP web server is using PHP 8.0.30.

## Solution

I've updated `composer.json` to use DomPDF 1.2.x which supports PHP 8.0.

### Step 1: Update Composer Dependencies

Run this command in your project folder:

```bash
cd C:\xampp\htdocs\BC-RESERVA
composer update dompdf/dompdf --with-dependencies
```

Or if you don't have Composer command available:

1. Download Composer for Windows: https://getcomposer.org/download/
2. Install Composer
3. Then run: `composer update dompdf/dompdf --with-dependencies`

### Step 2: Verify

After updating, the error should be resolved and PDFs should generate properly.

## Alternative: Upgrade PHP (Optional)

If you prefer to use the latest DomPDF version:

1. Download PHP 8.1+ from: https://windows.php.net/download/
2. Update XAMPP to use PHP 8.1+
3. Then you can use DomPDF 3.x

But the easiest solution is to just downgrade DomPDF to 1.2.x (already done in composer.json).
