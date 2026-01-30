<?php
/**
 * ============================================================
 * Scanner API Test Script
 * Diagnostic tool for Wi-Fi Scanner errors
 * ============================================================
 */

session_start();
header('Content-Type: text/html; charset=utf-8');

echo "<h1>Scanner API Diagnostic Test</h1>";
echo "<pre>";

// Test 1: Check authentication
echo "=== Authentication Check ===\n";
if (isset($_SESSION['user_id'])) {
    echo "✓ User authenticated (ID: " . $_SESSION['user_id'] . ")\n";
} else {
    echo "✗ User NOT authenticated\n";
    echo "Please login first before testing scanner\n";
    exit;
}

// Test 2: Check files
echo "\n=== File Path Check ===\n";
echo "Current directory: " . getcwd() . "\n";

$files = [
    '../../config/db.php',
    '../../config/constants.php',
    '../models/Scan.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✓ $file\n";
    } else {
        echo "✗ $file NOT FOUND\n";
    }
}

// Test 3: Load files
echo "\n=== File Loading Test ===\n";
try {
    require_once '../../config/db.php';
    echo "✓ DB config loaded\n";
    require_once '../../config/constants.php';
    echo "✓ Constants loaded\n";
    require_once '../models/Scan.php';
    echo "✓ Scan model loaded\n";
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit;
}

// Test 4: Database connection
echo "\n=== Database Connection ===\n";
if (!isset($db)) {
    echo "✗ Database not connected\n";
    exit;
}
echo "✓ Database connected\n";

// Test 5: Check Scan class
echo "\n=== Scan Class Test ===\n";
try {
    $scan = new Scan($db);
    echo "✓ Scan object created\n";
    echo "✓ Methods available:\n";
    
    $methods = [
        'createScan',
        'addWiFiNetwork',
        'addPortResult',
        'addPasswordAnalysis',
        'completeScan',
        'getScanResults',
        'getUserScans'
    ];
    
    foreach ($methods as $method) {
        if (method_exists($scan, $method)) {
            echo "  ✓ $method()\n";
        } else {
            echo "  ✗ $method() MISSING\n";
        }
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

// Test 6: Check tables
echo "\n=== Database Tables ===\n";
$requiredTables = ['scans', 'wifi_networks', 'port_scans', 'password_analysis', 'users'];

foreach ($requiredTables as $table) {
    $result = $db->query("SHOW TABLES LIKE '$table'");
    if ($result && $result->num_rows > 0) {
        echo "✓ $table table exists\n";
    } else {
        echo "✗ $table table MISSING\n";
    }
}

// Test 7: Simulate scan creation
echo "\n=== Scan Creation Test ===\n";
try {
    $userId = $_SESSION['user_id'];
    $result = $scan->createScan($userId, 'wifi', null, 'Test authorization');
    
    if ($result['status'] === 'success') {
        echo "✓ Scan created successfully\n";
        echo "  Scan ID: " . $result['scan_id'] . "\n";
        $testScanId = $result['scan_id'];
    } else {
        echo "✗ Scan creation failed: " . $result['message'] . "\n";
    }
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

// Test 8: Test network insertion
echo "\n=== Network Addition Test ===\n";
if (isset($testScanId)) {
    try {
        $testNetwork = [
            'ssid' => 'TestNetwork',
            'bssid' => 'AA:BB:CC:DD:EE:FF',
            'signal_strength' => -45,
            'channel' => 6,
            'frequency' => '2.4GHz',
            'encryption_type' => 'WPA2',
            'security_level' => 'GOOD',
            'is_hidden' => false
        ];
        
        $result = $scan->addWiFiNetwork($testScanId, $testNetwork);
        
        if ($result['status'] === 'success') {
            echo "✓ Network added successfully\n";
        } else {
            echo "✗ Network addition failed: " . $result['message'] . "\n";
        }
    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}

// Test 9: Scan completion
echo "\n=== Scan Completion Test ===\n";
if (isset($testScanId)) {
    try {
        $result = $scan->completeScan($testScanId);
        
        if ($result['status'] === 'success') {
            echo "✓ Scan completed successfully\n";
        } else {
            echo "✗ Scan completion failed: " . $result['message'] . "\n";
        }
    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}

echo "\n=== Summary ===\n";
echo "If all tests passed, the Wi-Fi Scanner should work.\n";
echo "Try the scanner again in the main application.\n";

echo "</pre>";
?>
