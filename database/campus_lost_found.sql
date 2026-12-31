-- ============================================================================
-- Campus Lost-and-Found Portal — Complete Self-Contained phpMyAdmin Import
-- Compatible with MySQL 5.7+ / MariaDB 10.4+ (XAMPP Default)
--
-- TIP: After starting Apache & MySQL, visit http://localhost/<folder>/setup.php
--      to seed demo accounts with live PHP password_hash() bcrypt passwords,
--      sample lost/found campus reports, smart matches, claims & notifications.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `campus_lost_found`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `campus_lost_found`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `reg_number` VARCHAR(40) NULL,
    `email` VARCHAR(160) NOT NULL,
    `phone` VARCHAR(30) NULL,
    `department` VARCHAR(120) NULL,
    `role` ENUM('student', 'academic_staff', 'non_academic', 'admin') NOT NULL DEFAULT 'student',
    `password_hash` VARCHAR(255) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role` (`role`),
    KEY `idx_users_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(80) NOT NULL,
    `icon` VARCHAR(40) NOT NULL DEFAULT 'bi-box-seam',
    `description` VARCHAR(200) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `locations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `zone` VARCHAR(80) NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_locations_name` (`name`),
    KEY `idx_locations_zone` (`zone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `type` ENUM('Lost', 'Found') NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `location_id` INT UNSIGNED NOT NULL,
    `location_detail` VARCHAR(150) NULL,
    `color` VARCHAR(40) NOT NULL,
    `brand` VARCHAR(80) NULL,
    `description` TEXT NOT NULL,
    `keywords` VARCHAR(255) NULL,
    `private_notes` TEXT NULL COMMENT 'Visible only to reporter and admin for ownership verification',
    `item_date` DATE NOT NULL,
    `image_path` VARCHAR(255) NULL,
    `contact_preference` ENUM('in_system', 'phone', 'email') NOT NULL DEFAULT 'in_system',
    `status` ENUM('Reported', 'Under Review', 'Matched', 'Claimed/Returned', 'Closed') NOT NULL DEFAULT 'Reported',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_items_type_status` (`type`, `status`),
    KEY `idx_items_category` (`category_id`),
    KEY `idx_items_location` (`location_id`),
    KEY `idx_items_date` (`item_date`),
    KEY `idx_items_user` (`user_id`),
    CONSTRAINT `fk_items_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_items_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_items_location` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_matches` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lost_item_id` INT UNSIGNED NOT NULL,
    `found_item_id` INT UNSIGNED NOT NULL,
    `score` TINYINT UNSIGNED NOT NULL,
    `category_score` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `keyword_score` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `color_score` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `location_score` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `date_score` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `match_details` TEXT NULL COMMENT 'JSON breakdown of matched attributes and keywords',
    `is_dismissed` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_match_pair` (`lost_item_id`, `found_item_id`),
    KEY `idx_matches_score` (`score`),
    KEY `idx_matches_lost` (`lost_item_id`),
    KEY `idx_matches_found` (`found_item_id`),
    CONSTRAINT `fk_matches_lost` FOREIGN KEY (`lost_item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_matches_found` FOREIGN KEY (`found_item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `claims` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `item_id` INT UNSIGNED NOT NULL,
    `claimant_id` INT UNSIGNED NOT NULL,
    `verification_details` TEXT NOT NULL COMMENT 'Private proof description visible only to claimant and admin',
    `identifying_marks` VARCHAR(255) NULL,
    `serial_or_id_hint` VARCHAR(120) NULL,
    `lost_context` VARCHAR(255) NULL,
    `proof_image_path` VARCHAR(255) NULL,
    `status` ENUM('Pending', 'Under Review', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    `admin_notes` TEXT NULL,
    `reviewed_by` INT UNSIGNED NULL,
    `reviewed_at` DATETIME NULL,
    `returned_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_claims_item` (`item_id`),
    KEY `idx_claims_claimant` (`claimant_id`),
    KEY `idx_claims_status` (`status`),
    CONSTRAINT `fk_claims_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_claims_claimant` FOREIGN KEY (`claimant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_claims_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_status_history` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `item_id` INT UNSIGNED NOT NULL,
    `old_status` VARCHAR(40) NULL,
    `new_status` VARCHAR(40) NOT NULL,
    `changed_by` INT UNSIGNED NULL,
    `note` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_history_item` (`item_id`),
    CONSTRAINT `fk_history_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `type` VARCHAR(40) NOT NULL DEFAULT 'info',
    `title` VARCHAR(140) NOT NULL,
    `message` TEXT NOT NULL,
    `link_url` VARCHAR(255) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notifications_user_read` (`user_id`, `is_read`),
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `actor_id` INT UNSIGNED NULL,
    `action` VARCHAR(80) NOT NULL,
    `entity_type` VARCHAR(50) NOT NULL,
    `entity_id` INT UNSIGNED NULL,
    `summary` VARCHAR(255) NOT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_audit_entity` (`entity_type`, `entity_id`),
    KEY `idx_audit_actor` (`actor_id`),
    CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default Categories
INSERT IGNORE INTO `categories` (`name`, `icon`, `description`) VALUES
('Wallets & Bags', 'bi-wallet2', 'Wallets, purses, backpacks, laptop bags and pouches'),
('Mobile Phones', 'bi-phone', 'Smartphones, feature phones and phone cases'),
('ID Cards & Documents', 'bi-person-badge', 'University IDs, NICs, driving licences and notebooks'),
('Keys', 'bi-key', 'Hostel keys, vehicle keys, locker keys and keychains'),
('Electronics & Accessories', 'bi-laptop', 'Laptops, chargers, earbuds, power banks, calculators and USB drives'),
('Books & Stationery', 'bi-book', 'Textbooks, lecture notes, pencil cases and geometry boxes'),
('Watches & Jewellery', 'bi-smartwatch', 'Wristwatches, smartwatches, rings, bracelets and spectacles'),
('Bottles & Personal Items', 'bi-cup-straw', 'Water bottles, umbrellas, helmets and jackets'),
('Other', 'bi-box-seam', 'Any other campus belongings not listed above');

-- Default Campus Locations (grouped by zone for smart matching proximity!)
INSERT IGNORE INTO `locations` (`name`, `zone`) VALUES
('Main Library — Reading Hall', 'Library Zone'),
('Main Library — Entrance & Lockers', 'Library Zone'),
('Faculty of Technological Studies', 'Technology Zone'),
('Computer Lab 01 & 02', 'Technology Zone'),
('Main Lecture Theatre Complex', 'Academic Core'),
('Science Faculty Courtyard', 'Academic Core'),
('Examination Hall', 'Academic Core'),
('Main Student Canteen', 'Common Zone'),
('Juice Bar & Cafeteria', 'Common Zone'),
('Auditorium', 'Common Zone'),
('Main Playground & Gymnasium', 'Sports Zone'),
('Student Hostel A (Boys)', 'Hostel Zone'),
('Student Hostel B (Girls)', 'Hostel Zone'),
('Main Gate & Security Office', 'Entrance Zone'),
('Parking Area (Staff & Student)', 'Entrance Zone'),
('Administration Building', 'Admin Zone'),
('Medical Centre', 'Common Zone');
