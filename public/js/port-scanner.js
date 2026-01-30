/**
 * ============================================================
 * Port Scanner Module
 * ============================================================
 */

/**
 * Start Port Scan
 */
async function startPortScan() {
    const targetHost = document.getElementById('targetHost').value.trim();
    const authCheckbox = document.getElementById('portAuth');
    
    if (!targetHost) {
        showNotification('Please enter a target IP or hostname', 'warning');
        return;
    }
    
    if (!authCheckbox.checked) {
        showNotification('Please confirm authorization to scan', 'warning');
        return;
    }
    
    // Validate IP or domain
    if (!isValidTarget(targetHost)) {
        showNotification('Invalid target IP or hostname', 'error');
        return;
    }
    
    const spinner = document.getElementById('portSpinner');
    spinner.style.display = 'inline-block';
    
    const url = `${app.apiBase}port-scanner.php?action=start`;
    console.log('Port Scanner - Calling API:', url);
    console.log('Port Scanner - Target:', targetHost);
    
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                target: targetHost,
                authorization: 'User confirmed authorization for port scan'
            })
        });
        
        console.log('Port Scanner - Response status:', response.status);
        
        // Get raw text first
        const rawText = await response.text();
        console.log('Port Scanner - Raw response:', rawText.substring(0, 500));
        
        // Try to parse JSON
        let data;
        try {
            data = JSON.parse(rawText);
        } catch (e) {
            console.error('Port Scanner - JSON Parse Error:', e);
            console.error('Port Scanner - Response was:', rawText.substring(0, 500));
            throw new Error('Invalid JSON response from server');
        }
        
        spinner.style.display = 'none';
        
        if (data.status === 'success') {
            displayPortResults(data.ports, targetHost);
            showNotification('Port scan completed!', 'success');
            
            // Refresh dashboard
            loadDashboard();
        } else {
            showNotification(data.message || 'Scan failed', 'error');
            console.error('Port Scanner - Error response:', data);
        }
    } catch (error) {
        spinner.style.display = 'none';
        console.error('Port scan error:', error);
        console.error('Port Scanner - Full error:', error.message);
        showNotification('An error occurred: ' + error.message, 'error');
    }
}

/**
 * Validate Target IP or Hostname
 */
function isValidTarget(target) {
    // IPv4 pattern
    const ipv4Pattern = /^(\d{1,3}\.){3}\d{1,3}$/;
    if (ipv4Pattern.test(target)) {
        const parts = target.split('.');
        return parts.every(p => {
            const num = parseInt(p);
            return num >= 0 && num <= 255;
        });
    }
    
    // Domain/hostname pattern
    const domainPattern = /^([a-z0-9\-]+\.)+[a-z]{2,}$/i;
    return domainPattern.test(target);
}

/**
 * Display Port Scan Results
 */
function displayPortResults(ports, targetHost) {
    const resultsDiv = document.getElementById('portResults');
    const portsList = document.getElementById('portsList');
    
    if (!ports || ports.length === 0) {
        portsList.innerHTML = '<p class="text-muted">No ports scanned.</p>';
        resultsDiv.style.display = 'block';
        return;
    }
    
    // Filter and group by status
    const openPorts = ports.filter(p => p.status === 'open');
    const closedPorts = ports.filter(p => p.status === 'closed');
    const filteredPorts = ports.filter(p => p.status === 'filtered');
    
    let html = `<h3>Target: ${escapeHtml(targetHost)}</h3>`;
    
    // Summary
    html += `
        <div style="margin-bottom: 20px; display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px;">
            <div style="background: var(--surface); padding: 10px; border-radius: 8px; text-align: center;">
                <strong>${openPorts.length}</strong><br/>Open Ports
            </div>
            <div style="background: var(--surface); padding: 10px; border-radius: 8px; text-align: center;">
                <strong>${closedPorts.length}</strong><br/>Closed Ports
            </div>
            <div style="background: var(--surface); padding: 10px; border-radius: 8px; text-align: center;">
                <strong>${filteredPorts.length}</strong><br/>Filtered Ports
            </div>
        </div>
    `;
    
    // Open Ports
    if (openPorts.length > 0) {
        html += '<h4 style="color: #ef5350; margin-top: 20px;">Open Ports (CRITICAL)</h4>';
        html += openPorts.map(port => getPortItemHtml(port)).join('');
    }
    
    // Closed Ports
    if (closedPorts.length > 0) {
        html += '<h4 style="color: #4caf50; margin-top: 20px;">Closed Ports</h4>';
        html += closedPorts.map(port => getPortItemHtml(port)).join('');
    }
    
    // Filtered Ports
    if (filteredPorts.length > 0) {
        html += '<h4 style="color: var(--text-secondary); margin-top: 20px;">Filtered Ports</h4>';
        html += filteredPorts.slice(0, 5).map(port => getPortItemHtml(port)).join('');
        if (filteredPorts.length > 5) {
            html += `<p style="color: var(--text-secondary); padding: 10px;">...and ${filteredPorts.length - 5} more filtered ports</p>`;
        }
    }
    
    portsList.innerHTML = html;
    resultsDiv.style.display = 'block';
}

/**
 * Get Port Item HTML
 */
function getPortItemHtml(port) {
    const getRiskColor = (risk) => {
        const colors = {
            'CRITICAL': 'critical',
            'HIGH': 'high',
            'MEDIUM': 'medium',
            'LOW': 'good',
            'INFO': 'low'
        };
        return colors[risk] || 'low';
    };
    
    const getStatusEmoji = (status) => {
        const emojis = {
            'open': '🔓',
            'closed': '🔒',
            'filtered': '🚫'
        };
        return emojis[status] || '❓';
    };
    
    return `
        <div class="port-item">
            <div class="item-header">
                <div style="flex: 1;">
                    <span style="font-size: 1.2rem; margin-right: 10px;">${getStatusEmoji(port.status)}</span>
                    <strong>Port ${port.port}/${port.service || 'Unknown'}</strong>
                    ${port.port_name ? `<small>(${escapeHtml(port.port_name)})</small>` : ''}
                </div>
                <div>
                    <span class="risk-badge risk-${getRiskColor(port.risk_level)}">
                        ${port.risk_level}
                    </span>
                </div>
            </div>
            
            <div class="item-meta" style="margin-top: 10px;">
                <span>Status: <strong>${port.status}</strong></span>
                <span>Response: ${port.response_time_ms}ms</span>
            </div>
            
            ${getPortSecurityInfo(port)}
        </div>
    `;
}

/**
 * Get Port Security Information
 */
function getPortSecurityInfo(port) {
    const portRisks = {
        21: { name: 'FTP', risk: 'Use SFTP instead. FTP transmits credentials in plain text.' },
        22: { name: 'SSH', risk: 'Keep SSH service updated. Disable root login and use key-based auth.' },
        23: { name: 'Telnet', risk: 'CRITICAL: Telnet is unencrypted. Use SSH instead.' },
        25: { name: 'SMTP', risk: 'Limit SMTP access to authorized relays.' },
        80: { name: 'HTTP', risk: 'Use HTTPS instead. HTTP traffic is unencrypted.' },
        139: { name: 'NetBIOS', risk: 'Close NetBIOS ports 137-139 if not needed.' },
        445: { name: 'SMB', risk: 'CRITICAL: SMB is frequently exploited. Ensure patching and segmentation.' },
        3306: { name: 'MySQL', risk: 'CRITICAL: Never expose database ports to internet. Use firewall rules.' },
        3389: { name: 'RDP', risk: 'CRITICAL: Change RDP port and disable if not needed. Use VPN for access.' }
    };
    
    const info = portRisks[port.port];
    
    if (!info) {
        return '';
    }
    
    return `
        <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid var(--border); font-size: 0.9rem; color: var(--text-secondary);">
            <strong>${info.name}:</strong> ${info.risk}
        </div>
    `;
}

/**
 * Export Ports as CSV
 */
function exportPortsAsCSV(ports) {
    if (!ports || ports.length === 0) {
        showNotification('No ports to export', 'warning');
        return;
    }
    
    const headers = ['Port', 'Service', 'Status', 'Risk Level', 'Response Time (ms)'];
    const rows = ports.map(p => [
        p.port,
        p.service || 'Unknown',
        p.status,
        p.risk_level,
        p.response_time_ms
    ]);
    
    const csv = [headers, ...rows]
        .map(row => row.map(cell => `"${cell}"`).join(','))
        .join('\n');
    
    downloadFile(csv, 'ports.csv', 'text/csv');
}
