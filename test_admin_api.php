<?php
// Test Admin API endpoint
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing Admin API...\n\n";

// Test 1: Check if file exists
$adminFile = __DIR__ . '/backend/api/admin.php';
echo "1. Admin.php exists: " . (file_exists($adminFile) ? "YES" : "NO") . "\n";

// Test 2: Check database connection
try {
    require_once __DIR__ . '/config/db.php';
    echo "2. Database connection: SUCCESS\n";
    echo "   Connected to: " . $connection->host_info . "\n";
} catch (Exception $e) {
    echo "2. Database connection: FAILED - " . $e->getMessage() . "\n";
}

// Test 3: Check if session started
session_start();
echo "3. Session started: " . (session_status() === PHP_SESSION_ACTIVE ? "YES" : "NO") . "\n";

// Test 4: Try to call get_stats
if (isset($connection)) {
    echo "\n4. Testing get_stats query:\n";
    
    // Get total users
    $result = $connection->query("SELECT COUNT(*) as count FROM users");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "   - Total users: $count\n";
    } else {
        echo "   - Total users query failed: " . $connection->error . "\n";
    }
    
    // Get total scans
    $result = $connection->query("SELECT COUNT(*) as count FROM scans");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "   - Total scans: $count\n";
    } else {
        echo "   - Total scans query failed: " . $connection->error . "\n";
    }
    
    // Get active sessions
    $result = $connection->query("SELECT COUNT(*) as count FROM sessions WHERE expires_at > NOW() AND is_active = 1");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "   - Active sessions: $count\n";
    } else {
        echo "   - Active sessions query failed: " . $connection->error . "\n";
    }
}

echo "\nTest complete!\n";
?>
