<?php

class User {
    private $conn;
    private $table = 'user';

    public $id;
    public $username;
    public $email;
    public $password_hash;
    public $name;
    public $role;
    public $date_created;

    /**
     * Constructor: Dependency Injection for PDO connection
     * @param PDO $pdo_connection
     */
    public function __construct(PDO $pdo_connection) {
        $this->conn = $pdo_connection;
    }

    /**
     * Register a new user with hashed password
     * @return bool
     */
    public function registerUser() {
        $password_hash = password_hash($this->password_hash, PASSWORD_DEFAULT);

        $sql = "INSERT INTO " . $this->table . " (username, email, password_hash, name, role) 
            VALUES (:username, :email, :password_hash, :name, :role)";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':username' => $this->username,
                ':email' => $this->email ?? null,
                ':password_hash' => $password_hash,
                ':name' => $this->name,
                ':role' => $this->role ?? 'staff'
            ]);
            return true;
        } catch (PDOException $e) {
            error_log("User register error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Authenticate user login
     * @param string $username
     * @param string $password
     * @return array|false
     */
    public function loginUser($username, $password) {
        $sql = "SELECT * FROM " . $this->table . " WHERE username = :username LIMIT 1";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                return $user;
            }
            return false;
        } catch (PDOException $e) {
            error_log("User login error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if username already exists
     * @param string $username
     * @return bool
     */
    public function isUserExist($username) {
        $sql = "SELECT COUNT(*) as count FROM " . $this->table . " WHERE username = :username";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':username' => $username]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("User exist check error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Fetch single user by username
     * @param string $username
     * @return array|false
     */
    public function fetchUserByUsername($username) {
        $sql = "SELECT id, username, email, name, role, date_created FROM " . $this->table . " WHERE username = :username LIMIT 1";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':username' => $username]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("User fetch by username error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update user by ID. If $password is not provided, it will not update the password.
     * @param int $id
     * @param string $name
     * @param string $role
     * @param string|null $password
     * @return bool
     */
    public function updateUserById($id, $name, $role, $password = null, $email = null) {
        $fields = ['name' => $name, 'role' => $role];
        $sql_parts = "name = :name, role = :role";
        $params = [':id' => $id, ':name' => $name, ':role' => $role];

        if (!empty($password)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql_parts .= ", password_hash = :password_hash";
            $params[':password_hash'] = $password_hash;
        }
        if (!is_null($email)) {
            $sql_parts .= ", email = :email";
            $params[':email'] = $email;
        }

        $sql = "UPDATE " . $this->table . " SET {$sql_parts} WHERE id = :id";
        try {
            $stmt = $this->conn->prepare($sql);
            $result = $stmt->execute($params);
            if ($result) {
                error_log("DEBUG: updateUserById executed for id: " . $id . " | affectedRows: " . $stmt->rowCount());
            } else {
                error_log("ERROR: updateUserById failed - " . json_encode($stmt->errorInfo()));
            }
            return $result;
        } catch (PDOException $e) {
            error_log("User update error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Log a role change event for audit.
     * @param int $changed_by_user_id
     * @param int $changed_user_id
     * @param string $old_role
     * @param string $new_role
     * @return bool
     */
    public function logRoleChange($changed_by_user_id, $changed_user_id, $old_role, $new_role) {
        $sql = "INSERT INTO admin_audit_log (changed_by, changed_user, old_role, new_role, changed_at) VALUES (?, ?, ?, ?, NOW())";
        try {
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([$changed_by_user_id, $changed_user_id, $old_role, $new_role]);
        } catch (PDOException $e) {
            error_log('Audit log error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Count all users
     * @return int
     */
    public function countAllUsers() {
        $sql = "SELECT COUNT(id) as count FROM " . $this->table;

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['count'];
        } catch (PDOException $e) {
            error_log("User count error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Count users with 'admin' role
     * @return int
     */
    public function countAdmins() {
        $sql = "SELECT COUNT(id) as count FROM " . $this->table . " WHERE role = 'admin'";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['count'];
        } catch (PDOException $e) {
            error_log("User admin count error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Fetch single user by ID
     * @param int $uid
     * @return array|false
     */
    public function fetchUser($uid) {
        $sql = "SELECT id, username, email, name, role, date_created FROM " . $this->table . " WHERE id = :id";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $uid]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("User fetch error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all users
     * @return array
     */
    public function viewUsers() {
        $sql = "SELECT id, username, email, name, role, date_created FROM " . $this->table . " 
                ORDER BY role ASC, name ASC";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("User view error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all admin users' emails
     * @return array
     */
    public function getAdminEmails() {
        $sql = "SELECT email FROM " . $this->table . " WHERE role = 'admin' AND email IS NOT NULL";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $emails = [];
            foreach ($rows as $r) {
                if (!empty($r['email'])) $emails[] = $r['email'];
            }
            return $emails;
        } catch (PDOException $e) {
            error_log('Error fetching admin emails: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Delete user by ID
     * @param int $uid
     * @return bool
     */
    public function deleteUser($uid) {
        $sql = "DELETE FROM " . $this->table . " WHERE id = :id";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $uid]);
            return true;
        } catch (PDOException $e) {
            error_log("User delete error: " . $e->getMessage());
            return false;
        }
    }
}