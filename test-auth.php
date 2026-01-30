<?php
/**
 * ============================================================
 * Authentication Test Script
 * Diagnostic tool to test login functionality
 * ============================================================
 */

session_start();
header('Content-Type: text/html; charset=utf-8');

// Start debug output
echo "<h1>Authentication Test</h1>";
echo "<pre>";

// Test 1: Check file paths
echo "=== File Path Check ===\n";
echo "Current directory: " . getcwd() . "\n";
echo "DB config exists: " . (file_exists('config/db.php') ? "YES" : "NO") . "\n";
echo "Constants exists: " . (file_exists('config/constants.php') ? "YES" : "NO") . "\n";
echo "User model exists: " . (file_exists('backend/models/User.php') ? "YES" : "NO") . "\n\n";

// Test 2: Include files
echo "=== File Inclusion Test ===\n";
try {
    require_once 'config/db.php';
    echo "✓ DB config loaded\n";
    require_once 'config/constants.php';
    echo "✓ Constants loaded\n";
    require_once 'backend/models/User.php';
    echo "✓ User model loaded\n";
} catch (Exception $e) {
    echo "✗ Error loading files: " . $e->getMessage() . "\n";
    exit;
}

// Test 3: Database connection
echo "\n=== Database Connection Test ===\n";
if (!isset($db)) {
    echo "✗ Database connection failed\n";
    echo "DB Host: " . DB_HOST . "\n";
    echo "DB User: " . DB_USER . "\n";
    echo "DB Name: " . DB_NAME . "\n";
    exit;
}

echo "✓ Connected to " . DB_HOST . "\n";
echo "✓ Database: " . DB_NAME . "\n";

// Test 4: Check tables
echo "\n=== Database Tables Check ===\n";
$result = $db->query("SHOW TABLES FROM " . DB_NAME);
if ($result) {
    $tables = [];
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }
    if (count($tables) > 0) {
        echo "✓ Found " . count($tables) . " tables\n";
        echo "Tables: " . implode(", ", $tables) . "\n";
    } else {
        echo "✗ No tables found. Database schema not imported!\n";
        echo "Please run: mysql -u root < database/schema.sql\n";
    }
} else {
    echo "✗ Error querying tables: " . $db->error . "\n";
}

// Test 5: Check admin user
echo "\n=== Admin User Check ===\n";
$stmt = $db->prepare("SELECT id, username, email FROM users WHERE username = ?");
if (!$stmt) {
    echo "✗ Prepared statement error: " . $db->error . "\n";
} else {
    $username = 'admin';
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "✓ Admin user exists\n";
        echo "  ID: " . $user['id'] . "\n";
        echo "  Username: " . $user['username'] . "\n";
        echo "  Email: " . $user['email'] . "\n";
    } else {
        echo "✗ Admin user not found in database\n";
        echo "Please import the database schema\n";
    }
    $stmt->close();
}

// Test 6: Test User class
echo "\n=== User Class Test ===\n";
try {
    $user = new User($db);
    echo "✓ User class instantiated\n";
    
    // Test authentication with default admin
    $result = $user->authenticate('admin', 'admin123');
    if ($result['status'] === 'success') {
        echo "✓ Default admin login works\n";
    } else {
        echo "✗ Default admin login failed: " . $result['message'] . "\n";
    }
} catch (Exception $e) {
    echo "✗ User class error: " . $e->getMessage() . "\n";
}

// Test 7: Session test
echo "\n=== Session Test ===\n";
$_SESSION['test'] = 'value';
echo "✓ Session write works\n";
echo "Session ID: " . session_id() . "\n";

// Test 8: Constants check
echo "\n=== Constants Check ===\n";
echo "APP_DEBUG: " . (APP_DEBUG ? "TRUE" : "FALSE") . "\n";
echo "PASSWORD_MIN_LENGTH: " . PASSWORD_MIN_LENGTH . "\n";
echo "SESSION_TIMEOUT: " . SESSION_TIMEOUT . "\n";
echo "DB_CHARSET: " . DB_CHARSET . "\n";

echo "\n=== Summary ===\n";
echo "If all tests passed, the login should work.\n";
echo "Try logging in with:\n";
echo "  Username: admin\n";
echo "  Password: admin123\n";
echo "Remember to change the password after first login!\n";

echo "</pre>";
?>
