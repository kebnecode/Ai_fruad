<?php
/**
 * Reports API
 */
header('Content-Type: application/json');
require_once '../includes/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET - Get dashboard statistics
if ($method === 'GET') {
    try {
        $db = getDB();
        
        // Dashboard stats
        if ($action === 'dashboard') {
            $stats = [];
            
            // Total beneficiaries
            $stmt = $db->query("SELECT COUNT(*) as total FROM beneficiaries");
            $stats['total_beneficiaries'] = $stmt->fetch()['total'];
            
            // Total transactions
            $stmt = $db->query("SELECT COUNT(*) as total FROM transactions");
            $stats['total_transactions'] = $stmt->fetch()['total'];
            
            // Total fraud alerts
            $stmt = $db->query("SELECT COUNT(*) as total FROM fraud_reports WHERE status = 'open'");
            $stats['open_fraud_alerts'] = $stmt->fetch()['total'];
            
            // High risk beneficiaries
            $stmt = $db->query("SELECT COUNT(*) as total FROM beneficiaries WHERE risk_level IN ('high', 'critical')");
            $stats['high_risk_beneficiaries'] = $stmt->fetch()['total'];
            
            // Duplicate salaries
            $stmt = $db->query("SELECT COUNT(*) as total FROM salaries WHERE is_duplicate = 1");
            $stats['duplicate_salaries'] = $stmt->fetch()['total'];
            
            // Total amount flagged
            $stmt = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE risk_flag IN ('high', 'critical')");
            $stats['flagged_amount'] = $stmt->fetch()['total'];
            
            // Risk distribution
            $stmt = $db->query("
                SELECT risk_level, COUNT(*) as count 
                FROM beneficiaries 
                GROUP BY risk_level
            ");
            $stats['risk_distribution'] = $stmt->fetchAll();
            
            // Recent fraud reports
            $stmt = $db->query("
                SELECT * FROM fraud_reports 
                ORDER BY created_at DESC 
                LIMIT 10
            ");
            $stats['recent_reports'] = $stmt->fetchAll();
            
            // Transaction trends (last 30 days)
            $stmt = $db->query("
                SELECT DATE(transaction_date) as date, COUNT(*) as count, SUM(amount) as total_amount
                FROM transactions
                WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY DATE(transaction_date)
                ORDER BY date ASC
            ");
            $stats['transaction_trends'] = $stmt->fetchAll();
            
            successResponse('Dashboard statistics retrieved', $stats);
        }
        
        // Get fraud reports
        if ($action === 'reports') {
            $page = (int)($_GET['page'] ?? 1);
            $per_page = (int)($_GET['per_page'] ?? 20);
            $severity = sanitizeInput($_GET['severity'] ?? '');
            $status = sanitizeInput($_GET['status'] ?? '');
            $report_type = sanitizeInput($_GET['report_type'] ?? '');
            
            $where = [];
            $params = [];
            
            if ($severity) {
                $where[] = "severity = :severity";
                $params[':severity'] = $severity;
            }
            
            if ($status) {
                $where[] = "status = :status";
                $params[':status'] = $status;
            }
            
            if ($report_type) {
                $where[] = "report_type = :report_type";
                $params[':report_type'] = $report_type;
            }
            
            $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
            
            // Get total count
            $countStmt = $db->prepare("SELECT COUNT(*) as total FROM fraud_reports {$where_clause}");
            $countStmt->execute($params);
            $total = $countStmt->fetch()['total'];
            
            // Get paginated results
            $pagination = getPagination($total, $per_page, $page);
            $params[':offset'] = $pagination['offset'];
            $params[':per_page'] = $per_page;
            
            $stmt = $db->prepare("
                SELECT fr.*, u.username as created_by_name
                FROM fraud_reports fr
                LEFT JOIN users u ON fr.created_by = u.id
                {$where_clause}
                ORDER BY fr.created_at DESC
                LIMIT :per_page OFFSET :offset
            ");
            
            foreach ($params as $key => $value) {
                if ($key === ':per_page' || $key === ':offset') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }
            
            $stmt->execute();
            $reports = $stmt->fetchAll();
            
            successResponse('Reports retrieved', [
                'reports' => $reports,
                'pagination' => $pagination
            ]);
        }
        
    } catch (PDOException $e) {
        error_log("Get Reports Error: " . $e->getMessage());
        errorResponse('Failed to retrieve reports', 500);
    }
}

// POST - Update report status
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($action === 'update-status') {
        $id = (int)($input['id'] ?? 0);
        $status = sanitizeInput($input['status'] ?? '');
        
        if (!in_array($status, ['open', 'investigating', 'resolved', 'false_positive'])) {
            errorResponse('Invalid status', 400);
        }
        
        try {
            $db = getDB();
            $stmt = $db->prepare("
                UPDATE fraud_reports 
                SET status = :status,
                    resolved_at = CASE WHEN :status IN ('resolved', 'false_positive') THEN NOW() ELSE resolved_at END
                WHERE id = :id
            ");
            
            $stmt->execute([
                ':status' => $status,
                ':id' => $id
            ]);
            
            if ($stmt->rowCount() === 0) {
                errorResponse('Report not found', 404);
            }
            
            logAudit('report_status_updated', 'fraud_reports', $id);
            
            successResponse('Report status updated');
            
        } catch (PDOException $e) {
            error_log("Update Report Error: " . $e->getMessage());
            errorResponse('Failed to update report', 500);
        }
    }
}

errorResponse('Invalid request', 405);
?>
