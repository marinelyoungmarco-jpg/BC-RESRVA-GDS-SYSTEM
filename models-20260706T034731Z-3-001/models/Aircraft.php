<?php
/**
 * Aircraft Model
 * BC-RESERVA – GDS Booking Simulator
 *
 * Handles read operations for the AIRCRAFT master table.
 * Used for aircraft dropdown and seat capacity in flight management.
 */

require_once __DIR__ . '/../config/database.php';

class Aircraft {
    private $conn;
    private $table_name;

    public $aircraft_id;
    public $name;
    public $capacity;
    public $total_rows;
    public $seat_layout;
    public $exit_rows;
    public $created_at;
    public $updated_at;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('aircraft');
    }

    /**
     * Read all aircraft (for dropdowns)
     * @return array
     */
    public function readAll() {
        $query = "SELECT aircraft_id, name, capacity, total_rows, seat_layout, exit_rows, created_at, updated_at
                  FROM " . $this->table_name . "
                  ORDER BY capacity ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Read one aircraft by ID
     * @param int $aircraft_id
     * @return array|null
     */
    public function readOne($aircraft_id) {
        $query = "SELECT aircraft_id, name, capacity, total_rows, seat_layout, exit_rows, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE aircraft_id = :aircraft_id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":aircraft_id", $aircraft_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $this->aircraft_id = (int)$row['aircraft_id'];
            $this->name = $row['name'];
            $this->capacity = (int)$row['capacity'];
            $this->total_rows = isset($row['total_rows']) ? (int)$row['total_rows'] : null;
            $this->seat_layout = $row['seat_layout'] ?? '3-3';
            $this->exit_rows = $row['exit_rows'] ?? null;
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return $row;
        }
        return null;
    }

    /**
     * Update aircraft config (total_rows, seat_layout, exit_rows).
     * @return bool
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET total_rows = :total_rows,
                      seat_layout = :seat_layout,
                      exit_rows = :exit_rows,
                      updated_at = NOW()
                  WHERE aircraft_id = :aircraft_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(":total_rows", $this->total_rows !== null && $this->total_rows !== '' ? (int)$this->total_rows : null);
        $stmt->bindValue(":seat_layout", $this->seat_layout ?? '3-3');
        $stmt->bindValue(":exit_rows", $this->exit_rows !== null && $this->exit_rows !== '' ? trim($this->exit_rows) : null);
        $stmt->bindParam(":aircraft_id", $this->aircraft_id);
        return $stmt->execute();
    }
}
?>
