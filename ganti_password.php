<?php
/**
 * Halaman Pengaturan Kredensial & Ganti Password Administrator
 * SI PELITA 💡 - Sistem Informasi Pelayanan Kehilangan STNK Satreskrim Polresta Batang
 * Digunakan untuk pembaruan sandi & serah terima akun pada saat pengalihan pimpinan/admin baru
 */
require_once __DIR__ . '/koneksi.php';
requireAdminLogin();

$error = '';
$success = '';

$adminId = $_SESSION['admin_id'];
$stmt = $pdo->prepare("SELECT * FROM `admin` WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $adminId]);
$admin = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaLengkap = clean_input($_POST['nama_lengkap'] ?? '');
    $username    = clean_input($_POST['username'] ?? '');
    $passLama    = $_POST['pass_lama'] ?? '';
    $passBaru    = $_POST['pass_baru'] ?? '';
    $passKonfirm = $_POST['pass_konfirm'] ?? '';

    if (empty($namaLengkap) || empty($username)) {
        $error = 'Nama Lengkap dan Username wajib diisi!';
    } elseif (empty($passLama)) {
        $error = 'Masukkan Password Lama untuk memverifikasi wewenang perubahan akun!';
    } elseif (!password_verify($passLama, $admin['password'])) {
        $error = 'Password Lama yang Anda masukkan salah!';
    } else {
        // Cek jika username diubah apakah sudah dipakai orang lain
        if ($username !== $admin['username']) {
            $stmtCek = $pdo->prepare("SELECT id FROM `admin` WHERE username = :u AND id != :id LIMIT 1");
            $stmtCek->execute(['u' => $username, 'id' => $adminId]);
            if ($stmtCek->fetch()) {
                $error = 'Username sudah digunakan oleh akun lain. Silakan gunakan username lain!';
            }
        }

        if (empty($error)) {
            if (!empty($passBaru)) {
                if ($passBaru !== $passKonfirm) {
                    $error = 'Konfirmasi Password Baru tidak cocok!';
                } elseif (strlen($passBaru) < 6) {
                    $error = 'Password Baru minimal harus 6 karakter demi keamanan dinas!';
                } else {
                    $hashedBaru = password_hash($passBaru, PASSWORD_BCRYPT);
                    $stmtUp = $pdo->prepare("UPDATE `admin` SET nama_lengkap = :nama, username = :user, password = :pass WHERE id = :id");
                    $stmtUp->execute([
                        'nama' => $namaLengkap,
                        'user' => $username,
                        'pass' => $hashedBaru,
                        'id'   => $adminId
                    ]);
                    $success = 'Kredensial dan Password Admin berhasil diperbarui! Silakan catat password baru untuk pengalihan tugas pimpinan/admin.';
                }
            } else {
                // Update nama dan username tanpa merubah password
                $stmtUp = $pdo->prepare("UPDATE `admin` SET nama_lengkap = :nama, username = :user WHERE id = :id");
                $stmtUp->execute([
                    'nama' => $namaLengkap,
                    'user' => $username,
                    'id'   => $adminId
                ]);
                $success = 'Data profil Admin/Pimpinan berhasil diperbarui!';
            }

            if (empty($error)) {
                // Refresh data session
                $_SESSION['admin_username'] = $username;
                $_SESSION['user_name'] = $namaLengkap;

                // Re-fetch data admin
                $stmt->execute(['id' => $adminId]);
                $admin = $stmt->fetch();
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
    <title>Pengaturan Akun & Password Admin - SI PELITA 💡</title>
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

    <!-- Top Bar -->
    <div class="bg-slate-900 text-white px-4 py-2 text-xs flex justify-between items-center border-b border-slate-800">
        <div class="flex items-center space-x-2">
            <span class="bg-amber-400 text-slate-950 font-black px-2 py-0.5 rounded text-[10px] uppercase">SI PELITA 💡</span>
            <span class="text-slate-300">Panel Admin Satreskrim Polresta Batang</span>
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
                    <img src="assets/img/logo.png?v=<?= time() ?>" alt="Logo Polda Jateng Polresta Batang" class="h-12 w-auto object-contain">
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="bg-amber-400 text-slate-950 font-black px-2 py-0.5 rounded text-[10px] uppercase tracking-wider">SI PELITA 💡</span>
                        <h1 class="text-base sm:text-lg font-bold tracking-wide uppercase text-polriGold-light">Satreskrim Polresta Batang</h1>
                    </div>
                    <p class="text-xs text-slate-300">Sistem Informasi Pelayanan Kehilangan STNK Satreskrim Polresta Batang</p>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-grow max-w-xl w-full mx-auto px-4 py-8">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 space-y-6">
            <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                <div class="bg-polriBlue text-polriGold p-3 rounded-xl">
                    <i class="fa-solid fa-user-gear text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-polriBlue">Pengaturan Kredensial & Pengalihan Pimpinan</h2>
                    <p class="text-xs text-slate-500">Ubah data identitas admin atau kata sandi akun kedinasan.</p>
                </div>
            </div>

            <!-- Petunjuk Pengalihan Pimpinan -->
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-3 text-xs text-blue-900 flex items-start gap-2.5">
                <i class="fa-solid fa-circle-info text-blue-600 text-sm mt-0.5"></i>
                <div>
                    <strong>Panduan Pengalihan Pimpinan / Admin Baru:</strong>
                    <p class="mt-0.5 text-[11px] leading-relaxed text-blue-800">
                        Saat pergantian pimpinan atau pelimpahan tugas piket Satreskrim, perbarui <strong>Nama Lengkap Petugas</strong>, <strong>Username</strong>, serta <strong>Password Baru</strong> di bawah ini, lalu serahkan akun ke pejabat / admin baru.
                    </p>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-3 rounded-lg text-xs text-red-700 flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-base"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-3 rounded-lg text-xs text-emerald-800 flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-base"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="ganti_password.php" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Nama Lengkap Petugas / Pejabat Admin <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_lengkap" required value="<?= htmlspecialchars($admin['nama_lengkap'] ?? '') ?>" placeholder="Contoh: AIPTU SUPRIYANTO, S.H." class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold focus:outline-none focus:border-polriBlue">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Username Login <span class="text-red-500">*</span></label>
                    <input type="text" name="username" required value="<?= htmlspecialchars($admin['username'] ?? '') ?>" placeholder="admin" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-mono focus:outline-none focus:border-polriBlue">
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Password Baru (Opsional)</label>
                    <input type="password" name="pass_baru" placeholder="Biarkan kosong jika tidak ingin mengganti password" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue">
                    <span class="text-[10px] text-slate-400 mt-0.5 block">Minimal 6 karakter kombinasi angka & huruf.</span>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="pass_konfirm" placeholder="Ulangi password baru jika diubah" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue">
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Verifikasi Password Lama <span class="text-red-500">*</span></label>
                    <input type="password" name="pass_lama" required placeholder="Masukkan password saat ini untuk konfirmasi" class="w-full bg-amber-50 border border-amber-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-polriBlue">
                    <span class="text-[10px] text-slate-500 mt-0.5 block">Dibutuhkan untuk keamanan otoritas akun.</span>
                </div>

                <div class="pt-3 flex flex-col sm:flex-row gap-3">
                    <button type="submit" class="flex-1 bg-polriBlue hover:bg-polriBlue-dark text-white font-bold py-3 rounded-xl shadow transition text-xs sm:text-sm flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan Akun
                    </button>
                    <a href="dashboard_admin.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 px-5 rounded-xl transition text-xs sm:text-sm flex items-center justify-center">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 text-xs py-4 text-center border-t border-slate-800">
        SI PELITA 💡 &copy; 2026 Satuan Reserse Kriminal Polresta Batang. All Rights Reserved.
    </footer>

</body>
</html>
