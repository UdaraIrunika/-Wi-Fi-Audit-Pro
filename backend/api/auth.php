<?php
/**
 * ============================================================
 * Authentication API Endpoint
 * Handles user login, registration, and session management
 * ============================================================
 */

// Prevent any output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ob_start();

// Import configuration and utilities
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../models/User.php';

// Set headers
header('Content-Type: application/json; charset=utf-8');

// Start secure session
session_start();

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'login';

$response = ['status' => 'error', 'message' => 'Invalid request'];

try {
    $user = new User($db);
    
    switch ($method) {
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                $input = $_POST;
            }
            
            switch ($action) {
                /**
                 * Login endpoint
                 * Authenticates user with username and password
                 */
                case 'login':
                    $username = sanitizeInput($input['username'] ?? '');
                    $password = $input['password'] ?? '';
                    
                    if (empty($username) || empty($password)) {
                        $response = ['status' => 'error', 'message' => 'Username and password required'];
                        break;
                    }
                    
                    $result = $user->authenticate($username, $password);
                    
                    if ($result['status'] === 'success') {
                        // Create session
                        $_SESSION['user_id'] = $result['user']['id'];
                        $_SESSION['username'] = $result['user']['username'];
                        $_SESSION['role'] = $result['user']['role'];
                        $_SESSION['csrf_token'] = generateCSRFToken();
                        
                        // Create database session
                        $sessionId = bin2hex(random_bytes(32));
                        $ip = getClientIP();
                        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                        $expiresAt = date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);
                        
                        $sessionStmt = $db->prepare("
                            INSERT INTO sessions (id, user_id, ip_address, user_agent, expires_at)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $sessionStmt->bind_param(
                            "sisss",
                            $sessionId,
                            $result['user']['id'],
                            $ip,
                            $userAgent,
                            $expiresAt
                        );
                        $sessionStmt->execute();
                        $sessionStmt->close();
                        
                        logAuditAction($db, $result['user']['id'], 'login', null, null, 'success');
                        
                        $response = [
                            'status' => 'success',
                            'message' => 'Login successful',
                            'user' => $result['user'],
                            'session_id' => $sessionId
                        ];
                    } else {
                        $ip = getClientIP();
                        logAuditAction($db, null, 'login_failed', null, null, 'failure', [
                            'username' => $username,
                            'reason' => $result['message']
                        ]);
                        $response = $result;
                    }
                    break;
                
                /**
                 * Register endpoint
                 * Creates new user account
                 */
                case 'register':
                    $username = sanitizeInput($input['username'] ?? '');
                    $email = sanitizeInput($input['email'] ?? '');
                    $password = $input['password'] ?? '';
                    $passwordConfirm = $input['password_confirm'] ?? '';
                    
                    if (empty($username) || empty($email) || empty($password)) {
                        $response = ['status' => 'error', 'message' => 'All fields required'];
                        break;
                    }
                    
                    if ($password !== $passwordConfirm) {
                        $response = ['status' => 'error', 'message' => 'Passwords do not match'];
                        break;
                    }
                    
                    $result = $user->register($username, $email, $password);
                    $response = $result;
                    
                    if ($result['status'] === 'success') {
                        logAuditAction($db, $result['user_id'], 'user_registered', 'user', $result['user_id'], 'success');
                    }
                    break;
                
                /**
                 * Logout endpoint
                 * Ends user session
                 */
                case 'logout':
                    if (isset($_SESSION['user_id'])) {
                        $userId = $_SESSION['user_id'];
                        logAuditAction($db, $userId, 'logout', null, null, 'success');
                        
                        // Clear sessions
                        $sessionStmt = $db->prepare("UPDATE sessions SET is_active = FALSE WHERE user_id = ?");
                        $sessionStmt->bind_param("i", $userId);
                        $sessionStmt->execute();
                        $sessionStmt->close();
                    }
                    
                    $_SESSION = [];
                    session_destroy();
                    
                    $response = ['status' => 'success', 'message' => 'Logged out successfully'];
                    break;
                
                /**
                 * Change password endpoint
                 * Updates user password
                 */
                case 'change_password':
                    if (!isset($_SESSION['user_id'])) {
                        $response = ['status' => 'error', 'message' => 'Not authenticated'];
                        break;
                    }
                    
                    if (!verifyCSRFToken($input['csrf_token'] ?? '')) {
                        $response = ['status' => 'error', 'message' => 'CSRF token invalid'];
                        break;
                    }
                    
                    $oldPassword = $input['old_password'] ?? '';
                    $newPassword = $input['new_password'] ?? '';
                    
                    if (empty($oldPassword) || empty($newPassword)) {
                        $response = ['status' => 'error', 'message' => 'Passwords required'];
                        break;
                    }
                    
                    $result = $user->changePassword($_SESSION['user_id'], $oldPassword, $newPassword);
                    $response = $result;
                    break;
                
                default:
                    $response = ['status' => 'error', 'message' => 'Invalid action'];
            }
            break;
        
        case 'GET':
            switch ($action) {
                /**
                 * Get current user endpoint
                 * Returns authenticated user info
                 */
                case 'current_user':
                    if (!isset($_SESSION['user_id'])) {
                        $response = ['status' => 'error', 'message' => 'Not authenticated'];
                        break;
                    }
                    
                    $currentUser = $user->getUserById($_SESSION['user_id']);
                    
                    if ($currentUser) {
                        $response = [
                            'status' => 'success',
                            'user' => $currentUser
                        ];
                    } else {
                        $response = ['status' => 'error', 'message' => 'User not found'];
                    }
                    break;
                
                /**
                 * Check authentication endpoint
                 * Verifies if user is logged in
                 */
                case 'check_auth':
                    $isAuthenticated = isset($_SESSION['user_id']);
                    
                    $response = [
                        'status' => 'success',
                        'authenticated' => $isAuthenticated,
                        'user' => $isAuthenticated ? $user->getUserById($_SESSION['user_id']) : null
                    ];
                    break;
                
                /**
                 * Get CSRF token endpoint
                 * Provides CSRF token for client
                 */
                case 'csrf_token':
                    $response = [
                        'status' => 'success',
                        'csrf_token' => generateCSRFToken()
                    ];
                    break;
                
                default:
                    $response = ['status' => 'error', 'message' => 'Invalid action'];
            }
            break;
        
        default:
            $response = ['status' => 'error', 'message' => 'Invalid request method'];
    }
    
} catch (Exception $e) {
    logToFile('ERROR', "Auth API Error: " . $e->getMessage());
    $response = [
        'status' => 'error',
        'message' => APP_DEBUG ? $e->getMessage() : 'An error occurred',
        'debug' => APP_DEBUG ? $e->getTraceAsString() : null
    ];
}

// Clean output buffer and send JSON
ob_clean();
echo json_encode($response, JSON_PRETTY_PRINT);
ob_end_flush();
