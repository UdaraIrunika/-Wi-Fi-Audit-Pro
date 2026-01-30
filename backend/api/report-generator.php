<?php
/**
 * ============================================================
 * Report Generator API Endpoint
 * Generates security audit reports
 * ============================================================
 */

// Prevent any output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ob_start();

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../models/Scan.php';

header('Content-Type: application/json; charset=utf-8');
session_start();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'generate';

$response = ['status' => 'error', 'message' => 'Invalid request'];

// Check authentication
if (!isset($_SESSION['user_id'])) {
    $response = ['status' => 'error', 'message' => 'Not authenticated'];
    echo json_encode($response);
    exit();
}

try {
    $report = new Report($db);
    $scan = new Scan($db);
    $userId = $_SESSION['user_id'];
    
    switch ($method) {
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            
            switch ($action) {
                /**
                 * Generate report from scan
                 */
                case 'generate':
                    $scanId = intval($input['scan_id'] ?? 0);
                    $reportType = sanitizeInput($input['report_type'] ?? 'detailed');
                    
                    if ($scanId === 0) {
                        $response = ['status' => 'error', 'message' => 'Scan ID required'];
                        break;
                    }
                    
                    // Verify scan belongs to user
                    $scanData = $scan->getScanById($scanId);
                    if (!$scanData || $scanData['user_id'] != $userId) {
                        $response = ['status' => 'error', 'message' => 'Scan not found'];
                        break;
                    }
                    
                    $options = [
                        'generated_by' => $_SESSION['username'] ?? 'System',
                        'organization_name' => sanitizeInput($input['organization_name'] ?? 'Organization')
                    ];
                    
                    $result = $report->generateReport($userId, $scanId, $reportType, $options);
                    $response = $result;
                    break;
                
                default:
                    $response = ['status' => 'error', 'message' => 'Invalid action'];
            }
            break;
        
        case 'GET':
            switch ($action) {
                /**
                 * Get report by ID
                 */
                case 'get':
                    $reportId = intval($_GET['id'] ?? 0);
                    
                    if ($reportId === 0) {
                        $response = ['status' => 'error', 'message' => 'Report ID required'];
                        break;
                    }
                    
                    $reportData = $report->getReportById($reportId);
                    
                    if ($reportData && $reportData['user_id'] == $userId) {
                        // Read file content if exists
                        $fileContent = null;
                        if (file_exists($reportData['file_path'])) {
                            $fileContent = file_get_contents($reportData['file_path']);
                        }
                        
                        $response = [
                            'status' => 'success',
                            'report' => $reportData,
                            'content' => $fileContent
                        ];
                    } else {
                        $response = ['status' => 'error', 'message' => 'Report not found'];
                    }
                    break;
                
                /**
                 * Get user's reports
                 */
                case 'list':
                    $limit = intval($_GET['limit'] ?? 50);
                    
                    $reports = $report->getUserReports($userId, $limit);
                    
                    $response = [
                        'status' => 'success',
                        'reports' => $reports
                    ];
                    break;
                
                /**
                 * Download report
                 */
                case 'download':
                    $reportId = intval($_GET['id'] ?? 0);
                    
                    if ($reportId === 0) {
                        $response = ['status' => 'error', 'message' => 'Report ID required'];
                        break;
                    }
                    
                    $reportData = $report->getReportById($reportId);
                    
                    if (!$reportData || $reportData['user_id'] != $userId) {
                        $response = ['status' => 'error', 'message' => 'Report not found'];
                        break;
                    }
                    
                    if (!file_exists($reportData['file_path'])) {
                        $response = ['status' => 'error', 'message' => 'Report file not found'];
                        break;
                    }
                    
                    // Send file download
                    header('Content-Type: ' . ($reportData['file_format'] === 'pdf' ? 'application/pdf' : 'text/html'));
                    header('Content-Disposition: attachment; filename="' . basename($reportData['file_path']) . '"');
                    readfile($reportData['file_path']);
                    exit();
                    break;
                
                default:
                    $response = ['status' => 'error', 'message' => 'Invalid action'];
            }
            break;
        
        default:
            $response = ['status' => 'error', 'message' => 'Invalid request method'];
    }
    
} catch (Exception $e) {
    logToFile('ERROR', "Report Generator Error: " . $e->getMessage());
    $response = [
        'status' => 'error',
        'message' => APP_DEBUG ? $e->getMessage() : 'Report generation failed',
        'debug' => APP_DEBUG ? $e->getTraceAsString() : null
    ];
}

ob_clean();
echo json_encode($response, JSON_PRETTY_PRINT);
ob_end_flush();
