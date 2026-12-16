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
        html {
            scroll-behavior: smooth;
        }

        .guide-shell {
            width: 100%;
            margin: 0 auto;
        }

        /* Breadcrumb & Top Utility */
        .guide-breadcrumb {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.45rem;
            font-size: 0.78rem;
            color: #64748B;
        }

        .guide-breadcrumb a {
            color: #475569;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.15s ease;
        }

        .guide-breadcrumb a:hover {
            color: var(--brand-maroon);
        }

        .guide-breadcrumb .current {
            color: #0F172A;
            font-weight: 600;
        }

        /* Compact SaaS Header Card */
        .guide-header-card {
            background: #FFFFFF;
            border: 1px solid #E8ECEF;
            border-radius: 18px;
            padding: 1.65rem 1.85rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }

        .guide-eyebrow {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--brand-maroon);
            margin-bottom: 0.45rem;
        }

        .guide-title {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0F172A;
            line-height: 1.25;
            margin-bottom: 0.55rem;
        }

        .guide-subtitle {
            font-size: 0.875rem;
            color: #475569;
            line-height: 1.65;
            max-width: 600px;
            margin-bottom: 0;
        }

        /* Minimalist Header Visual Flow */
        .guide-header-visual {
            background: #F8F9FB;
            border: 1px solid #E8ECEF;
            border-radius: 14px;
            padding: 0.9rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
        }

        .guide-visual-row {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            background: #FFFFFF;
            border: 1px solid #ECEFF3;
            border-radius: 10px;
            padding: 0.5rem 0.75rem;
            font-size: 0.76rem;
            color: #1E293B;
            font-weight: 500;
        }

        .guide-visual-row i {
            color: var(--brand-maroon);
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .guide-visual-tag {
            margin-left: auto;
            font-size: 0.68rem;
            font-weight: 600;
            color: #64748B;
            background: #F1F5F9;
            padding: 0.14rem 0.48rem;
            border-radius: 9999px;
            white-space: nowrap;
        }

        /* Step Quick Navigation */
        .guide-step-nav {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 0.6rem;
            margin-top: 1.25rem;
            margin-bottom: 1.75rem;
        }

        .guide-nav-pill {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.62rem 0.8rem;
            background: #FFFFFF;
            border: 1px solid #E8ECEF;
            border-radius: 12px;
            text-decoration: none;
            color: #334155;
            font-size: 0.78rem;
            font-weight: 600;
            transition: border-color 0.18s ease, background-color 0.18s ease, color 0.18s ease, transform 0.18s ease;
            min-width: 0;
        }

        .guide-nav-pill:hover,
        .guide-nav-pill.is-active {
            border-color: rgba(133, 23, 44, 0.38);
            background: #FCEEEF;
            color: var(--brand-maroon);
            transform: translateY(-1px);
        }

        .guide-nav-num {
            width: 24px;
            height: 24px;
            border-radius: 7px;
            background: #F1F5F9;
            color: #475569;
            font-size: 0.7rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: background-color 0.18s ease, color 0.18s ease;
        }

        .guide-nav-pill:hover .guide-nav-num,
        .guide-nav-pill.is-active .guide-nav-num {
            background: var(--brand-maroon);
            color: #FFFFFF;
        }

        .guide-nav-label {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Guide Cards Grid */
        .guide-cards-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.25rem;
            align-items: start;
        }

        @media (max-width: 1359.98px) {
            .guide-cards-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .guide-card {
            background: #FFFFFF;
            border: 1px solid #E8ECEF;
            border-radius: 16px;
            padding: 1.4rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            scroll-margin-top: 90px;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }

        .guide-card:hover {
            border-color: #CBD5E1;
            box-shadow: 0 8px 24px -10px rgba(15, 23, 42, 0.08);
        }

        .guide-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .guide-step-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.71rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: var(--brand-maroon);
            background: #FCEEEF;
            border: 1px solid #F8D7DA;
            padding: 0.24rem 0.65rem;
            border-radius: 9999px;
        }

        .guide-card-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #F8F9FB;
            border: 1px solid #E8ECEF;
            color: var(--brand-maroon);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .guide-card-title {
            font-size: 1.04rem;
            font-weight: 700;
            color: #0F172A;
            line-height: 1.35;
            margin-bottom: 0.45rem;
        }

        .guide-card-body {
            font-size: 0.835rem;
            color: #475569;
            line-height: 1.65;
        }

        .guide-card-body strong {
            color: #0F172A;
        }

        .guide-action-highlight {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            font-size: 0.77rem;
            font-weight: 500;
            color: #1E293B;
            background: #F8F9FB;
            border-left: 3px solid var(--brand-maroon);
            border-radius: 0 8px 8px 0;
            padding: 0.55rem 0.75rem;
            line-height: 1.5;
        }

        .guide-action-highlight i {
            color: var(--brand-maroon);
            margin-top: 2px;
            flex-shrink: 0;
        }

        /* Mockup UI Containers */
        .guide-mockup {
            background: #F8F9FB;
            border: 1px solid #E8ECEF;
            border-radius: 12px;
            padding: 0.85rem;
            font-size: 0.76rem;
        }

        .guide-mockup-label {
            font-size: 0.66rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748B;
            margin-bottom: 0.55rem;
        }

        /* Mockup 1: Mode Akses */
        .mock-access-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.55rem;
        }

        .mock-access-box {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 9px;
            padding: 0.55rem 0.65rem;
        }

        .mock-access-box.is-primary {
            border-color: rgba(133, 23, 44, 0.35);
            background: #FFFDFD;
        }

        .mock-nrp-field {
            margin-top: 0.4rem;
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            padding: 0.25rem 0.45rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.7rem;
            color: #334155;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Mockup 2: Search */
        .mock-search-bar {
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 9999px;
            padding: 0.28rem 0.3rem 0.28rem 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }

        .mock-search-btn {
            margin-left: auto;
            background: var(--brand-maroon);
            color: #FFFFFF;
            border-radius: 9999px;
            padding: 0.24rem 0.65rem;
            font-size: 0.68rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .mock-chip-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            margin-top: 0.55rem;
        }

        .mock-chip {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 9999px;
            padding: 0.18rem 0.55rem;
            font-size: 0.68rem;
            font-weight: 500;
            color: #334155;
        }

        .mock-chip.active {
            background: #FCEEEF;
            border-color: #F8D7DA;
            color: var(--brand-maroon);
            font-weight: 600;
        }

        /* Mockup 4: Sumber & Riwayat */
        .mock-faq-preview {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 9px;
            padding: 0.65rem 0.75rem;
        }

        .mock-source-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: #F1F5F9;
            border: 1px solid #CBD5E1;
            border-radius: 7px;
            padding: 0.22rem 0.55rem;
            font-size: 0.69rem;
            font-weight: 600;
            color: #0F172A;
        }

        .mock-version-link {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.69rem;
            font-weight: 600;
            color: var(--brand-maroon);
        }

        /* Mockup 5: Feedback */
        .mock-feedback-bar {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 9px;
            padding: 0.55rem 0.75rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .mock-fb-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            border-radius: 9999px;
            padding: 0.24rem 0.65rem;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .mock-fb-yes {
            background: #ECFDF5;
            color: #047857;
            border: 1px solid #A7F3D0;
        }

        .mock-fb-no {
            background: #FFFFFF;
            color: #475569;
            border: 1px solid #CBD5E1;
        }

        /* Mockup 6: Support & Session */
        .mock-support-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .mock-support-pill {
            flex: 1 1 140px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 9px;
            padding: 0.45rem 0.65rem;
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.71rem;
            font-weight: 600;
            color: #1E293B;
        }

        .mock-support-pill i {
            color: var(--brand-maroon);
            font-size: 0.88rem;
        }

        /* Bottom Action Strip */
        .guide-footer-cta {
            margin-top: 1.75rem;
            background: #FFFFFF;
            border: 1px solid #E8ECEF;
            border-radius: 16px;
            padding: 1.25rem 1.5rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1199.98px) {
            .guide-step-nav {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 991.98px) {
            .guide-cards-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 767.98px) {
            .guide-header-card {
                padding: 1.25rem;
            }
            .guide-title {
                font-size: 1.45rem;
            }
            .guide-step-nav {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.5rem;
            }
            .mock-access-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 479.98px) {
            .guide-step-nav {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

@include('partials.public-page-header')

<main class="mhs-container py-4 py-lg-5">
    <div class="guide-shell">

        <!-- Breadcrumb & Back Action -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <nav class="guide-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ $homeUrl }}"><i class="bi bi-house-door me-1"></i>Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="current">Panduan Penggunaan</span>
            </nav>

            <a href="{{ $homeUrl }}" class="btn btn-sm btn-outline-secondary bg-white rounded-pill px-3 py-1.5 fw-semibold fs-12 d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Daftar FAQ</span>
            </a>
        </div>

        <!-- A. Header Panduan (Minimalist Academic SaaS) -->
        <header class="guide-header-card">
            <div class="row align-items-center g-4">
                <div class="col-12 col-lg-8">
                    <div class="guide-eyebrow">KMS &middot; Knowledge Management System</div>
                    <h1 class="guide-title">Panduan Penggunaan KMS</h1>
                    <p class="guide-subtitle">
                        Pelajari cara menemukan jawaban akademik, melihat sumber resmi, dan menghubungi petugas layanan melalui KMS.
                    </p>
                </div>
                <div class="col-12 col-lg-4 d-none d-lg-block">
                    <div class="guide-header-visual" aria-hidden="true">
                        <div class="guide-visual-row">
                            <i class="bi bi-qr-code-scan"></i>
                            <span>Masuk KTM / NRP atau Tamu</span>
                            <span class="guide-visual-tag">Langkah 1</span>
                        </div>
                        <div class="guide-visual-row">
                            <i class="bi bi-search"></i>
                            <span>Cari &amp; Verifikasi Sumber Resmi</span>
                            <span class="guide-visual-tag">Langkah 2–4</span>
                        </div>
                        <div class="guide-visual-row">
                            <i class="bi bi-headset"></i>
                            <span>Beri Masukan atau Hubungi Petugas</span>
                            <span class="guide-visual-tag">Langkah 5–6</span>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- B. Navigasi Langkah Cepat -->
        <nav class="guide-step-nav" aria-label="Navigasi langkah panduan">
            <a href="#langkah-1" class="guide-nav-pill is-active" data-step-target="langkah-1">
                <span class="guide-nav-num">01</span>
                <span class="guide-nav-label">Akses KMS</span>
            </a>
            <a href="#langkah-2" class="guide-nav-pill" data-step-target="langkah-2">
                <span class="guide-nav-num">02</span>
                <span class="guide-nav-label">Cari Jawaban</span>
            </a>
            <a href="#langkah-3" class="guide-nav-pill" data-step-target="langkah-3">
                <span class="guide-nav-num">03</span>
                <span class="guide-nav-label">Jelajahi Kategori</span>
            </a>
            <a href="#langkah-4" class="guide-nav-pill" data-step-target="langkah-4">
                <span class="guide-nav-num">04</span>
                <span class="guide-nav-label">Verifikasi Sumber</span>
            </a>
            <a href="#langkah-5" class="guide-nav-pill" data-step-target="langkah-5">
                <span class="guide-nav-num">05</span>
                <span class="guide-nav-label">Feedback</span>
            </a>
            <a href="#langkah-6" class="guide-nav-pill" data-step-target="langkah-6">
                <span class="guide-nav-num">06</span>
                <span class="guide-nav-label">Bantuan</span>
            </a>
        </nav>

        <!-- C. Visual Guide Cards (6 Langkah) -->
        <section class="guide-cards-grid" aria-label="Langkah penggunaan KMS">

            <!-- Langkah 1: Memilih Mode Akses -->
            <article class="guide-card" id="langkah-1">
                <div class="guide-card-top">
                    <span class="guide-step-badge">Langkah 01</span>
                    <span class="guide-card-icon"><i class="bi bi-qr-code-scan"></i></span>
                </div>
                <div>
                    <h2 class="guide-card-title">Memilih Mode Akses</h2>
                    <div class="guide-card-body">
                        <p class="mb-2">
                            <strong>Mahasiswa:</strong> Pindai kode QR pada KTM atau ketik 9 digit NRP agar sistem menyesuaikan rekomendasi FAQ sesuai fakultas dan angkatan Anda.
                        </p>
                        <p class="mb-0">
                            <strong>Tamu (Guest):</strong> Masuk langsung tanpa NRP bagi calon mahasiswa, orang tua, atau pengunjung umum.
                        </p>
                    </div>
                </div>
                <div class="guide-action-highlight">
                    <i class="bi bi-check2-circle"></i>
                    <span>Pilih mode <strong>Mahasiswa</strong> untuk rekomendasi personal berdasarkan fakultas &amp; angkatan.</span>
                </div>
                <div class="guide-mockup" aria-hidden="true">
                    <div class="guide-mockup-label">Pratinjau Mode Masuk</div>
                    <div class="mock-access-grid">
                        <div class="mock-access-box is-primary">
                            <div class="fw-bold text-dark d-flex align-items-center gap-1">
                                <i class="bi bi-person-badge text-danger"></i>
                                <span>Mahasiswa</span>
                            </div>
                            <div class="mock-nrp-field">
                                <span>160422001</span>
                                <i class="bi bi-qr-code text-muted"></i>
                            </div>
                        </div>
                        <div class="mock-access-box">
                            <div class="fw-bold text-dark d-flex align-items-center gap-1">
                                <i class="bi bi-person text-secondary"></i>
                                <span>Tamu (Guest)</span>
                            </div>
                            <div class="mt-2 fs-11 text-muted">Akses langsung tanpa NRP</div>
                        </div>
                    </div>
                </div>
            </article>

            <!-- Langkah 2: Mencari Jawaban dengan Cepat -->
            <article class="guide-card" id="langkah-2">
                <div class="guide-card-top">
                    <span class="guide-step-badge">Langkah 02</span>
                    <span class="guide-card-icon"><i class="bi bi-search"></i></span>
                </div>
                <div>
                    <h2 class="guide-card-title">Mencari Jawaban dengan Cepat</h2>
                    <div class="guide-card-body">
                        <p class="mb-2">
                            Ketik kata kunci atau pertanyaan di kolom pencarian, misalnya <em>&ldquo;cara mengisi KRS&rdquo;</em> atau <em>&ldquo;lupa password Goaya&rdquo;</em>, lalu pilih saran pertanyaan atau tekan <strong>Enter</strong> / klik <strong>Cari Jawaban</strong>.
                        </p>
                        <p class="mb-0">
                            Anda juga dapat menekan chip kata kunci populer untuk pencarian satu klik.
                        </p>
                    </div>
                </div>
                <div class="guide-action-highlight">
                    <i class="bi bi-lightning-charge"></i>
                    <span>Ketik pertanyaan singkat lalu tekan <strong>Enter</strong>, klik <strong>Cari Jawaban</strong>, atau pilih chip populer.</span>
                </div>
                <div class="guide-mockup" aria-hidden="true">
                    <div class="guide-mockup-label">Pratinjau Kolom Pencarian</div>
                    <div class="mock-search-bar">
                        <i class="bi bi-search text-danger"></i>
                        <span class="text-dark">cara mengisi KRS</span>
                        <span class="mock-search-btn">Cari Jawaban</span>
                    </div>
                    <div class="mock-chip-row">
                        <span class="mock-chip active">KRS</span>
                        <span class="mock-chip">Password Goaya</span>
                        <span class="mock-chip">Cuti Akademik</span>
                        <span class="mock-chip">Beasiswa</span>
                    </div>
                </div>
            </article>

            <!-- Langkah 3: Menjelajahi Kategori -->
            <article class="guide-card" id="langkah-3">
                <div class="guide-card-top">
                    <span class="guide-step-badge">Langkah 03</span>
                    <span class="guide-card-icon"><i class="bi bi-grid-3x3-gap"></i></span>
                </div>
                <div>
                    <h2 class="guide-card-title">Menjelajahi Kategori</h2>
                    <div class="guide-card-body">
                        <p class="mb-0">
                            Pilih tab di bagian <strong>Jelajahi Kategori</strong> (<em>Rekomendasi FAQ</em>, <em>FAQ Populer</em>, <em>Kategori Umum</em>, <em>Fakultas</em>, <em>Akademik</em>, <em>Biaya &amp; Beasiswa</em>, <em>Praktikum</em>, maupun <em>Tugas Akhir</em>) untuk menelusuri pertanyaan berdasarkan topik.
                        </p>
                    </div>
                </div>
                <div class="guide-action-highlight">
                    <i class="bi bi-compass"></i>
                    <span>Gunakan tab kategori untuk menelusuri FAQ terkurasi tanpa harus mengetik kata kunci.</span>
                </div>
                <div class="guide-mockup" aria-hidden="true">
                    <div class="guide-mockup-label">Tab Jelajahi Kategori</div>
                    <div class="mock-chip-row mt-0">
                        <span class="mock-chip active">Rekomendasi FAQ</span>
                        <span class="mock-chip">FAQ Populer</span>
                        <span class="mock-chip">Kategori Umum</span>
                        <span class="mock-chip">Fakultas</span>
                        <span class="mock-chip">Akademik</span>
                        <span class="mock-chip">Biaya &amp; Beasiswa</span>
                        <span class="mock-chip">Praktikum</span>
                        <span class="mock-chip">Tugas Akhir</span>
                    </div>
                </div>
            </article>

            <!-- Langkah 4: Membaca Sumber Resmi & Riwayat Versi -->
            <article class="guide-card" id="langkah-4">
                <div class="guide-card-top">
                    <span class="guide-step-badge">Langkah 04</span>
                    <span class="guide-card-icon"><i class="bi bi-file-earmark-check"></i></span>
                </div>
                <div>
                    <h2 class="guide-card-title">Membaca Sumber Resmi &amp; Riwayat Versi</h2>
                    <div class="guide-card-body">
                        <p class="mb-0">
                            Klik tombol <strong>Sumber</strong> di dalam jawaban untuk membuka dokumen pedoman resmi rujukannya, atau klik <strong>Riwayat Versi Jawaban</strong> di pojok kiri bawah FAQ untuk melihat pembaruan jawaban dari waktu ke waktu.
                        </p>
                    </div>
                </div>
                <div class="guide-action-highlight">
                    <i class="bi bi-shield-check"></i>
                    <span>Pastikan keakuratan informasi dengan membuka tombol <strong>Sumber</strong> atau memeriksa <strong>Riwayat Versi Jawaban</strong>.</span>
                </div>
                <div class="guide-mockup" aria-hidden="true">
                    <div class="guide-mockup-label">Pratinjau Kartu Jawaban FAQ</div>
                    <div class="mock-faq-preview">
                        <div class="fw-semibold text-dark mb-2">Bagaimana prosedur pengajuan cuti akademik?</div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top">
                            <span class="mock-version-link">
                                <i class="bi bi-clock-history"></i>
                                <span>Riwayat Versi Jawaban</span>
                            </span>
                            <span class="mock-source-btn">
                                <i class="bi bi-journal-text"></i>
                                <span>Sumber: Pedoman Akademik</span>
                            </span>
                        </div>
                    </div>
                </div>
            </article>

            <!-- Langkah 5: Memberikan Masukan (Feedback) -->
            <article class="guide-card" id="langkah-5">
                <div class="guide-card-top">
                    <span class="guide-step-badge">Langkah 05</span>
                    <span class="guide-card-icon"><i class="bi bi-chat-square-heart"></i></span>
                </div>
                <div>
                    <h2 class="guide-card-title">Memberikan Masukan (Feedback)</h2>
                    <div class="guide-card-body">
                        <p class="mb-0">
                            Di bawah setiap jawaban, klik <strong>Ya, membantu</strong> jika jawaban sudah jelas dan menyelesaikan masalah Anda, atau klik <strong>Belum</strong> agar tim akademik dapat menyempurnakannya.
                        </p>
                    </div>
                </div>
                <div class="guide-action-highlight">
                    <i class="bi bi-hand-thumbs-up"></i>
                    <span>Umpan balik Anda membantu tim ADMIK &amp; unit mengevaluasi serta meningkatkan kualitas jawaban.</span>
                </div>
                <div class="guide-mockup" aria-hidden="true">
                    <div class="guide-mockup-label">Pratinjau Umpan Balik</div>
                    <div class="mock-feedback-bar">
                        <span class="text-muted fw-medium">Apakah jawaban ini membantu?</span>
                        <div class="d-flex align-items-center gap-2">
                            <span class="mock-fb-btn mock-fb-yes">
                                <i class="bi bi-hand-thumbs-up-fill"></i>
                                <span>Ya, membantu</span>
                            </span>
                            <span class="mock-fb-btn mock-fb-no">
                                <i class="bi bi-hand-thumbs-down"></i>
                                <span>Belum</span>
                            </span>
                        </div>
                    </div>
                </div>
            </article>

            <!-- Langkah 6: Hubungi Petugas & Keamanan Sesi -->
            <article class="guide-card" id="langkah-6">
                <div class="guide-card-top">
                    <span class="guide-step-badge">Langkah 06</span>
                    <span class="guide-card-icon"><i class="bi bi-headset"></i></span>
                </div>
                <div>
                    <h2 class="guide-card-title">Hubungi Petugas &amp; Keamanan Sesi</h2>
                    <div class="guide-card-body">
                        <p class="mb-2">
                            Jika jawaban belum ditemukan, klik <strong>Hubungi layanan akademik</strong> atau ikon <strong>telepon</strong> di pojok kanan bawah untuk melakukan panggilan suara langsung maupun mengakses QR Hotline WhatsApp.
                        </p>
                        <p class="mb-0">
                            Setelah selesai di perangkat umum/kiosk, klik tombol <strong>Keluar</strong> di pojok kanan atas.
                        </p>
                    </div>
                </div>
                <div class="guide-action-highlight">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Jangan lupa klik <strong>Keluar</strong> di pojok kanan atas setelah selesai menggunakan perangkat umum/kiosk.</span>
                </div>
                <div class="guide-mockup" aria-hidden="true">
                    <div class="guide-mockup-label">Layanan Bantuan &amp; Kontrol Sesi</div>
                    <div class="mock-support-row">
                        <div class="mock-support-pill">
                            <i class="bi bi-telephone-fill"></i>
                            <span>Hubungi Layanan Akademik</span>
                        </div>
                        <div class="mock-support-pill">
                            <i class="bi bi-whatsapp"></i>
                            <span>QR Hotline WhatsApp</span>
                        </div>
                        <div class="mock-support-pill">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Tombol Keluar</span>
                        </div>
                    </div>
                </div>
            </article>

        </section>

        <!-- Bottom CTA -->
        <section class="guide-footer-cta">
            <div>
                <div class="fw-bold text-dark fs-15">Siap mencari informasi akademik Anda?</div>
                <div class="fs-13 text-muted">Kembali ke halaman utama KMS untuk mulai mengetik pertanyaan atau menelusuri kategori.</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ $homeUrl }}" class="btn-maroon px-4 py-2 fs-13 text-decoration-none">
                    <span>Mulai Cari FAQ</span>
                    <i class="bi bi-search"></i>
                </a>
                <a href="{{ route('public.tentang') }}" class="btn btn-outline-secondary bg-white rounded-pill px-4 py-2 fs-13 fw-semibold">
                    <span>Tentang KMS</span>
                </a>
            </div>
        </section>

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
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const navLinks = Array.from(document.querySelectorAll('.guide-nav-pill[data-step-target]'));
        const stepCards = navLinks
            .map(link => document.getElementById(link.getAttribute('data-step-target')))
            .filter(Boolean);

        function setActiveStep(targetId) {
            navLinks.forEach(link => {
                link.classList.toggle('is-active', link.getAttribute('data-step-target') === targetId);
            });
        }

        navLinks.forEach(link => {
            link.addEventListener('click', function () {
                setActiveStep(this.getAttribute('data-step-target'));
            });
        });

        if ('IntersectionObserver' in window && stepCards.length > 0) {
            const observer = new IntersectionObserver((entries) => {
                const visible = entries
                    .filter(e => e.isIntersecting)
                    .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
                if (visible.length > 0) {
                    setActiveStep(visible[0].target.id);
                }
            }, {
                rootMargin: '-18% 0px -62% 0px',
                threshold: 0.05
            });

            stepCards.forEach(card => observer.observe(card));
        }
    });
</script>
@include('partials.public-idle-timeout')
</body>
</html>
