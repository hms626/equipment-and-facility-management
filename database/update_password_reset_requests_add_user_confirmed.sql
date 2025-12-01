-- Add user confirmation tracking to password reset requests
-- Run this once on your EFMS database (e.g. via phpMyAdmin or MySQL CLI).

ALTER TABLE `password_reset_requests`
    ADD COLUMN `user_confirmed` TINYINT(1) NOT NULL DEFAULT 0 AFTER `admin_notified`,
    ADD COLUMN `user_confirmed_at` DATETIME NULL AFTER `user_confirmed`;


