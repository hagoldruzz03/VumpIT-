-- vumpIT Database Setup Script - CORRECTED VERSION
-- Enhanced with 5 history records per student as per requirements
-- Run this in phpMyAdmin SQL tab or MySQL command line

-- Drop existing database if it exists (CAUTION: This deletes all data!)
DROP DATABASE IF EXISTS vumpit_db;

-- Create database
CREATE DATABASE vumpit_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Use the database
USE vumpit_db;

-- ========================================
-- TABLE: users (admin, coach)
-- ========================================
CREATE TABLE users (
    user_id VARCHAR(50) PRIMARY KEY,
    user_name VARCHAR(100) NOT NULL,
    user_type ENUM('admin', 'coach') NOT NULL,
    sport VARCHAR(100) DEFAULT 'General',
    coach_college VARCHAR(255) DEFAULT '',
    gender ENUM('Male', 'Female', 'Other') DEFAULT 'Male',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_type (user_type),
    INDEX idx_sport (sport)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================
-- TABLE: students (student, athlete)
-- ========================================
CREATE TABLE students (
    user_id VARCHAR(50) PRIMARY KEY,
    student_name VARCHAR(100) NOT NULL,
    user_type ENUM('student', 'athlete') NOT NULL DEFAULT 'student',
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    sport VARCHAR(100) DEFAULT 'General',
    coach_id VARCHAR(50) DEFAULT NULL,
    user_college VARCHAR(255) DEFAULT '',
    course VARCHAR(255) DEFAULT '',
    year VARCHAR(10) DEFAULT '',
    section VARCHAR(50) DEFAULT '',
    
    -- Current BMI measurements
    current_weight DECIMAL(5,2) DEFAULT NULL,
    current_height DECIMAL(5,2) DEFAULT NULL,
    updated_bmi_date DATE DEFAULT NULL,
    
    -- Current Jump measurements
    current_standing_reach DECIMAL(6,2) DEFAULT NULL,
    current_jump_reach DECIMAL(6,2) DEFAULT NULL,
    current_jump_height DECIMAL(6,2) DEFAULT NULL,
    updated_jump_date DATE DEFAULT NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (coach_id) REFERENCES users(user_id) ON DELETE SET NULL,
    INDEX idx_user_type (user_type),
    INDEX idx_coach_id (coach_id),
    INDEX idx_sport (sport)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================
-- TABLE: classes
-- ========================================
CREATE TABLE classes (
    class_id VARCHAR(50) PRIMARY KEY,
    class_name VARCHAR(100) NOT NULL,
    coach_id VARCHAR(50) NOT NULL,
    sport VARCHAR(100) DEFAULT 'General',
    user_college VARCHAR(255) NOT NULL,
    course VARCHAR(255) NOT NULL,
    year VARCHAR(10) NOT NULL,
    section VARCHAR(50) NOT NULL,
    schedule VARCHAR(255) DEFAULT '',
    location VARCHAR(255) DEFAULT '',
    total_students INT DEFAULT 0,
    total_all_students INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (coach_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_coach_id (coach_id),
    INDEX idx_sport (sport)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================
-- TABLE: class_enrollments
-- ========================================
CREATE TABLE class_enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    class_id VARCHAR(50) NOT NULL,
    user_id VARCHAR(50) NOT NULL,
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    UNIQUE KEY unique_enrollment (class_id, user_id),
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES students(user_id) ON DELETE CASCADE,
    INDEX idx_class_id (class_id),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================
-- TABLE: bmi_history
-- ========================================
CREATE TABLE bmi_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    measurement_date DATE NOT NULL,
    weight DECIMAL(5,2) NOT NULL,
    height DECIMAL(5,2) NOT NULL,
    bmi DECIMAL(5,2) NOT NULL,
    rating VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES students(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_date (measurement_date),
    INDEX idx_user_date (user_id, measurement_date DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================
-- TABLE: jump_history
-- ========================================
CREATE TABLE jump_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    measurement_date DATE NOT NULL,
    standing_reach DECIMAL(6,2) NOT NULL,
    jump_reach DECIMAL(6,2) NOT NULL,
    jump_height DECIMAL(6,2) NOT NULL,
    vertical_jump DECIMAL(6,2) NOT NULL,
    rating VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES students(user_id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_date (measurement_date),
    INDEX idx_user_date (user_id, measurement_date DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================
-- TABLE: coach_statistics
-- ========================================
CREATE TABLE coach_statistics (
    coach_id VARCHAR(50) PRIMARY KEY,
    sport VARCHAR(100) DEFAULT 'General',
    total_class INT DEFAULT 0,
    total_students INT DEFAULT 0,
    total_athletes INT DEFAULT 0,
    total_all_students INT DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (coach_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================
-- INSERT SAMPLE DATA
-- ========================================

-- Insert Admin User
INSERT INTO users (user_id, user_name, user_type, sport, coach_college, gender) 
VALUES ('ADMIN001', 'System Administrator', 'admin', 'All Sports', 'N/A', 'Male');

-- Insert Sample Coach
INSERT INTO users (user_id, user_name, user_type, sport, coach_college, gender) 
VALUES ('COACH001', 'John Smith', 'coach', 'Basketball', 'College of Engineering', 'Male');

-- Insert Sample Students with current measurements
INSERT INTO students (user_id, student_name, user_type, gender, sport, coach_id, user_college, course, year, section, current_weight, current_height, updated_bmi_date, current_standing_reach, current_jump_reach, current_jump_height, updated_jump_date) 
VALUES 
('STU001', 'Alice Johnson', 'student', 'Female', 'Basketball', 'COACH001', 'College of Engineering', 'BS Computer Engineering', 'III', 'A', 58.5, 165.0, '2025-11-14', 200.0, 245.0, 45.0, '2025-11-14'),
('ATH001', 'Bob Williams', 'athlete', 'Male', 'Basketball', 'COACH001', 'College of Engineering', 'BS Computer Engineering', 'II', 'B', 75.0, 180.0, '2025-11-14', 230.0, 295.0, 65.0, '2025-11-14');

-- Insert Sample Class
INSERT INTO classes (class_id, class_name, coach_id, sport, user_college, course, year, section, schedule, location, total_students, total_all_students) 
VALUES ('CLS0001', 'PE Basketball 101', 'COACH001', 'Basketball', 'College of Engineering', 'BS Computer Engineering', 'III', 'A', 'Mon/Wed 3-5 PM', 'Main Gymnasium', 2, 2);

-- Insert Sample Enrollments
INSERT INTO class_enrollments (class_id, user_id) 
VALUES 
('CLS0001', 'STU001'),
('CLS0001', 'ATH001');

-- ========================================
-- BMI HISTORY - 5 RECORDS PER STUDENT
-- ========================================

-- STU001 (Alice Johnson - Female) - 5 BMI Records over 3 months
INSERT INTO bmi_history (user_id, measurement_date, weight, height, bmi, rating, created_at) VALUES
-- November 2025
('STU001', '2025-11-14', 58.5, 165.0, 21.49, 'Normal', '2025-11-14 14:30:00'),
('STU001', '2025-11-07', 58.2, 165.0, 21.38, 'Normal', '2025-11-07 10:15:00'),

-- October 2025
('STU001', '2025-10-24', 57.8, 165.0, 21.23, 'Normal', '2025-10-24 15:20:00'),
('STU001', '2025-10-10', 57.5, 165.0, 21.12, 'Normal', '2025-10-10 09:45:00'),

-- September 2025
('STU001', '2025-09-26', 57.0, 165.0, 20.94, 'Normal', '2025-09-26 11:30:00');

-- ATH001 (Bob Williams - Male) - 5 BMI Records over 3 months
INSERT INTO bmi_history (user_id, measurement_date, weight, height, bmi, rating, created_at) VALUES
-- November 2025
('ATH001', '2025-11-14', 75.0, 180.0, 23.15, 'Normal', '2025-11-14 14:35:00'),
('ATH001', '2025-11-07', 74.5, 180.0, 23.00, 'Normal', '2025-11-07 10:20:00'),

-- October 2025
('ATH001', '2025-10-24', 74.0, 180.0, 22.84, 'Normal', '2025-10-24 15:25:00'),
('ATH001', '2025-10-10', 73.5, 180.0, 22.69, 'Normal', '2025-10-10 09:50:00'),

-- September 2025
('ATH001', '2025-09-26', 73.0, 180.0, 22.53, 'Normal', '2025-09-26 11:35:00');

-- ========================================
-- JUMP HISTORY - 5 RECORDS PER STUDENT
-- ========================================

-- STU001 (Alice Johnson - Female) - 5 Jump Records over 3 months
INSERT INTO jump_history (user_id, measurement_date, standing_reach, jump_reach, jump_height, vertical_jump, rating, created_at) VALUES
-- November 2025
('STU001', '2025-11-14', 200.0, 245.0, 45.0, 45.0, 'Average', '2025-11-14 14:40:00'),
('STU001', '2025-11-07', 199.0, 243.0, 44.0, 44.0, 'Average', '2025-11-07 10:25:00'),

-- October 2025
('STU001', '2025-10-24', 198.0, 240.0, 42.0, 42.0, 'Average', '2025-10-24 15:30:00'),
('STU001', '2025-10-10', 197.0, 237.0, 40.0, 40.0, 'Average', '2025-10-10 09:55:00'),

-- September 2025
('STU001', '2025-09-26', 196.0, 234.0, 38.0, 38.0, 'Average', '2025-09-26 11:40:00');

-- ATH001 (Bob Williams - Male) - 5 Jump Records over 3 months
INSERT INTO jump_history (user_id, measurement_date, standing_reach, jump_reach, jump_height, vertical_jump, rating, created_at) VALUES
-- November 2025
('ATH001', '2025-11-14', 230.0, 295.0, 65.0, 65.0, 'Good', '2025-11-14 14:45:00'),
('ATH001', '2025-11-07', 229.0, 292.0, 63.0, 63.0, 'Average', '2025-11-07 10:30:00'),

-- October 2025
('ATH001', '2025-10-24', 228.0, 289.0, 61.0, 61.0, 'Average', '2025-10-24 15:35:00'),
('ATH001', '2025-10-10', 227.0, 285.0, 58.0, 58.0, 'Average', '2025-10-10 10:00:00'),

-- September 2025
('ATH001', '2025-09-26', 226.0, 281.0, 55.0, 55.0, 'Average', '2025-09-26 11:45:00');

-- ========================================
-- Update Coach Statistics
-- ========================================
INSERT INTO coach_statistics (coach_id, sport, total_class, total_students, total_athletes, total_all_students) 
VALUES ('COACH001', 'Basketball', 1, 1, 1, 2);

-- ========================================
-- VERIFICATION QUERIES
-- ========================================

-- Check all tables
SELECT 'users' as table_name, COUNT(*) as count FROM users
UNION ALL
SELECT 'students', COUNT(*) FROM students
UNION ALL
SELECT 'classes', COUNT(*) FROM classes
UNION ALL
SELECT 'class_enrollments', COUNT(*) FROM class_enrollments
UNION ALL
SELECT 'bmi_history', COUNT(*) FROM bmi_history
UNION ALL
SELECT 'jump_history', COUNT(*) FROM jump_history
UNION ALL
SELECT 'coach_statistics', COUNT(*) FROM coach_statistics;

-- Verify BMI history counts per student
SELECT 'BMI History Count per Student:' as Info;
SELECT user_id, COUNT(*) as total_records 
FROM bmi_history 
GROUP BY user_id;

-- Verify Jump history counts per student
SELECT 'Jump History Count per Student:' as Info;
SELECT user_id, COUNT(*) as total_records 
FROM jump_history 
GROUP BY user_id;

-- Display sample data
SELECT 'Sample Users:' as Info;
SELECT user_id, user_name, user_type, sport FROM users;

SELECT 'Sample Students:' as Info;
SELECT user_id, student_name, user_type, gender FROM students;

SELECT '✅ Database setup complete with 5 BMI and 5 Jump history records per student!' as Status;
