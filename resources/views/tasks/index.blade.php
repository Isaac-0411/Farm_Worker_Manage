@extends('layouts.app')

@section('title', 'Tasks')

@section('content')
    @php
        $hasFilters = $search !== '' || $status !== 'all' || $due !== 'all' || $workerId > 0;
        $completionPercentage = $totalTasks > 0 ? (int) round(($completedTasks / $totalTasks) * 100) : 0;
        $totalForShare = max($totalTasks, 1);

        $taskSummary = [
            [
                'label' => 'Pending',
                'value' => $pendingTasks,
                'note' => 'Waiting to start',
                'icon' => 'clock',
                'accent' => 'bg-wheat-100 text-wheat-700',
                'share' => (int) round(($pendingTasks / $totalForShare) * 100),
                'bar' => 'bg-wheat-500',
            ],
            [
                'label' => 'In progress',
                'value' => $inProgressTasks,
                'note' => 'Active in the field',
                'icon' => 'sprout',
                'accent' => 'bg-sky-50 text-sky-700',
                'share' => (int) round(($inProgressTasks / $totalForShare) * 100),
                'bar' => 'bg-sky-500',
            ],
            [
                'label' => 'Completed',
                'value' => $completedTasks,
                'note' => 'Closed out',
                'icon' => 'check-circle',
                'accent' => 'bg-forest-50 text-forest-700',
                'share' => (int) round(($completedTasks / $totalForShare) * 100),
                'bar' => 'bg-forest-500',
            ],
            [
                'label' => 'Completion rate',
                'value' => $completionPercentage.'%',
                'note' => $totalTasks.' '.Str::plural('task', $totalTasks).' on record',
                'icon' => 'clipboard',
                'accent' => 'bg-forest-50 text-forest-700',
                'share' => $completionPercentage,
                'bar' => 'bg-gradient-to-r from-forest-600 to-forest-400',
            ],
        ];

        $dueOptions = [
            'all' => 'Any due date',
            'overdue' => 'Overdue',
            'today' => 'Due today',
            'this_week' => 'Due this week',
            'this_month' => 'Due this month',
        ];
    @endphp

    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">Work board</p>
            <h1 class="mt-2 text-3xl text-forest-950 sm:text-4xl">Farm tasks</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Assign work, keep an eye on due dates, and move each job from pending to completed.</p>
        </div>

        <a href="{{ route('tasks.create') }}" class="btn-primary self-start sm:self-auto">
            <x-icon name="plus" class="size-4" />
            Create task
        </a>
    </div>

    <div class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($taskSummary as $summary)
            <div class="surface-card animate-rise p-5" style="animation-delay: {{ $loop->index * 45 }}ms">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-muted">{{ $summary['label'] }}</p>
                        <p class="mt-2 font-display text-4xl leading-none text-forest-950">{{ $summary['value'] }}</p>
                    </div>
                    <span class="flex size-10 items-center justify-center rounded-xl {{ $summary['accent'] }}">
                        <x-icon :name="$summary['icon']" class="size-5" />
                    </span>
                </div>

                <div class="mt-6 flex items-center justify-between text-[11px]">
                    <span class="text-muted">{{ $summary['note'] }}</span>
                    @unless ($loop->last)
                        <span class="font-semibold text-forest-800">{{ $summary['share'] }}%</span>
                    @endunless
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-cream-100">
                    <div class="h-full rounded-full {{ $summary['bar'] }}" style="width: {{ $summary['share'] }}%"></div>
                </div>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('tasks.index') }}" class="surface-card mt-6 p-4 sm:p-5">
        <div class="grid gap-3 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <label for="search" class="sr-only">Search tasks</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-forest-400" />
                    <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Search by task or worker…" class="field-input pl-10">
                </div>
            </div>

            <div class="lg:col-span-2">
                <label for="status" class="sr-only">Filter by status</label>
                <select id="status" name="status" class="field-select">
                    <option value="all" @selected($status === 'all')>All statuses</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($status === $statusOption->value)>{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="worker_id" class="sr-only">Filter by worker</label>
                <select id="worker_id" name="worker_id" class="field-select">
                    <option value="">All workers</option>
                    @foreach ($workers as $worker)
                        <option value="{{ $worker->id }}" @selected($workerId === $worker->id)>
                            {{ $worker->name }}{{ $worker->is_active ? '' : ' (inactive)' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="due" class="sr-only">Filter by due date</label>
                <select id="due" name="due" class="field-select">
                    @foreach ($dueOptions as $value => $label)
                        <option value="{{ $value }}" @selected($due === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted">
                @if ($hasFilters)
                    Showing <span class="font-semibold text-forest-900">{{ $tasks->total() }}</span> matching {{ Str::plural('task', $tasks->total()) }}.
                @else
                    <span class="font-semibold text-forest-900">{{ $tasks->total() }}</span> {{ Str::plural('task', $tasks->total()) }} on the board.
                @endif
            </p>

            <div class="flex gap-2">
                @if ($hasFilters)
                    <a href="{{ route('tasks.index') }}" class="btn-secondary">Reset</a>
                @endif
                <button type="submit" class="btn-primary">
                    <x-icon name="filter" class="size-4" />
                    Apply filters
                </button>
            </div>
        </div>
    </form>

    <section class="surface-card mt-6 overflow-hidden">
        <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="text-lg text-forest-950">Task register</h2>
                <p class="mt-0.5 text-xs text-muted">Open tasks appear first, ordered by the nearest due date.</p>
            </div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-muted">Update status inline</p>
        </div>

        @if ($tasks->isEmpty())
            <div class="border-t border-cream-200">
                <x-empty-state
                    icon="clipboard"
                    :title="$hasFilters ? 'No tasks match' : 'No tasks yet'"
                    :description="$hasFilters ? 'Try a different search, status, worker, or due date window.' : 'Create the first assignment to get the field crew moving.'"
                >
                    <x-slot:action>
                        @if ($hasFilters)
                            <a href="{{ route('tasks.index') }}" class="btn-secondary">Clear filters</a>
                        @else
                            <a href="{{ route('tasks.create') }}" class="btn-primary">
                                <x-icon name="plus" class="size-4" />
                                Create task
                            </a>
                        @endif
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto border-t border-cream-200">
                <table class="w-full min-w-[980px] text-left">
                    <thead>
                        <tr class="bg-cream-50 text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                            <th scope="col" class="px-6 py-3.5">Task</th>
                            <th scope="col" class="px-4 py-3.5">Worker</th>
                            <th scope="col" class="px-4 py-3.5">Schedule</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-4 py-3.5">Quick update</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-cream-100">
                        @foreach ($tasks as $task)
                            @php
                                $isCompleted = $task->status === \App\Enums\TaskStatus::Completed;
                                $isOverdue = ! $isCompleted && $task->due_date->lt(today());
                                $isDueToday = ! $isCompleted && $task->due_date->isToday();
                                $workerInitials = collect(explode(' ', $task->worker->name))->filter()->take(2)->map(fn (string $part): string => mb_substr($part, 0, 1))->implode('');
                            @endphp
                            <tr class="group transition hover:bg-cream-50/70">
                                <td class="px-6 py-4">
                                    <div class="max-w-xs">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('tasks.show', $task) }}" class="truncate text-sm font-semibold text-forest-950 transition group-hover:text-forest-700">{{ $task->title }}</a>
                                            @if ($isOverdue)
                                                <span class="shrink-0 rounded-full bg-clay-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-clay-600 ring-1 ring-clay-100">Overdue</span>
                                            @elseif ($isDueToday)
                                                <span class="shrink-0 rounded-full bg-wheat-100 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-wheat-700 ring-1 ring-wheat-200">Today</span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-muted">FW-{{ str_pad((string) $task->id, 4, '0', STR_PAD_LEFT) }}</p>
                                        @if ($task->description)
                                            <p class="mt-1 truncate text-xs text-muted">{{ $task->description }}</p>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg {{ $task->worker->is_active ? 'bg-forest-100 text-forest-800' : 'bg-cream-200 text-muted' }} text-[10px] font-bold">
                                            {{ $workerInitials }}
                                        </span>
                                        <div class="min-w-0">
                                            <a href="{{ route('workers.show', $task->worker) }}" class="block truncate text-sm font-medium text-forest-900 transition hover:text-forest-700">{{ $task->worker->name }}</a>
                                            <p class="truncate text-[11px] text-muted">{{ $task->worker->role }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="inline-flex items-center gap-1.5 text-sm font-medium {{ $isOverdue ? 'text-clay-600' : 'text-forest-900' }}">
                                        <x-icon name="calendar" class="size-3.5 {{ $isOverdue ? 'text-clay-500' : 'text-forest-400' }}" />
                                        {{ $task->due_date->format('M j, Y') }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-muted">Assigned {{ $task->assigned_date->format('M j') }}</p>
                                </td>
                                <td class="px-4 py-4">
                                    <x-status-badge :status="$task->status" />
                                </td>
                                <td class="px-4 py-4">
                                    <form method="POST" action="{{ route('tasks.status.update', $task) }}">
                                        @csrf
                                        @method('PATCH')
                                        <label for="status-{{ $task->id }}" class="sr-only">Update status for {{ $task->title }}</label>
                                        <select
                                            id="status-{{ $task->id }}"
                                            name="status"
                                            data-auto-submit
                                            @class([
                                                'w-36 cursor-pointer rounded-lg border bg-white px-2.5 py-1.5 text-xs font-semibold shadow-xs outline-none transition focus:ring-4 focus:ring-forest-500/10',
                                                'border-wheat-200 text-wheat-700' => $task->status === \App\Enums\TaskStatus::Pending,
                                                'border-sky-200 text-sky-700' => $task->status === \App\Enums\TaskStatus::InProgress,
                                                'border-forest-200 text-forest-800' => $task->status === \App\Enums\TaskStatus::Completed,
                                            ])
                                        >
                                            @foreach (\App\Enums\TaskStatus::cases() as $statusOption)
                                                <option value="{{ $statusOption->value }}" @selected($task->status === $statusOption)>{{ $statusOption->label() }}</option>
                                            @endforeach
                                        </select>
                                        <noscript>
                                            <button type="submit" class="mt-1 text-[10px] font-semibold text-forest-700 underline">Save</button>
                                        </noscript>
                                    </form>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('tasks.show', $task) }}" class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-forest-50 hover:text-forest-700" title="View task" aria-label="View {{ $task->title }}">
                                            <x-icon name="arrow-up-right" class="size-4" />
                                        </a>
                                        <a href="{{ route('tasks.edit', $task) }}" class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-forest-50 hover:text-forest-700" title="Edit task" aria-label="Edit {{ $task->title }}">
                                            <x-icon name="pencil" class="size-4" />
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$tasks" />
        @endif
    </section>
@endsection
