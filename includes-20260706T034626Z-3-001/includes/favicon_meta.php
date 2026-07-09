<?php
/**
 * Tab favicon + Apple touch icon — uses assets/images/red_logo.png (same as header branding).
 */
if (!function_exists('app_url')) {
    require_once __DIR__ . '/../config/app_path.php';
}
$iconAbs = __DIR__ . '/../assets/images/red_logo.png';
$iconHref = app_url('assets/images/red_logo.png');
if (is_file($iconAbs)) {
    $iconHref .= '?v=' . filemtime($iconAbs);
}
?>
<link rel="icon" type="image/png" href="<?php echo htmlspecialchars($iconHref, ENT_QUOTES, 'UTF-8'); ?>">
<link rel="apple-touch-icon" href="<?php echo htmlspecialchars($iconHref, ENT_QUOTES, 'UTF-8'); ?>">
