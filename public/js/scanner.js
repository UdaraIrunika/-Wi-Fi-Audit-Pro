/**
 * ============================================================
 * Wi-Fi Scanner Module
 * ============================================================
 */

/**
 * Start Wi-Fi Scan
 */
async function startWiFiScan() {
    const authCheckbox = document.getElementById('wifiAuth');
    
    if (!authCheckbox.checked) {
        showNotification('Please confirm authorization to scan', 'warning');
        return;
    }
    
    const spinner = document.getElementById('wifiSpinner');
    const statusDiv = document.getElementById('wifiStatus');
    
    spinner.style.display = 'inline-block';
    statusDiv.innerHTML = '<p>Scanning networks... Please wait.</p>';
    
    // Log the full URL for debugging
    const url = `${app.apiBase}wifi-scanner.php?action=start`;
    console.log('Calling API:', url);
    console.log('API Base:', app.apiBase);
    
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                authorization: 'User confirmed authorization for Wi-Fi scan'
            })
        });
        
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        
        // Get the raw text first to see what's being returned
        const rawText = await response.text();
        console.log('Raw response:', rawText);
        
        // Try to parse as JSON
        let data;
        try {
            data = JSON.parse(rawText);
        } catch (e) {
            console.error('JSON Parse Error:', e);
            console.error('Response was:', rawText.substring(0, 500));
            throw new Error('Invalid JSON response from server');
        }
        
        spinner.style.display = 'none';
        
        if (data.status === 'success') {
            displayWiFiResults(data.networks);
            statusDiv.innerHTML = `<p>✅ Scan completed! Found ${data.networks.length} networks.</p>`;
            showNotification('Wi-Fi scan completed successfully!', 'success');
            
            // Refresh dashboard
            loadDashboard();
        } else {
            statusDiv.innerHTML = `<p>❌ Scan failed: ${data.message}</p>`;
            showNotification(data.message || 'Scan failed', 'error');
            console.error('Scan error response:', data);
        }
    } catch (error) {
        spinner.style.display = 'none';
        console.error('WiFi scan error:', error);
        console.error('API Base:', app.apiBase);
        console.error('Full URL:', url);
        statusDiv.innerHTML = '<p>❌ An error occurred. Check console for details.</p>';
        showNotification('An error occurred: ' + error.message, 'error');
    }
}

/**
 * Display Wi-Fi Scan Results
 */
function displayWiFiResults(networks) {
    const resultsDiv = document.getElementById('wifiResults');
    const networksList = document.getElementById('networksList');
    
    if (!networks || networks.length === 0) {
        networksList.innerHTML = '<p class="text-muted">No networks found.</p>';
        resultsDiv.style.display = 'block';
        return;
    }
    
    // Sort by signal strength
    const sorted = [...networks].sort((a, b) => b.signal_strength - a.signal_strength);
    
    networksList.innerHTML = sorted.map((network, index) => `
        <div class="network-item">
            <div class="item-header">
                <div>
                    <span class="item-title">
                        ${escapeHtml(network.ssid || '(Hidden Network)')}
                    </span>
                    <small>${escapeHtml(network.bssid)}</small>
                </div>
                <span class="risk-badge risk-${network.security_level.toLowerCase()}">
                    ${network.security_level}
                </span>
            </div>
            
            <div class="item-meta">
                <span>📶 Signal: ${network.signal_strength} dBm</span>
                <span>📡 Channel: ${network.channel}</span>
                <span>🌐 ${network.frequency}</span>
                <span>🔒 ${network.encryption_type}</span>
            </div>
            
            <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border);">
                ${getNetworkSecurityInfo(network)}
            </div>
        </div>
    `).join('');
    
    resultsDiv.style.display = 'block';
}

/**
 * Get Network Security Information
 */
function getNetworkSecurityInfo(network) {
    const encryptionInfo = {
        'OPEN': {
            icon: '⚠️',
            color: 'critical',
            recommendation: 'CRITICAL: No encryption detected. Network transmits data in plain text. Anyone can intercept traffic.'
        },
        'WEP': {
            icon: '⚠️',
            color: 'critical',
            recommendation: 'CRITICAL: WEP encryption is deprecated and broken. Can be cracked in minutes.'
        },
        'WPA': {
            icon: '⚠️',
            color: 'warning',
            recommendation: 'WARNING: WPA has known vulnerabilities. Consider upgrading to WPA2 or WPA3.'
        },
        'WPA2': {
            icon: '✅',
            color: 'good',
            recommendation: 'GOOD: WPA2 is the current standard. Ensure password is strong (20+ characters).'
        },
        'WPA3': {
            icon: '✅',
            color: 'excellent',
            recommendation: 'EXCELLENT: WPA3 is the latest standard with enhanced security features.'
        }
    };
    
    const info = encryptionInfo[network.encryption_type] || encryptionInfo['OPEN'];
    
    return `
        <strong>${info.icon} Encryption: ${network.encryption_type}</strong>
        <p style="margin: 5px 0; font-size: 0.9rem; color: var(--text-secondary);">
            ${info.recommendation}
        </p>
    `;
}

/**
 * Get Signal Strength Description
 */
function getSignalDescription(strength) {
    if (strength > -50) return 'Excellent';
    if (strength > -60) return 'Very Good';
    if (strength > -70) return 'Good';
    if (strength > -80) return 'Fair';
    return 'Weak';
}

/**
 * Export Networks as CSV
 */
function exportNetworksAsCSV(networks) {
    if (!networks || networks.length === 0) {
        showNotification('No networks to export', 'warning');
        return;
    }
    
    const headers = ['SSID', 'BSSID', 'Signal Strength', 'Channel', 'Frequency', 'Encryption', 'Security Level'];
    const rows = networks.map(n => [
        n.ssid || '(Hidden)',
        n.bssid,
        n.signal_strength,
        n.channel,
        n.frequency,
        n.encryption_type,
        n.security_level
    ]);
    
    const csv = [headers, ...rows]
        .map(row => row.map(cell => `"${cell}"`).join(','))
        .join('\n');
    
    downloadFile(csv, 'networks.csv', 'text/csv');
}

/**
 * Download File Helper
 */
function downloadFile(content, filename, contentType) {
    const blob = new Blob([content], { type: contentType });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    window.URL.revokeObjectURL(url);
    document.body.removeChild(a);
}
