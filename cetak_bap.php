<?php
/**
 * Format Cetak Resmi Berita Acara Pemeriksaan (BAP) Saksi / Pelapor Kehilangan
 * BPKB & Sertifikat Tanah (Pro Justitia)
 * SI PELITA 💡 - Satreskrim Polresta Batang
 * Dicetak khusus oleh Petugas / Admin Satreskrim saat masyarakat datang menghadiri jadwal BAP
 */
require_once __DIR__ . '/koneksi.php';

// Pastikan hanya admin / penyidik yang dapat mengakses dan mencetak dokumen BAP resmi ini
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    die("<div style='font-family:sans-serif; text-align:center; padding:50px;'>
        <h2 style='color:#dc2626;'>Akses Ditolak!</h2>
        <p>Halaman cetak Berita Acara Pemeriksaan (BAP) Pro Justitia hanya dapat diakses oleh Administrator / Penyidik Satreskrim Polresta Batang.</p>
        <a href='login.php' style='display:inline-block; padding:10px 20px; background:#002855; color:#fff; text-decoration:none; border-radius:8px;'>Login Petugas</a>
    </div>");
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    die("ID pengajuan tidak valid.");
}

$stmt = $pdo->prepare("SELECT * FROM `pengajuan` WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    die("Data pengajuan tidak ditemukan.");
}

$jenis = $row['jenis_layanan'] ?? 'BPKB';
$isTanah = ($jenis === 'SERTIFIKAT_TANAH');

// Romawi bulan
function bulanRomawi($bln) {
    $romawi = [1=>'I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
    return $romawi[(int)$bln] ?? 'XI';
}

$tahunNow = date('Y');
$blnRomawi = bulanRomawi(date('n'));

// Nomor BAP
$nomorBap = !empty($row['nomor_bap']) 
    ? $row['nomor_bap'] 
    : "BA / " . str_pad($row['id'], 3, '0', STR_PAD_LEFT) . " / {$blnRomawi} / {$tahunNow} / Reskrim";

// Data Saksi / Pelapor
$namaSaksi    = strtoupper($row['nama']);
$nik          = $row['nik'];
$noHp         = $row['no_hp'];
$alamat       = !empty($row['alamat_pemohon']) ? $row['alamat_pemohon'] : 'Kabupaten Batang, Jawa Tengah';
$pekerjaan    = !empty($row['pekerjaan']) ? $row['pekerjaan'] : 'Karyawan Swasta / Wiraswasta';
$tmpLahir     = !empty($row['tempat_lahir']) ? $row['tempat_lahir'] : 'Batang';
$tglLahir     = !empty($row['tanggal_lahir']) ? date('d-m-Y', strtotime($row['tanggal_lahir'])) : '15-08-1990';
$agama        = !empty($row['bap_saksi_agama']) ? $row['bap_saksi_agama'] : 'Islam';
$kewarganegaraan = !empty($row['bap_saksi_kewarganegaraan']) ? $row['bap_saksi_kewarganegaraan'] : 'Indonesia';
$pendidikan   = !empty($row['bap_saksi_pendidikan']) ? $row['bap_saksi_pendidikan'] : 'SMA / Sederajat';

// Penyidik Pemeriksa
$penyidik     = !empty($row['nama_penyidik']) ? $row['nama_penyidik'] : 'SUPRIYANTO, S.H.';
$pangkat      = !empty($row['pangkat_penyidik']) ? $row['pangkat_penyidik'] : 'AIPTU';
$nrp          = !empty($row['nrp_penyidik']) ? $row['nrp_penyidik'] : 'NRP 78100523';
$jabatan      = !empty($row['bap_penyidik_jabatan']) ? $row['bap_penyidik_jabatan'] : 'Penyidik Pembantu Unit Resum Satreskrim Polresta Batang';
$kasatNama    = !empty($row['bap_kasat_nama']) ? $row['bap_kasat_nama'] : 'IMAN BUDI SANTOSO, S.I.K., M.H.';

// Data Hari & Tanggal Pemeriksaan
$daftarHari = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$tglBapRaw = !empty($row['bap_tanggal']) ? $row['bap_tanggal'] : (!empty($row['jadwal_bap']) ? date('Y-m-d', strtotime($row['jadwal_bap'])) : date('Y-m-d'));
$hariPemeriksaan = $daftarHari[date('l', strtotime($tglBapRaw))] ?? 'Senin';
$tglPemeriksaanIndo = formatTanggalIndo($tglBapRaw);
$jamPemeriksaan = !empty($row['jadwal_bap']) ? date('H.i', strtotime($row['jadwal_bap'])) . ' WIB' : '09.00 WIB';
$ruangBap = !empty($row['ruang_bap']) ? $row['ruang_bap'] : 'Ruang Pemeriksaan Satreskrim Polresta Batang';

// Keterangan & Kronologi
$kronologi = !empty($row['bap_kronologi']) 
    ? $row['bap_kronologi'] 
    : "Bahwa pada sekitar bulan " . date('F Y') . ", pelapor bermaksud mencari dokumen tersebut di lemari penyimpanan arsip rumah pelapor, namun setelah dicari secara teliti dan menyeluruh, dokumen tersebut sudah tidak ditemukan dan diperkirakan hilang tercecer di sekitar wilayah Kabupaten Batang.";

$statusJaminan = !empty($row['bap_status_jaminan']) 
    ? $row['bap_status_jaminan'] 
    : "Tidak pernah dijaminkan atau diagunkan pada pihak bank, leasing, koperasi, maupun perorangan manapun.";

$statusSengketa = !empty($row['bap_status_sengketa']) 
    ? $row['bap_status_sengketa'] 
    : "Tidak dalam sengketa kepemilikan, perkara pidana, maupun perdata dengan pihak manapun.";

$ketTambahan = !empty($row['bap_keterangan_tambahan']) 
    ? $row['bap_keterangan_tambahan'] 
    : "Keterangan yang saya berikan adalah yang sebenarnya dan sanggup dituntut secara hukum apabila memberikan keterangan palsu.";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BAP <?= htmlspecialchars($jenis) ?> - <?= htmlspecialchars($row['nomor_verifikasi']) ?></title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #cbd5e1;
            margin: 0;
            padding: 20px;
            font-size: 11.5pt;
            line-height: 1.4;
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

        .kop-satuan {
            text-align: left;
            font-size: 10pt;
            line-height: 1.25;
            text-transform: uppercase;
            font-weight: bold;
            display: inline-block;
            border-bottom: 1px solid #000;
            padding-bottom: 2px;
            margin-bottom: 15px;
        }

        .judul-pro-justitia {
            text-align: center;
            margin-top: 5px;
            margin-bottom: 12px;
        }
        .judul-pro-justitia h3 {
            margin: 0;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 2px;
            text-decoration: underline;
        }

        .judul-bap {
            text-align: center;
            margin-bottom: 15px;
        }
        .judul-bap h4 {
            margin: 0;
            font-size: 12pt;
            text-transform: uppercase;
            font-weight: bold;
            text-decoration: underline;
        }
        .judul-bap p {
            margin: 3px 0 0 0;
            font-size: 11pt;
            font-weight: bold;
        }

        .paragraf-awal {
            text-align: justify;
            text-indent: 35px;
            margin-bottom: 12px;
        }

        .table-data {
            width: 100%;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .table-data td {
            vertical-align: top;
            padding: 2px 0;
            font-size: 11pt;
        }

        .tanya-jawab {
            margin-top: 10px;
            margin-bottom: 15px;
        }
        .item-tanya {
            margin-bottom: 8px;
            text-align: justify;
        }
        .label-q {
            font-weight: bold;
            display: inline-block;
            width: 130px;
        }
        .label-a {
            font-weight: bold;
            display: inline-block;
            width: 130px;
        }
        .jawaban-box {
            padding-left: 25px;
            margin-top: 2px;
        }

        .paragraf-tutup {
            text-align: justify;
            text-indent: 35px;
            margin-top: 15px;
            margin-bottom: 20px;
        }

        .ttd-container {
            width: 100%;
            margin-top: 20px;
        }
        .ttd-box {
            text-align: center;
            font-size: 11pt;
        }

        .btn-panel {
            position: fixed;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
            z-index: 1000;
        }
        .btn-action {
            background: #002855;
            color: #fff;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-family: sans-serif;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-action:hover {
            background: #d97706;
        }
        .btn-back {
            background: #475569;
        }
        .btn-back:hover {
            background: #334155;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .paper {
                box-shadow: none;
                margin: 0;
                width: 100%;
                padding: 10mm 15mm;
            }
            .btn-panel {
                display: none;
            }
        }
    </style>
</head>
<body>

    <!-- Panel Tombol Cetak / Navigasi -->
    <div class="btn-panel">
        <a href="dashboard_admin.php" class="btn-action btn-back">
            <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/></svg>
            Kembali
        </a>
        <button onclick="window.print()" class="btn-action">
            <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/><path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1z"/></svg>
            Cetak Dokumen BAP (A4)
        </button>
    </div>

    <div class="paper">
        <!-- KOP SATUAN POLRI -->
        <div class="kop-satuan">
            KEPOLISIAN NEGARA REPUBLIK INDONESIA<br>
            DAERAH JAWA TENGAH<br>
            RESOR KOTA BATANG<br>
            SATUAN RESOLUSI KRIMINAL
        </div>

        <!-- PRO JUSTITIA -->
        <div class="judul-pro-justitia">
            <h3>" P R O &nbsp; J U S T I T I A "</h3>
        </div>

        <!-- JUDUL BAP -->
        <div class="judul-bap">
            <h4>BERITA ACARA PEMERIKSAAN</h4>
            <p>( SAKSI / PELAPOR KEHILANGAN <?= $isTanah ? 'SERTIFIKAT TANAH' : 'BPKB KENDARAAN BERMOTOR' ?> )</p>
            <p style="font-weight:normal; font-size:10.5pt; margin-top:2px;">Nomor : <?= htmlspecialchars($nomorBap) ?></p>
        </div>

        <!-- AWAL PEMERIKSAAN -->
        <p class="paragraf-awal">
            ------- Pada hari ini <strong><?= $hariPemeriksaan ?></strong> tanggal <strong><?= $tglPemeriksaanIndo ?></strong> sekitar pukul <strong><?= $jamPemeriksaan ?></strong>, saya : -----------------------------------------------------------------------------------------------------
        </p>

        <div style="text-align:center; font-weight:bold; margin-bottom:10px;">
            : : : &nbsp; <?= htmlspecialchars($penyidik) ?> &nbsp; : : :
        </div>

        <p class="paragraf-awal" style="margin-top:0;">
            Pangkat <strong><?= htmlspecialchars($pangkat) ?></strong> <?= htmlspecialchars($nrp) ?>, Jabatan <?= htmlspecialchars($jabatan) ?>, berdasarkan Surat Perintah Penyelidikan / Pemeriksaan, bertempat di <strong><?= htmlspecialchars($ruangBap) ?></strong>, telah melakukan pemeriksaan terhadap seorang <?= $isTanah ? 'Warga Negara Indonesia' : 'pemilik / pemegang ranmor' ?> yang belum pernah saya kenal sebelumnya dan mengaku bernama : -------------------------------------------------
        </p>

        <!-- IDENTITAS SAKSI -->
        <table class="table-data" style="margin-left: 20px; width: 95%;">
            <tr>
                <td style="width:25px;">1.</td>
                <td style="width:180px;">Nama Lengkap</td>
                <td style="width:10px;">:</td>
                <td><strong><?= htmlspecialchars($namaSaksi) ?></strong></td>
            </tr>
            <tr>
                <td>2.</td>
                <td>Tempat / Tgl Lahir</td>
                <td>:</td>
                <td><?= htmlspecialchars($tmpLahir) ?>, <?= htmlspecialchars($tglLahir) ?></td>
            </tr>
            <tr>
                <td>3.</td>
                <td>Jenis Kelamin / Agama</td>
                <td>:</td>
                <td>Laki-laki / Perempuan &nbsp;/&nbsp; <?= htmlspecialchars($agama) ?></td>
            </tr>
            <tr>
                <td>4.</td>
                <td>Kewarganegaraan</td>
                <td>:</td>
                <td><?= htmlspecialchars($kewarganegaraan) ?></td>
            </tr>
            <tr>
                <td>5.</td>
                <td>Pekerjaan</td>
                <td>:</td>
                <td><?= htmlspecialchars($pekerjaan) ?></td>
            </tr>
            <tr>
                <td>6.</td>
                <td>No. KTP / NIK</td>
                <td>:</td>
                <td><strong><?= htmlspecialchars($nik) ?></strong></td>
            </tr>
            <tr>
                <td>7.</td>
                <td>Tempat Tinggal / Alamat</td>
                <td>:</td>
                <td><?= htmlspecialchars($alamat) ?> (No. HP: <?= htmlspecialchars($noHp) ?>)</td>
            </tr>
        </table>

        <p class="paragraf-awal">
            ------- Ia diperiksa dan didengar keterangannya sebagai <strong>SAKSI / PELAPOR</strong> sehubungan dengan Laporan Kehilangan <strong><?= $isTanah ? '1 (satu) Buku Sertifikat Hak Milik (SHM) Tanah' : '1 (satu) Buku Pemilik Kendaraan Bermotor (BPKB)' ?></strong>, dengan rincian identitas obyek sebagai berikut : -------------------------------------------------------------
        </p>

        <!-- IDENTITAS OBYEK (BPKB / TANAH) -->
        <table class="table-data" style="margin-left: 20px; width: 95%; background:#f8fafc; border:1px solid #cbd5e1; padding:6px;">
            <?php if ($isTanah): ?>
            <tr>
                <td style="width:25px;">•</td>
                <td style="width:190px;">Nomor Sertifikat / NIB</td>
                <td style="width:10px;">:</td>
                <td><strong><?= htmlspecialchars($row['nomor_sertifikat'] ?? '-') ?></strong></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Atas Nama Hak Milik</td>
                <td>:</td>
                <td><strong><?= htmlspecialchars($row['atas_nama_hak'] ?? $namaSaksi) ?></strong></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Status Hak Tanah</td>
                <td>:</td>
                <td><?= htmlspecialchars($row['status_tanah'] ?? 'Hak Milik (SHM)') ?></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Luas Tanah</td>
                <td>:</td>
                <td><?= htmlspecialchars($row['luas_tanah'] ?? '-') ?> m²</td>
            </tr>
            <tr>
                <td>•</td>
                <td>Letak / Lokasi Tanah</td>
                <td>:</td>
                <td><?= htmlspecialchars($row['lokasi_tanah'] ?? '-') ?></td>
            </tr>
            <?php else: ?>
            <tr>
                <td style="width:25px;">•</td>
                <td style="width:190px;">Nomor Polisi (Nopol)</td>
                <td style="width:10px;">:</td>
                <td><strong><?= htmlspecialchars(strtoupper($row['nopol'] ?? '-')) ?></strong></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Atas Nama Pemilik (STNK)</td>
                <td>:</td>
                <td><strong><?= htmlspecialchars(strtoupper($row['atas_nama_stnk'] ?? $namaSaksi)) ?></strong></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Merek / Tipe / Tahun</td>
                <td>:</td>
                <td><?= htmlspecialchars(strtoupper($row['merek'] ?? '-')) ?> &nbsp;/&nbsp; Tahun <?= htmlspecialchars($row['tahun_kendaraan'] ?? '-') ?></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Nomor Rangka</td>
                <td>:</td>
                <td><?= htmlspecialchars(strtoupper($row['no_rangka'] ?? '-')) ?></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Nomor Mesin</td>
                <td>:</td>
                <td><?= htmlspecialchars(strtoupper($row['no_mesin'] ?? '-')) ?></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Warna Kendaraan</td>
                <td>:</td>
                <td><?= htmlspecialchars(strtoupper($row['warna'] ?? '-')) ?></td>
            </tr>
            <?php endif; ?>
        </table>

        <p class="paragraf-awal">
            ------- Atas pertanyaan yang diajukan oleh Pemeriksa, yang diperiksa / Saksi menjawab dan memberikan keterangan sebagai berikut : --------------------------------------------------------------------------------------
        </p>

        <!-- PERTANYAAN DAN JAWABAN PEMERIKSAAN -->
        <div class="tanya-jawab">
            <div class="item-tanya">
                <strong>01.</strong> Apakah Saudara pada hari ini dalam keadaan sehat jasmani dan rohani serta bersedia memberikan keterangan yang sebenarnya di hadapan Penyidik ? ----------------------------------------------------<br>
                <div class="jawaban-box">
                    <strong>------ 01. Jawaban :</strong> Ya, saya dalam keadaan sehat jasmani dan rohani, serta bersedia memberikan keterangan yang sebenar-benarnya tanpa paksaan dari pihak manapun. -----------------------------
                </div>
            </div>

            <div class="item-tanya">
                <strong>02.</strong> Dalam perkara apakah Saudara saat ini dimintai keterangan oleh Penyidik Satreskrim Polresta Batang ? --------------------------------------------------------------------------------------------------<br>
                <div class="jawaban-box">
                    <strong>------ 02. Jawaban :</strong> Saya dimintai keterangan sehubungan dengan permohonan penerbitan Berita Acara Pemeriksaan Kehilangan <strong><?= $isTanah ? 'Sertifikat Tanah Hak Milik' : 'Buku Pemilik Kendaraan Bermotor (BPKB)' ?></strong> milik saya yang hilang.
                </div>
            </div>

            <div class="item-tanya">
                <strong>03.</strong> Jelaskan secara singkat dan jelas bagaimana kronologis serta kapan Saudara mengetahui bahwa dokumen tersebut telah hilang ? -------------------------------------------------------------------------<br>
                <div class="jawaban-box">
                    <strong>------ 03. Jawaban :</strong> <?= htmlspecialchars($kronologi) ?> -------------------------------------------------------
                </div>
            </div>

            <div class="item-tanya">
                <strong>04.</strong> Apakah dokumen yang dilaporkan hilang tersebut pernah Saudara jaminkan, gadaikan, atau diagunkan pada pihak perbankan, leasing, koperasi simpan pinjam, maupun pihak ketiga lainnya ? -----<br>
                <div class="jawaban-box">
                    <strong>------ 04. Jawaban :</strong> <strong><?= htmlspecialchars($statusJaminan) ?></strong> -----------------------------------------
                </div>
            </div>

            <div class="item-tanya">
                <strong>05.</strong> Apakah obyek <?= $isTanah ? 'tanah' : 'kendaraan' ?> tersebut saat ini sedang dalam sengketa kepemilikan, perebutan hak waris, sita jaminan pengadilan, atau tersangkut perkara pidana / perdata ? --<br>
                <div class="jawaban-box">
                    <strong>------ 05. Jawaban :</strong> <strong><?= htmlspecialchars($statusSengketa) ?></strong> ----------------------------------------
                </div>
            </div>

            <div class="item-tanya">
                <strong>06.</strong> Apakah Saudara telah melengkapi seluruh persyaratan formal seperti Surat Keterangan <?= $isTanah ? 'Pendaftaran Tanah (SKPT) dari BPN, Surat Keterangan Desa' : 'Cek Fisik Samsat, Iklan Media Massa / Koran 3x, Surat Bebas Agunan Bank & Leasing' ?> ? -------<br>
                <div class="jawaban-box">
                    <strong>------ 06. Jawaban :</strong> Ya, seluruh berkas persyaratan fisik asli dan fotokopi telah saya lengkapi dan serahkan kepada Penyidik untuk diperiksa keabsahannya. ---------------------------------
                </div>
            </div>

            <div class="item-tanya">
                <strong>07.</strong> Apakah masih ada keterangan atau fakta lain yang ingin Saudara sampaikan kepada Penyidik ? ------------------------------------------------------------------------------------------------------------<br>
                <div class="jawaban-box">
                    <strong>------ 07. Jawaban :</strong> <?= htmlspecialchars($ketTambahan) ?> -------------------------------------------------------
                </div>
            </div>

            <div class="item-tanya">
                <strong>08.</strong> Apakah semua keterangan yang Saudara berikan di atas telah dibaca kembali, dimengerti isinya, dan Saudara benarkan tanpa ada tekanan maupun paksaan ? ----------------------------------------------<br>
                <div class="jawaban-box">
                    <strong>------ 08. Jawaban :</strong> Ya, semua keterangan di atas telah saya baca dan dengar kembali, isinya sudah benar dan saya tanda tangani secara sadar. -------------------------------------------------------
                </div>
            </div>
        </div>

        <!-- PENUTUP BAP -->
        <p class="paragraf-tutup">
            ------- Demikianlah Berita Acara Pemeriksaan ini dibuat dengan sebenarnya atas kekuatan sumpah jabatan, kemudian ditutup dan ditandatangani di Batang pada hari, tanggal, dan tahun tersebut di atas. ------------
        </p>

        <!-- TANDA TANGAN -->
        <table class="ttd-container">
            <tr>
                <td style="width: 50%;" class="ttd-box">
                    Yang Diperiksa / Saksi Pelapor,
                    <br><br><br><br><br>
                    <strong><u><?= htmlspecialchars($namaSaksi) ?></u></strong>
                </td>
                <td style="width: 50%;" class="ttd-box">
                    Penyidik Pembantu / Pemeriksa,
                    <br><br><br><br><br>
                    <strong><u><?= htmlspecialchars($penyidik) ?></u></strong><br>
                    <?= htmlspecialchars($pangkat) ?> <?= htmlspecialchars($nrp) ?>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="ttd-box" style="padding-top: 35px;">
                    Mengetahui,<br>
                    <strong>KEPALA SATUAN RESERSE KRIMINAL POLRESTA BATANG</strong>
                    <br><br><br><br><br>
                    <strong><u><?= htmlspecialchars($kasatNama) ?></u></strong><br>
                    KOMPOL NRP 84051289
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
