-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 17, 2025 at 06:24 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `booking_system_db`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `cleanup_security_data` ()   BEGIN
    -- Remove old security logs (older than 30 days)
    DELETE FROM security_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
    
    -- Remove expired IP blocks
    DELETE FROM ip_blocks WHERE expires_at < NOW();
    
    -- Remove old OTP codes (older than 1 hour) - keep existing cleanup
    DELETE FROM otps WHERE expires_at < NOW();
    DELETE FROM otp_rate_limits WHERE last_attempt_at < DATE_SUB(NOW(), INTERVAL 1 DAY);
    
    -- Remove expired sessions
    DELETE FROM user_sessions WHERE expires_at < NOW();
    
    -- Remove old password history (keep last 5 for each user)
    DELETE ph1 FROM password_history ph1
    JOIN (
        SELECT user_id, 
               id,
               ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY created_at DESC) as rn
        FROM password_history
    ) ph2 ON ph1.id = ph2.id
    WHERE ph2.rn > 5;
    
    -- Reset daily login attempts at midnight
    UPDATE users SET login_attempts_today = 0 
    WHERE DATE(COALESCE(last_login, created_at)) < CURDATE();
    
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `active_threats`
-- (See below for the actual view)
--
CREATE TABLE `active_threats` (
`ip_address` varchar(45)
,`failed_attempts` bigint(21)
,`last_attempt` timestamp
,`block_status` enum('active','expired','manual')
,`block_expires` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `admin_notifications`
--

CREATE TABLE `admin_notifications` (
  `id` int(11) NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `notification_type` enum('damaged','lost') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_notifications`
--

INSERT INTO `admin_notifications` (`id`, `equipment_id`, `user_id`, `notification_type`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 12, 14, 'lost', 'Equipment Lost', 'Equipment \'Television\' (ID: 12) was marked \'Lost\' by admin ID 14.', 0, '2025-09-14 08:14:21'),
(2, 12, 16, 'lost', 'Equipment Lost', 'Equipment \'Television\' (ID: 12) was marked \'Lost\' by admin ID 14.', 0, '2025-09-14 08:14:21'),
(3, 12, 30, 'lost', 'Equipment Lost', 'Equipment \'Television\' (ID: 12) was marked \'Lost\' by admin ID 14.', 0, '2025-09-14 08:14:21'),
(4, 10, 14, 'damaged', 'Equipment Damaged', 'Equipment \'Badminton Net\' (ID: 10) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:14:27'),
(5, 10, 16, 'damaged', 'Equipment Damaged', 'Equipment \'Badminton Net\' (ID: 10) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:14:27'),
(6, 10, 30, 'damaged', 'Equipment Damaged', 'Equipment \'Badminton Net\' (ID: 10) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:14:27'),
(8, 11, 14, 'damaged', 'Equipment Damaged', 'Equipment \'Table\' (ID: 11) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:18:50'),
(9, 11, 16, 'damaged', 'Equipment Damaged', 'Equipment \'Table\' (ID: 11) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:18:50'),
(10, 11, 30, 'damaged', 'Equipment Damaged', 'Equipment \'Table\' (ID: 11) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:18:50'),
(11, 10, 14, 'damaged', 'Equipment Damaged', 'Equipment \'Badminton Net\' (ID: 10) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:19:57'),
(12, 10, 16, 'damaged', 'Equipment Damaged', 'Equipment \'Badminton Net\' (ID: 10) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:19:57'),
(13, 10, 30, 'damaged', 'Equipment Damaged', 'Equipment \'Badminton Net\' (ID: 10) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:19:57'),
(14, 10, 14, 'lost', 'Equipment Lost', 'Equipment \'Badminton Net\' (ID: 10) was marked \'Lost\' by admin ID 16.', 0, '2025-09-14 08:25:50'),
(15, 10, 16, 'lost', 'Equipment Lost', 'Equipment \'Badminton Net\' (ID: 10) was marked \'Lost\' by admin ID 16.', 0, '2025-09-14 08:25:50'),
(16, 10, 30, 'lost', 'Equipment Lost', 'Equipment \'Badminton Net\' (ID: 10) was marked \'Lost\' by admin ID 16.', 0, '2025-09-14 08:25:50'),
(17, 9, 14, 'damaged', 'Equipment Damaged', 'Equipment \'Volleyball Net\' (ID: 9) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(18, 9, 16, 'damaged', 'Equipment Damaged', 'Equipment \'Volleyball Net\' (ID: 9) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(19, 9, 30, 'damaged', 'Equipment Damaged', 'Equipment \'Volleyball Net\' (ID: 9) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(20, 10, 14, 'damaged', 'Equipment Damaged', 'Equipment \'Badminton Net\' (ID: 10) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(21, 10, 16, 'damaged', 'Equipment Damaged', 'Equipment \'Badminton Net\' (ID: 10) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(22, 10, 30, 'damaged', 'Equipment Damaged', 'Equipment \'Badminton Net\' (ID: 10) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(23, 11, 14, 'damaged', 'Equipment Damaged', 'Equipment \'Table\' (ID: 11) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(24, 11, 16, 'damaged', 'Equipment Damaged', 'Equipment \'Table\' (ID: 11) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(25, 11, 30, 'damaged', 'Equipment Damaged', 'Equipment \'Table\' (ID: 11) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(26, 12, 14, 'damaged', 'Equipment Damaged', 'Equipment \'Television\' (ID: 12) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(27, 12, 16, 'damaged', 'Equipment Damaged', 'Equipment \'Television\' (ID: 12) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(28, 12, 30, 'damaged', 'Equipment Damaged', 'Equipment \'Television\' (ID: 12) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(29, 13, 14, 'damaged', 'Equipment Damaged', 'Equipment \'HDMI Cable\' (ID: 13) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(30, 13, 16, 'damaged', 'Equipment Damaged', 'Equipment \'HDMI Cable\' (ID: 13) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(31, 13, 30, 'damaged', 'Equipment Damaged', 'Equipment \'HDMI Cable\' (ID: 13) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(32, 14, 14, 'damaged', 'Equipment Damaged', 'Equipment \'Microphone\' (ID: 14) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(33, 14, 16, 'damaged', 'Equipment Damaged', 'Equipment \'Microphone\' (ID: 14) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(34, 14, 30, 'damaged', 'Equipment Damaged', 'Equipment \'Microphone\' (ID: 14) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(35, 10, 14, '', 'Equipment Available', 'Equipment (ID: 10) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(36, 10, 16, '', 'Equipment Available', 'Equipment (ID: 10) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(37, 10, 30, '', 'Equipment Available', 'Equipment (ID: 10) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(38, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(39, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(40, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(41, 14, 14, '', 'Equipment Available', 'Equipment (ID: 14) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(42, 14, 16, '', 'Equipment Available', 'Equipment (ID: 14) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(43, 14, 30, '', 'Equipment Available', 'Equipment (ID: 14) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(44, 11, 14, '', 'Equipment Available', 'Equipment (ID: 11) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(45, 11, 16, '', 'Equipment Available', 'Equipment (ID: 11) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(46, 11, 30, '', 'Equipment Available', 'Equipment (ID: 11) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(47, 12, 14, '', 'Equipment Available', 'Equipment (ID: 12) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(48, 12, 16, '', 'Equipment Available', 'Equipment (ID: 12) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(49, 12, 30, '', 'Equipment Available', 'Equipment (ID: 12) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(50, 9, 14, '', 'Equipment Available', 'Equipment (ID: 9) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(51, 9, 16, '', 'Equipment Available', 'Equipment (ID: 9) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(52, 9, 30, '', 'Equipment Available', 'Equipment (ID: 9) was reset to \'Available\' by admin ID 14.', 0, '2025-09-15 09:15:05'),
(53, 10, 14, 'lost', 'Equipment Lost', 'Equipment (ID: 10) was marked \'Lost\' by admin ID 14.', 0, '2025-09-15 09:16:12'),
(54, 10, 16, 'lost', 'Equipment Lost', 'Equipment (ID: 10) was marked \'Lost\' by admin ID 14.', 0, '2025-09-15 09:16:12'),
(55, 10, 30, 'lost', 'Equipment Lost', 'Equipment (ID: 10) was marked \'Lost\' by admin ID 14.', 0, '2025-09-15 09:16:12'),
(56, 10, 14, '', 'Equipment Overdue', 'Equipment (ID: 10) was marked \'Overdue\' by admin ID 14.', 0, '2025-09-15 09:16:52'),
(57, 10, 16, '', 'Equipment Overdue', 'Equipment (ID: 10) was marked \'Overdue\' by admin ID 14.', 0, '2025-09-15 09:16:52'),
(58, 10, 30, '', 'Equipment Overdue', 'Equipment (ID: 10) was marked \'Overdue\' by admin ID 14.', 0, '2025-09-15 09:16:52'),
(59, 10, 14, '', 'Equipment Returned', 'Equipment (ID: 10) was marked \'Returned\' by admin ID 14.', 0, '2025-09-15 09:17:16'),
(60, 10, 16, '', 'Equipment Returned', 'Equipment (ID: 10) was marked \'Returned\' by admin ID 14.', 0, '2025-09-15 09:17:16'),
(61, 10, 30, '', 'Equipment Returned', 'Equipment (ID: 10) was marked \'Returned\' by admin ID 14.', 0, '2025-09-15 09:17:16'),
(62, 10, 14, 'lost', 'Equipment Lost', 'Equipment (ID: 10) was marked \'Lost\' by admin ID 14.', 0, '2025-09-15 10:01:57'),
(63, 10, 16, 'lost', 'Equipment Lost', 'Equipment (ID: 10) was marked \'Lost\' by admin ID 14.', 0, '2025-09-15 10:01:57'),
(64, 10, 30, 'lost', 'Equipment Lost', 'Equipment (ID: 10) was marked \'Lost\' by admin ID 14.', 0, '2025-09-15 10:01:57'),
(65, 10, 14, '', 'Equipment Available', 'Equipment (ID: 10) was marked \'Available\' by admin ID 14.', 0, '2025-09-15 10:02:33'),
(66, 10, 16, '', 'Equipment Available', 'Equipment (ID: 10) was marked \'Available\' by admin ID 14.', 0, '2025-09-15 10:02:33'),
(67, 10, 30, '', 'Equipment Available', 'Equipment (ID: 10) was marked \'Available\' by admin ID 14.', 0, '2025-09-15 10:02:33'),
(68, 10, 14, '', 'Equipment Available', 'Equipment (ID: 10) was marked \'Available\' by admin ID 14.', 0, '2025-09-15 10:03:01'),
(69, 10, 16, '', 'Equipment Available', 'Equipment (ID: 10) was marked \'Available\' by admin ID 14.', 0, '2025-09-15 10:03:01'),
(70, 10, 30, '', 'Equipment Available', 'Equipment (ID: 10) was marked \'Available\' by admin ID 14.', 0, '2025-09-15 10:03:01');

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

CREATE TABLE `equipment` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `quantity` int(10) UNSIGNED DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('Damaged','Lost','Overdue','Returned','') NOT NULL,
  `equipment_type` enum('Basic','Advanced','','') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `damaged_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `lost_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `stock` int(10) UNSIGNED DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`id`, `name`, `description`, `quantity`, `image`, `status`, `equipment_type`, `created_at`, `updated_at`, `damaged_count`, `lost_count`, `stock`) VALUES
(9, 'Volleyball Net', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed ut.', 6, 'equip_68b25d6cc83602.46945021.jpg', '', 'Basic', '2025-08-30 02:09:48', '2025-09-16 00:41:36', 0, 0, 6),
(10, 'Badminton Net', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed ut.', 4, 'equip_68b25d88e63415.37197871.jpg', 'Damaged', 'Basic', '2025-08-30 02:10:17', '2025-09-16 00:41:36', 0, 2, 4),
(11, 'Table', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed ut.', 10, 'equip_68b25da41eeaa9.15816985.png', '', 'Basic', '2025-08-30 02:10:44', '2025-09-16 00:41:36', 0, 0, 10),
(12, 'Television', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed ut.', 4, 'equip_68b25f4e56c1c3.99543643.png', '', 'Advanced', '2025-08-30 02:17:50', '2025-09-16 00:41:36', 0, 0, 4),
(13, 'HDMI Cable', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed ut.', 10, 'equip_68b25f74be0be0.28589712.jpg', '', 'Advanced', '2025-08-30 02:18:28', '2025-09-16 00:41:36', 0, 0, 10),
(14, 'Microphone', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed ut.', 8, 'equip_68b25f8fd7dcb5.15453546.jpg', '', 'Advanced', '2025-08-30 02:18:55', '2025-09-16 00:41:36', 0, 0, 8);

-- --------------------------------------------------------

--
-- Table structure for table `equipment_bookings`
--

CREATE TABLE `equipment_bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `booking_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `return_time` varchar(255) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `quantity` int(10) UNSIGNED DEFAULT 1,
  `purpose` varchar(255) NOT NULL,
  `faculty_id` int(11) DEFAULT NULL,
  `faculty_approved` enum('Yes','No','','') NOT NULL,
  `status` enum('Pending','Approved','Rejected','Cancelled') DEFAULT 'Pending',
  `equipment_status` enum('Borrowed','Returned','Lost','Damaged') NOT NULL,
  `note` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `rejection_reason` text DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `return_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `equipment_bookings`
--

INSERT INTO `equipment_bookings` (`id`, `equipment_id`, `user_id`, `booking_date`, `return_time`, `start_time`, `end_time`, `from_date`, `to_date`, `quantity`, `purpose`, `faculty_id`, `faculty_approved`, `status`, `equipment_status`, `note`, `created_at`, `updated_at`, `rejection_reason`, `cancellation_reason`, `return_date`) VALUES
(62, 14, 12, '2025-09-02 04:11:48', '10:00', '00:00:00', '00:00:00', '2025-09-05', '0000-00-00', 1, 'qwertyuiop', 23, 'Yes', 'Approved', 'Borrowed', '', '2025-09-01 07:41:24', '2025-09-02 04:11:48', NULL, NULL, NULL),
(63, 10, 12, '2025-09-15 09:32:34', '18:00', '00:00:00', '00:00:00', '2025-09-05', '0000-00-00', 1, 'qwertyuiop', NULL, 'Yes', 'Approved', 'Returned', '', '2025-09-01 07:45:07', '2025-09-15 09:32:34', NULL, NULL, NULL),
(64, 10, 12, '2025-09-02 04:12:14', '18:00', '00:00:00', '00:00:00', '2025-09-05', '0000-00-00', 1, 'qwertyuiop', NULL, 'Yes', 'Rejected', 'Borrowed', 'mamaw ka tol ah', '2025-09-01 07:53:40', '2025-09-02 04:12:14', NULL, NULL, NULL),
(65, 10, 12, '2025-09-15 09:32:34', '19:00', '00:00:00', '00:00:00', '2025-09-06', '0000-00-00', 1, 'asdfghjkl', NULL, 'Yes', 'Approved', 'Returned', '', '2025-09-01 07:54:26', '2025-09-15 09:32:34', NULL, NULL, NULL),
(66, 13, 23, '2025-09-01 08:17:24', '10:00', '00:00:00', '00:00:00', '2025-09-05', '0000-00-00', 1, 'qwertyuiop', NULL, 'No', 'Approved', 'Borrowed', '', '2025-09-01 08:00:51', '2025-09-01 08:17:24', NULL, NULL, NULL),
(67, 11, 23, '2025-09-01 13:05:39', '18:00', '00:00:00', '00:00:00', '2025-09-05', '0000-00-00', 1, 'qwertyuiop', NULL, 'Yes', 'Cancelled', 'Borrowed', '', '2025-09-01 08:03:47', '2025-09-01 13:05:39', NULL, 'Nvm', NULL),
(68, 13, 34, '2025-09-06 15:13:23', '17:00', '00:00:00', '00:00:00', '2025-09-07', '0000-00-00', 1, 'presentation', 31, 'Yes', 'Approved', 'Borrowed', '', '2025-09-06 15:12:41', '2025-09-06 15:13:23', NULL, NULL, NULL),
(69, 11, 34, '2025-09-10 14:28:21', '', '00:00:00', '00:00:00', '2025-09-15', '2025-09-18', 1, 'fdsfdsfdsf', NULL, 'Yes', 'Approved', 'Borrowed', '', '2025-09-10 14:27:00', '2025-09-10 14:28:21', NULL, NULL, NULL),
(70, 11, 34, '2025-09-10 14:29:37', '16:40', '00:00:00', '00:00:00', '2025-09-11', '0000-00-00', 1, 'fdsafdsfd', NULL, 'Yes', 'Approved', 'Borrowed', '', '2025-09-10 14:29:11', '2025-09-10 14:29:37', NULL, NULL, NULL),
(71, 11, 31, '2025-09-11 04:40:50', '16:04', '00:00:00', '00:00:00', '2025-09-11', '0000-00-00', 1, 'gfdsgfdsg', NULL, 'Yes', 'Rejected', 'Borrowed', 'ayos purpose tol', '2025-09-10 14:34:24', '2025-09-11 04:40:50', NULL, NULL, NULL),
(72, 13, 34, '2025-09-11 05:19:11', '16:18', '00:00:00', '00:00:00', '2025-09-11', '0000-00-00', 1, 'present', 31, 'Yes', 'Approved', 'Borrowed', '', '2025-09-11 05:18:42', '2025-09-11 05:19:11', NULL, NULL, NULL),
(73, 14, 34, '2025-09-11 05:20:38', '15:19', '00:00:00', '00:00:00', '2025-09-12', '0000-00-00', 1, 'present', 31, 'No', 'Rejected', 'Borrowed', '', '2025-09-11 05:20:04', '2025-09-11 05:20:38', 'fdsfdsa', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `equipment_status_logs`
--

CREATE TABLE `equipment_status_logs` (
  `id` int(11) NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `event`
--

CREATE TABLE `event` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `date` date NOT NULL,
  `date_from` date NOT NULL,
  `date_to` date NOT NULL,
  `start_time` varchar(255) NOT NULL,
  `grade_level` enum('K-12','TED','All','') NOT NULL,
  `event_type` enum('Academic','Non-academic','','') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp(),
  `image` text NOT NULL,
  `status` enum('Upcoming','Ongoing','Completed','') NOT NULL,
  `extras` text DEFAULT NULL,
  `end_time` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event`
--

INSERT INTO `event` (`id`, `name`, `description`, `date`, `date_from`, `date_to`, `start_time`, `grade_level`, `event_type`, `created_at`, `updated_at`, `image`, `status`, `extras`, `end_time`) VALUES
(1, 'capstone', 'checking', '0000-00-00', '2025-09-29', '2025-09-30', '07:30', 'TED', 'Academic', '2025-09-17 14:31:30', '2025-08-18 10:58:26', '../uploads/events/1.jpg', 'Upcoming', '{\"card_subtitle\":\"capstone\",\"cta_text\":\"learn more\",\"cta_link\":\"https:\\/\\/dota2lounge.com\\/mybets\\/\",\"location\":\"FEU Roosevelt Marikina\",\"organizer\":\"BSIT 4-1\",\"speakers\":\"james leano\",\"highlights\":\"checking\",\"card_image\":\"..\\/uploads\\/events\\/1_card.jpg\",\"banner_image\":\"..\\/uploads\\/events\\/1_banner.png\"}', '11:30:00'),
(3, 'SINAG TAMARAW', 'game', '0000-00-00', '2025-09-08', '2025-09-12', '08:30', 'All', 'Non-academic', '2025-09-02 03:55:27', '2025-08-18 13:21:25', '3.jpg', 'Upcoming', NULL, NULL),
(6, 'TRIAL', 'try', '0000-00-00', '2025-09-18', '2025-09-22', '07:00', 'All', 'Non-academic', '2025-09-17 13:42:27', '2025-09-02 03:56:24', '../uploads/events/6.jpg', 'Upcoming', '{\"card_subtitle\":\"trial\",\"cta_text\":\"learn more...\",\"cta_link\":\"https:\\/\\/dota2lounge.com\\/mybets\\/\",\"location\":\"FEU Roosevelt Marikina\",\"organizer\":\"ACES\",\"speakers\":\"james Leano\",\"highlights\":\"- test\\r\\n-test\\r\\n-test\",\"card_image\":\"..\\/uploads\\/events\\/6_card.png\",\"banner_image\":\"..\\/uploads\\/events\\/6_banner.png\"}', '17:00:00'),
(7, 'try', 'what is this', '0000-00-00', '2025-09-19', '2025-09-22', '07:00', 'All', 'Non-academic', '2025-09-17 13:47:57', '2025-09-17 13:47:57', '../uploads/events/7.jpg', 'Upcoming', '{\"card_subtitle\":\"trial\",\"cta_text\":\"learn more\",\"cta_link\":\"https:\\/\\/dota2lounge.com\\/mybets\\/\",\"location\":\"FEU Roosevelt Marikina\",\"organizer\":\"ACES\",\"speakers\":\"secret\",\"highlights\":\"-try\",\"card_image\":\"..\\/uploads\\/events\\/7_card.png\",\"banner_image\":\"..\\/uploads\\/events\\/7_banner.png\"}', '17:00:00'),
(8, 'fdsafds', 'dsfadsfds', '0000-00-00', '2025-10-01', '2025-11-03', '09:52', 'All', 'Non-academic', '2025-09-17 13:53:50', '2025-09-17 13:53:49', '../uploads/events/8.jpg', 'Upcoming', '{\"card_subtitle\":\"trial\",\"cta_text\":\"learn more\",\"cta_link\":\"https:\\/\\/dota2lounge.com\\/mybets\\/\",\"location\":\"FEU Roosevelt Marikina\",\"organizer\":\"ACES\",\"speakers\":\"dsfasdf\",\"highlights\":\"dsafdsfds\",\"card_image\":\"..\\/uploads\\/events\\/8_card.jpg\",\"banner_image\":\"..\\/uploads\\/events\\/8_banner.jpg\"}', '11:53:00');

-- --------------------------------------------------------

--
-- Table structure for table `event_equipment`
--

CREATE TABLE `event_equipment` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_equipment`
--

INSERT INTO `event_equipment` (`id`, `event_id`, `equipment_id`, `quantity`, `created_at`) VALUES
(3, 6, 10, 1, '2025-09-17 13:43:19'),
(4, 6, 9, 1, '2025-09-17 13:43:19'),
(5, 1, 13, 1, '2025-09-17 14:31:30');

-- --------------------------------------------------------

--
-- Table structure for table `event_facilities`
--

CREATE TABLE `event_facilities` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_facilities`
--

INSERT INTO `event_facilities` (`id`, `event_id`, `facility_id`, `created_at`) VALUES
(3, 6, 1, '2025-09-17 13:43:19'),
(4, 7, 9, '2025-09-17 13:47:57'),
(5, 8, 5, '2025-09-17 13:53:50'),
(6, 1, 3, '2025-09-17 14:31:30');

-- --------------------------------------------------------

--
-- Table structure for table `facilities`
--

CREATE TABLE `facilities` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT 'default.jpg',
  `floor` varchar(255) NOT NULL,
  `type` enum('Basic','Advanced','','') NOT NULL,
  `created_at` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `facilities`
--

INSERT INTO `facilities` (`id`, `name`, `description`, `capacity`, `image`, `floor`, `type`, `created_at`) VALUES
(1, 'Campus Gymnasium', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 100, '689d3d5f2588d.jpg', 'Field', 'Advanced', ''),
(3, 'Computer Laboratory', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 30, '689d89fce6dd2.jpg', '4th Floor', 'Advanced', ''),
(4, 'Science Laboratory', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Etiam id.', 30, '689ec6a64e5f5.jpg', '4th Floor', 'Advanced', ''),
(5, 'Library', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 50, '1756520455_Libraries_inside.jpg', '1st Floor', 'Advanced', ''),
(9, 'Consultation Room', 'qwertyui', 6, '68a436d5c9ea3.jpg', '4th Floor', 'Advanced', '');

-- --------------------------------------------------------

--
-- Table structure for table `facility_bookings`
--

CREATE TABLE `facility_bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `booked_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `booking_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `end_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('Pending','Approved','Rejected','Cancelled') DEFAULT 'Pending',
  `faculty_id` int(11) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `note` varchar(255) NOT NULL,
  `faculty_approved` enum('Yes','No','','') NOT NULL,
  `rejection_reason` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `cancellation_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `facility_bookings`
--

INSERT INTO `facility_bookings` (`id`, `user_id`, `facility_id`, `booked_date`, `booking_date`, `from_date`, `to_date`, `end_date`, `start_time`, `end_time`, `status`, `faculty_id`, `purpose`, `note`, `faculty_approved`, `rejection_reason`, `created_at`, `cancellation_reason`) VALUES
(1, 23, 5, '2025-08-30 02:48:26', '2025-08-30 02:48:26', '2025-09-03', '2025-09-03', '0000-00-00', '13:00:00', '15:00:00', 'Approved', 0, 'Meeting', '', 'Yes', '', '2025-08-30 02:48:26', NULL),
(2, 23, 1, '2025-09-01 08:32:45', '2025-09-01 08:32:45', '2025-09-05', '2025-09-05', '0000-00-00', '07:00:00', '11:00:00', 'Approved', 0, 'qwertyuiop', '', 'Yes', '', '2025-09-01 08:32:45', NULL),
(3, 23, 9, '2025-09-01 08:36:16', '2025-09-01 08:36:16', '2025-09-03', '2025-09-03', '0000-00-00', '10:00:00', '12:00:00', 'Approved', 0, 'qwertyuiop', '', 'Yes', '', '2025-09-01 08:36:16', NULL),
(4, 12, 1, '2025-09-01 07:30:49', '2025-09-01 07:30:49', '2025-09-04', '2025-09-04', '0000-00-00', '07:00:00', '09:00:00', 'Pending', 24, 'qwertyuiop', '', 'No', '', '2025-09-01 07:30:49', NULL),
(5, 12, 3, '2025-09-01 07:33:22', '2025-09-01 07:33:22', '2025-09-06', '2025-09-06', '0000-00-00', '08:00:00', '11:30:00', 'Pending', 23, 'qwertyuiop', '', 'No', '', '2025-09-01 07:33:22', NULL),
(6, 12, 1, '2025-09-01 07:36:56', '2025-09-01 07:36:56', '2025-09-05', '2025-09-05', '0000-00-00', '13:00:00', '15:00:00', 'Pending', 24, 'qwertyuiop', '', 'No', '', '2025-09-01 07:36:56', NULL),
(7, 12, 3, '2025-09-01 07:50:04', '2025-09-01 07:50:04', '2025-09-05', '2025-09-05', '0000-00-00', '07:00:00', '09:00:00', 'Pending', 23, 'asdfghjkl', '', 'No', '', '2025-09-01 07:50:04', NULL),
(8, 12, 5, '2025-09-01 07:52:11', '2025-09-01 07:52:11', '2025-09-02', '2025-09-02', '0000-00-00', '10:00:00', '11:30:00', 'Pending', 23, 'qwertyuiop', '', 'No', '', '2025-09-01 07:52:11', NULL),
(9, 12, 4, '2025-09-01 07:55:28', '2025-09-01 07:55:28', '2025-09-04', '2025-09-04', '0000-00-00', '13:00:00', '15:00:00', 'Pending', 23, 'qwertyuiop', '', 'No', '', '2025-09-01 07:55:28', NULL),
(10, 23, 9, '2025-09-01 08:27:02', '2025-09-01 08:27:02', '2025-09-02', '2025-09-02', '0000-00-00', '07:00:00', '09:30:00', 'Approved', 0, 'asdfghjkl', '', 'Yes', '', '2025-09-01 08:27:02', NULL),
(11, 23, 5, '2025-09-01 08:31:52', '2025-09-01 08:31:52', '2025-09-05', '2025-09-06', '0000-00-00', '00:00:00', '00:00:00', 'Approved', 0, 'qwertyuiop', '', 'Yes', '', '2025-09-01 08:31:52', NULL),
(12, 23, 5, '2025-09-01 08:22:15', '2025-09-01 08:22:15', '2025-09-05', '2025-09-05', '0000-00-00', '09:00:00', '10:00:00', 'Approved', 0, 'qwertyuiop', '', 'Yes', '', '2025-09-01 08:22:15', NULL),
(13, 34, 3, '2025-09-06 15:04:31', '2025-09-06 15:04:31', '2025-09-07', '2025-09-07', '0000-00-00', '07:00:00', '11:00:00', 'Approved', 31, 'testing', '', 'Yes', '', '2025-09-06 15:04:31', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ip_blocks`
--

CREATE TABLE `ip_blocks` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `reason` varchar(255) NOT NULL DEFAULT 'Suspicious activity',
  `status` enum('active','expired','manual') DEFAULT 'active',
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `attempt_count` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_patterns`
--

CREATE TABLE `login_patterns` (
  `id` int(11) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent_hash` varchar(64) NOT NULL,
  `failed_attempts` int(11) DEFAULT 1,
  `first_attempt` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_attempt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_blocked` tinyint(1) DEFAULT 0,
  `blocked_until` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_logs`
--

CREATE TABLE `maintenance_logs` (
  `id` int(11) NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `old_status` enum('Damaged','Lost','Overdue','Returned','') DEFAULT NULL,
  `new_status` enum('Damaged','Lost','Overdue','Returned','') DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `maintenance_logs`
--

INSERT INTO `maintenance_logs` (`id`, `equipment_id`, `admin_id`, `action`, `old_status`, `new_status`, `notes`, `created_at`) VALUES
(1, 9, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57'),
(2, 10, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57'),
(3, 11, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57'),
(4, 12, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57'),
(5, 13, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57'),
(6, 14, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57'),
(7, 9, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24'),
(8, 10, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24'),
(9, 11, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24'),
(10, 12, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24'),
(11, 13, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24'),
(12, 14, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24'),
(13, 9, 14, 'Bulk Status Update', '', 'Damaged', 'try', '2025-09-14 06:33:34'),
(14, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:36'),
(15, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:38'),
(16, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:38'),
(17, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:38'),
(18, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:40'),
(19, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:40'),
(20, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:40'),
(21, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:40'),
(22, 9, 14, 'Bulk Status Update', 'Damaged', 'Lost', 'try', '2025-09-14 06:35:48'),
(23, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 06:35:49'),
(24, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 06:35:50'),
(25, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 06:35:50'),
(26, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 06:35:50'),
(27, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 06:35:50'),
(28, 12, 14, 'Status Update', '', 'Damaged', 'try', '2025-09-14 06:41:05'),
(29, 9, 14, 'Bulk Status Update', 'Lost', '', 'try', '2025-09-14 06:44:19'),
(30, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:20'),
(31, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:20'),
(32, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:20'),
(33, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:21'),
(34, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:21'),
(35, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:21'),
(36, 10, 14, 'Status Update', '', 'Overdue', '', '2025-09-14 06:46:42'),
(37, 11, 14, 'Status Update', '', 'Lost', '', '2025-09-14 06:52:47'),
(38, 12, 14, 'Status Update', 'Damaged', '', '', '2025-09-14 06:54:29'),
(39, 9, 14, 'Bulk Status Update', '', 'Overdue', '', '2025-09-14 06:55:03'),
(40, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:04'),
(41, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:04'),
(42, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:04'),
(43, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:04'),
(44, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:04'),
(45, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:05'),
(46, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:05'),
(47, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:06'),
(48, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:06'),
(49, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:06'),
(50, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:07'),
(51, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:07'),
(52, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:07'),
(53, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:07'),
(54, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:07'),
(55, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:08'),
(56, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:08'),
(57, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:08'),
(58, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:08'),
(59, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:08'),
(60, 13, 14, 'Status Update', '', 'Damaged', '', '2025-09-14 07:14:55'),
(61, 9, 14, 'Bulk Status Update', 'Overdue', 'Lost', '', '2025-09-14 07:16:03'),
(62, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:05'),
(63, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:06'),
(64, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:06'),
(65, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:06'),
(66, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:07'),
(67, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:07'),
(68, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:08'),
(69, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:08'),
(70, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:08'),
(71, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:08'),
(72, 10, 16, 'Status Update', 'Overdue', 'Damaged', '', '2025-09-14 07:54:58'),
(73, 13, 16, 'Status Update', 'Damaged', 'Lost', '', '2025-09-14 08:02:50'),
(74, 10, 16, 'Status Update', 'Damaged', '', '', '2025-09-14 08:03:07'),
(75, 13, 16, 'Status Update', 'Lost', '', '', '2025-09-14 08:03:12'),
(76, 11, 16, 'Status Update', 'Lost', 'Damaged', '', '2025-09-14 08:03:14'),
(77, 11, 16, 'Status Update', 'Damaged', '', '', '2025-09-14 08:03:23'),
(78, 9, 16, 'Status Update', 'Lost', '', '', '2025-09-14 08:03:25'),
(79, 10, 16, 'Status Update', '', 'Damaged', '', '2025-09-14 08:03:46'),
(80, 12, 16, 'Status Update', '', 'Damaged', '', '2025-09-14 08:03:52'),
(81, 11, 16, 'Status Update', '', 'Returned', '', '2025-09-14 08:03:59'),
(82, 10, 14, 'Status Update', 'Damaged', '', '', '2025-09-14 08:07:50'),
(85, 10, 14, 'Status Update', '', '', '', '2025-09-14 08:14:09'),
(86, 12, 14, 'Status Update', 'Damaged', 'Lost', '', '2025-09-14 08:14:21'),
(87, 10, 14, 'Status Update', '', 'Damaged', '', '2025-09-14 08:14:27'),
(88, 14, 14, 'Status Update', '', '', '', '2025-09-14 08:14:36'),
(89, 10, 14, 'Status Update', 'Damaged', '', '', '2025-09-14 08:14:42'),
(90, 11, 14, 'Status Update', 'Returned', 'Damaged', '', '2025-09-14 08:18:50'),
(91, 10, 14, 'Status Update', '', 'Damaged', '', '2025-09-14 08:19:57'),
(92, 13, 16, 'Status Update', '', '', '', '2025-09-14 08:24:59'),
(93, 12, 16, 'Status Update', 'Lost', '', '', '2025-09-14 08:25:30'),
(94, 11, 16, 'Status Update', 'Damaged', '', '', '2025-09-14 08:25:39'),
(95, 10, 16, 'Status Update', 'Damaged', '', '', '2025-09-14 08:25:42'),
(96, 10, 16, 'Status Update', '', 'Lost', '', '2025-09-14 08:25:50'),
(97, 13, 16, 'Status Update', '', 'Returned', '', '2025-09-14 08:27:35'),
(98, 11, 16, 'Status Update', '', 'Overdue', '', '2025-09-14 08:27:58'),
(99, 9, 16, 'Bulk Status Update', '', 'Damaged', '', '2025-09-14 08:31:35'),
(100, 10, 16, 'Bulk Status Update', 'Lost', 'Damaged', '', '2025-09-14 08:31:35'),
(101, 11, 16, 'Bulk Status Update', 'Overdue', 'Damaged', '', '2025-09-14 08:31:35'),
(102, 12, 16, 'Bulk Status Update', '', 'Damaged', '', '2025-09-14 08:31:35'),
(103, 13, 16, 'Bulk Status Update', 'Returned', 'Damaged', '', '2025-09-14 08:31:35'),
(104, 14, 16, 'Bulk Status Update', '', 'Damaged', '', '2025-09-14 08:31:35'),
(105, 9, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49'),
(106, 10, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49'),
(107, 11, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49'),
(108, 12, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49'),
(109, 13, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49'),
(110, 14, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49'),
(111, 10, 14, 'Bulk Status Update', 'Damaged', '', '', '2025-09-15 09:15:05'),
(112, 13, 14, 'Bulk Status Update', 'Lost', '', '', '2025-09-15 09:15:05'),
(113, 14, 14, 'Bulk Status Update', '', '', '', '2025-09-15 09:15:05'),
(114, 11, 14, 'Bulk Status Update', '', '', '', '2025-09-15 09:15:05'),
(115, 12, 14, 'Bulk Status Update', '', '', '', '2025-09-15 09:15:05'),
(116, 9, 14, 'Bulk Status Update', '', '', '', '2025-09-15 09:15:05'),
(117, 10, 14, 'Status Update', '', 'Lost', '', '2025-09-15 09:16:12'),
(118, 10, 14, 'Status Update', 'Lost', 'Overdue', '', '2025-09-15 09:16:52'),
(119, 10, 14, 'Status Update', 'Overdue', 'Returned', '', '2025-09-15 09:17:16'),
(120, 10, 14, 'Status Update', 'Returned', 'Lost', '', '2025-09-15 10:01:57'),
(121, 10, 14, 'Status Update', 'Damaged', '', '', '2025-09-15 10:02:33'),
(122, 10, 14, 'Status Update', '', '', '', '2025-09-15 10:03:01');

-- --------------------------------------------------------

--
-- Table structure for table `otps`
--

CREATE TABLE `otps` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `otp` varchar(255) NOT NULL COMMENT 'Hashed OTP',
  `otp_hash` varchar(255) DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `used` tinyint(1) DEFAULT 0,
  `attempts` int(11) DEFAULT 0,
  `max_attempts` int(11) DEFAULT 3,
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `otp_rate_limits`
--

CREATE TABLE `otp_rate_limits` (
  `id` int(11) NOT NULL,
  `identifier` varchar(255) NOT NULL COMMENT 'Email or IP address',
  `attempt_count` int(11) DEFAULT 1,
  `first_attempt_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_attempt_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `otp_rate_limits`
--

INSERT INTO `otp_rate_limits` (`id`, `identifier`, `attempt_count`, `first_attempt_at`, `last_attempt_at`) VALUES
(44, 'feur.admn3@gmail.com', 1, '2025-09-17 23:52:54', '2025-09-17 23:52:54'),
(45, 'realcostacashout@gmail.com', 1, '2025-09-17 23:58:18', '2025-09-17 23:58:18'),
(46, 'efmstest.faculty@gmail.com', 1, '2025-09-17 23:59:41', '2025-09-17 23:59:41');

-- --------------------------------------------------------

--
-- Table structure for table `password_history`
--

CREATE TABLE `password_history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `security_config`
--

CREATE TABLE `security_config` (
  `id` int(11) NOT NULL,
  `config_key` varchar(100) NOT NULL,
  `config_value` text NOT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `security_config`
--

INSERT INTO `security_config` (`id`, `config_key`, `config_value`, `description`, `updated_at`) VALUES
(1, 'max_login_attempts', '5', 'Maximum login attempts before account lock', '2025-09-03 07:05:30'),
(2, 'login_rate_limit', '10', 'Maximum login attempts per IP per 5 minutes', '2025-09-03 07:05:30'),
(3, 'ip_block_duration', '1800', 'IP block duration in seconds (30 minutes)', '2025-09-03 07:05:30'),
(4, 'ip_block_threshold', '15', 'Failed attempts before IP block', '2025-09-03 07:05:30'),
(5, 'otp_expiry_time', '300', 'OTP expiry time in seconds (5 minutes)', '2025-09-03 07:05:30'),
(6, 'session_timeout', '86400', 'Session timeout in seconds (24 hours)', '2025-09-03 07:05:30'),
(7, 'password_min_length', '8', 'Minimum password length', '2025-09-03 07:05:30'),
(8, 'require_2fa', '1', 'Require 2FA for all users (1=yes, 0=no)', '2025-09-03 07:05:30'),
(9, 'captcha_threshold', '2', 'Show CAPTCHA after this many failed attempts', '2025-09-03 07:05:30'),
(10, 'daily_login_limit', '10', 'Maximum login attempts per user per day', '2025-09-03 07:05:30'),
(11, 'enable_ip_blocking', '1', 'Enable automatic IP blocking', '2025-09-03 07:07:50'),
(12, 'security_logging', '1', 'Enable detailed security logging', '2025-09-03 07:07:50');

-- --------------------------------------------------------

--
-- Stand-in structure for view `security_dashboard`
-- (See below for the actual view)
--
CREATE TABLE `security_dashboard` (
`log_date` date
,`action` varchar(50)
,`event_count` bigint(21)
,`unique_ips` bigint(21)
,`unique_users` bigint(21)
,`critical_events` decimal(22,0)
,`warning_events` decimal(22,0)
);

-- --------------------------------------------------------

--
-- Table structure for table `security_logs`
--

CREATE TABLE `security_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT 0,
  `ip_address` varchar(45) NOT NULL,
  `action` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `referer` varchar(500) DEFAULT NULL,
  `severity` enum('info','warning','critical') DEFAULT 'info',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `security_logs`
--

INSERT INTO `security_logs` (`id`, `user_id`, `ip_address`, `action`, `details`, `user_agent`, `referer`, `severity`, `created_at`) VALUES
(1, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:21:28'),
(2, 14, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:21:31'),
(3, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:23:13'),
(4, 14, '::1', 'login_failed', 'Incorrect password', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:23:13'),
(5, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:23:32'),
(6, 14, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:23:35'),
(7, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:34:47'),
(8, 14, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:34:51'),
(9, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:53:10'),
(10, 14, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:53:12'),
(11, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:58:25'),
(12, 14, '::1', 'password_verified', 'Password verified, OTP sent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:58:30'),
(13, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:58:59'),
(14, 14, '::1', 'password_verified', 'Password verified, OTP sent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-03 07:59:03'),
(15, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 06:30:43'),
(16, 14, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 06:30:44'),
(17, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 06:35:41'),
(18, 14, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 06:35:42'),
(19, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 06:40:33'),
(20, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 06:40:37'),
(21, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php?signup=success', 'info', '2025-09-06 06:49:09'),
(22, 27, '::1', 'login_success', 'Login successful without OTP - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php?signup=success', 'info', '2025-09-06 06:49:09'),
(23, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php?signup=success', 'info', '2025-09-06 07:14:25'),
(24, 14, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php?signup=success', 'info', '2025-09-06 07:14:26'),
(25, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:14:45'),
(26, 0, '::1', 'login_failed', 'Username not found: feur.admn3@gmail.com [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:14:45'),
(27, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:15:19'),
(28, 0, '::1', 'login_failed', 'Username not found: feur.admn3@gmail.com [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:15:19'),
(29, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php?signup=success', 'info', '2025-09-06 07:16:33'),
(30, 0, '::1', 'failed_attempts_cleared', 'Cleared 2 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php?signup=success', 'info', '2025-09-06 07:16:33'),
(31, 30, '::1', 'login_success', 'Login successful without OTP - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php?signup=success', 'info', '2025-09-06 07:16:33'),
(32, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:36:43'),
(33, 31, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:36:44'),
(34, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:37:35'),
(35, 32, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:37:36'),
(36, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:39:01'),
(37, 30, '::1', 'login_success', 'Login successful without OTP - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:39:01'),
(38, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:48:13'),
(39, 32, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:48:14'),
(40, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:49:45'),
(41, 31, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:49:46'),
(42, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:55:13'),
(43, 31, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 07:55:14'),
(44, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-06 08:53:58'),
(45, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-06 08:54:02'),
(46, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-06 08:59:38'),
(47, 38, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-06 08:59:42'),
(48, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 15:02:38'),
(49, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 15:02:42'),
(50, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 16:06:50'),
(51, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 16:06:53'),
(52, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 16:07:31'),
(53, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 16:07:35'),
(54, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 16:08:37'),
(55, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-06 16:08:40'),
(56, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 16:09:11'),
(57, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-06 16:09:14'),
(58, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-07 04:10:19'),
(59, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-07 04:10:23'),
(60, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-08 10:27:37'),
(61, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-08 10:27:42'),
(62, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-08 11:10:41'),
(63, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-08 11:10:46'),
(64, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-08 11:39:47'),
(65, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-08 11:39:52'),
(66, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-10 14:10:30'),
(67, 14, '::1', 'login_failed', 'Incorrect password (attempt 1) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-10 14:10:30'),
(68, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-10 14:10:38'),
(69, 0, '::1', 'failed_attempts_cleared', 'Cleared 1 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-10 14:10:38'),
(70, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-10 14:10:42'),
(71, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-10 14:15:34'),
(72, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-10 14:15:37'),
(73, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-10 14:33:45'),
(74, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-10 14:33:48'),
(75, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:38:25'),
(76, 14, '::1', 'login_failed', 'Incorrect password (attempt 1) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:38:25'),
(77, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:38:30'),
(78, 14, '::1', 'login_failed', 'Incorrect password (attempt 2) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:38:30'),
(79, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:38:33'),
(80, 14, '::1', 'login_failed', 'Incorrect password (attempt 3) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:38:34'),
(81, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:38:49'),
(82, 0, '::1', 'captcha_failed', 'CAPTCHA verification failed [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:38:49'),
(83, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:39:17'),
(84, 0, '::1', 'captcha_failed', 'CAPTCHA verification failed [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:39:17'),
(85, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:39:31'),
(86, 0, '::1', 'failed_attempts_cleared', 'Cleared 5 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:39:31'),
(87, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:39:36'),
(88, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:49:52'),
(89, 14, '::1', 'login_failed', 'Incorrect password (attempt 1) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:49:53'),
(90, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:49:56'),
(91, 14, '::1', 'login_failed', 'Incorrect password (attempt 2) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:49:56'),
(92, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:49:59'),
(93, 14, '::1', 'login_failed', 'Incorrect password (attempt 3) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:49:59'),
(94, 0, '::1', 'failed_attempts_cleared', 'Cleared 3 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:50:27'),
(95, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:51:34'),
(96, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 04:51:39'),
(97, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 05:17:14'),
(98, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 05:17:19'),
(99, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-11 05:17:57'),
(100, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/emfs/login.php', 'info', '2025-09-11 05:18:01'),
(101, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 07:09:32'),
(102, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 07:09:37'),
(103, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 16:52:55'),
(104, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-11 16:53:04'),
(105, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-12 05:36:50'),
(106, 0, '::1', 'login_failed', 'Username not found: dsdsfs [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-12 05:36:50'),
(107, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-12 05:39:04'),
(108, 0, '::1', 'invalid_input', 'Username or password validation failed [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-12 05:39:04'),
(109, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-12 06:23:51'),
(110, 0, '::1', 'failed_attempts_cleared', 'Cleared 2 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-12 06:23:52'),
(111, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-12 06:23:58'),
(112, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-12 06:28:54'),
(113, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-12 06:29:01'),
(114, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-12 06:34:40'),
(115, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/emfs/login.php', 'info', '2025-09-12 06:34:44'),
(116, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 07:17:05'),
(117, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 07:17:09'),
(118, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 07:18:38'),
(119, 16, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 07:18:42'),
(120, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 08:04:13'),
(121, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 08:04:17'),
(122, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 08:22:45'),
(123, 16, '::1', 'login_failed', 'Incorrect password (attempt 1) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 08:22:46'),
(124, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 08:23:05'),
(125, 0, '::1', 'failed_attempts_cleared', 'Cleared 1 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 08:23:06'),
(126, 16, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-14 08:23:09'),
(127, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-15 23:58:54'),
(128, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-15 23:58:59'),
(129, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 13:17:50'),
(130, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 13:17:55'),
(131, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 13:50:42'),
(132, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 13:50:51'),
(133, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 15:52:54'),
(134, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 15:52:58'),
(135, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 15:58:18'),
(136, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 15:58:22'),
(137, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 15:59:41'),
(138, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 15:59:46');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `fname` varchar(255) NOT NULL,
  `mname` varchar(255) NOT NULL,
  `lname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `department` varchar(255) NOT NULL,
  `grade_level` enum('K-12','TED','All','') DEFAULT NULL,
  `role` enum('admin','student','faculty') NOT NULL,
  `failed_attempts` int(25) NOT NULL,
  `account_status` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_activity` datetime DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `last_failed_login` timestamp NULL DEFAULT NULL,
  `login_attempts_today` int(11) DEFAULT 0,
  `password_changed_at` timestamp NULL DEFAULT NULL,
  `account_locked_at` timestamp NULL DEFAULT NULL,
  `account_locked_reason` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `fullname`, `fname`, `mname`, `lname`, `email`, `department`, `grade_level`, `role`, `failed_attempts`, `account_status`, `created_at`, `last_activity`, `last_login`, `last_login_ip`, `last_failed_login`, `login_attempts_today`, `password_changed_at`, `account_locked_at`, `account_locked_reason`) VALUES
(14, 'A2023029003@feuroosevelt.edu.ph', '$2y$10$UjrTgQV5OfOB292asT.lN.ml/.3tgxuxNEfaWq7Z5i6l9Q5ahP.WW', 'James Leano', 'James', '', 'Leano', 'feur.admn3@gmail.com', '', NULL, 'admin', 0, 'active', '2025-08-19 00:28:38', '2025-09-17 23:53:25', NULL, NULL, '2025-09-11 04:49:59', 8, NULL, NULL, NULL),
(16, 'A2023029009@feuroosevelt.edu.ph', '$2y$10$rjxX9.MSpt1bVr0ww/6y1um3aIA/c2tW.jH3SQyY0343/O/xHnlUK', 'Carl Catucod', 'Carl', '', 'Catucod', 'feuroosevelt.efms@gmail.com', '', NULL, 'admin', 0, 'active', '2025-08-19 03:48:42', '2025-09-14 16:23:21', NULL, NULL, '2025-09-14 08:22:46', 1, NULL, NULL, NULL),
(30, 'ansonjunio22@gmail.com', '$2y$10$RQn1LjypS2xsqc/aCmET2e/H/BDtgePiGk5.bco8.brI.c2HCnzfi', '', 'anson', '', 'junio', '', '', NULL, 'admin', 0, '', '2025-09-06 07:16:26', NULL, '2025-09-06 07:39:01', '::1', NULL, 2, NULL, NULL, NULL),
(31, 'F2023029805@feuroosevelt.edu.ph', '$2y$10$tJYXqtvs.ZhhSjQvb.jm0.LENbOAuf2FtznOMwc6MIkQaDliRWuE2', '', 'faculty 1', '', 'faculty1', 'efmstest.faculty@gmail.com', '', NULL, 'faculty', 0, '', '2025-09-06 07:17:37', '2025-09-18 00:00:03', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(32, 'F2023029810@feuroosevelt.edu.ph', '$2y$10$g.mY2WcymqdLzZaaMtwaVeKGFVXOxvwqp7LtVMFT6awyErcddXEse', '', 'faculty2', '', 'faculty2', 'efmstest.faculty@gmail.com', '', NULL, 'faculty', 0, '', '2025-09-06 07:18:06', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(33, 'F2023029815@feuroosevelt.edu.ph', '$2y$10$Ch3j2Ob3SD4bczLvWiQ7yeltVJfDdjuX7j2dGNoHgQO0tnwStz8IG', '', 'faculty3', '', 'faculty3', 'efmstest.faculty@gmail.com', '', NULL, 'faculty', 0, '', '2025-09-06 07:18:26', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(34, 'R2023029805@feuroosevelt.edu.ph', '$2y$10$p6fwm99DbSHut6lFo9paBuawl8ATQyUjyllkTn/JOWpD6f92LqurG', '', 'student1', '', 'student1', 'realcostacashout@gmail.com', '', 'TED', 'student', 0, 'active', '2025-09-06 07:18:56', '2025-09-17 23:58:40', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(35, 'R2023029810@feuroosevelt.edu.ph', '$2y$10$KJwCTk9H2wprcNLYCGeLBeQ..E/qqjsAh0qu8u6pMcMc3g/PveoEe', '', 'student2', '', 'student2', 'realcostacashout@gmail.com', '', 'TED', 'student', 0, 'active', '2025-09-06 07:19:39', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(36, 'R2023029815@feuroosevelt.edu.ph', '$2y$10$McXshaq.6OAIuoMHe/6VPu2qNsRTJ7Dp4mawotuFssAVh6o8oyBIC', '', 'student3', '', 'student3', 'realcostacashout@gmail.com', '', 'TED', 'student', 0, 'active', '2025-09-06 07:20:01', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(37, 'R2023029820@feuroosevelt.edu.ph', '$2y$10$YIXddZkmuRrScJGCDsydsutyjM20hvxMvtNatWXTjLcvVBuJBa15S', '', 'student4', '', 'student4', 'realcostacashout@gmail.com', '', 'K-12', 'student', 0, 'active', '2025-09-06 07:20:23', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(38, 'R2023029825@feuroosevelt.edu.ph', '$2y$10$Z9IDXJQWlwRMvI/DIPz9d.APfqbjPN749KVKP20ndha6CokeAJ.SC', '', 'student5', '', 'student5', 'realcostacashout@gmail.com', '', 'K-12', 'student', 0, 'active', '2025-09-06 08:55:40', '2025-09-06 16:59:55', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(39, 'F2023029820@feuroosevelt.edu.ph', '$2y$10$KLlXYiJSXF0yOr6rHUwQWO7bfrr9c9O/WdQ6qU7br50fV9/moKWKi', '', 'faculty4', '', 'faculty4', 'efmstest.faculty@gmail.com', '', NULL, 'faculty', 0, '', '2025-09-06 08:57:02', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(40, 'F2023029825@feuroosevelt.edu.ph', '$2y$10$qcYF.GtXJddJI/52qKzYMOB88inUkeXVsOvRRoSNKFjqh0FgPoZTW', '', 'faculty5', '', 'faculty5', 'efmstest.faculty@gmail.com', '', NULL, 'faculty', 0, '', '2025-09-06 08:57:31', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_logs`
--

CREATE TABLE `user_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `role` enum('admin','student','faculty') NOT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `referer` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_logs`
--

INSERT INTO `user_logs` (`id`, `user_id`, `username`, `role`, `action`, `details`, `ip_address`, `user_agent`, `referer`, `created_at`) VALUES
(2, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added facility: Consultation Room', NULL, NULL, NULL, NULL, '2025-08-19 11:28:05'),
(3, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited facility: Computer Laboratory', NULL, NULL, NULL, NULL, '2025-08-19 11:33:56'),
(4, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted facility: Consultation Room', NULL, NULL, NULL, NULL, '2025-08-19 11:34:44'),
(5, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added equipment: Projector Sreen', NULL, NULL, NULL, NULL, '2025-08-19 11:36:29'),
(6, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Microphone', NULL, NULL, NULL, NULL, '2025-08-19 11:38:46'),
(7, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted equipment: Speaker', NULL, NULL, NULL, NULL, '2025-08-19 11:39:33'),
(8, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: Intramurals', NULL, NULL, NULL, NULL, '2025-08-19 11:46:23'),
(9, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited event: trial', NULL, NULL, NULL, NULL, '2025-08-19 11:49:36'),
(10, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Deleted event: trial', NULL, NULL, NULL, NULL, '2025-08-19 11:52:13'),
(12, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited facility: Campus Gymnasium', NULL, NULL, NULL, NULL, '2025-08-19 11:57:42'),
(14, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Added new user: mine101', NULL, NULL, NULL, NULL, '2025-08-19 12:01:15'),
(15, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Added new user: Uzman  Damir (collie_41)', NULL, NULL, NULL, NULL, '2025-08-19 12:02:40'),
(16, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Added new user: John  Doe (doe1101)', NULL, NULL, NULL, NULL, '2025-08-19 12:08:03'),
(17, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Deleted user: John  Doe (doe1101)', NULL, NULL, NULL, NULL, '2025-08-19 12:08:14'),
(18, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Updated user: John  Santos (R2023029811@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-08-19 12:09:05'),
(19, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited event: Intramurals', NULL, NULL, NULL, NULL, '2025-08-19 13:34:37'),
(21, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, NULL, NULL, '2025-08-19 16:04:41'),
(25, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, NULL, NULL, '2025-08-19 16:09:36'),
(27, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, NULL, NULL, '2025-08-19 16:11:28'),
(28, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Added facility: Consultation Room (Type: Advanced)', NULL, NULL, NULL, NULL, '2025-08-19 16:33:25'),
(29, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited facility: Campus Gymnasium', NULL, NULL, NULL, NULL, '2025-08-19 16:37:13'),
(30, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited facility: Campus Gymnasium', NULL, NULL, NULL, NULL, '2025-08-19 16:38:21'),
(31, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited facility: Campus Gymnasium', NULL, NULL, NULL, NULL, '2025-08-19 16:39:33'),
(32, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited facility: Campus Gymnasium', NULL, NULL, NULL, NULL, '2025-08-19 16:41:21'),
(33, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited facility: Computer Laboratory', NULL, NULL, NULL, NULL, '2025-08-19 16:41:25'),
(34, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited facility: Theater', NULL, NULL, NULL, NULL, '2025-08-19 16:45:59'),
(35, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited facility: Science Laboratory', NULL, NULL, NULL, NULL, '2025-08-19 16:46:06'),
(37, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, NULL, NULL, '2025-08-21 17:34:29'),
(38, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, NULL, NULL, '2025-08-21 17:40:39'),
(39, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Maria  Bautista (F2023029010@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-08-21 18:01:33'),
(40, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Juana  Reyes (F2023029011@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-08-21 18:03:11'),
(41, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Luis  Bautista (F2023029012@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-08-21 18:04:16'),
(170, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, NULL, NULL, '2025-09-02 09:59:08'),
(171, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: SINAG TAMARAW', NULL, NULL, NULL, NULL, '2025-09-02 09:59:38'),
(172, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful, OTP sent', NULL, NULL, NULL, NULL, '2025-09-02 10:14:19'),
(173, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful, OTP sent', NULL, NULL, NULL, NULL, '2025-09-02 10:14:23'),
(174, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-02 10:14:47'),
(175, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful, OTP sent', NULL, NULL, NULL, NULL, '2025-09-02 10:15:12'),
(176, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful, OTP sent', NULL, NULL, NULL, NULL, '2025-09-02 10:18:12'),
(177, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-09-02 10:18:16'),
(178, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-02 10:18:22'),
(179, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login attempt failed: incorrect password (attempt 1)', NULL, NULL, NULL, NULL, '2025-09-02 10:43:22'),
(180, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful, OTP sent', NULL, NULL, NULL, NULL, '2025-09-02 10:43:37'),
(181, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-02 10:43:47'),
(182, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful, OTP sent', NULL, NULL, NULL, NULL, '2025-09-02 10:44:23'),
(183, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-02 10:44:32'),
(184, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful, OTP sent', NULL, NULL, NULL, NULL, '2025-09-02 10:59:24'),
(185, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-02 10:59:33'),
(186, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: SINAG TAMARAW', NULL, NULL, NULL, NULL, '2025-09-02 11:00:13'),
(187, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful, OTP sent', NULL, NULL, NULL, NULL, '2025-09-02 11:02:15'),
(188, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-02 11:02:20'),
(189, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful, OTP sent', NULL, NULL, NULL, NULL, '2025-09-02 12:04:14'),
(190, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-02 12:04:42'),
(191, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 62', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, '2025-09-02 12:11:48'),
(192, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Rejected equipment booking ID 64 (Reason: mamaw ka tol ah)', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, '2025-09-02 12:12:14'),
(193, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-03 16:00:26'),
(194, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-06 14:40:49'),
(204, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-06 16:54:25'),
(205, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: student5  student5 (R2023029825@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-06 16:55:40'),
(206, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: faculty4  faculty4 (F2023029820@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-06 16:57:02'),
(207, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: faculty5  faculty5 (F2023029825@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-06 16:57:31'),
(208, 38, 'R2023029825@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-06 16:59:55'),
(209, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-06 23:02:54'),
(210, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved facility booking ID 13', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, '2025-09-06 23:04:31'),
(211, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 68', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, '2025-09-06 23:13:23'),
(212, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-09-07 00:07:50'),
(213, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-07 00:08:08'),
(214, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-07 00:08:49'),
(215, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-07 00:09:30'),
(216, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-07 12:10:39'),
(217, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-08 18:27:54'),
(218, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-08 19:11:03'),
(219, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-08 19:40:05'),
(220, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-09-10 22:10:52'),
(221, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-10 22:11:02'),
(222, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-10 22:15:53'),
(223, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 69', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, '2025-09-10 22:28:21'),
(224, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 70', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36', NULL, '2025-09-10 22:29:37'),
(225, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-10 22:34:05'),
(226, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-11 12:40:31'),
(227, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Rejected equipment booking ID 71 (Reason: ayos purpose tol)', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', NULL, '2025-09-11 12:40:50'),
(228, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-11 12:51:46'),
(229, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-11 13:17:33'),
(230, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-11 13:18:17'),
(231, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 72', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', NULL, '2025-09-11 13:19:11'),
(232, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-12 00:53:15'),
(233, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-12 14:26:01'),
(234, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP resent to email', NULL, NULL, NULL, NULL, '2025-09-12 14:29:46'),
(235, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-12 14:30:22'),
(236, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-14 15:17:20'),
(237, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-14 15:19:06'),
(238, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-14 16:04:31'),
(239, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-14 16:23:21'),
(240, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-16 07:59:15'),
(241, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-17 21:18:26'),
(242, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-17 21:51:38'),
(243, 34, 'R2023029805@feuroosevelt.edu.ph', 'admin', 'Edited event: capstone', NULL, NULL, NULL, NULL, '2025-09-17 22:31:30'),
(244, 34, 'R2023029805@feuroosevelt.edu.ph', 'admin', 'Updated user: student1  student1 (R2023029805@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-17 22:46:30'),
(245, 34, 'R2023029805@feuroosevelt.edu.ph', 'admin', 'Updated user: student2  student2 (R2023029810@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-17 22:46:43'),
(246, 34, 'R2023029805@feuroosevelt.edu.ph', 'admin', 'Updated user: student3  student3 (R2023029815@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-17 22:47:01'),
(247, 34, 'R2023029805@feuroosevelt.edu.ph', 'admin', 'Updated user: student4  student4 (R2023029820@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-17 22:47:14'),
(248, 34, 'R2023029805@feuroosevelt.edu.ph', 'admin', 'Updated user: student5  student5 (R2023029825@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-17 22:47:21'),
(249, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-17 23:53:25'),
(250, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-17 23:58:40'),
(251, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-18 00:00:03');

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(128) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `login_time` datetime DEFAULT NULL,
  `last_activity` datetime DEFAULT NULL,
  `logout_time` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `expires_at` timestamp NOT NULL DEFAULT (current_timestamp() + interval 1 day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `walkin_bookings`
--

CREATE TABLE `walkin_bookings` (
  `id` int(11) NOT NULL,
  `role` enum('faculty','student') NOT NULL,
  `fname` varchar(50) NOT NULL,
  `mname` varchar(50) DEFAULT NULL,
  `lname` varchar(50) NOT NULL,
  `department` varchar(100) NOT NULL,
  `booking_type` enum('equipment','facility') NOT NULL,
  `item_id` int(11) NOT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `from_date` date DEFAULT NULL,
  `to_date` date DEFAULT NULL,
  `return_time` time DEFAULT NULL,
  `status` enum('Walk-in') DEFAULT 'Walk-in',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `walkin_bookings`
--

INSERT INTO `walkin_bookings` (`id`, `role`, `fname`, `mname`, `lname`, `department`, `booking_type`, `item_id`, `purpose`, `start_time`, `end_time`, `from_date`, `to_date`, `return_time`, `status`, `created_at`) VALUES
(1, 'student', 'Juan', 'W.', 'Dela Cruz', 'CRIM', 'facility', 1, 'waaaaaaa', '13:00:00', '15:00:00', '0000-00-00', '0000-00-00', NULL, 'Walk-in', '2025-08-29 09:00:01'),
(2, 'student', 'Maxima', 'P.', 'Santos', 'IT', 'equipment', 7, 'aaaaaaaa', NULL, NULL, '2025-09-01', '2025-09-03', NULL, 'Walk-in', '2025-08-29 10:50:59'),
(3, 'student', 'Maxima', 'W.', 'Santos', 'IT', 'facility', 1, 'aaaaaaaaaaa', '07:00:00', '09:00:00', NULL, NULL, NULL, 'Walk-in', '2025-08-29 10:53:04');

-- --------------------------------------------------------

--
-- Structure for view `active_threats`
--
DROP TABLE IF EXISTS `active_threats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `active_threats`  AS SELECT `sl`.`ip_address` AS `ip_address`, count(0) AS `failed_attempts`, max(`sl`.`created_at`) AS `last_attempt`, `ib`.`status` AS `block_status`, `ib`.`expires_at` AS `block_expires` FROM (`security_logs` `sl` left join `ip_blocks` `ib` on(`sl`.`ip_address` = `ib`.`ip_address` and `ib`.`status` = 'active')) WHERE `sl`.`action` in ('login_failed','captcha_failed','bot_detected','csrf_violation') AND `sl`.`created_at` >= current_timestamp() - interval 1 hour GROUP BY `sl`.`ip_address` HAVING `failed_attempts` >= 3 ORDER BY count(0) DESC, max(`sl`.`created_at`) DESC ;

-- --------------------------------------------------------

--
-- Structure for view `security_dashboard`
--
DROP TABLE IF EXISTS `security_dashboard`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `security_dashboard`  AS SELECT cast(`security_logs`.`created_at` as date) AS `log_date`, `security_logs`.`action` AS `action`, count(0) AS `event_count`, count(distinct `security_logs`.`ip_address`) AS `unique_ips`, count(distinct `security_logs`.`user_id`) AS `unique_users`, sum(case when `security_logs`.`severity` = 'critical' then 1 else 0 end) AS `critical_events`, sum(case when `security_logs`.`severity` = 'warning' then 1 else 0 end) AS `warning_events` FROM `security_logs` WHERE `security_logs`.`created_at` >= current_timestamp() - interval 7 day GROUP BY cast(`security_logs`.`created_at` as date), `security_logs`.`action` ORDER BY cast(`security_logs`.`created_at` as date) DESC, count(0) DESC ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `equipment_id` (`equipment_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_is_read` (`is_read`);

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_equipment_damaged` (`damaged_count`),
  ADD KEY `idx_equipment_lost` (`lost_count`);

--
-- Indexes for table `equipment_bookings`
--
ALTER TABLE `equipment_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_equipment_bookings_booking_date` (`booking_date`),
  ADD KEY `idx_equipment_bookings_return_date` (`return_date`),
  ADD KEY `idx_equipment_bookings_status` (`status`);

--
-- Indexes for table `equipment_status_logs`
--
ALTER TABLE `equipment_status_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_equipment_id` (`equipment_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `event`
--
ALTER TABLE `event`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_event_date_from` (`date_from`),
  ADD KEY `idx_event_date_to` (`date_to`),
  ADD KEY `idx_event_start_time` (`start_time`),
  ADD KEY `idx_event_end_time` (`end_time`);

--
-- Indexes for table `event_equipment`
--
ALTER TABLE `event_equipment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `equipment_id` (`equipment_id`),
  ADD KEY `idx_event_equipment_event_id` (`event_id`),
  ADD KEY `idx_event_equipment_equipment_id` (`equipment_id`);

--
-- Indexes for table `event_facilities`
--
ALTER TABLE `event_facilities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `facility_id` (`facility_id`),
  ADD KEY `idx_event_facilities_event_id` (`event_id`),
  ADD KEY `idx_event_facilities_facility_id` (`facility_id`);

--
-- Indexes for table `facilities`
--
ALTER TABLE `facilities`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `facility_bookings`
--
ALTER TABLE `facility_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `facility_id` (`facility_id`);

--
-- Indexes for table `ip_blocks`
--
ALTER TABLE `ip_blocks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_ip_active` (`ip_address`,`status`),
  ADD KEY `idx_expires_at` (`expires_at`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_ip_status` (`ip_address`,`status`);

--
-- Indexes for table `login_patterns`
--
ALTER TABLE `login_patterns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_ip_agent` (`ip_address`,`user_agent_hash`),
  ADD KEY `idx_is_blocked` (`is_blocked`),
  ADD KEY `idx_blocked_until` (`blocked_until`);

--
-- Indexes for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_equipment_id` (`equipment_id`),
  ADD KEY `idx_admin_id` (`admin_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `otps`
--
ALTER TABLE `otps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_expires_at` (`expires_at`),
  ADD KEY `idx_is_used` (`used`),
  ADD KEY `idx_composite_otp` (`email`,`used`,`expires_at`);

--
-- Indexes for table `otp_rate_limits`
--
ALTER TABLE `otp_rate_limits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_identifier` (`identifier`),
  ADD KEY `idx_last_attempt` (`last_attempt_at`);

--
-- Indexes for table `password_history`
--
ALTER TABLE `password_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `security_config`
--
ALTER TABLE `security_config`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_config_key` (`config_key`);

--
-- Indexes for table `security_logs`
--
ALTER TABLE `security_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ip_address` (`ip_address`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_severity` (`severity`),
  ADD KEY `idx_composite_search` (`ip_address`,`action`,`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_last_login` (`last_login`),
  ADD KEY `idx_account_status` (`account_status`),
  ADD KEY `idx_username_status` (`username`,`account_status`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_failed_attempts` (`failed_attempts`),
  ADD KEY `idx_users_grade_level` (`grade_level`);

--
-- Indexes for table `user_logs`
--
ALTER TABLE `user_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_ip_address` (`ip_address`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_session_id` (`session_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_expires_at` (`expires_at`);

--
-- Indexes for table `walkin_bookings`
--
ALTER TABLE `walkin_bookings`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `equipment_bookings`
--
ALTER TABLE `equipment_bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `equipment_status_logs`
--
ALTER TABLE `equipment_status_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `event`
--
ALTER TABLE `event`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `event_equipment`
--
ALTER TABLE `event_equipment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `event_facilities`
--
ALTER TABLE `event_facilities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `facilities`
--
ALTER TABLE `facilities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `facility_bookings`
--
ALTER TABLE `facility_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `ip_blocks`
--
ALTER TABLE `ip_blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_patterns`
--
ALTER TABLE `login_patterns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=123;

--
-- AUTO_INCREMENT for table `otps`
--
ALTER TABLE `otps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `otp_rate_limits`
--
ALTER TABLE `otp_rate_limits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `password_history`
--
ALTER TABLE `password_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `security_config`
--
ALTER TABLE `security_config`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `security_logs`
--
ALTER TABLE `security_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=139;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `user_logs`
--
ALTER TABLE `user_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=252;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `walkin_bookings`
--
ALTER TABLE `walkin_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_notifications`
--
ALTER TABLE `admin_notifications`
  ADD CONSTRAINT `admin_notifications_ibfk_1` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `admin_notifications_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `equipment_status_logs`
--
ALTER TABLE `equipment_status_logs`
  ADD CONSTRAINT `equipment_status_logs_ibfk_1` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `equipment_status_logs_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `event_equipment`
--
ALTER TABLE `event_equipment`
  ADD CONSTRAINT `event_equipment_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_equipment_ibfk_2` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `event_facilities`
--
ALTER TABLE `event_facilities`
  ADD CONSTRAINT `event_facilities_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `event` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_facilities_ibfk_2` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `facility_bookings`
--
ALTER TABLE `facility_bookings`
  ADD CONSTRAINT `facility_bookings_ibfk_1` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`);

--
-- Constraints for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  ADD CONSTRAINT `maintenance_logs_admin_fk` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `maintenance_logs_equipment_fk` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `otps`
--
ALTER TABLE `otps`
  ADD CONSTRAINT `fk_otp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_history`
--
ALTER TABLE `password_history`
  ADD CONSTRAINT `password_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_logs`
--
ALTER TABLE `user_logs`
  ADD CONSTRAINT `user_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
