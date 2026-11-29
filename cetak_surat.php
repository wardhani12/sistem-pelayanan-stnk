<?php
/**
 * Format Cetak Resmi SURAT KETERANGAN (Cek DPB Kehilangan STNK, BPKB & Sertifikat Tanah)
 * KEPOLISIAN NEGARA REPUBLIK INDONESIA - DAERAH JAWA TENGAH - RESOR KOTA BATANG
 * SI PELITA - Satreskrim Polresta Batang
 * - STNK             : SURAT – KETERANGAN (DPB) ditandatangani a.n KASATRESKRIM / KAURMINTU
 * - BPKB & Tanah     : SURAT KETERANGAN (Rujukan 1a-1c, DPB Poin 2, Penutup Poin 3) ditandatangani a.n. KEPALA KEPOLISIAN RESOR KOTA BATANG / KASAT RESKRIM
 * Akses khusus Administrator Satreskrim (HTTP 403 untuk non-admin).
 */
require_once __DIR__ . '/koneksi.php';

// 1. Pastikan hanya admin yang dapat mengakses dan mencetak dokumen resmi ini
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    die("<div style='font-family:sans-serif; text-align:center; padding:50px;'>
        <h2 style='color:#dc2626;'>Akses Ditolak!</h2>
        <p>Halaman cetak Surat Keterangan resmi hanya dapat diakses oleh Administrator / Petugas Satreskrim Polresta Batang.</p>
        <p>Masyarakat dipersilakan mengambil berkas fisik asli di kantor Satreskrim Polresta Batang.</p>
        <a href='login.php' style='display:inline-block; padding:10px 20px; background:#002855; color:#fff; text-decoration:none; border-radius:8px;'>Login Petugas</a>
    </div>");
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if (!$id) {
    http_response_code(400);
    die("ID pengajuan tidak valid.");
}

function escSk(?string $str): string {
    return htmlspecialchars(html_entity_decode((string)$str, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');
}

function bulanRomawiSk(int $bln): string {
    $romawi = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    return $romawi[$bln] ?? 'I';
}

function formatTglIndoSk(?string $ymd): string {
    if (empty($ymd)) return '';
    $ts = strtotime($ymd);
    if (!$ts) return $ymd;
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    return date('d', $ts) . ' ' . ($bulan[(int)date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
}

// 2. Proses Simpan Perubahan Data Surat Keterangan (POST dari Admin)
$saveNotice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_sk') {
    $existingCols = $pdo->query("SHOW COLUMNS FROM `pengajuan`")->fetchAll(PDO::FETCH_COLUMN);
    $rujukanPayload = [
        'iklan_1'   => trim((string)($_POST['sk_iklan_1'] ?? '')),
        'iklan_2'   => trim((string)($_POST['sk_iklan_2'] ?? '')),
        'iklan_3'   => trim((string)($_POST['sk_iklan_3'] ?? '')),
        'bank_1'    => trim((string)($_POST['sk_bank_1'] ?? '')),
        'bank_2'    => trim((string)($_POST['sk_bank_2'] ?? '')),
        'bank_3'    => trim((string)($_POST['sk_bank_3'] ?? '')),
        'rujukan_b' => trim((string)($_POST['sk_rujukan_b'] ?? '')),
        'rujukan_c' => trim((string)($_POST['sk_rujukan_c'] ?? '')),
    ];

    $candidateUpdates = [
        'nomor_surat_resmi'        => trim((string)($_POST['nomor_surat_resmi'] ?? '')),
        'sk_sektor_polsek'         => trim((string)($_POST['sk_sektor_polsek'] ?? '')),
        'sk_tanggal_laporan'       => trim((string)($_POST['sk_tanggal_laporan'] ?? '')) ?: null,
        'sk_jam_laporan'           => trim((string)($_POST['sk_jam_laporan'] ?? '')),
        'jenis_kendaraan'          => trim((string)($_POST['jenis_kendaraan'] ?? '')),
        'merek'                    => trim((string)($_POST['merek'] ?? '')),
        'tahun_kendaraan'          => trim((string)($_POST['tahun_kendaraan'] ?? '')),
        'model_kendaraan'          => trim((string)($_POST['model_kendaraan'] ?? '')),
        'nopol'                    => trim((string)($_POST['nopol'] ?? '')),
        'warna'                    => trim((string)($_POST['warna'] ?? '')),
        'no_rangka'                => trim((string)($_POST['no_rangka'] ?? '')),
        'no_mesin'                 => trim((string)($_POST['no_mesin'] ?? '')),
        'atas_nama_stnk'           => trim((string)($_POST['atas_nama_stnk'] ?? '')),
        'status_tanah'             => trim((string)($_POST['status_tanah'] ?? '')),
        'nomor_sertifikat'         => trim((string)($_POST['nomor_sertifikat'] ?? '')),
        'luas_tanah'               => trim((string)($_POST['luas_tanah'] ?? '')),
        'atas_nama_hak'            => trim((string)($_POST['atas_nama_hak'] ?? '')),
        'lokasi_tanah'             => trim((string)($_POST['lokasi_tanah'] ?? '')),
        'alamat_pemohon'           => trim((string)($_POST['alamat_pemohon'] ?? '')),
        'sk_tanggal_surat'         => trim((string)($_POST['sk_tanggal_surat'] ?? '')) ?: null,
        'sk_kaurmintu_nama'        => trim((string)($_POST['sk_kaurmintu_nama'] ?? '')),
        'sk_kaurmintu_pangkat_nrp' => trim((string)($_POST['sk_kaurmintu_pangkat_nrp'] ?? '')),
        'bap_kasat_nama'           => trim((string)($_POST['bap_kasat_nama'] ?? '')),
        'bap_kasat_pangkat_nrp'    => trim((string)($_POST['bap_kasat_pangkat_nrp'] ?? '')),
        'sk_rujukan_json'          => json_encode($rujukanPayload, JSON_UNESCAPED_UNICODE),
    ];

    // Hanya update field yang memang dikirim pada form layanan terkait agar tidak menimpa data lain
    $setParts = [];
    $params = ['id' => $id];
    foreach ($candidateUpdates as $col => $val) {
        $isPosted = array_key_exists($col, $_POST) || ($col === 'sk_rujukan_json' && (isset($_POST['sk_iklan_1']) || isset($_POST['sk_rujukan_b'])));
        if ($isPosted && in_array($col, $existingCols, true)) {
            $setParts[] = "`{$col}` = :{$col}";
            $params[$col] = ($val === '') ? null : $val;
        }
    }

    if (!empty($setParts)) {
        $sqlUpd = "UPDATE `pengajuan` SET " . implode(', ', $setParts) . " WHERE `id` = :id";
        $stmtUpd = $pdo->prepare($sqlUpd);
        $stmtUpd->execute($params);
        $saveNotice = 'Data Surat Keterangan berhasil disimpan ke database.';
    }
}

// 3. Ambil data pengajuan terbaru
$stmt = $pdo->prepare("SELECT * FROM `pengajuan` WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    die("Data pengajuan tidak ditemukan.");
}

$jenisLayanan = $row['jenis_layanan'] ?? 'STNK';
if (!in_array($jenisLayanan, ['STNK', 'BPKB', 'SERTIFIKAT_TANAH'], true)) {
    http_response_code(400);
    die("Jenis layanan tidak dikenali.");
}

// Decode sk_rujukan_json
$ruj = [];
if (!empty($row['sk_rujukan_json'])) {
    $dec = json_decode((string)$row['sk_rujukan_json'], true);
    if (is_array($dec)) $ruj = $dec;
}

// 4. Siapkan nilai tampilan (TANPA data dummy acak)
$tglSuratRaw   = !empty($row['sk_tanggal_surat']) ? $row['sk_tanggal_surat'] : date('Y-m-d');
$tsSurat       = strtotime($tglSuratRaw) ?: time();
$blnRomawi     = bulanRomawiSk((int)date('n', $tsSurat));
$tahunSurat    = date('Y', $tsSurat);
$tglSuratIndo  = formatTglIndoSk($tglSuratRaw);

$nomorSurat    = !empty($row['nomor_surat_resmi'])
    ? $row['nomor_surat_resmi']
    : "SK / " . str_pad((string)$row['id'], 3, '0', STR_PAD_LEFT) . " / {$blnRomawi} / {$tahunSurat} / Reskrim";

$rawPolsek = !empty($row['sk_sektor_polsek']) ? $row['sk_sektor_polsek'] : ($row['polsek_pengantar'] ?? '');
$sektorDefault = trim(preg_replace('/^\s*(\d+\.\s*)?(POLSEK|SEKTOR)\s+/i', '', $rawPolsek));
$sektorPolsek  = !empty($row['sk_sektor_polsek']) ? strtoupper($row['sk_sektor_polsek']) : strtoupper($sektorDefault);

$tglLaporanRaw  = !empty($row['sk_tanggal_laporan'])
    ? $row['sk_tanggal_laporan']
    : (!empty($row['bap_tanggal_lapor_polsek']) ? $row['bap_tanggal_lapor_polsek'] : (!empty($row['created_at']) ? date('Y-m-d', strtotime($row['created_at'])) : ''));
$tglLaporanIndo = formatTglIndoSk($tglLaporanRaw);
$jamLaporan     = !empty($row['sk_jam_laporan']) ? $row['sk_jam_laporan'] : (!empty($row['created_at']) ? date('H.i', strtotime($row['created_at'])) : '');

// Data Ranmor (STNK & BPKB)
$jenisKendaraan = !empty($row['jenis_kendaraan']) ? $row['jenis_kendaraan'] : '';
$merk           = !empty($row['merek']) ? $row['merek'] : '';
$tahunKendaraan = !empty($row['tahun_kendaraan']) ? $row['tahun_kendaraan'] : '';
$modelKendaraan = !empty($row['model_kendaraan']) ? $row['model_kendaraan'] : '';
$nopol          = !empty($row['nopol']) ? strtoupper($row['nopol']) : '';
$warna          = !empty($row['warna']) ? $row['warna'] : '';
$noRangka       = !empty($row['no_rangka']) ? strtoupper($row['no_rangka']) : '';
$noMesin        = !empty($row['no_mesin']) ? strtoupper($row['no_mesin']) : '';
$namaPemilik    = !empty($row['atas_nama_stnk']) ? $row['atas_nama_stnk'] : ($row['nama'] ?? '');
$alamat         = !empty($row['alamat_pemohon']) ? $row['alamat_pemohon'] : '';

// Data Sertifikat Tanah
$statusTanah    = !empty($row['status_tanah']) ? $row['status_tanah'] : 'Hak Milik (SHM)';
$noSertifikat   = !empty($row['nomor_sertifikat']) ? $row['nomor_sertifikat'] : '';
$luasTanah      = !empty($row['luas_tanah']) ? $row['luas_tanah'] : '';
$atasNamaHak    = !empty($row['atas_nama_hak']) ? $row['atas_nama_hak'] : ($row['nama'] ?? '');
$lokasiTanah    = !empty($row['lokasi_tanah']) ? $row['lokasi_tanah'] : '';

// Pejabat penandatangan
$kaurmintuNama       = !empty($row['sk_kaurmintu_nama']) ? $row['sk_kaurmintu_nama'] : '';
$kaurmintuPangkatNrp = !empty($row['sk_kaurmintu_pangkat_nrp']) ? $row['sk_kaurmintu_pangkat_nrp'] : '';
$kasatNama           = !empty($row['bap_kasat_nama']) ? $row['bap_kasat_nama'] : '';
$kasatPangkatNrp     = !empty($row['bap_kasat_pangkat_nrp']) ? $row['bap_kasat_pangkat_nrp'] : '';

// Rujukan BPKB (3 iklan koran + 3 bank bebas agunan) & Rujukan Sertifikat Tanah
$iklan1   = $ruj['iklan_1'] ?? '';
$iklan2   = $ruj['iklan_2'] ?? '';
$iklan3   = $ruj['iklan_3'] ?? '';
$bank1    = $ruj['bank_1'] ?? '';
$bank2    = $ruj['bank_2'] ?? '';
$bank3    = $ruj['bank_3'] ?? '';
$rujTanahB = $ruj['rujukan_b'] ?? '';
$rujTanahC = $ruj['rujukan_c'] ?? '';

$blankDot = '........................................';
$labelLayananTitle = $jenisLayanan === 'BPKB' ? 'BPKB' : ($jenisLayanan === 'SERTIFIKAT_TANAH' ? 'Sertifikat Tanah' : 'STNK');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Keterangan <?= htmlspecialchars($labelLayananTitle) ?> - <?= htmlspecialchars($row['nomor_verifikasi']) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=202612">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: <?= $jenisLayanan === 'STNK' ? "'Times New Roman', Times, serif" : "Arial, Helvetica, sans-serif" ?>;
            color: #000;
            background: #e2e8f0;
            margin: 0;
            padding: 18px;
            font-size: <?= $jenisLayanan === 'STNK' ? '12pt' : '9.8pt' ?>;
            line-height: <?= $jenisLayanan === 'STNK' ? '1.42' : '1.30' ?>;
        }

        /* Action Bar & Panel Edit (hanya tampil di layar, hilang saat Print A4) */
        .no-print {
            max-width: 210mm;
            margin: 0 auto 14px auto;
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
        }
        .action-bar {
            background: #002855;
            color: #fff;
            padding: 12px 18px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.18);
        }
        .btn-back, .btn-toggle, .btn-save, .btn-print {
            border: none;
            border-radius: 7px;
            padding: 8px 14px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-back   { background: rgba(255,255,255,0.15); color: #fff; border: 1px solid rgba(255,255,255,0.28); }
        .btn-toggle { background: #1e40af; color: #fff; }
        .btn-save   { background: #059669; color: #fff; }
        .btn-print  { background: #D4AF37; color: #001A33; }

        .notice-ok {
            background: #ecfdf5;
            border: 1px solid #10b981;
            color: #065f46;
            padding: 9px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            margin-top: 10px;
        }

        .edit-panel {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 16px 18px;
            margin-top: 10px;
            box-shadow: 0 2px 10px rgba(15,23,42,0.08);
        }
        .edit-panel h4 {
            margin: 0 0 10px;
            font-size: 14px;
            color: #002855;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 6px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }
        .form-group { display: flex; flex-direction: column; gap: 3px; }
        .form-group.span-2 { grid-column: span 2; }
        .form-group.span-3 { grid-column: span 3; }
        .form-group label {
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
        }
        .form-group input, .form-group textarea {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px 9px;
            font-size: 12.5px;
            font-family: inherit;
            color: #0f172a;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #002855;
        }
        .form-actions {
            margin-top: 12px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        /* Kertas A4 Resmi Dinas Polri */
        .paper {
            background: #fff;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: <?= $jenisLayanan === 'STNK' ? '18mm 20mm 18mm 22mm' : '13mm 18mm 12mm 20mm' ?>;
            box-shadow: 0 4px 18px rgba(0,0,0,0.16);
            position: relative;
        }

        /* Kop Dinas Kiri Atas — RESOR KOTA BATANG */
        .kop-wrap {
            display: inline-block;
            text-align: center;
            border-bottom: 1.5px solid #000;
            padding-bottom: 3px;
            margin-bottom: <?= $jenisLayanan === 'STNK' ? '14px' : '8px' ?>;
            min-width: 80mm;
        }
        .kop-wrap div {
            font-size: 10pt;
            font-weight: bold;
            line-height: 1.22;
            letter-spacing: 0.2px;
        }
        .kop-wrap .alamat-kop {
            font-size: 9pt;
            font-weight: bold;
        }

        .title-block {
            text-align: center;
            margin: <?= $jenisLayanan === 'STNK' ? '10px 0 18px 0' : '4px 0 10px 0' ?>;
        }
        .title-block img.logo-center {
            height: 44px;
            width: auto;
            display: block;
            margin: 0 auto 4px auto;
        }
        .title-block .judul {
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.6px;
            margin: 0;
        }
        .title-block .nomor {
            font-size: 10.5pt;
            font-weight: normal;
            margin: 2px 0 0 0;
        }

        .paragraf {
            text-align: justify;
            margin: 0 0 10px 0;
            text-indent: 12mm;
        }

        /* Daftar 1, 2, 3 untuk Format BPKB & Sertifikat Tanah */
        .num-list {
            margin: 0;
            padding-left: 18px;
        }
        .num-list > li {
            margin-bottom: 7px;
            text-align: justify;
            padding-left: 4px;
        }
        .alpha-list {
            list-style-type: lower-alpha;
            margin: 4px 0 2px 0;
            padding-left: 20px;
        }
        .alpha-list > li {
            margin-bottom: 4px;
            text-align: justify;
            padding-left: 4px;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px 12mm;
        }
        .table-data.nested {
            margin: 5px 0 6px 4px;
        }
        .table-data td {
            padding: <?= $jenisLayanan === 'STNK' ? '2.5px 4px' : '1.5px 4px' ?>;
            vertical-align: top;
        }
        .col-huruf { width: 22px; }
        .col-label { width: 125px; }
        .col-sep   { width: 14px; text-align: center; }
        .col-val   { padding-right: 6mm; }

        .ttd-wrap {
            margin-top: <?= $jenisLayanan === 'STNK' ? '24px' : '14px' ?>;
            display: flex;
            justify-content: flex-end;
            page-break-inside: avoid;
        }
        .ttd-box {
            width: 96mm;
            text-align: center;
            line-height: 1.3;
        }
        .ttd-space { height: <?= $jenisLayanan === 'STNK' ? '64px' : '50px' ?>; }
        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
        }

        @media print {
            @page { size: A4 portrait; margin: 0; }
            body { background: #fff; padding: 0; margin: 0; }
            .no-print { display: none !important; }
            .paper {
                width: 210mm;
                min-height: 297mm;
                margin: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<div class="no-print">
    <div class="action-bar">
        <div>
            <strong>SI PELITA &mdash; Surat Keterangan Kehilangan <?= htmlspecialchars($labelLayananTitle) ?> (DPB)</strong>
            <div style="font-size:11.5px; opacity:0.85;">Kode: <?= htmlspecialchars($row['nomor_verifikasi']) ?> | Pemohon: <?= escSk($row['nama'] ?? '-') ?></div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="dashboard_admin.php" class="btn-back">&larr; Dashboard Admin</a>
            <button type="button" onclick="toggleEditPanel()" class="btn-toggle" id="btnToggleEdit">Edit Data Surat</button>
            <button type="button" onclick="window.print()" class="btn-print">Cetak A4 / Simpan PDF</button>
        </div>
    </div>

    <?php if ($saveNotice !== ''): ?>
        <div class="notice-ok"><?= htmlspecialchars($saveNotice) ?></div>
    <?php endif; ?>

    <!-- PANEL EDIT DINAMIS SESUAI LAYANAN (STNK / BPKB / SERTIFIKAT TANAH) -->
    <form method="POST" action="cetak_surat.php?id=<?= (int)$row['id'] ?>" class="edit-panel" id="editPanel">
        <input type="hidden" name="action" value="save_sk">
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
        <h4>Lengkapi / Sesuaikan Data Surat Keterangan <?= htmlspecialchars($labelLayananTitle) ?> (Langsung Tampil pada Lembar A4 di Bawah)</h4>
        <div class="form-grid">
            <div class="form-group span-2">
                <label>Nomor Surat (SK / no / bln / thn / Reskrim)</label>
                <input type="text" name="nomor_surat_resmi" id="in_nomor" value="<?= escSk($nomorSurat) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>Tanggal Surat (Batang, ...)</label>
                <input type="date" name="sk_tanggal_surat" id="in_tgl_surat" value="<?= htmlspecialchars($tglSuratRaw) ?>" oninput="syncPreview()">
            </div>

            <?php if ($jenisLayanan === 'STNK'): ?>
                <div class="form-group">
                    <label>Sektor / Polsek Pelapor</label>
                    <input type="text" name="sk_sektor_polsek" id="in_sektor" placeholder="Contoh: BATANG / LIMPUNG / SUBAH" value="<?= escSk($sektorPolsek) ?>" oninput="syncPreview()">
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label>Tanggal Laporan Kehilangan</label>
                    <input type="date" name="sk_tanggal_laporan" id="in_tgl_lap" value="<?= htmlspecialchars($tglLaporanRaw) ?>" oninput="syncPreview()">
                </div>
            <?php endif; ?>

            <?php if ($jenisLayanan === 'STNK'): ?>
                <div class="form-group">
                    <label>Tanggal Laporan Polsek</label>
                    <input type="date" name="sk_tanggal_laporan" id="in_tgl_lap" value="<?= htmlspecialchars($tglLaporanRaw) ?>" oninput="syncPreview()">
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label>Jam Laporan (WIB)</label>
                <input type="text" name="sk_jam_laporan" id="in_jam_lap" placeholder="Contoh: 10.00" value="<?= escSk($jamLaporan) ?>" oninput="syncPreview()">
            </div>

            <?php if ($jenisLayanan === 'BPKB'): ?>
                <div class="form-group">
                    <label>Atas Nama BPKB</label>
                    <input type="text" name="atas_nama_stnk" id="in_nama" value="<?= escSk($namaPemilik) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group span-3">
                    <label>Rujukan 1b — Iklan Media Koran ke-1 (Nama Media, Hari, Tanggal)</label>
                    <input type="text" name="sk_iklan_1" id="in_iklan_1" placeholder="Contoh: Radar Pekalongan pada hari Senin, Tanggal 12 Oktober 2026" value="<?= escSk($iklan1) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group span-3">
                    <label>Rujukan 1b — Iklan Media Koran ke-2 (Nama Media, Hari, Tanggal)</label>
                    <input type="text" name="sk_iklan_2" id="in_iklan_2" placeholder="Contoh: Suara Merdeka pada hari Kamis, Tanggal 12 November 2026" value="<?= escSk($iklan2) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group span-3">
                    <label>Rujukan 1b — Iklan Media Koran ke-3 (Nama Media, Hari, Tanggal)</label>
                    <input type="text" name="sk_iklan_3" id="in_iklan_3" placeholder="Contoh: Suara Merdeka pada hari Sabtu, Tanggal 12 Desember 2026" value="<?= escSk($iklan3) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group span-3">
                    <label>Rujukan 1c — Surat Keterangan Bebas Agunan Bank I (Nama Bank, Unit, Tanggal)</label>
                    <input type="text" name="sk_bank_1" id="in_bank_1" placeholder="Contoh: Bank BRI Kantor Unit Batang Kota, Tanggal 20 November 2026" value="<?= escSk($bank1) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group span-3">
                    <label>Rujukan 1c — Surat Keterangan Bebas Agunan Bank II (Nama Bank, Unit, Tanggal)</label>
                    <input type="text" name="sk_bank_2" id="in_bank_2" placeholder="Contoh: Bank Mandiri Kantor Cabang Batang, Tanggal 21 November 2026" value="<?= escSk($bank2) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group span-3">
                    <label>Rujukan 1c — Surat Keterangan Bebas Agunan Bank III (Nama Bank, Unit, Tanggal)</label>
                    <input type="text" name="sk_bank_3" id="in_bank_3" placeholder="Contoh: Bank Jateng Cabang Batang, Tanggal 22 November 2026" value="<?= escSk($bank3) ?>" oninput="syncPreview()">
                </div>
            <?php elseif ($jenisLayanan === 'SERTIFIKAT_TANAH'): ?>
                <div class="form-group">
                    <label>Atas Nama Pemegang Hak</label>
                    <input type="text" name="atas_nama_hak" id="in_atas_nama_hak" value="<?= escSk($atasNamaHak) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group span-3">
                    <label>Rujukan 1b — SKPT BPN &amp; Surat Keterangan Desa</label>
                    <input type="text" name="sk_rujukan_b" id="in_ruj_b" placeholder="Contoh: SKPT Kantor Pertanahan Kab. Batang Nomor ... tanggal ... serta Surat Keterangan Kepala Desa ... tanggal ..." value="<?= escSk($rujTanahB) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group span-3">
                    <label>Rujukan 1c — Surat Pernyataan Tidak Sengketa &amp; Bebas Agunan</label>
                    <input type="text" name="sk_rujukan_c" id="in_ruj_c" placeholder="Contoh: Surat Pernyataan Tidak Sengketa bermaterai mengetahui Kepala Desa ... tanggal ... menerangkan sertifikat tidak sedang diagunkan/sengketa" value="<?= escSk($rujTanahC) ?>" oninput="syncPreview()">
                </div>
            <?php endif; ?>

            <?php if ($jenisLayanan === 'STNK' || $jenisLayanan === 'BPKB'): ?>
                <div class="form-group">
                    <label>a. Jenis <?= $jenisLayanan === 'BPKB' ? 'Kbm' : 'Kendaraan' ?></label>
                    <input type="text" name="jenis_kendaraan" id="in_jenis" placeholder="Contoh: Sepeda Motor / Mobil Penumpang" value="<?= escSk($jenisKendaraan) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>b. Merk</label>
                    <input type="text" name="merek" id="in_merk" placeholder="Contoh: HONDA / YAMAHA / TOYOTA" value="<?= escSk($merk) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>c. Tahun</label>
                    <input type="text" name="tahun_kendaraan" id="in_tahun" placeholder="Contoh: 2022" value="<?= escSk($tahunKendaraan) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>d. Model</label>
                    <input type="text" name="model_kendaraan" id="in_model" placeholder="Contoh: Solo / Matic / Minibus" value="<?= escSk($modelKendaraan) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>e. Nopol</label>
                    <input type="text" name="nopol" id="in_nopol" placeholder="Contoh: G 4567 XY" value="<?= escSk($nopol) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>f. Warna</label>
                    <input type="text" name="warna" id="in_warna" placeholder="Contoh: Hitam" value="<?= escSk($warna) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>g. No. Ka (Nomor Rangka)</label>
                    <input type="text" name="no_rangka" id="in_noka" value="<?= escSk($noRangka) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>h. No. Sin (Nomor Mesin)</label>
                    <input type="text" name="no_mesin" id="in_nosin" value="<?= escSk($noMesin) ?>" oninput="syncPreview()">
                </div>
                <?php if ($jenisLayanan === 'STNK'): ?>
                    <div class="form-group">
                        <label>i. Nama (Pemilik / STNK)</label>
                        <input type="text" name="atas_nama_stnk" id="in_nama" value="<?= escSk($namaPemilik) ?>" oninput="syncPreview()">
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="form-group">
                    <label>a. Status / Jenis Hak Tanah</label>
                    <input type="text" name="status_tanah" id="in_status_tanah" value="<?= escSk($statusTanah) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>b. Nomor Sertifikat / NIB</label>
                    <input type="text" name="nomor_sertifikat" id="in_no_sertif" value="<?= escSk($noSertifikat) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>c. Luas Tanah (m2)</label>
                    <input type="text" name="luas_tanah" id="in_luas_tanah" value="<?= escSk($luasTanah) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group span-3">
                    <label>e. Lokasi / Letak Tanah</label>
                    <input type="text" name="lokasi_tanah" id="in_lokasi_tanah" value="<?= escSk($lokasiTanah) ?>" oninput="syncPreview()">
                </div>
            <?php endif; ?>

            <div class="form-group span-3">
                <label>Alamat Lengkap</label>
                <input type="text" name="alamat_pemohon" id="in_alamat" placeholder="Alamat lengkap sesuai STNK / BPKB / KTP" value="<?= escSk($alamat) ?>" oninput="syncPreview()">
            </div>

            <?php if ($jenisLayanan === 'STNK'): ?>
                <div class="form-group span-2">
                    <label>Nama Pejabat KAURMINTU</label>
                    <input type="text" name="sk_kaurmintu_nama" id="in_kaur_nama" placeholder="Nama lengkap & gelar pejabat KAURMINTU" value="<?= escSk($kaurmintuNama) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>Pangkat / NRP KAURMINTU</label>
                    <input type="text" name="sk_kaurmintu_pangkat_nrp" id="in_kaur_pangkat" placeholder="Contoh: AIPTU NRP 78100523" value="<?= escSk($kaurmintuPangkatNrp) ?>" oninput="syncPreview()">
                </div>
            <?php else: ?>
                <div class="form-group span-2">
                    <label>Nama Pejabat KASAT RESKRIM</label>
                    <input type="text" name="bap_kasat_nama" id="in_kasat_nama" placeholder="Contoh: KOMPOL BINTORO THIO PRATAMA, S.I.K., M.H., CPHR." value="<?= escSk($kasatNama) ?>" oninput="syncPreview()">
                </div>
                <div class="form-group">
                    <label>Pangkat / NRP KASAT RESKRIM</label>
                    <input type="text" name="bap_kasat_pangkat_nrp" id="in_kasat_pangkat" placeholder="Contoh: KOMPOL NRP xxxxxxxx" value="<?= escSk($kasatPangkatNrp) ?>" oninput="syncPreview()">
                </div>
            <?php endif; ?>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-save">Simpan Data ke Database</button>
            <button type="button" onclick="window.print()" class="btn-print">Cetak Surat A4</button>
        </div>
    </form>
</div>

<?php if ($jenisLayanan === 'STNK'): ?>
<!-- ====================================================================== -->
<!-- FORMAT 1: SURAT – KETERANGAN KEHILANGAN STNK (DPB - KAURMINTU)         -->
<!-- ====================================================================== -->
<div class="paper">
    <div class="kop-wrap">
        <div>KEPOLISIAN NEGARA REPUBLIK INDONESIA</div>
        <div>DAERAH JAWA TENGAH</div>
        <div>RESOR KOTA BATANG</div>
    </div>

    <div class="title-block">
        <p class="judul">SURAT &ndash; KETERANGAN</p>
        <p class="nomor">NOMOR : <span id="out_nomor"><?= escSk($nomorSurat) ?></span></p>
    </div>

    <p class="paragraf">
        Menunjuk surat tanda laporan kehilangan barang dari RESOR KOTA BATANG, SEKTOR <span id="out_sektor"><?= escSk($sektorPolsek !== '' ? $sektorPolsek : '................') ?></span>, tanggal <span id="out_tgl_lap"><?= escSk($tglLaporanIndo !== '' ? $tglLaporanIndo : '................') ?></span> sekira pukul <span id="out_jam_lap"><?= escSk($jamLaporan !== '' ? $jamLaporan : '........') ?></span> WIB, tentang kehilangan barang STNK.
    </p>
    <p class="paragraf">
        Setelah dilakukan pengecekan dalam daftar pencarian barang ( DPB ) Sat Reskrim Polres Batang bahwa :
    </p>

    <table class="table-data">
        <tr><td class="col-huruf">a.</td><td class="col-label">Jenis</td><td class="col-sep">:</td><td class="col-val" id="out_jenis"><?= escSk($jenisKendaraan !== '' ? $jenisKendaraan : $blankDot) ?></td></tr>
        <tr><td class="col-huruf">b.</td><td class="col-label">Merk</td><td class="col-sep">:</td><td class="col-val" id="out_merk"><?= escSk($merk !== '' ? $merk : $blankDot) ?></td></tr>
        <tr><td class="col-huruf">c.</td><td class="col-label">Tahun</td><td class="col-sep">:</td><td class="col-val" id="out_tahun"><?= escSk($tahunKendaraan !== '' ? $tahunKendaraan : $blankDot) ?></td></tr>
        <tr><td class="col-huruf">d.</td><td class="col-label">Model</td><td class="col-sep">:</td><td class="col-val" id="out_model"><?= escSk($modelKendaraan !== '' ? $modelKendaraan : $blankDot) ?></td></tr>
        <tr><td class="col-huruf">e.</td><td class="col-label">Nopol</td><td class="col-sep">:</td><td class="col-val" id="out_nopol"><strong><?= escSk($nopol !== '' ? $nopol : $blankDot) ?></strong></td></tr>
        <tr><td class="col-huruf">f.</td><td class="col-label">Warna</td><td class="col-sep">:</td><td class="col-val" id="out_warna"><?= escSk($warna !== '' ? $warna : $blankDot) ?></td></tr>
        <tr><td class="col-huruf">g.</td><td class="col-label">No. Ka</td><td class="col-sep">:</td><td class="col-val" id="out_noka"><?= escSk($noRangka !== '' ? $noRangka : $blankDot) ?></td></tr>
        <tr><td class="col-huruf">h.</td><td class="col-label">No. Sin</td><td class="col-sep">:</td><td class="col-val" id="out_nosin"><?= escSk($noMesin !== '' ? $noMesin : $blankDot) ?></td></tr>
        <tr><td class="col-huruf">i.</td><td class="col-label">Nama</td><td class="col-sep">:</td><td class="col-val" id="out_nama"><?= escSk($namaPemilik !== '' ? $namaPemilik : $blankDot) ?></td></tr>
        <tr><td class="col-huruf">j.</td><td class="col-label">Alamat</td><td class="col-sep">:</td><td class="col-val" id="out_alamat"><?= escSk($alamat !== '' ? $alamat : $blankDot) ?></td></tr>
    </table>

    <p class="paragraf">
        Adalah tidak termasuk dalam daftar pencarian barang ( DPB ) Sat Reskrim Polres Batang.
    </p>
    <p class="paragraf">
        Demikian surat keterangan ini dibuat dengan sebenarnya dan guna seperlunya.
    </p>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Batang, <span id="out_tgl_surat"><?= escSk($tglSuratIndo) ?></span></div>
            <div>a.n KASATRESKRIM</div>
            <div><strong>KAURMINTU</strong></div>
            <div class="ttd-space"></div>
            <div class="ttd-nama" id="out_kaur_nama"><?= escSk($kaurmintuNama !== '' ? $kaurmintuNama : '___________________________') ?></div>
            <div id="out_kaur_pangkat"><?= escSk($kaurmintuPangkatNrp) ?></div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ====================================================================== -->
<!-- FORMAT 2: SURAT KETERANGAN KEHILANGAN BPKB & SERTIFIKAT TANAH (KASAT)  -->
<!-- ====================================================================== -->
<div class="paper">
    <div class="kop-wrap">
        <div>KEPOLISIAN NEGARA REPUBLIK INDONESIA</div>
        <div>DAERAH JAWA TENGAH</div>
        <div>RESOR KOTA BATANG</div>
        <div class="alamat-kop">Jalan Gajah Mada 200 Batang 51211</div>
    </div>

    <div class="title-block">
        <img src="assets/img/logo.png?v=202612" alt="Logo SI PELITA" class="logo-center">
        <p class="judul">SURAT KETERANGAN</p>
        <p class="nomor">No. Pol : <span id="out_nomor"><?= escSk($nomorSurat) ?></span></p>
    </div>

    <ol class="num-list">
        <li>
            Rujukan :
            <ol class="alpha-list">
                <li>
                    Surat Tanda Laporan Kehilangan Barang dari RESOR KOTA BATANG, Tanggal <span id="out_tgl_lap"><?= escSk($tglLaporanIndo !== '' ? $tglLaporanIndo : '................') ?></span>, Sekira Pukul <span id="out_jam_lap"><?= escSk($jamLaporan !== '' ? $jamLaporan : '........') ?></span> Wib, tentang Kehilangan berupa <?= $jenisLayanan === 'BPKB' ? 'BPKB' : 'Sertifikat Tanah' ?> atas nama <span id="out_ruj_nama"><?= escSk(($jenisLayanan === 'BPKB' ? $namaPemilik : $atasNamaHak) ?: '................') ?></span> Alamat <span id="out_ruj_alamat"><?= escSk($alamat !== '' ? $alamat : '................') ?></span>.
                </li>
                <?php if ($jenisLayanan === 'BPKB'): ?>
                    <li>
                        Iklan <span id="out_iklan_1"><?= escSk($iklan1 !== '' ? $iklan1 : 'nama media koran .... pada hari ...., Tanggal ... bulan .... tahun ....') ?></span>,
                        Iklan <span id="out_iklan_2"><?= escSk($iklan2 !== '' ? $iklan2 : 'nama media koran .... pada hari ...., Tanggal ... bulan .... tahun ....') ?></span>,
                        Iklan <span id="out_iklan_3"><?= escSk($iklan3 !== '' ? $iklan3 : 'nama media koran .... pada hari ...., Tanggal ... bulan .... tahun ....') ?></span>.
                    </li>
                    <li>
                        Surat Keterangan dari <span id="out_bank_1"><?= escSk($bank1 !== '' ? $bank1 : 'Bank I Kantor Unit ...., Tanggal ....') ?></span>,
                        Surat Keterangan dari <span id="out_bank_2"><?= escSk($bank2 !== '' ? $bank2 : 'Bank II Kantor Unit ...., Tanggal ....') ?></span>,
                        dari <span id="out_bank_3"><?= escSk($bank3 !== '' ? $bank3 : 'Bank III Kantor Unit ...., Tanggal ....') ?></span> menerangkan bahwa BPKB tersebut tidak dijaminkan pada Bank tersebut diatas.
                    </li>
                <?php else: ?>
                    <li>
                        <span id="out_ruj_b"><?= escSk($rujTanahB !== '' ? $rujTanahB : 'Surat Keterangan Pendaftaran Tanah (SKPT) dari Kantor Pertanahan / BPN Kabupaten Batang dan Surat Keterangan dari Kepala Desa / Kelurahan setempat.') ?></span>
                    </li>
                    <li>
                        <span id="out_ruj_c"><?= escSk($rujTanahC !== '' ? $rujTanahC : 'Surat Pernyataan Tidak Sengketa bermaterai mengetahui Kepala Desa / Lurah menerangkan bahwa Sertifikat Tanah tersebut tidak dalam sengketa maupun agunan pada pihak manapun.') ?></span>
                    </li>
                <?php endif; ?>
            </ol>
        </li>

        <li>
            Setelah dilakukan pengecekan dalam Daftar Pencarian Barang ( DPB ) Sat Reskrim Polresta Batang bahwa :
            <?php if ($jenisLayanan === 'BPKB'): ?>
                <table class="table-data nested">
                    <tr><td class="col-huruf">a.</td><td class="col-label">Jenis Kbm</td><td class="col-sep">:</td><td class="col-val" id="out_jenis"><?= escSk($jenisKendaraan !== '' ? $jenisKendaraan : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">b.</td><td class="col-label">Merk</td><td class="col-sep">:</td><td class="col-val" id="out_merk"><?= escSk($merk !== '' ? $merk : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">c.</td><td class="col-label">Tahun</td><td class="col-sep">:</td><td class="col-val" id="out_tahun"><?= escSk($tahunKendaraan !== '' ? $tahunKendaraan : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">d.</td><td class="col-label">Model</td><td class="col-sep">:</td><td class="col-val" id="out_model"><?= escSk($modelKendaraan !== '' ? $modelKendaraan : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">e.</td><td class="col-label">Nopol</td><td class="col-sep">:</td><td class="col-val" id="out_nopol"><strong><?= escSk($nopol !== '' ? $nopol : $blankDot) ?></strong></td></tr>
                    <tr><td class="col-huruf">f.</td><td class="col-label">Warna</td><td class="col-sep">:</td><td class="col-val" id="out_warna"><?= escSk($warna !== '' ? $warna : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">g.</td><td class="col-label">Noka</td><td class="col-sep">:</td><td class="col-val" id="out_noka"><?= escSk($noRangka !== '' ? $noRangka : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">h.</td><td class="col-label">Nosin</td><td class="col-sep">:</td><td class="col-val" id="out_nosin"><?= escSk($noMesin !== '' ? $noMesin : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">i.</td><td class="col-label">Atas Nama</td><td class="col-sep">:</td><td class="col-val" id="out_nama"><?= escSk($namaPemilik !== '' ? $namaPemilik : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">j.</td><td class="col-label">Alamat</td><td class="col-sep">:</td><td class="col-val" id="out_alamat"><?= escSk($alamat !== '' ? $alamat : $blankDot) ?></td></tr>
                </table>
            <?php else: ?>
                <table class="table-data nested">
                    <tr><td class="col-huruf">a.</td><td class="col-label">Jenis / Status Hak</td><td class="col-sep">:</td><td class="col-val" id="out_status_tanah"><?= escSk($statusTanah !== '' ? $statusTanah : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">b.</td><td class="col-label">No. Sertifikat / NIB</td><td class="col-sep">:</td><td class="col-val" id="out_no_sertif"><strong><?= escSk($noSertifikat !== '' ? $noSertifikat : $blankDot) ?></strong></td></tr>
                    <tr><td class="col-huruf">c.</td><td class="col-label">Luas Tanah</td><td class="col-sep">:</td><td class="col-val" id="out_luas_tanah"><?= escSk($luasTanah !== '' ? $luasTanah . ' m2' : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">d.</td><td class="col-label">Atas Nama</td><td class="col-sep">:</td><td class="col-val" id="out_atas_nama_hak"><?= escSk($atasNamaHak !== '' ? $atasNamaHak : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">e.</td><td class="col-label">Lokasi Tanah</td><td class="col-sep">:</td><td class="col-val" id="out_lokasi_tanah"><?= escSk($lokasiTanah !== '' ? $lokasiTanah : $blankDot) ?></td></tr>
                    <tr><td class="col-huruf">f.</td><td class="col-label">Alamat Pemohon</td><td class="col-sep">:</td><td class="col-val" id="out_alamat"><?= escSk($alamat !== '' ? $alamat : $blankDot) ?></td></tr>
                </table>
            <?php endif; ?>
            <p style="margin:6px 0 0 0;">
                Adalah tidak termasuk dalam Daftar Pencarian Barang ( DPB ) Sat Reskrim Polresta Batang.
            </p>
        </li>

        <li>
            Demikian Surat Keterangan ini dibuat dengan sebenarnya dan guna seperlunya.
        </li>
    </ol>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Batang, <span id="out_tgl_surat"><?= escSk($tglSuratIndo) ?></span></div>
            <div>a.n. KEPALA KEPOLISIAN RESOR KOTA BATANG</div>
            <div><strong>KASAT RESKRIM</strong></div>
            <div class="ttd-space"></div>
            <div class="ttd-nama" id="out_kasat_nama"><?= escSk($kasatNama !== '' ? $kasatNama : '___________________________') ?></div>
            <div id="out_kasat_pangkat"><?= escSk($kasatPangkatNrp) ?></div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const BULAN_ID = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BLANK_DOT = '........................................';
const JENIS_LAYANAN = <?= json_encode($jenisLayanan) ?>;

function fmtTgl(ymd) {
    if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '................';
    const [y, m, d] = ymd.split('-');
    return `${d} ${BULAN_ID[parseInt(m, 10)] || ''} ${y}`;
}

function toggleEditPanel() {
    const p = document.getElementById('editPanel');
    p.style.display = (p.style.display === 'none') ? 'block' : 'none';
}

function setTxt(id, text) {
    const el = document.getElementById(id);
    if (el) el.textContent = text;
}

function syncPreview() {
    const val = (id) => (document.getElementById(id)?.value || '').trim();
    setTxt('out_nomor', val('in_nomor') || 'SK / ... / ... / ... / Reskrim');
    setTxt('out_tgl_lap', fmtTgl(val('in_tgl_lap')));
    setTxt('out_jam_lap', val('in_jam_lap') || '........');
    setTxt('out_tgl_surat', fmtTgl(val('in_tgl_surat')));
    setTxt('out_alamat', val('in_alamat') || BLANK_DOT);
    setTxt('out_ruj_alamat', val('in_alamat') || '................');

    if (JENIS_LAYANAN === 'STNK') {
        setTxt('out_sektor', (val('in_sektor') || '................').toUpperCase());
        setTxt('out_kaur_nama', val('in_kaur_nama') || '___________________________');
        setTxt('out_kaur_pangkat', val('in_kaur_pangkat'));
    } else {
        setTxt('out_kasat_nama', val('in_kasat_nama') || '___________________________');
        setTxt('out_kasat_pangkat', val('in_kasat_pangkat'));
    }

    if (JENIS_LAYANAN === 'STNK' || JENIS_LAYANAN === 'BPKB') {
        setTxt('out_jenis', val('in_jenis') || BLANK_DOT);
        setTxt('out_merk', val('in_merk') || BLANK_DOT);
        setTxt('out_tahun', val('in_tahun') || BLANK_DOT);
        setTxt('out_model', val('in_model') || BLANK_DOT);
        const nopolEl = document.getElementById('out_nopol');
        if (nopolEl) nopolEl.innerHTML = '<strong>' + (val('in_nopol').toUpperCase() || BLANK_DOT) + '</strong>';
        setTxt('out_warna', val('in_warna') || BLANK_DOT);
        setTxt('out_noka', val('in_noka').toUpperCase() || BLANK_DOT);
        setTxt('out_nosin', val('in_nosin').toUpperCase() || BLANK_DOT);
        setTxt('out_nama', val('in_nama') || BLANK_DOT);
        setTxt('out_ruj_nama', val('in_nama') || '................');
    }

    if (JENIS_LAYANAN === 'BPKB') {
        setTxt('out_iklan_1', val('in_iklan_1') || 'nama media koran .... pada hari ...., Tanggal ... bulan .... tahun ....');
        setTxt('out_iklan_2', val('in_iklan_2') || 'nama media koran .... pada hari ...., Tanggal ... bulan .... tahun ....');
        setTxt('out_iklan_3', val('in_iklan_3') || 'nama media koran .... pada hari ...., Tanggal ... bulan .... tahun ....');
        setTxt('out_bank_1', val('in_bank_1') || 'Bank I Kantor Unit ...., Tanggal ....');
        setTxt('out_bank_2', val('in_bank_2') || 'Bank II Kantor Unit ...., Tanggal ....');
        setTxt('out_bank_3', val('in_bank_3') || 'Bank III Kantor Unit ...., Tanggal ....');
    }

    if (JENIS_LAYANAN === 'SERTIFIKAT_TANAH') {
        setTxt('out_status_tanah', val('in_status_tanah') || BLANK_DOT);
        const nsEl = document.getElementById('out_no_sertif');
        if (nsEl) nsEl.innerHTML = '<strong>' + (val('in_no_sertif') || BLANK_DOT) + '</strong>';
        setTxt('out_luas_tanah', val('in_luas_tanah') ? (val('in_luas_tanah') + ' m2') : BLANK_DOT);
        setTxt('out_atas_nama_hak', val('in_atas_nama_hak') || BLANK_DOT);
        setTxt('out_ruj_nama', val('in_atas_nama_hak') || '................');
        setTxt('out_lokasi_tanah', val('in_lokasi_tanah') || BLANK_DOT);
        setTxt('out_ruj_b', val('in_ruj_b') || 'Surat Keterangan Pendaftaran Tanah (SKPT) dari Kantor Pertanahan / BPN Kabupaten Batang dan Surat Keterangan dari Kepala Desa / Kelurahan setempat.');
        setTxt('out_ruj_c', val('in_ruj_c') || 'Surat Pernyataan Tidak Sengketa bermaterai mengetahui Kepala Desa / Lurah menerangkan bahwa Sertifikat Tanah tersebut tidak dalam sengketa maupun agunan pada pihak manapun.');
    }
}
</script>
</body>
</html>
