<?php
/**
 * ============================================================
 * Scan Model
 * Handles Wi-Fi and port scanning operations
 * ============================================================
 */

class Scan {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Create new scan
     * Initiates a security scan
     * 
     * @param int $userId User ID
     * @param string $scanType Type of scan (wifi, port, password, comprehensive)
     * @param string $targetNetwork Target IP or domain for port scans
     * @param string $authorization Authorization confirmation
     * @return array Result with scan ID
     */
    public function createScan($userId, $scanType, $targetNetwork = null, $authorization = '') {
        $status = 'pending';
        $ip = getClientIP();
        
        $stmt = $this->db->prepare("
            INSERT INTO scans (user_id, scan_type, target_network, status, authorization_confirmation, ip_address)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        if (!$stmt) {
            return ['status' => 'error', 'message' => 'Database error'];
        }
        
        $stmt->bind_param("isssss", $userId, $scanType, $targetNetwork, $status, $authorization, $ip);
        
        if ($stmt->execute()) {
            $scanId = $this->db->insert_id;
            $stmt->close();
            
            logAuditAction($this->db, $userId, 'scan_created', 'scan', $scanId, 'success', [
                'scan_type' => $scanType,
                'target' => $targetNetwork
            ]);
            
            return ['status' => 'success', 'message' => 'Scan created', 'scan_id' => $scanId];
        } else {
            $stmt->close();
            return ['status' => 'error', 'message' => 'Scan creation failed'];
        }
    }
    
    /**
     * Get scan by ID
     * 
     * @param int $scanId Scan ID
     * @return array|null Scan data
     */
    public function getScanById($scanId) {
        $stmt = $this->db->prepare("
            SELECT * FROM scans WHERE id = ?
        ");
        
        $stmt->bind_param("i", $scanId);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        
        return $result->num_rows > 0 ? $result->fetch_assoc() : null;
    }
    
    /**
     * Get user's scans
     * 
     * @param int $userId User ID
     * @param int $limit Limit results
     * @param int $offset Offset
     * @return array Scans
     */
    public function getUserScans($userId, $limit = 50, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT * FROM scans 
            WHERE user_id = ? AND is_archived = FALSE
            ORDER BY scan_started_at DESC
            LIMIT ? OFFSET ?
        ");
        
        $stmt->bind_param("iii", $userId, $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        $scans = [];
        
        while ($row = $result->fetch_assoc()) {
            $scans[] = $row;
        }
        
        $stmt->close();
        return $scans;
    }
    
    /**
     * Add WiFi network to scan
     * Records detected WiFi network
     * 
     * @param int $scanId Scan ID
     * @param array $networkData Network information
     * @return bool Success
     */
    public function addWiFiNetwork($scanId, $networkData) {
        $stmt = $this->db->prepare("
            INSERT INTO wifi_networks 
            (scan_id, ssid, bssid, signal_strength, channel, frequency, encryption_type, security_level, is_hidden)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param(
            "issiisssi",
            $scanId,
            $networkData['ssid'],
            $networkData['bssid'],
            $networkData['signal_strength'],
            $networkData['channel'],
            $networkData['frequency'],
            $networkData['encryption_type'],
            $networkData['security_level'],
            $networkData['is_hidden']
        );
        
        return $stmt->execute() ? (bool)($stmt->close() ?: true) : (bool)($stmt->close() ?: false);
    }
    
    /**
     * Add port scan result
     * Records port scan findings
     * 
     * @param int $scanId Scan ID
     * @param array $portData Port information
     * @return bool Success
     */
    public function addPortResult($scanId, $portData) {
        $stmt = $this->db->prepare("
            INSERT INTO port_scans 
            (scan_id, target_host, port, port_name, status, service, response_time_ms, banner, risk_level)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param(
            "isisssiss",
            $scanId,
            $portData['target_host'],
            $portData['port'],
            $portData['port_name'],
            $portData['status'],
            $portData['service'],
            $portData['response_time_ms'],
            $portData['banner'],
            $portData['risk_level']
        );
        
        return $stmt->execute() ? (bool)($stmt->close() ?: true) : (bool)($stmt->close() ?: false);
    }
    
    /**
     * Add password analysis result
     * Records password strength analysis
     * 
     * @param int $scanId Scan ID
     * @param array $analysis Password analysis data
     * @return bool Success
     */
    public function addPasswordAnalysis($scanId, $analysis) {
        $recommendationsJSON = json_encode($analysis['recommendations']);
        
        $stmt = $this->db->prepare("
            INSERT INTO password_analysis 
            (scan_id, password_length, has_uppercase, has_lowercase, has_numbers, 
             has_special_chars, entropy, strength_level, estimated_crack_time, recommendations)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if (!$stmt) {
            return false;
        }
        
        $stmt->bind_param(
            "iiiiidssss",
            $scanId,
            $analysis['length'],
            $analysis['has_uppercase'],
            $analysis['has_lowercase'],
            $analysis['has_numbers'],
            $analysis['has_special_chars'],
            $analysis['entropy'],
            $analysis['strength'],
            $analysis['estimated_crack_time'],
            $recommendationsJSON
        );
        
        return $stmt->execute() ? (bool)($stmt->close() ?: true) : (bool)($stmt->close() ?: false);
    }
    
    /**
     * Complete scan
     * Marks scan as completed and calculates summary
     * 
     * @param int $scanId Scan ID
     * @return bool Success
     */
    public function completeScan($scanId) {
        $scan = $this->getScanById($scanId);
        if (!$scan) {
            return false;
        }
        
        // Calculate scan duration
        $startTime = new DateTime($scan['scan_started_at']);
        $endTime = new DateTime();
        $duration = $startTime->diff($endTime)->s + ($startTime->diff($endTime)->i * 60) + ($startTime->diff($endTime)->h * 3600);
        
        // Count networks and issues
        $networkStmt = $this->db->prepare("SELECT COUNT(*) as count FROM wifi_networks WHERE scan_id = ?");
        $networkStmt->bind_param("i", $scanId);
        $networkStmt->execute();
        $networkCount = $networkStmt->get_result()->fetch_assoc()['count'];
        $networkStmt->close();
        
        $criticalStmt = $this->db->prepare("SELECT COUNT(*) as count FROM wifi_networks WHERE scan_id = ? AND security_level = 'CRITICAL'");
        $criticalStmt->bind_param("i", $scanId);
        $criticalStmt->execute();
        $criticalCount = $criticalStmt->get_result()->fetch_assoc()['count'];
        $criticalStmt->close();
        
        $warningStmt = $this->db->prepare("SELECT COUNT(*) as count FROM wifi_networks WHERE scan_id = ? AND security_level = 'WARNING'");
        $warningStmt->bind_param("i", $scanId);
        $warningStmt->execute();
        $warningCount = $warningStmt->get_result()->fetch_assoc()['count'];
        $warningStmt->close();
        
        // Update scan status
        $completeTime = date('Y-m-d H:i:s');
        $status = 'completed';
        
        $updateStmt = $this->db->prepare("
            UPDATE scans SET 
                status = ?,
                scan_completed_at = ?,
                scan_duration_seconds = ?,
                networks_found = ?,
                critical_issues = ?,
                warnings_found = ?
            WHERE id = ?
        ");
        
        $updateStmt->bind_param(
            "ssiiiii",
            $status,
            $completeTime,
            $duration,
            $networkCount,
            $criticalCount,
            $warningCount,
            $scanId
        );
        
        return $updateStmt->execute() ? (bool)($updateStmt->close() ?: true) : (bool)($updateStmt->close() ?: false);
    }
    
    /**
     * Get scan results
     * Retrieves detailed scan results
     * 
     * @param int $scanId Scan ID
     * @return array Scan with results
     */
    public function getScanResults($scanId) {
        $scan = $this->getScanById($scanId);
        
        if (!$scan) {
            return null;
        }
        
        // Get WiFi networks
        $wifiStmt = $this->db->prepare("SELECT * FROM wifi_networks WHERE scan_id = ? ORDER BY signal_strength DESC");
        $wifiStmt->bind_param("i", $scanId);
        $wifiStmt->execute();
        $wifiResult = $wifiStmt->get_result();
        $networks = [];
        
        while ($row = $wifiResult->fetch_assoc()) {
            $networks[] = $row;
        }
        $wifiStmt->close();
        
        // Get port scans
        $portStmt = $this->db->prepare("SELECT * FROM port_scans WHERE scan_id = ? ORDER BY risk_level DESC, port ASC");
        $portStmt->bind_param("i", $scanId);
        $portStmt->execute();
        $portResult = $portStmt->get_result();
        $ports = [];
        
        while ($row = $portResult->fetch_assoc()) {
            $ports[] = $row;
        }
        $portStmt->close();
        
        // Get password analysis
        $passStmt = $this->db->prepare("SELECT * FROM password_analysis WHERE scan_id = ?");
        $passStmt->bind_param("i", $scanId);
        $passStmt->execute();
        $passResult = $passStmt->get_result();
        $passwordAnalysis = $passResult->fetch_assoc();
        $passStmt->close();
        
        return [
            'scan' => $scan,
            'networks' => $networks,
            'ports' => $ports,
            'password_analysis' => $passwordAnalysis
        ];
    }
}
