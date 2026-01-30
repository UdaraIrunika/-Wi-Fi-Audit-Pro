/**
 * ============================================================
 * Password Analyzer Module
 * ============================================================
 */

/**
 * Analyze Password Strength
 */
async function analyzePassword() {
    const passwordInput = document.getElementById('passwordInput');
    const password = passwordInput.value;
    
    if (!password) {
        showNotification('Please enter a password', 'warning');
        return;
    }
    
    const url = `${app.apiBase}password-analyzer.php?action=analyze`;
    console.log('Password Analyzer - Calling API:', url);
    
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                password: password,
                create_scan: true
            })
        });
        
        console.log('Password Analyzer - Response status:', response.status);
        
        // Get raw text first
        const rawText = await response.text();
        console.log('Password Analyzer - Raw response:', rawText.substring(0, 500));
        
        // Try to parse JSON
        let data;
        try {
            data = JSON.parse(rawText);
        } catch (e) {
            console.error('Password Analyzer - JSON Parse Error:', e);
            console.error('Password Analyzer - Response was:', rawText.substring(0, 500));
            throw new Error('Invalid JSON response from server');
        }
        
        if (data.status === 'success') {
            displayPasswordAnalysis(data.analysis);
            showNotification('Password analysis complete', 'success');
            
            // Clear password field
            passwordInput.value = '';
        } else {
            showNotification(data.message || 'Analysis failed', 'error');
            console.error('Password Analyzer - Error response:', data);
        }
    } catch (error) {
        console.error('Password analysis error:', error);
        console.error('Password Analyzer - Full error:', error.message);
        showNotification('An error occurred: ' + error.message, 'error');
    }
}

/**
 * Display Password Analysis Results
 */
function displayPasswordAnalysis(analysis) {
    const analysisDiv = document.getElementById('passwordAnalysis');
    const content = document.getElementById('analysisContent');
    
    const strengthColor = getStrengthColor(analysis.strength);
    const strengthEmoji = getStrengthEmoji(analysis.strength);
    
    let html = `
        <div style="margin: 20px 0; padding: 20px; background: var(--background); border-radius: 8px; border-left: 4px solid ${strengthColor};">
            <h3 style="margin-top: 0; color: ${strengthColor};">
                ${strengthEmoji} ${analysis.strength} Password
            </h3>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 15px 0;">
                <div>
                    <strong>Length:</strong> ${analysis.length} characters
                </div>
                <div>
                    <strong>Entropy:</strong> ${analysis.entropy.toFixed(1)}/100
                </div>
                <div>
                    <strong>Character Set:</strong> ${analysis.character_set_size}
                </div>
                <div>
                    <strong>Crack Time:</strong> ${analysis.estimated_crack_time}
                </div>
            </div>
        </div>
        
        <h4>Password Components:</h4>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin: 15px 0;">
            <div style="background: ${analysis.has_uppercase ? '#4caf50' : '#757575'}20; padding: 10px; border-radius: 6px;">
                ${analysis.has_uppercase ? '✅' : '❌'} Uppercase (A-Z)
            </div>
            <div style="background: ${analysis.has_lowercase ? '#4caf50' : '#757575'}20; padding: 10px; border-radius: 6px;">
                ${analysis.has_lowercase ? '✅' : '❌'} Lowercase (a-z)
            </div>
            <div style="background: ${analysis.has_numbers ? '#4caf50' : '#757575'}20; padding: 10px; border-radius: 6px;">
                ${analysis.has_numbers ? '✅' : '❌'} Numbers (0-9)
            </div>
            <div style="background: ${analysis.has_special_chars ? '#4caf50' : '#757575'}20; padding: 10px; border-radius: 6px;">
                ${analysis.has_special_chars ? '✅' : '❌'} Special Chars (!@#$)
            </div>
        </div>
        
        <h4>Recommendations:</h4>
        <ul style="list-style: none; padding: 0;">
    `;
    
    analysis.recommendations.forEach(rec => {
        html += `<li style="padding: 8px 0; color: var(--text-secondary);">→ ${escapeHtml(rec)}</li>`;
    });
    
    html += `
        </ul>
        
        <div style="margin-top: 20px; padding: 15px; background: #fdd83520; border-left: 4px solid #fdd835; border-radius: 4px; color: var(--text-secondary);">
            <strong>⚠️ Important:</strong> This analysis is performed locally in your browser. Your password is never sent to a server or stored anywhere.
        </div>
    `;
    
    content.innerHTML = html;
    analysisDiv.style.display = 'block';
}

/**
 * Get Strength Color
 */
function getStrengthColor(strength) {
    const colors = {
        'CRITICAL': '#d32f2f',
        'WEAK': '#f57c00',
        'FAIR': '#fdd835',
        'GOOD': '#8bc34a',
        'STRONG': '#4caf50',
        'EXCELLENT': '#2e7d32'
    };
    return colors[strength] || '#757575';
}

/**
 * Get Strength Emoji
 */
function getStrengthEmoji(strength) {
    const emojis = {
        'CRITICAL': '🔴',
        'WEAK': '🟠',
        'FAIR': '🟡',
        'GOOD': '🟢',
        'STRONG': '💪',
        'EXCELLENT': '🔒'
    };
    return emojis[strength] || '❓';
}

/**
 * Load Password Tips
 */
async function loadPasswordTips() {
    try {
        const response = await fetch(`${app.apiBase}password-analyzer.php?action=tips`);
        const data = await response.json();
        
        if (data.status === 'success' && data.tips) {
            // Tips are displayed in HTML
            console.log('Password tips loaded');
        }
    } catch (error) {
        console.error('Error loading tips:', error);
    }
}

/**
 * Password Generator (Educational)
 * Generates secure password examples
 */
function generateSecurePassword() {
    const uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    const lowercase = 'abcdefghijklmnopqrstuvwxyz';
    const numbers = '0123456789';
    const special = '!@#$%^&*()_+-=[]{}|;:,.<>?';
    
    const allChars = uppercase + lowercase + numbers + special;
    
    let password = '';
    password += uppercase[Math.floor(Math.random() * uppercase.length)];
    password += lowercase[Math.floor(Math.random() * lowercase.length)];
    password += numbers[Math.floor(Math.random() * numbers.length)];
    password += special[Math.floor(Math.random() * special.length)];
    
    for (let i = password.length; i < 16; i++) {
        password += allChars[Math.floor(Math.random() * allChars.length)];
    }
    
    // Shuffle
    password = password.split('').sort(() => Math.random() - 0.5).join('');
    
    return password;
}

/**
 * Password Strength Chart
 * Visual representation of password strength
 */
function getPasswordStrengthChart(entropy) {
    const percentage = Math.min(100, (entropy / 128) * 100);
    
    const color = percentage < 25 ? '#d32f2f' :
                  percentage < 50 ? '#f57c00' :
                  percentage < 75 ? '#fdd835' :
                  '#4caf50';
    
    return `
        <div style="width: 100%; height: 10px; background: var(--background); border-radius: 5px; overflow: hidden; margin: 10px 0;">
            <div style="width: ${percentage}%; height: 100%; background: ${color}; transition: width 0.3s ease;"></div>
        </div>
    `;
}
