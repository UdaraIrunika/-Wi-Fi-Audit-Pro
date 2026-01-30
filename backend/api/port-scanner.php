<?php
/**
 * ============================================================
 * Port Scanner API Endpoint
 * Scans common ports on authorized targets (EDUCATIONAL)
 * ============================================================
 * 
 * LEGAL DISCLAIMER:
 * - Only scan systems you own or have explicit permission to test
 * - Unauthorized port scanning is ILLEGAL in many jurisdictions
 * - This tool is for educational and authorized testing only
 */

// Prevent any output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ob_start();

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../models/Scan.php';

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
                 * Start port scan
                 * Scans common ports on target host
                 */
                case 'start':
                    $targetHost = sanitizeInput($input['target'] ?? '');
                    $authorization = sanitizeInput($input['authorization'] ?? '');
                    
                    // Validate authorization
                    if (empty($authorization)) {
                        $response = ['status' => 'error', 'message' => 'Authorization confirmation required'];
                        break;
                    }
                    
                    // Validate target IP/hostname
                    if (!isValidIP($targetHost) && !preg_match('/^([a-z0-9\-\.]+\.[a-z]{2,})$/i', $targetHost)) {
                        $response = ['status' => 'error', 'message' => 'Invalid target IP or hostname'];
                        break;
                    }
                    
                    // Create scan record
                    $result = $scan->createScan($userId, 'port', $targetHost, $authorization);
                    
                    if ($result['status'] === 'success') {
                        $scanId = $result['scan_id'];
                        
                        // Simulate port scanning (EDUCATIONAL - no actual scanning)
                        $portResults = simulatePortScan($targetHost);
                        
                        foreach ($portResults as $port) {
                            $scan->addPortResult($scanId, $port);
                        }
                        
                        // Complete scan
                        $scan->completeScan($scanId);
                        
                        $response = [
                            'status' => 'success',
                            'message' => 'Port scan completed',
                            'scan_id' => $scanId,
                            'ports' => $portResults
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
                 * Get port scan results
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
                
                default:
                    $response = ['status' => 'error', 'message' => 'Invalid action'];
            }
            break;
        
        default:
            $response = ['status' => 'error', 'message' => 'Invalid request method'];
    }
    
} catch (Exception $e) {
    logToFile('ERROR', "Port Scanner Error: " . $e->getMessage());
    $response = [
        'status' => 'error',
        'message' => APP_DEBUG ? $e->getMessage() : 'Scan failed',
        'debug' => APP_DEBUG ? $e->getTraceAsString() : null
    ];
}

ob_clean();
echo json_encode($response, JSON_PRETTY_PRINT);
ob_end_flush();

/**
 * Simulate Port Scan Results
 * Educational port scanning simulation
 * 
 * IMPORTANT: This simulates port scanning for educational purposes.
 * Actual port scanning requires proper permissions and carries legal implications.
 * 
 * @param string $targetHost Target IP or hostname
 * @return array Simulated port scan results
 */
function simulatePortScan($targetHost) {
    // Common ports configuration
    $portConfigs = [
        21 => ['name' => 'FTP', 'service' => 'FTP', 'risk' => 'CRITICAL', 'open' => true],
        22 => ['name' => 'SSH', 'service' => 'SSH', 'risk' => 'MEDIUM', 'open' => true],
        25 => ['name' => 'SMTP', 'service' => 'SMTP', 'risk' => 'MEDIUM', 'open' => false],
        53 => ['name' => 'DNS', 'service' => 'DNS', 'risk' => 'LOW', 'open' => false],
        80 => ['name' => 'HTTP', 'service' => 'HTTP', 'risk' => 'MEDIUM', 'open' => true],
        110 => ['name' => 'POP3', 'service' => 'POP3', 'risk' => 'MEDIUM', 'open' => false],
        143 => ['name' => 'IMAP', 'service' => 'IMAP', 'risk' => 'MEDIUM', 'open' => false],
        443 => ['name' => 'HTTPS', 'service' => 'HTTPS', 'risk' => 'LOW', 'open' => true],
        445 => ['name' => 'SMB', 'service' => 'SMB', 'risk' => 'CRITICAL', 'open' => false],
        3306 => ['name' => 'MySQL', 'service' => 'MySQL', 'risk' => 'CRITICAL', 'open' => false],
        3389 => ['name' => 'RDP', 'service' => 'RDP', 'risk' => 'CRITICAL', 'open' => false],
        8080 => ['name' => 'HTTP-ALT', 'service' => 'HTTP', 'risk' => 'MEDIUM', 'open' => false]
    ];
    
    $results = [];
    
    foreach ($portConfigs as $port => $config) {
        // Simulate port status with some randomization
        $isOpen = $config['open'] && (rand(0, 100) > 30);
        $status = $isOpen ? 'open' : (rand(0, 100) > 50 ? 'closed' : 'filtered');
        
        $results[] = [
            'target_host' => $targetHost,
            'port' => $port,
            'port_name' => $config['name'],
            'status' => $status,
            'service' => $config['service'],
            'response_time_ms' => $isOpen ? rand(1, 50) : rand(1000, 3000),
            'banner' => $isOpen ? "Connected to $targetHost:{$port}" : null,
            'risk_level' => $config['risk']
        ];
    }
    
    return $results;
}
