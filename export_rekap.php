<?php
/**
 * Rekap Laporan Bulanan & Tahunan SI PELITA Satreskrim Polresta Batang
 * Mendukung Download Excel (.xls) dan Cetak / Simpan PDF Resmi (A4 Landscape)
 * Akses khusus Administrator Satreskrim (HTTP 403 untuk non-admin)
 */
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Akses Ditolak</title></head>'
        . '<body style="font-family:sans-serif;padding:40px;text-align:center;">'
        . '<h2>403 - Akses Ditolak</h2>'
        . '<p>Fitur rekap laporan bulanan hanya dapat diakses oleh Administrator Satreskrim Polresta Batang.</p>'
        . '<p><a href="login.php">Login Administrator</a></p></body></html>';
    exit;
}

$namaBulanList = [
    1  => 'Januari',
    2  => 'Februari',
    3  => 'Maret',
    4  => 'April',
    5  => 'Mei',
    6  => 'Juni',
    7  => 'Juli',
    8  => 'Agustus',
    9  => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember',
];

$bulanRaw = strtolower(trim((string)($_GET['bulan'] ?? date('n'))));
$isAllMonth = ($bulanRaw === 'all' || $bulanRaw === '0' || $bulanRaw === '');
$bulanInt = $isAllMonth ? 0 : max(1, min(12, (int)$bulanRaw));

$tahunInt = (int)($_GET['tahun'] ?? date('Y'));
if ($tahunInt < 2020 || $tahunInt > 2035) {
    $tahunInt = (int)date('Y');
}

$layanan = strtoupper(trim((string)($_GET['layanan'] ?? 'ALL')));
if (!in_array($layanan, ['ALL', 'STNK', 'BPKB', 'SERTIFIKAT_TANAH'], true)) {
    $layanan = 'ALL';
}

$statusFilter = trim((string)($_GET['status'] ?? 'ALL'));
$format = strtolower(trim((string)($_GET['format'] ?? 'excel')));
if (!in_array($format, ['excel', 'pdf'], true)) {
    $format = 'excel';
}

// Bangun query aman dengan prepared statement
$sql = "SELECT * FROM `pengajuan` WHERE YEAR(`created_at`) = :tahun";
$params = ['tahun' => $tahunInt];

if (!$isAllMonth && $bulanInt >= 1 && $bulanInt <= 12) {
    $sql .= " AND MONTH(`created_at`) = :bulan";
    $params['bulan'] = $bulanInt;
}

if ($layanan === 'STNK') {
    $sql .= " AND (`jenis_layanan` = 'STNK' OR `jenis_layanan` IS NULL)";
} elseif ($layanan === 'BPKB' || $layanan === 'SERTIFIKAT_TANAH') {
    $sql .= " AND `jenis_layanan` = :layanan";
    $params['layanan'] = $layanan;
}

if ($statusFilter !== '' && strtoupper($statusFilter) !== 'ALL') {
    if ($statusFilter === 'Diverifikasi/Selesai') {
        $sql .= " AND `status_verifikasi` IN ('Diverifikasi/Selesai', 'Terverifikasi / Siap BAP', 'Selesai')";
    } else {
        $sql .= " AND `status_verifikasi` = :status";
        $params['status'] = $statusFilter;
    }
}

$sql .= " ORDER BY `created_at` ASC, `id` ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Hitung ringkasan statistik periode terpilih
$sumTotal = count($rows);
$sumSTNK = 0;
$sumBPKB = 0;
$sumTanah = 0;
$sumMenunggu = 0;
$sumSiapBap = 0;
$sumSelesai = 0;
$sumPerbaikan = 0;

foreach ($rows as $r) {
    $jl = $r['jenis_layanan'] ?: 'STNK';
    if ($jl === 'BPKB') {
        $sumBPKB++;
    } elseif ($jl === 'SERTIFIKAT_TANAH') {
        $sumTanah++;
    } else {
        $sumSTNK++;
    }

    $st = $r['status_verifikasi'] ?? 'Menunggu Verifikasi';
    if ($st === 'Menunggu Verifikasi') {
        $sumMenunggu++;
    } elseif ($st === 'Terverifikasi / Siap BAP') {
        $sumSiapBap++;
    } elseif ($st === 'Perlu Perbaikan') {
        $sumPerbaikan++;
    } else {
        $sumSelesai++;
    }
}

$labelPeriode = $isAllMonth
    ? "Tahun {$tahunInt} (Januari - Desember)"
    : ($namaBulanList[$bulanInt] . " {$tahunInt}");

$labelLayananMap = [
    'ALL'              => 'Semua Layanan (STNK, BPKB & Sertifikat Tanah)',
    'STNK'             => 'Kehilangan STNK',
    'BPKB'             => 'Kehilangan BPKB',
    'SERTIFIKAT_TANAH' => 'Kehilangan Sertifikat Tanah',
];
$labelLayanan = $labelLayananMap[$layanan];

$slugBulan = $isAllMonth ? 'Setahun' : sprintf('%02d_%s', $bulanInt, $namaBulanList[$bulanInt]);
$slugLayanan = $layanan === 'ALL' ? 'SemuaLayanan' : $layanan;
$filenameBase = "Rekap_SI_PELITA_{$tahunInt}_{$slugBulan}_{$slugLayanan}";

// Helper format obyek & tanggal
function formatObyekRekap(array $r): string {
    $jl = $r['jenis_layanan'] ?: 'STNK';
    if ($jl === 'SERTIFIKAT_TANAH') {
        $parts = [];
        if (!empty($r['nomor_sertifikat'])) $parts[] = 'No: ' . $r['nomor_sertifikat'];
        if (!empty($r['atas_nama_hak'])) $parts[] = 'A.N: ' . $r['atas_nama_hak'];
        if (!empty($r['luas_tanah'])) $parts[] = 'Luas: ' . $r['luas_tanah'] . ' m2';
        if (!empty($r['lokasi_tanah'])) $parts[] = $r['lokasi_tanah'];
        return !empty($parts) ? implode(' | ', $parts) : '-';
    }
    $parts = [];
    if (!empty($r['nopol'])) $parts[] = $r['nopol'];
    if (!empty($r['merek'])) $parts[] = $r['merek'];
    if (!empty($r['atas_nama_stnk'])) $parts[] = 'A.N: ' . $r['atas_nama_stnk'];
    return !empty($parts) ? implode(' | ', $parts) : '-';
}

function formatLabelLayananSingkat(string $jl): string {
    if ($jl === 'BPKB') return 'BPKB';
    if ($jl === 'SERTIFIKAT_TANAH') return 'Sertifikat Tanah';
    return 'STNK';
}

function formatJadwalRekap(array $r): string {
    if (!empty($r['jadwal_bap'])) {
        $ts = strtotime($r['jadwal_bap']);
        $tgl = $ts ? date('d/m/Y H:i', $ts) . ' WIB' : $r['jadwal_bap'];
        return !empty($r['ruang_bap']) ? ($tgl . ' (' . $r['ruang_bap'] . ')') : $tgl;
    }
    if (!empty($r['jadwal_pengambilan'])) {
        return $r['jadwal_pengambilan'];
    }
    return '-';
}

function formatTanggalMasukRekap(?string $dt): string {
    if (empty($dt)) return '-';
    $ts = strtotime($dt);
    return $ts ? date('d/m/Y H:i', $ts) : $dt;
}

$tanggalCetak = date('d') . ' ' . $namaBulanList[(int)date('n')] . ' ' . date('Y');
$jamCetak = date('H:i') . ' WIB';
$adminNama = $_SESSION['user_name'] ?? 'Administrator Satreskrim Polresta Batang';

// =========================================================================
// OUTPUT 1: DOWNLOAD EXCEL (.xls)
// =========================================================================
if ($format === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filenameBase . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: "Times New Roman", Times, serif; font-size: 11pt; }
  table { border-collapse: collapse; width: 100%; }
  th, td { border: 1px solid #333333; padding: 5px 7px; vertical-align: top; }
  th { background-color: #0B2245; color: #FFFFFF; font-weight: bold; text-align: center; }
  .title { font-size: 14pt; font-weight: bold; text-align: center; border: none; }
  .subtitle { font-size: 11pt; text-align: center; border: none; }
  .meta { border: none; font-size: 10.5pt; }
  .txt { mso-number-format: "\@"; }
  .center { text-align: center; }
  .summary-th { background-color: #E8EEF5; color: #000000; font-weight: bold; }
</style>
</head>
<body>
<table>
  <tr><td colspan="12" class="title">REKAPITULASI LAPORAN PELAYANAN MASYARAKAT — SI PELITA</td></tr>
  <tr><td colspan="12" class="subtitle">SATUAN RESERSE KRIMINAL POLRESTA BATANG</td></tr>
  <tr><td colspan="12" class="subtitle">Periode: <?= htmlspecialchars($labelPeriode) ?> | Layanan: <?= htmlspecialchars($labelLayanan) ?></td></tr>
  <tr><td colspan="12" class="meta">Dicetak oleh: <?= htmlspecialchars($adminNama) ?> pada <?= htmlspecialchars($tanggalCetak . ' pukul ' . $jamCetak) ?></td></tr>
  <tr><td colspan="12" class="meta">&nbsp;</td></tr>
  <tr>
    <td colspan="2" class="summary-th">Total Pengajuan</td><td class="center"><b><?= $sumTotal ?></b></td>
    <td colspan="2" class="summary-th">Kehilangan STNK</td><td class="center"><b><?= $sumSTNK ?></b></td>
    <td colspan="2" class="summary-th">Kehilangan BPKB</td><td class="center"><b><?= $sumBPKB ?></b></td>
    <td colspan="2" class="summary-th">Sertifikat Tanah</td><td class="center"><b><?= $sumTanah ?></b></td>
  </tr>
  <tr>
    <td colspan="2" class="summary-th">Menunggu Verifikasi</td><td class="center"><?= $sumMenunggu ?></td>
    <td colspan="2" class="summary-th">Siap BAP</td><td class="center"><?= $sumSiapBap ?></td>
    <td colspan="2" class="summary-th">Selesai / Terverifikasi</td><td class="center"><?= $sumSelesai ?></td>
    <td colspan="2" class="summary-th">Perlu Perbaikan</td><td class="center"><?= $sumPerbaikan ?></td>
  </tr>
  <tr><td colspan="12" class="meta">&nbsp;</td></tr>
  <thead>
    <tr>
      <th>No</th>
      <th>Tanggal Masuk</th>
      <th>Nomor Verifikasi</th>
      <th>Jenis Layanan</th>
      <th>Nama Pemohon</th>
      <th>NIK</th>
      <th>No. WhatsApp</th>
      <th>Obyek Dokumen Hilang</th>
      <th>Polsek Pengantar</th>
      <th>Status Verifikasi</th>
      <th>Jadwal &amp; Ruang BAP</th>
      <th>Nomor BAP / Tiket</th>
    </tr>
  </thead>
  <tbody>
  <?php if (empty($rows)): ?>
    <tr><td colspan="12" class="center">Tidak ada data pengajuan masyarakat pada periode <?= htmlspecialchars($labelPeriode) ?>.</td></tr>
  <?php else: ?>
    <?php foreach ($rows as $idx => $r): ?>
      <?php
        $jl = $r['jenis_layanan'] ?: 'STNK';
        $bapOrTiket = !empty($r['nomor_bap']) ? $r['nomor_bap'] : (!empty($r['nomor_tiket']) ? $r['nomor_tiket'] : '-');
      ?>
      <tr>
        <td class="center"><?= $idx + 1 ?></td>
        <td class="txt center"><?= htmlspecialchars(formatTanggalMasukRekap($r['created_at'] ?? '')) ?></td>
        <td class="txt"><?= htmlspecialchars($r['nomor_verifikasi'] ?? '-') ?></td>
        <td class="center"><?= htmlspecialchars(formatLabelLayananSingkat($jl)) ?></td>
        <td><?= htmlspecialchars($r['nama'] ?? '-') ?></td>
        <td class="txt"><?= htmlspecialchars($r['nik'] ?? '-') ?></td>
        <td class="txt"><?= htmlspecialchars($r['no_hp'] ?? '-') ?></td>
        <td><?= htmlspecialchars(formatObyekRekap($r)) ?></td>
        <td><?= htmlspecialchars($r['polsek_pengantar'] ?? '-') ?></td>
        <td class="center"><?= htmlspecialchars($r['status_verifikasi'] ?? '-') ?></td>
        <td><?= htmlspecialchars(formatJadwalRekap($r)) ?></td>
        <td class="txt"><?= htmlspecialchars($bapOrTiket) ?></td>
      </tr>
    <?php endforeach; ?>
  <?php endif; ?>
  </tbody>
</table>
</body>
</html>
    <?php
    exit;
}

// =========================================================================
// OUTPUT 2: CETAK / SIMPAN PDF RESMI BERKOP SATRESKRIM (A4 LANDSCAPE)
// =========================================================================
$excelQuery = http_build_query([
    'bulan'   => $isAllMonth ? 'all' : $bulanInt,
    'tahun'   => $tahunInt,
    'layanan' => $layanan,
    'status'  => $statusFilter,
    'format'  => 'excel',
]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rekap Laporan <?= htmlspecialchars($labelPeriode) ?> - SI PELITA Satreskrim Polresta Batang</title>
<link rel="icon" type="image/png" href="assets/img/logo.png?v=202612">
<style>
  @page { size: A4 landscape; margin: 12mm 12mm 14mm 12mm; }
  * { box-sizing: border-box; }
  body {
    font-family: "Times New Roman", Times, serif;
    font-size: 10.5pt;
    color: #000000;
    background: #E2E8F0;
    margin: 0;
    padding: 0;
  }
  .toolbar {
    background: #002855;
    color: #FFFFFF;
    padding: 12px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    font-family: system-ui, -apple-system, sans-serif;
    font-size: 13px;
    position: sticky;
    top: 0;
    z-index: 50;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
  }
  .toolbar .actions { display: flex; gap: 8px; flex-wrap: wrap; }
  .btn {
    border: none;
    border-radius: 8px;
    padding: 8px 14px;
    font-weight: 700;
    font-size: 12.5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .btn-gold { background: #D4AF37; color: #001A33; }
  .btn-green { background: #059669; color: #FFFFFF; }
  .btn-ghost { background: rgba(255,255,255,0.14); color: #FFFFFF; border: 1px solid rgba(255,255,255,0.28); }
  .paper {
    width: 273mm;
    min-height: 185mm;
    margin: 18px auto 30px;
    background: #FFFFFF;
    padding: 14mm 14mm 16mm;
    box-shadow: 0 6px 24px rgba(15,23,42,0.16);
  }
  .kop {
    display: flex;
    align-items: center;
    gap: 16px;
    border-bottom: 3px double #000000;
    padding-bottom: 8px;
    margin-bottom: 12px;
  }
  .kop img { height: 64px; width: auto; }
  .kop-text { flex: 1; text-align: center; padding-right: 64px; }
  .kop-text .l1 { font-size: 12pt; font-weight: bold; letter-spacing: 0.3px; }
  .kop-text .l2 { font-size: 11.5pt; font-weight: bold; }
  .kop-text .l3 { font-size: 13pt; font-weight: bold; }
  .kop-text .l4 { font-size: 9.5pt; font-style: italic; margin-top: 2px; }
  .judul { text-align: center; margin: 10px 0 12px; }
  .judul h1 { font-size: 13pt; margin: 0 0 3px; text-transform: uppercase; text-decoration: underline; }
  .judul p { margin: 0; font-size: 10.5pt; }
  .summary-grid {
    display: grid;
    grid-template-columns: repeat(8, 1fr);
    gap: 6px;
    margin-bottom: 12px;
  }
  .sum-box {
    border: 1px solid #333333;
    padding: 5px 6px;
    text-align: center;
    background: #F8FAFC;
  }
  .sum-box .lbl { font-size: 8.5pt; display: block; color: #333333; }
  .sum-box .val { font-size: 13pt; font-weight: bold; color: #000000; }
  table.data {
    width: 100%;
    border-collapse: collapse;
    font-size: 9.3pt;
  }
  table.data th, table.data td {
    border: 1px solid #222222;
    padding: 4.5px 6px;
    vertical-align: top;
    text-align: left;
    line-height: 1.3;
  }
  table.data th {
    background: #0B2245;
    color: #FFFFFF;
    text-align: center;
    font-weight: bold;
  }
  table.data tbody tr:nth-child(even) td { background: #F8FAFC; }
  .center { text-align: center !important; }
  .ttd-wrap {
    margin-top: 18px;
    display: flex;
    justify-content: flex-end;
    page-break-inside: avoid;
  }
  .ttd {
    width: 78mm;
    text-align: center;
    font-size: 10.5pt;
    line-height: 1.4;
  }
  .ttd .space { height: 56px; }
  .foot-note {
    margin-top: 12px;
    font-size: 8.5pt;
    color: #444444;
    border-top: 1px dashed #999999;
    padding-top: 5px;
    display: flex;
    justify-content: space-between;
  }
  @media print {
    body { background: #FFFFFF; }
    .toolbar { display: none !important; }
    .paper { width: 100%; margin: 0; padding: 0; box-shadow: none; }
  }
</style>
</head>
<body>
<div class="toolbar">
  <div>
    <strong>SI PELITA</strong> — Pratinjau Rekap Laporan: <?= htmlspecialchars($labelPeriode) ?> (<?= $sumTotal ?> berkas)
  </div>
  <div class="actions">
    <a href="dashboard_admin.php" class="btn btn-ghost">&larr; Kembali ke Dashboard</a>
    <a href="export_rekap.php?<?= htmlspecialchars($excelQuery) ?>" class="btn btn-green">Download Excel (.xls)</a>
    <button onclick="window.print()" class="btn btn-gold">Cetak / Simpan PDF (A4)</button>
  </div>
</div>

<div class="paper">
  <div class="kop">
    <img src="assets/img/logo.png?v=202612" alt="Logo SI PELITA">
    <div class="kop-text">
      <div class="l1">KEPOLISIAN NEGARA REPUBLIK INDONESIA</div>
      <div class="l2">DAERAH JAWA TENGAH — RESOR KOTA BATANG</div>
      <div class="l3">SATUAN RESERSE KRIMINAL</div>
      <div class="l4">Jalan Gajah Mada No. 200, Batang, Jawa Tengah 51211 | Website: sipelitareksrimpolestabatang.com</div>
    </div>
  </div>

  <div class="judul">
    <h1>REKAPITULASI LAPORAN PELAYANAN KEHILANGAN DOKUMEN (SI PELITA)</h1>
    <p>Periode: <strong><?= htmlspecialchars($labelPeriode) ?></strong> &nbsp;|&nbsp; Layanan: <strong><?= htmlspecialchars($labelLayanan) ?></strong></p>
  </div>

  <div class="summary-grid">
    <div class="sum-box"><span class="lbl">Total Berkas</span><span class="val"><?= $sumTotal ?></span></div>
    <div class="sum-box"><span class="lbl">STNK</span><span class="val"><?= $sumSTNK ?></span></div>
    <div class="sum-box"><span class="lbl">BPKB</span><span class="val"><?= $sumBPKB ?></span></div>
    <div class="sum-box"><span class="lbl">Sertifikat Tanah</span><span class="val"><?= $sumTanah ?></span></div>
    <div class="sum-box"><span class="lbl">Menunggu</span><span class="val"><?= $sumMenunggu ?></span></div>
    <div class="sum-box"><span class="lbl">Siap BAP</span><span class="val"><?= $sumSiapBap ?></span></div>
    <div class="sum-box"><span class="lbl">Selesai</span><span class="val"><?= $sumSelesai ?></span></div>
    <div class="sum-box"><span class="lbl">Perbaikan</span><span class="val"><?= $sumPerbaikan ?></span></div>
  </div>

  <table class="data">
    <thead>
      <tr>
        <th style="width:3%">No</th>
        <th style="width:8%">Tgl Masuk</th>
        <th style="width:10%">No. Verifikasi</th>
        <th style="width:7%">Layanan</th>
        <th style="width:11%">Nama Pemohon</th>
        <th style="width:10%">NIK</th>
        <th style="width:8%">No. WA</th>
        <th style="width:15%">Obyek Dokumen Hilang</th>
        <th style="width:8%">Polsek Awal</th>
        <th style="width:7%">Status</th>
        <th style="width:8%">Jadwal BAP</th>
        <th style="width:5%">No. BAP/Tiket</th>
      </tr>
    </thead>
    <tbody>
    <?php if (empty($rows)): ?>
      <tr><td colspan="12" class="center" style="padding:18px;">Tidak ada data pengajuan masyarakat pada periode <?= htmlspecialchars($labelPeriode) ?>.</td></tr>
    <?php else: ?>
      <?php foreach ($rows as $idx => $r): ?>
        <?php
          $jl = $r['jenis_layanan'] ?: 'STNK';
          $bapOrTiket = !empty($r['nomor_bap']) ? $r['nomor_bap'] : (!empty($r['nomor_tiket']) ? $r['nomor_tiket'] : '-');
        ?>
        <tr>
          <td class="center"><?= $idx + 1 ?></td>
          <td class="center"><?= htmlspecialchars(formatTanggalMasukRekap($r['created_at'] ?? '')) ?></td>
          <td><?= htmlspecialchars($r['nomor_verifikasi'] ?? '-') ?></td>
          <td class="center"><?= htmlspecialchars(formatLabelLayananSingkat($jl)) ?></td>
          <td><?= htmlspecialchars($r['nama'] ?? '-') ?></td>
          <td><?= htmlspecialchars($r['nik'] ?? '-') ?></td>
          <td><?= htmlspecialchars($r['no_hp'] ?? '-') ?></td>
          <td><?= htmlspecialchars(formatObyekRekap($r)) ?></td>
          <td><?= htmlspecialchars($r['polsek_pengantar'] ?? '-') ?></td>
          <td class="center"><?= htmlspecialchars($r['status_verifikasi'] ?? '-') ?></td>
          <td><?= htmlspecialchars(formatJadwalRekap($r)) ?></td>
          <td><?= htmlspecialchars($bapOrTiket) ?></td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
  </table>

  <div class="ttd-wrap">
    <div class="ttd">
      <div>Batang, <?= htmlspecialchars($tanggalCetak) ?></div>
      <div><strong>KEPALA SATUAN RESERSE KRIMINAL</strong></div>
      <div><strong>POLRESTA BATANG</strong></div>
      <div class="space"></div>
      <div><u>_______________________________</u></div>
    </div>
  </div>

  <div class="foot-note">
    <span>Dicetak otomatis melalui SI PELITA Satreskrim Polresta Batang oleh <?= htmlspecialchars($adminNama) ?></span>
    <span>Waktu Cetak: <?= htmlspecialchars($tanggalCetak . ' | ' . $jamCetak) ?></span>
  </div>
</div>
</body>
</html>
