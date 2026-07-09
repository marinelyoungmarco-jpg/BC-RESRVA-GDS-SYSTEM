-- Migration: Add car rental management fields to CAR table
-- BC-RESERVA – GDS Booking Simulator
-- Brand, transmission, fuel type, seating capacity, availability status, with_driver

USE bc_reserva;

ALTER TABLE CAR
ADD COLUMN brand VARCHAR(100) NULL AFTER car_id,
ADD COLUMN transmission VARCHAR(50) NULL AFTER type,
ADD COLUMN fuel_type VARCHAR(50) NULL AFTER transmission,
ADD COLUMN seating_capacity VARCHAR(20) NULL AFTER fuel_type,
ADD COLUMN availability_status VARCHAR(50) NULL DEFAULT 'Available' AFTER location,
ADD COLUMN with_driver VARCHAR(10) NULL DEFAULT 'No' AFTER availability_status,
ADD INDEX idx_brand (brand),
ADD INDEX idx_availability_status (availability_status);

-- Backfill model into brand for existing rows if desired (optional: set brand = 'Other' for legacy)
-- UPDATE CAR SET brand = 'Other' WHERE brand IS NULL AND model IS NOT NULL;
