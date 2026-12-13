-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 13, 2026 at 05:54 PM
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
-- Database: `inventari_io`
--

-- --------------------------------------------------------

--
-- Table structure for table `klientet`
--

CREATE TABLE `klientet` (
  `id` int(11) NOT NULL,
  `emri` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telefoni` varchar(30) NOT NULL,
  `adresa` varchar(100) NOT NULL,
  `data_regjistrimit` date NOT NULL,
  `statusi` enum('Aktiv','Joaktiv') NOT NULL DEFAULT 'Aktiv'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `klientet`
--

INSERT INTO `klientet` (`id`, `emri`, `email`, `telefoni`, `adresa`, `data_regjistrimit`, `statusi`) VALUES
(7, 'Adi', 'adilipovica06@gmail.com', '123123', 'Gjilan', '2026-12-12', 'Aktiv');

-- --------------------------------------------------------

--
-- Table structure for table `porosite`
--

CREATE TABLE `porosite` (
  `id` int(11) NOT NULL,
  `order_number` varchar(20) NOT NULL,
  `klienti` varchar(150) NOT NULL,
  `produkti` varchar(100) NOT NULL,
  `data_porosi` date NOT NULL,
  `shuma` decimal(10,2) NOT NULL,
  `statusi` enum('Në pritje','Në proces','E përfunduar') NOT NULL DEFAULT 'Në pritje',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `porosite`
--

INSERT INTO `porosite` (`id`, `order_number`, `klienti`, `produkti`, `data_porosi`, `shuma`, `statusi`, `created_at`) VALUES
(9, '#261212163412', 'Adi', '2', '2026-12-01', 100.00, 'E përfunduar', '2026-12-12 15:34:12'),
(10, '#261213175130', 'Test', 'Puma', '2026-12-13', 90.00, 'Në pritje', '2026-12-13 16:51:30');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `photo` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `user_id`, `name`, `category`, `quantity`, `price`, `photo`, `created_at`, `updated_at`) VALUES
(1, 3, 'Duks', 'Veshje', 15, 25.00, NULL, '2026-12-13 16:48:17', '2026-12-13 16:48:17'),
(2, 3, 'Puma', 'Këpucë', 25, 90.00, 'https://us.puma.com/us/en/pd/suede-classic-mens-sneakers/399781?swatch=01', '2026-12-13 16:50:04', '2026-12-13 16:50:04');

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `plan` enum('Basic','Pro','Enterprise') NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `payment_method` varchar(30) NOT NULL DEFAULT 'card',
  `status` enum('Pending','Paid','Cancelled') NOT NULL DEFAULT 'Pending',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `user_id`, `plan`, `price`, `payment_method`, `status`, `start_date`, `end_date`, `created_at`) VALUES
(1, 3, 'Enterprise', 49.99, 'card', 'Paid', '2026-12-12 15:54:03', '2027-01-11 15:54:03', '2026-12-12 14:54:03'),
(2, 4, 'Enterprise', 49.99, 'card', 'Paid', '2026-12-12 17:00:32', '2027-01-11 17:00:32', '2026-12-12 16:00:32');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('admin','user') NOT NULL DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `username`, `email`, `password`, `created_at`, `role`) VALUES
(3, 'Adi', 'Adi', 'adilipovica06@gmail.com', '$2y$10$4ivCIjaUJMhnzF5WvoZOQOHGQYASKy.aRO7tKYCN7ItwxWrA031ZW', '2026-12-07 12:16:23', 'admin'),
(4, 'Test', 'Test', 'testtest@gmail.com', '$2y$10$XMW5tDA5PcWQvqJlSmr80eJInBrVzuQx4aM7jTyATnHoV9cwIJi.O', '2026-12-12 15:58:37', 'admin'),
(5, 'User', 'User', 'user@gmail.com', '$2y$10$SBGqxMFCP5HesjnqUszhp.MQN5orYIqC10EFFZfdsqynWPSrNcHx2', '2026-12-12 15:31:22', 'user');

-- --------------------------------------------------------

--
-- Table structure for table `user_settings`
--

CREATE TABLE `user_settings` (
  `user_id` int(11) NOT NULL,
  `business_name` varchar(100) NOT NULL DEFAULT 'Inventari',
  `email` varchar(150) NOT NULL DEFAULT '',
  `phone` varchar(30) DEFAULT '',
  `address` text DEFAULT NULL,
  `currency` enum('EUR','USD','CHF') NOT NULL DEFAULT 'EUR',
  `theme` enum('light','dark') NOT NULL DEFAULT 'light',
  `notifications` enum('all','important','off') NOT NULL DEFAULT 'all',
  `low_stock` int(11) NOT NULL DEFAULT 5,
  `backup_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`user_id`, `business_name`, `email`, `phone`, `address`, `currency`, `theme`, `notifications`, `low_stock`, `backup_enabled`, `updated_at`) VALUES
(3, 'Inventari', 'adilipovica06@gmail.com', '123123', '', 'EUR', 'light', 'all', 5, 1, '2026-12-13 16:52:14'),
(4, 'Inventari', 'testtest@gmail.com', '', '', 'EUR', 'light', 'all', 5, 1, '2026-12-12 15:59:36');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `klientet`
--
ALTER TABLE `klientet`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `porosite`
--
ALTER TABLE `porosite`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_products_user` (`user_id`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `klientet`
--
ALTER TABLE `klientet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `porosite`
--
ALTER TABLE `porosite`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD CONSTRAINT `fk_user_settings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
