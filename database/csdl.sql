-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 21, 2026 at 02:14 PM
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

--
-- Dumping data for table `attempts`
--

INSERT INTO `attempts` (`id`, `user_id`, `session_id`, `exam_id`, `attempt_type`, `skill`, `started_at`, `ended_at`, `submitted_at`, `status`) VALUES
(1, 1, 1, 2, 2, 0, '2026-12-21 16:10:38', '2026-12-21 16:18:48', '2026-12-21 09:18:48', 'pending'),
(2, 1, NULL, NULL, 1, 3, '2026-12-21 16:56:04', '2026-12-21 16:56:15', '2026-12-21 09:56:15', 'pending'),
(3, 1, NULL, NULL, 1, 3, '2026-12-21 17:09:18', '2026-12-21 17:09:23', '2026-12-21 10:09:23', 'pending'),
(4, 1, NULL, NULL, 1, 3, '2026-12-21 17:13:33', '2026-12-21 17:13:38', '2026-12-21 10:13:55', 'graded'),
(5, 1, NULL, NULL, 1, 4, '2026-12-21 17:21:27', '2026-12-21 17:22:05', '2026-12-21 10:22:27', 'graded'),
(6, 1, 3, 2, 2, 0, '2026-12-21 17:23:48', '2026-12-21 17:25:36', '2026-12-21 10:25:36', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `attempt_answers`
--

CREATE TABLE `attempt_answers` (
  `attempt_id` int NOT NULL,
  `question_id` int NOT NULL,
  `answer` longtext COLLATE utf8mb4_unicode_ci,
  `audio_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `revision` int NOT NULL DEFAULT '0',
  `saved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attempt_answers`
--

INSERT INTO `attempt_answers` (`attempt_id`, `question_id`, `answer`, `audio_path`, `revision`, `saved_at`) VALUES
(1, 1, '[\"1\"]', NULL, 3, '2026-12-21 16:17:46'),
(1, 2, '[\"6\"]', NULL, 1, '2026-12-21 16:17:45'),
(1, 3, '[\"10\",\"11\",\"12\"]', NULL, 1, '2026-12-21 16:17:44'),
(1, 4, '221', NULL, 1, '2026-12-21 16:17:44'),
(1, 5, '[\"22\",\"111\",\"211\"]', NULL, 3, '2026-12-21 16:17:42'),
(1, 6, '211', NULL, 1, '2026-12-21 16:17:38'),
(1, 7, '[\"14\"]', NULL, 1, '2026-12-21 16:17:36'),
(1, 8, '321', NULL, 1, '2026-12-21 16:17:36'),
(1, 9, '[\"18\",\"19\"]', NULL, 2, '2026-12-21 16:17:34'),
(1, 10, '[\"22\"]', NULL, 1, '2026-12-21 16:17:33'),
(1, 11, 'ok', NULL, 5, '2026-12-21 16:16:46'),
(1, 12, '12333', NULL, 1, '2026-12-21 16:16:48'),
(1, 13, '[\"25\",\"26\"]', NULL, 1, '2026-12-21 16:16:49'),
(1, 14, NULL, NULL, 0, NULL),
(1, 15, '[\"28\"]', NULL, 1, '2026-12-21 16:16:50'),
(1, 16, '[\"453\",\"543\",\"4343\"]', NULL, 5, '2026-12-21 16:16:59'),
(1, 17, '[\"31\",\"32\"]', NULL, 1, '2026-12-21 16:16:54'),
(1, 18, '[\"36\"]', NULL, 1, '2026-12-21 16:17:04'),
(1, 19, 'ok', NULL, 1, '2026-12-21 16:17:07'),
(1, 20, '[\"38\",\"39\"]', NULL, 2, '2026-12-21 16:17:07'),
(1, 21, NULL, NULL, 0, NULL),
(1, 22, NULL, NULL, 0, NULL),
(1, 23, NULL, NULL, 0, NULL),
(1, 24, NULL, NULL, 0, NULL),
(1, 25, NULL, NULL, 0, NULL),
(1, 26, NULL, NULL, 0, NULL),
(1, 27, NULL, NULL, 0, NULL),
(1, 28, NULL, NULL, 0, NULL),
(1, 29, NULL, NULL, 0, NULL),
(1, 30, NULL, NULL, 0, NULL),
(1, 31, NULL, NULL, 0, NULL),
(1, 32, NULL, NULL, 0, NULL),
(1, 33, NULL, NULL, 0, NULL),
(1, 34, NULL, NULL, 0, NULL),
(1, 35, NULL, NULL, 0, NULL),
(1, 36, NULL, NULL, 0, NULL),
(1, 37, NULL, NULL, 0, NULL),
(1, 38, NULL, NULL, 0, NULL),
(1, 39, NULL, NULL, 0, NULL),
(1, 40, NULL, NULL, 0, NULL),
(1, 41, ' fdsa fdsvcx v ck vjck  kcvck  jio jcdv dkj xk x xmk xmk kj s s jsk s ms ms,ds', NULL, 2, '2026-12-21 16:18:17'),
(1, 42, 'Byadusaiojdsjfndsvn  nk kds k mkl smf ads á re è d ds fasfd', NULL, 2, '2026-12-21 16:18:07'),
(1, 43, NULL, 'C:\\laragon\\nhom2-exam-private/0612c6fae0e54f2e453c8650ce7653ed2c30f083.wav', 1, '2026-12-21 16:18:45'),
(1, 44, NULL, 'C:\\laragon\\nhom2-exam-private/d7dbd22f2ae3ce7e3c3e7aca7fe9f4ed26f6b914.wav', 1, '2026-12-21 16:18:34'),
(2, 42, 'ewqe w ewq ewq ew qe wqe wq qd qwd á d sac xz cxz c sd d svds', NULL, 0, NULL),
(3, 41, '21 213 2112  21 21', NULL, 0, NULL),
(4, 42, '2 32 231 32 32 1231231', NULL, 0, NULL),
(5, 43, NULL, 'C:\\laragon\\nhom2-speaking\\a12893d6f02a3484b9599adc738196e63d389362.webm', 0, NULL),
(6, 1, '[\"2\",\"3\",\"4\"]', NULL, 1, '2026-12-21 17:24:05'),
(6, 2, '[\"7\"]', NULL, 2, '2026-12-21 17:24:07'),
(6, 3, '[\"11\"]', NULL, 1, '2026-12-21 17:24:07'),
(6, 4, '32132', NULL, 1, '2026-12-21 17:24:09'),
(6, 5, '[\"22\",\"111\",\"211\"]', NULL, 3, '2026-12-21 17:24:11'),
(6, 6, '122121', NULL, 1, '2026-12-21 17:24:12'),
(6, 7, '[\"15\"]', NULL, 1, '2026-12-21 17:24:13'),
(6, 8, '2121', NULL, 1, '2026-12-21 17:24:15'),
(6, 9, '[\"17\",\"18\",\"20\"]', NULL, 1, '2026-12-21 17:24:15'),
(6, 10, '[\"23\"]', NULL, 1, '2026-12-21 17:24:17'),
(6, 11, '3213', NULL, 1, '2026-12-21 17:23:51'),
(6, 12, '21321', NULL, 1, '2026-12-21 17:23:51'),
(6, 13, '[\"25\",\"26\",\"27\"]', NULL, 2, '2026-12-21 17:23:54'),
(6, 14, '21321321', NULL, 1, '2026-12-21 17:23:55'),
(6, 15, '[\"29\"]', NULL, 1, '2026-12-21 17:23:55'),
(6, 16, '[\"543\",\"543\",\"4343\"]', NULL, 3, '2026-12-21 17:23:58'),
(6, 17, '[\"32\",\"34\"]', NULL, 2, '2026-12-21 17:24:00'),
(6, 18, '[\"37\"]', NULL, 1, '2026-12-21 17:24:00'),
(6, 19, '32132', NULL, 1, '2026-12-21 17:24:02'),
(6, 20, '[\"38\",\"39\"]', NULL, 2, '2026-12-21 17:24:03'),
(6, 21, '[\"45\"]', NULL, 1, '2026-12-21 17:24:50'),
(6, 22, '221', NULL, 1, '2026-12-21 17:24:52'),
(6, 23, '[\"2121\",\"2121\",\"2121\"]', NULL, 3, '2026-12-21 17:24:54'),
(6, 24, '222', NULL, 1, '2026-12-21 17:24:56'),
(6, 25, '[\"21\",\"121\",\"\"]', NULL, 2, '2026-12-21 17:24:57'),
(6, 26, '[\"47\"]', NULL, 1, '2026-12-21 17:24:59'),
(6, 27, '[\"50\",\"51\"]', NULL, 1, '2026-12-21 17:25:00'),
(6, 28, '12', NULL, 1, '2026-12-21 17:25:02'),
(6, 29, '13', NULL, 1, '2026-12-21 17:25:02'),
(6, 30, '[\"\\u01b0q\",\"\\u01b0q\",\"www\"]', NULL, 3, '2026-12-21 17:25:05'),
(6, 31, '[\"21321\",\"2121\",\"2121\",\"21321\"]', NULL, 4, '2026-12-21 17:24:37'),
(6, 32, '[\"53\"]', NULL, 1, '2026-12-21 17:24:39'),
(6, 33, '[\"59\"]', NULL, 1, '2026-12-21 17:24:40'),
(6, 34, '[\"62\"]', NULL, 1, '2026-12-21 17:24:41'),
(6, 35, '[\"sadsa\",\"dsad\"]', NULL, 2, '2026-12-21 17:24:43'),
(6, 36, '[\"65\",\"67\"]', NULL, 2, '2026-12-21 17:24:44'),
(6, 37, '[\"69\",\"70\"]', NULL, 1, '2026-12-21 17:24:45'),
(6, 38, '212', NULL, 1, '2026-12-21 17:24:47'),
(6, 39, '[\"74\"]', NULL, 1, '2026-12-21 17:24:47'),
(6, 40, '[\"78\"]', NULL, 2, '2026-12-21 17:24:49'),
(6, 41, '32132132 13 213 2 3 432 43 54 56 76 56 65', NULL, 1, '2026-12-21 17:25:19'),
(6, 42, '321 32 132 13 23 3 3 2 2 3 21 312 321 21 2121', NULL, 1, '2026-12-21 17:25:15'),
(6, 43, NULL, 'C:\\laragon\\nhom2-exam-private/a7fed7e033c69226f490ce7e00f811a49f851787.wav', 1, '2026-12-21 17:25:34'),
(6, 44, NULL, 'C:\\laragon\\nhom2-exam-private/1af9c139e41116fcc5ca7434852a4b74884b1541.wav', 1, '2026-12-21 17:25:30');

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

--
-- Dumping data for table `attempt_materials`
--

INSERT INTO `attempt_materials` (`attempt_id`, `skill`, `part_no`, `material_id`, `content_snapshot`, `audio_path_snapshot`) VALUES
(1, 'listening', 1, 2, '', 'C:\\laragon\\nhom2-exam-private/32c02a086a4c064a59a58c89650a5ce50890b109a3a571deea6270341b700a25.mp3'),
(1, 'listening', 2, 1, '', 'C:\\laragon\\nhom2-exam-private/d3659488dab2030947d630c7b5a43f380537c618a5191b82613064893c969842.mp3'),
(1, 'reading', 1, 4, '𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!', ''),
(1, 'reading', 2, 3, 'Mn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kí', ''),
(6, 'listening', 1, 2, '', 'C:\\laragon\\nhom2-exam-private/32c02a086a4c064a59a58c89650a5ce50890b109a3a571deea6270341b700a25.mp3'),
(6, 'listening', 2, 1, '', 'C:\\laragon\\nhom2-exam-private/d3659488dab2030947d630c7b5a43f380537c618a5191b82613064893c969842.mp3'),
(6, 'reading', 1, 4, '𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!', ''),
(6, 'reading', 2, 3, 'Mn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kí', '');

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

--
-- Dumping data for table `attempt_questions`
--

INSERT INTO `attempt_questions` (`attempt_id`, `question_id`, `skill`, `position`, `material_part_no`, `question_type`, `content_snapshot`, `options_snapshot`, `correct_answer_snapshot`, `explanation_snapshot`) VALUES
(1, 1, 'listening', 11, 2, 'multiple_select', 'aaa', '[{\"id\": \"1\", \"text\": \"A. 1\"}, {\"id\": \"2\", \"text\": \"B. 2\"}, {\"id\": \"3\", \"text\": \"C. 3\"}, {\"id\": \"4\", \"text\": \"D. 4\"}]', '[\"2\",\"3\"]', NULL),
(1, 2, 'listening', 12, 2, 'multiple_choice', 'ok', '[{\"id\": \"5\", \"text\": \"A. 1\"}, {\"id\": \"6\", \"text\": \"B. 2\"}, {\"id\": \"7\", \"text\": \"C. 3\"}, {\"id\": \"8\", \"text\": \"D. 4\"}]', '[\"7\"]', NULL),
(1, 3, 'listening', 13, 2, 'multiple_select', '12321321', '[{\"id\": \"9\", \"text\": \"A. 2\"}, {\"id\": \"10\", \"text\": \"B. 2\"}, {\"id\": \"11\", \"text\": \"C. 12\"}, {\"id\": \"12\", \"text\": \"D. 21\"}]', '[\"10\",\"11\"]', 'Ko'),
(1, 4, 'listening', 14, 2, 'fill_blank', '2213', '[]', '1232', '131'),
(1, 5, 'listening', 15, 2, 'matching', '123', '{\"left\": [\"22\", \"11211\", \"22\"], \"right\": [\"111\", \"211\", \"22\"]}', '[\"22\",\"111\",\"211\"]', 'aa'),
(1, 6, 'listening', 16, 2, 'fill_blank', '321', '[]', '321', '321'),
(1, 7, 'listening', 17, 2, 'multiple_choice', '21', '[{\"id\": \"13\", \"text\": \"A. 2\"}, {\"id\": \"14\", \"text\": \"B. 1\"}, {\"id\": \"15\", \"text\": \"C. 21\"}, {\"id\": \"16\", \"text\": \"D. 21\"}]', '[\"14\"]', NULL),
(1, 8, 'listening', 18, 2, 'fill_blank', '21', '[]', '21231', '21'),
(1, 9, 'listening', 19, 2, 'multiple_select', '123', '[{\"id\": \"17\", \"text\": \"A. 1\"}, {\"id\": \"18\", \"text\": \"B. 2\"}, {\"id\": \"19\", \"text\": \"C. 1\"}, {\"id\": \"20\", \"text\": \"D. 21\"}]', '[\"17\",\"19\"]', NULL),
(1, 10, 'listening', 20, 2, 'multiple_choice', 'KHong biết', '[{\"id\": \"21\", \"text\": \"A. 21\"}, {\"id\": \"22\", \"text\": \"B. 2\"}, {\"id\": \"23\", \"text\": \"C. 1\"}]', '[\"22\"]', '222'),
(1, 11, 'listening', 1, 1, 'fill_blank', '21', '[]', '21', '11'),
(1, 12, 'listening', 2, 1, 'fill_blank', '32', '[]', '32', '321'),
(1, 13, 'listening', 3, 1, 'multiple_select', '21', '[{\"id\": \"24\", \"text\": \"A. 1\"}, {\"id\": \"25\", \"text\": \"B. 21\"}, {\"id\": \"26\", \"text\": \"C. 12\"}, {\"id\": \"27\", \"text\": \"D. 121\"}]', '[\"25\",\"26\"]', '333'),
(1, 14, 'listening', 4, 1, 'fill_blank', '3', '[]', '213', '21'),
(1, 15, 'listening', 5, 1, 'multiple_choice', '21321321', '[{\"id\": \"28\", \"text\": \"A. 2121\"}, {\"id\": \"29\", \"text\": \"B. 1\"}, {\"id\": \"30\", \"text\": \"C. 32123\"}]', '[\"29\"]', '21'),
(1, 16, 'listening', 6, 1, 'matching', '5', '{\"left\": [\"435435\", \"43\", \"543\"], \"right\": [\"543\", \"4343\", \"453\"]}', '[\"453\",\"543\",\"4343\"]', '3444'),
(1, 17, 'listening', 7, 1, 'multiple_select', '43', '[{\"id\": \"31\", \"text\": \"A. 43\"}, {\"id\": \"32\", \"text\": \"B. 43\"}, {\"id\": \"33\", \"text\": \"C. 4\"}, {\"id\": \"34\", \"text\": \"D. 343\"}]', '[\"32\",\"33\"]', NULL),
(1, 18, 'listening', 8, 1, 'multiple_choice', '444', '[{\"id\": \"35\", \"text\": \"B. 3\"}, {\"id\": \"36\", \"text\": \"C. 21\"}, {\"id\": \"37\", \"text\": \"D. 32\"}]', '[\"35\"]', NULL),
(1, 19, 'listening', 9, 1, 'fill_blank', '33', '[]', '3', '333'),
(1, 20, 'listening', 10, 1, 'multiple_select', '42', '[{\"id\": \"38\", \"text\": \"A. 4324\"}, {\"id\": \"39\", \"text\": \"B. 3423\"}, {\"id\": \"40\", \"text\": \"C. 34\"}, {\"id\": \"41\", \"text\": \"D. 24\"}]', '[\"39\",\"40\"]', '2'),
(1, 21, 'reading', 31, 2, 'multiple_choice', '234', '[{\"id\": \"42\", \"text\": \"A. 432\"}, {\"id\": \"43\", \"text\": \"B. 432\"}, {\"id\": \"44\", \"text\": \"C. 4\"}, {\"id\": \"45\", \"text\": \"D. 32432\"}]', '[\"43\"]', '332'),
(1, 22, 'reading', 32, 2, 'fill_blank', '321', '[]', '321', '321'),
(1, 23, 'reading', 33, 2, 'matching', '3213', '{\"left\": [\"32\", \"321\", \"1\"], \"right\": [\"121\", \"32132\", \"2121\"]}', '[\"32132\",\"121\",\"2121\"]', '2112'),
(1, 24, 'reading', 34, 2, 'fill_blank', '3', '[]', '21', '21'),
(1, 25, 'reading', 35, 2, 'matching', '21', '{\"left\": [\"2121\", \"2121\", \"2221\"], \"right\": [\"121\", \"1\", \"21\"]}', '[\"1\",\"21\",\"121\"]', '2'),
(1, 26, 'reading', 36, 2, 'multiple_choice', '22244ddsafdfsd', '[{\"id\": \"46\", \"text\": \"B. 121\"}, {\"id\": \"47\", \"text\": \"C. 122\"}, {\"id\": \"48\", \"text\": \"D. 12\"}]', '[\"47\"]', 'f'),
(1, 27, 'reading', 37, 2, 'multiple_select', 'qe', '[{\"id\": \"49\", \"text\": \"A. ewqewq\"}, {\"id\": \"50\", \"text\": \"B. ewq\"}, {\"id\": \"51\", \"text\": \"C. ewq\"}, {\"id\": \"52\", \"text\": \"D. ew\"}]', '[\"49\",\"50\"]', NULL),
(1, 28, 'reading', 38, 2, 'fill_blank', 'q', '[]', 'ewq', 'eưq'),
(1, 29, 'reading', 39, 2, 'fill_blank', 'ew', '[]', 'ewqewq', 'ew'),
(1, 30, 'reading', 40, 2, 'matching', 'ewq', '{\"left\": [\"eưq\", \"ewqewq\", \"ewq\"], \"right\": [\"ewqe\", \"www\", \"ưq\"]}', '[\"\\u01b0q\",\"ewqe\",\"www\"]', 'ewqewq'),
(1, 31, 'reading', 21, 1, 'matching', '32', '{\"left\": [\"1321\", \"3\", \"1\", \"1\"], \"right\": [\"3321\", \"21321\", \"21222\", \"2121\"]}', '[\"21321\",\"3321\",\"2121\",\"21222\"]', '233'),
(1, 32, 'reading', 22, 1, 'multiple_choice', '12', '[{\"id\": \"53\", \"text\": \"A. 321\"}, {\"id\": \"54\", \"text\": \"B. 12\"}, {\"id\": \"55\", \"text\": \"C. 2\"}, {\"id\": \"56\", \"text\": \"D. á\"}]', '[\"54\"]', NULL),
(1, 33, 'reading', 23, 1, 'multiple_choice', 'cxz', '[{\"id\": \"57\", \"text\": \"A. cxz\"}, {\"id\": \"58\", \"text\": \"B. c\"}, {\"id\": \"59\", \"text\": \"C. xz\"}, {\"id\": \"60\", \"text\": \"D. czx\"}]', '[\"58\"]', 'cccc'),
(1, 34, 'reading', 24, 1, 'multiple_select', 'ss', '[{\"id\": \"61\", \"text\": \"B. asa\"}, {\"id\": \"62\", \"text\": \"C. ss\"}, {\"id\": \"63\", \"text\": \"D. sa\"}]', '[\"61\",\"62\"]', NULL),
(1, 35, 'reading', 25, 1, 'matching', 'ssdq111', '{\"left\": [\"21\", \"ad\"], \"right\": [\"dsad\", \"sadsa\"]}', '[\"dsad\",\"sadsa\"]', '232132'),
(1, 36, 'reading', 26, 1, 'multiple_select', '21', '[{\"id\": \"64\", \"text\": \"A. 1\"}, {\"id\": \"65\", \"text\": \"B. 1232\"}, {\"id\": \"66\", \"text\": \"C. 312\"}, {\"id\": \"67\", \"text\": \"D. 132\"}]', '[\"65\",\"66\"]', '222'),
(1, 37, 'reading', 27, 1, 'multiple_select', '2334rr4543565768765432', '[{\"id\": \"68\", \"text\": \"A. 212\"}, {\"id\": \"69\", \"text\": \"B. 1\"}, {\"id\": \"70\", \"text\": \"C. 2\"}, {\"id\": \"71\", \"text\": \"D. 21\"}]', '[\"69\",\"70\"]', NULL),
(1, 38, 'reading', 28, 1, 'fill_blank', '321', '[]', '1321', '1321332121'),
(1, 39, 'reading', 29, 1, 'multiple_choice', '2123132132', '[{\"id\": \"72\", \"text\": \"B. 321\"}, {\"id\": \"73\", \"text\": \"C. 21321\"}, {\"id\": \"74\", \"text\": \"D. 321\"}]', '[\"72\"]', '2211'),
(1, 40, 'reading', 30, 1, 'multiple_choice', '32', '[{\"id\": \"75\", \"text\": \"A. 13\"}, {\"id\": \"76\", \"text\": \"B. 21\"}, {\"id\": \"77\", \"text\": \"C. 32123\"}, {\"id\": \"78\", \"text\": \"D. 12\"}]', '[\"77\"]', NULL),
(1, 41, 'writing', 42, NULL, 'writing_prompt', '𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!', '[]', NULL, NULL),
(1, 42, 'writing', 41, NULL, 'writing_prompt', 'hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.', '[]', NULL, NULL),
(1, 43, 'speaking', 44, NULL, 'speaking_prompt', 'NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲', '[]', NULL, NULL),
(1, 44, 'speaking', 43, NULL, 'speaking_prompt', 'Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.', '[]', NULL, NULL),
(2, 42, 'writing', 1, NULL, 'writing_prompt', 'hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.', NULL, NULL, NULL),
(3, 41, 'writing', 1, NULL, 'writing_prompt', '𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!', NULL, NULL, NULL),
(4, 42, 'writing', 1, NULL, 'writing_prompt', 'hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.', NULL, NULL, NULL),
(5, 43, 'speaking', 1, NULL, 'speaking_prompt', 'NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲', NULL, NULL, NULL),
(6, 1, 'listening', 11, 2, 'multiple_select', 'aaa', '[{\"id\": \"1\", \"text\": \"A. 1\"}, {\"id\": \"2\", \"text\": \"B. 2\"}, {\"id\": \"3\", \"text\": \"C. 3\"}, {\"id\": \"4\", \"text\": \"D. 4\"}]', '[\"2\",\"3\"]', NULL),
(6, 2, 'listening', 12, 2, 'multiple_choice', 'ok', '[{\"id\": \"5\", \"text\": \"A. 1\"}, {\"id\": \"6\", \"text\": \"B. 2\"}, {\"id\": \"7\", \"text\": \"C. 3\"}, {\"id\": \"8\", \"text\": \"D. 4\"}]', '[\"7\"]', NULL),
(6, 3, 'listening', 13, 2, 'multiple_select', '12321321', '[{\"id\": \"9\", \"text\": \"A. 2\"}, {\"id\": \"10\", \"text\": \"B. 2\"}, {\"id\": \"11\", \"text\": \"C. 12\"}, {\"id\": \"12\", \"text\": \"D. 21\"}]', '[\"10\",\"11\"]', 'Ko'),
(6, 4, 'listening', 14, 2, 'fill_blank', '2213', '[]', '1232', '131'),
(6, 5, 'listening', 15, 2, 'matching', '123', '{\"left\": [\"22\", \"11211\", \"22\"], \"right\": [\"111\", \"211\", \"22\"]}', '[\"22\",\"111\",\"211\"]', 'aa'),
(6, 6, 'listening', 16, 2, 'fill_blank', '321', '[]', '321', '321'),
(6, 7, 'listening', 17, 2, 'multiple_choice', '21', '[{\"id\": \"13\", \"text\": \"A. 2\"}, {\"id\": \"14\", \"text\": \"B. 1\"}, {\"id\": \"15\", \"text\": \"C. 21\"}, {\"id\": \"16\", \"text\": \"D. 21\"}]', '[\"14\"]', NULL),
(6, 8, 'listening', 18, 2, 'fill_blank', '21', '[]', '21231', '21'),
(6, 9, 'listening', 19, 2, 'multiple_select', '123', '[{\"id\": \"17\", \"text\": \"A. 1\"}, {\"id\": \"18\", \"text\": \"B. 2\"}, {\"id\": \"19\", \"text\": \"C. 1\"}, {\"id\": \"20\", \"text\": \"D. 21\"}]', '[\"17\",\"19\"]', NULL),
(6, 10, 'listening', 20, 2, 'multiple_choice', 'KHong biết', '[{\"id\": \"21\", \"text\": \"A. 21\"}, {\"id\": \"22\", \"text\": \"B. 2\"}, {\"id\": \"23\", \"text\": \"C. 1\"}]', '[\"22\"]', '222'),
(6, 11, 'listening', 1, 1, 'fill_blank', '21', '[]', '21', '11'),
(6, 12, 'listening', 2, 1, 'fill_blank', '32', '[]', '32', '321'),
(6, 13, 'listening', 3, 1, 'multiple_select', '21', '[{\"id\": \"24\", \"text\": \"A. 1\"}, {\"id\": \"25\", \"text\": \"B. 21\"}, {\"id\": \"26\", \"text\": \"C. 12\"}, {\"id\": \"27\", \"text\": \"D. 121\"}]', '[\"25\",\"26\"]', '333'),
(6, 14, 'listening', 4, 1, 'fill_blank', '3', '[]', '213', '21'),
(6, 15, 'listening', 5, 1, 'multiple_choice', '21321321', '[{\"id\": \"28\", \"text\": \"A. 2121\"}, {\"id\": \"29\", \"text\": \"B. 1\"}, {\"id\": \"30\", \"text\": \"C. 32123\"}]', '[\"29\"]', '21'),
(6, 16, 'listening', 6, 1, 'matching', '5', '{\"left\": [\"435435\", \"43\", \"543\"], \"right\": [\"543\", \"4343\", \"453\"]}', '[\"453\",\"543\",\"4343\"]', '3444'),
(6, 17, 'listening', 7, 1, 'multiple_select', '43', '[{\"id\": \"31\", \"text\": \"A. 43\"}, {\"id\": \"32\", \"text\": \"B. 43\"}, {\"id\": \"33\", \"text\": \"C. 4\"}, {\"id\": \"34\", \"text\": \"D. 343\"}]', '[\"32\",\"33\"]', NULL),
(6, 18, 'listening', 8, 1, 'multiple_choice', '444', '[{\"id\": \"35\", \"text\": \"B. 3\"}, {\"id\": \"36\", \"text\": \"C. 21\"}, {\"id\": \"37\", \"text\": \"D. 32\"}]', '[\"35\"]', NULL),
(6, 19, 'listening', 9, 1, 'fill_blank', '33', '[]', '3', '333'),
(6, 20, 'listening', 10, 1, 'multiple_select', '42', '[{\"id\": \"38\", \"text\": \"A. 4324\"}, {\"id\": \"39\", \"text\": \"B. 3423\"}, {\"id\": \"40\", \"text\": \"C. 34\"}, {\"id\": \"41\", \"text\": \"D. 24\"}]', '[\"39\",\"40\"]', '2'),
(6, 21, 'reading', 31, 2, 'multiple_choice', '234', '[{\"id\": \"42\", \"text\": \"A. 432\"}, {\"id\": \"43\", \"text\": \"B. 432\"}, {\"id\": \"44\", \"text\": \"C. 4\"}, {\"id\": \"45\", \"text\": \"D. 32432\"}]', '[\"43\"]', '332'),
(6, 22, 'reading', 32, 2, 'fill_blank', '321', '[]', '321', '321'),
(6, 23, 'reading', 33, 2, 'matching', '3213', '{\"left\": [\"32\", \"321\", \"1\"], \"right\": [\"121\", \"32132\", \"2121\"]}', '[\"32132\",\"121\",\"2121\"]', '2112'),
(6, 24, 'reading', 34, 2, 'fill_blank', '3', '[]', '21', '21'),
(6, 25, 'reading', 35, 2, 'matching', '21', '{\"left\": [\"2121\", \"2121\", \"2221\"], \"right\": [\"121\", \"1\", \"21\"]}', '[\"1\",\"21\",\"121\"]', '2'),
(6, 26, 'reading', 36, 2, 'multiple_choice', '22244ddsafdfsd', '[{\"id\": \"46\", \"text\": \"B. 121\"}, {\"id\": \"47\", \"text\": \"C. 122\"}, {\"id\": \"48\", \"text\": \"D. 12\"}]', '[\"47\"]', 'f'),
(6, 27, 'reading', 37, 2, 'multiple_select', 'qe', '[{\"id\": \"49\", \"text\": \"A. ewqewq\"}, {\"id\": \"50\", \"text\": \"B. ewq\"}, {\"id\": \"51\", \"text\": \"C. ewq\"}, {\"id\": \"52\", \"text\": \"D. ew\"}]', '[\"49\",\"50\"]', NULL),
(6, 28, 'reading', 38, 2, 'fill_blank', 'q', '[]', 'ewq', 'eưq'),
(6, 29, 'reading', 39, 2, 'fill_blank', 'ew', '[]', 'ewqewq', 'ew'),
(6, 30, 'reading', 40, 2, 'matching', 'ewq', '{\"left\": [\"eưq\", \"ewqewq\", \"ewq\"], \"right\": [\"ewqe\", \"ưq\", \"www\"]}', '[\"\\u01b0q\",\"ewqe\",\"www\"]', 'ewqewq'),
(6, 31, 'reading', 21, 1, 'matching', '32', '{\"left\": [\"1321\", \"3\", \"1\", \"1\"], \"right\": [\"21321\", \"2121\", \"21222\", \"3321\"]}', '[\"21321\",\"3321\",\"2121\",\"21222\"]', '233'),
(6, 32, 'reading', 22, 1, 'multiple_choice', '12', '[{\"id\": \"53\", \"text\": \"A. 321\"}, {\"id\": \"54\", \"text\": \"B. 12\"}, {\"id\": \"55\", \"text\": \"C. 2\"}, {\"id\": \"56\", \"text\": \"D. á\"}]', '[\"54\"]', NULL),
(6, 33, 'reading', 23, 1, 'multiple_choice', 'cxz', '[{\"id\": \"57\", \"text\": \"A. cxz\"}, {\"id\": \"58\", \"text\": \"B. c\"}, {\"id\": \"59\", \"text\": \"C. xz\"}, {\"id\": \"60\", \"text\": \"D. czx\"}]', '[\"58\"]', 'cccc'),
(6, 34, 'reading', 24, 1, 'multiple_select', 'ss', '[{\"id\": \"61\", \"text\": \"B. asa\"}, {\"id\": \"62\", \"text\": \"C. ss\"}, {\"id\": \"63\", \"text\": \"D. sa\"}]', '[\"61\",\"62\"]', NULL),
(6, 35, 'reading', 25, 1, 'matching', 'ssdq111', '{\"left\": [\"21\", \"ad\"], \"right\": [\"dsad\", \"sadsa\"]}', '[\"dsad\",\"sadsa\"]', '232132'),
(6, 36, 'reading', 26, 1, 'multiple_select', '21', '[{\"id\": \"64\", \"text\": \"A. 1\"}, {\"id\": \"65\", \"text\": \"B. 1232\"}, {\"id\": \"66\", \"text\": \"C. 312\"}, {\"id\": \"67\", \"text\": \"D. 132\"}]', '[\"65\",\"66\"]', '222'),
(6, 37, 'reading', 27, 1, 'multiple_select', '2334rr4543565768765432', '[{\"id\": \"68\", \"text\": \"A. 212\"}, {\"id\": \"69\", \"text\": \"B. 1\"}, {\"id\": \"70\", \"text\": \"C. 2\"}, {\"id\": \"71\", \"text\": \"D. 21\"}]', '[\"69\",\"70\"]', NULL),
(6, 38, 'reading', 28, 1, 'fill_blank', '321', '[]', '1321', '1321332121'),
(6, 39, 'reading', 29, 1, 'multiple_choice', '2123132132', '[{\"id\": \"72\", \"text\": \"B. 321\"}, {\"id\": \"73\", \"text\": \"C. 21321\"}, {\"id\": \"74\", \"text\": \"D. 321\"}]', '[\"72\"]', '2211'),
(6, 40, 'reading', 30, 1, 'multiple_choice', '32', '[{\"id\": \"75\", \"text\": \"A. 13\"}, {\"id\": \"76\", \"text\": \"B. 21\"}, {\"id\": \"77\", \"text\": \"C. 32123\"}, {\"id\": \"78\", \"text\": \"D. 12\"}]', '[\"77\"]', NULL),
(6, 41, 'writing', 42, NULL, 'writing_prompt', '𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!', '[]', NULL, NULL),
(6, 42, 'writing', 41, NULL, 'writing_prompt', 'hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.', '[]', NULL, NULL),
(6, 43, 'speaking', 44, NULL, 'speaking_prompt', 'NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲', '[]', NULL, NULL),
(6, 44, 'speaking', 43, NULL, 'speaking_prompt', 'Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.', '[]', NULL, NULL);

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

--
-- Dumping data for table `attempt_sections`
--

INSERT INTO `attempt_sections` (`attempt_id`, `skill`, `duration_minutes`, `started_at`, `ended_at`, `submitted_at`) VALUES
(1, 'listening', 40, '2026-12-21 16:10:00', '2026-12-21 16:17:49', 1797844669),
(1, 'reading', 40, '2026-12-21 16:17:49', '2026-12-21 16:17:54', 1797844674),
(1, 'speaking', 15, '2026-12-21 16:18:21', '2026-12-21 16:18:48', 1797844728),
(1, 'writing', 60, '2026-12-21 16:17:54', '2026-12-21 16:18:21', 1797844701),
(2, 'writing', 40, '2026-12-21 16:56:04', '2026-12-21 16:56:15', 1797846975),
(3, 'writing', 40, '2026-12-21 17:09:18', '2026-12-21 17:09:23', 1797847763),
(4, 'writing', 40, '2026-12-21 17:13:33', '2026-12-21 17:13:38', 1797848018),
(5, 'speaking', 40, '2026-12-21 17:21:27', '2026-12-21 17:22:05', 1797848525),
(6, 'listening', 40, '2026-12-21 17:20:00', '2026-12-21 17:24:18', 1797848658),
(6, 'reading', 40, '2026-12-21 17:24:18', '2026-12-21 17:25:06', 1797848706),
(6, 'speaking', 15, '2026-12-21 17:25:20', '2026-12-21 17:25:36', 1797848736),
(6, 'writing', 60, '2026-12-21 17:25:06', '2026-12-21 17:25:20', 1797848720);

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
(1, 2, 'đề thi 1', 'thi', 'published'),
(2, 2, 'đề thi 22', '2222', 'published');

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
(1, 1, 1),
(1, 2, 2),
(1, 3, 3),
(1, 4, 4),
(1, 5, 5),
(1, 6, 6),
(1, 7, 7),
(1, 8, 8),
(1, 9, 9),
(1, 10, 10),
(1, 11, 11),
(1, 12, 12),
(1, 13, 13),
(1, 14, 14),
(1, 15, 15),
(1, 16, 16),
(1, 17, 17),
(1, 18, 18),
(1, 19, 19),
(1, 20, 20),
(1, 21, 21),
(1, 22, 22),
(1, 23, 23),
(1, 24, 24),
(1, 25, 25),
(1, 26, 26),
(1, 27, 27),
(1, 28, 28),
(1, 29, 29),
(1, 30, 30),
(1, 31, 31),
(1, 32, 32),
(1, 33, 33),
(1, 34, 34),
(1, 35, 35),
(1, 36, 36),
(1, 37, 37),
(1, 38, 38),
(1, 39, 39),
(1, 40, 40),
(1, 41, 41),
(1, 42, 42),
(1, 43, 43),
(1, 44, 44),
(2, 1, 11),
(2, 2, 12),
(2, 3, 13),
(2, 4, 14),
(2, 5, 15),
(2, 6, 16),
(2, 7, 17),
(2, 8, 18),
(2, 9, 19),
(2, 10, 20),
(2, 11, 1),
(2, 12, 2),
(2, 13, 3),
(2, 14, 4),
(2, 15, 5),
(2, 16, 6),
(2, 17, 7),
(2, 18, 8),
(2, 19, 9),
(2, 20, 10),
(2, 21, 31),
(2, 22, 32),
(2, 23, 33),
(2, 24, 34),
(2, 25, 35),
(2, 26, 36),
(2, 27, 37),
(2, 28, 38),
(2, 29, 39),
(2, 30, 40),
(2, 31, 21),
(2, 32, 22),
(2, 33, 23),
(2, 34, 24),
(2, 35, 25),
(2, 36, 26),
(2, 37, 27),
(2, 38, 28),
(2, 39, 29),
(2, 40, 30),
(2, 41, 42),
(2, 42, 41),
(2, 43, 44),
(2, 44, 43);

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
(1, 'Ky thi tot nghiep', '2026-12-21 16:10:00', '2026-12-21 16:20:00', '2026-12-21 18:45:00', 50, 'scheduled'),
(2, 'Ky thi abc', '2026-12-21 16:15:00', '2026-12-21 16:25:00', '2026-12-21 18:50:00', 22, 'scheduled'),
(3, 'kì thi thứ 2', '2026-12-21 17:20:00', '2026-12-21 17:30:00', '2026-12-21 19:55:00', 2, 'scheduled');

-- --------------------------------------------------------

--
-- Table structure for table `exam_session_registrations`
--

CREATE TABLE `exam_session_registrations` (
  `session_id` int NOT NULL,
  `user_id` int NOT NULL,
  `registered_at` timestamp NOT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_session_registrations`
--

INSERT INTO `exam_session_registrations` (`session_id`, `user_id`, `registered_at`) VALUES
(1, 1, '2026-12-21 09:10:26'),
(2, 1, '2026-12-21 09:10:27'),
(3, 1, '2026-12-21 10:23:36');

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

--
-- Dumping data for table `grades`
--

INSERT INTO `grades` (`id`, `attempt_id`, `skill`, `grader_id`, `correct_count`, `question_count`, `band`, `feedback`, `graded_at`) VALUES
(1, 1, 'listening', NULL, 5, 20, NULL, NULL, '2026-12-21 16:18:48'),
(2, 1, 'reading', NULL, 0, 20, NULL, NULL, '2026-12-21 16:18:48'),
(3, 1, 'writing', 2, NULL, NULL, '3.5', 'như cứt', '2026-12-21 16:20:05'),
(4, 2, 'writing', 2, NULL, NULL, '5.0', '', '2026-12-21 16:57:27'),
(5, 3, 'writing', 2, NULL, NULL, '3.5', '', '2026-12-21 17:09:50'),
(6, 4, 'writing', 2, NULL, NULL, '5.0', '', '2026-12-21 17:13:55'),
(7, 5, 'speaking', 2, NULL, NULL, '4.0', '12321321', '2026-12-21 17:22:27'),
(8, 6, 'listening', NULL, 3, 20, NULL, NULL, '2026-12-21 17:25:36'),
(9, 6, 'reading', NULL, 2, 20, NULL, NULL, '2026-12-21 17:25:36'),
(10, 6, 'speaking', 2, NULL, NULL, '4.5', '', '2026-12-21 17:27:12'),
(11, 6, 'writing', 2, NULL, NULL, '7.0', '', '2026-12-21 17:27:28');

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

--
-- Dumping data for table `grade_criteria_scores`
--

INSERT INTO `grade_criteria_scores` (`grade_id`, `criterion_code`, `target_no`, `score`) VALUES
(3, 'coherence_cohesion', 1, '1.0'),
(3, 'coherence_cohesion', 2, '0.5'),
(3, 'grammatical_range_accuracy', 1, '7.0'),
(3, 'grammatical_range_accuracy', 2, '7.0'),
(3, 'lexical_resource', 1, '4.5'),
(3, 'lexical_resource', 2, '5.0'),
(3, 'task_response', 1, '0.5'),
(3, 'task_response', 2, '2.0'),
(4, 'coherence_cohesion', 1, '6.5'),
(4, 'grammatical_range_accuracy', 1, '6.5'),
(4, 'lexical_resource', 1, '7.0'),
(4, 'task_response', 1, '0.0'),
(5, 'coherence_cohesion', 1, '5.0'),
(5, 'grammatical_range_accuracy', 1, '4.5'),
(5, 'lexical_resource', 1, '4.0'),
(5, 'task_response', 1, '0.0'),
(6, 'coherence_cohesion', 1, '5.5'),
(6, 'grammatical_range_accuracy', 1, '7.5'),
(6, 'lexical_resource', 1, '6.0'),
(6, 'task_response', 1, '1.0'),
(7, 'fluency_coherence', 0, '6.5'),
(7, 'grammatical_range_accuracy', 0, '3.0'),
(7, 'lexical_resource', 0, '5.0'),
(7, 'pronunciation', 0, '1.0'),
(10, 'fluency_coherence', 0, '1.5'),
(10, 'grammatical_range_accuracy', 0, '5.5'),
(10, 'lexical_resource', 0, '3.0'),
(10, 'pronunciation', 0, '7.5'),
(11, 'coherence_cohesion', 1, '8.5'),
(11, 'coherence_cohesion', 2, '5.0'),
(11, 'grammatical_range_accuracy', 1, '5.5'),
(11, 'grammatical_range_accuracy', 2, '6.0'),
(11, 'lexical_resource', 1, '7.5'),
(11, 'lexical_resource', 2, '8.5'),
(11, 'task_response', 1, '6.0'),
(11, 'task_response', 2, '9.0');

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
(1, 'listening', 'NGhe', 4, NULL, 'audio/IELTS Listening Test 78.mp3'),
(2, 'listening', 'Không biết nữa', 6, NULL, 'audio/IELTS Listening Test 82.mp3'),
(3, 'reading', '12222', 10, 'Mn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kíMn ơi cho mình hỏi có ai bị giống mình không ạ. Đến ngày đăng kí mà nó không hiện các môn đăng kí', NULL),
(4, 'reading', '23133212', 11, '𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!', NULL);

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
(1, 1, NULL, 'listening', 1, 'multiple_select', 'aaa', NULL, NULL),
(2, 1, NULL, 'listening', 2, 'multiple_choice', 'ok', NULL, NULL),
(3, 1, NULL, 'listening', 3, 'multiple_select', '12321321', NULL, 'Ko'),
(4, 1, NULL, 'listening', 4, 'fill_blank', '2213', '1232', '131'),
(5, 1, NULL, 'listening', 5, 'matching', '123', '[{\"left\":\"22\",\"right\":\"22\"},{\"left\":\"11211\",\"right\":\"111\"},{\"left\":\"22\",\"right\":\"211\"}]', 'aa'),
(6, 1, NULL, 'listening', 6, 'fill_blank', '321', '321', '321'),
(7, 1, NULL, 'listening', 7, 'multiple_choice', '21', NULL, NULL),
(8, 1, NULL, 'listening', 8, 'fill_blank', '21', '21231', '21'),
(9, 1, NULL, 'listening', 9, 'multiple_select', '123', NULL, NULL),
(10, 1, NULL, 'listening', 10, 'multiple_choice', 'KHong biết', NULL, '222'),
(11, 2, NULL, 'listening', 1, 'fill_blank', '21', '21', '11'),
(12, 2, NULL, 'listening', 2, 'fill_blank', '32', '32', '321'),
(13, 2, NULL, 'listening', 3, 'multiple_select', '21', NULL, '333'),
(14, 2, NULL, 'listening', 4, 'fill_blank', '3', '213', '21'),
(15, 2, NULL, 'listening', 5, 'multiple_choice', '21321321', NULL, '21'),
(16, 2, NULL, 'listening', 6, 'matching', '5', '[{\"left\":\"435435\",\"right\":\"453\"},{\"left\":\"43\",\"right\":\"543\"},{\"left\":\"543\",\"right\":\"4343\"}]', '3444'),
(17, 2, NULL, 'listening', 7, 'multiple_select', '43', NULL, NULL),
(18, 2, NULL, 'listening', 8, 'multiple_choice', '444', NULL, NULL),
(19, 2, NULL, 'listening', 9, 'fill_blank', '33', '3', '333'),
(20, 2, NULL, 'listening', 10, 'multiple_select', '42', NULL, '2'),
(21, 3, NULL, 'reading', 1, 'multiple_choice', '234', NULL, '332'),
(22, 3, NULL, 'reading', 2, 'fill_blank', '321', '321', '321'),
(23, 3, NULL, 'reading', 3, 'matching', '3213', '[{\"left\":\"32\",\"right\":\"32132\"},{\"left\":\"321\",\"right\":\"121\"},{\"left\":\"1\",\"right\":\"2121\"}]', '2112'),
(24, 3, NULL, 'reading', 4, 'fill_blank', '3', '21', '21'),
(25, 3, NULL, 'reading', 5, 'matching', '21', '[{\"left\":\"2121\",\"right\":\"1\"},{\"left\":\"2121\",\"right\":\"21\"},{\"left\":\"2221\",\"right\":\"121\"}]', '2'),
(26, 3, NULL, 'reading', 6, 'multiple_choice', '22244ddsafdfsd', NULL, 'f'),
(27, 3, NULL, 'reading', 7, 'multiple_select', 'qe', NULL, NULL),
(28, 3, NULL, 'reading', 8, 'fill_blank', 'q', 'ewq', 'eưq'),
(29, 3, NULL, 'reading', 9, 'fill_blank', 'ew', 'ewqewq', 'ew'),
(30, 3, NULL, 'reading', 10, 'matching', 'ewq', '[{\"left\":\"eưq\",\"right\":\"ưq\"},{\"left\":\"ewqewq\",\"right\":\"ewqe\"},{\"left\":\"ewq\",\"right\":\"www\"}]', 'ewqewq'),
(31, 4, NULL, 'reading', 1, 'matching', '32', '[{\"left\":\"1321\",\"right\":\"21321\"},{\"left\":\"3\",\"right\":\"3321\"},{\"left\":\"1\",\"right\":\"2121\"},{\"left\":\"1\",\"right\":\"21222\"}]', '233'),
(32, 4, NULL, 'reading', 2, 'multiple_choice', '12', NULL, NULL),
(33, 4, NULL, 'reading', 3, 'multiple_choice', 'cxz', NULL, 'cccc'),
(34, 4, NULL, 'reading', 4, 'multiple_select', 'ss', NULL, NULL),
(35, 4, NULL, 'reading', 5, 'matching', 'ssdq111', '[{\"left\":\"21\",\"right\":\"dsad\"},{\"left\":\"ad\",\"right\":\"sadsa\"}]', '232132'),
(36, 4, NULL, 'reading', 6, 'multiple_select', '21', NULL, '222'),
(37, 4, NULL, 'reading', 7, 'multiple_select', '2334rr4543565768765432', NULL, NULL),
(38, 4, NULL, 'reading', 8, 'fill_blank', '321', '1321', '1321332121'),
(39, 4, NULL, 'reading', 9, 'multiple_choice', '2123132132', NULL, '2211'),
(40, 4, NULL, 'reading', 10, 'multiple_choice', '32', NULL, NULL),
(41, NULL, 7, 'writing', NULL, 'writing_prompt', '𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!  𝗡𝗢𝗘𝗟 𝗥𝗨̛̣𝗖 𝗥𝗢̛̃ – 𝗦𝗔𝗟𝗘 𝗛𝗘̂́𝗧 𝗖𝗢̛̃ 𝗧𝗔̣𝗜 𝗕𝗟𝗨𝗘𝗦𝗞𝗬 𝗚𝗬𝗠!', NULL, NULL),
(42, NULL, 6, 'writing', NULL, 'writing_prompt', 'hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.hú thật là bây h dính với hệ sinh thái Apple + Google nên ít chú ý đến hàng pháp sư trung hoa. Chứ bây h mức độ tích hợp AI của mấy anh pháp sư ko thua hàng mỹ.', NULL, NULL),
(43, NULL, 7, 'speaking', NULL, 'speaking_prompt', 'NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲NG: Steam sắp chính thức đóng thuế cho Việt Nam, đồng nghĩa tín hiệu tích cực có thể Steam sẽ không còn bị chặn ở Việt Nam nữa 😲', NULL, NULL),
(44, NULL, 6, 'speaking', NULL, 'speaking_prompt', 'Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.Khoảng 23h45 ngày 19/12, Hoàng Mạnh H. (SN 2012) chở Lý Hoàng D. (SN 2012) và Vũ Thiên T. (SN 2013) đi chơi. Khi qua quán bi-a ở xã Kiến Xương, tiếng ống xả xe kêu lớn khiến Nguyễn Trần Hoàng A. và Đặng Sơn N. (cùng SN 2009) lấy xe đuổi theo, N. mang theo một thanh kiếm.', NULL, NULL);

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
(1, 1, 'A', '1', 0),
(2, 1, 'B', '2', 1),
(3, 1, 'C', '3', 1),
(4, 1, 'D', '4', 0),
(5, 2, 'A', '1', 0),
(6, 2, 'B', '2', 0),
(7, 2, 'C', '3', 1),
(8, 2, 'D', '4', 0),
(9, 3, 'A', '2', 0),
(10, 3, 'B', '2', 1),
(11, 3, 'C', '12', 1),
(12, 3, 'D', '21', 0),
(13, 7, 'A', '2', 0),
(14, 7, 'B', '1', 1),
(15, 7, 'C', '21', 0),
(16, 7, 'D', '21', 0),
(17, 9, 'A', '1', 1),
(18, 9, 'B', '2', 0),
(19, 9, 'C', '1', 1),
(20, 9, 'D', '21', 0),
(21, 10, 'A', '21', 0),
(22, 10, 'B', '2', 1),
(23, 10, 'C', '1', 0),
(24, 13, 'A', '1', 0),
(25, 13, 'B', '21', 1),
(26, 13, 'C', '12', 1),
(27, 13, 'D', '121', 0),
(28, 15, 'A', '2121', 0),
(29, 15, 'B', '1', 1),
(30, 15, 'C', '32123', 0),
(31, 17, 'A', '43', 0),
(32, 17, 'B', '43', 1),
(33, 17, 'C', '4', 1),
(34, 17, 'D', '343', 0),
(35, 18, 'B', '3', 1),
(36, 18, 'C', '21', 0),
(37, 18, 'D', '32', 0),
(38, 20, 'A', '4324', 0),
(39, 20, 'B', '3423', 1),
(40, 20, 'C', '34', 1),
(41, 20, 'D', '24', 0),
(42, 21, 'A', '432', 0),
(43, 21, 'B', '432', 1),
(44, 21, 'C', '4', 0),
(45, 21, 'D', '32432', 0),
(46, 26, 'B', '121', 0),
(47, 26, 'C', '122', 1),
(48, 26, 'D', '12', 0),
(49, 27, 'A', 'ewqewq', 1),
(50, 27, 'B', 'ewq', 1),
(51, 27, 'C', 'ewq', 0),
(52, 27, 'D', 'ew', 0),
(53, 32, 'A', '321', 0),
(54, 32, 'B', '12', 1),
(55, 32, 'C', '2', 0),
(56, 32, 'D', 'á', 0),
(57, 33, 'A', 'cxz', 0),
(58, 33, 'B', 'c', 1),
(59, 33, 'C', 'xz', 0),
(60, 33, 'D', 'czx', 0),
(61, 34, 'B', 'asa', 1),
(62, 34, 'C', 'ss', 1),
(63, 34, 'D', 'sa', 0),
(64, 36, 'A', '1', 0),
(65, 36, 'B', '1232', 1),
(66, 36, 'C', '312', 1),
(67, 36, 'D', '132', 0),
(68, 37, 'A', '212', 0),
(69, 37, 'B', '1', 1),
(70, 37, 'C', '2', 1),
(71, 37, 'D', '21', 0),
(72, 39, 'B', '321', 1),
(73, 39, 'C', '21321', 0),
(74, 39, 'D', '321', 0),
(75, 40, 'A', '13', 0),
(76, 40, 'B', '21', 0),
(77, 40, 'C', '32123', 1),
(78, 40, 'D', '12', 0);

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
(1, '123', '$2y$10$xxYiKawM5g66cbcsUGiftO7QIpwnkQ2Fdb0LfvCDOpshPVzbOm3qa', '123', 'student', '2026-12-21 07:39:50'),
(2, 'teacher', '$2y$10$wylfyPMVCn1owApKjcXMCOiVGLCzR8uCTx8bEdewI6yvAR4FeytXW', 'Tín', 'teacher', '2026-12-21 07:40:03'),
(3, 'admin', '$2y$10$8CPGtxRDeNmiIlf9zBq04uoQZGFAYFBqQh04SPjo0cFUzgI0ASDaG', 'ad', 'admin', '2026-12-21 07:40:10'),
(4, 'tintin183', '$2y$10$MBtGy1rhvTx7/ly16A5lBOMjJY2kv2.2ExbydhDwFxc7M9VvXN9I.', 'tintin', 'teacher', '2026-12-21 11:30:45'),
(5, '1111', '$2y$10$CHdrIIo47ZRJjVIjzirZY.dvyRK5dYUHQi8C4KWz4KqIs9OpGaGx2', 'trọng tín', 'student', '2026-12-21 13:51:01'),
(6, '12', '$2y$10$jaCmAnUPgaq1kta0R/9qXeNzu0HHPVe6iqnYatG9bQVA5ITV0CdZq', '1112', 'student', '2026-12-21 13:53:19');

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
  ADD KEY `exam_id` (`exam_id`,`question_id`),
  ADD KEY `idx_question_id` (`question_id`);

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
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `grades`
--
ALTER TABLE `grades`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `materials`
--
ALTER TABLE `materials`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `question_options`
--
ALTER TABLE `question_options`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT for table `topics`
--
ALTER TABLE `topics`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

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
