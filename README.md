<p align="center">
  <img src="public/images/logo/Logo-KMS.png" width="320" alt="Logo KnowMS - Knowledge Management System">
</p>

<p align="center">
  <strong>KnowMS — Knowledge Management System</strong><br>
  Pusat Pengetahuan &amp; Manajemen FAQ Akademik Terpadu Lintas Direktorat dan Fakultas
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white" alt="Bootstrap 5">
</p>

---

## Tentang KnowMS

**KnowMS (Knowledge Management System)** adalah sistem manajemen pengetahuan dan pusat informasi FAQ akademik terpadu yang dirancang untuk menjembatani **Direktorat Akademik (Admik)**, seluruh **Unit/Fakultas**, **Mahasiswa**, dan **Pengunjung Umum (Guest)**.

Sistem ini memastikan setiap informasi akademik—mulai dari KRS, registrasi ulang, cuti kuliah, UKT, praktikum, kerja praktik, hingga tugas akhir dan yudisium—terkelola melalui **alur validasi berjenjang**, **pencatatan versi jawaban**, **rujukan sumber pustaka resmi**, serta **mesin pencarian cerdas** yang akurat dan cepat.

---

## Fitur Berdasarkan Peran (Role)

### 1. Mahasiswa
- **Portal Masuk Cepat**: Akses menggunakan **Scan QR KTM Digital** (kamera otomatis aktif setelah izin pertama) atau **Input NRP 9 digit** untuk mendeteksi fakultas, angkatan, dan estimasi semester secara otomatis.
- **Rekomendasi FAQ Personal**: Daftar FAQ terurut otomatis berdasarkan fakultas, angkatan/semester, dan riwayat akses populer.
- **Pencarian Cerdas (Okapi BM25 + Typo Recovery)**: Mendukung bahasa sehari-hari, singkatan kampus, parafrasa, toleransi salah ketik ringan, serta menjaga makna negasi (`boleh` vs `tidak boleh`, `wajib` vs `tidak wajib`) dan angka (SKS, IPK, semester).
- **Riwayat Versi Jawaban & Sumber Pustaka**: Mahasiswa dapat melihat riwayat pembaruan jawaban tiap versi serta membuka tautan/dokumen rujukan resmi secara langsung.
- **Interaksi & Layanan Kontak**: Memberikan feedback (*Ya, membantu* / *Belum*), mengakses **Hubungi Layanan Akademik** (panggilan audio/video Jitsi & hotline), serta proteksi **auto-logout idle timeout** untuk perangkat bersama/kios.

### 2. Tamu / Umum (Guest)
- **Akses Publik Tanpa Login/NRP**: Masuk langsung dari tombol **Umum** di Portal untuk menelusuri seluruh FAQ yang telah berstatus **Terbit**.
- **Pencarian & Navigasi Kategori**: Dilengkapi kotak pencarian cerdas, filter kategori (Umum, Akademik, Biaya & Beasiswa, Praktikum, Tugas Akhir), paginasi per 10 pertanyaan, serta tombol melayang **Hubungi Admin**.

### 3. Data Entry (Direktorat Akademik & Unit/Fakultas)
- **Pembuatan & Pembaruan Versi FAQ**: Input FAQ baru maupun pembuatan versi jawaban lanjutan pada FAQ yang sudah berstatus **Terbit**.
- **Import Massal & Pratinjau Unggahan**: Unggah file `.XLSX`, `.CSV`, atau `.PDF` lengkap dengan tabel pratinjau, pengeditan cepat per baris, serta peringatan kemiripan terhadap FAQ yang sudah ada.
- **Deteksi Duplikat & Kemiripan Real-Time**: Menampilkan daftar FAQ mirip lintas unit beserta persentase kemiripan dan perbandingan jawaban agar tidak terjadi duplikasi konten.
- **Pelacakan Pengajuan & Revisi**: Memantau status pengajuan (`Draf`, `Menunggu Validasi Unit`, `Menunggu Validasi Admik`, `Diterima`, `Ditolak`, `Terbit`) serta mengelola **Kata Kunci** dan **Sumber Pustaka**.

### 4. Validator Unit (Fakultas)
- **Validasi Berjenjang Tahap 1**: Meninjau, menyetujui (meneruskan ke Validator Admik), atau menolak FAQ yang diajukan Data Entry unitnya beserta catatan revisi.
- **Pembanding Kemiripan Lintas Unit**: Melihat catatan kemiripan dengan FAQ dari seluruh fakultas/direktorat sebelum mengambil keputusan.
- **Pengelolaan FAQ & Tim Unit**: Membuat/mengimpor FAQ unit serta mengelola akun Data Entry di lingkup unit/fakultasnya.

### 5. Validator Admik (Direktorat Akademik / Pusat)
- **Validasi Akhir & Publikasi**: Menyetujui atau menolak pengajuan lintas unit, menerbitkan FAQ secara langsung, maupun **menjadwalkan waktu publikasi** otomatis.
- **Manajemen Unit / Direktorat**: Menambah, mengubah, mengaktifkan, atau menonaktifkan unit/fakultas di dalam sistem.
- **Pengelolaan Sumber Pustaka, Kata Kunci, & Alert Call**: Mengatur rujukan resmi, taksonomi kata kunci, notifikasi panggilan layanan akademik, serta memantau **Dashboard Analitik**.

### 6. Super Admin
- **Dashboard Analitik Menyeluruh**: Memantau statistik total FAQ, distribusi status, aktivitas pencarian, views, likes/dislikes, dan performa layanan.
- **Manajemen Pengguna & Hak Akses**: Mengelola seluruh akun lintas peran (`Super Admin`, `Validator Admik`, `Validator Unit`, `Data Entry Admik`, `Data Entry Unit`).
- **Pengaturan Sistem & Bobot Rekomendasi**: Mengatur parameter bobot algoritma rekomendasi FAQ, durasi log analitik, serta waktu tunggu *idle timeout* & hitung mundur sesi.

---

## Keunggulan & Benefit Sistem

| Pihak | Benefit Utama |
|---|---|
| **Mahasiswa & Tamu** | Jawaban akademik resmi dapat ditemukan dalam hitungan detik tanpa antre di loket, dilengkapi sumber dokumen resmi dan riwayat perubahan aturan. |
| **Staf Data Entry & Validator** | Mengurangi beban pertanyaan berulang, mencegah duplikasi FAQ antar fakultas lewat deteksi kemiripan otomatis, dan mempercepat input lewat import Excel/CSV/PDF. |
| **Institusi / Direktorat Akademik** | Menjamin konsistensi informasi lintas unit melalui validasi 2 tahap (Unit → Admik), audit trail versi jawaban, dan data analitik pertanyaan mahasiswa untuk perbaikan layanan. |

---

## Mesin Pencarian & Deteksi Kemiripan

KnowMS menggunakan mesin pencarian leksikal lokal (**offline, tanpa biaya API eksternal**) di `app/Services/FaqSimilarityService.php` yang memisahkan secara ketat **deteksi duplikat internal** (lintas semua status) dan **pencarian publik** (khusus versi berstatus `Terbit`):

- **Okapi BM25 Multi-Field** (`k1 = 1.2`, `b = 0.75`) dengan *Term Frequency* utuh.
- **Character Trigram & Pemulihan Typo** untuk menahan salah ketik 1–2 huruf.
- **Reciprocal Rank Fusion (RRF)** untuk menggabungkan peringkat dari sinyal berbeda skala secara stabil.
- **Proteksi Makna** untuk menjaga kata negasi (`tidak`, `belum`, `tidak boleh`, `tidak wajib`), modalitas, aspek waktu, angka SKS/IPK/semester, dan kode akademik.
- **Abstention (`no_answer`)** agar sistem tidak memaksakan jawaban yang tidak relevan.

---

## Instalasi Lokal (XAMPP / Laravel)

```bash
# 1. Clone repository & masuk ke folder proyek
git clone <url-repo> knowms
cd knowms

# 2. Install dependency PHP & frontend
composer install
npm install && npm run build

# 3. Salin konfigurasi environment & generate APP_KEY
cp .env.example .env
php artisan key:generate

# 4. Atur koneksi database MySQL di file .env, lalu jalankan migrasi & seeder
php artisan migrate --seed
php artisan storage:link

# 5. Jalankan server lokal
php artisan serve
```

---

## Pengujian & Benchmark

```bash
# Menjalankan suite unit & feature test (proteksi negasi, pemisahan publik vs internal, dll.)
php artisan test --filter=Faq

# Menjalankan benchmark pencarian FAQ (Baseline vs BM25 vs BM25+Trigram RRF vs BM25+Dice+Trigram RRF)
php scripts/benchmark_faq_search.php

# Menjalankan benchmark + pengukuran waktu query MySQL aktual
php scripts/benchmark_faq_search.php --live-db
```
