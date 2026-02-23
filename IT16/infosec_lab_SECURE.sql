-- SECURE Database Schema
-- Improvements:
-- 1. Proper normalization (separate courses table)
-- 2. Foreign key constraints
-- 3. Password hashing (bcrypt)
-- 4. NOT NULL constraints on critical fields
-- 5. UNIQUE constraints where needed
-- 6. Proper indexing
-- 7. DEFAULT values for important fields

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `infosec_lab_secure` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `infosec_lab_secure`;

-- =====================================================
-- Table 1: users (Authentication)
-- =====================================================
-- SECURITY IMPROVEMENTS:
-- - Passwords will be hashed with password_hash()
-- - UNIQUE constraint on username prevents duplicate users
-- - NOT NULL constraints on critical fields
-- - Proper indexing for performance
-- =====================================================

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Hashed with password_hash()',
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=active, 0=inactive',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username_unique` (`username`),
  UNIQUE KEY `email_unique` (`email`),
  KEY `idx_username` (`username`),
  KEY `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Insert default admin user
-- Password will be set separately using password_hash()
-- Original plaintext: admin123
-- For setup, you can use:
-- password_hash('admin123', PASSWORD_BCRYPT)
-- =====================================================

INSERT INTO `users` (`id`, `username`, `password`, `email`, `is_active`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.79LbSLFjm', 'admin@example.com', 1);

-- =====================================================
-- Table 2: courses (NEW - Normalization)
-- =====================================================
-- SECURITY & DESIGN IMPROVEMENTS:
-- - Separate courses table reduces redundancy
-- - Each course stored once instead of repeated for each student
-- - Foreign key constraint ensures data integrity
-- - Unique course code prevents duplicates
-- =====================================================

DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credits` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_code_unique` (`course_code`),
  KEY `idx_course_code` (`course_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample courses
INSERT INTO `courses` (`id`, `course_code`, `course_name`, `course_description`, `credits`) VALUES
(1, 'CS101', 'Introduction to Computer Science', 'Fundamentals of programming and algorithms', 3),
(2, 'CS201', 'Data Structures', 'Advanced data structures and algorithms', 4),
(3, 'CS301', 'Database Systems', 'Relational databases and SQL', 3);

-- =====================================================
-- Table 3: students (IMPROVED)
-- =====================================================
-- SECURITY & DESIGN IMPROVEMENTS:
-- - UNIQUE constraint on student_id prevents duplicates
-- - Foreign key constraint to courses table
-- - NOT NULL constraints on critical fields
-- - Removed redundant course_description (now in courses table)
-- - Added timestamps for audit trail
-- - Proper indexing for performance
-- =====================================================

DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fullname` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` int(11) NOT NULL COMMENT 'Foreign key to courses table',
  `enrollment_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=active, 0=inactive',
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id_unique` (`student_id`),
  KEY `idx_student_id` (`student_id`),
  KEY `idx_email` (`email`),
  KEY `idx_course_id` (`course_id`),
  KEY `idx_is_active` (`is_active`),
  CONSTRAINT `fk_students_courses` FOREIGN KEY (`course_id`) 
    REFERENCES `courses` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Insert sample student data
-- =====================================================

INSERT INTO `students` (`id`, `student_id`, `fullname`, `email`, `course_id`) VALUES
(1, 'STU001', 'John Doe', 'john@example.com', 1),
(2, 'STU002', 'Jane Smith', 'jane@example.com', 2);

-- =====================================================
-- Table 4: audit_log (NEW - Security Audit Trail)
-- =====================================================
-- PURPOSE:
-- - Track all administrative actions
-- - Compliance and forensic analysis
-- - Detect suspicious activities
-- =====================================================

DROP TABLE IF EXISTS `audit_log`;
CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `table_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `record_id` int(11) DEFAULT NULL,
  `old_values` longtext COLLATE utf8mb4_unicode_ci,
  `new_values` longtext COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_action` (`action`),
  CONSTRAINT `fk_audit_log_users` FOREIGN KEY (`user_id`) 
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table 5: session_management (NEW - Enhanced Security)
-- =====================================================
-- PURPOSE:
-- - Track active sessions
-- - Detect suspicious login patterns
-- - Implement session management policies
-- =====================================================

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `session_token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `login_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_activity` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `logout_time` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_session_token` (`session_token`),
  KEY `idx_is_active` (`is_active`),
  CONSTRAINT `fk_sessions_users` FOREIGN KEY (`user_id`) 
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- AUTO_INCREMENT Settings
-- =====================================================

ALTER TABLE `users` AUTO_INCREMENT=2;
ALTER TABLE `courses` AUTO_INCREMENT=4;
ALTER TABLE `students` AUTO_INCREMENT=3;
ALTER TABLE `audit_log` AUTO_INCREMENT=1;
ALTER TABLE `sessions` AUTO_INCREMENT=1;

COMMIT;

-- =====================================================
-- BACKUP & RECOVERY STRATEGY
-- =====================================================
-- 
-- DAILY BACKUP PROCEDURE:
-- - Automated daily mysqldump at 2 AM (off-peak)
-- - Command: mysqldump --user=root --password infosec_lab_secure > backup_$(date +\%Y\%m\%d).sql
-- - Store backups in: /backups/infosec_lab/
-- - Retention: Keep last 30 days of backups
-- 
-- WEEKLY FULL BACKUP:
-- - Complete backup with all tables
-- - Tested restore on test server
-- - Stored offsite
-- 
-- POINT-IN-TIME RECOVERY:
-- - Enable binary logging
-- - Maintain at least 7 days of binlogs
-- - Document recovery procedures
-- 
-- DISASTER RECOVERY TEST:
-- - Monthly restore test on test environment
-- - Verify data integrity
-- - Document recovery time
-- 
-- =====================================================

