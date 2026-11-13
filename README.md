# Sistem Pelayanan Surat Kehilangan STNK - Satreskrim Polresta Batang
Aplikasi Web Full-Stack PHP Native & MySQL

Aplikasi ini merupakan transformasi lengkap dari berkas simulasi statis menjadi sistem informasi pelayanan publik terpadu dan dinamis berbasis **PHP Native (PDO)** dan **MySQL**, dirancang khusus untuk memfasilitasi pelayanan penerbitan surat kehilangan STNK di Satreskrim Polresta Batang.

---

## 📁 Struktur File & Direktori Proyek

```text
c:\xampp\htdocs\sistem_pelayanan\
│
├── database.sql           # Skrip DDL & DML skema database, tabel, relasi, dan data awal (seeder)
├── koneksi.php            # Konfigurasi koneksi database PDO & fungsi pembantu (helper)
│
├── index.php              # Portal Utama Masyarakat:
│                          # - Beranda & Alur Pelayanan (A)
│                          # - Dokumen Pelengkap & Checklist Interaktif (B)
│                          # - Form Pengajuan Berkas & Lacak Status Realtime (C)
│                          # - Jadwal Pengambilan Resmi & Tiket Pengambilan (D)
│                          # - Penilaian Indeks Kepuasan Masyarakat / IKM (E)
│                          # - QR Code Akses Web Cepat
│
├── login.php              # Halaman Login Multi-Role (Admin Satreskrim & Akun Warga) serta Registrasi Akun
├── logout.php             # Script pembersihan sesi & logout aman
│
├── dashboard_admin.php    # Panel Dashboard Petugas Satreskrim:
│                          # - 4 Kartu Statistik (Total, Menunggu, Selesai, Perlu Perbaikan)
│                          # - Filter Status & Pencarian Berkas
│                          # - Tabel Data Pengajuan Masuk Real-Time
│                          # - Verifikasi Berkas & Penjadwalan Otomatis
│                          # - Catatan Revisi Dokumen Salah jika "Perlu Perbaikan"
│                          # - Koreksi/Edit Data Pemohon (jika ada salah ketik)
│                          # - Integrasi WhatsApp Pelapor Langsung
│                          # - Pemantauan Ulasan Feedback & IKM Masyarakat
│
├── ganti_password.php     # Fitur Keamanan Admin: Ubah password login akun administrator
├── proses_pengajuan.php   # Pemroses pengajuan berkas masyarakat & generator nomor verifikasi otomatis
├── api.php                # RESTful API Endpoint untuk interaksi AJAX yang mulus tanpa reload
└── README.md              # Dokumentasi & Panduan Lengkap
```

---

## ⚙️ Petunjuk Instalasi & Menjalankan di XAMPP

1. **Jalankan Apache & MySQL**
   - Buka aplikasi **XAMPP Control Panel**.
   - Klik tombol **Start** pada modul **Apache** dan **MySQL**.

2. **Import Database MySQL**
   - Buka browser dan akses [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/).
   - Buat database baru dengan nama: `pelayanan_stnk_batang`.
   - Pilih tab **Import**, klik **Choose File**, lalu pilih file `database.sql` yang berada di folder `c:\xampp\htdocs\sistem_pelayanan\database.sql`.
   - Klik **Import** / **Kirim** di bagian bawah.

3. **Akses Aplikasi Melalui Browser**
   - **Portal Pelayanan Masyarakat**: [http://localhost/sistem_pelayanan/](http://localhost/sistem_pelayanan/)
   - **Login Admin Satreskrim**: [http://localhost/sistem_pelayanan/login.php](http://localhost/sistem_pelayanan/login.php)

---

## 🔐 Kredensial Login Default

| Role | Username / No. HP | Password | Halaman Tujuan |
|---|---|---|---|
| **Administrator Satreskrim** | `admin` | `polrestabatang2026` | `dashboard_admin.php` |
| **Masyarakat (Uji Coba)** | `081234567890` atau Nama | (Bebas / Daftar Akun) | `index.php` |

> 💡 **Fitur Ganti Password**: Password admin dapat diubah kapan saja melalui menu **Ganti Password** di dashboard admin (`ganti_password.php`).

---

## 🌟 Fitur Utama Sistem

1. **Nomor Verifikasi Otomatis & Unik**:
   - Dihasilkan secara otomatis oleh sistem backend dengan format terstandarisasi kepolisian: `STNK-2026-001`, `STNK-2026-002`, dst.
2. **Alur Verifikasi 3 Status**:
   - **Menunggu Verifikasi**: Berkas baru masuk sedang dalam antrean pemeriksaan.
   - **Diverifikasi / Selesai**: Berkas sah, admin menetapkan jadwal pengambilan surat fisik, dan tiket QR code terbit.
   - **Perlu Perbaikan**: Admin memberikan catatan perbaikan berkas (misal: "Foto KTP buram / BPKB belum dilampirkan"), dan pemohon dapat melihat catatan tersebut secara real-time di halaman pelacakan.
3. **Koreksi Kesalahan Ketik Pemohon**:
   - Petugas admin dapat menyunting data pemohon (Nama, NIK, No. HP, Nopol, Merek, Polsek) apabila terdapat salah ketik saat pendaftaran.
4. **Survei Kepuasan Masyarakat (IKM)**:
   - Terhubung langsung ke database MySQL, menampilkan rating bintang dan ulasan warga secara real-time.
5. **Keamanan & Performa**:
   - Penggunaan **PDO Prepared Statements** untuk mencegah SQL Injection.
   - Hashing password dengan algoritma **BCRYPT (`password_hash`)**.
   - Integrasi AJAX untuk interaksi pengguna yang cepat dan mulus tanpa reload halaman.

