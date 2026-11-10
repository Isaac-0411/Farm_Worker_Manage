@extends('layouts.app')

@section('title', 'Overview')

@section('content')
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $firstName = collect(explode(' ', auth()->user()->name))->first();
        $total = max($totalTasks, 1);

        $stats = [
            [
                'label' => 'Pending',
                'value' => $pendingTasks,
                'note' => 'Awaiting a start',
                'icon' => 'clock',
                'accent' => 'bg-wheat-100 text-wheat-700',
                'share' => round(($pendingTasks / $total) * 100),
                'bar' => 'bg-wheat-500',
            ],
            [
                'label' => 'In progress',
                'value' => $inProgressTasks,
                'note' => 'Hands-on right now',
                'icon' => 'sprout',
                'accent' => 'bg-sky-50 text-sky-700',
                'share' => round(($inProgressTasks / $total) * 100),
                'bar' => 'bg-sky-500',
            ],
            [
                'label' => 'Completed',
                'value' => $completedTasks,
                'note' => 'Closed out',
                'icon' => 'check-circle',
                'accent' => 'bg-forest-50 text-forest-700',
                'share' => round(($completedTasks / $total) * 100),
                'bar' => 'bg-forest-500',
            ],
            [
                'label' => 'Overdue',
                'value' => $overdueTasks,
                'note' => 'Needs attention',
                'icon' => 'alert-triangle',
                'accent' => 'bg-clay-50 text-clay-600',
                'share' => round(($overdueTasks / $total) * 100),
                'bar' => 'bg-clay-500',
            ],
        ];
    @endphp

    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">Overview · {{ now()->format('l, F j') }}</p>
            <h1 class="mt-2 text-3xl text-forest-950 sm:text-4xl">{{ $greeting }}, {{ $firstName }}.</h1>
            <p class="mt-2 text-sm leading-6 text-muted">Here is how the farm is tracking today.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('workers.create') }}" class="btn-secondary">
                <x-icon name="plus" class="size-4" />
                Add worker
            </a>
            <a href="{{ route('tasks.create') }}" class="btn-primary">
                <x-icon name="plus" class="size-4" />
                Add task
            </a>
        </div>
    </div>

    <div class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <div class="surface-card animate-rise p-5" style="animation-delay: {{ $loop->index * 45 }}ms">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-muted">{{ $stat['label'] }}</p>
                        <p class="mt-2 font-display text-4xl leading-none text-forest-950">{{ $stat['value'] }}</p>
                    </div>
                    <span class="flex size-10 items-center justify-center rounded-xl {{ $stat['accent'] }}">
                        <x-icon :name="$stat['icon']" class="size-5" />
                    </span>
                </div>

                <div class="mt-6 flex items-center justify-between text-[11px]">
                    <span class="text-muted">{{ $stat['note'] }}</span>
                    <span class="font-semibold text-forest-800">{{ $stat['share'] }}%</span>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-cream-100">
                    <div class="h-full rounded-full {{ $stat['bar'] }}" style="width: {{ $stat['share'] }}%"></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="surface-card overflow-hidden">
                <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                    <div>
                        <h2 class="text-xl text-forest-950">Task completion</h2>
                        <p class="mt-1 text-sm text-muted">Across {{ $totalTasks }} {{ Str::plural('assignment', $totalTasks) }} on the farm.</p>
                    </div>
                    <div class="flex items-baseline gap-1.5 rounded-2xl bg-forest-50 px-4 py-3 ring-1 ring-forest-100">
                        <span class="font-display text-3xl leading-none text-forest-800">{{ $completionPercentage }}</span>
                        <span class="text-sm font-semibold text-forest-600">%</span>
                    </div>
                </div>

                <div class="px-5 pb-5 sm:px-6 sm:pb-6">
                    <div class="h-3 overflow-hidden rounded-full bg-cream-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-forest-600 to-forest-400" style="width: {{ $completionPercentage }}%"></div>
                    </div>

                    <div class="mt-6 grid grid-cols-3 divide-x divide-cream-200">
                        <div class="pr-4">
                            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-muted">
                                <span class="size-1.5 rounded-full bg-wheat-500"></span>
                                Pending
                            </div>
                            <p class="mt-2 font-display text-2xl text-forest-950">{{ $pendingTasks }}</p>
                        </div>
                        <div class="px-4">
                            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-muted">
                                <span class="size-1.5 rounded-full bg-sky-500"></span>
                                In progress
                            </div>
                            <p class="mt-2 font-display text-2xl text-forest-950">{{ $inProgressTasks }}</p>
                        </div>
                        <div class="pl-4">
                            <div class="flex items-center gap-1.5 text-[11px] font-semibold text-muted">
                                <span class="size-1.5 rounded-full bg-forest-500"></span>
                                Completed
                            </div>
                            <p class="mt-2 font-display text-2xl text-forest-950">{{ $completedTasks }}</p>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col gap-2 border-t border-cream-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs leading-5 text-muted">
                            @if ($pendingTasks + $inProgressTasks > 0)
                                {{ $pendingTasks + $inProgressTasks }} {{ Str::plural('task', $pendingTasks + $inProgressTasks) }} still need attention to close the loop.
                            @else
                                Every task is complete. The field is clear.
                            @endif
                        </p>
                        <a href="{{ route('tasks.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500">
                            View task board
                            <x-icon name="arrow-right" class="size-3.5" />
                        </a>
                    </div>
                </div>
            </section>

            <section class="surface-card overflow-hidden">
                <div class="flex items-center justify-between gap-4 px-5 py-5 sm:px-6">
                    <div>
                        <h2 class="text-xl text-forest-950">Focus queue</h2>
                        <p class="mt-1 text-sm text-muted">Open work that is overdue or due in the next seven days.</p>
                    </div>
                    <a href="{{ route('tasks.index') }}" class="hidden items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500 sm:inline-flex">
                        All tasks
                        <x-icon name="arrow-up-right" class="size-3.5" />
                    </a>
                </div>

                <div class="border-t border-cream-200">
                    @forelse ($focusTasks as $task)
                        @php($overdue = $task->is_overdue)
                        <a href="{{ route('tasks.show', $task) }}" class="group flex items-center gap-4 border-b border-cream-100 px-5 py-4 transition last:border-b-0 hover:bg-cream-50 sm:px-6">
                            <div class="flex size-12 shrink-0 flex-col items-center justify-center rounded-xl {{ $overdue ? 'bg-clay-50 text-clay-600 ring-1 ring-clay-100' : 'bg-forest-50 text-forest-700 ring-1 ring-forest-100' }}">
                                <span class="text-[9px] font-bold uppercase tracking-wide">{{ $task->due_date->format('M') }}</span>
                                <span class="font-display text-lg leading-none">{{ $task->due_date->format('j') }}</span>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <p class="truncate text-sm font-semibold text-forest-950 group-hover:text-forest-700">{{ $task->title }}</p>
                                    @if ($overdue)
                                        <span class="shrink-0 rounded-full bg-clay-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-clay-600 ring-1 ring-clay-100">Overdue</span>
                                    @endif
                                </div>
                                <p class="mt-0.5 truncate text-xs text-muted">{{ $task->worker->name }} · {{ $task->worker->role }}</p>
                            </div>

                            <x-status-badge :status="$task->status" class="hidden sm:inline-flex" />
                            <x-icon name="chevron-right" class="size-4 shrink-0 text-cream-400 transition group-hover:text-forest-500" />
                        </a>
                    @empty
                        <x-empty-state
                            icon="check-circle"
                            title="The queue is clear"
                            description="No open tasks are due in the next seven days. Use the time to plan ahead."
                        >
                            <x-slot:action>
                                <a href="{{ route('tasks.create') }}" class="btn-secondary">Assign a task</a>
                            </x-slot:action>
                        </x-empty-state>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="surface-card overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-5 py-5">
                    <div>
                        <h2 class="text-xl text-forest-950">On the field</h2>
                        <p class="mt-1 text-xs text-muted">{{ $activeWorkerCount }} active of {{ $totalWorkerCount }} {{ Str::plural('worker', $totalWorkerCount) }}</p>
                    </div>
                    <a href="{{ route('workers.create') }}" class="flex size-9 items-center justify-center rounded-xl border border-cream-300 bg-white text-forest-700 transition hover:bg-cream-50" title="Add worker" aria-label="Add worker">
                        <x-icon name="plus" class="size-4" />
                    </a>
                </div>

                <div class="border-t border-cream-200">
                    @forelse ($activeWorkers as $worker)
                        @php($workerInitials = collect(explode(' ', $worker->name))->filter()->take(2)->map(fn (string $part): string => mb_substr($part, 0, 1))->implode(''))
                        <a href="{{ route('workers.show', $worker) }}" class="group flex items-center gap-3 border-b border-cream-100 px-5 py-3.5 transition last:border-b-0 hover:bg-cream-50">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-forest-100 text-[11px] font-bold text-forest-800">
                                {{ $workerInitials }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-forest-950">{{ $worker->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $worker->role }}</p>
                            </div>
                            <span class="rounded-full bg-cream-100 px-2 py-0.5 text-[10px] font-semibold text-forest-800">{{ $worker->open_tasks_count }} open</span>
                        </a>
                    @empty
                        <x-empty-state
                            icon="users"
                            title="No active workers"
                            description="Add a worker to start assigning tasks."
                        >
                            <x-slot:action>
                                <a href="{{ route('workers.create') }}" class="btn-secondary">Add worker</a>
                            </x-slot:action>
                        </x-empty-state>
                    @endforelse
                </div>

                <div class="border-t border-cream-200 px-5 py-4">
                    <a href="{{ route('workers.index') }}" class="flex items-center justify-between text-xs font-bold text-forest-700 transition hover:text-forest-500">
                        Manage the whole team
                        <x-icon name="arrow-right" class="size-3.5" />
                    </a>
                </div>
            </section>

            <section class="sidebar-surface texture relative overflow-hidden rounded-2xl p-6 text-cream-50 shadow-lift">
                <span class="flex size-10 items-center justify-center rounded-xl bg-wheat-400/15 text-wheat-300 ring-1 ring-white/10">
                    <x-icon name="sun" class="size-5" />
                </span>
                <h2 class="mt-5 font-display text-2xl leading-snug text-cream-50">A clear list makes a lighter day.</h2>
                <p class="mt-2 text-sm leading-6 text-cream-200/60">Keep assignments specific, dates realistic, and the whole crew in step.</p>
                <div class="mt-6 flex items-center justify-between border-t border-white/10 pt-4">
                    <div>
                        <p class="font-display text-2xl leading-none text-wheat-300">{{ $completionPercentage }}%</p>
                        <p class="mt-1 text-[10px] uppercase tracking-[0.14em] text-cream-200/45">Complete</p>
                    </div>
                    <a href="{{ route('tasks.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 px-3 py-2 text-xs font-semibold text-cream-50 ring-1 ring-white/10 transition hover:bg-white/15">
                        Plan next
                        <x-icon name="arrow-right" class="size-3.5" />
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
