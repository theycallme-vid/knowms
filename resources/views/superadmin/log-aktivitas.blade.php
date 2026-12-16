<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - Ruang Super Admin | KMS</title>
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/logo/logo-head.png') }}">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Shared Validator & Super Admin CSS -->
    <link rel="stylesheet" href="{{ asset('css/validator/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/superadmin/style.css') }}?v={{ @filemtime(public_path('css/superadmin/style.css')) ?: 1 }}">
</head>
<body>

<div class="d-flex">
    <!-- Sidebar -->
    @include('partials.superadmin-sidebar', ['activeMenu' => 'log-aktivitas'])

    <!-- Overlay mobile -->
    <div class="d-lg-none position-fixed top-0 start-0 w-100 h-100 bg-dark bg-opacity-25 d-none"
         id="sidebarBackdrop" onclick="toggleSidebar()"></div>

    <!-- Main Area -->
    <main class="flex-grow-1 min-vw-0">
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

            $hasActiveFilter = (
                $modul !== 'all' ||
                $actor !== 'all' ||
                $period !== '30d' ||
                $search !== ''
            );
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
                    <span>{{ $tbRole }}</span>
                    <span class="crumb-sep">/</span>
                    <span class="crumb-current">Log Aktivitas</span>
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

        <div class="content-area">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-end gap-3 mb-4">
                <div>
                    <h1 class="page-title mb-1">Log Aktivitas Sistem</h1>
                    <p class="fs-13 text-muted mb-0">
                        Rekam jejak terpusat untuk aktivitas FAQ, pengguna &amp; hak akses, unit/fakultas, serta pengaturan sistem (WIB).
                    </p>
                </div>
            </div>

            <!-- 4 Stat Ringkas per Cakupan Audit -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('superadmin.logAktivitas', ['modul' => 'all', 'period' => $period]) }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color:#FCEEEF; color:#85172C;">
                            <i class="bi bi-activity"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="fs-12 text-muted fw-medium">Total Tercatat</div>
                            <div class="fs-24 fw-bold text-dark lh-sm tabular-nums">{{ number_format($modulCounts['all'] ?? 0, 0, ',', '.') }}</div>
                            <div class="fs-11 text-muted">Seluruh modul sistem</div>
                        </div>
                    </a>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('superadmin.logAktivitas', ['modul' => 'faq', 'period' => $period]) }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color:#EFF6FF; color:#2563EB;">
                            <i class="bi bi-journal-check"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="fs-12 text-muted fw-medium">Aktivitas FAQ</div>
                            <div class="fs-24 fw-bold text-dark lh-sm tabular-nums">{{ number_format($modulCounts['faq'] ?? 0, 0, ',', '.') }}</div>
                            <div class="fs-11 text-muted">Pengajuan, validasi, terbit, override</div>
                        </div>
                    </a>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('superadmin.logAktivitas', ['modul' => 'pengguna', 'period' => $period]) }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color:#ECFDF5; color:#059669;">
                            <i class="bi bi-people"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="fs-12 text-muted fw-medium">Pengguna &amp; Unit</div>
                            <div class="fs-24 fw-bold text-dark lh-sm tabular-nums">{{ number_format(($modulCounts['pengguna'] ?? 0) + ($modulCounts['unit'] ?? 0), 0, ',', '.') }}</div>
                            <div class="fs-11 text-muted">{{ $modulCounts['pengguna'] ?? 0 }} akun &middot; {{ $modulCounts['unit'] ?? 0 }} unit</div>
                        </div>
                    </a>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <a href="{{ route('superadmin.logAktivitas', ['modul' => 'sistem', 'period' => $period]) }}" class="card-custom stat-card-link">
                        <div class="stat-icon" style="background-color:#EEF2FF; color:#4F46E5;">
                            <i class="bi bi-sliders"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="fs-12 text-muted fw-medium">Pengaturan Sistem</div>
                            <div class="fs-24 fw-bold text-dark lh-sm tabular-nums">{{ number_format($modulCounts['sistem'] ?? 0, 0, ',', '.') }}</div>
                            <div class="fs-11 text-muted">Bobot skor, batas idle &amp; retensi log</div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Table Card -->
            <div class="table-card">
                <div class="table-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="fw-bold fs-15 text-dark mb-0">Riwayat Audit Sistem</h2>
                    <span class="fs-12 text-muted">Zona Waktu Jakarta (WIB)</span>
                </div>

                <!-- Filter Bar -->
                <form method="GET" action="{{ route('superadmin.logAktivitas') }}" id="logFilterForm">
                    <div class="filter-bar">
                        <div class="filter-left-group">
                            <div class="filter-search-wrap">
                                <i class="bi bi-search"></i>
                                <input type="text"
                                       id="logSearchInput"
                                       name="search"
                                       value="{{ $search }}"
                                       placeholder="Cari aktivitas, detail, kode FAQ, atau pelaku..."
                                       autocomplete="off">
                            </div>

                            <select name="modul" class="filter-select" onchange="this.form.submit()">
                                <option value="all" {{ $modul === 'all' ? 'selected' : '' }}>Semua Modul</option>
                                <option value="faq" {{ $modul === 'faq' ? 'selected' : '' }}>FAQ (Pengajuan / Validasi / Override)</option>
                                <option value="pengguna" {{ $modul === 'pengguna' ? 'selected' : '' }}>Pengguna &amp; Akses</option>
                                <option value="unit" {{ $modul === 'unit' ? 'selected' : '' }}>Unit / Fakultas</option>
                                <option value="sistem" {{ $modul === 'sistem' ? 'selected' : '' }}>Pengaturan Sistem</option>
                            </select>

                            <select name="actor_id" class="filter-select" onchange="this.form.submit()">
                                <option value="all" {{ $actor === 'all' ? 'selected' : '' }}>Semua Pelaku</option>
                                @foreach($actorOptions as $opt)
                                    <option value="{{ $opt->id_actor }}" {{ (string) $opt->id_actor === $actor ? 'selected' : '' }}>
                                        {{ $opt->actor_nama }}
                                    </option>
                                @endforeach
                            </select>

                            <select name="period" id="logPeriodSelect" class="filter-select" onchange="onLogPeriodChange(this)">
                                <option value="7d" {{ $period === '7d' ? 'selected' : '' }}>7 Hari Terakhir</option>
                                <option value="30d" {{ $period === '30d' ? 'selected' : '' }}>30 Hari Terakhir</option>
                                <option value="all" {{ $period === 'all' ? 'selected' : '' }}>Semua Waktu</option>
                                <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Pilih Tanggal...</option>
                            </select>

                            <div id="logCustomDates" class="d-inline-flex flex-wrap align-items-center gap-1 {{ $period === 'custom' ? '' : 'd-none' }}">
                                <input type="date" name="start_date" class="filter-select" value="{{ $startDate ?: now('Asia/Jakarta')->subDays(29)->toDateString() }}" aria-label="Tanggal mulai">
                                <span class="fs-12 text-muted">&ndash;</span>
                                <input type="date" name="end_date" class="filter-select" value="{{ $endDate ?: now('Asia/Jakarta')->toDateString() }}" aria-label="Tanggal selesai">
                                <button type="submit" class="btn btn-sm rounded-3 px-3 py-1.5 text-white border-0 fw-semibold fs-12" style="background-color: var(--brand-maroon);">
                                    Terapkan
                                </button>
                            </div>

                            @if($hasActiveFilter)
                                <a href="{{ route('superadmin.logAktivitas') }}" class="btn-action" title="Reset filter">
                                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                                </a>
                            @endif
                        </div>
                    </div>
                </form>

                <!-- Table -->
                <div class="table-responsive">
                    <table class="table activity-table mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4" style="width: 155px;">WAKTU (WIB)</th>
                                <th style="width: 180px;">PENGGUNA</th>
                                <th style="width: 145px;">MODUL</th>
                                <th style="width: 210px;">AKTIVITAS</th>
                                <th>DETAIL</th>
                                <th class="text-end pe-4" style="width: 165px;">STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                @php
                                    $tsJkt = ($log->created_at ?? now())->timezone('Asia/Jakarta');
                                    $modStyle = match($log->modul) {
                                        'faq'      => 'background-color:#EFF6FF; color:#1D4ED8;',
                                        'pengguna' => 'background-color:#ECFDF5; color:#047857;',
                                        'unit'     => 'background-color:#FFFBEB; color:#B45309;',
                                        'sistem'   => 'background-color:#EEF2FF; color:#4338CA;',
                                        default    => 'background-color:#F1F5F9; color:#475569;',
                                    };
                                @endphp
                                <tr>
                                    <td class="ps-4 text-secondary fs-12 tabular-nums">
                                        <div class="fw-semibold text-dark">{{ $tsJkt->translatedFormat('d M Y') }}</div>
                                        <div class="fs-11 text-muted">{{ $tsJkt->format('H.i') }} WIB</div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark fs-13">{{ $log->actor_nama }}</div>
                                        <div class="fs-11 text-muted">{{ $log->actor_role }}</div>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill fw-semibold px-2.5 py-1" style="font-size: 0.72rem; {{ $modStyle }}">
                                            {{ $log->modul_label }}
                                        </span>
                                    </td>
                                    <td class="fw-semibold text-dark fs-13">{{ $log->aktivitas }}</td>
                                    <td class="text-secondary fs-13" style="max-width: 420px; word-break: break-word;">
                                        {{ $log->detail ?: '—' }}
                                    </td>
                                    <td class="text-end pe-4">
                                        @if($log->status_label)
                                            <span class="badge-status {{ $log->badge_class }}">{{ $log->status_label }}</span>
                                        @else
                                            <span class="text-muted fs-12">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5 fs-13">
                                        <i class="bi bi-clock-history fs-2 d-block mb-2 opacity-30"></i>
                                        Belum ada aktivitas yang cocok dengan filter ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @include('partials.pagination-bar', ['paginator' => $logs, 'itemLabel' => 'Aktivitas'])
            </div>
        </div>
    </main>
</div>

<!-- Bootstrap JS -->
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
                <button type="button" class="btn-kms-primary" onclick="submitLogout(this)">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Ya, Keluar</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar')?.classList.toggle('show');
        document.getElementById('sidebarBackdrop')?.classList.toggle('d-none');
    }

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

    function onLogPeriodChange(sel) {
        const customBox = document.getElementById('logCustomDates');
        if (sel.value === 'custom') {
            customBox?.classList.remove('d-none');
        } else {
            customBox?.classList.add('d-none');
            sel.form.submit();
        }
    }

    (function () {
        const searchInput = document.getElementById('logSearchInput');
        if (!searchInput) return;
        let timer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(() => {
                searchInput.form.submit();
            }, 450);
        });
    })();
</script>
</body>
</html>
