<?php
/**
 * Halaman Utama Portal Layanan Masyarakat
 * Sistem Pelayanan Surat Kehilangan STNK - Satreskrim Polresta Batang
 * Full-Stack PHP Native & MySQL
 */
require_once __DIR__ . '/koneksi.php';

// Ambil data ulasan awal dari database
$stmtFeedback = $pdo->query("SELECT * FROM `feedback` ORDER BY id DESC LIMIT 6");
$initialFeedbacks = $stmtFeedback->fetchAll();

// Cek status sesi pengguna
$isLoggedIn = isset($_SESSION['user_role']);
$isAdmin    = $isLoggedIn && ($_SESSION['user_role'] === 'admin');
$userName   = $_SESSION['user_name'] ?? 'Masyarakat / Tamu';
$userPhone  = $_SESSION['user_phone'] ?? '';

// Cek apakah masyarakat memiliki permohonan (berdasarkan user_id atau no_hp terverifikasi)
$userSubmissions = [];
$perbaikanItem = null;
$bapScheduledItem = null;
if ($isLoggedIn && !$isAdmin) {
    try {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId > 0) {
            $stmtMy = $pdo->prepare("SELECT * FROM `pengajuan` WHERE user_id = :uid OR no_hp = :p ORDER BY id DESC");
            $stmtMy->execute(['uid' => $userId, 'p' => $userPhone]);
        } else {
            $stmtMy = $pdo->prepare("SELECT * FROM `pengajuan` WHERE no_hp = :p ORDER BY id DESC");
            $stmtMy->execute(['p' => $userPhone]);
        }
        $userSubmissions = $stmtMy->fetchAll();
        foreach ($userSubmissions as $us) {
            if (!$perbaikanItem && $us['status_verifikasi'] === 'Perlu Perbaikan') {
                $perbaikanItem = $us;
            }
            if (!$bapScheduledItem && $us['status_verifikasi'] === 'Terverifikasi / Siap BAP' && !empty($us['jadwal_bap'])) {
                $bapScheduledItem = $us;
            }
        }
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI PELITA 💡 - Sistem Informasi Pelayanan Satreskrim Polresta Batang (STNK, BPKB, Sertifikat Tanah)</title>

    <!-- SEO & Metadata Dasar -->
    <meta name="description" content="SI PELITA (Sistem Informasi Pelayanan Satreskrim Polresta Batang) - Layanan resmi online pendaftaran & verifikasi berkas permohonan surat kehilangan STNK, BPKB, dan Sertifikat Tanah dengan jadwal BAP terpadu.">
    <meta name="keywords" content="SI PELITA, Surat Kehilangan STNK, Kehilangan BPKB, Kehilangan Sertifikat Tanah, BAP Satreskrim, Polresta Batang, Polres Batang, Pelayanan Publik Batang">
    <meta name="author" content="Satreskrim Polresta Batang">

    <!-- Open Graph / WhatsApp Preview Meta Tags -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://sipelitareksrimpolestabatang.com/">
    <meta property="og:site_name" content="SI PELITA - Satreskrim Polresta Batang">
    <meta property="og:title" content="SI PELITA - Sistem Informasi Pelayanan Kehilangan STNK | Satreskrim Polresta Batang">
    <meta property="og:description" content="SI PELITA (Sistem Informasi Pelayanan Kehilangan STNK) - Layanan resmi kepolisian untuk pendaftaran dan verifikasi surat kehilangan STNK Satreskrim Polresta Batang secara online, cepat, dan terpadu.">
    <meta property="og:image" content="https://sipelitareksrimpolestabatang.com/assets/img/og-image.jpg">
    <meta property="og:image:secure_url" content="https://sipelitareksrimpolestabatang.com/assets/img/og-image.jpg">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="600">
    <meta property="og:image:height" content="600">
    <meta property="og:image:alt" content="Logo Resmi SI PELITA Satreskrim Polresta Batang">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="SI PELITA - Sistem Informasi Pelayanan Kehilangan STNK | Satreskrim Polresta Batang">
    <meta name="twitter:description" content="SI PELITA - Layanan resmi online permohonan surat kehilangan STNK Satreskrim Polresta Batang.">
    <meta name="twitter:image" content="https://sipelitareksrimpolestabatang.com/assets/img/og-image.jpg">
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
    <!-- Font Inter & FontAwesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=<?= time() ?>">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-full flex flex-col antialiased">

    <!-- Top Mode & User Info Bar -->
    <div class="bg-slate-900 text-white px-4 py-2 text-xs flex flex-wrap justify-between items-center border-b border-slate-800">
        <div class="flex items-center space-x-2">
            <span class="bg-polriGold text-polriBlue-dark font-bold px-2 py-0.5 rounded text-[10px] uppercase">Portal Resmi</span>
            <span class="text-slate-300">Halo, <strong><?= htmlspecialchars($userName) ?></strong></span>
        </div>
        <div class="flex items-center space-x-3 mt-1 sm:mt-0">
            <?php if ($isAdmin): ?>
                <a href="dashboard_admin.php" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold px-2.5 py-1 rounded text-xs transition flex items-center gap-1 shadow">
                    <i class="fa-solid fa-gauge-high"></i> Dashboard Admin Satreskrim
                </a>
                <a href="logout.php" class="bg-red-600/80 hover:bg-red-700 text-white px-2.5 py-1 rounded-md font-semibold text-xs transition flex items-center gap-1">
                    <i class="fa-solid fa-power-off"></i> Keluar
                </a>
            <?php elseif ($isLoggedIn): ?>
                <span class="bg-blue-600 text-white font-bold px-2 py-0.5 rounded text-[10px] uppercase">Mode: Masyarakat</span>
                <a href="logout.php" class="bg-red-600/80 hover:bg-red-700 text-white px-2.5 py-1 rounded-md font-semibold text-xs transition flex items-center gap-1">
                    <i class="fa-solid fa-power-off"></i> Keluar
                </a>
            <?php else: ?>
                <a href="login.php" class="bg-polriGold hover:bg-polriGold-dark text-polriBlue-dark px-3 py-1 rounded-md font-bold text-xs transition flex items-center gap-1 shadow-sm">
                    <i class="fa-solid fa-right-to-bracket"></i> Login Petugas / Warga
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Header / Navbar Institusi -->
    <header class="bg-polriBlue-dark text-white shadow-md border-b-4 border-polriGold sticky top-0 z-40">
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
                    <p class="text-xs text-slate-300">Sistem Informasi Pelayanan Kehilangan STNK, BPKB & Sertifikat Tanah</p>
                </div>
            </div>
            <div class="hidden lg:flex items-center space-x-3 text-xs">
                <div class="bg-blue-900/60 border border-polriGold/40 px-3 py-2 rounded-lg text-polriGold-light flex items-center gap-2">
                    <i class="fa-solid fa-location-dot text-polriGold"></i>
                    <span>Jl. Gajah Mada No.200, Batang</span>
                </div>
                <a href="https://wa.me/6285784272543" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg font-semibold flex items-center gap-2 transition shadow-sm">
                    <i class="fa-brands fa-whatsapp text-sm"></i> Hotline: 085784272543
                </a>
            </div>
        </div>
    </header>

    <!-- Navigation Tabs (Public Mode) -->
    <nav id="public-nav" class="bg-polriBlue text-white shadow sticky top-20 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex space-x-1 sm:space-x-3 overflow-x-auto py-2">
            <button onclick="switchTab('dashboard')" id="nav-dashboard" class="tab-btn px-3.5 py-2 rounded-lg font-medium text-xs sm:text-sm flex items-center gap-2 bg-polriGold text-polriBlue-dark transition whitespace-nowrap">
                <i class="fa-solid fa-chart-pie"></i> Beranda & Prosedur
            </button>
            <button onclick="switchTab('requirements')" id="nav-requirements" class="tab-btn px-3.5 py-2 rounded-lg font-medium text-xs sm:text-sm flex items-center gap-2 hover:bg-blue-900/60 text-slate-200 transition whitespace-nowrap">
                <i class="fa-solid fa-file-shield"></i> Persyaratan Dokumen
            </button>
            <button onclick="switchTab('submission')" id="nav-submission" class="tab-btn px-3.5 py-2 rounded-lg font-medium text-xs sm:text-sm flex items-center gap-2 hover:bg-blue-900/60 text-slate-200 transition whitespace-nowrap">
                <i class="fa-solid fa-file-circle-plus"></i> Pengajuan & Pelacakan
            </button>
            <button onclick="switchTab('schedule')" id="nav-schedule" class="tab-btn px-3.5 py-2 rounded-lg font-medium text-xs sm:text-sm flex items-center gap-2 hover:bg-blue-900/60 text-slate-200 transition whitespace-nowrap">
                <i class="fa-solid fa-calendar-check"></i> Jadwal & Tiket Pengambilan
            </button>
            <button onclick="switchTab('feedback')" id="nav-feedback" class="tab-btn px-3.5 py-2 rounded-lg font-medium text-xs sm:text-sm flex items-center gap-2 hover:bg-blue-900/60 text-slate-200 transition whitespace-nowrap">
                <i class="fa-solid fa-star-half-stroke"></i> Survei Kepuasan (IKM)
            </button>
            <button onclick="switchTab('qrcode')" id="nav-qrcode" class="tab-btn px-3.5 py-2 rounded-lg font-medium text-xs sm:text-sm flex items-center gap-2 hover:bg-blue-900/60 text-slate-200 transition whitespace-nowrap">
                <i class="fa-solid fa-qrcode"></i> Akses Mobile
            </button>
        </div>
    </nav>

    <!-- Main Content Container -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <?php if (!empty($perbaikanItem)): ?>
        <!-- BANNER PEMBERITAHUAN MASYARAKAT: BERKAS PERLU PERBAIKAN -->
        <div class="bg-gradient-to-r from-rose-600 via-rose-700 to-red-800 text-white rounded-2xl p-5 sm:p-6 shadow-xl mb-8 border-2 border-rose-400 animate-pulse-once">
            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-white/20 flex items-center justify-center text-2xl flex-shrink-0 shadow-inner">
                        <i class="fa-solid fa-triangle-exclamation text-amber-300"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="bg-white text-rose-800 text-[10px] font-extrabold uppercase px-2 py-0.5 rounded shadow-sm">Pemberitahuan Satreskrim Polresta Batang</span>
                            <span class="bg-rose-900/60 text-white text-[10px] font-mono font-bold px-2 py-0.5 rounded border border-rose-400"><?= htmlspecialchars($perbaikanItem['nomor_verifikasi']) ?></span>
                        </div>
                        <h3 class="text-base sm:text-lg font-extrabold mt-1">Berkas Permohonan Anda Memerlukan Perbaikan / Unggah Ulang</h3>
                        <p class="text-xs text-rose-100 mt-1 leading-relaxed">
                            Catatan Petugas Satreskrim: <strong class="text-white underline"><?= htmlspecialchars($perbaikanItem['catatan_perbaikan'] ?: 'Ada dokumen yang kurang lengkap atau keliru.') ?></strong>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0 w-full md:w-auto">
                    <button type="button" onclick="openReuploadModalWithCode('<?= htmlspecialchars($perbaikanItem['nomor_verifikasi']) ?>')" class="w-full sm:w-auto bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold px-5 py-3 rounded-xl text-xs transition shadow-lg flex items-center justify-center gap-2">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Ulang Dokumen Sekarang
                    </button>
                    <button type="button" onclick="loadSampleTrack('<?= htmlspecialchars($perbaikanItem['nomor_verifikasi']) ?>')" class="w-full sm:w-auto bg-white/20 hover:bg-white/30 text-white font-semibold px-4 py-3 rounded-xl text-xs transition flex items-center justify-center gap-1.5 border border-white/30">
                        <i class="fa-solid fa-magnifying-glass"></i> Cek Status
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================== -->
        <!-- VIEW: PUBLIK (MASYARAKAT)                  -->
        <!-- ========================================== -->
        <div id="view-public" class="space-y-8">

            <!-- ======================================================== -->
            <!-- TAB 1: DASHBOARD & ALUR (A)                              -->
            <!-- ======================================================== -->
            <section id="tab-dashboard" class="tab-content space-y-8">
                <!-- Hero Banner -->
                <div class="bg-gradient-to-r from-polriBlue via-blue-900 to-polriBlue-dark rounded-2xl p-6 sm:p-10 text-white shadow-xl relative overflow-hidden border border-polriGold/30">
                    <div class="absolute right-0 bottom-0 opacity-10 transform translate-x-8 translate-y-8">
                        <i class="fa-solid fa-shield-halved text-9xl text-polriGold"></i>
                    </div>
                    <div class="max-w-2xl relative z-10">
                        <span class="bg-polriGold/20 text-polriGold border border-polriGold/40 text-xs font-semibold px-3 py-1 rounded-full uppercase tracking-wider">Polres Batang Presisi</span>
                        <h2 class="text-2xl sm:text-4xl font-extrabold mt-3 text-white">Pelayanan Terpadu Satreskrim Polresta Batang</h2>
                        <p class="text-slate-300 mt-2 text-sm sm:text-base leading-relaxed">
                            Portal resmi pengurusan dokumen kehilangan STNK, BPKB Kendaraan, dan Sertifikat Tanah secara transparan, akuntabel, dan terjadwal Berita Acara Pemeriksaan (BAP).
                        </p>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <button onclick="handleStartSubmission()" class="bg-polriGold hover:bg-polriGold-dark text-polriBlue-dark font-bold px-6 py-2.5 rounded-xl shadow-lg transition flex items-center gap-2">
                                <i class="fa-solid fa-arrow-right-to-bracket"></i> Buat Pengajuan Baru
                            </button>
                            <a href="https://wa.me/6285784272543" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-5 py-2.5 rounded-xl transition flex items-center gap-2">
                                <i class="fa-brands fa-whatsapp"></i> Hubungi Admin (085784272543)
                            </a>
                        </div>
                    </div>
                </div>

                <!-- 3 Kartu Pilihan Layanan Satreskrim -->
                <div>
                    <div class="text-center max-w-2xl mx-auto mb-6">
                        <span class="text-xs font-bold uppercase tracking-wider text-amber-600 bg-amber-50 px-3 py-1 rounded-full border border-amber-200">3 Layanan Resmi</span>
                        <h3 class="text-xl sm:text-2xl font-bold text-polriBlue mt-2">Pilihan Jenis Pelayanan Kehilangan</h3>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">Pilih jenis dokumen yang Anda laporkan hilang untuk melihat persyaratan dan memulai pengajuan.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <!-- Layanan 1: STNK -->
                        <div class="bg-white rounded-2xl p-6 border-2 border-blue-200 hover:border-polriBlue shadow-sm hover:shadow-md transition flex flex-col justify-between">
                            <div>
                                <div class="w-12 h-12 rounded-xl bg-blue-50 text-polriBlue flex items-center justify-center text-xl mb-4 font-bold">
                                    <i class="fa-solid fa-motorcycle"></i>
                                </div>
                                <span class="bg-blue-100 text-polriBlue text-[10px] font-bold px-2 py-0.5 rounded uppercase">Kendaraan Bermotor</span>
                                <h4 class="text-lg font-bold text-slate-800 mt-2">Kehilangan STNK</h4>
                                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                                    Penerbitan Surat Keterangan Tanda Lapor Kehilangan (SKTLK) STNK kendaraan roda dua maupun roda empat.
                                </p>
                                <div class="mt-4 pt-3 border-t border-slate-100 space-y-1 text-xs text-slate-600">
                                    <div class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600 text-[11px]"></i> 4 Dokumen Persyaratan</div>
                                    <div class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600 text-[11px]"></i> SKTLK Standar Polri</div>
                                </div>
                            </div>
                            <button onclick="selectServicePublic('STNK')" class="mt-5 w-full bg-blue-50 hover:bg-polriBlue hover:text-white text-polriBlue font-bold py-2.5 rounded-xl text-xs transition border border-blue-200 flex items-center justify-center gap-2">
                                <span>Pilih Layanan STNK</span> <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>

                        <!-- Layanan 2: BPKB -->
                        <div class="bg-white rounded-2xl p-6 border-2 border-amber-300 hover:border-amber-500 shadow-sm hover:shadow-md transition flex flex-col justify-between relative overflow-hidden">
                            <div class="absolute top-0 right-0 bg-amber-500 text-slate-950 text-[9px] font-black uppercase px-3 py-1 rounded-bl-xl shadow-sm">
                                Butuh BAP
                            </div>
                            <div>
                                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center text-xl mb-4 font-bold">
                                    <i class="fa-solid fa-car-side"></i>
                                </div>
                                <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded uppercase">Dokumen Kepemilikan</span>
                                <h4 class="text-lg font-bold text-slate-800 mt-2">Kehilangan BPKB</h4>
                                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                                    Penerbitan Berita Acara Pemeriksaan (BAP) Penyidik untuk pengurusan BPKB Duplikat sesuai Perpol No. 7 Tahun 2021.
                                </p>
                                <div class="mt-4 pt-3 border-t border-slate-100 space-y-1 text-xs text-slate-600">
                                    <div class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600 text-[11px]"></i> 9 Dokumen Ceklis</div>
                                    <div class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600 text-[11px]"></i> Jadwal BAP Satreskrim</div>
                                </div>
                            </div>
                            <button onclick="selectServicePublic('BPKB')" class="mt-5 w-full bg-amber-50 hover:bg-amber-500 hover:text-slate-950 text-amber-900 font-bold py-2.5 rounded-xl text-xs transition border border-amber-300 flex items-center justify-center gap-2">
                                <span>Pilih Layanan BPKB</span> <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>

                        <!-- Layanan 3: Sertifikat Tanah -->
                        <div class="bg-white rounded-2xl p-6 border-2 border-emerald-300 hover:border-emerald-600 shadow-sm hover:shadow-md transition flex flex-col justify-between relative overflow-hidden">
                            <div class="absolute top-0 right-0 bg-emerald-600 text-white text-[9px] font-black uppercase px-3 py-1 rounded-bl-xl shadow-sm">
                                Butuh BAP
                            </div>
                            <div>
                                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-xl mb-4 font-bold">
                                    <i class="fa-solid fa-mountain-sun"></i>
                                </div>
                                <span class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2 py-0.5 rounded uppercase">Pertanahan (BPN)</span>
                                <h4 class="text-lg font-bold text-slate-800 mt-2">Sertifikat Tanah</h4>
                                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                                    Pemeriksaan BAP & Rekomendasi Satreskrim untuk pengajuan penerbitan Sertifikat Pengganti ke Kantor Pertanahan/BPN.
                                </p>
                                <div class="mt-4 pt-3 border-t border-slate-100 space-y-1 text-xs text-slate-600">
                                    <div class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600 text-[11px]"></i> 9 Dokumen Persyaratan Desa/BPN</div>
                                    <div class="flex items-center gap-1.5"><i class="fa-solid fa-check text-emerald-600 text-[11px]"></i> Klarifikasi Bebas Sengketa</div>
                                </div>
                            </div>
                            <button onclick="selectServicePublic('SERTIFIKAT_TANAH')" class="mt-5 w-full bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-900 font-bold py-2.5 rounded-xl text-xs transition border border-emerald-300 flex items-center justify-center gap-2">
                                <span>Pilih Layanan Tanah</span> <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Info Kontak & Alamat Resmi -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex items-start space-x-4">
                        <div class="bg-blue-50 text-polriBlue p-3.5 rounded-xl text-xl"><i class="fa-solid fa-location-dot"></i></div>
                        <div>
                            <h4 class="font-bold text-slate-800 text-sm">Alamat Kantor Satreskrim</h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">Jl. Gajah Mada No.200, Dracik Barat, Proyonanggan Sel., Kec. Batang, Kabupaten Batang, Jawa Tengah 51211</p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex items-start space-x-4">
                        <div class="bg-emerald-50 text-emerald-600 p-3.5 rounded-xl text-xl"><i class="fa-brands fa-whatsapp"></i></div>
                        <div>
                            <h4 class="font-bold text-slate-800 text-sm">Layanan Bantuan & Konfirmasi WA</h4>
                            <p class="text-xs text-slate-600 mt-1 leading-relaxed">Nomor Resmi Admin: <strong class="text-slate-800 font-mono">085784272543</strong> (Jam kerja Senin - Jumat 08.00 - 15.00 WIB)</p>
                        </div>
                    </div>
                </div>

                <!-- BAGIAN A: ALUR PEMBUATAN -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="bg-polriBlue text-polriGold p-3 rounded-xl">
                            <i class="fa-solid fa-route text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-polriBlue">Alur & Prosedur Pelayanan Penerbitan Surat Kehilangan</h3>
                            <p class="text-sm text-slate-500">Standar Operasional Prosedur (SOP) Pelayanan Publik Satreskrim Polresta Batang</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 relative">
                            <div class="absolute -top-3 left-5 bg-polriBlue text-polriGold w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs shadow">01</div>
                            <div class="text-polriBlue mb-3 mt-1"><i class="fa-solid fa-file-lines text-2xl"></i></div>
                            <h4 class="font-bold text-slate-800 text-sm mb-1">Pengantar Awal</h4>
                            <p class="text-xs text-slate-600 leading-relaxed">Mendapat surat kehilangan dari Polsek/Polres setempat & siaran radio.</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 relative">
                            <div class="absolute -top-3 left-5 bg-polriBlue text-polriGold w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs shadow">02</div>
                            <div class="text-polriBlue mb-3 mt-1"><i class="fa-solid fa-cloud-arrow-up text-2xl"></i></div>
                            <h4 class="font-bold text-slate-800 text-sm mb-1">Pendaftaran Web</h4>
                            <p class="text-xs text-slate-600 leading-relaxed">Mengisi formulir dan mendaftarkan data kehilangan secara online.</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 relative">
                            <div class="absolute -top-3 left-5 bg-polriBlue text-polriGold w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs shadow">03</div>
                            <div class="text-polriBlue mb-3 mt-1"><i class="fa-solid fa-user-check text-2xl"></i></div>
                            <h4 class="font-bold text-slate-800 text-sm mb-1">Verifikasi Admin</h4>
                            <p class="text-xs text-slate-600 leading-relaxed">Admin memeriksa berkas. Pantau status real-time dengan nomor verifikasi.</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 relative">
                            <div class="absolute -top-3 left-5 bg-polriBlue text-polriGold w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs shadow">04</div>
                            <div class="text-polriBlue mb-3 mt-1"><i class="fa-solid fa-calendar-check text-2xl"></i></div>
                            <h4 class="font-bold text-slate-800 text-sm mb-1">Jadwal & Tiket</h4>
                            <p class="text-xs text-slate-600 leading-relaxed">Admin mengatur jadwal & tiket QR Code pengambilan surat jika diverifikasi.</p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-5 relative">
                            <div class="absolute -top-3 left-5 bg-polriBlue text-polriGold w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs shadow">05</div>
                            <div class="text-polriBlue mb-3 mt-1"><i class="fa-solid fa-handshake text-2xl"></i></div>
                            <h4 class="font-bold text-slate-800 text-sm mb-1">Pengambilan & IKM</h4>
                            <p class="text-xs text-slate-600 leading-relaxed">Ambil surat di Satreskrim Polresta Batang lalu berikan penilaian pelayanan.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ======================================================== -->
            <!-- TAB 2: DOKUMEN PELENGKAP                                 -->
            <!-- ======================================================== -->
            <section id="tab-requirements" class="tab-content hidden space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="bg-polriBlue text-polriGold p-3 rounded-xl">
                                <i class="fa-solid fa-file-shield text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-polriBlue">Persyaratan Dokumen Permohonan Resmi</h3>
                                <p class="text-sm text-slate-500">Pilih jenis layanan untuk melihat rincian dokumen yang wajib disiapkan:</p>
                            </div>
                        </div>

                        <!-- Pill Switcher Layanan -->
                        <div class="flex flex-wrap gap-2">
                            <button type="button" onclick="showReqTab('STNK')" id="btn-req-stnk" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 bg-polriBlue text-white shadow-sm">
                                <i class="fa-solid fa-motorcycle"></i> STNK (4 Berkas)
                            </button>
                            <button type="button" onclick="showReqTab('BPKB')" id="btn-req-bpkb" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200">
                                <i class="fa-solid fa-car-side"></i> BPKB (9 Berkas)
                            </button>
                            <button type="button" onclick="showReqTab('SERTIFIKAT_TANAH')" id="btn-req-tanah" class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200">
                                <i class="fa-solid fa-mountain-sun"></i> Sertifikat Tanah (9 Berkas)
                            </button>
                        </div>
                    </div>

                    <!-- KONTEN PERSYARATAN: 1. STNK -->
                    <div id="req-content-stnk" class="req-service-content space-y-6">
                        <div class="bg-blue-50 border-l-4 border-polriBlue p-4 rounded-r-xl text-xs text-slate-700">
                            <strong>Dasar Pelayanan:</strong> Pengurusan Surat Keterangan Tanda Lapor Kehilangan (SKTLK) STNK Satreskrim Polresta Batang. Siapkan 4 dokumen utama berikut:
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 flex items-start space-x-3">
                                <div class="bg-blue-100 text-polriBlue p-2.5 rounded-lg text-sm font-bold">1</div>
                                <div>
                                    <h4 class="font-bold text-slate-800 text-sm">Surat Kehilangan Polsek / Polres Setempat</h4>
                                    <p class="text-xs text-slate-600 mt-0.5">Surat laporan awal kehilangan yang diterbitkan oleh Polsek jajaran Polres Batang atau SPKT Polresta Batang.</p>
                                </div>
                            </div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 flex items-start space-x-3">
                                <div class="bg-blue-100 text-polriBlue p-2.5 rounded-lg text-sm font-bold">2</div>
                                <div>
                                    <h4 class="font-bold text-slate-800 text-sm">Bukti Siaran Radio Kehilangan</h4>
                                    <p class="text-xs text-slate-600 mt-0.5">Kwitansi / surat bukti pengumuman kehilangan yang disiarkan di stasiun radio lokal resmi.</p>
                                </div>
                            </div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 flex items-start space-x-3">
                                <div class="bg-blue-100 text-polriBlue p-2.5 rounded-lg text-sm font-bold">3</div>
                                <div>
                                    <h4 class="font-bold text-slate-800 text-sm">Fotocopy BPKB Kendaraan</h4>
                                    <p class="text-xs text-slate-600 mt-0.5">Fotocopy lembar identitas pemilik dan halaman nomor registrasi BPKB bersangkutan.</p>
                                </div>
                            </div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 flex items-start space-x-3">
                                <div class="bg-blue-100 text-polriBlue p-2.5 rounded-lg text-sm font-bold">4</div>
                                <div>
                                    <h4 class="font-bold text-slate-800 text-sm">Fotocopy KTP Pemohon Sah</h4>
                                    <p class="text-xs text-slate-600 mt-0.5">Fotocopy KTP pemohon yang sah sesuai data kependudukan.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- KONTEN PERSYARATAN: 2. BPKB -->
                    <div id="req-content-bpkb" class="req-service-content hidden space-y-5">
                        <div class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r-xl text-xs text-amber-950">
                            <strong>Dasar Hukum:</strong> Perpol No. 7 Tahun 2021 tentang Registrasi dan Identifikasi Kendaraan Bermotor (BPKB Duplikat/Hilang). Persyaratan dipisahkan menjadi <strong>Dokumen Pengajuan Awal</strong> dan <strong>Dokumen Hasil Proses Satreskrim (BAP)</strong>:
                        </div>
                        <div class="space-y-2">
                            <h4 class="text-xs font-bold uppercase text-amber-900">A. Dokumen Pengajuan Awal (Diunggah Pemohon)</h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">1. Identitas Pemilik (Wajib)</strong> KTP WNI, KITAP/KITAS WNA, atau KTP pengurus.</div>
                                <div class="bg-slate-50 border border-amber-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">2. Badan Usaha / Instansi (Bersyarat)</strong> NIB, NPWP, &amp; Surat Keterangan Kop Badan Hukum/Instansi berstempel bila pemilik bukan perorangan.</div>
                                <div class="bg-slate-50 border border-amber-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">3. Surat Kuasa &amp; KTP Kuasa (Bersyarat)</strong> Surat kuasa bermaterai cukup &amp; fotokopi KTP penerima kuasa apabila diwakilkan.</div>
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">4. STPL Polri (Wajib)</strong> Surat Tanda Penerimaan Laporan kehilangan dari Polsek / SPKT Polri.</div>
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">5. STNK Kendaraan (Wajib)</strong> STNK asli dan/atau fotokopi kendaraan bersangkutan.</div>
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">6. Bukti Pembayaran PNBP (Opsional Awal)</strong> Bukti setor PNBP dari bank persepsi / Samsat bila sudah tersedia.</div>
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">7. Surat Pernyataan Bermaterai (Wajib)</strong> Menyatakan BPKB hilang tidak terkait kasus pidana dan perdata.</div>
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">8. Pengumuman Media Cetak 3x (Wajib)</strong> Koran utuh 1 lembar, 3x berturut-turut tiap 1 bulan (bulan ke-1 lokal, bulan ke-2 &amp; ke-3 nasional).</div>
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">9. Bebas Agunan Bank (Wajib)</strong> Surat keterangan tidak diagunkan minimal dari 3 bank berbeda (BRI, BCA, BNI, Mandiri, dll.).</div>
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">10. Bebas Agunan Leasing (Wajib)</strong> Surat keterangan tidak dalam jaminan minimal dari 3 perusahaan leasing berbeda.</div>
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-amber-800 block mb-1">11. Hasil Cek Fisik Ranmor (Wajib)</strong> Hasil pemeriksaan cek fisik nomor rangka &amp; mesin dari Satlantas / Samsat.</div>
                            </div>
                        </div>
                        <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 text-xs text-indigo-950">
                            <strong class="block text-indigo-900 mb-1"><i class="fa-solid fa-file-signature mr-1"></i> B. Dokumen Hasil Proses Satreskrim (Tidak Diunggah di Awal):</strong>
                            <strong>Berita Acara Pemeriksaan (BAP) Penyidik Polri</strong> diterbitkan oleh Satreskrim Polresta Batang <em>setelah</em> dokumen pengajuan awal dinyatakan lengkap dan pemohon menghadiri pemeriksaan sesuai jadwal BAP.
                        </div>
                    </div>

                    <!-- KONTEN PERSYARATAN: 3. SERTIFIKAT TANAH -->
                    <div id="req-content-tanah" class="req-service-content hidden space-y-6">
                        <div class="bg-emerald-50 border-l-4 border-emerald-600 p-4 rounded-r-xl text-xs text-emerald-950">
                            <strong>Dasar Persyaratan BPN & Satreskrim:</strong> Berdasarkan ceklis penerbitan Sertifikat Pengganti Karena Hilang di Kantor Pertanahan (BPN) Kabupaten Batang dan BAP Satreskrim:
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5 text-xs">
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-emerald-800 block mb-1">1. SKPT BPN</strong> Surat Keterangan Pendaftaran Tanah resmi dari Kantor Pertanahan/BPN.</div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-emerald-800 block mb-1">2. Surat Keterangan Desa</strong> Surat Keterangan dari Kepala Desa / Kelurahan setempat lokasi tanah.</div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-emerald-800 block mb-1">3. KTP & KK Pemegang Hak</strong> Fotocopy KTP dan Kartu Keluarga pemilik hak milik tanah.</div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-emerald-800 block mb-1">4. Pernyataan Tidak Sengketa</strong> Surat Pernyataan bermaterai mengetahui Kades/Lurah bahwa tanah tidak sengketa.</div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-emerald-800 block mb-1">5. Surat Kuasa & KTP Kuasa</strong> Surat kuasa bermaterai dan fotocopy KTP penerima kuasa (jika diwakilkan).</div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-emerald-800 block mb-1">6. Keterangan Ahli Waris</strong> Surat Keterangan Ahli Waris mengetahui Kepala Desa/Lurah (apabila pemegang hak wafat).</div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-emerald-800 block mb-1">7. Surat Kematian</strong> Akta/Surat kematian dari Disdukcapil/Desa (apabila pemegang hak wafat).</div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-emerald-800 block mb-1">8. Fotocopy Sertifikat Hilang</strong> Fotocopy buku sertifikat tanah yang hilang (jika masih memiliki salinan).</div>
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5"><strong class="text-emerald-800 block mb-1">9. Bukti Pajak PBB / Surat Tupi</strong> Bukti lunas PBB terbaru / surat keterangan tupi pajak bila ada.</div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex justify-end">
                        <button onclick="switchTab('submission')" class="bg-polriBlue hover:bg-polriBlue-dark text-white font-semibold px-6 py-2.5 rounded-xl text-xs shadow transition flex items-center gap-2">
                            Lanjut Isi Formulir Pengajuan <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
            </section>

            <!-- ======================================================== -->
            <!-- TAB 3: PENGAJUAN & PELACAKAN                             -->
            <!-- ======================================================== -->
            <section id="tab-submission" class="tab-content hidden space-y-8">
                
                <?php if (!$isLoggedIn): ?>
                <!-- GATE AKSES: WAJIB LOGIN TERLEBIH DAHULU -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 sm:p-12 text-center max-w-xl mx-auto space-y-6">
                    <div class="w-20 h-20 bg-blue-50 text-polriBlue rounded-full flex items-center justify-center mx-auto text-3xl shadow-inner border border-blue-100">
                        <i class="fa-solid fa-user-lock"></i>
                    </div>
                    <div class="space-y-2">
                        <span class="bg-amber-100 text-amber-800 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">Autentikasi Diperlukan</span>
                        <h3 class="text-xl sm:text-2xl font-extrabold text-polriBlue">Silakan Masuk / Daftar Akun Terlebih Dahulu</h3>
                        <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto leading-relaxed">
                            Untuk menjaga keabsahan data pemohon dan memudahkan pemantauan berkas surat kehilangan STNK Anda, masyarakat diwajibkan masuk atau membuat akun terlebih dahulu sebelum mengisi formulir.
                        </p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3 justify-center pt-2">
                        <a href="login.php?redirect=submission" class="bg-polriBlue hover:bg-polriBlue-dark text-white font-bold px-6 py-3 rounded-xl shadow-md transition flex items-center justify-center gap-2 text-sm">
                            <i class="fa-solid fa-right-to-bracket"></i> Masuk Akun Masyarakat
                        </a>
                        <a href="login.php?tab=register&redirect=submission" class="bg-polriGold hover:bg-polriGold-dark text-polriBlue-dark font-bold px-6 py-3 rounded-xl shadow-md transition flex items-center justify-center gap-2 text-sm">
                            <i class="fa-solid fa-user-plus"></i> Daftar Akun Baru
                        </a>
                    </div>
                    <div class="pt-4 border-t border-slate-100 text-slate-400 text-xs">
                        <p><i class="fa-solid fa-shield-halved text-emerald-600 mr-1"></i> Data Anda dijamin kerahasiaannya oleh Satreskrim Polresta Batang</p>
                    </div>
                </div>

                <?php else: ?>
                <!-- Form Pengajuan (Hanya Tampil Jika Sudah Login) -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
                    <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100 flex-wrap gap-3">
                        <div class="flex items-center gap-3">
                            <div class="bg-polriBlue text-polriGold p-3 rounded-xl">
                                <i class="fa-solid fa-file-circle-plus text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-polriBlue">Formulir Pendaftaran Permohonan Online</h3>
                                <p class="text-sm text-slate-500">Lengkapi data permohonan di bawah ini dengan benar untuk diproses oleh petugas Satreskrim Polresta Batang.</p>
                            </div>
                        </div>
                        <div class="bg-blue-50 border border-blue-200 px-3 py-1.5 rounded-xl text-xs text-polriBlue flex items-center gap-1.5 font-semibold">
                            <i class="fa-solid fa-circle-check text-emerald-600"></i>
                            <span>Pemohon Terdaftar: <strong><?= htmlspecialchars($userName) ?></strong></span>
                        </div>
                    </div>

                    <form id="submissionForm" onsubmit="handleSubmission(event)" class="space-y-6">
                        <!-- Pilihan 3 Jenis Layanan (Canonical name="jenis_layanan") -->
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200 space-y-3">
                            <label class="block text-xs font-bold uppercase text-slate-700">Pilih Jenis Pelayanan Kehilangan <span class="text-red-500">*</span></label>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border-2 border-polriBlue bg-white cursor-pointer transition shadow-sm service-radio-card" id="card_layanan_STNK">
                                    <input type="radio" name="jenis_layanan" value="STNK" checked onchange="handleServiceChange('STNK')" class="text-polriBlue focus:ring-polriBlue">
                                    <div>
                                        <strong class="text-xs text-slate-800 block"><i class="fa-solid fa-motorcycle text-polriBlue mr-1"></i> Kehilangan STNK</strong>
                                        <span class="text-[10px] text-slate-500">4 Dokumen + SKTLK</span>
                                    </div>
                                </label>
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-white cursor-pointer transition service-radio-card" id="card_layanan_BPKB">
                                    <input type="radio" name="jenis_layanan" value="BPKB" onchange="handleServiceChange('BPKB')" class="text-polriBlue focus:ring-polriBlue">
                                    <div>
                                        <strong class="text-xs text-slate-800 block"><i class="fa-solid fa-car-side text-amber-600 mr-1"></i> Kehilangan BPKB</strong>
                                        <span class="text-[10px] text-amber-700 font-semibold">Pengajuan Awal + Jadwal BAP</span>
                                    </div>
                                </label>
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-white cursor-pointer transition service-radio-card" id="card_layanan_SERTIFIKAT_TANAH">
                                    <input type="radio" name="jenis_layanan" value="SERTIFIKAT_TANAH" onchange="handleServiceChange('SERTIFIKAT_TANAH')" class="text-polriBlue focus:ring-polriBlue">
                                    <div>
                                        <strong class="text-xs text-slate-800 block"><i class="fa-solid fa-mountain-sun text-emerald-600 mr-1"></i> Sertifikat Tanah</strong>
                                        <span class="text-[10px] text-emerald-700 font-semibold">Ceklis BPN/Desa + Jadwal BAP</span>
                                    </div>
                                </label>
                            </div>

                            <!-- Kondisi Pemohon (Persyaratan Bersyarat untuk BPKB & Sertifikat Tanah) -->
                            <div id="section-kondisi-pemohon" class="hidden pt-3 border-t border-slate-200 space-y-3">
                                <span class="text-[11px] font-bold uppercase text-slate-600 block">
                                    <i class="fa-solid fa-sliders text-polriBlue mr-1"></i> Kondisi Pemohon (Menentukan Dokumen Bersyarat)
                                </span>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                                    <div id="cond-tipe-pemohon-wrap" class="hidden">
                                        <label class="block text-[11px] font-bold text-slate-600 mb-1">Status Pemilik Kendaraan</label>
                                        <select id="sub_tipe_pemohon" name="tipe_pemohon" onchange="renderDynamicUploadFields()" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-polriBlue">
                                            <option value="PERORANGAN">Perorangan (KTP WNI / WNA)</option>
                                            <option value="BADAN_USAHA">Badan Usaha / Badan Hukum (NIB, NPWP, Kop)</option>
                                            <option value="INSTANSI">Instansi Pemerintah / PNA / Badan Internasional</option>
                                        </select>
                                    </div>
                                    <label id="cond-diwakilkan-wrap" class="hidden flex items-center gap-2 bg-white p-2.5 rounded-xl border border-slate-200 cursor-pointer">
                                        <input type="checkbox" id="sub_is_diwakilkan" name="is_diwakilkan" value="1" onchange="renderDynamicUploadFields()" class="w-4 h-4 rounded text-polriBlue">
                                        <div>
                                            <strong class="block text-slate-700">Diwakilkan Penerima Kuasa</strong>
                                            <span class="text-[10px] text-slate-500">Wajib unggah Surat Kuasa &amp; KTP Kuasa</span>
                                        </div>
                                    </label>
                                    <label id="cond-ahli-waris-wrap" class="hidden flex items-center gap-2 bg-white p-2.5 rounded-xl border border-slate-200 cursor-pointer">
                                        <input type="checkbox" id="sub_is_ahli_waris" name="is_ahli_waris" value="1" onchange="renderDynamicUploadFields()" class="w-4 h-4 rounded text-emerald-600">
                                        <div>
                                            <strong class="block text-slate-700">Diurus Ahli Waris (Pemilik Wafat)</strong>
                                            <span class="text-[10px] text-slate-500">Wajib unggah Ket. Ahli Waris &amp; Surat Kematian</span>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Data Identitas Pemohon -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nama Lengkap Sesuai KTP <span class="text-red-500">*</span></label>
                                <input type="text" id="sub_name" name="sub_name" required value="<?= htmlspecialchars($userName) ?>" placeholder="Contoh: Budi Santoso" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue font-medium">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor Induk Kependudukan (NIK) <span class="text-red-500">*</span></label>
                                <input type="text" id="sub_nik" name="sub_nik" required placeholder="3325xxxxxxxxxxxx" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor WhatsApp Aktif <span class="text-red-500">*</span></label>
                                <input type="tel" id="sub_phone" name="sub_phone" required value="<?= htmlspecialchars($userPhone) ?>" placeholder="0812xxxxxxxx" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue font-medium">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Alamat Lengkap Pemohon</label>
                                <input type="text" id="sub_alamat" name="sub_alamat" placeholder="Contoh: RT 02 RW 03 Kauman Batang" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue">
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Polsek Tempat Laporan Awal <span class="text-red-500">*</span></label>
                                <select id="sub_polsek" name="sub_polsek" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue">
                                    <option value="SPKT Polresta Batang">1. SPKT Polresta Batang</option>
                                    <option value="Polsek Batang Kota">2. Polsek Batang Kota</option>
                                    <option value="Polsek Warungasem">3. Polsek Warungasem</option>
                                    <option value="Polsek Wonotunggal">4. Polsek Wonotunggal</option>
                                    <option value="Polsek Bandar">5. Polsek Bandar</option>
                                    <option value="Polsek Blado">6. Polsek Blado</option>
                                    <option value="Polsek Reban">7. Polsek Reban</option>
                                    <option value="Polsek Bawang">8. Polsek Bawang</option>
                                    <option value="Polsek Tersono">9. Polsek Tersono</option>
                                    <option value="Polsek Limpung">10. Polsek Limpung</option>
                                    <option value="Polsek Gringsing">11. Polsek Gringsing</option>
                                    <option value="Polsek Subah">12. Polsek Subah</option>
                                    <option value="Polsek Tulis">13. Polsek Tulis</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Perkiraan Tempat Hilang (TKP)</label>
                                <input type="text" id="sub_tkp" name="sub_tkp" placeholder="Contoh: Sekitar Jalan Jenderal Sudirman Batang" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue">
                            </div>
                        </div>

                        <!-- Data Khusus Kendaraan (STNK & BPKB) -->
                        <div id="section-ranmor" class="bg-blue-50/50 p-4 rounded-2xl border border-blue-200 space-y-4">
                            <span class="text-xs font-bold text-polriBlue flex items-center gap-1.5 uppercase">
                                <i class="fa-solid fa-car text-polriGold"></i> Rincian Kendaraan Bermotor (STNK / BPKB)
                            </span>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor Polisi (Nopol) <span class="text-red-500">*</span></label>
                                    <input type="text" id="sub_nopol" name="sub_nopol" placeholder="G 1234 ABC" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm uppercase focus:outline-none focus:border-polriBlue font-mono font-bold">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Merek & Tipe <span class="text-red-500">*</span></label>
                                    <input type="text" id="sub_brand" name="sub_brand" placeholder="Contoh: Honda Vario 160" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-polriBlue">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Atas Nama Pemilik</label>
                                    <input type="text" id="sub_atas_nama" name="sub_atas_nama_stnk" placeholder="Sesuai STNK / BPKB" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-polriBlue">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor Rangka</label>
                                    <input type="text" id="sub_no_rangka" name="sub_no_rangka" placeholder="MH1..." class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm font-mono uppercase focus:outline-none focus:border-polriBlue">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor Mesin</label>
                                    <input type="text" id="sub_no_mesin" name="sub_no_mesin" placeholder="JM1..." class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm font-mono uppercase focus:outline-none focus:border-polriBlue">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Warna & Tahun</label>
                                    <input type="text" id="sub_warna" name="sub_warna" placeholder="Hitam / 2022" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-polriBlue">
                                </div>
                            </div>
                        </div>

                        <!-- Data Khusus Sertifikat Tanah -->
                        <div id="section-tanah" class="hidden bg-emerald-50/50 p-4 rounded-2xl border border-emerald-200 space-y-4">
                            <span class="text-xs font-bold text-emerald-900 flex items-center gap-1.5 uppercase">
                                <i class="fa-solid fa-mountain-sun text-emerald-600"></i> Rincian Obyek Sertifikat Tanah
                            </span>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor Sertifikat / NIB <span class="text-red-500">*</span></label>
                                    <input type="text" id="sub_nomor_sertifikat" name="sub_nomor_sertifikat" placeholder="Contoh: SHM No. 1234 / Desa ..." class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-emerald-600 font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Atas Nama Pemegang Hak <span class="text-red-500">*</span></label>
                                    <input type="text" id="sub_atas_nama_hak" name="sub_atas_nama_hak" placeholder="Nama pemilik di sertifikat" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-emerald-600">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Status Hak Tanah</label>
                                    <select id="sub_status_tanah" name="sub_status_tanah" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-emerald-600">
                                        <option value="Hak Milik (SHM)">1. Sertifikat Hak Milik (SHM)</option>
                                        <option value="Hak Guna Bangunan (HGB)">2. Hak Guna Bangunan (HGB)</option>
                                        <option value="Hak Pakai">3. Hak Pakai</option>
                                        <option value="Letter C / Girik">4. Letter C / Girik</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Luas Tanah (m²)</label>
                                    <input type="number" id="sub_luas_tanah" name="sub_luas_tanah" placeholder="Contoh: 350" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-emerald-600">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Letak / Lokasi Tanah <span class="text-red-500">*</span></label>
                                    <input type="text" id="sub_lokasi_tanah" name="sub_lokasi_tanah" placeholder="Contoh: Desa Dracik Barat, Kec. Batang, Kab. Batang" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm focus:outline-none focus:border-emerald-600">
                                </div>
                            </div>
                        </div>

                        <!-- Bagian Upload Dokumen Dinamis Sesuai Layanan & Kondisi Pemohon (Single Source of Truth) -->
                        <div class="pt-4 border-t border-slate-200 space-y-4">
                            <div>
                                <h4 class="text-sm font-bold text-polriBlue flex items-center gap-2">
                                    <i class="fa-solid fa-cloud-arrow-up text-polriGold"></i> Unggah Dokumen Persyaratan Pengajuan Awal
                                </h4>
                                <p class="text-xs text-slate-500 mt-0.5">Format file yang didukung: JPG, PNG, atau PDF (Ukuran maksimal 3MB per file). Dokumen bertanda <span class="text-rose-600 font-bold">Wajib</span> harus dilampirkan.</p>
                            </div>

                            <div id="bpkb-process-doc-note" class="hidden bg-indigo-50 border border-indigo-200 rounded-xl p-3 text-xs text-indigo-900">
                                <i class="fa-solid fa-circle-info text-indigo-600 mr-1"></i>
                                <strong>Pemisahan Dokumen Hasil Proses:</strong> Berita Acara Pemeriksaan (BAP) Penyidik Polri <strong>tidak perlu diunggah di sini</strong>, karena BAP diterbitkan oleh penyidik Satreskrim setelah dokumen pengajuan awal terverifikasi dan Anda menghadiri jadwal pemeriksaan BAP.
                            </div>

                            <!-- Container upload dirender otomatis dari konfigurasi server (zero field mismatch) -->
                            <div id="dynamic-upload-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            </div>
                        </div>

                        <div class="flex justify-end pt-4">
                            <button type="submit" id="btnSubmitPengajuan" class="bg-polriBlue hover:bg-polriBlue-dark text-white font-bold px-8 py-3 rounded-xl shadow-lg transition flex items-center gap-2">
                                <i class="fa-solid fa-paper-plane"></i> <span>Kirim Pengajuan Berkas</span>
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

                <!-- Lacak Status -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="bg-polriBlue text-polriGold p-3 rounded-xl">
                            <i class="fa-solid fa-barcode text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-polriBlue">Pelacakan Status Berkas Permohonan</h3>
                            <p class="text-sm text-slate-500">Masukkan Nomor Verifikasi resmi untuk memantau perkembangan verifikasi berkas Anda</p>
                        </div>
                    </div>

                    <?php if ($isLoggedIn && !empty($userSubmissions)): ?>
                    <!-- Shortcut Berkas Terdaftar Milik Pengguna -->
                    <div class="mb-5 bg-blue-50/70 border border-blue-200 p-4 rounded-xl space-y-2.5">
                        <span class="text-xs font-bold text-polriBlue block flex items-center gap-1.5">
                            <i class="fa-solid fa-folder-open text-polriGold"></i> Berkas Permohonan Terdaftar Anda (Klik untuk Melacak):
                        </span>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($userSubmissions as $us): ?>
                                <?php
                                    $usJenis = $us['jenis_layanan'] ?? 'STNK';
                                    $usObj = ($usJenis === 'SERTIFIKAT_TANAH') ? ($us['nomor_sertifikat'] ?: 'Tanah') : ($us['nopol'] ?: '-');
                                    $usBadgeClass = 'bg-amber-400 text-slate-900';
                                    if ($us['status_verifikasi'] === 'Perlu Perbaikan') {
                                        $usBadgeClass = 'bg-rose-500 text-white';
                                    } elseif ($us['status_verifikasi'] === 'Terverifikasi / Siap BAP') {
                                        $usBadgeClass = 'bg-indigo-600 text-white';
                                    } elseif ($us['status_verifikasi'] === 'Diverifikasi/Selesai' || $us['status_verifikasi'] === 'Selesai') {
                                        $usBadgeClass = 'bg-emerald-600 text-white';
                                    }
                                ?>
                                <button type="button" onclick="loadSampleTrack('<?= htmlspecialchars($us['nomor_verifikasi']) ?>')" class="bg-white hover:bg-slate-100 text-slate-800 font-mono font-bold px-3 py-1.5 rounded-lg border border-slate-300 transition text-xs flex items-center gap-1.5 shadow-sm">
                                    <i class="fa-solid fa-ticket text-polriBlue"></i> <?= htmlspecialchars($us['nomor_verifikasi']) ?> (<?= htmlspecialchars($usObj) ?>)
                                    <span class="text-[10px] ml-1 px-1.5 py-0.5 rounded font-sans font-semibold <?= $usBadgeClass ?>">
                                        <?= htmlspecialchars($us['status_verifikasi']) ?>
                                    </span>
                                    <?php if ($us['status_verifikasi'] === 'Terverifikasi / Siap BAP' && !empty($us['jadwal_bap'])): ?>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-800 border border-indigo-200 font-sans">
                                            <i class="fa-regular fa-clock mr-0.5"></i><?= htmlspecialchars(formatTanggalIndo($us['jadwal_bap'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="flex flex-col sm:flex-row gap-3 max-w-xl mb-6">
                        <input type="text" id="trackInput" placeholder="Masukkan Nomor Verifikasi (Contoh: STNK-2026-001)" class="flex-grow bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm uppercase focus:outline-none focus:border-polriBlue font-mono">
                        <button onclick="trackStatus()" class="bg-polriBlue hover:bg-polriBlue-dark text-white font-bold px-6 py-3 rounded-xl shadow transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-magnifying-glass"></i> Lacak Status
                        </button>
                    </div>

                    <div class="mb-6 bg-slate-50 border border-slate-200 p-4 rounded-xl flex items-start gap-3">
                        <div class="text-polriBlue text-base mt-0.5"><i class="fa-solid fa-circle-info"></i></div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Nomor Verifikasi diterbitkan secara otomatis saat Anda selesai mengirimkan formulir permohonan (format: <strong class="font-mono text-polriBlue">STNK-2026-XXX</strong>). Simpan nomor tersebut untuk melacak dan mengambil surat di kantor Satreskrim Polresta Batang.
                        </p>
                    </div>

                    <!-- Result Box Realtime -->
                    <div id="trackResultContainer" class="hidden border border-slate-200 rounded-2xl p-6 bg-slate-50 space-y-6">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center pb-4 border-b border-slate-200 gap-4">
                            <div>
                                <span class="text-xs font-bold uppercase text-slate-400">Nomor Verifikasi</span>
                                <h4 id="res-code" class="text-xl font-mono font-extrabold text-polriBlue">-</h4>
                                <span id="res-date" class="text-[11px] text-slate-500 block"></span>
                            </div>
                            <div>
                                <span class="text-xs font-bold uppercase text-slate-400">Status Terkini</span>
                                <div id="res-status-badge" class="mt-1 px-3.5 py-1.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 border"></div>
                            </div>
                        </div>

                        <!-- Kotak Catatan Perbaikan (Jika Status: Perlu Perbaikan) -->
                        <div id="res-perbaikan-box" class="hidden bg-rose-50 border-l-4 border-rose-500 p-5 rounded-xl space-y-3">
                            <div class="flex items-center gap-2 text-rose-800 font-bold text-xs uppercase">
                                <i class="fa-solid fa-triangle-exclamation text-base"></i>
                                <span>Pemberitahuan: Ada Dokumen yang Keliru / Perlu Diperbaiki</span>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-rose-200">
                                <span class="text-[11px] font-bold text-slate-500 uppercase block mb-1">Catatan Petugas Satreskrim:</span>
                                <p id="res-catatan-text" class="text-xs text-rose-900 leading-relaxed font-semibold">-</p>
                            </div>

                            <!-- Rincian Verifikasi 4 Dokumen -->
                            <div class="bg-white p-3 rounded-lg border border-rose-200 space-y-2">
                                <span class="text-[11px] font-bold text-slate-700 uppercase block">Status Kelengkapan Dokumen:</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs" id="res-docs-checklist">
                                    <!-- Diisi via JS -->
                                </div>
                            </div>

                            <div class="pt-1 flex flex-wrap gap-2">
                                <button type="button" id="btnOpenReuploadFromTrack" onclick="openReuploadModal()" class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-4 py-2 rounded-lg text-xs transition inline-flex items-center gap-1.5 shadow-sm">
                                    <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Ulang Dokumen yang Keliru
                                </button>
                                <span id="reuploadLoginNotice" class="hidden text-[11px] text-rose-800 bg-rose-100 px-3 py-2 rounded-lg font-semibold">
                                    <i class="fa-solid fa-lock mr-1"></i> Masuk menggunakan akun pemilik berkas untuk mengunggah ulang dokumen perbaikan.
                                </span>
                                <a href="https://wa.me/6285784272543" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-lg text-xs transition inline-flex items-center gap-1.5 shadow-sm">
                                    <i class="fa-brands fa-whatsapp"></i> Hubungi Petugas via WA
                                </a>
                            </div>
                        </div>

                        <!-- Kotak Info Jadwal BAP (Jika Status: Terverifikasi / Siap BAP) -->
                        <div id="res-bap-box" class="hidden bg-indigo-50 border-l-4 border-indigo-600 p-4 rounded-xl space-y-2.5">
                            <div class="flex items-center gap-2 text-indigo-900 font-bold text-xs uppercase">
                                <i class="fa-solid fa-calendar-check text-base"></i>
                                <span>Berkas Lengkap &amp; Terverifikasi — Jadwal Pemeriksaan (BAP) Ditetapkan!</span>
                            </div>
                            <div class="bg-white border border-indigo-200 rounded-lg p-3 text-xs space-y-1 text-slate-700">
                                <p><strong>Waktu Pemeriksaan BAP:</strong> <span id="res-bap-datetime" class="text-indigo-900 font-bold">-</span></p>
                                <p><strong>Tempat / Ruang:</strong> <span id="res-bap-ruang" class="font-semibold">-</span></p>
                                <p><strong>Nomor Tiket Antrian:</strong> <span id="res-bap-tiket" class="font-mono font-bold text-polriBlue">-</span></p>
                            </div>
                            <p class="text-[11px] text-indigo-900 leading-relaxed">
                                <i class="fa-solid fa-circle-info mr-1"></i> Harap hadir tepat waktu di kantor Satreskrim Polresta Batang dengan membawa <strong>seluruh berkas fisik asli</strong> yang telah diunggah untuk pengambilan keterangan Berita Acara Pemeriksaan (BAP) oleh penyidik.
                            </p>
                            <div class="pt-1">
                                <button onclick="goToScheduleFromTrack()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-4 py-2 rounded-lg text-xs transition inline-flex items-center gap-1.5 shadow-sm">
                                    <i class="fa-solid fa-ticket"></i> Lihat Tiket &amp; QR Jadwal BAP
                                </button>
                            </div>
                        </div>

                        <!-- Kotak Info Jadwal (Jika Status: Diverifikasi / Selesai) -->
                        <div id="res-jadwal-box" class="hidden bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-xl space-y-2">
                            <div class="flex items-center gap-2 text-emerald-800 font-bold text-xs uppercase">
                                <i class="fa-solid fa-circle-check text-base"></i>
                                <span id="res-jadwal-title">Surat Telah Diverifikasi &amp; Siap Diterbitkan!</span>
                            </div>
                            <p id="res-jadwal-text" class="text-xs text-emerald-900 font-semibold">-</p>
                            
                            <!-- Peringatan Pengambilan Fisik Resmi -->
                            <div class="bg-amber-100 border border-amber-300 rounded-lg p-3 text-xs text-amber-950 flex items-start gap-2.5">
                                <i class="fa-solid fa-triangle-exclamation text-amber-700 text-sm mt-0.5"></i>
                                <div class="leading-relaxed">
                                    <strong class="text-amber-900 uppercase">Penting: Silahkan Ambil Berkas Fisik Asli di Satreskrim Polres Batang!</strong>
                                    <p class="text-[11px] text-amber-900 mt-0.5">
                                        Surat Keterangan Kehilangan resmi berkop dinas, berstempel basah kepolisian, dan bertanda tangan pejabat Satreskrim hanya diterbitkan dan dicetak oleh petugas kami saat Anda hadir di kantor. <strong>Masyarakat tidak dapat mencetak dokumen resmi sendiri</strong> secara online demi mencegah pemalsuan surat kedinasan.
                                    </p>
                                </div>
                            </div>

                            <div class="pt-1">
                                <button onclick="goToScheduleFromTrack()" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2 rounded-lg text-xs transition inline-flex items-center gap-1.5 shadow-sm">
                                    <i class="fa-solid fa-ticket"></i> Buka Tiket Antrian Pengambilan
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm bg-white p-4 rounded-xl border border-slate-200">
                            <div>
                                <span class="text-xs text-slate-500 block">Nama Pemohon</span>
                                <strong id="res-name" class="text-slate-800 text-sm">-</strong>
                                <span id="res-nik" class="text-[11px] text-slate-500 block mt-0.5">NIK: -</span>
                            </div>
                            <div>
                                <span id="res-obj-label" class="text-xs text-slate-500 block">Kendaraan &amp; Nopol</span>
                                <strong id="res-nopol" class="text-slate-800 font-mono text-sm block">-</strong>
                                <span id="res-brand" class="text-[11px] text-slate-500 block mt-0.5">-</span>
                            </div>
                            <div>
                                <span class="text-xs text-slate-500 block">Polsek Pengantar</span>
                                <strong id="res-polsek" class="text-slate-800 text-sm">-</strong>
                                <span class="text-[11px] text-slate-500 block mt-0.5">Polresta Batang</span>
                            </div>
                        </div>

                        <div>
                            <h5 class="text-xs font-bold uppercase text-slate-600 mb-3">Timeline Proses Berkas</h5>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div id="step-1" class="p-3.5 rounded-xl border text-center transition">
                                    <i class="fa-solid fa-file-circle-check text-xl mb-1"></i>
                                    <h6 class="text-xs font-bold">1. Berkas Masuk</h6>
                                    <p class="text-[10px] text-slate-500 mt-0.5">Telah diterima sistem</p>
                                </div>
                                <div id="step-2" class="p-3.5 rounded-xl border text-center transition">
                                    <i class="fa-solid fa-user-shield text-xl mb-1"></i>
                                    <h6 class="text-xs font-bold">2. Verifikasi Admin</h6>
                                    <p class="text-[10px] text-slate-500 mt-0.5" id="step-2-desc">Pemeriksaan keabsahan</p>
                                </div>
                                <div id="step-3" class="p-3.5 rounded-xl border text-center transition">
                                    <i class="fa-solid fa-calendar-days text-xl mb-1"></i>
                                    <h6 class="text-xs font-bold">3. Jadwal & Ambil</h6>
                                    <p class="text-[10px] text-slate-500 mt-0.5" id="step-3-desc">Pengambilan surat asli</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ======================================================== -->
            <!-- TAB 4: JADWAL & TIKET PENGAMBILAN                        -->
            <!-- ======================================================== -->
            <section id="tab-schedule" class="tab-content hidden space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">
                    <div class="flex items-center gap-3">
                        <div class="bg-polriBlue text-polriGold p-3 rounded-xl">
                            <i class="fa-solid fa-calendar-check text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-polriBlue">Penjadwalan Pengambilan Surat & Tiket Resmi</h3>
                            <p class="text-sm text-slate-500">Cek jadwal pengambilan surat kehilangan STNK Anda setelah diverifikasi petugas Satreskrim</p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 max-w-xl">
                        <input type="text" id="schedInput" placeholder="Masukkan Nomor Verifikasi (Contoh: STNK-2026-001)" class="flex-grow bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm uppercase focus:outline-none focus:border-polriBlue font-mono">
                        <button onclick="checkSchedule()" class="bg-polriBlue hover:bg-polriBlue-dark text-white font-bold px-6 py-3 rounded-xl shadow transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-ticket"></i> Lihat Jadwal & Tiket
                        </button>
                    </div>

                    <div id="scheduleResultArea" class="hidden border border-emerald-200 bg-emerald-50/50 rounded-2xl p-6 space-y-6">
                        <div class="flex items-center gap-3 text-emerald-800">
                            <i class="fa-solid fa-circle-check text-3xl text-emerald-600"></i>
                            <div>
                                <h4 class="font-bold text-base">Notifikasi: Berkas Anda Telah Diverifikasi Satreskrim!</h4>
                                <p class="text-xs text-slate-600">Silakan ambil surat kehilangan STNK fisik asli di Satreskrim Polresta Batang sesuai jadwal resmi berikut.</p>
                            </div>
                        </div>

                        <!-- Banner Peringatan Ambil Berkas Fisik Asli -->
                        <div class="bg-amber-50 border-2 border-amber-300 rounded-xl p-4 text-xs text-amber-950 flex items-start gap-3 shadow-sm">
                            <i class="fa-solid fa-triangle-exclamation text-amber-600 text-lg mt-0.5"></i>
                            <div>
                                <h5 class="font-bold text-amber-900 text-xs uppercase tracking-wide">Pemberitahuan Resmi Satreskrim Polresta Batang:</h5>
                                <p class="text-[11px] leading-relaxed text-amber-900 mt-1">
                                    <strong>Silahkan ambil berkas fisik asli di Satreskrim Polres Batang.</strong> Surat Tanda Lapor Kehilangan (SKTLK) resmi berkop dinas dengan tanda tangan basah dan cap stempel kepolisian hanya dapat dicetak oleh Petugas Satreskrim pada saat pemohon hadir di kantor.
                                </p>
                                <p class="text-[11px] text-amber-800 italic mt-0.5">
                                    *Catatan: Tiket dengan kode QR di bawah ini adalah <strong>Bukti Antrian & Verifikasi</strong>, bukan pengganti surat kehilangan sah Samsat. Mohon tidak mencetak surat dinas sendiri.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-white p-6 rounded-xl border border-emerald-200 shadow-sm items-center">
                            <div class="space-y-3 text-sm">
                                <div>
                                    <span class="text-xs text-slate-500 block">Nama Pemohon:</span>
                                    <strong id="sched-name" class="text-slate-800 text-base font-bold">-</strong>
                                </div>
                                <div>
                                    <span class="text-xs text-slate-500 block">Nomor Polisi Kendaraan:</span>
                                    <strong id="sched-nopol" class="text-polriBlue font-mono text-base font-bold">-</strong>
                                </div>
                                <div>
                                    <span class="text-xs text-slate-500 block">Jadwal Pengambilan Resmi:</span>
                                    <strong id="sched-datetime" class="text-emerald-700 font-bold text-base block mt-0.5">-</strong>
                                </div>
                                <div>
                                    <span class="text-xs text-slate-500 block">Lokasi Pelayanan Satreskrim Polresta Batang:</span>
                                    <span class="text-slate-700 text-xs leading-relaxed block mt-0.5">Gedung Satuan Reserse Kriminal, Jl. Gajah Mada No.200, Dracik Barat, Kec. Batang, Kab. Batang</span>
                                </div>
                            </div>
                            <div class="flex flex-col items-center justify-center bg-slate-50 p-6 rounded-xl border border-slate-200 shadow-inner text-center">
                                <div class="bg-white p-3 rounded-xl border-2 border-polriGold shadow-md mb-2 flex items-center justify-center min-w-[130px] min-h-[130px]" id="qrContainer">
                                    <div id="ticket-qrcode">
                                        <i class="fa-solid fa-qrcode text-6xl text-polriBlue"></i>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold text-slate-500 uppercase">TIKET PENGAMBILAN RESMI</span>
                                <span id="sched-ticket-code" class="text-sm font-mono font-extrabold text-polriBlue mt-0.5">-</span>
                                
                                <div class="mt-4 flex flex-col sm:flex-row gap-2 w-full justify-center">
                                    <a id="waConfirmBtn" href="#" target="_blank" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3.5 py-2 rounded-xl transition inline-flex items-center justify-center gap-1.5 shadow-sm">
                                        <i class="fa-brands fa-whatsapp"></i> Konfirmasi WA
                                    </a>
                                    <button type="button" onclick="window.print()" class="bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold px-3.5 py-2 rounded-xl transition inline-flex items-center justify-center gap-1 shadow-sm">
                                        <i class="fa-solid fa-print"></i> Cetak Tiket
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ======================================================== -->
            <!-- TAB 5: PENILAIAN PELAYANAN / IKM                         -->
            <!-- ======================================================== -->
            <section id="tab-feedback" class="tab-content hidden space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="bg-polriBlue text-polriGold p-3 rounded-xl">
                            <i class="fa-solid fa-star-half-stroke text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-polriBlue">Survei Indeks Kepuasan Masyarakat (IKM)</h3>
                            <p class="text-sm text-slate-500">Bantu kami meningkatkan mutu pelayanan penerbitan surat kehilangan di Satreskrim Polresta Batang</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <form id="feedbackForm" onsubmit="handleFeedback(event)" class="space-y-4 bg-slate-50 p-6 rounded-2xl border border-slate-200">
                            <h4 class="font-bold text-slate-800 text-sm mb-2"><i class="fa-solid fa-pen-to-square text-polriBlue mr-1"></i> Berikan Penilaian & Ulasan</h4>
                            
                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nama Masyarakat</label>
                                <input type="text" id="fb_name" value="<?= htmlspecialchars($isLoggedIn ? $userName : '') ?>" placeholder="Nama Pelapor / Pemohon" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Rating Pelayanan</label>
                                <div class="flex gap-2 text-2xl text-amber-400 cursor-pointer" id="ratingStars">
                                    <i class="fa-solid fa-star" onclick="setRating(1)"></i>
                                    <i class="fa-solid fa-star" onclick="setRating(2)"></i>
                                    <i class="fa-solid fa-star" onclick="setRating(3)"></i>
                                    <i class="fa-solid fa-star" onclick="setRating(4)"></i>
                                    <i class="fa-solid fa-star" onclick="setRating(5)"></i>
                                </div>
                                <input type="hidden" id="fb_rating" value="5">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Kritik & Saran <span class="text-red-500">*</span></label>
                                <textarea id="fb_comment" rows="3" required placeholder="Tuliskan pengalaman pelayanan di Satreskrim Polresta Batang..." class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue"></textarea>
                            </div>

                            <button type="submit" id="btnSubmitFeedback" class="w-full bg-polriBlue hover:bg-polriBlue-dark text-white font-bold py-3 rounded-xl shadow transition text-sm flex items-center justify-center gap-2">
                                <i class="fa-solid fa-paper-plane"></i> <span>Kirim Penilaian Pelayanan</span>
                            </button>
                        </form>

                        <div class="space-y-4">
                            <h4 class="font-bold text-slate-800 text-sm mb-2"><i class="fa-solid fa-comments text-polriBlue mr-1"></i> Ulasan & Testimoni Masyarakat</h4>
                            <div id="feedbackList" class="space-y-3 max-h-[350px] overflow-y-auto pr-1">
                                <?php if (empty($initialFeedbacks)): ?>
                                    <p class="text-slate-400 text-xs italic text-center py-4">Belum ada ulasan masyarakat. Jadilah yang pertama memberikan ulasan!</p>
                                <?php else: ?>
                                    <?php foreach ($initialFeedbacks as $fb): ?>
                                        <div class="bg-slate-50 border border-slate-200 p-4 rounded-xl space-y-2">
                                            <div class="flex justify-between items-center">
                                                <strong class="text-xs font-bold text-slate-800"><?= htmlspecialchars($fb['nama']) ?></strong>
                                                <div class="text-amber-400 text-xs">
                                                    <?php for ($s = 0; $s < (int)$fb['rating']; $s++): ?>
                                                        <i class="fa-solid fa-star"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <p class="text-xs text-slate-600 leading-relaxed">"<?= htmlspecialchars($fb['komentar']) ?>"</p>
                                            <span class="text-[10px] text-slate-400 block text-right"><?= date('d/m/Y H:i', strtotime($fb['created_at'])) ?> WIB</span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ======================================================== -->
            <!-- TAB 6: QR CODE APLIKASI WEB                              -->
            <!-- ======================================================== -->
            <section id="tab-qrcode" class="tab-content hidden space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 max-w-xl mx-auto text-center space-y-6">
                    <div class="inline-block bg-polriBlue text-polriGold p-3.5 rounded-2xl shadow-md">
                        <i class="fa-solid fa-qrcode text-3xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-extrabold text-polriBlue">QR Code Akses Aplikasi Web</h3>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">Pindai kode QR resmi di bawah ini menggunakan kamera HP untuk langsung membuka Sistem Pelayanan Satreskrim Polresta Batang.</p>
                    </div>

                    <!-- Frame QR Code Asli -->
                    <div class="bg-gradient-to-b from-slate-50 to-blue-50/50 border-2 border-dashed border-polriBlue/30 p-8 rounded-3xl flex flex-col items-center justify-center space-y-4 shadow-inner">
                        <div class="bg-white p-4 rounded-2xl shadow-xl border-4 border-polriGold flex flex-col items-center justify-center">
                            <div id="portal-qrcode" class="flex items-center justify-center"></div>
                        </div>
                        
                        <div class="space-y-1 text-center">
                            <span id="portal-domain-badge" class="text-xs font-mono font-extrabold text-polriBlue bg-white px-4 py-1.5 rounded-full border border-blue-200 shadow-sm inline-block uppercase tracking-wider">
                                SIPELITAREKSRIMPOLESTABATANG.COM
                            </span>
                            <p class="text-[11px] text-slate-500 font-medium">Bisa langsung dipindai dari kamera HP atau aplikasi QR Scanner</p>
                        </div>
                    </div>

                    <!-- Tombol Aksi QR -->
                    <div class="flex flex-col sm:flex-row gap-3 justify-center pt-2">
                        <button type="button" onclick="downloadPortalQr()" class="bg-polriBlue hover:bg-polriBlue-dark text-white font-bold px-5 py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-2 shadow">
                            <i class="fa-solid fa-download"></i> Unduh Gambar QR Code
                        </button>
                        <button type="button" onclick="copyPortalLink()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold px-5 py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-2 border border-slate-300">
                            <i class="fa-solid fa-copy"></i> Salin Link Website
                        </button>
                    </div>

                    <p class="text-xs text-slate-500 leading-relaxed">
                        Anda dapat mengunduh dan mencetak QR Code ini untuk banner/standing banner loket Satreskrim Polresta Batang, atau membagikannya ke media sosial dan grup warga agar masyarakat mudah mengakses layanan.
                    </p>
                </div>
            </section>
        </div>

    </main>

    <!-- Footer Resmi -->
    <footer class="bg-polriBlue-dark text-slate-400 border-t border-slate-800 text-xs py-6 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
            <div>
                <p class="font-bold text-white uppercase tracking-wider">Satuan Reserse Kriminal - Polresta Batang</p>
                <p class="text-slate-400 mt-0.5">Jl. Gajah Mada No.200, Dracik Barat, Proyonanggan Sel., Kec. Batang, Kab. Batang, Jawa Tengah 51211</p>
            </div>
            <div class="text-slate-400">
                &copy; 2026 Polri Presisi. All Rights Reserved.
            </div>
        </div>
    </footer>

    <!-- Custom Modal / PopUp -->
    <div id="customModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 text-center space-y-4 shadow-2xl border border-slate-200">
            <div id="modalIcon" class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-2xl">
                <i class="fa-solid fa-check"></i>
            </div>
            <h3 id="modalTitle" class="text-lg font-bold text-slate-800">Berhasil!</h3>
            <div id="modalDesc" class="text-xs text-slate-600 leading-relaxed">-</div>
            <button onclick="closeModal()" class="w-full bg-polriBlue text-white font-bold py-2.5 rounded-xl text-sm transition hover:bg-polriBlue-dark">
                Tutup & Lanjutkan
            </button>
        </div>
    </div>

    <!-- Modal Upload Ulang Dokumen Perbaikan -->
    <div id="reuploadModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden overflow-y-auto p-3 sm:p-6 flex items-center justify-center">
        <div class="bg-white rounded-2xl max-w-lg w-full max-h-[92vh] flex flex-col shadow-2xl border border-slate-200 my-auto overflow-hidden">
            <!-- Header Modal -->
            <div class="flex items-center justify-between p-5 pb-3 border-b border-slate-200 bg-white flex-shrink-0">
                <div class="flex items-center gap-2">
                    <div class="bg-rose-100 text-rose-700 p-2 rounded-lg text-sm">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                    <h3 class="text-base font-bold text-polriBlue">Unggah Ulang Dokumen Perbaikan</h3>
                </div>
                <button type="button" onclick="closeReuploadModal()" class="text-slate-400 hover:text-slate-600 text-lg p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Body Modal (Scrollable) -->
            <form id="reuploadForm" onsubmit="handleReuploadSubmit(event)" class="flex flex-col flex-grow overflow-hidden">
                <div class="p-5 overflow-y-auto space-y-3.5 flex-grow">
                    <input type="hidden" id="reupload_code" name="reupload_code">
                    <input type="hidden" name="action" value="reupload">

                    <div class="bg-blue-50 border border-blue-200 p-3 rounded-xl text-xs space-y-1">
                        <p class="text-slate-600">Nomor Verifikasi: <strong id="reupload_code_badge" class="font-mono text-polriBlue text-sm">-</strong> <span id="reupload_layanan_badge" class="ml-1 text-[10px] font-bold px-2 py-0.5 rounded bg-white border border-blue-200 text-polriBlue"></span></p>
                        <p class="text-slate-500 text-[11px]">Pilih dan unggah hanya file dokumen yang perlu diperbaiki (Format: JPG, PNG, atau PDF, maks. 3MB). File lain yang sudah sesuai tidak perlu diubah.</p>
                    </div>

                    <div id="reupload_fields_container" class="space-y-3">
                        <p class="text-xs text-slate-400 italic text-center py-4">Memuat daftar dokumen layanan...</p>
                    </div>
                </div>

                <!-- Footer Modal -->
                <div class="flex gap-2 p-4 sm:p-5 pt-3 border-t border-slate-200 bg-slate-50 flex-shrink-0">
                    <button type="button" onclick="closeReuploadModal()" class="flex-1 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold py-2.5 rounded-xl text-xs transition">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitReupload" class="flex-1 bg-rose-600 hover:bg-rose-700 text-white font-bold py-2.5 rounded-xl text-xs transition flex items-center justify-center gap-1 shadow">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Kirim Dokumen Perbaikan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- JavaScript Dinamis & AJAX Integrasi -->
    <script>
        // Single Source of Truth Persyaratan Dokumen langsung dari PHP (koneksi.php)
        const MASTER_PERSYARATAN = {
            'STNK': <?= json_encode(getPersyaratanLayanan('STNK'), JSON_UNESCAPED_UNICODE) ?>,
            'BPKB': <?= json_encode(getPersyaratanLayanan('BPKB'), JSON_UNESCAPED_UNICODE) ?>,
            'SERTIFIKAT_TANAH': <?= json_encode(getPersyaratanLayanan('SERTIFIKAT_TANAH'), JSON_UNESCAPED_UNICODE) ?>
        };

        function getSelectedJenisLayanan() {
            const checked = document.querySelector('input[name="jenis_layanan"]:checked');
            return checked ? checked.value : 'STNK';
        }

        function computeEffectiveDocs(jenis) {
            const baseList = MASTER_PERSYARATAN[jenis] || MASTER_PERSYARATAN['STNK'];
            const tipePemohon = document.getElementById('sub_tipe_pemohon')?.value || 'PERORANGAN';
            const isDiwakilkan = Boolean(document.getElementById('sub_is_diwakilkan')?.checked);
            const isAhliWaris = Boolean(document.getElementById('sub_is_ahli_waris')?.checked);

            return baseList.map(doc => {
                let wajib = Boolean(doc.wajib);
                let visible = true;
                if (doc.bersyarat === 'badan_usaha') {
                    wajib = (tipePemohon === 'BADAN_USAHA' || tipePemohon === 'INSTANSI');
                    visible = wajib;
                } else if (doc.bersyarat === 'diwakilkan') {
                    wajib = isDiwakilkan;
                    visible = isDiwakilkan;
                } else if (doc.bersyarat === 'ahli_waris') {
                    wajib = isAhliWaris;
                    visible = isAhliWaris;
                }
                return Object.assign({}, doc, { wajib, visible });
            });
        }

        function renderDynamicUploadFields() {
            const container = document.getElementById('dynamic-upload-container');
            if (!container) return;
            const jenis = getSelectedJenisLayanan();
            const docs = computeEffectiveDocs(jenis);

            const accentBtn = jenis === 'BPKB'
                ? 'file:bg-amber-600'
                : (jenis === 'SERTIFIKAT_TANAH' ? 'file:bg-emerald-600' : 'file:bg-polriBlue');

            container.innerHTML = '';
            let visibleIndex = 0;
            docs.forEach(doc => {
                if (!doc.visible) return;
                visibleIndex++;
                const badge = doc.wajib
                    ? `<span class="ml-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-bold uppercase">Wajib</span>`
                    : `<span class="ml-1 px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 text-[9px] font-semibold uppercase">Opsional</span>`;

                container.insertAdjacentHTML('beforeend', `
                    <div class="bg-slate-50 p-3 rounded-xl border ${doc.wajib ? 'border-slate-300' : 'border-slate-200'} space-y-1.5">
                        <label class="block text-[11px] font-bold text-slate-700 leading-snug">
                            ${visibleIndex}. ${escapeHtml(doc.label)} ${badge}
                        </label>
                        <p class="text-[10px] text-slate-500 leading-tight">${escapeHtml(doc.desc || '')}</p>
                        <input type="file" name="${escapeHtml(doc.id)}" ${doc.wajib ? 'required' : ''} accept=".jpg,.jpeg,.png,.pdf"
                            class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold ${accentBtn} file:text-white cursor-pointer">
                    </div>
                `);
            });
        }

        // Switch Pilihan Layanan Publik & Persyaratan
        function selectServicePublic(jenis) {
            switchTab('requirements');
            showReqTab(jenis);
            const rad = document.querySelector(`input[name="jenis_layanan"][value="${jenis}"]`);
            if (rad) {
                rad.checked = true;
                handleServiceChange(jenis);
            }
        }

        function showReqTab(jenis) {
            ['stnk', 'bpkb', 'tanah'].forEach(k => {
                const el = document.getElementById('req-content-' + k);
                const btn = document.getElementById('btn-req-' + k);
                if (el) el.classList.add('hidden');
                if (btn) {
                    btn.className = 'px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 bg-slate-100 text-slate-700 hover:bg-slate-200';
                }
            });

            if (jenis === 'STNK') {
                document.getElementById('req-content-stnk')?.classList.remove('hidden');
                const btn = document.getElementById('btn-req-stnk');
                if (btn) btn.className = 'px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 bg-polriBlue text-white shadow-sm';
            } else if (jenis === 'BPKB') {
                document.getElementById('req-content-bpkb')?.classList.remove('hidden');
                const btn = document.getElementById('btn-req-bpkb');
                if (btn) btn.className = 'px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 bg-amber-500 text-slate-950 shadow-sm';
            } else if (jenis === 'SERTIFIKAT_TANAH') {
                document.getElementById('req-content-tanah')?.classList.remove('hidden');
                const btn = document.getElementById('btn-req-tanah');
                if (btn) btn.className = 'px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 bg-emerald-600 text-white shadow-sm';
            }
        }

        function handleServiceChange(jenis) {
            document.querySelectorAll('.service-radio-card').forEach(card => {
                card.classList.remove('border-2', 'border-polriBlue', 'border-amber-500', 'border-emerald-600', 'shadow-sm');
                card.classList.add('border', 'border-slate-200');
            });
            const activeCard = document.getElementById('card_layanan_' + jenis);
            if (activeCard) {
                activeCard.classList.remove('border', 'border-slate-200');
                if (jenis === 'STNK') activeCard.classList.add('border-2', 'border-polriBlue', 'shadow-sm');
                if (jenis === 'BPKB') activeCard.classList.add('border-2', 'border-amber-500', 'shadow-sm');
                if (jenis === 'SERTIFIKAT_TANAH') activeCard.classList.add('border-2', 'border-emerald-600', 'shadow-sm');
            }

            const secRanmor = document.getElementById('section-ranmor');
            const secTanah  = document.getElementById('section-tanah');
            const secKondisi = document.getElementById('section-kondisi-pemohon');
            const wrapTipe  = document.getElementById('cond-tipe-pemohon-wrap');
            const wrapWakil = document.getElementById('cond-diwakilkan-wrap');
            const wrapWaris = document.getElementById('cond-ahli-waris-wrap');
            const bpkbNote  = document.getElementById('bpkb-process-doc-note');

            if (jenis === 'SERTIFIKAT_TANAH') {
                if (secRanmor) secRanmor.classList.add('hidden');
                if (secTanah)  secTanah.classList.remove('hidden');
                if (secKondisi) secKondisi.classList.remove('hidden');
                if (wrapTipe)  wrapTipe.classList.add('hidden');
                if (wrapWakil) wrapWakil.classList.remove('hidden');
                if (wrapWaris) wrapWaris.classList.remove('hidden');
                if (bpkbNote)  bpkbNote.classList.add('hidden');

                if (document.getElementById('sub_nopol')) document.getElementById('sub_nopol').required = false;
                if (document.getElementById('sub_brand')) document.getElementById('sub_brand').required = false;
                if (document.getElementById('sub_nomor_sertifikat')) document.getElementById('sub_nomor_sertifikat').required = true;
                if (document.getElementById('sub_atas_nama_hak')) document.getElementById('sub_atas_nama_hak').required = true;
                if (document.getElementById('sub_lokasi_tanah')) document.getElementById('sub_lokasi_tanah').required = true;
            } else if (jenis === 'BPKB') {
                if (secRanmor) secRanmor.classList.remove('hidden');
                if (secTanah)  secTanah.classList.add('hidden');
                if (secKondisi) secKondisi.classList.remove('hidden');
                if (wrapTipe)  wrapTipe.classList.remove('hidden');
                if (wrapWakil) wrapWakil.classList.remove('hidden');
                if (wrapWaris) wrapWaris.classList.add('hidden');
                if (bpkbNote)  bpkbNote.classList.remove('hidden');

                if (document.getElementById('sub_nopol')) document.getElementById('sub_nopol').required = true;
                if (document.getElementById('sub_brand')) document.getElementById('sub_brand').required = true;
                if (document.getElementById('sub_nomor_sertifikat')) document.getElementById('sub_nomor_sertifikat').required = false;
                if (document.getElementById('sub_atas_nama_hak')) document.getElementById('sub_atas_nama_hak').required = false;
                if (document.getElementById('sub_lokasi_tanah')) document.getElementById('sub_lokasi_tanah').required = false;
            } else {
                if (secRanmor) secRanmor.classList.remove('hidden');
                if (secTanah)  secTanah.classList.add('hidden');
                if (secKondisi) secKondisi.classList.add('hidden');
                if (wrapTipe)  wrapTipe.classList.add('hidden');
                if (wrapWakil) wrapWakil.classList.add('hidden');
                if (wrapWaris) wrapWaris.classList.add('hidden');
                if (bpkbNote)  bpkbNote.classList.add('hidden');

                if (document.getElementById('sub_nopol')) document.getElementById('sub_nopol').required = true;
                if (document.getElementById('sub_brand')) document.getElementById('sub_brand').required = true;
                if (document.getElementById('sub_nomor_sertifikat')) document.getElementById('sub_nomor_sertifikat').required = false;
                if (document.getElementById('sub_atas_nama_hak')) document.getElementById('sub_atas_nama_hak').required = false;
                if (document.getElementById('sub_lokasi_tanah')) document.getElementById('sub_lokasi_tanah').required = false;
            }

            renderDynamicUploadFields();
        }

        // Switch Tab Public
        function switchTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('bg-polriGold', 'text-polriBlue-dark');
                btn.classList.add('hover:bg-blue-900/60', 'text-slate-200');
            });

            const targetTab = document.getElementById('tab-' + tabId);
            if (targetTab) {
                targetTab.classList.remove('hidden');
            }

            const activeBtn = document.getElementById('nav-' + tabId);
            if (activeBtn) {
                activeBtn.classList.remove('hover:bg-blue-900/60', 'text-slate-200');
                activeBtn.classList.add('bg-polriGold', 'text-polriBlue-dark');
            }
            if (tabId === 'qrcode') {
                initPortalQr();
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // Checklist Dokumen Interaktif (B)
        document.querySelectorAll('.req-check').forEach(chk => {
            chk.addEventListener('change', () => {
                let checkedCount = document.querySelectorAll('.req-check:checked').length;
                let percent = (checkedCount / 4) * 100;
                document.getElementById('checklist-progress').style.width = percent + '%';
                document.getElementById('checklist-status-text').innerText = `${checkedCount} dari 4 dokumen telah dilengkapi.`;
            });
        });

        // Handle Pengajuan Berkas (C) via AJAX ke proses_pengajuan.php
        function handleSubmission(e) {
            e.preventDefault();

            const btn = document.getElementById('btnSubmitPengajuan');
            const originalBtnHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses Permohonan...';

            const formData = new FormData(document.getElementById('submissionForm'));
            formData.append('is_ajax', '1');

            fetch('proses_pengajuan.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = originalBtnHtml;

                if (res.success) {
                    const code = res.data.nomor_verifikasi;
                    showModal(
                        'Permohonan Berhasil Terkirim!',
                        `Permohonan Anda telah resmi terdaftar di Sistem Pelayanan Satreskrim Polresta Batang.<br><br>Nomor Verifikasi Anda:<br><strong class="text-polriBlue text-base font-mono bg-blue-50 px-3 py-1 rounded-lg border border-blue-200">${code}</strong><br><br><div class="bg-amber-50 border border-amber-300 rounded-lg p-2.5 text-xs text-amber-900 text-left font-semibold"><i class="fa-solid fa-circle-exclamation text-amber-600 mr-1"></i> <strong>Silahkan ambil berkas fisik asli di Satreskrim Polres Batang</strong> setelah berkas diverifikasi.<br><span class="font-normal text-[11px] text-amber-800">Surat kehilangan resmi berkop dinas dan stempel basah akan langsung dicetak oleh petugas Satreskrim saat Anda hadir. Masyarakat tidak dapat mencetak dokumen dinas sendiri secara online demi mencegah pemalsuan surat.</span></div>`
                    );

                    document.getElementById('submissionForm').reset();
                    handleServiceChange('STNK');
                    document.getElementById('trackInput').value = code;
                    trackStatusByCode(code);
                } else {
                    showModal('Gagal Mengajukan', res.message || 'Terjadi kendala saat memproses berkas.', false);
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalBtnHtml;
                showModal('Kendala Jaringan', 'Gagal menghubungi server pelayanan. Silakan periksa koneksi Anda.', false);
            });
        }

        // Lacak Status (C) via AJAX
        function trackStatus() {
            const code = document.getElementById('trackInput').value.trim().toUpperCase();
            if (!code) {
                showModal('Peringatan', 'Masukkan Nomor Verifikasi terlebih dahulu.', false);
                return;
            }
            trackStatusByCode(code);
        }

        function loadSampleTrack(code) {
            document.getElementById('trackInput').value = code;
            trackStatusByCode(code);
        }

        function trackStatusByCode(code) {
            const container = document.getElementById('trackResultContainer');

            fetch(`api.php?action=track_status&code=${encodeURIComponent(code)}`)
            .then(res => res.json())
            .then(res => {
                container.classList.remove('hidden');

                if (!res.success) {
                    document.getElementById('res-code').innerText = code;
                    document.getElementById('res-date').innerText = '';
                    document.getElementById('res-status-badge').className = 'mt-1 px-3.5 py-1.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 bg-red-100 text-red-700 border-red-300 border';
                    document.getElementById('res-status-badge').innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> NOMOR TIDAK DITEMUKAN';
                    document.getElementById('res-name').innerText = '-';
                    document.getElementById('res-nik').innerText = 'NIK: -';
                    document.getElementById('res-nopol').innerText = '-';
                    document.getElementById('res-brand').innerText = '-';
                    document.getElementById('res-polsek').innerText = '-';
                    document.getElementById('res-perbaikan-box').classList.add('hidden');
                    document.getElementById('res-bap-box')?.classList.add('hidden');
                    document.getElementById('res-jadwal-box').classList.add('hidden');

                    document.getElementById('step-1').className = 'p-3.5 rounded-xl border text-center bg-slate-100 text-slate-400 border-slate-200';
                    document.getElementById('step-2').className = 'p-3.5 rounded-xl border text-center bg-slate-100 text-slate-400 border-slate-200';
                    document.getElementById('step-3').className = 'p-3.5 rounded-xl border text-center bg-slate-100 text-slate-400 border-slate-200';
                    return;
                }

                const data = res.data;
                window.currentTrackData = data;
                const isTanah = (data.jenis_layanan === 'SERTIFIKAT_TANAH');

                document.getElementById('res-code').innerText = data.nomor_verifikasi;
                document.getElementById('res-date').innerText = `Layanan: ${data.jenis_layanan} • Diajukan: ${data.created_at}`;
                document.getElementById('res-name').innerText = data.nama;
                document.getElementById('res-nik').innerText = 'NIK: ' + data.nik;
                const objLabel = document.getElementById('res-obj-label');
                if (objLabel) objLabel.innerText = isTanah ? 'Obyek Sertifikat Tanah' : 'Kendaraan & Nopol';
                document.getElementById('res-nopol').innerText = isTanah ? (data.nomor_sertifikat || '-') : (data.nopol || '-');
                document.getElementById('res-brand').innerText = isTanah ? (data.lokasi_tanah || '-') : (data.merek || '-');
                document.getElementById('res-polsek').innerText = data.polsek;

                const badge = document.getElementById('res-status-badge');
                const s1 = document.getElementById('step-1');
                const s2 = document.getElementById('step-2');
                const s3 = document.getElementById('step-3');
                const s2Desc = document.getElementById('step-2-desc');
                const s3Desc = document.getElementById('step-3-desc');
                const perbaikanBox = document.getElementById('res-perbaikan-box');
                const bapBox = document.getElementById('res-bap-box');
                const jadwalBox = document.getElementById('res-jadwal-box');

                if (bapBox) bapBox.classList.add('hidden');

                if (data.status === 'Menunggu Verifikasi') {
                    badge.className = 'mt-1 px-3.5 py-1.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 bg-amber-100 text-amber-800 border-amber-300 border';
                    badge.innerHTML = '<i class="fa-solid fa-clock-rotate-left"></i> MENUNGGU VERIFIKASI (PENDING)';

                    s1.className = 'p-3.5 rounded-xl border text-center bg-emerald-50 text-emerald-700 border-emerald-300 font-semibold';
                    s2.className = 'p-3.5 rounded-xl border text-center bg-amber-50 text-amber-700 border-amber-300 animate-pulse font-bold';
                    s2Desc.innerText = 'Dalam Antrian Pemeriksaan';
                    s3.className = 'p-3.5 rounded-xl border text-center bg-slate-100 text-slate-400 border-slate-200';
                    s3Desc.innerText = 'Belum Dijadwalkan';

                    perbaikanBox.classList.add('hidden');
                    jadwalBox.classList.add('hidden');

                } else if (data.status === 'Perlu Perbaikan') {
                    badge.className = 'mt-1 px-3.5 py-1.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 bg-rose-100 text-rose-800 border-rose-300 border';
                    badge.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> PERLU PERBAIKAN BERKAS';

                    s1.className = 'p-3.5 rounded-xl border text-center bg-emerald-50 text-emerald-700 border-emerald-300 font-semibold';
                    s2.className = 'p-3.5 rounded-xl border text-center bg-rose-50 text-rose-700 border-rose-300 font-bold';
                    s2Desc.innerText = 'Ada Dokumen Salah/Kurang';
                    s3.className = 'p-3.5 rounded-xl border text-center bg-slate-100 text-slate-400 border-slate-200';
                    s3Desc.innerText = 'Menunggu Perbaikan';

                    perbaikanBox.classList.remove('hidden');
                    document.getElementById('res-catatan-text').innerText = data.catatan_perbaikan || 'Ada dokumen yang kurang lengkap atau salah. Silakan unggah ulang dokumen yang diminta.';

                    // Render status dokumen dinamis dari server (Single Source of Truth)
                    const docsList = Array.isArray(data.persyaratan) ? data.persyaratan : [];
                    let docsHtml = '';
                    docsList.forEach((doc, idx) => {
                        if (!doc.wajib && !doc.uploaded) return;
                        if (doc.valid) {
                            docsHtml += `
                                <div class="flex items-center gap-2 p-2 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-medium">
                                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                    <span>${idx + 1}. ${escapeHtml(doc.label)}: <strong>Sesuai / Valid</strong></span>
                                </div>
                            `;
                        } else {
                            docsHtml += `
                                <div class="flex items-center gap-2 p-2 rounded-lg bg-rose-50 text-rose-800 border border-rose-200 font-medium">
                                    <i class="fa-solid fa-circle-xmark text-rose-600"></i>
                                    <span>${idx + 1}. ${escapeHtml(doc.label)}: <strong class="text-rose-700">Perlu Diperbaiki</strong></span>
                                </div>
                            `;
                        }
                    });
                    document.getElementById('res-docs-checklist').innerHTML = docsHtml;

                    const btnReup = document.getElementById('btnOpenReuploadFromTrack');
                    const noticeReup = document.getElementById('reuploadLoginNotice');
                    if (btnReup && noticeReup) {
                        if (data.can_reupload) {
                            btnReup.classList.remove('hidden');
                            noticeReup.classList.add('hidden');
                        } else {
                            btnReup.classList.add('hidden');
                            noticeReup.classList.remove('hidden');
                        }
                    }

                    window.currentTrackCode = data.nomor_verifikasi;
                    jadwalBox.classList.add('hidden');

                } else if (data.status === 'Terverifikasi / Siap BAP') {
                    badge.className = 'mt-1 px-3.5 py-1.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 bg-indigo-100 text-indigo-800 border-indigo-300 border';
                    badge.innerHTML = '<i class="fa-solid fa-calendar-check"></i> TERVERIFIKASI / SIAP BAP';

                    s1.className = 'p-3.5 rounded-xl border text-center bg-emerald-50 text-emerald-700 border-emerald-300';
                    s2.className = 'p-3.5 rounded-xl border text-center bg-emerald-50 text-emerald-700 border-emerald-300 font-semibold';
                    s2Desc.innerText = 'Berkas Lengkap & Sah';
                    s3.className = 'p-3.5 rounded-xl border text-center bg-indigo-50 text-indigo-800 border-indigo-300 font-bold';
                    s3Desc.innerText = 'Jadwal BAP Ditetapkan';

                    perbaikanBox.classList.add('hidden');
                    jadwalBox.classList.add('hidden');
                    if (bapBox) {
                        bapBox.classList.remove('hidden');
                        document.getElementById('res-bap-datetime').innerText = data.jadwal_bap_formatted || data.jadwal_bap || 'Menunggu konfirmasi petugas';
                        document.getElementById('res-bap-ruang').innerText = data.ruang_bap || 'Ruang Pemeriksaan Satreskrim Polresta Batang';
                        document.getElementById('res-bap-tiket').innerText = data.nomor_tiket || '-';
                    }

                } else { // Diverifikasi/Selesai atau Selesai
                    badge.className = 'mt-1 px-3.5 py-1.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5 bg-emerald-100 text-emerald-800 border-emerald-300 border';
                    badge.innerHTML = data.is_bap_service
                        ? '<i class="fa-solid fa-circle-check"></i> BAP SELESAI / DITERBITKAN'
                        : '<i class="fa-solid fa-circle-check"></i> DIVERIFIKASI / SIAP DIAMBIL';

                    s1.className = 'p-3.5 rounded-xl border text-center bg-emerald-50 text-emerald-700 border-emerald-300';
                    s2.className = 'p-3.5 rounded-xl border text-center bg-emerald-50 text-emerald-700 border-emerald-300 font-semibold';
                    s2Desc.innerText = 'Berkas Sah & Valid';
                    s3.className = 'p-3.5 rounded-xl border text-center bg-emerald-50 text-emerald-700 border-emerald-300 font-bold';
                    s3Desc.innerText = data.is_bap_service ? 'BAP Selesai Dicetak Petugas' : 'Jadwal & Tiket Siap';

                    perbaikanBox.classList.add('hidden');
                    jadwalBox.classList.remove('hidden');
                    const titleEl = document.getElementById('res-jadwal-title');
                    if (titleEl) {
                        titleEl.innerText = data.is_bap_service
                            ? 'Pemeriksaan BAP Selesai & Dokumen Resmi Diterbitkan!'
                            : 'Surat Telah Diverifikasi & Siap Diterbitkan!';
                    }
                    document.getElementById('res-jadwal-text').innerText = data.is_bap_service
                        ? `Nomor BAP: ${data.nomor_bap || '-'} | Jadwal Pemeriksaan: ${data.jadwal_bap_formatted || data.jadwal_pengambilan || 'Selesai di Satreskrim Polresta Batang'}`
                        : (data.jadwal_pengambilan ? `Jadwal: ${data.jadwal_pengambilan} (Tiket: ${data.nomor_tiket})` : 'Surat sudah diverifikasi dan dapat diambil di Satreskrim Polresta Batang.');
                }
            })
            .catch(() => {
                showModal('Kesalahan', 'Gagal memuat status dari server.', false);
            });
        }

        function goToScheduleFromTrack() {
            const code = document.getElementById('res-code').innerText;
            document.getElementById('schedInput').value = code;
            switchTab('schedule');
            checkSchedule();
        }

        // Jadwal Otomatis (D) via AJAX
        function checkSchedule() {
            const code = document.getElementById('schedInput').value.trim().toUpperCase();
            const area = document.getElementById('scheduleResultArea');

            if (!code) {
                showModal('Peringatan', 'Masukkan nomor verifikasi terlebih dahulu.', false);
                return;
            }

            fetch(`api.php?action=check_schedule&code=${encodeURIComponent(code)}`)
            .then(res => res.json())
            .then(res => {
                if (!res.success) {
                    area.classList.add('hidden');
                    if (res.status_type === 'PENDING') {
                        showModal('Masih Menunggu Verifikasi', res.message, false);
                    } else if (res.status_type === 'PERLU_PERBAIKAN') {
                        showModal('Perlu Perbaikan Dokumen', res.message, false);
                    } else {
                        showModal('Data Tidak Ditemukan', res.message, false);
                    }
                    return;
                }

                const data = res.data;
                document.getElementById('sched-name').innerText = data.nama;
                document.getElementById('sched-nopol').innerText = data.nopol;
                document.getElementById('sched-datetime').innerText = data.jadwal;
                document.getElementById('sched-ticket-code').innerText = data.nomor_tiket;

                // Render Dynamic Ticket QR Code (Scan untuk verifikasi tiket fisik)
                const ticketQr = document.getElementById('ticket-qrcode');
                if (ticketQr) {
                    ticketQr.innerHTML = '';
                    const verifyUrl = `${window.location.origin}${window.location.pathname}?tab=submission&code=${encodeURIComponent(code)}`;
                    if (typeof QRCode !== 'undefined') {
                        new QRCode(ticketQr, {
                            text: verifyUrl,
                            width: 120,
                            height: 120,
                            colorDark : "#002855",
                            colorLight : "#ffffff",
                            correctLevel : QRCode.CorrectLevel.M
                        });
                    } else {
                        ticketQr.innerHTML = `<img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=${encodeURIComponent(verifyUrl)}" alt="Tiket QR" class="w-28 h-28 mx-auto">`;
                    }
                }

                const waMsg = `Halo Admin Satreskrim Polresta Batang, saya ${data.nama} dengan Nomor Verifikasi ${code} (Nopol: ${data.nopol}, Tiket: ${data.nomor_tiket}) ingin mengonfirmasi jadwal pengambilan surat kehilangan STNK.`;
                document.getElementById('waConfirmBtn').href = `https://wa.me/6285784272543?text=${encodeURIComponent(waMsg)}`;

                area.classList.remove('hidden');
            })
            .catch(() => {
                showModal('Kesalahan', 'Gagal memeriksa jadwal.', false);
            });
        }

        // Penilaian / Feedback (E)
        function setRating(score) {
            document.getElementById('fb_rating').value = score;
            const stars = document.querySelectorAll('#ratingStars i');
            stars.forEach((star, index) => {
                if (index < score) {
                    star.className = 'fa-solid fa-star text-amber-400';
                } else {
                    star.className = 'fa-solid fa-star text-slate-300';
                }
            });
        }

        function handleFeedback(e) {
            e.preventDefault();
            const name = document.getElementById('fb_name').value || 'Masyarakat Umum';
            const rating = document.getElementById('fb_rating').value;
            const comment = document.getElementById('fb_comment').value;

            const btn = document.getElementById('btnSubmitFeedback');
            btn.disabled = true;

            const formData = new FormData();
            formData.append('action', 'submit_feedback');
            formData.append('feedback_nama', name);
            formData.append('feedback_rating', rating);
            formData.append('feedback_komentar', comment);

            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                if (res.success) {
                    let starHtml = '';
                    for (let i = 0; i < 5; i++) {
                        starHtml += `<i class="fa-solid fa-star ${i < rating ? 'text-amber-400' : 'text-slate-300'}"></i>`;
                    }

                    const list = document.getElementById('feedbackList');
                    list.insertAdjacentHTML('afterbegin', `
                        <div class="bg-slate-50 border border-slate-200 p-4 rounded-xl space-y-2 animate-pulse">
                            <div class="flex justify-between items-center">
                                <strong class="text-xs font-bold text-slate-800">${escapeHtml(name)}</strong>
                                <div class="text-xs">${starHtml}</div>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">"${escapeHtml(comment)}"</p>
                            <span class="text-[10px] text-slate-400 block text-right">Baru saja</span>
                        </div>
                    `);

                    document.getElementById('fb_comment').value = '';
                    setRating(5);
                    showModal('Terima Kasih!', 'Ulasan dan penilaian IKM Anda telah berhasil disimpan ke database Satreskrim Polresta Batang.');
                } else {
                    showModal('Gagal Mengirim', res.message, false);
                }
            })
            .catch(() => {
                btn.disabled = false;
                showModal('Kesalahan', 'Gagal mengirim ulasan ke database.', false);
            });
        }

        // Modal Helper
        function showModal(title, desc, isSuccess = true) {
            document.getElementById('modalTitle').innerText = title;
            document.getElementById('modalDesc').innerHTML = desc;
            const icon = document.getElementById('modalIcon');
            if (isSuccess) {
                icon.className = 'w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-2xl';
                icon.innerHTML = '<i class="fa-solid fa-check"></i>';
            } else {
                icon.className = 'w-16 h-16 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto text-2xl';
                icon.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i>';
            }
            document.getElementById('customModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('customModal').classList.add('hidden');
        }

        // Reupload Modal Handlers (Dinamis sesuai jenis layanan & kondisi pemohon dari server)
        function openReuploadModal() {
            const code = window.currentTrackCode || document.getElementById('res-code').innerText;
            openReuploadModalWithCode(code);
        }

        function renderReuploadFieldsFromData(data) {
            const container = document.getElementById('reupload_fields_container');
            const badgeLayanan = document.getElementById('reupload_layanan_badge');
            if (badgeLayanan) badgeLayanan.innerText = data.jenis_layanan || 'STNK';
            if (!container) return;

            const docs = Array.isArray(data.persyaratan) ? data.persyaratan : [];
            if (!docs.length) {
                container.innerHTML = '<p class="text-xs text-rose-600">Daftar dokumen layanan tidak ditemukan.</p>';
                return;
            }

            let html = '';
            docs.forEach((doc, idx) => {
                if (!doc.wajib && !doc.uploaded) return;
                const statusBadge = doc.valid
                    ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">Sudah Valid</span>'
                    : '<span class="ml-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">Perlu Perbaikan</span>';
                html += `
                    <div class="bg-slate-50 p-3 rounded-xl border ${doc.valid ? 'border-slate-200' : 'border-rose-300 bg-rose-50/40'} text-xs">
                        <label class="block font-bold text-slate-700 mb-1">${idx + 1}. ${escapeHtml(doc.label)} ${statusBadge}</label>
                        <input type="file" name="${escapeHtml(doc.id)}" accept=".jpg,.jpeg,.png,.pdf"
                            class="w-full text-xs text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-polriBlue file:text-white cursor-pointer">
                    </div>
                `;
            });
            container.innerHTML = html;
        }

        function openReuploadModalWithCode(code) {
            window.currentTrackCode = code;
            document.getElementById('reupload_code').value = code;
            document.getElementById('reupload_code_badge').innerText = code;
            document.getElementById('reuploadForm').reset();
            const container = document.getElementById('reupload_fields_container');
            if (container) container.innerHTML = '<p class="text-xs text-slate-400 italic text-center py-4">Memuat daftar dokumen layanan...</p>';
            document.getElementById('reuploadModal').classList.remove('hidden');

            if (window.currentTrackData && window.currentTrackData.nomor_verifikasi === code) {
                renderReuploadFieldsFromData(window.currentTrackData);
            } else {
                fetch(`api.php?action=track_status&code=${encodeURIComponent(code)}`)
                    .then(r => r.json())
                    .then(res => {
                        if (res.success && res.data) {
                            window.currentTrackData = res.data;
                            renderReuploadFieldsFromData(res.data);
                        } else if (container) {
                            container.innerHTML = '<p class="text-xs text-rose-600">Gagal memuat rincian dokumen pengajuan.</p>';
                        }
                    })
                    .catch(() => {
                        if (container) container.innerHTML = '<p class="text-xs text-rose-600">Gagal terhubung ke server.</p>';
                    });
            }
        }

        function handleStartSubmission() {
            <?php if (!$isLoggedIn): ?>
                window.location.href = 'login.php?redirect=submission';
            <?php else: ?>
                switchTab('submission');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            <?php endif; ?>
        }

        function closeReuploadModal() {
            document.getElementById('reuploadModal').classList.add('hidden');
        }

        function handleReuploadSubmit(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmitReupload');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Mengunggah Berkas...';

            const formData = new FormData(document.getElementById('reuploadForm'));
            formData.append('is_ajax', '1');

            fetch('proses_pengajuan.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                if (res.success) {
                    closeReuploadModal();
                    showModal('Berhasil Diunggah!', res.message);
                    const uploadedCode = document.getElementById('reupload_code').value;
                    setTimeout(() => {
                        window.location.href = 'index.php?tab=submission&code=' + encodeURIComponent(uploadedCode);
                    }, 1200);
                } else {
                    showModal('Gagal Mengunggah', res.message, false);
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                showModal('Kesalahan', 'Gagal mengunggah dokumen perbaikan. Periksa file dan koneksi server.', false);
            });
        }

        // Generator Dynamic Portal QR Code
        function initPortalQr() {
            const target = document.getElementById('portal-qrcode');
            if (!target) return;
            target.innerHTML = '';
            
            // Mengambil URL portal saat ini secara dinamis
            let currentUrl = (window.location.protocol.startsWith('http') && !window.location.hostname.includes('localhost')) 
                ? window.location.origin + window.location.pathname.replace('index.php', '')
                : 'https://sipelitareksrimpolestabatang.com/';

            // Perbarui Badge Teks di bawah QR
            const badge = document.getElementById('portal-domain-badge');
            if (badge) {
                try {
                    const parsed = new URL(currentUrl);
                    badge.innerText = parsed.hostname.toUpperCase();
                } catch(e) {
                    badge.innerText = 'SIPELITAREKSRIMPOLESTABATANG.COM';
                }
            }

            // Generate QR Code menggunakan qrcodejs (100% lokal canvas/svg)
            if (typeof QRCode !== 'undefined') {
                new QRCode(target, {
                    text: currentUrl,
                    width: 200,
                    height: 200,
                    colorDark : "#002855",
                    colorLight : "#ffffff",
                    correctLevel : QRCode.CorrectLevel.H
                });
            } else {
                target.innerHTML = `<img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(currentUrl)}" alt="QR Code Portal" class="w-48 h-48 rounded-lg">`;
            }
        }

        function downloadPortalQr() {
            const qrImg = document.querySelector('#portal-qrcode img') || document.querySelector('#portal-qrcode canvas');
            if (!qrImg) {
                showModal('Peringatan', 'QR Code sedang dimuat. Silakan coba sesaat lagi.', false);
                return;
            }
            
            let url = '';
            if (qrImg.tagName.toLowerCase() === 'img') {
                url = qrImg.src;
            } else if (qrImg.tagName.toLowerCase() === 'canvas') {
                url = qrImg.toDataURL('image/png');
            }

            const a = document.createElement('a');
            a.href = url;
            a.download = 'QR_CODE_SATRESKRIM_POLRESTA_BATANG.png';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }

        function copyPortalLink() {
            const currentUrl = (window.location.protocol.startsWith('http') && !window.location.hostname.includes('localhost')) 
                ? window.location.origin + window.location.pathname.replace('index.php', '')
                : 'https://sipelitareksrimpolestabatang.com/';
                
            navigator.clipboard.writeText(currentUrl).then(() => {
                showModal('Link Berhasil Disalin!', `Tautan portal resmi Satreskrim Polresta Batang telah disalin:<br><br><strong class="font-mono text-polriBlue text-xs bg-blue-50 px-2 py-1 rounded border border-blue-200 block mt-1">${currentUrl}</strong>`);
            }).catch(() => {
                showModal('Link Website', `<strong class="font-mono text-polriBlue text-xs bg-blue-50 px-2 py-1 rounded border border-blue-200 block">${currentUrl}</strong>`);
            });
        }

        // Listener URL Parameter saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            initPortalQr();
            if (document.getElementById('dynamic-upload-container')) {
                handleServiceChange(getSelectedJenisLayanan());
            }

            const params = new URLSearchParams(window.location.search);
            const targetTab = params.get('tab');
            const targetCode = params.get('code') || params.get('lacak');

            if (targetTab) {
                switchTab(targetTab);
                if (targetTab === 'qrcode') initPortalQr();
            }
            if (targetCode) {
                if (!targetTab) switchTab('submission');
                loadSampleTrack(targetCode);
            }
        });

        function escapeHtml(text) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return text.replace(/[&<>"']/g, m => map[m]);
        }
    </script>
</body>
</html>

