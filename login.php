<?php
/**
 * Halaman Autentikasi: Login & Registrasi
 * Sistem Pelayanan Surat Kehilangan STNK - Satreskrim Polresta Batang
 */
require_once __DIR__ . '/koneksi.php';

$error = '';
$success = '';
$prefillUser = '';

// Jika sudah login sebagai admin, langsung redirect ke dashboard admin
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header("Location: dashboard_admin.php");
    exit;
}

$redirect = clean_input($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$targetUrl = ($redirect === 'submission') ? 'index.php?tab=submission' : 'index.php';

// Jika sudah login sebagai masyarakat dan mengakses login
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'masyarakat') {
    header("Location: {$targetUrl}");
    exit;
}

// Proses Form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'login') {
        $username = clean_input($_POST['login_user'] ?? '');
        $password = $_POST['login_pass'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Silakan isi username/nomor HP dan password!';
        } else {
            // 1. Cek kredensial di tabel admin
            $stmt = $pdo->prepare("SELECT * FROM `admin` WHERE username = :user LIMIT 1");
            $stmt->execute(['user' => $username]);
            $admin = $stmt->fetch();

            if ($admin) {
                $isPassValid = password_verify($password, $admin['password']);

                // Auto-sync pemulihan jika user menggunakan password default 'polrestabatang2026'
                if (!$isPassValid && $username === 'admin' && $password === 'polrestabatang2026') {
                    $correctHash = password_hash('polrestabatang2026', PASSWORD_BCRYPT);
                    $stmtUp = $pdo->prepare("UPDATE `admin` SET password = :p WHERE id = :id");
                    $stmtUp->execute(['p' => $correctHash, 'id' => $admin['id']]);
                    $isPassValid = true;
                }

                if ($isPassValid) {
                    // Login Berhasil sebagai Admin
                    $_SESSION['user_role'] = 'admin';
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['user_name'] = $admin['nama_lengkap'];

                    header("Location: dashboard_admin.php");
                    exit;
                }
            } elseif ($username === 'admin' && $password === 'polrestabatang2026') {
                // Jika tabel admin belum terisi, otomatis buat akun default
                $correctHash = password_hash('polrestabatang2026', PASSWORD_BCRYPT);
                $stmtIns = $pdo->prepare("INSERT INTO `admin` (username, password, nama_lengkap) VALUES ('admin', :p, 'Administrator Satreskrim Polresta Batang')");
                $stmtIns->execute(['p' => $correctHash]);

                $_SESSION['user_role'] = 'admin';
                $_SESSION['admin_id'] = $pdo->lastInsertId();
                $_SESSION['admin_username'] = 'admin';
                $_SESSION['user_name'] = 'Administrator Satreskrim Polresta Batang';

                header("Location: dashboard_admin.php");
                exit;
            }

            // 2. Jika bukan admin, cek di tabel users (Masyarakat)
            $stmtUser = $pdo->prepare("SELECT * FROM `users` WHERE no_hp = :user_hp OR nama = :user_nama LIMIT 1");
            $stmtUser->execute([
                'user_hp'   => $username,
                'user_nama' => $username
            ]);
            $user = $stmtUser->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Login Berhasil sebagai Masyarakat Terdaftar
                $_SESSION['user_role'] = 'masyarakat';
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['nama'];
                $_SESSION['user_phone'] = $user['no_hp'];

                header("Location: {$targetUrl}");
                exit;
            }

            $error = 'Username/Nomor HP atau Password yang Anda masukkan salah!';
        }
    } elseif ($action === 'register') {
        $name = clean_input($_POST['reg_name'] ?? '');
        $phone = clean_input($_POST['reg_phone'] ?? '');
        $password = $_POST['reg_pass'] ?? '';

        if (empty($name) || empty($phone) || empty($password)) {
            $error = 'Semua kolom pendaftaran wajib diisi!';
        } else {
            // Cek apakah No HP sudah terdaftar
            $stmtCek = $pdo->prepare("SELECT id FROM `users` WHERE no_hp = :phone LIMIT 1");
            $stmtCek->execute(['phone' => $phone]);
            if ($stmtCek->fetch()) {
                $error = 'Nomor WhatsApp / HP sudah terdaftar. Silakan langsung masuk di tab Login!';
            } else {
                $hashedPass = password_hash($password, PASSWORD_BCRYPT);
                $stmtInsert = $pdo->prepare("INSERT INTO `users` (nama, no_hp, password) VALUES (:nama, :no_hp, :password)");
                $stmtInsert->execute([
                    'nama' => $name,
                    'no_hp' => $phone,
                    'password' => $hashedPass
                ]);
                
                // Jangan langsung login otomatis: Wajibkan pemohon untuk masuk/login mandiri dengan akun yang baru dibuat
                $success = 'Pendaftaran akun berhasil! Silakan masuk menggunakan Nomor WhatsApp/HP dan password yang baru saja Anda buat.';
                $prefillUser = $phone;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SI PELITA - Sistem Informasi Pelayanan Terpadu Polresta Batang</title>

    <!-- SEO & Metadata Dasar -->
    <meta name="description" content="SI PELITA (Sistem Informasi Pelayanan Terpadu Polresta Batang) — Layanan resmi online pendaftaran & verifikasi berkas permohonan kehilangan STNK, BPKB Kendaraan Bermotor, dan Sertifikat Tanah terintegrasi jadwal BAP.">
    <meta name="author" content="Satreskrim Polresta Batang">

    <!-- Open Graph / WhatsApp Preview Meta Tags -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://sipelitareksrimpolestabatang.com/login.php">
    <meta property="og:site_name" content="SI PELITA - Sistem Informasi Pelayanan Terpadu Polresta Batang">
    <meta property="og:title" content="SI PELITA - Sistem Informasi Pelayanan Terpadu Polresta Batang">
    <meta property="og:description" content="Sistem Informasi Pelayanan Terpadu Polresta Batang — Layanan resmi online pengurusan kehilangan STNK, BPKB Kendaraan Bermotor, dan Sertifikat Tanah terintegrasi verifikasi berkas & jadwal BAP.">
    <meta property="og:image" content="https://sipelitareksrimpolestabatang.com/assets/img/og-image.jpg?v=202612">
    <meta property="og:image:secure_url" content="https://sipelitareksrimpolestabatang.com/assets/img/og-image.jpg?v=202612">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="800">
    <meta property="og:image:height" content="800">
    <meta property="og:image:alt" content="Logo Resmi SI PELITA - Sistem Informasi Pelayanan Terpadu Polresta Batang">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="SI PELITA - Sistem Informasi Pelayanan Terpadu Polresta Batang">
    <meta name="twitter:description" content="Sistem Informasi Pelayanan Terpadu Polresta Batang — Layanan resmi online pengurusan kehilangan STNK, BPKB, dan Sertifikat Tanah.">
    <meta name="twitter:image" content="https://sipelitareksrimpolestabatang.com/assets/img/og-image.jpg?v=202612">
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
    <link rel="icon" type="image/png" href="assets/img/logo.png?v=202612">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-polriBlue-dark via-polriBlue to-blue-900 min-h-full flex items-center justify-center p-4 antialiased">

    <div class="bg-white rounded-2xl max-w-md w-full p-8 shadow-2xl border border-slate-200 space-y-6 my-8">
        <div class="text-center space-y-2">
            <div class="flex items-center justify-center mx-auto mb-1">
                <img src="assets/img/logo.png?v=202612" alt="Logo Polda Jawa Tengah - Polresta Batang" class="h-24 w-auto object-contain drop-shadow-md">
            </div>
            <div class="inline-block bg-amber-400 text-slate-950 font-black px-3 py-1 rounded-full text-xs uppercase tracking-wider shadow-sm">
                SI PELITA 💡
            </div>
            <h2 class="text-lg font-extrabold text-polriBlue uppercase tracking-wide">Satreskrim Polresta Batang</h2>
            <p class="text-xs text-slate-500">Sistem Informasi Pelayanan Terpadu Polresta Batang</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 p-3 rounded-lg text-xs text-red-700 flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation text-base"></i>
                <span><?= $error ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="bg-emerald-50 border-l-4 border-emerald-500 p-3 rounded-lg text-xs text-emerald-800 flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-base"></i>
                <span><?= $success ?></span>
            </div>
        <?php endif; ?>

        <!-- Tab Switcher Login -->
        <div class="flex bg-slate-100 p-1 rounded-xl">
            <button type="button" onclick="switchAuthTab('login')" id="auth-tab-login" class="flex-1 py-2 text-xs font-bold rounded-lg transition bg-polriBlue text-white shadow-sm">Masuk / Login</button>
            <button type="button" onclick="switchAuthTab('register')" id="auth-tab-register" class="flex-1 py-2 text-xs font-bold rounded-lg transition text-slate-600 hover:text-slate-900">Daftar Akun</button>
        </div>

        <!-- Form Login -->
        <form id="loginForm" method="POST" action="login.php" class="space-y-4">
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Username / NIK / No. HP</label>
                <input type="text" name="login_user" id="login_user" required value="<?= htmlspecialchars($prefillUser) ?>" placeholder="admin atau nomor HP Anda" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-polriBlue">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Password</label>
                <input type="password" name="login_pass" id="login_pass" required placeholder="••••••••" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-polriBlue">
            </div>
            <div class="bg-slate-50 border border-slate-200 p-3 rounded-xl text-[11px] text-slate-600 space-y-1">
                <p class="font-bold text-polriBlue"><i class="fa-solid fa-circle-info mr-1"></i> Informasi Akses Portal:</p>
                <p>• <strong>Petugas Satreskrim</strong>: Masuk menggunakan akun kedinasan resmi.</p>
                <p>• <strong>Masyarakat</strong>: Masuk menggunakan nomor HP terdaftar atau klik tab <strong>Daftar Akun</strong>.</p>
            </div>
            <button type="submit" class="w-full bg-polriBlue hover:bg-polriBlue-dark text-white font-bold py-3 rounded-xl shadow transition text-sm flex items-center justify-center gap-2">
                <span>Masuk ke Sistem</span> <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

        <!-- Form Register -->
        <form id="registerForm" method="POST" action="login.php" class="space-y-4 hidden">
            <input type="hidden" name="action" value="register">
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nama Lengkap</label>
                <input type="text" name="reg_name" id="reg_name" required placeholder="Nama Sesuai KTP" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-polriBlue">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nomor WhatsApp Aktif</label>
                <input type="tel" name="reg_phone" id="reg_phone" required placeholder="0812xxxxxxxx" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-polriBlue">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Buat Password</label>
                <input type="password" name="reg_pass" id="reg_pass" required placeholder="••••••••" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-polriBlue">
            </div>
            <button type="submit" class="w-full bg-polriGold hover:bg-polriGold-dark text-polriBlue-dark font-bold py-3 rounded-xl shadow transition text-sm flex items-center justify-center gap-2">
                <span>Daftar Akun Baru</span> <i class="fa-solid fa-user-plus"></i>
            </button>
        </form>

        <!-- Shortcut Akses Langsung Masyarakat -->
        <div class="text-center pt-2">
            <a href="index.php" class="inline-flex items-center gap-1.5 text-xs font-semibold text-polriBlue hover:text-polriGold transition">
                <i class="fa-solid fa-globe"></i> Langsung ke Portal Layanan Masyarakat
            </a>
        </div>

        <div class="text-center pt-2 border-t border-slate-100">
            <p class="text-[11px] text-slate-400">Jl. Gajah Mada No.200, Batang | Hotline WA: 085784272543</p>
        </div>
    </div>

    <script>
        function switchAuthTab(type) {
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');
            const tabLogin = document.getElementById('auth-tab-login');
            const tabReg = document.getElementById('auth-tab-register');

            if (type === 'login') {
                loginForm.classList.remove('hidden');
                registerForm.classList.add('hidden');
                tabLogin.className = 'flex-1 py-2 text-xs font-bold rounded-lg transition bg-polriBlue text-white shadow-sm';
                tabReg.className = 'flex-1 py-2 text-xs font-bold rounded-lg transition text-slate-600 hover:text-slate-900';
            } else {
                loginForm.classList.add('hidden');
                registerForm.classList.remove('hidden');
                tabReg.className = 'flex-1 py-2 text-xs font-bold rounded-lg transition bg-polriGold text-polriBlue-dark shadow-sm';
                tabLogin.className = 'flex-1 py-2 text-xs font-bold rounded-lg transition text-slate-600 hover:text-slate-900';
            }
        }

        <?php if (!empty($success)): ?>
            switchAuthTab('login');
        <?php else: ?>
            // Auto switch jika ada parameter tab=register di URL
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('tab') === 'register') {
                switchAuthTab('register');
            }
        <?php endif; ?>
    </script>
</body>
</html>

