<?php
/**
 * Salaries API
 */
header('Content-Type: application/json');
require_once '../includes/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET - List salaries
if ($method === 'GET') {
    try {
        $db = getDB();
        
        // Get duplicates
        if ($action === 'duplicates') {
            $stmt = $db->prepare("
                SELECT s1.*, s2.employee_name as duplicate_of_name, s2.employee_id as duplicate_of_id
                FROM salaries s1
                LEFT JOIN salaries s2 ON s1.duplicate_of = s2.id
                WHERE s1.is_duplicate = 1
                ORDER BY s1.payment_date DESC
            ");
            $stmt->execute();
            $salaries = $stmt->fetchAll();
            successResponse('Duplicate salaries retrieved', $salaries);
        }
        
        // List all salaries with pagination
        $page = (int)($_GET['page'] ?? 1);
        $per_page = (int)($_GET['per_page'] ?? 20);
        $search = sanitizeInput($_GET['search'] ?? '');
        $department = sanitizeInput($_GET['department'] ?? '');
        $is_duplicate = $_GET['is_duplicate'] ?? '';
        
        $where = [];
        $params = [];
        
        if ($search) {
            $where[] = "(employee_name LIKE :search OR employee_id LIKE :search OR account_number LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        if ($department) {
            $where[] = "department = :department";
            $params[':department'] = $department;
        }
        
        if ($is_duplicate !== '') {
            $where[] = "is_duplicate = :is_duplicate";
            $params[':is_duplicate'] = (int)$is_duplicate;
        }
        
        $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        
        // Get total count
        $countStmt = $db->prepare("SELECT COUNT(*) as total FROM salaries {$where_clause}");
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];
        
        // Get paginated results
        $pagination = getPagination($total, $per_page, $page);
        $params[':offset'] = $pagination['offset'];
        $params[':per_page'] = $per_page;
        
        $stmt = $db->prepare("
            SELECT * FROM salaries 
            {$where_clause}
            ORDER BY payment_date DESC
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
        $salaries = $stmt->fetchAll();
        
        successResponse('Salaries retrieved', [
            'salaries' => $salaries,
            'pagination' => $pagination
        ]);
        
    } catch (PDOException $e) {
        error_log("Get Salaries Error: " . $e->getMessage());
        errorResponse('Failed to retrieve salaries', 500);
    }
}

// POST - Check for duplicates
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Check duplicates with ML
    if ($action === 'check-duplicates') {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM salaries ORDER BY payment_date DESC");
            $stmt->execute();
            $salaries = $stmt->fetchAll();
            
            if (empty($salaries)) {
                errorResponse('No salary records to analyze', 400);
            }
            
            // Call ML service
            $ml_result = callMLService('/api/detect-duplicates', [
                'salaries' => $salaries,
                'threshold' => 0.75
            ]);
            
            if (isset($ml_result['error'])) {
                errorResponse('Duplicate detection failed: ' . $ml_result['error'], 500);
            }
            
            // Update database with duplicates
            $duplicate_count = 0;
            foreach ($ml_result['duplicates'] as $duplicate) {
                $record_2_index = $duplicate['record_2']['index'];
                $record_1_index = $duplicate['record_1']['index'];
                
                // Mark record 2 as duplicate of record 1
                $updateStmt = $db->prepare("
                    UPDATE salaries 
                    SET is_duplicate = 1,
                        duplicate_of = :duplicate_of,
                        status = 'suspected_duplicate'
                    WHERE id = :id
                ");
                
                $updateStmt->execute([
                    ':duplicate_of' => $salaries[$record_1_index]['id'],
                    ':id' => $salaries[$record_2_index]['id']
                ]);
                
                $duplicate_count++;
                
                // Create fraud report
                $reportStmt = $db->prepare("
                    INSERT INTO fraud_reports (report_type, title, description, severity, related_entity_type, related_entity_id, evidence_data, created_by)
                    VALUES ('duplicate_salary', :title, :description, :severity, 'salary', :entity_id, :evidence, :user_id)
                ");
                
                $reportStmt->execute([
                    ':title' => 'Duplicate Salary Detected',
                    ':description' => 'Potential duplicate: ' . $duplicate['record_1']['employee_name'] . ' and ' . $duplicate['record_2']['employee_name'],
                    ':severity' => $duplicate['confidence'] === 'very_high' ? 'critical' : ($duplicate['confidence'] === 'high' ? 'high' : 'medium'),
                    ':entity_id' => $salaries[$record_2_index]['id'],
                    ':evidence' => json_encode($duplicate),
                    ':user_id' => $_SESSION['user_id']
                ]);
            }
            
            logAudit('duplicate_check_performed', 'salaries', null, null, $ml_result);
            
            successResponse('Duplicate check completed', [
                'total_records' => count($salaries),
                'duplicates_found' => $duplicate_count,
                'details' => $ml_result['duplicates']
            ]);
            
        } catch (PDOException $e) {
            error_log("Check Duplicates Error: " . $e->getMessage());
            errorResponse('Duplicate check failed', 500);
        }
    }
    
    // Create new salary record
    try {
        $db = getDB();
        
        $employee_id = sanitizeInput($input['employee_id'] ?? '');
        $employee_name = sanitizeInput($input['employee_name'] ?? '');
        $department = sanitizeInput($input['department'] ?? '');
        $salary_amount = floatval($input['salary_amount'] ?? 0);
        $payment_date = sanitizeInput($input['payment_date'] ?? date('Y-m-d'));
        $account_number = sanitizeInput($input['account_number'] ?? '');
        
        if (empty($employee_id) || empty($employee_name) || empty($department) || $salary_amount <= 0) {
            errorResponse('All fields are required');
        }
        
        $stmt = $db->prepare("
            INSERT INTO salaries (employee_id, employee_name, department, salary_amount, payment_date, account_number)
            VALUES (:employee_id, :employee_name, :department, :salary_amount, :payment_date, :account_number)
        ");
        
        $stmt->execute([
            ':employee_id' => $employee_id,
            ':employee_name' => $employee_name,
            ':department' => $department,
            ':salary_amount' => $salary_amount,
            ':payment_date' => $payment_date,
            ':account_number' => $account_number
        ]);
        
        $id = $db->lastInsertId();
        logAudit('salary_created', 'salaries', $id);
        
        successResponse('Salary record created successfully', ['id' => $id]);
        
    } catch (PDOException $e) {
        error_log("Create Salary Error: " . $e->getMessage());
        errorResponse('Failed to create salary record', 500);
    }
}

errorResponse('Invalid request', 405);
?>
