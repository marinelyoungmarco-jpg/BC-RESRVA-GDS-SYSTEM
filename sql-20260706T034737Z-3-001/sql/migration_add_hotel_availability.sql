-- Migration: Add availability field to HOTEL table
-- Allows admins to set the number of available rooms for each hotel

ALTER TABLE HOTEL ADD COLUMN available_rooms INT DEFAULT 10 AFTER price;

