-- ============================================================
-- Migrasi SAPA (Sistem Aspirasi & Pengaduan Sekolah)
-- Jalankan sekali di database db_pengaduan_smkn7.
-- ============================================================

-- 1) Role bertingkat
ALTER TABLE `users`
  MODIFY `role` ENUM('siswa','petugas_validasi','petugas_proses','admin','superadmin') NOT NULL DEFAULT 'siswa';

-- Admin lama dijadikan superadmin (pemilik panel staf)
UPDATE `users` SET `role` = 'superadmin' WHERE `role` = 'admin';

-- 2) Laporan: jenis, anonim, alasan tolak, status baru
ALTER TABLE `laporan`
  ADD COLUMN `jenis` ENUM('Pengaduan','Kritik','Saran') NOT NULL DEFAULT 'Pengaduan' AFTER `kategori_id`,
  ADD COLUMN `anonim` TINYINT(1) NOT NULL DEFAULT 0 AFTER `foto`,
  ADD COLUMN `alasan_tolak` TEXT DEFAULT NULL AFTER `status`;

UPDATE `laporan` SET `status` = 'Menunggu Validasi' WHERE `status` = 'Menunggu';

ALTER TABLE `laporan`
  MODIFY `status` ENUM('Menunggu Validasi','Diproses','Menunggu Konfirmasi','Selesai','Ditolak') NOT NULL DEFAULT 'Menunggu Validasi';

-- Laporan lama yang dulu privat dianggap anonim (nama tidak ditampilkan)
UPDATE `laporan` SET `anonim` = 1 WHERE `visibilitas` = 'privat';

ALTER TABLE `laporan` DROP COLUMN `visibilitas`;

-- 3) Alur proses internal (hanya admin & petugas proses yang boleh lihat)
CREATE TABLE IF NOT EXISTS `alur_proses` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `laporan_id` INT(11) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `tipe` ENUM('validasi','penolakan','proses','ajukan_selesai','dikembalikan','selesai','catatan') NOT NULL DEFAULT 'catatan',
  `isi` TEXT DEFAULT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `laporan_id` (`laporan_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `alur_proses_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `alur_proses_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
