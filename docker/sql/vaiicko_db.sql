-- Adminer 6.2.0 MariaDB 13.0.2-MariaDB-ubu2604 dump

SET NAMES utf8;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

SET NAMES utf8mb4;

DROP TABLE IF EXISTS `games`;
CREATE TABLE `games` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `developer` varchar(255) DEFAULT NULL,
  `publisher` varchar(255) DEFAULT NULL,
  `added_at` date NOT NULL DEFAULT current_timestamp(),
  `cover_image` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `games` (`id`, `title`, `description`, `release_date`, `developer`, `publisher`, `added_at`, `cover_image`) VALUES
(1,	'Cyberpunk 2077',	'An open-world action RPG set in the futuristic Night City.',	'2020-12-10',	'CD Projekt Red',	'CD Projekt',	'2026-10-05',	'cyberpunk.jpg'),
(2,	'Silent Hill: Townfall',	'A psychological horror game set in the Silent Hill universe.',	'2026-09-22',	'Screen Burn',	'Konami',	'2026-11-07',	'silent-hill-townfall.jpg'),
(3,	'Hades II',	'A roguelike action game in which Melinoe battles the forces of the Underworld.',	'2025-09-25',	'Supergiant Games',	'Supergiant Games',	'2026-11-06',	'hades-2.jpg'),
(4,	'Far Cry 3',	'An open-world first-person shooter set on a tropical island controlled by pirates.',	'2012-11-29',	'Ubisoft Montreal',	'Ubisoft',	'2026-10-02',	'far-cry-3.jpg'),
(5,	'The Witcher 3: Wild Hunt',	'An open-world RPG following Geralt of Rivia on a quest to find Ciri.',	'2015-05-19',	'CD Projekt Red',	'CD Projekt',	'2026-10-18',	'witcher-3.jpg'),
(6,	'Metro Exodus',	'A story-driven first-person shooter set in a post-apocalyptic Russia.',	'2019-02-15',	'4A Games',	'Deep Silver',	'2026-10-11',	'metro-exodus.jpg'),
(7,	'Kingdom Come: Deliverance II',	'An open-world medieval RPG following Henry of Skalitz in 15th-century Bohemia.',	'2025-02-04',	'Warhorse Studios',	'Deep Silver',	'2026-11-01',	'kcd2.jpg'),
(8,	'Red Dead Redemption 2',	'An epic tale of life in America at the dawn of the modern age.',	'2018-10-26',	'Rockstar Games',	'Rockstar Games',	'2026-10-28',	'rdr2.jpg'),
(9,	'God of War Ragnarök',	'An action-adventure game following Kratos and Atreus through the Nine Realms.',	'2022-11-09',	'Santa Monica Studio',	'Sony Interactive Entertainment',	'2026-11-03',	'gow-ragnarok.jpg');

DROP TABLE IF EXISTS `game_genres`;
CREATE TABLE `game_genres` (
  `game_id` int(11) NOT NULL,
  `genre_id` int(11) NOT NULL,
  `added_at` date NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`game_id`,`genre_id`),
  KEY `genre_id` (`genre_id`),
  FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`genre_id`) REFERENCES `genres` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `game_genres` (`game_id`, `genre_id`, `added_at`) VALUES
(1,	1,	'2026-11-14'),
(1,	3,	'2026-11-14'),
(1,	10,	'2026-11-14'),
(2,	8,	'2026-11-14'),
(2,	11,	'2026-11-14'),
(3,	1,	'2026-11-14'),
(3,	3,	'2026-11-14'),
(3,	9,	'2026-11-14'),
(4,	1,	'2026-11-14'),
(4,	2,	'2026-11-14'),
(4,	10,	'2026-11-14'),
(5,	1,	'2026-11-14'),
(5,	2,	'2026-11-14'),
(5,	3,	'2026-11-14'),
(6,	1,	'2026-11-14'),
(6,	8,	'2026-11-14'),
(6,	10,	'2026-11-14'),
(7,	1,	'2026-11-14'),
(7,	3,	'2026-11-14'),
(8,	1,	'2026-11-14'),
(8,	2,	'2026-11-14'),
(9,	1,	'2026-11-14'),
(9,	2,	'2026-11-14');

DROP TABLE IF EXISTS `genres`;
CREATE TABLE `genres` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `added_at` date NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `genres` (`id`, `name`, `description`, `added_at`) VALUES
(1,	'Action',	'Games that emphasize physical challenges, including hand-eye coordination and reaction-time.',	'2026-11-14'),
(2,	'Adventure',	'Games that focus on story-driven experiences, exploration, and puzzle-solving.',	'2026-11-14'),
(3,	'RPG',	'Games where players assume the roles of characters in a fictional setting.',	'2026-11-14'),
(4,	'Simulation',	'Games that simulate real-world activities or systems.',	'2026-11-14'),
(5,	'Strategy',	'Games that emphasize skillful thinking and planning to achieve victory.',	'2026-11-14'),
(6,	'Sports',	'Games that simulate the practice of sports.',	'2026-11-14'),
(7,	'Racing',	'Games that involve competing in races with vehicles or characters.',	'2026-11-14'),
(8,	'Survival',	'Games that focus on close combat between a limited number of characters.',	'2026-11-14'),
(9,	'Roguelike',	'Games that feature random generation of levels or environments, and often include permadeath.',	'2026-11-14'),
(10,	'FPS',	'Games that involve shooting enemies or targets, often from a first-person or third-person perspective.',	'2026-11-14'),
(11,	'Horror',	'Games that aim to create a frightening or unsettling experience for the player.',	'2026-11-14');

DROP TABLE IF EXISTS `game_platforms`;
CREATE TABLE `game_platforms` (
   `game_id` int(11) NOT NULL,
   `platform_id` int(11) NOT NULL,
   `added_at` date NOT NULL DEFAULT current_timestamp(),
   PRIMARY KEY (`game_id`,`platform_id`),
   KEY `platform_id` (`platform_id`),
   FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
   FOREIGN KEY (`platform_id`) REFERENCES `platforms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `game_platforms` (`game_id`, `platform_id`) VALUES
(1, 1), (1, 2), (1, 3),
(2, 1), (2, 2),
(3, 1), (3, 4),
(4, 1), (4, 2), (4, 3),
(5, 1), (5, 2), (5, 3),
(6, 1), (6, 2), (6, 3),
(7, 1), (7, 2), (7, 3),
(8, 1), (8, 2), (8, 3),
(9, 1), (9, 2);

DROP TABLE IF EXISTS `platforms`;
CREATE TABLE `platforms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `platforms` (`id`, `name`) VALUES
(1,	'PC'),
(2,	'PlayStation'),
(3,	'Xbox'),
(4,	'Nintendo Switch');

DROP TABLE IF EXISTS `user_games`;
CREATE TABLE `user_games` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `status` enum('wishlist','backlog','playing','completed','abandoned') NOT NULL,
  `hours_played` int(11) DEFAULT NULL,
  `added_at` date NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_game_unique` (`user_id`, `game_id`),
  KEY `game_id` (`game_id`),
  CHECK (`hours_played` >= 0),
  FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `user_games` (`user_id`, `game_id`, `status`, `hours_played`) VALUES
  (3, 5, 'completed', 120),
  (3, 3, 'playing', 25),
  (3, 7, 'backlog', NULL),
  (3, 4, 'abandoned', 6),
  (3, 2, 'wishlist', NULL),
  (3, 1, 'wishlist', NULL),
  (2, 8, 'completed', 80),
  (2, 6, 'playing', 12),
  (2, 9, 'wishlist', NULL);

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','curator','user') NOT NULL DEFAULT 'user',
  `created_at` date NOT NULL DEFAULT current_timestamp(),
  `avatar` varchar(255) DEFAULT NULL,
  `favorite_game_id` int(11) DEFAULT NULL,
  `favorite_genre_id` int(11) DEFAULT NULL,
  `favorite_platform_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `favorite_game_id` (`favorite_game_id`),
  KEY `favorite_genre_id` (`favorite_genre_id`),
  KEY `favorite_platform_id` (`favorite_platform_id`),
  FOREIGN KEY (`favorite_game_id`) REFERENCES `games` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`favorite_genre_id`) REFERENCES `genres` (`id`) ON DELETE SET NULL,
  FOREIGN KEY (`favorite_platform_id`) REFERENCES `platforms` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1,	'admin',	'admin@example.com',	'$2y$12$S7JLKdXGQ8WuQDHx8OrQjO5qbCljoWK23rvXrATAMZcF2/BVwPIp6',	'admin',	'2026-12-04'),
(2,	'curator',	'curator@example.com',	'$2y$12$M59T0D0r7Nml7CQrCM92HO1YWTBPNOjJaTYAftTlenesWm1ejEG36',	'curator',	'2026-12-04'),
(3,	'user',	'user@example.com',	'$2y$12$leJvkc9DH11NTPlFJ/GeROQF81dkOcTdr8o.pHDPEiGs3dzcz9RG2',	'user',	'2026-12-04');

UPDATE `users` SET `favorite_game_id` = 5, `favorite_genre_id` = 3, `favorite_platform_id` = 1 WHERE `id` = 3;
UPDATE `users` SET `favorite_game_id` = 8, `favorite_genre_id` = 2, `favorite_platform_id` = 2 WHERE `id` = 2;

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews`
(
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `game_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint NOT NULL,
  `content` text DEFAULT NULL,
  `created_at` date NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `game_user_unique` (`game_id`, `user_id`),
  CHECK (`rating` BETWEEN 1 AND 10),
  KEY `user_id` (`user_id`),
  FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `reviews` (`id`, `game_id`, `user_id`, `rating`, `content`, `created_at`) VALUES
(1,  5, 3, 10, 'One of the best RPGs ever made. The side quests are as good as the main story and the world feels truly alive.', '2026-11-20'),
(2,  5, 2,  9, 'Beautiful world, memorable characters and great writing. Combat could be a bit deeper, but that is a small complaint.', '2026-11-21'),
(3,  8, 3,  9, 'Slow at the start, but the story and the level of detail are incredible. Arthur is a fantastic protagonist.', '2026-11-22'),
(4,  8, 1, 10, NULL, '2026-11-23'),
(5,  1, 3,  8, 'Night City looks amazing and the main story is strong. After the updates the game finally runs well.', '2026-11-24'),
(6,  1, 2,  7, 'Great atmosphere and characters, but some systems still feel unfinished.', '2026-11-25'),
(7,  3, 1,  9, 'Fast, stylish combat and a soundtrack that never gets old. Every run feels a little different.', '2026-11-26'),
(8,  3, 3,  9, 'Even better than the first game. Easy to start, hard to put down.', '2026-11-27'),
(9,  7, 2,  9, 'A huge and believable medieval world. Not always easy to play, but very rewarding.', '2026-12-01'),
(10, 6, 3,  8, 'Tense, atmospheric and with a much more open structure than the earlier Metro games.', '2026-12-02'),
(11, 9, 1,  9, 'Spectacular action and a very personal story about Kratos and Atreus.', '2026-12-03'),
(12, 4, 2,  7, 'Vaas alone makes it worth playing. The island is fun to explore, even if the formula feels familiar today.', '2026-12-05'),
(13, 2, 3,  6, 'Creepy atmosphere and good sound design, but the puzzles get repetitive.', '2026-12-10');

DROP TABLE IF EXISTS `game_images`;
CREATE TABLE `game_images`
(
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `game_id` int(11) NOT NULL,
    `user_id` int(11) NOT NULL,
    `file_name` varchar(255) NOT NULL,
    `description` varchar(255) DEFAULT NULL,
    `uploaded_at` date NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `game_id` (`game_id`),
    KEY `user_id` (`user_id`),
    FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2026-12-04 10:25:31 UTC
