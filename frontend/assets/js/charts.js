/**
 * Charts Configuration - Chart.js
 */

/**
 * Initialize fraud trend chart (Line Chart)
 */
function updateFraudTrendChart(trends) {
    const ctx = document.getElementById('fraudTrendChart');
    if (!ctx) return;
    
    if (dashboardCharts.fraudTrend) {
        dashboardCharts.fraudTrend.destroy();
    }
    
    const labels = trends.map(t => t.date);
    const data = trends.map(t => t.count);
    
    dashboardCharts.fraudTrend = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Transactions',
                data: data,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

/**
 * Initialize risk distribution chart (Pie Chart)
 */
function updateRiskDistributionChart(distribution) {
    const ctx = document.getElementById('riskDistributionChart');
    if (!ctx) return;
    
    if (dashboardCharts.riskDistribution) {
        dashboardCharts.riskDistribution.destroy();
    }
    
    const labels = distribution.map(d => d.risk_level);
    const data = distribution.map(d => d.count);
    const colors = {
        'low': '#10b981',
        'medium': '#f59e0b',
        'high': '#ef4444',
        'critical': '#dc2626'
    };
    
    dashboardCharts.riskDistribution = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: labels.map(l => colors[l] || '#64748b')
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

/**
 * Create transaction volume chart (Bar Chart)
 */
function createTransactionVolumeChart(data) {
    const ctx = document.getElementById('transactionVolumeChart');
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Transaction Volume',
                data: data.values,
                backgroundColor: '#2563eb',
                borderColor: '#1e40af',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

/**
 * Create department fraud chart (Horizontal Bar)
 */
function createDepartmentFraudChart(data) {
    const ctx = document.getElementById('departmentFraudChart');
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Fraud Cases',
                data: data.values,
                backgroundColor: '#ef4444',
                borderColor: '#dc2626',
                borderWidth: 1
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                x: {
                    beginAtZero: true
                }
            }
        }
    });
}

/**
 * Create payment type distribution chart (Polar Area)
 */
function createPaymentTypeChart(data) {
    const ctx = document.getElementById('paymentTypeChart');
    if (!ctx) return;
    
    const colors = ['#2563eb', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'];
    
    new Chart(ctx, {
        type: 'polarArea',
        data: {
            labels: data.labels,
            datasets: [{
                data: data.values,
                backgroundColor: colors.map(c => c + '80'),
                borderColor: colors,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}
