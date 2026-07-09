<?php
/**
 * Public URL helpers — works at document root (public_html) or in a subdirectory (e.g. /BC-RESERVA).
 *
 * Optional override: set env BC_RESERVA_WEB_BASE (e.g. "/BC-RESERVA" or "") if auto-detection fails.
 */

function bc_reserva_web_base(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $override = getenv('BC_RESERVA_WEB_BASE');
    if ($override !== false && $override !== '') {
        $cached = rtrim(str_replace('\\', '/', $override), '/');
        return $cached;
    }

    $scriptPath = $_SERVER['SCRIPT_NAME'] ?? '';
    $scriptPath = str_replace('\\', '/', (string) $scriptPath);
    if ($scriptPath === '' || $scriptPath === '/') {
        $cached = '';
        return $cached;
    }

    $dir = str_replace('\\', '/', dirname($scriptPath));
    if ($dir === '/' || $dir === '.' || $dir === '') {
        $cached = '';
        return $cached;
    }

    $parts = array_values(array_filter(explode('/', trim($dir, '/'))));
    /** @var array<int, string> $appSubdirs */
    $appSubdirs = [
        'auth', 'admin', 'student', 'faculty', 'includes', 'models',
        'config', 'vendor', 'lib', 'sql', 'assets',
    ];

    while (count($parts) > 0 && in_array(end($parts), $appSubdirs, true)) {
        array_pop($parts);
    }

    if (count($parts) === 0) {
        $cached = '';
        return $cached;
    }

    $cached = '/' . implode('/', $parts);
    return $cached;
}

/**
 * True when the incoming request is HTTPS (including behind Hostinger / nginx SSL termination).
 * Without this, OAuth redirect_uri can be built as http:// while Google expects https://.
 */
function bc_reserva_https_request(): bool {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    $xfp = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
    if (is_string($xfp) && strtolower(trim($xfp)) === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') {
        return true;
    }
    return false;
}

/** Absolute path from site root for links/redirects, e.g. /login.php or /BC-RESERVA/admin/dashboard.php */
function app_url(string $path = ''): string
{
    $path = ltrim(str_replace('\\', '/', $path), '/');
    $base = bc_reserva_web_base();

    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    if ($base === '') {
        return '/' . $path;
    }
    return $base . '/' . $path;
}

/**
 * Set to true only for temporary diagnostics (e.g. shows exception message on login failure).
 * Never leave true on a public production site.
 */
if (!defined('BC_RESERVA_DEBUG')) {
    define('BC_RESERVA_DEBUG', false);
}
