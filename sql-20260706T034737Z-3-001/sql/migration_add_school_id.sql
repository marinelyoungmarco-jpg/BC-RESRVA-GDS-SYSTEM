-- BC-RESERVA – GDS Booking Simulator
-- Database Migration: Add school_id field to USER table
-- This migration adds school_id for student identification (e.g., 202101676)

USE bc_reserva;

-- Add school_id column to USER table
-- VARCHAR to support alphanumeric school IDs
ALTER TABLE USER 
ADD COLUMN school_id VARCHAR(50) NULL UNIQUE
AFTER user_id;

-- Add index for school_id for faster queries
ALTER TABLE USER 
ADD INDEX idx_school_id (school_id);

-- Make email nullable (since we're using school_id for login now)
ALTER TABLE USER 
MODIFY COLUMN email VARCHAR(255) NULL;

-- Remove UNIQUE constraint from email (since it's now optional)
-- Note: This may fail if there are duplicate emails, handle separately if needed
ALTER TABLE USER 
DROP INDEX email;

-- Add new index for email (non-unique)
ALTER TABLE USER 
ADD INDEX idx_email (email);

-- Verification query (optional - run to verify migration)
-- SELECT user_id, school_id, email, name, role FROM USER LIMIT 10;

