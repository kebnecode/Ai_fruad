<?php
/**
 * Authentication API
 */
header('Content-Type: application/json');
require_once '../includes/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

// Login
if ($method === 'POST') {
    $action = $_GET['action'] ?? '';
    
    if ($action === 'login') {
        $input = json_decode(file_get_contents('php://input'), true);
        $username = sanitizeInput($input['username'] ?? '');
        $password = $input['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            errorResponse('Username and password are required');
        }
        
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT id, username, email, password_hash, role, status 
                FROM users 
                WHERE username = :username OR email = :email
            ");
            $stmt->execute([
                ':username' => $username,
                ':email' => $username
            ]);
            
            $user = $stmt->fetch();
            
            if (!$user) {
                errorResponse('Invalid username or password', 401);
            }
            
            if ($user['status'] === 'inactive') {
                errorResponse('Account is deactivated', 403);
            }
            
            if (!password_verify($password, $user['password_hash'])) {
                errorResponse('Invalid username or password', 401);
            }
            
            // Update last login
            $updateStmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
            $updateStmt->execute([':id' => $user['id']]);
            
            // Login user
            loginUser($user);
            
            // Log audit
            logAudit('user_login', 'users', $user['id']);
            
            successResponse('Login successful', [
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            ]);
            
        } catch (PDOException $e) {
            error_log("Login Error: " . $e->getMessage());
            errorResponse('Login failed. Please try again.', 500);
        }
    }
    
    // Logout
    if ($action === 'logout') {
        if (isLoggedIn()) {
            logAudit('user_logout', 'users', $_SESSION['user_id']);
        }
        logoutUser();
        successResponse('Logged out successfully');
    }
    
    // Get current user
    if ($action === 'me') {
        requireLogin();
        successResponse('User data retrieved', getCurrentUser());
    }
}

errorResponse('Invalid request', 405);
?>
