<?php
/**
 * FlightSeat Model
 * BC-RESERVA – GDS Booking Simulator
 *
 * Manages FLIGHT_SEAT records: auto-generated per flight from aircraft config.
 * Premium rows 1–3 and exit rows; Standard Plus rows 4–9; Standard otherwise.
 * Fees: Premium 560, Standard Plus 392, Standard 308.
 * Optional: seats_available limits how many seats stay selectable; rest are randomly occupied.
 */

require_once __DIR__ . '/../config/database.php';

class FlightSeat {
    private $conn;
    private $table_name;

    /** Premium seat fee (PHP) */
    const PREMIUM_FEE = 560.00;
    /** Standard Plus seat fee (PHP) */
    const STANDARD_PLUS_FEE = 392.00;
    /** Standard seat fee (PHP) */
    const STANDARD_FEE = 308.00;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('flight_seat');
    }

    /**
     * Get column letters from layout "3-3" (A–F) or "2-2" (A–D). Also accepts "A-F" / "A-D".
     * @param string $layout e.g. "3-3", "2-2", "A-F", "A-D"
     * @return string[] e.g. ['A','B','C','D','E','F'] or ['A','B','C','D']
     */
    public static function getColumnsFromLayout($layout) {
        $layout = trim($layout ?? '3-3');
        if (preg_match('/^2-2$/i', $layout) || preg_match('/^A-D$/i', $layout)) {
            return ['A', 'B', 'C', 'D'];
        }
        return ['A', 'B', 'C', 'D', 'E', 'F'];
    }

    /**
     * Generate all seat records for a flight from its aircraft configuration.
     * Seat layout by row only (Standard always last): rows 1–3 Premium, 4–9 Standard Plus, 10+ Standard.
     * Exit rows only set is_exit_row (label); they do not change seat type.
     * If $seats_available is set, that many seats stay available; the rest are randomly marked occupied.
     * @param int $flight_id
     * @param int|null $seats_available Number of seats to leave available for selection; null = all available
     * @return int Number of seats created
     */
    public function generateForFlight($flight_id, $seats_available = null) {
        $database = new Database();
        $conn = $database->getConnection();

        $flight = $this->getFlightWithAircraft($flight_id, $conn);
        if (!$flight || empty($flight['aircraft_id'])) {
            return 0;
        }

        $layout = $flight['seat_layout'] ?? '3-3';
        $total_rows = (int)($flight['total_rows'] ?? 30);
        if ($total_rows < 1) $total_rows = 30;
        $exit_rows_str = $flight['exit_rows'] ?? '';
        $exit_rows = [];
        if ($exit_rows_str !== '') {
            foreach (array_map('trim', explode(',', $exit_rows_str)) as $r) {
                if ($r !== '') $exit_rows[] = (int)$r;
            }
        }

        $cols = self::getColumnsFromLayout($layout);
        $rows_data = [];
        for ($row = 1; $row <= $total_rows; $row++) {
            $is_exit = in_array($row, $exit_rows, true);
            if ($row <= 3) {
                $seat_type = 'Premium';
            } elseif ($row <= 9) {
                $seat_type = 'Standard Plus';
            } else {
                $seat_type = 'Standard';
            }
            foreach ($cols as $col) {
                $rows_data[] = [$flight_id, $row . $col, $row, $col, $seat_type, $is_exit ? 1 : 0];
            }
        }
        $count = count($rows_data);
        if ($count === 0) return 0;

        // Batch INSERT (one statement per flight) to avoid timeout with many flights
        $one = "(?, ?, ?, ?, ?, 1, ?)";
        $placeholders = implode(',', array_fill(0, $count, $one));
        $stmt = $conn->prepare(
            "INSERT INTO " . $this->table_name . " (flight_id, seat_number, seat_row, seat_col, seat_type, is_available, is_exit_row) VALUES " . $placeholders
        );
        $flat = [];
        foreach ($rows_data as $r) {
            $flat[] = $r[0]; $flat[] = $r[1]; $flat[] = $r[2]; $flat[] = $r[3]; $flat[] = $r[4]; $flat[] = $r[5];
        }
        $stmt->execute($flat);

        if ($seats_available !== null && $seats_available >= 0 && $count > 0) {
            $seats_available = (int) $seats_available;
            if ($seats_available < $count) {
                $to_occupy = $count - $seats_available;
                $ids = $conn->query("SELECT flight_seat_id FROM " . $this->table_name . " WHERE flight_id = " . (int)$flight_id)->fetchAll(PDO::FETCH_COLUMN);
                shuffle($ids);
                $occupy_ids = array_slice($ids, 0, $to_occupy);
                if (!empty($occupy_ids)) {
                    $placeholders = implode(',', array_fill(0, count($occupy_ids), '?'));
                    $upd = $conn->prepare("UPDATE " . $this->table_name . " SET is_available = 0 WHERE flight_seat_id IN ($placeholders)");
                    $upd->execute($occupy_ids);
                }
            }
        } else {
            // Fresh generation (second param null): ensure all seats stay available
            $conn->exec("UPDATE " . $this->table_name . " SET is_available = 1 WHERE flight_id = " . (int)$flight_id);
        }

        return $count;
    }

    /**
     * Get flight row with aircraft fields (seat_layout, total_rows, exit_rows).
     */
    private function getFlightWithAircraft($flight_id, PDO $conn) {
        $tf = bc_reserva_ident('flight');
        $ta = bc_reserva_ident('aircraft');
        $q = "SELECT f.flight_id, f.aircraft_id, a.seat_layout, a.total_rows, a.exit_rows
              FROM {$tf} f
              LEFT JOIN {$ta} a ON a.aircraft_id = f.aircraft_id
              WHERE f.flight_id = ? LIMIT 1";
        $stmt = $conn->prepare($q);
        $stmt->execute([$flight_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Default hold duration in minutes */
    const HOLD_MINUTES = 15;

    /**
     * Get seat numbers currently held by other sessions (expires_at > NOW()).
     * @param int $flight_id
     * @return array [ seat_number => session_id, ... ]
     */
    public function getHeldSeatsForFlight($flight_id) {
        $database = new Database();
        $conn = $database->getConnection();
        try {
            $tHold = bc_reserva_ident('seat_hold');
            $stmt = $conn->prepare("SELECT seat_number, session_id FROM {$tHold} WHERE flight_id = ? AND expires_at > NOW()");
            $stmt->execute([(int)$flight_id]);
            $out = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $out[$row['seat_number']] = $row['session_id'];
            }
            return $out;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Hold a seat for a session (so other users cannot select it). Replaces existing hold for same flight/seat/session.
     * @param int $flight_id
     * @param string $seat_number e.g. '12A'
     * @param string $session_id
     * @param int $minutes Hold duration
     * @return array [ 'success' => bool, 'error' => string|null ] success false if seat is occupied or held by another session
     */
    public function holdSeat($flight_id, $seat_number, $session_id, $minutes = null) {
        if ($minutes === null) $minutes = self::HOLD_MINUTES;
        $database = new Database();
        $this->conn = $database->getConnection();
        try {
            $flight_id = (int)$flight_id;
            $seat_number = trim($seat_number);
            if ($seat_number === '') return ['success' => false, 'error' => 'Invalid seat'];
            $stmt = $this->conn->prepare("SELECT is_available FROM " . $this->table_name . " WHERE flight_id = ? AND seat_number = ? LIMIT 1");
            $stmt->execute([$flight_id, $seat_number]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) return ['success' => false, 'error' => 'Seat not found'];
            if ((int)$row['is_available'] !== 1) return ['success' => false, 'error' => 'Seat already booked'];
            $held = $this->getHeldSeatsForFlight($flight_id);
            if (isset($held[$seat_number]) && $held[$seat_number] !== $session_id)
                return ['success' => false, 'error' => 'Seat is being selected by another guest'];
            $expires = date('Y-m-d H:i:s', time() + (int)$minutes * 60);
            $tHold = bc_reserva_ident('seat_hold');
            $upd = $this->conn->prepare("INSERT INTO {$tHold} (flight_id, seat_number, session_id, expires_at) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE session_id = VALUES(session_id), expires_at = VALUES(expires_at)");
            $upd->execute([$flight_id, $seat_number, $session_id, $expires]);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Release a seat hold for a session.
     * @param int $flight_id
     * @param string $seat_number
     * @param string $session_id
     * @return bool
     */
    public function releaseSeat($flight_id, $seat_number, $session_id) {
        $database = new Database();
        $this->conn = $database->getConnection();
        try {
            $tHold = bc_reserva_ident('seat_hold');
            $stmt = $this->conn->prepare("DELETE FROM {$tHold} WHERE flight_id = ? AND seat_number = ? AND session_id = ?");
            $stmt->execute([(int)$flight_id, trim($seat_number), $session_id]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Release all seat holds for a session (e.g. on booking confirm).
     * @param string $session_id
     * @return bool
     */
    public function releaseHoldsForSession($session_id) {
        $database = new Database();
        $this->conn = $database->getConnection();
        try {
            $tHold = bc_reserva_ident('seat_hold');
            $stmt = $this->conn->prepare("DELETE FROM {$tHold} WHERE session_id = ?");
            $stmt->execute([$session_id]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get seat map for a flight in the format expected by checkout UI
     * (id, row, col, type, price, status, is_exit_row, is_pwd, is_bassinet).
     * Seats held by another session are shown as occupied.
     * @param int $flight_id
     * @param string|null $session_id If provided, seats held by this session stay available
     * @return array [ 'seats' => [...], 'layout' => { leftCols, rightCols } ]
     */
    public function getSeatMapForFlight($flight_id, $session_id = null) {
        $database = new Database();
        $this->conn = $database->getConnection();

        // Check if is_infant column exists
        $hasInfantColumn = false;
        try {
            $checkCol = $this->conn->query("SHOW COLUMNS FROM " . $this->table_name . " LIKE 'is_infant'");
            $hasInfantColumn = $checkCol->rowCount() > 0;
        } catch (Exception $e) {
            // Column doesn't exist, continue without it
        }
        
        $query = "SELECT flight_seat_id, flight_id, seat_number, seat_row, seat_col, seat_type, is_available, is_exit_row" . 
                 ($hasInfantColumn ? ", is_infant" : "") . 
                 " FROM " . $this->table_name . "
                  WHERE flight_id = :flight_id
                  ORDER BY seat_row ASC, seat_col ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":flight_id", $flight_id);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return $this->buildSeatMapFromAircraftConfig($flight_id, $session_id);
        }

        $flight = $this->getFlightWithAircraft($flight_id, $this->conn);
        $exit_rows = [];
        if (!empty($flight['exit_rows'])) {
            foreach (array_map('trim', explode(',', $flight['exit_rows'])) as $r) {
                if ($r !== '') $exit_rows[] = (int)$r;
            }
        }
        if (empty($exit_rows)) {
            $max_row = !empty($rows) ? (int)max(array_column($rows, 'seat_row')) : 30;
            $exit_rows = [max(1, (int)ceil($max_row / 2))];
        }

        $seats = [];
        $priceMap = ['Premium' => self::PREMIUM_FEE, 'Standard Plus' => self::STANDARD_PLUS_FEE, 'Standard' => self::STANDARD_FEE];
        foreach ($rows as $r) {
            $st = $r['seat_type'];
            $type_key = ($st === 'Premium') ? 'premium' : (($st === 'Standard Plus') ? 'standard_plus' : 'standard');
            $seat_row = (int)$r['seat_row'];
            $is_available = (int)$r['is_available'] === 1;
            $is_infant = $hasInfantColumn && isset($r['is_infant']) && (int)$r['is_infant'] === 1;
            
            // Determine status: available, occupied, or occupied_infant; also treat held-by-other as occupied
            if ($is_available) {
                $status = 'available';
            } else {
                $status = $is_infant ? 'occupied_infant' : 'occupied';
            }
            $seats[] = [
                'id' => $r['seat_number'],
                'row' => $seat_row,
                'col' => $r['seat_col'],
                'type' => $type_key,
                'price' => (float)($priceMap[$st] ?? 0),
                'status' => $status,
                'is_exit_row' => in_array($seat_row, $exit_rows, true),
                'is_pwd' => false,
                'is_bassinet' => false,
            ];
        }
        $held = $this->getHeldSeatsForFlight($flight_id);
        foreach ($seats as &$s) {
            if (isset($held[$s['id']]) && ($session_id === null || $held[$s['id']] !== $session_id))
                $s['status'] = 'occupied';
        }
        unset($s);

        $numCols = count(array_unique(array_column($rows, 'seat_col')));
        $leftCols = $numCols === 4 ? 2 : 3;
        $rightCols = $numCols === 4 ? 2 : 3;

        return [
            'seats' => $seats,
            'layout' => ['leftCols' => $leftCols, 'rightCols' => $rightCols],
        ];
    }

    /**
     * Build seat map from flight's aircraft config only (no FLIGHT_SEAT records).
     * @param int $flight_id
     * @param string|null $session_id If provided, seats held by this session stay available
     * @return array [ 'seats' => [...], 'layout' => ['leftCols' => int, 'rightCols' => int] ]
     */
    public function buildSeatMapFromAircraftConfig($flight_id, $session_id = null) {
        $database = new Database();
        $conn = $database->getConnection();
        $flight = $this->getFlightWithAircraft($flight_id, $conn);
        if (!$flight || empty($flight['aircraft_id'])) {
            return ['seats' => [], 'layout' => ['leftCols' => 3, 'rightCols' => 3]];
        }

        $layout = $flight['seat_layout'] ?? '3-3';
        $total_rows = (int)($flight['total_rows'] ?? 30);
        if ($total_rows < 1) $total_rows = 30;
        $exit_rows_str = $flight['exit_rows'] ?? '';
        $exit_rows = [];
        if ($exit_rows_str !== '') {
            foreach (array_map('trim', explode(',', $exit_rows_str)) as $r) {
                if ($r !== '') $exit_rows[] = (int)$r;
            }
        }
        if (empty($exit_rows)) {
            $exit_rows = [max(1, (int)ceil($total_rows / 2))];
        }

        $cols = self::getColumnsFromLayout($layout);
        $priceMap = ['Premium' => self::PREMIUM_FEE, 'Standard Plus' => self::STANDARD_PLUS_FEE, 'Standard' => self::STANDARD_FEE];
        $seats = [];
        for ($row = 1; $row <= $total_rows; $row++) {
            $is_exit = in_array($row, $exit_rows, true);
            if ($row <= 3) {
                $seat_type = 'Premium';
                $type_key = 'premium';
            } elseif ($row <= 9) {
                $seat_type = 'Standard Plus';
                $type_key = 'standard_plus';
            } else {
                $seat_type = 'Standard';
                $type_key = 'standard';
            }
            foreach ($cols as $col) {
                $seats[] = [
                    'id' => $row . $col,
                    'row' => $row,
                    'col' => $col,
                    'type' => $type_key,
                    'price' => (float)($priceMap[$seat_type] ?? 0),
                    'status' => 'available',
                    'is_exit_row' => $is_exit,
                    'is_pwd' => false,
                    'is_bassinet' => false,
                ];
            }
        }
        $held = $this->getHeldSeatsForFlight($flight_id);
        foreach ($seats as &$s) {
            if (isset($held[$s['id']]) && ($session_id === null || $held[$s['id']] !== $session_id))
                $s['status'] = 'occupied';
        }
        unset($s);

        $numCols = count($cols);
        $leftCols = $numCols === 4 ? 2 : 3;
        $rightCols = $numCols === 4 ? 2 : 3;
        return [
            'seats' => $seats,
            'layout' => ['leftCols' => $leftCols, 'rightCols' => $rightCols],
        ];
    }

    /**
     * Mark seats as occupied for a flight (after booking).
     * @param int $flight_id
     * @param string[] $seat_numbers e.g. ['12A', '12B']
     * @param string[] $infant_seat_numbers Optional: seats occupied by infants e.g. ['12A']
     * @return bool
     */
    public function markOccupied($flight_id, array $seat_numbers, array $infant_seat_numbers = []) {
        if (empty($seat_numbers)) return true;
        $database = new Database();
        $this->conn = $database->getConnection();

        // Check if is_infant column exists
        $hasInfantColumn = false;
        try {
            $checkCol = $this->conn->query("SHOW COLUMNS FROM " . $this->table_name . " LIKE 'is_infant'");
            $hasInfantColumn = $checkCol->rowCount() > 0;
        } catch (Exception $e) {
            // Column doesn't exist, continue without it
        }

        $placeholders = implode(',', array_fill(0, count($seat_numbers), '?'));
        $params = array_merge([$flight_id], $seat_numbers);
        
        if ($hasInfantColumn && !empty($infant_seat_numbers)) {
            // Mark regular seats as occupied
            $regularSeats = array_diff($seat_numbers, $infant_seat_numbers);
            if (!empty($regularSeats)) {
                $regularPlaceholders = implode(',', array_fill(0, count($regularSeats), '?'));
                $regularParams = array_merge([$flight_id], array_values($regularSeats));
                $sql = "UPDATE " . $this->table_name . " SET is_available = 0, is_infant = 0 WHERE flight_id = ? AND seat_number IN ($regularPlaceholders)";
                $stmt = $this->conn->prepare($sql);
                $stmt->execute($regularParams);
            }
            
            // Mark infant seats as occupied with is_infant = 1
            $infantPlaceholders = implode(',', array_fill(0, count($infant_seat_numbers), '?'));
            $infantParams = array_merge([$flight_id], array_values($infant_seat_numbers));
            $sql = "UPDATE " . $this->table_name . " SET is_available = 0, is_infant = 1 WHERE flight_id = ? AND seat_number IN ($infantPlaceholders)";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($infantParams);
        } else {
            // Fallback: mark all seats as occupied (backward compatible)
            $sql = "UPDATE " . $this->table_name . " SET is_available = 0 WHERE flight_id = ? AND seat_number IN ($placeholders)";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
        }
        
        return true;
    }
}
