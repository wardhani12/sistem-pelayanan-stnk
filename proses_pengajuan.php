<?php
/**
 * Handler Pemrosesan Formulir Pengajuan Multi-Layanan & Upload Dokumen
 * SI PELITA 💡 - Satreskrim Polresta Batang
 * Mendukung: Kehilangan STNK, Kehilangan BPKB (Perpol 7/2021), & Kehilangan Sertifikat Tanah
 */
require_once __DIR__ . '/koneksi.php';

// Atur header response jika AJAX
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
          || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false)
          || isset($_POST['is_ajax']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Metode request tidak diizinkan. Gunakan POST.']);
        exit;
    }
    header("Location: index.php");
    exit;
}

$action = $_POST['action'] ?? 'pengajuan_baru';

// ========================================================
// 1. RE-UPLOAD DOKUMEN PERBAIKAN
// ========================================================
if ($action === 'reupload') {
    $code = clean_input($_POST['reupload_code'] ?? '');
    if (empty($code)) {
        echo json_encode(['success' => false, 'message' => 'Nomor verifikasi tidak ditemukan!']);
        exit;
    }

    $stmtCek = $pdo->prepare("SELECT * FROM `pengajuan` WHERE nomor_verifikasi = :code LIMIT 1");
    $stmtCek->execute(['code' => $code]);
    $current = $stmtCek->fetch();
    if (!$current) {
        echo json_encode(['success' => false, 'message' => 'Data pengajuan tidak ditemukan!']);
        exit;
    }

    $uploadDir = __DIR__ . '/uploads/berkas/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
    $updates = [];
    $params = ['code' => $code];

    // Daftar semua kemungkinan field berkas
    $allFileFields = [
        'file_polsek', 'file_radio', 'file_bpkb', 'file_ktp',
        'file_laporan_polisi', 'file_stnk', 'file_pnbp', 'file_pernyataan_materai', 'file_koran', 'file_bank', 'file_leasing', 'file_cek_fisik',
        'file_skpt', 'file_keterangan_desa', 'file_ktp_kk', 'file_pernyataan_tidak_sengketa', 'file_kuasa', 'file_ahli_waris', 'file_kematian', 'file_fc_sertifikat', 'file_pajak'
    ];
    $uploadedCount = 0;

    foreach ($allFileFields as $field) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExts)) {
                $tag = strtoupper(str_replace('file_', '', $field));
                $newFilename = $tag . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $code) . '_' . time() . '.' . $ext;
                $targetFile = $uploadDir . $newFilename;
                if (move_uploaded_file($_FILES[$field]['tmp_name'], $targetFile)) {
                    $updates[] = "`{$field}` = :{$field}";
                    $params[$field] = $newFilename;
                    
                    // Reset checklist STNK jika field lama
                    $checkField = 'check_' . str_replace('file_', '', $field);
                    $checkCols = ['check_polsek', 'check_radio', 'check_bpkb', 'check_ktp'];
                    if (in_array($checkField, $checkCols)) {
                        $updates[] = "`{$checkField}` = 0";
                    }
                    $uploadedCount++;
                }
            }
        }
    }

    if ($uploadedCount === 0) {
        echo json_encode(['success' => false, 'message' => 'Pilih minimal satu file dokumen untuk diunggah ulang! (Format: JPG, PNG, atau PDF)']);
        exit;
    }

    // Kembalikan status ke 'Menunggu Verifikasi' dan bersihkan catatan
    $updates[] = "`status_verifikasi` = 'Menunggu Verifikasi'";
    $sqlUp = "UPDATE `pengajuan` SET " . implode(', ', $updates) . " WHERE `nomor_verifikasi` = :code";
    $stmtUp = $pdo->prepare($sqlUp);
    $stmtUp->execute($params);

    echo json_encode([
        'success' => true,
        'message' => 'Dokumen perbaikan Anda berhasil diunggah! Berkas kini kembali berstatus Menunggu Verifikasi untuk diperiksa petugas Satreskrim.'
    ]);
    exit;
}

// ========================================================
// 2. PENGAJUAN BARU (WAJIB LOGIN SEBAGAI WARGA/USER)
// ========================================================
if (!isset($_SESSION['user_role'])) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Anda harus masuk / login terlebih dahulu untuk mengajukan permohonan surat kehilangan!']);
        exit;
    }
    header("Location: login.php?redirect=submission");
    exit;
}

$jenisLayanan = clean_input($_POST['jenis_layanan'] ?? 'STNK');
if (!in_array($jenisLayanan, ['STNK', 'BPKB', 'SERTIFIKAT_TANAH'])) {
    $jenisLayanan = 'STNK';
}

$nama        = clean_input($_POST['sub_name'] ?? '');
$nik         = clean_input($_POST['sub_nik'] ?? '');
$phone       = clean_input($_POST['sub_phone'] ?? '');
$polsek      = clean_input($_POST['sub_polsek'] ?? '');
$alamat      = clean_input($_POST['sub_alamat'] ?? '');
$pekerjaan   = clean_input($_POST['sub_pekerjaan'] ?? 'Wiraswasta / Karyawan');
$tmpLahir    = clean_input($_POST['sub_tempat_lahir'] ?? 'Batang');
$tglLahir    = !empty($_POST['sub_tanggal_lahir']) ? $_POST['sub_tanggal_lahir'] : null;
$tkp         = clean_input($_POST['sub_tkp'] ?? ('Wilayah Hukum ' . $polsek));

// Data Khusus Ranmor (STNK & BPKB)
$nopol       = strtoupper(clean_input($_POST['sub_nopol'] ?? ''));
$brand       = clean_input($_POST['sub_brand'] ?? '');
$noRangka    = strtoupper(clean_input($_POST['sub_no_rangka'] ?? ''));
$noMesin     = strtoupper(clean_input($_POST['sub_no_mesin'] ?? ''));
$warna       = clean_input($_POST['sub_warna'] ?? '');
$tahun       = clean_input($_POST['sub_tahun'] ?? '');
$atasNama    = clean_input($_POST['sub_atas_nama'] ?? $nama);

// Data Khusus Sertifikat Tanah
$noSertifikat = clean_input($_POST['sub_nomor_sertifikat'] ?? '');
$luasTanah    = clean_input($_POST['sub_luas_tanah'] ?? '');
$lokasiTanah  = clean_input($_POST['sub_lokasi_tanah'] ?? '');
$atasNamaHak  = clean_input($_POST['sub_atas_nama_hak'] ?? $nama);
$statusTanah  = clean_input($_POST['sub_status_tanah'] ?? 'Hak Milik (SHM)');

// Validasi Berdasarkan Jenis Layanan
if (empty($nama) || empty($nik) || empty($phone) || empty($polsek)) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Kolom Identitas Pemohon (Nama, NIK, No. HP, dan Polsek) wajib diisi!']);
        exit;
    }
    header("Location: index.php?tab=submission&error=field_empty");
    exit;
}

if (($jenisLayanan === 'STNK' || $jenisLayanan === 'BPKB') && (empty($nopol) || empty($brand))) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Nomor Polisi dan Merek/Tipe Kendaraan wajib diisi untuk layanan Ranmor!']);
        exit;
    }
    header("Location: index.php?tab=submission&error=field_empty");
    exit;
}

if ($jenisLayanan === 'SERTIFIKAT_TANAH' && (empty($noSertifikat) || empty($lokasiTanah))) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Nomor Sertifikat/SHM dan Letak/Lokasi Tanah wajib diisi untuk layanan Sertifikat Tanah!']);
        exit;
    }
    header("Location: index.php?tab=submission&error=field_empty");
    exit;
}

try {
    // Generate Nomor Verifikasi Unik Otomatis
    $nomorVerifikasi = generateNomorVerifikasi($pdo, $jenisLayanan);
    $nomorTiket = generateNomorTiket($pdo);

    // Proses upload berkas dokumen
    $uploadDir = __DIR__ . '/uploads/berkas/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
    $fileFieldsToUpload = [
        // STNK
        'file_polsek', 'file_radio', 'file_bpkb', 'file_ktp',
        // BPKB
        'file_laporan_polisi', 'file_stnk', 'file_pnbp', 'file_pernyataan_materai', 'file_koran', 'file_bank', 'file_leasing', 'file_cek_fisik',
        // Sertifikat Tanah
        'file_skpt', 'file_keterangan_desa', 'file_ktp_kk', 'file_pernyataan_tidak_sengketa', 'file_kuasa', 'file_ahli_waris', 'file_kematian', 'file_fc_sertifikat', 'file_pajak'
    ];

    $uploadedFiles = [];
    foreach ($fileFieldsToUpload as $fKey) {
        $uploadedFiles[$fKey] = null;
        if (isset($_FILES[$fKey]) && $_FILES[$fKey]['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES[$fKey]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExts)) {
                $tag = strtoupper(str_replace('file_', '', $fKey));
                $filename = $tag . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $nomorVerifikasi) . '_' . time() . '.' . $ext;
                $dest = $uploadDir . $filename;
                if (move_uploaded_file($_FILES[$fKey]['tmp_name'], $dest)) {
                    $uploadedFiles[$fKey] = $filename;
                }
            }
        }
    }

    // Default Penyidik
    $namaPenyidik = 'SUPRIYANTO, S.H.';
    $pangkatPenyidik = 'AIPTU';
    $nrpPenyidik = 'NRP 78100523';

    // Nomor BAP default
    $tahunNow = date('Y');
    $blnRomawi = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'][(int)date('n') - 1];
    $nomorBap = "BAP / " . rand(100, 999) . " / {$blnRomawi} / {$tahunNow} / Reskrim";

    // Simpan ke Database
    $stmt = $pdo->prepare("
        INSERT INTO `pengajuan` 
        (`nomor_verifikasi`, `jenis_layanan`, `nama`, `nik`, `no_hp`, `polsek_pengantar`, 
         `alamat_pemohon`, `pekerjaan`, `tempat_lahir`, `tanggal_lahir`, `tkp_kehilangan`,
         `nopol`, `merek`, `no_rangka`, `no_mesin`, `warna`, `tahun_kendaraan`, `atas_nama_stnk`,
         `nomor_sertifikat`, `luas_tanah`, `lokasi_tanah`, `atas_nama_hak`, `status_tanah`,
         `file_polsek`, `file_radio`, `file_bpkb`, `file_ktp`,
         `file_laporan_polisi`, `file_stnk`, `file_pnbp`, `file_pernyataan_materai`, `file_koran`, `file_bank`, `file_leasing`, `file_cek_fisik`,
         `file_skpt`, `file_keterangan_desa`, `file_ktp_kk`, `file_pernyataan_tidak_sengketa`, `file_kuasa`, `file_ahli_waris`, `file_kematian`, `file_fc_sertifikat`, `file_pajak`,
         `status_verifikasi`, `nomor_tiket`, `nomor_bap`, `nama_penyidik`, `pangkat_penyidik`, `nrp_penyidik`) 
        VALUES 
        (:nomor_verifikasi, :jenis_layanan, :nama, :nik, :no_hp, :polsek_pengantar,
         :alamat_pemohon, :pekerjaan, :tempat_lahir, :tanggal_lahir, :tkp_kehilangan,
         :nopol, :merek, :no_rangka, :no_mesin, :warna, :tahun_kendaraan, :atas_nama_stnk,
         :nomor_sertifikat, :luas_tanah, :lokasi_tanah, :atas_nama_hak, :status_tanah,
         :file_polsek, :file_radio, :file_bpkb, :file_ktp,
         :file_laporan_polisi, :file_stnk, :file_pnbp, :file_pernyataan_materai, :file_koran, :file_bank, :file_leasing, :file_cek_fisik,
         :file_skpt, :file_keterangan_desa, :file_ktp_kk, :file_pernyataan_tidak_sengketa, :file_kuasa, :file_ahli_waris, :file_kematian, :file_fc_sertifikat, :file_pajak,
         'Menunggu Verifikasi', :nomor_tiket, :nomor_bap, :nama_penyidik, :pangkat_penyidik, :nrp_penyidik)
    ");

    $stmt->execute([
        'nomor_verifikasi'               => $nomorVerifikasi,
        'jenis_layanan'                  => $jenisLayanan,
        'nama'                           => $nama,
        'nik'                            => $nik,
        'no_hp'                          => $phone,
        'polsek_pengantar'               => $polsek,
        'alamat_pemohon'                 => $alamat,
        'pekerjaan'                      => $pekerjaan,
        'tempat_lahir'                   => $tmpLahir,
        'tanggal_lahir'                  => $tglLahir,
        'tkp_kehilangan'                 => $tkp,
        'nopol'                          => !empty($nopol) ? $nopol : null,
        'merek'                          => !empty($brand) ? $brand : null,
        'no_rangka'                      => !empty($noRangka) ? $noRangka : null,
        'no_mesin'                       => !empty($noMesin) ? $noMesin : null,
        'warna'                          => !empty($warna) ? $warna : null,
        'tahun_kendaraan'                => !empty($tahun) ? $tahun : null,
        'atas_nama_stnk'                 => !empty($atasNama) ? $atasNama : null,
        'nomor_sertifikat'               => !empty($noSertifikat) ? $noSertifikat : null,
        'luas_tanah'                     => !empty($luasTanah) ? $luasTanah : null,
        'lokasi_tanah'                   => !empty($lokasiTanah) ? $lokasiTanah : null,
        'atas_nama_hak'                  => !empty($atasNamaHak) ? $atasNamaHak : null,
        'status_tanah'                   => !empty($statusTanah) ? $statusTanah : 'Hak Milik (SHM)',
        'file_polsek'                    => $uploadedFiles['file_polsek'],
        'file_radio'                     => $uploadedFiles['file_radio'],
        'file_bpkb'                      => $uploadedFiles['file_bpkb'],
        'file_ktp'                       => $uploadedFiles['file_ktp'],
        'file_laporan_polisi'            => $uploadedFiles['file_laporan_polisi'],
        'file_stnk'                      => $uploadedFiles['file_stnk'],
        'file_pnbp'                      => $uploadedFiles['file_pnbp'],
        'file_pernyataan_materai'        => $uploadedFiles['file_pernyataan_materai'],
        'file_koran'                     => $uploadedFiles['file_koran'],
        'file_bank'                      => $uploadedFiles['file_bank'],
        'file_leasing'                   => $uploadedFiles['file_leasing'],
        'file_cek_fisik'                 => $uploadedFiles['file_cek_fisik'],
        'file_skpt'                      => $uploadedFiles['file_skpt'],
        'file_keterangan_desa'           => $uploadedFiles['file_keterangan_desa'],
        'file_ktp_kk'                    => $uploadedFiles['file_ktp_kk'],
        'file_pernyataan_tidak_sengketa' => $uploadedFiles['file_pernyataan_tidak_sengketa'],
        'file_kuasa'                     => $uploadedFiles['file_kuasa'],
        'file_ahli_waris'                => $uploadedFiles['file_ahli_waris'],
        'file_kematian'                  => $uploadedFiles['file_kematian'],
        'file_fc_sertifikat'             => $uploadedFiles['file_fc_sertifikat'],
        'file_pajak'                     => $uploadedFiles['file_pajak'],
        'nomor_tiket'                    => $nomorTiket,
        'nomor_bap'                      => $nomorBap,
        'nama_penyidik'                  => $namaPenyidik,
        'pangkat_penyidik'               => $pangkatPenyidik,
        'nrp_penyidik'                   => $nrpPenyidik
    ]);

    $lastId = $pdo->lastInsertId();

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'message' => 'Pengajuan permohonan berhasil didaftarkan!',
            'data' => [
                'id'               => $lastId,
                'jenis_layanan'    => $jenisLayanan,
                'nomor_verifikasi' => $nomorVerifikasi,
                'nama'             => $nama,
                'nik'              => $nik,
                'no_hp'            => $phone,
                'polsek'           => $polsek,
                'status'           => 'Menunggu Verifikasi',
                'nomor_tiket'      => $nomorTiket
            ]
        ]);
        exit;
    }

    header("Location: index.php?tab=submission&code=" . urlencode($nomorVerifikasi) . "&status=sukses");
    exit;

} catch (PDOException $e) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
        exit;
    }
    header("Location: index.php?tab=submission&error=db_error");
    exit;
}
