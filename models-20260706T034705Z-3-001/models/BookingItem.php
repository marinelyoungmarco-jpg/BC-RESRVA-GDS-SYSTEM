<?php
/**
 * Booking Item Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the BOOKING_ITEM table.
 * Manages booking records created by students.
 * NOTE: flight_id, hotel_id, and car_id are optional - a booking may include any combination.
 */

require_once __DIR__ . '/../config/database.php';

class BookingItem {
    private $conn;
    private $table_name;

    /** Return-leg rows of round-trip flight bookings share one faculty grade with outbound; omit from faculty lists/stats. */
    private static function sqlExcludeRoundTripReturnLeg($alias = 'bi') {
        return '(' . $alias . '.remarks IS NULL OR ' . $alias . ".remarks NOT LIKE '%Return flight - Round trip booking%')";
    }

    private static function sqlExcludeRoundTripReturnLegBare() {
        return '(remarks IS NULL OR remarks NOT LIKE \'%Return flight - Round trip booking%\')';
    }

    public $booking_item_id;
    public $booking_type;
    public $booking_date;
    public $status;
    public $student_id;
    public $flight_id;
    public $hotel_id;
    public $car_id;
    public $grade;
    public $remarks;
    public $booking_snapshot;
    public $graded_by;
    public $created_at;
    public $updated_at;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('booking_item');
    }

    /**
     * Create a new booking item
     * @return bool True if successful, false otherwise
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  (booking_type, booking_date, status, student_id, flight_id, hotel_id, car_id, grade, remarks, graded_by)
                  VALUES (:booking_type, :booking_date, :status, :student_id, :flight_id, :hotel_id, :car_id, :grade, :remarks, :graded_by)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":booking_type", $this->booking_type);
        $stmt->bindParam(":booking_date", $this->booking_date);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":student_id", $this->student_id);
        $stmt->bindParam(":flight_id", $this->flight_id, PDO::PARAM_INT);
        $stmt->bindParam(":hotel_id", $this->hotel_id, PDO::PARAM_INT);
        $stmt->bindParam(":car_id", $this->car_id, PDO::PARAM_INT);
        $stmt->bindParam(":grade", $this->grade, PDO::PARAM_STR);
        $stmt->bindParam(":remarks", $this->remarks);
        $stmt->bindParam(":graded_by", $this->graded_by, PDO::PARAM_INT);

        if ($stmt->execute()) {
            $this->booking_item_id = $this->conn->lastInsertId();
            
            // Store which faculty was active when this booking was created
            // This ensures each faculty only sees bookings created while they were active
            require_once __DIR__ . '/../models/Settings.php';
            require_once __DIR__ . '/../models/User.php';
            $settingsModel = new Settings();
            $userModel = new User();
            
            // Get currently active faculty
            $activeFaculty = $userModel->readAll('faculty', 'active');
            if (!empty($activeFaculty)) {
                $activeFacultyId = $activeFaculty[0]['user_id'];
                $settingsModel->set('booking_faculty_' . $this->booking_item_id, $activeFacultyId, 'Faculty ID who was active when booking was created', null);
            }
            
            return true;
        }
        return false;
    }

    /**
     * Read a single booking item by ID with related data
     * @param int $booking_item_id Booking item ID to retrieve
     * @return array|null Booking item data with related records or null if not found
     */
    public function readOne($booking_item_id) {
        $query = "SELECT 
                    bi.booking_item_id, 
                    bi.booking_type, 
                    bi.booking_date, 
                    bi.status, 
                    bi.student_id,
                    u.name as student_name,
                    u.email as student_email,
                    bi.flight_id, 
                    bi.hotel_id, 
                    bi.car_id, 
                    bi.grade, 
                    bi.remarks,
                    bi.booking_snapshot,
                    bi.graded_by,
                    grader.name as grader_name,
                    bi.created_at, 
                    bi.updated_at
                  FROM " . $this->table_name . " bi
                  LEFT JOIN " . bc_reserva_user_table() . " u ON bi.student_id = u.user_id
                  LEFT JOIN " . bc_reserva_user_table() . " grader ON bi.graded_by = grader.user_id
                  WHERE bi.booking_item_id = :booking_item_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":booking_item_id", $booking_item_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->booking_item_id = $row['booking_item_id'];
            $this->booking_type = $row['booking_type'];
            $this->booking_date = $row['booking_date'];
            $this->status = $row['status'];
            $this->student_id = $row['student_id'];
            $this->flight_id = $row['flight_id'];
            $this->hotel_id = $row['hotel_id'];
            $this->car_id = $row['car_id'];
            $this->grade = $row['grade'];
            $this->remarks = $row['remarks'];
            $this->booking_snapshot = $row['booking_snapshot'] ?? null;
            $this->graded_by = $row['graded_by'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return $row;
        }
        return null;
    }

    /**
     * Read all booking items with optional filtering
     * @param int $student_id Optional student ID filter
     * @param string $status Optional status filter
     * @param string $booking_type Optional booking type filter
     * @param int|null $facultyId Optional faculty ID to filter bookings (only show bookings created while this faculty was active)
     * @return array Array of booking item records
     */
    public function readAll($student_id = null, $status = null, $booking_type = null, $facultyId = null) {
        if ($this->conn === null) {
            return [];
        }
        $query = "SELECT 
                    bi.booking_item_id, 
                    bi.booking_type, 
                    bi.booking_date, 
                    bi.status, 
                    bi.student_id,
                    u.name as student_name,
                    bi.flight_id, 
                    bi.hotel_id, 
                    bi.car_id, 
                    bi.grade, 
                    bi.remarks, 
                    bi.booking_snapshot,
                    bi.graded_by,
                    bi.created_at, 
                    bi.updated_at
                  FROM " . $this->table_name . " bi
                  LEFT JOIN " . bc_reserva_user_table() . " u ON bi.student_id = u.user_id";

        $conditions = [];
        $params = [];

        // Filter by faculty ID if provided (only show bookings created while this faculty was active)
        if ($facultyId !== null) {
            require_once __DIR__ . '/../models/Settings.php';
            $settingsModel = new Settings();
            $facultyBookingIds = $settingsModel->getBookingItemIdsForFaculty($facultyId);

            if (empty($facultyBookingIds)) {
                // No bookings for this faculty, return empty array
                return [];
            }

            $conditions[] = "bi.booking_item_id IN (" . implode(',', $facultyBookingIds) . ")";
            $conditions[] = self::sqlExcludeRoundTripReturnLeg('bi');
        }

        if ($student_id !== null) {
            $conditions[] = "bi.student_id = :student_id";
            $params[':student_id'] = $student_id;
        }

        if ($status !== null) {
            $conditions[] = "bi.status = :status";
            $params[':status'] = $status;
        }

        // Only filter by type when a non-empty value is provided (null or '' = show all types)
        if ($booking_type !== null && $booking_type !== '') {
            $conditions[] = "bi.booking_type = :booking_type";
            $params[':booking_type'] = $booking_type;
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY bi.created_at DESC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update booking item information
     * @return bool True if successful, false otherwise
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET booking_type = :booking_type,
                      booking_date = :booking_date,
                      status = :status,
                      flight_id = :flight_id,
                      hotel_id = :hotel_id,
                      car_id = :car_id,
                      grade = :grade,
                      remarks = :remarks,
                      graded_by = :graded_by
                  WHERE booking_item_id = :booking_item_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":booking_type", $this->booking_type);
        $stmt->bindParam(":booking_date", $this->booking_date);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":flight_id", $this->flight_id, PDO::PARAM_INT);
        $stmt->bindParam(":hotel_id", $this->hotel_id, PDO::PARAM_INT);
        $stmt->bindParam(":car_id", $this->car_id, PDO::PARAM_INT);
        $stmt->bindParam(":grade", $this->grade, PDO::PARAM_STR);
        $stmt->bindParam(":remarks", $this->remarks);
        $stmt->bindParam(":graded_by", $this->graded_by, PDO::PARAM_INT);
        $stmt->bindParam(":booking_item_id", $this->booking_item_id);

        return $stmt->execute();
    }

    /**
     * Grade a booking item (update grade, remarks, and graded_by)
     * @param int $booking_item_id Booking item ID to grade
     * @param float $grade Grade value (0.00 to 100.00)
     * @param string $remarks Grading remarks
     * @param int $graded_by User ID of the grader
     * @return bool True if successful, false otherwise
     */
    public function gradeBooking($booking_item_id, $grade, $remarks, $graded_by) {
        // Keep original booking metadata in remarks (Contact/Passengers/etc.)
        // and prepend grading block so parseGradeBreakdown() still works.
        $existingRemarks = '';
        $metaSeparator = "\n\n--- BOOKING DETAILS ---\n";
        $readStmt = $this->conn->prepare("SELECT remarks FROM " . $this->table_name . " WHERE booking_item_id = :booking_item_id LIMIT 1");
        $readStmt->bindParam(":booking_item_id", $booking_item_id);
        if ($readStmt->execute()) {
            $current = $readStmt->fetch(PDO::FETCH_ASSOC);
            $existingRemarks = (string)($current['remarks'] ?? '');
        }

        $gradingRemarks = trim((string)$remarks);
        $bookingMeta = '';
        if ($existingRemarks !== '') {
            $parts = explode($metaSeparator, $existingRemarks, 2);
            if (count($parts) === 2) {
                // Already merged before; keep only the stored booking metadata block.
                $bookingMeta = trim($parts[1]);
            } else {
                // First grading pass; preserve original booking remarks as metadata block.
                $bookingMeta = trim($existingRemarks);
            }
        }

        $mergedRemarks = $gradingRemarks;
        if ($bookingMeta !== '') {
            $mergedRemarks .= $metaSeparator . $bookingMeta;
        }

        $query = "UPDATE " . $this->table_name . "
                  SET grade = :grade,
                      remarks = :remarks,
                      graded_by = :graded_by,
                      status = 'graded'
                  WHERE booking_item_id = :booking_item_id";

        $stmt = $this->conn->prepare($query);
        // Round to 2 decimals so 100% is stored as 100.00 not 99.99 (float precision)
        $gradeRounded = round((float)$grade, 2);
        $stmt->bindParam(":grade", $gradeRounded);
        $stmt->bindParam(":remarks", $mergedRemarks);
        $stmt->bindParam(":graded_by", $graded_by);
        $stmt->bindParam(":booking_item_id", $booking_item_id);

        return $stmt->execute();
    }

    /**
     * Delete a booking item
     * @param int $booking_item_id Booking item ID to delete
     * @return bool True if successful, false otherwise
     */
    public function delete($booking_item_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE booking_item_id = :booking_item_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":booking_item_id", $booking_item_id);
        return $stmt->execute();
    }

    /**
     * Get bookings available for grading (confirmed or completed, not yet graded; includes inactive students)
     * @param int|null $facultyId Optional faculty ID to filter bookings (only show bookings created while this faculty was active)
     * @return array Array of booking items ready for grading
     */
    public function getBookingsForGrading($facultyId = null) {
        $query = "SELECT 
                    bi.booking_item_id, 
                    bi.booking_type, 
                    bi.booking_date, 
                    bi.status, 
                    bi.student_id,
                    u.name as student_name,
                    u.email as student_email,
                    u.status as student_status,
                    bi.flight_id, 
                    bi.hotel_id, 
                    bi.car_id, 
                    bi.grade, 
                    bi.remarks, 
                    bi.graded_by,
                    bi.created_at
                  FROM " . $this->table_name . " bi
                  INNER JOIN " . bc_reserva_user_table() . " u ON bi.student_id = u.user_id";
        
        // Filter by faculty ID if provided (only show bookings created while this faculty was active)
        if ($facultyId !== null) {
            require_once __DIR__ . '/../models/Settings.php';
            $settingsModel = new Settings();
            $facultyBookingIds = $settingsModel->getBookingItemIdsForFaculty($facultyId);

            if (empty($facultyBookingIds)) {
                // No bookings for this faculty, return empty array
                return [];
            }

            $query .= " WHERE bi.booking_item_id IN (" . implode(',', $facultyBookingIds) . ")";
            $query .= " AND (bi.status = 'confirmed' OR bi.status = 'completed')";
            $query .= " AND bi.grade IS NULL";
            $query .= " AND " . self::sqlExcludeRoundTripReturnLeg('bi');
        } else {
            $query .= " WHERE (bi.status = 'confirmed' OR bi.status = 'completed')";
            $query .= " AND bi.grade IS NULL";
            $query .= " AND " . self::sqlExcludeRoundTripReturnLeg('bi');
        }
        
        $query .= " ORDER BY bi.booking_date ASC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get graded bookings with student and grader information
     * @param int|null $student_id Optional student ID filter
     * @param int|null $graded_by Optional grader (faculty) ID filter
     * @param int|null $facultyId Optional faculty ID to filter bookings (only show bookings created while this faculty was active)
     * @return array Array of graded booking items
     */
    public function getGradedBookings($student_id = null, $graded_by = null, $facultyId = null) {
        $query = "SELECT 
                    bi.booking_item_id, 
                    bi.booking_type, 
                    bi.booking_date, 
                    bi.status, 
                    bi.student_id,
                    bi.flight_id,
                    bi.hotel_id,
                    bi.car_id,
                    u.name as student_name,
                    u.email as student_email,
                    bi.grade, 
                    bi.remarks, 
                    bi.graded_by,
                    grader.name as grader_name,
                    bi.updated_at as graded_date
                  FROM " . $this->table_name . " bi
                  INNER JOIN " . bc_reserva_user_table() . " u ON bi.student_id = u.user_id
                  LEFT JOIN " . bc_reserva_user_table() . " grader ON bi.graded_by = grader.user_id
                  WHERE bi.grade IS NOT NULL
                  AND " . self::sqlExcludeRoundTripReturnLeg('bi');

        $conditions = [];
        $params = [];

        // Filter by faculty ID if provided (only show bookings created while this faculty was active)
        if ($facultyId !== null) {
            require_once __DIR__ . '/../models/Settings.php';
            $settingsModel = new Settings();
            $facultyBookingIds = $settingsModel->getBookingItemIdsForFaculty($facultyId);

            if (empty($facultyBookingIds)) {
                // No bookings for this faculty, return empty array
                return [];
            }

            $conditions[] = "bi.booking_item_id IN (" . implode(',', $facultyBookingIds) . ")";
        }

        if ($student_id !== null) {
            $conditions[] = "bi.student_id = :student_id";
            $params[':student_id'] = $student_id;
        }

        if ($graded_by !== null) {
            $conditions[] = "bi.graded_by = :graded_by";
            $params[':graded_by'] = $graded_by;
        }
        
        if (!empty($conditions)) {
            $query .= " AND " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY bi.updated_at DESC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get average grade for a specific student
     * @param int $student_id Student ID
     * @param int|null $facultyId Optional faculty ID to filter bookings (only show bookings created while this faculty was active)
     * @return float|null Average grade or null if no grades exist
     */
    public function getStudentAverageGrade($student_id, $facultyId = null) {
        $query = "SELECT AVG(grade) as average_grade
                  FROM " . $this->table_name . "
                  WHERE student_id = :student_id
                  AND grade IS NOT NULL
                  AND " . self::sqlExcludeRoundTripReturnLegBare();
        
        // Filter by faculty ID if provided
        if ($facultyId !== null) {
            require_once __DIR__ . '/../models/Settings.php';
            $settingsModel = new Settings();
            $facultyBookingIds = $settingsModel->getBookingItemIdsForFaculty($facultyId);

            if (empty($facultyBookingIds)) {
                return null;
            }

            $query .= " AND booking_item_id IN (" . implode(',', $facultyBookingIds) . ")";
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result['average_grade'] === null) {
            return null;
        }
        // Round to 2 decimals so 100% displays as 100.00 not 99.99 (float/AVG precision)
        return round((float)$result['average_grade'], 2);
    }

    /**
     * Get grade statistics for faculty dashboard
     * @param int|null $facultyId Optional faculty ID to filter bookings (only show bookings created while this faculty was active)
     * @return array Statistics array
     */
    public function getGradeStatistics($facultyId = null) {
        $stats = [];
        
        // Get booking IDs for this faculty if filtering
        $facultyBookingIds = null;
        if ($facultyId !== null) {
            require_once __DIR__ . '/../models/Settings.php';
            $settingsModel = new Settings();
            $facultyBookingIds = $settingsModel->getBookingItemIdsForFaculty($facultyId);

            if (empty($facultyBookingIds)) {
                // New faculty with no assigned bookings should see a clean dashboard.
                return [
                    'pending_grading' => 0,
                    'total_graded' => 0,
                    'overall_average' => null
                ];
            }
        }

        // Total bookings pending grading (match getBookingsForGrading: no student active filter)
        $query1 = "SELECT COUNT(*) as count
                   FROM " . $this->table_name . " bi
                   WHERE (bi.status = 'confirmed' OR bi.status = 'completed')
                   AND bi.grade IS NULL
                   AND " . self::sqlExcludeRoundTripReturnLeg('bi');
        
        if ($facultyBookingIds !== null) {
            $query1 .= " AND bi.booking_item_id IN (" . implode(',', array_map('intval', $facultyBookingIds)) . ")";
        }

        $stmt1 = $this->conn->prepare($query1);
        $stmt1->execute();
        $result1 = $stmt1->fetch(PDO::FETCH_ASSOC);
        $stats['pending_grading'] = (int)$result1['count'];

        // Total graded bookings
        $query2 = "SELECT COUNT(*) as count
                   FROM " . $this->table_name . "
                   WHERE grade IS NOT NULL
                   AND " . self::sqlExcludeRoundTripReturnLegBare();
        
        if ($facultyBookingIds !== null) {
            $query2 .= " AND booking_item_id IN (" . implode(',', array_map('intval', $facultyBookingIds)) . ")";
        }

        $stmt2 = $this->conn->prepare($query2);
        $stmt2->execute();
        $result2 = $stmt2->fetch(PDO::FETCH_ASSOC);
        $stats['total_graded'] = (int)$result2['count'];

        // Overall average grade
        $query3 = "SELECT AVG(grade) as avg_grade
                   FROM " . $this->table_name . "
                   WHERE grade IS NOT NULL
                   AND " . self::sqlExcludeRoundTripReturnLegBare();
        
        if ($facultyBookingIds !== null) {
            $query3 .= " AND booking_item_id IN (" . implode(',', array_map('intval', $facultyBookingIds)) . ")";
        }

        $stmt3 = $this->conn->prepare($query3);
        $stmt3->execute();
        $result3 = $stmt3->fetch(PDO::FETCH_ASSOC);
        $stats['overall_average'] = $result3['avg_grade'] !== null ? (float)$result3['avg_grade'] : null;

        return $stats;
    }

    /**
     * Check if student is active (prevent grading inactive students)
     * @param int $student_id Student ID
     * @return bool True if student is active, false otherwise
     */
    public function isStudentActive($student_id) {
        $query = "SELECT status FROM " . bc_reserva_user_table() . " WHERE user_id = :student_id AND role = 'student' LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result && $result['status'] === 'active';
    }

    /**
     * Get upcoming bookings for a student (bookings with future dates)
     * @param int $student_id Student ID
     * @param int $limit Optional limit (default: 10)
     * @return array Array of upcoming booking items
     */
    public function getUpcomingBookings($student_id, $limit = 10) {
        $query = "SELECT 
                    bi.booking_item_id, 
                    bi.booking_type, 
                    bi.booking_date, 
                    bi.status, 
                    bi.student_id,
                    bi.flight_id, 
                    bi.hotel_id, 
                    bi.car_id, 
                    bi.grade, 
                    bi.remarks,
                    bi.created_at
                  FROM " . $this->table_name . " bi
                  WHERE bi.student_id = :student_id
                  AND bi.booking_date >= NOW()
                  AND bi.status != 'cancelled'
                  ORDER BY bi.booking_date ASC
                  LIMIT :limit";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id, PDO::PARAM_INT);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get student grades with booking details
     * @param int $student_id Student ID
     * @return array Array of graded booking items
     */
    /**
     * Get all grades for a specific student
     * @param int $student_id Student ID
     * @param int|null $facultyId Optional faculty ID to filter bookings (only show bookings created while this faculty was active)
     * @return array Array of graded booking items
     */
    public function getStudentGrades($student_id, $facultyId = null) {
        return $this->getGradedBookings($student_id, null, $facultyId);
    }

    /**
     * @param string|null $raw Column value from BOOKING_ITEM.booking_snapshot
     * @return array Decoded snapshot (flight/hotel/car) or empty array
     */
    private static function decodeBookingSnapshot($raw) {
        if ($raw === null || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Attach flight, hotel, car to $result (by reference). Uses live rows when present, else JSON snapshot from confirmation.
     *
     * @param array $result Row from readOne (must include booking_snapshot when column exists)
     */
    private function attachRelatedServiceDetails(array &$result) {
        $snapshot = self::decodeBookingSnapshot($result['booking_snapshot'] ?? null);
        $booking = $result;
        $remarks = $booking['remarks'] ?? '';

        $result['flight'] = null;
        $result['hotel'] = null;
        $result['car'] = null;

        $flightModel = null;
        if (!empty($booking['flight_id'])) {
            require_once __DIR__ . '/Flight.php';
            $flightModel = new Flight();
            $flight = $flightModel->readOne($booking['flight_id']);
            if ($flight) {
                $travel_class = null;
                if (preg_match('/Travel Class:\s*([^|]+)/i', $remarks, $m)) {
                    $travel_class = trim($m[1]);
                } elseif (preg_match('/\|\s*Class:\s*([^|]+)/i', $remarks, $m)) {
                    $travel_class = trim($m[1]);
                }
                if ($travel_class !== null && $travel_class !== '') {
                    $cabin_price = $flightModel->getPriceForFareClass($booking['flight_id'], $travel_class);
                    if ($cabin_price !== null) {
                        $flight['price'] = (float)$cabin_price;
                    }
                    $flight['fare_class'] = $travel_class;
                    $cabin_meal = $flightModel->getMealForFareClass($booking['flight_id'], $travel_class);
                    if ($cabin_meal !== null) {
                        $flight['meal'] = $cabin_meal;
                    }
                }
                $result['flight'] = $flight;
            }
        }
        if (($booking['booking_type'] ?? '') === 'package' && empty($result['flight']) && $remarks !== '' && preg_match('/Return\s+flight\s+ID:\s*(\d+)/i', $remarks, $m)) {
            if ($flightModel === null) {
                require_once __DIR__ . '/Flight.php';
                $flightModel = new Flight();
            }
            $fallbackFlight = $flightModel->readOne((int)$m[1]);
            if ($fallbackFlight) {
                $result['flight'] = $fallbackFlight;
            }
        }
        if (empty($result['flight']) && !empty($snapshot['flight']) && is_array($snapshot['flight'])) {
            $result['flight'] = $snapshot['flight'];
        }

        if (!empty($booking['hotel_id'])) {
            require_once __DIR__ . '/Hotel.php';
            $hotelModel = new Hotel();
            $hotel = $hotelModel->readOne($booking['hotel_id']);
            if ($hotel) {
                $result['hotel'] = $hotel;
            }
        }
        if (empty($result['hotel']) && !empty($snapshot['hotel']) && is_array($snapshot['hotel'])) {
            $result['hotel'] = $snapshot['hotel'];
        }

        if (!empty($booking['car_id'])) {
            require_once __DIR__ . '/Car.php';
            $carModel = new Car();
            $car = $carModel->readOne($booking['car_id']);
            if ($car) {
                $result['car'] = $car;
            }
        }
        if (empty($result['car']) && !empty($snapshot['car']) && is_array($snapshot['car'])) {
            $result['car'] = $snapshot['car'];
        }
    }

    /**
     * Booking row + flight/hotel/car for "View details" (any status). Optional student ownership check.
     *
     * @param int $booking_item_id Booking item ID
     * @param int|null $student_id If set, require this student owns the booking; null = no check (e.g. faculty)
     * @return array|null
     */
    public function getBookingDetailsForDisplay($booking_item_id, $student_id = null) {
        $booking = $this->readOne($booking_item_id);
        if (!$booking) {
            return null;
        }
        if ($student_id !== null && (int)$booking['student_id'] !== (int)$student_id) {
            return null;
        }
        $result = $booking;
        $this->attachRelatedServiceDetails($result);
        return $result;
    }

    /**
     * Get full booking details with related entities (flight, hotel, car) for ticket generation
     * @param int $booking_item_id Booking item ID
     * @param int $student_id Student ID (for ownership verification)
     * @param bool $allowPending Allow pending status (for confirmation process)
     * @return array|null Full booking data or null if not found/unauthorized
     */
    public function getFullBookingDetails($booking_item_id, $student_id = null, $allowPending = false) {
        $booking = $this->readOne($booking_item_id);

        if (!$booking) {
            return null;
        }

        if ($student_id !== null && (int)$booking['student_id'] !== (int)$student_id) {
            return null;
        }

        $allowedStatuses = ['confirmed', 'completed', 'graded'];
        if ($allowPending) {
            $allowedStatuses[] = 'pending';
        }
        if (!in_array($booking['status'], $allowedStatuses)) {
            return null;
        }

        $result = $booking;
        $this->attachRelatedServiceDetails($result);

        return $result;
    }
}
?>

