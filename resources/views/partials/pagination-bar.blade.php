@php
    $itemLabel = $itemLabel ?? 'FAQ';
    $showSinglePageControls = $showSinglePageControls ?? false;
    $hasPages = method_exists($paginator, 'hasPages') && $paginator->hasPages();
@endphp

@if($hasPages)
    @php
        $currentPage = (int) $paginator->currentPage();
        $lastPage = (int) $paginator->lastPage();
        $pages = [];

        if ($lastPage <= 9) {
            $pages = range(1, $lastPage);
        } else {
            $pages[] = 1;
            $winStart = max(2, $currentPage - 2);
            $winEnd = min($lastPage - 1, $currentPage + 2);

            if ($currentPage <= 4) {
                $winEnd = max($winEnd, min($lastPage - 1, 5));
            }
            if ($currentPage >= $lastPage - 3) {
                $winStart = min($winStart, max(2, $lastPage - 4));
            }

            if ($winStart > 3) {
                if (($winStart - 2) >= 20) {
                    $pages[] = '...';
                    $pages[] = (int) floor((1 + $winStart) / 2);
                }
                $pages[] = '...';
            } elseif ($winStart === 3) {
                $pages[] = 2;
            }

            for ($p = $winStart; $p <= $winEnd; $p++) {
                $pages[] = $p;
            }

            if ($winEnd < $lastPage - 2) {
                $pages[] = '...';
                if ((($lastPage - 1) - $winEnd) >= 20) {
                    $pages[] = (int) floor(($winEnd + $lastPage) / 2);
                    $pages[] = '...';
                }
            } elseif ($winEnd === $lastPage - 2) {
                $pages[] = $lastPage - 1;
            }

            $pages[] = $lastPage;
        }
    @endphp
    <div class="pagination-bar">
        <span>
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}
            dari {{ $paginator->total() }} {{ $itemLabel }} &middot; {{ $paginator->perPage() }} per halaman
        </span>
        <div class="d-flex flex-wrap gap-1 align-items-center">
            <a href="{{ $paginator->previousPageUrl() ?? '#' }}"
               class="page-btn {{ $paginator->onFirstPage() ? 'disabled' : '' }}"
               aria-label="Halaman sebelumnya">
                <i class="bi bi-chevron-left"></i>
            </a>

            @foreach($pages as $pageItem)
                @if($pageItem === '...')
                    <span class="page-ellipsis" aria-hidden="true">&hellip;</span>
                @else
                    <a href="{{ $paginator->url($pageItem) }}"
                       class="page-btn {{ $currentPage === $pageItem ? 'active' : '' }}">
                        {{ $pageItem }}
                    </a>
                @endif
            @endforeach

            <a href="{{ $paginator->nextPageUrl() ?? '#' }}"
               class="page-btn {{ !$paginator->hasMorePages() ? 'disabled' : '' }}"
               aria-label="Halaman berikutnya">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>
    </div>
@else
    <div class="pagination-bar">
        @if($showSinglePageControls)
            <span>
                Menampilkan {{ $paginator->count() }} dari {{ $paginator->total() }} {{ $itemLabel }} &middot; {{ $paginator->perPage() }} per halaman
            </span>
            <div class="d-flex gap-1 align-items-center">
                <span class="page-btn disabled"><i class="bi bi-chevron-left"></i></span>
                <span class="page-btn active">1</span>
                <span class="page-btn disabled"><i class="bi bi-chevron-right"></i></span>
            </div>
        @else
            <span>Menampilkan {{ $paginator->count() }} {{ $itemLabel }}</span>
        @endif
    </div>
@endif
