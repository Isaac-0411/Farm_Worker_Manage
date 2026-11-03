@if (session('success') || session('error'))
    @php
        $isError = (bool) session('error');
        $message = $isError ? session('error') : session('success');
    @endphp

    <div
        data-flash
        role="status"
        class="animate-rise fixed right-4 top-4 z-[70] flex w-[calc(100%-2rem)] max-w-sm items-start gap-3 rounded-2xl border bg-white p-4 shadow-lift {{ $isError ? 'border-clay-200' : 'border-forest-200' }}"
    >
        <div class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $isError ? 'bg-clay-50 text-clay-600' : 'bg-forest-50 text-forest-700' }}">
            <x-icon :name="$isError ? 'alert-triangle' : 'check-circle'" class="size-5" />
        </div>

        <div class="min-w-0 flex-1 pt-0.5">
            <p class="text-sm font-semibold {{ $isError ? 'text-clay-700' : 'text-forest-900' }}">
                {{ $isError ? 'Something needs attention' : 'All set' }}
            </p>
            <p class="mt-0.5 text-sm leading-5 text-muted">{{ $message }}</p>
        </div>

        <button type="button" data-flash-close class="rounded-lg p-1 text-muted transition hover:bg-cream-100 hover:text-forest-900" aria-label="Dismiss notification">
            <x-icon name="x" class="size-4" />
        </button>
    </div>
@endif
