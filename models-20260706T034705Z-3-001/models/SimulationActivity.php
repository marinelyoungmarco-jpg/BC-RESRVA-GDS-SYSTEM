<?php
/**
 * Simulation Activity Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the SIMULATION_ACTIVITY table.
 * Tracks user activities within the simulation system.
 */

require_once __DIR__ . '/../config/database.php';

class SimulationActivity {
    private $conn;
    private $table_name;

    public $activity_id;
    public $activity_type;
    public $start_time;
    public $end_time;
    public $status;
    public $user_id;
    public $created_at;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('simulation_activity');
    }

    /**
     * Create a new simulation activity record
     * @return bool True if successful, false otherwise
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  (activity_type, start_time, end_time, status, user_id)
                  VALUES (:activity_type, :start_time, :end_time, :status, :user_id)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":activity_type", $this->activity_type);
        $stmt->bindParam(":start_time", $this->start_time);
        $stmt->bindParam(":end_time", $this->end_time, PDO::PARAM_STR);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":user_id", $this->user_id);

        if ($stmt->execute()) {
            $this->activity_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Read a single activity by ID
     * @param int $activity_id Activity ID to retrieve
     * @return array|null Activity data or null if not found
     */
    public function readOne($activity_id) {
        $query = "SELECT activity_id, activity_type, start_time, end_time, status, user_id, created_at
                  FROM " . $this->table_name . "
                  WHERE activity_id = :activity_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":activity_id", $activity_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->activity_id = $row['activity_id'];
            $this->activity_type = $row['activity_type'];
            $this->start_time = $row['start_time'];
            $this->end_time = $row['end_time'];
            $this->status = $row['status'];
            $this->user_id = $row['user_id'];
            $this->created_at = $row['created_at'];
            return $row;
        }
        return null;
    }

    /**
     * Read all activities with optional filtering
     * @param int $user_id Optional user ID filter
     * @param string $activity_type Optional activity type filter
     * @param string $status Optional status filter
     * @return array Array of activity records
     */
    public function readAll($user_id = null, $activity_type = null, $status = null) {
        $query = "SELECT 
                    sa.activity_id, 
                    sa.activity_type, 
                    sa.start_time, 
                    sa.end_time, 
                    sa.status, 
                    sa.user_id,
                    u.name as user_name,
                    sa.created_at
                  FROM " . $this->table_name . " sa
                  LEFT JOIN " . bc_reserva_user_table() . " u ON sa.user_id = u.user_id";

        $conditions = [];
        $params = [];

        if ($user_id !== null) {
            $conditions[] = "sa.user_id = :user_id";
            $params[':user_id'] = $user_id;
        }

        if ($activity_type !== null) {
            $conditions[] = "sa.activity_type = :activity_type";
            $params[':activity_type'] = $activity_type;
        }

        if ($status !== null) {
            $conditions[] = "sa.status = :status";
            $params[':status'] = $status;
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY sa.start_time DESC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update activity information
     * @return bool True if successful, false otherwise
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET activity_type = :activity_type,
                      start_time = :start_time,
                      end_time = :end_time,
                      status = :status,
                      user_id = :user_id
                  WHERE activity_id = :activity_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":activity_type", $this->activity_type);
        $stmt->bindParam(":start_time", $this->start_time);
        $stmt->bindParam(":end_time", $this->end_time, PDO::PARAM_STR);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":user_id", $this->user_id);
        $stmt->bindParam(":activity_id", $this->activity_id);

        return $stmt->execute();
    }

    /**
     * End an activity (update end_time and status)
     * @param int $activity_id Activity ID to end
     * @return bool True if successful, false otherwise
     */
    public function endActivity($activity_id) {
        $query = "UPDATE " . $this->table_name . "
                  SET end_time = NOW(),
                      status = 'completed'
                  WHERE activity_id = :activity_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":activity_id", $activity_id);
        return $stmt->execute();
    }

    /**
     * Delete an activity
     * @param int $activity_id Activity ID to delete
     * @return bool True if successful, false otherwise
     */
    public function delete($activity_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE activity_id = :activity_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":activity_id", $activity_id);
        return $stmt->execute();
    }
}
?>

