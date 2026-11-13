<?php
/**
 * Handler Pemrosesan Formulir Pengajuan Kehilangan STNK & Upload Dokumen
 * Sistem Pelayanan Surat Kehilangan STNK - Satreskrim Polresta Batang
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

// Cek apakah aksi adalah UPLOAD ULANG DOKUMEN PERBAIKAN
$action = $_POST['action'] ?? 'pengajuan_baru';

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

    $fileFields = ['file_polsek', 'file_radio', 'file_bpkb', 'file_ktp'];
    $uploadedCount = 0;

    foreach ($fileFields as $field) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExts)) {
                $newFilename = strtoupper(str_replace('file_', '', $field)) . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $code) . '_' . time() . '.' . $ext;
                $targetFile = $uploadDir . $newFilename;
                if (move_uploaded_file($_FILES[$field]['tmp_name'], $targetFile)) {
                    $updates[] = "`{$field}` = :{$field}";
                    $params[$field] = $newFilename;
                    // Reset checklist verifikasi untuk dokumen yang diunggah ulang
                    $checkField = 'check_' . str_replace('file_', '', $field);
                    $updates[] = "`{$checkField}` = 0";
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

// ----------------------------------------------------
// PENGAJUAN BARU DENGAN UPLOAD DOKUMEN (WAJIB LOGIN)
// ----------------------------------------------------
if (!isset($_SESSION['user_role'])) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Anda harus masuk / login terlebih dahulu untuk mengajukan permohonan surat kehilangan!']);
        exit;
    }
    header("Location: login.php?redirect=submission");
    exit;
}

$nama   = clean_input($_POST['sub_name'] ?? '');
$nik    = clean_input($_POST['sub_nik'] ?? '');
$phone  = clean_input($_POST['sub_phone'] ?? '');
$nopol  = strtoupper(clean_input($_POST['sub_nopol'] ?? ''));
$brand  = clean_input($_POST['sub_brand'] ?? '');
$polsek = clean_input($_POST['sub_polsek'] ?? '');

// Validasi data teks
if (empty($nama) || empty($nik) || empty($phone) || empty($nopol) || empty($brand) || empty($polsek)) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Semua kolom bertanda bintang (*) wajib diisi!']);
        exit;
    }
    header("Location: index.php?tab=submission&error=field_empty");
    exit;
}

try {
    // Generate Nomor Verifikasi & Nomor Tiket Unik Otomatis
    $nomorVerifikasi = generateNomorVerifikasi($pdo);
    $nomorTiket = generateNomorTiket($pdo);

    // Proses upload berkas dokumen (jika ada)
    $uploadDir = __DIR__ . '/uploads/berkas/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
    $uploadedFiles = [
        'file_polsek' => null,
        'file_radio'  => null,
        'file_bpkb'   => null,
        'file_ktp'    => null
    ];

    foreach ($uploadedFiles as $key => $val) {
        if (isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES[$key]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExts)) {
                $filename = strtoupper(str_replace('file_', '', $key)) . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $nomorVerifikasi) . '_' . time() . '.' . $ext;
                $dest = $uploadDir . $filename;
                if (move_uploaded_file($_FILES[$key]['tmp_name'], $dest)) {
                    $uploadedFiles[$key] = $filename;
                }
            }
        }
    }

    // Simpan ke Database
    $stmt = $pdo->prepare("
        INSERT INTO `pengajuan` 
        (`nomor_verifikasi`, `nama`, `nik`, `no_hp`, `nopol`, `merek`, `polsek_pengantar`, 
         `file_polsek`, `file_radio`, `file_bpkb`, `file_ktp`, 
         `status_verifikasi`, `nomor_tiket`) 
        VALUES 
        (:nomor_verifikasi, :nama, :nik, :no_hp, :nopol, :merek, :polsek_pengantar, 
         :file_polsek, :file_radio, :file_bpkb, :file_ktp, 
         'Menunggu Verifikasi', :nomor_tiket)
    ");

    $stmt->execute([
        'nomor_verifikasi' => $nomorVerifikasi,
        'nama'             => $nama,
        'nik'              => $nik,
        'no_hp'            => $phone,
        'nopol'            => $nopol,
        'merek'            => $brand,
        'polsek_pengantar' => $polsek,
        'file_polsek'      => $uploadedFiles['file_polsek'],
        'file_radio'       => $uploadedFiles['file_radio'],
        'file_bpkb'        => $uploadedFiles['file_bpkb'],
        'file_ktp'         => $uploadedFiles['file_ktp'],
        'nomor_tiket'      => $nomorTiket
    ]);

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'message' => 'Pengajuan permohonan berhasil didaftarkan!',
            'data' => [
                'nomor_verifikasi' => $nomorVerifikasi,
                'nama'             => $nama,
                'nik'              => $nik,
                'no_hp'            => $phone,
                'nopol'            => $nopol,
                'merek'            => $brand,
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
