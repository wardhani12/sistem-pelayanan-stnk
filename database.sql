-- ==========================================================
-- SI PELITA 💡 - SISTEM PELAYANAN SATRESKRIM POLRESTA BATANG
-- DATABASE SCHEMA & INITIAL DATA (STNK, BPKB, SERTIFIKAT TANAH)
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
-- 2. Tabel Akun Masyarakat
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
-- 3. Tabel Pengajuan Multi-Layanan & BAP (STNK, BPKB, Sertifikat Tanah)
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `pengajuan`;
CREATE TABLE `pengajuan` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `nomor_verifikasi` VARCHAR(30) NOT NULL UNIQUE,
    `jenis_layanan` ENUM('STNK', 'BPKB', 'SERTIFIKAT_TANAH') NOT NULL DEFAULT 'STNK',
    `tipe_pemohon` ENUM('PERORANGAN', 'BADAN_USAHA', 'INSTANSI') NOT NULL DEFAULT 'PERORANGAN',
    `is_diwakilkan` TINYINT(1) NOT NULL DEFAULT 0,
    `is_ahli_waris` TINYINT(1) NOT NULL DEFAULT 0,
    `nama` VARCHAR(100) NOT NULL,
    `nik` VARCHAR(20) NOT NULL,
    `no_hp` VARCHAR(20) NOT NULL,
    `nopol` VARCHAR(20) NULL,
    `merek` VARCHAR(100) NULL,
    `polsek_pengantar` VARCHAR(100) NOT NULL,

    -- Dokumen Berkas Kehilangan STNK & Umum
    `file_polsek` VARCHAR(255) NULL,
    `file_radio` VARCHAR(255) NULL,
    `file_bpkb` VARCHAR(255) NULL,
    `file_ktp` VARCHAR(255) NULL,
    `file_identitas_badan` VARCHAR(255) NULL,
    `check_polsek` TINYINT(1) NOT NULL DEFAULT 0,
    `check_radio` TINYINT(1) NOT NULL DEFAULT 0,
    `check_bpkb` TINYINT(1) NOT NULL DEFAULT 0,
    `check_ktp` TINYINT(1) NOT NULL DEFAULT 0,

    -- Dokumen Berkas Kehilangan BPKB (Perpol No. 7 Tahun 2021 - Pengajuan Awal)
    `file_laporan_polisi` VARCHAR(255) NULL,
    `file_pnbp` VARCHAR(255) NULL,
    `file_pernyataan_materai` VARCHAR(255) NULL,
    `file_koran` VARCHAR(255) NULL,
    `file_bank` VARCHAR(255) NULL,
    `file_leasing` VARCHAR(255) NULL,
    `file_cek_fisik` VARCHAR(255) NULL,
    `file_stnk` VARCHAR(255) NULL,

    -- Dokumen Berkas Kehilangan Sertifikat Tanah
    `file_skpt` VARCHAR(255) NULL,
    `file_keterangan_desa` VARCHAR(255) NULL,
    `file_ktp_kk` VARCHAR(255) NULL,
    `file_pernyataan_tidak_sengketa` VARCHAR(255) NULL,
    `file_kuasa` VARCHAR(255) NULL,
    `file_ahli_waris` VARCHAR(255) NULL,
    `file_kematian` VARCHAR(255) NULL,
    `file_fc_sertifikat` VARCHAR(255) NULL,
    `file_pajak` VARCHAR(255) NULL,

    -- Rincian Tanah / Hak Milik
    `nomor_sertifikat` VARCHAR(100) NULL,
    `luas_tanah` VARCHAR(50) NULL,
    `lokasi_tanah` TEXT NULL,
    `atas_nama_hak` VARCHAR(100) NULL,
    `status_tanah` VARCHAR(50) NULL DEFAULT 'Hak Milik (SHM)',

    -- Checklist Dokumen Fleksibel (JSON)
    `checklist_dokumen` TEXT NULL,

    -- Status & Alur Pelayanan
    `status_verifikasi` VARCHAR(50) NOT NULL DEFAULT 'Menunggu Verifikasi',
    `catatan_perbaikan` TEXT NULL,
    `jadwal_pengambilan` VARCHAR(120) NULL,
    `nomor_tiket` VARCHAR(50) NULL,
    `nomor_surat_resmi` VARCHAR(100) NULL,

    -- Rincian Ranmor (STNK / BPKB) & Surat Keterangan DPB STNK
    `jenis_kendaraan` VARCHAR(100) NULL,
    `model_kendaraan` VARCHAR(100) NULL,
    `no_rangka` VARCHAR(100) NULL,
    `no_mesin` VARCHAR(100) NULL,
    `warna` VARCHAR(50) NULL,
    `tahun_kendaraan` VARCHAR(10) NULL,
    `atas_nama_stnk` VARCHAR(100) NULL,
    `sk_sektor_polsek` VARCHAR(120) NULL,
    `sk_tanggal_laporan` DATE NULL,
    `sk_jam_laporan` VARCHAR(20) NULL,
    `sk_tanggal_surat` DATE NULL,
    `sk_kaurmintu_nama` VARCHAR(120) NULL,
    `sk_kaurmintu_pangkat_nrp` VARCHAR(120) NULL,
    `sk_rujukan_json` TEXT NULL,

    -- Data Pemohon & Domisili
    `alamat_pemohon` TEXT NULL,
    `pekerjaan` VARCHAR(100) NULL,
    `tempat_lahir` VARCHAR(100) NULL,
    `tanggal_lahir` DATE NULL,
    `tkp_kehilangan` VARCHAR(255) NULL,

    -- Data BAP (Berita Acara Pemeriksaan) Resmi POLRI
    `nomor_bap` VARCHAR(100) NULL,
    `jadwal_bap` VARCHAR(120) NULL,
    `ruang_bap` VARCHAR(100) NULL DEFAULT 'Ruang Pemeriksaan Satreskrim Polresta Batang',
    `bap_saksi_nama` VARCHAR(100) NULL,
    `bap_saksi_nik` VARCHAR(50) NULL,
    `bap_saksi_jenis_kelamin` VARCHAR(30) NULL,
    `bap_saksi_agama` VARCHAR(50) NULL,
    `bap_saksi_kewarganegaraan` VARCHAR(50) NULL,
    `bap_saksi_pendidikan` VARCHAR(100) NULL,
    `bap_saksi_pekerjaan` VARCHAR(100) NULL,
    `bap_saksi_alamat` TEXT NULL,
    `bap_waktu_kehilangan` VARCHAR(100) NULL,
    `bap_tempat_kehilangan` VARCHAR(255) NULL,
    `bap_kronologi` TEXT NULL,
    `bap_keterangan_tambahan` TEXT NULL,
    `bap_status_jaminan` TEXT NULL,
    `bap_status_sengketa` TEXT NULL,
    `bap_saksi1` VARCHAR(100) NULL,
    `bap_saksi2` VARCHAR(100) NULL,
    `bap_tanggal` DATE NULL,
    `bap_jam` VARCHAR(20) NULL,
    `bap_tanggal_lapor_polsek` DATE NULL,
    `bap_jawaban_json` TEXT NULL,
    `bap_recorded_at` DATETIME NULL,

    -- Pejabat Penyidik & Kasat Reskrim
    `nama_penyidik` VARCHAR(100) NULL,
    `pangkat_penyidik` VARCHAR(100) NULL,
    `nrp_penyidik` VARCHAR(50) NULL,
    `bap_penyidik_jabatan` VARCHAR(150) NULL,
    `bap_kasat_nama` VARCHAR(150) NULL,
    `bap_kasat_pangkat_nrp` VARCHAR(100) NULL,

    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_nomor_verifikasi` (`nomor_verifikasi`),
    INDEX `idx_jenis_layanan` (`jenis_layanan`),
    INDEX `idx_no_hp` (`no_hp`),
    INDEX `idx_status` (`status_verifikasi`),
    INDEX `idx_jadwal_bap` (`jadwal_bap`)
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
-- Username: admin | Password default: polrestabatang2026
INSERT INTO `admin` (`username`, `password`, `nama_lengkap`) VALUES
('admin', '$2y$12$X604UlCSCVT13iTrpE/ZMekCujQDSgXwTUV0Yd8nSU4kD4Wgt0k8i', 'Administrator Satreskrim Polresta Batang');

-- 2. Akun Demo Masyarakat Terdaftar
-- Password default: masyarakat123
INSERT INTO `users` (`nama`, `no_hp`, `password`) VALUES
('Rian Hidayat', '081234567890', '$2y$12$6NV96xeA5q4MIsqrnAZjyOWv6y/RKdXEKZuipTBxDmlvnQ3H29T2K'),
('Ahmad Fauzi', '085784272543', '$2y$12$6NV96xeA5q4MIsqrnAZjyOWv6y/RKdXEKZuipTBxDmlvnQ3H29T2K');

-- 3. Data Pengajuan Awal (Existing STNK)
INSERT INTO `pengajuan` (`user_id`, `nomor_verifikasi`, `jenis_layanan`, `nama`, `nik`, `no_hp`, `nopol`, `merek`, `polsek_pengantar`, `check_polsek`, `check_radio`, `check_bpkb`, `check_ktp`, `status_verifikasi`, `catatan_perbaikan`, `jadwal_pengambilan`, `nomor_tiket`, `created_at`) VALUES
(1, 'STNK-2026-001', 'STNK', 'Rian Hidayat', '3325011234560001', '081234567890', 'G 4567 XY', 'Honda Beat Hitam', 'Polsek Batang Kota', 1, 1, 1, 1, 'Diverifikasi/Selesai', NULL, 'Rabu, 11 November 2026 | Pukul 09.00 - 13.00 WIB', 'TKT-BATANG-001', '2026-11-10 08:30:00'),
(NULL, 'STNK-2026-002', 'STNK', 'Dewi Lestari', '3325029876540002', '085612345678', 'G 8910 AB', 'Yamaha NMAX Putih', 'Polsek Subah', 1, 1, 0, 1, 'Menunggu Verifikasi', NULL, NULL, 'TKT-BATANG-002', '2026-11-11 10:15:00'),
(2, 'STNK-2026-003', 'STNK', 'Ahmad Fauzi', '3325035544330003', '085784272543', 'G 2233 CD', 'Honda Vario Merah', 'Polsek Kandeman', 1, 1, 1, 1, 'Diverifikasi/Selesai', NULL, 'Jumat, 13 November 2026 | Pukul 09.00 - 13.00 WIB', 'TKT-BATANG-003', '2026-11-12 14:00:00'),
(NULL, 'STNK-2026-004', 'STNK', 'Bambang Prasetyo', '3325041122330004', '081399887766', 'G 3344 EF', 'Suzuki Satria F150', 'Polsek Limpung', 1, 0, 0, 1, 'Perlu Perbaikan', 'Fotocopy BPKB belum dilampirkan dan bukti siaran radio belum terbaca jelas. Mohon unggah ulang dokumen yang sesuai.', NULL, 'TKT-BATANG-004', '2026-11-13 09:20:00');

-- 4. Data Feedback Awal
INSERT INTO `feedback` (`nama`, `rating`, `komentar`, `created_at`) VALUES
('Rian Hidayat (Kec. Batang)', 5, 'Pelayanan sangat cepat dan transparan. Petugas admin Satreskrim ramah dan penjadwalan pengambilan sangat membantu.', '2026-11-13 09:15:00'),
('Siti Aminah (Kec. Subah)', 5, 'Fitur lacak verifikasi sangat membantu sekali, jadi saya bisa tahu kapan surat selesai sebelum datang ke Polresta Batang.', '2026-11-12 14:20:00'),
('Ahmad Fauzi (Kec. Kandeman)', 5, 'Sangat praktis tidak perlu antre lama di kantor. Cukup bawa tiket QR Code saat jadwal yang sudah ditentukan.', '2026-11-11 11:05:00');
