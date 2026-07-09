<?php
/**
 * User Model
 * BC-RESERVA – GDS Booking Simulator
 * 
 * Handles CRUD operations for the USER table.
 * Represents users in the system (students, instructors, admins).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/EmailHelper.php';

class User {
    private $conn;
    /** Quoted identifier; set in constructor after DB connects (see bc_reserva_user_table()). */
    private $table_name;

    public $user_id;
    public $school_id;
    public $role;
    public $name;
    public $email;
    public $mobile_number;
    public $email_verified;
    public $password;
    public $status;
    public $login_provider;
    public $created_at;
    public $updated_at;

    /**
     * Constructor - Initialize database connection
     */
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
        $this->table_name = bc_reserva_user_table();
    }

    /** False when MySQL connection failed (wrong host/credentials/db name, not “wrong password”). */
    public function hasDbConnection(): bool {
        return $this->conn instanceof PDO;
    }

    /**
     * Create a new user
     * @return bool True if successful, false otherwise
     */
    public function create() {
        if (!empty($this->email)) {
            $this->email = EmailHelper::normalizeForUniqueness($this->email);
        }

        $query = "INSERT INTO " . $this->table_name . "
                  (school_id, role, name, email, mobile_number, email_verified, password, status, login_provider)
                  VALUES (:school_id, :role, :name, :email, :mobile_number, :email_verified, :password, :status, :login_provider)";

        $stmt = $this->conn->prepare($query);

        // Hash password before storing (if provided)
        // For social login users, password is NULL
        $hashed_password = null;
        if (!empty($this->password)) {
            $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
        }

        // Set default login_provider if not specified
        if (empty($this->login_provider)) {
            $this->login_provider = 'local';
        }

        // Set default email_verified if not specified
        if (!isset($this->email_verified)) {
            $this->email_verified = false;
        }

        // Bind values (use bindValue for mobile_number so contact number is persisted)
        $stmt->bindParam(":school_id", $this->school_id);
        $stmt->bindParam(":role", $this->role);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":email", $this->email);
        $mobile = $this->mobile_number !== null && $this->mobile_number !== '' ? (string) $this->mobile_number : null;
        $stmt->bindValue(":mobile_number", $mobile, $mobile !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(":email_verified", $this->email_verified, PDO::PARAM_BOOL);
        // Bind password as NULL if not provided (for social login)
        if ($hashed_password === null) {
            $stmt->bindValue(":password", null, PDO::PARAM_NULL);
        } else {
            $stmt->bindParam(":password", $hashed_password);
        }
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":login_provider", $this->login_provider);

        if ($stmt->execute()) {
            $this->user_id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }

    /**
     * Read a single user by ID
     * @param int $user_id User ID to retrieve
     * @return array|null User data or null if not found
     */
    public function readOne($user_id) {
        $query = "SELECT user_id, school_id, role, name, email, mobile_number, email_verified, status, login_provider, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE user_id = :user_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->user_id = $row['user_id'];
            $this->school_id = $row['school_id'] ?? null;
            $this->role = $row['role'];
            $this->name = $row['name'];
            $this->email = $row['email'] ?? null;
            $this->mobile_number = $row['mobile_number'] ?? null;
            $this->email_verified = isset($row['email_verified']) ? (bool)$row['email_verified'] : false;
            $this->status = $row['status'];
            $this->login_provider = $row['login_provider'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
            return $row;
        }
        return null;
    }

    /**
     * Read user by email (for login purposes)
     * @param string $email Email address
     * @return array|null User data including password hash, or null if not found
     */
    public function readByEmail($email) {
        if ($email !== null && $email !== '') {
            $email = EmailHelper::normalizeForUniqueness($email);
        }

        $query = "SELECT user_id, school_id, role, name, email, password, status, login_provider, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE email = :email
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":email", $email);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Read user by school_id (for login purposes)
     * @param string $school_id School ID (e.g., 202101676)
     * @return array|null User data including password hash, or null if not found
     */
    public function readBySchoolId($school_id) {
        $query = "SELECT user_id, school_id, role, name, email, password, status, login_provider, created_at, updated_at
                  FROM " . $this->table_name . "
                  WHERE school_id = :school_id
                  LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":school_id", $school_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Read all users with optional filtering
     * @param string $role Optional role filter
     * @param string $status Optional status filter
     * @param string $login_provider Optional login provider filter
     * @param string|null $date_from Optional filter: created_at >= this date (Y-m-d)
     * @param string|null $date_to Optional filter: created_at <= this date (Y-m-d)
     * @return array Array of user records
     */
    public function readAll($role = null, $status = null, $login_provider = null, $date_from = null, $date_to = null) {
        if ($this->conn === null) {
            return [];
        }
        $query = "SELECT user_id, school_id, role, name, email, mobile_number, status, login_provider, created_at, updated_at
                  FROM " . $this->table_name;

        $conditions = [];
        $params = [];

        if ($role !== null) {
            $conditions[] = "role = :role";
            $params[':role'] = $role;
        }

        if ($status !== null) {
            $conditions[] = "status = :status";
            $params[':status'] = $status;
        }

        if ($login_provider !== null) {
            $conditions[] = "login_provider = :login_provider";
            $params[':login_provider'] = $login_provider;
        }

        if (!empty($date_from)) {
            $conditions[] = "DATE(created_at) >= :date_from";
            $params[':date_from'] = $date_from;
        }
        if (!empty($date_to)) {
            $conditions[] = "DATE(created_at) <= :date_to";
            $params[':date_to'] = $date_to;
        }

        if (!empty($conditions)) {
            $query .= " WHERE " . implode(" AND ", $conditions);
        }

        $query .= " ORDER BY created_at DESC";

        $stmt = $this->conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update user information
     * @return bool True if successful, false otherwise
     */
    public function update() {
        if (!empty($this->email)) {
            $this->email = EmailHelper::normalizeForUniqueness($this->email);
        }

        $query = "UPDATE " . $this->table_name . "
                  SET school_id = :school_id,
                      role = :role,
                      name = :name,
                      email = :email,
                      mobile_number = :mobile_number,
                      email_verified = :email_verified,
                      status = :status,
                      login_provider = :login_provider";

        // Only update password if it's provided
        if (!empty($this->password)) {
            $query .= ", password = :password";
        }

        $query .= " WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":school_id", $this->school_id);
        $stmt->bindParam(":role", $this->role);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":mobile_number", $this->mobile_number);
        $stmt->bindValue(":email_verified", isset($this->email_verified) ? $this->email_verified : false, PDO::PARAM_BOOL);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":login_provider", $this->login_provider);
        $stmt->bindParam(":user_id", $this->user_id);

        if (!empty($this->password)) {
            $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
            $stmt->bindParam(":password", $hashed_password);
        }

        return $stmt->execute();
    }
    
    /**
     * Deactivate all other faculty members except the specified one
     * Used to ensure only one faculty can be active at a time
     * @param int $exclude_user_id User ID to exclude from deactivation
     * @return bool True if successful, false otherwise
     */
    public function deactivateAllOtherFaculty($exclude_user_id = 0) {
        $query = "UPDATE " . $this->table_name . "
                  SET status = 'inactive'
                  WHERE role = 'faculty' AND status = 'active'";
        
        if ($exclude_user_id > 0) {
            $query .= " AND user_id != :exclude_user_id";
        }
        
        $stmt = $this->conn->prepare($query);
        
        if ($exclude_user_id > 0) {
            $stmt->bindParam(":exclude_user_id", $exclude_user_id);
        }
        
        return $stmt->execute();
    }
    
    /**
     * Verify user email (set email_verified to true and status to active)
     * @param int $user_id User ID
     * @return bool True if successful, false otherwise
     */
    public function verifyEmail($user_id) {
        $query = "UPDATE " . $this->table_name . "
                  SET email_verified = TRUE, status = 'active'
                  WHERE user_id = :user_id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Set user status (e.g. active/inactive)
     * @param int $user_id User ID
     * @param string $status New status (e.g. 'active', 'inactive')
     * @return bool True if successful, false otherwise
     */
    public function setStatus($user_id, $status) {
        $query = "UPDATE " . $this->table_name . "
                  SET status = :status
                  WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":user_id", $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Delete a user
     * @param int $user_id User ID to delete
     * @return bool True if successful, false otherwise
     */
    public function delete($user_id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":user_id", $user_id);
        return $stmt->execute();
    }

    /**
     * Whether this account may use School ID / email + password (not social-only).
     * NULL or empty login_provider is treated as local for legacy/imported rows.
     */
    public static function allowsLocalPasswordLogin($loginProvider): bool {
        $lp = strtolower(trim((string)($loginProvider ?? '')));

        return $lp === '' || $lp === 'local';
    }

    /**
     * Check plaintext password against stored value (password_hash bcrypt/argon2, legacy MD5 hex, or plaintext import).
     */
    public static function passwordMatchesStored(string $plain, $storedHash): bool {
        if ($plain === '') {
            return false;
        }
        $stored = trim((string)($storedHash ?? ''));
        if ($stored === '') {
            return false;
        }

        // password_hash / password_verify (bcrypt, argon2)
        if (password_verify($plain, $stored)) {
            return true;
        }

        // Legacy imports: 32-char MD5 (hex), case-insensitive compare
        if (preg_match('/^[a-f0-9]{32}$/', $stored) === 1) {
            return hash_equals(strtolower($stored), strtolower(md5($plain)));
        }

        // Legacy: stored password is plainly not a modern hash (no $ prefix, short enough)
        if (strpos($stored, '$') === false && strlen($stored) <= 128 && hash_equals($stored, $plain)) {
            return true;
        }

        return false;
    }

    /**
     * Verify password for local authentication
     * @param string $identifier School ID, user ID, or email
     * @param string $password Plain text password
     * @return array|null User data if password is correct, null otherwise
     */
    public function verifyPassword($identifier, $password) {
        if ($this->conn === null) {
            return null;
        }
        // Always try school_id first so student IDs (any format/length) match correctly.
        // Then try email. Finally try user_id if identifier is numeric.
        $identifier = trim((string) $identifier);
        $user = null;

        $cols = "user_id, school_id, role, name, email, mobile_number, email_verified, password, status, login_provider, created_at, updated_at";

        // 1) school_id (TRIM avoids trailing-space mismatches from imports)
        $query = "SELECT {$cols}
                  FROM " . $this->table_name . "
                  WHERE TRIM(COALESCE(school_id, '')) = :school_id
                  LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':school_id', $identifier);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2) Same match case-insensitive (some DB dumps use different casing for alphanumeric IDs)
        if (!$user && $identifier !== '') {
            $query = "SELECT {$cols}
                      FROM " . $this->table_name . "
                      WHERE LOWER(TRIM(COALESCE(school_id, ''))) = LOWER(:school_id)
                      LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':school_id', $identifier);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        // 3) Email (validated or contains @ — user may type email in School ID box)
        if (!$user && (strpos($identifier, '@') !== false || filter_var($identifier, FILTER_VALIDATE_EMAIL))) {
            $emailLookup = EmailHelper::normalizeForUniqueness($identifier);
            $query = "SELECT {$cols}
                      FROM " . $this->table_name . "
                      WHERE email = :email OR LOWER(TRIM(email)) = LOWER(TRIM(:email2))
                      LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':email', $emailLookup);
            $stmt->bindValue(':email2', $emailLookup);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        // 4) user_id when numeric (admin/faculty convenience)
        if (!$user && is_numeric($identifier)) {
            $uid = (int) $identifier;
            if ($uid > 0) {
                $query = "SELECT {$cols}
                          FROM " . $this->table_name . "
                          WHERE user_id = :user_id
                          LIMIT 1";
                $stmt = $this->conn->prepare($query);
                $stmt->bindValue(':user_id', $uid, PDO::PARAM_INT);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        }

        // Block social-only accounts; legacy rows often have NULL/empty login_provider — treat as local
        if ($user && !self::allowsLocalPasswordLogin($user['login_provider'] ?? null)) {
            return null;
        }

        $passwordPlain = $password === null ? '' : (string) $password;
        if ($user && ($user['password'] ?? '') !== ''
            && self::passwordMatchesStored($passwordPlain, $user['password'])) {
            // Move MD5/plaintext imports to bcrypt on successful login; refresh bcrypt cost when needed.
            $storedTrim = trim((string) $user['password']);
            $shouldRehash = false;
            if ($storedTrim !== '' && isset($storedTrim[0]) && $storedTrim[0] === '$') {
                $shouldRehash = password_needs_rehash($storedTrim, PASSWORD_DEFAULT);
            } elseif ($storedTrim !== '') {
                $shouldRehash = true;
            }
            if ($shouldRehash) {
                try {
                    $newHash = password_hash($passwordPlain, PASSWORD_DEFAULT);
                    $up = $this->conn->prepare('UPDATE ' . $this->table_name . ' SET password = :p WHERE user_id = :id LIMIT 1');
                    $up->bindValue(':p', $newHash);
                    $up->bindValue(':id', (int) $user['user_id'], PDO::PARAM_INT);
                    $up->execute();
                } catch (Throwable $e) {
                    error_log('User password migration rehash skipped: ' . $e->getMessage());
                }
            }
            unset($user['password']);

            return $user;
        }

        if (defined('BC_RESERVA_DEBUG') && BC_RESERVA_DEBUG === true) {
            if (!$user) {
                error_log('verifyPassword: no row matched identifier (length=' . strlen($identifier) . ', table resolved)');
            } else {
                error_log('verifyPassword: matched user_id=' . (int)$user['user_id'] . ' but password did not verify (check hash format)');
            }
        }

        return null;
    }

    /**
     * Find or create user by email (for social login)
     * If user exists, return user data. If not, create new user.
     * @param string $email User email
     * @param string $name User name
     * @param string $login_provider Login provider ('google' or 'facebook')
     * @return array User data
     */
    public function findOrCreateByEmail($email, $name, $login_provider) {
        // Check if user exists
        $existingUser = $this->readByEmail($email);
        
        if ($existingUser) {
            // User exists, return user data (without password)
            unset($existingUser['password']);
            return $existingUser;
        }
        
        // User doesn't exist, create new user (mobile_number not available here; use registration form flow instead)
        $this->name = $name;
        $this->email = $email;
        $this->mobile_number = null; // Contact number must be collected via complete registration form
        $this->password = null; // No password for social login
        $this->role = 'student'; // Default role for new social login users
        $this->status = 'active'; // Default status
        $this->login_provider = $login_provider;
        // Generate a unique school_id for social login users (format: SOC-{timestamp}-{random})
        // This ensures uniqueness while being identifiable as social login
        $this->school_id = 'SOC-' . time() . '-' . substr(md5($email . $login_provider), 0, 6);
        $this->email_verified = true; // Social login emails are pre-verified by provider
        
        if ($this->create()) {
            // Return newly created user (without password)
            $newUser = $this->readOne($this->user_id);
            if ($newUser) {
                unset($newUser['password']);
            }
            return $newUser;
        }
        
        return null;
    }

    /**
     * Create a user for social login (Google/Facebook)
     * @param string $email User email
     * @param string $name User name
     * @param string $login_provider Login provider ('google' or 'facebook')
     * @return array|null Created user data or null on failure
     */
    public function createSocialUser($email, $name, $login_provider) {
        $this->name = $name;
        $this->email = $email;
        $this->mobile_number = null; // Contact number should be collected via complete registration form
        $this->password = null;
        $this->role = 'student';
        $this->status = 'active';
        $this->login_provider = $login_provider;
        
        if ($this->create()) {
            return $this->readOne($this->user_id);
        }
        
        return null;
    }
}
?>

