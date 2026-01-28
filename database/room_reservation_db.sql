-- Room Booking System Database Schema
-- Version: 2.0
-- Last Updated: 2026-01-28
--
-- This schema supports the UTM Room Booking System

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Database: `room_reservation_db`
-- --------------------------------------------------------

-- --------------------------------------------------------
-- Table: `users`
-- Stores all user accounts including admins, lecturers, students, and staff
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `Fullname` varchar(100) NOT NULL DEFAULT '',
  `Email` varchar(100) NOT NULL DEFAULT '',
  `password_hash` varchar(255) NOT NULL,
  `User_Type` enum('Admin','SuperAdmin','Technical Admin','Lecturer','Student','Staff') NOT NULL DEFAULT 'Student',
  `remember_token` varchar(255) DEFAULT NULL,
  `remember_token_expiry` datetime DEFAULT NULL,
  `Phone_Number` varchar(20) DEFAULT NULL,
  `Created_At` datetime DEFAULT current_timestamp(),
  `Updated_At` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `Email` (`Email`),
  KEY `idx_reset_token` (`reset_token`),
  KEY `idx_remember_token` (`remember_token`),
  KEY `idx_user_type` (`User_Type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: `rooms`
-- Stores information about available rooms for booking
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `rooms` (
  `room_id` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `building` varchar(100) DEFAULT NULL,
  `floor` varchar(20) DEFAULT NULL,
  `capacity` int(11) DEFAULT 30,
  `facilities` text DEFAULT NULL COMMENT 'JSON or comma-separated list of facilities',
  `description` text DEFAULT NULL,
  `status` enum('available','maintenance','unavailable') NOT NULL DEFAULT 'available',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`room_id`),
  KEY `idx_room_status` (`status`),
  KEY `idx_room_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: `bookings`
-- Stores all room booking records
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` varchar(50) DEFAULT NULL COMMENT 'Groups multiple slots into one booking session',
  `ticket` varchar(20) DEFAULT NULL COMMENT 'User-visible booking reference number',
  `user_id` int(11) NOT NULL,
  `room_id` varchar(20) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `tel` varchar(20) DEFAULT NULL,
  `slot_date` date NOT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `status` enum('pending','booked','rejected','cancelled','deleted','maintenance') NOT NULL DEFAULT 'pending',
  `recurring` tinyint(1) DEFAULT 0 COMMENT 'Is this a recurring booking',
  `recurring_id` int(11) DEFAULT NULL COMMENT 'Links to recurring_bookings table',
  `tech_token` varchar(64) DEFAULT NULL COMMENT 'Token for technician access',
  `tech_status` enum('Pending','In Progress','Work Done','Verified') DEFAULT NULL,
  `tech_completed_at` datetime DEFAULT NULL,
  `technician` varchar(100) DEFAULT NULL COMMENT 'Assigned technician name/email',
  `linked_problem_id` int(11) DEFAULT NULL COMMENT 'Links to room_problems table',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `cancelled_by` int(11) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_room_id` (`room_id`),
  KEY `idx_session_id` (`session_id`),
  KEY `idx_slot_date` (`slot_date`),
  KEY `idx_status` (`status`),
  KEY `idx_booking_lookup` (`room_id`, `slot_date`, `time_start`),
  KEY `idx_tech_token` (`tech_token`),
  KEY `idx_linked_problem` (`linked_problem_id`),
  CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_cancelled_by` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: `recurring_bookings`
-- Stores recurring booking patterns
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `recurring_bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `room_id` varchar(20) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `day_of_week` tinyint(1) NOT NULL COMMENT '0=Sunday, 1=Monday, ..., 6=Saturday',
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('active','paused','completed','cancelled') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_recurring_room` (`room_id`),
  KEY `idx_recurring_user` (`user_id`),
  KEY `idx_recurring_day` (`day_of_week`),
  CONSTRAINT `fk_recurring_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_recurring_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: `room_problems`
-- Tracks reported room issues and maintenance tasks
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `room_problems` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'Who reported the problem',
  `room_id` varchar(20) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `priority` enum('Normal','High','Critical') NOT NULL DEFAULT 'Normal',
  `status` enum('Pending','In Progress','Resolved') NOT NULL DEFAULT 'Pending',
  `report_source` enum('User','Admin') NOT NULL DEFAULT 'User',
  `admin_notice` tinyint(1) DEFAULT 0 COMMENT 'Flag for admin notification',
  `notice_msg` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `resolved_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_problem_room` (`room_id`),
  KEY `idx_problem_status` (`status`),
  KEY `idx_problem_user` (`user_id`),
  KEY `idx_problem_created` (`created_at`),
  CONSTRAINT `fk_problem_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_problem_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: `email_logs`
-- Logs all sent emails for tracking and debugging
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `email_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `recipient` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `email_type` varchar(50) DEFAULT NULL COMMENT 'Type: booking_confirmation, rejection, reminder, etc.',
  `status` enum('sent','failed','pending') NOT NULL DEFAULT 'pending',
  `error_message` text DEFAULT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `sent_at` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_email_recipient` (`recipient`),
  KEY `idx_email_status` (`status`),
  KEY `idx_email_type` (`email_type`),
  KEY `idx_email_booking` (`booking_id`),
  KEY `idx_email_sent_at` (`sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table: `admin_logs`
-- Audit trail for admin actions
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `admin_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL COMMENT 'Action type: approve, reject, delete, etc.',
  `target_type` varchar(50) DEFAULT NULL COMMENT 'What was affected: booking, user, room, etc.',
  `target_id` int(11) DEFAULT NULL,
  `booking_id` int(11) DEFAULT NULL COMMENT 'Related booking ID if applicable',
  `note` text DEFAULT NULL COMMENT 'Additional notes or reason',
  `details` text DEFAULT NULL COMMENT 'JSON or description of what changed',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_log_admin` (`admin_id`),
  KEY `idx_log_action` (`action`),
  KEY `idx_log_created` (`created_at`),
  KEY `idx_log_booking` (`booking_id`),
  CONSTRAINT `fk_log_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Legacy table: `timetable`
-- Kept for backward compatibility, migrate to `bookings` table
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `timetable` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `room` varchar(80) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `tel` varchar(20) DEFAULT NULL,
  `slot_date` date NOT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `status` enum('pending','booked','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `cancelled_by` int(11) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `active_key` varchar(255) GENERATED ALWAYS AS (case when `status` in ('pending','booked') then concat(`room`,'|',`slot_date`,'|',time_format(`time_start`,'%H:%i:%s')) else NULL end) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ux_active_booking` (`active_key`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_timetable_date` (`slot_date`),
  KEY `idx_timetable_status` (`status`),
  CONSTRAINT `fk_timetable_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Sample data for rooms
-- --------------------------------------------------------

INSERT INTO `rooms` (`room_id`, `name`, `building`, `floor`, `capacity`, `facilities`, `status`) VALUES
('bk1', 'Bilik Kuliah 1', 'Block A', 'Ground', 50, 'Projector, Whiteboard, Air Conditioning', 'available'),
('bk2', 'Bilik Kuliah 2', 'Block A', 'Ground', 50, 'Projector, Whiteboard, Air Conditioning', 'available'),
('bk3', 'Bilik Kuliah 3', 'Block A', '1st Floor', 40, 'Projector, Whiteboard', 'available'),
('bk4', 'Bilik Kuliah 4', 'Block A', '1st Floor', 40, 'Projector, Whiteboard', 'available'),
('lab1', 'Computer Lab 1', 'Block B', 'Ground', 30, 'Computers, Projector, Air Conditioning', 'available'),
('lab2', 'Computer Lab 2', 'Block B', 'Ground', 30, 'Computers, Projector, Air Conditioning', 'available'),
('meeting1', 'Meeting Room 1', 'Block C', '2nd Floor', 15, 'Smart TV, Whiteboard, Video Conferencing', 'available'),
('meeting2', 'Meeting Room 2', 'Block C', '2nd Floor', 10, 'Projector, Whiteboard', 'available')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
