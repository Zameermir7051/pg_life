-- Run this in phpMyAdmin (SQL tab) to enable Dual-Email OTP for updating email address.
ALTER TABLE `email_otps`
  MODIFY COLUMN `purpose` ENUM('signup', 'reset', 'change', 'email_old', 'email_new') NOT NULL;
