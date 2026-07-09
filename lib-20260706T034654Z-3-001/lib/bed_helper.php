<?php
/**
 * Bed Helper - BC-RESERVA GDS Booking Simulator
 *
 * Extracts available bed preference options from room bed_type strings.
 * Returns full descriptive labels e.g. "2 Single Beds", "1 Double Bed".
 */

if (!function_exists('extractBedOptionsFromBedType')) {
    /**
     * Extract bed preference options from a bed_type description string as full phrases.
     * @param string $bed_type e.g. "1 Double Bed or 2 Single Beds", "1 King Bed"
     * @return array Array of full option labels: ['1 Double Bed', '2 Single Beds'], etc.
     */
    function extractBedOptionsFromBedType($bed_type) {
        $default_full = ['1 single bed', '2 single beds', '1 double bed', '2 twin beds', '1 queen bed', '1 king bed'];
        if (empty(trim($bed_type ?? ''))) {
            return $default_full;
        }
        $options = [];
        $parts = preg_split('/\s+or\s+|\s+and\s+|,/i', $bed_type, -1, PREG_SPLIT_NO_EMPTY);
        foreach ($parts as $part) {
            $part = trim($part);
            if (preg_match('/^(\d+)\s*(single|twin|double|queen|king)\s*bed(s?)/i', $part, $m)) {
                $num = (int) $m[1];
                $type = ucfirst(strtolower($m[2]));
                $word = ($num === 1) ? 'Bed' : 'Beds';
                $options[] = $num . ' ' . $type . ' ' . $word;
            }
        }
        $options = array_unique($options);
        if (!empty($options)) {
            return array_values($options);
        }
        $bed_lower = strtolower($bed_type);
        $fallback = [];
        if (preg_match('/\bsingle\b/', $bed_lower)) $fallback[] = '2 single beds';
        if (preg_match('/\btwin\b/', $bed_lower)) $fallback[] = '2 twin beds';
        if (preg_match('/\bdouble\b/', $bed_lower)) $fallback[] = '1 double bed';
        if (preg_match('/\bqueen\b/', $bed_lower)) $fallback[] = '1 queen bed';
        if (preg_match('/\bking\b/', $bed_lower)) $fallback[] = '1 king bed';
        return !empty($fallback) ? array_unique($fallback) : $default_full;
    }
}
