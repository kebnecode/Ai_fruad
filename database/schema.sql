-- AI Fraud Detection System Database Schema
-- Create Database
CREATE DATABASE IF NOT EXISTS ai_fraud_detection CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ai_fraud_detection;

-- Users Table (Admin Panel)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'auditor', 'viewer') DEFAULT 'viewer',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- Beneficiaries Table
CREATE TABLE IF NOT EXISTS beneficiaries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    account_number VARCHAR(20) NOT NULL,
    bank_name VARCHAR(100) NOT NULL,
    bvn VARCHAR(11) UNIQUE,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    registration_date DATE NOT NULL,
    status ENUM('active', 'suspended', 'flagged', 'under_review') DEFAULT 'active',
    risk_score DECIMAL(5,2) DEFAULT 0.00,
    risk_level ENUM('low', 'medium', 'high', 'critical') DEFAULT 'low',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_account (account_number),
    INDEX idx_bvn (bvn),
    INDEX idx_status (status),
    INDEX idx_risk_level (risk_level)
) ENGINE=InnoDB;

-- Transactions Table
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    beneficiary_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    transaction_date DATETIME NOT NULL,
    description TEXT,
    payment_type ENUM('salary', 'grant', 'pension', 'allowance', 'other') DEFAULT 'other',
    status ENUM('completed', 'pending', 'failed', 'flagged') DEFAULT 'completed',
    risk_flag ENUM('none', 'low', 'medium', 'high', 'critical') DEFAULT 'none',
    ml_score DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries(id) ON DELETE CASCADE,
    INDEX idx_beneficiary (beneficiary_id),
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_risk_flag (risk_flag),
    INDEX idx_payment_type (payment_type)
) ENGINE=InnoDB;

-- Salaries Table
CREATE TABLE IF NOT EXISTS salaries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(50) NOT NULL,
    employee_name VARCHAR(100) NOT NULL,
    department VARCHAR(100) NOT NULL,
    salary_amount DECIMAL(15,2) NOT NULL,
    payment_date DATE NOT NULL,
    account_number VARCHAR(20) NOT NULL,
    is_duplicate BOOLEAN DEFAULT FALSE,
    duplicate_of INT NULL,
    status ENUM('verified', 'suspected_duplicate', 'confirmed_duplicate', 'resolved') DEFAULT 'verified',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (duplicate_of) REFERENCES salaries(id) ON DELETE SET NULL,
    INDEX idx_employee_id (employee_id),
    INDEX idx_account (account_number),
    INDEX idx_payment_date (payment_date),
    INDEX idx_is_duplicate (is_duplicate)
) ENGINE=InnoDB;

-- Fraud Reports Table
CREATE TABLE IF NOT EXISTS fraud_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_type ENUM('fake_beneficiary', 'duplicate_salary', 'transaction_anomaly', 'custom') NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') NOT NULL,
    status ENUM('open', 'investigating', 'resolved', 'false_positive') DEFAULT 'open',
    related_entity_type ENUM('beneficiary', 'transaction', 'salary') NOT NULL,
    related_entity_id INT NOT NULL,
    evidence_data JSON,
    assigned_to INT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_report_type (report_type),
    INDEX idx_severity (severity),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Audit Logs Table
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT NULL,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_timestamp (timestamp)
) ENGINE=InnoDB;

-- System Settings Table
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
) ENGINE=InnoDB;

-- Insert Default Admin User (password: admin123)
INSERT INTO users (username, email, password_hash, role, status) VALUES
('admin', 'admin@frauddetection.gov', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active');

-- Insert Default System Settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('ml_service_url', 'http://localhost:5000', 'Python ML Service Base URL'),
('risk_threshold_high', '0.75', 'Risk score threshold for high risk'),
('risk_threshold_critical', '0.90', 'Risk score threshold for critical risk'),
('session_timeout', '3600', 'Session timeout in seconds'),
('max_login_attempts', '5', 'Maximum login attempts before lockout');
