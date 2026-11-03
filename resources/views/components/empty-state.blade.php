@props(['icon' => 'clipboard', 'title', 'description'])

<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <div class="flex size-14 items-center justify-center rounded-2xl bg-forest-50 text-forest-600 ring-1 ring-forest-100">
        <x-icon :name="$icon" class="size-7" />
    </div>
    <h3 class="mt-5 text-lg text-forest-950">{{ $title }}</h3>
    <p class="mt-1.5 max-w-sm text-sm leading-6 text-muted">{{ $description }}</p>

    @isset($action)
        <div class="mt-5">
            {{ $action }}
        </div>
    @endisset
</div>
