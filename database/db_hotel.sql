-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: db_hotel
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
-- Current Database: `db_hotel`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `db_hotel` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `db_hotel`;

--
-- Table structure for table `addons`
--

DROP TABLE IF EXISTS `addons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `addons` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `unit_type` varchar(20) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `addons`
--

LOCK TABLES `addons` WRITE;
/*!40000 ALTER TABLE `addons` DISABLE KEYS */;
INSERT INTO `addons` VALUES (1,'Extra Bed',150000.00,'per_night',1,'2026-12-08 16:16:11','2026-12-08 16:16:11'),(2,'Breakfast',75000.00,'per_person',1,'2026-12-08 16:16:11','2026-12-08 16:16:11'),(3,'Airport Pickup',250000.00,'fixed',1,'2026-12-08 16:16:11','2026-12-08 16:16:11');
/*!40000 ALTER TABLE `addons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `amenities`
--

DROP TABLE IF EXISTS `amenities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `amenities` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `amenities`
--

LOCK TABLES `amenities` WRITE;
/*!40000 ALTER TABLE `amenities` DISABLE KEYS */;
INSERT INTO `amenities` VALUES (1,'AC','bi bi-snow','2026-12-08 16:16:11','2026-12-08 16:16:11'),(2,'TV','bi bi-tv','2026-12-08 16:16:11','2026-12-08 16:16:11'),(3,'Wi-Fi','bi bi-wifi','2026-12-08 16:16:11','2026-12-08 16:16:11'),(4,'Water Heater','bi bi-droplet','2026-12-08 16:16:11','2026-12-08 16:16:11'),(5,'Bathtub','bi bi-bucket','2026-12-08 16:16:11','2026-12-08 16:16:11'),(6,'Balkon','bi bi-door-open','2026-12-08 16:16:11','2026-12-08 16:16:11');
/*!40000 ALTER TABLE `amenities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_addons`
--

DROP TABLE IF EXISTS `booking_addons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_addons` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `addon_id` bigint(20) unsigned NOT NULL,
  `quantity` smallint(5) unsigned NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `total_price` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_addons_booking_id_foreign` (`booking_id`),
  KEY `booking_addons_addon_id_foreign` (`addon_id`),
  CONSTRAINT `booking_addons_addon_id_foreign` FOREIGN KEY (`addon_id`) REFERENCES `addons` (`id`),
  CONSTRAINT `booking_addons_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_addons`
--

LOCK TABLES `booking_addons` WRITE;
/*!40000 ALTER TABLE `booking_addons` DISABLE KEYS */;
/*!40000 ALTER TABLE `booking_addons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_details`
--

DROP TABLE IF EXISTS `booking_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_details` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `room_type_id` bigint(20) unsigned NOT NULL,
  `quantity` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `room_id` bigint(20) unsigned DEFAULT NULL,
  `price_per_night` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`price_per_night`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_details_booking_id_foreign` (`booking_id`),
  KEY `booking_details_room_type_id_foreign` (`room_type_id`),
  KEY `booking_details_room_id_foreign` (`room_id`),
  CONSTRAINT `booking_details_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  CONSTRAINT `booking_details_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `booking_details_room_type_id_foreign` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_details`
--

LOCK TABLES `booking_details` WRITE;
/*!40000 ALTER TABLE `booking_details` DISABLE KEYS */;
/*!40000 ALTER TABLE `booking_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_status_logs`
--

DROP TABLE IF EXISTS `booking_status_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_status_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `old_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `changed_by` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_status_logs_booking_id_foreign` (`booking_id`),
  KEY `booking_status_logs_changed_by_foreign` (`changed_by`),
  CONSTRAINT `booking_status_logs_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  CONSTRAINT `booking_status_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_status_logs`
--

LOCK TABLES `booking_status_logs` WRITE;
/*!40000 ALTER TABLE `booking_status_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `booking_status_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_code` varchar(20) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `identity_type` varchar(10) DEFAULT NULL,
  `identity_number` varchar(50) DEFAULT NULL,
  `check_in_date` date NOT NULL,
  `check_out_date` date NOT NULL,
  `total_nights` smallint(5) unsigned NOT NULL,
  `adults` tinyint(3) unsigned NOT NULL,
  `children` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `status` varchar(30) NOT NULL DEFAULT 'pending_payment',
  `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid',
  `payment_scheme` varchar(10) NOT NULL DEFAULT 'full',
  `subtotal` decimal(12,2) NOT NULL,
  `addon_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL,
  `dp_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `remaining_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reschedule_count` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `expires_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bookings_booking_code_unique` (`booking_code`),
  KEY `bookings_user_id_foreign` (`user_id`),
  KEY `bookings_check_in_date_check_out_date_status_index` (`check_in_date`,`check_out_date`,`status`),
  CONSTRAINT `bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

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
-- Table structure for table `cancellations`
--

DROP TABLE IF EXISTS `cancellations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cancellations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `request_type` varchar(30) NOT NULL DEFAULT 'cancellation',
  `previous_status` varchar(30) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `reason` text NOT NULL,
  `staff_note` text DEFAULT NULL,
  `refund_eligible` tinyint(1) NOT NULL DEFAULT 0,
  `refund_amount` decimal(12,2) DEFAULT NULL,
  `refund_status` varchar(20) DEFAULT NULL,
  `refund_bank` varchar(60) DEFAULT NULL,
  `refund_account_number` varchar(60) DEFAULT NULL,
  `refund_account_name` varchar(100) DEFAULT NULL,
  `refund_reference` varchar(100) DEFAULT NULL,
  `refund_completed_at` timestamp NULL DEFAULT NULL,
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cancellations_booking_id_foreign` (`booking_id`),
  KEY `cancellations_processed_by_foreign` (`processed_by`),
  CONSTRAINT `cancellations_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  CONSTRAINT `cancellations_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cancellations`
--

LOCK TABLES `cancellations` WRITE;
/*!40000 ALTER TABLE `cancellations` DISABLE KEYS */;
/*!40000 ALTER TABLE `cancellations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `daily_occupancy_summaries`
--

DROP TABLE IF EXISTS `daily_occupancy_summaries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `daily_occupancy_summaries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `rooms_sold` smallint(5) unsigned NOT NULL,
  `rooms_available` smallint(5) unsigned NOT NULL,
  `occupancy_rate` decimal(5,2) NOT NULL,
  `revenue` decimal(14,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `daily_occupancy_summaries_date_unique` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `daily_occupancy_summaries`
--

LOCK TABLES `daily_occupancy_summaries` WRITE;
/*!40000 ALTER TABLE `daily_occupancy_summaries` DISABLE KEYS */;
/*!40000 ALTER TABLE `daily_occupancy_summaries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `extra_charges`
--

DROP TABLE IF EXISTS `extra_charges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `extra_charges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `description` varchar(150) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `added_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `extra_charges_booking_id_foreign` (`booking_id`),
  KEY `extra_charges_added_by_foreign` (`added_by`),
  CONSTRAINT `extra_charges_added_by_foreign` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`),
  CONSTRAINT `extra_charges_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `extra_charges`
--

LOCK TABLES `extra_charges` WRITE;
/*!40000 ALTER TABLE `extra_charges` DISABLE KEYS */;
/*!40000 ALTER TABLE `extra_charges` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_07_000001_add_role_fields_to_users_table',1),(5,'2026_12_07_000002_create_room_types_table',1),(6,'2026_12_07_000003_create_amenities_table',1),(7,'2026_12_07_000004_create_rooms_table',1),(8,'2026_12_07_000005_create_room_type_amenity_table',1),(9,'2026_12_07_000006_create_room_type_images_table',1),(10,'2026_12_07_000007_create_addons_table',1),(11,'2026_12_07_000008_create_seasonal_prices_table',1),(12,'2026_12_07_000009_create_vouchers_table',1),(13,'2026_12_07_000010_create_bookings_table',1),(14,'2026_12_07_000011_create_booking_details_table',1),(15,'2026_12_07_000012_create_booking_addons_table',1),(16,'2026_12_07_000013_create_payments_table',1),(17,'2026_12_07_000014_create_booking_status_logs_table',1),(18,'2026_12_07_000015_create_extra_charges_table',1),(19,'2026_12_07_000016_create_reschedules_table',1),(20,'2026_12_07_000017_create_cancellations_table',1),(21,'2026_12_07_000018_create_voucher_usages_table',1),(22,'2026_12_07_000019_create_reviews_table',1),(23,'2026_12_07_000020_create_room_status_logs_table',1),(24,'2026_12_07_000021_create_daily_occupancy_summaries_table',1),(25,'2026_12_15_000001_add_snap_fields_to_payments_table',2),(26,'2026_12_15_000002_add_approval_fields_to_cancellations_table',3),(27,'2026_12_15_000003_add_guest_fields_to_reviews_table',4),(28,'2026_12_16_000001_add_refund_fields_to_cancellations_table',5);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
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
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_type` varchar(10) NOT NULL,
  `payment_method` varchar(20) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `proof_file` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `snap_token` varchar(100) DEFAULT NULL,
  `snap_order_id` varchar(100) DEFAULT NULL,
  `snap_redirect_url` varchar(255) DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_transaction_id_unique` (`transaction_id`),
  KEY `payments_verified_by_foreign` (`verified_by`),
  KEY `payments_booking_id_status_index` (`booking_id`,`status`),
  CONSTRAINT `payments_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  CONSTRAINT `payments_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reschedules`
--

DROP TABLE IF EXISTS `reschedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reschedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `old_check_in` date NOT NULL,
  `old_check_out` date NOT NULL,
  `new_check_in` date NOT NULL,
  `new_check_out` date NOT NULL,
  `price_difference` decimal(12,2) NOT NULL DEFAULT 0.00,
  `requested_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reschedules_booking_id_foreign` (`booking_id`),
  KEY `reschedules_requested_by_foreign` (`requested_by`),
  CONSTRAINT `reschedules_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  CONSTRAINT `reschedules_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reschedules`
--

LOCK TABLES `reschedules` WRITE;
/*!40000 ALTER TABLE `reschedules` DISABLE KEYS */;
/*!40000 ALTER TABLE `reschedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `guest_name` varchar(100) DEFAULT NULL,
  `stay_info` varchar(100) DEFAULT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `comment` text DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reviews_booking_id_unique` (`booking_id`),
  KEY `reviews_user_id_foreign` (`user_id`),
  CONSTRAINT `reviews_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
INSERT INTO `reviews` VALUES (1,NULL,NULL,'Andi Pratama','Suite Room',5,'Kamar Suite sangat luas, bersih, dan tenang. Kolam renang outdoor dan area kafenya nyaman untuk bersantai bersama keluarga.',1,'2026-12-01 15:56:34','2026-12-01 15:56:34'),(2,NULL,NULL,'Siti Rahmawati','Deluxe Room',5,'Proses check-in cepat dan ramah oleh resepsionis 24 jam. Wi-Fi kencang di seluruh ruangan, cocok sekali untuk perjalanan dinas.',1,'2026-12-05 15:56:34','2026-12-05 15:56:34'),(3,NULL,NULL,'Budi Santoso','Family Room',5,'Menginap 2 malam di Family Room bersama anak-anak. Kamar rapi, AC dingin, parkir luas dan aman dengan penjagaan 24 jam.',1,'2026-12-08 15:56:34','2026-12-08 15:56:34'),(4,NULL,NULL,'Dewi Lestari','Standard Room',4,'Harga transparan sesuai yang tertera di website tanpa biaya tersembunyi. Lokasi strategis di pusat kota dan suasana lounge sangat estetik.',1,'2026-12-11 15:56:34','2026-12-11 15:56:34'),(5,NULL,NULL,'Rizky Mahendra','Deluxe Room',5,'Fasilitas indoor dan outdoor terawat dengan baik, mulai dari fitness center hingga area santai terbuka. Pasti kembali lagi ke The Manuk.',1,'2026-12-13 15:56:34','2026-12-13 15:56:34'),(8,NULL,NULL,'mas adam','Pengunjung The Manuk',5,'tempatnya atis',1,'2026-12-16 06:00:18','2026-12-16 06:00:18');
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `room_status_logs`
--

DROP TABLE IF EXISTS `room_status_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_status_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `old_status` varchar(20) NOT NULL,
  `new_status` varchar(20) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `room_status_logs_room_id_foreign` (`room_id`),
  KEY `room_status_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `room_status_logs_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `room_status_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `room_status_logs`
--

LOCK TABLES `room_status_logs` WRITE;
/*!40000 ALTER TABLE `room_status_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `room_status_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `room_type_amenity`
--

DROP TABLE IF EXISTS `room_type_amenity`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_type_amenity` (
  `room_type_id` bigint(20) unsigned NOT NULL,
  `amenity_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`room_type_id`,`amenity_id`),
  KEY `room_type_amenity_amenity_id_foreign` (`amenity_id`),
  CONSTRAINT `room_type_amenity_amenity_id_foreign` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `room_type_amenity_room_type_id_foreign` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `room_type_amenity`
--

LOCK TABLES `room_type_amenity` WRITE;
/*!40000 ALTER TABLE `room_type_amenity` DISABLE KEYS */;
INSERT INTO `room_type_amenity` VALUES (1,1),(1,2),(1,3),(2,1),(2,2),(2,3),(2,4),(3,1),(3,2),(3,3),(3,4),(3,6),(4,1),(4,2),(4,3),(4,4),(4,5),(4,6);
/*!40000 ALTER TABLE `room_type_amenity` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `room_type_images`
--

DROP TABLE IF EXISTS `room_type_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_type_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_type_id` bigint(20) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `room_type_images_room_type_id_foreign` (`room_type_id`),
  CONSTRAINT `room_type_images_room_type_id_foreign` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `room_type_images`
--

LOCK TABLES `room_type_images` WRITE;
/*!40000 ALTER TABLE `room_type_images` DISABLE KEYS */;
INSERT INTO `room_type_images` VALUES (1,2,'room-types/7EE738hAHcATgeYM0ADqEnq8jiwqxGHa1Ji8pAbL.jpg',1,0,'2026-12-16 06:55:05','2026-12-16 06:55:05'),(2,1,'landing/images/hotel/standard-room/kamar-1-utama.webp',1,0,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(3,1,'landing/images/hotel/standard-room/kamar-1-balkon.webp',0,1,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(4,1,'landing/images/hotel/standard-room/kamar-1-mandi.webp',0,2,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(5,1,'landing/images/hotel/standard-room/kamar-1-masuk.webp',0,3,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(6,1,'landing/images/hotel/standard-room/kamar-2-utama.webp',0,4,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(7,1,'landing/images/hotel/standard-room/kamar-2-balkon.webp',0,5,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(8,1,'landing/images/hotel/standard-room/kamar-2-mandi.webp',0,6,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(9,1,'landing/images/hotel/standard-room/kamar-2-masuk.webp',0,7,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(10,2,'landing/images/hotel/deluxe-room/kamar-1-utama.webp',0,0,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(11,2,'landing/images/hotel/deluxe-room/kamar-1-balkon.webp',0,1,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(12,2,'landing/images/hotel/deluxe-room/kamar-1-mandi.webp',0,2,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(13,2,'landing/images/hotel/deluxe-room/kamar-1-masuk.webp',0,3,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(14,2,'landing/images/hotel/deluxe-room/kamar-2-utama.webp',0,4,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(15,2,'landing/images/hotel/deluxe-room/kamar-2-balkon.webp',0,5,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(16,2,'landing/images/hotel/deluxe-room/kamar-2-mandi.webp',0,6,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(17,2,'landing/images/hotel/deluxe-room/kamar-2-masuk.webp',0,7,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(18,3,'landing/images/hotel/family-room/kamar-1-utama.webp',1,0,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(19,3,'landing/images/hotel/family-room/kamar-1-balkon.webp',0,1,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(20,3,'landing/images/hotel/family-room/kamar-1-mandi.webp',0,2,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(21,3,'landing/images/hotel/family-room/kamar-1-masuk.webp',0,3,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(22,3,'landing/images/hotel/family-room/kamar-2-utama.webp',0,4,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(23,3,'landing/images/hotel/family-room/kamar-2-balkon.webp',0,5,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(24,3,'landing/images/hotel/family-room/kamar-2-mandi.webp',0,6,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(25,3,'landing/images/hotel/family-room/kamar-2-masuk.webp',0,7,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(26,4,'landing/images/hotel/suite-room/kamar-1-utama.webp',1,0,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(27,4,'landing/images/hotel/suite-room/kamar-1-balkon.webp',0,1,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(28,4,'landing/images/hotel/suite-room/kamar-1-mandi.webp',0,2,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(29,4,'landing/images/hotel/suite-room/kamar-1-masuk.webp',0,3,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(30,4,'landing/images/hotel/suite-room/kamar-2-utama.webp',0,4,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(31,4,'landing/images/hotel/suite-room/kamar-2-balkon.webp',0,5,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(32,4,'landing/images/hotel/suite-room/kamar-2-mandi.webp',0,6,'2026-12-16 07:05:48','2026-12-16 07:05:48'),(33,4,'landing/images/hotel/suite-room/kamar-2-masuk.webp',0,7,'2026-12-16 07:05:48','2026-12-16 07:05:48');
/*!40000 ALTER TABLE `room_type_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `room_types`
--

DROP TABLE IF EXISTS `room_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `base_price` decimal(12,2) NOT NULL,
  `weekend_price` decimal(12,2) NOT NULL,
  `capacity` tinyint(3) unsigned NOT NULL,
  `size` smallint(5) unsigned NOT NULL,
  `bed_type` varchar(50) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `room_types_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `room_types`
--

LOCK TABLES `room_types` WRITE;
/*!40000 ALTER TABLE `room_types` DISABLE KEYS */;
INSERT INTO `room_types` VALUES (1,'Standard Room','standard-room','Kamar nyaman untuk 2 tamu dengan fasilitas dasar.',350000.00,425000.00,2,20,'Twin',1,'2026-12-08 16:16:11','2026-12-08 16:16:11'),(2,'Deluxe Room','deluxe-room','Kamar lebih luas dengan tempat tidur King.',500000.00,625000.00,2,28,'King',1,'2026-12-08 16:16:11','2026-12-08 16:16:11'),(3,'Family Room','family-room','Cocok untuk keluarga hingga 4 orang.',750000.00,900000.00,4,40,'Twin',1,'2026-12-08 16:16:11','2026-12-08 16:16:11'),(4,'Suite Room','suite-room','Kamar premium dengan bathtub dan ruang tamu.',1200000.00,1500000.00,3,55,'King',1,'2026-12-08 16:16:11','2026-12-08 16:16:11');
/*!40000 ALTER TABLE `room_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rooms`
--

DROP TABLE IF EXISTS `rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rooms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_type_id` bigint(20) unsigned NOT NULL,
  `room_number` varchar(10) NOT NULL,
  `floor` tinyint(3) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'available',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rooms_room_number_unique` (`room_number`),
  KEY `rooms_room_type_id_status_index` (`room_type_id`,`status`),
  CONSTRAINT `rooms_room_type_id_foreign` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rooms`
--

LOCK TABLES `rooms` WRITE;
/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` VALUES (1,1,'101',1,'available',NULL,'2026-12-15 11:04:13','2026-12-16 06:15:33'),(2,1,'102',1,'available',NULL,'2026-12-15 11:04:13','2026-12-16 07:35:06'),(3,1,'103',1,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(4,1,'104',1,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(5,2,'201',2,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(6,2,'202',2,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(7,2,'203',2,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(8,2,'204',2,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(9,3,'301',3,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(10,3,'302',3,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(11,3,'303',3,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(12,3,'304',3,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(13,4,'401',4,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(14,4,'402',4,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(15,4,'403',4,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39'),(16,4,'404',4,'available',NULL,'2026-12-15 11:04:13','2026-12-16 02:07:39');
/*!40000 ALTER TABLE `rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seasonal_prices`
--

DROP TABLE IF EXISTS `seasonal_prices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `seasonal_prices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_type_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `priority` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `seasonal_prices_room_type_id_start_date_end_date_index` (`room_type_id`,`start_date`,`end_date`),
  CONSTRAINT `seasonal_prices_room_type_id_foreign` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seasonal_prices`
--

LOCK TABLES `seasonal_prices` WRITE;
/*!40000 ALTER TABLE `seasonal_prices` DISABLE KEYS */;
INSERT INTO `seasonal_prices` VALUES (1,1,'Libur Nataru 2026/2027','2026-12-20','2027-01-05',525000.00,10,'2026-12-08 16:16:11','2026-12-08 16:16:11'),(2,2,'Libur Nataru 2026/2027','2026-12-20','2027-01-05',750000.00,10,'2026-12-08 16:16:11','2026-12-08 16:16:11'),(3,3,'Libur Nataru 2026/2027','2026-12-20','2027-01-05',1125000.00,10,'2026-12-08 16:16:11','2026-12-08 16:16:11'),(4,4,'Libur Nataru 2026/2027','2026-12-20','2027-01-05',1800000.00,10,'2026-12-08 16:16:11','2026-12-08 16:16:11');
/*!40000 ALTER TABLE `seasonal_prices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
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
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'guest',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin Demo','admin@hotel.test','081200000000','admin',1,NULL,'$2y$12$PpiOok4ecAkNiRWP71XddeWbuMMnAauOLTV7SEKMvirXBDdr2uiG6',NULL,'2026-12-08 16:16:11','2026-12-08 17:03:05'),(2,'Resepsionis Demo','resepsionis@hotel.test','081200000000','receptionist',1,NULL,'$2y$12$qnjLOq1Tfhlii4p6zmQMeukfh0XRR4Fs2WkOpDzRswPGokwAVKBMK',NULL,'2026-12-08 16:16:11','2026-12-08 17:03:05'),(3,'Housekeeping Demo','housekeeping@hotel.test','081200000000','housekeeping',1,NULL,'$2y$12$vuO46PFW1JqFVJRstUoKpebth9Sq7Cfn4ddfHqrvR1yqTMLaH8NDm',NULL,'2026-12-08 16:16:11','2026-12-08 17:03:05'),(4,'Tamu Demo','tamu@hotel.test','081200000000','guest',1,NULL,'$2y$12$.oW4bgQQ0LoucG2yQ3878ueUUP9WimnERKtDh1omUF/Y9hTiS47F6',NULL,'2026-12-08 16:16:11','2026-12-08 17:03:06'),(5,'Tamu 2','tamu2@hotel.test','081200000000','guest',1,NULL,'$2y$12$1KdduhSM6GEEtkc.jBbQUu6jiZOK9I0JnKzoVDOBBHRFuM3hQNPfi',NULL,'2026-12-08 16:37:48','2026-12-16 03:45:14'),(7,'Adam','resepsionis2@hotel.test','0987654321','receptionist',1,NULL,'$2y$12$2C/rDxx9IK7K7GIm76DlDeHyNDOnoxrqAh9IZAOHiZL72yxTfrZae',NULL,'2026-12-15 10:10:05','2026-12-15 10:10:05'),(8,'adam','adam@gmail.com','08912345678','guest',1,NULL,'$2y$12$jAv4Z98mRJ/ljLjY7c3dru7catM389qLLRTpae/4LgBeXeoQlhNTq',NULL,'2026-12-16 06:07:24','2026-12-16 06:07:24');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `voucher_usages`
--

DROP TABLE IF EXISTS `voucher_usages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `voucher_usages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `voucher_id` bigint(20) unsigned NOT NULL,
  `booking_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `discount_applied` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `voucher_usages_voucher_id_foreign` (`voucher_id`),
  KEY `voucher_usages_booking_id_foreign` (`booking_id`),
  KEY `voucher_usages_user_id_foreign` (`user_id`),
  CONSTRAINT `voucher_usages_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  CONSTRAINT `voucher_usages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `voucher_usages_voucher_id_foreign` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `voucher_usages`
--

LOCK TABLES `voucher_usages` WRITE;
/*!40000 ALTER TABLE `voucher_usages` DISABLE KEYS */;
/*!40000 ALTER TABLE `voucher_usages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vouchers`
--

DROP TABLE IF EXISTS `vouchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vouchers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `type` varchar(10) NOT NULL,
  `value` decimal(12,2) NOT NULL,
  `min_spend` decimal(12,2) NOT NULL DEFAULT 0.00,
  `max_discount` decimal(12,2) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `quota` int(10) unsigned DEFAULT NULL,
  `used_count` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vouchers_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vouchers`
--

LOCK TABLES `vouchers` WRITE;
/*!40000 ALTER TABLE `vouchers` DISABLE KEYS */;
INSERT INTO `vouchers` VALUES (1,'NATARU25','percent',25.00,1000000.00,500000.00,'2026-12-01','2027-01-31',100,0,1,'2026-12-08 16:16:11','2026-12-16 02:07:39'),(2,'HEMAT100','fixed',100000.00,500000.00,NULL,'2026-12-01','2027-12-31',NULL,0,1,'2026-12-08 16:16:11','2026-12-16 02:07:39'),(3,'STAYCATION10','percent',10.00,0.00,NULL,'2026-12-01','2027-12-31',100,0,1,'2026-12-16 07:44:40','2026-12-16 07:44:40');
/*!40000 ALTER TABLE `vouchers` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-16 14:56:44
