-- BC-RESERVA – GDS Booking Simulator
-- Database Migration: Add schedule settings for automatic open/close
-- This migration adds scheduled open/close times for the website

USE bc_reserva;

-- Add schedule settings
INSERT INTO SETTINGS (setting_key, setting_value, description) VALUES
('schedule_enabled', '0', 'Enable scheduled open/close: 1 for enabled, 0 for disabled'),
('scheduled_open_time', NULL, 'Scheduled date/time to open website (YYYY-MM-DD HH:MM:SS)'),
('scheduled_close_time', NULL, 'Scheduled date/time to close website (YYYY-MM-DD HH:MM:SS)')
ON DUPLICATE KEY UPDATE setting_value = setting_value;

-- Verification query (optional - run to verify migration)
-- SELECT * FROM SETTINGS WHERE setting_key LIKE 'schedule%';

