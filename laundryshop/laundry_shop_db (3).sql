-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 18, 2025 at 06:02 AM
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
-- Database: `laundry_shop_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone_number` varchar(15) NOT NULL,
  `date_registered` datetime DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`id`, `name`, `phone_number`, `date_registered`, `is_active`) VALUES
(15, 'Jab', '09557451799', '2025-11-11 09:02:20', 1),
(16, 'Cookie Monster', '09166423949', '2025-11-18 08:47:19', 1);

-- --------------------------------------------------------

--
-- Table structure for table `laundry_order`
--

CREATE TABLE `laundry_order` (
  `id` int(11) NOT NULL,
  `order_id` varchar(20) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name_at_order` varchar(255) DEFAULT NULL,
  `weight_lbs` decimal(5,2) NOT NULL,
  `service_type` varchar(50) NOT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `total_amount` decimal(10,2) DEFAULT 0.00,
  `date_created` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `laundry_order`
--

INSERT INTO `laundry_order` (`id`, `order_id`, `customer_id`, `customer_name_at_order`, `weight_lbs`, `service_type`, `status`, `total_amount`, `date_created`) VALUES
(3, 'ORD-69000a', NULL, NULL, 5.00, 'Wash and Fold', 'Completed', 309.00, '2025-10-28 01:12:06'),
(5, 'ORD-169001', NULL, NULL, 5.00, 'Dry Cleaning', 'Completed', 515.00, '2025-10-28 01:57:01'),
(6, 'ORD-169004', NULL, NULL, 10.00, 'Wash and Fold', 'Completed', 618.00, '2025-10-28 05:14:26'),
(7, 'ORD-169075', NULL, NULL, 6.00, 'Dry Cleaning', 'Completed', 576.80, '2025-11-02 14:28:30'),
(8, 'ORD-1690c0', NULL, NULL, 10.00, 'Ironing Only', 'Completed', 787.95, '2025-11-06 03:41:59'),
(9, 'ORD-169121', NULL, NULL, 5.00, 'Wash and Fold', 'Completed', 309.00, '2025-11-10 17:54:51'),
(10, 'ORD-169127', NULL, NULL, 10.00, 'Wash and Fold', 'Completed', 618.00, '2025-11-11 00:34:25'),
(13, 'ORD-251111', NULL, NULL, 5.00, 'Wash and Fold', 'Completed', 309.00, '2025-11-11 01:17:25'),
(17, 'ORD-251111-62302', 15, NULL, 10.00, 'Dry Cleaning', 'Completed', 824.00, '2025-11-11 02:13:13'),
(18, 'ORD-251111-20869', 15, NULL, 10.00, 'Wash and Fold', 'Completed', 618.00, '2025-11-11 02:15:14'),
(49, 'ORD-251118-38713', 16, 'Cookie Monster', 10.00, 'Wash and Fold', 'Completed', 618.00, '2025-11-18 02:13:33'),
(50, 'ORD-251118-60553', 16, 'Cookie Monster', 5.00, 'Wash and Fold', 'Pending', 309.00, '2025-11-18 02:42:14');

-- --------------------------------------------------------

--
-- Table structure for table `order_customer_snapshot`
--

CREATE TABLE `order_customer_snapshot` (
  `order_id` varchar(15) NOT NULL,
  `snapshot_name` varchar(255) NOT NULL,
  `snapshot_phone` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `order_id` varchar(20) NOT NULL,
  `detergent_type` varchar(50) DEFAULT 'Standard',
  `softener_type` varchar(50) DEFAULT 'Standard',
  `starch_level` varchar(20) DEFAULT 'None',
  `defect_log` text DEFAULT NULL,
  `special_instructions` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pricing_settings`
--

CREATE TABLE `pricing_settings` (
  `id` int(11) NOT NULL,
  `rate_per_lb` decimal(6,2) NOT NULL COMMENT 'Base price for Wash & Fold per pound (PHP)',
  `dry_cleaning_surcharge` decimal(6,2) NOT NULL COMMENT 'Flat fee surcharge for Dry Cleaning service (PHP)',
  `ironing_only_surcharge` decimal(6,2) NOT NULL COMMENT 'Flat fee surcharge for Ironing Only service (PHP)',
  `tax_rate` decimal(3,2) NOT NULL DEFAULT 0.03 COMMENT 'Sales Tax Rate (0.03 for 3% PT, 0.12 for 12% VAT)',
  `last_updated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pricing_settings`
--

INSERT INTO `pricing_settings` (`id`, `rate_per_lb`, `dry_cleaning_surcharge`, `ironing_only_surcharge`, `tax_rate`, `last_updated`) VALUES
(1, 60.00, 200.00, 165.00, 0.03, '2025-11-04 22:35:49');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `name` varchar(255) NOT NULL,
  `date_created` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `username`, `password_hash`, `role`, `name`, `date_created`) VALUES
(3, 'Alexis', '$2y$10$xsxI4jXEPjbzRrllAuAvx.9QjsB.V4z55wn5wJ3PQvvsT18CNq2VC', 'admin', 'Elizabeth Morales', '2025-10-28 11:06:32'),
(4, 'CookieMonster41', '$2y$10$pJzf2hcQkLDs4fts7S0IEeVjcLkOt10XZfBHDyzBltKIeBka9pMhi', 'staff', 'Cookie Monster', '2025-11-11 06:41:36');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone_number` (`phone_number`);

--
-- Indexes for table `laundry_order`
--
ALTER TABLE `laundry_order`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD UNIQUE KEY `order_id_2` (`order_id`),
  ADD UNIQUE KEY `order_id_3` (`order_id`),
  ADD KEY `fk_customer_id` (`customer_id`);

--
-- Indexes for table `order_customer_snapshot`
--
ALTER TABLE `order_customer_snapshot`
  ADD PRIMARY KEY (`order_id`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`order_id`);

--
-- Indexes for table `pricing_settings`
--
ALTER TABLE `pricing_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `laundry_order`
--
ALTER TABLE `laundry_order`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `pricing_settings`
--
ALTER TABLE `pricing_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `laundry_order`
--
ALTER TABLE `laundry_order`
  ADD CONSTRAINT `fk_customer_id` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_customer_id_set_null` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_customer_snapshot`
--
ALTER TABLE `order_customer_snapshot`
  ADD CONSTRAINT `order_customer_snapshot_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `laundry_order` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `fk_order_details_rel_final` FOREIGN KEY (`order_id`) REFERENCES `laundry_order` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `order_details_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `laundry_order` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
