/**
 * ============================================================
 * Report Generator Module
 * ============================================================
 */

/**
 * Generate Report
 */
async function generateReport() {
    const scanSelect = document.getElementById('reportScan');
    const reportType = document.getElementById('reportType').value;
    const orgName = document.getElementById('orgName').value || 'Organization';
    
    const scanId = scanSelect.value;
    
    if (!scanId) {
        showNotification('Please select a scan', 'warning');
        return;
    }
    
    const spinner = document.getElementById('reportSpinner');
    spinner.style.display = 'inline-block';
    
    const url = `${app.apiBase}report-generator.php?action=generate`;
    console.log('Report Generator - Calling API:', url);
    console.log('Report Generator - Scan ID:', scanId);
    
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                scan_id: parseInt(scanId),
                report_type: reportType,
                organization_name: orgName
            })
        });
        
        console.log('Report Generator - Response status:', response.status);
        
        // Get raw text first
        const rawText = await response.text();
        console.log('Report Generator - Raw response:', rawText.substring(0, 500));
        
        // Try to parse JSON
        let data;
        try {
            data = JSON.parse(rawText);
        } catch (e) {
            console.error('Report Generator - JSON Parse Error:', e);
            console.error('Report Generator - Response was:', rawText.substring(0, 500));
            throw new Error('Invalid JSON response from server');
        }
        
        spinner.style.display = 'none';
        
        if (data.status === 'success') {
            showNotification('Report generated successfully!', 'success');
            loadReportsList();
            
            // Clear form
            scanSelect.value = '';
            document.getElementById('orgName').value = '';
        } else {
            showNotification(data.message || 'Report generation failed', 'error');
            console.error('Report Generator - Error response:', data);
        }
    } catch (error) {
        spinner.style.display = 'none';
        console.error('Report generation error:', error);
        console.error('Report Generator - Full error:', error.message);
        showNotification('An error occurred: ' + error.message, 'error');
    }
}

/**
 * Load Reports List
 */
async function loadReportsList() {
    try {
        const response = await fetch(`${app.apiBase}report-generator.php?action=list`);
        const data = await response.json();
        
        if (data.status === 'success') {
            displayReports(data.reports || []);
            loadReportScans();
        }
    } catch (error) {
        console.error('Error loading reports:', error);
    }
}

/**
 * Display Reports
 */
function displayReports(reports) {
    const reportsContent = document.getElementById('reportsListContent');
    
    if (!reports || reports.length === 0) {
        reportsContent.innerHTML = '<p class="text-muted">No reports generated yet.</p>';
        return;
    }
    
    reportsContent.innerHTML = `
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Generated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    ${reports.map(report => `
                        <tr>
                            <td>${escapeHtml(report.report_title)}</td>
                            <td>${report.report_type}</td>
                            <td>${new Date(report.created_at).toLocaleDateString()}</td>
                            <td>
                                <button class="btn btn-primary" style="padding: 5px 10px; font-size: 0.9rem;" onclick="viewReport(${report.id})">View</button>
                                <button class="btn btn-success" style="padding: 5px 10px; font-size: 0.9rem;" onclick="downloadReport(${report.id})">Download</button>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>
    `;
}

/**
 * Load Report Scans for Dropdown
 */
async function loadReportScans() {
    try {
        const response = await fetch(`${app.apiBase}wifi-scanner.php?action=history`);
        const data = response.json();
        
        if ((await data).status === 'success') {
            const scans = (await data).scans || [];
            const scanSelect = document.getElementById('reportScan');
            
            if (scans.length > 0) {
                scanSelect.innerHTML = '<option value="">Choose a scan...</option>' + 
                    scans.map(scan => `
                        <option value="${scan.id}">
                            ${scan.scan_type.toUpperCase()} - ${new Date(scan.scan_started_at).toLocaleDateString()}
                        </option>
                    `).join('');
            }
        }
    } catch (error) {
        console.error('Error loading scans:', error);
    }
}

/**
 * View Report
 */
async function viewReport(reportId) {
    try {
        const response = await fetch(`${app.apiBase}report-generator.php?action=get&id=${reportId}`);
        const data = await response.json();
        
        if (data.status === 'success' && data.content) {
            // Open report in new window
            const window_ = window.open();
            window_.document.write(data.content);
            window_.document.close();
        } else {
            showNotification('Failed to load report', 'error');
        }
    } catch (error) {
        console.error('Error loading report:', error);
        showNotification('An error occurred', 'error');
    }
}

/**
 * Download Report
 */
async function downloadReport(reportId) {
    try {
        window.location.href = `${app.apiBase}report-generator.php?action=download&id=${reportId}`;
    } catch (error) {
        console.error('Error downloading report:', error);
        showNotification('Download failed', 'error');
    }
}

/**
 * Get Report Statistics
 */
async function getReportStats() {
    try {
        const response = await fetch(`${app.apiBase}report-generator.php?action=list`);
        const data = await response.json();
        
        if (data.status === 'success') {
            return (data.reports || []).length;
        }
    } catch (error) {
        console.error('Error getting report stats:', error);
    }
    
    return 0;
}

/**
 * Email Report (Educational)
 * Shows how to send reports
 */
function emailReport(reportId) {
    showNotification('Report email feature coming soon!', 'info');
    // In production, this would send report via email
}

/**
 * Share Report Link
 */
function shareReport(reportId) {
    const shareUrl = `${window.location.origin}?report=${reportId}`;
    
    navigator.clipboard.writeText(shareUrl).then(() => {
        showNotification('Report link copied to clipboard', 'success');
    }).catch(() => {
        showNotification('Failed to copy link', 'error');
    });
}

/**
 * Generate PDF Report
 * Educational - shows PDF generation concept
 */
function generatePDFReport(reportId) {
    showNotification('PDF generation requires additional libraries. HTML export available.', 'info');
    // In production, would use libraries like jsPDF or similar
}

/**
 * Export Report as JSON
 */
async function exportReportAsJSON(reportId) {
    try {
        const response = await fetch(`${app.apiBase}report-generator.php?action=get&id=${reportId}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            const jsonStr = JSON.stringify(data.report, null, 2);
            downloadFile(jsonStr, `report_${reportId}.json`, 'application/json');
            showNotification('Report exported as JSON', 'success');
        }
    } catch (error) {
        console.error('Error exporting report:', error);
        showNotification('Export failed', 'error');
    }
}

// Initialize reports on page load when in reports section
window.addEventListener('load', function() {
    // Load reports when needed
    const reportSection = document.getElementById('reports');
    if (reportSection) {
        loadReportsList();
        
        // Update stats
        getReportStats().then(count => {
            const statsElement = document.getElementById('reportsGenerated');
            if (statsElement) {
                statsElement.textContent = count;
            }
        });
    }
});
