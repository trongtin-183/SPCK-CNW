-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 09, 2026 at 12:16 PM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `nhom2`
--

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int NOT NULL,
  `created_by` int NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exams`
--

INSERT INTO `exams` (`id`, `created_by`, `title`, `description`, `status`, `created_at`) VALUES
(1, 14, '12345', '32132321', '32', '2026-12-01 10:08:44'),
(2, 14, 'Đề thi cuối kì', 'kết thúc học phần', 'published', '2026-12-09 06:54:43');

-- --------------------------------------------------------

--
-- Table structure for table `exam_questions`
--

CREATE TABLE `exam_questions` (
  `exam_id` int NOT NULL,
  `question_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_questions`
--

INSERT INTO `exam_questions` (`exam_id`, `question_id`) VALUES
(2, 5),
(2, 6),
(2, 7),
(2, 10);

-- --------------------------------------------------------

--
-- Table structure for table `exam_sessions`
--

CREATE TABLE `exam_sessions` (
  `id` int NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_at` datetime NOT NULL,
  `end_at` datetime NOT NULL,
  `capacity` int NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_sessions`
--

INSERT INTO `exam_sessions` (`id`, `title`, `start_at`, `end_at`, `capacity`, `status`, `created_by`, `created_at`) VALUES
(1, '123', '2026-12-01 10:12:54', '2026-12-30 17:12:54', 30, 'ôk', 14, '2026-12-01 10:13:16'),
(2, 'Kì thi cuối kì', '2026-10-12 12:32:00', '2026-10-12 15:16:00', 30, 'scheduled', 14, '2026-12-09 07:53:12'),
(3, 'kì thi cuối kì', '2026-12-10 03:21:00', '2026-12-10 06:05:00', 50, 'scheduled', 14, '2026-12-09 07:53:39'),
(4, 'tên', '2026-12-09 15:50:00', '2026-12-09 18:34:00', 20, 'scheduled', 14, '2026-12-09 07:54:35'),
(5, '123', '2026-12-09 14:00:00', '2026-12-09 16:44:00', 2, 'scheduled', 14, '2026-12-09 07:55:00');

-- --------------------------------------------------------

--
-- Table structure for table `materials`
--

CREATE TABLE `materials` (
  `id` int NOT NULL,
  `skill` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Reading hoặc listening',
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Tiêu đề',
  `topic` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Chủ đề',
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Nội dung bài đọc',
  `audio_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Đường dẫn file nghe'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `materials`
--

INSERT INTO `materials` (`id`, `skill`, `title`, `topic`, `content`, `audio_path`) VALUES
(1, 'Reading', 'TItle', 'chủ đề', 'nội dung câu hỏi', ''),
(6, 'listening', '123', '22', NULL, 'audio/section_4_14493b1299.wav'),
(7, 'listening', '123', '22', NULL, 'audio/section_1_aea10c968b.mp3'),
(8, 'listening', 'ww', '213', NULL, 'audio/section_3_e4490fbb5e.wav'),
(9, 'listening', 'ok', 'education', NULL, 'audio/section_3_e4490fbb5e.wav'),
(10, 'reading', 'Đọc', 'work', 'vujdsavhdashjvdsnkvncxvnmcxvm,zcxvcxzvcxzvcxvcxzvxczvcxz', NULL),
(11, 'listening', '321321', '321321', NULL, 'audio/section_4_14493b1299.wav'),
(12, 'listening', '111', '22', NULL, 'audio/section_3_e4490fbb5e.wav'),
(13, 'listening', '2321', '3', NULL, 'audio/section_4_14493b1299.wav'),
(14, 'listening', '2321', '3', NULL, 'audio/section_4_14493b1299.wav');

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `id` int NOT NULL,
  `material_id` int DEFAULT NULL,
  `skill` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `question_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `correct_answer` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `explanation` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `questions`
--

INSERT INTO `questions` (`id`, `material_id`, `skill`, `question_type`, `content`, `correct_answer`, `explanation`) VALUES
(2, 6, 'listening', 'multiple_choice', '321', NULL, '23'),
(3, 7, 'listening', 'multiple_choice', '222', NULL, '22'),
(4, 8, 'listening', 'fill_blank', 'ewq', 'ewq', 'ưqq'),
(5, 9, 'listening', 'multiple_select', '2212', NULL, 'ngu'),
(6, 10, 'reading', 'matching', '1 là 2', '[{\"left\":\"221\",\"right\":\"2121\"},{\"left\":\"21\",\"right\":\"2121\"},{\"left\":\"22\",\"right\":\"222\"}]', '22121'),
(7, NULL, 'writing', 'writing_prompt', 'csadasdsadsadsa', NULL, NULL),
(8, NULL, 'speaking', 'speaking_prompt', '321321', NULL, NULL),
(9, NULL, 'speaking', 'speaking_prompt', '321321', NULL, NULL),
(10, NULL, 'speaking', 'speaking_prompt', '321321', NULL, NULL),
(11, NULL, 'speaking', 'speaking_prompt', '111', NULL, NULL),
(12, NULL, 'speaking', 'speaking_prompt', '111', NULL, NULL),
(13, NULL, 'speaking', 'speaking_prompt', '111', NULL, NULL),
(14, 11, 'listening', 'multiple_select', '231321', NULL, '2112'),
(15, 12, 'listening', 'fill_blank', '232', '23', '222'),
(16, 13, 'listening', 'matching', '321', '[{\"left\":\"321\",\"right\":\"321\"},{\"left\":\"1321\",\"right\":\"32\"}]', '321222'),
(17, 14, 'listening', 'matching', '321', '[{\"left\":\"321\",\"right\":\"321\"},{\"left\":\"1321\",\"right\":\"32\"}]', '321222');

-- --------------------------------------------------------

--
-- Table structure for table `question_options`
--

CREATE TABLE `question_options` (
  `id` int NOT NULL,
  `question_id` int NOT NULL,
  `option_label` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `option_content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `question_options`
--

INSERT INTO `question_options` (`id`, `question_id`, `option_label`, `option_content`, `is_correct`) VALUES
(1, 2, 'A', '1', 1),
(2, 2, 'B', '2', 0),
(3, 2, 'C', '1', 0),
(4, 2, 'D', '1', 0),
(5, 3, 'A', '222', 0),
(6, 3, 'B', '2', 0),
(7, 3, 'C', '1', 0),
(8, 3, 'D', '1', 1),
(9, 5, 'A', '21', 0),
(10, 5, 'B', '2', 0),
(11, 5, 'C', '1', 1),
(12, 5, 'D', '2', 1),
(13, 14, 'A', '21', 0),
(14, 14, 'B', '21', 1),
(15, 14, 'C', '21', 1),
(16, 14, 'D', '21', 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ho_ten` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `ho_ten`, `role`, `created_at`) VALUES
(10, 'trongtin183', '$2y$10$9GNwY4oKh5yVe.fAy8exZ.yz8fmncwmMzsyQd55mWEg.qMwCjPaO.', 'Phạm Trọng Tín', 'student', '2026-12-01 06:01:21'),
(11, '123', '$2y$10$rG7LdGSQlkliTIXpPCAIieHBnQEM4cUaSG0iRMJ3DF6vbkrgY0nQq', 'ok', 'student', '2026-12-01 06:01:56'),
(12, '1', '$2y$10$gAD6ilpgebnLfHXjeE3Xz.qI595/I28v4R13/AKIM2QY37nSyER2i', '1', 'student', '2026-12-01 08:41:41'),
(14, 'teacher', '$2y$10$E2NS2I/2/LrGNLBssOqGZOnOtDYgBLdUtF.NQwK4oBIbWvSfYd3yK', 'Tín', 'teacher', '2026-12-01 08:46:18'),
(15, '111', '$2y$10$VEzOKlgW5cNT/jX0BpJ5U..hOTHhCuMgU0GubgiUBLYtsxZQKIHRm', 'ok', 'student', '2026-12-01 09:16:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_exams_created_by` (`created_by`);

--
-- Indexes for table `exam_questions`
--
ALTER TABLE `exam_questions`
  ADD KEY `exam_id` (`exam_id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `materials`
--
ALTER TABLE `materials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `material_id` (`material_id`);

--
-- Indexes for table `question_options`
--
ALTER TABLE `question_options`
  ADD PRIMARY KEY (`id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `materials`
--
ALTER TABLE `materials`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `question_options`
--
ALTER TABLE `question_options`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `exams`
--
ALTER TABLE `exams`
  ADD CONSTRAINT `fk_exams_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `exam_questions`
--
ALTER TABLE `exam_questions`
  ADD CONSTRAINT `exam_questions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `exam_questions_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  ADD CONSTRAINT `exam_sessions_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `question_options`
--
ALTER TABLE `question_options`
  ADD CONSTRAINT `question_options_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
