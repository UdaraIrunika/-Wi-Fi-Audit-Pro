<?php
/**
 * ============================================================
 * Database Configuration File
 * Wi-Fi Security Audit Application
 * ============================================================
 * 
 * SECURITY NOTE: In production, use environment variables
 * and never commit credentials to version control.
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'wifi_security_audit');
define('DB_PORT', 3306);
define('DB_CHARSET', 'utf8mb4');

// Application configuration
define('APP_NAME', 'Wi-Fi Security Audit');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development'); // 'development', 'staging', 'production'
define('APP_DEBUG', APP_ENV === 'development');

// Security configurations
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_ATTEMPT_TIMEOUT', 300); // 5 minutes
define('CSRF_TOKEN_TIMEOUT', 3600);

// Scan configurations
define('MAX_SCAN_DURATION', 300); // 5 minutes max
define('PORT_SCAN_TIMEOUT', 3); // seconds per port
define('COMMON_PORTS', [21, 22, 25, 53, 80, 110, 143, 443, 445, 3306, 3389, 8080, 8443]);

// File upload configurations
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('REPORT_DIR', __DIR__ . '/../reports/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB

// API configurations
define('API_RATE_LIMIT', 100); // requests per hour
define('API_TIMEOUT', 30); // seconds

// Email configuration (for reports)
define('SMTP_HOST', 'smtp.example.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'noreply@wifi-audit.local');
define('SMTP_PASS', '');
define('SMTP_FROM', 'noreply@wifi-audit.local');

// Logging
define('LOG_DIR', __DIR__ . '/../logs/');
define('LOG_LEVEL', APP_DEBUG ? 'DEBUG' : 'ERROR'); // DEBUG, INFO, WARNING, ERROR, CRITICAL

/**
 * Database Connection Function
 * 
 * Creates a MySQLi connection with proper error handling
 * and security settings (UTF-8, prepared statements)
 * 
 * @return mysqli|false
 */
function getDatabase() {
    static $connection = null;
    
    if ($connection === null) {
        // Enable error reporting
        error_reporting(E_ALL);
        
        // Create connection
        $connection = new mysqli(
            DB_HOST,
            DB_USER,
            DB_PASS,
            DB_NAME,
            DB_PORT
        );
        
        // Check connection
        if ($connection->connect_error) {
            error_log("Database Connection Error: " . $connection->connect_error);
            if (APP_DEBUG) {
                die("Database connection failed: " . $connection->connect_error);
            } else {
                die("Database connection failed. Please try again later.");
            }
        }
        
        // Set charset to UTF-8
        $connection->set_charset(DB_CHARSET);
        
        // Set SQL mode for security
        $connection->query("SET sql_mode='STRICT_TRANS_TABLES'");
    }
    
    return $connection;
}

/**
 * Close database connection
 */
function closeDatabase() {
    global $connection;
    if ($connection) {
        $connection->close();
    }
}

// Register shutdown function
register_shutdown_function('closeDatabase');

// Get database connection
$db = getDatabase();
