<?php
/**
 * Ticket Generator Library
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Generates PDF e-tickets with QR codes for bookings.
 * Uses DomPDF library for HTML to PDF conversion.
 * 
 * Requirements:
 * - DomPDF library (install via: composer require dompdf/dompdf)
 * - Or download from: https://github.com/dompdf/dompdf
 * 
 * Note: For academic simulation purposes only.
 */

require_once __DIR__ . '/../includes/format_helpers.php';

// Try to load Composer autoload (for DomPDF and TCPDF)
$vendorAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
}

// Load TCPDF if available
if (class_exists('TCPDF')) {
    // TCPDF constants are already defined by the library
} elseif (file_exists(__DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php')) {
    require_once __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php';
}

/**
 * TicketGenerator Class
 * Handles PDF generation with QR codes
 */
class TicketGenerator {
    /** Brand maroon (#800000) — matches includes/header.php and portal themes */
    private const BRAND_MAROON_R = 128;
    private const BRAND_MAROON_G = 0;
    private const BRAND_MAROON_B = 0;
    
    /**
     * Generate PDF ticket for a booking
     * @param array $bookingData Full booking data with related entities
     * @param array $studentData Student information
     * @param string $qrCode QR code string to encode
     * @return string PDF content (binary)
     */
    public static function generatePDF($bookingData, $studentData, $qrCode) {
        // Try TCPDF first (has built-in QR code support)
        if (class_exists('TCPDF')) {
            try {
                return self::generatePDFWithTCPDF($bookingData, $studentData, $qrCode);
            } catch (Exception $e) {
                error_log('TCPDF PDF generation error: ' . $e->getMessage());
                // Fall back to DomPDF
            }
        }
        
        // Fallback to DomPDF with HTML/QR code image
        $html = self::generateHTML($bookingData, $studentData, $qrCode);
        
        if (class_exists('Dompdf\Dompdf')) {
            return self::convertHTMLToPDF($html);
        }
        
        // Last resort: Return HTML
        error_log('WARNING: Neither TCPDF nor DomPDF found. PDF file will contain HTML instead of binary PDF data.');
        return $html;
    }
    
    /**
     * Extract passenger information from booking remarks
     * @param string $remarks Booking remarks text
     * @return array Passenger information
     */
    private static function extractPassengerInfo($remarks) {
        $passengers = [];
        
        if (empty($remarks)) {
            return $passengers;
        }
        
        // Extract passenger details from remarks
        // Format 1: "Passengers: [structured] Name (Type, DOB, Nationality); ..."
        // Structured: "Passenger N Title: X | Passenger N First Name: Y | Passenger N Middle Name: Z | Passenger N Last Name: W |"
        if (preg_match('/Passengers:\s*(.+?)(?=\s*\|\s*(?:Class|Seat|Return|Checked|PWD|Outbound|Contact First|Passenger Count)|$)/is', $remarks, $sectionMatch)) {
            $passengerString = trim($sectionMatch[1]);
            // Split by semicolon, but not inside parentheses
            $passengerParts = [];
            $currentPart = '';
            $parenDepth = 0;
            for ($i = 0; $i < strlen($passengerString); $i++) {
                $c = $passengerString[$i];
                if ($c === '(') { $parenDepth++; $currentPart .= $c; }
                elseif ($c === ')') { $parenDepth--; $currentPart .= $c; }
                elseif ($c === ';' && $parenDepth === 0) {
                    $passengerParts[] = trim($currentPart);
                    $currentPart = '';
                } else {
                    $currentPart .= $c;
                }
            }
            if (trim($currentPart) !== '') {
                $passengerParts[] = trim($currentPart);
            }
            
            foreach ($passengerParts as $index => $part) {
                $part = trim($part);
                // Include every passenger slot (even if part is minimal e.g. "— (Adult)" or only title)
                if ($part === '') continue;
                // Skip "Passenger Count: X Adult(s), ..." if it was captured (defensive)
                if (preg_match('/^Passenger Count:\s*\d+/i', $part)) continue;
                
                $n = $index + 1; // Passenger number in remarks (1-based)
                $passenger = [
                    'number' => count($passengers) + 1,
                    'name' => '',
                    'type' => 'Adult',
                    'dob' => '',
                    'passport' => '',
                    'pnr' => '',
                    'ff_no' => '',
                    'e_ticket' => '',
                    'insurance_no' => '',
                    'status' => 'Confirmed'
                ];
                // Use structured fields when present (match form fill-up: title only, first only, DOB partial, etc.)
                $firstName = '';
                $middleName = '';
                $lastName = '';
                $title = '';
                if (preg_match('/Passenger\s+' . $n . '\s+First\s+Name:\s*([^|]+?)(?:\s*\||$)/', $part, $m)) $firstName = trim($m[1]);
                if (preg_match('/Passenger\s+' . $n . '\s+Middle\s+Name:\s*([^|]+?)(?:\s*\||$)/', $part, $m)) $middleName = trim($m[1]);
                if (preg_match('/Passenger\s+' . $n . '\s+Last\s+Name:\s*([^|]+?)(?:\s*\||$)/', $part, $m)) $lastName = trim($m[1]);
                if (preg_match('/Passenger\s+' . $n . '\s+Title:\s*([^|]+?)(?:\s*\||$)/', $part, $m)) $title = trim($m[1]);
                
                // Build name from whatever is present (title only, first only, DOB partial, or full)
                $builtName = trim(($title ? $title . ' ' : '') . $firstName . ($middleName ? ' ' . $middleName : '') . ' ' . $lastName);
                if ($builtName !== '') {
                    $passenger['name'] = $builtName;
                } else {
                    // Fallback: extract from display string e.g. "— (Adult)" or "John (Adult, DOB: ...)"
                    if (preg_match('/\|\s*([^|]+?)\s*\(([^)]*)\)\s*$/', $part, $nameMatch)) {
                        $passenger['name'] = trim($nameMatch[1]);
                    } elseif (preg_match('/^([^(]+)/', $part, $nameMatch)) {
                        $passenger['name'] = trim($nameMatch[1]);
                    }
                    if ($passenger['name'] === '—') {
                        $passenger['name'] = '';
                    }
                }
                
                // Extract type (Adult, Child, Infant)
                if (preg_match('/\(([^,]+)/', $part, $typeMatch)) {
                    $passenger['type'] = trim($typeMatch[1]);
                }
                
                // Extract DOB
                if (preg_match('/DOB:\s*([^,)]+)/', $part, $dobMatch)) {
                    $passenger['dob'] = trim($dobMatch[1]);
                }
                
                // Generate PNR and E-Ticket (simulated)
                $passenger['pnr'] = strtoupper(substr(md5($part . $index), 0, 6));
                $passenger['e_ticket'] = $passenger['pnr'];
                
                $passengers[] = $passenger;
            }
        }
        
        // Format 1b: Hotel booking format "Guests: Name (Type, Room X); ..."
        if (empty($passengers) && preg_match_all('/Guests:\s*([^|]+)/', $remarks, $matches)) {
            $guestString = $matches[1][0];
            $guestParts = explode(';', $guestString);
            
            foreach ($guestParts as $index => $part) {
                $part = trim($part);
                if (empty($part)) continue;
                
                $passenger = [
                    'number' => $index + 1,
                    'name' => '',
                    'type' => 'Adult',
                    'dob' => '',
                    'passport' => '',
                    'pnr' => '',
                    'ff_no' => '',
                    'e_ticket' => '',
                    'insurance_no' => '',
                    'status' => 'Confirmed'
                ];
                
                // Extract name (before first parenthesis)
                if (preg_match('/^([^(]+)/', $part, $nameMatch)) {
                    $passenger['name'] = trim($nameMatch[1]);
                }
                
                // Extract type (Adult, Child) - format is "Name (Type, Room X)"
                if (preg_match('/\(([^,]+)/', $part, $typeMatch)) {
                    $passenger['type'] = trim($typeMatch[1]);
                }
                
                // Generate PNR and E-Ticket (simulated)
                $passenger['pnr'] = strtoupper(substr(md5($part . $index), 0, 6));
                $passenger['e_ticket'] = $passenger['pnr'];
                
                $passengers[] = $passenger;
            }
        }
        
        // Format 2: Package booking format "Traveler: Name (DOB: ...)"
        if (empty($passengers)) {
            // Try multiple patterns for package format
            // Pattern 1: "Traveler: Name (DOB: date)"
            if (preg_match('/Traveler:\s*([^(|]+?)\s*\(DOB:\s*([^)]+)\)/', $remarks, $travelerMatch)) {
                $travelerName = trim($travelerMatch[1]);
                $travelerDOB = trim($travelerMatch[2]);
                
                // Only add if name is not empty
                if (!empty($travelerName)) {
                    $passengers[] = [
                        'number' => 1,
                        'name' => $travelerName,
                        'type' => 'Adult',
                        'dob' => $travelerDOB,
                        'passport' => '',
                        'pnr' => strtoupper(substr(md5($travelerName . $travelerDOB), 0, 6)),
                        'ff_no' => '',
                        'e_ticket' => strtoupper(substr(md5($travelerName . $travelerDOB), 0, 6)),
                        'insurance_no' => '',
                        'status' => 'Confirmed'
                    ];
                }
            }
            // Pattern 2: "Traveler: Name (DOB: date) |" - with pipe separator
            elseif (preg_match('/Traveler:\s*([^(|]+?)\s*\(DOB:\s*([^)]+)\)\s*\|/', $remarks, $travelerMatch)) {
                $travelerName = trim($travelerMatch[1]);
                $travelerDOB = trim($travelerMatch[2]);
                
                if (!empty($travelerName)) {
                    $passengers[] = [
                        'number' => 1,
                        'name' => $travelerName,
                        'type' => 'Adult',
                        'dob' => $travelerDOB,
                        'passport' => '',
                        'pnr' => strtoupper(substr(md5($travelerName . $travelerDOB), 0, 6)),
                        'ff_no' => '',
                        'e_ticket' => strtoupper(substr(md5($travelerName . $travelerDOB), 0, 6)),
                        'insurance_no' => '',
                        'status' => 'Confirmed'
                    ];
                }
            }
        }
        
        // Format 3: Car rental booking format "Driver: Name (Age: X, License Country: Y)"
        if (empty($passengers) && preg_match('/Driver:\s*([^(]+?)\s*\(/', $remarks, $driverMatch)) {
            $driverName = trim($driverMatch[1]);
            
            if (!empty($driverName)) {
                $passengers[] = [
                    'number' => 1,
                    'name' => $driverName,
                    'type' => 'Adult',
                    'dob' => '',
                    'passport' => '',
                    'pnr' => strtoupper(substr(md5($driverName . $remarks), 0, 6)),
                    'ff_no' => '',
                    'e_ticket' => strtoupper(substr(md5($driverName . $remarks), 0, 6)),
                    'insurance_no' => '',
                    'status' => 'Confirmed'
                ];
            }
        }
        
        // If no passengers found, try to extract from contact info or use student data
        if (empty($passengers)) {
            $contact = self::extractContactInfo($remarks);
            $passengerName = !empty($contact['name']) ? trim($contact['name']) : '';
            
            $passengers[] = [
                'number' => 1,
                'name' => $passengerName,
                'type' => 'Adult',
                'dob' => '',
                'passport' => '',
                'pnr' => strtoupper(substr(md5($remarks . time()), 0, 6)),
                'ff_no' => '',
                'e_ticket' => strtoupper(substr(md5($remarks . time()), 0, 6)),
                'insurance_no' => '',
                'status' => 'Confirmed'
            ];
        }
        
        return $passengers;
    }
    
    /**
     * Extract contact information from booking remarks
     * @param string $remarks Booking remarks text
     * @return array Contact information
     */
    private static function extractContactInfo($remarks) {
        $contact = [
            'name' => '',
            'email' => '',
            'phone' => ''
        ];
        
        if (empty($remarks)) {
            return $contact;
        }
        
        // Format 1: "Contact: Name (email, phone)" - standard format with name
        if (preg_match('/Contact:\s*([^(]+)\s*\(([^,]+),\s*([^)]+)\)/', $remarks, $matches)) {
            $potentialName = trim($matches[1]);
            $potentialEmail = trim($matches[2]);
            $potentialPhone = trim($matches[3]);
            
            // Check if first part is actually an email (contains @) - package format
            // Package format: "Contact: email, phone (country)"
            if (strpos($potentialName, '@') !== false) {
                // This is package format - no name, just email and phone
                $contact['email'] = $potentialName;
                $contact['phone'] = $potentialEmail;
                // Name remains empty - will be extracted from Traveler: field instead
            } else {
                // Standard format with name
                $contact['name'] = $potentialName;
                $contact['email'] = $potentialEmail;
                $contact['phone'] = $potentialPhone;
            }
        }
        
        // Format 2: Package format "Contact: email, phone (country)" - handle separately
        if (empty($contact['name']) && preg_match('/Contact:\s*([^,]+),\s*([^(]+)\s*\(([^)]+)\)/', $remarks, $matches)) {
            $potentialEmail = trim($matches[1]);
            $potentialPhone = trim($matches[2]);
            
            // Check if first part is an email
            if (strpos($potentialEmail, '@') !== false || filter_var($potentialEmail, FILTER_VALIDATE_EMAIL)) {
                $contact['email'] = $potentialEmail;
                $contact['phone'] = trim($potentialPhone);
                // Name remains empty - should be extracted from Traveler: field
            }
        }
        
        return $contact;
    }
    
    /**
     * Extract seat assignments and total seat fees from booking remarks
     * Format: "Seat assignments: 1A (Premium) ₱560.00; 2B (Standard plus) ₱392.00"
     * @param string $remarks Booking remarks text
     * @return array ['assignments' => [['seat'=>'1A','type'=>'Premium','price'=>560], ...], 'total_fees' => float]
     */
    private static function extractSeatAssignments($remarks) {
        $result = ['assignments' => [], 'total_fees' => 0.0];
        if (empty($remarks)) {
            return $result;
        }
        if (!preg_match('/Seat assignments:\s*([^|]+?)(?:\s*\||$)/i', $remarks, $match)) {
            return $result;
        }
        $seatString = trim($match[1]);
        $parts = array_map('trim', explode(';', $seatString));
        foreach ($parts as $part) {
            if (empty($part)) continue;
            $seat = '';
            $type = '';
            $price = 0.0;
            // Match "1A (Premium) ₱560.00" or "1A (Premium)" or "1A ₱560.00" (seat = digits + letter)
            if (preg_match('/^(\d+[A-Z])\s*(?:\(([^)]+)\))?\s*(?:₱\s*([\d.]+))?/i', $part, $m)) {
                $seat = trim($m[1]);
                $type = isset($m[2]) ? trim($m[2]) : '';
                $price = isset($m[3]) ? (float)$m[3] : 0.0;
            }
            if ($seat !== '') {
                $result['assignments'][] = ['seat' => $seat, 'type' => $type, 'price' => $price];
                $result['total_fees'] += $price;
            }
        }
        return $result;
    }
    
    /**
     * Extract return seat assignments from booking remarks
     * Format: "Seat assignments (return): 3C (Standard); 4D (Premium)"
     * @param string $remarks Booking remarks text
     * @return array ['assignments' => [...], 'total_fees' => float]
     */
    private static function extractSeatAssignmentsReturn($remarks) {
        $result = ['assignments' => [], 'total_fees' => 0.0];
        if (empty($remarks) || !preg_match('/Seat assignments \(return\):\s*([^|]+?)(?:\s*\||$)/i', $remarks, $match)) {
            return $result;
        }
        $seatString = trim($match[1]);
        $parts = array_map('trim', explode(';', $seatString));
        foreach ($parts as $part) {
            if (empty($part)) continue;
            $seat = '';
            $type = '';
            $price = 0.0;
            if (preg_match('/^(\d+[A-Z])\s*(?:\(([^)]+)\))?\s*(?:₱\s*([\d.]+))?/i', $part, $m)) {
                $seat = trim($m[1]);
                $type = isset($m[2]) ? trim($m[2]) : '';
                $price = isset($m[3]) ? (float)$m[3] : 0.0;
            }
            if ($seat !== '') {
                $result['assignments'][] = ['seat' => $seat, 'type' => $type, 'price' => $price];
                $result['total_fees'] += $price;
            }
        }
        return $result;
    }
    
    /**
     * Extract checked bag add-on from booking remarks
     * Format: "Checked bag add-on (Outbound): X kg — ₱Y.YY" | "Checked bag add-on (Return): Z kg — ₱W.WW"
     * Legacy: "Checked bag add-on: X kg — ₱Y.YY" (treated as outbound)
     * @param string $remarks Booking remarks text
     * @return array ['outbound' => ['kg' => int, 'price' => float], 'return' => ['kg' => int, 'price' => float]]
     */
    private static function extractCheckedBagAddOn($remarks) {
        $result = ['outbound' => ['kg' => 0, 'price' => 0], 'return' => ['kg' => 0, 'price' => 0]];
        if (empty($remarks)) {
            return $result;
        }
        // New format: Checked bag add-on (Outbound): X kg — ₱Y.YY
        if (preg_match('/Checked bag add-on \(Outbound\):\s*(\d+)\s*kg\s*[—\-]\s*(?:₱|PHP)?\s*([\d.]+)/iu', $remarks, $m)) {
            $result['outbound'] = ['kg' => (int)$m[1], 'price' => (float)$m[2]];
        }
        // New format: Checked bag add-on (Return): X kg — ₱Y.YY
        if (preg_match('/Checked bag add-on \(Return\):\s*(\d+)\s*kg\s*[—\-]\s*(?:₱|PHP)?\s*([\d.]+)/iu', $remarks, $m)) {
            $result['return'] = ['kg' => (int)$m[1], 'price' => (float)$m[2]];
        }
        // Legacy format: Checked bag add-on: X kg — ₱Y.YY (no Outbound/Return)
        if ($result['outbound']['price'] == 0 && $result['return']['price'] == 0
            && preg_match('/Checked bag add-on:\s*(\d+)\s*kg\s*[—\-]\s*(?:₱|PHP)?\s*([\d.]+)/iu', $remarks, $m)) {
            $result['outbound'] = ['kg' => (int)$m[1], 'price' => (float)$m[2]];
        }
        return $result;
    }
    
    /**
     * Format airport code and name
     * @param string $location Full location string (e.g., "MNL Manila, Manila")
     * @return array ['code' => 'MNL', 'name' => 'Manila', 'city' => 'Manila']
     */
    private static function parseAirport($location) {
        if (preg_match('/^([A-Z]{3})\s+(.+?)(?:,\s*(.+))?$/', $location, $matches)) {
            return [
                'code' => $matches[1],
                'name' => $matches[2],
                'city' => isset($matches[3]) ? $matches[3] : $matches[2]
            ];
        }
        return ['code' => '', 'name' => $location, 'city' => $location];
    }
    
    /**
     * Calculate flight duration
     * @param string $departure Departure datetime
     * @param string $arrival Arrival datetime
     * @return string Duration string (e.g., "1h 20m")
     */
    private static function calculateDuration($departure, $arrival) {
        if (empty($arrival)) {
            return 'N/A';
        }
        
        try {
            $dep = new DateTime($departure);
            $arr = new DateTime($arrival);
            $diff = $dep->diff($arr);
            
            $hours = $diff->h + ($diff->days * 24);
            $minutes = $diff->i;
            
            return $hours . 'h ' . $minutes . 'm';
        } catch (Exception $e) {
            return 'N/A';
        }
    }
    
    /**
     * Generate PDF using TCPDF with built-in QR code support
     * @param array $bookingData Full booking data with related entities
     * @param array $studentData Student information
     * @param string $qrCode QR code string to encode
     * @return string PDF content (binary)
     */
    private static function generatePDFWithTCPDF($bookingData, $studentData, $qrCode) {
        // Create new PDF document
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        // Set document information
        $pdf->SetCreator('BC-RESERVA GDS Booking Simulator');
        $pdf->SetAuthor('BC-RESERVA');
        $pdf->SetTitle('E-Ticket - Booking #' . $bookingData['booking_item_id']);
        $pdf->SetSubject('Booking E-Ticket');
        
        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        
        // Set margins (tighter for 1-2 page layout)
        $pdf->SetMargins(12, 10, 12);
        $pdf->SetAutoPageBreak(true, 10);
        
        // Add a page
        $pdf->AddPage();
        
        // Extract data from booking
        $remarks = $bookingData['remarks'] ?? '';
        $contact = self::extractContactInfo($remarks);
        $passengers = self::extractPassengerInfo($remarks);
        $seatData = self::extractSeatAssignments($remarks);
        $seatDataReturn = self::extractSeatAssignmentsReturn($remarks);
        $checkedBagAddOn = self::extractCheckedBagAddOn($remarks);
        
        // Extract passenger quantities and travel class from remarks
        $adult_qty = 0;
        $child_qty = 0;
        $infant_qty = 0;
        $travel_class = 'Economy';
        $total_passengers = count($passengers);
        
        // Extract passenger count: "Passenger Count: X Adult(s), Y Child(ren), Z Infant(s) (N total)"
        // Pattern: "Passenger Count: 2 Adults, 1 Child, 1 Infant (4 total)"
        // Try to match the full pattern first
        if (preg_match('/Passenger Count:\s*(\d+)\s+Adult/i', $remarks, $adultMatch)) {
            $adult_qty = (int)$adultMatch[1];
        }
        // Match ", X Child" or ", X Children" - be flexible with spacing and case
        if (preg_match('/,\s*(\d+)\s+Child/i', $remarks, $childMatch)) {
            $child_qty = (int)$childMatch[1];
        }
        // Match ", X Infant" or ", X Infants" - be flexible with spacing and case
        if (preg_match('/,\s*(\d+)\s+Infant/i', $remarks, $infantMatch)) {
            $infant_qty = (int)$infantMatch[1];
        }
        
        // Also try to extract from the total count in parentheses: "(N total)"
        if (preg_match('/\((\d+)\s+total\)/i', $remarks, $totalMatch)) {
            $extractedTotal = (int)$totalMatch[1];
            // If extracted total doesn't match calculated total, use extracted total and recalculate breakdown
            $calculatedTotal = $adult_qty + $child_qty + $infant_qty;
            if ($calculatedTotal == 0 && $extractedTotal > 0) {
                // If we couldn't extract individual counts but got total, assume all adults
                $adult_qty = $extractedTotal;
            } elseif ($calculatedTotal > 0 && $extractedTotal != $calculatedTotal) {
                // If totals don't match, trust the extracted total and adjust
                error_log('PDF Passenger count mismatch - calculated: ' . $calculatedTotal . ', extracted total: ' . $extractedTotal);
                // Use extracted total if it's larger (might have missed some passengers)
                if ($extractedTotal > $calculatedTotal) {
                    $adult_qty = $extractedTotal - $child_qty - $infant_qty;
                }
            }
        }
        if (preg_match('/Travel Class:\s*([^|]+)/i', $remarks, $classMatch)) {
            $travel_class = trim($classMatch[1]);
        } elseif (preg_match('/\|\s*Class:\s*([^|]+)/i', $remarks, $classMatch)) {
            $travel_class = trim($classMatch[1]);
        }
        
        // If passenger count not found, calculate from passenger list
        if ($adult_qty == 0 && $child_qty == 0 && $infant_qty == 0 && !empty($passengers)) {
            foreach ($passengers as $p) {
                $type = strtolower($p['type'] ?? 'adult');
                if (strpos($type, 'child') !== false) {
                    $child_qty++;
                } elseif (strpos($type, 'infant') !== false) {
                    // Count both "Infant on Lap" and "Infant on Seat" as infants
                    $infant_qty++;
                } else {
                    $adult_qty++;
                }
            }
        }
        
        $total_passengers = $adult_qty + $child_qty + $infant_qty;
        
        // Ensure we have a row for every passenger (even if remarks had fewer entries due to incomplete fill-up)
        if ($total_passengers > 0 && count($passengers) < $total_passengers) {
            $need = $total_passengers - count($passengers);
            for ($i = 0; $i < $need; $i++) {
                $num = count($passengers) + 1;
                $passengers[] = [
                    'number' => $num,
                    'name' => '',
                    'type' => 'Adult',
                    'dob' => '',
                    'passport' => '',
                    'pnr' => strtoupper(substr(md5($remarks . $num . $i), 0, 6)),
                    'ff_no' => '',
                    'e_ticket' => strtoupper(substr(md5($remarks . $num . $i), 0, 6)),
                    'insurance_no' => '',
                    'status' => 'Confirmed'
                ];
            }
        }
        
        // Parse seated count and infant on lap from remarks (package flow includes these).
        // Standalone flight bookings historically omitted them; without derivation the PDF used
        // seated_count = total passengers and charged infant-on-lap at full fare.
        $seated_count = 0;
        $infant_lap_qty = 0;
        $hadExplicitSeated = preg_match('/Seated count:\s*(\d+)/i', $remarks, $scMatch);
        $hadExplicitLap = preg_match('/Infant on lap:\s*(\d+)/i', $remarks, $ilMatch);
        if ($hadExplicitSeated) {
            $seated_count = (int)$scMatch[1];
        }
        if ($hadExplicitLap) {
            $infant_lap_qty = (int)$ilMatch[1];
        }
        if (!$hadExplicitSeated || !$hadExplicitLap) {
            $computed_seated = 0;
            $computed_lap = 0;
            foreach ($passengers as $p) {
                $type = strtolower(trim($p['type'] ?? 'adult'));
                if (strpos($type, 'infant on seat') !== false) {
                    $computed_seated++;
                } elseif (strpos($type, 'infant on lap') !== false
                    || $type === 'infant'
                    || (strpos($type, 'infant') !== false && strpos($type, 'seat') === false)) {
                    $computed_lap++;
                } else {
                    $computed_seated++;
                }
            }
            if (!$hadExplicitSeated) {
                $seated_count = $computed_seated;
            }
            if (!$hadExplicitLap) {
                $infant_lap_qty = $computed_lap;
            }
        }
        if ($seated_count == 0 && $total_passengers > 0 && $infant_lap_qty == 0) {
            $seated_count = $total_passengers;
        }
        
        // Debug: Log passenger extraction for troubleshooting
        if ($total_passengers == 0) {
            error_log('PDF Passenger extraction failed - adult_qty: ' . $adult_qty . ', child_qty: ' . $child_qty . ', infant_qty: ' . $infant_qty . ', passengers count: ' . count($passengers));
        }
        
        // If no passengers extracted, try to extract driver name for car rentals, then use contact/student data
        if (empty($passengers)) {
            $passengerName = '';
            
            // Try to extract driver name for car rentals
            if (preg_match('/Driver:\s*([^(]+?)\s*\(/', $remarks, $driverMatch)) {
                $passengerName = trim($driverMatch[1]);
            } elseif (!empty($contact['name'])) {
                $passengerName = trim($contact['name']);
            } elseif (!empty($studentData['name'])) {
                $passengerName = trim($studentData['name']);
            }
            
            $passengers[] = [
                'number' => 1,
                'name' => $passengerName,
                'type' => 'Adult',
                'dob' => '',
                'passport' => '',
                'pnr' => strtoupper(substr(md5($bookingData['booking_item_id'] . $remarks), 0, 6)),
                'ff_no' => '',
                'e_ticket' => strtoupper(substr(md5($bookingData['booking_item_id'] . $remarks), 0, 6)),
                'insurance_no' => '',
                'status' => 'Confirmed'
            ];
        }
        
        $bookingReference = $bookingData['booking_reference'] ?? $qrCode;
        $bookingDate = date('M d, Y', strtotime($bookingData['booking_date']));
        
        // Get travel agency info (from settings or default)
        $agencyName = 'BC-RESERVA TRAVEL & TOURS';
        $agencyEmail = 'bcreservagds@gmail.com';
        $agencyAddress = 'Rizal St., Legazpi City';
        $agencyCity = 'Albay';
        $agencyState = 'Philippines';
        $agencyPhone = '+63 920 952 3436';
        
        // HEADER SECTION (brand maroon) — logo + BC-RESERVA left, QR code top right
        // Larger QR + medium error correction so phone cameras scan reliably (URLs are dense vs short refs)
        $headerHeight = 24;
        $qrSize = 26;
        $headerInset = 3;
        $logoSize = 18;
        $logoPath = self::getLogoPathForTcpdf(); // system logo: assets/images/red_logo.png
        $hasLogo = $logoPath !== null;
        $titleStartX = $leftMargin = $pdf->getMargins()['left'];
        if ($hasLogo) {
            $titleStartX = $leftMargin + $logoSize + 4;
        }
        $pdf->SetFillColor(self::BRAND_MAROON_R, self::BRAND_MAROON_G, self::BRAND_MAROON_B);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(0, $headerHeight, '', 0, 1, 'L', true); // full-width bar
        $headerY = 10;
        $pdf->SetY($headerY);
        $pageWidth = $pdf->getPageWidth() - $leftMargin - $pdf->getMargins()['right'];
        if ($hasLogo) {
            $pdf->Image($logoPath, $leftMargin, $headerY + 2, $logoSize, $logoSize);
        }
        $pdf->SetX($titleStartX);
        $pdf->SetFont('helvetica', 'B', 24);
        $pdf->Cell($pageWidth - ($titleStartX - $leftMargin) - $qrSize - (2 * $headerInset), $headerHeight, 'BC-RESERVA', 0, 0, 'L', false);
        $qrX = $pdf->getPageWidth() - $pdf->getMargins()['right'] - $qrSize - $headerInset;
        $qrY = $headerY + ($headerHeight - $qrSize) / 2;
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect($qrX, $qrY, $qrSize, $qrSize, 'F'); // white background so QR is black on white
        $qrStyle = array(
            'border' => 0,
            'vpadding' => 'auto',
            'hpadding' => 'auto',
            'fgcolor' => array(0, 0, 0),
            'bgcolor' => array(255, 255, 255),
            'module_width' => 1,
            'module_height' => 1
        );
        $pdf->write2DBarcode($qrCode, 'QRCODE,M', $qrX, $qrY, $qrSize, $qrSize, $qrStyle, 'N');
        $pdf->SetY($headerY + $headerHeight);
        $pdf->Ln(2);
        // Reset text color
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('helvetica', '', 10);
        
        // Booking Details Section
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 6, 'Booking Details', 0, 1);
        $pdf->SetFont('helvetica', '', 9);
        
        // Left column: Booking info
        $pdf->Cell(70, 5, 'Booking ID: ' . $bookingReference, 0, 0);
        $pdf->Cell(0, 5, 'Date: ' . $bookingDate, 0, 1);
        
        // Travel agency info
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(0, 5, $agencyName . ' | ' . $agencyEmail, 0, 1);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->Ln(2);
        
        // Initialize flight variables
        $airlineCode = '';
        $flightNumber = '';
        $hasReturn = false;
        $retAirlineCode = '';
        $retFlightNumber = '';
        $returnFlight = null;
        $returnBaseFare = 0;
        
        // Detect return flight early (before flight display section) for package bookings AND round trip flights
        // Check if "Return flight ID" is explicitly in remarks (only present for round trips)
        // Format: "Return flight ID: 123" or " | Return flight ID: 123"
        if (preg_match('/Return flight ID:\s*(\d+)/i', $remarks, $returnIdMatches)) {
            $returnFlightId = (int)$returnIdMatches[1];
            if ($returnFlightId > 0) {
                try {
                    require_once __DIR__ . '/../models/Flight.php';
                    $flightModel = new Flight();
                    $returnFlight = $flightModel->readOne($returnFlightId);
                    if ($returnFlight) {
                        $returnBaseFare = (float)$returnFlight['price'];
                        $cabinReturn = $flightModel->getPriceForFareClass($returnFlightId, $travel_class);
                        if ($cabinReturn !== null) {
                            $returnBaseFare = (float)$cabinReturn;
                            $returnFlight['price'] = $returnBaseFare;
                        }
                        $hasReturn = true;
                        // Debug
                        error_log('PDF Return flight detected - ID: ' . $returnFlightId . ', Price: ' . $returnBaseFare);
                    } else {
                        error_log('PDF Return flight ID found (' . $returnFlightId . ') but flight not found in database');
                    }
                } catch (Exception $e) {
                    error_log('Could not load return flight from ID in remarks: ' . $e->getMessage());
                }
            }
        } else {
            // Debug: Check if return flight ID pattern exists but didn't match
            if (stripos($remarks, 'Return flight') !== false) {
                error_log('PDF "Return flight" found in remarks but regex did not match. Remarks excerpt: ' . substr($remarks, stripos($remarks, 'Return flight'), 50));
            }
        }
        
        // Also check for "Return booking ID" in remarks (for round trip flights)
        if (!$hasReturn && preg_match('/Return booking ID:\s*(\d+)/i', $remarks, $returnBookingMatches)) {
            $returnBookingId = (int)$returnBookingMatches[1];
            if ($returnBookingId > 0) {
                try {
                    require_once __DIR__ . '/../models/BookingItem.php';
                    require_once __DIR__ . '/../models/Flight.php';
                    $bookingModel = new BookingItem();
                    $returnBooking = $bookingModel->readOne($returnBookingId);
                    if ($returnBooking && !empty($returnBooking['flight_id'])) {
                        $flightModel = new Flight();
                        $returnFlightIdFromBooking = (int)$returnBooking['flight_id'];
                        $returnFlight = $flightModel->readOne($returnFlightIdFromBooking);
                        if ($returnFlight) {
                            $returnBaseFare = (float)$returnFlight['price'];
                            $cabinReturn = $flightModel->getPriceForFareClass($returnFlightIdFromBooking, $travel_class);
                            if ($cabinReturn !== null) {
                                $returnBaseFare = (float)$cabinReturn;
                                $returnFlight['price'] = $returnBaseFare;
                            }
                            $hasReturn = true;
                        }
                    }
                } catch (Exception $e) {
                    error_log('Could not load return flight from booking ID in remarks: ' . $e->getMessage());
                }
            }
        }
        
        // FLIGHT DETAILS SECTION
        if (!empty($bookingData['flight'])) {
            $flight = $bookingData['flight'];
            $originInfo = self::parseAirport($flight['origin']);
            $destInfo = self::parseAirport($flight['destination']);
            
            // Passenger & Class Information (on top, before Onward)
            if ($total_passengers > 0 || !empty($travel_class)) {
                $pdf->SetFont('helvetica', 'B', 10);
                $pdf->SetFillColor(240, 240, 240);
                $pdf->Cell(0, 6, 'Passenger & Class Information', 0, 1, 'L', true);
                $pdf->SetFillColor(255, 255, 255);
                $pdf->SetFont('helvetica', '', 8);
                $passenger_info = [];
                if ($adult_qty > 0) {
                    $passenger_info[] = $adult_qty . ' Adult' . ($adult_qty != 1 ? 's' : '');
                }
                if ($child_qty > 0) {
                    $passenger_info[] = $child_qty . ' Child' . ($child_qty != 1 ? 'ren' : '');
                }
                if ($infant_qty > 0) {
                    $passenger_info[] = $infant_qty . ' Infant' . ($infant_qty != 1 ? 's' : '');
                }
                if (!empty($passenger_info)) {
                    $pdf->Cell(0, 4, 'Passengers: ' . implode(', ', $passenger_info) . ' (' . $total_passengers . ' total)', 0, 1);
                }
                $pdf->Cell(0, 4, 'Travel Class: ' . cabin_display_name($travel_class), 0, 1);
                $pdf->Ln(2);
            }
            
            // Onward Flight Section
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(0, 6, 'Onward (1 Flight(s))', 0, 1, 'L', true);
            $pdf->SetFillColor(255, 255, 255);
            
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->Cell(0, 5, 'Flight 1', 0, 1);
            $pdf->SetFont('helvetica', '', 8);
            
            // Extract airline code and flight number
            if (preg_match('/^([A-Z]+)\s*[-]?\s*(\d+)/', $flight['airline'], $airlineMatch)) {
                $airlineCode = $airlineMatch[1];
                $flightNumber = $airlineMatch[2];
            } else {
                $airlineCode = substr(strtoupper($flight['airline']), 0, 2);
                $flightNumber = '6209';
            }
            
            $departureDate = new DateTime($flight['departure_date']);
            $arrivalDate = !empty($flight['arrival_date']) ? new DateTime($flight['arrival_date']) : null;
            if (!$arrivalDate && !empty($flight['duration'])) {
                $durationParts = explode(':', $flight['duration']);
                $hours = isset($durationParts[0]) ? (int)$durationParts[0] : 1;
                $minutes = isset($durationParts[1]) ? (int)$durationParts[1] : 20;
                $arrivalDate = clone $departureDate;
                $arrivalDate->modify("+{$hours} hours +{$minutes} minutes");
            }
            
            $pdf->Cell(0, 4, 'Airline: ' . $flight['airline'] . ' (' . $airlineCode . '-' . $flightNumber . ')', 0, 1);
            $pdf->Cell(0, 4, 'Departing: ' . $originInfo['code'] . ' ' . $originInfo['name'] . ', ' . $originInfo['city'] . 
                      ' on ' . $departureDate->format('D d M Y') . ', ' . $departureDate->format('H:i'), 0, 1);
            
            if ($arrivalDate) {
                $pdf->Cell(0, 4, 'Arriving: ' . $destInfo['code'] . ' ' . $destInfo['name'] . ', ' . $destInfo['city'] . 
                          ' on ' . $arrivalDate->format('D d M Y') . ', ' . $arrivalDate->format('H:i'), 0, 1);
            }
            
            $duration = self::calculateDuration($flight['departure_date'], $flight['arrival_date'] ?? null);
            $stops = !empty($flight['stops']) && $flight['stops'] > 0 ? $flight['stops'] . ' Stop' : 'Non Stop';
            $pdf->Cell(0, 4, 'Duration: ' . $stops . ', ' . $duration, 0, 1);
            $pdf->Ln(2);
            
            // Return Flight Section (if exists)
            if ($hasReturn && $returnFlight) {
                $pdf->SetFont('helvetica', 'B', 10);
                $pdf->SetFillColor(240, 240, 240);
                $pdf->Cell(0, 6, 'Return (1 Flight(s))', 0, 1, 'L', true);
                $pdf->SetFillColor(255, 255, 255);
                
                $pdf->SetFont('helvetica', 'B', 9);
                $pdf->Cell(0, 5, 'Flight 1', 0, 1);
                $pdf->SetFont('helvetica', '', 8);
                
                $retOriginInfo = self::parseAirport($returnFlight['origin']);
                $retDestInfo = self::parseAirport($returnFlight['destination']);
                
                if (preg_match('/^([A-Z]+)\s*[-]?\s*(\d+)/', $returnFlight['airline'], $retAirlineMatch)) {
                    $retAirlineCode = $retAirlineMatch[1];
                    $retFlightNumber = $retAirlineMatch[2];
                } else {
                    $retAirlineCode = substr(strtoupper($returnFlight['airline']), 0, 2);
                    $retFlightNumber = '6210';
                }
                
                $retDepartureDate = new DateTime($returnFlight['departure_date']);
                $retArrivalDate = !empty($returnFlight['arrival_date']) ? new DateTime($returnFlight['arrival_date']) : null;
                if (!$retArrivalDate && !empty($returnFlight['duration'])) {
                    $durationParts = explode(':', $returnFlight['duration']);
                    $hours = isset($durationParts[0]) ? (int)$durationParts[0] : 1;
                    $minutes = isset($durationParts[1]) ? (int)$durationParts[1] : 15;
                    $retArrivalDate = clone $retDepartureDate;
                    $retArrivalDate->modify("+{$hours} hours +{$minutes} minutes");
                }
                
                $pdf->Cell(0, 4, 'Airline: ' . $returnFlight['airline'] . ' (' . $retAirlineCode . '-' . $retFlightNumber . ')', 0, 1);
                $pdf->Cell(0, 4, 'Departing: ' . $retOriginInfo['code'] . ' ' . $retOriginInfo['name'] . ', ' . $retOriginInfo['city'] . 
                          ' on ' . $retDepartureDate->format('D d M Y') . ', ' . $retDepartureDate->format('H:i'), 0, 1);
                
                if ($retArrivalDate) {
                    $pdf->Cell(0, 4, 'Arriving: ' . $retDestInfo['code'] . ' ' . $retDestInfo['name'] . ', ' . $retDestInfo['city'] . 
                              ' on ' . $retArrivalDate->format('D d M Y') . ', ' . $retArrivalDate->format('H:i'), 0, 1);
                }
                
                $retDuration = self::calculateDuration($returnFlight['departure_date'], $returnFlight['arrival_date'] ?? null);
                $retStops = !empty($returnFlight['stops']) && $returnFlight['stops'] > 0 ? $returnFlight['stops'] . ' Stop' : 'Non Stop';
                $pdf->Cell(0, 4, 'Duration: ' . $retStops . ', ' . $retDuration, 0, 1);
                $pdf->Ln(2);
            }
        }
        
        // HOTEL VOUCHER SECTION
        // Show hotel details if: hotel only OR flight+hotel package OR full package (flight+hotel+car)
        if (!empty($bookingData['hotel'])) {
            $hotel = $bookingData['hotel'];
            
            // Parse hotel booking details from remarks
            // Format for flight+hotel: "Hotel: location (check_in to check_out, adults, rooms, ...)"
            // Format for hotel only: "Check-in: date | Check-out: date | Rooms: X | Nights: X | ..."
            $checkIn = '';
            $checkOut = '';
            $rooms = 1;
            $adults = 1;
            $children = 0;
            $nights = 1;
            
            // Standalone: explicit Nights and Check-in/Check-out
            if (preg_match('/Check-in:\s*(\d{4}-\d{2}-\d{2})/', $remarks, $matches)) {
                $checkIn = trim($matches[1]);
            }
            if (preg_match('/Check-out:\s*(\d{4}-\d{2}-\d{2})/', $remarks, $matches)) {
                $checkOut = trim($matches[1]);
            }
            if (preg_match('/Rooms:\s*(\d+)/', $remarks, $matches)) {
                $rooms = (int)$matches[1];
            }
            if (preg_match('/Adults:\s*(\d+)/', $remarks, $matches)) {
                $adults = (int)$matches[1];
            }
            if (preg_match('/Children:\s*(\d+)/', $remarks, $matches)) {
                $children = (int)$matches[1];
            }
            if (preg_match('/Nights:\s*(\d+)/', $remarks, $matches)) {
                $nights = (int)$matches[1];
            }
            // Flight+hotel/package: Hotel block has "date to date" but no "Nights:" – get dates from block and compute nights
            if (preg_match('/Hotel:\s*[^(]+\(([^)]+)\)/', $remarks, $blockMatch)) {
                $hotelBlock = $blockMatch[1];
                if (preg_match('/(\d{4}-\d{2}-\d{2})\s+to\s+(\d{4}-\d{2}-\d{2})/', $hotelBlock, $dm)) {
                    if (!$checkIn) $checkIn = trim($dm[1]);
                    if (!$checkOut) $checkOut = trim($dm[2]);
                }
                if (preg_match('/(\d+)\s+adults?/i', $hotelBlock, $dm) && $adults === 1) $adults = (int)$dm[1];
                if (preg_match('/(\d+)\s+rooms?/i', $hotelBlock, $dm) && $rooms === 1) $rooms = (int)$dm[1];
            }
            // Always compute nights from check-in/check-out when both dates present (correct for flight+hotel and package)
            if ($checkIn && $checkOut) {
                try {
                    $checkInDate = new DateTime($checkIn);
                    $checkOutDate = new DateTime($checkOut);
                    $nights = max(1, (int)$checkInDate->diff($checkOutDate)->days);
                } catch (Exception $e) {
                    if (!preg_match('/Nights:\s*(\d+)/', $remarks)) $nights = 1;
                }
            }
            
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(0, 6, 'Hotel Voucher Details', 0, 1, 'L', true);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', '', 8);
            
            $pdf->Cell(0, 4, 'Hotel: ' . $hotel['hotel_name'], 0, 1);
            $pdf->Cell(0, 4, 'Location: ' . $hotel['location'], 0, 1);
            if (!empty($hotel['address'])) {
                $pdf->Cell(0, 4, 'Address: ' . $hotel['address'], 0, 1);
            }
            if (!empty($hotel['phone'])) {
                $pdf->Cell(0, 4, 'Phone: ' . $hotel['phone'], 0, 1);
            }
            if ($checkIn) {
                $checkInDate = new DateTime($checkIn);
                $pdf->Cell(0, 4, 'Check-in: ' . $checkInDate->format('D d M Y'), 0, 1);
            }
            if ($checkOut) {
                $checkOutDate = new DateTime($checkOut);
                $pdf->Cell(0, 4, 'Check-out: ' . $checkOutDate->format('D d M Y'), 0, 1);
            }
            $pdf->Cell(0, 4, 'Nights: ' . $nights . ' | Rooms: ' . $rooms . ' | Guests: ' . $adults . ' Adult(s)' . ($children > 0 ? ', ' . $children . ' Child(ren)' : ''), 0, 1);
            $pdf->Ln(2);
        }
        
        // CAR RENTAL CONFIRMATION SECTION
        // Show car details if: car only OR full package (flight+hotel+car)
        if (!empty($bookingData['car'])) {
            $car = $bookingData['car'];
            
            // Parse car rental details from remarks
            // Package: "Car: location (date time to date time, X days, ...)" – no closing ) after days
            // Standalone: "Pickup: ... | Drop-off: ... | Rental Days: X"
            $pickupDate = '';
            $dropoffDate = '';
            $pickupLocation = '';
            $pickupTime = '10:00';
            $dropoffTime = '10:00';
            $rentalDays = 1;
            
            // Rental days: explicit "Rental Days: X" or "X days" inside Car block
            if (preg_match('/Rental Days:\s*(\d+)/i', $remarks, $matches)) {
                $rentalDays = (int)$matches[1];
            } elseif (preg_match('/Car:[^)]*,\s*(\d+)\s+days?/i', $remarks, $matches)) {
                $rentalDays = (int)$matches[1];
            }
            // Package Car block: "Car: loc (date time to date time, N days"
            if (preg_match('/Car:\s*([^(]+)\s*\((\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+to\s+(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})/', $remarks, $matches)) {
                $pickupLocation = trim($matches[1]);
                $pickupDate = $matches[2];
                $pickupTime = $matches[3];
                $dropoffDate = $matches[4];
                $dropoffTime = $matches[5];
                if (preg_match('/Car:[^)]*,\s*(\d+)\s+days?/i', $remarks, $dm)) {
                    $rentalDays = (int)$dm[1];
                } elseif ($pickupDate && $dropoffDate) {
                    try {
                        $d1 = new DateTime($pickupDate);
                        $d2 = new DateTime($dropoffDate);
                        $rentalDays = max(1, (int)$d1->diff($d2)->days);
                    } catch (Exception $e) { $rentalDays = 1; }
                }
            } else {
                // Standalone: Pickup/Drop-off lines
                if (preg_match('/Pickup:\s*([^\s]+)\s+([^\s]+)\s+at\s+([^|]+)/', $remarks, $matches)) {
                    $pickupDate = trim($matches[1]);
                    $pickupTime = trim($matches[2]);
                    $pickupLocation = trim($matches[3]);
                }
                if (preg_match('/Drop-off:\s*([^\s]+)\s+([^\s]+)/', $remarks, $matches)) {
                    $dropoffDate = trim($matches[1]);
                    $dropoffTime = trim($matches[2]);
                }
                if ($rentalDays === 1 && $pickupDate && $dropoffDate) {
                    try {
                        $d1 = new DateTime($pickupDate);
                        $d2 = new DateTime($dropoffDate);
                        $rentalDays = max(1, (int)$d1->diff($d2)->days);
                    } catch (Exception $e) { }
                }
            }
            
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(0, 6, 'Car Rental Confirmation Details', 0, 1, 'L', true);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', '', 8);
            
            $carLabel = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '')) ?: ($car['model'] ?? '—');
            $carDetails = $carLabel . ' | ' . ($car['type'] ?? '—');
            if (!empty($car['transmission'])) $carDetails .= ' | ' . $car['transmission'];
            if (!empty($car['fuel_type'])) $carDetails .= ' | ' . $car['fuel_type'];
            if (!empty($car['seating_capacity'])) $carDetails .= ' | ' . $car['seating_capacity'] . ' Seats';
            if (($car['with_driver'] ?? 'No') === 'Yes') $carDetails .= ' | With Driver';
            $pdf->Cell(0, 4, 'Car: ' . substr($carDetails, 0, 100), 0, 1);
            $pdf->Cell(0, 4, 'Pickup: ' . ($pickupLocation ?: $car['location']), 0, 1);
            if ($pickupDate) {
                $pickupDateObj = new DateTime($pickupDate);
                $pdf->Cell(0, 4, 'Pickup: ' . $pickupDateObj->format('D d M Y') . ' ' . $pickupTime, 0, 1);
            }
            if ($dropoffDate) {
                $dropoffDateObj = new DateTime($dropoffDate);
                $pdf->Cell(0, 4, 'Drop-off: ' . $dropoffDateObj->format('D d M Y') . ' ' . $dropoffTime . ' | ' . $rentalDays . ' day(s)', 0, 1);
            } else {
                $pdf->Cell(0, 4, 'Rental: ' . $rentalDays . ' day(s)', 0, 1);
            }
            if (!empty($car['address'])) {
                $pdf->Cell(0, 4, 'Address: ' . $car['address'], 0, 1);
            }
            if (!empty($car['phone'])) {
                $pdf->Cell(0, 4, 'Phone: ' . $car['phone'], 0, 1);
            }
            $pdf->Ln(2);
        }
        
        // GUEST/RENTER/PASSENGER DETAILS TABLE
        // For flight+hotel, use "Passenger(s) Details" since it's primarily a flight booking
        $sectionTitle = (!empty($bookingData['hotel']) && empty($bookingData['flight'])) ? 'Guest(s) Details' : 
                       (!empty($bookingData['car']) && empty($bookingData['flight']) && empty($bookingData['hotel']) ? 'Renter(s) Details' : 'Passenger(s) Details');
        
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell(0, 8, $sectionTitle, 0, 1, 'L', true);
        $pdf->SetFillColor(255, 255, 255);
        
        // Assign outbound seat to each passenger (by order: first assignment to first non-infant-on-lap, etc.)
        $assignments = $seatData['assignments'];
        $assignmentsReturn = isset($seatDataReturn['assignments']) ? $seatDataReturn['assignments'] : [];
        $assignIndex = 0;
        $assignIndexReturn = 0;
        foreach ($passengers as $idx => $p) {
            $passengers[$idx]['seat'] = '';
            $passengers[$idx]['seat_return'] = '';
            $passengerType = strtolower($p['type'] ?? '');
            // Skip seat assignment only for "Infant on Lap" (not for "Infant on Seat")
            if ($passengerType === 'infant on lap' || ($passengerType === 'infant' && stripos($p['type'] ?? '', 'seat') === false)) {
                // Skip seat assignment for infants on lap only
                continue;
            }
            // Assign outbound seat (for adults, children, and infants on seat)
            if (isset($assignments[$assignIndex])) {
                $passengers[$idx]['seat'] = $assignments[$assignIndex]['seat'];
                if (!empty($assignments[$assignIndex]['type'])) {
                    $passengers[$idx]['seat'] .= ' (' . $assignments[$assignIndex]['type'] . ')';
                }
                $assignIndex++;
            }
            // Assign return seat
            if (isset($assignmentsReturn[$assignIndexReturn])) {
                $passengers[$idx]['seat_return'] = $assignmentsReturn[$assignIndexReturn]['seat'];
                if (!empty($assignmentsReturn[$assignIndexReturn]['type'])) {
                    $passengers[$idx]['seat_return'] .= ' (' . $assignmentsReturn[$assignIndexReturn]['type'] . ')';
                }
                $assignIndexReturn++;
            }
        }
        
        // Table header - different columns for hotels/cars vs flights
        $rowH = 6; // row height to prevent overlap
        $pdf->SetFont('helvetica', 'B', 8);
        if (!empty($bookingData['flight'])) {
            // Flight table: wider columns so content doesn't overlap
            $pdf->Cell(8, $rowH, '#', 1, 0, 'C');
            $pdf->Cell(52, $rowH, 'Name', 1, 0, 'L');
            $pdf->Cell(24, $rowH, 'Type / DOB', 1, 0, 'L');
            $pdf->Cell(38, $rowH, 'Seat (Out / Ret)', 1, 0, 'C');
            $pdf->Cell(22, $rowH, 'PNR', 1, 0, 'C');
            $pdf->Cell(22, $rowH, 'E-Ticket', 1, 0, 'C');
            $pdf->Cell(18, $rowH, 'Status', 1, 1, 'C');
            
            // Table rows - single line for Type/DOB to avoid overlap; seat shows outbound / return when both
            $pdf->SetFont('helvetica', '', 8);
            foreach ($passengers as $passenger) {
                $displayType = $passenger['type'];
                if (strtolower(trim($displayType ?? '')) === 'infant') {
                    $displayType = 'Infant on Lap';
                }
                $typeDob = $displayType;
                if (!empty($passenger['dob'])) {
                    $typeDob .= ' ' . $passenger['dob'];
                }
                $seatOut = $passenger['seat'] ?? '';
                $seatRet = $passenger['seat_return'] ?? '';
                $seatDisplay = $seatOut;
                if ($seatRet !== '') {
                    $seatDisplay = $seatOut !== '' ? $seatOut . ' / ' . $seatRet : $seatRet . ' (ret)';
                }
                $displayName = trim($passenger['name'] ?? '');
                $pdf->Cell(8, $rowH, $passenger['number'], 1, 0, 'C');
                $pdf->Cell(52, $rowH, substr($displayName, 0, 32), 1, 0, 'L');
                $pdf->Cell(24, $rowH, substr($typeDob, 0, 18), 1, 0, 'L');
                $pdf->Cell(38, $rowH, substr($seatDisplay, 0, 20), 1, 0, 'C');
                $pdf->Cell(22, $rowH, $passenger['pnr'], 1, 0, 'C');
                $pdf->Cell(22, $rowH, $passenger['e_ticket'], 1, 0, 'C');
                $pdf->Cell(18, $rowH, $passenger['status'], 1, 1, 'C');
            }
        } else {
            // Hotel/Car table headers (simpler)
            $pdf->Cell(8, $rowH, '#', 1, 0, 'C');
            $pdf->Cell(78, $rowH, 'Name', 1, 0, 'L');
            $pdf->Cell(28, $rowH, 'Type', 1, 0, 'C');
            $pdf->Cell(38, $rowH, 'Confirmation', 1, 0, 'C');
            $pdf->Cell(18, $rowH, 'Status', 1, 1, 'C');
            
            // Table rows
            $pdf->SetFont('helvetica', '', 8);
            foreach ($passengers as $passenger) {
                $displayName = trim($passenger['name'] ?? '');
                $displayType = $passenger['type'];
                if (strtolower(trim($displayType ?? '')) === 'infant') {
                    $displayType = 'Infant on Lap';
                }
                $confirmationCode = strtoupper(substr(md5($bookingData['booking_item_id'] . $displayName . $passenger['number']), 0, 8));
                $pdf->Cell(8, $rowH, $passenger['number'], 1, 0, 'C');
                $pdf->Cell(78, $rowH, substr($displayName, 0, 40), 1, 0, 'L');
                $pdf->Cell(28, $rowH, $displayType, 1, 0, 'C');
                $pdf->Cell(38, $rowH, $confirmationCode, 1, 0, 'C');
                $pdf->Cell(18, $rowH, $passenger['status'], 1, 1, 'C');
            }
        }
        $pdf->Ln(2);
        
        // ADD-ONS / SERVICE DETAILS SECTION
        if (!empty($bookingData['flight'])) {
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(0, 6, 'Add-ons', 0, 1, 'L', true);
            $pdf->SetFillColor(255, 255, 255);
            
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(0, 4, 'Flight: ' . ($airlineCode ?? '') . '-' . ($flightNumber ?? ''), 0, 1);
            // Show return flight if it exists
            if ($hasReturn && $returnFlight) {
                $retAirlineCode = '';
                $retFlightNumber = '';
                if (preg_match('/^([A-Z]+)\s*[-]?\s*(\d+)/', $returnFlight['airline'], $retAirlineMatch)) {
                    $retAirlineCode = $retAirlineMatch[1];
                    $retFlightNumber = $retAirlineMatch[2];
                } else {
                    $retAirlineCode = substr(strtoupper($returnFlight['airline']), 0, 2);
                    $retFlightNumber = '6210';
                }
                $pdf->Cell(0, 4, 'Return Flight: ' . $retAirlineCode . '-' . $retFlightNumber, 0, 1);
            }
            // Add-ons: only Meals (flight inclusion) and Checked bags add-on if customer added it (not cabin/checked from flight)
            $addOnLine = 'Meals: ' . (!empty($flight['meal']) ? $flight['meal'] : 'As per fare');
            if (!empty($checkedBagAddOn['outbound']['kg']) || !empty($checkedBagAddOn['return']['kg'])) {
                $bagParts = [];
                if (!empty($checkedBagAddOn['outbound']['kg'])) {
                    $bagParts[] = '1pc checked baggage add-on (Outbound): ' . $checkedBagAddOn['outbound']['kg'] . ' kg';
                }
                if (!empty($checkedBagAddOn['return']['kg'])) {
                    $bagParts[] = '1pc checked baggage add-on (Return): ' . $checkedBagAddOn['return']['kg'] . ' kg';
                }
                if (!empty($bagParts)) {
                    $addOnLine .= ' | ' . implode(' | ', $bagParts);
                }
            }
            $pdf->Cell(0, 4, $addOnLine, 0, 1);
            $seatLine = 'Seat: ';
            $hasReturnSeats = !empty($seatDataReturn['assignments']) || ($hasReturn && $returnFlight);
            if ($hasReturnSeats) {
                if (!empty($seatData['assignments'])) {
                    $outboundParts = [];
                    foreach ($seatData['assignments'] as $a) {
                        $outboundParts[] = $a['seat'] . ($a['type'] ? ' (' . $a['type'] . ')' : '');
                    }
                    $seatLine .= 'Outbound: ' . implode('; ', $outboundParts);
                } else {
                    $seatLine .= 'Outbound: ' . (!empty($flight['seat']) ? $flight['seat'] : 'N/A (random at check-in)');
                }
                if (!empty($seatDataReturn['assignments'])) {
                    $returnParts = [];
                    foreach ($seatDataReturn['assignments'] as $a) {
                        $returnParts[] = $a['seat'] . ($a['type'] ? ' (' . $a['type'] . ')' : '');
                    }
                    $seatLine .= ' | Return: ' . implode('; ', $returnParts);
                } else {
                    $seatLine .= ' | Return: N/A (random at check-in)';
                }
            } else {
                if (!empty($seatData['assignments'])) {
                    $seatParts = [];
                    foreach ($seatData['assignments'] as $a) {
                        $seatParts[] = $a['seat'] . ($a['type'] ? ' (' . $a['type'] . ')' : '');
                    }
                    $seatLine .= implode('; ', $seatParts);
                } else {
                    $seatLine .= !empty($flight['seat']) ? $flight['seat'] : 'N/A (random at check-in)';
                }
            }
            $pdf->Cell(0, 4, $seatLine, 0, 1);
            $pdf->Ln(1);
        }
        
        // Show hotel services if hotel only (not flight+hotel, as hotel details are already shown above)
        if (!empty($bookingData['hotel']) && empty($bookingData['flight'])) {
            $hotel = $bookingData['hotel'];
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(0, 6, 'Hotel Services & Amenities', 0, 1, 'L', true);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', '', 8);
            // Terms: from hotel record (admin-set), fallback to 'Room requested'
            $hotelTerms = !empty($hotel['terms']) ? trim($hotel['terms']) : 'Room requested';
            $pdf->Cell(0, 4, 'Terms: ' . substr($hotelTerms, 0, 80), 0, 1);
            // Rooms: booked rooms from remarks (not hotel's available_rooms)
            $bookedRooms = isset($rooms) ? (int)$rooms : 1;
            // Amenities: from booked room type (ROOM_TYPE), fallback to hotel description or minimal default
            $amenitiesStr = '';
            $roomTypeName = '';
            if (preg_match('/Room Type:\s*([^|]+?)(?:\s*\||$)/', $remarks, $rtMatch)) {
                $roomTypeName = trim($rtMatch[1]);
            }
            $hotelId = !empty($hotel['hotel_id']) ? (int)$hotel['hotel_id'] : 0;
            if ($hotelId > 0 && !empty($roomTypeName)) {
                try {
                    require_once __DIR__ . '/../models/RoomType.php';
                    $roomTypeModel = new RoomType();
                    $roomTypes = $roomTypeModel->readByHotel($hotelId, true);
                    foreach ($roomTypes as $rt) {
                        if (strcasecmp(trim($rt['type_name'] ?? ''), $roomTypeName) === 0) {
                            $amenities = $rt['amenities'] ?? [];
                            if (is_string($amenities)) {
                                $decoded = json_decode($amenities, true);
                                $amenities = is_array($decoded) ? $decoded : (strpos($amenities, ',') !== false ? array_map('trim', explode(',', $amenities)) : [$amenities]);
                            }
                            $amenitiesStr = is_array($amenities) ? implode(', ', $amenities) : (string)$amenities;
                            break;
                        }
                    }
                } catch (Exception $e) {
                    error_log('PDF Hotel amenities lookup failed: ' . $e->getMessage());
                }
            }
            if (empty($amenitiesStr) && !empty($hotel['description'])) {
                $amenitiesStr = substr($hotel['description'], 0, 60);
            }
            if (empty($amenitiesStr)) {
                $amenitiesStr = 'WiFi, A/C, TV, Private Bathroom';
            }
            $pdf->Cell(0, 4, 'Rooms: ' . $bookedRooms . ' | ' . substr($amenitiesStr, 0, 90), 0, 1);
            $pdf->Ln(1);
        }
        
        if (!empty($bookingData['car']) && empty($bookingData['flight']) && empty($bookingData['hotel'])) {
            $car = $bookingData['car'];
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(0, 6, 'Car Rental Services', 0, 1, 'L', true);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', '', 8);
            $svcLine = 'PHP ' . number_format($car['price_per_day'], 2) . '/day';
            if (!empty($car['transmission'])) $svcLine .= ' | ' . $car['transmission'];
            if (!empty($car['fuel_type'])) $svcLine .= ' | ' . $car['fuel_type'];
            if (!empty($car['seating_capacity'])) $svcLine .= ' | ' . $car['seating_capacity'] . ' Seats';
            $svcLine .= ' | Unlimited Mileage, Insurance, Roadside';
            $pdf->Cell(0, 4, substr($svcLine, 0, 90), 0, 1);
            $pdf->Ln(1);
        }
        
        // PAYMENT DETAILS
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell(0, 6, 'Payment Details', 0, 1, 'L', true);
        $pdf->SetFillColor(255, 255, 255);
        
        // Calculate flight price based on checkout logic
        // Use passenger quantities from remarks (matching trip summary calculation)
        // This ensures consistency: trip summary uses $adult_qty + $child_qty + $infant_qty
        // Prioritize extracted passenger count from remarks over passenger list count
        // If total_passengers is 0, try to use count($passengers), but log a warning
        $totalPassengers = $total_passengers > 0 ? $total_passengers : (count($passengers) > 0 ? count($passengers) : 1);
        if ($total_passengers == 0 && count($passengers) > 0) {
            error_log('PDF Using passenger list count instead of extracted count - extracted: ' . $total_passengers . ', list count: ' . count($passengers));
            $totalPassengers = count($passengers);
        }
        $baseFare = !empty($bookingData['flight']['price']) ? (float)$bookingData['flight']['price'] : 0;
        $taxesFees = $baseFare * 0.12; // 12% taxes and fees per passenger (matching checkout)
        
        // Return flight should already be detected above (before flight display section)
        // Check if this is a round trip (return flight ID was found in remarks) or one-way
        // Also check if returnFlight exists and has a price (more reliable check)
        // Make sure we check returnFlight first, as it's the most reliable indicator
        $isRoundTrip = false;
        if ($returnFlight !== null && !empty($returnFlight['price'])) {
            $isRoundTrip = true;
            // Ensure returnBaseFare is set if returnFlight exists
            if ($returnBaseFare == 0) {
                $returnBaseFare = (float)$returnFlight['price'];
                $hasReturn = true;
            }
        } elseif ($hasReturn && $returnFlight && $returnBaseFare > 0) {
            $isRoundTrip = true;
        } elseif ($hasReturn) {
            // If hasReturn is true but returnFlight is null, try to reload it
            if (preg_match('/Return flight ID:\s*(\d+)/i', $remarks, $returnIdMatches)) {
                $returnFlightId = (int)$returnIdMatches[1];
                if ($returnFlightId > 0 && $returnFlight === null) {
                    try {
                        require_once __DIR__ . '/../models/Flight.php';
                        $flightModel = new Flight();
                        $returnFlight = $flightModel->readOne($returnFlightId);
                        if ($returnFlight && !empty($returnFlight['price'])) {
                            $returnBaseFare = (float)$returnFlight['price'];
                            $cabinReturn = $flightModel->getPriceForFareClass($returnFlightId, $travel_class);
                            if ($cabinReturn !== null) {
                                $returnBaseFare = (float)$cabinReturn;
                                $returnFlight['price'] = $returnBaseFare;
                            }
                            $isRoundTrip = true;
                        }
                    } catch (Exception $e) {
                        error_log('PDF Failed to reload return flight: ' . $e->getMessage());
                    }
                }
            }
        }
        
        // Get actual return base fare (use returnBaseFare if available, otherwise get from returnFlight)
        $actualReturnBaseFare = $returnBaseFare > 0 ? $returnBaseFare : ($returnFlight && !empty($returnFlight['price']) ? (float)$returnFlight['price'] : 0);
        
        // Final check: if we have a return flight ID in remarks but isRoundTrip is still false, force it
        if (!$isRoundTrip && preg_match('/Return flight ID:\s*(\d+)/i', $remarks, $finalCheck)) {
            $finalReturnFlightId = (int)$finalCheck[1];
            if ($finalReturnFlightId > 0) {
                try {
                    require_once __DIR__ . '/../models/Flight.php';
                    $flightModel = new Flight();
                    $finalReturnFlight = $flightModel->readOne($finalReturnFlightId);
                    if ($finalReturnFlight && !empty($finalReturnFlight['price'])) {
                        $returnFlight = $finalReturnFlight;
                        $returnBaseFare = (float)$finalReturnFlight['price'];
                        $cabinReturn = $flightModel->getPriceForFareClass($finalReturnFlightId, $travel_class);
                        if ($cabinReturn !== null) {
                            $returnBaseFare = (float)$cabinReturn;
                            $returnFlight['price'] = $returnBaseFare;
                        }
                        $actualReturnBaseFare = $returnBaseFare;
                        $hasReturn = true;
                        $isRoundTrip = true;
                        error_log('PDF Forced round trip detection - Return flight ID: ' . $finalReturnFlightId . ', Price: ' . $returnBaseFare);
                    }
                } catch (Exception $e) {
                    error_log('PDF Failed final return flight check: ' . $e->getMessage());
                }
            }
        }
        
        // Debug: Log return flight detection (only if still failing)
        if (!$isRoundTrip && preg_match('/Return flight ID:/i', $remarks)) {
            error_log('PDF Return flight ID found in remarks but isRoundTrip is false - hasReturn: ' . ($hasReturn ? 'true' : 'false') . ', returnFlight: ' . ($returnFlight ? 'exists' : 'null') . ', returnBaseFare: ' . $returnBaseFare);
        }
        
        // Calculate price per passenger (matching checkout calculation)
        $returnTaxesFees = $isRoundTrip ? ($actualReturnBaseFare * 0.12) : 0;
        $pricePerPassenger = $baseFare + $taxesFees;
        $returnPricePerPassenger = $isRoundTrip ? ($actualReturnBaseFare + $returnTaxesFees) : 0;
        // Infant on lap: 30% of base + 12% tax per leg (matching trip summary / checkout)
        $infantLapBaseOutbound = $baseFare * 0.30;
        $infantLapBaseReturn = $isRoundTrip ? ($actualReturnBaseFare * 0.30) : 0;
        $infantLapPriceOutbound = $infantLapBaseOutbound * 1.12;
        $infantLapPriceReturn = $isRoundTrip ? ($infantLapBaseReturn * 1.12) : 0;
        
        // Total price: use seated + infant lap when remarks have Seated count / Infant on lap (package flow)
        if ($seated_count > 0 || $infant_lap_qty > 0) {
            $totalFlightPrice = ($pricePerPassenger * $seated_count) + ($infantLapPriceOutbound * $infant_lap_qty);
            if ($isRoundTrip) {
                $totalFlightPrice += ($returnPricePerPassenger * $seated_count) + ($infantLapPriceReturn * $infant_lap_qty);
            }
        } else {
            // Fallback: one-way = outbound only, round trip = outbound + return (all passengers full fare)
            $totalFlightPrice = $isRoundTrip
                ? ($pricePerPassenger + $returnPricePerPassenger) * $totalPassengers
                : $pricePerPassenger * $totalPassengers;
        }
        
        // Add-on: seat fees (outbound + return) and checked bag add-on (from remarks)
        $seatFeesTotal = (isset($seatData['total_fees']) ? (float)$seatData['total_fees'] : 0) + (isset($seatDataReturn['total_fees']) ? (float)$seatDataReturn['total_fees'] : 0);
        $checkedBagAddOnPrice = (isset($checkedBagAddOn['outbound']['price']) ? (float)$checkedBagAddOn['outbound']['price'] : 0)
            + (isset($checkedBagAddOn['return']['price']) ? (float)$checkedBagAddOn['return']['price'] : 0);
        // PWD 20% discount (from remarks)
        $pwdDiscount = 0;
        if (preg_match('/PWD discount \(20% off base\):\s*(?:₱|PHP)?\s*([\d.,]+)/iu', $remarks, $pwdMatch)) {
            $pwdDiscount = (float)str_replace(',', '', $pwdMatch[1]);
        }
        
        // Add hotel and car prices if applicable
        $hotelPrice = 0;
        $hotelBase = 0;
        $hotelTaxes = 0;
        $carPrice = 0;
        if (!empty($bookingData['hotel'])) {
            // Parse hotel details from remarks
            // Format: "Hotel: location (check_in to check_out, X adults, Y rooms"
            $nights = 1;
            $rooms = 1;
            $checkIn = '';
            $checkOut = '';
            
            // Try package format first: "Hotel: location (check_in to check_out, X adults, Y rooms"
            // Make regex flexible to handle optional fields after "rooms" like ", Guest: ..." or ", Bed: ..."
            // Pattern: Hotel: ... (date to date, X adults, Y rooms [optional fields])
            // Updated regex - use non-greedy matching and be more flexible
            if (preg_match('/Hotel:\s*[^(]+\(([^,\s]+)\s+to\s+([^,)]+),\s*\d+\s+adults?,\s*(\d+)\s+rooms?/', $remarks, $matches)) {
                $checkIn = trim($matches[1]);
                $checkOut = trim($matches[2]);
                $rooms = (int)$matches[3];
                
                // Calculate nights from dates (matching trip summary calculation method)
                if ($checkIn && $checkOut) {
                    // Use same calculation as trip summary: strtotime difference / 86400
                    $checkInTimestamp = strtotime($checkIn);
                    $checkOutTimestamp = strtotime($checkOut);
                    if ($checkInTimestamp !== false && $checkOutTimestamp !== false) {
                        $nights = max(1, (int)(($checkOutTimestamp - $checkInTimestamp) / 86400));
                    } else {
                        // Fallback to DateTime if strtotime fails
                        try {
                            $checkInDate = new DateTime($checkIn);
                            $checkOutDate = new DateTime($checkOut);
                            $diff = $checkInDate->diff($checkOutDate);
                            $nights = max(1, (int)$diff->days);
                        } catch (Exception $e) {
                            $nights = 1;
                            error_log('PDF Hotel nights calculation error: ' . $e->getMessage() . ' | checkIn: ' . $checkIn . ' | checkOut: ' . $checkOut . ' | Matches: ' . print_r($matches, true));
                        }
                    }
                } else {
                    $nights = 1;
                    error_log('PDF Missing hotel dates - checkIn: ' . $checkIn . ' | checkOut: ' . $checkOut . ' | Regex matched: ' . (isset($matches) ? 'yes' : 'no'));
                }
            } else {
                // Try standalone hotel format: "Nights: X" and "Rooms: Y"
                if (preg_match('/Nights:\s*(\d+)/', $remarks, $matches)) {
                    $nights = (int)$matches[1];
                }
                if (preg_match('/Rooms:\s*(\d+)/', $remarks, $matches)) {
                    $rooms = (int)$matches[1];
                }
            }
            
            // Extract room type price - depends on selected room type, not hotel base price
            // Priority: 1) Room Price in remarks (from selected room type), 2) Look up by Room Type + hotel_id
            $hotelPricePerNight = 0;
            if (preg_match('/Room Price:\s*([\d.]+)/', $remarks, $roomPriceMatch)) {
                $hotelPricePerNight = (float)$roomPriceMatch[1];
            } elseif (preg_match('/Hotel:[^|]*Room Price:\s*([\d.]+)/', $remarks, $roomPriceMatch)) {
                $hotelPricePerNight = (float)$roomPriceMatch[1];
            }
            // Fallback: look up room type price from ROOM_TYPE by hotel_id and Room Type name
            if ($hotelPricePerNight == 0 && preg_match('/Room Type:\s*([^|]+?)(?:\s*\||$)/', $remarks, $roomTypeMatch)) {
                $roomTypeName = trim($roomTypeMatch[1]);
                $hotelId = !empty($bookingData['hotel']['hotel_id']) ? (int)$bookingData['hotel']['hotel_id'] : 0;
                if ($hotelId > 0 && !empty($roomTypeName)) {
                    try {
                        require_once __DIR__ . '/../models/RoomType.php';
                        $roomTypeModel = new RoomType();
                        $roomTypes = $roomTypeModel->readByHotel($hotelId, true);
                        foreach ($roomTypes as $rt) {
                            if (strcasecmp(trim($rt['type_name'] ?? ''), $roomTypeName) === 0) {
                                $hotelPricePerNight = (float)($rt['price_per_night'] ?? 0);
                                break;
                            }
                        }
                    } catch (Exception $e) {
                        error_log('PDF Room type lookup failed: ' . $e->getMessage());
                    }
                }
            }
            // Last resort: hotel base price (when no room type price available)
            if ($hotelPricePerNight == 0) {
                $hotelPricePerNight = !empty($bookingData['hotel']['price']) ? (float)$bookingData['hotel']['price'] : 0;
            }
            
            
            $hotelBase = $hotelPricePerNight * $nights * $rooms;
            $hotelTaxes = $hotelBase * 0.12; // 12% taxes and fees (matching trip summary)
            $hotelPrice = $hotelBase + $hotelTaxes;
        }
        if (!empty($bookingData['car'])) {
            // Parse car rental days from remarks
            // Format for package: "Car: location (pickup_date pickup_time to dropoff_date dropoff_time, X days)"
            // Format for standalone: "Rental Days: X"
            $rentalDays = 1;
            
            // Try standalone car format first: "Rental Days: X"
            if (preg_match('/Rental Days:\s*(\d+)/i', $remarks, $matches)) {
                $rentalDays = (int)$matches[1];
            } 
            // Try package format: "Car: ... (date time to date time, X days)"
            elseif (preg_match('/Car:\s*[^(]+\([^,]+,\s*(\d+)\s+days?/', $remarks, $matches)) {
                $rentalDays = (int)$matches[1];
            } 
            // Fallback: look for "X days" anywhere in remarks
            elseif (preg_match('/(\d+)\s+days?/', $remarks, $matches)) {
                $rentalDays = (int)$matches[1];
            }
            
            $carPricePerDay = !empty($bookingData['car']['price_per_day']) ? (float)$bookingData['car']['price_per_day'] : 0;
            $carBase = $carPricePerDay * $rentalDays;
            $carTaxes = $carBase * 0.12; // 12% taxes (matching trip summary)
            $carPrice = $carBase + $carTaxes;
        }
        
        // Total flight (match trip summary: fares + seat fees + bag - PWD)
        $flightTotalDisplay = $totalFlightPrice + $seatFeesTotal + $checkedBagAddOnPrice - $pwdDiscount;
        $totalFare = $flightTotalDisplay + $hotelPrice + $carPrice;
        
        $pdf->SetFont('helvetica', '', 8);
        
        // Show flight price breakdown
        if (!empty($bookingData['flight'])) {
            if ($isRoundTrip) {
                $pdf->Cell(0, 4, 'Outbound: Base fare PHP ' . number_format($baseFare, 2) . ' + Taxes and fees (12%) PHP ' . number_format($taxesFees, 2) . ' = PHP ' . number_format($pricePerPassenger, 2) . ' pp', 0, 1);
                $pdf->Cell(0, 4, 'Return: Base fare PHP ' . number_format($actualReturnBaseFare, 2) . ' + Taxes and fees (12%) PHP ' . number_format($returnTaxesFees, 2) . ' = PHP ' . number_format($returnPricePerPassenger, 2) . ' pp', 0, 1);
                if ($infant_lap_qty > 0) {
                    $pdf->Cell(0, 4, 'Infant on lap: Outbound PHP ' . number_format($infantLapPriceOutbound, 2) . ' + Return PHP ' . number_format($infantLapPriceReturn, 2) . ' × ' . $infant_lap_qty, 0, 1);
                }
            } else {
                $pdf->Cell(0, 4, 'Base fare PHP ' . number_format($baseFare, 2) . ' + Taxes and fees (12%) PHP ' . number_format($taxesFees, 2) . ' = PHP ' . number_format($pricePerPassenger, 2) . ' per passenger', 0, 1);
                if ($infant_lap_qty > 0) {
                    $pdf->Cell(0, 4, 'Infant on lap: PHP ' . number_format($infantLapPriceOutbound, 2) . ' × ' . $infant_lap_qty, 0, 1);
                }
            }
            $pdf->Cell(0, 4, 'Passengers: ' . $totalPassengers . ' (Seated: ' . $seated_count . ', Infant on lap: ' . $infant_lap_qty . ') | Total flight: PHP ' . number_format($flightTotalDisplay, 2), 0, 1);
            if ($seatFeesTotal > 0) {
                $seatFeesOut = isset($seatData['total_fees']) ? (float)$seatData['total_fees'] : 0;
                $seatFeesRet = isset($seatDataReturn['total_fees']) ? (float)$seatDataReturn['total_fees'] : 0;
                if ($seatFeesOut > 0 && $seatFeesRet > 0) {
                    $pdf->Cell(0, 4, 'Seat fees (outbound): PHP ' . number_format($seatFeesOut, 2) . ' | Seat fees (return): PHP ' . number_format($seatFeesRet, 2), 0, 1);
                } else {
                    $pdf->Cell(0, 4, 'Seat fees: PHP ' . number_format($seatFeesTotal, 2), 0, 1);
                }
            }
            if ($checkedBagAddOnPrice > 0) {
                $pdf->Cell(0, 4, '1pc checked baggage add-on: PHP ' . number_format($checkedBagAddOnPrice, 2), 0, 1);
            }
            if ($pwdDiscount > 0) {
                $pdf->Cell(0, 4, 'PWD discount (20% off base): PHP -' . number_format($pwdDiscount, 2), 0, 1);
            }
        }
        
        // Show hotel price if applicable (with base + tax breakdown)
        if ($hotelPrice > 0 && !empty($bookingData['hotel'])) {
            $displayHotelPricePerNight = $hotelPricePerNight;
            if ($displayHotelPricePerNight == 0) {
                $displayHotelPricePerNight = !empty($bookingData['hotel']['price']) ? (float)$bookingData['hotel']['price'] : 0;
            }
            $pdf->Cell(0, 4, 'Hotel: Base PHP ' . number_format($hotelBase, 2) . ' + Taxes and fees (12%) PHP ' . number_format($hotelTaxes, 2) . ' = PHP ' . number_format($hotelPrice, 2), 0, 1);
        }
        
        // Show car price if applicable (with breakdown)
        $isStandaloneCar = !empty($bookingData['car']) && empty($bookingData['flight']) && empty($bookingData['hotel']);
        $standaloneCarTotal = 0;
        
        if ($carPrice > 0 && !empty($bookingData['car'])) {
            $carPricePerDay = !empty($bookingData['car']['price_per_day']) ? (float)$bookingData['car']['price_per_day'] : 0;
            
            // Use the same rentalDays that was used to calculate $carPrice earlier
            // Recalculate to show breakdown (matching trip summary format)
            $rentalDays = 1;
            // Try standalone car format first: "Rental Days: X"
            if (preg_match('/Rental Days:\s*(\d+)/i', $remarks, $matches)) {
                $rentalDays = (int)$matches[1];
            } 
            // Try package format: "Car: ... (date time to date time, X days)"
            elseif (preg_match('/Car:\s*[^(]+\([^,]+,\s*(\d+)\s+days?/', $remarks, $matches)) {
                $rentalDays = (int)$matches[1];
            } 
            // Fallback: look for "X days" anywhere in remarks
            elseif (preg_match('/(\d+)\s+days?/', $remarks, $matches)) {
                $rentalDays = (int)$matches[1];
            }
            
            // Recalculate to ensure consistency (should match the $carPrice calculation above)
            $carBase = $carPricePerDay * $rentalDays;
            $carTaxes = $carBase * 0.12;
            $carPriceDisplay = $carBase + $carTaxes; // This should match $carPrice
            
            if ($isStandaloneCar) {
                $pdf->Cell(0, 4, 'Rental: PHP ' . number_format($carBase, 2) . ' + Taxes PHP ' . number_format($carTaxes, 2) . ' = PHP ' . number_format($carBase + $carTaxes, 2), 0, 1);
                $standaloneCarTotal = $carBase + $carTaxes;
            } else {
                $pdf->Cell(0, 4, 'Car: Base PHP ' . number_format($carBase, 2) . ' + Taxes PHP ' . number_format($carTaxes, 2) . ' = PHP ' . number_format($carPriceDisplay, 2), 0, 1);
            }
        }
        
        $pdf->SetFont('helvetica', 'B', 9);
        if ($isStandaloneCar) {
            $pdf->Cell(0, 5, 'Total: PHP ' . number_format($standaloneCarTotal, 2), 0, 1);
        } else {
            $pdf->Cell(0, 5, 'Total Fare: PHP ' . number_format($totalFare, 2), 0, 1);
        }
        $pdf->Ln(1);
        
        // INCLUSIONS / TERMS SECTION (cabin and checked bags from admin flight data only, not add-ons)
        if (!empty($bookingData['flight'])) {
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(0, 6, 'Flight Inclusions', 0, 1, 'L', true);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', '', 8);
            $flightCodes = $airlineCode . '-' . $flightNumber;
            if ($hasReturn && !empty($retAirlineCode) && !empty($retFlightNumber)) {
                $flightCodes .= ', ' . $retAirlineCode . '-' . $retFlightNumber;
            }
            $cabinIncl = isset($flight['cabin_baggage_kg']) && (int)$flight['cabin_baggage_kg'] > 0
                ? (int)$flight['cabin_baggage_kg'] : 7;
            $checkedIncl = isset($flight['checked_baggage_kg']) ? (int)$flight['checked_baggage_kg'] : 0;
            $handCarryText = '1pc hand-carry bag: Max. weight of ' . $cabinIncl . ' kg';
            $checkedText = $checkedIncl > 0
                ? '1pc checked baggage: Max. weight of ' . $checkedIncl . ' kg'
                : '1pc checked baggage: Not included';
            $inclusionsLine = $handCarryText . ' | ' . $checkedText . ' | ' . $flightCodes;
            $pdf->Cell(0, 4, $inclusionsLine, 0, 1);
            $pdf->Ln(1);
        } elseif (!empty($bookingData['hotel'])) {
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(0, 6, 'Hotel Inclusions', 0, 1, 'L', true);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(0, 4, 'WiFi, A/C, TV, Bathroom | 24h Front Desk | Free cancel 24h before check-in', 0, 1);
            $pdf->Ln(1);
        } elseif (!empty($bookingData['car'])) {
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(0, 6, 'Rental Terms & Inclusions', 0, 1, 'L', true);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->SetFont('helvetica', '', 8);
            $pdf->Cell(0, 4, 'Unlimited Mileage, Insurance, Roadside | License required, Age 21+ | Full to Full fuel | Free cancel 24h', 0, 1);
            $pdf->Ln(1);
        }
        
        // IMPORTANT INFORMATION
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(240, 240, 240);
        $pdf->Cell(0, 6, 'Important Information', 0, 1, 'L', true);
        $pdf->SetFillColor(255, 255, 255);
        
        $pdf->SetFont('helvetica', '', 7);
        if (!empty($bookingData['flight'])) {
            $importantInfo = [
                'All passengers, including children and infants, must present a valid government-issued ID at airport check-in.',
                'Passengers are advised to arrive at the airport at least 3 hours before domestic flights and 4 hours before international flights.',
                'Online and airport check-in times may vary depending on airline and airport regulations.',
                'Seat assignments are subject to availability and may change due to aircraft or operational requirements.',
                'Flight schedules, aircraft types, and seat configurations are subject to change without prior notice due to operational, weather, or safety reasons.',
                'Baggage allowance, seat selection, meals, and other add-ons are subject to airline fare rules and policies.',
                'The airline\'s Conditions of Carriage and Contract of Carriage apply to all passengers and are incorporated by reference.',
                'Passengers are responsible for ensuring compliance with immigration, health, and travel requirements of their destination.'
            ];
        } elseif (!empty($bookingData['hotel'])) {
            $importantInfo = [
                'Please present a valid government-issued photo ID at hotel check-in. The name on the ID must match the booking name.',
                'Check-in time is 15:00 to 22:00 hours; check-out time is 11:00 hours. Early check-in or late check-out may be subject to additional charges.',
                'All hotel policies and terms are subject to the hotel\'s terms and conditions, which are incorporated by reference.',
                'Please inform the hotel in advance if you require any special accommodations or have specific requests.',
                'Guests are responsible for any damages to hotel property during their stay.'
            ];
        } elseif (!empty($bookingData['car'])) {
            $importantInfo = [
                'Please present a valid driver\'s license (International or Local) and credit card at the rental office for verification.',
                'The primary driver must be at least 21 years old with a valid license for at least 1 year.',
                'Inspect the vehicle thoroughly before leaving the rental office and report any existing damage immediately.',
                'Fuel policy is Full to Full - return the vehicle with the same fuel level as at pickup to avoid refueling charges.',
                'Additional drivers may be added for an extra fee. All drivers must be present at pickup with valid licenses.',
                'The rental vehicle must be returned to the same pickup location unless otherwise arranged.',
                'Any traffic violations or damages during the rental period are the renter\'s responsibility.'
            ];
        } else {
            $importantInfo = [
                'Please present valid identification when using this booking.',
                'Contact the booking provider for any questions or changes to your reservation.',
                'All terms and conditions are subject to the provider\'s policies.'
            ];
        }
        
        foreach ($importantInfo as $info) {
            $pdf->MultiCell(0, 3.5, $info, 0, 'L');
            $pdf->Ln(0.5);
        }
        $pdf->Ln(2);
        
        // FOOTER (flows directly after content to remove empty space)
        $pdf->SetFont('helvetica', 'I', 6);
        if (!empty($bookingData['flight'])) {
            $pdf->Cell(0, 3, 'Check figures/timings; may change. Infants: valid birth certificate required.', 0, 1, 'C');
        } elseif (!empty($bookingData['hotel'])) {
            $pdf->Cell(0, 3, 'Verify check-in/check-out with hotel. Rates subject to change.', 0, 1, 'C');
        } elseif (!empty($bookingData['car'])) {
            $pdf->Cell(0, 3, 'Verify rental terms and availability with rental office before pickup.', 0, 1, 'C');
        } else {
            $pdf->Cell(0, 3, 'Verify all booking details with the service provider before travel.', 0, 1, 'C');
        }
        
        $pdf->SetFont('helvetica', 'B', 7);
        $pdf->Cell(0, 4, $agencyName, 0, 1, 'L');
        $pdf->SetFont('helvetica', '', 6);
        $pdf->Cell(0, 2.5, $agencyAddress . ', ' . $agencyCity . ', ' . $agencyState . ' | ' . $agencyPhone . ' | ' . $agencyEmail, 0, 1, 'L');
        
        // Output PDF as string
        $output = $pdf->Output('', 'S');
        if ($hasLogo && $logoPath && strpos($logoPath, 'bcreserva_logo_') !== false && file_exists($logoPath)) {
            @unlink($logoPath);
        }
        return $output;
    }
    
    /**
     * Convert HTML to PDF using DomPDF
     * @param string $html HTML content
     * @return string PDF binary content
     */
    private static function convertHTMLToPDF($html) {
        try {
            // Configure DomPDF to enable base64 images (for QR codes)
            $options = new \Dompdf\Options();
            $options->set('isRemoteEnabled', true);
            $options->set('isHtml5ParserEnabled', true);
            
            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            return $dompdf->output();
        } catch (Exception $e) {
            error_log('PDF generation error: ' . $e->getMessage());
            // Fallback to HTML if PDF generation fails
            return $html;
        }
    }
    
    /**
     * Return the filesystem path to the system logo (same logo as in site header).
     * Checks assets/images/red_logo.png, then logo.png, then assets/logo.png.
     * @return string|null Absolute path or null if not found
     */
    private static function getSystemLogoPath() {
        $candidates = [
            __DIR__ . '/../assets/images/red_logo.png',
            __DIR__ . '/../assets/images/logo.png',
            __DIR__ . '/../assets/logo.png',
        ];
        foreach ($candidates as $path) {
            $resolved = realpath($path);
            if ($resolved && is_readable($resolved)) {
                return $resolved;
            }
        }
        return null;
    }

    /** @return bool True when logo is already brand-colored (e.g. red_logo.png). */
    private static function isPreColoredBrandLogo($logoPath) {
        return $logoPath && stripos(basename((string) $logoPath), 'red_logo') !== false;
    }

    /**
     * Flatten a PNG (with alpha) onto the brand maroon background as JPEG for TCPDF.
     * TCPDF cannot embed alpha PNGs unless GD/Imagick is available at render time.
     *
     * @param string $logoPath Absolute path to source PNG
     * @return string|null Path to temp JPEG or null on failure
     */
    private static function flattenLogoToJpegForTcpdf($logoPath) {
        if (!extension_loaded('gd') || !$logoPath || !is_readable($logoPath)) {
            return null;
        }
        $img = @imagecreatefrompng($logoPath);
        if (!$img) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $flat = imagecreatetruecolor($w, $h);
        if (!$flat) {
            imagedestroy($img);
            return null;
        }
        $bg = imagecolorallocate($flat, self::BRAND_MAROON_R, self::BRAND_MAROON_G, self::BRAND_MAROON_B);
        imagefill($flat, 0, 0, $bg);
        imagealphablending($img, true);
        imagesavealpha($img, true);
        imagecopy($flat, $img, 0, 0, 0, 0, $w, $h);
        imagedestroy($img);
        $tmp = tempnam(sys_get_temp_dir(), 'bcreserva_logo_') . '.jpg';
        imagejpeg($flat, $tmp, 90);
        imagedestroy($flat);
        return is_file($tmp) ? $tmp : null;
    }

    /**
     * Build a temporary PNG of the logo recoloured to brand maroon; preserves alpha.
     * @param string $logoPath Absolute path to source PNG
     * @return string|null Path to temp PNG or null on failure
     */
    private static function buildMaroonLogoCopy($logoPath) {
        if (!extension_loaded('gd') || !$logoPath || !is_readable($logoPath)) {
            return null;
        }
        $src = @imagecreatefrompng($logoPath);
        if (!$src) {
            return null;
        }
        if (function_exists('imagepalettetotruecolor') && !imageistruecolor($src)) {
            imagepalettetotruecolor($src);
        }
        imagesavealpha($src, true);
        imagealphablending($src, false);

        $w = imagesx($src);
        $h = imagesy($src);
        $dst = imagecreatetruecolor($w, $h);
        if (!$dst) {
            imagedestroy($src);
            return null;
        }
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $clear = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefill($dst, 0, 0, $clear);
        imagealphablending($dst, true);

        $alphaCache = [];
        $written = 0;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgba = imagecolorat($src, $x, $y);
                $alpha = ($rgba >> 24) & 0xFF;
                if ($alpha >= 127) {
                    continue;
                }
                if (!isset($alphaCache[$alpha])) {
                    $alphaCache[$alpha] = imagecolorallocatealpha(
                        $dst,
                        self::BRAND_MAROON_R,
                        self::BRAND_MAROON_G,
                        self::BRAND_MAROON_B,
                        $alpha
                    );
                }
                imagesetpixel($dst, $x, $y, $alphaCache[$alpha]);
                $written++;
            }
        }
        imagedestroy($src);

        if ($written === 0) {
            imagedestroy($dst);
            return null;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'bcreserva_logo_maroon_') . '.png';
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagepng($dst, $tmp);
        imagedestroy($dst);
        return $tmp;
    }

    /**
     * Return a path to the logo for TCPDF (maroon tint when GD available).
     * Falls back to system PNG with Imagick, or flattened JPEG via GD legacy path.
     * @return string|null File path or null if logo unavailable or not usable by TCPDF
     */
    private static function getLogoPathForTcpdf() {
        $logoPath = self::getSystemLogoPath();
        if (!$logoPath) {
            return null;
        }

        if (extension_loaded('gd')) {
            $sourceForFlatten = $logoPath;
            if (!self::isPreColoredBrandLogo($logoPath)) {
                $tinted = self::buildMaroonLogoCopy($logoPath);
                if ($tinted !== null) {
                    $sourceForFlatten = $tinted;
                }
            }
            $flat = self::flattenLogoToJpegForTcpdf($sourceForFlatten);
            if ($sourceForFlatten !== $logoPath && is_file($sourceForFlatten)) {
                @unlink($sourceForFlatten);
            }
            if ($flat !== null) {
                return $flat;
            }
        }

        // No GD: skip logo so TCPDF does not fatal on alpha PNG
        return null;
    }

    /**
     * Generate QR code image as base64 data URI
     * @param string $qrCode QR code data to encode
     * @return string Base64 data URI or empty string on failure
     */
    private static function generateQRCodeImage($qrCode) {
        try {
            // Use QR Server API to generate QR code image
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($qrCode) . '&format=png';
            
            // Fetch QR code image with timeout
            $context = stream_context_create([
                'http' => [
                    'timeout' => 10,
                    'user_agent' => 'BC-RESERVA/1.0',
                    'ignore_errors' => true
                ]
            ]);
            
            $qrImage = @file_get_contents($qrUrl, false, $context);
            
            if ($qrImage !== false && strlen($qrImage) > 0) {
                // Convert to base64 data URI
                $base64 = base64_encode($qrImage);
                return 'data:image/png;base64,' . $base64;
            } else {
                error_log('Failed to fetch QR code image from API: ' . $qrUrl);
                return '';
            }
        } catch (Exception $e) {
            error_log('QR code generation error: ' . $e->getMessage());
            return '';
        }
    }
    
    /**
     * Generate HTML content for the ticket
     * @param array $bookingData Full booking data with related entities
     * @param array $studentData Student information
     * @param string $qrCode QR code string to encode
     * @return string HTML content
     */
    private static function generateHTML($bookingData, $studentData, $qrCode) {
        $logoDataUri = '';
        $logoPath = self::getSystemLogoPath();
        if ($logoPath) {
            $tintedLogo = (!self::isPreColoredBrandLogo($logoPath) && extension_loaded('gd'))
                ? self::buildMaroonLogoCopy($logoPath)
                : null;
            if ($tintedLogo) {
                $logoDataUri = 'data:image/png;base64,' . base64_encode(file_get_contents($tintedLogo));
                @unlink($tintedLogo);
            } else {
                $logoDataUri = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
            }
        }
        $logoImg = $logoDataUri ? '<img src="' . $logoDataUri . '" alt="BC-RESERVA" class="header-logo" />' : '';
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>E-Ticket - Booking #' . $bookingData['booking_item_id'] . '</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .header { background: linear-gradient(135deg, #800000 0%, #4a0f0f 100%); color: white; padding: 16px 20px; margin: -20px -20px 30px -20px; display: flex; align-items: center; gap: 12px; }
        .header-logo { height: 48px; width: auto; display: block; }
        .header-text { margin: 0; }
        .header h1 { color: white; margin: 0; font-size: 22px; }
        .header p { margin: 2px 0 0 0; font-size: 11px; opacity: 0.95; }
        .section { margin-bottom: 20px; }
        .section h2 { color: #333; border-bottom: 2px solid #800000; padding-bottom: 5px; }
        .info-row { margin: 10px 0; }
        .info-label { font-weight: bold; display: inline-block; width: 150px; }
        .qr-code { text-align: center; margin: 30px 0; }
        .qr-code img { max-width: 200px; height: auto; margin: 10px 0; display: block; margin-left: auto; margin-right: auto; }
        .footer { text-align: center; margin-top: 30px; font-style: italic; color: #666; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">' . $logoImg . '
        <div class="header-text">
            <h1>BC-RESERVA E-TICKET</h1>
            <p>Academic Simulation System</p>
        </div>
    </div>
    
    <div class="section">
        <h2>Booking Information</h2>
        <div class="info-row"><span class="info-label">Booking ID:</span> #' . $bookingData['booking_item_id'] . '</div>
        <div class="info-row"><span class="info-label">Booking Type:</span> ' . strtoupper($bookingData['booking_type']) . '</div>
        <div class="info-row"><span class="info-label">Booking Date:</span> ' . date('F d, Y H:i', strtotime($bookingData['booking_date'])) . '</div>
        <div class="info-row"><span class="info-label">Status:</span> ' . ucfirst($bookingData['status']) . '</div>
    </div>
    
    <div class="section">
        <h2>Passenger Information</h2>
        <div class="info-row"><span class="info-label">Name:</span> ' . htmlspecialchars($studentData['name']) . '</div>
        <div class="info-row"><span class="info-label">Email:</span> ' . htmlspecialchars($studentData['email']) . '</div>
    </div>
    
    <div class="section">
        <h2>Service Details</h2>';
        
        if (!empty($bookingData['flight'])) {
            $html .= '<div class="info-row"><span class="info-label">Airline:</span> ' . htmlspecialchars($bookingData['flight']['airline']) . '</div>';
            $html .= '<div class="info-row"><span class="info-label">Route:</span> ' . htmlspecialchars($bookingData['flight']['origin']) . ' → ' . htmlspecialchars($bookingData['flight']['destination']) . '</div>';
            $html .= '<div class="info-row"><span class="info-label">Departure:</span> ' . date('F d, Y H:i', strtotime($bookingData['flight']['departure_date'])) . '</div>';
        }
        
        if (!empty($bookingData['hotel'])) {
            $html .= '<div class="info-row"><span class="info-label">Hotel:</span> ' . htmlspecialchars($bookingData['hotel']['hotel_name']) . '</div>';
            $html .= '<div class="info-row"><span class="info-label">Location:</span> ' . htmlspecialchars($bookingData['hotel']['location']) . '</div>';
        }
        
        if (!empty($bookingData['car'])) {
            $car = $bookingData['car'];
            $carLabel = trim(($car['brand'] ?? '') . ' ' . ($car['model'] ?? '')) ?: ($car['model'] ?? '—');
            $html .= '<div class="info-row"><span class="info-label">Car:</span> ' . htmlspecialchars($carLabel) . '</div>';
            $html .= '<div class="info-row"><span class="info-label">Type:</span> ' . htmlspecialchars($car['type'] ?? '—');
            if (!empty($car['transmission'])) $html .= ' | ' . htmlspecialchars($car['transmission']);
            if (!empty($car['fuel_type'])) $html .= ' | ' . htmlspecialchars($car['fuel_type']);
            if (!empty($car['seating_capacity'])) $html .= ' | ' . htmlspecialchars($car['seating_capacity']) . ' Seats';
            $html .= '</div>';
        }
        
        $html .= '</div>
    
    <div class="qr-code">
        <h3>Ticket QR Code</h3>';
        
        // Generate QR code image
        $qrImageData = self::generateQRCodeImage($qrCode);
        if (!empty($qrImageData)) {
            $html .= '<img src="' . htmlspecialchars($qrImageData) . '" alt="QR Code: ' . htmlspecialchars($qrCode) . '" />';
        } else {
            // Fallback to text if image generation fails
            $html .= '<p><strong>' . htmlspecialchars($qrCode) . '</strong></p>';
            $html .= '<p style="font-size: 10px; color: #666;">QR code image could not be generated</p>';
        }
        
        $html .= '<p style="font-size: 10px; color: #666; margin-top: 10px;">Booking Reference: ' . htmlspecialchars(!empty($bookingData['booking_reference']) ? $bookingData['booking_reference'] : $qrCode) . '</p>
    </div>
    
    <div class="footer">
        <p>This is an academic simulation ticket. No real services are provided.</p>
        <p>Generated on: ' . date('F d, Y H:i') . '</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Generate QR code data string for ticket
     * Format: BOOKING_ID|STUDENT_ID|TIMESTAMP
     * @param int $booking_id Booking ID
     * @param int $student_id Student ID
     * @return string QR code data
     */
    public static function generateQrCodeData($booking_id, $student_id) {
        return $booking_id . '|' . $student_id . '|' . time();
    }
}

