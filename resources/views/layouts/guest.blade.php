<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Welcome') · {{ config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-cream-50 font-sans antialiased">
        @include('partials.flash')

        <div class="flex min-h-screen">
            <aside class="guest-visual texture relative hidden w-[48%] flex-col justify-between overflow-hidden px-12 py-10 text-cream-50 lg:flex xl:w-[52%] xl:px-16">
                <header class="relative z-10">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                        <span class="flex size-11 items-center justify-center rounded-2xl bg-wheat-400/15 text-wheat-300 ring-1 ring-white/10">
                            <x-icon name="leaf" class="size-6" />
                        </span>
                        <span>
                            <span class="block font-display text-2xl leading-none">Fieldwork</span>
                            <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.22em] text-cream-200/50">Farm operations</span>
                        </span>
                    </a>
                </header>

                <main class="relative z-10 my-12 max-w-lg">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.16em] text-wheat-200">
                        <x-icon name="sun" class="size-3.5" />
                        Cultivated clarity
                    </span>

                    <h1 class="mt-7 font-display text-5xl leading-[1.06] tracking-tight text-cream-50 xl:text-6xl">
                        Every task,<br>
                        <span class="italic text-wheat-300">every field,</span><br>
                        in hand.
                    </h1>

                    <p class="mt-6 max-w-md text-base leading-7 text-cream-200/70">
                        One calm place to coordinate your crew, assign the day's work, and see progress from seed to harvest.
                    </p>

                    <ul class="mt-8 space-y-3.5 text-sm text-cream-100/80">
                        <li class="flex items-center gap-3">
                            <span class="flex size-6 items-center justify-center rounded-full bg-white/5 ring-1 ring-white/10">
                                <x-icon name="check" class="size-3.5 text-wheat-300" />
                            </span>
                            Keep every worker and role in one register
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="flex size-6 items-center justify-center rounded-full bg-white/5 ring-1 ring-white/10">
                                <x-icon name="check" class="size-3.5 text-wheat-300" />
                            </span>
                            Assign, schedule, and update work in seconds
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="flex size-6 items-center justify-center rounded-full bg-white/5 ring-1 ring-white/10">
                                <x-icon name="check" class="size-3.5 text-wheat-300" />
                            </span>
                            See completion at a glance, every single day
                        </li>
                    </ul>
                </main>

                <div class="relative z-10 -mx-2 -mb-2">
                    <svg viewBox="0 0 620 260" class="w-full" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <defs>
                            <linearGradient id="field-glow" x1="300" y1="20" x2="300" y2="250" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#E4BC6D" stop-opacity="0.16" />
                                <stop offset="1" stop-color="#E4BC6D" stop-opacity="0" />
                            </linearGradient>
                        </defs>

                        <circle cx="482" cy="62" r="74" fill="url(#field-glow)" />
                        <circle cx="482" cy="62" r="34" fill="#E4BC6D" fill-opacity="0.85" />

                        <path d="M0 158C82 129 149 108 231 130C310 151 348 117 426 107C500 98 558 122 620 141V260H0V158Z" fill="#345431" fill-opacity="0.75" />
                        <path d="M0 194C89 173 167 160 244 180C331 202 396 170 476 160C530 153 576 166 620 179V260H0V194Z" fill="#2B452A" />
                        <path d="M0 224C92 211 173 202 262 218C355 235 432 205 513 201C554 199 592 207 620 216V260H0V224Z" fill="#243A25" />

                        <g stroke="#D6A244" stroke-opacity="0.32" stroke-width="1.5" stroke-linecap="round">
                            <path d="M-10 246C96 230 154 236 244 246C338 257 430 231 520 226C562 224 594 228 630 234" />
                            <path d="M-10 259C91 245 155 250 247 259C346 269 429 246 519 241C558 239 593 242 630 248" />
                            <path d="M-20 233C78 218 154 221 238 232C331 244 429 218 514 213C558 210 597 215 632 221" />
                        </g>

                        <g opacity="0.9">
                            <path d="M421 137L451 118L481 137V172H421V137Z" fill="#102011" fill-opacity="0.55" />
                            <path d="M410 138L451 111L492 138" stroke="#E4BC6D" stroke-opacity="0.55" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                            <rect x="444" y="148" width="14" height="24" rx="2" fill="#E4BC6D" fill-opacity="0.28" />
                        </g>

                        <g stroke="#A8C59F" stroke-opacity="0.65" stroke-width="2" stroke-linecap="round">
                            <path d="M72 221V204M72 212C63 212 58 207 58 199C66 199 72 204 72 212ZM72 213C81 213 86 208 86 200C78 200 72 205 72 213Z" />
                            <path d="M100 226V211M100 219C93 219 89 215 89 208C95 208 100 212 100 219ZM100 220C107 220 111 216 111 209C105 209 100 213 100 220Z" />
                            <path d="M128 219V205M128 212C121 212 117 208 117 201C123 201 128 205 128 212ZM128 213C135 213 139 209 139 202C133 202 128 206 128 213Z" />
                            <path d="M156 225V210M156 218C149 218 145 214 145 207C151 207 156 211 156 218ZM156 219C163 219 167 215 167 208C161 208 156 212 156 219Z" />
                        </g>
                    </svg>
                </div>

                <footer class="relative z-10 mt-4 flex items-center justify-between text-[11px] text-cream-200/40">
                    <span>&copy; {{ date('Y') }} Fieldwork</span>
                    <span>Grown for the people who grow.</span>
                </footer>
            </aside>

            <main class="relative flex min-h-screen flex-1 flex-col bg-cream-50">
                <div class="flex items-center justify-between px-6 py-6 lg:hidden">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-forest-900 text-wheat-300">
                            <x-icon name="leaf" class="size-5" />
                        </span>
                        <span class="font-display text-xl text-forest-950">Fieldwork</span>
                    </a>
                    <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-muted">Farm operations</span>
                </div>

                <div class="flex flex-1 items-center justify-center px-6 py-8 sm:px-10 lg:px-12 lg:py-12">
                    <div class="w-full max-w-md animate-rise">
                        @yield('content')
                    </div>
                </div>

                <footer class="px-6 py-6 text-center text-[11px] text-muted lg:px-12">
                    Built for the farm office. All registered accounts share access to the farm's records.
                </footer>
            </main>
        </div>
    </body>
</html>
