-- Migration: Add AIRCRAFT master table and aircraft_id to FLIGHT
-- Aircraft options for standardized flight creation and seat-map simulation.

-- Create AIRCRAFT table
CREATE TABLE IF NOT EXISTS AIRCRAFT (
    aircraft_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT 'Display name e.g. Airbus A320-200',
    capacity INT NOT NULL COMMENT 'Total seats (used for total_seats on flight)',
    seat_layout VARCHAR(10) NOT NULL DEFAULT 'A-F' COMMENT 'Seat columns for seat map: A-F (6 cols) or A-D (4 cols)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_capacity (capacity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed predefined aircraft (idempotent: insert only if table is empty)
INSERT INTO AIRCRAFT (name, capacity, seat_layout)
SELECT d.name, d.capacity, d.seat_layout FROM (
    SELECT 'Airbus A320-200' AS name, 180 AS capacity, 'A-F' AS seat_layout
    UNION ALL SELECT 'Airbus A321-200', 220, 'A-F'
    UNION ALL SELECT 'Airbus A321neo', 236, 'A-F'
    UNION ALL SELECT 'Boeing 737-800', 189, 'A-F'
    UNION ALL SELECT 'ATR 72-600', 70, 'A-D'
) AS d
WHERE (SELECT COUNT(*) FROM AIRCRAFT) = 0;

-- Add aircraft_id to FLIGHT (nullable for existing rows)
ALTER TABLE FLIGHT
    ADD COLUMN aircraft_id INT NULL AFTER stop_2_departure,
    ADD CONSTRAINT fk_flight_aircraft FOREIGN KEY (aircraft_id) REFERENCES AIRCRAFT(aircraft_id) ON DELETE SET NULL,
    ADD INDEX idx_aircraft_id (aircraft_id);
