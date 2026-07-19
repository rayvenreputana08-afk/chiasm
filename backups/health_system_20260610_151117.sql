-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: health_system
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `health_system`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `health_system` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `health_system`;

--
-- Table structure for table `data_access_request`
--

DROP TABLE IF EXISTS `data_access_request`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `data_access_request` (
  `request_id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) DEFAULT NULL,
  `requester_name` varchar(100) NOT NULL,
  `request_type` varchar(50) NOT NULL,
  `request_details` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `response_note` text DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`request_id`),
  KEY `patient_id` (`patient_id`),
  CONSTRAINT `data_access_request_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `data_access_request`
--

LOCK TABLES `data_access_request` WRITE;
/*!40000 ALTER TABLE `data_access_request` DISABLE KEYS */;
/*!40000 ALTER TABLE `data_access_request` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `encounter_detail`
--

DROP TABLE IF EXISTS `encounter_detail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `encounter_detail` (
  `encounter_detail_id` int(11) NOT NULL AUTO_INCREMENT,
  `encounter_id` int(11) NOT NULL,
  `worker_id` int(11) DEFAULT NULL,
  `purpose_of_visit` text DEFAULT NULL,
  `symptoms_illness` text DEFAULT NULL,
  `treatment_medication` text DEFAULT NULL,
  `date_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`encounter_detail_id`),
  KEY `worker_id` (`worker_id`),
  KEY `idx_detail_encounter` (`encounter_id`),
  CONSTRAINT `encounter_detail_ibfk_1` FOREIGN KEY (`encounter_id`) REFERENCES `service_encounter` (`encounter_id`) ON DELETE CASCADE,
  CONSTRAINT `encounter_detail_ibfk_2` FOREIGN KEY (`worker_id`) REFERENCES `health_worker` (`worker_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `encounter_detail`
--

LOCK TABLES `encounter_detail` WRITE;
/*!40000 ALTER TABLE `encounter_detail` DISABLE KEYS */;
/*!40000 ALTER TABLE `encounter_detail` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `health_certificate`
--

DROP TABLE IF EXISTS `health_certificate`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `health_certificate` (
  `certificate_id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `type_of_cert` enum('Immunization','Fitness','Medical','Travel','Other') NOT NULL,
  `date_generated` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`certificate_id`),
  KEY `idx_certificate_patient` (`patient_id`),
  CONSTRAINT `health_certificate_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `health_certificate`
--

LOCK TABLES `health_certificate` WRITE;
/*!40000 ALTER TABLE `health_certificate` DISABLE KEYS */;
/*!40000 ALTER TABLE `health_certificate` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `health_worker`
--

DROP TABLE IF EXISTS `health_worker`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `health_worker` (
  `worker_id` int(11) NOT NULL AUTO_INCREMENT,
  `provider_id` int(11) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('Nurse','Doctor') NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`worker_id`),
  KEY `provider_id` (`provider_id`),
  CONSTRAINT `health_worker_ibfk_1` FOREIGN KEY (`provider_id`) REFERENCES `medical_provider` (`provider_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `health_worker`
--

LOCK TABLES `health_worker` WRITE;
/*!40000 ALTER TABLE `health_worker` DISABLE KEYS */;
INSERT INTO `health_worker` VALUES (4,1,'MA. Cecilia E. Bayot','Nurse','cecilia@healthsystem.com','2026-05-31 18:43:40','2026-05-31 18:43:40'),(5,NULL,'iansdasadw','Nurse','wqeasda213123w@gmail.com','2026-06-01 04:49:31','2026-06-01 04:49:31'),(6,2,'asdqwewasdsqe','Doctor','inaibasdub@gmail.com','2026-06-01 04:50:38','2026-06-01 04:50:38');
/*!40000 ALTER TABLE `health_worker` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `household`
--

DROP TABLE IF EXISTS `household`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `household` (
  `household_id` int(11) NOT NULL AUTO_INCREMENT,
  `household_name` varchar(100) NOT NULL,
  `household_head` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_no` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`household_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `household`
--

LOCK TABLES `household` WRITE;
/*!40000 ALTER TABLE `household` DISABLE KEYS */;
/*!40000 ALTER TABLE `household` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medical_provider`
--

DROP TABLE IF EXISTS `medical_provider`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `medical_provider` (
  `provider_id` int(11) NOT NULL AUTO_INCREMENT,
  `provider_name` varchar(100) NOT NULL,
  `address` text DEFAULT NULL,
  `designation` enum('Clinic','Station') DEFAULT 'Clinic',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`provider_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medical_provider`
--

LOCK TABLES `medical_provider` WRITE;
/*!40000 ALTER TABLE `medical_provider` DISABLE KEYS */;
INSERT INTO `medical_provider` VALUES (1,'Main Health Center','123 Barangay Road, Municipality','Clinic','2026-05-19 14:04:16','2026-05-19 14:04:16'),(2,'Rural Outreach Station','456 Sitio St., Municipality','Station','2026-05-19 14:04:16','2026-05-19 14:04:16');
/*!40000 ALTER TABLE `medical_provider` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patient`
--

DROP TABLE IF EXISTS `patient`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patient` (
  `patient_id` int(11) NOT NULL AUTO_INCREMENT,
  `philhealth_no` varchar(50) DEFAULT NULL,
  `nhts_id` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `sex` enum('Male','Female') NOT NULL,
  `birth_date` date NOT NULL,
  `address` text DEFAULT NULL,
  `phone_no` varchar(50) DEFAULT NULL,
  `family_no` varchar(50) DEFAULT NULL,
  `purrok` varchar(100) DEFAULT NULL,
  `civil_status` enum('Single','Married','Widowed','Separated') DEFAULT 'Single',
  `educ_attainment` varchar(50) DEFAULT NULL,
  `employment_status` varchar(50) DEFAULT NULL,
  `is_4ps` tinyint(1) DEFAULT 0,
  `has_philhealth` tinyint(1) DEFAULT 0,
  `is_indigent` tinyint(1) DEFAULT 0,
  `is_subsidized` tinyint(1) DEFAULT 0,
  `household_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`patient_id`),
  KEY `idx_patient_name` (`last_name`,`first_name`),
  KEY `idx_patient_household` (`household_id`),
  CONSTRAINT `fk_patient_household` FOREIGN KEY (`household_id`) REFERENCES `household` (`household_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patient`
--

LOCK TABLES `patient` WRITE;
/*!40000 ALTER TABLE `patient` DISABLE KEYS */;
INSERT INTO `patient` VALUES (2,'PH-1321321','NHTS-132131','Ibañez','Ian','Sortida','Male','2004-12-13','Bacolod','099464565','096336455','Granada','Single','High School','Student',0,0,0,0,NULL,'2026-05-24 16:14:28','2026-05-24 16:14:28'),(3,'PH-123123','NHTS-12312','Galario','Raquel','Minando','Female','2002-01-13','granada','094646456','09654564','moniko','Single','College Graduate','Student',0,0,0,0,NULL,'2026-05-27 17:11:55','2026-05-27 17:11:55'),(4,'PH-325656','NHTS-644213','reputana','raven','Bungol','Female','2008-12-15','','','','','Single','','',0,0,0,0,NULL,'2026-05-29 00:33:07','2026-05-29 00:33:07'),(5,'PH-321231','NHTS-3123131','kabalpin','Rj','Terano','Male','2003-05-13','','','','','Single','','',0,0,0,0,NULL,'2026-05-29 00:56:18','2026-05-29 00:56:18'),(6,'PH-123123','NHTS-123123','torres','jennifer','','Female','2001-03-12','prk. 6','09321321','091231165',NULL,'Single','College Graduate','Student',1,0,0,0,NULL,'2026-06-01 02:24:13','2026-06-01 02:24:13');
/*!40000 ALTER TABLE `patient` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `privacy_consent_log`
--

DROP TABLE IF EXISTS `privacy_consent_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `privacy_consent_log` (
  `consent_id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) DEFAULT NULL,
  `consent_scope` varchar(100) NOT NULL,
  `consent_given` tinyint(1) DEFAULT 1,
  `consent_note` text DEFAULT NULL,
  `collected_by` varchar(100) NOT NULL,
  `consented_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`consent_id`),
  KEY `patient_id` (`patient_id`),
  CONSTRAINT `privacy_consent_log_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `privacy_consent_log`
--

LOCK TABLES `privacy_consent_log` WRITE;
/*!40000 ALTER TABLE `privacy_consent_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `privacy_consent_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reminder`
--

DROP TABLE IF EXISTS `reminder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reminder` (
  `reminder_id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) DEFAULT NULL,
  `reminder_type` varchar(50) NOT NULL DEFAULT 'Immunization',
  `title` varchar(100) NOT NULL,
  `message` text DEFAULT NULL,
  `scheduled_for` date NOT NULL,
  `notification_method` varchar(20) NOT NULL DEFAULT 'in_app',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `delivery_note` text DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`reminder_id`),
  KEY `patient_id` (`patient_id`),
  CONSTRAINT `reminder_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reminder`
--

LOCK TABLES `reminder` WRITE;
/*!40000 ALTER TABLE `reminder` DISABLE KEYS */;
/*!40000 ALTER TABLE `reminder` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_encounter`
--

DROP TABLE IF EXISTS `service_encounter`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_encounter` (
  `encounter_id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `nature_of_visit` varchar(100) DEFAULT NULL,
  `date_submitted` date DEFAULT NULL,
  `overall_status` enum('Pending','In Progress','Completed','Cancelled') DEFAULT 'Pending',
  `encounter_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`encounter_id`),
  KEY `idx_encounter_patient` (`patient_id`),
  KEY `idx_encounter_date` (`date_submitted`),
  CONSTRAINT `service_encounter_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patient` (`patient_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_encounter`
--

LOCK TABLES `service_encounter` WRITE;
/*!40000 ALTER TABLE `service_encounter` DISABLE KEYS */;
INSERT INTO `service_encounter` VALUES (13,5,'Family Planning','2026-05-31','In Progress',NULL,'2026-05-31 19:16:23','2026-05-31 19:16:23'),(14,2,'Check-up','2026-05-31','Pending',NULL,'2026-05-31 19:33:39','2026-05-31 19:33:39'),(15,3,'Check-up','2026-06-01','In Progress',NULL,'2026-06-01 02:25:13','2026-06-01 02:25:13'),(16,3,'Follow-up','2026-06-01','Pending',NULL,'2026-06-01 02:25:50','2026-06-01 02:25:50'),(17,6,'Follow-up','2026-06-01','Pending',NULL,'2026-06-01 02:26:01','2026-06-01 02:26:01');
/*!40000 ALTER TABLE `service_encounter` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_program`
--

DROP TABLE IF EXISTS `service_program`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_program` (
  `program_id` int(11) NOT NULL AUTO_INCREMENT,
  `encounter_detail_id` int(11) NOT NULL,
  `program_type` enum('NIP','Prenatal','FP') NOT NULL,
  `fp_method_accepted` varchar(50) DEFAULT NULL,
  `nip_vaccine_dose` varchar(100) DEFAULT NULL,
  `feeding_type` enum('EBF','IBF','Mixed') DEFAULT 'EBF',
  `obstetric_g_p` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`program_id`),
  KEY `idx_program_detail` (`encounter_detail_id`),
  CONSTRAINT `service_program_ibfk_1` FOREIGN KEY (`encounter_detail_id`) REFERENCES `encounter_detail` (`encounter_detail_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_program`
--

LOCK TABLES `service_program` WRITE;
/*!40000 ALTER TABLE `service_program` DISABLE KEYS */;
/*!40000 ALTER TABLE `service_program` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_logs`
--

DROP TABLE IF EXISTS `system_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_created` (`created_at`),
  CONSTRAINT `system_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_logs`
--

LOCK TABLES `system_logs` WRITE;
/*!40000 ALTER TABLE `system_logs` DISABLE KEYS */;
INSERT INTO `system_logs` VALUES (1,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"completed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"completed\",\"old_logs\":\"completed\",\"optimize\":\"14 rows returned\"}','::1','2026-05-21 08:26:55'),(2,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"completed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"completed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-24 16:05:44'),(3,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"completed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"completed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-24 16:07:48'),(4,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"completed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"completed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-24 16:16:52'),(5,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"completed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"completed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-24 17:13:01'),(6,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"completed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"completed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-24 17:27:53'),(7,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"completed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"completed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-24 17:53:23'),(8,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"failed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"failed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-27 16:48:12'),(9,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"failed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"failed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-27 16:48:19'),(10,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"failed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"failed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-27 16:48:22'),(11,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"failed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"failed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-27 18:07:00'),(12,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"failed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"failed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-27 18:07:13'),(13,NULL,'Auto Maintenance Run','system',NULL,'{\"orphaned_details\":\"failed\",\"orphaned_programs\":\"completed\",\"orphaned_vitals\":\"failed\",\"old_logs\":\"completed\",\"optimize\":\"12 rows returned\"}','::1','2026-05-27 18:07:14'),(14,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-05-31 11:46:03'),(15,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-05-31 17:56:27'),(16,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-05-31 18:06:06'),(17,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-05-31 18:09:52'),(18,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-05-31 18:12:05'),(19,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-05-31 18:13:55'),(20,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-05-31 19:38:14'),(21,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-06-01 01:36:33'),(22,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-06-01 02:19:36'),(23,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-06-01 02:21:06'),(24,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-06-01 04:43:02'),(25,NULL,'login','users',NULL,'User \'admin\' logged in successfully','::1','2026-06-10 12:04:53');
/*!40000 ALTER TABLE `system_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','nurse','doctor','patient') DEFAULT 'patient',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_username` (`username`),
  KEY `idx_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','admin@healthsystem.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',1,NULL,'2026-05-19 14:04:16','2026-05-19 14:04:16');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vitals`
--

DROP TABLE IF EXISTS `vitals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vitals` (
  `vitals_id` int(11) NOT NULL AUTO_INCREMENT,
  `encounter_id` int(11) NOT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `height_cm` decimal(5,2) DEFAULT NULL,
  `bmi` decimal(4,2) DEFAULT NULL,
  `blood_pressure` varchar(20) DEFAULT NULL,
  `heart_rate` int(11) DEFAULT NULL,
  `temp_celsius` decimal(4,2) DEFAULT NULL,
  `muac_cm` decimal(4,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`vitals_id`),
  KEY `idx_vitals_encounter` (`encounter_id`),
  CONSTRAINT `vitals_ibfk_1` FOREIGN KEY (`encounter_id`) REFERENCES `service_encounter` (`encounter_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vitals`
--

LOCK TABLES `vitals` WRITE;
/*!40000 ALTER TABLE `vitals` DISABLE KEYS */;
/*!40000 ALTER TABLE `vitals` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-06-10 21:11:18
