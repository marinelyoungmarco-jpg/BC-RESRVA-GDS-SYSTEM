<?php
/**
 * Email Configuration
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Gmail SMTP configuration for sending emails.
 * Use environment variables or update these values directly.
 */

return [
    'smtp_host' => $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com',
    'smtp_port' => $_ENV['SMTP_PORT'] ?? 587,
    'smtp_username' => $_ENV['SMTP_USERNAME'] ?? 'bcreservagds@gmail.com',
    'smtp_password' => $_ENV['SMTP_PASSWORD'] ?? 'oqaa vyxw penp oaxp', // Use App Password for Gmail
    'smtp_encryption' => $_ENV['SMTP_ENCRYPTION'] ?? 'tls',
    'from_email' => $_ENV['SMTP_FROM_EMAIL'] ?? $_ENV['SMTP_USERNAME'] ?? 'bcreservagds@gmail.com',
    'from_name' => $_ENV['SMTP_FROM_NAME'] ?? 'BC-RESERVA GDS Booking Simulator',
    'use_phpmailer' => isset($_ENV['USE_PHPMAILER']) ? filter_var($_ENV['USE_PHPMAILER'], FILTER_VALIDATE_BOOLEAN) : false
];
