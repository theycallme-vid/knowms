<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Ruang Super Admin | KMS</title>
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

    <!-- Super Admin Dashboard CSS -->
    <link rel="stylesheet" href="{{ asset('css/superadmin/style.css') }}?v={{ @filemtime(public_path('css/superadmin/style.css')) ?: 1 }}">
</head>
<body>

<div class="d-flex">
    <!-- Sidebar -->
    @include('partials.superadmin-sidebar', ['activeMenu' => 'dashboard'])

    <!-- Overlay for mobile sidebar -->
    <div class="d-lg-none position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-25 d-none" id="sidebarBackdrop" onclick="toggleSidebar()"></div>

    <!-- Main Wrapper -->
    <main class="flex-grow-1 min-vw-0">
        <!-- Top Navbar (Tanpa Pencarian) -->
        @php
            $tbUser = auth()->user();
            if ($tbUser && !$tbUser->relationLoaded('role')) {
                $tbUser->load('role');
            }
            $tbRole = $tbUser?->getRoleName() ?: 'Super Admin';
            $tbName = $tbUser?->nama ?? 'Pengguna KMS';
            $tbEmail = $tbUser?->email ?? '';
            $tbInitials = collect(preg_split('/\s+/', trim($tbName)))
                ->filter()
                ->take(2)
                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                ->implode('') ?: 'KM';
        @endphp
        <header class="top-navbar d-flex flex-wrap align-items-center justify-content-between gap-3">
            <!-- Left: Mobile Toggle & Breadcrumb -->
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-lg-none rounded-3" onclick="toggleSidebar()" aria-label="Toggle Navigation">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="top-breadcrumb d-flex align-items-center">
                    <i class="bi bi-house me-2"></i>
                    <span>Ruang kerja</span>
                    <span class="crumb-sep">/</span>
                    <span>{{ $tbRole }}</span>
                    <span class="crumb-sep">/</span>
                    <span class="crumb-current">Dashboard</span>
                </div>
            </div>

            <!-- Right: Notification & Profile -->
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
                            <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ route('superadmin.pengaturanAkun') }}">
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
            <!-- Page Header Area -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
                <div>
                    <div class="date-badge">{{ mb_strtoupper(($nowJkt ?? \Carbon\Carbon::now('Asia/Jakarta'))->translatedFormat('l, d F Y')) }} &middot; WIB (GMT+7)</div>
                    <h1 class="page-title mb-1">Dashboard</h1>
                    <p class="text-muted fs-13 mb-0">Pantau kualitas pengetahuan dan layanan informasi kampus dalam satu ruang.</p>
                </div>
                <div class="no-print d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('superadmin.logAktivitas') }}" class="btn btn-outline-secondary bg-white rounded-pill px-3 py-2 d-inline-flex align-items-center gap-2 shadow-sm text-dark fs-13 fw-medium" style="border-color: #E2E8F0;">
                        <i class="bi bi-clock-history"></i>
                        <span>Log Aktivitas</span>
                    </a>
                    <button type="button" onclick="window.print()" class="btn btn-outline-secondary bg-white rounded-pill px-4 py-2 d-inline-flex align-items-center gap-2 shadow-sm text-dark fs-13 fw-medium" style="border-color: #E2E8F0;">
                        <i class="bi bi-printer"></i>
                        <span>Cetak / PDF</span>
                    </button>
                </div>
            </div>

            <!-- 4 Executive Metric Stat Cards -->
            <div class="row g-3 g-xl-4 mb-4">
                <!-- Stat 1: FAQ Terbit Aktif & Kesegaran -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('superadmin.daftarFAQ', ['status' => 'Terbit']) }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #EFF6FF; color: #2563EB;">
                            <i class="bi bi-journal-check"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">FAQ Terbit Aktif</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ number_format($terbitCount ?? 0, 0, ',', '.') }}</div>
                            <div class="fs-12 text-muted">
                                +{{ $faqTerbitThisMonth ?? 0 }} terbit bulan ini &middot;
                                @if(($staleFaqCount ?? 0) > 0)
                                    <span style="color: #B45309; font-weight: 600;">{{ $staleFaqCount }} usang (&gt;6 bln)</span>
                                @else
                                    <span style="color: #059669; font-weight: 600;">Semua terbaru</span>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Stat 2: Keberhasilan Pencarian (30 Hari) -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="#explorerSection" onclick="focusExplorerTrend(event)" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #ECFDF5; color: #059669;">
                            <i class="bi bi-bullseye"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">Keberhasilan Pencarian (30 Hari)</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ $searchSuccessRate !== null ? ($searchSuccessRate . '%') : '—' }}</div>
                            <div class="fs-12 text-muted">
                                @if($searchSuccessRate !== null)
                                    <span>{{ number_format($realViewSearchCount ?? 0, 0, ',', '.') }} terbantu</span> &middot;
                                    <span style="color: {{ ($zeroResultTotal ?? 0) > 0 ? '#DC2626' : '#059669' }}; font-weight: 600;">{{ number_format($zeroResultTotal ?? 0, 0, ',', '.') }} buntu</span>
                                @else
                                    <span>Belum ada pencarian 30 hari ini</span>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Stat 3: Menunggu Validasi (Unit vs ADMIK) -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('superadmin.daftarFAQ', ['status' => 'Menunggu Validasi']) }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #FEF2F2; color: #DC2626;">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">Menunggu Validasi</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ $menungguCount ?? 0 }}</div>
                            <div class="fs-12 text-muted">
                                <span>{{ $unitWaitingCount ?? 0 }} Unit</span> &middot; <span>{{ $admikWaitingCount ?? 0 }} ADMIK</span>
                            </div>
                            <div class="fs-11 mt-1" style="color: {{ ($overdueWaitingCount ?? 0) > 0 ? '#DC2626' : '#059669' }}; font-weight: 600;">
                                {{ ($overdueWaitingCount ?? 0) > 0 ? ($overdueWaitingCount . ' pengajuan lebih dari 3 hari') : 'Seluruh antrean terkendali' }}
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Stat 4: Kepuasan Jawaban & Tren Akses 7 Hari -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="#feedbackSection" onclick="window.setFeedbackMode && setFeedbackMode('{{ collect($faqInteractionRows ?? [])->where('dislikes', '>', 0)->isNotEmpty() ? 'disliked' : 'all' }}')" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #FFFBEB; color: #D97706;">
                            <i class="bi bi-hand-thumbs-up"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">Kepuasan Jawaban</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ $helpfulRate !== null ? ($helpfulRate . '%') : '—' }}</div>
                            <div class="fs-12 text-muted">
                                @if($helpfulRate !== null)
                                    <span class="text-success fw-semibold">{{ number_format($totalLikesCount ?? 0, 0, ',', '.') }} membantu</span> &middot;
                                    <span class="{{ ($totalDislikesCount ?? 0) > 0 ? 'text-danger fw-semibold' : '' }}">{{ number_format($totalDislikesCount ?? 0, 0, ',', '.') }} belum</span>
                                @else
                                    <span>Belum ada umpan balik</span>
                                @endif
                            </div>
                            <div class="fs-11 text-muted mt-1">
                                <span>{{ number_format($weeklySearches ?? 0, 0, ',', '.') }} akses 7 hari</span>
                                @if($weeklyDeltaPct !== null)
                                    &middot;
                                    <span style="color: {{ $weeklyDeltaPct >= 0 ? '#059669' : '#DC2626' }}; font-weight: 600;">
                                        {{ $weeklyDeltaPct >= 0 ? '↑ +' . $weeklyDeltaPct . '%' : '↓ ' . $weeklyDeltaPct . '%' }} vs minggu lalu
                                    </span>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Row 2: Pencarian Mahasiswa + Celah Pengetahuan (Zero-Result Searches) -->
            <div class="row g-3 g-xl-4 mb-4">
                <!-- Left: Eksplorasi Analitik Kustom (Custom Explorer Manager ADMIK) -->
                <div class="col-12 col-xl-7" id="explorerSection">
                    <div class="card-custom d-flex flex-column justify-content-between">
                        <div>
                            <!-- Card Header + View Switcher -->
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-2">
                                        <h2 class="fw-bold fs-15 text-dark mb-0">Eksplorasi Kebutuhan &amp; Kinerja Unit</h2>
                                        <span id="explorerLoadingSpinner" class="spinner-border spinner-border-sm text-secondary d-none" role="status" aria-label="Memuat"></span>
                                    </div>
                                    <div class="text-muted fs-12 mt-0.5" id="explorerSubtitle">{{ $initialExplorer['subtitle'] ?? 'Topik & kata kunci yang paling banyak dicari atau dibuka mahasiswa' }}</div>
                                </div>

                                <div class="explorer-view-switch" role="tablist" aria-label="Mode tampilan analitik">
                                    <button type="button" class="kms-seg-btn active" id="explorerViewListBtn" onclick="setExplorerViewMode('list')">
                                        <i class="bi bi-list-ol me-1"></i>Peringkat
                                    </button>
                                    <button type="button" class="kms-seg-btn" id="explorerViewChartBtn" onclick="setExplorerViewMode('chart')">
                                        <i class="bi bi-bar-chart-line me-1"></i>Grafik
                                    </button>
                                </div>
                            </div>

                            <!-- Interactive Query Builder Bar -->
                            <div class="explorer-toolbar">
                                <select id="explorerMetricSelect" class="form-select explorer-select explorer-select-metric" aria-label="Pilih topik analisis">
                                    <option value="topik" selected>Topik &amp; kata kunci paling dicari</option>
                                    <option value="fakultas_akses">Fakultas paling aktif pakai KMS</option>
                                    <option value="unit_ditanya">Unit / Fakultas paling ramai ditanyakan</option>
                                    <option value="unit_faq">Unit / Fakultas dengan koleksi FAQ terbanyak</option>
                                    <option value="tren">Tren aktivitas pencarian (waktu ke waktu)</option>
                                </select>

                                <select id="explorerPeriodSelect" class="form-select explorer-select explorer-select-period" aria-label="Pilih periode waktu">
                                    <option value="7d">7 Hari Terakhir</option>
                                    <option value="30d" selected>30 Hari Terakhir</option>
                                    <option value="180d">6 Bulan (1 Semester)</option>
                                    <option value="all">Semua Waktu</option>
                                    <option value="custom">Pilih Tanggal...</option>
                                </select>

                                <button type="button" id="explorerDirBtn" class="explorer-btn-toggle" onclick="toggleExplorerSortDir()" title="Balik urutan tertinggi / terendah">
                                    <i class="bi bi-sort-down" id="explorerDirIcon"></i>
                                    <span id="explorerDirLabel">Tertinggi</span>
                                </button>
                            </div>

                            <!-- Custom Date Range Bar (Collapsible) -->
                            <div id="explorerCustomDates" class="explorer-date-bar d-none">
                                <span class="fs-11 fw-semibold text-muted">Rentang:</span>
                                <input type="date" id="explorerStartDate" class="explorer-date-input" value="{{ ($nowJkt ?? now('Asia/Jakarta'))->copy()->subDays(29)->toDateString() }}" aria-label="Tanggal mulai">
                                <span class="fs-12 text-muted">&ndash;</span>
                                <input type="date" id="explorerEndDate" class="explorer-date-input" value="{{ ($nowJkt ?? now('Asia/Jakarta'))->toDateString() }}" aria-label="Tanggal selesai">
                                <button type="button" class="btn btn-sm rounded-pill px-3 py-1 fs-11 fw-semibold text-white border-0" style="background-color: var(--brand-maroon);" onclick="fetchExplorerData()">
                                    Terapkan
                                </button>
                            </div>

                            <!-- Stage: List / Chart / Empty -->
                            <div class="explorer-stage">
                                <div id="explorerListPane" class="d-flex flex-column gap-1"></div>

                                <div id="explorerChartPane" class="d-none">
                                    <div id="explorerChartLegend" class="d-flex flex-wrap align-items-center justify-content-end gap-3 mb-2 fs-11 text-muted"></div>
                                    <div class="position-relative" style="height: 195px; width: 100%;">
                                        <canvas id="explorerDynamicChart"></canvas>
                                    </div>
                                </div>

                                <div id="explorerEmptyPane" class="d-none">
                                    <div class="rounded-3 p-3 d-flex align-items-start gap-3" style="background-color: #FAF9F5; border: 1px dashed #CBD5E1;">
                                        <div class="stat-icon" style="width: 38px; height: 38px; background-color: #FFFBEB; color: #D97706;">
                                            <i class="bi bi-sliders2 fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-semibold fs-13 text-dark mb-1" id="explorerEmptyTitle">Belum ada data pada periode ini</div>
                                            <div class="fs-12 text-muted lh-sm" id="explorerEmptyDesc">Coba ubah rentang tanggal atau pilih pertanyaan lain.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Dynamic Summary Footer -->
                        <div class="pt-3 mt-2 border-top border-light d-flex flex-wrap justify-content-between align-items-center gap-2 fs-12 text-muted">
                            <span id="explorerSummaryLeft" class="text-truncate">{{ $initialExplorer['summary_left'] ?? 'Periode: 30 Hari Terakhir' }}</span>
                            <span id="explorerSummaryRight" class="fs-11 fw-semibold text-dark tabular-nums flex-shrink-0">{{ $initialExplorer['summary_right'] ?? '' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Right (1.1): Celah Pengetahuan (Pencarian Tanpa Hasil) -->
                <div class="col-12 col-xl-5">
                    <div class="card-custom d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2.5">
                                <div>
                                    <h2 class="fw-bold fs-15 text-dark mb-1">Celah pengetahuan mahasiswa</h2>
                                    <div class="text-muted fs-12">Pencarian tanpa jawaban cocok (30 hari terakhir)</div>
                                </div>
                                @if($searchSuccessRate !== null)
                                    <span class="exec-pill {{ $searchSuccessRate >= 85 ? 'exec-pill-success' : ($searchSuccessRate >= 65 ? 'exec-pill-warning' : 'exec-pill-danger') }}">
                                        <i class="bi bi-bullseye"></i>
                                        {{ $searchSuccessRate }}% terjawab
                                    </span>
                                @else
                                    <span class="exec-pill exec-pill-neutral">
                                        <i class="bi bi-radar"></i>
                                        Pantauan aktif
                                    </span>
                                @endif
                            </div>

                            <!-- Filter Fakultas / Unit Penanya -->
                            <div class="mb-3 no-print">
                                <select id="gapUnitFilterSelect" class="form-select explorer-select w-100" aria-label="Filter asal fakultas atau tamu pada celah pengetahuan" onchange="changeGapUnitFilter(this.value)">
                                    @foreach(($gapUnitOptions ?? ['all' => 'Semua Fakultas & Tamu']) as $gOptKey => $gOptLabel)
                                        <option value="{{ $gOptKey }}" {{ ($selectedGapUnit ?? 'all') === (string) $gOptKey ? 'selected' : '' }}>
                                            Filter Unit/Fakultas: {{ $gOptLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div id="gapKeywordsContainer" class="d-flex flex-column gap-2 {{ ($zeroResultKeywords ?? collect())->isEmpty() ? 'd-none' : '' }}">
                                @foreach(($zeroResultKeywords ?? collect()) as $zg)
                                    <div class="gap-row">
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="fw-semibold fs-13 text-dark text-truncate" title="{{ $zg->keyword }}">&ldquo;{{ $zg->keyword }}&rdquo;</div>
                                            <div class="fs-11 text-muted d-flex flex-wrap align-items-center gap-1 mt-0.5">
                                                <span class="fw-semibold" style="color: var(--brand-maroon);">{{ $zg->count }}&times; dicari</span>
                                                <span>&middot;</span>
                                                <span class="text-truncate">{{ $zg->top_segment }}</span>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <a href="{{ $zg->search_url ?? route('superadmin.daftarFAQ', ['search' => $zg->keyword]) }}" class="gap-action-chip" title="Cari topik serupa di Daftar FAQ">
                                                <i class="bi bi-search"></i>
                                                <span>Cek FAQ</span>
                                            </a>
                                            <a href="{{ $zg->tag_url ?? route('superadmin.katakunci') }}" class="gap-action-chip" title="Kelola daftar kata kunci">
                                                <i class="bi bi-tag"></i>
                                                <span>Tag</span>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div id="gapEmptyContainer" class="rounded-3 p-3 d-flex align-items-start gap-3 {{ ($zeroResultKeywords ?? collect())->isNotEmpty() ? 'd-none' : '' }}" style="background-color: #FAF9F5; border: 1px dashed #CBD5E1;">
                                <div class="stat-icon" style="width: 38px; height: 38px; background-color: #ECFDF5; color: #059669;">
                                    <i class="bi bi-check2-circle fs-5"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold fs-13 text-dark mb-1">Belum ada pencarian buntu tercatat</div>
                                    <div class="fs-12 text-muted lh-sm" id="gapEmptyDesc">
                                        Saat mahasiswa atau tamu mencari topik yang belum tersedia di FAQ pada pilihan unit/fakultas ini, kata kuncinya otomatis muncul di sini.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 mt-3 border-top border-light d-flex justify-content-between align-items-center fs-11 text-muted">
                            <span>Total gagal temu (30 hari): <strong id="gapCardTotalCount" class="text-dark tabular-nums">{{ $zeroResultCardTotal ?? ($zeroResultTotal ?? 0) }}</strong></span>
                            <a href="{{ route('superadmin.daftarFAQ') }}" class="fw-semibold text-decoration-none" style="color: var(--brand-maroon);">Kelola FAQ &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 3: Pantauan per Unit / Fakultas, Kesehatan & Kesegaran Konten (#4 + 1.4), Panggilan & Tindakan Cepat (1.3 + #3) -->
            <div class="row g-3 g-xl-4 mb-4">
                <!-- Col 1: Pantauan per Unit / Fakultas -->
                <div class="col-12 col-lg-6 col-xl-5">
                    <div class="card-custom d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <h2 class="fw-bold fs-15 text-dark mb-0">Pantauan per Unit / Fakultas</h2>
                                    <div class="text-muted fs-12 mt-0.5">Jumlah FAQ terbit per unit</div>
                                </div>
                                <a href="{{ route('superadmin.kelolaUnit') }}" class="fs-12 fw-semibold text-decoration-none flex-shrink-0 no-print" style="color: var(--brand-maroon);">Kelola unit &rarr;</a>
                            </div>

                            @php
                                $unitList = $unitBottlenecks ?? collect();
                                $unitAllCount = $unitList->count();
                                $unitFakultasCount = $unitList->where('category', 'fakultas')->count();
                                $unitNonFakultasCount = $unitList->where('category', 'unit')->count();
                            @endphp
                            <div class="mb-2 no-print">
                                <div class="explorer-view-switch" role="tablist" aria-label="Filter unit atau fakultas">
                                    <button type="button" class="kms-seg-btn active" data-unit-filter="all" role="tab" aria-selected="true" onclick="filterUnitList('all')">Semua ({{ $unitAllCount }})</button>
                                    <button type="button" class="kms-seg-btn" data-unit-filter="fakultas" role="tab" aria-selected="false" onclick="filterUnitList('fakultas')">Fakultas ({{ $unitFakultasCount }})</button>
                                    <button type="button" class="kms-seg-btn" data-unit-filter="unit" role="tab" aria-selected="false" onclick="filterUnitList('unit')">Unit ({{ $unitNonFakultasCount }})</button>
                                </div>
                            </div>

                            <div id="unitListContainer" style="max-height: 250px; overflow-y: auto;">
                                @forelse(($unitBottlenecks ?? collect()) as $ub)
                                    <a href="{{ route('superadmin.daftarFAQ', ['unit_id' => $ub->id, 'status' => 'Terbit']) }}" class="unit-queue-row" data-unit-type="{{ $ub->category ?? 'unit' }}">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            <i class="bi {{ $ub->is_pusat ? 'bi-bank2' : 'bi-building' }} text-muted fs-12 flex-shrink-0"></i>
                                            <span class="fs-12 fw-medium text-dark text-truncate">{{ $ub->nama }}</span>
                                        </div>
                                        <span class="fs-11 text-muted fw-semibold tabular-nums flex-shrink-0">{{ number_format($ub->terbit ?? 0, 0, ',', '.') }} terbit</span>
                                    </a>
                                @empty
                                    <div class="fs-12 text-muted py-2">Belum ada unit terdaftar.</div>
                                @endforelse
                                <div id="unitListFilterEmpty" class="fs-12 text-muted py-2 d-none">Tidak ada data pada kategori ini.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Col 2 (#4 Fix + 1.4 Stale): Kesehatan & Kesegaran Konten -->
                <div class="col-12 col-lg-6 col-xl-4">
                    <div class="card-custom d-flex flex-column justify-content-between">
                        <div>
                            <h2 class="fw-bold fs-15 text-dark mb-3">Kesehatan &amp; kesegaran konten</h2>

                            <!-- Donut Chart & Legend (Fixed Overflow #4) -->
                            <div class="health-chart-wrap mb-3">
                                <div class="health-donut-box">
                                    <canvas id="contentHealthChart"></canvas>
                                    <div class="position-absolute top-50 start-50 translate-middle text-center" style="pointer-events: none;">
                                        <div class="fw-bold fs-15 text-dark lh-1 tabular-nums">{{ $totalFaq ?? 0 }}</div>
                                        <div class="fs-11 text-muted" style="font-size: 0.65rem !important;">Semua FAQ</div>
                                    </div>
                                </div>

                                <div class="health-legend-list">
                                    <a href="{{ route('superadmin.daftarFAQ', ['status' => 'Terbit']) }}" class="health-legend-row text-decoration-none">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #236B64;"></span>
                                            <span class="text-secondary">Terbit</span>
                                        </div>
                                        <span class="health-legend-count">{{ $terbitCount ?? 0 }}</span>
                                    </a>
                                    <a href="{{ route('superadmin.daftarFAQ', ['status' => 'Diterima']) }}" class="health-legend-row text-decoration-none">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #0284C7;"></span>
                                            <span class="text-secondary">Diterima</span>
                                        </div>
                                        <span class="health-legend-count">{{ $disetujuiCount ?? 0 }}</span>
                                    </a>
                                    <a href="{{ route('superadmin.daftarFAQ', ['status' => 'Menunggu Validasi']) }}" class="health-legend-row text-decoration-none">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #2563EB;"></span>
                                            <span class="text-secondary">Menunggu Validasi</span>
                                        </div>
                                        <span class="health-legend-count">{{ $menungguCount ?? 0 }}</span>
                                    </a>
                                    <a href="{{ route('superadmin.daftarFAQ', ['status' => 'Ditolak']) }}" class="health-legend-row text-decoration-none">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #DC2626;"></span>
                                            <span class="text-secondary">Ditolak</span>
                                        </div>
                                        <span class="health-legend-count">{{ $ditolakCount ?? 0 }}</span>
                                    </a>
                                    <div class="health-legend-row" title="Draf dikelola oleh Data Entry sebelum diajukan">
                                        <div class="health-legend-label">
                                            <span class="legend-dot flex-shrink-0" style="background-color: #1E293B;"></span>
                                            <span class="text-secondary">Draf (Data Entry)</span>
                                        </div>
                                        <span class="health-legend-count">{{ $draftCount ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="fs-11 text-muted mb-3">
                                {{ $totalFaqNonDraft ?? 0 }} FAQ tercatat pada <a href="{{ route('superadmin.daftarFAQ') }}" class="fw-semibold text-decoration-none" style="color: var(--brand-maroon);">Daftar FAQ</a> (di luar draf).
                            </div>
                        </div>

                        <!-- 1.4 Indikator Konten Usang (> 6 bulan) -->
                        <div class="d-flex flex-column gap-2">
                            @if(($staleFaqCount ?? 0) > 0)
                                <div class="rounded-3 p-2.5 d-flex align-items-start justify-content-between gap-2" style="background-color: #FFFBEB; border: 1px solid #FDE68A; padding: 0.7rem 0.85rem;">
                                    <div class="d-flex align-items-start gap-2 min-w-0">
                                        <i class="bi bi-clock-history text-warning fs-5 flex-shrink-0" style="color: #D97706 !important;"></i>
                                        <div class="fs-11" style="color: #92400E; line-height: 1.4;">
                                            <strong>{{ $staleFaqCount }} dari {{ $terbitCount ?? 0 }} FAQ terbit</strong> belum ditinjau &gt; 6 bulan
                                            @if(($oldestStaleDays ?? 0) > 0)
                                                (terlama {{ $oldestStaleDays }} hari).
                                            @endif
                                        </div>
                                    </div>
                                    <a href="{{ route('superadmin.daftarFAQ', ['status' => 'Usang']) }}" class="gap-action-chip flex-shrink-0 no-print" style="border-color: #F59E0B; color: #92400E;">
                                        Tinjau &rarr;
                                    </a>
                                </div>
                            @else
                                <div class="rounded-3 p-2.5 d-flex align-items-center gap-2" style="background-color: #ECFDF5; border: 1px solid #D1FAE5; padding: 0.7rem 0.85rem;">
                                    <i class="bi bi-check-circle text-success fs-5 flex-shrink-0"></i>
                                    <div class="fs-11" style="color: #065F46; line-height: 1.4;">
                                        Seluruh <strong>{{ $terbitCount ?? 0 }} FAQ terbit</strong> mutakhir (ditinjau dalam 6 bulan terakhir).
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Col 3 (1.3 Call Monitor + Ringkasan Layanan & Audit) -->
                <div class="col-12 col-xl-3">
                    <div class="card-custom d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h2 class="fw-bold fs-15 text-dark mb-0">Panggilan konsultasi</h2>
                                <span class="fs-11 text-muted">7 hari</span>
                            </div>

                            <div class="call-mini-grid mb-2">
                                <div class="call-mini-cell">
                                    <div class="fw-bold fs-16 text-dark tabular-nums">{{ $callStats->weekly_total ?? 0 }}</div>
                                    <div class="fs-10 text-muted">Masuk</div>
                                </div>
                                <div class="call-mini-cell">
                                    <div class="fw-bold fs-16 text-success tabular-nums">{{ $callStats->answered ?? 0 }}</div>
                                    <div class="fs-10 text-muted">Terlayani</div>
                                </div>
                                <div class="call-mini-cell">
                                    <div class="fw-bold fs-16 {{ ($callStats->missed_or_waiting ?? 0) > 0 ? 'text-danger' : 'text-dark' }} tabular-nums">{{ $callStats->missed_or_waiting ?? 0 }}</div>
                                    <div class="fs-10 text-muted">Terlewat</div>
                                </div>
                            </div>

                            <div class="d-flex flex-column gap-1.5 fs-11 text-muted mb-3 pb-3 border-bottom border-light">
                                @if(($callStats->waiting_now ?? 0) > 0)
                                    <div class="text-danger fw-semibold">
                                        <i class="bi bi-telephone-inbound-fill me-1"></i>{{ $callStats->waiting_now }} panggilan sedang menunggu dijawab.
                                    </div>
                                @endif
                                @if(!empty($callStats->top_fakultas))
                                    <div>
                                        Terbanyak dari: <strong class="text-dark">{{ $callStats->top_fakultas }}</strong>
                                    </div>
                                @elseif(($callStats->waiting_now ?? 0) === 0)
                                    <div>Belum ada panggilan langsung dalam 7 hari terakhir.</div>
                                @endif
                            </div>

                            <div class="mb-2">
                                <div class="fs-11 fw-bold text-uppercase text-muted mb-1.5" style="letter-spacing: 0.05em;">Unit Penerima Alert Call</div>
                                @if(!empty($callStats->target_units))
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($callStats->target_units as $targetUnitName)
                                            <span class="badge rounded-pill" style="background-color: #F8FAFC; color: #334155; border: 1px solid #E2E8F0; font-weight: 600;">
                                                {{ $targetUnitName }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="fs-11 text-muted">Belum ada unit penerima yang ditetapkan.</div>
                                @endif
                            </div>
                        </div>

                        <div class="pt-3 mt-2 border-top border-light no-print">
                            <a href="{{ route('superadmin.logAktivitas') }}" class="quick-action-item mb-0" style="background-color: #FAF9F5; border: 1px solid #EAEAE4;">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <div class="stat-icon" style="width: 32px; height: 32px; background-color: #FCEEEF; color: #85172C;">
                                        <i class="bi bi-clock-history fs-6"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold fs-13 text-dark lh-sm text-truncate">Log Aktivitas Sistem</div>
                                        <div class="fs-11 text-muted text-truncate">Audit FAQ, akun, unit &amp; sistem</div>
                                    </div>
                                </div>
                                <i class="bi bi-chevron-right text-muted fs-12"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section: Statistik FAQ -->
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
                                    <h2 class="fw-bold fs-15 text-dark mb-0">Statistik FAQ</h2>
                                    <span class="exec-pill exec-pill-neutral">Sepanjang waktu</span>
                                </div>
                                <div class="fs-12 text-muted mt-0.5">
                                    Total interaksi mahasiswa: <strong>{{ number_format($totalViewsCount ?? 0, 0, ',', '.') }} views</strong> &middot;
                                    <span class="text-success fw-semibold">{{ number_format($totalLikesCount ?? 0, 0, ',', '.') }} like</span> &middot;
                                    <span class="text-danger fw-semibold">{{ number_format($totalDislikesCount ?? 0, 0, ',', '.') }} dislike</span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 no-print">
                                <div class="explorer-view-switch" role="tablist" aria-label="Filter daftar statistik FAQ">
                                    <button type="button"
                                        class="kms-seg-btn {{ $defaultFeedbackMode === 'disliked' ? 'active' : '' }}"
                                        id="feedbackModeDislikedBtn"
                                        role="tab"
                                        aria-selected="{{ $defaultFeedbackMode === 'disliked' ? 'true' : 'false' }}"
                                        onclick="setFeedbackMode('disliked')">
                                        Ada Dislike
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
                                        Semua FAQ
                                    </button>
                                </div>

                                <a href="{{ route('superadmin.pengaturanSistem') }}" class="btn btn-sm rounded-pill px-3 py-1 fs-12 fw-semibold" style="background-color: #FCEEEF; color: #85172C; border: 1px solid #F5D0D6;">
                                    <i class="bi bi-sliders me-1"></i>Atur Bobot Skor
                                </a>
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
                                    </tr>
                                </thead>
                                <tbody id="faqFeedbackTableBody">
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4 fs-13">Memuat statistik FAQ...</td>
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

<!-- ══════════════════════════════════════════════════════════════════
     MODAL KONFIRMASI KELUAR (LOGOUT)
══════════════════════════════════════════════════════════════════ -->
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

    function confirmLogout() {
        openLogoutModal();
    }

    function submitLogout(btn) {
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Memproses...</span>';
        }
        document.getElementById('logout-form').submit();
    }
</script>

<!-- SweetAlert2 for modern confirmation pop-up -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Charts Initialization Scripts -->
<script>
    // Toggle Mobile Sidebar
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        sidebar.classList.toggle('show');
        backdrop.classList.toggle('d-none');
    }



    const gapSegmentsData = {{ \Illuminate\Support\Js::from($zeroResultBySegment ?? []) }};

    window.changeGapUnitFilter = function (unitKey) {
        const listEl  = document.getElementById('gapKeywordsContainer');
        const emptyEl = document.getElementById('gapEmptyContainer');
        const totalEl = document.getElementById('gapCardTotalCount');
        if (!listEl || !emptyEl) return;

        const slice = gapSegmentsData[unitKey] || gapSegmentsData['all'] || { total: 0, items: [] };
        const items = Array.isArray(slice.items) ? slice.items : [];

        if (totalEl) {
            totalEl.textContent = String(Number(slice.total || 0));
        }

        if (items.length === 0) {
            listEl.innerHTML = '';
            listEl.classList.add('d-none');
            emptyEl.classList.remove('d-none');
            return;
        }

        listEl.innerHTML = items.map(zg => {
            const kw  = escExplorerHtml(zg.keyword);
            const seg = escExplorerHtml(zg.top_segment || 'Mahasiswa');
            const sUrl = escExplorerHtml(zg.search_url || '#');
            const tUrl = escExplorerHtml(zg.tag_url || '#');
            return `
                <div class="gap-row">
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold fs-13 text-dark text-truncate" title="${kw}">&ldquo;${kw}&rdquo;</div>
                        <div class="fs-11 text-muted d-flex flex-wrap align-items-center gap-1 mt-0.5">
                            <span class="fw-semibold" style="color: var(--brand-maroon);">${Number(zg.count || 0)}&times; dicari</span>
                            <span>&middot;</span>
                            <span class="text-truncate">${seg}</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <a href="${sUrl}" class="gap-action-chip" title="Cari topik serupa di Daftar FAQ">
                            <i class="bi bi-search"></i>
                            <span>Cek FAQ</span>
                        </a>
                        <a href="${tUrl}" class="gap-action-chip" title="Kelola daftar kata kunci">
                            <i class="bi bi-tag"></i>
                            <span>Tag</span>
                        </a>
                    </div>
                </div>
            `;
        }).join('');

        emptyEl.classList.add('d-none');
        listEl.classList.remove('d-none');
    };

    const explorerEndpoint = {{ \Illuminate\Support\Js::from(route('superadmin.dashboard.explorer')) }};
    let explorerState = {{ \Illuminate\Support\Js::from($initialExplorer ?? ['metric' => 'topik', 'period' => '30d', 'dir' => 'desc', 'default_view' => 'list', 'has_data' => false, 'items' => [], 'chart' => ['type' => 'bar', 'stacked' => false, 'labels' => [], 'full_labels' => [], 'datasets' => []]]) }};
    let explorerViewMode = explorerState.default_view || 'list';
    let explorerSortDir = explorerState.dir || 'desc';
    let explorerChartInstance = null;
    let explorerAbortController = null;

    function escExplorerHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function syncExplorerControls() {
        const metricEl = document.getElementById('explorerMetricSelect');
        const periodEl = document.getElementById('explorerPeriodSelect');
        const customEl = document.getElementById('explorerCustomDates');
        const dirBtn = document.getElementById('explorerDirBtn');
        const dirIcon = document.getElementById('explorerDirIcon');
        const dirLabel = document.getElementById('explorerDirLabel');
        const listBtn = document.getElementById('explorerViewListBtn');
        const chartBtn = document.getElementById('explorerViewChartBtn');

        if (customEl && periodEl) {
            customEl.classList.toggle('d-none', periodEl.value !== 'custom');
        }
        if (dirBtn && metricEl) {
            dirBtn.classList.toggle('d-none', metricEl.value === 'tren');
        }
        if (dirIcon && dirLabel) {
            dirIcon.className = explorerSortDir === 'asc' ? 'bi bi-sort-up' : 'bi bi-sort-down';
            dirLabel.textContent = explorerSortDir === 'asc' ? 'Terendah' : 'Tertinggi';
        }
        if (listBtn && chartBtn) {
            listBtn.classList.toggle('active', explorerViewMode === 'list');
            chartBtn.classList.toggle('active', explorerViewMode === 'chart');
        }
    }

    function renderExplorerList(items) {
        const listPane = document.getElementById('explorerListPane');
        if (!listPane) return;

        listPane.innerHTML = (items || []).map((item, idx) => {
            const tag = item.href ? 'a' : 'div';
            const hrefAttr = item.href ? ` href="${escExplorerHtml(item.href)}"` : '';
            const badgeHtml = item.badge
                ? `<span class="badge rounded-pill" style="background-color: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-weight: 600;">${escExplorerHtml(item.badge)}</span>`
                : '';
            const suffix = item.unit_suffix ? ` <span class="fw-normal text-muted">${escExplorerHtml(item.unit_suffix)}</span>` : '';
            const pct = Math.max(0, Math.min(100, Number(item.bar_pct || 0)));

            return `
                <${tag}${hrefAttr} class="topic-rank-row">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="topic-rank-num">${idx + 1}</span>
                            <span class="fw-semibold fs-13 text-dark text-truncate" title="${escExplorerHtml(item.label)}">${escExplorerHtml(item.label)}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-shrink-0 fs-11">
                            ${badgeHtml}
                            <span class="fw-bold text-dark tabular-nums">${escExplorerHtml(item.value_fmt)}${suffix}</span>
                        </div>
                    </div>
                    <div class="topic-bar-track">
                        <div class="topic-bar-fill" style="width: ${pct}%;"></div>
                    </div>
                </${tag}>
            `;
        }).join('');
    }

    function renderExplorerChart(chartCfg) {
        const canvas = document.getElementById('explorerDynamicChart');
        const legendEl = document.getElementById('explorerChartLegend');
        if (!canvas || !chartCfg) return;

        if (explorerChartInstance) {
            explorerChartInstance.destroy();
            explorerChartInstance = null;
        }

        const datasetsCfg = (chartCfg.datasets || []).map((ds, i) => {
            if (chartCfg.type === 'line') {
                return {
                    label: ds.label,
                    data: ds.data || [],
                    borderColor: ds.borderColor || '#85172C',
                    backgroundColor: ds.backgroundColor || 'rgba(133, 23, 44, 0.12)',
                    borderWidth: i === 0 ? 2.5 : 1.75,
                    fill: i === 0,
                    tension: 0.35,
                    pointRadius: (ds.data || []).length <= 10 ? 3 : 0,
                    pointHoverRadius: 5
                };
            }
            return {
                label: ds.label,
                data: ds.data || [],
                backgroundColor: ds.backgroundColor || '#85172C',
                borderRadius: 5,
                maxBarThickness: 32
            };
        });

        if (legendEl) {
            if (datasetsCfg.length > 1) {
                legendEl.innerHTML = datasetsCfg.map(ds => `
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="legend-dot me-0" style="background-color: ${escExplorerHtml(ds.borderColor || ds.backgroundColor)};"></span>${escExplorerHtml(ds.label)}
                    </span>
                `).join('');
                legendEl.classList.remove('d-none');
            } else {
                legendEl.innerHTML = '';
                legendEl.classList.add('d-none');
            }
        }

        const fullLabels = chartCfg.full_labels || chartCfg.labels || [];
        explorerChartInstance = new Chart(canvas.getContext('2d'), {
            type: chartCfg.type === 'line' ? 'line' : 'bar',
            data: {
                labels: chartCfg.labels || [],
                datasets: datasetsCfg
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        titleFont: { size: 12, family: 'Inter' },
                        bodyFont: { size: 12, family: 'Inter' },
                        padding: 8,
                        cornerRadius: 8,
                        callbacks: {
                            title: function(items) {
                                const idx = items?.[0]?.dataIndex ?? 0;
                                return fullLabels[idx] || items?.[0]?.label || '';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        stacked: Boolean(chartCfg.stacked),
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#64748B',
                            font: { size: 11, family: 'Inter' }
                        }
                    },
                    y: {
                        stacked: Boolean(chartCfg.stacked),
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            color: '#94A3B8',
                            font: { size: 11, family: 'Inter' }
                        },
                        grid: {
                            color: '#F1F5F9',
                            drawBorder: false
                        },
                        border: { display: false }
                    }
                }
            }
        });
    }

    function renderExplorerState(data) {
        explorerState = data || explorerState;
        const subEl = document.getElementById('explorerSubtitle');
        const listPane = document.getElementById('explorerListPane');
        const chartPane = document.getElementById('explorerChartPane');
        const emptyPane = document.getElementById('explorerEmptyPane');
        const emptyTitle = document.getElementById('explorerEmptyTitle');
        const emptyDesc = document.getElementById('explorerEmptyDesc');
        const sumLeft = document.getElementById('explorerSummaryLeft');
        const sumRight = document.getElementById('explorerSummaryRight');

        if (subEl) subEl.textContent = explorerState.subtitle || '';
        if (sumLeft) sumLeft.textContent = explorerState.summary_left || '';
        if (sumRight) sumRight.textContent = explorerState.summary_right || '';

        syncExplorerControls();

        if (!explorerState.has_data) {
            listPane?.classList.add('d-none');
            chartPane?.classList.add('d-none');
            emptyPane?.classList.remove('d-none');
            if (emptyTitle) emptyTitle.textContent = explorerState.empty_title || 'Belum ada data pada periode ini';
            if (emptyDesc) emptyDesc.textContent = explorerState.empty_desc || 'Coba ubah rentang tanggal atau pilih pertanyaan lain.';
            return;
        }

        emptyPane?.classList.add('d-none');
        if (explorerViewMode === 'chart') {
            listPane?.classList.add('d-none');
            chartPane?.classList.remove('d-none');
            requestAnimationFrame(() => renderExplorerChart(explorerState.chart));
        } else {
            chartPane?.classList.add('d-none');
            listPane?.classList.remove('d-none');
            renderExplorerList(explorerState.items || []);
        }
    }

    window.setExplorerViewMode = function (mode) {
        explorerViewMode = mode === 'chart' ? 'chart' : 'list';
        renderExplorerState(explorerState);
    };

    window.toggleExplorerSortDir = function () {
        explorerSortDir = explorerSortDir === 'desc' ? 'asc' : 'desc';
        fetchExplorerData();
    };

    window.fetchExplorerData = function () {
        const metricEl = document.getElementById('explorerMetricSelect');
        const periodEl = document.getElementById('explorerPeriodSelect');
        const startEl = document.getElementById('explorerStartDate');
        const endEl = document.getElementById('explorerEndDate');
        const spinner = document.getElementById('explorerLoadingSpinner');
        if (!metricEl || !periodEl) return;

        const metric = metricEl.value;
        const period = periodEl.value;
        if (metric === 'tren') {
            explorerViewMode = 'chart';
        }

        const params = new URLSearchParams({
            metric: metric,
            period: period,
            dir: explorerSortDir
        });
        if (period === 'custom' && startEl?.value && endEl?.value) {
            params.set('start_date', startEl.value);
            params.set('end_date', endEl.value);
        }

        if (explorerAbortController) {
            explorerAbortController.abort();
        }
        explorerAbortController = new AbortController();
        spinner?.classList.remove('d-none');

        fetch(`${explorerEndpoint}?${params.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            signal: explorerAbortController.signal
        })
            .then(r => r.json())
            .then(res => {
                if (res && res.status === 'ok' && res.data) {
                    renderExplorerState(res.data);
                }
            })
            .catch(err => {
                if (err?.name !== 'AbortError') {
                    console.error(err);
                }
            })
            .finally(() => {
                spinner?.classList.add('d-none');
            });
    };

    window.focusExplorerTrend = function (ev) {
        if (ev) {
            ev.preventDefault();
        }
        const sec = document.getElementById('explorerSection');
        if (sec) {
            sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        const metricEl = document.getElementById('explorerMetricSelect');
        const periodEl = document.getElementById('explorerPeriodSelect');
        if (metricEl) {
            metricEl.value = 'tren';
        }
        if (periodEl) {
            periodEl.value = '30d';
        }
        explorerViewMode = 'chart';
        fetchExplorerData();
    };

    const faqFeedbackRows = {{ \Illuminate\Support\Js::from($faqRows ?? []) }};
    const faqListBaseUrl = {{ \Illuminate\Support\Js::from(route('superadmin.daftarFAQ')) }};
    const defaultFeedbackMode = {{ \Illuminate\Support\Js::from($defaultFeedbackMode ?? 'all') }};
    const feedbackState = {
        mode: defaultFeedbackMode,
        sortKey: defaultFeedbackMode === 'disliked' ? 'dislikes' : 'views',
        sortDir: 'desc',
        page: 1,
        perPage: 5
    };

    function truncateFaqText(text, maxLen) {
        const s = String(text ?? '');
        return s.length > maxLen ? s.slice(0, maxLen).trimEnd() + '...' : s;
    }

    function compareFaqRows(a, b, key, dir) {
        const sign = dir === 'asc' ? 1 : -1;
        if (key === 'id') {
            return sign * String(a.id).localeCompare(String(b.id), undefined, { numeric: true });
        }
        const diff = (Number(a[key] || 0) - Number(b[key] || 0));
        if (diff !== 0) {
            return sign * diff;
        }
        const tieKey = key === 'views' ? 'likes' : 'views';
        const tieDiff = Number(b[tieKey] || 0) - Number(a[tieKey] || 0);
        if (tieDiff !== 0) {
            return tieDiff;
        }
        return String(a.id).localeCompare(String(b.id), undefined, { numeric: true });
    }

    function buildFeedbackPageItems(current, total) {
        if (total <= 7) {
            return Array.from({ length: total }, (_, i) => i + 1);
        }
        const pages = [1];
        let winStart = Math.max(2, current - 1);
        let winEnd = Math.min(total - 1, current + 1);
        if (current <= 3) {
            winEnd = Math.max(winEnd, 4);
        }
        if (current >= total - 2) {
            winStart = Math.min(winStart, total - 3);
        }
        if (winStart > 2) {
            pages.push(winStart === 3 ? 2 : '...');
        }
        for (let p = winStart; p <= winEnd; p++) {
            pages.push(p);
        }
        if (winEnd < total - 1) {
            pages.push(winEnd === total - 2 ? total - 1 : '...');
        }
        pages.push(total);
        return pages;
    }

    function renderFeedbackTable() {
        const tbody = document.getElementById('faqFeedbackTableBody');
        const pagEl = document.getElementById('faqFeedbackPagination');
        const dislikedBtn = document.getElementById('feedbackModeDislikedBtn');
        const allBtn = document.getElementById('feedbackModeAllBtn');
        if (!tbody) return;

        const isDislikedMode = feedbackState.mode === 'disliked';
        dislikedBtn?.classList.toggle('active', isDislikedMode);
        allBtn?.classList.toggle('active', !isDislikedMode);
        dislikedBtn?.setAttribute('aria-selected', isDislikedMode ? 'true' : 'false');
        allBtn?.setAttribute('aria-selected', isDislikedMode ? 'false' : 'true');

        document.querySelectorAll('.faq-sort-btn').forEach(btn => {
            const key = btn.getAttribute('data-sort');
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

        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / feedbackState.perPage));
        feedbackState.page = Math.min(Math.max(1, feedbackState.page), totalPages);

        if (total === 0) {
            tbody.innerHTML = isDislikedMode
                ? '<tr><td colspan="5" class="text-center text-muted py-4 fs-13"><i class="bi bi-check-circle text-success me-1"></i>Belum ada FAQ yang mendapat dislike.</td></tr>'
                : '<tr><td colspan="5" class="text-center text-muted py-4 fs-13">Belum ada FAQ terbit.</td></tr>';
            if (pagEl) {
                pagEl.innerHTML = '<span>Menampilkan 0 FAQ</span>';
            }
            return;
        }

        const startIdx = (feedbackState.page - 1) * feedbackState.perPage;
        const pageItems = filtered.slice(startIdx, startIdx + feedbackState.perPage);

        tbody.innerHTML = pageItems.map(row => {
            const idEsc = escExplorerHtml(row.id);
            const qFull = escExplorerHtml(row.pertanyaan);
            const qShort = escExplorerHtml(truncateFaqText(row.pertanyaan, 130));
            const href = `${escExplorerHtml(faqListBaseUrl)}?search=${encodeURIComponent(row.id)}`;
            const dislikes = Number(row.dislikes || 0);
            const dislikeCls = dislikes > 0 ? 'fw-bold text-danger' : 'fw-semibold text-muted';
            const dislikeIcon = dislikes > 0 ? 'bi-hand-thumbs-down-fill' : 'bi-hand-thumbs-down';

            return `
                <tr>
                    <td class="fw-bold" style="color: var(--brand-maroon);">
                        <a href="${href}" class="text-decoration-none" style="color: var(--brand-maroon);" title="Lihat detail FAQ ${idEsc}">${idEsc}</a>
                    </td>
                    <td class="text-dark" title="${qFull}">${qShort}</td>
                    <td class="text-center fw-semibold text-dark tabular-nums"><i class="bi bi-eye text-secondary me-1"></i>${Number(row.views || 0)}</td>
                    <td class="text-center fw-semibold text-success tabular-nums"><i class="bi bi-hand-thumbs-up me-1"></i>${Number(row.likes || 0)}</td>
                    <td class="text-center ${dislikeCls} tabular-nums"><i class="bi ${dislikeIcon} me-1"></i>${dislikes}</td>
                </tr>
            `;
        }).join('');

        if (pagEl) {
            const startNum = startIdx + 1;
            const endNum = startIdx + pageItems.length;
            const summaryHtml = `<span>Menampilkan ${startNum}&ndash;${endNum} dari ${total} FAQ</span>`;

            if (totalPages <= 1) {
                pagEl.innerHTML = summaryHtml;
            } else {
                const nums = buildFeedbackPageItems(feedbackState.page, totalPages);
                const prevDisabled = feedbackState.page <= 1 ? 'disabled' : '';
                const nextDisabled = feedbackState.page >= totalPages ? 'disabled' : '';
                const pageButtonsHtml = nums.map(p => {
                    if (p === '...') {
                        return '<span class="page-ellipsis" aria-hidden="true">&hellip;</span>';
                    }
                    const activeCls = p === feedbackState.page ? 'active' : '';
                    return `<button type="button" class="page-btn ${activeCls}" onclick="goFeedbackPage(${p})" aria-label="Halaman ${p}">${p}</button>`;
                }).join('');

                pagEl.innerHTML = `
                    ${summaryHtml}
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                        <button type="button" class="page-btn ${prevDisabled}" onclick="goFeedbackPage(${feedbackState.page - 1})" aria-label="Halaman sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        ${pageButtonsHtml}
                        <button type="button" class="page-btn ${nextDisabled}" onclick="goFeedbackPage(${feedbackState.page + 1})" aria-label="Halaman berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                `;
            }
        }
    }

    window.setFeedbackMode = function (mode) {
        feedbackState.mode = mode === 'disliked' ? 'disliked' : 'all';
        feedbackState.sortKey = feedbackState.mode === 'disliked' ? 'dislikes' : 'views';
        feedbackState.sortDir = 'desc';
        feedbackState.page = 1;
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

    window.filterUnitList = function (type) {
        const mode = ['all', 'fakultas', 'unit'].includes(type) ? type : 'all';
        document.querySelectorAll('[data-unit-filter]').forEach(btn => {
            const isActive = btn.getAttribute('data-unit-filter') === mode;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        const container = document.getElementById('unitListContainer');
        const emptyEl = document.getElementById('unitListFilterEmpty');
        if (!container) return;

        const rows = container.querySelectorAll('.unit-queue-row[data-unit-type]');
        let visibleCount = 0;
        rows.forEach(row => {
            const show = mode === 'all' || row.getAttribute('data-unit-type') === mode;
            row.classList.toggle('d-none', !show);
            if (show) visibleCount++;
        });

        if (emptyEl) {
            emptyEl.classList.toggle('d-none', rows.length === 0 || visibleCount > 0);
        }
        container.scrollTop = 0;
    };

    document.addEventListener('DOMContentLoaded', function () {
        const metricEl = document.getElementById('explorerMetricSelect');
        const periodEl = document.getElementById('explorerPeriodSelect');

        metricEl?.addEventListener('change', function () {
            if (this.value === 'tren') {
                explorerViewMode = 'chart';
            }
            fetchExplorerData();
        });

        periodEl?.addEventListener('change', function () {
            syncExplorerControls();
            if (this.value !== 'custom') {
                fetchExplorerData();
            }
        });

        renderExplorerState(explorerState);
        renderFeedbackTable();

        // --- 2. Donut Chart: Kesehatan Konten ---
        const ctxDonut = document.getElementById('contentHealthChart').getContext('2d');
        const healthData = [
            {{ $terbitCount ?? 0 }},
            {{ $disetujuiCount ?? 0 }},
            {{ $menungguCount ?? 0 }},
            {{ $ditolakCount ?? 0 }},
            {{ $draftCount ?? 0 }}
        ];
        const hasHealthData = healthData.some(v => v > 0);
        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: hasHealthData
                    ? ['Terbit', 'Diterima', 'Menunggu Validasi', 'Ditolak', 'Draf']
                    : ['Belum ada data FAQ'],
                datasets: [{
                    data: hasHealthData ? healthData : [1],
                    backgroundColor: hasHealthData
                        ? [
                            '#236B64', // Terbit
                            '#0284C7', // Diterima
                            '#2563EB', // Menunggu Validasi
                            '#DC2626', // Ditolak
                            '#1E293B'  // Draf
                        ]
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
                            label: function(context) {
                                return ` ${context.label}: ${context.raw} FAQ`;
                            }
                        }
                    }
                }
            }
        });
    });
</script>
</body>
</html>
