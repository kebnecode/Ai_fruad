<?php
/**
 * Beneficiaries API
 */
header('Content-Type: application/json');
require_once '../includes/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET - List beneficiaries
if ($method === 'GET') {
    try {
        $db = getDB();
        
        // Get high-risk beneficiaries
        if ($action === 'high-risk') {
            $stmt = $db->prepare("
                SELECT * FROM beneficiaries 
                WHERE risk_level IN ('high', 'critical') 
                ORDER BY risk_score DESC
            ");
            $stmt->execute();
            $beneficiaries = $stmt->fetchAll();
            successResponse('High-risk beneficiaries retrieved', $beneficiaries);
        }
        
        // Get single beneficiary
        if ($action === 'get') {
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $db->prepare("SELECT * FROM beneficiaries WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $beneficiary = $stmt->fetch();
            
            if (!$beneficiary) {
                errorResponse('Beneficiary not found', 404);
            }
            
            successResponse('Beneficiary retrieved', $beneficiary);
        }
        
        // List all beneficiaries with pagination
        $page = (int)($_GET['page'] ?? 1);
        $per_page = (int)($_GET['per_page'] ?? 20);
        $search = sanitizeInput($_GET['search'] ?? '');
        $risk_level = sanitizeInput($_GET['risk_level'] ?? '');
        $status = sanitizeInput($_GET['status'] ?? '');
        
        $where = [];
        $params = [];
        
        if ($search) {
            $where[] = "(full_name LIKE :search OR account_number LIKE :search OR bvn LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        if ($risk_level) {
            $where[] = "risk_level = :risk_level";
            $params[':risk_level'] = $risk_level;
        }
        
        if ($status) {
            $where[] = "status = :status";
            $params[':status'] = $status;
        }
        
        $where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        
        // Get total count
        $countStmt = $db->prepare("SELECT COUNT(*) as total FROM beneficiaries {$where_clause}");
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];
        
        // Get paginated results
        $pagination = getPagination($total, $per_page, $page);
        $params[':offset'] = $pagination['offset'];
        $params[':per_page'] = $per_page;
        
        $stmt = $db->prepare("
            SELECT * FROM beneficiaries 
            {$where_clause}
            ORDER BY created_at DESC 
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
        $beneficiaries = $stmt->fetchAll();
        
        successResponse('Beneficiaries retrieved', [
            'beneficiaries' => $beneficiaries,
            'pagination' => $pagination
        ]);
        
    } catch (PDOException $e) {
        error_log("Get Beneficiaries Error: " . $e->getMessage());
        errorResponse('Failed to retrieve beneficiaries', 500);
    }
}

// POST - Create or scan beneficiary
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Scan beneficiary with ML
    if ($action === 'scan') {
        $id = (int)($input['id'] ?? 0);
        
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM beneficiaries WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $beneficiary = $stmt->fetch();
            
            if (!$beneficiary) {
                errorResponse('Beneficiary not found', 404);
            }
            
            // Call ML service
            $ml_result = callMLService('/api/detect-fake-beneficiary', [
                'full_name' => $beneficiary['full_name'],
                'account_number' => $beneficiary['account_number'],
                'bank_name' => $beneficiary['bank_name'],
                'bvn' => $beneficiary['bvn'],
                'phone' => $beneficiary['phone'],
                'email' => $beneficiary['email'],
                'registration_date' => $beneficiary['registration_date']
            ]);
            
            if (isset($ml_result['error'])) {
                errorResponse('ML scan failed: ' . $ml_result['error'], 500);
            }
            
            // Update beneficiary with risk score
            $updateStmt = $db->prepare("
                UPDATE beneficiaries 
                SET risk_score = :risk_score, 
                    risk_level = :risk_level,
                    status = CASE 
                        WHEN :risk_level = 'critical' THEN 'flagged'
                        WHEN :risk_level = 'high' THEN 'under_review'
                        ELSE status 
                    END
                WHERE id = :id
            ");
            
            $updateStmt->execute([
                ':risk_score' => $ml_result['risk_score'],
                ':risk_level' => $ml_result['risk_level'],
                ':id' => $id
            ]);
            
            logAudit('beneficiary_scanned', 'beneficiaries', $id, null, $ml_result);
            
            successResponse('Beneficiary scanned successfully', $ml_result);
            
        } catch (PDOException $e) {
            error_log("Scan Beneficiary Error: " . $e->getMessage());
            errorResponse('Scan failed', 500);
        }
    }
    
    // Bulk scan beneficiaries
    if ($action === 'bulk-scan') {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM beneficiaries WHERE status = 'active'");
            $stmt->execute();
            $beneficiaries = $stmt->fetchAll();
            
            if (empty($beneficiaries)) {
                errorResponse('No beneficiaries to scan', 400);
            }
            
            // Call ML service for bulk scan
            $ml_result = callMLService('/api/scan-beneficiaries', [
                'beneficiaries' => $beneficiaries
            ]);
            
            if (isset($ml_result['error'])) {
                errorResponse('Bulk scan failed: ' . $ml_result['error'], 500);
            }
            
            // Update all beneficiaries
            foreach ($ml_result['results'] as $result) {
                $updateStmt = $db->prepare("
                    UPDATE beneficiaries 
                    SET risk_score = :risk_score, 
                        risk_level = :risk_level
                    WHERE id = :id
                ");
                
                $updateStmt->execute([
                    ':risk_score' => $result['risk_score'],
                    ':risk_level' => $result['risk_level'],
                    ':id' => $result['beneficiary_id']
                ]);
            }
            
            logAudit('bulk_scan_performed', 'beneficiaries', null, null, $ml_result);
            
            successResponse('Bulk scan completed', $ml_result);
            
        } catch (PDOException $e) {
            error_log("Bulk Scan Error: " . $e->getMessage());
            errorResponse('Bulk scan failed', 500);
        }
    }
    
    // Create new beneficiary
    try {
        $db = getDB();
        
        $full_name = sanitizeInput($input['full_name'] ?? '');
        $account_number = sanitizeInput($input['account_number'] ?? '');
        $bank_name = sanitizeInput($input['bank_name'] ?? '');
        $bvn = sanitizeInput($input['bvn'] ?? '');
        $phone = sanitizeInput($input['phone'] ?? '');
        $email = sanitizeInput($input['email'] ?? '');
        $address = sanitizeInput($input['address'] ?? '');
        $registration_date = sanitizeInput($input['registration_date'] ?? date('Y-m-d'));
        
        if (empty($full_name) || empty($account_number) || empty($bank_name)) {
            errorResponse('Full name, account number, and bank name are required');
        }
        
        $stmt = $db->prepare("
            INSERT INTO beneficiaries (full_name, account_number, bank_name, bvn, phone, email, address, registration_date)
            VALUES (:full_name, :account_number, :bank_name, :bvn, :phone, :email, :address, :registration_date)
        ");
        
        $stmt->execute([
            ':full_name' => $full_name,
            ':account_number' => $account_number,
            ':bank_name' => $bank_name,
            ':bvn' => $bvn ?: null,
            ':phone' => $phone ?: null,
            ':email' => $email ?: null,
            ':address' => $address ?: null,
            ':registration_date' => $registration_date
        ]);
        
        $id = $db->lastInsertId();
        logAudit('beneficiary_created', 'beneficiaries', $id);
        
        successResponse('Beneficiary created successfully', ['id' => $id]);
        
    } catch (PDOException $e) {
        error_log("Create Beneficiary Error: " . $e->getMessage());
        errorResponse('Failed to create beneficiary', 500);
    }
}

// PUT - Update beneficiary
if ($method === 'PUT') {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = (int)($input['id'] ?? 0);
    
    try {
        $db = getDB();
        
        $stmt = $db->prepare("SELECT * FROM beneficiaries WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $old_data = $stmt->fetch();
        
        if (!$old_data) {
            errorResponse('Beneficiary not found', 404);
        }
        
        $updateStmt = $db->prepare("
            UPDATE beneficiaries 
            SET full_name = :full_name,
                account_number = :account_number,
                bank_name = :bank_name,
                bvn = :bvn,
                phone = :phone,
                email = :email,
                address = :address
            WHERE id = :id
        ");
        
        $updateStmt->execute([
            ':full_name' => sanitizeInput($input['full_name'] ?? $old_data['full_name']),
            ':account_number' => sanitizeInput($input['account_number'] ?? $old_data['account_number']),
            ':bank_name' => sanitizeInput($input['bank_name'] ?? $old_data['bank_name']),
            ':bvn' => sanitizeInput($input['bvn'] ?? $old_data['bvn']),
            ':phone' => sanitizeInput($input['phone'] ?? $old_data['phone']),
            ':email' => sanitizeInput($input['email'] ?? $old_data['email']),
            ':address' => sanitizeInput($input['address'] ?? $old_data['address']),
            ':id' => $id
        ]);
        
        logAudit('beneficiary_updated', 'beneficiaries', $id, $old_data, $input);
        
        successResponse('Beneficiary updated successfully');
        
    } catch (PDOException $e) {
        error_log("Update Beneficiary Error: " . $e->getMessage());
        errorResponse('Failed to update beneficiary', 500);
    }
}

// DELETE - Delete beneficiary
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM beneficiaries WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        if ($stmt->rowCount() === 0) {
            errorResponse('Beneficiary not found', 404);
        }
        
        logAudit('beneficiary_deleted', 'beneficiaries', $id);
        
        successResponse('Beneficiary deleted successfully');
        
    } catch (PDOException $e) {
        error_log("Delete Beneficiary Error: " . $e->getMessage());
        errorResponse('Failed to delete beneficiary', 500);
    }
}

errorResponse('Invalid request', 405);
?>
