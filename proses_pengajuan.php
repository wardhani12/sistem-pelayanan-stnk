<?php
/**
 * Handler Pemrosesan Formulir Pengajuan Multi-Layanan & Unggah Ulang Dokumen
 * SI PELITA 💡 - Satreskrim Polresta Batang
 * Mendukung: Kehilangan STNK, Kehilangan BPKB (Perpol 7/2021), & Kehilangan Sertifikat Tanah
 */
require_once __DIR__ . '/koneksi.php';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
          || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false)
          || isset($_POST['is_ajax']);

function respondPengajuan($isAjax, $success, $message, $extra = [], $httpCode = 200, $redirectUrl = 'index.php') {
    if ($isAjax) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
        exit;
    }
    header("Location: {$redirectUrl}");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respondPengajuan($isAjax, false, 'Metode request tidak diizinkan. Gunakan POST.', [], 405, 'index.php');
}

$action = $_POST['action'] ?? 'pengajuan_baru';
$allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
$maxFileSize = 3 * 1024 * 1024; // 3MB
$uploadDir = __DIR__ . '/uploads/berkas/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}

// ========================================================
// 1. RE-UPLOAD DOKUMEN PERBAIKAN (WAJIB LOGIN & PEMILIK SAH)
// ========================================================
if ($action === 'reupload') {
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['user_role'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Anda harus login terlebih dahulu untuk mengunggah ulang dokumen perbaikan!']);
        exit;
    }

    $code = clean_input($_POST['reupload_code'] ?? '');
    if (empty($code)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nomor verifikasi tidak ditemukan!']);
        exit;
    }

    $stmtCek = $pdo->prepare("SELECT * FROM `pengajuan` WHERE nomor_verifikasi = :code LIMIT 1");
    $stmtCek->execute(['code' => $code]);
    $current = $stmtCek->fetch();
    if (!$current) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Data pengajuan tidak ditemukan!']);
        exit;
    }

    // Validasi kepemilikan pengajuan (hanya pemilik sah atau admin)
    if (!isPengajuanOwnedByCurrentUser($current)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Akses ditolak! Anda hanya dapat mengunggah ulang dokumen untuk permohonan milik akun Anda sendiri.']);
        exit;
    }

    // Hanya boleh unggah ulang jika status sedang Perlu Perbaikan
    if ($current['status_verifikasi'] !== 'Perlu Perbaikan') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Unggah ulang hanya tersedia untuk permohonan berstatus "Perlu Perbaikan". Status saat ini: ' . $current['status_verifikasi']]);
        exit;
    }

    $jenisCurrent = $current['jenis_layanan'] ?? 'STNK';
    $docsConfig = getPersyaratanLayanan($jenisCurrent, $current);
    $serviceFileFields = array_column($docsConfig, 'id');
    $fieldToKey = [];
    foreach ($docsConfig as $d) {
        $fieldToKey[$d['id']] = $d['key'];
    }

    // Validasi file yang diunggah sebelum disimpan
    $filesToMove = [];
    foreach ($serviceFileFields as $field) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => "Gagal mengunggah berkas {$field} (kode error: {$_FILES[$field]['error']})."]);
                exit;
            }
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts, true)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => "Format berkas {$field} tidak didukung. Gunakan JPG, PNG, atau PDF."]);
                exit;
            }
            if ($_FILES[$field]['size'] > $maxFileSize) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => "Ukuran berkas {$field} melebihi batas maksimal 3MB."]);
                exit;
            }
            $filesToMove[$field] = $ext;
        }
    }

    if (empty($filesToMove)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Pilih minimal satu file dokumen sesuai jenis layanan untuk diunggah ulang! (Format: JPG, PNG, atau PDF)']);
        exit;
    }

    $checklist = decodeChecklistDokumen($current);
    $updates = [];
    $params = ['code' => $code];
    $uploadedCount = 0;

    foreach ($filesToMove as $field => $ext) {
        $tag = strtoupper(str_replace('file_', '', $field));
        $newFilename = $tag . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $code) . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
        $targetFile = $uploadDir . $newFilename;
        if (move_uploaded_file($_FILES[$field]['tmp_name'], $targetFile)) {
            $updates[] = "`{$field}` = :{$field}";
            $params[$field] = $newFilename;

            // Reset status checklist khusus item yang baru diunggah ulang
            $docKey = $fieldToKey[$field] ?? str_replace('file_', '', $field);
            $checklist[$docKey] = 0;

            $checkField = 'check_' . $docKey;
            if (in_array($checkField, ['check_polsek', 'check_radio', 'check_bpkb', 'check_ktp'], true)) {
                $updates[] = "`{$checkField}` = 0";
            }
            $uploadedCount++;
        }
    }

    if ($uploadedCount === 0) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan berkas yang diunggah ke server.']);
        exit;
    }

    $updates[] = "`checklist_dokumen` = :checklist_dokumen";
    $params['checklist_dokumen'] = json_encode($checklist);
    $updates[] = "`status_verifikasi` = 'Menunggu Verifikasi'";
    $updates[] = "`catatan_perbaikan` = NULL";

    $sqlUp = "UPDATE `pengajuan` SET " . implode(', ', $updates) . " WHERE `nomor_verifikasi` = :code";
    $stmtUp = $pdo->prepare($sqlUp);
    $stmtUp->execute($params);

    echo json_encode([
        'success' => true,
        'message' => 'Dokumen perbaikan Anda berhasil diunggah! Berkas kini kembali berstatus Menunggu Verifikasi untuk diperiksa petugas Satreskrim.',
        'uploaded_count' => $uploadedCount
    ]);
    exit;
}

// ========================================================
// 2. PENGAJUAN BARU (WAJIB LOGIN)
// ========================================================
if (!isset($_SESSION['user_role'])) {
    respondPengajuan(
        $isAjax,
        false,
        'Anda harus masuk / login terlebih dahulu untuk mengajukan permohonan surat kehilangan!',
        [],
        401,
        'login.php?redirect=submission'
    );
}

// Satukan nama field jenis layanan (utamakan `jenis_layanan`, tetap terima `sub_jenis_layanan`)
$rawJenis = clean_input($_POST['jenis_layanan'] ?? $_POST['sub_jenis_layanan'] ?? '');
if ($rawJenis === '') {
    $rawJenis = 'STNK';
}
if (!in_array($rawJenis, ['STNK', 'BPKB', 'SERTIFIKAT_TANAH'], true)) {
    respondPengajuan($isAjax, false, 'Jenis layanan tidak valid! Pilih STNK, BPKB, atau Sertifikat Tanah.', [], 400, 'index.php?tab=submission&error=invalid_service');
}
$jenisLayanan = $rawJenis;

// Kondisi Pemohon (Persyaratan Bersyarat)
$tipePemohon = strtoupper(clean_input($_POST['tipe_pemohon'] ?? 'PERORANGAN'));
if (!in_array($tipePemohon, ['PERORANGAN', 'BADAN_USAHA', 'INSTANSI'], true)) {
    $tipePemohon = 'PERORANGAN';
}
$isDiwakilkan = (!empty($_POST['is_diwakilkan']) && $_POST['is_diwakilkan'] !== '0') ? 1 : 0;
$isAhliWaris  = ($jenisLayanan === 'SERTIFIKAT_TANAH' && !empty($_POST['is_ahli_waris']) && $_POST['is_ahli_waris'] !== '0') ? 1 : 0;

// Identitas Pemohon (tanpa pengisian otomatis data contoh)
$nama      = clean_input($_POST['sub_name'] ?? '');
$nik       = clean_input($_POST['sub_nik'] ?? '');
$phone     = clean_input($_POST['sub_phone'] ?? '');
$polsek    = clean_input($_POST['sub_polsek'] ?? '');
$alamat    = clean_input($_POST['sub_alamat'] ?? '');
$pekerjaan = clean_input($_POST['sub_pekerjaan'] ?? '');
$tmpLahir  = clean_input($_POST['sub_tempat_lahir'] ?? '');
$tglLahir  = !empty($_POST['sub_tanggal_lahir']) ? clean_input($_POST['sub_tanggal_lahir']) : null;
$tkp       = clean_input($_POST['sub_tkp'] ?? '');

// Data Khusus Ranmor (STNK & BPKB)
$nopol    = strtoupper(clean_input($_POST['sub_nopol'] ?? ''));
$brand    = clean_input($_POST['sub_brand'] ?? '');
$noRangka = strtoupper(clean_input($_POST['sub_no_rangka'] ?? ''));
$noMesin  = strtoupper(clean_input($_POST['sub_no_mesin'] ?? ''));
$warna    = clean_input($_POST['sub_warna'] ?? '');
$tahun    = clean_input($_POST['sub_tahun'] ?? '');
$atasNama = clean_input($_POST['sub_atas_nama_stnk'] ?? $_POST['sub_atas_nama'] ?? '');

// Data Khusus Sertifikat Tanah
$noSertifikat = clean_input($_POST['sub_nomor_sertifikat'] ?? '');
$luasTanah    = clean_input($_POST['sub_luas_tanah'] ?? '');
$lokasiTanah  = clean_input($_POST['sub_lokasi_tanah'] ?? '');
$atasNamaHak  = clean_input($_POST['sub_atas_nama_hak'] ?? '');
$statusTanah  = clean_input($_POST['sub_status_tanah'] ?? 'Hak Milik (SHM)');

// Validasi Identitas Wajib
if (empty($nama) || empty($nik) || empty($phone) || empty($polsek)) {
    respondPengajuan($isAjax, false, 'Kolom Identitas Pemohon (Nama, NIK, No. HP, dan Polsek) wajib diisi!', [], 400, 'index.php?tab=submission&error=field_empty');
}

if (($jenisLayanan === 'STNK' || $jenisLayanan === 'BPKB') && (empty($nopol) || empty($brand))) {
    respondPengajuan($isAjax, false, 'Nomor Polisi dan Merek/Tipe Kendaraan wajib diisi untuk layanan STNK / BPKB!', [], 400, 'index.php?tab=submission&error=field_empty');
}

if ($jenisLayanan === 'SERTIFIKAT_TANAH' && (empty($noSertifikat) || empty($atasNamaHak) || empty($lokasiTanah))) {
    respondPengajuan($isAjax, false, 'Nomor Sertifikat, Atas Nama Pemegang Hak, dan Letak/Lokasi Tanah wajib diisi untuk layanan Sertifikat Tanah!', [], 400, 'index.php?tab=submission&error=field_empty');
}

// Validasi Dokumen Persyaratan Sesuai Jenis Layanan & Kondisi Pemohon (Single Source of Truth)
$serviceDocs = getPersyaratanLayanan($jenisLayanan, [
    'tipe_pemohon'  => $tipePemohon,
    'is_diwakilkan' => $isDiwakilkan,
    'is_ahli_waris' => $isAhliWaris
]);

$missingDocs = [];
$validUploads = [];

foreach ($serviceDocs as $doc) {
    $fKey = $doc['id'];
    $hasUpload = isset($_FILES[$fKey]) && $_FILES[$fKey]['error'] !== UPLOAD_ERR_NO_FILE;

    if ($hasUpload) {
        if ($_FILES[$fKey]['error'] !== UPLOAD_ERR_OK) {
            respondPengajuan($isAjax, false, "Gagal mengunggah dokumen '{$doc['label']}' (kode error: {$_FILES[$fKey]['error']}).", [], 400, 'index.php?tab=submission&error=upload_error');
        }
        $ext = strtolower(pathinfo($_FILES[$fKey]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            respondPengajuan($isAjax, false, "Format file untuk '{$doc['label']}' tidak valid. Gunakan JPG, PNG, atau PDF.", [], 400, 'index.php?tab=submission&error=invalid_ext');
        }
        if ($_FILES[$fKey]['size'] > $maxFileSize) {
            respondPengajuan($isAjax, false, "Ukuran file untuk '{$doc['label']}' melebihi batas maksimal 3MB.", [], 400, 'index.php?tab=submission&error=file_too_large');
        }
        $validUploads[$fKey] = $ext;
    } elseif (!empty($doc['wajib'])) {
        $missingDocs[] = $doc['label'];
    }
}

if (!empty($missingDocs)) {
    respondPengajuan(
        $isAjax,
        false,
        'Dokumen persyaratan wajib belum lengkap: ' . implode('; ', $missingDocs) . '.',
        ['missing_documents' => $missingDocs],
        400,
        'index.php?tab=submission&error=missing_docs'
    );
}

try {
    $nomorVerifikasi = generateNomorVerifikasi($pdo, $jenisLayanan);
    $nomorTiket = generateNomorTiket($pdo);

    $allAllowedFields = getAllAllowedFileFields();
    $uploadedFiles = array_fill_keys($allAllowedFields, null);

    foreach ($validUploads as $fKey => $ext) {
        $tag = strtoupper(str_replace('file_', '', $fKey));
        $filename = $tag . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $nomorVerifikasi) . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
        $dest = $uploadDir . $filename;
        if (!move_uploaded_file($_FILES[$fKey]['tmp_name'], $dest)) {
            respondPengajuan($isAjax, false, "Gagal menyimpan file '{$fKey}' ke direktori unggahan.", [], 500, 'index.php?tab=submission&error=move_failed');
        }
        $uploadedFiles[$fKey] = $filename;
    }

    // Inisialisasi checklist awal = 0 untuk seluruh dokumen layanan
    $initialChecklist = [];
    foreach ($serviceDocs as $doc) {
        $initialChecklist[$doc['key']] = 0;
    }

    $userId = ($_SESSION['user_role'] === 'masyarakat' && !empty($_SESSION['user_id']))
        ? (int)$_SESSION['user_id']
        : null;

    $stmt = $pdo->prepare("
        INSERT INTO `pengajuan`
        (`user_id`, `nomor_verifikasi`, `jenis_layanan`, `tipe_pemohon`, `is_diwakilkan`, `is_ahli_waris`,
         `nama`, `nik`, `no_hp`, `polsek_pengantar`,
         `alamat_pemohon`, `pekerjaan`, `tempat_lahir`, `tanggal_lahir`, `tkp_kehilangan`,
         `nopol`, `merek`, `no_rangka`, `no_mesin`, `warna`, `tahun_kendaraan`, `atas_nama_stnk`,
         `nomor_sertifikat`, `luas_tanah`, `lokasi_tanah`, `atas_nama_hak`, `status_tanah`,
         `file_polsek`, `file_radio`, `file_bpkb`, `file_ktp`, `file_identitas_badan`,
         `file_laporan_polisi`, `file_stnk`, `file_pnbp`, `file_pernyataan_materai`, `file_koran`, `file_bank`, `file_leasing`, `file_cek_fisik`,
         `file_skpt`, `file_keterangan_desa`, `file_ktp_kk`, `file_pernyataan_tidak_sengketa`, `file_kuasa`, `file_ahli_waris`, `file_kematian`, `file_fc_sertifikat`, `file_pajak`,
         `checklist_dokumen`, `status_verifikasi`, `nomor_tiket`)
        VALUES
        (:user_id, :nomor_verifikasi, :jenis_layanan, :tipe_pemohon, :is_diwakilkan, :is_ahli_waris,
         :nama, :nik, :no_hp, :polsek_pengantar,
         :alamat_pemohon, :pekerjaan, :tempat_lahir, :tanggal_lahir, :tkp_kehilangan,
         :nopol, :merek, :no_rangka, :no_mesin, :warna, :tahun_kendaraan, :atas_nama_stnk,
         :nomor_sertifikat, :luas_tanah, :lokasi_tanah, :atas_nama_hak, :status_tanah,
         :file_polsek, :file_radio, :file_bpkb, :file_ktp, :file_identitas_badan,
         :file_laporan_polisi, :file_stnk, :file_pnbp, :file_pernyataan_materai, :file_koran, :file_bank, :file_leasing, :file_cek_fisik,
         :file_skpt, :file_keterangan_desa, :file_ktp_kk, :file_pernyataan_tidak_sengketa, :file_kuasa, :file_ahli_waris, :file_kematian, :file_fc_sertifikat, :file_pajak,
         :checklist_dokumen, 'Menunggu Verifikasi', :nomor_tiket)
    ");

    $stmt->execute([
        'user_id'                        => $userId,
        'nomor_verifikasi'               => $nomorVerifikasi,
        'jenis_layanan'                  => $jenisLayanan,
        'tipe_pemohon'                   => $tipePemohon,
        'is_diwakilkan'                  => $isDiwakilkan,
        'is_ahli_waris'                  => $isAhliWaris,
        'nama'                           => $nama,
        'nik'                            => $nik,
        'no_hp'                          => $phone,
        'polsek_pengantar'               => $polsek,
        'alamat_pemohon'                 => $alamat !== '' ? $alamat : null,
        'pekerjaan'                      => $pekerjaan !== '' ? $pekerjaan : null,
        'tempat_lahir'                   => $tmpLahir !== '' ? $tmpLahir : null,
        'tanggal_lahir'                  => $tglLahir,
        'tkp_kehilangan'                 => $tkp !== '' ? $tkp : null,
        'nopol'                          => $nopol !== '' ? $nopol : null,
        'merek'                          => $brand !== '' ? $brand : null,
        'no_rangka'                      => $noRangka !== '' ? $noRangka : null,
        'no_mesin'                       => $noMesin !== '' ? $noMesin : null,
        'warna'                          => $warna !== '' ? $warna : null,
        'tahun_kendaraan'                => $tahun !== '' ? $tahun : null,
        'atas_nama_stnk'                 => $atasNama !== '' ? $atasNama : null,
        'nomor_sertifikat'               => $noSertifikat !== '' ? $noSertifikat : null,
        'luas_tanah'                     => $luasTanah !== '' ? $luasTanah : null,
        'lokasi_tanah'                   => $lokasiTanah !== '' ? $lokasiTanah : null,
        'atas_nama_hak'                  => $atasNamaHak !== '' ? $atasNamaHak : null,
        'status_tanah'                   => $jenisLayanan === 'SERTIFIKAT_TANAH' ? $statusTanah : null,
        'file_polsek'                    => $uploadedFiles['file_polsek'],
        'file_radio'                     => $uploadedFiles['file_radio'],
        'file_bpkb'                      => $uploadedFiles['file_bpkb'],
        'file_ktp'                       => $uploadedFiles['file_ktp'],
        'file_identitas_badan'           => $uploadedFiles['file_identitas_badan'],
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
        'checklist_dokumen'              => json_encode($initialChecklist),
        'nomor_tiket'                    => $nomorTiket
    ]);

    $lastId = (int)$pdo->lastInsertId();

    respondPengajuan(
        $isAjax,
        true,
        'Pengajuan permohonan berhasil didaftarkan!',
        [
            'data' => [
                'id'               => $lastId,
                'jenis_layanan'    => $jenisLayanan,
                'tipe_pemohon'     => $tipePemohon,
                'is_diwakilkan'    => $isDiwakilkan,
                'is_ahli_waris'    => $isAhliWaris,
                'nomor_verifikasi' => $nomorVerifikasi,
                'nama'             => $nama,
                'nik'              => $nik,
                'no_hp'            => $phone,
                'polsek'           => $polsek,
                'status'           => 'Menunggu Verifikasi',
                'nomor_tiket'      => $nomorTiket
            ]
        ],
        200,
        "index.php?tab=submission&code=" . urlencode($nomorVerifikasi) . "&status=sukses"
    );
} catch (PDOException $e) {
    respondPengajuan($isAjax, false, 'Terjadi kesalahan sistem: ' . $e->getMessage(), [], 500, 'index.php?tab=submission&error=db_error');
}
