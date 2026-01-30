<?php
/**
 * ============================================================
 * Global Constants and Helper Functions
 * Wi-Fi Security Audit Application
 * ============================================================
 */

// Security headers for all responses
function setSecurityHeaders() {
    // Prevent clickjacking attacks
    header("X-Frame-Options: SAMEORIGIN");
    
    // Prevent MIME type sniffing
    header("X-Content-Type-Options: nosniff");
    
    // Enable XSS protection (legacy)
    header("X-XSS-Protection: 1; mode=block");
    
    // Content Security Policy (strict)
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:;");
    
    // Referrer Policy
    header("Referrer-Policy: strict-origin-when-cross-origin");
    
    // Feature Policy
    header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
    
    // Content type
    header("Content-Type: application/json; charset=utf-8");
}

/**
 * Generate CSRF Token
 * Prevents Cross-Site Request Forgery attacks
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 * 
 * @param string $token Token from request
 * @return bool True if token is valid
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize Input
 * Removes potentially dangerous characters
 * 
 * @param string $input User input
 * @return string Sanitized input
 */
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate IP Address
 * 
 * @param string $ip IP address to validate
 * @return bool True if valid IPv4 or IPv6
 */
function isValidIP($ip) {
    return filter_var($ip, FILTER_VALIDATE_IP) !== false;
}

/**
 * Validate Email
 * 
 * @param string $email Email to validate
 * @return bool True if valid email format
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate URL
 * 
 * @param string $url URL to validate
 * @return bool True if valid URL
 */
function isValidURL($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Hash Password using bcrypt
 * 
 * @param string $password Plain text password
 * @return string Hashed password
 */
function hashPassword($password) {
    // Using bcrypt with cost factor of 10 (adjustable)
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
}

/**
 * Verify Password
 * 
 * @param string $password Plain text password
 * @param string $hash Hashed password
 * @return bool True if password matches hash
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Need Password Rehash?
 * Check if password hash needs updating
 * 
 * @param string $hash Current hash
 * @return bool True if rehashing recommended
 */
function passwordNeedsRehash($hash) {
    return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 10]);
}

/**
 * Log Audit Action
 * Records user activity for security and compliance
 * 
 * @param mysqli $db Database connection
 * @param int $userId User ID (null for guests)
 * @param string $action Action name
 * @param string $resourceType Resource type
 * @param int $resourceId Resource ID
 * @param string $status success|failure|warning
 * @param array $details Additional details
 */
function logAuditAction($db, $userId, $action, $resourceType = null, $resourceId = null, $status = 'success', $details = []) {
    $ip = getClientIP();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $detailsJSON = json_encode($details);
    
    $query = "INSERT INTO audit_logs (user_id, action, resource_type, resource_id, ip_address, user_agent, status, details) 
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $db->prepare($query);
    if ($stmt) {
        $stmt->bind_param(
            "isssisss",
            $userId,
            $action,
            $resourceType,
            $resourceId,
            $ip,
            $userAgent,
            $status,
            $detailsJSON
        );
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Get Client IP Address
 * Safely retrieves client IP considering proxies
 * 
 * @return string Client IP address
 */
function getClientIP() {
    // Check for IP from shared internet
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    }
    // Check for IP passed from proxy
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    }
    // Check for remote address
    else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    
    // Validate IP
    if (!isValidIP($ip)) {
        $ip = '0.0.0.0';
    }
    
    return $ip;
}

/**
 * Analyze Password Strength
 * Educational password analysis (NO actual password storage)
 * 
 * @param string $password Password to analyze
 * @return array Analysis results
 */
function analyzePasswordStrength($password) {
    $length = strlen($password);
    $hasUppercase = preg_match('/[A-Z]/', $password);
    $hasLowercase = preg_match('/[a-z]/', $password);
    $hasNumbers = preg_match('/[0-9]/', $password);
    $hasSpecialChars = preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?\/\\|`~]/', $password);
    
    // Calculate entropy (bits of randomness)
    $characterSetSize = 0;
    if ($hasLowercase) $characterSetSize += 26;
    if ($hasUppercase) $characterSetSize += 26;
    if ($hasNumbers) $characterSetSize += 10;
    if ($hasSpecialChars) $characterSetSize += 32;
    
    $entropy = $length > 0 ? $length * log(max(1, $characterSetSize), 2) : 0;
    $entropyScore = min(100, ($entropy / 128) * 100);
    
    // Determine strength level
    if ($length < 6) {
        $strength = 'CRITICAL';
    } elseif ($length < 8 || $characterSetSize < 26) {
        $strength = 'WEAK';
    } elseif ($length < 10 || !$hasNumbers || !$hasSpecialChars) {
        $strength = 'FAIR';
    } elseif ($length < 12) {
        $strength = 'GOOD';
    } elseif ($length < 16) {
        $strength = 'STRONG';
    } else {
        $strength = 'EXCELLENT';
    }
    
    // Calculate estimated crack time (educational)
    $guessesPerSecond = 1e9; // Modern GPU
    $totalPossibilities = pow($characterSetSize, $length);
    $averageGuesses = $totalPossibilities / 2;
    $secondsToCrack = $averageGuesses / $guessesPerSecond;
    
    $crackTimeReadable = formatTime($secondsToCrack);
    
    return [
        'length' => $length,
        'has_uppercase' => (bool)$hasUppercase,
        'has_lowercase' => (bool)$hasLowercase,
        'has_numbers' => (bool)$hasNumbers,
        'has_special_chars' => (bool)$hasSpecialChars,
        'entropy' => round($entropyScore, 2),
        'strength' => $strength,
        'character_set_size' => $characterSetSize,
        'estimated_crack_time' => $crackTimeReadable,
        'recommendations' => generatePasswordRecommendations($password, $strength)
    ];
}

/**
 * Generate Password Recommendations
 * 
 * @param string $password Password to analyze
 * @param string $strength Current strength level
 * @return array Recommendations
 */
function generatePasswordRecommendations($password, $strength) {
    $recommendations = [];
    
    if (strlen($password) < 12) {
        $recommendations[] = "Increase password length to at least 12 characters";
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $recommendations[] = "Add uppercase letters (A-Z)";
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $recommendations[] = "Add lowercase letters (a-z)";
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $recommendations[] = "Add numbers (0-9)";
    }
    
    if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};:\'",.<>?\/\\|`~]/', $password)) {
        $recommendations[] = "Add special characters (!@#$%^&*)";
    }
    
    if (strlen($password) >= 16 && count($recommendations) === 0) {
        $recommendations[] = "Excellent password! Consider using a passphrase for even better security";
    }
    
    return $recommendations;
}

/**
 * Format Time (seconds to readable format)
 * 
 * @param float $seconds Seconds
 * @return string Formatted time string
 */
function formatTime($seconds) {
    if ($seconds < 1) return "Less than 1 second";
    if ($seconds < 60) return round($seconds) . " seconds";
    if ($seconds < 3600) return round($seconds / 60) . " minutes";
    if ($seconds < 86400) return round($seconds / 3600) . " hours";
    if ($seconds < 2592000) return round($seconds / 86400) . " days";
    if ($seconds < 31536000) return round($seconds / 2592000) . " months";
    if ($seconds >= 31536000) return round($seconds / 31536000) . " years";
    return "Unknown";
}

/**
 * Classify Encryption Type
 * Determines Wi-Fi encryption level and security rating
 * 
 * @param string $encryptionType Encryption type (OPEN, WEP, WPA, WPA2, WPA3)
 * @return array Classification data
 */
function classifyEncryption($encryptionType) {
    $classifications = [
        'OPEN' => [
            'name' => 'No Encryption',
            'level' => 'CRITICAL',
            'risk' => 'Extremely High',
            'description' => 'Network transmits data in plain text. Anyone can intercept traffic.',
            'recommendation' => 'Enable WPA3 or at minimum WPA2 encryption immediately'
        ],
        'WEP' => [
            'name' => 'WEP (Deprecated)',
            'level' => 'CRITICAL',
            'risk' => 'Critical',
            'description' => 'WEP encryption is broken and can be cracked in minutes.',
            'recommendation' => 'Upgrade to WPA2 or WPA3 - WEP is no longer secure'
        ],
        'WPA' => [
            'name' => 'WPA (Legacy)',
            'level' => 'WARNING',
            'risk' => 'High',
            'description' => 'WPA has known vulnerabilities. Still in use but deprecated.',
            'recommendation' => 'Upgrade to WPA2 or WPA3 for better security'
        ],
        'WPA2' => [
            'name' => 'WPA2 (Standard)',
            'level' => 'GOOD',
            'risk' => 'Low',
            'description' => 'WPA2 is the current standard and provides strong encryption.',
            'recommendation' => 'Use strong passwords (20+ characters) and update firmware regularly'
        ],
        'WPA3' => [
            'name' => 'WPA3 (Latest)',
            'level' => 'EXCELLENT',
            'risk' => 'Minimal',
            'description' => 'WPA3 is the latest standard with improved security features.',
            'recommendation' => 'Excellent choice! Ensure all devices support WPA3 for best protection'
        ],
        'UNKNOWN' => [
            'name' => 'Unknown',
            'level' => 'WARNING',
            'risk' => 'Unknown',
            'description' => 'Encryption type could not be determined.',
            'recommendation' => 'Investigate network configuration further'
        ]
    ];
    
    return $classifications[$encryptionType] ?? $classifications['UNKNOWN'];
}

/**
 * Classify Port Service Risk
 * Determines risk level based on port number
 * 
 * @param int $port Port number
 * @param string $status Port status (open, closed, filtered)
 * @return string Risk level
 */
function classifyPortRisk($port, $status = 'open') {
    if ($status !== 'open') {
        return 'LOW'; // Closed or filtered ports are low risk
    }
    
    $criticalPorts = [
        23,    // Telnet - unencrypted
        21,    // FTP - unencrypted
        69,    // TFTP - unencrypted
        135,   // RPC
        139,   // NetBIOS
        445,   // SMB
        3389   // RDP
    ];
    
    $warningPorts = [
        22,    // SSH
        80,    // HTTP
        3306,  // MySQL
        5432,  // PostgreSQL
        5984   // CouchDB
    ];
    
    if (in_array($port, $criticalPorts)) {
        return 'CRITICAL';
    } elseif (in_array($port, $warningPorts)) {
        return 'MEDIUM';
    } else {
        return 'LOW';
    }
}

/**
 * Rate Limit Check
 * Prevent abuse by limiting requests per IP
 * 
 * @param mysqli $db Database connection
 * @param string $identifier Unique identifier (user_id or IP)
 * @param int $limit Max requests per hour
 * @return bool True if limit exceeded
 */
function isRateLimited($db, $identifier, $limit = API_RATE_LIMIT) {
    $one_hour_ago = date('Y-m-d H:i:s', time() - 3600);
    
    $query = "SELECT COUNT(*) as count FROM audit_logs 
              WHERE (user_id = ? OR ip_address = ?) 
              AND created_at > ?";
    
    $stmt = $db->prepare($query);
    if (!$stmt) {
        return false; // If query fails, don't block
    }
    
    $stmt->bind_param("iss", $identifier, $identifier, $one_hour_ago);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['count'] >= $limit;
}

/**
 * Log to File
 * Security-focused logging with rotation
 * 
 * @param string $level Log level (DEBUG, INFO, WARNING, ERROR, CRITICAL)
 * @param string $message Log message
 * @param array $context Additional context
 */
function logToFile($level, $message, $context = []) {
    if (!defined('LOG_DIR') || !defined('LOG_LEVEL')) {
        return;
    }
    
    $levels = ['DEBUG' => 0, 'INFO' => 1, 'WARNING' => 2, 'ERROR' => 3, 'CRITICAL' => 4];
    $currentLevel = $levels[LOG_LEVEL] ?? 1;
    $messageLevel = $levels[$level] ?? 1;
    
    // Only log if message level meets minimum threshold
    if ($messageLevel < $currentLevel) {
        return;
    }
    
    if (!is_dir(LOG_DIR)) {
        mkdir(LOG_DIR, 0755, true);
    }
    
    $logFile = LOG_DIR . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' | ' . json_encode($context) : '';
    $logMessage = "[$timestamp] [$level] $message$contextStr\n";
    
    error_log($logMessage, 3, $logFile);
}

/**
 * Check if API request is valid
 * Validates API key and other security checks
 * 
 * @param mysqli $db Database connection
 * @return array|bool Array with status and message or false on success
 */
function validateAPIRequest($db) {
    // Check API key header
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
    
    if (empty($apiKey)) {
        return [
            'status' => 'error',
            'code' => 'MISSING_API_KEY',
            'message' => 'API key not provided'
        ];
    }
    
    // Check rate limit
    $ip = getClientIP();
    if (isRateLimited($db, $ip, API_RATE_LIMIT)) {
        return [
            'status' => 'error',
            'code' => 'RATE_LIMIT_EXCEEDED',
            'message' => 'Too many requests. Please try again later.'
        ];
    }
    
    return true;
}

/**
 * Send JSON Response
 * Standardized API response format
 * 
 * @param string $status success|error|warning
 * @param string $message Response message
 * @param array $data Additional data
 * @param int $httpCode HTTP status code
 */
function sendJSONResponse($status, $message, $data = [], $httpCode = 200) {
    setSecurityHeaders();
    http_response_code($httpCode);
    
    $response = [
        'status' => $status,
        'message' => $message,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s'),
        'version' => APP_VERSION
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit();
}
