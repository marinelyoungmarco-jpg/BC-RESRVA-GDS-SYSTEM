-- BC-RESERVA – GDS Booking Simulator
-- Database Migration: Add 'faculty' role to USER table
-- This migration adds 'faculty' role to support faculty grading module

USE bc_reserva;

-- Modify USER table to add 'faculty' to role ENUM
-- Note: ALTER TABLE ENUM modification in MySQL requires specifying all values
ALTER TABLE USER 
MODIFY COLUMN role ENUM('student', 'instructor', 'admin', 'faculty') NOT NULL;

-- Optional: Update existing 'instructor' users to 'faculty' if desired
-- Uncomment the following line if you want to migrate instructors to faculty:
-- UPDATE USER SET role = 'faculty' WHERE role = 'instructor';

-- Verification query (optional - run to verify migration)
-- SELECT DISTINCT role FROM USER;

