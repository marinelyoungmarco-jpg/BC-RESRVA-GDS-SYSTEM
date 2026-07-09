<?php
/**
 * OTP Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the OTP table.
 * Manages one-time passwords for user authentication/verification.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/EmailHelper.php';

class Otp {
    private $conn;
    private $table_name;

    public $otp_id;
    public $otp_code;
    public $purpose;
    public $expiration_time;
    public $user_id;
    public $email;
    public $created_at;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_ident('otp');
    }

    /**
     * Create a new OTP record
     * @return bool True if successful, false otherwise
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  (otp_code, purpose, expiration_time, user_id, email)
                  VALUES (:otp_code, :purpose, :expiration_time, :user_id, :email)";

        $stmt = $this->conn->prepare($query);

        // Set default purpose if not specified
        if (empty($this->purpose)) {
            $this->purpose = 'other';
        }

        if (!empty($this->email)) {
            $this->email = EmailHelper::normalizeForUniqueness($this->email);
        }

        $stmt->bindParam(":otp_code", $this->otp_code);
        $stmt->bindParam(":purpose", $this->purpose);
        $stmt->bindParam(":expiration_time", $this->expiration_time);
        
        // Handle NULL user_id properly (for registration OTPs before user account exists)
        if ($this->user_id === null) {
            $stmt->bindValue(":user_id", null, PDO::PARAM_NULL);
        } else {
            $stmt->bindParam(":user_id", $this->user_id, PDO::PARAM_INT);
        }
        
        $stmt->bindParam(":email", $this->email);

        try {
            if ($stmt->execute()) {
                $this->otp_id = $this->conn->lastInsertId();
                return true;
            }
            // Log error if execute fails
            $errorInfo = $stmt->errorInfo();
            error_log('OTP create failed: ' . print_r($errorInfo, true));
            return false;
        } catch (PDOException $e) {
            error_log('OTP create exception: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Read OTP by email and code (for registration verification)
     * @param string $email Email address
     * @param string $otp_code OTP code to verify
     * @return array|null OTP data if valid, null otherwise
     */
    public function readByEmailAndCode($email, $otp_code) {
        return $this->readByEmailAndCodeWithPurpose($email, $otp_code, 'registration');
    }

    /**
     * Read OTP by email, code, and purpose (e.g. registration, password_reset)
     * @param string $email Email address
     * @param string $otp_code OTP code to verify
     * @param string $purpose OTP purpose (e.g. 'registration', 'password_reset')
     * @return array|null OTP data if valid, null otherwise
     */
    public function readByEmailAndCodeWithPurpose($email, $otp_code, $purpose) {
        if ($email !== null && $email !== '') {
            $email = EmailHelper::normalizeForUniqueness($email);
        }

        $query = "SELECT otp_id, otp_code, purpose, expiration_time, user_id, email, created_at
                  FROM " . $this->table_name . "
                  WHERE email = :email AND otp_code = :otp_code AND purpose = :purpose
                  ORDER BY created_at DESC
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":otp_code", $otp_code);
        $stmt->bindParam(":purpose", $purpose);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Read OTP by user ID and code (for SMS-based verification)
     * @param int $user_id User ID
     * @param string $otp_code OTP code to verify
     * @return array|null OTP data if valid, null otherwise
     */
    public function readByUserAndCodeForRegistration($user_id, $otp_code) {
        $query = "SELECT otp_id, otp_code, purpose, expiration_time, user_id, email, created_at
                  FROM " . $this->table_name . "
                  WHERE user_id = :user_id AND otp_code = :otp_code AND purpose = 'registration'
                  ORDER BY created_at DESC
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":otp_code", $otp_code);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
/**
     * Verify if OTP is valid and not expired (by email)
     * @param string $email Email address
     * @param string $otp_code OTP code to verify
     * @return bool True if valid, false otherwise
     */
    public function verifyByEmail($email, $otp_code) {
        return $this->verifyByEmailWithPurpose($email, $otp_code, 'registration');
    }

    /**
     * Verify if OTP is valid and not expired (by email and purpose)
     * @param string $email Email address
     * @param string $otp_code OTP code to verify
     * @param string $purpose OTP purpose (e.g. 'registration', 'password_reset')
     * @return bool True if valid, false otherwise
     */
    public function verifyByEmailWithPurpose($email, $otp_code, $purpose) {
        $otp = $this->readByEmailAndCodeWithPurpose($email, $otp_code, $purpose);

        if ($otp) {
            $now = new DateTime();
            $expiration = new DateTime($otp['expiration_time']);

            if ($now < $expiration) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Verify if OTP is valid and not expired (by user ID - for SMS verification)
     * @param int $user_id User ID
     * @param string $otp_code OTP code to verify
     * @return bool True if valid, false otherwise
     */
    public function verifyByUserId($user_id, $otp_code) {
        $otp = $this->readByUserAndCodeForRegistration($user_id, $otp_code);
        
        if ($otp) {
            $now = new DateTime();
            $expiration = new DateTime($otp['expiration_time']);
            
            if ($now < $expiration) {
                return true;
            }
        }
        return false;
    }

    /**
     * Read a single OTP by ID
     * @param int $otp_id OTP ID to retrieve
     * @return array|null OTP data or null if not found
     */
    public function readOne($otp_id) {
        $query = "SELECT otp_id, otp_code, expiration_time, user_id, created_at
                  FROM " . $this->table_name . "
                  WHERE otp_id = :otp_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":otp_id", $otp_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->otp_id = $row['otp_id'];
            $this->otp_code = $row['otp_code'];
            $this->expiration_time = $row['expiration_time'];
            $this->user_id = $row['user_id'];
            $this->created_at = $row['created_at'];
            return $row;
        }
        return null;
    }

    /**
     * Read OTP by user ID and code (for verification)
     * @param int $user_id User ID
     * @param string $otp_code OTP code to verify
     * @return array|null OTP data if valid, null otherwise
     */
    public function readByUserAndCode($user_id, $otp_code) {
        $query = "SELECT otp_id, otp_code, expiration_time, user_id, created_at
                  FROM " . $this->table_name . "
                  WHERE user_id = :user_id AND otp_code = :otp_code
                  ORDER BY created_at DESC
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->bindParam(":otp_code", $otp_code);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Read all OTPs for a specific user
     * @param int $user_id User ID
     * @return array Array of OTP records
     */
    public function readByUser($user_id) {
        $query = "SELECT otp_id, otp_code, expiration_time, user_id, created_at
                  FROM " . $this->table_name . "
                  WHERE user_id = :user_id
                  ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Read all OTPs
     * @return array Array of all OTP records
     */
    public function readAll() {
        $query = "SELECT otp_id, otp_code, expiration_time, user_id, created_at
                  FROM " . $this->table_name . "
                  ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verify if OTP is valid and not expired
     * @param int $user_id User ID
     * @param string $otp_code OTP code to verify
     * @return bool True if valid, false otherwise
     */
    public function verify($user_id, $otp_code) {
        $otp = $this->readByUserAndCode($user_id, $otp_code);
        
        if ($otp) {
            $now = new DateTime();
            $expiration = new DateTime($otp['expiration_time']);
            
            if ($now < $expiration) {
                return true;
            }
        }
        return false;
    }

    /**
     * Delete expired OTPs (cleanup function)
     * @return int Number of deleted records
     */
    public function deleteExpired() {
        $query = "DELETE FROM " . $this->table_name . "
                  WHERE expiration_time < NOW()";

        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Delete a specific OTP
     * @param int $otp_id OTP ID to delete
     * @return bool True if successful, false otherwise
     */
    public function delete($otp_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE otp_id = :otp_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":otp_id", $otp_id);
        return $stmt->execute();
    }

    /**
     * Generate a random OTP code
     * @param int $length Length of OTP code (default: 6)
     * @return string Generated OTP code
     */
    public static function generateCode($length = 6) {
        return str_pad(rand(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
    }
}
?>

