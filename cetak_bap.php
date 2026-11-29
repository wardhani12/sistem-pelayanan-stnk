<?php
/**
 * Format Cetak Resmi Berita Acara Pemeriksaan (BAP) Saksi / Pelapor Kehilangan
 * BPKB & Sertifikat Tanah (Pro Justitia)
 * SI PELITA 💡 - Satreskrim Polresta Batang
 * Dicetak khusus oleh Petugas / Admin Satreskrim setelah verifikasi berkas & pencatatan pemeriksaan BAP.
 * TANPA pengisian otomatis data contoh — seluruh isi berasal murni dari catatan petugas & data pemohon.
 */
require_once __DIR__ . '/koneksi.php';

// 1. Pembatasan akses: hanya admin / penyidik yang login
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    die("<div style='font-family:sans-serif; text-align:center; padding:50px;'>
        <h2 style='color:#dc2626;'>Akses Ditolak!</h2>
        <p>Halaman cetak Berita Acara Pemeriksaan (BAP) Pro Justitia hanya dapat diakses oleh Administrator / Penyidik Satreskrim Polresta Batang.</p>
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
if (!isBapService($jenis)) {
    http_response_code(400);
    die("<div style='font-family:sans-serif; text-align:center; padding:50px;'>
        <h2 style='color:#b45309;'>Layanan Tidak Menggunakan Format BAP</h2>
        <p>Permohonan ini berjenis <strong>" . htmlspecialchars($jenis) . "</strong>. Gunakan fitur cetak SKTLK untuk layanan Kehilangan STNK.</p>
        <a href='dashboard_admin.php' style='display:inline-block; padding:10px 20px; background:#002855; color:#fff; text-decoration:none; border-radius:8px;'>Kembali ke Dashboard</a>
    </div>");
}

// 2. Pastikan BAP benar-benar sudah dicatat oleh petugas (bukan berkas belum diperiksa)
if (!isBapRecorded($row)) {
    http_response_code(409);
    die("<div style='font-family:sans-serif; text-align:center; padding:50px; max-width:600px; margin:0 auto;'>
        <h2 style='color:#dc2626;'>BAP Belum Dicatat oleh Petugas!</h2>
        <p>Dokumen BAP belum dapat dicetak karena berkas belum diverifikasi lengkap atau keterangan pemeriksaan BAP belum disimpan melalui formulir BAP di Dashboard Admin.</p>
        <a href='dashboard_admin.php' style='display:inline-block; padding:10px 20px; background:#002855; color:#fff; text-decoration:none; border-radius:8px;'>Kembali ke Dashboard Admin</a>
    </div>");
}

$isTanah = ($jenis === 'SERTIFIKAT_TANAH');
$isStnk  = ($jenis === 'STNK');
$isBpkb  = ($jenis === 'BPKB');
$judulObyekHeader = $isTanah ? 'SERTIFIKAT TANAH' : ($isStnk ? 'STNK KENDARAAN BERMOTOR' : 'BPKB KENDARAAN BERMOTOR');
$namaDokumenHilang = $isTanah
    ? '1 (satu) Buku Sertifikat Tanah'
    : ($isStnk ? '1 (satu) Lembar Surat Tanda Nomor Kendaraan (STNK)' : '1 (satu) Buku Pemilik Kendaraan Bermotor (BPKB)');
$namaDokumenRingkas = $isTanah
    ? 'Sertifikat Tanah'
    : ($isStnk ? 'Surat Tanda Nomor Kendaraan (STNK)' : 'Buku Pemilik Kendaraan Bermotor (BPKB)');
$daftarSyaratFormal = $isTanah
    ? 'Surat Keterangan Pendaftaran Tanah (SKPT) dari BPN, Surat Keterangan Desa, KTP/KK, dan Pernyataan Tidak Sengketa'
    : ($isStnk
        ? 'Surat Laporan Kehilangan dari Polsek Pengantar, Bukti Siaran Radio, Fotokopi BPKB / Keterangan Leasing, dan Fotokopi KTP'
        : 'STPL Polri, STNK, Surat Pernyataan Bermaterai, Bukti Iklan Media Cetak 3x, Surat Keterangan Tidak Diagunkan dari minimal 3 Bank & 3 Leasing, serta Hasil Cek Fisik Ranmor');
$blank = '___________________________';

function bapVal($value, $fallback = '___________________________') {
    $v = trim((string)($value ?? ''));
    return $v !== '' ? $v : $fallback;
}

// Nomor BAP resmi yang dicatat petugas
$nomorBap = bapVal($row['nomor_bap']);

// Identitas Saksi / Pelapor (murni dari DB, tanpa contoh)
$namaSaksi       = strtoupper(bapVal($row['bap_saksi_nama'] ?: $row['nama'], $blank));
$nik             = bapVal($row['bap_saksi_nik'] ?: $row['nik'], $blank);
$noHp            = bapVal($row['no_hp'], '-');
$alamat          = bapVal($row['bap_saksi_alamat'] ?: $row['alamat_pemohon'], $blank);
$pekerjaan       = bapVal($row['bap_saksi_pekerjaan'] ?: $row['pekerjaan'], $blank);
$tmpLahir        = bapVal($row['tempat_lahir'], $blank);
$tglLahir        = !empty($row['tanggal_lahir']) ? date('d-m-Y', strtotime($row['tanggal_lahir'])) : $blank;
$jenisKelamin    = bapVal($row['bap_saksi_jenis_kelamin'], $blank);
$agama           = bapVal($row['bap_saksi_agama'], $blank);
$kewarganegaraan = bapVal($row['bap_saksi_kewarganegaraan'], $blank);
$pendidikan      = bapVal($row['bap_saksi_pendidikan'], $blank);

// Penyidik Pemeriksa & Kasat Reskrim (murni dari catatan petugas)
$penyidik        = bapVal($row['nama_penyidik'], $blank);
$pangkat         = bapVal($row['pangkat_penyidik'], $blank);
$nrp             = bapVal($row['nrp_penyidik'], $blank);
$jabatan         = bapVal($row['bap_penyidik_jabatan'], $blank);
$kasatNama       = bapVal($row['bap_kasat_nama'], $blank);
$kasatPangkatNrp = trim((string)($row['bap_kasat_pangkat_nrp'] ?? ''));

// Hari, Tanggal, Jam, & Ruang Pemeriksaan
$daftarHari = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
$tglBapRaw = !empty($row['bap_tanggal']) ? $row['bap_tanggal'] : (!empty($row['jadwal_bap']) ? date('Y-m-d', strtotime(str_replace('T', ' ', $row['jadwal_bap']))) : date('Y-m-d'));
$hariPemeriksaan = $daftarHari[date('l', strtotime($tglBapRaw))] ?? $blank;
$tglPemeriksaanIndo = formatTanggalIndo($tglBapRaw, false);
$jamPemeriksaan = !empty($row['jadwal_bap']) ? date('H.i', strtotime(str_replace('T', ' ', $row['jadwal_bap']))) . ' WIB' : $blank;
$ruangBap = bapVal($row['ruang_bap'], $blank);

// Substansi Keterangan BAP (murni dari catatan penyidik)
$waktuKehilangan  = bapVal($row['bap_waktu_kehilangan'], '');
$tempatKehilangan = bapVal($row['bap_tempat_kehilangan'] ?: $row['tkp_kehilangan'], '');
$kronologi        = bapVal($row['bap_kronologi'], $blank);
$statusJaminan    = bapVal($row['bap_status_jaminan'], $blank);
$statusSengketa   = bapVal($row['bap_status_sengketa'], $blank);
$ketTambahan      = trim((string)($row['bap_keterangan_tambahan'] ?? ''));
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
        .btn-action:hover { background: #d97706; }
        .btn-back { background: #475569; }
        .btn-back:hover { background: #334155; }
        @media print {
            body { background: #fff; padding: 0; }
            .paper { box-shadow: none; margin: 0; width: 100%; padding: 10mm 15mm; }
            .btn-panel { display: none; }
        }
    </style>
</head>
<body>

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
            SATUAN RESERSE KRIMINAL
        </div>

        <!-- PRO JUSTITIA -->
        <div class="judul-pro-justitia">
            <h3>" P R O &nbsp; J U S T I T I A "</h3>
        </div>

        <!-- JUDUL BAP -->
        <div class="judul-bap">
            <h4>BERITA ACARA PEMERIKSAAN</h4>
            <p>( SAKSI / PELAPOR KEHILANGAN <?= $judulObyekHeader ?> )</p>
            <p style="font-weight:normal; font-size:10.5pt; margin-top:2px;">Nomor : <?= htmlspecialchars($nomorBap) ?></p>
        </div>

        <!-- AWAL PEMERIKSAAN -->
        <p class="paragraf-awal">
            ------- Pada hari ini <strong><?= htmlspecialchars($hariPemeriksaan) ?></strong> tanggal <strong><?= htmlspecialchars($tglPemeriksaanIndo) ?></strong> sekitar pukul <strong><?= htmlspecialchars($jamPemeriksaan) ?></strong>, saya : -----------------------------------------------------------------------------------------------------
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
                <td><?= htmlspecialchars($jenisKelamin) ?> &nbsp;/&nbsp; <?= htmlspecialchars($agama) ?></td>
            </tr>
            <tr>
                <td>4.</td>
                <td>Kewarganegaraan / Pendidikan</td>
                <td>:</td>
                <td><?= htmlspecialchars($kewarganegaraan) ?> &nbsp;/&nbsp; <?= htmlspecialchars($pendidikan) ?></td>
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
            ------- Ia diperiksa dan didengar keterangannya sebagai <strong>SAKSI / PELAPOR</strong> sehubungan dengan Laporan Kehilangan <strong><?= $namaDokumenHilang ?></strong> (No. Verifikasi: <strong><?= htmlspecialchars($row['nomor_verifikasi']) ?></strong>)<?= $isBpkb ? ', khususnya guna memastikan bahwa BPKB yang dilaporkan hilang tersebut tidak sedang dalam status jaminan/agunan pada pihak Bank maupun Lembaga Pembiayaan (Leasing)' : '' ?>, dengan rincian identitas obyek sebagai berikut : -------------------------------------------------------------
        </p>

        <!-- IDENTITAS OBYEK (BPKB / TANAH) -->
        <table class="table-data" style="margin-left: 20px; width: 95%; background:#f8fafc; border:1px solid #cbd5e1; padding:6px;">
            <?php if ($isTanah): ?>
            <tr>
                <td style="width:25px;">•</td>
                <td style="width:190px;">Nomor Sertifikat / NIB</td>
                <td style="width:10px;">:</td>
                <td><strong><?= htmlspecialchars(bapVal($row['nomor_sertifikat'], '-')) ?></strong></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Atas Nama Hak Milik</td>
                <td>:</td>
                <td><strong><?= htmlspecialchars(bapVal($row['atas_nama_hak'], '-')) ?></strong></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Status Hak Tanah</td>
                <td>:</td>
                <td><?= htmlspecialchars(bapVal($row['status_tanah'], '-')) ?></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Luas Tanah</td>
                <td>:</td>
                <td><?= !empty($row['luas_tanah']) ? htmlspecialchars($row['luas_tanah']) . ' m²' : '-' ?></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Letak / Lokasi Tanah</td>
                <td>:</td>
                <td><?= htmlspecialchars(bapVal($row['lokasi_tanah'], '-')) ?></td>
            </tr>
            <?php else: ?>
            <tr>
                <td style="width:25px;">•</td>
                <td style="width:190px;">Nomor Polisi (Nopol)</td>
                <td style="width:10px;">:</td>
                <td><strong><?= htmlspecialchars(strtoupper(bapVal($row['nopol'], '-'))) ?></strong></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Atas Nama Pemilik (STNK)</td>
                <td>:</td>
                <td><strong><?= htmlspecialchars(strtoupper(bapVal($row['atas_nama_stnk'], '-'))) ?></strong></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Merek / Tipe / Tahun</td>
                <td>:</td>
                <td><?= htmlspecialchars(strtoupper(bapVal($row['merek'], '-'))) ?> &nbsp;/&nbsp; Tahun <?= htmlspecialchars(bapVal($row['tahun_kendaraan'], '-')) ?></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Nomor Rangka</td>
                <td>:</td>
                <td><?= htmlspecialchars(strtoupper(bapVal($row['no_rangka'], '-'))) ?></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Nomor Mesin</td>
                <td>:</td>
                <td><?= htmlspecialchars(strtoupper(bapVal($row['no_mesin'], '-'))) ?></td>
            </tr>
            <tr>
                <td>•</td>
                <td>Warna Kendaraan</td>
                <td>:</td>
                <td><?= htmlspecialchars(strtoupper(bapVal($row['warna'], '-'))) ?></td>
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
                    <strong>------ 02. Jawaban :</strong> Saya dimintai keterangan sehubungan dengan permohonan penerbitan Berita Acara Pemeriksaan Kehilangan <strong><?= $namaDokumenRingkas ?></strong> yang dilaporkan hilang<?= $isBpkb ? ' serta klarifikasi bahwa BPKB tersebut tidak sedang dijaminkan pada pihak Bank maupun Leasing' : '' ?>.
                </div>
            </div>

            <div class="item-tanya">
                <strong>03.</strong> Jelaskan secara singkat dan jelas bagaimana kronologis serta kapan dan di mana Saudara mengetahui bahwa dokumen tersebut telah hilang ? ---------------------------------------------------------------<br>
                <div class="jawaban-box">
                    <strong>------ 03. Jawaban :</strong>
                    <?php if ($waktuKehilangan !== '' || $tempatKehilangan !== ''): ?>
                        (Perkiraan Waktu: <?= htmlspecialchars($waktuKehilangan !== '' ? $waktuKehilangan : '-') ?>; Lokasi: <?= htmlspecialchars($tempatKehilangan !== '' ? $tempatKehilangan : '-') ?>).
                    <?php endif; ?>
                    <?= nl2br(htmlspecialchars($kronologi)) ?> -------------------------------------------------------
                </div>
            </div>

            <div class="item-tanya">
                <strong>04.</strong> <?= $isBpkb ? 'Apakah BPKB kendaraan bermotor yang dilaporkan hilang tersebut sedang atau pernah Saudara jaminkan/agunkan pada pihak Bank (BRI, BNI, BCA, Mandiri, dll.), Perusahaan Pembiayaan/Leasing, koperasi, maupun pihak ketiga lainnya ?' : 'Apakah dokumen yang dilaporkan hilang tersebut pernah Saudara jaminkan, gadaikan, atau diagunkan pada pihak perbankan, leasing, koperasi simpan pinjam, maupun pihak ketiga lainnya ?' ?> -----<br>
                <div class="jawaban-box">
                    <strong>------ 04. Jawaban :</strong> <strong><?= nl2br(htmlspecialchars($statusJaminan)) ?></strong> -----------------------------------------
                </div>
            </div>

            <div class="item-tanya">
                <strong>05.</strong> Apakah obyek <?= $isTanah ? 'tanah' : 'kendaraan' ?> tersebut saat ini sedang dalam sengketa kepemilikan, perebutan hak waris, sita jaminan pengadilan, atau tersangkut perkara pidana / perdata ? --<br>
                <div class="jawaban-box">
                    <strong>------ 05. Jawaban :</strong> <strong><?= nl2br(htmlspecialchars($statusSengketa)) ?></strong> ----------------------------------------
                </div>
            </div>

            <div class="item-tanya">
                <strong>06.</strong> Apakah Saudara telah melengkapi seluruh persyaratan formal seperti <?= $daftarSyaratFormal ?> ? -------<br>
                <div class="jawaban-box">
                    <strong>------ 06. Jawaban :</strong> Ya, seluruh berkas persyaratan yang dipersyaratkan telah saya lengkapi dan serahkan kepada Penyidik untuk diperiksa keabsahannya. ---------------------------------
                </div>
            </div>

            <div class="item-tanya">
                <strong>07.</strong> Apakah masih ada keterangan atau fakta lain yang ingin Saudara sampaikan kepada Penyidik ? ------------------------------------------------------------------------------------------------------------<br>
                <div class="jawaban-box">
                    <strong>------ 07. Jawaban :</strong> <?= $ketTambahan !== '' ? nl2br(htmlspecialchars($ketTambahan)) : '-' ?> -------------------------------------------------------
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
                    <strong><u><?= htmlspecialchars($kasatNama) ?></u></strong>
                    <?php if ($kasatPangkatNrp !== ''): ?>
                    <br><?= htmlspecialchars($kasatPangkatNrp) ?>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
