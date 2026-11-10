<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Overview') · {{ config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-cream-100 font-sans antialiased">
        @include('partials.flash')

        @php
            $user = auth()->user();
            $initials = collect(explode(' ', $user->name))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_substr($part, 0, 1))
                ->implode('');

            $navItems = [
                ['label' => 'Overview', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'dashboard'],
                ['label' => 'Workers', 'route' => 'workers.index', 'active' => 'workers.*', 'icon' => 'users'],
                ['label' => 'Tasks', 'route' => 'tasks.index', 'active' => 'tasks.*', 'icon' => 'clipboard'],
                ['label' => 'Account', 'route' => 'account.edit', 'active' => 'account.*', 'icon' => 'user'],
            ];
        @endphp

        <div data-sidebar-overlay class="fixed inset-0 z-40 hidden bg-forest-950/60 backdrop-blur-sm lg:hidden"></div>

        <aside
            id="farm-sidebar"
            data-sidebar
            aria-label="Farm navigation"
            tabindex="-1"
            class="sidebar-surface texture fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-white/5 text-white transition-transform duration-300 ease-out lg:translate-x-0"
        >
            <div class="flex items-center justify-between px-5 pb-2 pt-6">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-2xl bg-wheat-400/15 text-wheat-300 ring-1 ring-white/10">
                        <x-icon name="leaf" class="size-5" />
                    </span>
                    <span>
                        <span class="block font-display text-xl leading-none text-cream-50">Fieldwork</span>
                        <span class="mt-1 block text-[9px] font-semibold uppercase tracking-[0.22em] text-cream-200/40">Farm operations</span>
                    </span>
                </a>

                <button type="button" data-sidebar-close class="rounded-lg p-2 text-cream-200/60 transition hover:bg-white/5 hover:text-white lg:hidden" aria-label="Close menu">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>

            <div class="mt-8 flex-1 overflow-y-auto px-3">
                <p class="px-3 text-[10px] font-semibold uppercase tracking-[0.18em] text-cream-200/35">Workspace</p>

                <nav class="mt-3 space-y-1" aria-label="Main navigation">
                    @foreach ($navItems as $item)
                        @php($active = request()->routeIs($item['active']))

                        <a
                            href="{{ route($item['route']) }}"
                            @class([
                                'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                                'bg-white/10 text-white shadow-sm ring-1 ring-white/10' => $active,
                                'text-cream-200/60 hover:bg-white/5 hover:text-white' => ! $active,
                            ])
                        >
                            <x-icon
                                :name="$item['icon']"
                                :class="$active ? 'size-5 text-wheat-300 transition' : 'size-5 text-cream-200/40 transition group-hover:text-wheat-300'"
                            />
                            {{ $item['label'] }}

                            @if ($active)
                                <span class="ml-auto size-1.5 rounded-full bg-wheat-400"></span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                <div class="mx-2 mt-8 rounded-2xl border border-white/10 bg-white/[0.045] p-4">
                    <div class="flex items-center gap-2 text-wheat-300">
                        <x-icon name="sprout" class="size-4" />
                        <span class="text-[10px] font-semibold uppercase tracking-[0.16em]">Quick action</span>
                    </div>
                    <p class="mt-2.5 font-display text-lg leading-snug text-cream-50">Keep the crew moving.</p>
                    <p class="mt-1 text-xs leading-5 text-cream-200/50">Assign the next job in under a minute.</p>
                    <a href="{{ route('tasks.create') }}" class="mt-3.5 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-wheat-400 px-3 py-2 text-xs font-bold text-forest-950 transition hover:bg-wheat-300">
                        <x-icon name="plus" class="size-4" />
                        New task
                    </a>
                </div>
            </div>

            <div class="border-t border-white/10 p-3">
                <div class="flex items-center gap-3 rounded-xl px-2 py-2">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-forest-700 text-xs font-bold text-cream-50 ring-1 ring-white/10">
                        {{ $initials }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-cream-50">{{ $user->name }}</p>
                        <p class="truncate text-[11px] text-cream-200/40">{{ $user->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg p-2 text-cream-200/40 transition hover:bg-white/5 hover:text-wheat-300" title="Sign out" aria-label="Sign out">
                            <x-icon name="logout" class="size-4" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div data-sidebar-content class="lg:pl-72">
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-cream-200 bg-cream-100/90 px-4 backdrop-blur lg:hidden">
                <button type="button" data-sidebar-open class="rounded-xl border border-cream-300 bg-white p-2 text-forest-800 shadow-xs" aria-label="Open menu" aria-controls="farm-sidebar" aria-expanded="false">
                    <x-icon name="menu" class="size-5" />
                </button>

                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2">
                    <span class="flex size-8 items-center justify-center rounded-xl bg-forest-900 text-wheat-300">
                        <x-icon name="leaf" class="size-4" />
                    </span>
                    <span class="font-display text-lg text-forest-950">Fieldwork</span>
                </a>

                <a href="{{ route('tasks.create') }}" class="ml-auto inline-flex items-center gap-1.5 rounded-xl bg-forest-800 px-3 py-2 text-xs font-semibold text-white">
                    <x-icon name="plus" class="size-4" />
                    Task
                </a>
            </header>

            <main class="mx-auto w-full max-w-[92rem] px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
                @yield('content')
            </main>
        </div>

        @stack('scripts')
    </body>
</html>
