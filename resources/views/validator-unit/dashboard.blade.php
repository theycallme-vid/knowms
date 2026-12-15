<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Validator Unit {{ $unitName }} | KMS</title>
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/logo/logo-head.png') }}">

    <!-- Google Fonts: Inter & Lora -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lora:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    <!-- Validator & Dashboard Shared Styles -->
    <link rel="stylesheet" href="{{ asset('css/validator/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/superadmin/style.css') }}?v={{ @filemtime(public_path('css/superadmin/style.css')) ?: 1 }}">
</head>
<body>

<div class="d-flex">
    <!-- Sidebar Dinamis Validator Unit -->
    @include('partials.validator-sidebar', [
        'activeMenu'          => 'dashboard',
        'unitQueueBadgeCount' => $menungguUnitCount ?? 0,
    ])

    <!-- Overlay for mobile sidebar -->
    <div class="d-lg-none position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-25 d-none" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

    <!-- Main Wrapper -->
    <main class="flex-grow-1 min-vw-0">
        @php
            $tbUser = auth()->user();
            if ($tbUser) {
                $tbUser->loadMissing(['role', 'direktorat']);
            }
            $tbRole = ($tbUser?->getRoleName() ?: 'Validator') . ' · ' . ($unitName ?? 'Unit');
            $tbName = $tbUser?->nama ?? 'Pengguna KMS';
            $tbEmail = $tbUser?->email ?? '';
            $tbInitials = collect(preg_split('/\s+/', trim($tbName)))
                ->filter()
                ->take(2)
                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                ->implode('') ?: 'KM';
        @endphp

        <header class="top-navbar d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none rounded-3" onclick="toggleSidebar()" aria-label="Toggle Navigation">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="top-breadcrumb d-flex align-items-center">
                    <i class="bi bi-house me-2"></i>
                    <span>Ruang kerja</span>
                    <span class="crumb-sep">/</span>
                    <span>Validator Unit</span>
                    <span class="crumb-sep">/</span>
                    <span class="crumb-current">Dashboard</span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 ms-auto">
                <div class="dropdown">
                    <button class="btn btn-link text-decoration-none p-0 d-flex align-items-center gap-2 border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        @include('partials.topbar-avatar', ['user' => $tbUser, 'initials' => $tbInitials])
                        <div class="d-none d-sm-block text-start lh-sm">
                            <div class="fw-bold fs-13 text-dark">{{ $tbName }}</div>
                            <div class="fs-11 text-muted">{{ $tbRole }}</div>
                        </div>
                        <i class="bi bi-chevron-down text-muted fs-11 ms-1 d-none d-sm-inline"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end profile-dropdown mt-2">
                        <li>
                            <div class="px-3 py-2 mb-1 border-bottom">
                                <div class="fw-bold fs-13 text-dark">{{ $tbName }}</div>
                                <div class="fs-11 text-muted">{{ $tbEmail }}</div>
                            </div>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ route('validator.unit.pengaturanAkun') }}">
                                <i class="bi bi-gear text-secondary"></i> Pengaturan Akun
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item py-2 text-danger d-flex align-items-center gap-2" href="javascript:void(0)" onclick="openLogoutModal()">
                                <i class="bi bi-box-arrow-right"></i> Keluar
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Main Content Area -->
        <div class="content-area">
            <!-- Page Header -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
                <div>
                    <div class="date-badge">{{ mb_strtoupper(($nowJkt ?? \Carbon\Carbon::now('Asia/Jakarta'))->translatedFormat('l, d F Y')) }} &middot; WIB (GMT+7)</div>
                    <h1 class="page-title mb-1">Dashboard</h1>
                    <p class="text-muted fs-13 mb-0">Ringkasan operasional, antrean validasi, dan evaluasi FAQ untuk <strong>{{ $unitName }}</strong>.</p>
                </div>
                <div class="no-print d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('validator.unit.buatfaq') }}" class="btn btn-maroon rounded-pill px-3 py-2 d-inline-flex align-items-center gap-2 fs-13">
                        <i class="bi bi-plus-lg"></i>
                        <span>Buat FAQ</span>
                    </a>
                    <button type="button" onclick="window.print()" class="btn btn-outline-secondary bg-white rounded-pill px-3 py-2 d-inline-flex align-items-center gap-2 shadow-sm text-dark fs-13 fw-medium" style="border-color: #E2E8F0;">
                        <i class="bi bi-printer"></i>
                        <span>Cetak / PDF</span>
                    </button>
                </div>
            </div>

            <!-- Row 1: 4 Clickable Executive Unit Metric Cards -->
            <div class="row g-3 g-xl-4 mb-4">
                <!-- Stat 1: Perlu Validasi Anda (Tahap Unit) -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('validator.unit.validasiFAQ') }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #FEF2F2; color: #DC2626;">
                            <i class="bi bi-list-check"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">Perlu Validasi Anda</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ number_format($menungguUnitCount ?? 0, 0, ',', '.') }}</div>
                            <div class="fs-12" style="color: {{ ($overdueUnitCount ?? 0) > 0 ? '#DC2626' : '#059669' }}; font-weight: 600;">
                                {{ ($overdueUnitCount ?? 0) > 0 ? ($overdueUnitCount . ' mengendap > 3 hari') : 'Antrean unit terkendali' }}
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Stat 2: Status Pusat & Revisi -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('validator.unit.daftarFAQ', ['status' => ($ditolakCount ?? 0) > 0 ? 'Ditolak' : 'Menunggu Validasi Admik']) }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #EFF6FF; color: #2563EB;">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">Status Pusat &amp; Revisi</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ number_format(($menungguAdmikCount ?? 0) + ($disetujuiCount ?? 0), 0, ',', '.') }}</div>
                            <div class="fs-12 text-muted">
                                <span>{{ $menungguAdmikCount ?? 0 }} di ADMIK</span> &middot; <span>{{ $disetujuiCount ?? 0 }} siap terbit</span>
                            </div>
                            @if(($ditolakCount ?? 0) > 0)
                                <div class="fs-11 text-danger fw-semibold mt-1">
                                    {{ $ditolakCount }} ditolak perlu revisi
                                </div>
                            @endif
                        </div>
                    </a>
                </div>

                <!-- Stat 3: FAQ Unit Terbit & Kesegaran -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('validator.unit.daftarFAQ', ['status' => ($staleFaqCount ?? 0) > 0 ? 'Usang' : 'Terbit']) }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #ECFDF5; color: #059669;">
                            <i class="bi bi-journal-check"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">FAQ Unit Terbit</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ number_format($terbitCount ?? 0, 0, ',', '.') }}</div>
                            <div class="fs-12 text-muted">
                                +{{ $faqTerbitThisMonth ?? 0 }} bulan ini &middot;
                                @if(($staleFaqCount ?? 0) > 0)
                                    <span style="color: #B45309; font-weight: 600;">{{ $staleFaqCount }} usang (&gt;6 bln)</span>
                                @else
                                    <span style="color: #059669; font-weight: 600;">Semua mutakhir</span>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Stat 4: Kepuasan Jawaban Unit & Akses 7 Hari -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="#feedbackSection" onclick="window.setFeedbackMode && setFeedbackMode('{{ collect($faqInteractionRows ?? [])->where('dislikes', '>', 0)->isNotEmpty() ? 'disliked' : 'all' }}')" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #FFFBEB; color: #D97706;">
                            <i class="bi bi-hand-thumbs-up"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">Kepuasan Jawaban Unit</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ $helpfulRate !== null ? ($helpfulRate . '%') : '—' }}</div>
                            <div class="fs-12 text-muted">
                                @if($helpfulRate !== null)
                                    <span class="text-success fw-semibold">{{ number_format($totalLikesCount ?? 0, 0, ',', '.') }} suka</span> &middot;
                                    <span class="{{ ($totalDislikesCount ?? 0) > 0 ? 'text-danger fw-semibold' : '' }}">{{ number_format($totalDislikesCount ?? 0, 0, ',', '.') }} belum</span>
                                @else
                                    <span>Belum ada umpan balik</span>
                                @endif
                            </div>
                            <div class="fs-11 text-muted mt-1">
                                {{ number_format($weeklyViewsCount ?? 0, 0, ',', '.') }} dilihat (7 hari)
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Row 2: Antrean Validasi Unit Teratas + Celah Pengetahuan Mahasiswa -->
            <div class="row g-3 g-xl-4 mb-4">
                <!-- Left: Top 5 Antrean Validasi Unit -->
                <div class="col-12 col-xl-7">
                    <div class="card-custom d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <h2 class="fw-bold fs-15 text-dark mb-1">Antrean Validasi Unit Teratas</h2>
                                    <div class="text-muted fs-12">Pengajuan Data Entry {{ $unitName }} yang menunggu pemeriksaan Anda</div>
                                </div>
                                <a href="{{ route('validator.unit.validasiFAQ') }}" class="fs-12 fw-semibold text-decoration-none no-print" style="color: var(--brand-maroon);">
                                    Buka Antrean &rarr;
                                </a>
                            </div>

                            @if(($pendingQueueItems ?? collect())->isNotEmpty())
                                <div class="d-flex flex-column gap-2">
                                    @foreach($pendingQueueItems as $pq)
                                        <div class="gap-row">
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                    <span class="badge rounded-pill fw-bold" style="background-color: var(--brand-maroon-soft); color: var(--brand-maroon); font-size: 0.7rem; padding: 0.22rem 0.55rem;">
                                                        {{ $pq->id }}
                                                    </span>
                                                    <span class="fs-11 text-muted">{{ $pq->versi }}</span>
                                                    @if(!empty($pq->is_overdue))
                                                        <span class="exec-pill exec-pill-danger" style="padding: 0.16rem 0.48rem; font-size: 0.67rem;">
                                                            <i class="bi bi-exclamation-circle-fill"></i> &gt; 3 hari ({{ $pq->age_days }}h)
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="fw-semibold fs-13 text-dark text-truncate" title="{{ $pq->pertanyaan }}">{{ $pq->pertanyaan }}</div>
                                                <div class="fs-11 text-muted mt-0.5">
                                                    <span><i class="bi bi-person me-1"></i>{{ $pq->data_entry_nama }}</span>
                                                    <span>&middot;</span>
                                                    <span>{{ $pq->updated_label }}</span>
                                                </div>
                                            </div>
                                            <a href="{{ route('validator.unit.validasiFAQ', ['search' => $pq->id]) }}" class="gap-action-chip flex-shrink-0 no-print">
                                                <span>Tinjau</span>
                                                <i class="bi bi-arrow-right"></i>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-3 p-3 d-flex align-items-start gap-3" style="background-color: #FAF9F5; border: 1px dashed #CBD5E1;">
                                    <div class="stat-icon" style="width: 38px; height: 38px; background-color: #ECFDF5; color: #059669;">
                                        <i class="bi bi-check2-circle fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold fs-13 text-dark mb-1">Semua antrean validasi unit sudah bersih</div>
                                        <div class="fs-12 text-muted lh-sm">
                                            Saat ini belum ada pengajuan baru dari Data Entry {{ $unitName }} yang menunggu persetujuan tahap Unit.
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="pt-3 mt-3 border-top border-light d-flex justify-content-between align-items-center fs-11 text-muted">
                            <span>Total antrean tahap Unit: <strong class="text-dark tabular-nums">{{ $menungguUnitCount ?? 0 }}</strong></span>
                            <a href="{{ route('validator.unit.validasiFAQ') }}" class="fw-semibold text-decoration-none no-print" style="color: var(--brand-maroon);">Kelola Validasi &rarr;</a>
                        </div>
                    </div>
                </div>

                <!-- Right: Celah Pengetahuan Mahasiswa (30 Hari) -->
                <div class="col-12 col-xl-5">
                    <div class="card-custom d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                <div class="min-w-0">
                                    <h2 class="fw-bold fs-15 text-dark mb-1">Celah Pengetahuan Mahasiswa</h2>
                                    <div class="text-muted fs-12">Pencarian tanpa hasil (30 hari) &middot; <strong class="text-dark">{{ $zeroResultScopeLabel ?? 'Lintas Kampus' }}</strong></div>
                                </div>
                                <span class="exec-pill {{ ($zeroResultTotal ?? 0) > 0 ? 'exec-pill-warning' : 'exec-pill-success' }}">
                                    <i class="bi bi-radar"></i>
                                    {{ number_format($zeroResultTotal ?? 0, 0, ',', '.') }} gagal temu
                                </span>
                            </div>

                            @if(($zeroResultKeywords ?? collect())->isNotEmpty())
                                <div class="d-flex flex-column gap-2">
                                    @foreach($zeroResultKeywords as $zg)
                                        <div class="gap-row">
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="fw-semibold fs-13 text-dark text-truncate" title="{{ $zg->keyword }}">&ldquo;{{ $zg->keyword }}&rdquo;</div>
                                                <div class="fs-11 text-muted d-flex flex-wrap align-items-center gap-1 mt-0.5">
                                                    <span class="fw-semibold" style="color: var(--brand-maroon);">{{ $zg->count }}&times; dicari</span>
                                                    <span>&middot;</span>
                                                    <span class="text-truncate">{{ $zg->top_segment }}</span>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-1 flex-shrink-0 no-print">
                                                <a href="{{ route('validator.unit.buatfaq', ['pertanyaan' => $zg->keyword]) }}" class="gap-action-chip" title="Buat FAQ baru dari topik ini">
                                                    <i class="bi bi-plus-lg"></i>
                                                    <span>Buat FAQ</span>
                                                </a>
                                                <a href="{{ route('validator.unit.daftarFAQ', ['search' => $zg->keyword]) }}" class="gap-action-chip" title="Cari topik serupa di Daftar FAQ">
                                                    <i class="bi bi-search"></i>
                                                    <span>Cek FAQ</span>
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-3 p-3 d-flex align-items-start gap-3" style="background-color: #FAF9F5; border: 1px dashed #CBD5E1;">
                                    <div class="stat-icon" style="width: 38px; height: 38px; background-color: #ECFDF5; color: #059669;">
                                        <i class="bi bi-check2-circle fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold fs-13 text-dark mb-1">Belum ada pencarian buntu tercatat</div>
                                        <div class="fs-12 text-muted lh-sm">
                                            Topik yang dicari mahasiswa tanpa jawaban cocok dalam 30 hari terakhir akan tampil otomatis di sini.
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="pt-3 mt-3 border-top border-light d-flex justify-content-between align-items-center fs-11 text-muted">
                            <span>Total gagal temu (30 hari): <strong class="text-dark tabular-nums">{{ $zeroResultTotal ?? 0 }}</strong></span>
                            <a href="{{ route('validator.unit.buatfaq') }}" class="fw-semibold text-decoration-none no-print" style="color: var(--brand-maroon);">Buat FAQ Baru &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 3: Kesehatan Pipeline & Tim Unit + Aktivitas & Progres Terbaru Unit -->
            <div class="row g-3 g-xl-4 mb-4">
                <!-- Left: Kesehatan & Pipeline FAQ Unit + Tim -->
                <div class="col-12 col-lg-5">
                    <div class="card-custom d-flex flex-column justify-content-between">
                        <div>
                            <h2 class="fw-bold fs-15 text-dark mb-3">Kesehatan &amp; Pipeline FAQ Unit</h2>

                            <div class="health-chart-wrap mb-3">
                                <div class="health-donut-box">
                                    <canvas id="unitContentHealthChart"></canvas>
                                    <div class="position-absolute top-50 start-50 translate-middle text-center" style="pointer-events: none;">
                                        <div class="fw-bold fs-15 text-dark lh-1 tabular-nums">{{ $totalFaq ?? 0 }}</div>
                                        <div class="fs-11 text-muted" style="font-size: 0.65rem !important;">Semua FAQ</div>
                                    </div>
                                </div>

                                <div class="health-legend-list">
                                    <a href="{{ route('validator.unit.daftarFAQ', ['status' => 'Terbit']) }}" class="health-legend-row text-decoration-none">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #236B64;"></span>
                                            <span class="text-secondary">Terbit</span>
                                        </div>
                                        <span class="health-legend-count">{{ $terbitCount ?? 0 }}</span>
                                    </a>
                                    <a href="{{ route('validator.unit.daftarFAQ', ['status' => 'Diterima']) }}" class="health-legend-row text-decoration-none">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #7C3AED;"></span>
                                            <span class="text-secondary">Diterima ADMIK</span>
                                        </div>
                                        <span class="health-legend-count">{{ $disetujuiCount ?? 0 }}</span>
                                    </a>
                                    <a href="{{ route('validator.unit.validasiFAQ') }}" class="health-legend-row text-decoration-none">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #2563EB;"></span>
                                            <span class="text-secondary">Menunggu Unit</span>
                                        </div>
                                        <span class="health-legend-count">{{ $menungguUnitCount ?? 0 }}</span>
                                    </a>
                                    <a href="{{ route('validator.unit.daftarFAQ', ['status' => 'Menunggu Validasi Admik']) }}" class="health-legend-row text-decoration-none">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #D97706;"></span>
                                            <span class="text-secondary">Menunggu ADMIK</span>
                                        </div>
                                        <span class="health-legend-count">{{ $menungguAdmikCount ?? 0 }}</span>
                                    </a>
                                    <a href="{{ route('validator.unit.daftarFAQ', ['status' => 'Ditolak']) }}" class="health-legend-row text-decoration-none">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #DC2626;"></span>
                                            <span class="text-secondary">Ditolak</span>
                                        </div>
                                        <span class="health-legend-count">{{ $ditolakCount ?? 0 }}</span>
                                    </a>
                                    <div class="health-legend-row" title="Draf dikelola Data Entry unit sebelum diajukan">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #1E293B;"></span>
                                            <span class="text-secondary">Draf (Data Entry)</span>
                                        </div>
                                        <span class="health-legend-count">{{ $draftCount ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Indikator Konten Usang (> 6 Bulan) -->
                            @if(($staleFaqCount ?? 0) > 0)
                                <div class="rounded-3 d-flex align-items-start justify-content-between gap-2 mb-3" style="background-color: #FFFBEB; border: 1px solid #FDE68A; padding: 0.7rem 0.85rem;">
                                    <div class="d-flex align-items-start gap-2 min-w-0">
                                        <i class="bi bi-clock-history text-warning fs-5 flex-shrink-0" style="color: #D97706 !important;"></i>
                                        <div class="fs-11" style="color: #92400E; line-height: 1.4;">
                                            <strong>{{ $staleFaqCount }} dari {{ $terbitCount ?? 0 }} FAQ terbit</strong> belum ditinjau &gt; 6 bulan
                                            @if(($oldestStaleDays ?? 0) > 0)
                                                (terlama {{ $oldestStaleDays }} hari).
                                            @endif
                                        </div>
                                    </div>
                                    <a href="{{ route('validator.unit.daftarFAQ', ['status' => 'Usang']) }}" class="gap-action-chip flex-shrink-0 no-print" style="border-color: #F59E0B; color: #92400E;">
                                        Tinjau &rarr;
                                    </a>
                                </div>
                            @else
                                <div class="rounded-3 d-flex align-items-center gap-2 mb-3" style="background-color: #ECFDF5; border: 1px solid #D1FAE5; padding: 0.7rem 0.85rem;">
                                    <i class="bi bi-check-circle text-success fs-5 flex-shrink-0"></i>
                                    <div class="fs-11" style="color: #065F46; line-height: 1.4;">
                                        Seluruh <strong>{{ $terbitCount ?? 0 }} FAQ terbit</strong> unit mutakhir (ditinjau dalam 6 bulan terakhir).
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Ringkasan Tim Unit -->
                        <div class="pt-2 border-top border-light no-print">
                            <a href="{{ route('validator.unit.pengguna-akses') }}" class="quick-action-item mb-0" style="background-color: #FAF9F5; border: 1px solid #EAEAE4;">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <div class="stat-icon" style="width: 32px; height: 32px; background-color: #FCEEEF; color: #85172C;">
                                        <i class="bi bi-people fs-6"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold fs-13 text-dark lh-sm text-truncate">Tim {{ $unitName }}</div>
                                        <div class="fs-11 text-muted text-truncate tabular-nums">{{ $unitDataEntryCount ?? 0 }} Data Entry &middot; {{ $unitValidatorCount ?? 0 }} Validator Unit</div>
                                    </div>
                                </div>
                                <i class="bi bi-chevron-right text-muted fs-12"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Right: Aktivitas & Progres Terbaru Unit -->
                <div class="col-12 col-lg-7">
                    <div class="card-custom d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <h2 class="fw-bold fs-15 text-dark mb-1">Aktivitas &amp; Progres Terbaru Unit</h2>
                                    <div class="text-muted fs-12">Jejak pengajuan, persetujuan, penolakan, dan penerbitan FAQ {{ $unitName }}</div>
                                </div>
                                <a href="{{ route('validator.unit.daftarFAQ') }}" class="fs-12 fw-semibold text-decoration-none no-print" style="color: var(--brand-maroon);">
                                    Daftar FAQ &rarr;
                                </a>
                            </div>

                            @if(($recentUnitLogs ?? collect())->isNotEmpty())
                                <div class="d-flex flex-column gap-2">
                                    @foreach($recentUnitLogs as $log)
                                        @php
                                            $toneColor = match ($log['tone'] ?? 'neutral') {
                                                'danger'  => ['bg' => '#FEF2F2', 'fg' => '#DC2626', 'bd' => '#FECACA'],
                                                'success' => ['bg' => '#ECFDF5', 'fg' => '#059669', 'bd' => '#A7F3D0'],
                                                'primary' => ['bg' => '#EFF6FF', 'fg' => '#1D4ED8', 'bd' => '#BFDBFE'],
                                                'warning' => ['bg' => '#FFFBEB', 'fg' => '#B45309', 'bd' => '#FDE68A'],
                                                'info'    => ['bg' => '#ECFEFF', 'fg' => '#0E7490', 'bd' => '#A5F3FC'],
                                                default   => ['bg' => '#F8FAFC', 'fg' => '#475569', 'bd' => '#E2E8F0'],
                                            };
                                        @endphp
                                        <div class="gap-row align-items-start">
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                    <a href="{{ route('validator.unit.daftarFAQ', ['search' => $log['faq_id']]) }}" class="badge rounded-pill fw-bold text-decoration-none" style="background-color: {{ $toneColor['bg'] }}; color: {{ $toneColor['fg'] }}; border: 1px solid {{ $toneColor['bd'] }}; font-size: 0.69rem; padding: 0.22rem 0.55rem;">
                                                        {{ $log['faq_id'] }}
                                                    </a>
                                                    <span class="fw-semibold fs-12 text-dark">{{ $log['label'] }}</span>
                                                </div>
                                                @if(!empty($log['faq_pertanyaan']))
                                                    <div class="fs-12 text-secondary text-truncate" title="{{ $log['faq_pertanyaan'] }}">
                                                        {{ $log['faq_pertanyaan'] }}
                                                    </div>
                                                @endif
                                                @if(!empty($log['catatan']))
                                                    <div class="fs-11 text-danger mt-0.5 text-truncate" title="{{ $log['catatan'] }}">
                                                        <i class="bi bi-chat-left-text me-1"></i>{{ \Illuminate\Support\Str::limit($log['catatan'], 110) }}
                                                    </div>
                                                @endif
                                                <div class="fs-11 text-muted mt-1">
                                                    <span>{{ $log['actor'] }}</span> &middot; <span>{{ $log['waktu'] }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-3 p-3 d-flex align-items-start gap-3" style="background-color: #FAF9F5; border: 1px dashed #CBD5E1;">
                                    <div class="stat-icon" style="width: 38px; height: 38px; background-color: #F1F5F9; color: #64748B;">
                                        <i class="bi bi-clock-history fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold fs-13 text-dark mb-1">Belum ada aktivitas validasi tercatat</div>
                                        <div class="fs-12 text-muted lh-sm">
                                            Riwayat pengajuan dari Data Entry, persetujuan Validator Unit, hingga penerbitan ADMIK akan muncul otomatis di sini.
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 4: Statistik & Umpan Balik FAQ Terbit Unit -->
            @php
                $faqRows = $faqInteractionRows ?? [];
                $dislikedFaqCount = collect($faqRows)->where('dislikes', '>', 0)->count();
                $defaultFeedbackMode = $dislikedFaqCount > 0 ? 'disliked' : 'all';
            @endphp
            <div class="row g-3 g-xl-4 mb-0" id="feedbackSection">
                <div class="col-12">
                    <div class="card-custom">
                        <div class="d-flex flex-wrap justify-content-between align-items-start align-items-md-center gap-3 mb-3">
                            <div class="min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <h2 class="fw-bold fs-15 text-dark mb-0">Statistik &amp; Umpan Balik FAQ Terbit Unit</h2>
                                    <span class="exec-pill exec-pill-neutral">Sepanjang waktu</span>
                                </div>
                                <div class="fs-12 text-muted mt-0.5">
                                    Total interaksi FAQ {{ $unitName }}: <strong>{{ number_format($totalViewsCount ?? 0, 0, ',', '.') }} views</strong> &middot;
                                    <span class="text-success fw-semibold">{{ number_format($totalLikesCount ?? 0, 0, ',', '.') }} like</span> &middot;
                                    <span class="text-danger fw-semibold">{{ number_format($totalDislikesCount ?? 0, 0, ',', '.') }} dislike</span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 no-print">
                                <div class="explorer-view-switch" role="tablist" aria-label="Filter daftar statistik FAQ unit">
                                    <button type="button"
                                        class="kms-seg-btn {{ $defaultFeedbackMode === 'disliked' ? 'active' : '' }}"
                                        id="feedbackModeDislikedBtn"
                                        role="tab"
                                        aria-selected="{{ $defaultFeedbackMode === 'disliked' ? 'true' : 'false' }}"
                                        onclick="setFeedbackMode('disliked')">
                                        Perlu Perhatian (Ada Dislike)
                                        @if($dislikedFaqCount > 0)
                                            <span class="badge rounded-pill ms-1 tabular-nums" style="background-color: #FEF2F2; color: #DC2626; border: 1px solid #FECACA; font-size: 0.65rem; padding: 0.15rem 0.42rem;">{{ $dislikedFaqCount }}</span>
                                        @endif
                                    </button>
                                    <button type="button"
                                        class="kms-seg-btn {{ $defaultFeedbackMode === 'all' ? 'active' : '' }}"
                                        id="feedbackModeAllBtn"
                                        role="tab"
                                        aria-selected="{{ $defaultFeedbackMode === 'all' ? 'true' : 'false' }}"
                                        onclick="setFeedbackMode('all')">
                                        Semua FAQ Terbit
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table activity-table mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 115px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn" data-sort="id" onclick="sortFeedbackTable('id')">
                                                KODE<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="id"></i>
                                            </button>
                                        </th>
                                        <th>PERTANYAAN FAQ</th>
                                        <th class="text-center" style="width: 105px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn justify-content-center w-100" data-sort="views" onclick="sortFeedbackTable('views')">
                                                VIEWS<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="views"></i>
                                            </button>
                                        </th>
                                        <th class="text-center" style="width: 100px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn justify-content-center w-100" data-sort="likes" onclick="sortFeedbackTable('likes')">
                                                LIKE<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="likes"></i>
                                            </button>
                                        </th>
                                        <th class="text-center" style="width: 110px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn justify-content-center w-100" data-sort="dislikes" onclick="sortFeedbackTable('dislikes')">
                                                DISLIKE<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="dislikes"></i>
                                            </button>
                                        </th>
                                        <th class="text-end no-print" style="width: 155px;">AKSI</th>
                                    </tr>
                                </thead>
                                <tbody id="faqFeedbackTableBody">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4 fs-13">Memuat statistik FAQ unit...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="pagination-bar no-print" id="faqFeedbackPagination"></div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Modal Konfirmasi Keluar -->
@php
    $lmUser = auth()->user();
    $lmName = $lmUser?->nama ?? 'Pengguna KMS';
    $lmInitials = collect(preg_split('/\s+/', trim($lmName)))
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: 'KM';
@endphp
<form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
    @csrf
</form>

<div class="modal fade" id="modalLogoutConfirm" tabindex="-1" aria-labelledby="modalLogoutTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content kms-modal-content">
            <div class="kms-modal-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="kms-modal-badge-icon" style="background-color: #FEF2F2; color: #DC2626;">
                        <i class="bi bi-box-arrow-right"></i>
                    </span>
                    <h5 class="kms-modal-title" id="modalLogoutTitle">Konfirmasi Keluar</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup" style="font-size: 0.75rem;"></button>
            </div>
            <div class="kms-modal-body">
                Apakah Anda yakin ingin mengakhiri sesi dan keluar dari sistem KMS?
                <div class="logout-user-card">
                    @include('partials.topbar-avatar', ['user' => $tbUser, 'initials' => $lmInitials])
                    <div class="lh-sm">
                        <div class="fw-bold fs-13 text-dark">{{ $lmName }}</div>
                        <div class="fs-11 text-muted">{{ $lmUser?->email }}</div>
                    </div>
                </div>
            </div>
            <div class="kms-modal-footer">
                <button type="button" class="btn-kms-cancel" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn-kms-primary" id="btnConfirmLogout" onclick="submitLogout(this)">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Ya, Keluar</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function openLogoutModal() {
        const el = document.getElementById('modalLogoutConfirm');
        if (window.bootstrap && el) {
            bootstrap.Modal.getOrCreateInstance(el).show();
        } else if (confirm('Apakah Anda yakin ingin keluar dari sistem KMS?')) {
            document.getElementById('logout-form').submit();
        }
    }

    function submitLogout(btn) {
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Memproses...</span>';
        }
        document.getElementById('logout-form').submit();
    }

    function toggleSidebar() {
        document.getElementById('sidebar')?.classList.toggle('show');
        document.getElementById('sidebarBackdrop')?.classList.toggle('d-none');
    }

    function escUnitDashHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    const faqFeedbackRows = {{ \Illuminate\Support\Js::from($faqInteractionRows ?? []) }};
    const faqListBaseUrl  = {{ \Illuminate\Support\Js::from(route('validator.unit.daftarFAQ')) }};
    const feedbackState   = {
        mode: {{ \Illuminate\Support\Js::from($defaultFeedbackMode) }},
        sortKey: {{ \Illuminate\Support\Js::from($defaultFeedbackMode === 'disliked' ? 'dislikes' : 'views') }},
        sortDir: 'desc',
        page: 1,
        perPage: 6
    };

    function truncateText(text, maxLen = 120) {
        const s = String(text || '');
        return s.length > maxLen ? (s.slice(0, maxLen).trimEnd() + '...') : s;
    }

    function compareFaqRows(a, b, key, dir) {
        const factor = dir === 'asc' ? 1 : -1;
        if (key === 'id') {
            return factor * String(a.id || '').localeCompare(String(b.id || ''), 'id', { numeric: true });
        }
        const diff = (Number(a[key] || 0) - Number(b[key] || 0));
        if (diff !== 0) return factor * diff;
        if (key === 'dislikes') {
            const viewDiff = Number(b.views || 0) - Number(a.views || 0);
            if (viewDiff !== 0) return viewDiff;
        }
        return String(a.id || '').localeCompare(String(b.id || ''), 'id', { numeric: true });
    }

    function buildFeedbackPageItems(current, totalPages) {
        if (totalPages <= 7) {
            return Array.from({ length: totalPages }, (_, i) => i + 1);
        }
        const pages = [1];
        let start = Math.max(2, current - 1);
        let end   = Math.min(totalPages - 1, current + 1);
        if (current <= 3) { start = 2; end = 4; }
        if (current >= totalPages - 2) { start = totalPages - 3; end = totalPages - 1; }
        if (start > 2) pages.push('...');
        for (let p = start; p <= end; p++) pages.push(p);
        if (end < totalPages - 1) pages.push('...');
        pages.push(totalPages);
        return pages;
    }

    function renderFeedbackTable() {
        const tbody       = document.getElementById('faqFeedbackTableBody');
        const pagEl       = document.getElementById('faqFeedbackPagination');
        const dislikedBtn = document.getElementById('feedbackModeDislikedBtn');
        const allBtn      = document.getElementById('feedbackModeAllBtn');
        if (!tbody) return;

        const isDislikedMode = feedbackState.mode === 'disliked';
        dislikedBtn?.classList.toggle('active', isDislikedMode);
        allBtn?.classList.toggle('active', !isDislikedMode);
        dislikedBtn?.setAttribute('aria-selected', isDislikedMode ? 'true' : 'false');
        allBtn?.setAttribute('aria-selected', isDislikedMode ? 'false' : 'true');

        document.querySelectorAll('.faq-sort-btn').forEach(btn => {
            const key      = btn.getAttribute('data-sort');
            const isActive = key === feedbackState.sortKey;
            btn.classList.toggle('active', isActive);
            const th = btn.closest('th');
            if (th) {
                th.setAttribute('aria-sort', isActive ? (feedbackState.sortDir === 'asc' ? 'ascending' : 'descending') : 'none');
            }
            const icon = btn.querySelector('[data-sort-icon]');
            if (icon) {
                icon.className = isActive
                    ? (feedbackState.sortDir === 'asc' ? 'bi bi-arrow-up ms-1' : 'bi bi-arrow-down ms-1')
                    : 'bi bi-arrow-down-up ms-1 opacity-50';
            }
        });

        const filtered = isDislikedMode
            ? faqFeedbackRows.filter(r => Number(r.dislikes || 0) > 0)
            : faqFeedbackRows.slice();

        filtered.sort((a, b) => compareFaqRows(a, b, feedbackState.sortKey, feedbackState.sortDir));

        const total      = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / feedbackState.perPage));
        feedbackState.page = Math.min(Math.max(1, feedbackState.page), totalPages);

        if (total === 0) {
            tbody.innerHTML = isDislikedMode
                ? '<tr><td colspan="6" class="text-center text-muted py-4 fs-13"><i class="bi bi-check-circle text-success me-1"></i>Belum ada FAQ terbit unit yang mendapat dislike.</td></tr>'
                : '<tr><td colspan="6" class="text-center text-muted py-4 fs-13">Belum ada FAQ unit yang berstatus Terbit.</td></tr>';
            if (pagEl) pagEl.innerHTML = '<span>Menampilkan 0 FAQ</span>';
            return;
        }

        const startIdx  = (feedbackState.page - 1) * feedbackState.perPage;
        const pageItems = filtered.slice(startIdx, startIdx + feedbackState.perPage);

        tbody.innerHTML = pageItems.map(row => {
            const idEsc       = escUnitDashHtml(row.id);
            const qFull       = escUnitDashHtml(row.pertanyaan);
            const qShort      = escUnitDashHtml(truncateText(row.pertanyaan, 120));
            const href        = `${escUnitDashHtml(faqListBaseUrl)}?search=${encodeURIComponent(row.id)}`;
            const editHref    = escUnitDashHtml(row.edit_url || '#');
            const dislikes    = Number(row.dislikes || 0);
            const dislikeCls  = dislikes > 0 ? 'fw-bold text-danger' : 'fw-semibold text-muted';
            const dislikeIcon = dislikes > 0 ? 'bi-hand-thumbs-down-fill' : 'bi-hand-thumbs-down';

            return `
                <tr>
                    <td class="fw-bold" style="color: var(--brand-maroon);">
                        <a href="${href}" class="text-decoration-none" style="color: var(--brand-maroon);" title="Lihat di Daftar FAQ">${idEsc}</a>
                    </td>
                    <td class="text-dark" title="${qFull}">${qShort}</td>
                    <td class="text-center fw-semibold text-dark tabular-nums"><i class="bi bi-eye text-secondary me-1"></i>${Number(row.views || 0)}</td>
                    <td class="text-center fw-semibold text-success tabular-nums"><i class="bi bi-hand-thumbs-up me-1"></i>${Number(row.likes || 0)}</td>
                    <td class="text-center ${dislikeCls} tabular-nums"><i class="bi ${dislikeIcon} me-1"></i>${dislikes}</td>
                    <td class="text-end no-print">
                        <a href="${editHref}" class="gap-action-chip" title="Buat versi pembaruan jawaban">
                            <i class="bi bi-pencil"></i>
                            <span>Perbarui</span>
                        </a>
                    </td>
                </tr>
            `;
        }).join('');

        if (pagEl) {
            const startNum    = startIdx + 1;
            const endNum      = startIdx + pageItems.length;
            const summaryHtml = `<span>Menampilkan ${startNum}&ndash;${endNum} dari ${total} FAQ</span>`;

            if (totalPages <= 1) {
                pagEl.innerHTML = summaryHtml;
            } else {
                const nums         = buildFeedbackPageItems(feedbackState.page, totalPages);
                const prevDisabled = feedbackState.page <= 1 ? 'disabled' : '';
                const nextDisabled = feedbackState.page >= totalPages ? 'disabled' : '';
                const pageBtnsHtml = nums.map(p => {
                    if (p === '...') return '<span class="page-ellipsis" aria-hidden="true">&hellip;</span>';
                    const activeCls = p === feedbackState.page ? 'active' : '';
                    return `<button type="button" class="page-btn ${activeCls}" onclick="goFeedbackPage(${p})" aria-label="Halaman ${p}">${p}</button>`;
                }).join('');

                pagEl.innerHTML = `
                    ${summaryHtml}
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                        <button type="button" class="page-btn ${prevDisabled}" onclick="goFeedbackPage(${feedbackState.page - 1})" aria-label="Halaman sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        ${pageBtnsHtml}
                        <button type="button" class="page-btn ${nextDisabled}" onclick="goFeedbackPage(${feedbackState.page + 1})" aria-label="Halaman berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                `;
            }
        }
    }

    window.setFeedbackMode = function (mode) {
        feedbackState.mode    = mode === 'disliked' ? 'disliked' : 'all';
        feedbackState.sortKey = feedbackState.mode === 'disliked' ? 'dislikes' : 'views';
        feedbackState.sortDir = 'desc';
        feedbackState.page    = 1;
        renderFeedbackTable();
    };

    window.sortFeedbackTable = function (key) {
        if (!['id', 'views', 'likes', 'dislikes'].includes(key)) return;
        if (feedbackState.sortKey === key) {
            feedbackState.sortDir = feedbackState.sortDir === 'desc' ? 'asc' : 'desc';
        } else {
            feedbackState.sortKey = key;
            feedbackState.sortDir = key === 'id' ? 'asc' : 'desc';
        }
        feedbackState.page = 1;
        renderFeedbackTable();
    };

    window.goFeedbackPage = function (page) {
        feedbackState.page = Number(page) || 1;
        renderFeedbackTable();
    };

    document.addEventListener('DOMContentLoaded', function () {
        renderFeedbackTable();

        const donutCanvas = document.getElementById('unitContentHealthChart');
        if (donutCanvas && typeof Chart !== 'undefined') {
            const healthData = [
                {{ $terbitCount ?? 0 }},
                {{ $disetujuiCount ?? 0 }},
                {{ $menungguUnitCount ?? 0 }},
                {{ $menungguAdmikCount ?? 0 }},
                {{ $ditolakCount ?? 0 }},
                {{ $draftCount ?? 0 }}
            ];
            const hasHealthData = healthData.some(v => v > 0);
            new Chart(donutCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: hasHealthData
                        ? ['Terbit', 'Diterima ADMIK', 'Menunggu Unit', 'Menunggu ADMIK', 'Ditolak', 'Draf']
                        : ['Belum ada data FAQ'],
                    datasets: [{
                        data: hasHealthData ? healthData : [1],
                        backgroundColor: hasHealthData
                            ? ['#236B64', '#7C3AED', '#2563EB', '#D97706', '#DC2626', '#1E293B']
                            : ['#E2E8F0'],
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                        hoverOffset: hasHealthData ? 4 : 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '76%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            enabled: hasHealthData,
                            backgroundColor: '#0F172A',
                            titleFont: { size: 12, family: 'Inter' },
                            bodyFont: { size: 12, family: 'Inter' },
                            padding: 8,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (context) {
                                    return ` ${context.label}: ${context.raw} FAQ`;
                                }
                            }
                        }
                    }
                }
            });
        }
    });
</script>
</body>
</html>
