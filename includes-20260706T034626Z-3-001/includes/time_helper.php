<?php
/**
 * Time helper – 30-minute interval options for dropdowns
 * BC-RESERVA – GDS Booking Simulator
 */

/**
 * Normalize time string to nearest 30 minutes (HH:MM).
 * @param string $time Time like "10:00", "10:15", "10:45"
 * @param string $default Default if empty
 * @return string HH:MM
 */
function normalizeTimeTo30Min($time, $default = '10:00') {
    if ($time === null || $time === '') {
        return $default;
    }
    $parts = explode(':', trim($time));
    $h = (int)($parts[0] ?? 0);
    $m = (int)($parts[1] ?? 0);
    $m = (int)round($m / 30) * 30;
    if ($m >= 60) {
        $m = 0;
        $h++;
    }
    $h = $h % 24;
    return sprintf('%02d:%02d', $h, $m);
}

/**
 * Get 30-minute interval time options for dropdowns.
 * @return array [ '00:00' => '12:00 AM', '00:30' => '12:30 AM', ... ]
 */
function getTimeOptions30Min() {
    $opts = [];
    for ($h = 0; $h < 24; $h++) {
        foreach ([0, 30] as $m) {
            $val = sprintf('%02d:%02d', $h, $m);
            $opts[$val] = date('g:i A', strtotime($val));
        }
    }
    return $opts;
}

/**
 * Echo <option> elements for a time dropdown (30 min intervals).
 * @param string $selected Selected value (HH:MM), will be normalized to 30 min
 * @param string $default Default if selected is empty
 */
function renderTimeOptions30Min($selected, $default = '10:00') {
    $selected = normalizeTimeTo30Min($selected, $default);
    foreach (getTimeOptions30Min() as $value => $label) {
        echo '<option value="' . htmlspecialchars($value) . '"' . ($value === $selected ? ' selected' : '') . '>' . htmlspecialchars($label) . '</option>';
    }
}
