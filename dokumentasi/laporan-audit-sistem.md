# Laporan Audit Sistem & Celah Alur Pengguna — KnowMS

**Tanggal Audit:** 14 Desember 2026  
**Ruang Lingkup:** Seluruh sistem KnowMS (Portal Mahasiswa, Mode Tamu/Guest, Data Entry Unit & Pusat, Validator Unit, Validator Admik, dan Super Admin)  
**Status Dokumen:** Laporan Audit & Rencana Solusi (Belum Mengubah Kode Aplikasi)

---

## 1. Ringkasan Singkat Kondisi Sistem

Secara arsitektur dasar, **KnowMS** sudah memiliki fondasi yang bagus: mesin pencarian lokal **Okapi BM25 + Trigram** berjalan cepat tanpa biaya API luar, pemisahan pencarian publik vs draf internal pada service pencarian sudah teruji, dan daftar dependency `composer.json` sangat ramping.

Namun, setelah ditelusuri dari ujung ke ujung pada seluruh alur pengguna, ditemukan **19 celah & masalah** (yang telah disesuaikan dengan keputusan aturan bisnis Anda), dengan **4 masalah paling mendesak**:
1. **Dashboard Super Admin mati di angka `0`** akibat sisa pemanggilan fitur panggilan lama (`VideoCall`) yang sudah dihapus.
2. **Password asli Super Admin ikut terkirim di source HTML** pada halaman Validator Unit dan Validator Admik.
3. **Celah keamanan HTML (*Stored XSS*) pada jawaban FAQ** yang memungkinkan skrip berbahaya dari input/file Excel berjalan di browser Validator, Super Admin, dan Mahasiswa.
4. **Celah logika multi-versi FAQ** (menarik FAQ multi-versi masih menyisakan jawaban lama tayang di Mahasiswa; menghapus Draf Versi 2 ikut menghapus Versi 1 yang sedang tayang; dan menyimpan Draf revisi langsung mengubah kalimat pertanyaan yang sedang tayang di publik).

---

## 2. Rekap Keputusan Aturan Bisnis (Hasil Konfirmasi)

Berikut aturan yang sudah Anda konfirmasi dan langsung dijadikan acuan solusi pada dokumen ini:

| Topik Aturan | Keputusan Anda | Cara Penerapan di Sistem |
| :--- | :--- | :--- |
| **1. Fitur Lihat Password Staf** | **Dikunci khusus Super Admin saja.** | Halaman Validator Admik & Validator Unit tidak lagi diberi data dekripsi password (dan akun Super Admin tidak dimuat ke halaman Validator Unit). Saat user ganti sandi sendiri di *Pengaturan Akun*, data `password_encrypted` ikut diperbarui agar tampilan di Super Admin selalu akurat. |
| **2. Edit Pertanyaan saat Buat Revisi Versi 2 pada FAQ Terbit** | *(Penjelasan sederhana ada di Bagian 3 di bawah — menunggu pilihan Opsi A atau B).* | Mencegah kalimat pertanyaan di halaman Mahasiswa berubah duluan sebelum jawaban barunya disetujui Validator. |
| **3. Edit & Hapus Master Kata Kunci & Sumber Pustaka** | **Unit hanya boleh edit/hapus buatan unitnya sendiri. Validator Admik & Super Admin bisa kelola semua.** | Tambah kolom penanda unit pembuat (`tDirektorat_id`) pada tabel `ttag` dan `tdaftarpustaka`. Staf unit hanya bisa mengubah/menghapus item buatan unitnya (selama tidak sedang dipakai FAQ unit lain), sedangkan **Validator Admik & Super Admin** bebas mengelola seluruhnya. |
| **4. Hapus FAQ oleh Validator Unit** | **Boleh, selama FAQ tersebut milik unitnya sendiri.** | Hak hapus FAQ milik unit sendiri oleh **Validator Unit** tetap dipertahankan (bukan dianggap bug). Hanya celah edit diam-diam saat status sedang *Menunggu Validasi Admik* yang dirapikan. |
| **5. Buka URL `/mahasiswa` Langsung Tanpa NRP** | **Wajib diarahkan kembali ke `/portal`.** | Pengunjung yang mengetik `/mahasiswa` tanpa scan QR KTM atau isi NRP otomatis di-*redirect* ke halaman `/portal`. |

---

## 3. Penjelasan Mudah: Apa Maksud Masalah "Pertanyaan Ikut Berubah Saat Buat Draf Versi 2"?

Karena poin ini tadi belum jelas, berikut ilustrasi sederhananya di layar nyata:

> **Kondisi Awal (Sedang Tayang di Halaman Mahasiswa):**
> - **Pertanyaan:** *"Berapa minimal SKS untuk mengambil Skripsi?"*
> - **Jawaban (Versi 1 — Status Terbit):** *"Mahasiswa minimal sudah lulus 120 SKS."*
> - **Kata Kunci:** `Skripsi`, `Tugas Akhir`

Lalu suatu hari, staf **Data Entry** membuka tombol **Edit** pada FAQ tersebut untuk menyiapkan draf pembaruan. Ia mengubah kalimat pertanyaannya (atau tidak sengaja menghapus kata kuncinya), lalu menekan **"Simpan sebagai Draf"** (jadi **belum diajukan** dan **belum disetujui Validator**).

> **Apa yang Terjadi di Sistem Sekarang (Bug):**
> - Jawaban baru memang tersimpan aman sebagai **Draf** (belum tampil ke mahasiswa).
> - **TETAPI tulisan Pertanyaan dan Kata Kunci di halaman Mahasiswa detik itu juga langsung ikut berubah!**  
>   Penyebabnya: di database saat ini, kolom `jawaban` punya tabel riwayat versi (`tfaqsversion`), sedangkan kolom `pertanyaan` dan `kata kunci` hanya punya **1 tempat penyimpanan** di tabel induk (`tfaqs`). Begitu diedit untuk draf, tulisan yang sedang tayang di Mahasiswa langsung tertimpa tanpa menunggu ACC Validator.

**Pilihan Solusi Mudah (Silakan pilih salah satu):**
- **Opsi A (Paling Simpel & Rapi — Disarankan):** Kalau sebuah FAQ sudah pernah **Terbit**, kalimat **Pertanyaannya dikunci** saat membuat Versi 2 (jadi revisi versi hanya untuk memperbarui **Jawaban** dan **Sumber Pustaka** atas pertanyaan yang sama). Kalau pertanyaannya memang ingin diganti total, staf cukup membuat **FAQ Baru**.
- **Opsi B (Tetap Boleh Ganti Kalimat Pertanyaan):** Tambah kolom `pertanyaan_draf` pada tabel versi (`tfaqsversion`), sehingga perubahan kalimat pertanyaan ditahan dulu di draf dan **baru tampil ke Mahasiswa setelah Versi 2 resmi diterbitkan Validator Admik**.

---

## 4. Peta Celah Alur per Peran Pengguna (User Flow Holes)

### A. Alur Mahasiswa & Tamu (Guest)
1. **Bisa membuka `/mahasiswa` tanpa scan KTM / isi NRP** *(Temuan #13)*: Saat mengetik `/mahasiswa` langsung di browser, halaman tetap terbuka dengan label *"Umum (Semua Fakultas)"* tanpa kode sesi. Saat klik tombol *Hubungi Layanan Akademik*, mahasiswa justru ditolak keluar ke portal, atau bila sudah klik 1 FAQ malah tercatat sebagai `"Mahasiswa KMS"` tanpa NRP.
2. **Judul & Kata Kunci FAQ `Draf` / `Ditolak` bisa diintip lewat URL Riwayat** *(Temuan #13)*: Mengetik `/mahasiswa/FAQ-0005/riwayat` tetap menampilkan judul pertanyaan dan tag walaupun FAQ tersebut belum pernah terbit sama sekali.
3. **FAQ yang sudah ditarik Admin masih muncul versi lamanya** *(Temuan #4)*: Jika FAQ pernah terbit dua kali (Versi 1 lalu Versi 2), lalu Admin menarik/menolak FAQ itu, mahasiswa malah kembali melihat jawaban Versi 1 yang sudah usang.
4. **Halaman FAQ Mahasiswa & Guest terancam mati (Error 500 kehabisan memori) jika PDF pustaka banyak** *(Temuan #10)*: Setiap kali mahasiswa membuka `/mahasiswa` atau `/guest`, sistem tidak sengaja ikut menarik seluruh isi file PDF dari database ke RAM server.
5. **Angka View/Like/Dislike & urutan rekomendasi mudah dimanipulasi** *(Temuan #13)*: Endpoint pencatat klik (`POST /mahasiswa/log-access`) belum punya batas kecepatan (*rate limit*) dan tidak mengecek apakah kode FAQ yang dikirim benar-benar berstatus `Terbit`.

### B. Alur Data Entry (Unit/Fakultas & Admik)
1. **Menghapus Draf Versi 2 ikut menghapus Versi 1 yang sedang tayang di Mahasiswa** *(Temuan #5)*: Jika FAQ Versi 1 sudah `Terbit`, lalu Data Entry membuat Draf Versi 2 dan menekan tombol **Hapus** untuk membatalkan drafnya, sistem menghapus seluruh FAQ beserta Versi 1 yang sedang live.
2. **Menyimpan Draf revisi langsung mengubah Pertanyaan & Tag di halaman Mahasiswa tanpa validasi** *(Temuan #6)*.
3. **Celah endpoint `submitSingleFaq` bisa menjatuhkan FAQ yang sudah `Terbit`** *(Temuan #7)*: Endpoint kirim pengajuan satuan tidak mengecek status awal FAQ. Jika dipanggil pada kode FAQ unitnya yang sudah `Terbit`, status FAQ langsung turun kembali menjadi `Menunggu Validasi` dan hilang dari halaman Mahasiswa.
4. **Bisa mengubah/menghapus Kata Kunci & Sumber Pustaka buatan unit lain** *(Temuan #9)*: Saat ini tabel Kata Kunci dan Sumber Pustaka belum mencatat unit pembuatnya, sehingga Data Entry unit mana pun bisa menghapus tag global atau mengganti dokumen PDF resmi milik unit lain, serta URL rujukan >60 huruf otomatis terpotong rusak.
5. **Jawaban HTML tidak dibersihkan (*Stored XSS*)** *(Temuan #3)*: Tag/skrip berbahaya dari isian jawaban atau file Excel impor bisa berjalan di browser Validator & Super Admin saat ditinjau.
6. **Halaman Pratinjau Unggahan menyisipkan 5 FAQ contoh (dummy)** *(Temuan #16)*: Jika sesi habis lalu halaman pratinjau di-refresh, muncul 5 FAQ contoh yang bila diklik Simpan benar-benar masuk ke database resmi.

### C. Alur Validator Unit (Fakultas)
1. **Password asli Super Admin ikut terkirim ke halaman Pengguna & Akses Validator Unit** *(Temuan #2)*: Meskipun tombol aksinya bertuliskan *"Terkunci"*, password asli Super Admin tertulis di atribut HTML `data-password` dan terlihat lewat *Inspect Element*.
2. **Endpoint `update()` belum mengunci FAQ yang sedang berada di tahap `Menunggu Validasi Admik`** *(Temuan #8)*: Tombol halaman Edit (`edit()`) sudah mengunci FAQ saat sedang diperiksa Admik, tetapi proses simpannya (`update()`) lupa diberi pengunci yang sama. *(Catatan: Hak hapus FAQ milik unit sendiri oleh Validator Unit tetap dipertahankan sesuai konfirmasi Anda).*
3. **Staf dari Unit yang sudah dinonaktifkan masih tetap bisa login dan memproses FAQ** *(Temuan #12)*.

### D. Alur Validator Admik (Direktorat Akademik / Pusat)
1. **Password asli Super Admin juga terkirim di HTML halaman Pengguna & Akses Validator Admik** *(Temuan #2)*.
2. **Endpoint ubah status cepat (`updateStatus`) bisa melompati Validator Unit & menerbitkan Draf tanpa Kata Kunci** *(Temuan #8)*: Dari endpoint status, FAQ fakultas yang masih `Draf` (tanpa tag) atau masih `Menunggu Validasi Unit` bisa langsung diubah menjadi `Terbit` tanpa melewati persetujuan fakultas.
3. **Menarik/menolak FAQ multi-versi tidak menurunkan Versi 1 dari portal Mahasiswa** *(Temuan #4)*.
4. **Bisa menonaktifkan/menghapus rekan sesama Validator Admik atau mengubah role dirinya sendiri** *(Temuan #14)*: Belum ada pengaman agar sesama Validator Admik tidak saling menonaktifkan dan agar Validator Admik terakhir tidak salah mengubah role akunnya sendiri menjadi Data Entry.

### E. Alur Super Admin
1. **Dashboard Super Admin selalu menampilkan angka `0` di semua kartu & grafik** *(Temuan #1)*.
2. **Password yang dilihat Super Admin menjadi salah (kedaluwarsa) setelah staf mengganti password sendiri** *(Temuan #2)*: Karena menu *Pengaturan Akun* hanya mengubah hash password tanpa memperbarui `password_encrypted`.
3. **Tombol "Nonaktifkan Unit" belum memblokir akses login staf unit tersebut** *(Temuan #12)*.
4. **Penarikan FAQ multi-versi masih menyisakan versi lama di portal Mahasiswa** *(Temuan #4)*.

---

## 5. Daftar Lengkap Temuan Audit & Solusi Teknisnya

### Kelompok 1: KRITIS / WAJIB SEGERA DIPERBAIKI (Must Fix)

#### #1. Dashboard Super Admin selalu menampilkan angka `0`
- **Lokasi File:** `app/Http/Controllers/superadmin/PenggunaAksesController.php` (baris 320–409), `app/Http/Controllers/LayananAkademikController.php` (baris 5)
- **Penyebab:** Baris 321 memanggil `Setting::getAllowedCallUnitIds()`, yaitu sisa fitur panggilan video/suara lama yang model dan method-nya sudah dihapus dari `Setting.php`. Karena seluruh isi `dashboard()` dibungkus `try { ... } catch (Throwable $e)`, error tersebut ditangkap diam-diam lalu seluruh variabel statistik di-reset menjadi `0`.
- **Solusi:**
  1. Hapus blok sisa `tvideocall` pada `PenggunaAksesController::dashboard()` (baris 320–367) dan variabel `$callStats` yang tidak lagi dipakai, atau beri nilai default aman tanpa memanggil method yang sudah dihapus.
  2. Hapus baris `use App\Models\VideoCall;` yang sudah tidak ada di `LayananAkademikController.php`.

#### #2. Kebocoran Password Asli Super Admin di HTML Validator & Ketidaksinkronan Saat Ganti Sandi
- **Lokasi File:** `app/Http/Controllers/superadmin/PenggunaAksesController.php` (baris 1789–1806), `resources/views/validator-unit/pengguna&akses.blade.php` (baris 248–255), `resources/views/validator/pengguna&akses.blade.php` (baris 258–265), `app/Http/Controllers/Concerns/HandlesAccountSettings.php` (baris 77–81)
- **Penyebab:** Halaman Pengguna & Akses milik Validator Unit dan Validator Admik ikut memanggil `$u->getViewablePassword()` untuk semua baris (termasuk akun Super Admin) dan menaruhnya di atribut HTML `data-password="..."`. Selain itu, saat user mengganti sandi sendiri lewat *Pengaturan Akun*, kolom `password_encrypted` tidak ikut di-update.
- **Solusi (Sesuai Keputusan Anda — Kunci Khusus Super Admin):**
  1. Hapus pemanggilan `getViewablePassword()`, atribut `data-password`, serta tampilan sandi dari file blade `validator/pengguna&akses.blade.php` dan `validator-unit/pengguna&akses.blade.php`.
  2. Pada `PenggunaAksesController::index()`, hapus `->orWhere('tRoles_id', 1)` dari query Validator Unit agar akun Super Admin tidak perlu dimuat ke tabel Validator Unit.
  3. Pada `User::getViewablePassword()`, tambahkan pengaman `if (!auth()->check() || !auth()->user()->isAdmin()) return '';` sehingga secara sistem hanya Super Admin yang pernah bisa mendekripsi kolom tersebut.
  4. Pada `HandlesAccountSettings::updatePassword()`, tambahkan `$user->password_encrypted = Crypt::encryptString($request->input('password'));` sebelum `$user->save()` supaya sandi yang dilihat Super Admin selalu sinkron.

#### #3. Celah Keamanan HTML (*Stored XSS*) pada Jawaban FAQ
- **Lokasi File:** `app/Http/Controllers/dataentry/FaqController.php`, `app/Http/Controllers/validator/ValidatorFaqController.php`, `resources/views/mahasiswa/faq.blade.php` (baris 395), `resources/views/guest/faq.blade.php` (baris 227), `resources/views/validator-unit/validasiFAQ.blade.php` (baris 673)
- **Penyebab:** Isian `jawaban` dari editor maupun file Excel disimpan mentah dan ditampilkan tanpa filter memakai `{!! ... !!}` serta `.innerHTML`. Jika terselip tag `<script>` atau atribut seperti `onerror="..."`, kode tersebut langsung dieksekusi oleh browser Validator, Super Admin, dan Mahasiswa.
- **Solusi:**
  1. Buat satu fungsi pembersih HTML ringan (mis. `FaqVersion::sanitizeAnswerHtml(string $html)` memakai `DOMDocument` bawaan PHP) yang **hanya mengizinkan tag format editor** (`<b>`, `<strong>`, `<i>`, `<em>`, `<ol>`, `<ul>`, `<li>`, `<p>`, `<br>`) dan **membuang seluruh atribut HTML** pada tag-tag tersebut.
  2. Pasang pembersih tersebut otomatis di event `FaqVersion::saving()` sehingga semua jalur simpan (input manual, edit, maupun import Excel oleh siapa pun) otomatis bersih dan aman.

#### #4. Menarik/Menolak FAQ Multi-Versi Gagal Menurunkan Versi Lama dari Halaman Mahasiswa
- **Lokasi File:** `app/Http/Controllers/validator/ValidatorFaqController.php` (baris 988–1009), `app/Http/Controllers/PortalController.php` (baris 263–271), `app/Services/FaqSimilarityService.php` (baris 790–809)
- **Penyebab:** Saat `FAQ-0001-V2` diterbitkan, `FAQ-0001-V1` masih berstatus `Terbit`. Ketika Super Admin / Validator Admik menarik FAQ tersebut (`status = Ditolak`), hanya `V2` yang berubah jadi `Ditolak`. Tabel admin mengecek `is_latest = 1` (sehingga terlihat sudah `Ditolak`), tetapi halaman Mahasiswa mengecek `where('status', 'Terbit')` sehingga masih menayangkan jawaban usang `V1`. Sebaliknya, saat `V2` baru dibuat sebagai `Draf`, `is_latest` pindah ke `V2` sehingga FAQ hilang dari hitungan Terbit di Dashboard padahal `V1` masih tayang.
- **Solusi:**
  1. Saat Admin/Validator Admik menarik/menolak FAQ di `updateStatus()` (`status = Ditolak`), ubah juga versi sebelumnya yang masih `Terbit` pada FAQ tersebut agar benar-benar turun dari halaman publik (atau simpan penanda riwayat versi terbit secara terpisah dari status aktif).
  2. Untuk penghitungan statistik & daftar "FAQ Terbit", hitung FAQ yang **memiliki versi aktif `Terbit`** agar pembuatan Draf Versi 2 tidak membuat FAQ Versi 1 seolah-olah hilang dari Dashboard.

#### #5. Menghapus Draf Versi 2 oleh Data Entry Ikut Menghapus Versi 1 yang Sedang Tayang
- **Lokasi File:** `app/Http/Controllers/dataentry/FaqController.php` (baris 1453–1474)
- **Penyebab:** `destroy()` hanya memeriksa status `latest_version`. Jika `V1` sudah `Terbit` lalu Data Entry membuat `V2` berstatus `Draf` (atau `Ditolak`) dan klik **Hapus**, perintah `$faq->versions()->delete(); $faq->delete();` menghapus seluruh FAQ beserta `V1` yang sedang dibaca mahasiswa.
- **Solusi:**
  1. Cek apakah FAQ tersebut memiliki versi lain yang berstatus `Diterima` atau `Terbit`.
  2. Jika **ada**, jangan hapus induk `tfaqs`-nya — hapus **hanya baris versi `Draf`/`Ditolak` terbaru** tersebut, lalu jalankan `FaqVersion::syncLatestFlag($faq->id)` sehingga FAQ kembali menunjuk ke versi `Terbit` sebelumnya dengan aman.
  3. Jika **belum pernah** ada versi `Diterima`/`Terbit` (murni FAQ baru), barulah hapus FAQ beserta versinya seperti biasa.

#### #6. Simpan Draf Revisi Langsung Mengubah Kalimat Pertanyaan & Kata Kunci di Halaman Mahasiswa
- **Lokasi File:** `app/Http/Controllers/dataentry/FaqController.php` (baris 1318–1321, 1421), `app/Http/Controllers/validator/ValidatorFaqController.php` (baris 1419–1422, 1472)
- **Penyebab:** `pertanyaan` dan `tags` disimpan langsung di tabel induk `tfaqs`, sehingga saat menyimpan Draf Versi 2, teks pertanyaan dan tag pada Versi 1 yang sedang tayang langsung ikut terganti tanpa validasi.
- **Solusi:** Terapkan **Opsi A** (kunci kalimat pertanyaan pada FAQ yang sudah pernah `Terbit`) atau **Opsi B** (tahan perubahan pertanyaan di tabel versi sampai Versi 2 resmi `Terbit`) sesuai pilihan Anda pada Bagian 3.

#### #7. Endpoint `submitSingleFaq` Data Entry Bisa Menjatuhkan FAQ yang Sudah `Terbit`
- **Lokasi File:** `app/Http/Controllers/dataentry/FaqController.php` (baris 301–356)
- **Penyebab:** `POST /data-entry/pengajuan-faq/{id}/submit` tidak memeriksa status versi saat ini sebelum mengubahnya menjadi `Menunggu Validasi Unit`/`Admik`.
- **Solusi:** Tambahkan pengecekan di awal `submitSingleFaq()`: hanya izinkan pengajuan jika status `latest_version` adalah `Draf` atau `Ditolak`. Tolak dengan pesan peringatan bila statusnya sudah `Menunggu Validasi`, `Diterima`, atau `Terbit`.

#### #8. Celah Lompat Tahap Validasi pada `updateStatus()` & Pengunci Edit Tahap Admik
- **Lokasi File:** `app/Http/Controllers/validator/ValidatorFaqController.php` (baris 973–1009 dan baris 1381–1385)
- **Penyebab:**
  1. Pada `updateStatus()`, Validator Admik dapat langsung mengubah FAQ fakultas yang masih `Draf` (bahkan tanpa Kata Kunci) atau masih `Menunggu Validasi Unit` menjadi `Terbit`, melompati persetujuan Validator Unit.
  2. Pada `ValidatorFaqController::update()`, sistem lupa mengecek apakah FAQ sedang berstatus `Menunggu Validasi Admik` bagi Validator Unit (padahal di `edit()` sudah dikunci).
- **Solusi:**
  1. Di `updateStatus()`, wajibkan FAQ memiliki minimal 1 Kata Kunci sebelum menjadi `Diterima`/`Terbit`, dan bagi Validator Admik hanya izinkan perubahan pada FAQ yang sudah mencapai tahap Admik (`Menunggu Validasi Admik`, `Diterima`, atau `Terbit`).
  2. Di `ValidatorFaqController::update()`, tambahkan pengecekan kunci `Menunggu Validasi Admik` bagi Validator Unit sama seperti di `edit()`. *(Hak `destroy()` FAQ unit sendiri oleh Validator Unit tetap diizinkan sesuai keputusan Anda).*

#### #9. Kepemilikan Per-Unit untuk Edit/Hapus `Kata Kunci` & `Sumber Pustaka`, Plus Perbaikan Batas Link 60 Karakter
- **Lokasi File:** `app/Http/Controllers/dataentry/FaqController.php` (baris 1577–1887), `app/Http/Controllers/validator/ValidatorFaqController.php` (baris 1903–2193), `database/migrations/`
- **Penyebab:** Tabel `ttag` dan `tdaftarpustaka` belum memiliki kolom unit pembuat (`tDirektorat_id`), sehingga unit mana pun bisa mengedit/menghapus milik unit lain. Selain itu kolom `link VARCHAR(60)` memotong URL panjang hingga rusak, dan unggahan dokumen belum membatasi tipe file (`mimes`).
- **Solusi (Sesuai Keputusan Anda):**
  1. Buat migration ringan menambah kolom `tDirektorat_id` pada `ttag` dan `tdaftarpustaka` (data lama diisi unit Direktorat Akademik), sekaligus memperlebar `tdaftarpustaka.link` dari `VARCHAR(60)` menjadi `VARCHAR(500)`.
  2. Saat staf menambah/mengimpor Kata Kunci atau Sumber Pustaka, simpan `tDirektorat_id` sesuai unit staf yang login.
  3. Untuk aksi **Edit & Hapus**:
     - **Validator Admik & Super Admin:** boleh mengedit dan menghapus semua item lintas unit.
     - **Staf Unit (Data Entry / Validator Unit):** hanya boleh mengedit dan menghapus item dengan `tDirektorat_id` milik unitnya sendiri, dan tolak penghapusan/penggantian bila item tersebut sedang dipakai oleh FAQ milik unit lain.
  4. Tambahkan validasi tipe berkas `mimes:pdf,doc,docx,png,jpg,jpeg` pada unggahan dokumen Sumber Pustaka.

#### #10. File PDF `MEDIUMBLOB` Ikut Ditarik ke RAM Server di Setiap Buka Halaman Mahasiswa & Guest
- **Lokasi File:** `app/Http/Controllers/PortalController.php` (baris 263–271), `app/Http/Controllers/GuestController.php` (baris 51–59), `app/Services/FaqSimilarityService.php` (baris 796), `app/Http/Controllers/dataentry/FaqController.php` (baris 496, 1253, 1685)
- **Penyebab:** Pemanggilan `'versions.daftarPustaka'` dan `DaftarPustaka::get()` melakukan `SELECT * FROM tdaftarpustaka`, sehingga seluruh biner PDF (`MEDIUMBLOB` hingga 10 MB per file) dimuat ke RAM PHP hanya untuk mengecek apakah kolom `upload` terisi atau tidak.
- **Solusi Paling Ringkas (Tanpa Perlu Bongkar Struktur File):**
  - Buat scope pada model `DaftarPustaka::scopeSummary($q)` yang hanya memilih `id, judul, link, tDirektorat_id` ditambah ekspresi ringan `CASE WHEN upload IS NOT NULL AND OCTET_LENGTH(upload) > 0 THEN 1 ELSE 0 END as has_upload`.
  - Gunakan scope tersebut di semua halaman daftar & relasi FAQ, sehingga kolom biner `upload` **hanya** dibaca dari database ketika pengguna benar-benar mengklik tombol **Lihat / Unduh Dokumen** (`viewPustaka` / `downloadPustaka`). Pemakaian RAM langsung turun dari ratusan MB menjadi beberapa KB saja.

#### #11. File `storage/storage.zip` Masuk ke Git & `trustProxies('*')` Membuka Bypass Batas Login
- **Lokasi File:** `storage/storage.zip`, `.gitignore`, `bootstrap/app.php` (baris 16)
- **Penyebab:** `storage/storage.zip` berisi file session dan `laravel.log` (2 MB) yang ikut terlacak di Git. Di `bootstrap/app.php`, `trustProxies(at: '*')` mengizinkan siapa saja memalsukan header `X-Forwarded-For` untuk melewati batas 5x gagal login per menit.
- **Solusi:**
  1. Lepas `storage/storage.zip` dari Git (`git rm --cached storage/storage.zip`) dan tambahkan `/storage/*.zip` ke `.gitignore`.
  2. Ubah `trustProxies` di `bootstrap/app.php` agar membaca `env('TRUSTED_PROXIES')` (dan hanya memakai `'*'` jika variabel tersebut memang diatur untuk keperluan lokal/ngrok).

---

### Kelompok 2: PENTING UNTUK KEANDALAN SISTEM (Should Fix)

#### #12. Fitur "Nonaktifkan Unit / Fakultas" Belum Memblokir Akses Staf Unit Tersebut
- **Lokasi File:** `app/Http/Controllers/AuthController.php` (baris 49–55), `app/Http/Middleware/RoleMiddleware.php` (baris 20–23), `app/Http/Controllers/superadmin/PenggunaAksesController.php` (baris 1806–1810)
- **Penyebab:** Saat unit dinonaktifkan (`tdirektorat.is_active = false`), sistem hanya mengecek status aktif user (`tusers.is_active`), belum mengecek status aktif unitnya.
- **Solusi:** Tambahkan pengecekan `$user->direktorat && !$user->direktorat->is_active` pada `AuthController::login()` dan `RoleMiddleware` untuk menolak akses staf dari unit nonaktif dengan pesan jelas, serta sembunyikan unit nonaktif dari pilihan pembuatan akun staf baru.

#### #13. Rapikan Alur Portal Mahasiswa (`/mahasiswa` Tanpa NRP, Bocornya Judul Draf di `/riwayat`, & Proteksi `log-access`)
- **Lokasi File:** `app/Http/Controllers/PortalController.php` (baris 240–253, 364–368, 427–591), `routes/web.php` (baris 62)
- **Penyebab:**
  1. `/mahasiswa` bisa dibuka tanpa NRP.
  2. `/mahasiswa/{id}/riwayat` tidak memfilter FAQ yang sudah `Terbit`, sehingga judul pertanyaan `Draf` bisa terlihat.
  3. `POST /mahasiswa/log-access` belum diberi `throttle`, belum memvalidasi apakah `faq_id` benar-benar `Terbit`, dan selalu memindai ulang seluruh tabel `tlogmahasiswa` di setiap klik.
- **Solusi:**
  1. **Sesuai keputusan Anda:** Di awal `PortalController::faq()`, jika `!session('kode_fakultas')` atau `session('is_guest')`, langsung `redirect()->route('portal')`.
  2. Di `faqHistory()`, tambahkan `->whereHas('versions', fn ($q) => $q->where('status', 'Terbit'))` sebelum `findOrFail($id)`.
  3. Tambahkan `->middleware('throttle:60,1')` pada route `faq.log-access`, pastikan `faq_id` yang dicatat hanya FAQ yang punya versi `Terbit`, dan hitung ulang statistik hanya untuk `faq_id` yang baru berinteraksi.

#### #14. Pengaman Sesama Validator Admik & Cegah Salah Ubah Role Akun Sendiri
- **Lokasi File:** `app/Http/Controllers/superadmin/PenggunaAksesController.php` (baris 1751–1756, 1984–2000)
- **Penyebab:** Validator Admik saat ini bisa mengedit/menonaktifkan/menghapus sesama akun Validator Admik lain dan bisa menurunkan role/unit akunnya sendiri.
- **Solusi:** Di `assertCanManageTargetUser()`, larang Validator Admik mengelola akun Validator Admik lain (hanya Super Admin yang berhak mengelola Validator Admik), dan tolak perubahan `tRoles_id` maupun `tDirektorat_id` pada akun milik sendiri.

#### #15. Cegah Bentrok Nomor Urut `FAQ-XXXX` Saat Dua Staf Menyimpan Bersamaan & Percepat Import File
- **Lokasi File:** `app/Models/Faq.php` (baris 220–278), `app/Services/FileImportParser.php` (baris 486)
- **Penyebab:** `Faq::generateNextId()` membaca semua ID tanpa penguncian transaksi (*lock*), dan `mapRowsToFaqPreview()` memanggil pencarian kandidat berulang di setiap baris Excel.
- **Solusi:** Gunakan `lockForUpdate()` saat mengambil nomor FAQ berikutnya di dalam transaksi database, serta panggil `$candidates = $similarityService->getCandidateFaqs()` satu kali sebelum perulangan baris di `FileImportParser::mapRowsToFaqPreview()`.

#### #16. Hapus Data Dummy Otomatis di Halaman Pratinjau Unggahan & Route `/simulator` yang Error 500
- **Lokasi File:** `app/Http/Controllers/dataentry/FaqController.php` (baris 525–606), `app/Http/Controllers/validator/ValidatorFaqController.php` (baris 1533–1558), `routes/web.php` (baris 19–55)
- **Penyebab:** Membuka `/pratinjau-unggah` saat session kosong mengisi 1–5 FAQ contoh ke session yang bisa ikut tersimpan ke DB; route `/simulator` menunjuk ke file `base_path('index.php')` yang tidak ada.
- **Solusi:** Jika `session('uploaded_faqs')` kosong, langsung redirect kembali ke halaman `buat-faq` dengan pesan pemberitahuan; hapus route `/simulator`.

#### #17. Gabungkan ~900 Baris Kode Duplikat Antara `DataEntry\FaqController` dan `ValidatorFaqController`
- **Lokasi File:** `app/Http/Controllers/dataentry/FaqController.php` & `app/Http/Controllers/validator/ValidatorFaqController.php`
- **Penyebab:** Seluruh kode Kata Kunci, Sumber Pustaka, dan Pratinjau Import ditulis kembar di dua controller besar (>4.100 baris total), sehingga rawan tidak kompak saat aturan kepemilikan unit (#9) diterapkan.
- **Solusi:** Pindahkan logika Kata Kunci, Sumber Pustaka, dan Pratinjau Import ke trait/controller bersama (persis seperti pola `HandlesAccountSettings` pada Pengaturan Akun).

#### #18. Tambahkan Pengujian Otomatis (Automated Test) untuk Alur Validasi & Hak Akses Role
- **Lokasi File:** `tests/Feature/`
- **Penyebab:** Belum ada test otomatis yang menguji Dashboard Super Admin, alur validasi 2 tahap, dan isolasi hak akses antar-unit.
- **Solusi:** Buat satu file test `tests/Feature/WorkflowAndAccessAuditTest.php` yang menguji poin-poin kritis (#1 s.d. #14) agar tidak pernah rusak lagi di kemudian hari.

---

### Kelompok 3: KEBERSIHAN KODE & KOMPATIBILITAS DEPLOYMENT (Nice to Have)

#### #19. Perbaiki Huruf Besar-Kecil Path Logo (Agar Tidak 404 di Server Linux), QR Lokal, & Bersihkan File Yatim
- **Lokasi File:** `resources/views/portal/portal.blade.php` (baris 30), `resources/views/layanan/kontak.blade.php` (baris 153, 198), serta file-file tak terpakai
- **Penyebab & Solusi:**
  1. **Huruf besar-kecil nama file logo:** Ubah `images/logo/logo-KMS.png` menjadi `images/logo/Logo-KMS.png` sesuai nama file asli di folder `public/images/logo/Logo-KMS.png` (Windows tidak membedakan huruf besar-kecil, tetapi server hosting Linux akan menampilkan gambar pecah/404).
  2. **QR WhatsApp Kontak:** Buat QR code secara lokal (offline SVG/JS) agar tidak gagal tampil ketika internet luar atau `api.qrserver.com` terblokir di jaringan kampus.
  3. **Bersihkan file yatim (~1.440 baris) bila sudah tidak direncanakan dipakai:** `DashboardSupAdminController.php` (kosong), `resources/views/validator/dashboard.blade.php` (tidak pernah di-render), `FaqSeederReady.php` (duplikat seeder), `FormPertanyaanCs.php`, `Snapshot.php`, `RiwayatImport.php`, `FaqRetrieverInterface.php`, `SemanticRetrieverInterface.php`, dan `public/style/*`.

---

## 6. Urutan Eksekusi Perbaikan yang Disarankan

Jika Anda ingin perbaikan mulai dikerjakan, urutan paling aman dan minim risiko adalah:

1. **Tahap 1 — Darurat & Keamanan (Poin #1, #2, #3, #11):** Hidupkan kembali Dashboard Super Admin, kunci lihat password hanya untuk Super Admin + sinkronisasi ganti sandi, pasang sanitasi HTML jawaban FAQ, dan bersihkan `storage.zip` + proxy.
2. **Tahap 2 — Keutuhan Alur Multi-Versi & Role (Poin #4, #5, #6, #7, #8, #12, #13, #14):** Rapikan penarikan FAQ multi-versi, hapus draf V2 tanpa merusak V1, kunci/tahan edit pertanyaan live, kunci `/mahasiswa` wajib NRP, aktifkan efek nonaktif unit, dan amankan sesama Validator Admik.
3. **Tahap 3 — Kepemilikan Per-Unit Master Data & Performa PDF (Poin #9, #10, #15, #16):** Tambah kepemilikan unit pada Kata Kunci & Sumber Pustaka, perlebar link ke 500 karakter, matikan pemuatan BLOB PDF di halaman publik, dan hapus pratinjau dummy.
4. **Tahap 4 — Perapian Duplikasi & Pengujian Otomatis (Poin #17, #18, #19):** Satukan kode kembar Kata Kunci/Sumber Pustaka, perbaiki huruf path logo, dan tambahkan automated test.
