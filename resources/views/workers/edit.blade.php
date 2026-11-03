@extends('layouts.app')

@section('title', 'Edit worker')

@section('content')
    <div class="mx-auto max-w-5xl">
        <a href="{{ route('workers.show', $worker) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500">
            <x-icon name="arrow-left" class="size-4" />
            Back to {{ $worker->name }}
        </a>

        <div class="mt-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">Worker record</p>
            <h1 class="mt-2 text-3xl text-forest-950 sm:text-4xl">Edit {{ $worker->name }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Keep the record accurate as roles, contact details, and availability change.</p>
        </div>

        <form method="POST" action="{{ route('workers.update', $worker) }}" class="mt-7">
            @csrf
            @method('PUT')

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                <section class="surface-card p-5 sm:p-6">
                    <div class="border-b border-cream-200 pb-4">
                        <h2 class="text-xl text-forest-950">Worker details</h2>
                        <p class="mt-1 text-sm text-muted">Update the fields below and save your changes.</p>
                    </div>

                    <div class="mt-5 space-y-5">
                        @include('workers._form', ['roles' => $roles])
                    </div>
                </section>

                <aside class="space-y-5">
                    <section class="surface-card p-5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex size-9 items-center justify-center rounded-xl bg-forest-50 text-forest-700">
                                <x-icon name="clipboard" class="size-4" />
                            </span>
                            <h2 class="text-base text-forest-950">Assignment history</h2>
                        </div>
                        <p class="mt-3 text-xs leading-5 text-muted">This worker has <span class="font-semibold text-forest-900">{{ $worker->tasks_count }} {{ Str::plural('task', $worker->tasks_count) }}</span> on record.</p>
                        <a href="{{ route('workers.show', $worker) }}" class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500">
                            View worker record
                            <x-icon name="arrow-right" class="size-3.5" />
                        </a>
                    </section>

                    <section class="rounded-2xl border border-wheat-200 bg-wheat-100/60 p-5">
                        <div class="flex items-center gap-2 text-wheat-700">
                            <x-icon name="info" class="size-4" />
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em]">Before you save</p>
                        </div>
                        <p class="mt-2.5 text-sm leading-6 text-forest-900">Marking a worker inactive does not change their existing task assignments.</p>
                    </section>
                </aside>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                <a href="{{ route('workers.show', $worker) }}" class="btn-secondary justify-center">Cancel</a>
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
                        <h2 class="text-base text-forest-950">Remove worker</h2>
                    </div>
                    @if ($worker->tasks_count > 0)
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">This worker has assigned tasks, so deletion is locked. Reassign or remove those tasks first.</p>
                    @else
                        <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">This permanently removes the worker record. This action cannot be undone.</p>
                    @endif
                </div>

                @if ($worker->tasks_count === 0)
                    <form method="POST" action="{{ route('workers.destroy', $worker) }}" data-confirm="Delete {{ $worker->name }} permanently?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger">
                            <x-icon name="trash" class="size-4" />
                            Delete worker
                        </button>
                    </form>
                @else
                    <span class="inline-flex items-center gap-2 rounded-xl bg-cream-100 px-3.5 py-2.5 text-xs font-semibold text-muted">
                        <x-icon name="lock" class="size-4" />
                        Deletion locked
                    </span>
                @endif
            </div>
        </section>
    </div>
@endsection
