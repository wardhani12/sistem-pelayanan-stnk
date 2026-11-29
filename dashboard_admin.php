<?php
/**
 * Dashboard Administrator Satreskrim Polresta Batang
 * Sistem Pelayanan Surat Kehilangan STNK - PHP Native & MySQL
 */
require_once __DIR__ . '/koneksi.php';
requireAdminLogin();

// Ambil seluruh statistik dalam 1 query agregasi tunggal (jauh lebih ringan di hosting)
$statsRow = $pdo->query("
    SELECT
        COUNT(*) AS total_pengajuan,
        SUM(CASE WHEN status_verifikasi = 'Menunggu Verifikasi' THEN 1 ELSE 0 END) AS total_pending,
        SUM(CASE WHEN status_verifikasi IN ('Diverifikasi/Selesai', 'Terverifikasi / Siap BAP', 'Selesai') THEN 1 ELSE 0 END) AS total_done,
        SUM(CASE WHEN status_verifikasi = 'Perlu Perbaikan' THEN 1 ELSE 0 END) AS total_perbaikan,
        SUM(CASE WHEN jenis_layanan = 'STNK' OR jenis_layanan IS NULL THEN 1 ELSE 0 END) AS total_stnk,
        SUM(CASE WHEN jenis_layanan = 'BPKB' THEN 1 ELSE 0 END) AS total_bpkb,
        SUM(CASE WHEN jenis_layanan = 'SERTIFIKAT_TANAH' THEN 1 ELSE 0 END) AS total_tanah
    FROM `pengajuan`
")->fetch();

$totalPengajuan = (int)($statsRow['total_pengajuan'] ?? 0);
$totalPending   = (int)($statsRow['total_pending'] ?? 0);
$totalDone      = (int)($statsRow['total_done'] ?? 0);
$totalPerbaikan = (int)($statsRow['total_perbaikan'] ?? 0);
$totalSTNK      = (int)($statsRow['total_stnk'] ?? 0);
$totalBPKB      = (int)($statsRow['total_bpkb'] ?? 0);
$totalTanah     = (int)($statsRow['total_tanah'] ?? 0);

// Filter & Pencarian
$filterStatus  = clean_input($_GET['status'] ?? '');
$filterLayanan = clean_input($_GET['layanan'] ?? '');
$search        = clean_input($_GET['search'] ?? '');

$sql = "SELECT * FROM `pengajuan` WHERE 1=1";
$params = [];

if (!empty($filterStatus)) {
    if ($filterStatus === 'Diverifikasi/Selesai') {
        $sql .= " AND status_verifikasi IN ('Diverifikasi/Selesai', 'Terverifikasi / Siap BAP', 'Selesai')";
    } else {
        $sql .= " AND status_verifikasi = :status";
        $params['status'] = $filterStatus;
    }
}

if (!empty($filterLayanan)) {
    if ($filterLayanan === 'STNK') {
        $sql .= " AND (jenis_layanan = 'STNK' OR jenis_layanan IS NULL)";
    } else {
        $sql .= " AND jenis_layanan = :layanan";
        $params['layanan'] = $filterLayanan;
    }
}

if (!empty($search)) {
    $sql .= " AND (nomor_verifikasi LIKE :s1 OR nama LIKE :s2 OR nopol LIKE :s3 OR no_hp LIKE :s4 OR nomor_sertifikat LIKE :s5 OR lokasi_tanah LIKE :s6)";
    $params['s1'] = "%{$search}%";
    $params['s2'] = "%{$search}%";
    $params['s3'] = "%{$search}%";
    $params['s4'] = "%{$search}%";
    $params['s5'] = "%{$search}%";
    $params['s6'] = "%{$search}%";
}

$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarPengajuan = $stmt->fetchAll();

// Enrich setiap baris dengan persyaratan dinamis, checklist ter-decode, & status pencatatan BAP (Single Source of Truth)
foreach ($daftarPengajuan as &$pRow) {
    $jL = $pRow['jenis_layanan'] ?? 'STNK';
    $pRow['persyaratan_list']  = getPersyaratanLayanan($jL, $pRow);
    $pRow['checklist_decoded'] = decodeChecklistDokumen($pRow);
    $pRow['is_bap_recorded']   = isBapRecorded($pRow);
}
unset($pRow);

// Ambil data Feedback IKM
$feedbacks = $pdo->query("SELECT * FROM `feedback` ORDER BY id DESC LIMIT 10")->fetchAll();

// Daftar tahun tersedia untuk Rekap Bulanan
$tahunList = [];
try {
    $yrRows = $pdo->query("SELECT DISTINCT YEAR(`created_at`) AS thn FROM `pengajuan` WHERE `created_at` IS NOT NULL ORDER BY thn DESC")->fetchAll();
    foreach ($yrRows as $yr) {
        if (!empty($yr['thn'])) {
            $tahunList[] = (int)$yr['thn'];
        }
    }
} catch (Throwable $e) {
    // Abaikan jika gagal
}
$tahunSekarang = (int)date('Y');
if (!in_array($tahunSekarang, $tahunList, true)) {
    array_unshift($tahunList, $tahunSekarang);
}
rsort($tahunList);
$bulanSekarang = (int)date('n');
$daftarBulanRekap = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Satreskrim Polresta Batang</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        polriBlue: {
                            DEFAULT: '#002855',
                            dark: '#001A33',
                            light: '#1D4ED8'
                        },
                        polriGold: {
                            DEFAULT: '#D4AF37',
                            light: '#F3E5AB',
                            dark: '#AA8C2C'
                        }
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://cdn.tailwindcss.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=202612">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-full flex flex-col antialiased">

    <!-- Top Mode & User Info Bar -->
    <div class="bg-slate-900 text-white px-4 py-2 text-xs flex flex-wrap justify-between items-center border-b border-slate-800">
        <div class="flex items-center space-x-2">
            <span class="bg-polriGold text-polriBlue-dark font-bold px-2 py-0.5 rounded text-[10px] uppercase">Portal Petugas</span>
            <span class="text-slate-300">Halo, <strong><?= htmlspecialchars($_SESSION['user_name'] ?? 'Petugas Satreskrim') ?></strong></span>
        </div>
        <div class="flex items-center space-x-3 mt-1 sm:mt-0">
            <span class="bg-amber-500 text-slate-950 font-bold px-2.5 py-0.5 rounded text-[10px] uppercase">
                <i class="fa-solid fa-user-shield mr-1"></i> Admin Satreskrim
            </span>
            <a href="ganti_password.php" class="bg-slate-800 hover:bg-slate-700 text-slate-200 px-2.5 py-1 rounded-md font-semibold text-xs transition flex items-center gap-1 border border-slate-700">
                <i class="fa-solid fa-key"></i> Ganti Password
            </a>
            <a href="index.php" target="_blank" class="bg-blue-600 hover:bg-blue-700 text-white px-2.5 py-1 rounded-md font-semibold text-xs transition flex items-center gap-1">
                <i class="fa-solid fa-eye"></i> Lihat Portal Publik
            </a>
            <a href="logout.php" class="bg-red-600/90 hover:bg-red-700 text-white px-2.5 py-1 rounded-md font-semibold text-xs transition flex items-center gap-1">
                <i class="fa-solid fa-power-off"></i> Keluar
            </a>
        </div>
    </div>

    <!-- Header / Navbar Institusi -->
    <header class="bg-polriBlue-dark text-white shadow-md border-b-4 border-polriGold sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="bg-white/10 p-1.5 rounded-xl border border-polriGold/40 shadow-sm flex items-center justify-center">
                    <img src="assets/img/logo.png?v=202612" alt="Logo Polda Jateng Polresta Batang" class="h-12 w-auto object-contain">
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="bg-amber-400 text-slate-950 font-black px-2.5 py-0.5 rounded text-[11px] uppercase tracking-wider shadow-sm">SI PELITA 💡</span>
                        <h1 class="text-base sm:text-lg font-bold tracking-wide uppercase text-polriGold-light">Satreskrim Polresta Batang</h1>
                    </div>
                    <p class="text-xs text-slate-300">Sistem Informasi Pelayanan Terpadu Polresta Batang</p>
                </div>
            </div>
            <div class="hidden lg:flex items-center space-x-3 text-xs">
                <a href="https://wa.me/6285784272543" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg font-semibold flex items-center gap-2 transition shadow-sm">
                    <i class="fa-brands fa-whatsapp text-sm"></i> Hotline: 085784272543
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

        <!-- Banner Admin -->
        <div class="bg-gradient-to-r from-polriBlue-dark via-polriBlue to-blue-900 rounded-2xl p-6 sm:p-8 text-white shadow-xl flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="bg-polriGold text-polriBlue-dark font-bold px-3 py-1 rounded-full text-xs uppercase tracking-wider">Portal Layanan Terpadu</span>
                <h2 class="text-2xl font-extrabold mt-2">Dashboard Verifikasi & Penjadwalan Berkas</h2>
                <p class="text-slate-300 text-xs sm:text-sm mt-1">Periksa berkas masyarakat, koreksi kesalahan ketik, tentukan jadwal pengambilan, atau berikan catatan revisi dokumen.</p>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="location.reload()" class="bg-white/10 hover:bg-white/20 text-white font-semibold px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-2 border border-white/20">
                    <i class="fa-solid fa-rotate"></i> Muat Ulang
                </button>
            </div>
        </div>

        <!-- 4 Statistik Card -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase text-slate-500">Total Pengajuan Masuk</p>
                    <h4 class="text-3xl font-extrabold text-polriBlue mt-1"><?= $totalPengajuan ?></h4>
                </div>
                <div class="bg-blue-50 text-polriBlue p-3.5 rounded-xl text-xl"><i class="fa-solid fa-folder-open"></i></div>
            </div>

            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase text-slate-500">Menunggu Verifikasi</p>
                    <h4 class="text-3xl font-extrabold text-amber-600 mt-1"><?= $totalPending ?></h4>
                </div>
                <div class="bg-amber-50 text-amber-600 p-3.5 rounded-xl text-xl"><i class="fa-solid fa-clock-rotate-left"></i></div>
            </div>

            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase text-slate-500">Siap Diambil / Selesai</p>
                    <h4 class="text-3xl font-extrabold text-emerald-600 mt-1"><?= $totalDone ?></h4>
                </div>
                <div class="bg-emerald-50 text-emerald-600 p-3.5 rounded-xl text-xl"><i class="fa-solid fa-circle-check"></i></div>
            </div>

            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase text-slate-500">Perlu Perbaikan</p>
                    <h4 class="text-3xl font-extrabold text-rose-600 mt-1"><?= $totalPerbaikan ?></h4>
                </div>
                <div class="bg-rose-50 text-rose-600 p-3.5 rounded-xl text-xl"><i class="fa-solid fa-triangle-exclamation"></i></div>
            </div>
        </div>

        <!-- Panel Rekap Laporan Bulanan (Download Excel & Cetak PDF) -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="bg-emerald-50 text-emerald-700 p-3 rounded-xl text-lg shrink-0">
                        <i class="fa-solid fa-file-excel"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-polriBlue">Unduh Rekap Laporan Bulanan &amp; Tahunan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Pilih periode dan layanan untuk mengunduh rekap Excel atau cetak PDF berkop Satreskrim.</p>
                    </div>
                </div>
                <form method="GET" action="export_rekap.php" class="flex flex-wrap items-center gap-2">
                    <select name="bulan" aria-label="Pilih Bulan Rekap" class="bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-polriBlue">
                        <option value="all">Semua Bulan (1 Tahun)</option>
                        <?php foreach ($daftarBulanRekap as $numBln => $nmBln): ?>
                            <option value="<?= $numBln ?>" <?= $numBln === $bulanSekarang ? 'selected' : '' ?>><?= $nmBln ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="tahun" aria-label="Pilih Tahun Rekap" class="bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-polriBlue">
                        <?php foreach ($tahunList as $thnOpt): ?>
                            <option value="<?= $thnOpt ?>" <?= $thnOpt === $tahunSekarang ? 'selected' : '' ?>><?= $thnOpt ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="layanan" aria-label="Pilih Layanan Rekap" class="bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 focus:outline-none focus:border-polriBlue">
                        <option value="ALL">Semua Layanan</option>
                        <option value="STNK">Kehilangan STNK</option>
                        <option value="BPKB">Kehilangan BPKB</option>
                        <option value="SERTIFIKAT_TANAH">Sertifikat Tanah</option>
                    </select>
                    <button type="submit" name="format" value="excel" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3.5 py-2 rounded-xl text-xs transition shadow-sm flex items-center gap-1.5">
                        <i class="fa-solid fa-file-arrow-down"></i> Download Excel
                    </button>
                    <button type="submit" name="format" value="pdf" formtarget="_blank" class="bg-polriBlue hover:bg-polriBlue-dark text-white font-bold px-3.5 py-2 rounded-xl text-xs transition shadow-sm flex items-center gap-1.5">
                        <i class="fa-solid fa-print"></i> Cetak / PDF
                    </button>
                </form>
            </div>
        </div>

        <!-- Filter Toolbar: Status & Jenis Layanan -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 space-y-4">
            <!-- Row 1: Filter Jenis Layanan -->
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase text-slate-500"><i class="fa-solid fa-layer-group mr-1 text-polriBlue"></i> Layanan:</span>
                    <div class="flex flex-wrap gap-1.5">
                        <a href="dashboard_admin.php<?= !empty($filterStatus) ? '?status=' . urlencode($filterStatus) : '' ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold transition <?= empty($filterLayanan) ? 'bg-polriBlue text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                            Semua Layanan (<?= $totalPengajuan ?>)
                        </a>
                        <a href="dashboard_admin.php?layanan=STNK<?= !empty($filterStatus) ? '&status=' . urlencode($filterStatus) : '' ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold transition <?= $filterLayanan === 'STNK' ? 'bg-blue-600 text-white shadow' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' ?>">
                            <i class="fa-solid fa-motorcycle mr-1"></i> STNK (<?= $totalSTNK ?>)
                        </a>
                        <a href="dashboard_admin.php?layanan=BPKB<?= !empty($filterStatus) ? '&status=' . urlencode($filterStatus) : '' ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold transition <?= $filterLayanan === 'BPKB' ? 'bg-amber-500 text-slate-950 shadow' : 'bg-amber-50 text-amber-800 hover:bg-amber-100' ?>">
                            <i class="fa-solid fa-car-side mr-1"></i> BPKB (<?= $totalBPKB ?>)
                        </a>
                        <a href="dashboard_admin.php?layanan=SERTIFIKAT_TANAH<?= !empty($filterStatus) ? '&status=' . urlencode($filterStatus) : '' ?>" class="px-3 py-1.5 rounded-lg text-xs font-bold transition <?= $filterLayanan === 'SERTIFIKAT_TANAH' ? 'bg-emerald-600 text-white shadow' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' ?>">
                            <i class="fa-solid fa-mountain-sun mr-1"></i> Sertifikat Tanah (<?= $totalTanah ?>)
                        </a>
                    </div>
                </div>

                <!-- Search Form -->
                <form method="GET" action="dashboard_admin.php" class="flex gap-2 w-full sm:w-auto">
                    <?php if (!empty($filterStatus)): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
                    <?php endif; ?>
                    <?php if (!empty($filterLayanan)): ?>
                        <input type="hidden" name="layanan" value="<?= htmlspecialchars($filterLayanan) ?>">
                    <?php endif; ?>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari Kode, Nama, Nopol, Sertifikat..." class="bg-slate-50 border border-slate-300 rounded-xl px-4 py-1.5 text-xs focus:outline-none focus:border-polriBlue w-full sm:w-64">
                    <button type="submit" class="bg-polriBlue hover:bg-polriBlue-dark text-white px-3.5 py-1.5 rounded-xl text-xs font-bold transition shadow-sm">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                    <?php if (!empty($search)): ?>
                        <a href="dashboard_admin.php<?= !empty($filterStatus) ? '?status=' . urlencode($filterStatus) : '' ?><?= !empty($filterLayanan) ? '&layanan=' . urlencode($filterLayanan) : '' ?>" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-3 py-1.5 rounded-xl text-xs flex items-center justify-center transition">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Row 2: Filter Status -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase text-slate-500"><i class="fa-solid fa-filter mr-1 text-polriGold"></i> Status:</span>
                <a href="dashboard_admin.php<?= !empty($filterLayanan) ? '?layanan=' . urlencode($filterLayanan) : '' ?>" class="px-3 py-1 rounded-lg text-xs font-semibold transition <?= empty($filterStatus) ? 'bg-polriBlue text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    Semua Status
                </a>
                <a href="dashboard_admin.php?status=<?= urlencode('Menunggu Verifikasi') ?><?= !empty($filterLayanan) ? '&layanan=' . urlencode($filterLayanan) : '' ?>" class="px-3 py-1 rounded-lg text-xs font-semibold transition <?= $filterStatus === 'Menunggu Verifikasi' ? 'bg-amber-500 text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    Menunggu (<?= $totalPending ?>)
                </a>
                <a href="dashboard_admin.php?status=<?= urlencode('Diverifikasi/Selesai') ?><?= !empty($filterLayanan) ? '&layanan=' . urlencode($filterLayanan) : '' ?>" class="px-3 py-1 rounded-lg text-xs font-semibold transition <?= $filterStatus === 'Diverifikasi/Selesai' ? 'bg-emerald-600 text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    Diverifikasi / Siap BAP (<?= $totalDone ?>)
                </a>
                <a href="dashboard_admin.php?status=<?= urlencode('Perlu Perbaikan') ?><?= !empty($filterLayanan) ? '&layanan=' . urlencode($filterLayanan) : '' ?>" class="px-3 py-1 rounded-lg text-xs font-semibold transition <?= $filterStatus === 'Perlu Perbaikan' ? 'bg-rose-600 text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    Perlu Perbaikan (<?= $totalPerbaikan ?>)
                </a>
            </div>
        </div>

        <!-- Tabel Data Pengajuan Masuk -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-6 border-b border-slate-200 flex justify-between items-center flex-wrap gap-4">
                <div>
                    <h3 class="text-lg font-bold text-polriBlue">Daftar Berkas Pengajuan Surat Kehilangan</h3>
                    <p class="text-xs text-slate-500">Klik "Verifikasi & Jadwal" untuk mengubah status atau menentukan waktu pengambilan berkas.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-100 text-slate-600 uppercase tracking-wider border-b border-slate-200">
                            <th class="p-4 font-bold">Layanan & No. Verif</th>
                            <th class="p-4 font-bold">Pemohon & Kontak</th>
                            <th class="p-4 font-bold">Obyek / Dokumen Hilang</th>
                            <th class="p-4 font-bold">Polsek Awal</th>
                            <th class="p-4 font-bold">Status Verifikasi</th>
                            <th class="p-4 font-bold">Jadwal Pengambilan / BAP</th>
                            <th class="p-4 font-bold text-center">Aksi Petugas Satreskrim</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200" id="adminTableBody">
                        <?php if (empty($daftarPengajuan)): ?>
                            <tr>
                                <td colspan="7" class="p-8 text-center text-slate-400">
                                    <i class="fa-solid fa-folder-open text-3xl mb-2 text-slate-300"></i>
                                    <p>Tidak ada data pengajuan yang sesuai dengan kriteria.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarPengajuan as $row): ?>
                                <?php
                                    $jenisLayanan = $row['jenis_layanan'] ?? 'STNK';
                                    $isTanah = ($jenisLayanan === 'SERTIFIKAT_TANAH');
                                    $isBpkb  = ($jenisLayanan === 'BPKB');

                                    // Badge Status
                                    $statusBadge = getStatusBadge($row['status_verifikasi']);
                                    $serviceBadge = getServiceBadge($jenisLayanan);

                                    // Format no HP untuk WhatsApp
                                    $waNumber = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $row['no_hp']));
                                    $waText = "Halo {$row['nama']}, kami dari Satreskrim Polresta Batang menginformasikan perkembangan berkas permohonan surat kehilangan {$jenisLayanan} Anda (No. Verifikasi: {$row['nomor_verifikasi']}). Status saat ini: {$row['status_verifikasi']}.";
                                    if (!empty($row['jadwal_bap'])) {
                                        $waText .= " Jadwal BAP di Satreskrim: {$row['jadwal_bap']} di {$row['ruang_bap']}.";
                                    } elseif (!empty($row['jadwal_pengambilan'])) {
                                        $waText .= " Jadwal pengambilan surat: {$row['jadwal_pengambilan']}.";
                                    }
                                    if (!empty($row['catatan_perbaikan'])) {
                                        $waText .= " Catatan perbaikan berkas: {$row['catatan_perbaikan']}.";
                                    }
                                ?>
                                <tr class="hover:bg-slate-50 transition" id="row-<?= $row['id'] ?>">
                                    <td class="p-4 font-mono font-bold text-polriBlue">
                                        <div class="mb-1"><?= $serviceBadge ?></div>
                                        <span class="text-sm"><?= htmlspecialchars($row['nomor_verifikasi']) ?></span>
                                        <span class="block text-[10px] text-slate-400 font-sans font-normal mt-0.5">
                                            <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <strong class="text-slate-800 block text-sm"><?= htmlspecialchars($row['nama']) ?></strong>
                                        <span class="text-slate-500 text-[11px] block">NIK: <?= htmlspecialchars($row['nik']) ?></span>
                                        <span class="text-slate-500 text-[11px] inline-flex items-center gap-1 mt-0.5">
                                            <i class="fa-brands fa-whatsapp text-emerald-600"></i> <?= htmlspecialchars($row['no_hp']) ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <?php if ($isTanah): ?>
                                            <span class="font-mono font-extrabold text-emerald-900 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-300 text-xs block mb-1">
                                                <?= htmlspecialchars($row['nomor_sertifikat'] ?: 'Sertifikat Tanah') ?>
                                            </span>
                                            <span class="text-slate-700 text-xs font-semibold block">A.N: <?= htmlspecialchars($row['atas_nama_hak'] ?: $row['nama']) ?></span>
                                            <span class="text-slate-500 text-[11px] block"><?= htmlspecialchars($row['lokasi_tanah'] ?: '-') ?> (<?= htmlspecialchars($row['luas_tanah'] ? $row['luas_tanah'].' m²' : '-') ?>)</span>
                                        <?php else: ?>
                                            <span class="font-mono font-extrabold text-slate-800 bg-slate-100 px-2 py-0.5 rounded border border-slate-300 text-xs">
                                                <?= htmlspecialchars($row['nopol'] ?: '-') ?>
                                            </span>
                                            <span class="text-slate-600 text-xs block mt-1"><?= htmlspecialchars($row['merek'] ?: '-') ?></span>
                                            <span class="text-slate-400 text-[11px] block">A.N: <?= htmlspecialchars($row['atas_nama_stnk'] ?: $row['nama']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-slate-700">
                                        <span class="bg-blue-50 text-polriBlue px-2 py-1 rounded text-[11px] font-medium border border-blue-100">
                                            <?= htmlspecialchars($row['polsek_pengantar']) ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <?= $statusBadge ?>
                                    </td>
                                    <td class="p-4 max-w-xs">
                                        <?php if (!empty($row['jadwal_bap']) && ($row['status_verifikasi'] === 'Terverifikasi / Siap BAP' || $row['status_verifikasi'] === 'Diverifikasi/Selesai' || $row['status_verifikasi'] === 'Selesai')): ?>
                                            <div class="text-indigo-800 bg-indigo-50 p-2 rounded-lg border border-indigo-200 text-[11px]">
                                                <i class="fa-solid fa-calendar-check mr-1 text-indigo-600"></i>
                                                <strong>Jadwal BAP:</strong><br>
                                                <span><?= date('d/m/Y H:i', strtotime($row['jadwal_bap'])) ?> WIB</span>
                                                <span class="block text-[10px] text-indigo-700 mt-0.5"><?= htmlspecialchars($row['ruang_bap'] ?? 'Ruang Satreskrim') ?></span>
                                            </div>
                                        <?php elseif (!empty($row['jadwal_pengambilan'])): ?>
                                            <div class="text-emerald-700 text-[11px]">
                                                <i class="fa-regular fa-calendar-check mr-1"></i>
                                                <strong><?= htmlspecialchars($row['jadwal_pengambilan']) ?></strong>
                                                <span class="block text-[10px] text-slate-500 mt-0.5 font-mono">Tiket: <?= htmlspecialchars($row['nomor_tiket'] ?? '-') ?></span>
                                            </div>
                                        <?php elseif ($row['status_verifikasi'] === 'Perlu Perbaikan'): ?>
                                            <div class="text-rose-700 bg-rose-50 p-2 rounded-lg border border-rose-200 text-[11px] leading-tight">
                                                <i class="fa-solid fa-circle-exclamation mr-1"></i>
                                                <span><?= htmlspecialchars($row['catatan_perbaikan'] ?: 'Periksa kembali kelengkapan berkas.') ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-slate-400 italic text-[11px]">Belum diverifikasi</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-center">
                                        <div class="flex flex-col sm:flex-row items-center justify-center gap-1.5 flex-wrap">
                                            <!-- Tombol Verifikasi & Jadwal -->
                                            <button type="button" 
                                                onclick="openStatusModal(<?= $row['id'] ?>)" 
                                                class="w-full sm:w-auto bg-polriBlue hover:bg-polriBlue-dark text-white px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition flex items-center justify-center gap-1 shadow-sm">
                                                <i class="fa-solid fa-clipboard-check"></i> Verifikasi
                                            </button>

                                            <!-- Tombol Isi / Cetak BAP (Berlaku untuk STNK, BPKB, & Sertifikat Tanah) -->
                                            <button type="button"
                                                onclick="openBapModal(<?= $row['id'] ?>)"
                                                class="w-full sm:w-auto bg-amber-600 hover:bg-amber-700 text-white px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition flex items-center justify-center gap-1 shadow-sm" title="Isi keterangan masyarakat & cetak Berita Acara Pemeriksaan (BAP)">
                                                <i class="fa-solid fa-file-signature"></i> Isi / Cetak BAP
                                            </button>

                                            <?php
                                                $labelBtnSk = $jenisLayanan === 'BPKB'
                                                    ? 'Cetak SK BPKB'
                                                    : ($jenisLayanan === 'SERTIFIKAT_TANAH' ? 'Cetak SK Tanah' : 'Cetak SK STNK');
                                            ?>
                                            <!-- Cetak Surat Keterangan Resmi DPB (STNK / BPKB / Sertifikat Tanah) -->
                                            <a href="cetak_surat.php?id=<?= (int)$row['id'] ?>"
                                                target="_blank"
                                                class="w-full sm:w-auto bg-indigo-600 hover:bg-indigo-700 text-white px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition flex items-center justify-center gap-1 shadow-sm" title="Isi &amp; cetak Surat Keterangan (DPB) resmi Resor Kota Batang">
                                                <i class="fa-solid fa-print"></i> <?= $labelBtnSk ?>
                                            </a>

                                            <!-- Tombol WhatsApp Pelapor -->
                                            <a href="https://wa.me/<?= $waNumber ?>?text=<?= rawurlencode($waText) ?>" 
                                                target="_blank" 
                                                class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white px-2 py-1.5 rounded-lg text-[11px] font-semibold transition flex items-center justify-center gap-1 shadow-sm">
                                                <i class="fa-brands fa-whatsapp"></i> WA
                                            </a>

                                            <!-- Tombol Hapus -->
                                            <button type="button" 
                                                onclick="deletePengajuan(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nomor_verifikasi']) ?>')" 
                                                class="w-full sm:w-auto bg-slate-200 hover:bg-rose-100 hover:text-rose-700 text-slate-600 px-2 py-1.5 rounded-lg text-[11px] transition" title="Hapus Berkas">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Bagian Feedback & Ulasan IKM Masyarakat -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="bg-amber-100 text-amber-700 p-3 rounded-xl text-lg">
                        <i class="fa-solid fa-star-half-stroke"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-polriBlue">Ulasan & Survei Kepuasan Masyarakat (IKM)</h3>
                        <p class="text-xs text-slate-500">Umpan balik penilaian langsung dari masyarakat di sistem</p>
                    </div>
                </div>
                <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-3 py-1 rounded-full">
                    Total: <?= count($feedbacks) ?> Ulasan
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php if (empty($feedbacks)): ?>
                    <p class="text-slate-400 text-xs italic col-span-3">Belum ada ulasan masyarakat yang masuk.</p>
                <?php else: ?>
                    <?php foreach ($feedbacks as $fb): ?>
                        <div class="bg-slate-50 border border-slate-200 p-4 rounded-xl space-y-2">
                            <div class="flex justify-between items-center">
                                <strong class="text-xs font-bold text-slate-800"><?= htmlspecialchars($fb['nama']) ?></strong>
                                <div class="text-amber-400 text-xs">
                                    <?php for ($i = 0; $i < (int)$fb['rating']; $i++): ?>
                                        <i class="fa-solid fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">"<?= htmlspecialchars($fb['komentar']) ?>"</p>
                            <span class="text-[10px] text-slate-400 block text-right"><?= date('d M Y, H:i', strtotime($fb['created_at'])) ?> WIB</span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </main>

    <!-- Footer Resmi -->
    <footer class="bg-polriBlue-dark text-slate-400 border-t border-slate-800 text-xs py-6 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
            <div>
                <p class="font-bold text-white uppercase tracking-wider">Satuan Reserse Kriminal - Polresta Batang</p>
                <p class="text-slate-400 mt-0.5">Jl. Gajah Mada No.200, Batang, Jawa Tengah 51211 | Hotline WA: 085784272543</p>
            </div>
            <div class="text-slate-400">
                &copy; 2026 Polri Presisi. Sistem Pelayanan STNK.
            </div>
        </div>
    </footer>

    <!-- ======================================================== -->
    <!-- MODAL 1: UBAH STATUS, PENJADWALAN, & CATATAN PERBAIKAN  -->
    <!-- ======================================================== -->
    <div id="statusModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden overflow-y-auto p-3 sm:p-6 flex items-center justify-center">
        <div class="bg-white rounded-2xl max-w-lg w-full max-h-[92vh] flex flex-col shadow-2xl border border-slate-200 my-auto overflow-hidden">
            <!-- Header Modal (Tetap Terlihat) -->
            <div class="flex items-center justify-between p-5 pb-3 border-b border-slate-200 bg-white flex-shrink-0">
                <div class="flex items-center gap-2">
                    <div class="bg-polriBlue text-polriGold p-2 rounded-lg text-sm">
                        <i class="fa-solid fa-clipboard-check"></i>
                    </div>
                    <h3 class="text-base font-bold text-polriBlue">Verifikasi Berkas & Penjadwalan</h3>
                </div>
                <button type="button" onclick="closeStatusModal()" class="text-slate-400 hover:text-slate-600 text-lg p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Body Modal (Bisa Digeser / Di-scroll dengan Bebas) -->
            <form id="statusForm" onsubmit="handleStatusSubmit(event)" class="flex flex-col flex-grow overflow-hidden">
                <div class="p-5 overflow-y-auto space-y-4 flex-grow">
                    <input type="hidden" id="modal_status_id">

                    <div class="bg-blue-50 border border-blue-200 p-3 rounded-xl text-xs space-y-1">
                        <p class="font-bold text-polriBlue" id="modal_status_code">-</p>
                        <p class="text-slate-600" id="modal_status_info">-</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Status Verifikasi <span class="text-red-500">*</span></label>
                        <select id="modal_status_val" onchange="toggleStatusInputs()" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold focus:outline-none focus:border-polriBlue">
                            <option value="Menunggu Verifikasi">Menunggu Verifikasi (Pending)</option>
                            <option value="Terverifikasi / Siap BAP">Terverifikasi / Siap BAP (Satreskrim)</option>
                            <option value="Diverifikasi/Selesai">Diverifikasi / Siap Diambil (STNK Selesai)</option>
                            <option value="Perlu Perbaikan">Perlu Perbaikan (Dokumen Salah/Kurang)</option>
                            <option value="Selesai">Selesai (Pelayanan Tuntas)</option>
                        </select>
                    </div>

                    <!-- Checklist Berkas Dinamis Sesuai Jenis Layanan -->
                    <div class="border border-slate-200 rounded-xl p-3.5 bg-slate-50 space-y-2.5">
                        <div class="flex items-center justify-between pb-1 border-b border-slate-200">
                            <label class="block text-xs font-bold uppercase text-slate-700">
                                <i class="fa-solid fa-list-check text-polriBlue mr-1"></i> Verifikasi Kelengkapan Persyaratan (<span id="modal_layanan_badge_text">STNK</span>)
                            </label>
                            <button type="button" onclick="checkAllDynamicDocs(true)" class="text-[10px] text-blue-600 hover:underline font-semibold">Tandai Semua Sesuai</button>
                        </div>

                        <!-- Container Checklist Item Dinamis via JS -->
                        <div id="dynamic_checklist_container" class="space-y-2 text-xs max-h-56 overflow-y-auto pr-1">
                            <!-- Diisi oleh JS openStatusModal -->
                        </div>
                    </div>

                    <!-- Input Khusus Jadwal BAP (Untuk BPKB & Sertifikat Tanah) -->
                    <div id="field_jadwal_bap" class="hidden space-y-2 bg-indigo-50 border border-indigo-200 p-3.5 rounded-xl">
                        <label class="block text-xs font-bold uppercase text-indigo-900">
                            <i class="fa-solid fa-calendar-check mr-1 text-indigo-700"></i> Jadwal Pemeriksaan / BAP di Satreskrim
                        </label>
                        <p class="text-[11px] text-slate-600">Jadwal pemeriksaan resmi yang akan diterima masyarakat untuk hadir di kantor Satreskrim Polresta Batang.</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-1">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Waktu Jadwal BAP</label>
                                <input type="datetime-local" id="modal_jadwal_bap_val" class="w-full bg-white border border-indigo-300 rounded-lg px-3 py-1.5 text-xs focus:outline-none focus:border-indigo-600 font-semibold text-slate-800">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Ruang Pemeriksaan</label>
                                <input type="text" id="modal_ruang_bap_val" placeholder="Ruang Riksa Satreskrim" class="w-full bg-white border border-indigo-300 rounded-lg px-3 py-1.5 text-xs focus:outline-none focus:border-indigo-600 text-slate-800">
                            </div>
                        </div>
                    </div>

                    <!-- Input Khusus Jika Diverifikasi: Jadwal Pengambilan -->
                    <div id="field_jadwal" class="hidden space-y-1 bg-emerald-50 border border-emerald-200 p-3.5 rounded-xl">
                        <label class="block text-xs font-bold uppercase text-emerald-800">
                            <i class="fa-regular fa-calendar-check mr-1"></i> Tentukan Jadwal Pengambilan Berkas
                        </label>
                        <p class="text-[11px] text-slate-600">Jadwal ini akan langsung tampil di halaman pelacakan masyarakat dan tiket QR.</p>
                        <input type="text" id="modal_jadwal_val" placeholder="Contoh: Kamis, 19 November 2026 | Pukul 09.00 - 13.00 WIB" class="w-full bg-white border border-emerald-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-emerald-600 font-semibold text-slate-800 mt-1">
                    </div>

                    <!-- Input Khusus Jika Perlu Perbaikan: Catatan Dokumen Salah -->
                    <div id="field_catatan" class="hidden space-y-1 bg-rose-50 border border-rose-200 p-3.5 rounded-xl">
                        <label class="block text-xs font-bold uppercase text-rose-800">
                            <i class="fa-solid fa-triangle-exclamation mr-1"></i> Keterangan Dokumen yang Salah / Kurang
                        </label>
                        <p class="text-[11px] text-slate-600">Masyarakat akan membaca pesan ini saat melacak status agar tahu dokumen apa yang perlu diperbaiki.</p>
                        <textarea id="modal_catatan_val" rows="3" placeholder="Contoh: Foto dokumen buram atau tidak terbaca jelas. Mohon unggah/bawa berkas fisik yang jelas." class="w-full bg-white border border-rose-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-rose-600 text-slate-800 mt-1"></textarea>
                    </div>
                </div>

                <!-- Footer Modal (Tombol Bawah Selalu Terlihat) -->
                <div class="flex flex-wrap gap-2 p-4 sm:p-5 pt-3 border-t border-slate-200 bg-slate-50 flex-shrink-0">
                    <button type="button" onclick="closeStatusModal()" class="flex-1 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold py-2.5 rounded-xl text-xs transition">
                        Batal
                    </button>
                    <button type="button" onclick="sendWaNotification()" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-3.5 rounded-xl text-xs transition flex items-center justify-center gap-1.5 shadow" title="Kirim Pesan WhatsApp Langsung ke Pemohon">
                        <i class="fa-brands fa-whatsapp text-sm"></i> Kirim WA Pemohon
                    </button>
                    <button type="submit" class="flex-1 bg-polriBlue hover:bg-polriBlue-dark text-white font-bold py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-1 shadow">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Status
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL 2: EDIT DATA PENGAJUAN (KOREKSI KETIK PEMOHON)     -->
    <!-- ======================================================== -->
    <div id="editModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden overflow-y-auto p-3 sm:p-6 flex items-center justify-center">
        <div class="bg-white rounded-2xl max-w-lg w-full max-h-[92vh] flex flex-col shadow-2xl border border-slate-200 my-auto overflow-hidden">
            <!-- Header Modal -->
            <div class="flex items-center justify-between p-5 pb-3 border-b border-slate-200 bg-white flex-shrink-0">
                <div class="flex items-center gap-2">
                    <div class="bg-amber-500 text-slate-950 p-2 rounded-lg text-sm">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </div>
                    <h3 class="text-base font-bold text-polriBlue">Koreksi Data Pengajuan Pemohon</h3>
                </div>
                <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 text-lg p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Body Modal (Scrollable) -->
            <form id="editForm" onsubmit="handleEditSubmit(event)" class="flex flex-col flex-grow overflow-hidden">
                <div class="p-5 overflow-y-auto space-y-3.5 flex-grow">
                    <input type="hidden" id="edit_id">

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nama Pemohon (KTP)</label>
                        <input type="text" id="edit_nama" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">NIK Pemohon</label>
                            <input type="text" id="edit_nik" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor WhatsApp</label>
                            <input type="tel" id="edit_no_hp" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor Polisi (Nopol)</label>
                            <input type="text" id="edit_nopol" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono uppercase focus:outline-none focus:border-polriBlue">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Merek / Jenis Kendaraan</label>
                            <input type="text" id="edit_merek" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Polsek Laporan Awal (12 Polsek + 1 SPKT)</label>
                        <select id="edit_polsek" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            <option value="Polsek Batang Kota">1. Polsek Batang Kota</option>
                            <option value="Polsek Warungasem">2. Polsek Warungasem</option>
                            <option value="Polsek Wonotunggal">3. Polsek Wonotunggal</option>
                            <option value="Polsek Bandar">4. Polsek Bandar</option>
                            <option value="Polsek Blado">5. Polsek Blado</option>
                            <option value="Polsek Reban">6. Polsek Reban</option>
                            <option value="Polsek Bawang">7. Polsek Bawang</option>
                            <option value="Polsek Tersono">8. Polsek Tersono</option>
                            <option value="Polsek Limpung">9. Polsek Limpung</option>
                            <option value="Polsek Gringsing">10. Polsek Gringsing</option>
                            <option value="Polsek Subah">11. Polsek Subah</option>
                            <option value="Polsek Tulis">12. Polsek Tulis</option>
                            <option value="SPKT Polresta Batang">13. SPKT Polresta Batang</option>
                        </select>
                    </div>
                </div>

                <!-- Footer Modal -->
                <div class="flex gap-2 p-4 sm:p-5 pt-3 border-t border-slate-200 bg-slate-50 flex-shrink-0">
                    <button type="button" onclick="closeEditModal()" class="flex-1 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold py-2.5 rounded-xl text-xs transition">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-1 shadow">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL 3: FORM DRAFT & CETAK SURAT KEHILANGAN RESMI (SKTLK) -->
    <!-- ======================================================== -->
    <div id="suratModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden overflow-y-auto p-3 sm:p-6 flex items-center justify-center">
        <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[94vh] flex flex-col shadow-2xl border border-slate-200 my-auto overflow-hidden">
            <!-- Header Modal -->
            <div class="flex items-center justify-between p-5 pb-3 border-b border-slate-200 bg-white flex-shrink-0">
                <div class="flex items-center gap-2">
                    <div class="bg-indigo-600 text-white p-2 rounded-lg text-sm shadow">
                        <i class="fa-solid fa-file-invoice"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-polriBlue">Draft Surat Keterangan Tanda Lapor Kehilangan (SKTLK)</h3>
                        <p class="text-[11px] text-slate-500">Edit rincian berkas sebelum dicetak resmi saat masyarakat datang</p>
                    </div>
                </div>
                <button type="button" onclick="closeSuratModal()" class="text-slate-400 hover:text-slate-600 text-lg p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Body Modal (Scrollable) -->
            <form id="suratForm" onsubmit="handleSuratSubmit(event)" class="flex flex-col flex-grow overflow-hidden">
                <div class="p-5 overflow-y-auto space-y-4 flex-grow text-xs">
                    <input type="hidden" id="surat_id">

                    <!-- Nomor Surat & Info Header -->
                    <div class="bg-indigo-50 border border-indigo-200 p-3 rounded-xl space-y-2">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                            <span class="font-bold text-indigo-900 uppercase flex items-center gap-1.5">
                                <i class="fa-solid fa-stamp text-indigo-700"></i> Nomor Surat Resmi Kepolisian:
                            </span>
                            <span id="surat_verif_badge" class="font-mono bg-white px-2.5 py-0.5 rounded border border-indigo-200 text-polriBlue font-extrabold text-[11px]">-</span>
                        </div>
                        <input type="text" id="surat_nomor" required placeholder="Contoh: SKTLK / 012 / XI / 2026 / Reskrim" class="w-full bg-white border border-indigo-300 rounded-lg px-3 py-2 text-xs font-mono font-bold text-slate-800 focus:outline-none focus:border-indigo-600">
                    </div>

                    <!-- 1. IDENTITAS PELAPOR -->
                    <div class="space-y-3">
                        <h4 class="font-bold text-slate-700 uppercase border-b pb-1 text-[11px] flex items-center gap-1.5">
                            <i class="fa-solid fa-user-tag text-polriBlue"></i> 1. Identitas Pelapor (Masyarakat)
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Nama Lengkap Sesuai KTP</label>
                                <input type="text" id="surat_nama" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue font-semibold">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">NIK (KTP)</label>
                                <input type="text" id="surat_nik" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue font-mono">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Tempat Lahir</label>
                                <input type="text" id="surat_tmp_lahir" placeholder="Contoh: Batang" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Tanggal Lahir</label>
                                <input type="date" id="surat_tgl_lahir" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pekerjaan</label>
                                <input type="text" id="surat_pekerjaan" placeholder="Contoh: Karyawan Swasta / Wiraswasta" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">No. WhatsApp / HP</label>
                                <input type="text" id="surat_no_hp" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue font-mono">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-slate-600 mb-1">Alamat Lengkap Sesuai KTP</label>
                                <textarea id="surat_alamat" rows="2" placeholder="Contoh: RT 02 RW 04 Ds. Proyonanggan, Kec. Batang, Kab. Batang" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- 2. IDENTITAS KENDARAAN (STNK HILANG) -->
                    <div class="space-y-3 pt-2">
                        <h4 class="font-bold text-slate-700 uppercase border-b pb-1 text-[11px] flex items-center gap-1.5">
                            <i class="fa-solid fa-motorcycle text-polriBlue"></i> 2. Identitas Kendaraan Bermotor (STNK Hilang)
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Nomor Polisi (Nopol)</label>
                                <input type="text" id="surat_nopol" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs font-mono font-bold uppercase focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Atas Nama Pemilik di STNK</label>
                                <input type="text" id="surat_atas_nama" placeholder="Nama pemilik di STNK" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs font-semibold focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Merek & Tipe Kendaraan</label>
                                <input type="text" id="surat_merek" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Tahun Pembuatan</label>
                                <input type="text" id="surat_tahun" placeholder="Contoh: 2021" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Warna Kendaraan</label>
                                <input type="text" id="surat_warna" placeholder="Contoh: Hitam / Merah" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue uppercase">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Nomor Rangka</label>
                                <input type="text" id="surat_no_rangka" placeholder="Sesuai BPKB" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs font-mono uppercase focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Nomor Mesin</label>
                                <input type="text" id="surat_no_mesin" placeholder="Sesuai BPKB" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs font-mono uppercase focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Polsek Laporan Awal</label>
                                <select id="surat_polsek" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                                    <option value="Polsek Batang Kota">1. Polsek Batang Kota</option>
                                    <option value="Polsek Warungasem">2. Polsek Warungasem</option>
                                    <option value="Polsek Wonotunggal">3. Polsek Wonotunggal</option>
                                    <option value="Polsek Bandar">4. Polsek Bandar</option>
                                    <option value="Polsek Blado">5. Polsek Blado</option>
                                    <option value="Polsek Reban">6. Polsek Reban</option>
                                    <option value="Polsek Bawang">7. Polsek Bawang</option>
                                    <option value="Polsek Tersono">8. Polsek Tersono</option>
                                    <option value="Polsek Limpung">9. Polsek Limpung</option>
                                    <option value="Polsek Gringsing">10. Polsek Gringsing</option>
                                    <option value="Polsek Subah">11. Polsek Subah</option>
                                    <option value="Polsek Tulis">12. Polsek Tulis</option>
                                    <option value="SPKT Polresta Batang">13. SPKT Polresta Batang</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-slate-600 mb-1">TKP / Tempat Perkiraan Kehilangan</label>
                                <input type="text" id="surat_tkp" placeholder="Contoh: Jl. Jenderal Sudirman Batang atau wilayah Polsek terkait" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                        </div>
                    </div>

                    <!-- 3. PEJABAT PENANDATANGAN RESKRIM -->
                    <div class="space-y-3 pt-2">
                        <h4 class="font-bold text-slate-700 uppercase border-b pb-1 text-[11px] flex items-center gap-1.5">
                            <i class="fa-solid fa-signature text-polriBlue"></i> 3. Pejabat / Penyidik Penandatangan
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Nama Penyidik</label>
                                <input type="text" id="surat_penyidik" value="SUPRIYANTO, S.H." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs font-semibold focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pangkat</label>
                                <input type="text" id="surat_pangkat" value="AIPTU" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">NRP</label>
                                <input type="text" id="surat_nrp" value="NRP 78100523" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs font-mono focus:outline-none focus:border-polriBlue">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Modal -->
                <div class="flex flex-wrap gap-2 p-4 sm:p-5 pt-3 border-t border-slate-200 bg-slate-50 flex-shrink-0">
                    <button type="button" onclick="closeSuratModal()" class="flex-1 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold py-2.5 rounded-xl text-xs transition">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 bg-polriBlue hover:bg-polriBlue-dark text-white font-bold py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-1.5 shadow">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Data Surat
                    </button>
                    <button type="button" onclick="printSuratNow()" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-1.5 shadow">
                        <i class="fa-solid fa-print"></i> Cetak Surat (Print A4)
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL 4: FORM BAP PENYIDIK & CETAK BAP (BPKB / TANAH)   -->
    <!-- ======================================================== -->
    <div id="bapModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden overflow-y-auto p-3 sm:p-6 flex items-center justify-center">
        <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[92vh] flex flex-col shadow-2xl border border-slate-200 my-auto overflow-hidden">
            <!-- Header Modal -->
            <div class="flex items-center justify-between p-5 pb-3 border-b border-slate-200 bg-white flex-shrink-0">
                <div class="flex items-center gap-2">
                    <div class="bg-amber-600 text-white p-2 rounded-lg text-sm">
                        <i class="fa-solid fa-file-signature"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-polriBlue">Berita Acara Pemeriksaan (BAP) Klarifikasi &amp; Surat Pernyataan</h3>
                        <p class="text-xs text-slate-500">Satuan Reserse Kriminal Resor Kota Batang (Format Resmi 13 Pertanyaan Klarifikasi + Lampiran Surat Pernyataan)</p>
                    </div>
                </div>
                <button type="button" onclick="closeBapModal()" class="text-slate-400 hover:text-slate-600 text-lg p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Body Modal (Scrollable) -->
            <form id="bapForm" onsubmit="handleBapSubmit(event)" class="flex flex-col flex-grow overflow-hidden">
                <div class="p-5 overflow-y-auto space-y-4 flex-grow text-xs">
                    <input type="hidden" id="bap_id">

                    <!-- Info Dokumen & Nomor BAP -->
                    <div class="bg-amber-50 border border-amber-300 p-3.5 rounded-xl space-y-2">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                            <span class="font-bold text-amber-900 uppercase flex items-center gap-1.5">
                                <i class="fa-solid fa-stamp text-amber-700"></i> Nomor Registrasi BAP Satreskrim:
                            </span>
                            <span id="bap_verif_badge" class="font-mono bg-white px-2.5 py-0.5 rounded border border-amber-300 text-amber-900 font-extrabold text-[11px]">-</span>
                        </div>
                        <input type="text" id="bap_nomor" required placeholder="Contoh: BA / 015 / XI / 2026 / Reskrim" class="w-full bg-white border border-amber-300 rounded-lg px-3 py-2 text-xs font-mono font-bold text-slate-800 focus:outline-none focus:border-amber-600">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1">
                            <div>
                                <label class="block font-semibold text-amber-900 mb-0.5 text-[11px]">Tanggal Pemeriksaan BAP</label>
                                <input type="date" id="bap_tanggal" class="w-full bg-white border border-amber-300 rounded-lg px-2.5 py-1.5 text-xs focus:outline-none focus:border-amber-600">
                            </div>
                            <div>
                                <label class="block font-semibold text-amber-900 mb-0.5 text-[11px]">Pukul Pemeriksaan (WIB)</label>
                                <input type="text" id="bap_jam" placeholder="Contoh: 10.00" class="w-full bg-white border border-amber-300 rounded-lg px-2.5 py-1.5 text-xs focus:outline-none focus:border-amber-600">
                            </div>
                            <div>
                                <label class="block font-semibold text-amber-900 mb-0.5 text-[11px]">Tgl Laporan Polsek (Pernyataan)</label>
                                <input type="date" id="bap_tanggal_lapor_polsek" class="w-full bg-white border border-amber-300 rounded-lg px-2.5 py-1.5 text-xs focus:outline-none focus:border-amber-600">
                            </div>
                        </div>
                    </div>

                    <!-- Fokus Pemeriksaan Khusus BPKB (Bebas Jaminan Bank / Leasing) -->
                    <div id="bap_bpkb_focus_note" class="hidden bg-blue-50 border-l-4 border-polriBlue p-3 rounded-r-xl text-[11px] text-slate-700 leading-relaxed">
                        <strong class="text-polriBlue block mb-0.5"><i class="fa-solid fa-building-columns mr-1"></i> Fokus Pemeriksaan Satreskrim (Kehilangan BPKB):</strong>
                        Pastikan pada <strong>Pertanyaan 8 (Agunan Bank/Leasing/Koperasi)</strong> dan <strong>Pertanyaan 9 (Jaminan Hutang/Gadai)</strong> tercatat tegas bahwa BPKB yang dilaporkan hilang <strong>tidak sedang diagunkan atau digadaikan</strong> (didukung surat keterangan bebas agunan dari minimal 3 Bank &amp; 3 Leasing).
                    </div>

                    <!-- 1. DATA PEMERIKSAAN & SAKSI -->
                    <div class="space-y-3">
                        <h4 class="font-bold text-slate-700 uppercase border-b pb-1 text-[11px] flex items-center gap-1.5">
                            <i class="fa-solid fa-user-check text-polriBlue"></i> 1. Identitas Saksi / Pelapor (Sesuai Keterangan Langsung)
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-slate-600 mb-1">Nama Saksi / Pelapor <span class="text-red-500">*</span></label>
                                <input type="text" id="bap_nama" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs font-bold text-slate-800 focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">NIK <span class="text-red-500">*</span></label>
                                <input type="text" id="bap_nik" required class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs font-mono focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Tempat Lahir</label>
                                <input type="text" id="bap_tempat_lahir" placeholder="Sesuai KTP saksi" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Tanggal Lahir</label>
                                <input type="date" id="bap_tanggal_lahir" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Jenis Kelamin</label>
                                <select id="bap_jenis_kelamin" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                                    <option value="">-- Pilih --</option>
                                    <option value="Laki-laki">Laki-laki</option>
                                    <option value="Perempuan">Perempuan</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Agama</label>
                                <input type="text" id="bap_agama" placeholder="Contoh: Islam / Kristen / dll." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Kewarganegaraan</label>
                                <input type="text" id="bap_kewarganegaraan" placeholder="Contoh: Indonesia" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pendidikan Terakhir</label>
                                <input type="text" id="bap_pendidikan" placeholder="Contoh: SMA / S1" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pekerjaan</label>
                                <input type="text" id="bap_pekerjaan" placeholder="Sesuai keterangan saksi" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-slate-600 mb-1">Alamat Lengkap</label>
                                <input type="text" id="bap_alamat" placeholder="Alamat domisili sesuai KTP" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                        </div>
                    </div>

                    <!-- 2. KRONOLOGIS & PERTANYAAN KLARIFIKASI (NO. 4, 6, 7) -->
                    <div class="space-y-2.5 pt-2">
                        <h4 class="font-bold text-slate-700 uppercase border-b pb-1 text-[11px] flex items-center gap-1.5">
                            <i class="fa-solid fa-timeline text-polriBlue"></i> 2. Kronologis &amp; Keterangan Kehilangan (Pertanyaan 4, 6, 7)
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Perkiraan Waktu Kehilangan</label>
                                <input type="text" id="bap_waktu_kehilangan" placeholder="Contoh: 15 Oktober 2026" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Perkiraan Lokasi / TKP Kehilangan</label>
                                <input type="text" id="bap_tempat_kehilangan" placeholder="Lokasi perkiraan dokumen hilang/tercecer" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Pertanyaan 4 — Kronologi Kapan &amp; Dimana Kehilangan <span class="text-red-500">*</span></label>
                            <textarea id="bap_kronologi" rows="3" required placeholder="Catat keterangan asli kronologi hilang yang disampaikan pelapor saat pemeriksaan..." class="w-full bg-slate-50 border border-slate-300 rounded-lg p-2.5 text-xs focus:outline-none focus:border-polriBlue"></textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pertanyaan 6 — Kapan &amp; Dimana Terakhir Melihat</label>
                                <input type="text" id="bap_q6" placeholder="Catat keterangan kapan & dimana terakhir melihat..." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pertanyaan 7 — Penyebab Hilangnya Dokumen</label>
                                <input type="text" id="bap_q7" placeholder="Catat penjelasan penyebab hilang dari pelapor..." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                        </div>
                    </div>

                    <!-- 3. KLARIFIKASI AGUNAN, GADAI, PINJAM/JUAL & PENUTUP (NO. 8 - 13) -->
                    <div class="space-y-3 pt-2">
                        <h4 class="font-bold text-slate-700 uppercase border-b pb-1 text-[11px] flex items-center gap-1.5">
                            <i class="fa-solid fa-scale-balanced text-polriBlue"></i> 3. Klarifikasi Agunan, Gadai, Kepemilikan &amp; Penutup (Pertanyaan 8 s/d 13)
                        </h4>
                        <div class="space-y-2.5">
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pertanyaan 8 — Status Agunan / Jaminan Hutang (Bank / Leasing / Koperasi) <span class="text-red-500">*</span></label>
                                <input type="text" id="bap_status_jaminan" required placeholder="Contoh: Tidak sedang digunakan sebagai agunan/jaminan hutang di Bank, Leasing, maupun Koperasi." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue font-semibold">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pertanyaan 9 — Status Jaminan Hutang / Digadaikan ke Orang Lain / Sengketa <span class="text-red-500">*</span></label>
                                <input type="text" id="bap_status_sengketa" required placeholder="Contoh: Tidak digunakan sebagai jaminan hutang / digadaikan kepada orang lain." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue font-semibold">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-600 mb-1">Pertanyaan 10 — Pernah Menjual / Meminjamkan?</label>
                                    <input type="text" id="bap_q10" placeholder="Contoh: Tidak pernah menjual ataupun meminjamkan kepada orang lain." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-600 mb-1">Pertanyaan 11 — Sejak Kapan Memiliki?</label>
                                    <input type="text" id="bap_q11" placeholder="Contoh: Sejak tahun 2021 membeli secara lunas." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pertanyaan 12 — Apakah Merasa Dipaksa / Dipengaruhi? (Kosongkan = jawaban baku bebas paksaan)</label>
                                <input type="text" id="bap_q12" placeholder="Alternatif: Dalam memberikan keterangan sekarang ini saya tidak merasa dipaksa ataupun dipengaruhi oleh siapapun, termasuk oleh pemeriksa." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pertanyaan 13 — Keterangan Tambahan (Kosongkan = jawaban baku sudah benar semua)</label>
                                <input type="text" id="bap_keterangan_tambahan" placeholder="Alternatif: Ya, keterangan yang saya berikan sudah benar semua dan tidak ada keterangan lain yang akan saya tambahkan." class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                        </div>
                    </div>

                    <!-- 4. PENYIDIK PEMERIKSA & KASAT RESKRIM -->
                    <div class="space-y-3 pt-2">
                        <h4 class="font-bold text-slate-700 uppercase border-b pb-1 text-[11px] flex items-center gap-1.5">
                            <i class="fa-solid fa-user-shield text-polriBlue"></i> 4. Penyidik Pemeriksa & Kasat Reskrim Polresta Batang
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Penyidik Pemeriksa (Nama & Gelar) <span class="text-red-500">*</span></label>
                                <input type="text" id="bap_penyidik" required placeholder="Nama lengkap penyidik pemeriksa" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-xs font-semibold focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Pangkat & NRP Penyidik</label>
                                <input type="text" id="bap_pangkat_nrp" placeholder="Contoh: AIPTU NRP 78100523" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Jabatan Penyidik</label>
                                <input type="text" id="bap_penyidik_jabatan" placeholder="Contoh: Penyidik Pembantu Satreskrim Polresta Batang" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-600 mb-1">Nama Kasat Reskrim Mengetahui</label>
                                <input type="text" id="bap_kasat_nama" placeholder="Nama lengkap Kasat Reskrim" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-xs font-semibold focus:outline-none focus:border-polriBlue">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block font-semibold text-slate-600 mb-1">Pangkat & NRP Kasat Reskrim</label>
                                <input type="text" id="bap_kasat_pangkat_nrp" placeholder="Contoh: AKP / KOMPOL NRP xxxxxxxx" class="w-full bg-slate-50 border border-slate-300 rounded-lg px-3 py-1.5 text-xs focus:outline-none focus:border-polriBlue">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Modal -->
                <div class="flex flex-wrap gap-2 p-4 sm:p-5 pt-3 border-t border-slate-200 bg-slate-50 flex-shrink-0">
                    <button type="button" onclick="closeBapModal()" class="flex-1 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold py-2.5 rounded-xl text-xs transition">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white font-bold py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-1.5 shadow">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Data BAP
                    </button>
                    <button type="button" onclick="printBapNow()" class="flex-1 bg-polriBlue hover:bg-polriBlue-dark text-white font-bold py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-1.5 shadow">
                        <i class="fa-solid fa-print"></i> Cetak Dokumen BAP (A4)
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Alert Notifikasi Toast / Modal Simple -->
    <div id="adminToast" class="fixed bottom-5 right-5 z-50 hidden bg-slate-900 text-white px-5 py-3 rounded-xl shadow-2xl border border-slate-700 text-xs flex items-center gap-3">
        <i id="toastIcon" class="fa-solid fa-circle-check text-emerald-400 text-base"></i>
        <span id="toastMsg">Pesan</span>
    </div>

    <script>
        // Data index seluruh permohonan untuk aksi modal yang cepat & bebas escape issue
        const allPengajuanData = <?= json_encode(array_column($daftarPengajuan, null, 'id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

        function getRowData(idOrRow) {
            if (typeof idOrRow === 'object' && idOrRow !== null) return idOrRow;
            return allPengajuanData[idOrRow] || null;
        }

        // Buka Modal Status & Jadwal (Single Source of Truth dari PHP)
        function openStatusModal(idOrRow) {
            const row = getRowData(idOrRow);
            if (!row) return;
            window.currentStatusRow = row;
            const jenis = row.jenis_layanan || 'STNK';
            const isTanah = (jenis === 'SERTIFIKAT_TANAH');
            const isBap = (jenis === 'BPKB' || jenis === 'SERTIFIKAT_TANAH');

            document.getElementById('modal_status_id').value = row.id;

            // Tampilkan badge kondisi pemohon (Badan Usaha, Kuasa, Ahli Waris)
            const condTags = [];
            if (row.tipe_pemohon && row.tipe_pemohon !== 'PERORANGAN') condTags.push(row.tipe_pemohon.replace('_', ' '));
            if (parseInt(row.is_diwakilkan) === 1) condTags.push('Diwakilkan Kuasa');
            if (parseInt(row.is_ahli_waris) === 1) condTags.push('Ahli Waris');
            const condStr = condTags.length ? ` [${condTags.join(' • ')}]` : '';

            document.getElementById('modal_status_code').innerText = `${row.nomor_verifikasi} - ${row.nama} (${jenis})${condStr}`;
            document.getElementById('modal_status_info').innerText = isTanah
                ? `SHM: ${row.nomor_sertifikat || '-'} | A.N: ${row.atas_nama_hak || row.nama} (${row.lokasi_tanah || '-'})`
                : `${row.nopol || '-'} | ${row.merek || '-'} (${row.polsek_pengantar || '-'})`;

            // Sesuaikan pilihan status berdasarkan jenis layanan (ketiga layanan mendukung Jadwal BAP)
            const statusSelect = document.getElementById('modal_status_val');
            const isBapOnly = (jenis === 'BPKB' || jenis === 'SERTIFIKAT_TANAH');
            Array.from(statusSelect.options).forEach(opt => {
                if (isBapOnly) {
                    opt.hidden = (opt.value === 'Diverifikasi/Selesai');
                    opt.disabled = (opt.value === 'Diverifikasi/Selesai');
                } else {
                    opt.hidden = false;
                    opt.disabled = false;
                }
            });
            statusSelect.value = row.status_verifikasi;
            document.getElementById('modal_layanan_badge_text').innerText = jenis;

            // Jadwal values
            document.getElementById('modal_jadwal_val').value = row.jadwal_pengambilan || '';
            if (row.jadwal_bap) {
                const t = String(row.jadwal_bap).replace(' ', 'T').substring(0, 16);
                document.getElementById('modal_jadwal_bap_val').value = t;
            } else {
                document.getElementById('modal_jadwal_bap_val').value = '';
            }
            document.getElementById('modal_ruang_bap_val').value = row.ruang_bap || 'Ruang Pemeriksaan Satreskrim Polresta Batang';
            document.getElementById('modal_catatan_val').value = row.catatan_perbaikan || '';

            const savedChecks = row.checklist_decoded || {};
            const docsList = row.persyaratan_list || [];

            const container = document.getElementById('dynamic_checklist_container');
            container.innerHTML = '';

            docsList.forEach((item, idx) => {
                const isChecked = Boolean(savedChecks[item.key]);
                const filename = row[item.id];
                const isWajib = Boolean(item.wajib);
                const badgeWajib = isWajib
                    ? `<span class="ml-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-bold uppercase">Wajib</span>`
                    : `<span class="ml-1 px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 text-[9px] font-semibold uppercase">Opsional</span>`;

                const fileLinkHtml = filename
                    ? `<a href="uploads/berkas/${encodeURIComponent(filename)}" target="_blank" class="text-blue-600 hover:text-blue-800 font-semibold inline-flex items-center gap-1 mt-0.5"><i class="fa-solid fa-file-arrow-down"></i> Buka Berkas (${filename})</a>`
                    : `<span class="${isWajib && isBap ? 'text-rose-600 font-semibold' : 'text-slate-400 italic'}">Belum diunggah</span>`;

                container.insertAdjacentHTML('beforeend', `
                    <div class="flex items-center justify-between bg-white p-2.5 rounded-lg border ${isWajib && !filename && isBap ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200'}">
                        <div class="flex items-start gap-2.5">
                            <input type="checkbox" id="chk_dyn_${item.key}" data-key="${item.key}" data-wajib="${isWajib ? '1' : '0'}" data-hasfile="${filename ? '1' : '0'}" class="mt-0.5 w-4 h-4 rounded text-polriBlue focus:ring-polriBlue cursor-pointer req-dyn-check" ${isChecked ? 'checked' : ''}>
                            <div>
                                <label for="chk_dyn_${item.key}" class="font-bold text-slate-800 cursor-pointer block">${idx + 1}. ${item.label} ${badgeWajib}</label>
                                <span class="text-[11px] text-slate-500 block">${fileLinkHtml}</span>
                            </div>
                        </div>
                    </div>
                `);
            });

            toggleStatusInputs();
            document.getElementById('statusModal').classList.remove('hidden');
        }

        function checkAllDynamicDocs(status) {
            const row = window.currentStatusRow;
            const isBap = row && (row.jenis_layanan === 'BPKB' || row.jenis_layanan === 'SERTIFIKAT_TANAH');
            let skipped = 0;
            document.querySelectorAll('.req-dyn-check').forEach(chk => {
                if (status && isBap && chk.getAttribute('data-hasfile') !== '1') {
                    skipped++;
                    return;
                }
                chk.checked = status;
            });
            if (skipped > 0) {
                showToast(`${skipped} dokumen belum diunggah tidak dicentang otomatis.`, 'error');
            }
        }

        function closeStatusModal() {
            document.getElementById('statusModal').classList.add('hidden');
        }

        // Kirim Notifikasi WhatsApp Langsung ke Pemohon
        function sendWaNotification() {
            if (!window.currentStatusRow) return;
            const row = window.currentStatusRow;
            const jenis = row.jenis_layanan || 'STNK';
            const status = document.getElementById('modal_status_val').value;
            const catatan = document.getElementById('modal_catatan_val').value.trim();
            const jadwal = document.getElementById('modal_jadwal_val').value.trim();
            const jadwalBap = document.getElementById('modal_jadwal_bap_val').value;
            const ruangBap = document.getElementById('modal_ruang_bap_val').value.trim();
            const waNumber = String(row.no_hp).replace(/^0/, '62').replace(/[^0-9]/g, '');

            let text = `Halo ${row.nama}, kami dari Satreskrim Polresta Batang menginformasikan berkas permohonan surat kehilangan ${jenis} Anda (No. Verifikasi: ${row.nomor_verifikasi}). Status terkini: ${status}.`;
            if (status === 'Perlu Perbaikan') {
                text += `\n\nCatatan Perbaikan Dokumen:\n"${catatan || 'Ada dokumen yang keliru atau kurang lengkap.'}"\n\nSilakan buka portal pelayanan kami di https://sipelitareksrimpolestabatang.com untuk login dan mengunggah ulang dokumen yang diminta. Terima kasih.`;
            } else if (status === 'Terverifikasi / Siap BAP') {
                text += `\n\nJadwal BAP di Satreskrim Polresta Batang:\nWaktu: ${jadwalBap || 'Sesuai jadwal kantor'}\nTempat: ${ruangBap || 'Ruang Satreskrim'}\n\nSilakan hadir tepat waktu dengan membawa seluruh berkas fisik asli untuk keperluan Berita Acara Pemeriksaan (BAP).`;
            } else if (status === 'Diverifikasi/Selesai' || status === 'Selesai') {
                text += `\n\nJadwal Pengambilan Dokumen:\n${jadwal}\nNomor Tiket: ${row.nomor_tiket || 'TKT-BATANG-' + row.id}\n\nSilakan datang ke Satreskrim Polresta Batang dengan membawa tanda pengenal sah.`;
            }

            window.open(`https://wa.me/${waNumber}?text=${encodeURIComponent(text)}`, '_blank');
        }

        // Tampilkan input spesifik sesuai status
        function toggleStatusInputs() {
            const val = document.getElementById('modal_status_val').value;
            const fieldJadwal = document.getElementById('field_jadwal');
            const fieldJadwalBap = document.getElementById('field_jadwal_bap');
            const fieldCatatan = document.getElementById('field_catatan');

            if (val === 'Terverifikasi / Siap BAP') {
                if (fieldJadwalBap) fieldJadwalBap.classList.remove('hidden');
                if (fieldJadwal) fieldJadwal.classList.add('hidden');
                if (fieldCatatan) fieldCatatan.classList.add('hidden');
            } else if (val === 'Diverifikasi/Selesai' || val === 'Selesai') {
                if (fieldJadwalBap) fieldJadwalBap.classList.add('hidden');
                if (fieldJadwal) fieldJadwal.classList.remove('hidden');
                if (fieldCatatan) fieldCatatan.classList.add('hidden');
            } else if (val === 'Perlu Perbaikan') {
                if (fieldJadwalBap) fieldJadwalBap.classList.add('hidden');
                if (fieldJadwal) fieldJadwal.classList.add('hidden');
                if (fieldCatatan) fieldCatatan.classList.remove('hidden');
            } else {
                if (fieldJadwalBap) fieldJadwalBap.classList.add('hidden');
                if (fieldJadwal) fieldJadwal.classList.add('hidden');
                if (fieldCatatan) fieldCatatan.classList.add('hidden');
            }
        }

        // Submit Status
        function handleStatusSubmit(e) {
            e.preventDefault();
            const id = document.getElementById('modal_status_id').value;
            const status = document.getElementById('modal_status_val').value;
            const jadwal = document.getElementById('modal_jadwal_val').value;
            const jadwalBap = document.getElementById('modal_jadwal_bap_val').value;
            const ruangBap = document.getElementById('modal_ruang_bap_val').value;
            const catatan = document.getElementById('modal_catatan_val').value;

            const formData = new FormData();
            formData.append('action', 'admin_update_status');
            formData.append('id', id);
            formData.append('status', status);
            formData.append('jadwal_pengambilan', jadwal);
            formData.append('jadwal_bap', jadwalBap);
            formData.append('ruang_bap', ruangBap);
            formData.append('catatan_perbaikan', catatan);

            // Collect Dynamic Checklist
            const checkObj = {};
            document.querySelectorAll('.req-dyn-check').forEach(chk => {
                const key = chk.getAttribute('data-key');
                checkObj[key] = chk.checked ? 1 : 0;
                // Also pass check_* for backward compatibility
                formData.append('check_' + key, chk.checked ? 1 : 0);
            });
            formData.append('checklist_dokumen', JSON.stringify(checkObj));

            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    closeStatusModal();
                    setTimeout(() => location.reload(), 800);
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(err => {
                showToast('Gagal menghubungi server.', 'error');
            });
        }

        // Buka Modal Edit Pengajuan
        function openEditModal(idOrRow) {
            const row = getRowData(idOrRow);
            if (!row) return;
            document.getElementById('edit_id').value = row.id;
            document.getElementById('edit_nama').value = row.nama || '';
            document.getElementById('edit_nik').value = row.nik || '';
            document.getElementById('edit_no_hp').value = row.no_hp || '';
            document.getElementById('edit_nopol').value = row.nopol || '';
            document.getElementById('edit_merek').value = row.merek || '';
            document.getElementById('edit_polsek').value = row.polsek_pengantar || 'Polsek Batang Kota';

            document.getElementById('editModal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }

        // Submit Edit Pengajuan
        function handleEditSubmit(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('action', 'admin_edit_pengajuan');
            formData.append('id', document.getElementById('edit_id').value);
            formData.append('nama', document.getElementById('edit_nama').value);
            formData.append('nik', document.getElementById('edit_nik').value);
            formData.append('no_hp', document.getElementById('edit_no_hp').value);
            formData.append('nopol', document.getElementById('edit_nopol').value);
            formData.append('merek', document.getElementById('edit_merek').value);
            formData.append('polsek_pengantar', document.getElementById('edit_polsek').value);

            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    closeEditModal();
                    setTimeout(() => location.reload(), 800);
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(err => {
                showToast('Gagal mengupdate data.', 'error');
            });
        }

        // Hapus Pengajuan
        function deletePengajuan(id, code) {
            if (!confirm(`Apakah Anda yakin ingin menghapus data pengajuan ${code}? Tindakan ini tidak dapat dibatalkan.`)) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'admin_delete_pengajuan');
            formData.append('id', id);

            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    const rowEl = document.getElementById('row-' + id);
                    if (rowEl) rowEl.remove();
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(() => showToast('Gagal menghapus data.', 'error'));
        }

        // Buka Modal Form & Editor Surat Kehilangan Resmi Satreskrim
        function openSuratModal(idOrRow) {
            const row = getRowData(idOrRow);
            if (!row || !row.id) {
                showToast('Data permohonan tidak ditemukan.', 'error');
                return;
            }
            window.currentSuratRow = row;

            const setField = (id1, id2, val) => {
                const el = document.getElementById(id1) || (id2 ? document.getElementById(id2) : null);
                if (el) el.value = (val !== null && val !== undefined) ? val : '';
            };

            setField('surat_id', null, row.id);
            if (document.getElementById('surat_verif_badge')) {
                document.getElementById('surat_verif_badge').innerText = row.nomor_verifikasi || '-';
            }

            const dateObj = new Date();
            const romawi = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
            const blnRomawi = romawi[dateObj.getMonth()];
            const tahunNow = dateObj.getFullYear();
            const defaultNomor = `SKTLK / ${String(row.id).padStart(3, '0')} / ${blnRomawi} / ${tahunNow} / Reskrim`;

            setField('surat_nomor', 'surat_nomor_resmi', row.nomor_surat_resmi || defaultNomor);
            setField('surat_nama', 'surat_nama_pelapor', row.nama);
            setField('surat_nik', null, row.nik);
            setField('surat_tmp_lahir', 'surat_tempat_lahir', row.tempat_lahir || 'Batang');
            setField('surat_tgl_lahir', 'surat_tanggal_lahir', row.tanggal_lahir);
            setField('surat_pekerjaan', null, row.pekerjaan || 'Wiraswasta / Karyawan');
            setField('surat_no_hp', null, row.no_hp);
            setField('surat_alamat', 'surat_alamat_pemohon', row.alamat_pemohon || 'Kabupaten Batang, Jawa Tengah');

            setField('surat_atas_nama', 'surat_atas_nama_stnk', row.atas_nama_stnk || row.nama);
            setField('surat_nopol', null, row.nopol);
            setField('surat_merek', null, row.merek);
            setField('surat_warna', null, row.warna || 'Hitam');
            setField('surat_tahun', 'surat_tahun_kendaraan', row.tahun_kendaraan || '2021');
            setField('surat_no_rangka', null, row.no_rangka);
            setField('surat_no_mesin', null, row.no_mesin);
            setField('surat_polsek', 'surat_polsek_pengantar', row.polsek_pengantar || 'Polsek Batang Kota');
            setField('surat_tkp', 'surat_tkp_kehilangan', row.tkp_kehilangan || `Wilayah Hukum ${row.polsek_pengantar || 'Polresta Batang'}`);

            setField('surat_penyidik', 'surat_nama_penyidik', row.nama_penyidik || 'SUPRIYANTO, S.H.');
            setField('surat_pangkat', 'surat_pangkat_penyidik', row.pangkat_penyidik || 'AIPTU');
            setField('surat_nrp', 'surat_nrp_penyidik', row.nrp_penyidik || 'NRP 78100523');

            const modal = document.getElementById('suratModal');
            if (modal) modal.classList.remove('hidden');
        }

        function closeSuratModal() {
            const modal = document.getElementById('suratModal');
            if (modal) modal.classList.add('hidden');
        }

        function handleSuratSubmit(e) {
            e.preventDefault();
            const id = document.getElementById('surat_id') ? document.getElementById('surat_id').value : '';
            if (!id) {
                showToast('ID permohonan tidak ditemukan.', 'error');
                return;
            }

            const getField = (id1, id2) => {
                const el = document.getElementById(id1) || (id2 ? document.getElementById(id2) : null);
                return el ? el.value : '';
            };

            const formData = new FormData();
            formData.append('action', 'admin_save_surat');
            formData.append('id', id);
            formData.append('nomor_surat_resmi', getField('surat_nomor', 'surat_nomor_resmi'));
            formData.append('nama', getField('surat_nama', 'surat_nama_pelapor'));
            formData.append('nik', getField('surat_nik'));
            formData.append('pekerjaan', getField('surat_pekerjaan'));
            formData.append('tempat_lahir', getField('surat_tmp_lahir', 'surat_tempat_lahir'));
            formData.append('tanggal_lahir', getField('surat_tgl_lahir', 'surat_tanggal_lahir'));
            formData.append('no_hp', getField('surat_no_hp'));
            formData.append('alamat_pemohon', getField('surat_alamat'));
            formData.append('atas_nama_stnk', getField('surat_atas_nama'));
            formData.append('nopol', getField('surat_nopol'));
            formData.append('merek', getField('surat_merek'));
            formData.append('warna', getField('surat_warna'));
            formData.append('tahun_kendaraan', getField('surat_tahun'));
            formData.append('no_rangka', getField('surat_no_rangka'));
            formData.append('no_mesin', getField('surat_no_mesin'));
            formData.append('polsek_pengantar', getField('surat_polsek'));
            formData.append('tkp_kehilangan', getField('surat_tkp'));
            formData.append('nama_penyidik', getField('surat_penyidik'));
            formData.append('pangkat_penyidik', getField('surat_pangkat'));
            formData.append('nrp_penyidik', getField('surat_nrp'));

            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    if (window.currentSuratRow) {
                        window.currentSuratRow.nomor_surat_resmi = getField('surat_nomor', 'surat_nomor_resmi');
                    }
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(() => showToast('Gagal menyimpan data surat ke server.', 'error'));
        }

        function printSuratNow() {
            const idEl = document.getElementById('surat_id');
            const id = idEl ? idEl.value : (window.currentSuratRow ? window.currentSuratRow.id : 0);
            if (!id) {
                showToast('Pilih pengajuan terlebih dahulu.', 'error');
                return;
            }
            window.open(`cetak_surat.php?id=${id}`, '_blank');
        }

        // Buka Modal Form & Editor BAP (STNK / BPKB / Sertifikat Tanah) — TANPA DATA CONTOH OTOMATIS
        function openBapModal(idOrRow) {
            const row = getRowData(idOrRow);
            if (!row || !row.id) {
                showToast('Data permohonan tidak ditemukan.', 'error');
                return;
            }
            const allowedBapStatuses = (row.jenis_layanan === 'STNK')
                ? ['Terverifikasi / Siap BAP', 'Diverifikasi/Selesai', 'Selesai']
                : ['Terverifikasi / Siap BAP', 'Selesai'];
            if (!allowedBapStatuses.includes(row.status_verifikasi)) {
                showToast('Berkas harus diverifikasi dan dijadwalkan BAP terlebih dahulu sebelum mengisi BAP!', 'error');
                return;
            }
            window.currentBapRow = row;

            const focusBox = document.getElementById('bap_bpkb_focus_note');
            if (focusBox) {
                if (row.jenis_layanan === 'BPKB') {
                    focusBox.classList.remove('hidden');
                } else {
                    focusBox.classList.add('hidden');
                }
            }

            document.getElementById('bap_id').value = row.id;
            document.getElementById('bap_verif_badge').innerText = `${row.nomor_verifikasi} (${row.jenis_layanan || 'BPKB'})`;

            const dateObj = new Date();
            const romawi = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
            const blnRomawi = romawi[dateObj.getMonth()];
            const tahunNow = dateObj.getFullYear();
            const suggestedNomorBap = `BA / ${String(row.id).padStart(3, '0')} / ${blnRomawi} / ${tahunNow} / Reskrim`;

            document.getElementById('bap_nomor').value = row.nomor_bap || suggestedNomorBap;
            document.getElementById('bap_tanggal').value = row.bap_tanggal || dateObj.toISOString().slice(0, 10);
            document.getElementById('bap_jam').value = row.bap_jam || '';
            document.getElementById('bap_tanggal_lapor_polsek').value = row.bap_tanggal_lapor_polsek || '';

            let jwbMap = {};
            try {
                if (row.bap_jawaban_json) jwbMap = JSON.parse(row.bap_jawaban_json) || {};
            } catch (e) { jwbMap = {}; }

            document.getElementById('bap_nama').value = row.bap_saksi_nama || row.nama || '';
            document.getElementById('bap_nik').value = row.bap_saksi_nik || row.nik || '';
            document.getElementById('bap_tempat_lahir').value = row.tempat_lahir || '';
            document.getElementById('bap_tanggal_lahir').value = row.tanggal_lahir || '';
            document.getElementById('bap_jenis_kelamin').value = row.bap_saksi_jenis_kelamin || '';
            document.getElementById('bap_agama').value = row.bap_saksi_agama || '';
            document.getElementById('bap_kewarganegaraan').value = row.bap_saksi_kewarganegaraan || '';
            document.getElementById('bap_pendidikan').value = row.bap_saksi_pendidikan || '';
            document.getElementById('bap_pekerjaan').value = row.bap_saksi_pekerjaan || row.pekerjaan || '';
            document.getElementById('bap_alamat').value = row.bap_saksi_alamat || row.alamat_pemohon || '';

            document.getElementById('bap_waktu_kehilangan').value = row.bap_waktu_kehilangan || '';
            document.getElementById('bap_tempat_kehilangan').value = row.bap_tempat_kehilangan || row.tkp_kehilangan || '';
            document.getElementById('bap_kronologi').value = row.bap_kronologi || '';
            document.getElementById('bap_q6').value = jwbMap.q6 || '';
            document.getElementById('bap_q7').value = jwbMap.q7 || '';
            document.getElementById('bap_status_jaminan').value = row.bap_status_jaminan || '';
            document.getElementById('bap_status_sengketa').value = row.bap_status_sengketa || '';
            document.getElementById('bap_q10').value = jwbMap.q10 || '';
            document.getElementById('bap_q11').value = jwbMap.q11 || '';
            document.getElementById('bap_q12').value = jwbMap.q12 || '';
            document.getElementById('bap_keterangan_tambahan').value = row.bap_keterangan_tambahan || '';

            document.getElementById('bap_penyidik').value = row.nama_penyidik || '';
            const pangkatNrpSaved = [row.pangkat_penyidik || '', row.nrp_penyidik || ''].filter(Boolean).join(' ');
            document.getElementById('bap_pangkat_nrp').value = pangkatNrpSaved;
            document.getElementById('bap_penyidik_jabatan').value = row.bap_penyidik_jabatan || '';
            document.getElementById('bap_kasat_nama').value = row.bap_kasat_nama || '';
            document.getElementById('bap_kasat_pangkat_nrp').value = row.bap_kasat_pangkat_nrp || '';

            document.getElementById('bapModal').classList.remove('hidden');
        }

        function closeBapModal() {
            document.getElementById('bapModal').classList.add('hidden');
        }

        function handleBapSubmit(e) {
            e.preventDefault();
            const id = document.getElementById('bap_id').value;
            if (!id) return;

            const formData = new FormData();
            formData.append('action', 'admin_save_bap');
            formData.append('id', id);
            formData.append('nomor_bap', document.getElementById('bap_nomor').value);
            formData.append('bap_tanggal', document.getElementById('bap_tanggal').value);
            formData.append('bap_jam', document.getElementById('bap_jam').value);
            formData.append('bap_tanggal_lapor_polsek', document.getElementById('bap_tanggal_lapor_polsek').value);
            formData.append('bap_jawaban_json', JSON.stringify({
                q6: document.getElementById('bap_q6').value,
                q7: document.getElementById('bap_q7').value,
                q10: document.getElementById('bap_q10').value,
                q11: document.getElementById('bap_q11').value,
                q12: document.getElementById('bap_q12').value
            }));
            formData.append('bap_saksi_nama', document.getElementById('bap_nama').value);
            formData.append('bap_saksi_nik', document.getElementById('bap_nik').value);
            formData.append('tempat_lahir', document.getElementById('bap_tempat_lahir').value);
            formData.append('tanggal_lahir', document.getElementById('bap_tanggal_lahir').value);
            formData.append('bap_saksi_jenis_kelamin', document.getElementById('bap_jenis_kelamin').value);
            formData.append('bap_saksi_agama', document.getElementById('bap_agama').value);
            formData.append('bap_saksi_kewarganegaraan', document.getElementById('bap_kewarganegaraan').value);
            formData.append('bap_saksi_pendidikan', document.getElementById('bap_pendidikan').value);
            formData.append('bap_saksi_pekerjaan', document.getElementById('bap_pekerjaan').value);
            formData.append('bap_saksi_alamat', document.getElementById('bap_alamat').value);
            formData.append('bap_waktu_kehilangan', document.getElementById('bap_waktu_kehilangan').value);
            formData.append('bap_tempat_kehilangan', document.getElementById('bap_tempat_kehilangan').value);
            formData.append('bap_kronologi', document.getElementById('bap_kronologi').value);
            formData.append('bap_status_jaminan', document.getElementById('bap_status_jaminan').value);
            formData.append('bap_status_sengketa', document.getElementById('bap_status_sengketa').value);
            formData.append('bap_keterangan_tambahan', document.getElementById('bap_keterangan_tambahan').value);
            formData.append('nama_penyidik', document.getElementById('bap_penyidik').value);
            formData.append('bap_penyidik_jabatan', document.getElementById('bap_penyidik_jabatan').value);
            formData.append('bap_kasat_nama', document.getElementById('bap_kasat_nama').value);
            formData.append('bap_kasat_pangkat_nrp', document.getElementById('bap_kasat_pangkat_nrp').value);

            const pnrpRaw = document.getElementById('bap_pangkat_nrp').value.trim();
            if (pnrpRaw.includes('NRP')) {
                const pnrp = pnrpRaw.split('NRP');
                formData.append('pangkat_penyidik', pnrp[0].trim());
                formData.append('nrp_penyidik', 'NRP ' + pnrp[1].trim());
            } else {
                formData.append('pangkat_penyidik', pnrpRaw);
                formData.append('nrp_penyidik', '');
            }

            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message, 'success');
                    if (window.currentBapRow) {
                        window.currentBapRow.nomor_bap = document.getElementById('bap_nomor').value;
                        window.currentBapRow.is_bap_recorded = true;
                        window.currentBapRow.status_verifikasi = 'Selesai';
                    }
                    if (allPengajuanData[id]) {
                        allPengajuanData[id].nomor_bap = document.getElementById('bap_nomor').value;
                        allPengajuanData[id].is_bap_recorded = true;
                        allPengajuanData[id].status_verifikasi = 'Selesai';
                    }
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(() => showToast('Gagal menyimpan data BAP ke server.', 'error'));
        }

        function printBapNow() {
            const id = document.getElementById('bap_id').value;
            if (!id) {
                showToast('Pilih pengajuan terlebih dahulu.', 'error');
                return;
            }
            const row = allPengajuanData[id] || window.currentBapRow;
            if (!row || !row.is_bap_recorded) {
                showToast('Klik "Simpan Data BAP" terlebih dahulu sebelum mencetak dokumen BAP!', 'error');
                return;
            }
            window.open(`cetak_bap.php?id=${id}`, '_blank');
        }

        // Toast Helper
        function showToast(msg, type = 'success') {
            const toast = document.getElementById('adminToast');
            const toastMsg = document.getElementById('toastMsg');
            const toastIcon = document.getElementById('toastIcon');

            toastMsg.innerText = msg;
            if (type === 'success') {
                toastIcon.className = 'fa-solid fa-circle-check text-emerald-400 text-base';
            } else {
                toastIcon.className = 'fa-solid fa-circle-exclamation text-rose-400 text-base';
            }

            toast.classList.remove('hidden');
            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3500);
        }
    </script>
</body>
</html>

