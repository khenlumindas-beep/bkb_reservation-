-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: court_reservation_db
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
-- Current Database: `court_reservation_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `court_reservation_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `court_reservation_db`;

--
-- Table structure for table `activity_log`
--

DROP TABLE IF EXISTS `activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_log` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `event_type` varchar(40) NOT NULL,
  `username_typed` varchar(100) NOT NULL DEFAULT '',
  `user_id` varchar(50) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_log_event` (`event_type`),
  KEY `idx_log_ip` (`ip_address`),
  KEY `idx_log_user` (`username_typed`),
  KEY `idx_log_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=267 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_log`
--

LOCK TABLES `activity_log` WRITE;
/*!40000 ALTER TABLE `activity_log` DISABLE KEYS */;
INSERT INTO `activity_log` VALUES (1,'ADMIN_ACCESS_DENIED','',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','','2026-11-05 15:29:13'),(11,'RESET_REQUESTED','',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','change-password opened without verification','2026-11-05 15:30:09'),(12,'LOGIN_FAILED','\' OR \'1\'=\'1',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','','2026-11-05 15:32:14'),(13,'LOGIN_FAILED','<script>alert(1)</script>',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','','2026-11-05 15:32:14'),(22,'RESET_REQUESTED','',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','change-password opened without verification','2026-11-05 15:41:58'),(23,'ADMIN_ACCESS_DENIED','',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','','2026-11-05 15:41:58'),(36,'ADMIN_ACCESS_DENIED','',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','','2026-11-05 15:49:44'),(37,'ADMIN_ACCESS_DENIED','',NULL,'::1','curl/8.21.0','','2026-11-05 15:51:30'),(38,'RESET_REQUESTED','',NULL,'::1','curl/8.21.0','change-password opened without verification','2026-11-05 22:10:07'),(39,'RESET_REQUESTED','',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','change-password opened without verification','2026-11-05 22:10:12'),(40,'RESET_REQUESTED','',NULL,'::1','curl/8.21.0','change-password opened without verification','2026-11-05 22:10:22'),(46,'RESET_REQUESTED','',NULL,'::1','curl/8.21.0','change-password opened without verification','2026-11-05 22:26:01'),(47,'ADMIN_ACCESS_DENIED','',NULL,'::1','curl/8.21.0','','2026-11-05 22:26:02'),(48,'CAPTCHA_FAILED','nosuchuser123',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','login','2026-11-06 00:34:46'),(49,'LOGIN_FAILED','nosuchuser123',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','','2026-11-06 00:34:46'),(50,'CAPTCHA_FAILED','nosuchuser123',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','login','2026-11-06 00:34:46'),(51,'CAPTCHA_FAILED','nosuchuser123',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','login','2026-11-06 00:34:46'),(52,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) QoderIDE/1.37.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36','registration','2026-11-06 01:02:53'),(53,'CAPTCHA_FAILED','testreg99',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','registration','2026-11-06 02:43:17'),(60,'CSRF_REJECTED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/156.0.0.0 Safari/537.36','login form','2026-11-06 03:51:11'),(61,'CSRF_REJECTED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/156.0.0.0 Safari/537.36','login form','2026-11-06 03:51:13'),(62,'CSRF_REJECTED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/156.0.0.0 Safari/537.36','login form','2026-11-06 03:52:14'),(63,'CSRF_REJECTED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/156.0.0.0 Safari/537.36','login form','2026-11-06 03:55:37'),(64,'CSRF_REJECTED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/156.0.0.0 Safari/537.36','login form','2026-11-06 03:55:46'),(65,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','registration','2026-11-06 05:03:55'),(66,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/156.0.0.0 Safari/537.36','registration','2026-11-06 07:49:37'),(67,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/156.0.0.0 Safari/537.36','registration','2026-11-06 07:49:38'),(68,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/156.0.0.0 Safari/537.36','registration','2026-11-06 07:49:40'),(69,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/156.0.0.0 Safari/537.36','registration','2026-11-06 08:25:44'),(70,'CAPTCHA_FAILED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/156.0.0.0 Safari/537.36','registration','2026-11-06 08:25:45'),(71,'REGISTERED','probetester01','9999-0001','::1','','','2026-11-06 15:03:04'),(72,'OTP_SENT','probetester01','9999-0001','::1','','purpose=register','2026-11-06 15:03:04'),(73,'OTP_SENT','admin','0000-0001','0.0.0.0','','purpose=registration','2026-11-06 15:15:17'),(86,'REGISTERED','admindemo','2026-9001','0.0.0.0','','demo fixture: account created for the demo','2026-11-07 02:51:37'),(87,'ACCOUNT_VERIFIED','admindemo','2026-9001','0.0.0.0','','demo fixture: email verified','2026-11-07 02:51:37'),(88,'REGISTERED','playerdemo1','2026-9002','0.0.0.0','','demo fixture: account created for the demo','2026-11-07 02:51:37'),(89,'ACCOUNT_VERIFIED','playerdemo1','2026-9002','0.0.0.0','','demo fixture: email verified','2026-11-07 02:51:37'),(90,'REGISTERED','playerdemo2','2026-9003','0.0.0.0','','demo fixture: account created for the demo','2026-11-07 02:51:38'),(91,'ACCOUNT_VERIFIED','playerdemo2','2026-9003','0.0.0.0','','demo fixture: email verified','2026-11-07 02:51:38'),(92,'LOGIN_SUCCESS','playerdemo1','2026-9002','0.0.0.0','','demo fixture','2026-11-07 02:51:38'),(93,'PASSWORD_CHANGED','playerdemo2','2026-9003','0.0.0.0','','demo fixture','2026-11-07 02:51:38'),(94,'ALERT_EMAIL_SENT','admin','2026-9001','0.0.0.0','','demo fixture: 3 failed attempts','2026-11-07 02:51:38'),(95,'LOGIN_FAILED',' unknownuser1',NULL,'0.0.0.0','','demo fixture','2026-11-07 02:51:38'),(96,'IP_BLOCKED','203.0.113.10',NULL,'0.0.0.0','','demo fixture','2026-11-07 02:51:38'),(97,'RESET_REQUESTED','',NULL,'::1','','change-password opened without verification','2026-11-07 03:02:18'),(98,'LOGIN_FAILED','\' OR \'1\'=\'1',NULL,'::1','','','2026-11-07 03:02:18'),(99,'LOGIN_FAILED','nosuchuser123',NULL,'::1','','','2026-11-07 03:02:18'),(100,'LOGIN_FAILED','playerdemo1','2026-9002','::1','','','2026-11-07 03:02:18'),(101,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-07 03:02:18'),(102,'CSRF_REJECTED','',NULL,'::1','','honeypot triggered','2026-11-07 03:02:19'),(105,'RESET_REQUESTED','',NULL,'::1','','change-password opened without verification','2026-11-07 03:03:43'),(106,'LOGIN_FAILED','\' OR \'1\'=\'1',NULL,'::1','','','2026-11-07 03:03:43'),(107,'LOGIN_FAILED','nosuchuser123',NULL,'::1','','','2026-11-07 03:03:43'),(108,'LOGIN_FAILED','playerdemo1','2026-9002','::1','','','2026-11-07 03:03:44'),(109,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-07 03:03:44'),(110,'CSRF_REJECTED','',NULL,'::1','','honeypot triggered','2026-11-07 03:03:44'),(113,'RESET_REQUESTED','',NULL,'::1','','change-password opened without verification','2026-11-07 03:10:52'),(114,'LOGIN_FAILED','\' OR \'1\'=\'1',NULL,'::1','','','2026-11-07 03:10:52'),(115,'LOGIN_FAILED','nosuchuser123',NULL,'::1','','','2026-11-07 03:10:52'),(116,'LOGIN_FAILED','playerdemo1','2026-9002','::1','','','2026-11-07 03:10:52'),(117,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-07 03:10:53'),(118,'CSRF_REJECTED','',NULL,'::1','','honeypot triggered','2026-11-07 03:10:53'),(151,'ADMIN_VIEWED_DASHBOARD','admindemo','2026-9001','::1','','','2026-11-07 04:07:57'),(152,'ADMIN_ACCESS_DENIED','',NULL,'::1','','','2026-11-07 04:07:57'),(153,'ADMIN_VIEWED_DASHBOARD','admindemo','2026-9001','::1','','','2026-11-07 04:15:57'),(154,'ADMIN_VIEWED_DASHBOARD','admindemo','2026-9001','::1','','','2026-11-07 04:16:07'),(155,'ADMIN_VIEWED_DASHBOARD','admindemo','2026-9001','::1','','','2026-11-07 04:32:16'),(156,'ADMIN_ACCESS_DENIED','',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','','2026-11-07 04:34:39'),(157,'ADMIN_ACCESS_DENIED','',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','','2026-11-07 04:34:54'),(158,'ADMIN_ACCESS_DENIED','',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','','2026-11-07 04:35:02'),(163,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-08 11:45:23'),(164,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-08 11:45:23'),(165,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-08 11:45:23'),(166,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-08 11:45:23'),(167,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-08 11:45:23'),(169,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-08 11:45:23'),(170,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-08 11:45:23'),(171,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-08 11:45:23'),(172,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-08 11:45:23'),(174,'CSRF_REJECTED','',NULL,'::1','','login form','2026-11-08 11:45:23'),(175,'CSRF_REJECTED','',NULL,'::1','','forgot password','2026-11-08 11:45:23'),(176,'CSRF_REJECTED','',NULL,'::1','','forgot password','2026-11-08 11:45:23'),(177,'CSRF_REJECTED','',NULL,'::1','','forgot password','2026-11-08 11:45:23'),(178,'CSRF_REJECTED','',NULL,'::1','','forgot password','2026-11-08 11:45:23'),(179,'RESET_REQUESTED','',NULL,'::1','','change-password opened without verification','2026-11-08 11:45:23'),(185,'CAPTCHA_FAILED','',NULL,'::1','','login','2026-11-08 11:45:34'),(186,'CAPTCHA_FAILED','',NULL,'::1','','login','2026-11-08 11:45:34'),(187,'CAPTCHA_FAILED','',NULL,'::1','','login','2026-11-08 11:45:34'),(188,'CAPTCHA_FAILED','',NULL,'::1','','login','2026-11-08 11:45:34'),(190,'CAPTCHA_FAILED','',NULL,'::1','','login','2026-11-08 11:45:34'),(192,'RESET_REQUESTED','',NULL,'::1','','change-password opened without verification','2026-11-08 11:45:34'),(206,'RESET_REQUESTED','',NULL,'::1','','change-password opened without verification','2026-11-08 11:46:15'),(220,'RESET_REQUESTED','',NULL,'::1','','change-password opened without verification','2026-11-08 11:48:49'),(221,'ADMIN_ACCESS_DENIED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) QoderIDE/1.37.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36','','2026-11-08 12:29:34'),(222,'RESET_REQUESTED','',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) QoderIDE/1.37.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36','change-password opened without verification','2026-11-08 12:29:43'),(223,'LOGIN_FAILED','admindemo','2026-9001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) QoderIDE/1.37.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36','','2026-11-08 12:33:50'),(224,'OTP_SENT','admindemo','2026-9001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) QoderIDE/1.37.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36','purpose=login','2026-11-08 12:34:05'),(225,'OTP_FAILED','admindemo','2026-9001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) QoderIDE/1.37.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36','purpose=login reason=expired','2026-11-08 12:40:11'),(226,'OTP_SENT','admindemo','2026-9001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) QoderIDE/1.37.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36','purpose=login','2026-11-08 12:55:33'),(227,'LOGIN_SUCCESS','admindemo','2026-9001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) QoderIDE/1.37.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36','','2026-11-08 12:57:12'),(228,'ADMIN_VIEWED_DASHBOARD','admindemo','2026-9001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) QoderIDE/1.37.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36','','2026-11-08 12:57:12'),(229,'ADMIN_VIEWED_DASHBOARD','admindemo','2026-9001','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) QoderIDE/1.37.0 Chrome/148.0.7778.97 Electron/42.2.0 Safari/537.36','','2026-11-08 13:01:58'),(266,'ADMIN_ACCESS_DENIED','',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-PH) WindowsPowerShell/5.1.26100.9711','','2026-11-08 14:12:38');
/*!40000 ALTER TABLE `activity_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ip_blocks`
--

DROP TABLE IF EXISTS `ip_blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ip_blocks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `reason` varchar(100) NOT NULL DEFAULT '',
  `blocked_until` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_block_ip` (`ip_address`),
  KEY `idx_block_until` (`blocked_until`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip_blocks`
--

LOCK TABLES `ip_blocks` WRITE;
/*!40000 ALTER TABLE `ip_blocks` DISABLE KEYS */;
INSERT INTO `ip_blocks` VALUES (1,'203.0.113.10','Too many failed log-ins (15 in 10 minutes)','2026-11-07 10:55:38','2026-11-07 02:51:38'),(2,'203.0.113.77','Too many failed log-ins (15 in 10 minutes)','2026-11-07 10:59:38','2026-11-07 02:51:38'),(3,'198.51.100.24','Forgot-password probing from one address','2026-11-07 10:53:38','2026-11-07 02:51:38'),(4,'198.51.100.55','Too many failed log-ins (15 in 10 minutes)','2026-11-07 07:51:38','2026-11-07 02:51:38'),(5,'192.0.2.14','Registration spam attempt','2026-11-06 10:51:38','2026-11-07 02:51:38');
/*!40000 ALTER TABLE `ip_blocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `otp_codes`
--

DROP TABLE IF EXISTS `otp_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `otp_codes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(50) NOT NULL,
  `purpose` varchar(20) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_otp_user` (`user_id`,`purpose`),
  KEY `idx_otp_expires` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `otp_codes`
--

LOCK TABLES `otp_codes` WRITE;
/*!40000 ALTER TABLE `otp_codes` DISABLE KEYS */;
INSERT INTO `otp_codes` VALUES (12,'9999-0001','register','$2y$10$CuA5m7qMDTZdJuWI3efXfeON5Tk/flMBMVPs2yfEVeR/YYuW3.h0G',0,0,'2026-11-06 23:07:04','2026-11-06 15:03:04'),(13,'0000-0001','registration','$2y$10$SYBvx9.l61hSUT.7o1KsauU1Dx33P8ul2IL22LkSUI8l9Atu4w7GG',0,1,'2026-11-06 23:19:17','2026-11-06 15:15:17'),(16,'2026-9001','register','$2y$10$zX/4fSzondw2Vg7kG/1POO6Wqat30UMdINCrnZwcuMCaKXbIqnw1K',1,1,'2026-10-25 10:51:37','2026-10-03 02:51:37'),(17,'2026-9001','reset','$2y$10$hchCq.v6oXAzDefZcTaht.hFKAsGB5VDO61.WYXzbhK7QlPKXR.nS',0,1,'2026-10-26 10:51:37','2026-09-19 02:51:37'),(18,'2026-9002','register','$2y$10$OXLJC2ImlkOShG81sUJiO.5vcMjLlFi7AlQX0yeqX2cu1NUAUuCT6',0,1,'2026-10-12 10:51:37','2026-09-14 02:51:37'),(19,'2026-9002','reset','$2y$10$z7kRDeXXvrWDdUOUhXXSGuQfB4oZUhQJ76vsPEBLrdv7rGt/XcKoC',2,1,'2026-11-02 10:51:37','2026-09-29 02:51:37'),(20,'2026-9003','register','$2y$10$78upPextxjSMSO1w8rLpKuCn5XBsd8lLPvsaXHCoCYy9PswdujVLW',1,1,'2026-10-25 10:51:38','2026-09-22 02:51:38'),(21,'2026-9003','reset','$2y$10$FxldQGK6hEe4n7xuU.bK3O1ZFM8ynx61xx7y/bPqJVfA//4vVv1Ka',2,1,'2026-10-15 10:51:38','2026-09-14 02:51:38'),(22,'2026-9102','register','$2y$10$FTa8PbQ4MDH3FsSdniK9yuwy2Po6jCKcRCcM4SmTlbqZqmJjVE5BC',0,1,'2026-11-07 11:06:19','2026-11-07 03:02:19'),(23,'2026-9102','register','$2y$10$y10mJGSCBkGA8Ez18.69BeOcSz6rB0KdkGvFpNSkn7Gad7Cs7ItmG',0,0,'2026-11-07 11:07:45','2026-11-07 03:03:45'),(35,'2026-9001','login','$2y$10$88vS3ilK4/zF3zAe8PvoVO8SNesAkZboSN./rheW5Y2mrdfx6oA.O',0,1,'2026-11-08 20:38:05','2026-11-08 12:34:05'),(36,'2026-9001','login','$2y$10$A/52V0UrdwlIp0Q4bmkzjuR85Sd6EQaEvsbjHPB/lOOIdzSM9orB.',0,1,'2026-11-08 20:59:28','2026-11-08 12:55:28');
/*!40000 ALTER TABLE `otp_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_history`
--

DROP TABLE IF EXISTS `password_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_history_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_history`
--

LOCK TABLES `password_history` WRITE;
/*!40000 ALTER TABLE `password_history` DISABLE KEYS */;
INSERT INTO `password_history` VALUES (6,'9999-0001','$2y$10$OvSHquxL.WKh8fcBO.c6/eeS/Bt/eUUVhixpZCx1bUl4mB2leZlaa','2026-11-06 15:03:04'),(9,'2026-9001','$2y$10$XO078MoH4Ij5NcKkV2RgOemh1lTsb8jxkjnuiKIq.7cCoDeE6TPuG','2026-07-30 02:51:37'),(10,'2026-9001','$2y$10$lKGg/eHfaMT61LHO3V95zOzmWK4ZN3KNjliZv26iZr6NWfgOWVjV2','2026-05-11 02:51:37'),(11,'2026-9002','$2y$10$alwlllWCvwq7ezGXVeCpm.orzqlD1bAEYkOFwl39rHscSSXLOehca','2026-09-14 02:51:37'),(12,'2026-9002','$2y$10$UlDOYnc77Jo0pBhxqkYm4ezPBlOHn3CTNTVkvXbfNIdVu9BVw8uyC','2026-06-19 02:51:37'),(13,'2026-9003','$2y$10$A9E57JzmV9MtIJOS.15v/.7uvXQjLStWdhX1XdbrlYSWZSMZCt8V2','2026-04-27 02:51:38'),(14,'2026-9003','$2y$10$szV052uAh3iOqISzBZG/QeyRfsJ.2xSn9cJpNlg/RbHRffpaXodRG','2026-05-15 02:51:38'),(15,'2026-9102','$2y$10$H1BdAw6I.wm/yqDmZzTumuBDedd3pse4TorUnBJEpJcklN2fLZNp6','2026-11-07 03:02:19'),(16,'2026-9102','$2y$10$Lto7YwSdaovlyXLOETI1cOE6G7FRe0wbG5rpLWYTqNh9bzn5wkg66','2026-11-07 03:03:45');
/*!40000 ALTER TABLE `password_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `reservation_date` date NOT NULL,
  `time_slot` varchar(50) NOT NULL,
  `court_type` varchar(50) NOT NULL,
  `status` enum('Pending','Confirmed','Cancelled') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_res_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservations`
--

LOCK TABLES `reservations` WRITE;
/*!40000 ALTER TABLE `reservations` DISABLE KEYS */;
INSERT INTO `reservations` VALUES (2,'Demo Marco Santos','09182223333','2026-10-29','6:00 AM - 8:00 AM','Full Court','Confirmed','2026-11-07 02:51:38','2026-9002'),(3,'Demo Liza Mendoza','09193334444','2026-10-30','8:00 AM - 10:00 AM','Half Court','Confirmed','2026-11-07 02:51:38','2026-9003'),(4,'Demo Khen Admin','09171234567','2026-10-31','4:00 PM - 6:00 PM','Full Court','Cancelled','2026-11-07 02:51:38','2026-9001'),(5,'Demo Marco Santos','09182223333','2026-11-02','6:00 PM - 8:00 PM','Half Court','Confirmed','2026-11-07 02:51:38','2026-9002'),(6,'Demo Liza Mendoza','09193334444','2026-11-04','8:00 PM - 10:00 PM','Full Court','Pending','2026-11-07 02:51:38','2026-9003');
/*!40000 ALTER TABLE `reservations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_flags`
--

DROP TABLE IF EXISTS `security_flags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_flags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `flag_type` varchar(40) NOT NULL,
  `target` varchar(100) NOT NULL,
  `severity` enum('LOW','MEDIUM','HIGH') NOT NULL DEFAULT 'MEDIUM',
  `details` text DEFAULT NULL,
  `flag_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_flag` (`flag_type`,`target`,`flag_date`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_flags`
--

LOCK TABLES `security_flags` WRITE;
/*!40000 ALTER TABLE `security_flags` DISABLE KEYS */;
INSERT INTO `security_flags` VALUES (3,'REPEATED_FAILED_LOGIN','admin','MEDIUM','3 failed log-ins within 10 minutes.','2026-11-01','2026-11-07 02:51:38'),(4,'REPEATED_FAILED_LOGIN','juantest','LOW','2 failed log-ins in a row.','2026-11-02','2026-11-07 02:51:38'),(5,'SUSPICIOUS_USER_AGENT','unknownuser1','LOW','A user agent of \"python-requests/2.31\" was seen.','2026-11-03','2026-11-07 02:51:38'),(6,'IP_BLOCKED','203.0.113.10','HIGH','15 failures from one address in 10 minutes.','2026-11-05','2026-11-07 02:51:38'),(7,'OTP_ABUSE','2026-0147','MEDIUM','Three resend requests in one session.','2026-11-06','2026-11-07 02:51:38');
/*!40000 ALTER TABLE `security_flags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `security_questions`
--

DROP TABLE IF EXISTS `security_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `security_questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `registration_id` varchar(50) NOT NULL,
  `question1` text NOT NULL,
  `answer1` varchar(255) NOT NULL,
  `question2` text NOT NULL,
  `answer2` varchar(255) NOT NULL,
  `question3` text NOT NULL,
  `answer3` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `registration_id` (`registration_id`),
  CONSTRAINT `security_questions_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `users` (`registration_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `security_questions`
--

LOCK TABLES `security_questions` WRITE;
/*!40000 ALTER TABLE `security_questions` DISABLE KEYS */;
INSERT INTO `security_questions` VALUES (1,'2026-0147','What was the name of your elementary school?','$2y$10$TZM1oWtEjx7sXs.ZJQy6EejGDIzBz6MiPQdBwbHCWnZM4xHRUGqQq','Who was your best friend in elementary school?','$2y$10$Hkq5aiNXwsOy7BiCTzninOxcV1uh0guw.EoBg7ySeYNoism/mUT4S','What is your mother\'s maiden first name?','$2y$10$5NNym.9vWwGI4WutieXtk.50mm4p/trcYjBtJlb8XW9ptkI9vEWXa'),(2,'0000-0001','What was the name of your elementary school?','$2y$10$TZM1oWtEjx7sXs.ZJQy6EejGDIzBz6MiPQdBwbHCWnZM4xHRUGqQq','Who was your best friend in elementary school?','$2y$10$Hkq5aiNXwsOy7BiCTzninOxcV1uh0guw.EoBg7ySeYNoism/mUT4S','What is your mother\'s maiden first name?','$2y$10$5NNym.9vWwGI4WutieXtk.50mm4p/trcYjBtJlb8XW9ptkI9vEWXa'),(3,'0000-0002','What was the name of your elementary school?','$2y$10$TZM1oWtEjx7sXs.ZJQy6EejGDIzBz6MiPQdBwbHCWnZM4xHRUGqQq','Who was your best friend in elementary school?','$2y$10$Hkq5aiNXwsOy7BiCTzninOxcV1uh0guw.EoBg7ySeYNoism/mUT4S','What is your mother\'s maiden first name?','$2y$10$5NNym.9vWwGI4WutieXtk.50mm4p/trcYjBtJlb8XW9ptkI9vEWXa'),(10,'2026-9001','What was the name of your elementary school?','$2y$10$TZM1oWtEjx7sXs.ZJQy6EejGDIzBz6MiPQdBwbHCWnZM4xHRUGqQq','Who was your best friend in elementary school?','$2y$10$Hkq5aiNXwsOy7BiCTzninOxcV1uh0guw.EoBg7ySeYNoism/mUT4S','What is your mother\'s maiden first name?','$2y$10$5NNym.9vWwGI4WutieXtk.50mm4p/trcYjBtJlb8XW9ptkI9vEWXa'),(11,'2026-9002','What was the name of your elementary school?','$2y$10$TZM1oWtEjx7sXs.ZJQy6EejGDIzBz6MiPQdBwbHCWnZM4xHRUGqQq','Who was your best friend in elementary school?','$2y$10$Hkq5aiNXwsOy7BiCTzninOxcV1uh0guw.EoBg7ySeYNoism/mUT4S','What is your mother\'s maiden first name?','$2y$10$5NNym.9vWwGI4WutieXtk.50mm4p/trcYjBtJlb8XW9ptkI9vEWXa'),(12,'2026-9003','What was the name of your elementary school?','$2y$10$TZM1oWtEjx7sXs.ZJQy6EejGDIzBz6MiPQdBwbHCWnZM4xHRUGqQq','Who was your best friend in elementary school?','$2y$10$Hkq5aiNXwsOy7BiCTzninOxcV1uh0guw.EoBg7ySeYNoism/mUT4S','What is your mother\'s maiden first name?','$2y$10$5NNym.9vWwGI4WutieXtk.50mm4p/trcYjBtJlb8XW9ptkI9vEWXa');
/*!40000 ALTER TABLE `security_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `registration_id` varchar(50) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `family_name` varchar(50) NOT NULL,
  `extension` varchar(10) DEFAULT NULL,
  `birthdate` date DEFAULT NULL,
  `sex` varchar(20) DEFAULT NULL,
  `purok_street` varchar(100) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `municipal_city` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT 'Philippines',
  `zip_code` varchar(20) DEFAULT NULL,
  `question1` text DEFAULT NULL,
  `answer1` varchar(255) DEFAULT NULL,
  `question2` text DEFAULT NULL,
  `answer2` varchar(255) DEFAULT NULL,
  `question3` text DEFAULT NULL,
  `answer3` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `failed_attempts` int(11) DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'user',
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `consent_at` datetime DEFAULT NULL,
  `failed_logins` int(11) NOT NULL DEFAULT 0,
  `lockout_until` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `jersey_number` varchar(2) DEFAULT NULL,
  `skill_level` varchar(20) DEFAULT NULL,
  `emergency_contact` varchar(11) DEFAULT NULL,
  `gov_id_enc` text DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  PRIMARY KEY (`registration_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('0000-0001','admin','$2y$10$UyJ5rDszH8UtRrl.QSgZZuaUVJlac1QvCH8eyXWZgEdlJk1VtWAdy','System',NULL,'Administrator',NULL,'1980-01-01',NULL,'Main Office','San Jose','Butuan City','Agusan Del Norte','Philippines','8600',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-05 15:35:00','2026-11-07 03:56:49',0,NULL,'admin@example.com','admin',1,'2026-11-05 23:35:00',0,NULL,'2026-11-06 06:14:00','00','Advanced','09170000001','rZCfUA/tmlbrk0pvmZVIRWBNWNA5kPW+bzuj8cKfiJM=',46),('0000-0002','player01','$2y$10$L0IiynDsKNnoEj9FqdFCee973mwxYZWkGVwbLbN2D1gJRyNNyiMjS','Pedro',NULL,'Santos',NULL,'1998-05-10',NULL,'Purok 2','San Jose','Butuan City','Agusan Del Norte','Philippines','8600',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-05 15:35:00','2026-11-07 03:56:49',0,NULL,'player01@example.com','user',1,'2026-11-05 23:35:00',0,NULL,NULL,'11','Intermediate','09170000002','MlIvsgNxUXPMHGf74Fe1YnRmP9n5R0wcvibbi2G3UrQ=',28),('2026-0147','juantest','$2y$10$uWAFNfJxrr9KRjCV.C8OwONGg0L64/WzyV4V5WW9OFCCM/p9gQD/i','Juan','Carlo','Dela Cruz',NULL,'2000-01-01',NULL,'Purok 5','San Jose','Butuan City','Agusan Del Norte','Philippines','8600',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-05 15:29:52','2026-11-07 03:56:49',0,NULL,'juantest@example.com','user',1,'2026-11-05 23:29:52',0,NULL,'2026-11-05 23:32:15','23','Beginner','09123456789','5PpLIHEy2z/C+7BfPBDwJktBJU1v5rPM8HL2fGAA77E=',26),('2026-9001','admindemo','$2y$10$7qMRfbrfs1GZAkLmaShDxO0YA9fzYvZOgdGYst7ELXktHXKc67EAy','Khen','Lumindas','Admin',NULL,'1997-03-12',NULL,'Purok 3 Mabini Street','Poblacion','Butuan City','Agusan Del Norte','Philippines','8600',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-07 02:51:37','2026-11-08 12:57:12',0,NULL,'eunice.lorenzo@csucc.edu.ph','admin',1,'2026-11-07 10:51:36',0,NULL,'2026-11-08 20:57:12','23','Advanced','09171234567','lonylam+oDHRWUuKpV8UdZPt6Tv7uDx4CpIYqD8PI8k=',29),('2026-9002','playerdemo1','$2y$10$4Gqyr07xu7k4SQ7uVDyQgOGioQXp6QEd2LnVDlw9waqoObZ0f4GMC','Marco','Reyes','Santos',NULL,'2001-08-24',NULL,'Purok 3 Mabini Street','Poblacion','Butuan City','Agusan Del Norte','Philippines','8600',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-07 02:51:37','2026-11-08 12:54:42',0,NULL,'eunice.lorenzo@csucc.edu.ph','user',1,'2026-11-07 10:51:36',0,NULL,NULL,'7','Beginner','09182223333','vF1c4aL97lga+Txi8OfFGXKPUDXFdsSaFAszaJi3L48=',25),('2026-9003','playerdemo2','$2y$10$bGqHiyFlaU04SpqZmso35O.Q4Og/ZVI.dq5JU6a2.0rQ.qifnbHkq','Liza','Cruz','Mendoza',NULL,'1999-11-02',NULL,'Purok 3 Mabini Street','Poblacion','Butuan City','Agusan Del Norte','Philippines','8600',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-07 02:51:37','2026-11-08 12:54:42',0,NULL,'eunice.lorenzo@csucc.edu.ph','user',1,'2026-11-07 10:51:36',0,NULL,NULL,'11','Intermediate','09193334444','myZ2X35LBJIjemxHr8SRUpGc4aUGNrZZa0Dr23hLxEM=',27);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-09 13:42:52
