<?php
/**
 * View Booking Details
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Displays detailed booking information in trip summary style.
 */

require_once __DIR__ . '/auth_middleware.php';

$student = requireStudentAccess();
$student_id = $student['user_id'];
$pageTitle = 'Booking Details';

require_once __DIR__ . '/../includes/grade_helpers.php';
require_once __DIR__ . '/../includes/format_helpers.php';
require_once __DIR__ . '/../models/BookingItem.php';
require_once __DIR__ . '/../models/Flight.php';

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if (!$booking_id) {
    header('Location: bookings.php?error=Invalid booking ID');
    exit();
}

$bookingModel = new BookingItem();
$flightModel = new Flight();

$booking = $bookingModel->getBookingDetailsForDisplay($booking_id, $student_id);

if (!$booking) {
    header('Location: bookings.php?error=Booking not found or access denied');
    exit();
}

$flight = $booking['flight'] ?? null;
$hotel = $booking['hotel'] ?? null;
$car = $booking['car'] ?? null;

// Helper functions
function calculateDuration($departure_date, $arrival_date) {
    if (!$arrival_date) return ['hours' => 1, 'minutes' => 0];
    $departure = new DateTime($departure_date);
    $arrival = new DateTime($arrival_date);
    $diff = $departure->diff($arrival);
    return ['hours' => $diff->h + ($diff->days * 24), 'minutes' => $diff->i];
}

function extractAirportCode($location) {
    if (preg_match('/\(([A-Z]{3})\)/', $location, $matches)) return $matches[1];
    $words = explode(' ', $location);
    return count($words) >= 2 ? strtoupper(substr($words[0], 0, 2) . substr($words[1], 0, 1)) : strtoupper(substr($location, 0, 3));
}

function extractCityName($location) {
    return preg_replace('/\s*\([^)]+\)\s*/', '', $location);
}

function formatTicketDate($date) {
    return [
        'day_name' => strtoupper(date('l', strtotime($date))),
        'date' => strtoupper(date('F d', strtotime($date))),
        'time' => date('H:i', strtotime($date)),
        'date_short' => date('M d, Y', strtotime($date))
    ];
}

// Remove PHP Warning/Notice lines and clean Notification garbage from remarks for display
function sanitizeRemarksForDisplay($text) {
    if (empty($text)) return '';
    $s = trim(strip_tags($text));
    $s = preg_replace('/\s*Warning:\s*[^\n]+/i', '', $s);
    $s = preg_replace('/\s*Notice:\s*[^\n]+/i', '', $s);
    $s = preg_replace('/,\s*Notification:\s*\n*\s*\)/', ')', $s);
    $s = preg_replace('/\n\s*\n+/', "\n", $s);
    $s = preg_replace('/\s{2,}/', ' ', $s);
    return trim($s);
}

// Treat structured passenger field as empty when it contains label text or placeholders (so "—" displays)
function isEmptyStructuredValue($v) {
    $v = trim((string)$v);
    if ($v === '') return true;
    if (preg_match('/^Passenger\s+\d+/i', $v)) return true;
    if (preg_match('/^\|+\s*$/', $v)) return true;
    if (preg_match('/(?:Passenger\s+\d+\s+)?(?:Title|First\s+Name|Middle\s+Name|Last\s+Name|Nationality)\s*:/i', $v)) return true;
    if (preg_match('/^Passenge[r]?\s*$/i', $v)) return true;
    return false;
}

// Parse remarks to extract passenger/contact info (format: Contact: ... | Passengers: ...; ... | Class: ...)
function parseBookingRemarks($remarks) {
    $data = [
        'contact' => [],
        'passengers' => [],
        'class' => 'Economy',
        'raw' => '',
        'round_trip' => false,
        'outbound_booking_id' => null,
        'return_flight_id' => null
    ];
    
    if (empty($remarks)) return $data;
    
    $clean = sanitizeRemarksForDisplay($remarks);
    $data['raw'] = $clean;
    
    if (preg_match('/Return\s+flight\s+-\s+Round\s+trip/i', $clean)) $data['round_trip'] = true;
    if (preg_match('/Outbound\s+booking\s+ID:\s*(\d+)/i', $clean, $m)) $data['outbound_booking_id'] = (int)$m[1];
    if (preg_match('/Return\s+flight\s+ID:\s*(\d+)/i', $clean, $m)) {
        $data['return_flight_id'] = (int)$m[1];
        if (empty($data['round_trip'])) $data['round_trip'] = true;
    }
    
    if (preg_match('/Contact:\s*([^|]+?)\s*\(([^,]+),\s*([^,]+),\s*([^,]+)(?:,\s*Notification:\s*[^)]*)?\)/is', $clean, $matches)) {
        $data['contact'] = [
            'name' => trim($matches[1]),
            'email' => trim($matches[2]),
            'phone' => trim($matches[3]),
            'country' => trim($matches[4]),
            'notification' => ''
        ];
    } elseif (preg_match('/Contact:\s*([^(]+)\s*\(([^,]+),\s*([^)]+)\)/i', $clean, $matches)) {
        $data['contact'] = [
            'name' => trim($matches[1]),
            'email' => trim($matches[2]),
            'phone' => preg_replace('/\s+/', '', trim($matches[3])),
            'country' => '',
            'notification' => ''
        ];
    } elseif (preg_match('/Contact:\s*([^,|]+),\s*([^|]+?)(?=\s*\||$)/', $clean, $matches)) {
        // Car-only format: "Contact: email, +63 phone | " (no parentheses)
        $data['contact'] = [
            'name' => '',
            'email' => trim($matches[1]),
            'phone' => preg_replace('/\s+/', '', trim($matches[2])),
            'country' => '',
            'notification' => ''
        ];
    }
    // Structured contact (so details show when remarks use Contact First Name | Contact Last Name | ...)
    if (preg_match('/Contact First Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) $data['contact_first_name'] = trim($m[1]);
    if (preg_match('/Contact Last Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) $data['contact_last_name'] = trim($m[1]);
    if (preg_match('/Contact Email:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) $data['contact_email'] = trim($m[1]);
    if (preg_match('/Contact Phone:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) $data['contact_phone'] = trim($m[1]);
    if (preg_match('/Contact Country:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) $data['contact_country'] = trim($m[1]);
    
    // Extract Passengers section - capture until Passenger Count/Class/Travel Class/Seat (package uses " | Passenger Count:" then " | Travel Class:")
    if (preg_match('/Passengers:\s*(.+?)(?=\s*\|\s*(?:Passenger Count|Class|Travel Class|Seat)\s*:|$)/is', $clean, $matches)) {
        $passengersStr = trim($matches[1]);
        // Split by semicolon, but be careful with semicolons inside parentheses (like passport expiry)
        $parts = [];
        $currentPart = '';
        $parenDepth = 0;
        for ($i = 0; $i < strlen($passengersStr); $i++) {
            $char = $passengersStr[$i];
            if ($char === '(') {
                $parenDepth++;
                $currentPart .= $char;
            } elseif ($char === ')') {
                $parenDepth--;
                $currentPart .= $char;
            } elseif ($char === ';' && $parenDepth === 0) {
                $parts[] = trim($currentPart);
                $currentPart = '';
            } else {
                $currentPart .= $char;
            }
        }
        if (!empty(trim($currentPart))) {
            $parts[] = trim($currentPart);
        }
        
        foreach ($parts as $part) {
            if (empty($part)) continue;
            $passenger = ['raw' => $part];
            // If part contains " | " and "(", take the segment after last " | " (actual "Name (Type, ...)")
            $toParse = $part;
            if (strpos($part, ' | ') !== false && strpos($part, '(') !== false) {
                $lastPipe = strrpos($part, ' | ');
                $toParse = trim(substr($part, $lastPipe + 3));
            }
            // Match: Title? Name (Type, DOB: ..., Nationality: ..., Passport: ...)
            if (preg_match('/^(Mr|Mrs|Ms|Miss|Dr)?\s*(.+?)\s*\(([^)]*)\)/i', $toParse, $pMatch)) {
                $passenger['title'] = trim($pMatch[1] ?? '');
                $passenger['name'] = trim($pMatch[2]);
                $details = $pMatch[3];
                if (preg_match('/^(Adult|Child|Infant)/i', $details, $m)) $passenger['type'] = $m[1];
                if (preg_match('/DOB:\s*([^,)]+)/i', $details, $m)) $passenger['dob'] = trim($m[1]);
                if (preg_match('/Nationality:\s*([^,)]+)/i', $details, $m)) $passenger['nationality'] = trim($m[1]);
                elseif (preg_match('/,\s*DOB:\s*[^,]+\s*,\s*([^,)]+)/i', $details, $m)) {
                    $val = trim($m[1]);
                    if ($val !== '' && !preg_match('/^(Passport|DOB):/i', $val)) $passenger['nationality'] = $val;
                }
                if (preg_match('/Passport:\s*([^(\s]+)/i', $details, $m)) $passenger['passport'] = trim($m[1]);
            }
            $data['passengers'][] = $passenger;
        }
    }

    // Structured passenger fields (Passenger N Title / First Name / Middle Name / Last Name / Nationality) – use for display so middle name matches what was filled
    $data['passenger_structured'] = [];
    if (preg_match_all('/Passenger\s+(\d+)\s+Title:\s*([^|]+?)(?:\s*\||$)/', $clean, $mTitle, PREG_SET_ORDER)) {
        foreach ($mTitle as $m) {
            $n = (int)$m[1];
            if (!isset($data['passenger_structured'][$n])) $data['passenger_structured'][$n] = ['title' => '', 'first' => '', 'middle' => '', 'last' => '', 'nationality' => ''];
            $val = trim($m[2]);
            $data['passenger_structured'][$n]['title'] = isEmptyStructuredValue($val) ? '' : $val;
        }
    }
    if (preg_match_all('/Passenger\s+(\d+)\s+First\s+Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $mFirst, PREG_SET_ORDER)) {
        foreach ($mFirst as $m) {
            $n = (int)$m[1];
            if (!isset($data['passenger_structured'][$n])) $data['passenger_structured'][$n] = ['title' => '', 'first' => '', 'middle' => '', 'last' => '', 'nationality' => ''];
            $val = trim($m[2]);
            $data['passenger_structured'][$n]['first'] = isEmptyStructuredValue($val) ? '' : $val;
        }
    }
    if (preg_match_all('/Passenger\s+(\d+)\s+Middle\s+Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $mMid, PREG_SET_ORDER)) {
        foreach ($mMid as $m) {
            $n = (int)$m[1];
            if (!isset($data['passenger_structured'][$n])) $data['passenger_structured'][$n] = ['title' => '', 'first' => '', 'middle' => '', 'last' => '', 'nationality' => ''];
            $val = trim($m[2]);
            $data['passenger_structured'][$n]['middle'] = isEmptyStructuredValue($val) ? '' : $val;
        }
    }
    if (preg_match_all('/Passenger\s+(\d+)\s+Last\s+Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $mLast, PREG_SET_ORDER)) {
        foreach ($mLast as $m) {
            $n = (int)$m[1];
            if (!isset($data['passenger_structured'][$n])) $data['passenger_structured'][$n] = ['title' => '', 'first' => '', 'middle' => '', 'last' => '', 'nationality' => ''];
            $val = trim($m[2]);
            $data['passenger_structured'][$n]['last'] = isEmptyStructuredValue($val) ? '' : $val;
        }
    }
    if (preg_match_all('/Passenger\s+(\d+)\s+Nationality:\s*([^|]+?)(?:\s*\||$)/', $clean, $mNat, PREG_SET_ORDER)) {
        foreach ($mNat as $m) {
            $n = (int)$m[1];
            if (!isset($data['passenger_structured'][$n])) $data['passenger_structured'][$n] = ['title' => '', 'first' => '', 'middle' => '', 'last' => '', 'nationality' => ''];
            $val = trim($m[2]);
            $data['passenger_structured'][$n]['nationality'] = isEmptyStructuredValue($val) ? '' : $val;
        }
    }
    
    if (preg_match('/Class:\s*(\S+)/i', $clean, $m)) $data['class'] = trim($m[1]);
    if (preg_match('/Travel Class:\s*(\S+)/i', $clean, $m)) $data['class'] = trim($m[1]);
    
    // Seat assignments outbound (format: "Seat assignments: 1A (Premium) PHP 560.00; 2B (Standard plus) PHP 392.00")
    if (preg_match('/Seat assignments:\s*([^|]+?)(?:\s*\||$)/i', $clean, $m)) {
        $data['seat_assignments'] = trim($m[1]);
    } else {
        $data['seat_assignments'] = '';
    }
    // Seat assignments return (format: "Seat assignments (return): 3C (Economy); 4D (Economy)")
    if (preg_match('/Seat assignments \(return\):\s*([^|]+?)(?:\s*\||$)/i', $clean, $m)) {
        $data['seat_assignments_return'] = trim($m[1]);
    } else {
        $data['seat_assignments_return'] = '';
    }

    // Hotel details (for hotel+flight and package)
    // Exclude | from name captures — flight+hotel uses "Name: X | Hotel Guest Last Name:"; empty last name + allowed | would otherwise swallow "| Hotel: location (...)"
    if (preg_match('/Hotel Guest First Name:\s*([^,)|]*?)(?=\s*,|\s*\)|\s*\||Hotel Guest Last Name)/', $clean, $m)) {
        $data['hotel_guest_first_name'] = trim($m[1]);
    }
    if (preg_match('/Hotel Guest Last Name:\s*([^|,)]*?)(?=\s*,|\s*\)|\s*\|)/', $clean, $m)) {
        $data['hotel_guest_last_name'] = trim($m[1]);
    }
    // Flight+hotel confirm format: "Hotel Guest First Name: X | Hotel Guest Last Name: Y | Hotel: ..." (pipe between names; names may be empty)
    if ((trim((string)($data['hotel_guest_first_name'] ?? '')) === '' || trim((string)($data['hotel_guest_last_name'] ?? '')) === '')
        && preg_match('/Hotel Guest First Name:\s*([^|]*?)\s*\|\s*Hotel Guest Last Name:\s*([^|]*?)\s*\|/', $clean, $m)) {
        if (trim((string)($data['hotel_guest_first_name'] ?? '')) === '') {
            $data['hotel_guest_first_name'] = trim($m[1]);
        }
        if (trim((string)($data['hotel_guest_last_name'] ?? '')) === '') {
            $data['hotel_guest_last_name'] = trim($m[2]);
        }
    }
    if (preg_match('/Check-in:\s*(\d{4}-\d{2}-\d{2})/', $clean, $m)) $data['hotel_check_in'] = trim($m[1]);
    if (preg_match('/Check-out:\s*(\d{4}-\d{2}-\d{2})/', $clean, $m)) $data['hotel_check_out'] = trim($m[1]);
    // Flight+hotel / package format: "Hotel: location (CHECK_IN to CHECK_OUT, N adults, N rooms, ...)"
    if (empty($data['hotel_check_in']) && preg_match('/Hotel:\s*[^(]+\((\d{4}-\d{2}-\d{2})\s+to\s+(\d{4}-\d{2}-\d{2})/', $clean, $m)) {
        $data['hotel_check_in'] = trim($m[1]);
        $data['hotel_check_out'] = trim($m[2]);
    }
    if (preg_match('/Rooms:\s*(\d+)/', $clean, $m)) $data['hotel_rooms'] = (int)$m[1];
    if (preg_match('/Adults:\s*(\d+)/', $clean, $m)) $data['hotel_adults'] = (int)$m[1];
    if (preg_match('/(\d+)\s+adults/i', $clean, $m) && empty($data['hotel_adults'])) $data['hotel_adults'] = (int)$m[1];
    if (preg_match('/(\d+)\s+rooms/i', $clean, $m) && empty($data['hotel_rooms'])) $data['hotel_rooms'] = (int)$m[1];
    if (preg_match('/Children:\s*(\d+)/', $clean, $m)) $data['hotel_children'] = (int)$m[1];
    if (preg_match('/Room Type:\s*([^,)|]+)/', $clean, $m)) $data['hotel_room_type'] = trim($m[1]);
    if (preg_match('/Room Price:\s*([\d.]+)/', $clean, $m)) $data['hotel_room_price'] = trim($m[1]);
    if (preg_match('/Nights:\s*(\d+)/', $clean, $m)) $data['hotel_nights'] = (int)$m[1];
    if (preg_match('/Hotel Guest:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) $data['hotel_guest_name'] = trim($m[1]);
    if (preg_match('/Guest:\s*([^,)]+)/', $clean, $m)) { if (empty($data['hotel_guest_name'])) $data['hotel_guest_name'] = trim($m[1]); }
    if (preg_match('/Bed Preference:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) $data['hotel_bed_preference'] = trim($m[1]);
    if (preg_match('/Bed:\s*([^,)]+)/', $clean, $m)) { if (empty($data['hotel_bed_preference'])) $data['hotel_bed_preference'] = trim($m[1]); }
    if (empty($data['hotel_bed_preference']) && preg_match('/Hotel:[^)]*,\s*Bed:\s*([^,)]+)/', $clean, $m)) $data['hotel_bed_preference'] = trim($m[1]);
    if (preg_match('/Special Requests:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) $data['hotel_special_requests'] = trim($m[1]);
    if (preg_match('/Requests:\s*([^)]+)/', $clean, $m)) { if (empty($data['hotel_special_requests'])) $data['hotel_special_requests'] = trim($m[1]); }
    if (preg_match('/Arrival Time:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) $data['hotel_arrival_time'] = trim($m[1]);
    if (!empty($data['hotel_check_in']) && !empty($data['hotel_check_out']) && empty($data['hotel_nights'])) {
        $d1 = strtotime($data['hotel_check_in']);
        $d2 = strtotime($data['hotel_check_out']);
        if ($d1 && $d2) $data['hotel_nights'] = (int)max(0, ($d2 - $d1) / 86400);
    }

    // Guest names and Bed: inside "Hotel: location (...)" — package uses commas; bed must not be taken from Car/Requests elsewhere in remarks
    if (preg_match('/Hotel:\s*[^(]+\(([^)]+)\)/', $clean, $hm)) {
        $hotelBlock = $hm[1];
        if (trim((string)($data['hotel_guest_first_name'] ?? '')) === '' && preg_match('/Hotel Guest First Name:\s*([^,|]+)/', $hotelBlock, $dm)) {
            $data['hotel_guest_first_name'] = trim($dm[1]);
        }
        if (trim((string)($data['hotel_guest_last_name'] ?? '')) === '' && preg_match('/Hotel Guest Last Name:\s*([^,|]+)/', $hotelBlock, $dm)) {
            $data['hotel_guest_last_name'] = trim($dm[1]);
        }
        if (preg_match('/(?:^|[,])\s*Bed:\s*([^,)]+)/', $hotelBlock, $dm)) {
            $data['hotel_bed_preference'] = trim($dm[1]);
        }
    }

    // Car rental details (for car-only and package with car)
    // Car-only format: "Driver First Name: X | Driver Last Name: Y | Driver Email: ... | Driver Phone: ..."
    if (preg_match('/Driver First Name:\s*([^|]+?)(?=\s*\|\s*Driver Last Name)/', $clean, $m)) $data['car_driver_first_name'] = trim($m[1]);
    if (preg_match('/Driver Last Name:\s*([^|]+?)(?=\s*\|\s*Driver Email)/', $clean, $m)) $data['car_driver_last_name'] = trim($m[1]);
    elseif (preg_match('/Driver Last Name:\s*([^|,)]+?)(?=\s*,|\s*\)|$)/', $clean, $m)) $data['car_driver_last_name'] = trim($m[1]);
    if (preg_match('/Driver Email:\s*([^|]+?)(?=\s*\|\s*Driver Phone|\s*\|\s*Driver:)/', $clean, $m)) $data['car_driver_email'] = trim($m[1]);
    if (preg_match('/Driver Phone:\s*([^|,)]+?)(?=\s*,|\s*\)|\s*\|\s*Driver:|\s*\|\s*Contact:|\s*\|\s*Pickup:|$)/', $clean, $m)) $data['car_driver_phone'] = trim($m[1]);
    if (preg_match('/Driver:\s*([^(]+)\s*\(([^)]*)\)/', $clean, $m)) {
        $data['car_driver'] = trim($m[1]);
        $driverDetails = $m[2];
        if (preg_match('/Age:\s*([^,)]+)/', $driverDetails, $dm)) $data['car_driver_age'] = trim($dm[1]);
        if (preg_match('/License Country:\s*([^,)]+)/', $driverDetails, $dm)) $data['car_driver_license_country'] = trim($dm[1]);
        if (preg_match('/License\s*#?:\s*([^,)]+)/', $driverDetails, $dm)) $data['car_driver_license_number'] = trim($dm[1]);
    } elseif (preg_match('/Driver:\s*([^,)|]+)/', $clean, $m)) {
        $data['car_driver'] = trim($m[1]);
    }
    if (preg_match('/Age:\s*([^,)]+)/', $clean, $m)) { if (empty($data['car_driver_age'])) $data['car_driver_age'] = trim($m[1]); }
    if (preg_match('/License Country:\s*([^,)]+)/', $clean, $m)) { if (empty($data['car_driver_license_country'])) $data['car_driver_license_country'] = trim($m[1]); }
    if (preg_match('/License:\s*([^,)]+)/', $clean, $m)) { if (empty($data['car_driver_license_number'])) $data['car_driver_license_number'] = trim($m[1]); }
    if (preg_match('/Pickup:\s*([^|]+)/', $clean, $m)) {
        $pickupStr = trim($m[1]);
        if (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+at\s+(.+)/', $pickupStr, $dm)) {
            $data['car_pickup_date'] = $dm[1];
            $data['car_pickup_time'] = $dm[2];
            $data['car_pickup_location'] = trim($dm[3]);
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})/', $pickupStr, $dm)) {
            $data['car_pickup_date'] = $dm[1];
            $data['car_pickup_time'] = '10:00';
            $data['car_pickup_location'] = preg_match('/at\s+(.+)/', $pickupStr, $lm) ? trim($lm[1]) : '';
        }
    }
    // Package format: "Car: location (PICKUP_DATE PICKUP_TIME to DROPOFF_DATE DROPOFF_TIME, N days, ...)"
    if (empty($data['car_pickup_date']) && preg_match('/Car:\s*([^(]+)\((\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+to\s+(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})/', $clean, $m)) {
        $data['car_pickup_location'] = trim($m[1]);
        $data['car_pickup_date'] = $m[2];
        $data['car_pickup_time'] = $m[3];
        $data['car_dropoff_date'] = $m[4];
        $data['car_dropoff_time'] = $m[5];
        $data['car_dropoff_location'] = trim($m[1]);
    }
    if (preg_match('/(\d+)\s+days/i', $clean, $m)) { if (empty($data['car_rental_days'])) $data['car_rental_days'] = (int)$m[1]; }
    if (preg_match('/Drop-off:\s*([^|]+)/', $clean, $m)) {
        $dropStr = trim($m[1]);
        if (empty($data['car_dropoff_date']) && preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+at\s+(.+)/', $dropStr, $dm)) {
            $data['car_dropoff_date'] = $dm[1];
            $data['car_dropoff_time'] = $dm[2];
            $data['car_dropoff_location'] = trim($dm[3]);
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+at\s+(.+)/', $dropStr, $dm)) {
            $data['car_dropoff_date'] = $dm[1];
            $data['car_dropoff_time'] = $dm[2];
            $data['car_dropoff_location'] = trim($dm[3]);
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})/', $dropStr, $dm)) {
            $data['car_dropoff_date'] = $dm[1];
            $data['car_dropoff_time'] = $dm[2];
            $data['car_dropoff_location'] = preg_match('/at\s+(.+)$/', $dropStr, $lm) ? trim($lm[1]) : '';
        } elseif (preg_match('/(\d{4}-\d{2}-\d{2})/', $dropStr, $dm)) {
            $data['car_dropoff_date'] = $dm[1];
            $data['car_dropoff_time'] = '10:00';
            $data['car_dropoff_location'] = preg_match('/at\s+(.+)$/', $dropStr, $lm) ? trim($lm[1]) : '';
        } else {
            if (empty($data['car_dropoff_location'])) $data['car_dropoff_location'] = $dropStr;
        }
    }
    if (!empty($data['car_pickup_date']) && empty($data['car_dropoff_date']) && preg_match('/Car:\s*[^(]+\([^)]*(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})\s+to\s+(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})/', $clean, $m)) {
        $data['car_dropoff_date'] = $m[3];
        $data['car_dropoff_time'] = $m[4];
    }
    if (empty($data['car_dropoff_location']) && !empty($data['car_pickup_location'])) {
        $data['car_dropoff_location'] = $data['car_pickup_location'];
    }
    if (preg_match('/Rental Days:\s*(\d+)/', $clean, $m)) $data['car_rental_days'] = (int)$m[1];

    return $data;
}

// Strip price from seat assignment string for display (no price on ticket/view)
function stripSeatPricesForDisplay($s) {
    if (empty($s)) return '';
    $s = preg_replace('/\s*(?:PHP|₱)\s*[\d,]+(?:\.\d{2})?/u', '', $s);
    $s = preg_replace('/\s*;\s*;/', ';', $s);
    return trim($s);
}

// Split full name into first, middle, last for display
function splitName($fullName) {
    $fullName = trim((string)$fullName);
    if ($fullName === '') return ['first' => '', 'middle' => '', 'last' => ''];
    $words = preg_split('/\s+/', $fullName, -1, PREG_SPLIT_NO_EMPTY);
    if (count($words) === 1) return ['first' => $words[0], 'middle' => '', 'last' => ''];
    $surnamePrefixes = ['de', 'la', 'del', 'dela', 'van', 'von', 'della', 'san', 'santa'];
    $lastWords = [];
    $lastWords[] = array_pop($words);
    if (!empty($words) && in_array(strtolower(end($words)), $surnamePrefixes)) {
        $lastWords[] = array_pop($words);
        $lastWords = array_reverse($lastWords);
    }
    $last = implode(' ', $lastWords);
    $first = array_shift($words);
    $middle = implode(' ', $words);
    return ['first' => $first, 'middle' => $middle, 'last' => $last];
}

// Trip-summary style row: label + value (no status)
function formFieldRowSimple($label, $value) {
    $filled = $value !== null && trim((string)$value) !== '';
    $valueDisplay = $filled ? htmlspecialchars(trim($value)) : '<span class="text-gray-400 italic">—</span>';
    return '<div class="grid grid-cols-12 gap-2 py-2 px-3 border-b border-gray-100 last:border-b-0">
        <div class="col-span-4 text-sm text-gray-600">' . htmlspecialchars($label) . '</div>
        <div class="col-span-8 text-sm font-medium text-gray-800">' . $valueDisplay . '</div>
    </div>';
}

$remarkData = parseBookingRemarks($booking['remarks'] ?? '');

// Merge contact from BookingConfirmationHelper (handles car format: Contact: email, phone)
require_once __DIR__ . '/../lib/BookingConfirmationHelper.php';
$extractedContact = BookingConfirmationHelper::extractContactInfo($booking['remarks'] ?? '');
if (empty($remarkData['contact']) || (empty($remarkData['contact']['name']) && empty($remarkData['contact']['email']))) {
    $remarkData['contact'] = [
        'name' => $extractedContact['name'] ?? '',
        'email' => $extractedContact['email'] ?? '',
        'phone' => $extractedContact['mobile_number'] ?? $remarkData['contact']['phone'] ?? '',
        'country' => $remarkData['contact_country'] ?? $remarkData['contact']['country'] ?? '',
        'notification' => ''
    ];
} else {
    if (!empty($extractedContact['email'])) $remarkData['contact']['email'] = $extractedContact['email'];
    if (!empty($extractedContact['mobile_number'])) {
        $extractedPhone = $extractedContact['mobile_number'];
        $currentPhone = $remarkData['contact']['phone'] ?? '';
        if (strlen($extractedPhone) >= strlen($currentPhone) || empty($currentPhone)) {
            $remarkData['contact']['phone'] = $extractedPhone;
        }
    }
    if (!empty($extractedContact['name'])) $remarkData['contact']['name'] = $extractedContact['name'];
}
// For car bookings, use Driver as contact name if Contact has no name
if (($booking['booking_type'] === 'car' || !empty($booking['car_id'])) && empty($remarkData['contact']['name']) && !empty($remarkData['car_driver'])) {
    $remarkData['contact']['name'] = $remarkData['car_driver'];
}

// Check if cancellation is allowed (24 hours before travel)
function getBookingTravelStartTs($booking, $flight, $hotel, $car, $outboundFlight = null) {
    $candidates = [];
    $f = $outboundFlight ?? $flight;
    if ($f && !empty($f['departure_date'])) {
        $candidates[] = strtotime($f['departure_date']);
    }
    if ($hotel && !empty($booking['remarks'])) {
        if (preg_match('/Check-in:\s*(\d{4}-\d{2}-\d{2})/', $booking['remarks'], $m)) {
            $checkInTime = !empty($hotel['check_in_time']) ? substr($hotel['check_in_time'], 0, 8) : '14:00:00';
            $candidates[] = strtotime($m[1] . ' ' . $checkInTime);
        } elseif (preg_match('/Hotel:\s*[^(]+\(([^,]+)\s+to\s+/', $booking['remarks'], $m) && preg_match('/(\d{4}-\d{2}-\d{2})/', trim($m[1]), $d)) {
            $candidates[] = strtotime($d[1] . ' 14:00:00');
        }
    }
    if ($car && !empty($booking['remarks'])) {
        if (preg_match('/Pickup:\s*(\d{4}-\d{2}-\d{2})\s+([\d:]+)/', $booking['remarks'], $m)) {
            $candidates[] = strtotime($m[1] . ' ' . $m[2]);
        } elseif (preg_match('/Car:\s*[^(]+\((\d{4}-\d{2}-\d{2})\s+([\d:]+)/', $booking['remarks'], $m)) {
            $candidates[] = strtotime($m[1] . ' ' . $m[2]);
        }
    }
    return !empty($candidates) ? min($candidates) : null;
}

// Round trip: determine outbound and return flights for full display
$outboundFlight = null;
$returnFlight = null;
if ($flight) {
    if (!empty($remarkData['round_trip']) || $remarkData['return_flight_id'] !== null || $remarkData['outbound_booking_id'] !== null) {
        // This booking is part of a round trip
        if ($remarkData['outbound_booking_id'] !== null) {
            // We are viewing the RETURN booking - current flight is return, fetch outbound
            $outboundFull = $bookingModel->getBookingDetailsForDisplay($remarkData['outbound_booking_id'], $student_id);
            if ($outboundFull && !empty($outboundFull['flight'])) {
                $outboundFlight = $outboundFull['flight'];
                $returnFlight = $flight; // current flight is return
            }
        } else {
            // We are viewing the OUTBOUND booking - current flight is outbound, fetch return
            $outboundFlight = $flight;
            if ($remarkData['return_flight_id'] !== null) {
                $returnFlight = $flightModel->readOne($remarkData['return_flight_id']);
                if ($returnFlight && ($returnFlight['origin'] !== $outboundFlight['destination'] || $returnFlight['destination'] !== $outboundFlight['origin'])) {
                    $returnFlight = null; // not a valid return
                }
            }
            if (!$returnFlight && preg_match('/Return booking ID:\s*(\d+)/', $booking['remarks'] ?? '', $m)) {
                $retFull = $bookingModel->getBookingDetailsForDisplay((int)$m[1], $student_id);
                if ($retFull && !empty($retFull['flight'])) {
                    $returnFlight = $retFull['flight'];
                    if ($returnFlight && ($returnFlight['origin'] !== $outboundFlight['destination'] || $returnFlight['destination'] !== $outboundFlight['origin'])) {
                        $returnFlight = null;
                    }
                }
            }
        }
    }
    if (!$outboundFlight) $outboundFlight = $flight; // single leg
}
// Flight section: show when booking references a flight or snapshot has one (catalog row may be deleted)
$hasFlightBooking = !empty($booking['flight_id']) || !empty($flight);
$displayFlight = $outboundFlight ?? $flight;
$flightDetailsAvailable = $displayFlight && trim((string)($displayFlight['departure_date'] ?? '')) !== '';

// Cancellation allowed only within 24 hours of booking - after 24 hrs cannot cancel
$bookingTime = strtotime($booking['booking_date']);
$canCancel = ($booking['status'] === 'confirmed') && (time() <= ($bookingTime + 86400));

require_once __DIR__ . '/includes/student_header.php';
?>

<div class="max-w-6xl mx-auto px-4 py-6">
    <?php if (isset($_GET['error'])): ?>
    <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
        <p class="text-red-800 font-semibold"><?php echo htmlspecialchars($_GET['error']); ?></p>
    </div>
    <?php endif; ?>
    <!-- Summary Header with Copy/Print -->
    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center space-x-2">
                <span class="text-2xl">📄</span>
                <h1 class="text-2xl font-bold text-gray-800">Booking Details</h1>
            </div>
            <div class="flex items-center space-x-3">
                <span class="px-4 py-2 text-sm rounded-full bg-indigo-100 text-indigo-800 font-medium">
                    Booking #<?php echo $booking['booking_item_id']; ?>
                </span>
                <span class="px-4 py-2 text-sm rounded-full bg-blue-100 text-blue-800">
                    <?php echo htmlspecialchars(bc_reserva_booking_type_display_label($booking)); ?>
                </span>
                <span class="px-4 py-2 text-sm rounded-full <?php 
                    echo $booking['status'] === 'confirmed' ? 'bg-green-100 text-green-800' : 
                        ($booking['status'] === 'cancelled' ? 'bg-red-100 text-red-800' :
                        ($booking['status'] === 'graded' ? 'bg-purple-100 text-purple-800' : 'bg-yellow-100 text-yellow-800')); 
                ?>">
                    <?php echo strtoupper($booking['status']); ?>
                </span>
                <button onclick="window.print()" class="no-print px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50 text-sm font-medium text-gray-700">
                    Print
                </button>
            </div>
        </div>

        <!-- Booking Summary Content -->
        <div id="summaryContent" class="space-y-6">
            <?php if ($hasFlightBooking): ?>
            <?php if (!$flightDetailsAvailable): ?>
            <!-- Flight section when details missing or empty -->
            <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                <p class="text-lg font-bold text-amber-900 mb-1">✈️ Flight</p>
                <p class="text-sm text-amber-800">Flight details are not available. The flight record may have been removed or is incomplete.</p>
            </div>
            <?php else: ?>
            <!-- Outbound Flight Section -->
            <?php 
            $flightDuration = calculateDuration($displayFlight['departure_date'], $displayFlight['arrival_date'] ?? null);
            $flightDeparture = formatTicketDate($displayFlight['departure_date']);
            $flightArrival = !empty($displayFlight['arrival_date']) ? formatTicketDate($displayFlight['arrival_date']) : null;
            if (!$flightArrival) {
                $arrivalTimestamp = strtotime($displayFlight['departure_date'] . ' +' . $flightDuration['hours'] . ' hours +' . $flightDuration['minutes'] . ' minutes');
                $flightArrival = formatTicketDate(date('Y-m-d H:i:s', $arrivalTimestamp));
            }
            $dispOrigin = $displayFlight['origin'] ?? '';
            $dispDest = $displayFlight['destination'] ?? '';
            ?>
            <div>
                <p class="text-lg font-bold text-gray-800 mb-2"><?php echo $returnFlight ? 'Outbound - ' : ''; ?><?php echo $flightDeparture['day_name'] . ', ' . $flightDeparture['date']; ?></p>
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                        <span class="text-white text-sm">✈️</span>
                    </div>
                    <div>
                        <p class="font-bold text-gray-800"><?php echo $dispOrigin !== '' || $dispDest !== '' ? strtoupper(extractCityName($dispOrigin)) . ' TO ' . strtoupper(extractCityName($dispDest)) : '—'; ?></p>
                        <p class="text-sm text-gray-600"><?php echo $flightDeparture['day_name'] . ', ' . $flightDeparture['date']; ?></p>
                    </div>
                </div>

                <!-- Airline and Status -->
                <div class="border-t border-gray-200 pt-4">
                    <p class="font-bold text-gray-800 mb-2">
                        <?php echo htmlspecialchars($displayFlight['airline'] ?? '—'); ?>, FL<?php echo str_pad($displayFlight['flight_id'] ?? 0, 4, '0', STR_PAD_LEFT); ?>
                    </p>
                    <p class="text-sm text-gray-700">
                        <span class="font-semibold <?php 
                            echo $booking['status'] === 'confirmed' ? 'text-green-600' : 
                                ($booking['status'] === 'cancelled' ? 'text-red-600' : 
                                ($booking['status'] === 'graded' ? 'text-purple-600' : 'text-yellow-600')); 
                        ?>"><?php echo strtoupper($booking['status']); ?></span>
                    </p>
                </div>

                <!-- Departure and Arrival -->
                <div class="grid grid-cols-2 gap-6 border-t border-gray-200 pt-4">
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-1">DEPARTURE</p>
                        <p class="text-sm font-bold text-gray-800">
                            <?php echo $dispOrigin !== '' ? (extractAirportCode($dispOrigin) . ' - ' . strtoupper(extractCityName($dispOrigin))) : '—'; ?>
                        </p>
                        <p class="text-sm font-bold text-gray-800 mt-1">
                            <?php echo strtoupper(date('M d', strtotime($displayFlight['departure_date']))); ?>, <?php echo $flightDeparture['time']; ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-1">ARRIVAL</p>
                        <p class="text-sm font-bold text-gray-800">
                            <?php echo $dispDest !== '' ? (extractAirportCode($dispDest) . ' - ' . strtoupper(extractCityName($dispDest))) : '—'; ?>
                        </p>
                        <p class="text-sm font-bold text-gray-800 mt-1">
                            <?php echo strtoupper(date('M d', strtotime($displayFlight['arrival_date'] ?? $displayFlight['departure_date']))); ?>, <?php echo $flightArrival['time']; ?>
                        </p>
                    </div>
                </div>

                <!-- Flight Details Grid -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 border-t border-gray-200 pt-4 text-sm">
                    <div>
                        <p class="text-gray-600 mb-1">Cabin</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars(cabin_display_name($remarkData['class'] ?? $displayFlight['cabin'] ?? $displayFlight['fare_class'] ?? 'Economy')); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Seat(s)</p>
                        <p class="font-semibold text-gray-800"><?php 
                            $displaySeats = stripSeatPricesForDisplay($remarkData['seat_assignments'] ?? '');
                            echo htmlspecialchars($displaySeats !== '' ? $displaySeats : ($displayFlight['seat'] ?? 'N/A')); 
                        ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Meal</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($displayFlight['meal'] ?? 'Snack'); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Time</p>
                        <p class="font-semibold text-gray-800">
                            <?php 
                            if ($flightDuration['minutes'] > 0) {
                                echo $flightDuration['hours'] . 'h ' . $flightDuration['minutes'] . 'min';
                            } else {
                                echo $flightDuration['hours'] . 'h';
                            }
                            ?>
                        </p>
                    </div>
                    <?php if (!empty($displayFlight['aircraft'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Aircraft</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($displayFlight['aircraft']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (isset($displayFlight['stops']) && $displayFlight['stops'] > 0): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Stops</p>
                        <p class="font-semibold text-gray-800"><?php echo $displayFlight['stops']; ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($returnFlight && trim((string)($returnFlight['departure_date'] ?? '')) !== ''): ?>
            <!-- Return Flight Section - Full round trip display -->
            <?php 
            $retDuration = calculateDuration($returnFlight['departure_date'], $returnFlight['arrival_date'] ?? null);
            $retDeparture = formatTicketDate($returnFlight['departure_date']);
            $retArrival = !empty($returnFlight['arrival_date']) ? formatTicketDate($returnFlight['arrival_date']) : null;
            if (!$retArrival) {
                $arrivalTs = strtotime($returnFlight['departure_date'] . ' +' . $retDuration['hours'] . ' hours +' . $retDuration['minutes'] . ' minutes');
                $retArrival = formatTicketDate(date('Y-m-d H:i:s', $arrivalTs));
            }
            $retOrigin = $returnFlight['origin'] ?? '';
            $retDest = $returnFlight['destination'] ?? '';
            ?>
            <div class="<?php echo $hotel || $car ? '' : 'border-t-4 border-gray-300'; ?> pt-6 mt-6">
                <p class="text-lg font-bold text-gray-800 mb-2">Return - <?php echo $retDeparture['day_name'] . ', ' . $retDeparture['date']; ?></p>
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                        <span class="text-white text-sm">✈️</span>
                    </div>
                    <div>
                        <p class="font-bold text-gray-800"><?php echo $retOrigin !== '' || $retDest !== '' ? strtoupper(extractCityName($retOrigin)) . ' TO ' . strtoupper(extractCityName($retDest)) : '—'; ?></p>
                        <p class="text-sm text-gray-600"><?php echo $retDeparture['day_name'] . ', ' . $retDeparture['date']; ?></p>
                    </div>
                </div>

                <div class="border-t border-gray-200 pt-4">
                    <p class="font-bold text-gray-800 mb-2">
                        <?php echo htmlspecialchars($returnFlight['airline'] ?? '—'); ?>, FL<?php echo str_pad($returnFlight['flight_id'] ?? 0, 4, '0', STR_PAD_LEFT); ?>
                    </p>
                    <p class="text-sm text-gray-700">
                        <span class="font-semibold <?php 
                            echo $booking['status'] === 'confirmed' ? 'text-green-600' : 
                                ($booking['status'] === 'cancelled' ? 'text-red-600' : 
                                ($booking['status'] === 'graded' ? 'text-purple-600' : 'text-yellow-600')); 
                        ?>"><?php echo strtoupper($booking['status']); ?></span>
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-6 border-t border-gray-200 pt-4">
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-1">DEPARTURE</p>
                        <p class="text-sm font-bold text-gray-800">
                            <?php echo $retOrigin !== '' ? (extractAirportCode($retOrigin) . ' - ' . strtoupper(extractCityName($retOrigin))) : '—'; ?>
                        </p>
                        <p class="text-sm font-bold text-gray-800 mt-1">
                            <?php echo strtoupper(date('M d', strtotime($returnFlight['departure_date']))); ?>, <?php echo $retDeparture['time']; ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-gray-600 mb-1">ARRIVAL</p>
                        <p class="text-sm font-bold text-gray-800">
                            <?php echo $retDest !== '' ? (extractAirportCode($retDest) . ' - ' . strtoupper(extractCityName($retDest))) : '—'; ?>
                        </p>
                        <p class="text-sm font-bold text-gray-800 mt-1">
                            <?php echo strtoupper(date('M d', strtotime($returnFlight['arrival_date'] ?? $returnFlight['departure_date']))); ?>, <?php echo $retArrival['time']; ?>
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 border-t border-gray-200 pt-4 text-sm">
                    <div>
                        <p class="text-gray-600 mb-1">Cabin</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars(cabin_display_name($remarkData['class'] ?? $returnFlight['cabin'] ?? $returnFlight['fare_class'] ?? 'Economy')); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Seat(s)</p>
                        <p class="font-semibold text-gray-800"><?php 
                            $retSeats = stripSeatPricesForDisplay($remarkData['seat_assignments_return'] ?? $remarkData['seat_assignments'] ?? '');
                            echo htmlspecialchars($retSeats !== '' ? $retSeats : ($returnFlight['seat'] ?? 'N/A')); 
                        ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Meal</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($returnFlight['meal'] ?? 'Snack'); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Time</p>
                        <p class="font-semibold text-gray-800">
                            <?php echo $retDuration['minutes'] > 0 ? $retDuration['hours'] . 'h ' . $retDuration['minutes'] . 'min' : $retDuration['hours'] . 'h'; ?>
                        </p>
                    </div>
                    <?php if (!empty($returnFlight['aircraft'])): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Aircraft</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($returnFlight['aircraft']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (isset($returnFlight['stops']) && $returnFlight['stops'] > 0): ?>
                    <div>
                        <p class="text-gray-600 mb-1">Stops</p>
                        <p class="font-semibold text-gray-800"><?php echo $returnFlight['stops']; ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
            <?php endif; ?>

            <?php if (!empty($remarkData['passengers'])): ?>
            <!-- Passenger Details (show whenever we have passengers in remarks - not blocked by booking type) -->
            <div class="border-t border-gray-200 pt-4 mt-4">
                <h3 class="text-base font-bold text-gray-800 mb-2 pb-2 border-b border-gray-200">Passenger Details</h3>
                <div class="space-y-4">
                    <?php
                        $seatPartsOut = !empty($remarkData['seat_assignments']) ? array_map('trim', explode(';', $remarkData['seat_assignments'])) : [];
                        $seatPartsRet = !empty($remarkData['seat_assignments_return']) ? array_map('trim', explode(';', $remarkData['seat_assignments_return'])) : [];
                        $seatIndex = 0;
                    ?>
                    <?php foreach ($remarkData['passengers'] as $index => $p): ?>
                        <?php
                        $pName = trim($p['name'] ?? $p['raw'] ?? '');
                        $pNameSplit = splitName(isEmptyStructuredValue($pName) ? '' : $pName);
                        $pStructured = isset($remarkData['passenger_structured'][$index + 1]) ? $remarkData['passenger_structured'][$index + 1] : null;
                        // Use structured first/middle/last when present (even if empty) so empty First Name doesn't show Last Name from splitName fallback
                        $rawFirst = ($pStructured !== null) ? trim($pStructured['first'] ?? '') : ($pNameSplit['first'] ?? '');
                        $rawMiddle = ($pStructured !== null) ? trim($pStructured['middle'] ?? '') : ($pNameSplit['middle'] ?? '');
                        $rawLast = ($pStructured !== null) ? trim($pStructured['last'] ?? '') : ($pNameSplit['last'] ?? '');
                        // Treat label/placeholder text as empty so "—" displays (same as faculty "Not filled")
                        $pFirst = ($rawFirst !== null && $rawFirst !== '' && !isEmptyStructuredValue($rawFirst)) ? $rawFirst : null;
                        $pMiddle = ($rawMiddle !== null && $rawMiddle !== '' && !isEmptyStructuredValue($rawMiddle)) ? $rawMiddle : null;
                        $pLast = ($rawLast !== null && $rawLast !== '' && !isEmptyStructuredValue($rawLast)) ? $rawLast : null;
                        $hasName = ($pFirst !== null && $pFirst !== '') || ($pMiddle !== null && $pMiddle !== '') || ($pLast !== null && $pLast !== '') || (trim($pName) !== '' && !isEmptyStructuredValue($pName));
                        if (!$hasName) continue;
                        $passengerSeat = '';
                        $pType = strtolower($p['type'] ?? '');
                        $isInfantOnLap = (strpos($pType, 'infant on lap') !== false || $pType === 'infant');
                        if (!$isInfantOnLap) {
                            $outSeat = isset($seatPartsOut[$seatIndex]) ? stripSeatPricesForDisplay($seatPartsOut[$seatIndex]) : '';
                            $retSeat = isset($seatPartsRet[$seatIndex]) ? stripSeatPricesForDisplay($seatPartsRet[$seatIndex]) : '';
                            if ($outSeat && $retSeat) {
                                $passengerSeat = $outSeat . ' (outbound), ' . $retSeat . ' (return)';
                            } else {
                                $passengerSeat = $outSeat ?: $retSeat;
                            }
                            $seatIndex++;
                        }
                        $rawTitle = ($pStructured !== null && trim($pStructured['title'] ?? '') !== '') ? trim($pStructured['title']) : (!empty($p['title']) ? trim($p['title']) : '');
                        $pTitle = ($rawTitle !== '' && !isEmptyStructuredValue($rawTitle)) ? $rawTitle : null;
                        $pDob = !empty($p['dob']) ? trim($p['dob']) : null;
                        $rawNationality = ($pStructured !== null && trim($pStructured['nationality'] ?? '') !== '') ? trim($pStructured['nationality']) : (!empty($p['nationality']) ? trim($p['nationality']) : '');
                        $pNationality = ($rawNationality !== '' && !isEmptyStructuredValue($rawNationality)) ? $rawNationality : null;
                        $pPassport = !empty($p['passport']) ? trim($p['passport']) : null;
                        ?>
                        <div class="bg-gray-50 rounded-lg overflow-hidden">
                            <?php echo formFieldRowSimple('Title', $pTitle); ?>
                            <?php echo formFieldRowSimple('First Name', $pFirst); ?>
                            <?php echo formFieldRowSimple('Middle Name', $pMiddle); ?>
                            <?php echo formFieldRowSimple('Last Name', $pLast); ?>
                            <?php echo formFieldRowSimple('DOB', $pDob); ?>
                            <?php echo formFieldRowSimple('Nationality', $pNationality); ?>
                            <?php echo formFieldRowSimple('Passport', $pPassport); ?>
                            <?php echo formFieldRowSimple('Seat', $passengerSeat !== '' ? $passengerSeat : null); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($remarkData['round_trip']) || $remarkData['outbound_booking_id'] !== null || $remarkData['return_flight_id'] !== null): ?>
            <!-- Trip Type (show whenever we have round-trip info in remarks) -->
            <div class="border-t border-gray-200 pt-4 mt-4">
                <h3 class="text-base font-bold text-gray-800 mb-2 pb-2 border-b border-gray-200">Trip Type</h3>
                <div class="bg-gray-50 rounded-lg overflow-hidden">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 py-2 px-3 text-sm">
                        <?php if (!empty($remarkData['round_trip'])): ?>
                        <div>
                            <p class="text-gray-600 mb-1">Type</p>
                            <p class="font-semibold text-gray-800">Round trip</p>
                        </div>
                        <?php endif; ?>
                        <?php if ($remarkData['outbound_booking_id'] !== null): ?>
                        <div>
                            <p class="text-gray-600 mb-1">Outbound Booking ID</p>
                            <p class="font-semibold text-gray-800">#<?php echo $remarkData['outbound_booking_id']; ?></p>
                        </div>
                        <?php endif; ?>
                        <?php if ($remarkData['return_flight_id'] !== null): ?>
                        <div>
                            <p class="text-gray-600 mb-1">Return Flight ID</p>
                            <p class="font-semibold text-gray-800"><?php echo $remarkData['return_flight_id']; ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php 
            $hasHotelInfo = $hotel || !empty($remarkData['hotel_check_in']) || !empty($remarkData['hotel_check_out']) || !empty($remarkData['hotel_guest_first_name']) || !empty($remarkData['hotel_guest_last_name']) || !empty($remarkData['hotel_guest_name']) || (isset($remarkData['hotel_rooms']) && $remarkData['hotel_rooms'] > 0);
            if ($hasHotelInfo): ?>
            <!-- Hotel Section (show when we have hotel record OR hotel info in remarks - don't block) -->
            <div class="<?php echo $hasFlightBooking ? 'border-t-4 border-gray-300 pt-6' : ''; ?>">
                <?php if ($hotel): ?>
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center">
                        <span class="text-white text-sm">🏨</span>
                    </div>
                    <div>
                        <p class="text-xl font-bold text-gray-800 mb-1"><?php echo htmlspecialchars($hotel['hotel_name']); ?></p>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($hotel['location']); ?></p>
                        <p class="text-sm text-gray-700 mt-1">
                            <span class="font-semibold <?php 
                                echo $booking['status'] === 'confirmed' ? 'text-green-600' : 
                                    ($booking['status'] === 'cancelled' ? 'text-red-600' : 
                                    ($booking['status'] === 'graded' ? 'text-purple-600' : 'text-yellow-600')); 
                            ?>"><?php echo strtoupper($booking['status']); ?></span>
                        </p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Hotel stay details (from DB and/or remarks - always show section when we have any hotel info) -->
                <div class="border-t border-gray-200 pt-4 mt-4">
                    <h3 class="text-base font-bold text-gray-800 mb-2 pb-2 border-b border-gray-200">Hotel Stay Details</h3>
                    <div class="bg-gray-50 rounded-lg overflow-hidden">
                        <?php
                        $hgFirst = !empty($remarkData['hotel_guest_first_name']) ? trim($remarkData['hotel_guest_first_name']) : null;
                        $hgLast = !empty($remarkData['hotel_guest_last_name']) ? trim($remarkData['hotel_guest_last_name']) : null;
                        if ($hgFirst === null && $hgLast === null && !empty($remarkData['hotel_guest_name'])) {
                            $hgSplit = splitName(trim($remarkData['hotel_guest_name']));
                            $hgFirst = $hgSplit['first'] ?: null;
                            $hgLast = $hgSplit['last'] ?: null;
                        }
                        $hotelCheckIn = !empty($remarkData['hotel_check_in']) ? date('D, M d, Y', strtotime($remarkData['hotel_check_in'])) : null;
                        $hotelCheckOut = !empty($remarkData['hotel_check_out']) ? date('D, M d, Y', strtotime($remarkData['hotel_check_out'])) : null;
                        $hotelRooms = isset($remarkData['hotel_rooms']) && $remarkData['hotel_rooms'] > 0 ? $remarkData['hotel_rooms'] : null;
                        $hotelNights = isset($remarkData['hotel_nights']) && $remarkData['hotel_nights'] > 0 ? $remarkData['hotel_nights'] : null;
                        ?>
                        <?php echo formFieldRowSimple('Hotel Name', $hotel ? ($hotel['hotel_name'] ?? null) : null); ?>
                        <?php echo formFieldRowSimple('Location', $hotel ? ($hotel['location'] ?? null) : null); ?>
                        <?php echo formFieldRowSimple('Hotel Guest First Name', $hgFirst); ?>
                        <?php echo formFieldRowSimple('Hotel Guest Last Name', $hgLast); ?>
                        <?php echo formFieldRowSimple('Check-in Date', $hotelCheckIn); ?>
                        <?php echo formFieldRowSimple('Check-out Date', $hotelCheckOut); ?>
                        <?php echo formFieldRowSimple('Rooms', $hotelRooms); ?>
                        <?php echo formFieldRowSimple('Adults', isset($remarkData['hotel_adults']) && $remarkData['hotel_adults'] > 0 ? $remarkData['hotel_adults'] : null); ?>
                        <?php echo formFieldRowSimple('Children', isset($remarkData['hotel_children']) ? $remarkData['hotel_children'] : null); ?>
                        <?php echo formFieldRowSimple('Room Type', !empty($remarkData['hotel_room_type']) ? trim($remarkData['hotel_room_type']) : null); ?>
                        <?php echo formFieldRowSimple('Room Price', !empty($remarkData['hotel_room_price']) ? '₱' . number_format((float)$remarkData['hotel_room_price'], 2) : null); ?>
                        <?php echo formFieldRowSimple('Nights', $hotelNights); ?>
                        <?php echo formFieldRowSimple('Bed Preference', !empty($remarkData['hotel_bed_preference']) ? trim($remarkData['hotel_bed_preference']) : null); ?>
                        <?php echo formFieldRowSimple('Address', $hotel ? ($hotel['address'] ?? null) : null); ?>
                        <?php echo formFieldRowSimple('Phone', $hotel ? ($hotel['phone'] ?? null) : null); ?>
                    </div>
                    <p class="mt-2 text-xs text-gray-500">Check-in: 15:00–22:00 · Check-out: 11:00 · Free cancellation up to 24 hours before check-in.</p>
                </div>
            </div>
            <?php endif; ?>

            <?php 
            $hasCarInfo = $car || !empty($remarkData['car_pickup_date']) || !empty($remarkData['car_driver']) || !empty($remarkData['car_driver_first_name']) || !empty($remarkData['car_driver_last_name']) || (isset($remarkData['car_rental_days']) && $remarkData['car_rental_days'] > 0);
            if ($hasCarInfo): ?>
            <!-- Car Section (show when we have car record OR car info in remarks - don't block) -->
            <div class="<?php echo ($hasFlightBooking || $hasHotelInfo) ? 'border-t-4 border-gray-300 pt-6' : ''; ?>">
                <?php if ($car): ?>
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-8 h-8 rounded-full bg-purple-500 flex items-center justify-center">
                        <span class="text-white text-sm">🚗</span>
                    </div>
                    <div>
                        <p class="text-xl font-bold text-gray-800 mb-1"><?php echo htmlspecialchars($car['model']); ?> (<?php echo htmlspecialchars($car['type']); ?>)</p>
                        <?php if (!empty($car['location'])): ?>
                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($car['location']); ?></p>
                        <?php endif; ?>
                        <p class="text-sm text-gray-700 mt-1">
                            <span class="font-semibold <?php 
                                echo $booking['status'] === 'confirmed' ? 'text-green-600' : 
                                    ($booking['status'] === 'cancelled' ? 'text-red-600' : 
                                    ($booking['status'] === 'graded' ? 'text-purple-600' : 'text-yellow-600')); 
                            ?>"><?php echo strtoupper($booking['status']); ?></span>
                        </p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Car rental details (from DB and/or remarks - always show section when we have any car info) -->
                <div class="border-t border-gray-200 pt-4 mt-4">
                    <h3 class="text-base font-bold text-gray-800 mb-2 pb-2 border-b border-gray-200">Car Rental Details</h3>
                    <div class="bg-gray-50 rounded-lg overflow-hidden">
                        <?php
                        $drFirst = !empty($remarkData['car_driver_first_name']) ? trim($remarkData['car_driver_first_name']) : null;
                        $drLast = !empty($remarkData['car_driver_last_name']) ? trim($remarkData['car_driver_last_name']) : null;
                        if ($drFirst === null && $drLast === null && !empty($remarkData['car_driver'])) {
                            $drSplit = splitName(trim($remarkData['car_driver']));
                            $drFirst = $drSplit['first'] ?: null;
                            $drLast = $drSplit['last'] ?: null;
                        }
                        $carPickup = null;
                        if (!empty($remarkData['car_pickup_date'])) {
                            $carPickup = $remarkData['car_pickup_date'] . ' ' . ($remarkData['car_pickup_time'] ?? '10:00');
                            if (!empty($remarkData['car_pickup_location'])) $carPickup .= ' at ' . $remarkData['car_pickup_location'];
                        }
                        $carDropoff = null;
                        if (!empty($remarkData['car_dropoff_date'])) {
                            $carDropoff = $remarkData['car_dropoff_date'] . ' ' . ($remarkData['car_dropoff_time'] ?? '10:00');
                            if (!empty($remarkData['car_dropoff_location'])) $carDropoff .= ' at ' . $remarkData['car_dropoff_location'];
                        }
                        $carRentalDays = isset($remarkData['car_rental_days']) && $remarkData['car_rental_days'] > 0 ? $remarkData['car_rental_days'] : null;
                        $carVehicle = $car ? (($car['model'] ?? '') . ' (' . ($car['type'] ?? '') . ')') : null;
                        ?>
                        <?php echo formFieldRowSimple('Vehicle', $carVehicle); ?>
                        <?php echo formFieldRowSimple('Type', $car ? ($car['type'] ?? null) : null); ?>
                        <?php echo formFieldRowSimple('Location', $car ? ($car['location'] ?? null) : ($remarkData['car_pickup_location'] ?? null)); ?>
                        <!-- Driver details (all 7 fields in order) -->
                        <?php echo formFieldRowSimple('Driver First Name', $drFirst); ?>
                        <?php echo formFieldRowSimple('Driver Last Name', $drLast); ?>
                        <?php echo formFieldRowSimple('Driver Email', !empty($remarkData['car_driver_email']) ? trim($remarkData['car_driver_email']) : null); ?>
                        <?php echo formFieldRowSimple('Driver Phone', !empty($remarkData['car_driver_phone']) ? trim($remarkData['car_driver_phone']) : null); ?>
                        <?php echo formFieldRowSimple('Driver Age', !empty($remarkData['car_driver_age']) ? trim($remarkData['car_driver_age']) : null); ?>
                        <?php echo formFieldRowSimple('License Country', !empty($remarkData['car_driver_license_country']) ? trim($remarkData['car_driver_license_country']) : null); ?>
                        <?php echo formFieldRowSimple('License Number', !empty($remarkData['car_driver_license_number']) ? trim($remarkData['car_driver_license_number']) : null); ?>
                        <?php echo formFieldRowSimple('Pickup', $carPickup); ?>
                        <?php echo formFieldRowSimple('Drop-off', $carDropoff); ?>
                        <?php echo formFieldRowSimple('Rental Days', $carRentalDays); ?>
                        <?php echo formFieldRowSimple('Address', $car ? ($car['address'] ?? null) : null); ?>
                        <?php echo formFieldRowSimple('Phone', $car ? ($car['phone'] ?? null) : null); ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Contact Details (always show - all info, use — when empty; for car use driver as fallback) -->
            <div class="border-t border-gray-200 pt-4 mt-4">
                <h3 class="text-base font-bold text-gray-800 mb-2 pb-2 border-b border-gray-200">Contact Information</h3>
                <?php 
                $contactArr = $remarkData['contact'] ?? [];
                $contactName = trim(($remarkData['contact_first_name'] ?? '') . ' ' . ($remarkData['contact_last_name'] ?? ''));
                if ($contactName === '' && !empty($contactArr['name'])) $contactName = trim($contactArr['name']);
                $contactEmail = !empty($remarkData['contact_email']) ? trim($remarkData['contact_email']) : ($contactArr['email'] ?? null);
                $contactPhone = !empty($remarkData['contact_phone']) ? trim($remarkData['contact_phone']) : ($contactArr['phone'] ?? null);
                $contactCountry = !empty($remarkData['contact_country']) ? trim($remarkData['contact_country']) : ($contactArr['country'] ?? null);
                // For car booking, use driver as contact when contact fields are empty
                if ($booking['booking_type'] === 'car') {
                    if ($contactName === '') {
                        $contactName = trim(($remarkData['car_driver_first_name'] ?? '') . ' ' . ($remarkData['car_driver_last_name'] ?? ''));
                        if ($contactName === '' && !empty($remarkData['car_driver'])) $contactName = trim($remarkData['car_driver']);
                    }
                    if ($contactEmail === null) $contactEmail = !empty($remarkData['car_driver_email']) ? trim($remarkData['car_driver_email']) : null;
                    if ($contactPhone === null) $contactPhone = !empty($remarkData['car_driver_phone']) ? trim($remarkData['car_driver_phone']) : null;
                }
                ?>
                <div class="bg-gray-50 rounded-lg overflow-hidden">
                    <?php echo formFieldRowSimple('Name', $contactName !== '' ? $contactName : null); ?>
                    <?php echo formFieldRowSimple('Email', $contactEmail); ?>
                    <?php echo formFieldRowSimple('Phone', $contactPhone); ?>
                    <?php echo formFieldRowSimple('Country', $contactCountry); ?>
                </div>
            </div>

            <!-- Booking Dates -->
            <div class="border-t border-gray-200 pt-4 mt-4">
                <p class="text-sm font-semibold text-gray-700 mb-3">Booking Information</p>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-600 mb-1">Booking Date</p>
                        <p class="font-semibold text-gray-800"><?php echo date('l, F d, Y H:i', strtotime($booking['booking_date'])); ?></p>
                    </div>
                    <div>
                        <p class="text-gray-600 mb-1">Created At</p>
                        <p class="font-semibold text-gray-800"><?php echo date('l, F d, Y H:i', strtotime($booking['created_at'])); ?></p>
                    </div>
                </div>
            </div>

            <?php if ($booking['grade'] !== null): ?>
            <!-- Grade Section -->
            <div class="border-t border-gray-200 pt-4">
                <p class="text-sm font-semibold text-gray-700 mb-3">Rating</p>
                <div class="bg-indigo-50 p-4 rounded-lg">
                    <div class="flex items-center space-x-4">
                        <div>
                            <p class="text-sm text-indigo-700 mb-1">Rating</p>
                            <p class="text-4xl font-bold text-indigo-900"><?php require_once __DIR__ . '/../includes/grade_helpers.php'; echo formatGradeLabel($booking['grade']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Action Buttons -->
    <?php if ($booking['status'] === 'confirmed' || $booking['status'] === 'completed' || $booking['status'] === 'graded'): ?>
    <div class="no-print bg-white rounded-lg shadow-md p-6">
        <div class="flex flex-wrap gap-3">
            <?php if ($booking['booking_type'] === 'flight'): ?>
                <a href="ticket.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                   class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold">
                    View E-Ticket
                </a>
            <?php elseif ($booking['booking_type'] === 'hotel'): ?>
                <a href="hotel_voucher.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                   class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold">
                    View Voucher
                </a>
            <?php elseif ($booking['booking_type'] === 'car'): ?>
                <a href="car_rental_confirmation.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                   class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold">
                    View Confirmation
                </a>
            <?php elseif ($booking['booking_type'] === 'package'): ?>
                <a href="package_confirmation.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                   class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-lg font-semibold">
                    View All Tickets (Merged)
                </a>
                <?php if ($hasFlightBooking): ?>
                    <a href="ticket.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                       class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold">
                        View E-Ticket
                    </a>
                <?php endif; ?>
                <?php if ($hotel): ?>
                    <a href="hotel_voucher.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                       class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-semibold">
                        View Hotel Voucher
                    </a>
                <?php endif; ?>
                <?php if ($car): ?>
                    <a href="car_rental_confirmation.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                       class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-lg font-semibold">
                        View Car Confirmation
                    </a>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($canCancel): ?>
                <a href="cancel_booking.php?booking_id=<?php echo $booking['booking_item_id']; ?>" 
                   class="bg-red-600 hover:bg-red-700 text-white px-6 py-3 rounded-lg font-semibold">
                    Cancel Booking
                </a>
            <?php endif; ?>
            
            <a href="bookings.php" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-3 rounded-lg font-semibold">
                ← Back to Bookings
            </a>
        </div>
    </div>
    <?php else: ?>
    <div class="no-print bg-white rounded-lg shadow-md p-6">
        <a href="bookings.php" class="inline-block bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-3 rounded-lg font-semibold">
            ← Back to Bookings
        </a>
    </div>
    <?php endif; ?>
</div>

<style>
@media print {
    @page { size: A4; margin: 0.5in; }
    body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
    .no-print { display: none !important; }
}
</style>

<?php require_once __DIR__ . '/includes/student_footer.php'; ?>
