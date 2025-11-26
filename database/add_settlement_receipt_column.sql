-- Add settlement_receipt column to borrowing_incidents table
-- Also add pending_settlement status to the enum and moderate severity

-- First, modify the status enum to include 'pending_settlement'
ALTER TABLE `borrowing_incidents` 
MODIFY COLUMN `status` ENUM('pending','settled','escalated','waived','pending_settlement') NOT NULL DEFAULT 'pending';

-- Update severity enum to include 'moderate'
ALTER TABLE `borrowing_incidents` 
MODIFY COLUMN `severity` ENUM('minor','moderate','major','critical') NOT NULL DEFAULT 'minor';

-- Add settlement_receipt column
ALTER TABLE `borrowing_incidents` 
ADD COLUMN `settlement_receipt` VARCHAR(255) DEFAULT NULL AFTER `notes`;
