-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 22, 2025 at 01:06 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`id`, `name`, `description`, `quantity`, `image`, `status`, `equipment_type`, `created_at`, `updated_at`) VALUES
(5, 'Microphone', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Proin eu magna non ipsum pretium porttitor eu a velit. Aliquam ac tristique risus. Sed eget mi nisi. Vivamus suscipit, quam interdum fringilla facilisis, sem nulla sodales felis, at ornare sapien lacus rhoncus ligula. Fusce nec ornare tortor, at mattis nisl. ', 6, 'equip_689d4d0fb19562.15033831.jpg', 'Damaged', 'Basic', '2025-08-14 02:42:23', '2025-08-19 03:38:46'),
(7, 'Laptop', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In pretium.', 10, 'equip_68a2f97e720cf4.47531491.jpg', 'Damaged', 'Advanced', '2025-08-18 09:59:26', '2025-08-18 09:59:26'),
(8, 'Projector Sreen', 'qwertyuiop', 2, 'equip_68a3f13d869698.08599695.jpg', 'Damaged', 'Advanced', '2025-08-19 03:36:29', '2025-08-19 03:36:29');

-- --------------------------------------------------------

--
-- Table structure for table `equipment_bookings`
--

CREATE TABLE `equipment_bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `booking_date` date NOT NULL,
  `return_time` varchar(255) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `quantity` int(10) UNSIGNED DEFAULT 1,
  `purpose` varchar(255) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `faculty_approved` enum('yes','no','','') NOT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `note` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `rejection_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `equipment_bookings`
--

INSERT INTO `equipment_bookings` (`id`, `equipment_id`, `user_id`, `booking_date`, `return_time`, `start_time`, `end_time`, `from_date`, `to_date`, `quantity`, `purpose`, `faculty_id`, `faculty_approved`, `status`, `note`, `created_at`, `updated_at`, `rejection_reason`) VALUES
(4, 8, 12, '2025-08-25', '17:00', '00:00:00', '00:00:00', '0000-00-00', '0000-00-00', 1, 'Defense', 24, 'yes', 'Pending', '', '2025-08-22 09:36:01', '2025-08-22 10:41:47', NULL);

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
  `status` enum('Upcoming','Ongoing','Completed','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event`
--

INSERT INTO `event` (`id`, `name`, `description`, `date`, `date_from`, `date_to`, `start_time`, `grade_level`, `event_type`, `created_at`, `updated_at`, `image`, `status`) VALUES
(1, 'Intramurals', 'qwerty', '2025-08-28', '0000-00-00', '0000-00-00', '07:30', 'TED', 'Academic', '2025-08-19 05:34:37', '2025-08-18 10:58:26', '../uploads/events/1755514705_360.jpg', 'Upcoming'),
(3, 'trial', 'qwertyuio', '2025-08-19', '0000-00-00', '0000-00-00', '10:30', 'K-12', 'Non-academic', '2025-08-19 03:49:36', '2025-08-18 13:21:25', '../uploads/events/1755523285_360.jpg', 'Upcoming');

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
(3, 'Computer Laboratory', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 30, '689d89fce6dd2.jpg', '3rd Floor', 'Advanced', ''),
(4, 'Science Laboratory', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Etiam id.', 30, '689ec6a64e5f5.jpg', '4th Floor', 'Advanced', ''),
(5, 'Theater', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Etiam id.', 50, '689ecf5f90466.jpg', '4th Floor', 'Advanced', ''),
(9, 'Consultation Room', 'qwertyui', 6, '68a436d5c9ea3.jpg', '4th Floor', 'Advanced', '');

-- --------------------------------------------------------

--
-- Table structure for table `facility_bookings`
--

CREATE TABLE `facility_bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `booked_date` datetime NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `note` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `role` enum('admin','student','faculty') NOT NULL,
  `failed_attempts` int(25) NOT NULL,
  `account_status` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_activity` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `fullname`, `fname`, `mname`, `lname`, `email`, `department`, `role`, `failed_attempts`, `account_status`, `created_at`, `last_activity`) VALUES
(12, 'R2023029811@feuroosevelt.edu.ph', '$2y$10$eRgqKBo5rR4Pc80lyM6Qme9RdDBb6aedEtKXggsA.du8zByNj0S3K', '', 'John', '', 'Santos', '', 'HRM', 'student', 0, 'active', '2025-08-19 00:14:30', NULL),
(14, 'A2023029003@feuroosevelt.edu.ph', '$2y$10$UjrTgQV5OfOB292asT.lN.ml/.3tgxuxNEfaWq7Z5i6l9Q5ahP.WW', '', 'John Michael', 'R.', 'Santos', '', '', 'admin', 0, '', '2025-08-19 00:28:38', '2025-08-22 18:44:03'),
(16, 'A2023029009@feuroosevelt.edu.ph', '$2y$10$rjxX9.MSpt1bVr0ww/6y1um3aIA/c2tW.jH3SQyY0343/O/xHnlUK', '', 'James', '', 'Torres', '', '', 'admin', 0, '', '2025-08-19 03:48:42', NULL),
(23, 'F2023029010@feuroosevelt.edu.ph', '$2y$10$TyRZene7G.am0rY2EhZ9ZOuL0rmw5jJ2oZX4Sak0uHMU4h4dbDdZe', '', 'Maria', '', 'Bautista', '', '', 'faculty', 0, '', '2025-08-21 10:01:33', NULL),
(24, 'F2023029011@feuroosevelt.edu.ph', '$2y$10$5bgabiXuj2WiZllB.q9SDOZebjnp9Xfy3A5Xe.bUMU15lyRZGobGi', '', 'Juana', '', 'Reyes', '', '', 'faculty', 0, '', '2025-08-21 10:03:11', NULL),
(25, 'F2023029012@feuroosevelt.edu.ph', '$2y$10$SWNh/JXsFmzDsMvyt7dhTeaibU2fPdPqk1ItZj4fY6KOo43UNdCcK', '', 'Luis', '', 'Bautista', '', '', 'faculty', 0, '', '2025-08-21 10:04:16', NULL);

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
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_logs`
--

INSERT INTO `user_logs` (`id`, `user_id`, `username`, `role`, `action`, `ip_address`, `user_agent`, `created_at`) VALUES
(2, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added facility: Consultation Room', NULL, NULL, '2025-08-19 11:28:05'),
(3, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited facility: Computer Laboratory', NULL, NULL, '2025-08-19 11:33:56'),
(4, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted facility: Consultation Room', NULL, NULL, '2025-08-19 11:34:44'),
(5, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added equipment: Projector Sreen', NULL, NULL, '2025-08-19 11:36:29'),
(6, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Microphone', NULL, NULL, '2025-08-19 11:38:46'),
(7, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted equipment: Speaker', NULL, NULL, '2025-08-19 11:39:33'),
(8, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: Intramurals', NULL, NULL, '2025-08-19 11:46:23'),
(9, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited event: trial', NULL, NULL, '2025-08-19 11:49:36'),
(10, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Deleted event: trial', NULL, NULL, '2025-08-19 11:52:13'),
(12, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited facility: Campus Gymnasium', NULL, NULL, '2025-08-19 11:57:42'),
(14, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Added new user: mine101', NULL, NULL, '2025-08-19 12:01:15'),
(15, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Added new user: Uzman  Damir (collie_41)', NULL, NULL, '2025-08-19 12:02:40'),
(16, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Added new user: John  Doe (doe1101)', NULL, NULL, '2025-08-19 12:08:03'),
(17, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Deleted user: John  Doe (doe1101)', NULL, NULL, '2025-08-19 12:08:14'),
(18, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Updated user: John  Santos (R2023029811@feuroosevelt.edu.ph)', NULL, NULL, '2025-08-19 12:09:05'),
(19, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited event: Intramurals', NULL, NULL, '2025-08-19 13:34:37'),
(20, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login successful', NULL, NULL, '2025-08-19 16:04:19'),
(21, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, '2025-08-19 16:04:41'),
(22, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login failed: incorrect password', NULL, NULL, '2025-08-19 16:06:33'),
(23, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login attempt failed: incorrect password (attempt 1)', NULL, NULL, '2025-08-19 16:09:19'),
(24, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login attempt failed: incorrect password (attempt 2)', NULL, NULL, '2025-08-19 16:09:24'),
(25, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, '2025-08-19 16:09:36'),
(26, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login successful', NULL, NULL, '2025-08-19 16:11:06'),
(27, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, '2025-08-19 16:11:28'),
(28, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Added facility: Consultation Room (Type: Advanced)', NULL, NULL, '2025-08-19 16:33:25'),
(29, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited facility: Campus Gymnasium', NULL, NULL, '2025-08-19 16:37:13'),
(30, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited facility: Campus Gymnasium', NULL, NULL, '2025-08-19 16:38:21'),
(31, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'Edited facility: Campus Gymnasium', NULL, NULL, '2025-08-19 16:39:33'),
(32, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, '2025-08-19 16:41:06'),
(33, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited facility: Campus Gymnasium', NULL, NULL, '2025-08-19 16:41:21'),
(34, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited facility: Computer Laboratory', NULL, NULL, '2025-08-19 16:41:25'),
(35, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited facility: Theater', NULL, NULL, '2025-08-19 16:45:59'),
(36, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited facility: Science Laboratory', NULL, NULL, '2025-08-19 16:46:06'),
(37, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login successful', NULL, NULL, '2025-08-19 16:52:56'),
(38, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, '2025-08-21 17:34:29'),
(39, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, '2025-08-21 17:40:39'),
(40, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Maria  Bautista (F2023029010@feuroosevelt.edu.ph)', NULL, NULL, '2025-08-21 18:01:33'),
(41, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Juana  Reyes (F2023029011@feuroosevelt.edu.ph)', NULL, NULL, '2025-08-21 18:03:11'),
(42, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Luis  Bautista (F2023029012@feuroosevelt.edu.ph)', NULL, NULL, '2025-08-21 18:04:16'),
(43, 25, 'F2023029012@feuroosevelt.edu.ph', 'faculty', 'Login successful', NULL, NULL, '2025-08-21 18:04:36'),
(44, 25, 'F2023029012@feuroosevelt.edu.ph', 'faculty', 'Login successful', NULL, NULL, '2025-08-22 16:20:55'),
(45, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login successful', NULL, NULL, '2025-08-22 16:36:31'),
(46, 23, 'F2023029010@feuroosevelt.edu.ph', 'faculty', 'Login successful', NULL, NULL, '2025-08-22 16:56:54'),
(47, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login successful', NULL, NULL, '2025-08-22 17:17:17'),
(48, 23, 'F2023029010@feuroosevelt.edu.ph', 'faculty', 'Login successful', NULL, NULL, '2025-08-22 17:18:11'),
(49, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login successful', NULL, NULL, '2025-08-22 17:29:59'),
(50, 24, 'F2023029011@feuroosevelt.edu.ph', 'faculty', 'Login successful', NULL, NULL, '2025-08-22 17:30:58'),
(51, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login successful', NULL, NULL, '2025-08-22 17:34:41'),
(52, 24, 'F2023029011@feuroosevelt.edu.ph', 'faculty', 'Login successful', NULL, NULL, '2025-08-22 17:36:40'),
(53, 12, 'R2023029811@feuroosevelt.edu.ph', 'student', 'Login successful', NULL, NULL, '2025-08-22 17:53:39'),
(54, 24, 'F2023029011@feuroosevelt.edu.ph', 'faculty', 'Login successful', NULL, NULL, '2025-08-22 17:58:23'),
(55, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, '2025-08-22 18:43:43'),
(56, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful', NULL, NULL, '2025-08-22 18:44:26');

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(128) DEFAULT NULL,
  `login_time` datetime DEFAULT NULL,
  `last_activity` datetime DEFAULT NULL,
  `logout_time` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `equipment_bookings`
--
ALTER TABLE `equipment_bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `event`
--
ALTER TABLE `event`
  ADD PRIMARY KEY (`id`);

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
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_logs`
--
ALTER TABLE `user_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `equipment_bookings`
--
ALTER TABLE `equipment_bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `event`
--
ALTER TABLE `event`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `facilities`
--
ALTER TABLE `facilities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `facility_bookings`
--
ALTER TABLE `facility_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `user_logs`
--
ALTER TABLE `user_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `facility_bookings`
--
ALTER TABLE `facility_bookings`
  ADD CONSTRAINT `facility_bookings_ibfk_1` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`);

--
-- Constraints for table `user_logs`
--
ALTER TABLE `user_logs`
  ADD CONSTRAINT `user_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
