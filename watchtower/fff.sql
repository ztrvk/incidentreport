-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 20, 2025 at 11:56 AM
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
-- Database: `watchtower_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `contact_no` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `email`, `password`, `first_name`, `last_name`, `contact_no`, `created_at`) VALUES
(1, 'ehjjhejeh@gmail.com', 'ehjjhejeh@gmail.com', '$2y$10$a3f/xCbtjlB7U5TGyzABtuvpNv7zUPj9L4.pXsuz0gl/fYjBnMHni', 'adww', 'sfff', '0945735864', '2025-11-20 09:11:20'),
(2, 'fgbnrhf@gmail.com', 'fgbnrhf@gmail.com', '$2y$10$SY5VN95QhUwP97mcUf2QuuQTo69rRpa9b02WrT8I0Ewt5XKmUtDgu', 'adww', 'sfff', '0945735864', '2025-11-20 09:11:53'),
(3, 'rhrrkjykty@gams.com', 'rhrrkjykty@gams.com', '$2y$10$jvaqvW/.exlAP10mDx7zM.c7/wBTKhmZcb.Q2VOgLzUfHaATPqHwK', 'roy', 'fh', '0945735864', '2025-11-20 10:14:34');

-- --------------------------------------------------------

--
-- Table structure for table `incidents`
--

CREATE TABLE `incidents` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category` varchar(255) NOT NULL,
  `datetime` datetime NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,6) DEFAULT 0.000000,
  `longitude` decimal(10,6) DEFAULT 0.000000,
  `description` text NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Pending Review',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `incidents`
--

INSERT INTO `incidents` (`id`, `user_id`, `category`, `datetime`, `location`, `latitude`, `longitude`, `description`, `status`, `created_at`) VALUES
(3, 1, 'Road Obstruction', '2025-10-30 11:26:00', 'balayan batangas', 0.000000, 0.000000, 'geghrdhrtjgkgfk', 'In Progress', '2025-11-20 11:27:06'),
(4, 1, 'Garbage Issue', '2025-11-05 11:40:00', 'balayan batangas', 0.000000, 0.000000, 'dvgfjkhjhhjljj', 'In Progress', '2025-11-20 11:41:01'),
(5, 1, 'may tae pero wala tao', '2025-11-20 13:58:00', 'cr sa lsl', 0.000000, 0.000000, 'its scary seeing shit in the comfort room when you feel like your shit is gonna burst', 'In Progress', '2025-11-20 14:00:17'),
(6, 1, 'Safety Hazard: Electrical', '2025-11-03 14:06:00', 'balayan batangas', 0.000000, 0.000000, 'garararararaar', 'In Progress', '2025-11-20 14:06:11'),
(7, 1, 'Garbage Issue', '2025-10-29 15:31:00', 'balayan batangas', 0.000000, 0.000000, 'vsvdgfjjgjyjy', 'In Progress', '2025-11-20 15:31:45');

-- --------------------------------------------------------

--
-- Table structure for table `incident_photos`
--

CREATE TABLE `incident_photos` (
  `id` int(11) NOT NULL,
  `incident_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `incident_photos`
--

INSERT INTO `incident_photos` (`id`, `incident_id`, `file_path`, `uploaded_at`) VALUES
(1, 3, '1763609226_mangrove.jpg', '2025-11-20 11:27:06'),
(2, 4, '1763610061_Turgor-Pressure.jpg', '2025-11-20 11:41:01'),
(3, 5, '1763618417_Turgor-Pressure.jpg', '2025-11-20 14:00:17'),
(4, 6, '1763618771_0_mangrove.jpg', '2025-11-20 14:06:11'),
(5, 6, '1763618771_1_Turgor-Pressure.jpg', '2025-11-20 14:06:11'),
(6, 7, '1763623905_0_6061825422_865c8aa2fd_b.jpg', '2025-11-20 15:31:45');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `contact_no` varchar(20) NOT NULL,
  `address` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_pic` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `first_name`, `last_name`, `contact_no`, `address`, `created_at`, `profile_pic`) VALUES
(1, 'ehjjhejeh@gmail.com', 'fabitokurt@gmail.com', '$2y$10$pOD1jttY9jBptGUP0pQdHu5Fu4BPVdO18EfvFQrmPTf03Si3BBH96', 'Kurt', 'Fabito', '09849774747', 'san piro', '2025-11-19 15:39:41', 'profile_1.jpg');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `incidents`
--
ALTER TABLE `incidents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `incident_photos`
--
ALTER TABLE `incident_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `incident_id` (`incident_id`);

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
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `incidents`
--
ALTER TABLE `incidents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `incident_photos`
--
ALTER TABLE `incident_photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `incidents`
--
ALTER TABLE `incidents`
  ADD CONSTRAINT `incidents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `incident_photos`
--
ALTER TABLE `incident_photos`
  ADD CONSTRAINT `incident_photos_ibfk_1` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
