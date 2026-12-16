<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Hubungi Layanan Akademik - KMS (Knowledge Management System)</title>
    <meta name="description" content="Layanan kontak akademik mahasiswa: Hotline WhatsApp resmi via QR scan.">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/logo/logo-head.png') }}">

    <!-- Google Fonts: Inter & Lora -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lora:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">


    <style>
        :root {
            --brand-maroon: #85172C;
            --brand-maroon-hover: #6D1122;
            --brand-maroon-soft: #FCEEEF;
            --brand-maroon-border: #F8D7DA;
            --card-border: #E8ECEF;
            --text-heading: #171A1F;
            --text-body: #334155;
            --text-muted: #64748B;
            --font-sans: 'Inter', system-ui, -apple-system, sans-serif;
            --font-serif: 'Lora', Georgia, serif;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-sans);
            background-color: #F8F9FB;
            color: var(--text-body);
            min-height: 100vh;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            scroll-behavior: smooth;
        }

        .display-serif {
            font-family: var(--font-serif);
        }

        /* Navbar */
        .kontak-navbar {
            background: #FFFFFF;
            border-bottom: 1px solid var(--card-border);
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        }

        .navbar-logo-img {
            height: 52px;
            width: auto;
            object-fit: contain;
        }

        /* Container */
        .kontak-container {
            width: 100%;
            max-width: 920px;
            margin: 0 auto;
            padding-left: 1.5rem;
            padding-right: 1.5rem;
        }

        /* ========================================================================= */
        /* BAGIAN BAWAH: HOTLINE WHATSAPP                                            */
        /* ========================================================================= */
        .hotline-section {
            padding-top: 1rem;
            padding-bottom: 5rem;
        }

        .hotline-card {
            background: #FFFFFF;
            border: 1.5px solid #D1FAE5;
            border-radius: 28px;
            padding: 3rem 2rem;
            box-shadow: 0 16px 40px rgba(16, 185, 129, 0.06);
            text-align: center;
        }

        .hotline-phone-badge {
            background: #ECFDF5;
            border: 1.5px solid #A7F3D0;
            border-radius: 18px;
            padding: 1.25rem 2rem;
            display: inline-block;
            margin-bottom: 1.75rem;
        }

        .hotline-phone-number {
            font-size: 1.85rem;
            font-weight: 800;
            color: #065F46;
            letter-spacing: 0.04em;
        }

        .qr-code-wrapper {
            background: #FFFFFF;
            border: 2px solid #E2E8F0;
            border-radius: 20px;
            padding: 1.25rem;
            display: inline-block;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.04);
            margin-bottom: 1.25rem;
        }

        .qr-code-img {
            width: 190px;
            height: 190px;
            object-fit: contain;
            display: block;
        }

        @media (max-width: 576px) {
            .audio-station-card,
            .hotline-card {
                padding: 2rem 1.25rem;
                border-radius: 20px;
            }
            .hotline-phone-number {
                font-size: 1.35rem;
            }
            .qr-code-img {
                width: 160px;
                height: 160px;
            }
        }
    </style>
</head>
<body>

<!-- ========================================================================= -->
<!-- NAVBAR                                                                    -->
<!-- ========================================================================= -->
<nav class="kontak-navbar">
    <div class="kontak-container py-3 d-flex align-items-center justify-content-between">
        <a href="{{ $backUrl }}" class="d-flex align-items-center text-decoration-none">
            <img src="{{ asset('images/logo/Logo-KMS.png') }}" alt="Logo KMS" class="navbar-logo-img">
        </a>
        <a href="{{ $backUrl }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3.5 py-1.5 fw-semibold fs-12 d-flex align-items-center gap-1.5">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke FAQ</span>
        </a>
    </div>
</nav>

<main class="kontak-container">

    <!-- ===================================================================== -->
    <!-- BAGIAN BAWAH: HOTLINE WHATSAPP (NOMOR TERTERA DI ATAS + SCAN QR)      -->
    <!-- ===================================================================== -->
    <section class="hotline-section" id="section-hotline-wa">
        <div class="hotline-card">
            <!-- Badge -->
            <span class="badge rounded-pill px-3 py-1.5 mb-2" style="background-color: #ECFDF5; color: #059669; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.08em; border: 1px solid #A7F3D0;">
                <i class="bi bi-whatsapp me-1"></i> HOTLINE CHAT RESMI
            </span>

            <!-- Judul Banner Alternatif -->
            <h2 class="display-serif fw-bold text-dark mt-1 mb-2" style="font-size: 1.65rem;">
                Hubungi Hotline WhatsApp Layanan Akademik
            </h2>
            <p class="text-muted fs-13 mb-4" style="max-width: 600px; margin: 0 auto; line-height: 1.55;">
                Silakan hubungi admin akademik melalui chat WhatsApp dengan memindai kode QR di bawah ini menggunakan ponsel pintar (smartphone) pribadi Anda.
            </p>

            <!-- 1. Text Nomor Kontak yang Ditulis di Bagian Atas QR -->
            <div class="hotline-phone-badge">
                <div class="fs-12 text-secondary fw-semibold text-uppercase tracking-wider mb-1">
                    <i class="bi bi-telephone-fill text-success me-1"></i> Nomor Kontak Hotline Resmi Akademik
                </div>
                <div class="hotline-phone-number">
                    {{ $formattedWaNumber }}
                </div>
                <div class="fs-12 text-muted mt-1">
                    Jam Layanan: Senin &ndash; Jumat (08:00 &ndash; 16:00 WIB)
                </div>
            </div>

            <!-- 2. QR Code WhatsApp Siap Scan -->
            <div>
                <div class="qr-code-wrapper">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data={{ urlencode($waUrl) }}" 
                         alt="QR Code WhatsApp Hotline Layanan Akademik KMS" 
                         class="qr-code-img"
                         onerror="this.classList.add('d-none'); document.getElementById('qrFallbackBox')?.classList.remove('d-none');">
                    <div id="qrFallbackBox" class="d-none text-center p-3" style="width: 200px; min-height: 160px; display: flex; flex-direction: column; justify-content: center;">
                        <i class="bi bi-whatsapp text-success fs-2 mb-2"></i>
                        <div class="fw-bold fs-13 text-dark">QR Sedang Offline</div>
                        <div class="fs-12 text-muted mt-1">Pesan WhatsApp melalui ponsel Anda ke:<br><strong class="text-dark">{{ $formattedWaNumber }}</strong></div>
                    </div>
                </div>
                <div class="fs-13 fw-semibold text-dark mb-1">
                    <i class="bi bi-qr-code-scan text-success me-1"></i> Scan QR Code Menggunakan Kamera / WhatsApp HP
                </div>
                <p class="fs-12 text-muted mb-0" style="max-width: 480px; margin: 0 auto;">
                    Arahkan kamera smartphone atau scanner WhatsApp ponsel Anda ke QR code di atas untuk langsung terhubung chat dengan Admin Layanan Akademik.
                </p>
            </div>

            <!-- 3. Catatan Keamanan Komputer Publik / Kiosk (Alasan ditiadakannya tombol direct WhatsApp) -->
            <div class="mt-4 p-3 rounded-3 mx-auto text-start d-flex align-items-start gap-2.5" style="max-width: 640px; background-color: #FAF8F5; border: 1px solid #EBE6DF;">
                <i class="bi bi-shield-lock-fill text-secondary fs-5 mt-0.5"></i>
                <div class="fs-12 text-muted" style="line-height: 1.55;">
                    <span class="fw-bold text-dark">Pemberitahuan Komputer Kampus / Fasilitas Publik:</span><br>
                    Tautan langsung membuka chat WhatsApp pada peramban komputer ini sengaja ditiadakan demi melindungi keamanan data dan privasi akun Anda. Harap gunakan ponsel pribadi Anda untuk memindai QR code di atas.
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@if(empty($isStaff))
    @include('partials.public-idle-timeout')
@endif

</body>
</html>
