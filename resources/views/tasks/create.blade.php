@extends('layouts.app')

@section('title', 'Assign task')

@section('content')
    <div class="mx-auto max-w-5xl">
        <a href="{{ route('tasks.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500">
            <x-icon name="arrow-left" class="size-4" />
            Back to tasks
        </a>

        <div class="mt-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">Assignments & progress</p>
            <h1 class="mt-2 text-3xl text-forest-950 sm:text-4xl">Assign a task</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Give someone a clear job, a realistic date, and the context they need to finish well.</p>
        </div>

        @if ($workers->isEmpty())
            <section class="surface-card mt-7">
                <x-empty-state
                    icon="users"
                    title="No active workers available"
                    description="Activate a worker or add someone new before creating an assignment."
                >
                    <x-slot:action>
                        <div class="flex flex-wrap justify-center gap-2.5">
                            <a href="{{ route('workers.index') }}" class="btn-secondary">View workers</a>
                            <a href="{{ route('workers.create') }}" class="btn-primary">
                                <x-icon name="plus" class="size-4" />
                                Add worker
                            </a>
                        </div>
                    </x-slot:action>
                </x-empty-state>
            </section>
        @endif

        @if ($workers->isNotEmpty() || $errors->any())
            <form method="POST" action="{{ route('tasks.store') }}" class="mt-7">
                @csrf

                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                    <section class="surface-card p-5 sm:p-6">
                        <div class="border-b border-cream-200 pb-4">
                            <h2 class="text-xl text-forest-950">Task details</h2>
                            <p class="mt-1 text-sm text-muted">Who is doing what, and by when.</p>
                        </div>

                        <div class="mt-5 space-y-5">
                            @include('tasks._form', ['workers' => $workers, 'statuses' => $statuses, 'selectedWorkerId' => $selectedWorkerId])
                        </div>
                    </section>

                    <aside class="space-y-5">
                        <section class="surface-card p-5">
                            <div class="flex items-center gap-2.5">
                                <span class="flex size-9 items-center justify-center rounded-xl bg-forest-50 text-forest-700">
                                    <x-icon name="clipboard" class="size-4" />
                                </span>
                                <h2 class="text-base text-forest-950">A clear assignment</h2>
                            </div>
                            <ul class="mt-4 space-y-3 text-xs leading-5 text-muted">
                                <li class="flex gap-2.5">
                                    <x-icon name="check" class="mt-0.5 size-3.5 shrink-0 text-forest-500" />
                                    Start the title with an action: harvest, repair, inspect, deliver.
                                </li>
                                <li class="flex gap-2.5">
                                    <x-icon name="check" class="mt-0.5 size-3.5 shrink-0 text-forest-500" />
                                    Mention the field, greenhouse, or equipment in the instructions.
                                </li>
                                <li class="flex gap-2.5">
                                    <x-icon name="check" class="mt-0.5 size-3.5 shrink-0 text-forest-500" />
                                    Give enough time to do the job safely and properly.
                                </li>
                            </ul>
                        </section>

                        <section class="rounded-2xl border border-wheat-200 bg-wheat-100/60 p-5">
                            <div class="flex items-center gap-2 text-wheat-700">
                                <x-icon name="info" class="size-4" />
                                <p class="text-[10px] font-bold uppercase tracking-[0.16em]">Status guide</p>
                            </div>
                            <ul class="mt-3 space-y-2 text-xs leading-5 text-forest-900">
                                <li><span class="font-semibold">Pending</span> — not started yet.</li>
                                <li><span class="font-semibold">In progress</span> — work is underway.</li>
                                <li><span class="font-semibold">Completed</span> — finished and recorded.</li>
                            </ul>
                        </section>
                    </aside>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                    <a href="{{ route('tasks.index') }}" class="btn-secondary justify-center">Cancel</a>
                    <button type="submit" class="btn-primary">
                        <x-icon name="plus" class="size-4" />
                        Assign task
                    </button>
                </div>
            </form>
        @endif
    </div>
@endsection
