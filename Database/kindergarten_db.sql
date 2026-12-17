-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Gép: 127.0.0.1:3306
-- Létrehozás ideje: 2026. Dec 16. 10:07
-- Kiszolgáló verziója: 8.4.7
-- PHP verzió: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Adatbázis: `kindergarten_db`
--
CREATE DATABASE IF NOT EXISTS `kindergarten_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `kindergarten_db`;

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `children`
--

DROP TABLE IF EXISTS `children`;
CREATE TABLE IF NOT EXISTS `children` (
  `id` int NOT NULL AUTO_INCREMENT,
  `group_id` int NOT NULL,
  `first_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `birth_date` date NOT NULL,
  `parent_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `group_id` (`group_id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- A tábla adatainak kiíratása `children`
--

INSERT INTO `children` (`id`, `group_id`, `first_name`, `last_name`, `birth_date`, `parent_name`, `parent_phone`, `is_active`) VALUES
(1, 1, 'Bence', 'Horváth', '2020-04-12', 'Horváth Imre', '+36301234567', 1),
(2, 1, 'Lili', 'Varga', '2020-08-25', 'Varga-Kiss Anna', '+36309876543', 1),
(3, 2, 'Máté', 'Tóth', '2019-11-03', 'Nagy Emese', '+36205554433', 1),
(4, 3, 'Zoltán', 'Kiss', '2021-12-16', 'Kissné Pál Anita', '+36201112244', 1),
(17, 3, 'Próba', 'Próba', '2022-02-04', 'Próba', '+36205555555', 0),
(18, 3, 'Norbert', 'Kovács', '2021-01-14', 'Kovács Béla', '+36205555556', 1);

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `groups`
--

DROP TABLE IF EXISTS `groups`;
CREATE TABLE IF NOT EXISTS `groups` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `school_year` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '2025/2026',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- A tábla adatainak kiíratása `groups`
--

INSERT INTO `groups` (`id`, `name`, `room_number`, `school_year`) VALUES
(1, 'Süni csoport', '101-es terem', '2025/2026'),
(2, 'Pillangó csoport', '102-es terem', '2025/2026'),
(3, 'Maci csoport', '103-as terem', '2025/2026');

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `programs`
--

DROP TABLE IF EXISTS `programs`;
CREATE TABLE IF NOT EXISTS `programs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `location_type` enum('INTERNAL','EXTERNAL') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INTERNAL',
  `status` enum('SUBMITTED','APPROVED','REJECTED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SUBMITTED',
  `created_by` int NOT NULL,
  `reviewed_by` int DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_programs_event_date` (`event_date`),
  KEY `idx_programs_status` (`status`),
  KEY `fk_programs_created_by` (`created_by`),
  KEY `fk_programs_reviewed_by` (`reviewed_by`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- A tábla adatainak kiíratása `programs`
--

INSERT INTO `programs` (`id`, `title`, `event_date`, `start_time`, `location_type`, `status`, `created_by`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(1, 'Bábszínház', '2027-01-05', NULL, 'INTERNAL', 'APPROVED', 3, 3, '2026-12-16 08:28:12', '2026-12-16 09:23:51'),
(2, 'Téli madáretető feltöltése', '2027-01-25', '10:30:00', 'INTERNAL', 'SUBMITTED', 3, NULL, NULL, '2026-12-16 09:26:09'),
(3, 'Tavaszváró kerti ültetés', '2027-03-01', '09:00:00', 'INTERNAL', 'SUBMITTED', 2, NULL, NULL, '2026-12-16 09:51:00'),
(4, 'Kirándulás a városi vadasparkba', '2027-04-26', '09:00:00', 'EXTERNAL', 'APPROVED', 2, 3, '2026-12-16 08:58:14', '2026-12-16 09:56:39'),
(6, 'Kirándulás a városi vadasparkba', '2027-04-12', '09:00:00', 'EXTERNAL', 'REJECTED', 2, 3, '2026-12-16 08:58:10', '2026-12-16 09:57:40');

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `program_groups`
--

DROP TABLE IF EXISTS `program_groups`;
CREATE TABLE IF NOT EXISTS `program_groups` (
  `program_id` int NOT NULL,
  `group_id` int NOT NULL,
  PRIMARY KEY (`program_id`,`group_id`),
  KEY `fk_program_groups_group` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- A tábla adatainak kiíratása `program_groups`
--

INSERT INTO `program_groups` (`program_id`, `group_id`) VALUES
(1, 1),
(3, 1),
(4, 1),
(6, 1),
(1, 2),
(3, 2),
(4, 2),
(6, 2),
(1, 3),
(2, 3),
(3, 3),
(4, 3),
(6, 3);

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `recommended_programs`
--

DROP TABLE IF EXISTS `recommended_programs`;
CREATE TABLE IF NOT EXISTS `recommended_programs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `season` enum('SPRING','SUMMER','AUTUMN','WINTER') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `location_type` enum('INTERNAL','EXTERNAL') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INTERNAL',
  `recommended_group_id` int DEFAULT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_recommended_season` (`season`),
  KEY `fk_recommended_group` (`recommended_group_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- A tábla adatainak kiíratása `recommended_programs`
--

INSERT INTO `recommended_programs` (`id`, `season`, `title`, `location_type`, `recommended_group_id`, `description`) VALUES
(1, 'SPRING', 'Tavaszváró kerti ültetés', 'INTERNAL', 1, 'Magvetés, palántázás és kerti eszközök megismerése.'),
(2, 'SPRING', 'Madármegfigyelő séta a parkban', 'EXTERNAL', 2, 'Tavasszal érkező madarak hangjának és mozgásának megfigyelése.'),
(3, 'SUMMER', 'Vizes játékok és pancsoló délelőtt', 'INTERNAL', 3, 'Hűsítő mozgásos és érzékelésfejlesztő szabadtéri játékok.'),
(4, 'SUMMER', 'Kirándulás a városi vadasparkba', 'EXTERNAL', NULL, 'Egész csoportos vagy összevont nyári kirándulás.'),
(5, 'AUTUMN', 'Őszi falevél- és termésgyűjtés', 'EXTERNAL', 1, 'Geszténye, makk és színes levelek gyűjtése, válogatása.'),
(6, 'AUTUMN', 'Őszi terménybábok készítése', 'INTERNAL', 2, 'Kézműves foglalkozás őszi termésekből.'),
(7, 'WINTER', 'Téli madáretető feltöltése', 'EXTERNAL', 3, 'Madáreleség kihelyezése és téli időjárás megfigyelése.'),
(8, 'WINTER', 'Mese- és bábjáték délután', 'INTERNAL', NULL, 'Meleg, meghitt belső foglalkozás téli mesékkel.');

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ;

--
-- A tábla adatainak kiíratása `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `created_at`, `is_active`) VALUES
(1, 'Kovács Ilona', 'ovono1@ovoda.hu', '$2y$10$VitjfZDoqm5SnfpfzIeM.u0dOUCvpAtcPZ1AW.fA7qFNVAR5XHE8y', 'TEACHER', '2026-09-16 14:11:13', 1),
(2, 'Nagy Mária', 'ovono2@ovoda.hu', '$2y$10$VitjfZDoqm5SnfpfzIeM.u0dOUCvpAtcPZ1AW.fA7qFNVAR5XHE8y', 'HEAD_TEACHER', '2026-09-16 14:11:13', 1),
(3, 'Dr. Szabó Katalin', 'igazgato@ovoda.hu', '$2y$10$VitjfZDoqm5SnfpfzIeM.u0dOUCvpAtcPZ1AW.fA7qFNVAR5XHE8y', 'DIRECTOR', '2026-09-16 14:11:13', 1),
(4, 'Kelemen Anita', 'ovono_teszt@ovoda.hu', '$2y$10$GWHvUTibuofIuS.xtDeAUeZLkj6V7J6v7Y358kRHU4n6T263o2ul2', 'TEACHER', '2026-12-08 09:56:29', 1);

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `user_groups`
--

DROP TABLE IF EXISTS `user_groups`;
CREATE TABLE IF NOT EXISTS `user_groups` (
  `user_id` int NOT NULL,
  `group_id` int NOT NULL,
  PRIMARY KEY (`user_id`,`group_id`),
  KEY `group_id` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- A tábla adatainak kiíratása `user_groups`
--

INSERT INTO `user_groups` (`user_id`, `group_id`) VALUES
(1, 1),
(2, 2),
(4, 2),
(4, 3);

--
-- Megkötések a kiírt táblákhoz
--

--
-- Megkötések a táblához `children`
--
ALTER TABLE `children`
  ADD CONSTRAINT `children_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE RESTRICT;

--
-- Megkötések a táblához `programs`
--
ALTER TABLE `programs`
  ADD CONSTRAINT `fk_programs_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_programs_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Megkötések a táblához `program_groups`
--
ALTER TABLE `program_groups`
  ADD CONSTRAINT `fk_program_groups_group` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_program_groups_program` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE;

--
-- Megkötések a táblához `recommended_programs`
--
ALTER TABLE `recommended_programs`
  ADD CONSTRAINT `fk_recommended_group` FOREIGN KEY (`recommended_group_id`) REFERENCES `groups` (`id`) ON DELETE SET NULL;

--
-- Megkötések a táblához `user_groups`
--
ALTER TABLE `user_groups`
  ADD CONSTRAINT `user_groups_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_groups_ibfk_2` FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
