<?php
require_once '../includes/session.php';
requireLogin();
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AI Fraud Detection</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/assets/css/admin.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-shield-alt"></i>
            <h3>Fraud Detection</h3>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="beneficiaries.php"><i class="fas fa-users"></i> Beneficiaries</a></li>
            <li><a href="transactions.php"><i class="fas fa-exchange-alt"></i> Transactions</a></li>
            <li><a href="salaries.php"><i class="fas fa-money-check-alt"></i> Salaries</a></li>
            <li><a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="users.php"><i class="fas fa-user-shield"></i> Users</a></li>
            <li><a href="../frontend/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <button class="toggle-sidebar" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <h4>Dashboard</h4>
            </div>
            <div class="header-right">
                <div class="user-menu">
                    <div class="user-avatar"><?php echo strtoupper(substr($user['username'], 0, 1)); ?></div>
                    <div class="user-info">
                        <h6><?php echo htmlspecialchars($user['username']); ?></h6>
                        <small><?php echo ucfirst($user['role']); ?></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="page-header">
                <h1>Dashboard Overview</h1>
                <p>Monitor and analyze fraud detection activities</p>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card-admin">
                    <div class="stat-icon-admin bg-primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-details">
                        <h3 id="total-beneficiaries">0</h3>
                        <p>Total Beneficiaries</p>
                    </div>
                </div>
                <div class="stat-card-admin">
                    <div class="stat-icon-admin bg-success">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-details">
                        <h3 id="total-transactions">0</h3>
                        <p>Total Transactions</p>
                    </div>
                </div>
                <div class="stat-card-admin">
                    <div class="stat-icon-admin bg-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-details">
                        <h3 id="fraud-alerts">0</h3>
                        <p>Open Fraud Alerts</p>
                    </div>
                </div>
                <div class="stat-card-admin">
                    <div class="stat-icon-admin bg-warning">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-details">
                        <h3 id="risk-score">0</h3>
                        <p>High Risk Beneficiaries</p>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="charts-grid">
                <div class="chart-container">
                    <h5><i class="fas fa-chart-line"></i> Fraud Trends (Last 30 Days)</h5>
                    <canvas id="fraudTrendChart"></canvas>
                </div>
                <div class="chart-container">
                    <h5><i class="fas fa-chart-pie"></i> Risk Distribution</h5>
                    <canvas id="riskDistributionChart"></canvas>
                </div>
            </div>

            <!-- Recent Alerts -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-bell"></i> Recent Fraud Alerts</h5>
                    <a href="reports.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Title</th>
                                    <th>Severity</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody id="recent-alerts-body">
                                <tr>
                                    <td colspan="5" class="text-center">Loading...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <a href="beneficiaries.php" class="btn btn-primary w-100">
                                <i class="fas fa-user-plus"></i> Add Beneficiary
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="transactions.php" class="btn btn-success w-100">
                                <i class="fas fa-plus-circle"></i> New Transaction
                            </a>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-warning w-100" onclick="checkDuplicates()">
                                <i class="fas fa-search"></i> Check Duplicates
                            </button>
                        </div>
                        <div class="col-md-3">
                            <a href="reports.php" class="btn btn-info w-100">
                                <i class="fas fa-file-export"></i> Generate Report
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../frontend/assets/js/main.js"></script>
    <script src="../frontend/assets/js/charts.js"></script>
    <script src="../frontend/assets/js/dashboard.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
        
        // Load recent alerts
        async function loadRecentAlerts() {
            try {
                const response = await fetch('../api/reports.php?action=reports&per_page=10');
                const result = await response.json();
                
                if (result.success) {
                    const tbody = document.getElementById('recent-alerts-body');
                    tbody.innerHTML = result.data.reports.map(report => `
                        <tr>
                            <td>${report.report_type.replace('_', ' ').toUpperCase()}</td>
                            <td>${report.title}</td>
                            <td><span class="badge badge-${report.severity}">${report.severity}</span></td>
                            <td><span class="badge badge-${report.status === 'open' ? 'danger' : 'success'}">${report.status}</span></td>
                            <td>${new Date(report.created_at).toLocaleDateString()}</td>
                        </tr>
                    `).join('');
                }
            } catch (error) {
                console.error('Error loading alerts:', error);
            }
        }
        
        loadRecentAlerts();
    </script>
</body>
</html>
