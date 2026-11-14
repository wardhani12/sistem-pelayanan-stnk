<?php
/**
 * REST API Endpoint untuk Transaksi AJAX Frontend & Admin
 * Sistem Pelayanan Surat Kehilangan STNK - Satreskrim Polresta Batang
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
            echo json_encode([
                'success' => true,
                'data' => [
                    'id'                 => $row['id'],
                    'nomor_verifikasi'   => $row['nomor_verifikasi'],
                    'nama'               => $row['nama'],
                    'nik'                => $row['nik'],
                    'no_hp'              => $row['no_hp'],
                    'nopol'              => $row['nopol'],
                    'merek'              => $row['merek'],
                    'polsek'             => $row['polsek_pengantar'],
                    'file_polsek'        => $row['file_polsek'] ?? null,
                    'file_radio'         => $row['file_radio'] ?? null,
                    'file_bpkb'          => $row['file_bpkb'] ?? null,
                    'file_ktp'           => $row['file_ktp'] ?? null,
                    'check_polsek'       => (int)($row['check_polsek'] ?? 0),
                    'check_radio'        => (int)($row['check_radio'] ?? 0),
                    'check_bpkb'         => (int)($row['check_bpkb'] ?? 0),
                    'check_ktp'          => (int)($row['check_ktp'] ?? 0),
                    'status'             => $row['status_verifikasi'],
                    'catatan_perbaikan'  => $row['catatan_perbaikan'],
                    'jadwal_pengambilan' => $row['jadwal_pengambilan'],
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
                'message' => 'Berkas Anda masih dalam antrian verifikasi admin Satreskrim. Mohon tunggu hingga status diverifikasi.'
            ]);
            exit;
        }

        if ($row['status_verifikasi'] === 'Perlu Perbaikan') {
            echo json_encode([
                'success' => false,
                'status_type' => 'PERLU_PERBAIKAN',
                'message' => 'Berkas Anda berstatus "Perlu Perbaikan": ' . ($row['catatan_perbaikan'] ?: 'Ada dokumen yang kurang lengkap/salah. Silakan hubungi admin Satreskrim.')
            ]);
            exit;
        }

        // Status Diverifikasi/Selesai
        $jadwal = $row['jadwal_pengambilan'] ?: 'Senin s/d Jumat (Jam Kerja 09.00 - 13.00 WIB)';
        $nomorTiket = $row['nomor_tiket'] ?: ('TKT-BATANG-' . str_pad($row['id'], 3, '0', STR_PAD_LEFT));

        echo json_encode([
            'success' => true,
            'data' => [
                'nama'        => $row['nama'],
                'nopol'       => $row['nopol'],
                'jadwal'      => $jadwal,
                'nomor_tiket' => $nomorTiket,
                'nomor_verifikasi' => $row['nomor_verifikasi'],
                'lokasi'      => 'Gedung Satreskrim Polresta Batang, Jl. Gajah Mada No.200, Batang'
            ]
        ]);
        break;

    // ==========================================
    // 3. Simpan Ulasan / Feedback IKM (Publik)
    // ==========================================
    case 'submit_feedback':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Metode harus POST']);
            exit;
        }

        $nama     = clean_input($_POST['fb_name'] ?? 'Masyarakat Umum');
        if (empty($nama)) $nama = 'Masyarakat Umum';
        $rating   = (int)($_POST['fb_rating'] ?? 5);
        if ($rating < 1) $rating = 1;
        if ($rating > 5) $rating = 5;
        $komentar = clean_input($_POST['fb_comment'] ?? '');

        if (empty($komentar)) {
            echo json_encode(['success' => false, 'message' => 'Kritik & saran ulasan wajib diisi!']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO `feedback` (nama, rating, komentar) VALUES (:nama, :rating, :komentar)");
        $stmt->execute([
            'nama'     => $nama,
            'rating'   => $rating,
            'komentar' => $komentar
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Ulasan dan penilaian IKM Anda berhasil dikirim!',
            'data' => [
                'nama'     => $nama,
                'rating'   => $rating,
                'komentar' => $komentar,
                'waktu'    => 'Baru saja'
            ]
        ]);
        break;

    // ==========================================
    // 4. Ambil Daftar Feedback Terbaru (Publik)
    // ==========================================
    case 'get_feedbacks':
        $stmt = $pdo->query("SELECT * FROM `feedback` ORDER BY id DESC LIMIT 10");
        $feedbacks = $stmt->fetchAll();

        $result = [];
        foreach ($feedbacks as $fb) {
            $result[] = [
                'id'       => $fb['id'],
                'nama'     => $fb['nama'],
                'rating'   => (int)$fb['rating'],
                'komentar' => $fb['komentar'],
                'waktu'    => formatTanggalIndo($fb['created_at'])
            ];
        }
        echo json_encode(['success' => true, 'data' => $result]);
        break;

    // ==========================================
    // 5. Admin: Update Status & Checklist Berkas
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

        // Checklist 4 dokumen dari verifikasi admin
        $chkPolsek = isset($_POST['check_polsek']) && ($_POST['check_polsek'] === '1' || $_POST['check_polsek'] === 'on') ? 1 : 0;
        $chkRadio  = isset($_POST['check_radio']) && ($_POST['check_radio'] === '1' || $_POST['check_radio'] === 'on') ? 1 : 0;
        $chkBpkb   = isset($_POST['check_bpkb']) && ($_POST['check_bpkb'] === '1' || $_POST['check_bpkb'] === 'on') ? 1 : 0;
        $chkKtp    = isset($_POST['check_ktp']) && ($_POST['check_ktp'] === '1' || $_POST['check_ktp'] === 'on') ? 1 : 0;

        $validStatuses = ['Menunggu Verifikasi', 'Diverifikasi/Selesai', 'Perlu Perbaikan'];
        if (!$id || !in_array($status, $validStatuses)) {
            echo json_encode(['success' => false, 'message' => 'Parameter status tidak valid!']);
            exit;
        }

        // Cek data pengajuan
        $stmt = $pdo->prepare("SELECT * FROM `pengajuan` WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $pengajuan = $stmt->fetch();
        if (!$pengajuan) {
            echo json_encode(['success' => false, 'message' => 'Data pengajuan tidak ditemukan!']);
            exit;
        }

        // Buat nomor tiket jika diverifikasi dan belum ada tiket
        $nomorTiket = $pengajuan['nomor_tiket'];
        if ($status === 'Diverifikasi/Selesai' && empty($nomorTiket)) {
            $nomorTiket = 'TKT-BATANG-' . str_pad($id, 3, '0', STR_PAD_LEFT);
        }

        // Update database
        $stmtUp = $pdo->prepare("
            UPDATE `pengajuan` 
            SET `status_verifikasi` = :status, 
                `catatan_perbaikan` = :catatan, 
                `jadwal_pengambilan` = :jadwal,
                `nomor_tiket` = :nomor_tiket,
                `check_polsek` = :chk_polsek,
                `check_radio` = :chk_radio,
                `check_bpkb` = :chk_bpkb,
                `check_ktp` = :chk_ktp
            WHERE `id` = :id
        ");

        $stmtUp->execute([
            'status'      => $status,
            'catatan'     => ($status === 'Perlu Perbaikan' ? $catatan : null),
            'jadwal'      => ($status === 'Diverifikasi/Selesai' ? $jadwal : null),
            'nomor_tiket' => $nomorTiket,
            'chk_polsek'  => $chkPolsek,
            'chk_radio'   => $chkRadio,
            'chk_bpkb'    => $chkBpkb,
            'chk_ktp'     => $chkKtp,
            'id'          => $id
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Status verifikasi, checklist dokumen, dan jadwal berhasil disimpan!',
            'data' => [
                'id'                 => $id,
                'status'             => $status,
                'catatan_perbaikan'  => $catatan,
                'jadwal_pengambilan' => $jadwal,
                'nomor_tiket'        => $nomorTiket
            ]
        ]);
        break;

    // ==========================================
    // 6. Admin: Edit Data Pengajuan (Koreksi Ketik)
    // ==========================================
    case 'admin_edit_pengajuan':
        if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak! Anda harus login sebagai Admin.']);
            exit;
        }

        $id     = (int)($_POST['id'] ?? 0);
        $nama   = clean_input($_POST['nama'] ?? '');
        $nik    = clean_input($_POST['nik'] ?? '');
        $no_hp  = clean_input($_POST['no_hp'] ?? '');
        $nopol  = strtoupper(clean_input($_POST['nopol'] ?? ''));
        $merek  = clean_input($_POST['merek'] ?? '');
        $polsek = clean_input($_POST['polsek_pengantar'] ?? '');

        if (!$id || empty($nama) || empty($nik) || empty($no_hp) || empty($nopol) || empty($merek) || empty($polsek)) {
            echo json_encode(['success' => false, 'message' => 'Semua kolom edit data pengajuan wajib diisi!']);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE `pengajuan` 
            SET `nama` = :nama,
                `nik` = :nik,
                `no_hp` = :no_hp,
                `nopol` = :nopol,
                `merek` = :merek,
                `polsek_pengantar` = :polsek
            WHERE `id` = :id
        ");

        $stmt->execute([
            'nama'   => $nama,
            'nik'    => $nik,
            'no_hp'  => $no_hp,
            'nopol'  => $nopol,
            'merek'  => $merek,
            'polsek' => $polsek,
            'id'     => $id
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

