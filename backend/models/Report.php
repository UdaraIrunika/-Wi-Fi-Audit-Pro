<?php
/**
 * ============================================================
 * Report Model
 * Handles security audit report generation
 * ============================================================
 */

class Report {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Generate security report
     * Creates comprehensive security audit report
     * 
     * @param int $userId User ID
     * @param int $scanId Scan ID
     * @param string $reportType Type of report
     * @param array $options Additional options
     * @return array Result with report ID
     */
    public function generateReport($userId, $scanId, $reportType = 'detailed', $options = []) {
        // Get scan data
        $scanStmt = $this->db->prepare("SELECT * FROM scans WHERE id = ? AND user_id = ?");
        $scanStmt->bind_param("ii", $scanId, $userId);
        $scanStmt->execute();
        $scanResult = $scanStmt->get_result();
        
        if ($scanResult->num_rows === 0) {
            $scanStmt->close();
            return ['status' => 'error', 'message' => 'Scan not found'];
        }
        
        $scan = $scanResult->fetch_assoc();
        $scanStmt->close();
        
        // Get networks
        $wifiStmt = $this->db->prepare("SELECT * FROM wifi_networks WHERE scan_id = ?");
        $wifiStmt->bind_param("i", $scanId);
        $wifiStmt->execute();
        $networks = $wifiStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $wifiStmt->close();
        
        // Get port scans
        $portStmt = $this->db->prepare("SELECT * FROM port_scans WHERE scan_id = ?");
        $portStmt->bind_param("i", $scanId);
        $portStmt->execute();
        $ports = $portStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $portStmt->close();
        
        // Generate findings
        $findings = $this->generateFindings($networks, $ports);
        $riskAssessment = $this->generateRiskAssessment($findings);
        $recommendations = $this->generateRecommendations($findings);
        
        // Generate report content
        $reportContent = $this->generateReportContent($reportType, $scan, $networks, $ports, $findings, $riskAssessment);
        
        // Store report
        $reportTitle = "Security Audit Report - " . date('Y-m-d H:i:s');
        $findingsJSON = json_encode($findings);
        $riskJSON = json_encode($riskAssessment);
        $recommendationsJSON = json_encode($recommendations);
        $generatedBy = $options['generated_by'] ?? 'System';
        $organizationName = $options['organization_name'] ?? 'Organization';
        $filePath = REPORT_DIR . 'report_' . $scanId . '_' . time() . '.html';
        $fileFormat = 'html';
        
        $stmt = $this->db->prepare("
            INSERT INTO reports 
            (user_id, scan_id, report_title, report_type, summary_text, findings, 
             risk_assessment, recommendations, file_path, file_format, generated_by, organization_name)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if (!$stmt) {
            return ['status' => 'error', 'message' => 'Database error'];
        }
        
        $stmt->bind_param(
            "iissssssssss",
            $userId,
            $scanId,
            $reportTitle,
            $reportType,
            $reportContent,
            $findingsJSON,
            $riskJSON,
            $recommendationsJSON,
            $filePath,
            $fileFormat,
            $generatedBy,
            $organizationName
        );
        
        if ($stmt->execute()) {
            $reportId = $this->db->insert_id;
            $stmt->close();
            
            // Save report to file
            if (!is_dir(REPORT_DIR)) {
                mkdir(REPORT_DIR, 0755, true);
            }
            
            file_put_contents($filePath, $reportContent);
            
            logAuditAction($this->db, $userId, 'report_generated', 'report', $reportId);
            
            return [
                'status' => 'success',
                'message' => 'Report generated successfully',
                'report_id' => $reportId,
                'file_path' => $filePath
            ];
        } else {
            $stmt->close();
            return ['status' => 'error', 'message' => 'Report generation failed'];
        }
    }
    
    /**
     * Generate findings from scan data
     * 
     * @param array $networks WiFi networks
     * @param array $ports Port scan results
     * @return array Findings
     */
    private function generateFindings($networks, $ports) {
        $findings = [];
        
        // WiFi security findings
        $criticalNetworks = array_filter($networks, fn($n) => $n['security_level'] === 'CRITICAL');
        $warningNetworks = array_filter($networks, fn($n) => $n['security_level'] === 'WARNING');
        
        if (!empty($criticalNetworks)) {
            $findings[] = [
                'type' => 'critical',
                'category' => 'WiFi Security',
                'count' => count($criticalNetworks),
                'description' => 'Networks with critical security issues detected',
                'details' => $criticalNetworks
            ];
        }
        
        if (!empty($warningNetworks)) {
            $findings[] = [
                'type' => 'warning',
                'category' => 'WiFi Security',
                'count' => count($warningNetworks),
                'description' => 'Networks with security warnings',
                'details' => $warningNetworks
            ];
        }
        
        // Port security findings
        $openCritical = array_filter($ports, fn($p) => $p['status'] === 'open' && $p['risk_level'] === 'CRITICAL');
        $openHigh = array_filter($ports, fn($p) => $p['status'] === 'open' && $p['risk_level'] === 'HIGH');
        
        if (!empty($openCritical)) {
            $findings[] = [
                'type' => 'critical',
                'category' => 'Open Ports - Critical',
                'count' => count($openCritical),
                'description' => 'Critical ports found open',
                'details' => $openCritical
            ];
        }
        
        if (!empty($openHigh)) {
            $findings[] = [
                'type' => 'warning',
                'category' => 'Open Ports - High Risk',
                'count' => count($openHigh),
                'description' => 'High-risk ports found open',
                'details' => $openHigh
            ];
        }
        
        return $findings;
    }
    
    /**
     * Generate risk assessment
     * 
     * @param array $findings Findings
     * @return array Risk assessment
     */
    private function generateRiskAssessment($findings) {
        $criticalCount = count(array_filter($findings, fn($f) => $f['type'] === 'critical'));
        $warningCount = count(array_filter($findings, fn($f) => $f['type'] === 'warning'));
        
        if ($criticalCount >= 3) {
            $overallRisk = 'CRITICAL';
        } elseif ($criticalCount > 0 || $warningCount >= 5) {
            $overallRisk = 'HIGH';
        } elseif ($warningCount > 0) {
            $overallRisk = 'MEDIUM';
        } else {
            $overallRisk = 'LOW';
        }
        
        return [
            'overall_risk_level' => $overallRisk,
            'critical_findings' => $criticalCount,
            'warning_findings' => $warningCount,
            'assessment_date' => date('Y-m-d H:i:s'),
            'assessment_summary' => "Overall risk assessment: $overallRisk. Found $criticalCount critical and $warningCount warning findings."
        ];
    }
    
    /**
     * Generate recommendations
     * 
     * @param array $findings Findings
     * @return array Recommendations
     */
    private function generateRecommendations($findings) {
        $recommendations = [];
        
        foreach ($findings as $finding) {
            if ($finding['category'] === 'WiFi Security') {
                $recommendations[] = [
                    'priority' => $finding['type'] === 'critical' ? 'IMMEDIATE' : 'HIGH',
                    'recommendation' => 'Upgrade WiFi encryption to WPA3 or at minimum WPA2 with strong passwords',
                    'action' => 'Update router firmware and configuration'
                ];
            }
            
            if (strpos($finding['category'], 'Open Ports') !== false) {
                $recommendations[] = [
                    'priority' => 'IMMEDIATE',
                    'recommendation' => 'Close unnecessary open ports using firewall rules',
                    'action' => 'Review exposed services and apply principle of least privilege'
                ];
            }
        }
        
        // Add general best practices
        $recommendations[] = [
            'priority' => 'HIGH',
            'recommendation' => 'Implement network segmentation',
            'action' => 'Separate guest networks from production systems'
        ];
        
        $recommendations[] = [
            'priority' => 'HIGH',
            'recommendation' => 'Enable intrusion detection/prevention',
            'action' => 'Deploy IDS/IPS solutions'
        ];
        
        $recommendations[] = [
            'priority' => 'MEDIUM',
            'recommendation' => 'Conduct regular security audits',
            'action' => 'Schedule quarterly penetration testing'
        ];
        
        return $recommendations;
    }
    
    /**
     * Generate report HTML content
     * 
     * @param string $reportType Report type
     * @param array $scan Scan data
     * @param array $networks Networks
     * @param array $ports Ports
     * @param array $findings Findings
     * @param array $riskAssessment Risk assessment
     * @return string HTML content
     */
    private function generateReportContent($reportType, $scan, $networks, $ports, $findings, $riskAssessment) {
        $date = date('Y-m-d H:i:s');
        
        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wi-Fi Security Audit Report</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        h1 { color: #1a237e; border-bottom: 3px solid #1976d2; padding-bottom: 10px; }
        h2 { color: #1976d2; margin-top: 30px; }
        h3 { color: #424242; }
        .risk-badge { display: inline-block; padding: 8px 16px; border-radius: 4px; font-weight: bold; margin: 10px 0; }
        .risk-critical { background: #ffebee; color: #c62828; }
        .risk-high { background: #fff3e0; color: #e65100; }
        .risk-medium { background: #fffde7; color: #f57f17; }
        .risk-low { background: #e8f5e9; color: #2e7d32; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 12px; text-align: left; border: 1px solid #ddd; }
        th { background: #1976d2; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .critical { background: #ffcdd2; }
        .warning { background: #ffe0b2; }
        .good { background: #c8e6c9; }
        .recommendation { background: #e3f2fd; padding: 12px; margin: 10px 0; border-left: 4px solid #1976d2; }
        .footer { margin-top: 40px; border-top: 1px solid #ddd; padding-top: 20px; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Wi-Fi Security Audit Report</h1>
        
        <div class="risk-badge risk-{$riskAssessment['overall_risk_level']}">
            Overall Risk: {$riskAssessment['overall_risk_level']}
        </div>
        
        <h2>Executive Summary</h2>
        <p>
            This report documents the findings from the Wi-Fi security audit conducted on {$date}.
            The assessment identified {$riskAssessment['critical_findings']} critical issues and {$riskAssessment['warning_findings']} warnings.
        </p>
        
        <h2>Scan Details</h2>
        <table>
            <tr>
                <th>Metric</th>
                <th>Value</th>
            </tr>
            <tr>
                <td>Scan Type</td>
                <td>{$scan['scan_type']}</td>
            </tr>
            <tr>
                <td>Scan Duration</td>
                <td>{$scan['scan_duration_seconds']} seconds</td>
            </tr>
            <tr>
                <td>Networks Found</td>
                <td>{$scan['networks_found']}</td>
            </tr>
            <tr>
                <td>Critical Issues</td>
                <td>{$scan['critical_issues']}</td>
            </tr>
            <tr>
                <td>Warnings Found</td>
                <td>{$scan['warnings_found']}</td>
            </tr>
        </table>
        
        <h2>Findings</h2>
HTML;
        
        foreach ($findings as $finding) {
            $type = $finding['type'] === 'critical' ? 'critical' : 'warning';
            $html .= <<<HTML
        <div style="margin: 20px 0;">
            <h3 style="color: #d32f2f;">{$finding['category']}</h3>
            <p><strong>Severity:</strong> <span class="risk-badge risk-{$finding['type']}">{$finding['type']}</span></p>
            <p><strong>Count:</strong> {$finding['count']}</p>
            <p><strong>Description:</strong> {$finding['description']}</p>
        </div>
HTML;
        }
        
        $html .= <<<HTML
        <h2>Recommendations</h2>
HTML;
        
        foreach ($findings as $finding) {
            $html .= <<<HTML
        <div class="recommendation">
            <strong>Issue:</strong> {$finding['category']}<br>
            <strong>Action:</strong> Implement WPA3 encryption and strong password policies
        </div>
HTML;
        }
        
        $html .= <<<HTML
        <h2>Best Practices</h2>
        <ul>
            <li>Use WPA3 encryption for all Wi-Fi networks</li>
            <li>Implement strong password policies (20+ characters, mixed case, numbers, symbols)</li>
            <li>Enable network encryption and disable WPS</li>
            <li>Regular firmware updates for all network devices</li>
            <li>Implement network segmentation and access controls</li>
            <li>Enable logging and monitoring for suspicious activities</li>
            <li>Conduct regular security audits and penetration testing</li>
            <li>Educate users about Wi-Fi security and phishing</li>
        </ul>
        
        <div class="footer">
            <p><strong>Report Generated:</strong> {$date}</p>
            <p><strong>Disclaimer:</strong> This report is generated for authorized security testing only. 
            Unauthorized access to computer systems is illegal. Use this tool responsibly and ethically.</p>
        </div>
    </div>
</body>
</html>
HTML;
        
        return $html;
    }
    
    /**
     * Get report by ID
     * 
     * @param int $reportId Report ID
     * @return array|null Report data
     */
    public function getReportById($reportId) {
        $stmt = $this->db->prepare("SELECT * FROM reports WHERE id = ?");
        $stmt->bind_param("i", $reportId);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        
        return $result->num_rows > 0 ? $result->fetch_assoc() : null;
    }
    
    /**
     * Get user's reports
     * 
     * @param int $userId User ID
     * @param int $limit Limit results
     * @return array Reports
     */
    public function getUserReports($userId, $limit = 50) {
        $stmt = $this->db->prepare("
            SELECT * FROM reports 
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT ?
        ");
        
        $stmt->bind_param("ii", $userId, $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $reports = [];
        
        while ($row = $result->fetch_assoc()) {
            $reports[] = $row;
        }
        
        $stmt->close();
        return $reports;
    }
}
