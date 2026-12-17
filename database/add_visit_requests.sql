-- Run this in phpMyAdmin (SQL tab or Import) on your existing pg_life database.
-- It safely adds the visit_requests table without modifying existing tables.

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
