(function () {
    const STORAGE_KEY = 'kms_sidebar_collapsed';
    const DESKTOP_BREAKPOINT = 992;

    const ICON_CLOSE_LEFT =
        '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<polyline points="15 18 9 12 15 6"></polyline>' +
        '</svg>';

    const ICON_OPEN_RIGHT =
        '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<polyline points="9 18 15 12 9 6"></polyline>' +
        '</svg>';

    function isDesktop() {
        return window.innerWidth >= DESKTOP_BREAKPOINT;
    }

    function applyInitialState() {
        try {
            if (isDesktop() && localStorage.getItem(STORAGE_KEY) === '1') {
                document.body.classList.add('sidebar-collapsed');
            }
        } catch (e) {
            // Abaikan jika localStorage tidak tersedia
        }
    }

    function ensureEdgeToggleButton() {
        if (!document.getElementById('sidebar')) return null;

        let btn = document.getElementById('kmsSidebarEdgeToggle');
        if (!btn) {
            btn = document.createElement('button');
            btn.type = 'button';
            btn.id = 'kmsSidebarEdgeToggle';
            btn.className = 'kms-sidebar-edge-toggle';
            btn.setAttribute('aria-label', 'Tutup atau buka sidebar');
            btn.addEventListener('click', kmsToggleSidebar);
            document.body.appendChild(btn);
        }
        return btn;
    }

    function updateToggleButtonUI() {
        const btn = ensureEdgeToggleButton();
        if (!btn) return;

        const collapsed = document.body.classList.contains('sidebar-collapsed');
        btn.innerHTML = collapsed ? ICON_OPEN_RIGHT : ICON_CLOSE_LEFT;
        btn.setAttribute('title', collapsed ? 'Buka Sidebar' : 'Tutup Sidebar');
        btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    }

    function formatWibClock() {
        const now = new Date();
        const hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        // Konversi ke Asia/Jakarta (WIB, UTC+7)
        const utcMs = now.getTime() + (now.getTimezoneOffset() * 60000);
        const wib = new Date(utcMs + (7 * 3600000));

        const dName = hari[wib.getDay()];
        const dd = String(wib.getDate()).padStart(2, '0');
        const mName = bulan[wib.getMonth()];
        const yyyy = wib.getFullYear();
        const hh = String(wib.getHours()).padStart(2, '0');
        const mm = String(wib.getMinutes()).padStart(2, '0');

        return `${dName}, ${dd} ${mName} ${yyyy} · ${hh}.${mm} WIB`;
    }

    function detectUserRole(navbar) {
        const profileRoleEl = navbar.querySelector('.dropdown .fs-11.text-muted');
        if (profileRoleEl) {
            const raw = (profileRoleEl.textContent || '').trim();
            if (raw) {
                return raw.split('·')[0].trim();
            }
        }
        const path = window.location.pathname.toLowerCase();
        if (path.startsWith('/superadmin') || path.startsWith('/admin')) return 'Super Admin';
        if (path.startsWith('/validator')) return 'Validator';
        if (path.startsWith('/data-entry') || path.startsWith('/dataentry')) return 'Data Entry';
        return '';
    }

    function hideRedundantPageHeader() {
        const contentArea = document.querySelector('.content-area');
        if (!contentArea) return;

        const heading = contentArea.querySelector('h1.page-title, h1.display-serif');
        if (!heading) return;

        const titleBlock = heading.parentElement;
        if (!titleBlock || titleBlock === contentArea) {
            heading.classList.add('d-none');
            return;
        }

        // Sembunyikan blok judul (date-badge + h1 + deskripsi)
        titleBlock.classList.add('d-none');

        // Cek pembungkus baris header di atasnya
        const headerRow = titleBlock.parentElement;
        if (headerRow && headerRow !== contentArea) {
            const visibleSiblings = Array.from(headerRow.children).filter(function (child) {
                return child !== titleBlock && !child.classList.contains('d-none') && child.textContent.trim() !== '';
            });

            if (visibleSiblings.length === 0) {
                // Tidak ada tombol aksi di sisi kanan -> sembunyikan seluruh baris header agar tidak ada ruang kosong
                headerRow.classList.add('d-none');
            } else {
                // Masih ada tombol aksi di sisi kanan (misal Tambah Pengguna, Tambah Unit, Unggah File) -> rapikan ke kanan
                headerRow.classList.remove('justify-content-between', 'justify-content-md-between');
                headerRow.classList.add('justify-content-end');
            }
        }
    }

    function initTopNavbarEnhancements() {
        const navbar = document.querySelector('header.top-navbar');
        if (!navbar || navbar.dataset.kmsEnhanced === '1') return;
        navbar.dataset.kmsEnhanced = '1';

        // 1. Sisi Kiri: Logo KMS Mini (saat sidebar ditutup) + Judul Halaman Aktif + Role User
        const leftWrap = navbar.children[0];
        if (leftWrap) {
            const activeLinkSpan = document.querySelector('#sidebar .nav-link-custom.active span');
            const fallbackHeading = document.querySelector('.content-area h1.page-title, .content-area h1.display-serif');
            const pageTitleText =
                (activeLinkSpan && activeLinkSpan.textContent.trim()) ||
                (fallbackHeading && fallbackHeading.textContent.trim()) ||
                (document.title.split('-')[0] || 'KMS').trim();

            const roleText = detectUserRole(navbar);

            const sidebarLogoImg = document.querySelector('#sidebar .sidebar-logo-img');
            const logoSrc = sidebarLogoImg ? sidebarLogoImg.getAttribute('src') : '/images/logo/logo-KMS.png';

            const ctx = document.createElement('div');
            ctx.className = 'kms-header-context';

            const logoEl = document.createElement('img');
            logoEl.src = logoSrc;
            logoEl.alt = 'Logo KMS';
            logoEl.className = 'kms-header-mini-logo';
            ctx.appendChild(logoEl);

            const logoSep = document.createElement('span');
            logoSep.className = 'kms-header-logo-sep';
            ctx.appendChild(logoSep);

            const titleEl = document.createElement('span');
            titleEl.className = 'kms-header-page-title';
            titleEl.textContent = pageTitleText;
            ctx.appendChild(titleEl);

            if (roleText) {
                const pillEl = document.createElement('span');
                pillEl.className = 'kms-header-unit-pill';
                pillEl.textContent = roleText;
                ctx.appendChild(pillEl);
            }

            leftWrap.appendChild(ctx);
        }

        // 2. Sisi Kanan: Tanggal & Jam Real-Time (WIB) sebelum profil akun
        const rightWrap = navbar.querySelector('.ms-auto') || navbar.children[navbar.children.length - 1];
        if (rightWrap) {
            const clockWrap = document.createElement('div');
            clockWrap.className = 'kms-header-clock d-none d-md-inline-flex';
            clockWrap.innerHTML =
                '<i class="bi bi-clock"></i>' +
                '<span id="kmsHeaderClockText">' + formatWibClock() + '</span>';

            const divider = document.createElement('span');
            divider.className = 'kms-header-divider d-none d-md-inline-block';

            rightWrap.insertBefore(divider, rightWrap.firstChild);
            rightWrap.insertBefore(clockWrap, divider);

            setInterval(function () {
                const textEl = document.getElementById('kmsHeaderClockText');
                if (textEl) textEl.textContent = formatWibClock();
            }, 15000);
        }

        // 3. Hapus blok judul halaman duplikat (date-badge + h1 + subtitle) di area konten
        hideRedundantPageHeader();
    }

    function kmsToggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');

        if (isDesktop()) {
            const isNowCollapsed = document.body.classList.toggle('sidebar-collapsed');
            try {
                localStorage.setItem(STORAGE_KEY, isNowCollapsed ? '1' : '0');
            } catch (e) {
                // Abaikan jika localStorage tidak tersedia
            }
            if (sidebar) sidebar.classList.remove('show');
            if (backdrop) backdrop.classList.add('d-none');
            updateToggleButtonUI();
        } else {
            if (sidebar) sidebar.classList.toggle('show');
            if (backdrop) backdrop.classList.toggle('d-none');
        }
    }

    // Terapkan segera sebelum paint agar tidak berkedip saat pindah halaman
    applyInitialState();

    document.addEventListener('DOMContentLoaded', function () {
        // Override fungsi toggleSidebar bawaan tiap halaman setelah seluruh inline script selesai dibaca
        window.toggleSidebar = kmsToggleSidebar;
        applyInitialState();
        updateToggleButtonUI();
        initTopNavbarEnhancements();
    });

    window.addEventListener('resize', function () {
        if (isDesktop()) {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (sidebar) sidebar.classList.remove('show');
            if (backdrop) backdrop.classList.add('d-none');
            applyInitialState();
        } else {
            document.body.classList.remove('sidebar-collapsed');
        }
        updateToggleButtonUI();
    });
})();
