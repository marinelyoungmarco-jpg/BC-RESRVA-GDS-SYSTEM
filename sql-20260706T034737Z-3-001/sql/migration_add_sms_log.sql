-- BC-RESERVA – GDS Booking Simulator
-- Database Migration: Create SMS_LOG table for tracking SMS notifications
-- This migration creates a table to log SMS sending status

USE bc_reserva;

-- Table: SMS_LOG
-- Stores SMS notification logs
CREATE TABLE IF NOT EXISTS SMS_LOG (
    sms_log_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_item_id INT NOT NULL,
    mobile_number VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('SENT', 'FAILED', 'PENDING') NOT NULL DEFAULT 'PENDING',
    error_message TEXT NULL,
    sent_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_item_id) REFERENCES BOOKING_ITEM(booking_item_id) ON DELETE CASCADE,
    INDEX idx_booking_item_id (booking_item_id),
    INDEX idx_status (status),
    INDEX idx_sent_at (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verification query (optional - run to verify migration)
-- SELECT * FROM SMS_LOG LIMIT 10;
