<?php
/**
 * E-Ticket Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the E_TICKET table.
 * Manages electronic tickets generated for bookings.
 */

require_once __DIR__ . '/../config/database.php';

class ETicket {
    private $conn;
    private $table_name;
    private $booking_item_table;

    public $ticket_id;
    public $qr_code;
    public $issued_date;
    public $booking_item_id;
    public $created_at;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('e_ticket');
        $this->booking_item_table = bc_reserva_ident('booking_item');
    }

    /**
     * Create a new e-ticket record
     * @return bool True if successful, false otherwise
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  (qr_code, issued_date, booking_item_id)
                  VALUES (:qr_code, :issued_date, :booking_item_id)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":qr_code", $this->qr_code);
        $stmt->bindParam(":issued_date", $this->issued_date);
        $stmt->bindParam(":booking_item_id", $this->booking_item_id);

        if ($stmt->execute()) {
            $this->ticket_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Read a single e-ticket by ID
     * @param int $ticket_id Ticket ID to retrieve
     * @return array|null Ticket data or null if not found
     */
    public function readOne($ticket_id) {
        $query = "SELECT 
                    et.ticket_id, 
                    et.qr_code, 
                    et.issued_date, 
                    et.booking_item_id,
                    bi.booking_type,
                    bi.status as booking_status,
                    et.created_at
                  FROM " . $this->table_name . " et
                  LEFT JOIN " . $this->booking_item_table . " bi ON et.booking_item_id = bi.booking_item_id
                  WHERE et.ticket_id = :ticket_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":ticket_id", $ticket_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->ticket_id = $row['ticket_id'];
            $this->qr_code = $row['qr_code'];
            $this->issued_date = $row['issued_date'];
            $this->booking_item_id = $row['booking_item_id'];
            $this->created_at = $row['created_at'];
            return $row;
        }
        return null;
    }

    /**
     * Read e-ticket by QR code
     * @param string $qr_code QR code to search for
     * @return array|null Ticket data or null if not found
     */
    public function readByQrCode($qr_code) {
        $query = "SELECT 
                    et.ticket_id, 
                    et.qr_code, 
                    et.issued_date, 
                    et.booking_item_id,
                    bi.booking_type,
                    bi.status as booking_status,
                    et.created_at
                  FROM " . $this->table_name . " et
                  LEFT JOIN " . $this->booking_item_table . " bi ON et.booking_item_id = bi.booking_item_id
                  WHERE et.qr_code = :qr_code
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":qr_code", $qr_code);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Read e-ticket by booking item ID
     * @param int $booking_item_id Booking item ID
     * @return array|null Ticket data or null if not found
     */
    public function readByBookingItem($booking_item_id) {
        $query = "SELECT 
                    et.ticket_id, 
                    et.qr_code, 
                    et.issued_date, 
                    et.booking_item_id,
                    bi.booking_type,
                    bi.status as booking_status,
                    et.created_at
                  FROM " . $this->table_name . " et
                  LEFT JOIN " . $this->booking_item_table . " bi ON et.booking_item_id = bi.booking_item_id
                  WHERE et.booking_item_id = :booking_item_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":booking_item_id", $booking_item_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Read all e-tickets with optional filtering
     * @param int $booking_item_id Optional booking item ID filter
     * @return array Array of e-ticket records
     */
    public function readAll($booking_item_id = null) {
        $query = "SELECT 
                    et.ticket_id, 
                    et.qr_code, 
                    et.issued_date, 
                    et.booking_item_id,
                    bi.booking_type,
                    bi.status as booking_status,
                    et.created_at
                  FROM " . $this->table_name . " et
                  LEFT JOIN " . $this->booking_item_table . " bi ON et.booking_item_id = bi.booking_item_id";

        if ($booking_item_id !== null) {
            $query .= " WHERE et.booking_item_id = :booking_item_id";
        }

        $query .= " ORDER BY et.issued_date DESC";

        $stmt = $this->conn->prepare($query);
        if ($booking_item_id !== null) {
            $stmt->bindParam(":booking_item_id", $booking_item_id);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update e-ticket information
     * @return bool True if successful, false otherwise
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET qr_code = :qr_code,
                      issued_date = :issued_date,
                      booking_item_id = :booking_item_id
                  WHERE ticket_id = :ticket_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":qr_code", $this->qr_code);
        $stmt->bindParam(":issued_date", $this->issued_date);
        $stmt->bindParam(":booking_item_id", $this->booking_item_id);
        $stmt->bindParam(":ticket_id", $this->ticket_id);

        return $stmt->execute();
    }

    /**
     * Delete an e-ticket
     * @param int $ticket_id Ticket ID to delete
     * @return bool True if successful, false otherwise
     */
    public function delete($ticket_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE ticket_id = :ticket_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":ticket_id", $ticket_id);
        return $stmt->execute();
    }

    /**
     * Generate a unique QR code for the ticket
     * @param int $booking_item_id Booking item ID
     * @return string Generated QR code
     */
    public static function generateQrCode($booking_item_id) {
        // Generate a unique QR code using booking ID and timestamp
        $timestamp = time();
        $random = rand(1000, 9999);
        return "TKT-" . $booking_item_id . "-" . $timestamp . "-" . $random;
    }
}
?>

