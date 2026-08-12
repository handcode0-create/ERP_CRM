-- Path: database/sql/04_guests.sql
USE `hotel_la_source`;

CREATE TABLE IF NOT EXISTS `guests` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(255) NULL,
    `phone` VARCHAR(30) NOT NULL,
    `nationality` VARCHAR(100) NULL DEFAULT 'Ivoirienne',
    `address` TEXT NULL,
    `city` VARCHAR(100) NULL DEFAULT 'Adzopé',
    `country` VARCHAR(100) NULL DEFAULT 'Côte d''Ivoire',
    `is_vip` BOOLEAN NOT NULL DEFAULT FALSE,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL,
    INDEX `idx_guests_phone` (`phone`),
    INDEX `idx_guests_email` (`email`),
    FULLTEXT INDEX `ft_guests_name` (`first_name`, `last_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `guest_documents` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `guest_id` BIGINT UNSIGNED NOT NULL,
    `document_type` VARCHAR(50) NOT NULL COMMENT 'cni, passport, driving_license, consular_card',
    `document_number` VARCHAR(100) NOT NULL,
    `issued_at` DATE NULL,
    `expires_at` DATE NULL,
    `file_path` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_gd_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`) ON DELETE CASCADE,
    INDEX `idx_gd_number` (`document_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;