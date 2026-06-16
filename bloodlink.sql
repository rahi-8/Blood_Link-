-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 26, 2026 at 07:10 AM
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
-- Database: `bloodlink`
--

-- --------------------------------------------------------

--
-- Table structure for table `contact`
--

CREATE TABLE `contact` (
  `Id` int(11) NOT NULL,
  `Name` varchar(50) NOT NULL,
  `Email` varchar(50) NOT NULL,
  `Location` varchar(50) NOT NULL,
  `Message` text DEFAULT NULL,
  `sender_type` varchar(10) DEFAULT 'visitor',
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact`
--

INSERT INTO `contact` (`Id`, `Name`, `Email`, `Location`, `Message`, `sender_type`, `user_id`) VALUES
(7, 'rahi', 'rahi145@gmail.com', 'commilla', 'kfjghb gksjfhdgh  fgsfdg fdhgj', 'visitor', NULL),
(8, 'Saju', 'saju12@gmial.com', 'dhaka', 'i want blood', 'user', 21),
(9, 'jibon', 'rahi145@gmail.com', 'Sylhet', 'I need blood today... how i will get blood\r\n', 'user', 21),
(10, 'Jon', 'jon21@gmail.com', 'Sylhet', 'you are a good boy', 'user', 21),
(13, 'Emon', 'emon@21gmail.com', 'sylhet', 'i am a girls', 'visitor', NULL),
(14, 'Nadim Rahi', 'nadim12@gmail.com', 'sylhet', 'I need blood now in Dhaka', 'user', 83),
(16, 'xcvbdf', 'xdfh@12', 'sylhet', 'etju n', 'visitor', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `donors`
--

CREATE TABLE `donors` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `blood_group` varchar(5) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `last_donation` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `donors`
--

INSERT INTO `donors` (`id`, `user_id`, `name`, `blood_group`, `phone`, `city`, `last_donation`) VALUES
(8, 30, 'Jony Khan', 'O+', '01581428359', 'Dhaka', '2023-03-22'),
(10, 21, 'Nadim Ahmed', 'A+', '01581101544', 'Dhaka', '2025-11-10'),
(11, 33, 'Sultan Ahmed', 'A+', '01951512020', 'comilla', '2025-11-13'),
(12, 34, 'Murad Ahmed Tah', 'AB+', '01732182595', 'Sylhet', '2025-04-11'),
(16, 83, 'Hamid Ahmed', 'A+', '01771712022', 'Sylhet', '2025-09-01'),
(17, 85, 'rafi', 'O-', '01985423456', 'Sylhet', '2026-01-01');

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL,
  `blood_group` varchar(5) NOT NULL,
  `location` varchar(100) NOT NULL,
  `hospital_name` varchar(150) NOT NULL,
  `needed_date` date NOT NULL,
  `reason` text NOT NULL,
  `contact_number` varchar(20) NOT NULL,
  `status` enum('pending','processing','completed','failed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL,
  `blood_bags` varchar(20) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `requests`
--

INSERT INTO `requests` (`id`, `blood_group`, `location`, `hospital_name`, `needed_date`, `reason`, `contact_number`, `status`, `created_at`, `user_id`, `blood_bags`) VALUES
(2, 'A+', 'Sylhet', 'osmani ', '2026-05-01', 'i need blood for my brother', '', 'processing', '2025-12-31 19:01:03', 83, '1'),
(5, 'A+', 'Sylhet', 'osmani ', '2025-12-31', 'Emargency ', '', 'completed', '2025-12-31 21:52:21', 83, '2'),
(6, 'A+', 'Sylhet', 'karani-gonj hospital', '2026-01-06', 'delivery', '', 'completed', '2026-01-04 06:12:44', 85, '1'),
(7, 'B+', 'Dhaka', 'karani-gonj hospital', '2026-07-08', 'emergency', '', 'processing', '2026-01-04 06:28:42', 85, '3'),
(8, 'AB-', 'Dhaka', 'karani-gonj hospital', '2026-07-03', 'Emergency', '', 'pending', '2026-01-04 06:30:50', 85, '4');

-- --------------------------------------------------------

--
-- Table structure for table `request_replies`
--

CREATE TABLE `request_replies` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `reply_text` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `replied_by` varchar(20) DEFAULT 'admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `request_replies`
--

INSERT INTO `request_replies` (`id`, `request_id`, `reply_text`, `created_at`, `replied_by`) VALUES
(3, 5, '0', '2025-12-31 21:58:15', 'admin'),
(4, 5, '1540152023', '2025-12-31 21:58:58', 'admin'),
(5, 5, 'ok', '2025-12-31 22:09:03', 'user'),
(6, 5, 'I need another number\r\n', '2025-12-31 22:09:46', 'user'),
(7, 5, '1711111111', '2025-12-31 22:10:11', 'admin'),
(8, 2, 'I am waiting', '2026-01-03 06:59:37', 'user'),
(9, 2, 'okey wait', '2026-01-03 07:00:03', 'admin'),
(10, 6, 'ok', '2026-01-04 06:14:44', 'admin'),
(11, 7, 'ok', '2026-01-04 06:29:04', 'admin'),
(12, 8, 'wait', '2026-01-04 06:31:36', 'admin');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `Id` int(11) NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `otp_code` varchar(6) DEFAULT NULL,
  `otp_expire` datetime DEFAULT NULL,
  `is_verified` tinyint(4) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`Id`, `fullname`, `email`, `username`, `password`, `email_verified`, `otp_code`, `otp_expire`, `is_verified`) VALUES
(17, 'rahi ahmed', 'mah@2', 'mahbubur', '$2y$10$/vI0TfPB2QyU2mz.SM2.KOC12uuaFJ4M2AWGqaUTG5EBLGXynUN0e', 0, NULL, NULL, 0),
(20, 'Rahi Rahman', 'rahi@125', 'rahi125', '$2y$10$yve9X1ugR1YkwrHowh93b.yuAKcj2FZFP8arCWKCKoTKaGRUnrE7i', 0, NULL, NULL, 0),
(21, 'Nadim Ahmed', 'na8064@gmail.com', 'Nadim Ahmed', '$2y$10$3l/NSjn8mEGLqYV9T3Bkme4wohrDDcWvmvKVDSuQtjTRxc7r9cgvO', 0, NULL, NULL, 0),
(25, 'Kabir ahmed', 'kabir1212@gmail.com', 'Kabir12', '$2y$10$xCcAxpNG5OY3V4bCywswe.8bgukdTXpA3nvPxWTUaV2ef/0GG4NPa', 0, NULL, NULL, 0),
(28, 'nadim ahmed', 'na8064@gmail.com', 'nadim ahmed', '$2y$10$kq.LDxUSohqkBIKl0.WiuuKYiliZyms3sNYCiCKI43iIIN4zIAvKO', 0, NULL, NULL, 0),
(29, 'nadim ahmed', 'na8064@gmail.com', 'nadim ahmed', '$2y$10$PMZiB.nB1IlzDTip5OQm3O1yxUj1ApzfmfQ6sr9DAb0BHI9dEttla', 0, NULL, NULL, 0),
(30, 'jony bhai', 'joni@gmail.com', 'jony@', '$2y$10$FYOIXXj2i3CnvurzuPLKeu.1jCD0gZx9q8AmcW5BmwVSZT80URIj6', 0, NULL, NULL, 0),
(32, 'Jibon chowdhury', 'jibon21@gmail.com', 'Jibon', '$2y$10$w2D9lEwESz1YRfbkZKyDVO3J38W36JKosGnR6BuhhebJcMyl3Ddhu', 0, NULL, NULL, 0),
(33, 'Sultan Ahmed', 'sultan@gmail.com', 'sultan', '$2y$10$4TOwcmtLkdy5YfATsa0kEuW2SyXQU1BGbcJrx/ePWHtm5H4T1J2Ne', 0, NULL, NULL, 0),
(34, 'Murad Ahmed Tahmim', 'muradahmedtahmim@gmail.com', 'Murad', '$2y$10$VjZY8nD7/oHj3nKeukMMBuzBnjlfO41T1VFsbm4GdZsfr3XHAotlS', 0, NULL, NULL, 0),
(71, 'Rahi Rahman', 'mahbuburrahmanrahi2@gmail.com', 'Kabir1234', '$2y$10$pDT4odfHXXUdy5sxVpzwjupSNHG3yDrlXpyxHJMxuA4eCr7nfVZae', 0, NULL, NULL, 1),
(79, 'Redwan', 'redwanhussan844@gmail.com', 'redwan', '$2y$10$OdETVRila6xx0m.TpJahuOKYOPglevRI7K3ukndTmY1hpwC0wkNAG', 0, NULL, NULL, 1),
(83, 'Mr. Nadim Ahmed', 'rahissss99@gmail.com', 'Nadim-Rahi', '$2y$10$aa/2MSfLpwa7QNp807w2gesOGwULhnT10QZz9m5R/3gP2RFSqlFAa', 0, NULL, NULL, 1),
(84, 'Murad Ahmed Tahmim', 'mahbuburchowdhury7@gmail.com', 'Rahi', '$2y$10$0tR1K3MW/FXoZJwdUxffLuJawZ58Mpr9i8L6ZG8jaMhY6vsGSiOwO', 0, NULL, NULL, 1),
(85, 'Nadim Ahmed', 'na8066518@gmail.com', 'nadiim', '$2y$10$TG4UrjdPETg48eJYp8zEperl2Y8YXY118lMfs8mZD/uALjtRP8cjO', 0, NULL, NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_id` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `contact`
--
ALTER TABLE `contact`
  ADD PRIMARY KEY (`Id`);

--
-- Indexes for table `donors`
--
ALTER TABLE `donors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `request_replies`
--
ALTER TABLE `request_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`Id`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `contact`
--
ALTER TABLE `contact`
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `donors`
--
ALTER TABLE `donors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `request_replies`
--
ALTER TABLE `request_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=86;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `donors`
--
ALTER TABLE `donors`
  ADD CONSTRAINT `donors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`Id`) ON DELETE CASCADE;

--
-- Constraints for table `request_replies`
--
ALTER TABLE `request_replies`
  ADD CONSTRAINT `request_replies_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`Id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
