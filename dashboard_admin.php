<?php
/**
 * Dashboard Administrator Satreskrim Polresta Batang
 * Sistem Pelayanan Surat Kehilangan STNK - PHP Native & MySQL
 */
require_once __DIR__ . '/koneksi.php';
requireAdminLogin();

// Ambil Statistik dari Database
$totalPengajuan = $pdo->query("SELECT COUNT(*) FROM `pengajuan`")->fetchColumn();
$totalPending   = $pdo->query("SELECT COUNT(*) FROM `pengajuan` WHERE status_verifikasi = 'Menunggu Verifikasi'")->fetchColumn();
$totalDone      = $pdo->query("SELECT COUNT(*) FROM `pengajuan` WHERE status_verifikasi = 'Diverifikasi/Selesai'")->fetchColumn();
$totalPerbaikan = $pdo->query("SELECT COUNT(*) FROM `pengajuan` WHERE status_verifikasi = 'Perlu Perbaikan'")->fetchColumn();

// Filter & Pencarian
$filterStatus = clean_input($_GET['status'] ?? '');
$search       = clean_input($_GET['search'] ?? '');

$sql = "SELECT * FROM `pengajuan` WHERE 1=1";
$params = [];

if (!empty($filterStatus)) {
    $sql .= " AND status_verifikasi = :status";
    $params['status'] = $filterStatus;
}

if (!empty($search)) {
    $sql .= " AND (nomor_verifikasi LIKE :s1 OR nama LIKE :s2 OR nopol LIKE :s3 OR no_hp LIKE :s4)";
    $params['s1'] = "%{$search}%";
    $params['s2'] = "%{$search}%";
    $params['s3'] = "%{$search}%";
    $params['s4'] = "%{$search}%";
}

$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarPengajuan = $stmt->fetchAll();

// Ambil data Feedback IKM
$feedbacks = $pdo->query("SELECT * FROM `feedback` ORDER BY id DESC LIMIT 10")->fetchAll();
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=<?= time() ?>">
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
                    <img src="assets/img/logo.png?v=<?= time() ?>" alt="Logo Polda Jateng Polresta Batang" class="h-12 w-auto object-contain">
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="bg-amber-400 text-slate-950 font-black px-2.5 py-0.5 rounded text-[11px] uppercase tracking-wider shadow-sm">SI PELITA 💡</span>
                        <h1 class="text-base sm:text-lg font-bold tracking-wide uppercase text-polriGold-light">Satreskrim Polresta Batang</h1>
                    </div>
                    <p class="text-xs text-slate-300">Sistem Informasi Pelayanan Kehilangan STNK Satreskrim Polresta Batang</p>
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

        <!-- Filter & Search Toolbar -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200 flex flex-col md:flex-row items-center justify-between gap-4">
            <!-- Filter Tabs -->
            <div class="flex flex-wrap gap-2 w-full md:w-auto">
                <a href="dashboard_admin.php" class="px-3.5 py-2 rounded-xl text-xs font-bold transition <?= empty($filterStatus) ? 'bg-polriBlue text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    Semua (<?= $totalPengajuan ?>)
                </a>
                <a href="dashboard_admin.php?status=<?= urlencode('Menunggu Verifikasi') ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition <?= $filterStatus === 'Menunggu Verifikasi' ? 'bg-amber-500 text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    Menunggu (<?= $totalPending ?>)
                </a>
                <a href="dashboard_admin.php?status=<?= urlencode('Diverifikasi/Selesai') ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition <?= $filterStatus === 'Diverifikasi/Selesai' ? 'bg-emerald-600 text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    Diverifikasi (<?= $totalDone ?>)
                </a>
                <a href="dashboard_admin.php?status=<?= urlencode('Perlu Perbaikan') ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition <?= $filterStatus === 'Perlu Perbaikan' ? 'bg-rose-600 text-white shadow' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    Perlu Perbaikan (<?= $totalPerbaikan ?>)
                </a>
            </div>

            <!-- Search Form -->
            <form method="GET" action="dashboard_admin.php" class="flex gap-2 w-full md:w-auto">
                <?php if (!empty($filterStatus)): ?>
                    <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
                <?php endif; ?>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari Kode, Nama, Nopol..." class="bg-slate-50 border border-slate-300 rounded-xl px-4 py-2 text-xs focus:outline-none focus:border-polriBlue w-full sm:w-60">
                <button type="submit" class="bg-polriBlue hover:bg-polriBlue-dark text-white px-4 py-2 rounded-xl text-xs font-bold transition shadow-sm">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                <?php if (!empty($search)): ?>
                    <a href="dashboard_admin.php<?= !empty($filterStatus) ? '?status=' . urlencode($filterStatus) : '' ?>" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-3 py-2 rounded-xl text-xs flex items-center justify-center transition">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                <?php endif; ?>
            </form>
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
                            <th class="p-4 font-bold">No. Verifikasi</th>
                            <th class="p-4 font-bold">Pemohon & Kontak</th>
                            <th class="p-4 font-bold">Kendaraan & Nopol</th>
                            <th class="p-4 font-bold">Polsek Awal</th>
                            <th class="p-4 font-bold">Status Verifikasi</th>
                            <th class="p-4 font-bold">Jadwal / Catatan</th>
                            <th class="p-4 font-bold text-center">Aksi Petugas</th>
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
                                    // Status Badge styling
                                    $badgeClass = 'bg-amber-100 text-amber-800 border-amber-300';
                                    $iconStatus = 'fa-clock-rotate-left';
                                    if ($row['status_verifikasi'] === 'Diverifikasi/Selesai') {
                                        $badgeClass = 'bg-emerald-100 text-emerald-800 border-emerald-300';
                                        $iconStatus = 'fa-circle-check';
                                    } elseif ($row['status_verifikasi'] === 'Perlu Perbaikan') {
                                        $badgeClass = 'bg-rose-100 text-rose-800 border-rose-300';
                                        $iconStatus = 'fa-triangle-exclamation';
                                    }

                                    // Format no HP untuk link WhatsApp
                                    $waNumber = preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $row['no_hp']));
                                    $waText = "Halo {$row['nama']}, kami dari Satreskrim Polresta Batang menginformasikan berkas permohonan surat kehilangan STNK Anda (No. Verifikasi: {$row['nomor_verifikasi']}). Status saat ini: {$row['status_verifikasi']}.";
                                    if ($row['status_verifikasi'] === 'Diverifikasi/Selesai' && !empty($row['jadwal_pengambilan'])) {
                                        $waText .= " Jadwal pengambilan surat: {$row['jadwal_pengambilan']}. Tiket: {$row['nomor_tiket']}.";
                                    } elseif ($row['status_verifikasi'] === 'Perlu Perbaikan' && !empty($row['catatan_perbaikan'])) {
                                        $waText .= " Catatan perbaikan: {$row['catatan_perbaikan']}.";
                                    }
                                ?>
                                <tr class="hover:bg-slate-50 transition" id="row-<?= $row['id'] ?>">
                                    <td class="p-4 font-mono font-bold text-polriBlue">
                                        <?= htmlspecialchars($row['nomor_verifikasi']) ?>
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
                                        <?php
                                            $upCount = (!empty($row['file_polsek'])?1:0) + (!empty($row['file_radio'])?1:0) + (!empty($row['file_bpkb'])?1:0) + (!empty($row['file_ktp'])?1:0);
                                            $chkCount = (int)($row['check_polsek']??0) + (int)($row['check_radio']??0) + (int)($row['check_bpkb']??0) + (int)($row['check_ktp']??0);
                                        ?>
                                        <div class="mt-1 flex items-center gap-1.5">
                                            <span class="text-[10px] bg-blue-50 text-polriBlue px-2 py-0.5 rounded border border-blue-200 font-semibold" title="Jumlah berkas diunggah online">
                                                <i class="fa-solid fa-paperclip"></i> File: <?= $upCount ?>/4
                                            </span>
                                            <span class="text-[10px] <?= $chkCount === 4 ? 'bg-emerald-50 text-emerald-700 border-emerald-300' : 'bg-amber-50 text-amber-700 border-amber-300' ?> px-2 py-0.5 rounded border font-semibold" title="Kelengkapan checklist verifikasi admin">
                                                <i class="fa-solid fa-check"></i> Sesuai: <?= $chkCount ?>/4
                                            </span>
                                        </div>
                                    </td>
                                    <td class="p-4">
                                        <span class="font-mono font-extrabold text-slate-800 bg-slate-100 px-2 py-0.5 rounded border border-slate-300 text-xs">
                                            <?= htmlspecialchars($row['nopol']) ?>
                                        </span>
                                        <span class="text-slate-600 text-xs block mt-1"><?= htmlspecialchars($row['merek']) ?></span>
                                    </td>
                                    <td class="p-4 text-slate-700">
                                        <span class="bg-blue-50 text-polriBlue px-2 py-1 rounded text-[11px] font-medium border border-blue-100">
                                            <?= htmlspecialchars($row['polsek_pengantar']) ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border inline-flex items-center gap-1 <?= $badgeClass ?>">
                                            <i class="fa-solid <?= $iconStatus ?>"></i> <?= htmlspecialchars($row['status_verifikasi']) ?>
                                        </span>
                                    </td>
                                    <td class="p-4 max-w-xs">
                                        <?php if ($row['status_verifikasi'] === 'Diverifikasi/Selesai'): ?>
                                            <div class="text-emerald-700 text-[11px]">
                                                <i class="fa-regular fa-calendar-check mr-1"></i>
                                                <strong><?= htmlspecialchars($row['jadwal_pengambilan'] ?: 'Siap Diambil di Satreskrim') ?></strong>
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
                                        <div class="flex flex-col sm:flex-row items-center justify-center gap-1.5">
                                            <!-- Tombol Verifikasi & Jadwal -->
                                            <button type="button" 
                                                onclick="openStatusModal(<?= $row['id'] ?>)" 
                                                class="w-full sm:w-auto bg-polriBlue hover:bg-polriBlue-dark text-white px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition flex items-center justify-center gap-1 shadow-sm">
                                                <i class="fa-solid fa-clipboard-check"></i> Verifikasi / Jadwal
                                            </button>

                                            <!-- Tombol Form & Cetak Surat Kehilangan Resmi Satreskrim -->
                                            <button type="button" 
                                                onclick="openSuratModal(<?= $row['id'] ?>)" 
                                                class="w-full sm:w-auto bg-indigo-600 hover:bg-indigo-700 text-white px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition flex items-center justify-center gap-1 shadow-sm" title="Buka form & cetak Surat Kehilangan resmi">
                                                <i class="fa-solid fa-print"></i> Cetak Surat
                                            </button>

                                            <!-- Tombol Edit Data Pengajuan -->
                                            <button type="button" 
                                                onclick="openEditModal(<?= $row['id'] ?>)" 
                                                class="w-full sm:w-auto bg-amber-500 hover:bg-amber-600 text-slate-900 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition flex items-center justify-center gap-1 shadow-sm" title="Koreksi data pemohon jika ada salah ketik">
                                                <i class="fa-solid fa-pen-to-square"></i> Edit
                                            </button>

                                            <!-- Tombol WhatsApp Pelapor -->
                                            <a href="https://wa.me/<?= $waNumber ?>?text=<?= rawurlencode($waText) ?>" 
                                                target="_blank" 
                                                class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition flex items-center justify-center gap-1 shadow-sm">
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
                            <option value="Diverifikasi/Selesai">Diverifikasi / Selesai (Siap Diambil)</option>
                            <option value="Perlu Perbaikan">Perlu Perbaikan (Dokumen Salah/Kurang)</option>
                        </select>
                    </div>

                    <!-- Checklist 4 Dokumen Kelengkapan dari Masyarakat -->
                    <div class="border border-slate-200 rounded-xl p-3.5 bg-slate-50 space-y-2.5">
                        <div class="flex items-center justify-between pb-1 border-b border-slate-200">
                            <label class="block text-xs font-bold uppercase text-slate-700">
                                <i class="fa-solid fa-list-check text-polriBlue mr-1"></i> Checklist Kelengkapan Dokumen (Admin)
                            </label>
                            <button type="button" onclick="checkAllDocs(true)" class="text-[10px] text-blue-600 hover:underline font-semibold">Tandai Semua Sesuai</button>
                        </div>

                        <!-- Dokumen 1: Surat Polsek -->
                        <div class="flex items-center justify-between bg-white p-2.5 rounded-lg border border-slate-200 text-xs">
                            <div class="flex items-center gap-2.5">
                                <input type="checkbox" id="chk_polsek" class="w-4 h-4 rounded text-polriBlue focus:ring-polriBlue cursor-pointer">
                                <div>
                                    <label for="chk_polsek" class="font-bold text-slate-800 cursor-pointer block text-xs">1. Surat Kehilangan Polsek</label>
                                    <span id="file_link_polsek" class="text-[11px] text-slate-500 block"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Dokumen 2: Bukti Siaran Radio -->
                        <div class="flex items-center justify-between bg-white p-2.5 rounded-lg border border-slate-200 text-xs">
                            <div class="flex items-center gap-2.5">
                                <input type="checkbox" id="chk_radio" class="w-4 h-4 rounded text-polriBlue focus:ring-polriBlue cursor-pointer">
                                <div>
                                    <label for="chk_radio" class="font-bold text-slate-800 cursor-pointer block text-xs">2. Bukti Siaran Radio</label>
                                    <span id="file_link_radio" class="text-[11px] text-slate-500 block"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Dokumen 3: Fotocopy BPKB -->
                        <div class="flex items-center justify-between bg-white p-2.5 rounded-lg border border-slate-200 text-xs">
                            <div class="flex items-center gap-2.5">
                                <input type="checkbox" id="chk_bpkb" class="w-4 h-4 rounded text-polriBlue focus:ring-polriBlue cursor-pointer">
                                <div>
                                    <label for="chk_bpkb" class="font-bold text-slate-800 cursor-pointer block text-xs">3. Fotocopy BPKB</label>
                                    <span id="file_link_bpkb" class="text-[11px] text-slate-500 block"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Dokumen 4: Fotocopy KTP -->
                        <div class="flex items-center justify-between bg-white p-2.5 rounded-lg border border-slate-200 text-xs">
                            <div class="flex items-center gap-2.5">
                                <input type="checkbox" id="chk_ktp" class="w-4 h-4 rounded text-polriBlue focus:ring-polriBlue cursor-pointer">
                                <div>
                                    <label for="chk_ktp" class="font-bold text-slate-800 cursor-pointer block text-xs">4. Fotocopy KTP Pemohon</label>
                                    <span id="file_link_ktp" class="text-[11px] text-slate-500 block"></span>
                                </div>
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
                        <textarea id="modal_catatan_val" rows="3" placeholder="Contoh: Foto fotocopy BPKB buram atau tidak terbaca jelas. Mohon unggah/bawa fotocopy yang jelas." class="w-full bg-white border border-rose-300 rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-rose-600 text-slate-800 mt-1"></textarea>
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

        // Buka Modal Status & Jadwal
        function openStatusModal(idOrRow) {
            const row = getRowData(idOrRow);
            if (!row) return;
            window.currentStatusRow = row;
            document.getElementById('modal_status_id').value = row.id;
            document.getElementById('modal_status_code').innerText = `${row.nomor_verifikasi} - ${row.nama}`;
            document.getElementById('modal_status_info').innerText = `${row.nopol} | ${row.merek} (${row.polsek_pengantar})`;
            document.getElementById('modal_status_val').value = row.status_verifikasi;
            document.getElementById('modal_jadwal_val').value = row.jadwal_pengambilan || 'Rabu, 18 November 2026 | Pukul 09.00 - 13.00 WIB';
            document.getElementById('modal_catatan_val').value = row.catatan_perbaikan || '';

            // Set Checklist Verifikasi Admin
            document.getElementById('chk_polsek').checked = (parseInt(row.check_polsek) === 1);
            document.getElementById('chk_radio').checked  = (parseInt(row.check_radio) === 1);
            document.getElementById('chk_bpkb').checked   = (parseInt(row.check_bpkb) === 1);
            document.getElementById('chk_ktp').checked    = (parseInt(row.check_ktp) === 1);

            // Render Link File Dokumen
            renderFilePreview('file_link_polsek', row.file_polsek);
            renderFilePreview('file_link_radio', row.file_radio);
            renderFilePreview('file_link_bpkb', row.file_bpkb);
            renderFilePreview('file_link_ktp', row.file_ktp);

            toggleStatusInputs();
            document.getElementById('statusModal').classList.remove('hidden');
        }

        function renderFilePreview(targetId, filename) {
            const el = document.getElementById(targetId);
            if (filename) {
                el.innerHTML = `<a href="uploads/berkas/${filename}" target="_blank" class="text-blue-600 hover:text-blue-800 font-semibold inline-flex items-center gap-1 mt-0.5"><i class="fa-solid fa-file-arrow-down"></i> Buka/Unduh Berkas (${filename})</a>`;
            } else {
                el.innerHTML = `<span class="text-slate-400 italic">Belum diunggah secara online</span>`;
            }
        }

        function checkAllDocs(status) {
            document.getElementById('chk_polsek').checked = status;
            document.getElementById('chk_radio').checked  = status;
            document.getElementById('chk_bpkb').checked   = status;
            document.getElementById('chk_ktp').checked    = status;
        }

        function closeStatusModal() {
            document.getElementById('statusModal').classList.add('hidden');
        }

        // Kirim Notifikasi WhatsApp Langsung ke Pemohon
        function sendWaNotification() {
            if (!window.currentStatusRow) return;
            const row = window.currentStatusRow;
            const status = document.getElementById('modal_status_val').value;
            const catatan = document.getElementById('modal_catatan_val').value.trim();
            const jadwal = document.getElementById('modal_jadwal_val').value.trim();
            const waNumber = String(row.no_hp).replace(/^0/, '62').replace(/[^0-9]/g, '');

            let text = `Halo ${row.nama}, kami dari Satreskrim Polresta Batang menginformasikan berkas permohonan surat kehilangan STNK Anda (No. Verifikasi: ${row.nomor_verifikasi}). Status saat ini: ${status}.`;
            if (status === 'Perlu Perbaikan') {
                text += `\n\nCatatan Perbaikan Dokumen:\n"${catatan || 'Ada dokumen yang keliru atau kurang lengkap.'}"\n\nSilakan buka portal pelayanan kami di https://sipelitareksrimpolestabatang.com untuk login dan mengunggah ulang dokumen yang diminta. Terima kasih.`;
            } else if (status === 'Diverifikasi/Selesai') {
                text += `\n\nJadwal Pengambilan Surat:\n${jadwal}\nNomor Tiket: ${row.nomor_tiket || 'TKT-BATANG-' + row.id}\n\nSilakan datang ke Satreskrim Polresta Batang sesuai jadwal dengan membawa berkas fisik asli.`;
            }

            window.open(`https://wa.me/${waNumber}?text=${encodeURIComponent(text)}`, '_blank');
        }

        // Tampilkan input spesifik sesuai status
        function toggleStatusInputs() {
            const val = document.getElementById('modal_status_val').value;
            const fieldJadwal = document.getElementById('field_jadwal');
            const fieldCatatan = document.getElementById('field_catatan');

            if (val === 'Diverifikasi/Selesai') {
                fieldJadwal.classList.remove('hidden');
                fieldCatatan.classList.add('hidden');
            } else if (val === 'Perlu Perbaikan') {
                fieldJadwal.classList.add('hidden');
                fieldCatatan.classList.remove('hidden');
            } else {
                fieldJadwal.classList.add('hidden');
                fieldCatatan.classList.add('hidden');
            }
        }

        // Submit Status
        function handleStatusSubmit(e) {
            e.preventDefault();
            const id = document.getElementById('modal_status_id').value;
            const status = document.getElementById('modal_status_val').value;
            const jadwal = document.getElementById('modal_jadwal_val').value;
            const catatan = document.getElementById('modal_catatan_val').value;

            const formData = new FormData();
            formData.append('action', 'admin_update_status');
            formData.append('id', id);
            formData.append('status', status);
            formData.append('jadwal_pengambilan', jadwal);
            formData.append('catatan_perbaikan', catatan);

            // Checklist dokumen
            formData.append('check_polsek', document.getElementById('chk_polsek').checked ? 1 : 0);
            formData.append('check_radio', document.getElementById('chk_radio').checked ? 1 : 0);
            formData.append('check_bpkb', document.getElementById('chk_bpkb').checked ? 1 : 0);
            formData.append('check_ktp', document.getElementById('chk_ktp').checked ? 1 : 0);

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

