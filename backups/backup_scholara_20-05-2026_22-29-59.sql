-- Scholara Database Backup
-- Date: 2026-05-20 22:29:59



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
  KEY `book_id` (`book_id`),
  CONSTRAINT `annotations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `annotations_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;



CREATE TABLE `auteurs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) NOT NULL,
  `nationalite` varchar(100) DEFAULT NULL,
  `specialite` varchar(100) DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `date_deces` date DEFAULT NULL,
  `biographie` text,
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4;

INSERT INTO auteurs VALUES('1','gibran khalil','marocain','philosophe','1999-05-21','2025-02-05','ecrivain','1779298796_6a0df1ec931d9.png','2026-05-20 19:39:56');
INSERT INTO auteurs VALUES('2','laila slimani','marocain','poési','1952-05-07','0000-00-00','ecrivin maroc','1779298923_6a0df26bcd72c.png','2026-05-20 19:42:03');


CREATE TABLE `books` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `id_auteur` int(11) DEFAULT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `genre` varchar(100) DEFAULT NULL,
  `description` text,
  `cover_color` varchar(20) DEFAULT '#1e1b4b',
  `cover_url` varchar(500) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `external_url` varchar(500) DEFAULT NULL,
  `google_books_id` varchar(50) DEFAULT NULL,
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
  KEY `fk_books_auteurs` (`id_auteur`),
  FULLTEXT KEY `ft_search` (`title`,`description`),
  CONSTRAINT `books_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `books_ibfk_2` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_books_auteurs` FOREIGN KEY (`id_auteur`) REFERENCES `auteurs` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8;

INSERT INTO books VALUES('1','Les Misérables','1',NULL,'Histoire','hh','#d4d2e4',NULL,'','',NULL,'0','0.0',NULL,NULL,'fr',NULL,'5','2026-05-06 14:12:11');
INSERT INTO books VALUES('2','sss',NULL,NULL,'Informatique & IA','hhf','#53517b','uploads/covers/69fb3048a340f.png','','',NULL,'0','0.0',NULL,NULL,'fr',NULL,'5','2026-05-06 14:12:56');
INSERT INTO books VALUES('3','sss',NULL,NULL,'Informatique & IA','ddd','#1e1b4b',NULL,'','',NULL,'0','0.0',NULL,NULL,'fr',NULL,'5','2026-05-06 15:12:23');
INSERT INTO books VALUES('4','siha',NULL,NULL,'Informatique & IA','ddd','#1e1b4b',NULL,'','',NULL,'0','0.0',NULL,NULL,'fr',NULL,'5','2026-05-06 15:12:25');
INSERT INTO books VALUES('5','sssssssssssss',NULL,NULL,'Informatique & IA','ddd','#1e1b4b',NULL,'','',NULL,'0','0.0',NULL,NULL,'fr',NULL,'5','2026-05-06 15:12:27');
INSERT INTO books VALUES('6','sih','2',NULL,'Livres islamiques','ggg','#e87211','uploads/covers/1778105045_8.png','','',NULL,'0','0.0',NULL,NULL,'fr',NULL,'5','2026-05-07 00:04:05');


CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `icon` varchar(10) DEFAULT NULL,
  `color` varchar(20) DEFAULT '#eef2ff',
  `text_color` varchar(20) DEFAULT '#3730a3',
  `sort_order` int(11) DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8;

INSERT INTO categories VALUES('1','Romans arabes','?','#fff7ed','#9a3412','1');
INSERT INTO categories VALUES('2','Romans mondiaux','?','#fef3dc','#92400e','2');
INSERT INTO categories VALUES('3','Livres islamiques','?','#e0f5ec','#065f46','3');
INSERT INTO categories VALUES('4','Histoire','?️','#ecfeff','#164e63','4');
INSERT INTO categories VALUES('5','Développement personnel','?','#f5f3ff','#4c1d95','5');
INSERT INTO categories VALUES('6','Pensée et culture','?','#fdecea','#7f1d1d','6');
INSERT INTO categories VALUES('7','Poésie','✍️','#fff7ed','#9a3412','7');
INSERT INTO categories VALUES('8','Philosophie','?','#fef3dc','#92400e','8');
INSERT INTO categories VALUES('9','Informatique & IA','?','#eef2ff','#3730a3','9');
INSERT INTO categories VALUES('10','Mathématiques','?','#fef3dc','#92400e','10');
INSERT INTO categories VALUES('11','Physique & Chimie','⚗️','#fdecea','#7f1d1d','11');
INSERT INTO categories VALUES('12','Sciences de la vie','?','#e0f5ec','#065f46','12');
INSERT INTO categories VALUES('13','Médecine & Santé','?','#fdf4ff','#7e22ce','13');
INSERT INTO categories VALUES('14','Ingénierie & Technologie','?️','#f5f3ff','#4c1d95','14');
INSERT INTO categories VALUES('15','Économie & Gestion','?','#fef3dc','#92400e','15');
INSERT INTO categories VALUES('16','Droit & Science politique','⚖️','#ecfeff','#164e63','16');
INSERT INTO categories VALUES('17','dram',NULL,'#eef2ff','#3730a3','0');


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
  KEY `user_id` (`user_id`),
  CONSTRAINT `imports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;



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



CREATE TABLE `reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `content_type` varchar(50) NOT NULL,
  `motif` varchar(255) NOT NULL,
  `target_name` varchar(255) NOT NULL,
  `target_id` int(11) NOT NULL,
  `status` varchar(20) DEFAULT 'En attente',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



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
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8;

INSERT INTO reviews VALUES('1','1','4','3','bon histoire','approved','2026-05-06 18:56:32');
INSERT INTO reviews VALUES('2','4','4','5','boon','approved','2026-05-06 18:59:42');
INSERT INTO reviews VALUES('3','2','5','5','booon','pending','2026-05-06 19:03:25');
INSERT INTO reviews VALUES('4','1','5','5','bb','pending','2026-05-06 19:09:23');
INSERT INTO reviews VALUES('5','4','5','5','sssssssssss','pending','2026-05-06 20:27:32');
INSERT INTO reviews VALUES('6','4','5','5','sssssssssss','pending','2026-05-06 20:27:34');
INSERT INTO reviews VALUES('7','1','5','5','bien','pending','2026-05-07 00:51:23');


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

INSERT INTO site_settings VALUES('1','Scholara','admin@scholara.com','0','2026-05-07 01:37:20','','','','','#000000','');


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
  KEY `book_id` (`book_id`),
  CONSTRAINT `user_books_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_books_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;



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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8;

INSERT INTO users VALUES('2','Amine Karimi','amine@univ.ma','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,'Étudiant en Master 2 Informatique — Université Mohamed V, Rabat','Master Informatique','2026-05-04 21:52:46',NULL);
INSERT INTO users VALUES('3','siham','siham@gmail.com','$2y$10$ea4TxO1N9S1t/77nvWTQlOdL.oEt1xHsbgOpmSmHoJQpDxpBwXuVu','user',NULL,NULL,NULL,'2026-05-04 22:33:27','2026-05-04 22:43:10');
INSERT INTO users VALUES('4','aa','aa@gmail.com','$2y$10$C89jYDgSMvbtX/IwO8BF1ete/6cmN5N810/mkIBJwci3GbyF99kOC','user',NULL,NULL,NULL,'2026-05-06 12:51:08','2026-05-20 21:20:04');
INSERT INTO users VALUES('5','admin','admin@scholara.ma','$2y$10$mnTASHdextUe1kvP7wsFL.YKiaH2V53L.0p/hnklfO4rKc5tj8vrG','admin',NULL,NULL,NULL,'2026-05-06 13:25:43','2026-05-20 22:08:16');
INSERT INTO users VALUES('6','ab','ab@scholara.ma','$2y$10$IAYuwLoa8T9DjV7dS1bOI.IiXi2Aq.z2dOX886OcRhkPJHEJNNEjG','user',NULL,NULL,NULL,'2026-05-20 21:38:36',NULL);
INSERT INTO users VALUES('7','Siham','ab@gmail.com','$2y$10$rlnHQOO6HbqgkPyz6clsYuVSo7Di9gnp20MxQdsrX466VA5wZEN76','user',NULL,NULL,NULL,'2026-05-20 21:40:25','2026-05-20 22:07:46');
