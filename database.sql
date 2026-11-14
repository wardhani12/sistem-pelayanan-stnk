-- ==========================================================
-- SISTEM PELAYANAN SURAT KEHILANGAN STNK POLRESTA BATANG
-- DATABASE SCHEMA & INITIAL DATA
-- Engine: MySQL / MariaDB (PHP Native Full-Stack)
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `pelayanan_stnk_batang` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `pelayanan_stnk_batang`;

-- ----------------------------------------------------------
-- 1. Tabel Administrator (Petugas Satreskrim)
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `admin`;
CREATE TABLE `admin` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 2. Tabel Akun Masyarakat (Opsional untuk Login/Registrasi)
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL,
    `no_hp` VARCHAR(20) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 3. Tabel Pengajuan Berkas Surat Kehilangan STNK
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `pengajuan`;
CREATE TABLE `pengajuan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nomor_verifikasi` VARCHAR(30) NOT NULL UNIQUE,
    `nama` VARCHAR(100) NOT NULL,
    `nik` VARCHAR(20) NOT NULL,
    `no_hp` VARCHAR(20) NOT NULL,
    `nopol` VARCHAR(20) NOT NULL,
    `merek` VARCHAR(100) NOT NULL,
    `polsek_pengantar` VARCHAR(100) NOT NULL,
    `file_polsek` VARCHAR(255) NULL,
    `file_radio` VARCHAR(255) NULL,
    `file_bpkb` VARCHAR(255) NULL,
    `file_ktp` VARCHAR(255) NULL,
    `check_polsek` TINYINT(1) NOT NULL DEFAULT 0,
    `check_radio` TINYINT(1) NOT NULL DEFAULT 0,
    `check_bpkb` TINYINT(1) NOT NULL DEFAULT 0,
    `check_ktp` TINYINT(1) NOT NULL DEFAULT 0,
    `status_verifikasi` ENUM('Menunggu Verifikasi', 'Diverifikasi/Selesai', 'Perlu Perbaikan') NOT NULL DEFAULT 'Menunggu Verifikasi',
    `catatan_perbaikan` TEXT NULL,
    `jadwal_pengambilan` VARCHAR(120) NULL,
    `nomor_tiket` VARCHAR(50) NULL,
    `nomor_surat_resmi` VARCHAR(100) NULL,
    `no_rangka` VARCHAR(100) NULL,
    `no_mesin` VARCHAR(100) NULL,
    `warna` VARCHAR(50) NULL,
    `tahun_kendaraan` VARCHAR(10) NULL,
    `atas_nama_stnk` VARCHAR(100) NULL,
    `alamat_pemohon` TEXT NULL,
    `pekerjaan` VARCHAR(100) NULL,
    `tempat_lahir` VARCHAR(100) NULL,
    `tanggal_lahir` DATE NULL,
    `tkp_kehilangan` VARCHAR(255) NULL,
    `nama_penyidik` VARCHAR(100) NULL DEFAULT 'SUPRIYANTO, S.H.',
    `pangkat_penyidik` VARCHAR(100) NULL DEFAULT 'AIPTU',
    `nrp_penyidik` VARCHAR(50) NULL DEFAULT 'NRP 78100523',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_nomor_verifikasi` (`nomor_verifikasi`),
    INDEX `idx_no_hp` (`no_hp`),
    INDEX `idx_status` (`status_verifikasi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 4. Tabel Feedback & Survei IKM (Indeks Kepuasan Masyarakat)
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `feedback`;
CREATE TABLE `feedback` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
    `komentar` TEXT NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- DATA AWAL / SEEDER
-- ==========================================================

-- 1. Akun Default Admin Satreskrim
-- Username: admin
-- Password default: polrestabatang2026
-- Hash valid BCRYPT:
INSERT INTO `admin` (`username`, `password`, `nama_lengkap`) VALUES
('admin', '$2y$12$X604UlCSCVT13iTrpE/ZMekCujQDSgXwTUV0Yd8nSU4kD4Wgt0k8i', 'Administrator Satreskrim Polresta Batang');

-- 2. Akun Demo Masyarakat Terdaftar (Tabel Users)
-- Password default: masyarakat123
INSERT INTO `users` (`nama`, `no_hp`, `password`) VALUES
('Rian Hidayat', '081234567890', '$2y$12$6NV96xeA5q4MIsqrnAZjyOWv6y/RKdXEKZuipTBxDmlvnQ3H29T2K'),
('Ahmad Fauzi', '085784272543', '$2y$12$6NV96xeA5q4MIsqrnAZjyOWv6y/RKdXEKZuipTBxDmlvnQ3H29T2K');

-- 3. Data Pengajuan Awal (Sesuai Simulasi UI Asli)
INSERT INTO `pengajuan` (`nomor_verifikasi`, `nama`, `nik`, `no_hp`, `nopol`, `merek`, `polsek_pengantar`, `check_polsek`, `check_radio`, `check_bpkb`, `check_ktp`, `status_verifikasi`, `catatan_perbaikan`, `jadwal_pengambilan`, `nomor_tiket`, `created_at`) VALUES
('STNK-2026-001', 'Rian Hidayat', '3325011234560001', '081234567890', 'G 4567 XY', 'Honda Beat Hitam', 'Polsek Batang Kota', 1, 1, 1, 1, 'Diverifikasi/Selesai', NULL, 'Rabu, 11 November 2026 | Pukul 09.00 - 13.00 WIB', 'TKT-BATANG-001', '2026-11-10 08:30:00'),
('STNK-2026-002', 'Dewi Lestari', '3325029876540002', '085612345678', 'G 8910 AB', 'Yamaha NMAX Putih', 'Polsek Subah', 1, 1, 0, 1, 'Menunggu Verifikasi', NULL, NULL, 'TKT-BATANG-002', '2026-11-11 10:15:00'),
('STNK-2026-003', 'Ahmad Fauzi', '3325035544330003', '085784272543', 'G 2233 CD', 'Honda Vario Merah', 'Polsek Kandeman', 1, 1, 1, 1, 'Diverifikasi/Selesai', NULL, 'Jumat, 13 November 2026 | Pukul 09.00 - 13.00 WIB', 'TKT-BATANG-003', '2026-11-12 14:00:00'),
('STNK-2026-004', 'Bambang Prasetyo', '3325041122330004', '081399887766', 'G 3344 EF', 'Suzuki Satria F150', 'Polsek Limpung', 1, 0, 0, 1, 'Perlu Perbaikan', 'Fotocopy BPKB belum dilampirkan dan bukti siaran radio belum terbaca jelas. Mohon unggah ulang dokumen yang sesuai.', NULL, 'TKT-BATANG-004', '2026-11-13 09:20:00');

-- 3. Data Feedback Awal
INSERT INTO `feedback` (`nama`, `rating`, `komentar`, `created_at`) VALUES
('Rian Hidayat (Kec. Batang)', 5, 'Pelayanan sangat cepat dan transparan. Petugas admin Satreskrim ramah dan penjadwalan pengambilan sangat membantu.', '2026-11-13 09:15:00'),
('Siti Aminah (Kec. Subah)', 5, 'Fitur lacak verifikasi sangat membantu sekali, jadi saya bisa tahu kapan surat selesai sebelum datang ke Polresta Batang.', '2026-11-12 14:20:00'),
('Ahmad Fauzi (Kec. Kandeman)', 5, 'Sangat praktis tidak perlu antre lama di kantor. Cukup bawa tiket QR Code saat jadwal yang sudah ditentukan.', '2026-11-11 11:05:00');

