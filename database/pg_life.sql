-- ============================================================================
-- Student Accommodation Website (PG Life) - Normalized MySQL Database Schema
-- ============================================================================
-- Compatible with MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.4+
-- Import via phpMyAdmin or CLI: mysql -u root -p < database/pg_life.sql
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `pg_life`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pg_life`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `interested_users`;
DROP TABLE IF EXISTS `property_amenities`;
DROP TABLE IF EXISTS `amenities`;
DROP TABLE IF EXISTS `properties`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users Table
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `college_name` VARCHAR(150) DEFAULT NULL,
  `gender` ENUM('male', 'female', 'other') DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Properties Table
-- ----------------------------------------------------------------------------
CREATE TABLE `properties` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `city` VARCHAR(80) NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `price` INT UNSIGNED NOT NULL COMMENT 'Monthly rent in INR',
  `gender` ENUM('male', 'female', 'unisex') NOT NULL,
  `rating` DECIMAL(2,1) NOT NULL DEFAULT 4.0,
  `rating_clean` DECIMAL(2,1) NOT NULL DEFAULT 4.0,
  `rating_food` DECIMAL(2,1) NOT NULL DEFAULT 4.0,
  `rating_safety` DECIMAL(2,1) NOT NULL DEFAULT 4.0,
  `image_url` VARCHAR(500) NOT NULL,
  `gallery_images` TEXT DEFAULT NULL COMMENT 'JSON array of image URLs',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_properties_city` (`city`),
  KEY `idx_properties_gender` (`gender`),
  KEY `idx_properties_price` (`price`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Amenities Table
-- ----------------------------------------------------------------------------
CREATE TABLE `amenities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `type` ENUM('Building', 'Common Area', 'Bedroom', 'Washroom') NOT NULL DEFAULT 'Common Area',
  `icon` VARCHAR(80) NOT NULL DEFAULT 'bi-check-circle',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_amenities_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Property-Amenities Mapping Table (Many-to-Many)
-- ----------------------------------------------------------------------------
CREATE TABLE `property_amenities` (
  `property_id` INT UNSIGNED NOT NULL,
  `amenity_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`property_id`, `amenity_id`),
  KEY `idx_pa_amenity` (`amenity_id`),
  CONSTRAINT `fk_pa_property`
    FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pa_amenity`
    FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Interested Users (Shortlist) Table (Many-to-Many)
-- ----------------------------------------------------------------------------
CREATE TABLE `interested_users` (
  `user_id` INT UNSIGNED NOT NULL,
  `property_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `property_id`),
  KEY `idx_iu_property` (`property_id`),
  CONSTRAINT `fk_iu_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_iu_property`
    FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data
-- ============================================================================

-- Demo user account:
-- Email: student@pglife.in | Password: Password@123
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `college_name`, `gender`) VALUES
(1, 'Aarav Sharma', 'student@pglife.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9876543210', 'Delhi University', 'male'),
(2, 'Ananya Verma', 'ananya@pglife.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9876501234', 'Christ University', 'female');
-- Note: The demo hash above corresponds to 'password' in standard bcrypt;
-- users can register fresh accounts via the Signup modal with any password.

INSERT INTO `amenities` (`id`, `name`, `type`, `icon`) VALUES
(1,  'Power Backup',       'Building',    'bi-lightning-charge'),
(2,  '24x7 CCTV Security', 'Building',    'bi-shield-check'),
(3,  'Lift / Elevator',    'Building',    'bi-building-up'),
(4,  'Two-Wheeler Parking','Building',    'bi-p-circle'),
(5,  'High-Speed Wi-Fi',   'Common Area', 'bi-wifi'),
(6,  'Home-Style Meals',   'Common Area', 'bi-cup-hot'),
(7,  'RO Drinking Water',  'Common Area', 'bi-droplet'),
(8,  'Washing Machine',    'Common Area', 'bi-water'),
(9,  'Air Conditioning',   'Bedroom',     'bi-snow'),
(10, 'Study Desk & Chair', 'Bedroom',     'bi-lamp'),
(11, 'Daily Housekeeping', 'Bedroom',     'bi-stars'),
(12, 'Hot Water Geyser',   'Washroom',    'bi-thermometer-sun');

INSERT INTO `properties`
(`id`, `name`, `city`, `address`, `description`, `price`, `gender`, `rating`, `rating_clean`, `rating_food`, `rating_safety`, `image_url`, `gallery_images`) VALUES
(1, 'North Campus Scholars Residency', 'Delhi',
 '42 Kamla Nagar, Near North Campus, New Delhi 110007',
 'Well-ventilated student PG located a 5-minute walk from Delhi University North Campus. Features ergonomically furnished study rooms, nutritious 3-time vegetarian meals, biometric entry, and quiet reading lounges ideal for exam preparation.',
 9500, 'male', 4.6, 4.7, 4.4, 4.8,
 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=900&q=80"]'),

(2, 'Saket Blossom Girls PG', 'Delhi',
 'B-18 Saket, Near Malviya Nagar Metro, New Delhi 110017',
 'Safe, modern women-only PG accommodation just 300 meters from the metro station. Includes 24x7 female warden, CCTV surveillance, sunlit balconies, high-speed fiber Wi-Fi, and freshly cooked homestyle breakfast and dinner.',
 11500, 'female', 4.8, 4.9, 4.6, 4.9,
 'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=900&q=80"]'),

(3, 'Laxmi Nagar Prime Co-Living', 'Delhi',
 'Plot 14, Vikas Marg, Laxmi Nagar, New Delhi 110092',
 'Affordable co-living PG tailored for CA, UPSC, and engineering students. Separate secure wings with shared coworking space, power backup, RO water dispensers on every floor, and flexible single/twin sharing rooms.',
 7500, 'unisex', 4.2, 4.1, 4.0, 4.5,
 'https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=900&q=80"]'),

(4, 'Andheri West Student Hub', 'Mumbai',
 '102 Veera Desai Road, Andheri West, Mumbai 400053',
 'Contemporary twin-sharing PG close to NMIMS, Bhavans College, and Andheri metro. Air-conditioned rooms with dedicated wardrobes, individual study desks, laundry service, and high-speed dual-band Wi-Fi.',
 14500, 'unisex', 4.7, 4.8, 4.4, 4.8,
 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1560185007-cde436f6a4d0?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=900&q=80"]'),

(5, 'Powai Lakeside Boys Residency', 'Mumbai',
 'Hiranandani Link Road, Powai, Mumbai 400076',
 'Clean, quiet boys PG popular with IIT Bombay interns and engineering students. Offers spacious rooms, 24-hour power backup, study tables, and easy access to buses and local eateries.',
 12500, 'male', 4.5, 4.5, 4.3, 4.7,
 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1540518614846-7eded433c457?auto=format&fit=crop&w=900&q=80"]'),

(6, 'Vile Parle Grace Girls Hostel', 'Mumbai',
 '7th Road, JVPD Scheme, Vile Parle West, Mumbai 400049',
 'Premium girls hostel within walking distance of Mithibai and NM College. Features round-the-clock security, hygienic dining hall, daily housekeeping, and peaceful interiors.',
 16000, 'female', 4.9, 4.9, 4.8, 5.0,
 'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=900&q=80"]'),

(7, 'Koramangala TechNest Co-Living', 'Bengaluru',
 '5th Block, 80 Feet Road, Koramangala, Bengaluru 560095',
 'Vibrant student and intern co-living space in the heart of Koramangala. Equipped with 200 Mbps Wi-Fi, ergonomic desks, rooftop hangout zone, automated washing machines, and biometric access.',
 11000, 'unisex', 4.7, 4.8, 4.5, 4.8,
 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=900&q=80"]'),

(8, 'BTM Layout Comfort Boys PG', 'Bengaluru',
 '2nd Stage, 16th Main Road, BTM Layout, Bengaluru 560076',
 'Budget-friendly boys PG offering clean twin and triple sharing rooms with South and North Indian meals included. Close to Christ University, Silk Board, and major coaching institutes.',
 8000, 'male', 4.3, 4.2, 4.4, 4.4,
 'https://images.unsplash.com/photo-1540518614846-7eded433c457?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1540518614846-7eded433c457?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=900&q=80"]'),

(9, 'Indiranagar Haven Girls PG', 'Bengaluru',
 '12th Main, HAL 2nd Stage, Indiranagar, Bengaluru 560038',
 'Boutique ladies PG on a tree-lined street 400m from Indiranagar Metro. Features fully furnished AC rooms, nutritious home-cooked meals, power backup, and dedicated study nooks.',
 13000, 'female', 4.8, 4.9, 4.7, 4.9,
 'https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=900&q=80"]'),

(10, 'Madhapur CyberStay PG', 'Hyderabad',
 'Ayyappa Society Main Road, Madhapur, Hyderabad 500081',
 'Modern PG near HITEC City and major IT/internship hubs. Includes fast Wi-Fi, lift access, 3 meals a day, covered two-wheeler parking, and regular housekeeping.',
 8500, 'unisex', 4.5, 4.5, 4.6, 4.5,
 'https://images.unsplash.com/photo-1560185007-cde436f6a4d0?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1560185007-cde436f6a4d0?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=900&q=80"]'),

(11, 'Gachibowli Campus View Boys PG', 'Hyderabad',
 'Indira Nagar, Near IIIT Junction, Gachibowli, Hyderabad 500032',
 'Spacious boys PG located close to IIIT Hyderabad and University of Hyderabad. Quiet academic atmosphere with full power backup, hot water geysers, and dedicated study tables.',
 7800, 'male', 4.4, 4.3, 4.4, 4.6,
 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1540518614846-7eded433c457?auto=format&fit=crop&w=900&q=80"]'),

(12, 'Kothrud Scholar Girls Residency', 'Pune',
 'Paud Road, Near MIT World Peace University, Kothrud, Pune 411038',
 'Warm, well-maintained girls PG minutes from MIT-WPU and Fergusson College transit routes. Includes high-speed Wi-Fi, CCTV, washing machines, RO water, and healthy Maharashtrian & North Indian meals.',
 9000, 'female', 4.6, 4.7, 4.5, 4.8,
 'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=900&q=80',
 '["https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=900&q=80","https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?auto=format&fit=crop&w=900&q=80"]');

-- Map Amenities to Properties
INSERT INTO `property_amenities` (`property_id`, `amenity_id`) VALUES
-- Property 1 (Delhi)
(1,1),(1,2),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),
-- Property 2 (Delhi)
(2,1),(2,2),(2,3),(2,5),(2,6),(2,7),(2,8),(2,9),(2,10),(2,11),(2,12),
-- Property 3 (Delhi)
(3,1),(3,2),(3,5),(3,7),(3,8),(3,10),(3,12),
-- Property 4 (Mumbai)
(4,1),(4,2),(4,3),(4,5),(4,7),(4,8),(4,9),(4,10),(4,11),(4,12),
-- Property 5 (Mumbai)
(5,1),(5,2),(5,4),(5,5),(5,6),(5,7),(5,9),(5,10),(5,12),
-- Property 6 (Mumbai)
(6,1),(6,2),(6,3),(6,5),(6,6),(6,7),(6,8),(6,9),(6,10),(6,11),(6,12),
-- Property 7 (Bengaluru)
(7,1),(7,2),(7,3),(7,4),(7,5),(7,7),(7,8),(7,9),(7,10),(7,11),(7,12),
-- Property 8 (Bengaluru)
(8,1),(8,2),(8,4),(8,5),(8,6),(8,7),(8,8),(8,12),
-- Property 9 (Bengaluru)
(9,1),(9,2),(9,3),(9,5),(9,6),(9,7),(9,8),(9,9),(9,10),(9,11),(9,12),
-- Property 10 (Hyderabad)
(10,1),(10,2),(10,3),(10,4),(10,5),(10,6),(10,7),(10,8),(10,11),(10,12),
-- Property 11 (Hyderabad)
(11,1),(11,2),(11,4),(11,5),(11,6),(11,7),(11,10),(11,12),
-- Property 12 (Pune)
(12,1),(12,2),(12,4),(12,5),(12,6),(12,7),(12,8),(12,10),(12,11),(12,12);

-- Sample Shortlisted / Interested Users
INSERT INTO `interested_users` (`user_id`, `property_id`) VALUES
(1, 1),
(1, 4),
(1, 7),
(2, 2),
(2, 6),
(2, 9);

-- ----------------------------------------------------------------------------
-- 6. Cities Table (Dynamic Cities managed via Admin Control Panel)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `subtitle` VARCHAR(180) NOT NULL DEFAULT '',
  `icon` VARCHAR(80) NOT NULL DEFAULT 'bi-buildings',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cities_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `cities` (`name`, `subtitle`, `icon`, `is_active`) VALUES
('Delhi',     'North Campus, Saket, Laxmi Nagar', 'bi-bank',        1),
('Mumbai',    'Andheri, Powai, Vile Parle',       'bi-water',       1),
('Bengaluru', 'Koramangala, BTM, Indiranagar',    'bi-cpu',         1),
('Hyderabad', 'Madhapur, Gachibowli',             'bi-gem',         1),
('Pune',      'Kothrud, Near MIT-WPU',            'bi-mortarboard', 1);

-- ----------------------------------------------------------------------------
-- 7. Visit Requests Table (Scheduled Property Visits)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `visit_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `property_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `visitor_name` VARCHAR(100) NOT NULL,
  `visitor_phone` VARCHAR(20) NOT NULL,
  `visit_date` DATE NOT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vr_property` (`property_id`),
  KEY `idx_vr_date` (`visit_date`),
  CONSTRAINT `fk_vr_property`
    FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_vr_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Email OTPs Table (Signup, Password Reset, Password Change, Dual-Email Update)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_otps` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `purpose` ENUM('signup', 'reset', 'change', 'email_old', 'email_new') NOT NULL,
  `otp_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_otp_email_purpose` (`email`, `purpose`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
