-- Migration: Add tourism simulator fields to HOTEL table
-- Adds fields for manual hotel entry with location, category, description, times, status, and contact info

ALTER TABLE HOTEL 
ADD COLUMN city VARCHAR(255) NULL AFTER location,
ADD COLUMN country VARCHAR(255) NULL AFTER city,
ADD COLUMN latitude DECIMAL(10, 8) NULL AFTER country,
ADD COLUMN longitude DECIMAL(11, 8) NULL AFTER latitude,
ADD COLUMN google_maps_link VARCHAR(500) NULL AFTER longitude,
ADD COLUMN category VARCHAR(50) NULL COMMENT 'Hotel category/star rating (e.g., Budget, 2-star, 3-star, 4-star, 5-star, Luxury)' AFTER google_maps_link,
ADD COLUMN description TEXT NULL AFTER category,
ADD COLUMN check_in_time TIME DEFAULT '14:00:00' AFTER description,
ADD COLUMN check_out_time TIME DEFAULT '12:00:00' AFTER check_in_time,
ADD COLUMN status ENUM('active', 'inactive') DEFAULT 'active' AFTER check_out_time,
ADD COLUMN email VARCHAR(255) NULL AFTER phone;

-- Add indexes for location-based queries
ALTER TABLE HOTEL ADD INDEX idx_city (city);
ALTER TABLE HOTEL ADD INDEX idx_country (country);
ALTER TABLE HOTEL ADD INDEX idx_status (status);
ALTER TABLE HOTEL ADD INDEX idx_latitude_longitude (latitude, longitude);
ALTER TABLE HOTEL ADD INDEX idx_category (category);
