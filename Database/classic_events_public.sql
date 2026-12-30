-- Sanitized Event Management System schema and public demo catalogue.
-- Generated from the current schema; account, booking, contact, payment, and audit records are omitted.
-- Import into a new empty database named classic_events.

-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: classic_events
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
-- Table structure for table `admin`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `nm` varchar(10) NOT NULL,
  `pswd` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `anniversary`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `anniversary` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `img` varchar(1000) NOT NULL,
  `nm` varchar(200) NOT NULL,
  `price` int(10) NOT NULL,
  `archived_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `audit_logs`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `actor_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(80) NOT NULL,
  `entity_id` varchar(80) DEFAULT NULL,
  `details` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_entity` (`entity_type`,`entity_id`),
  KEY `actor_id` (`actor_id`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `birthday`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `birthday` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `img` varchar(1000) NOT NULL,
  `nm` varchar(200) NOT NULL,
  `price` int(10) NOT NULL,
  `archived_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `booking`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `nm` varchar(210) NOT NULL,
  `email` varchar(254) NOT NULL,
  `mo` varchar(20) NOT NULL,
  `theme` varchar(1000) NOT NULL,
  `thm_nm` varchar(300) NOT NULL,
  `event_type` varchar(80) DEFAULT NULL,
  `package_id` int(11) DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `date` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `payment_status` varchar(20) NOT NULL DEFAULT 'Pay Later',
  `payment_method` varchar(20) NOT NULL DEFAULT 'Pay Later',
  `reservation_expires_at` datetime DEFAULT NULL,
  `source_token` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `active_key` varchar(136) GENERATED ALWAYS AS (case when `status` in ('Pending','Confirmed','Completed') then concat(case when `package_source` = 'catalogue' then 'C' else concat('L',coalesce(`event_type`,'')) end,'|',coalesce(`package_id`,0),'|',coalesce(`date`,'')) else NULL end) STORED,
  `venue` varchar(180) DEFAULT NULL,
  `location` varchar(240) DEFAULT NULL,
  `guest_count` int(10) unsigned DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `package_source` enum('legacy','catalogue') DEFAULT NULL,
  `cancel_requested_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_booking_source_token` (`source_token`),
  UNIQUE KEY `uq_booking_active_reservation` (`active_key`),
  KEY `idx_booking_customer` (`customer_id`),
  KEY `idx_booking_availability` (`event_type`,`package_id`,`date`,`status`),
  KEY `idx_booking_payment_reservation` (`payment_method`,`payment_status`,`reservation_expires_at`),
  KEY `idx_booking_package_date` (`package_id`,`date`,`package_source`,`status`),
  KEY `idx_booking_date_status` (`date`,`status`),
  KEY `idx_ce_customer_dates` (`customer_id`,`date`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER IF NOT EXISTS ce_booking_owner_insert BEFORE INSERT ON booking
FOR EACH ROW
BEGIN
    DECLARE owner_id INT DEFAULT NULL;
    SELECT id INTO owner_id FROM registration WHERE id=NEW.customer_id AND active=1 LOCK IN SHARE MODE;
    IF owner_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='An active customer is required for new bookings';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER IF NOT EXISTS ce_booking_owner_update BEFORE UPDATE ON booking
FOR EACH ROW
BEGIN
    IF NOT (NEW.customer_id <=> OLD.customer_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Booking ownership cannot be reassigned';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `booking_addons`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_addons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `service_type` enum('Catering','Photography','Other') NOT NULL,
  `service_id` int(11) NOT NULL,
  `service_name` varchar(120) NOT NULL,
  `quantity` int(11) NOT NULL CHECK (`quantity` > 0),
  `unit_price_snapshot` decimal(12,2) NOT NULL CHECK (`unit_price_snapshot` >= 0),
  `line_total` decimal(14,2) NOT NULL CHECK (`line_total` >= 0),
  `special_requirements` text NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `booking_services` (`booking_id`,`service_type`),
  CONSTRAINT `booking_addons_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `booking_catalogue_addons`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_catalogue_addons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `item_code` varchar(40) NOT NULL,
  `item_name` varchar(160) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1 CHECK (`quantity` >= 1),
  `unit_price_snapshot` decimal(12,2) NOT NULL CHECK (`unit_price_snapshot` >= 0),
  `line_total` decimal(14,2) NOT NULL CHECK (`line_total` >= 0),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_booking_service` (`booking_id`,`item_id`),
  KEY `booking_addon` (`booking_id`),
  KEY `item_id` (`item_id`),
  CONSTRAINT `booking_catalogue_addons_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`) ON DELETE CASCADE,
  CONSTRAINT `booking_catalogue_addons_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `catalogue_items` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bookings`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reference` varchar(40) NOT NULL,
  `user_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `event_title` varchar(120) NOT NULL,
  `package_name` varchar(100) NOT NULL,
  `resource` varchar(80) NOT NULL,
  `event_date` date NOT NULL,
  `event_time` time NOT NULL,
  `venue` varchar(255) NOT NULL,
  `guests` int(11) NOT NULL,
  `requirements` text NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `status` enum('Pending','Approved','Rejected','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
  `payment_method` varchar(40) NOT NULL DEFAULT 'Pay later',
  `payment_status` varchar(40) NOT NULL DEFAULT 'Unpaid',
  `request_key` char(64) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  UNIQUE KEY `request_key` (`request_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `catalogue_categories`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `catalogue_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name` varchar(80) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `catalogue_favourites`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `catalogue_favourites` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_favourite` (`customer_id`,`item_id`),
  KEY `favourite_items` (`item_id`),
  CONSTRAINT `catalogue_favourites_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `catalogue_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `catalogue_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `catalogue_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `unique_code` varchar(40) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(160) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `short_description` varchar(255) NOT NULL,
  `detailed_description` text NOT NULL,
  `included_services` text NOT NULL,
  `excluded_services` text NOT NULL DEFAULT '',
  `starting_price` decimal(12,2) NOT NULL CHECK (`starting_price` >= 0),
  `pricing_unit` varchar(40) NOT NULL,
  `suitable_event` varchar(160) NOT NULL,
  `guest_capacity` int(11) DEFAULT NULL,
  `availability_status` enum('Available','Limited','Unavailable') NOT NULL DEFAULT 'Available',
  `image` varchar(255) NOT NULL DEFAULT 'light.jpg',
  `image_alt` varchar(255) NOT NULL,
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `demo_catalogue` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_code` (`unique_code`),
  UNIQUE KEY `slug` (`slug`),
  UNIQUE KEY `category_name` (`category_id`,`name`),
  KEY `catalogue_search` (`active`,`category_id`,`starting_price`,`featured`),
  CONSTRAINT `catalogue_items_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `catalogue_categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `catalogue_packages`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `catalogue_packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` int(11) NOT NULL,
  `tier` enum('BASIC','STANDARD','PREMIUM','LUXURY') NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text NOT NULL,
  `inclusions` text NOT NULL,
  `decoration_options` text NOT NULL,
  `price` decimal(12,2) NOT NULL CHECK (`price` >= 0),
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_tier` (`item_id`,`tier`),
  KEY `item_price` (`item_id`,`active`,`price`),
  CONSTRAINT `catalogue_packages_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `catalogue_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `catering_menu_items`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `catering_menu_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `package_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `dietary_type` enum('Vegetarian','Non-Veg','Vegan','Other') NOT NULL DEFAULT 'Vegetarian',
  `description` text NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `menu_package` (`package_id`,`active`),
  CONSTRAINT `catering_menu_items_ibfk_1` FOREIGN KEY (`package_id`) REFERENCES `catering_packages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `catering_packages`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `catering_packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `menu_type` enum('Vegetarian','Non-Veg','Mixed') NOT NULL,
  `description` text NOT NULL,
  `price_per_plate` decimal(10,2) NOT NULL CHECK (`price_per_plate` >= 0),
  `min_guests` int(11) NOT NULL DEFAULT 1 CHECK (`min_guests` > 0),
  `max_guests` int(11) DEFAULT NULL,
  `image` varchar(255) NOT NULL DEFAULT 'light.jpg',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catering_name` (`name`),
  KEY `catering_available` (`active`,`menu_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ce_booking_log`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ce_booking_log` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `status` varchar(24) NOT NULL,
  `payment_status` varchar(24) NOT NULL,
  `updated_by_admin_id` int(11) DEFAULT NULL,
  `notes` varchar(500) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ce_log_booking` (`booking_id`,`created_at`),
  KEY `updated_by_admin_id` (`updated_by_admin_id`),
  CONSTRAINT `ce_booking_log_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`),
  CONSTRAINT `ce_booking_log_ibfk_2` FOREIGN KEY (`updated_by_admin_id`) REFERENCES `admin` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ce_payment_attempts`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ce_payment_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_order_id` bigint(20) unsigned NOT NULL,
  `provider_payment_id` varchar(190) NOT NULL,
  `amount_paise` bigint(20) unsigned NOT NULL,
  `captured_amount_paise` bigint(20) unsigned DEFAULT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `status` enum('Created','Authorized','Captured','Failed','Expired') NOT NULL,
  `reconciliation_status` enum('None','Refund Required') NOT NULL DEFAULT 'None',
  `method` varchar(40) DEFAULT NULL,
  `transaction_reference` varchar(190) DEFAULT NULL,
  `failure_code` varchar(100) DEFAULT NULL,
  `captured_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ce_payment_provider_payment` (`provider_payment_id`),
  KEY `idx_ce_payment_attempt_order_status` (`payment_order_id`,`status`),
  KEY `idx_ce_payment_attempt_status_created` (`status`,`created_at`),
  KEY `idx_ce_payment_attempt_reconciliation` (`reconciliation_status`,`created_at`),
  CONSTRAINT `fk_ce_payment_attempt_order` FOREIGN KEY (`payment_order_id`) REFERENCES `ce_payment_orders` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ce_payment_events`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ce_payment_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_order_id` bigint(20) unsigned NOT NULL,
  `payment_attempt_id` bigint(20) unsigned DEFAULT NULL,
  `idempotency_key` char(64) NOT NULL,
  `provider_event_id` varchar(190) DEFAULT NULL,
  `event_type` varchar(100) NOT NULL,
  `status` varchar(40) NOT NULL,
  `amount_paise` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ce_payment_event_key` (`idempotency_key`),
  KEY `idx_ce_payment_event_timeline` (`payment_order_id`,`created_at`),
  KEY `fk_ce_payment_event_attempt` (`payment_attempt_id`),
  CONSTRAINT `fk_ce_payment_event_attempt` FOREIGN KEY (`payment_attempt_id`) REFERENCES `ce_payment_attempts` (`id`),
  CONSTRAINT `fk_ce_payment_event_order` FOREIGN KEY (`payment_order_id`) REFERENCES `ce_payment_orders` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ce_payment_orders`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ce_payment_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `provider_order_id` varchar(190) NOT NULL,
  `amount_paise` bigint(20) unsigned NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `status` enum('Created','Paid','Expired') NOT NULL DEFAULT 'Created',
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ce_payment_order` (`provider_order_id`),
  KEY `idx_ce_payment_booking_status` (`booking_id`,`status`,`created_at`),
  CONSTRAINT `fk_ce_payment_booking` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ce_payment_refunds`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ce_payment_refunds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_attempt_id` bigint(20) unsigned NOT NULL,
  `provider_refund_id` varchar(190) DEFAULT NULL,
  `receipt` varchar(40) NOT NULL,
  `request_key` char(64) NOT NULL,
  `amount_paise` bigint(20) unsigned NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `status` enum('Pending','Processed','Failed') NOT NULL DEFAULT 'Pending',
  `reason` varchar(255) NOT NULL,
  `failure_code` varchar(100) DEFAULT NULL,
  `requested_by_admin_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `processed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ce_payment_refund_receipt` (`receipt`),
  UNIQUE KEY `uq_ce_payment_refund_request` (`request_key`),
  UNIQUE KEY `uq_ce_payment_refund_provider` (`provider_refund_id`),
  KEY `idx_ce_payment_refund_attempt_status` (`payment_attempt_id`,`status`,`created_at`),
  KEY `fk_ce_payment_refund_admin` (`requested_by_admin_id`),
  CONSTRAINT `fk_ce_payment_refund_admin` FOREIGN KEY (`requested_by_admin_id`) REFERENCES `admin` (`id`),
  CONSTRAINT `fk_ce_payment_refund_attempt` FOREIGN KEY (`payment_attempt_id`) REFERENCES `ce_payment_attempts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ce_payment_webhook_events`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ce_payment_webhook_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `provider` varchar(40) NOT NULL DEFAULT 'Razorpay',
  `event_id` varchar(190) NOT NULL,
  `event_type` varchar(100) NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `processing_status` enum('Received','Processed','Failed','Ignored') NOT NULL DEFAULT 'Received',
  `processing_error` varchar(255) DEFAULT NULL,
  `received_at` datetime NOT NULL DEFAULT current_timestamp(),
  `processed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ce_webhook_provider_event` (`provider`,`event_id`),
  KEY `idx_ce_webhook_status_received` (`processing_status`,`received_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ce_rate_limits`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ce_rate_limits` (
  `bucket` binary(32) NOT NULL,
  `started_at` datetime NOT NULL,
  `attempts` int(10) unsigned NOT NULL,
  PRIMARY KEY (`bucket`),
  KEY `ce_rate_age` (`started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ce_settings`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ce_settings` (
  `id` tinyint(4) NOT NULL CHECK (`id` = 1),
  `contact_email` varchar(190) NOT NULL DEFAULT '',
  `contact_phone` varchar(30) NOT NULL DEFAULT '',
  `office_hours` varchar(100) NOT NULL DEFAULT '',
  `office_address` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ce_vendor_jobs`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ce_vendor_jobs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `vendor_id` int(11) NOT NULL,
  `service_name` varchar(120) NOT NULL,
  `event_date` date NOT NULL,
  `status` enum('Pending','Accepted','Rejected','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `agreed_cost` decimal(12,2) NOT NULL CHECK (`agreed_cost` >= 0),
  `payout_reference` varchar(100) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `active_date` date GENERATED ALWAYS AS (case when `status` in ('Rejected','Cancelled') then NULL else `event_date` end) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vendor_schedule` (`vendor_id`,`active_date`),
  UNIQUE KEY `payout_ref` (`payout_reference`),
  KEY `vendor_booking` (`booking_id`,`status`),
  CONSTRAINT `ce_vendor_jobs_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`),
  CONSTRAINT `ce_vendor_jobs_ibfk_2` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `ce_vendor_services`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ce_vendor_services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `vendor_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(500) NOT NULL,
  `price` decimal(12,2) NOT NULL CHECK (`price` >= 0),
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vendor_service` (`vendor_id`,`name`),
  CONSTRAINT `ce_vendor_services_ibfk_1` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `feedback`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `unm` varchar(130) NOT NULL,
  `email` varchar(190) NOT NULL,
  `comment` varchar(5000) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `rating` tinyint(3) unsigned DEFAULT NULL CHECK (`rating` between 1 and 5),
  `archived_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_feedback_booking` (`booking_id`),
  CONSTRAINT `fk_ce_feedback_booking` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `login`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `unm` varchar(39) NOT NULL,
  `pswd` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_login_username` (`unm`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `notification_preferences`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_preferences` (
  `user_id` int(11) NOT NULL,
  `whatsapp_opt_in` tinyint(1) NOT NULL DEFAULT 0,
  `sms_opt_in` tinyint(1) NOT NULL DEFAULT 0,
  `email_opt_in` tinyint(1) NOT NULL DEFAULT 1,
  `booking_updates` tinyint(1) NOT NULL DEFAULT 1,
  `payment_updates` tinyint(1) NOT NULL DEFAULT 1,
  `event_reminders` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  CONSTRAINT `notification_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `notifications`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `channel` enum('email','whatsapp','sms') NOT NULL,
  `template_name` varchar(80) NOT NULL,
  `recipient` varchar(190) NOT NULL,
  `subject` varchar(190) DEFAULT NULL,
  `body` text NOT NULL,
  `provider` varchar(40) NOT NULL DEFAULT 'mock',
  `provider_message_id` varchar(190) DEFAULT NULL,
  `status` enum('Pending','Sent','Delivered','Failed','Cancelled') NOT NULL DEFAULT 'Pending',
  `attempts` int(11) NOT NULL DEFAULT 0,
  `next_attempt_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `idempotency_key` char(64) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_idempotency` (`idempotency_key`),
  KEY `notification_queue` (`channel`,`status`,`next_attempt_at`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `otherevent`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `otherevent` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `img` varchar(1000) NOT NULL,
  `nm` varchar(2000) NOT NULL,
  `price` int(10) NOT NULL,
  `archived_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `password_reset_tokens`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `reset_lookup` (`user_id`,`expires_at`),
  CONSTRAINT `password_reset_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `payment_transactions`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `payment_id` int(11) NOT NULL,
  `kind` enum('Order','Authorization','Capture','Failure','Refund','Manual') NOT NULL,
  `provider_event_id` varchar(190) DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL CHECK (`amount` >= 0),
  `status` varchar(40) NOT NULL,
  `raw_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_payload`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `provider_event` (`provider_event_id`),
  KEY `payment_history` (`payment_id`,`created_at`),
  CONSTRAINT `payment_transactions_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `payment_webhook_events`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_webhook_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `provider` varchar(40) NOT NULL DEFAULT 'Razorpay',
  `event_id` varchar(190) NOT NULL,
  `event_type` varchar(100) NOT NULL,
  `payload_hash` char(64) NOT NULL,
  `processed_at` datetime DEFAULT NULL,
  `processing_error` text DEFAULT NULL,
  `received_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `webhook_event` (`provider`,`event_id`),
  KEY `webhook_pending` (`processed_at`,`received_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `payments`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `provider` varchar(40) NOT NULL DEFAULT 'Razorpay',
  `provider_order_id` varchar(190) DEFAULT NULL,
  `provider_payment_id` varchar(190) DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL CHECK (`amount` >= 0),
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `status` enum('Pending','Authorized','Paid','Failed','Refunded','Partially_Refunded') NOT NULL DEFAULT 'Pending',
  `method` varchar(40) DEFAULT NULL,
  `transaction_reference` varchar(190) DEFAULT NULL,
  `captured_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `provider_payment` (`provider_payment_id`),
  UNIQUE KEY `booking_provider_order` (`booking_id`,`provider_order_id`),
  KEY `payment_status` (`status`,`created_at`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `photography_packages`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `photography_packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `package_type` enum('Traditional','Candid','Videography','Pre-Wedding','Album','Combined') NOT NULL,
  `description` text NOT NULL,
  `price` decimal(12,2) NOT NULL CHECK (`price` >= 0),
  `coverage_hours` int(11) NOT NULL DEFAULT 1 CHECK (`coverage_hours` > 0),
  `image` varchar(255) NOT NULL DEFAULT 'light.jpg',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `photography_name` (`name`),
  KEY `photography_available` (`active`,`package_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `refunds`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `refunds` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `payment_id` int(11) NOT NULL,
  `provider_refund_id` varchar(190) DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL CHECK (`amount` >= 0),
  `reason` varchar(255) NOT NULL,
  `status` enum('Pending','Processed','Failed') NOT NULL DEFAULT 'Pending',
  `authorized_by` int(11) DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `provider_refund` (`provider_refund_id`),
  KEY `payment_id` (`payment_id`),
  KEY `authorized_by` (`authorized_by`),
  CONSTRAINT `refunds_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`),
  CONSTRAINT `refunds_ibfk_2` FOREIGN KEY (`authorized_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `registration`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `registration` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nm` varchar(60) NOT NULL,
  `surnm` varchar(60) NOT NULL,
  `unm` varchar(30) NOT NULL,
  `email` varchar(190) NOT NULL,
  `pswd` varchar(255) NOT NULL,
  `mo` varchar(20) NOT NULL,
  `gen` tinyint(1) NOT NULL,
  `adrs` varchar(255) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `notifications_read_at` datetime DEFAULT NULL,
  `session_version` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_registration_email` (`email`),
  UNIQUE KEY `uq_registration_username` (`unm`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER IF NOT EXISTS ce_registration_no_reuse AFTER INSERT ON registration
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM booking WHERE customer_id=NEW.id LOCK IN SHARE MODE)
       OR EXISTS (SELECT 1 FROM catalogue_favourites WHERE customer_id=NEW.id LOCK IN SHARE MODE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Customer identifier belongs to historical records';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER IF NOT EXISTS ce_registration_preserve_id BEFORE UPDATE ON registration
FOR EACH ROW
BEGIN
    IF NEW.id <> OLD.id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Customer identifiers are permanent';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER IF NOT EXISTS ce_registration_history BEFORE DELETE ON registration
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM booking WHERE customer_id=OLD.id LOCK IN SHARE MODE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Deactivate customers with booking history';
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `temp`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `temp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `img` varchar(500) NOT NULL,
  `nm` varchar(200) NOT NULL,
  `price` int(10) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `users`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(20) NOT NULL DEFAULT '',
  `address` varchar(255) NOT NULL DEFAULT '',
  `password_hash` varchar(255) NOT NULL,
  `role` enum('customer','admin','vendor') NOT NULL DEFAULT 'customer',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `session_version` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `vendor_assignments`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vendor_assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `vendor_id` int(11) NOT NULL,
  `status` enum('Pending','Accepted','Rejected','In Progress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `agreed_cost` decimal(14,2) NOT NULL DEFAULT 0.00 CHECK (`agreed_cost` >= 0),
  `payment_status` enum('Pending','Partially Paid','Paid','Cancelled') NOT NULL DEFAULT 'Pending',
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  `responded_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_vendor` (`booking_id`,`vendor_id`),
  KEY `assignment_status` (`vendor_id`,`status`,`assigned_at`),
  CONSTRAINT `vendor_assignments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  CONSTRAINT `vendor_assignments_ibfk_2` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `vendor_availability`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vendor_availability` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `vendor_id` int(11) NOT NULL,
  `available_date` date NOT NULL,
  `available` tinyint(1) NOT NULL DEFAULT 1,
  `note` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `vendor_day` (`vendor_id`,`available_date`),
  CONSTRAINT `vendor_availability_ibfk_1` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `vendor_payment_records`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vendor_payment_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `assignment_id` int(11) NOT NULL,
  `amount` decimal(14,2) NOT NULL CHECK (`amount` >= 0),
  `status` enum('Pending','Paid','Reversed') NOT NULL DEFAULT 'Pending',
  `reference` varchar(190) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `assignment_id` (`assignment_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `vendor_payment_records_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `vendor_assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vendor_payment_records_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `vendors`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vendors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `category` enum('Catering','Photography','Decoration','DJ and Music','Venue Management','Lighting','Other') NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` varchar(255) NOT NULL DEFAULT '',
  `pricing_notes` text NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `listed` tinyint(1) NOT NULL DEFAULT 0,
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `ce_vendor_account` (`user_id`),
  KEY `vendor_category` (`category`,`active`),
  CONSTRAINT `vendors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `wedding`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wedding` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `img` varchar(1000) NOT NULL,
  `nm` varchar(200) NOT NULL,
  `price` int(10) NOT NULL,
  `archived_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping events for database 'classic_events'
--

--
-- Dumping routines for database 'classic_events'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-30 11:25:23

-- Public demo catalogue data only.

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

/*!40000 ALTER TABLE `catalogue_categories` DISABLE KEYS */;
INSERT INTO `catalogue_categories` (`id`, `code`, `name`, `active`) VALUES (1,'WEDDING','Wedding',1),(2,'BIRTHDAY','Birthday',1),(3,'ANNIVERSARY','Anniversary',1),(4,'OTHER','Other Events',1),(5,'CATERING','Catering',1),(6,'PHOTOGRAPHY','Photography',1),(7,'ADDITIONAL','Additional Services',1);
/*!40000 ALTER TABLE `catalogue_categories` ENABLE KEYS */;

/*!40000 ALTER TABLE `catalogue_items` DISABLE KEYS */;
INSERT INTO `catalogue_items` (`id`, `unique_code`, `category_id`, `name`, `slug`, `short_description`, `detailed_description`, `included_services`, `excluded_services`, `starting_price`, `pricing_unit`, `suitable_event`, `guest_capacity`, `availability_status`, `image`, `image_alt`, `featured`, `active`, `demo_catalogue`, `created_at`, `updated_at`) VALUES (1,'CE-WEDDING-01',1,'Royal Maharaja Wedding','royal-maharaja-wedding','Royal Maharaja Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Royal Maharaja Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',76000.00,'starting package','0',300,'Available','cs_wedding7.JPG','Royal Maharaja Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(2,'CE-WEDDING-02',1,'Traditional Maharashtrian Wedding','traditional-maharashtrian-wedding','Traditional Maharashtrian Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Traditional Maharashtrian Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',77000.00,'starting package','0',300,'Available','cs_wedding4.jpg','Traditional Maharashtrian Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(3,'CE-WEDDING-03',1,'South Indian Wedding','south-indian-wedding','South Indian Wedding is a professionally styled, configurable Indian celebration concept.','A detailed South Indian Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',78000.00,'starting package','0',300,'Available','cs_wedding_mandap.JPG','South Indian Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(4,'CE-WEDDING-04',1,'Punjabi Wedding','punjabi-wedding','Punjabi Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Punjabi Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',79000.00,'starting package','0',300,'Available','cs_wedding_madap2.JPG','Punjabi Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(5,'CE-WEDDING-05',1,'Rajasthani Wedding','rajasthani-wedding','Rajasthani Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Rajasthani Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',75000.00,'starting package','0',300,'Available','cs_wedding1.JPG','Rajasthani Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(6,'CE-WEDDING-06',1,'Beach Wedding','beach-wedding','Beach Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Beach Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',76000.00,'starting package','0',300,'Available','cs_wedding2.JPG','Beach Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(7,'CE-WEDDING-07',1,'Destination Wedding','destination-wedding','Destination Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Destination Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',77000.00,'starting package','0',300,'Available','cs_wedding3.JPG','Destination Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(8,'CE-WEDDING-08',1,'Garden Wedding','garden-wedding','Garden Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Garden Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',78000.00,'starting package','0',300,'Available','cs_wedding5.jpg','Garden Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(9,'CE-WEDDING-09',1,'Luxury Golden Wedding','luxury-golden-wedding','Luxury Golden Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Luxury Golden Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',79000.00,'starting package','0',300,'Available','cs_wedding6.jpg','Luxury Golden Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(10,'CE-WEDDING-10',1,'Floral Wedding','floral-wedding','Floral Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Floral Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',75000.00,'starting package','0',300,'Available','cs_wedding7.JPG','Floral Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(11,'CE-WEDDING-11',1,'Palace Wedding','palace-wedding','Palace Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Palace Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',76000.00,'starting package','0',300,'Available','cs_wedding4.jpg','Palace Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(12,'CE-WEDDING-12',1,'Vintage Wedding','vintage-wedding','Vintage Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Vintage Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',77000.00,'starting package','0',300,'Available','cs_wedding_mandap.JPG','Vintage Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(13,'CE-WEDDING-13',1,'Modern Minimalist Wedding','modern-minimalist-wedding','Modern Minimalist Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Modern Minimalist Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',78000.00,'starting package','0',300,'Available','cs_wedding_madap2.JPG','Modern Minimalist Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(14,'CE-WEDDING-14',1,'Bohemian Wedding','bohemian-wedding','Bohemian Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Bohemian Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',79000.00,'starting package','0',300,'Available','cs_wedding1.JPG','Bohemian Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(15,'CE-WEDDING-15',1,'White and Gold Wedding','white-and-gold-wedding','White and Gold Wedding is a professionally styled, configurable Indian celebration concept.','A detailed White and Gold Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',75000.00,'starting package','0',300,'Available','cs_wedding2.JPG','White and Gold Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(16,'CE-WEDDING-16',1,'Fairy Tale Wedding','fairy-tale-wedding','Fairy Tale Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Fairy Tale Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',76000.00,'starting package','0',300,'Available','cs_wedding3.JPG','Fairy Tale Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:48'),(17,'CE-WEDDING-17',1,'Peacock Wedding','peacock-wedding','Peacock Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Peacock Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',77000.00,'starting package','0',300,'Available','cs_wedding5.jpg','Peacock Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:49'),(18,'CE-WEDDING-18',1,'Bollywood Wedding','bollywood-wedding','Bollywood Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Bollywood Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',78000.00,'starting package','0',300,'Available','cs_wedding6.jpg','Bollywood Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:49'),(19,'CE-WEDDING-19',1,'Rustic Wedding','rustic-wedding','Rustic Wedding is a professionally styled, configurable Indian celebration concept.','A detailed Rustic Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',79000.00,'starting package','0',300,'Available','cs_wedding7.JPG','Rustic Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:49'),(20,'CE-WEDDING-20',1,'LED Crystal Wedding','led-crystal-wedding','LED Crystal Wedding is a professionally styled, configurable Indian celebration concept.','A detailed LED Crystal Wedding concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',75000.00,'starting package','0',300,'Available','cs_wedding4.jpg','LED Crystal Wedding event theme',1,1,1,'2026-12-25 10:52:59','2026-12-25 12:09:49'),(21,'CE-BIRTHDAY-01',2,'Jungle Safari','jungle-safari','Jungle Safari is a professionally styled, configurable Indian celebration concept.','A detailed Jungle Safari concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',13000.00,'starting package','0',100,'Available','cs_birthday.jpg','Jungle Safari event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(22,'CE-BIRTHDAY-02',2,'Princess Castle','princess-castle','Princess Castle is a professionally styled, configurable Indian celebration concept.','A detailed Princess Castle concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',14000.00,'starting package','0',100,'Available','cs_birthday1.jpg','Princess Castle event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(23,'CE-BIRTHDAY-03',2,'Space Galaxy','space-galaxy','Space Galaxy is a professionally styled, configurable Indian celebration concept.','A detailed Space Galaxy concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',15000.00,'starting package','0',100,'Available','cs_birthday2.jpg','Space Galaxy event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(24,'CE-BIRTHDAY-04',2,'Cartoon Carnival','cartoon-carnival','Cartoon Carnival is a professionally styled, configurable Indian celebration concept.','A detailed Cartoon Carnival concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',16000.00,'starting package','0',100,'Available','cs_birthday3.jpg','Cartoon Carnival event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(25,'CE-BIRTHDAY-05',2,'Unicorn Fantasy','unicorn-fantasy','Unicorn Fantasy is a professionally styled, configurable Indian celebration concept.','A detailed Unicorn Fantasy concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',12000.00,'starting package','0',100,'Available','cs_birthday4.jpg','Unicorn Fantasy event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(26,'CE-BIRTHDAY-06',2,'Butterfly Garden','butterfly-garden','Butterfly Garden is a professionally styled, configurable Indian celebration concept.','A detailed Butterfly Garden concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',13000.00,'starting package','0',100,'Available','cs_birthday5.jpg','Butterfly Garden event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(27,'CE-BIRTHDAY-07',2,'Superhero Party','superhero-party','Superhero Party is a professionally styled, configurable Indian celebration concept.','A detailed Superhero Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',14000.00,'starting package','0',100,'Available','cs_birthday6.jpg','Superhero Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(28,'CE-BIRTHDAY-08',2,'Racing Cars','racing-cars','Racing Cars is a professionally styled, configurable Indian celebration concept.','A detailed Racing Cars concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',15000.00,'starting package','0',100,'Available','cs_birthday7.JPG','Racing Cars event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(29,'CE-BIRTHDAY-09',2,'Dinosaur World','dinosaur-world','Dinosaur World is a professionally styled, configurable Indian celebration concept.','A detailed Dinosaur World concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',16000.00,'starting package','0',100,'Available','cs_themeparty1.jpg','Dinosaur World event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(30,'CE-BIRTHDAY-10',2,'Teddy Bear','teddy-bear','Teddy Bear is a professionally styled, configurable Indian celebration concept.','A detailed Teddy Bear concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',12000.00,'starting package','0',100,'Available','cs_minion.jpg','Teddy Bear event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(31,'CE-BIRTHDAY-11',2,'Rainbow Party','rainbow-party','Rainbow Party is a professionally styled, configurable Indian celebration concept.','A detailed Rainbow Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',13000.00,'starting package','0',100,'Available','cs_birthday.jpg','Rainbow Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(32,'CE-BIRTHDAY-12',2,'Underwater World','underwater-world','Underwater World is a professionally styled, configurable Indian celebration concept.','A detailed Underwater World concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',14000.00,'starting package','0',100,'Available','cs_birthday1.jpg','Underwater World event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(33,'CE-BIRTHDAY-13',2,'Football Party','football-party','Football Party is a professionally styled, configurable Indian celebration concept.','A detailed Football Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',15000.00,'starting package','0',100,'Available','cs_birthday2.jpg','Football Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(34,'CE-BIRTHDAY-14',2,'Cricket Celebration','cricket-celebration','Cricket Celebration is a professionally styled, configurable Indian celebration concept.','A detailed Cricket Celebration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',16000.00,'starting package','0',100,'Available','cs_birthday3.jpg','Cricket Celebration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(35,'CE-BIRTHDAY-15',2,'Neon Party','neon-party','Neon Party is a professionally styled, configurable Indian celebration concept.','A detailed Neon Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',12000.00,'starting package','0',100,'Available','cs_birthday4.jpg','Neon Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(36,'CE-BIRTHDAY-16',2,'Black and Gold Party','black-and-gold-party','Black and Gold Party is a professionally styled, configurable Indian celebration concept.','A detailed Black and Gold Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',13000.00,'starting package','0',100,'Available','cs_birthday5.jpg','Black and Gold Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(37,'CE-BIRTHDAY-17',2,'First Birthday','first-birthday','First Birthday is a professionally styled, configurable Indian celebration concept.','A detailed First Birthday concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',14000.00,'starting package','0',100,'Available','cs_birthday6.jpg','First Birthday event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(38,'CE-BIRTHDAY-18',2,'Sweet Sixteen','sweet-sixteen','Sweet Sixteen is a professionally styled, configurable Indian celebration concept.','A detailed Sweet Sixteen concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',15000.00,'starting package','0',100,'Available','cs_birthday7.JPG','Sweet Sixteen event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(39,'CE-BIRTHDAY-19',2,'Bollywood Night','bollywood-night','Bollywood Night is a professionally styled, configurable Indian celebration concept.','A detailed Bollywood Night concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',16000.00,'starting package','0',100,'Available','cs_themeparty1.jpg','Bollywood Night event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(40,'CE-BIRTHDAY-20',2,'Luxury Rooftop Party','luxury-rooftop-party','Luxury Rooftop Party is a professionally styled, configurable Indian celebration concept.','A detailed Luxury Rooftop Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',12000.00,'starting package','0',100,'Available','cs_minion.jpg','Luxury Rooftop Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(41,'CE-ANNIVERSARY-01',3,'Romantic Candlelight','romantic-candlelight','Romantic Candlelight is a professionally styled, configurable Indian celebration concept.','A detailed Romantic Candlelight concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',19000.00,'starting package','0',150,'Available','cs_anniversary.JPG','Romantic Candlelight event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(42,'CE-ANNIVERSARY-02',3,'Red Rose Celebration','red-rose-celebration','Red Rose Celebration is a professionally styled, configurable Indian celebration concept.','A detailed Red Rose Celebration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',20000.00,'starting package','0',150,'Available','cs_anniversary1.JPG','Red Rose Celebration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(43,'CE-ANNIVERSARY-03',3,'Silver Jubilee','silver-jubilee','Silver Jubilee is a professionally styled, configurable Indian celebration concept.','A detailed Silver Jubilee concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',21000.00,'starting package','0',150,'Available','cs_anniversary2.JPG','Silver Jubilee event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(44,'CE-ANNIVERSARY-04',3,'Golden Jubilee','golden-jubilee','Golden Jubilee is a professionally styled, configurable Indian celebration concept.','A detailed Golden Jubilee concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',22000.00,'starting package','0',150,'Available','cs_anniversary3.jpg','Golden Jubilee event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(45,'CE-ANNIVERSARY-05',3,'Diamond Jubilee','diamond-jubilee','Diamond Jubilee is a professionally styled, configurable Indian celebration concept.','A detailed Diamond Jubilee concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',18000.00,'starting package','0',150,'Available','cs_anniversary4.jpg','Diamond Jubilee event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(46,'CE-ANNIVERSARY-06',3,'Romantic Garden','romantic-garden','Romantic Garden is a professionally styled, configurable Indian celebration concept.','A detailed Romantic Garden concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',19000.00,'starting package','0',150,'Available','cs_annivesary1.JPG','Romantic Garden event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(47,'CE-ANNIVERSARY-07',3,'Beach Celebration','beach-celebration','Beach Celebration is a professionally styled, configurable Indian celebration concept.','A detailed Beach Celebration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',20000.00,'starting package','0',150,'Available','light.jpg','Beach Celebration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(48,'CE-ANNIVERSARY-08',3,'Couple Memory Lane','couple-memory-lane','Couple Memory Lane is a professionally styled, configurable Indian celebration concept.','A detailed Couple Memory Lane concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',21000.00,'starting package','0',150,'Available','light.jpg','Couple Memory Lane event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(49,'CE-ANNIVERSARY-09',3,'Luxury Dinner','luxury-dinner','Luxury Dinner is a professionally styled, configurable Indian celebration concept.','A detailed Luxury Dinner concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',22000.00,'starting package','0',150,'Available','cs_anniversary.JPG','Luxury Dinner event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(50,'CE-ANNIVERSARY-10',3,'Surprise Anniversary','surprise-anniversary','Surprise Anniversary is a professionally styled, configurable Indian celebration concept.','A detailed Surprise Anniversary concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',18000.00,'starting package','0',150,'Available','cs_anniversary1.JPG','Surprise Anniversary event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(51,'CE-ANNIVERSARY-11',3,'Vintage Romance','vintage-romance','Vintage Romance is a professionally styled, configurable Indian celebration concept.','A detailed Vintage Romance concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',19000.00,'starting package','0',150,'Available','cs_anniversary2.JPG','Vintage Romance event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:49'),(52,'CE-ANNIVERSARY-12',3,'Heart Balloon Decoration','heart-balloon-decoration','Heart Balloon Decoration is a professionally styled, configurable Indian celebration concept.','A detailed Heart Balloon Decoration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',20000.00,'starting package','0',150,'Available','cs_anniversary3.jpg','Heart Balloon Decoration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(53,'CE-ANNIVERSARY-13',3,'Fairy Light Celebration','fairy-light-celebration','Fairy Light Celebration is a professionally styled, configurable Indian celebration concept.','A detailed Fairy Light Celebration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',21000.00,'starting package','0',150,'Available','cs_anniversary4.jpg','Fairy Light Celebration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(54,'CE-ANNIVERSARY-14',3,'Royal Couple Celebration','royal-couple-celebration','Royal Couple Celebration is a professionally styled, configurable Indian celebration concept.','A detailed Royal Couple Celebration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',22000.00,'starting package','0',150,'Available','cs_annivesary1.JPG','Royal Couple Celebration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(55,'CE-ANNIVERSARY-15',3,'Rooftop Romance','rooftop-romance','Rooftop Romance is a professionally styled, configurable Indian celebration concept.','A detailed Rooftop Romance concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',18000.00,'starting package','0',150,'Available','light.jpg','Rooftop Romance event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(56,'CE-OTHER-01',4,'Engagement Ceremony','engagement-ceremony','Engagement Ceremony is a professionally styled, configurable Indian celebration concept.','A detailed Engagement Ceremony concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',26000.00,'starting package','0',200,'Available','cs_event.jpg','Engagement Ceremony event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(57,'CE-OTHER-02',4,'Haldi Ceremony','haldi-ceremony','Haldi Ceremony is a professionally styled, configurable Indian celebration concept.','A detailed Haldi Ceremony concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',27000.00,'starting package','0',200,'Available','cs_eno1.JPG','Haldi Ceremony event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(58,'CE-OTHER-03',4,'Mehendi Ceremony','mehendi-ceremony','Mehendi Ceremony is a professionally styled, configurable Indian celebration concept.','A detailed Mehendi Ceremony concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',28000.00,'starting package','0',200,'Available','cs_eno2.JPG','Mehendi Ceremony event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(59,'CE-OTHER-04',4,'Sangeet Night','sangeet-night','Sangeet Night is a professionally styled, configurable Indian celebration concept.','A detailed Sangeet Night concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',29000.00,'starting package','0',200,'Available','banner.jpg','Sangeet Night event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(60,'CE-OTHER-05',4,'Wedding Reception','wedding-reception','Wedding Reception is a professionally styled, configurable Indian celebration concept.','A detailed Wedding Reception concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',25000.00,'starting package','0',200,'Available','banner1.jpg','Wedding Reception event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(61,'CE-OTHER-06',4,'Baby Shower','baby-shower','Baby Shower is a professionally styled, configurable Indian celebration concept.','A detailed Baby Shower concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',26000.00,'starting package','0',200,'Available','light.jpg','Baby Shower event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(62,'CE-OTHER-07',4,'Naming Ceremony','naming-ceremony','Naming Ceremony is a professionally styled, configurable Indian celebration concept.','A detailed Naming Ceremony concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',27000.00,'starting package','0',200,'Available','light.jpg','Naming Ceremony event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(63,'CE-OTHER-08',4,'Housewarming','housewarming','Housewarming is a professionally styled, configurable Indian celebration concept.','A detailed Housewarming concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',28000.00,'starting package','0',200,'Available','cs_event.jpg','Housewarming event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(64,'CE-OTHER-09',4,'Retirement Party','retirement-party','Retirement Party is a professionally styled, configurable Indian celebration concept.','A detailed Retirement Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',29000.00,'starting package','0',200,'Available','cs_eno1.JPG','Retirement Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(65,'CE-OTHER-10',4,'Farewell Party','farewell-party','Farewell Party is a professionally styled, configurable Indian celebration concept.','A detailed Farewell Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',25000.00,'starting package','0',200,'Available','cs_eno2.JPG','Farewell Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(66,'CE-OTHER-11',4,'Freshers Party','freshers-party','Freshers Party is a professionally styled, configurable Indian celebration concept.','A detailed Freshers Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',26000.00,'starting package','0',200,'Available','banner.jpg','Freshers Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(67,'CE-OTHER-12',4,'College Gathering','college-gathering','College Gathering is a professionally styled, configurable Indian celebration concept.','A detailed College Gathering concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',27000.00,'starting package','0',200,'Available','banner1.jpg','College Gathering event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(68,'CE-OTHER-13',4,'Graduation Ceremony','graduation-ceremony','Graduation Ceremony is a professionally styled, configurable Indian celebration concept.','A detailed Graduation Ceremony concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',28000.00,'starting package','0',200,'Available','light.jpg','Graduation Ceremony event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(69,'CE-OTHER-14',4,'Corporate Meeting','corporate-meeting','Corporate Meeting is a professionally styled, configurable Indian celebration concept.','A detailed Corporate Meeting concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',29000.00,'starting package','0',200,'Available','light.jpg','Corporate Meeting event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(70,'CE-OTHER-15',4,'Product Launch','product-launch','Product Launch is a professionally styled, configurable Indian celebration concept.','A detailed Product Launch concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',25000.00,'starting package','0',200,'Available','cs_event.jpg','Product Launch event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(71,'CE-OTHER-16',4,'Award Ceremony','award-ceremony','Award Ceremony is a professionally styled, configurable Indian celebration concept.','A detailed Award Ceremony concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',26000.00,'starting package','0',200,'Available','cs_eno1.JPG','Award Ceremony event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(72,'CE-OTHER-17',4,'Fashion Show','fashion-show','Fashion Show is a professionally styled, configurable Indian celebration concept.','A detailed Fashion Show concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',27000.00,'starting package','0',200,'Available','cs_eno2.JPG','Fashion Show event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(73,'CE-OTHER-18',4,'Cultural Festival','cultural-festival','Cultural Festival is a professionally styled, configurable Indian celebration concept.','A detailed Cultural Festival concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',28000.00,'starting package','0',200,'Available','banner.jpg','Cultural Festival event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(74,'CE-OTHER-19',4,'New Year Party','new-year-party','New Year Party is a professionally styled, configurable Indian celebration concept.','A detailed New Year Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',29000.00,'starting package','0',200,'Available','banner1.jpg','New Year Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(75,'CE-OTHER-20',4,'Christmas Celebration','christmas-celebration','Christmas Celebration is a professionally styled, configurable Indian celebration concept.','A detailed Christmas Celebration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',25000.00,'starting package','0',200,'Available','light.jpg','Christmas Celebration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(76,'CE-OTHER-21',4,'Diwali Celebration','diwali-celebration','Diwali Celebration is a professionally styled, configurable Indian celebration concept.','A detailed Diwali Celebration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',26000.00,'starting package','0',200,'Available','light.jpg','Diwali Celebration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(77,'CE-OTHER-22',4,'Ganesh Festival','ganesh-festival','Ganesh Festival is a professionally styled, configurable Indian celebration concept.','A detailed Ganesh Festival concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',27000.00,'starting package','0',200,'Available','cs_event.jpg','Ganesh Festival event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(78,'CE-OTHER-23',4,'Dandiya Night','dandiya-night','Dandiya Night is a professionally styled, configurable Indian celebration concept.','A detailed Dandiya Night concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',28000.00,'starting package','0',200,'Available','cs_eno1.JPG','Dandiya Night event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(79,'CE-OTHER-24',4,'Family Get-Together','family-get-together','Family Get-Together is a professionally styled, configurable Indian celebration concept.','A detailed Family Get-Together concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',29000.00,'starting package','0',200,'Available','cs_eno2.JPG','Family Get-Together event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(80,'CE-OTHER-25',4,'Reunion Party','reunion-party','Reunion Party is a professionally styled, configurable Indian celebration concept.','A detailed Reunion Party concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',25000.00,'starting package','0',200,'Available','banner.jpg','Reunion Party event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(81,'CE-CATERING-01',5,'Maharashtrian Traditional Thali','maharashtrian-traditional-thali','Maharashtrian Traditional Thali is a professionally styled, configurable Indian celebration concept.','A detailed Maharashtrian Traditional Thali concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',450.00,'per plate','0',500,'Available','cs_eno1.JPG','Maharashtrian Traditional Thali event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(82,'CE-CATERING-02',5,'Punjabi Special','punjabi-special','Punjabi Special is a professionally styled, configurable Indian celebration concept.','A detailed Punjabi Special concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',550.00,'per plate','0',500,'Available','cs_eno2.JPG','Punjabi Special event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(83,'CE-CATERING-03',5,'South Indian Special','south-indian-special','South Indian Special is a professionally styled, configurable Indian celebration concept.','A detailed South Indian Special concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',650.00,'per plate','0',500,'Available','light.jpg','South Indian Special event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(84,'CE-CATERING-04',5,'Gujarati Thali','gujarati-thali','Gujarati Thali is a professionally styled, configurable Indian celebration concept.','A detailed Gujarati Thali concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',750.00,'per plate','0',500,'Available','banner1.jpg','Gujarati Thali event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(85,'CE-CATERING-05',5,'Rajasthani Royal Thali','rajasthani-royal-thali','Rajasthani Royal Thali is a professionally styled, configurable Indian celebration concept.','A detailed Rajasthani Royal Thali concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',350.00,'per plate','0',500,'Available','cs_eno1.JPG','Rajasthani Royal Thali event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(86,'CE-CATERING-06',5,'Premium Vegetarian','premium-vegetarian','Premium Vegetarian is a professionally styled, configurable Indian celebration concept.','A detailed Premium Vegetarian concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',450.00,'per plate','0',500,'Available','cs_eno2.JPG','Premium Vegetarian event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(87,'CE-CATERING-07',5,'Premium Non-Vegetarian','premium-non-vegetarian','Premium Non-Vegetarian is a professionally styled, configurable Indian celebration concept.','A detailed Premium Non-Vegetarian concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',550.00,'per plate','0',500,'Available','light.jpg','Premium Non-Vegetarian event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(88,'CE-CATERING-08',5,'Chinese Cuisine','chinese-cuisine','Chinese Cuisine is a professionally styled, configurable Indian celebration concept.','A detailed Chinese Cuisine concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',650.00,'per plate','0',500,'Available','banner1.jpg','Chinese Cuisine event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(89,'CE-CATERING-09',5,'Italian Cuisine','italian-cuisine','Italian Cuisine is a professionally styled, configurable Indian celebration concept.','A detailed Italian Cuisine concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',750.00,'per plate','0',500,'Available','cs_eno1.JPG','Italian Cuisine event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:50'),(90,'CE-CATERING-10',5,'Street Food Counter','street-food-counter','Street Food Counter is a professionally styled, configurable Indian celebration concept.','A detailed Street Food Counter concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',350.00,'per plate','0',500,'Available','cs_eno2.JPG','Street Food Counter event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(91,'CE-CATERING-11',5,'Live Food Counter','live-food-counter','Live Food Counter is a professionally styled, configurable Indian celebration concept.','A detailed Live Food Counter concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',450.00,'per plate','0',500,'Available','light.jpg','Live Food Counter event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(92,'CE-CATERING-12',5,'Dessert and Ice Cream','dessert-and-ice-cream','Dessert and Ice Cream is a professionally styled, configurable Indian celebration concept.','A detailed Dessert and Ice Cream concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',550.00,'per plate','0',500,'Available','banner1.jpg','Dessert and Ice Cream event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(93,'CE-CATERING-13',5,'Luxury Buffet','luxury-buffet','Luxury Buffet is a professionally styled, configurable Indian celebration concept.','A detailed Luxury Buffet concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',650.00,'per plate','0',500,'Available','cs_eno1.JPG','Luxury Buffet event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(94,'CE-CATERING-14',5,'Breakfast Special','breakfast-special','Breakfast Special is a professionally styled, configurable Indian celebration concept.','A detailed Breakfast Special concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',750.00,'per plate','0',500,'Available','cs_eno2.JPG','Breakfast Special event theme',0,1,1,'2026-12-25 10:53:00','2026-12-26 10:24:49'),(95,'CE-CATERING-15',5,'Multi-Cuisine Package','multi-cuisine-package','Multi-Cuisine Package is a professionally styled, configurable Indian celebration concept.','A detailed Multi-Cuisine Package concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',350.00,'per plate','0',500,'Available','light.jpg','Multi-Cuisine Package event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(96,'CE-PHOTOGRAPHY-01',6,'Traditional Photography','traditional-photography','Traditional Photography is a professionally styled, configurable Indian celebration concept.','A detailed Traditional Photography concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',15000.00,'per package','0',100,'Available','IMG_6981.JPG','Traditional Photography event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(97,'CE-PHOTOGRAPHY-02',6,'Candid Photography','candid-photography','Candid Photography is a professionally styled, configurable Indian celebration concept.','A detailed Candid Photography concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',18000.00,'per package','0',100,'Available','IMG_6984.JPG','Candid Photography event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(98,'CE-PHOTOGRAPHY-03',6,'Cinematic Videography','cinematic-videography','Cinematic Videography is a professionally styled, configurable Indian celebration concept.','A detailed Cinematic Videography concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',21000.00,'per package','0',100,'Available','IMG_6999.JPG','Cinematic Videography event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(99,'CE-PHOTOGRAPHY-04',6,'Pre-Wedding Shoot','pre-wedding-shoot','Pre-Wedding Shoot is a professionally styled, configurable Indian celebration concept.','A detailed Pre-Wedding Shoot concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',24000.00,'per package','0',100,'Available','IMG_7002.JPG','Pre-Wedding Shoot event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(100,'CE-PHOTOGRAPHY-05',6,'Post-Wedding Shoot','post-wedding-shoot','Post-Wedding Shoot is a professionally styled, configurable Indian celebration concept.','A detailed Post-Wedding Shoot concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',12000.00,'per package','0',100,'Available','IMG_7006.JPG','Post-Wedding Shoot event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(101,'CE-PHOTOGRAPHY-06',6,'Drone Photography','drone-photography','Drone Photography is a professionally styled, configurable Indian celebration concept.','A detailed Drone Photography concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',15000.00,'per package','0',100,'Available','IMG_7020.JPG','Drone Photography event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(102,'CE-PHOTOGRAPHY-07',6,'Couple Photoshoot','couple-photoshoot','Couple Photoshoot is a professionally styled, configurable Indian celebration concept.','A detailed Couple Photoshoot concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',18000.00,'per package','0',100,'Available','IMG_7032.JPG','Couple Photoshoot event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(103,'CE-PHOTOGRAPHY-08',6,'Birthday Photoshoot','birthday-photoshoot','Birthday Photoshoot is a professionally styled, configurable Indian celebration concept.','A detailed Birthday Photoshoot concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',21000.00,'per package','0',100,'Available','IMG_9871.JPG','Birthday Photoshoot event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(104,'CE-PHOTOGRAPHY-09',6,'Baby Photoshoot','baby-photoshoot','Baby Photoshoot is a professionally styled, configurable Indian celebration concept.','A detailed Baby Photoshoot concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',24000.00,'per package','0',100,'Available','IMG_9890.JPG','Baby Photoshoot event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(105,'CE-PHOTOGRAPHY-10',6,'Outdoor Photography','outdoor-photography','Outdoor Photography is a professionally styled, configurable Indian celebration concept.','A detailed Outdoor Photography concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',12000.00,'per package','0',100,'Available','IMG_6981.JPG','Outdoor Photography event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(106,'CE-PHOTOGRAPHY-11',6,'Studio Photography','studio-photography','Studio Photography is a professionally styled, configurable Indian celebration concept.','A detailed Studio Photography concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',15000.00,'per package','0',100,'Available','IMG_6984.JPG','Studio Photography event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(107,'CE-PHOTOGRAPHY-12',6,'Instant Photo Booth','instant-photo-booth','Instant Photo Booth is a professionally styled, configurable Indian celebration concept.','A detailed Instant Photo Booth concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',18000.00,'per package','0',100,'Available','IMG_6999.JPG','Instant Photo Booth event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(108,'CE-PHOTOGRAPHY-13',6,'Premium Wedding Album','premium-wedding-album','Premium Wedding Album is a professionally styled, configurable Indian celebration concept.','A detailed Premium Wedding Album concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',21000.00,'per package','0',100,'Available','IMG_7002.JPG','Premium Wedding Album event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(109,'CE-PHOTOGRAPHY-14',6,'Highlight Video','highlight-video','Highlight Video is a professionally styled, configurable Indian celebration concept.','A detailed Highlight Video concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',24000.00,'per package','0',100,'Available','IMG_7006.JPG','Highlight Video event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(110,'CE-PHOTOGRAPHY-15',6,'Complete Event Coverage','complete-event-coverage','Complete Event Coverage is a professionally styled, configurable Indian celebration concept.','A detailed Complete Event Coverage concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',12000.00,'per package','0',100,'Available','IMG_7020.JPG','Complete Event Coverage event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(111,'CE-ADDITIONAL-01',7,'DJ Night','dj-night','DJ Night is a professionally styled, configurable Indian celebration concept.','A detailed DJ Night concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',5500.00,'per service','0',300,'Available','cs_dj-sound.JPG','DJ Night event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(112,'CE-ADDITIONAL-02',7,'Professional Sound System','professional-sound-system','Professional Sound System is a professionally styled, configurable Indian celebration concept.','A detailed Professional Sound System concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',7000.00,'per service','0',300,'Available','cs_dj1.jpg','Professional Sound System event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(113,'CE-ADDITIONAL-03',7,'Luxury Lighting','luxury-lighting','Luxury Lighting is a professionally styled, configurable Indian celebration concept.','A detailed Luxury Lighting concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',8500.00,'per service','0',300,'Available','light.jpg','Luxury Lighting event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(114,'CE-ADDITIONAL-04',7,'LED Wall Setup','led-wall-setup','LED Wall Setup is a professionally styled, configurable Indian celebration concept.','A detailed LED Wall Setup concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',10000.00,'per service','0',300,'Available','cs_wedding_flower.JPG','LED Wall Setup event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(115,'CE-ADDITIONAL-05',7,'Floral Decoration','floral-decoration','Floral Decoration is a professionally styled, configurable Indian celebration concept.','A detailed Floral Decoration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',4000.00,'per service','0',300,'Available','cs_selfizone.JPG','Floral Decoration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(116,'CE-ADDITIONAL-06',7,'Balloon Decoration','balloon-decoration','Balloon Decoration is a professionally styled, configurable Indian celebration concept.','A detailed Balloon Decoration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',5500.00,'per service','0',300,'Available','cs_gift.jpg','Balloon Decoration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(117,'CE-ADDITIONAL-07',7,'Stage Decoration','stage-decoration','Stage Decoration is a professionally styled, configurable Indian celebration concept.','A detailed Stage Decoration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',7000.00,'per service','0',300,'Available','light.jpg','Stage Decoration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(118,'CE-ADDITIONAL-08',7,'Mandap Decoration','mandap-decoration','Mandap Decoration is a professionally styled, configurable Indian celebration concept.','A detailed Mandap Decoration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',8500.00,'per service','0',300,'Available','cs_dj-sound.JPG','Mandap Decoration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(119,'CE-ADDITIONAL-09',7,'Welcome Gate Decoration','welcome-gate-decoration','Welcome Gate Decoration is a professionally styled, configurable Indian celebration concept.','A detailed Welcome Gate Decoration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',10000.00,'per service','0',300,'Available','cs_dj1.jpg','Welcome Gate Decoration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(120,'CE-ADDITIONAL-10',7,'Professional Anchoring','professional-anchoring','Professional Anchoring is a professionally styled, configurable Indian celebration concept.','A detailed Professional Anchoring concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',4000.00,'per service','0',300,'Available','light.jpg','Professional Anchoring event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(121,'CE-ADDITIONAL-11',7,'Live Music Arrangement','live-music-arrangement','Live Music Arrangement is a professionally styled, configurable Indian celebration concept.','A detailed Live Music Arrangement concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',5500.00,'per service','0',300,'Available','cs_wedding_flower.JPG','Live Music Arrangement event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(122,'CE-ADDITIONAL-12',7,'Smoke and Special Effects','smoke-and-special-effects','Smoke and Special Effects is a professionally styled, configurable Indian celebration concept.','A detailed Smoke and Special Effects concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',7000.00,'per service','0',300,'Available','cs_selfizone.JPG','Smoke and Special Effects event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(123,'CE-ADDITIONAL-13',7,'Bridal Entry Decoration','bridal-entry-decoration','Bridal Entry Decoration is a professionally styled, configurable Indian celebration concept.','A detailed Bridal Entry Decoration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',8500.00,'per service','0',300,'Available','cs_gift.jpg','Bridal Entry Decoration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(124,'CE-ADDITIONAL-14',7,'Wedding Car Decoration','wedding-car-decoration','Wedding Car Decoration is a professionally styled, configurable Indian celebration concept.','A detailed Wedding Car Decoration concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',10000.00,'per service','0',300,'Available','light.jpg','Wedding Car Decoration event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(125,'CE-ADDITIONAL-15',7,'Invitation Card Design','invitation-card-design','Invitation Card Design is a professionally styled, configurable Indian celebration concept.','A detailed Invitation Card Design concept with coordinated planning, décor styling, schedule guidance and selectable service tiers. Final execution and pricing must be confirmed by the event team.','Planning consultation, Theme coordination, Schedule support','Venue charges, taxes and vendor costs unless separately confirmed',4000.00,'per service','0',300,'Available','cs_dj-sound.JPG','Invitation Card Design event theme',1,1,1,'2026-12-25 10:53:00','2026-12-25 12:09:51'),(751,'CE-ADDITIONAL-16',7,'Venue Booking','venue-booking','Find an event space and organise your venue booking.','We shortlist venues for your group size, arrange a site visit and coordinate the reservation. Venue hire is quoted separately.','Venue shortlist, Site visit, Booking coordination','Venue rent and security deposit',8500.00,'per event','All event types',NULL,'Available','banquet.webp','Tables set for an evening reception',1,1,1,'2026-12-28 09:04:13','2026-12-28 09:04:13'),(752,'CE-ADDITIONAL-17',7,'Makeup Artist','makeup-artist','A personal makeup session for your celebration.','Plan a look with a professional artist, then enjoy an on-site makeup session and finishing touches for one guest.','Look consultation, On-site makeup, Final touch-up','Hair styling and travel outside the city',6500.00,'per event','All event types',NULL,'Available','ceremony.webp','Couple in traditional wedding attire',1,1,1,'2026-12-28 09:04:13','2026-12-28 09:04:13'),(753,'CE-ADDITIONAL-18',7,'Event Coordination','event-coordination','On-site coordination from vendor arrival to the last departure.','A dedicated coordinator confirms vendor arrival times, prepares a running order and manages the event programme for up to eight hours.','Planning call, Running order, On-site coordinator','Vendor charges and additional hours',12000.00,'per event','All event types',NULL,'Available','aisle.webp','Decorated aisle ready for a wedding',1,1,1,'2026-12-28 09:04:13','2026-12-28 09:04:13'),(754,'CE-OTHER-26',4,'Custom Event','custom-event','Plan an original occasion around your own brief.','Bring your idea, venue and dates. We design a running order, coordinate suppliers and prepare the space around your priorities.','Planning consultation, Schedule, Styling plan','Venue hire, catering and additional services',25000.00,'starting package','Custom events',500,'Available','evening.webp','Evening reception beneath string lights',1,1,1,'2026-12-28 09:04:13','2026-12-28 09:04:13');
/*!40000 ALTER TABLE `catalogue_items` ENABLE KEYS */;

/*!40000 ALTER TABLE `catalogue_packages` DISABLE KEYS */;
INSERT INTO `catalogue_packages` (`id`, `item_id`, `tier`, `name`, `description`, `inclusions`, `decoration_options`, `price`, `active`) VALUES (1,1,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',76000.00,1),(2,1,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',114000.00,1),(3,1,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',171000.00,1),(4,1,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',266000.00,1),(5,2,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',77000.00,1),(6,2,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',115500.00,1),(7,2,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',173250.00,1),(8,2,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',269500.00,1),(9,3,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',78000.00,1),(10,3,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',117000.00,1),(11,3,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',175500.00,1),(12,3,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',273000.00,1),(13,4,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',79000.00,1),(14,4,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',118500.00,1),(15,4,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',177750.00,1),(16,4,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',276500.00,1),(17,5,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',75000.00,1),(18,5,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',112500.00,1),(19,5,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',168750.00,1),(20,5,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',262500.00,1),(21,6,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',76000.00,1),(22,6,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',114000.00,1),(23,6,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',171000.00,1),(24,6,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',266000.00,1),(25,7,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',77000.00,1),(26,7,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',115500.00,1),(27,7,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',173250.00,1),(28,7,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',269500.00,1),(29,8,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',78000.00,1),(30,8,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',117000.00,1),(31,8,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',175500.00,1),(32,8,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',273000.00,1),(33,9,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',79000.00,1),(34,9,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',118500.00,1),(35,9,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',177750.00,1),(36,9,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',276500.00,1),(37,10,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',75000.00,1),(38,10,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',112500.00,1),(39,10,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',168750.00,1),(40,10,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',262500.00,1),(41,11,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',76000.00,1),(42,11,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',114000.00,1),(43,11,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',171000.00,1),(44,11,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',266000.00,1),(45,12,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',77000.00,1),(46,12,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',115500.00,1),(47,12,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',173250.00,1),(48,12,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',269500.00,1),(49,13,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',78000.00,1),(50,13,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',117000.00,1),(51,13,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',175500.00,1),(52,13,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',273000.00,1),(53,14,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',79000.00,1),(54,14,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',118500.00,1),(55,14,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',177750.00,1),(56,14,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',276500.00,1),(57,15,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',75000.00,1),(58,15,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',112500.00,1),(59,15,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',168750.00,1),(60,15,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',262500.00,1),(61,16,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',76000.00,1),(62,16,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',114000.00,1),(63,16,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',171000.00,1),(64,16,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',266000.00,1),(65,17,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',77000.00,1),(66,17,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',115500.00,1),(67,17,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',173250.00,1),(68,17,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',269500.00,1),(69,18,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',78000.00,1),(70,18,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',117000.00,1),(71,18,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',175500.00,1),(72,18,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',273000.00,1),(73,19,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',79000.00,1),(74,19,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',118500.00,1),(75,19,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',177750.00,1),(76,19,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',276500.00,1),(77,20,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',75000.00,1),(78,20,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',112500.00,1),(79,20,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',168750.00,1),(80,20,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',262500.00,1),(81,21,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',13000.00,1),(82,21,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',19500.00,1),(83,21,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',29250.00,1),(84,21,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',45500.00,1),(85,22,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',14000.00,1),(86,22,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',21000.00,1),(87,22,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',31500.00,1),(88,22,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',49000.00,1),(89,23,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',15000.00,1),(90,23,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',22500.00,1),(91,23,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',33750.00,1),(92,23,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',52500.00,1),(93,24,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',16000.00,1),(94,24,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',24000.00,1),(95,24,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',36000.00,1),(96,24,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',56000.00,1),(97,25,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',12000.00,1),(98,25,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',18000.00,1),(99,25,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',27000.00,1),(100,25,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',42000.00,1),(101,26,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',13000.00,1),(102,26,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',19500.00,1),(103,26,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',29250.00,1),(104,26,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',45500.00,1),(105,27,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',14000.00,1),(106,27,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',21000.00,1),(107,27,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',31500.00,1),(108,27,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',49000.00,1),(109,28,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',15000.00,1),(110,28,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',22500.00,1),(111,28,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',33750.00,1),(112,28,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',52500.00,1),(113,29,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',16000.00,1),(114,29,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',24000.00,1),(115,29,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',36000.00,1),(116,29,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',56000.00,1),(117,30,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',12000.00,1),(118,30,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',18000.00,1),(119,30,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',27000.00,1),(120,30,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',42000.00,1),(121,31,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',13000.00,1),(122,31,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',19500.00,1),(123,31,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',29250.00,1),(124,31,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',45500.00,1),(125,32,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',14000.00,1),(126,32,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',21000.00,1),(127,32,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',31500.00,1),(128,32,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',49000.00,1),(129,33,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',15000.00,1),(130,33,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',22500.00,1),(131,33,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',33750.00,1),(132,33,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',52500.00,1),(133,34,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',16000.00,1),(134,34,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',24000.00,1),(135,34,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',36000.00,1),(136,34,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',56000.00,1),(137,35,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',12000.00,1),(138,35,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',18000.00,1),(139,35,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',27000.00,1),(140,35,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',42000.00,1),(141,36,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',13000.00,1),(142,36,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',19500.00,1),(143,36,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',29250.00,1),(144,36,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',45500.00,1),(145,37,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',14000.00,1),(146,37,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',21000.00,1),(147,37,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',31500.00,1),(148,37,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',49000.00,1),(149,38,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',15000.00,1),(150,38,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',22500.00,1),(151,38,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',33750.00,1),(152,38,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',52500.00,1),(153,39,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',16000.00,1),(154,39,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',24000.00,1),(155,39,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',36000.00,1),(156,39,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',56000.00,1),(157,40,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',12000.00,1),(158,40,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',18000.00,1),(159,40,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',27000.00,1),(160,40,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',42000.00,1),(161,41,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',19000.00,1),(162,41,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',28500.00,1),(163,41,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',42750.00,1),(164,41,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',66500.00,1),(165,42,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',20000.00,1),(166,42,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',30000.00,1),(167,42,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',45000.00,1),(168,42,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',70000.00,1),(169,43,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',21000.00,1),(170,43,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',31500.00,1),(171,43,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',47250.00,1),(172,43,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',73500.00,1),(173,44,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',22000.00,1),(174,44,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',33000.00,1),(175,44,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',49500.00,1),(176,44,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',77000.00,1),(177,45,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',18000.00,1),(178,45,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',27000.00,1),(179,45,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',40500.00,1),(180,45,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',63000.00,1),(181,46,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',19000.00,1),(182,46,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',28500.00,1),(183,46,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',42750.00,1),(184,46,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',66500.00,1),(185,47,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',20000.00,1),(186,47,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',30000.00,1),(187,47,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',45000.00,1),(188,47,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',70000.00,1),(189,48,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',21000.00,1),(190,48,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',31500.00,1),(191,48,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',47250.00,1),(192,48,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',73500.00,1),(193,49,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',22000.00,1),(194,49,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',33000.00,1),(195,49,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',49500.00,1),(196,49,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',77000.00,1),(197,50,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',18000.00,1),(198,50,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',27000.00,1),(199,50,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',40500.00,1),(200,50,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',63000.00,1),(201,51,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',19000.00,1),(202,51,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',28500.00,1),(203,51,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',42750.00,1),(204,51,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',66500.00,1),(205,52,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',20000.00,1),(206,52,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',30000.00,1),(207,52,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',45000.00,1),(208,52,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',70000.00,1),(209,53,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',21000.00,1),(210,53,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',31500.00,1),(211,53,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',47250.00,1),(212,53,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',73500.00,1),(213,54,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',22000.00,1),(214,54,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',33000.00,1),(215,54,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',49500.00,1),(216,54,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',77000.00,1),(217,55,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',18000.00,1),(218,55,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',27000.00,1),(219,55,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',40500.00,1),(220,55,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',63000.00,1),(221,56,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',26000.00,1),(222,56,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',39000.00,1),(223,56,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',58500.00,1),(224,56,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',91000.00,1),(225,57,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',27000.00,1),(226,57,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',40500.00,1),(227,57,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',60750.00,1),(228,57,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',94500.00,1),(229,58,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',28000.00,1),(230,58,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',42000.00,1),(231,58,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',63000.00,1),(232,58,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',98000.00,1),(233,59,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',29000.00,1),(234,59,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',43500.00,1),(235,59,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',65250.00,1),(236,59,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',101500.00,1),(237,60,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',25000.00,1),(238,60,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',37500.00,1),(239,60,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',56250.00,1),(240,60,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',87500.00,1),(241,61,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',26000.00,1),(242,61,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',39000.00,1),(243,61,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',58500.00,1),(244,61,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',91000.00,1),(245,62,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',27000.00,1),(246,62,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',40500.00,1),(247,62,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',60750.00,1),(248,62,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',94500.00,1),(249,63,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',28000.00,1),(250,63,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',42000.00,1),(251,63,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',63000.00,1),(252,63,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',98000.00,1),(253,64,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',29000.00,1),(254,64,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',43500.00,1),(255,64,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',65250.00,1),(256,64,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',101500.00,1),(257,65,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',25000.00,1),(258,65,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',37500.00,1),(259,65,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',56250.00,1),(260,65,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',87500.00,1),(261,66,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',26000.00,1),(262,66,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',39000.00,1),(263,66,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',58500.00,1),(264,66,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',91000.00,1),(265,67,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',27000.00,1),(266,67,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',40500.00,1),(267,67,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',60750.00,1),(268,67,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',94500.00,1),(269,68,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',28000.00,1),(270,68,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',42000.00,1),(271,68,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',63000.00,1),(272,68,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',98000.00,1),(273,69,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',29000.00,1),(274,69,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',43500.00,1),(275,69,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',65250.00,1),(276,69,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',101500.00,1),(277,70,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',25000.00,1),(278,70,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',37500.00,1),(279,70,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',56250.00,1),(280,70,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',87500.00,1),(281,71,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',26000.00,1),(282,71,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',39000.00,1),(283,71,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',58500.00,1),(284,71,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',91000.00,1),(285,72,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',27000.00,1),(286,72,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',40500.00,1),(287,72,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',60750.00,1),(288,72,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',94500.00,1),(289,73,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',28000.00,1),(290,73,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',42000.00,1),(291,73,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',63000.00,1),(292,73,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',98000.00,1),(293,74,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',29000.00,1),(294,74,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',43500.00,1),(295,74,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',65250.00,1),(296,74,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',101500.00,1),(297,75,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',25000.00,1),(298,75,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',37500.00,1),(299,75,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',56250.00,1),(300,75,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',87500.00,1),(301,76,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',26000.00,1),(302,76,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',39000.00,1),(303,76,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',58500.00,1),(304,76,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',91000.00,1),(305,77,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',27000.00,1),(306,77,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',40500.00,1),(307,77,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',60750.00,1),(308,77,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',94500.00,1),(309,78,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',28000.00,1),(310,78,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',42000.00,1),(311,78,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',63000.00,1),(312,78,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',98000.00,1),(313,79,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',29000.00,1),(314,79,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',43500.00,1),(315,79,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',65250.00,1),(316,79,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',101500.00,1),(317,80,'BASIC','Essential Theme','Core coordination and standard décor.','Theme décor, basic lighting','Standard venue decoration',25000.00,1),(318,80,'STANDARD','Enhanced Theme','Enhanced décor and expanded coordination.','Standard décor, enhanced lighting, entry styling','Premium décor accents',37500.00,1),(319,80,'PREMIUM','Premium Theme','Premium décor, coordinated elements and guest experience.','Premium décor, stage setup, enhanced lighting','Luxury floral accents',56250.00,1),(320,80,'LUXURY','Luxury Theme','Luxury experience with elaborate design and coordination.','Luxury décor, statement lighting, full coordination','Custom premium installations',87500.00,1),(1921,754,'BASIC','Essentials','A personal plan for a simple gathering.','Planning call, running order and setup guidance','Coordinated table accents',25000.00,1),(1922,754,'STANDARD','Signature','A hosted occasion with a styled arrival.','Supplier coordination, welcome desk and lighting','Entrance installation and table accents',37500.00,1),(1923,754,'PREMIUM','Grand','A custom setting with an on-site team.','Event coordinator, stage layout and lighting','Styled stage and fresh flowers',56250.00,1),(1924,754,'LUXURY','Bespoke','Full production for an individual celebration.','Site visit, two coordinators, stage and lighting','Custom installations and floral canopy',87500.00,1);
/*!40000 ALTER TABLE `catalogue_packages` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- Required empty contact-settings singleton; configure it through the admin Settings page.
INSERT INTO ce_settings (id,contact_email,contact_phone,office_hours,office_address) VALUES (1,'','','','');
