<?php
/**
 * Flight Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the FLIGHT table.
 * Manages flight information available for booking simulation.
 */

require_once __DIR__ . '/../config/database.php';

class Flight {
    private $conn;
    /** @var string Quoted FLIGHT table */
    private $table_name;
    /** @var string Quoted FLIGHT_FARE table */
    private $fare_table;

    public $flight_id;
    public $airline;
    public $origin;
    public $destination;
    public $price;
    public $departure_date;
    public $arrival_date;
    public $stops;
    public $stop_1_airport;
    public $stop_1_arrival;
    public $stop_1_departure;
    public $stop_2_airport;
    public $stop_2_arrival;
    public $stop_2_departure;
    public $aircraft_id;
    public $aircraft;
    public $meal;
    public $seat;
    public $fare_class;
    public $cabin_baggage_kg;
    public $checked_baggage_kg;
    public $flight_status;
    public $total_seats;
    public $created_at;
    public $updated_at;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('flight');
        $this->fare_table = bc_reserva_ident('flight_fare');
    }

    /**
     * Create a new flight record
     * @return bool True if successful, false otherwise
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  (airline, origin, destination, price, departure_date, arrival_date, stops, 
                   stop_1_airport, stop_1_arrival, stop_1_departure, 
                   stop_2_airport, stop_2_arrival, stop_2_departure,
                   aircraft_id, aircraft, meal, seat, fare_class, cabin_baggage_kg, checked_baggage_kg, flight_status, total_seats)
                  VALUES (:airline, :origin, :destination, :price, :departure_date, :arrival_date, :stops,
                          :stop_1_airport, :stop_1_arrival, :stop_1_departure,
                          :stop_2_airport, :stop_2_arrival, :stop_2_departure,
                          :aircraft_id, :aircraft, :meal, :seat, :fare_class, :cabin_baggage_kg, :checked_baggage_kg, :flight_status, :total_seats)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":airline", $this->airline);
        $stmt->bindParam(":origin", $this->origin);
        $stmt->bindParam(":destination", $this->destination);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":departure_date", $this->departure_date);
        $stmt->bindParam(":arrival_date", $this->arrival_date);
        $stmt->bindValue(":stops", $this->stops ?? 0);
        $stmt->bindValue(":stop_1_airport", $this->stop_1_airport ?? null);
        $stmt->bindValue(":stop_1_arrival", $this->stop_1_arrival ?? null);
        $stmt->bindValue(":stop_1_departure", $this->stop_1_departure ?? null);
        $stmt->bindValue(":stop_2_airport", $this->stop_2_airport ?? null);
        $stmt->bindValue(":stop_2_arrival", $this->stop_2_arrival ?? null);
        $stmt->bindValue(":stop_2_departure", $this->stop_2_departure ?? null);
        $stmt->bindValue(":aircraft_id", $this->aircraft_id !== null && $this->aircraft_id !== '' ? (int)$this->aircraft_id : null);
        $stmt->bindValue(":aircraft", $this->aircraft ?? null);
        $stmt->bindValue(":meal", $this->meal ?? 'Snack');
        $stmt->bindValue(":seat", $this->seat ?? 'N/A');
        $stmt->bindValue(":fare_class", $this->fare_class ?? 'Economy');
        $stmt->bindValue(":cabin_baggage_kg", $this->cabin_baggage_kg !== null ? (int)$this->cabin_baggage_kg : null);
        $stmt->bindValue(":checked_baggage_kg", $this->checked_baggage_kg !== null ? (int)$this->checked_baggage_kg : null);
        $stmt->bindValue(":flight_status", $this->flight_status ?? 'Scheduled');
        $stmt->bindValue(":total_seats", $this->total_seats !== null ? (int)$this->total_seats : null);

        if ($stmt->execute()) {
            $this->flight_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Read a single flight by ID
     * @param int $flight_id Flight ID to retrieve
     * @return array|null Flight data or null if not found
     */
    public function readOne($flight_id) {
        $query = "SELECT flight_id, airline, origin, destination, price, departure_date, arrival_date, duration, 
                         stops, stop_1_airport, stop_1_arrival, stop_1_departure, 
                         stop_2_airport, stop_2_arrival, stop_2_departure,
                         aircraft_id, aircraft, meal, seat, fare_class, cabin_baggage_kg, checked_baggage_kg, flight_status, total_seats, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE flight_id = :flight_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":flight_id", $flight_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->flight_id = $row['flight_id'];
            $this->airline = $row['airline'];
            $this->origin = $row['origin'];
            $this->destination = $row['destination'];
            $this->price = $row['price'];
            $this->departure_date = $row['departure_date'];
            $this->arrival_date = $row['arrival_date'] ?? null;
            $this->stops = $row['stops'] ?? 0;
            $this->stop_1_airport = $row['stop_1_airport'] ?? null;
            $this->stop_1_arrival = $row['stop_1_arrival'] ?? null;
            $this->stop_1_departure = $row['stop_1_departure'] ?? null;
            $this->stop_2_airport = $row['stop_2_airport'] ?? null;
            $this->stop_2_arrival = $row['stop_2_arrival'] ?? null;
            $this->stop_2_departure = $row['stop_2_departure'] ?? null;
            $this->aircraft_id = isset($row['aircraft_id']) && $row['aircraft_id'] !== '' ? (int)$row['aircraft_id'] : null;
            $this->aircraft = $row['aircraft'] ?? null;
            $this->meal = $row['meal'] ?? 'Snack';
            $this->seat = $row['seat'] ?? 'N/A';
            $this->fare_class = $row['fare_class'] ?? 'Economy';
            $this->cabin_baggage_kg = isset($row['cabin_baggage_kg']) ? (int)$row['cabin_baggage_kg'] : null;
            $this->checked_baggage_kg = isset($row['checked_baggage_kg']) ? (int)$row['checked_baggage_kg'] : null;
            $this->flight_status = $row['flight_status'] ?? 'Scheduled';
            $this->total_seats = isset($row['total_seats']) ? (int)$row['total_seats'] : null;
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return $row;
        }
        return null;
    }

    /**
     * Read all flights with optional filtering.
     * Only returns flights that can still be booked (departure_date in the future).
     * @param string $origin Optional origin filter (supports partial matching with LIKE)
     * @param string $destination Optional destination filter (supports partial matching with LIKE)
     * @param string $date_from Optional departure date from filter
     * @param string $date_to Optional departure date to filter
     * @param string $fare_class Optional fare class filter (Economy, Premium Economy, Business). When provided, only flights with this fare_class are returned; NULL fare_class is treated as Economy.
     * @return array Array of flight records
     */
    public function readAll($origin = null, $destination = null, $date_from = null, $date_to = null, $fare_class = null) {
        $params = [];
        // Student UI sends "First"; admin stores "First Class"
        if ($fare_class === 'First') {
            $fare_class = 'First Class';
        }
        $useFareTable = ($fare_class !== null && $fare_class !== '') && bc_reserva_has_table('flight_fare');

        if ($useFareTable) {
            $mealExpr = $this->flightFareHasMealColumn() ? 'COALESCE(ff.meal, f.meal) AS meal' : 'f.meal';
            // LEFT JOIN: include flights with matching FLIGHT_FARE row OR legacy flights (no FLIGHT_FARE rows) where FLIGHT.fare_class matches
            $query = "SELECT f.flight_id, f.airline, f.origin, f.destination,
                             COALESCE(ff.price, f.price) AS price,
                             f.departure_date, f.arrival_date, f.duration,
                             f.stops, f.stop_1_airport, f.stop_1_arrival, f.stop_1_departure,
                             f.stop_2_airport, f.stop_2_arrival, f.stop_2_departure,
                             f.aircraft_id, f.aircraft, " . $mealExpr . ", f.seat,
                             COALESCE(ff.fare_class, f.fare_class) AS fare_class,
                             COALESCE(ff.cabin_baggage_kg, f.cabin_baggage_kg) AS cabin_baggage_kg,
                             COALESCE(ff.checked_baggage_kg, f.checked_baggage_kg) AS checked_baggage_kg,
                             f.flight_status, f.total_seats, f.created_at, f.updated_at
                      FROM " . $this->table_name . " f
                      LEFT JOIN " . $this->fare_table . " ff ON f.flight_id = ff.flight_id AND ff.fare_class = :fare_class
                      WHERE f.departure_date > :now
                      AND (COALESCE(f.flight_status, 'Scheduled') IN ('Scheduled', 'Delayed'))
                      AND (ff.fare_class IS NOT NULL OR (f.fare_class = :fare_class_legacy AND NOT EXISTS (SELECT 1 FROM " . $this->fare_table . " ff2 WHERE ff2.flight_id = f.flight_id)))";
            $params[':fare_class'] = $fare_class;
            $params[':fare_class_legacy'] = $fare_class;
            $params[':now'] = date('Y-m-d H:i:s');
            if ($origin !== null && $origin !== '') {
                $query .= " AND f.origin LIKE :origin";
                $params[':origin'] = '%' . $origin . '%';
            }
            if ($destination !== null && $destination !== '') {
                $query .= " AND f.destination LIKE :destination";
                $params[':destination'] = '%' . $destination . '%';
            }
            if ($date_from !== null && $date_from !== '') {
                $query .= " AND f.departure_date >= :date_from";
                $params[':date_from'] = (strlen($date_from) <= 10) ? $date_from . ' 00:00:00' : $date_from;
            }
            if ($date_to !== null && $date_to !== '') {
                $query .= " AND f.departure_date <= :date_to";
                $params[':date_to'] = (strlen($date_to) <= 10) ? $date_to . ' 23:59:59' : $date_to;
            }
            $query .= " ORDER BY f.departure_date ASC";
        } else {
            $query = "SELECT flight_id, airline, origin, destination, price, departure_date, arrival_date, duration,
                             stops, stop_1_airport, stop_1_arrival, stop_1_departure,
                             stop_2_airport, stop_2_arrival, stop_2_departure,
                             aircraft_id, aircraft, meal, seat, fare_class, cabin_baggage_kg, checked_baggage_kg, flight_status, total_seats, created_at, updated_at
                      FROM " . $this->table_name;
            $conditions = [];
            $conditions[] = "departure_date > :now";
            $params[':now'] = date('Y-m-d H:i:s');
            $conditions[] = "(COALESCE(flight_status, 'Scheduled') IN ('Scheduled', 'Delayed'))";
            if ($origin !== null && $origin !== '') {
                $conditions[] = "origin LIKE :origin";
                $params[':origin'] = '%' . $origin . '%';
            }
            if ($destination !== null && $destination !== '') {
                $conditions[] = "destination LIKE :destination";
                $params[':destination'] = '%' . $destination . '%';
            }
            if ($date_from !== null && $date_from !== '') {
                $conditions[] = "departure_date >= :date_from";
                $params[':date_from'] = (strlen($date_from) <= 10) ? $date_from . ' 00:00:00' : $date_from;
            }
            if ($date_to !== null && $date_to !== '') {
                $conditions[] = "departure_date <= :date_to";
                $params[':date_to'] = (strlen($date_to) <= 10) ? $date_to . ' 23:59:59' : $date_to;
            }
            if ($fare_class !== null && $fare_class !== '') {
                $conditions[] = "(fare_class = :fare_class OR (fare_class IS NULL AND :fare_class_eco = 'Economy'))";
                $params[':fare_class'] = $fare_class;
                $params[':fare_class_eco'] = $fare_class;
            }
            if (!empty($conditions)) {
                $query .= " WHERE " . implode(" AND ", $conditions);
            }
            $query .= " ORDER BY departure_date ASC";
        }

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check if FLIGHT_FARE table exists (multi-cabin support)
     */
    public function hasFlightFareTable() {
        return bc_reserva_has_table('flight_fare');
    }

    /**
     * Check if FLIGHT_FARE has a meal column (added in a later migration).
     */
    private function flightFareHasMealColumn() {
        if (!bc_reserva_has_table('flight_fare')) {
            return false;
        }
        $q = $this->conn->query('SHOW COLUMNS FROM ' . $this->fare_table . " LIKE 'meal'");
        return $q && $q->rowCount() > 0;
    }

    /**
     * Get all cabin fares for a flight (multi-cabin). Returns empty array if FLIGHT_FARE not used.
     */
    public function readFares($flight_id) {
        if (!bc_reserva_has_table('flight_fare')) {
            return [];
        }
        $cols = $this->flightFareHasMealColumn()
            ? 'fare_class, price, meal, cabin_baggage_kg, checked_baggage_kg'
            : 'fare_class, price, cabin_baggage_kg, checked_baggage_kg';
        $stmt = $this->conn->prepare('SELECT ' . $cols . ' FROM ' . $this->fare_table . ' WHERE flight_id = ? ORDER BY fare_class');
        $stmt->execute([(int)$flight_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$this->flightFareHasMealColumn()) {
            foreach ($rows as &$r) {
                $r['meal'] = 'Snack Only';
            }
            unset($r);
        }
        return $rows;
    }

    /**
     * Whether this flight has more than one cabin (fare class) in FLIGHT_FARE.
     */
    public function hasMultipleCabins($flight_id) {
        $fares = $this->readFares($flight_id);
        if (empty($fares)) {
            return false;
        }
        $classes = array_unique(array_map('trim', array_column($fares, 'fare_class')));
        return count($classes) > 1;
    }

    /**
     * Whether this flight offers only Economy cabin (single cabin = Economy). When true, student can select any seat type with fees.
     */
    public function isEconomyOnly($flight_id) {
        $fares = $this->readFares($flight_id);
        if (empty($fares)) {
            $this->readOne($flight_id);
            $fc = trim($this->fare_class ?? '');
            return ($fc === 'Economy' || $fc === '');
        }
        $classes = array_unique(array_map('trim', array_column($fares, 'fare_class')));
        if (count($classes) > 1) {
            return false;
        }
        $single = $classes[0] ?? '';
        return ($single === 'Economy');
    }

    /**
     * Get price for a specific cabin. Uses FLIGHT_FARE if present, else FLIGHT.price when fare_class matches.
     */
    public function getPriceForFareClass($flight_id, $fare_class) {
        $fare_class = trim($fare_class);
        if ($fare_class === 'First') {
            $fare_class = 'First Class';
        }
        if (bc_reserva_has_table('flight_fare')) {
            $stmt = $this->conn->prepare('SELECT price FROM ' . $this->fare_table . ' WHERE flight_id = ? AND fare_class = ? LIMIT 1');
            $stmt->execute([(int)$flight_id, $fare_class]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row !== false) {
                return (float)$row['price'];
            }
        }
        $this->readOne($flight_id);
        if ($this->fare_class !== null && trim($this->fare_class) === trim($fare_class)) {
            return $this->price !== null ? (float)$this->price : null;
        }
        return null;
    }

    /**
     * Get baggage allowances for a cabin. Uses FLIGHT_FARE if present, else FLIGHT columns.
     */
    public function getBaggageForFareClass($flight_id, $fare_class) {
        $fare_class = trim($fare_class);
        if ($fare_class === 'First') {
            $fare_class = 'First Class';
        }
        if (bc_reserva_has_table('flight_fare')) {
            $stmt = $this->conn->prepare('SELECT cabin_baggage_kg, checked_baggage_kg FROM ' . $this->fare_table . ' WHERE flight_id = ? AND fare_class = ? LIMIT 1');
            $stmt->execute([(int)$flight_id, $fare_class]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row !== false) {
                return [
                    'cabin_baggage_kg' => isset($row['cabin_baggage_kg']) ? (int)$row['cabin_baggage_kg'] : null,
                    'checked_baggage_kg' => isset($row['checked_baggage_kg']) ? (int)$row['checked_baggage_kg'] : null,
                ];
            }
        }
        $this->readOne($flight_id);
        if ($this->fare_class !== null && trim($this->fare_class) === trim($fare_class)) {
            return [
                'cabin_baggage_kg' => $this->cabin_baggage_kg,
                'checked_baggage_kg' => $this->checked_baggage_kg,
            ];
        }
        return ['cabin_baggage_kg' => null, 'checked_baggage_kg' => null];
    }

    /**
     * Get meal for a cabin. Uses FLIGHT_FARE if present, else FLIGHT.meal when fare_class matches.
     */
    public function getMealForFareClass($flight_id, $fare_class) {
        $fare_class = trim($fare_class);
        if ($fare_class === 'First') {
            $fare_class = 'First Class';
        }
        if (bc_reserva_has_table('flight_fare') && $this->flightFareHasMealColumn()) {
            $stmt = $this->conn->prepare('SELECT meal FROM ' . $this->fare_table . ' WHERE flight_id = ? AND fare_class = ? LIMIT 1');
            $stmt->execute([(int)$flight_id, $fare_class]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row !== false && isset($row['meal'])) {
                return $row['meal'] !== null && $row['meal'] !== '' ? $row['meal'] : 'Snack Only';
            }
        }
        if (bc_reserva_has_table('flight_fare')) {
            $stmt = $this->conn->prepare('SELECT meal FROM ' . $this->table_name . ' WHERE flight_id = ? LIMIT 1');
            $stmt->execute([(int)$flight_id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row !== false && isset($row['meal'])) {
                return $row['meal'] !== null && $row['meal'] !== '' ? $row['meal'] : 'Snack Only';
            }
        }
        $this->readOne($flight_id);
        if ($this->fare_class !== null && trim($this->fare_class) === trim($fare_class)) {
            return $this->meal !== null && $this->meal !== '' ? $this->meal : 'Snack Only';
        }
        return 'Snack Only';
    }

    /**
     * Replace all cabin fares for a flight. Call after create/update when using FLIGHT_FARE.
     * @param int $flight_id
     * @param array $fares Array of ['fare_class'=>string, 'price'=>float, 'cabin_baggage_kg'=>int|null, 'checked_baggage_kg'=>int|null]
     * @return bool
     */
    public function setFares($flight_id, array $fares) {
        if (!bc_reserva_has_table('flight_fare')) {
            return false;
        }
        $flight_id = (int)$flight_id;
        $this->conn->beginTransaction();
        try {
            $del = $this->conn->prepare('DELETE FROM ' . $this->fare_table . ' WHERE flight_id = ?');
            $del->execute([$flight_id]);
            $hasMeal = $this->flightFareHasMealColumn();
            if ($hasMeal) {
                $ins = $this->conn->prepare('INSERT INTO ' . $this->fare_table . ' (flight_id, fare_class, price, meal, cabin_baggage_kg, checked_baggage_kg) VALUES (?, ?, ?, ?, ?, ?)');
            } else {
                $ins = $this->conn->prepare('INSERT INTO ' . $this->fare_table . ' (flight_id, fare_class, price, cabin_baggage_kg, checked_baggage_kg) VALUES (?, ?, ?, ?, ?)');
            }
            foreach ($fares as $f) {
                $fc = trim($f['fare_class'] ?? '');
                if ($fc === '') continue;
                $price = isset($f['price']) ? (float)$f['price'] : 0;
                $meal = !empty($f['meal']) ? trim($f['meal']) : 'Snack Only';
                $cabin = isset($f['cabin_baggage_kg']) && $f['cabin_baggage_kg'] !== '' ? (int)$f['cabin_baggage_kg'] : null;
                $checked = isset($f['checked_baggage_kg']) && $f['checked_baggage_kg'] !== '' ? (int)$f['checked_baggage_kg'] : null;
                if ($hasMeal) {
                    $ins->execute([$flight_id, $fc, $price, $meal, $cabin, $checked]);
                } else {
                    $ins->execute([$flight_id, $fc, $price, $cabin, $checked]);
                }
            }
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }

    /**
     * Mark past flights as Completed (archiving). Call when loading admin list.
     * Flights with departure_date < now and status Scheduled/Delayed become Completed.
     * @return int Number of rows updated
     */
    public function markPastFlightsCompleted() {
        $query = "UPDATE " . $this->table_name . "
                  SET flight_status = 'Completed'
                  WHERE departure_date < NOW()
                  AND (flight_status = 'Scheduled' OR flight_status = 'Delayed' OR flight_status IS NULL)";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Read flights for admin list with default and optional filters.
     * Default: Scheduled and Delayed with departure in the future; show_past also includes Completed (any date).
     * Optional: show_cancelled includes Cancelled views.
     * Search filters: origin, destination, airline (exact or LIKE), date_from, date_to (departure date).
     * @param bool $show_past Include past/completed flights
     * @param bool $show_cancelled Include cancelled flights
     * @param string|null $origin Filter by origin (LIKE)
     * @param string|null $destination Filter by destination (LIKE)
     * @param string|null $airline Filter by airline (LIKE)
     * @param string|null $date_from Departure date from (Y-m-d or Y-m-d H:i:s)
     * @param string|null $date_to Departure date to (Y-m-d or Y-m-d H:i:s)
     * @return array Array of flight records
     */
    public function readAllForAdmin($show_past = false, $show_cancelled = false, $origin = null, $destination = null, $airline = null, $date_from = null, $date_to = null) {
        $query = "SELECT flight_id, airline, origin, destination, price, departure_date, arrival_date, duration,
                         stops, stop_1_airport, stop_1_arrival, stop_1_departure,
                         stop_2_airport, stop_2_arrival, stop_2_departure,
                         aircraft_id, aircraft, meal, seat, fare_class, cabin_baggage_kg, checked_baggage_kg, flight_status, total_seats, created_at, updated_at
                  FROM " . $this->table_name;

        $params = [];

        // Show only cancelled flights (no Scheduled/Delayed)
        if ($show_cancelled && !$show_past) {
            $query .= " WHERE flight_status = 'Cancelled'";
        } elseif ($show_cancelled && $show_past) {
            // Show all: Scheduled, Delayed, Completed, Cancelled (any date)
            $statuses = ['Scheduled', 'Delayed', 'Completed', 'Cancelled'];
            $placeholders = implode(',', array_fill(0, count($statuses), '?'));
            $query .= " WHERE (COALESCE(flight_status, 'Scheduled') IN ($placeholders))";
            foreach ($statuses as $s) {
                $params[] = $s;
            }
        } else {
            // Scheduled/Delayed; optional Completed when show_past. Future departures only unless show_past.
            $statuses = ['Scheduled', 'Delayed'];
            if ($show_past) {
                $statuses[] = 'Completed';
            }
            $placeholders = implode(',', array_fill(0, count($statuses), '?'));
            foreach ($statuses as $s) {
                $params[] = $s;
            }
            $query .= " WHERE (COALESCE(flight_status, 'Scheduled') IN ($placeholders))";
            if (!$show_past) {
                $query .= " AND departure_date > ?";
                $params[] = date('Y-m-d H:i:s');
            }
        }

        // Search filters
        if ($origin !== null && $origin !== '') {
            $query .= " AND origin LIKE ?";
            $params[] = '%' . $origin . '%';
        }
        if ($destination !== null && $destination !== '') {
            $query .= " AND destination LIKE ?";
            $params[] = '%' . $destination . '%';
        }
        if ($airline !== null && $airline !== '') {
            $query .= " AND airline LIKE ?";
            $params[] = '%' . $airline . '%';
        }
        if ($date_from !== null && $date_from !== '') {
            $query .= " AND departure_date >= ?";
            $params[] = (strlen($date_from) <= 10) ? $date_from . ' 00:00:00' : $date_from;
        }
        if ($date_to !== null && $date_to !== '') {
            $query .= " AND departure_date <= ?";
            $params[] = (strlen($date_to) <= 10) ? $date_to . ' 23:59:59' : $date_to;
        }

        $query .= " ORDER BY departure_date ASC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $i => $value) {
            $stmt->bindValue($i + 1, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update flight information
     * @return bool True if successful, false otherwise
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET airline = :airline,
                      origin = :origin,
                      destination = :destination,
                      price = :price,
                      departure_date = :departure_date,
                      arrival_date = :arrival_date,
                      stops = :stops,
                      stop_1_airport = :stop_1_airport,
                      stop_1_arrival = :stop_1_arrival,
                      stop_1_departure = :stop_1_departure,
                      stop_2_airport = :stop_2_airport,
                      stop_2_arrival = :stop_2_arrival,
                      stop_2_departure = :stop_2_departure,
                      aircraft_id = :aircraft_id,
                      aircraft = :aircraft,
                      meal = :meal,
                      seat = :seat,
                      fare_class = :fare_class,
                      cabin_baggage_kg = :cabin_baggage_kg,
                      checked_baggage_kg = :checked_baggage_kg,
                      flight_status = :flight_status,
                      total_seats = :total_seats
                  WHERE flight_id = :flight_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":airline", $this->airline);
        $stmt->bindParam(":origin", $this->origin);
        $stmt->bindParam(":destination", $this->destination);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":departure_date", $this->departure_date);
        $stmt->bindParam(":arrival_date", $this->arrival_date);
        $stmt->bindValue(":stops", $this->stops ?? 0);
        $stmt->bindValue(":stop_1_airport", $this->stop_1_airport ?? null);
        $stmt->bindValue(":stop_1_arrival", $this->stop_1_arrival ?? null);
        $stmt->bindValue(":stop_1_departure", $this->stop_1_departure ?? null);
        $stmt->bindValue(":stop_2_airport", $this->stop_2_airport ?? null);
        $stmt->bindValue(":stop_2_arrival", $this->stop_2_arrival ?? null);
        $stmt->bindValue(":stop_2_departure", $this->stop_2_departure ?? null);
        $stmt->bindValue(":aircraft_id", $this->aircraft_id !== null && $this->aircraft_id !== '' ? (int)$this->aircraft_id : null);
        $stmt->bindValue(":aircraft", $this->aircraft ?? null);
        $stmt->bindValue(":meal", $this->meal ?? 'Snack');
        $stmt->bindValue(":seat", $this->seat ?? 'N/A');
        $stmt->bindValue(":fare_class", $this->fare_class ?? 'Economy');
        $stmt->bindValue(":cabin_baggage_kg", $this->cabin_baggage_kg !== null ? (int)$this->cabin_baggage_kg : null);
        $stmt->bindValue(":checked_baggage_kg", $this->checked_baggage_kg !== null ? (int)$this->checked_baggage_kg : null);
        $stmt->bindValue(":flight_status", $this->flight_status ?? 'Scheduled');
        $stmt->bindValue(":total_seats", $this->total_seats !== null ? (int)$this->total_seats : null);
        $stmt->bindParam(":flight_id", $this->flight_id);

        return $stmt->execute();
    }

    /**
     * Distinct origin and destination strings (for admin location picklists).
     * @return array Sorted unique non-empty locations
     */
    public function readDistinctRouteLocations() {
        try {
            $query = "SELECT loc FROM (
                SELECT DISTINCT origin AS loc FROM " . $this->table_name . "
                WHERE origin IS NOT NULL AND TRIM(origin) <> ''
                UNION
                SELECT DISTINCT destination AS loc FROM " . $this->table_name . "
                WHERE destination IS NOT NULL AND TRIM(destination) <> ''
            ) AS route_locs ORDER BY loc ASC";
            $stmt = $this->conn->query($query);
            if (!$stmt) {
                return [];
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return array_map('strval', array_column($rows, 'loc'));
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Delete a flight
     * @param int $flight_id Flight ID to delete
     * @return bool True if successful, false otherwise
     */
    public function delete($flight_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE flight_id = :flight_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":flight_id", $flight_id);
        return $stmt->execute();
    }
}
?>

