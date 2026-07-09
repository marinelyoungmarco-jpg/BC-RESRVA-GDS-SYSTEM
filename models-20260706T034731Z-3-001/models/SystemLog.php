<?php
/**
 * System Log Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the SYSTEM_LOG table.
 * Used for logging system events and errors for admin review.
 */

require_once __DIR__ . '/../config/database.php';

class SystemLog {
    private $conn;
    private $table_name;

    public $log_id;
    public $log_level;
    public $log_type;
    public $message;
    public $context;
    public $user_id;
    public $ip_address;
    public $user_agent;
    public $created_at;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('system_log');
    }

    /**
     * Create a new log entry
     * @return bool True if successful, false otherwise
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  (log_level, log_type, message, context, user_id, ip_address, user_agent)
                  VALUES (:log_level, :log_type, :message, :context, :user_id, :ip_address, :user_agent)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":log_level", $this->log_level);
        $stmt->bindParam(":log_type", $this->log_type);
        $stmt->bindParam(":message", $this->message);
        
        // Handle context as JSON string
        $contextJson = null;
        if (!empty($this->context)) {
            if (is_array($this->context)) {
                $contextJson = json_encode($this->context);
            } else {
                $contextJson = $this->context;
            }
        }
        $stmt->bindParam(":context", $contextJson);
        
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":ip_address", $this->ip_address);
        $stmt->bindParam(":user_agent", $this->user_agent);

        if ($stmt->execute()) {
            $this->log_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Static method to log an event
     * @param string $level Log level (INFO, WARNING, ERROR, DEBUG, CRITICAL)
     * @param string $type Log type (authentication, booking, payment, system, etc.)
     * @param string $message Log message
     * @param array|null $context Additional context data
     * @param int|null $user_id User ID who triggered the log
     * @return bool True if successful
     */
    public static function log($level, $type, $message, $context = null, $user_id = null) {
        $log = new self();
        $log->log_level = strtoupper($level);
        $log->log_type = $type;
        $log->message = $message;
        $log->context = $context;
        $log->user_id = $user_id;
        $log->ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $log->user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        return $log->create();
    }

    /**
     * Read all logs with optional filtering
     * @param string|null $level Filter by log level
     * @param string|null $type Filter by log type
     * @param int|null $user_id Filter by user ID
     * @param int $limit Number of records to return
     * @param int $offset Offset for pagination
     * @return array Array of log records
     */
    public function readAll($level = null, $type = null, $user_id = null, $limit = 100, $offset = 0) {
        $query = "SELECT log_id, log_level, log_type, message, context, user_id, ip_address, user_agent, created_at
                  FROM " . $this->table_name;

        $conditions = [];
        $params = [];

        if ($level !== null) {
            $conditions[] = "log_level = :level";
            $params[':level'] = $level;
        }

        if ($type !== null) {
            $conditions[] = "log_type = :type";
            $params[':type'] = $type;
        }

        if ($user_id !== null) {
            $conditions[] = "user_id = :user_id";
            $params[':user_id'] = $user_id;
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();

        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Decode context JSON for each log
        foreach ($logs as &$log) {
            if (!empty($log['context'])) {
                $decoded = json_decode($log['context'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $log['context'] = $decoded;
                }
            }
        }
        
        return $logs;
    }

    /**
     * Get log count with optional filtering
     * @param string|null $level Filter by log level
     * @param string|null $type Filter by log type
     * @param int|null $user_id Filter by user ID
     * @return int Total count
     */
    public function getCount($level = null, $type = null, $user_id = null) {
        $query = "SELECT COUNT(*) as total FROM " . $this->table_name;

        $conditions = [];
        $params = [];

        if ($level !== null) {
            $conditions[] = "log_level = :level";
            $params[':level'] = $level;
        }

        if ($type !== null) {
            $conditions[] = "log_type = :type";
            $params[':type'] = $type;
        }

        if ($user_id !== null) {
            $conditions[] = "user_id = :user_id";
            $params[':user_id'] = $user_id;
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['total'];
    }

    /**
     * Read logs with advanced filtering (date range, search, role)
     * @param array $filters Filter options (level, type, user_id, date_from, date_to, search, user_role)
     * @param int $limit Number of records to return
     * @param int $offset Offset for pagination
     * @return array Array of log records
     */
    public function readAllAdvanced($filters = [], $limit = 100, $offset = 0) {
        $query = "SELECT 
                    sl.log_id, 
                    sl.log_level, 
                    sl.log_type, 
                    sl.message, 
                    sl.context, 
                    sl.user_id,
                    u.role as user_role,
                    u.name as user_name,
                    sl.ip_address, 
                    sl.user_agent, 
                    sl.created_at
                  FROM " . $this->table_name . " sl
                  LEFT JOIN " . bc_reserva_user_table() . " u ON sl.user_id = u.user_id";

        $conditions = [];
        $params = [];

        if (!empty($filters['level'])) {
            $conditions[] = "sl.log_level = :level";
            $params[':level'] = $filters['level'];
        }

        if (!empty($filters['type'])) {
            $conditions[] = "sl.log_type = :type";
            $params[':type'] = $filters['type'];
        }

        if (!empty($filters['user_id'])) {
            $conditions[] = "sl.user_id = :user_id";
            $params[':user_id'] = (int)$filters['user_id'];
        }

        if (!empty($filters['user_role'])) {
            $conditions[] = "u.role = :user_role";
            $params[':user_role'] = $filters['user_role'];
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "sl.created_at >= :date_from";
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "sl.created_at <= :date_to";
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $conditions[] = "(sl.message LIKE :search OR sl.context LIKE :search)";
            $params[':search'] = $search;
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY sl.created_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();

        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Decode context JSON for each log
        foreach ($logs as &$log) {
            if (!empty($log['context'])) {
                $decoded = json_decode($log['context'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $log['context'] = $decoded;
                }
            }
        }
        
        return $logs;
    }

    /**
     * Get log count with advanced filtering
     * @param array $filters Filter options
     * @return int Total count
     */
    public function getCountAdvanced($filters = []) {
        $query = "SELECT COUNT(*) as total 
                  FROM " . $this->table_name . " sl
                  LEFT JOIN " . bc_reserva_user_table() . " u ON sl.user_id = u.user_id";

        $conditions = [];
        $params = [];

        if (!empty($filters['level'])) {
            $conditions[] = "sl.log_level = :level";
            $params[':level'] = $filters['level'];
        }

        if (!empty($filters['type'])) {
            $conditions[] = "sl.log_type = :type";
            $params[':type'] = $filters['type'];
        }

        if (!empty($filters['user_id'])) {
            $conditions[] = "sl.user_id = :user_id";
            $params[':user_id'] = (int)$filters['user_id'];
        }

        if (!empty($filters['user_role'])) {
            $conditions[] = "u.role = :user_role";
            $params[':user_role'] = $filters['user_role'];
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "sl.created_at >= :date_from";
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "sl.created_at <= :date_to";
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';
            $conditions[] = "(sl.message LIKE :search OR sl.context LIKE :search)";
            $params[':search'] = $search;
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['total'];
    }

    /**
     * Delete old logs (cleanup - only for maintenance, not for editing individual logs)
     * @param int $days Number of days to keep logs
     * @return bool True if successful
     */
    public function deleteOldLogs($days = 90) {
        $query = "DELETE FROM " . $this->table_name . "
                  WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY)";

        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':days', (int)$days, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Helper methods for specific log types
     */
    public static function logUserRegistration($email, $success = true, $user_id = null) {
        $level = $success ? 'INFO' : 'ERROR';
        $message = $success ? "User registration successful: {$email}" : "User registration failed: {$email}";
        $context = ['email' => $email, 'action' => 'registration', 'success' => $success];
        return self::log($level, 'user_registration', $message, $context, $user_id);
    }

    public static function logOTPVerification($email, $success = true, $user_id = null) {
        $level = $success ? 'INFO' : 'WARNING';
        $message = $success ? "OTP verified successfully: {$email}" : "OTP verification failed: {$email}";
        $context = ['email' => $email, 'action' => 'otp_verification', 'success' => $success];
        return self::log($level, 'otp_verification', $message, $context, $user_id);
    }

    /**
     * Get latest login timestamp per user (for session "minutes left" display).
     * @param array $userIds List of user IDs
     * @return array [user_id => Unix timestamp of last login], only entries that have a login
     */
    public function getLatestLoginTimes(array $userIds) {
        $out = [];
        if (empty($userIds)) {
            return $out;
        }
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $query = "SELECT user_id, MAX(created_at) AS last_login_at
                  FROM " . $this->table_name . "
                  WHERE log_type = 'user_login' AND user_id IN ($placeholders)
                  GROUP BY user_id";
        $stmt = $this->conn->prepare($query);
        foreach (array_values($userIds) as $i => $id) {
            $stmt->bindValue($i + 1, (int)$id, PDO::PARAM_INT);
        }
        $stmt->execute();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $out[(int)$row['user_id']] = strtotime($row['last_login_at']);
        }
        return $out;
    }

    /**
     * Get latest logout timestamp per user (to know if session is still active).
     * @param array $userIds List of user IDs
     * @return array [user_id => Unix timestamp of last logout], only entries that have a logout
     */
    public function getLatestLogoutTimes(array $userIds) {
        $out = [];
        if (empty($userIds)) {
            return $out;
        }
        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $query = "SELECT user_id, MAX(created_at) AS last_logout_at
                  FROM " . $this->table_name . "
                  WHERE log_type = 'user_logout' AND user_id IN ($placeholders)
                  GROUP BY user_id";
        $stmt = $this->conn->prepare($query);
        foreach (array_values($userIds) as $i => $id) {
            $stmt->bindValue($i + 1, (int)$id, PDO::PARAM_INT);
        }
        $stmt->execute();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $out[(int)$row['user_id']] = strtotime($row['last_logout_at']);
        }
        return $out;
    }

    public static function logUserLogin($user_id, $role, $provider = 'local') {
        $message = "User login: User ID {$user_id} ({$role}) via {$provider}";
        $context = ['user_id' => $user_id, 'role' => $role, 'provider' => $provider, 'action' => 'login'];
        return self::log('INFO', 'user_login', $message, $context, $user_id);
    }

    public static function logUserLogout($user_id, $role) {
        $message = "User logout: User ID {$user_id} ({$role})";
        $context = ['user_id' => $user_id, 'role' => $role, 'action' => 'logout'];
        return self::log('INFO', 'user_logout', $message, $context, $user_id);
    }

    public static function logBookingConfirmation($booking_id, $booking_type, $user_id) {
        $message = "Booking confirmed: Booking #{$booking_id} ({$booking_type})";
        $context = ['booking_id' => $booking_id, 'booking_type' => $booking_type, 'action' => 'booking_confirmation'];
        return self::log('INFO', 'booking_confirmation', $message, $context, $user_id);
    }

    public static function logBookingCancellation($booking_id, $booking_type, $user_id) {
        $message = "Booking cancelled: Booking #{$booking_id} ({$booking_type})";
        $context = ['booking_id' => $booking_id, 'booking_type' => $booking_type, 'action' => 'booking_cancellation'];
        return self::log('WARNING', 'booking_cancellation', $message, $context, $user_id);
    }

    public static function logPackageBooking($booking_id, $user_id) {
        $message = "Package booking created: Booking #{$booking_id}";
        $context = ['booking_id' => $booking_id, 'action' => 'package_booking'];
        return self::log('INFO', 'package_booking', $message, $context, $user_id);
    }

    public static function logETicketGeneration($booking_id, $user_id, $success = true) {
        $level = $success ? 'INFO' : 'ERROR';
        $message = $success ? "E-ticket generated: Booking #{$booking_id}" : "E-ticket generation failed: Booking #{$booking_id}";
        $context = ['booking_id' => $booking_id, 'action' => 'eticket_generation', 'success' => $success];
        return self::log($level, 'eticket_generation', $message, $context, $user_id);
    }

    public static function logEmailSent($booking_id, $email, $success = true, $user_id = null) {
        $level = $success ? 'INFO' : 'ERROR';
        $message = $success ? "Email sent successfully to {$email}" : "Email sending failed to {$email}";
        $context = ['booking_id' => $booking_id, 'email' => $email, 'action' => 'email_sent', 'success' => $success];
        return self::log($level, 'email_notification', $message, $context, $user_id);
    }

    public static function logSMSSent($booking_id, $phone, $success = true, $user_id = null) {
        $level = $success ? 'INFO' : 'ERROR';
        $message = $success ? "SMS sent successfully to {$phone}" : "SMS sending failed to {$phone}";
        $context = ['booking_id' => $booking_id, 'phone' => $phone, 'action' => 'sms_sent', 'success' => $success];
        return self::log($level, 'sms_notification', $message, $context, $user_id);
    }

    public static function logAdminAction($action, $description, $admin_id, $context = null) {
        $message = "Admin action: {$action} - {$description}";
        $logContext = array_merge(['action' => $action, 'description' => $description], (array)$context);
        return self::log('INFO', 'admin_action', $message, $logContext, $admin_id);
    }
}
?>
