<?php
/**
 * Admin Invitations API
 * Handles creation and validation of admin invitation tokens
 */

session_start();
require_once '../config.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

// Get user and check if admin
$query = "SELECT * FROM users WHERE id = ? AND role = 'admin'";
$stmt = $connection->prepare($query);
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$admin_user = $result->fetch_assoc();

if (!$admin_user) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized - Admin access required']);
    exit;
}

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        // Generate new admin invitation
        case 'create_invitation':
            $email = $_POST['email'] ?? '';
            $full_name = $_POST['full_name'] ?? '';
            $notes = $_POST['notes'] ?? '';
            $expiry_days = intval($_POST['expiry_days'] ?? 7);

            if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Valid email required');
            }

            // Generate unique token
            $token = bin2hex(random_bytes(32));
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $expires_at = date('Y-m-d H:i:s', strtotime("+$expiry_days days"));

            // Insert invitation
            $query = "INSERT INTO admin_invitations 
                     (invitation_token, invited_by, email, full_name, expires_at, ip_address_created, notes, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
            
            $stmt = $connection->prepare($query);
            $stmt->bind_param('sisssss', $token, $_SESSION['user_id'], $email, $full_name, $expires_at, $ip_address, $notes);
            $stmt->execute();

            // Generate invitation link
            $base_url = $_POST['base_url'] ?? 'http://localhost/ALL_PROJECTS/WIFI-BRUCE-FROCE';
            $invitation_link = $base_url . '/admin-register.html?token=' . $token;

            echo json_encode([
                'status' => 'success',
                'message' => 'Invitation created successfully',
                'token' => $token,
                'invitation_link' => $invitation_link,
                'expires_at' => $expires_at,
                'email' => $email
            ]);
            break;

        // Get all invitations for current admin
        case 'get_invitations':
            $query = "SELECT 
                        id, email, full_name, status, created_at, expires_at, 
                        accepted_at, accepted_by, notes
                     FROM admin_invitations 
                     WHERE invited_by = ?
                     ORDER BY created_at DESC";
            
            $stmt = $connection->prepare($query);
            $stmt->bind_param('i', $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $invitations = $result->fetch_all(MYSQLI_ASSOC);

            echo json_encode([
                'status' => 'success',
                'invitations' => $invitations,
                'count' => count($invitations)
            ]);
            break;

        // Get invitation details (for verification)
        case 'verify_token':
            $token = $_GET['token'] ?? '';

            if (!$token) {
                throw new Exception('Token required');
            }

            $query = "SELECT * FROM admin_invitations WHERE invitation_token = ?";
            $stmt = $connection->prepare($query);
            $stmt->bind_param('s', $token);
            $stmt->execute();
            $result = $stmt->get_result();
            $invitation = $result->fetch_assoc();

            if (!$invitation) {
                throw new Exception('Invalid invitation token');
            }

            // Check if expired
            if (strtotime($invitation['expires_at']) < time()) {
                throw new Exception('Invitation has expired');
            }

            // Check if already accepted
            if ($invitation['status'] === 'accepted') {
                throw new Exception('Invitation already used');
            }

            if ($invitation['status'] === 'revoked') {
                throw new Exception('Invitation has been revoked');
            }

            echo json_encode([
                'status' => 'success',
                'valid' => true,
                'email' => $invitation['email'],
                'full_name' => $invitation['full_name']
            ]);
            break;

        // Register new admin with valid token
        case 'register_with_token':
            $token = $_POST['token'] ?? '';
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            // Validate token first
            $query = "SELECT * FROM admin_invitations WHERE invitation_token = ?";
            $stmt = $connection->prepare($query);
            $stmt->bind_param('s', $token);
            $stmt->execute();
            $result = $stmt->get_result();
            $invitation = $result->fetch_assoc();

            if (!$invitation) {
                throw new Exception('Invalid invitation token');
            }

            if (strtotime($invitation['expires_at']) < time()) {
                throw new Exception('Invitation has expired');
            }

            if ($invitation['status'] !== 'pending') {
                throw new Exception('Invitation is not valid for registration');
            }

            // Validate inputs
            if (strlen($username) < 3 || strlen($username) > 50) {
                throw new Exception('Username must be 3-50 characters');
            }

            if (strlen($password) < 8) {
                throw new Exception('Password must be at least 8 characters');
            }

            if ($password !== $confirm_password) {
                throw new Exception('Passwords do not match');
            }

            // Check if username exists
            $query = "SELECT id FROM users WHERE username = ?";
            $stmt = $connection->prepare($query);
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                throw new Exception('Username already exists');
            }

            // Hash password
            $password_hash = password_hash($password, PASSWORD_BCRYPT);

            // Create admin user
            $query = "INSERT INTO users (username, email, password_hash, role, created_at)
                     VALUES (?, ?, ?, 'admin', NOW())";
            
            $stmt = $connection->prepare($query);
            $stmt->bind_param('sss', $username, $invitation['email'], $password_hash);
            $stmt->execute();
            $new_user_id = $connection->insert_id;

            // Mark invitation as accepted
            $query = "UPDATE admin_invitations 
                     SET status = 'accepted', accepted_at = NOW(), accepted_by = ?, ip_address_used = ?
                     WHERE invitation_token = ?";
            
            $stmt = $connection->prepare($query);
            $stmt->bind_param('sss', $username, $_SERVER['REMOTE_ADDR'], $token);
            $stmt->execute();

            // Log this action
            $action_log = 'admin_registration_via_invitation';
            $details = json_encode(['invited_by' => $invitation['invited_by'], 'email' => $invitation['email']]);
            $query = "INSERT INTO audit_logs (user_id, action, resource_type, resource_id, ip_address, status, details)
                     VALUES (?, ?, 'user', ?, ?, 'success', ?)";
            
            $stmt = $connection->prepare($query);
            $stmt->bind_param('issss', $new_user_id, $action_log, $new_user_id, $_SERVER['REMOTE_ADDR'], $details);
            $stmt->execute();

            echo json_encode([
                'status' => 'success',
                'message' => 'Admin account created successfully',
                'user_id' => $new_user_id,
                'username' => $username
            ]);
            break;

        // Revoke an invitation
        case 'revoke_invitation':
            $invitation_id = intval($_POST['invitation_id'] ?? 0);

            if (!$invitation_id) {
                throw new Exception('Invitation ID required');
            }

            // Verify ownership
            $query = "SELECT id FROM admin_invitations WHERE id = ? AND invited_by = ?";
            $stmt = $connection->prepare($query);
            $stmt->bind_param('ii', $invitation_id, $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                throw new Exception('Invitation not found or unauthorized');
            }

            // Revoke
            $query = "UPDATE admin_invitations SET status = 'revoked' WHERE id = ?";
            $stmt = $connection->prepare($query);
            $stmt->bind_param('i', $invitation_id);
            $stmt->execute();

            echo json_encode([
                'status' => 'success',
                'message' => 'Invitation revoked'
            ]);
            break;

        default:
            throw new Exception('Invalid action');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}

$connection->close();
?>
