-- Migration: SEAT_HOLD table for temporary seat reservation during checkout
-- Prevents two users (or two tabs) from selecting the same seat at the same time.
-- Holds expire after 15 minutes; expired holds are ignored when loading seat map.

CREATE TABLE IF NOT EXISTS SEAT_HOLD (
    seat_hold_id INT AUTO_INCREMENT PRIMARY KEY,
    flight_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    session_id VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_flight_seat (flight_id, seat_number),
    INDEX idx_flight_expires (flight_id, expires_at),
    INDEX idx_session (session_id),
    FOREIGN KEY (flight_id) REFERENCES FLIGHT(flight_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
