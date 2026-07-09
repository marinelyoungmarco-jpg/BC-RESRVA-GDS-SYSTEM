-- Add arrival_date column to FLIGHT table
ALTER TABLE FLIGHT
ADD COLUMN arrival_date DATETIME NULL AFTER departure_date;

-- Note: If duration column exists, we'll calculate arrival_date from departure_date + duration
-- Then we can remove duration column later if needed

