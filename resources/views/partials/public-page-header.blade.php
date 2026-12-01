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
        flex: 1 1 auto;
        width: 100%;
        max-width: none;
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

    .navbar-search-slot .hero-search-wrapper {
        position: relative;
        width: 100%;
        max-width: 100%;
        margin: 0;
    }

    .navbar-search-slot .hero-search-clear {
        border: 0;
        background: rgba(15, 23, 42, 0.06);
        color: #64748B;
        width: 24px;
        height: 24px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.7rem;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .navbar-search-slot .hero-search-clear:hover {
        background: rgba(15, 23, 42, 0.12);
        color: #0F172A;
    }

    .navbar-search-slot .faq-search-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(28px) saturate(180%);
        -webkit-backdrop-filter: blur(28px) saturate(180%);
        border: 1px solid rgba(255, 255, 255, 0.92);
        border-radius: 22px;
        box-shadow:
            0 20px 50px -12px rgba(15, 23, 42, 0.18),
            0 0 0 1px rgba(15, 23, 42, 0.05);
        overflow: hidden;
        z-index: 1050;
    }

    .navbar-search-slot .faq-search-dropdown-header {
        padding: 0.65rem 1.25rem 0.4rem;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--text-subtle);
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid #F1F5F9;
    }

    .navbar-search-slot .faq-search-dropdown-list {
        max-height: 360px;
        overflow-y: auto;
    }

    .navbar-search-slot .faq-suggest-item {
        width: 100%;
        border: 0;
        background: transparent;
        text-align: left;
        padding: 0.8rem 1.25rem;
        display: flex;
        align-items: flex-start;
        gap: 0.85rem;
        cursor: pointer;
        border-bottom: 1px solid #F8FAFC;
        transition: background-color 0.12s ease;
    }

    .navbar-search-slot .faq-suggest-item:last-child {
        border-bottom: 0;
    }

    .navbar-search-slot .faq-suggest-item:hover,
    .navbar-search-slot .faq-suggest-item.is-active {
        background-color: #FAF6F7;
    }

    .navbar-search-slot .faq-suggest-icon {
        width: 30px;
        height: 30px;
        border-radius: 9999px;
        background: #F8FAFC;
        color: #64748B;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
        font-size: 0.85rem;
    }

    .navbar-search-slot .faq-suggest-item:hover .faq-suggest-icon,
    .navbar-search-slot .faq-suggest-item.is-active .faq-suggest-icon {
        background: var(--brand-maroon-soft);
        color: var(--brand-maroon);
    }

    .navbar-search-slot .faq-suggest-title {
        font-size: 0.88rem;
        font-weight: 500;
        color: var(--text-heading);
        line-height: 1.4;
    }

    .navbar-search-slot .faq-search-mark {
        background: transparent;
        color: var(--brand-maroon);
        font-weight: 700;
        padding: 0;
    }

    .navbar-search-slot .faq-search-dropdown-footer {
        width: 100%;
        border: 0;
        border-top: 1px solid #F1F5F9;
        background: #FAF9F7;
        padding: 0.7rem 1.25rem;
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--brand-maroon);
        display: flex;
        align-items: center;
        justify-content: space-between;
        cursor: pointer;
        transition: background-color 0.12s ease;
    }

    .navbar-search-slot .faq-search-dropdown-footer:hover {
        background: #FCEEEF;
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
        .navbar-search-slot .faq-search-dropdown {
            position: fixed;
            top: 66px;
            left: 0.75rem;
            right: 0.75rem;
            width: auto;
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
                <div class="hero-search-wrapper" id="publicSearchWrapper">
                    <form action="{{ $homeUrl }}" method="GET" class="hero-search mb-0" id="publicSearchForm" role="search">
                        <i class="bi bi-search"></i>
                        <input type="text"
                               id="publicSearchInput"
                               name="q"
                               autocomplete="off"
                               placeholder='Cari pertanyaan, misalnya "cara mengisi KRS"'
                               aria-label="Cari pertanyaan"
                               aria-autocomplete="list"
                               aria-controls="publicSearchDropdown"
                               aria-expanded="false"
                               required>
                        <button type="button"
                                id="publicSearchClear"
                                class="hero-search-clear d-none"
                                aria-label="Hapus pencarian"
                                title="Hapus pencarian">
                            <i class="bi bi-x-lg"></i>
                        </button>
                        <button type="submit" class="btn-maroon border-0 shadow-sm">
                            <span>Cari jawaban</span>
                            <i class="bi bi-arrow-right"></i>
                        </button>
                    </form>

                    <!-- Floating Autocomplete Dropdown -->
                    <div id="publicSearchDropdown" class="faq-search-dropdown d-none" role="listbox" aria-label="Saran pencarian FAQ">
                        <div class="faq-search-dropdown-header">
                            <span>Saran pertanyaan</span>
                            <span id="publicDropdownCount"></span>
                        </div>
                        <div id="publicSearchDropdownList" class="faq-search-dropdown-list"></div>
                        <div id="publicSearchDropdownEmpty" class="p-3 d-none">
                            <div class="px-2 pb-2 text-muted fs-13">
                                Tidak ada pertanyaan yang cocok untuk &ldquo;<strong class="text-dark" id="publicDropdownEmptyQuery"></strong>&rdquo;.
                            </div>
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 p-2.5 rounded-3" style="background: #FAF9F7; border: 1px solid #EAEAE4; padding: 0.75rem 0.9rem;">
                                <div class="fs-12 text-muted">Belum menemukan jawabanmu? Hubungi tim akademik untuk bantuan langsung.</div>
                                <a href="{{ route('layanan.kontak') }}" class="btn-maroon px-3 py-1.5 fs-12 text-decoration-none flex-shrink-0">
                                    <span>Hubungi layanan akademik</span>
                                </a>
                            </div>
                        </div>
                        <button type="button" id="publicSearchDropdownFooter" class="faq-search-dropdown-footer d-none">
                            <span id="publicSearchDropdownFooterText">Lihat semua hasil pencarian</span>
                            <i class="bi bi-arrow-right"></i>
                        </button>
                    </div>
                </div>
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

<script>
    (function () {
        const searchEndpoint = {{ \Illuminate\Support\Js::from(route('faq.search')) }};
        const wrapper = document.getElementById('publicSearchWrapper');
        const form = document.getElementById('publicSearchForm');
        const input = document.getElementById('publicSearchInput');
        const clearBtn = document.getElementById('publicSearchClear');
        const dropdown = document.getElementById('publicSearchDropdown');
        const listEl = document.getElementById('publicSearchDropdownList');
        const emptyEl = document.getElementById('publicSearchDropdownEmpty');
        const emptyQueryEl = document.getElementById('publicDropdownEmptyQuery');
        const countEl = document.getElementById('publicDropdownCount');
        const footerBtn = document.getElementById('publicSearchDropdownFooter');
        const footerTextEl = document.getElementById('publicSearchDropdownFooterText');

        if (!form || !input || !dropdown || !listEl) return;

        let debounceTimer = null;
        let abortCtrl = null;
        let currentItems = [];
        let activeIdx = -1;

        function syncClear() {
            if (!clearBtn) return;
            clearBtn.classList.toggle('d-none', (input.value || '').trim().length === 0);
        }

        function openDropdown() {
            dropdown.classList.remove('d-none');
            wrapper?.classList.add('is-dropdown-open');
            input.setAttribute('aria-expanded', 'true');
        }

        function closeDropdown() {
            dropdown.classList.add('d-none');
            wrapper?.classList.remove('is-dropdown-open');
            input.setAttribute('aria-expanded', 'false');
            activeIdx = -1;
        }

        function appendHighlightedText(container, text, query) {
            const rawText = String(text || '');
            const tokens = String(query || '').trim().split(/\s+/).filter(t => t.length >= 2);
            if (tokens.length === 0) {
                container.textContent = rawText;
                return;
            }
            const escaped = tokens.map(t => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
            const regex = new RegExp('(' + escaped.join('|') + ')', 'gi');
            const parts = rawText.split(regex);
            parts.forEach((part, i) => {
                if (!part) return;
                if (i % 2 === 1) {
                    const mark = document.createElement('mark');
                    mark.className = 'faq-search-mark';
                    mark.textContent = part;
                    container.appendChild(mark);
                } else {
                    container.appendChild(document.createTextNode(part));
                }
            });
        }

        function updateActiveHighlight() {
            const rows = listEl.querySelectorAll('.faq-suggest-item');
            rows.forEach((el, idx) => {
                el.classList.toggle('is-active', idx === activeIdx);
                if (idx === activeIdx) {
                    el.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function submitQuery(qVal) {
            const clean = String(qVal || '').trim();
            if (!clean) return;
            input.value = clean;
            closeDropdown();
            form.submit();
        }

        function renderSuggestions(q, results) {
            currentItems = Array.isArray(results) ? results.slice(0, 6) : [];
            activeIdx = -1;
            listEl.innerHTML = '';

            if (countEl) {
                countEl.textContent = currentItems.length > 0 ? (currentItems.length + ' cocok') : '0 cocok';
            }

            if (currentItems.length === 0) {
                if (emptyQueryEl) emptyQueryEl.textContent = q;
                emptyEl?.classList.remove('d-none');
                footerBtn?.classList.add('d-none');
                openDropdown();
                return;
            }

            emptyEl?.classList.add('d-none');

            currentItems.forEach((item, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'faq-suggest-item';
                btn.setAttribute('role', 'option');
                btn.dataset.idx = String(idx);

                const iconWrap = document.createElement('span');
                iconWrap.className = 'faq-suggest-icon';
                iconWrap.innerHTML = '<i class="bi bi-search"></i>';

                const contentWrap = document.createElement('div');
                contentWrap.className = 'flex-grow-1 min-w-0';

                const titleEl = document.createElement('div');
                titleEl.className = 'faq-suggest-title';
                appendHighlightedText(titleEl, item.pertanyaan || '', q);

                contentWrap.appendChild(titleEl);
                btn.appendChild(iconWrap);
                btn.appendChild(contentWrap);

                btn.addEventListener('mousedown', (e) => e.preventDefault());
                btn.addEventListener('click', () => submitQuery(item.pertanyaan || q));

                listEl.appendChild(btn);
            });

            if (footerBtn && footerTextEl) {
                footerTextEl.textContent = 'Lihat semua hasil untuk "' + q + '"';
                footerBtn.classList.remove('d-none');
            }
            openDropdown();
        }

        function fetchSuggestions(rawQ) {
            const q = String(rawQ || '').trim();
            if (q.length < 2) {
                currentItems = [];
                closeDropdown();
                return;
            }

            if (abortCtrl) abortCtrl.abort();
            abortCtrl = new AbortController();

            fetch(`${searchEndpoint}?q=${encodeURIComponent(q)}&limit=6`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: abortCtrl.signal
            })
                .then(r => r.json())
                .then(data => {
                    if ((input.value || '').trim() !== q) return;
                    renderSuggestions(q, data?.results || []);
                })
                .catch(err => {
                    if (err?.name !== 'AbortError') {
                        closeDropdown();
                    }
                });
        }

        input.addEventListener('input', function () {
            syncClear();
            clearTimeout(debounceTimer);
            const val = (this.value || '').trim();
            if (val.length < 2) {
                closeDropdown();
                return;
            }
            debounceTimer = setTimeout(() => fetchSuggestions(val), 180);
        });

        input.addEventListener('focus', function () {
            const val = (this.value || '').trim();
            if (val.length >= 2) {
                if (currentItems.length > 0) {
                    openDropdown();
                } else {
                    fetchSuggestions(val);
                }
            }
        });

        input.addEventListener('keydown', function (e) {
            if (dropdown.classList.contains('d-none')) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (currentItems.length > 0) {
                    activeIdx = (activeIdx + 1) % currentItems.length;
                    updateActiveHighlight();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (currentItems.length > 0) {
                    activeIdx = (activeIdx - 1 + currentItems.length) % currentItems.length;
                    updateActiveHighlight();
                }
            } else if (e.key === 'Enter' && activeIdx >= 0 && currentItems[activeIdx]) {
                e.preventDefault();
                submitQuery(currentItems[activeIdx].pertanyaan || input.value);
            } else if (e.key === 'Escape') {
                closeDropdown();
            }
        });

        clearBtn?.addEventListener('click', function () {
            input.value = '';
            syncClear();
            currentItems = [];
            closeDropdown();
            input.focus();
        });

        footerBtn?.addEventListener('click', function () {
            submitQuery(input.value);
        });

        document.addEventListener('click', function (e) {
            if (wrapper && !wrapper.contains(e.target)) {
                closeDropdown();
            }
        });

        syncClear();
    })();
</script>
