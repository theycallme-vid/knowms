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
            width: 100%;
            margin: 0 auto;
        }

        .about-breadcrumb {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.45rem;
            font-size: 0.78rem;
            color: #64748B;
        }

        .about-breadcrumb a {
            color: #475569;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.15s ease;
        }

        .about-breadcrumb a:hover {
            color: var(--brand-maroon);
        }

        .about-breadcrumb .current {
            color: #0F172A;
            font-weight: 600;
        }

        /* Hero Split Card */
        .about-hero-card {
            background: #FFFFFF;
            border: 1px solid #E8ECEF;
            border-radius: 18px;
            padding: 2rem 2.25rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }

        .about-hero-logo {
            height: 46px;
            width: auto;
            object-fit: contain;
        }

        .about-eyebrow {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--brand-maroon);
        }

        .about-hero-title {
            font-size: 1.85rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0F172A;
            line-height: 1.25;
            margin-bottom: 0.75rem;
        }

        .about-hero-desc {
            font-size: 0.9rem;
            color: #475569;
            line-height: 1.7;
            max-width: 680px;
            margin-bottom: 1.25rem;
        }

        /* Right Hero Mockup */
        .about-hero-mockup {
            background: #F8F9FB;
            border: 1px solid #E8ECEF;
            border-radius: 14px;
            padding: 1.1rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .about-mock-search {
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            padding: 0.55rem 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            color: #475569;
        }

        .about-mock-search i {
            color: var(--brand-maroon);
            flex-shrink: 0;
        }

        .about-mock-item {
            background: #FFFFFF;
            border: 1px solid #ECEFF3;
            border-radius: 10px;
            padding: 0.55rem 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.78rem;
            font-weight: 500;
            color: #1E293B;
        }

        .about-mock-item i {
            color: var(--brand-maroon);
            font-size: 0.92rem;
            flex-shrink: 0;
        }

        /* Section Headings */
        .about-section-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0F172A;
            margin-bottom: 0.35rem;
        }

        .about-section-sub {
            font-size: 0.85rem;
            color: #475569;
            margin-bottom: 0;
        }

        /* B. Mengenal KMS (4 Pillars Strip) */
        .about-pillars-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }

        .about-pillar-card {
            background: #FFFFFF;
            border: 1px solid #E8ECEF;
            border-radius: 14px;
            padding: 1.1rem 1.15rem;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }

        .about-pillar-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #FCEEEF;
            color: var(--brand-maroon);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        /* C. Keunggulan KMS (2x2 Feature Cards) */
        .about-features-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .about-feature-card {
            background: #FFFFFF;
            border: 1px solid #E8ECEF;
            border-radius: 14px;
            padding: 1.25rem 1.35rem;
            display: flex;
            align-items: flex-start;
            gap: 0.9rem;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }

        .about-feature-card:hover {
            border-color: #CBD5E1;
            box-shadow: 0 6px 20px -10px rgba(15, 23, 42, 0.08);
        }

        .about-feature-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #FCEEEF;
            color: var(--brand-maroon);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        /* D. Pengelolaan KMS (Horizontal Workflow) */
        .about-gov-card {
            background: #FFFFFF;
            border: 1px solid #E8ECEF;
            border-radius: 16px;
            padding: 1.5rem 1.75rem;
        }

        .about-workflow {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-top: 1.25rem;
        }

        .about-wf-node {
            flex: 1 1 0%;
            min-width: 0;
            background: #F8F9FB;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 0.85rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.7rem;
        }

        .about-wf-node.is-final {
            background: var(--brand-maroon);
            border-color: var(--brand-maroon);
            color: #FFFFFF;
        }

        .about-wf-icon {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            color: var(--brand-maroon);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .about-wf-node.is-final .about-wf-icon {
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.25);
            color: #FFFFFF;
        }

        .about-wf-arrow {
            color: #94A3B8;
            font-size: 1rem;
            flex-shrink: 0;
        }

        /* E. Bottom CTA */
        .about-cta-bar {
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

        /* Responsive */
        @media (max-width: 1199.98px) {
            .about-pillars-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 991.98px) {
            .about-workflow {
                flex-direction: column;
                align-items: stretch;
            }
            .about-wf-arrow {
                transform: rotate(90deg);
                align-self: center;
            }
        }

        @media (max-width: 767.98px) {
            .about-hero-card {
                padding: 1.35rem;
            }
            .about-hero-title {
                font-size: 1.45rem;
            }
            .about-pillars-grid,
            .about-features-grid {
                grid-template-columns: 1fr;
            }
            .about-gov-card {
                padding: 1.25rem;
            }
        }
    </style>
</head>
<body>

@include('partials.public-page-header')

<main class="mhs-container py-4 py-lg-5">
    <div class="about-shell d-flex flex-column gap-4">

        <!-- Breadcrumb & Back Action -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <nav class="about-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ $homeUrl }}"><i class="bi bi-house-door me-1"></i>Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="current">Tentang KMS</span>
            </nav>

            <a href="{{ $homeUrl }}" class="btn btn-sm btn-outline-secondary bg-white rounded-pill px-3 py-1.5 fw-semibold fs-12 d-inline-flex align-items-center gap-1.5">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Daftar FAQ</span>
            </a>
        </div>

        <!-- A. Hero Section — Split Layout -->
        <section class="about-hero-card">
            <div class="row align-items-center g-4">
                <div class="col-12 col-lg-7">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                        <img src="{{ asset('images/logo/Logo-KMS.png') }}" alt="Logo KMS UBAYA" class="about-hero-logo">
                        <span class="about-eyebrow">KMS UBAYA &middot; Knowledge Management System</span>
                    </div>
                    <h1 class="about-hero-title">Tentang KMS UBAYA</h1>
                    <p class="about-hero-desc">
                        <strong>KMS (Knowledge Management System)</strong> adalah pusat informasi dan tanya-jawab (FAQ) resmi layanan akademik Universitas Surabaya (UBAYA). Sistem ini membantu mahasiswa maupun pengunjung menemukan jawaban seputar akademik, administrasi, keuangan, perpustakaan, hingga layanan kampus secara cepat, akurat, dan terverifikasi.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ $homeUrl }}" class="btn-maroon px-4 py-2 fs-13 text-decoration-none">
                            <span>Mulai Cari FAQ</span>
                            <i class="bi bi-search"></i>
                        </a>
                        <a href="{{ route('public.panduan') }}" class="btn btn-outline-secondary bg-white rounded-pill px-4 py-2 fs-13 fw-semibold">
                            <span>Lihat Panduan Penggunaan</span>
                        </a>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="about-hero-mockup" aria-hidden="true">
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="fw-bold text-dark fs-13 d-inline-flex align-items-center gap-2">
                                <i class="bi bi-search text-danger"></i>
                                <span>Cari informasi akademik</span>
                            </span>
                            <span class="fs-11 text-muted fw-semibold">FAQ Resmi UBAYA</span>
                        </div>
                        <div class="about-mock-search">
                            <i class="bi bi-chat-left-text"></i>
                            <span>Contoh: Bagaimana cara mengisi KRS?</span>
                        </div>
                        <div class="about-mock-item">
                            <i class="bi bi-file-earmark-check"></i>
                            <span>Sumber informasi terverifikasi</span>
                        </div>
                        <div class="about-mock-item">
                            <i class="bi bi-clock-history"></i>
                            <span>Riwayat versi jawaban tercatat</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- B. Mengenal KMS -->
        <section>
            <div class="mb-3">
                <h2 class="about-section-title">Mengenal Peran KMS</h2>
                <p class="about-section-sub">
                    Pusat informasi dan FAQ resmi layanan akademik UBAYA agar mahasiswa maupun pengunjung memperoleh informasi yang cepat, terstruktur, dan terverifikasi.
                </p>
            </div>
            <div class="about-pillars-grid">
                <div class="about-pillar-card">
                    <span class="about-pillar-icon"><i class="bi bi-database-check"></i></span>
                    <div>
                        <div class="fw-bold text-dark fs-13 mb-1">Knowledge Base</div>
                        <div class="fs-12 text-muted lh-sm">Menghimpun informasi layanan kampus dalam satu basis pengetahuan terstruktur.</div>
                    </div>
                </div>
                <div class="about-pillar-card">
                    <span class="about-pillar-icon"><i class="bi bi-question-circle"></i></span>
                    <div>
                        <div class="fw-bold text-dark fs-13 mb-1">FAQ Resmi</div>
                        <div class="fs-12 text-muted lh-sm">Menyajikan pertanyaan dan jawaban praktis untuk kebutuhan mahasiswa maupun tamu.</div>
                    </div>
                </div>
                <div class="about-pillar-card">
                    <span class="about-pillar-icon"><i class="bi bi-mortarboard"></i></span>
                    <div>
                        <div class="fw-bold text-dark fs-13 mb-1">Informasi Akademik</div>
                        <div class="fs-12 text-muted lh-sm">Mencakup topik akademik, administrasi, keuangan, perpustakaan, hingga fakultas.</div>
                    </div>
                </div>
                <div class="about-pillar-card">
                    <span class="about-pillar-icon"><i class="bi bi-patch-check"></i></span>
                    <div>
                        <div class="fw-bold text-dark fs-13 mb-1">Sumber Terverifikasi</div>
                        <div class="fs-12 text-muted lh-sm">Setiap jawaban merujuk pada dokumen pedoman resmi dan divalidasi tim pengelola.</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- C. Keunggulan KMS (Layout 2x2) -->
        <section>
            <div class="mb-3">
                <h2 class="about-section-title">Keunggulan KMS</h2>
                <p class="about-section-sub">Dirancang untuk mempercepat akses informasi resmi kampus dengan kejelasan sumber.</p>
            </div>
            <div class="about-features-grid">
                <div class="about-feature-card">
                    <div class="about-feature-icon"><i class="bi bi-shield-check"></i></div>
                    <div>
                        <h3 class="fw-bold fs-14 text-dark mb-1">Satu Pintu Informasi Resmi</h3>
                        <p class="fs-13 text-muted mb-0" style="line-height: 1.6;">
                            Seluruh jawaban bersumber dari pedoman resmi kampus dan diperiksa oleh tim pengelola sebelum diterbitkan.
                        </p>
                    </div>
                </div>

                <div class="about-feature-card">
                    <div class="about-feature-icon"><i class="bi bi-lightning-charge"></i></div>
                    <div>
                        <h3 class="fw-bold fs-14 text-dark mb-1">Pencarian Cepat &amp; Praktis</h3>
                        <p class="fs-13 text-muted mb-0" style="line-height: 1.6;">
                            Temukan informasi KRS, presensi, ujian, biaya kuliah, cuti, hingga wisuda tanpa perlu menunggu antrean loket.
                        </p>
                    </div>
                </div>

                <div class="about-feature-card">
                    <div class="about-feature-icon"><i class="bi bi-clock-history"></i></div>
                    <div>
                        <h3 class="fw-bold fs-14 text-dark mb-1">Riwayat Versi Transparan</h3>
                        <p class="fs-13 text-muted mb-0" style="line-height: 1.6;">
                            Setiap pembaruan kebijakan tercatat rapi melalui fitur Riwayat Versi Jawaban agar pengguna selalu mendapat info terkini.
                        </p>
                    </div>
                </div>

                <div class="about-feature-card">
                    <div class="about-feature-icon"><i class="bi bi-headset"></i></div>
                    <div>
                        <h3 class="fw-bold fs-14 text-dark mb-1">Terhubung dengan Petugas</h3>
                        <p class="fs-13 text-muted mb-0" style="line-height: 1.6;">
                            Bila jawaban belum ditemukan, pengguna dapat langsung menghubungi petugas akademik melalui Hotline WhatsApp Resmi Akademik.
                        </p>
                    </div>
                </div>
            </div>
        </section>


        <!-- E. Call to Action -->
        <section class="about-cta-bar">
            <div>
                <div class="fw-bold text-dark fs-15">Butuh jawaban layanan akademik sekarang?</div>
                <div class="fs-13 text-muted">Telusuri FAQ resmi UBAYA atau pelajari langkah penggunaannya terlebih dahulu.</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ $homeUrl }}" class="btn-maroon px-4 py-2 fs-13 text-decoration-none">
                    <span>Mulai Cari FAQ</span>
                    <i class="bi bi-search"></i>
                </a>
                <a href="{{ route('public.panduan') }}" class="btn btn-outline-secondary bg-white rounded-pill px-4 py-2 fs-13 fw-semibold">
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
@include('partials.public-idle-timeout')
</body>
</html>
