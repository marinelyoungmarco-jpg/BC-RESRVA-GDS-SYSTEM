<?php
/**
 * Notification Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the NOTIFICATION table.
 * Manages system notifications related to bookings.
 */

require_once __DIR__ . '/../config/database.php';

class Notification {
    private $conn;
    private $table_name;
    private $booking_item_table;

    public $notification_id;
    public $type;
    public $content;
    public $sent_date;
    public $booking_item_id;
    public $created_at;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('notification');
        $this->booking_item_table = bc_reserva_ident('booking_item');
    }

    /**
     * Create a new notification record
     * @return bool True if successful, false otherwise
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  (type, content, sent_date, booking_item_id)
                  VALUES (:type, :content, :sent_date, :booking_item_id)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":sent_date", $this->sent_date);
        $stmt->bindParam(":booking_item_id", $this->booking_item_id);

        if ($stmt->execute()) {
            $this->notification_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Read a single notification by ID
     * @param int $notification_id Notification ID to retrieve
     * @return array|null Notification data or null if not found
     */
    public function readOne($notification_id) {
        $query = "SELECT 
                    n.notification_id, 
                    n.type, 
                    n.content, 
                    n.sent_date, 
                    n.booking_item_id,
                    bi.booking_type,
                    n.created_at
                  FROM " . $this->table_name . " n
                  LEFT JOIN " . $this->booking_item_table . " bi ON n.booking_item_id = bi.booking_item_id
                  WHERE n.notification_id = :notification_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":notification_id", $notification_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->notification_id = $row['notification_id'];
            $this->type = $row['type'];
            $this->content = $row['content'];
            $this->sent_date = $row['sent_date'];
            $this->booking_item_id = $row['booking_item_id'];
            $this->created_at = $row['created_at'];
            return $row;
        }
        return null;
    }

    /**
     * Read all notifications with optional filtering
     * @param int $booking_item_id Optional booking item ID filter
     * @param string $type Optional notification type filter
     * @return array Array of notification records
     */
    public function readAll($booking_item_id = null, $type = null) {
        $query = "SELECT 
                    n.notification_id, 
                    n.type, 
                    n.content, 
                    n.sent_date, 
                    n.booking_item_id,
                    bi.booking_type,
                    n.created_at
                  FROM " . $this->table_name . " n
                  LEFT JOIN " . $this->booking_item_table . " bi ON n.booking_item_id = bi.booking_item_id";

        $conditions = [];
        $params = [];

        if ($booking_item_id !== null) {
            $conditions[] = "n.booking_item_id = :booking_item_id";
            $params[':booking_item_id'] = $booking_item_id;
        }

        if ($type !== null) {
            $conditions[] = "n.type = :type";
            $params[':type'] = $type;
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY n.sent_date DESC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update notification information
     * @return bool True if successful, false otherwise
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET type = :type,
                      content = :content,
                      sent_date = :sent_date,
                      booking_item_id = :booking_item_id
                  WHERE notification_id = :notification_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":content", $this->content);
        $stmt->bindParam(":sent_date", $this->sent_date);
        $stmt->bindParam(":booking_item_id", $this->booking_item_id);
        $stmt->bindParam(":notification_id", $this->notification_id);

        return $stmt->execute();
    }

    /**
     * Delete a notification
     * @param int $notification_id Notification ID to delete
     * @return bool True if successful, false otherwise
     */
    public function delete($notification_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE notification_id = :notification_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":notification_id", $notification_id);
        return $stmt->execute();
    }

    /**
     * Get notifications for a student (via their booking items)
     * @param int $student_id Student ID
     * @param int $limit Optional limit (default: 10)
     * @return array Array of notification records
     */
    public function getStudentNotifications($student_id, $limit = 10) {
        $query = "SELECT 
                    n.notification_id, 
                    n.type, 
                    n.content, 
                    n.sent_date, 
                    n.booking_item_id,
                    bi.booking_type,
                    bi.student_id,
                    n.created_at
                  FROM " . $this->table_name . " n
                  INNER JOIN " . $this->booking_item_table . " bi ON n.booking_item_id = bi.booking_item_id
                  WHERE bi.student_id = :student_id
                  ORDER BY n.sent_date DESC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id, PDO::PARAM_INT);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>

