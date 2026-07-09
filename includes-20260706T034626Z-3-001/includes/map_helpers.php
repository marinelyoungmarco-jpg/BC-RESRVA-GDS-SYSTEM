<?php
/**
 * Map helpers for hotel location display (Google Maps link + static map image).
 * BC-RESERVA – GDS Booking Simulator
 */

/**
 * Get Google Maps URL for a hotel (link to open in maps).
 * Prefers google_maps_link, then builds from lat/lng.
 *
 * @param array $hotel Hotel row with google_maps_link, latitude, longitude, hotel_name, location
 * @return string|null URL or null if no data
 */
function hotel_google_maps_url($hotel) {
    if (!empty($hotel['google_maps_link'])) {
        return $hotel['google_maps_link'];
    }
    if (!empty($hotel['latitude']) && !empty($hotel['longitude'])) {
        return 'https://www.google.com/maps?q=' . urlencode($hotel['latitude'] . ',' . $hotel['longitude']);
    }
    $query = trim(($hotel['hotel_name'] ?? '') . ' ' . ($hotel['location'] ?? '') . ' Philippines');
    if ($query === ' Philippines') {
        return null;
    }
    return 'https://www.google.com/maps/search/?api=1&query=' . urlencode($query);
}

/**
 * Get Google Static Map image URL for a hotel (thumbnail).
 * Returns null if no lat/lng or API key.
 *
 * @param array $hotel Hotel row with latitude, longitude
 * @param int $width Width in pixels (default 280)
 * @param int $height Height in pixels (default 140)
 * @return string|null Image URL or null
 */
function hotel_static_map_url($hotel, $width = 280, $height = 140) {
    $lat = $hotel['latitude'] ?? null;
    $lng = $hotel['longitude'] ?? null;
    if ($lat === null || $lng === null || $lat === '' || $lng === '') {
        return null;
    }
    $configPath = __DIR__ . '/../config/google_maps_config.php';
    if (!file_exists($configPath)) {
        return null;
    }
    $config = require $configPath;
    $key = $config['api_key'] ?? '';
    if (empty($key) || empty($config['enabled'])) {
        return null;
    }
    $center = (float)$lat . ',' . (float)$lng;
    return 'https://maps.googleapis.com/maps/api/staticmap?center=' . $center
        . '&zoom=15&size=' . (int)$width . 'x' . (int)$height
        . '&markers=color:red%7C' . $center
        . '&key=' . urlencode($key);
}
