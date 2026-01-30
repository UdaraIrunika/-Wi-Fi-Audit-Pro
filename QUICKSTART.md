# 🚀 Quick Start Guide - Wi-Fi Security Audit Tool

## 5-Minute Setup

### 1️⃣ Prerequisites
- XAMPP (Apache + PHP 7.4+ + MySQL)
- Web browser (Chrome, Firefox, Edge)
- Internet connection

### 2️⃣ Installation Steps

#### Step 1: Extract Project
```bash
# Place files in XAMPP htdocs
# Path: C:\XAMPP\htdocs\wifi-security-audit\
```

#### Step 2: Import Database
```bash
# Open phpMyAdmin: http://localhost/phpmyadmin
# 1. Click "Import"
# 2. Select database/schema.sql
# 3. Click "Go"

# OR via terminal:
mysql -u root -p < database/schema.sql
```

#### Step 3: Update Configuration
Edit `config/db.php` and verify:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Your MySQL password
define('DB_NAME', 'wifi_security_audit');
```

#### Step 4: Create Folders
```bash
mkdir uploads
mkdir reports
mkdir logs
chmod 755 uploads reports logs
```

#### Step 5: Access Application
```
http://localhost/wifi-security-audit/public/index.html
```

### 3️⃣ First Login

**Default Credentials:**
- Username: `admin`
- Password: `admin123`

⚠️ **CHANGE PASSWORD IMMEDIATELY!**

### 4️⃣ Common Tasks

#### Register New User
1. Click "Register" tab
2. Enter username, email, password
3. Password must be 8+ characters
4. Click "Register"

#### Start Wi-Fi Scan
1. Navigate to "Scanner" section
2. Check authorization box
3. Click "Start Wi-Fi Scan"
4. Review results

#### Scan a Port
1. Go to "Port Scan" section
2. Enter target IP (e.g., 192.168.1.1)
3. Confirm authorization
4. Click "Start Port Scan"

#### Check Password Strength
1. Go to "Password" section
2. Type a password
3. Click "Analyze Password"
4. See strength rating

#### Generate Report
1. Go to "Reports" section
2. Select a scan
3. Choose report type
4. Enter organization name
5. Click "Generate Report"

---

## 📋 Troubleshooting

### Database Error?
```
Error: "Database connection failed"

Fix:
1. Open XAMPP Control Panel
2. Start Apache and MySQL
3. Check DB credentials in config/db.php
```

### Can't Login?
```
Error: "Invalid credentials"

Fix:
1. Check username/password (default: admin/admin123)
2. Import database again
3. Check MySQL is running
```

### Files Not Found?
```
Error: "404 - File not found"

Fix:
1. Ensure folder structure matches README
2. Check file paths in config/db.php
3. Verify uploads/ and reports/ folders exist
```

### Port Scan Not Working?
```
Error: "Scan failed"

Fix:
1. Target must be on your network
2. Only scan authorized systems
3. Check firewall isn't blocking
```

---

## 🔐 Security Checklist

- [ ] Change default admin password
- [ ] Review and update DB credentials
- [ ] Set proper folder permissions (755)
- [ ] Test HTTPS in production
- [ ] Review audit logs regularly
- [ ] Keep PHP/MySQL updated
- [ ] Disable debug mode in production

---

## 📚 Learning Path

### Beginner
1. Review Wi-Fi encryption standards (Education section)
2. Scan your own Wi-Fi network
3. Check password strength
4. Read best practices guide

### Intermediate
1. Understand attack vectors (theory)
2. Scan ports on authorized devices
3. Generate security reports
4. Review findings and recommendations

### Advanced
1. Configure scanning options
2. Analyze report findings
3. Implement recommendations
4. Monitor audit logs

---

## 🎯 Next Steps

1. **Secure Your Setup**
   - Change admin password
   - Update database credentials
   - Enable HTTPS

2. **Audit Your Network**
   - Scan Wi-Fi networks
   - Check encryption standards
   - Generate reports

3. **Improve Security**
   - Follow recommendations
   - Update router firmware
   - Implement WPA3 if possible

4. **Stay Educated**
   - Review learning materials
   - Understand security concepts
   - Keep skills updated

---

## 📞 Support

**Having Issues?**

1. **Check logs/** folder for error messages
2. Review README.md for detailed documentation
3. Verify all prerequisites are installed
4. Ensure database is properly imported
5. Check file permissions

---

## ⚖️ Legal Reminder

✅ **DO:**
- Test your own networks
- Get written permission
- Use for learning
- Report vulnerabilities responsibly

❌ **DO NOT:**
- Scan others' networks
- Try to hack systems
- Bypass authentication
- Break any laws

---

**Ready to start? Access the application at:**
```
http://localhost/wifi-security-audit/public/index.html
```

**Happy learning! 🎓**

---

Last Updated: January 2024
