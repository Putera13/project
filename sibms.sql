-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Jan 29, 2026 at 07:45 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sibms`
--

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `equipment_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `asset_tags` text NOT NULL,
  `booking_date` datetime NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `actual_return_date` datetime DEFAULT NULL,
  `purpose` varchar(255) NOT NULL,
  `status` enum('Pending','Approved','Rejected','Borrowed','Returned','Overdue') NOT NULL DEFAULT 'Pending',
  `remarks` text DEFAULT NULL,
  `rejected_reason` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approval_date` datetime DEFAULT NULL,
  `collection_code` varchar(20) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking`
--

INSERT INTO `booking` (`id`, `staff_id`, `equipment_id`, `quantity`, `asset_tags`, `booking_date`, `start_date`, `end_date`, `actual_return_date`, `purpose`, `status`, `remarks`, `rejected_reason`, `approved_by`, `approval_date`, `collection_code`, `created_at`, `updated_at`) VALUES
(2, 5, 31, 2, '', '2026-01-11 12:09:59', '2026-01-12 00:00:00', '2026-01-14 00:00:00', '2026-01-25 10:47:44', 'Seminar', 'Returned', NULL, NULL, 6, '2026-01-11 12:10:33', NULL, '2026-01-11 12:09:59', '2026-01-25 10:47:44'),
(3, 7, 25, 3, '[\"PKNK-TAB-001\",\"PKNK-TAB-002\",\"PKNK-TAB-003\"]', '2026-01-14 12:37:02', '2026-01-18 00:00:00', '2026-01-20 00:00:00', NULL, 'seminar dan meeting', 'Approved', NULL, NULL, 6, '2026-01-14 12:38:13', NULL, '2026-01-14 12:37:02', '2026-01-14 12:38:13'),
(4, 5, 25, 2, '[\"PKNK-TAB-004\",\"PKNK-TAB-005\"]', '2026-01-25 10:49:06', '2026-01-26 00:00:00', '2026-01-29 00:00:00', NULL, 'seminar', 'Approved', NULL, NULL, 6, '2026-01-25 15:43:01', NULL, '2026-01-25 10:49:06', '2026-01-25 15:43:01'),
(5, 7, 26, 1, '[\"PKNK-PROJECTOR-002\"]', '2026-01-25 11:36:15', '2026-01-28 00:00:00', '2026-01-29 00:00:00', NULL, 'meeting', 'Approved', NULL, NULL, 6, '2026-01-25 15:43:30', NULL, '2026-01-25 11:36:15', '2026-01-25 15:43:30'),
(6, 7, 31, 1, '[\"PKNK-LAP-262\"]', '2026-01-25 11:57:03', '2026-01-26 00:00:00', '2026-01-27 00:00:00', NULL, 'meeting', 'Pending', NULL, NULL, NULL, NULL, NULL, '2026-01-25 11:57:03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `collection`
--

CREATE TABLE `collection` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `collected_by` int(11) NOT NULL,
  `collection_date` datetime NOT NULL,
  `return_date` datetime DEFAULT NULL,
  `return_condition` varchar(50) DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

CREATE TABLE `equipment` (
  `id` int(11) NOT NULL,
  `equipment_name` varchar(100) NOT NULL,
  `category` enum('Laptop','Projector','Printer','Network Device','Accessories') NOT NULL,
  `model` varchar(100) NOT NULL,
  `quantity_total` int(11) NOT NULL DEFAULT 1,
  `quantity_available` int(11) NOT NULL DEFAULT 1,
  `location` varchar(100) NOT NULL,
  `equipment_condition` enum('New','Good','Fair','Poor') DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `last_maintenance` date DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`id`, `equipment_name`, `category`, `model`, `quantity_total`, `quantity_available`, `location`, `equipment_condition`, `purchase_date`, `last_maintenance`, `image`, `created_at`, `updated_at`) VALUES
(22, 'Logitech', 'Accessories', 'R400', 3, 3, 'Bilik Stor UTD', 'New', '2025-01-03', NULL, 'uploads/equip_1765942836_173.jpg', '2025-12-17 11:40:36', NULL),
(23, 'HP Laserjet', 'Accessories', '108W', 6, 6, 'Bilik Stor UTD', 'New', '2024-11-29', NULL, 'uploads/equip_1765942919_825.jpg', '2025-12-17 11:41:59', NULL),
(25, 'Huawei', 'Network Device', 'Matepad 11.5s', 10, 10, 'Bilik Stor UTD', 'New', '2025-02-15', NULL, 'uploads/equip_1765943209_941.jpg', '2025-12-17 11:46:49', NULL),
(26, 'EPSON', 'Projector', 'EB - 972 XGA 3', 7, 7, 'Bilik Stor UTD', 'New', '2024-10-19', NULL, 'uploads/equip_1765943380_968.png', '2025-12-17 11:49:40', NULL),
(27, 'Logitech', 'Accessories', 'C505', 140, 140, 'Bilik Stor UTD', 'New', '2024-09-07', NULL, 'uploads/equip_1765943513_284.jpg', '2025-12-17 11:51:53', NULL),
(28, 'Logitech', 'Accessories', 'H390', 70, 70, 'Bilik Stor UTD', 'New', '2024-02-10', NULL, 'uploads/equip_1765943704_806.jpg', '2025-12-17 11:55:04', NULL),
(29, 'MSI', 'Accessories', 'PRO M251W E2', 50, 50, 'Bilik Stor UTD', 'New', '2025-01-04', NULL, 'uploads/equip_1765944233_726.jpg', '2025-12-17 12:03:53', NULL),
(30, 'Lenovo Thinkpad', 'Laptop', 'E14 Gen 7', 60, 60, 'Bilik Stor UTD', 'New', '2024-07-20', NULL, 'uploads/equip_1765944383_367.jpg', '2025-12-17 12:06:23', NULL),
(31, 'Lenovo Thinkpad', 'Laptop', 'E16 Gen 2', 60, 60, 'Bilik Stor UTD', 'New', '2025-02-22', NULL, 'uploads/equip_1765944515_844.jpg', '2025-12-17 12:08:35', NULL),
(34, 'Extension Plug', 'Accessories', 'Pandalink 3 pins', 15, 15, 'Bilik Stor UTD', 'New', '2025-01-15', NULL, 'uploads/equip_1768268903_594.png', '2026-01-13 09:48:23', NULL);

-- --------------------------------------------------------

--
-- Stand-in structure for view `equipment_stats`
-- (See below for the actual view)
--
CREATE TABLE `equipment_stats` (
);

-- --------------------------------------------------------

--
-- Table structure for table `equipment_units`
--

CREATE TABLE `equipment_units` (
  `id` int(11) NOT NULL,
  `equipment_id` int(11) NOT NULL,
  `asset_tag` varchar(50) NOT NULL,
  `serial_number` varchar(50) NOT NULL,
  `unit_status` enum('Available','Booked','Maintenance','Damaged') DEFAULT 'Available',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `equipment_units`
--

INSERT INTO `equipment_units` (`id`, `equipment_id`, `asset_tag`, `serial_number`, `unit_status`, `created_at`) VALUES
(202, 22, 'PKNK-POIN-001', 'POINTER-2025-001', 'Available', '2025-12-17 11:40:36'),
(203, 22, 'PKNK-POIN-002', 'POINTER-2025-002', 'Available', '2025-12-17 11:40:36'),
(204, 22, 'PKNK-POIN-003', 'POINTER-2025-003', 'Available', '2025-12-17 11:40:36'),
(205, 23, 'PKNK-PRINTER-001', 'PRINTER-2025-001', 'Available', '2025-12-17 11:41:59'),
(206, 23, 'PKNK-PRINTER-002', 'PRINTER-2025-002', 'Available', '2025-12-17 11:41:59'),
(207, 23, 'PKNK-PRINTER-003', 'PRINTER-2025-003', 'Available', '2025-12-17 11:41:59'),
(208, 23, 'PKNK-PRINTER-004', 'PRINTER-2025-004', 'Available', '2025-12-17 11:41:59'),
(209, 23, 'PKNK-PRINTER-005', 'PRINTER-2025-005', 'Available', '2025-12-17 11:41:59'),
(210, 23, 'PKNK-PRINTER-006', 'PRINTER-2025-006', 'Available', '2025-12-17 11:41:59'),
(221, 25, 'PKNK-TAB-001', 'TABLET-2025-001', 'Booked', '2025-12-17 11:46:49'),
(222, 25, 'PKNK-TAB-002', 'TABLET-2025-002', 'Booked', '2025-12-17 11:46:49'),
(223, 25, 'PKNK-TAB-003', 'TABLET-2025-003', 'Booked', '2025-12-17 11:46:49'),
(224, 25, 'PKNK-TAB-004', 'TABLET-2025-004', 'Booked', '2025-12-17 11:46:49'),
(225, 25, 'PKNK-TAB-005', 'TABLET-2025-005', 'Booked', '2025-12-17 11:46:49'),
(226, 25, 'PKNK-TAB-006', 'TABLET-2025-006', 'Available', '2025-12-17 11:46:49'),
(227, 25, 'PKNK-TAB-007', 'TABLET-2025-007', 'Available', '2025-12-17 11:46:49'),
(228, 25, 'PKNK-TAB-008', 'TABLET-2025-008', 'Available', '2025-12-17 11:46:49'),
(229, 25, 'PKNK-TAB-009', 'TABLET-2025-009', 'Available', '2025-12-17 11:46:49'),
(230, 25, 'PKNK-TAB-010', 'TABLET-2025-010', 'Available', '2025-12-17 11:46:49'),
(231, 26, 'PKNK-PROJECTOR-001', 'PROJECTOR-PKNK-001', 'Maintenance', '2025-12-17 11:49:40'),
(232, 26, 'PKNK-PROJECTOR-002', 'PROJECTOR-PKNK-002', 'Booked', '2025-12-17 11:49:40'),
(233, 26, 'PKNK-PROJECTOR-003', 'PROJECTOR-PKNK-003', 'Available', '2025-12-17 11:49:40'),
(234, 26, 'PKNK-PROJECTOR-004', 'PROJECTOR-PKNK-004', 'Available', '2025-12-17 11:49:40'),
(235, 26, 'PKNK-PROJECTOR-005', 'PROJECTOR-PKNK-005', 'Available', '2025-12-17 11:49:40'),
(236, 26, 'PKNK-PROJECTOR-006', 'PROJECTOR-PKNK-006', 'Available', '2025-12-17 11:49:40'),
(237, 26, 'PKNK-PROJECTOR-007', 'PROJECTOR-PKNK-007', 'Available', '2025-12-17 11:49:40'),
(238, 27, 'PKNK-WEBCAM-001', 'WEBCAM-2024-001', 'Available', '2025-12-17 11:51:53'),
(239, 27, 'PKNK-WEBCAM-002', 'WEBCAM-2024-002', 'Available', '2025-12-17 11:51:53'),
(240, 27, 'PKNK-WEBCAM-003', 'WEBCAM-2024-003', 'Available', '2025-12-17 11:51:53'),
(241, 27, 'PKNK-WEBCAM-004', 'WEBCAM-2024-004', 'Available', '2025-12-17 11:51:53'),
(242, 27, 'PKNK-WEBCAM-005', 'WEBCAM-2024-005', 'Available', '2025-12-17 11:51:53'),
(243, 27, 'PKNK-WEBCAM-006', 'WEBCAM-2024-006', 'Available', '2025-12-17 11:51:53'),
(244, 27, 'PKNK-WEBCAM-007', 'WEBCAM-2024-007', 'Available', '2025-12-17 11:51:53'),
(245, 27, 'PKNK-WEBCAM-008', 'WEBCAM-2024-008', 'Available', '2025-12-17 11:51:53'),
(246, 27, 'PKNK-WEBCAM-009', 'WEBCAM-2024-009', 'Available', '2025-12-17 11:51:53'),
(247, 27, 'PKNK-WEBCAM-010', 'WEBCAM-2024-010', 'Available', '2025-12-17 11:51:53'),
(248, 27, 'PKNK-WEBCAM-011', 'WEBCAM-2024-011', 'Available', '2025-12-17 11:51:53'),
(249, 27, 'PKNK-WEBCAM-012', 'WEBCAM-2024-012', 'Available', '2025-12-17 11:51:53'),
(250, 27, 'PKNK-WEBCAM-013', 'WEBCAM-2024-013', 'Available', '2025-12-17 11:51:53'),
(251, 27, 'PKNK-WEBCAM-014', 'WEBCAM-2024-014', 'Available', '2025-12-17 11:51:53'),
(252, 27, 'PKNK-WEBCAM-015', 'WEBCAM-2024-015', 'Available', '2025-12-17 11:51:53'),
(253, 27, 'PKNK-WEBCAM-016', 'WEBCAM-2024-016', 'Available', '2025-12-17 11:51:53'),
(254, 27, 'PKNK-WEBCAM-017', 'WEBCAM-2024-017', 'Available', '2025-12-17 11:51:53'),
(255, 27, 'PKNK-WEBCAM-018', 'WEBCAM-2024-018', 'Available', '2025-12-17 11:51:53'),
(256, 27, 'PKNK-WEBCAM-019', 'WEBCAM-2024-019', 'Available', '2025-12-17 11:51:53'),
(257, 27, 'PKNK-WEBCAM-020', 'WEBCAM-2024-020', 'Available', '2025-12-17 11:51:53'),
(258, 27, 'PKNK-WEBCAM-021', 'WEBCAM-2024-021', 'Available', '2025-12-17 11:51:53'),
(259, 27, 'PKNK-WEBCAM-022', 'WEBCAM-2024-022', 'Available', '2025-12-17 11:51:53'),
(260, 27, 'PKNK-WEBCAM-023', 'WEBCAM-2024-023', 'Available', '2025-12-17 11:51:53'),
(261, 27, 'PKNK-WEBCAM-024', 'WEBCAM-2024-024', 'Available', '2025-12-17 11:51:53'),
(262, 27, 'PKNK-WEBCAM-025', 'WEBCAM-2024-025', 'Available', '2025-12-17 11:51:53'),
(263, 27, 'PKNK-WEBCAM-026', 'WEBCAM-2024-026', 'Available', '2025-12-17 11:51:53'),
(264, 27, 'PKNK-WEBCAM-027', 'WEBCAM-2024-027', 'Available', '2025-12-17 11:51:53'),
(265, 27, 'PKNK-WEBCAM-028', 'WEBCAM-2024-028', 'Available', '2025-12-17 11:51:53'),
(266, 27, 'PKNK-WEBCAM-029', 'WEBCAM-2024-029', 'Available', '2025-12-17 11:51:53'),
(267, 27, 'PKNK-WEBCAM-030', 'WEBCAM-2024-030', 'Available', '2025-12-17 11:51:53'),
(268, 27, 'PKNK-WEBCAM-031', 'WEBCAM-2024-031', 'Available', '2025-12-17 11:51:53'),
(269, 27, 'PKNK-WEBCAM-032', 'WEBCAM-2024-032', 'Available', '2025-12-17 11:51:53'),
(270, 27, 'PKNK-WEBCAM-033', 'WEBCAM-2024-033', 'Available', '2025-12-17 11:51:53'),
(271, 27, 'PKNK-WEBCAM-034', 'WEBCAM-2024-034', 'Available', '2025-12-17 11:51:53'),
(272, 27, 'PKNK-WEBCAM-035', 'WEBCAM-2024-035', 'Available', '2025-12-17 11:51:53'),
(273, 27, 'PKNK-WEBCAM-036', 'WEBCAM-2024-036', 'Available', '2025-12-17 11:51:53'),
(274, 27, 'PKNK-WEBCAM-037', 'WEBCAM-2024-037', 'Available', '2025-12-17 11:51:53'),
(275, 27, 'PKNK-WEBCAM-038', 'WEBCAM-2024-038', 'Available', '2025-12-17 11:51:53'),
(276, 27, 'PKNK-WEBCAM-039', 'WEBCAM-2024-039', 'Available', '2025-12-17 11:51:53'),
(277, 27, 'PKNK-WEBCAM-040', 'WEBCAM-2024-040', 'Available', '2025-12-17 11:51:53'),
(278, 27, 'PKNK-WEBCAM-041', 'WEBCAM-2024-041', 'Available', '2025-12-17 11:51:53'),
(279, 27, 'PKNK-WEBCAM-042', 'WEBCAM-2024-042', 'Available', '2025-12-17 11:51:53'),
(280, 27, 'PKNK-WEBCAM-043', 'WEBCAM-2024-043', 'Available', '2025-12-17 11:51:53'),
(281, 27, 'PKNK-WEBCAM-044', 'WEBCAM-2024-044', 'Available', '2025-12-17 11:51:53'),
(282, 27, 'PKNK-WEBCAM-045', 'WEBCAM-2024-045', 'Available', '2025-12-17 11:51:53'),
(283, 27, 'PKNK-WEBCAM-046', 'WEBCAM-2024-046', 'Available', '2025-12-17 11:51:53'),
(284, 27, 'PKNK-WEBCAM-047', 'WEBCAM-2024-047', 'Available', '2025-12-17 11:51:53'),
(285, 27, 'PKNK-WEBCAM-048', 'WEBCAM-2024-048', 'Available', '2025-12-17 11:51:53'),
(286, 27, 'PKNK-WEBCAM-049', 'WEBCAM-2024-049', 'Available', '2025-12-17 11:51:53'),
(287, 27, 'PKNK-WEBCAM-050', 'WEBCAM-2024-050', 'Available', '2025-12-17 11:51:53'),
(288, 27, 'PKNK-WEBCAM-051', 'WEBCAM-2024-051', 'Available', '2025-12-17 11:51:53'),
(289, 27, 'PKNK-WEBCAM-052', 'WEBCAM-2024-052', 'Available', '2025-12-17 11:51:53'),
(290, 27, 'PKNK-WEBCAM-053', 'WEBCAM-2024-053', 'Available', '2025-12-17 11:51:53'),
(291, 27, 'PKNK-WEBCAM-054', 'WEBCAM-2024-054', 'Available', '2025-12-17 11:51:53'),
(292, 27, 'PKNK-WEBCAM-055', 'WEBCAM-2024-055', 'Available', '2025-12-17 11:51:53'),
(293, 27, 'PKNK-WEBCAM-056', 'WEBCAM-2024-056', 'Available', '2025-12-17 11:51:53'),
(294, 27, 'PKNK-WEBCAM-057', 'WEBCAM-2024-057', 'Available', '2025-12-17 11:51:53'),
(295, 27, 'PKNK-WEBCAM-058', 'WEBCAM-2024-058', 'Available', '2025-12-17 11:51:53'),
(296, 27, 'PKNK-WEBCAM-059', 'WEBCAM-2024-059', 'Available', '2025-12-17 11:51:53'),
(297, 27, 'PKNK-WEBCAM-060', 'WEBCAM-2024-060', 'Available', '2025-12-17 11:51:53'),
(298, 27, 'PKNK-WEBCAM-061', 'WEBCAM-2024-061', 'Available', '2025-12-17 11:51:53'),
(299, 27, 'PKNK-WEBCAM-062', 'WEBCAM-2024-062', 'Available', '2025-12-17 11:51:53'),
(300, 27, 'PKNK-WEBCAM-063', 'WEBCAM-2024-063', 'Available', '2025-12-17 11:51:53'),
(301, 27, 'PKNK-WEBCAM-064', 'WEBCAM-2024-064', 'Available', '2025-12-17 11:51:53'),
(302, 27, 'PKNK-WEBCAM-065', 'WEBCAM-2024-065', 'Available', '2025-12-17 11:51:53'),
(303, 27, 'PKNK-WEBCAM-066', 'WEBCAM-2024-066', 'Available', '2025-12-17 11:51:53'),
(304, 27, 'PKNK-WEBCAM-067', 'WEBCAM-2024-067', 'Available', '2025-12-17 11:51:53'),
(305, 27, 'PKNK-WEBCAM-068', 'WEBCAM-2024-068', 'Available', '2025-12-17 11:51:53'),
(306, 27, 'PKNK-WEBCAM-069', 'WEBCAM-2024-069', 'Available', '2025-12-17 11:51:53'),
(307, 27, 'PKNK-WEBCAM-070', 'WEBCAM-2024-070', 'Available', '2025-12-17 11:51:53'),
(308, 27, 'PKNK-WEBCAM-071', 'WEBCAM-2024-071', 'Available', '2025-12-17 11:51:53'),
(309, 27, 'PKNK-WEBCAM-072', 'WEBCAM-2024-072', 'Available', '2025-12-17 11:51:53'),
(310, 27, 'PKNK-WEBCAM-073', 'WEBCAM-2024-073', 'Available', '2025-12-17 11:51:53'),
(311, 27, 'PKNK-WEBCAM-074', 'WEBCAM-2024-074', 'Available', '2025-12-17 11:51:53'),
(312, 27, 'PKNK-WEBCAM-075', 'WEBCAM-2024-075', 'Available', '2025-12-17 11:51:53'),
(313, 27, 'PKNK-WEBCAM-076', 'WEBCAM-2024-076', 'Available', '2025-12-17 11:51:53'),
(314, 27, 'PKNK-WEBCAM-077', 'WEBCAM-2024-077', 'Available', '2025-12-17 11:51:53'),
(315, 27, 'PKNK-WEBCAM-078', 'WEBCAM-2024-078', 'Available', '2025-12-17 11:51:53'),
(316, 27, 'PKNK-WEBCAM-079', 'WEBCAM-2024-079', 'Available', '2025-12-17 11:51:53'),
(317, 27, 'PKNK-WEBCAM-080', 'WEBCAM-2024-080', 'Available', '2025-12-17 11:51:53'),
(318, 27, 'PKNK-WEBCAM-081', 'WEBCAM-2024-081', 'Available', '2025-12-17 11:51:53'),
(319, 27, 'PKNK-WEBCAM-082', 'WEBCAM-2024-082', 'Available', '2025-12-17 11:51:53'),
(320, 27, 'PKNK-WEBCAM-083', 'WEBCAM-2024-083', 'Available', '2025-12-17 11:51:53'),
(321, 27, 'PKNK-WEBCAM-084', 'WEBCAM-2024-084', 'Available', '2025-12-17 11:51:53'),
(322, 27, 'PKNK-WEBCAM-085', 'WEBCAM-2024-085', 'Available', '2025-12-17 11:51:53'),
(323, 27, 'PKNK-WEBCAM-086', 'WEBCAM-2024-086', 'Available', '2025-12-17 11:51:53'),
(324, 27, 'PKNK-WEBCAM-087', 'WEBCAM-2024-087', 'Available', '2025-12-17 11:51:53'),
(325, 27, 'PKNK-WEBCAM-088', 'WEBCAM-2024-088', 'Available', '2025-12-17 11:51:53'),
(326, 27, 'PKNK-WEBCAM-089', 'WEBCAM-2024-089', 'Available', '2025-12-17 11:51:53'),
(327, 27, 'PKNK-WEBCAM-090', 'WEBCAM-2024-090', 'Available', '2025-12-17 11:51:53'),
(328, 27, 'PKNK-WEBCAM-091', 'WEBCAM-2024-091', 'Available', '2025-12-17 11:51:53'),
(329, 27, 'PKNK-WEBCAM-092', 'WEBCAM-2024-092', 'Available', '2025-12-17 11:51:53'),
(330, 27, 'PKNK-WEBCAM-093', 'WEBCAM-2024-093', 'Available', '2025-12-17 11:51:53'),
(331, 27, 'PKNK-WEBCAM-094', 'WEBCAM-2024-094', 'Available', '2025-12-17 11:51:53'),
(332, 27, 'PKNK-WEBCAM-095', 'WEBCAM-2024-095', 'Available', '2025-12-17 11:51:53'),
(333, 27, 'PKNK-WEBCAM-096', 'WEBCAM-2024-096', 'Available', '2025-12-17 11:51:53'),
(334, 27, 'PKNK-WEBCAM-097', 'WEBCAM-2024-097', 'Available', '2025-12-17 11:51:53'),
(335, 27, 'PKNK-WEBCAM-098', 'WEBCAM-2024-098', 'Available', '2025-12-17 11:51:53'),
(336, 27, 'PKNK-WEBCAM-099', 'WEBCAM-2024-099', 'Available', '2025-12-17 11:51:53'),
(337, 27, 'PKNK-WEBCAM-100', 'WEBCAM-2024-100', 'Available', '2025-12-17 11:51:53'),
(338, 27, 'PKNK-WEBCAM-101', 'WEBCAM-2024-101', 'Available', '2025-12-17 11:51:53'),
(339, 27, 'PKNK-WEBCAM-102', 'WEBCAM-2024-102', 'Available', '2025-12-17 11:51:53'),
(340, 27, 'PKNK-WEBCAM-103', 'WEBCAM-2024-103', 'Available', '2025-12-17 11:51:53'),
(341, 27, 'PKNK-WEBCAM-104', 'WEBCAM-2024-104', 'Available', '2025-12-17 11:51:53'),
(342, 27, 'PKNK-WEBCAM-105', 'WEBCAM-2024-105', 'Available', '2025-12-17 11:51:53'),
(343, 27, 'PKNK-WEBCAM-106', 'WEBCAM-2024-106', 'Available', '2025-12-17 11:51:53'),
(344, 27, 'PKNK-WEBCAM-107', 'WEBCAM-2024-107', 'Available', '2025-12-17 11:51:53'),
(345, 27, 'PKNK-WEBCAM-108', 'WEBCAM-2024-108', 'Available', '2025-12-17 11:51:53'),
(346, 27, 'PKNK-WEBCAM-109', 'WEBCAM-2024-109', 'Available', '2025-12-17 11:51:53'),
(347, 27, 'PKNK-WEBCAM-110', 'WEBCAM-2024-110', 'Available', '2025-12-17 11:51:53'),
(348, 27, 'PKNK-WEBCAM-111', 'WEBCAM-2024-111', 'Available', '2025-12-17 11:51:53'),
(349, 27, 'PKNK-WEBCAM-112', 'WEBCAM-2024-112', 'Available', '2025-12-17 11:51:53'),
(350, 27, 'PKNK-WEBCAM-113', 'WEBCAM-2024-113', 'Available', '2025-12-17 11:51:53'),
(351, 27, 'PKNK-WEBCAM-114', 'WEBCAM-2024-114', 'Available', '2025-12-17 11:51:53'),
(352, 27, 'PKNK-WEBCAM-115', 'WEBCAM-2024-115', 'Available', '2025-12-17 11:51:53'),
(353, 27, 'PKNK-WEBCAM-116', 'WEBCAM-2024-116', 'Available', '2025-12-17 11:51:53'),
(354, 27, 'PKNK-WEBCAM-117', 'WEBCAM-2024-117', 'Available', '2025-12-17 11:51:53'),
(355, 27, 'PKNK-WEBCAM-118', 'WEBCAM-2024-118', 'Available', '2025-12-17 11:51:53'),
(356, 27, 'PKNK-WEBCAM-119', 'WEBCAM-2024-119', 'Available', '2025-12-17 11:51:53'),
(357, 27, 'PKNK-WEBCAM-120', 'WEBCAM-2024-120', 'Available', '2025-12-17 11:51:53'),
(358, 27, 'PKNK-WEBCAM-121', 'WEBCAM-2024-121', 'Available', '2025-12-17 11:51:53'),
(359, 27, 'PKNK-WEBCAM-122', 'WEBCAM-2024-122', 'Available', '2025-12-17 11:51:53'),
(360, 27, 'PKNK-WEBCAM-123', 'WEBCAM-2024-123', 'Available', '2025-12-17 11:51:53'),
(361, 27, 'PKNK-WEBCAM-124', 'WEBCAM-2024-124', 'Available', '2025-12-17 11:51:53'),
(362, 27, 'PKNK-WEBCAM-125', 'WEBCAM-2024-125', 'Available', '2025-12-17 11:51:53'),
(363, 27, 'PKNK-WEBCAM-126', 'WEBCAM-2024-126', 'Available', '2025-12-17 11:51:53'),
(364, 27, 'PKNK-WEBCAM-127', 'WEBCAM-2024-127', 'Available', '2025-12-17 11:51:53'),
(365, 27, 'PKNK-WEBCAM-128', 'WEBCAM-2024-128', 'Available', '2025-12-17 11:51:53'),
(366, 27, 'PKNK-WEBCAM-129', 'WEBCAM-2024-129', 'Available', '2025-12-17 11:51:53'),
(367, 27, 'PKNK-WEBCAM-130', 'WEBCAM-2024-130', 'Available', '2025-12-17 11:51:53'),
(368, 27, 'PKNK-WEBCAM-131', 'WEBCAM-2024-131', 'Available', '2025-12-17 11:51:53'),
(369, 27, 'PKNK-WEBCAM-132', 'WEBCAM-2024-132', 'Available', '2025-12-17 11:51:53'),
(370, 27, 'PKNK-WEBCAM-133', 'WEBCAM-2024-133', 'Available', '2025-12-17 11:51:53'),
(371, 27, 'PKNK-WEBCAM-134', 'WEBCAM-2024-134', 'Available', '2025-12-17 11:51:53'),
(372, 27, 'PKNK-WEBCAM-135', 'WEBCAM-2024-135', 'Available', '2025-12-17 11:51:53'),
(373, 27, 'PKNK-WEBCAM-136', 'WEBCAM-2024-136', 'Available', '2025-12-17 11:51:53'),
(374, 27, 'PKNK-WEBCAM-137', 'WEBCAM-2024-137', 'Available', '2025-12-17 11:51:53'),
(375, 27, 'PKNK-WEBCAM-138', 'WEBCAM-2024-138', 'Available', '2025-12-17 11:51:53'),
(376, 27, 'PKNK-WEBCAM-139', 'WEBCAM-2024-139', 'Available', '2025-12-17 11:51:53'),
(377, 27, 'PKNK-WEBCAM-140', 'WEBCAM-2024-140', 'Available', '2025-12-17 11:51:53'),
(378, 28, 'PKNK-HS-001', 'HEADSET-2025-001', 'Available', '2025-12-17 11:55:04'),
(379, 28, 'PKNK-HS-002', 'HEADSET-2025-002', 'Available', '2025-12-17 11:55:04'),
(380, 28, 'PKNK-HS-003', 'HEADSET-2025-003', 'Available', '2025-12-17 11:55:04'),
(381, 28, 'PKNK-HS-004', 'HEADSET-2025-004', 'Available', '2025-12-17 11:55:04'),
(382, 28, 'PKNK-HS-005', 'HEADSET-2025-005', 'Available', '2025-12-17 11:55:04'),
(383, 28, 'PKNK-HS-006', 'HEADSET-2025-006', 'Available', '2025-12-17 11:55:04'),
(384, 28, 'PKNK-HS-007', 'HEADSET-2025-007', 'Available', '2025-12-17 11:55:04'),
(385, 28, 'PKNK-HS-008', 'HEADSET-2025-008', 'Available', '2025-12-17 11:55:04'),
(386, 28, 'PKNK-HS-009', 'HEADSET-2025-009', 'Available', '2025-12-17 11:55:04'),
(387, 28, 'PKNK-HS-010', 'HEADSET-2025-010', 'Available', '2025-12-17 11:55:04'),
(388, 28, 'PKNK-HS-011', 'HEADSET-2025-011', 'Available', '2025-12-17 11:55:04'),
(389, 28, 'PKNK-HS-012', 'HEADSET-2025-012', 'Available', '2025-12-17 11:55:04'),
(390, 28, 'PKNK-HS-013', 'HEADSET-2025-013', 'Available', '2025-12-17 11:55:04'),
(391, 28, 'PKNK-HS-014', 'HEADSET-2025-014', 'Available', '2025-12-17 11:55:04'),
(392, 28, 'PKNK-HS-015', 'HEADSET-2025-015', 'Available', '2025-12-17 11:55:04'),
(393, 28, 'PKNK-HS-016', 'HEADSET-2025-016', 'Available', '2025-12-17 11:55:04'),
(394, 28, 'PKNK-HS-017', 'HEADSET-2025-017', 'Available', '2025-12-17 11:55:04'),
(395, 28, 'PKNK-HS-018', 'HEADSET-2025-018', 'Available', '2025-12-17 11:55:04'),
(396, 28, 'PKNK-HS-019', 'HEADSET-2025-019', 'Available', '2025-12-17 11:55:04'),
(397, 28, 'PKNK-HS-020', 'HEADSET-2025-020', 'Available', '2025-12-17 11:55:04'),
(398, 28, 'PKNK-HS-021', 'HEADSET-2025-021', 'Available', '2025-12-17 11:55:04'),
(399, 28, 'PKNK-HS-022', 'HEADSET-2025-022', 'Available', '2025-12-17 11:55:04'),
(400, 28, 'PKNK-HS-023', 'HEADSET-2025-023', 'Available', '2025-12-17 11:55:04'),
(401, 28, 'PKNK-HS-024', 'HEADSET-2025-024', 'Available', '2025-12-17 11:55:04'),
(402, 28, 'PKNK-HS-025', 'HEADSET-2025-025', 'Available', '2025-12-17 11:55:04'),
(403, 28, 'PKNK-HS-026', 'HEADSET-2025-026', 'Available', '2025-12-17 11:55:04'),
(404, 28, 'PKNK-HS-027', 'HEADSET-2025-027', 'Available', '2025-12-17 11:55:04'),
(405, 28, 'PKNK-HS-028', 'HEADSET-2025-028', 'Available', '2025-12-17 11:55:04'),
(406, 28, 'PKNK-HS-029', 'HEADSET-2025-029', 'Available', '2025-12-17 11:55:04'),
(407, 28, 'PKNK-HS-030', 'HEADSET-2025-030', 'Available', '2025-12-17 11:55:04'),
(408, 28, 'PKNK-HS-031', 'HEADSET-2025-031', 'Available', '2025-12-17 11:55:04'),
(409, 28, 'PKNK-HS-032', 'HEADSET-2025-032', 'Available', '2025-12-17 11:55:04'),
(410, 28, 'PKNK-HS-033', 'HEADSET-2025-033', 'Available', '2025-12-17 11:55:04'),
(411, 28, 'PKNK-HS-034', 'HEADSET-2025-034', 'Available', '2025-12-17 11:55:04'),
(412, 28, 'PKNK-HS-035', 'HEADSET-2025-035', 'Available', '2025-12-17 11:55:04'),
(413, 28, 'PKNK-HS-036', 'HEADSET-2025-036', 'Available', '2025-12-17 11:55:04'),
(414, 28, 'PKNK-HS-037', 'HEADSET-2025-037', 'Available', '2025-12-17 11:55:04'),
(415, 28, 'PKNK-HS-038', 'HEADSET-2025-038', 'Available', '2025-12-17 11:55:04'),
(416, 28, 'PKNK-HS-039', 'HEADSET-2025-039', 'Available', '2025-12-17 11:55:04'),
(417, 28, 'PKNK-HS-040', 'HEADSET-2025-040', 'Available', '2025-12-17 11:55:04'),
(418, 28, 'PKNK-HS-041', 'HEADSET-2025-041', 'Available', '2025-12-17 11:55:04'),
(419, 28, 'PKNK-HS-042', 'HEADSET-2025-042', 'Available', '2025-12-17 11:55:04'),
(420, 28, 'PKNK-HS-043', 'HEADSET-2025-043', 'Available', '2025-12-17 11:55:04'),
(421, 28, 'PKNK-HS-044', 'HEADSET-2025-044', 'Available', '2025-12-17 11:55:04'),
(422, 28, 'PKNK-HS-045', 'HEADSET-2025-045', 'Available', '2025-12-17 11:55:04'),
(423, 28, 'PKNK-HS-046', 'HEADSET-2025-046', 'Available', '2025-12-17 11:55:04'),
(424, 28, 'PKNK-HS-047', 'HEADSET-2025-047', 'Available', '2025-12-17 11:55:04'),
(425, 28, 'PKNK-HS-048', 'HEADSET-2025-048', 'Available', '2025-12-17 11:55:04'),
(426, 28, 'PKNK-HS-049', 'HEADSET-2025-049', 'Available', '2025-12-17 11:55:04'),
(427, 28, 'PKNK-HS-050', 'HEADSET-2025-050', 'Available', '2025-12-17 11:55:04'),
(428, 28, 'PKNK-HS-051', 'HEADSET-2025-051', 'Available', '2025-12-17 11:55:04'),
(429, 28, 'PKNK-HS-052', 'HEADSET-2025-052', 'Available', '2025-12-17 11:55:04'),
(430, 28, 'PKNK-HS-053', 'HEADSET-2025-053', 'Available', '2025-12-17 11:55:04'),
(431, 28, 'PKNK-HS-054', 'HEADSET-2025-054', 'Available', '2025-12-17 11:55:04'),
(432, 28, 'PKNK-HS-055', 'HEADSET-2025-055', 'Available', '2025-12-17 11:55:04'),
(433, 28, 'PKNK-HS-056', 'HEADSET-2025-056', 'Available', '2025-12-17 11:55:04'),
(434, 28, 'PKNK-HS-057', 'HEADSET-2025-057', 'Available', '2025-12-17 11:55:04'),
(435, 28, 'PKNK-HS-058', 'HEADSET-2025-058', 'Available', '2025-12-17 11:55:04'),
(436, 28, 'PKNK-HS-059', 'HEADSET-2025-059', 'Available', '2025-12-17 11:55:04'),
(437, 28, 'PKNK-HS-060', 'HEADSET-2025-060', 'Available', '2025-12-17 11:55:04'),
(438, 28, 'PKNK-HS-061', 'HEADSET-2025-061', 'Available', '2025-12-17 11:55:04'),
(439, 28, 'PKNK-HS-062', 'HEADSET-2025-062', 'Available', '2025-12-17 11:55:04'),
(440, 28, 'PKNK-HS-063', 'HEADSET-2025-063', 'Available', '2025-12-17 11:55:04'),
(441, 28, 'PKNK-HS-064', 'HEADSET-2025-064', 'Available', '2025-12-17 11:55:04'),
(442, 28, 'PKNK-HS-065', 'HEADSET-2025-065', 'Available', '2025-12-17 11:55:04'),
(443, 28, 'PKNK-HS-066', 'HEADSET-2025-066', 'Available', '2025-12-17 11:55:04'),
(444, 28, 'PKNK-HS-067', 'HEADSET-2025-067', 'Available', '2025-12-17 11:55:04'),
(445, 28, 'PKNK-HS-068', 'HEADSET-2025-068', 'Available', '2025-12-17 11:55:04'),
(446, 28, 'PKNK-HS-069', 'HEADSET-2025-069', 'Available', '2025-12-17 11:55:04'),
(447, 28, 'PKNK-HS-070', 'HEADSET-2025-070', 'Available', '2025-12-17 11:55:04'),
(448, 29, 'PKNK-MON-001', 'MONITOR-2025-001', 'Available', '2025-12-17 12:03:53'),
(449, 29, 'PKNK-MON-002', 'MONITOR-2025-002', 'Available', '2025-12-17 12:03:53'),
(450, 29, 'PKNK-MON-003', 'MONITOR-2025-003', 'Available', '2025-12-17 12:03:53'),
(451, 29, 'PKNK-MON-004', 'MONITOR-2025-004', 'Available', '2025-12-17 12:03:53'),
(452, 29, 'PKNK-MON-005', 'MONITOR-2025-005', 'Available', '2025-12-17 12:03:53'),
(453, 29, 'PKNK-MON-006', 'MONITOR-2025-006', 'Available', '2025-12-17 12:03:53'),
(454, 29, 'PKNK-MON-007', 'MONITOR-2025-007', 'Available', '2025-12-17 12:03:53'),
(455, 29, 'PKNK-MON-008', 'MONITOR-2025-008', 'Available', '2025-12-17 12:03:53'),
(456, 29, 'PKNK-MON-009', 'MONITOR-2025-009', 'Available', '2025-12-17 12:03:53'),
(457, 29, 'PKNK-MON-010', 'MONITOR-2025-010', 'Available', '2025-12-17 12:03:53'),
(458, 29, 'PKNK-MON-011', 'MONITOR-2025-011', 'Available', '2025-12-17 12:03:53'),
(459, 29, 'PKNK-MON-012', 'MONITOR-2025-012', 'Available', '2025-12-17 12:03:53'),
(460, 29, 'PKNK-MON-013', 'MONITOR-2025-013', 'Available', '2025-12-17 12:03:53'),
(461, 29, 'PKNK-MON-014', 'MONITOR-2025-014', 'Available', '2025-12-17 12:03:53'),
(462, 29, 'PKNK-MON-015', 'MONITOR-2025-015', 'Available', '2025-12-17 12:03:53'),
(463, 29, 'PKNK-MON-016', 'MONITOR-2025-016', 'Available', '2025-12-17 12:03:53'),
(464, 29, 'PKNK-MON-017', 'MONITOR-2025-017', 'Available', '2025-12-17 12:03:53'),
(465, 29, 'PKNK-MON-018', 'MONITOR-2025-018', 'Available', '2025-12-17 12:03:53'),
(466, 29, 'PKNK-MON-019', 'MONITOR-2025-019', 'Available', '2025-12-17 12:03:53'),
(467, 29, 'PKNK-MON-020', 'MONITOR-2025-020', 'Available', '2025-12-17 12:03:53'),
(468, 29, 'PKNK-MON-021', 'MONITOR-2025-021', 'Available', '2025-12-17 12:03:53'),
(469, 29, 'PKNK-MON-022', 'MONITOR-2025-022', 'Available', '2025-12-17 12:03:53'),
(470, 29, 'PKNK-MON-023', 'MONITOR-2025-023', 'Available', '2025-12-17 12:03:53'),
(471, 29, 'PKNK-MON-024', 'MONITOR-2025-024', 'Available', '2025-12-17 12:03:53'),
(472, 29, 'PKNK-MON-025', 'MONITOR-2025-025', 'Available', '2025-12-17 12:03:53'),
(473, 29, 'PKNK-MON-026', 'MONITOR-2025-026', 'Available', '2025-12-17 12:03:53'),
(474, 29, 'PKNK-MON-027', 'MONITOR-2025-027', 'Available', '2025-12-17 12:03:53'),
(475, 29, 'PKNK-MON-028', 'MONITOR-2025-028', 'Available', '2025-12-17 12:03:53'),
(476, 29, 'PKNK-MON-029', 'MONITOR-2025-029', 'Available', '2025-12-17 12:03:53'),
(477, 29, 'PKNK-MON-030', 'MONITOR-2025-030', 'Available', '2025-12-17 12:03:53'),
(478, 29, 'PKNK-MON-031', 'MONITOR-2025-031', 'Available', '2025-12-17 12:03:53'),
(479, 29, 'PKNK-MON-032', 'MONITOR-2025-032', 'Available', '2025-12-17 12:03:53'),
(480, 29, 'PKNK-MON-033', 'MONITOR-2025-033', 'Available', '2025-12-17 12:03:53'),
(481, 29, 'PKNK-MON-034', 'MONITOR-2025-034', 'Available', '2025-12-17 12:03:53'),
(482, 29, 'PKNK-MON-035', 'MONITOR-2025-035', 'Available', '2025-12-17 12:03:53'),
(483, 29, 'PKNK-MON-036', 'MONITOR-2025-036', 'Available', '2025-12-17 12:03:53'),
(484, 29, 'PKNK-MON-037', 'MONITOR-2025-037', 'Available', '2025-12-17 12:03:53'),
(485, 29, 'PKNK-MON-038', 'MONITOR-2025-038', 'Available', '2025-12-17 12:03:53'),
(486, 29, 'PKNK-MON-039', 'MONITOR-2025-039', 'Available', '2025-12-17 12:03:53'),
(487, 29, 'PKNK-MON-040', 'MONITOR-2025-040', 'Available', '2025-12-17 12:03:53'),
(488, 29, 'PKNK-MON-041', 'MONITOR-2025-041', 'Available', '2025-12-17 12:03:53'),
(489, 29, 'PKNK-MON-042', 'MONITOR-2025-042', 'Available', '2025-12-17 12:03:53'),
(490, 29, 'PKNK-MON-043', 'MONITOR-2025-043', 'Available', '2025-12-17 12:03:53'),
(491, 29, 'PKNK-MON-044', 'MONITOR-2025-044', 'Available', '2025-12-17 12:03:53'),
(492, 29, 'PKNK-MON-045', 'MONITOR-2025-045', 'Available', '2025-12-17 12:03:53'),
(493, 29, 'PKNK-MON-046', 'MONITOR-2025-046', 'Available', '2025-12-17 12:03:53'),
(494, 29, 'PKNK-MON-047', 'MONITOR-2025-047', 'Available', '2025-12-17 12:03:53'),
(495, 29, 'PKNK-MON-048', 'MONITOR-2025-048', 'Available', '2025-12-17 12:03:53'),
(496, 29, 'PKNK-MON-049', 'MONITOR-2025-049', 'Available', '2025-12-17 12:03:53'),
(497, 29, 'PKNK-MON-050', 'MONITOR-2025-050', 'Available', '2025-12-17 12:03:53'),
(498, 30, 'PKNK-LAP-201', 'LENOVO-2024-201', 'Available', '2025-12-17 12:06:23'),
(499, 30, 'PKNK-LAP-202', 'LENOVO-2024-202', 'Available', '2025-12-17 12:06:23'),
(500, 30, 'PKNK-LAP-203', 'LENOVO-2024-203', 'Available', '2025-12-17 12:06:23'),
(501, 30, 'PKNK-LAP-204', 'LENOVO-2024-204', 'Available', '2025-12-17 12:06:23'),
(502, 30, 'PKNK-LAP-205', 'LENOVO-2024-205', 'Available', '2025-12-17 12:06:23'),
(503, 30, 'PKNK-LAP-206', 'LENOVO-2024-206', 'Available', '2025-12-17 12:06:23'),
(504, 30, 'PKNK-LAP-207', 'LENOVO-2024-207', 'Available', '2025-12-17 12:06:23'),
(505, 30, 'PKNK-LAP-208', 'LENOVO-2024-208', 'Available', '2025-12-17 12:06:23'),
(506, 30, 'PKNK-LAP-209', 'LENOVO-2024-209', 'Available', '2025-12-17 12:06:23'),
(507, 30, 'PKNK-LAP-210', 'LENOVO-2024-210', 'Available', '2025-12-17 12:06:23'),
(508, 30, 'PKNK-LAP-211', 'LENOVO-2024-211', 'Available', '2025-12-17 12:06:23'),
(509, 30, 'PKNK-LAP-212', 'LENOVO-2024-212', 'Available', '2025-12-17 12:06:23'),
(510, 30, 'PKNK-LAP-213', 'LENOVO-2024-213', 'Available', '2025-12-17 12:06:23'),
(511, 30, 'PKNK-LAP-214', 'LENOVO-2024-214', 'Available', '2025-12-17 12:06:23'),
(512, 30, 'PKNK-LAP-215', 'LENOVO-2024-215', 'Available', '2025-12-17 12:06:23'),
(513, 30, 'PKNK-LAP-216', 'LENOVO-2024-216', 'Available', '2025-12-17 12:06:23'),
(514, 30, 'PKNK-LAP-217', 'LENOVO-2024-217', 'Available', '2025-12-17 12:06:23'),
(515, 30, 'PKNK-LAP-218', 'LENOVO-2024-218', 'Available', '2025-12-17 12:06:23'),
(516, 30, 'PKNK-LAP-219', 'LENOVO-2024-219', 'Available', '2025-12-17 12:06:23'),
(517, 30, 'PKNK-LAP-220', 'LENOVO-2024-220', 'Available', '2025-12-17 12:06:23'),
(518, 30, 'PKNK-LAP-221', 'LENOVO-2024-221', 'Available', '2025-12-17 12:06:23'),
(519, 30, 'PKNK-LAP-222', 'LENOVO-2024-222', 'Available', '2025-12-17 12:06:23'),
(520, 30, 'PKNK-LAP-223', 'LENOVO-2024-223', 'Available', '2025-12-17 12:06:23'),
(521, 30, 'PKNK-LAP-224', 'LENOVO-2024-224', 'Available', '2025-12-17 12:06:23'),
(522, 30, 'PKNK-LAP-225', 'LENOVO-2024-225', 'Available', '2025-12-17 12:06:23'),
(523, 30, 'PKNK-LAP-226', 'LENOVO-2024-226', 'Available', '2025-12-17 12:06:23'),
(524, 30, 'PKNK-LAP-227', 'LENOVO-2024-227', 'Available', '2025-12-17 12:06:23'),
(525, 30, 'PKNK-LAP-228', 'LENOVO-2024-228', 'Available', '2025-12-17 12:06:23'),
(526, 30, 'PKNK-LAP-229', 'LENOVO-2024-229', 'Available', '2025-12-17 12:06:23'),
(527, 30, 'PKNK-LAP-230', 'LENOVO-2024-230', 'Available', '2025-12-17 12:06:23'),
(528, 30, 'PKNK-LAP-231', 'LENOVO-2024-231', 'Available', '2025-12-17 12:06:23'),
(529, 30, 'PKNK-LAP-232', 'LENOVO-2024-232', 'Available', '2025-12-17 12:06:23'),
(530, 30, 'PKNK-LAP-233', 'LENOVO-2024-233', 'Available', '2025-12-17 12:06:23'),
(531, 30, 'PKNK-LAP-234', 'LENOVO-2024-234', 'Available', '2025-12-17 12:06:23'),
(532, 30, 'PKNK-LAP-235', 'LENOVO-2024-235', 'Available', '2025-12-17 12:06:23'),
(533, 30, 'PKNK-LAP-236', 'LENOVO-2024-236', 'Available', '2025-12-17 12:06:23'),
(534, 30, 'PKNK-LAP-237', 'LENOVO-2024-237', 'Available', '2025-12-17 12:06:23'),
(535, 30, 'PKNK-LAP-238', 'LENOVO-2024-238', 'Available', '2025-12-17 12:06:23'),
(536, 30, 'PKNK-LAP-239', 'LENOVO-2024-239', 'Available', '2025-12-17 12:06:23'),
(537, 30, 'PKNK-LAP-240', 'LENOVO-2024-240', 'Available', '2025-12-17 12:06:23'),
(538, 30, 'PKNK-LAP-241', 'LENOVO-2024-241', 'Available', '2025-12-17 12:06:23'),
(539, 30, 'PKNK-LAP-242', 'LENOVO-2024-242', 'Available', '2025-12-17 12:06:23'),
(540, 30, 'PKNK-LAP-243', 'LENOVO-2024-243', 'Available', '2025-12-17 12:06:23'),
(541, 30, 'PKNK-LAP-244', 'LENOVO-2024-244', 'Available', '2025-12-17 12:06:23'),
(542, 30, 'PKNK-LAP-245', 'LENOVO-2024-245', 'Available', '2025-12-17 12:06:23'),
(543, 30, 'PKNK-LAP-246', 'LENOVO-2024-246', 'Available', '2025-12-17 12:06:23'),
(544, 30, 'PKNK-LAP-247', 'LENOVO-2024-247', 'Available', '2025-12-17 12:06:23'),
(545, 30, 'PKNK-LAP-248', 'LENOVO-2024-248', 'Available', '2025-12-17 12:06:23'),
(546, 30, 'PKNK-LAP-249', 'LENOVO-2024-249', 'Available', '2025-12-17 12:06:23'),
(547, 30, 'PKNK-LAP-250', 'LENOVO-2024-250', 'Available', '2025-12-17 12:06:23'),
(548, 30, 'PKNK-LAP-251', 'LENOVO-2024-251', 'Available', '2025-12-17 12:06:23'),
(549, 30, 'PKNK-LAP-252', 'LENOVO-2024-252', 'Available', '2025-12-17 12:06:23'),
(550, 30, 'PKNK-LAP-253', 'LENOVO-2024-253', 'Available', '2025-12-17 12:06:23'),
(551, 30, 'PKNK-LAP-254', 'LENOVO-2024-254', 'Available', '2025-12-17 12:06:23'),
(552, 30, 'PKNK-LAP-255', 'LENOVO-2024-255', 'Available', '2025-12-17 12:06:23'),
(553, 30, 'PKNK-LAP-256', 'LENOVO-2024-256', 'Available', '2025-12-17 12:06:23'),
(554, 30, 'PKNK-LAP-257', 'LENOVO-2024-257', 'Available', '2025-12-17 12:06:23'),
(555, 30, 'PKNK-LAP-258', 'LENOVO-2024-258', 'Available', '2025-12-17 12:06:23'),
(556, 30, 'PKNK-LAP-259', 'LENOVO-2024-259', 'Available', '2025-12-17 12:06:23'),
(557, 30, 'PKNK-LAP-260', 'LENOVO-2024-260', 'Available', '2025-12-17 12:06:23'),
(558, 31, 'PKNK-LAP-261', 'LENOVO-2025-261', 'Available', '2025-12-17 12:08:35'),
(559, 31, 'PKNK-LAP-262', 'LENOVO-2025-262', 'Available', '2025-12-17 12:08:35'),
(560, 31, 'PKNK-LAP-263', 'LENOVO-2025-263', 'Available', '2025-12-17 12:08:35'),
(561, 31, 'PKNK-LAP-264', 'LENOVO-2025-264', 'Available', '2025-12-17 12:08:35'),
(562, 31, 'PKNK-LAP-265', 'LENOVO-2025-265', 'Available', '2025-12-17 12:08:35'),
(563, 31, 'PKNK-LAP-266', 'LENOVO-2025-266', 'Available', '2025-12-17 12:08:35'),
(564, 31, 'PKNK-LAP-267', 'LENOVO-2025-267', 'Available', '2025-12-17 12:08:35'),
(565, 31, 'PKNK-LAP-268', 'LENOVO-2025-268', 'Available', '2025-12-17 12:08:35'),
(566, 31, 'PKNK-LAP-269', 'LENOVO-2025-269', 'Available', '2025-12-17 12:08:35'),
(567, 31, 'PKNK-LAP-270', 'LENOVO-2025-270', 'Available', '2025-12-17 12:08:35'),
(568, 31, 'PKNK-LAP-271', 'LENOVO-2025-271', 'Available', '2025-12-17 12:08:35'),
(569, 31, 'PKNK-LAP-272', 'LENOVO-2025-272', 'Available', '2025-12-17 12:08:35'),
(570, 31, 'PKNK-LAP-273', 'LENOVO-2025-273', 'Available', '2025-12-17 12:08:35'),
(571, 31, 'PKNK-LAP-274', 'LENOVO-2025-274', 'Available', '2025-12-17 12:08:35'),
(572, 31, 'PKNK-LAP-275', 'LENOVO-2025-275', 'Available', '2025-12-17 12:08:35'),
(573, 31, 'PKNK-LAP-276', 'LENOVO-2025-276', 'Available', '2025-12-17 12:08:35'),
(574, 31, 'PKNK-LAP-277', 'LENOVO-2025-277', 'Available', '2025-12-17 12:08:35'),
(575, 31, 'PKNK-LAP-278', 'LENOVO-2025-278', 'Available', '2025-12-17 12:08:35'),
(576, 31, 'PKNK-LAP-279', 'LENOVO-2025-279', 'Available', '2025-12-17 12:08:35'),
(577, 31, 'PKNK-LAP-280', 'LENOVO-2025-280', 'Available', '2025-12-17 12:08:35'),
(578, 31, 'PKNK-LAP-281', 'LENOVO-2025-281', 'Available', '2025-12-17 12:08:35'),
(579, 31, 'PKNK-LAP-282', 'LENOVO-2025-282', 'Available', '2025-12-17 12:08:35'),
(580, 31, 'PKNK-LAP-283', 'LENOVO-2025-283', 'Available', '2025-12-17 12:08:35'),
(581, 31, 'PKNK-LAP-284', 'LENOVO-2025-284', 'Available', '2025-12-17 12:08:35'),
(582, 31, 'PKNK-LAP-285', 'LENOVO-2025-285', 'Available', '2025-12-17 12:08:35'),
(583, 31, 'PKNK-LAP-286', 'LENOVO-2025-286', 'Available', '2025-12-17 12:08:35'),
(584, 31, 'PKNK-LAP-287', 'LENOVO-2025-287', 'Available', '2025-12-17 12:08:35'),
(585, 31, 'PKNK-LAP-288', 'LENOVO-2025-288', 'Available', '2025-12-17 12:08:35'),
(586, 31, 'PKNK-LAP-289', 'LENOVO-2025-289', 'Available', '2025-12-17 12:08:35'),
(587, 31, 'PKNK-LAP-290', 'LENOVO-2025-290', 'Available', '2025-12-17 12:08:35'),
(588, 31, 'PKNK-LAP-291', 'LENOVO-2025-291', 'Available', '2025-12-17 12:08:35'),
(589, 31, 'PKNK-LAP-292', 'LENOVO-2025-292', 'Available', '2025-12-17 12:08:35'),
(590, 31, 'PKNK-LAP-293', 'LENOVO-2025-293', 'Available', '2025-12-17 12:08:35'),
(591, 31, 'PKNK-LAP-294', 'LENOVO-2025-294', 'Available', '2025-12-17 12:08:35'),
(592, 31, 'PKNK-LAP-295', 'LENOVO-2025-295', 'Available', '2025-12-17 12:08:35'),
(593, 31, 'PKNK-LAP-296', 'LENOVO-2025-296', 'Available', '2025-12-17 12:08:35'),
(594, 31, 'PKNK-LAP-297', 'LENOVO-2025-297', 'Available', '2025-12-17 12:08:35'),
(595, 31, 'PKNK-LAP-298', 'LENOVO-2025-298', 'Available', '2025-12-17 12:08:35'),
(596, 31, 'PKNK-LAP-299', 'LENOVO-2025-299', 'Available', '2025-12-17 12:08:35'),
(597, 31, 'PKNK-LAP-300', 'LENOVO-2025-300', 'Available', '2025-12-17 12:08:35'),
(598, 31, 'PKNK-LAP-301', 'LENOVO-2025-301', 'Available', '2025-12-17 12:08:35'),
(599, 31, 'PKNK-LAP-302', 'LENOVO-2025-302', 'Available', '2025-12-17 12:08:35'),
(600, 31, 'PKNK-LAP-303', 'LENOVO-2025-303', 'Available', '2025-12-17 12:08:35'),
(601, 31, 'PKNK-LAP-304', 'LENOVO-2025-304', 'Available', '2025-12-17 12:08:35'),
(602, 31, 'PKNK-LAP-305', 'LENOVO-2025-305', 'Available', '2025-12-17 12:08:35'),
(603, 31, 'PKNK-LAP-306', 'LENOVO-2025-306', 'Available', '2025-12-17 12:08:35'),
(604, 31, 'PKNK-LAP-307', 'LENOVO-2025-307', 'Available', '2025-12-17 12:08:35'),
(605, 31, 'PKNK-LAP-308', 'LENOVO-2025-308', 'Available', '2025-12-17 12:08:35'),
(606, 31, 'PKNK-LAP-309', 'LENOVO-2025-309', 'Available', '2025-12-17 12:08:35'),
(607, 31, 'PKNK-LAP-310', 'LENOVO-2025-310', 'Available', '2025-12-17 12:08:35'),
(608, 31, 'PKNK-LAP-311', 'LENOVO-2025-311', 'Available', '2025-12-17 12:08:35'),
(609, 31, 'PKNK-LAP-312', 'LENOVO-2025-312', 'Available', '2025-12-17 12:08:35'),
(610, 31, 'PKNK-LAP-313', 'LENOVO-2025-313', 'Available', '2025-12-17 12:08:35'),
(611, 31, 'PKNK-LAP-314', 'LENOVO-2025-314', 'Available', '2025-12-17 12:08:35'),
(612, 31, 'PKNK-LAP-315', 'LENOVO-2025-315', 'Available', '2025-12-17 12:08:35'),
(613, 31, 'PKNK-LAP-316', 'LENOVO-2025-316', 'Available', '2025-12-17 12:08:35'),
(614, 31, 'PKNK-LAP-317', 'LENOVO-2025-317', 'Available', '2025-12-17 12:08:35'),
(615, 31, 'PKNK-LAP-318', 'LENOVO-2025-318', 'Available', '2025-12-17 12:08:35'),
(616, 31, 'PKNK-LAP-319', 'LENOVO-2025-319', 'Available', '2025-12-17 12:08:35'),
(617, 31, 'PKNK-LAP-320', 'LENOVO-2025-320', 'Available', '2025-12-17 12:08:35'),
(828, 34, 'PKNK-EXT-001', 'EXTENSION-2025-001', 'Available', '2026-01-13 09:48:23'),
(829, 34, 'PKNK-EXT-002', 'EXTENSION-2025-002', 'Available', '2026-01-13 09:48:23'),
(830, 34, 'PKNK-EXT-003', 'EXTENSION-2025-003', 'Available', '2026-01-13 09:48:23'),
(831, 34, 'PKNK-EXT-004', 'EXTENSION-2025-004', 'Available', '2026-01-13 09:48:23'),
(832, 34, 'PKNK-EXT-005', 'EXTENSION-2025-005', 'Available', '2026-01-13 09:48:23'),
(833, 34, 'PKNK-EXT-006', 'EXTENSION-2025-006', 'Available', '2026-01-13 09:48:23'),
(834, 34, 'PKNK-EXT-007', 'EXTENSION-2025-007', 'Available', '2026-01-13 09:48:23'),
(835, 34, 'PKNK-EXT-008', 'EXTENSION-2025-008', 'Available', '2026-01-13 09:48:23'),
(836, 34, 'PKNK-EXT-009', 'EXTENSION-2025-009', 'Available', '2026-01-13 09:48:23'),
(837, 34, 'PKNK-EXT-010', 'EXTENSION-2025-010', 'Available', '2026-01-13 09:48:23'),
(838, 34, 'PKNK-EXT-011', 'EXTENSION-2025-011', 'Available', '2026-01-13 09:48:23'),
(839, 34, 'PKNK-EXT-012', 'EXTENSION-2025-012', 'Available', '2026-01-13 09:48:23'),
(840, 34, 'PKNK-EXT-013', 'EXTENSION-2025-013', 'Available', '2026-01-13 09:48:23'),
(841, 34, 'PKNK-EXT-014', 'EXTENSION-2025-014', 'Available', '2026-01-13 09:48:23'),
(842, 34, 'PKNK-EXT-015', 'EXTENSION-2025-015', 'Available', '2026-01-13 09:48:23');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `equipment_id` int(11) DEFAULT NULL,
  `subject` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `submitted_date` datetime NOT NULL,
  `status` varchar(20) DEFAULT NULL,
  `handled_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `maintenance`
--

CREATE TABLE `maintenance` (
  `id` int(11) NOT NULL,
  `equipment_unit_id` int(11) NOT NULL,
  `issue_type` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `reported_by` int(11) NOT NULL,
  `reported_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Reported','In Progress','Completed','Unrepairable') NOT NULL DEFAULT 'Reported',
  `assigned_to` int(11) DEFAULT NULL,
  `completion_date` datetime DEFAULT NULL,
  `remarks` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `maintenance`
--

INSERT INTO `maintenance` (`id`, `equipment_unit_id`, `issue_type`, `description`, `reported_by`, `reported_at`, `status`, `assigned_to`, `completion_date`, `remarks`) VALUES
(3, 231, 'Hardware Failure', 'fail', 6, '2025-12-17 07:52:03', 'In Progress', 6, NULL, '');

--
-- Triggers `maintenance`
--
DELIMITER $$
CREATE TRIGGER `trg_maintenance_after_insert` AFTER INSERT ON `maintenance` FOR EACH ROW BEGIN
    UPDATE equipment_units
    SET unit_status = 
        CASE
            WHEN NEW.status IN ('reported', 'in progress') THEN 'Under Maintenance'
            WHEN NEW.status = 'unrepairable' THEN 'Unrepairable'
            ELSE unit_status
        END
    WHERE id = NEW.equipment_unit_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_maintenance_after_update` AFTER UPDATE ON `maintenance` FOR EACH ROW BEGIN
    UPDATE equipment_units
    SET unit_status =
        CASE
            WHEN NEW.status IN ('reported', 'in progress') THEN 'Under Maintenance'
            WHEN NEW.status = 'completed' THEN 'Available'
            WHEN NEW.status = 'unrepairable' THEN 'Unrepairable'
            ELSE unit_status
        END
    WHERE id = NEW.equipment_unit_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_logs`
--

CREATE TABLE `maintenance_logs` (
  `id` int(11) NOT NULL,
  `maintenance_id` int(11) NOT NULL,
  `action` text NOT NULL,
  `updated_by` int(11) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `maintenance_logs`
--

INSERT INTO `maintenance_logs` (`id`, `maintenance_id`, `action`, `updated_by`, `updated_at`) VALUES
(1, 3, 'Maintenance issue reported: Hardware Failure', 6, '2025-12-17 07:52:03'),
(2, 3, 'Status changed from \'Completed\' to \'In Progress\'', 6, '2026-01-11 03:24:57'),
(3, 3, 'Status changed from \'In Progress\' to \'Reported\'', 6, '2026-01-11 06:43:33'),
(4, 3, 'Status changed from \'Reported\' to \'In Progress\'', 6, '2026-01-11 06:44:01');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--
-- Error reading structure for table sibms.notifications: #1030 - Got error 194 &quot;Tablespace is missing for a table&quot; from storage engine InnoDB
-- Error reading data for table sibms.notifications: #1064 - You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near &#039;FROM `sibms`.`notifications`&#039; at line 1

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` int(11) NOT NULL,
  `staff_id` varchar(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `department` varchar(100) NOT NULL,
  `role` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `confirm_password` varchar(255) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expire` datetime DEFAULT NULL,
  `date_joined` date DEFAULT NULL,
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`id`, `staff_id`, `name`, `email`, `department`, `role`, `status`, `password`, `confirm_password`, `profile_picture`, `reset_token`, `reset_token_expire`, `date_joined`, `last_login`) VALUES
(5, 'Pknk11290', 'Sabri Bin Yakoob', 'Sabri@pknk.gov.my', 'Pengurusan Ladang', 'Staff', 'Active', '$2y$10$wtPEPb0mlWltHBkpy7DAbufaBDMwuonmIOcM4pPBBZroH8S3sgPYe', '', 'uploads/staff_1765340325_933028.png', NULL, NULL, '2025-12-10', NULL),
(6, 'Pknk13050', 'Putera Ahmad Danial Bin Mohd Rozi', 'putera@pknk.gov.my', 'Unit Teknologi Digital', 'Admin', 'Active', '$2y$10$Yyl5jItvUQFHXBYzRvlyAeo8zCfIuDaXo6IkcJYqT8AhR8SjGrt1C', '', 'uploads/staff_1765340487_799686.jpg', NULL, NULL, '2025-12-10', NULL),
(7, 'Pknk90132', 'Dhiya Maisarah Binti Mohd Asri', 'Dhiya@pknk.gov.my', 'Keusahawanan', 'Staff', 'Active', '$2y$10$jsofKgjGyRjMqJK.wqrnGOMJiAK541B43OXemokFGuP8xgWHYE70O', '', 'uploads/staff_1766981708_860793.jpg', NULL, NULL, '2025-12-29', NULL);

-- --------------------------------------------------------

--
-- Structure for view `equipment_stats`
--
DROP TABLE IF EXISTS `equipment_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `equipment_stats`  AS SELECT count(0) AS `total`, sum(case when `equipment`.`status` = 'Available' then 1 else 0 end) AS `available`, sum(case when `equipment`.`status` = 'In Use' then 1 else 0 end) AS `in_use`, sum(case when `equipment`.`status` = 'Maintenance' then 1 else 0 end) AS `maintenance`, sum(case when `equipment`.`condition` = 'Good' then 1 else 0 end) AS `good_condition`, sum(case when `equipment`.`condition` = 'Damaged' then 1 else 0 end) AS `damaged` FROM `equipment` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `equipment_id` (`equipment_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `collection`
--
ALTER TABLE `collection`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `collected_by` (`collected_by`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `equipment_units`
--
ALTER TABLE `equipment_units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `asset_tag` (`asset_tag`),
  ADD UNIQUE KEY `serial_number` (`serial_number`),
  ADD KEY `equipment_id` (`equipment_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `equipment_id` (`equipment_id`),
  ADD KEY `handled_by` (`handled_by`);

--
-- Indexes for table `maintenance`
--
ALTER TABLE `maintenance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_equipment_unit` (`equipment_unit_id`),
  ADD KEY `idx_reported_by` (`reported_by`),
  ADD KEY `idx_assigned_to` (`assigned_to`);

--
-- Indexes for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_maintenance_id` (`maintenance_id`),
  ADD KEY `idx_updated_by` (`updated_by`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `booking`
--
ALTER TABLE `booking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `collection`
--
ALTER TABLE `collection`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `equipment`
--
ALTER TABLE `equipment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `equipment_units`
--
ALTER TABLE `equipment_units`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=843;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `maintenance`
--
ALTER TABLE `maintenance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `booking_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`),
  ADD CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`),
  ADD CONSTRAINT `booking_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `staff` (`id`);

--
-- Constraints for table `collection`
--
ALTER TABLE `collection`
  ADD CONSTRAINT `collection_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`),
  ADD CONSTRAINT `collection_ibfk_2` FOREIGN KEY (`collected_by`) REFERENCES `staff` (`id`),
  ADD CONSTRAINT `collection_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `staff` (`id`);

--
-- Constraints for table `equipment_units`
--
ALTER TABLE `equipment_units`
  ADD CONSTRAINT `equipment_units_ibfk_1` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`),
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`),
  ADD CONSTRAINT `feedback_ibfk_3` FOREIGN KEY (`handled_by`) REFERENCES `staff` (`id`);

--
-- Constraints for table `maintenance`
--
ALTER TABLE `maintenance`
  ADD CONSTRAINT `fk_maintenance_assignee` FOREIGN KEY (`assigned_to`) REFERENCES `staff` (`id`),
  ADD CONSTRAINT `fk_maintenance_reporter` FOREIGN KEY (`reported_by`) REFERENCES `staff` (`id`),
  ADD CONSTRAINT `fk_maintenance_unit` FOREIGN KEY (`equipment_unit_id`) REFERENCES `equipment_units` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `maintenance_logs`
--
ALTER TABLE `maintenance_logs`
  ADD CONSTRAINT `fk_logs_maintenance` FOREIGN KEY (`maintenance_id`) REFERENCES `maintenance` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_logs_staff` FOREIGN KEY (`updated_by`) REFERENCES `staff` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
