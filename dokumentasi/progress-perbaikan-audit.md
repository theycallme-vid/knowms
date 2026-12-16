# Progress Perbaikan Audit Sistem KnowMS

File ini melacak progres perbaikan berdasarkan 24 temuan pada `Laporan-Audit-Sistem-KnowMS-Final.pdf`.
Keterangan status: `[x]` Selesai, `[ ]` Belum dikerjakan, `[!]` Membutuhkan eksekusi lokal / keputusan tambahan.

---

## Catatan Verifikasi Awal
- `#2` (`pengajuanFaq` `$scope`): `[x]` Sudah bersih di `app/Http/Controllers/dataentry/FaqController.php:L291` (tinggal ditambah test pada Fase D).

---

## FASE A — Paling Krusial (Keamanan RCE, Bug Tim, Multi-Versi)
- [x] **#1** Celah RCE unggah foto profil (`HandlesAccountSettings.php`, `.htaccess`, `.gitignore`)
- [x] **#10** Bug `&amp;amp;nbsp;` & karakter `&` pada jawaban FAQ teks polos (`FaqVersion.php`)
- [x] **#11** Keputusan tim: Super Admin murni *monitoring*, hapus aksi *override*/tolak FAQ (`routes/web.php`, `ValidatorFaqController.php`, `superadmin/daftarFAQ.blade.php`)
- [x] **#12** Switch *"Langsung Aktifkan"* dimatikan saat Tambah Unit & Tambah Pengguna tetap tersimpan Aktif (`PenggunaAksesController.php`, `kelola-unit.blade.php`, `pengguna&akses.blade.php`)
- [x] **#5** Multi-versi `V1 Terbit + V2 Draf` di Daftar FAQ (`Faq.php` `whereLatestVersionIn` & `countLatestByStatus`, serta `ValidatorFaqController.php` `updateStatus`)

## FASE B — Keamanan Lanjutan, Concurrency & Kios Kampus
- [x] **#7** Sandi asli Super Admin terenkripsi & konsistensi aturan password (`User.php`, `PenggunaAksesController.php`, `HandlesAccountSettings.php`, `UserSeeder.php`)
- [x] **#8** Header injection `downloadPustaka` & cek HTTPS `AppServiceProvider` (`dataentry/FaqController.php`, `AppServiceProvider.php`)
- [x] **#4** Publikasi terjadwal CLI argumen `$force = true` (`routes/console.php`)
- [x] **#6** Bungkus `store()` satuan FAQ dalam `DB::transaction()` + `lockForUpdate` (`dataentry/FaqController.php`, `ValidatorFaqController.php`)
- [x] **#9** Auto-logout kios kampus di 4 halaman publik lainnya (`public-idle-timeout.blade.php`, `PortalController.php`, `LayananAkademikController.php`, 4 views)

## FASE C — Perbaikan UI/UX Lintas Peran
- [x] **#22** Konfirmasi SweetAlert2 pada tombol cepat on/off Unit & Akun (`kelola-unit.blade.php`, `pengguna&akses.blade.php` ×3)
- [x] **#13** Tombol *"Unggah File"* impor massal di Sumber Pustaka (`validator/sumberpustaka.blade.php`, `dataentry/sumberpustaka.blade.php`)
- [x] **#14** Sinkronisasi UI Pengguna & Akses Validator Admik & Validator Unit (`validator/pengguna&akses.blade.php`, `validator-unit/pengguna&akses.blade.php`)
- [x] **#15** Hapus kartu mati *"Panggilan konsultasi / Alert Call"* (`superadmin/dashboard.blade.php`, `PenggunaAksesController.php`, `log-aktivitas.blade.php`, `tentang-kms.blade.php`, `README.md`)
- [x] **#16** Tautan mati `href="#"`, *"Ingat Saya"*, logo Mahasiswa, & `WHATSAPP_HOTLINE` (`login.blade.php`, `riwayat-jawaban.blade.php`, `mahasiswa/faq.blade.php`, `layanan/kontak.blade.php`, `.env.example`)
- [x] **#17** Hapus 5 FAQ dummy saat 0 FAQ terbit (`mahasiswa/faq.blade.php`, `guest/faq.blade.php`)
- [x] **#18** Perbaiki SweetAlert2 `&quot;` & `onclick` `addslashes` (`katakunci.blade.php`, `sumberpustaka.blade.php`, `buatfaq.blade.php`, `preview.blade.php`, `daftarFAQ.blade.php`)

## FASE D — Polish, Tes, Dead Code & Kesiapan SQL Final
- [x] **#23** Kata kunci di Riwayat Versi tampil sekali di header FAQ induk (`riwayat-jawaban.blade.php`)
- [x] **#24** Tangkap `PostTooLargeException` dengan pesan ramah Bahasa Indonesia (`bootstrap/app.php`)
- [x] **#19** Tambah tes PHPUnit untuk semua perbaikan kritis (`WorkflowAndAuditFixesTest.php`)
- [!] **#20** Optimasi cache korpus `FaqSimilarityService` *(ditunda opsional demi stabilitas menjelang pengumpulan)*
- [x] **#21 (Dead Code Aman)** Hapus `SemanticRetrieverInterface.php` & hook/metode matinya di `FaqSimilarityService.php` *(penggabungan 13 Blade kembar ditunda opsional demi stabilitas menjelang pengumpulan)*
- [!] **#3** Ekspor ulang `database/knowms.sql` *(tidak dijalankan otomatis agar database lokal saat ini tidak terhapus)*:
  1. Pada database uji/bersih, jalankan: `php artisan migrate:fresh --seed`
  2. Ekspor ulang ke `database/knowms.sql` lewat `mysqldump` / phpMyAdmin sebelum upload final.
  3. Bila masih ada data FAQ lama di DB lokal yang telanjur mengandung `&amp;amp;nbsp;`, perbaiki/simpan ulang isi jawabannya melalui UI Edit (bug #10 sudah mencegah pengulangan ke depannya).

---

## Ringkasan File yang Diubah (Siap Oper / Review)
- `.gitignore`, `.env.example`, `README.md`, `bootstrap/app.php`, `routes/web.php`, `routes/console.php`
- `app/Providers/AppServiceProvider.php`
- `app/Models/User.php`, `app/Models/Faq.php`, `app/Models/FaqVersion.php`
- `app/Http/Controllers/Concerns/HandlesAccountSettings.php`
- `app/Http/Controllers/dataentry/FaqController.php`
- `app/Http/Controllers/validator/ValidatorFaqController.php`
- `app/Http/Controllers/superadmin/PenggunaAksesController.php`
- `app/Http/Controllers/PortalController.php`, `app/Http/Controllers/LayananAkademikController.php`
- `app/Services/FaqSimilarityService.php` *(dan penghapusan `app/Contracts/Search/SemanticRetrieverInterface.php`)*
- `database/seeders/UserSeeder.php`
- `resources/views/partials/public-idle-timeout.blade.php` *(baru)*
- `resources/views/auth/login.blade.php`
- `resources/views/mahasiswa/faq.blade.php`, `resources/views/mahasiswa/riwayat-jawaban.blade.php`, `resources/views/guest/faq.blade.php`
- `resources/views/public/tentang-kms.blade.php`, `resources/views/public/panduan-penggunaan.blade.php`, `resources/views/layanan/kontak.blade.php`
- `resources/views/superadmin/dashboard.blade.php`, `resources/views/superadmin/daftarFAQ.blade.php`, `resources/views/superadmin/log-aktivitas.blade.php`, `resources/views/superadmin/pengguna&akses.blade.php`
- `resources/views/validator/kelola-unit.blade.php`, `resources/views/validator/pengguna&akses.blade.php`, `resources/views/validator-unit/pengguna&akses.blade.php`
- `resources/views/validator/sumberpustaka.blade.php`, `resources/views/dataentry/sumberpustaka.blade.php`
- `resources/views/validator/katakunci.blade.php`, `resources/views/dataentry/katakunci.blade.php`
- `resources/views/validator/buatfaq.blade.php`, `resources/views/dataentry/buatfaq.blade.php`
- `resources/views/validator/preview.blade.php`, `resources/views/dataentry/preview.blade.php`
- `resources/views/validator/daftarFAQ.blade.php`, `resources/views/validator-unit/daftarFAQ.blade.php`, `resources/views/dataentry/daftarFAQ.blade.php`
- `tests/Feature/WorkflowAndAuditFixesTest.php`

---

## Hasil Verifikasi Terakhir
- `php artisan test` (seluruh suite Unit & Feature): **47 passed (380 assertions), 0 failed** (durasi 3,64 detik).
- Seluruh file PHP yang diubah lulus `php -l` tanpa error sintaks.
- Pencarian `resources/views` memastikan tidak ada lagi pola `"{{ session(` atau `addslashes(` di JS inline.
