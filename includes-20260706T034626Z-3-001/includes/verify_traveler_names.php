<?php
/**
 * Build display names for public verify.php (one summary per traveler).
 * Parses BOOKING_ITEM.remarks using the same conventions as flight_confirm_booking / view_booking.
 */

if (!function_exists('verify_sanitize_remarks_for_display')) {
    function verify_sanitize_remarks_for_display($text) {
        if (empty($text)) {
            return '';
        }
        $s = trim(strip_tags($text));
        $s = preg_replace('/\s*Warning:\s*[^\n]+/i', '', $s);
        $s = preg_replace('/\s*Notice:\s*[^\n]+/i', '', $s);
        $s = preg_replace('/,\s*Notification:\s*\n*\s*\)/', ')', $s);
        $s = preg_replace('/\n\s*\n+/', "\n", $s);
        $s = preg_replace('/\s{2,}/', ' ', $s);
        return trim($s);
    }
}

if (!function_exists('verify_is_empty_structured_value')) {
    function verify_is_empty_structured_value($v) {
        $v = trim((string)$v);
        if ($v === '') {
            return true;
        }
        if (preg_match('/^Passenger\s+\d+/i', $v)) {
            return true;
        }
        if (preg_match('/^\|+\s*$/', $v)) {
            return true;
        }
        if (preg_match('/(?:Passenger\s+\d+\s+)?(?:Title|First\s+Name|Middle\s+Name|Last\s+Name|Nationality)\s*:/i', $v)) {
            return true;
        }
        if (preg_match('/^Passenge[r]?\s*$/i', $v)) {
            return true;
        }
        return false;
    }
}

if (!function_exists('verify_split_full_name')) {
    function verify_split_full_name($fullName) {
        $fullName = trim((string)$fullName);
        if ($fullName === '') {
            return ['first' => '', 'middle' => '', 'last' => ''];
        }
        $words = preg_split('/\s+/', $fullName, -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) === 1) {
            return ['first' => $words[0], 'middle' => '', 'last' => ''];
        }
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
}

if (!function_exists('verify_format_last_comma_first_middle')) {
    function verify_format_last_comma_first_middle($first, $middle, $last) {
        $last = trim((string)$last);
        $first = trim((string)$first);
        $middle = trim((string)$middle);
        $tail = trim($first . ' ' . $middle);
        if ($last !== '' && $tail !== '') {
            return $last . ', ' . $tail;
        }
        if ($last !== '') {
            return $last;
        }
        return $tail;
    }
}

if (!function_exists('verify_build_passenger_structured_map')) {
    function verify_build_passenger_structured_map($clean) {
        $structured = [];
        if (preg_match_all('/Passenger\s+(\d+)\s+Title:\s*([^|]+?)(?:\s*\||$)/', $clean, $mTitle, PREG_SET_ORDER)) {
            foreach ($mTitle as $m) {
                $n = (int)$m[1];
                if (!isset($structured[$n])) {
                    $structured[$n] = ['title' => '', 'first' => '', 'middle' => '', 'last' => '', 'nationality' => ''];
                }
                $val = trim($m[2]);
                $structured[$n]['title'] = verify_is_empty_structured_value($val) ? '' : $val;
            }
        }
        if (preg_match_all('/Passenger\s+(\d+)\s+First\s+Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $mFirst, PREG_SET_ORDER)) {
            foreach ($mFirst as $m) {
                $n = (int)$m[1];
                if (!isset($structured[$n])) {
                    $structured[$n] = ['title' => '', 'first' => '', 'middle' => '', 'last' => '', 'nationality' => ''];
                }
                $val = trim($m[2]);
                $structured[$n]['first'] = verify_is_empty_structured_value($val) ? '' : $val;
            }
        }
        if (preg_match_all('/Passenger\s+(\d+)\s+Middle\s+Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $mMid, PREG_SET_ORDER)) {
            foreach ($mMid as $m) {
                $n = (int)$m[1];
                if (!isset($structured[$n])) {
                    $structured[$n] = ['title' => '', 'first' => '', 'middle' => '', 'last' => '', 'nationality' => ''];
                }
                $val = trim($m[2]);
                $structured[$n]['middle'] = verify_is_empty_structured_value($val) ? '' : $val;
            }
        }
        if (preg_match_all('/Passenger\s+(\d+)\s+Last\s+Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $mLast, PREG_SET_ORDER)) {
            foreach ($mLast as $m) {
                $n = (int)$m[1];
                if (!isset($structured[$n])) {
                    $structured[$n] = ['title' => '', 'first' => '', 'middle' => '', 'last' => '', 'nationality' => ''];
                }
                $val = trim($m[2]);
                $structured[$n]['last'] = verify_is_empty_structured_value($val) ? '' : $val;
            }
        }
        if (preg_match_all('/Passenger\s+(\d+)\s+Nationality:\s*([^|]+?)(?:\s*\||$)/', $clean, $mNat, PREG_SET_ORDER)) {
            foreach ($mNat as $m) {
                $n = (int)$m[1];
                if (!isset($structured[$n])) {
                    $structured[$n] = ['title' => '', 'first' => '', 'middle' => '', 'last' => '', 'nationality' => ''];
                }
                $val = trim($m[2]);
                $structured[$n]['nationality'] = verify_is_empty_structured_value($val) ? '' : $val;
            }
        }
        return $structured;
    }
}

if (!function_exists('verify_names_from_structured_passengers')) {
    function verify_names_from_structured_passengers($structured) {
        if (empty($structured)) {
            return [];
        }
        $maxN = max(array_map('intval', array_keys($structured)));
        $out = [];
        for ($n = 1; $n <= $maxN; $n++) {
            if (!isset($structured[$n])) {
                continue;
            }
            $row = $structured[$n];
            $first = trim($row['first'] ?? '');
            $middle = trim($row['middle'] ?? '');
            $last = trim($row['last'] ?? '');
            if ($first === '' && $middle === '' && $last === '') {
                continue;
            }
            $out[] = verify_format_last_comma_first_middle($first, $middle, $last);
        }
        return $out;
    }
}

if (!function_exists('verify_names_from_passengers_blob')) {
    function verify_names_from_passengers_blob($passengersBlob) {
        $passengersBlob = trim((string)$passengersBlob);
        if ($passengersBlob === '') {
            return [];
        }
        $parts = [];
        $currentPart = '';
        $parenDepth = 0;
        $len = strlen($passengersBlob);
        for ($i = 0; $i < $len; $i++) {
            $char = $passengersBlob[$i];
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
        if (trim($currentPart) !== '') {
            $parts[] = trim($currentPart);
        }

        $names = [];
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $toParse = $part;
            if (strpos($part, ' | ') !== false && strpos($part, '(') !== false) {
                $lastPipe = strrpos($part, ' | ');
                $toParse = trim(substr($part, $lastPipe + 3));
            }
            if (preg_match('/^(?:Mr|Mrs|Ms|Miss|Dr)?\s*(.+?)\s*\(([^)]*)\)/i', $toParse, $pMatch)) {
                $rawName = trim($pMatch[1]);
                if ($rawName !== '') {
                    $split = verify_split_full_name($rawName);
                    $names[] = verify_format_last_comma_first_middle(
                        $split['first'],
                        $split['middle'],
                        $split['last']
                    );
                }
            }
        }
        return array_values(array_filter($names));
    }
}

if (!function_exists('verify_single_hotel_guest_name')) {
    function verify_single_hotel_guest_name($clean) {
        if (preg_match('/Hotel Guest:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) {
            $n = trim($m[1]);
            if ($n !== '') {
                return $n;
            }
        }
        if (preg_match('/Guest:\s*([^|,)]+)/', $clean, $m)) {
            return trim($m[1]);
        }
        $first = '';
        $last = '';
        if (preg_match('/Hotel Guest First Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) {
            $first = trim($m[1]);
        }
        if (preg_match('/Hotel Guest Last Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) {
            $last = trim($m[1]);
        }
        $combined = trim($first . ' ' . $last);
        return $combined !== '' ? verify_format_last_comma_first_middle($first, '', $last) : '';
    }
}

if (!function_exists('verify_single_car_driver_name')) {
    function verify_single_car_driver_name($clean) {
        if (preg_match('/Driver:\s*([^(]+)\s*\(/', $clean, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/Driver:\s*([^|]+)/', $clean, $m)) {
            return trim($m[1]);
        }
        $first = '';
        $last = '';
        if (preg_match('/Driver First Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) {
            $first = trim($m[1]);
        }
        if (preg_match('/Driver Last Name:\s*([^|]+?)(?:\s*\||$)/', $clean, $m)) {
            $last = trim($m[1]);
        }
        $combined = trim($first . ' ' . $last);
        return $combined !== '' ? verify_format_last_comma_first_middle($first, '', $last) : '';
    }
}

if (!function_exists('verify_get_traveler_display_names')) {
    /**
     * @param string $remarks
     * @param string $bookingType flight|hotel|car|package|flight_hotel
     * @param string $fallbackName Account holder / default label
     * @return string[]
     */
    function verify_get_traveler_display_names($remarks, $bookingType, $fallbackName) {
        $bt = strtolower((string)$bookingType);
        $clean = verify_sanitize_remarks_for_display($remarks);
        $fallbackName = trim((string)$fallbackName);

        $flightLike = in_array($bt, ['flight', 'package', 'flight_hotel'], true);

        if ($bt === 'hotel') {
            $g = verify_single_hotel_guest_name($clean);
            return [$g !== '' ? $g : ($fallbackName !== '' ? $fallbackName : 'N/A')];
        }
        if ($bt === 'car') {
            $d = verify_single_car_driver_name($clean);
            return [$d !== '' ? $d : ($fallbackName !== '' ? $fallbackName : 'N/A')];
        }

        if ($flightLike) {
            $structured = verify_build_passenger_structured_map($clean);
            $fromStruct = verify_names_from_structured_passengers($structured);
            if (!empty($fromStruct)) {
                return $fromStruct;
            }
            if (preg_match('/Passengers:\s*(.+?)(?=\s*\|\s*(?:Passenger Count|Class|Travel Class|Seat)\s*:|$)/is', $clean, $matches)) {
                $blob = trim($matches[1]);
                $fromBlob = verify_names_from_passengers_blob($blob);
                if (!empty($fromBlob)) {
                    return $fromBlob;
                }
            }
        }

        // Legacy single-line patterns (same spirit as original verify.php)
        if (preg_match('/Passenger:\s*([^|]+)/', $clean, $matches)) {
            $one = trim($matches[1]);
            if ($one !== '') {
                return [$one];
            }
        }
        if (preg_match('/Traveler:\s*([^(]+)/', $clean, $matches)) {
            $one = trim($matches[1]);
            if ($one !== '') {
                return [$one];
            }
        }
        if (preg_match('/Guest:\s*([^|]+)/', $clean, $matches)) {
            $one = trim($matches[1]);
            if ($one !== '') {
                return [$one];
            }
        }
        if (preg_match('/Driver:\s*([^(]+)/', $clean, $matches)) {
            $one = trim($matches[1]);
            if ($one !== '') {
                return [$one];
            }
        }

        return [$fallbackName !== '' ? $fallbackName : 'N/A'];
    }
}
