-- Path: database/sql/13_reports.sql
USE `hotel_la_source`;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL COMMENT 'create, update, delete, login, export',
    `auditable_type` VARCHAR(255) NULL,
    `auditable_id` BIGINT UNSIGNED NULL,
    `old_values` JSON NULL,
    `new_values` JSON NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_audit_auditable` (`auditable_type`, `auditable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_summaries` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `report_date` DATE NOT NULL UNIQUE,
    `total_revenue` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `room_revenue` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `restaurant_revenue` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `occupancy_rate` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
    `total_checkins` INT UNSIGNED NOT NULL DEFAULT 0,
    `total_checkouts` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_ds_date` (`report_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;