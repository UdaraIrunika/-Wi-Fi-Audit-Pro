<?php
/**
 * ============================================================
 * Wi-Fi Scanner API Endpoint
 * Handles Wi-Fi network scanning (SIMULATED for legal/ethical purposes)
 * ============================================================
 * 
 * SECURITY NOTE: This is an EDUCATIONAL scanner.
 * It simulates Wi-Fi discovery without actual packet sniffing.
 * Real implementation would require proper permissions and privileges.
 */

// Prevent any output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors, log them instead
ob_start(); // Start output buffering

// Load dependencies using absolute paths
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../models/Scan.php';

// Now set headers
header('Content-Type: application/json; charset=utf-8');
session_start();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'scan';

$response = ['status' => 'error', 'message' => 'Invalid request'];

// Check authentication
if (!isset($_SESSION['user_id'])) {
    $response = ['status' => 'error', 'message' => 'Not authenticated'];
    echo json_encode($response);
    exit();
}

try {
    $scan = new Scan($db);
    $userId = $_SESSION['user_id'];
    
    switch ($method) {
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            
            switch ($action) {
                /**
                 * Start Wi-Fi scan
                 * Initiates network scanning (simulated)
                 */
                case 'start':
                    $authorization = sanitizeInput($input['authorization'] ?? '');
                    
                    if (empty($authorization)) {
                        $response = ['status' => 'error', 'message' => 'Authorization confirmation required'];
                        break;
                    }
                    
                    // Create scan record
                    $result = $scan->createScan($userId, 'wifi', null, $authorization);
                    
                    if ($result['status'] === 'success') {
                        $scanId = $result['scan_id'];
                        
                        // Simulate Wi-Fi network discovery
                        $simulatedNetworks = generateSimulatedNetworks();
                        
                        foreach ($simulatedNetworks as $network) {
                            $scan->addWiFiNetwork($scanId, $network);
                        }
                        
                        // Complete scan
                        $scan->completeScan($scanId);
                        
                        $response = [
                            'status' => 'success',
                            'message' => 'Wi-Fi scan completed',
                            'scan_id' => $scanId,
                            'networks' => $simulatedNetworks
                        ];
                    } else {
                        $response = $result;
                    }
                    break;
                
                default:
                    $response = ['status' => 'error', 'message' => 'Invalid action'];
            }
            break;
        
        case 'GET':
            switch ($action) {
                /**
                 * Get scan results
                 * Retrieves previous scan results
                 */
                case 'results':
                    $scanId = intval($_GET['scan_id'] ?? 0);
                    
                    if ($scanId === 0) {
                        $response = ['status' => 'error', 'message' => 'Scan ID required'];
                        break;
                    }
                    
                    $results = $scan->getScanResults($scanId);
                    
                    if ($results) {
                        $response = [
                            'status' => 'success',
                            'data' => $results
                        ];
                    } else {
                        $response = ['status' => 'error', 'message' => 'Scan not found'];
                    }
                    break;
                
                /**
                 * Get user's scans
                 * Lists all scans by authenticated user
                 */
                case 'history':
                    $limit = intval($_GET['limit'] ?? 50);
                    $offset = intval($_GET['offset'] ?? 0);
                    
                    $scans = $scan->getUserScans($userId, $limit, $offset);
                    
                    $response = [
                        'status' => 'success',
                        'scans' => $scans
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
    logToFile('ERROR', "WiFi Scanner Error: " . $e->getMessage());
    $response = [
        'status' => 'error',
        'message' => APP_DEBUG ? $e->getMessage() : 'Scan failed',
        'debug' => APP_DEBUG ? $e->getTraceAsString() : null
    ];
}

// Clean output buffer and send JSON
ob_clean();
echo json_encode($response, JSON_PRETTY_PRINT);
ob_end_flush();

/**
 * Generate Simulated Wi-Fi Networks
 * Creates educational mock data for demonstration
 * 
 * IMPORTANT: This is simulated data for educational purposes ONLY.
 * Real scanning would require proper permissions.
 * 
 * @return array Simulated networks
 */
function generateSimulatedNetworks() {
    return [
        [
            'ssid' => 'HomeNetwork-5G',
            'bssid' => 'AA:BB:CC:DD:EE:01',
            'signal_strength' => -45,
            'channel' => 149,
            'frequency' => '5GHz',
            'encryption_type' => 'WPA3',
            'security_level' => 'EXCELLENT',
            'is_hidden' => false
        ],
        [
            'ssid' => 'GuestWiFi',
            'bssid' => 'AA:BB:CC:DD:EE:02',
            'signal_strength' => -55,
            'channel' => 6,
            'frequency' => '2.4GHz',
            'encryption_type' => 'WPA2',
            'security_level' => 'GOOD',
            'is_hidden' => false
        ],
        [
            'ssid' => 'OpenNetwork',
            'bssid' => 'AA:BB:CC:DD:EE:03',
            'signal_strength' => -60,
            'channel' => 11,
            'frequency' => '2.4GHz',
            'encryption_type' => 'OPEN',
            'security_level' => 'CRITICAL',
            'is_hidden' => false
        ],
        [
            'ssid' => 'LegacyWiFi',
            'bssid' => 'AA:BB:CC:DD:EE:04',
            'signal_strength' => -72,
            'channel' => 3,
            'frequency' => '2.4GHz',
            'encryption_type' => 'WEP',
            'security_level' => 'CRITICAL',
            'is_hidden' => false
        ],
        [
            'ssid' => '',
            'bssid' => 'AA:BB:CC:DD:EE:05',
            'signal_strength' => -65,
            'channel' => 36,
            'frequency' => '5GHz',
            'encryption_type' => 'WPA2',
            'security_level' => 'GOOD',
            'is_hidden' => true
        ],
        [
            'ssid' => 'CorporateNetwork',
            'bssid' => 'AA:BB:CC:DD:EE:06',
            'signal_strength' => -50,
            'channel' => 52,
            'frequency' => '5GHz',
            'encryption_type' => 'WPA2',
            'security_level' => 'GOOD',
            'is_hidden' => false
        ]
    ];
}
