DROP TABLE IF EXISTS `user`;
CREATE TABLE `user` (
  `id` int NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `city` varchar(100) NOT NULL,
  `address` varchar(255) NOT NULL,
  `birth_date` date DEFAULT NULL,
  `role` varchar(100) DEFAULT 'user',
  `created_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

DROP TABLE IF EXISTS `organization`;
CREATE TABLE `organization` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(100) DEFAULT NULL,
  `description` text,
  `slug` varchar(255) NOT NULL COMMENT 'For the public URL',
  `theme_color` varchar(7) DEFAULT '#2563eb' COMMENT 'Hex color code',
  `auto_approve_reservations` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1 = automaticky schvalovat, 0 = manuálně',
  `manager_id` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_url` (`slug`),
  KEY `manager_id` (`manager_id`),
  CONSTRAINT `organization_ibfk_1` FOREIGN KEY (`manager_id`) REFERENCES `user` (`id`)
);


DROP TABLE IF EXISTS `organization_opening_hours`;
CREATE TABLE `organization_opening_hours` (
  `id` int NOT NULL AUTO_INCREMENT,
  `organization_id` int NOT NULL,
  `day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  PRIMARY KEY (`id`),
  KEY `organization_id` (`organization_id`),
  CONSTRAINT `organization_opening_hours_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE
);


DROP TABLE IF EXISTS `reservation`;
CREATE TABLE `reservation` (
  `id` int NOT NULL AUTO_INCREMENT,
  `organization_id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `customer_phone` varchar(100) NOT NULL,
  `status` enum('pending','approved','cancelled') DEFAULT 'pending',
  `people_count` int NOT NULL,
  `note` text,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `organization_id` (`organization_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `reservation_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reservation_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL
);

-- Admin password: admin06
-- User password: useruser
INSERT INTO `user` (`id`, `first_name`, `last_name`, `email`, `password`, `phone`, `city`, `address`, `birth_date`, `role`, `created_at`) VALUES
(1,	'Admin',	'Main',	'admin@gmail.com',	'$2y$10$y7.idr40r4.Ud3q3hBOmn.9n1Wa28//3VBxxX149cim4qamQskFE.',	'+420123456789',	'mesto',	'.',	'2000-11-15',	'admin',	'2026-04-14 18:15:16'),
(2,	'John',	'Doe',	'user@skola.cz',	'$2y$10$kQswE3SKKt/.2EahyYkApOqRl3QF3R1XgEpI6KeIQqkUsqGCOrwqO',	'+420 123 456 789',	'Praha',	'Polibská Zadek 13',	'2000-1-1',	'manager',	'2026-04-22 09:12:26');

-- --------------------------------------------------------
-- 1. ORGANIZACE
-- Dvě organizace patří manažerovi (id 2), jedna adminovi (id 1)
-- --------------------------------------------------------
INSERT INTO `organization` (`id`, `name`, `email`, `phone`, `description`, `slug`, `theme_color`, `auto_approve_reservations`, `manager_id`, `created_at`) VALUES
(1, 'Kadeřnictví u Johna', 'info@kadernictvi-john.cz', '+420 777 111 222', 'Moderní pánské a dámské kadeřnictví v centru Prahy.', 'kadernictvi-u-johna', '#f43f5e', 0, 2, '2026-04-26 10:00:00'),
(2, 'Masáže Relax', 'rezervace@masaze-relax.cz', '+420 777 333 444', 'Thajské a relaxační masáže pro váš odpočinek.', 'masaze-relax', '#10b981', 1, 2, '2026-04-26 10:15:00'),
(3, 'Úniková hra: Temnice', 'escape@temnice.cz', '+420 777 555 666', 'Dokážete uniknout za méně než 60 minut?', 'unikovka-temnice', '#6366f1', 0, 1, '2026-04-26 10:30:00');


-- --------------------------------------------------------
-- 2. OTEVÍRACÍ HODY
-- --------------------------------------------------------
INSERT INTO `organization_opening_hours` (`organization_id`, `day_of_week`, `start_time`, `end_time`) VALUES
-- Kadeřnictví (Po-Pá 9:00-17:00, So 9:00-12:00)
(1, 'monday', '09:00:00', '17:00:00'),
(1, 'tuesday', '09:00:00', '17:00:00'),
(1, 'wednesday', '09:00:00', '17:00:00'),
(1, 'thursday', '09:00:00', '17:00:00'),
(1, 'friday', '09:00:00', '17:00:00'),
(1, 'saturday', '09:00:00', '12:00:00'),

-- Masáže (Út-Ne 10:00-20:00)
(2, 'tuesday', '10:00:00', '20:00:00'),
(2, 'wednesday', '10:00:00', '20:00:00'),
(2, 'thursday', '10:00:00', '20:00:00'),
(2, 'friday', '10:00:00', '20:00:00'),
(2, 'saturday', '10:00:00', '20:00:00'),
(2, 'sunday', '10:00:00', '20:00:00'),

-- Únikovka (Jen víkendy odpoledne)
(3, 'friday', '14:00:00', '22:00:00'),
(3, 'saturday', '10:00:00', '22:00:00'),
(3, 'sunday', '10:00:00', '20:00:00');


-- --------------------------------------------------------
-- 3. REZERVACE
-- Mix schválených, čekajících a zrušených rezervací
-- Některé mají user_id (přihlášený uživatel), jiné jsou NULL (anonymní)
-- --------------------------------------------------------
INSERT INTO `reservation` (`id`, `organization_id`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `status`, `people_count`, `note`, `start_time`, `end_time`, `created_at`) VALUES
-- Rezervace do kadeřnictví
(1, 1, NULL, 'Petr Novák', 'petr.novak@email.cz', '+420 111 222 333', 'approved', 1, 'Prosím jen zkrátit boky.', '2026-05-04 10:00:00', '2026-05-04 11:00:00', '2026-04-26 11:00:00'),
(2, 1, 1, 'Admin Main', 'admin@gmail.com', '+420 778 112 851', 'pending', 1, 'Barvení.', '2026-05-05 13:00:00', '2026-05-05 14:30:00', '2026-04-26 11:30:00'),

-- Rezervace na masáže (auto_approve_reservations = 1, takže jsou rovnou approved)
(3, 2, NULL, 'Jana Dvořáková', 'jana.d@seznam.cz', '+420 999 888 777', 'approved', 2, 'Párová masáž, těšíme se!', '2026-05-09 15:00:00', '2026-05-09 16:30:00', '2026-04-26 12:00:00'),
(4, 2, NULL, 'Karel Zima', 'karel@zima.cz', '+420 666 555 444', 'cancelled', 1, 'Omlouvám se, musím to zrušit, jsem nemocný.', '2026-05-10 10:00:00', '2026-05-10 11:00:00', '2026-04-26 12:15:00'),

-- Rezervace na únikovku
(5, 3, 2, 'John Doe', 'user@skola.cz', '+420 123 456 789', 'pending', 4, 'Přijdeme rovnou z práce.', '2026-05-16 18:00:00', '2026-05-16 19:00:00', '2026-04-26 14:00:00');