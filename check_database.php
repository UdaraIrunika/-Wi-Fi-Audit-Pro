<?php
// Check Database Tables
$conn = new mysqli('localhost', 'root', '', 'wifi_security_audit');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "=== WIFI SECURITY AUDIT DATABASE TABLES ===\n\n";

// Show all tables
$result = $conn->query("SHOW TABLES");
$tables = [];

echo "Tables in database:\n";
echo str_repeat("-", 50) . "\n";

while ($row = $result->fetch_array()) {
    $tableName = $row[0];
    $tables[] = $tableName;
    
    // Get row count
    $countResult = $conn->query("SELECT COUNT(*) as count FROM `$tableName`");
    $count = $countResult->fetch_assoc()['count'];
    
    echo sprintf("%-30s | %d rows\n", $tableName, $count);
}

echo "\n" . str_repeat("-", 50) . "\n";
echo "Total tables: " . count($tables) . "\n\n";

// Check for admin_invitations table specifically
if (in_array('admin_invitations', $tables)) {
    echo "✓ admin_invitations table EXISTS\n\n";
    
    // Show structure
    echo "admin_invitations structure:\n";
    $result = $conn->query("DESCRIBE admin_invitations");
    while ($row = $result->fetch_assoc()) {
        echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} else {
    echo "✗ admin_invitations table MISSING\n";
    echo "  Run: database/add_admin_invitations.sql\n";
}

echo "\n" . str_repeat("-", 50) . "\n";

// Check users table and show admin users
echo "\nChecking users table:\n";
$result = $conn->query("SELECT id, username, email, role, created_at FROM users");

if ($result->num_rows > 0) {
    echo sprintf("%-5s | %-20s | %-30s | %-10s\n", "ID", "Username", "Email", "Role");
    echo str_repeat("-", 80) . "\n";
    
    while ($row = $result->fetch_assoc()) {
        echo sprintf("%-5s | %-20s | %-30s | %-10s\n", 
            $row['id'], 
            $row['username'], 
            $row['email'], 
            $row['role']
        );
    }
} else {
    echo "No users found in database.\n";
}

$conn->close();
echo "\n=== Check Complete ===\n";
?>
