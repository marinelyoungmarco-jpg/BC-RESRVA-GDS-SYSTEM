<?php
/**
 * Database Configuration
 * BC-RESERVA – GDS Booking Simulator
 *
 * Connection: defaults for local XAMPP; override via env vars or config/database.local.php (recommended on Hostinger).
 * Table names: resolved from information_schema after connect so Linux case matches your import (flight vs FLIGHT).
 */

/**
 * @var string|null Quoted identifier for the user table (`user`, `USER`, …).
 */
$GLOBALS['bc_reserva_user_table_quoted'] = null;

/**
 * @var array<string, string>|null Map LOWER(table_name) => quoted MySQL identifier `` `Name` ``
 */
$GLOBALS['bc_reserva_table_cache'] = null;

/**
 * Optional: getenv helper
 */
function bc_reserva_env(string $key, ?string $default = null): ?string {
    $v = getenv($key);
    if ($v !== false && $v !== '') {
        return $v;
    }
    return $default;
}

/**
 * Quoted user table name (reserved word USER — backticks).
 */
function bc_reserva_user_table(): string {
    if ($GLOBALS['bc_reserva_user_table_quoted'] !== null) {
        return $GLOBALS['bc_reserva_user_table_quoted'];
    }
    $env = bc_reserva_env('BC_RESERVA_USER_TABLE');
    if ($env !== null) {
        $ident = str_replace('`', '', trim($env));
        return '`' . $ident . '`';
    }
    /* Hostinger/Linux imports are usually lowercase `user`; Windows schema.sql may use USER — resolved on CONNECT */
    return '`user`';
}

/**
 * Scan current schema table names into cache (Linux case-sensitive tables).
 */
function bc_reserva_warm_table_cache(?PDO $pdo): void {
    if ($pdo === null) {
        return;
    }
    if ($GLOBALS['bc_reserva_table_cache'] !== null) {
        return;
    }
    $GLOBALS['bc_reserva_table_cache'] = [];
    try {
        $stmt = $pdo->query(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
        );
        if ($stmt) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $name = (string)($row['TABLE_NAME'] ?? '');
                if ($name !== '') {
                    $key = strtolower($name);
                    $GLOBALS['bc_reserva_table_cache'][$key] = '`' . str_replace('`', '``', $name) . '`';
                }
            }
        }
    } catch (Throwable $e) {
        error_log('bc_reserva_warm_table_cache: ' . $e->getMessage());
    }
}

/**
 * Resolve USER table and sync cache entry `user`.
 */
function bc_reserva_resolve_user_table(?PDO $pdo): void {
    if ($pdo === null || $GLOBALS['bc_reserva_user_table_quoted'] !== null) {
        return;
    }

    try {
        $stmt = $pdo->query(
            "SELECT TABLE_NAME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
             AND LOWER(TABLE_NAME) = 'user'
             LIMIT 1"
        );
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
        if ($row && !empty($row['TABLE_NAME'])) {
            $name = str_replace('`', '', (string) $row['TABLE_NAME']);
            $GLOBALS['bc_reserva_user_table_quoted'] = '`' . $name . '`';
            if (is_array($GLOBALS['bc_reserva_table_cache'])) {
                $GLOBALS['bc_reserva_table_cache']['user'] = $GLOBALS['bc_reserva_user_table_quoted'];
            }
            return;
        }
    } catch (Throwable $e) {
        error_log('bc_reserva_resolve_user_table: ' . $e->getMessage());
    }

    /* Warm cache already listed every TABLE_NAME — reuse if INFORMATION_SCHEMA filtered query missed */
    if (is_array($GLOBALS['bc_reserva_table_cache']) && isset($GLOBALS['bc_reserva_table_cache']['user'])) {
        $GLOBALS['bc_reserva_user_table_quoted'] = $GLOBALS['bc_reserva_table_cache']['user'];
        return;
    }

    $env = bc_reserva_env('BC_RESERVA_USER_TABLE');
    if ($env !== null) {
        $ident = str_replace('`', '', trim($env));
        $GLOBALS['bc_reserva_user_table_quoted'] = '`' . $ident . '`';
    } else {
        $GLOBALS['bc_reserva_user_table_quoted'] = '`user`';
    }
    if (is_array($GLOBALS['bc_reserva_table_cache'])) {
        $GLOBALS['bc_reserva_table_cache']['user'] = $GLOBALS['bc_reserva_user_table_quoted'];
    }
}

/**
 * True if a table exists in the current schema (after warm). Logical key: flight, flight_fare, booking_item, …
 */
function bc_reserva_has_table(string $logicalLower): bool {
    $logicalLower = strtolower(trim($logicalLower));
    if ($logicalLower === 'user') {
        return $GLOBALS['bc_reserva_user_table_quoted'] !== null
            || (is_array($GLOBALS['bc_reserva_table_cache']) && isset($GLOBALS['bc_reserva_table_cache']['user']));
    }
    return is_array($GLOBALS['bc_reserva_table_cache'])
        && isset($GLOBALS['bc_reserva_table_cache'][$logicalLower]);
}

/**
 * Quoted table identifier for SQL. Use logical lowercase names: flight, hotel, booking_item, flight_fare, seat_hold, …
 */
function bc_reserva_ident(string $logical): string {
    $logical = strtolower(trim($logical));
    if ($logical === 'user') {
        return bc_reserva_user_table();
    }
    if (is_array($GLOBALS['bc_reserva_table_cache']) && isset($GLOBALS['bc_reserva_table_cache'][$logical])) {
        return $GLOBALS['bc_reserva_table_cache'][$logical];
    }

    $envKey = 'BC_RESERVA_TABLE_' . strtoupper($logical);
    $env = bc_reserva_env($envKey);
    if ($env !== null) {
        $ident = str_replace('`', '', trim($env));
        return '`' . $ident . '`';
    }

    /* Fallback when cache not warmed: match typical Hostinger/phpMyAdmin lowercase exports (see your u*_bc_reserva DB) */
    static $defaults = [
        'flight' => 'flight',
        'flight_fare' => 'flight_fare',
        'flight_cabin_class' => 'flight_cabin_class',
        'hotel' => 'hotel',
        'car' => 'car',
        'booking_item' => 'booking_item',
        'simulation_activity' => 'simulation_activity',
        'system_log' => 'system_log',
        'sms_log' => 'sms_log',
        'otp' => 'otp',
        'notification' => 'notification',
        'e_ticket' => 'e_ticket',
        'settings' => 'settings',
        'room_type' => 'room_type',
        'flight_seat' => 'flight_seat',
        'aircraft' => 'aircraft',
        'seat_hold' => 'seat_hold',
    ];
    $bare = $defaults[$logical] ?? $logical;

    return '`' . str_replace('`', '', $bare) . '`';
}

class Database {
    /** Last PDO connection failure (for diagnostics; see BC_RESERVA_DEBUG login messages). */
    private static ?string $lastConnectionError = null;

    private $host = 'localhost';
    private $db_name = 'bc_reserva';
    private $username = 'root';
    private $password = '';
    private $conn;

    public static function getLastConnectionError(): ?string {
        return self::$lastConnectionError;
    }

    public function __construct() {
        $this->loadConfig();
    }

    private function loadConfig(): void {
        $local = [];
        $localPath = __DIR__ . '/database.local.php';
        if (is_readable($localPath)) {
            $loaded = include $localPath;
            if (is_array($loaded)) {
                $local = $loaded;
            }
        }

        $this->host = $local['host']
            ?? bc_reserva_env('BC_RESERVA_DB_HOST')
            ?? bc_reserva_env('MYSQL_HOST')
            ?? 'localhost';

        $this->db_name = $local['dbname']
            ?? $local['database']
            ?? $local['db_name']
            ?? bc_reserva_env('BC_RESERVA_DB_NAME')
            ?? bc_reserva_env('MYSQL_DATABASE')
            ?? 'bc_reserva';

        $this->username = $local['username']
            ?? $local['user']
            ?? bc_reserva_env('BC_RESERVA_DB_USER')
            ?? bc_reserva_env('MYSQL_USER')
            ?? 'root';

        if (array_key_exists('password', $local)) {
            $this->password = (string)$local['password'];
        } else {
            $p = bc_reserva_env('BC_RESERVA_DB_PASSWORD');
            if ($p !== null) {
                $this->password = $p;
            } else {
                $p2 = bc_reserva_env('MYSQL_PASSWORD');
                $this->password = $p2 !== null ? $p2 : '';
            }
        }
    }

    /**
     * @return PDO|null
     */
    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                'mysql:host=' . $this->host . ';dbname=' . $this->db_name . ';charset=utf8mb4',
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            bc_reserva_warm_table_cache($this->conn);
            bc_reserva_resolve_user_table($this->conn);
            self::$lastConnectionError = null;
        } catch (PDOException $exception) {
            $msg = $exception->getMessage();
            if ($this->username === 'root' && $this->password === '') {
                $msg .= ' — PHP is using XAMPP defaults (root, no password). Hostinger requires config/database.local.php with your hPanel MySQL user and password; the file must live next to config/database.php and return the array keys host, dbname, username, password.';
            }
            self::$lastConnectionError = $msg;
            error_log('Database connection failed: ' . $exception->getMessage());
        }

        return $this->conn;
    }
}
