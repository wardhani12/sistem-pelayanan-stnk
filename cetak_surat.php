<?php
/**
 * Format Cetak Resmi SURAT – KETERANGAN (Cek DPB Kehilangan STNK)
 * KEPOLISIAN NEGARA REPUBLIK INDONESIA - DAERAH JAWA TENGAH - RESOR KOTA BATANG
 * SI PELITA - Satreskrim Polresta Batang
 * Dicetak khusus oleh Petugas / Admin Satreskrim (HTTP 403 untuk non-admin)
 * Bebas data contoh/dummy — dilengkapi panel edit & simpan langsung sebelum cetak A4.
 */
require_once __DIR__ . '/koneksi.php';

// 1. Pastikan hanya admin yang dapat mengakses dan mencetak dokumen resmi ini
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    die("<div style='font-family:sans-serif; text-align:center; padding:50px;'>
        <h2 style='color:#dc2626;'>Akses Ditolak!</h2>
        <p>Halaman cetak Surat Keterangan Kehilangan STNK hanya dapat diakses oleh Administrator / Petugas Satreskrim Polresta Batang.</p>
        <p>Masyarakat dipersilakan mengambil berkas fisik asli di kantor Satreskrim Polresta Batang.</p>
        <a href='login.php' style='display:inline-block; padding:10px 20px; background:#002855; color:#fff; text-decoration:none; border-radius:8px;'>Login Petugas</a>
    </div>");
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if (!$id) {
    http_response_code(400);
    die("ID pengajuan tidak valid.");
}

// Helper format bulan Romawi & tanggal Indonesia resmi (tanpa nama hari)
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
        'alamat_pemohon'           => trim((string)($_POST['alamat_pemohon'] ?? '')),
        'sk_tanggal_surat'         => trim((string)($_POST['sk_tanggal_surat'] ?? '')) ?: null,
        'sk_kaurmintu_nama'        => trim((string)($_POST['sk_kaurmintu_nama'] ?? '')),
        'sk_kaurmintu_pangkat_nrp' => trim((string)($_POST['sk_kaurmintu_pangkat_nrp'] ?? '')),
    ];

    $setParts = [];
    $params = ['id' => $id];
    foreach ($candidateUpdates as $col => $val) {
        if (in_array($col, $existingCols, true)) {
            $setParts[] = "`{$col}` = :{$col}";
            $params[$col] = ($val === '') ? null : $val;
        }
    }

    if (!empty($setParts)) {
        $sqlUpd = "UPDATE `pengajuan` SET " . implode(', ', $setParts) . " WHERE `id` = :id AND (`jenis_layanan` = 'STNK' OR `jenis_layanan` IS NULL)";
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

if (($row['jenis_layanan'] ?? 'STNK') !== 'STNK') {
    http_response_code(400);
    die("Format cetak Surat Keterangan ini khusus untuk layanan Kehilangan STNK. Untuk BPKB dan Sertifikat Tanah gunakan cetak BAP.");
}

// 4. Siapkan nilai tampilan (TANPA data contoh/dummy acak)
$tglSuratRaw   = !empty($row['sk_tanggal_surat']) ? $row['sk_tanggal_surat'] : date('Y-m-d');
$tsSurat       = strtotime($tglSuratRaw) ?: time();
$blnRomawi     = bulanRomawiSk((int)date('n', $tsSurat));
$tahunSurat    = date('Y', $tsSurat);
$tglSuratIndo  = formatTglIndoSk($tglSuratRaw);

$nomorSurat    = !empty($row['nomor_surat_resmi'])
    ? $row['nomor_surat_resmi']
    : "SK/ " . str_pad((string)$row['id'], 3, '0', STR_PAD_LEFT) . " / {$blnRomawi} / {$tahunSurat} / RESKRIM";

// Bentuk nama Sektor Polsek dari sk_sektor_polsek atau polsek_pengantar
$rawPolsek = !empty($row['sk_sektor_polsek']) ? $row['sk_sektor_polsek'] : ($row['polsek_pengantar'] ?? '');
$sektorDefault = trim(preg_replace('/^\s*(\d+\.\s*)?(POLSEK|SEKTOR)\s+/i', '', $rawPolsek));
$sektorPolsek  = !empty($row['sk_sektor_polsek']) ? strtoupper($row['sk_sektor_polsek']) : strtoupper($sektorDefault);

$tglLaporanRaw  = !empty($row['sk_tanggal_laporan']) ? $row['sk_tanggal_laporan'] : (!empty($row['created_at']) ? date('Y-m-d', strtotime($row['created_at'])) : '');
$tglLaporanIndo = formatTglIndoSk($tglLaporanRaw);
$jamLaporan     = !empty($row['sk_jam_laporan']) ? $row['sk_jam_laporan'] : (!empty($row['created_at']) ? date('H.i', strtotime($row['created_at'])) : '');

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

$kaurmintuNama       = !empty($row['sk_kaurmintu_nama']) ? $row['sk_kaurmintu_nama'] : '';
$kaurmintuPangkatNrp = !empty($row['sk_kaurmintu_pangkat_nrp']) ? $row['sk_kaurmintu_pangkat_nrp'] : '';

$blankDot = '........................................';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Keterangan STNK - <?= htmlspecialchars($row['nomor_verifikasi']) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=202612">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #e2e8f0;
            margin: 0;
            padding: 18px;
            font-size: 12pt;
            line-height: 1.45;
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
            padding: 20mm 22mm 20mm 25mm;
            box-shadow: 0 4px 18px rgba(0,0,0,0.16);
            position: relative;
        }

        /* Kop Dinas Kiri Atas sesuai Tata Naskah Dinas Polri */
        .kop-wrap {
            display: inline-block;
            text-align: center;
            border-bottom: 1.5px solid #000;
            padding-bottom: 4px;
            margin-bottom: 18px;
            min-width: 78mm;
        }
        .kop-wrap div {
            font-size: 11pt;
            font-weight: bold;
            line-height: 1.25;
            letter-spacing: 0.2px;
        }

        .title-block {
            text-align: center;
            margin: 14px 0 20px 0;
        }
        .title-block .judul {
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.8px;
            margin: 0;
        }
        .title-block .nomor {
            font-size: 12pt;
            font-weight: normal;
            margin: 4px 0 0 0;
        }

        .paragraf {
            text-align: justify;
            margin: 0 0 10px 0;
            text-indent: 12mm;
        }
        .paragraf.no-indent {
            text-indent: 0;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 14px 12mm;
        }
        .table-data td {
            padding: 3px 4px;
            vertical-align: top;
            font-size: 12pt;
        }
        .col-huruf { width: 22px; }
        .col-label { width: 115px; }
        .col-sep   { width: 14px; text-align: center; }
        .col-val   { padding-right: 12mm; }

        .ttd-wrap {
            margin-top: 28px;
            display: flex;
            justify-content: flex-end;
            page-break-inside: avoid;
        }
        .ttd-box {
            width: 82mm;
            text-align: center;
            font-size: 12pt;
            line-height: 1.35;
        }
        .ttd-space { height: 68px; }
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
            <strong>SI PELITA — Surat Keterangan Kehilangan STNK (DPB)</strong>
            <div style="font-size:11.5px; opacity:0.85;">Kode: <?= htmlspecialchars($row['nomor_verifikasi']) ?> | Pemohon: <?= htmlspecialchars($row['nama'] ?? '-') ?></div>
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

    <form method="POST" action="cetak_surat.php?id=<?= (int)$row['id'] ?>" class="edit-panel" id="editPanel">
        <input type="hidden" name="action" value="save_sk">
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
        <h4>Lengkapi / Sesuaikan Data Surat Keterangan (Tampil Langsung di Lembar A4 di Bawah)</h4>
        <div class="form-grid">
            <div class="form-group span-2">
                <label>Nomor Surat (SK/ no / bln / thn / RESKRIM)</label>
                <input type="text" name="nomor_surat_resmi" id="in_nomor" value="<?= htmlspecialchars($nomorSurat) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>Tanggal Surat (Batang, ...)</label>
                <input type="date" name="sk_tanggal_surat" id="in_tgl_surat" value="<?= htmlspecialchars($tglSuratRaw) ?>" oninput="syncPreview()">
            </div>

            <div class="form-group">
                <label>Sektor / Polsek Pelapor</label>
                <input type="text" name="sk_sektor_polsek" id="in_sektor" placeholder="Contoh: BATANG / LIMPUNG / SUBAH" value="<?= htmlspecialchars($sektorPolsek) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>Tanggal Laporan Polsek</label>
                <input type="date" name="sk_tanggal_laporan" id="in_tgl_lap" value="<?= htmlspecialchars($tglLaporanRaw) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>Jam Laporan (WIB)</label>
                <input type="text" name="sk_jam_laporan" id="in_jam_lap" placeholder="Contoh: 10.00" value="<?= htmlspecialchars($jamLaporan) ?>" oninput="syncPreview()">
            </div>

            <div class="form-group">
                <label>a. Jenis Kendaraan</label>
                <input type="text" name="jenis_kendaraan" id="in_jenis" placeholder="Contoh: Sepeda Motor / Mobil Penumpang" value="<?= htmlspecialchars($jenisKendaraan) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>b. Merk</label>
                <input type="text" name="merek" id="in_merk" placeholder="Contoh: HONDA / YAMAHA / TOYOTA" value="<?= htmlspecialchars($merk) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>c. Tahun</label>
                <input type="text" name="tahun_kendaraan" id="in_tahun" placeholder="Contoh: 2022" value="<?= htmlspecialchars($tahunKendaraan) ?>" oninput="syncPreview()">
            </div>

            <div class="form-group">
                <label>d. Model</label>
                <input type="text" name="model_kendaraan" id="in_model" placeholder="Contoh: Solo / Matic / Minibus" value="<?= htmlspecialchars($modelKendaraan) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>e. Nopol</label>
                <input type="text" name="nopol" id="in_nopol" placeholder="Contoh: G 4567 XY" value="<?= htmlspecialchars($nopol) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>f. Warna</label>
                <input type="text" name="warna" id="in_warna" placeholder="Contoh: Hitam" value="<?= htmlspecialchars($warna) ?>" oninput="syncPreview()">
            </div>

            <div class="form-group">
                <label>g. No. Ka (Nomor Rangka)</label>
                <input type="text" name="no_rangka" id="in_noka" value="<?= htmlspecialchars($noRangka) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>h. No. Sin (Nomor Mesin)</label>
                <input type="text" name="no_mesin" id="in_nosin" value="<?= htmlspecialchars($noMesin) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>i. Nama (Pemilik / STNK)</label>
                <input type="text" name="atas_nama_stnk" id="in_nama" value="<?= htmlspecialchars($namaPemilik) ?>" oninput="syncPreview()">
            </div>

            <div class="form-group span-3">
                <label>j. Alamat</label>
                <input type="text" name="alamat_pemohon" id="in_alamat" placeholder="Alamat lengkap sesuai STNK / KTP" value="<?= htmlspecialchars($alamat) ?>" oninput="syncPreview()">
            </div>

            <div class="form-group span-2">
                <label>Nama Pejabat KAURMINTU</label>
                <input type="text" name="sk_kaurmintu_nama" id="in_kaur_nama" placeholder="Nama lengkap & gelar pejabat KAURMINTU" value="<?= htmlspecialchars($kaurmintuNama) ?>" oninput="syncPreview()">
            </div>
            <div class="form-group">
                <label>Pangkat / NRP KAURMINTU</label>
                <input type="text" name="sk_kaurmintu_pangkat_nrp" id="in_kaur_pangkat" placeholder="Contoh: AIPTU NRP 78100523" value="<?= htmlspecialchars($kaurmintuPangkatNrp) ?>" oninput="syncPreview()">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-save">Simpan Data ke Database</button>
            <button type="button" onclick="window.print()" class="btn-print">Cetak Surat A4</button>
        </div>
    </form>
</div>

<!-- LEMBAR CETAK A4 RESMI SESUAI FORMAT SATRESKRIM POLRESTA BATANG -->
<div class="paper">
    <div class="kop-wrap">
        <div>KEPOLISIAN NEGARA REPUBLIK INDONESIA</div>
        <div>DAERAH JAWA TENGAH</div>
        <div>RESOR KOTA BATANG</div>
    </div>

    <div class="title-block">
        <p class="judul">SURAT &ndash; KETERANGAN</p>
        <p class="nomor">NOMOR : <span id="out_nomor"><?= htmlspecialchars($nomorSurat) ?></span></p>
    </div>

    <p class="paragraf">
        Menunjuk surat tanda laporan kehilangan barang dari RESOR KOTA BATANG, SEKTOR <span id="out_sektor"><?= htmlspecialchars($sektorPolsek !== '' ? $sektorPolsek : '................') ?></span>, tanggal <span id="out_tgl_lap"><?= htmlspecialchars($tglLaporanIndo !== '' ? $tglLaporanIndo : '................') ?></span> sekira pukul <span id="out_jam_lap"><?= htmlspecialchars($jamLaporan !== '' ? $jamLaporan : '........') ?></span> WIB, tentang kehilangan barang STNK.
    </p>
    <p class="paragraf">
        Setelah dilakukan pengecekan dalam daftar pencarian barang ( DPB ) Sat Reskrim Polres Batang bahwa :
    </p>

    <table class="table-data">
        <tr>
            <td class="col-huruf">a.</td>
            <td class="col-label">Jenis</td>
            <td class="col-sep">:</td>
            <td class="col-val" id="out_jenis"><?= htmlspecialchars($jenisKendaraan !== '' ? $jenisKendaraan : $blankDot) ?></td>
        </tr>
        <tr>
            <td class="col-huruf">b.</td>
            <td class="col-label">Merk</td>
            <td class="col-sep">:</td>
            <td class="col-val" id="out_merk"><?= htmlspecialchars($merk !== '' ? $merk : $blankDot) ?></td>
        </tr>
        <tr>
            <td class="col-huruf">c.</td>
            <td class="col-label">Tahun</td>
            <td class="col-sep">:</td>
            <td class="col-val" id="out_tahun"><?= htmlspecialchars($tahunKendaraan !== '' ? $tahunKendaraan : $blankDot) ?></td>
        </tr>
        <tr>
            <td class="col-huruf">d.</td>
            <td class="col-label">Model</td>
            <td class="col-sep">:</td>
            <td class="col-val" id="out_model"><?= htmlspecialchars($modelKendaraan !== '' ? $modelKendaraan : $blankDot) ?></td>
        </tr>
        <tr>
            <td class="col-huruf">e.</td>
            <td class="col-label">Nopol</td>
            <td class="col-sep">:</td>
            <td class="col-val" id="out_nopol"><strong><?= htmlspecialchars($nopol !== '' ? $nopol : $blankDot) ?></strong></td>
        </tr>
        <tr>
            <td class="col-huruf">f.</td>
            <td class="col-label">Warna</td>
            <td class="col-sep">:</td>
            <td class="col-val" id="out_warna"><?= htmlspecialchars($warna !== '' ? $warna : $blankDot) ?></td>
        </tr>
        <tr>
            <td class="col-huruf">g.</td>
            <td class="col-label">No. Ka</td>
            <td class="col-sep">:</td>
            <td class="col-val" id="out_noka"><?= htmlspecialchars($noRangka !== '' ? $noRangka : $blankDot) ?></td>
        </tr>
        <tr>
            <td class="col-huruf">h.</td>
            <td class="col-label">No. Sin</td>
            <td class="col-sep">:</td>
            <td class="col-val" id="out_nosin"><?= htmlspecialchars($noMesin !== '' ? $noMesin : $blankDot) ?></td>
        </tr>
        <tr>
            <td class="col-huruf">i.</td>
            <td class="col-label">Nama</td>
            <td class="col-sep">:</td>
            <td class="col-val" id="out_nama"><?= htmlspecialchars($namaPemilik !== '' ? $namaPemilik : $blankDot) ?></td>
        </tr>
        <tr>
            <td class="col-huruf">j.</td>
            <td class="col-label">Alamat</td>
            <td class="col-sep">:</td>
            <td class="col-val" id="out_alamat"><?= htmlspecialchars($alamat !== '' ? $alamat : $blankDot) ?></td>
        </tr>
    </table>

    <p class="paragraf">
        Adalah tidak termasuk dalam daftar pencarian barang ( DPB ) Sat Reskrim Polres Batang.
    </p>
    <p class="paragraf">
        Demikian surat keterangan ini dibuat dengan sebenarnya dan guna seperlunya.
    </p>

    <div class="ttd-wrap">
        <div class="ttd-box">
            <div>Batang, <span id="out_tgl_surat"><?= htmlspecialchars($tglSuratIndo) ?></span></div>
            <div>a.n KASATRESKRIM</div>
            <div><strong>KAURMINTU</strong></div>
            <div class="ttd-space"></div>
            <div class="ttd-nama" id="out_kaur_nama"><?= htmlspecialchars($kaurmintuNama !== '' ? $kaurmintuNama : '___________________________') ?></div>
            <div id="out_kaur_pangkat"><?= htmlspecialchars($kaurmintuPangkatNrp) ?></div>
        </div>
    </div>
</div>

<script>
const BULAN_ID = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BLANK_DOT = '........................................';

function fmtTgl(ymd) {
    if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '................';
    const [y, m, d] = ymd.split('-');
    return `${d} ${BULAN_ID[parseInt(m, 10)] || ''} ${y}`;
}

function toggleEditPanel() {
    const p = document.getElementById('editPanel');
    p.style.display = (p.style.display === 'none') ? 'block' : 'none';
}

function syncPreview() {
    const val = (id) => (document.getElementById(id)?.value || '').trim();
    document.getElementById('out_nomor').textContent        = val('in_nomor') || 'SK/ ... / ... / ... / RESKRIM';
    document.getElementById('out_sektor').textContent       = (val('in_sektor') || '................').toUpperCase();
    document.getElementById('out_tgl_lap').textContent      = fmtTgl(val('in_tgl_lap'));
    document.getElementById('out_jam_lap').textContent      = val('in_jam_lap') || '........';
    document.getElementById('out_jenis').textContent        = val('in_jenis') || BLANK_DOT;
    document.getElementById('out_merk').textContent         = val('in_merk') || BLANK_DOT;
    document.getElementById('out_tahun').textContent        = val('in_tahun') || BLANK_DOT;
    document.getElementById('out_model').textContent        = val('in_model') || BLANK_DOT;
    document.getElementById('out_nopol').innerHTML          = '<strong>' + (val('in_nopol').toUpperCase() || BLANK_DOT) + '</strong>';
    document.getElementById('out_warna').textContent        = val('in_warna') || BLANK_DOT;
    document.getElementById('out_noka').textContent         = val('in_noka').toUpperCase() || BLANK_DOT;
    document.getElementById('out_nosin').textContent        = val('in_nosin').toUpperCase() || BLANK_DOT;
    document.getElementById('out_nama').textContent         = val('in_nama') || BLANK_DOT;
    document.getElementById('out_alamat').textContent       = val('in_alamat') || BLANK_DOT;
    document.getElementById('out_tgl_surat').textContent    = fmtTgl(val('in_tgl_surat'));
    document.getElementById('out_kaur_nama').textContent    = val('in_kaur_nama') || '___________________________';
    document.getElementById('out_kaur_pangkat').textContent = val('in_kaur_pangkat');
}
</script>
</body>
</html>
