@extends('layouts.app')

@section('title', $task->title)

@section('content')
    @php
        $workerInitials = collect(explode(' ', $task->worker->name))->filter()->take(2)->map(fn (string $part): string => mb_substr($part, 0, 1))->implode('');
        $isCompleted = $task->status === \App\Enums\TaskStatus::Completed;
        $daysUntilDue = (int) today()->diffInDays($task->due_date, false);
        $dueMessage = match (true) {
            $isCompleted => 'Task completed',
            $daysUntilDue < 0 => 'Overdue by '.abs($daysUntilDue).' '.Str::plural('day', abs($daysUntilDue)),
            $daysUntilDue === 0 => 'Due today',
            default => 'Due in '.$daysUntilDue.' '.Str::plural('day', $daysUntilDue),
        };
        $dueTone = $isCompleted
            ? 'border-forest-200 bg-forest-50 text-forest-800'
            : ($daysUntilDue < 0
                ? 'border-clay-200 bg-clay-50 text-clay-700'
                : ($daysUntilDue === 0
                    ? 'border-wheat-200 bg-wheat-100 text-wheat-700'
                    : 'border-cream-200 bg-cream-50 text-forest-800'));

        $statusIcons = [
            'pending' => 'clock',
            'in_progress' => 'sprout',
            'completed' => 'check-circle',
        ];
    @endphp

    <div class="mx-auto max-w-6xl">
        <a href="{{ route('tasks.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500">
            <x-icon name="arrow-left" class="size-4" />
            Back to tasks
        </a>

        <div class="mt-4 flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
            <div class="max-w-3xl">
                <div class="flex flex-wrap items-center gap-2.5">
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">Task · FW-{{ str_pad((string) $task->id, 4, '0', STR_PAD_LEFT) }}</p>
                    <x-status-badge :status="$task->status" />
                </div>
                <h1 class="mt-3 text-3xl leading-tight text-forest-950 sm:text-4xl">{{ $task->title }}</h1>
                <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-muted">
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="user" class="size-4 text-forest-500" />
                        {{ $task->worker->name }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="calendar" class="size-4 text-forest-500" />
                        Due {{ $task->due_date->format('M j, Y') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="clock" class="size-4 text-forest-500" />
                        Assigned {{ $task->assigned_date->format('M j, Y') }}
                    </span>
                </div>
            </div>

            <a href="{{ route('tasks.edit', $task) }}" class="btn-secondary self-start">
                <x-icon name="pencil" class="size-4" />
                Edit task
            </a>
        </div>

        <div class="mt-7 grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
            <div class="space-y-6">
                <section class="surface-card p-5 sm:p-6">
                    <div class="flex items-center gap-2.5">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-forest-50 text-forest-700">
                            <x-icon name="clipboard" class="size-4" />
                        </span>
                        <div>
                            <h2 class="text-xl text-forest-950">Task brief</h2>
                            <p class="text-xs text-muted">Instructions for the assigned worker.</p>
                        </div>
                    </div>

                    <div class="mt-5 rounded-xl bg-cream-50 p-4 text-sm leading-7 text-forest-900 ring-1 ring-cream-200">
                        @if ($task->description)
                            <p class="whitespace-pre-line">{{ $task->description }}</p>
                        @else
                            <p class="text-muted">No additional instructions were added for this task.</p>
                        @endif
                    </div>
                </section>

                <section class="surface-card p-5 sm:p-6">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-xl text-forest-950">Update status</h2>
                        <p class="text-sm text-muted">Keep the farm summary accurate as work moves forward.</p>
                    </div>

                    <form method="POST" action="{{ route('tasks.status.update', $task) }}" class="mt-5">
                        @csrf
                        @method('PATCH')

                        <div class="grid gap-2 sm:grid-cols-3">
                            @foreach ($statuses as $status)
                                @php($isCurrent = $task->status === $status)
                                <button
                                    type="submit"
                                    name="status"
                                    value="{{ $status->value }}"
                                    @disabled($isCurrent)
                                    @class([
                                        'flex items-center justify-center gap-2 rounded-xl border px-3 py-3 text-xs font-semibold transition',
                                        'border-forest-800 bg-forest-800 text-white shadow-sm' => $isCurrent,
                                        'border-cream-300 bg-white text-forest-800 hover:border-forest-200 hover:bg-forest-50' => ! $isCurrent,
                                    ])
                                >
                                    <x-icon :name="$statusIcons[$status->value]" class="size-4" />
                                    {{ $status->label() }}
                                    @if ($isCurrent)
                                        <span class="rounded-full bg-white/15 px-1.5 py-0.5 text-[9px] uppercase tracking-wide">Current</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </form>

                    <p class="mt-4 flex items-start gap-2 text-xs leading-5 text-muted">
                        <x-icon name="info" class="mt-0.5 size-3.5 shrink-0 text-forest-500" />
                        The completion percentage on the dashboard updates automatically when a task is marked completed.
                    </p>
                </section>
            </div>

            <aside class="space-y-5">
                <section class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base text-forest-950">Assigned worker</h2>
                        <span class="text-[10px] font-semibold uppercase tracking-[0.12em] text-muted">Worker</span>
                    </div>

                    <div class="mt-4 flex items-center gap-3">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-forest-100 text-sm font-bold text-forest-800">
                            {{ $workerInitials }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-forest-950">{{ $task->worker->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $task->worker->role }}</p>
                        </div>
                    </div>

                    <div class="mt-4 space-y-2 border-t border-cream-200 pt-4 text-xs text-muted">
                        <p class="flex items-center gap-2">
                            <x-icon name="phone" class="size-3.5 text-forest-500" />
                            {{ $task->worker->phone }}
                        </p>
                        <p class="flex items-center gap-2">
                            <x-icon name="mail" class="size-3.5 text-forest-500" />
                            {{ $task->worker->email ?: 'No email provided' }}
                        </p>
                    </div>

                    <a href="{{ route('workers.show', $task->worker) }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500">
                        View worker record
                        <x-icon name="arrow-right" class="size-3.5" />
                    </a>
                </section>

                <section class="rounded-2xl border p-5 {{ $dueTone }}">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-[10px] font-bold uppercase tracking-[0.16em] opacity-70">Schedule</p>
                        <x-icon name="calendar" class="size-4 opacity-70" />
                    </div>
                    <div class="mt-4 flex items-end gap-3">
                        <span class="font-display text-5xl leading-none">{{ $task->due_date->format('j') }}</span>
                        <div class="pb-1">
                            <p class="text-sm font-bold">{{ $task->due_date->format('F') }}</p>
                            <p class="text-xs opacity-70">{{ $task->due_date->format('l, Y') }}</p>
                        </div>
                    </div>
                    <div class="mt-4 rounded-xl bg-white/60 px-3 py-2 text-xs font-semibold ring-1 ring-black/5">
                        {{ $dueMessage }}
                    </div>
                </section>

                <section class="surface-card p-5">
                    <h2 class="text-base text-forest-950">Record details</h2>
                    <dl class="mt-4 space-y-3 text-xs">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Assigned on</dt>
                            <dd class="font-semibold text-forest-900">{{ $task->assigned_date->format('M j, Y') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Created</dt>
                            <dd class="font-semibold text-forest-900">{{ $task->created_at->format('M j, Y') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Last updated</dt>
                            <dd class="font-semibold text-forest-900">{{ $task->updated_at->diffForHumans() }}</dd>
                        </div>
                    </dl>

                    <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="mt-5 border-t border-cream-200 pt-4" data-confirm="Delete “{{ $task->title }}” permanently?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-semibold text-clay-600 transition hover:text-clay-700">
                            <x-icon name="trash" class="size-3.5" />
                            Delete this task
                        </button>
                    </form>
                </section>
            </aside>
        </div>
    </div>
@endsection
