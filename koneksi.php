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
            'jenis_layanan' => "ALTER TABLE `pengajuan` ADD COLUMN `jenis_layanan` ENUM('STNK', 'BPKB', 'SERTIFIKAT_TANAH') NOT NULL DEFAULT 'STNK' AFTER `nomor_verifikasi`",
            'file_polsek'  => "ALTER TABLE `pengajuan` ADD COLUMN `file_polsek` VARCHAR(255) NULL AFTER `polsek_pengantar`",
            'file_radio'   => "ALTER TABLE `pengajuan` ADD COLUMN `file_radio` VARCHAR(255) NULL AFTER `file_polsek`",
            'file_bpkb'    => "ALTER TABLE `pengajuan` ADD COLUMN `file_bpkb` VARCHAR(255) NULL AFTER `file_radio`",
            'file_ktp'     => "ALTER TABLE `pengajuan` ADD COLUMN `file_ktp` VARCHAR(255) NULL AFTER `file_bpkb`",
            'check_polsek' => "ALTER TABLE `pengajuan` ADD COLUMN `check_polsek` TINYINT(1) NOT NULL DEFAULT 0 AFTER `file_ktp`",
            'check_radio'  => "ALTER TABLE `pengajuan` ADD COLUMN `check_radio` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_polsek`",
            'check_bpkb'   => "ALTER TABLE `pengajuan` ADD COLUMN `check_bpkb` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_radio`",
            'check_ktp'    => "ALTER TABLE `pengajuan` ADD COLUMN `check_ktp` TINYINT(1) NOT NULL DEFAULT 0 AFTER `check_bpkb`",

            // Kolom Dokumen BPKB (Perpol 7/2021)
            'file_laporan_polisi'       => "ALTER TABLE `pengajuan` ADD COLUMN `file_laporan_polisi` VARCHAR(255) NULL AFTER `check_ktp`",
            'file_pnbp'                 => "ALTER TABLE `pengajuan` ADD COLUMN `file_pnbp` VARCHAR(255) NULL AFTER `file_laporan_polisi`",
            'file_pernyataan_materai'   => "ALTER TABLE `pengajuan` ADD COLUMN `file_pernyataan_materai` VARCHAR(255) NULL AFTER `file_pnbp`",
            'file_koran'                => "ALTER TABLE `pengajuan` ADD COLUMN `file_koran` VARCHAR(255) NULL AFTER `file_pernyataan_materai`",
            'file_bank'                 => "ALTER TABLE `pengajuan` ADD COLUMN `file_bank` VARCHAR(255) NULL AFTER `file_koran`",
            'file_leasing'              => "ALTER TABLE `pengajuan` ADD COLUMN `file_leasing` VARCHAR(255) NULL AFTER `file_bank`",
            'file_cek_fisik'            => "ALTER TABLE `pengajuan` ADD COLUMN `file_cek_fisik` VARCHAR(255) NULL AFTER `file_leasing`",
            'file_stnk'                 => "ALTER TABLE `pengajuan` ADD COLUMN `file_stnk` VARCHAR(255) NULL AFTER `file_cek_fisik`",

            // Kolom Dokumen Sertifikat Tanah
            'file_skpt'                     => "ALTER TABLE `pengajuan` ADD COLUMN `file_skpt` VARCHAR(255) NULL AFTER `file_stnk`",
            'file_keterangan_desa'          => "ALTER TABLE `pengajuan` ADD COLUMN `file_keterangan_desa` VARCHAR(255) NULL AFTER `file_skpt`",
            'file_ktp_kk'                   => "ALTER TABLE `pengajuan` ADD COLUMN `file_ktp_kk` VARCHAR(255) NULL AFTER `file_keterangan_desa`",
            'file_pernyataan_tidak_sengketa'=> "ALTER TABLE `pengajuan` ADD COLUMN `file_pernyataan_tidak_sengketa` VARCHAR(255) NULL AFTER `file_ktp_kk`",
            'file_kuasa'                    => "ALTER TABLE `pengajuan` ADD COLUMN `file_kuasa` VARCHAR(255) NULL AFTER `file_pernyataan_tidak_sengketa`",
            'file_ahli_waris'               => "ALTER TABLE `pengajuan` ADD COLUMN `file_ahli_waris` VARCHAR(255) NULL AFTER `file_kuasa`",
            'file_kematian'                 => "ALTER TABLE `pengajuan` ADD COLUMN `file_kematian` VARCHAR(255) NULL AFTER `file_ahli_waris`",
            'file_fc_sertifikat'            => "ALTER TABLE `pengajuan` ADD COLUMN `file_fc_sertifikat` VARCHAR(255) NULL AFTER `file_kematian`",
            'file_pajak'                    => "ALTER TABLE `pengajuan` ADD COLUMN `file_pajak` VARCHAR(255) NULL AFTER `file_fc_sertifikat`",

            // Rincian Tanah / SHM
            'nomor_sertifikat'  => "ALTER TABLE `pengajuan` ADD COLUMN `nomor_sertifikat` VARCHAR(100) NULL AFTER `file_pajak`",
            'luas_tanah'        => "ALTER TABLE `pengajuan` ADD COLUMN `luas_tanah` VARCHAR(50) NULL AFTER `nomor_sertifikat`",
            'lokasi_tanah'      => "ALTER TABLE `pengajuan` ADD COLUMN `lokasi_tanah` TEXT NULL AFTER `luas_tanah`",
            'atas_nama_hak'     => "ALTER TABLE `pengajuan` ADD COLUMN `atas_nama_hak` VARCHAR(100) NULL AFTER `lokasi_tanah`",
            'status_tanah'      => "ALTER TABLE `pengajuan` ADD COLUMN `status_tanah` VARCHAR(50) NULL DEFAULT 'Hak Milik (SHM)' AFTER `atas_nama_hak`",
            'checklist_dokumen' => "ALTER TABLE `pengajuan` ADD COLUMN `checklist_dokumen` TEXT NULL AFTER `status_tanah`",

            // Kolom Tambahan Surat & Ranmor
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
            
            // Kolom Berita Acara Pemeriksaan (BAP) Resmi POLRI
            'nomor_bap'               => "ALTER TABLE `pengajuan` ADD COLUMN `nomor_bap` VARCHAR(100) NULL AFTER `tkp_kehilangan`",
            'jadwal_bap'              => "ALTER TABLE `pengajuan` ADD COLUMN `jadwal_bap` VARCHAR(120) NULL AFTER `nomor_bap`",
            'ruang_bap'               => "ALTER TABLE `pengajuan` ADD COLUMN `ruang_bap` VARCHAR(100) NULL DEFAULT 'Ruang Pemeriksaan Satreskrim Polresta Batang' AFTER `jadwal_bap`",
            'bap_saksi_nama'          => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_nama` VARCHAR(100) NULL AFTER `ruang_bap`",
            'bap_saksi_nik'           => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_nik` VARCHAR(50) NULL AFTER `bap_saksi_nama`",
            'bap_saksi_pekerjaan'     => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_pekerjaan` VARCHAR(100) NULL AFTER `bap_saksi_nik`",
            'bap_saksi_alamat'        => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi_alamat` TEXT NULL AFTER `bap_saksi_pekerjaan`",
            'bap_waktu_kehilangan'    => "ALTER TABLE `pengajuan` ADD COLUMN `bap_waktu_kehilangan` VARCHAR(100) NULL AFTER `bap_saksi_alamat`",
            'bap_tempat_kehilangan'   => "ALTER TABLE `pengajuan` ADD COLUMN `bap_tempat_kehilangan` VARCHAR(255) NULL AFTER `bap_waktu_kehilangan`",
            'bap_kronologi'           => "ALTER TABLE `pengajuan` ADD COLUMN `bap_kronologi` TEXT NULL AFTER `bap_tempat_kehilangan`",
            'bap_keterangan_tambahan' => "ALTER TABLE `pengajuan` ADD COLUMN `bap_keterangan_tambahan` TEXT NULL AFTER `bap_kronologi`",
            'bap_status_jaminan'      => "ALTER TABLE `pengajuan` ADD COLUMN `bap_status_jaminan` VARCHAR(100) NULL DEFAULT 'Tidak Pernah Diagunkan / Dijaminkan di Bank atau Lembaga Pembiayaan' AFTER `bap_keterangan_tambahan`",
            'bap_status_sengketa'     => "ALTER TABLE `pengajuan` ADD COLUMN `bap_status_sengketa` VARCHAR(100) NULL DEFAULT 'Tidak Dalam Status Sengketa Kepemilikan Maupun Pidana/Perdata' AFTER `bap_status_jaminan`",
            'bap_saksi1'              => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi1` VARCHAR(100) NULL AFTER `bap_status_sengketa`",
            'bap_saksi2'              => "ALTER TABLE `pengajuan` ADD COLUMN `bap_saksi2` VARCHAR(100) NULL AFTER `bap_saksi1`",
            'bap_tanggal'             => "ALTER TABLE `pengajuan` ADD COLUMN `bap_tanggal` DATE NULL AFTER `bap_saksi2`",

            // Penyidik & Kasat
            'nama_penyidik'        => "ALTER TABLE `pengajuan` ADD COLUMN `nama_penyidik` VARCHAR(100) NULL DEFAULT 'SUPRIYANTO, S.H.' AFTER `bap_tanggal`",
            'pangkat_penyidik'     => "ALTER TABLE `pengajuan` ADD COLUMN `pangkat_penyidik` VARCHAR(100) NULL DEFAULT 'AIPTU' AFTER `nama_penyidik`",
            'nrp_penyidik'         => "ALTER TABLE `pengajuan` ADD COLUMN `nrp_penyidik` VARCHAR(50) NULL DEFAULT 'NRP 78100523' AFTER `pangkat_penyidik`",
            'bap_penyidik_jabatan' => "ALTER TABLE `pengajuan` ADD COLUMN `bap_penyidik_jabatan` VARCHAR(100) NULL DEFAULT 'Penyidik Pembantu Satreskrim' AFTER `nrp_penyidik`",
            'bap_kasat_nama'       => "ALTER TABLE `pengajuan` ADD COLUMN `bap_kasat_nama` VARCHAR(100) NULL DEFAULT 'KASAT RESKRIM POLRESTA BATANG' AFTER `bap_penyidik_jabatan`"
        ];
        foreach ($newCols as $colName => $sqlAlter) {
            if (!in_array($colName, $cols)) {
                $pdo->exec($sqlAlter);
            }
        }
        // Pastikan status_verifikasi fleksibel menampung status BAP
        $pdo->exec("ALTER TABLE `pengajuan` MODIFY COLUMN `status_verifikasi` VARCHAR(50) NOT NULL DEFAULT 'Menunggu Verifikasi'");
        $pdo->exec("ALTER TABLE `pengajuan` MODIFY COLUMN `nopol` VARCHAR(20) NULL");
        $pdo->exec("ALTER TABLE `pengajuan` MODIFY COLUMN `merek` VARCHAR(100) NULL");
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
 * Helper: Generate Nomor Verifikasi Unik Otomatis Berdasarkan Jenis Layanan
 * Format:
 * - STNK: STNK-2026-001
 * - BPKB: BPKB-2026-001
 * - Sertifikat Tanah: TANAH-2026-001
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
 * Daftar Master Jenis Layanan Satreskrim Polresta Batang
 */
function getDaftarLayanan() {
    return [
        'STNK' => [
            'nama' => 'Kehilangan STNK',
            'deskripsi' => 'Penerbitan Surat Keterangan Tanda Lapor Kehilangan (SKTLK) STNK Ranmor untuk keperluan pengurusan duplikat di SAMSAT.',
            'icon' => 'fa-solid fa-id-card',
            'color' => 'blue',
            'output_dokumen' => 'Surat Keterangan Kehilangan (SKTLK)'
        ],
        'BPKB' => [
            'nama' => 'Kehilangan BPKB (Perpol No. 7 Th 2021)',
            'deskripsi' => 'Pemeriksaan Berita Acara Pemeriksaan (BAP) Penyidik & verifikasi berkas kehilangan BPKB untuk pengurusan BPKB duplikat di Ditlantas Polda / Samsat.',
            'icon' => 'fa-solid fa-book-bookmark',
            'color' => 'amber',
            'output_dokumen' => 'Berita Acara Pemeriksaan (BAP) Penyidik Polri'
        ],
        'SERTIFIKAT_TANAH' => [
            'nama' => 'Kehilangan Sertifikat Tanah',
            'deskripsi' => 'Pemeriksaan saksi/korban & penerbitan BAP Satreskrim terkait sertifikat tanah hilang untuk pengurusan sertifikat pengganti di Kantor Pertanahan (BPN).',
            'icon' => 'fa-solid fa-landmark',
            'color' => 'emerald',
            'output_dokumen' => 'Berita Acara Pemeriksaan (BAP) & Rekomendasi Satreskrim'
        ]
    ];
}

/**
 * Persyaratan Dokumen Berdasarkan Jenis Layanan
 */
function getPersyaratanLayanan($jenis = 'STNK') {
    if ($jenis === 'BPKB') {
        return [
            ['id' => 'file_ktp', 'label' => 'Tanda Bukti Identitas (KTP Pemilik / KTP & Kuasa jika diwakilkan)', 'wajib' => true, 'desc' => 'KTP WNI / KTP & Izin Tinggal Tetap WNA / NIB & NPWP Badan Hukum.'],
            ['id' => 'file_laporan_polisi', 'label' => 'Surat Tanda Penerimaan Laporan (STPL) dari Polri', 'wajib' => true, 'desc' => 'Laporan kehilangan awal dari Polsek / SPKT.'],
            ['id' => 'file_stnk', 'label' => 'Fotokopi / Dokumen STNK Asli/Legalisir', 'wajib' => true, 'desc' => 'STNK kendaraan bermotor yang bersangkutan.'],
            ['id' => 'file_pnbp', 'label' => 'Tanda Bukti Pembayaran PNBP', 'wajib' => false, 'desc' => 'Bukti setoran PNBP dari bank persepsi / Samsat.'],
            ['id' => 'file_pernyataan_materai', 'label' => 'Surat Pernyataan Pemilik Bermaterai Cukup', 'wajib' => true, 'desc' => 'Menyatakan BPKB hilang tidak terkait kasus pidana dan perdata.'],
            ['id' => 'file_koran', 'label' => 'Bukti Iklan Pengumuman Media Cetak / Koran', 'wajib' => true, 'desc' => 'Diumumkan di koran/media cetak 3 kali berturut-turut tenggang waktu 1 bulan.'],
            ['id' => 'file_bank', 'label' => 'Surat Keterangan Bebas Agunan Bank (Min. 3 Bank)', 'wajib' => true, 'desc' => 'Keterangan BPKB tidak sedang dijaminkan dari minimal 3 bank berbeda (BRI, BNI, Mandiri, BCA, dll).'],
            ['id' => 'file_leasing', 'label' => 'Surat Keterangan Bebas Agunan Leasing (Min. 3 Leasing)', 'wajib' => true, 'desc' => 'Keterangan BPKB tidak sedang dalam pembiayaan dari minimal 3 leasing berbeda.'],
            ['id' => 'file_cek_fisik', 'label' => 'Hasil Pemeriksaan Cek Fisik Ranmor', 'wajib' => true, 'desc' => 'Hasil gesekan nomor rangka dan nomor mesin dari Satlantas / Samsat Batang.']
        ];
    } elseif ($jenis === 'SERTIFIKAT_TANAH') {
        return [
            ['id' => 'file_skpt', 'label' => 'Surat Keterangan Pendaftaran Tanah (SKPT BPN)', 'wajib' => true, 'desc' => 'Diterbitkan oleh Kantor Pertanahan (ATR/BPN) Kabupaten Batang.'],
            ['id' => 'file_keterangan_desa', 'label' => 'Surat Keterangan Kehilangan dari Desa / Kelurahan', 'wajib' => true, 'desc' => 'Keterangan riwayat tanah dan kehilangan dari Kepala Desa / Lurah setempat.'],
            ['id' => 'file_ktp_kk', 'label' => 'KTP dan Kartu Keluarga (KK) Pemegang Hak Milik', 'wajib' => true, 'desc' => 'Identitas resmi pemilik sah yang tercantum dalam sertifikat.'],
            ['id' => 'file_pernyataan_tidak_sengketa', 'label' => 'Surat Pernyataan Tidak Sengketa Mengetahui Kades', 'wajib' => true, 'desc' => 'Bermaterai cukup dan ditandatangani mengetahui Kepala Desa/Lurah.'],
            ['id' => 'file_kuasa', 'label' => 'Surat Kuasa & KTP Kuasa (Jika Diwakilkan)', 'wajib' => false, 'desc' => 'Wajib dilampirkan jika pemohon bukan pemilik langsung sertifikat.'],
            ['id' => 'file_ahli_waris', 'label' => 'Surat Keterangan Ahli Waris Mengetahui Kades', 'wajib' => false, 'desc' => 'Wajib jika pemilik sertifikat telah meninggal dunia.'],
            ['id' => 'file_kematian', 'label' => 'Surat Kematian dari Desa (Bila Diperlukan)', 'wajib' => false, 'desc' => 'Akta/Surat Kematian jika pemilik hak telah meninggal dunia.'],
            ['id' => 'file_fc_sertifikat', 'label' => 'Fotokopi Sertifikat Tanah yang Hilang (Bila Ada)', 'wajib' => false, 'desc' => 'Salinan arsip sertifikat hak milik (SHM / HGB) bila masih tersimpan.'],
            ['id' => 'file_pajak', 'label' => 'Surat Tupi / Bukti Pembayaran PBB / SPPT', 'wajib' => false, 'desc' => 'Bukti pembayaran pajak bumi dan bangunan terbaru.']
        ];
    }

    // Default: STNK
    return [
        ['id' => 'file_polsek', 'label' => 'Surat Laporan Kehilangan Polsek Pengantar', 'wajib' => true, 'desc' => 'Surat pengantar kehilangan dari salah satu Polsek di wilayah Batang.'],
        ['id' => 'file_radio', 'label' => 'Bukti Siaran Radio Publik / Swasta', 'wajib' => true, 'desc' => 'Kwitansi atau surat tanda siar berita kehilangan dari radio komersial lokal.'],
        ['id' => 'file_bpkb', 'label' => 'Fotokopi BPKB / Keterangan Leasing', 'wajib' => true, 'desc' => 'Fotokopi BPKB yang masih berlaku atau surat keterangan dari leasing jika ranmor kredit.'],
        ['id' => 'file_ktp', 'label' => 'Fotokopi KTP Pemilik / Pemohon', 'wajib' => true, 'desc' => 'KTP asli pemohon yang masih berlaku.']
    ];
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

