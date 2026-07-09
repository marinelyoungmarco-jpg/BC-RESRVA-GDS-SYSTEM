-- Migration: Aircraft seat config (total_rows, seat_layout 3-3/2-2, exit_rows) and FLIGHT_SEAT table
-- Enables automatic seat map generation per flight from aircraft configuration.

-- Add columns to AIRCRAFT if not present
-- total_rows: number of seat rows (e.g. 30 for A320)
-- seat_layout: "3-3" (A-F) or "2-2" (A-D)
-- exit_rows: comma-separated row numbers for exit rows (e.g. "12,15")
ALTER TABLE AIRCRAFT ADD COLUMN IF NOT EXISTS total_rows INT NULL COMMENT 'Number of seat rows' AFTER capacity;
ALTER TABLE AIRCRAFT ADD COLUMN IF NOT EXISTS exit_rows VARCHAR(50) NULL COMMENT 'Comma-separated exit row numbers e.g. 12,15' AFTER seat_layout;

-- MySQL 8.0.12+ supports IF NOT EXISTS for ADD COLUMN; for older MySQL use separate migration script that checks.

-- FLIGHT_SEAT: one record per seat per flight (generated when flight is created)
CREATE TABLE IF NOT EXISTS FLIGHT_SEAT (
    flight_seat_id INT AUTO_INCREMENT PRIMARY KEY,
    flight_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL COMMENT 'e.g. 12A',
    seat_row INT NOT NULL,
    seat_col CHAR(1) NOT NULL,
    seat_type VARCHAR(20) NOT NULL DEFAULT 'Standard' COMMENT 'Premium or Standard',
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    is_exit_row TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_flight_seat (flight_id, seat_number),
    INDEX idx_flight_id (flight_id),
    INDEX idx_flight_available (flight_id, is_available),
    FOREIGN KEY (flight_id) REFERENCES FLIGHT(flight_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
