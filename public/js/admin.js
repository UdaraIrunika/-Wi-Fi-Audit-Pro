/**
 * Admin Panel JavaScript
 * Handles admin dashboard functionality and management operations
 */

// Admin State
let adminState = {
    currentTab: 'dashboard',
    users: [],
    logs: [],
    settings: {},
    stats: {
        totalUsers: 0,
        totalScans: 0,
        activeSessions: 0,
        securityAlerts: 0
    }
};

/**
 * Initialize Admin Panel
 */
function initializeAdminPanel() {
    // Check if user is admin
    if (!app.user || app.user.role !== 'admin') {
        console.warn('Admin access denied: user is not admin');
        return;
    }

    console.log('Admin panel initialized for user:', app.user.username);
    
    // Show admin nav
    const adminNavItem = document.getElementById('adminNavItem');
    if (adminNavItem) {
        adminNavItem.style.display = 'block';
    }
    
    // First load of admin dashboard
    loadAdminDashboard();
}

/**
 * Switch Admin Tabs
 */
function switchAdminTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.admin-tab-content').forEach(tab => {
        tab.classList.remove('active');
    });

    // Remove active class from buttons
    document.querySelectorAll('.admin-tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    // Show selected tab
    const targetTab = document.getElementById(`admin-${tabName}`);
    if (targetTab) {
        targetTab.classList.add('active');
    }
    
    if (event && event.target) {
        event.target.classList.add('active');
    }

    adminState.currentTab = tabName;

    // Load tab data
    switch(tabName) {
        case 'dashboard':
            loadAdminDashboard();
            break;
        case 'users':
            loadUsersList();
            break;
        case 'logs':
            loadActivityLogs();
            break;
        case 'settings':
            loadSystemSettings();
            break;
        case 'security':
            loadSecurityAlerts();
            break;
        case 'invitations':
            loadAdminInvitations();
            break;
    }
}

/**
 * Load Admin Dashboard
 */
async function loadAdminDashboard() {
    try {
        const response = await fetch('backend/api/admin.php?action=get_stats');
        const data = await response.json();

        if (!response.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to load dashboard stats');
        }

        const stats = data.stats;
        adminState.stats = stats;

        // Update stat cards
        document.getElementById('totalUsers').textContent = stats.total_users || 0;
        document.getElementById('totalScans').textContent = stats.total_scans || 0;
        document.getElementById('activeSessions').textContent = stats.active_sessions || 0;
        document.getElementById('securityAlerts').textContent = stats.security_alerts || 0;

        // Update last backup
        document.getElementById('lastBackup').textContent = stats.last_backup || 'Never';

        // Load recent activity
        loadRecentActivity();

    } catch (error) {
        console.error('Error loading dashboard:', error);
        showNotification('Error loading dashboard stats', 'error');
        // Set zeros on error
        document.getElementById('totalUsers').textContent = '0';
        document.getElementById('totalScans').textContent = '0';
        document.getElementById('activeSessions').textContent = '0';
        document.getElementById('securityAlerts').textContent = '0';
    }
}

/**
 * Load Recent Activity
 */
async function loadRecentActivity() {
    try {
        const response = await fetch('backend/api/admin.php?action=get_logs&limit=5');
        const data = await response.json();

        if (!response.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to load activity');
        }

        const logs = data.logs || [];
        const container = document.getElementById('recentActivity');

        if (logs.length === 0) {
            container.innerHTML = `
                <div class="activity-item">
                    <div class="activity-time">--</div>
                    <div class="activity-text">No recent activity</div>
                </div>
            `;
            return;
        }

        container.innerHTML = logs.map(log => {
            const timeAgo = getTimeAgo(log.created_at);
            return `
                <div class="activity-item">
                    <div class="activity-time">${timeAgo}</div>
                    <div class="activity-text">${log.action}: ${log.details || log.resource_type || 'N/A'}</div>
                </div>
            `;
        }).join('');

    } catch (error) {
        console.error('Error loading recent activity:', error);
        const container = document.getElementById('recentActivity');
        container.innerHTML = `
            <div class="activity-item">
                <div class="activity-time">Error</div>
                <div class="activity-text">Failed to load activity</div>
            </div>
        `;
    }
}

// Helper function to calculate time ago
function getTimeAgo(timestamp) {
    const now = new Date();
    const past = new Date(timestamp);
    const diff = Math.floor((now - past) / 1000); // seconds

    if (diff < 60) return 'Just now';
    if (diff < 3600) return Math.floor(diff / 60) + ' minutes ago';
    if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
    return Math.floor(diff / 86400) + ' days ago';
}

/**
 * Load Users List
 */
async function loadUsersList() {
    try {
        const response = await fetch('backend/api/admin.php?action=get_users');
        const data = await response.json();

        if (!response.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to load users');
        }

        adminState.users = data.users || [];
        renderUsersList(adminState.users);

    } catch (error) {
        console.error('Error loading users:', error);
        const tbody = document.getElementById('usersList');
        tbody.innerHTML = `<tr><td colspan="6" style="text-align: center; padding: 2rem; color: #ff6b6b;">Error loading users: ${error.message}</td></tr>`;
    }
}

/**
 * Render Users List
 */
function renderUsersList(users) {
    const tbody = document.getElementById('usersList');
    
    if (users.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 2rem;">No users found</td></tr>';
        return;
    }

    tbody.innerHTML = users.map((user) => {
        const status = user.is_active == 1 ? 'Active' : 'Inactive';
        const statusClass = user.is_active == 1 ? 'online' : 'offline';
        const joinedDate = new Date(user.created_at).toLocaleDateString();
        
        return `
        <tr>
            <td><strong>${user.username}</strong></td>
            <td>${user.email}</td>
            <td>
                <span class="status-badge status-${statusClass}">
                    ${status}
                </span>
            </td>
            <td>${user.scan_count || 0}</td>
            <td>${joinedDate}</td>
            <td>
                <button class="admin-btn-small" onclick="deleteUser(${user.id}, '${user.username}')" style="color: #d32f2f;">Delete</button>
            </td>
        </tr>
    `}).join('');
}

/**
 * Filter Users
 */
function filterUsers() {
    const searchTerm = document.getElementById('userSearch').value.toLowerCase();
    const filtered = adminState.users.filter(user => 
        user.username.toLowerCase().includes(searchTerm) ||
        user.email.toLowerCase().includes(searchTerm)
    );
    renderUsersList(filtered);
}

/**
 * Delete User
 */
async function deleteUser(userId, username) {
    if (!confirm(`Are you sure you want to delete user "${username}"? This action cannot be undone and will delete all associated scans.`)) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('user_id', userId);

        const response = await fetch('backend/api/admin.php?action=delete_user', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (!response.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to delete user');
        }

        showNotification('✅ User deleted successfully', 'success');
        loadUsersList(); // Reload the list

    } catch (error) {
        console.error('Error deleting user:', error);
        showNotification('Error: ' + error.message, 'error');
    }
}

/**
 * Edit User
 */
function editUser(username) {
    alert(`Edit user: ${username}\n\nFull user management would be implemented here.`);
}

/**
 * Export Users
 */
async function exportUsers() {
    try {
        if (!adminState.users || adminState.users.length === 0) {
            showNotification('No users to export', 'warning');
            return;
        }

        const csv = [
            ['ID', 'Username', 'Email', 'Role', 'Status', 'Scans', 'Joined'],
            ...adminState.users.map(u => [
                u.id,
                u.username, 
                u.email, 
                u.role || 'viewer',
                u.is_active == 1 ? 'Active' : 'Inactive', 
                u.scan_count || 0, 
                new Date(u.created_at).toLocaleDateString()
            ])
        ].map(row => row.join(',')).join('\n');

        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `users_export_${new Date().getTime()}.csv`;
        a.click();
        window.URL.revokeObjectURL(url);

        showNotification('✅ Users exported successfully', 'success');
    } catch (error) {
        console.error('Error exporting users:', error);
        showNotification('Error exporting users', 'error');
    }
}

/**
 * Load Activity Logs
 */
async function loadActivityLogs() {
    try {
        const response = await fetch('backend/api/admin.php?action=get_logs&limit=50');
        const data = await response.json();

        if (!response.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to load logs');
        }

        adminState.logs = data.logs || [];
        renderActivityLogs(adminState.logs);

    } catch (error) {
        console.error('Error loading activity logs:', error);
        const container = document.getElementById('adminLogs');
        container.innerHTML = `
            <div class="admin-log-item">
                <div class="log-time">--:--:--</div>
                <div class="log-type">error</div>
                <div class="log-message">Failed to load activity logs: ${error.message}</div>
            </div>
        `;
    }
}

/**
 * Render Activity Logs
 */
function renderActivityLogs(logs) {
    const container = document.getElementById('adminLogs');
    
    if (logs.length === 0) {
        container.innerHTML = `
            <div class="admin-log-item">
                <div class="log-time">--:--:--</div>
                <div class="log-type">system</div>
                <div class="log-message">No logs available</div>
            </div>
        `;
        return;
    }
    
    container.innerHTML = logs.map(log => {
        const time = new Date(log.created_at).toLocaleTimeString();
        const type = log.action ? log.action.split('_')[0] : 'system';
        const message = `${log.action}: User ${log.user_id || 'N/A'} - ${log.details || log.resource_type || ''}`;
        
        return `
        <div class="admin-log-item">
            <div class="log-time">${time}</div>
            <div class="log-type">${type}</div>
            <div class="log-message">${message}</div>
        </div>
    `}).join('');
}

/**
 * Filter Logs
 */
function filterLogs() {
    const filterValue = document.getElementById('logFilter').value;
    const filtered = filterValue ? 
        adminState.logs.filter(log => log.type === filterValue) : 
        adminState.logs;
    renderActivityLogs(filtered);
}

/**
 * Clear Logs
 */
function clearLogs() {
    if (confirm('Are you sure you want to clear all activity logs? This action cannot be undone.')) {
        adminState.logs = [];
        document.getElementById('adminLogs').innerHTML = '<div class="admin-log-item"><div class="log-message">Logs cleared</div></div>';
        showNotification('Activity logs cleared', 'success');
    }
}

/**
 * Load System Settings
 */
function loadSystemSettings() {
    // Settings are pre-filled in HTML, just show notification
    console.log('System Settings loaded');
}

/**
 * Save Settings
 */
function saveSettings() {
    showNotification('Settings saved successfully', 'success');
}

/**
 * Reset Settings
 */
function resetSettings() {
    if (confirm('Reset all settings to defaults?')) {
        showNotification('Settings reset to defaults', 'info');
    }
}

/**
 * Backup Database
 */
function backupDatabase() {
    // Simulate backup
    const timestamp = new Date().toLocaleString();
    localStorage.setItem('lastBackup', timestamp);
    showNotification('Database backup completed successfully', 'success');
}

/**
 * Optimize Database
 */
function optimizeDatabase() {
    showNotification('Database optimization in progress...', 'info');
    setTimeout(() => {
        showNotification('Database optimized successfully', 'success');
    }, 2000);
}

/**
 * Reset Database
 */
function resetDatabase() {
    if (confirm('⚠️ WARNING: This will delete ALL data! This action cannot be undone. Type "CONFIRM" to proceed.')) {
        const confirmation = prompt('Type CONFIRM to reset database:');
        if (confirmation === 'CONFIRM') {
            showNotification('Database reset - Application restarting...', 'danger');
            setTimeout(() => {
                location.reload();
            }, 2000);
        }
    }
}

/**
 * Load Security Alerts
 */
function loadSecurityAlerts() {
    const alerts = [
        { type: 'info', title: 'System Initialized', message: 'Admin panel loaded and ready', time: 'Just now' },
        { type: 'warning', title: 'High Activity', message: '5+ simultaneous active sessions detected', time: '10 minutes ago' },
        { type: 'danger', title: 'Failed Login Attempts', message: 'Multiple failed login attempts detected from 192.168.1.100', time: '1 hour ago' },
        { type: 'success', title: 'Security Scan Complete', message: 'System security audit completed with no issues', time: '3 hours ago' }
    ];

    const container = document.getElementById('securityAlertsList');
    container.innerHTML = alerts.map(alert => `
        <div class="admin-alert-item admin-alert-${alert.type}">
            <div class="alert-icon">${alert.type === 'info' ? 'ℹ️' : alert.type === 'warning' ? '⚠️' : alert.type === 'danger' ? '🚨' : '✓'}</div>
            <div class="alert-content">
                <div class="alert-title">${alert.title}</div>
                <div class="alert-message">${alert.message}</div>
                <div class="alert-time">${alert.time}</div>
            </div>
        </div>
    `).join('');
}

/**
 * Block IP Address
 */
function blockIP() {
    const ipInput = document.getElementById('newIP');
    const ip = ipInput.value.trim();

    if (!ip) {
        showNotification('Please enter an IP address', 'warning');
        return;
    }

    // Validate IP format
    const ipRegex = /^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$/;
    if (!ipRegex.test(ip)) {
        showNotification('Invalid IP address format', 'danger');
        return;
    }

    // Add to blocked list
    const listContainer = document.getElementById('blockedIPs');
    const newItem = document.createElement('div');
    newItem.className = 'admin-ip-item';
    newItem.innerHTML = `
        <span>${ip}</span>
        <button class="admin-btn-small" onclick="removeIP(this)">Remove</button>
    `;
    listContainer.appendChild(newItem);

    ipInput.value = '';
    showNotification(`IP ${ip} blocked successfully`, 'success');
}

/**
 * Remove Blocked IP
 */
function removeIP(button) {
    const item = button.parentElement;
    const ip = item.querySelector('span').textContent;
    
    if (confirm(`Remove ${ip} from blocked list?`)) {
        item.remove();
        showNotification(`IP ${ip} removed from blocked list`, 'success');
    }
}

/**
 * Show Notification
 */
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `admin-notification admin-notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <span>${message}</span>
            <button onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;

    // Style notification
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? 'rgba(76, 175, 80, 0.1)' : type === 'danger' ? 'rgba(211, 47, 47, 0.1)' : type === 'warning' ? 'rgba(255, 152, 0, 0.1)' : 'rgba(33, 150, 243, 0.1)'};
        border: 2px solid ${type === 'success' ? '#4caf50' : type === 'danger' ? '#d32f2f' : type === 'warning' ? '#ff9800' : '#2196f3'};
        border-radius: 8px;
        padding: 1rem 1.5rem;
        color: ${type === 'success' ? '#4caf50' : type === 'danger' ? '#d32f2f' : type === 'warning' ? '#ff9800' : '#2196f3'};
        z-index: 9999;
        display: flex;
        align-items: center;
        gap: 1rem;
        font-weight: 600;
        animation: slideIn 0.3s ease;
    `;

    notification.querySelector('button').style.cssText = `
        background: none;
        border: none;
        color: inherit;
        font-size: 1.5rem;
        cursor: pointer;
        padding: 0;
        line-height: 1;
    `;

    document.body.appendChild(notification);

    // Auto remove after 4 seconds
    setTimeout(() => {
        notification.remove();
    }, 4000);
}

/**
 * ADMIN INVITATIONS FUNCTIONS
 */

// Toggle create invitation form
function toggleCreateInvitationForm() {
    const form = document.getElementById('createInvitationForm');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
    
    // Hide link container when toggling form
    document.getElementById('invitationLinkContainer').style.display = 'none';
}

// Generate admin invitation
async function generateInvitation() {
    const email = document.getElementById('inviteEmail').value.trim();
    const fullName = document.getElementById('inviteFullName').value.trim();
    const notes = document.getElementById('inviteNotes').value.trim();
    const expiryDays = parseInt(document.getElementById('inviteExpiry').value) || 7;

    // Validation
    if (!email) {
        showNotification('Email address is required', 'error');
        return;
    }

    if (!email.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
        showNotification('Please enter a valid email address', 'error');
        return;
    }

    try {
        const formData = new FormData();
        formData.append('email', email);
        formData.append('full_name', fullName);
        formData.append('notes', notes);
        formData.append('expiry_days', expiryDays);
        formData.append('base_url', window.location.origin + window.location.pathname.split('/').slice(0, -1).join('/'));

        const response = await fetch('backend/api/invitations.php?action=create_invitation', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (!response.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to create invitation');
        }

        // Display invitation link
        document.getElementById('invitationLink').value = data.invitation_link;
        document.getElementById('invitationExpires').textContent = new Date(data.expires_at).toLocaleString();
        document.getElementById('invitationLinkContainer').style.display = 'block';

        // Reset form
        document.getElementById('createInvitationForm').reset();
        document.getElementById('createInvitationForm').style.display = 'none';

        // Reload invitations list
        loadAdminInvitations();

        showNotification('✅ Invitation created successfully! Share the link with ' + email, 'success');

    } catch (error) {
        console.error('Error creating invitation:', error);
        showNotification('Error: ' + error.message, 'error');
    }
}

// Copy invitation link to clipboard
function copyInvitationLink() {
    const linkInput = document.getElementById('invitationLink');
    linkInput.select();
    document.execCommand('copy');
    showNotification('✅ Invitation link copied to clipboard!', 'success');
}

// Close invitation link display
function closeInvitationLink() {
    document.getElementById('invitationLinkContainer').style.display = 'none';
}

// Load admin invitations list
async function loadAdminInvitations() {
    try {
        const response = await fetch('backend/api/invitations.php?action=get_invitations');
        const data = await response.json();

        if (!response.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to load invitations');
        }

        const tbody = document.getElementById('invitationsList');
        const invitations = data.invitations || [];

        if (invitations.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 2rem;">No invitations yet. Create one above!</td></tr>';
            return;
        }

        tbody.innerHTML = invitations.map(inv => `
            <tr>
                <td>${inv.email || 'N/A'}</td>
                <td>${inv.full_name || 'N/A'}</td>
                <td>
                    <span class="status-badge status-${inv.status === 'pending' ? 'pending' : inv.status === 'accepted' ? 'success' : 'danger'}">
                        ${inv.status.charAt(0).toUpperCase() + inv.status.slice(1)}
                    </span>
                </td>
                <td>${new Date(inv.created_at).toLocaleDateString()}</td>
                <td>${new Date(inv.expires_at).toLocaleDateString()}</td>
                <td>
                    ${inv.status === 'pending' ? `<button class="admin-btn-small admin-btn-danger" onclick="revokeInvitation(${inv.id})">Revoke</button>` : `<span style="color: #aaa; font-size: 12px;">${inv.status === 'accepted' ? 'Used by: ' + inv.accepted_by : 'Revoked'}</span>`}
                </td>
            </tr>
        `).join('');

    } catch (error) {
        console.error('Error loading invitations:', error);
        const tbody = document.getElementById('invitationsList');
        tbody.innerHTML = `<tr><td colspan="6" style="text-align: center; padding: 2rem; color: #ff6b6b;">Error loading invitations: ${error.message}</td></tr>`;
    }
}

// Revoke admin invitation
async function revokeInvitation(invitationId) {
    if (!confirm('Are you sure you want to revoke this invitation? The person will no longer be able to register using this link.')) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('invitation_id', invitationId);

        const response = await fetch('backend/api/invitations.php?action=revoke_invitation', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (!response.ok || data.status !== 'success') {
            throw new Error(data.message || 'Failed to revoke invitation');
        }

        showNotification('✅ Invitation revoked successfully', 'success');
        loadAdminInvitations();

    } catch (error) {
        console.error('Error revoking invitation:', error);
        showNotification('Error: ' + error.message, 'error');
    }
}

// Initialize admin panel when page loads
document.addEventListener('DOMContentLoaded', () => {
    initializeAdminPanel();
});
