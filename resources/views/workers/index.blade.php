@extends('layouts.app')

@section('title', 'Workers')

@section('content')
    @php
        $workerSummary = [
            ['label' => 'Team total', 'value' => $totalWorkers, 'note' => 'People on record', 'icon' => 'users', 'accent' => 'bg-forest-50 text-forest-700'],
            ['label' => 'Active now', 'value' => $activeWorkers, 'note' => 'Available for work', 'icon' => 'check-circle', 'accent' => 'bg-forest-50 text-forest-700'],
            ['label' => 'Inactive', 'value' => $inactiveWorkers, 'note' => 'Off the schedule', 'icon' => 'clock', 'accent' => 'bg-cream-100 text-muted'],
            ['label' => 'Open tasks', 'value' => $openTaskCount, 'note' => 'Across the farm', 'icon' => 'clipboard', 'accent' => 'bg-wheat-100 text-wheat-700'],
        ];

        $hasFilters = $search !== '' || $status !== 'all';
    @endphp

    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">People & roles</p>
            <h1 class="mt-2 text-3xl text-forest-950 sm:text-4xl">Farm workers</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Keep your crew register current, with roles, contact details, and availability in one place.</p>
        </div>

        <a href="{{ route('workers.create') }}" class="btn-primary self-start sm:self-auto">
            <x-icon name="plus" class="size-4" />
            Add worker
        </a>
    </div>

    <div class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($workerSummary as $summary)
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
                <p class="mt-5 text-[11px] text-muted">{{ $summary['note'] }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('workers.index') }}" class="surface-card mt-6 p-4 sm:p-5">
        <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_220px_auto]">
            <div>
                <label for="search" class="sr-only">Search workers</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-forest-400" />
                    <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Search by name, role, phone, or email…" class="field-input pl-10">
                </div>
            </div>

            <div>
                <label for="status" class="sr-only">Filter by status</label>
                <select id="status" name="status" class="field-select">
                    <option value="all" @selected($status === 'all')>All workers</option>
                    <option value="active" @selected($status === 'active')>Active only</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive only</option>
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1 md:flex-none">
                    <x-icon name="filter" class="size-4" />
                    Apply
                </button>
                @if ($hasFilters)
                    <a href="{{ route('workers.index') }}" class="btn-secondary">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <section class="surface-card mt-6 overflow-hidden">
        <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="text-lg text-forest-950">Team register</h2>
                <p class="mt-0.5 text-xs text-muted">
                    {{ $workers->total() }} {{ Str::plural('worker', $workers->total()) }} {{ $hasFilters ? 'match your filters' : 'on record' }}.
                </p>
            </div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-muted">Active workers shown first</p>
        </div>

        @if ($workers->isEmpty())
            <div class="border-t border-cream-200">
                <x-empty-state
                    icon="users"
                    :title="$hasFilters ? 'No workers match' : 'No workers yet'"
                    :description="$hasFilters ? 'Try a different name, role, or status to widen the search.' : 'Add your first worker to start building the field team.'"
                >
                    <x-slot:action>
                        @if ($hasFilters)
                            <a href="{{ route('workers.index') }}" class="btn-secondary">Clear filters</a>
                        @else
                            <a href="{{ route('workers.create') }}" class="btn-primary">
                                <x-icon name="plus" class="size-4" />
                                Add worker
                            </a>
                        @endif
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto border-t border-cream-200">
                <table class="w-full min-w-[860px] text-left">
                    <thead>
                        <tr class="bg-cream-50 text-[10px] font-bold uppercase tracking-[0.14em] text-muted">
                            <th scope="col" class="px-6 py-3.5">Worker</th>
                            <th scope="col" class="px-4 py-3.5">Role</th>
                            <th scope="col" class="px-4 py-3.5">Contact</th>
                            <th scope="col" class="px-4 py-3.5">Assignments</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-cream-100">
                        @foreach ($workers as $worker)
                            @php($initials = collect(explode(' ', $worker->name))->filter()->take(2)->map(fn (string $part): string => mb_substr($part, 0, 1))->implode(''))
                            <tr class="group transition hover:bg-cream-50/70">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $worker->is_active ? 'bg-forest-100 text-forest-800' : 'bg-cream-200 text-muted' }} text-xs font-bold">
                                            {{ $initials }}
                                        </span>
                                        <div class="min-w-0">
                                            <a href="{{ route('workers.show', $worker) }}" class="block truncate text-sm font-semibold text-forest-950 transition group-hover:text-forest-700">{{ $worker->name }}</a>
                                            <p class="mt-0.5 truncate text-xs text-muted">{{ $worker->email ?: 'No email provided' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="text-sm text-forest-900">{{ $worker->role }}</span>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="text-sm text-forest-900">{{ $worker->phone }}</p>
                                    @if ($worker->email)
                                        <p class="mt-0.5 text-xs text-muted">{{ $worker->email }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <p class="text-sm font-semibold text-forest-950">{{ $worker->open_tasks_count }} open</p>
                                    <p class="mt-0.5 text-xs text-muted">{{ $worker->tasks_count }} total · {{ $worker->completed_tasks_count }} done</p>
                                </td>
                                <td class="px-4 py-4">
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
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('workers.show', $worker) }}" class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-forest-50 hover:text-forest-700" title="View worker" aria-label="View {{ $worker->name }}">
                                            <x-icon name="arrow-up-right" class="size-4" />
                                        </a>
                                        <a href="{{ route('workers.edit', $worker) }}" class="flex size-9 items-center justify-center rounded-lg text-muted transition hover:bg-forest-50 hover:text-forest-700" title="Edit worker" aria-label="Edit {{ $worker->name }}">
                                            <x-icon name="pencil" class="size-4" />
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$workers" />
        @endif
    </section>
@endsection
