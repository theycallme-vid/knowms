<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang KMS - Knowledge Management System</title>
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
        .about-shell {
            max-width: 820px;
            margin: 0 auto;
        }
        .about-logo-hero {
            height: 112px;
            width: auto;
            max-width: 100%;
            object-fit: contain;
        }
        @media (max-width: 576px) {
            .about-logo-hero {
                height: 86px;
            }
        }
        .about-feature-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 2rem 3rem;
            padding: 2.25rem 0;
            border-top: 1px solid #E5E7EB;
            border-bottom: 1px solid #E5E7EB;
        }
        @media (max-width: 767.98px) {
            .about-feature-row {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
        }
        .about-feature-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #FCEEEF;
            color: #85172C;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }
    </style>
</head>
<body>

@include('partials.public-page-header')

<main class="mhs-container py-5">
    <div class="about-shell">
        <div class="mb-4">
            <a href="{{ $homeUrl }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1.5 fw-semibold fs-12 d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Daftar FAQ</span>
            </a>
        </div>

        <!-- Centered Logo & Penjelasan -->
        <section class="text-center pb-5">
            <div class="mb-4">
                <img src="{{ asset('images/logo/logo-KMS.png') }}" alt="Logo KMS - Knowledge Management System" class="about-logo-hero mx-auto d-block">
            </div>
            <h1 class="display-serif fw-bold text-dark mb-3" style="font-size: 2.05rem;">
                Tentang KMS UBAYA
            </h1>
            <p class="text-muted fs-15 mx-auto mb-0" style="max-width: 680px; line-height: 1.8;">
                <strong>KMS (Knowledge Management System)</strong> adalah pusat informasi dan tanya-jawab (FAQ) resmi layanan akademik Universitas Surabaya (UBAYA). Sistem ini membantu mahasiswa maupun pengunjung menemukan jawaban seputar akademik, administrasi, keuangan, perpustakaan, hingga layanan kampus secara cepat, akurat, dan terverifikasi.
            </p>
        </section>

        <!-- Poin Keunggulan (Clean Typographic Grid tanpa kotak berlebih) -->
        <section class="about-feature-row">
            <div class="d-flex align-items-start gap-3">
                <div class="about-feature-icon"><i class="bi bi-patch-check"></i></div>
                <div>
                    <h2 class="fw-bold fs-14 text-dark mb-1">Satu Pintu Informasi Resmi</h2>
                    <p class="fs-13 text-muted mb-0" style="line-height: 1.65;">
                        Seluruh jawaban bersumber dari pedoman resmi kampus dan diperiksa oleh tim pengelola sebelum diterbitkan.
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-start gap-3">
                <div class="about-feature-icon"><i class="bi bi-lightning-charge"></i></div>
                <div>
                    <h2 class="fw-bold fs-14 text-dark mb-1">Pencarian Cepat &amp; Praktis</h2>
                    <p class="fs-13 text-muted mb-0" style="line-height: 1.65;">
                        Temukan informasi KRS, presensi, ujian, biaya kuliah, cuti, hingga wisuda tanpa perlu menunggu antrean loket.
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-start gap-3">
                <div class="about-feature-icon"><i class="bi bi-clock-history"></i></div>
                <div>
                    <h2 class="fw-bold fs-14 text-dark mb-1">Riwayat Versi Transparan</h2>
                    <p class="fs-13 text-muted mb-0" style="line-height: 1.65;">
                        Setiap pembaruan kebijakan tercatat rapi melalui fitur Riwayat Versi Jawaban agar pengguna selalu mendapat info terkini.
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-start gap-3">
                <div class="about-feature-icon"><i class="bi bi-headset"></i></div>
                <div>
                    <h2 class="fw-bold fs-14 text-dark mb-1">Terhubung dengan Petugas</h2>
                    <p class="fs-13 text-muted mb-0" style="line-height: 1.65;">
                        Bila jawaban belum ditemukan, pengguna dapat langsung menghubungi petugas akademik via panggilan suara atau Hotline WhatsApp.
                    </p>
                </div>
            </div>
        </section>

        <!-- Pengelola & Aksi -->
        <section class="text-center pt-5">
            <h2 class="fw-bold fs-15 text-dark mb-2">Dikelola Bersama Secara Terintegrasi</h2>
            <p class="fs-13 text-muted mx-auto mb-4" style="max-width: 640px; line-height: 1.75;">
                Konten KMS dikelola oleh <strong>Direktorat Administrasi Akademik (Admik)</strong> bersama seluruh <strong>Unit/Fakultas</strong> di UBAYA melalui proses penyusunan dan validasi berjenjang.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ $homeUrl }}" class="btn-maroon px-4 py-2 fs-13 text-decoration-none">
                    <span>Mulai Cari FAQ</span>
                    <i class="bi bi-search"></i>
                </a>
                <a href="{{ route('public.panduan') }}" class="btn btn-outline-secondary rounded-pill px-4 py-2 fs-13 fw-semibold">
                    <span>Lihat Panduan Penggunaan</span>
                </a>
            </div>
        </section>
    </div>
</main>

<footer class="mhs-footer">
    <div class="mhs-container py-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 border-bottom border-light">
            <div class="d-flex gap-4">
                <a href="{{ route('public.tentang') }}" class="footer-link fw-semibold text-dark">Tentang KMS</a>
                <a href="{{ route('public.panduan') }}" class="footer-link">Panduan penggunaan</a>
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
