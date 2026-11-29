<?php
/**
 * REST API Endpoint untuk Transaksi AJAX Frontend & Admin
 * SI PELITA 💡 - Satreskrim Polresta Batang
 * Mendukung Multi-Layanan: STNK, BPKB, dan Sertifikat Tanah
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
            echo json_encode(['success' => false, 'message' => 'Nomor verifikasi wajib diisi!']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM `pengajuan` WHERE nomor_verifikasi = :code LIMIT 1");
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();

        if ($row) {
            $checklist = [];
            if (!empty($row['checklist_dokumen'])) {
                $decoded = json_decode($row['checklist_dokumen'], true);
                if (is_array($decoded)) $checklist = $decoded;
            }

            echo json_encode([
                'success' => true,
                'data' => [
                    'id'                 => (int)$row['id'],
                    'jenis_layanan'      => $row['jenis_layanan'] ?? 'STNK',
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

                    // Berkas Dokumen STNK
                    'file_polsek'        => $row['file_polsek'] ?? null,
                    'file_radio'         => $row['file_radio'] ?? null,
                    'file_bpkb'          => $row['file_bpkb'] ?? null,
                    'file_ktp'           => $row['file_ktp'] ?? null,
                    'check_polsek'       => (int)($row['check_polsek'] ?? 0),
                    'check_radio'        => (int)($row['check_radio'] ?? 0),
                    'check_bpkb'         => (int)($row['check_bpkb'] ?? 0),
                    'check_ktp'          => (int)($row['check_ktp'] ?? 0),

                    // Berkas Dokumen BPKB
                    'file_laporan_polisi'       => $row['file_laporan_polisi'] ?? null,
                    'file_stnk'                 => $row['file_stnk'] ?? null,
                    'file_pnbp'                 => $row['file_pnbp'] ?? null,
                    'file_pernyataan_materai'   => $row['file_pernyataan_materai'] ?? null,
                    'file_koran'                => $row['file_koran'] ?? null,
                    'file_bank'                 => $row['file_bank'] ?? null,
                    'file_leasing'              => $row['file_leasing'] ?? null,
                    'file_cek_fisik'            => $row['file_cek_fisik'] ?? null,

                    // Berkas Dokumen Tanah
                    'file_skpt'                 => $row['file_skpt'] ?? null,
                    'file_keterangan_desa'      => $row['file_keterangan_desa'] ?? null,
                    'file_ktp_kk'               => $row['file_ktp_kk'] ?? null,
                    'file_pernyataan_tidak_sengketa' => $row['file_pernyataan_tidak_sengketa'] ?? null,
                    'file_kuasa'                => $row['file_kuasa'] ?? null,
                    'file_ahli_waris'           => $row['file_ahli_waris'] ?? null,
                    'file_kematian'             => $row['file_kematian'] ?? null,
                    'file_fc_sertifikat'        => $row['file_fc_sertifikat'] ?? null,
                    'file_pajak'                => $row['file_pajak'] ?? null,

                    'checklist_dokumen'  => $checklist,

                    // Status & Jadwal
                    'status'             => $row['status_verifikasi'],
                    'catatan_perbaikan'  => $row['catatan_perbaikan'],
                    'jadwal_pengambilan' => $row['jadwal_pengambilan'],
                    'jadwal_bap'         => $row['jadwal_bap'],
                    'ruang_bap'          => $row['ruang_bap'] ?? 'Ruang Pemeriksaan Satreskrim Polresta Batang',
                    'nomor_bap'          => $row['nomor_bap'] ?? '-',
                    'nomor_tiket'        => $row['nomor_tiket'] ?? ('TKT-BATANG-' . str_pad($row['id'], 3, '0', STR_PAD_LEFT)),
                    'created_at'         => formatTanggalIndo($row['created_at'])
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Nomor verifikasi tidak ditemukan dalam database!']);
        }
        break;

    // ==========================================
    // 2. Cek Jadwal & Tiket Otomatis (Publik)
    // ==========================================
    case 'check_schedule':
        $code = clean_input($_GET['code'] ?? $_POST['code'] ?? '');
        if (empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Nomor verifikasi wajib diisi!']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM `pengajuan` WHERE nomor_verifikasi = :code LIMIT 1");
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();

        if (!$row) {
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

        // Status Siap BAP atau Selesai
        $isBap = ($row['status_verifikasi'] === 'Terverifikasi / Siap BAP');
        $jadwal = $isBap 
            ? ($row['jadwal_bap'] ?: 'Senin s/d Jumat | Pukul 09.00 - 13.00 WIB') 
            : ($row['jadwal_pengambilan'] ?: 'Senin s/d Jumat (Jam Pelayanan 09.00 - 13.00 WIB)');
        $nomorTiket = $row['nomor_tiket'] ?: ('TKT-BATANG-' . str_pad($row['id'], 3, '0', STR_PAD_LEFT));

        echo json_encode([
            'success' => true,
            'data' => [
                'nama'             => $row['nama'],
                'nopol'            => $row['nopol'] ?: $row['nomor_sertifikat'],
                'jenis_layanan'    => $row['jenis_layanan'] ?? 'STNK',
                'jadwal'           => $jadwal,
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
        $nama     = clean_input($_POST['feedback_nama'] ?? '');
        $rating   = (int)($_POST['feedback_rating'] ?? 5);
        $komentar = clean_input($_POST['feedback_komentar'] ?? '');

        if (empty($nama) || empty($komentar)) {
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
    // 4. Admin: Update Status & Checklist Dokumen
    // ==========================================
    case 'admin_update_status':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak! Anda harus login sebagai Admin.']);
            exit;
        }

        $id        = (int)($_POST['id'] ?? 0);
        $status    = clean_input($_POST['status'] ?? '');
        $catatan   = clean_input($_POST['catatan_perbaikan'] ?? '');
        $jadwal    = clean_input($_POST['jadwal_pengambilan'] ?? '');
        $jadwalBap = clean_input($_POST['jadwal_bap'] ?? '');
        $ruangBap  = clean_input($_POST['ruang_bap'] ?? 'Ruang Pemeriksaan Satreskrim Polresta Batang');

        $validStatuses = ['Menunggu Verifikasi', 'Diverifikasi/Selesai', 'Selesai', 'Perlu Perbaikan', 'Terverifikasi / Siap BAP'];
        if (!$id || !in_array($status, $validStatuses)) {
            echo json_encode(['success' => false, 'message' => 'Parameter status tidak valid!']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM `pengajuan` WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $pengajuan = $stmt->fetch();
        if (!$pengajuan) {
            echo json_encode(['success' => false, 'message' => 'Data pengajuan tidak ditemukan!']);
            exit;
        }

        $nomorTiket = $pengajuan['nomor_tiket'];
        if (empty($nomorTiket)) {
            $nomorTiket = 'TKT-BATANG-' . str_pad($id, 3, '0', STR_PAD_LEFT);
        }

        // Tangkap seluruh checklist dokumen yang dikirim
        $checklistMap = [];
        foreach ($_POST as $k => $v) {
            if (strpos($k, 'check_') === 0) {
                $checklistMap[$k] = ($v === '1' || $v === 'on') ? 1 : 0;
            }
        }
        $checklistJson = json_encode($checklistMap);

        // Checklist STNK standar
        $chkPolsek = $checklistMap['check_polsek'] ?? 0;
        $chkRadio  = $checklistMap['check_radio'] ?? 0;
        $chkBpkb   = $checklistMap['check_bpkb'] ?? 0;
        $chkKtp    = $checklistMap['check_ktp'] ?? 0;

        $stmtUp = $pdo->prepare("
            UPDATE `pengajuan` 
            SET `status_verifikasi` = :status, 
                `catatan_perbaikan` = :catatan, 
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
            'jadwal'            => $jadwal,
            'jadwal_bap'        => $jadwalBap,
            'ruang_bap'         => $ruangBap,
            'nomor_tiket'       => $nomorTiket,
            'checklist_dokumen' => $checklistJson,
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
                'catatan_perbaikan'  => $catatan,
                'jadwal_pengambilan' => $jadwal,
                'jadwal_bap'         => $jadwalBap,
                'nomor_tiket'        => $nomorTiket
            ]
        ]);
        break;

    // ==========================================
    // 5. Admin: Simpan Form Keterangan BAP (Berita Acara Pemeriksaan)
    // ==========================================
    case 'admin_save_bap':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak! Anda harus login sebagai Admin.']);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID permohonan tidak valid!']);
            exit;
        }

        $nomorBap        = clean_input($_POST['nomor_bap'] ?? '');
        $jadwalBap       = clean_input($_POST['jadwal_bap'] ?? '');
        $ruangBap        = clean_input($_POST['ruang_bap'] ?? 'Ruang Pemeriksaan Satreskrim Polresta Batang');
        $saksiNama       = clean_input($_POST['bap_saksi_nama'] ?? '');
        $saksiNik        = clean_input($_POST['bap_saksi_nik'] ?? '');
        $saksiPekerjaan  = clean_input($_POST['bap_saksi_pekerjaan'] ?? '');
        $saksiAlamat     = clean_input($_POST['bap_saksi_alamat'] ?? '');
        $waktuHilang     = clean_input($_POST['bap_waktu_kehilangan'] ?? '');
        $tempatHilang    = clean_input($_POST['bap_tempat_kehilangan'] ?? '');
        $kronologi       = clean_input($_POST['bap_kronologi'] ?? '');
        $keterangan      = clean_input($_POST['bap_keterangan_tambahan'] ?? '');
        $statusJaminan   = clean_input($_POST['bap_status_jaminan'] ?? 'Tidak Pernah Diagunkan / Dijaminkan di Bank atau Leasing');
        $statusSengketa  = clean_input($_POST['bap_status_sengketa'] ?? 'Tidak Dalam Status Sengketa Kepemilikan Maupun Pidana/Perdata');
        $penyidikNama    = clean_input($_POST['nama_penyidik'] ?? 'SUPRIYANTO, S.H.');
        $penyidikPangkat = clean_input($_POST['pangkat_penyidik'] ?? 'AIPTU');
        $penyidikNrp     = clean_input($_POST['nrp_penyidik'] ?? 'NRP 78100523');
        $penyidikJabatan = clean_input($_POST['bap_penyidik_jabatan'] ?? 'Penyidik Pembantu Satreskrim');
        $kasatNama       = clean_input($_POST['bap_kasat_nama'] ?? 'KASAT RESKRIM POLRESTA BATANG');
        $statusUpdate    = clean_input($_POST['status_verifikasi'] ?? 'Selesai');

        $stmt = $pdo->prepare("
            UPDATE `pengajuan` SET
                `nomor_bap`               = :nomor_bap,
                `jadwal_bap`              = :jadwal_bap,
                `ruang_bap`               = :ruang_bap,
                `bap_saksi_nama`          = :saksi_nama,
                `bap_saksi_nik`           = :saksi_nik,
                `bap_saksi_pekerjaan`     = :saksi_pekerjaan,
                `bap_saksi_alamat`        = :saksi_alamat,
                `bap_waktu_kehilangan`    = :waktu_hilang,
                `bap_tempat_kehilangan`   = :tempat_hilang,
                `bap_kronologi`           = :kronologi,
                `bap_keterangan_tambahan` = :keterangan,
                `bap_status_jaminan`      = :status_jaminan,
                `bap_status_sengketa`     = :status_sengketa,
                `nama_penyidik`           = :penyidik_nama,
                `pangkat_penyidik`        = :penyidik_pangkat,
                `nrp_penyidik`            = :penyidik_nrp,
                `bap_penyidik_jabatan`    = :penyidik_jabatan,
                `bap_kasat_nama`          = :kasat_nama,
                `status_verifikasi`       = :status_verifikasi,
                `bap_tanggal`             = CURDATE()
            WHERE `id` = :id
        ");

        $stmt->execute([
            'nomor_bap'         => $nomorBap,
            'jadwal_bap'        => $jadwalBap,
            'ruang_bap'         => $ruangBap,
            'saksi_nama'        => $saksiNama,
            'saksi_nik'         => $saksiNik,
            'saksi_pekerjaan'   => $saksiPekerjaan,
            'saksi_alamat'      => $saksiAlamat,
            'waktu_hilang'      => $waktuHilang,
            'tempat_hilang'     => $tempatHilang,
            'kronologi'         => $kronologi,
            'keterangan'        => $keterangan,
            'status_jaminan'    => $statusJaminan,
            'status_sengketa'   => $statusSengketa,
            'penyidik_nama'     => $penyidikNama,
            'penyidik_pangkat'  => $penyidikPangkat,
            'penyidik_nrp'      => $penyidikNrp,
            'penyidik_jabatan'  => $penyidikJabatan,
            'kasat_nama'        => $kasatNama,
            'status_verifikasi' => $statusUpdate,
            'id'                => $id
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Keterangan Berita Acara Pemeriksaan (BAP) berhasil disimpan dan siap dicetak!'
        ]);
        break;

    // ==========================================
    // 6. Admin: Edit Data Pengajuan (Koreksi)
    // ==========================================
    case 'admin_edit_pengajuan':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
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
            'nopol'     => !empty($nopol) ? $nopol : null,
            'merek'     => !empty($merek) ? $merek : null,
            'no_sertif' => !empty($noSertif) ? $noSertif : null,
            'luas'      => !empty($luasTanah) ? $luasTanah : null,
            'lokasi'    => !empty($lokasiTanah) ? $lokasiTanah : null,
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
            echo json_encode(['success' => false, 'message' => 'Akses ditolak!']);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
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
            echo json_encode(['success' => false, 'message' => 'Akses ditolak! Anda harus login sebagai Admin.']);
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        if (!$id) {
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
        $tglLahir   = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null;
        $nopol      = strtoupper(clean_input($_POST['nopol'] ?? ''));
        $merek      = clean_input($_POST['merek'] ?? '');
        $noRangka   = strtoupper(clean_input($_POST['no_rangka'] ?? ''));
        $noMesin    = strtoupper(clean_input($_POST['no_mesin'] ?? ''));
        $warna      = clean_input($_POST['warna'] ?? '');
        $tahun      = clean_input($_POST['tahun_kendaraan'] ?? '');
        $atasNama   = clean_input($_POST['atas_nama_stnk'] ?? '');
        $polsek     = clean_input($_POST['polsek_pengantar'] ?? '');
        $tkp        = clean_input($_POST['tkp_kehilangan'] ?? '');
        $penyidik   = clean_input($_POST['nama_penyidik'] ?? 'SUPRIYANTO, S.H.');
        $pangkat    = clean_input($_POST['pangkat_penyidik'] ?? 'AIPTU');
        $nrp        = clean_input($_POST['nrp_penyidik'] ?? 'NRP 78100523');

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
        echo json_encode(['success' => false, 'message' => 'Aksi API tidak valid atau tidak ditentukan.']);
        break;
}
