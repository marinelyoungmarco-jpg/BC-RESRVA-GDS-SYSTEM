-- Migration: Add location field to CAR table
-- BC-RESERVA – GDS Booking Simulator

USE bc_reserva;

ALTER TABLE CAR 
ADD COLUMN location VARCHAR(255) NULL AFTER type,
ADD INDEX idx_location (location);

-- Update existing cars with default location if needed
UPDATE CAR SET location = 'Manila' WHERE location IS NULL;

