-- Run this in phpMyAdmin (SQL tab) on your pg_life database.
-- Safely adds a dedicated cities table so the Admin Control Panel can add, edit, and delete cities dynamically.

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
