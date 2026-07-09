-- BC-RESERVA – GDS Booking Simulator
-- Migration: Add fields for e-ticket summary display
-- Adds aircraft, meal, seat fields to FLIGHT table
-- Adds phone, address, terms, remarks fields to HOTEL table
-- Adds phone, address, terms, remarks fields to CAR table

USE bc_reserva;

-- Add fields to FLIGHT table
ALTER TABLE FLIGHT
ADD COLUMN aircraft VARCHAR(255) NULL COMMENT 'Aircraft type/model',
ADD COLUMN meal VARCHAR(100) NULL DEFAULT 'Snack' COMMENT 'Meal service type',
ADD COLUMN seat VARCHAR(50) NULL DEFAULT 'N/A' COMMENT 'Seat assignment';

-- Add fields to HOTEL table
ALTER TABLE HOTEL
ADD COLUMN phone VARCHAR(50) NULL COMMENT 'Hotel phone number',
ADD COLUMN address TEXT NULL COMMENT 'Full hotel address',
ADD COLUMN terms VARCHAR(255) NULL DEFAULT 'Room requested' COMMENT 'Booking terms',
ADD COLUMN remarks VARCHAR(255) NULL DEFAULT 'CMN-NC' COMMENT 'Booking remarks';

-- Add fields to CAR table
ALTER TABLE CAR
ADD COLUMN phone VARCHAR(50) NULL COMMENT 'Rental company phone number',
ADD COLUMN address TEXT NULL COMMENT 'Full rental location address',
ADD COLUMN terms VARCHAR(255) NULL DEFAULT 'Car requested' COMMENT 'Rental terms',
ADD COLUMN remarks VARCHAR(255) NULL DEFAULT 'CMN-NC' COMMENT 'Rental remarks';

