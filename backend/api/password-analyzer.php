<?php
/**
 * ============================================================
 * Password Analyzer API Endpoint
 * Analyzes password strength and security
 * ============================================================
 * 
 * SECURITY NOTE: Passwords are NEVER stored or logged.
 * Analysis is performed in-memory only for educational purposes.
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
$action = $_GET['action'] ?? 'analyze';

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
                 * Analyze password strength
                 * Performs password security analysis
                 */
                case 'analyze':
                    $password = $input['password'] ?? '';
                    $createScan = $input['create_scan'] ?? false;
                    
                    if (empty($password)) {
                        $response = ['status' => 'error', 'message' => 'Password required'];
                        break;
                    }
                    
                    if (strlen($password) > 256) {
                        $response = ['status' => 'error', 'message' => 'Password too long'];
                        break;
                    }
                    
                    // Analyze password
                    $analysis = analyzePasswordStrength($password);
                    
                    $scanId = null;
                    if ($createScan) {
                        // Create scan record for history
                        $result = $scan->createScan($userId, 'password', null, 'Password analysis requested');
                        if ($result['status'] === 'success') {
                            $scanId = $result['scan_id'];
                            
                            // Add analysis to database
                            $scan->addPasswordAnalysis($scanId, $analysis);
                            $scan->completeScan($scanId);
                        }
                    }
                    
                    $response = [
                        'status' => 'success',
                        'analysis' => $analysis,
                        'scan_id' => $scanId
                    ];
                    
                    // Important: Clear password from memory
                    unset($password);
                    unset($input);
                    break;
                
                default:
                    $response = ['status' => 'error', 'message' => 'Invalid action'];
            }
            break;
        
        case 'GET':
            switch ($action) {
                /**
                 * Get password tips
                 * Returns best practices for password creation
                 */
                case 'tips':
                    $response = [
                        'status' => 'success',
                        'tips' => getPasswordTips()
                    ];
                    break;
                
                /**
                 * Get password requirements
                 */
                case 'requirements':
                    $response = [
                        'status' => 'success',
                        'requirements' => [
                            'minimum_length' => PASSWORD_MIN_LENGTH,
                            'recommended_length' => 16,
                            'required_elements' => [
                                'uppercase' => 'At least one uppercase letter (A-Z)',
                                'lowercase' => 'At least one lowercase letter (a-z)',
                                'numbers' => 'At least one number (0-9)',
                                'special_chars' => 'At least one special character (!@#$%^&*)'
                            ],
                            'tips' => getPasswordTips()
                        ]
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
    logToFile('ERROR', "Password Analyzer Error: " . $e->getMessage());
    $response = [
        'status' => 'error',
        'message' => APP_DEBUG ? $e->getMessage() : 'Analysis failed',
        'debug' => APP_DEBUG ? $e->getTraceAsString() : null
    ];
}

ob_clean();
echo json_encode($response, JSON_PRETTY_PRINT);
ob_end_flush();

/**
 * Get password security tips
 * Educational tips for creating secure passwords
 * 
 * @return array Tips
 */
function getPasswordTips() {
    return [
        '1. Use at least 16 characters for maximum security',
        '2. Mix uppercase, lowercase, numbers, and special characters',
        '3. Avoid using dictionary words or names',
        '4. Don\'t reuse passwords across different services',
        '5. Use unique passwords for critical accounts (email, banking)',
        '6. Consider using a passphrase: "MyDog@Eats-Pizza2024!"',
        '7. Never share passwords via email or insecure channels',
        '8. Enable two-factor authentication when available',
        '9. Change passwords if you suspect compromise',
        '10. Use a password manager to securely store passwords'
    ];
}
