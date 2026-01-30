<?php
/**
 * ============================================================
 * Installation Verification Script
 * Wi-Fi Security Audit Tool
 * ============================================================
 * 
 * Run this script to verify your installation is correct.
 * Access: http://localhost/wifi-security-audit/verify.php
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Store results
$results = [
    'passed' => 0,
    'failed' => 0,
    'warnings' => 0,
    'checks' => []
];

function addCheck($name, $status, $message = '') {
    global $results;
    
    $results['checks'][] = [
        'name' => $name,
        'status' => $status,
        'message' => $message
    ];
    
    if ($status === 'PASS') {
        $results['passed']++;
    } elseif ($status === 'FAIL') {
        $results['failed']++;
    } elseif ($status === 'WARNING') {
        $results['warnings']++;
    }
}

// Check PHP Version
$phpVersion = phpversion();
if (version_compare($phpVersion, '7.4.0', '>=')) {
    addCheck('PHP Version', 'PASS', "PHP $phpVersion (Required: 7.4+)");
} else {
    addCheck('PHP Version', 'FAIL', "PHP $phpVersion (Required: 7.4+)");
}

// Check Required Extensions
$extensions = ['mysqli', 'pdo', 'json', 'openssl'];
foreach ($extensions as $ext) {
    if (extension_loaded($ext)) {
        addCheck("PHP Extension: $ext", 'PASS', 'Loaded');
    } else {
        addCheck("PHP Extension: $ext", 'FAIL', 'Not loaded');
    }
}

// Check File Structure
$folders = [
    'config' => 'Backend configuration',
    'public' => 'Frontend files',
    'backend/api' => 'API endpoints',
    'backend/models' => 'Data models',
    'database' => 'Database files',
    'uploads' => 'Upload directory',
    'reports' => 'Reports directory',
    'logs' => 'Logs directory'
];

foreach ($folders as $folder => $description) {
    if (is_dir($folder)) {
        addCheck("Folder: $folder", 'PASS', $description);
    } else {
        addCheck("Folder: $folder", 'FAIL', "Missing folder");
    }
}

// Check Critical Files
$files = [
    'config/db.php' => 'Database configuration',
    'config/constants.php' => 'Global constants',
    'public/index.html' => 'Main application',
    'public/css/style.css' => 'Stylesheets',
    'backend/api/auth.php' => 'Authentication API',
    'backend/api/wifi-scanner.php' => 'Wi-Fi Scanner API',
    'backend/models/User.php' => 'User model',
    'database/schema.sql' => 'Database schema',
    'README.md' => 'Documentation'
];

foreach ($files as $file => $description) {
    if (file_exists($file)) {
        addCheck("File: $file", 'PASS', $description);
    } else {
        addCheck("File: $file", 'FAIL', 'Missing file');
    }
}

// Check File Permissions
$folders_to_check = ['uploads', 'reports', 'logs'];
foreach ($folders_to_check as $folder) {
    if (is_dir($folder)) {
        if (is_writable($folder)) {
            addCheck("Writable: $folder", 'PASS', 'Can write files');
        } else {
            addCheck("Writable: $folder", 'WARNING', 'May need chmod 755');
        }
    }
}

// Try Database Connection
try {
    require_once 'config/db.php';
    
    if ($db) {
        $version = $db->get_server_info();
        addCheck('Database Connection', 'PASS', "MySQL $version");
        
        // Check if tables exist
        $result = $db->query("SHOW TABLES FROM " . DB_NAME);
        $tables = $result->num_rows;
        if ($tables > 0) {
            addCheck('Database Tables', 'PASS', "$tables tables found");
        } else {
            addCheck('Database Tables', 'FAIL', 'No tables found - import schema');
        }
    }
} catch (Exception $e) {
    addCheck('Database Connection', 'FAIL', 'Connection error: ' . $e->getMessage());
}

// Session Support
if (function_exists('session_start')) {
    addCheck('Session Support', 'PASS', 'Sessions enabled');
} else {
    addCheck('Session Support', 'FAIL', 'Sessions not available');
}

// OpenSSL for Hashing
if (extension_loaded('openssl')) {
    addCheck('OpenSSL (Password Hashing)', 'PASS', 'Available');
} else {
    addCheck('OpenSSL (Password Hashing)', 'WARNING', 'Not loaded - use openssl_random_pseudo_bytes');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation Verification - Wi-Fi Security Audit</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #0a0e27;
            color: #ffffff;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: #1a1f3a;
            border: 1px solid #37474f;
            border-radius: 12px;
            padding: 40px;
        }
        
        h1 {
            color: #42a5f5;
            margin-bottom: 10px;
            font-size: 2rem;
        }
        
        .subtitle {
            color: #b0bec5;
            margin-bottom: 30px;
            font-size: 0.95rem;
        }
        
        .summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .summary-item {
            background: #252d47;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid;
        }
        
        .summary-item.passed {
            border-color: #4caf50;
        }
        
        .summary-item.failed {
            border-color: #d32f2f;
        }
        
        .summary-item.warnings {
            border-color: #fdd835;
        }
        
        .summary-item strong {
            display: block;
            font-size: 1.8rem;
            margin-bottom: 5px;
        }
        
        .checks {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .check-item {
            display: flex;
            align-items: center;
            padding: 12px;
            background: #252d47;
            border-radius: 6px;
            border-left: 4px solid;
        }
        
        .check-item.pass {
            border-color: #4caf50;
        }
        
        .check-item.fail {
            border-color: #d32f2f;
        }
        
        .check-item.warning {
            border-color: #fdd835;
        }
        
        .check-status {
            font-weight: 600;
            margin-right: 15px;
            min-width: 70px;
            font-size: 0.85rem;
        }
        
        .check-status.pass {
            color: #4caf50;
        }
        
        .check-status.fail {
            color: #d32f2f;
        }
        
        .check-status.warning {
            color: #fdd835;
        }
        
        .check-name {
            flex: 1;
            font-weight: 500;
        }
        
        .check-message {
            color: #b0bec5;
            font-size: 0.85rem;
        }
        
        .conclusion {
            margin-top: 30px;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .conclusion.success {
            background: rgba(76, 175, 80, 0.1);
            border: 1px solid #4caf50;
            color: #4caf50;
        }
        
        .conclusion.warning {
            background: rgba(253, 216, 53, 0.1);
            border: 1px solid #fdd835;
            color: #fdd835;
        }
        
        .conclusion.error {
            background: rgba(211, 47, 47, 0.1);
            border: 1px solid #d32f2f;
            color: #d32f2f;
        }
        
        .next-steps {
            margin-top: 20px;
            font-size: 0.9rem;
            line-height: 1.6;
        }
        
        a {
            color: #42a5f5;
            text-decoration: none;
        }
        
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Installation Verification</h1>
        <p class="subtitle">Wi-Fi Security Audit Tool - System Check</p>
        
        <div class="summary">
            <div class="summary-item passed">
                <strong><?php echo $results['passed']; ?></strong>
                Passed
            </div>
            <div class="summary-item failed">
                <strong><?php echo $results['failed']; ?></strong>
                Failed
            </div>
            <div class="summary-item warnings">
                <strong><?php echo $results['warnings']; ?></strong>
                Warnings
            </div>
        </div>
        
        <h2 style="margin: 20px 0 15px 0; font-size: 1.3rem; color: #42a5f5;">Verification Results</h2>
        
        <div class="checks">
            <?php foreach ($results['checks'] as $check): ?>
                <div class="check-item <?php echo strtolower($check['status']); ?>">
                    <span class="check-status <?php echo strtolower($check['status']); ?>">
                        <?php 
                        if ($check['status'] === 'PASS') echo '✅ PASS';
                        elseif ($check['status'] === 'FAIL') echo '❌ FAIL';
                        else echo '⚠️ WARN';
                        ?>
                    </span>
                    <div>
                        <div class="check-name"><?php echo htmlspecialchars($check['name']); ?></div>
                        <?php if ($check['message']): ?>
                            <div class="check-message"><?php echo htmlspecialchars($check['message']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if ($results['failed'] === 0 && $results['warnings'] <= 2): ?>
            <div class="conclusion success">
                <h3>✅ Installation Verified!</h3>
                <p>Your system is ready to use Wi-Fi Security Audit Tool.</p>
                <div class="next-steps">
                    <p><strong>Next Steps:</strong></p>
                    <p>1. Access the application: <a href="public/index.html">Wi-Fi Security Audit Tool</a></p>
                    <p>2. Login with default credentials (username: admin, password: admin123)</p>
                    <p>3. <strong>Change your password immediately!</strong></p>
                    <p>4. Read the <a href="README.md">README.md</a> for full documentation</p>
                </div>
            </div>
        <?php elseif ($results['failed'] === 0): ?>
            <div class="conclusion warning">
                <h3>⚠️ Installation Mostly Ready</h3>
                <p>There are some warnings to address before production use.</p>
                <div class="next-steps">
                    <p><strong>Recommendations:</strong></p>
                    <p>1. Address the warnings above (especially folder permissions)</p>
                    <p>2. Run: <code>chmod 755 uploads reports logs</code></p>
                    <p>3. Then access: <a href="public/index.html">Wi-Fi Security Audit Tool</a></p>
                    <p>4. Review the README for complete setup instructions</p>
                </div>
            </div>
        <?php else: ?>
            <div class="conclusion error">
                <h3>❌ Installation Issues Detected</h3>
                <p>Please fix the failed checks before using the application.</p>
                <div class="next-steps">
                    <p><strong>Common Solutions:</strong></p>
                    <p>1. Ensure PHP 7.4+ is installed and running</p>
                    <p>2. Import database schema: <code>mysql -u root < database/schema.sql</code></p>
                    <p>3. Update config/db.php with correct credentials</p>
                    <p>4. Create missing folders: <code>mkdir uploads reports logs</code></p>
                    <p>5. Set folder permissions: <code>chmod 755 uploads reports logs</code></p>
                    <p>6. Verify MySQL service is running</p>
                    <p>7. Check file permissions and ownership</p>
                    <p>See <a href="README.md">README.md</a> for detailed troubleshooting</p>
                </div>
            </div>
        <?php endif; ?>
        
        <hr style="margin: 30px 0; border: none; border-top: 1px solid #37474f;">
        
        <p style="text-align: center; color: #b0bec5; font-size: 0.85rem;">
            Wi-Fi Security Audit Tool v1.0.0<br>
            <a href="README.md">Documentation</a> | 
            <a href="QUICKSTART.md">Quick Start</a> | 
            <a href="PROJECT_SUMMARY.txt">Project Info</a>
        </p>
    </div>
</body>
</html>
