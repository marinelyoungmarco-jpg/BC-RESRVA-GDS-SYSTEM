<?php
/**
 * Email Service
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles sending emails via Gmail SMTP.
 * Supports PHPMailer or native PHP mail() function.
 * 
 * Requirements (optional but recommended):
 * - PHPMailer library (install via: composer require phpmailer/phpmailer)
 */

// Load Composer autoloader (for PHPMailer)
$vendorAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
}

require_once __DIR__ . '/../config/email_config.php';

class EmailService {
    private static $config;
    
    /**
     * Initialize email service
     */
    public static function init() {
        self::$config = require __DIR__ . '/../config/email_config.php';
    }
    
    /**
     * Send email
     * @param string $to Recipient email address
     * @param string $subject Email subject
     * @param string $body Email body (HTML)
     * @param array $attachments Optional array of file paths to attach
     * @return bool True if successful, false otherwise
     */
    public static function send($to, $subject, $body, $attachments = []) {
        if (!self::$config) {
            self::init();
        }
        
        // PHPMailer should be loaded via vendor/autoload.php at the top of the file
        
        // Use PHPMailer if available (try even if use_phpmailer config is false, for Gmail SMTP)
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            return self::sendWithPHPMailer($to, $subject, $body, $attachments);
        }
        
        // If Gmail SMTP is configured but PHPMailer is not available, show error
        if (strpos(self::$config['smtp_host'], 'gmail.com') !== false || 
            strpos(self::$config['smtp_host'], 'smtp.gmail.com') !== false) {
            error_log('ERROR: Gmail SMTP requires PHPMailer library. Please install it: composer require phpmailer/phpmailer');
            return false;
        }
        
        // Fallback to native mail() function (only for non-Gmail servers)
        return self::sendWithMail($to, $subject, $body, $attachments);
    }
    
    /**
     * Send email using PHPMailer
     * @param string $to Recipient email address
     * @param string $subject Email subject
     * @param string $body Email body (HTML)
     * @param array $attachments Optional array of file paths to attach
     * @return bool True if successful, false otherwise
     */
    private static function sendWithPHPMailer($to, $subject, $body, $attachments = []) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            
            // SMTP configuration
            $mail->isSMTP();
            $mail->Host = self::$config['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = self::$config['smtp_username'];
            $mail->Password = self::$config['smtp_password'];
            $mail->SMTPSecure = self::$config['smtp_encryption'];
            $mail->Port = self::$config['smtp_port'];
            $mail->CharSet = 'UTF-8';
            
            // Sender
            $mail->setFrom(self::$config['from_email'], self::$config['from_name']);
            
            // Recipient
            $mail->addAddress($to);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->AltBody = strip_tags($body);
            
            // Attachments
            foreach ($attachments as $attachment) {
                if (file_exists($attachment)) {
                    $mail->addAttachment($attachment);
                }
            }
            
            $mail->send();
            return true;
            
        } catch (Exception $e) {
            error_log('Email sending failed: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send email using native PHP mail() function
     * Note: This is a fallback for local mail servers only.
     * Gmail SMTP requires PHPMailer and cannot use this method.
     * @param string $to Recipient email address
     * @param string $subject Email subject
     * @param string $body Email body (HTML)
     * @param array $attachments Optional array of file paths (not supported in mail() fallback)
     * @return bool True if successful, false otherwise
     */
    private static function sendWithMail($to, $subject, $body, $attachments = []) {
        // Note: mail() function doesn't support SMTP authentication
        // This method only works with local mail servers (sendmail, etc.)
        // For Gmail SMTP, PHPMailer is REQUIRED
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . self::$config['from_name'] . ' <' . self::$config['from_email'] . '>',
            'Reply-To: ' . self::$config['from_email'],
            'X-Mailer: PHP/' . phpversion()
        ];
        
        $headersString = implode("\r\n", $headers);
        
        // Note: mail() function doesn't support attachments easily
        // For production, use PHPMailer
        if (!empty($attachments)) {
            error_log('Attachments not supported with mail() fallback. Use PHPMailer.');
        }
        
        // This will only work if you have a local mail server configured
        // For Gmail, this will fail - you MUST use PHPMailer
        $result = @mail($to, $subject, $body, $headersString);
        
        if (!$result) {
            error_log('Email sending failed. For Gmail SMTP, install PHPMailer: composer require phpmailer/phpmailer');
        }
        
        return $result;
    }
    
    /**
     * Send OTP verification email
     * @param string $to Recipient email address
     * @param string $otpCode 6-digit OTP code
     * @return bool True if successful, false otherwise
     */
    public static function sendOTP($to, $otpCode) {
        $subject = 'BC-RESERVA: Email Verification Code';
        $body = self::getOTPEmailTemplate($otpCode);
        return self::send($to, $subject, $body);
    }

    /**
     * Send password reset OTP email (verify email before resetting password)
     * @param string $to Recipient email address
     * @param string $otpCode 6-digit OTP code
     * @return bool True if successful, false otherwise
     */
    public static function sendPasswordResetOTP($to, $otpCode) {
        $subject = 'BC-RESERVA: Password Reset Verification Code';
        $body = self::getPasswordResetOTPEmailTemplate($otpCode);
        return self::send($to, $subject, $body);
    }
    
    /**
     * Send booking confirmation email with e-ticket
     * @param string $to Recipient email address
     * @param string $bookingReference Booking reference number
     * @param string $bookingType Booking type (flight, hotel, car, package)
     * @param string $passengerName Passenger/Guest name
     * @param string $pdfPath Path to e-ticket PDF file
     * @return bool True if successful, false otherwise
     */
    public static function sendBookingConfirmation($to, $bookingReference, $bookingType, $passengerName, $pdfPath = null) {
        $subject = 'Booking Confirmed – Your E-Ticket';
        $body = self::getBookingConfirmationEmailTemplate($bookingReference, $bookingType, $passengerName);
        
        $attachments = [];
        if ($pdfPath && file_exists($pdfPath)) {
            $attachments[] = $pdfPath;
        }
        
        return self::send($to, $subject, $body, $attachments);
    }
    
    /**
     * Send grade result email to student when faculty submits/updates a grade
     * @param string $to Student email address
     * @param string $studentName Student name
     * @param int $bookingId Booking item ID
     * @param string $bookingType Booking type (flight, hotel, car, package)
     * @param string $gradeDisplay Grade as formatted for display (e.g. "85.0%")
     * @param string $feedback Optional remarks/feedback from faculty
     * @return bool True if successful, false otherwise
     */
    public static function sendGradeResult($to, $studentName, $bookingId, $bookingType, $gradeDisplay, $feedback = '') {
        $subject = 'BC-RESERVA: Your booking has been graded';
        $body = self::getGradeResultEmailTemplate($studentName, $bookingId, $bookingType, $gradeDisplay, $feedback);
        return self::send($to, $subject, $body);
    }
    
    /**
     * Get grade result email template
     * @param string $studentName Student name
     * @param int $bookingId Booking item ID
     * @param string $bookingType Booking type
     * @param string $gradeDisplay Formatted grade (e.g. "85.0%")
     * @param string $feedback Faculty remarks/feedback
     * @return string HTML email body
     */
    private static function getGradeResultEmailTemplate($studentName, $bookingId, $bookingType, $gradeDisplay, $feedback) {
        $displayBookingType = self::formatBookingType($bookingType);
        $feedbackHtml = trim($feedback) !== ''
            ? '<div class="info-box"><p><strong>Instructor feedback:</strong></p><p>' . nl2br(htmlspecialchars($feedback)) . '</p></div>'
            : '';
        return '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #800000 0%, #4a0f0f 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
        .grade-box { font-size: 28px; font-weight: bold; text-align: center; color: #800000; background: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .info-box { background: white; padding: 15px; border-left: 4px solid #800000; margin: 15px 0; }
        .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Your booking has been graded</h1>
            <p>BC-RESERVA GDS Booking Simulator</p>
        </div>
        <div class="content">
            <p>Hello ' . htmlspecialchars($studentName) . ',</p>
            <p>Your instructor has graded your booking. Here are the results:</p>
            <div class="info-box">
                <p><strong>Booking #</strong> ' . (int)$bookingId . '</p>
                <p><strong>Booking type:</strong> ' . htmlspecialchars($displayBookingType) . '</p>
            </div>
            <div class="grade-box">Grade: ' . htmlspecialchars($gradeDisplay) . '</div>
            ' . $feedbackHtml . '
            <p>You can view full details and all your grades in the <strong>My Grades</strong> section after logging in.</p>
        </div>
        <div class="footer">
            <p>This is an automated message. Please do not reply to this email.</p>
            <p>&copy; ' . date('Y') . ' BC-RESERVA. Academic Simulation System.</p>
        </div>
    </div>
</body>
</html>';
    }
    
    /**
     * Get OTP email template
     * @param string $otpCode OTP code
     * @return string HTML email body
     */
    private static function getOTPEmailTemplate($otpCode) {
        return '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #800000 0%, #4a0f0f 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
        .otp-code { font-size: 32px; font-weight: bold; text-align: center; color: #667eea; background: white; padding: 20px; border-radius: 5px; margin: 20px 0; letter-spacing: 5px; }
        .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>BC-RESERVA</h1>
            <p>GDS Booking Simulator</p>
        </div>
        <div class="content">
            <h2>Email Verification Code</h2>
            <p>Hello,</p>
            <p>Thank you for registering with BC-RESERVA. Please use the following verification code to activate your account:</p>
            <div class="otp-code">' . htmlspecialchars($otpCode) . '</div>
            <p><strong>This code will expire in 5 minutes.</strong></p>
            <p>If you did not request this code, please ignore this email.</p>
        </div>
        <div class="footer">
            <p>This is an automated message. Please do not reply to this email.</p>
<p>&copy; ' . date('Y') . ' BC-RESERVA. Academic Simulation System.</p>
        </div>
    </div>
</body>
</html>';
    }

    /**
     * Get password reset OTP email template
     * @param string $otpCode OTP code
     * @return string HTML email body
     */
    private static function getPasswordResetOTPEmailTemplate($otpCode) {
        return '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #800000 0%, #4a0f0f 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
        .otp-code { font-size: 32px; font-weight: bold; text-align: center; color: #667eea; background: white; padding: 20px; border-radius: 5px; margin: 20px 0; letter-spacing: 5px; }
        .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>BC-RESERVA</h1>
            <p>GDS Booking Simulator</p>
        </div>
        <div class="content">
            <h2>Password Reset Verification Code</h2>
            <p>Hello,</p>
            <p>You requested to reset your password. Use the following code to verify your email and set a new password:</p>
            <div class="otp-code">' . htmlspecialchars($otpCode) . '</div>
            <p><strong>This code will expire in 15 minutes.</strong></p>
            <p>If you did not request a password reset, please ignore this email and your password will remain unchanged.</p>
        </div>
        <div class="footer">
            <p>This is an automated message. Please do not reply to this email.</p>
            <p>&copy; ' . date('Y') . ' BC-RESERVA. Academic Simulation System.</p>
        </div>
    </div>
</body>
</html>';
    }

    /**
     * Format booking type for display
     * @param string $bookingType Booking type
     * @return string Formatted booking type
     */
    private static function formatBookingType($bookingType) {
        $formatted = strtoupper($bookingType);
        
        // Format specific types
        if ($formatted === 'FLIGHT_HOTEL') {
            return 'FLIGHT + HOTEL';
        }
        
        return $formatted;
    }
    
    /**
     * Get booking confirmation email template
     * @param string $bookingReference Booking reference
     * @param string $bookingType Booking type
     * @param string $passengerName Passenger name
     * @return string HTML email body
     */
    private static function getBookingConfirmationEmailTemplate($bookingReference, $bookingType, $passengerName) {
        // Format booking type for display
        $displayBookingType = self::formatBookingType($bookingType);
        
        return '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #800000 0%, #4a0f0f 100%); color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
        .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
        .booking-ref { font-size: 24px; font-weight: bold; text-align: center; color: #800000; background: white; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .info-box { background: white; padding: 15px; border-left: 4px solid #800000; margin: 15px 0; }
        .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Booking Confirmed!</h1>
            <p>BC-RESERVA GDS Booking Simulator</p>
        </div>
        <div class="content">
            <h2>Thank you for your booking, ' . htmlspecialchars($passengerName) . '!</h2>
            <div class="booking-ref">Booking Reference: ' . htmlspecialchars($bookingReference) . '</div>
            <div class="info-box">
                <p><strong>Booking Type:</strong> ' . htmlspecialchars($displayBookingType) . '</p>
                <p><strong>Status:</strong> CONFIRMED</p>
            </div>
            <p>Your e-ticket has been attached to this email. Please download and keep it for your records.</p>
            <p><strong>Important:</strong> This is a simulation booking. No payment is required and no real services will be provided.</p>
        </div>
        <div class="footer">
            <p>This is an automated message. Please do not reply to this email.</p>
            <p>&copy; ' . date('Y') . ' BC-RESERVA. Academic Simulation System.</p>
        </div>
    </div>
</body>
</html>';
    }
}

// Note: Initialize is called when needed, not on load (to avoid errors if config not ready)
