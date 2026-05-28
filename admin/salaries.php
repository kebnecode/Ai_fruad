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
    <title>Salaries - AI Fraud Detection</title>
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
            <li><a href="salaries.php" class="active"><i class="fas fa-money-check-alt"></i> Salaries</a></li>
            <li><a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a></li>
            <li><a href="users.php"><i class="fas fa-user-shield"></i> Users</a></li>
            <li><a href="../frontend/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <div class="header-left">
                <button class="toggle-sidebar" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
                <h4>Salary Duplicate Checker</h4>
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
                <h1>Salary Records</h1>
                <p>Detect and manage duplicate salary payments</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card-admin">
                    <div class="stat-icon-admin bg-primary"><i class="fas fa-users"></i></div>
                    <div class="stat-details"><h3 id="total-salaries">0</h3><p>Total Records</p></div>
                </div>
                <div class="stat-card-admin">
                    <div class="stat-icon-admin bg-danger"><i class="fas fa-copy"></i></div>
                    <div class="stat-details"><h3 id="duplicate-count">0</h3><p>Duplicates Found</p></div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h5>All Salary Records</h5>
                    <button class="btn btn-sm btn-warning" onclick="checkDuplicates()">
                        <i class="fas fa-search"></i> Check Duplicates
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Employee ID</th>
                                    <th>Name</th>
                                    <th>Department</th>
                                    <th>Salary</th>
                                    <th>Payment Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="salaries-table-body">
                                <tr><td colspan="6" class="text-center">Loading...</td></tr>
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
        loadSalaries();
    </script>
</body>
</html>
