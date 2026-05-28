<?php
/**
 * Helper Functions
 */

require_once __DIR__ . '/database.php';

/**
 * Sanitize input data
 */
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * JSON response helper
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Success response
 */
function successResponse($message, $data = null) {
    $response = [
        'success' => true,
        'message' => $message
    ];
    
    if ($data !== null) {
        $response['data'] = $data;
    }
    
    jsonResponse($response);
}

/**
 * Error response
 */
function errorResponse($message, $statusCode = 400) {
    jsonResponse([
        'success' => false,
        'message' => $message
    ], $statusCode);
}

/**
 * Call ML Service API
 */
function callMLService($endpoint, $data) {
    // Get ML service URL from database or use default
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'ml_service_url'");
    $stmt->execute();
    $result = $stmt->fetch();
    
    $ml_service_url = $result ? $result['setting_value'] : 'http://localhost:5000';
    
    $url = rtrim($ml_service_url, '/') . $endpoint;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    if ($error) {
        error_log("ML Service Error: " . $error);
        return ['error' => 'ML Service connection failed: ' . $error];
    }
    
    if ($http_code !== 200) {
        error_log("ML Service HTTP Error: " . $http_code);
        return ['error' => 'ML Service returned HTTP ' . $http_code];
    }
    
    return json_decode($response, true);
}

/**
 * Log audit trail
 */
function logAudit($action, $table_name = null, $record_id = null, $old_values = null, $new_values = null) {
    try {
        $db = getDB();
        $user_id = $_SESSION['user_id'] ?? null;
        $ip_address = getUserIP();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $db->prepare("
            INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent)
            VALUES (:user_id, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent)
        ");
        
        $stmt->execute([
            ':user_id' => $user_id,
            ':action' => $action,
            ':table_name' => $table_name,
            ':record_id' => $record_id,
            ':old_values' => $old_values ? json_encode($old_values) : null,
            ':new_values' => $new_values ? json_encode($new_values) : null,
            ':ip_address' => $ip_address,
            ':user_agent' => $user_agent
        ]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Audit Log Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Format currency (Naira)
 */
function formatCurrency($amount) {
    return '₦' . number_format($amount, 2);
}

/**
 * Format date
 */
function formatDate($date, $format = 'M d, Y') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

/**
 * Format datetime
 */
function formatDateTime($datetime, $format = 'M d, Y h:i A') {
    if (empty($datetime)) return '';
    return date($format, strtotime($datetime));
}

/**
 * Get risk badge HTML
 */
function getRiskBadge($risk_level) {
    $badges = [
        'low' => '<span class="badge badge-low">Low</span>',
        'medium' => '<span class="badge badge-medium">Medium</span>',
        'high' => '<span class="badge badge-high">High</span>',
        'critical' => '<span class="badge badge-critical">Critical</span>'
    ];
    
    return $badges[$risk_level] ?? '<span class="badge">Unknown</span>';
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status) {
    $badges = [
        'active' => '<span class="badge badge-success">Active</span>',
        'inactive' => '<span class="badge badge-secondary">Inactive</span>',
        'suspended' => '<span class="badge badge-warning">Suspended</span>',
        'flagged' => '<span class="badge badge-danger">Flagged</span>',
        'under_review' => '<span class="badge badge-info">Under Review</span>',
        'completed' => '<span class="badge badge-success">Completed</span>',
        'pending' => '<span class="badge badge-warning">Pending</span>',
        'failed' => '<span class="badge badge-danger">Failed</span>',
        'open' => '<span class="badge badge-danger">Open</span>',
        'investigating' => '<span class="badge badge-warning">Investigating</span>',
        'resolved' => '<span class="badge badge-success">Resolved</span>',
        'false_positive' => '<span class="badge badge-secondary">False Positive</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge">' . ucfirst($status) . '</span>';
}

/**
 * Generate random string
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Pagination helper
 */
function getPagination($total_records, $per_page, $current_page) {
    $total_pages = ceil($total_records / $per_page);
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $per_page;
    
    return [
        'total_records' => $total_records,
        'total_pages' => $total_pages,
        'current_page' => $current_page,
        'per_page' => $per_page,
        'offset' => $offset,
        'has_prev' => $current_page > 1,
        'has_next' => $current_page < $total_pages
    ];
}
?>
