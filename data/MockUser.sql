CREATE DATABASE bookeasy_db;

CREATE USER 'bookeasy_user'@'localhost' IDENTIFIED BY 'secret_password';

GRANT ALL PRIVILEGES ON bookeasy_db.* TO 'bookeasy_user'@'localhost';

FLUSH PRIVILEGES;

USE bookeasy_db;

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

INSERT INTO `user` (`id`, `first_name`, `last_name`, `email`, `password`, `phone`, `city`, `address`, `birth_date`, `role`, `created_at`) VALUES
(1,	'name',	'surname',	'mail@gmail.com',	'$2y$10$9rr4XilfZFE4HVwrElrZ.e6k5o1k4bXGi3MWlGeLn.zxSS0yxUBJa',	'+420123456789',	'mesto',	'ulice',	'2000-1-1',	'admin',	'2026-04-22 09:38:20');