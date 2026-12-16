<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Ruang Validator Admik | KMS</title>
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
    <link rel="stylesheet" href="{{ asset('css/validator/style.css') }}?v={{ @filemtime(public_path('css/validator/style.css')) ?: 1 }}">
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
    <!-- Sidebar Dinamis Validator Admik -->
    @include('partials.validator-sidebar', [
        'activeMenu'           => 'dashboard',
        'admikQueueBadgeCount' => $menungguAdmikCount ?? 0,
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
            $tbRole = ($tbUser?->getRoleName() ?: 'Validator') . ' · ' . ($unitName ?? 'Direktorat Akademik');
            $tbName = $tbUser?->nama ?? 'Pengguna KMS';
            $tbEmail = $tbUser?->email ?? '';
            $tbInitials = collect(preg_split('/\s+/', trim($tbName)))
                ->filter()
                ->take(2)
                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                ->implode('') ?: 'KM';

            $queueList   = $admikQueueItems ?? collect();
            $publishList = $readyPublishItems ?? collect();
            $gapsList    = $zeroResultKeywords ?? collect();

            $defaultActionTab = match (true) {
                $queueList->isNotEmpty()   => 'queue',
                $publishList->isNotEmpty() => 'publish',
                $gapsList->isNotEmpty()    => 'gaps',
                default                    => 'queue',
            };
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
                    <span>Validator</span>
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
                            <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ route('validator.pengaturanAkun') }}">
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
                    <p class="text-muted fs-13 mb-0">Meja redaksi, validasi tahap akhir, dan penerbitan FAQ lintas unit Direktorat Akademik.</p>
                </div>
                <div class="no-print d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('validator.buatfaq') }}" class="btn btn-maroon rounded-pill px-3 py-2 d-inline-flex align-items-center gap-2 fs-13">
                        <i class="bi bi-plus-lg"></i>
                        <span>Buat FAQ</span>
                    </a>
                    <button type="button" onclick="window.print()" class="btn btn-outline-secondary bg-white rounded-pill px-3 py-2 d-inline-flex align-items-center gap-2 shadow-sm text-dark fs-13 fw-medium" style="border-color: #E2E8F0;">
                        <i class="bi bi-printer"></i>
                        <span>Cetak / PDF</span>
                    </button>
                </div>
            </div>

            <!-- Row 1: 4 Clickable Editorial & Publishing KPI Cards -->
            <div class="row g-3 g-xl-4 mb-4">
                <!-- Stat 1: Menunggu Validasi ADMIK -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('validator.validasiFAQ') }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #FEF2F2; color: #DC2626;">
                            <i class="bi bi-list-check"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">Menunggu Validasi ADMIK</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ number_format($menungguAdmikCount ?? 0, 0, ',', '.') }}</div>
                            <div class="fs-12" style="color: {{ ($overdueAdmikCount ?? 0) > 0 ? '#DC2626' : '#059669' }}; font-weight: 600;">
                                {{ ($overdueAdmikCount ?? 0) > 0 ? ($overdueAdmikCount . ' mengendap > 3 hari') : 'Antrean ADMIK terkendali' }}
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Stat 2: Siap Terbit & Terjadwal Tayang -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('validator.validasiFAQ') }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #EDE9FE; color: #7C3AED;">
                            <i class="bi bi-calendar2-check"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">Siap Terbit &amp; Terjadwal</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ number_format($disetujuiCount ?? 0, 0, ',', '.') }}</div>
                            <div class="fs-12 text-muted">
                                <span class="fw-semibold text-dark">{{ $readyToPublishCount ?? 0 }} siap terbit</span> &middot;
                                <span>{{ $scheduledPublishCount ?? 0 }} terjadwal</span>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Stat 3: FAQ Terbit Kampus & Kesegaran -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('validator.daftarFAQ', ['status' => ($staleFaqCount ?? 0) > 0 ? 'Usang' : 'Terbit']) }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #ECFDF5; color: #059669;">
                            <i class="bi bi-journal-check"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">FAQ Terbit Kampus</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ number_format($terbitCount ?? 0, 0, ',', '.') }}</div>
                            <div class="fs-12 text-muted">
                                +{{ $faqTerbitThisMonth ?? 0 }} bln ini &middot;
                                @if(($staleFaqCount ?? 0) > 0)
                                    <span style="color: #B45309; font-weight: 600;">{{ $staleFaqCount }} usang (&gt;6 bln)</span>
                                @else
                                    <span style="color: #059669; font-weight: 600;">Semua mutakhir</span>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Stat 4: Kepuasan & Celah Pencarian (30 Hari) -->
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="#feedbackSection" onclick="window.setFeedbackMode && setFeedbackMode('{{ collect($faqInteractionRows ?? [])->where('dislikes', '>', 0)->isNotEmpty() ? 'disliked' : 'all' }}')" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color: #FFFBEB; color: #D97706;">
                            <i class="bi bi-hand-thumbs-up"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fs-12 text-muted fw-medium mb-1">Kepuasan &amp; Celah (30 Hari)</div>
                            <div class="fs-24 fw-bold text-dark lh-1 mb-1 tabular-nums">{{ $helpfulRate !== null ? ($helpfulRate . '%') : '—' }}</div>
                            <div class="fs-12 text-muted">
                                @if($helpfulRate !== null)
                                    <span class="text-success fw-semibold">{{ number_format($totalLikesCount ?? 0, 0, ',', '.') }} suka</span> &middot;
                                    <span class="{{ ($totalDislikesCount ?? 0) > 0 ? 'text-danger fw-semibold' : '' }}">{{ number_format($totalDislikesCount ?? 0, 0, ',', '.') }} belum</span>
                                @else
                                    <span>Belum ada umpan balik</span>
                                @endif
                            </div>
                            <div class="fs-11 mt-1" style="color: {{ ($zeroResultTotal ?? 0) > 0 ? '#B45309' : '#64748B' }}; font-weight: 600;">
                                {{ number_format($zeroResultTotal ?? 0, 0, ',', '.') }} pencarian buntu
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Row 2: Command Rail 8:4 -->
            <div class="row g-3 g-xl-4 align-items-start">

                <!-- LEFT MAIN WORKSPACE (8 Columns) -->
                <div class="col-12 col-xl-8 d-flex flex-column gap-4 min-w-0">

                    <!-- Card 1: Pusat Tindakan Redaksi ADMIK (3 Tabs) -->
                    <div class="card-custom kms-rail-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="explorer-view-switch" role="tablist" aria-label="Pusat tindakan redaksi ADMIK">
                                <button type="button"
                                    class="kms-seg-btn {{ $defaultActionTab === 'queue' ? 'active' : '' }}"
                                    id="actionTabQueueBtn"
                                    role="tab"
                                    aria-selected="{{ $defaultActionTab === 'queue' ? 'true' : 'false' }}"
                                    onclick="setAdmikActionTab('queue')">
                                    Antrean Validasi ADMIK
                                    <span class="badge rounded-pill ms-1 tabular-nums" style="background-color: {{ ($menungguAdmikCount ?? 0) > 0 ? '#FEF2F2' : '#F1F5F9' }}; color: {{ ($menungguAdmikCount ?? 0) > 0 ? '#DC2626' : '#475569' }}; font-size: 0.65rem; padding: 0.14rem 0.42rem;">{{ $menungguAdmikCount ?? 0 }}</span>
                                </button>
                                <button type="button"
                                    class="kms-seg-btn {{ $defaultActionTab === 'publish' ? 'active' : '' }}"
                                    id="actionTabPublishBtn"
                                    role="tab"
                                    aria-selected="{{ $defaultActionTab === 'publish' ? 'true' : 'false' }}"
                                    onclick="setAdmikActionTab('publish')">
                                    Siap Terbit &amp; Jadwal
                                    <span class="badge rounded-pill ms-1 tabular-nums" style="background-color: {{ ($disetujuiCount ?? 0) > 0 ? '#EDE9FE' : '#F1F5F9' }}; color: {{ ($disetujuiCount ?? 0) > 0 ? '#7C3AED' : '#475569' }}; font-size: 0.65rem; padding: 0.14rem 0.42rem;">{{ $disetujuiCount ?? 0 }}</span>
                                </button>
                                <button type="button"
                                    class="kms-seg-btn {{ $defaultActionTab === 'gaps' ? 'active' : '' }}"
                                    id="actionTabGapsBtn"
                                    role="tab"
                                    aria-selected="{{ $defaultActionTab === 'gaps' ? 'true' : 'false' }}"
                                    onclick="setAdmikActionTab('gaps')">
                                    Celah Pencarian
                                    <span class="badge rounded-pill ms-1 tabular-nums" style="background-color: {{ ($zeroResultTotal ?? 0) > 0 ? '#FFFBEB' : '#F1F5F9' }}; color: {{ ($zeroResultTotal ?? 0) > 0 ? '#B45309' : '#475569' }}; font-size: 0.65rem; padding: 0.14rem 0.42rem;">{{ $zeroResultTotal ?? 0 }}</span>
                                </button>
                            </div>

                            @php
                                $hdrLinkHref = $defaultActionTab === 'gaps' ? route('validator.buatfaq') : route('validator.validasiFAQ');
                                $hdrLinkText = match ($defaultActionTab) {
                                    'publish' => 'Kelola Publikasi →',
                                    'gaps'    => '+ Buat FAQ Baru →',
                                    default   => 'Buka Antrean →',
                                };
                            @endphp
                            <a href="{{ $hdrLinkHref }}"
                               id="actionHeaderLink"
                               class="fs-12 fw-semibold text-decoration-none no-print"
                               style="color: var(--brand-maroon);">
                                {{ $hdrLinkText }}
                            </a>
                        </div>

                        <!-- Tab Pane 1: Antrean Validasi ADMIK -->
                        <div id="actionPaneQueue" class="{{ $defaultActionTab === 'queue' ? '' : 'd-none' }}">
                            @if($queueList->isNotEmpty())
                                <div class="d-flex flex-column gap-2">
                                    @foreach($queueList as $pq)
                                        <div class="gap-row">
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                    <span class="badge rounded-pill fw-bold" style="background-color: var(--brand-maroon-soft); color: var(--brand-maroon); font-size: 0.7rem; padding: 0.22rem 0.55rem;">
                                                        {{ $pq->id }}
                                                    </span>
                                                    <span class="fs-11 text-muted">{{ $pq->versi }}</span>
                                                    <span class="kms-unit-pill {{ !empty($pq->unit_is_pusat) ? 'is-pusat' : '' }}" style="font-size: 0.68rem; padding: 0.16rem 0.5rem;">
                                                        <i class="bi {{ !empty($pq->unit_is_pusat) ? 'bi-bank2' : 'bi-building' }}"></i>{{ $pq->unit_nama }}
                                                    </span>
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
                                            <a href="{{ route('validator.validasiFAQ', ['search' => $pq->id]) }}" class="gap-action-chip flex-shrink-0 no-print">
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
                                            <div class="fw-semibold fs-13 text-dark mb-0.5">Antrean validasi ADMIK bersih</div>
                                            <div class="fs-12 text-muted lh-sm">
                                                Belum ada pengajuan dari unit atau Data Entry Pusat yang menunggu validasi tahap akhir.
                                            </div>
                                        </div>
                                    </div>
                                    @if($publishList->isNotEmpty())
                                        <button type="button" onclick="setAdmikActionTab('publish')" class="gap-action-chip no-print" style="border-color: #7C3AED; color: #7C3AED;">
                                            <span>Lihat Siap Terbit ({{ $disetujuiCount ?? 0 }})</span>
                                            <i class="bi bi-arrow-right"></i>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- Tab Pane 2: Siap Terbit & Jadwal Tayang -->
                        <div id="actionPanePublish" class="{{ $defaultActionTab === 'publish' ? '' : 'd-none' }}">
                            @if($publishList->isNotEmpty())
                                <div class="d-flex flex-column gap-2">
                                    @foreach($publishList as $rp)
                                        <div class="gap-row">
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                    <span class="badge rounded-pill fw-bold" style="background-color: #EDE9FE; color: #6D28D9; font-size: 0.7rem; padding: 0.22rem 0.55rem;">
                                                        {{ $rp->id }}
                                                    </span>
                                                    <span class="fs-11 text-muted">{{ $rp->versi }}</span>
                                                    <span class="kms-unit-pill {{ !empty($rp->unit_is_pusat) ? 'is-pusat' : '' }}" style="font-size: 0.68rem; padding: 0.16rem 0.5rem;">
                                                        <i class="bi {{ !empty($rp->unit_is_pusat) ? 'bi-bank2' : 'bi-building' }}"></i>{{ $rp->unit_nama }}
                                                    </span>
                                                    @if(!empty($rp->is_scheduled))
                                                        <span class="exec-pill exec-pill-neutral" style="background-color: #ECFEFF; color: #0E7490; border-color: #A5F3FC; padding: 0.16rem 0.48rem; font-size: 0.67rem;">
                                                            <i class="bi bi-calendar-event"></i> {{ $rp->schedule_label ?: 'Terjadwal' }}
                                                        </span>
                                                    @else
                                                        <span class="exec-pill exec-pill-success" style="padding: 0.16rem 0.48rem; font-size: 0.67rem;">
                                                            <i class="bi bi-lightning-charge"></i> Siap Terbit Sekarang
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="fw-semibold fs-13 text-dark text-truncate" title="{{ $rp->pertanyaan }}">{{ $rp->pertanyaan }}</div>
                                                <div class="fs-11 text-muted mt-0.5">Disetujui {{ $rp->updated_label }}</div>
                                            </div>
                                            <a href="{{ route('validator.validasiFAQ', ['search' => $rp->id]) }}" class="gap-action-chip flex-shrink-0 no-print" style="border-color: var(--brand-maroon); color: var(--brand-maroon);">
                                                <span>{{ !empty($rp->is_scheduled) ? 'Atur Jadwal' : 'Terbitkan' }}</span>
                                                <i class="bi bi-arrow-right"></i>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="rounded-3 p-3 d-flex align-items-start gap-3" style="background-color: #FAF9F5; border: 1px dashed #CBD5E1;">
                                    <div class="stat-icon" style="width: 38px; height: 38px; background-color: #F1F5F9; color: #64748B;">
                                        <i class="bi bi-calendar2-check fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold fs-13 text-dark mb-0.5">Belum ada FAQ menunggu penerbitan</div>
                                        <div class="fs-12 text-muted lh-sm">
                                            FAQ yang disetujui ADMIK atau baru dibuat langsung oleh Validator ADMIK akan muncul di sini sebelum diterbitkan ke Portal Mahasiswa.
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Tab Pane 3: Celah Pencarian Mahasiswa (30 Hari + Filter Fakultas/Tamu) -->
                        <div id="actionPaneGaps" class="{{ $defaultActionTab === 'gaps' ? '' : 'd-none' }}">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5 pb-2 border-bottom border-light">
                                <div class="flex-grow-1" style="min-width: 220px; max-width: 340px;">
                                    <select id="gapUnitFilterSelect" class="form-select explorer-select w-100" aria-label="Filter asal fakultas atau tamu pada celah pencarian" onchange="changeGapUnitFilter(this.value)">
                                        @foreach(($gapUnitOptions ?? ['all' => 'Semua Fakultas & Tamu']) as $gOptKey => $gOptLabel)
                                            <option value="{{ $gOptKey }}" {{ ($selectedGapUnit ?? 'all') === (string) $gOptKey ? 'selected' : '' }}>
                                                Filter Unit/Fakultas: {{ $gOptLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <span class="exec-pill {{ ($zeroResultCardTotal ?? 0) > 0 ? 'exec-pill-warning' : 'exec-pill-success' }}">
                                    <i class="bi bi-radar"></i>
                                    <span id="gapCardTotalCount" class="tabular-nums">{{ number_format($zeroResultCardTotal ?? 0, 0, ',', '.') }}</span> gagal temu (30h)
                                </span>
                            </div>

                            <div id="gapKeywordsContainer" class="d-flex flex-column gap-2 {{ $gapsList->isEmpty() ? 'd-none' : '' }}">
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
                                            <a href="{{ $zg->create_url ?? route('validator.buatfaq', ['pertanyaan' => $zg->keyword]) }}" class="gap-action-chip" title="Buat FAQ (langsung berstatus Diterima / Siap Terbit)">
                                                <i class="bi bi-plus-lg"></i>
                                                <span>Buat FAQ</span>
                                            </a>
                                            <a href="{{ $zg->search_url ?? route('validator.daftarFAQ', ['search' => $zg->keyword]) }}" class="gap-action-chip" title="Cari topik serupa di Daftar FAQ">
                                                <i class="bi bi-search"></i>
                                                <span>Cek FAQ</span>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div id="gapEmptyContainer" class="rounded-3 p-3 d-flex align-items-start gap-3 {{ $gapsList->isNotEmpty() ? 'd-none' : '' }}" style="background-color: #FAF9F5; border: 1px dashed #CBD5E1;">
                                <div class="stat-icon" style="width: 38px; height: 38px; background-color: #ECFDF5; color: #059669;">
                                    <i class="bi bi-check2-circle fs-5"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold fs-13 text-dark mb-0.5">Belum ada pencarian buntu tercatat</div>
                                    <div class="fs-12 text-muted lh-sm">
                                        Saat mahasiswa atau tamu mencari topik yang belum tersedia di FAQ pada pilihan unit/fakultas ini, kata kuncinya otomatis muncul di sini.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Evaluasi & Umpan Balik FAQ Terbit Lintas Unit -->
                    @php
                        $faqRows = $faqInteractionRows ?? [];
                        $dislikedFaqCount = collect($faqRows)->where('dislikes', '>', 0)->count();
                        $defaultFeedbackMode = $dislikedFaqCount > 0 ? 'disliked' : 'all';
                    @endphp
                    <div class="card-custom kms-rail-card" id="feedbackSection">
                        <div class="d-flex flex-wrap justify-content-between align-items-start align-items-md-center gap-3 mb-3">
                            <div class="min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <h2 class="fw-bold fs-15 text-dark mb-0">Evaluasi FAQ Terbit Lintas Unit</h2>
                                    <span class="exec-pill exec-pill-neutral tabular-nums">{{ number_format($weeklyViewsCount ?? 0, 0, ',', '.') }} views (7h)</span>
                                </div>
                                <div class="fs-12 text-muted mt-0.5">
                                    Total sepanjang waktu: <strong>{{ number_format($totalViewsCount ?? 0, 0, ',', '.') }} views</strong> &middot;
                                    <span class="text-success fw-semibold">{{ number_format($totalLikesCount ?? 0, 0, ',', '.') }} like</span> &middot;
                                    <span class="text-danger fw-semibold">{{ number_format($totalDislikesCount ?? 0, 0, ',', '.') }} dislike</span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 no-print">
                                <select id="feedbackUnitSelect" class="form-select explorer-select" style="max-width: 210px;" aria-label="Filter unit pada evaluasi FAQ" onchange="setFeedbackUnit(this.value)">
                                    <option value="all" selected>Semua Unit</option>
                                    @foreach(($unitFilterOptions ?? []) as $uOpt)
                                        <option value="{{ $uOpt['id'] }}">{{ $uOpt['nama'] }}</option>
                                    @endforeach
                                </select>

                                <div class="explorer-view-switch" role="tablist" aria-label="Filter daftar evaluasi FAQ">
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
                                        <th style="width: 100px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn" data-sort="id" onclick="sortFeedbackTable('id')">
                                                KODE<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="id"></i>
                                            </button>
                                        </th>
                                        <th>PERTANYAAN FAQ</th>
                                        <th style="width: 145px;">UNIT</th>
                                        <th class="text-center" style="width: 82px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn justify-content-center w-100" data-sort="views" onclick="sortFeedbackTable('views')">
                                                VIEWS<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="views"></i>
                                            </button>
                                        </th>
                                        <th class="text-center" style="width: 78px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn justify-content-center w-100" data-sort="likes" onclick="sortFeedbackTable('likes')">
                                                LIKE<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="likes"></i>
                                            </button>
                                        </th>
                                        <th class="text-center" style="width: 88px;" aria-sort="none">
                                            <button type="button" class="faq-sort-btn justify-content-center w-100" data-sort="dislikes" onclick="sortFeedbackTable('dislikes')">
                                                DISLIKE<i class="bi bi-arrow-down-up ms-1 opacity-50" data-sort-icon="dislikes"></i>
                                            </button>
                                        </th>
                                        <th class="text-end no-print" style="width: 96px;">AKSI</th>
                                    </tr>
                                </thead>
                                <tbody id="faqFeedbackTableBody">
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4 fs-13">Memuat evaluasi FAQ kampus...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="pagination-bar no-print" id="faqFeedbackPagination"></div>
                    </div>

                </div>

                <!-- RIGHT STATUS RAIL (4 Columns, Auto-Height Stacked Cards) -->
                <div class="col-12 col-xl-4 d-flex flex-column gap-4 min-w-0">

                    <!-- Rail Card 1: Kesehatan Pipeline Kampus & Unit Perlu Perhatian -->
                    @php
                        $totalPipe    = max(1, (int) ($totalFaq ?? 0));
                        $pctTerbit    = (int) round((($terbitCount ?? 0) / $totalPipe) * 100);
                        $pctApproved  = (int) round((($disetujuiCount ?? 0) / $totalPipe) * 100);
                        $pctWait      = (int) round(((($menungguAdmikCount ?? 0) + ($menungguUnitCount ?? 0)) / $totalPipe) * 100);
                        $pctRej       = (int) round((($ditolakCount ?? 0) / $totalPipe) * 100);
                        $pctDraft     = max(0, 100 - $pctTerbit - $pctApproved - $pctWait - $pctRej);
                    @endphp
                    <div class="card-custom kms-rail-card">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                            <div class="min-w-0">
                                <h2 class="fw-bold fs-15 text-dark mb-0">Kesehatan Pipeline Kampus</h2>
                                <div class="fs-12 text-muted mt-0.5 tabular-nums">{{ $totalFaq ?? 0 }} FAQ di {{ $activeUnitsCount ?? 0 }} unit aktif</div>
                            </div>
                            <span class="exec-pill {{ ($staleFaqCount ?? 0) > 0 ? 'exec-pill-warning' : 'exec-pill-success' }}">
                                {{ ($staleFaqCount ?? 0) > 0 ? ($staleFaqCount . ' usang') : 'Mutakhir' }}
                            </span>
                        </div>

                        <!-- Stacked Progress Bar -->
                        <div class="kms-pipeline-track mb-3" role="img" aria-label="Proporsi status FAQ seluruh kampus">
                            @if(($totalFaq ?? 0) > 0)
                                @if($pctTerbit > 0)
                                    <div style="width: {{ $pctTerbit }}%; background-color: #236B64;" title="Terbit: {{ $terbitCount ?? 0 }}"></div>
                                @endif
                                @if($pctApproved > 0)
                                    <div style="width: {{ $pctApproved }}%; background-color: #7C3AED;" title="Siap Terbit: {{ $disetujuiCount ?? 0 }}"></div>
                                @endif
                                @if($pctWait > 0)
                                    <div style="width: {{ $pctWait }}%; background-color: #2563EB;" title="Menunggu Validasi: {{ ($menungguAdmikCount ?? 0) + ($menungguUnitCount ?? 0) }}"></div>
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
                                <a href="{{ route('validator.daftarFAQ', ['status' => 'Terbit']) }}" class="kms-pipeline-tile">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #236B64;"></span>Terbit
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $terbitCount ?? 0 }}</strong>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="{{ route('validator.daftarFAQ', ['status' => 'Diterima']) }}" class="kms-pipeline-tile">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #7C3AED;"></span>Siap Terbit
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $disetujuiCount ?? 0 }}</strong>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="{{ route('validator.daftarFAQ', ['status' => 'Menunggu Validasi Admik']) }}" class="kms-pipeline-tile">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #2563EB;"></span>Di ADMIK
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $menungguAdmikCount ?? 0 }}</strong>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="{{ route('validator.daftarFAQ', ['status' => 'Menunggu Validasi Unit']) }}" class="kms-pipeline-tile">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #D97706;"></span>Antre Unit
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $menungguUnitCount ?? 0 }}</strong>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="{{ route('validator.daftarFAQ', ['status' => 'Ditolak']) }}" class="kms-pipeline-tile">
                                    <span class="text-secondary d-inline-flex align-items-center gap-1.5 text-truncate">
                                        <span class="legend-dot flex-shrink-0 me-0" style="background-color: #DC2626;"></span>Ditolak
                                    </span>
                                    <strong class="tabular-nums text-dark">{{ $ditolakCount ?? 0 }}</strong>
                                </a>
                            </div>
                            <div class="col-6">
                                <div class="kms-pipeline-tile" title="Draf dikelola Data Entry sebelum diajukan">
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
                                <a href="{{ route('validator.daftarFAQ', ['status' => 'Usang']) }}" class="gap-action-chip flex-shrink-0 no-print" style="border-color: #F59E0B; color: #92400E;">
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

                        <!-- Unit Perlu Perhatian -->
                        <div class="pt-3 border-top border-light">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="fs-12 fw-bold text-dark">Unit Perlu Perhatian</span>
                                @if(($overdueUnitCount ?? 0) > 0)
                                    <span class="exec-pill exec-pill-danger" style="font-size: 0.66rem; padding: 0.15rem 0.48rem;">{{ $overdueUnitCount }} macet &gt;3h</span>
                                @endif
                            </div>

                            @if(($attentionUnits ?? collect())->isNotEmpty())
                                <div class="d-flex flex-column gap-1.5 mb-3">
                                    @foreach($attentionUnits as $au)
                                        @php
                                            $auPill = match ($au->tone ?? 'neutral') {
                                                'danger'  => 'exec-pill-danger',
                                                'warning' => 'exec-pill-warning',
                                                default   => 'exec-pill-neutral',
                                            };
                                        @endphp
                                        <a href="{{ $au->href }}" class="unit-queue-row border border-light" style="background-color: #FCFDFD;">
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                <i class="bi bi-building text-muted fs-12 flex-shrink-0"></i>
                                                <span class="fs-12 fw-medium text-dark text-truncate" title="{{ $au->nama }}">{{ $au->nama }}</span>
                                            </div>
                                            <span class="exec-pill {{ $auPill }} flex-shrink-0" style="font-size: 0.67rem; padding: 0.15rem 0.5rem;">
                                                {{ $au->reason }}
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <div class="fs-11 text-muted mb-3">
                                    Seluruh unit aktif sudah terisi staf dan antrean tahap 1 terkendali.
                                </div>
                            @endif

                            <div class="pt-2 border-top border-light d-flex align-items-center justify-content-between gap-2 fs-12 no-print">
                                <a href="{{ route('validator.kelolaUnit') }}" class="fw-semibold text-decoration-none" style="color: var(--brand-maroon);">
                                    Kelola Unit ({{ $activeUnitsCount ?? 0 }}) &rarr;
                                </a>
                                <a href="{{ route('validator.pengguna-akses') }}" class="fw-semibold text-decoration-none text-secondary">
                                    Staf ({{ $activeStaffCount ?? 0 }}) &rarr;
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Rail Card 2: Status Terakhir Lintas Unit (1 Status Terakhir per FAQ) -->
                    <div class="card-custom kms-rail-card">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <div class="min-w-0">
                                <h2 class="fw-bold fs-15 text-dark mb-0">Status Terakhir Lintas Unit</h2>
                                <div class="fs-12 text-muted mt-0.5">Pergerakan terbaru (1 status terakhir per FAQ)</div>
                            </div>
                            <a href="{{ route('validator.daftarFAQ') }}" class="fs-12 fw-semibold text-decoration-none flex-shrink-0 no-print" style="color: var(--brand-maroon);">
                                Daftar FAQ &rarr;
                            </a>
                        </div>

                        @if(($recentGlobalLogs ?? collect())->isNotEmpty())
                            <div class="d-flex flex-column gap-3">
                                @foreach($recentGlobalLogs as $log)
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
                                        <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                            <a href="{{ route('validator.daftarFAQ', ['search' => $log['faq_id']]) }}" class="badge rounded-pill fw-bold text-decoration-none" style="background-color: {{ $toneTheme['bg'] }}; color: {{ $toneTheme['fg'] }}; border: 1px solid {{ $toneTheme['bd'] }}; font-size: 0.68rem; padding: 0.2rem 0.5rem;">
                                                {{ $log['faq_id'] }}
                                            </a>
                                            <span class="badge rounded-pill bg-light text-secondary border" style="font-size: 0.66rem; padding: 0.16rem 0.45rem;">{{ $log['unit_nama'] ?? 'Unit' }}</span>
                                            <span class="fw-semibold fs-12 text-dark">{{ $log['label'] }}</span>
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
                                    Belum ada pergerakan status FAQ tercatat di sistem.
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

    function escAdmikDashHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    const validasiQueueUrl = {{ \Illuminate\Support\Js::from(route('validator.validasiFAQ')) }};
    const buatFaqUrl       = {{ \Illuminate\Support\Js::from(route('validator.buatfaq')) }};

    window.setAdmikActionTab = function (tab) {
        const active = ['queue', 'publish', 'gaps'].includes(tab) ? tab : 'queue';
        const btnMap = {
            queue: document.getElementById('actionTabQueueBtn'),
            publish: document.getElementById('actionTabPublishBtn'),
            gaps: document.getElementById('actionTabGapsBtn')
        };
        const paneMap = {
            queue: document.getElementById('actionPaneQueue'),
            publish: document.getElementById('actionPanePublish'),
            gaps: document.getElementById('actionPaneGaps')
        };

        Object.keys(btnMap).forEach(k => {
            const isSel = (k === active);
            btnMap[k]?.classList.toggle('active', isSel);
            btnMap[k]?.setAttribute('aria-selected', isSel ? 'true' : 'false');
            paneMap[k]?.classList.toggle('d-none', !isSel);
        });

        const hdrLink = document.getElementById('actionHeaderLink');
        if (hdrLink) {
            hdrLink.href = active === 'gaps' ? buatFaqUrl : validasiQueueUrl;
            hdrLink.textContent = active === 'publish'
                ? 'Kelola Publikasi →'
                : (active === 'gaps' ? '+ Buat FAQ Baru →' : 'Buka Antrean →');
        }
    };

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
            const kw   = escAdmikDashHtml(zg.keyword);
            const seg  = escAdmikDashHtml(zg.top_segment || 'Mahasiswa');
            const cUrl = escAdmikDashHtml(zg.create_url || buatFaqUrl);
            const sUrl = escAdmikDashHtml(zg.search_url || '#');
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
                    <div class="d-flex align-items-center gap-1 flex-shrink-0 no-print">
                        <a href="${cUrl}" class="gap-action-chip" title="Buat FAQ (langsung berstatus Diterima / Siap Terbit)">
                            <i class="bi bi-plus-lg"></i>
                            <span>Buat FAQ</span>
                        </a>
                        <a href="${sUrl}" class="gap-action-chip" title="Cari topik serupa di Daftar FAQ">
                            <i class="bi bi-search"></i>
                            <span>Cek FAQ</span>
                        </a>
                    </div>
                </div>
            `;
        }).join('');

        emptyEl.classList.add('d-none');
        listEl.classList.remove('d-none');
    };

    const faqFeedbackRows = {{ \Illuminate\Support\Js::from($faqInteractionRows ?? []) }};
    const faqListBaseUrl  = {{ \Illuminate\Support\Js::from(route('validator.daftarFAQ')) }};
    const feedbackState   = {
        mode: {{ \Illuminate\Support\Js::from($defaultFeedbackMode) }},
        unitId: 'all',
        sortKey: {{ \Illuminate\Support\Js::from($defaultFeedbackMode === 'disliked' ? 'dislikes' : 'views') }},
        sortDir: 'desc',
        page: 1,
        perPage: 6
    };

    function truncateText(text, maxLen = 95) {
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

        let filtered = faqFeedbackRows.slice();
        if (feedbackState.unitId !== 'all') {
            filtered = filtered.filter(r => String(r.unit_id) === String(feedbackState.unitId));
        }
        if (isDislikedMode) {
            filtered = filtered.filter(r => Number(r.dislikes || 0) > 0);
        }

        filtered.sort((a, b) => compareFaqRows(a, b, feedbackState.sortKey, feedbackState.sortDir));

        const total      = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / feedbackState.perPage));
        feedbackState.page = Math.min(Math.max(1, feedbackState.page), totalPages);

        if (total === 0) {
            tbody.innerHTML = isDislikedMode
                ? '<tr><td colspan="7" class="text-center text-muted py-4 fs-13"><i class="bi bi-check-circle text-success me-1"></i>Tidak ada FAQ terbit dengan dislike pada filter ini.</td></tr>'
                : '<tr><td colspan="7" class="text-center text-muted py-4 fs-13">Belum ada FAQ berstatus Terbit pada filter ini.</td></tr>';
            if (pagEl) pagEl.innerHTML = '<span>Menampilkan 0 FAQ</span>';
            return;
        }

        const startIdx  = (feedbackState.page - 1) * feedbackState.perPage;
        const pageItems = filtered.slice(startIdx, startIdx + feedbackState.perPage);

        tbody.innerHTML = pageItems.map(row => {
            const idEsc       = escAdmikDashHtml(row.id);
            const qFull       = escAdmikDashHtml(row.pertanyaan);
            const qShort      = escAdmikDashHtml(truncateText(row.pertanyaan, 95));
            const unitEsc     = escAdmikDashHtml(row.unit_nama || 'Direktorat Akademik');
            const href        = escAdmikDashHtml(row.list_url || `${faqListBaseUrl}?search=${encodeURIComponent(row.id)}`);
            const editHref    = escAdmikDashHtml(row.edit_url || '#');
            const dislikes    = Number(row.dislikes || 0);
            const dislikeCls  = dislikes > 0 ? 'fw-bold text-danger' : 'fw-semibold text-muted';
            const dislikeIcon = dislikes > 0 ? 'bi-hand-thumbs-down-fill' : 'bi-hand-thumbs-down';

            return `
                <tr>
                    <td class="fw-bold" style="color: var(--brand-maroon);">
                        <a href="${href}" class="text-decoration-none" style="color: var(--brand-maroon);" title="Lihat di Daftar FAQ">${idEsc}</a>
                    </td>
                    <td class="text-dark" title="${qFull}">${qShort}</td>
                    <td><span class="badge rounded-pill bg-light text-secondary border" style="font-size: 0.68rem;">${unitEsc}</span></td>
                    <td class="text-center fw-semibold text-dark tabular-nums"><i class="bi bi-eye text-secondary me-1"></i>${Number(row.views || 0)}</td>
                    <td class="text-center fw-semibold text-success tabular-nums"><i class="bi bi-hand-thumbs-up me-1"></i>${Number(row.likes || 0)}</td>
                    <td class="text-center ${dislikeCls} tabular-nums"><i class="bi ${dislikeIcon} me-1"></i>${dislikes}</td>
                    <td class="text-end no-print">
                        <a href="${editHref}" class="gap-action-chip" title="Perbarui jawaban (Siap Terbit)">
                            <i class="bi bi-pencil"></i>
                            <span>Ubah</span>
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

    window.setFeedbackUnit = function (unitId) {
        feedbackState.unitId = unitId || 'all';
        feedbackState.page   = 1;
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
