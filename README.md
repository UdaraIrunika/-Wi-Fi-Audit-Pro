<<<<<<< HEAD
# Wi-Fi Security Audit Tool
## Legal & Ethical Security Testing Platform

[![License](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![Version](https://img.shields.io/badge/Version-1.0.0-green.svg)]()
[![PHP](https://img.shields.io/badge/PHP-7.4+-blue.svg)]()
[![MySQL](https://img.shields.io/badge/MySQL-5.7+-blue.svg)]()

---

## ⚖️ LEGAL & ETHICAL DISCLAIMER

**⚠️ IMPORTANT LEGAL NOTICE**

This application is designed **EXCLUSIVELY** for:
- ✅ Educational purposes
- ✅ Authorized security testing
- ✅ Networks/systems you own
- ✅ Systems with explicit written permission

**STRICTLY PROHIBITED:**
- ❌ Unauthorized network scanning
- ❌ Unauthorized port scanning
- ❌ Unauthorized access attempts
- ❌ Any form of hacking or cracking

**LEGAL CONSEQUENCES:**
Unauthorized access to computer systems violates the Computer Fraud and Abuse Act (CFAA) in the USA and similar laws worldwide. Penalties include substantial fines and criminal prosecution.

**By using this tool, you acknowledge and agree that you will only use it for authorized, legal purposes.**

---

## 🎯 Overview

Wi-Fi Security Audit Pro is a comprehensive, legal, and educational security testing platform that helps organizations and individuals understand and improve their Wi-Fi network security posture.

### Core Features

#### 1. **Wi-Fi Network Scanner** 📶
- Detects available Wi-Fi networks
- Analyzes encryption standards (OPEN, WEP, WPA, WPA2, WPA3)
- Displays signal strength and channel information
- Marks insecure networks with visual warnings
- Educational tooltips explaining security risks

#### 2. **Port Scanner** 🔍
- Scans common ports on authorized targets
- Tests ports: 21, 22, 80, 443, 3306, 3389, and more
- Shows port status: Open/Closed/Filtered
- Risk assessment for each open port
- **Authorization confirmation required**

#### 3. **Password Security Analyzer** 🔐
- Real-time password strength analysis
- Entropy calculation
- Character set complexity check
- Estimated crack time (educational)
- Personalized recommendations
- **Passwords NEVER stored or transmitted**

#### 4. **Educational Content** 📚
- Wi-Fi encryption standards explained
- Attack vector education (theory only)
- Security best practices guide
- Visual diagrams and flowcharts
- No executable attack code

#### 5. **Report Generator** 📊
- Generate comprehensive security audit reports
- Executive summary format
- Detailed findings and recommendations
- Risk assessment and ratings
- Export as HTML/JSON

#### 6. **Admin Dashboard** 📈
- Scan history and statistics
- User activity logs
- Account management
- Password change functionality

---

## 🛠️ Installation

### Requirements
- PHP 7.4+
- MySQL 5.7+
- Apache with mod_rewrite
- XAMPP (recommended for development)

### Step 1: Extract Files
```bash
git clone https://github.com/yourrepo/wifi-security-audit.git
cd wifi-security-audit
```

### Step 2: Create Database
```bash
mysql -u root -p < database/schema.sql
```

### Step 3: Configure Database
Edit `config/db.php` and update credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'wifi_security_audit');
```

### Step 4: Set Permissions
```bash
chmod 755 uploads/
chmod 755 reports/
chmod 755 logs/
```

### Step 5: Create .env (Optional)
Copy `.env.example` to `.env` for environment-specific settings:
```bash
cp .env.example .env
```

### Step 6: Access Application
```
http://localhost/wifi-security-audit/public/index.html
```

### Default Login
- **Username:** admin
- **Password:** admin123
- **⚠️ CHANGE THIS IMMEDIATELY IN PRODUCTION**

---

## 📁 Project Structure

```
wifi-security-audit/
├── config/
│   ├── db.php                 # Database configuration
│   └── constants.php          # Global constants & helpers
├── public/
│   ├── index.html            # Main application
│   ├── css/
│   │   └── style.css         # Dark theme styling
│   └── js/
│       ├── main.js           # Core app logic
│       ├── scanner.js        # Wi-Fi scanner
│       ├── port-scanner.js   # Port scanning
│       ├── password-analyzer.js
│       └── report-generator.js
├── backend/
│   ├── api/
│   │   ├── auth.php          # Authentication
│   │   ├── wifi-scanner.php  # Wi-Fi scanning API
│   │   ├── port-scanner.php  # Port scanning API
│   │   ├── password-analyzer.php
│   │   └── report-generator.php
│   └── models/
│       ├── User.php          # User management
│       ├── Scan.php          # Scan operations
│       └── Report.php        # Report generation
├── database/
│   └── schema.sql            # MySQL schema
├── uploads/                  # Uploaded files
├── reports/                  # Generated reports
├── logs/                     # Application logs
├── .env.example              # Environment variables
└── README.md                 # This file
```

---

## 🔐 Security Features

### Input Validation
- All user inputs sanitized and escaped
- SQL prepared statements prevent SQL injection
- CSRF token protection on all forms

### Password Security
- bcrypt hashing with cost factor of 10
- Automatic password rehashing check
- Secure password change functionality

### Session Management
- Secure PHP sessions
- Session timeout (1 hour default)
- IP address logging

### Audit Logging
- All user actions logged
- Timestamp and IP recording
- Search capability for compliance

### Data Protection
- HTTPS recommended in production
- Sensitive headers set (X-Frame-Options, CSP, etc.)
- No passwords stored or transmitted
- Encrypted database connections

---

## 🎓 Usage Guide

### 1. User Registration & Login

```bash
# Register new account
1. Click "Register" tab
2. Enter username, email, password
3. Password must be 8+ characters

# Login
1. Enter username/email and password
2. Access authenticated features
```

### 2. Wi-Fi Network Scanning

```bash
# Start Scan
1. Navigate to "Scanner" section
2. Confirm authorization checkbox
3. Click "Start Wi-Fi Scan"
4. Review detected networks and encryption types
5. Note networks with CRITICAL or WARNING status

# Understanding Results
- OPEN/WEP = CRITICAL - Use WPA3 or WPA2
- WPA = WARNING - Consider upgrade
- WPA2 = GOOD - Current standard
- WPA3 = EXCELLENT - Latest standard
```

### 3. Port Scanning (Authorized Targets Only)

```bash
# Start Port Scan
1. Navigate to "Port Scan" section
2. Enter target IP or hostname (you must own/have permission)
3. Confirm authorization checkbox
4. Click "Start Port Scan"
5. Review results and risk levels

# Important: Only scan systems you own or have written permission to test!
```

### 4. Password Analysis

```bash
# Analyze Password
1. Go to "Password" section
2. Enter password in text field
3. Click "Analyze Password"
4. Review strength and recommendations

# Note: Password is analyzed locally, never sent to server
```

### 5. Generate Reports

```bash
# Create Report
1. Go to "Reports" section
2. Select previous scan from dropdown
3. Choose report type
4. Enter organization name
5. Click "Generate Report"
6. View or download report
```

---

## 🔧 API Endpoints

### Authentication
```
POST /backend/api/auth.php?action=login
POST /backend/api/auth.php?action=register
POST /backend/api/auth.php?action=logout
GET  /backend/api/auth.php?action=check_auth
```

### Wi-Fi Scanner
```
POST /backend/api/wifi-scanner.php?action=start
GET  /backend/api/wifi-scanner.php?action=history
GET  /backend/api/wifi-scanner.php?action=results&scan_id=1
```

### Port Scanner
```
POST /backend/api/port-scanner.php?action=start
GET  /backend/api/port-scanner.php?action=results&scan_id=1
```

### Password Analyzer
```
POST /backend/api/password-analyzer.php?action=analyze
GET  /backend/api/password-analyzer.php?action=tips
```

### Report Generator
```
POST /backend/api/report-generator.php?action=generate
GET  /backend/api/report-generator.php?action=list
GET  /backend/api/report-generator.php?action=get&id=1
GET  /backend/api/report-generator.php?action=download&id=1
```

---

## 📊 Database Schema

### Users Table
- Stores user accounts with bcrypt hashed passwords
- Tracks last login and account status
- Two-factor authentication support

### Scans Table
- Records all scanning activities
- Tracks scan type, duration, and results
- Authorization confirmation logging

### Wi-Fi Networks Table
- Detected networks with encryption analysis
- Signal strength and security level classification
- SSID, BSSID, and channel information

### Port Scans Table
- Port status and service information
- Risk level classification
- Response time metrics

### Reports Table
- Generated security audit reports
- Findings, recommendations, risk assessments
- Export in HTML/JSON/PDF formats

---

## 🎨 Theming

The application features a **dark cyber-security theme** with:
- Dark background (#0a0e27)
- Blue accent colors (#1976d2)
- Status indicators (🔴 Critical, 🟠 Warning, 🟢 Good)
- Responsive design (desktop, tablet, mobile)
- High contrast for accessibility

### Customizing Theme
Edit `/public/css/style.css`:
```css
:root {
    --primary: #1976d2;           /* Primary color */
    --danger: #d32f2f;            /* Warning/Critical color */
    --success: #388e3c;           /* Good/Success color */
    --background: #0a0e27;        /* Main background */
}
```

---

## 📚 Educational Content

The platform includes educational modules on:

1. **Wi-Fi Encryption Standards**
   - OPEN (None) - Risks
   - WEP - Deprecated, broken
   - WPA - Legacy, vulnerabilities
   - WPA2 - Current standard
   - WPA3 - Latest, enhanced security

2. **Attack Vectors (Theory Only)**
   - Man-in-the-Middle
   - Evil Twin Networks
   - Packet Sniffing
   - Dictionary Attacks
   - Brute Force (educational concept)

3. **Security Best Practices**
   - Strong password creation
   - Network segmentation
   - Firewall configuration
   - Regular updates and patches
   - Access control lists

---

## 🚀 Production Deployment

### Security Checklist
- [ ] Change default admin password
- [ ] Update database credentials
- [ ] Enable HTTPS/SSL certificate
- [ ] Set appropriate file permissions
- [ ] Disable debug mode (APP_ENV = production)
- [ ] Configure email for reports
- [ ] Set up automated backups
- [ ] Review and adjust rate limits
- [ ] Enable Web Application Firewall
- [ ] Monitor logs regularly

### Environment Configuration
```php
// config/db.php
define('APP_ENV', 'production');    // Set to production
define('APP_DEBUG', false);         // Disable debugging
```

### Recommended Web Server Settings
```apache
# .htaccess
Header set X-Frame-Options "SAMEORIGIN"
Header set X-Content-Type-Options "nosniff"
Header set X-XSS-Protection "1; mode=block"
Header set Content-Security-Policy "default-src 'self'"

RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php?/$1 [QSA,L]
```

---

## 🐛 Troubleshooting

### Database Connection Failed
```
Error: Database connection failed
Solution: Check db.php credentials and MySQL service
```

### Session Not Working
```
Error: Not authenticated
Solution: Ensure sessions directory is writable, check PHP session settings
```

### Port Scan Returns No Results
```
Error: Ports not responding
Solution: Verify target is reachable, check firewall rules
```

### Report Not Generating
```
Error: Report generation failed
Solution: Check reports/ folder permissions, ensure sufficient disk space
```

---

## 📖 Resources

### Security Resources
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [NIST Cybersecurity Framework](https://www.nist.gov/cyberframework)
- [CIS Benchmarks](https://www.cisecurity.org/benchmark/)
- [Wi-Fi Alliance Security](https://www.wi-fi.org/security)

### PHP Security
- [PHP Security Handbook](https://phptherightway.com/)
- [OWASP PHP Top 10](https://owasp.org/www-project-top-ten/2021/)

### Legal References
- [Computer Fraud and Abuse Act (CFAA)](https://en.wikipedia.org/wiki/Computer_Fraud_and_Abuse_Act)
- [CFAA Penalties](https://www.law.com/topics/computer-fraud-and-abuse-act)
- [Responsible Disclosure](https://en.wikipedia.org/wiki/Responsible_disclosure)

---

## 📝 License

This project is licensed under the MIT License - see LICENSE file for details.

**Terms:**
- Use only for authorized testing
- No warranty provided
- No liability accepted
- Must comply with local laws

---

## 👥 Contributing

Contributions are welcome! Please ensure:
1. Code follows security best practices
2. No actual hacking functionality
3. Educational focus maintained
4. Documentation updated
5. Tests included for new features

### Reporting Security Issues
Please do not open public issues for security vulnerabilities. Email: uiindustryprivetlimited@gmail.com

---

## 🙏 Acknowledgments

This tool was created with security education and ethical hacking in mind. Thanks to the cybersecurity community for inspiration and best practices.

---

## 📞 Support

For issues, questions, or suggestions:
- **Documentation:** See `/docs` directory
- **Issues:** GitHub Issues (authorized access only)
- **Email:** uiindustryprivetlimited@gmail.com

---

**Remember:** *Great power requires great responsibility. Use this tool ethically and legally.*

---

**Last Updated:** January 2024
**Version:** 1.0.0
**Status:** Production Ready
=======
# -Wi-Fi-Audit-Pro
⚠️ Legal &amp; Ethical Notice: This application is designed for authorized security testing ONLY. Unauthorized access, scanning, or attacks are ILLEGAL. You must have explicit permission before scanning any network or system.
>>>>>>> c786b1142e0a54c8ead9b76095cd16e6004e0751
