<?php
/**
 * Koneksi Database, Migrasi Skema Aman, & Single Source of Truth Persyaratan
 * SI PELITA 💡 - Satreskrim Polresta Batang
 * Mendukung: Kehilangan STNK, Kehilangan BPKB (Perpol 7/2021), & Kehilangan Sertifikat Tanah
 */

// Mulai sesi jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi Database MySQL (Fleksibel untuk Lokal XAMPP, Hosting, & Environment Uji)
if (!getenv('DB_NAME') && file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
} else {
    $db_host = getenv('DB_HOST') ?: 'localhost';
    $db_user = getenv('DB_USER') ?: 'root';
    $db_pass = (getenv('DB_PASS') !== false && getenv('DB_PASS') !== null) ? getenv('DB_PASS') : '';
    $db_name = getenv('DB_NAME') ?: 'pelayanan_stnk_batang';
    $db_port = getenv('DB_PORT') ?: 3306;
}

/**
 * Daftar kolom migrasi aman tabel `pengajuan` (tanpa menghapus data lama)
 */
function getPengajuanMigrationColumns() {
    return [
        'user_id'                        => "ALTER TABLE `pengajuan` ADD COLUMN `user_id` INT NULL AFTER `id`",
        'jenis_layanan'                  => "ALTER TABLE `pengajuan` ADD COLUMN `jenis_layanan` ENUM('STNK', 'BPKB', 'SERTIFIKAT_TANAH') NOT NULL DEFAULT 'STNK' AFTER `nomor_verifikasi`",
        'tipe_pemohon'                   => "ALTER TABLE `pengajuan` ADD COLUMN `tipe_pemohon` ENUM('PERORANGAN', 'BADAN_USAHA', 'INSTANSI') NOT NULL DEFAULT 'PERORANGAN' AFTER `jenis_layanan`",
        'is_diwakilkan'                  => "ALTER TABLE `pengajuan` ADD COLUMN `is_diwakilkan` TINYINT(1) NOT NULL DEFAULT 0 AFTER `tipe_pemohon`",
        'is_ahli_waris'                  => "ALTER TABLE `pengajuan` ADD COLUMN `is_ahli_waris` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_diwakilkan`",

        // Dokumen STNK (existing)
        'file_polsek'                    => "ALTER TABLE `pengajuan` ADD COLUMN `file_polsek` VARCHAR(255) NULL AFTER `polsek_pengantar`",
        'file_radio'                     => "ALTER TABLE `pengajuan` ADD COLUMN `file_radio` VARCHAR(255) NULL AFTER `file_polsek`",
        'file_bpkb'                      => "ALTER TABLE `pengajuan` ADD COLUMN `file_bpkb` VARCHAR(255) NULL AFTER `file_radio`",
        'file_ktp'                       => "ALTER TABLE `pengajuan` ADD COLUMN `file_ktp` VARCHAR(255) NULL AFTER `file_bpkb`",
        'file_identitas_badan'           => "ALTER TABLE `pengajuan` ADD COLUMN `file_identitas_badan` VARCHAR(255) NULL AFTER `file_ktp`",
        'check_polsek'                   => "ALTER TABLE `pengajuan` ADD COLUMN `check_polsek` TINYINT(1) NOT NULL DEFAULT 0 AFTER `file_identitas_badan`",
        'check_radio'                    => "ALTER TABLE `pengajuan` ADD COLUMN `check_radio` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_polsek`",
        'check_bpkb'                     => "ALTER TABLE `pengajuan` ADD COLUMN `check_bpkb` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_radio`",
        'check_ktp'                      => "ALTER TABLE `pengajuan` ADD COLUMN `check_ktp` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_bpkb`",

        // Dokumen BPKB (Perpol No. 7 Tahun 2021 - Pengajuan Awal)
        'file_laporan_polisi'            => "ALTER TABLE `pengajuan` ADD COLUMN `file_laporan_polisi` VARCHAR(255) NULL AFTER `check_ktp`",
        'file_pnbp'                      => "ALTER TABLE `pengajuan` ADD COLUMN `file_pnbp` VARCHAR(255) NULL AFTER `file_laporan_polisi`",
        'file_pernyataan_materai'        => "ALTER TABLE `pengajuan` ADD COLUMN `file_pernyataan_materai` VARCHAR(255) NULL AFTER `file_pnbp`",
        'file_koran'                     => "ALTER TABLE `pengajuan` ADD COLUMN `file_koran` VARCHAR(255) NULL AFTER `file_pernyataan_materai`",
        'file_bank'                      => "ALTER TABLE `pengajuan` ADD COLUMN `file_bank` VARCHAR(255) NULL AFTER `file_koran`",
        'file_leasing'                   => "ALTER TABLE `pengajuan` ADD COLUMN `file_leasing` VARCHAR(255) NULL AFTER `file_bank`",
        'file_cek_fisik'                 => "ALTER TABLE `pengajuan` ADD COLUMN `file_cek_fisik` VARCHAR(255) NULL AFTER `file_leasing`",
        'file_stnk'                      => "ALTER TABLE `pengajuan` ADD COLUMN `file_stnk` VARCHAR(255) NULL AFTER `file_cek_fisik`",

        // Dokumen Sertifikat Tanah
        'file_skpt'                      => "ALTER TABLE `pengajuan` ADD COLUMN `file_skpt` VARCHAR(255) NULL AFTER `file_stnk`",
        'file_keterangan_desa'           => "ALTER TABLE `pengajuan` ADD COLUMN `file_keterangan_desa` VARCHAR(255) NULL AFTER `file_skpt`",
        'file_ktp_kk'                    => "ALTER TABLE `pengajuan` ADD COLUMN `file_ktp_kk` VARCHAR(255) NULL AFTER `file_keterangan_desa`",
        'file_pernyataan_tidak_sengketa' => "ALTER TABLE `pengajuan` ADD COLUMN `file_pernyataan_tidak_sengketa` VARCHAR(255) NULL AFTER `file_ktp_kk`",
        'file_kuasa'                     => "ALTER TABLE `pengajuan` ADD COLUMN `file_kuasa` VARCHAR(255) NULL AFTER `file_pernyataan_tidak_sengketa`",
        'file_ahli_waris'                => "ALTER TABLE `pengajuan` ADD COLUMN `file_ahli_waris` VARCHAR(255) NULL AFTER `file_kuasa`",
        'file_kematian'                  => "ALTER TABLE `pengajuan` ADD COLUMN `file_kematian` VARCHAR(255) NULL AFTER `file_ahli_waris`",
        'file_fc_sertifikat'             => "ALTER TABLE `pengajuan` ADD COLUMN `file_fc_sertifikat` VARCHAR(255) NULL AFTER `file_kematian`",
        'file_pajak'                     => "ALTER TABLE `pengajuan` ADD COLUMN `file_pajak` VARCHAR(255) NULL AFTER `file_fc_sertifikat`",

        // Rincian Tanah / SHM
        'nomor_sertifikat'               => "ALTER TABLE `pengajuan` ADD COLUMN `nomor_sertifikat` VARCHAR(100) NULL AFTER `file_pajak`",
        'luas_tanah'                     => "ALTER TABLE `pengajuan` ADD COLUMN `luas_tanah` VARCHAR(50) NULL AFTER `nomor_sertifikat`",
        'lokasi_tanah'                   => "ALTER TABLE `pengajuan` ADD COLUMN `lokasi_tanah` TEXT NULL AFTER `luas_tanah`",
        'atas_nama_hak'                  => "ALTER TABLE `pengajuan` ADD COLUMN `atas_nama_hak` VARCHAR(100) NULL AFTER `lokasi_tanah`",
        'status_tanah'                   => "ALTER TABLE `pengajuan` ADD COLUMN `status_tanah` VARCHAR(50) NULL DEFAULT 'Hak Milik (SHM)' AFTER `atas_nama_hak`",
        'checklist_dokumen'              => "ALTER TABLE `pengajuan` ADD COLUMN `checklist_dokumen` TEXT NULL AFTER `status_tanah`",

        // Kolom Tambahan Surat & Ranmor
        'nomor_surat_resmi'              => "ALTER TABLE `pengajuan` ADD COLUMN `nomor_surat_resmi` VARCHAR(100) NULL AFTER `nomor_tiket`",
        'no_rangka'                      => "ALTER TABLE `pengajuan` ADD COLUMN `no_rangka` VARCHAR(100) NULL AFTER `nomor_surat_resmi`",
        'no_mesin'                       => "ALTER TABLE `pengajuan` ADD COLUMN `no_mesin` VARCHAR(100) NULL AFTER `no_rangka`",
        'warna'                          => "ALTER TABLE `pengajuan` ADD COLUMN `warna` VARCHAR(50) NULL AFTER `no_mesin`",
        'tahun_kendaraan'                => "ALTER TABLE `pengajuan` ADD COLUMN `tahun_kendaraan` VARCHAR(10) NULL AFTER `warna`",
        'atas_nama_stnk'                 => "ALTER TABLE `pengajuan` ADD COLUMN `atas_nama_stnk` VARCHAR(100) NULL AFTER `tahun_kendaraan`",
        'alamat_pemohon'                 => "ALTER TABLE `pengajuan` ADD COLUMN `alamat_pemohon` TEXT NULL AFTER `atas_nama_stnk`",
        'pekerjaan'                      => "ALTER TABLE `pengajuan` ADD COLUMN `pekerjaan` VARCHAR(100) NULL AFTER `alamat_pemohon`",
        'tempat_lahir'                   => "ALTER TABLE `pengajuan` ADD COLUMN `tempat_lahir` VARCHAR(100) NULL AFTER `pekerjaan`",
        'tanggal_lahir'                  => "ALTER TABLE `pengajuan` ADD COLUMN `tanggal_lahir` DATE NULL AFTER `tempat_lahir`",
        'tkp_kehilangan'                 => "ALTER TABLE `pengajuan` ADD COLUMN `tkp_kehilangan` VARCHAR(255) NULL AFTER `tanggal_lahir`",

        // Kolom Berita Acara Pemeriksaan (BAP) Resmi POLRI (tanpa data contoh)
        'nomor_bap'                      => "ALTER TABLE `pengajuan` ADD COLUMN `nomor_bap` VARCHAR(100) NULL AFTER `tkp_kehilangan`",
        'jadwal_bap'                     => "ALTER TABLE `pengajuan` ADD COLUMN `jadwal_bap` VARCHAR(120) NULL AFTER `nomor_bap`",
        'ruang_bap'                      => "ALTER TABLE `pengajuan` ADD COLUMN `ruang_bap` VARCHAR(100) NULL DEFAULT 'Ruang Pemeriksaan Satreskrim Polresta Batang' AFTER `jadwal_bap`",
        'bap_saksi_nama'                 => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_nama` VARCHAR(100) NULL AFTER `ruang_bap`",
        'bap_saksi_nik'                  => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_nik` VARCHAR(50) NULL AFTER `bap_saksi_nama`",
        'bap_saksi_jenis_kelamin'        => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_jenis_kelamin` VARCHAR(30) NULL AFTER `bap_saksi_nik`",
        'bap_saksi_agama'                => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_agama` VARCHAR(50) NULL AFTER `bap_saksi_jenis_kelamin`",
        'bap_saksi_kewarganegaraan'      => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_kewarganegaraan` VARCHAR(50) NULL AFTER `bap_saksi_agama`",
        'bap_saksi_pendidikan'           => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_pendidikan` VARCHAR(100) NULL AFTER `bap_saksi_kewarganegaraan`",
        'bap_saksi_pekerjaan'            => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_pekerjaan` VARCHAR(100) NULL AFTER `bap_saksi_pendidikan`",
        'bap_saksi_alamat'               => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_alamat` TEXT NULL AFTER `bap_saksi_pekerjaan`",
        'bap_waktu_kehilangan'           => "ALTER TABLE `pengajuan` ADD COLUMN `bap_waktu_kehilangan` VARCHAR(100) NULL AFTER `bap_saksi_alamat`",
        'bap_tempat_kehilangan'          => "ALTER TABLE `pengajuan` ADD COLUMN `bap_tempat_kehilangan` VARCHAR(255) NULL AFTER `bap_waktu_kehilangan`",
        'bap_kronologi'                  => "ALTER TABLE `pengajuan` ADD COLUMN `bap_kronologi` TEXT NULL AFTER `bap_tempat_kehilangan`",
        'bap_keterangan_tambahan'        => "ALTER TABLE `pengajuan` ADD COLUMN `bap_keterangan_tambahan` TEXT NULL AFTER `bap_kronologi`",
        'bap_status_jaminan'             => "ALTER TABLE `pengajuan` ADD COLUMN `bap_status_jaminan` TEXT NULL AFTER `bap_keterangan_tambahan`",
        'bap_status_sengketa'            => "ALTER TABLE `pengajuan` ADD COLUMN `bap_status_sengketa` TEXT NULL AFTER `bap_status_jaminan`",
        'bap_saksi1'                     => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi1` VARCHAR(100) NULL AFTER `bap_status_sengketa`",
        'bap_saksi2'                     => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi2` VARCHAR(100) NULL AFTER `bap_saksi1`",
        'bap_tanggal'                    => "ALTER TABLE `pengajuan` ADD COLUMN `bap_tanggal` DATE NULL AFTER `bap_saksi2`",
        'bap_jam'                        => "ALTER TABLE `pengajuan` ADD COLUMN `bap_jam` VARCHAR(20) NULL AFTER `bap_tanggal`",
        'bap_tanggal_lapor_polsek'       => "ALTER TABLE `pengajuan` ADD COLUMN `bap_tanggal_lapor_polsek` DATE NULL AFTER `bap_jam`",
        'bap_jawaban_json'               => "ALTER TABLE `pengajuan` ADD COLUMN `bap_jawaban_json` TEXT NULL AFTER `bap_tanggal_lapor_polsek`",
        'bap_recorded_at'                => "ALTER TABLE `pengajuan` ADD COLUMN `bap_recorded_at` DATETIME NULL AFTER `bap_jawaban_json`",

        // Penyidik, Kasat & Surat Keterangan DPB STNK (KAURMINTU)
        'nama_penyidik'                  => "ALTER TABLE `pengajuan` ADD COLUMN `nama_penyidik` VARCHAR(100) NULL AFTER `bap_recorded_at`",
        'pangkat_penyidik'               => "ALTER TABLE `pengajuan` ADD COLUMN `pangkat_penyidik` VARCHAR(100) NULL AFTER `nama_penyidik`",
        'nrp_penyidik'                   => "ALTER TABLE `pengajuan` ADD COLUMN `nrp_penyidik` VARCHAR(50) NULL AFTER `pangkat_penyidik`",
        'bap_penyidik_jabatan'           => "ALTER TABLE `pengajuan` ADD COLUMN `bap_penyidik_jabatan` VARCHAR(150) NULL AFTER `nrp_penyidik`",
        'bap_kasat_nama'                 => "ALTER TABLE `pengajuan` ADD COLUMN `bap_kasat_nama` VARCHAR(150) NULL AFTER `bap_penyidik_jabatan`",
        'bap_kasat_pangkat_nrp'          => "ALTER TABLE `pengajuan` ADD COLUMN `bap_kasat_pangkat_nrp` VARCHAR(100) NULL AFTER `bap_kasat_nama`",
        'jenis_kendaraan'                => "ALTER TABLE `pengajuan` ADD COLUMN `jenis_kendaraan` VARCHAR(100) NULL AFTER `merek`",
        'model_kendaraan'                => "ALTER TABLE `pengajuan` ADD COLUMN `model_kendaraan` VARCHAR(100) NULL AFTER `jenis_kendaraan`",
        'sk_sektor_polsek'               => "ALTER TABLE `pengajuan` ADD COLUMN `sk_sektor_polsek` VARCHAR(120) NULL AFTER `atas_nama_stnk`",
        'sk_tanggal_laporan'             => "ALTER TABLE `pengajuan` ADD COLUMN `sk_tanggal_laporan` DATE NULL AFTER `sk_sektor_polsek`",
        'sk_jam_laporan'                 => "ALTER TABLE `pengajuan` ADD COLUMN `sk_jam_laporan` VARCHAR(20) NULL AFTER `sk_tanggal_laporan`",
        'sk_tanggal_surat'               => "ALTER TABLE `pengajuan` ADD COLUMN `sk_tanggal_surat` DATE NULL AFTER `sk_jam_laporan`",
        'sk_kaurmintu_nama'              => "ALTER TABLE `pengajuan` ADD COLUMN `sk_kaurmintu_nama` VARCHAR(120) NULL AFTER `sk_tanggal_surat`",
        'sk_kaurmintu_pangkat_nrp'       => "ALTER TABLE `pengajuan` ADD COLUMN `sk_kaurmintu_pangkat_nrp` VARCHAR(120) NULL AFTER `sk_kaurmintu_nama`",
        'sk_rujukan_json'                => "ALTER TABLE `pengajuan` ADD COLUMN `sk_rujukan_json` TEXT NULL AFTER `sk_kaurmintu_pangkat_nrp`"
    ];
}

/**
 * Jalankan migrasi skema secara aman (additive only, mempertahankan data lama)
 */
function runSafeSchemaMigration(PDO $pdo) {
    $added = [];
    $cols = $pdo->query("SHOW COLUMNS FROM `pengajuan`")->fetchAll(PDO::FETCH_COLUMN);
    foreach (getPengajuanMigrationColumns() as $colName => $sqlAlter) {
        if (!in_array($colName, $cols, true)) {
            $pdo->exec($sqlAlter);
            $added[] = $colName;
        }
    }
    // Pastikan kolom fleksibel menampung status BAP & obyek non-ranmor
    $pdo->exec("ALTER TABLE `pengajuan` MODIFY COLUMN `status_verifikasi` VARCHAR(50) NOT NULL DEFAULT 'Menunggu Verifikasi'");
    $pdo->exec("ALTER TABLE `pengajuan` MODIFY COLUMN `nopol` VARCHAR(20) NULL");
    $pdo->exec("ALTER TABLE `pengajuan` MODIFY COLUMN `merek` VARCHAR(100) NULL");
    return $added;
}

try {
    $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => true,
    ];
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    die("<div style='font-family: Arial, sans-serif; max-width: 600px; margin: 40px auto; padding: 20px; border: 1px solid #f87171; background: #fef2f2; border-radius: 10px; color: #991b1b;'>
        <h3 style='margin-top:0;'>⚠️ Gagal Terhubung ke Database MySQL</h3>
        <p>Pastikan modul <strong>MySQL di XAMPP</strong> sudah dijalankan dan database <strong>`" . htmlspecialchars($db_name) . "`</strong> telah di-import dari file <code>database.sql</code>.</p>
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
 * Helper: Normalisasi Nomor HP (08xxx / +628xxx -> 08xxx)
 */
function normalizePhone($phone) {
    $digits = preg_replace('/[^0-9]/', '', (string)$phone);
    if (strpos($digits, '62') === 0) {
        $digits = '0' . substr($digits, 2);
    }
    return $digits;
}

/**
 * Helper: Cek apakah pengajuan dimiliki oleh user yang sedang login (atau admin)
 */
function isPengajuanOwnedByCurrentUser(array $row) {
    if (!isset($_SESSION['user_role'])) {
        return false;
    }
    if ($_SESSION['user_role'] === 'admin') {
        return true;
    }
    if ($_SESSION['user_role'] !== 'masyarakat') {
        return false;
    }
    if (!empty($_SESSION['user_id']) && !empty($row['user_id']) && (int)$row['user_id'] === (int)$_SESSION['user_id']) {
        return true;
    }
    $sessPhone = normalizePhone($_SESSION['user_phone'] ?? '');
    $rowPhone  = normalizePhone($row['no_hp'] ?? '');
    if ($sessPhone !== '' && $rowPhone !== '' && $sessPhone === $rowPhone) {
        return true;
    }
    return false;
}

/**
 * Helper: Apakah layanan mendukung alur Berita Acara Pemeriksaan (BAP)?
 * Sesuai SOP Satreskrim: ketiga layanan (STNK, BPKB, Sertifikat Tanah) mendukung
 * penjadwalan BAP, pencatatan keterangan masyarakat, & cetak langsung oleh admin.
 */
function isBapService($jenis) {
    return in_array($jenis, ['STNK', 'BPKB', 'SERTIFIKAT_TANAH'], true);
}

/**
 * Helper: Generate Nomor Verifikasi Unik Otomatis Berdasarkan Jenis Layanan
 */
function generateNomorVerifikasi($pdo, $jenis = 'STNK') {
    $tahun = date('Y');
    $tag = 'STNK';
    if ($jenis === 'BPKB') {
        $tag = 'BPKB';
    } elseif ($jenis === 'SERTIFIKAT_TANAH') {
        $tag = 'TANAH';
    }
    $prefix = "{$tag}-{$tahun}-";

    $stmt = $pdo->prepare("SELECT nomor_verifikasi FROM `pengajuan` WHERE nomor_verifikasi LIKE :prefix ORDER BY id DESC LIMIT 1");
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
 * Daftar Master Jenis Layanan Satreskrim Polresta Batang
 */
function getDaftarLayanan() {
    return [
        'STNK' => [
            'nama' => 'Kehilangan STNK',
            'deskripsi' => 'Verifikasi persyaratan kehilangan STNK, penjadwalan BAP di Satreskrim, pencatatan keterangan pemohon, serta penerbitan BAP / SKTLK STNK.',
            'icon' => 'fa-solid fa-id-card',
            'color' => 'blue',
            'output_dokumen' => 'Berita Acara Pemeriksaan (BAP) & SKTLK STNK'
        ],
        'BPKB' => [
            'nama' => 'Kehilangan BPKB (Perpol No. 7 Th 2021)',
            'deskripsi' => 'Verifikasi persyaratan pengajuan awal dan pemeriksaan BAP Satreskrim yang berfokus memastikan BPKB tidak sedang dijaminkan/diagunkan di Bank maupun Leasing.',
            'icon' => 'fa-solid fa-book-bookmark',
            'color' => 'amber',
            'output_dokumen' => 'Berita Acara Pemeriksaan (BAP) Penyidik Polri'
        ],
        'SERTIFIKAT_TANAH' => [
            'nama' => 'Kehilangan Sertifikat Tanah',
            'deskripsi' => 'Verifikasi ceklis persyaratan BPN/Desa, penjadwalan BAP di kantor Satreskrim, pencatatan keterangan pemohon, dan penerbitan BAP untuk pengurusan sertifikat pengganti di BPN.',
            'icon' => 'fa-solid fa-landmark',
            'color' => 'emerald',
            'output_dokumen' => 'Berita Acara Pemeriksaan (BAP) & Rekomendasi Satreskrim'
        ]
    ];
}

/**
 * SINGLE SOURCE OF TRUTH: Persyaratan Dokumen Pengajuan Awal Berdasarkan Jenis Layanan & Kondisi Pemohon
 * - Digunakan seragam oleh Formulir Pengajuan (index.php), Modal Re-upload (index.php),
 *   Validasi Server (proses_pengajuan.php), Verifikasi Admin (dashboard_admin.php), & Gate Logic (api.php).
 * - Catatan BPKB: "BAP dari Penyidik Polri" dipisahkan sebagai DOKUMEN HASIL PROSES (bukan upload awal),
 *   sehingga tidak menghalangi pengajuan awal masyarakat.
 */
function getPersyaratanLayanan($jenis = 'STNK', $options = []) {
    $tipePemohon  = strtoupper((string)($options['tipe_pemohon'] ?? 'PERORANGAN'));
    if (!in_array($tipePemohon, ['PERORANGAN', 'BADAN_USAHA', 'INSTANSI'], true)) {
        $tipePemohon = 'PERORANGAN';
    }
    $isDiwakilkan = !empty($options['is_diwakilkan']);
    $isAhliWaris  = !empty($options['is_ahli_waris']);

    if ($jenis === 'BPKB') {
        $isBadan = ($tipePemohon === 'BADAN_USAHA' || $tipePemohon === 'INSTANSI');
        $docs = [
            [
                'id' => 'file_ktp',
                'key' => 'ktp',
                'label' => 'Tanda Bukti Identitas Pemilik (KTP / KITAP / KITAS)',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'KTP WNI, KTP/KITAP atau Surat Keterangan Tempat Tinggal (KITAS) bagi WNA, atau KTP Pimpinan/Pengurus untuk Badan Usaha/Instansi.'
            ],
            [
                'id' => 'file_identitas_badan',
                'key' => 'identitas_badan',
                'label' => 'Dokumen Badan Usaha / Instansi (NIB, NPWP, & Surat Keterangan Kop Resmi)',
                'wajib' => $isBadan,
                'bersyarat' => 'badan_usaha',
                'desc' => 'Wajib jika pemilik adalah Badan Usaha (NIB, NPWP, Surat Ket. Kop Badan Hukum berstempel) atau Instansi Pemerintah/PNA (Surat Ket. Kop Instansi bermaterai & stempel).'
            ],
            [
                'id' => 'file_kuasa',
                'key' => 'kuasa',
                'label' => 'Surat Kuasa Bermaterai & Fotokopi KTP Penerima Kuasa',
                'wajib' => $isDiwakilkan,
                'bersyarat' => 'diwakilkan',
                'desc' => 'Wajib dilampirkan apabila pengurusan BPKB hilang diwakilkan kepada pihak lain.'
            ],
            [
                'id' => 'file_laporan_polisi',
                'key' => 'laporan_polisi',
                'label' => 'Surat Tanda Penerimaan Laporan (STPL) dari Polri',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'Laporan kehilangan awal yang diterbitkan oleh SPKT / Polsek.'
            ],
            [
                'id' => 'file_stnk',
                'key' => 'stnk',
                'label' => 'Surat Tanda Nomor Kendaraan (STNK)',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'STNK asli/fotokopi kendaraan bermotor yang BPKB-nya hilang.'
            ],
            [
                'id' => 'file_pnbp',
                'key' => 'pnbp',
                'label' => 'Tanda Bukti Pembayaran PNBP',
                'wajib' => false,
                'bersyarat' => 'opsional',
                'desc' => 'Bukti setoran Penerimaan Negara Bukan Pajak (bila sudah dibayarkan di bank persepsi/Samsat).'
            ],
            [
                'id' => 'file_pernyataan_materai',
                'key' => 'pernyataan_materai',
                'label' => 'Surat Pernyataan Pemilik Bermaterai (Tidak Terkait Pidana/Perdata)',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'Surat pernyataan pemilik bermaterai cukup bahwa BPKB hilang tidak terkait kasus pidana maupun perdata.'
            ],
            [
                'id' => 'file_koran',
                'key' => 'koran',
                'label' => 'Bukti Pengumuman Media Cetak / Koran (3x Berturut-turut)',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'Tenggang waktu 1 bulan sekali (bulan ke-1 media cetak lokal, bulan ke-2 & ke-3 media cetak nasional; koran utuh 1 lembar).'
            ],
            [
                'id' => 'file_bank',
                'key' => 'bank',
                'label' => 'Surat Keterangan Tidak Diagunkan dari Bank (Min. 3 Bank)',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'Surat keterangan dari minimal 3 bank berbeda (BRI, BCA, BNI, Mandiri, Mega, dsb.) bahwa BPKB tidak dalam status jaminan.'
            ],
            [
                'id' => 'file_leasing',
                'key' => 'leasing',
                'label' => 'Surat Keterangan Tidak Diagunkan dari Leasing (Min. 3 Leasing)',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'Surat keterangan dari minimal 3 perusahaan pembiayaan/leasing berbeda bahwa BPKB tidak sedang diagunkan.'
            ],
            [
                'id' => 'file_cek_fisik',
                'key' => 'cek_fisik',
                'label' => 'Hasil Pemeriksaan Cek Fisik Ranmor',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'Hasil gesekan nomor rangka dan nomor mesin kendaraan dari Satlantas / Samsat.'
            ]
        ];
        return $docs;
    }

    if ($jenis === 'SERTIFIKAT_TANAH') {
        return [
            [
                'id' => 'file_skpt',
                'key' => 'skpt',
                'label' => 'Surat Keterangan Pendaftaran Tanah (SKPT)',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'Surat Keterangan Pendaftaran Tanah resmi dari Kantor Pertanahan (ATR/BPN).'
            ],
            [
                'id' => 'file_keterangan_desa',
                'key' => 'keterangan_desa',
                'label' => 'Surat Keterangan dari Desa / Kelurahan Setempat',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'Surat keterangan resmi dari Kepala Desa / Lurah lokasi tanah.'
            ],
            [
                'id' => 'file_ktp_kk',
                'key' => 'ktp_kk',
                'label' => 'KTP dan Kartu Keluarga (KK) Hak Milik',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'Fotokopi KTP dan KK pemegang hak milik sertifikat tanah.'
            ],
            [
                'id' => 'file_pernyataan_tidak_sengketa',
                'key' => 'pernyataan_tidak_sengketa',
                'label' => 'Surat Pernyataan Tidak Sengketa Mengetahui Kepala Desa',
                'wajib' => true,
                'bersyarat' => null,
                'desc' => 'Surat pernyataan bermaterai diketahui Kepala Desa/Lurah bahwa tanah tidak dalam sengketa.'
            ],
            [
                'id' => 'file_kuasa',
                'key' => 'kuasa',
                'label' => 'Surat Kuasa & KTP Penerima Kuasa (Apabila Diwakilkan)',
                'wajib' => $isDiwakilkan,
                'bersyarat' => 'diwakilkan',
                'desc' => 'Wajib dilampirkan jika pengurusan diwakilkan oleh kuasa.'
            ],
            [
                'id' => 'file_ahli_waris',
                'key' => 'ahli_waris',
                'label' => 'Surat Keterangan Ahli Waris Mengetahui Kepala Desa',
                'wajib' => $isAhliWaris,
                'bersyarat' => 'ahli_waris',
                'desc' => 'Wajib dilampirkan apabila pemegang hak telah meninggal dunia / diurus oleh ahli waris.'
            ],
            [
                'id' => 'file_kematian',
                'key' => 'kematian',
                'label' => 'Surat Kematian (Apabila Pemegang Hak Meninggal Dunia)',
                'wajib' => $isAhliWaris,
                'bersyarat' => 'ahli_waris',
                'desc' => 'Wajib dilampirkan bersama Surat Keterangan Ahli Waris apabila pemegang hak telah meninggal dunia.'
            ],
            [
                'id' => 'file_fc_sertifikat',
                'key' => 'fc_sertifikat',
                'label' => 'Fotokopi Sertifikat yang Hilang (Bila Ada)',
                'wajib' => false,
                'bersyarat' => 'opsional',
                'desc' => 'Salinan arsip buku sertifikat tanah yang hilang apabila masih memiliki.'
            ],
            [
                'id' => 'file_pajak',
                'key' => 'pajak',
                'label' => 'Surat Tupi / Bukti Pajak PBB (Bila Ada)',
                'wajib' => false,
                'bersyarat' => 'opsional',
                'desc' => 'Bukti pembayaran pajak bumi dan bangunan / surat tupi pajak terbaru bila ada.'
            ]
        ];
    }

    // Default: STNK (Existing flow)
    return [
        [
            'id' => 'file_polsek',
            'key' => 'polsek',
            'label' => 'Surat Kehilangan dari Polsek Pengantar',
            'wajib' => true,
            'bersyarat' => null,
            'desc' => 'Surat pengantar kehilangan dari salah satu Polsek / SPKT di wilayah hukum Polresta Batang.'
        ],
        [
            'id' => 'file_radio',
            'key' => 'radio',
            'label' => 'Bukti Siaran Radio Publik / Swasta',
            'wajib' => true,
            'bersyarat' => null,
            'desc' => 'Kwitansi atau surat keterangan telah disiarkan pengumuman kehilangan di radio lokal.'
        ],
        [
            'id' => 'file_bpkb',
            'key' => 'bpkb',
            'label' => 'Fotokopi BPKB / Surat Keterangan Leasing',
            'wajib' => true,
            'bersyarat' => null,
            'desc' => 'Fotokopi BPKB kendaraan atau surat keterangan asli dari leasing jika masih kredit.'
        ],
        [
            'id' => 'file_ktp',
            'key' => 'ktp',
            'label' => 'Fotokopi KTP Pemilik / Pemohon',
            'wajib' => true,
            'bersyarat' => null,
            'desc' => 'KTP pemohon yang masih berlaku.'
        ]
    ];
}

/**
 * Daftar dokumen hasil proses Satreskrim (bukan upload pengajuan awal)
 */
function getDokumenHasilProses($jenis = 'STNK') {
    if ($jenis === 'BPKB') {
        return [
            'Berita Acara Pemeriksaan (BAP) Penyidik Satreskrim Polresta Batang (diterbitkan setelah verifikasi berkas awal & pemeriksaan langsung di kantor Satreskrim sesuai jadwal BAP).'
        ];
    }
    if ($jenis === 'SERTIFIKAT_TANAH') {
        return [
            'Berita Acara Pemeriksaan (BAP) Saksi/Pelapor Satreskrim Polresta Batang (diterbitkan setelah berkas terverifikasi & pemohon menghadiri pemeriksaan sesuai jadwal BAP).'
        ];
    }
    return [
        'Surat Keterangan Tanda Lapor Kehilangan (SKTLK) STNK Satreskrim Polresta Batang.'
    ];
}

/**
 * Daftar semua kolom file yang diizinkan di database
 */
function getAllAllowedFileFields() {
    return [
        // STNK & Umum
        'file_polsek', 'file_radio', 'file_bpkb', 'file_ktp', 'file_identitas_badan',
        // BPKB
        'file_laporan_polisi', 'file_stnk', 'file_pnbp', 'file_pernyataan_materai',
        'file_koran', 'file_bank', 'file_leasing', 'file_cek_fisik',
        // Sertifikat Tanah
        'file_skpt', 'file_keterangan_desa', 'file_ktp_kk', 'file_pernyataan_tidak_sengketa',
        'file_kuasa', 'file_ahli_waris', 'file_kematian', 'file_fc_sertifikat', 'file_pajak'
    ];
}

/**
 * Decode checklist dokumen dari kolom JSON + kolom legacy STNK secara seragam
 * Menghasilkan array [key => 0|1] tanpa prefix 'check_'
 */
function decodeChecklistDokumen(array $row) {
    $result = [];
    if (!empty($row['checklist_dokumen'])) {
        $decoded = json_decode($row['checklist_dokumen'], true);
        if (is_array($decoded)) {
            foreach ($decoded as $k => $v) {
                $cleanKey = (strpos($k, 'check_') === 0) ? substr($k, 6) : $k;
                $result[$cleanKey] = !empty($v) ? 1 : 0;
            }
        }
    }
    // Sinkronkan kolom legacy STNK jika belum diset di JSON
    foreach (['polsek', 'radio', 'bpkb', 'ktp'] as $stnkKey) {
        $col = 'check_' . $stnkKey;
        if (!isset($result[$stnkKey]) && isset($row[$col])) {
            $result[$stnkKey] = (int)$row[$col] === 1 ? 1 : 0;
        }
    }
    return $result;
}

/**
 * Cek apakah BAP sudah benar-benar dicatat oleh penyidik (bukan kosong/draft)
 */
function isBapRecorded(array $row) {
    return !empty($row['bap_recorded_at'])
        && trim((string)($row['nomor_bap'] ?? '')) !== ''
        && trim((string)($row['bap_kronologi'] ?? '')) !== ''
        && trim((string)($row['bap_status_jaminan'] ?? '')) !== ''
        && trim((string)($row['bap_status_sengketa'] ?? '')) !== '';
}

/**
 * Normalisasi input datetime jadwal BAP ke format seragam 'Y-m-d H:i'
 */
function normalizeJadwalBap($raw) {
    $raw = trim((string)$raw);
    if ($raw === '') {
        return '';
    }
    $clean = str_replace('T', ' ', $raw);
    $ts = strtotime($clean);
    if ($ts === false) {
        return '';
    }
    return date('Y-m-d H:i', $ts);
}

/**
 * Helper: Badge Visual Jenis Layanan
 */
function getServiceBadge($jenis) {
    if ($jenis === 'BPKB') {
        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300"><i class="fa-solid fa-book-bookmark"></i> BPKB</span>';
    } elseif ($jenis === 'SERTIFIKAT_TANAH') {
        return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-100 text-emerald-900 border border-emerald-300"><i class="fa-solid fa-landmark"></i> Sertifikat Tanah</span>';
    }
    return '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-blue-100 text-blue-900 border border-blue-300"><i class="fa-solid fa-id-card"></i> STNK</span>';
}

/**
 * Helper: Badge Status Pelayanan
 */
function getStatusBadge($status) {
    if ($status === 'Terverifikasi / Siap BAP') {
        return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800 border border-indigo-300"><i class="fa-solid fa-calendar-check"></i> Siap BAP</span>';
    } elseif ($status === 'Diverifikasi/Selesai' || $status === 'Selesai') {
        return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300"><i class="fa-solid fa-circle-check"></i> Selesai</span>';
    } elseif ($status === 'Perlu Perbaikan') {
        return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300"><i class="fa-solid fa-triangle-exclamation"></i> Perlu Perbaikan</span>';
    }
    return '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300"><i class="fa-solid fa-clock"></i> Menunggu Verifikasi</span>';
}

/**
 * Helper: Generate Nomor Tiket Pengambilan
 */
function generateNomorTiket($pdo) {
    $stmt = $pdo->query("SELECT id FROM `pengajuan` ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetch();
    $next = ($last ? (int)$last['id'] + 1 : 1);
    return 'TKT-BATANG-' . str_pad($next, 3, '0', STR_PAD_LEFT);
}

/**
 * Helper: Format Tanggal Indonesia
 */
function formatTanggalIndo($tanggal, $includeTime = true) {
    if (!$tanggal) return '-';
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $timestamp = strtotime(str_replace('T', ' ', (string)$tanggal));
    if (!$timestamp) return $tanggal;
    $namaHari = $hari[date('w', $timestamp)];
    $tgl = date('j', $timestamp);
    $namaBulan = $bulan[(int)date('n', $timestamp)];
    $thn = date('Y', $timestamp);
    if (!$includeTime) {
        return "{$tgl} {$namaBulan} {$thn}";
    }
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
