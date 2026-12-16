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

    <!-- Validator & Dashboard Shared Styles -->
    <link rel="stylesheet" href="{{ asset('css/validator/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/superadmin/style.css') }}?v={{ @filemtime(public_path('css/superadmin/style.css')) ?: 1 }}">

    <style>
        .kms-rail-card {
            height: auto !important;
        }
        .kms-pipeline-track {
            height: 9px;
            width: 100%;
            border-radius: 9999px;
            background-color: #F1F5F9;
            border: 1px solid #E2E8F0;
            overflow: hidden;
            display: flex;
        }
        .kms-pipeline-tile {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.45rem;
            padding: 0.48rem 0.68rem;
            border-radius: 10px;
            border: 1px solid #EAEAE4;
            background-color: #FAF9F5;
            text-decoration: none;
            color: inherit;
            font-size: 0.75rem;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .kms-pipeline-tile:hover {
            background-color: #FFFFFF;
            border-color: #CBD5E1;
            color: inherit;
        }
        .kms-timeline-item {
            padding-left: 0.78rem;
            border-left: 2.5px solid #CBD5E1;
        }
    </style>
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

            $pendingList = $pendingQueueItems ?? collect();
            $gapsList    = $zeroResultKeywords ?? collect();
            $defaultActionTab = ($pendingList->isNotEmpty() || $gapsList->isEmpty()) ? 'queue' : 'gaps';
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

            <!-- Row 2: Command Rail 8:4 (Left Main Workspace + Right Auto-Height Status Rail) -->
            <div class="row g-3 g-xl-4 align-items-start">

                <!-- LEFT MAIN WORKSPACE (8 Columns) -->
                <div class="col-12 col-xl-8 d-flex flex-column gap-4 min-w-0">

                    <!-- Card 1: Pusat Tindakan (Antrean Validasi Unit | Celah Pencarian Mahasiswa) -->
                    <div class="card-custom kms-rail-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="explorer-view-switch" role="tablist" aria-label="Pusat tindakan Validator Unit">
                                <button type="button"
                                    class="kms-seg-btn {{ $defaultActionTab === 'queue' ? 'active' : '' }}"
                                    id="actionTabQueueBtn"
                                    role="tab"
                                    aria-selected="{{ $defaultActionTab === 'queue' ? 'true' : 'false' }}"
                                    onclick="setUnitActionTab('queue')">
                                    Antrean Validasi Unit
                                    <span class="badge rounded-pill ms-1 tabular-nums" style="background-color: {{ ($menungguUnitCount ?? 0) > 0 ? '#FEF2F2' : '#F1F5F9' }}; color: {{ ($menungguUnitCount ?? 0) > 0 ? '#DC2626' : '#475569' }}; font-size: 0.65rem; padding: 0.14rem 0.42rem;">{{ $menungguUnitCount ?? 0 }}</span>
                                </button>
                                <button type="button"
                                    class="kms-seg-btn {{ $defaultActionTab === 'gaps' ? 'active' : '' }}"
                                    id="actionTabGapsBtn"
                                    role="tab"
                                    aria-selected="{{ $defaultActionTab === 'gaps' ? 'true' : 'false' }}"
                                    onclick="setUnitActionTab('gaps')">
                                    Celah Pencarian Mahasiswa
                                    <span class="badge rounded-pill ms-1 tabular-nums" style="background-color: {{ $gapsList->isNotEmpty() ? '#FFFBEB' : '#F1F5F9' }}; color: {{ $gapsList->isNotEmpty() ? '#B45309' : '#475569' }}; font-size: 0.65rem; padding: 0.14rem 0.42rem;">{{ $gapsList->count() }}</span>
                                </button>
                            </div>

                            <a href="{{ $defaultActionTab === 'queue' ? route('validator.unit.validasiFAQ') : route('validator.unit.buatfaq') }}"
                               id="actionHeaderLink"
                               class="fs-12 fw-semibold text-decoration-none no-print"
                               style="color: var(--brand-maroon);">
                                {{ $defaultActionTab === 'queue' ? 'Buka Antrean →' : '+ Buat FAQ Baru →' }}
                            </a>
                        </div>

                        <!-- Tab Pane 1: Antrean Validasi Unit -->
                        <div id="actionPaneQueue" class="{{ $defaultActionTab === 'queue' ? '' : 'd-none' }}">
                            @if($pendingList->isNotEmpty())
                                <div class="d-flex flex-column gap-2">
                                    @foreach($pendingList as $pq)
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
                                <div class="rounded-3 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3" style="background-color: #FAF9F5; border: 1px dashed #CBD5E1;">
                                    <div class="d-flex align-items-start gap-3 min-w-0">
                                        <div class="stat-icon" style="width: 38px; height: 38px; background-color: #ECFDF5; color: #059669;">
                                            <i class="bi bi-check2-circle fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-semibold fs-13 text-dark mb-0.5">Semua antrean validasi unit sudah bersih</div>
                                            <div class="fs-12 text-muted lh-sm">
                                                Saat ini tidak ada pengajuan Data Entry {{ $unitName }} yang menunggu persetujuan Anda.
                                            </div>
                                        </div>
                                    </div>
                                    @if($gapsList->isNotEmpty())
                                        <button type="button" onclick="setUnitActionTab('gaps')" class="gap-action-chip no-print" style="border-color: var(--brand-maroon); color: var(--brand-maroon);">
                                            <span>Lihat Celah Pencarian ({{ $gapsList->count() }})</span>
                                            <i class="bi bi-arrow-right"></i>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- Tab Pane 2: Celah Pencarian Mahasiswa (30 Hari) -->
                        <div id="actionPaneGaps" class="{{ $defaultActionTab === 'gaps' ? '' : 'd-none' }}">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5 pb-2 border-bottom border-light">
                                <div class="fs-12 text-muted">
                                    Pencarian tanpa hasil (30 hari) &middot; <strong class="text-dark">{{ $zeroResultScopeLabel ?? 'Lintas Kampus' }}</strong>
                                </div>
                                <span class="exec-pill {{ ($zeroResultTotal ?? 0) > 0 ? 'exec-pill-warning' : 'exec-pill-success' }}">
                                    <i class="bi bi-radar"></i>
                                    {{ number_format($zeroResultTotal ?? 0, 0, ',', '.') }} gagal temu
                                </span>
                            </div>

                            @if($gapsList->isNotEmpty())
                                <div class="d-flex flex-column gap-2">
                                    @foreach($gapsList as $zg)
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
                                        <div class="fw-semibold fs-13 text-dark mb-0.5">Belum ada pencarian buntu tercatat</div>
                                        <div class="fs-12 text-muted lh-sm">
                                            Belum ada topik pencarian mahasiswa {{ !empty($isFacultyUnit) ? ('khusus ' . $unitName) : 'lintas kampus' }} tanpa jawaban cocok dalam 30 hari terakhir.
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Card 2: Statistik & Umpan Balik FAQ Terbit Unit -->
                    @php
                        $faqRows = $faqInteractionRows ?? [];
                        $dislikedFaqCount = collect($faqRows)->where('dislikes', '>', 0)->count();
                        $defaultFeedbackMode = $dislikedFaqCount > 0 ? 'disliked' : 'all';
                    @endphp
                    <div class="card-custom kms-rail-card" id="feedbackSection">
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
                                        Semua Terbit ({{ count($faqRows) }})
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table activity-table mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 105px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn" data-sort="id" onclick="sortFeedbackTable('id')">
                                                KODE<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="id"></i>
                                            </button>
                                        </th>
                                        <th>PERTANYAAN FAQ</th>
                                        <th class="text-center" style="width: 90px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn justify-content-center w-100" data-sort="views" onclick="sortFeedbackTable('views')">
                                                VIEWS<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="views"></i>
                                            </button>
                                        </th>
                                        <th class="text-center" style="width: 85px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn justify-content-center w-100" data-sort="likes" onclick="sortFeedbackTable('likes')">
                                                LIKE<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="likes"></i>
                                            </button>
                                        </th>
                                        <th class="text-center" style="width: 95px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn justify-content-center w-100" data-sort="dislikes" onclick="sortFeedbackTable('dislikes')">
                                                DISLIKE<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="dislikes"></i>
                                            </button>
                                        </th>
                                        <th class="text-end no-print" style="width: 115px;">AKSI</th>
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

                <!-- RIGHT STATUS RAIL (4 Columns, Auto-Height Stacked Cards) -->
                <div class="col-12 col-xl-4 d-flex flex-column gap-4 min-w-0">

                    <!-- Rail Card 1: Kesehatan Pipeline Unit + Tim -->
                    @php
                        $totalPipe = max(1, (int) ($totalFaq ?? 0));
                        $pctTerbit = (int) round((($terbitCount ?? 0) / $totalPipe) * 100);
                        $pctWait   = (int) round(((($menungguUnitCount ?? 0) + ($menungguAdmikCount ?? 0) + ($disetujuiCount ?? 0)) / $totalPipe) * 100);
                        $pctRej    = (int) round((($ditolakCount ?? 0) / $totalPipe) * 100);
                        $pctDraft  = max(0, 100 - $pctTerbit - $pctWait - $pctRej);
                    @endphp
                    <div class="card-custom kms-rail-card">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                            <div class="min-w-0">
                                <h2 class="fw-bold fs-15 text-dark mb-0">Kesehatan Pipeline Unit</h2>
                                <div class="fs-12 text-muted mt-0.5 tabular-nums">Komposisi {{ $totalFaq ?? 0 }} FAQ {{ $unitName }}</div>
                            </div>
                            <span class="exec-pill {{ ($staleFaqCount ?? 0) > 0 ? 'exec-pill-warning' : 'exec-pill-success' }}">
                                {{ ($staleFaqCount ?? 0) > 0 ? ($staleFaqCount . ' usang') : 'Mutakhir' }}
                            </span>
                        </div>

                        <!-- Stacked Progress Bar -->
                        <div class="kms-pipeline-track mb-3" role="img" aria-label="Proporsi status FAQ unit">
                            @if(($totalFaq ?? 0) > 0)
                                @if($pctTerbit > 0)
                                    <div style="width: {{ $pctTerbit }}%; background-color: #236B64;" title="Terbit: {{ $terbitCount ?? 0 }}"></div>
                                @endif
                                @if($pctWait > 0)
                                    <div style="width: {{ $pctWait }}%; background-color: #2563EB;" title="Dalam Antrean: {{ ($menungguUnitCount ?? 0) + ($menungguAdmikCount ?? 0) + ($disetujuiCount ?? 0) }}"></div>
                                @endif
                                @if($pctRej > 0)
                                    <div style="width: {{ $pctRej }}%; background-color: #DC2626;" title="Ditolak: {{ $ditolakCount ?? 0 }}"></div>
                                @endif
                                @if($pctDraft > 0)
                                    <div style="width: {{ $pctDraft }}%; background-color: #64748B;" title="Draf Data Entry: {{ $draftCount ?? 0 }}"></div>
                                @endif
                            @endif
                        </div>

                        <!-- Compact 2x3 Clickable Status Grid -->
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <a href="{{ route('validator.unit.daftarFAQ', ['status' => 'Terbit']) }}" class="kms-pipeline-tile">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #236B64;"></span>Terbit
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $terbitCount ?? 0 }}</strong>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="{{ route('validator.unit.daftarFAQ', ['status' => 'Diterima']) }}" class="kms-pipeline-tile">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #7C3AED;"></span>Siap Terbit
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $disetujuiCount ?? 0 }}</strong>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="{{ route('validator.unit.validasiFAQ') }}" class="kms-pipeline-tile">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #2563EB;"></span>Antre Unit
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $menungguUnitCount ?? 0 }}</strong>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="{{ route('validator.unit.daftarFAQ', ['status' => 'Menunggu Validasi Admik']) }}" class="kms-pipeline-tile">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #D97706;"></span>Di ADMIK
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $menungguAdmikCount ?? 0 }}</strong>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="{{ route('validator.unit.daftarFAQ', ['status' => 'Ditolak']) }}" class="kms-pipeline-tile">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #DC2626;"></span>Ditolak
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $ditolakCount ?? 0 }}</strong>
                                </a>
                            </div>
                            <div class="col-6">
                                <div class="kms-pipeline-tile" title="Draf dikelola Data Entry unit sebelum diajukan">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #1E293B;"></span>Draf DE
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $draftCount ?? 0 }}</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Compact Freshness Strip -->
                        @if(($staleFaqCount ?? 0) > 0)
                            <div class="rounded-3 d-flex align-items-center justify-content-between gap-2 mb-3" style="background-color: #FFFBEB; border: 1px solid #FDE68A; padding: 0.6rem 0.78rem;">
                                <div class="fs-11" style="color: #92400E; line-height: 1.35;">
                                    <i class="bi bi-clock-history me-1"></i>
                                    <strong>{{ $staleFaqCount }} FAQ terbit</strong> &gt; 6 bln
                                    @if(($oldestStaleDays ?? 0) > 0)
                                        ({{ $oldestStaleDays }} hari)
                                    @endif
                                </div>
                                <a href="{{ route('validator.unit.daftarFAQ', ['status' => 'Usang']) }}" class="gap-action-chip flex-shrink-0 no-print" style="border-color: #F59E0B; color: #92400E;">
                                    Tinjau &rarr;
                                </a>
                            </div>
                        @else
                            <div class="rounded-3 d-flex align-items-center gap-2 mb-3" style="background-color: #ECFDF5; border: 1px solid #D1FAE5; padding: 0.58rem 0.78rem;">
                                <i class="bi bi-check-circle text-success flex-shrink-0"></i>
                                <div class="fs-11" style="color: #065F46; line-height: 1.35;">
                                    Seluruh <strong>{{ $terbitCount ?? 0 }} FAQ terbit</strong> ditinjau dalam 6 bulan terakhir.
                                </div>
                            </div>
                        @endif

                        <!-- Integrated Team Strip -->
                        <div class="pt-2.5 border-top border-light d-flex align-items-center justify-content-between gap-2 fs-12 no-print">
                            <div class="min-w-0 text-truncate">
                                <span class="fw-semibold text-dark">Tim Unit:</span>
                                <span class="text-muted tabular-nums">{{ $unitDataEntryCount ?? 0 }} Data Entry &middot; {{ $unitValidatorCount ?? 0 }} Validator</span>
                            </div>
                            <a href="{{ route('validator.unit.pengguna-akses') }}" class="fw-semibold text-decoration-none flex-shrink-0" style="color: var(--brand-maroon);">
                                Kelola &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Rail Card 2: Status Terakhir FAQ Unit (Deduplicated: 1 Status per FAQ) -->
                    <div class="card-custom kms-rail-card">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <div class="min-w-0">
                                <h2 class="fw-bold fs-15 text-dark mb-0">Status Terakhir FAQ Unit</h2>
                                <div class="fs-12 text-muted mt-0.5">Pergerakan terbaru (1 status terakhir per FAQ)</div>
                            </div>
                            <a href="{{ route('validator.unit.daftarFAQ') }}" class="fs-12 fw-semibold text-decoration-none flex-shrink-0 no-print" style="color: var(--brand-maroon);">
                                Daftar FAQ &rarr;
                            </a>
                        </div>

                        @if(($recentUnitLogs ?? collect())->isNotEmpty())
                            <div class="d-flex flex-column gap-3">
                                @foreach($recentUnitLogs as $log)
                                    @php
                                        $toneTheme = match ($log['tone'] ?? 'neutral') {
                                            'danger'  => ['bg' => '#FEF2F2', 'fg' => '#DC2626', 'bd' => '#FECACA', 'line' => '#DC2626'],
                                            'success' => ['bg' => '#ECFDF5', 'fg' => '#059669', 'bd' => '#A7F3D0', 'line' => '#059669'],
                                            'primary' => ['bg' => '#EFF6FF', 'fg' => '#1D4ED8', 'bd' => '#BFDBFE', 'line' => '#2563EB'],
                                            'warning' => ['bg' => '#FFFBEB', 'fg' => '#B45309', 'bd' => '#FDE68A', 'line' => '#D97706'],
                                            'info'    => ['bg' => '#ECFEFF', 'fg' => '#0E7490', 'bd' => '#A5F3FC', 'line' => '#0891B2'],
                                            default   => ['bg' => '#F8FAFC', 'fg' => '#475569', 'bd' => '#E2E8F0', 'line' => '#94A3B8'],
                                        };
                                    @endphp
                                    <div class="kms-timeline-item" style="border-left-color: {{ $toneTheme['line'] }};">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                                            <div class="d-flex flex-wrap align-items-center gap-1.5 min-w-0">
                                                <a href="{{ route('validator.unit.daftarFAQ', ['search' => $log['faq_id']]) }}" class="badge rounded-pill fw-bold text-decoration-none" style="background-color: {{ $toneTheme['bg'] }}; color: {{ $toneTheme['fg'] }}; border: 1px solid {{ $toneTheme['bd'] }}; font-size: 0.68rem; padding: 0.2rem 0.5rem;">
                                                    {{ $log['faq_id'] }}
                                                </a>
                                                <span class="fw-semibold fs-12 text-dark">{{ $log['label'] }}</span>
                                            </div>
                                        </div>

                                        @if(!empty($log['faq_pertanyaan']))
                                            <div class="fs-12 text-secondary text-truncate" title="{{ $log['faq_pertanyaan'] }}">
                                                {{ $log['faq_pertanyaan'] }}
                                            </div>
                                        @endif

                                        @if(!empty($log['catatan']))
                                            <div class="rounded-3 mt-1.5 px-2.5 py-1.5 fs-11" style="background-color: #FEF2F2; border: 1px solid #FECACA; color: #991B1B;">
                                                <strong>Catatan Revisi:</strong> {{ \Illuminate\Support\Str::limit($log['catatan'], 120) }}
                                            </div>
                                        @endif

                                        <div class="fs-11 text-muted mt-1">
                                            <span>{{ $log['actor'] }}</span> &middot; <span>{{ $log['waktu'] }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-3 p-3 d-flex align-items-start gap-3" style="background-color: #FAF9F5; border: 1px dashed #CBD5E1;">
                                <div class="stat-icon" style="width: 36px; height: 36px; background-color: #F1F5F9; color: #64748B;">
                                    <i class="bi bi-clock-history fs-6"></i>
                                </div>
                                <div class="fs-12 text-muted lh-sm">
                                    Belum ada pergerakan status FAQ tercatat di {{ $unitName }}.
                                </div>
                            </div>
                        @endif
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

    const validasiQueueUrl = {{ \Illuminate\Support\Js::from(route('validator.unit.validasiFAQ')) }};
    const buatFaqUrl       = {{ \Illuminate\Support\Js::from(route('validator.unit.buatfaq')) }};

    window.setUnitActionTab = function (tab) {
        const isQueue  = tab !== 'gaps';
        const qBtn     = document.getElementById('actionTabQueueBtn');
        const gBtn     = document.getElementById('actionTabGapsBtn');
        const qPane    = document.getElementById('actionPaneQueue');
        const gPane    = document.getElementById('actionPaneGaps');
        const hdrLink  = document.getElementById('actionHeaderLink');

        qBtn?.classList.toggle('active', isQueue);
        gBtn?.classList.toggle('active', !isQueue);
        qBtn?.setAttribute('aria-selected', isQueue ? 'true' : 'false');
        gBtn?.setAttribute('aria-selected', isQueue ? 'false' : 'true');
        qPane?.classList.toggle('d-none', !isQueue);
        gPane?.classList.toggle('d-none', isQueue);

        if (hdrLink) {
            hdrLink.href = isQueue ? validasiQueueUrl : buatFaqUrl;
            hdrLink.textContent = isQueue ? 'Buka Antrean →' : '+ Buat FAQ Baru →';
        }
    };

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

    function truncateText(text, maxLen = 110) {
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
            const qShort      = escUnitDashHtml(truncateText(row.pertanyaan, 110));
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
    });
</script>
</body>
</html>
