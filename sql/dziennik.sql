-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 24, 2026 at 08:43 PM
-- Wersja serwera: 10.4.32-MariaDB
-- Wersja PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dziennik`
--

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `grades`
--

CREATE TABLE `grades` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `grade` decimal(3,1) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grades`
--

INSERT INTO `grades` (`id`, `student_id`, `teacher_id`, `subject_id`, `grade`, `comment`, `created_at`, `updated_at`) VALUES
(1, 4, 1, 7, 2.0, '', '2026-02-24 18:18:58', '2026-02-24 18:18:58'),
(3, 4, 2, 7, 2.0, '', '2026-02-24 19:04:17', '2026-02-24 19:04:17');

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `grade_history`
--

CREATE TABLE `grade_history` (
  `id` int(11) NOT NULL,
  `grade_id` int(11) DEFAULT NULL,
  `student_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `old_grade` decimal(3,1) DEFAULT NULL,
  `new_grade` decimal(3,1) DEFAULT NULL,
  `old_comment` text DEFAULT NULL,
  `new_comment` text DEFAULT NULL,
  `action` enum('add','modify','delete') NOT NULL,
  `changed_by` int(11) NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grade_history`
--

INSERT INTO `grade_history` (`id`, `grade_id`, `student_id`, `teacher_id`, `subject_id`, `old_grade`, `new_grade`, `old_comment`, `new_comment`, `action`, `changed_by`, `changed_at`) VALUES
(1, 1, 4, 1, 7, NULL, 2.0, NULL, '', 'add', 1, '2026-02-24 18:18:58'),
(2, 2, 4, 1, 3, NULL, 5.0, NULL, '', 'add', 1, '2026-02-24 18:26:22'),
(3, 2, 4, 1, 3, 5.0, NULL, '', NULL, 'delete', 1, '2026-02-24 18:26:28'),
(4, 3, 4, 2, 7, NULL, 2.0, NULL, '', 'add', 2, '2026-02-24 19:04:17');

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `name`, `created_at`) VALUES
(1, 'Matematyka', '2026-02-24 17:47:55'),
(2, 'Język Polski', '2026-02-24 17:47:55'),
(3, 'Język Angielski', '2026-02-24 17:47:55'),
(4, 'Historia', '2026-02-24 17:47:55'),
(5, 'Geografia', '2026-02-24 17:47:55'),
(6, 'Biologia', '2026-02-24 17:47:55'),
(7, 'Chemia', '2026-02-24 17:47:55'),
(8, 'Fizyka', '2026-02-24 17:47:55'),
(9, 'Wychowanie Fizyczne', '2026-02-24 17:47:55'),
(10, 'Informatyka', '2026-02-24 17:47:55');

-- --------------------------------------------------------

--
-- Struktura tabeli dla tabeli `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','teacher','admin') NOT NULL DEFAULT 'student',
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `first_name`, `last_name`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@dziennik.local', '$2y$10$ec717nknmBadX4E7VUgI1eUwYNL7W8NwQKVadMq5q9oCNkHDIhdAu', 'admin', 'System', 'Administrator', '2026-02-24 17:47:55', '2026-02-24 17:47:55'),
(2, 'teacher1', 'teacher1@dziennik.local', '$2y$10$DRILlNf5Q5SADtqFFejdkOm5TZN355CGZbOF3gAkeVl0xuvChtnPu', 'teacher', 'Jan', 'Kowalski', '2026-02-24 17:47:55', '2026-02-24 17:47:55'),
(3, 'student1', 'student1@dziennik.local', '$2y$10$2AVH4PAvsYwfloVkuZT34efh4Un2SaJ8YPNbDR0.nCgoo.pATE1Lq', 'student', 'Anna', 'Nowak', '2026-02-24 17:47:55', '2026-02-24 17:47:55'),
(4, 'kknas', 'kknas@gmail.com', '$2y$10$1w9YmpnzT9fj1rn/0zGoIOQAaaAC1lKY.NubsI03UW6MeScwnkU02', 'student', 'Kamil', 'Knaś', '2026-02-24 18:02:14', '2026-02-24 18:02:14');

--
-- Indeksy dla zrzutów tabel
--

--
-- Indeksy dla tabeli `grades`
--
ALTER TABLE `grades`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indeksy dla tabeli `grade_history`
--
ALTER TABLE `grade_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indeksy dla tabeli `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeksy dla tabeli `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `grades`
--
ALTER TABLE `grades`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `grade_history`
--
ALTER TABLE `grade_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `grades`
--
ALTER TABLE `grades`
  ADD CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grades_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grades_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `grade_history`
--
ALTER TABLE `grade_history`
  ADD CONSTRAINT `grade_history_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grade_history_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grade_history_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `grade_history_ibfk_4` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
