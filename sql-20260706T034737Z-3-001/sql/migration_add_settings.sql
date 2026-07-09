-- BC-RESERVA – GDS Booking Simulator
-- Database Migration: Add SETTINGS table for system configuration
-- This migration adds support for website availability control (open/closed)

USE bc_reserva;

-- Create SETTINGS table
CREATE TABLE IF NOT EXISTS SETTINGS (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT,
    INDEX idx_setting_key (setting_key),
    FOREIGN KEY (updated_by) REFERENCES USER(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO SETTINGS (setting_key, setting_value, description) VALUES
('website_status', 'open', 'Website availability: open or closed'),
('maintenance_message', 'The website is currently closed. Please check back later.', 'Message shown when website is closed')
ON DUPLICATE KEY UPDATE setting_value = setting_value;

-- Verification query (optional - run to verify migration)
-- SELECT * FROM SETTINGS;

