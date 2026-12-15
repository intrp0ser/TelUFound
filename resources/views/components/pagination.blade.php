@props(['paginator', 'noun' => null])

@php
    $noun ??= __('laporan');
@endphp

@if ($paginator->hasPages())
    @php
        $last = max(1, $paginator->lastPage());
        $current = min(max(1, $paginator->currentPage()), $last);
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
    @endphp

    <nav aria-label="{{ __('Navigasi halaman') }}" class="mt-8 flex flex-col gap-4 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-faint tabular">
            {{ __('Menampilkan :first sampai :last dari :total :noun', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total(), 'noun' => $noun]) }}
        </p>

        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-9 items-center rounded-md px-3 text-sm text-faint/60" aria-disabled="true">{{ __('Sebelumnya') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-9 items-center rounded-md px-3 text-sm font-medium text-muted hover:bg-raised hover:text-ink">{{ __('Sebelumnya') }}</a>
            @endif

            @if ($start > 1)
                <a href="{{ $paginator->url(1) }}" class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-md px-2 text-sm font-medium text-muted hover:bg-raised" aria-label="{{ __('Halaman :page', ['page' => 1]) }}">1</a>
                @if ($start > 2)
                    <span class="px-1 text-sm text-faint" aria-hidden="true">...</span>
                @endif
            @endif

            @if ($start <= $end)
                @foreach ($paginator->getUrlRange($start, $end) as $page => $url)
                    @if ($page === $current)
                        <span aria-current="page" class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-md bg-ink px-2 text-sm font-medium text-paper tabular">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-md px-2 text-sm font-medium text-muted hover:bg-raised" aria-label="{{ __('Halaman :page', ['page' => $page]) }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif

            @if ($end < $last)
                @if ($end < $last - 1)
                    <span class="px-1 text-sm text-faint" aria-hidden="true">...</span>
                @endif
                <a href="{{ $paginator->url($last) }}" class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-md px-2 text-sm font-medium text-muted hover:bg-raised" aria-label="{{ __('Halaman :page', ['page' => $last]) }}">{{ $last }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-9 items-center rounded-md px-3 text-sm font-medium text-muted hover:bg-raised hover:text-ink">{{ __('Berikutnya') }}</a>
            @else
                <span class="inline-flex min-h-9 items-center rounded-md px-3 text-sm text-faint/60" aria-disabled="true">{{ __('Berikutnya') }}</span>
            @endif
        </div>
    </nav>
@endif
