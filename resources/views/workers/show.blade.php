@extends('layouts.app')

@section('title', $worker->name)

@section('content')
    @php
        $initials = collect(explode(' ', $worker->name))->filter()->take(2)->map(fn (string $part): string => mb_substr($part, 0, 1))->implode('');
        $completionRate = $worker->tasks_count > 0
            ? (int) round(($worker->completed_tasks_count / $worker->tasks_count) * 100)
            : 0;

        $workerStats = [
            ['label' => 'Assigned', 'value' => $worker->tasks_count, 'icon' => 'clipboard', 'accent' => 'bg-cream-100 text-forest-700'],
            ['label' => 'Pending', 'value' => $worker->pending_tasks_count, 'icon' => 'clock', 'accent' => 'bg-wheat-100 text-wheat-700'],
            ['label' => 'In progress', 'value' => $worker->in_progress_tasks_count, 'icon' => 'sprout', 'accent' => 'bg-sky-50 text-sky-700'],
            ['label' => 'Completed', 'value' => $worker->completed_tasks_count, 'icon' => 'check-circle', 'accent' => 'bg-forest-50 text-forest-700'],
        ];
    @endphp

    <div class="mx-auto max-w-6xl">
        <a href="{{ route('workers.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500">
            <x-icon name="arrow-left" class="size-4" />
            Back to workers
        </a>

        <section class="surface-card relative mt-4 overflow-hidden">
            <div class="absolute inset-x-0 top-0 h-24 bg-gradient-to-r from-forest-50 via-cream-100 to-wheat-100/60"></div>
            <div class="relative p-5 pt-8 sm:p-6 sm:pt-10">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex items-end gap-4">
                        <span class="flex size-20 shrink-0 items-center justify-center rounded-2xl bg-forest-800 font-display text-2xl text-cream-50 shadow-lift ring-4 ring-white">
                            {{ $initials }}
                        </span>
                        <div class="pb-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-3xl text-forest-950 sm:text-4xl">{{ $worker->name }}</h1>
                                @if ($worker->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-forest-50 px-2.5 py-1 text-[11px] font-semibold text-forest-800 ring-1 ring-inset ring-forest-200">
                                        <span class="size-1.5 rounded-full bg-forest-500"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-cream-100 px-2.5 py-1 text-[11px] font-semibold text-muted ring-1 ring-inset ring-cream-300">
                                        <span class="size-1.5 rounded-full bg-cream-500"></span>
                                        Inactive
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-sm font-medium text-muted">{{ $worker->role }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        <a href="{{ route('workers.edit', $worker) }}" class="btn-secondary">
                            <x-icon name="pencil" class="size-4" />
                            Edit worker
                        </a>
                        @if ($worker->is_active)
                            <a href="{{ route('tasks.create', ['worker_id' => $worker->id]) }}" class="btn-primary">
                                <x-icon name="plus" class="size-4" />
                                Assign task
                            </a>
                        @else
                            <span class="inline-flex items-center gap-2 rounded-xl border border-cream-300 bg-cream-100 px-4 py-2.5 text-sm font-semibold text-muted">
                                <x-icon name="lock" class="size-4" />
                                Reactivate to assign
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($workerStats as $stat)
                <div class="surface-card animate-rise p-5" style="animation-delay: {{ $loop->index * 45 }}ms">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-muted">{{ $stat['label'] }}</p>
                            <p class="mt-2 font-display text-3xl leading-none text-forest-950">{{ $stat['value'] }}</p>
                        </div>
                        <span class="flex size-9 items-center justify-center rounded-xl {{ $stat['accent'] }}">
                            <x-icon :name="$stat['icon']" class="size-4" />
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <section class="surface-card overflow-hidden">
                <div class="flex items-center justify-between gap-4 px-5 py-5 sm:px-6">
                    <div>
                        <h2 class="text-xl text-forest-950">Assigned tasks</h2>
                        <p class="mt-1 text-sm text-muted">{{ $tasks->total() }} {{ Str::plural('task', $tasks->total()) }} on this worker's record.</p>
                    </div>
                    <a href="{{ route('tasks.index', ['worker_id' => $worker->id]) }}" class="hidden items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500 sm:inline-flex">
                        Filter task board
                        <x-icon name="arrow-up-right" class="size-3.5" />
                    </a>
                </div>

                @if ($tasks->isEmpty())
                    <div class="border-t border-cream-200">
                        <x-empty-state
                            icon="clipboard"
                            title="No tasks assigned"
                            :description="$worker->is_active ? 'This worker is ready for their first assignment.' : 'Reactivate this worker before assigning new work.'"
                        >
                            <x-slot:action>
                                @if ($worker->is_active)
                                    <a href="{{ route('tasks.create', ['worker_id' => $worker->id]) }}" class="btn-primary">
                                        <x-icon name="plus" class="size-4" />
                                        Assign a task
                                    </a>
                                @else
                                    <a href="{{ route('workers.edit', $worker) }}" class="btn-secondary">
                                        <x-icon name="pencil" class="size-4" />
                                        Reactivate worker
                                    </a>
                                @endif
                            </x-slot:action>
                        </x-empty-state>
                    </div>
                @else
                    <div class="border-t border-cream-200">
                        @foreach ($tasks as $task)
                            @php($overdue = $task->status !== \App\Enums\TaskStatus::Completed && $task->due_date->lt(today()))
                            <a href="{{ route('tasks.show', $task) }}" class="group flex items-center gap-4 border-b border-cream-100 px-5 py-4 transition last:border-b-0 hover:bg-cream-50 sm:px-6">
                                <div class="flex size-11 shrink-0 flex-col items-center justify-center rounded-xl {{ $overdue ? 'bg-clay-50 text-clay-600 ring-1 ring-clay-100' : 'bg-cream-100 text-forest-700' }}">
                                    <span class="text-[9px] font-bold uppercase tracking-wide">{{ $task->due_date->format('M') }}</span>
                                    <span class="font-display text-base leading-none">{{ $task->due_date->format('j') }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <p class="truncate text-sm font-semibold text-forest-950 group-hover:text-forest-700">{{ $task->title }}</p>
                                        @if ($overdue)
                                            <span class="shrink-0 rounded-full bg-clay-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-clay-600 ring-1 ring-clay-100">Overdue</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs text-muted">Assigned {{ $task->assigned_date->format('M j, Y') }}</p>
                                </div>
                                <x-status-badge :status="$task->status" />
                                <x-icon name="chevron-right" class="size-4 shrink-0 text-cream-400 transition group-hover:text-forest-500" />
                            </a>
                        @endforeach
                    </div>

                    <x-pagination :paginator="$tasks" />
                @endif
            </section>

            <aside class="space-y-5">
                <section class="surface-card p-5">
                    <h2 class="text-base text-forest-950">Contact & status</h2>

                    <div class="mt-4 space-y-3.5">
                        <div class="flex items-start gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-cream-100 text-forest-600">
                                <x-icon name="phone" class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-muted">Phone</p>
                                <p class="mt-0.5 break-words text-sm font-medium text-forest-950">{{ $worker->phone }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-cream-100 text-forest-600">
                                <x-icon name="mail" class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-muted">Email</p>
                                <p class="mt-0.5 break-words text-sm font-medium text-forest-950">{{ $worker->email ?: 'Not provided' }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-cream-100 text-forest-600">
                                <x-icon name="briefcase" class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-muted">Role</p>
                                <p class="mt-0.5 text-sm font-medium text-forest-950">{{ $worker->role }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-cream-200 pt-4 text-xs text-muted">
                        Added {{ $worker->created_at->format('M j, Y') }}
                    </div>
                </section>

                <section class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base text-forest-950">Completion rate</h2>
                        <span class="font-display text-2xl text-forest-800">{{ $completionRate }}%</span>
                    </div>
                    <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-cream-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-forest-600 to-forest-400" style="width: {{ $completionRate }}%"></div>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-muted">
                        {{ $worker->completed_tasks_count }} of {{ $worker->tasks_count }} assigned {{ Str::plural('task', $worker->tasks_count) }} completed.
                    </p>
                </section>

                <section class="rounded-2xl border border-wheat-200 bg-wheat-100/60 p-5">
                    <div class="flex items-center gap-2 text-wheat-700">
                        <x-icon name="info" class="size-4" />
                        <p class="text-[10px] font-bold uppercase tracking-[0.16em]">Worker note</p>
                    </div>
                    <p class="mt-2.5 text-sm leading-6 text-forest-900">Keep due dates realistic when assigning new work so the team can stay on top of the week.</p>
                </section>
            </aside>
        </div>
    </div>
@endsection
