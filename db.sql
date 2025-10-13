-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 07, 2025 at 09:41 AM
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
CREATE DATABASE IF NOT EXISTS `booking_system_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `booking_system_db`;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `admin_notifications`
--

INSERT INTO `admin_notifications` (`id`, `equipment_id`, `user_id`, `notification_type`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 12, 14, 'lost', 'Equipment Lost', 'Equipment \'Television\' (ID: 12) was marked \'Lost\' by admin ID 14.', 0, '2025-09-14 08:14:21'),
(2, 12, 16, 'lost', 'Equipment Lost', 'Equipment \'Television\' (ID: 12) was marked \'Lost\' by admin ID 14.', 0, '2025-09-14 08:14:21'),
(3, 12, 30, 'lost', 'Equipment Lost', 'Equipment \'Television\' (ID: 12) was marked \'Lost\' by admin ID 14.', 0, '2025-09-14 08:14:21'),
(8, 11, 14, 'damaged', 'Equipment Damaged', 'Equipment \'Table\' (ID: 11) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:18:50'),
(9, 11, 16, 'damaged', 'Equipment Damaged', 'Equipment \'Table\' (ID: 11) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:18:50'),
(10, 11, 30, 'damaged', 'Equipment Damaged', 'Equipment \'Table\' (ID: 11) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-14 08:18:50'),
(17, 9, 14, 'damaged', 'Equipment Damaged', 'Equipment \'Volleyball Net\' (ID: 9) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(18, 9, 16, 'damaged', 'Equipment Damaged', 'Equipment \'Volleyball Net\' (ID: 9) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
(19, 9, 30, 'damaged', 'Equipment Damaged', 'Equipment \'Volleyball Net\' (ID: 9) was bulk marked \'Damaged\' by admin ID 16.', 0, '2025-09-14 08:31:35'),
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
(77, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-09-25 17:29:36'),
(78, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-09-25 17:29:36'),
(79, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-09-25 17:29:36'),
(80, 13, 14, '', 'Equipment Returned', 'Equipment (ID: 13) was marked \'Returned\' by admin ID 14.', 0, '2025-09-25 17:32:37'),
(81, 13, 16, '', 'Equipment Returned', 'Equipment (ID: 13) was marked \'Returned\' by admin ID 14.', 0, '2025-09-25 17:32:37'),
(82, 13, 30, '', 'Equipment Returned', 'Equipment (ID: 13) was marked \'Returned\' by admin ID 14.', 0, '2025-09-25 17:32:37'),
(83, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) was reset to \'Available\' by admin ID 14.', 0, '2025-09-25 17:35:56'),
(84, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) was reset to \'Available\' by admin ID 14.', 0, '2025-09-25 17:35:56'),
(85, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) was reset to \'Available\' by admin ID 14.', 0, '2025-09-25 17:35:56'),
(92, 13, 14, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14. Notes: test', 0, '2025-09-25 17:42:46'),
(93, 13, 16, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14. Notes: test', 0, '2025-09-25 17:42:46'),
(94, 13, 30, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14. Notes: test', 0, '2025-09-25 17:42:46'),
(95, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) had 3 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:43:14'),
(96, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) had 3 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:43:14'),
(97, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) had 3 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:43:14'),
(98, 13, 14, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-25 17:43:22'),
(99, 13, 16, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-25 17:43:22'),
(100, 13, 30, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-25 17:43:22'),
(101, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) had 2 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:43:37'),
(102, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) had 2 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:43:37'),
(103, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) had 2 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:43:37'),
(104, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) had 1 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:43:58'),
(105, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) had 1 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:43:58'),
(106, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) had 1 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:43:58'),
(107, 13, 14, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-25 17:47:58'),
(108, 13, 16, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-25 17:47:58'),
(109, 13, 30, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-25 17:47:58'),
(110, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) had 5 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:48:28'),
(111, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) had 5 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:48:28'),
(112, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) had 5 repaired to \'Available\' by admin ID 14.', 0, '2025-09-25 17:48:28'),
(113, 13, 14, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-25 17:51:57'),
(114, 13, 16, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-25 17:51:57'),
(115, 13, 30, 'damaged', 'Equipment Damaged', 'Equipment (ID: 13) was marked \'Damaged\' by admin ID 14.', 0, '2025-09-25 17:51:57'),
(119, 13, 14, '', 'Equipment Returned', 'Equipment (ID: 13) was marked \'Returned\' by admin ID 14. Notes: cleaning', 0, '2025-09-30 03:11:48'),
(120, 13, 16, '', 'Equipment Returned', 'Equipment (ID: 13) was marked \'Returned\' by admin ID 14. Notes: cleaning', 0, '2025-09-30 03:11:48'),
(121, 13, 30, '', 'Equipment Returned', 'Equipment (ID: 13) was marked \'Returned\' by admin ID 14. Notes: cleaning', 0, '2025-09-30 03:11:48'),
(122, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14. Notes: w', 0, '2025-09-30 03:14:10'),
(123, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14. Notes: w', 0, '2025-09-30 03:14:10'),
(124, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14. Notes: w', 0, '2025-09-30 03:14:10'),
(125, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-10-01 14:05:58'),
(126, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-10-01 14:05:58'),
(127, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-10-01 14:05:58'),
(128, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-10-01 14:07:34'),
(129, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-10-01 14:07:34'),
(130, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-10-01 14:07:34'),
(131, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-10-02 00:16:56'),
(132, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-10-02 00:16:56'),
(133, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) was marked \'Available\' by admin ID 14.', 0, '2025-10-02 00:16:56'),
(152, 19, 14, '', 'Equipment Available', 'Equipment (ID: 19) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(153, 19, 16, '', 'Equipment Available', 'Equipment (ID: 19) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(154, 19, 30, '', 'Equipment Available', 'Equipment (ID: 19) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(155, 17, 14, '', 'Equipment Available', 'Equipment (ID: 17) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(156, 17, 16, '', 'Equipment Available', 'Equipment (ID: 17) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(157, 17, 30, '', 'Equipment Available', 'Equipment (ID: 17) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(158, 16, 14, '', 'Equipment Available', 'Equipment (ID: 16) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(159, 16, 16, '', 'Equipment Available', 'Equipment (ID: 16) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(160, 16, 30, '', 'Equipment Available', 'Equipment (ID: 16) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(161, 28, 14, '', 'Equipment Available', 'Equipment (ID: 28) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(162, 28, 16, '', 'Equipment Available', 'Equipment (ID: 28) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(163, 28, 30, '', 'Equipment Available', 'Equipment (ID: 28) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(164, 37, 14, '', 'Equipment Available', 'Equipment (ID: 37) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(165, 37, 16, '', 'Equipment Available', 'Equipment (ID: 37) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(166, 37, 30, '', 'Equipment Available', 'Equipment (ID: 37) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(167, 30, 14, '', 'Equipment Available', 'Equipment (ID: 30) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(168, 30, 16, '', 'Equipment Available', 'Equipment (ID: 30) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(169, 30, 30, '', 'Equipment Available', 'Equipment (ID: 30) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(170, 22, 14, '', 'Equipment Available', 'Equipment (ID: 22) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(171, 22, 16, '', 'Equipment Available', 'Equipment (ID: 22) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(172, 22, 30, '', 'Equipment Available', 'Equipment (ID: 22) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(173, 21, 14, '', 'Equipment Available', 'Equipment (ID: 21) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(174, 21, 16, '', 'Equipment Available', 'Equipment (ID: 21) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(175, 21, 30, '', 'Equipment Available', 'Equipment (ID: 21) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(176, 13, 14, '', 'Equipment Available', 'Equipment (ID: 13) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(177, 13, 16, '', 'Equipment Available', 'Equipment (ID: 13) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(178, 13, 30, '', 'Equipment Available', 'Equipment (ID: 13) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(179, 29, 14, '', 'Equipment Available', 'Equipment (ID: 29) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(180, 29, 16, '', 'Equipment Available', 'Equipment (ID: 29) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(181, 29, 30, '', 'Equipment Available', 'Equipment (ID: 29) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(182, 36, 14, '', 'Equipment Available', 'Equipment (ID: 36) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(183, 36, 16, '', 'Equipment Available', 'Equipment (ID: 36) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(184, 36, 30, '', 'Equipment Available', 'Equipment (ID: 36) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(185, 24, 14, '', 'Equipment Available', 'Equipment (ID: 24) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(186, 24, 16, '', 'Equipment Available', 'Equipment (ID: 24) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(187, 24, 30, '', 'Equipment Available', 'Equipment (ID: 24) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(188, 23, 14, '', 'Equipment Available', 'Equipment (ID: 23) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(189, 23, 16, '', 'Equipment Available', 'Equipment (ID: 23) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(190, 23, 30, '', 'Equipment Available', 'Equipment (ID: 23) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(191, 14, 14, '', 'Equipment Available', 'Equipment (ID: 14) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(192, 14, 16, '', 'Equipment Available', 'Equipment (ID: 14) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(193, 14, 30, '', 'Equipment Available', 'Equipment (ID: 14) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(194, 38, 14, '', 'Equipment Available', 'Equipment (ID: 38) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(195, 38, 16, '', 'Equipment Available', 'Equipment (ID: 38) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(196, 38, 30, '', 'Equipment Available', 'Equipment (ID: 38) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(197, 35, 14, '', 'Equipment Available', 'Equipment (ID: 35) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(198, 35, 16, '', 'Equipment Available', 'Equipment (ID: 35) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(199, 35, 30, '', 'Equipment Available', 'Equipment (ID: 35) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(200, 25, 14, '', 'Equipment Available', 'Equipment (ID: 25) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(201, 25, 16, '', 'Equipment Available', 'Equipment (ID: 25) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(202, 25, 30, '', 'Equipment Available', 'Equipment (ID: 25) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(203, 27, 14, '', 'Equipment Available', 'Equipment (ID: 27) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(204, 27, 16, '', 'Equipment Available', 'Equipment (ID: 27) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(205, 27, 30, '', 'Equipment Available', 'Equipment (ID: 27) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(206, 11, 14, '', 'Equipment Available', 'Equipment (ID: 11) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(207, 11, 16, '', 'Equipment Available', 'Equipment (ID: 11) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(208, 11, 30, '', 'Equipment Available', 'Equipment (ID: 11) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(209, 20, 14, '', 'Equipment Available', 'Equipment (ID: 20) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(210, 20, 16, '', 'Equipment Available', 'Equipment (ID: 20) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(211, 20, 30, '', 'Equipment Available', 'Equipment (ID: 20) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(212, 15, 14, '', 'Equipment Available', 'Equipment (ID: 15) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(213, 15, 16, '', 'Equipment Available', 'Equipment (ID: 15) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(214, 15, 30, '', 'Equipment Available', 'Equipment (ID: 15) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(215, 12, 14, '', 'Equipment Available', 'Equipment (ID: 12) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(216, 12, 16, '', 'Equipment Available', 'Equipment (ID: 12) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(217, 12, 30, '', 'Equipment Available', 'Equipment (ID: 12) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(218, 26, 14, '', 'Equipment Available', 'Equipment (ID: 26) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(219, 26, 16, '', 'Equipment Available', 'Equipment (ID: 26) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(220, 26, 30, '', 'Equipment Available', 'Equipment (ID: 26) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(221, 31, 14, '', 'Equipment Available', 'Equipment (ID: 31) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(222, 31, 16, '', 'Equipment Available', 'Equipment (ID: 31) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(223, 31, 30, '', 'Equipment Available', 'Equipment (ID: 31) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(224, 32, 14, '', 'Equipment Available', 'Equipment (ID: 32) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(225, 32, 16, '', 'Equipment Available', 'Equipment (ID: 32) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(226, 32, 30, '', 'Equipment Available', 'Equipment (ID: 32) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(227, 18, 14, '', 'Equipment Available', 'Equipment (ID: 18) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(228, 18, 16, '', 'Equipment Available', 'Equipment (ID: 18) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(229, 18, 30, '', 'Equipment Available', 'Equipment (ID: 18) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(230, 9, 14, '', 'Equipment Available', 'Equipment (ID: 9) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(231, 9, 16, '', 'Equipment Available', 'Equipment (ID: 9) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(232, 9, 30, '', 'Equipment Available', 'Equipment (ID: 9) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(233, 34, 14, '', 'Equipment Available', 'Equipment (ID: 34) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(234, 34, 16, '', 'Equipment Available', 'Equipment (ID: 34) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(235, 34, 30, '', 'Equipment Available', 'Equipment (ID: 34) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(236, 33, 14, '', 'Equipment Available', 'Equipment (ID: 33) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(237, 33, 16, '', 'Equipment Available', 'Equipment (ID: 33) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(238, 33, 30, '', 'Equipment Available', 'Equipment (ID: 33) was reset to \'Available\' by admin ID 14.', 0, '2025-10-03 03:18:05'),
(239, 19, 14, 'damaged', 'Equipment Damaged', 'Equipment (ID: 19) was marked \'Damaged\' by admin ID 14.', 0, '2025-10-03 05:05:19'),
(240, 19, 16, 'damaged', 'Equipment Damaged', 'Equipment (ID: 19) was marked \'Damaged\' by admin ID 14.', 0, '2025-10-03 05:05:19'),
(241, 19, 30, 'damaged', 'Equipment Damaged', 'Equipment (ID: 19) was marked \'Damaged\' by admin ID 14.', 0, '2025-10-03 05:05:19'),
(242, 19, 14, 'lost', 'Equipment Lost', 'Equipment (ID: 19) was marked \'Lost\' by admin ID 14.', 0, '2025-10-03 05:05:29'),
(243, 19, 16, 'lost', 'Equipment Lost', 'Equipment (ID: 19) was marked \'Lost\' by admin ID 14.', 0, '2025-10-03 05:05:29'),
(244, 19, 30, 'lost', 'Equipment Lost', 'Equipment (ID: 19) was marked \'Lost\' by admin ID 14.', 0, '2025-10-03 05:05:29'),
(245, 17, 14, 'lost', 'Equipment Lost', 'Equipment (ID: 17) was marked \'Lost\' by admin ID 14.', 0, '2025-10-03 05:06:22'),
(246, 17, 16, 'lost', 'Equipment Lost', 'Equipment (ID: 17) was marked \'Lost\' by admin ID 14.', 0, '2025-10-03 05:06:22'),
(247, 17, 30, 'lost', 'Equipment Lost', 'Equipment (ID: 17) was marked \'Lost\' by admin ID 14.', 0, '2025-10-03 05:06:22'),
(248, 19, 14, '', 'Equipment Available', 'Equipment (ID: 19) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:08'),
(249, 19, 16, '', 'Equipment Available', 'Equipment (ID: 19) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:08'),
(250, 19, 30, '', 'Equipment Available', 'Equipment (ID: 19) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:08'),
(251, 19, 14, '', 'Equipment Available', 'Equipment (ID: 19) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:29'),
(252, 19, 16, '', 'Equipment Available', 'Equipment (ID: 19) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:29'),
(253, 19, 30, '', 'Equipment Available', 'Equipment (ID: 19) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:29'),
(254, 19, 14, '', 'Equipment Available', 'Equipment (ID: 19) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:32'),
(255, 19, 16, '', 'Equipment Available', 'Equipment (ID: 19) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:32'),
(256, 19, 30, '', 'Equipment Available', 'Equipment (ID: 19) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:32'),
(257, 17, 14, '', 'Equipment Available', 'Equipment (ID: 17) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:32'),
(258, 17, 16, '', 'Equipment Available', 'Equipment (ID: 17) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:32'),
(259, 17, 30, '', 'Equipment Available', 'Equipment (ID: 17) was bulk marked \'Available\' by admin ID 14.', 0, '2025-10-03 05:07:32');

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
  `stock` int(10) UNSIGNED DEFAULT 0,
  `sub_category` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`id`, `name`, `description`, `quantity`, `image`, `status`, `equipment_type`, `created_at`, `updated_at`, `damaged_count`, `lost_count`, `stock`, `sub_category`) VALUES
(9, 'Volleyball Net', '', 5, 'equip_68b25d6cc83602.46945021.jpg', '', 'Basic', '2025-08-30 02:09:48', '2025-10-07 07:30:11', 0, 0, 5, 'Sports Equipment'),
(11, 'Table', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed ut.', 10, 'equip_68b25da41eeaa9.15816985.png', '', 'Basic', '2025-08-30 02:10:44', '2025-10-07 07:30:11', 0, 0, 10, NULL),
(12, 'Television', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed ut.', 4, 'equip_68b25f4e56c1c3.99543643.png', '', 'Advanced', '2025-08-30 02:17:50', '2025-10-07 07:30:11', 0, 0, 4, NULL),
(13, 'HDMI Cable', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed ut.', 10, 'equip_68b25f74be0be0.28589712.jpg', '', 'Advanced', '2025-08-30 02:18:28', '2025-10-07 07:30:11', 0, 0, 10, NULL),
(14, 'Microphone', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed ut.', 8, 'equip_68b25f8fd7dcb5.15453546.jpg', '', 'Advanced', '2025-08-30 02:18:55', '2025-10-07 07:30:11', 0, 0, 8, NULL),
(15, 'Table Tennis Table', ' ', 3, '1759481084_table-tennis-table.jpg', '', 'Basic', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 3, 'Sports Equipment'),
(16, 'Board Games', ' ', 15, '1759327465_board-games-promote-healthy-competition-and-teamwork-png.webp', '', 'Basic', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 15, 'Sports Equipment'),
(17, 'Basketball', 'ball', 10, '1759327376_basketball-png-sticker-sport-equipment-transparent-background_53876-1036682.jpg', '', 'Basic', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 10, 'Sports Gear'),
(18, 'Volleyball', ' ', 8, '1759481348_Mikasa-V200W-Indoor-Ball.jpg', '', 'Basic', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 8, 'Sports Gear'),
(19, 'Badminton Rackets (pairs)', 'Badminton Rackets (Pair) – Lightweight & Durable for All Levels', 12, '1759327295_badminton-lw-y051-cover.webp', '', 'Basic', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 12, 'Sports Gear'),
(20, 'Table Tennis Paddles (pairs)', ' ', 8, '1759480981_Tabletennis.jpg', '', 'Basic', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 8, 'Sports Gear'),
(21, 'Folding Tables', ' ', 20, '1759327825_folding table.avif', '', 'Basic', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 20, 'Furniture & Tools'),
(22, 'Folding Chairs', ' ', 50, '1759327766_folding chair.webp', '', 'Basic', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 50, 'Furniture & Tools'),
(23, 'Ladder - 6ft', ' ', 3, '1759328051_6th.webp', '', 'Basic', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 3, 'Furniture & Tools'),
(24, 'Ladder - 12ft', ' ', 2, '1759328032_ladder.jpg', '', 'Basic', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 2, 'Furniture & Tools'),
(25, 'Projector - HD', ' ', 8, '1759328345_projector.png', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 8, 'Audio Visual'),
(26, 'Television - 55\\\" QLED', ' ', 4, '1759481132_qled.jpg', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 4, 'Audio Visual'),
(27, 'Projector Screen - Portable', ' ', 6, '1759480929_projector screen.jpg', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 6, 'Audio Visual'),
(28, 'Computer Monitor - 27\\\"', ' ', 10, '1759327565_computer monitor.jpg', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 10, 'Audio Visual'),
(29, 'HDMI Cable - 10ft', ' ', 15, '1759327906_10th.jpg', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 15, 'Cables & Connectivity'),
(30, 'Extension Cord - 25ft', ' ', 20, '1759327693_extension.webp', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 20, 'Cables & Connectivity'),
(31, 'USB-C Charging Cable', ' ', 25, '1759481217_type c.jpg', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 25, 'Cables & Connectivity'),
(32, 'VGA Cable', ' ', 10, '1759481307_cga.webp', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 10, 'Cables & Connectivity'),
(33, 'Wireless Microphone', '  ', 12, '1759481478_Primary-image_black-2.webp', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 12, 'Audio Equipment'),
(34, 'Wired Microphone', ' ', 15, '1759481425_wired.jpg', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 15, 'Audio Equipment'),
(35, 'Portable Speakers', ' ', 8, '1759328294_portable speaker.jpg', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 8, 'Audio Equipment'),
(36, 'Headphones', ' ', 20, '1759327954_headphone.webp', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 20, 'Audio Equipment'),
(37, 'Conference Tables', ' ', 10, '1759327615_conference table.avif', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 10, 'Premium Furniture'),
(38, 'Office Chairs', ' ', 30, '1759328170_office chair.avif', '', 'Advanced', '2025-09-29 09:12:52', '2025-10-07 07:30:11', 0, 0, 30, 'Premium Furniture');

-- --------------------------------------------------------

--
-- Table structure for table `equipment_bookings`
--

CREATE TABLE `equipment_bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `equipment_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(11) DEFAULT NULL,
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
  `approved_at` datetime DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `equipment_status` enum('Borrowed','Returned','Lost','Damaged') NOT NULL,
  `note` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `rejection_reason` text DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `return_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `equipment_bookings`
--

INSERT INTO `equipment_bookings` (`id`, `equipment_id`, `user_id`, `event_id`, `booking_date`, `return_time`, `start_time`, `end_time`, `from_date`, `to_date`, `quantity`, `purpose`, `faculty_id`, `faculty_approved`, `status`, `approved_at`, `returned_at`, `equipment_status`, `note`, `created_at`, `updated_at`, `rejection_reason`, `cancellation_reason`, `return_date`) VALUES
(62, 14, 12, NULL, '2025-09-27 19:36:28', '10:00', '00:00:00', '00:00:00', '2025-09-05', '0000-00-00', 0, 'qwertyuiop', 23, 'Yes', '', NULL, '2025-09-23 21:31:49', 'Returned', '', '2025-09-01 07:41:24', '2025-09-27 19:36:28', NULL, NULL, NULL),
(63, 10, 12, NULL, '2025-09-27 19:36:28', '18:00', '00:00:00', '00:00:00', '2025-09-05', '0000-00-00', 1, 'qwertyuiop', NULL, 'Yes', '', NULL, NULL, 'Returned', '', '2025-09-01 07:45:07', '2025-09-27 19:36:28', NULL, NULL, NULL),
(64, 10, 12, NULL, '2025-09-02 04:12:14', '18:00', '00:00:00', '00:00:00', '2025-09-05', '0000-00-00', 1, 'qwertyuiop', NULL, 'Yes', 'Rejected', NULL, NULL, 'Borrowed', 'mamaw ka tol ah', '2025-09-01 07:53:40', '2025-09-02 04:12:14', NULL, NULL, NULL),
(65, 10, 12, NULL, '2025-09-27 19:36:28', '19:00', '00:00:00', '00:00:00', '2025-09-06', '0000-00-00', 1, 'asdfghjkl', NULL, 'Yes', '', NULL, NULL, 'Returned', '', '2025-09-01 07:54:26', '2025-09-27 19:36:28', NULL, NULL, NULL),
(66, 13, 23, NULL, '2025-09-27 19:36:28', '10:00', '00:00:00', '00:00:00', '2025-09-05', '0000-00-00', 0, 'qwertyuiop', NULL, 'No', '', NULL, '2025-09-23 21:31:51', 'Returned', '', '2025-09-01 08:00:51', '2025-09-27 19:36:28', NULL, NULL, NULL),
(67, 11, 23, NULL, '2025-09-01 13:05:39', '18:00', '00:00:00', '00:00:00', '2025-09-05', '0000-00-00', 1, 'qwertyuiop', NULL, 'Yes', 'Cancelled', NULL, NULL, 'Borrowed', '', '2025-09-01 08:03:47', '2025-09-01 13:05:39', NULL, 'Nvm', NULL),
(68, 13, 34, NULL, '2025-09-27 19:36:28', '17:00', '00:00:00', '00:00:00', '2025-09-07', '0000-00-00', 0, 'presentation', 31, 'Yes', '', NULL, '2025-09-23 21:21:00', 'Returned', '', '2025-09-06 15:12:41', '2025-09-27 19:36:28', NULL, NULL, NULL),
(69, 11, 34, NULL, '2025-09-27 19:36:28', '', '00:00:00', '00:00:00', '2025-09-15', '2025-09-18', 0, 'fdsfdsfdsf', NULL, 'Yes', '', NULL, '2025-09-23 21:21:07', 'Returned', '', '2025-09-10 14:27:00', '2025-09-27 19:36:28', NULL, NULL, NULL),
(70, 11, 34, NULL, '2025-09-27 19:36:28', '16:40', '00:00:00', '00:00:00', '2025-09-11', '0000-00-00', 0, 'fdsafdsfd', NULL, 'Yes', '', NULL, '2025-09-23 21:21:09', 'Returned', '', '2025-09-10 14:29:11', '2025-09-27 19:36:28', NULL, NULL, NULL),
(71, 11, 31, NULL, '2025-09-11 04:40:50', '16:04', '00:00:00', '00:00:00', '2025-09-11', '0000-00-00', 1, 'gfdsgfdsg', NULL, 'Yes', 'Rejected', NULL, NULL, 'Borrowed', 'ayos purpose tol', '2025-09-10 14:34:24', '2025-09-11 04:40:50', NULL, NULL, NULL),
(72, 13, 34, NULL, '2025-09-27 19:36:28', '16:18', '00:00:00', '00:00:00', '2025-09-11', '0000-00-00', 0, 'present', 31, 'Yes', '', NULL, '2025-09-23 21:20:56', 'Returned', '', '2025-09-11 05:18:42', '2025-09-27 19:36:28', NULL, NULL, NULL),
(73, 14, 34, NULL, '2025-09-11 05:20:38', '15:19', '00:00:00', '00:00:00', '2025-09-12', '0000-00-00', 1, 'present', 31, 'No', 'Rejected', NULL, NULL, 'Borrowed', '', '2025-09-11 05:20:04', '2025-09-11 05:20:38', 'fdsfdsa', NULL, NULL),
(74, 10, 31, NULL, '2025-09-27 19:36:28', '21:10', '00:00:00', '00:00:00', '2025-09-22', '0000-00-00', 1, 'test', NULL, 'Yes', '', NULL, NULL, 'Returned', '', '2025-09-22 12:51:30', '2025-09-27 19:36:28', NULL, NULL, NULL),
(75, 10, 34, NULL, '2025-09-27 19:36:28', '22:59', '00:00:00', '00:00:00', '2025-09-23', '0000-00-00', 0, 'test', NULL, 'Yes', '', '2025-09-23 21:32:02', '2025-09-23 22:33:30', 'Returned', '', '2025-09-23 12:59:47', '2025-09-27 19:36:28', NULL, NULL, NULL),
(76, 13, 34, NULL, '2025-09-27 19:36:28', '13:00', '00:00:00', '00:00:00', '2025-09-23', '0000-00-00', 0, 'test 1', 31, 'Yes', '', '2025-09-23 22:31:41', '2025-09-24 00:05:58', 'Returned', '', '2025-09-23 13:02:26', '2025-09-27 19:36:28', NULL, NULL, NULL),
(77, 13, 31, NULL, '2025-09-27 19:36:28', '10:30', '00:00:00', '00:00:00', '2025-09-23', '0000-00-00', 0, 'test 1', NULL, 'No', '', '2025-09-23 22:31:38', '2025-09-24 00:05:55', 'Returned', '', '2025-09-23 14:27:57', '2025-09-27 19:36:28', NULL, NULL, NULL),
(78, 14, 31, NULL, '2025-09-27 19:36:28', '10:30', '00:00:00', '00:00:00', '2025-09-23', '0000-00-00', 0, 'test 1', NULL, 'No', '', '2025-09-23 22:31:34', '2025-09-24 00:06:02', 'Returned', '', '2025-09-23 14:28:23', '2025-09-27 19:36:28', NULL, NULL, NULL),
(79, 11, 34, NULL, '2025-09-27 19:36:28', '10:30', '00:00:00', '00:00:00', '2025-09-24', '0000-00-00', 0, 'test 1', NULL, 'Yes', '', '2025-09-24 00:16:35', '2025-09-24 00:17:04', 'Returned', '', '2025-09-23 16:12:30', '2025-09-27 19:36:28', NULL, NULL, NULL),
(80, 12, 34, NULL, '2025-09-25 17:52:48', '13:00', '00:00:00', '00:00:00', '2025-09-24', '0000-00-00', 1, 'test 1', 31, 'No', 'Rejected', NULL, NULL, 'Borrowed', '', '2025-09-23 16:13:12', '2025-09-25 17:52:48', 'test', NULL, NULL),
(82, 10, 31, NULL, '2025-09-27 19:36:28', '10:30', '00:00:00', '00:00:00', '2025-09-26', '0000-00-00', 1, 'test', NULL, 'Yes', '', '2025-09-26 00:33:39', NULL, 'Borrowed', '', '2025-09-25 16:33:13', '2025-09-27 19:36:28', NULL, NULL, NULL),
(83, 13, 31, NULL, '2025-09-27 19:36:28', '', '07:30:00', '17:00:00', '2025-09-26', '0000-00-00', 0, 'test', NULL, 'No', '', '2025-09-26 00:57:23', '2025-09-26 01:28:30', 'Returned', '', '2025-09-25 16:54:31', '2025-09-27 19:36:28', NULL, NULL, NULL),
(85, 10, 34, NULL, '2025-10-01 13:41:27', '', '07:30:00', '10:00:00', '2025-09-30', '2025-09-30', 1, 'test 1', NULL, 'Yes', '', '2025-09-30 02:57:18', NULL, 'Borrowed', '', '2025-09-30 02:56:41', '2025-10-01 13:41:27', NULL, NULL, NULL),
(86, 19, 34, NULL, '2025-10-01 13:41:27', '', '07:30:00', '10:00:00', '2025-09-30', '2025-09-30', 1, 'TEST 1', NULL, 'Yes', '', '2025-09-30 02:57:58', NULL, 'Borrowed', '', '2025-09-30 02:57:20', '2025-10-01 13:41:27', NULL, NULL, NULL),
(87, 30, 34, NULL, '2025-10-01 13:07:30', '', '11:30:00', '13:00:00', '2025-10-01', '2025-10-03', 1, 'TEST 1', 31, 'No', 'Cancelled', NULL, NULL, 'Borrowed', '', '2025-09-30 02:58:20', '2025-10-01 13:07:30', NULL, 'Cancelled by student', NULL),
(88, 13, 35, NULL, '2025-10-01 13:46:12', '', '11:24:00', '16:24:00', '2025-10-01', '2025-10-01', 4, 'ipapasok sa', 40, 'No', 'Rejected', NULL, NULL, 'Borrowed', '', '2025-09-30 03:24:56', '2025-10-01 13:46:12', NULL, NULL, NULL),
(89, 10, 34, NULL, '2025-10-01 13:46:03', '', '08:00:00', '12:00:00', '2025-10-01', '2025-10-01', 1, 'training', NULL, 'Yes', 'Rejected', NULL, NULL, 'Borrowed', '', '2025-10-01 13:11:38', '2025-10-01 13:46:03', NULL, NULL, NULL),
(90, 19, 34, NULL, '2025-10-01 13:45:58', '', '08:00:00', '12:00:00', '2025-10-01', '2025-10-01', 1, 'TRAINING', NULL, 'Yes', 'Rejected', NULL, NULL, 'Borrowed', '', '2025-10-01 13:12:29', '2025-10-01 13:45:58', NULL, NULL, NULL),
(91, 17, 34, NULL, '2025-10-01 13:45:53', '', '08:00:00', '12:00:00', '2025-10-01', '2025-10-01', 1, 'TRAINING', NULL, 'Yes', 'Rejected', NULL, NULL, 'Borrowed', '', '2025-10-01 13:13:26', '2025-10-01 13:45:53', NULL, NULL, NULL),
(92, 16, 34, NULL, '2025-10-01 13:45:43', '', '08:00:00', '12:00:00', '2025-10-02', '2025-10-02', 1, 'TRAINING', NULL, 'Yes', 'Rejected', NULL, NULL, 'Borrowed', '', '2025-10-01 13:13:56', '2025-10-01 13:45:43', NULL, NULL, NULL),
(94, 16, 37, NULL, '2025-10-03 00:03:33', '', '13:00:00', '14:00:00', '2025-10-02', '2025-10-02', 0, 'test 1', NULL, 'Yes', '', '2025-10-01 13:51:43', '2025-10-01 14:00:44', 'Returned', '', '2025-10-01 13:46:01', '2025-10-03 00:03:33', NULL, NULL, NULL),
(95, 28, 34, NULL, '2025-10-01 17:06:53', '', '08:00:00', '12:00:00', '2025-10-01', '2025-10-01', 1, 'Exam', 31, 'Yes', '', '2025-10-01 13:52:09', NULL, 'Borrowed', '', '2025-10-01 13:47:07', '2025-10-01 17:06:53', NULL, NULL, NULL),
(96, 37, 34, NULL, '2025-10-03 00:03:33', '', '08:00:00', '12:00:00', '2025-10-02', '2025-10-02', 0, 'askfa', 31, 'Yes', '', '2025-10-01 13:52:48', '2025-10-01 14:04:11', 'Returned', '', '2025-10-01 13:48:15', '2025-10-03 00:03:33', NULL, NULL, NULL),
(97, 19, 37, NULL, '2025-10-01 17:06:53', '', '07:30:00', '17:00:00', '2025-10-01', '2025-10-01', 0, 'STUDENT 4', NULL, 'Yes', '', '2025-10-01 14:03:13', '2025-10-01 14:04:20', 'Returned', '', '2025-10-01 14:02:56', '2025-10-01 17:06:53', NULL, NULL, NULL),
(98, 10, 33, NULL, '2025-10-01 17:06:53', '', '07:30:00', '10:00:00', '2025-10-01', '2025-10-01', 0, 'STUDENT 1', NULL, 'Yes', '', '2025-10-01 14:43:03', '2025-10-01 16:31:25', 'Returned', '', '2025-10-01 14:42:45', '2025-10-01 17:06:53', NULL, NULL, NULL),
(99, 19, 33, NULL, '2025-10-01 14:46:37', '', '07:30:00', '07:35:00', '2025-10-02', '2025-10-02', 1, 'tests 1', NULL, 'Yes', 'Cancelled', NULL, NULL, 'Borrowed', '', '2025-10-01 14:46:20', '2025-10-01 14:46:37', NULL, 'Cancelled by faculty', NULL),
(100, 16, 37, NULL, '2025-10-01 14:47:26', '', '15:00:00', '17:00:00', '2025-10-02', '2025-10-02', 1, 'std 4', NULL, 'Yes', 'Cancelled', NULL, NULL, 'Borrowed', '', '2025-10-01 14:47:13', '2025-10-01 14:47:26', NULL, 'Cancelled by student', NULL),
(101, 28, 37, NULL, '2025-10-01 14:51:55', '', '07:30:00', '17:00:00', '2025-10-02', '2025-10-02', 3, 'std 4', 33, 'Yes', 'Cancelled', NULL, NULL, 'Borrowed', '', '2025-10-01 14:50:51', '2025-10-01 14:51:55', NULL, 'Cancelled by student', NULL),
(102, 28, 34, NULL, '2025-10-02 01:18:02', '', '07:30:00', '10:00:00', '2025-10-02', '2025-10-02', 1, 'test', 31, 'No', 'Rejected', NULL, NULL, 'Borrowed', '', '2025-10-02 01:17:07', '2025-10-02 01:18:02', 'bawal eh', NULL, NULL),
(103, 19, 34, NULL, '2025-10-03 00:03:33', '', '07:30:00', '08:30:00', '2025-10-02', '2025-10-02', 0, 'test', NULL, 'Yes', '', '2025-10-02 01:21:58', '2025-10-02 05:27:25', 'Returned', '', '2025-10-02 01:21:50', '2025-10-03 00:03:33', NULL, NULL, NULL),
(104, 19, 31, NULL, '2025-10-03 00:03:33', '', '13:39:00', '13:43:00', '2025-10-02', '2025-10-02', 1, 'aaa', NULL, 'Yes', '', NULL, NULL, 'Borrowed', '', '2025-10-02 05:40:10', '2025-10-03 00:03:33', NULL, NULL, NULL),
(106, 10, 34, NULL, '2025-10-05 03:19:14', '', '07:30:00', '08:00:00', '2025-10-04', '2025-10-04', 1, 'test', NULL, 'Yes', '', '2025-10-03 12:48:22', NULL, 'Borrowed', '', '2025-10-03 12:47:58', '2025-10-05 03:19:14', NULL, NULL, NULL);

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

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
  `grade_level` enum('K-12','TED','All','') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `event_type` enum('Academic','Non-academic','','') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp(),
  `image` text NOT NULL,
  `status` enum('Upcoming','Ongoing','Completed','') NOT NULL,
  `extras` text DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `department` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `program` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `event`
--

INSERT INTO `event` (`id`, `name`, `description`, `date`, `date_from`, `date_to`, `start_time`, `grade_level`, `event_type`, `created_at`, `updated_at`, `image`, `status`, `extras`, `end_time`, `department`, `program`) VALUES
(1, 'capstone', 'checking', '0000-00-00', '2025-09-29', '2025-09-30', '07:30', 'All', 'Academic', '2025-09-29 13:39:55', '2025-08-18 10:58:26', '../uploads/events/1.png', 'Ongoing', '{\"card_subtitle\":\"capstone\",\"cta_text\":\"learn more\",\"cta_link\":\"https:\\/\\/dota2lounge.com\\/mybets\\/\",\"location\":\"FEU Roosevelt Marikina\",\"organizer\":\"BSIT 4-1\",\"speakers\":\"james leano\",\"highlights\":\"checking\",\"card_image\":\"..\\/uploads\\/events\\/1_card.jpg\",\"banner_image\":\"..\\/uploads\\/events\\/1_banner.png\"}', '11:30:00', 'all', 'all'),
(3, 'SINAG TAMARAW', 'game', '0000-00-00', '2025-09-08', '2025-09-12', '08:30', 'All', 'Non-academic', '2025-09-02 03:55:27', '2025-08-18 13:21:25', '3.jpg', 'Upcoming', NULL, NULL, NULL, NULL),
(6, 'TRIAL', 'try', '0000-00-00', '2025-09-18', '2025-09-22', '07:00', 'All', 'Non-academic', '2025-09-27 07:46:13', '2025-09-02 03:56:24', '6.jpg', 'Upcoming', '{\"card_subtitle\":\"trial\",\"cta_text\":\"learn more...\",\"cta_link\":\"https:\\/\\/dota2lounge.com\\/mybets\\/\",\"location\":\"FEU Roosevelt Marikina\",\"organizer\":\"ACES\",\"speakers\":\"james Leano\",\"highlights\":\"- test\\r\\n-test\\r\\n-test\",\"card_image\":\"..\\/uploads\\/events\\/6_card.png\",\"banner_image\":\"..\\/uploads\\/events\\/6_banner.png\"}', '17:00:00', NULL, NULL),
(7, 'try', 'what is this', '0000-00-00', '2025-09-19', '2025-09-22', '07:00', 'All', 'Non-academic', '2025-09-27 07:46:13', '2025-09-17 13:47:57', '7.jpg', 'Upcoming', '{\"card_subtitle\":\"trial\",\"cta_text\":\"learn more\",\"cta_link\":\"https:\\/\\/dota2lounge.com\\/mybets\\/\",\"location\":\"FEU Roosevelt Marikina\",\"organizer\":\"ACES\",\"speakers\":\"secret\",\"highlights\":\"-try\",\"card_image\":\"..\\/uploads\\/events\\/7_card.png\",\"banner_image\":\"..\\/uploads\\/events\\/7_banner.png\"}', '17:00:00', NULL, NULL),
(9, 'title', 'description', '0000-00-00', '2025-10-02', '2025-10-05', '07:30', 'All', 'Non-academic', '2025-10-05 03:55:44', '2025-09-27 05:23:20', '../uploads/events/9.jpg', 'Ongoing', '{\"card_subtitle\":\"testing lang tol\",\"cta_text\":\"tignan\",\"cta_link\":\"\",\"location\":\"location\",\"organizer\":\"organizer\",\"speakers\":\"speakers, guests\",\"highlights\":\"highlights, notes\",\"card_image\":\"..\\/uploads\\/events\\/9_card.jpg\",\"banner_image\":\"..\\/uploads\\/events\\/9_banner.jpg\"}', '12:00:00', 'all', 'all'),
(10, 'tetst', 'test', '0000-00-00', '2025-09-27', '2025-09-28', '15:30', 'All', 'Academic', '2025-09-27 07:46:13', '2025-09-27 05:54:23', '10.png', 'Upcoming', '{\"card_subtitle\":\"short sub\",\"cta_text\":\"cta button text\",\"cta_link\":\"https:\\/\\/sulasok.tv\",\"location\":\"location\",\"organizer\":\"organizer\",\"speakers\":\"maam gabion, galahad, sir jerick\",\"highlights\":\"maangas dito sali na kayo\",\"card_image\":\"..\\/uploads\\/events\\/10_card.png\",\"banner_image\":\"..\\/uploads\\/events\\/10_banner.png\"}', '16:30:00', NULL, NULL),
(11, 'it', 'test', '0000-00-00', '2025-10-01', '2025-10-02', '07:00', 'All', 'Academic', '2025-10-01 14:35:35', '2025-10-01 14:14:06', '../uploads/events/11.png', 'Ongoing', '{\"card_subtitle\":\"test\",\"cta_text\":\"learn more\",\"cta_link\":\"\",\"location\":\"FEU Roosevelt Marikina\",\"organizer\":\"ACES\",\"speakers\":\"test\",\"highlights\":\"test\",\"card_image\":null,\"banner_image\":\"..\\/uploads\\/events\\/11_banner.jpg\"}', '17:00:00', 'TED', 'BSIT'),
(12, 'mma', 'test', '0000-00-00', '2025-10-01', '2025-10-02', '07:00', 'All', 'Academic', '2025-10-02 00:38:12', '2025-10-01 14:15:45', '../uploads/events/12.jpg', 'Ongoing', '{\"card_subtitle\":\"trial\",\"cta_text\":\"learn more\",\"cta_link\":\"\",\"location\":\"FEU Roosevelt Marikina\",\"organizer\":\"organizer\",\"speakers\":\"fdsdsaf\",\"highlights\":\"fdsadsf\",\"card_image\":null,\"banner_image\":null}', '17:00:00', 'TED', 'BMMA'),
(13, 'sinag tamaraw', 'testes', '0000-00-00', '2025-04-10', '2025-04-10', '08:30', 'All', 'Non-academic', '2025-10-02 00:53:46', '2025-10-02 00:53:46', '../uploads/events/13.jpeg', 'Completed', '{\"card_subtitle\":\"LF love\",\"cta_text\":\"learn more\",\"cta_link\":\"https:\\/\\/feuroosevelt.instructure.com\",\"location\":\"South\",\"organizer\":\"ACES\",\"speakers\":\"galahad, cloudy, chief tatamo\",\"highlights\":\"highlights\",\"card_image\":\"..\\/uploads\\/events\\/13_card.png\",\"banner_image\":\"..\\/uploads\\/events\\/13_banner.png\"}', '12:00:00', 'all', 'all'),
(14, 'SINAG TAM', 'test', '0000-00-00', '2025-10-04', '2025-10-04', '07:30', 'All', 'Non-academic', '2025-10-02 00:56:53', '2025-10-02 00:55:30', '../uploads/events/14.jpeg', 'Upcoming', '{\"card_subtitle\":\"LF love\",\"cta_text\":\"learn more\",\"cta_link\":\"https:\\/\\/feuroosevelt.instructure.com\",\"location\":\"South\",\"organizer\":\"ACES\",\"speakers\":\"galahad\",\"highlights\":\"teka\",\"card_image\":null,\"banner_image\":null}', '12:00:00', 'all', 'all'),
(15, 'SYSTEM AD', 'SIR Q', '0000-00-00', '2025-10-02', '2025-10-02', '13:28', '', 'Academic', '2025-10-02 05:30:10', '2025-10-02 05:30:10', '', 'Upcoming', '{\"card_subtitle\":\"\",\"cta_text\":\"\",\"cta_link\":\"\",\"location\":\"construction site\",\"organizer\":\"IT\",\"speakers\":\"MEEE\",\"highlights\":\"\",\"card_image\":null,\"banner_image\":null}', '13:33:00', 'Elementary', 'all'),
(16, 'TEST', 'TEST', '0000-00-00', '2025-10-05', '2025-10-05', '11:21', 'All', 'Non-academic', '2025-10-05 03:57:28', '2025-10-05 03:57:28', '', 'Upcoming', '{\"card_subtitle\":\"\",\"cta_text\":\"\",\"cta_link\":\"\",\"location\":\"SDFGDSG\",\"organizer\":\"SDGFFDSGFD\",\"speakers\":\"SGF\",\"highlights\":\"FDSGG\",\"card_image\":null,\"banner_image\":null}', '12:00:00', 'all', 'all');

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `event_equipment`
--

INSERT INTO `event_equipment` (`id`, `event_id`, `equipment_id`, `quantity`, `created_at`) VALUES
(4, 6, 9, 1, '2025-09-17 13:43:19'),
(9, 16, 25, 1, '2025-10-05 03:57:28');

-- --------------------------------------------------------

--
-- Table structure for table `event_facilities`
--

CREATE TABLE `event_facilities` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `event_facilities`
--

INSERT INTO `event_facilities` (`id`, `event_id`, `facility_id`, `created_at`) VALUES
(3, 6, 1, '2025-09-17 13:43:19'),
(4, 7, 9, '2025-09-17 13:47:57'),
(10, 16, 5, '2025-10-05 03:57:28');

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `facilities`
--

INSERT INTO `facilities` (`id`, `name`, `description`, `capacity`, `image`, `floor`, `type`, `created_at`) VALUES
(1, 'Campus Gymnasium', 'Field (Ground Level). Features: Stage, Bleachers, Full Basketball Court', 500, '689d3d5f2588d.jpg', 'Field', 'Advanced', ''),
(3, 'Computer Laboratory', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit.', 30, '689d89fce6dd2.jpg', '4th Floor', 'Advanced', ''),
(4, 'Science Laboratory', '', 35, '689ec6a64e5f5.jpg', 'Floor 5', 'Advanced', ''),
(5, 'Library', '', 100, '1756520455_Libraries_inside.jpg', 'Ground Floor', 'Advanced', ''),
(9, 'Consultation Room', '', 10, '68a436d5c9ea3.jpg', 'Floor 6', 'Advanced', ''),
(10, 'Room 201', '', 30, 'default.jpg', 'Floor 2', 'Advanced', '2025-09-29 17:12:52'),
(11, 'Room 202', '', 30, 'default.jpg', 'Floor 2', 'Advanced', '2025-09-29 17:12:52'),
(12, 'Room 203', '', 30, 'default.jpg', 'Floor 2', 'Advanced', '2025-09-29 17:12:52'),
(13, 'Room 204', '', 30, 'default.jpg', 'Floor 2', 'Advanced', '2025-09-29 17:12:52'),
(14, 'Room 205', '', 30, 'default.jpg', 'Floor 2', 'Advanced', '2025-09-29 17:12:52'),
(15, 'Room 206', '', 30, 'default.jpg', 'Floor 2', 'Advanced', '2025-09-29 17:12:52'),
(16, 'Room 207', '', 30, 'default.jpg', 'Floor 2', 'Advanced', '2025-09-29 17:12:52'),
(17, 'Room 208', '', 30, 'default.jpg', 'Floor 2', 'Advanced', '2025-09-29 17:12:52'),
(18, 'Lobby 2F', '', 50, 'default.jpg', 'Floor 2', 'Advanced', '2025-09-29 17:12:52'),
(19, 'Room 301', '', 30, 'default.jpg', 'Floor 3', 'Advanced', '2025-09-29 17:12:52'),
(20, 'Room 302', '', 30, 'default.jpg', 'Floor 3', 'Advanced', '2025-09-29 17:12:52'),
(21, 'Room 303', '', 30, 'default.jpg', 'Floor 3', 'Advanced', '2025-09-29 17:12:52'),
(22, 'Room 304', '', 30, 'default.jpg', 'Floor 3', 'Advanced', '2025-09-29 17:12:52'),
(23, 'Room 305', '', 30, 'default.jpg', 'Floor 3', 'Advanced', '2025-09-29 17:12:52'),
(24, 'Room 306', '', 30, 'default.jpg', 'Floor 3', 'Advanced', '2025-09-29 17:12:52'),
(25, 'Room 307', '', 30, 'default.jpg', 'Floor 3', 'Advanced', '2025-09-29 17:12:52'),
(26, 'Room 308', '', 30, 'default.jpg', 'Floor 3', 'Advanced', '2025-09-29 17:12:52'),
(27, 'Room 309 - Assembly Hall', '', 150, 'default.jpg', 'Floor 3', 'Advanced', '2025-09-29 17:12:52'),
(28, 'Lobby 3F', '', 50, 'default.jpg', 'Floor 3', 'Advanced', '2025-09-29 17:12:52'),
(29, 'Room 401', '', 30, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:52'),
(30, 'Room 402', '', 30, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:52'),
(31, 'Room 403', '', 30, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:52'),
(32, 'Room 404', '', 30, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:52'),
(33, 'Room 405', '', 30, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:52'),
(34, 'Room 406', '', 30, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:52'),
(35, 'Room 407', '', 30, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:52'),
(36, 'Room 402 - Computer Lab', '', 40, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:53'),
(37, 'Room 403 - Computer Lab', '', 40, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:53'),
(38, 'Room 407 - Computer Lab', '', 40, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:53'),
(39, 'Lobby 4F', '', 50, 'default.jpg', 'Floor 4', 'Advanced', '2025-09-29 17:12:53'),
(40, 'Room 501', '', 30, 'default.jpg', 'Floor 5', 'Advanced', '2025-09-29 17:12:53'),
(41, 'Room 502', '', 30, 'default.jpg', 'Floor 5', 'Advanced', '2025-09-29 17:12:53'),
(42, 'Room 503', '', 30, 'default.jpg', 'Floor 5', 'Advanced', '2025-09-29 17:12:53'),
(43, 'Room 504', '', 30, 'default.jpg', 'Floor 5', 'Advanced', '2025-09-29 17:12:53'),
(44, 'Room 505', '', 30, 'default.jpg', 'Floor 5', 'Advanced', '2025-09-29 17:12:53'),
(45, 'Room 506', '', 30, 'default.jpg', 'Floor 5', 'Advanced', '2025-09-29 17:12:53'),
(46, 'Room 507', '', 30, 'default.jpg', 'Floor 5', 'Advanced', '2025-09-29 17:12:53'),
(47, 'Room 508', '', 30, 'default.jpg', 'Floor 5', 'Advanced', '2025-09-29 17:12:53'),
(48, 'Lobby 5F', '', 50, 'default.jpg', 'Floor 5', 'Advanced', '2025-09-29 17:12:53'),
(49, 'Room 601', '', 30, 'default.jpg', 'Floor 6', 'Advanced', '2025-09-29 17:12:53'),
(50, 'Room 602', '', 30, 'default.jpg', 'Floor 6', 'Advanced', '2025-09-29 17:12:53'),
(51, 'Room 603', '', 30, 'default.jpg', 'Floor 6', 'Advanced', '2025-09-29 17:12:53'),
(52, 'Room 604', '', 30, 'default.jpg', 'Floor 6', 'Advanced', '2025-09-29 17:12:53'),
(53, 'Room 605', '', 30, 'default.jpg', 'Floor 6', 'Advanced', '2025-09-29 17:12:53'),
(54, 'Room 606', '', 30, 'default.jpg', 'Floor 6', 'Advanced', '2025-09-29 17:12:53'),
(55, 'Room 607', '', 30, 'default.jpg', 'Floor 6', 'Advanced', '2025-09-29 17:12:53'),
(56, 'Room 608', '', 30, 'default.jpg', 'Floor 6', 'Advanced', '2025-09-29 17:12:53'),
(57, 'Lobby 6F', '', 50, 'default.jpg', 'Floor 6', 'Advanced', '2025-09-29 17:12:53'),
(58, 'Dance Room', '', 40, 'default.jpg', 'Old Building - Floor 1', 'Advanced', '2025-09-29 17:12:53'),
(59, 'Drawing Room', '', 30, 'default.jpg', 'Old Building - Floor 1', 'Advanced', '2025-09-29 17:12:53'),
(60, 'Music Room', '', 25, 'default.jpg', 'Old Building - Floor 1', 'Advanced', '2025-09-29 17:12:53'),
(61, 'Room 401 - Assembly Hall', '', 200, 'default.jpg', 'Old Building - Floor 4', 'Advanced', '2025-09-29 17:12:53'),
(62, 'Science Laboratory (Old Building)', '', 35, 'default.jpg', 'Old Building - Floor 4', 'Advanced', '2025-09-29 17:12:53'),
(63, 'Mac Computer Lab', '', 35, 'default.jpg', 'Old Building - Floor 4', 'Advanced', '2025-09-29 17:12:53'),
(64, 'Quadrangle', '', 300, 'default.jpg', 'Outdoor', 'Advanced', '2025-09-29 17:12:53');

-- --------------------------------------------------------

--
-- Table structure for table `facility_bookings`
--

CREATE TABLE `facility_bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `event_id` int(11) DEFAULT NULL,
  `facility_id` int(11) NOT NULL,
  `booked_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `booking_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `end_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('Pending','Approved','Rejected','Cancelled') DEFAULT 'Pending',
  `approved_at` datetime DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `faculty_id` int(11) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `note` varchar(255) NOT NULL,
  `faculty_approved` enum('Yes','No','','') NOT NULL,
  `rejection_reason` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `cancellation_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `facility_bookings`
--

INSERT INTO `facility_bookings` (`id`, `user_id`, `event_id`, `facility_id`, `booked_date`, `booking_date`, `from_date`, `to_date`, `end_date`, `start_time`, `end_time`, `status`, `approved_at`, `returned_at`, `faculty_id`, `purpose`, `note`, `faculty_approved`, `rejection_reason`, `created_at`, `cancellation_reason`) VALUES
(1, 23, NULL, 5, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-03', '2025-09-03', '0000-00-00', '13:00:00', '15:00:00', '', NULL, NULL, 0, 'Meeting', '', 'Yes', '', '2025-09-27 19:36:28', NULL),
(2, 23, NULL, 1, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-05', '2025-09-05', '0000-00-00', '07:00:00', '11:00:00', '', NULL, NULL, 0, 'qwertyuiop', '', 'Yes', '', '2025-09-27 19:36:28', NULL),
(3, 23, NULL, 9, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-03', '2025-09-03', '0000-00-00', '10:00:00', '12:00:00', '', NULL, NULL, 0, 'qwertyuiop', '', 'Yes', '', '2025-09-27 19:36:28', NULL),
(4, 12, NULL, 1, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-04', '2025-09-04', '0000-00-00', '07:00:00', '09:00:00', '', NULL, NULL, 24, 'qwertyuiop', '', 'No', '', '2025-09-27 19:36:28', NULL),
(5, 12, NULL, 3, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-06', '2025-09-06', '0000-00-00', '08:00:00', '11:30:00', '', NULL, NULL, 23, 'qwertyuiop', '', 'No', '', '2025-09-27 19:36:28', NULL),
(6, 12, NULL, 1, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-05', '2025-09-05', '0000-00-00', '13:00:00', '15:00:00', '', NULL, NULL, 24, 'qwertyuiop', '', 'No', '', '2025-09-27 19:36:28', NULL),
(7, 12, NULL, 3, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-05', '2025-09-05', '0000-00-00', '07:00:00', '09:00:00', '', NULL, NULL, 23, 'asdfghjkl', '', 'No', '', '2025-09-27 19:36:28', NULL),
(8, 12, NULL, 5, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-02', '2025-09-02', '0000-00-00', '10:00:00', '11:30:00', '', NULL, NULL, 23, 'qwertyuiop', '', 'No', '', '2025-09-27 19:36:28', NULL),
(9, 12, NULL, 4, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-04', '2025-09-04', '0000-00-00', '13:00:00', '15:00:00', '', NULL, NULL, 23, 'qwertyuiop', '', 'No', '', '2025-09-27 19:36:28', NULL),
(10, 23, NULL, 9, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-02', '2025-09-02', '0000-00-00', '07:00:00', '09:30:00', '', NULL, NULL, 0, 'asdfghjkl', '', 'Yes', '', '2025-09-27 19:36:28', NULL),
(11, 23, NULL, 5, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-05', '2025-09-06', '0000-00-00', '00:00:00', '00:00:00', '', NULL, NULL, 0, 'qwertyuiop', '', 'Yes', '', '2025-09-27 19:36:28', NULL),
(12, 23, NULL, 5, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-05', '2025-09-05', '0000-00-00', '09:00:00', '10:00:00', '', NULL, NULL, 0, 'qwertyuiop', '', 'Yes', '', '2025-09-27 19:36:28', NULL),
(13, 34, NULL, 3, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-07', '2025-09-07', '0000-00-00', '07:00:00', '11:00:00', '', NULL, NULL, 31, 'testing', '', 'Yes', '', '2025-09-27 19:36:28', NULL),
(14, 34, NULL, 9, '2025-09-25 17:52:51', '2025-09-25 17:52:51', '2025-09-24', '2025-09-24', '0000-00-00', '07:30:00', '10:00:00', 'Rejected', NULL, NULL, 31, 'test 1', '', 'No', 'test', '2025-09-25 17:52:51', NULL),
(15, 31, NULL, 1, '2025-09-27 19:36:28', '2025-09-27 19:36:28', '2025-09-27', '2025-09-27', '0000-00-00', '07:00:00', '11:00:00', '', '2025-09-26 00:38:17', NULL, 0, 'test', '', 'Yes', '', '2025-09-27 19:36:28', NULL),
(16, 34, NULL, 1, '2025-10-01 13:07:24', '2025-10-01 13:07:24', '2025-09-30', '2025-09-30', '0000-00-00', '07:30:00', '10:00:00', 'Cancelled', NULL, NULL, 31, 'TEST 1', '', 'No', '', '2025-10-01 13:07:24', 'Cancelled by student'),
(17, 34, NULL, 28, '2025-09-30 03:02:47', '2025-09-30 03:02:47', '2025-10-01', '2025-10-01', '0000-00-00', '13:00:00', '15:00:00', 'Cancelled', NULL, NULL, 31, 'TEST 1', '', 'No', '', '2025-09-30 03:02:47', 'Cancelled by student'),
(18, 35, NULL, 1, '2025-09-30 03:02:34', '2025-09-30 03:02:34', '2025-09-30', '2025-09-30', '0000-00-00', '11:00:00', '12:00:00', 'Cancelled', NULL, NULL, 31, 'training', '', 'No', '', '2025-09-30 03:02:34', 'Cancelled by student'),
(19, 34, NULL, 60, '2025-09-30 03:07:33', '2025-09-30 03:07:33', '2025-10-01', '2025-10-01', '0000-00-00', '13:30:00', '17:00:00', 'Cancelled', NULL, NULL, 31, 'test 1', '', 'No', '', '2025-09-30 03:07:33', 'Cancelled by student'),
(20, 35, NULL, 3, '2025-10-01 13:41:27', '2025-10-01 13:41:27', '2025-10-03', '2025-10-03', '0000-00-00', '12:00:00', '16:00:00', '', NULL, NULL, 31, 'study :)', '', 'Yes', '', '2025-10-01 13:41:27', NULL),
(21, 34, NULL, 1, '2025-10-01 13:46:01', '2025-10-01 13:46:01', '2025-10-02', '2025-10-02', '0000-00-00', '08:00:00', '12:00:00', 'Rejected', NULL, NULL, 31, 'TRAINING', '', 'No', 'test', '2025-10-01 13:46:01', NULL),
(22, 34, NULL, 3, '2025-10-01 13:45:53', '2025-10-01 13:45:53', '2025-10-01', '2025-10-01', '0000-00-00', '08:00:00', '12:00:00', 'Rejected', NULL, NULL, 31, 'EXAM', '', 'No', 'test', '2025-10-01 13:45:53', NULL),
(23, 37, NULL, 58, '2025-10-01 17:06:53', '2025-10-01 17:06:53', '2025-10-02', '2025-10-02', '0000-00-00', '07:30:00', '10:00:00', '', '2025-10-01 13:55:32', NULL, 31, 'test 1', '', 'Yes', '', '2025-10-01 17:06:53', NULL),
(24, 34, NULL, 3, '2025-10-01 17:06:53', '2025-10-01 17:06:53', '2025-10-05', '2025-10-05', '0000-00-00', '08:00:00', '12:00:00', '', '2025-10-01 13:55:17', NULL, 31, 'exam', '', 'Yes', '', '2025-10-01 17:06:53', NULL),
(26, 33, NULL, 1, '2025-10-01 14:49:50', '2025-10-01 14:49:50', '2025-10-02', '2025-10-02', '0000-00-00', '07:30:00', '10:00:00', 'Cancelled', NULL, NULL, 0, 'std 4', '', 'Yes', '', '2025-10-01 14:49:50', 'Cancelled by faculty'),
(27, 37, NULL, 1, '2025-10-01 14:49:44', '2025-10-01 14:49:44', '2025-10-02', '2025-10-02', '0000-00-00', '13:00:00', '15:00:00', 'Cancelled', NULL, NULL, 33, 'Std 4', '', 'Yes', '', '2025-10-01 14:49:44', 'Cancelled by student'),
(28, 31, NULL, 9, '2025-10-01 17:10:04', '2025-10-01 17:10:04', '2025-10-03', '2025-10-03', '0000-00-00', '07:30:00', '15:30:00', '', '2025-10-01 17:10:01', NULL, 0, 'test', '', 'Yes', '', '2025-10-01 17:10:04', NULL),
(29, 31, NULL, 1, '2025-10-02 00:16:13', '2025-10-02 00:16:13', '2025-10-03', '2025-10-03', '0000-00-00', '07:30:00', '10:00:00', '', NULL, NULL, 0, 'test', '', 'Yes', '', '2025-10-02 00:16:13', NULL),
(30, 31, NULL, 1, '2025-10-03 02:33:03', '2025-10-03 02:33:03', '2025-10-10', '2025-10-10', '0000-00-00', '05:05:00', '12:05:00', 'Rejected', NULL, NULL, 0, 'assada', '', 'Yes', '', '2025-10-03 02:33:03', NULL),
(32, 34, NULL, 1, '2025-10-05 03:19:14', '2025-10-05 03:19:14', '2025-10-04', '2025-10-04', '0000-00-00', '07:30:00', '08:00:00', '', '2025-10-03 12:49:35', NULL, 31, 'test', '', 'Yes', '', '2025-10-05 03:19:14', NULL),
(33, 31, NULL, 1, '2025-10-07 07:29:27', '2025-10-07 07:29:27', '2025-10-07', '2025-10-07', '0000-00-00', '07:30:00', '08:00:00', '', '2025-10-06 17:04:31', NULL, 0, 'test', '', 'Yes', '', '2025-10-07 07:29:27', NULL);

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `maintenance_logs`
--

INSERT INTO `maintenance_logs` (`id`, `equipment_id`, `admin_id`, `action`, `old_status`, `new_status`, `notes`, `created_at`, `ip_address`, `user_agent`) VALUES
(1, 9, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57', NULL, NULL),
(3, 11, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57', NULL, NULL),
(4, 12, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57', NULL, NULL),
(5, 13, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57', NULL, NULL),
(6, 14, 14, 'Bulk Status Update', 'Damaged', 'Returned', '', '2025-09-11 16:54:57', NULL, NULL),
(7, 9, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24', NULL, NULL),
(9, 11, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24', NULL, NULL),
(10, 12, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24', NULL, NULL),
(11, 13, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24', NULL, NULL),
(12, 14, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-11 16:55:24', NULL, NULL),
(13, 9, 14, 'Bulk Status Update', '', 'Damaged', 'try', '2025-09-14 06:33:34', NULL, NULL),
(14, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:36', NULL, NULL),
(15, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:38', NULL, NULL),
(16, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:38', NULL, NULL),
(17, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:38', NULL, NULL),
(18, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:40', NULL, NULL),
(19, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:40', NULL, NULL),
(20, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:40', NULL, NULL),
(21, 9, 14, 'Bulk Status Update', 'Damaged', 'Damaged', 'try', '2025-09-14 06:33:40', NULL, NULL),
(22, 9, 14, 'Bulk Status Update', 'Damaged', 'Lost', 'try', '2025-09-14 06:35:48', NULL, NULL),
(23, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 06:35:49', NULL, NULL),
(24, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 06:35:50', NULL, NULL),
(25, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 06:35:50', NULL, NULL),
(26, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 06:35:50', NULL, NULL),
(27, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 06:35:50', NULL, NULL),
(28, 12, 14, 'Status Update', '', 'Damaged', 'try', '2025-09-14 06:41:05', NULL, NULL),
(29, 9, 14, 'Bulk Status Update', 'Lost', '', 'try', '2025-09-14 06:44:19', NULL, NULL),
(30, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:20', NULL, NULL),
(31, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:20', NULL, NULL),
(32, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:20', NULL, NULL),
(33, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:21', NULL, NULL),
(34, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:21', NULL, NULL),
(35, 9, 14, 'Bulk Status Update', '', '', 'try', '2025-09-14 06:44:21', NULL, NULL),
(37, 11, 14, 'Status Update', '', 'Lost', '', '2025-09-14 06:52:47', NULL, NULL),
(38, 12, 14, 'Status Update', 'Damaged', '', '', '2025-09-14 06:54:29', NULL, NULL),
(39, 9, 14, 'Bulk Status Update', '', 'Overdue', '', '2025-09-14 06:55:03', NULL, NULL),
(40, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:04', NULL, NULL),
(41, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:04', NULL, NULL),
(42, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:04', NULL, NULL),
(43, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:04', NULL, NULL),
(44, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:04', NULL, NULL),
(45, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:05', NULL, NULL),
(46, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', '', '2025-09-14 06:55:05', NULL, NULL),
(47, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:06', NULL, NULL),
(48, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:06', NULL, NULL),
(49, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:06', NULL, NULL),
(50, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:07', NULL, NULL),
(51, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:07', NULL, NULL),
(52, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:07', NULL, NULL),
(53, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:07', NULL, NULL),
(54, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:07', NULL, NULL),
(55, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:08', NULL, NULL),
(56, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:08', NULL, NULL),
(57, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:08', NULL, NULL),
(58, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:08', NULL, NULL),
(59, 9, 14, 'Bulk Status Update', 'Overdue', 'Overdue', 'try', '2025-09-14 06:55:08', NULL, NULL),
(60, 13, 14, 'Status Update', '', 'Damaged', '', '2025-09-14 07:14:55', NULL, NULL),
(61, 9, 14, 'Bulk Status Update', 'Overdue', 'Lost', '', '2025-09-14 07:16:03', NULL, NULL),
(62, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:05', NULL, NULL),
(63, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:06', NULL, NULL),
(64, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:06', NULL, NULL),
(65, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:06', NULL, NULL),
(66, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:07', NULL, NULL),
(67, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:07', NULL, NULL),
(68, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:08', NULL, NULL),
(69, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:08', NULL, NULL),
(70, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:08', NULL, NULL),
(71, 9, 14, 'Bulk Status Update', 'Lost', 'Lost', 'try', '2025-09-14 07:16:08', NULL, NULL),
(73, 13, 16, 'Status Update', 'Damaged', 'Lost', '', '2025-09-14 08:02:50', NULL, NULL),
(75, 13, 16, 'Status Update', 'Lost', '', '', '2025-09-14 08:03:12', NULL, NULL),
(76, 11, 16, 'Status Update', 'Lost', 'Damaged', '', '2025-09-14 08:03:14', NULL, NULL),
(77, 11, 16, 'Status Update', 'Damaged', '', '', '2025-09-14 08:03:23', NULL, NULL),
(78, 9, 16, 'Status Update', 'Lost', '', '', '2025-09-14 08:03:25', NULL, NULL),
(80, 12, 16, 'Status Update', '', 'Damaged', '', '2025-09-14 08:03:52', NULL, NULL),
(81, 11, 16, 'Status Update', '', 'Returned', '', '2025-09-14 08:03:59', NULL, NULL),
(86, 12, 14, 'Status Update', 'Damaged', 'Lost', '', '2025-09-14 08:14:21', NULL, NULL),
(88, 14, 14, 'Status Update', '', '', '', '2025-09-14 08:14:36', NULL, NULL),
(90, 11, 14, 'Status Update', 'Returned', 'Damaged', '', '2025-09-14 08:18:50', NULL, NULL),
(92, 13, 16, 'Status Update', '', '', '', '2025-09-14 08:24:59', NULL, NULL),
(93, 12, 16, 'Status Update', 'Lost', '', '', '2025-09-14 08:25:30', NULL, NULL),
(94, 11, 16, 'Status Update', 'Damaged', '', '', '2025-09-14 08:25:39', NULL, NULL),
(97, 13, 16, 'Status Update', '', 'Returned', '', '2025-09-14 08:27:35', NULL, NULL),
(98, 11, 16, 'Status Update', '', 'Overdue', '', '2025-09-14 08:27:58', NULL, NULL),
(99, 9, 16, 'Bulk Status Update', '', 'Damaged', '', '2025-09-14 08:31:35', NULL, NULL),
(101, 11, 16, 'Bulk Status Update', 'Overdue', 'Damaged', '', '2025-09-14 08:31:35', NULL, NULL),
(102, 12, 16, 'Bulk Status Update', '', 'Damaged', '', '2025-09-14 08:31:35', NULL, NULL),
(103, 13, 16, 'Bulk Status Update', 'Returned', 'Damaged', '', '2025-09-14 08:31:35', NULL, NULL),
(104, 14, 16, 'Bulk Status Update', '', 'Damaged', '', '2025-09-14 08:31:35', NULL, NULL),
(105, 9, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49', NULL, NULL),
(107, 11, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49', NULL, NULL),
(108, 12, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49', NULL, NULL),
(109, 13, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49', NULL, NULL),
(110, 14, 16, 'Bulk Status Update', 'Damaged', '', '', '2025-09-14 08:31:49', NULL, NULL),
(112, 13, 14, 'Bulk Status Update', 'Lost', '', '', '2025-09-15 09:15:05', NULL, NULL),
(113, 14, 14, 'Bulk Status Update', '', '', '', '2025-09-15 09:15:05', NULL, NULL),
(114, 11, 14, 'Bulk Status Update', '', '', '', '2025-09-15 09:15:05', NULL, NULL),
(115, 12, 14, 'Bulk Status Update', '', '', '', '2025-09-15 09:15:05', NULL, NULL),
(116, 9, 14, 'Bulk Status Update', '', '', '', '2025-09-15 09:15:05', NULL, NULL),
(125, 13, 14, 'Status Update', '', '', '', '2025-09-25 17:29:36', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(126, 13, 14, 'Status Update', '', 'Returned', '', '2025-09-25 17:32:37', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(127, 13, 14, 'Bulk Status Update', 'Returned', '', '', '2025-09-25 17:35:56', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(130, 13, 14, 'Status Update', '', 'Damaged', 'test', '2025-09-25 17:42:46', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(131, 13, 14, 'Bulk Status Update', 'Damaged', '', '', '2025-09-25 17:43:14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(132, 13, 14, 'Status Update', '', 'Damaged', '', '2025-09-25 17:43:22', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(133, 13, 14, 'Bulk Status Update', 'Damaged', '', '', '2025-09-25 17:43:37', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(134, 13, 14, 'Bulk Status Update', 'Damaged', '', '', '2025-09-25 17:43:58', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(135, 13, 14, 'Status Update', '', 'Damaged', '', '2025-09-25 17:47:58', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(136, 13, 14, 'Bulk Status Update', 'Damaged', '', '', '2025-09-25 17:48:28', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(137, 13, 14, 'Status Update', '', 'Damaged', '', '2025-09-25 17:51:57', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(139, 13, 14, 'Status Update', 'Lost', 'Returned', 'cleaning', '2025-09-30 03:11:48', '175.176.21.133', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(140, 13, 14, 'Status Update', 'Damaged', '', 'w', '2025-09-30 03:14:10', '175.176.21.133', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(141, 13, 14, 'Status Update', 'Damaged', '', '', '2025-10-01 14:05:58', '136.158.11.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(142, 13, 14, 'Status Update', '', '', '', '2025-10-01 14:07:34', '136.158.11.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(143, 13, 14, 'Status Update', '', '', '', '2025-10-02 00:16:56', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(150, 19, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(151, 17, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(152, 16, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(153, 28, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(154, 37, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(155, 30, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(156, 22, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(157, 21, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(158, 13, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(159, 29, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(160, 36, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(161, 24, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(162, 23, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(163, 14, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(164, 38, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(165, 35, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(166, 25, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(167, 27, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(168, 11, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(169, 20, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(170, 15, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(171, 12, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(172, 26, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(173, 31, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(174, 32, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(175, 18, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(176, 9, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(177, 34, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(178, 33, 14, 'Bulk Status Update', '', '', '', '2025-10-03 03:18:05', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(179, 19, 14, 'Status Update', '', 'Damaged', '', '2025-10-03 05:05:19', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(180, 19, 14, 'Status Update', 'Damaged', 'Lost', '', '2025-10-03 05:05:29', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(181, 17, 14, 'Status Update', '', 'Lost', '', '2025-10-03 05:06:22', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(182, 19, 14, 'Bulk Status Update', 'Lost', '', '', '2025-10-03 05:07:08', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(183, 19, 14, 'Bulk Status Update', '', '', '', '2025-10-03 05:07:28', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(184, 19, 14, 'Bulk Status Update', '', '', '', '2025-10-03 05:07:32', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'),
(185, 17, 14, 'Bulk Status Update', '', '', '', '2025-10-03 05:07:32', '155.137.81.32', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36');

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `otps`
--

INSERT INTO `otps` (`id`, `user_id`, `email`, `otp`, `otp_hash`, `expires_at`, `created_at`, `used`, `attempts`, `max_attempts`, `ip_address`) VALUES
(152, 16, 'feuroosevelt.efms@gmail.com', '9ed1d484408ac62a44f955690dc6ee6726630c83b9ba7c6dd839332d0d45e191', NULL, '2025-09-30 03:59:01', '2025-09-30 03:54:01', 0, 0, 3, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `otp_rate_limits`
--

CREATE TABLE `otp_rate_limits` (
  `id` int(11) NOT NULL,
  `identifier` varchar(255) NOT NULL COMMENT 'Email or IP address',
  `type` enum('email','ip') DEFAULT 'email',
  `attempt_count` int(11) DEFAULT 1,
  `first_attempt_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_attempt_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `otp_rate_limits`
--

INSERT INTO `otp_rate_limits` (`id`, `identifier`, `type`, `attempt_count`, `first_attempt_at`, `last_attempt_at`) VALUES
(173, 'feur.admn3@gmail.com', 'email', 1, '2025-10-07 15:27:31', '2025-10-07 15:27:31'),
(174, '::1', 'ip', 1, '2025-10-07 15:27:56', '2025-10-07 15:27:56');

-- --------------------------------------------------------

--
-- Table structure for table `password_history`
--

CREATE TABLE `password_history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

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
(138, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-17 15:59:46'),
(139, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-20 11:36:25'),
(140, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-20 11:36:29'),
(141, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-20 11:40:27'),
(142, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-20 11:40:30'),
(143, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 05:33:45'),
(144, 14, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 05:33:50'),
(145, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 05:34:22'),
(146, 14, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 05:34:26'),
(147, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 05:35:43'),
(148, 34, '::1', 'otp_send_failed', 'Failed to send OTP email', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 05:35:48'),
(149, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 11:01:13'),
(150, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 11:01:18'),
(151, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 11:02:40'),
(152, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 11:02:43'),
(153, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 12:18:59'),
(154, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 12:19:03'),
(155, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 12:50:27'),
(156, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 12:50:30'),
(157, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 12:51:55'),
(158, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-22 12:51:58'),
(159, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 12:52:20'),
(160, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 12:52:25'),
(161, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 12:58:01'),
(162, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 12:58:04'),
(163, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 13:20:23'),
(164, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 13:20:27'),
(165, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 14:26:44'),
(166, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 14:26:48'),
(167, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 14:31:03'),
(168, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 14:31:07'),
(169, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 14:46:21'),
(170, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 14:46:25'),
(171, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 15:33:12'),
(172, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 15:33:16'),
(173, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 15:39:45'),
(174, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 15:39:48'),
(175, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 15:54:29'),
(176, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 15:54:32'),
(177, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 16:04:31'),
(178, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 16:04:35'),
(179, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 16:11:23'),
(180, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 16:11:27'),
(181, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 16:15:51'),
(182, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EFMS/login.php', 'info', '2025-09-23 16:15:54'),
(183, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:27:47'),
(184, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:27:51'),
(185, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:31:57'),
(186, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:32:01'),
(187, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:36:01'),
(188, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:36:05'),
(189, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:44:17'),
(190, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:44:22'),
(191, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:46:48'),
(192, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:46:51'),
(193, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:47:52'),
(194, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-24 05:47:56'),
(195, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 00:08:54'),
(196, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 00:08:59'),
(197, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 00:09:45'),
(198, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 00:09:49'),
(199, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 00:10:52'),
(200, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 00:10:56'),
(201, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/efms/login.php', 'info', '2025-09-25 00:14:27');
INSERT INTO `security_logs` (`id`, `user_id`, `ip_address`, `action`, `details`, `user_agent`, `referer`, `severity`, `created_at`) VALUES
(202, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/efms/login.php', 'info', '2025-09-25 00:14:31'),
(203, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 01:28:11'),
(204, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 01:28:16'),
(205, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 01:36:02'),
(206, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 01:36:07'),
(207, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/Efms/login.php', 'info', '2025-09-25 16:30:33'),
(208, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/Efms/login.php', 'info', '2025-09-25 16:30:36'),
(209, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/Efms/login.php', 'info', '2025-09-25 16:32:33'),
(210, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/Efms/login.php', 'info', '2025-09-25 16:32:36'),
(211, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/Efms/login.php', 'info', '2025-09-25 16:47:15'),
(212, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/Efms/login.php', 'info', '2025-09-25 16:47:19'),
(213, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/Efms/login.php', 'info', '2025-09-25 16:55:22'),
(214, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/Efms/login.php', 'info', '2025-09-25 16:55:25'),
(215, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/efms/login.php', 'info', '2025-09-25 19:23:42'),
(216, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/efms/login.php', 'info', '2025-09-25 19:23:46'),
(217, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/efms/login.php', 'info', '2025-09-25 20:04:04'),
(218, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/efms/login.php', 'info', '2025-09-25 20:04:08'),
(219, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 21:15:06'),
(220, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 21:15:10'),
(221, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 21:16:59'),
(222, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-25 21:17:03'),
(223, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-26 09:46:28'),
(224, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-26 09:46:32'),
(225, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-27 05:15:18'),
(226, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/EMFS/login.php', 'info', '2025-09-27 05:15:22'),
(227, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-27 05:16:40'),
(228, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-27 05:16:44'),
(229, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-27 05:24:40'),
(230, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/EMFS/login.php', 'info', '2025-09-27 05:24:44'),
(231, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-28 08:59:16'),
(232, 14, '::1', 'login_failed', 'Incorrect password (attempt 1) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-28 08:59:17'),
(233, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-28 08:59:25'),
(234, 14, '::1', 'login_failed', 'Incorrect password (attempt 2) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-28 08:59:25'),
(235, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-28 08:59:36'),
(236, 0, '::1', 'failed_attempts_cleared', 'Cleared 2 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-28 08:59:36'),
(237, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-28 08:59:40'),
(238, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-28 09:02:28'),
(239, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-28 09:02:33'),
(240, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-29 06:44:00'),
(241, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-29 06:44:05'),
(242, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/efms/login.php', 'info', '2025-09-29 10:50:42'),
(243, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'http://localhost/efms/login.php', 'info', '2025-09-29 10:50:46'),
(244, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-29 13:20:22'),
(245, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/efms/login.php', 'info', '2025-09-29 13:20:26'),
(246, 0, '175.176.44.20', 'login_attempt', '', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.0 Mobile/15E148 Safari/604.1', 'https://feurconnect.org/login.php', 'info', '2025-09-29 14:59:47'),
(247, 14, '175.176.44.20', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.0 Mobile/15E148 Safari/604.1', 'https://feurconnect.org/login.php', 'info', '2025-09-29 14:59:50'),
(248, 0, '112.210.251.30', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-29 15:03:28'),
(249, 14, '112.210.251.30', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-29 15:03:33'),
(250, 0, '180.191.162.33', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-29 15:19:32'),
(251, 14, '180.191.162.33', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-29 15:19:35'),
(252, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 00:22:53'),
(253, 14, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 00:22:57'),
(254, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:14:13'),
(255, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:14:22'),
(256, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:15:50'),
(257, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:16:21'),
(258, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:23:57'),
(259, 0, '175.176.43.105', 'invalid_input', 'Username or password validation failed [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:23:57'),
(260, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:24:04'),
(261, 0, '175.176.43.105', 'invalid_input', 'Username or password validation failed [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:24:04'),
(262, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:29:25'),
(263, 0, '175.176.43.105', 'failed_attempts_cleared', 'Cleared 2 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:29:25'),
(264, 14, '175.176.43.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:29:28'),
(265, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:58:28'),
(266, 14, '175.176.43.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:58:32'),
(267, 0, '175.176.35.152', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:59:14'),
(268, 31, '175.176.35.152', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 01:59:18'),
(269, 0, '175.176.35.152', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:00:50'),
(270, 34, '175.176.35.152', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:00:54'),
(271, 0, '175.176.35.152', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:02:34'),
(272, 31, '175.176.35.152', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:02:38'),
(273, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:04:04'),
(274, 34, '175.176.43.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:04:08'),
(275, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:04:56'),
(276, 31, '175.176.43.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:04:59'),
(277, 0, '175.176.21.133', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:08:37'),
(278, 32, '175.176.21.133', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:08:41'),
(279, 0, '175.176.21.133', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:19:02'),
(280, 35, '175.176.21.133', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:19:05'),
(281, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:27:09'),
(282, 16, '175.176.43.105', 'login_failed', 'Incorrect password (attempt 1) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:27:09'),
(283, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:27:26'),
(284, 0, '175.176.43.105', 'failed_attempts_cleared', 'Cleared 1 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:27:26'),
(285, 14, '175.176.43.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:27:29'),
(286, 0, '175.176.21.133', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:52:54'),
(287, 14, '175.176.21.133', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:52:58'),
(288, 0, '175.176.21.133', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:54:20'),
(289, 0, '175.176.21.133', 'login_failed', 'Username not found: R2033029805@feuroosevelt.edu.ph [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:54:20'),
(290, 0, '175.176.21.133', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:54:41'),
(291, 0, '175.176.21.133', 'failed_attempts_cleared', 'Cleared 1 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:54:41'),
(292, 34, '175.176.21.133', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:54:45'),
(293, 0, '175.176.21.133', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:55:01'),
(294, 35, '175.176.21.133', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 02:55:05'),
(295, 0, '175.176.21.133', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 03:00:58'),
(296, 31, '175.176.21.133', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 03:01:02'),
(297, 0, '175.176.21.133', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 03:09:12'),
(298, 14, '175.176.21.133', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 03:09:15'),
(299, 0, '175.176.21.133', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 03:48:58'),
(300, 31, '175.176.21.133', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 03:49:02'),
(301, 0, '175.176.21.133', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 03:54:01'),
(302, 16, '175.176.21.133', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/139.0.0.0 Safari/537.36 Edg/139.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-09-30 03:54:04'),
(303, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 04:16:40'),
(304, 34, '175.176.43.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 04:16:43'),
(305, 0, '175.176.43.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 04:32:34'),
(306, 14, '175.176.43.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 04:32:40'),
(307, 0, '136.158.11.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 05:53:20'),
(308, 0, '136.158.11.105', 'suspicious_timing', 'Form submitted too quickly or too slowly', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 05:53:20'),
(309, 0, '136.158.11.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 05:53:29'),
(310, 14, '136.158.11.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 05:53:32'),
(311, 0, '136.158.11.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 06:19:41'),
(312, 14, '136.158.11.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 06:19:45'),
(313, 0, '136.158.11.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 06:23:28'),
(314, 14, '136.158.11.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-09-30 06:23:32'),
(315, 0, '112.201.105.239', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:03:16'),
(316, 34, '112.201.105.239', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:03:20'),
(317, 0, '136.158.31.55', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:21:25'),
(318, 16, '136.158.31.55', 'login_failed', 'Incorrect password (attempt 2) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:21:25'),
(319, 0, '136.158.31.55', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:21:37'),
(320, 16, '136.158.31.55', 'login_failed', 'Incorrect password (attempt 3) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:21:37'),
(321, 0, '136.158.31.55', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:22:03'),
(322, 0, '136.158.31.55', 'failed_attempts_cleared', 'Cleared 2 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:22:03'),
(323, 14, '136.158.31.55', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:22:07'),
(324, 0, '136.158.11.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:25:23'),
(325, 0, '136.158.31.55', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:25:23'),
(326, 14, '136.158.11.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:25:26'),
(327, 31, '136.158.31.55', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:25:26'),
(328, 0, '112.210.251.30', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:40:12'),
(329, 34, '112.210.251.30', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:40:18'),
(330, 0, '112.210.251.30', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:40:31'),
(331, 37, '112.210.251.30', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:40:34'),
(332, 0, '112.210.251.30', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:43:13'),
(333, 33, '112.210.251.30', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:43:16'),
(334, 0, '112.201.105.239', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:56:08'),
(335, 14, '112.201.105.239', 'login_failed', 'Incorrect password (attempt 1) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:56:08'),
(336, 0, '112.201.105.239', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:56:19'),
(337, 0, '112.201.105.239', 'failed_attempts_cleared', 'Cleared 1 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:56:19'),
(338, 14, '112.201.105.239', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 13:56:22'),
(339, 0, '136.158.31.55', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 14:11:47'),
(340, 35, '136.158.31.55', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 14:11:50'),
(341, 0, '112.201.105.239', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 14:21:26'),
(342, 32, '112.201.105.239', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 14:21:30'),
(343, 0, '112.210.251.30', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-01 16:30:22'),
(344, 14, '112.210.251.30', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-01 16:30:25'),
(345, 0, '136.158.31.55', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-01 17:06:01'),
(346, 14, '136.158.31.55', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-01 17:06:05'),
(347, 0, '136.158.31.55', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 17:08:27'),
(348, 31, '136.158.31.55', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-01 17:08:31'),
(349, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 00:15:04'),
(350, 14, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 00:15:08'),
(351, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-02 00:19:05'),
(352, 31, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-02 00:19:09'),
(353, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 00:25:31'),
(354, 34, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 00:25:36'),
(355, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-02 00:45:53'),
(356, 14, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-02 00:45:57'),
(357, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 01:08:47'),
(358, 14, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 01:08:51'),
(359, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-02 01:10:10'),
(360, 34, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36 OPR/122.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-02 01:10:14'),
(361, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 01:10:44'),
(362, 14, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 01:10:47'),
(363, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 04:52:56'),
(364, 14, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 04:53:00'),
(365, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:04:07'),
(366, 34, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_3_2 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/140.0.7339.122 Mobile/15E148 Safari/604.1', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:04:11'),
(367, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:08:25'),
(368, 14, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:08:29'),
(369, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:10:05'),
(370, 14, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:10:09'),
(371, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:37:58'),
(372, 31, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:38:04'),
(373, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:39:01'),
(374, 14, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:39:04'),
(375, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:42:45'),
(376, 34, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 05:42:49'),
(377, 0, '136.158.31.134', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 12:59:27'),
(378, 14, '136.158.31.134', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 12:59:30'),
(379, 0, '136.158.31.134', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-02 15:26:15'),
(380, 14, '136.158.31.134', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-02 15:26:19'),
(381, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 23:58:57'),
(382, 14, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-02 23:59:01'),
(383, 0, '175.176.30.14', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-03 00:01:18'),
(384, 31, '175.176.30.14', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-03 00:01:22'),
(385, 0, '155.137.81.32', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-03 05:55:39'),
(386, 31, '155.137.81.32', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', 'https://feurconnect.org/login.php', 'info', '2025-10-03 05:55:43'),
(387, 0, '112.201.105.239', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-03 08:40:25'),
(388, 14, '112.201.105.239', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-03 08:40:29'),
(389, 0, '112.201.105.239', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-03 08:52:20'),
(390, 34, '112.201.105.239', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-03 08:52:23'),
(391, 0, '136.158.11.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-03 11:19:00'),
(392, 34, '136.158.11.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-03 11:19:04'),
(393, 0, '136.158.11.105', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-05 03:16:51');
INSERT INTO `security_logs` (`id`, `user_id`, `ip_address`, `action`, `details`, `user_agent`, `referer`, `severity`, `created_at`) VALUES
(394, 14, '136.158.11.105', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-05 03:16:55'),
(395, 0, '112.202.175.85', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-05 05:25:17'),
(396, 14, '112.202.175.85', 'login_failed', 'Incorrect password (attempt 1) [Cleared]', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-05 05:25:17'),
(397, 0, '112.202.175.85', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-05 05:25:28'),
(398, 0, '112.202.175.85', 'failed_attempts_cleared', 'Cleared 1 failed attempts', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-05 05:25:28'),
(399, 14, '112.202.175.85', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'https://feurconnect.org/login.php', 'info', '2025-10-05 05:25:31'),
(400, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'http://localhost/wat/login.php', 'info', '2025-10-06 07:59:10'),
(401, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'http://localhost/wat/login.php', 'info', '2025-10-06 07:59:13'),
(402, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/wat/login.php', 'info', '2025-10-06 08:40:52'),
(403, 31, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', 'http://localhost/wat/login.php', 'info', '2025-10-06 08:40:56'),
(404, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36 Edg/141.0.0.0', 'http://localhost/wat/login.php', 'info', '2025-10-06 08:42:53'),
(405, 34, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36 Edg/141.0.0.0', 'http://localhost/wat/login.php', 'info', '2025-10-06 08:42:56'),
(406, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'http://localhost/wat/login.php', 'info', '2025-10-06 14:00:36'),
(407, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'http://localhost/wat/login.php', 'info', '2025-10-06 14:00:39'),
(408, 0, '::1', 'login_attempt', '', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'http://localhost/wat/login.php', 'info', '2025-10-07 07:27:31'),
(409, 14, '::1', 'password_verified', 'Password verified, OTP sent - failed attempts cleared', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', 'http://localhost/wat/login.php', 'info', '2025-10-07 07:27:35');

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
  `department` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `program` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `grade_level` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `fullname`, `fname`, `mname`, `lname`, `email`, `department`, `program`, `grade_level`, `role`, `failed_attempts`, `account_status`, `created_at`, `last_activity`, `last_login`, `last_login_ip`, `last_failed_login`, `login_attempts_today`, `password_changed_at`, `account_locked_at`, `account_locked_reason`) VALUES
(14, 'A2023029003@feuroosevelt.edu.ph', '$2y$10$UjrTgQV5OfOB292asT.lN.ml/.3tgxuxNEfaWq7Z5i6l9Q5ahP.WW', 'James Leano', 'James', '', 'Leano', 'feur.admn3@gmail.com', '', '', '', 'admin', 0, 'active', '2025-08-19 00:28:38', '2025-10-07 15:27:56', NULL, NULL, '2025-10-05 05:25:17', 12, NULL, NULL, NULL),
(16, 'A2023029009@feuroosevelt.edu.ph', '$2y$10$rjxX9.MSpt1bVr0ww/6y1um3aIA/c2tW.jH3SQyY0343/O/xHnlUK', 'Carl Catucod', 'Carl', '', 'Catucod', 'feuroosevelt.efms@gmail.com', '', '', '', 'admin', 3, 'locked', '2025-08-19 03:48:42', '2025-09-14 16:23:21', NULL, NULL, '2025-10-01 13:21:37', 4, NULL, NULL, NULL),
(30, 'ansonjunio22@gmail.com', '$2y$10$RQn1LjypS2xsqc/aCmET2e/H/BDtgePiGk5.bco8.brI.c2HCnzfi', '', 'Anson', '', 'Junio', '', '', '', '', 'admin', 0, 'active', '2025-09-06 07:16:26', NULL, '2025-09-06 07:39:01', '::1', NULL, 2, NULL, NULL, NULL),
(31, 'F2023029805@feuroosevelt.edu.ph', '$2y$10$tJYXqtvs.ZhhSjQvb.jm0.LENbOAuf2FtznOMwc6MIkQaDliRWuE2', '', 'faculty 1', '', 'faculty1', 'efmstest.faculty@gmail.com', 'TED', 'BSIT', '', 'faculty', 0, 'active', '2025-09-06 07:17:37', '2025-10-06 16:41:08', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(32, 'F2023029810@feuroosevelt.edu.ph', '$2y$10$g.mY2WcymqdLzZaaMtwaVeKGFVXOxvwqp7LtVMFT6awyErcddXEse', '', 'faculty2', '', 'faculty2', 'efmstest.faculty@gmail.com', 'JHS', '', '', 'faculty', 0, 'active', '2025-09-06 07:18:06', '2025-10-01 14:22:09', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(33, 'F2023029815@feuroosevelt.edu.ph', '$2y$10$Ch3j2Ob3SD4bczLvWiQ7yeltVJfDdjuX7j2dGNoHgQO0tnwStz8IG', '', 'faculty3', '', 'faculty3', 'efmstest.faculty@gmail.com', 'SHS', 'STEM', 'Grade 11', 'faculty', 0, 'active', '2025-09-06 07:18:26', '2025-10-01 13:43:30', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(34, 'R2023029805@feuroosevelt.edu.ph', '$2y$10$p6fwm99DbSHut6lFo9paBuawl8ATQyUjyllkTn/JOWpD6f92LqurG', '', 'student1', '', 'student1', 'realcostacashout@gmail.com', 'TED', 'BSBA', 'Fourth Year', 'student', 0, 'active', '2025-09-06 07:18:56', '2025-10-06 16:43:17', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(35, 'R2023029810@feuroosevelt.edu.ph', '$2y$10$KJwCTk9H2wprcNLYCGeLBeQ..E/qqjsAh0qu8u6pMcMc3g/PveoEe', '', 'student2', '', 'student2', 'realcostacashout@gmail.com', 'TED', 'BMMA', 'Second Year', 'student', 0, 'active', '2025-09-06 07:19:39', '2025-10-01 14:12:43', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(36, 'R2023029815@feuroosevelt.edu.ph', '$2y$10$McXshaq.6OAIuoMHe/6VPu2qNsRTJ7Dp4mawotuFssAVh6o8oyBIC', '', 'student3', '', 'student3', 'realcostacashout@gmail.com', 'SHS', 'HUMSS', '', 'student', 0, 'active', '2025-09-06 07:20:01', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(37, 'R2023029820@feuroosevelt.edu.ph', '$2y$10$YIXddZkmuRrScJGCDsydsutyjM20hvxMvtNatWXTjLcvVBuJBa15S', '', 'student4', '', 'student4', 'realcostacashout@gmail.com', 'TED', 'BSIT', 'Third Year', 'student', 0, 'active', '2025-09-06 07:20:23', '2025-10-01 13:40:57', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(38, 'R2023029825@feuroosevelt.edu.ph', '$2y$10$Z9IDXJQWlwRMvI/DIPz9d.APfqbjPN749KVKP20ndha6CokeAJ.SC', '', 'student5', '', 'student5', 'realcostacashout@gmail.com', 'Elementary', '', 'Grade 3', 'student', 0, 'active', '2025-09-06 08:55:40', '2025-09-06 16:59:55', NULL, NULL, NULL, 0, NULL, NULL, NULL),
(39, 'F2023029820@feuroosevelt.edu.ph', '$2y$10$KLlXYiJSXF0yOr6rHUwQWO7bfrr9c9O/WdQ6qU7br50fV9/moKWKi', '', 'faculty4', '', 'faculty4', 'efmstest.faculty@gmail.com', '', '', '', 'faculty', 0, '', '2025-09-06 08:57:02', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(40, 'F2023029825@feuroosevelt.edu.ph', '$2y$10$qcYF.GtXJddJI/52qKzYMOB88inUkeXVsOvRRoSNKFjqh0FgPoZTW', '', 'faculty5', '', 'faculty5', 'efmstest.faculty@gmail.com', '', '', '', 'faculty', 0, '', '2025-09-06 08:57:31', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(43, 'A2021029003@feuroosevelt.edu.ph', '$2y$10$we3sJ8yE7q36Cr3gFs2WT.jRqrQ6j/htOn9HLgPhy1iqpQX8oRQE6', '', 'fdsafds', 'dsafds', 'dsafdsaf', '', 'TED', 'BSBA', 'Second Year', 'student', 0, 'active', '2025-09-25 19:20:48', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(44, 'F2021029854@feuroosevelt.edu.ph', '$2y$10$0fbPlD9Fk.sJ9S2EVn2Ybeusrm6PLXrxwJWCLdX5FS6pdGRoH68tW', '', 'dsdfsa', 'safs', 'safs', '', 'TED', 'BSIT', '', 'faculty', 0, '', '2025-09-25 19:38:14', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(60, 'R2022024671@feuroosevelt.edu.ph', '$2y$10$/IVLaPKP3tkvNlKs.w1fn.JxkjJnU2fGMmJb7Ybq8CPpo3UYmk9L.', '', 'Zack', 'Sese', 'Mejia', '', 'TED', 'BMMA', 'Third Year', 'student', 0, 'active', '2025-09-27 12:56:11', NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL);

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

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
(251, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-18 00:00:03'),
(252, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-20 19:36:42'),
(253, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-20 19:40:47'),
(254, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-22 19:01:35'),
(255, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-22 19:03:00'),
(256, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-22 20:19:44'),
(257, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-22 20:50:50'),
(258, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-22 20:52:11'),
(259, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 74', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', NULL, '2025-09-22 20:52:19'),
(260, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-23 20:52:47'),
(261, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-23 20:58:27'),
(262, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-23 21:20:45'),
(263, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 75', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', NULL, '2025-09-23 21:32:02'),
(264, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-23 22:27:22'),
(265, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-23 22:31:22'),
(266, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 78', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', NULL, '2025-09-23 22:31:34'),
(267, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 77', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', NULL, '2025-09-23 22:31:38'),
(268, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 76', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', NULL, '2025-09-23 22:31:41'),
(269, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-23 22:46:45'),
(270, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP verification failed: OTP has expired. Please request a new one.', NULL, NULL, NULL, NULL, '2025-09-23 23:39:30'),
(271, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-23 23:40:02'),
(272, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-23 23:56:46'),
(273, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-24 00:05:01'),
(274, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-24 00:11:43'),
(275, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-24 00:16:05'),
(276, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 81', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', NULL, '2025-09-24 00:16:20'),
(277, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Approved equipment booking ID 79', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36 Edg/140.0.0.0', NULL, '2025-09-24 00:16:35'),
(278, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-24 13:28:00'),
(279, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-24 13:32:44'),
(280, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-24 13:36:19'),
(281, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-24 13:44:59'),
(282, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-24 13:46:59'),
(283, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-24 13:48:19'),
(284, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-25 08:09:13'),
(285, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-25 08:10:08'),
(286, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-25 08:11:11'),
(287, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-25 08:14:50'),
(288, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP resent to email', NULL, NULL, NULL, NULL, '2025-09-25 09:33:32'),
(289, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-09-25 09:33:42'),
(290, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-25 09:33:55'),
(291, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-25 09:36:16'),
(292, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted equipment booking ID 81', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36', NULL, '2025-09-25 09:37:45'),
(293, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-26 00:31:08'),
(294, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-26 00:32:46'),
(295, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-09-26 00:47:38'),
(296, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-26 00:47:59'),
(297, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-26 00:55:39'),
(298, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Anson  Junio (ansonjunio22@gmail.com)', NULL, NULL, NULL, NULL, '2025-09-26 02:14:46'),
(299, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack  Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 02:42:29'),
(300, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student1  student1 (R2023029805@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:13:30'),
(301, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student1  student1 (R2023029805@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:13:57'),
(302, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student1  student1 (R2023029805@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:14:33'),
(303, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student1  student1 (R2023029805@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:15:00'),
(304, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: test 1234 Mejia (A2021026583@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:19:38'),
(305, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: test 1234 Mejia (A2021026583@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:20:20'),
(306, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: fdsafds dsafds dsafdsaf (A2021029003@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:20:48'),
(307, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack  Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:21:17'),
(308, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack  Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:21:51'),
(309, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student2  student2 (R2023029810@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:22:09'),
(310, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-26 03:24:17'),
(311, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: fdsafds dsafds dsafdsaf (A2021029003@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:36:14'),
(312, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student3  student3 (R2023029815@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:36:52'),
(313, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student4  student4 (R2023029820@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:37:07'),
(314, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student5  student5 (R2023029825@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:37:21'),
(315, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: dsdfsa safs safs (F2021029854@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 03:38:14'),
(316, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: fdsafds dsafds dsafdsaf (A2021029003@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 04:01:31'),
(317, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack  Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 04:01:54'),
(318, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student1  student1 (R2023029805@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 04:02:15'),
(319, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student2  student2 (R2023029810@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 04:02:32'),
(320, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student3  student3 (R2023029815@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 04:02:51'),
(321, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student4  student4 (R2023029820@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 04:03:07'),
(322, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student5  student5 (R2023029825@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 04:03:19'),
(323, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-26 04:04:20'),
(324, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: faculty 1  faculty1 (F2023029805@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 04:26:33'),
(325, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-26 05:15:28'),
(326, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-26 05:17:10'),
(327, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-26 17:46:43'),
(328, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack  Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-26 17:48:45'),
(329, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-27 13:17:02'),
(330, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: fdsafds', NULL, NULL, NULL, NULL, '2025-09-27 13:18:27'),
(331, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: fdsafds', NULL, NULL, NULL, NULL, '2025-09-27 13:19:06'),
(332, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-27 13:25:03'),
(333, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: title', NULL, NULL, NULL, NULL, '2025-09-27 13:25:44'),
(334, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: capstone', NULL, NULL, NULL, NULL, '2025-09-27 13:42:15'),
(335, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: title', NULL, NULL, NULL, NULL, '2025-09-27 13:48:31'),
(336, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: tetst', NULL, NULL, NULL, NULL, '2025-09-27 14:25:27'),
(337, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: tetst', NULL, NULL, NULL, NULL, '2025-09-27 15:38:48'),
(338, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student3  student3 (R2023029815@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:10:14'),
(339, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student3  student3 (R2023029815@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:10:22'),
(340, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack Sese Mejia (R2022024675@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:11:45'),
(341, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: Zack Sese Mejia (R2022024675@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:51:49'),
(342, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:52:23'),
(343, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:54:57'),
(344, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:55:07'),
(345, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:55:24'),
(346, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:57:52'),
(347, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:58:15'),
(348, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 19:58:30'),
(349, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:00:19'),
(350, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:03:52'),
(351, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:07:48'),
(352, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:08:15'),
(353, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:08:31'),
(354, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:11:52'),
(355, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:12:09'),
(356, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:16:07'),
(357, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:18:00'),
(358, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:32:36'),
(359, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:32:51'),
(360, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:35:07'),
(361, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:35:26'),
(362, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:37:23'),
(363, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:37:32'),
(364, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-27 20:38:00'),
(365, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-27 20:40:35'),
(366, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-27 20:43:15'),
(367, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-27 20:43:24'),
(368, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-27 20:43:42'),
(369, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-27 20:44:02'),
(370, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-27 20:45:51'),
(371, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-27 20:46:48'),
(372, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-27 20:49:57'),
(373, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-27 20:50:16'),
(374, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack  Mejia (zackmejia00@gmail.com)', NULL, NULL, NULL, NULL, '2025-09-27 20:50:41'),
(375, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack  Mejia (zackmejia00@gmail.com)', NULL, NULL, NULL, NULL, '2025-09-27 20:51:09'),
(376, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack  Mejia (zackmejia00@gmail.com)', NULL, NULL, NULL, NULL, '2025-09-27 20:53:41'),
(377, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack  Mejia (zackmejia00@gmail.com)', NULL, NULL, NULL, NULL, '2025-09-27 20:54:07'),
(378, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack  Mejia (zackmejia00@gmail.com)', NULL, NULL, NULL, NULL, '2025-09-27 20:55:46'),
(379, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: Zack  Mejia (zackmejia00@gmail.com)', NULL, NULL, NULL, NULL, '2025-09-27 20:55:58'),
(380, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:56:11'),
(381, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:56:28'),
(382, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 20:58:16'),
(383, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 21:00:24'),
(384, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Zack Sese Mejia (R2022024671@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-27 21:02:16'),
(385, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student1  student1 (R2023029805@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-28 03:16:59'),
(386, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added new user: safdsa sadfdsaf dfasfds (R2067022891@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-28 03:19:19'),
(387, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: safdsa sadfdsaf dfasfds (R2067022891@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-28 03:19:42'),
(388, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: fdsafds', NULL, NULL, NULL, NULL, '2025-09-28 03:59:09'),
(389, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: title', NULL, NULL, NULL, NULL, '2025-09-28 04:00:15'),
(390, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: title', NULL, NULL, NULL, NULL, '2025-09-28 04:02:21'),
(391, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: title', NULL, NULL, NULL, NULL, '2025-09-28 04:05:08'),
(392, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-09-28 04:21:51'),
(393, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student1  student1 (R2023029805@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-28 04:25:24'),
(394, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-09-28 04:26:29'),
(395, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-09-28 04:47:35'),
(396, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student1  student1 (R2023029805@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-09-28 05:39:52'),
(397, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-09-28 05:40:13'),
(398, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-28 16:59:59'),
(399, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-28 17:02:48'),
(400, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-29 14:44:22'),
(401, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Badminton Net', NULL, NULL, NULL, NULL, '2025-09-29 17:25:40'),
(402, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted user: zack sese mejia (123213123123)', NULL, NULL, NULL, NULL, '2025-09-29 18:49:37'),
(403, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-29 18:51:07'),
(404, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-29 21:20:35'),
(405, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: capstone', NULL, NULL, NULL, NULL, '2025-09-29 21:39:55'),
(406, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: capstone', NULL, NULL, NULL, NULL, '2025-09-29 21:39:55'),
(407, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: title', NULL, NULL, NULL, NULL, '2025-09-29 21:40:48'),
(408, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: title', NULL, NULL, NULL, NULL, '2025-09-29 21:41:04'),
(409, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: title', NULL, NULL, NULL, NULL, '2025-09-29 21:41:51'),
(410, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-29 15:01:07'),
(411, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-29 15:03:55'),
(412, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-29 15:19:56'),
(413, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: title', NULL, NULL, NULL, NULL, '2025-09-29 15:27:34'),
(414, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-09-29 16:22:38'),
(415, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 00:23:16'),
(416, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 01:29:55'),
(417, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 01:59:33'),
(418, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 02:02:54'),
(419, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-09-30 02:04:06'),
(420, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-09-30 02:04:18'),
(421, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 02:04:29'),
(422, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 02:05:12'),
(423, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'OTP verification failed: No OTP found. Please request a new one.', NULL, NULL, NULL, NULL, '2025-09-30 02:08:34'),
(424, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'OTP resent to email', NULL, NULL, NULL, NULL, '2025-09-30 02:08:43'),
(425, 32, 'F2023029810@feuroosevelt.edu.ph', 'faculty', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-09-30 02:08:56'),
(426, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 02:08:57'),
(427, 32, 'F2023029810@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 02:09:04'),
(428, 35, 'R2023029810@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 02:19:44'),
(429, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 02:27:49'),
(430, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 02:53:14'),
(431, 35, 'R2023029810@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 02:55:20'),
(432, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'OTP verification failed: No OTP found. Please request a new one.', NULL, NULL, NULL, NULL, '2025-09-30 02:55:32'),
(433, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'OTP resent to email', NULL, NULL, NULL, NULL, '2025-09-30 02:55:39'),
(434, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 02:55:54'),
(435, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 03:01:47'),
(436, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 03:09:43'),
(437, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-09-30 03:49:29'),
(438, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 03:49:40'),
(439, 16, 'A2023029009@feuroosevelt.edu.ph', 'admin', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-09-30 03:54:46'),
(440, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 04:16:58'),
(441, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP resent to email', NULL, NULL, NULL, NULL, '2025-09-30 04:33:45'),
(442, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP resent to email', NULL, NULL, NULL, NULL, '2025-09-30 04:36:02'),
(443, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP resent to email', NULL, NULL, NULL, NULL, '2025-09-30 04:36:05'),
(444, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP resent to email', NULL, NULL, NULL, NULL, '2025-09-30 04:36:09'),
(445, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-09-30 06:23:43'),
(446, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 13:04:20'),
(447, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 13:22:56'),
(448, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 13:26:01'),
(449, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 13:26:19'),
(450, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-10-01 13:30:01'),
(451, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-10-01 13:31:07'),
(452, 37, 'R2023029820@feuroosevelt.edu.ph', 'student', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-10-01 13:40:48'),
(453, 37, 'R2023029820@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 13:40:57'),
(454, 33, 'F2023029815@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 13:43:30'),
(455, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 13:56:44'),
(456, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Badminton Rackets (pairs)', NULL, NULL, NULL, NULL, '2025-10-01 14:01:35'),
(457, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Basketball', NULL, NULL, NULL, NULL, '2025-10-01 14:02:56'),
(458, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Board Games', NULL, NULL, NULL, NULL, '2025-10-01 14:04:25'),
(459, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Computer Monitor - 27\\\\\\\"', NULL, NULL, NULL, NULL, '2025-10-01 14:06:05'),
(460, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Conference Tables', NULL, NULL, NULL, NULL, '2025-10-01 14:06:55'),
(461, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Extension Cord - 25ft', NULL, NULL, NULL, NULL, '2025-10-01 14:08:13'),
(462, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Folding Chairs', NULL, NULL, NULL, NULL, '2025-10-01 14:09:16'),
(463, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Folding Chairs', NULL, NULL, NULL, NULL, '2025-10-01 14:09:26'),
(464, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Folding Tables', NULL, NULL, NULL, NULL, '2025-10-01 14:10:25'),
(465, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student2  student2 (R2023029810@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-10-01 14:10:51'),
(466, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: student4  student4 (R2023029820@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-10-01 14:11:19'),
(467, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: HDMI Cable - 10ft', NULL, NULL, NULL, NULL, '2025-10-01 14:11:46'),
(468, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Headphones', NULL, NULL, NULL, NULL, '2025-10-01 14:12:34'),
(469, 35, 'R2023029810@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 14:12:43'),
(470, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Ladder - 12ft', NULL, NULL, NULL, NULL, '2025-10-01 14:13:52'),
(471, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Ladder - 6ft', NULL, NULL, NULL, NULL, '2025-10-01 14:14:11'),
(472, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Office Chairs', NULL, NULL, NULL, NULL, '2025-10-01 14:16:10'),
(473, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-10-01 14:17:11'),
(474, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Portable Speakers', NULL, NULL, NULL, NULL, '2025-10-01 14:18:14'),
(475, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Projector - HD', NULL, NULL, NULL, NULL, '2025-10-01 14:19:05'),
(476, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: faculty3  faculty3 (F2023029815@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-10-01 14:19:48'),
(477, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: faculty2  faculty2 (F2023029810@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-10-01 14:20:02'),
(478, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: it', NULL, NULL, NULL, NULL, '2025-10-01 14:21:46'),
(479, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: it', NULL, NULL, NULL, NULL, '2025-10-01 14:22:04'),
(480, 32, 'F2023029810@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 14:22:09');
INSERT INTO `user_logs` (`id`, `user_id`, `username`, `role`, `action`, `details`, `ip_address`, `user_agent`, `referer`, `created_at`) VALUES
(481, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-10-01 14:22:33'),
(482, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: mma', NULL, NULL, NULL, NULL, '2025-10-01 14:23:23'),
(483, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: mma', NULL, NULL, NULL, NULL, '2025-10-01 14:23:48'),
(484, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: mma', NULL, NULL, NULL, NULL, '2025-10-01 14:24:04'),
(485, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: it', NULL, NULL, NULL, NULL, '2025-10-01 14:35:35'),
(486, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Badminton Net', NULL, NULL, NULL, NULL, '2025-10-01 14:41:29'),
(487, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 16:31:04'),
(488, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 17:06:16'),
(489, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-01 17:08:48'),
(490, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 00:15:41'),
(491, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 00:19:38'),
(492, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 00:25:58'),
(493, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-10-02 00:36:48'),
(494, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: ba', NULL, NULL, NULL, NULL, '2025-10-02 00:36:48'),
(495, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: it', NULL, NULL, NULL, NULL, '2025-10-02 00:36:59'),
(496, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: it', NULL, NULL, NULL, NULL, '2025-10-02 00:37:16'),
(497, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: mma', NULL, NULL, NULL, NULL, '2025-10-02 00:38:12'),
(498, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 00:46:24'),
(499, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: SINAG TAM', NULL, NULL, NULL, NULL, '2025-10-02 00:56:13'),
(500, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: SINAG TAM', NULL, NULL, NULL, NULL, '2025-10-02 00:56:53'),
(501, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 01:10:35'),
(502, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 01:11:12'),
(503, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 04:53:39'),
(504, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 05:04:53'),
(505, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 05:10:44'),
(506, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Added facility: facility (Type: Basic)', NULL, NULL, NULL, NULL, '2025-10-02 05:22:02'),
(507, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted facility: facility', NULL, NULL, NULL, NULL, '2025-10-02 05:22:43'),
(508, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Updated user: Carl  Catucod (A2023029009@feuroosevelt.edu.ph)', NULL, NULL, NULL, NULL, '2025-10-02 05:34:39'),
(509, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 05:38:22'),
(510, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP verification failed: Invalid OTP. Please try again.', NULL, NULL, NULL, NULL, '2025-10-02 05:40:46'),
(511, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'OTP resent to email', NULL, NULL, NULL, NULL, '2025-10-02 05:40:52'),
(512, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 05:41:04'),
(513, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 05:43:08'),
(514, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 12:59:42'),
(515, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-02 15:26:30'),
(516, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-03 00:00:35'),
(517, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-03 00:02:22'),
(518, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-03 05:56:24'),
(519, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-03 08:40:45'),
(520, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Projector Screen - Portable', NULL, NULL, NULL, NULL, '2025-10-03 08:42:09'),
(521, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Table Tennis Paddles (pairs)', NULL, NULL, NULL, NULL, '2025-10-03 08:43:01'),
(522, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Table Tennis Table', NULL, NULL, NULL, NULL, '2025-10-03 08:44:44'),
(523, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Television - 55\\\\\\\" QLED', NULL, NULL, NULL, NULL, '2025-10-03 08:45:32'),
(524, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: USB-C Charging Cable', NULL, NULL, NULL, NULL, '2025-10-03 08:46:57'),
(525, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: VGA Cable', NULL, NULL, NULL, NULL, '2025-10-03 08:48:27'),
(526, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Volleyball', NULL, NULL, NULL, NULL, '2025-10-03 08:49:08'),
(527, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Wired Microphone', NULL, NULL, NULL, NULL, '2025-10-03 08:50:25'),
(528, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited equipment: Wireless Microphone', NULL, NULL, NULL, NULL, '2025-10-03 08:51:18'),
(529, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-03 08:52:41'),
(530, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-03 11:19:20'),
(531, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-05 03:17:30'),
(532, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted event: ba', NULL, NULL, NULL, NULL, '2025-10-05 03:55:19'),
(533, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Edited event: title', NULL, NULL, NULL, NULL, '2025-10-05 03:55:44'),
(534, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-05 05:25:48'),
(535, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-06 15:59:31'),
(536, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted event: test', NULL, NULL, NULL, NULL, '2025-10-06 16:34:41'),
(537, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted event: test', NULL, NULL, NULL, NULL, '2025-10-06 16:34:45'),
(538, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Deleted event: test', NULL, NULL, NULL, NULL, '2025-10-06 16:34:50'),
(539, 31, 'F2023029805@feuroosevelt.edu.ph', 'faculty', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-06 16:41:08'),
(540, 34, 'R2023029805@feuroosevelt.edu.ph', 'student', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-06 16:43:17'),
(541, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-06 22:01:08'),
(542, 14, 'A2023029003@feuroosevelt.edu.ph', 'admin', 'Login successful (2FA verified)', NULL, NULL, NULL, NULL, '2025-10-07 15:27:56');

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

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
  `quantity` int(11) NOT NULL DEFAULT 1,
  `purpose` varchar(255) DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `from_date` date DEFAULT NULL,
  `to_date` date DEFAULT NULL,
  `return_time` time DEFAULT NULL,
  `status` enum('Walk-in','Borrowed','Returned','Lost','Damaged','Completed','Canceled','Deleted') DEFAULT 'Walk-in',
  `equipment_status` enum('Borrowed','Returned','Lost','Damaged') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

--
-- Dumping data for table `walkin_bookings`
--

INSERT INTO `walkin_bookings` (`id`, `role`, `fname`, `mname`, `lname`, `department`, `booking_type`, `item_id`, `quantity`, `purpose`, `start_time`, `end_time`, `from_date`, `to_date`, `return_time`, `status`, `equipment_status`, `created_at`) VALUES
(29, 'student', 'fdsafds', 'dsafds', 'dsafdsaf', 'TED', 'equipment', 14, 1, '0', '08:30:00', '09:30:00', '2025-10-03', '2025-10-03', NULL, 'Completed', NULL, '2025-10-03 07:21:15'),
(30, 'student', 'student2', '', 'student2', 'TED', 'equipment', 11, 1, '0', '08:30:00', '09:30:00', '2025-10-03', '2025-10-03', NULL, 'Completed', NULL, '2025-10-03 07:25:35'),
(31, 'student', 'student1', '', 'student1', 'TED', 'facility', 15, 1, '0', '08:30:00', '09:30:00', '2025-10-03', '2025-10-03', NULL, 'Completed', NULL, '2025-10-03 07:27:29'),
(32, 'student', 'fdsafds', 'dsafds', 'dsafdsaf', 'TED', 'equipment', 35, 1, '0', '10:30:00', '14:00:00', '2025-10-03', '2025-10-03', NULL, 'Deleted', NULL, '2025-10-03 07:30:08'),
(33, 'student', 'student1', '', 'student1', 'TED', 'equipment', 10, 1, '0', '11:00:00', '11:30:00', '2025-10-04', '2025-10-04', NULL, 'Completed', NULL, '2025-10-05 03:21:09'),
(34, 'student', 'student1', '', 'student1', 'TED', 'equipment', 16, 1, '0', '11:00:00', '11:30:00', '2025-10-04', '2025-10-04', NULL, 'Deleted', NULL, '2025-10-05 03:22:05'),
(35, 'student', 'fdsafds', 'dsafds', 'dsafdsaf', 'TED', 'equipment', 35, 1, '0', '11:00:00', '11:30:00', '2025-10-05', '2025-10-05', NULL, 'Deleted', 'Borrowed', '2025-10-05 03:23:03'),
(36, 'student', 'fdsafds', 'dsafds', 'dsafdsaf', 'TED', 'equipment', 13, 1, '0', '11:30:00', '12:00:00', '2025-10-04', '2025-10-04', NULL, 'Deleted', NULL, '2025-10-05 03:41:42'),
(37, 'student', 'student1', '', 'student1', 'TED', 'equipment', 11, 1, '0', '11:30:00', '12:00:00', '2025-10-05', '2025-10-05', NULL, 'Completed', 'Borrowed', '2025-10-05 03:51:44'),
(38, 'faculty', 'faculty 1', '', 'faculty1', 'TED', 'facility', 9, 1, '0', '11:30:00', '12:00:00', '2025-10-05', '2025-10-05', NULL, 'Completed', NULL, '2025-10-05 03:53:44'),
(39, 'student', 'student1', '', 'student1', 'TED', 'equipment', 19, 0, '0', '07:30:00', '09:00:00', '2025-10-07', '2025-10-07', '16:34:26', 'Completed', 'Returned', '2025-10-06 08:33:31'),
(40, 'student', 'student1', '', 'student1', 'TED', 'equipment', 19, 1, '0', '17:00:00', '17:30:00', '2025-10-06', '2025-10-06', NULL, 'Completed', NULL, '2025-10-06 09:00:08'),
(41, 'faculty', 'faculty 1', '', 'faculty1', 'TED', 'facility', 5, 1, '0', '07:30:00', '08:00:00', '2025-10-07', '2025-10-07', NULL, 'Completed', NULL, '2025-10-06 09:14:53'),
(42, 'faculty', 'faculty 1', '', 'faculty1', 'TED', 'equipment', 11, 1, '0', '07:30:00', '09:30:00', '2025-10-07', '2025-10-11', NULL, 'Deleted', NULL, '2025-10-06 09:28:23'),
(43, 'student', 'student1', '', 'student1', 'TED', 'equipment', 19, 1, '0', '07:30:00', '08:00:00', '2025-10-07', '2025-10-07', NULL, 'Completed', NULL, '2025-10-06 09:32:16'),
(44, 'faculty', 'faculty 1', '', 'faculty1', 'TED', 'equipment', 19, 1, '0', '08:30:00', '09:00:00', '2025-10-07', '2025-10-07', NULL, 'Completed', NULL, '2025-10-06 09:32:49'),
(45, 'student', 'fdsafds', 'dsafds', 'dsafdsaf', 'TED', 'facility', 1, 1, '0', '07:30:00', '09:00:00', '2025-10-07', '2025-10-07', NULL, 'Completed', NULL, '2025-10-06 14:05:49'),
(46, 'student', 'fdsafds', 'dsafds', 'dsafdsaf', 'TED', 'equipment', 36, 1, '0', '08:00:00', '09:00:00', '2025-10-23', '2025-10-23', NULL, 'Deleted', NULL, '2025-10-06 14:07:14'),
(47, 'student', 'student1', '', 'student1', 'TED', 'equipment', 11, 1, '0', '13:30:00', '15:30:00', '2025-10-07', '2025-10-07', NULL, 'Completed', NULL, '2025-10-07 07:28:59'),
(48, 'faculty', 'faculty2', '', 'faculty2', 'JHS', 'facility', 60, 1, '0', '14:00:00', '15:30:00', '2025-10-07', '2025-10-07', NULL, 'Completed', NULL, '2025-10-07 07:29:23'),
(49, 'student', 'student1', '', 'student1', 'TED', 'equipment', 16, 1, '0', '15:30:00', '16:00:00', '2025-10-07', '2025-10-07', NULL, 'Walk-in', NULL, '2025-10-07 07:31:04'),
(50, 'faculty', 'faculty 1', '', 'faculty1', 'TED', 'facility', 3, 1, '0', '15:30:00', '16:00:00', '2025-10-07', '2025-10-07', NULL, 'Walk-in', NULL, '2025-10-07 07:31:27'),
(51, 'student', 'student1', '', 'student1', 'TED', 'equipment', 13, 1, '0', '15:30:00', '16:00:00', '2025-10-07', '2025-10-07', NULL, 'Walk-in', NULL, '2025-10-07 07:35:25');

-- --------------------------------------------------------

--
-- Structure for view `active_threats`
--
DROP TABLE IF EXISTS `active_threats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u820160382_grone`@`localhost` SQL SECURITY DEFINER VIEW `active_threats`  AS SELECT `sl`.`ip_address` AS `ip_address`, count(0) AS `failed_attempts`, max(`sl`.`created_at`) AS `last_attempt`, `ib`.`status` AS `block_status`, `ib`.`expires_at` AS `block_expires` FROM (`security_logs` `sl` left join `ip_blocks` `ib` on(`sl`.`ip_address` = `ib`.`ip_address` and `ib`.`status` = 'active')) WHERE `sl`.`action` in ('login_failed','captcha_failed','bot_detected','csrf_violation') AND `sl`.`created_at` >= current_timestamp() - interval 1 hour GROUP BY `sl`.`ip_address` HAVING `failed_attempts` >= 3 ORDER BY count(0) DESC, max(`sl`.`created_at`) DESC ;

-- --------------------------------------------------------

--
-- Structure for view `security_dashboard`
--
DROP TABLE IF EXISTS `security_dashboard`;

CREATE ALGORITHM=UNDEFINED DEFINER=`u820160382_grone`@`localhost` SQL SECURITY DEFINER VIEW `security_dashboard`  AS SELECT cast(`security_logs`.`created_at` as date) AS `log_date`, `security_logs`.`action` AS `action`, count(0) AS `event_count`, count(distinct `security_logs`.`ip_address`) AS `unique_ips`, count(distinct `security_logs`.`user_id`) AS `unique_users`, sum(case when `security_logs`.`severity` = 'critical' then 1 else 0 end) AS `critical_events`, sum(case when `security_logs`.`severity` = 'warning' then 1 else 0 end) AS `warning_events` FROM `security_logs` WHERE `security_logs`.`created_at` >= current_timestamp() - interval 7 day GROUP BY cast(`security_logs`.`created_at` as date), `security_logs`.`action` ORDER BY cast(`security_logs`.`created_at` as date) DESC, count(0) DESC ;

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
  ADD KEY `idx_equipment_bookings_status` (`status`),
  ADD KEY `idx_event_id` (`event_id`);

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
  ADD KEY `facility_id` (`facility_id`),
  ADD KEY `idx_event_id` (`event_id`);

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
  ADD KEY `idx_users_grade_level` (`grade_level`),
  ADD KEY `idx_users_dept_grade` (`department`(20),`grade_level`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=263;

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `equipment_bookings`
--
ALTER TABLE `equipment_bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=109;

--
-- AUTO_INCREMENT for table `equipment_status_logs`
--
ALTER TABLE `equipment_status_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `event`
--
ALTER TABLE `event`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `event_equipment`
--
ALTER TABLE `event_equipment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `event_facilities`
--
ALTER TABLE `event_facilities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `facilities`
--
ALTER TABLE `facilities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `facility_bookings`
--
ALTER TABLE `facility_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=187;

--
-- AUTO_INCREMENT for table `otps`
--
ALTER TABLE `otps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=205;

--
-- AUTO_INCREMENT for table `otp_rate_limits`
--
ALTER TABLE `otp_rate_limits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=410;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT for table `user_logs`
--
ALTER TABLE `user_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=543;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `walkin_bookings`
--
ALTER TABLE `walkin_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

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
--
-- Database: `phpmyadmin`
--
CREATE DATABASE IF NOT EXISTS `phpmyadmin` DEFAULT CHARACTER SET utf8 COLLATE utf8_bin;
USE `phpmyadmin`;

-- --------------------------------------------------------

--
-- Table structure for table `pma__bookmark`
--

CREATE TABLE `pma__bookmark` (
  `id` int(10) UNSIGNED NOT NULL,
  `dbase` varchar(255) NOT NULL DEFAULT '',
  `user` varchar(255) NOT NULL DEFAULT '',
  `label` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
  `query` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Bookmarks';

-- --------------------------------------------------------

--
-- Table structure for table `pma__central_columns`
--

CREATE TABLE `pma__central_columns` (
  `db_name` varchar(64) NOT NULL,
  `col_name` varchar(64) NOT NULL,
  `col_type` varchar(64) NOT NULL,
  `col_length` text DEFAULT NULL,
  `col_collation` varchar(64) NOT NULL,
  `col_isNull` tinyint(1) NOT NULL,
  `col_extra` varchar(255) DEFAULT '',
  `col_default` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Central list of columns';

-- --------------------------------------------------------

--
-- Table structure for table `pma__column_info`
--

CREATE TABLE `pma__column_info` (
  `id` int(5) UNSIGNED NOT NULL,
  `db_name` varchar(64) NOT NULL DEFAULT '',
  `table_name` varchar(64) NOT NULL DEFAULT '',
  `column_name` varchar(64) NOT NULL DEFAULT '',
  `comment` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
  `mimetype` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT '',
  `transformation` varchar(255) NOT NULL DEFAULT '',
  `transformation_options` varchar(255) NOT NULL DEFAULT '',
  `input_transformation` varchar(255) NOT NULL DEFAULT '',
  `input_transformation_options` varchar(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Column information for phpMyAdmin';

-- --------------------------------------------------------

--
-- Table structure for table `pma__designer_settings`
--

CREATE TABLE `pma__designer_settings` (
  `username` varchar(64) NOT NULL,
  `settings_data` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Settings related to Designer';

-- --------------------------------------------------------

--
-- Table structure for table `pma__export_templates`
--

CREATE TABLE `pma__export_templates` (
  `id` int(5) UNSIGNED NOT NULL,
  `username` varchar(64) NOT NULL,
  `export_type` varchar(10) NOT NULL,
  `template_name` varchar(64) NOT NULL,
  `template_data` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Saved export templates';

-- --------------------------------------------------------

--
-- Table structure for table `pma__favorite`
--

CREATE TABLE `pma__favorite` (
  `username` varchar(64) NOT NULL,
  `tables` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Favorite tables';

-- --------------------------------------------------------

--
-- Table structure for table `pma__history`
--

CREATE TABLE `pma__history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(64) NOT NULL DEFAULT '',
  `db` varchar(64) NOT NULL DEFAULT '',
  `table` varchar(64) NOT NULL DEFAULT '',
  `timevalue` timestamp NOT NULL DEFAULT current_timestamp(),
  `sqlquery` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='SQL history for phpMyAdmin';

-- --------------------------------------------------------

--
-- Table structure for table `pma__navigationhiding`
--

CREATE TABLE `pma__navigationhiding` (
  `username` varchar(64) NOT NULL,
  `item_name` varchar(64) NOT NULL,
  `item_type` varchar(64) NOT NULL,
  `db_name` varchar(64) NOT NULL,
  `table_name` varchar(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Hidden items of navigation tree';

-- --------------------------------------------------------

--
-- Table structure for table `pma__pdf_pages`
--

CREATE TABLE `pma__pdf_pages` (
  `db_name` varchar(64) NOT NULL DEFAULT '',
  `page_nr` int(10) UNSIGNED NOT NULL,
  `page_descr` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='PDF relation pages for phpMyAdmin';

-- --------------------------------------------------------

--
-- Table structure for table `pma__recent`
--

CREATE TABLE `pma__recent` (
  `username` varchar(64) NOT NULL,
  `tables` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Recently accessed tables';

-- --------------------------------------------------------

--
-- Table structure for table `pma__relation`
--

CREATE TABLE `pma__relation` (
  `master_db` varchar(64) NOT NULL DEFAULT '',
  `master_table` varchar(64) NOT NULL DEFAULT '',
  `master_field` varchar(64) NOT NULL DEFAULT '',
  `foreign_db` varchar(64) NOT NULL DEFAULT '',
  `foreign_table` varchar(64) NOT NULL DEFAULT '',
  `foreign_field` varchar(64) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Relation table';

-- --------------------------------------------------------

--
-- Table structure for table `pma__savedsearches`
--

CREATE TABLE `pma__savedsearches` (
  `id` int(5) UNSIGNED NOT NULL,
  `username` varchar(64) NOT NULL DEFAULT '',
  `db_name` varchar(64) NOT NULL DEFAULT '',
  `search_name` varchar(64) NOT NULL DEFAULT '',
  `search_data` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Saved searches';

-- --------------------------------------------------------

--
-- Table structure for table `pma__table_coords`
--

CREATE TABLE `pma__table_coords` (
  `db_name` varchar(64) NOT NULL DEFAULT '',
  `table_name` varchar(64) NOT NULL DEFAULT '',
  `pdf_page_number` int(11) NOT NULL DEFAULT 0,
  `x` float UNSIGNED NOT NULL DEFAULT 0,
  `y` float UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Table coordinates for phpMyAdmin PDF output';

-- --------------------------------------------------------

--
-- Table structure for table `pma__table_info`
--

CREATE TABLE `pma__table_info` (
  `db_name` varchar(64) NOT NULL DEFAULT '',
  `table_name` varchar(64) NOT NULL DEFAULT '',
  `display_field` varchar(64) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Table information for phpMyAdmin';

-- --------------------------------------------------------

--
-- Table structure for table `pma__table_uiprefs`
--

CREATE TABLE `pma__table_uiprefs` (
  `username` varchar(64) NOT NULL,
  `db_name` varchar(64) NOT NULL,
  `table_name` varchar(64) NOT NULL,
  `prefs` text NOT NULL,
  `last_update` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Tables'' UI preferences';

-- --------------------------------------------------------

--
-- Table structure for table `pma__tracking`
--

CREATE TABLE `pma__tracking` (
  `db_name` varchar(64) NOT NULL,
  `table_name` varchar(64) NOT NULL,
  `version` int(10) UNSIGNED NOT NULL,
  `date_created` datetime NOT NULL,
  `date_updated` datetime NOT NULL,
  `schema_snapshot` text NOT NULL,
  `schema_sql` text DEFAULT NULL,
  `data_sql` longtext DEFAULT NULL,
  `tracking` set('UPDATE','REPLACE','INSERT','DELETE','TRUNCATE','CREATE DATABASE','ALTER DATABASE','DROP DATABASE','CREATE TABLE','ALTER TABLE','RENAME TABLE','DROP TABLE','CREATE INDEX','DROP INDEX','CREATE VIEW','ALTER VIEW','DROP VIEW') DEFAULT NULL,
  `tracking_active` int(1) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Database changes tracking for phpMyAdmin';

-- --------------------------------------------------------

--
-- Table structure for table `pma__userconfig`
--

CREATE TABLE `pma__userconfig` (
  `username` varchar(64) NOT NULL,
  `timevalue` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `config_data` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='User preferences storage for phpMyAdmin';

--
-- Dumping data for table `pma__userconfig`
--

INSERT INTO `pma__userconfig` (`username`, `timevalue`, `config_data`) VALUES
('root', '2025-10-06 07:55:19', '{\"Console\\/Mode\":\"collapse\"}');

-- --------------------------------------------------------

--
-- Table structure for table `pma__usergroups`
--

CREATE TABLE `pma__usergroups` (
  `usergroup` varchar(64) NOT NULL,
  `tab` varchar(64) NOT NULL,
  `allowed` enum('Y','N') NOT NULL DEFAULT 'N'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='User groups with configured menu items';

-- --------------------------------------------------------

--
-- Table structure for table `pma__users`
--

CREATE TABLE `pma__users` (
  `username` varchar(64) NOT NULL,
  `usergroup` varchar(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_bin COMMENT='Users and their assignments to user groups';

--
-- Indexes for dumped tables
--

--
-- Indexes for table `pma__bookmark`
--
ALTER TABLE `pma__bookmark`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pma__central_columns`
--
ALTER TABLE `pma__central_columns`
  ADD PRIMARY KEY (`db_name`,`col_name`);

--
-- Indexes for table `pma__column_info`
--
ALTER TABLE `pma__column_info`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `db_name` (`db_name`,`table_name`,`column_name`);

--
-- Indexes for table `pma__designer_settings`
--
ALTER TABLE `pma__designer_settings`
  ADD PRIMARY KEY (`username`);

--
-- Indexes for table `pma__export_templates`
--
ALTER TABLE `pma__export_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `u_user_type_template` (`username`,`export_type`,`template_name`);

--
-- Indexes for table `pma__favorite`
--
ALTER TABLE `pma__favorite`
  ADD PRIMARY KEY (`username`);

--
-- Indexes for table `pma__history`
--
ALTER TABLE `pma__history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `username` (`username`,`db`,`table`,`timevalue`);

--
-- Indexes for table `pma__navigationhiding`
--
ALTER TABLE `pma__navigationhiding`
  ADD PRIMARY KEY (`username`,`item_name`,`item_type`,`db_name`,`table_name`);

--
-- Indexes for table `pma__pdf_pages`
--
ALTER TABLE `pma__pdf_pages`
  ADD PRIMARY KEY (`page_nr`),
  ADD KEY `db_name` (`db_name`);

--
-- Indexes for table `pma__recent`
--
ALTER TABLE `pma__recent`
  ADD PRIMARY KEY (`username`);

--
-- Indexes for table `pma__relation`
--
ALTER TABLE `pma__relation`
  ADD PRIMARY KEY (`master_db`,`master_table`,`master_field`),
  ADD KEY `foreign_field` (`foreign_db`,`foreign_table`);

--
-- Indexes for table `pma__savedsearches`
--
ALTER TABLE `pma__savedsearches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `u_savedsearches_username_dbname` (`username`,`db_name`,`search_name`);

--
-- Indexes for table `pma__table_coords`
--
ALTER TABLE `pma__table_coords`
  ADD PRIMARY KEY (`db_name`,`table_name`,`pdf_page_number`);

--
-- Indexes for table `pma__table_info`
--
ALTER TABLE `pma__table_info`
  ADD PRIMARY KEY (`db_name`,`table_name`);

--
-- Indexes for table `pma__table_uiprefs`
--
ALTER TABLE `pma__table_uiprefs`
  ADD PRIMARY KEY (`username`,`db_name`,`table_name`);

--
-- Indexes for table `pma__tracking`
--
ALTER TABLE `pma__tracking`
  ADD PRIMARY KEY (`db_name`,`table_name`,`version`);

--
-- Indexes for table `pma__userconfig`
--
ALTER TABLE `pma__userconfig`
  ADD PRIMARY KEY (`username`);

--
-- Indexes for table `pma__usergroups`
--
ALTER TABLE `pma__usergroups`
  ADD PRIMARY KEY (`usergroup`,`tab`,`allowed`);

--
-- Indexes for table `pma__users`
--
ALTER TABLE `pma__users`
  ADD PRIMARY KEY (`username`,`usergroup`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `pma__bookmark`
--
ALTER TABLE `pma__bookmark`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pma__column_info`
--
ALTER TABLE `pma__column_info`
  MODIFY `id` int(5) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pma__export_templates`
--
ALTER TABLE `pma__export_templates`
  MODIFY `id` int(5) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pma__history`
--
ALTER TABLE `pma__history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pma__pdf_pages`
--
ALTER TABLE `pma__pdf_pages`
  MODIFY `page_nr` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pma__savedsearches`
--
ALTER TABLE `pma__savedsearches`
  MODIFY `id` int(5) UNSIGNED NOT NULL AUTO_INCREMENT;
--
-- Database: `test`
--
CREATE DATABASE IF NOT EXISTS `test` DEFAULT CHARACTER SET latin1 COLLATE latin1_swedish_ci;
USE `test`;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
