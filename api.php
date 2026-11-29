<?php
/**
 * REST API Endpoint untuk Transaksi AJAX Frontend & Admin
 * SI PELITA 💡 - Satreskrim Polresta Batang
 * Mendukung Multi-Layanan: STNK, BPKB (Perpol 7/2021), dan Sertifikat Tanah
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/koneksi.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // ==========================================
    // 1. Lacak Status Berkas (Publik / Frontend)
    // ==========================================
    case 'track_status':
        $code = clean_input($_GET['code'] ?? $_POST['code'] ?? '');
        if (empty($code)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nomor verifikasi wajib diisi!']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM `pengajuan` WHERE nomor_verifikasi = :code LIMIT 1");
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();

        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Nomor verifikasi tidak ditemukan dalam database!']);
            exit;
        }

        $jenis = $row['jenis_layanan'] ?? 'STNK';
        $checklist = decodeChecklistDokumen($row);
        $docsConfig = getPersyaratanLayanan($jenis, $row);
        $persyaratanStatus = [];
        foreach ($docsConfig as $doc) {
            $persyaratanStatus[] = [
                'id'        => $doc['id'],
                'key'       => $doc['key'],
                'label'     => $doc['label'],
                'wajib'     => (bool)$doc['wajib'],
                'bersyarat' => $doc['bersyarat'],
                'uploaded'  => !empty($row[$doc['id']]),
                'filename'  => $row[$doc['id']] ?? null,
                'valid'     => !empty($checklist[$doc['key']])
            ];
        }

        $isOwner = isPengajuanOwnedByCurrentUser($row);

        echo json_encode([
            'success' => true,
            'data' => [
                'id'                 => (int)$row['id'],
                'jenis_layanan'      => $jenis,
                'is_bap_service'     => isBapService($jenis),
                'tipe_pemohon'       => $row['tipe_pemohon'] ?? 'PERORANGAN',
                'is_diwakilkan'      => (int)($row['is_diwakilkan'] ?? 0),
                'is_ahli_waris'      => (int)($row['is_ahli_waris'] ?? 0),
                'nomor_verifikasi'   => $row['nomor_verifikasi'],
                'nama'               => $row['nama'],
                'nik'                => $row['nik'],
                'no_hp'              => $row['no_hp'],
                'polsek'             => $row['polsek_pengantar'],
                'alamat_pemohon'     => $row['alamat_pemohon'] ?? '',
                'pekerjaan'          => $row['pekerjaan'] ?? '',

                // Ranmor
                'nopol'              => $row['nopol'] ?? '-',
                'merek'              => $row['merek'] ?? '-',
                'no_rangka'          => $row['no_rangka'] ?? '-',
                'no_mesin'           => $row['no_mesin'] ?? '-',
                'warna'              => $row['warna'] ?? '-',
                'tahun_kendaraan'    => $row['tahun_kendaraan'] ?? '-',
                'atas_nama_stnk'     => $row['atas_nama_stnk'] ?? $row['nama'],

                // Tanah
                'nomor_sertifikat'   => $row['nomor_sertifikat'] ?? '-',
                'luas_tanah'         => $row['luas_tanah'] ?? '-',
                'lokasi_tanah'       => $row['lokasi_tanah'] ?? '-',
                'atas_nama_hak'      => $row['atas_nama_hak'] ?? $row['nama'],
                'status_tanah'       => $row['status_tanah'] ?? 'Hak Milik (SHM)',

                // Legacy STNK checklist keys
                'check_polsek'       => (int)($checklist['polsek'] ?? 0),
                'check_radio'        => (int)($checklist['radio'] ?? 0),
                'check_bpkb'         => (int)($checklist['bpkb'] ?? 0),
                'check_ktp'          => (int)($checklist['ktp'] ?? 0),

                // Daftar dokumen & checklist dinamis (Single Source of Truth)
                'checklist_dokumen'  => $checklist,
                'persyaratan'        => $persyaratanStatus,
                'is_owner'           => $isOwner,
                'can_reupload'       => ($isOwner && $row['status_verifikasi'] === 'Perlu Perbaikan'),

                // Status & Jadwal
                'status'             => $row['status_verifikasi'],
                'catatan_perbaikan'  => $row['catatan_perbaikan'],
                'jadwal_pengambilan' => $row['jadwal_pengambilan'],
                'jadwal_bap'         => $row['jadwal_bap'],
                'jadwal_bap_formatted' => !empty($row['jadwal_bap']) ? formatTanggalIndo($row['jadwal_bap']) : null,
                'ruang_bap'          => $row['ruang_bap'] ?? 'Ruang Pemeriksaan Satreskrim Polresta Batang',
                'nomor_bap'          => $row['nomor_bap'] ?? null,
                'is_bap_recorded'    => isBapRecorded($row),
                'nomor_tiket'        => $row['nomor_tiket'] ?? ('TKT-BATANG-' . str_pad($row['id'], 3, '0', STR_PAD_LEFT)),
                'created_at'         => formatTanggalIndo($row['created_at'])
            ]
        ]);
        break;

    // ==========================================
    // 2. Cek Jadwal & Tiket Otomatis (Publik)
    // ==========================================
    case 'check_schedule':
        $code = clean_input($_GET['code'] ?? $_POST['code'] ?? '');
        if (empty($code)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nomor verifikasi wajib diisi!']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM `pengajuan` WHERE nomor_verifikasi = :code LIMIT 1");
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();

        if (!$row) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Nomor verifikasi tidak ditemukan dalam sistem.']);
            exit;
        }

        if ($row['status_verifikasi'] === 'Menunggu Verifikasi') {
            echo json_encode([
                'success' => false,
                'status_type' => 'PENDING',
                'message' => 'Berkas Anda masih dalam antrian verifikasi penyidik Satreskrim. Mohon tunggu hingga dokumen Anda selesai diperiksa.'
            ]);
            exit;
        }

        if ($row['status_verifikasi'] === 'Perlu Perbaikan') {
            echo json_encode([
                'success' => false,
                'status_type' => 'PERLU_PERBAIKAN',
                'message' => 'Berkas Anda berstatus "Perlu Perbaikan": ' . ($row['catatan_perbaikan'] ?: 'Ada dokumen yang kurang lengkap/salah. Silakan unggah perbaikan berkas.')
            ]);
            exit;
        }

        $jenis = $row['jenis_layanan'] ?? 'STNK';
        $isBapStatus = ($row['status_verifikasi'] === 'Terverifikasi / Siap BAP');
        $jadwal = $isBapStatus
            ? (!empty($row['jadwal_bap']) ? formatTanggalIndo($row['jadwal_bap']) : 'Belum ditetapkan admin')
            : ($row['jadwal_pengambilan'] ?: (!empty($row['jadwal_bap']) ? formatTanggalIndo($row['jadwal_bap']) : 'Senin s/d Jumat (Jam Pelayanan 09.00 - 13.00 WIB)'));
        $nomorTiket = $row['nomor_tiket'] ?: ('TKT-BATANG-' . str_pad($row['id'], 3, '0', STR_PAD_LEFT));

        echo json_encode([
            'success' => true,
            'data' => [
                'nama'             => $row['nama'],
                'nopol'            => ($jenis === 'SERTIFIKAT_TANAH') ? ($row['nomor_sertifikat'] ?: '-') : ($row['nopol'] ?: '-'),
                'jenis_layanan'    => $jenis,
                'is_bap'           => $isBapStatus,
                'jadwal'           => $jadwal,
                'jadwal_bap'       => $row['jadwal_bap'],
                'status'           => $row['status_verifikasi'],
                'ruang_bap'        => $row['ruang_bap'] ?? 'Ruang Pemeriksaan Satreskrim Polresta Batang',
                'nomor_tiket'      => $nomorTiket,
                'nomor_verifikasi' => $row['nomor_verifikasi']
            ]
        ]);
        break;

    // ==========================================
    // 3. Simpan Feedback / Survei IKM (Publik)
    // ==========================================
    case 'submit_feedback':
        $nama     = clean_input($_POST['feedback_nama'] ?? $_POST['fb_name'] ?? '');
        $rating   = (int)($_POST['feedback_rating'] ?? $_POST['fb_rating'] ?? 5);
        $komentar = clean_input($_POST['feedback_komentar'] ?? $_POST['fb_comment'] ?? '');

        if (empty($nama) || empty($komentar)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Nama dan ulasan survei wajib diisi!']);
            exit;
        }

        if ($rating < 1 || $rating > 5) $rating = 5;

        $stmt = $pdo->prepare("INSERT INTO `feedback` (nama, rating, komentar) VALUES (:nama, :rating, :komentar)");
        $stmt->execute([
            'nama'     => $nama,
            'rating'   => $rating,
            'komentar' => $komentar
        ]);

        echo json_encode(['success' => true, 'message' => 'Terima kasih atas penilaian Anda dalam survei IKM Satreskrim Polresta Batang!']);
        break;

    // ==========================================
    // 4. Admin: Update Status, Checklist Wajib, & Jadwal BAP (dengan Cek Bentrok)
    // ==========================================
    case 'admin_update_status':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses ditolak! Anda harus login sebagai Admin.']);
            exit;
        }

        $id        = (int)($_POST['id'] ?? 0);
        $status    = clean_input($_POST['status'] ?? '');
        $catatan   = clean_input($_POST['catatan_perbaikan'] ?? '');
        $jadwal    = clean_input($_POST['jadwal_pengambilan'] ?? '');
        $jadwalBapRaw = clean_input($_POST['jadwal_bap'] ?? '');
        $ruangBap  = clean_input($_POST['ruang_bap'] ?? '');

        $validStatuses = ['Menunggu Verifikasi', 'Diverifikasi/Selesai', 'Selesai', 'Perlu Perbaikan', 'Terverifikasi / Siap BAP'];
        if (!$id || !in_array($status, $validStatuses, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Parameter ID atau status tidak valid!']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM `pengajuan` WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $pengajuan = $stmt->fetch();
        if (!$pengajuan) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Data pengajuan tidak ditemukan!']);
            exit;
        }

        $jenis = $pengajuan['jenis_layanan'] ?? 'STNK';
        $isBapOnly = in_array($jenis, ['BPKB', 'SERTIFIKAT_TANAH'], true);
        $docsConfig = getPersyaratanLayanan($jenis, $pengajuan);

        // Gabungkan checklist dari JSON dan/atau field check_* secara konsisten (tanpa prefix check_)
        $checklistMap = decodeChecklistDokumen($pengajuan);
        if (!empty($_POST['checklist_dokumen'])) {
            $decodedPost = json_decode($_POST['checklist_dokumen'], true);
            if (is_array($decodedPost)) {
                foreach ($decodedPost as $k => $v) {
                    $cleanKey = (strpos($k, 'check_') === 0) ? substr($k, 6) : $k;
                    $checklistMap[$cleanKey] = ($v === 1 || $v === '1' || $v === true || $v === 'on') ? 1 : 0;
                }
            }
        }
        foreach ($_POST as $k => $v) {
            if (strpos($k, 'check_') === 0) {
                $cleanKey = substr($k, 6);
                $checklistMap[$cleanKey] = ($v === '1' || $v === 1 || $v === 'on' || $v === true) ? 1 : 0;
            }
        }

        // Validasi alur status sesuai jenis layanan
        if ($isBapOnly && $status === 'Diverifikasi/Selesai') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Untuk layanan BPKB / Sertifikat Tanah, tetapkan status "Terverifikasi / Siap BAP" terlebih dahulu, lalu selesaikan setelah pencatatan BAP.']);
            exit;
        }

        // Validasi catatan wajib untuk Perlu Perbaikan
        if ($status === 'Perlu Perbaikan' && $catatan === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Catatan perbaikan wajib diisi agar pemohon mengetahui dokumen yang perlu diperbaiki!']);
            exit;
        }

        // Validasi kelengkapan dokumen wajib untuk status Terverifikasi / Siap BAP / Selesai
        if (in_array($status, ['Terverifikasi / Siap BAP', 'Diverifikasi/Selesai', 'Selesai'], true)) {
            $uncheckedRequired = [];
            $missingFilesRequired = [];
            foreach ($docsConfig as $doc) {
                if (!empty($doc['wajib'])) {
                    if (empty($checklistMap[$doc['key']])) {
                        $uncheckedRequired[] = $doc['label'];
                    }
                    // Untuk layanan BPKB / Sertifikat Tanah, pastikan file wajib memang sudah diunggah
                    if ($isBapOnly && empty($pengajuan[$doc['id']])) {
                        $missingFilesRequired[] = $doc['label'];
                    }
                }
            }
            if (!empty($missingFilesRequired)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Tidak dapat memverifikasi! Dokumen wajib berikut belum diunggah pemohon: ' . implode('; ', $missingFilesRequired) . '.'
                ]);
                exit;
            }
            if (!empty($uncheckedRequired)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Semua dokumen persyaratan wajib harus diperiksa dan dicentang terlebih dahulu: ' . implode('; ', $uncheckedRequired) . '.'
                ]);
                exit;
            }
        }

        // Gate logic penjadwalan BAP (berlaku untuk STNK, BPKB, & Sertifikat Tanah)
        $jadwalBapSave = $pengajuan['jadwal_bap'];
        $ruangBapSave  = $ruangBap !== '' ? $ruangBap : ($pengajuan['ruang_bap'] ?: 'Ruang Pemeriksaan Satreskrim Polresta Batang');

        if ($status === 'Terverifikasi / Siap BAP') {
            $jadwalNorm = normalizeJadwalBap($jadwalBapRaw);
            if ($jadwalNorm === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Waktu jadwal BAP wajib diisi dengan format tanggal & jam yang valid sebelum menetapkan status Siap BAP!']);
                exit;
            }
            if ($ruangBapSave === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Ruang pemeriksaan BAP wajib diisi!']);
                exit;
            }

            // Cek bentrok jadwal BAP di ruang yang sama (jendela 30 menit)
            $targetTs = strtotime($jadwalNorm);
            $stmtConflict = $pdo->prepare("
                SELECT id, nomor_verifikasi, nama, jadwal_bap, ruang_bap
                FROM `pengajuan`
                WHERE id != :id
                  AND status_verifikasi = 'Terverifikasi / Siap BAP'
                  AND jadwal_bap IS NOT NULL
                  AND jadwal_bap != ''
                  AND LOWER(TRIM(ruang_bap)) = LOWER(TRIM(:ruang))
            ");
            $stmtConflict->execute(['id' => $id, 'ruang' => $ruangBapSave]);
            $others = $stmtConflict->fetchAll();
            foreach ($others as $other) {
                $otherNorm = normalizeJadwalBap($other['jadwal_bap']);
                if ($otherNorm === '') continue;
                $otherTs = strtotime($otherNorm);
                if ($otherTs !== false && abs($targetTs - $otherTs) < 1800) {
                    http_response_code(409);
                    echo json_encode([
                        'success' => false,
                        'message' => "Jadwal BAP bentrok dengan permohonan {$other['nomor_verifikasi']} ({$other['nama']}) pada " . formatTanggalIndo($otherNorm) . " di {$other['ruang_bap']}. Pilih waktu berbeda (jarak minimal 30 menit) atau ruang pemeriksaan lain."
                    ]);
                    exit;
                }
            }
            $jadwalBapSave = $jadwalNorm;
        }

        if ($status === 'Selesai') {
            if (!isBapRecorded($pengajuan)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Permohonan belum dapat diselesaikan ke status Selesai! Lakukan pemeriksaan dan simpan keterangan BAP pada formulir BAP terlebih dahulu.'
                ]);
                exit;
            }
        }

        if ($status === 'Perlu Perbaikan' || $status === 'Menunggu Verifikasi') {
            $jadwalBapSave = null;
        }

        $nomorTiket = $pengajuan['nomor_tiket'];
        if (empty($nomorTiket)) {
            $nomorTiket = 'TKT-BATANG-' . str_pad($id, 3, '0', STR_PAD_LEFT);
        }

        $chkPolsek = !empty($checklistMap['polsek']) ? 1 : 0;
        $chkRadio  = !empty($checklistMap['radio']) ? 1 : 0;
        $chkBpkb   = !empty($checklistMap['bpkb']) ? 1 : 0;
        $chkKtp    = !empty($checklistMap['ktp']) ? 1 : 0;

        $stmtUp = $pdo->prepare("
            UPDATE `pengajuan`
            SET `status_verifikasi`  = :status,
                `catatan_perbaikan`  = :catatan,
                `jadwal_pengambilan` = :jadwal,
                `jadwal_bap`         = :jadwal_bap,
                `ruang_bap`          = :ruang_bap,
                `nomor_tiket`        = :nomor_tiket,
                `checklist_dokumen`  = :checklist_dokumen,
                `check_polsek`       = :chk_polsek,
                `check_radio`        = :chk_radio,
                `check_bpkb`         = :chk_bpkb,
                `check_ktp`          = :chk_ktp
            WHERE `id` = :id
        ");

        $stmtUp->execute([
            'status'            => $status,
            'catatan'           => ($status === 'Perlu Perbaikan' ? $catatan : null),
            'jadwal'            => $jadwal !== '' ? $jadwal : $pengajuan['jadwal_pengambilan'],
            'jadwal_bap'        => $jadwalBapSave,
            'ruang_bap'         => $ruangBapSave,
            'nomor_tiket'       => $nomorTiket,
            'checklist_dokumen' => json_encode($checklistMap),
            'chk_polsek'        => $chkPolsek,
            'chk_radio'         => $chkRadio,
            'chk_bpkb'          => $chkBpkb,
            'chk_ktp'           => $chkKtp,
            'id'                => $id
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Status verifikasi, checklist berkas, dan jadwal berhasil disimpan!',
            'data' => [
                'id'                 => $id,
                'status'             => $status,
                'catatan_perbaikan'  => ($status === 'Perlu Perbaikan' ? $catatan : null),
                'jadwal_pengambilan' => $jadwal !== '' ? $jadwal : $pengajuan['jadwal_pengambilan'],
                'jadwal_bap'         => $jadwalBapSave,
                'ruang_bap'          => $ruangBapSave,
                'nomor_tiket'        => $nomorTiket,
                'checklist_dokumen'  => $checklistMap
            ]
        ]);
        break;

    // ==========================================
    // 5. Admin: Simpan Form Keterangan BAP (Berita Acara Pemeriksaan)
    // ==========================================
    case 'admin_save_bap':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses ditolak! Anda harus login sebagai Admin.']);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID permohonan tidak valid!']);
            exit;
        }

        $stmtCek = $pdo->prepare("SELECT * FROM `pengajuan` WHERE id = :id LIMIT 1");
        $stmtCek->execute(['id' => $id]);
        $pengajuan = $stmtCek->fetch();
        if (!$pengajuan) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Data pengajuan tidak ditemukan!']);
            exit;
        }

        $jenis = $pengajuan['jenis_layanan'] ?? 'STNK';
        if (!isBapService($jenis)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Jenis layanan tidak valid untuk pencatatan BAP.']);
            exit;
        }

        // Harus sudah diverifikasi (Terverifikasi / Siap BAP, Selesai, atau Diverifikasi/Selesai khusus STNK) sebelum mencatat BAP
        $allowedBeforeBap = ($jenis === 'STNK')
            ? ['Terverifikasi / Siap BAP', 'Diverifikasi/Selesai', 'Selesai']
            : ['Terverifikasi / Siap BAP', 'Selesai'];
        if (!in_array($pengajuan['status_verifikasi'], $allowedBeforeBap, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Berkas belum terverifikasi! Lakukan verifikasi persyaratan dan tetapkan jadwal BAP terlebih dahulu sebelum mencatat pemeriksaan BAP.']);
            exit;
        }

        // Pastikan seluruh dokumen wajib memang sudah dicentang
        $checklist = decodeChecklistDokumen($pengajuan);
        $docsConfig = getPersyaratanLayanan($jenis, $pengajuan);
        foreach ($docsConfig as $doc) {
            if (!empty($doc['wajib']) && empty($checklist[$doc['key']])) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => "Dokumen wajib '{$doc['label']}' belum terverifikasi pada checklist admin."]);
                exit;
            }
        }

        $nomorBap        = clean_input($_POST['nomor_bap'] ?? '');
        $jadwalBapInput  = clean_input($_POST['jadwal_bap'] ?? '');
        $jadwalBap       = $jadwalBapInput !== '' ? (normalizeJadwalBap($jadwalBapInput) ?: $jadwalBapInput) : $pengajuan['jadwal_bap'];
        $ruangBapInput   = clean_input($_POST['ruang_bap'] ?? '');
        $ruangBap        = $ruangBapInput !== '' ? $ruangBapInput : ($pengajuan['ruang_bap'] ?: 'Ruang Pemeriksaan Satreskrim Polresta Batang');

        $saksiNama       = clean_input($_POST['bap_saksi_nama'] ?? $_POST['nama'] ?? $pengajuan['nama']);
        $saksiNik        = clean_input($_POST['bap_saksi_nik'] ?? $_POST['nik'] ?? $pengajuan['nik']);
        $saksiJk         = clean_input($_POST['bap_saksi_jenis_kelamin'] ?? '');
        $saksiAgama      = clean_input($_POST['bap_saksi_agama'] ?? '');
        $saksiWarga      = clean_input($_POST['bap_saksi_kewarganegaraan'] ?? '');
        $saksiPendidikan = clean_input($_POST['bap_saksi_pendidikan'] ?? '');
        $saksiPekerjaan  = clean_input($_POST['bap_saksi_pekerjaan'] ?? $_POST['pekerjaan'] ?? '');
        $saksiAlamat     = clean_input($_POST['bap_saksi_alamat'] ?? $_POST['alamat_pemohon'] ?? '');
        $tmpLahir        = clean_input($_POST['tempat_lahir'] ?? $pengajuan['tempat_lahir'] ?? '');
        $tglLahir        = !empty($_POST['tanggal_lahir']) ? clean_input($_POST['tanggal_lahir']) : $pengajuan['tanggal_lahir'];

        $waktuHilang     = clean_input($_POST['bap_waktu_kehilangan'] ?? '');
        $tempatHilang    = clean_input($_POST['bap_tempat_kehilangan'] ?? $pengajuan['tkp_kehilangan'] ?? '');
        $kronologi       = clean_input($_POST['bap_kronologi'] ?? '');
        $keterangan      = clean_input($_POST['bap_keterangan_tambahan'] ?? '');
        $statusJaminan   = clean_input($_POST['bap_status_jaminan'] ?? '');
        $statusSengketa  = clean_input($_POST['bap_status_sengketa'] ?? '');

        $penyidikNama    = clean_input($_POST['nama_penyidik'] ?? '');
        $penyidikPangkat = clean_input($_POST['pangkat_penyidik'] ?? '');
        $penyidikNrp     = clean_input($_POST['nrp_penyidik'] ?? '');
        $penyidikJabatan = clean_input($_POST['bap_penyidik_jabatan'] ?? '');
        $kasatNama       = clean_input($_POST['bap_kasat_nama'] ?? '');
        $kasatPangkatNrp = clean_input($_POST['bap_kasat_pangkat_nrp'] ?? '');
        $bapTanggal      = !empty($_POST['bap_tanggal']) ? clean_input($_POST['bap_tanggal']) : date('Y-m-d');
        $bapJam          = clean_input($_POST['bap_jam'] ?? '');
        $bapTglLaporPol  = !empty($_POST['bap_tanggal_lapor_polsek']) ? clean_input($_POST['bap_tanggal_lapor_polsek']) : null;
        $bapJawabanRaw   = trim((string)($_POST['bap_jawaban_json'] ?? ''));
        $bapJawabanJson  = null;
        if ($bapJawabanRaw !== '') {
            $decodedJwb = json_decode($bapJawabanRaw, true);
            if (is_array($decodedJwb)) {
                $cleanJwb = [];
                foreach ($decodedJwb as $k => $v) {
                    $cleanJwb[(string)$k] = trim((string)$v);
                }
                $bapJawabanJson = json_encode($cleanJwb, JSON_UNESCAPED_UNICODE);
            }
        }

        $statusUpdate = clean_input($_POST['status_verifikasi'] ?? 'Selesai');
        if (!in_array($statusUpdate, ['Terverifikasi / Siap BAP', 'Selesai'], true)) {
            $statusUpdate = 'Selesai';
        }

        // Validasi substansi wajib BAP (tidak boleh kosong / hanya data contoh)
        if ($nomorBap === '' || $kronologi === '' || $statusJaminan === '' || $statusSengketa === '' || $penyidikNama === '') {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Nomor BAP, Kronologis Kehilangan, Klarifikasi Status Jaminan, Klarifikasi Status Sengketa, dan Nama Penyidik Pemeriksa wajib diisi berdasarkan hasil pemeriksaan!'
            ]);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE `pengajuan` SET
                `nomor_bap`                 = :nomor_bap,
                `jadwal_bap`                = :jadwal_bap,
                `ruang_bap`                 = :ruang_bap,
                `nama`                      = :nama,
                `nik`                       = :nik,
                `tempat_lahir`              = :tmp_lahir,
                `tanggal_lahir`             = :tgl_lahir,
                `pekerjaan`                 = :pekerjaan,
                `alamat_pemohon`            = :alamat_pemohon,
                `bap_saksi_nama`            = :saksi_nama,
                `bap_saksi_nik`             = :saksi_nik,
                `bap_saksi_jenis_kelamin`   = :saksi_jk,
                `bap_saksi_agama`           = :saksi_agama,
                `bap_saksi_kewarganegaraan` = :saksi_warga,
                `bap_saksi_pendidikan`      = :saksi_pendidikan,
                `bap_saksi_pekerjaan`       = :saksi_pekerjaan,
                `bap_saksi_alamat`          = :saksi_alamat,
                `bap_waktu_kehilangan`      = :waktu_hilang,
                `bap_tempat_kehilangan`     = :tempat_hilang,
                `bap_kronologi`             = :kronologi,
                `bap_keterangan_tambahan`   = :keterangan,
                `bap_status_jaminan`        = :status_jaminan,
                `bap_status_sengketa`       = :status_sengketa,
                `nama_penyidik`             = :penyidik_nama,
                `pangkat_penyidik`          = :penyidik_pangkat,
                `nrp_penyidik`              = :penyidik_nrp,
                `bap_penyidik_jabatan`      = :penyidik_jabatan,
                `bap_kasat_nama`            = :kasat_nama,
                `bap_kasat_pangkat_nrp`     = :kasat_pangkat_nrp,
                `status_verifikasi`         = :status_verifikasi,
                `bap_tanggal`               = :bap_tanggal,
                `bap_recorded_at`           = NOW()
            WHERE `id` = :id
        ");

        $stmt->execute([
            'nomor_bap'         => $nomorBap,
            'jadwal_bap'        => $jadwalBap,
            'ruang_bap'         => $ruangBap,
            'nama'              => $saksiNama,
            'nik'               => $saksiNik,
            'tmp_lahir'         => $tmpLahir !== '' ? $tmpLahir : null,
            'tgl_lahir'         => $tglLahir ?: null,
            'pekerjaan'         => $saksiPekerjaan !== '' ? $saksiPekerjaan : null,
            'alamat_pemohon'    => $saksiAlamat !== '' ? $saksiAlamat : null,
            'saksi_nama'        => $saksiNama,
            'saksi_nik'         => $saksiNik,
            'saksi_jk'          => $saksiJk !== '' ? $saksiJk : null,
            'saksi_agama'       => $saksiAgama !== '' ? $saksiAgama : null,
            'saksi_warga'       => $saksiWarga !== '' ? $saksiWarga : null,
            'saksi_pendidikan'  => $saksiPendidikan !== '' ? $saksiPendidikan : null,
            'saksi_pekerjaan'   => $saksiPekerjaan !== '' ? $saksiPekerjaan : null,
            'saksi_alamat'      => $saksiAlamat !== '' ? $saksiAlamat : null,
            'waktu_hilang'      => $waktuHilang !== '' ? $waktuHilang : null,
            'tempat_hilang'     => $tempatHilang !== '' ? $tempatHilang : null,
            'kronologi'         => $kronologi,
            'keterangan'        => $keterangan !== '' ? $keterangan : null,
            'status_jaminan'    => $statusJaminan,
            'status_sengketa'   => $statusSengketa,
            'penyidik_nama'     => $penyidikNama,
            'penyidik_pangkat'  => $penyidikPangkat !== '' ? $penyidikPangkat : null,
            'penyidik_nrp'      => $penyidikNrp !== '' ? $penyidikNrp : null,
            'penyidik_jabatan'  => $penyidikJabatan !== '' ? $penyidikJabatan : null,
            'kasat_nama'        => $kasatNama !== '' ? $kasatNama : null,
            'kasat_pangkat_nrp' => $kasatPangkatNrp !== '' ? $kasatPangkatNrp : null,
            'status_verifikasi' => $statusUpdate,
            'bap_tanggal'       => $bapTanggal,
            'id'                => $id
        ]);

        // Simpan kolom tambahan Klarifikasi 13 pertanyaan secara aman jika kolom migrasi sudah tersedia
        try {
            $existingCols = $pdo->query("SHOW COLUMNS FROM `pengajuan`")->fetchAll(PDO::FETCH_COLUMN);
            $extraSets = [];
            $extraParams = ['id' => $id];
            if (in_array('bap_jam', $existingCols, true)) {
                $extraSets[] = "`bap_jam` = :bap_jam";
                $extraParams['bap_jam'] = $bapJam !== '' ? $bapJam : null;
            }
            if (in_array('bap_tanggal_lapor_polsek', $existingCols, true)) {
                $extraSets[] = "`bap_tanggal_lapor_polsek` = :bap_tgl_lapor";
                $extraParams['bap_tgl_lapor'] = $bapTglLaporPol;
            }
            if (in_array('bap_jawaban_json', $existingCols, true)) {
                $extraSets[] = "`bap_jawaban_json` = :bap_jwb";
                $extraParams['bap_jwb'] = $bapJawabanJson;
            }
            if (!empty($extraSets)) {
                $stmtExtra = $pdo->prepare("UPDATE `pengajuan` SET " . implode(', ', $extraSets) . " WHERE `id` = :id");
                $stmtExtra->execute($extraParams);
            }
        } catch (Throwable $e) {
            // Jangan gagalkan penyimpanan BAP inti bila migrasi tambahan belum dijalankan
        }

        echo json_encode([
            'success' => true,
            'message' => 'Keterangan Berita Acara Pemeriksaan (BAP) berhasil disimpan dan siap dicetak!',
            'data' => [
                'id'                => $id,
                'nomor_bap'         => $nomorBap,
                'status_verifikasi' => $statusUpdate,
                'jadwal_bap'        => $jadwalBap
            ]
        ]);
        break;

    // ==========================================
    // 6. Admin: Edit Data Pengajuan (Koreksi)
    // ==========================================
    case 'admin_edit_pengajuan':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses ditolak! Anda harus login sebagai Admin.']);
            exit;
        }

        $id          = (int)($_POST['id'] ?? 0);
        $nama        = clean_input($_POST['nama'] ?? '');
        $nik         = clean_input($_POST['nik'] ?? '');
        $no_hp       = clean_input($_POST['no_hp'] ?? '');
        $polsek      = clean_input($_POST['polsek_pengantar'] ?? '');
        $nopol       = strtoupper(clean_input($_POST['nopol'] ?? ''));
        $merek       = clean_input($_POST['merek'] ?? '');
        $noSertif    = clean_input($_POST['nomor_sertifikat'] ?? '');
        $luasTanah   = clean_input($_POST['luas_tanah'] ?? '');
        $lokasiTanah = clean_input($_POST['lokasi_tanah'] ?? '');

        if (!$id || empty($nama) || empty($nik) || empty($no_hp) || empty($polsek)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Kolom nama, NIK, No. HP, dan Polsek wajib diisi!']);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE `pengajuan`
            SET `nama`             = :nama,
                `nik`              = :nik,
                `no_hp`            = :no_hp,
                `polsek_pengantar` = :polsek,
                `nopol`            = :nopol,
                `merek`            = :merek,
                `nomor_sertifikat` = :no_sertif,
                `luas_tanah`       = :luas,
                `lokasi_tanah`     = :lokasi
            WHERE `id` = :id
        ");

        $stmt->execute([
            'nama'      => $nama,
            'nik'       => $nik,
            'no_hp'     => $no_hp,
            'polsek'    => $polsek,
            'nopol'     => $nopol !== '' ? $nopol : null,
            'merek'     => $merek !== '' ? $merek : null,
            'no_sertif' => $noSertif !== '' ? $noSertif : null,
            'luas'      => $luasTanah !== '' ? $luasTanah : null,
            'lokasi'    => $lokasiTanah !== '' ? $lokasiTanah : null,
            'id'        => $id
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Data pengajuan pemohon berhasil dikoreksi dan disimpan ke database!'
        ]);
        break;

    // ==========================================
    // 7. Admin: Hapus Pengajuan
    // ==========================================
    case 'admin_delete_pengajuan':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses ditolak!']);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID pengajuan tidak valid!']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM `pengajuan` WHERE id = :id");
        $stmt->execute(['id' => $id]);

        echo json_encode(['success' => true, 'message' => 'Data pengajuan berhasil dihapus dari database!']);
        break;

    // ==========================================
    // 8. Admin: Simpan Data Draft Surat Kehilangan (SKTLK)
    // ==========================================
    case 'admin_save_surat':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Akses ditolak! Anda harus login sebagai Admin.']);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID pengajuan tidak valid!']);
            exit;
        }

        $nomorSurat = clean_input($_POST['nomor_surat_resmi'] ?? '');
        $nama       = clean_input($_POST['nama'] ?? '');
        $nik        = clean_input($_POST['nik'] ?? '');
        $noHp       = clean_input($_POST['no_hp'] ?? '');
        $alamat     = clean_input($_POST['alamat_pemohon'] ?? '');
        $pekerjaan  = clean_input($_POST['pekerjaan'] ?? '');
        $tmpLahir   = clean_input($_POST['tempat_lahir'] ?? '');
        $tglLahir   = !empty($_POST['tanggal_lahir']) ? clean_input($_POST['tanggal_lahir']) : null;
        $nopol      = strtoupper(clean_input($_POST['nopol'] ?? ''));
        $merek      = clean_input($_POST['merek'] ?? '');
        $noRangka   = strtoupper(clean_input($_POST['no_rangka'] ?? ''));
        $noMesin    = strtoupper(clean_input($_POST['no_mesin'] ?? ''));
        $warna      = clean_input($_POST['warna'] ?? '');
        $tahun      = clean_input($_POST['tahun_kendaraan'] ?? '');
        $atasNama   = clean_input($_POST['atas_nama_stnk'] ?? '');
        $polsek     = clean_input($_POST['polsek_pengantar'] ?? '');
        $tkp        = clean_input($_POST['tkp_kehilangan'] ?? '');
        $penyidik   = clean_input($_POST['nama_penyidik'] ?? '');
        $pangkat    = clean_input($_POST['pangkat_penyidik'] ?? '');
        $nrp        = clean_input($_POST['nrp_penyidik'] ?? '');

        $stmt = $pdo->prepare("
            UPDATE `pengajuan` SET
                `nomor_surat_resmi` = :nomor_surat,
                `nama` = :nama,
                `nik` = :nik,
                `no_hp` = :no_hp,
                `alamat_pemohon` = :alamat,
                `pekerjaan` = :pekerjaan,
                `tempat_lahir` = :tmp_lahir,
                `tanggal_lahir` = :tgl_lahir,
                `nopol` = :nopol,
                `merek` = :merek,
                `no_rangka` = :no_rangka,
                `no_mesin` = :no_mesin,
                `warna` = :warna,
                `tahun_kendaraan` = :tahun,
                `atas_nama_stnk` = :atas_nama,
                `polsek_pengantar` = :polsek,
                `tkp_kehilangan` = :tkp,
                `nama_penyidik` = :penyidik,
                `pangkat_penyidik` = :pangkat,
                `nrp_penyidik` = :nrp
            WHERE `id` = :id
        ");

        $stmt->execute([
            'nomor_surat' => $nomorSurat,
            'nama'        => $nama,
            'nik'         => $nik,
            'no_hp'       => $noHp,
            'alamat'      => $alamat,
            'pekerjaan'   => $pekerjaan,
            'tmp_lahir'   => $tmpLahir,
            'tgl_lahir'   => $tglLahir,
            'nopol'       => $nopol,
            'merek'       => $merek,
            'no_rangka'   => $noRangka,
            'no_mesin'    => $noMesin,
            'warna'       => $warna,
            'tahun'       => $tahun,
            'atas_nama'   => $atasNama,
            'polsek'      => $polsek,
            'tkp'         => $tkp,
            'penyidik'    => $penyidik,
            'pangkat'     => $pangkat,
            'nrp'         => $nrp,
            'id'          => $id
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Data Surat Kehilangan berhasil disimpan! Anda sekarang dapat langsung mencetak surat resmi ini.'
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Aksi API tidak valid atau tidak ditentukan.']);
        break;
}
