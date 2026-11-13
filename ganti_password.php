<?php
/**
 * Halaman Ubah Password Administrator
 * Sistem Pelayanan Surat Kehilangan STNK - Satreskrim Polresta Batang
 */
require_once __DIR__ . '/koneksi.php';
requireAdminLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passLama     = $_POST['pass_lama'] ?? '';
    $passBaru     = $_POST['pass_baru'] ?? '';
    $passKonfirm  = $_POST['pass_konfirm'] ?? '';

    if (empty($passLama) || empty($passBaru) || empty($passKonfirm)) {
        $error = 'Semua kolom password wajib diisi!';
    } elseif ($passBaru !== $passKonfirm) {
        $error = 'Konfirmasi password baru tidak cocok!';
    } elseif (strlen($passBaru) < 6) {
        $error = 'Password baru minimal harus 6 karakter demi keamanan!';
    } else {
        // Ambil data admin saat ini
        $adminId = $_SESSION['admin_id'];
        $stmt = $pdo->prepare("SELECT * FROM `admin` WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $adminId]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($passLama, $admin['password'])) {
            $hashedBaru = password_hash($passBaru, PASSWORD_BCRYPT);
            $stmtUp = $pdo->prepare("UPDATE `admin` SET password = :pass WHERE id = :id");
            $stmtUp->execute(['pass' => $hashedBaru, 'id' => $adminId]);
            $success = 'Password administrator berhasil diperbarui! Harap ingat password baru Anda.';
        } else {
            $error = 'Password lama yang Anda masukkan salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password Admin - Satreskrim Polresta Batang</title>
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
    <link rel="icon" type="image/jpeg" href="assets/img/logo.png">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-full flex flex-col antialiased">

    <!-- Top Bar -->
    <div class="bg-slate-900 text-white px-4 py-2 text-xs flex justify-between items-center border-b border-slate-800">
        <div class="flex items-center space-x-2">
            <span class="bg-polriGold text-polriBlue-dark font-bold px-2 py-0.5 rounded text-[10px] uppercase">Panel Admin</span>
            <span class="text-slate-300">Satreskrim Polresta Batang</span>
        </div>
        <div class="flex items-center space-x-3">
            <a href="dashboard_admin.php" class="bg-slate-700 hover:bg-slate-600 text-white px-3 py-1 rounded-md font-semibold text-xs transition flex items-center gap-1">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
            </a>
            <a href="logout.php" class="bg-red-600/80 hover:bg-red-700 text-white px-2.5 py-1 rounded-md font-semibold text-xs transition flex items-center gap-1">
                <i class="fa-solid fa-power-off"></i> Keluar
            </a>
        </div>
    </div>

    <!-- Header Institusi -->
    <header class="bg-polriBlue-dark text-white shadow-md border-b-4 border-polriGold">
        <div class="max-w-4xl mx-auto px-4 h-20 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="bg-white/10 p-1.5 rounded-xl border border-polriGold/40 shadow-sm flex items-center justify-center">
                    <img src="assets/img/logo.png" alt="Logo Polda Jateng Polresta Batang" class="h-12 w-auto object-contain">
                </div>
                <div>
                    <h1 class="text-base sm:text-lg font-bold tracking-wide uppercase text-polriGold-light">Satreskrim Polresta Batang</h1>
                    <p class="text-xs text-slate-300">Pengaturan Kredensial & Keamanan Administrator</p>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-grow max-w-xl w-full mx-auto px-4 py-10">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">
            <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                <div class="bg-polriBlue text-polriGold p-3 rounded-xl">
                    <i class="fa-solid fa-lock text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-polriBlue">Ubah Password Akun Admin</h2>
                    <p class="text-xs text-slate-500">Username aktif: <strong><?= htmlspecialchars($_SESSION['admin_username'] ?? 'admin') ?></strong></p>
                </div>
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

            <form method="POST" action="ganti_password.php" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Password Lama <span class="text-red-500">*</span></label>
                    <input type="password" name="pass_lama" required placeholder="Masukkan password lama" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-polriBlue">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Password Baru <span class="text-red-500">*</span></label>
                    <input type="password" name="pass_baru" required placeholder="Minimal 6 karakter" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-polriBlue">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Konfirmasi Password Baru <span class="text-red-500">*</span></label>
                    <input type="password" name="pass_konfirm" required placeholder="Ulangi password baru" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-polriBlue">
                </div>

                <div class="pt-2 flex flex-col sm:flex-row gap-3">
                    <button type="submit" class="flex-1 bg-polriBlue hover:bg-polriBlue-dark text-white font-bold py-3 rounded-xl shadow transition text-sm flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Password Baru
                    </button>
                    <a href="dashboard_admin.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold py-3 px-6 rounded-xl text-center text-sm transition">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-polriBlue-dark text-slate-400 border-t border-slate-800 text-xs py-4 text-center">
        &copy; 2026 Satreskrim Polresta Batang. Presisi Polri.
    </footer>

</body>
</html>

