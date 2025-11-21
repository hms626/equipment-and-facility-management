-- SQL script to add 'Pending Return' to equipment_status ENUM
-- Run this in your MySQL/phpMyAdmin

-- Fix equipment_bookings table
ALTER TABLE `equipment_bookings` 
MODIFY COLUMN `equipment_status` 
ENUM('Borrowed','Returned','Lost','Damaged','Pending Return') 
NOT NULL;

-- Fix walkin_bookings table (if it has equipment_status column)
ALTER TABLE `walkin_bookings` 
MODIFY COLUMN `equipment_status` 
ENUM('Borrowed','Returned','Lost','Damaged','Pending Return') 
DEFAULT NULL;

