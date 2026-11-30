{{-- Pagination bertema gelap (dipakai semua ->links(), diatur di AppServiceProvider) --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm" style="color:#7A8D9E">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>

        <div class="flex items-center gap-1">
            @php
                $base = 'min-w-9 h-9 px-3 inline-flex items-center justify-center rounded-lg text-sm font-semibold transition';
                $idle = 'background:#141B22; border:1px solid rgba(0,230,118,0.15); color:#AAB7C4';
                $active = 'background:#00E676; border:1px solid #00E676; color:#080C10';
                $disabled = 'background:#0E1419; border:1px solid rgba(0,230,118,0.08); color:#3D4F5E';
            @endphp

            @if ($paginator->onFirstPage())
                <span class="{{ $base }}" style="{{ $disabled }}" aria-disabled="true">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $base }} hover:text-white"
                    style="{{ $idle }}" aria-label="Halaman sebelumnya">‹</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="{{ $base }}" style="{{ $disabled }}">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="{{ $base }}" style="{{ $active }}" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="{{ $base }} hover:text-white" style="{{ $idle }}"
                                aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $base }} hover:text-white"
                    style="{{ $idle }}" aria-label="Halaman berikutnya">›</a>
            @else
                <span class="{{ $base }}" style="{{ $disabled }}" aria-disabled="true">›</span>
            @endif
        </div>
    </nav>
@endif
