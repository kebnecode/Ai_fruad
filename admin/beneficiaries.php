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
    <title>Beneficiaries - AI Fraud Detection</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../frontend/assets/css/admin.css">
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-shield-alt"></i>
            <h3>Fraud Detection</h3>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="beneficiaries.php" class="active"><i class="fas fa-users"></i> Beneficiaries</a></li>
            <li><a href="transactions.php"><i class="fas fa-exchange-alt"></i> Transactions</a></li>
            <li><a href="salaries.php"><i class="fas fa-money-check-alt"></i> Salaries</a></li>
            <li><a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="users.php"><i class="fas fa-user-shield"></i> Users</a></li>
            <li><a href="../frontend/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <div class="header-left">
                <button class="toggle-sidebar" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h4>Beneficiaries Management</h4>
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

        <div class="content">
            <div class="page-header">
                <h1>Beneficiaries</h1>
                <p>Manage and monitor payment beneficiaries</p>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>All Beneficiaries</h5>
                    <div>
                        <button class="btn btn-sm btn-warning" onclick="bulkScan()">
                            <i class="fas fa-robot"></i> Bulk Scan
                        </button>
                        <button class="btn btn-sm btn-primary" onclick="showAddModal()">
                            <i class="fas fa-plus"></i> Add New
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <input type="text" class="form-control" id="searchInput" placeholder="Search beneficiaries...">
                        </div>
                        <div class="col-md-3">
                            <select class="form-control" id="riskFilter">
                                <option value="">All Risk Levels</option>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Account Number</th>
                                    <th>Bank</th>
                                    <th>BVN</th>
                                    <th>Risk Level</th>
                                    <th>Risk Score</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="beneficiaries-table-body">
                                <tr><td colspan="8" class="text-center">Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../frontend/assets/js/main.js"></script>
    <script src="../frontend/assets/js/dashboard.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
        
        function showAddModal() {
            alert('Add beneficiary modal - Implement as needed');
        }
        
        async function bulkScan() {
            if (!confirm('This will scan all active beneficiaries. Continue?')) return;
            
            try {
                showLoading();
                const response = await fetch('../api/beneficiaries.php?action=bulk-scan', {
                    method: 'POST'
                });
                const result = await response.json();
                hideLoading();
                
                if (result.success) {
                    showNotification(`Scanned ${result.data.total_scanned} beneficiaries. ${result.data.high_risk_count} high risk found.`, 'warning');
                    loadBeneficiaries();
                }
            } catch (error) {
                hideLoading();
                showNotification('Bulk scan failed', 'error');
            }
        }
        
        function viewBeneficiary(id) {
            window.location.href = `beneficiaries.php?action=view&id=${id}`;
        }
        
        // Load on page load
        loadBeneficiaries();
    </script>
</body>
</html>
