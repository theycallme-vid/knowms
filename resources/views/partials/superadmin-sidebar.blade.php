@php
    $activeKey = $activeMenu ?? '';
@endphp
<aside class="sidebar" id="sidebar">
    <div>
        <!-- KMS Brand Header -->
        <div class="sidebar-brand">
            <img src="{{ asset('images/logo/logo-KMS.png') }}" alt="Logo KMS - Knowledge Management System" class="sidebar-logo-img">
        </div>

        <!-- Role Badge -->
        <div>
            <span class="role-pill">Ruang Super Admin</span>
        </div>

        <!-- Navigation Links -->
        <nav class="nav flex-column">
            <a href="{{ route('superadmin.dashboard') }}" class="nav-link-custom {{ $activeKey === 'dashboard' ? 'active' : '' }}">
                <i class="bi bi-grid"></i>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('superadmin.daftarFAQ') }}" class="nav-link-custom {{ $activeKey === 'daftarFAQ' ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i>
                <span>Daftar FAQ</span>
            </a>
            <a href="{{ route('superadmin.katakunci') }}" class="nav-link-custom {{ $activeKey === 'katakunci' ? 'active' : '' }}">
                <i class="bi bi-tags"></i>
                <span>Daftar Kata Kunci</span>
            </a>
            <a href="{{ route('superadmin.sumberpustaka') }}" class="nav-link-custom {{ $activeKey === 'sumberpustaka' ? 'active' : '' }}">
                <i class="bi bi-book"></i>
                <span>Sumber Pustaka</span>
            </a>
            <a href="{{ route('superadmin.kelolaUnit') }}" class="nav-link-custom {{ $activeKey === 'kelola-unit' ? 'active' : '' }}">
                <i class="bi bi-building-gear"></i>
                <span>Kelola Unit</span>
            </a>
            <a href="{{ route('superadmin.pengguna-akses') }}" class="nav-link-custom {{ $activeKey === 'pengguna-akses' ? 'active' : '' }}">
                <i class="bi bi-people"></i>
                <span>Pengguna &amp; Akses</span>
            </a>
            <a href="{{ route('superadmin.pengaturanSistem') }}" class="nav-link-custom {{ $activeKey === 'pengaturan-sistem' ? 'active' : '' }}">
                <i class="bi bi-sliders"></i>
                <span>Pengaturan Sistem</span>
            </a>
            <a href="{{ route('superadmin.logAktivitas') }}" class="nav-link-custom {{ $activeKey === 'log-aktivitas' ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i>
                <span>Log Aktivitas</span>
            </a>
        </nav>
    </div>

    <!-- Bottom Section of Sidebar -->
    <div>
        <hr class="sidebar-divider">
        <a href="{{ route('superadmin.pengaturanAkun') }}" class="nav-link-custom {{ $activeKey === 'pengaturanAkun' ? 'active' : '' }}">
            <i class="bi bi-gear"></i>
            <span>Pengaturan Akun</span>
        </a>
        <a href="javascript:void(0)" onclick="openLogoutModal()" class="nav-link-custom nav-link-logout text-secondary">
            <i class="bi bi-box-arrow-right"></i>
            <span>Keluar</span>
        </a>
    </div>
</aside>
<script src="{{ asset('js/sidebar-toggle.js') }}"></script>
