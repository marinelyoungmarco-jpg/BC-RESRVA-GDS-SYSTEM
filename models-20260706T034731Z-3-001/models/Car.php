<?php
/**
 * Car Model
 * BC-RESERVA – GDS Booking Simulator
 *
 * Handles CRUD operations for the CAR table.
 * Works with or without the optional rental fields (brand, transmission, etc.).
 */

require_once __DIR__ . '/../config/database.php';

class Car {
    private $conn;
    private $table_name;

    /** @var bool|null Cached: does CAR table have the 'brand' column (new schema)? */
    private static $hasNewColumns = null;

    /** System-wide default rental terms (no per-car terms field in admin) */
    const DEFAULT_TERMS = 'Car requested';
    const DEFAULT_REMARKS = 'CMN-NC';

    public $car_id;
    public $brand;
    public $model;
    public $type;
    public $transmission;
    public $fuel_type;
    public $seating_capacity;
    public $location;
    public $availability_status;
    public $with_driver;
    public $price_per_day;
    public $phone;
    public $address;
    public $terms;
    public $remarks;
    public $created_at;
    public $updated_at;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('car');
    }

    /**
     * Check if CAR table has the new rental columns (brand, transmission, etc.).
     * @return bool
     */
    private function hasNewColumns() {
        if (self::$hasNewColumns !== null) {
            return self::$hasNewColumns;
        }
        try {
            $stmt = $this->conn->query("SHOW COLUMNS FROM " . $this->table_name . " LIKE 'brand'");
            self::$hasNewColumns = $stmt && $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            self::$hasNewColumns = false;
        }
        return self::$hasNewColumns;
    }

    /**
     * Ensure a car row has all keys expected by the admin (fill missing with null/default).
     */
    private function normalizeRow(array $row) {
        $defaults = [
            'brand' => null,
            'transmission' => null,
            'fuel_type' => null,
            'seating_capacity' => null,
            'availability_status' => 'Available',
            'with_driver' => 'No',
        ];
        return $row + $defaults;
    }

    public function create() {
        if ($this->hasNewColumns()) {
            $query = "INSERT INTO " . $this->table_name . "
                      (brand, model, type, transmission, fuel_type, seating_capacity, location, availability_status, with_driver, price_per_day, phone, address, terms, remarks)
                      VALUES (:brand, :model, :type, :transmission, :fuel_type, :seating_capacity, :location, :availability_status, :with_driver, :price_per_day, :phone, :address, :terms, :remarks)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(":brand", $this->brand ?? null);
            $stmt->bindParam(":model", $this->model);
            $stmt->bindParam(":type", $this->type);
            $stmt->bindValue(":transmission", $this->transmission ?? null);
            $stmt->bindValue(":fuel_type", $this->fuel_type ?? null);
            $stmt->bindValue(":seating_capacity", $this->seating_capacity ?? null);
            $stmt->bindValue(":location", $this->location ?? null);
            $stmt->bindValue(":availability_status", $this->availability_status ?? 'Available');
            $stmt->bindValue(":with_driver", $this->with_driver ?? 'No');
            $stmt->bindParam(":price_per_day", $this->price_per_day);
            $stmt->bindValue(":phone", $this->phone ?? null);
            $stmt->bindValue(":address", $this->address ?? null);
            $stmt->bindValue(":terms", $this->terms ?? self::DEFAULT_TERMS);
            $stmt->bindValue(":remarks", $this->remarks ?? self::DEFAULT_REMARKS);
        } else {
            $modelValue = trim(($this->brand ? $this->brand . ' ' : '') . $this->model);
            $query = "INSERT INTO " . $this->table_name . "
                      (model, type, location, price_per_day, phone, address, terms, remarks)
                      VALUES (:model, :type, :location, :price_per_day, :phone, :address, :terms, :remarks)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":model", $modelValue);
            $stmt->bindParam(":type", $this->type);
            $stmt->bindValue(":location", $this->location ?? null);
            $stmt->bindParam(":price_per_day", $this->price_per_day);
            $stmt->bindValue(":phone", $this->phone ?? null);
            $stmt->bindValue(":address", $this->address ?? null);
            $stmt->bindValue(":terms", $this->terms ?? self::DEFAULT_TERMS);
            $stmt->bindValue(":remarks", $this->remarks ?? self::DEFAULT_REMARKS);
        }

        if ($stmt->execute()) {
            $this->car_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    public function readOne($car_id) {
        if ($this->hasNewColumns()) {
            $query = "SELECT car_id, brand, model, type, transmission, fuel_type, seating_capacity, location, availability_status, with_driver, price_per_day, phone, address, terms, remarks, created_at, updated_at
                      FROM " . $this->table_name . " WHERE car_id = :car_id LIMIT 1";
        } else {
            $query = "SELECT car_id, model, type, location, price_per_day, phone, address, terms, remarks, created_at, updated_at
                      FROM " . $this->table_name . " WHERE car_id = :car_id LIMIT 1";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":car_id", $car_id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $row = $this->normalizeRow($row);
            $this->car_id = $row['car_id'];
            $this->brand = $row['brand'] ?? null;
            $this->model = $row['model'];
            $this->type = $row['type'];
            $this->transmission = $row['transmission'] ?? null;
            $this->fuel_type = $row['fuel_type'] ?? null;
            $this->seating_capacity = $row['seating_capacity'] ?? null;
            $this->location = $row['location'] ?? null;
            $this->availability_status = $row['availability_status'] ?? 'Available';
            $this->with_driver = $row['with_driver'] ?? 'No';
            $this->price_per_day = $row['price_per_day'];
            $this->phone = $row['phone'] ?? null;
            $this->address = $row['address'] ?? null;
            $this->terms = $row['terms'] ?? self::DEFAULT_TERMS;
            $this->remarks = $row['remarks'] ?? self::DEFAULT_REMARKS;
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return $row;
        }
        return null;
    }

    public function readAll($type = null, $price_min = null, $price_max = null, $location = null) {
        if ($this->hasNewColumns()) {
            $query = "SELECT car_id, brand, model, type, transmission, fuel_type, seating_capacity, location, availability_status, with_driver, price_per_day, phone, address, terms, remarks, created_at, updated_at FROM " . $this->table_name;
            $order = " ORDER BY price_per_day ASC, brand ASC, model ASC";
        } else {
            $query = "SELECT car_id, model, type, location, price_per_day, phone, address, terms, remarks, created_at, updated_at FROM " . $this->table_name;
            $order = " ORDER BY price_per_day ASC, model ASC";
        }

        $conditions = [];
        $params = [];

        if ($type !== null && $type !== '') {
            $conditions[] = "type = :type";
            $params[':type'] = $type;
        }
        if ($price_min !== null) {
            $conditions[] = "price_per_day >= :price_min";
            $params[':price_min'] = $price_min;
        }
        if ($price_max !== null) {
            $conditions[] = "price_per_day <= :price_max";
            $params[':price_max'] = $price_max;
        }
        if ($location !== null && $location !== '') {
            $conditions[] = "location LIKE :location";
            $params[':location'] = '%' . $location . '%';
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }
        $query .= $order;

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'normalizeRow'], $rows);
    }

    public function update() {
        if ($this->hasNewColumns()) {
            $query = "UPDATE " . $this->table_name . "
                      SET brand = :brand, model = :model, type = :type, transmission = :transmission, fuel_type = :fuel_type, seating_capacity = :seating_capacity,
                          location = :location, availability_status = :availability_status, with_driver = :with_driver, price_per_day = :price_per_day,
                          phone = :phone, address = :address, terms = :terms, remarks = :remarks
                      WHERE car_id = :car_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(":brand", $this->brand ?? null);
            $stmt->bindParam(":model", $this->model);
            $stmt->bindParam(":type", $this->type);
            $stmt->bindValue(":transmission", $this->transmission ?? null);
            $stmt->bindValue(":fuel_type", $this->fuel_type ?? null);
            $stmt->bindValue(":seating_capacity", $this->seating_capacity ?? null);
            $stmt->bindValue(":location", $this->location ?? null);
            $stmt->bindValue(":availability_status", $this->availability_status ?? 'Available');
            $stmt->bindValue(":with_driver", $this->with_driver ?? 'No');
            $stmt->bindParam(":price_per_day", $this->price_per_day);
            $stmt->bindValue(":phone", $this->phone ?? null);
            $stmt->bindValue(":address", $this->address ?? null);
            $stmt->bindValue(":terms", $this->terms ?? self::DEFAULT_TERMS);
            $stmt->bindValue(":remarks", $this->remarks ?? self::DEFAULT_REMARKS);
            $stmt->bindParam(":car_id", $this->car_id);
        } else {
            $modelValue = trim(($this->brand ? $this->brand . ' ' : '') . $this->model);
            $query = "UPDATE " . $this->table_name . "
                      SET model = :model, type = :type, location = :location, price_per_day = :price_per_day, phone = :phone, address = :address, terms = :terms, remarks = :remarks
                      WHERE car_id = :car_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":model", $modelValue);
            $stmt->bindParam(":type", $this->type);
            $stmt->bindValue(":location", $this->location ?? null);
            $stmt->bindParam(":price_per_day", $this->price_per_day);
            $stmt->bindValue(":phone", $this->phone ?? null);
            $stmt->bindValue(":address", $this->address ?? null);
            $stmt->bindValue(":terms", $this->terms ?? self::DEFAULT_TERMS);
            $stmt->bindValue(":remarks", $this->remarks ?? self::DEFAULT_REMARKS);
            $stmt->bindParam(":car_id", $this->car_id);
        }

        return $stmt->execute();
    }

    public function delete($car_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE car_id = :car_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":car_id", $car_id);
        return $stmt->execute();
    }
}
