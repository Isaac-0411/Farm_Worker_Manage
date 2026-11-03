@props(['status'])

@php
    $status = $status instanceof \App\Enums\TaskStatus
        ? $status
        : \App\Enums\TaskStatus::from($status);

    $classes = match ($status) {
        \App\Enums\TaskStatus::Pending => 'bg-wheat-100 text-wheat-700 ring-wheat-200',
        \App\Enums\TaskStatus::InProgress => 'bg-sky-50 text-sky-700 ring-sky-200',
        \App\Enums\TaskStatus::Completed => 'bg-forest-100 text-forest-800 ring-forest-200',
    };

    $dot = match ($status) {
        \App\Enums\TaskStatus::Pending => 'bg-wheat-500',
        \App\Enums\TaskStatus::InProgress => 'bg-sky-500',
        \App\Enums\TaskStatus::Completed => 'bg-forest-500',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset '.$classes]) }}>
    <span class="size-1.5 rounded-full {{ $dot }}"></span>
    {{ $status->label() }}
</span>
