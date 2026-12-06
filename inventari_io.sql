-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 10, 2026 at 07:43 PM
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
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `username`, `email`, `password`, `created_at`) VALUES
(1, 'Adi', 'Adi', 'adilipovica06@gmail.com', '$2y$10$N6H4RR8Otl3fUEqX1SPDCOpy5p/s.IFzsfy4UjDCoTVWNMM1pJLOy', '2026-11-10 18:38:38');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


-- --------------------------------------------------------
-- Tabela: porosite
-- --------------------------------------------------------

CREATE TABLE `porosite` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_number` varchar(20) NOT NULL,
  `klienti` varchar(150) NOT NULL,
  `produkti` varchar(100) NOT NULL,
  `data_porosi` date NOT NULL,
  `shuma` decimal(10,2) NOT NULL,
  `statusi` enum('Në pritje','Në proces','E përfunduar') NOT NULL DEFAULT 'Në pritje',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),

  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Të dhënat fillestare të porosive
-- --------------------------------------------------------

INSERT INTO `porosite`
(`order_number`, `klienti`, `produkti`, `data_porosi`, `shuma`, `statusi`)
VALUES
('#1001', 'Arti Krasniqi', '3 produkte', '2025-10-18', 59.98, 'Në pritje'),
('#1002', 'Blerita Dervishi', '2 produkte', '2025-10-17', 120.50, 'Në proces'),
('#1003', 'Kastrit Rexhepi', '1 produkt', '2025-10-16', 89.99, 'E përfunduar'),
('#1004', 'Erona Berisha', '4 produkte', '2025-10-15', 245.20, 'Në pritje'),
('#1005', 'Denton Lushi', '2 produkte', '2025-10-14', 76.45, 'Në proces'),
('#1006', 'Aime Shala', '3 produkte', '2025-10-13', 132.20, 'E përfunduar'),
('#1007', 'Flam Gashi', '2 produkte', '2025-10-12', 49.99, 'E përfunduar');


CREATE TABLE IF NOT EXISTS klientet (
    id INT(11) NOT NULL AUTO_INCREMENT,
    emri VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telefoni VARCHAR(30) NOT NULL,
    adresa VARCHAR(100) NOT NULL,
    data_regjistrimit DATE NOT NULL,
    statusi ENUM('Aktiv', 'Joaktiv') NOT NULL DEFAULT 'Aktiv',
    PRIMARY KEY (id)
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;

INSERT INTO klientet
(emri, email, telefoni, adresa, data_regjistrimit, statusi)
VALUES
('Arti Krasniqi', 'arti@gmail.com', '+383 44 123 456', 'Gjilan', '2026-10-18', 'Aktiv'),
('Erion Gashi', 'erion@gmail.com', '+383 49 234 567', 'Prishtinë', '2026-10-20', 'Aktiv'),
('Dion Berisha', 'dion@gmail.com', '+383 45 345 678', 'Ferizaj', '2026-10-22', 'Joaktiv'),
('Leon Hoxha', 'leon@gmail.com', '+383 43 456 789', 'Gjilan', '2026-10-25', 'Aktiv'),
('Arben Shala', 'arben@gmail.com', '+383 48 567 890', 'Prizren', '2026-10-28', 'Aktiv');
