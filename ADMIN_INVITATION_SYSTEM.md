# Admin Invitation System - Complete Guide

## Overview

The Admin Invitation System is a secure mechanism that allows existing administrators to invite external users to register as new administrators. This system prevents unauthorized admin registrations while maintaining control over who can become an administrator.

---

## Key Features

### ✅ Security Features
- **Token-Based Invitations**: Each invitation has a unique, secure token
- **Token Expiration**: Invitations automatically expire (default: 7 days)
- **One-Time Use**: Each token can only be used once
- **IP Tracking**: System tracks IP addresses for invitations and usage
- **Revocation**: Administrators can revoke pending invitations at any time
- **Audit Logging**: All invitation activities are logged

### 🎯 Admin Controls
- Create invitations for specific emails
- Set custom expiration periods (1-90 days)
- Add notes about why the person is being invited
- Monitor invitation status (pending/accepted/revoked/expired)
- Revoke pending invitations
- View who accepted invitations and when

### 👤 User Experience
- Clean, branded registration page for invited users
- Password strength indicator
- Email pre-filled from invitation
- Legal/ethical agreement acknowledgment
- Real-time validation and error messages

---

## Database Schema

### `admin_invitations` Table

```sql
CREATE TABLE IF NOT EXISTS admin_invitations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invitation_token VARCHAR(255) UNIQUE NOT NULL,
    invited_by INT NOT NULL,
    email VARCHAR(100),
    full_name VARCHAR(255),
    status ENUM('pending', 'accepted', 'expired', 'revoked') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    accepted_at TIMESTAMP NULL,
    accepted_by VARCHAR(100),
    ip_address_created VARCHAR(45),
    ip_address_used VARCHAR(45),
    notes TEXT,
    INDEX idx_token (invitation_token),
    INDEX idx_status (status),
    INDEX idx_expires (expires_at),
    INDEX idx_invited_by (invited_by),
    FOREIGN KEY (invited_by) REFERENCES users(id) ON DELETE CASCADE
);
```

---

## Setup Instructions

### 1. Add Table to Database

Run the SQL migration:

```sql
-- From file: database/add_admin_invitations.sql
CREATE TABLE IF NOT EXISTS admin_invitations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invitation_token VARCHAR(255) UNIQUE NOT NULL,
    ...
);
```

Or execute in phpMyAdmin:
1. Go to `wifi_security_audit` database
2. Click "SQL" tab
3. Paste the content from `database/add_admin_invitations.sql`
4. Click "Go"

### 2. Files Created/Modified

**New Files:**
- `backend/api/invitations.php` - API endpoints for invitations
- `admin-register.html` - Registration page for invited users
- `database/add_admin_invitations.sql` - Database migration

**Modified Files:**
- `public/index.html` - Added "Invite Admins" tab to admin panel
- `public/js/admin.js` - Added invitation management functions
- `public/css/style.css` - Already has necessary styling

### 3. Verify Installation

1. Log in as an admin user
2. Go to "⚙️ Admin" in navigation
3. Click "👥 Invite Admins" tab
4. You should see the invitation form

---

## API Endpoints

### Base URL
`backend/api/invitations.php`

All endpoints require authentication (valid session).

### 1. Create Invitation

**Endpoint:** `?action=create_invitation`  
**Method:** POST  
**Required Role:** admin

**Parameters:**
```json
{
  "email": "newadmin@example.com",
  "full_name": "John Doe",
  "notes": "New security team member",
  "expiry_days": 7,
  "base_url": "http://localhost/ALL_PROJECTS/WIFI-BRUCE-FROCE"
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Invitation created successfully",
  "token": "a1b2c3d4...",
  "invitation_link": "http://localhost/.../admin-register.html?token=a1b2c3d4...",
  "expires_at": "2026-02-06 10:30:00",
  "email": "newadmin@example.com"
}
```

### 2. Get Invitations

**Endpoint:** `?action=get_invitations`  
**Method:** GET  
**Required Role:** admin

**Response:**
```json
{
  "status": "success",
  "invitations": [
    {
      "id": 1,
      "email": "admin@example.com",
      "full_name": "John Doe",
      "status": "pending",
      "created_at": "2026-01-30 10:00:00",
      "expires_at": "2026-02-06 10:00:00",
      "accepted_at": null,
      "accepted_by": null,
      "notes": "New team member"
    }
  ],
  "count": 1
}
```

### 3. Verify Token

**Endpoint:** `?action=verify_token&token=TOKEN`  
**Method:** GET  
**Required Role:** None (public)

**Response:**
```json
{
  "status": "success",
  "valid": true,
  "email": "newadmin@example.com",
  "full_name": "John Doe"
}
```

**Error Response:**
```json
{
  "status": "error",
  "message": "Invalid invitation token" | "Invitation has expired" | "Invitation already used"
}
```

### 4. Register with Token

**Endpoint:** `?action=register_with_token`  
**Method:** POST  
**Required Role:** None (public)

**Parameters:**
```json
{
  "token": "a1b2c3d4...",
  "username": "johndoe",
  "password": "SecurePassword123!",
  "confirm_password": "SecurePassword123!"
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Admin account created successfully",
  "user_id": 42,
  "username": "johndoe"
}
```

### 5. Revoke Invitation

**Endpoint:** `?action=revoke_invitation`  
**Method:** POST  
**Required Role:** admin

**Parameters:**
```json
{
  "invitation_id": 1
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Invitation revoked"
}
```

---

## Admin Panel Usage

### Creating an Invitation

1. **Access Admin Panel**
   - Log in as an admin
   - Click "⚙️ Admin" in navigation
   - Click "👥 Invite Admins" tab

2. **Fill Form**
   - **Email Address** (required): email@example.com
   - **Full Name** (optional): John Doe
   - **Reason/Notes** (optional): Why inviting this person
   - **Expiration** (optional): Default 7 days, 1-90 range

3. **Generate Link**
   - Click "🔗 Generate Invitation Link"
   - A success message appears with the link
   - Click "📋 Copy" to copy to clipboard

4. **Share Link**
   - Send via email, Slack, Teams, etc.
   - **Important**: Use secure channel only
   - Include context/instructions

### Managing Invitations

**View Status:**
- Pending: Invitation not yet used
- Accepted: Person registered with this invite
- Revoked: Invitation was canceled
- Expired: Expiration date passed (automatic)

**Revoke Invitation:**
- Click "Revoke" button on pending invitation
- Confirmation popup appears
- Person can no longer register with that link

---

## User Registration Flow

### Step 1: User Receives Link

```
Email: "You've been invited to become an admin"
Link: https://yourdomain.com/admin-register.html?token=abc123def456
```

### Step 2: User Opens Link

1. Opens invitation link in browser
2. System validates token:
   - Checks if token exists
   - Checks if token is still pending
   - Checks if not expired
3. Email and name pre-populated (if provided)

### Step 3: User Creates Account

1. Enters desired username (3-50 chars)
2. Enters password (min 8 chars)
3. Confirms password
4. Checks "I understand legal responsibilities"
5. Clicks "Create Admin Account"

### Step 4: Account Created

1. System validates all data
2. Creates admin user in `users` table
3. Marks invitation as accepted
4. Logs action in `audit_logs`
5. User redirected to login page
6. User can now log in as admin

---

## Security Considerations

### ✅ Implemented Security

1. **Token Security**
   - 32-byte random tokens (256-bit entropy)
   - Unique tokens per invitation
   - Stored in database, not transmitted insecurely

2. **Authentication**
   - Only admins can create invitations
   - Session required for all admin operations
   - Backend verifies role on every request

3. **Validation**
   - Email format validation
   - Username uniqueness check
   - Password strength requirements (8+ chars)
   - CSRF token protection (via session)

4. **Audit Trail**
   - All invitations logged
   - IP addresses tracked
   - Acceptance recorded with username

5. **Expiration**
   - Tokens expire automatically
   - Default 7 days (configurable 1-90)
   - Expired tokens cannot be used

### 🔒 Best Practices

**For Administrators:**
1. Only invite trusted individuals
2. Use secure channels to share links
3. Set shorter expiration for sensitive invitations
4. Monitor invitations regularly
5. Revoke unused invitations
6. Document reason for each invitation

**For Invitees:**
1. Don't share invitation links publicly
2. Create strong password (8+ chars, mixed case, numbers, special)
3. Only accept invitations you expect
4. Register immediately after receiving

---

## Database Queries

### Find All Pending Invitations

```sql
SELECT * FROM admin_invitations 
WHERE status = 'pending' 
AND expires_at > NOW()
ORDER BY created_at DESC;
```

### Find Expired Invitations

```sql
SELECT * FROM admin_invitations 
WHERE expires_at < NOW() 
AND status = 'pending';
```

### Get Invitations Created by Admin

```sql
SELECT i.*, u.username 
FROM admin_invitations i
JOIN users u ON i.invited_by = u.id
WHERE i.invited_by = ?
ORDER BY i.created_at DESC;
```

### Mark Expired Invitations

```sql
UPDATE admin_invitations 
SET status = 'expired' 
WHERE status = 'pending' 
AND expires_at < NOW();
```

---

## Troubleshooting

### Problem: "Invalid invitation token"

**Causes:**
- Token doesn't exist in database
- User copied link incorrectly
- Token was revoked

**Solution:**
- Ask admin to create new invitation
- Share link again carefully
- Check for typos in link

### Problem: "Invitation has expired"

**Causes:**
- Expiration date has passed
- Too much time since invitation created

**Solution:**
- Ask admin to create new invitation
- Admin can set longer expiration (up to 90 days)

### Problem: "Invitation already used"

**Causes:**
- Someone already registered with this token
- Or invitation was accepted

**Solution:**
- Contact admin
- Ask for new invitation
- Previous registration is active

### Problem: "Username already exists"

**Causes:**
- Desired username taken
- User tried to register twice

**Solution:**
- During registration, choose different username
- Contact admin if account already created

### Problem: "Invalid or expired invitation" on page load

**Causes:**
- No token in URL
- Invalid token format
- Token not found in database

**Solution:**
- Check URL in address bar
- Request new invitation from admin
- Verify full link was copied

---

## Examples

### Example 1: Inviting a New Security Team Member

```
Admin creates invitation:
- Email: james.smith@company.com
- Full Name: James Smith
- Notes: New security team member, will handle port scanning
- Expiry: 7 days

Generated link: 
https://audit.company.com/admin-register.html?token=x9k2m7p4...

Admin sends via secure Slack:
"Hey James, welcome to the team! Click here to set up your admin account: [link]. You have 7 days to complete registration."

James clicks link → Sees pre-filled email
James enters:
- Username: jsmith
- Password: MySecurePass123!
- Accepts agreement

System creates admin user "jsmith"
Admin dashboard now shows "jsmith" accepted the invitation
James can log in immediately as admin
```

### Example 2: Revoking an Unused Invitation

```
Admin realizes invited person won't be joining team
Admin goes to "Invite Admins" tab
Sees pending invitation for: sarah.johnson@oldcompany.com
Clicks "Revoke"

Confirmation: "Are you sure?"
Admin clicks "Yes"

Sarah's invitation link no longer works
If she tries to open it: "Invitation has been revoked"
```

---

## API Response Examples

### Successful Invitation Creation

```bash
curl -X POST http://localhost/backend/api/invitations.php?action=create_invitation \
  -d "email=admin@example.com" \
  -d "full_name=John Admin" \
  -d "notes=Senior security engineer" \
  -d "expiry_days=14" \
  -b "PHPSESSID=abc123..."

Response:
{
  "status": "success",
  "invitation_link": "http://localhost/admin-register.html?token=a1b2c3...",
  "expires_at": "2026-02-13 10:30:00"
}
```

### Failed Token Verification

```bash
curl "http://localhost/backend/api/invitations.php?action=verify_token&token=invalid_token"

Response:
{
  "status": "error",
  "message": "Invalid invitation token"
}
```

---

## Summary

The Admin Invitation System provides:

✅ **Security**: Token-based, one-time use, expiring  
✅ **Control**: Only admins can create, revoke, and manage  
✅ **Audit**: Complete logging of all invitations  
✅ **User Experience**: Clean, intuitive registration page  
✅ **Flexibility**: Customizable expiration periods  
✅ **Accountability**: IP tracking and acceptance records  

This system ensures that only authorized individuals can become administrators while maintaining a smooth onboarding experience.
