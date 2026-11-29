<?php
/**
 * Suite Pengujian Integrasi End-to-End (MySQL + HTTP + Multipart Upload)
 * SI PELITA 💡 - Satreskrim Polresta Batang
 *
 * Menjalankan seluruh pengujian pada database uji terpisah (`pelayanan_stnk_batang_test`)
 * agar database aplikasi asli (`pelayanan_stnk_batang`) sama sekali tidak terganggu.
 *
 * Cara menjalankan:
 *   C:\xampp\php\php.exe tests\test_flow.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('Hanya dapat dijalankan melalui CLI.');
}

$rootDir = realpath(__DIR__ . '/..');
$phpBin  = PHP_BINARY;
$dbHost  = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort  = getenv('DB_PORT') ?: '3306';
$dbUser  = getenv('DB_USER') ?: 'root';
$dbPass  = (getenv('DB_PASS') !== false && getenv('DB_PASS') !== null) ? getenv('DB_PASS') : '';
$testDb  = 'pelayanan_stnk_batang_test';
$port    = 18089;
$baseUrl = "http://127.0.0.1:{$port}";

$passed = 0;
$failed = 0;
$createdUploads = [];

function check($condition, $label, $detail = '') {
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "[PASS] #{$passed} {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " => {$detail}" : "") . "\n";
    }
}

echo "=== SI PELITA Integration Test Suite (Isolated MySQL DB: {$testDb}) ===\n";

// ------------------------------------------------------------
// 1. Persiapan Database Uji Terpisah & Uji Migrasi Aman Data Lama
// ------------------------------------------------------------
try {
    $pdoRoot = new PDO("mysql:host={$dbHost};port={$dbPort};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $pdoRoot->exec("DROP DATABASE IF EXISTS `{$testDb}`");
    $pdoRoot->exec("CREATE DATABASE `{$testDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdoTest = new PDO("mysql:host={$dbHost};port={$dbPort};dbname={$testDb};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (Exception $e) {
    fwrite(STDERR, "Gagal terhubung ke MySQL ({$dbHost}:{$dbPort}): " . $e->getMessage() . "\n");
    exit(1);
}

// Uji migrasi aman: buat skema LAMA (hanya STNK dasar) dengan 1 data lama
$pdoTest->exec("
    CREATE TABLE `admin` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(50) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `nama_lengkap` VARCHAR(100) NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    CREATE TABLE `users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nama` VARCHAR(100) NOT NULL,
        `no_hp` VARCHAR(20) NOT NULL UNIQUE,
        `password` VARCHAR(255) NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    CREATE TABLE `pengajuan` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nomor_verifikasi` VARCHAR(30) NOT NULL UNIQUE,
        `nama` VARCHAR(100) NOT NULL,
        `nik` VARCHAR(20) NOT NULL,
        `no_hp` VARCHAR(20) NOT NULL,
        `nopol` VARCHAR(20) NOT NULL,
        `merek` VARCHAR(100) NOT NULL,
        `polsek_pengantar` VARCHAR(100) NOT NULL,
        `status_verifikasi` VARCHAR(50) NOT NULL DEFAULT 'Menunggu Verifikasi',
        `catatan_perbaikan` TEXT NULL,
        `jadwal_pengambilan` VARCHAR(120) NULL,
        `nomor_tiket` VARCHAR(50) NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    CREATE TABLE `feedback` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nama` VARCHAR(100) NOT NULL,
        `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
        `komentar` TEXT NOT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$pdoTest->exec("INSERT INTO `admin` (username, password, nama_lengkap) VALUES ('admin', '" . password_hash('polrestabatang2026', PASSWORD_BCRYPT) . "', 'Admin Uji')");
$pdoTest->exec("INSERT INTO `pengajuan` (nomor_verifikasi, nama, nik, no_hp, nopol, merek, polsek_pengantar, status_verifikasi) VALUES ('STNK-2026-001', 'Pemohon Lama', '3325010000000001', '081111111111', 'G 1111 AA', 'Honda Supra', 'Polsek Batang Kota', 'Diverifikasi/Selesai')");

// Jalankan migrate.php terhadap DB uji (pertahankan PATH/SystemRoot Windows via getenv())
$baseEnv = getenv();
if (!is_array($baseEnv)) {
    $baseEnv = [];
}
$envMigrate = array_merge($baseEnv, [
    'DB_HOST' => $dbHost,
    'DB_PORT' => $dbPort,
    'DB_USER' => $dbUser,
    'DB_PASS' => $dbPass,
    'DB_NAME' => $testDb
]);
$procMig = proc_open([$phpBin, "{$rootDir}/migrate.php"], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $migPipes, $rootDir, $envMigrate);
$migOut = stream_get_contents($migPipes[1]);
$migErr = stream_get_contents($migPipes[2]);
fclose($migPipes[1]);
fclose($migPipes[2]);
$migCode = proc_close($procMig);

check($migCode === 0 && strpos($migOut, 'MIGRATION_OK') !== false, 'Migrasi database aman berjalan sukses', $migOut . ' ' . $migErr);

$legacyRow = $pdoTest->query("SELECT * FROM `pengajuan` WHERE nomor_verifikasi = 'STNK-2026-001'")->fetch();
check($legacyRow && $legacyRow['nama'] === 'Pemohon Lama' && $legacyRow['jenis_layanan'] === 'STNK', 'Migrasi mempertahankan data lama dengan default STNK');

$colsAfter = $pdoTest->query("SHOW COLUMNS FROM `pengajuan`")->fetchAll(PDO::FETCH_COLUMN);
check(
    in_array('tipe_pemohon', $colsAfter, true)
    && in_array('is_diwakilkan', $colsAfter, true)
    && in_array('is_ahli_waris', $colsAfter, true)
    && in_array('file_identitas_badan', $colsAfter, true)
    && in_array('bap_saksi_agama', $colsAfter, true)
    && in_array('bap_recorded_at', $colsAfter, true),
    'Seluruh kolom baru (kondisi bersyarat, file BPKB/Tanah, & BAP) tersedia setelah migrasi'
);

// ------------------------------------------------------------
// 2. Siapkan Direktori Tmp, File Uji, & Server PHP Terisolasi
// ------------------------------------------------------------
$tmpBase = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sipelita_test_' . getmypid();
@mkdir($tmpBase . DIRECTORY_SEPARATOR . 'sessions', 0777, true);
@mkdir($tmpBase . DIRECTORY_SEPARATOR . 'uploads', 0777, true);

$samplePdf = $tmpBase . DIRECTORY_SEPARATOR . 'sample.pdf';
file_put_contents($samplePdf, "%PDF-1.4\n1 0 obj <<>> endobj\ntrailer <<>>\n%%EOF\n");
$sampleBad = $tmpBase . DIRECTORY_SEPARATOR . 'sample.txt';
file_put_contents($sampleBad, "not allowed extension");

$cookieAdmin = $tmpBase . DIRECTORY_SEPARATOR . 'cookie_admin.txt';
$cookieUserA = $tmpBase . DIRECTORY_SEPARATOR . 'cookie_userA.txt';
$cookieUserB = $tmpBase . DIRECTORY_SEPARATOR . 'cookie_userB.txt';
$cookieAnon  = $tmpBase . DIRECTORY_SEPARATOR . 'cookie_anon.txt';

$serverLog = $tmpBase . DIRECTORY_SEPARATOR . 'php_server.log';
$realUploadTmp = realpath($tmpBase . DIRECTORY_SEPARATOR . 'uploads') ?: sys_get_temp_dir();
$realSessDir   = realpath($tmpBase . DIRECTORY_SEPARATOR . 'sessions') ?: sys_get_temp_dir();
$serverCmd = [
    $phpBin,
    '-d', 'display_errors=0',
    '-d', 'log_errors=1',
    '-d', 'upload_tmp_dir=' . $realUploadTmp,
    '-d', 'session.save_path=' . $realSessDir,
    '-S', "127.0.0.1:{$port}",
    '-t', $rootDir
];
$serverProc = proc_open($serverCmd, [1 => ['file', $serverLog, 'a'], 2 => ['file', $serverLog, 'a']], $srvPipes, $rootDir, $envMigrate);

// Tunggu server siap
$ready = false;
for ($i = 0; $i < 30; $i++) {
    $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
    if ($fp) {
        fclose($fp);
        $ready = true;
        break;
    }
    usleep(100000);
}
check($ready, "Server uji PHP lokal siap di {$baseUrl}");
if (!$ready) {
    exit(1);
}

function httpReq($method, $path, $cookieFile = null, $postFields = null, $follow = false) {
    global $baseUrl;
    $ch = curl_init($baseUrl . $path);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, $follow);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Expect:']);
    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($postFields !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        }
    }
    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);
    curl_close($ch);
    return ['status' => $status, 'headers' => $headers, 'body' => $body, 'json' => json_decode($body, true)];
}

function pdfUpload() {
    global $samplePdf;
    return new CURLFile($samplePdf, 'application/pdf', 'dokumen.pdf');
}

// ------------------------------------------------------------
// 3. Pengujian Autentikasi & Pembatasan Akses Awal
// ------------------------------------------------------------
$r = httpReq('POST', '/proses_pengajuan.php', $cookieAnon, ['is_ajax' => '1', 'jenis_layanan' => 'STNK']);
check($r['status'] === 401 && ($r['json']['success'] ?? true) === false, 'Pengajuan tanpa login ditolak (401)');

$r = httpReq('POST', '/proses_pengajuan.php', $cookieAnon, ['is_ajax' => '1', 'action' => 'reupload', 'reupload_code' => 'STNK-2026-001']);
check($r['status'] === 401 && ($r['json']['success'] ?? true) === false, 'Unggah ulang tanpa login ditolak (401)');

$r = httpReq('GET', '/cetak_bap.php?id=1', $cookieAnon);
check($r['status'] === 403, 'Akses cetak_bap.php tanpa login ditolak (403)');

$r = httpReq('GET', '/cetak_surat.php?id=1', $cookieAnon);
check($r['status'] === 403, 'Akses cetak_surat.php tanpa login ditolak (403)');

$r = httpReq('POST', '/api.php', $cookieAnon, ['action' => 'admin_update_status', 'id' => 1, 'status' => 'Selesai']);
check($r['status'] === 403, 'API admin_update_status tanpa login ditolak (403)');

$r = httpReq('POST', '/api.php', $cookieAnon, ['action' => 'admin_save_bap', 'id' => 1]);
check($r['status'] === 403, 'API admin_save_bap tanpa login ditolak (403)');

// Registrasi User A & User B (tidak auto-login!)
$r = httpReq('POST', '/login.php', $cookieUserA, [
    'action' => 'register', 'reg_name' => 'Budi Pemohon', 'reg_phone' => '081234000001', 'reg_pass' => 'rahasia123'
]);
check($r['status'] === 200 && stripos($r['body'], 'Pendaftaran akun berhasil') !== false, 'Registrasi akun masyarakat User A berhasil tanpa auto-login');

$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserA, ['is_ajax' => '1', 'jenis_layanan' => 'STNK']);
check($r['status'] === 401, 'User A setelah registrasi tetap harus login dulu sebelum mengajukan');

$r = httpReq('POST', '/login.php', $cookieUserA, [
    'action' => 'login', 'login_user' => '081234000001', 'login_pass' => 'rahasia123'
]);
check($r['status'] === 302, 'Login masyarakat User A berhasil');

httpReq('POST', '/login.php', $cookieUserB, [
    'action' => 'register', 'reg_name' => 'Siti Lainnya', 'reg_phone' => '081234000002', 'reg_pass' => 'rahasia123'
]);
$r = httpReq('POST', '/login.php', $cookieUserB, [
    'action' => 'login', 'login_user' => '081234000002', 'login_pass' => 'rahasia123'
]);
check($r['status'] === 302, 'Login masyarakat User B berhasil');

$r = httpReq('POST', '/login.php', $cookieAdmin, [
    'action' => 'login', 'login_user' => 'admin', 'login_pass' => 'polrestabatang2026'
]);
check($r['status'] === 302 && stripos($r['headers'], 'dashboard_admin.php') !== false, 'Login Admin Satreskrim berhasil');

// Masyarakat tidak boleh akses halaman/API admin
$r = httpReq('GET', '/cetak_bap.php?id=1', $cookieUserA);
check($r['status'] === 403, 'Masyarakat ditolak mengakses cetak_bap.php (403)');

$r = httpReq('GET', '/cetak_surat.php?id=1', $cookieUserA);
check($r['status'] === 403, 'Masyarakat ditolak mengakses cetak_surat.php (403)');

$r = httpReq('POST', '/api.php', $cookieUserA, ['action' => 'admin_update_status', 'id' => 1, 'status' => 'Selesai']);
check($r['status'] === 403, 'Masyarakat ditolak memanggil admin_update_status (403)');

// ------------------------------------------------------------
// 4. Pengujian 3 Jenis Layanan + Persyaratan Bersyarat
// ------------------------------------------------------------
// 4a. STNK kurang berkas wajib -> ditolak
$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserA, [
    'is_ajax' => '1', 'jenis_layanan' => 'STNK',
    'sub_name' => 'Budi Pemohon', 'sub_nik' => '3325010101900001', 'sub_phone' => '081234000001',
    'sub_polsek' => 'Polsek Batang Kota', 'sub_nopol' => 'G 2001 AB', 'sub_brand' => 'Honda Beat',
    'file_polsek' => pdfUpload()
]);
check($r['status'] === 400 && ($r['json']['success'] ?? true) === false, 'Pengajuan STNK kurang dokumen wajib ditolak (400)');

// 4b. STNK ekstensi file salah -> ditolak
$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserA, [
    'is_ajax' => '1', 'jenis_layanan' => 'STNK',
    'sub_name' => 'Budi Pemohon', 'sub_nik' => '3325010101900001', 'sub_phone' => '081234000001',
    'sub_polsek' => 'Polsek Batang Kota', 'sub_nopol' => 'G 2001 AB', 'sub_brand' => 'Honda Beat',
    'file_polsek' => new CURLFile($sampleBad, 'text/plain', 'sample.txt'),
    'file_radio' => pdfUpload(), 'file_bpkb' => pdfUpload(), 'file_ktp' => pdfUpload()
]);
check($r['status'] === 400 && stripos($r['json']['message'] ?? '', 'Format file') !== false, 'Upload file berekstensi terlarang ditolak (400)');

// 4c. STNK lengkap 4 berkas -> sukses
$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserA, [
    'is_ajax' => '1', 'jenis_layanan' => 'STNK',
    'sub_name' => 'Budi Pemohon', 'sub_nik' => '3325010101900001', 'sub_phone' => '081234000001',
    'sub_polsek' => 'Polsek Batang Kota', 'sub_nopol' => 'G 2001 AB', 'sub_brand' => 'Honda Beat',
    'sub_atas_nama_stnk' => 'Budi Pemohon', 'sub_no_rangka' => 'MH1JF111', 'sub_no_mesin' => 'JF11E222',
    'file_polsek' => pdfUpload(), 'file_radio' => pdfUpload(), 'file_bpkb' => pdfUpload(), 'file_ktp' => pdfUpload()
]);
$stnkId = $r['json']['data']['id'] ?? 0;
$stnkCode = $r['json']['data']['nomor_verifikasi'] ?? '';
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true && strpos($stnkCode, 'STNK-') === 0, "Pengajuan STNK lengkap berhasil ({$stnkCode})", $r['body']);

// 4d. BPKB Perorangan lengkap pengajuan awal (TANPA perlu upload BAP!) -> sukses
$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserA, [
    'is_ajax' => '1', 'jenis_layanan' => 'BPKB', 'tipe_pemohon' => 'PERORANGAN', 'is_diwakilkan' => '0',
    'sub_name' => 'Budi Pemohon', 'sub_nik' => '3325010101900001', 'sub_phone' => '081234000001',
    'sub_polsek' => 'SPKT Polresta Batang', 'sub_nopol' => 'G 3001 CD', 'sub_brand' => 'Toyota Avanza',
    'sub_atas_nama_stnk' => 'Budi Pemohon', 'sub_no_rangka' => 'MHK123456', 'sub_no_mesin' => '2NR987654',
    'file_ktp' => pdfUpload(), 'file_laporan_polisi' => pdfUpload(), 'file_stnk' => pdfUpload(),
    'file_pernyataan_materai' => pdfUpload(), 'file_koran' => pdfUpload(),
    'file_bank' => pdfUpload(), 'file_leasing' => pdfUpload(), 'file_cek_fisik' => pdfUpload()
]);
$bpkbId = $r['json']['data']['id'] ?? 0;
$bpkbCode = $r['json']['data']['nomor_verifikasi'] ?? '';
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true && strpos($bpkbCode, 'BPKB-') === 0, "Pengajuan BPKB Perorangan berhasil tanpa terhalang BAP ({$bpkbCode})", $r['body']);

$bpkbDb = $pdoTest->query("SELECT * FROM `pengajuan` WHERE id = " . (int)$bpkbId)->fetch();
check($bpkbDb['jenis_layanan'] === 'BPKB' && !empty($bpkbDb['file_laporan_polisi']) && !empty($bpkbDb['file_cek_fisik']), 'Field jenis_layanan & file upload BPKB tersimpan konsisten di DB');
check(empty($bpkbDb['nomor_bap']) && empty($bpkbDb['bap_recorded_at']), 'Pengajuan BPKB baru tidak mengisi nomor_bap/bap_recorded_at contoh secara otomatis');

// 4e. BPKB Badan Usaha + Diwakilkan kurang dokumen bersyarat -> ditolak
$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserB, [
    'is_ajax' => '1', 'jenis_layanan' => 'BPKB', 'tipe_pemohon' => 'BADAN_USAHA', 'is_diwakilkan' => '1',
    'sub_name' => 'Siti Lainnya', 'sub_nik' => '3325020202920002', 'sub_phone' => '081234000002',
    'sub_polsek' => 'SPKT Polresta Batang', 'sub_nopol' => 'G 3002 EF', 'sub_brand' => 'Mitsubishi Colt',
    'file_ktp' => pdfUpload(), 'file_laporan_polisi' => pdfUpload(), 'file_stnk' => pdfUpload(),
    'file_pernyataan_materai' => pdfUpload(), 'file_koran' => pdfUpload(),
    'file_bank' => pdfUpload(), 'file_leasing' => pdfUpload(), 'file_cek_fisik' => pdfUpload()
]);
check(
    $r['status'] === 400
    && stripos($r['json']['message'] ?? '', 'Badan Usaha') !== false
    && stripos($r['json']['message'] ?? '', 'Surat Kuasa') !== false,
    'BPKB Badan Usaha + Diwakilkan menolak jika NIB/NPWP/Kop & Surat Kuasa belum diunggah'
);

// 4f. BPKB Badan Usaha + Diwakilkan lengkap -> sukses
$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserB, [
    'is_ajax' => '1', 'jenis_layanan' => 'BPKB', 'tipe_pemohon' => 'BADAN_USAHA', 'is_diwakilkan' => '1',
    'sub_name' => 'Siti Lainnya', 'sub_nik' => '3325020202920002', 'sub_phone' => '081234000002',
    'sub_polsek' => 'SPKT Polresta Batang', 'sub_nopol' => 'G 3002 EF', 'sub_brand' => 'Mitsubishi Colt',
    'file_ktp' => pdfUpload(), 'file_identitas_badan' => pdfUpload(), 'file_kuasa' => pdfUpload(),
    'file_laporan_polisi' => pdfUpload(), 'file_stnk' => pdfUpload(),
    'file_pernyataan_materai' => pdfUpload(), 'file_koran' => pdfUpload(),
    'file_bank' => pdfUpload(), 'file_leasing' => pdfUpload(), 'file_cek_fisik' => pdfUpload()
]);
$bpkbBadanId = $r['json']['data']['id'] ?? 0;
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true, 'BPKB Badan Usaha + Diwakilkan lengkap berhasil diajukan', $r['body']);

// 4g. Sertifikat Tanah Diwakilkan + Ahli Waris kurang dokumen bersyarat -> ditolak
$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserB, [
    'is_ajax' => '1', 'jenis_layanan' => 'SERTIFIKAT_TANAH', 'is_diwakilkan' => '1', 'is_ahli_waris' => '1',
    'sub_name' => 'Siti Lainnya', 'sub_nik' => '3325020202920002', 'sub_phone' => '081234000002',
    'sub_polsek' => 'Polsek Subah', 'sub_nomor_sertifikat' => 'SHM 778/Subah',
    'sub_atas_nama_hak' => 'Alm. H. Slamet', 'sub_lokasi_tanah' => 'Desa Subah, Kec. Subah', 'sub_luas_tanah' => '450',
    'file_skpt' => pdfUpload(), 'file_keterangan_desa' => pdfUpload(), 'file_ktp_kk' => pdfUpload(),
    'file_pernyataan_tidak_sengketa' => pdfUpload()
]);
check(
    $r['status'] === 400
    && stripos($r['json']['message'] ?? '', 'Surat Kuasa') !== false
    && stripos($r['json']['message'] ?? '', 'Ahli Waris') !== false
    && stripos($r['json']['message'] ?? '', 'Surat Kematian') !== false,
    'Sertifikat Tanah Diwakilkan + Ahli Waris menolak jika Kuasa, Ahli Waris, & Surat Kematian kosong'
);

// 4h. Sertifikat Tanah Diwakilkan + Ahli Waris lengkap (tanpa 2 opsional) -> sukses
$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserB, [
    'is_ajax' => '1', 'jenis_layanan' => 'SERTIFIKAT_TANAH', 'is_diwakilkan' => '1', 'is_ahli_waris' => '1',
    'sub_name' => 'Siti Lainnya', 'sub_nik' => '3325020202920002', 'sub_phone' => '081234000002',
    'sub_polsek' => 'Polsek Subah', 'sub_nomor_sertifikat' => 'SHM 778/Subah',
    'sub_atas_nama_hak' => 'Alm. H. Slamet', 'sub_lokasi_tanah' => 'Desa Subah, Kec. Subah', 'sub_luas_tanah' => '450',
    'file_skpt' => pdfUpload(), 'file_keterangan_desa' => pdfUpload(), 'file_ktp_kk' => pdfUpload(),
    'file_pernyataan_tidak_sengketa' => pdfUpload(), 'file_kuasa' => pdfUpload(),
    'file_ahli_waris' => pdfUpload(), 'file_kematian' => pdfUpload()
]);
$tanahId = $r['json']['data']['id'] ?? 0;
$tanahCode = $r['json']['data']['nomor_verifikasi'] ?? '';
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true && strpos($tanahCode, 'TANAH-') === 0, "Sertifikat Tanah Diwakilkan + Ahli Waris berhasil ({$tanahCode})", $r['body']);

$tanahDb = $pdoTest->query("SELECT * FROM `pengajuan` WHERE id = " . (int)$tanahId)->fetch();
check($tanahDb['jenis_layanan'] === 'SERTIFIKAT_TANAH' && !empty($tanahDb['file_skpt']) && !empty($tanahDb['file_ahli_waris']) && !empty($tanahDb['file_kematian']), 'Field & file bersyarat Sertifikat Tanah tersimpan konsisten di DB');

// ------------------------------------------------------------
// 5. Pengujian Perbaikan & Unggah Ulang (Cek Kepemilikan)
// ------------------------------------------------------------
// Admin set Perlu Perbaikan tanpa catatan -> ditolak
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_update_status', 'id' => $bpkbId, 'status' => 'Perlu Perbaikan', 'catatan_perbaikan' => ''
]);
check($r['status'] === 400, 'Status Perlu Perbaikan tanpa catatan ditolak (400)');

// Admin set Perlu Perbaikan BPKB (koran=0, lainnya=1) -> sukses
$bpkbPartialCheck = json_encode([
    'ktp' => 1, 'laporan_polisi' => 1, 'stnk' => 1, 'pernyataan_materai' => 1,
    'koran' => 0, 'bank' => 1, 'leasing' => 1, 'cek_fisik' => 1
]);
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_update_status', 'id' => $bpkbId, 'status' => 'Perlu Perbaikan',
    'catatan_perbaikan' => 'Foto iklan koran 3x buram, mohon unggah ulang.',
    'checklist_dokumen' => $bpkbPartialCheck
]);
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true, 'Admin menandai BPKB sebagai Perlu Perbaikan dengan catatan');

// User B mencoba unggah ulang berkas milik User A -> ditolak 403!
$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserB, [
    'is_ajax' => '1', 'action' => 'reupload', 'reupload_code' => $bpkbCode, 'file_koran' => pdfUpload()
]);
check($r['status'] === 403 && ($r['json']['success'] ?? true) === false, 'Unggah ulang oleh akun lain (bukan pemilik) ditolak (403)');

// User A cek track_status -> melihat persyaratan BPKB dinamis & can_reupload = true
$r = httpReq('GET', '/api.php?action=track_status&code=' . urlencode($bpkbCode), $cookieUserA);
check(
    $r['status'] === 200
    && ($r['json']['data']['can_reupload'] ?? false) === true
    && count($r['json']['data']['persyaratan'] ?? []) >= 9,
    'Track status menampilkan daftar persyaratan dinamis BPKB & can_reupload=true bagi pemilik'
);

// User B cek track_status berkas User A -> can_reupload = false
$r = httpReq('GET', '/api.php?action=track_status&code=' . urlencode($bpkbCode), $cookieUserB);
check(($r['json']['data']['can_reupload'] ?? true) === false, 'Track status menetapkan can_reupload=false bagi bukan pemilik');

// User A unggah ulang file_koran -> sukses, status kembali Menunggu Verifikasi
$r = httpReq('POST', '/proses_pengajuan.php', $cookieUserA, [
    'is_ajax' => '1', 'action' => 'reupload', 'reupload_code' => $bpkbCode, 'file_koran' => pdfUpload()
]);
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true, 'Unggah ulang dokumen BPKB oleh pemilik sah berhasil', $r['body']);

$bpkbAfterReup = $pdoTest->query("SELECT * FROM `pengajuan` WHERE id = " . (int)$bpkbId)->fetch();
check($bpkbAfterReup['status_verifikasi'] === 'Menunggu Verifikasi' && empty($bpkbAfterReup['catatan_perbaikan']), 'Setelah unggah ulang, status kembali Menunggu Verifikasi & catatan dibersihkan');

// ------------------------------------------------------------
// 6. Validasi Checklist Wajib, Gate Logic Status, & Bentrok Jadwal BAP
// ------------------------------------------------------------
// STNK tidak boleh diset Terverifikasi / Siap BAP
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_update_status', 'id' => $stnkId, 'status' => 'Terverifikasi / Siap BAP',
    'checklist_dokumen' => json_encode(['polsek'=>1,'radio'=>1,'bpkb'=>1,'ktp'=>1])
]);
check($r['status'] === 400, 'STNK ditolak masuk status Terverifikasi / Siap BAP (400)');

// BPKB checklist wajib tidak lengkap -> ditolak Terverifikasi / Siap BAP
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_update_status', 'id' => $bpkbId, 'status' => 'Terverifikasi / Siap BAP',
    'jadwal_bap' => '2026-12-10T09:00', 'ruang_bap' => 'Ruang Riksa 1 Satreskrim',
    'checklist_dokumen' => $bpkbPartialCheck
]);
check($r['status'] === 400 && stripos($r['json']['message'] ?? '', 'wajib harus diperiksa') !== false, 'Verifikasi BPKB ditolak bila dokumen wajib belum dicentang semua (400)');

// BPKB tidak boleh langsung Selesai sebelum BAP dicatat
$bpkbFullCheck = json_encode([
    'ktp' => 1, 'laporan_polisi' => 1, 'stnk' => 1, 'pernyataan_materai' => 1,
    'koran' => 1, 'bank' => 1, 'leasing' => 1, 'cek_fisik' => 1
]);
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_update_status', 'id' => $bpkbId, 'status' => 'Selesai',
    'checklist_dokumen' => $bpkbFullCheck
]);
check($r['status'] === 400 && stripos($r['json']['message'] ?? '', 'BAP') !== false, 'BPKB ditolak langsung Selesai sebelum keterangan BAP dicatat (400)');

// BPKB Terverifikasi / Siap BAP tanpa jadwal -> ditolak
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_update_status', 'id' => $bpkbId, 'status' => 'Terverifikasi / Siap BAP',
    'jadwal_bap' => '', 'ruang_bap' => 'Ruang Riksa 1 Satreskrim',
    'checklist_dokumen' => $bpkbFullCheck
]);
check($r['status'] === 400, 'Status Siap BAP tanpa waktu jadwal ditolak (400)');

// BPKB Terverifikasi / Siap BAP lengkap + jadwal -> sukses!
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_update_status', 'id' => $bpkbId, 'status' => 'Terverifikasi / Siap BAP',
    'jadwal_bap' => '2026-12-10T09:00', 'ruang_bap' => 'Ruang Riksa 1 Satreskrim',
    'checklist_dokumen' => $bpkbFullCheck
]);
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true, 'Admin memverifikasi BPKB lengkap & menetapkan jadwal BAP');

// Jadwal BAP muncul di akun pemohon (track_status & check_schedule)
$r = httpReq('GET', '/api.php?action=track_status&code=' . urlencode($bpkbCode), $cookieUserA);
check(
    $r['status'] === 200
    && ($r['json']['data']['status'] ?? '') === 'Terverifikasi / Siap BAP'
    && ($r['json']['data']['jadwal_bap'] ?? '') === '2026-12-10 09:00'
    && ($r['json']['data']['ruang_bap'] ?? '') === 'Ruang Riksa 1 Satreskrim',
    'Jadwal & ruang BAP tampil di akun pemohon setelah verifikasi'
);

$r = httpReq('GET', '/api.php?action=check_schedule&code=' . urlencode($bpkbCode), $cookieUserA);
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true && ($r['json']['data']['is_bap'] ?? false) === true, 'Endpoint check_schedule menampilkan jadwal BAP resmi');

// Bentrok jadwal BAP untuk Sertifikat Tanah di ruang yang sama & jarak < 30 menit -> ditolak 409!
$tanahFullCheck = json_encode([
    'skpt' => 1, 'keterangan_desa' => 1, 'ktp_kk' => 1, 'pernyataan_tidak_sengketa' => 1,
    'kuasa' => 1, 'ahli_waris' => 1, 'kematian' => 1
]);
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_update_status', 'id' => $tanahId, 'status' => 'Terverifikasi / Siap BAP',
    'jadwal_bap' => '2026-12-10T09:15', 'ruang_bap' => 'Ruang Riksa 1 Satreskrim',
    'checklist_dokumen' => $tanahFullCheck
]);
check($r['status'] === 409 && stripos($r['json']['message'] ?? '', 'bentrok') !== false, 'Bentrok jadwal BAP (< 30 menit di ruang sama) ditolak (409)');

// Jadwal BAP berbeda (>= 30 menit) -> sukses!
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_update_status', 'id' => $tanahId, 'status' => 'Terverifikasi / Siap BAP',
    'jadwal_bap' => '2026-12-10T10:00', 'ruang_bap' => 'Ruang Riksa 1 Satreskrim',
    'checklist_dokumen' => $tanahFullCheck
]);
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true, 'Penjadwalan BAP Sertifikat Tanah tanpa bentrok berhasil');

// ------------------------------------------------------------
// 7. Pencatatan BAP & Pengujian Cetak BAP (Anti-Dummy & Akses)
// ------------------------------------------------------------
// Cetak BAP sebelum pemeriksaan dicatat -> ditolak 409!
$r = httpReq('GET', "/cetak_bap.php?id={$bpkbId}", $cookieAdmin);
check($r['status'] === 409, 'Cetak BAP ditolak sebelum petugas menyimpan keterangan BAP (409)');

// Simpan BAP untuk berkas yang belum terverifikasi (bpkbBadanId masih Menunggu Verifikasi) -> ditolak 400!
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_save_bap', 'id' => $bpkbBadanId,
    'nomor_bap' => 'BA / 999 / XI / 2026 / Reskrim',
    'bap_kronologi' => 'Kronologi uji', 'bap_status_jaminan' => 'Tidak diagunkan',
    'bap_status_sengketa' => 'Tidak sengketa', 'nama_penyidik' => 'AIPTU TEST'
]);
check($r['status'] === 400, 'Simpan BAP ditolak jika berkas belum diverifikasi lengkap (400)');

// Simpan BAP untuk STNK -> ditolak 400!
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_save_bap', 'id' => $stnkId,
    'nomor_bap' => 'BA / 888 / XI / 2026 / Reskrim',
    'bap_kronologi' => 'Kronologi uji', 'bap_status_jaminan' => 'Tidak diagunkan',
    'bap_status_sengketa' => 'Tidak sengketa', 'nama_penyidik' => 'AIPTU TEST'
]);
check($r['status'] === 400, 'Simpan BAP untuk layanan STNK ditolak (400)');

// Simpan BAP tanpa kronologi -> ditolak 400!
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_save_bap', 'id' => $bpkbId,
    'nomor_bap' => 'BA / 010 / XI / 2026 / Reskrim',
    'bap_kronologi' => '', 'bap_status_jaminan' => 'Tidak diagunkan',
    'bap_status_sengketa' => 'Tidak sengketa', 'nama_penyidik' => 'AIPTU TEST'
]);
check($r['status'] === 400, 'Simpan BAP dengan kronologi kosong ditolak (400)');

// Simpan BAP BPKB dengan keterangan nyata dari petugas (tanpa tanggal lahir untuk uji anti-dummy) -> sukses!
$realKronologi = 'Pada tanggal 2 November 2026 saksi menyadari BPKB Toyota Avanza G 3001 CD tercecer saat pindahan rumah di Desa Kauman Batang.';
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_save_bap', 'id' => $bpkbId,
    'nomor_bap' => 'BA / 010 / XI / 2026 / Reskrim',
    'bap_saksi_nama' => 'Budi Pemohon', 'bap_saksi_nik' => '3325010101900001',
    'bap_saksi_jenis_kelamin' => 'Laki-laki', 'bap_saksi_agama' => 'Islam',
    'bap_saksi_kewarganegaraan' => 'Indonesia', 'bap_saksi_pendidikan' => 'S1 Teknik',
    'bap_saksi_pekerjaan' => 'Wiraswasta', 'bap_saksi_alamat' => 'Ds. Kauman RT 01 RW 02 Batang',
    'bap_waktu_kehilangan' => '2 November 2026', 'bap_tempat_kehilangan' => 'Ds. Kauman Batang',
    'bap_kronologi' => $realKronologi,
    'bap_status_jaminan' => 'Tidak pernah diagunkan di bank maupun leasing manapun.',
    'bap_status_sengketa' => 'Tidak dalam sengketa pidana maupun perdata.',
    'bap_keterangan_tambahan' => 'Bersedia bertanggung jawab sesuai hukum.',
    'nama_penyidik' => 'BRIPKA HENDRA, S.H.', 'pangkat_penyidik' => 'BRIPKA', 'nrp_penyidik' => 'NRP 89010203',
    'bap_penyidik_jabatan' => 'Penyidik Pembantu Satreskrim Polresta Batang',
    'bap_kasat_nama' => 'AKP KASAT UJI, S.I.K.', 'bap_kasat_pangkat_nrp' => 'AKP NRP 85010101'
]);
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true, 'Simpan keterangan BAP BPKB oleh admin berhasil', $r['body']);

$bpkbFinal = $pdoTest->query("SELECT * FROM `pengajuan` WHERE id = " . (int)$bpkbId)->fetch();
check(
    $bpkbFinal['status_verifikasi'] === 'Selesai'
    && $bpkbFinal['jadwal_bap'] === '2026-12-10 09:00'
    && $bpkbFinal['bap_saksi_pendidikan'] === 'S1 Teknik'
    && !empty($bpkbFinal['bap_recorded_at']),
    'Simpan BAP menyimpan seluruh atribut saksi/penyidik & TIDAK menimpa jadwal_bap'
);

// Cetak BAP BPKB oleh Admin -> HTTP 200, kop benar, isi asli, TANPA data contoh!
$r = httpReq('GET', "/cetak_bap.php?id={$bpkbId}", $cookieAdmin);
check($r['status'] === 200, 'Cetak BAP BPKB berhasil diakses Admin (200)');
check(strpos($r['body'], 'SATUAN RESERSE KRIMINAL') !== false && strpos($r['body'], 'SATUAN RESOLUSI KRIMINAL') === false, 'Kop dinas BAP benar (SATUAN RESERSE KRIMINAL, bukan RESOLUSI)');
check(strpos($r['body'], $realKronologi) !== false && strpos($r['body'], 'BA / 010 / XI / 2026 / Reskrim') !== false, 'Hasil cetak BAP memuat kronologi dan nomor BAP asli dari petugas');
check(strpos($r['body'], '15-08-1990') === false && strpos($r['body'], 'KOMPOL NRP 84051289') === false, 'Hasil cetak BAP bebas dari tanggal lahir & NRP contoh/dummy');

// Cetak BAP untuk STNK -> ditolak 400!
$r = httpReq('GET', "/cetak_bap.php?id={$stnkId}", $cookieAdmin);
check($r['status'] === 400, 'Cetak BAP untuk pengajuan STNK ditolak (400)');

// Alur STNK tetap berfungsi penuh: verifikasi 4 checklist -> cetak SKTLK
$r = httpReq('POST', '/api.php', $cookieAdmin, [
    'action' => 'admin_update_status', 'id' => $stnkId, 'status' => 'Diverifikasi/Selesai',
    'jadwal_pengambilan' => 'Jumat, 11 Desember 2026 | 09.00 - 13.00 WIB',
    'checklist_dokumen' => json_encode(['polsek'=>1,'radio'=>1,'bpkb'=>1,'ktp'=>1])
]);
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true, 'Verifikasi STNK dengan 4 checklist lengkap berhasil');

$r = httpReq('GET', "/cetak_surat.php?id={$stnkId}", $cookieAdmin);
check($r['status'] === 200 && strpos($r['body'], 'G 2001 AB') !== false, 'Cetak SKTLK STNK berhasil diakses Admin (200)');

// Uji Survei IKM (kompatibel fb_name & feedback_nama)
$r = httpReq('POST', '/api.php', $cookieAnon, [
    'action' => 'submit_feedback', 'feedback_nama' => 'Warga Batang', 'feedback_rating' => 5, 'feedback_komentar' => 'Pelayanan cepat dan jelas.'
]);
check($r['status'] === 200 && ($r['json']['success'] ?? false) === true, 'Pengiriman feedback IKM berhasil');

// ------------------------------------------------------------
// 8. Bersihkan File Upload Uji, Server, & Drop Database Uji
// ------------------------------------------------------------
$rowsAll = $pdoTest->query("SELECT * FROM `pengajuan`")->fetchAll();
$uploadDir = $rootDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'berkas' . DIRECTORY_SEPARATOR;
foreach ($rowsAll as $rw) {
    foreach ($rw as $col => $val) {
        if (strpos($col, 'file_') === 0 && !empty($val)) {
            @unlink($uploadDir . $val);
        }
    }
}

proc_terminate($serverProc);
proc_close($serverProc);

$pdoRoot->exec("DROP DATABASE IF EXISTS `{$testDb}`");

// Hapus tmp dir
foreach (glob($tmpBase . DIRECTORY_SEPARATOR . 'sessions' . DIRECTORY_SEPARATOR . '*') ?: [] as $f) @unlink($f);
foreach (glob($tmpBase . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . '*') ?: [] as $f) @unlink($f);
foreach (glob($tmpBase . DIRECTORY_SEPARATOR . '*') ?: [] as $f) if (is_file($f)) @unlink($f);
@rmdir($tmpBase . DIRECTORY_SEPARATOR . 'sessions');
@rmdir($tmpBase . DIRECTORY_SEPARATOR . 'uploads');
@rmdir($tmpBase);

echo "\n============================================================\n";
echo "RINGKASAN HASIL UJI: {$passed} LULUS, {$failed} GAGAL (Total: " . ($passed + $failed) . ")\n";
echo "============================================================\n";
exit($failed > 0 ? 1 : 0);
