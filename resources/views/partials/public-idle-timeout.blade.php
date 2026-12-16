@php
    $idleIsStaff = auth()->check();
    $idleHasSession = !$idleIsStaff && (
        session('tsession_id')
        || session('is_guest') === true
        || session('nama_fakultas') === 'Guest'
        || session('kode_fakultas')
        || session('nrp')
    );
@endphp

@if($idleHasSession)
@php
    $idleLimitSec = max(5, (int) ($idleTimeoutSeconds ?? 30));
    $idleCountdownSec = max(3, (int) ($idleCountdownSeconds ?? 10));
    $idleEndUrl = $endSessionUrl ?? ((session('is_guest') === true || session('nama_fakultas') === 'Guest' || !session('kode_fakultas'))
        ? route('guest.end-session')
        : route('portal.end-session'));
@endphp

<form id="publicIdleEndSessionForm" action="{{ $idleEndUrl }}" method="POST" class="d-none">
    @csrf
</form>

<div
    class="modal fade"
    id="sessionTimeoutModal"
    data-bs-backdrop="static"
    data-bs-keyboard="false"
    tabindex="-1"
    aria-labelledby="sessionTimeoutModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered" style="max-width: 430px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-body p-4 text-center">
                <div
                    class="d-inline-flex align-items-center justify-content-center mb-3"
                    style="width: 56px; height: 56px; border-radius: 14px; background-color: #FCEEEF; color: #85172C;"
                >
                    <i class="bi bi-hourglass-split fs-3"></i>
                </div>

                <h5 id="sessionTimeoutModalLabel" class="display-serif fw-bold text-dark mb-2" style="font-size: 1.35rem;">
                    Apakah Anda masih ingin melanjutkan?
                </h5>

                <p class="text-muted fs-13 mb-3" style="line-height: 1.55;">
                    Tidak ada aktivitas terdeteksi selama {{ $idleLimitSec }} detik. Demi keamanan dan kenyamanan bersama, sesi akan berakhir otomatis dalam:
                </p>

                <div
                    class="py-2.5 px-3 mb-3 mx-auto d-inline-flex align-items-center gap-2"
                    style="background-color: #FAF8F5; border: 1px solid #EBE6DF; border-radius: 999px;"
                >
                    <span class="fw-bold" style="color: #85172C; font-size: 1.05rem;" id="idleCountdownNumber">{{ $idleCountdownSec }}</span>
                    <span class="text-muted fs-12 fw-medium">detik tersisa</span>
                </div>

                <div class="progress mb-4" style="height: 6px; border-radius: 999px; background-color: #F1F5F9;">
                    <div
                        id="idleCountdownBar"
                        class="progress-bar"
                        role="progressbar"
                        style="width: 100%; background-color: #85172C; transition: width 1s linear;"
                        aria-valuenow="{{ $idleCountdownSec }}"
                        aria-valuemin="0"
                        aria-valuemax="{{ $idleCountdownSec }}"
                    ></div>
                </div>

                <div class="d-flex gap-2">
                    <button
                        type="button"
                        class="btn btn-light border flex-fill py-2 fw-semibold fs-13"
                        style="border-radius: 10px; color: #334155;"
                        onclick="endPublicSessionNow()"
                    >
                        Tidak, Akhiri Sesi
                    </button>
                    <button
                        type="button"
                        class="btn flex-fill py-2 fw-semibold fs-13 text-white"
                        style="border-radius: 10px; background-color: #85172C;"
                        onclick="continuePublicActiveSession()"
                    >
                        Ya, Lanjutkan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const IDLE_LIMIT_SECONDS  = {{ $idleLimitSec }};
        const POPUP_COUNTDOWN_SEC = {{ $idleCountdownSec }};

        let idleTimeoutTimer       = null;
        let popupCountdownInterval = null;
        let remainingPopupSeconds  = POPUP_COUNTDOWN_SEC;
        let isTimeoutModalShown    = false;
        let timeoutModalInstance   = null;

        const modalEl           = document.getElementById('sessionTimeoutModal');
        const countdownNumberEl = document.getElementById('idleCountdownNumber');
        const countdownBarEl    = document.getElementById('idleCountdownBar');
        const endSessionForm    = document.getElementById('publicIdleEndSessionForm');

        if (modalEl && typeof bootstrap !== 'undefined') {
            timeoutModalInstance = new bootstrap.Modal(modalEl, {
                backdrop: 'static',
                keyboard: false
            });
        }

        function updateCountdownDisplay(sec) {
            const safeSec = Math.max(0, sec);
            if (countdownNumberEl) countdownNumberEl.textContent = safeSec;
            if (countdownBarEl) countdownBarEl.style.width = ((safeSec / POPUP_COUNTDOWN_SEC) * 100) + '%';
        }

        function showSessionTimeoutPopup() {
            isTimeoutModalShown = true;
            remainingPopupSeconds = POPUP_COUNTDOWN_SEC;
            updateCountdownDisplay(remainingPopupSeconds);

            if (timeoutModalInstance) {
                timeoutModalInstance.show();
            }
            if (popupCountdownInterval) {
                clearInterval(popupCountdownInterval);
            }
            popupCountdownInterval = setInterval(() => {
                remainingPopupSeconds -= 1;
                updateCountdownDisplay(remainingPopupSeconds);
                if (remainingPopupSeconds <= 0) {
                    clearInterval(popupCountdownInterval);
                    window.endPublicSessionNow();
                }
            }, 1000);
        }

        function resetIdleTimer() {
            if (isTimeoutModalShown) return;
            if (idleTimeoutTimer) clearTimeout(idleTimeoutTimer);
            idleTimeoutTimer = setTimeout(showSessionTimeoutPopup, IDLE_LIMIT_SECONDS * 1000);
        }

        window.continuePublicActiveSession = function () {
            if (popupCountdownInterval) {
                clearInterval(popupCountdownInterval);
                popupCountdownInterval = null;
            }
            if (timeoutModalInstance) timeoutModalInstance.hide();
            isTimeoutModalShown = false;
            resetIdleTimer();
        };

        window.endPublicSessionNow = function () {
            if (popupCountdownInterval) {
                clearInterval(popupCountdownInterval);
                popupCountdownInterval = null;
            }
            if (idleTimeoutTimer) {
                clearTimeout(idleTimeoutTimer);
                idleTimeoutTimer = null;
            }
            if (endSessionForm) {
                endSessionForm.submit();
            } else {
                window.location.href = "{{ route('portal') }}";
            }
        };

        ['mousemove', 'mousedown', 'click', 'keydown', 'scroll', 'touchstart'].forEach(evtName => {
            window.addEventListener(evtName, resetIdleTimer, { passive: true });
        });

        resetIdleTimer();
    })();
</script>
@endif
