-- ============================================================
--  OSA EVENT REGISTRATION SYSTEM — DATABASE SETUP
--  Run this in phpMyAdmin or MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS `event_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `event_db`;

-- ── ADMINS ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `admins` (
    `id`         INT            AUTO_INCREMENT PRIMARY KEY,
    `username`   VARCHAR(50)    NOT NULL UNIQUE,
    `password`   VARCHAR(255)   NOT NULL,
    `full_name`  VARCHAR(100)   NOT NULL DEFAULT '',
    `role`       ENUM('superadmin','admin') DEFAULT 'admin',
    `created_at` TIMESTAMP      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default: username=admin  password=password
INSERT IGNORE INTO `admins` (`username`, `password`, `full_name`, `role`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'superadmin');

-- ── EVENTS ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `events` (
    `id`                INT           AUTO_INCREMENT PRIMARY KEY,
    `event_key`         VARCHAR(50)   NOT NULL UNIQUE,
    `event_name`        VARCHAR(150)  NOT NULL,
    `event_date`        DATE,
    `event_time`        TIME,
    `event_location`    VARCHAR(200),
    `event_description` TEXT,
    `max_slots`         INT           DEFAULT 100,
    `status`            ENUM('open','closed','cancelled') DEFAULT 'open',
    `created_at`        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `events` (`event_key`, `event_name`, `event_date`, `event_time`, `event_location`, `max_slots`) VALUES
('quiz_bowl',      'Academic Quiz Bowl',      '2026-04-15', '08:00:00', 'Main Auditorium',   60),
('sports_fest',    'University Sports Fest',  '2026-04-20', '07:00:00', 'University Oval',   200),
('cultural_night', 'Cultural Night',          '2026-04-25', '18:00:00', 'Covered Court',     150),
('science_fair',   'Science & Tech Fair',     '2026-04-28', '09:00:00', 'Science Building',  80),
('leadership',     'Leadership Summit',       '2026-05-02', '08:00:00', 'Seminar Hall A',    50);

-- ── REGISTRATIONS ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `registrations` (
    `id`                INT           AUTO_INCREMENT PRIMARY KEY,
    `reg_code`          VARCHAR(20)   NOT NULL UNIQUE,
    `full_name`         VARCHAR(150)  NOT NULL,
    `email`             VARCHAR(150)  NOT NULL,
    `student_no`        VARCHAR(30)   NOT NULL,
    `year_level`        VARCHAR(10),
    `course`            VARCHAR(100),
    `event`             VARCHAR(50),
    `accommodations`    VARCHAR(255)  DEFAULT '',
    `remarks`           TEXT,
    `profile_photo`     VARCHAR(255)  DEFAULT NULL,
    `age`               INT           DEFAULT NULL,
    `contact_no`        VARCHAR(20)   DEFAULT '',
    `sex`               ENUM('Male','Female','Other') DEFAULT NULL,
    `birthdate`         DATE          DEFAULT NULL,
    `emergency_contact` VARCHAR(200)  DEFAULT '',
    `facebook`          VARCHAR(200)  DEFAULT '',
    `instagram`         VARCHAR(100)  DEFAULT '',
    `tiktok`            VARCHAR(100)  DEFAULT '',
    `hobbies`           VARCHAR(255)  DEFAULT '',
    `about_me`          TEXT,
    `status`            ENUM('pending','confirmed','attended','cancelled') DEFAULT 'pending',
    `registered_at`     TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_student_event` (`student_no`, `event`),
    INDEX `idx_status`        (`status`),
    INDEX `idx_reg_code`      (`reg_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ANNOUNCEMENTS ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `announcements` (
    `id`         INT          AUTO_INCREMENT PRIMARY KEY,
    `title`      VARCHAR(200) NOT NULL,
    `body`       TEXT         NOT NULL,
    `priority`   ENUM('normal','important','urgent') DEFAULT 'normal',
    `is_active`  TINYINT(1)   DEFAULT 1,
    `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `announcements` (`title`, `body`, `priority`) VALUES
('Welcome to S.Y. 2026–2027 Events!', 'Registration is now open for all university events. Early bird slots are limited — register now!', 'important'),
('Required Documents Reminder',       'Please bring your school ID to all events. Your registration confirmation will be sent via email.', 'normal');

-- ── ACTIVITY LOGS ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id`         INT          AUTO_INCREMENT PRIMARY KEY,
    `admin_id`   INT          DEFAULT NULL,
    `action`     VARCHAR(100) NOT NULL,
    `details`    TEXT,
    `ip_address` VARCHAR(45)  DEFAULT '',
    `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_admin` (`admin_id`),
    INDEX `idx_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── NOTE ─────────────────────────────────────────────────────
-- Create an /uploads/ folder in your project root and make it writable.
-- Default admin credentials: username=admin  password=password
-- CHANGE THE PASSWORD after your first login!
