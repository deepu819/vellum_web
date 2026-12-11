-- =====================================================================
--  VELLUM — Bio-data Studio
--  MySQL schema + demo data
--  Web Development Lab (24CSL54) — case study
--
--  HOW TO USE (XAMPP):
--   1. Start Apache + MySQL in the XAMPP Control Panel
--   2. Open http://localhost/phpmyadmin  ->  Import  ->  choose this file  ->  Go
--   3. Copy the project folder to  C:\xampp\htdocs\vellum
--   4. Open http://localhost/vellum/
--
--  Demo login:  demo@vellum.test   /   demo1234
-- =====================================================================

DROP DATABASE IF EXISTS `vellum_biodata`;
CREATE DATABASE `vellum_biodata` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `vellum_biodata`;

-- ---------------------------------------------------------------------
-- 1. users — account + authentication
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`     VARCHAR(80)  NOT NULL,
  `email`         VARCHAR(160) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at`    DATETIME     NOT NULL,
  `last_login`    DATETIME     NULL,
  `login_count`   INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 2. biodata — one row per user
-- ---------------------------------------------------------------------
CREATE TABLE `biodata` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED NOT NULL,
  `full_name`        VARCHAR(80)  NOT NULL,
  `dob`              DATE         NULL,
  `gender`           VARCHAR(20)  NULL,
  `phone`            VARCHAR(20)  NULL,
  `email`            VARCHAR(160) NULL,
  `address`          VARCHAR(400) NULL,
  `career_objective` TEXT         NULL,
  `hobbies`          VARCHAR(400) NULL,
  `achievements`     TEXT         NULL,
  `languages`        VARCHAR(120) NULL,
  `photo_path`       VARCHAR(255) NULL,
  `created_at`       DATETIME     NOT NULL,
  `updated_at`       DATETIME     NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_biodata_user` (`user_id`),
  CONSTRAINT `fk_biodata_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 3. education — repeatable rows
-- ---------------------------------------------------------------------
CREATE TABLE `education` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `biodata_id`  INT UNSIGNED NOT NULL,
  `level`       VARCHAR(100) NOT NULL,
  `institution` VARCHAR(140) NOT NULL,
  `board`       VARCHAR(100) NULL,
  `year_from`   VARCHAR(9)   NULL,
  `year_to`     VARCHAR(9)   NULL,
  `score`       VARCHAR(30)  NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ix_education_biodata` (`biodata_id`),
  CONSTRAINT `fk_education_biodata` FOREIGN KEY (`biodata_id`)
    REFERENCES `biodata` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 4. skills — repeatable rows (level 1..5)
-- ---------------------------------------------------------------------
CREATE TABLE `skills` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `biodata_id` INT UNSIGNED NOT NULL,
  `name`       VARCHAR(60)  NOT NULL,
  `level`      TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `sort_order` INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ix_skills_biodata` (`biodata_id`),
  CONSTRAINT `fk_skills_biodata` FOREIGN KEY (`biodata_id`)
    REFERENCES `biodata` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 5. projects — repeatable rows
-- ---------------------------------------------------------------------
CREATE TABLE `projects` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `biodata_id`  INT UNSIGNED NOT NULL,
  `title`       VARCHAR(120) NOT NULL,
  `tech`        VARCHAR(120) NULL,
  `description` TEXT         NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ix_projects_biodata` (`biodata_id`),
  CONSTRAINT `fk_projects_biodata` FOREIGN KEY (`biodata_id`)
    REFERENCES `biodata` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 6. preferences — one row per user (customization)
-- ---------------------------------------------------------------------
CREATE TABLE `preferences` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED NOT NULL,
  `template`      VARCHAR(20) NOT NULL DEFAULT 'classic',
  `font_family`   VARCHAR(20) NOT NULL DEFAULT 'times',
  `font_size`     TINYINT UNSIGNED NOT NULL DEFAULT 11,
  `font_color`    CHAR(7)     NOT NULL DEFAULT '#1B2430',
  `accent_color`  CHAR(7)     NOT NULL DEFAULT '#BC5A31',
  `bg_color`      CHAR(7)     NOT NULL DEFAULT '#FFFFFF',
  `heading_style` VARCHAR(20) NOT NULL DEFAULT 'rule',
  `text_align`    VARCHAR(12) NOT NULL DEFAULT 'left',
  `updated_at`    DATETIME    NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prefs_user` (`user_id`),
  CONSTRAINT `fk_prefs_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
--  DEMO DATA — a complete account so the app is never empty on first run
--  Login: demo@vellum.test  /  demo1234
-- =====================================================================
INSERT INTO `users` (`id`,`full_name`,`email`,`password_hash`,`created_at`,`last_login`,`login_count`) VALUES
(1,'Ananya R. Kulkarni','demo@vellum.test',
 '$2y$10$I8fWXgD0sdzwU/kzad7e6uiBRNxFyT1/Gwu/CnPkZggANi3jpWQJ.',
 '2026-01-12 09:14:00','2026-02-02 18:22:00',7);

INSERT INTO `biodata`
(`id`,`user_id`,`full_name`,`dob`,`gender`,`phone`,`email`,`address`,`career_objective`,`hobbies`,`achievements`,`languages`,`photo_path`,`created_at`,`updated_at`) VALUES
(1,1,'Ananya R. Kulkarni','2004-06-18','Female','+91 98450 12345','ananya.kulkarni@example.com',
 '14, 3rd Cross, Jayanagar, Bengaluru 560041',
 'Final-year Computer Science student seeking a software engineering role where I can apply my grounding in data structures, web development and database design to build dependable, well-tested products.',
 'Classical vocal music · long-distance running · open-source documentation',
 'Runner-up, Smart India Hackathon (Karnataka region), 2025\nBest Paper, EPCET Student Research Conclave, 2024\nClass representative, CSE 2022-2026',
 'English, Kannada, Hindi', 'uploads/photos/demo-ananya.jpg',
 '2026-01-12 09:20:00','2026-02-02 18:20:00');

INSERT INTO `education` (`biodata_id`,`level`,`institution`,`board`,`year_from`,`year_to`,`score`,`sort_order`) VALUES
(1,'B.E. Computer Science & Engineering','East Point College of Engineering & Technology','VTU','2022','2026','8.9 CGPA',0),
(1,'Pre-University (PCMC)','Vijaya PU College, Bengaluru','Karnataka Board','2020','2022','92.4%',1),
(1,'Class X','St. Joseph''s High School','ICSE','2019','2020','95.1%',2);

INSERT INTO `skills` (`biodata_id`,`name`,`level`,`sort_order`) VALUES
(1,'PHP & MySQL',5,0),
(1,'JavaScript / jQuery',4,1),
(1,'Python',4,2),
(1,'HTML5 & CSS3',5,3),
(1,'Git & GitHub',4,4);

INSERT INTO `projects` (`biodata_id`,`title`,`tech`,`description`,`sort_order`) VALUES
(1,'Vellum — Bio-data Studio','PHP · MySQL · jQuery','A multi-user bio-data platform with live styling, template switching and PDF export. Built for the Web Development Lab case study.',0),
(1,'Campus Mess Portal','React · Node.js','Meal booking and billing system used by 400+ hostel residents, with weekly menu rotation and monthly settlement reports.',1);

INSERT INTO `preferences`
(`user_id`,`template`,`font_family`,`font_size`,`font_color`,`accent_color`,`bg_color`,`heading_style`,`text_align`,`updated_at`) VALUES
(1,'classic','times',11,'#1B2430','#BC5A31','#FFFFFF','rule','left','2026-02-02 18:20:00');
