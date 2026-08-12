-- Path: database/sql/06_checkin_checkout.sql
USE `hotel_la_source`;

CREATE TABLE IF NOT EXISTS `stays` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `reservation_id` BIGINT UNSIGNED NULL,
    `room_id` BIGINT UNSIGNED NOT NULL,
    `primary_guest_id` BIGINT UNSIGNED NOT NULL,
    `actual_check_in` DATETIME NOT NULL,
    `expected_check_out` DATETIME NOT NULL,
    `actual_check_out` DATETIME NULL,
    `status` VARCHAR(50) NOT NULL DEFAULT 'active' COMMENT 'active, completed, extended',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_stays_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_stays_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_stays_guest` FOREIGN KEY (`primary_guest_id`) REFERENCES `guests` (`id`) ON DELETE RESTRICT,
    INDEX `idx_stays_status` (`status`),
    INDEX `idx_stays_dates` (`actual_check_in`, `actual_check_out`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stay_guests` (
    `stay_id` BIGINT UNSIGNED NOT NULL,
    `guest_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`stay_id`, `guest_id`),
    CONSTRAINT `fk_sg_stay` FOREIGN KEY (`stay_id`) REFERENCES `stays` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sg_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `card_keys` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `stay_id` BIGINT UNSIGNED NOT NULL,
    `card_number` VARCHAR(100) NOT NULL,
    `issued_at` DATETIME NOT NULL,
    `returned_at` DATETIME NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ck_stay` FOREIGN KEY (`stay_id`) REFERENCES `stays` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;