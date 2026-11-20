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
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alur_proses`
--

LOCK TABLES `alur_proses` WRITE;
/*!40000 ALTER TABLE `alur_proses` DISABLE KEYS */;
INSERT INTO `alur_proses` VALUES (12,9,21,'validasi','Laporan sudah dicek ke ruang XII RPL 2. Kondisi AC memang tidak dingin.',NULL,'2026-06-18 03:02:00'),(13,9,22,'proses','Teknisi sekolah dijadwalkan mengecek unit AC pada Jumat pagi.',NULL,'2026-06-19 01:30:00'),(14,10,21,'validasi','Laporan valid, dicek langsung ke lokasi.',NULL,'2026-06-25 01:20:00'),(15,10,22,'proses','Petugas sarana mengganti tiga lampu TL di koridor.',NULL,'2026-06-26 02:10:00'),(16,10,22,'ajukan_selesai','Perbaikan selesai, mohon konfirmasi.',NULL,'2026-06-27 06:00:00'),(17,10,23,'selesai','Perbaikan sudah sesuai. Laporan ditutup.',NULL,'2026-06-28 01:15:00'),(18,11,21,'validasi','Laporan valid, kondisi kantin dicek saat jam istirahat.',NULL,'2026-07-08 06:00:00'),(19,11,22,'proses','Menambah dua tempat sampah dan jadwal piket kebersihan kantin.',NULL,'2026-07-09 00:40:00'),(20,11,22,'ajukan_selesai','Penambahan tempat sampah dan jadwal piket sudah berjalan.',NULL,'2026-07-10 07:00:00'),(21,11,23,'selesai','Perbaikan sudah cukup. Laporan ditutup.',NULL,'2026-07-11 01:30:00'),(22,12,21,'validasi','Saran sudah dicek dan relevan dengan program kebersihan sekolah.',NULL,'2026-07-21 04:00:00'),(23,12,22,'proses','Usulan diteruskan ke bagian sarana dan akan diuji coba di beberapa kelas.',NULL,'2026-07-22 02:00:00'),(24,12,22,'ajukan_selesai','Uji coba tempat sampah terpisah sudah dimulai di 6 kelas.',NULL,'2026-08-01 07:00:00'),(25,13,21,'penolakan','Kritik diterima, tetapi perubahan jam istirahat belum bisa dilakukan tahun ini. Alasan lengkap sudah dicantumkan.',NULL,'2026-08-05 01:00:00'),(26,14,21,'validasi','Laporan valid. Jumlah buku dicek bersama petugas perpustakaan.',NULL,'2026-08-19 06:00:00'),(27,14,22,'proses','Stok buku sedang dicek dan akan diajukan pengadaan.',NULL,'2026-08-20 02:30:00'),(28,16,21,'validasi','Saran valid dan sudah dibicarakan dengan pengelola kantin.',NULL,'2026-09-15 06:20:00'),(29,16,22,'proses','Akan ada menu sehat uji coba di kantin.',NULL,'2026-09-16 01:45:00'),(30,16,22,'ajukan_selesai','Menu sehat uji coba sudah tersedia.',NULL,'2026-09-20 03:00:00'),(31,17,21,'validasi','Laporan valid, sudah dicek bersama petugas keamanan.',NULL,'2026-09-29 00:30:00'),(32,17,22,'proses','Petugas keamanan diarahkan dan gerbang belakang dikunci saat jam pelajaran.',NULL,'2026-09-29 03:00:00'),(33,17,22,'ajukan_selesai','Pengawasan gerbang belakang sudah diperketat.',NULL,'2026-09-30 02:00:00'),(34,17,23,'selesai','Pengawasan sudah berjalan. Laporan ditutup.',NULL,'2026-10-01 01:00:00'),(35,18,21,'validasi','Laporan valid, kursi rusak sudah dicek di kelas.',NULL,'2026-10-06 02:45:00'),(36,18,22,'proses','Kursi rusak diganti dengan stok cadangan.',NULL,'2026-10-07 01:15:00'),(37,18,22,'ajukan_selesai','Empat kursi sudah diganti.',NULL,'2026-10-08 03:00:00'),(38,18,23,'selesai','Penggantian sudah sesuai. Laporan ditutup.',NULL,'2026-10-09 01:20:00'),(39,19,21,'validasi','Kritik valid dan sudah diteruskan ke bagian kesiswaan.',NULL,'2026-10-20 01:00:00'),(40,19,22,'proses','Akan dikoordinasikan dengan guru BK dan wali kelas.',NULL,'2026-10-21 02:00:00'),(41,20,21,'validasi','Laporan valid, koneksi wifi dicek di perpustakaan.',NULL,'2026-10-29 04:00:00'),(42,20,22,'proses','Access point di perpustakaan di-reset dan ditambah.',NULL,'2026-10-30 01:30:00'),(43,20,22,'ajukan_selesai','Koneksi wifi sudah stabil saat diuji.',NULL,'2026-11-01 02:00:00'),(44,20,23,'selesai','Perbaikan sudah sesuai. Laporan ditutup.',NULL,'2026-11-02 01:10:00'),(45,22,21,'validasi','Saran valid dan sudah diteruskan ke petugas perpustakaan.',NULL,'2026-11-10 07:00:00'),(46,22,22,'proses','Sedang menyusun daftar buku fiksi yang akan diusulkan.',NULL,'2026-11-11 01:00:00'),(47,22,22,'ajukan_selesai','Daftar buku sudah disusun dan diajukan ke kepala perpustakaan.',NULL,'2026-11-11 02:30:00'),(48,3,21,'validasi','Laporan valid. Lokasi dan kejadian sudah dicek bersama petugas keamanan.',NULL,'2026-11-02 06:18:00'),(49,3,22,'proses','Dikoordinasikan dengan petugas keamanan dan wali kelas.',NULL,'2026-11-02 06:22:00'),(50,3,22,'ajukan_selesai','Penanganan selesai, mohon konfirmasi admin.',NULL,'2026-11-02 06:24:00'),(51,3,23,'selesai','Laporan ditutup setelah penanganan selesai.',NULL,'2026-11-02 06:25:00'),(58,8,1,'validasi','Laporan divalidasi dan diteruskan ke Petugas Proses.',NULL,'2026-11-19 06:06:47'),(59,8,1,'ajukan_selesai','Petugas proses mengajukan laporan untuk dikonfirmasi selesai.',NULL,'2026-11-19 06:06:54'),(60,8,1,'selesai','Laporan dikonfirmasi selesai oleh admin.',NULL,'2026-11-19 06:07:01');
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
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `laporan`
--

LOCK TABLES `laporan` WRITE;
/*!40000 ALTER TABLE `laporan` DISABLE KEYS */;
INSERT INTO `laporan` VALUES (3,'TKT-261102-1154',7,3,'Pengaduan','Terjadi vandalisme','saya mengaku melihat vandalisme','bukti_1793600179_8d8f0769.jpeg',0,'Selesai',NULL,'2026-11-02 06:16:19'),(8,'TKT-261109-4862',20,2,'Kritik','tidak menjaga kebersihan','banyak sampah dibawah laci',NULL,0,'Selesai',NULL,'2026-11-09 03:41:30'),(9,'TKT-260618-0618',24,1,'Pengaduan','AC di ruang XII RPL 2 tidak dingin','AC di ruang XII RPL 2 sudah sekitar dua minggu tidak dingin. Saat siang ruangan terasa panas dan mengganggu konsentrasi belajar. Mohon unitnya dicek, mungkin perlu penambahan freon atau perbaikan.',NULL,0,'Diproses',NULL,'2026-06-18 02:14:00'),(10,'TKT-260625-0625',25,1,'Pengaduan','Lampu koridor lantai 2 mati','Lampu di koridor lantai 2 depan ruang XI AKL 1 mati sejak seminggu. Kalau jam istirahat koridornya gelap dan agak rawan. Mohon diganti.',NULL,0,'Selesai',NULL,'2026-06-25 00:45:00'),(11,'TKT-260708-0708',26,2,'Pengaduan','Sampah di kantin menumpuk saat jam istirahat','Saat jam istirahat, sampah di kantin cepat menumpuk dan sebagian berserakan di lantai. Tempat sampah yang tersedia kurang dan pengangkutan belum rutin. Mohon ditambah tempat sampah dan jadwal pengangkutan.',NULL,1,'Selesai',NULL,'2026-07-08 05:20:00'),(12,'TKT-260721-0721',27,2,'Saran','Tempat sampah terpisah untuk organik dan anorganik','Sebaiknya setiap kelas punya tempat sampah terpisah untuk sampah organik dan anorganik. Selain lebih rapi, siswa juga bisa terbiasa memilah sampah.',NULL,0,'Menunggu Konfirmasi',NULL,'2026-07-21 03:05:00'),(13,'TKT-260804-0804',28,4,'Kritik','Jam istirahat terlalu singkat','Jam istirahat hanya 15 menit. Siswa harus antre di kantin, ke toilet, dan kembali ke kelas. Banyak yang datang terlambat. Mohon dipertimbangkan menambah waktu istirahat.',NULL,0,'Ditolak','Kritik sudah kami terima. Namun jam istirahat saat ini sudah ditetapkan melalui rapat kurikulum dan mempertimbangkan total jam pelajaran. Perubahan jadwal belum bisa dilakukan tahun ini.','2026-08-04 02:30:00'),(14,'TKT-260819-0819',29,6,'Pengaduan','Buku paket di perpustakaan kurang lengkap','Buku paket untuk beberapa mata pelajaran di perpustakaan jumlahnya kurang dari jumlah siswa. Kami harus berbagi buku saat belajar. Mohon pengadaan buku dilengkapi.',NULL,0,'Diproses',NULL,'2026-08-19 04:10:00'),(15,'TKT-260903-0903',32,8,'Saran','Usul ekstrakurikuler coding dan robotik','Banyak siswa tertarik belajar coding dan robotik. Sekolah bisa membuka ekstrakurikuler baru atau bekerja sama dengan komunitas luar. Ini bisa jadi bekal keterampilan digital.',NULL,0,'Menunggu Validasi',NULL,'2026-09-03 01:20:00'),(16,'TKT-260915-0915',31,7,'Saran','Menu kantin perlu pilihan sehat','Menu kantin didominasi gorengan dan makanan manis. Sebaiknya ada pilihan sayur, buah, dan air mineral dengan harga terjangkau supaya siswa lebih sehat.',NULL,1,'Menunggu Konfirmasi',NULL,'2026-09-15 05:40:00'),(17,'TKT-260928-0928',24,3,'Pengaduan','Gerbang belakang sering terbuka saat jam pelajaran','Gerbang belakang dekat parkir sering terbuka dan tidak ada petugas jaga saat jam pelajaran. Siswa bisa keluar-masuk tanpa izin. Mohon pengawasan dan penutupan gerbang diperketat.',NULL,0,'Selesai',NULL,'2026-09-28 09:10:00'),(18,'TKT-261006-1006',25,1,'Pengaduan','Kursi kelas XI TKJ 1 rusak','Ada empat kursi di kelas XI TKJ 1 yang sandarannya patah dan berbahaya saat dipakai. Mohon segera diganti atau diperbaiki.',NULL,0,'Selesai',NULL,'2026-10-06 02:05:00'),(19,'TKT-261020-1020',26,5,'Kritik','Keterlambatan siswa perlu ditertibkan','Masih banyak siswa yang datang terlambat dan masuk kelas setelah pelajaran dimulai. Sebaiknya ada pencatatan dan pembinaan yang konsisten dari wali kelas dan BK.',NULL,1,'Diproses',NULL,'2026-10-20 00:25:00'),(20,'TKT-261029-1029',27,1,'Pengaduan','Wifi perpustakaan lambat','Wifi di perpustakaan sering lambat dan putus saat dipakai mencari materi. Mohon dicek akses point atau kapasitasnya.',NULL,0,'Selesai',NULL,'2026-10-29 03:15:00'),(21,'TKT-261105-1105',29,2,'Pengaduan','Toilet lantai 1 bau dan air tidak mengalir','Toilet lantai 1 dekat ruang guru bau dan air keran tidak mengalir sejak kemarin. Mohon diperbaiki karena siswa jadi kesulitan.',NULL,0,'Menunggu Validasi',NULL,'2026-11-05 02:40:00'),(22,'TKT-261110-1110',33,6,'Saran','Tambahkan buku fiksi di perpustakaan','Buku pelajaran sudah cukup, tapi koleksi fiksi masih sedikit. Banyak siswa ingin membaca novel atau cerpen. Mohon ditambah koleksi fiksi yang sesuai usia siswa.',NULL,0,'Menunggu Konfirmasi',NULL,'2026-11-10 06:10:00');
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
) ENGINE=InnoDB AUTO_INCREMENT=156 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifikasi`
--

LOCK TABLES `notifikasi` WRITE;
/*!40000 ALTER TABLE `notifikasi` DISABLE KEYS */;
INSERT INTO `notifikasi` VALUES (1,1,'Pendaftar baru menunggu approval: Fatu Rizki','NIS 202619 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',1,'2026-10-19 04:29:35'),(2,4,'Akun kamu di-approve!','Sekarang kamu bisa login dan membuat laporan.','/BELAJARPHP-Fahkri/pengaduan-saran/login.php',0,'2026-10-19 04:30:26'),(3,1,'Pendaftar baru menunggu approval: Fatu Rizki','NIS 202620 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',1,'2026-10-19 04:36:48'),(6,1,'Pendaftar baru menunggu approval: Fadil','NIS 202421 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',1,'2026-10-29 04:48:18'),(7,6,'Akun kamu di-approve!','Sekarang kamu bisa login dan membuat laporan.','/BELAJARPHP-Fahkri/pengaduan-saran/login.php',0,'2026-10-29 04:49:25'),(8,1,'Pendaftar baru menunggu approval: Fahri','NIS 202625 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',1,'2026-11-02 06:07:07'),(9,7,'Akun kamu di-approve!','Sekarang kamu bisa login dan membuat laporan.','/BELAJARPHP-Fahkri/pengaduan-saran/login.php',0,'2026-11-02 06:08:03'),(10,1,'Laporan baru: TKT-261102-1154','Terjadi vandalisme','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=3',1,'2026-11-02 06:16:19'),(11,7,'Tanggapan baru: TKT-261102-1154','Status: Selesai — Sudah selesai masalahnya','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=3',0,'2026-11-02 06:25:46'),(58,1,'Pendaftar baru menunggu approval: Aulya','NIS 325051 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',1,'2026-11-09 03:35:06'),(61,20,'Akun kamu di-approve!','Sekarang kamu bisa login dan membuat laporan.','/BELAJARPHP-Fahkri/pengaduan-saran/login.php',1,'2026-11-09 03:35:40'),(62,1,'Laporan baru: TKT-261109-4862','Kritik — tidak menjaga kebersihan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=8',1,'2026-11-09 03:41:30'),(66,21,'Laporan baru: TKT-260618-0618','Pengaduan - AC di ruang XII RPL 2 tidak dingin','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=9',1,'2026-06-18 02:14:00'),(67,1,'Laporan baru: TKT-260618-0618','Pengaduan - AC di ruang XII RPL 2 tidak dingin','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=9',1,'2026-06-18 02:14:00'),(68,22,'Laporan divalidasi: TKT-260618-0618','AC di ruang XII RPL 2 tidak dingin','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=9',1,'2026-06-18 03:02:00'),(69,24,'Update laporan: TKT-260618-0618','Status: Diproses - AC di ruang XII RPL 2 tidak dingin','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=9',1,'2026-06-19 01:30:00'),(70,21,'Laporan baru: TKT-260625-0625','Pengaduan - Lampu koridor lantai 2 mati','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=10',1,'2026-06-25 00:45:00'),(71,1,'Laporan baru: TKT-260625-0625','Pengaduan - Lampu koridor lantai 2 mati','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=10',1,'2026-06-25 00:45:00'),(72,22,'Laporan divalidasi: TKT-260625-0625','Lampu koridor lantai 2 mati','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=10',1,'2026-06-25 01:20:00'),(73,25,'Update laporan: TKT-260625-0625','Status: Diproses - Lampu koridor lantai 2 mati','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=10',1,'2026-06-26 02:10:00'),(74,1,'Menunggu konfirmasi: TKT-260625-0625','Lampu koridor lantai 2 mati','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=10',1,'2026-06-27 06:00:00'),(75,25,'Laporan selesai: TKT-260625-0625','Status: Selesai - Lampu koridor lantai 2 mati','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=10',1,'2026-06-28 01:15:00'),(76,21,'Laporan baru: TKT-260708-0708','Pengaduan - Sampah di kantin menumpuk saat jam istirahat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=11',1,'2026-07-08 05:20:00'),(77,1,'Laporan baru: TKT-260708-0708','Pengaduan - Sampah di kantin menumpuk saat jam istirahat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=11',1,'2026-07-08 05:20:00'),(78,22,'Laporan divalidasi: TKT-260708-0708','Sampah di kantin menumpuk saat jam istirahat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=11',1,'2026-07-08 06:00:00'),(79,26,'Update laporan: TKT-260708-0708','Status: Diproses - Sampah di kantin menumpuk saat jam istirahat','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=11',1,'2026-07-09 00:40:00'),(80,1,'Menunggu konfirmasi: TKT-260708-0708','Sampah di kantin menumpuk saat jam istirahat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=11',1,'2026-07-10 07:00:00'),(81,26,'Laporan selesai: TKT-260708-0708','Status: Selesai - Sampah di kantin menumpuk saat jam istirahat','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=11',1,'2026-07-11 01:30:00'),(82,21,'Laporan baru: TKT-260721-0721','Saran - Tempat sampah terpisah untuk organik dan anorganik','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=12',1,'2026-07-21 03:05:00'),(83,1,'Laporan baru: TKT-260721-0721','Saran - Tempat sampah terpisah untuk organik dan anorganik','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=12',1,'2026-07-21 03:05:00'),(84,22,'Laporan divalidasi: TKT-260721-0721','Tempat sampah terpisah untuk organik dan anorganik','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=12',1,'2026-07-21 04:00:00'),(85,27,'Update laporan: TKT-260721-0721','Status: Diproses - Tempat sampah terpisah untuk organik dan anorganik','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=12',1,'2026-07-22 02:00:00'),(86,1,'Menunggu konfirmasi: TKT-260721-0721','Tempat sampah terpisah untuk organik dan anorganik','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=12',1,'2026-08-01 07:00:00'),(87,21,'Laporan baru: TKT-260804-0804','Kritik - Jam istirahat terlalu singkat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=13',1,'2026-08-04 02:30:00'),(88,1,'Laporan baru: TKT-260804-0804','Kritik - Jam istirahat terlalu singkat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=13',1,'2026-08-04 02:30:00'),(89,28,'Laporan ditolak: TKT-260804-0804','Lihat alasan penolakan di detail laporan.','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=13',1,'2026-08-05 01:00:00'),(90,21,'Laporan baru: TKT-260819-0819','Pengaduan - Buku paket di perpustakaan kurang lengkap','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=14',1,'2026-08-19 04:10:00'),(91,1,'Laporan baru: TKT-260819-0819','Pengaduan - Buku paket di perpustakaan kurang lengkap','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=14',1,'2026-08-19 04:10:00'),(92,22,'Laporan divalidasi: TKT-260819-0819','Buku paket di perpustakaan kurang lengkap','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=14',1,'2026-08-19 06:00:00'),(93,29,'Update laporan: TKT-260819-0819','Status: Diproses - Buku paket di perpustakaan kurang lengkap','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=14',1,'2026-08-20 02:30:00'),(94,21,'Laporan baru: TKT-260903-0903','Saran - Usul ekstrakurikuler coding dan robotik','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=15',1,'2026-09-03 01:20:00'),(95,1,'Laporan baru: TKT-260903-0903','Saran - Usul ekstrakurikuler coding dan robotik','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=15',1,'2026-09-03 01:20:00'),(96,21,'Laporan baru: TKT-260915-0915','Saran - Menu kantin perlu pilihan sehat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=16',1,'2026-09-15 05:40:00'),(97,1,'Laporan baru: TKT-260915-0915','Saran - Menu kantin perlu pilihan sehat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=16',1,'2026-09-15 05:40:00'),(98,22,'Laporan divalidasi: TKT-260915-0915','Menu kantin perlu pilihan sehat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=16',1,'2026-09-15 06:20:00'),(99,31,'Update laporan: TKT-260915-0915','Status: Diproses - Menu kantin perlu pilihan sehat','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=16',1,'2026-09-16 01:45:00'),(100,1,'Menunggu konfirmasi: TKT-260915-0915','Menu kantin perlu pilihan sehat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=16',1,'2026-09-20 03:00:00'),(101,21,'Laporan baru: TKT-260928-0928','Pengaduan - Gerbang belakang sering terbuka saat jam pelajaran','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=17',1,'2026-09-28 09:10:00'),(102,1,'Laporan baru: TKT-260928-0928','Pengaduan - Gerbang belakang sering terbuka saat jam pelajaran','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=17',1,'2026-09-28 09:10:00'),(103,22,'Laporan divalidasi: TKT-260928-0928','Gerbang belakang sering terbuka saat jam pelajaran','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=17',1,'2026-09-29 00:30:00'),(104,24,'Update laporan: TKT-260928-0928','Status: Diproses - Gerbang belakang sering terbuka saat jam pelajaran','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=17',1,'2026-09-29 03:00:00'),(105,1,'Menunggu konfirmasi: TKT-260928-0928','Gerbang belakang sering terbuka saat jam pelajaran','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=17',1,'2026-09-30 02:00:00'),(106,24,'Laporan selesai: TKT-260928-0928','Status: Selesai - Gerbang belakang sering terbuka saat jam pelajaran','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=17',1,'2026-10-01 01:00:00'),(107,21,'Laporan baru: TKT-261006-1006','Pengaduan - Kursi kelas XI TKJ 1 rusak','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=18',1,'2026-10-06 02:05:00'),(108,1,'Laporan baru: TKT-261006-1006','Pengaduan - Kursi kelas XI TKJ 1 rusak','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=18',1,'2026-10-06 02:05:00'),(109,22,'Laporan divalidasi: TKT-261006-1006','Kursi kelas XI TKJ 1 rusak','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=18',1,'2026-10-06 02:45:00'),(110,25,'Update laporan: TKT-261006-1006','Status: Diproses - Kursi kelas XI TKJ 1 rusak','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=18',1,'2026-10-07 01:15:00'),(111,1,'Menunggu konfirmasi: TKT-261006-1006','Kursi kelas XI TKJ 1 rusak','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=18',1,'2026-10-08 03:00:00'),(112,25,'Laporan selesai: TKT-261006-1006','Status: Selesai - Kursi kelas XI TKJ 1 rusak','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=18',1,'2026-10-09 01:20:00'),(113,21,'Laporan baru: TKT-261020-1020','Kritik - Keterlambatan siswa perlu ditertibkan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=19',1,'2026-10-20 00:25:00'),(114,1,'Laporan baru: TKT-261020-1020','Kritik - Keterlambatan siswa perlu ditertibkan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=19',1,'2026-10-20 00:25:00'),(115,22,'Laporan divalidasi: TKT-261020-1020','Keterlambatan siswa perlu ditertibkan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=19',1,'2026-10-20 01:00:00'),(116,26,'Update laporan: TKT-261020-1020','Status: Diproses - Keterlambatan siswa perlu ditertibkan','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=19',1,'2026-10-21 02:00:00'),(117,21,'Laporan baru: TKT-261029-1029','Pengaduan - Wifi perpustakaan lambat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=20',0,'2026-10-29 03:15:00'),(118,1,'Laporan baru: TKT-261029-1029','Pengaduan - Wifi perpustakaan lambat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=20',1,'2026-10-29 03:15:00'),(119,22,'Laporan divalidasi: TKT-261029-1029','Wifi perpustakaan lambat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=20',0,'2026-10-29 04:00:00'),(120,27,'Update laporan: TKT-261029-1029','Status: Diproses - Wifi perpustakaan lambat','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=20',0,'2026-10-30 01:30:00'),(121,1,'Menunggu konfirmasi: TKT-261029-1029','Wifi perpustakaan lambat','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=20',1,'2026-11-01 02:00:00'),(122,27,'Laporan selesai: TKT-261029-1029','Status: Selesai - Wifi perpustakaan lambat','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=20',0,'2026-11-02 01:10:00'),(123,21,'Laporan baru: TKT-261105-1105','Pengaduan - Toilet lantai 1 bau dan air tidak mengalir','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=21',0,'2026-11-05 02:40:00'),(124,1,'Laporan baru: TKT-261105-1105','Pengaduan - Toilet lantai 1 bau dan air tidak mengalir','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=21',1,'2026-11-05 02:40:00'),(125,21,'Laporan baru: TKT-261110-1110','Saran - Tambahkan buku fiksi di perpustakaan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=22',0,'2026-11-10 06:10:00'),(126,1,'Laporan baru: TKT-261110-1110','Saran - Tambahkan buku fiksi di perpustakaan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=22',1,'2026-11-10 06:10:00'),(127,22,'Laporan divalidasi: TKT-261110-1110','Tambahkan buku fiksi di perpustakaan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=22',0,'2026-11-10 07:00:00'),(128,33,'Update laporan: TKT-261110-1110','Status: Diproses - Tambahkan buku fiksi di perpustakaan','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=22',0,'2026-11-11 01:00:00'),(129,1,'Menunggu konfirmasi: TKT-261110-1110','Tambahkan buku fiksi di perpustakaan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=22',1,'2026-11-11 02:30:00'),(130,1,'Pendaftar baru menunggu approval: Fatu rizki gabnesia','NIS 202026 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',1,'2026-11-16 01:57:59'),(131,23,'Pendaftar baru menunggu approval: Fatu rizki gabnesia','NIS 202026 — cek di Kelola Pengguna.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/pengguna.php',0,'2026-11-16 01:57:59'),(132,37,'Akun kamu di-approve!','Sekarang kamu bisa login dan membuat laporan.','/BELAJARPHP-Fahkri/pengaduan-saran/login.php',1,'2026-11-16 01:58:27'),(148,20,'Laporan divalidasi: TKT-261109-4862','Laporan kamu lolos validasi dan sedang diproses petugas.','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=8',0,'2026-11-19 06:06:47'),(149,1,'Laporan siap diproses: TKT-261109-4862','tidak menjaga kebersihan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=8',1,'2026-11-19 06:06:47'),(150,22,'Laporan siap diproses: TKT-261109-4862','tidak menjaga kebersihan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=8',0,'2026-11-19 06:06:47'),(151,23,'Laporan siap diproses: TKT-261109-4862','tidak menjaga kebersihan','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=8',0,'2026-11-19 06:06:47'),(152,1,'Menunggu konfirmasi: TKT-261109-4862','Petugas proses mengajukan laporan ini selesai.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=8',1,'2026-11-19 06:06:54'),(153,23,'Menunggu konfirmasi: TKT-261109-4862','Petugas proses mengajukan laporan ini selesai.','/BELAJARPHP-Fahkri/pengaduan-saran/admin/detail.php?id=8',0,'2026-11-19 06:06:54'),(154,20,'Laporan menunggu konfirmasi admin: TKT-261109-4862','Proses selesai — admin sedang mengonfirmasi hasilnya.','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=8',0,'2026-11-19 06:06:54'),(155,20,'Laporan selesai: TKT-261109-4862','Laporan kamu sudah dikonfirmasi selesai. Terima kasih!','/BELAJARPHP-Fahkri/pengaduan-saran/detail_laporan.php?id=8',0,'2026-11-19 06:07:01');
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
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tanggapan`
--

LOCK TABLES `tanggapan` WRITE;
/*!40000 ALTER TABLE `tanggapan` DISABLE KEYS */;
INSERT INTO `tanggapan` VALUES (6,3,1,'Sudah selesai masalahnya','2026-11-02 06:25:46'),(7,9,22,'Sudah kami teruskan ke teknisi. Pengecekan unit dijadwalkan minggu ini.','2026-06-19 01:35:00'),(8,10,22,'Lampu koridor sudah diganti. Silakan dicek kembali.','2026-06-26 02:15:00'),(9,11,22,'Tempat sampah tambahan sudah dipasang dan jadwal pengangkutan diperbarui.','2026-07-09 00:45:00'),(10,12,23,'Terima kasih usulannya. Uji coba sudah berjalan dan akan dievaluasi bulan depan.','2026-08-01 07:10:00'),(11,13,21,'Terima kasih atas kritiknya. Penjelasan sudah kami sampaikan di alasan penolakan.','2026-08-05 01:05:00'),(12,14,22,'Kami sedang mengecek stok dan mengajukan pengadaan buku paket.','2026-08-20 02:35:00'),(13,16,23,'Terima kasih sarannya. Menu sehat uji coba sudah disediakan di kantin.','2026-09-20 03:05:00'),(14,17,22,'Gerbang belakang sekarang dijaga dan dikunci selama jam pelajaran.','2026-09-30 02:05:00'),(15,18,22,'Empat kursi rusak sudah diganti. Terima kasih laporannya.','2026-10-07 01:20:00'),(16,19,22,'Kami sudah koordinasikan dengan BK untuk pembinaan bertahap.','2026-10-21 02:05:00'),(17,20,22,'Access point sudah di-reset dan koneksi dicek. Silakan dicoba lagi.','2026-10-30 01:35:00'),(18,22,23,'Terima kasih sarannya. Daftar buku fiksi sedang kami proses.','2026-11-11 02:35:00');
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
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','Administrator Sekolah','admin@smkn7batam.sch.id','$2y$10$xk8yaLlKCmOkh0KaZE1ZqudYucKamVNEa310VUYKYuUeJ6Cz.5U9G','superadmin','approved','aktif',NULL,NULL,'2026-09-24 09:58:37'),(4,'202619','Fatu Rizki','fatu@gmail.com','$2y$10$bhRcdq97tMLXFk8xf6Vpv.pNT2tOPGEZYIN8vYSQX9WaSfW88SeTG','siswa','approved','aktif',NULL,NULL,'2026-10-19 04:29:35'),(6,'202421','Fadil','fadil@gmail.com','$2y$10$CDc57QENDY3V6EvEK15x1.1.kO.GH.OcAdBQl1VsWFr5w4ttfbSRa','siswa','approved','aktif',NULL,NULL,'2026-10-29 04:48:18'),(7,'202625','Fahri','fahri@gmail.com','$2y$10$Ygh7LmlJcvJfC.VfujZRqeO5IfadSSFxb.0qWsdb.6NS.E1z99I0O','siswa','approved','aktif',NULL,NULL,'2026-11-02 06:07:07'),(20,'325051','Aulya','aulyariskia.2009@gmail.com','$2y$10$FjRyzbJEoL9X0ajPCBhOfeAxjNk.C3sm4xYhU7HCH7eprNL/H0x9q','siswa','approved','aktif',NULL,NULL,'2026-11-09 03:35:06'),(21,'198904122014032005','Rina Kartika, S.Pd.','rina.kartika@smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','petugas_validasi','approved','aktif',NULL,NULL,'2026-06-01 00:30:00'),(22,'199107152016041003','Andri Saputra, S.Kom.','andri.saputra@smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','petugas_proses','approved','aktif',NULL,NULL,'2026-06-01 00:35:00'),(23,'198203102008012004','Dewi Anggraini, M.Pd.','dewi.anggraini@smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','admin','approved','aktif',NULL,NULL,'2026-06-01 00:40:00'),(24,'202601','Aditya Pratama','aditya.pratama@student.smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','siswa','approved','aktif',NULL,NULL,'2026-06-02 01:10:00'),(25,'202602','Bunga Maharani','bunga.maharani@student.smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','siswa','approved','aktif',NULL,NULL,'2026-06-02 01:12:00'),(26,'202603','Dimas Arya Nugraha','dimas.arya@student.smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','siswa','approved','aktif',NULL,NULL,'2026-06-02 01:15:00'),(27,'202604','Farah Nabila','farah.nabila@student.smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','siswa','approved','aktif',NULL,NULL,'2026-06-02 01:18:00'),(28,'202605','Gilang Ramadhan','gilang.ramadhan@student.smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','siswa','approved','aktif',NULL,NULL,'2026-06-02 01:20:00'),(29,'202606','Intan Permata Sari','intan.permata@student.smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','siswa','approved','aktif',NULL,NULL,'2026-06-02 01:22:00'),(30,'202607','Rizky Maulana','rizky.maulana@student.smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','siswa','approved','aktif',NULL,NULL,'2026-06-02 01:25:00'),(31,'202608','Zahra Aulia Putri','zahra.aulia@student.smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','siswa','approved','aktif',NULL,NULL,'2026-06-02 01:28:00'),(32,'202609','Yoga Prasetyo','yoga.prasetyo@student.smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','siswa','approved','aktif',NULL,NULL,'2026-06-02 01:30:00'),(33,'202610','Salsabila Rahma','salsabila.rahma@student.smkn7batam.sch.id','$2y$10$3ch/YhqcX7lddm.Uo8sKC.myXRhRUVuUIAICjzm8IT9txx9p51fOu','siswa','approved','aktif',NULL,NULL,'2026-06-02 01:32:00'),(37,'202026','Fatu rizki gabnesia','fatu123@gmail.com','$2y$10$hjAZqYMGDdDZvhXSPtxcgOe4xvFWPFsG12AS1TB0whKnDt5L0oAia','siswa','approved','aktif',NULL,NULL,'2026-11-16 01:57:59');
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

-- Dump completed on 2026-11-20 10:48:00
