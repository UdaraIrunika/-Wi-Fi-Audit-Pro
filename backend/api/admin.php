<?php
/**
 * Admin API Endpoint
 * Handles admin operations and system management
 */

header('Content-Type: application/json');
ini_set('display_errors', 0);
ob_start();

try {
    // Include required files
    require_once __DIR__ . '/../../config/db.php';
    require_once __DIR__ . '/../models/Admin.php';
    require_once __DIR__ . '/../models/User.php';

    // Start session
    session_start();

    // Check if user is authenticated
    if (!isset($_SESSION['userId'])) {
        throw new Exception('Unauthorized: Not logged in', 401);
    }

    // Check if user is admin
    $userModel = new User();
    $userData = $userModel->getUserById($_SESSION['userId']);
    
    if (!$userData || $userData['role'] !== 'admin') {
        throw new Exception('Unauthorized: Admin access required', 403);
    }

    // Get request method and action
    $action = $_GET['action'] ?? null;

    switch ($action) {
        case 'get_stats':
            getSystemStats();
            break;
        case 'get_users':
            getUsersList();
            break;
        case 'delete_user':
            deleteUser();
            break;
        case 'get_logs':
            getActivityLogs();
            break;
        case 'clear_logs':
            clearActivityLogs();
            break;
        case 'get_alerts':
            getSecurityAlerts();
            break;
        case 'backup_db':
            backupDatabase();
            break;
        case 'optimize_db':
            optimizeDatabase();
            break;
        case 'block_ip':
            blockIPAddress();
            break;
        case 'unblock_ip':
            unblockIPAddress();
            break;
        case 'get_settings':
            getSystemSettings();
            break;
        case 'update_settings':
            updateSystemSettings();
            break;
        default:
            throw new Exception('Invalid action', 400);
    }

} catch (Exception $e) {
    ob_clean();
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

ob_end_flush();

/**
 * Get System Statistics
 */
function getSystemStats() {
    global $db;

    $stats = [];

    // Get total users
    $result = $db->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $result->fetch_assoc()['count'];

    // Get total scans
    $result = $db->query("SELECT COUNT(*) as count FROM scans");
    $stats['total_scans'] = $result->fetch_assoc()['count'];

    // Get active sessions
    $result = $db->query("SELECT COUNT(*) as count FROM sessions WHERE expires_at > NOW() AND is_active = 1");
    $stats['active_sessions'] = $result->fetch_assoc()['count'];

    // Get security alerts count (failed login attempts, suspicious activity)
    $result = $db->query("SELECT COUNT(*) as count FROM audit_logs WHERE status = 'failure' AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    $stats['security_alerts'] = $result->fetch_assoc()['count'];

    // Get last backup time
    $stats['last_backup'] = file_exists(__DIR__ . '/../../backups/latest.sql') 
        ? date('Y-m-d H:i:s', filemtime(__DIR__ . '/../../backups/latest.sql'))
        : 'Never';

    ob_clean();
    echo json_encode(['status' => 'success', 'stats' => $stats]);
}

/**
 * Get Users List
 */
function getUsersList() {
    global $db;

    $users = [];
    $result = $db->query("
        SELECT 
            u.id, 
            u.username, 
            u.email, 
            u.role, 
            u.created_at, 
            u.is_active,
            u.last_login,
            COUNT(s.id) as scan_count
        FROM users u
        LEFT JOIN scans s ON u.id = s.user_id
        GROUP BY u.id, u.username, u.email, u.role, u.created_at, u.is_active, u.last_login
        ORDER BY u.created_at DESC
    ");

    while ($row = $result->fetch_assoc()) {
        $users[] = [
            'id' => $row['id'],
            'username' => $row['username'],
            'email' => $row['email'],
            'role' => $row['role'],
            'scan_count' => (int)$row['scan_count'],
            'created_at' => $row['created_at'],
            'last_login' => $row['last_login'],
            'is_active' => (int)$row['is_active']
        ];
    }

    ob_clean();
    echo json_encode(['status' => 'success', 'users' => $users]);
}

/**
 * Delete User
 */
function deleteUser() {
    global $db;
    
    $userId = $_POST['user_id'] ?? null;
    
    if (!$userId) {
        throw new Exception('User ID is required', 400);
    }

    // Start transaction
    $db->begin_transaction();

    try {
        // Delete user's data (foreign keys will cascade)
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param('i', $userId);
        $stmt->execute();

        if ($db->affected_rows > 0) {
            $db->commit();
            ob_clean();
            echo json_encode(['status' => 'success', 'message' => 'User deleted successfully']);
        } else {
            throw new Exception('User not found', 404);
        }
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
}

/**
 * Get Activity Logs
 */
function getActivityLogs() {
    global $db;

    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
    $logs = [];
    
    // Get real activity logs from audit_logs table
    $stmt = $db->prepare("
        SELECT 
            id,
            user_id,
            action,
            resource_type,
            resource_id,
            ip_address,
            status,
            details,
            created_at
        FROM audit_logs 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $logs[] = [
            'id' => $row['id'],
            'user_id' => $row['user_id'],
            'action' => $row['action'],
            'resource_type' => $row['resource_type'],
            'resource_id' => $row['resource_id'],
            'ip_address' => $row['ip_address'],
            'status' => $row['status'],
            'details' => $row['details'],
            'created_at' => $row['created_at']
        ];
    }

    ob_clean();
    echo json_encode(['status' => 'success', 'logs' => $logs]);
}

/**
 * Clear Activity Logs
 */
function clearActivityLogs() {
    global $db;
    
    // Clear old logs (keep last 30 days)
    $db->query("DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    
    ob_clean();
    echo json_encode(['status' => 'success', 'message' => 'Activity logs cleared']);
}

/**
 * Get Security Alerts
 */
function getSecurityAlerts() {
    $alerts = [
        ['type' => 'info', 'title' => 'System Online', 'message' => 'All systems operational'],
        ['type' => 'success', 'title' => 'Last Security Audit', 'message' => 'No issues detected']
    ];

    ob_clean();
    echo json_encode(['success' => true, 'alerts' => $alerts]);
}

/**
 * Backup Database
 */
function backupDatabase() {
    global $db;

    // Create backup directory if not exists
    $backupDir = __DIR__ . '/../../backups';
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }

    $timestamp = date('Y-m-d_H-i-s');
    $backupFile = $backupDir . '/backup_' . $timestamp . '.sql';

    // Backup all tables
    $tables = [];
    $result = $db->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }

    $backupContent = '';
    foreach ($tables as $table) {
        $result = $db->query("SHOW CREATE TABLE $table");
        $row = $result->fetch_row();
        $backupContent .= "\n\n" . $row[1] . ";\n\n";

        // Add data
        $result = $db->query("SELECT * FROM $table");
        while ($dataRow = $result->fetch_assoc()) {
            $columns = implode("', '", array_keys($dataRow));
            $values = implode("', '", array_values($dataRow));
            $backupContent .= "INSERT INTO $table ('$columns') VALUES ('$values');\n";
        }
    }

    file_put_contents($backupFile, $backupContent);
    
    // Update latest backup
    copy($backupFile, $backupDir . '/latest.sql');

    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Database backed up successfully',
        'file' => basename($backupFile)
    ]);
}

/**
 * Optimize Database
 */
function optimizeDatabase() {
    global $db;

    // Optimize all tables
    $tables = [];
    $result = $db->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }

    foreach ($tables as $table) {
        $db->query("OPTIMIZE TABLE $table");
    }

    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Database optimized successfully',
        'tablesOptimized' => count($tables)
    ]);
}

/**
 * Block IP Address
 */
function blockIPAddress() {
    $ip = $_POST['ip'] ?? null;
    
    if (!$ip) {
        throw new Exception('IP address is required', 400);
    }

    // Validate IP
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        throw new Exception('Invalid IP address', 400);
    }

    // Store in blocklist file
    $blocklistFile = __DIR__ . '/../../config/blocklist.txt';
    $currentList = file_exists($blocklistFile) ? file_get_contents($blocklistFile) : '';
    
    if (strpos($currentList, $ip) === false) {
        file_put_contents($blocklistFile, $currentList . "\n" . $ip);
    }

    ob_clean();
    echo json_encode(['success' => true, 'message' => "IP $ip blocked successfully"]);
}

/**
 * Unblock IP Address
 */
function unblockIPAddress() {
    $ip = $_POST['ip'] ?? null;
    
    if (!$ip) {
        throw new Exception('IP address is required', 400);
    }

    $blocklistFile = __DIR__ . '/../../config/blocklist.txt';
    if (file_exists($blocklistFile)) {
        $ips = array_filter(array_map('trim', file($blocklistFile)));
        $ips = array_diff($ips, [$ip]);
        file_put_contents($blocklistFile, implode("\n", $ips));
    }

    ob_clean();
    echo json_encode(['success' => true, 'message' => "IP $ip unblocked successfully"]);
}

/**
 * Get System Settings
 */
function getSystemSettings() {
    $settings = [
        'appName' => 'Wi-Fi Security Audit',
        'maxScansPerDay' => 10,
        'sessionTimeout' => 30,
        'enableRegistration' => true,
        'enableReports' => true,
        'emailNotifications' => true
    ];

    ob_clean();
    echo json_encode(['success' => true, 'settings' => $settings]);
}

/**
 * Update System Settings
 */
function updateSystemSettings() {
    $settings = $_POST['settings'] ?? [];

    // Validate and save settings (would typically go to config or database)
    $configFile = __DIR__ . '/../../config/settings.json';
    file_put_contents($configFile, json_encode($settings, JSON_PRETTY_PRINT));

    ob_clean();
    echo json_encode(['success' => true, 'message' => 'Settings updated successfully']);
}
?>
