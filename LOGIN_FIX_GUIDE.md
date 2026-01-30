# Login & Registration Fix Guide

## Issues Fixed
1. **Incorrect include paths** - All API files had wrong relative paths (fixed from `../config` to `../../config`)
2. **Missing constants** - Added missing PASSWORD_MIN_LENGTH and SESSION_TIMEOUT definitions
3. **Duplicate APP_DEBUG** - Removed duplicate constant definitions
4. **Header conflicts** - Fixed double Content-Type header issues

## Testing Your Login

### Step 1: Run Diagnostic Test
Access this URL in your browser:
```
http://localhost/wifi-security-audit/test-auth.php
```

This will verify:
- ✓ File paths are correct
- ✓ Database connection works
- ✓ Tables are created
- ✓ Admin user exists
- ✓ Authentication system works

### Step 2: Default Login Credentials
```
Username: admin
Password: admin123
```

**IMPORTANT**: Change the password immediately after your first login!

### Step 3: If Login Still Fails

**Check 1: Database Import**
Make sure you imported the schema:
```bash
mysql -u root < database/schema.sql
```

**Check 2: MySQL Connection**
Verify your MySQL credentials in `config/db.php`:
- DB_HOST: localhost
- DB_USER: root
- DB_PASS: (empty or your password)
- DB_NAME: wifi_security_audit

**Check 3: Browser Console**
1. Open your browser (F12 or right-click → Inspect)
2. Go to Console tab
3. Look for error messages
4. Copy the full error and check what API response you got

**Check 4: Test API Directly**
Open this in your browser (replace with your full path):
```
http://localhost/wifi-security-audit/backend/api/auth.php?action=check_auth
```

You should see JSON response like:
```json
{
  "status": "success",
  "authenticated": false,
  "user": null
}
```

### Step 4: Common Errors

**Error: "An error occurred"**
- Check if MySQL is running
- Run test-auth.php to see detailed errors
- Check browser console (F12)

**Error: "Database connection failed"**
- MySQL service is not running
- Credentials in config/db.php are wrong
- Database doesn't exist (import schema)

**Error: "No tables found"**
- Run: `mysql -u root < database/schema.sql`

**Error: "Admin user not found"**
- Run: `mysql -u root wifi_security_audit`
- Then: `SELECT * FROM users;`
- If no users, import schema again

## File Changes Made

### 1. `/backend/api/auth.php`
- Fixed include paths: `../../config/` and `../models/`
- Fixed header handling

### 2. `/backend/api/wifi-scanner.php`
- Fixed include paths

### 3. `/backend/api/port-scanner.php`
- Fixed include paths

### 4. `/backend/api/password-analyzer.php`
- Fixed include paths

### 5. `/backend/api/report-generator.php`
- Fixed include paths

### 6. `/config/constants.php`
- Removed duplicate constants (kept in db.php)

### 7. `/public/js/main.js`
- Fixed API base path: `../backend/api/` (relative to public/)

### 8. `/database/schema.sql`
- Fixed table dependency order (scans before wifi_networks)

## Next Steps

1. **Test Authentication**: Access `/test-auth.php` and verify all checks pass
2. **Login**: Use admin / admin123
3. **Change Password**: Go to Profile → Change Password
4. **Explore App**: Try all 8 features
5. **Create Account**: Register new users via the Register tab

## Production Checklist

Before going to production:
- [ ] Change APP_DEBUG to false in config/db.php
- [ ] Change admin password
- [ ] Update DB credentials if not localhost
- [ ] Set proper folder permissions: `chmod 755 uploads/ reports/ logs/`
- [ ] Review security headers in constants.php
- [ ] Enable HTTPS
- [ ] Set up proper logging
- [ ] Backup your database regularly

## Support

If issues persist:
1. Check `/logs/` folder for error messages
2. Run test-auth.php for diagnostics
3. Check MySQL error logs
4. Review Apache/XAMPP logs
5. Ensure all files are in correct directories

---
Generated: 2026-01-30
Wi-Fi Security Audit Tool v1.0.0
