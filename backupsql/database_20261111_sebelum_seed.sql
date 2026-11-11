-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: db_pengaduan_smkn7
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
-- Table structure for table `alur_proses`
--

DROP TABLE IF EXISTS `alur_proses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alur_proses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `laporan_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `tipe` enum('validasi','penolakan','proses','ajukan_selesai','dikembalikan','selesai','catatan') NOT NULL DEFAULT 'catatan',
  `isi` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `laporan_id` (`laporan_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `alur_proses_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `alur_proses_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alur_proses`
--

LOCK TABLES `alur_proses` WRITE;
/*!40000 ALTER TABLE `alur_proses` DISABLE KEYS */;
/*!40000 ALTER TABLE `alur_proses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kategori`
--

DROP TABLE IF EXISTS `kategori`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kategori` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama` (`nama`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kategori`
--

LOCK TABLES `kategori` WRITE;
/*!40000 ALTER TABLE `kategori` DISABLE KEYS */;
INSERT INTO `kategori` VALUES (4,'Akademik / Pembelajaran'),(7,'Kantin'),(3,'Keamanan'),(2,'Kebersihan'),(5,'Kedisiplinan'),(8,'Lainnya'),(6,'Perpustakaan'),(1,'Sarana & Prasarana');
/*!40000 ALTER TABLE `kategori` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `laporan`
--

DROP TABLE IF EXISTS `laporan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `laporan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_tiket` varchar(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `jenis` enum('Pengaduan','Kritik','Saran') NOT NULL DEFAULT 'Pengaduan',
  `judul` varchar(150) NOT NULL,
  `isi` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `anonim` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('Menunggu Validasi','Diproses','Menunggu Konfirmasi','Selesai','Ditolak') NOT NULL DEFAULT 'Menunggu Validasi',
  `alasan_tolak` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `no_tiket` (`no_tiket`),
  KEY `user_id` (`user_id`),
  KEY `kategori_id` (`kategori_id`),
  CONSTRAINT `laporan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `laporan_ibfk_2` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `laporan`
--

LOCK TABLES `laporan` WRITE;
/*!40000 ALTER TABLE `laporan` DISABLE KEYS */;
INSERT INTO `laporan` VALUES (2,'TKT-260924-6262',3,4,'Pengaduan','Gua pintar','gw pinter banget anjir asli','bukti_1790245084_9664.jpg',1,'Selesai',NULL,'2026-09-24 10:18:04'),(3,'TKT-261102-1154',7,3,'Pengaduan','Terjadi vandalisme','saya mengaku melihat vandalisme','bukti_1793600179_8d8f0769.jpeg',0,'Selesai',NULL,'2026-11-02 06:16:19'),(8,'TKT-261109-4862',20,2,'Kritik','tidak menjaga kebersihan','banyak sampah dibawah laci',NULL,0,'Menunggu Validasi',NULL,'2026-11-09 03:41:30');
/*!40000 ALTER TABLE `laporan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifikasi`
--

DROP TABLE IF EXISTS `notifikasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `isi` varchar(255) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `dibaca` tinyint(1) NOT NULL DEFAULT 0,
  `dibuat` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `dibaca` (`dibaca`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifikasi`
--

LOCK TABLES `notifikasi` WRITE;
/*!40000 ALTER TABLE `notifikasi` DISABLE KEYS */;
INSERT INTO `notifikasi` VALUES (1,1,'Pendaftar baru menunggu approval: Fatu Rizki','NIS 202619 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',1,'2026-10-19 04:29:35'),(2,4,'Akun kamu di-approve!','Sekarang kamu bisa login dan membuat laporan.','/BELAJARPHP-Fahkri/pengaduan-saran/login.php',0,'2026-10-19 04:30:26'),(3,1,'Pendaftar baru menunggu approval: Fatu Rizki','NIS 202620 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',1,'2026-10-19 04:36:48'),(4,3,'Tanggapan baru: TKT-260924-6262','Status: Selesai — diproses yagestya','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=2',0,'2026-10-29 04:04:29'),(5,3,'Tanggapan baru: TKT-260924-6262','Status: Diproses — diproses ygy','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=2',0,'2026-10-29 04:04:36'),(6,1,'Pendaftar baru menunggu approval: Fadil','NIS 202421 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',0,'2026-10-29 04:48:18'),(7,6,'Akun kamu di-approve!','Sekarang kamu bisa login dan membuat laporan.','/BELAJARPHP-Fahkri/pengaduan-saran/login.php',0,'2026-10-29 04:49:25'),(8,1,'Pendaftar baru menunggu approval: Fahri','NIS 202625 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',1,'2026-11-02 06:07:07'),(9,7,'Akun kamu di-approve!','Sekarang kamu bisa login dan membuat laporan.','/BELAJARPHP-Fahkri/pengaduan-saran/login.php',0,'2026-11-02 06:08:03'),(10,1,'Laporan baru: TKT-261102-1154','Terjadi vandalisme','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=3',1,'2026-11-02 06:16:19'),(11,7,'Tanggapan baru: TKT-261102-1154','Status: Selesai — Sudah selesai masalahnya','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=3',0,'2026-11-02 06:25:46'),(58,1,'Pendaftar baru menunggu approval: Aulya','NIS 325051 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',1,'2026-11-09 03:35:06'),(59,18,'Pendaftar baru menunggu approval: Aulya','NIS 325051 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',0,'2026-11-09 03:35:06'),(60,19,'Pendaftar baru menunggu approval: Aulya','NIS 325051 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',0,'2026-11-09 03:35:06'),(61,20,'Akun kamu di-approve!','Sekarang kamu bisa login dan membuat laporan.','/BELAJARPHP-Fahkri/pengaduan-saran/login.php',1,'2026-11-09 03:35:40'),(62,1,'Laporan baru: TKT-261109-4862','Kritik — tidak menjaga kebersihan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=8',0,'2026-11-09 03:41:30'),(63,16,'Laporan baru: TKT-261109-4862','Kritik — tidak menjaga kebersihan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=8',0,'2026-11-09 03:41:30'),(64,18,'Laporan baru: TKT-261109-4862','Kritik — tidak menjaga kebersihan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=8',0,'2026-11-09 03:41:30'),(65,19,'Laporan baru: TKT-261109-4862','Kritik — tidak menjaga kebersihan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=8',0,'2026-11-09 03:41:30');
/*!40000 ALTER TABLE `notifikasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tanggapan`
--

DROP TABLE IF EXISTS `tanggapan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tanggapan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `laporan_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `isi` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `laporan_id` (`laporan_id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `tanggapan_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tanggapan_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tanggapan`
--

LOCK TABLES `tanggapan` WRITE;
/*!40000 ALTER TABLE `tanggapan` DISABLE KEYS */;
INSERT INTO `tanggapan` VALUES (2,2,1,'oke','2026-09-24 10:18:55'),(3,2,1,'ya','2026-09-24 10:19:17'),(4,2,1,'diproses yagestya','2026-10-29 04:04:29'),(5,2,1,'diproses ygy','2026-10-29 04:04:36'),(6,3,1,'Sudah selesai masalahnya','2026-11-02 06:25:46');
/*!40000 ALTER TABLE `tanggapan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nis` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('siswa','petugas_validasi','petugas_proses','admin','superadmin') NOT NULL DEFAULT 'siswa',
  `status_akun` enum('pending','approved') NOT NULL DEFAULT 'approved',
  `status_ban` enum('aktif','banned') NOT NULL DEFAULT 'aktif',
  `banned_at` timestamp NULL DEFAULT NULL,
  `banned_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nis` (`nis`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','Administrator Sekolah','admin@smkn7batam.sch.id','$2y$10$xk8yaLlKCmOkh0KaZE1ZqudYucKamVNEa310VUYKYuUeJ6Cz.5U9G','superadmin','approved','aktif',NULL,NULL,'2026-09-24 09:58:37'),(3,'2024001','Siswa Demo','siswa.demo@smkn7batam.sch.id','$2y$10$OnN/iFm.RydiZitGquuTpu8koZhO0o65bCuEzMi6rLxcqPunnmYI6','siswa','approved','aktif',NULL,NULL,'2026-09-24 10:11:22'),(4,'202619','Fatu Rizki','fatu@gmail.com','$2y$10$bhRcdq97tMLXFk8xf6Vpv.pNT2tOPGEZYIN8vYSQX9WaSfW88SeTG','siswa','approved','aktif',NULL,NULL,'2026-10-19 04:29:35'),(6,'202421','Fadil','fadil@gmail.com','$2y$10$CDc57QENDY3V6EvEK15x1.1.kO.GH.OcAdBQl1VsWFr5w4ttfbSRa','siswa','approved','aktif',NULL,NULL,'2026-10-29 04:48:18'),(7,'202625','Fahri','fahri@gmail.com','$2y$10$Ygh7LmlJcvJfC.VfujZRqeO5IfadSSFxb.0qWsdb.6NS.E1z99I0O','siswa','approved','aktif',NULL,NULL,'2026-11-02 06:07:07'),(15,'siswa','Contoh Siswa','siswa@sapa.local','$2y$10$7SsNDyHdHu5en7JuYK9.UeCPzlwJM4yFiWcLViPE8a8tJJNJJYgCW','siswa','approved','aktif',NULL,NULL,'2026-11-08 03:33:42'),(16,'validasi','Contoh Petugas Validasi','validasi@sapa.local','$2y$10$uZMvvxiyOI2dpbsF9llte.Oo3Qp5.8IBaOl4I13I9Eii.qTlnRpy6','petugas_validasi','approved','aktif',NULL,NULL,'2026-11-08 03:33:42'),(17,'proses','Contoh Petugas Proses','proses@sapa.local','$2y$10$Vvj5/r5j.6GDJ6Z7eGOlJuq0aS0vjF5z/PHdfId4sILhB6828Dsu.','petugas_proses','approved','aktif',NULL,NULL,'2026-11-08 03:33:42'),(18,'adminsekolah','Contoh Admin Sekolah','adminsekolah@sapa.local','$2y$10$SzvKoPyLJ3V8DzDutAwf0.nVfx4wX2CmWYnsCrJ2PXLKoXMCk2YYG','admin','approved','aktif',NULL,NULL,'2026-11-08 03:33:42'),(19,'superadmin','Contoh Superadmin','superadmin@sapa.local','$2y$10$dcmXI0JS.Yioels5U8zyMeZQ5PGRqQMh2EQ0SbxIUSELSoKtORRM6','superadmin','approved','aktif',NULL,NULL,'2026-11-08 03:33:42'),(20,'325051','Aulya','aulyariskia.2009@gmail.com','$2y$10$FjRyzbJEoL9X0ajPCBhOfeAxjNk.C3sm4xYhU7HCH7eprNL/H0x9q','siswa','approved','aktif',NULL,NULL,'2026-11-09 03:35:06');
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

-- Dump completed on 2026-11-11 14:10:38
