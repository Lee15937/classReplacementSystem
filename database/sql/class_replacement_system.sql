-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: class_replacement_system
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
-- Current Database: `class_replacement_system`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `class_replacement_system` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `class_replacement_system`;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('class_replacement_management_system_cache_5c785c036466adea360111aa28563bfd556b5fba','i:2;',1796897232),('class_replacement_management_system_cache_5c785c036466adea360111aa28563bfd556b5fba:timer','i:1796897232;',1796897232);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `class_groups`
--

DROP TABLE IF EXISTS `class_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_groups` (
  `classGroupId` varchar(20) NOT NULL,
  `groupCode` varchar(30) NOT NULL,
  `courseId` varchar(20) NOT NULL,
  `year` smallint(5) unsigned NOT NULL DEFAULT 2026,
  `semester` tinyint(3) unsigned NOT NULL DEFAULT 2,
  `capacity` smallint(5) unsigned NOT NULL DEFAULT 30,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`classGroupId`),
  UNIQUE KEY `class_groups_groupcode_unique` (`groupCode`),
  KEY `class_groups_courseid_foreign` (`courseId`),
  CONSTRAINT `class_groups_courseid_foreign` FOREIGN KEY (`courseId`) REFERENCES `courses` (`courseId`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `class_groups`
--

LOCK TABLES `class_groups` WRITE;
/*!40000 ALTER TABLE `class_groups` DISABLE KEYS */;
INSERT INTO `class_groups` VALUES ('CG0001','RSD3S2G5','C0001',2026,2,30,'active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CG0002','RSD3S2G1','C0001',2026,2,30,'active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CG0003','RIS3S2G2','C0002',2026,2,25,'active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CG0004','RSW3S2G1','C0003',2026,2,30,'active','2026-12-09 05:29:58','2026-12-09 05:29:58');
/*!40000 ALTER TABLE `class_groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `course_enrollments`
--

DROP TABLE IF EXISTS `course_enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_enrollments` (
  `enrollmentId` varchar(20) NOT NULL,
  `userId` varchar(20) NOT NULL,
  `courseId` varchar(20) NOT NULL,
  `classGroupId` varchar(20) DEFAULT NULL,
  `year` smallint(5) unsigned NOT NULL DEFAULT 2026,
  `semester` tinyint(3) unsigned NOT NULL DEFAULT 2,
  `status` enum('active','completed','dropped') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`enrollmentId`),
  UNIQUE KEY `uq_student_course_term` (`userId`,`courseId`,`year`,`semester`),
  KEY `course_enrollments_courseid_foreign` (`courseId`),
  KEY `course_enrollments_classgroupid_foreign` (`classGroupId`),
  CONSTRAINT `course_enrollments_classgroupid_foreign` FOREIGN KEY (`classGroupId`) REFERENCES `class_groups` (`classGroupId`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `course_enrollments_courseid_foreign` FOREIGN KEY (`courseId`) REFERENCES `courses` (`courseId`) ON UPDATE CASCADE,
  CONSTRAINT `course_enrollments_userid_foreign` FOREIGN KEY (`userId`) REFERENCES `users` (`userId`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `course_enrollments`
--

LOCK TABLES `course_enrollments` WRITE;
/*!40000 ALTER TABLE `course_enrollments` DISABLE KEYS */;
INSERT INTO `course_enrollments` VALUES ('CE0001','U0005','C0001','CG0001',2026,2,'active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CE0002','U0006','C0001','CG0001',2026,2,'active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CE0003','U0007','C0001','CG0001',2026,2,'active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CE0004','U0008','C0002','CG0003',2026,2,'active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CE0005','U0009','C0003','CG0004',2026,2,'active','2026-12-09 05:29:58','2026-12-09 05:29:58');
/*!40000 ALTER TABLE `course_enrollments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `course_subjects`
--

DROP TABLE IF EXISTS `course_subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_subjects` (
  `courseSubjectId` varchar(20) NOT NULL,
  `courseId` varchar(20) NOT NULL,
  `subjectId` varchar(20) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`courseSubjectId`),
  UNIQUE KEY `uq_course_subject_pair` (`courseId`,`subjectId`),
  KEY `course_subjects_subjectid_foreign` (`subjectId`),
  CONSTRAINT `course_subjects_courseid_foreign` FOREIGN KEY (`courseId`) REFERENCES `courses` (`courseId`) ON UPDATE CASCADE,
  CONSTRAINT `course_subjects_subjectid_foreign` FOREIGN KEY (`subjectId`) REFERENCES `subjects` (`subjectId`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `course_subjects`
--

LOCK TABLES `course_subjects` WRITE;
/*!40000 ALTER TABLE `course_subjects` DISABLE KEYS */;
INSERT INTO `course_subjects` VALUES ('CS0001','C0001','S0001','2026-12-09 05:29:58','2026-12-10 01:39:40'),('CS0002','C0001','S0002','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CS0003','C0001','S0003','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CS0004','C0001','S0006','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CS0005','C0002','S0001','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CS0006','C0002','S0004','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CS0007','C0003','S0002','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CS0008','C0003','S0005','2026-12-09 05:29:58','2026-12-09 05:29:58'),('CS0009','C0004','S0004','2026-12-09 05:29:58','2026-12-09 05:29:58');
/*!40000 ALTER TABLE `course_subjects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courses`
--

DROP TABLE IF EXISTS `courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `courses` (
  `courseId` varchar(20) NOT NULL,
  `courseCode` varchar(20) NOT NULL,
  `courseName` varchar(150) NOT NULL,
  `faculty` varchar(100) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`courseId`),
  UNIQUE KEY `courses_coursecode_unique` (`courseCode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courses`
--

LOCK TABLES `courses` WRITE;
/*!40000 ALTER TABLE `courses` DISABLE KEYS */;
INSERT INTO `courses` VALUES ('C0001','RSD','Bachelor of Information Technology (Honours) in Software Systems Development','Faculty of Computing and Information Technology (FOCS)','active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('C0002','RIS','Bachelor of Information Systems (Honours) in Enterprise Information Systems','Faculty of Computing and Information Technology (FOCS)','active','2026-12-09 05:29:58','2026-12-10 01:19:23'),('C0003','RSW','Bachelor of Software Engineering (Honours)','Faculty of Computing and Information Technology (FOCS)','active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('C0004','RDS','Bachelor of Computer Science (Honours) in Data Science','Faculty of Computing and Information Technology (FOCS)','active','2026-12-09 05:29:58','2026-12-10 01:23:00'),('C0005','RAC','Bachelor of Accounting (Honours)','Faculty of Accountancy, Finance and Business (FAFB)','inactive','2026-12-09 05:29:58','2026-12-10 01:22:17');
/*!40000 ALTER TABLE `courses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_01_164538_create_personal_access_tokens_table',1),(5,'2026_12_02_000001_create_courses_table',1),(6,'2026_12_02_000002_create_subjects_table',1),(7,'2026_12_02_000003_create_course_subjects_table',1),(8,'2026_12_02_000004_create_class_groups_table',1),(9,'2026_12_02_000005_create_course_enrollments_table',1),(10,'2026_12_02_000006_create_venues_table',1),(11,'2026_12_02_000007_create_timetables_table',1),(12,'2026_12_02_000008_create_replacements_table',1),(13,'2026_12_02_000009_create_venue_allocations_table',1),(14,'2026_12_02_000010_create_replacement_appeals_table',1),(15,'2026_12_02_000011_extend_replacements_for_venue_requests',1),(16,'2026_12_02_000012_create_replacement_appeal_audits_table',1),(17,'2026_12_02_000013_create_notifications_table',1),(18,'2026_12_02_000014_create_replacement_rosters_table',1),(19,'2026_12_09_082916_add_maintenance_reason_to_venues_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` varchar(20) NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` varchar(36) NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `replacement_appeal_audits`
--

DROP TABLE IF EXISTS `replacement_appeal_audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `replacement_appeal_audits` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appealId` varchar(20) NOT NULL,
  `actorId` varchar(20) DEFAULT NULL,
  `event` varchar(30) NOT NULL,
  `oldStatus` varchar(20) DEFAULT NULL,
  `newStatus` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `replacement_appeal_audits_appealid_foreign` (`appealId`),
  KEY `replacement_appeal_audits_actorid_foreign` (`actorId`),
  CONSTRAINT `replacement_appeal_audits_actorid_foreign` FOREIGN KEY (`actorId`) REFERENCES `users` (`userId`) ON DELETE SET NULL,
  CONSTRAINT `replacement_appeal_audits_appealid_foreign` FOREIGN KEY (`appealId`) REFERENCES `replacement_appeals` (`appealId`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `replacement_appeal_audits`
--

LOCK TABLES `replacement_appeal_audits` WRITE;
/*!40000 ALTER TABLE `replacement_appeal_audits` DISABLE KEYS */;
/*!40000 ALTER TABLE `replacement_appeal_audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `replacement_appeals`
--

DROP TABLE IF EXISTS `replacement_appeals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `replacement_appeals` (
  `appealId` varchar(20) NOT NULL,
  `replacementId` varchar(20) NOT NULL,
  `studentId` varchar(20) NOT NULL,
  `reason` text NOT NULL,
  `appealType` enum('clash','medical') DEFAULT NULL,
  `evidencePath` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `adminRemarks` text DEFAULT NULL,
  `reviewedBy` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`appealId`),
  UNIQUE KEY `uq_replacement_appeal_student` (`replacementId`,`studentId`),
  KEY `replacement_appeals_studentid_foreign` (`studentId`),
  KEY `replacement_appeals_reviewedby_foreign` (`reviewedBy`),
  CONSTRAINT `replacement_appeals_replacementid_foreign` FOREIGN KEY (`replacementId`) REFERENCES `replacements` (`replacementId`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `replacement_appeals_reviewedby_foreign` FOREIGN KEY (`reviewedBy`) REFERENCES `users` (`userId`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `replacement_appeals_studentid_foreign` FOREIGN KEY (`studentId`) REFERENCES `users` (`userId`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `replacement_appeals`
--

LOCK TABLES `replacement_appeals` WRITE;
/*!40000 ALTER TABLE `replacement_appeals` DISABLE KEYS */;
INSERT INTO `replacement_appeals` VALUES ('RA0001','R0001','U0005','Clashes with elective consultation session on Friday afternoon.',NULL,NULL,'pending',NULL,NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58');
/*!40000 ALTER TABLE `replacement_appeals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `replacement_rosters`
--

DROP TABLE IF EXISTS `replacement_rosters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `replacement_rosters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `replacementId` varchar(20) NOT NULL,
  `studentId` varchar(20) NOT NULL,
  `appealId` varchar(20) DEFAULT NULL,
  `status` enum('assigned','excused') NOT NULL DEFAULT 'assigned',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_replacement_roster_student` (`replacementId`,`studentId`),
  KEY `replacement_rosters_studentid_foreign` (`studentId`),
  CONSTRAINT `replacement_rosters_replacementid_foreign` FOREIGN KEY (`replacementId`) REFERENCES `replacements` (`replacementId`) ON DELETE CASCADE,
  CONSTRAINT `replacement_rosters_studentid_foreign` FOREIGN KEY (`studentId`) REFERENCES `users` (`userId`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `replacement_rosters`
--

LOCK TABLES `replacement_rosters` WRITE;
/*!40000 ALTER TABLE `replacement_rosters` DISABLE KEYS */;
/*!40000 ALTER TABLE `replacement_rosters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `replacements`
--

DROP TABLE IF EXISTS `replacements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `replacements` (
  `replacementId` varchar(20) NOT NULL,
  `timetableId` varchar(20) NOT NULL,
  `requestedBy` varchar(20) NOT NULL,
  `requestedVenueId` varchar(20) DEFAULT NULL,
  `originalDate` date NOT NULL,
  `replacementDate` date NOT NULL,
  `startTime` time NOT NULL,
  `endTime` time NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `headcount` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`replacementId`),
  KEY `replacements_timetableid_foreign` (`timetableId`),
  KEY `replacements_requestedby_foreign` (`requestedBy`),
  KEY `replacements_requestedvenueid_foreign` (`requestedVenueId`),
  CONSTRAINT `replacements_requestedby_foreign` FOREIGN KEY (`requestedBy`) REFERENCES `users` (`userId`) ON UPDATE CASCADE,
  CONSTRAINT `replacements_requestedvenueid_foreign` FOREIGN KEY (`requestedVenueId`) REFERENCES `venues` (`venueId`) ON DELETE SET NULL,
  CONSTRAINT `replacements_timetableid_foreign` FOREIGN KEY (`timetableId`) REFERENCES `timetables` (`timetableId`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `replacements`
--

LOCK TABLES `replacements` WRITE;
/*!40000 ALTER TABLE `replacements` DISABLE KEYS */;
INSERT INTO `replacements` VALUES ('R0001','T0001','U0002',NULL,'2026-12-07','2026-12-11','14:00:00','16:00:00','Public holiday class replacement for BMIT3173 Lecture','approved','2026-12-09 05:29:58','2026-12-09 05:29:58',0);
/*!40000 ALTER TABLE `replacements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` varchar(20) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('fA2eV4HvsgV0SDWtHUsGz43pUIRDarQvLmJFa4ja',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiQjAwSlN1Smx0Y00xNllLY2F0RUc0a3ZVTGJmMGxoUmxEQVVDYzB2YiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1796897165),('g1vbxQXtWcHzZefIXsXdHzV78pVAcuIYYxp2tRkR',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','YTo0OntzOjY6Il90b2tlbiI7czo0MDoidHZQaDgzQlFwRmcwOE5xM2w5NEE0Rm9OQUpLcmJrSEFHTWUyYnd4diI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0MDoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2FkbWluL3JlcGxhY2VtZW50cyI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQwOiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvYWRtaW4vcmVwbGFjZW1lbnRzIjtzOjU6InJvdXRlIjtzOjI0OiJhZG1pbi5yZXBsYWNlbWVudHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1796897165),('pLEk1rlcpY6CA3goDAmQX5ECssbDoxheqAa78tKI',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoienlTVW5JblM2eTY2OEhRUEhwc2pDR2x2bzJmUWtuYmpUSVpLNWFkZSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fX0=',1796897185),('WKT66s6TWsbrLKN7vhFq6uydRUcogYWSugA2kNGI','U0001','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiSkEwNXl5SHVrZndDWURKc1ZYR2F1SzF0bHMyUmZEMDFGNHVXUlh5YSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzU6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9hcHBlYWxzIjtzOjU6InJvdXRlIjtzOjE5OiJhZG1pbi5hcHBlYWxzLmluZGV4Ijt9czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO3M6NToiVTAwMDEiO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiIxZjNmYzBlMTY0Y2RmNzMzZTNhZWMxNjUxZTk3Y2M5MjJlNTg0N2ZhMTM4NDIxMGI3YWYyMDc5ODM1NzFlN2Q1Ijt9',1796897032);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subjects`
--

DROP TABLE IF EXISTS `subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subjects` (
  `subjectId` varchar(20) NOT NULL,
  `subjectCode` varchar(20) NOT NULL,
  `subjectName` varchar(150) NOT NULL,
  `creditHours` tinyint(3) unsigned NOT NULL DEFAULT 3,
  `category` enum('Core','General','Elective') NOT NULL DEFAULT 'Core',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`subjectId`),
  UNIQUE KEY `subjects_subjectcode_unique` (`subjectCode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subjects`
--

LOCK TABLES `subjects` WRITE;
/*!40000 ALTER TABLE `subjects` DISABLE KEYS */;
INSERT INTO `subjects` VALUES ('S0001','BMIT3173','Integrative Programming',3,'Core','active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('S0002','BMSE3343','Agile Software Development',3,'Core','active','2026-12-09 05:29:58','2026-12-10 01:48:10'),('S0003','BACS2023','Object-Oriented Programming',3,'Core','active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('S0004','BAIT3003','Data Warehousing and Distributed Database Systems',3,'Elective','active','2026-12-09 05:29:58','2026-12-09 05:29:58'),('S0005','BACS2063','Data Structures and Algorithms',3,'Core','active','2026-12-09 05:29:58','2026-12-10 01:53:50'),('S0006','MPU3193','Philosophy and Current Issues',3,'General','active','2026-12-09 05:29:58','2026-12-09 05:29:58');
/*!40000 ALTER TABLE `subjects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `timetables`
--

DROP TABLE IF EXISTS `timetables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timetables` (
  `timetableId` varchar(20) NOT NULL,
  `courseSubjectId` varchar(20) NOT NULL,
  `classGroupId` varchar(20) NOT NULL,
  `lecturerId` varchar(20) NOT NULL,
  `venueId` varchar(20) DEFAULT NULL,
  `dayOfWeek` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  `startTime` time NOT NULL,
  `endTime` time NOT NULL,
  `sessionType` enum('Lecture','Practical','Tutorial') NOT NULL DEFAULT 'Lecture',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`timetableId`),
  KEY `timetables_coursesubjectid_foreign` (`courseSubjectId`),
  KEY `timetables_classgroupid_foreign` (`classGroupId`),
  KEY `timetables_lecturerid_foreign` (`lecturerId`),
  KEY `timetables_venueid_foreign` (`venueId`),
  CONSTRAINT `timetables_classgroupid_foreign` FOREIGN KEY (`classGroupId`) REFERENCES `class_groups` (`classGroupId`) ON UPDATE CASCADE,
  CONSTRAINT `timetables_coursesubjectid_foreign` FOREIGN KEY (`courseSubjectId`) REFERENCES `course_subjects` (`courseSubjectId`) ON UPDATE CASCADE,
  CONSTRAINT `timetables_lecturerid_foreign` FOREIGN KEY (`lecturerId`) REFERENCES `users` (`userId`) ON UPDATE CASCADE,
  CONSTRAINT `timetables_venueid_foreign` FOREIGN KEY (`venueId`) REFERENCES `venues` (`venueId`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `timetables`
--

LOCK TABLES `timetables` WRITE;
/*!40000 ALTER TABLE `timetables` DISABLE KEYS */;
INSERT INTO `timetables` VALUES ('T0001','CS0001','CG0001','U0002','V0001','Monday','09:00:00','11:00:00','Lecture','2026-12-09 05:29:58','2026-12-09 05:29:58'),('T0002','CS0001','CG0001','U0002','V0002','Wednesday','14:00:00','16:00:00','Practical','2026-12-09 05:29:58','2026-12-09 05:29:58'),('T0003','CS0002','CG0001','U0003','V0003','Tuesday','10:00:00','12:00:00','Tutorial','2026-12-09 05:29:58','2026-12-09 05:29:58'),('T0004','CS0005','CG0003','U0002','V0002','Thursday','09:00:00','11:00:00','Practical','2026-12-09 05:29:58','2026-12-09 05:29:58'),('T0005','CS0007','CG0004','U0004','V0001','Friday','11:00:00','13:00:00','Lecture','2026-12-09 05:29:58','2026-12-09 05:29:58');
/*!40000 ALTER TABLE `timetables` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `userId` varchar(20) NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','lecturer','student') NOT NULL DEFAULT 'student',
  `phone` varchar(30) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `failed_login_attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`userId`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('U0001','Ali','admin@tarumt.edu.my',NULL,'$2y$12$ymFoQCywO7V1mF8RITG3/.9r/MVlupiAyodsLuL9Lsq6OruHaxoQq','admin','03-41450123','FOCS Office','active',0,NULL,NULL,'2026-12-09 05:29:58','2026-12-09 05:51:20'),('U0002','TanMeiMei','tanml@tarumt.edu.my',NULL,'$2y$12$ymFoQCywO7V1mF8RITG3/.9r/MVlupiAyodsLuL9Lsq6OruHaxoQq','lecturer','012-3456781','Department of Software Engineering','active',0,NULL,NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58'),('U0003','Mr. Chong Kah Seng','chongks@tarumt.edu.my',NULL,'$2y$12$ymFoQCywO7V1mF8RITG3/.9r/MVlupiAyodsLuL9Lsq6OruHaxoQq','lecturer','012-3456782','Department of Information Systems','active',0,NULL,NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58'),('U0004','Dr. Nurul Aisyah binti Razak','aisyah@tarumt.edu.my',NULL,'$2y$12$ymFoQCywO7V1mF8RITG3/.9r/MVlupiAyodsLuL9Lsq6OruHaxoQq','lecturer','012-3456783','Department of Data Science','active',0,NULL,NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58'),('U0005','Ko Soon Lee','kosl-wm23@student.tarc.edu.my',NULL,'$2y$12$lOsy52nPd8OaZp.a4.zw8O9OuwoX7FMXd2TTTdEJmT5TkC1YzdooC','student','011-22334455','FOCS','active',0,NULL,'QtwQ0ZAlUpAViBmQ9HgBwUplTnrQJxgyp9BW1kyatpWeoBBs1gWB377kCcf9','2026-12-09 05:29:58','2026-12-09 23:23:01'),('U0006','Edison Wong Ka Wang','edisonwkw@student.tarumt.edu.my',NULL,'$2y$12$ymFoQCywO7V1mF8RITG3/.9r/MVlupiAyodsLuL9Lsq6OruHaxoQq','student','011-22334456','FOCS','active',0,NULL,NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58'),('U0007','Choi Kah Wai','choikw@student.tarumt.edu.my',NULL,'$2y$12$ymFoQCywO7V1mF8RITG3/.9r/MVlupiAyodsLuL9Lsq6OruHaxoQq','student','011-22334457','FOCS','active',0,NULL,NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58'),('U0008','Gan Jue Yu','ganjy@student.tarumt.edu.my',NULL,'$2y$12$ymFoQCywO7V1mF8RITG3/.9r/MVlupiAyodsLuL9Lsq6OruHaxoQq','student','011-22334458','FOCS','active',0,NULL,NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58'),('U0009','Lee Mee Liang','leeml@student.tarumt.edu.my',NULL,'$2y$12$ymFoQCywO7V1mF8RITG3/.9r/MVlupiAyodsLuL9Lsq6OruHaxoQq','student','011-22334459','FOCS','active',0,NULL,NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `venue_allocations`
--

DROP TABLE IF EXISTS `venue_allocations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `venue_allocations` (
  `allocationId` varchar(20) NOT NULL,
  `replacementId` varchar(20) NOT NULL,
  `venueId` varchar(20) NOT NULL,
  `allocationDate` date NOT NULL,
  `startTime` time NOT NULL,
  `endTime` time NOT NULL,
  `addons` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`addons`)),
  `status` enum('locked','released') NOT NULL DEFAULT 'locked',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`allocationId`),
  UNIQUE KEY `venue_allocations_replacementid_unique` (`replacementId`),
  KEY `venue_allocations_venueid_foreign` (`venueId`),
  CONSTRAINT `venue_allocations_replacementid_foreign` FOREIGN KEY (`replacementId`) REFERENCES `replacements` (`replacementId`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `venue_allocations_venueid_foreign` FOREIGN KEY (`venueId`) REFERENCES `venues` (`venueId`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `venue_allocations`
--

LOCK TABLES `venue_allocations` WRITE;
/*!40000 ALTER TABLE `venue_allocations` DISABLE KEYS */;
INSERT INTO `venue_allocations` VALUES ('VA0001','R0001','V0002','2026-12-11','14:00:00','16:00:00','[\"ProjectorAddon\",\"LabSoftwareAddon\"]','locked','2026-12-09 05:29:58','2026-12-09 05:29:58');
/*!40000 ALTER TABLE `venue_allocations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `venues`
--

DROP TABLE IF EXISTS `venues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `venues` (
  `venueId` varchar(20) NOT NULL,
  `venueCode` varchar(20) NOT NULL,
  `venueName` varchar(120) NOT NULL,
  `venueType` enum('Lecture Hall','Computer Lab','Tutorial Room') NOT NULL DEFAULT 'Tutorial Room',
  `block` varchar(30) NOT NULL,
  `capacity` smallint(5) unsigned NOT NULL DEFAULT 40,
  `amenities` text DEFAULT NULL,
  `status` enum('available','maintenance','inactive') NOT NULL DEFAULT 'available',
  `maintenanceReason` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`venueId`),
  UNIQUE KEY `venues_venuecode_unique` (`venueCode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `venues`
--

LOCK TABLES `venues` WRITE;
/*!40000 ALTER TABLE `venues` DISABLE KEYS */;
INSERT INTO `venues` VALUES ('V0001','DKABA','Dewan Kuliah A (Block A)','Lecture Hall','Block A',150,'Dual Projector, PA System, Air Conditioning, Recording Camera','available',NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58'),('V0002','B201','FOCS Software Engineering Lab 1','Computer Lab','Block B',40,'40 Workstations, Projector, XAMPP/Laravel Stack, Whiteboard','available',NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58'),('V0003','B205','FOCS Tutorial Room 205','Tutorial Room','Block B',35,'Projector, Whiteboard, Air Conditioning','available',NULL,'2026-12-09 05:29:58','2026-12-09 05:29:58'),('V0004','M102','Block M Computer Lab 2','Computer Lab','Block M',35,'35 Workstations, Dual Monitors, Projector','maintenance','20 chair already broken and the side aircons is not cool need refill the gas','2026-12-09 05:29:58','2026-12-09 05:36:22');
/*!40000 ALTER TABLE `venues` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'class_replacement_system'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-10 18:09:57
