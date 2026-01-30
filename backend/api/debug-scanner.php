<?php
/**
 * Quick Scanner API Debug - Shows actual errors
 */

// Enable full error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start output buffering to catch any PHP errors
ob_start();

// Set content type FIRST
header('Content-Type: application/json; charset=utf-8');

$response = ['status' => 'error', 'message' => 'Unknown error', 'debug' => []];

try {
    // Step 1: Check session start
    session_start();
    $response['debug'][] = 'Session started';
    
    // Step 2: Load config files
    $configPath = '../../config/db.php';
    if (!file_exists($configPath)) {
        throw new Exception("db.php not found at: " . realpath('.') . '/' . $configPath);
    }
    require_once $configPath;
    $response['debug'][] = 'DB config loaded';
    
    $constantsPath = '../../config/constants.php';
    if (!file_exists($constantsPath)) {
        throw new Exception("constants.php not found");
    }
    require_once $constantsPath;
    $response['debug'][] = 'Constants loaded';
    
    // Step 3: Check database connection
    if (!isset($db)) {
        throw new Exception("Database connection not established");
    }
    $response['debug'][] = 'Database connected';
    
    // Step 4: Load Scan model
    $scanPath = '../models/Scan.php';
    if (!file_exists($scanPath)) {
        throw new Exception("Scan.php not found");
    }
    require_once $scanPath;
    $response['debug'][] = 'Scan model loaded';
    
    // Step 5: Check authentication
    if (!isset($_SESSION['user_id'])) {
        $response['status'] = 'error';
        $response['message'] = 'Not authenticated';
        $response['debug'][] = 'User not logged in';
    } else {
        $response['debug'][] = 'User authenticated (ID: ' . $_SESSION['user_id'] . ')';
        
        // Step 6: Create Scan object
        $scan = new Scan($db);
        $response['debug'][] = 'Scan object created';
        
        // Step 7: Test scan creation
        $userId = $_SESSION['user_id'];
        $result = $scan->createScan($userId, 'wifi', null, 'Test authorization');
        
        if ($result['status'] === 'success') {
            $response['status'] = 'success';
            $response['message'] = 'Scanner API is working correctly';
            $response['scan_id'] = $result['scan_id'];
        } else {
            $response['status'] = 'error';
            $response['message'] = 'Scan creation failed: ' . $result['message'];
        }
    }
    
} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    $response['debug'][] = 'Exception: ' . $e->getMessage();
    $response['trace'] = $e->getTraceAsString();
}

// Get any buffered output (PHP errors)
$bufferedOutput = ob_get_clean();
if (!empty($bufferedOutput)) {
    $response['php_errors'] = $bufferedOutput;
}

// Output JSON
echo json_encode($response, JSON_PRETTY_PRINT);
