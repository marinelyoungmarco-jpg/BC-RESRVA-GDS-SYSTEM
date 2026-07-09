# PDF E-Ticket Setup Guide

## Problem
The e-ticket PDF files cannot be viewed because they contain HTML instead of actual PDF binary data.

## Solution: Install DomPDF

DomPDF converts HTML to PDF format. You need to install it to generate proper PDF files.

### Option 1: Install via Composer (Recommended)

If you have Composer installed:

**Important:** Since you're using PHP 8.0, you need to install DomPDF version 1.2.x which is compatible:

```bash
cd C:\xampp\htdocs\BC-RESERVA
composer require dompdf/dompdf:^1.2.0
```

Or update your existing installation:

```bash
composer update dompdf/dompdf --with-dependencies
```

### Option 2: Manual Installation

1. Download DomPDF from: https://github.com/dompdf/dompdf/releases
2. Extract the ZIP file
3. Copy the `dompdf` folder to `C:\xampp\htdocs\BC-RESERVA\vendor\`
4. The structure should be: `vendor/dompdf/dompdf/src/Dompdf.php`

Or use Git:

```bash
cd C:\xampp\htdocs\BC-RESERVA\vendor
git clone https://github.com/dompdf/dompdf.git
```

### Option 3: Use Composer GUI or Install Composer

If Composer is not installed on your system:

1. Download Composer for Windows from: https://getcomposer.org/download/
2. Install Composer
3. Then run: `composer require dompdf/dompdf`

## Verify Installation

After installation, verify that DomPDF is available:

```php
<?php
require 'vendor/autoload.php';
if (class_exists('Dompdf\Dompdf')) {
    echo "DomPDF is installed!";
} else {
    echo "DomPDF is NOT installed.";
}
?>
```

## After Installation

Once DomPDF is installed, the e-ticket PDFs will be generated properly and can be viewed in any PDF viewer.

The system will automatically use DomPDF if it's available.
