<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar FAQ - Ruang Super Admin | KMS</title>
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/logo/logo-head.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lora:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Shared Table & Super Admin Styles -->
    <link rel="stylesheet" href="{{ asset('css/validator/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dataentry/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/superadmin/style.css') }}?v={{ @filemtime(public_path('css/superadmin/style.css')) ?: 1 }}">

    @include('partials.milestone-modal-helper')

    <style>
        div.swal2-popup.kms-view-modal {
            width: 1080px !important;
            max-width: 95vw !important;
            height: 84vh !important;
            max-height: 84vh !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
            padding: 1.5rem 1.6rem 1.2rem 1.6rem !important;
            position: relative !important;
        }
        div.swal2-popup.kms-view-modal .swal2-close {
            position: absolute !important;
            top: 0.9rem !important;
            right: 1rem !important;
            z-index: 15 !important;
        }
        div.swal2-popup.kms-view-modal .swal2-html-container {
            flex: 1 1 0% !important;
            min-height: 0 !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            margin: 0 !important;
            padding: 0.15rem 0.65rem 0.5rem 0.15rem !important;
        }
        div.swal2-popup.kms-view-modal .swal2-html-container::-webkit-scrollbar {
            width: 7px;
        }
        div.swal2-popup.kms-view-modal .swal2-html-container::-webkit-scrollbar-track {
            background: #F4F1EC;
            border-radius: 999px;
        }
        div.swal2-popup.kms-view-modal .swal2-html-container::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 999px;
        }
        div.swal2-popup.kms-view-modal .swal2-html-container::-webkit-scrollbar-thumb:hover {
            background: #94A3B8;
        }
        div.swal2-popup.kms-view-modal .swal2-actions {
            flex-shrink: 0 !important;
            margin: 0.85rem 0 0 0 !important;
            padding-top: 0.75rem !important;
            border-top: 1px solid #EDE7E1 !important;
            width: 100% !important;
            justify-content: flex-end !important;
        }
        .kms-ver-list {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }
        .kms-ver-item {
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            overflow: hidden;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .kms-ver-item.is-latest {
            border-color: #E5B8C0;
        }
        .kms-ver-trigger {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.78rem 1.05rem;
            background-color: #FFFFFF;
            border: 0;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .kms-ver-trigger:hover {
            background-color: #FAF8F5;
        }
        .kms-ver-trigger:not(.collapsed) {
            background-color: #FDF9F9;
            border-bottom: 1px solid #F1EDE7;
        }
        .kms-ver-left {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.6rem;
            min-width: 0;
        }
        .kms-ver-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: #334155;
            color: #FFFFFF;
            font-size: 0.76rem;
            font-weight: 700;
            padding: 0.28rem 0.82rem;
            border-radius: 999px;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .kms-ver-item.is-latest .kms-ver-badge {
            background-color: #85172C;
        }
        .kms-ver-time {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.78rem;
            font-weight: 500;
            color: #475569;
            white-space: nowrap;
        }
        .kms-ver-time i {
            font-size: 0.78rem;
            line-height: 1;
            color: #94A3B8;
        }
        .kms-ver-current-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            background-color: #ECFDF5;
            color: #059669;
            border: 1px solid #A7F3D0;
            font-size: 0.71rem;
            font-weight: 700;
            padding: 0.22rem 0.68rem;
            border-radius: 999px;
            white-space: nowrap;
        }
        .kms-ver-current-pill i {
            font-size: 0.72rem;
            line-height: 1;
        }
        .kms-ver-chevron {
            width: 28px;
            height: 28px;
            min-width: 28px;
            border-radius: 50%;
            background-color: #F4F1EC;
            color: #64748B;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: transform 0.2s ease, background-color 0.15s ease, color 0.15s ease;
        }
        .kms-ver-chevron i {
            font-size: 0.78rem;
            line-height: 1;
        }
        .kms-ver-trigger:not(.collapsed) .kms-ver-chevron {
            transform: rotate(180deg);
            background-color: #FCECEF;
            color: #85172C;
        }
        .kms-ver-body {
            padding: 0.95rem 1.1rem 1.05rem 1.1rem;
            background-color: #FFFFFF;
        }
        .kms-ver-sublabel {
            font-size: 0.69rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #85172C;
            margin-bottom: 0.38rem;
        }
        .kms-ver-answer {
            background-color: #FAF9F6;
            border: 1px solid #EDE7E1;
            border-radius: 10px;
            padding: 0.8rem 0.95rem;
            font-size: 0.85rem;
            line-height: 1.62;
            color: #1E293B;
            word-break: break-word;
        }
    </style>
</head>
<body>

<div class="d-flex">
    <!-- Sidebar Super Admin -->
    @include('partials.superadmin-sidebar', ['activeMenu' => 'daftarFAQ'])

    <!-- Overlay mobile -->
    <div class="d-lg-none position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-25 d-none"
         id="sidebarBackdrop" onclick="toggleSidebar()"></div>

    <!-- Main Area -->
    <main class="flex-grow-1 min-vw-0">

        <!-- Top Navbar -->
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
                    <span class="crumb-current">Daftar FAQ</span>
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

        <!-- Content -->
        <div class="content-area">

            <!-- Page Header (Monitoring + Hak Override Manager ADMIK) -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-end gap-3 mb-4">
                <div>
                    <h1 class="page-title mb-1">Daftar FAQ</h1>
                    <p class="fs-13 text-muted mb-0">
                        Pantau seluruh pertanyaan, status validasi, kesegaran konten, serta gunakan hak override Manager ADMIK bila diperlukan.
                    </p>
                </div>
            </div>

            <!-- 5 Kotak Statistik Sejajar -->
            <div class="stat-grid-5 mb-4">
                <div class="stat-card-compact">
                    <div class="stat-icon" style="background-color:#EFF6FF; color:#2563EB;">
                        <i class="bi bi-journal-text"></i>
                    </div>
                    <div>
                        <div class="stat-label">Total FAQ</div>
                        <div class="stat-value">{{ $totalFaq }}</div>
                    </div>
                </div>

                <div class="stat-card-compact">
                    <div class="stat-icon" style="background-color:#ECFDF5; color:#059669;">
                        <i class="bi bi-lightning-charge-fill"></i>
                    </div>
                    <div>
                        <div class="stat-label">Terbit</div>
                        <div class="stat-value">{{ $totalAktif }}</div>
                    </div>
                </div>

                <div class="stat-card-compact">
                    <div class="stat-icon" style="background-color:#EDE9FE; color:#7C3AED;">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <div>
                        <div class="stat-label">Diterima</div>
                        <div class="stat-value">{{ $totalApproved }}</div>
                    </div>
                </div>

                <div class="stat-card-compact">
                    <div class="stat-icon" style="background-color:#FFFBEB; color:#D97706;">
                        <i class="bi bi-hourglass-split"></i>
                    </div>
                    <div>
                        <div class="stat-label">Menunggu Validasi</div>
                        <div class="stat-value">{{ $totalSubmitted }}</div>
                    </div>
                </div>

                <div class="stat-card-compact">
                    <div class="stat-icon" style="background-color:#FEF2F2; color:#DC2626;">
                        <i class="bi bi-x-circle"></i>
                    </div>
                    <div>
                        <div class="stat-label">Ditolak</div>
                        <div class="stat-value">{{ $totalRejected ?? 0 }}</div>
                    </div>
                </div>
            </div>

            <!-- Main Table Card -->
            <div class="table-card">

                <div class="table-card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h2 class="fw-bold fs-15 text-dark mb-0">Daftar Seluruh FAQ</h2>
                    </div>
                </div>

                <!-- Filter Bar -->
                @include('partials.daftar-faq-filter-bar', [
                    'actionRoute'         => route('superadmin.daftarFAQ'),
                    'kataKunciOptions'    => $kataKunciOptions ?? collect(),
                    'direktorats'         => $direktorats ?? collect(),
                    'showUnitFilter'      => true,
                    'showInteractionSort' => true,
                ])

                @php
                    $currentSort      = (string) request('sort', 'terbaru');
                    $sortUrl          = fn (string $targetSort) => route('superadmin.daftarFAQ', array_merge(
                        request()->except(['sort', 'page']),
                        ['sort' => $targetSort]
                    ));
                    $nextKodeSort     = $currentSort === 'kode_desc'     ? 'kode_asc'     : 'kode_desc';
                    $nextQSort        = $currentSort === 'az'            ? 'za'           : 'az';
                    $nextViewsSort    = $currentSort === 'views_desc'    ? 'views_asc'    : 'views_desc';
                    $nextLikesSort    = $currentSort === 'likes_desc'    ? 'likes_asc'    : 'likes_desc';
                    $nextDislikesSort = $currentSort === 'dislikes_desc' ? 'dislikes_asc' : 'dislikes_desc';
                @endphp

                <!-- Table -->
                <div class="table-responsive">
                    <table class="faq-table">
                        <thead>
                            <tr>
                                <th style="width:115px;">
                                    <a href="{{ $sortUrl($nextKodeSort) }}"
                                       class="faq-sort-btn text-decoration-none {{ in_array($currentSort, ['kode_asc', 'kode_desc'], true) ? 'active' : '' }}"
                                       title="Urutkan berdasarkan kode FAQ">
                                        Kode / Versi
                                        <i class="bi {{ $currentSort === 'kode_asc' ? 'bi-sort-up' : ($currentSort === 'kode_desc' ? 'bi-sort-down' : 'bi-arrow-down-up opacity-50') }} ms-1"></i>
                                    </a>
                                </th>
                                <th>
                                    <a href="{{ $sortUrl($nextQSort) }}"
                                       class="faq-sort-btn text-decoration-none {{ in_array($currentSort, ['az', 'za'], true) ? 'active' : '' }}"
                                       title="Urutkan pertanyaan A-Z / Z-A">
                                        Pertanyaan
                                        <i class="bi {{ $currentSort === 'az' ? 'bi-sort-alpha-down' : ($currentSort === 'za' ? 'bi-sort-alpha-up' : 'bi-arrow-down-up opacity-50') }} ms-1"></i>
                                    </a>
                                </th>
                                <th style="width:160px;">Unit</th>
                                <th style="width:185px;">Status</th>
                                <th style="width:86px;" class="text-center">
                                    <a href="{{ $sortUrl($nextViewsSort) }}"
                                       class="faq-sort-btn text-decoration-none justify-content-center w-100 {{ in_array($currentSort, ['views_desc', 'views_asc'], true) ? 'active' : '' }}"
                                       title="Urutkan berdasarkan jumlah views">
                                        Views
                                        <i class="bi {{ $currentSort === 'views_desc' ? 'bi-sort-down' : ($currentSort === 'views_asc' ? 'bi-sort-up' : 'bi-arrow-down-up opacity-50') }} ms-1"></i>
                                    </a>
                                </th>
                                <th style="width:80px;" class="text-center">
                                    <a href="{{ $sortUrl($nextLikesSort) }}"
                                       class="faq-sort-btn text-decoration-none justify-content-center w-100 {{ in_array($currentSort, ['likes_desc', 'likes_asc'], true) ? 'active' : '' }}"
                                       title="Urutkan berdasarkan jumlah like">
                                        Like
                                        <i class="bi {{ $currentSort === 'likes_desc' ? 'bi-sort-down' : ($currentSort === 'likes_asc' ? 'bi-sort-up' : 'bi-arrow-down-up opacity-50') }} ms-1"></i>
                                    </a>
                                </th>
                                <th style="width:92px;" class="text-center">
                                    <a href="{{ $sortUrl($nextDislikesSort) }}"
                                       class="faq-sort-btn text-decoration-none justify-content-center w-100 {{ in_array($currentSort, ['dislikes_desc', 'dislikes_asc'], true) ? 'active' : '' }}"
                                       title="Urutkan berdasarkan jumlah dislike">
                                        Dislike
                                        <i class="bi {{ $currentSort === 'dislikes_desc' ? 'bi-sort-down' : ($currentSort === 'dislikes_asc' ? 'bi-sort-up' : 'bi-arrow-down-up opacity-50') }} ms-1"></i>
                                    </a>
                                </th>
                                <th style="width:96px;" class="text-end pe-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($faqs as $faq)
                                @php
                                    $latestVersion = $faq->versions->first();
                                    $status        = $latestVersion?->status ?? 'Draf';
                                    $versionLabel  = \App\Models\FaqVersion::formatVersiLabel($latestVersion?->id);
                                    $de            = $faq->dataEntry;
                                    $faqUnitNama   = $faq->unit_name;
                                    $faqIsPusat    = $faq->isPusatUnit();
                                    $statusClass   = match($status) {
                                        'Diterima'                 => 'badge-approved',
                                        'Terbit'                   => 'badge-active',
                                        'Menunggu Validasi Unit',
                                        'Menunggu Validasi Admik',
                                        'Menunggu Validasi'        => 'badge-submitted',
                                        'Ditolak'                  => 'badge-rejected',
                                        default                    => 'badge-draft',
                                    };
                                    $statusLabel   = match($status) {
                                        'Terbit'                   => 'Terbit',
                                        'Diterima'                 => 'Diterima',
                                        'Menunggu Validasi Unit'   => 'Menunggu Validasi Unit',
                                        'Menunggu Validasi Admik',
                                        'Menunggu Validasi'        => 'Menunggu Validasi Admik',
                                        'Ditolak'                  => $latestVersion ? $latestVersion->getRejectionBadgeLabel($faqUnitNama) : 'Ditolak',
                                        default                    => $status,
                                    };
                                    $statusIcon    = match($status) {
                                        'Diterima'                 => 'bi-check-circle-fill',
                                        'Terbit'                   => 'bi-lightning-fill',
                                        'Menunggu Validasi Unit',
                                        'Menunggu Validasi Admik',
                                        'Menunggu Validasi'        => 'bi-hourglass-split',
                                        'Ditolak'                  => 'bi-x-circle-fill',
                                        default                    => 'bi-pencil',
                                    };
                                    $createdAtJkt  = ($latestVersion?->updated_at ?? $faq->created_at)?->timezone('Asia/Jakarta');
                                @endphp
                                <tr>
                                    <td>
                                        <div class="faq-code">{{ $faq->id }}</div>
                                        <div class="faq-version">{{ $versionLabel }}</div>
                                    </td>

                                    <td>
                                        <div class="faq-question">{{ Str::limit($faq->pertanyaan, 85) }}</div>
                                    </td>

                                    <td>
                                        <span class="kms-unit-pill {{ $faqIsPusat ? 'is-pusat' : '' }}" title="Unit asal FAQ">
                                            <i class="bi {{ $faqIsPusat ? 'bi-bank2' : 'bi-building' }}"></i>{{ $faqUnitNama }}
                                        </span>
                                    </td>

                                    <td>
                                        @php
                                            $schedInfoDaftar = ($status === 'Diterima' && $latestVersion) ? $latestVersion->getPublishScheduleInfo() : null;
                                            $verUpdatedRef   = $latestVersion?->updated_at ?? $latestVersion?->created_at ?? $faq->updated_at;
                                            $isStalePublished = $status === 'Terbit' && $verUpdatedRef && $verUpdatedRef->diffInDays(now()) >= 180;
                                        @endphp
                                        @if($status === 'Diterima' && !empty($schedInfoDaftar['is_scheduled']))
                                            <div class="status-cell-stack">
                                                <span class="badge-status badge-scheduled-wait">
                                                    <i class="bi bi-calendar-event"></i>
                                                    Terjadwal Publikasi
                                                </span>
                                                @if(!empty($schedInfoDaftar['scheduled_at']))
                                                    <span class="status-subnote">
                                                        {{ \Carbon\Carbon::parse($schedInfoDaftar['scheduled_at'])->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                                                    </span>
                                                @endif
                                            </div>
                                        @else
                                            <div class="status-cell-stack">
                                               <span class="badge-status {{ $statusClass }}" style="{{ $status === 'Menunggu Validasi Unit' ? 'background-color:#EFF6FF;color:#1D4ED8;border-color:#BFDBFE;' : ($status === 'Terbit' ? 'color:#FFFFFF;' : '') }}">
                                                    <i class="bi {{ $statusIcon }}"></i>
                                                    {{ $statusLabel }}
                                                </span>
                                                @if($isStalePublished)
                                                    <span class="status-subnote" style="color: #B45309; font-weight: 600;">
                                                        <i class="bi bi-clock-history me-1"></i>Perlu tinjau (&gt;6 bln)
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Views, Like, Dislike (terpisah & bisa diurutkan masing-masing) -->
                                    @php
                                        $vCount = (int) ($faq->views_count ?? 0);
                                        $lCount = (int) ($faq->likes_count ?? 0);
                                        $dCount = (int) ($faq->dislikes_count ?? 0);
                                    @endphp
                                    <td class="text-center fw-semibold fs-13 tabular-nums text-dark" title="Total dilihat: {{ number_format($vCount, 0, ',', '.') }}">
                                        <span style="{{ in_array($currentSort, ['views_desc', 'views_asc'], true) ? 'color: #85172C; font-weight: 700;' : '' }}">
                                            <i class="bi bi-eye text-secondary me-1"></i>{{ number_format($vCount, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td class="text-center fw-semibold fs-13 tabular-nums {{ $lCount > 0 ? 'text-success' : 'text-muted' }}" title="Total like: {{ number_format($lCount, 0, ',', '.') }}">
                                        <span style="{{ in_array($currentSort, ['likes_desc', 'likes_asc'], true) ? 'font-weight: 700;' : '' }}">
                                            <i class="bi bi-hand-thumbs-up me-1"></i>{{ number_format($lCount, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td class="text-center fs-13 tabular-nums {{ $dCount > 0 ? 'fw-bold text-danger' : 'fw-semibold text-muted' }}" title="Total dislike: {{ number_format($dCount, 0, ',', '.') }}">
                                        <span style="{{ in_array($currentSort, ['dislikes_desc', 'dislikes_asc'], true) ? 'font-weight: 700;' : '' }}">
                                            <i class="bi {{ $dCount > 0 ? 'bi-hand-thumbs-down-fill' : 'bi-hand-thumbs-down' }} me-1"></i>{{ number_format($dCount, 0, ',', '.') }}
                                        </span>
                                    </td>

                                    <!-- Aksi (Lihat Detail; Override tersedia di dalam modal Lihat Detail) -->
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex gap-2 align-items-center justify-content-end">
                                            <button type="button" class="btn-action btn-action-view" onclick="viewSuperAdminFaqDetail('{{ $faq->id }}')">
                                                <i class="bi bi-eye"></i> Lihat
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center gap-2 text-muted">
                                            <i class="bi bi-journal-x fs-1 opacity-30"></i>
                                            <div class="fw-semibold fs-14">Belum ada FAQ ditemukan</div>
                                            <div class="fs-12">
                                                @if(request('search') || (request('fakultas') && request('fakultas') !== 'Semua'))
                                                    Coba ubah filter atau kata kunci pencarian.
                                                @else
                                                    Belum ada FAQ yang ditambahkan.
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @include('partials.pagination-bar', ['paginator' => $faqs, 'itemLabel' => 'FAQ'])

            </div><!-- /.table-card -->

        </div><!-- /.content-area -->
    </main>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Modal Tindakan Override Manager ADMIK -->
<div class="modal fade" id="modalOverrideFaq" tabindex="-1" aria-labelledby="modalOverrideFaqTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
        <div class="modal-content kms-modal-content">
            <form id="overrideFaqForm" method="POST" action="">
                @csrf
                <div class="kms-modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="kms-modal-badge-icon" style="background-color: #FCEEEF; color: #85172C;">
                            <i class="bi bi-shield-check"></i>
                        </span>
                        <div>
                            <h5 class="kms-modal-title" id="modalOverrideFaqTitle">Override Status FAQ</h5>
                            <div class="fs-11 text-muted">Otoritas Manager ADMIK &middot; Tercatat dalam riwayat audit</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup" style="font-size: 0.75rem;"></button>
                </div>

                <div class="kms-modal-body">
                    <div class="p-3 rounded-3 mb-3" style="background-color: #FAF9F5; border: 1px solid #EAEAE4;">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <span class="badge rounded-pill fw-bold" style="background-color: #85172C; color: #FFFFFF; font-size: 0.72rem;" id="overrideFaqCode">FAQ-0000</span>
                            <span class="fs-11 text-muted">Status saat ini: <strong class="text-dark" id="overrideFaqCurrentStatus">-</strong></span>
                        </div>
                        <div class="fw-semibold text-dark fs-13 mt-1" id="overrideFaqQuestion">-</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold fs-12 text-dark mb-2">Pilih Tindakan Override</label>
                        <div class="d-flex flex-column gap-2">
                            <label class="d-flex align-items-start gap-2 p-2.5 rounded-3 border bg-white" style="cursor:pointer; padding: 0.65rem 0.85rem;">
                                <input type="radio" name="status" value="Terbit" class="form-check-input mt-1" checked onchange="syncOverrideNoteRequirement()">
                                <div>
                                    <div class="fw-bold fs-13 text-dark" id="overrideLabelTerbit">Terbitkan Sekarang (Tayang ke Mahasiswa)</div>
                                    <div class="fs-11 text-muted">Langsung menayangkan FAQ ke portal mahasiswa atau menyegarkan stempel tinjauan.</div>
                                </div>
                            </label>
                            <label class="d-flex align-items-start gap-2 p-2.5 rounded-3 border bg-white" style="cursor:pointer; padding: 0.65rem 0.85rem;">
                                <input type="radio" name="status" value="Diterima" class="form-check-input mt-1" onchange="syncOverrideNoteRequirement()">
                                <div>
                                    <div class="fw-bold fs-13 text-dark">Setujui ke Antrean Siap Terbit (Diterima)</div>
                                    <div class="fs-11 text-muted">Melewati antrean validasi agar Validator ADMIK tinggal menjadwalkan tayang.</div>
                                </div>
                            </label>
                            <label class="d-flex align-items-start gap-2 p-2.5 rounded-3 border bg-white" style="cursor:pointer; padding: 0.65rem 0.85rem;">
                                <input type="radio" name="status" value="Ditolak" class="form-check-input mt-1" onchange="syncOverrideNoteRequirement()">
                                <div>
                                    <div class="fw-bold fs-13 text-danger">Tarik dari Tayang / Minta Revisi (Ditolak)</div>
                                    <div class="fs-11 text-muted">Menurunkan FAQ dari portal mahasiswa dan mengembalikan ke Data Entry untuk diperbaiki.</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="mb-1">
                        <label class="form-label fw-bold fs-12 text-dark mb-1" for="overrideCatatanInput">
                            Catatan / Alasan Override <span id="overrideCatatanReqBadge" class="text-danger d-none">*Wajib saat menarik/menolak</span>
                        </label>
                        <textarea name="catatan" id="overrideCatatanInput" class="form-control rounded-3 fs-12" rows="3" placeholder="Opsional untuk Terbit/Diterima; wajib diisi jika menarik atau menolak FAQ..."></textarea>
                    </div>
                </div>

                <div class="kms-modal-footer">
                    <button type="button" class="btn-kms-cancel" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-maroon border-0" id="btnSubmitOverrideFaq">
                        <i class="bi bi-shield-check"></i>
                        <span>Simpan Perubahan Status</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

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

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        const sidebar  = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        sidebar.classList.toggle('show');
        backdrop.classList.toggle('d-none');
    }

    function formatVersiCode(verId) {
        const m = String(verId || '').match(/-V(\d+)$/i);
        return m ? ('Versi ' + parseInt(m[1], 10)) : 'Versi 1';
    }

    function viewSuperAdminFaqDetail(faqId) {
        fetch(`{{ url('/superadmin/faq') }}/${faqId}/detail`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (res.status === 'success') {
                const d = res.data;
                const latest = d.latest_version || {};
                const tagsHtml = (d.tags && d.tags.length > 0)
                    ? `<div style="margin-bottom: 1.1rem;"><div class="text-uppercase fw-bold" style="font-size: 0.72rem; color: #85172C; letter-spacing: 0.06em; margin-bottom: 0.45rem;">Kata Kunci</div><div class="d-flex flex-wrap gap-2">${d.tags.map(t => `<span class="badge rounded-pill" style="background-color:#F8F5F1;color:#85172C;border:1px solid #EDE7E1;font-size:0.76rem;padding:0.35rem 0.8rem;font-weight:600;">${t}</span>`).join('')}</div></div>`
                    : '';

                const statusBadge = window.kmsFormatStatusBadgeHtml(latest.status, d.rejection_label);
                const milestoneHtml = window.kmsBuildMilestoneHtml(d);

                const latestVerObj = (d.versions || []).find(v => v.id === latest.id) || (d.versions || [])[0] || {};
                const dp = latestVerObj.daftar_pustaka || null;
                let sourceHtml = '';
                if (dp) {
                    const actionLink = dp.is_file && dp.view_url
                        ? `<a href="${dp.view_url}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" style="font-size:0.75rem;"><i class="bi bi-eye me-1"></i>Lihat Berkas</a>`
                        : (dp.link && /^https?:\/\//i.test(dp.link) ? `<a href="${dp.link}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" style="font-size:0.75rem;"><i class="bi bi-eye me-1"></i>Lihat Tautan</a>` : '');
                    sourceHtml = `
                        <div style="margin-bottom: 1.1rem;">
                            <div class="text-uppercase fw-bold" style="font-size: 0.72rem; color: #85172C; letter-spacing: 0.06em; margin-bottom: 0.45rem;">Sumber Pustaka</div>
                            <div class="rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background-color: #FBF9F7; border: 1px solid #EDE7E1; padding: 0.75rem 1rem;">
                                <div>
                                    <div class="fw-semibold text-dark" style="font-size: 0.85rem;">${dp.judul || '-'}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">${dp.is_file ? 'Berkas Dokumen' : 'Tautan Rujukan'}</div>
                                </div>
                                ${actionLink}
                            </div>
                        </div>
                    `;
                }

                let versionsHistoryHtml = '';
                if (d.versions && d.versions.length > 0) {
                    const getVerNum = (ver) => {
                        const m = String(ver?.id || ver?.versi_label || '').match(/(\d+)\s*$/);
                        return m ? parseInt(m[1], 10) : 1;
                    };
                    const sortedVersions = [...d.versions].sort((a, b) => getVerNum(b) - getVerNum(a));

                    versionsHistoryHtml = `
                        <div style="margin-top: 0.35rem;">
                            <div class="text-uppercase fw-bold" style="font-size: 0.72rem; color: #85172C; letter-spacing: 0.06em; margin-bottom: 0.6rem;">Riwayat Versi Jawaban</div>
                            <div class="kms-ver-list" id="kmsModalVersionsAccordion">
                                ${sortedVersions.map((v, idx) => {
                                    const versiLabel = v.versi_label || formatVersiCode(v.id);
                                    const isCurrent = (latest && latest.id && v.id === latest.id) || (!latest?.id && idx === 0);
                                    const collapseId = `kmsVerCollapse_${idx}`;
                                    const vDp = v.daftar_pustaka || null;
                                    const vActionBtn = vDp
                                        ? (vDp.is_file && vDp.view_url
                                            ? `<a href="${vDp.view_url}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" style="font-size:0.74rem;"><i class="bi bi-eye me-1"></i>Lihat Berkas</a>`
                                            : (vDp.link && /^https?:\/\//i.test(vDp.link) ? `<a href="${vDp.link}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" style="font-size:0.74rem;"><i class="bi bi-eye me-1"></i>Lihat Tautan</a>` : ''))
                                        : '';
                                    const vSourceHtml = vDp
                                        ? `
                                            <div class="mt-3">
                                                <div class="kms-ver-sublabel">Sumber Pustaka</div>
                                                <div class="rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background-color: #EFF6FF; border: 1px solid #DBEAFE; padding: 0.68rem 0.9rem;">
                                                    <div>
                                                        <div class="fw-semibold text-dark" style="font-size: 0.82rem;">${vDp.judul || '-'}</div>
                                                        <div class="text-muted" style="font-size: 0.72rem;">${vDp.is_file ? 'Berkas Dokumen' : 'Tautan Rujukan'}</div>
                                                    </div>
                                                    ${vActionBtn}
                                                </div>
                                            </div>
                                        `
                                        : '';
                                    const vNoteHtml = (v.catatan && !String(v.catatan).startsWith('[PUBLISH_SCHEDULE|'))
                                        ? `<div class="rounded-3 mt-3" style="background-color:#FEF2F2;border:1px solid #FECACA;color:#991B1B;font-size:0.78rem;padding:0.6rem 0.85rem;"><strong>Catatan:</strong> ${v.catatan}</div>`
                                        : '';

                                    return `
                                        <div class="kms-ver-item ${isCurrent ? 'is-latest' : ''}">
                                            <button type="button"
                                                    class="kms-ver-trigger collapsed"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#${collapseId}"
                                                    aria-expanded="false"
                                                    aria-controls="${collapseId}">
                                                <div class="kms-ver-left">
                                                    <span class="kms-ver-badge">${versiLabel}</span>
                                                    <span class="kms-ver-time">
                                                        <i class="bi bi-clock"></i>
                                                        <span>${v.updated_at || '-'}</span>
                                                    </span>
                                                    ${isCurrent ? `<span class="kms-ver-current-pill"><i class="bi bi-check-circle-fill"></i><span>Versi Saat Ini</span></span>` : ''}
                                                </div>
                                                <span class="kms-ver-chevron" aria-hidden="true">
                                                    <i class="bi bi-chevron-down"></i>
                                                </span>
                                            </button>
                                            <div id="${collapseId}" class="collapse" data-bs-parent="#kmsModalVersionsAccordion">
                                                <div class="kms-ver-body">
                                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                                        <div class="kms-ver-sublabel mb-0">Jawaban</div>
                                                        ${v.status ? `<span class="badge rounded-pill" style="background-color:#F1F5F9;color:#475569;font-size:0.7rem;padding:0.25rem 0.65rem;">Status: ${v.status}</span>` : ''}
                                                    </div>
                                                    <div class="kms-ver-answer">${v.jawaban || '<em class="text-muted">Belum ada jawaban</em>'}</div>
                                                    ${vSourceHtml}
                                                    ${vNoteHtml}
                                                </div>
                                            </div>
                                        </div>
                                    `;
                                }).join('')}
                            </div>
                        </div>
                    `;
                }

                Swal.fire({
                    title: '',
                    html: `
                        <div class="text-start" style="font-family: 'Inter', sans-serif; color: #1E293B;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-bottom: 1px solid #EDE7E1; padding: 0 3rem 0.95rem 0; margin-bottom: 1.15rem;">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge rounded-pill fw-bold" style="background-color: #85172C; color: #FFFFFF; font-size: 0.78rem; padding: 0.42rem 0.9rem;">${d.id}</span>
                                    ${statusBadge}
                                    <span class="badge rounded-pill" style="background-color: #F8FAFC; color: #334155; border: 1px solid #E2E8F0; font-size: 0.74rem; padding: 0.38rem 0.75rem;">
                                        <i class="bi bi-eye me-1"></i>${d.views_count ?? 0} dilihat
                                        &middot; <i class="bi bi-hand-thumbs-up text-success ms-1 me-1"></i>${d.likes_count ?? 0}
                                        &middot; <i class="bi bi-hand-thumbs-down text-danger ms-1 me-1"></i>${d.dislikes_count ?? 0}
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2 text-muted" style="font-size: 0.78rem;">
                                    <span><i class="bi bi-person me-1"></i><strong class="text-dark">${d.data_entry || '-'}</strong></span>
                                    <span>&middot;</span>
                                    <span><i class="bi bi-clock me-1"></i>${d.created_at || '-'}</span>
                                </div>
                            </div>

                            ${milestoneHtml}

                            <div style="margin-bottom: 1.1rem;">
                                <div class="text-uppercase fw-bold" style="font-size: 0.72rem; color: #85172C; letter-spacing: 0.06em; margin-bottom: 0.45rem;">Pertanyaan</div>
                                <div class="rounded-3 fw-semibold text-dark" style="background-color: #FFFDFB; border: 1px solid #EDE7E1; font-size: 0.94rem; line-height: 1.55; padding: 0.85rem 1.05rem;">
                                    ${d.pertanyaan || '-'}
                                </div>
                            </div>

                            <div style="margin-bottom: 1.1rem;">
                                <div class="text-uppercase fw-bold" style="font-size: 0.72rem; color: #85172C; letter-spacing: 0.06em; margin-bottom: 0.45rem;">Jawaban (${formatVersiCode(latest.id || (d.id + '-V1'))})</div>
                                <div class="rounded-3 bg-white text-dark" style="border: 1px solid #EDE7E1; font-size: 0.89rem; max-height: 165px; overflow-y: auto; line-height: 1.65; padding: 0.9rem 1.05rem;">
                                    ${latest.jawaban || '<em class="text-muted">Belum ada jawaban</em>'}
                                </div>
                            </div>

                            ${tagsHtml}

                            ${sourceHtml}

                            ${versionsHistoryHtml}
                        </div>
                    `,
                    width: '1080px',
                    showCloseButton: true,
                    showDenyButton: true,
                    confirmButtonColor: '#85172C',
                    confirmButtonText: 'Tutup',
                    denyButtonColor: '#0F172A',
                    denyButtonText: '<i class="bi bi-shield-check me-1"></i>Tindakan Override',
                    customClass: {
                        popup: 'rounded-4 shadow-lg border-0 kms-view-modal'
                    }
                }).then((modalResult) => {
                    if (modalResult.isDenied) {
                        openSuperAdminOverrideModal(d.id, d.pertanyaan || '-', latest.status || 'Draf');
                    }
                });
            }
        })
        .catch(err => console.error(err));
    }

    function openSuperAdminOverrideModal(faqId, pertanyaan, currentStatus) {
        const form = document.getElementById('overrideFaqForm');
        const codeEl = document.getElementById('overrideFaqCode');
        const statusEl = document.getElementById('overrideFaqCurrentStatus');
        const qEl = document.getElementById('overrideFaqQuestion');
        const noteEl = document.getElementById('overrideCatatanInput');
        const labelTerbitEl = document.getElementById('overrideLabelTerbit');
        const modalEl = document.getElementById('modalOverrideFaq');
        if (!form || !modalEl) return;

        form.action = `{{ url('/superadmin/faq') }}/${encodeURIComponent(faqId)}/status`;
        if (codeEl) codeEl.textContent = faqId;
        if (statusEl) statusEl.textContent = currentStatus || '-';
        if (qEl) qEl.textContent = pertanyaan || '-';
        if (noteEl) noteEl.value = '';
        if (labelTerbitEl) {
            labelTerbitEl.textContent = (String(currentStatus).toLowerCase() === 'terbit')
                ? 'Konfirmasi Masih Berlaku (Segarkan Tanggal Tinjauan)'
                : 'Terbitkan Sekarang (Tayang ke Mahasiswa)';
        }

        const defaultRadio = form.querySelector('input[name="status"][value="Terbit"]');
        if (defaultRadio) defaultRadio.checked = true;
        syncOverrideNoteRequirement();

        if (window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    function syncOverrideNoteRequirement() {
        const form = document.getElementById('overrideFaqForm');
        const noteEl = document.getElementById('overrideCatatanInput');
        const reqBadge = document.getElementById('overrideCatatanReqBadge');
        if (!form || !noteEl) return;
        const selected = form.querySelector('input[name="status"]:checked')?.value;
        const isReject = selected === 'Ditolak';
        noteEl.required = isReject;
        if (reqBadge) reqBadge.classList.toggle('d-none', !isReject);
    }

    @if(session('success'))
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: {{ \Illuminate\Support\Js::from(session('success')) }},
                showConfirmButton: false,
                timer: 3500
            });
        }
    });
    @endif

    @if(session('error'))
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Perhatian',
                text: {{ \Illuminate\Support\Js::from(session('error')) }},
                confirmButtonColor: '#85172C'
            });
        }
    });
    @endif
</script>
</body>
</html>
