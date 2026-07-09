-- Migration: Add airline-system fields to FLIGHT table
-- Run after FLIGHT has aircraft, meal, seat columns.
-- Prefer running admin/migrate_add_flight_airline_fields.php which checks for existing columns.

ALTER TABLE FLIGHT ADD COLUMN fare_class VARCHAR(50) NULL DEFAULT 'Economy' AFTER meal;
ALTER TABLE FLIGHT ADD COLUMN cabin_baggage_kg INT NULL AFTER fare_class;
ALTER TABLE FLIGHT ADD COLUMN checked_baggage_kg INT NULL AFTER cabin_baggage_kg;
ALTER TABLE FLIGHT ADD COLUMN flight_status VARCHAR(50) NULL DEFAULT 'Scheduled' AFTER checked_baggage_kg;
ALTER TABLE FLIGHT ADD COLUMN total_seats INT NULL AFTER flight_status;
