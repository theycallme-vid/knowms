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
