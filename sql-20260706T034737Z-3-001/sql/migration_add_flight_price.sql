-- Migration: Add price column to FLIGHT table
-- BC-RESERVA – GDS Booking Simulator
-- Adds price information to flights for booking calculations

ALTER TABLE FLIGHT 
ADD COLUMN price DECIMAL(10, 2) NULL AFTER destination,
ADD INDEX idx_price (price);

-- Update existing flights with default prices (optional - adjust as needed)
UPDATE FLIGHT SET price = 12589.57 WHERE price IS NULL;

-- Make price NOT NULL after setting defaults (if needed)
-- ALTER TABLE FLIGHT MODIFY COLUMN price DECIMAL(10, 2) NOT NULL;

