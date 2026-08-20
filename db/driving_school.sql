-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 18, 2026 at 04:31 PM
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
-- Database: `driving_school`
--

-- --------------------------------------------------------

--
-- Table structure for table `trainees_form5`
--

CREATE TABLE `trainees_form5` (
  `id` int(11) NOT NULL,
  `enroll_number` varchar(50) DEFAULT NULL,
  `certificate_number` varchar(100) DEFAULT NULL,
  `form14_id` int(11) DEFAULT NULL,
  `trainee_name` varchar(100) DEFAULT NULL,
  `relative_name` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `mobile_no` varchar(15) DEFAULT NULL,
  `vehicle_class` varchar(50) DEFAULT NULL,
  `enrolment_date` date DEFAULT NULL,
  `license_no` varchar(50) DEFAULT NULL,
  `license_valid_till` date DEFAULT NULL,
  `issuing_authority` varchar(100) DEFAULT NULL,
  `course_completion_date` date DEFAULT NULL,
  `test_pass_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` enum('active','archived') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `trainees_fuel_efficient`
--

CREATE TABLE `trainees_fuel_efficient` (
  `id` int(11) NOT NULL,
  `trainee_name` varchar(100) NOT NULL,
  `relative_name` varchar(100) DEFAULT NULL,
  `mobile_no` varchar(20) DEFAULT NULL,
  `aadhaar_no` varchar(20) DEFAULT NULL,
  `aadhaar_app_no` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `enrolment_date` date DEFAULT NULL,
  `register_serial_no` varchar(50) DEFAULT NULL,
  `training_from_date` date DEFAULT NULL,
  `training_to_date` date DEFAULT NULL,
  `status` enum('active','archived') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trainees_fuel_efficient`
--

INSERT INTO `trainees_fuel_efficient` (`id`, `trainee_name`, `relative_name`, `mobile_no`, `aadhaar_no`, `aadhaar_app_no`, `address`, `enrolment_date`, `register_serial_no`, `training_from_date`, `training_to_date`, `status`) VALUES
(6, 'sfsadf', 'safsadf', '123456789', 'fsadfsad', '', 'safadfsafd sfasdf ssa df sdas fs sa fsd af safas fsd fsda fsa fsf as fsd fasfds  sfsa s fsa sa sdf sda sdf ', '2026-08-01', '0001', '2026-08-01', '2026-08-03', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `trainees_main`
--

CREATE TABLE `trainees_main` (
  `id` int(11) NOT NULL,
  `enroll_number` varchar(50) DEFAULT NULL,
  `trainee_name` varchar(100) NOT NULL,
  `relative_name` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `mobile_no` varchar(15) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `vehicle_class` varchar(50) DEFAULT NULL,
  `enrolment_date` date DEFAULT NULL,
  `learner_license_no` varchar(50) DEFAULT NULL,
  `learner_expiry` date DEFAULT NULL,
  `course_completion_date` date DEFAULT NULL,
  `test_pass_date` date DEFAULT NULL,
  `driving_license_no` varchar(50) DEFAULT NULL,
  `dl_issue_date` date DEFAULT NULL,
  `issuing_authority` varchar(100) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('active','archived') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trainees_main`
--

INSERT INTO `trainees_main` (`id`, `enroll_number`, `trainee_name`, `relative_name`, `address`, `mobile_no`, `dob`, `vehicle_class`, `enrolment_date`, `learner_license_no`, `learner_expiry`, `course_completion_date`, `test_pass_date`, `driving_license_no`, `dl_issue_date`, `issuing_authority`, `remarks`, `photo_path`, `status`) VALUES
(18, 'HDS/0001', 'fsadf', 'sdfasdf', 'safs', 'sdfasd', '0004-03-03', 'sdf', '0003-03-03', NULL, NULL, '0003-03-03', NULL, '32432', '0003-03-03', '332323', '', 'uploads/1787060466_webcam_3920.png', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `trainees_form5`
--
ALTER TABLE `trainees_form5`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `form14_id` (`form14_id`);

--
-- Indexes for table `trainees_fuel_efficient`
--
ALTER TABLE `trainees_fuel_efficient`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `trainees_main`
--
ALTER TABLE `trainees_main`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `trainees_form5`
--
ALTER TABLE `trainees_form5`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `trainees_fuel_efficient`
--
ALTER TABLE `trainees_fuel_efficient`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `trainees_main`
--
ALTER TABLE `trainees_main`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
