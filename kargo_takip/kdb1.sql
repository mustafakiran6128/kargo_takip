-- --------------------------------------------------------
-- Sunucu:                       127.0.0.1
-- Sunucu sürümü:                8.4.3 - MySQL Community Server - GPL
-- Sunucu İşletim Sistemi:       Win64
-- HeidiSQL Sürüm:               12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- kargo_takip için veritabanı yapısı dökülüyor
CREATE DATABASE IF NOT EXISTS `kargo_takip` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `kargo_takip`;

-- tablo yapısı dökülüyor kargo_takip.cargos
CREATE TABLE IF NOT EXISTS `cargos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tracking_no` varchar(50) NOT NULL,
  `sender_name` varchar(100) NOT NULL,
  `receiver_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `cargo_type` varchar(50) NOT NULL,
  `delivery_date` date NOT NULL,
  `delivery_time` time NOT NULL,
  `status` enum('Hazırlanıyor','Şubede','Dağıtımda','Teslim Edildi') DEFAULT 'Hazırlanıyor',
  `branch_name` varchar(100) DEFAULT 'Merkez Toplama',
  `assigned_kurye_id` int DEFAULT NULL,
  `delivery_code` varchar(10) DEFAULT NULL,
  `desi` int DEFAULT '0',
  `price` decimal(10,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tracking_no` (`tracking_no`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- kargo_takip.cargos: ~3 rows (yaklaşık) tablosu için veriler indiriliyor
INSERT INTO `cargos` (`id`, `tracking_no`, `sender_name`, `receiver_name`, `phone`, `address`, `cargo_type`, `delivery_date`, `delivery_time`, `status`, `branch_name`, `assigned_kurye_id`, `delivery_code`, `desi`, `price`, `created_at`) VALUES
	(1, '4768031870', 'enes kadir', 'şehmuz azat', '05562541454', 'ismet paşa mah. fikretüstündağ cad. kardelen .', 'koli', '2026-07-16', '15:00:00', 'Hazırlanıyor', 'Merkez Toplama', NULL, NULL, 0, 0.00, '2026-07-16 07:28:31'),
	(2, '589658744215', 'ahmet cakır', 'ayşe sarı', '0565425412', 'zartzurt cad. zartzurt mah. zart/zurt', 'dosya', '2026-07-18', '12:00:00', 'Hazırlanıyor', 'Merkez Toplama', NULL, NULL, 0, 0.00, '2026-07-16 07:36:30'),
	(3, '974582', 'mustafa alturan', 'kadir soymaz', '0545658595', 'ismetpaşa mahallesi hürriyet caddesi 12 kadıköy/istanbul', 'paket', '2026-07-16', '17:00:00', 'Dağıtımda', 'İstanbul Anadolu Şubesi', 3, '1587', 3, 115.00, '2026-07-16 11:20:28');

-- tablo yapısı dökülüyor kargo_takip.cargo_logs
CREATE TABLE IF NOT EXISTS `cargo_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cargo_id` int NOT NULL,
  `status_text` varchar(100) NOT NULL,
  `note` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `cargo_id` (`cargo_id`),
  CONSTRAINT `cargo_logs_ibfk_1` FOREIGN KEY (`cargo_id`) REFERENCES `cargos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- kargo_takip.cargo_logs: ~2 rows (yaklaşık) tablosu için veriler indiriliyor
INSERT INTO `cargo_logs` (`id`, `cargo_id`, `status_text`, `note`, `created_at`) VALUES
	(1, 3, 'Şubede', 'Kargo gönderi kaydı sistemde ilk defa oluşturuldu. Sorumlu Şube: İstanbul Anadolu Şubesi', '2026-07-16 11:20:28'),
	(2, 3, 'Dağıtımda', 'Kargo durumu güncellendi: Şubede -> Dağıtımda', '2026-07-16 11:20:44');

-- tablo yapısı dökülüyor kargo_takip.messages
CREATE TABLE IF NOT EXISTS `messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_fullname` varchar(100) NOT NULL,
  `user_role` varchar(50) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `message_text` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- kargo_takip.messages: ~0 rows (yaklaşık) tablosu için veriler indiriliyor
INSERT INTO `messages` (`id`, `user_fullname`, `user_role`, `subject`, `message_text`, `created_at`) VALUES
	(1, 'Sistem Yöneticisi', 'Admin', '🏢 Şube / Talep Talebi', 'su sebilimiz olsa güzel olur susuyor oğlanlar', '2026-07-16 11:56:46');

-- tablo yapısı dökülüyor kargo_takip.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `role` enum('Admin','Operatör','Kurye') NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- kargo_takip.users: ~3 rows (yaklaşık) tablosu için veriler indiriliyor
INSERT INTO `users` (`id`, `username`, `password`, `fullname`, `role`, `created_at`) VALUES
	(1, 'admin', '$2y$10$vK6Wl8yqV5uK5zJvE3u1u.XFz6gZ3gE3gE3gE3gE3gE3gE3gE3gE3', 'Sistem Yöneticisi', 'Admin', '2026-07-16 08:36:36'),
	(2, 'operator1', '$2y$10$vK6Wl8yqV5uK5zJvE3u1u.XFz6gZ3gE3gE3gE3gE3gE3gE3gE3gE3', 'Ahmet Yılmaz (Masa Başı)', 'Operatör', '2026-07-16 08:36:36'),
	(3, 'kurye1', '$2y$10$vK6Wl8yqV5uK5zJvE3u1u.XFz6gZ3gE3gE3gE3gE3gE3gE3gE3gE3', 'Mehmet Demir (Saha)', 'Kurye', '2026-07-16 08:36:36');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
