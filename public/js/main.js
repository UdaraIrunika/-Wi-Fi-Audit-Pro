/**
 * ============================================================
 * Main Application JavaScript
 * Wi-Fi Security Audit Tool
 * ============================================================
 */

// Global state
const app = {
    user: null,
    authenticated: false,
    csrfToken: null,
    apiBase: '../backend/api/',
};

/**
 * Initialize Application
 * Loads on page load
 */
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

async function initializeApp() {
    // Check authentication status
    const authStatus = await checkAuthentication();
    
    if (authStatus.authenticated) {
        showAuthenticatedUI();
    } else {
        showAuthenticationModal();
    }
    
    // Setup event listeners
    setupEventListeners();
    
    // Handle hash navigation
    handleHashNavigation();
    window.addEventListener('hashchange', handleHashNavigation);
}

/**
 * Handle Hash-based Navigation
 */
function handleHashNavigation() {
    const hash = window.location.hash.slice(1) || 'dashboard';
    showSection(hash);
}

/**
 * Show Section
 */
function showSection(sectionId) {
    // Hide all sections
    document.querySelectorAll('.section').forEach(section => {
        section.style.display = 'none';
    });
    
    // Show selected section
    const section = document.getElementById(sectionId);
    if (section) {
        section.style.display = 'block';
        
        // Load data based on section
        switch(sectionId) {
            case 'admin':
                if (app.user && app.user.role === 'admin') {
                    loadAdminDashboard();
                }
                break;
            case 'dashboard':
                loadDashboard();
                break;
        }
    }
}

/**
 * Check Authentication Status
 */
async function checkAuthentication() {
    try {
        const response = await fetch(`${app.apiBase}auth.php?action=check_auth`);
        const data = await response.json();
        
        if (data.authenticated) {
            app.authenticated = true;
            app.user = data.user;
            
            // Get CSRF token
            const csrfResponse = await fetch(`${app.apiBase}auth.php?action=csrf_token`);
            const csrfData = await csrfResponse.json();
            app.csrfToken = csrfData.csrf_token;
            
            return { authenticated: true, user: data.user };
        }
    } catch (error) {
        console.error('Authentication check failed:', error);
    }
    
    return { authenticated: false };
}

/**
 * Show Authentication Modal
 */
function showAuthenticationModal() {
    document.getElementById('authModal').style.display = 'flex';
    document.getElementById('mainContent').style.display = 'none';
}

/**
 * Show Authenticated UI
 */
function showAuthenticatedUI() {
    document.getElementById('authModal').style.display = 'none';
    document.getElementById('mainContent').style.display = 'block';
    
    // Update username
    if (app.user) {
        document.getElementById('username').textContent = app.user.username;
        updateUserInfo();
        
        // Show admin nav if user is admin
        if (app.user.role === 'admin') {
            document.getElementById('adminNavItem').style.display = 'block';
            initializeAdminPanel();
        }
    }
    
    // Setup navigation
    setupNavigation();
    
    // Show dashboard by default
    showSection('dashboard');
}

/**
 * Switch Authentication Tab
 */
function switchTab(tab) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(el => {
        el.classList.remove('active');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab
    if (tab === 'login') {
        document.getElementById('loginForm').classList.add('active');
        document.querySelectorAll('.tab-btn')[0].classList.add('active');
    } else {
        document.getElementById('registerForm').classList.add('active');
        document.querySelectorAll('.tab-btn')[1].classList.add('active');
    }
}

/**
 * Handle Login
 */
async function handleLogin() {
    const username = document.getElementById('loginUsername').value;
    const password = document.getElementById('loginPassword').value;
    
    if (!username || !password) {
        showNotification('Please enter username and password', 'error');
        return;
    }
    
    try {
        const response = await fetch(`${app.apiBase}auth.php?action=login`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ username, password })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            app.authenticated = true;
            app.user = data.user;
            showNotification('Login successful!', 'success');
            
            // Show admin indicator if admin
            if (data.user.role === 'admin') {
                console.log('Admin user logged in');
            }
            
            // Reload app
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            showNotification(data.message || 'Login failed', 'error');
        }
    } catch (error) {
        console.error('Login error:', error);
        showNotification('An error occurred', 'error');
    }
}

/**
 * Handle Registration
 */
async function handleRegister() {
    const username = document.getElementById('regUsername').value;
    const email = document.getElementById('regEmail').value;
    const password = document.getElementById('regPassword').value;
    const passwordConfirm = document.getElementById('regPasswordConfirm').value;
    
    if (!username || !email || !password) {
        showNotification('All fields required', 'error');
        return;
    }
    
    if (password !== passwordConfirm) {
        showNotification('Passwords do not match', 'error');
        return;
    }
    
    if (password.length < 8) {
        showNotification('Password must be at least 8 characters', 'error');
        return;
    }
    
    try {
        const response = await fetch(`${app.apiBase}auth.php?action=register`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                username,
                email,
                password,
                password_confirm: passwordConfirm
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            showNotification('Registration successful! Please login.', 'success');
            switchTab('login');
            
            // Clear form
            document.getElementById('regUsername').value = '';
            document.getElementById('regEmail').value = '';
            document.getElementById('regPassword').value = '';
            document.getElementById('regPasswordConfirm').value = '';
        } else {
            showNotification(data.message || 'Registration failed', 'error');
        }
    } catch (error) {
        console.error('Registration error:', error);
        showNotification('An error occurred', 'error');
    }
}

/**
 * Logout
 */
async function logout() {
    if (!confirm('Are you sure you want to logout?')) {
        return;
    }
    
    try {
        await fetch(`${app.apiBase}auth.php?action=logout`, {
            method: 'POST'
        });
        
        app.authenticated = false;
        app.user = null;
        location.reload();
    } catch (error) {
        console.error('Logout error:', error);
    }
}

/**
 * Setup Navigation
 */
function setupNavigation() {
    const hamburger = document.getElementById('hamburger');
    const navMenu = document.getElementById('navMenu');
    
    if (hamburger) {
        hamburger.addEventListener('click', function() {
            navMenu.classList.toggle('active');
        });
    }
    
    // Close menu when clicking on a link and handle hash navigation
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function(e) {
            // Don't prevent default for logout button
            if (!this.hasAttribute('onclick') || !this.getAttribute('onclick').includes('logout')) {
                // Hash navigation will handle section switching
            }
            navMenu.classList.remove('active');
        });
    });
}

/**
 * Setup General Event Listeners
 */
function setupEventListeners() {
    // Close modals when clicking outside
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('authModal');
        if (event.target === modal) {
            // Don't close if not authenticated
        }
    });
}

/**
 * Update User Info on Profile Page
 */
function updateUserInfo() {
    if (!app.user) return;
    
    const userInfo = document.getElementById('userInfo');
    if (userInfo) {
        userInfo.innerHTML = `
            <p><strong>Username:</strong> ${escapeHtml(app.user.username)}</p>
            <p><strong>Email:</strong> ${escapeHtml(app.user.email)}</p>
            <p><strong>Role:</strong> ${escapeHtml(app.user.role)}</p>
            <p><strong>Member Since:</strong> ${new Date(app.user.created_at).toLocaleDateString()}</p>
            <p><strong>Last Login:</strong> ${app.user.last_login ? new Date(app.user.last_login).toLocaleString() : 'Never'}</p>
        `;
    }
}

/**
 * Change Password
 */
async function changePassword() {
    const currentPassword = document.getElementById('currentPassword').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    if (!currentPassword || !newPassword || !confirmPassword) {
        showNotification('All fields required', 'error');
        return;
    }
    
    if (newPassword !== confirmPassword) {
        showNotification('New passwords do not match', 'error');
        return;
    }
    
    if (newPassword.length < 8) {
        showNotification('Password must be at least 8 characters', 'error');
        return;
    }
    
    try {
        const response = await fetch(`${app.apiBase}auth.php?action=change_password`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                old_password: currentPassword,
                new_password: newPassword,
                csrf_token: app.csrfToken
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            showNotification('Password changed successfully', 'success');
            
            // Clear form
            document.getElementById('currentPassword').value = '';
            document.getElementById('newPassword').value = '';
            document.getElementById('confirmPassword').value = '';
        } else {
            showNotification(data.message || 'Password change failed', 'error');
        }
    } catch (error) {
        console.error('Password change error:', error);
        showNotification('An error occurred', 'error');
    }
}

/**
 * Load Dashboard Data
 */
async function loadDashboard() {
    try {
        // Load recent scans
        const response = await fetch(`${app.apiBase}wifi-scanner.php?action=history`);
        const data = await response.json();
        
        if (data.status === 'success') {
            const scans = data.scans || [];
            
            // Update stats
            document.getElementById('totalScans').textContent = scans.length;
            
            const networksFound = scans.reduce((sum, s) => sum + (s.networks_found || 0), 0);
            document.getElementById('networksFound').textContent = networksFound;
            
            const issuesFound = scans.reduce((sum, s) => sum + (s.critical_issues || 0), 0);
            document.getElementById('issuesFound').textContent = issuesFound;
            
            // Display recent scans
            const recentScans = document.getElementById('recentScans');
            if (scans.length > 0) {
                recentScans.innerHTML = scans.slice(0, 5).map(scan => `
                    <div class="scan-item">
                        <div class="item-header">
                            <span class="item-title">${scan.scan_type.toUpperCase()} Scan</span>
                            <span class="risk-badge risk-${scan.critical_issues > 0 ? 'critical' : 'good'}">
                                ${scan.critical_issues} Critical
                            </span>
                        </div>
                        <div class="item-meta">
                            <span>Networks: ${scan.networks_found}</span>
                            <span>Duration: ${scan.scan_duration_seconds}s</span>
                            <span>${new Date(scan.scan_started_at).toLocaleDateString()}</span>
                        </div>
                    </div>
                `).join('');
            }
        }
    } catch (error) {
        console.error('Dashboard load error:', error);
    }
}

/**
 * Show Notification
 * Toast-style notification
 */
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '2000';
    notification.style.maxWidth = '400px';
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Remove after 5 seconds
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

/**
 * Escape HTML
 * Prevents XSS attacks
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Format Date
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
}

/**
 * Format File Size
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

/**
 * API Request Helper
 */
async function apiRequest(endpoint, options = {}) {
    const defaultOptions = {
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    const finalOptions = { ...defaultOptions, ...options };
    
    try {
        const response = await fetch(`${app.apiBase}${endpoint}`, finalOptions);
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('API request error:', error);
        return { status: 'error', message: 'API request failed' };
    }
}
