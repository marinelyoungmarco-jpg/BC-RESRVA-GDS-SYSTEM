<?php
/**
 * Settings Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the SETTINGS table.
 * Manages system-wide configuration settings.
 */

require_once __DIR__ . '/../config/database.php';

class Settings {
    private $conn;
    private $table_name;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('settings');
        if ($this->conn === null) {
            error_log('Settings: database connection is null (check config/database.php or database.local.php).');
        }
    }

    /**
     * Get a setting value by key
     * @param string $key Setting key
     * @param mixed $default Default value if setting not found
     * @return mixed Setting value or default
     */
    public function get($key, $default = null) {
        if ($this->conn === null) {
            return $default;
        }
        
        try {
            $query = "SELECT setting_value FROM " . $this->table_name . " WHERE setting_key = :key LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":key", $key);
            $stmt->execute();
            
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? $row['setting_value'] : $default;
        } catch (Exception $e) {
            error_log("Settings::get() error: " . $e->getMessage());
            return $default;
        }
    }

    /**
     * Set a setting value
     * @param string $key Setting key
     * @param mixed $value Setting value
     * @param string $description Optional description
     * @param int $updated_by User ID who updated the setting
     * @return bool True if successful, false otherwise
     */
    public function set($key, $value, $description = null, $updated_by = null) {
        if ($this->conn === null) {
            error_log("Settings::set() error: Database connection is null");
            return false;
        }
        
        try {
            $query = "INSERT INTO " . $this->table_name . " 
                      (setting_key, setting_value, description, updated_by)
                      VALUES (:key, :value, :description, :updated_by)
                      ON DUPLICATE KEY UPDATE 
                      setting_value = :value_update,
                      description = COALESCE(:description_update, description),
                      updated_by = :updated_by_update";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":key", $key);
            $stmt->bindParam(":value", $value);
            $stmt->bindValue(":description", $description);
            $stmt->bindValue(":updated_by", $updated_by);
            // Bind update parameters separately
            $stmt->bindParam(":value_update", $value);
            $stmt->bindValue(":description_update", $description);
            $stmt->bindValue(":updated_by_update", $updated_by);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Settings::set() error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all settings
     * @return array Array of all settings
     */
    public function getAll() {
        if ($this->conn === null) {
            return [];
        }
        $query = "SELECT setting_id, setting_key, setting_value, description, updated_at, updated_by
                  FROM " . $this->table_name . "
                  ORDER BY setting_key";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Booking IDs assigned to a faculty member (setting_key booking_faculty_{booking_item_id}).
     * Targeted query — avoids loading the entire settings table (Hostinger timeouts / memory on large SETTINGS rows).
     *
     * @param int|string $facultyId
     * @return int[]
     */
    public function getBookingItemIdsForFaculty($facultyId) {
        if ($this->conn === null || $facultyId === null || $facultyId === '') {
            return [];
        }
        try {
            $fid = trim((string) $facultyId);
            if ($fid === '') {
                return [];
            }
            $query = "SELECT setting_key FROM " . $this->table_name . "
                      WHERE setting_key LIKE 'booking_faculty_%' AND setting_value = :fid";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':fid', $fid, PDO::PARAM_STR);
            $stmt->execute();
            $ids = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $key = isset($row['setting_key']) ? (string) $row['setting_key'] : '';
                if (strpos($key, 'booking_faculty_') !== 0) {
                    continue;
                }
                $idStr = substr($key, strlen('booking_faculty_'));
                if ($idStr !== '' && ctype_digit($idStr)) {
                    $ids[] = (int) $idStr;
                }
            }
            return $ids;
        } catch (Exception $e) {
            error_log('Settings::getBookingItemIdsForFaculty: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Check if website is open
     * Checks both manual status and scheduled open/close times
     * Website opens at scheduled open time and closes at scheduled close time
     * Supports multiple schedule periods
     * All times are based on Philippine time (Asia/Manila)
     * @return bool True if website is open, false if closed
     */
    public function isWebsiteOpen() {
        // Set timezone to Philippine time
        date_default_timezone_set('Asia/Manila');
        
        // Check if schedule is enabled
        $scheduleEnabled = $this->get('schedule_enabled', '0') === '1';
        
        if ($scheduleEnabled) {
            $periods = $this->getScheduledPeriods();
            $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
            
            // Check if now falls within any schedule period
            $earliestOpen = null;
            foreach ($periods as $period) {
                $openTime = new DateTime($period['open_time'], new DateTimeZone('Asia/Manila'));
                $closeTime = new DateTime($period['close_time'], new DateTimeZone('Asia/Manila'));
                if ($earliestOpen === null || $openTime < $earliestOpen) {
                    $earliestOpen = $openTime;
                }
                if ($now >= $openTime && $now < $closeTime) {
                    return true;
                }
            }
            
            // Not within any period - if before earliest open, use manual status
            if ($earliestOpen !== null && $now < $earliestOpen) {
                $status = $this->get('website_status', 'open');
                return strtolower($status) === 'open';
            }
            // After all periods or between periods - closed
            if (!empty($periods)) {
                return false;
            }
        }
        
        // Fall back to manual status if schedule not enabled or no times set
        $status = $this->get('website_status', 'open');
        return strtolower($status) === 'open';
    }
    
    /**
     * Check if schedule is enabled
     * @return bool True if schedule is enabled
     */
    public function isScheduleEnabled() {
        return $this->get('schedule_enabled', '0') === '1';
    }
    
    /**
     * Get scheduled open time (first period, backward compatibility)
     * @return string|null Scheduled open time or null
     */
    public function getScheduledOpenTime() {
        $periods = $this->getScheduledPeriods();
        if (!empty($periods)) {
            return $periods[0]['open_time'] ?? $this->get('scheduled_open_time');
        }
        return $this->get('scheduled_open_time');
    }
    
    /**
     * Get scheduled close time (first period, backward compatibility)
     * @return string|null Scheduled close time or null
     */
    public function getScheduledCloseTime() {
        $periods = $this->getScheduledPeriods();
        if (!empty($periods)) {
            return $periods[0]['close_time'] ?? $this->get('scheduled_close_time');
        }
        return $this->get('scheduled_close_time');
    }
    
    /**
     * Get all scheduled periods (multiple open/close windows)
     * @return array Array of ['open_time' => string, 'close_time' => string]
     */
    public function getScheduledPeriods() {
        $json = $this->get('scheduled_periods');
        if (empty($json)) {
            // Backward compatibility: use single open/close if no periods
            $open = $this->get('scheduled_open_time');
            $close = $this->get('scheduled_close_time');
            if (!empty($open) && !empty($close)) {
                return [['open_time' => $open, 'close_time' => $close]];
            }
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }
    
    /**
     * Set scheduled periods (multiple open/close windows)
     * @param array $periods Array of ['open_time' => string, 'close_time' => string]
     * @param int $updated_by User ID who updated the setting
     * @return bool True if successful
     */
    public function setScheduledPeriods(array $periods, $updated_by = null) {
        $validPeriods = [];
        foreach ($periods as $p) {
            if (!empty($p['open_time']) && !empty($p['close_time']) && $p['open_time'] < $p['close_time']) {
                $validPeriods[] = [
                    'open_time' => $p['open_time'],
                    'close_time' => $p['close_time']
                ];
            }
        }
        usort($validPeriods, function($a, $b) {
            return strcmp($a['open_time'], $b['open_time']);
        });
        $json = json_encode($validPeriods);
        $r = $this->set('scheduled_periods', $json, 'Multiple schedule periods (JSON)', $updated_by);
        // Also update legacy single schedule for backward compatibility (first period)
        if (!empty($validPeriods)) {
            $this->set('scheduled_open_time', $validPeriods[0]['open_time'], null, $updated_by);
            $this->set('scheduled_close_time', $validPeriods[0]['close_time'], null, $updated_by);
        }
        return $r;
    }
    
    /**
     * Set schedule settings (single period, backward compatibility)
     * @param bool $enabled Whether schedule is enabled
     * @param string|null $openTime Scheduled open time (YYYY-MM-DD HH:MM:SS)
     * @param string|null $closeTime Scheduled close time (YYYY-MM-DD HH:MM:SS)
     * @param int $updated_by User ID who updated the setting
     * @return bool True if successful
     */
    public function setSchedule($enabled, $openTime = null, $closeTime = null, $updated_by = null) {
        $result1 = $this->set('schedule_enabled', $enabled ? '1' : '0', 'Enable scheduled open/close', $updated_by);
        if ($openTime && $closeTime && $openTime < $closeTime) {
            $this->setScheduledPeriods([['open_time' => $openTime, 'close_time' => $closeTime]], $updated_by);
        }
        $result2 = $this->set('scheduled_open_time', $openTime, 'Scheduled date/time to open website', $updated_by);
        $result3 = $this->set('scheduled_close_time', $closeTime, 'Scheduled date/time to close website', $updated_by);
        return $result1 && $result2 && $result3;
    }

    /**
     * Get maintenance message
     * @return string Maintenance message
     */
    public function getMaintenanceMessage() {
        return $this->get('maintenance_message', 'The website is currently closed. Please check back later.');
    }

    /**
     * Set website status
     * @param string $status 'open' or 'closed'
     * @param int $updated_by User ID who updated the setting
     * @return bool True if successful
     */
    public function setWebsiteStatus($status, $updated_by = null) {
        return $this->set('website_status', strtolower($status), 'Website availability: open or closed', $updated_by);
    }
}
?>

