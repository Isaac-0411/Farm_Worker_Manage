@extends('layouts.guest')

@section('title', 'Create account')

@section('content')
    @php
        $formInput = array_map(fn (mixed $value): mixed => is_scalar($value) ? $value : null, session()->getOldInput());
    @endphp

    <div class="mb-7">
        <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-forest-600">Join the crew</p>
        <h2 class="mt-3 font-display text-4xl leading-tight text-forest-950">Set up your<br>farm office.</h2>
        <p class="mt-3 text-sm leading-6 text-muted">Create your account to start organising workers, tasks, and the week ahead.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="field-label">Full name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ data_get($formInput, 'name') }}"
                maxlength="255"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                required
                autofocus
                autocomplete="name"
                placeholder="e.g. Amina Wanjiku"
                @class([
                    'field-input',
                    'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('name'),
                ])
            >
            <x-input-error field="name" :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="email" class="field-label">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ data_get($formInput, 'email') }}"
                maxlength="255"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                required
                autocomplete="username"
                placeholder="you@gmail.com"
                @class([
                    'field-input',
                    'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('email'),
                ])
            >
            <x-input-error field="email" :messages="$errors->get('email')" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="field-label">Password</label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        minlength="8"
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        required
                        autocomplete="new-password"
                        placeholder="8+ characters"
                        @class([
                            'field-input pr-16',
                            'border-clay-300 focus:border-clay-500 focus:ring-clay-500/10' => $errors->has('password'),
                        ])
                    >
                    <button type="button" data-password-toggle="password" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md px-1.5 py-1 text-xs font-semibold text-forest-600 transition hover:text-forest-900" aria-label="Show password">Show</button>
                </div>
                <x-input-error field="password" :messages="$errors->get('password')" />
            </div>

            <div>
                <label for="password_confirmation" class="field-label">Confirm password</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="Repeat password"
                    class="field-input"
                >
            </div>
        </div>

        <p class="flex items-start gap-2 rounded-xl bg-cream-100 px-3.5 py-3 text-xs leading-5 text-muted">
            <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-forest-500" />
            Use at least 8 characters. All accounts share access to the farm's workers and tasks.
        </p>

        <button type="submit" class="btn-primary w-full py-3">
            Create account
            <x-icon name="arrow-right" class="size-4" />
        </button>
    </form>

    <p class="mt-7 text-center text-sm text-muted">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-forest-800 underline decoration-wheat-400 decoration-2 underline-offset-4 transition hover:text-forest-600">Sign in</a>
    </p>
@endsection
