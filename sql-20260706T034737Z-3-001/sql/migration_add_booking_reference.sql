-- BC-RESERVA – GDS Booking Simulator
-- Database Migration: Add booking_reference field to BOOKING_ITEM table
-- This migration adds booking reference number for e-tickets

USE bc_reserva;

-- Add booking_reference column to BOOKING_ITEM table
ALTER TABLE BOOKING_ITEM 
ADD COLUMN booking_reference VARCHAR(20) NULL UNIQUE
AFTER booking_item_id;

-- Add index for booking_reference for faster queries
ALTER TABLE BOOKING_ITEM 
ADD INDEX idx_booking_reference (booking_reference);

-- Verification query (optional - run to verify migration)
-- SELECT booking_item_id, booking_reference, booking_type, status FROM BOOKING_ITEM LIMIT 10;
