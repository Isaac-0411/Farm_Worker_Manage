@extends('layouts.app')

@section('title', 'Edit task')

@section('content')
    <div class="mx-auto max-w-5xl">
        <a href="{{ route('tasks.show', $task) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500">
            <x-icon name="arrow-left" class="size-4" />
            Back to task
        </a>

        <div class="mt-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">Task record</p>
            <h1 class="mt-2 text-3xl text-forest-950 sm:text-4xl">Edit task</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Adjust the assignment, dates, or status. The worker's record updates with your changes.</p>
        </div>

        <form method="POST" action="{{ route('tasks.update', $task) }}" class="mt-7">
            @csrf
            @method('PUT')

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                <section class="surface-card p-5 sm:p-6">
                    <div class="border-b border-cream-200 pb-4">
                        <h2 class="text-xl text-forest-950">Task details</h2>
                        <p class="mt-1 text-sm text-muted">Update the fields below and save your changes.</p>
                    </div>

                    <div class="mt-5 space-y-5">
                        @include('tasks._form', ['workers' => $workers, 'statuses' => $statuses])
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="surface-card p-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex size-9 items-center justify-center rounded-xl bg-forest-50 text-forest-700">
                                <x-icon name="user" class="size-4" />
                            </span>
                            <h2 class="text-base text-forest-950">Current assignment</h2>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-forest-950">{{ $task->worker->name }}</p>
                        <p class="text-xs text-muted">{{ $task->worker->role }}</p>
                        <a href="{{ route('workers.show', $task->worker) }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500">
                            View worker record
                            <x-icon name="arrow-right" class="size-3.5" />
                        </a>
                    </section>

                    <section class="rounded-2xl border border-wheat-200 bg-wheat-100/60 p-5">
                        <div class="flex items-center gap-2 text-wheat-700">
                            <x-icon name="info" class="size-4" />
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em]">Before you save</p>
                        </div>
                        <p class="mt-2.5 text-sm leading-6 text-forest-900">Changing the due date does not change completed work. Update the status separately when the job is finished.</p>
                    </section>
                </aside>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                <a href="{{ route('tasks.show', $task) }}" class="btn-secondary justify-center">Cancel</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="check" class="size-4" />
                    Save changes
                </button>
            </div>
        </form>

        <section class="mt-8 surface-card border-clay-200 p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex items-center gap-2 text-clay-600">
                        <x-icon name="alert-triangle" class="size-4" />
                        <h2 class="text-base text-forest-950">Delete task</h2>
                    </div>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">This permanently removes the task and its assignment history. This action cannot be undone.</p>
                </div>

                <form method="POST" action="{{ route('tasks.destroy', $task) }}" data-confirm="Delete “{{ $task->title }}” permanently?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger">
                        <x-icon name="trash" class="size-4" />
                        Delete task
                    </button>
                </form>
            </div>
        </section>
    </div>
@endsection
