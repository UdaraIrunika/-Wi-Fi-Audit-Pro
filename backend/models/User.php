<?php
/**
 * ============================================================
 * User Model
 * Handles user authentication and management
 * ============================================================
 */

class User {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Register new user
     * Creates new user account with hashed password
     * 
     * @param string $username Username
     * @param string $email Email address
     * @param string $password Plain text password
     * @param string $role User role (admin, auditor, viewer)
     * @return array Result with status and message
     */
    public function register($username, $email, $password, $role = 'viewer') {
        // Validate inputs
        if (!isValidEmail($email)) {
            return ['status' => 'error', 'message' => 'Invalid email address'];
        }
        
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            return ['status' => 'error', 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
        }
        
        if (strlen($username) < 3 || strlen($username) > 50) {
            return ['status' => 'error', 'message' => 'Username must be 3-50 characters'];
        }
        
        // Check if username exists
        $checkStmt = $this->db->prepare("SELECT id FROM users WHERE username = ?");
        $checkStmt->bind_param("s", $username);
        $checkStmt->execute();
        if ($checkStmt->get_result()->num_rows > 0) {
            $checkStmt->close();
            return ['status' => 'error', 'message' => 'Username already exists'];
        }
        $checkStmt->close();
        
        // Check if email exists
        $checkStmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        if ($checkStmt->get_result()->num_rows > 0) {
            $checkStmt->close();
            return ['status' => 'error', 'message' => 'Email already exists'];
        }
        $checkStmt->close();
        
        // Hash password and create user
        $passwordHash = hashPassword($password);
        
        $stmt = $this->db->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
        if (!$stmt) {
            return ['status' => 'error', 'message' => 'Database error: ' . $this->db->error];
        }
        
        $stmt->bind_param("ssss", $username, $email, $passwordHash, $role);
        
        if ($stmt->execute()) {
            $stmt->close();
            logToFile('INFO', "User registered: $username");
            return ['status' => 'success', 'message' => 'User registered successfully', 'user_id' => $this->db->insert_id];
        } else {
            $error = $this->db->error;
            $stmt->close();
            logToFile('ERROR', "User registration failed: $error");
            return ['status' => 'error', 'message' => 'Registration failed'];
        }
    }
    
    /**
     * Authenticate user
     * Verifies username and password
     * 
     * @param string $username Username or email
     * @param string $password Plain text password
     * @return array Result with user data or error
     */
    public function authenticate($username, $password) {
        // Check rate limiting for login attempts
        $ip = getClientIP();
        
        $stmt = $this->db->prepare("
            SELECT id, username, email, password_hash, role, is_active, two_fa_enabled
            FROM users 
            WHERE (username = ? OR email = ?)
        ");
        
        if (!$stmt) {
            logToFile('ERROR', "Database error: " . $this->db->error);
            return ['status' => 'error', 'message' => 'Authentication failed'];
        }
        
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            logToFile('WARNING', "Login attempt with non-existent user: $username from $ip");
            return ['status' => 'error', 'message' => 'Invalid credentials'];
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Check if account is active
        if (!$user['is_active']) {
            logToFile('WARNING', "Login attempt on inactive account: {$user['username']}");
            return ['status' => 'error', 'message' => 'Account is disabled'];
        }
        
        // Verify password
        if (!verifyPassword($password, $user['password_hash'])) {
            logToFile('WARNING', "Failed login attempt: {$user['username']} from $ip");
            return ['status' => 'error', 'message' => 'Invalid credentials'];
        }
        
        // Check if password needs rehashing
        if (passwordNeedsRehash($user['password_hash'])) {
            $newHash = hashPassword($password);
            $updateStmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $updateStmt->bind_param("si", $newHash, $user['id']);
            $updateStmt->execute();
            $updateStmt->close();
        }
        
        // Update last login
        $now = date('Y-m-d H:i:s');
        $updateStmt = $this->db->prepare("UPDATE users SET last_login = ? WHERE id = ?");
        $updateStmt->bind_param("si", $now, $user['id']);
        $updateStmt->execute();
        $updateStmt->close();
        
        logToFile('INFO', "Successful login: {$user['username']} from $ip");
        
        // Remove sensitive data
        unset($user['password_hash']);
        
        return [
            'status' => 'success',
            'message' => 'Login successful',
            'user' => $user
        ];
    }
    
    /**
     * Get user by ID
     * 
     * @param int $userId User ID
     * @return array|null User data or null if not found
     */
    public function getUserById($userId) {
        $stmt = $this->db->prepare("
            SELECT id, username, email, role, created_at, last_login, is_active, two_fa_enabled
            FROM users 
            WHERE id = ?
        ");
        
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        
        return $result->num_rows > 0 ? $result->fetch_assoc() : null;
    }
    
    /**
     * Update user profile
     * 
     * @param int $userId User ID
     * @param array $data Fields to update
     * @return array Result
     */
    public function updateProfile($userId, $data) {
        $allowedFields = ['email'];
        $updates = [];
        $params = [];
        $types = '';
        
        foreach ($data as $field => $value) {
            if (in_array($field, $allowedFields)) {
                if ($field === 'email' && !isValidEmail($value)) {
                    return ['status' => 'error', 'message' => 'Invalid email'];
                }
                $updates[] = "$field = ?";
                $params[] = $value;
                $types .= 's';
            }
        }
        
        if (empty($updates)) {
            return ['status' => 'error', 'message' => 'No valid fields to update'];
        }
        
        $params[] = $userId;
        $types .= 'i';
        
        $query = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
        $stmt = $this->db->prepare($query);
        
        if (!$stmt) {
            return ['status' => 'error', 'message' => 'Database error'];
        }
        
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            $stmt->close();
            logToFile('INFO', "User profile updated: $userId");
            return ['status' => 'success', 'message' => 'Profile updated successfully'];
        } else {
            $stmt->close();
            return ['status' => 'error', 'message' => 'Update failed'];
        }
    }
    
    /**
     * Change password
     * 
     * @param int $userId User ID
     * @param string $oldPassword Current password
     * @param string $newPassword New password
     * @return array Result
     */
    public function changePassword($userId, $oldPassword, $newPassword) {
        // Validate new password
        if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
            return ['status' => 'error', 'message' => 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
        }
        
        // Get current password hash
        $stmt = $this->db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            return ['status' => 'error', 'message' => 'User not found'];
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Verify old password
        if (!verifyPassword($oldPassword, $user['password_hash'])) {
            logToFile('WARNING', "Password change failed - invalid current password for user: $userId");
            return ['status' => 'error', 'message' => 'Current password is incorrect'];
        }
        
        // Hash new password and update
        $newHash = hashPassword($newPassword);
        
        $updateStmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $updateStmt->bind_param("si", $newHash, $userId);
        
        if ($updateStmt->execute()) {
            $updateStmt->close();
            logToFile('INFO', "Password changed for user: $userId");
            return ['status' => 'success', 'message' => 'Password changed successfully'];
        } else {
            $updateStmt->close();
            return ['status' => 'error', 'message' => 'Password change failed'];
        }
    }
}
