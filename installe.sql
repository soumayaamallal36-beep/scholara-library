-- phpMyAdmin SQL Dump
-- Base de données : `scholara_db`
--

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8 */;

-- --------------------------------------------------------
-- Suppression des tables si elles existent (ordre respectant les FK)
DROP TABLE IF EXISTS `annotations`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `user_books`;
DROP TABLE IF EXISTS `imports`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `books`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `site_settings`;
DROP TABLE IF EXISTS `users`;

-- --------------------------------------------------------
-- Table `users`
--
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nom_complet` varchar(120) NOT NULL,
  `email` varchar(180) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `avatar` varchar(255) DEFAULT NULL,
  `bio` text,
  `filiere` varchar(120) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Contenu de la table `users`
--
INSERT INTO `users` (`id`, `nom_complet`, `email`, `password`, `role`, `avatar`, `bio`, `filiere`, `created_at`, `last_login`) VALUES
(2, 'Amine Karimi', 'amine@univ.ma', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', NULL, 'Étudiant en Master 2 Informatique — Université Mohamed V, Rabat', 'Master Informatique', '2026-05-04 21:52:46', NULL),
(3, 'siham', 'siham@gmail.com', '$2y$10$ea4TxO1N9S1t/77nvWTQlOdL.oEt1xHsbgOpmSmHoJQpDxpBwXuVu', 'user', NULL, NULL, NULL, '2026-05-04 22:33:27', '2026-05-04 22:43:10'),
(4, 'aa', 'aa@gmail.com', '$2y$10$C89jYDgSMvbtX/IwO8BF1ete/6cmN5N810/mkIBJwci3GbyF99kOC', 'user', NULL, NULL, NULL, '2026-05-06 12:51:08', '2026-05-07 01:01:45'),
(5, 'admin', 'admin@scholara.ma', '$2y$10$mnTASHdextUe1kvP7wsFL.YKiaH2V53L.0p/hnklfO4rKc5tj8vrG', 'admin', NULL, NULL, NULL, '2026-05-06 13:25:43', '2026-05-07 01:02:41');

-- --------------------------------------------------------
-- Table `categories`
--
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `icon` varchar(10) DEFAULT NULL,
  `color` varchar(20) DEFAULT '#eef2ff',
  `text_color` varchar(20) DEFAULT '#3730a3',
  `sort_order` int(11) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Contenu de la table `categories`
--
INSERT INTO `categories` (`id`, `name`, `icon`, `color`, `text_color`, `sort_order`) VALUES
(1, 'Romans arabes', '📖', '#fff7ed', '#9a3412', 1),
(2, 'Romans mondiaux', '🌍', '#fef3dc', '#92400e', 2),
(3, 'Livres islamiques', '🕌', '#e0f5ec', '#065f46', 3),
(4, 'Histoire', '🏛️', '#ecfeff', '#164e63', 4),
(5, 'Développement personnel', '🧠', '#f5f3ff', '#4c1d95', 5),
(6, 'Pensée et culture', '📜', '#fdecea', '#7f1d1d', 6),
(7, 'Poésie', '✍️', '#fff7ed', '#9a3412', 7),
(8, 'Philosophie', '🤔', '#fef3dc', '#92400e', 8),
(9, 'Informatique & IA', '💻', '#eef2ff', '#3730a3', 9),
(10, 'Mathématiques', '📐', '#fef3dc', '#92400e', 10),
(11, 'Physique & Chimie', '⚗️', '#fdecea', '#7f1d1d', 11),
(12, 'Sciences de la vie', '🧬', '#e0f5ec', '#065f46', 12),
(13, 'Médecine & Santé', '💊', '#fdf4ff', '#7e22ce', 13),
(14, 'Ingénierie & Technologie', '🛠️', '#f5f3ff', '#4c1d95', 14),
(15, 'Économie & Gestion', '📊', '#fef3dc', '#92400e', 15),
(16, 'Droit & Science politique', '⚖️', '#ecfeff', '#164e63', 16),
(17, 'dram', NULL, '#eef2ff', '#3730a3', 0);

-- --------------------------------------------------------
-- Table `books` (avec la colonne `google_drive_file_id`)
--
CREATE TABLE `books` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `genre` varchar(100) DEFAULT NULL,
  `description` text,
  `cover_color` varchar(20) DEFAULT '#1e1b4b',
  `cover_url` varchar(500) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `external_url` varchar(500) DEFAULT NULL,
  `google_books_id` varchar(50) DEFAULT NULL,
  `google_drive_file_id` varchar(100) DEFAULT NULL,
  `pages` int(11) DEFAULT '0',
  `rating` decimal(3,1) DEFAULT '0.0',
  `published_at` int(11) DEFAULT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `language` varchar(10) DEFAULT 'fr',
  `tags` text,
  `added_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `added_by` (`added_by`),
  KEY `idx_genre` (`genre`),
  KEY `idx_rating` (`rating`),
  KEY `idx_category` (`category_id`),
  FULLTEXT KEY `ft_search` (`title`,`author`,`description`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 AUTO_INCREMENT=7 ;

--
-- Contenu de la table `books`
--
INSERT INTO `books` (`id`, `title`, `author`, `category_id`, `genre`, `description`, `cover_color`, `cover_url`, `file_path`, `external_url`, `google_books_id`, `google_drive_file_id`, `pages`, `rating`, `published_at`, `isbn`, `language`, `tags`, `added_by`, `created_at`) VALUES
(1, 'Les Misérables', 'Victor Hugo', NULL, 'Histoire', 'hh', '#d4d2e4', NULL, '', '', NULL, NULL, 0, '0.0', NULL, NULL, 'fr', NULL, 5, '2026-05-06 14:12:11'),
(2, 'sss', 'kk', NULL, 'Informatique & IA', 'hhf', '#53517b', 'uploads/covers/69fb3048a340f.png', '', '', NULL, NULL, 0, '0.0', NULL, NULL, 'fr', NULL, 5, '2026-05-06 14:12:56'),
(3, 'sss', 'kk', NULL, 'Informatique & IA', 'ddd', '#1e1b4b', NULL, '', '', NULL, NULL, 0, '0.0', NULL, NULL, 'fr', NULL, 5, '2026-05-06 15:12:23'),
(4, 'siha', 'kk', NULL, 'Informatique & IA', 'ddd', '#1e1b4b', NULL, '', '', NULL, NULL, 0, '0.0', NULL, NULL, 'fr', NULL, 5, '2026-05-06 15:12:25'),
(5, 'sssssssssssss', 'kk', NULL, 'Informatique & IA', 'ddd', '#1e1b4b', NULL, '', '', NULL, NULL, 0, '0.0', NULL, NULL, 'fr', NULL, 5, '2026-05-06 15:12:27'),
(6, 'sih', '11', NULL, 'Livres islamiques', 'ggg', '#e87211', 'uploads/covers/1778105045_8.png', '', '', NULL, NULL, 0, '0.0', NULL, NULL, 'fr', NULL, 5, '2026-05-07 00:04:05');

-- --------------------------------------------------------
-- Table `user_books`
--
CREATE TABLE `user_books` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `book_id` int(10) unsigned NOT NULL,
  `status` enum('reading','done','wish') NOT NULL DEFAULT 'wish',
  `progress` tinyint(3) unsigned NOT NULL DEFAULT '0',
  `added_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_book` (`user_id`,`book_id`),
  KEY `book_id` (`book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------
-- Table `annotations`
--
CREATE TABLE `annotations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `book_id` int(10) unsigned NOT NULL,
  `text` text NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `color` varchar(20) DEFAULT '#eef2ff',
  `page_num` int(11) DEFAULT NULL,
  `chapter` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `book_id` (`book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------
-- Table `imports`
--
CREATE TABLE `imports` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `filename` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT '0',
  `file_type` varchar(20) DEFAULT NULL,
  `status` enum('pending','processed','error') DEFAULT 'processed',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------
-- Table `password_resets`
--
CREATE TABLE `password_resets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(180) NOT NULL,
  `token` varchar(100) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------
-- Table `reviews`
--
CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `comment` text,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `book_id` (`book_id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

--
-- Contenu de la table `reviews`
--
INSERT INTO `reviews` (`id`, `book_id`, `user_id`, `rating`, `comment`, `status`, `created_at`) VALUES
(1, 1, 4, 3, 'bon histoire', 'approved', '2026-05-06 16:56:32'),
(2, 4, 4, 5, 'boon', 'approved', '2026-05-06 16:59:42'),
(3, 2, 5, 5, 'booon', 'pending', '2026-05-06 17:03:25'),
(4, 1, 5, 5, 'bb', 'pending', '2026-05-06 17:09:23'),
(5, 4, 5, 5, 'sssssssssss', 'pending', '2026-05-06 18:27:32'),
(6, 4, 5, 5, 'sssssssssss', 'pending', '2026-05-06 18:27:34'),
(7, 1, 5, 5, 'bien', 'pending', '2026-05-06 22:51:23');

-- --------------------------------------------------------
-- Table `site_settings`
--
CREATE TABLE `site_settings` (
  `id` int(11) NOT NULL DEFAULT '1',
  `site_name` varchar(100) DEFAULT 'Scholara',
  `admin_email` varchar(100) DEFAULT 'admin@scholara.com',
  `maintenance_mode` tinyint(1) DEFAULT '0',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `site_description` text,
  `facebook_url` varchar(255) DEFAULT NULL,
  `instagram_url` varchar(255) DEFAULT NULL,
  `linkedin_url` varchar(255) DEFAULT NULL,
  `primary_color` varchar(10) DEFAULT '#4f46e5',
  `site_logo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;

--
-- Contenu de la table `site_settings`
--
INSERT INTO `site_settings` (`id`, `site_name`, `admin_email`, `maintenance_mode`, `updated_at`, `site_description`, `facebook_url`, `instagram_url`, `linkedin_url`, `primary_color`, `site_logo`) VALUES
(1, 'Scholara', 'admin@scholara.com', 0, '2026-05-06 23:37:20', '', '', '', '', '#000000', '');

-- --------------------------------------------------------
-- Ajout des clés étrangères (après création des tables)
--
ALTER TABLE `annotations`
  ADD CONSTRAINT `annotations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `annotations_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;

ALTER TABLE `books`
  ADD CONSTRAINT `books_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `books_ibfk_2` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `imports`
  ADD CONSTRAINT `imports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `user_books`
  ADD CONSTRAINT `user_books_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_books_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;
  
ALTER TABLE books
ADD COLUMN price DECIMAL(10,2) NULL;

ALTER TABLE categories
ADD COLUMN description TEXT NULL;
--
-- Réinitialisation de l'auto-incrément de `books`
--
ALTER TABLE `books` AUTO_INCREMENT = 7;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
-- Supprimer d'abord les avis (reviews) liés à ces livres
