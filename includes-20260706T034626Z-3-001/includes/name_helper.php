<?php
/**
 * Name helper for parsing stored user name into first/last for form defaults.
 * BC-RESERVA – GDS Booking Simulator
 *
 * Stored format: "LastName, FirstName MiddleName"
 * @param string $name Full name from user record
 * @return array ['first_name' => string, 'last_name' => string]
 */
function parseStudentNameForFields($name) {
    $first_name = '';
    $last_name = '';
    if (!empty($name) && strpos($name, ', ') !== false) {
        list($last_name, $rest) = array_pad(explode(', ', $name, 2), 2, '');
        $t = preg_split('/\s+/', trim($rest), 2, PREG_SPLIT_NO_EMPTY);
        $first_name = $t[0] ?? '';
    } elseif (!empty($name)) {
        $first_name = trim($name);
    }
    return ['first_name' => $first_name, 'last_name' => $last_name];
}
