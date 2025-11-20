<?php
require_once 'dbh_inc.php';

class User extends Database {
    
    // Login user
    public function login($email, $password) {
        $sql = "SELECT u.*, r.role_name 
                FROM users u 
                JOIN roles r ON u.role_id = r.role_id 
                WHERE u.email = :email AND u.status = 'active'";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Update last login
            $updateSql = "UPDATE users SET last_login = NOW() WHERE user_id = :user_id";
            $updateStmt = $this->conn->prepare($updateSql);
            $updateStmt->execute(['user_id' => $user['user_id']]);

            // Set session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['role'] = $user['role_name'];

            return true;
        }
        return false;
    }

    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    // Check if user is admin
    public function isAdmin() {
        return isset($_SESSION['role']) && 
               ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'librarian');
    }

    // Logout
    public function logout() {
        session_destroy();
        return true;
    }

    // Get all users
    public function getAllUsers($role = null, $status = null, $search = null) {
        $sql = "SELECT u.*, r.role_name 
                FROM users u
                JOIN roles r ON u.role_id = r.role_id
                WHERE 1=1";
        $params = [];

        if ($role) {
            $sql .= " AND r.role_name = :role";
            $params['role'] = $role;
        }

        if ($status) {
            $sql .= " AND u.status = :status";
            $params['status'] = $status;
        }

        if ($search) {
            $sql .= " AND (u.first_name LIKE :search OR u.last_name LIKE :search 
                      OR u.email LIKE :search OR u.student_id LIKE :search)";
            $params['search'] = "%$search%";
        }

        $sql .= " ORDER BY u.created_at DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Get user by ID
    public function getUserById($user_id) {
        $sql = "SELECT u.*, r.role_name 
                FROM users u
                JOIN roles r ON u.role_id = r.role_id
                WHERE u.user_id = :user_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['user_id' => $user_id]);
        return $stmt->fetch();
    }

    // Create user
    public function createUser($data) {
        $sql = "INSERT INTO users (email, password_hash, first_name, last_name, middle_name,
                student_id, contact_number, address, department, year_level, course, role_id, status)
                VALUES (:email, :password_hash, :first_name, :last_name, :middle_name,
                :student_id, :contact_number, :address, :department, :year_level, :course, :role_id, :status)";
        
        $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'email' => $data['email'],
            'password_hash' => $password_hash,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'student_id' => $data['student_id'] ?? null,
            'contact_number' => $data['contact_number'] ?? null,
            'address' => $data['address'] ?? null,
            'department' => $data['department'] ?? null,
            'year_level' => $data['year_level'] ?? null,
            'course' => $data['course'] ?? null,
            'role_id' => $data['role_id'],
            'status' => $data['status'] ?? 'active'
        ]);
    }

    // Update user
    public function updateUser($user_id, $data) {
        $sql = "UPDATE users SET 
                first_name = :first_name,
                last_name = :last_name,
                middle_name = :middle_name,
                contact_number = :contact_number,
                address = :address,
                department = :department,
                year_level = :year_level,
                course = :course,
                status = :status,
                role_id = :role_id
                WHERE user_id = :user_id";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'contact_number' => $data['contact_number'] ?? null,
            'address' => $data['address'] ?? null,
            'department' => $data['department'] ?? null,
            'year_level' => $data['year_level'] ?? null,
            'course' => $data['course'] ?? null,
            'status' => $data['status'],
            'role_id' => $data['role_id'],
            'user_id' => $user_id
        ]);
    }

    // Delete (deactivate) user
    public function deleteUser($user_id) {
        $sql = "UPDATE users SET status = 'inactive' WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute(['user_id' => $user_id]);
    }

    // Get all roles
    public function getAllRoles() {
        $sql = "SELECT * FROM roles ORDER BY role_name";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }
}
?>