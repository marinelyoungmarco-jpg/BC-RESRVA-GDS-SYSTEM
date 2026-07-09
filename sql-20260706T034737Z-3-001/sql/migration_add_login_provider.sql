-- BC-RESERVA – GDS Booking Simulator
-- Database Migration: Add login_provider field to USER table
-- This migration adds support for multiple authentication providers (local, google, facebook)

USE bc_reserva;

-- Add login_provider column to USER table
-- ENUM values: 'local', 'google', 'facebook'
-- Default: 'local' for existing users
ALTER TABLE USER 
ADD COLUMN login_provider ENUM('local', 'google', 'facebook') NOT NULL DEFAULT 'local' 
AFTER status;

-- Add index for login_provider for faster queries
ALTER TABLE USER 
ADD INDEX idx_login_provider (login_provider);

-- Make password nullable for social login users (Google/Facebook don't require passwords)
ALTER TABLE USER 
MODIFY COLUMN password VARCHAR(255) NULL;

-- Update existing users to have 'local' as login_provider (already set by DEFAULT)
-- This is just for documentation - the DEFAULT clause handles this automatically

-- Verification query (optional - run to verify migration)
-- SELECT user_id, email, login_provider, password IS NULL as password_null FROM USER;

