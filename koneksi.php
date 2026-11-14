<?php
/**
 * Koneksi Database & Helper Utility
 * Sistem Pelayanan Surat Kehilangan STNK - Satreskrim Polresta Batang
 */

// Mulai sesi jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi Database MySQL (Fleksibel untuk Lokal XAMPP & Hosting)
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
} else {
    $db_host = getenv('DB_HOST') ?: 'localhost';
    $db_user = getenv('DB_USER') ?: 'root';
    $db_pass = (getenv('DB_PASS') !== false && getenv('DB_PASS') !== null) ? getenv('DB_PASS') : '';
    $db_name = getenv('DB_NAME') ?: 'pelayanan_stnk_batang';
    $db_port = getenv('DB_PORT') ?: 3306;
}

try {
    $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => true, // Diaktifkan agar mendukung multiple named placeholder di MySQL
    ];
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);

    // Auto-check & update skema tabel pengajuan jika kolom upload belum ada
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `pengajuan`")->fetchAll(PDO::FETCH_COLUMN);
        $newCols = [
            'file_polsek'  => "ALTER TABLE `pengajuan` ADD COLUMN `file_polsek` VARCHAR(255) NULL AFTER `polsek_pengantar`",
            'file_radio'   => "ALTER TABLE `pengajuan` ADD COLUMN `file_radio` VARCHAR(255) NULL AFTER `file_polsek`",
            'file_bpkb'    => "ALTER TABLE `pengajuan` ADD COLUMN `file_bpkb` VARCHAR(255) NULL AFTER `file_radio`",
            'file_ktp'     => "ALTER TABLE `pengajuan` ADD COLUMN `file_ktp` VARCHAR(255) NULL AFTER `file_bpkb`",
            'check_polsek' => "ALTER TABLE `pengajuan` ADD COLUMN `check_polsek` TINYINT(1) NOT NULL DEFAULT 0 AFTER `file_ktp`",
            'check_radio'  => "ALTER TABLE `pengajuan` ADD COLUMN `check_radio` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_polsek`",
            'check_bpkb'   => "ALTER TABLE `pengajuan` ADD COLUMN `check_bpkb` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_radio`",
            'check_ktp'    => "ALTER TABLE `pengajuan` ADD COLUMN `check_ktp` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_bpkb`",
            'nomor_surat_resmi' => "ALTER TABLE `pengajuan` ADD COLUMN `nomor_surat_resmi` VARCHAR(100) NULL AFTER `nomor_tiket`",
            'no_rangka'         => "ALTER TABLE `pengajuan` ADD COLUMN `no_rangka` VARCHAR(100) NULL AFTER `nomor_surat_resmi`",
            'no_mesin'          => "ALTER TABLE `pengajuan` ADD COLUMN `no_mesin` VARCHAR(100) NULL AFTER `no_rangka`",
            'warna'             => "ALTER TABLE `pengajuan` ADD COLUMN `warna` VARCHAR(50) NULL AFTER `no_mesin`",
            'tahun_kendaraan'   => "ALTER TABLE `pengajuan` ADD COLUMN `tahun_kendaraan` VARCHAR(10) NULL AFTER `warna`",
            'atas_nama_stnk'    => "ALTER TABLE `pengajuan` ADD COLUMN `atas_nama_stnk` VARCHAR(100) NULL AFTER `tahun_kendaraan`",
            'alamat_pemohon'    => "ALTER TABLE `pengajuan` ADD COLUMN `alamat_pemohon` TEXT NULL AFTER `atas_nama_stnk`",
            'pekerjaan'         => "ALTER TABLE `pengajuan` ADD COLUMN `pekerjaan` VARCHAR(100) NULL AFTER `alamat_pemohon`",
            'tempat_lahir'      => "ALTER TABLE `pengajuan` ADD COLUMN `tempat_lahir` VARCHAR(100) NULL AFTER `pekerjaan`",
            'tanggal_lahir'     => "ALTER TABLE `pengajuan` ADD COLUMN `tanggal_lahir` DATE NULL AFTER `tempat_lahir`",
            'tkp_kehilangan'    => "ALTER TABLE `pengajuan` ADD COLUMN `tkp_kehilangan` VARCHAR(255) NULL AFTER `tanggal_lahir`",
            'nama_penyidik'     => "ALTER TABLE `pengajuan` ADD COLUMN `nama_penyidik` VARCHAR(100) NULL DEFAULT 'SUPRIYANTO, S.H.' AFTER `tkp_kehilangan`",
            'pangkat_penyidik'  => "ALTER TABLE `pengajuan` ADD COLUMN `pangkat_penyidik` VARCHAR(100) NULL DEFAULT 'AIPTU' AFTER `nama_penyidik`",
            'nrp_penyidik'      => "ALTER TABLE `pengajuan` ADD COLUMN `nrp_penyidik` VARCHAR(50) NULL DEFAULT 'NRP 78100523' AFTER `pangkat_penyidik`"
        ];
        foreach ($newCols as $colName => $sqlAlter) {
            if (!in_array($colName, $cols)) {
                $pdo->exec($sqlAlter);
            }
        }
    } catch (Exception $ex) {
        // Abaikan jika tabel belum dibuat atau migration sudah selesai
    }
} catch (PDOException $e) {
    // Tampilkan pesan informatif jika koneksi gagal
    die("<div style='font-family: Arial, sans-serif; max-width: 600px; margin: 40px auto; padding: 20px; border: 1px solid #f87171; background: #fef2f2; border-radius: 10px; color: #991b1b;'>
        <h3 style='margin-top:0;'>⚠️ Gagal Terhubung ke Database MySQL</h3>
        <p>Pastikan modul <strong>MySQL di XAMPP</strong> sudah dijalankan dan database <strong>`{$db_name}`</strong> telah di-import dari file <code>database.sql</code>.</p>
        <p><small>Detail Error: " . htmlspecialchars($e->getMessage()) . "</small></p>
    </div>");
}

/**
 * Helper: Sanitasi Input
 */
function clean_input($data) {
    if (is_array($data)) {
        return array_map('clean_input', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Helper: Generate Nomor Verifikasi Unik Otomatis
 * Format: STNK-{TAHUN}-{NOMOR_URUT_3_DIGIT} (Contoh: STNK-2026-001)
 */
function generateNomorVerifikasi($pdo) {
    $tahun = date('Y');
    $prefix = "STNK-{$tahun}-";

    $stmt = $pdo->prepare("SELECT nomor_verifikasi FROM pengajuan WHERE nomor_verifikasi LIKE :prefix ORDER BY id DESC LIMIT 1");
    $stmt->execute(['prefix' => $prefix . '%']);
    $lastRecord = $stmt->fetch();

    if ($lastRecord && !empty($lastRecord['nomor_verifikasi'])) {
        $lastNumberStr = str_replace($prefix, '', $lastRecord['nomor_verifikasi']);
        $nextNumber = (int)$lastNumberStr + 1;
    } else {
        $nextNumber = 1;
    }

    $nomorUrut = str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    return "{$prefix}{$nomorUrut}";
}

/**
 * Helper: Generate Nomor Tiket Pengambilan
 * Format: TKT-BATANG-{NOMOR_URUT_3_DIGIT}
 */
function generateNomorTiket($pdo) {
    $stmt = $pdo->query("SELECT id FROM pengajuan ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetch();
    $next = ($last ? (int)$last['id'] + 1 : 1);
    return 'TKT-BATANG-' . str_pad($next, 3, '0', STR_PAD_LEFT);
}

/**
 * Helper: Format Tanggal Indonesia
 */
function formatTanggalIndo($tanggal) {
    if (!$tanggal) return '-';
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $timestamp = strtotime($tanggal);
    if (!$timestamp) return $tanggal;
    $namaHari = $hari[date('w', $timestamp)];
    $tgl = date('j', $timestamp);
    $namaBulan = $bulan[(int)date('n', $timestamp)];
    $thn = date('Y', $timestamp);
    $jam = date('H:i', $timestamp);
    return "{$namaHari}, {$tgl} {$namaBulan} {$thn} | Pukul {$jam} WIB";
}

/**
 * Helper: Proteksi Halaman Admin
 */
function requireAdminLogin() {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header("Location: login.php?msg=harus_login_admin");
        exit;
    }
}

