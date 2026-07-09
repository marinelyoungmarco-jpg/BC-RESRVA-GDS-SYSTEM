-- BC-RESERVA – GDS Booking Simulator
-- Database Migration: Add OTP verification and mobile number fields to USER table
-- This migration adds support for OTP verification during registration

USE bc_reserva;

-- Add mobile_number column to USER table
ALTER TABLE USER 
ADD COLUMN mobile_number VARCHAR(20) NULL
AFTER email;

-- Add email_verified column to track OTP verification status
ALTER TABLE USER 
ADD COLUMN email_verified BOOLEAN NOT NULL DEFAULT FALSE
AFTER mobile_number;

-- Add index for mobile_number for faster queries
ALTER TABLE USER 
ADD INDEX idx_mobile_number (mobile_number);

-- Add index for email_verified for faster queries
ALTER TABLE USER 
ADD INDEX idx_email_verified (email_verified);

-- Update OTP table: Add purpose field and make user_id nullable for registration OTPs
ALTER TABLE OTP
ADD COLUMN purpose ENUM('registration', 'password_reset', 'other') NOT NULL DEFAULT 'other'
AFTER otp_code;

-- Add index for purpose
ALTER TABLE OTP
ADD INDEX idx_purpose (purpose);

-- Make user_id nullable for registration OTPs (user might not exist yet)
ALTER TABLE OTP
MODIFY COLUMN user_id INT NULL;

-- Add email field to OTP table for registration OTPs
ALTER TABLE OTP
ADD COLUMN email VARCHAR(255) NULL
AFTER user_id;

-- Add index for email in OTP table
ALTER TABLE OTP
ADD INDEX idx_email (email);

-- Verification query (optional - run to verify migration)
-- SELECT user_id, email, mobile_number, email_verified FROM USER LIMIT 10;
