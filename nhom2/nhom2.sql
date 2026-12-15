-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 15, 2026 at 09:48 AM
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
-- Table structure for table `attempts`
--

CREATE TABLE `attempts` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `session_id` int DEFAULT NULL,
  `exam_id` int DEFAULT NULL,
  `attempt_type` int NOT NULL,
  `skill` int NOT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime NOT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attempt_answers`
--

CREATE TABLE `attempt_answers` (
  `attempt_id` int NOT NULL,
  `question_id` int NOT NULL,
  `answer` longtext COLLATE utf8mb4_unicode_ci,
  `audio_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `revision` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attempt_materials`
--

CREATE TABLE `attempt_materials` (
  `attempt_id` int NOT NULL,
  `skill` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `part_no` tinyint NOT NULL,
  `material_id` int NOT NULL,
  `content_snapshot` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `audio_path_snapshot` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attempt_questions`
--

CREATE TABLE `attempt_questions` (
  `attempt_id` int NOT NULL,
  `question_id` int NOT NULL,
  `skill` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` smallint NOT NULL,
  `material_part_no` tinyint DEFAULT NULL,
  `question_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content_snapshot` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options_snapshot` json DEFAULT NULL,
  `correct_answer_snapshot` text COLLATE utf8mb4_unicode_ci,
  `explanation_snapshot` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attempt_sections`
--

CREATE TABLE `attempt_sections` (
  `attempt_id` int NOT NULL,
  `skill` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `duration_minutes` smallint NOT NULL,
  `started_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL,
  `submitted_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int NOT NULL,
  `created_by` int NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exams`
--

INSERT INTO `exams` (`id`, `created_by`, `title`, `description`, `status`) VALUES
(5, 14, '321', '321', 'published');

-- --------------------------------------------------------

--
-- Table structure for table `exam_questions`
--

CREATE TABLE `exam_questions` (
  `exam_id` int NOT NULL,
  `question_id` int NOT NULL,
  `position` smallint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_questions`
--

INSERT INTO `exam_questions` (`exam_id`, `question_id`, `position`) VALUES
(5, 18, 11),
(5, 19, 12),
(5, 20, 13),
(5, 21, 14),
(5, 22, 15),
(5, 23, 16),
(5, 24, 17),
(5, 25, 18),
(5, 26, 19),
(5, 27, 20),
(5, 28, 31),
(5, 29, 32),
(5, 30, 33),
(5, 31, 34),
(5, 32, 35),
(5, 33, 36),
(5, 34, 37),
(5, 35, 38),
(5, 36, 39),
(5, 37, 40),
(5, 38, 42),
(5, 39, 44),
(5, 40, 1),
(5, 41, 2),
(5, 42, 3),
(5, 43, 4),
(5, 44, 5),
(5, 45, 6),
(5, 46, 7),
(5, 47, 8),
(5, 48, 9),
(5, 49, 10),
(5, 50, 21),
(5, 51, 22),
(5, 52, 23),
(5, 53, 24),
(5, 54, 25),
(5, 55, 26),
(5, 56, 27),
(5, 57, 28),
(5, 58, 29),
(5, 59, 30),
(5, 60, 41),
(5, 61, 43);

-- --------------------------------------------------------

--
-- Table structure for table `exam_sessions`
--

CREATE TABLE `exam_sessions` (
  `id` int NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `started_at` datetime NOT NULL,
  `entry_deadline_at` datetime NOT NULL,
  `ended_at` datetime NOT NULL,
  `capacity` int NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_sessions`
--

INSERT INTO `exam_sessions` (`id`, `title`, `started_at`, `entry_deadline_at`, `ended_at`, `capacity`, `status`) VALUES
(6, 'Kỳ thi tốt nghiệp', '3345-12-04 16:32:00', '3345-12-04 16:42:00', '3345-12-04 19:07:00', 33, 'scheduled'),
(7, '32332', '4444-12-31 16:23:00', '4444-12-31 16:33:00', '4444-12-31 18:58:00', 33, 'cancelled'),
(8, '123', '2026-12-12 22:20:00', '2026-12-12 22:30:00', '2026-12-13 00:55:00', 333, 'scheduled');

-- --------------------------------------------------------

--
-- Table structure for table `exam_session_registrations`
--

CREATE TABLE `exam_session_registrations` (
  `session_id` int NOT NULL,
  `user_id` int NOT NULL,
  `registered_at` timestamp NOT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `grades`
--

CREATE TABLE `grades` (
  `id` int NOT NULL,
  `attempt_id` int NOT NULL,
  `skill` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grader_id` int DEFAULT NULL,
  `correct_count` smallint DEFAULT NULL,
  `question_count` smallint DEFAULT NULL,
  `band` decimal(3,1) DEFAULT NULL,
  `feedback` text COLLATE utf8mb4_unicode_ci,
  `graded_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `grade_criteria_scores`
--

CREATE TABLE `grade_criteria_scores` (
  `grade_id` int NOT NULL,
  `criterion_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_no` tinyint NOT NULL,
  `score` decimal(3,1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `materials`
--

CREATE TABLE `materials` (
  `id` int NOT NULL,
  `skill` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Reading hoặc listening',
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Tiêu đề',
  `topic_id` int NOT NULL COMMENT 'Chủ đề',
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Nội dung bài đọc',
  `audio_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Đường dẫn file nghe'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `materials`
--

INSERT INTO `materials` (`id`, `skill`, `title`, `topic_id`, `content`, `audio_path`) VALUES
(16, 'listening', 'nghe đi rồi biết', 1, NULL, 'audio/section_4_14493b1299.wav'),
(17, 'reading', '1', 1, '1', NULL),
(18, 'listening', '321', 10, NULL, 'audio/Track 2 Test 1 Section 1.mp3'),
(19, 'reading', '32', 9, '1321', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `id` int NOT NULL,
  `material_id` int DEFAULT NULL,
  `topic_id` int DEFAULT NULL,
  `skill` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` smallint DEFAULT NULL,
  `question_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `correct_answer` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `explanation` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `questions`
--

INSERT INTO `questions` (`id`, `material_id`, `topic_id`, `skill`, `position`, `question_type`, `content`, `correct_answer`, `explanation`) VALUES
(18, 16, NULL, 'listening', 1, 'multiple_select', '3213', NULL, 'không'),
(19, 16, NULL, 'listening', 2, 'multiple_select', '6653', NULL, NULL),
(20, 16, NULL, 'listening', 3, 'fill_blank', '321', '321', '2321'),
(21, 16, NULL, 'listening', 4, 'multiple_select', '321', NULL, '22'),
(22, 16, NULL, 'listening', 5, 'multiple_choice', '3232', NULL, '3232'),
(23, 16, NULL, 'listening', 6, 'multiple_choice', '32131', NULL, '333'),
(24, 16, NULL, 'listening', 7, 'multiple_choice', '13213', NULL, NULL),
(25, 16, NULL, 'listening', 8, 'multiple_choice', '43244', NULL, '3'),
(26, 16, NULL, 'listening', 9, 'multiple_choice', '3635', NULL, '6'),
(27, 16, NULL, 'listening', 10, 'multiple_choice', '36', NULL, '6'),
(28, 17, NULL, 'reading', 1, 'multiple_choice', '1', NULL, '1123'),
(29, 17, NULL, 'reading', 2, 'multiple_select', '321', NULL, '213213'),
(30, 17, NULL, 'reading', 3, 'matching', '3213', '[{\"left\":\"12\",\"right\":\"213\"},{\"left\":\"2132\",\"right\":\"213\"}]', '12312'),
(31, 17, NULL, 'reading', 4, 'matching', '3213', '[{\"left\":\"2132\",\"right\":\"1\"},{\"left\":\"23321312\",\"right\":\"211123\"},{\"left\":\"2131\",\"right\":\"1\"}]', '4'),
(32, 17, NULL, 'reading', 5, 'fill_blank', '5435', '354', '435'),
(33, 17, NULL, 'reading', 6, 'multiple_select', '64', NULL, '65464'),
(34, 17, NULL, 'reading', 7, 'fill_blank', '546', '646', '546'),
(35, 17, NULL, 'reading', 8, 'multiple_choice', '3534', NULL, NULL),
(36, 17, NULL, 'reading', 9, 'multiple_choice', '4', NULL, NULL),
(37, 17, NULL, 'reading', 10, 'fill_blank', '543', '534', '53453'),
(38, NULL, 5, 'writing', NULL, 'writing_prompt', 'okkkk', NULL, NULL),
(39, NULL, 3, 'speaking', NULL, 'speaking_prompt', '3', NULL, NULL),
(40, 18, NULL, 'listening', 1, 'fill_blank', '32', '1321', '32132'),
(41, 18, NULL, 'listening', 2, 'multiple_choice', '3213', NULL, '3'),
(42, 18, NULL, 'listening', 3, 'multiple_choice', '2132', NULL, '321321'),
(43, 18, NULL, 'listening', 4, 'multiple_choice', '31232', NULL, NULL),
(44, 18, NULL, 'listening', 5, 'fill_blank', '321', '321', '321'),
(45, 18, NULL, 'listening', 6, 'multiple_select', '32', NULL, '321'),
(46, 18, NULL, 'listening', 7, 'matching', '321', '[{\"left\":\"321\",\"right\":\"32132\"},{\"left\":\"321321\",\"right\":\"1\"}]', '321'),
(47, 18, NULL, 'listening', 8, 'fill_blank', '21', '3321', '31'),
(48, 18, NULL, 'listening', 9, 'multiple_choice', '32', NULL, NULL),
(49, 18, NULL, 'listening', 10, 'fill_blank', '12', '1321', '32132'),
(50, 19, NULL, 'reading', 1, 'matching', '1321', '[{\"left\":\"321\",\"right\":\"321\"},{\"left\":\"1321\",\"right\":\"32\"}]', '321'),
(51, 19, NULL, 'reading', 2, 'multiple_select', '1321', NULL, '312'),
(52, 19, NULL, 'reading', 3, 'multiple_select', '1321', NULL, '321'),
(53, 19, NULL, 'reading', 4, 'fill_blank', '23', '13', '21321'),
(54, 19, NULL, 'reading', 5, 'multiple_choice', '543554543', NULL, '543'),
(55, 19, NULL, 'reading', 6, 'matching', '5543', '[{\"left\":\"543\",\"right\":\"543\"},{\"left\":\"54343534\",\"right\":\"4343\"}]', '3'),
(56, 19, NULL, 'reading', 7, 'matching', '3543', '[{\"left\":\"543\",\"right\":\"53454\"},{\"left\":\"543\",\"right\":\"3\"},{\"left\":\"53\",\"right\":\"3\"}]', '54'),
(57, 19, NULL, 'reading', 8, 'fill_blank', '543', '543543', '43'),
(58, 19, NULL, 'reading', 9, 'multiple_select', '435', NULL, '543'),
(59, 19, NULL, 'reading', 10, 'fill_blank', '43', '435', '444'),
(60, NULL, 1, 'writing', NULL, 'writing_prompt', '442343', NULL, NULL),
(61, NULL, 1, 'speaking', NULL, 'speaking_prompt', '5435', NULL, NULL);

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
(17, 18, 'A', '321', 0),
(18, 18, 'B', '321', 1),
(19, 18, 'C', '32', 1),
(20, 18, 'D', '122', 0),
(21, 19, 'A', 'q', 1),
(22, 19, 'B', '5435', 1),
(23, 19, 'C', '2', 0),
(24, 19, 'D', 't4', 0),
(25, 21, 'A', '1', 1),
(26, 21, 'B', '11', 1),
(27, 21, 'C', '1', 0),
(28, 21, 'D', '1', 0),
(29, 22, 'A', '2313', 0),
(30, 22, 'B', '213', 0),
(31, 22, 'C', '131', 1),
(32, 22, 'D', '323', 0),
(33, 23, 'A', '32', 0),
(34, 23, 'B', '3213', 0),
(35, 23, 'C', '13', 1),
(36, 23, 'D', '13', 0),
(37, 24, 'A', '321', 0),
(38, 24, 'B', '31', 1),
(39, 24, 'C', '31', 0),
(40, 24, 'D', '3232', 0),
(41, 25, 'A', '7', 0),
(42, 25, 'B', '65467', 0),
(43, 25, 'C', '5464', 1),
(44, 25, 'D', '46', 0),
(45, 26, 'A', '6', 1),
(46, 26, 'B', '36', 0),
(47, 26, 'C', '35', 0),
(48, 26, 'D', '35', 0),
(49, 27, 'A', '3', 0),
(50, 27, 'B', '6', 0),
(51, 27, 'C', '636', 1),
(52, 27, 'D', '3', 0),
(53, 28, 'A', '1', 0),
(54, 28, 'B', '1', 0),
(55, 28, 'C', '1', 0),
(56, 28, 'D', '1', 1),
(57, 29, 'A', '32', 0),
(58, 29, 'B', '13', 1),
(59, 29, 'C', '2131232', 1),
(60, 29, 'D', '1321', 0),
(61, 33, 'A', '6', 1),
(62, 33, 'B', '543', 1),
(63, 33, 'C', '543', 1),
(64, 33, 'D', '543', 0),
(65, 35, 'A', '543', 0),
(66, 35, 'B', '543', 0),
(67, 35, 'C', '53', 1),
(68, 35, 'D', '4453', 0),
(69, 36, 'A', '543', 0),
(70, 36, 'B', '35', 0),
(71, 36, 'C', '543', 1),
(72, 36, 'D', '543', 0),
(73, 41, 'A', '21', 0),
(74, 41, 'B', '32', 1),
(75, 41, 'C', '132132', 0),
(76, 41, 'D', '2132', 0),
(77, 42, 'B', '321', 1),
(78, 42, 'C', '32', 0),
(79, 42, 'D', '1321', 0),
(80, 43, 'A', '213', 0),
(81, 43, 'B', '13', 0),
(82, 43, 'C', '21', 1),
(83, 45, 'A', '1312', 1),
(84, 45, 'B', '1232', 1),
(85, 45, 'D', '321', 0),
(86, 48, 'A', '321', 0),
(87, 48, 'B', '13', 1),
(88, 48, 'C', '21', 0),
(89, 48, 'D', '321', 0),
(90, 51, 'A', '321', 0),
(91, 51, 'B', '21321', 1),
(92, 51, 'C', '321', 1),
(93, 51, 'D', '123', 0),
(94, 52, 'B', '312', 1),
(95, 52, 'C', '32132', 1),
(96, 52, 'D', '32', 1),
(97, 54, 'A', '543', 0),
(98, 54, 'B', '543', 0),
(99, 54, 'C', '43', 1),
(100, 54, 'D', '543', 0),
(101, 58, 'A', '5', 1),
(102, 58, 'B', '4354343', 0),
(103, 58, 'C', '543', 1),
(104, 58, 'D', '543', 0);

-- --------------------------------------------------------

--
-- Table structure for table `topics`
--

CREATE TABLE `topics` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `topics`
--

INSERT INTO `topics` (`id`, `name`) VALUES
(4, 'Công nghệ'),
(3, 'Công việc và nghề nghiệp'),
(7, 'Du lịch và giao thông'),
(1, 'Đời sống hằng ngày'),
(2, 'Giáo dục'),
(11, 'Khác'),
(10, 'Khoa học và tự nhiên'),
(5, 'Môi trường'),
(6, 'Sức khỏe và thể thao'),
(8, 'Văn hóa và giải trí'),
(9, 'Xã hội và cộng đồng');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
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
(14, 'teacher', '$2y$10$5tJgZIhxjLcFCHqyj3s7ZesCz4PNBpL9zfvcJn8xDBQTQfHop3euW', 'Tín', 'teacher', '2026-12-01 08:46:18'),
(15, '111', '$2y$10$VEzOKlgW5cNT/jX0BpJ5U..hOTHhCuMgU0GubgiUBLYtsxZQKIHRm', 'ok', 'student', '2026-12-01 09:16:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attempts`
--
ALTER TABLE `attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`user_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- Indexes for table `attempt_answers`
--
ALTER TABLE `attempt_answers`
  ADD PRIMARY KEY (`attempt_id`,`question_id`);

--
-- Indexes for table `attempt_materials`
--
ALTER TABLE `attempt_materials`
  ADD PRIMARY KEY (`attempt_id`,`skill`,`part_no`),
  ADD KEY `material_id` (`material_id`);

--
-- Indexes for table `attempt_questions`
--
ALTER TABLE `attempt_questions`
  ADD PRIMARY KEY (`attempt_id`,`question_id`),
  ADD UNIQUE KEY `attempt_id` (`attempt_id`,`skill`,`position`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `attempt_sections`
--
ALTER TABLE `attempt_sections`
  ADD PRIMARY KEY (`attempt_id`,`skill`);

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
  ADD PRIMARY KEY (`exam_id`,`question_id`),
  ADD UNIQUE KEY `question_id` (`question_id`,`position`),
  ADD KEY `exam_id` (`exam_id`,`question_id`);

--
-- Indexes for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `exam_session_registrations`
--
ALTER TABLE `exam_session_registrations`
  ADD PRIMARY KEY (`session_id`,`user_id`),
  ADD KEY `student_id` (`user_id`);

--
-- Indexes for table `grades`
--
ALTER TABLE `grades`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `attempt_id` (`attempt_id`,`skill`),
  ADD KEY `grader_id` (`grader_id`);

--
-- Indexes for table `grade_criteria_scores`
--
ALTER TABLE `grade_criteria_scores`
  ADD PRIMARY KEY (`grade_id`,`criterion_code`,`target_no`);

--
-- Indexes for table `materials`
--
ALTER TABLE `materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `topic_id` (`topic_id`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `material_id` (`material_id`),
  ADD KEY `topic_id` (`topic_id`);

--
-- Indexes for table `question_options`
--
ALTER TABLE `question_options`
  ADD PRIMARY KEY (`id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `topics`
--
ALTER TABLE `topics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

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
-- AUTO_INCREMENT for table `attempts`
--
ALTER TABLE `attempts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `grades`
--
ALTER TABLE `grades`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `materials`
--
ALTER TABLE `materials`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT for table `question_options`
--
ALTER TABLE `question_options`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=105;

--
-- AUTO_INCREMENT for table `topics`
--
ALTER TABLE `topics`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attempts`
--
ALTER TABLE `attempts`
  ADD CONSTRAINT `attempts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `attempts_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `attempt_answers`
--
ALTER TABLE `attempt_answers`
  ADD CONSTRAINT `attempt_answers_ibfk_1` FOREIGN KEY (`attempt_id`,`question_id`) REFERENCES `attempt_questions` (`attempt_id`, `question_id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `attempt_materials`
--
ALTER TABLE `attempt_materials`
  ADD CONSTRAINT `attempt_materials_ibfk_1` FOREIGN KEY (`attempt_id`,`skill`) REFERENCES `attempt_sections` (`attempt_id`, `skill`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `attempt_materials_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `attempt_questions`
--
ALTER TABLE `attempt_questions`
  ADD CONSTRAINT `attempt_questions_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `attempt_questions_ibfk_2` FOREIGN KEY (`attempt_id`,`skill`) REFERENCES `attempt_sections` (`attempt_id`, `skill`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `attempt_sections`
--
ALTER TABLE `attempt_sections`
  ADD CONSTRAINT `attempt_sections_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `attempts` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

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
-- Constraints for table `exam_session_registrations`
--
ALTER TABLE `exam_session_registrations`
  ADD CONSTRAINT `exam_session_registrations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `exam_session_registrations_ibfk_3` FOREIGN KEY (`session_id`) REFERENCES `exam_sessions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `grades`
--
ALTER TABLE `grades`
  ADD CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`attempt_id`,`skill`) REFERENCES `attempt_sections` (`attempt_id`, `skill`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `grades_ibfk_2` FOREIGN KEY (`grader_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `grade_criteria_scores`
--
ALTER TABLE `grade_criteria_scores`
  ADD CONSTRAINT `grade_criteria_scores_ibfk_1` FOREIGN KEY (`grade_id`) REFERENCES `grades` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `materials`
--
ALTER TABLE `materials`
  ADD CONSTRAINT `materials_ibfk_1` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `questions_ibfk_2` FOREIGN KEY (`topic_id`) REFERENCES `topics` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `question_options`
--
ALTER TABLE `question_options`
  ADD CONSTRAINT `question_options_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
