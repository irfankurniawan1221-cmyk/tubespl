-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 01, 2026 at 11:25 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `calorie_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `calorie_in_categories`
--

CREATE TABLE `calorie_in_categories` (
  `in_category_id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(60) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `calorie_in_categories`
--

INSERT INTO `calorie_in_categories` (`in_category_id`, `category_name`, `description`, `is_active`) VALUES
(1, 'Breakfast', 'Morning meal', 1),
(2, 'Lunch', 'Afternoon meal', 1),
(3, 'Dinner', 'Evening meal', 1),
(4, 'Snacks', 'Light meals and snacks', 1),
(5, 'Beverages', 'Drinks', 1);

-- --------------------------------------------------------

--
-- Table structure for table `calorie_in_details`
--

CREATE TABLE `calorie_in_details` (
  `in_detail_id` int(10) UNSIGNED NOT NULL,
  `record_id` int(10) UNSIGNED NOT NULL,
  `in_category_id` int(10) UNSIGNED NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `calories` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `calorie_out_categories`
--

CREATE TABLE `calorie_out_categories` (
  `out_category_id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(60) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `calorie_out_categories`
--

INSERT INTO `calorie_out_categories` (`out_category_id`, `category_name`, `description`, `is_active`) VALUES
(1, 'Cardio', 'Cardiovascular activities', 1),
(2, 'Strength Training', 'Resistance and weight training', 1),
(3, 'Sports', 'Sports and recreational activities', 1),
(4, 'Walking', 'Walking and daily movement', 1),
(5, 'Other Activities', 'Other physical activities', 1);

-- --------------------------------------------------------

--
-- Table structure for table `calorie_out_details`
--

CREATE TABLE `calorie_out_details` (
  `out_detail_id` int(10) UNSIGNED NOT NULL,
  `record_id` int(10) UNSIGNED NOT NULL,
  `out_category_id` int(10) UNSIGNED NOT NULL,
  `activity_name` varchar(100) NOT NULL,
  `calories` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `daily_records`
--

CREATE TABLE `daily_records` (
  `record_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `record_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `gender` varchar(20) NOT NULL,
  `date_of_birth` date NOT NULL,
  `height_cm` decimal(5,2) NOT NULL,
  `weight_kg` decimal(5,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `calorie_in_categories`
--
ALTER TABLE `calorie_in_categories`
  ADD PRIMARY KEY (`in_category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `calorie_in_details`
--
ALTER TABLE `calorie_in_details`
  ADD PRIMARY KEY (`in_detail_id`),
  ADD KEY `fk_in_category` (`in_category_id`),
  ADD KEY `idx_in_record` (`record_id`);

--
-- Indexes for table `calorie_out_categories`
--
ALTER TABLE `calorie_out_categories`
  ADD PRIMARY KEY (`out_category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `calorie_out_details`
--
ALTER TABLE `calorie_out_details`
  ADD PRIMARY KEY (`out_detail_id`),
  ADD KEY `fk_out_category` (`out_category_id`),
  ADD KEY `idx_out_record` (`record_id`);

--
-- Indexes for table `daily_records`
--
ALTER TABLE `daily_records`
  ADD PRIMARY KEY (`record_id`),
  ADD UNIQUE KEY `uq_user_record_date` (`user_id`,`record_date`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `calorie_in_categories`
--
ALTER TABLE `calorie_in_categories`
  MODIFY `in_category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `calorie_in_details`
--
ALTER TABLE `calorie_in_details`
  MODIFY `in_detail_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `calorie_out_categories`
--
ALTER TABLE `calorie_out_categories`
  MODIFY `out_category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `calorie_out_details`
--
ALTER TABLE `calorie_out_details`
  MODIFY `out_detail_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `daily_records`
--
ALTER TABLE `daily_records`
  MODIFY `record_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `calorie_in_details`
--
ALTER TABLE `calorie_in_details`
  ADD CONSTRAINT `fk_in_category` FOREIGN KEY (`in_category_id`) REFERENCES `calorie_in_categories` (`in_category_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_in_record` FOREIGN KEY (`record_id`) REFERENCES `daily_records` (`record_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `calorie_out_details`
--
ALTER TABLE `calorie_out_details`
  ADD CONSTRAINT `fk_out_category` FOREIGN KEY (`out_category_id`) REFERENCES `calorie_out_categories` (`out_category_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_out_record` FOREIGN KEY (`record_id`) REFERENCES `daily_records` (`record_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `daily_records`
--
ALTER TABLE `daily_records`
  ADD CONSTRAINT `fk_daily_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
