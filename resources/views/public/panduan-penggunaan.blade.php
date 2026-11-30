<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Penggunaan - KMS (Knowledge Management System)</title>
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/logo/logo-head.png') }}">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Mahasiswa Shared CSS -->
    <link rel="stylesheet" href="{{ asset('css/mahasiswa/style.css') }}">

    <style>
        .guide-shell {
            max-width: 820px;
            margin: 0 auto;
        }
        .guide-list {
            border-top: 1px solid #E5E7EB;
        }
        .guide-item {
            display: flex;
            align-items: flex-start;
            gap: 1.25rem;
            padding: 1.5rem 0;
            border-bottom: 1px solid #E5E7EB;
        }
        .guide-step-num {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #FCEEEF;
            color: #85172C;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 2px;
        }
    </style>
</head>
<body>

@include('partials.public-page-header')

<main class="mhs-container py-5">
    <div class="guide-shell">
        <div class="mb-4">
            <a href="{{ $homeUrl }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold fs-12 d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Daftar FAQ</span>
            </a>
        </div>

        <header class="mb-4 pb-2">
            <h1 class="display-serif fw-bold text-dark mb-2" style="font-size: 2rem;">
                Panduan Penggunaan KMS
            </h1>
            <p class="text-muted fs-14 mb-0" style="line-height: 1.7;">
                Langkah singkat untuk mencari jawaban akademik, melihat sumber resmi, hingga menghubungi petugas layanan akademik di KMS.
            </p>
        </header>

        <div class="guide-list">
            <div class="guide-item">
                <span class="guide-step-num">1</span>
                <div>
                    <h2 class="fw-bold fs-15 text-dark mb-1">Memilih Mode Akses</h2>
                    <p class="fs-13 text-muted mb-0" style="line-height: 1.7;">
                        <strong>Mahasiswa:</strong> Pindai kode QR pada KTM atau ketik 9 digit NRP agar sistem menyesuaikan <em>Rekomendasi FAQ</em> sesuai fakultas dan angkatan Anda.<br>
                        <strong>Tamu (Guest):</strong> Masuk langsung tanpa NRP bagi calon mahasiswa, orang tua, atau pengunjung umum.
                    </p>
                </div>
            </div>

            <div class="guide-item">
                <span class="guide-step-num">2</span>
                <div>
                    <h2 class="fw-bold fs-15 text-dark mb-1">Mencari Jawaban dengan Cepat</h2>
                    <p class="fs-13 text-muted mb-0" style="line-height: 1.7;">
                        Ketik kata kunci atau pertanyaan di kolom pencarian (misalnya <em>"cara mengisi KRS"</em> atau <em>"lupa password Gooaya"</em>), lalu pilih saran pertanyaan atau tekan <strong>Enter</strong> / klik <strong>Cari jawaban</strong>. Anda juga dapat menekan chip kata kunci populer untuk pencarian satu klik.
                    </p>
                </div>
            </div>

            <div class="guide-item">
                <span class="guide-step-num">3</span>
                <div>
                    <h2 class="fw-bold fs-15 text-dark mb-1">Menjelajahi Kategori</h2>
                    <p class="fs-13 text-muted mb-0" style="line-height: 1.7;">
                        Pilih tab di bagian <strong>Jelajahi Kategori</strong> (<em>Rekomendasi FAQ</em>, <em>FAQ Populer</em>, <em>Kategori Umum</em>, <em>Fakultas</em>, <em>Akademik</em>, <em>Biaya &amp; Beasiswa</em>, <em>Praktikum</em>, maupun <em>Tugas Akhir</em>) untuk menelusuri pertanyaan per topik.
                    </p>
                </div>
            </div>

            <div class="guide-item">
                <span class="guide-step-num">4</span>
                <div>
                    <h2 class="fw-bold fs-15 text-dark mb-1">Membaca Sumber Resmi &amp; Riwayat Versi</h2>
                    <p class="fs-13 text-muted mb-0" style="line-height: 1.7;">
                        Klik kotak <strong>Sumber</strong> di dalam jawaban untuk membuka dokumen pedoman resmi rujukannya, atau klik <strong>Riwayat Versi Jawaban</strong> di pojok kiri bawah kartu FAQ untuk melihat pembaruan jawaban dari waktu ke waktu.
                    </p>
                </div>
            </div>

            <div class="guide-item">
                <span class="guide-step-num">5</span>
                <div>
                    <h2 class="fw-bold fs-15 text-dark mb-1">Memberikan Masukan (Feedback)</h2>
                    <p class="fs-13 text-muted mb-0" style="line-height: 1.7;">
                        Di bawah setiap jawaban, klik <strong>Ya, membantu</strong> jika jawaban sudah jelas dan menyelesaikan masalah Anda, atau klik <strong>Belum</strong> agar tim akademik dapat menyempurnakannya.
                    </p>
                </div>
            </div>

            <div class="guide-item">
                <span class="guide-step-num">6</span>
                <div>
                    <h2 class="fw-bold fs-15 text-dark mb-1">Hubungi Petugas &amp; Keamanan Sesi</h2>
                    <p class="fs-13 text-muted mb-0" style="line-height: 1.7;">
                        Jika jawaban belum ditemukan, klik <strong>Hubungi layanan akademik</strong> atau ikon <strong>telepon</strong> di pojok kanan bawah untuk melakukan panggilan suara langsung maupun mengakses QR Hotline WhatsApp. Setelah selesai di perangkat umum/kiosk, klik tombol <strong>Keluar</strong> di pojok kanan atas.
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="mhs-footer">
    <div class="mhs-container py-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 border-bottom border-light">
            <div class="d-flex gap-4">
                <a href="{{ route('public.tentang') }}" class="footer-link">Tentang KMS</a>
                <a href="{{ route('public.panduan') }}" class="footer-link fw-semibold text-dark">Panduan penggunaan</a>
            </div>
        </div>
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3 fs-12 text-muted">
            <span>&copy; {{ date('Y') }} KMS &middot; Knowledge Management System</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
