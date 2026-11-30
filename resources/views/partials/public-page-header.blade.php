<style>
    .mhs-navbar {
        background: rgba(255, 255, 255, 0.72);
        backdrop-filter: blur(24px) saturate(180%);
        -webkit-backdrop-filter: blur(24px) saturate(180%);
        border-bottom: 1px solid rgba(15, 23, 42, 0.06);
        box-shadow: 0 1px 0 rgba(255, 255, 255, 0.7);
        position: sticky;
        top: 0;
        z-index: 1030;
    }

    .navbar-brand-search-group {
        display: flex;
        align-items: center;
        gap: 1.15rem;
        flex: 1 1 auto;
        min-width: 0;
    }

    .navbar-search-slot {
        flex: 1 1 320px;
        max-width: 540px;
        min-width: 0;
    }

    .navbar-search-slot .hero-search {
        display: flex;
        align-items: center;
        min-height: 46px;
        max-width: 100%;
        padding: 0.28rem 0.35rem 0.28rem 1.05rem;
        gap: 0.6rem;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.90);
        backdrop-filter: blur(22px) saturate(180%);
        -webkit-backdrop-filter: blur(22px) saturate(180%);
        border: 1px solid rgba(15, 23, 42, 0.09);
        box-shadow:
            inset 0 1px 0 rgba(255, 255, 255, 1),
            0 4px 14px -4px rgba(15, 23, 42, 0.08);
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }

    .navbar-search-slot .hero-search:focus-within {
        background: #FFFFFF;
        border-color: rgba(133, 23, 44, 0.45);
        box-shadow:
            0 0 0 3px rgba(133, 23, 44, 0.08),
            0 8px 20px -6px rgba(15, 23, 42, 0.12);
    }

    .navbar-search-slot .hero-search i.bi-search {
        font-size: 1rem;
        color: var(--brand-maroon);
        flex-shrink: 0;
    }

    .navbar-search-slot .hero-search input {
        border: 0;
        outline: 0;
        background: transparent;
        width: 100%;
        font-size: 0.875rem;
        font-weight: 500;
        color: #0F172A;
    }

    .navbar-search-slot .hero-search input::placeholder {
        color: #64748B;
        font-size: 0.85rem;
    }

    .navbar-search-slot .hero-search .btn-maroon {
        padding: 0.45rem 1.15rem;
        font-size: 0.78rem;
        gap: 0.4rem;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .navbar-context-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.4rem 0.92rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        color: #0F172A;
        background: rgba(255, 255, 255, 0.68);
        border: 1px solid rgba(15, 23, 42, 0.07);
        box-shadow:
            inset 0 0.75px 0 rgba(255, 255, 255, 0.65),
            0 8px 24px -8px rgba(15, 23, 42, 0.10),
            0 1px 2px rgba(15, 23, 42, 0.04);
        white-space: nowrap;
        flex-shrink: 0;
    }

    .navbar-context-pill i {
        color: var(--brand-maroon);
    }

    .navbar-logout-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.42rem 0.95rem;
        border-radius: 9999px;
        background: rgba(133, 23, 44, 0.08);
        backdrop-filter: blur(14px) saturate(160%);
        -webkit-backdrop-filter: blur(14px) saturate(160%);
        border: 1px solid rgba(133, 23, 44, 0.18);
        box-shadow: inset 0 0.75px 0 rgba(255, 255, 255, 0.6);
        color: var(--brand-maroon);
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        flex-shrink: 0;
        transition: all 0.16s ease;
    }

    .navbar-logout-btn:hover {
        background: rgba(133, 23, 44, 0.86);
        border-color: rgba(255, 255, 255, 0.3);
        color: #FFFFFF;
        box-shadow: 0 8px 20px -8px rgba(133, 23, 44, 0.42);
        transform: translateY(-1px);
    }

    @media (max-width: 991.98px) {
        .mhs-navbar.is-search-docked .navbar-context-pill {
            display: none !important;
        }
    }

    @media (max-width: 767.98px) {
        .navbar-brand-search-group {
            gap: 0.65rem;
        }
    }

    @media (max-width: 576px) {
        .navbar-search-slot .hero-search {
            min-height: 40px;
            padding: 0.2rem 0.28rem 0.2rem 0.8rem;
            gap: 0.4rem;
        }
        .navbar-search-slot .hero-search .btn-maroon {
            padding: 0.42rem 0.68rem;
        }
        .navbar-search-slot .hero-search .btn-maroon span {
            display: none;
        }
        .mhs-navbar.is-search-docked .navbar-logo-img {
            height: 40px;
        }
    }
</style>

<nav class="mhs-navbar is-search-docked" id="faqTopNavbar">
    <div class="mhs-container d-flex align-items-center justify-content-between gap-3 py-2">
        <!-- Left: Logo KMS + Search Bar (Seragam dengan FAQ Mahasiswa/Guest) -->
        <div class="navbar-brand-search-group">
            <a href="{{ $homeUrl }}" class="d-flex align-items-center text-decoration-none flex-shrink-0">
                <img src="{{ asset('images/logo/logo-KMS.png') }}" alt="Logo KMS - Knowledge Management System" class="navbar-logo-img">
            </a>

            <div class="navbar-search-slot">
                <form action="{{ $homeUrl }}" method="GET" class="hero-search mb-0" role="search">
                    <i class="bi bi-search"></i>
                    <input type="text"
                           name="q"
                           autocomplete="off"
                           placeholder='Cari pertanyaan, misalnya "cara mengisi KRS"'
                           aria-label="Cari pertanyaan"
                           required>
                    <button type="submit" class="btn-maroon border-0 shadow-sm">
                        <span>Cari jawaban</span>
                        <i class="bi bi-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>

        <!-- Right: Identity Pill & Keluar -->
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <span class="navbar-context-pill d-none d-md-inline-flex">
                <i class="bi {{ $isGuest ? 'bi-globe2' : 'bi-building' }}"></i>
                <span>{{ $namaFakultas }}</span>
                @if($isGuest)
                    <span class="text-muted fw-normal">&middot; Akses Umum</span>
                @elseif(!empty($tahunAngkatan))
                    <span class="text-muted fw-normal">&middot; Angkatan {{ $tahunAngkatan }}</span>
                @endif
            </span>

            <form action="{{ $endSessionUrl }}" method="POST" class="m-0">
                @csrf
                <button type="submit"
                        class="navbar-logout-btn"
                        aria-label="Keluar"
                        title="{{ $isGuest ? 'Keluar dari sesi guest' : 'Keluar dari sesi mahasiswa' }}">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-sm-inline">Keluar</span>
                </button>
            </form>
        </div>
    </div>
</nav>
