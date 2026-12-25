-- Run once on an existing attendance_db to enable admin-approved attendance changes.
USE `attendance_db`;

CREATE TABLE IF NOT EXISTS `attendance_change_requests` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `teacher_id` INT NOT NULL,
    `subject_id` INT NOT NULL,
    `attendance_date` DATE NOT NULL,
    `time_slot` VARCHAR(50) NOT NULL,
    `reason` TEXT NOT NULL,
    `requested_changes` LONGTEXT NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `admin_feedback` TEXT NULL,
    `reviewed_by` INT NULL,
    `reviewed_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_attendance_change_status` (`status`, `created_at`),
    INDEX `idx_attendance_change_session` (`subject_id`, `attendance_date`, `time_slot`),
    CONSTRAINT `attendance_change_teacher_fk` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `attendance_change_subject_fk` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
    CONSTRAINT `attendance_change_reviewer_fk` FOREIGN KEY (`reviewed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
