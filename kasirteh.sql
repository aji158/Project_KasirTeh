-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: tes_laravel
-- ------------------------------------------------------
-- Server version	8.4.13-0ubuntu0.26.04.1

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
-- Table structure for table `bahan`
--

DROP TABLE IF EXISTS `bahan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bahan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` enum('bahan_baku','kemasan') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `satuan` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stok` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stok_minimum` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bahan`
--

LOCK TABLES `bahan` WRITE;
/*!40000 ALTER TABLE `bahan` DISABLE KEYS */;
INSERT INTO `bahan` VALUES (1,'Serbuk Teh','bahan_baku','3000gr',4770.00,100.00,'2026-12-04 22:52:23','2026-12-19 16:46:24'),(2,'Gula Pasir','bahan_baku','gr',2425.00,200.00,'2026-12-04 22:52:23','2026-12-19 16:46:24'),(3,'Susu Kental Manis','bahan_baku','ml',1100.00,150.00,'2026-12-04 22:52:23','2026-12-19 06:47:51'),(4,'Serbuk Mangga','bahan_baku','gr',600.00,80.00,'2026-12-04 22:52:23','2026-12-19 16:46:24'),(5,'Serbuk Matcha','bahan_baku','gr',330.00,50.00,'2026-12-04 22:52:23','2026-12-19 16:46:24'),(6,'Kerupuk Udang','bahan_baku','pcs',145.00,20.00,'2026-12-04 22:52:23','2026-12-12 10:00:30'),(7,'Serbuk Melon','bahan_baku','gr',490.00,60.00,'2026-12-04 22:52:23','2026-12-19 07:06:08'),(8,'Keripik Pisang','bahan_baku','pcs',90.00,15.00,'2026-12-04 22:52:23','2026-12-19 16:33:33'),(9,'Cup Plastik 500ml','kemasan','pcs',408.00,50.00,'2026-12-04 22:52:23','2026-12-19 16:46:24'),(10,'Sedotan','kemasan','pcs',408.00,50.00,'2026-12-04 22:52:23','2026-12-19 16:46:24'),(11,'Kantong Plastik','kemasan','pcs',265.00,30.00,'2026-12-04 22:52:23','2026-12-19 16:46:24');
/*!40000 ALTER TABLE `bahan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba','i:1;',1797747976),('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba:timer','i:1797747976;',1797747976);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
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
-- Table structure for table `detail_transaksi`
--

DROP TABLE IF EXISTS `detail_transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detail_transaksi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `transaksi_id` bigint unsigned NOT NULL,
  `menu_id` bigint unsigned NOT NULL,
  `nama_menu` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga_satuan` int unsigned NOT NULL,
  `jumlah` smallint unsigned NOT NULL,
  `subtotal` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `detail_transaksi_transaksi_id_foreign` (`transaksi_id`),
  KEY `detail_transaksi_menu_id_foreign` (`menu_id`),
  CONSTRAINT `detail_transaksi_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`),
  CONSTRAINT `detail_transaksi_transaksi_id_foreign` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_transaksi`
--

LOCK TABLES `detail_transaksi` WRITE;
/*!40000 ALTER TABLE `detail_transaksi` DISABLE KEYS */;
INSERT INTO `detail_transaksi` VALUES (1,1,3,'Es Teh Matcha',8000,1,8000),(2,1,4,'Es Teh Melon',7000,1,7000),(3,1,1,'Es Teh Original',5000,1,5000),(4,1,7,'Kletikan Original',10000,1,10000),(5,1,8,'Snack Kerupuk',3000,1,3000),(6,2,9,'Keripik Pisang',4000,1,4000),(7,2,1,'Es Teh Original',5000,1,5000),(8,3,9,'Keripik Pisang',4000,1,4000),(9,3,8,'Snack Kerupuk',3000,2,6000),(10,3,7,'Kletikan Original',10000,2,20000),(11,3,1,'Es Teh Original',5000,2,10000),(12,3,4,'Es Teh Melon',7000,2,14000),(13,4,3,'Es Teh Matcha',8000,1,8000),(14,4,4,'Es Teh Melon',7000,1,7000),(15,4,9,'Keripik Pisang',4000,1,4000),(16,4,8,'Snack Kerupuk',3000,1,3000),(17,5,9,'Keripik Pisang',4000,1,4000),(18,5,4,'Es Teh Melon',7000,1,7000),(19,5,2,'Es Teh Mangga',7000,1,7000),(20,5,7,'Kletikan Original',10000,1,10000),(21,5,1,'Es Teh Original',5000,1,5000),(22,6,8,'Snack Kerupuk',3000,3,9000),(23,6,9,'Keripik Pisang',4000,3,12000),(24,6,6,'Susu Vanila',8000,4,32000),(25,6,1,'Es Teh Original',5000,2,10000),(26,7,2,'Es Teh Mangga',7000,1,7000),(27,7,3,'Es Teh Matcha',8000,1,8000),(28,7,1,'Es Teh Original',5000,4,20000),(29,8,8,'Snack Kerupuk',3000,1,3000),(30,8,9,'Keripik Pisang',4000,1,4000),(31,8,3,'Es Teh Matcha',8000,1,8000),(32,8,7,'Kletikan Original',10000,2,20000),(33,8,1,'Es Teh Original',5000,1,5000),(34,9,3,'Es Teh Matcha',8000,1,8000),(35,9,1,'Es Teh Original',3000,1,3000),(36,9,2,'Es Teh Mangga',7000,1,7000),(37,10,2,'Es Teh Mangga',7000,3,21000),(38,10,3,'Es Teh Matcha',8000,1,8000),(39,11,2,'Es Teh Mangga',7000,2,14000),(40,11,3,'Es Teh Matcha',8000,1,8000),(41,11,4,'Es Teh Melon',7000,1,7000),(42,12,2,'Es Teh Mangga',7000,3,21000),(43,12,3,'Es Teh Matcha',8000,2,16000),(44,13,2,'Es Teh Mangga',7000,2,14000),(45,13,3,'Es Teh Matcha',8000,3,24000),(46,13,4,'Es Teh Melon',7000,3,21000),(47,13,1,'Es Teh Original',3000,7,21000),(48,13,7,'Kletikan Original',10000,3,30000),(49,13,8,'Snack Kerupuk',3000,3,9000),(50,13,9,'Keripik Pisang',4000,3,12000),(51,13,6,'Susu Vanila',8000,3,24000),(52,14,2,'Es Teh Mangga',7000,2,14000),(53,14,1,'Es Teh Original',0,1,0),(54,15,1,'Es Teh Original',3000,1,3000),(55,16,6,'Susu Vanila',8000,1,8000),(56,16,3,'Es Teh Matcha',8000,1,8000),(57,17,2,'Es Teh Mangga',7000,1,7000),(58,18,2,'Es Teh Mangga',7000,1,7000),(59,18,3,'Es Teh Matcha',8000,1,8000),(60,18,4,'Es Teh Melon',7000,1,7000),(61,18,1,'Es Teh Original',3000,3,9000),(62,18,9,'Keripik Pisang',4000,1,4000),(63,18,7,'Kletikan Original',10000,1,10000),(64,19,2,'Es Teh Mangga',7000,1,7000),(65,19,3,'Es Teh Matcha',8000,1,8000),(66,19,4,'Es Teh Melon',7000,1,7000),(67,20,2,'Es Teh Mangga',7000,1,7000),(68,20,3,'Es Teh Matcha',8000,1,8000),(69,20,9,'Keripik Pisang',4000,1,4000),(70,21,2,'Es Teh Mangga',7000,1,7000),(71,21,3,'Es Teh Matcha',8000,1,8000),(72,21,7,'Kletikan Original',10000,1,10000);
/*!40000 ALTER TABLE `detail_transaksi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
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
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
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
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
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
-- Table structure for table `komposisi_menu`
--

DROP TABLE IF EXISTS `komposisi_menu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `komposisi_menu` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `menu_id` bigint unsigned NOT NULL,
  `bahan_id` bigint unsigned NOT NULL,
  `jumlah` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `komposisi_menu_menu_id_foreign` (`menu_id`),
  KEY `komposisi_menu_bahan_id_foreign` (`bahan_id`),
  CONSTRAINT `komposisi_menu_bahan_id_foreign` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `komposisi_menu_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `komposisi_menu`
--

LOCK TABLES `komposisi_menu` WRITE;
/*!40000 ALTER TABLE `komposisi_menu` DISABLE KEYS */;
INSERT INTO `komposisi_menu` VALUES (1,1,1,15.00),(2,1,2,20.00),(3,1,9,1.00),(4,1,10,1.00),(5,2,1,15.00),(6,2,4,10.00),(7,2,2,15.00),(8,2,9,1.00),(9,2,10,1.00),(10,3,1,10.00),(11,3,5,10.00),(12,3,2,15.00),(13,3,9,1.00),(14,3,10,1.00),(15,5,3,50.00),(16,5,2,10.00),(17,5,9,1.00),(18,5,10,1.00),(19,6,3,50.00),(20,6,2,10.00),(21,6,9,1.00),(22,6,10,1.00),(23,7,1,20.00),(24,7,2,25.00),(25,7,9,1.00),(26,7,10,1.00),(27,7,11,1.00),(28,8,6,5.00),(29,8,11,1.00),(30,4,1,15.00),(31,4,7,10.00),(32,4,2,15.00),(33,4,9,1.00),(34,4,10,1.00),(35,9,8,5.00),(36,9,11,1.00);
/*!40000 ALTER TABLE `komposisi_menu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `member`
--

DROP TABLE IF EXISTS `member`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `member` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `poin` int unsigned NOT NULL DEFAULT '0',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `member_no_hp_unique` (`no_hp`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `member`
--

LOCK TABLES `member` WRITE;
/*!40000 ALTER TABLE `member` DISABLE KEYS */;
INSERT INTO `member` VALUES (1,'Aji','087863566547',15,1,'2026-12-19 07:03:35','2026-12-19 16:46:24'),(2,'pra bo who','081234567890',6,1,'2026-12-19 16:32:45','2026-12-19 16:33:33');
/*!40000 ALTER TABLE `member` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `menu`
--

DROP TABLE IF EXISTS `menu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `menu` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` enum('ES TEH','KLETIKAN','SUSU','SNACK') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga` int unsigned NOT NULL,
  `gambar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terlaris` tinyint(1) NOT NULL DEFAULT '0',
  `tersedia` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `menu`
--

LOCK TABLES `menu` WRITE;
/*!40000 ALTER TABLE `menu` DISABLE KEYS */;
INSERT INTO `menu` VALUES (1,'Es Teh Original','ES TEH',3000,'menu/2ySS3CEgLQlQ28SrjHNZwCgJFHupcCKp08vRBYe5.jpg',1,1,'2026-12-04 22:52:23','2026-12-07 07:00:56'),(2,'Es Teh Mangga','ES TEH',7000,'menu/2XeWbehXJoA8M5aHZ4EaXck1O8qXriB3lKedcyno.jpg',0,1,'2026-12-04 22:52:23','2026-12-07 07:00:07'),(3,'Es Teh Matcha','ES TEH',8000,'menu/F4EFdO5AqVAnVNbManPcUGBNjCB021XMmZjMKVmc.jpg',0,1,'2026-12-04 22:52:23','2026-12-07 07:00:21'),(4,'Es Teh Melon','ES TEH',7000,'menu/sJK4f6ZBPLjGqhaGxmBTVajoWceus2wAXCScCG0i.jpg',0,1,'2026-12-04 22:52:23','2026-12-07 07:00:46'),(5,'Susu Coklat','SUSU',8000,'menu/jZFz4mTQWoST91g3m0eBXMcpqdQT60JwmqEfL6z3.png',0,0,'2026-12-04 22:52:23','2026-12-12 09:39:08'),(6,'Susu Vanila','SUSU',8000,'menu/xKnqrQ20tfFwWbdBgxsOFkLqelgY7Oo6krQmlu6e.jpg',0,1,'2026-12-04 22:52:23','2026-12-07 07:03:37'),(7,'Kletikan Original','KLETIKAN',10000,'menu/bzokUFh8KF8IUi9RX7zS0mhRVB79dPDkPuCbKp9N.jpg',1,1,'2026-12-04 22:52:23','2026-12-07 07:01:12'),(8,'Snack Kerupuk','SNACK',3000,NULL,0,1,'2026-12-04 22:52:23','2026-12-04 22:52:23'),(9,'Keripik Pisang','SNACK',4000,NULL,0,1,'2026-12-04 22:52:23','2026-12-04 22:52:23');
/*!40000 ALTER TABLE `menu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2024_01_01_000001_create_menus_table',1),(5,'2024_01_01_000002_create_ingredients_table',1),(6,'2024_01_01_000003_create_menu_ingredients_table',1),(7,'2024_01_01_000004_create_promos_table',1),(8,'2024_01_01_000005_create_transactions_table',1),(9,'2024_01_01_000006_create_transaction_items_table',1),(10,'2024_01_01_000007_create_stock_logs_table',1),(11,'2026_12_13_015449_add_aktif_to_pengguna_table',2),(12,'2026_12_19_132500_create_member_table',3),(13,'2026_12_19_132501_create_riwayat_poin_table',3),(14,'2026_12_19_132502_add_member_id_to_transaksi_table',3);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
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
-- Table structure for table `pengguna`
--

DROP TABLE IF EXISTS `pengguna`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengguna` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `peran` enum('admin','kasir') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pengguna_username_unique` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengguna`
--

LOCK TABLES `pengguna` WRITE;
/*!40000 ALTER TABLE `pengguna` DISABLE KEYS */;
INSERT INTO `pengguna` VALUES (1,'Sari Admin','Sari.Admin','admin',1,'$2y$12$F.qjfgWv6M3PJFvj9hMnYetM14YSZ3qlhfXud4Tt0zo4IAYOTDb2y',NULL,'2026-12-04 22:52:23','2026-12-04 22:52:23'),(2,'Budi Kasir','budi.kasir','kasir',1,'$2y$12$tggumh/uwvaMkeEDTSwWt.W2EX7en1/3crh8lfDQjJp8Eq6QjcmYy',NULL,'2026-12-04 22:52:23','2026-12-04 22:52:23'),(3,'Rafi Pra Bowo','rafi.kasir','kasir',1,'$2y$12$PQjmGTYMRvoKG0D3IAGp6ewPRsKmCLrZO8hX07Yc8T.1AoisLH0O2',NULL,'2026-12-12 19:03:59','2026-12-12 19:03:59'),(4,'Edho Kafir','Edho.kasir','kasir',1,'$2y$12$xIYdpBu810m2BWSUaSeQbeQLKaoQYta93pWgPY1SxC4wTHFz8V5He',NULL,'2026-12-17 02:35:05','2026-12-17 02:35:05');
/*!40000 ALTER TABLE `pengguna` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promo`
--

DROP TABLE IF EXISTS `promo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promo` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` enum('persentase','nominal','gratis_item') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai` decimal(10,2) NOT NULL DEFAULT '0.00',
  `min_jumlah_item` int unsigned DEFAULT NULL,
  `min_total_belanja` int unsigned DEFAULT NULL,
  `menu_gratis_id` bigint unsigned DEFAULT NULL,
  `berlaku_dari` date DEFAULT NULL,
  `berlaku_hingga` date DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `promo_menu_gratis_id_foreign` (`menu_gratis_id`),
  CONSTRAINT `promo_menu_gratis_id_foreign` FOREIGN KEY (`menu_gratis_id`) REFERENCES `menu` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promo`
--

LOCK TABLES `promo` WRITE;
/*!40000 ALTER TABLE `promo` DISABLE KEYS */;
INSERT INTO `promo` VALUES (1,'Diskon 10%','persentase',10.00,NULL,150000,NULL,NULL,NULL,1,'2026-12-04 22:52:23','2026-12-12 18:36:48'),(2,'diskon borongan','persentase',15.00,NULL,150000,NULL,'2026-12-12','2026-12-31',1,'2026-12-12 09:59:43','2026-12-12 09:59:43'),(3,'buy 2 get 1','gratis_item',0.00,3,NULL,1,'2026-12-12','2026-12-31',1,'2026-12-12 10:15:18','2026-12-12 18:44:20');
/*!40000 ALTER TABLE `promo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `riwayat_poin`
--

DROP TABLE IF EXISTS `riwayat_poin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `riwayat_poin` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` bigint unsigned NOT NULL,
  `transaksi_id` bigint unsigned DEFAULT NULL,
  `jenis` enum('masuk','keluar','koreksi') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_poin` int NOT NULL,
  `poin_sebelum` int unsigned NOT NULL,
  `poin_sesudah` int unsigned NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `riwayat_poin_member_id_foreign` (`member_id`),
  KEY `riwayat_poin_transaksi_id_foreign` (`transaksi_id`),
  CONSTRAINT `riwayat_poin_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `member` (`id`),
  CONSTRAINT `riwayat_poin_transaksi_id_foreign` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `riwayat_poin`
--

LOCK TABLES `riwayat_poin` WRITE;
/*!40000 ALTER TABLE `riwayat_poin` DISABLE KEYS */;
INSERT INTO `riwayat_poin` VALUES (1,1,19,'masuk',7,0,7,'Transaksi INV-261219-005','2026-12-19 07:06:08','2026-12-19 07:06:08'),(2,2,20,'masuk',6,0,6,'Transaksi INV-261219-006','2026-12-19 16:33:33','2026-12-19 16:33:33'),(3,1,21,'masuk',8,7,15,'Transaksi INV-261219-007','2026-12-19 16:46:24','2026-12-19 16:46:24');
/*!40000 ALTER TABLE `riwayat_poin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `riwayat_stok`
--

DROP TABLE IF EXISTS `riwayat_stok`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `riwayat_stok` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `bahan_id` bigint unsigned NOT NULL,
  `pengguna_id` bigint unsigned NOT NULL,
  `jenis` enum('masuk','keluar','koreksi') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_perubahan` decimal(10,2) NOT NULL,
  `stok_sebelum` decimal(10,2) NOT NULL,
  `stok_sesudah` decimal(10,2) NOT NULL,
  `keterangan` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `riwayat_stok_bahan_id_foreign` (`bahan_id`),
  KEY `riwayat_stok_pengguna_id_foreign` (`pengguna_id`),
  CONSTRAINT `riwayat_stok_bahan_id_foreign` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`),
  CONSTRAINT `riwayat_stok_pengguna_id_foreign` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=152 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `riwayat_stok`
--

LOCK TABLES `riwayat_stok` WRITE;
/*!40000 ALTER TABLE `riwayat_stok` DISABLE KEYS */;
INSERT INTO `riwayat_stok` VALUES (1,2,2,'masuk',2000.00,2000.00,4000.00,NULL,'2026-12-05 14:01:59'),(2,8,2,'masuk',5.00,150.00,155.00,NULL,'2026-12-05 21:19:32'),(3,1,2,'keluar',-60.00,1000.00,940.00,'Transaksi INV-261206-001','2026-12-05 21:31:34'),(4,5,2,'keluar',-10.00,500.00,490.00,'Transaksi INV-261206-001','2026-12-05 21:31:34'),(5,2,2,'keluar',-75.00,4000.00,3925.00,'Transaksi INV-261206-001','2026-12-05 21:31:34'),(6,9,2,'keluar',-4.00,500.00,496.00,'Transaksi INV-261206-001','2026-12-05 21:31:34'),(7,10,2,'keluar',-4.00,500.00,496.00,'Transaksi INV-261206-001','2026-12-05 21:31:34'),(8,7,2,'keluar',-10.00,600.00,590.00,'Transaksi INV-261206-001','2026-12-05 21:31:34'),(9,11,2,'keluar',-2.00,300.00,298.00,'Transaksi INV-261206-001','2026-12-05 21:31:34'),(10,6,2,'keluar',-5.00,200.00,195.00,'Transaksi INV-261206-001','2026-12-05 21:31:34'),(11,8,2,'keluar',-5.00,155.00,150.00,'Transaksi INV-261206-002','2026-12-06 12:07:58'),(12,11,2,'keluar',-1.00,298.00,297.00,'Transaksi INV-261206-002','2026-12-06 12:07:58'),(13,1,2,'keluar',-15.00,940.00,925.00,'Transaksi INV-261206-002','2026-12-06 12:07:58'),(14,2,2,'keluar',-20.00,3925.00,3905.00,'Transaksi INV-261206-002','2026-12-06 12:07:58'),(15,9,2,'keluar',-1.00,496.00,495.00,'Transaksi INV-261206-002','2026-12-06 12:07:58'),(16,10,2,'keluar',-1.00,496.00,495.00,'Transaksi INV-261206-002','2026-12-06 12:07:58'),(17,8,2,'keluar',-5.00,150.00,145.00,'Transaksi INV-261206-003','2026-12-06 12:25:44'),(18,11,2,'keluar',-5.00,297.00,292.00,'Transaksi INV-261206-003','2026-12-06 12:25:44'),(19,6,2,'keluar',-10.00,195.00,185.00,'Transaksi INV-261206-003','2026-12-06 12:25:44'),(20,1,2,'keluar',-100.00,925.00,825.00,'Transaksi INV-261206-003','2026-12-06 12:25:44'),(21,2,2,'keluar',-120.00,3905.00,3785.00,'Transaksi INV-261206-003','2026-12-06 12:25:44'),(22,9,2,'keluar',-6.00,495.00,489.00,'Transaksi INV-261206-003','2026-12-06 12:25:44'),(23,10,2,'keluar',-6.00,495.00,489.00,'Transaksi INV-261206-003','2026-12-06 12:25:44'),(24,7,2,'keluar',-20.00,590.00,570.00,'Transaksi INV-261206-003','2026-12-06 12:25:44'),(25,1,2,'keluar',-25.00,825.00,800.00,'Transaksi INV-261206-004','2026-12-06 12:26:47'),(26,5,2,'keluar',-10.00,490.00,480.00,'Transaksi INV-261206-004','2026-12-06 12:26:47'),(27,2,2,'keluar',-30.00,3785.00,3755.00,'Transaksi INV-261206-004','2026-12-06 12:26:47'),(28,9,2,'keluar',-2.00,489.00,487.00,'Transaksi INV-261206-004','2026-12-06 12:26:47'),(29,10,2,'keluar',-2.00,489.00,487.00,'Transaksi INV-261206-004','2026-12-06 12:26:47'),(30,7,2,'keluar',-10.00,570.00,560.00,'Transaksi INV-261206-004','2026-12-06 12:26:47'),(31,8,2,'keluar',-5.00,145.00,140.00,'Transaksi INV-261206-004','2026-12-06 12:26:47'),(32,11,2,'keluar',-2.00,292.00,290.00,'Transaksi INV-261206-004','2026-12-06 12:26:47'),(33,6,2,'keluar',-5.00,185.00,180.00,'Transaksi INV-261206-004','2026-12-06 12:26:47'),(34,8,2,'keluar',-5.00,140.00,135.00,'Transaksi INV-261206-005','2026-12-06 12:27:05'),(35,11,2,'keluar',-2.00,290.00,288.00,'Transaksi INV-261206-005','2026-12-06 12:27:05'),(36,1,2,'keluar',-65.00,800.00,735.00,'Transaksi INV-261206-005','2026-12-06 12:27:05'),(37,7,2,'keluar',-10.00,560.00,550.00,'Transaksi INV-261206-005','2026-12-06 12:27:05'),(38,2,2,'keluar',-75.00,3755.00,3680.00,'Transaksi INV-261206-005','2026-12-06 12:27:05'),(39,9,2,'keluar',-4.00,487.00,483.00,'Transaksi INV-261206-005','2026-12-06 12:27:05'),(40,10,2,'keluar',-4.00,487.00,483.00,'Transaksi INV-261206-005','2026-12-06 12:27:05'),(41,4,2,'keluar',-10.00,800.00,790.00,'Transaksi INV-261206-005','2026-12-06 12:27:05'),(42,6,2,'keluar',-15.00,180.00,165.00,'Transaksi INV-261206-006','2026-12-06 12:35:45'),(43,11,2,'keluar',-6.00,288.00,282.00,'Transaksi INV-261206-006','2026-12-06 12:35:45'),(44,8,2,'keluar',-15.00,135.00,120.00,'Transaksi INV-261206-006','2026-12-06 12:35:45'),(45,3,2,'keluar',-200.00,1500.00,1300.00,'Transaksi INV-261206-006','2026-12-06 12:35:45'),(46,2,2,'keluar',-80.00,3680.00,3600.00,'Transaksi INV-261206-006','2026-12-06 12:35:45'),(47,9,2,'keluar',-6.00,483.00,477.00,'Transaksi INV-261206-006','2026-12-06 12:35:45'),(48,10,2,'keluar',-6.00,483.00,477.00,'Transaksi INV-261206-006','2026-12-06 12:35:45'),(49,1,2,'keluar',-30.00,735.00,705.00,'Transaksi INV-261206-006','2026-12-06 12:35:45'),(50,1,2,'keluar',-85.00,705.00,620.00,'Transaksi INV-261207-001','2026-12-07 04:44:00'),(51,4,2,'keluar',-10.00,790.00,780.00,'Transaksi INV-261207-001','2026-12-07 04:44:00'),(52,2,2,'keluar',-110.00,3600.00,3490.00,'Transaksi INV-261207-001','2026-12-07 04:44:00'),(53,9,2,'keluar',-6.00,477.00,471.00,'Transaksi INV-261207-001','2026-12-07 04:44:00'),(54,10,2,'keluar',-6.00,477.00,471.00,'Transaksi INV-261207-001','2026-12-07 04:44:00'),(55,5,2,'keluar',-10.00,480.00,470.00,'Transaksi INV-261207-001','2026-12-07 04:44:00'),(56,6,2,'keluar',-5.00,165.00,160.00,'Transaksi INV-261207-002','2026-12-07 04:44:26'),(57,11,2,'keluar',-4.00,282.00,278.00,'Transaksi INV-261207-002','2026-12-07 04:44:26'),(58,8,2,'keluar',-5.00,120.00,115.00,'Transaksi INV-261207-002','2026-12-07 04:44:26'),(59,1,2,'keluar',-65.00,620.00,555.00,'Transaksi INV-261207-002','2026-12-07 04:44:26'),(60,5,2,'keluar',-10.00,470.00,460.00,'Transaksi INV-261207-002','2026-12-07 04:44:26'),(61,2,2,'keluar',-85.00,3490.00,3405.00,'Transaksi INV-261207-002','2026-12-07 04:44:26'),(62,9,2,'keluar',-4.00,471.00,467.00,'Transaksi INV-261207-002','2026-12-07 04:44:26'),(63,10,2,'keluar',-4.00,471.00,467.00,'Transaksi INV-261207-002','2026-12-07 04:44:26'),(64,1,2,'keluar',-40.00,555.00,515.00,'Transaksi INV-261207-003','2026-12-07 07:05:23'),(65,5,2,'keluar',-10.00,460.00,450.00,'Transaksi INV-261207-003','2026-12-07 07:05:23'),(66,2,2,'keluar',-50.00,3405.00,3355.00,'Transaksi INV-261207-003','2026-12-07 07:05:23'),(67,9,2,'keluar',-3.00,467.00,464.00,'Transaksi INV-261207-003','2026-12-07 07:05:23'),(68,10,2,'keluar',-3.00,467.00,464.00,'Transaksi INV-261207-003','2026-12-07 07:05:23'),(69,4,2,'keluar',-10.00,780.00,770.00,'Transaksi INV-261207-003','2026-12-07 07:05:23'),(70,1,2,'keluar',-55.00,515.00,460.00,'Transaksi INV-261210-001','2026-12-10 02:54:35'),(71,4,2,'keluar',-30.00,770.00,740.00,'Transaksi INV-261210-001','2026-12-10 02:54:35'),(72,2,2,'keluar',-60.00,3355.00,3295.00,'Transaksi INV-261210-001','2026-12-10 02:54:35'),(73,9,2,'keluar',-4.00,464.00,460.00,'Transaksi INV-261210-001','2026-12-10 02:54:35'),(74,10,2,'keluar',-4.00,464.00,460.00,'Transaksi INV-261210-001','2026-12-10 02:54:35'),(75,5,2,'keluar',-10.00,450.00,440.00,'Transaksi INV-261210-001','2026-12-10 02:54:35'),(76,1,2,'keluar',-55.00,460.00,405.00,'Transaksi INV-261212-001','2026-12-12 09:40:02'),(77,4,2,'keluar',-20.00,740.00,720.00,'Transaksi INV-261212-001','2026-12-12 09:40:02'),(78,2,2,'keluar',-60.00,3295.00,3235.00,'Transaksi INV-261212-001','2026-12-12 09:40:02'),(79,9,2,'keluar',-4.00,460.00,456.00,'Transaksi INV-261212-001','2026-12-12 09:40:02'),(80,10,2,'keluar',-4.00,460.00,456.00,'Transaksi INV-261212-001','2026-12-12 09:40:02'),(81,5,2,'keluar',-10.00,440.00,430.00,'Transaksi INV-261212-001','2026-12-12 09:40:02'),(82,7,2,'keluar',-10.00,550.00,540.00,'Transaksi INV-261212-001','2026-12-12 09:40:02'),(83,1,2,'keluar',-65.00,405.00,340.00,'Transaksi INV-261212-002','2026-12-12 09:43:59'),(84,4,2,'keluar',-30.00,720.00,690.00,'Transaksi INV-261212-002','2026-12-12 09:43:59'),(85,2,2,'keluar',-75.00,3235.00,3160.00,'Transaksi INV-261212-002','2026-12-12 09:43:59'),(86,9,2,'keluar',-5.00,456.00,451.00,'Transaksi INV-261212-002','2026-12-12 09:43:59'),(87,10,2,'keluar',-5.00,456.00,451.00,'Transaksi INV-261212-002','2026-12-12 09:43:59'),(88,5,2,'keluar',-20.00,430.00,410.00,'Transaksi INV-261212-002','2026-12-12 09:43:59'),(89,1,2,'keluar',-270.00,340.00,70.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(90,2,2,'keluar',-365.00,3160.00,2795.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(91,4,2,'keluar',-20.00,690.00,670.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(92,9,2,'keluar',-21.00,451.00,430.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(93,10,2,'keluar',-21.00,451.00,430.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(94,5,2,'keluar',-30.00,410.00,380.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(95,7,2,'keluar',-30.00,540.00,510.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(96,11,2,'keluar',-9.00,278.00,269.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(97,6,2,'keluar',-15.00,160.00,145.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(98,8,2,'keluar',-15.00,115.00,100.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(99,3,2,'keluar',-150.00,1300.00,1150.00,'Transaksi INV-261212-003','2026-12-12 10:00:30'),(100,1,2,'keluar',-45.00,70.00,25.00,'Transaksi INV-261213-001','2026-12-12 18:48:02'),(101,4,2,'keluar',-20.00,670.00,650.00,'Transaksi INV-261213-001','2026-12-12 18:48:02'),(102,2,2,'keluar',-50.00,2795.00,2745.00,'Transaksi INV-261213-001','2026-12-12 18:48:02'),(103,9,2,'keluar',-3.00,430.00,427.00,'Transaksi INV-261213-001','2026-12-12 18:48:02'),(104,10,2,'keluar',-3.00,430.00,427.00,'Transaksi INV-261213-001','2026-12-12 18:48:02'),(105,1,2,'keluar',-15.00,25.00,10.00,'Transaksi INV-261219-001','2026-12-19 05:51:58'),(106,2,2,'keluar',-20.00,2745.00,2725.00,'Transaksi INV-261219-001','2026-12-19 05:51:58'),(107,9,2,'keluar',-1.00,427.00,426.00,'Transaksi INV-261219-001','2026-12-19 05:51:58'),(108,10,2,'keluar',-1.00,427.00,426.00,'Transaksi INV-261219-001','2026-12-19 05:51:58'),(109,3,2,'keluar',-50.00,1150.00,1100.00,'Transaksi INV-261219-002','2026-12-19 06:47:51'),(110,2,2,'keluar',-25.00,2725.00,2700.00,'Transaksi INV-261219-002','2026-12-19 06:47:51'),(111,9,2,'keluar',-2.00,426.00,424.00,'Transaksi INV-261219-002','2026-12-19 06:47:51'),(112,10,2,'keluar',-2.00,426.00,424.00,'Transaksi INV-261219-002','2026-12-19 06:47:51'),(113,1,2,'keluar',-10.00,10.00,0.00,'Transaksi INV-261219-002','2026-12-19 06:47:51'),(114,5,2,'keluar',-10.00,380.00,370.00,'Transaksi INV-261219-002','2026-12-19 06:47:51'),(115,1,2,'masuk',5000.00,0.00,5000.00,NULL,'2026-12-19 06:52:32'),(116,1,2,'keluar',-15.00,5000.00,4985.00,'Transaksi INV-261219-003','2026-12-19 06:53:06'),(117,4,2,'keluar',-10.00,650.00,640.00,'Transaksi INV-261219-003','2026-12-19 06:53:06'),(118,2,2,'keluar',-15.00,2700.00,2685.00,'Transaksi INV-261219-003','2026-12-19 06:53:06'),(119,9,2,'keluar',-1.00,424.00,423.00,'Transaksi INV-261219-003','2026-12-19 06:53:06'),(120,10,2,'keluar',-1.00,424.00,423.00,'Transaksi INV-261219-003','2026-12-19 06:53:06'),(121,1,2,'keluar',-105.00,4985.00,4880.00,'Transaksi INV-261219-004','2026-12-19 07:04:53'),(122,4,2,'keluar',-10.00,640.00,630.00,'Transaksi INV-261219-004','2026-12-19 07:04:53'),(123,2,2,'keluar',-130.00,2685.00,2555.00,'Transaksi INV-261219-004','2026-12-19 07:04:53'),(124,9,2,'keluar',-7.00,423.00,416.00,'Transaksi INV-261219-004','2026-12-19 07:04:53'),(125,10,2,'keluar',-7.00,423.00,416.00,'Transaksi INV-261219-004','2026-12-19 07:04:53'),(126,5,2,'keluar',-10.00,370.00,360.00,'Transaksi INV-261219-004','2026-12-19 07:04:53'),(127,7,2,'keluar',-10.00,510.00,500.00,'Transaksi INV-261219-004','2026-12-19 07:04:53'),(128,8,2,'keluar',-5.00,100.00,95.00,'Transaksi INV-261219-004','2026-12-19 07:04:53'),(129,11,2,'keluar',-2.00,269.00,267.00,'Transaksi INV-261219-004','2026-12-19 07:04:53'),(130,1,2,'keluar',-40.00,4880.00,4840.00,'Transaksi INV-261219-005','2026-12-19 07:06:08'),(131,4,2,'keluar',-10.00,630.00,620.00,'Transaksi INV-261219-005','2026-12-19 07:06:08'),(132,2,2,'keluar',-45.00,2555.00,2510.00,'Transaksi INV-261219-005','2026-12-19 07:06:08'),(133,9,2,'keluar',-3.00,416.00,413.00,'Transaksi INV-261219-005','2026-12-19 07:06:08'),(134,10,2,'keluar',-3.00,416.00,413.00,'Transaksi INV-261219-005','2026-12-19 07:06:08'),(135,5,2,'keluar',-10.00,360.00,350.00,'Transaksi INV-261219-005','2026-12-19 07:06:08'),(136,7,2,'keluar',-10.00,500.00,490.00,'Transaksi INV-261219-005','2026-12-19 07:06:08'),(137,1,2,'keluar',-25.00,4840.00,4815.00,'Transaksi INV-261219-006','2026-12-19 16:33:33'),(138,4,2,'keluar',-10.00,620.00,610.00,'Transaksi INV-261219-006','2026-12-19 16:33:33'),(139,2,2,'keluar',-30.00,2510.00,2480.00,'Transaksi INV-261219-006','2026-12-19 16:33:33'),(140,9,2,'keluar',-2.00,413.00,411.00,'Transaksi INV-261219-006','2026-12-19 16:33:33'),(141,10,2,'keluar',-2.00,413.00,411.00,'Transaksi INV-261219-006','2026-12-19 16:33:33'),(142,5,2,'keluar',-10.00,350.00,340.00,'Transaksi INV-261219-006','2026-12-19 16:33:33'),(143,8,2,'keluar',-5.00,95.00,90.00,'Transaksi INV-261219-006','2026-12-19 16:33:33'),(144,11,2,'keluar',-1.00,267.00,266.00,'Transaksi INV-261219-006','2026-12-19 16:33:33'),(145,1,2,'keluar',-45.00,4815.00,4770.00,'Transaksi INV-261219-007','2026-12-19 16:46:24'),(146,4,2,'keluar',-10.00,610.00,600.00,'Transaksi INV-261219-007','2026-12-19 16:46:24'),(147,2,2,'keluar',-55.00,2480.00,2425.00,'Transaksi INV-261219-007','2026-12-19 16:46:24'),(148,9,2,'keluar',-3.00,411.00,408.00,'Transaksi INV-261219-007','2026-12-19 16:46:24'),(149,10,2,'keluar',-3.00,411.00,408.00,'Transaksi INV-261219-007','2026-12-19 16:46:24'),(150,5,2,'keluar',-10.00,340.00,330.00,'Transaksi INV-261219-007','2026-12-19 16:46:24'),(151,11,2,'keluar',-1.00,266.00,265.00,'Transaksi INV-261219-007','2026-12-19 16:46:24');
/*!40000 ALTER TABLE `riwayat_stok` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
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
INSERT INTO `sessions` VALUES ('ktg3yvCWiBm6SerGL8JD9Umxt0GNt05E0kf0VF3u',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','eyJfdG9rZW4iOiJrdldNWTZudXlRTGg5OWlveGV0MlRXVTQzb2liaFVDYXRRWGlxZXR6IiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDAiLCJyb3V0ZSI6ImxhbmRpbmcifX0=',1797748597),('QA7UTnTux6VwahxgBzhc6xPkuK2xspxLHh5ApPn8',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.42.0','eyJfdG9rZW4iOiJ4WjRuNkxSYld5TGtrUTZ6MWU1elJxY3FRVGhpSzZUOXdtMFVONjVuIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwIiwicm91dGUiOiJsYW5kaW5nIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfd2ViIjoiNzM1MDE0MWE1ODRlODNjMWZjYzkxYzYwZTg0ZjRmNjJlM2FhZTg1NzYzZTM1MTNjNzU4MTFjOTBmMzMzMzQ3YyJ9',1797745584);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaksi`
--

DROP TABLE IF EXISTS `transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaksi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nomor_invoice` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pengguna_id` bigint unsigned NOT NULL,
  `promo_id` bigint unsigned DEFAULT NULL,
  `member_id` bigint unsigned DEFAULT NULL,
  `subtotal` int unsigned NOT NULL,
  `total_diskon` int unsigned NOT NULL DEFAULT '0',
  `total_bayar` int unsigned NOT NULL,
  `metode_pembayaran` enum('tunai','qris') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_dibayar` int unsigned DEFAULT NULL,
  `kembalian` int unsigned DEFAULT NULL,
  `status` enum('lunas') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'lunas',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaksi_nomor_invoice_unique` (`nomor_invoice`),
  KEY `transaksi_pengguna_id_foreign` (`pengguna_id`),
  KEY `transaksi_promo_id_foreign` (`promo_id`),
  KEY `transaksi_member_id_foreign` (`member_id`),
  CONSTRAINT `transaksi_member_id_foreign` FOREIGN KEY (`member_id`) REFERENCES `member` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transaksi_pengguna_id_foreign` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `transaksi_promo_id_foreign` FOREIGN KEY (`promo_id`) REFERENCES `promo` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaksi`
--

LOCK TABLES `transaksi` WRITE;
/*!40000 ALTER TABLE `transaksi` DISABLE KEYS */;
INSERT INTO `transaksi` VALUES (1,'INV-261206-001',2,1,NULL,33000,3300,29700,'tunai',30000,300,'lunas','2026-12-05 21:31:34','2026-12-05 21:31:34'),(2,'INV-261206-002',2,NULL,NULL,9000,0,9000,'tunai',10000,1000,'lunas','2026-12-06 12:07:58','2026-12-06 12:07:58'),(3,'INV-261206-003',2,1,NULL,54000,5400,48600,'tunai',50000,1400,'lunas','2026-12-06 12:25:44','2026-12-06 12:25:44'),(4,'INV-261206-004',2,NULL,NULL,22000,0,22000,'tunai',25000,3000,'lunas','2026-12-06 12:26:47','2026-12-06 12:26:47'),(5,'INV-261206-005',2,NULL,NULL,33000,0,33000,'qris',NULL,NULL,'lunas','2026-12-06 12:27:05','2026-12-06 12:27:05'),(6,'INV-261206-006',2,1,NULL,63000,6300,56700,'tunai',56700,0,'lunas','2026-12-06 12:35:45','2026-12-06 12:35:45'),(7,'INV-261207-001',2,NULL,NULL,35000,0,35000,'tunai',50000,15000,'lunas','2026-12-07 04:44:00','2026-12-07 04:44:00'),(8,'INV-261207-002',2,NULL,NULL,40000,0,40000,'qris',NULL,NULL,'lunas','2026-12-07 04:44:26','2026-12-07 04:44:26'),(9,'INV-261207-003',2,NULL,NULL,18000,0,18000,'tunai',20000,2000,'lunas','2026-12-07 07:05:23','2026-12-07 07:05:23'),(10,'INV-261210-001',2,NULL,NULL,29000,0,29000,'tunai',30000,1000,'lunas','2026-12-10 02:54:35','2026-12-10 02:54:35'),(11,'INV-261212-001',2,1,NULL,29000,2900,26100,'tunai',30000,3900,'lunas','2026-12-12 09:40:02','2026-12-12 09:40:02'),(12,'INV-261212-002',2,1,NULL,37000,3700,33300,'tunai',50000,16700,'lunas','2026-12-12 09:43:59','2026-12-12 09:43:59'),(13,'INV-261212-003',2,2,NULL,155000,23250,131750,'tunai',140000,8250,'lunas','2026-12-12 10:00:30','2026-12-12 10:00:30'),(14,'INV-261213-001',2,3,NULL,17000,3000,14000,'tunai',20000,6000,'lunas','2026-12-12 18:48:02','2026-12-12 18:48:02'),(15,'INV-261219-001',2,NULL,NULL,3000,0,3000,'tunai',10000,7000,'lunas','2026-12-19 05:51:58','2026-12-19 05:51:58'),(16,'INV-261219-002',2,NULL,NULL,16000,0,16000,'tunai',20000,4000,'lunas','2026-12-19 06:47:51','2026-12-19 06:47:51'),(17,'INV-261219-003',2,NULL,NULL,7000,0,7000,'tunai',10000,3000,'lunas','2026-12-19 06:53:06','2026-12-19 06:53:06'),(18,'INV-261219-004',2,NULL,NULL,45000,0,45000,'tunai',50000,5000,'lunas','2026-12-19 07:04:53','2026-12-19 07:04:53'),(19,'INV-261219-005',2,NULL,1,22000,0,22000,'tunai',25000,3000,'lunas','2026-12-19 07:06:08','2026-12-19 07:06:08'),(20,'INV-261219-006',2,NULL,2,19000,0,19000,'tunai',20000,1000,'lunas','2026-12-19 16:33:33','2026-12-19 16:33:33'),(21,'INV-261219-007',2,NULL,1,25000,0,25000,'tunai',50000,25000,'lunas','2026-12-19 16:46:24','2026-12-19 16:46:24');
/*!40000 ALTER TABLE `transaksi` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-20 14:40:48
