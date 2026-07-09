<?php
/**
 * Shared **city-only** location list for admin Manage Cars / Manage Hotels filters (and car location datalist).
 * No airport codes (e.g. Manila (MNL)) and no full airport names — only city names.
 * Merges: Philippine reference cities + HOTEL + CAR + FLIGHT (origin/destination), each normalized to city.
 */

require_once __DIR__ . '/../models/Hotel.php';

/**
 * Reduce a stored location string to a primary city name for display/filter matching.
 * Handles "City (CODE)", "City (CODE) - detail", and "City, Country".
 */
function admin_normalize_location_to_city($loc) {
    $loc = trim((string) $loc);
    if ($loc === '') {
        return '';
    }
    // Car-style suffix: "Manila (MNL) - NAIA Terminal 1"
    if (preg_match('/\s+-\s+/', $loc)) {
        $loc = trim(preg_split('/\s+-\s+/', $loc, 2)[0]);
    }
    // "City (CODE)"
    if (preg_match('/^(.+?)\s*\([^)]+\)\s*$/u', $loc, $m)) {
        return trim($m[1]);
    }
    // "City, Country" or "City, Province"
    if (preg_match('/^([^,]+),/u', $loc, $m)) {
        return trim($m[1]);
    }
    return $loc;
}

/**
 * Static reference cities (derived from the same route list as seeds; no codes or airport names).
 *
 * @return array Non-empty unique city strings (unsorted)
 */
function admin_philippines_reference_locations(): array {
    $philippine_airports = array_unique([
        'Manila (MNL)', 'Cebu (CEB)', 'Davao (DVO)', 'Legazpi (DRP)', 'Boracay (MPH)',
        'Puerto Princesa (PPS)', 'Iloilo (ILO)', 'Bacolod (BCD)', 'Clark (CRK)',
        'General Santos (GES)', 'Cagayan de Oro (CGY)', 'Zamboanga (ZAM)', 'Naga (WNP)',
        'Tacloban (TAC)', 'Kalibo (KLO)', 'Tagbilaran (TAG)', 'Dumaguete (DGT)',
        'Butuan (BXU)', 'Surigao (SUG)', 'Roxas (RXS)', 'Laoag (LAO)', 'Tuguegarao (TUG)',
        'Cauayan (CYZ)', 'San Jose (SJI)', 'Busuanga (USU)', 'El Nido (ENI)', 'Siargao (IAO)',
        'Bohol (TAG)', 'Camiguin (CGM)', 'Cotabato (CBO)',
    ]);

    $set = [];
    foreach ($philippine_airports as $airport) {
        $city = admin_normalize_location_to_city($airport);
        if ($city !== '') {
            $set[$city] = true;
        }
    }
    foreach (['Baguio', 'Metro Manila'] as $extra) {
        $set[trim($extra)] = true;
    }

    return array_keys($set);
}

/** @deprecated Kept for legacy callers */
function admin_location_canonical_cities(): array {
    return ['Manila', 'Cebu', 'Davao', 'Boracay', 'Clark'];
}

/**
 * @param array|null $carRows If provided (e.g. from Car::readAll()), avoids a second DB read on Manage Cars.
 * @return array Sorted unique non-empty city names
 */
function admin_merged_location_filter_options(?array $carRows = null): array {
    $hotelModel = new Hotel();

    $set = [];
    foreach (admin_philippines_reference_locations() as $city) {
        $city = trim((string) $city);
        if ($city !== '') {
            $set[$city] = true;
        }
    }
    foreach ($hotelModel->readDistinctLocations() as $loc) {
        $city = admin_normalize_location_to_city($loc);
        if ($city !== '') {
            $set[$city] = true;
        }
    }

    require_once __DIR__ . '/../models/Flight.php';
    $flightModel = new Flight();
    foreach ($flightModel->readDistinctRouteLocations() as $loc) {
        $city = admin_normalize_location_to_city($loc);
        if ($city !== '') {
            $set[$city] = true;
        }
    }

    if ($carRows === null) {
        require_once __DIR__ . '/../models/Car.php';
        $carModel = new Car();
        $carRows = $carModel->readAll();
    }
    foreach ($carRows as $c) {
        $city = admin_normalize_location_to_city($c['location'] ?? '');
        if ($city !== '') {
            $set[$city] = true;
        }
    }

    $opts = array_keys($set);
    sort($opts, SORT_NATURAL | SORT_FLAG_CASE);

    return $opts;
}
