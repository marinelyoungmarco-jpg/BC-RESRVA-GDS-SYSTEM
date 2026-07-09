-- Add duration column to FLIGHT table
-- Duration is stored in hours (DECIMAL for flexibility, e.g., 1.5 for 1 hour 30 minutes)
ALTER TABLE FLIGHT
ADD COLUMN duration DECIMAL(4, 2) NOT NULL DEFAULT 1.00 AFTER departure_date;

-- Update existing flights with a default duration (1 hour)
UPDATE FLIGHT SET duration = 1.00 WHERE duration = 0.00 OR duration IS NULL;

