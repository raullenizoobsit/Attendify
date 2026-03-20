-- =============================================================
-- ATTENDIFY DATABASE SCHEMA
-- =============================================================
-- Run this SQL script to initialize the Attendify database
-- All tables are created with proper relationships

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS attendify;
USE attendify;

-- =============================================================
-- 1. USERS TABLE (Students, Teachers, Admins)
-- =============================================================
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `id_number` VARCHAR(50) UNIQUE NOT NULL,
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `first_name` VARCHAR(100) NOT NULL,
    `last_name` VARCHAR(100) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(20),
    `address` TEXT,
    
    -- Roles: student, teacher, admin
    `role` ENUM('student', 'teacher', 'admin') NOT NULL DEFAULT 'student',
    
    -- Additional fields based on role
    `department` VARCHAR(100),          -- For teachers
    `year_level` VARCHAR(50),           -- For students (e.g., "1st Year", "2nd Year")
    `section` VARCHAR(50),              -- For students (e.g., "A", "B", "C")
    
    -- Status and timestamps
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `last_login` DATETIME,
    
    -- For contact/notifications
    `message` LONGTEXT,
    
    INDEX `idx_id_number` (`id_number`),
    INDEX `idx_email` (`email`),
    INDEX `idx_role` (`role`),
    INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 2. SUBJECTS TABLE
-- =============================================================
CREATE TABLE IF NOT EXISTS `subjects` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `subject_name` VARCHAR(100) NOT NULL,
    `subject_code` VARCHAR(20) UNIQUE NOT NULL,
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX `idx_subject_code` (`subject_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 3. CLASS SECTIONS TABLE
-- =============================================================
CREATE TABLE IF NOT EXISTS `class_sections` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `subject_id` INT NOT NULL,
    `teacher_id` INT NOT NULL,
    `section_name` VARCHAR(50) NOT NULL,
    
    -- Schedule info
    `schedule` VARCHAR(100),           -- e.g., "Monday 9:00 AM - 10:30 AM"
    `room` VARCHAR(50),                -- Room/building number
    
    -- Academic period info
    `academic_year` VARCHAR(10) NOT NULL,  -- e.g., "2024-2025"
    `semester` ENUM('1st Semester', '2nd Semester', 'Summer') DEFAULT '1st Semester',
    
    -- Optional: day of week (can be derived from schedule)
    `day` VARCHAR(20),
    
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_teacher_id` (`teacher_id`),
    INDEX `idx_subject_id` (`subject_id`),
    INDEX `idx_is_active` (`is_active`),
    UNIQUE KEY `unique_class_section` (`subject_id`, `section_name`, `teacher_id`, `academic_year`, `semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 4. CLASS ENROLLMENTS TABLE
-- =============================================================
CREATE TABLE IF NOT EXISTS `class_enrollments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `class_section_id` INT NOT NULL,
    `status` ENUM('active', 'inactive', 'dropped') DEFAULT 'active',
    `enrolled_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_section_id`) REFERENCES `class_sections` (`id`) ON DELETE CASCADE,
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_class_id` (`class_section_id`),
    INDEX `idx_status` (`status`),
    UNIQUE KEY `unique_enrollment` (`student_id`, `class_section_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 5. ATTENDANCE RECORDS TABLE
-- =============================================================
CREATE TABLE IF NOT EXISTS `attendance_records` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `class_section_id` INT NOT NULL,
    `attendance_date` DATE NOT NULL,
    
    -- Status: present, late, absent, excused
    `status` ENUM('present', 'absent', 'late', 'excused') NOT NULL,
    
    -- Optional time tracking
    `check_in_time` TIME,
    `marked_by` INT,                   -- Teacher who marked attendance
    `remarks` VARCHAR(255),            -- e.g., "Appeal #123 approved"
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_section_id`) REFERENCES `class_sections` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_class_id` (`class_section_id`),
    INDEX `idx_attendance_date` (`attendance_date`),
    INDEX `idx_status` (`status`),
    UNIQUE KEY `unique_attendance` (`student_id`, `class_section_id`, `attendance_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 6. ATTENDANCE APPEALS TABLE
-- =============================================================
CREATE TABLE IF NOT EXISTS `attendance_appeals` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `class_section_id` INT NOT NULL,
    `attendance_date` DATE NOT NULL,
    
    `reason` VARCHAR(500) NOT NULL,
    `proof_note` TEXT,                 -- Student's explanation / evidence
    
    -- Status: pending, approved, rejected
    `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    
    -- Teacher review
    `reviewed_by` INT,                 -- Admin who reviewed
    `reviewer_note` TEXT,
    `reviewed_at` DATETIME,
    
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_section_id`) REFERENCES `class_sections` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_student_id` (`student_id`),
    INDEX `idx_class_id` (`class_section_id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 7. ANNOUNCEMENTS TABLE
-- =============================================================
CREATE TABLE IF NOT EXISTS `announcements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `content` LONGTEXT NOT NULL,
    
    `author_id` INT NOT NULL,
    `class_section_id` INT,            -- NULL = school-wide; specific class = targeted
    
    -- Priority level for filtering
    `priority` ENUM('normal', 'important', 'urgent') DEFAULT 'normal',
    
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_section_id`) REFERENCES `class_sections` (`id`) ON DELETE SET NULL,
    INDEX `idx_author_id` (`author_id`),
    INDEX `idx_class_id` (`class_section_id`),
    INDEX `idx_priority` (`priority`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- INSERT SAMPLE DATA (Optional)
-- =============================================================

-- Sample admin user (password: admin123)
INSERT IGNORE INTO `users` 
    (`id_number`, `email`, `first_name`, `last_name`, `password_hash`, `role`, `is_active`) 
VALUES 
    ('ADMIN001', 'admin@attendify.local', 'Admin', 'User', '$2y$12$hKq/wK6ySXdYcVrmkj7YAu7HPiZ3D8hpBX8Y6chpIiIg5Hq9jqyJi', 'admin', 1);

-- Sample teacher user (password: teacher123)
INSERT IGNORE INTO `users` 
    (`id_number`, `email`, `first_name`, `last_name`, `password_hash`, `role`, `department`, `is_active`) 
VALUES 
    ('TEACH001', 'teacher@attendify.local', 'John', 'Teacher', '$2y$12$iUK/uF6zUYeYdXwsl8aaouPJLs4a9rttUfR8S. rVhppnMlqK1lxy1m', 'teacher', 'Mathematics', 1);

-- Sample student user (password: student123)
INSERT IGNORE INTO `users` 
    (`id_number`, `email`, `first_name`, `last_name`, `password_hash`, `role`, `year_level`, `section`, `is_active`) 
VALUES 
    ('STUD001', 'student@attendify.local', 'Jane', 'Student', '$2y$12$jUtL_uH7bXfZeXztVm9bbvQKMu5b9lZuHgZ9X7uXMkkoNvmL2mxy1n', 'student', '1st Year', 'A', 1);

-- Sample subjects
INSERT IGNORE INTO `subjects` (`subject_name`, `subject_code`) VALUES
    ('Mathematics', 'MATH101'),
    ('Physics', 'PHYS101'),
    ('Chemistry', 'CHEM101'),
    ('English Literature', 'ENG101'),
    ('Computer Science', 'CS101');

-- Sample class section
INSERT IGNORE INTO `class_sections` 
    (`subject_id`, `teacher_id`, `section_name`, `schedule`, `room`, `academic_year`, `semester`, `is_active`) 
VALUES 
    (1, 2, 'Section A', 'Monday 09:00 AM - 10:30 AM', 'Room 101', '2024-2025', '1st Semester', 1);

-- Sample class enrollment
INSERT IGNORE INTO `class_enrollments` (`student_id`, `class_section_id`, `status`) 
VALUES 
    (3, 1, 'active');

-- =============================================================
-- CREATE INDEXES FOR BETTER PERFORMANCE
-- =============================================================
CREATE INDEX IF NOT EXISTS `idx_attendance_date_class` ON `attendance_records` (`class_section_id`, `attendance_date`);
CREATE INDEX IF NOT EXISTS `idx_appeal_class_date` ON `attendance_appeals` (`class_section_id`, `attendance_date`);
