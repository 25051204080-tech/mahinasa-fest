-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 12, 2026 at 10:06 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mahinasa_fest`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int NOT NULL,
  `booking_code` varchar(30) NOT NULL,
  `user_id` int NOT NULL,
  `event_id` int NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `booking_status` enum('pending','confirmed','cancelled','expired') DEFAULT 'pending',
  `booking_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `booking_code`, `user_id`, `event_id`, `total_amount`, `booking_status`, `booking_date`) VALUES
(1, 'MF-638D2CA7FB', 1, 1, 50000.00, 'confirmed', '2026-11-30 10:54:26'),
(2, 'MF-C02E3954C8', 1, 1, 50000.00, 'confirmed', '2026-11-30 14:46:50'),
(18, 'MHN20261208132438472ACA', 4, 1, 150000.00, 'confirmed', '2026-12-08 13:24:38'),
(19, 'MHN20261209073108F7807A', 6, 1, 50000.00, 'pending', '2026-12-09 07:31:08');

-- --------------------------------------------------------

--
-- Table structure for table `booking_ticket_emails`
--

CREATE TABLE `booking_ticket_emails` (
  `id` int NOT NULL,
  `booking_id` int NOT NULL,
  `email_status` enum('sending','sent','failed') NOT NULL DEFAULT 'sending',
  `sent_at` datetime DEFAULT NULL,
  `attempts` int NOT NULL DEFAULT '0',
  `error_message` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text,
  `location` varchar(255) DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('draft','published','completed','cancelled') DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `description`, `location`, `event_date`, `start_time`, `end_time`, `image`, `status`, `created_at`) VALUES
(1, 'Mahinasa Fest 2026', 'Mahinasa Fest merupakan festival yang menghadirkan berbagai pertunjukan seni, musik, budaya, dan hiburan menarik dalam satu pengalaman yang berkesan.', 'Surabaya, Indonesia', '2026-12-20', '09:00:00', '21:00:00', NULL, 'published', '2026-11-30 02:53:49');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int NOT NULL,
  `booking_id` int NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_status` enum('pending','verified','rejected') DEFAULT 'pending',
  `payment_date` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `payment_method`, `payment_proof`, `payment_status`, `payment_date`, `created_at`) VALUES
(1, 1, 'BRI', 'ef875c8c761580c35cdbe366f8eb1bb9.png', 'verified', '2026-11-30 10:57:19', '2026-11-30 10:55:43'),
(2, 2, 'BCA', 'ff2375782fe135807f553abbee7c8522.png', 'verified', '2026-11-30 17:19:43', '2026-11-30 17:03:28'),
(3, 18, 'Mandiri', 'f40abd00cfd058b6a545a32c77090e79.jpg', 'verified', '2026-12-08 13:25:31', '2026-12-08 13:24:58');

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` int NOT NULL,
  `booking_id` int NOT NULL,
  `ticket_type_id` int NOT NULL,
  `ticket_code` varchar(50) NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `ticket_status` enum('pending','active','used','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`id`, `booking_id`, `ticket_type_id`, `ticket_code`, `quantity`, `ticket_status`, `created_at`) VALUES
(1, 1, 1, 'TKT-AA8F64A22562', 1, 'used', '2026-11-30 10:54:26'),
(2, 2, 1, 'TKT-016892499E61', 1, 'used', '2026-11-30 14:46:50'),
(16, 18, 3, 'TKTFE4697C794D0E9D2', 1, 'used', '2026-12-08 13:24:38'),
(17, 19, 1, 'TKTAA49B267E553E567', 1, 'pending', '2026-12-09 07:31:08');

-- --------------------------------------------------------

--
-- Table structure for table `ticket_types`
--

CREATE TABLE `ticket_types` (
  `id` int NOT NULL,
  `event_id` int NOT NULL,
  `ticket_name` varchar(100) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `quota` int NOT NULL,
  `sold` int DEFAULT '0',
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `ticket_types`
--

INSERT INTO `ticket_types` (`id`, `event_id`, `ticket_name`, `price`, `quota`, `sold`, `description`, `created_at`) VALUES
(1, 1, 'Tribun', 50000.00, 300, 4, 'Tiket harga spesial untuk seat tribun', '2026-11-30 02:57:13'),
(2, 1, 'Festival', 75000.00, 200, 3, 'Tiket reguler untuk seat berdiri', '2026-11-30 02:57:13'),
(3, 1, 'VIP', 150000.00, 100, 1, 'Tiket VIP dengan fasilitas khusus', '2026-11-30 02:57:13');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `role`, `created_at`) VALUES
(1, 'maria', 'siloymaria7@gmail.com', '$2y$10$v9g9rwKc.0a6iH5Hypsq8uHtl02DAeAc4v44905e.gmY4J9GqkBO6', '083831129367', 'user', '2026-11-30 08:31:15'),
(3, 'Administrator MAHINASA', 'admin@mahinasa.com', '$2y$10$vvs.Q4lMh/t/iPCokzEFVu68wSZybMeunMClNTfmIoLwZVABPhVoW', '081234567890', 'admin', '2026-11-30 08:54:34'),
(4, 'siloy', '25051204029@mhs.unesa.ac.id', '$2y$10$hj3Jb2xo0hB69k9LFbQmiu9EnxXgcV0.s0j2BEfpO7aSAcHTu4ryO', '082221032972', 'admin', '2026-12-08 13:24:25'),
(5, 'ina alfia', '25051204080@mhs.unesa.ac.id', '$2y$10$tQqoRvaml59IJHBdIPJdKOYS.h6V6Su4iynUloRwNj.7c7IYeE1vG', '085746722769', 'user', '2026-12-08 14:36:58'),
(6, 'Ina Alfia', 'inaalfia55@gmail.com', '$2y$10$hTHmIEq40aCOY0cnrWyteOp1UfHNY4RcAnLsQEXHp5lGEsHoOinsq', '+6285746722769', 'user', '2026-12-09 06:55:10'),
(7, 'Admin Mahinasa', 'mahinasafest@gmail.com', '$2y$10$Du/MIMbT4ykNDaAisjqtru5ddRoLZQ31QWL2hSZyD6pg6KNtrsVxe', NULL, 'admin', '2026-12-09 07:38:54');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_code` (`booking_code`),
  ADD KEY `idx_bookings_user` (`user_id`),
  ADD KEY `idx_bookings_event` (`event_id`);

--
-- Indexes for table `booking_ticket_emails`
--
ALTER TABLE `booking_ticket_emails`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_events_date` (`event_date`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `idx_payments_status` (`payment_status`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_code` (`ticket_code`),
  ADD UNIQUE KEY `unique_ticket_code` (`ticket_code`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `ticket_type_id` (`ticket_type_id`);

--
-- Indexes for table `ticket_types`
--
ALTER TABLE `ticket_types`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `booking_ticket_emails`
--
ALTER TABLE `booking_ticket_emails`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `ticket_types`
--
ALTER TABLE `ticket_types`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`);

--
-- Constraints for table `booking_ticket_emails`
--
ALTER TABLE `booking_ticket_emails`
  ADD CONSTRAINT `fk_booking_ticket_emails_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`ticket_type_id`) REFERENCES `ticket_types` (`id`);

--
-- Constraints for table `ticket_types`
--
ALTER TABLE `ticket_types`
  ADD CONSTRAINT `ticket_types_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
