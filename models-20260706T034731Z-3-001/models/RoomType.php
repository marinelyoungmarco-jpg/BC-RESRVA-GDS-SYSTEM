<?php
/**
 * Room Type Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the ROOM_TYPE table.
 * Manages room types for hotels (admin-managed).
 */

require_once __DIR__ . '/../config/database.php';

class RoomType {
    private $conn;
    private $table_name;

    public $room_type_id;
    public $hotel_id;
    public $type_name;
    public $description;
    public $bed_type;
    public $max_occupancy;
    public $size;
    public $amenities;
    public $price_per_night;
    public $image_path;
    public $status;
    public $display_order;
    public $created_at;
    public $updated_at;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('room_type');
    }

    /**
     * Create a new room type
     * @return bool True if successful, false otherwise
     */
    public function create() {
        // Check if table exists
        if (!$this->tableExists()) {
            return false;
        }

        $query = "INSERT INTO " . $this->table_name . "
                  (hotel_id, type_name, description, bed_type, max_occupancy, size, amenities, price_per_night, image_path, status, display_order)
                  VALUES (:hotel_id, :type_name, :description, :bed_type, :max_occupancy, :size, :amenities, :price_per_night, :image_path, :status, :display_order)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":hotel_id", $this->hotel_id);
        $stmt->bindParam(":type_name", $this->type_name);
        $stmt->bindValue(":description", $this->description ?? null);
        $stmt->bindValue(":bed_type", $this->bed_type ?? null);
        $stmt->bindParam(":max_occupancy", $this->max_occupancy);
        $stmt->bindValue(":size", $this->size ?? null);
        
        // Handle amenities as JSON
        $amenitiesJson = null;
        if (!empty($this->amenities)) {
            if (is_array($this->amenities)) {
                $amenitiesJson = json_encode($this->amenities);
            } else {
                $amenitiesJson = $this->amenities;
            }
        }
        $stmt->bindValue(":amenities", $amenitiesJson);
        
        $stmt->bindParam(":price_per_night", $this->price_per_night);
        $stmt->bindValue(":image_path", $this->image_path ?? null);
        $stmt->bindValue(":status", $this->status ?? 'active');
        $stmt->bindValue(":display_order", $this->display_order ?? 0);

        if ($stmt->execute()) {
            $this->room_type_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Read a single room type by ID
     * @param int $room_type_id Room type ID to retrieve
     * @return array|null Room type data or null if not found
     */
    public function readOne($room_type_id) {
        if (!$this->tableExists()) {
            return null;
        }

        $query = "SELECT room_type_id, hotel_id, type_name, description, bed_type, max_occupancy, size, amenities, 
                         price_per_night, image_path, status, display_order, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE room_type_id = :room_type_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":room_type_id", $room_type_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($row) {
            // Decode amenities JSON
            if (!empty($row['amenities'])) {
                $decoded = json_decode($row['amenities'], true);
                $row['amenities'] = $decoded !== null ? $decoded : [];
            } else {
                $row['amenities'] = [];
            }
        }
        
        return $row ? $row : null;
    }

    /**
     * Read all room types for a specific hotel
     * @param int $hotel_id Hotel ID
     * @param bool $active_only Only return active room types
     * @return array Array of room types
     */
    public function readByHotel($hotel_id, $active_only = false) {
        if (!$this->tableExists()) {
            return [];
        }

        $query = "SELECT room_type_id, hotel_id, type_name, description, bed_type, max_occupancy, size, amenities, 
                         price_per_night, image_path, status, display_order, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE hotel_id = :hotel_id";
        
        if ($active_only) {
            $query .= " AND status = 'active'";
        }
        
        // Order by price (lower price first), then by type name
        $query .= " ORDER BY price_per_night ASC, type_name ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":hotel_id", $hotel_id);
        $stmt->execute();

        $room_types = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // Decode amenities JSON
            if (!empty($row['amenities'])) {
                $decoded = json_decode($row['amenities'], true);
                $row['amenities'] = $decoded !== null ? $decoded : [];
            } else {
                $row['amenities'] = [];
            }
            $room_types[] = $row;
        }

        return $room_types;
    }

    /**
     * Update a room type
     * @return bool True if successful, false otherwise
     */
    public function update() {
        if (!$this->tableExists()) {
            return false;
        }

        $query = "UPDATE " . $this->table_name . "
                  SET type_name = :type_name,
                      description = :description,
                      bed_type = :bed_type,
                      max_occupancy = :max_occupancy,
                      size = :size,
                      amenities = :amenities,
                      price_per_night = :price_per_night,
                      image_path = :image_path,
                      status = :status,
                      display_order = :display_order
                  WHERE room_type_id = :room_type_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":room_type_id", $this->room_type_id);
        $stmt->bindParam(":type_name", $this->type_name);
        $stmt->bindValue(":description", $this->description ?? null);
        $stmt->bindValue(":bed_type", $this->bed_type ?? null);
        $stmt->bindParam(":max_occupancy", $this->max_occupancy);
        $stmt->bindValue(":size", $this->size ?? null);
        
        // Handle amenities as JSON
        $amenitiesJson = null;
        if (!empty($this->amenities)) {
            if (is_array($this->amenities)) {
                $amenitiesJson = json_encode($this->amenities);
            } else {
                $amenitiesJson = $this->amenities;
            }
        }
        $stmt->bindValue(":amenities", $amenitiesJson);
        
        $stmt->bindParam(":price_per_night", $this->price_per_night);
        $stmt->bindValue(":image_path", $this->image_path ?? null);
        $stmt->bindValue(":status", $this->status ?? 'active');
        $stmt->bindValue(":display_order", $this->display_order ?? 0);

        return $stmt->execute();
    }

    /**
     * Delete a room type
     * @param int $room_type_id Room type ID to delete
     * @return bool True if successful, false otherwise
     */
    public function delete($room_type_id) {
        if (!$this->tableExists()) {
            return false;
        }

        $query = "DELETE FROM " . $this->table_name . " WHERE room_type_id = :room_type_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":room_type_id", $room_type_id);
        return $stmt->execute();
    }

    /**
     * Check if ROOM_TYPE table exists
     * @return bool
     */
    private function tableExists() {
        return bc_reserva_has_table('room_type');
    }
}
