<?php
/**
 * Session Management and Authentication
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session timeout (1 hour)
define('SESSION_TIMEOUT', 3600);

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Check if session has expired
 */
function isSessionExpired() {
    if (!isset($_SESSION['last_activity'])) {
        return true;
    }
    return (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT;
}

/**
 * Require user to be logged in
 */
function requireLogin() {
    if (!isLoggedIn() || isSessionExpired()) {
        session_destroy();
        header('Location: /frontend/login.php');
        exit;
    }
    // Update last activity time
    $_SESSION['last_activity'] = time();
}

/**
 * Require specific role
 */
function requireRole($required_role) {
    requireLogin();
    
    $user_role = $_SESSION['role'] ?? '';
    
    // Admin can access everything
    if ($user_role === 'admin') {
        return true;
    }
    
    // Auditor can access auditor and viewer pages
    if ($user_role === 'auditor' && in_array($required_role, ['auditor', 'viewer'])) {
        return true;
    }
    
    // Viewer can only access viewer pages
    if ($user_role === 'viewer' && $required_role === 'viewer') {
        return true;
    }
    
    // Access denied
    header('HTTP/1.1 403 Forbidden');
    die('Access Denied: Insufficient permissions');
}

/**
 * Get current user info
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role']
    ];
}

/**
 * Login user
 */
function loginUser($user) {
    session_regenerate_id(true);
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Logout user
 */
function logoutUser() {
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get user's IP address
 */
function getUserIP() {
    $ip = '';
    
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    return $ip;
}
?>
