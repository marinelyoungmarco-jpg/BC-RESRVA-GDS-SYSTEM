<?php
/**
 * Hotel Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the HOTEL table.
 * Manages hotel information available for booking simulation.
 */

require_once __DIR__ . '/../config/database.php';

class Hotel {
    private $conn;
    private $table_name;

    public $hotel_id;
    public $hotel_name;
    public $location;
    public $city;
    public $country;
    public $latitude;
    public $longitude;
    public $google_maps_link;
    public $category;
    public $description;
    public $check_in_time;
    public $check_out_time;
    public $status;
    public $price;
    public $available_rooms;
    public $phone;
    public $email;
    public $address;
    public $terms;
    public $remarks;
    public $created_at;
    public $updated_at;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('hotel');
    }

    /**
     * Create a new hotel record
     * @return bool True if successful, false otherwise
     */
    public function create() {
        // Get available columns dynamically
        $availableColumns = $this->getAvailableColumns();
        
        // Build column and value lists based on what exists
        $columns = [];
        $values = [];
        $params = [];
        
        // Required columns
        if (in_array('hotel_name', $availableColumns)) {
            $columns[] = 'hotel_name';
            $values[] = ':hotel_name';
            $params[':hotel_name'] = $this->hotel_name;
        }
        if (in_array('location', $availableColumns)) {
            $columns[] = 'location';
            $values[] = ':location';
            $params[':location'] = $this->location;
        }
        if (in_array('price', $availableColumns)) {
            $columns[] = 'price';
            $values[] = ':price';
            $params[':price'] = $this->price;
        }
        
        // Optional new columns
        $optionalFields = [
            'city' => $this->city ?? null,
            'country' => $this->country ?? null,
            'latitude' => $this->latitude ?? null,
            'longitude' => $this->longitude ?? null,
            'google_maps_link' => $this->google_maps_link ?? null,
            'category' => $this->category ?? null,
            'description' => $this->description ?? null,
            'check_in_time' => $this->check_in_time ?? '14:00:00',
            'check_out_time' => $this->check_out_time ?? '12:00:00',
            'status' => $this->status ?? 'active',
            'available_rooms' => $this->available_rooms ?? 10,
            'phone' => $this->phone ?? null,
            'email' => $this->email ?? null,
            'address' => $this->address ?? null,
            'terms' => $this->terms ?? 'Room requested',
            'remarks' => $this->remarks ?? 'CMN-NC'
        ];
        
        foreach ($optionalFields as $field => $value) {
            if (in_array($field, $availableColumns)) {
                $columns[] = $field;
                $values[] = ':' . $field;
                $params[':' . $field] = $value;
            }
        }
        
        $query = "INSERT INTO " . $this->table_name . " (" . implode(', ', $columns) . ")
                  VALUES (" . implode(', ', $values) . ")";

        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        if ($stmt->execute()) {
            $this->hotel_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Read a single hotel by ID
     * @param int $hotel_id Hotel ID to retrieve
     * @return array|null Hotel data or null if not found
     */
    public function readOne($hotel_id) {
        // Get available columns dynamically
        $availableColumns = $this->getAvailableColumns();
        
        // Base columns that should always exist
        $baseColumns = ['hotel_id', 'hotel_name', 'location', 'price', 'created_at', 'updated_at'];
        
        // New columns that might not exist yet
        $newColumns = ['city', 'country', 'latitude', 'longitude', 'google_maps_link', 'category', 'description', 
                       'check_in_time', 'check_out_time', 'status', 'available_rooms', 
                       'phone', 'email', 'address', 'terms', 'remarks'];
        
        // Build column list
        $selectColumns = [];
        foreach (array_merge($baseColumns, $newColumns) as $col) {
            if (in_array($col, $availableColumns)) {
                $selectColumns[] = $col;
            }
        }
        
        $query = "SELECT " . implode(', ', $selectColumns) . " FROM " . $this->table_name . "
                  WHERE hotel_id = :hotel_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":hotel_id", $hotel_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->hotel_id = $row['hotel_id'];
            $this->hotel_name = $row['hotel_name'];
            $this->location = $row['location'];
            $this->city = $row['city'] ?? null;
            $this->country = $row['country'] ?? null;
            $this->latitude = $row['latitude'] ?? null;
            $this->longitude = $row['longitude'] ?? null;
            $this->google_maps_link = $row['google_maps_link'] ?? null;
            $this->category = $row['category'] ?? null;
            $this->description = $row['description'] ?? null;
            $this->check_in_time = $row['check_in_time'] ?? '14:00:00';
            $this->check_out_time = $row['check_out_time'] ?? '12:00:00';
            $this->status = $row['status'] ?? 'active';
            $this->price = $row['price'];
            $this->available_rooms = $row['available_rooms'] ?? 10;
            $this->phone = $row['phone'] ?? null;
            $this->email = $row['email'] ?? null;
            $this->address = $row['address'] ?? null;
            $this->terms = $row['terms'] ?? 'Room requested';
            $this->remarks = $row['remarks'] ?? 'CMN-NC';
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return $row;
        }
        return null;
    }

    /**
     * Get available columns in HOTEL table
     * @return array Array of column names
     */
    private function getAvailableColumns() {
        $query = "SHOW COLUMNS FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $columns = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $columns[] = $row['Field'];
        }
        return $columns;
    }

    /**
     * Distinct non-empty location values for admin filters and dropdowns.
     * @return array List of location strings
     */
    public function readDistinctLocations() {
        $query = "SELECT DISTINCT location FROM " . $this->table_name . "
                  WHERE location IS NOT NULL AND TRIM(location) <> ''
                  ORDER BY location ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map('strval', array_column($rows, 'location'));
    }

    /**
     * Read all hotels with optional filtering
     * @param string $location Optional location filter
     * @param float $price_min Optional minimum price filter
     * @param float $price_max Optional maximum price filter
     * @param bool $locationExact If true, match location exactly (admin picklist); if false, LIKE %location% (student search)
     * @return array Array of hotel records
     */
    public function readAll($location = null, $price_min = null, $price_max = null, $locationExact = false) {
        // Get available columns dynamically
        $availableColumns = $this->getAvailableColumns();
        
        // Base columns that should always exist
        $baseColumns = ['hotel_id', 'hotel_name', 'location', 'price', 'created_at', 'updated_at'];
        
        // New columns that might not exist yet
        $newColumns = ['city', 'country', 'latitude', 'longitude', 'google_maps_link', 'category', 'description', 
                       'check_in_time', 'check_out_time', 'status', 'available_rooms', 
                       'phone', 'email', 'address', 'terms', 'remarks'];
        
        // Build column list
        $selectColumns = [];
        foreach (array_merge($baseColumns, $newColumns) as $col) {
            if (in_array($col, $availableColumns)) {
                $selectColumns[] = $col;
            }
        }
        
        $query = "SELECT " . implode(', ', $selectColumns) . " FROM " . $this->table_name;

        $conditions = [];
        $params = [];

        if ($location !== null && $location !== '') {
            if ($locationExact) {
                $conditions[] = "location = :location";
                $params[':location'] = $location;
            } else {
                $conditions[] = "location LIKE :location";
                $params[':location'] = '%' . $location . '%';
            }
        }

        if ($price_min !== null) {
            $conditions[] = "price >= :price_min";
            $params[':price_min'] = $price_min;
        }

        if ($price_max !== null) {
            $conditions[] = "price <= :price_max";
            $params[':price_max'] = $price_max;
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY price ASC, hotel_name ASC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update hotel information
     * @return bool True if successful, false otherwise
     */
    public function update() {
        // Get available columns dynamically
        $availableColumns = $this->getAvailableColumns();
        
        // Build SET clause based on what exists
        $setParts = [];
        $params = [];
        
        // Required fields
        if (in_array('hotel_name', $availableColumns)) {
            $setParts[] = 'hotel_name = :hotel_name';
            $params[':hotel_name'] = $this->hotel_name;
        }
        if (in_array('location', $availableColumns)) {
            $setParts[] = 'location = :location';
            $params[':location'] = $this->location;
        }
        if (in_array('price', $availableColumns)) {
            $setParts[] = 'price = :price';
            $params[':price'] = $this->price;
        }
        
        // Optional new columns
        $optionalFields = [
            'city' => $this->city ?? null,
            'country' => $this->country ?? null,
            'latitude' => $this->latitude ?? null,
            'longitude' => $this->longitude ?? null,
            'google_maps_link' => $this->google_maps_link ?? null,
            'category' => $this->category ?? null,
            'description' => $this->description ?? null,
            'check_in_time' => $this->check_in_time ?? '14:00:00',
            'check_out_time' => $this->check_out_time ?? '12:00:00',
            'status' => $this->status ?? 'active',
            'available_rooms' => $this->available_rooms ?? 10,
            'phone' => $this->phone ?? null,
            'email' => $this->email ?? null,
            'address' => $this->address ?? null,
            'terms' => $this->terms ?? 'Room requested',
            'remarks' => $this->remarks ?? 'CMN-NC'
        ];
        
        foreach ($optionalFields as $field => $value) {
            if (in_array($field, $availableColumns)) {
                $setParts[] = $field . ' = :' . $field;
                $params[':' . $field] = $value;
            }
        }
        
        if (empty($setParts)) {
            // No fields to update
            return false;
        }
        
        $query = "UPDATE " . $this->table_name . "
                  SET " . implode(', ', $setParts) . "
                  WHERE hotel_id = :hotel_id";

        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':hotel_id', $this->hotel_id);

        $result = $stmt->execute();
        
        // Log error if update failed
        if (!$result) {
            $errorInfo = $stmt->errorInfo();
            error_log("Hotel update failed for ID {$this->hotel_id}: " . ($errorInfo[2] ?? 'Unknown error'));
        }
        
        return $result;
    }

    /**
     * Delete a hotel
     * @param int $hotel_id Hotel ID to delete
     * @return bool True if successful, false otherwise
     */
    public function delete($hotel_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE hotel_id = :hotel_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":hotel_id", $hotel_id);
        return $stmt->execute();
    }
}
?>

