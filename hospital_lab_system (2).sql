-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 26, 2026 at 08:06 AM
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
-- Database: `hospital_lab_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `table_affected` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `timestamp` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `table_affected`, `record_id`, `timestamp`) VALUES
(1, 11, 'deactivated staff account', 'users', 7, '2026-10-27 00:19:41'),
(2, 11, 'approved or activated staff account', 'users', 7, '2026-10-27 00:19:44');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `department_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`department_id`, `name`, `description`) VALUES
(1, 'Hematology', 'Blood-related tests'),
(2, 'Microbiology', 'Infection and microorganism tests'),
(3, 'Biochemistry', 'Chemical analysis of body fluids');

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `doctor_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `specialization` varchar(100) DEFAULT NULL,
  `license_no` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`doctor_id`, `user_id`, `specialization`, `license_no`) VALUES
(1, 2, 'General Practice', 'LIC-1001');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `invoice_id` int(11) NOT NULL,
  `lab_order_id` int(11) DEFAULT NULL,
  `patient_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `payment_status` enum('unpaid','paid','partial') DEFAULT 'unpaid',
  `created_at` datetime DEFAULT current_timestamp(),
  `due_date` datetime DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `paid_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lab_orders`
--

CREATE TABLE `lab_orders` (
  `lab_order_id` int(11) NOT NULL,
  `patient_id` int(11) DEFAULT NULL,
  `doctor_id` int(11) DEFAULT NULL,
  `order_date` datetime DEFAULT current_timestamp(),
  `status` enum('pending','sample_collected','in_progress','completed','cancelled') DEFAULT 'pending',
  `urgency` enum('routine','urgent') DEFAULT 'routine',
  `notes` text DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `cancelled_by` int(11) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lab_orders`
--

INSERT INTO `lab_orders` (`lab_order_id`, `patient_id`, `doctor_id`, `order_date`, `status`, `urgency`, `notes`, `completed_at`) VALUES
(1, 1, 1, '2026-08-27 16:00:16', 'pending', 'routine', NULL, NULL),
(2, 1, NULL, '2026-10-12 12:41:05', 'pending', 'urgent', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lab_order_tests`
--

CREATE TABLE `lab_order_tests` (
  `lab_order_test_id` int(11) NOT NULL,
  `lab_order_id` int(11) DEFAULT NULL,
  `test_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lab_order_tests`
--

INSERT INTO `lab_order_tests` (`lab_order_test_id`, `lab_order_id`, `test_id`) VALUES
(1, 1, 1),
(2, 1, 3),
(3, 2, 2);

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `patient_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `dob` date DEFAULT NULL,
  `gender` enum('M','F','Other') DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `registered_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`patient_id`, `full_name`, `dob`, `gender`, `phone`, `address`, `registered_at`) VALUES
(1, 'Alice Kamau', '1990-05-14', 'F', '0712345678', 'Nairobi, Kenya', '2026-08-27 16:00:16'),
(2, 'Brian Otieno', '1985-11-02', 'M', '0798765432', 'Kisumu, Kenya', '2026-08-27 16:00:16'),
(4, 'Mira jael', '2003-02-12', 'M', '0778380469', 'Hoima', '2026-10-12 12:38:50');

-- --------------------------------------------------------

--
-- Table structure for table `rate_limits`
--

CREATE TABLE `rate_limits` (
  `id` int(11) NOT NULL,
  `identifier` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rate_limits`
--

INSERT INTO `rate_limits` (`id`, `identifier`, `created_at`) VALUES
(156, 'api_10.254.150.248', '2026-10-26 21:18:15');

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `result_id` int(11) NOT NULL,
  `lab_order_test_id` int(11) DEFAULT NULL,
  `result_value` decimal(10,2) DEFAULT NULL,
  `is_abnormal` tinyint(1) DEFAULT 0,
  `entered_by` int(11) DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `entered_at` datetime DEFAULT current_timestamp(),
  `verified_at` datetime DEFAULT NULL,
  `status` enum('draft','verified') DEFAULT 'draft',
  `comments` text DEFAULT NULL,
  `result_status` enum('normal','abnormal','critical') NOT NULL DEFAULT 'normal'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`) VALUES
(1, 'admin'),
(2, 'doctor'),
(5, 'pathologist'),
(4, 'receptionist'),
(3, 'technician');

-- --------------------------------------------------------

--
-- Table structure for table `samples`
--

CREATE TABLE `samples` (
  `sample_id` int(11) NOT NULL,
  `lab_order_id` int(11) DEFAULT NULL,
  `sample_type_id` int(11) DEFAULT NULL,
  `sample_code` varchar(50) DEFAULT NULL,
  `collected_by` int(11) DEFAULT NULL,
  `collected_at` datetime DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `status` enum('collected','received','processing','done','rejected') DEFAULT 'collected'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sample_types`
--

CREATE TABLE `sample_types` (
  `sample_type_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `handling_notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sample_types`
--

INSERT INTO `sample_types` (`sample_type_id`, `name`, `handling_notes`) VALUES
(1, 'Blood', 'Store at 2-8°C, process within 24 hours'),
(2, 'Urine', 'Process within 2 hours of collection'),
(3, 'Stool', 'Use sterile container'),
(4, 'Swab', 'Keep in transport medium');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('email_notifications', '1', '2026-09-11 13:21:31'),
('sms_notifications', '1', '2026-09-11 13:21:31'),
('system_name', 'MY Hospital Lab Management System', '2026-09-11 13:21:31'),
('timezone', 'Africa/Nairobi', '2026-09-11 13:21:31');

-- --------------------------------------------------------

-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` varchar(255) NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `test_catalog`
--

CREATE TABLE `test_catalog` (
  `test_id` int(11) NOT NULL,
  `test_name` varchar(100) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `sample_type_id` int(11) DEFAULT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `normal_range_min` decimal(10,2) DEFAULT NULL,
  `normal_range_max` decimal(10,2) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `turnaround_hours` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `test_catalog`
--

INSERT INTO `test_catalog` (`test_id`, `test_name`, `department_id`, `sample_type_id`, `unit`, `normal_range_min`, `normal_range_max`, `price`, `turnaround_hours`) VALUES
(1, 'Hemoglobin Test', 1, 1, 'g/dL', 13.00, 17.00, 300.00, 2),
(2, 'Malaria Test', 1, 1, 'positive/negative', NULL, NULL, 300.00, 2),
(3, 'Blood Sugar Test', 3, 1, 'mmol/L', 4.00, 7.80, 250.00, 2),
(4, 'Urinalysis', 3, 2, 'pH', 4.50, 8.00, 250.00, 3);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `token` varchar(255) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expiry` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `role_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `phone`, `password`, `token`, `reset_token`, `reset_expiry`, `last_login`, `role_id`, `department_id`, `is_active`, `created_at`) VALUES
(2, 'Dr. Jane Doe', 'jane.doe@lab.com', NULL, 'hashed_password_here', NULL, NULL, NULL, NULL, 2, 1, 0, '2026-08-27 16:00:16'),
(7, 'Kawuma Edward', 'kawumaedward100@gmail.com', '0709042834', '$2y$12$AlYBs.Ddg03oZJ/RdNDrh.u16ED0tbmqF.yU7yd5uKnUnSo4CwvaK', '50c6b59832a39bda0cdaa3b3f3c59aa4a8f60fd4839f4b6d33d7ba6760cf7261', '68b2fdf6524d44ea68350fb16d0ed44c62c1e154c29661ba67bc666f43b3d747', '2026-09-05 17:55:49', '2026-10-27 00:17:37', 3, NULL, 1, '2026-09-03 18:58:18'),
(9, 'kemigisa Marion', 'robinahmuganyizi1@gmail.com', '0757075552', '$2y$12$ZGkWZ1CHR91eQMZwAd3Rk.NYyXW1vvPC933UMTkY1AyzXgnoOK76C', '4f98080097412b300562b205eb498abdd6417e502b7585c5ed9f2c1e9d088474', NULL, NULL, '2026-10-26 21:08:59', 4, NULL, 1, '2026-09-05 21:15:23'),
(11, 'kobugabe Brenda', 'kawumaeddie16@gmail.com', '0709042834', '$2y$12$80LIqO0FHvZc3OR29ziFhe5oY/94sgI58lxPfB1f.5QOmWhN54WGe', '45c0b97ab7b185c989d812f44b3b8c893480aa8d67ee47f5f1000f3877d931b0', NULL, NULL, '2026-10-27 00:18:45', 1, NULL, 1, '2026-09-05 21:24:04'),
(12, 'muganyizi robinah', 'muganyizirobinah2004@gmail.com', '0709042834', '$2y$12$/wDVPOkytwx7byYpeeiaq.XAHNJ78898qcPvKirp0rjHth7J8jY2u', NULL, NULL, NULL, '2026-10-07 21:13:37', 5, NULL, 1, '2026-09-11 15:40:46'),
(13, 'katusabe Annet', 'annetk@gmail.com', '0709042834', '$2y$12$vM0xtMINeWY9j.ZuXl4ZquHJXuTPlTt7UI5b1IbGBCwsJ9XEJEsv2', NULL, NULL, NULL, '2026-10-27 00:16:01', 2, NULL, 1, '2026-09-11 15:42:37'),
(21, 'Favor Patrick', 'favor@gmail.com', '0757075552', '$2y$12$RAuNV9ja918tVUu4CxfDzu.omKAYOlcJNYtKUV5fnY12qBKM2WHVK', NULL, NULL, NULL, NULL, 5, NULL, 0, '2026-10-28 20:34:32'),
(22, 'Muganyizi Robinah', 'robinah@gmail.com', '0757075552', '$2y$12$maGPj1532/aPeTupDtvejOn.l1M.M6L7vdDHPdJquzfsJtVvpcEEO', NULL, NULL, NULL, NULL, 3, NULL, 0, '2026-10-28 20:36:10'),
(23, 'Football pitch', 'Trevor@gmail.com', '0757075552', '$2y$12$GobDjOsJvdRn1AjL/1SbU.S6uEKUsY4TfC0ZDQ5aCKI/BKYVM1COS', NULL, NULL, NULL, NULL, 3, NULL, 0, '2026-10-28 20:37:13');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`department_id`);

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`doctor_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`invoice_id`),
  ADD KEY `lab_order_id` (`lab_order_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `paid_by` (`paid_by`),
  ADD KEY `idx_payment_status` (`payment_status`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `lab_orders`
--
ALTER TABLE `lab_orders`
  ADD PRIMARY KEY (`lab_order_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `doctor_id` (`doctor_id`),
  ADD KEY `cancelled_by` (`cancelled_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_urgency` (`urgency`),
  ADD KEY `idx_order_date` (`order_date`);

--
-- Indexes for table `lab_order_tests`
--
ALTER TABLE `lab_order_tests`
  ADD PRIMARY KEY (`lab_order_test_id`),
  ADD KEY `lab_order_id` (`lab_order_id`),
  ADD KEY `test_id` (`test_id`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`patient_id`),
  ADD KEY `idx_full_name` (`full_name`),
  ADD KEY `idx_phone` (`phone`);

--
-- Indexes for table `rate_limits`
--
ALTER TABLE `rate_limits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_identifier_created` (`identifier`,`created_at`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`result_id`),
  ADD KEY `lab_order_test_id` (`lab_order_test_id`),
  ADD KEY `entered_by` (`entered_by`),
  ADD KEY `verified_by` (`verified_by`),
  ADD KEY `idx_status_results` (`status`),
  ADD KEY `idx_verified_at` (`verified_at`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `samples`
--
ALTER TABLE `samples`
  ADD PRIMARY KEY (`sample_id`),
  ADD UNIQUE KEY `sample_code` (`sample_code`),
  ADD KEY `lab_order_id` (`lab_order_id`),
  ADD KEY `sample_type_id` (`sample_type_id`),
  ADD KEY `collected_by` (`collected_by`);

--
-- Indexes for table `sample_types`
--
ALTER TABLE `sample_types`
  ADD PRIMARY KEY (`sample_type_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_notifications_read_created` (`is_read`,`created_at`);

--
-- Indexes for table `test_catalog`
--
ALTER TABLE `test_catalog`
  ADD PRIMARY KEY (`test_id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `sample_type_id` (`sample_type_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `department_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `doctors`
--
ALTER TABLE `doctors`
  MODIFY `doctor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `invoice_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lab_orders`
--
ALTER TABLE `lab_orders`
  MODIFY `lab_order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `lab_order_tests`
--
ALTER TABLE `lab_order_tests`
  MODIFY `lab_order_test_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `patient_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `rate_limits`
--
ALTER TABLE `rate_limits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=157;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `result_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `samples`
--
ALTER TABLE `samples`
  MODIFY `sample_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sample_types`
--
ALTER TABLE `sample_types`
  MODIFY `sample_type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `test_catalog`
--
ALTER TABLE `test_catalog`
  MODIFY `test_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `doctors`
--
ALTER TABLE `doctors`
  ADD CONSTRAINT `doctors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`lab_order_id`) REFERENCES `lab_orders` (`lab_order_id`),
  ADD CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`),
  ADD CONSTRAINT `invoices_ibfk_3` FOREIGN KEY (`paid_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `lab_orders`
--
ALTER TABLE `lab_orders`
  ADD CONSTRAINT `lab_orders_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`),
  ADD CONSTRAINT `lab_orders_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`doctor_id`),
  ADD CONSTRAINT `lab_orders_ibfk_3` FOREIGN KEY (`cancelled_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `lab_order_tests`
--
ALTER TABLE `lab_order_tests`
  ADD CONSTRAINT `lab_order_tests_ibfk_1` FOREIGN KEY (`lab_order_id`) REFERENCES `lab_orders` (`lab_order_id`),
  ADD CONSTRAINT `lab_order_tests_ibfk_2` FOREIGN KEY (`test_id`) REFERENCES `test_catalog` (`test_id`);

--
-- Constraints for table `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_ibfk_1` FOREIGN KEY (`lab_order_test_id`) REFERENCES `lab_order_tests` (`lab_order_test_id`),
  ADD CONSTRAINT `results_ibfk_2` FOREIGN KEY (`entered_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `results_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `samples`
--
ALTER TABLE `samples`
  ADD CONSTRAINT `samples_ibfk_1` FOREIGN KEY (`lab_order_id`) REFERENCES `lab_orders` (`lab_order_id`),
  ADD CONSTRAINT `samples_ibfk_2` FOREIGN KEY (`sample_type_id`) REFERENCES `sample_types` (`sample_type_id`),
  ADD CONSTRAINT `samples_ibfk_3` FOREIGN KEY (`collected_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `test_catalog`
--
ALTER TABLE `test_catalog`
  ADD CONSTRAINT `test_catalog_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `test_catalog_ibfk_2` FOREIGN KEY (`sample_type_id`) REFERENCES `sample_types` (`sample_type_id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`),
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
