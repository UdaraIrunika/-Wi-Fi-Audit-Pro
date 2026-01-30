<?php
/**
 * Admin Model
 * Handles admin-specific database operations
 */

class Admin {
    private $connection;

    public function __construct() {
        global $connection;
        $this->connection = $connection;
    }

    /**
     * Get all users with statistics
     */
    public function getAllUsers() {
        $query = "
            SELECT 
                u.id,
                u.username,
                u.email,
                u.role,
                u.created_at,
                COUNT(s.id) as scanCount
            FROM users u
            LEFT JOIN scans s ON u.id = s.userId
            GROUP BY u.id
            ORDER BY u.created_at DESC
        ";

        $result = $this->connection->query($query);
        $users = [];

        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }

        return $users;
    }

    /**
     * Get user by ID
     */
    public function getUserById($userId) {
        $query = "
            SELECT 
                u.*,
                COUNT(s.id) as scanCount
            FROM users u
            LEFT JOIN scans s ON u.id = s.userId
            WHERE u.id = ?
            GROUP BY u.id
        ";

        $stmt = $this->connection->prepare($query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->connection->error);
        }

        $stmt->bind_param("i", $userId);
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }

        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    /**
     * Delete user and associated data
     */
    public function deleteUser($userId) {
        try {
            $this->connection->begin_transaction();

            // Delete scans first
            $deleteScans = "DELETE FROM scans WHERE userId = ?";
            $stmt = $this->connection->prepare($deleteScans);
            $stmt->bind_param("i", $userId);
            $stmt->execute();

            // Delete user
            $deleteUser = "DELETE FROM users WHERE id = ?";
            $stmt = $this->connection->prepare($deleteUser);
            $stmt->bind_param("i", $userId);
            $stmt->execute();

            $this->connection->commit();
            return true;
        } catch (Exception $e) {
            $this->connection->rollback();
            throw new Exception("Failed to delete user: " . $e->getMessage());
        }
    }

    /**
     * Get system statistics
     */
    public function getSystemStats() {
        $stats = [];

        // Total users
        $result = $this->connection->query("SELECT COUNT(*) as count FROM users");
        $stats['totalUsers'] = $result->fetch_assoc()['count'];

        // Total scans
        $result = $this->connection->query("SELECT COUNT(*) as count FROM scans");
        $stats['totalScans'] = $result->fetch_assoc()['count'];

        // Active sessions
        $result = $this->connection->query("SELECT COUNT(DISTINCT userId) as count FROM scans WHERE status = 'in_progress'");
        $stats['activeSessions'] = $result->fetch_assoc()['count'];

        // Total networks found
        $result = $this->connection->query("SELECT COUNT(*) as count FROM wifi_networks");
        $stats['totalNetworks'] = $result->fetch_assoc()['count'];

        // Critical issues
        $result = $this->connection->query("SELECT COUNT(*) as count FROM scans WHERE criticalCount > 0");
        $stats['criticalIssues'] = $result->fetch_assoc()['count'];

        return $stats;
    }

    /**
     * Get recent activity logs
     */
    public function getActivityLogs($limit = 100) {
        $query = "
            SELECT 
                'scan_complete' as type,
                u.username,
                s.created_at as timestamp,
                CONCAT('Completed scan: ', s.networkCount, ' networks found') as message
            FROM scans s
            JOIN users u ON s.userId = u.id
            ORDER BY s.created_at DESC
            LIMIT ?
        ";

        $stmt = $this->connection->prepare($query);
        $stmt->bind_param("i", $limit);
        $stmt->execute();

        $result = $stmt->get_result();
        $logs = [];

        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }

        return $logs;
    }

    /**
     * Get security alerts
     */
    public function getSecurityAlerts() {
        $alerts = [];

        // Check for failed login attempts
        $result = $this->connection->query("
            SELECT COUNT(*) as count 
            FROM users 
            WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $newUsers = $result->fetch_assoc()['count'];

        if ($newUsers > 5) {
            $alerts[] = [
                'type' => 'warning',
                'title' => 'High Registration Rate',
                'message' => "$newUsers new users registered in the last hour",
                'severity' => 'medium'
            ];
        }

        // Check for inactive databases
        $result = $this->connection->query("SELECT 1");
        if ($result) {
            $alerts[] = [
                'type' => 'success',
                'title' => 'Database Connection',
                'message' => 'Database connection is healthy',
                'severity' => 'low'
            ];
        }

        return $alerts;
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats() {
        return [
            'stats' => $this->getSystemStats(),
            'recentActivity' => $this->getActivityLogs(10),
            'alerts' => $this->getSecurityAlerts()
        ];
    }

    /**
     * Export users to CSV
     */
    public function exportUsersCSV() {
        $users = $this->getAllUsers();
        $csv = "Username,Email,Role,Scan Count,Joined Date\n";

        foreach ($users as $user) {
            $csv .= sprintf(
                "%s,%s,%s,%d,%s\n",
                $user['username'],
                $user['email'],
                $user['role'],
                $user['scanCount'],
                $user['created_at']
            );
        }

        return $csv;
    }

    /**
     * Check if user is admin
     */
    public function isAdmin($userId) {
        $query = "SELECT role FROM users WHERE id = ?";
        $stmt = $this->connection->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        return $user && $user['role'] === 'admin';
    }

    /**
     * Update user role
     */
    public function updateUserRole($userId, $role) {
        if (!in_array($role, ['user', 'admin'])) {
            throw new Exception("Invalid role: $role");
        }

        $query = "UPDATE users SET role = ? WHERE id = ?";
        $stmt = $this->connection->prepare($query);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->connection->error);
        }

        $stmt->bind_param("si", $role, $userId);
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }

        return $stmt->affected_rows > 0;
    }

    /**
     * Get database backup info
     */
    public function getBackupInfo() {
        $backupDir = __DIR__ . '/../../backups';
        $backups = [];

        if (is_dir($backupDir)) {
            $files = scandir($backupDir, SCANDIR_SORT_DESCENDING);
            
            foreach ($files as $file) {
                if ($file !== '.' && $file !== '..' && substr($file, -4) === '.sql') {
                    $backups[] = [
                        'filename' => $file,
                        'size' => filesize($backupDir . '/' . $file),
                        'created' => date('Y-m-d H:i:s', filemtime($backupDir . '/' . $file))
                    ];
                }
            }
        }

        return $backups;
    }
}
?>
