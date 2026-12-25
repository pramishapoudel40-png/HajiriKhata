-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: attendance_db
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
-- Current Database: `attendance_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `attendance_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `attendance_db`;

--
-- Table structure for table `attendance`
--

DROP TABLE IF EXISTS `attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `time_slot` varchar(50) NOT NULL DEFAULT '09:00 AM - 10:00 AM',
  `status` enum('Present','Absent','Late') NOT NULL DEFAULT 'Present',
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_attendance_entry` (`student_id`,`subject_id`,`attendance_date`,`time_slot`),
  KEY `idx_date_subject` (`attendance_date`,`subject_id`),
  KEY `idx_student_subject` (`student_id`,`subject_id`),
  KEY `idx_teacher_date` (`teacher_id`,`attendance_date`),
  KEY `subject_id` (`subject_id`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance`
--

LOCK TABLES `attendance` WRITE;
/*!40000 ALTER TABLE `attendance` DISABLE KEYS */;
INSERT INTO `attendance` VALUES (1,4,1,2,'2026-08-20','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(2,5,1,2,'2026-08-20','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(3,6,1,2,'2026-08-20','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(4,7,1,2,'2026-08-20','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(5,8,1,2,'2026-08-20','09:00 AM - 10:00 AM','Absent','Uninformed leave','2026-08-31 07:21:02','2026-08-31 07:21:02'),(6,4,1,2,'2026-08-22','09:00 AM - 10:00 AM','Present','Active participation','2026-08-31 07:21:02','2026-08-31 07:21:02'),(7,5,1,2,'2026-08-22','09:00 AM - 10:00 AM','Late','Late by 10 mins','2026-08-31 07:21:02','2026-08-31 07:21:02'),(8,6,1,2,'2026-08-22','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(9,7,1,2,'2026-08-22','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(10,8,1,2,'2026-08-22','09:00 AM - 10:00 AM','Absent','Medical reason','2026-08-31 07:21:02','2026-08-31 07:21:02'),(11,4,1,2,'2026-08-24','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(12,5,1,2,'2026-08-24','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(13,6,1,2,'2026-08-24','09:00 AM - 10:00 AM','Absent','Family emergency','2026-08-31 07:21:02','2026-08-31 07:21:02'),(14,7,1,2,'2026-08-24','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(15,8,1,2,'2026-08-24','09:00 AM - 10:00 AM','Absent','Absent without notice','2026-08-31 07:21:02','2026-08-31 07:21:02'),(16,4,1,2,'2026-08-26','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(17,5,1,2,'2026-08-26','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(18,6,1,2,'2026-08-26','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(19,7,1,2,'2026-08-26','09:00 AM - 10:00 AM','Late','Late by 5 mins','2026-08-31 07:21:02','2026-08-31 07:21:02'),(20,8,1,2,'2026-08-26','09:00 AM - 10:00 AM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(21,4,2,3,'2026-08-21','11:00 AM - 12:00 PM','Present','Lab work completed','2026-08-31 07:21:02','2026-08-31 07:21:02'),(22,5,2,3,'2026-08-21','11:00 AM - 12:00 PM','Present','Lab work completed','2026-08-31 07:21:02','2026-08-31 07:21:02'),(23,6,2,3,'2026-08-21','11:00 AM - 12:00 PM','Present','Lab work completed','2026-08-31 07:21:02','2026-08-31 07:21:02'),(24,7,2,3,'2026-08-21','11:00 AM - 12:00 PM','Present','Lab work completed','2026-08-31 07:21:02','2026-08-31 07:21:02'),(25,8,2,3,'2026-08-21','11:00 AM - 12:00 PM','Absent','Absent','2026-08-31 07:21:02','2026-08-31 07:21:02'),(26,4,2,3,'2026-08-25','11:00 AM - 12:00 PM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(27,5,2,3,'2026-08-25','11:00 AM - 12:00 PM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(28,6,2,3,'2026-08-25','11:00 AM - 12:00 PM','Present','On time','2026-08-31 07:21:02','2026-08-31 07:21:02'),(29,7,2,3,'2026-08-25','11:00 AM - 12:00 PM','Absent','Sick leave','2026-08-31 07:21:02','2026-08-31 07:21:02'),(30,8,2,3,'2026-08-25','11:00 AM - 12:00 PM','Late','Late by 15 mins','2026-08-31 07:21:02','2026-08-31 07:21:02'),(31,4,1,2,'2026-12-14','09:00 AM - 10:00 AM','Present','','2026-12-22 07:23:18','2026-12-22 07:23:18'),(32,5,1,2,'2026-12-14','09:00 AM - 10:00 AM','Present','','2026-12-22 07:23:18','2026-12-22 07:23:18'),(33,6,1,2,'2026-12-14','09:00 AM - 10:00 AM','Present','','2026-12-22 07:23:18','2026-12-22 07:23:18'),(34,7,1,2,'2026-12-14','09:00 AM - 10:00 AM','Present','','2026-12-22 07:23:18','2026-12-22 07:23:18'),(35,8,1,2,'2026-12-14','09:00 AM - 10:00 AM','Present','','2026-12-22 07:23:18','2026-12-22 07:23:18'),(36,4,1,2,'2026-12-09','09:00 AM - 10:00 AM','Present','','2026-12-22 07:23:36','2026-12-22 07:23:36'),(37,5,1,2,'2026-12-09','09:00 AM - 10:00 AM','Present','','2026-12-22 07:23:36','2026-12-22 07:23:36'),(38,6,1,2,'2026-12-09','09:00 AM - 10:00 AM','Present','','2026-12-22 07:23:36','2026-12-22 07:23:36'),(39,7,1,2,'2026-12-09','09:00 AM - 10:00 AM','Present','','2026-12-22 07:23:36','2026-12-22 07:23:36'),(40,8,1,2,'2026-12-09','09:00 AM - 10:00 AM','Present','','2026-12-22 07:23:36','2026-12-22 07:23:36'),(41,4,1,2,'2026-12-24','09:00 AM - 10:00 AM','Late','','2026-12-24 08:06:16','2026-12-24 09:49:09'),(42,5,1,2,'2026-12-24','09:00 AM - 10:00 AM','Present','','2026-12-24 08:06:16','2026-12-24 09:49:09'),(43,6,1,2,'2026-12-24','09:00 AM - 10:00 AM','Absent','','2026-12-24 08:06:16','2026-12-24 09:49:09'),(44,7,1,2,'2026-12-24','09:00 AM - 10:00 AM','Present','','2026-12-24 08:06:16','2026-12-24 09:49:09'),(45,8,1,2,'2026-12-24','09:00 AM - 10:00 AM','Present','','2026-12-24 08:06:16','2026-12-24 09:49:09');
/*!40000 ALTER TABLE `attendance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'Department of Education','CSE','2026-08-31 07:21:02'),(2,'Department of IT','IT','2026-08-31 07:21:02'),(3,'Department of Management','ECE','2026-08-31 07:21:02');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `semesters`
--

DROP TABLE IF EXISTS `semesters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `semesters` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `code` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `semesters`
--

LOCK TABLES `semesters` WRITE;
/*!40000 ALTER TABLE `semesters` DISABLE KEYS */;
INSERT INTO `semesters` VALUES (1,'First Semester','SEM-1','2026-08-31 07:21:02'),(2,'Second Semester','SEM-2','2026-08-31 07:21:02'),(3,'Third Semester','SEM-3','2026-08-31 07:21:02'),(4,'Fourth Semester','SEM-4','2026-08-31 07:21:02');
/*!40000 ALTER TABLE `semesters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subject_student`
--

DROP TABLE IF EXISTS `subject_student`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subject_student` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_subject_student` (`subject_id`,`student_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `subject_student_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subject_student_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subject_student`
--

LOCK TABLES `subject_student` WRITE;
/*!40000 ALTER TABLE `subject_student` DISABLE KEYS */;
INSERT INTO `subject_student` VALUES (1,1,4,'2026-08-31 07:21:02'),(2,1,5,'2026-08-31 07:21:02'),(3,1,6,'2026-08-31 07:21:02'),(4,1,7,'2026-08-31 07:21:02'),(5,1,8,'2026-08-31 07:21:02'),(6,2,4,'2026-08-31 07:21:02'),(7,2,5,'2026-08-31 07:21:02'),(8,2,6,'2026-08-31 07:21:02'),(9,2,7,'2026-08-31 07:21:02'),(10,2,8,'2026-08-31 07:21:02');
/*!40000 ALTER TABLE `subject_student` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subject_teacher`
--

DROP TABLE IF EXISTS `subject_teacher`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subject_teacher` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_subject_teacher` (`subject_id`,`teacher_id`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `subject_teacher_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subject_teacher_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subject_teacher`
--

LOCK TABLES `subject_teacher` WRITE;
/*!40000 ALTER TABLE `subject_teacher` DISABLE KEYS */;
INSERT INTO `subject_teacher` VALUES (1,1,2,'2026-08-31 07:21:02'),(2,2,3,'2026-08-31 07:21:02'),(3,3,2,'2026-08-31 07:21:02'),(4,4,3,'2026-12-24 08:03:37'),(5,5,2,'2026-12-24 08:03:53');
/*!40000 ALTER TABLE `subject_teacher` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subjects`
--

DROP TABLE IF EXISTS `subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subject_code` varchar(20) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `department_id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `credit_hours` int(11) DEFAULT 3,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `subject_code` (`subject_code`),
  KEY `department_id` (`department_id`),
  KEY `semester_id` (`semester_id`),
  CONSTRAINT `subjects_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subjects_ibfk_2` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subjects`
--

LOCK TABLES `subjects` WRITE;
/*!40000 ALTER TABLE `subjects` DISABLE KEYS */;
INSERT INTO `subjects` VALUES (1,'CS101','Web Development Technologies',2,1,4,'2026-08-31 07:21:02'),(2,'CS102','Database Management Systems',2,4,3,'2026-08-31 07:21:02'),(3,'CS103','Data Structures & Algorithms',2,2,4,'2026-08-31 07:21:02'),(4,'CS104','Python Programming',2,4,3,'2026-12-24 05:54:33'),(5,'CS105','Accounting',3,2,3,'2026-12-24 05:54:33');
/*!40000 ALTER TABLE `subjects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','teacher','student') NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `roll_no` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `roll_no` (`roll_no`),
  KEY `department_id` (`department_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','admin@college.edu','$2y$12$Zw6tAGqvfQVr.yugrkFXqO5cR0m71JbCXTIAbTJzpKLKWjBDuBJDy','System Administrator','admin',1,NULL,'9866665555','2026-08-31 07:21:02','2026-09-20 09:31:42'),(2,'teacher1','teacher1@college.edu','$2y$12$I1cJ.t5T1825DrJ7HRvEA.ffbrG0YZ.zdMLUA1Nv/knw84n0ZffY.','Dhurba Sudedi','teacher',1,NULL,'9877778888','2026-08-31 07:21:02','2026-09-20 09:31:55'),(3,'teacher2','teacher2@college.edu','$2y$12$I1cJ.t5T1825DrJ7HRvEA.ffbrG0YZ.zdMLUA1Nv/knw84n0ZffY.','Basanta Subedi','teacher',1,NULL,'9888889999','2026-08-31 07:21:02','2026-09-20 09:32:06'),(4,'student1','student1@college.edu','$2y$12$P/X.fNE9Bs8VudRR5vUsJON7KOorVJ2JDiOYOb/wQczpD5k7C1zPy','Pramisha Poudel','student',2,'IT-001','9811112222','2026-08-31 07:21:02','2026-10-17 11:17:45'),(5,'student2','student2@college.edu','$2y$12$P/X.fNE9Bs8VudRR5vUsJON7KOorVJ2JDiOYOb/wQczpD5k7C1zPy','Sarmila Subedi','student',2,'IT-002','9822221111','2026-08-31 07:21:02','2026-10-17 11:17:37'),(6,'student3','student3@college.edu','$2y$12$P/X.fNE9Bs8VudRR5vUsJON7KOorVJ2JDiOYOb/wQczpD5k7C1zPy','Nabita Basnet','student',2,'IT-003','9833334444','2026-08-31 07:21:02','2026-10-17 11:17:24'),(7,'student4','student4@college.edu','$2y$12$P/X.fNE9Bs8VudRR5vUsJON7KOorVJ2JDiOYOb/wQczpD5k7C1zPy','Mandira Kunwar','student',2,'IT-004','9844443333','2026-08-31 07:21:02','2026-10-17 11:17:17'),(8,'student5','student5@college.edu','$2y$12$P/X.fNE9Bs8VudRR5vUsJON7KOorVJ2JDiOYOb/wQczpD5k7C1zPy','Bel Maya K.C.','student',2,'IT-005','9855556666','2026-08-31 07:21:02','2026-10-17 11:17:06');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

ALTER TABLE `users`
  ADD COLUMN `semester_id` int(11) DEFAULT NULL AFTER `department_id`,
  ADD KEY `semester_id` (`semester_id`),
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE SET NULL;

--
-- Dumping routines for database 'attendance_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-24 15:35:52
