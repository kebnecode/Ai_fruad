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
    <title>Reports - AI Fraud Detection</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/assets/css/admin.css">
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand"><i class="fas fa-shield-alt"></i><h3>Fraud Detection</h3></div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="beneficiaries.php"><i class="fas fa-users"></i> Beneficiaries</a></li>
            <li><a href="transactions.php"><i class="fas fa-exchange-alt"></i> Transactions</a></li>
            <li><a href="salaries.php"><i class="fas fa-money-check-alt"></i> Salaries</a></li>
            <li><a href="reports.php" class="active"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="users.php"><i class="fas fa-user-shield"></i> Users</a></li>
            <li><a href="../frontend/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <div class="header-left">
                <button class="toggle-sidebar" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h4>Fraud Reports</h4>
            </div>
            <div class="header-right">
                <div class="user-menu">
                    <div class="user-avatar"><?php echo strtoupper(substr($user['username'], 0, 1)); ?></div>
                    <div class="user-info"><h6><?php echo htmlspecialchars($user['username']); ?></h6><small><?php echo ucfirst($user['role']); ?></small></div>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="page-header">
                <h1>Fraud Reports</h1>
                <p>View and manage fraud detection reports</p>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>All Reports</h5>
                    <button class="btn btn-sm btn-primary" onclick="exportReports()">
                        <i class="fas fa-download"></i> Export CSV
                    </button>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <select class="form-control" id="severityFilter">
                                <option value="">All Severities</option>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-control" id="statusFilter">
                                <option value="">All Statuses</option>
                                <option value="open">Open</option>
                                <option value="investigating">Investigating</option>
                                <option value="resolved">Resolved</option>
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Title</th>
                                    <th>Severity</th>
                                    <th>Status</th>
                                    <th>Created By</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="reports-table-body">
                                <tr><td colspan="7" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../frontend/assets/js/main.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
        
        async function loadReports() {
            try {
                const response = await fetch('../api/reports.php?action=reports');
                const result = await response.json();
                
                if (result.success) {
                    const tbody = document.getElementById('reports-table-body');
                    tbody.innerHTML = result.data.reports.map(report => `
                        <tr>
                            <td>${report.report_type.replace('_', ' ').toUpperCase()}</td>
                            <td>${report.title}</td>
                            <td><span class="badge badge-${report.severity}">${report.severity}</span></td>
                            <td><span class="badge badge-${report.status === 'open' ? 'danger' : 'success'}">${report.status}</span></td>
                            <td>${report.created_by_name || 'System'}</td>
                            <td>${new Date(report.created_at).toLocaleDateString()}</td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="viewReport(${report.id})">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    `).join('');
                }
            } catch (error) {
                console.error('Error loading reports:', error);
            }
        }
        
        function viewReport(id) {
            alert('View report details - ID: ' + id);
        }
        
        function exportReports() {
            alert('Export functionality - Implement CSV/PDF export');
        }
        
        loadReports();
    </script>
</body>
</html>
