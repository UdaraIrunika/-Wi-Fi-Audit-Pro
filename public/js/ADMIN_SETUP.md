/**
 * Admin Setup Instructions
 * 
 * To enable admin access for a user:
 * 1. Update the user's role in the database to 'admin'
 * 2. User must log in with admin role
 * 3. Admin panel will automatically appear in navigation
 * 4. Access via #admin hash or click Admin nav link
 * 
 * SQL Example:
 * UPDATE users SET role = 'admin' WHERE username = 'username';
 * 
 * Admin Panel Features:
 * - Dashboard: System statistics and status
 * - Users: User management and export
 * - Activity Logs: System activity monitoring
 * - System Settings: Application configuration
 * - Security: IP blocking and alerts
 */

// Admin login flow:
// 1. User logs in via login page
// 2. Auth API returns user with role
// 3. Main.js checks if user.role === 'admin'
// 4. If admin, showAuthenticatedUI() calls initializeAdminPanel()
// 5. Admin nav becomes visible
// 6. User can navigate to admin panel via #admin hash
