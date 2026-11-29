<?php
/**
 * Format Cetak Resmi BERITA ACARA PEMERIKSAAN (KLARIFIKASI) + SURAT PERNYATAAN
 * KEPOLISIAN NEGARA REPUBLIK INDONESIA - DAERAH JAWA TENGAH - RESOR KOTA BATANG
 * Mendukung Kehilangan BPKB, Kehilangan Sertifikat Tanah, dan Kehilangan STNK
 * SI PELITA - Satreskrim Polresta Batang
 * Dicetak khusus oleh Petugas / Admin Satreskrim setelah verifikasi berkas & pencatatan pemeriksaan BAP.
 * TANPA data contoh/dummy — seluruh isi berasal murni dari catatan petugas & data pemohon.
 */
require_once __DIR__ . '/koneksi.php';

// 1. Pembatasan akses: hanya admin / penyidik yang login
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    die("<div style='font-family:sans-serif; text-align:center; padding:50px;'>
        <h2 style='color:#dc2626;'>Akses Ditolak!</h2>
        <p>Halaman cetak Berita Acara Pemeriksaan (BAP) Klarifikasi hanya dapat diakses oleh Administrator / Penyidik Satreskrim Polresta Batang.</p>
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

$jenis = $row['jenis_layanan'] ?? 'STNK';
if (!in_array($jenis, ['STNK', 'BPKB', 'SERTIFIKAT_TANAH'], true)) {
    http_response_code(400);
    die("Jenis layanan tidak didukung untuk pencetakan BAP.");
}

// 2. Pastikan BAP sudah dicatat secara sah oleh penyidik
if (!isBapRecorded($row)) {
    http_response_code(409);
    die("<div style='font-family:sans-serif; text-align:center; padding:50px; max-width:600px; margin:0 auto;'>
        <h2 style='color:#b45309;'>BAP Belum Dicatat!</h2>
        <p>Keterangan Berita Acara Pemeriksaan (BAP) untuk permohonan <strong>" . htmlspecialchars($row['nomor_verifikasi']) . "</strong> belum diisi dan disimpan oleh penyidik. Silakan lengkapi form BAP di Dashboard Admin terlebih dahulu sebelum mencetak.</p>
        <a href='dashboard_admin.php' style='display:inline-block; padding:10px 20px; background:#002855; color:#fff; text-decoration:none; border-radius:8px;'>Kembali ke Dashboard Admin</a>
    </div>");
}

// Helper escape aman tanpa double-encode (karena clean_input sudah meng-encode saat simpan)
function escBap(?string $str): string {
    return htmlspecialchars(html_entity_decode((string)$str, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');
}

// Helper format tanggal & teks
$daftarHari  = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
$daftarBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

$bapDateRaw = !empty($row['bap_tanggal']) ? $row['bap_tanggal'] : date('Y-m-d');
$tsBap      = strtotime($bapDateRaw) ?: time();
$hariBap    = $daftarHari[date('l', $tsBap)] ?? 'Senin';
$tglAngka   = date('d', $tsBap);
$bulanNama  = $daftarBulan[(int)date('n', $tsBap)] ?? '';
$tahunBap   = date('Y', $tsBap);
$tglBapIndo = "{$tglAngka} {$bulanNama} {$tahunBap}";

$jamBap = !empty($row['bap_jam'])
    ? trim((string)$row['bap_jam'])
    : (!empty($row['bap_recorded_at']) ? date('H.i', strtotime($row['bap_recorded_at'])) : '......');

// Data Penyidik
$penyidikNama    = trim((string)($row['nama_penyidik'] ?? ''));
$penyidikPangkat = trim((string)($row['pangkat_penyidik'] ?? ''));
$penyidikNrp     = trim((string)($row['nrp_penyidik'] ?? ''));
$penyidikJabatan = trim((string)($row['bap_penyidik_jabatan'] ?? ''));
$pangkatNrpGabung = trim($penyidikPangkat . ($penyidikNrp !== '' ? ' ' . $penyidikNrp : ''));

// Data Saksi / Pelapor
$saksiNama   = trim((string)($row['bap_saksi_nama'] ?: $row['nama']));
$saksiNik    = trim((string)($row['bap_saksi_nik'] ?: $row['nik']));
$tmpLahir    = trim((string)($row['tempat_lahir'] ?? ''));
$tglLahirRaw = trim((string)($row['tanggal_lahir'] ?? ''));
$tglLahirFmt = '';
$usiaTahun   = '';
if ($tglLahirRaw !== '' && strtotime($tglLahirRaw)) {
    $tsL = strtotime($tglLahirRaw);
    $tglLahirFmt = date('d', $tsL) . ' ' . ($daftarBulan[(int)date('n', $tsL)] ?? '') . ' ' . date('Y', $tsL);
    try {
        $d1 = new DateTime($tglLahirRaw);
        $d2 = new DateTime($bapDateRaw);
        $usiaTahun = (string)$d1->diff($d2)->y;
    } catch (Throwable $e) {
        $usiaTahun = '';
    }
}
$saksiJk      = trim((string)($row['bap_saksi_jenis_kelamin'] ?? ''));
$saksiAgama   = trim((string)($row['bap_saksi_agama'] ?? ''));
$saksiWarga   = trim((string)($row['bap_saksi_kewarganegaraan'] ?? ''));
$saksiKerja   = trim((string)($row['bap_saksi_pekerjaan'] ?: ($row['pekerjaan'] ?? '')));
$saksiAlamat  = trim((string)($row['bap_saksi_alamat'] ?: ($row['alamat_pemohon'] ?? '')));

// Sapaan adaptif (saudara / saudari)
$isPerempuan = (stripos($saksiJk, 'perempuan') !== false);
$sapaan      = $isPerempuan ? 'saudari' : 'saudara';
$sapaanShort = $isPerempuan ? 'Sdri.' : 'Sdr.';

// Decode JSON jawaban 13 pertanyaan klarifikasi
$jwb = [];
if (!empty($row['bap_jawaban_json'])) {
    $dec = json_decode((string)$row['bap_jawaban_json'], true);
    if (is_array($dec)) $jwb = $dec;
}

// Data Obyek Adaptif: BPKB / SERTIFIKAT_TANAH / STNK
$polsekRaw = trim((string)($row['polsek_pengantar'] ?? ''));
$polsekNama = trim(preg_replace('/^\s*(\d+\.\s*)?POLSEK\s+/i', '', $polsekRaw));
$tglLaporPolsekRaw = !empty($row['bap_tanggal_lapor_polsek']) ? $row['bap_tanggal_lapor_polsek'] : (!empty($row['created_at']) ? date('Y-m-d', strtotime($row['created_at'])) : '');
$tglLaporPolsekFmt = '';
if ($tglLaporPolsekRaw !== '' && strtotime($tglLaporPolsekRaw)) {
    $tsP = strtotime($tglLaporPolsekRaw);
    $tglLaporPolsekFmt = date('d', $tsP) . ' ' . ($daftarBulan[(int)date('n', $tsP)] ?? '') . ' ' . date('Y', $tsP);
}

$waktuHilang  = trim((string)($row['bap_waktu_kehilangan'] ?? ''));
$tempatHilang = trim((string)($row['bap_tempat_kehilangan'] ?: ($row['tkp_kehilangan'] ?? '')));
$kronologi    = trim((string)($row['bap_kronologi'] ?? ''));
$statusJam    = trim((string)($row['bap_status_jaminan'] ?? ''));
$statusSeng   = trim((string)($row['bap_status_sengketa'] ?? ''));
$ketTambahan  = trim((string)($row['bap_keterangan_tambahan'] ?? ''));

$dot = '........';
$dotShort = '......';

if ($jenis === 'SERTIFIKAT_TANAH') {
    $docLabel       = 'Sertifikat Tanah';
    $docLabelLong   = 'Sertifikat Hak Atas Tanah';
    $noSertif       = trim((string)($row['nomor_sertifikat'] ?? '')) ?: $dot;
    $statusTanah    = trim((string)($row['status_tanah'] ?? '')) ?: 'Hak Milik (SHM)';
    $luasTanah      = trim((string)($row['luas_tanah'] ?? '')) ?: $dotShort;
    $lokasiTanah    = trim((string)($row['lokasi_tanah'] ?? '')) ?: $dot;
    $atasNamaObj    = trim((string)($row['atas_nama_hak'] ?: $saksiNama)) ?: $dot;
    $obyekRingkas   = "Sertifikat Tanah {$statusTanah} No. {$noSertif}, Luas {$luasTanah} m2, atas nama {$atasNamaObj}, terletak di {$lokasiTanah}";
    $q2Subjek       = "hilangnya Sertifikat Tanah yang {$sapaan} ketahui";
    $q4Obj          = "1 (satu) buah Sertifikat Tanah tersebut";
    $q5Tanya        = "Sertifikat Tanah jenis hak apakah yang hilang tersebut dan milik siapakah Sertifikat Tanah tersebut ? Jelaskan !";
    $q5JawabDefault = "Bahwa yang hilang tersebut adalah {$obyekRingkas} dan merupakan milik {$sapaanShort} {$atasNamaObj}.";
    $q11Subjek      = "memiliki {$obyekRingkas}";
} else {
    $docLabel       = ($jenis === 'BPKB') ? 'BPKB' : 'STNK';
    $docLabelLong   = ($jenis === 'BPKB') ? 'BPKB (Bukti Pemilik KBM Roda 4/2)' : 'STNK (Surat Tanda Nomor Kendaraan)';
    $merk           = trim((string)($row['merek'] ?? '')) ?: $dot;
    $warna          = trim((string)($row['warna'] ?? '')) ?: $dotShort;
    $tahunKbm       = trim((string)($row['tahun_kendaraan'] ?? '')) ?: $dotShort;
    $nopol          = strtoupper(trim((string)($row['nopol'] ?? ''))) ?: $dotShort;
    $noka           = strtoupper(trim((string)($row['no_rangka'] ?? ''))) ?: $dot;
    $nosin          = strtoupper(trim((string)($row['no_mesin'] ?? ''))) ?: $dot;
    $atasNamaObj    = trim((string)($row['atas_nama_stnk'] ?: $saksiNama)) ?: $dot;
    $alamatObj      = $saksiAlamat ?: $dot;
    $obyekRingkas   = "{$docLabel} {$merk}, Warna {$warna}, tahun {$tahunKbm}, No. Pol: {$nopol}, Noka: {$noka}, Nosin: {$nosin}, atas nama {$atasNamaObj}, alamat {$alamatObj}";
    $q2Subjek       = "hilangnya {$docLabel} KBM roda 4/2 yang {$sapaan} ketahui";
    $q4Obj          = "1 (satu) buah {$docLabelLong} tersebut";
    $q5Tanya        = "{$docLabel} jenis kendaraan apakah yang hilang tersebut dan milik siapakah {$docLabel} tersebut ? Jelaskan !";
    $q5JawabDefault = "Bahwa yang hilang tersebut adalah {$obyekRingkas} dan merupakan milik {$sapaanShort} {$atasNamaObj}.";
    $q11Subjek      = "memiliki {$obyekRingkas}";
}

// Susun 13 Pertanyaan & Jawaban Klarifikasi persis format resmi Satreskrim Polresta Batang
$ans1  = "Saya sekarang ini dalam keadaan sehat jasmani dan rohani, bersedia untuk diperiksa dan akan memberikan keterangan dengan sebenar-benarnya.";
$ans2  = "Ya saya mengerti.";
$ans3  = "Saat ini saya berada di Kantor Satreskrim Polresta Batang sehubungan untuk mengurus segala keperluan berkaitan adanya kehilangan 1 (satu) buah {$obyekRingkas}.";
$ans4  = $kronologi !== ''
    ? (($waktuHilang !== '' || $tempatHilang !== '')
        ? trim(($waktuHilang !== '' ? "Waktu: {$waktuHilang}. " : '') . ($tempatHilang !== '' ? "Lokasi: {$tempatHilang}. " : '') . $kronologi)
        : $kronologi)
    : $dot;
$ans5  = $q5JawabDefault;
$ans6  = !empty($jwb['q6']) ? $jwb['q6'] : $dot;
$ans7  = !empty($jwb['q7']) ? $jwb['q7'] : $dot;
$ans8  = $statusJam !== '' ? $statusJam : $dot;
$ans9  = $statusSeng !== '' ? $statusSeng : $dot;
$ans10 = !empty($jwb['q10']) ? $jwb['q10'] : $dot;
$ans11 = !empty($jwb['q11']) ? $jwb['q11'] : $dot;
$ans12 = !empty($jwb['q12']) ? $jwb['q12'] : "Dalam memberikan keterangan sekarang ini saya tidak merasa dipaksa ataupun dipengaruhi oleh siapapun, termasuk oleh pemeriksa.";
$ans13 = $ketTambahan !== '' ? $ketTambahan : "Ya, keterangan yang saya berikan sudah benar semua dan tidak ada keterangan lain yang akan saya tambahkan dalam pemeriksaan sekarang ini.";

$qaList = [
    [1,  "Apakah sekarang ini {$sapaan} dalam keadaan sehat jasmani dan rohani, bersedia untuk diperiksa dengan memberikan keterangan yang sebenar-benarnya ? Jelaskan !", $ans1],
    [2,  "Perlu {$sapaan} ketahui bahwa {$sapaan} saat ini diperiksa secara klarifikasi sehubungan adanya peristiwa {$q2Subjek} ? Apakah {$sapaan} mengerti dengan penjelasan pemeriksa ?", $ans2],
    [3,  "Bagaimana {$sapaan} sekarang ini dapat berada di Kantor Satreskrim Polresta Batang dan kemudian dimintai keterangan secara klarifikasi berkaitan adanya peristiwa kehilangan {$docLabel} tersebut ? Jelaskan !", $ans3],
    [4,  "Apakah {$sapaan} mengetahui, kapan dan dimana {$sapaan} telah kehilangan {$q4Obj} ? Jelaskan !", $ans4],
    [5,  $q5Tanya, $ans5],
    [6,  "Apakah {$sapaan} tahu kapan dan dimana terakhir kali {$sapaan} melihat keberadaan {$docLabel} tersebut sebelum {$docLabel} tersebut hilang ? Jelaskan !", $ans6],
    [7,  "Apakah {$sapaan} mengetahui penyebab hilangnya {$docLabel} atas nama {$atasNamaObj} tersebut ? Jelaskan !", $ans7],
    [8,  "Apakah sekarang ini {$obyekRingkas} yang hilang tersebut sedang digunakan sebagai agunan hutang / jaminan hutang kepada orang lain / kepada pihak Bank, Leasing, ataupun Koperasi ? Jelaskan !", $ans8],
    [9,  "Apakah obyek dari {$obyekRingkas} sedang digunakan untuk jaminan hutang / digadaikan kepada orang lain ? Jelaskan !", $ans9],
    [10, "Apakah {$sapaan} {$saksiNama} selaku pemilik {$obyekRingkas} pernah menjual ataupun meminjamkan {$docLabel} kepada orang lain ? Jelaskan !", $ans10],
    [11, "Sejak kapan {$sapaan} {$saksiNama} {$q11Subjek} yang dilaporkan hilang tersebut ? Jelaskan !", $ans11],
    [12, "Apakah dalam memberikan keterangan sekarang ini {$sapaan} merasa dipaksa ataupun dipengaruhi oleh orang lain, termasuk oleh pemeriksa ?", $ans12],
    [13, "Apakah keterangan yang {$sapaan} berikan kepada pemeriksa sekarang ini sudah benar semua, dan apakah ada keterangan lain yang akan {$sapaan} tambahkan dalam pemeriksaan sekarang ini ?", $ans13],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BAP Klarifikasi <?= htmlspecialchars($docLabel) ?> - <?= htmlspecialchars($row['nomor_verifikasi']) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=202612">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #000;
            background: #e2e8f0;
            margin: 0;
            padding: 18px;
            font-size: 11pt;
            line-height: 1.42;
        }

        /* Action Bar Khusus Layar */
        .no-print {
            max-width: 210mm;
            margin: 0 auto 14px auto;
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
            font-size: 13px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.18);
        }
        .btn {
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
        .btn-print  { background: #D4AF37; color: #001A33; }

        /* Lembar Kertas A4 Resmi */
        .paper {
            background: #fff;
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto 18px auto;
            padding: 18mm 20mm 18mm 22mm;
            box-shadow: 0 4px 18px rgba(0,0,0,0.16);
        }

        /* Kop Dinas Kiri Atas — RESOR KOTA BATANG */
        .kop-wrap {
            display: inline-block;
            text-align: center;
            border-bottom: 1.5px solid #000;
            padding-bottom: 4px;
            margin-bottom: 16px;
            min-width: 82mm;
        }
        .kop-wrap div {
            font-size: 10.5pt;
            font-weight: bold;
            line-height: 1.25;
        }
        .kop-wrap .alamat-kop {
            font-size: 9.5pt;
            font-weight: bold;
        }

        .judul-bap {
            text-align: center;
            margin: 8px 0 16px 0;
        }
        .judul-bap .main {
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
        }
        .judul-bap .sub {
            font-size: 11.5pt;
            font-weight: bold;
            margin: 2px 0 0 0;
        }

        .dash-p {
            text-align: justify;
            margin: 0 0 8px 0;
        }
        .center-name {
            text-align: center;
            font-weight: bold;
            margin: 8px 0;
            letter-spacing: 0.2px;
        }
        .center-name .name-val {
            text-decoration: underline;
            padding: 0 8px;
        }

        .qa-header {
            display: flex;
            justify-content: space-around;
            font-weight: bold;
            text-decoration: underline;
            margin: 14px 0 10px 0;
            font-size: 11pt;
        }

        .qa-item {
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .qa-row {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            text-align: justify;
        }
        .qa-num {
            width: 24px;
            flex-shrink: 0;
        }
        .qa-text {
            flex: 1;
        }
        .qa-ans {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-left: 28px;
            margin-top: 3px;
            text-align: justify;
        }

        .ttd-right {
            margin: 18px 0 20px 0;
            display: flex;
            justify-content: flex-end;
            page-break-inside: avoid;
        }
        .ttd-box {
            width: 76mm;
            text-align: center;
            line-height: 1.35;
        }
        .ttd-space { height: 62px; }
        .ttd-nama {
            font-weight: bold;
            text-decoration: underline;
        }

        /* Halaman 4: SURAT - PERNYATAAN */
        .page-break {
            page-break-before: always;
        }
        .judul-pernyataan {
            text-align: center;
            font-size: 12.5pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.8px;
            margin: 6px 0 18px 0;
        }
        .ident-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 14px 0;
        }
        .ident-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .ident-label { width: 130px; }
        .ident-sep   { width: 14px; text-align: center; }

        .pernyataan-list {
            margin: 8px 0 14px 0;
            padding-left: 22px;
        }
        .pernyataan-list li {
            text-align: justify;
            margin-bottom: 9px;
            padding-left: 6px;
        }

        @media print {
            @page { size: A4 portrait; margin: 14mm 16mm 14mm 18mm; }
            body { background: #fff; padding: 0; margin: 0; }
            .no-print { display: none !important; }
            .paper {
                width: 100%;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>

<div class="no-print">
    <div class="action-bar">
        <div>
            <strong>SI PELITA &mdash; BAP Klarifikasi &amp; Surat Pernyataan (<?= htmlspecialchars($docLabel) ?>)</strong>
            <div style="font-size:11.5px; opacity:0.85;">No. Verif: <?= htmlspecialchars($row['nomor_verifikasi']) ?> | No. BAP: <?= htmlspecialchars($row['nomor_bap'] ?? '-') ?></div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="dashboard_admin.php" class="btn btn-back">&larr; Dashboard Admin</a>
            <button type="button" onclick="togglePernyataan()" class="btn btn-toggle" id="btnTogglePernyataan">Sembunyikan Surat Pernyataan</button>
            <button type="button" onclick="window.print()" class="btn btn-print">Cetak A4 / Simpan PDF</button>
        </div>
    </div>
</div>

<!-- ====================================================================== -->
<!-- BAGIAN 1: BERITA ACARA PEMERIKSAAN — KLARIFIKASI (HALAMAN 1 s/d 3)     -->
<!-- ====================================================================== -->
<div class="paper">
    <div class="kop-wrap">
        <div>KEPOLISIAN NEGARA REPUBLIK INDONESIA</div>
        <div>DAERAH JAWA TENGAH</div>
        <div>RESOR KOTA BATANG</div>
        <div class="alamat-kop">Jalan Gajah Mada 200 Batang 51211</div>
    </div>

    <div class="judul-bap">
        <p class="main">BERITA ACARA PEMERIKSAAN</p>
        <p class="sub">KLARIFIKASI</p>
    </div>

    <p class="dash-p">
        ----- Pada hari ini <strong><?= htmlspecialchars($hariBap) ?></strong> tanggal <strong><?= htmlspecialchars($tglAngka) ?></strong> bulan <strong><?= htmlspecialchars($bulanNama) ?></strong> tahun <strong><?= htmlspecialchars($tahunBap) ?></strong>, pukul : <strong><?= htmlspecialchars($jamBap) ?></strong> Wib saya:
    </p>

    <div class="center-name">
        --------------------- : <span class="name-val"><?= htmlspecialchars($penyidikNama !== '' ? strtoupper($penyidikNama) : '.................................') ?></span> : ---------------------
    </div>

    <p class="dash-p">
        Pangkat <?= htmlspecialchars($penyidikPangkat !== '' ? $penyidikPangkat : '........') ?> <?= htmlspecialchars($penyidikNrp !== '' ? $penyidikNrp : 'Nrp ........') ?> jabatan selaku <?= htmlspecialchars($penyidikJabatan !== '' ? $penyidikJabatan : 'Penyidik Pembantu') ?> pada kantor tersebut diatas, telah melakukan pemeriksaan klarifikasi terhadap seorang jenis kelamin <?= htmlspecialchars($saksiJk !== '' ? $saksiJk : '(Laki-laki/Perempuan)') ?> mengaku bernama :
    </p>

    <div class="center-name">
        --------------------- : <span class="name-val"><?= htmlspecialchars($saksiNama !== '' ? strtoupper($saksiNama) : '.................................') ?></span> : ---------------------
    </div>

    <p class="dash-p">
        Tempat lahir di <?= htmlspecialchars($tmpLahir !== '' ? $tmpLahir : '........') ?> tanggal <?= htmlspecialchars($tglLahirFmt !== '' ? $tglLahirFmt : '........') ?><?= $usiaTahun !== '' ? " (usia {$usiaTahun} Th)" : ' (usia .... Th)' ?>, jenis kelamin <?= htmlspecialchars($saksiJk !== '' ? $saksiJk : '........') ?>, agama <?= htmlspecialchars($saksiAgama !== '' ? $saksiAgama : '........') ?>, pekerjaan : <?= htmlspecialchars($saksiKerja !== '' ? $saksiKerja : '........') ?>, Kewarganegaraan <?= htmlspecialchars($saksiWarga !== '' ? $saksiWarga : '........') ?>, alamat : <?= htmlspecialchars($saksiAlamat !== '' ? $saksiAlamat : '........') ?>.
    </p>

    <p class="dash-p">
        ----- Ia sekarang ini diperiksa dan didengar keterangannya secara Klarifikasi sehubungan adanya peristiwa kehilangan <?= htmlspecialchars($obyekRingkas) ?>.
    </p>

    <p class="dash-p">
        ----- Atas pertanyaan pemeriksa yang diperiksa menjawab dan memberikan keterangan sebagai berikut. ----------------------------------------------------------------------------------------------------
    </p>

    <div class="qa-header">
        <span>PERTANYAAN</span>
        <span>JAWABAN</span>
    </div>

    <?php foreach ($qaList as $item): ?>
        <?php [$num, $qText, $aText] = $item; ?>
        <div class="qa-item">
            <div class="qa-row">
                <div class="qa-num"><?= $num ?>.</div>
                <div class="qa-text"><?= htmlspecialchars($qText) ?> --------------------------------</div>
            </div>
            <div class="qa-ans">
                <div class="qa-num"><?= $num ?>.</div>
                <div class="qa-text"><?= nl2br(escBap($aText)) ?> --------------------------------</div>
            </div>
        </div>
    <?php endforeach; ?>

    <p class="dash-p" style="margin-top:14px;">
        ----- Setelah berita acara pemeriksaan ini selesai dibuat, kemudian dibaca kembali oleh yang diperiksa dan ia menyatakan setuju dengan isi berita acara pemeriksaan ini, maka untuk menguatkannya membubuhkan tanda tangannya di bawah ini. ----------------------------------------------
    </p>

    <div class="ttd-right">
        <div class="ttd-box">
            <div>Yang diperiksa</div>
            <div class="ttd-space"></div>
            <div class="ttd-nama"><?= htmlspecialchars($saksiNama !== '' ? strtoupper($saksiNama) : '_______________________') ?></div>
        </div>
    </div>

    <p class="dash-p">
        ----- Demikian berita acara pemeriksaan Klarifikasi ini dibuat dengan sebenar-benarnya atas kekuatan sumpah jabatan yang diterima, kemudian ditutup dan ditandatangani di Batang pada tanggal <?= htmlspecialchars($tglAngka) ?> bulan <?= htmlspecialchars($bulanNama) ?> tahun <?= htmlspecialchars($tahunBap) ?>. ----------------------------------------------------------------------
    </p>

    <div class="ttd-right">
        <div class="ttd-box">
            <div>Yang mengklarifikasi</div>
            <div class="ttd-space"></div>
            <div class="ttd-nama"><?= htmlspecialchars($penyidikNama !== '' ? strtoupper($penyidikNama) : '_______________________') ?></div>
            <div><strong><?= htmlspecialchars($pangkatNrpGabung) ?></strong></div>
        </div>
    </div>
</div>

<!-- ====================================================================== -->
<!-- BAGIAN 2: LAMPIRAN SURAT - PERNYATAAN (HALAMAN BARU / HALAMAN 4)       -->
<!-- ====================================================================== -->
<div class="paper page-break" id="lampiranPernyataan">
    <div class="judul-pernyataan">SURAT &ndash; PERNYATAAN</div>

    <p style="margin:0 0 8px 0;">Yang bertanda tangan di bawah ini saya :</p>

    <table class="ident-table">
        <tr>
            <td class="ident-label">Nama</td>
            <td class="ident-sep">:</td>
            <td><strong><?= htmlspecialchars($saksiNama !== '' ? $saksiNama : $dot) ?></strong></td>
        </tr>
        <tr>
            <td class="ident-label">Tempat/tgl lahir</td>
            <td class="ident-sep">:</td>
            <td><?= htmlspecialchars(($tmpLahir !== '' ? $tmpLahir : '........') . ', ' . ($tglLahirFmt !== '' ? $tglLahirFmt : '........')) ?></td>
        </tr>
        <tr>
            <td class="ident-label">Pekerjaan</td>
            <td class="ident-sep">:</td>
            <td><?= htmlspecialchars($saksiKerja !== '' ? $saksiKerja : $dot) ?></td>
        </tr>
        <tr>
            <td class="ident-label">Alamat</td>
            <td class="ident-sep">:</td>
            <td><?= htmlspecialchars($saksiAlamat !== '' ? $saksiAlamat : $dot) ?></td>
        </tr>
    </table>

    <p style="margin:10px 0 6px 0;">Dengan ini menyatakan :</p>

    <ol class="pernyataan-list">
        <li>
            Bahwa saya benar-benar <?= htmlspecialchars($sapaanShort . ' ' . $saksiNama) ?> yang telah datang dan melaporkan ke <?= htmlspecialchars($polsekRaw !== '' ? $polsekRaw : 'Polsek ........') ?> pada tanggal <?= htmlspecialchars($tglLaporPolsekFmt !== '' ? $tglLaporPolsekFmt : '........') ?> tentang adanya peristiwa kehilangan <?= htmlspecialchars($obyekRingkas) ?>, untuk mengurus segala sesuatu terkait hilangnya <?= htmlspecialchars($docLabel) ?> atas nama <?= htmlspecialchars($atasNamaObj) ?>.
        </li>
        <li>
            Bahwa benar <?= htmlspecialchars($sapaanShort . ' ' . $atasNamaObj) ?> adalah pemilik <?= htmlspecialchars($obyekRingkas) ?> dan saya selaku pemohon / pemilik <?= htmlspecialchars($docLabel) ?> yang merupakan obyek dari <?= htmlspecialchars($docLabel) ?> yang hilang tersebut.
        </li>
        <li>
            Bahwa benar pada <?= htmlspecialchars($waktuHilang !== '' ? $waktuHilang : 'tanggal kehilangan tersebut') ?> saya <?= htmlspecialchars($saksiNama) ?> telah kehilangan <?= htmlspecialchars($obyekRingkas) ?>, dikarenakan alasan hilang<?= !empty($jwb['q7']) ? ' (' . htmlspecialchars($jwb['q7']) . ')' : '' ?>.
        </li>
        <li>
            Bahwa <?= htmlspecialchars($docLabel) ?> atas nama <?= htmlspecialchars($sapaanShort . ' ' . $atasNamaObj) ?> tersebut benar-benar hilang dan tidak digunakan sebagai barang agunan atau jaminan gadai, atau pinjam uang kepada pihak manapun juga.
        </li>
        <li>
            Bahwa apabila pernyataan saya ini tidak benar terkait hilangnya <?= htmlspecialchars($docLabel) ?> atas nama <?= htmlspecialchars($atasNamaObj) ?> tersebut maka saya siap diproses sesuai dengan hukum yang berlaku.
        </li>
    </ol>

    <p class="dash-p" style="margin-top:12px;">
        Demikian surat pernyataan ini saya buat dengan sebenar-benarnya tanpa adanya paksaan dari siapapun juga.
    </p>

    <div class="ttd-right" style="margin-top:24px;">
        <div class="ttd-box">
            <div>Batang, <?= htmlspecialchars($tglBapIndo) ?></div>
            <div>Yang membuat pernyataan</div>
            <div class="ttd-space"></div>
            <div class="ttd-nama"><?= htmlspecialchars($saksiNama !== '' ? strtoupper($saksiNama) : '_______________________') ?></div>
        </div>
    </div>
</div>

<script>
function togglePernyataan() {
    const el = document.getElementById('lampiranPernyataan');
    const btn = document.getElementById('btnTogglePernyataan');
    if (el.style.display === 'none') {
        el.style.display = 'block';
        btn.textContent = 'Sembunyikan Surat Pernyataan';
    } else {
        el.style.display = 'none';
        btn.textContent = 'Tampilkan Surat Pernyataan';
    }
}
</script>
</body>
</html>
