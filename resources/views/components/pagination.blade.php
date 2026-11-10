@props(['paginator'])

@if ($paginator->total() > 0)
    @php
        $currentPage = min($paginator->currentPage(), $paginator->lastPage());
        $start = max(1, $currentPage - 1);
        $end = min($paginator->lastPage(), $currentPage + 1);
    @endphp

    <div {{ $attributes->merge(['class' => 'flex flex-col gap-3 border-t border-cream-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between']) }}>
        <p class="text-xs text-muted">
            Showing
            <span class="font-semibold text-forest-900">{{ $paginator->firstItem() }}</span>
            to
            <span class="font-semibold text-forest-900">{{ $paginator->lastItem() }}</span>
            of
            <span class="font-semibold text-forest-900">{{ $paginator->total() }}</span>
            {{ Str::plural('record', $paginator->total()) }}
        </p>

        @if ($paginator->hasPages())
            <nav class="flex items-center gap-1" aria-label="Pagination">
                @if ($paginator->onFirstPage())
                    <span class="flex size-9 cursor-not-allowed items-center justify-center rounded-lg border border-cream-200 text-cream-400" aria-disabled="true">
                        <x-icon name="chevron-left" class="size-4" />
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" class="flex size-9 items-center justify-center rounded-lg border border-cream-300 bg-white text-forest-700 transition hover:bg-cream-50" aria-label="Previous page">
                        <x-icon name="chevron-left" class="size-4" />
                    </a>
                @endif

                @if ($start > 1)
                    <a href="{{ $paginator->url(1) }}" class="flex size-9 items-center justify-center rounded-lg text-sm font-semibold text-muted transition hover:bg-cream-100 hover:text-forest-900">1</a>
                    @if ($start > 2)
                        <span class="flex size-9 items-center justify-center text-sm text-cream-500">…</span>
                    @endif
                @endif

                @foreach (range($start, $end) as $page)
                    @if ($page === $paginator->currentPage())
                        <span class="flex size-9 items-center justify-center rounded-lg bg-forest-800 text-sm font-semibold text-white" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $paginator->url($page) }}" class="flex size-9 items-center justify-center rounded-lg text-sm font-semibold text-muted transition hover:bg-cream-100 hover:text-forest-900">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($end < $paginator->lastPage())
                    @if ($end < $paginator->lastPage() - 1)
                        <span class="flex size-9 items-center justify-center text-sm text-cream-500">…</span>
                    @endif
                    <a href="{{ $paginator->url($paginator->lastPage()) }}" class="flex size-9 items-center justify-center rounded-lg text-sm font-semibold text-muted transition hover:bg-cream-100 hover:text-forest-900">{{ $paginator->lastPage() }}</a>
                @endif

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" class="flex size-9 items-center justify-center rounded-lg border border-cream-300 bg-white text-forest-700 transition hover:bg-cream-50" aria-label="Next page">
                        <x-icon name="chevron-right" class="size-4" />
                    </a>
                @else
                    <span class="flex size-9 cursor-not-allowed items-center justify-center rounded-lg border border-cream-200 text-cream-400" aria-disabled="true">
                        <x-icon name="chevron-right" class="size-4" />
                    </span>
                @endif
            </nav>
        @endif
    </div>
@endif
