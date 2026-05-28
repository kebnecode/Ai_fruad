<?php
/**
 * Transactions API
 */
header('Content-Type: application/json');
require_once '../includes/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET - List transactions
if ($method === 'GET') {
    try {
        $db = getDB();
        
        // Get suspicious transactions
        if ($action === 'suspicious') {
            $stmt = $db->prepare("
                SELECT t.*, b.full_name as beneficiary_name 
                FROM transactions t
                JOIN beneficiaries b ON t.beneficiary_id = b.id
                WHERE t.risk_flag IN ('high', 'critical')
                ORDER BY t.ml_score DESC
            ");
            $stmt->execute();
            $transactions = $stmt->fetchAll();
            successResponse('Suspicious transactions retrieved', $transactions);
        }
        
        // List all transactions with pagination
        $page = (int)($_GET['page'] ?? 1);
        $per_page = (int)($_GET['per_page'] ?? 20);
        $search = sanitizeInput($_GET['search'] ?? '');
        $risk_flag = sanitizeInput($_GET['risk_flag'] ?? '');
        $payment_type = sanitizeInput($_GET['payment_type'] ?? '');
        
        $where = [];
        $params = [];
        
        if ($search) {
            $where[] = "(t.description LIKE :search OR b.full_name LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        if ($risk_flag) {
            $where[] = "t.risk_flag = :risk_flag";
            $params[':risk_flag'] = $risk_flag;
        }
        
        if ($payment_type) {
            $where[] = "t.payment_type = :payment_type";
            $params[':payment_type'] = $payment_type;
        }
        
        $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        
        // Get total count
        $countStmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM transactions t
            LEFT JOIN beneficiaries b ON t.beneficiary_id = b.id
            {$where_clause}
        ");
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];
        
        // Get paginated results
        $pagination = getPagination($total, $per_page, $page);
        $params[':offset'] = $pagination['offset'];
        $params[':per_page'] = $per_page;
        
        $stmt = $db->prepare("
            SELECT t.*, b.full_name as beneficiary_name, b.account_number
            FROM transactions t
            LEFT JOIN beneficiaries b ON t.beneficiary_id = b.id
            {$where_clause}
            ORDER BY t.transaction_date DESC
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
        $transactions = $stmt->fetchAll();
        
        successResponse('Transactions retrieved', [
            'transactions' => $transactions,
            'pagination' => $pagination
        ]);
        
    } catch (PDOException $e) {
        error_log("Get Transactions Error: " . $e->getMessage());
        errorResponse('Failed to retrieve transactions', 500);
    }
}

// POST - Create or analyze transaction
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Analyze transaction with ML
    if ($action === 'analyze') {
        $id = (int)($input['id'] ?? 0);
        
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT t.*, b.full_name as beneficiary_name
                FROM transactions t
                JOIN beneficiaries b ON t.beneficiary_id = b.id
                WHERE t.id = :id
            ");
            $stmt->execute([':id' => $id]);
            $transaction = $stmt->fetch();
            
            if (!$transaction) {
                errorResponse('Transaction not found', 404);
            }
            
            // Get historical average for beneficiary
            $avgStmt = $db->prepare("
                SELECT AVG(amount) as avg_amount, COUNT(*) as txn_count
                FROM transactions
                WHERE beneficiary_id = :beneficiary_id
            ");
            $avgStmt->execute([':beneficiary_id' => $transaction['beneficiary_id']]);
            $historical = $avgStmt->fetch();
            
            // Call ML service
            $ml_result = callMLService('/api/detect-anomalies', [
                'amount' => $transaction['amount'],
                'beneficiary_id' => $transaction['beneficiary_id'],
                'payment_type' => $transaction['payment_type'],
                'transaction_date' => $transaction['transaction_date'],
                'historical_avg' => $historical['avg_amount'] ?? 0,
                'transaction_count' => $historical['txn_count'] ?? 0
            ]);
            
            if (isset($ml_result['error'])) {
                errorResponse('ML analysis failed: ' . $ml_result['error'], 500);
            }
            
            // Update transaction with ML score
            $updateStmt = $db->prepare("
                UPDATE transactions 
                SET ml_score = :ml_score,
                    risk_flag = :risk_flag,
                    status = CASE 
                        WHEN :risk_flag IN ('high', 'critical') THEN 'flagged'
                        ELSE status 
                    END
                WHERE id = :id
            ");
            
            $updateStmt->execute([
                ':ml_score' => $ml_result['anomaly_score'],
                ':risk_flag' => $ml_result['risk_level'],
                ':id' => $id
            ]);
            
            // Create fraud report if high risk
            if ($ml_result['risk_level'] in ['high', 'critical']) {
                $reportStmt = $db->prepare("
                    INSERT INTO fraud_reports (report_type, title, description, severity, related_entity_type, related_entity_id, evidence_data, created_by)
                    VALUES ('transaction_anomaly', :title, :description, :severity, 'transaction', :entity_id, :evidence, :user_id)
                ");
                
                $reportStmt->execute([
                    ':title' => 'Suspicious Transaction Detected',
                    ':description' => 'Transaction ID ' . $id . ' flagged with anomaly score: ' . $ml_result['anomaly_score'],
                    ':severity' => $ml_result['risk_level'],
                    ':entity_id' => $id,
                    ':evidence' => json_encode($ml_result),
                    ':user_id' => $_SESSION['user_id']
                ]);
            }
            
            logAudit('transaction_analyzed', 'transactions', $id, null, $ml_result);
            
            successResponse('Transaction analyzed successfully', $ml_result);
            
        } catch (PDOException $e) {
            error_log("Analyze Transaction Error: " . $e->getMessage());
            errorResponse('Analysis failed', 500);
        }
    }
    
    // Create new transaction
    try {
        $db = getDB();
        
        $beneficiary_id = (int)($input['beneficiary_id'] ?? 0);
        $amount = floatval($input['amount'] ?? 0);
        $transaction_date = sanitizeInput($input['transaction_date'] ?? date('Y-m-d H:i:s'));
        $description = sanitizeInput($input['description'] ?? '');
        $payment_type = sanitizeInput($input['payment_type'] ?? 'other');
        
        if ($beneficiary_id <= 0 || $amount <= 0) {
            errorResponse('Beneficiary ID and amount are required');
        }
        
        $stmt = $db->prepare("
            INSERT INTO transactions (beneficiary_id, amount, transaction_date, description, payment_type)
            VALUES (:beneficiary_id, :amount, :transaction_date, :description, :payment_type)
        ");
        
        $stmt->execute([
            ':beneficiary_id' => $beneficiary_id,
            ':amount' => $amount,
            ':transaction_date' => $transaction_date,
            ':description' => $description,
            ':payment_type' => $payment_type
        ]);
        
        $id = $db->lastInsertId();
        logAudit('transaction_created', 'transactions', $id);
        
        successResponse('Transaction created successfully', ['id' => $id]);
        
    } catch (PDOException $e) {
        error_log("Create Transaction Error: " . $e->getMessage());
        errorResponse('Failed to create transaction', 500);
    }
}

errorResponse('Invalid request', 405);
?>
