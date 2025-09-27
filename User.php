<?php
require_once 'config.php';

class User {
    private $db;
    private $conn;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function register($full_name, $email, $password, $date_of_birth, $profile_picture) {
        // Server-side validation
        if (empty($full_name) || empty($email) || empty($password) || empty($date_of_birth)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }

        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters'];
        }

        // Check password complexity
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*])[A-Za-z\d!@#$%^&*]/', $password)) {
            return ['success' => false, 'message' => 'Password must contain A-Z, a-z, 0-9, and special characters'];
        }

        // Check if email already exists
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return ['success' => false, 'message' => 'Email already exists'];
        }

        // Validate date of birth
        $dob = DateTime::createFromFormat('Y-m-d', $date_of_birth);
        if (!$dob || $dob->format('Y-m-d') !== $date_of_birth) {
            return ['success' => false, 'message' => 'Invalid date of birth'];
        }

        // Check age (must be at least 13)
        $today = new DateTime();
        $age = $today->diff($dob)->y;
        if ($age < 13) {
            return ['success' => false, 'message' => 'You must be at least 13 years old'];
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        // Insert user
        $stmt = $this->conn->prepare("INSERT INTO users (full_name, email, password, date_of_birth, profile_picture) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $full_name, $email, $hashed_password, $date_of_birth, $profile_picture);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Registration successful! Please login.'];
        } else {
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }
    }

    public function login($email, $password) {
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password are required'];
        }

        $stmt = $this->conn->prepare("SELECT id, full_name, email, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                session_start();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                return ['success' => true, 'message' => 'Login successful'];
            }
        }
        
        return ['success' => false, 'message' => 'Invalid email or password'];
    }

    public function getUserProfile($user_id) {
        $stmt = $this->conn->prepare("SELECT full_name, email, date_of_birth, profile_picture FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            return $result->fetch_assoc();
        }
        return false;
    }

    public function updateProfile($user_id, $full_name, $date_of_birth, $profile_picture = null) {
        if ($profile_picture) {
            $stmt = $this->conn->prepare("UPDATE users SET full_name = ?, date_of_birth = ?, profile_picture = ? WHERE id = ?");
            $stmt->bind_param("sssi", $full_name, $date_of_birth, $profile_picture, $user_id);
        } else {
            $stmt = $this->conn->prepare("UPDATE users SET full_name = ?, date_of_birth = ? WHERE id = ?");
            $stmt->bind_param("ssi", $full_name, $date_of_birth, $user_id);
        }
        
        return $stmt->execute();
    }

    public function updateProfilePicture($user_id, $profile_picture) {
        $stmt = $this->conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
        $stmt->bind_param("si", $profile_picture, $user_id);
        return $stmt->execute();
    }

    public function changePassword($user_id, $current_password, $new_password) {
        // Get current password hash
        $stmt = $this->conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($current_password, $user['password'])) {
                $new_hashed = password_hash($new_password, PASSWORD_BCRYPT);
                
                $stmt = $this->conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $new_hashed, $user_id);
                
                return $stmt->execute();
            }
        }
        return false;
    }
}
?>