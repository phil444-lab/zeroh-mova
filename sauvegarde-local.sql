-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: zeroh_mova_db
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin_users`
--

DROP TABLE IF EXISTS `admin_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_users`
--

LOCK TABLES `admin_users` WRITE;
/*!40000 ALTER TABLE `admin_users` DISABLE KEYS */;
INSERT INTO `admin_users` VALUES (1,'admin','$2y$10$36Qyw32X2QqJvyniAzMEI.vYkr2zUiRLat.cSh9IMVqydWYNVZ3uO','ZEROH MOVA','2026-09-16 18:52:16');
/*!40000 ALTER TABLE `admin_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (5,'ZEROH SLEEVE','zeroh-sleeve',4,'2026-11-27 00:31:48'),(6,'PRETTY MOVA','pretty-mova',5,'2026-11-27 00:31:58'),(7,'MOVA CAP','mova-cap',6,'2026-11-27 00:32:07'),(8,'I FEEL THE ZEROH','i-feel-the-zeroh',7,'2026-11-27 00:32:22');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `admin_reply` text COLLATE utf8mb4_unicode_ci,
  `replied_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_contact_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
INSERT INTO `contact_messages` VALUES (1,'sciencelab','philippadda777@gmail.com','autre','bonjour','new',NULL,NULL,'2026-09-18 02:06:49'),(2,'sciencelab','philippadda9@gmail.com','commande','bonjour j\'aimerais...','answered','ok c\'est compris','2026-09-18 02:10:51','2026-09-18 02:10:26'),(11,'Test Recipient','rewoved142@joystill.com','info','message test','new',NULL,NULL,'2026-10-01 13:08:52');
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `coupons`
--

DROP TABLE IF EXISTS `coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `coupons` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `value` decimal(10,2) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `usage_limit` int DEFAULT NULL,
  `used_count` int NOT NULL DEFAULT '0',
  `expires_at` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `coupons`
--

LOCK TABLES `coupons` WRITE;
/*!40000 ALTER TABLE `coupons` DISABLE KEYS */;
/*!40000 ALTER TABLE `coupons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_addresses`
--

DROP TABLE IF EXISTS `customer_addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_addresses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `customer_id` int NOT NULL,
  `label` varchar(50) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `address` varchar(255) NOT NULL,
  `district` varchar(100) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'France',
  `is_default` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customer` (`customer_id`),
  CONSTRAINT `customer_addresses_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_addresses`
--

LOCK TABLES `customer_addresses` WRITE;
/*!40000 ALTER TABLE `customer_addresses` DISABLE KEYS */;
INSERT INTO `customer_addresses` VALUES (1,1,'Principal','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',1,'2026-09-16 18:53:18');
/*!40000 ALTER TABLE `customer_addresses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'sergefrancis808@gmail.com','$2y$10$6n7i/fiKh2ihcw0124MjLuj30ynmRly4v70FuOec2qetBdQSbslbi','uchiwa','66000001','2026-09-16 18:53:18');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expenses`
--

DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expenses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `category` varchar(100) NOT NULL,
  `description` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expense_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expenses`
--

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `product_id` int DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `size` varchar(5) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `color_mode` enum('solid','gradient') DEFAULT NULL,
  `color_value` text,
  `color_angle` int DEFAULT NULL,
  `personnalisation_noms` text,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (1,1,4,'Camo In White','M',200.00,1,200.00,NULL,NULL,NULL,NULL),(2,2,4,'Camo In White','M',200.00,1,200.00,NULL,NULL,NULL,NULL),(4,4,4,'Camo In White','M',200.00,1,200.00,NULL,NULL,NULL,NULL),(12,12,2,'Red In White','M',30.00,1,30.00,NULL,NULL,NULL,NULL),(13,13,2,'Red In White','M',30.00,1,30.00,NULL,NULL,NULL,NULL),(14,14,2,'Red In White','M',30.00,1,30.00,NULL,NULL,NULL,NULL),(15,15,1,'Orange In Black','L',35.00,1,35.00,NULL,NULL,NULL,NULL),(16,16,1,'Orange In Black','L',35.00,1,35.00,NULL,NULL,NULL,NULL),(17,23,1,'Orange In Black','XL',35.00,1,35.00,NULL,NULL,NULL,NULL),(18,24,1,'Orange In Black','XL',35.00,1,35.00,NULL,NULL,NULL,NULL),(19,28,1,'Orange In Black','XL',35.00,1,35.00,NULL,NULL,NULL,NULL),(20,29,3,'Pink In White','M',30.00,1,30.00,NULL,NULL,NULL,NULL),(21,30,4,'Camo In White','M',200.00,1,200.00,NULL,NULL,NULL,NULL),(22,31,1,'Orange In Black','L',35.00,1,35.00,NULL,NULL,NULL,NULL),(23,36,1,'Orange In Black','M',35.00,1,35.00,NULL,NULL,NULL,NULL),(29,41,4,'Camo In White','XS',200.00,1,200.00,NULL,NULL,NULL,NULL),(30,42,4,'Camo In White','XS',200.00,1,200.00,NULL,NULL,NULL,NULL),(32,44,4,'Camo In White','S',200.00,1,200.00,NULL,NULL,NULL,NULL),(33,45,4,'Camo In White','M',200.00,1,200.00,NULL,NULL,NULL,NULL),(34,46,4,'Camo In White','S',200.00,1,200.00,NULL,NULL,NULL,NULL),(35,46,1,'Orange In Black','M',35.00,2,70.00,NULL,NULL,NULL,NULL),(36,47,1,'Orange In Black','M',35.00,1,35.00,NULL,NULL,NULL,NULL),(37,48,4,'Camo In White','S',200.00,1,200.00,NULL,NULL,NULL,NULL),(38,49,4,'Camo In White','M',200.00,1,200.00,NULL,NULL,NULL,NULL),(39,49,1,'Orange In Black','M',35.00,1,35.00,NULL,NULL,NULL,NULL),(41,51,4,'Camo In White','S',200.00,1,200.00,NULL,NULL,NULL,NULL),(42,52,4,'Camo In White','S',200.00,1,200.00,NULL,NULL,NULL,NULL),(44,54,1,'Orange In Black','M',35.00,2,70.00,NULL,NULL,NULL,NULL),(45,55,2,'Red In White','XL',30.00,2,60.00,NULL,NULL,NULL,NULL),(46,56,1,'Orange In Black','M',35.00,1,35.00,NULL,NULL,NULL,NULL),(47,57,4,'Camo In White','XL',200.00,3,600.00,NULL,NULL,NULL,NULL),(48,58,1,'Orange In Black','M',35.00,2,70.00,NULL,NULL,NULL,NULL),(49,59,2,'ZEROH SLEEVE IN RED & WHITE','M',30.00,1,30.00,NULL,NULL,NULL,NULL),(50,59,10,'I FEEL THE ZEROH','M',35.27,1,35.27,'solid','#2563EB',NULL,NULL),(51,59,10,'I FEEL THE ZEROH','XL',45.27,1,45.27,'gradient','[\"#ffc9b8\",\"#f7b0cf\",\"#c3a6ee\"]',45,NULL),(52,60,10,'I FEEL THE ZEROH','M',35.27,3,105.81,'solid','#EE156C',NULL,'[\"uchiwa\"]');
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_number` varchar(30) NOT NULL,
  `customer_id` int DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `address` varchar(255) NOT NULL,
  `district` varchar(100) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'France',
  `coupon_code` varchar(50) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `shipping_carrier` varchar(150) DEFAULT NULL,
  `shipping_service` varchar(150) DEFAULT NULL,
  `pickup` tinyint(1) NOT NULL DEFAULT '0',
  `shipping_rate_id` varchar(40) DEFAULT NULL,
  `shipping_currency` varchar(3) DEFAULT 'EUR',
  `discount_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending_payment','pending_confirmation','paid','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending_payment',
  `payment_status` enum('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `payment_method` varchar(40) DEFAULT NULL,
  `receipt_sent_at` timestamp NULL DEFAULT NULL,
  `stripe_session_id` varchar(255) DEFAULT NULL,
  `fedapay_transaction_id` bigint DEFAULT NULL,
  `instagram_message` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`),
  KEY `customer_id` (`customer_id`),
  KEY `idx_order_number` (`order_number`),
  KEY `idx_status` (`status`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'ZM-260916-9890',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,200.00,0.00,NULL,NULL,0,NULL,NULL,0.00,200.00,'cancelled','failed',NULL,NULL,NULL,508863,NULL,'2026-09-16 18:53:29','2026-09-17 23:47:19'),(2,'ZM-260916-3813',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,200.00,0.00,NULL,NULL,0,NULL,NULL,0.00,200.00,'paid','paid',NULL,'2026-09-16 19:52:52',NULL,508948,NULL,'2026-09-16 19:51:35','2026-09-16 19:52:52'),(4,'ZM-260916-9133',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,200.00,0.00,NULL,NULL,0,NULL,NULL,0.00,200.00,'paid','paid',NULL,'2026-09-16 20:47:11',NULL,508965,NULL,'2026-09-16 20:46:54','2026-09-16 20:47:11'),(12,'ZM-260917-9143',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,30.00,0.00,NULL,NULL,0,NULL,NULL,0.00,30.00,'cancelled','pending',NULL,NULL,NULL,509002,NULL,'2026-09-16 22:29:53','2026-09-17 23:47:19'),(13,'ZM-260917-8298',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,30.00,0.00,NULL,NULL,0,NULL,NULL,0.00,30.00,'cancelled','pending',NULL,NULL,NULL,509003,NULL,'2026-09-16 22:30:38','2026-09-17 23:47:19'),(14,'ZM-260917-0648',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,30.00,0.00,NULL,NULL,0,NULL,NULL,0.00,30.00,'paid','paid',NULL,'2026-09-16 23:34:55',NULL,509022,NULL,'2026-09-16 23:34:41','2026-09-16 23:34:55'),(15,'ZM-260917-8847',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,35.00,0.00,NULL,NULL,0,NULL,NULL,0.00,35.00,'cancelled','pending',NULL,NULL,NULL,509023,NULL,'2026-09-16 23:35:37','2026-09-17 23:47:19'),(16,'ZM-260917-0249',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,35.00,0.00,NULL,NULL,0,NULL,NULL,0.00,35.00,'paid','paid',NULL,'2026-09-16 23:36:13',NULL,509024,NULL,'2026-09-16 23:35:56','2026-09-16 23:36:13'),(23,'ZM-260917-1498',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,35.00,0.00,NULL,NULL,0,NULL,NULL,0.00,35.00,'cancelled','pending',NULL,NULL,NULL,509028,NULL,'2026-09-16 23:57:43','2026-09-16 23:57:50'),(24,'ZM-260917-6983',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,35.00,0.00,NULL,NULL,0,NULL,NULL,0.00,35.00,'cancelled','pending',NULL,NULL,NULL,509029,NULL,'2026-09-16 23:59:01','2026-09-16 23:59:08'),(28,'ZM-260917-4711',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,35.00,0.00,NULL,NULL,0,NULL,NULL,0.00,35.00,'cancelled','pending',NULL,NULL,NULL,509031,NULL,'2026-09-17 00:04:18','2026-09-17 00:04:27'),(29,'ZM-260918-2735',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,30.00,0.00,NULL,NULL,0,NULL,NULL,0.00,30.00,'paid','paid',NULL,'2026-09-18 00:45:21',NULL,509509,NULL,'2026-09-18 00:44:49','2026-09-18 00:45:21'),(30,'ZM-260918-7386',NULL,'sergefrancis808@gmail.com','sciencestudent','0166000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,200.00,0.00,NULL,NULL,0,NULL,NULL,0.00,200.00,'paid','paid',NULL,'2026-09-18 02:51:29',NULL,509513,NULL,'2026-09-18 02:51:06','2026-09-18 02:51:29'),(31,'ZM-260918-4364',NULL,'sergefrancis808@gmail.com','sciencestudent','0166000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,35.00,0.00,NULL,NULL,0,NULL,NULL,0.00,35.00,'paid','paid',NULL,'2026-09-18 03:10:07','cs_test_a1kF73OzmSkK6alZLRZkXTY9W6yAJ9rWT6hEuQIxFGcvYGtUWhYTzqmcHn',NULL,NULL,'2026-09-18 03:09:29','2026-09-18 03:10:07'),(36,'ZM-260918-8918',NULL,'sergefrancis808@gmail.com','sciencestudent','0166000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,35.00,0.00,NULL,NULL,0,NULL,NULL,0.00,35.00,'paid','paid',NULL,'2026-09-18 03:17:43',NULL,509514,NULL,'2026-09-18 03:17:23','2026-09-18 03:17:43'),(41,'ZM-260930-3141',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,200.00,20.00,'Forfait ZEROH MOVA','Tarif unique Afrique de lÔÇÖOuest (0 ├á 5 kg)',0,'22','EUR',0.00,220.00,'pending_confirmation','pending',NULL,NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-260930-3141\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\nÔ£ë´©Å Email : sergefrancis808@gmail.com\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Camo In White ÔÇö Taille XS ├ù 1 ÔÇö 200,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 200,00 Ôé¼\n­ƒÜÜ LIVRAISON : 20,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 220,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Non pr├®cis├®\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-09-30 13:22:07','2026-09-30 13:24:42'),(42,'ZM-260930-5668',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,200.00,20.00,'Forfait ZEROH MOVA','Tarif unique Afrique de lÔÇÖOuest (0 ├á 5 kg)',0,'22','EUR',0.00,220.00,'pending_confirmation','pending','mobile_money',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-260930-5668\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\nÔ£ë´©Å Email : sergefrancis808@gmail.com\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Camo In White ÔÇö Taille XS ├ù 1 ÔÇö 200,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 200,00 Ôé¼\n­ƒÜÜ LIVRAISON : 20,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 220,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Mobile Money\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-09-30 13:31:35','2026-09-30 13:31:49'),(44,'ZM-260930-1255',1,'sergefrancis808@gmail.com','uchiwa','66000001','Retrait en main propre',NULL,'Retrait en main propre','','Retrait en main propre',NULL,200.00,0.00,'Retrait en main propre','Retrait en main propre',1,NULL,'EUR',0.00,200.00,'pending_confirmation','pending','especes',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-260930-1255\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\nÔ£ë´©Å Email : sergefrancis808@gmail.com\n\n­ƒøì´©Å RETRAIT EN MAIN PROPRE\nLe client retire sa commande en main propre.\nLe lieu et lÔÇÖhoraire de retrait sont ├á d├®finir avec lui.\n\n­ƒøÆ ARTICLES\nÔÇó Camo In White ÔÇö Taille S ├ù 1 ÔÇö 200,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 200,00 Ôé¼\n­ƒøì´©Å RETRAIT : 0,00 Ôé¼ (retrait en main propre)\n­ƒÆÂ MONTANT TOTAL : 200,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Esp├¿ces (retrait en main propre / ├á la livraison)\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-09-30 14:41:38','2026-09-30 14:41:48'),(45,'ZM-261001-0343',1,'sergefrancis808@gmail.com','uchiwa','66000001','Retrait en main propre',NULL,'Retrait en main propre','','Retrait en main propre',NULL,200.00,0.00,'Retrait en main propre','Retrait en main propre',1,NULL,'EUR',0.00,200.00,'pending_confirmation','pending','google_pay',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261001-0343\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\nÔ£ë´©Å Email : sergefrancis808@gmail.com\n\n­ƒøì´©Å RETRAIT EN MAIN PROPRE\nLe client retire sa commande en main propre.\nLe lieu et lÔÇÖhoraire de retrait sont ├á d├®finir avec lui.\n\n­ƒøÆ ARTICLES\nÔÇó Camo In White ÔÇö Taille M ├ù 1 ÔÇö 200,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 200,00 Ôé¼\n­ƒøì´©Å RETRAIT : 0,00 Ôé¼ (retrait en main propre)\n­ƒÆÂ MONTANT TOTAL : 200,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Google Pay\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-09-30 22:59:12','2026-09-30 22:59:27'),(46,'ZM-261001-5952',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,270.00,20.00,'Forfait ZEROH MOVA','Tarif unique Afrique de lÔÇÖOuest (0 ├á 5 kg)',0,'22','EUR',0.00,290.00,'pending_confirmation','pending','wero',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261001-5952\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\nÔ£ë´©Å Email : sergefrancis808@gmail.com\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Camo In White ÔÇö Taille S ├ù 1 ÔÇö 200,00 Ôé¼\nÔÇó Orange In Black ÔÇö Taille M ├ù 2 ÔÇö 70,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 270,00 Ôé¼\n­ƒÜÜ LIVRAISON : 20,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 290,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Wero\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-09-30 23:04:31','2026-09-30 23:04:46'),(47,'ZM-261001-7305',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,35.00,20.00,'Forfait ZEROH MOVA','Tarif unique Afrique de lÔÇÖOuest (0 ├á 5 kg)',0,'22','EUR',0.00,55.00,'pending_confirmation','pending','mobile_money',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261001-7305\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\nÔ£ë´©Å Email : sergefrancis808@gmail.com\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Orange In Black ÔÇö Taille M ├ù 1 ÔÇö 35,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 35,00 Ôé¼\n­ƒÜÜ LIVRAISON : 20,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 55,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Mobile Money\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-10-01 00:23:33','2026-10-01 00:23:52'),(48,'ZM-261001-6411',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,200.00,20.00,'Forfait ZEROH MOVA','Tarif unique Afrique de lÔÇÖOuest (0 ├á 5 kg)',0,'22','EUR',0.00,220.00,'pending_confirmation','pending','wero',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261001-6411\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Camo In White ÔÇö Taille S ├ù 1 ÔÇö 200,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 200,00 Ôé¼\n­ƒÜÜ LIVRAISON : 20,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 220,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Wero\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-10-01 00:56:35','2026-10-01 00:56:38'),(49,'ZM-261001-4032',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,235.00,20.00,'Forfait ZEROH MOVA','Tarif unique Afrique de lÔÇÖOuest (0 ├á 5 kg)',0,'22','EUR',0.00,255.00,'paid','pending','wero',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261001-4032\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Camo In White ÔÇö Taille M ├ù 1 ÔÇö 200,00 Ôé¼\nÔÇó Orange In Black ÔÇö Taille M ├ù 1 ÔÇö 35,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 235,00 Ôé¼\n­ƒÜÜ LIVRAISON : 20,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 255,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Wero\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-10-01 12:11:00','2026-10-01 12:12:31'),(51,'ZM-261001-4859',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,200.00,20.00,'Forfait ZEROH MOVA','Tarif unique Afrique de lÔÇÖOuest (0 ├á 5 kg)',0,'22','EUR',0.00,220.00,'pending_confirmation','pending','carte',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261001-4859\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Camo In White ÔÇö Taille S ├ù 1 ÔÇö 200,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 200,00 Ôé¼\n­ƒÜÜ LIVRAISON : 20,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 220,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Carte bancaire\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-10-01 13:07:42','2026-10-01 13:07:46'),(52,'ZM-261002-5454',NULL,'sergefrancis808@gmail.com','sciencestudent','0166000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,200.00,20.00,'Forfait ZEROH MOVA','Tarif unique Afrique de lÔÇÖOuest (0 ├á 5 kg)',0,'22','EUR',0.00,220.00,'pending_confirmation','pending','mobile_money',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261002-5454\n­ƒæñ Nom complet : sciencestudent\n­ƒô× T├®l├®phone : 0166000001\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Camo In White ÔÇö Taille S ├ù 1 ÔÇö 200,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 200,00 Ôé¼\n­ƒÜÜ LIVRAISON : 20,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 220,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Mobile Money\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-10-01 23:25:23','2026-10-01 23:25:31'),(54,'ZM-261002-2645',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,70.00,20.00,'Forfait ZEROH MOVA','Tarif unique Afrique de lÔÇÖOuest (0 ├á 5 kg)',0,'22','EUR',0.00,90.00,'pending_confirmation','pending','google_pay',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261002-2645\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Orange In Black ÔÇö Taille M ├ù 2 ÔÇö 70,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 70,00 Ôé¼\n­ƒÜÜ LIVRAISON : 20,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 90,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Google Pay\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-10-02 00:17:01','2026-10-02 00:17:12'),(55,'ZM-261017-1889',NULL,'sergefrancis808@gmail.com','zz','+22962000001','Retrait en main propre',NULL,'Retrait en main propre','','Retrait en main propre',NULL,60.00,0.00,'Retrait en main propre','Retrait en main propre',1,NULL,'EUR',0.00,60.00,'pending_confirmation','pending','mobile_money',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261017-1889\n­ƒæñ Nom complet : zz\n­ƒô× T├®l├®phone : +22962000001\n\n­ƒøì´©Å RETRAIT EN MAIN PROPRE\nLe client retire sa commande en main propre.\nLe lieu et lÔÇÖhoraire de retrait sont ├á d├®finir avec lui.\n\n­ƒøÆ ARTICLES\nÔÇó Red In White ÔÇö Taille XL ├ù 2 ÔÇö 60,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 60,00 Ôé¼\n­ƒøì´©Å RETRAIT : 0,00 Ôé¼ (retrait en main propre)\n­ƒÆÂ MONTANT TOTAL : 60,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Mobile Money\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-10-17 01:19:19','2026-10-17 01:19:23'),(56,'ZM-261018-6308',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,35.00,7.50,'Forfait ZEROH MOVA','Afrique de l\'Ouest ÔÇö 15 Ôé¼/kg (tranches)',0,'23','EUR',0.00,42.50,'pending_confirmation','pending','apple_pay',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261018-6308\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Orange In Black ÔÇö Taille M ├ù 1 ÔÇö 35,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 35,00 Ôé¼\n­ƒÜÜ LIVRAISON : 7,50 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 42,50 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Apple Pay\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-10-17 22:23:09','2026-10-17 22:23:15'),(57,'ZM-261018-6035',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,600.00,22.00,'Forfait ZEROH MOVA','Afrique de l\'Ouest ÔÇö 15 Ôé¼/kg (tranches)',0,'25','EUR',0.00,622.00,'pending_confirmation','pending','paypal',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261018-6035\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Camo In White ÔÇö Taille XL ├ù 3 ÔÇö 600,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 600,00 Ôé¼\n­ƒÜÜ LIVRAISON : 22,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 622,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : PayPal\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-10-17 23:35:37','2026-10-17 23:35:42'),(58,'ZM-261101-0780',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,70.00,15.00,'Forfait ZEROH MOVA','Afrique de l\'Ouest ÔÇö 15 Ôé¼/kg (tranches)',0,'24','EUR',0.00,85.00,'paid','pending','mobile_money',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261101-0780\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó Orange In Black ÔÇö Taille M ├ù 2 ÔÇö 70,00 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 70,00 Ôé¼\n­ƒÜÜ LIVRAISON : 15,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 85,00 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Mobile Money\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-11-01 15:18:38','2026-11-01 15:21:32'),(59,'ZM-261127-4826',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,110.54,10.00,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',0,'57','EUR',0.00,120.54,'pending_confirmation','pending','mobile_money',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261127-4826\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó ZEROH SLEEVE IN RED & WHITE ÔÇö Taille M ├ù 1 ÔÇö 30,00 Ôé¼\nÔÇó I FEEL THE ZEROH ÔÇö Taille M ÔÇö Couleur #2563EB ├ù 1 ÔÇö 35,27 Ôé¼\nÔÇó I FEEL THE ZEROH ÔÇö Taille XL ÔÇö Couleur #ffc9b8 ÔåÆ #f7b0cf ÔåÆ #c3a6ee (45┬░) ├ù 1 ÔÇö 45,27 Ôé¼\n\n­ƒÆ░ SOUS-TOTAL : 110,54 Ôé¼\n­ƒÜÜ LIVRAISON : 10,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 120,54 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Mobile Money\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-11-27 17:30:10','2026-11-27 17:30:24'),(60,'ZM-261128-8387',1,'sergefrancis808@gmail.com','uchiwa','66000001','Adresse de livraison',NULL,'Cotonou','00229','B├®nin',NULL,105.81,10.00,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',0,'57','EUR',0.00,115.81,'pending_confirmation','pending','mobile_money',NULL,NULL,NULL,'­ƒøì´©Å NOUVELLE COMMANDE ZEROH MOVA\n\n­ƒôª N┬░ de commande : ZM-261128-8387\n­ƒæñ Nom complet : uchiwa\n­ƒô× T├®l├®phone : 66000001\n\n­ƒÜÜ ADRESSE DE LIVRAISON\nAdresse de livraison\n00229 Cotonou\nB├®nin\n\n­ƒøÆ ARTICLES\nÔÇó I FEEL THE ZEROH ÔÇö Taille M ÔÇö Couleur #EE156C ÔÇö Noms uchiwa ├ù 3 ÔÇö 105,81 Ôé¼\n    ÔåÆ uchiwa\n\n­ƒÆ░ SOUS-TOTAL : 105,81 Ôé¼\n­ƒÜÜ LIVRAISON : 10,00 Ôé¼\n­ƒÆÂ MONTANT TOTAL : 115,81 Ôé¼\n\n­ƒÆ│ MODE DE PAIEMENT : Mobile Money\n\nÔ£à Commande envoy├®e depuis le site. Merci de me confirmer la bonne r├®ception.','2026-11-27 23:23:16','2026-11-27 23:23:27');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `packaging_rules`
--

DROP TABLE IF EXISTS `packaging_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `packaging_rules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `label` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_weight_kg` decimal(6,3) NOT NULL,
  `max_weight_kg` decimal(6,3) DEFAULT NULL,
  `extra_weight_kg` decimal(6,3) NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_packaging_min` (`min_weight_kg`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packaging_rules`
--

LOCK TABLES `packaging_rules` WRITE;
/*!40000 ALTER TABLE `packaging_rules` DISABLE KEYS */;
INSERT INTO `packaging_rules` VALUES (1,'JusquÔÇÖ├á 0,50 kg net',0.000,0.500,0.050,1),(2,'0,51 ├á 1,50 kg net',0.500,1.500,0.150,2),(3,'1,51 ├á 3,00 kg net',1.500,3.000,0.300,3),(4,'Plus de 3,00 kg net',3.000,NULL,0.500,4);
/*!40000 ALTER TABLE `packaging_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `partners`
--

DROP TABLE IF EXISTS `partners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `partners` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `type` enum('influenceur','revendeur','collab','autre') NOT NULL DEFAULT 'autre',
  `contact_name` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `commission_rate` decimal(5,2) DEFAULT NULL,
  `status` enum('actif','inactif') NOT NULL DEFAULT 'actif',
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `partners`
--

LOCK TABLES `partners` WRITE;
/*!40000 ALTER TABLE `partners` DISABLE KEYS */;
/*!40000 ALTER TABLE `partners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_categories`
--

DROP TABLE IF EXISTS `product_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_categories` (
  `product_id` int NOT NULL,
  `category_id` int NOT NULL,
  PRIMARY KEY (`product_id`,`category_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `product_categories_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_categories`
--

LOCK TABLES `product_categories` WRITE;
/*!40000 ALTER TABLE `product_categories` DISABLE KEYS */;
INSERT INTO `product_categories` VALUES (1,5),(2,5),(3,5),(5,6),(6,6),(7,7),(8,7),(10,8);
/*!40000 ALTER TABLE `product_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_images`
--

DROP TABLE IF EXISTS `product_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_images` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int NOT NULL,
  `path` varchar(255) NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_images`
--

LOCK TABLES `product_images` WRITE;
/*!40000 ALTER TABLE `product_images` DISABLE KEYS */;
INSERT INTO `product_images` VALUES (7,4,'assets/images/products/camo-in-white-1.jpeg',0),(8,4,'assets/images/products/camo-in-white-2.jpeg',1),(15,7,'assets/images/products/cuff-beanie-in-white-pink-6b062f3fb0389.jpeg',0),(16,8,'assets/images/products/cuff-beanie-in-black-orange-6b062f720b99d.jpeg',0),(17,9,'assets/images/products/tee-shirt-1-6b083c4720a41.svg',0),(20,3,'assets/images/products/pink-in-white-6b08c96f454ae.jpeg',2),(21,2,'assets/images/products/red-in-white-6b08c9d2475a3.jpeg',2),(22,1,'assets/images/products/orange-in-black-6b08ca2c6e4f0.jpeg',0),(23,6,'assets/images/products/pretty-mova-in-black-6b08cbbf5652c.jpeg',3),(24,6,'assets/images/products/pretty-mova-in-black-6b08cbbf641da.jpeg',4),(25,6,'assets/images/products/pretty-mova-in-black-6b08cbbf6e7aa.jpeg',5),(26,5,'assets/images/products/pretty-mova-in-red-6b08ccba4ea89.jpeg',0),(27,5,'assets/images/products/pretty-mova-in-red-6b08ccba5ca2f.jpeg',1),(29,10,'assets/images/products/i-feel-the-zeroh-6b08cf2519898.svg',3),(30,10,'assets/images/products/i-feel-the-zeroh-6b08cf3f876de.svg',4),(31,3,'assets/images/products/zeroh-sleeve-in-pink-white-6b08d2cec4d0d.jpeg',3),(32,3,'assets/images/products/zeroh-sleeve-in-pink-white-6b08d2ced1f20.jpeg',4),(33,1,'assets/images/products/zeroh-sleeve-in-orange-black-6b08d2f151a19.jpeg',1),(34,1,'assets/images/products/zeroh-sleeve-in-orange-black-6b08d2f15bbc3.jpeg',2),(35,1,'assets/images/products/zeroh-sleeve-in-orange-black-6b08d2ff48e43.jpeg',3),(36,2,'assets/images/products/zeroh-sleeve-in-red-white-6b08d34578d7d.jpeg',3),(37,2,'assets/images/products/zeroh-sleeve-in-red-white-6b08d39e11ada.jpeg',4),(38,10,'assets/images/products/i-feel-the-zeroh-6b097ea161961.svg',5),(39,10,'assets/images/products/i-feel-the-zeroh-6b097ea187afb.svg',6);
/*!40000 ALTER TABLE `product_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_sizes`
--

DROP TABLE IF EXISTS `product_sizes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_sizes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `product_id` int NOT NULL,
  `size` enum('XS','S','M','L','XL') NOT NULL,
  `stock` int NOT NULL DEFAULT '10',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_product_size` (`product_id`,`size`),
  CONSTRAINT `product_sizes_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=377 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_sizes`
--

LOCK TABLES `product_sizes` WRITE;
/*!40000 ALTER TABLE `product_sizes` DISABLE KEYS */;
INSERT INTO `product_sizes` VALUES (1,2,'XS',7),(2,3,'XS',1),(3,1,'XS',2),(4,4,'XS',10),(5,2,'S',10),(6,3,'S',10),(7,1,'S',10),(8,4,'S',10),(9,2,'M',10),(10,3,'M',10),(11,1,'M',10),(12,4,'M',7),(13,2,'L',10),(14,3,'L',10),(15,1,'L',10),(16,4,'L',10),(17,2,'XL',3),(18,3,'XL',5),(19,1,'XL',1),(20,4,'XL',10),(26,5,'XS',10),(27,5,'S',10),(28,5,'M',10),(29,5,'L',10),(30,5,'XL',10),(41,6,'XS',10),(42,6,'S',10),(43,6,'M',10),(44,6,'L',10),(45,6,'XL',10),(46,7,'XS',10),(47,7,'S',10),(48,7,'M',10),(49,7,'L',10),(50,7,'XL',10),(51,8,'XS',10),(52,8,'S',10),(53,8,'M',10),(54,8,'L',10),(55,8,'XL',10),(56,9,'XS',10),(57,9,'S',10),(58,9,'M',10),(59,9,'L',10),(60,9,'XL',10),(61,10,'XS',10),(62,10,'S',10),(63,10,'M',10),(64,10,'L',10),(65,10,'XL',10),(66,10,'2XL',10);
/*!40000 ALTER TABLE `product_sizes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text,
  `price` decimal(10,2) NOT NULL,
  `cost_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `weight_kg` decimal(6,3) NOT NULL DEFAULT '0.280',
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'ZEROH SLEEVE IN ORANGE & BLACK','zeroh-sleeve-in-orange-black','Pi├¿ce signature ZEROH MOVA ÔÇö orange sur noir. Z├®ro excuse, z├®ro doute.',35.00,0.00,0.280,1,'2026-09-16 18:52:18'),(2,'ZEROH SLEEVE IN RED & WHITE','zeroh-sleeve-in-red-white','Pi├¿ce ZEROH MOVA ÔÇö rouge sur blanc. Une mentalit├® avant un style.',30.00,0.00,0.280,1,'2026-09-16 18:52:18'),(3,'ZEROH SLEEVE IN PINK & WHITE','zeroh-sleeve-in-pink-white','Pi├¿ce ZEROH MOVA ÔÇö rose sur blanc. Toujours avancer.',30.00,0.00,0.280,1,'2026-09-16 18:52:18'),(4,'Camo In White','camo-in-white','Pi├¿ce ├®dition camo ZEROH MOVA ÔÇö blanc. U gotta be dumb to not believe that.',200.00,0.00,0.300,0,'2026-09-16 18:52:18'),(5,'PRETTY MOVA IN RED','pretty-mova-in-red','Pi├¿ce ├®dition ZEROH MOVA ÔÇö Rouge. U gotta be dumb to not believe that.',44.27,0.00,0.280,1,'2026-11-25 00:40:36'),(6,'PRETTY MOVA IN BLACK','pretty-mova-in-black','Pi├¿ce ├®dition ZEROH MOVA ÔÇö Noir. U gotta be dumb to not believe that.',44.27,0.00,0.280,1,'2026-11-25 00:42:20'),(7,'MOVA CAP IN WHITE','mova-cap-in-white','Pi├¿ce ├®dition Bonnet ZEROH MOVA ÔÇö blanc & rose. U gotta be dumb to not believe that.',24.27,0.00,0.280,1,'2026-11-25 00:43:43'),(8,'MOVA CAP IN BLACK','mova-cap-in-black','Pi├¿ce ├®dition Bonnet ZEROH MOVA ÔÇö noir & orange. U gotta be dumb to not believe that.',24.27,0.00,0.280,1,'2026-11-25 00:44:33'),(9,'tee shirt 1','tee-shirt-1','Pi├¿ce ├®dition Tee-Shirt ZEROH MOVA ÔÇö noir. U gotta be dumb to not believe that.',25.00,0.00,0.280,0,'2026-11-26 14:03:50'),(10,'I FEEL THE ZEROH','i-feel-the-zeroh','Pi├¿ce ├®dition Tee-Shirt ZEROH MOVA ÔÇö noir. U gotta be dumb to not believe that.',35.27,0.00,0.280,1,'2026-11-26 14:07:14');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_orders`
--

DROP TABLE IF EXISTS `purchase_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `supplier_id` int NOT NULL,
  `order_date` date NOT NULL,
  `description` varchar(255) NOT NULL,
  `cost` decimal(10,2) NOT NULL,
  `status` enum('ordered','received','cancelled') NOT NULL DEFAULT 'ordered',
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `supplier_id` (`supplier_id`),
  CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_orders`
--

LOCK TABLES `purchase_orders` WRITE;
/*!40000 ALTER TABLE `purchase_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `schema_migrations`
--

DROP TABLE IF EXISTS `schema_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `schema_migrations` (
  `filename` varchar(190) NOT NULL,
  `applied_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`filename`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `schema_migrations`
--

LOCK TABLES `schema_migrations` WRITE;
/*!40000 ALTER TABLE `schema_migrations` DISABLE KEYS */;
INSERT INTO `schema_migrations` VALUES ('migration_categories.sql','2026-09-17 00:49:25'),('migration_contact.sql','2026-09-18 02:03:58'),('migration_district.sql','2026-09-17 00:39:38'),('migration_drop_admin_notification_email.sql','2026-10-01 01:17:49'),('migration_drop_payment_confirmed_at.sql','2026-09-30 13:44:06'),('migration_drop_warehouse_address.sql','2026-10-01 01:17:49'),('migration_fedapay.sql','2026-09-17 00:39:38'),('migration_mail.sql','2026-09-17 00:39:38'),('migration_order_item_colors.sql','2026-11-27 17:01:15'),('migration_order_item_personalisation.sql','2026-11-27 23:12:12'),('migration_order_payment_method.sql','2026-09-30 13:23:32'),('migration_order_pending_confirmation.sql','2026-09-30 13:23:33'),('migration_order_pickup.sql','2026-09-30 14:11:49'),('migration_settings_pk.sql','2026-09-17 00:39:38'),('migration_shipping_countries_french.sql','2026-09-24 23:44:26'),('migration_shipping_rates_new_tariffs_v2.sql','2026-11-01 20:26:32'),('migration_shipping_rates_new_tariffs.sql','2026-11-01 20:20:11'),('migration_shipping_rules.sql','2026-09-24 10:59:31'),('migration_shipping_west_africa_10eur.sql','2026-11-01 18:54:08'),('migration_shipping_west_africa_per_kg.sql','2026-10-05 12:00:19'),('migration_shipping_west_africa.sql','2026-09-24 10:59:31'),('migration_shipping_zones_french_labels.sql','2026-09-26 01:33:00'),('migration_shipping.sql','2026-09-17 00:39:38'),('migration_v2.sql','2026-09-17 00:39:38'),('migration_warehouse_address.sql','2026-09-25 10:17:11');
/*!40000 ALTER TABLE `schema_migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('free_shipping_threshold','150'),('instagram_username','zeroh_mova'),('low_stock_threshold','3'),('online_payments_enabled','0'),('order_prefix','ZM'),('orders_expiry_last_run','1795875511'),('shipping_fee','4.90'),('shop_name','ZEROH MOVA');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shipping_rates`
--

DROP TABLE IF EXISTS `shipping_rates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shipping_rates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `zone_id` int NOT NULL,
  `carrier` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `service` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_weight_kg` decimal(6,3) NOT NULL DEFAULT '0.000',
  `max_weight_kg` decimal(6,3) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'EUR',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rate` (`zone_id`,`carrier`,`service`,`max_weight_kg`),
  KEY `idx_zone_weight` (`zone_id`,`max_weight_kg`),
  CONSTRAINT `shipping_rates_ibfk_1` FOREIGN KEY (`zone_id`) REFERENCES `shipping_zones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shipping_rates`
--

LOCK TABLES `shipping_rates` WRITE;
/*!40000 ALTER TABLE `shipping_rates` DISABLE KEYS */;
INSERT INTO `shipping_rates` VALUES (35,1,'Colissimo (La Poste)','Colissimo Domicile ÔÇö France m├®tropolitaine',0.000,0.250,4.99,'EUR',1,1,'2026-11-01 20:26:32','2026-11-27 01:43:00'),(36,1,'Colissimo (La Poste)','Colissimo Domicile ÔÇö France m├®tropolitaine',0.250,0.500,7.49,'EUR',1,2,'2026-11-01 20:26:32','2026-11-27 01:47:13'),(37,1,'Colissimo (La Poste)','Colissimo Domicile ÔÇö France m├®tropolitaine',0.500,1.000,9.49,'EUR',1,3,'2026-11-01 20:26:32','2026-11-27 01:47:44'),(38,1,'Colissimo (La Poste)','Colissimo Domicile ÔÇö France m├®tropolitaine',1.000,2.000,10.99,'EUR',1,4,'2026-11-01 20:26:32','2026-11-27 01:48:10'),(39,1,'Colissimo (La Poste)','Colissimo Domicile ÔÇö France m├®tropolitaine',2.000,3.000,16.39,'EUR',1,5,'2026-11-01 20:26:32','2026-11-27 01:48:47'),(42,2,'Colissimo (La Poste)','Colissimo International ÔÇö Europe & Royaume-Uni',0.000,0.500,15.50,'EUR',1,1,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(43,2,'Colissimo (La Poste)','Colissimo International ÔÇö Europe & Royaume-Uni',0.500,1.000,19.90,'EUR',1,2,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(44,2,'Colissimo (La Poste)','Colissimo International ÔÇö Europe & Royaume-Uni',1.000,2.000,22.90,'EUR',1,3,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(45,2,'Colissimo (La Poste)','Colissimo International ÔÇö Europe & Royaume-Uni',2.000,5.000,29.50,'EUR',1,4,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(49,3,'FedEx Express','FedEx International Economy ÔÇö ├ëtats-Unis & Canada',0.000,0.500,16.75,'EUR',1,1,'2026-11-01 20:26:32','2026-11-27 01:43:45'),(50,3,'FedEx Express','FedEx International Economy ÔÇö ├ëtats-Unis & Canada',0.500,1.000,19.00,'EUR',1,2,'2026-11-01 20:26:32','2026-11-27 01:44:03'),(51,3,'FedEx Express','FedEx International Economy ÔÇö ├ëtats-Unis & Canada',1.000,2.000,24.50,'EUR',1,3,'2026-11-01 20:26:32','2026-11-27 01:44:18'),(52,3,'FedEx Express','FedEx International Economy ÔÇö ├ëtats-Unis & Canada',2.000,3.000,29.50,'EUR',1,4,'2026-11-01 20:26:32','2026-11-27 01:44:34'),(53,3,'FedEx Express','FedEx International Economy ÔÇö ├ëtats-Unis & Canada',3.000,5.000,38.50,'EUR',1,5,'2026-11-01 20:26:32','2026-11-27 01:44:56'),(57,4,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',0.000,1.000,10.00,'EUR',1,2,'2026-11-01 20:26:32','2026-11-27 23:25:33'),(58,4,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',1.000,1.500,15.00,'EUR',1,3,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(59,4,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',1.500,2.000,20.00,'EUR',1,4,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(60,4,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',2.000,2.500,25.00,'EUR',1,5,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(61,4,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',2.500,3.000,30.00,'EUR',1,6,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(62,4,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',3.000,3.500,35.00,'EUR',1,7,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(63,4,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',3.500,4.000,40.00,'EUR',1,8,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(64,4,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',4.000,4.500,45.00,'EUR',1,9,'2026-11-01 20:26:32','2026-11-01 20:26:32'),(65,4,'Forfait ZEROH MOVA','Afrique de lÔÇÖOuest ÔÇö tranches',4.500,5.000,50.00,'EUR',1,10,'2026-11-01 20:26:32','2026-11-01 20:26:32');
/*!40000 ALTER TABLE `shipping_rates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shipping_zones`
--

DROP TABLE IF EXISTS `shipping_zones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shipping_zones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `countries` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_zone_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shipping_zones`
--

LOCK TABLES `shipping_zones` WRITE;
/*!40000 ALTER TABLE `shipping_zones` DISABLE KEYS */;
INSERT INTO `shipping_zones` VALUES (1,'FR','France m├®tropolitaine','France, Monaco, Andorre',1,1,'2026-09-24 10:59:31'),(2,'EU','Europe (Union europ├®enne & Royaume-Uni)','Allemagne, Autriche, Belgique, Bulgarie, Chypre, Croatie, Danemark, Espagne, Estonie, Finlande, Gr├¿ce, Hongrie, Irlande, Islande, Italie, Lettonie, Liechtenstein, Lituanie, Luxembourg, Malte, Norv├¿ge, Pays-Bas, Pologne, Portugal, R├®publique tch├¿que, Roumanie, Royaume-Uni, Angleterre, Londres, Slovaquie, Slov├®nie, Su├¿de, Suisse',1,2,'2026-09-24 10:59:31'),(3,'US_CA','├ëtats-Unis & Canada','├ëtats-Unis, Canada',1,3,'2026-09-24 10:59:31'),(4,'WEST_AFRICA','Afrique de lÔÇÖOuest','B├®nin, Burkina Faso, Cap-Vert, C├┤te dÔÇÖIvoire, Gambie, Ghana, Guin├®e, Guin├®e-Bissau, Lib├®ria, Mali, Mauritanie, Niger, Nigeria, S├®n├®gal, Sierra Leone, Togo',1,4,'2026-09-24 10:59:31');
/*!40000 ALTER TABLE `shipping_zones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `contact_name` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-28 15:00:19
