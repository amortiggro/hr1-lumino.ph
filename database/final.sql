/*
SQLyog Community v13.3.0 (64 bit)
MySQL - 10.4.32-MariaDB : Database - recruitment
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`recruitment` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `recruitment`;

/*Table structure for table `departments` */

DROP TABLE IF EXISTS `departments`;

CREATE TABLE `departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `departments` */

insert  into `departments`(`id`,`name`,`is_active`) values 
(1,'DEPARTMENT 1',1),
(2,'DEPARTMENT 2',1);

/*Table structure for table `employee_badges` */

DROP TABLE IF EXISTS `employee_badges`;

CREATE TABLE `employee_badges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `badge_id` int(11) NOT NULL,
  `awarded_by` int(11) DEFAULT NULL,
  `awarded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`,`badge_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `employee_badges` */

/*Table structure for table `hiring_requests` */

DROP TABLE IF EXISTS `hiring_requests`;

CREATE TABLE `hiring_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scheduled_appointment_id` int(11) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `scheduled_appointment_id` (`scheduled_appointment_id`),
  KEY `requested_by` (`requested_by`),
  CONSTRAINT `hiring_requests_ibfk_1` FOREIGN KEY (`scheduled_appointment_id`) REFERENCES `scheduled_appointments` (`id`),
  CONSTRAINT `hiring_requests_ibfk_2` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `hiring_requests` */

insert  into `hiring_requests`(`id`,`scheduled_appointment_id`,`requested_by`,`status`,`created_at`) values 
(1,1,6,'pending','2026-01-08 22:09:24');

/*Table structure for table `interview_evaluations` */

DROP TABLE IF EXISTS `interview_evaluations`;

CREATE TABLE `interview_evaluations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scheduled_appointment_id` int(11) NOT NULL,
  `step` varchar(100) NOT NULL,
  `is_checked` tinyint(1) DEFAULT 0,
  `remarks` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `scheduled_appointment_id` (`scheduled_appointment_id`),
  CONSTRAINT `interview_evaluations_ibfk_1` FOREIGN KEY (`scheduled_appointment_id`) REFERENCES `scheduled_appointments` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `interview_evaluations` */

insert  into `interview_evaluations`(`id`,`scheduled_appointment_id`,`step`,`is_checked`,`remarks`,`created_at`) values 
(1,1,'Introduction',1,'remarks 1','2026-01-07 22:30:45'),
(2,1,'Behavioral Qs',1,'remarks 2','2026-01-07 22:30:45'),
(3,1,'Technical Qs',1,'','2026-01-07 22:30:45'),
(4,1,'Cultural Fit',0,'','2026-01-07 22:30:45'),
(5,1,'Applicant Qs',0,'','2026-01-07 22:30:45'),
(6,1,'Close',0,'','2026-01-07 22:30:45');

/*Table structure for table `job_applications` */

DROP TABLE IF EXISTS `job_applications`;

CREATE TABLE `job_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `resume` varchar(255) DEFAULT NULL,
  `status` enum('pending','passed','failed','assigned','scheduled','passed_screening','passed_interview') DEFAULT 'pending',
  `applied_at` datetime DEFAULT current_timestamp(),
  `assigned_hr` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_application` (`job_id`,`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `job_applications` */

insert  into `job_applications`(`id`,`job_id`,`user_id`,`resume`,`status`,`applied_at`,`assigned_hr`) values 
(1,2,4,'uploads/1767180854_HR1_Sub_modules__1_.pdf','passed','2025-12-31 19:34:14',6),
(2,2,5,'uploads/1767417226_sample-local-pdf.pdf','pending','2026-01-03 13:13:46',NULL);

/*Table structure for table `jobs` */

DROP TABLE IF EXISTS `jobs`;

CREATE TABLE `jobs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `position_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `job_type` varchar(50) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `salary_min` decimal(10,2) DEFAULT NULL,
  `salary_max` decimal(10,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `keyresponsibilities` text DEFAULT NULL,
  `qualifications` text DEFAULT NULL,
  `status` enum('open','closed') DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `jobs` */

insert  into `jobs`(`id`,`position_id`,`title`,`job_type`,`location`,`salary_min`,`salary_max`,`description`,`keyresponsibilities`,`qualifications`,`status`,`created_at`) values 
(1,3,'JUNIOR SOFTWARE ENGINEER','full-time','VALENZUELA PHILIPPINES',40000.00,50000.00,'TEST DESCRIPTION','TEST RESPONSIBILITIES','TEST QUALIFICATIONSS','open','2025-12-31 15:41:18'),
(2,4,'MARKETING ASSOCIATE','part-time','VALENZUELA PHILIPPINES',5000.00,10000.00,'TEST DESC','TEST RESP','TEST QUAL','open','2025-12-31 15:54:17'),
(3,5,'CUSTOMER SUPPORT REPRESENTATIVE','part-time','TEST LOCATION',20000.00,23000.00,'TEST JOB1','TEST RESP1','TEST QUAL1','open','2025-12-31 16:32:01');

/*Table structure for table `milestone_badges` */

DROP TABLE IF EXISTS `milestone_badges`;

CREATE TABLE `milestone_badges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `badge_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `type` enum('AUTO','MANUAL') NOT NULL,
  `rule_code` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `milestone_badges` */

insert  into `milestone_badges`(`id`,`badge_name`,`description`,`icon`,`type`,`rule_code`,`is_active`,`created_at`) values 
(1,'Testing Badge','testing description','fe fe-headphones','MANUAL','',1,'2026-01-18 15:02:24');

/*Table structure for table `onboarding_schedules` */

DROP TABLE IF EXISTS `onboarding_schedules`;

CREATE TABLE `onboarding_schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scheduled_appointment_id` int(11) NOT NULL,
  `type` enum('orientation','training') NOT NULL,
  `orientation_type` enum('online','on-site') DEFAULT NULL,
  `schedule_date` date NOT NULL,
  `schedule_time` time NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `admin_approved` tinyint(1) DEFAULT 0,
  `admin_approved_date` datetime DEFAULT NULL,
  `orientation_status` enum('PENDING','DONE','IN PROGRESS','COMPLETED') DEFAULT 'PENDING',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `onboarding_schedules` */

insert  into `onboarding_schedules`(`id`,`scheduled_appointment_id`,`type`,`orientation_type`,`schedule_date`,`schedule_time`,`location`,`notes`,`created_at`,`admin_approved`,`admin_approved_date`,`orientation_status`) values 
(1,1,'orientation','on-site','2026-01-17','13:00:00','test loc','test notes','2026-01-13 15:13:29',1,'2026-01-17 11:45:09','DONE'),
(2,1,'training',NULL,'2026-01-19','14:00:00','test loc2','test notes2','2026-01-13 15:15:19',0,NULL,'COMPLETED');

/*Table structure for table `peer_reviews` */

DROP TABLE IF EXISTS `peer_reviews`;

CREATE TABLE `peer_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reviewer_id` int(11) NOT NULL,
  `reviewee_id` int(11) NOT NULL,
  `review_text` text NOT NULL,
  `rating` tinyint(4) DEFAULT 5,
  `created_at` datetime DEFAULT current_timestamp(),
  `status` enum('unread','read') DEFAULT 'unread',
  PRIMARY KEY (`id`),
  KEY `fk_reviewer` (`reviewer_id`),
  KEY `fk_reviewee` (`reviewee_id`),
  CONSTRAINT `fk_reviewee` FOREIGN KEY (`reviewee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `peer_reviews` */

insert  into `peer_reviews`(`id`,`reviewer_id`,`reviewee_id`,`review_text`,`rating`,`created_at`,`status`) values 
(1,2,4,'Galing',4,'2026-01-18 15:04:02','unread'),
(2,5,4,'Nice',5,'2026-01-18 15:04:29','unread');

/*Table structure for table `positions` */

DROP TABLE IF EXISTS `positions`;

CREATE TABLE `positions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `positions` */

insert  into `positions`(`id`,`name`,`is_active`) values 
(1,'SOFTWARE DEVELOPER',1),
(2,'SYSTEM ANALYST',0),
(3,'SOFTWARE ENGINEER',1),
(4,'MARKETING MANAGER',1),
(5,'CUSTOMER SUPPORT',1);

/*Table structure for table `probation_checklist` */

DROP TABLE IF EXISTS `probation_checklist`;

CREATE TABLE `probation_checklist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `training_id` int(11) NOT NULL,
  `item_text` varchar(255) NOT NULL,
  `completed` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `probation_checklist` */

insert  into `probation_checklist`(`id`,`training_id`,`item_text`,`completed`,`created_at`) values 
(1,2,'ch1',1,'2026-01-18 12:58:56'),
(2,2,'ch2',1,'2026-01-18 12:58:56'),
(3,2,'ch3',0,'2026-01-18 12:58:56');

/*Table structure for table `probation_outcomes` */

DROP TABLE IF EXISTS `probation_outcomes`;

CREATE TABLE `probation_outcomes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `training_id` int(11) NOT NULL,
  `outcome` enum('Regularization','Extension','Offboarding') NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_training` (`training_id`),
  UNIQUE KEY `uniq_training` (`training_id`),
  CONSTRAINT `fk_probation_training` FOREIGN KEY (`training_id`) REFERENCES `onboarding_schedules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `probation_outcomes` */

insert  into `probation_outcomes`(`id`,`training_id`,`outcome`,`remarks`,`created_at`,`updated_at`) values 
(1,2,'Regularization','gg','2026-01-18 13:01:58',NULL);

/*Table structure for table `questions_screening` */

DROP TABLE IF EXISTS `questions_screening`;

CREATE TABLE `questions_screening` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_screening_cat_id` int(11) DEFAULT NULL,
  `questions` text DEFAULT NULL,
  `isDeleted` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `question_screening_cat_id` (`question_screening_cat_id`),
  CONSTRAINT `questions_screening_ibfk_1` FOREIGN KEY (`question_screening_cat_id`) REFERENCES `questions_screening_cat` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `questions_screening` */

insert  into `questions_screening`(`id`,`question_screening_cat_id`,`questions`,`isDeleted`) values 
(1,1,'Degree and field relevance Relevant Work Experience',0),
(2,1,'Role similarity and duration Skills',0),
(3,1,'Job-related technical skills Career Consistency',0),
(4,1,'Logical timeline, job stability Resume Clarity',0),
(5,1,'Organization, readability, accuracy',0);

/*Table structure for table `questions_screening_cat` */

DROP TABLE IF EXISTS `questions_screening_cat`;

CREATE TABLE `questions_screening_cat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_category` varchar(100) DEFAULT NULL,
  `isDeleted` int(11) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `questions_screening_cat` */

insert  into `questions_screening_cat`(`id`,`question_category`,`isDeleted`) values 
(1,'Education',0);

/*Table structure for table `scheduled_appointments` */

DROP TABLE IF EXISTS `scheduled_appointments`;

CREATE TABLE `scheduled_appointments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_application_id` int(11) NOT NULL,
  `schedule_date` date NOT NULL,
  `schedule_time` time NOT NULL,
  `schedule_location` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `interview_result` enum('passed','failed') DEFAULT NULL,
  `hiring_request_sent` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `scheduled_appointments` */

insert  into `scheduled_appointments`(`id`,`job_application_id`,`schedule_date`,`schedule_time`,`schedule_location`,`notes`,`created_at`,`interview_result`,`hiring_request_sent`) values 
(1,1,'2026-01-20','10:00:00','test location','test notes','2026-01-07 22:29:35','passed',1);

/*Table structure for table `screening_results` */

DROP TABLE IF EXISTS `screening_results`;

CREATE TABLE `screening_results` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_application_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_app_question` (`job_application_id`,`question_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `screening_results` */

insert  into `screening_results`(`id`,`job_application_id`,`question_id`,`rating`,`created_at`) values 
(1,1,1,2,'2026-01-07 22:28:59'),
(2,1,2,2,'2026-01-07 22:28:59'),
(3,1,3,2,'2026-01-07 22:28:59'),
(4,1,4,2,'2026-01-07 22:28:59'),
(5,1,5,2,'2026-01-07 22:28:59');

/*Table structure for table `tbl_system_logs` */

DROP TABLE IF EXISTS `tbl_system_logs`;

CREATE TABLE `tbl_system_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `detailed_action` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `tbl_system_logs` */

/*Table structure for table `training_attachments` */

DROP TABLE IF EXISTS `training_attachments`;

CREATE TABLE `training_attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `onboarding_schedule_id` int(11) NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `onboarding_schedule_id` (`onboarding_schedule_id`),
  CONSTRAINT `training_attachments_ibfk_1` FOREIGN KEY (`onboarding_schedule_id`) REFERENCES `onboarding_schedules` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `training_attachments` */

insert  into `training_attachments`(`id`,`onboarding_schedule_id`,`file_name`,`file_path`,`uploaded_by`,`uploaded_at`) values 
(1,2,'sample-local-pdf.pdf','training_696b05db74d09.pdf',6,'2026-01-17 11:45:31');

/*Table structure for table `training_submissions` */

DROP TABLE IF EXISTS `training_submissions`;

CREATE TABLE `training_submissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `onboarding_schedule_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_training_submissions_schedule` (`onboarding_schedule_id`),
  CONSTRAINT `fk_training_submissions_schedule` FOREIGN KEY (`onboarding_schedule_id`) REFERENCES `onboarding_schedules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `training_submissions` */

insert  into `training_submissions`(`id`,`onboarding_schedule_id`,`file_name`,`file_path`,`uploaded_at`) values 
(1,2,'file-sample_docx_500kB.docx','submission_696b05f5f17a6.docx','2026-01-17 11:45:57');

/*Table structure for table `user_badges` */

DROP TABLE IF EXISTS `user_badges`;

CREATE TABLE `user_badges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `badge_id` int(11) NOT NULL,
  `awarded_by` int(11) DEFAULT NULL,
  `awarded_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_user_idx` (`user_id`),
  KEY `fk_badge_idx` (`badge_id`),
  CONSTRAINT `fk_badge` FOREIGN KEY (`badge_id`) REFERENCES `milestone_badges` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `user_badges` */

insert  into `user_badges`(`id`,`user_id`,`badge_id`,`awarded_by`,`awarded_at`) values 
(1,4,1,1,'2026-01-18 15:02:57');

/*Table structure for table `users` */

DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `firstname` varchar(100) DEFAULT NULL,
  `lastname` varchar(100) DEFAULT NULL,
  `middlename` varchar(20) DEFAULT NULL,
  `suffix` varchar(20) DEFAULT NULL,
  `gender` enum('male','female') DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','applicant','hr') NOT NULL,
  `status` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `users` */

insert  into `users`(`id`,`firstname`,`lastname`,`middlename`,`suffix`,`gender`,`dob`,`address`,`email`,`password`,`role`,`status`,`created_at`) values 
(1,'dingdong','dantes','rivera','jr','male','1995-12-17','#test 123 st. philippines','ding@gmail.com','$2y$10$ddMV.3.5Dnt1FpL3rB7fhOW3NP5JcaGikNwXWDJK0HmLdxqQ0Ricy','admin',1,'2025-12-24 12:56:19'),
(2,'angel','locsin',NULL,NULL,NULL,NULL,NULL,'angel@gmail.com','$2y$10$ddMV.3.5Dnt1FpL3rB7fhOW3NP5JcaGikNwXWDJK0HmLdxqQ0Ricy','applicant',1,'2025-12-24 12:58:09'),
(3,'ogie','alcasid',NULL,NULL,NULL,NULL,NULL,'ogie@gmail.com','$2y$10$ddMV.3.5Dnt1FpL3rB7fhOW3NP5JcaGikNwXWDJK0HmLdxqQ0Ricy','hr',1,'2025-12-24 12:58:23'),
(4,'jose','p','manalo','','male','1993-12-31','test st 132','playverx@gmail.com','$2y$10$ddMV.3.5Dnt1FpL3rB7fhOW3NP5JcaGikNwXWDJK0HmLdxqQ0Ricy','applicant',1,'2025-12-31 19:33:12'),
(5,'jenelyn','Mercado','A','','female','1992-01-15','#998 ST. TESTING LANG PO VALENZUELA CITY','jenelyn@gmail.com','$2y$10$ddMV.3.5Dnt1FpL3rB7fhOW3NP5JcaGikNwXWDJK0HmLdxqQ0Ricy','applicant',1,'2026-01-03 13:12:33'),
(6,'regine','velazques','alcasid',NULL,'female',NULL,NULL,'regine@gmail.com','$2y$10$ddMV.3.5Dnt1FpL3rB7fhOW3NP5JcaGikNwXWDJK0HmLdxqQ0Ricy','hr',1,'2026-01-03 13:52:23');

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
