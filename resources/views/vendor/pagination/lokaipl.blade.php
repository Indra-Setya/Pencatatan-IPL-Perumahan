@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        {{-- Summary Text --}}
        <p class="text-xs sm:text-sm text-[#52606D] text-center sm:text-left">
            Menampilkan
            <span class="font-numeric font-bold text-[#0F172A]">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-numeric font-bold text-[#0F172A]">{{ number_format($paginator->total(), 0, ',', '.') }}</span>
            data
        </p>

        {{-- Mobile Compact Controls (< sm) --}}
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1 rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] px-3 py-2 text-xs font-semibold text-[#94A3B8] cursor-not-allowed">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    <span>Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1 rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 text-xs font-semibold text-[#047857] shadow-2xs hover:bg-[#ECFDF5]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    <span>Sebelumnya</span>
                </a>
            @endif

            <span class="shrink-0 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] px-3 py-2 font-numeric text-xs font-bold text-[#047857]">
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1 rounded-xl border border-[#CBD8D2] bg-white px-3 py-2 text-xs font-semibold text-[#047857] shadow-2xs hover:bg-[#ECFDF5]">
                    <span>Berikutnya</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @else
                <span aria-disabled="true" class="inline-flex min-h-[40px] flex-1 items-center justify-center gap-1 rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] px-3 py-2 text-xs font-semibold text-[#94A3B8] cursor-not-allowed">
                    <span>Berikutnya</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </span>
            @endif
        </div>

        {{-- Desktop Numbered Pills (sm+) --}}
        <div class="hidden sm:inline-flex items-center gap-1.5">
            {{-- Previous Button --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Halaman sebelumnya" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] text-[#CBD5E1] cursor-not-allowed">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[#CBD8D2] bg-white text-[#334155] shadow-2xs transition hover:border-[#10B981] hover:bg-[#ECFDF5] hover:text-[#047857]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </a>
            @endif

            {{-- Page Numbers --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-disabled="true" class="inline-flex h-9 min-w-9 items-center justify-center px-2 font-numeric text-xs font-semibold text-[#94A3B8]">
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span aria-current="page" class="inline-flex h-9 min-w-9 items-center justify-center rounded-xl bg-[#059669] px-3 font-numeric text-xs font-bold text-white shadow-sm shadow-[#059669]/30">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}" class="inline-flex h-9 min-w-9 items-center justify-center rounded-xl border border-[#DCE9E2] bg-white px-3 font-numeric text-xs font-semibold text-[#334155] shadow-2xs transition hover:border-[#10B981] hover:bg-[#ECFDF5] hover:text-[#047857]">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Button --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[#CBD8D2] bg-white text-[#334155] shadow-2xs transition hover:border-[#10B981] hover:bg-[#ECFDF5] hover:text-[#047857]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="Halaman berikutnya" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[#E2ECE7] bg-[#F8FBF9] text-[#CBD5E1] cursor-not-allowed">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </span>
            @endif
        </div>
    </nav>
@endif
