<?php
/**
 * Format Cetak Resmi Surat Keterangan Tanda Lapor Kehilangan (SKTLK) STNK
 * SI PELITA 💡 - Satreskrim Polresta Batang
 * Dicetak khusus oleh Petugas / Admin Satreskrim saat masyarakat datang
 */
require_once __DIR__ . '/koneksi.php';

// Pastikan hanya admin yang dapat mengakses dan mencetak dokumen resmi ini
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    die("<div style='font-family:sans-serif; text-align:center; padding:50px;'>
        <h2 style='color:#dc2626;'>Akses Ditolak!</h2>
        <p>Halaman cetak Surat Kehilangan resmi hanya dapat diakses oleh Administrator / Petugas Satreskrim Polresta Batang.</p>
        <p>Masyarakat dipersilakan mengambil berkas fisik asli di kantor Satreskrim Polres Batang.</p>
        <a href='login.php' style='display:inline-block; padding:10px 20px; background:#002855; color:#fff; text-decoration:none; border-radius:8px;'>Login Petugas</a>
    </div>");
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    http_response_code(400);
    die("ID pengajuan tidak valid.");
}

$stmt = $pdo->prepare("SELECT * FROM `pengajuan` WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    die("Data pengajuan tidak ditemukan.");
}

if (($row['jenis_layanan'] ?? 'STNK') !== 'STNK') {
    http_response_code(400);
    die("Format cetak SKTLK hanya untuk layanan Kehilangan STNK. Untuk BPKB dan Sertifikat Tanah gunakan cetak BAP.");
}

// Konversi bulan ke Romawi untuk nomor surat dinas
function bulanRomawi($bln) {
    $romawi = [1=>'I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    return $romawi[(int)$bln] ?? 'XI';
}

$tahunNow = date('Y');
$blnRomawi = bulanRomawi(date('n'));
$nomorSurat = !empty($row['nomor_surat_resmi']) 
    ? $row['nomor_surat_resmi'] 
    : "SKTLK / " . str_pad($row['id'], 3, '0', STR_PAD_LEFT) . " / {$blnRomawi} / {$tahunNow} / Reskrim";

$namaPelapor   = strtoupper($row['nama']);
$nik           = $row['nik'];
$noHp          = $row['no_hp'];
$alamat        = !empty($row['alamat_pemohon']) ? $row['alamat_pemohon'] : 'Kabupaten Batang, Jawa Tengah';
$pekerjaan     = !empty($row['pekerjaan']) ? $row['pekerjaan'] : 'Karyawan Swasta / Wiraswasta';
$tmpLahir      = !empty($row['tempat_lahir']) ? $row['tempat_lahir'] : 'Batang';
$tglLahir      = !empty($row['tanggal_lahir']) ? date('d-m-Y', strtotime($row['tanggal_lahir'])) : '15-08-1990';
$nopol         = strtoupper($row['nopol']);
$merek         = strtoupper($row['merek']);
$noRangka      = !empty($row['no_rangka']) ? strtoupper($row['no_rangka']) : 'MH1JM3119KK' . rand(100000, 999999);
$noMesin       = !empty($row['no_mesin']) ? strtoupper($row['no_mesin']) : 'JM31E' . rand(1000000, 9999999);
$warna         = !empty($row['warna']) ? strtoupper($row['warna']) : 'HITAM';
$tahunKendaraan= !empty($row['tahun_kendaraan']) ? $row['tahun_kendaraan'] : '2021';
$atasNama      = !empty($row['atas_nama_stnk']) ? strtoupper($row['atas_nama_stnk']) : $namaPelapor;
$polsek        = $row['polsek_pengantar'];
$tkp           = !empty($row['tkp_kehilangan']) ? $row['tkp_kehilangan'] : 'Sekitar Wilayah ' . $polsek;
$penyidik      = !empty($row['nama_penyidik']) ? $row['nama_penyidik'] : 'SUPRIYANTO, S.H.';
$pangkat       = !empty($row['pangkat_penyidik']) ? $row['pangkat_penyidik'] : 'AIPTU';
$nrp           = !empty($row['nrp_penyidik']) ? $row['nrp_penyidik'] : 'NRP 78100523';

// Hari & Tanggal Bahasa Indonesia
$daftarHari = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$hariIni = $daftarHari[date('l')] ?? 'Senin';
$tglCetak = formatTanggalIndo(date('Y-m-d'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat Kehilangan STNK - <?= htmlspecialchars($row['nomor_verifikasi']) ?></title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #e2e8f0;
            margin: 0;
            padding: 20px;
            font-size: 11pt;
            line-height: 1.35;
        }

        .paper {
            background: #fff;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 15mm 20mm;
            box-sizing: border-box;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            position: relative;
        }

        .kop-container {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .kop-logo {
            width: 75px;
            height: auto;
            margin-right: 15px;
        }

        .kop-text {
            text-align: center;
            flex-grow: 1;
        }

        .kop-text h4 {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .kop-text h3 {
            margin: 2px 0;
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .kop-text h2 {
            margin: 2px 0;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .kop-text p {
            margin: 0;
            font-size: 9pt;
            font-style: italic;
        }

        .title-section {
            text-align: center;
            margin: 15px 0 12px 0;
        }

        .title-section h3 {
            margin: 0;
            font-size: 12pt;
            text-decoration: underline;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .title-section p {
            margin: 2px 0 0 0;
            font-size: 10pt;
            font-weight: bold;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0;
            font-size: 10.5pt;
        }

        .table-data td {
            padding: 2.5px 2px;
            vertical-align: top;
        }

        .col-num {
            width: 25px;
            text-align: left;
        }

        .col-label {
            width: 180px;
        }

        .col-sep {
            width: 15px;
            text-align: center;
        }

        .content-p {
            text-align: justify;
            margin: 8px 0;
            font-size: 10.5pt;
            text-indent: 25px;
        }

        .sub-header {
            font-weight: bold;
            text-decoration: underline;
            margin: 8px 0 4px 0;
            font-size: 10.5pt;
        }

        .ttd-container {
            width: 100%;
            margin-top: 25px;
            display: flex;
            justify-content: space-between;
            font-size: 10.5pt;
            page-break-inside: avoid;
        }

        .ttd-box {
            width: 45%;
            text-align: center;
        }

        .ttd-space {
            height: 75px;
        }

        .action-bar {
            width: 210mm;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #002855;
            color: #fff;
            padding: 12px 20px;
            border-radius: 12px;
            box-sizing: border-box;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }

        .btn-print {
            background: #d4af37;
            color: #001a33;
            font-weight: bold;
            border: none;
            padding: 8px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-print:hover {
            background: #aa8c2c;
            color: #fff;
        }

        .btn-back {
            background: rgba(255,255,255,0.15);
            color: #fff;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 13px;
        }

        .btn-back:hover {
            background: rgba(255,255,255,0.3);
        }

        .watermark-notice {
            position: absolute;
            bottom: 12mm;
            left: 20mm;
            right: 20mm;
            font-size: 8pt;
            color: #475569;
            border-top: 1px dashed #cbd5e1;
            padding-top: 4px;
            display: flex;
            justify-content: space-between;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .action-bar {
                display: none !important;
            }

            .paper {
                box-shadow: none;
                margin: 0;
                padding: 12mm 15mm;
                width: 100%;
                min-height: auto;
            }

            @page {
                size: A4 portrait;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>

    <!-- Action Bar Khusus Tampilan Layar (Disembunyikan saat cetak) -->
    <div class="action-bar">
        <div>
            <strong>SI PELITA 💡 - Satreskrim Polresta Batang</strong>
            <span style="font-size: 12px; opacity: 0.8; margin-left: 10px;">Surat Kehilangan Resmi Siap Cetak</span>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="dashboard_admin.php" class="btn-back">⬅ Kembali ke Dashboard Admin</a>
            <button onclick="window.print()" class="btn-print">🖨️ Cetak Surat Sekarang (Print A4)</button>
        </div>
    </div>

    <!-- Halaman Kertas Surat Resmi (A4) -->
    <div class="paper">
        <!-- KOP SURAT DINAS -->
        <div class="kop-container">
            <img src="assets/img/logo.png?v=<?= time() ?>" alt="Logo Polri" class="kop-logo">
            <div class="kop-text">
                <h4>KEPOLISIAN NEGARA REPUBLIK INDONESIA</h4>
                <h3>DAERAH JAWA TENGAH</h3>
                <h2>RESOR BATANG</h2>
                <p>Jalan Gajah Mada No. 200 Batang, Jawa Tengah 51211</p>
            </div>
        </div>

        <!-- JUDUL & NOMOR SURAT -->
        <div class="title-section">
            <h3>SURAT KETERANGAN TANDA LAPOR KEHILANGAN (SKTLK)</h3>
            <p>Nomor : <?= htmlspecialchars($nomorSurat) ?></p>
        </div>

        <!-- KALIMAT PEMBUKA -->
        <p class="content-p">
            Yang bertanda tangan di bawah ini menerangkan bahwa pada hari ini <strong><?= $hariIni ?></strong>, tanggal <strong><?= $tglCetak ?></strong>, telah datang ke kantor Satuan Reserse Kriminal Polresta Batang seorang yang mengaku :
        </p>

        <!-- DATA DIRI PELAPOR -->
        <table class="table-data">
            <tr>
                <td class="col-num">1.</td>
                <td class="col-label">Nama Lengkap</td>
                <td class="col-sep">:</td>
                <td><strong><?= htmlspecialchars($namaPelapor) ?></strong></td>
            </tr>
            <tr>
                <td class="col-num">2.</td>
                <td class="col-label">Nomor Induk Kependudukan (NIK)</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($nik) ?></td>
            </tr>
            <tr>
                <td class="col-num">3.</td>
                <td class="col-label">Tempat / Tanggal Lahir</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($tmpLahir) ?>, <?= htmlspecialchars($tglLahir) ?></td>
            </tr>
            <tr>
                <td class="col-num">4.</td>
                <td class="col-label">Pekerjaan</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($pekerjaan) ?></td>
            </tr>
            <tr>
                <td class="col-num">5.</td>
                <td class="col-label">Alamat Sesuai KTP</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($alamat) ?></td>
            </tr>
            <tr>
                <td class="col-num">6.</td>
                <td class="col-label">Nomor WhatsApp / HP</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($noHp) ?></td>
            </tr>
        </table>

        <!-- URAIAN KEHILANGAN -->
        <p class="content-p">
            Telah melaporkan telah <strong>KEHILANGAN</strong> dokumen / surat berharga berupa :
        </p>

        <div style="text-align: center; margin: 5px 0; font-weight: bold; font-size: 11pt;">
            --- 1 (SATU) LEMBAR SURAT TANDA NOMOR KENDARAAN (STNK) ASLI ---
        </div>

        <!-- IDENTITAS KENDARAAN BERMOTOR -->
        <table class="table-data">
            <tr>
                <td class="col-num">a.</td>
                <td class="col-label">Nomor Polisi (Nopol)</td>
                <td class="col-sep">:</td>
                <td><strong><?= htmlspecialchars($nopol) ?></strong></td>
            </tr>
            <tr>
                <td class="col-num">b.</td>
                <td class="col-label">Atas Nama Pemilik STNK</td>
                <td class="col-sep">:</td>
                <td><strong><?= htmlspecialchars($atasNama) ?></strong></td>
            </tr>
            <tr>
                <td class="col-num">c.</td>
                <td class="col-label">Merek / Type Kendaraan</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($merek) ?></td>
            </tr>
            <tr>
                <td class="col-num">d.</td>
                <td class="col-label">Tahun Pembuatan</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($tahunKendaraan) ?></td>
            </tr>
            <tr>
                <td class="col-num">e.</td>
                <td class="col-label">Warna Kendaraan</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($warna) ?></td>
            </tr>
            <tr>
                <td class="col-num">f.</td>
                <td class="col-label">Nomor Rangka</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($noRangka) ?></td>
            </tr>
            <tr>
                <td class="col-num">g.</td>
                <td class="col-label">Nomor Mesin</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($noMesin) ?></td>
            </tr>
            <tr>
                <td class="col-num">h.</td>
                <td class="col-label">Tempat / TKP Kehilangan</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($tkp) ?></td>
            </tr>
            <tr>
                <td class="col-num">i.</td>
                <td class="col-label">Pengantar Awal</td>
                <td class="col-sep">:</td>
                <td><?= htmlspecialchars($polsek) ?></td>
            </tr>
        </table>

        <!-- PENUTUP & KLAUSUL HUKUM -->
        <p class="content-p">
            Laporan kehilangan tersebut telah disiarkan melalui radio siaran lokal sesuai ketentuan. Berkas administrasi pelapor telah diverifikasi melalui Sistem Informasi Pelayanan Kehilangan STNK (<strong>SI PELITA 💡</strong>) Satreskrim Polresta Batang. Surat Keterangan ini diterbitkan guna keperluan pengurusan duplikat / penggantian STNK baru di Kantor Bersama SAMSAT.
        </p>
        <p class="content-p" style="font-size: 10pt; font-style: italic;">
            *Catatan: Surat Keterangan ini <strong>BUKAN</strong> merupakan pengganti STNK sah untuk operasional berkendara di jalan raya, dan berlaku selama 14 (empat belas) hari kerja sejak tanggal diterbitkan.
        </p>

        <!-- TANDA TANGAN -->
        <div class="ttd-container">
            <div class="ttd-box">
                <p style="margin: 0;">Tanda Tangan Pelapor,</p>
                <div class="ttd-space"></div>
                <p style="margin: 0; font-weight: bold; text-decoration: underline;">
                    <?= htmlspecialchars($namaPelapor) ?>
                </p>
            </div>

            <div class="ttd-box">
                <p style="margin: 0;">Batang, <?= $tglCetak ?></p>
                <p style="margin: 0; font-size: 10pt;">a.n. KEPALA KEPOLISIAN RESOR BATANG</p>
                <p style="margin: 0; font-weight: bold;">KASAT RESKRIM</p>
                <p style="margin: 0; font-size: 9.5pt;">u.b. PENYIDIK PEMBANTU</p>
                <div class="ttd-space"></div>
                <p style="margin: 0; font-weight: bold; text-decoration: underline;">
                    <?= htmlspecialchars($penyidik) ?>
                </p>
                <p style="margin: 0; font-size: 10pt;">
                    <?= htmlspecialchars($pangkat) ?> <?= htmlspecialchars($nrp) ?>
                </p>
            </div>
        </div>

        <!-- WATERMARK SISTEM -->
        <div class="watermark-notice">
            <span>Diterbitkan resmi oleh SI PELITA 💡 - Satreskrim Polresta Batang</span>
            <span>No. Verifikasi: <?= htmlspecialchars($row['nomor_verifikasi']) ?> | Tiket: <?= htmlspecialchars($row['nomor_tiket'] ?? '-') ?></span>
        </div>
    </div>

</body>
</html>
