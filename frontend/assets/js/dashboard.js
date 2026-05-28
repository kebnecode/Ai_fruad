/**
 * Dashboard JavaScript
 */

let dashboardCharts = {};

document.addEventListener('DOMContentLoaded', function() {
    loadDashboardData();
    
    // Refresh data every 5 minutes
    setInterval(loadDashboardData, 300000);
});

/**
 * Load dashboard data from API
 */
async function loadDashboardData() {
    try {
        const response = await fetch('../../api/reports.php?action=dashboard');
        const result = await response.json();
        
        if (result.success) {
            updateDashboardStats(result.data);
            updateCharts(result.data);
        }
    } catch (error) {
        console.error('Error loading dashboard data:', error);
    }
}

/**
 * Update dashboard statistics
 */
function updateDashboardStats(stats) {
    // Update stat cards
    const elements = {
        'total-beneficiaries': stats.total_beneficiaries,
        'total-transactions': stats.total_transactions,
        'fraud-alerts': stats.open_fraud_alerts,
        'risk-score': stats.high_risk_beneficiaries
    };
    
    for (const [id, value] of Object.entries(elements)) {
        const element = document.getElementById(id);
        if (element) {
            animateValue(element, 0, value, 1000);
        }
    }
}

/**
 * Animate number value
 */
function animateValue(element, start, end, duration) {
    const range = end - start;
    const increment = range / (duration / 16);
    let current = start;
    
    const timer = setInterval(() => {
        current += increment;
        if (current >= end) {
            element.textContent = end.toLocaleString();
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(current).toLocaleString();
        }
    }, 16);
}

/**
 * Update charts with new data
 */
function updateCharts(data) {
    updateFraudTrendChart(data.transaction_trends);
    updateRiskDistributionChart(data.risk_distribution);
}

/**
 * Load beneficiaries table
 */
async function loadBeneficiaries(page = 1) {
    try {
        const response = await fetch(`../../api/beneficiaries.php?page=${page}`);
        const result = await response.json();
        
        if (result.success) {
            renderBeneficiariesTable(result.data.beneficiaries);
            renderPagination(result.data.pagination);
        }
    } catch (error) {
        console.error('Error loading beneficiaries:', error);
    }
}

/**
 * Render beneficiaries table
 */
function renderBeneficiariesTable(beneficiaries) {
    const tbody = document.getElementById('beneficiaries-table-body');
    if (!tbody) return;
    
    tbody.innerHTML = beneficiaries.map(ben => `
        <tr>
            <td>${ben.full_name}</td>
            <td>${ben.account_number}</td>
            <td>${ben.bank_name}</td>
            <td>${ben.bvn || 'N/A'}</td>
            <td><span class="badge badge-${ben.risk_level}">${ben.risk_level}</span></td>
            <td>${ben.risk_score}%</td>
            <td><span class="badge badge-${getStatusClass(ben.status)}">${ben.status}</span></td>
            <td>
                <button class="btn btn-sm btn-primary" onclick="viewBeneficiary(${ben.id})">
                    <i class="fas fa-eye"></i>
                </button>
                <button class="btn btn-sm btn-warning" onclick="scanBeneficiary(${ben.id})">
                    <i class="fas fa-search"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

/**
 * Scan beneficiary with ML
 */
async function scanBeneficiary(id) {
    try {
        showLoading();
        
        const response = await fetch('../../api/beneficiaries.php?action=scan', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        
        const result = await response.json();
        
        hideLoading();
        
        if (result.success) {
            showNotification(`Risk Score: ${result.data.risk_score}% - ${result.data.risk_level.toUpperCase()}`, 
                result.data.risk_level === 'low' ? 'success' : 'warning');
            loadBeneficiaries();
        } else {
            showNotification(result.message, 'error');
        }
    } catch (error) {
        hideLoading();
        showNotification('Scan failed', 'error');
    }
}

/**
 * Load transactions table
 */
async function loadTransactions(page = 1) {
    try {
        const response = await fetch(`../../api/transactions.php?page=${page}`);
        const result = await response.json();
        
        if (result.success) {
            renderTransactionsTable(result.data.transactions);
        }
    } catch (error) {
        console.error('Error loading transactions:', error);
    }
}

/**
 * Render transactions table
 */
function renderTransactionsTable(transactions) {
    const tbody = document.getElementById('transactions-table-body');
    if (!tbody) return;
    
    tbody.innerHTML = transactions.map(txn => `
        <tr>
            <td>${txn.beneficiary_name || 'N/A'}</td>
            <td>₦${parseFloat(txn.amount).toLocaleString()}</td>
            <td>${txn.payment_type}</td>
            <td>${formatDate(txn.transaction_date)}</td>
            <td><span class="badge badge-${txn.risk_flag}">${txn.risk_flag}</span></td>
            <td>${txn.ml_score}%</td>
            <td>
                <button class="btn btn-sm btn-primary" onclick="analyzeTransaction(${txn.id})">
                    <i class="fas fa-chart-line"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

/**
 * Analyze transaction with ML
 */
async function analyzeTransaction(id) {
    try {
        showLoading();
        
        const response = await fetch('../../api/transactions.php?action=analyze', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        
        const result = await response.json();
        
        hideLoading();
        
        if (result.success) {
            showNotification(`Anomaly Score: ${result.data.anomaly_score}% - ${result.data.risk_level.toUpperCase()}`,
                result.data.risk_level === 'low' ? 'success' : 'warning');
            loadTransactions();
        } else {
            showNotification(result.message, 'error');
        }
    } catch (error) {
        hideLoading();
        showNotification('Analysis failed', 'error');
    }
}

/**
 * Check for duplicate salaries
 */
async function checkDuplicates() {
    try {
        showLoading();
        
        const response = await fetch('../../api/salaries.php?action=check-duplicates', {
            method: 'POST'
        });
        
        const result = await response.json();
        
        hideLoading();
        
        if (result.success) {
            showNotification(`Found ${result.data.duplicates_found} potential duplicates`, 'warning');
            loadSalaries();
        } else {
            showNotification(result.message, 'error');
        }
    } catch (error) {
        hideLoading();
        showNotification('Duplicate check failed', 'error');
    }
}

/**
 * Load salaries table
 */
async function loadSalaries(page = 1) {
    try {
        const response = await fetch(`../../api/salaries.php?page=${page}`);
        const result = await response.json();
        
        if (result.success) {
            renderSalariesTable(result.data.salaries);
        }
    } catch (error) {
        console.error('Error loading salaries:', error);
    }
}

/**
 * Render salaries table
 */
function renderSalariesTable(salaries) {
    const tbody = document.getElementById('salaries-table-body');
    if (!tbody) return;
    
    tbody.innerHTML = salaries.map(sal => `
        <tr>
            <td>${sal.employee_id}</td>
            <td>${sal.employee_name}</td>
            <td>${sal.department}</td>
            <td>₦${parseFloat(sal.salary_amount).toLocaleString()}</td>
            <td>${formatDate(sal.payment_date)}</td>
            <td>${sal.is_duplicate ? '<span class="badge badge-danger">Duplicate</span>' : '<span class="badge badge-success">Verified</span>'}</td>
        </tr>
    `).join('');
}

/**
 * Helper functions
 */
function getStatusClass(status) {
    const classes = {
        'active': 'success',
        'inactive': 'secondary',
        'suspended': 'warning',
        'flagged': 'danger',
        'under_review': 'info'
    };
    return classes[status] || 'secondary';
}

function showLoading() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) overlay.classList.add('active');
}

function hideLoading() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) overlay.classList.remove('active');
}

function showNotification(message, type = 'info') {
    if (typeof window.showNotification === 'function') {
        window.showNotification(message, type);
    } else {
        alert(message);
    }
}

function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-NG', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}
