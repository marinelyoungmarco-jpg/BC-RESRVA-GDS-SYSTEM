-- Migration: Add is_infant column to FLIGHT_SEAT table
-- This allows tracking which seats are occupied by infants (for displaying 👶 icon)

ALTER TABLE FLIGHT_SEAT 
ADD COLUMN IF NOT EXISTS is_infant TINYINT(1) NOT NULL DEFAULT 0 
COMMENT '1 if seat is occupied by an infant, 0 otherwise' 
AFTER is_available;

-- Create index for better query performance
CREATE INDEX IF NOT EXISTS idx_flight_infant ON FLIGHT_SEAT(flight_id, is_infant);
