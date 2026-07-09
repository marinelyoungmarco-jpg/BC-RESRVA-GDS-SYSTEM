-- BC-RESERVA – GDS Booking Simulator
-- Database Migration: Add SYSTEM_LOG table
-- This migration adds a table to store system logs for admin review

USE bc_reserva;

-- Create SYSTEM_LOG table
CREATE TABLE IF NOT EXISTS SYSTEM_LOG (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    log_level ENUM('INFO', 'WARNING', 'ERROR', 'DEBUG', 'CRITICAL') NOT NULL DEFAULT 'INFO',
    log_type VARCHAR(100) NOT NULL COMMENT 'e.g., authentication, booking, payment, system',
    message TEXT NOT NULL,
    context TEXT NULL COMMENT 'JSON string with additional context data',
    user_id INT NULL COMMENT 'User who triggered the log (if applicable)',
    ip_address VARCHAR(45) NULL COMMENT 'IPv4 or IPv6 address',
    user_agent VARCHAR(500) NULL COMMENT 'Browser/user agent string',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_log_level (log_level),
    INDEX idx_log_type (log_type),
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES USER(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
