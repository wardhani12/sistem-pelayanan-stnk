# MATERI PAPARAN & DOKUMENTASI TEKNIS SISTEM
## SI PELITA 💡 (Sistem Informasi Pelayanan Satreskrim Polresta Batang)
**Satuan / Unit:** Satuan Reserse Kriminal (Satreskrim) Polresta Batang, Polda Jawa Tengah  
**Fokus Layanan:** Penerbitan Surat Keterangan Kehilangan (SKTLK) & Berita Acara Pemeriksaan (BAP) Pro Justitia  
*(Kehilangan STNK • Kehilangan BPKB • Kehilangan Sertifikat Tanah)*

---

## DAFTAR ISI
1. [Latar Belakang & Urgensi Sistem](#1-latar-belakang--urgensi-sistem)
2. [Tiga Pilar Layanan Utama & Persyaratan Bersyarat](#2-tiga-pilar-layanan-utama--persyaratan-bersyarat)
3. [Arsitektur Sistem, Skema Database, & Kontrol Keamanan](#3-arsitektur-sistem-skema-database--kontrol-keamanan)
4. [Alur Bisnis End-to-End (SOP Pelayanan, Verifikasi, & BAP)](#4-alur-bisnis-end-to-end-sop-pelayanan-verifikasi--bap)
5. [Struktur & Tata Letak Cetak BAP Pro Justitia](#5-struktur--tata-letak-cetak-bap-pro-justitia)
6. [Hasil Pengujian Integrasi Sistem (59 Skenario MySQL)](#6-hasil-pengujian-integrasi-sistem-59-skenario-mysql)
7. [Struktur Presentasi PPT (8 Slide Siap Pakai)](#7-struktur-presentasi-ppt-8-slide-siap-pakai)
8. [Panduan Tangkapan Layar (10 Screenshot Aplikasi)](#8-panduan-tangkapan-layar-10-screenshot-aplikasi)

---

## 1. LATAR BELAKANG & URGENSI SISTEM

### A. Konteks Masalah
Sebelum digitalisasi penuh melalui SI PELITA, pengurusan laporan kehilangan dokumen berharga (STNK, BPKB, dan Sertifikat Tanah) di Satreskrim kerap menghadapi kendala:
- **Ketidaktahuan Masyarakat Terhadap Persyaratan:** Pemohon sering datang dengan berkas fisik kurang lengkap (misalnya belum membawa iklan koran 3x/surat bebas agunan bank & leasing untuk BPKB, atau belum melampirkan SKPT BPN / surat kuasa / ahli waris untuk Sertifikat Tanah).
- **Antrean Pemeriksaan BAP Tidak Terjadwal:** Penumpukan pemohon di ruang penyidik dan potensi jadwal pemeriksaan bertabrakan.
- **Keabsahan & Keamanan Dokumen Dinas:** Diperlukan pemisahan tegas bahwa dokumen berkop resmi (SKTLK & BAP Pro Justitia) hanya dapat dicetak oleh petugas Satreskrim setelah verifikasi berkas dan pencatatan keterangan asli pemohon.

### B. Solusi Inovatif SI PELITA 💡
1. **Multi-Layanan Terpadu (3 Layanan):** STNK, BPKB (Perpol No. 7 Tahun 2021), dan Sertifikat Tanah (Ceklis BPN/Desa) dalam satu portal.
2. **Persyaratan Dinamis & Bersyarat:** Formulir dan validasi server otomatis menyesuaikan kondisi pemohon (perorangan vs badan usaha/instansi, diwakilkan kuasa, ahli waris/pemilik wafat) serta memisahkan **dokumen pengajuan awal** dengan **dokumen hasil proses (BAP)**.
3. **Verifikasi Checklist Wajib & Anti-Bentrok Jadwal BAP:** Admin memeriksa setiap item persyaratan, mengirim catatan perbaikan jika kurang, dan menetapkan jadwal BAP dengan deteksi bentrok otomatis (jendela 30 menit per ruang pemeriksaan).
4. **Cetak Cepat BAP Pro Justitia (Tanpa Data Contoh):** Penyidik mencatat keterangan asli pemohon saat hadir dan mencetak BAP A4 siap tanda tangan.

---

## 2. TIGA PILAR LAYANAN UTAMA & PERSYARATAN BERSYARAT

| Parameter | Layanan 1: Kehilangan STNK | Layanan 2: Kehilangan BPKB | Layanan 3: Kehilangan Sertifikat Tanah |
| :--- | :--- | :--- | :--- |
| **Output Dokumen** | Surat Keterangan Tanda Lapor Kehilangan (SKTLK) | Berita Acara Pemeriksaan (BAP) Penyidik Polri *(Dokumen Hasil Proses)* | Berita Acara Pemeriksaan (BAP) & Rekomendasi Satreskrim *(Dokumen Hasil Proses)* |
| **Dasar Ketentuan** | Standar Pelayanan Publik Polri | Perpol No. 7 Tahun 2021 (BPKB Duplikat/Hilang) | Ceklis Kehilangan Sertifikat Tanah (BPN & Desa) |
| **Tujuan Lanjutan** | Samsat (Penerbitan STNK Duplikat) | Satlantas / Samsat (Penerbitan BPKB Duplikat) | Kantor Pertanahan / ATR-BPN (Sertifikat Pengganti) |
| **Format Nomor Verifikasi** | `STNK-2026-XXX` | `BPKB-2026-XXX` | `TANAH-2026-XXX` |
| **Dokumen Pengajuan Awal (Wajib)** | 1. Surat Kehilangan Polsek<br>2. Bukti Siaran Radio<br>3. Fotokopi BPKB / Ket. Leasing<br>4. Fotokopi KTP Pemohon | 1. KTP / KITAP / KITAS Pemilik<br>2. STPL Laporan Polri<br>3. STNK Kendaraan<br>4. Surat Pernyataan Bermaterai (bebas pidana/perdata)<br>5. Bukti Iklan Media Cetak/Koran 3x berturut-turut<br>6. Ket. Bebas Agunan Bank (min. 3 bank)<br>7. Ket. Bebas Agunan Leasing (min. 3 leasing)<br>8. Hasil Cek Fisik Ranmor Samsat | 1. SKPT dari BPN<br>2. Surat Keterangan dari Desa/Kelurahan setempat<br>3. KTP & KK Pemegang Hak Milik<br>4. Surat Pernyataan Tidak Sengketa mengetahui Kepala Desa |
| **Dokumen Bersyarat & Opsional** | *(Semua 4 dokumen wajib)* | • **Badan Usaha/Instansi (Wajib bila berlaku):** NIB, NPWP, & Surat Ket. Kop resmi berstempel<br>• **Diwakilkan (Wajib bila berlaku):** Surat Kuasa bermaterai & KTP Kuasa<br>• **Opsional awal:** Bukti Pembayaran PNBP | • **Diwakilkan (Wajib bila berlaku):** Surat Kuasa & KTP Kuasa<br>• **Ahli Waris/Wafat (Wajib bila berlaku):** Surat Ket. Ahli Waris (mengetahui Kades) & Surat Kematian<br>• **Opsional:** Fotokopi Sertifikat Hilang & Surat Tupi / Bukti Pajak PBB |

> **Catatan Penting (Pemisahan Dokumen Hasil Proses BPKB):** Berita Acara Pemeriksaan (BAP) dari Penyidik Polri **tidak diminta saat pengajuan awal** agar tidak menghalangi pendaftaran masyarakat. BAP diterbitkan oleh penyidik Satreskrim setelah seluruh berkas pengajuan awal terverifikasi dan pemohon menghadiri pemeriksaan BAP.

---

## 3. ARSITEKTUR SISTEM, SKEMA DATABASE, & KONTROL KEAMANAN

### A. Arsitektur Teknologi
- **Backend:** PHP Native + PDO Prepared Statements (`koneksi.php` sebagai *Single Source of Truth* persyaratan, `proses_pengajuan.php`, `api.php`, `cetak_bap.php`, `cetak_surat.php`).
- **Database:** MySQL / MariaDB dengan skrip migrasi aman (`migrate.php`) berbasis `ALTER TABLE` yang mempertahankan seluruh data lama.
- **Frontend:** Tailwind CSS, FontAwesome 6, QRCode.js, serta tampilan cetak A4 berbasis `@media print`.

### B. Kontrol Keamanan & Integritas Data
- **Registrasi & Autentikasi:** Akun masyarakat baru tidak otomatis masuk (*auto-login*); wajib login mandiri menggunakan nomor HP dan password.
- **Validasi Kepemilikan Unggah Ulang:** Fitur `reupload` memverifikasi sesi login dan kepemilikan permohonan (`user_id` / `no_hp`), hanya aktif untuk status `Perlu Perbaikan`, dan memakai daftar dokumen dinamis sesuai jenis layanan.
- **Gate Logic Verifikasi & Status BAP:**
  - Status `Terverifikasi / Siap BAP` wajib mencentang seluruh dokumen wajib yang diunggah, mengisi waktu + ruang BAP, dan lolos pemeriksaan **bentrok jadwal (< 30 menit di ruang sama → ditolak HTTP 409)**.
  - Status `Selesai` untuk BPKB dan Sertifikat Tanah **ditolak** sebelum penyidik mencatat dan menyimpan keterangan pemeriksaan BAP (`bap_recorded_at`).
- **Pembatasan Akses Cetak:** `cetak_bap.php` dan `cetak_surat.php` hanya dapat diakses oleh Admin Satreskrim (`HTTP 403` untuk masyarakat/tamu). `cetak_bap.php` juga menolak cetak sebelum BAP dicatat (`HTTP 409`) dan tidak pernah mengisi data kosong dengan data contoh/dummy.

### C. Ringkasan Kolom Utama Tabel `pengajuan`
- **Identitas & Kondisi Pemohon:** `user_id`, `nomor_verifikasi`, `jenis_layanan`, `tipe_pemohon`, `is_diwakilkan`, `is_ahli_waris`, `nama`, `nik`, `no_hp`, `polsek_pengantar`, `alamat_pemohon`, `pekerjaan`, `tempat_lahir`, `tanggal_lahir`, `tkp_kehilangan`.
- **Obyek Ranmor (STNK/BPKB):** `nopol`, `merek`, `atas_nama_stnk`, `no_rangka`, `no_mesin`, `warna`, `tahun_kendaraan`.
- **Obyek Pertanahan:** `nomor_sertifikat`, `atas_nama_hak`, `status_tanah`, `luas_tanah`, `lokasi_tanah`.
- **Dokumen Upload:** 4 kolom STNK (`file_polsek`, `file_radio`, `file_bpkb`, `file_ktp`), kolom badan usaha (`file_identitas_badan`), 8 kolom BPKB (`file_laporan_polisi`, `file_stnk`, `file_pnbp`, `file_pernyataan_materai`, `file_koran`, `file_bank`, `file_leasing`, `file_cek_fisik`), dan 9 kolom Tanah (`file_skpt`, `file_keterangan_desa`, `file_ktp_kk`, `file_pernyataan_tidak_sengketa`, `file_kuasa`, `file_ahli_waris`, `file_kematian`, `file_fc_sertifikat`, `file_pajak`).
- **Verifikasi, Jadwal, & Substansi BAP:** `checklist_dokumen`, `status_verifikasi`, `catatan_perbaikan`, `jadwal_pengambilan`, `jadwal_bap`, `ruang_bap`, `nomor_tiket`, `nomor_bap`, `bap_saksi_*` (nama, NIK, jenis kelamin, agama, kewarganegaraan, pendidikan, pekerjaan, alamat), `bap_waktu_kehilangan`, `bap_tempat_kehilangan`, `bap_kronologi`, `bap_status_jaminan`, `bap_status_sengketa`, `bap_keterangan_tambahan`, `nama_penyidik`, `pangkat_penyidik`, `nrp_penyidik`, `bap_penyidik_jabatan`, `bap_kasat_nama`, `bap_kasat_pangkat_nrp`, `bap_tanggal`, `bap_recorded_at`.

---

## 4. ALUR BISNIS END-TO-END (SOP PELAYANAN, VERIFIKASI, & BAP)

```mermaid
flowchart TD
    A["Masyarakat Daftar & Login Akun"] --> B{"Pilih Jenis Layanan"}
    B -->|Kehilangan STNK| C1["Isi Data Ranmor & Upload 4 Berkas Wajib"]
    B -->|Kehilangan BPKB| C2["Pilih Kondisi Pemohon (Perorangan/Badan Usaha/Kuasa) & Upload Berkas Awal"]
    B -->|Sertifikat Tanah| C3["Pilih Kondisi Pemohon (Kuasa/Ahli Waris) & Upload Berkas BPN/Desa"]

    C1 --> D["Validasi Server & Terbit Nomor Verifikasi (STNK/BPKB/TANAH-2026-XXX)"]
    C2 --> D
    C3 --> D

    D --> E["Admin Satreskrim Cek Berkas & Checklist Wajib"]
    E --> F{"Hasil Verifikasi"}
    F -->|Dokumen Kurang / Salah| G["Status: Perlu Perbaikan + Catatan Petugas"]
    G --> H["Pemilik Akun Login & Unggah Ulang Dokumen yang Keliru"]
    H --> E

    F -->|STNK Lengkap| I1["Status: Diverifikasi/Selesai + Jadwal Ambil"]
    I1 --> J1["Cetak SKTLK oleh Admin & Pengambilan Fisik di Kantor"]

    F -->|BPKB / Tanah Lengkap| I2["Cek Bentrok Jadwal -> Status: Terverifikasi / Siap BAP + Jadwal & Ruang BAP"]
    I2 --> K["Jadwal BAP Tampil di Akun Pemohon -> Pemohon Hadir Membawa Berkas Asli"]
    K --> L["Penyidik Mengisi Keterangan Asli BAP & Simpan (Status: Selesai)"]
    L --> M["Cetak Langsung BAP Pro Justitia (A4) & Tanda Tangan 3 Pihak"]
```

---

## 5. STRUKTUR & TATA LETAK CETAK BAP PRO JUSTITIA

Dokumen cetak `cetak_bap.php` berstandar kertas A4 kedinasan Polri (font Times New Roman):
1. **Kop Satuan Polri:** `KEPOLISIAN NEGARA REPUBLIK INDONESIA / DAERAH JAWA TENGAH / RESOR KOTA BATANG / SATUAN RESERSE KRIMINAL`.
2. **Frasa Peradilan:** `" P R O   J U S T I T I A "`.
3. **Judul & Nomor Registrasi BAP:** Menyesuaikan obyek (`BPKB KENDARAAN BERMOTOR` atau `SERTIFIKAT TANAH`).
4. **Identitas Pemeriksa & Saksi:** Diambil murni dari data pencatatan petugas (tanpa nilai contoh; kolom opsional yang belum diisi tampil berupa garis kosong `___________`).
5. **Rincian Obyek Dokumen Hilang:** Tabel rincian kendaraan (BPKB) atau rincian bidang tanah (Sertifikat Tanah).
6. **8 Poin Tanya-Jawab Pemeriksaan:** Kesehatan saksi, perkara kehilangan, kronologi & waktu/lokasi kehilangan, status agunan bank/leasing, status sengketa pidana/perdata, kelengkapan persyaratan formal, keterangan tambahan, dan pembacaan ulang.
7. **Pengesahan 3 Pihak:** Yang Diperiksa/Saksi Pelapor, Penyidik Pembantu Pemeriksa, dan Mengetahui Kepala Satuan Reserse Kriminal Polresta Batang.

---

## 6. HASIL PENGUJIAN INTEGRASI SISTEM (59 SKENARIO MYSQL)

Pengujian otomatis (`tests/test_flow.php`) dijalankan pada database MySQL uji terpisah (`pelayanan_stnk_batang_test`) dengan server HTTP PHP & unggahan file multipart nyata:
- **Hasil:** **59 / 59 LULUS (0 GAGAL)**.
- **Cakupan Uji:**
  - Migrasi aman dari skema STNK lama (mempertahankan data lama).
  - Registrasi tanpa auto-login, login masyarakat & admin, dan blokir akses ilegal (`401`/`403`).
  - Pengajuan 3 layanan (STNK, BPKB Perorangan, BPKB Badan Usaha + Kuasa, Sertifikat Tanah + Kuasa + Ahli Waris & Surat Kematian) termasuk penolakan dokumen wajib kurang & ekstensi terlarang.
  - Perbaikan berkas, penolakan unggah ulang oleh akun lain (`403`), dan keberhasilan unggah ulang oleh pemilik sah.
  - Validasi checklist dokumen wajib, penolakan status `Selesai` sebelum BAP dicatat, penolakan **bentrok jadwal BAP** (`409`), tampilan jadwal BAP di akun pemohon, penyimpanan BAP utuh tanpa menimpa jadwal, verifikasi cetak BAP bebas data contoh & kop dinas benar, cetak SKTLK STNK, dan survei IKM.

---

## 7. STRUKTUR PRESENTASI PPT (8 SLIDE SIAP PAKAI)

- **Slide 1 — Judul:** *SI PELITA 💡: Transformasi Digital Pelayanan Surat Kehilangan STNK, BPKB, & Sertifikat Tanah Satreskrim Polresta Batang.*
- **Slide 2 — Latar Belakang & Permasalahan:** Antrean tidak terjadwal, berkas pemohon sering kurang lengkap, dan perlunya kepastian prosedur hukum BAP.
- **Slide 3 — Tiga Layanan Terpadu & Persyaratan Bersyarat:** Perbandingan STNK (4 berkas), BPKB Perpol 7/2021 (pemisahan berkas awal vs BAP hasil proses + badan usaha/kuasa), dan Sertifikat Tanah (BPN/Desa + kuasa/ahli waris/kematian).
- **Slide 4 — Alur Digital Pengajuan, Perbaikan, & Jadwal BAP:** Diagram alur dari pendaftaran online, verifikasi checklist admin, unggah ulang aman, hingga jadwal BAP anti-bentrok di akun pemohon.
- **Slide 5 — Dashboard Admin Satreskrim:** Filter multi-layanan, checklist persyaratan dinamis per dokumen, penjadwalan BAP, dan notifikasi WhatsApp otomatis.
- **Slide 6 — Pencatatan & Cetak BAP Pro Justitia:** Form pencatatan keterangan asli pemohon, kontrol akses khusus admin, dan tampilan cetak A4 siap tanda tangan.
- **Slide 7 — Kualitas & Keandalan Sistem:** Migrasi database aman mempertahankan data lama, kontrol keamanan berlapis, dan hasil uji integrasi 59/59 lulus di MySQL.
- **Slide 8 — Dampak Pelayanan, QR Code & IKM, serta Penutup:** Transparansi layanan Polri Presisi, QR Code loket, Survei IKM, dan sesi tanya jawab.

---

## 8. PANDUAN TANGKAPAN LAYAR (10 SCREENSHOT APLIKASI)

| No | Bagian / Halaman | URL / Langkah | Fokus Tangkapan Layar |
| :---: | :--- | :--- | :--- |
| **01** | **Beranda & 3 Layanan** | `http://localhost/sistem_pelayanan/` | Hero banner & 3 kartu layanan (STNK, BPKB, Sertifikat Tanah). |
| **02** | **Tab Persyaratan BPKB & Tanah** | Klik tab **Persyaratan** -> pilih **BPKB** & **Sertifikat Tanah** | Pemisahan *Dokumen Pengajuan Awal* vs *Dokumen Hasil Proses (BAP)*. |
| **03** | **Formulir Dinamis & Kondisi Pemohon** | Tab **Pengajuan** (setelah login masyarakat) | Radio 3 layanan + opsi *Badan Usaha / Diwakilkan / Ahli Waris* dan daftar upload dinamis. |
| **04** | **Status Perlu Perbaikan & Re-upload** | Lacak berkas berstatus `Perlu Perbaikan` -> klik **Unggah Ulang** | Catatan petugas, checklist dinamis per berkas, dan modal unggah ulang. |
| **05** | **Jadwal BAP di Akun Pemohon** | Lacak berkas berstatus `Terverifikasi / Siap BAP` | Kartu biru/indigo menampilkan tanggal, jam, ruang BAP, dan tiket antrian. |
| **06** | **Dashboard Admin Multi-Layanan** | `http://localhost/sistem_pelayanan/dashboard_admin.php` | Statistik 3 layanan, filter layanan/status, dan tabel pengajuan. |
| **07** | **Modal Verifikasi & Jadwal BAP Admin** | Klik **Verifikasi** pada pengajuan BPKB/Tanah | Checklist dokumen wajib/opsional, tautan buka berkas, dan input jadwal + ruang BAP. |
| **08** | **Modal Pencatatan BAP Penyidik** | Klik **Isi / Cetak BAP** pada pengajuan siap BAP | Form identitas saksi, kronologi, status agunan/sengketa, dan pejabat penyidik. |
| **09** | **Cetak Dokumen BAP Pro Justitia (A4)** | Klik **Cetak Dokumen BAP (A4)** (`cetak_bap.php?id=...`) | Format A4 resmi dengan kop `SATUAN RESERSE KRIMINAL`, PRO JUSTITIA, Q&A, dan TTD. |
| **10** | **Cetak SKTLK STNK, QR Code, & IKM** | `cetak_surat.php?id=...` + Tab **QR Code** & **Survei IKM** | Bukti alur STNK tetap terjaga, QR portal mobile, dan survei kepuasan warga. |
