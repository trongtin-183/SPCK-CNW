-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 22, 2026 at 11:11 AM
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
(1, 2, 1, 3, 2, 0, '2026-12-22 17:47:08', '2026-12-22 17:48:46', '2026-12-22 10:48:46', 'graded');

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
(1, 1, '321321', NULL, 1, '2026-12-22 17:47:39'),
(1, 2, '33333', NULL, 1, '2026-12-22 17:47:42'),
(1, 3, '2452', NULL, 2, '2026-12-22 17:47:43'),
(1, 4, '1fds', NULL, 2, '2026-12-22 17:47:45'),
(1, 5, 'fdsaa', NULL, 2, '2026-12-22 17:47:45'),
(1, 6, NULL, NULL, 0, NULL),
(1, 7, '[\"4\"]', NULL, 1, '2026-12-22 17:47:48'),
(1, 8, '[\"8\",\"9\"]', NULL, 1, '2026-12-22 17:47:48'),
(1, 9, '[\"R2\",\"R1\",\"R3\",\"R2\"]', NULL, 4, '2026-12-22 17:47:53'),
(1, 10, '[\"13\"]', NULL, 1, '2026-12-22 17:47:56'),
(1, 11, '[\"16\"]', NULL, 1, '2026-12-22 17:47:18'),
(1, 12, '[\"19\",\"20\",\"21\"]', NULL, 3, '2026-12-22 17:47:21'),
(1, 13, '[\"24\",\"25\"]', NULL, 3, '2026-12-22 17:47:22'),
(1, 14, '[\"29\"]', NULL, 1, '2026-12-22 17:47:23'),
(1, 15, '[\"R2\",\"R1\",\"R2\"]', NULL, 3, '2026-12-22 17:47:27'),
(1, 16, '[\"32\"]', NULL, 2, '2026-12-22 17:47:28'),
(1, 17, '2212', NULL, 1, '2026-12-22 17:47:30'),
(1, 18, '321', NULL, 1, '2026-12-22 17:47:33'),
(1, 19, '32132133', NULL, 2, '2026-12-22 17:47:34'),
(1, 20, '3323', NULL, 2, '2026-12-22 17:47:36'),
(1, 31, NULL, NULL, 0, NULL),
(1, 32, NULL, NULL, 0, NULL),
(1, 33, NULL, NULL, 0, NULL),
(1, 34, NULL, NULL, 0, NULL),
(1, 35, NULL, NULL, 0, NULL),
(1, 36, NULL, NULL, 0, NULL),
(1, 37, '[\"68\"]', NULL, 1, '2026-12-22 17:47:59'),
(1, 38, '2212', NULL, 1, '2026-12-22 17:48:00'),
(1, 39, '221', NULL, 1, '2026-12-22 17:48:04'),
(1, 40, '[\"71\",\"72\",\"73\"]', NULL, 4, '2026-12-22 17:48:03'),
(1, 51, NULL, NULL, 0, NULL),
(1, 52, NULL, NULL, 0, NULL),
(1, 53, NULL, NULL, 0, NULL),
(1, 54, NULL, NULL, 0, NULL),
(1, 55, NULL, NULL, 0, NULL),
(1, 56, NULL, NULL, 0, NULL),
(1, 57, NULL, NULL, 0, NULL),
(1, 58, NULL, NULL, 0, NULL),
(1, 59, NULL, NULL, 0, NULL),
(1, 60, NULL, NULL, 0, NULL),
(1, 62, NULL, NULL, 0, NULL),
(1, 64, NULL, 'audioStudent/thi_547e1a54eba70acefaedeceef7739dbd2c37a755.wav', 1, '2026-12-22 17:48:46'),
(1, 67, 'I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know ', NULL, 3, '2026-12-22 17:48:19'),
(1, 68, 'I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know I dont know ', NULL, 1, '2026-12-22 17:48:23');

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
(1, 'listening', 1, 2, '', 'c700e78b74c8c341eca95752aaf59e32289cc6ddc470ce9a3141cb75c9ec97c9.mp3'),
(1, 'listening', 2, 1, '', 'd3659488dab2030947d630c7b5a43f380537c618a5191b82613064893c969842.mp3'),
(1, 'reading', 1, 6, 'Despite the specialization of scientific research, amateurs still have an important role to play.\r\nDuring the scientific revolution of the 17th century, scientists were largely men of private means\r\nwho pursued their interest in natural philosophy for their own edification. Only in the past century\r\nor two has it become possible to make a living from investigating the workings of nature. Modern\r\nscience was, in other words, built on the work of amateurs. Today, science is an increasingly\r\nspecialized and compartmentalized subject, the domain of experts who know more and more about\r\nless and less. Perhaps surprisingly, however, amateurs – even those without private means – are\r\nstill important.\r\nA recent poll carried out at a meeting of the American Association for the Advancement of Science\r\nby astronomer Dr Richard Fienberg found that, in addition to his field of astronomy, amateurs are\r\nactively involved in such fields as acoustics, horticulture, ornithology, meteorology, hydrology and\r\npalaeontology. Far from being crackpots, amateur scientists are often in close touch with\r\nprofessionals, some of whom rely heavily on their co-operation.', ''),
(1, 'reading', 2, 4, 'Australia is a nation of beer drinkers. Actually, make that wine. Yes, wine has now just about supplanted\r\nbeer as the alcoholic drink of choice, probably because of the extensive range of choices available and\r\nthe rich culture behind them. This all adds a certain depth and intimacy to the drinking process which\r\nbeer just cannot match. In addition, although wine drinkers seldom think about it, moderate\r\nconsumption seems to be beneficial for the health, lowering the incidence of heart disease and various\r\nother ailments.\r\nWine is the product of the fermentation of grape juice, in which yeast (a fungus) consumes the natural\r\nsugars within, producing alcohol and carbon dioxide as waste. Yeast grows naturally on many varieties\r\nof grapes, often visible as a white powder, and causing fermentation directly on the plant. Thus, the\r\ndiscovery of wine-making was inevitable at some stage in human history. The evidence shows that this\r\nwas at least 8,000 years ago in the Near East. From there, wine-making spread around the ancient\r\nMediterranean civilisations, where the liquid was extensively produced, drunk, and traded. To this day,\r\nthe biggest drinkers of wine remain the Mediterranean countries, with France leading the way.\r\nThis leads to the classification of wines, which is quite complex. It often begins with the colour: red or\r\nwhite. Most people do not know that the colour of wine is not due to the grapes used (whose skins are\r\neither green or purple), but to the wine-making process itself. All grape juice is clear. Red wines are\r\nproduced by leaving the grape skin in contact with the juice during fermentation; white wines by not\r\ndoing so. Thus, white wine can be made from dark-coloured grapes, provided that the skin is separated\r\nearly, although the resultant wine may have a pinkish tinge.', '');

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
(1, 1, 'listening', 11, 2, 'fill_blank', '• The main hall seats 200\r\nRoom and cost\r\n• The (1) ............................... room seats 100\r\n• Cost of main hall for Saturday evening: (2) ............................... £ + £250\r\ndeposit (3) ............................... payment is required)\r\n• Cost includes use of tables and chairs and also (4) ...............................\r\n• Additional charge for use of the kitchen: £25\r\nBefore the event\r\n• Will need a (5) ............................... licence', '[]', 'Charlton', NULL),
(1, 2, 'listening', 12, 2, 'fill_blank', '• The main hall seats 200\r\nRoom and cost\r\n• The (1) ............................... room seats 100\r\n• Cost of main hall for Saturday evening: (2) ............................... £ + £250\r\ndeposit (3) ............................... payment is required)\r\n• Cost includes use of tables and chairs and also (4) ...............................\r\n• Additional charge for use of the kitchen: £25\r\nBefore the event\r\n• Will need a (5) ............................... licence', '[]', '£115', NULL),
(1, 3, 'listening', 13, 2, 'fill_blank', '• The main hall seats 200\r\nRoom and cost\r\n• The (1) ............................... room seats 100\r\n• Cost of main hall for Saturday evening: (2) ............................... £ + £250\r\ndeposit (3) ............................... payment is required)\r\n• Cost includes use of tables and chairs and also (4) ...............................\r\n• Additional charge for use of the kitchen: £25\r\nBefore the event\r\n• Will need a (5) ............................... licence', '[]', 'cash', NULL),
(1, 4, 'listening', 14, 2, 'fill_blank', '• The main hall seats 200\r\nRoom and cost\r\n• The (1) ............................... room seats 100\r\n• Cost of main hall for Saturday evening: (2) ............................... £ + £250\r\ndeposit (3) ............................... payment is required)\r\n• Cost includes use of tables and chairs and also (4) ...............................\r\n• Additional charge for use of the kitchen: £25\r\nBefore the event\r\n• Will need a (5) ............................... licence', '[]', 'parking', NULL),
(1, 5, 'listening', 15, 2, 'fill_blank', '• The main hall seats 200\r\nRoom and cost\r\n• The (1) ............................... room seats 100\r\n• Cost of main hall for Saturday evening: (2) ............................... £ + £250\r\ndeposit (3) ............................... payment is required)\r\n• Cost includes use of tables and chairs and also (4) ...............................\r\n• Additional charge for use of the kitchen: £25\r\nBefore the event\r\n• Will need a (5) ............................... licence', '[]', 'music', NULL),
(1, 6, 'listening', 16, 2, 'multiple_choice', 'The students in Akira Miyake’s study were all majoring in', '[{\"id\": \"1\", \"text\": \"A. physics\"}, {\"id\": \"2\", \"text\": \"B. psychology or physics\"}, {\"id\": \"3\", \"text\": \"C. science, technology, engineering or mathematics\"}]', '[\"2\"]', NULL),
(1, 7, 'listening', 17, 2, 'multiple_choice', 'The aim of Miyake’s study was to investigate', '[{\"id\": \"4\", \"text\": \"A. what kind of women choose to study physics\"}, {\"id\": \"5\", \"text\": \"B. a way of improving women’s performance in physics\"}, {\"id\": \"6\", \"text\": \"C. whether fewer women than men study physics at college\"}, {\"id\": \"7\", \"text\": \"D. the teachers marked them in an unfair way\"}]', '[\"5\"]', NULL),
(1, 8, 'listening', 18, 2, 'multiple_select', 'Miyake’s team asked the students to write about', '[{\"id\": \"8\", \"text\": \"A. the male students expected them to do badly\"}, {\"id\": \"9\", \"text\": \"B. their test results were lower than the male students’\"}, {\"id\": \"10\", \"text\": \"C. what they enjoyed about studying physics\"}, {\"id\": \"11\", \"text\": \"D. something that was important to them personally\"}]', '[\"8\",\"9\"]', NULL),
(1, 9, 'listening', 19, 2, 'matching', 'connect', '{\"left\": [\"L1\", \"L2\", \"L3\", \"L4\"], \"right\": [\"R3\", \"R2\", \"R4\", \"R1\"]}', '[\"R1\",\"R2\",\"R3\",\"R4\"]', 'không'),
(1, 10, 'listening', 20, 2, 'multiple_choice', 'What surprised the researchers about the study?', '[{\"id\": \"12\", \"text\": \"A. how few students managed to get A grades\"}, {\"id\": \"13\", \"text\": \"B. the positive impact it had on physics results for women\"}, {\"id\": \"14\", \"text\": \"C. the difference between male and female performance\"}]', '[\"13\"]', NULL),
(1, 11, 'listening', 1, 1, 'multiple_choice', 'What do the students agree should be included in their aims?', '[{\"id\": \"15\", \"text\": \"A. factors affecting where organisms live\"}, {\"id\": \"16\", \"text\": \"B. the need to preserve endangered species\"}, {\"id\": \"17\", \"text\": \"C. techniques for classifying different organisms\"}, {\"id\": \"18\", \"text\": \"D. the order in which information is given\"}]', '[\"16\"]', 'Because'),
(1, 12, 'listening', 2, 1, 'multiple_select', 'Which TWO changes have been made so far during the refurbishment of the\r\ntheatre?', '[{\"id\": \"19\", \"text\": \"A. Some rooms now have a different use.\"}, {\"id\": \"20\", \"text\": \"B. A different type of seating has been installed.\"}, {\"id\": \"21\", \"text\": \"C. An elevator has been installed.\"}, {\"id\": \"22\", \"text\": \"D. The outside of the building has been repaired.\"}]', '[\"20\",\"22\"]', NULL),
(1, 13, 'listening', 3, 1, 'multiple_select', 'Which TWO facilities does the theatre currently offer to the public?', '[{\"id\": \"23\", \"text\": \"A. rooms for hire\"}, {\"id\": \"24\", \"text\": \"B. backstage tours\"}, {\"id\": \"25\", \"text\": \"C. a cafe\"}, {\"id\": \"26\", \"text\": \"D. hire of costumes\"}]', '[\"25\",\"26\"]', NULL),
(1, 14, 'listening', 4, 1, 'multiple_choice', 'What aspect of the flight does the man complain about?', '[{\"id\": \"27\", \"text\": \"A. punctuality\"}, {\"id\": \"28\", \"text\": \"B. legroom\"}, {\"id\": \"29\", \"text\": \"C. satisfied\"}, {\"id\": \"30\", \"text\": \"D. temperature\"}]', '[\"29\"]', NULL),
(1, 15, 'listening', 5, 1, 'matching', 'Nối', '{\"left\": [\"L1\", \"L2\", \"L3\"], \"right\": [\"R2\", \"R3\", \"R1\"]}', '[\"R1\",\"R2\",\"R3\"]', NULL),
(1, 16, 'listening', 6, 1, 'multiple_choice', 'What does the man think of the service of the staff?', '[{\"id\": \"31\", \"text\": \"A. satisfied\"}, {\"id\": \"32\", \"text\": \"B. long wait\"}, {\"id\": \"33\", \"text\": \"C. bad attitude\"}]', '[\"33\"]', NULL),
(1, 17, 'listening', 7, 1, 'fill_blank', 'The man felt satisfied with ...................................... because it was quick.', '[]', 'security', NULL),
(1, 18, 'listening', 8, 1, 'fill_blank', 'During the flight ...................................... facilities helped him distract from other poor', '[]', 'entertainment', NULL),
(1, 19, 'listening', 9, 1, 'fill_blank', 'As a gift a 20% discount on the ...................................... fees will be offered.', '[]', 'hotel', NULL),
(1, 20, 'listening', 10, 1, 'fill_blank', 'The flight company also offers the man a ...................................... worth £20.', '[]', 'phone card', NULL),
(1, 31, 'reading', 31, 2, 'multiple_choice', 'TRUE if the statement agrees with the information\r\nFALSE if the statement contradicts the information\r\nNOT GIVEN If there is no information on this\r\n1. Wine is popular in Australia because it is healthy.', '[{\"id\": \"51\", \"text\": \"A. TRUE\"}, {\"id\": \"52\", \"text\": \"B. FALSE\"}, {\"id\": \"53\", \"text\": \"C. NOT GIVEN\"}]', '[\"52\"]', NULL),
(1, 32, 'reading', 32, 2, 'multiple_choice', 'TRUE if the statement agrees with the information\r\nFALSE if the statement contradicts the information\r\nNOT GIVEN If there is no information on this\r\n2. Yeast is white-coloured.', '[{\"id\": \"54\", \"text\": \"A. TRUE\"}, {\"id\": \"55\", \"text\": \"B. FALSE\"}, {\"id\": \"56\", \"text\": \"C. NOT GIVEN\"}]', '[\"55\"]', NULL),
(1, 33, 'reading', 33, 2, 'multiple_choice', 'TRUE if the statement agrees with the information\r\nFALSE if the statement contradicts the information\r\nNOT GIVEN If there is no information on this\r\n3. Wine is popular in the Near East.', '[{\"id\": \"57\", \"text\": \"A. TRUE\"}, {\"id\": \"58\", \"text\": \"B. FALSE\"}, {\"id\": \"59\", \"text\": \"C. NOT GIVEN\"}]', '[\"59\"]', NULL),
(1, 34, 'reading', 34, 2, 'multiple_choice', 'TRUE if the statement agrees with the information\r\nFALSE if the statement contradicts the information\r\nNOT GIVEN If there is no information on this\r\n4. Blended wines are usually cheaper.', '[{\"id\": \"60\", \"text\": \"A. TRUE\"}, {\"id\": \"61\", \"text\": \"B. FALSE\"}, {\"id\": \"62\", \"text\": \"C. NOT GIVEN\"}]', '[\"61\"]', NULL),
(1, 35, 'reading', 35, 2, 'multiple_select', 'Vintage wines are', '[{\"id\": \"63\", \"text\": \"A. mostly better.\"}, {\"id\": \"64\", \"text\": \"B. often preferred.\"}, {\"id\": \"65\", \"text\": \"C. often discussed.\"}, {\"id\": \"66\", \"text\": \"D. more costly.\"}]', '[\"63\",\"64\"]', NULL),
(1, 36, 'reading', 36, 2, 'matching', 'CONNECT', '{\"left\": [\"L1\", \"L2\", \"L3\"], \"right\": [\"R2\", \"R1\", \"R3\"]}', '[\"R1\",\"R2\",\"R3\"]', NULL),
(1, 37, 'reading', 37, 2, 'multiple_choice', 'The author thinks that wine terminology is', '[{\"id\": \"67\", \"text\": \"A. unnecessary.\"}, {\"id\": \"68\", \"text\": \"B. serious.\"}, {\"id\": \"69\", \"text\": \"C. good.\"}, {\"id\": \"70\", \"text\": \"D. bad.\"}]', '[\"67\"]', NULL),
(1, 38, 'reading', 38, 2, 'fill_blank', 'Red wines use (8).................... in fermentation', '[]', 'colour', NULL),
(1, 39, 'reading', 39, 2, 'fill_blank', 'grape species can be (7)................ or blended', '[]', 'untracked', NULL),
(1, 40, 'reading', 40, 2, 'multiple_select', 'Questionsssss', '[{\"id\": \"71\", \"text\": \"A. 1\"}, {\"id\": \"72\", \"text\": \"B. 2\"}, {\"id\": \"73\", \"text\": \"C. 3\"}, {\"id\": \"74\", \"text\": \"D. 4\"}]', '[\"71\",\"72\",\"73\"]', NULL),
(1, 51, 'reading', 21, 1, 'fill_blank', 'Prior to the 19th century, professional (1)....................did not exist and scientific research was\r\nlargely carried out by amateurs. However, while (2)..............................today is mostly the domain\r\nof professionals, a recent US survey highlighted the fact that amateurs play an important role in at\r\nleast seven (3)......................and indeed many professionals are reliant on their\r\n(4)..........................In areas such as astronomy, amateurs can be invaluable when making specific\r\n(5)..........................on a global basis.', '[]', 'prove', NULL),
(1, 52, 'reading', 22, 1, 'fill_blank', 'Prior to the 19th century, professional (1)....................did not exist and scientific research was\r\nlargely carried out by amateurs. However, while (2)..............................today is mostly the domain\r\nof professionals, a recent US survey highlighted the fact that amateurs play an important role in at\r\nleast seven (3)......................and indeed many professionals are reliant on their\r\n(4)..........................In areas such as astronomy, amateurs can be invaluable when making specific\r\n(5)..........................on a global basis.', '[]', 'building', NULL),
(1, 53, 'reading', 23, 1, 'fill_blank', 'Prior to the 19th century, professional (1)....................did not exist and scientific research was\r\nlargely carried out by amateurs. However, while (2)..............................today is mostly the domain\r\nof professionals, a recent US survey highlighted the fact that amateurs play an important role in at\r\nleast seven (3)......................and indeed many professionals are reliant on their\r\n(4)..........................In areas such as astronomy, amateurs can be invaluable when making specific\r\n(5)..........................on a global basis.', '[]', 'required', NULL),
(1, 54, 'reading', 24, 1, 'fill_blank', 'Prior to the 19th century, professional (1)....................did not exist and scientific research was\r\nlargely carried out by amateurs. However, while (2)..............................today is mostly the domain\r\nof professionals, a recent US survey highlighted the fact that amateurs play an important role in at\r\nleast seven (3)......................and indeed many professionals are reliant on their\r\n(4)..........................In areas such as astronomy, amateurs can be invaluable when making specific\r\n(5)..........................on a global basis.', '[]', 'appearance', 'appea  anceappea ancea ppear ra nceap aranceappearance  appe aranc appearanceap pear app earan c e ppear ceap pearan cea ppe a rance a ppearance'),
(1, 55, 'reading', 25, 1, 'fill_blank', 'Prior to the 19th century, professional (1)....................did not exist and scientific research was\r\nlargely carried out by amateurs. However, while (2)..............................today is mostly the domain\r\nof professionals, a recent US survey highlighted the fact that amateurs play an important role in at\r\nleast seven (3)......................and indeed many professionals are reliant on their\r\n(4)..........................In areas such as astronomy, amateurs can be invaluable when making specific\r\n(5)..........................on a global basis.', '[]', 'appearance', 'ok'),
(1, 56, 'reading', 26, 1, 'multiple_choice', 'When discussing the debate on literacy in education, the writer notes that', '[{\"id\": \"98\", \"text\": \"A. children cannot read and write as well as they used to.\"}, {\"id\": \"99\", \"text\": \"B. academic work has improved over the last 20 years.\"}, {\"id\": \"100\", \"text\": \"C. there is evidence that literacy is related to external factors.\"}, {\"id\": \"101\", \"text\": \"D. there are opposing arguments that are equally convincing.\"}]', '[\"100\"]', 'there are opposing arguments that are equally convincing.'),
(1, 57, 'reading', 27, 1, 'multiple_choice', 'According to the writer, the main problem that schools face today is', '[{\"id\": \"102\", \"text\": \"A. how best to teach the skills of reading and writing.\"}, {\"id\": \"103\", \"text\": \"B. how best to incorporate technology into classroom teaching.\"}, {\"id\": \"104\", \"text\": \"C. finding the means to purchase technological equipment.\"}, {\"id\": \"105\", \"text\": \"D. managing the widely differing levels of literacy amongst pupils.\"}]', '[\"104\"]', NULL),
(1, 58, 'reading', 28, 1, 'matching', 'noios', '{\"left\": [\"L1\", \"L2\", \"L3\", \"L4\"], \"right\": [\"R1\", \"R4\", \"R3\", \"R2\"]}', '[\"R1\",\"R2\",\"R3\",\"R4\"]', NULL),
(1, 59, 'reading', 29, 1, 'multiple_select', 'At the end of the article, the writer is suggesting that', '[{\"id\": \"106\", \"text\": \"A. literature and culture cannot be divorced.\"}, {\"id\": \"107\", \"text\": \"B. the term ‘literacy’ has not been very useful.\"}, {\"id\": \"108\", \"text\": \"C. 10 per cent of the population never read literature.\"}, {\"id\": \"109\", \"text\": \"D. our exposure to cultural information is likely to increase.\"}]', '[\"106\",\"107\",\"108\"]', NULL),
(1, 60, 'reading', 30, 1, 'fill_blank', '1222222', '[]', '222', NULL),
(1, 62, 'speaking', 43, NULL, 'speaking_prompt', 'Did you enjoy traveling by car when you were a kid?\r\nWhat types of cars do you like?\r\nDo you prefer to be a driver or a passenger?\r\nWhat do you usually do when there is a traffic jam?\r\nDo you think car colours are important?\r\nWill you buy an expensive car in the future?', '[]', NULL, NULL),
(1, 64, 'speaking', 44, NULL, 'speaking_prompt', 'What is the purpose of punishment?\r\nWhat are the rules people should obey at work?\r\nHow can parents and teachers help children understand and follow rules?\r\nAre children unhappy with the school rules?\r\nDo you think school rules are important?\r\nWhat kinds of rules do schools in Vietnam have?', '[]', NULL, NULL),
(1, 67, 'writing', 41, NULL, 'writing_prompt', 'Some people think that it is best to live in a horizontal city while others think of a vertical city. Discuss both views and give your opinion.', '[]', NULL, NULL),
(1, 68, 'writing', 42, NULL, 'writing_prompt', 'The graph below gives information about the price of bananas in four countries between 1994 and 2004. Summarise the information by selecting and reporting the main features, and make comparisons where relevant.', '[]', NULL, NULL);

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
(1, 'listening', 40, '2026-12-22 17:40:00', '2026-12-22 17:47:57', 1797936477),
(1, 'reading', 40, '2026-12-22 17:47:57', '2026-12-22 17:48:05', 1797936485),
(1, 'speaking', 15, '2026-12-22 17:48:24', '2026-12-22 17:48:46', 1797936526),
(1, 'writing', 60, '2026-12-22 17:48:05', '2026-12-22 17:48:24', 1797936504);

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
(1, 1, 'Đề 1', 'Mô tả', 'published'),
(2, 1, 'Đề 2', 'mt', 'published'),
(3, 6, 'Đề 3', '1232', 'published'),
(4, 6, 'Đề 4', 'mota', 'draft'),
(5, 1, 'Đề 5', '123323', 'published');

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
(1, 21, 1),
(1, 22, 2),
(1, 23, 3),
(1, 24, 4),
(1, 25, 5),
(1, 26, 6),
(1, 27, 7),
(1, 28, 8),
(1, 29, 9),
(1, 30, 10),
(1, 41, 21),
(1, 42, 22),
(1, 43, 23),
(1, 44, 24),
(1, 45, 25),
(1, 46, 26),
(1, 47, 27),
(1, 48, 28),
(1, 49, 29),
(1, 50, 30),
(1, 51, 31),
(1, 52, 32),
(1, 53, 33),
(1, 54, 34),
(1, 55, 35),
(1, 56, 36),
(1, 57, 37),
(1, 58, 38),
(1, 59, 39),
(1, 60, 40),
(1, 61, 42),
(1, 62, 43),
(1, 63, 44),
(1, 68, 41),
(2, 1, 1),
(2, 2, 2),
(2, 3, 3),
(2, 4, 4),
(2, 5, 5),
(2, 6, 6),
(2, 7, 7),
(2, 8, 8),
(2, 9, 9),
(2, 10, 10),
(2, 11, 11),
(2, 12, 12),
(2, 13, 13),
(2, 14, 14),
(2, 15, 15),
(2, 16, 16),
(2, 17, 17),
(2, 18, 18),
(2, 19, 19),
(2, 20, 20),
(2, 41, 21),
(2, 42, 22),
(2, 43, 23),
(2, 44, 24),
(2, 45, 25),
(2, 46, 26),
(2, 47, 27),
(2, 48, 28),
(2, 49, 29),
(2, 50, 30),
(2, 51, 31),
(2, 52, 32),
(2, 53, 33),
(2, 54, 34),
(2, 55, 35),
(2, 56, 36),
(2, 57, 37),
(2, 58, 38),
(2, 59, 39),
(2, 60, 40),
(2, 61, 42),
(2, 62, 43),
(2, 64, 44),
(2, 68, 41),
(3, 1, 11),
(3, 2, 12),
(3, 3, 13),
(3, 4, 14),
(3, 5, 15),
(3, 6, 16),
(3, 7, 17),
(3, 8, 18),
(3, 9, 19),
(3, 10, 20),
(3, 11, 1),
(3, 12, 2),
(3, 13, 3),
(3, 14, 4),
(3, 15, 5),
(3, 16, 6),
(3, 17, 7),
(3, 18, 8),
(3, 19, 9),
(3, 20, 10),
(3, 31, 31),
(3, 32, 32),
(3, 33, 33),
(3, 34, 34),
(3, 35, 35),
(3, 36, 36),
(3, 37, 37),
(3, 38, 38),
(3, 39, 39),
(3, 40, 40),
(3, 51, 21),
(3, 52, 22),
(3, 53, 23),
(3, 54, 24),
(3, 55, 25),
(3, 56, 26),
(3, 57, 27),
(3, 58, 28),
(3, 59, 29),
(3, 60, 30),
(3, 62, 43),
(3, 64, 44),
(3, 67, 41),
(3, 68, 42),
(4, 1, 11),
(4, 2, 12),
(4, 3, 13),
(4, 4, 14),
(4, 5, 15),
(4, 6, 16),
(4, 7, 17),
(4, 8, 18),
(4, 9, 19),
(4, 10, 20),
(4, 11, 1),
(4, 12, 2),
(4, 13, 3),
(4, 14, 4),
(4, 15, 5),
(4, 16, 6),
(4, 17, 7),
(4, 18, 8),
(4, 19, 9),
(4, 20, 10),
(4, 31, 31),
(4, 32, 32),
(4, 33, 33),
(4, 34, 34),
(4, 35, 35),
(4, 36, 36),
(4, 37, 37),
(4, 38, 38),
(4, 39, 39),
(4, 40, 40),
(4, 51, 21),
(4, 52, 22),
(4, 53, 23),
(4, 54, 24),
(4, 55, 25),
(4, 56, 26),
(4, 57, 27),
(4, 58, 28),
(4, 59, 29),
(4, 60, 30),
(4, 62, 43),
(4, 64, 44),
(4, 67, 41),
(4, 69, 42),
(5, 11, 11),
(5, 12, 12),
(5, 13, 13),
(5, 14, 14),
(5, 15, 15),
(5, 16, 16),
(5, 17, 17),
(5, 18, 18),
(5, 19, 19),
(5, 20, 20),
(5, 21, 1),
(5, 22, 2),
(5, 23, 3),
(5, 24, 4),
(5, 25, 5),
(5, 26, 6),
(5, 27, 7),
(5, 28, 8),
(5, 29, 9),
(5, 30, 10),
(5, 41, 31),
(5, 42, 32),
(5, 43, 33),
(5, 44, 34),
(5, 45, 35),
(5, 46, 36),
(5, 47, 37),
(5, 48, 38),
(5, 49, 39),
(5, 50, 40),
(5, 51, 21),
(5, 52, 22),
(5, 53, 23),
(5, 54, 24),
(5, 55, 25),
(5, 56, 26),
(5, 57, 27),
(5, 58, 28),
(5, 59, 29),
(5, 60, 30),
(5, 63, 43),
(5, 65, 44),
(5, 67, 41),
(5, 68, 42);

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
(1, 'Kỳ thi tốt nghiệp', '2026-12-22 17:40:00', '2026-12-22 17:50:00', '2026-12-22 20:15:00', 20, 'scheduled'),
(2, 'Kỳ thi thứ nhất', '2026-12-22 17:50:00', '2026-12-22 18:00:00', '2026-12-22 20:25:00', 30, 'scheduled');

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
(1, 2, '2026-12-22 10:45:51'),
(2, 2, '2026-12-22 10:45:49');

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
(1, 1, 'listening', NULL, 4, 20, '3.0', NULL, '2026-12-22 17:48:46'),
(2, 1, 'reading', NULL, 1, 20, '1.0', NULL, '2026-12-22 17:48:46'),
(3, 1, 'writing', 1, NULL, NULL, '4.0', '', '2026-12-22 17:57:01'),
(4, 1, 'speaking', 1, NULL, NULL, '3.5', 'Không hay', '2026-12-22 17:57:22');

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
(3, 'coherence_cohesion', 1, '4.5'),
(3, 'coherence_cohesion', 2, '5.5'),
(3, 'grammatical_range_accuracy', 1, '4.5'),
(3, 'grammatical_range_accuracy', 2, '2.5'),
(3, 'lexical_resource', 1, '2.0'),
(3, 'lexical_resource', 2, '5.0'),
(3, 'task_response', 1, '1.0'),
(3, 'task_response', 2, '5.5'),
(4, 'fluency_coherence', 0, '2.0'),
(4, 'grammatical_range_accuracy', 0, '2.0'),
(4, 'lexical_resource', 0, '4.0'),
(4, 'pronunciation', 0, '6.5');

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
(1, 'listening', 'Listening 78', 4, NULL, 'audio/IELTS Listening Test 78.mp3'),
(2, 'listening', 'Listening 79', 1, NULL, 'audio/IELTS Listening Test 79.mp3'),
(3, 'listening', 'Listening 87', 8, NULL, 'audio/IELTS Listening Test 87.mp3'),
(4, 'reading', 'Make That Wine!', 5, 'Australia is a nation of beer drinkers. Actually, make that wine. Yes, wine has now just about supplanted\r\nbeer as the alcoholic drink of choice, probably because of the extensive range of choices available and\r\nthe rich culture behind them. This all adds a certain depth and intimacy to the drinking process which\r\nbeer just cannot match. In addition, although wine drinkers seldom think about it, moderate\r\nconsumption seems to be beneficial for the health, lowering the incidence of heart disease and various\r\nother ailments.\r\nWine is the product of the fermentation of grape juice, in which yeast (a fungus) consumes the natural\r\nsugars within, producing alcohol and carbon dioxide as waste. Yeast grows naturally on many varieties\r\nof grapes, often visible as a white powder, and causing fermentation directly on the plant. Thus, the\r\ndiscovery of wine-making was inevitable at some stage in human history. The evidence shows that this\r\nwas at least 8,000 years ago in the Near East. From there, wine-making spread around the ancient\r\nMediterranean civilisations, where the liquid was extensively produced, drunk, and traded. To this day,\r\nthe biggest drinkers of wine remain the Mediterranean countries, with France leading the way.\r\nThis leads to the classification of wines, which is quite complex. It often begins with the colour: red or\r\nwhite. Most people do not know that the colour of wine is not due to the grapes used (whose skins are\r\neither green or purple), but to the wine-making process itself. All grape juice is clear. Red wines are\r\nproduced by leaving the grape skin in contact with the juice during fermentation; white wines by not\r\ndoing so. Thus, white wine can be made from dark-coloured grapes, provided that the skin is separated\r\nearly, although the resultant wine may have a pinkish tinge.', NULL),
(5, 'reading', 'That Vision Thing', 2, 'In the past, management took a minor role in influencing motivation. It was generally considered that if\r\nthe correct tools, training, and environment were provided, individuals would do their jobs, and that this\r\nwas sufficient in itself. People in organisations were considered ‘personnel’. But look how it has now\r\nchanged. ‘Personnel’ have become ‘human resources’. and staff are now seen in terms of strategic\r\npotential, and with appropriate development, are one of the most important assets organisations may\r\nhave.\r\nA key aspect of this is motivation, and to achieve it, the latest buzzword is envisioning. We often hear\r\nmanagement gurus propounding the thesis that any leader of worth must have a vision. This can unite,\r\ninspire, and direct the energies of the staff in the right direction. In the absence of such a ‘visionary\r\nleader’, the organisation necessarily flounders in complete aimlessness – or at least, that is what we are\r\nled to believe. And yet I strongly disagree that this ‘vision thing’ (as famously referred to by former\r\nAmerican President, George Bush Senior) is worth much at all. I’d even go further, stating that it can be\r\ndistinctly bad for the organisation.\r\nThe first fact to realise is that ‘envisioning’ fails to acknowledge the true human nature of organisations.\r\nThese places are not composed of lemmings., all with a simplistic and single-minded dedication towards\r\none goal. They are most obviously composed of groups of human beings, and with their rich variety of\r\npersonalities and experiences, no such community can be homogenous and share exactly the same sat of\r\npersonal values. These people are, in fact, merely loosely-bound cohorts pursuing different objectives\r\n(status, money, power, or individually defined agendas), in different manners. Thus a truly shared and\r\nmeaningful vision is very difficult, and often impossible, to generate.\r\nYet the ‘visionary’ manager attempts to do just this. The trouble is, the high-minded dictates of his fresh\r\nMBA do not mention becoming bogged down in a long, laboured excess of word-smithing, or how, in\r\norder to reach a consensus, the vision necessarily loses all individuality. The books do not mention the\r\npassionless and sterile written exhortation which is ultimately produced, of working towards\r\n‘unshakeable integrity’. As admirable in content as these may be, they are merely corporate mantras\r\nrather than words to be lived by. Few will believe in something imposed from above, instead merely\r\ncomplying at a superficial level.', NULL),
(6, 'reading', 'In Praise of Amateurs', 6, 'Despite the specialization of scientific research, amateurs still have an important role to play.\r\nDuring the scientific revolution of the 17th century, scientists were largely men of private means\r\nwho pursued their interest in natural philosophy for their own edification. Only in the past century\r\nor two has it become possible to make a living from investigating the workings of nature. Modern\r\nscience was, in other words, built on the work of amateurs. Today, science is an increasingly\r\nspecialized and compartmentalized subject, the domain of experts who know more and more about\r\nless and less. Perhaps surprisingly, however, amateurs – even those without private means – are\r\nstill important.\r\nA recent poll carried out at a meeting of the American Association for the Advancement of Science\r\nby astronomer Dr Richard Fienberg found that, in addition to his field of astronomy, amateurs are\r\nactively involved in such fields as acoustics, horticulture, ornithology, meteorology, hydrology and\r\npalaeontology. Far from being crackpots, amateur scientists are often in close touch with\r\nprofessionals, some of whom rely heavily on their co-operation.', NULL);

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
(1, 1, NULL, 'listening', 1, 'fill_blank', '• The main hall seats 200\r\nRoom and cost\r\n• The (1) ............................... room seats 100\r\n• Cost of main hall for Saturday evening: (2) ............................... £ + £250\r\ndeposit (3) ............................... payment is required)\r\n• Cost includes use of tables and chairs and also (4) ...............................\r\n• Additional charge for use of the kitchen: £25\r\nBefore the event\r\n• Will need a (5) ............................... licence', 'Charlton', NULL),
(2, 1, NULL, 'listening', 2, 'fill_blank', '• The main hall seats 200\r\nRoom and cost\r\n• The (1) ............................... room seats 100\r\n• Cost of main hall for Saturday evening: (2) ............................... £ + £250\r\ndeposit (3) ............................... payment is required)\r\n• Cost includes use of tables and chairs and also (4) ...............................\r\n• Additional charge for use of the kitchen: £25\r\nBefore the event\r\n• Will need a (5) ............................... licence', '£115', NULL),
(3, 1, NULL, 'listening', 3, 'fill_blank', '• The main hall seats 200\r\nRoom and cost\r\n• The (1) ............................... room seats 100\r\n• Cost of main hall for Saturday evening: (2) ............................... £ + £250\r\ndeposit (3) ............................... payment is required)\r\n• Cost includes use of tables and chairs and also (4) ...............................\r\n• Additional charge for use of the kitchen: £25\r\nBefore the event\r\n• Will need a (5) ............................... licence', 'cash', NULL),
(4, 1, NULL, 'listening', 4, 'fill_blank', '• The main hall seats 200\r\nRoom and cost\r\n• The (1) ............................... room seats 100\r\n• Cost of main hall for Saturday evening: (2) ............................... £ + £250\r\ndeposit (3) ............................... payment is required)\r\n• Cost includes use of tables and chairs and also (4) ...............................\r\n• Additional charge for use of the kitchen: £25\r\nBefore the event\r\n• Will need a (5) ............................... licence', 'parking', NULL),
(5, 1, NULL, 'listening', 5, 'fill_blank', '• The main hall seats 200\r\nRoom and cost\r\n• The (1) ............................... room seats 100\r\n• Cost of main hall for Saturday evening: (2) ............................... £ + £250\r\ndeposit (3) ............................... payment is required)\r\n• Cost includes use of tables and chairs and also (4) ...............................\r\n• Additional charge for use of the kitchen: £25\r\nBefore the event\r\n• Will need a (5) ............................... licence', 'music', NULL),
(6, 1, NULL, 'listening', 6, 'multiple_choice', 'The students in Akira Miyake’s study were all majoring in', NULL, NULL),
(7, 1, NULL, 'listening', 7, 'multiple_choice', 'The aim of Miyake’s study was to investigate', NULL, NULL),
(8, 1, NULL, 'listening', 8, 'multiple_select', 'Miyake’s team asked the students to write about', NULL, NULL),
(9, 1, NULL, 'listening', 9, 'matching', 'connect', '[{\"left\":\"L1\",\"right\":\"R1\"},{\"left\":\"L2\",\"right\":\"R2\"},{\"left\":\"L3\",\"right\":\"R3\"},{\"left\":\"L4\",\"right\":\"R4\"}]', 'không'),
(10, 1, NULL, 'listening', 10, 'multiple_choice', 'What surprised the researchers about the study?', NULL, NULL),
(11, 2, NULL, 'listening', 1, 'multiple_choice', 'What do the students agree should be included in their aims?', NULL, 'Because'),
(12, 2, NULL, 'listening', 2, 'multiple_select', 'Which TWO changes have been made so far during the refurbishment of the\r\ntheatre?', NULL, NULL),
(13, 2, NULL, 'listening', 3, 'multiple_select', 'Which TWO facilities does the theatre currently offer to the public?', NULL, NULL),
(14, 2, NULL, 'listening', 4, 'multiple_choice', 'What aspect of the flight does the man complain about?', NULL, NULL),
(15, 2, NULL, 'listening', 5, 'matching', 'Nối', '[{\"left\":\"L1\",\"right\":\"R1\"},{\"left\":\"L2\",\"right\":\"R2\"},{\"left\":\"L3\",\"right\":\"R3\"}]', NULL),
(16, 2, NULL, 'listening', 6, 'multiple_choice', 'What does the man think of the service of the staff?', NULL, NULL),
(17, 2, NULL, 'listening', 7, 'fill_blank', 'The man felt satisfied with ...................................... because it was quick.', 'security', NULL),
(18, 2, NULL, 'listening', 8, 'fill_blank', 'During the flight ...................................... facilities helped him distract from other poor', 'entertainment', NULL),
(19, 2, NULL, 'listening', 9, 'fill_blank', 'As a gift a 20% discount on the ...................................... fees will be offered.', 'hotel', NULL),
(20, 2, NULL, 'listening', 10, 'fill_blank', 'The flight company also offers the man a ...................................... worth £20.', 'phone card', NULL),
(21, 3, NULL, 'listening', 1, 'multiple_choice', 'The land where the Sculpture Park is located was previously', NULL, NULL),
(22, 3, NULL, 'listening', 2, 'multiple_choice', 'What is unusual about the Anglia Sculpture Park?', NULL, NULL),
(23, 3, NULL, 'listening', 3, 'multiple_choice', 'What is the theme of Joe Tremain’s ‘burnt’ sculptures?', NULL, NULL),
(24, 3, NULL, 'listening', 4, 'multiple_choice', 'The path by the Lower Lake', NULL, NULL),
(25, 3, NULL, 'listening', 5, 'fill_blank', 'Various features of (5) ..................... were shown in fireworks displays', 'nature', NULL),
(26, 3, NULL, 'listening', 6, 'fill_blank', 'To make human (6) ..................... possible', 'flight', 'flight'),
(27, 3, NULL, 'listening', 7, 'fill_blank', 'To show the formation of (7) .....................', 'stars', 'stars'),
(28, 3, NULL, 'listening', 8, 'fill_blank', 'Later they investigated (8) ..................... uses of fireworks', 'practical', 'practical'),
(29, 3, NULL, 'listening', 9, 'matching', 'Nối', '[{\"left\":\"L1\",\"right\":\"R1\"},{\"left\":\"L2\",\"right\":\"R2\"},{\"left\":\"L3\",\"right\":\"R3\"},{\"left\":\"L4\",\"right\":\"R4\"},{\"left\":\"L5\",\"right\":\"R5\"}]', NULL),
(30, 3, NULL, 'listening', 10, 'multiple_select', 'Today, visitors can buy snacks and sandwiches', NULL, NULL),
(31, 4, NULL, 'reading', 1, 'multiple_choice', 'TRUE if the statement agrees with the information\r\nFALSE if the statement contradicts the information\r\nNOT GIVEN If there is no information on this\r\n1. Wine is popular in Australia because it is healthy.', NULL, NULL),
(32, 4, NULL, 'reading', 2, 'multiple_choice', 'TRUE if the statement agrees with the information\r\nFALSE if the statement contradicts the information\r\nNOT GIVEN If there is no information on this\r\n2. Yeast is white-coloured.', NULL, NULL),
(33, 4, NULL, 'reading', 3, 'multiple_choice', 'TRUE if the statement agrees with the information\r\nFALSE if the statement contradicts the information\r\nNOT GIVEN If there is no information on this\r\n3. Wine is popular in the Near East.', NULL, NULL),
(34, 4, NULL, 'reading', 4, 'multiple_choice', 'TRUE if the statement agrees with the information\r\nFALSE if the statement contradicts the information\r\nNOT GIVEN If there is no information on this\r\n4. Blended wines are usually cheaper.', NULL, NULL),
(35, 4, NULL, 'reading', 5, 'multiple_select', 'Vintage wines are', NULL, NULL),
(36, 4, NULL, 'reading', 6, 'matching', 'CONNECT', '[{\"left\":\"L1\",\"right\":\"R1\"},{\"left\":\"L2\",\"right\":\"R2\"},{\"left\":\"L3\",\"right\":\"R3\"}]', NULL),
(37, 4, NULL, 'reading', 7, 'multiple_choice', 'The author thinks that wine terminology is', NULL, NULL),
(38, 4, NULL, 'reading', 8, 'fill_blank', 'Red wines use (8).................... in fermentation', 'colour', NULL),
(39, 4, NULL, 'reading', 9, 'fill_blank', 'grape species can be (7)................ or blended', 'untracked', NULL),
(40, 4, NULL, 'reading', 10, 'multiple_select', 'Questionsssss', NULL, NULL),
(41, 5, NULL, 'reading', 1, 'fill_blank', 'Broadly, what do staff need in order to most benefit a company?', 'IDK', NULL),
(42, 5, NULL, 'reading', 2, 'fill_blank', 'Which people advise envisioning?', 'Life', NULL),
(43, 5, NULL, 'reading', 3, 'fill_blank', 'What do they believe a lack of vision might cause?', 'IDK', NULL),
(44, 5, NULL, 'reading', 4, 'multiple_choice', 'Most people', NULL, NULL),
(45, 5, NULL, 'reading', 5, 'multiple_select', 'Most people', NULL, NULL),
(46, 5, NULL, 'reading', 6, 'multiple_choice', 'Personal visions', NULL, NULL),
(47, 5, NULL, 'reading', 7, 'matching', 'NOOIS', '[{\"left\":\"L1\",\"right\":\"R1\"},{\"left\":\"L2\",\"right\":\"R2\"},{\"left\":\"L3\",\"right\":\"R3\"}]', NULL),
(48, 5, NULL, 'reading', 8, 'multiple_choice', 'With regard to envisioning, the author feels', NULL, NULL),
(49, 5, NULL, 'reading', 9, 'multiple_select', 'With regard to envisioning, the author feels', NULL, 'D suspicious.D suspicious.D suspicious.D suspicious.D suspicious.D suspicious.D suspicious.D suspicious.D suspicious.D suspicious.D suspicious.'),
(50, 5, NULL, 'reading', 10, 'multiple_select', 'Give TWO examples of the following categories. Choose NO MORE THAN TWO WORDS from the passage for\r\neach example.', NULL, NULL),
(51, 6, NULL, 'reading', 1, 'fill_blank', 'Prior to the 19th century, professional (1)....................did not exist and scientific research was\r\nlargely carried out by amateurs. However, while (2)..............................today is mostly the domain\r\nof professionals, a recent US survey highlighted the fact that amateurs play an important role in at\r\nleast seven (3)......................and indeed many professionals are reliant on their\r\n(4)..........................In areas such as astronomy, amateurs can be invaluable when making specific\r\n(5)..........................on a global basis.', 'prove', NULL),
(52, 6, NULL, 'reading', 2, 'fill_blank', 'Prior to the 19th century, professional (1)....................did not exist and scientific research was\r\nlargely carried out by amateurs. However, while (2)..............................today is mostly the domain\r\nof professionals, a recent US survey highlighted the fact that amateurs play an important role in at\r\nleast seven (3)......................and indeed many professionals are reliant on their\r\n(4)..........................In areas such as astronomy, amateurs can be invaluable when making specific\r\n(5)..........................on a global basis.', 'building', NULL),
(53, 6, NULL, 'reading', 3, 'fill_blank', 'Prior to the 19th century, professional (1)....................did not exist and scientific research was\r\nlargely carried out by amateurs. However, while (2)..............................today is mostly the domain\r\nof professionals, a recent US survey highlighted the fact that amateurs play an important role in at\r\nleast seven (3)......................and indeed many professionals are reliant on their\r\n(4)..........................In areas such as astronomy, amateurs can be invaluable when making specific\r\n(5)..........................on a global basis.', 'required', NULL),
(54, 6, NULL, 'reading', 4, 'fill_blank', 'Prior to the 19th century, professional (1)....................did not exist and scientific research was\r\nlargely carried out by amateurs. However, while (2)..............................today is mostly the domain\r\nof professionals, a recent US survey highlighted the fact that amateurs play an important role in at\r\nleast seven (3)......................and indeed many professionals are reliant on their\r\n(4)..........................In areas such as astronomy, amateurs can be invaluable when making specific\r\n(5)..........................on a global basis.', 'appearance', 'appea  anceappea ancea ppear ra nceap aranceappearance  appe aranc appearanceap pear app earan c e ppear ceap pearan cea ppe a rance a ppearance'),
(55, 6, NULL, 'reading', 5, 'fill_blank', 'Prior to the 19th century, professional (1)....................did not exist and scientific research was\r\nlargely carried out by amateurs. However, while (2)..............................today is mostly the domain\r\nof professionals, a recent US survey highlighted the fact that amateurs play an important role in at\r\nleast seven (3)......................and indeed many professionals are reliant on their\r\n(4)..........................In areas such as astronomy, amateurs can be invaluable when making specific\r\n(5)..........................on a global basis.', 'appearance', 'ok'),
(56, 6, NULL, 'reading', 6, 'multiple_choice', 'When discussing the debate on literacy in education, the writer notes that', NULL, 'there are opposing arguments that are equally convincing.'),
(57, 6, NULL, 'reading', 7, 'multiple_choice', 'According to the writer, the main problem that schools face today is', NULL, NULL),
(58, 6, NULL, 'reading', 8, 'matching', 'noios', '[{\"left\":\"L1\",\"right\":\"R1\"},{\"left\":\"L2\",\"right\":\"R2\"},{\"left\":\"L3\",\"right\":\"R3\"},{\"left\":\"L4\",\"right\":\"R4\"}]', NULL),
(59, 6, NULL, 'reading', 9, 'multiple_select', 'At the end of the article, the writer is suggesting that', NULL, NULL),
(60, 6, NULL, 'reading', 10, 'fill_blank', '1222222', '222', NULL),
(61, NULL, 2, 'writing', NULL, 'writing_prompt', 'Talk about yourself', NULL, NULL),
(62, NULL, 3, 'speaking', NULL, 'speaking_prompt', 'Did you enjoy traveling by car when you were a kid?\r\nWhat types of cars do you like?\r\nDo you prefer to be a driver or a passenger?\r\nWhat do you usually do when there is a traffic jam?\r\nDo you think car colours are important?\r\nWill you buy an expensive car in the future?', NULL, NULL),
(63, NULL, 7, 'speaking', NULL, 'speaking_prompt', 'Do you wear a watch?\r\nHave you ever got a watch as a gift?\r\nWhy do some people wear expensive watches?\r\nDo you think it is important to wear a watch? Why', NULL, NULL),
(64, NULL, 8, 'speaking', NULL, 'speaking_prompt', 'What is the purpose of punishment?\r\nWhat are the rules people should obey at work?\r\nHow can parents and teachers help children understand and follow rules?\r\nAre children unhappy with the school rules?\r\nDo you think school rules are important?\r\nWhat kinds of rules do schools in Vietnam have?', NULL, NULL),
(65, NULL, 6, 'speaking', NULL, 'speaking_prompt', 'Which is better, electric bicycles or ordinary bicycles?\r\nDo you think electric bicycles will replace ordinary bicycles in the future?\r\nWhich is better, electric cars or petrol cars?\r\nHow did people manage to live without electricity in the ancient world?\r\nIs it difficult for the government to replace all the petrol cars with electric cars?\r\nDo people use more electricity now than before?', NULL, NULL),
(66, NULL, 1, 'writing', NULL, 'writing_prompt', 'The pie charts compare the percentage of users across different age groups on Twitter, Facebook, and YouTube. Summarise the information by selecting and reporting the main features, and make comparisons where relevant.', NULL, NULL),
(67, NULL, 3, 'writing', NULL, 'writing_prompt', 'Some people think that it is best to live in a horizontal city while others think of a vertical city. Discuss both views and give your opinion.', NULL, NULL),
(68, NULL, 5, 'writing', NULL, 'writing_prompt', 'The graph below gives information about the price of bananas in four countries between 1994 and 2004. Summarise the information by selecting and reporting the main features, and make comparisons where relevant.', NULL, NULL),
(69, NULL, 9, 'writing', NULL, 'writing_prompt', 'Some people think that language should be taught in small classes, while other people think the number of students in a language class does not matter. Discuss both views and give your opinion.', NULL, NULL);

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
(1, 6, 'A', 'physics', 0),
(2, 6, 'B', 'psychology or physics', 1),
(3, 6, 'C', 'science, technology, engineering or mathematics', 0),
(4, 7, 'A', 'what kind of women choose to study physics', 0),
(5, 7, 'B', 'a way of improving women’s performance in physics', 1),
(6, 7, 'C', 'whether fewer women than men study physics at college', 0),
(7, 7, 'D', 'the teachers marked them in an unfair way', 0),
(8, 8, 'A', 'the male students expected them to do badly', 1),
(9, 8, 'B', 'their test results were lower than the male students’', 1),
(10, 8, 'C', 'what they enjoyed about studying physics', 0),
(11, 8, 'D', 'something that was important to them personally', 0),
(12, 10, 'A', 'how few students managed to get A grades', 0),
(13, 10, 'B', 'the positive impact it had on physics results for women', 1),
(14, 10, 'C', 'the difference between male and female performance', 0),
(15, 11, 'A', 'factors affecting where organisms live', 0),
(16, 11, 'B', 'the need to preserve endangered species', 1),
(17, 11, 'C', 'techniques for classifying different organisms', 0),
(18, 11, 'D', 'the order in which information is given', 0),
(19, 12, 'A', 'Some rooms now have a different use.', 0),
(20, 12, 'B', 'A different type of seating has been installed.', 1),
(21, 12, 'C', 'An elevator has been installed.', 0),
(22, 12, 'D', 'The outside of the building has been repaired.', 1),
(23, 13, 'A', 'rooms for hire', 0),
(24, 13, 'B', 'backstage tours', 0),
(25, 13, 'C', 'a cafe', 1),
(26, 13, 'D', 'hire of costumes', 1),
(27, 14, 'A', 'punctuality', 0),
(28, 14, 'B', 'legroom', 0),
(29, 14, 'C', 'satisfied', 1),
(30, 14, 'D', 'temperature', 0),
(31, 16, 'A', 'satisfied', 0),
(32, 16, 'B', 'long wait', 0),
(33, 16, 'C', 'bad attitude', 1),
(34, 21, 'A', 'completely covered by forest.', 0),
(35, 21, 'B', 'the site of a private house.', 1),
(36, 21, 'C', 'occupied by a factory.', 0),
(37, 22, 'A', 'Artists have made sculptures especially for it.', 1),
(38, 22, 'B', 'Some of its sculptures were donated by the artists.', 0),
(39, 22, 'C', 'It only shows contemporary sculptures.', 0),
(40, 23, 'A', 'the contrast between nature and urban life', 0),
(41, 23, 'B', 'the effect of man on the environment', 0),
(42, 23, 'C', 'the violence of nature', 1),
(43, 23, 'D', 'The path by the Lower Lake', 0),
(44, 24, 'A', 'is rather wet in some places.', 0),
(45, 24, 'B', 'has recently been repaired.', 1),
(46, 24, 'C', 'is difficult to walk on.', 0),
(47, 24, 'D', 'It is being enlarged at present.', 0),
(48, 30, 'A', 'at the kiosk.', 1),
(49, 30, 'B', 'in the Terrace Room.', 1),
(50, 30, 'C', 'at the Lower Lake Cafe', 0),
(51, 31, 'A', 'TRUE', 0),
(52, 31, 'B', 'FALSE', 1),
(53, 31, 'C', 'NOT GIVEN', 0),
(54, 32, 'A', 'TRUE', 0),
(55, 32, 'B', 'FALSE', 1),
(56, 32, 'C', 'NOT GIVEN', 0),
(57, 33, 'A', 'TRUE', 0),
(58, 33, 'B', 'FALSE', 0),
(59, 33, 'C', 'NOT GIVEN', 1),
(60, 34, 'A', 'TRUE', 0),
(61, 34, 'B', 'FALSE', 1),
(62, 34, 'C', 'NOT GIVEN', 0),
(63, 35, 'A', 'mostly better.', 1),
(64, 35, 'B', 'often preferred.', 1),
(65, 35, 'C', 'often discussed.', 0),
(66, 35, 'D', 'more costly.', 0),
(67, 37, 'A', 'unnecessary.', 1),
(68, 37, 'B', 'serious.', 0),
(69, 37, 'C', 'good.', 0),
(70, 37, 'D', 'bad.', 0),
(71, 40, 'A', '1', 1),
(72, 40, 'B', '2', 1),
(73, 40, 'C', '3', 1),
(74, 40, 'D', '4', 0),
(75, 44, 'A', 'can define what makes them want to succeed.', 0),
(76, 44, 'B', 'will discuss their personal visions with others.', 0),
(77, 44, 'C', 'are interested in promotions.', 0),
(78, 44, 'D', 'express their deeper feelings truthfully.', 1),
(79, 45, 'A', '123', 0),
(80, 45, 'B', '123', 1),
(81, 45, 'C', '123', 1),
(82, 45, 'D', '123', 1),
(83, 46, 'A', 'take people forward in life.', 0),
(84, 46, 'B', 'result in the absorption of immediate details.', 1),
(85, 46, 'C', 'provide defence against unexpected events.', 0),
(86, 46, 'D', 'help calm people’s minds.', 0),
(87, 48, 'A', 'critical.', 0),
(88, 48, 'B', 'contemptuous.', 1),
(89, 48, 'C', 'impartial.', 0),
(90, 48, 'D', 'suspicious.', 0),
(91, 49, 'A', 'critical.', 0),
(92, 49, 'B', 'critical.', 1),
(93, 49, 'C', 'critical.', 1),
(94, 49, 'D', 'critical.', 0),
(95, 50, 'A', 'A one-way expedition to Mars is better.', 1),
(96, 50, 'B', 'The magnetosphere burns up objects.', 1),
(97, 50, 'C', 'Settlement of the moon would be more expensive.', 0),
(98, 56, 'A', 'children cannot read and write as well as they used to.', 0),
(99, 56, 'B', 'academic work has improved over the last 20 years.', 0),
(100, 56, 'C', 'there is evidence that literacy is related to external factors.', 1),
(101, 56, 'D', 'there are opposing arguments that are equally convincing.', 0),
(102, 57, 'A', 'how best to teach the skills of reading and writing.', 0),
(103, 57, 'B', 'how best to incorporate technology into classroom teaching.', 0),
(104, 57, 'C', 'finding the means to purchase technological equipment.', 1),
(105, 57, 'D', 'managing the widely differing levels of literacy amongst pupils.', 0),
(106, 59, 'A', 'literature and culture cannot be divorced.', 1),
(107, 59, 'B', 'the term ‘literacy’ has not been very useful.', 1),
(108, 59, 'C', '10 per cent of the population never read literature.', 1),
(109, 59, 'D', 'our exposure to cultural information is likely to increase.', 0);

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
(1, 'teacher', '$2y$10$.qEGlFSAaIPLAByU0/iB5uJ0bLcHgkN.csdYpNlFAKAfrwcidA3IG', 'Trọng Tín', 'teacher', '2026-12-22 09:55:39'),
(2, 'tk1', '$2y$10$Mm582W7QNeiok7NNW/Ho0uexm.US6yHfM5ZI2f6Hl6JguJ5.Uq4Yy', '1', 'student', '2026-12-22 09:55:51'),
(3, 'tk2', '$2y$10$am5aElg01v7Zch57pSlRb.F/4mJ9GOUBdTNQHVcAkXapuacHpjaAO', '2', 'student', '2026-12-22 09:55:56'),
(4, 'tk3', '$2y$10$jGjVEh0USV0V3w7ME.x4/.Wm6y8c8kw.zjDZchmWYmg92YVvfaf5a', '3', 'student', '2026-12-22 09:56:01'),
(5, 'admin', '$2y$10$HNTq2ZK/22dyzJ/qSfUNPOgSSfIpkMNloKVPrW9o9in7qDGqfikJO', 'admin', 'admin', '2026-12-22 09:56:11'),
(6, 'teacher1', '$2y$10$.Z/xs/uYPXPfpB6O8BXoweuUsH.g0HDyCri5Uxw4svJpBppfNpMGK', 'Việt', 'teacher', '2026-12-22 10:41:34');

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
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `grades`
--
ALTER TABLE `grades`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `materials`
--
ALTER TABLE `materials`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `question_options`
--
ALTER TABLE `question_options`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=110;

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
