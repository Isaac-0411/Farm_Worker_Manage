@extends('layouts.app')

@section('title', 'Add worker')

@section('content')
    <div class="mx-auto max-w-5xl">
        <a href="{{ route('workers.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-forest-700 transition hover:text-forest-500">
            <x-icon name="arrow-left" class="size-4" />
            Back to workers
        </a>

        <div class="mt-4">
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">People & roles</p>
            <h1 class="mt-2 text-3xl text-forest-950 sm:text-4xl">Add a farm worker</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">Create a clear record for the people who keep the farm moving.</p>
        </div>

        <form method="POST" action="{{ route('workers.store') }}" class="mt-7">
            @csrf

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                <section class="surface-card p-5 sm:p-6">
                    <div class="border-b border-cream-200 pb-4">
                        <h2 class="text-xl text-forest-950">Worker details</h2>
                        <p class="mt-1 text-sm text-muted">Name, role, and the best way to reach them.</p>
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
                            <h2 class="text-base text-forest-950">A useful record</h2>
                        </div>
                        <ul class="mt-4 space-y-3 text-xs leading-5 text-muted">
                            <li class="flex gap-2.5">
                                <x-icon name="check" class="mt-0.5 size-3.5 shrink-0 text-forest-500" />
                                Use the name the worker prefers on the farm.
                            </li>
                            <li class="flex gap-2.5">
                                <x-icon name="check" class="mt-0.5 size-3.5 shrink-0 text-forest-500" />
                                Add a phone number so supervisors can reach them quickly.
                            </li>
                            <li class="flex gap-2.5">
                                <x-icon name="check" class="mt-0.5 size-3.5 shrink-0 text-forest-500" />
                                Set inactive when someone is off the schedule. Their history stays intact.
                            </li>
                        </ul>
                    </section>

                    <section class="rounded-2xl border border-wheat-200 bg-wheat-100/60 p-5">
                        <div class="flex items-center gap-2 text-wheat-700">
                            <x-icon name="info" class="size-4" />
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em]">Good to know</p>
                        </div>
                        <p class="mt-2.5 text-sm leading-6 text-forest-900">Workers with assigned tasks cannot be deleted until those tasks are reassigned or removed.</p>
                    </section>
                </aside>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                <a href="{{ route('workers.index') }}" class="btn-secondary justify-center">Cancel</a>
                <button type="submit" class="btn-primary">
                    <x-icon name="plus" class="size-4" />
                    Add worker
                </button>
            </div>
        </form>
    </div>
@endsection
