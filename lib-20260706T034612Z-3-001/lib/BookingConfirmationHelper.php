<?php
/**
 * Booking Confirmation Helper
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles booking confirmation tasks:
 * - Generate booking reference
 * - Generate E-Ticket PDF
 * - Send email with PDF attachment
 * - Send SMS notification
 * - Update booking status
 */

require_once __DIR__ . '/TicketGenerator.php';
require_once __DIR__ . '/EmailService.php';
require_once __DIR__ . '/SMSService.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/ETicket.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/Settings.php';
require_once __DIR__ . '/../includes/qr_helper.php';
require_once __DIR__ . '/LogHelper.php';

class BookingConfirmationHelper {

    /**
     * Build JSON for BOOKING_ITEM.booking_snapshot from a full booking payload (same shape as getFullBookingDetails).
     */
    private static function buildSnapshotJsonFromBookingData(array $bookingData) {
        $payload = [];
        if (!empty($bookingData['flight']) && is_array($bookingData['flight'])) {
            $payload['flight'] = $bookingData['flight'];
        }
        if (!empty($bookingData['hotel']) && is_array($bookingData['hotel'])) {
            $payload['hotel'] = $bookingData['hotel'];
        }
        if (!empty($bookingData['car']) && is_array($bookingData['car'])) {
            $payload['car'] = $bookingData['car'];
        }
        return json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Save catalog snapshot for a booking (e.g. after confirm). Uses live getFullBookingDetails with allowPending if still pending.
     */
    public static function persistBookingSnapshot($bookingItemId, $conn = null) {
        try {
            $bookingModel = new BookingItem();
            $bookingData = $bookingModel->getFullBookingDetails($bookingItemId, null, true);
            if (!$bookingData) {
                return false;
            }
            $json = self::buildSnapshotJsonFromBookingData($bookingData);
            if ($conn === null) {
                $database = new Database();
                $conn = $database->getConnection();
            }
            $stmt = $conn->prepare('UPDATE ' . bc_reserva_ident('booking_item') . ' SET booking_snapshot = :snap, updated_at = NOW() WHERE booking_item_id = :id');
            $stmt->bindValue(':snap', $json);
            $stmt->bindValue(':id', $bookingItemId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (Exception $e) {
            error_log('persistBookingSnapshot: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generate unique booking reference
     * Format: BC-[YYYYMMDD]-[6 digits]
     * @return string Booking reference
     */
    public static function generateBookingReference() {
        $prefix = 'BC-' . date('Ymd') . '-';
        $random = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        return $prefix . $random;
    }
    
    /**
     * Process booking confirmation
     * @param int $bookingItemId Booking item ID
     * @param string $email Email address for notification
     * @param string $mobileNumber Mobile number for SMS (with country code)
     * @param string $passengerName Passenger/Guest/Driver name
     * @return array Result array with status and details
     */
    public static function processConfirmation($bookingItemId, $email, $mobileNumber, $passengerName) {
        $result = [
            'success' => false,
            'booking_reference' => null,
            'pdf_path' => null,
            'email_sent' => false,
            'sms_sent' => false,
            'errors' => []
        ];
        
        try {
            // Get booking data with full details (includes flight/hotel/car)
            // Allow pending status since we're in the confirmation process
            $bookingModel = new BookingItem();
            $bookingData = $bookingModel->getFullBookingDetails($bookingItemId, null, true);
            
            if (!$bookingData) {
                $result['errors'][] = 'Booking not found or not authorized';
                return $result;
            }
            
            // Generate booking reference
            $bookingReference = self::generateBookingReference();
            
            $snapshotJson = self::buildSnapshotJsonFromBookingData($bookingData);

            // Update booking with reference, status, and frozen service details
            $bi = bc_reserva_ident('booking_item');
            $updateQuery = "UPDATE {$bi} 
                           SET booking_reference = :booking_reference, 
                               status = 'confirmed',
                               booking_snapshot = :booking_snapshot,
                               updated_at = NOW()
                           WHERE booking_item_id = :booking_item_id";
            
            $database = new Database();
            $conn = $database->getConnection();
            $stmt = $conn->prepare($updateQuery);
            $stmt->bindParam(':booking_reference', $bookingReference);
            $stmt->bindParam(':booking_snapshot', $snapshotJson);
            $stmt->bindParam(':booking_item_id', $bookingItemId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result['booking_reference'] = $bookingReference;
            // PDF reads booking_reference for display; QR payload must match ticket.php (verification URL)
            $bookingData['booking_reference'] = $bookingReference;
            
            // Get student data
            $userModel = new User();
            $studentData = $userModel->readOne($bookingData['student_id']);
            $emailRecipientName = !empty($studentData['name']) ? $studentData['name'] : $passengerName;
            
            // Same data as generateBookingQRCode() on ticket.php — scan opens verify.php directly
            $qrCode = generateVerificationUrl($bookingItemId);
            
            // Generate E-Ticket PDF
            $pdfContent = TicketGenerator::generatePDF($bookingData, $studentData, $qrCode);
            
            // Save PDF to server
            $pdfDir = __DIR__ . '/../storage/e-tickets/';
            if (!file_exists($pdfDir)) {
                mkdir($pdfDir, 0755, true);
            }
            
            $pdfFilename = 'e-ticket-' . $bookingReference . '.pdf';
            $pdfPath = $pdfDir . $pdfFilename;
            
            // Save PDF content
            $pdfSaved = file_put_contents($pdfPath, $pdfContent);
            $result['pdf_path'] = $pdfPath;
            
            // Log e-ticket generation
            if ($pdfSaved !== false) {
                LogHelper::logETicketGeneration($bookingItemId, $bookingData['student_id'], true);
            } else {
                LogHelper::logETicketGeneration($bookingItemId, $bookingData['student_id'], false);
            }
            
            // Create E-Ticket record in database
            $eticketModel = new ETicket();
            $eticketModel->qr_code = $qrCode;
            $eticketModel->issued_date = date('Y-m-d H:i:s');
            $eticketModel->booking_item_id = $bookingItemId;
            $eticketModel->create();
            
            // Determine booking type for email display
            // If it's a package with flight and hotel but no car, display as "FLIGHT + HOTEL"
            $emailBookingType = $bookingData['booking_type'];
            if ($emailBookingType === 'package' && 
                !empty($bookingData['flight']) && 
                !empty($bookingData['hotel']) && 
                empty($bookingData['car'])) {
                $emailBookingType = 'flight_hotel';
            }
            
            // Send email with PDF attachment
            if (!empty($email)) {
                error_log('Attempting to send email to: ' . $email . ' for booking ID: ' . $bookingItemId);
                $emailSent = EmailService::sendBookingConfirmation(
                    $email,
                    $bookingReference,
                    $emailBookingType,
                    $emailRecipientName,
                    $pdfPath
                );
                $result['email_sent'] = $emailSent;
                
                // Log email sent
                LogHelper::logEmailSent($bookingItemId, $email, $emailSent, $bookingData['student_id']);
                
                // Create notification record for email
                $notificationModel = new Notification();
                $notificationModel->type = 'email_confirmation';
                $notificationModel->content = $emailSent 
                    ? "Email confirmation sent successfully to {$email} for booking reference {$bookingReference}"
                    : "Email confirmation failed to send to {$email} for booking reference {$bookingReference}";
                $notificationModel->sent_date = date('Y-m-d H:i:s');
                $notificationModel->booking_item_id = $bookingItemId;
                $notificationModel->create();
                
                if (!$emailSent) {
                    $result['errors'][] = 'Failed to send email';
                    error_log('Email sending failed for booking ID: ' . $bookingItemId . ' to: ' . $email);
                } else {
                    error_log('Email sent successfully for booking ID: ' . $bookingItemId . ' to: ' . $email);
                }
            } else {
                error_log('Email is empty for booking ID: ' . $bookingItemId . '. Cannot send email.');
                $result['errors'][] = 'Email address is empty';
            }
            
            // Send copy of confirmation PDF to supervising faculty (assigned when booking was created)
            $settingsModel = new Settings();
            $facultyId = $settingsModel->get('booking_faculty_' . $bookingItemId);
            if (!empty($facultyId)) {
                $userModel = new User();
                $faculty = $userModel->readOne($facultyId);
                if (!empty($faculty['email'])) {
                    $facultyEmailSent = EmailService::sendBookingConfirmation(
                        $faculty['email'],
                        $bookingReference,
                        $emailBookingType,
                        $emailRecipientName,
                        $pdfPath
                    );
                    if ($facultyEmailSent) {
                        error_log('Faculty copy sent for booking ID: ' . $bookingItemId . ' to: ' . $faculty['email']);
                    } else {
                        error_log('Faculty copy failed for booking ID: ' . $bookingItemId . ' to: ' . $faculty['email']);
                    }
                }
            }
            
            // Send SMS notification (use contact number from booking contact details)
            if (!empty($mobileNumber)) {
                // Normalize: ensure E.164 (e.g. +639123456789); if local PH number (10 digits starting with 9), prepend +63
                $mobileNumber = preg_replace('/[^0-9+]/', '', $mobileNumber);
                if (strlen($mobileNumber) === 10 && substr($mobileNumber, 0, 1) === '9') {
                    $mobileNumber = '+63' . $mobileNumber;
                } elseif (substr($mobileNumber, 0, 1) !== '+') {
                    $mobileNumber = '+' . $mobileNumber;
                }
                $smsSent = SMSService::sendBookingConfirmation(
                    $mobileNumber,
                    $bookingReference,
                    $bookingItemId
                );
                $result['sms_sent'] = $smsSent;
                
                // Log SMS sent
                LogHelper::logSMSSent($bookingItemId, $mobileNumber, $smsSent, $bookingData['student_id']);
                
                // Create notification record for SMS
                $notificationModel = new Notification();
                $notificationModel->type = 'sms_confirmation';
                $notificationModel->content = $smsSent 
                    ? "SMS confirmation sent successfully to {$mobileNumber} for booking reference {$bookingReference}"
                    : "SMS confirmation failed to send to {$mobileNumber} for booking reference {$bookingReference}";
                $notificationModel->sent_date = date('Y-m-d H:i:s');
                $notificationModel->booking_item_id = $bookingItemId;
                $notificationModel->create();
                
                if (!$smsSent) {
                    $result['errors'][] = 'Failed to send SMS';
                }
            }
            
            // Log booking confirmation
            LogHelper::logBookingConfirmation($bookingItemId, $bookingData['booking_type'], $bookingData['student_id']);
            
            $result['success'] = true;
            
        } catch (Exception $e) {
            $result['errors'][] = $e->getMessage();
            error_log('Booking confirmation error: ' . $e->getMessage());
        }
        
        return $result;
    }
    
    /**
     * Confirm booking (set status + reference + ETicket record) without sending email/PDF/SMS.
     * Use when contact details are incomplete so we do not send notifications.
     * @param int $bookingItemId Booking item ID
     * @return array Result with success, booking_reference, errors
     */
    public static function confirmBookingWithoutNotification($bookingItemId) {
        $result = ['success' => false, 'booking_reference' => null, 'errors' => []];
        try {
            $bookingModel = new BookingItem();
            $bookingData = $bookingModel->getFullBookingDetails($bookingItemId, null, true);
            if (!$bookingData) {
                $result['errors'][] = 'Booking not found';
                return $result;
            }
            $bookingReference = self::generateBookingReference();
            $snapshotJson = self::buildSnapshotJsonFromBookingData($bookingData);
            $database = new Database();
            $conn = $database->getConnection();
            $bi = bc_reserva_ident('booking_item');
            $updateQuery = "UPDATE {$bi} 
                           SET booking_reference = :booking_reference, 
                               status = 'confirmed', 
                               booking_snapshot = :booking_snapshot,
                               updated_at = NOW()
                           WHERE booking_item_id = :booking_item_id";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bindParam(':booking_reference', $bookingReference);
            $stmt->bindParam(':booking_snapshot', $snapshotJson);
            $stmt->bindParam(':booking_item_id', $bookingItemId, PDO::PARAM_INT);
            $stmt->execute();
            $eticketModel = new ETicket();
            $eticketModel->qr_code = $bookingReference;
            $eticketModel->issued_date = date('Y-m-d H:i:s');
            $eticketModel->booking_item_id = $bookingItemId;
            $eticketModel->create();
            $result['success'] = true;
            $result['booking_reference'] = $bookingReference;
        } catch (Exception $e) {
            $result['errors'][] = $e->getMessage();
            error_log('confirmBookingWithoutNotification error: ' . $e->getMessage());
        }
        return $result;
    }
    
    /**
     * Extract contact information from booking remarks
     * @param string $remarks Booking remarks string
     * @return array Contact info (email, mobile_number, name)
     */
    public static function extractContactInfo($remarks) {
        $contactInfo = [
            'email' => '',
            'mobile_number' => '',
            'name' => ''
        ];
        
        // Parse remarks for contact info
        // Format 1: "Contact: First Last (email, country_code phone) | ..."
        if (preg_match('/Contact:\s*([^(]+)\s*\(([^,]+),\s*([^)]+)\)/', $remarks, $matches)) {
            $contactInfo['name'] = trim($matches[1]);
            $contactInfo['email'] = trim($matches[2]);
            
            // Extract full phone number (format: "+63 9123456789" or "+639123456789" - remove spaces to capture full number)
            $phonePart = preg_replace('/\s+/', '', trim($matches[3]));
            if (preg_match('/(\+?\d+)/', $phonePart, $phoneMatches)) {
                $contactInfo['mobile_number'] = $phoneMatches[1];
            }
        }
        // Format 2: "Contact: email, country_code phone (country) | ..." (for flight+hotel packages)
        elseif (preg_match('/Contact:\s*([^,]+),\s*([^(]+)\s*\([^)]+\)/', $remarks, $matches)) {
            $contactInfo['email'] = trim($matches[1]);
            
            // Extract phone number (format: "+63 9123456789" or "+639123456789" or "639123456789")
            $phonePart = trim($matches[2]);
            // Remove spaces and extract full phone number
            $phonePart = preg_replace('/\s+/', '', $phonePart);
            if (preg_match('/(\+?\d+)/', $phonePart, $phoneMatches)) {
                $contactInfo['mobile_number'] = $phoneMatches[1];
            }
        }
        // Format 3: "Contact: email, country_code phone | ..." (for car rentals - no country in parentheses)
        elseif (preg_match('/Contact:\s*([^,]+),\s*([^\s|]+(?:\s+[^\s|]+)?)\s*\|/', $remarks, $matches)) {
            $contactInfo['email'] = trim($matches[1]);
            
            // Extract phone number (format: "+63 9123456789" or "+639123456789")
            $phonePart = trim($matches[2]);
            // Remove spaces and extract full phone number
            $phonePart = preg_replace('/\s+/', '', $phonePart);
            if (preg_match('/(\+?\d+)/', $phonePart, $phoneMatches)) {
                $contactInfo['mobile_number'] = $phoneMatches[1];
            }
        }
        
        return $contactInfo;
    }
    
    /**
     * Extract passenger/guest name from booking remarks
     * @param string $remarks Booking remarks string
     * @param string $bookingType Booking type (flight, hotel, car, package)
     * @return string Passenger/Guest/Driver name
     */
    public static function extractPassengerName($remarks, $bookingType) {
        $name = '';
        
        // For car, extract from Driver: field first (format: "Driver: First Last (Age: ...)")
        if ($bookingType === 'car' && preg_match('/Driver:\s*([^(]+)/', $remarks, $matches)) {
            $name = trim($matches[1]);
        }
        // Try to extract from Contact field (format: "Contact: Name (email, phone)")
        elseif (preg_match('/Contact:\s*([^(]+)/', $remarks, $matches)) {
            $name = trim($matches[1]);
        }
        
        // If no contact name, try to extract from passenger/guest/traveler details
        if (empty($name)) {
            if ($bookingType === 'package' && preg_match('/Traveler:\s*([^(]+)/', $remarks, $matches)) {
                $name = trim($matches[1]);
            } elseif ($bookingType === 'flight' && preg_match('/Passengers:\s*([^|;]+)/', $remarks, $matches)) {
                $name = trim($matches[1]);
            } elseif ($bookingType === 'hotel' && preg_match('/Guests:\s*([^|;]+)/', $remarks, $matches)) {
                $name = trim($matches[1]);
            }
        }
        
        return $name;
    }
}
